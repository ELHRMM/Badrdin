<?php
declare(strict_types=1);

/* ===========================================================
   إشعارات الموبايل (Firebase Cloud Messaging — HTTP v1).

   - كل موبايل بيسجّل «عنوانه» (token) عندنا. بنخزّن العنوان نفسه
     علشان نبعتله، وبصمته (sha256) علشان نلاقيه بسرعة ومن غير تكرار.
   - مفتاح Firebase السري ملف JSON برّه مجلد الموقع، ومش بيتكتب في
     أي مكان تاني ولا بيظهر في لوحة الإدارة.
   - العروض بتتبعت لـ«مواضيع» (topics): all و branch-1 و branch-2…
     رسالة واحدة لجوجل وهي توصّلها لكل المشتركين.
   - حالة الطلب و«الصنف رجع» بيتبعتوا لموبايلات بعينها.
   =========================================================== */

const PUSH_SCOPE = 'https://www.googleapis.com/auth/firebase.messaging';

/** مكان ملف المفتاح: من .env لو متحدد، وإلا جنب مجلد الموقع (برّه public_html). */
function push_key_path(): string
{
    $custom = env('FCM_KEY_FILE');
    if ($custom !== null && $custom !== '') {
        return $custom;
    }
    return dirname(__DIR__, 2) . '/fcm-key.json';
}

/** بيانات حساب الخدمة، أو null لو الملف مش موجود أو ناقص. */
function push_key(): ?array
{
    static $key = false;
    if ($key !== false) {
        return $key;
    }
    $key  = null;
    $path = push_key_path();
    if (!is_file($path) || !is_readable($path) || filesize($path) > 20000) {
        return null;
    }
    $data = json_decode((string) file_get_contents($path), true);
    if (
        is_array($data)
        && ($data['type'] ?? '') === 'service_account'
        && is_string($data['client_email'] ?? null)
        && is_string($data['private_key'] ?? null)
        && is_string($data['project_id'] ?? null)
        && preg_match('/^[a-z0-9\-]{4,40}$/', $data['project_id'])
    ) {
        $key = $data;
    }
    return $key;
}

function push_ready(): bool
{
    return push_key() !== null;
}

/** عناوين جوجل. في بيئة الاختبار بس ممكن نوجّهها لسيرفر وهمي. */
function push_base(string $which): string
{
    $test = env('FCM_TEST_BASE');
    if ($test !== null && $test !== '' && app_config('env') !== 'production') {
        return rtrim($test, '/') . ($which === 'oauth' ? '/token' : '');
    }
    return $which === 'oauth' ? 'https://oauth2.googleapis.com/token' : 'https://fcm.googleapis.com';
}

function push_b64(string $raw): string
{
    return rtrim(strtr(base64_encode($raw), '+/', '-_'), '=');
}

/** مفتاح دخول مؤقت من جوجل (ساعة)، بنحتفظ بيه في ملف خاص لحد ما يقرّب يخلص. */
function push_access_token(bool $fresh = false): ?string
{
    $key = push_key();
    if ($key === null) {
        return null;
    }
    $cache = dirname(__DIR__) . '/storage/fcm-token.json';
    if (!$fresh && is_file($cache)) {
        $c = json_decode((string) @file_get_contents($cache), true);
        if (is_array($c) && ($c['exp'] ?? 0) > time() + 120 && is_string($c['token'] ?? null)
            && hash_equals((string) ($c['for'] ?? ''), hash('sha256', $key['client_email']))) {
            return $c['token'];
        }
    }
    $now    = time();
    $header = push_b64((string) json_encode(['alg' => 'RS256', 'typ' => 'JWT']));
    $claims = push_b64((string) json_encode([
        'iss'   => $key['client_email'],
        'scope' => PUSH_SCOPE,
        'aud'   => 'https://oauth2.googleapis.com/token',
        'iat'   => $now,
        'exp'   => $now + 3600,
    ]));
    $pk = openssl_pkey_get_private($key['private_key']);
    if ($pk === false || !openssl_sign($header . '.' . $claims, $sig, $pk, OPENSSL_ALGO_SHA256)) {
        error_log('[badr-push] مفتاح Firebase مش سليم');
        return null;
    }
    $jwt = $header . '.' . $claims . '.' . push_b64($sig);

    $ch = curl_init(push_base('oauth'));
    curl_setopt_array($ch, [
        CURLOPT_POST           => true,
        CURLOPT_POSTFIELDS     => http_build_query(['grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer', 'assertion' => $jwt]),
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT        => 8,
        CURLOPT_CONNECTTIMEOUT => 5,
        CURLOPT_HTTPHEADER     => ['Content-Type: application/x-www-form-urlencoded'],
    ]);
    $res  = (string) curl_exec($ch);
    $code = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
    curl_close($ch);
    $data = json_decode($res, true);
    if ($code !== 200 || !is_array($data) || !is_string($data['access_token'] ?? null)) {
        error_log('[badr-push] فشل الدخول على Firebase: HTTP ' . $code);
        return null;
    }
    $token = $data['access_token'];
    $exp   = $now + max(300, (int) ($data['expires_in'] ?? 3600));
    $tmp   = $cache . '.' . bin2hex(random_bytes(4));
    if (@file_put_contents($tmp, (string) json_encode(['token' => $token, 'exp' => $exp, 'for' => hash('sha256', $key['client_email'])])) !== false) {
        @chmod($tmp, 0600);
        @rename($tmp, $cache);
    }
    return $token;
}

/* ---------------- الأجهزة ---------------- */

/** عنوان Firebase شكله مضبوط؟ (حروف وأرقام و : _ - بس) */
function push_valid_token(string $token): bool
{
    return strlen($token) >= 32 && strlen($token) <= 4096 && preg_match('/^[A-Za-z0-9_:\-]+$/', $token) === 1;
}

/** تسجيل/تحديث موبايل. بيرجع رقم الجهاز. */
function push_device_save(string $token, int $branch, ?int $customerId): int
{
    $hash = hash('sha256', $token);
    $row  = one('SELECT id FROM push_devices WHERE token_hash = ?', [$hash]);
    if ($row !== null) {
        q('UPDATE push_devices SET branch = ?, customer_id = ?, seen_at = ? WHERE id = ?', [$branch, $customerId, time(), (int) $row['id']]);
        return (int) $row['id'];
    }
    // حد أقصى للأجهزة لكل عميل، علشان محدش يملّى الجدول بعناوين وهمية على حسابه
    if ($customerId !== null) {
        $ids = array_map(static fn ($r) => (int) $r['id'], all('SELECT id FROM push_devices WHERE customer_id = ? ORDER BY seen_at DESC', [$customerId]));
        foreach (array_slice($ids, 9) as $old) {
            push_device_drop($old);
        }
    }
    try {
        q(
            'INSERT INTO push_devices(token, token_hash, customer_id, branch, created_at, seen_at) VALUES(?,?,?,?,?,?)',
            [$token, $hash, $customerId, $branch, time(), time()]
        );
    } catch (PDOException $e) {
        // اتسجّل في نفس اللحظة من طلب تاني
        $row = one('SELECT id FROM push_devices WHERE token_hash = ?', [$hash]);
        return $row !== null ? (int) $row['id'] : 0;
    }
    return (int) db()->lastInsertId();
}

function push_device_id(string $token): ?int
{
    if (!push_valid_token($token)) {
        return null;
    }
    $row = one('SELECT id FROM push_devices WHERE token_hash = ?', [hash('sha256', $token)]);
    return $row !== null ? (int) $row['id'] : null;
}

function push_device_drop(int $id): void
{
    q('DELETE FROM push_orders WHERE device_id = ?', [$id]);
    q('DELETE FROM push_stock WHERE device_id = ?', [$id]);
    q('DELETE FROM push_devices WHERE id = ?', [$id]);
}

/** ربط طلب بالموبايل اللي اتعمل منه (للضيوف من غير حساب). */
function push_link_order(int $orderId, int $deviceId): void
{
    if ($deviceId <= 0) {
        return;
    }
    if (one('SELECT order_id FROM push_orders WHERE order_id = ? AND device_id = ?', [$orderId, $deviceId]) === null) {
        q('INSERT INTO push_orders(order_id, device_id, created_at) VALUES(?,?,?)', [$orderId, $deviceId, time()]);
    }
}

/** «نبّهني لما يرجع» على الموبايل. */
function push_stock_add(int $productId, int $branch, int $deviceId): void
{
    $exists = one('SELECT id FROM push_stock WHERE product_id = ? AND branch = ? AND device_id = ? AND notified_at IS NULL', [$productId, $branch, $deviceId]);
    if ($exists === null) {
        q('INSERT INTO push_stock(product_id, branch, device_id, created_at) VALUES(?,?,?,?)', [$productId, $branch, $deviceId, time()]);
    }
}

/** مسح كل أجهزة عميل (مسح الحساب). */
function push_forget_customer(int $customerId): void
{
    foreach (all('SELECT id FROM push_devices WHERE customer_id = ?', [$customerId]) as $r) {
        push_device_drop((int) $r['id']);
    }
}

/* ---------------- الإرسال ---------------- */

/** شكل الرسالة: عنوان + نص + مكان يفتحه التطبيق لما العميل يدوس. */
function push_message(string $title, string $body, string $open, string $channel): array
{
    return [
        'notification' => ['title' => $title, 'body' => $body],
        'data'         => ['open' => $open, 'channel' => $channel, 'title' => $title, 'body' => $body],
        'android'      => [
            'priority'     => 'HIGH',
            'ttl'          => $channel === 'offers' ? '172800s' : '86400s',
            'notification' => [
                'channel_id' => $channel,
                'icon'       => 'ic_stat_badr',
                'color'      => '#E07A2E',
                'tag'        => $channel === 'orders' ? 'order-' . substr(hash('sha256', $open), 0, 12) : null,
            ],
        ],
    ];
}

/** تنضيف المفاتيح الفاضية (جوجل بترفض null). */
function push_clean(array $a): array
{
    foreach ($a as $k => $v) {
        if ($v === null) {
            unset($a[$k]);
        } elseif (is_array($v)) {
            $a[$k] = push_clean($v);
        }
    }
    return $a;
}

/**
 * بعت رسالة لمجموعة أهداف. كل هدف يا إما ['token' => …, 'device' => id] يا إما ['topic' => …].
 * بنبعت بالتوازي، وأي عنوان جوجل تقول إنه مبقاش شغال بنمسحه.
 * بيرجع [اتبعت، فشل].
 */
function push_send(array $targets, array $message): array
{
    if ($targets === [] || !push_ready()) {
        return [0, count($targets)];
    }
    $token = push_access_token();
    if ($token === null) {
        return [0, count($targets)];
    }
    $url  = push_base('fcm') . '/v1/projects/' . push_key()['project_id'] . '/messages:send';
    $sent = 0;
    $fail = 0;
    $retried = false;

    foreach (array_chunk($targets, 40) as $chunk) {
        $mh = curl_multi_init();
        $handles = [];
        foreach ($chunk as $i => $t) {
            $m = $message;
            if (isset($t['topic'])) {
                $m['topic'] = $t['topic'];
            } else {
                $m['token'] = $t['token'];
            }
            $ch = curl_init($url);
            curl_setopt_array($ch, [
                CURLOPT_POST           => true,
                CURLOPT_POSTFIELDS     => (string) json_encode(['message' => push_clean($m)], JSON_UNESCAPED_UNICODE),
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_TIMEOUT        => 10,
                CURLOPT_CONNECTTIMEOUT => 5,
                CURLOPT_HTTPHEADER     => ['Authorization: Bearer ' . $token, 'Content-Type: application/json; charset=utf-8'],
            ]);
            curl_multi_add_handle($mh, $ch);
            $handles[$i] = $ch;
        }
        do {
            $status = curl_multi_exec($mh, $running);
            if ($running) {
                curl_multi_select($mh, 1.0);
            }
        } while ($running && $status === CURLM_OK);

        foreach ($handles as $i => $ch) {
            $code = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
            $body = (string) curl_multi_getcontent($ch);
            curl_multi_remove_handle($mh, $ch);
            curl_close($ch);
            if ($code === 200) {
                $sent++;
                continue;
            }
            $fail++;
            $t = $chunk[$i];
            // العنوان مبقاش شغال (التطبيق اتمسح مثلاً) → نشيله
            if (isset($t['device']) && ($code === 404 || ($code === 400 && str_contains($body, 'registration token')))) {
                push_device_drop((int) $t['device']);
            }
            if ($code === 401 && !$retried) {
                $retried = true;
                $token = push_access_token(true) ?? $token;
            }
            if ($code >= 500 || $code === 0 || $code === 401 || $code === 403) {
                error_log('[badr-push] HTTP ' . $code . ' ' . mb_substr($body, 0, 200));
            }
        }
        curl_multi_close($mh);
    }
    return [$sent, $fail];
}

/** الموبايلات اللي تستاهل تعرف بحالة طلب: صاحب الحساب + الموبايل اللي اتعمل منه الطلب. */
function push_order_targets(array $order): array
{
    $rows = all('SELECT d.id, d.token FROM push_orders o JOIN push_devices d ON d.id = o.device_id WHERE o.order_id = ?', [(int) $order['id']]);
    if (!empty($order['customer_id'])) {
        $rows = array_merge($rows, all('SELECT id, token FROM push_devices WHERE customer_id = ?', [(int) $order['customer_id']]));
    }
    $out = [];
    foreach ($rows as $r) {
        $out[(int) $r['id']] = ['token' => (string) $r['token'], 'device' => (int) $r['id']];
    }
    return array_values($out);
}

/** إشعار تغيّر حالة الطلب. مش بيوقّف أي حاجة لو فشل. */
function push_order_status(array $order, string $status): void
{
    try {
        if (!push_ready()) {
            return;
        }
        $targets = push_order_targets($order);
        if ($targets === []) {
            return;
        }
        $pickup = ($order['fulfilment'] ?? '') === 'pickup';
        $texts = [
            'preparing' => ['بنجهّز طلبك ☕', 'بدأنا نحمّص ونجهّز طلبك ' . $order['ref'] . '.'],
            'ready'     => [$pickup ? 'طلبك جاهز في الفرع 🎉' : 'طلبك جاهز', $pickup ? 'تقدر تعدّي تستلمه من فرع ' . branch_name((int) $order['branch']) . '.' : 'هيخرج للتوصيل حالًا.'],
            'shipping'  => ['طلبك خرج للتوصيل 🛵', (int) ($order['eta_minutes'] ?? 0) > 0 ? 'يوصلك خلال ' . (int) $order['eta_minutes'] . ' دقيقة تقريبًا.' : 'المندوب في السكة ليك.'],
            'done'      => ['اتسلّم، بالهنا والشفا 🧡', 'شكرًا إنك اخترت بدر الدين.'],
            'cancelled' => ['طلبك اتلغى', 'لو فيه أي استفسار كلّمنا من التطبيق.'],
        ];
        if (!isset($texts[$status])) {
            return;
        }
        [$title, $body] = $texts[$status];
        push_send($targets, push_message($title, $body, 'track/' . $order['token'], 'orders'));
    } catch (Throwable $e) {
        error_log('[badr-push] ' . $e->getMessage());
    }
}

/** «الصنف رجع» للموبايلات المستنية. */
function push_stock_flush(int $productId, int $branch): int
{
    try {
        if (!push_ready()) {
            return 0;
        }
        $rows = all(
            'SELECT s.id, d.id AS device, d.token FROM push_stock s JOIN push_devices d ON d.id = s.device_id
              WHERE s.product_id = ? AND s.branch = ? AND s.notified_at IS NULL',
            [$productId, $branch]
        );
        if ($rows === []) {
            return 0;
        }
        $p = one('SELECT name, slug FROM products WHERE id = ?', [$productId]);
        if ($p === null) {
            return 0;
        }
        $targets = array_map(static fn ($r) => ['token' => (string) $r['token'], 'device' => (int) $r['device']], $rows);
        [$sent] = push_send($targets, push_message((string) $p['name'] . ' رجع تاني 🎉', 'متوفر دلوقتي في فرع ' . branch_name($branch) . '. اطلبه قبل ما يخلص.', 'product/' . $p['slug'], 'stock'));
        foreach ($rows as $r) {
            q('UPDATE push_stock SET notified_at = ? WHERE id = ?', [time(), (int) $r['id']]);
        }
        return $sent;
    } catch (Throwable $e) {
        error_log('[badr-push] ' . $e->getMessage());
        return 0;
    }
}

/** موضوع الجمهور: الكل أو فرع. */
function push_topic(int $branch): string
{
    return $branch > 0 && isset(branches()[$branch]) ? 'branch-' . $branch : 'all';
}
