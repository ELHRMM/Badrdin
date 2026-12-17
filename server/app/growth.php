<?php
declare(strict_types=1);

/* ===========================================================
   أدوات زيادة البيع:
   - ادعي صاحبك (كود لكل عميل)
   - الطلب كهدية
   - اشتراك البن
   - تنبيه «البن قرب يخلص»
   كل واحدة ليها مفتاح تشغيل في الإعدادات.
   =========================================================== */

/* ---------------- الجداول ---------------- */

function db_growth_tables(): void
{
    $mysql = db_driver() === 'mysql';
    $pk    = $mysql ? 'INT AUTO_INCREMENT PRIMARY KEY' : 'INTEGER PRIMARY KEY AUTOINCREMENT';
    $txt   = $mysql ? 'VARCHAR(191)' : 'TEXT';

    $cols = [
        ['customers', 'ref_code', $mysql ? 'VARCHAR(20) NULL' : 'TEXT'],
        ['orders', 'referrer_id', 'INTEGER NULL'],
        ['orders', 'ref_rewarded', 'INTEGER NOT NULL DEFAULT 0'],
        ['orders', 'gift', 'INTEGER NOT NULL DEFAULT 0'],
        ['orders', 'gift_name', $mysql ? 'VARCHAR(80) NULL' : 'TEXT'],
        ['orders', 'gift_phone', $mysql ? 'VARCHAR(20) NULL' : 'TEXT'],
        ['orders', 'gift_message', 'TEXT'],
        ['orders', 'gift_wrap', 'INTEGER NOT NULL DEFAULT 0'],
        ['orders', 'sub_id', 'INTEGER NULL'],
        ['orders', 'low_at', 'INTEGER NULL'],
    ];
    foreach ($cols as [$table, $column, $type]) {
        if (!db_has_column($table, $column)) {
            try {
                q("ALTER TABLE $table ADD COLUMN $column $type");
            } catch (PDOException $e) {
                // اتضاف من طلب تاني في نفس اللحظة
            }
        }
    }

    q("CREATE TABLE IF NOT EXISTS subscriptions (
        id $pk,
        customer_id INT NOT NULL,
        branch INT NOT NULL,
        product_id INT NOT NULL,
        grams INT NOT NULL,
        grind $txt NULL,
        every_days INT NOT NULL,
        fulfilment $txt NOT NULL,
        address TEXT NULL,
        lat $txt NULL,
        lng $txt NULL,
        next_at INT NOT NULL,
        status $txt NOT NULL DEFAULT 'active',
        reminded_at INT NULL,
        retries INT NOT NULL DEFAULT 0,
        last_order_id INT NULL,
        created_at INT NOT NULL,
        updated_at INT NOT NULL
    )");

    foreach ([
        'CREATE UNIQUE INDEX idx_customers_ref ON customers(ref_code)',
        'CREATE INDEX idx_subs_customer ON subscriptions(customer_id)',
        'CREATE INDEX idx_subs_due ON subscriptions(status, next_at)',
        'CREATE INDEX idx_orders_low ON orders(status, low_at)',
    ] as $sql) {
        try {
            q($sql);
        } catch (PDOException $e) {
            // موجود
        }
    }
}

/* ---------------- مساعدات ---------------- */

/** ساعة في اليوم بتوقيت القاهرة. */
function cairo_hour(): int
{
    return (int) date('G');
}

/** الإشعارات التلقائية بتتبعت في ساعات النهار بس (الاختبار المحلي يقدر يتخطّى ده). */
function cron_hour_ok(int $from, int $to): bool
{
    if (app_config('env') !== 'production' && env('CRON_ANY_HOUR') === '1') {
        return true;
    }
    $h = cairo_hour();
    return $h >= $from && $h < $to;
}

/** اليوم ده بعد N يوم الساعة ٩ الصبح (بتوقيت القاهرة). */
function day_at_nine(int $daysFromToday): int
{
    $d = new DateTimeImmutable('today 09:00');
    return $d->modify('+' . max(0, $daysFromToday) . ' days')->getTimestamp();
}

/** أجهزة عميل للإشعارات. */
function push_customer_targets(int $customerId): array
{
    return array_map(
        static fn ($r) => ['token' => (string) $r['token'], 'device' => (int) $r['id']],
        all('SELECT id, token FROM push_devices WHERE customer_id = ?', [$customerId])
    );
}

function push_customer(int $customerId, string $title, string $body, string $open, string $channel = 'orders'): void
{
    try {
        $t = push_customer_targets($customerId);
        if ($t !== [] && push_ready()) {
            push_send($t, push_message($title, $body, $open, $channel));
        }
    } catch (Throwable $e) {
        error_log('[badr-growth] ' . $e->getMessage());
    }
}

/* ================= ادعي صاحبك ================= */

function ref_on(): bool
{
    return setting('ref_on', '1') === '1';
}

/** شكل الكود: BD + ٥ حروف/أرقام واضحة. */
function ref_code_valid(string $code): bool
{
    return preg_match('/^BD[A-HJKMNP-Z2-9]{5}$/', $code) === 1;
}

/** كود العميل — بيتعمل أول مرة يتطلب. */
function ref_code_for(int $customerId): string
{
    $row = one('SELECT ref_code FROM customers WHERE id = ?', [$customerId]);
    if ($row === null) {
        return '';
    }
    if (!empty($row['ref_code'])) {
        return (string) $row['ref_code'];
    }
    $abc = 'ABCDEFGHJKMNPQRSTUVWXYZ23456789';
    for ($try = 0; $try < 8; $try++) {
        $code = 'BD';
        for ($i = 0; $i < 5; $i++) {
            $code .= $abc[random_int(0, strlen($abc) - 1)];
        }
        try {
            $set = q('UPDATE customers SET ref_code = ? WHERE id = ? AND ref_code IS NULL', [$code, $customerId]);
        } catch (PDOException $e) {
            continue; // نفس الكود اتاخد قبل كده
        }
        if ($set->rowCount() === 1) {
            return $code;
        }
        $again = one('SELECT ref_code FROM customers WHERE id = ?', [$customerId]);
        if (!empty($again['ref_code'])) {
            return (string) $again['ref_code'];
        }
    }
    return '';
}

/** الخصم اللي صاحبك بياخده على أول طلب. */
function ref_reward(): array
{
    $kind  = setting('ref_kind', 'percent') === 'fixed' ? 'fixed' : 'percent';
    $value = $kind === 'fixed' ? max(0, setting_int('ref_value_fixed', 3000)) : max(0, min(50, setting_int('ref_value', 10)));
    return [$kind, $value];
}

function ref_reward_label(): string
{
    [$kind, $value] = ref_reward();
    return $kind === 'fixed' ? money_short($value) . ' خصم' : $value . '% خصم';
}

/** صاحب الكود (لو الكود صحيح والميزة شغالة). */
function ref_find(string $code): ?array
{
    $code = mb_strtoupper(trim($code));
    if (!ref_on() || !ref_code_valid($code)) {
        return null;
    }
    return one('SELECT id, phone, name, ref_code FROM customers WHERE ref_code = ?', [$code]);
}

/** «كوبون» من كود صاحبك، بنفس شكل الكوبونات العادية علشان يمشي في نفس الحسبة. */
function ref_coupon(array $referrer): array
{
    [$kind, $value] = ref_reward();
    return [
        'id' => 0, 'code' => (string) $referrer['ref_code'], 'kind' => $kind, 'value' => $value,
        'max_uses' => 0, 'used_count' => 0, 'branch' => 0, 'min_order' => 0,
        'starts_at' => null, 'ends_at' => null, 'active' => 1,
        'referrer_id' => (int) $referrer['id'],
    ];
}

/** الكود ينفع للرقم ده؟ أول طلب بس، ومش لصاحب الكود نفسه. */
function ref_eligible(string $phone, int $referrerId): bool
{
    $ref = one('SELECT phone FROM customers WHERE id = ?', [$referrerId]);
    if ($ref === null || (string) $ref['phone'] === $phone) {
        return false;
    }
    $before = (int) scalar("SELECT COUNT(*) FROM orders WHERE phone = ? AND status <> 'cancelled'", [$phone]);
    return $before === 0;
}

const REF_NOT_ELIGIBLE = 'كود صاحبك بيشتغل على أول طلب بس من رقم جديد، فشيلناه من السلة.';

/** مكافأة صاحب الكود لما طلب صاحبه يتسلّم: ختم زيادة + إشعار. مرة واحدة بس. */
function ref_reward_on_done(array $order, string $actor): void
{
    if (empty($order['referrer_id']) || (int) ($order['ref_rewarded'] ?? 0) === 1) {
        return;
    }
    $claim = q('UPDATE orders SET ref_rewarded = 1 WHERE id = ? AND ref_rewarded = 0', [(int) $order['id']]);
    if ($claim->rowCount() !== 1) {
        return;
    }
    $rid = (int) $order['referrer_id'];
    if (loyalty_on()) {
        loyalty_add_stamp($rid);
    }
    audit($actor, 'referral_reward', $order['ref'] . ' ← ختم لصاحب الكود #' . $rid);
    $first = trim(explode(' ', trim((string) $order['customer']))[0] ?? '');
    push_customer(
        $rid,
        'صاحبك جرّب بدر الدين 🎉',
        ($first !== '' ? $first . ' استلم طلبه بكودك' : 'صاحبك استلم طلبه بكودك') . (loyalty_on() ? '، وخدت ختم زيادة في كارت الولاء.' : '. شكرًا إنك رشّحتنا.'),
        'account',
        'offers'
    );
}

/* ================= الهدية ================= */

function gift_on(): bool
{
    return setting('gift_on', '1') === '1';
}

function gift_wrap_fee(): int
{
    return max(0, setting_int('gift_wrap_fee', 0));
}

/**
 * قراءة بيانات الهدية من فورم أو JSON.
 * يرجع [gift|null, errors]. الهدية لازم تكون توصيل لعنوان المستلم.
 */
function gift_read(array $src, string $fulfilment): array
{
    $want = in_array($src['gift'] ?? null, [true, 1, '1', 'on', 'true'], true);
    if (!$want || !gift_on()) {
        return [null, []];
    }
    $name    = clean_text((string) ($src['gift_name'] ?? ''), 60);
    $phone   = normalize_phone(clean_text((string) ($src['gift_phone'] ?? ''), 20));
    $message = clean_multiline((string) ($src['gift_message'] ?? ''), 200);
    $errors  = [];
    if ($fulfilment !== 'delivery') {
        $errors['fulfilment'] = 'الهدية بتتوصّل للعنوان، اختار «توصيل».';
    }
    if (mb_strlen($name) < 2) {
        $errors['gift_name'] = 'اكتب اسم اللي هتوصله الهدية.';
    }
    if ($phone === null) {
        $errors['gift_phone'] = 'رقم موبايل المستلم، علشان المندوب يكلّمه.';
    }
    return [['name' => $name, 'phone' => (string) $phone, 'message' => $message], $errors];
}

/* ================= اشتراك البن ================= */

function sub_on(): bool
{
    return setting('sub_on', '1') === '1';
}

/** خصم الاشتراك (٪). */
function sub_discount(): int
{
    return max(0, min(50, setting_int('sub_discount', 0)));
}

function sub_intervals(): array
{
    return [14 => 'كل أسبوعين', 21 => 'كل ٣ أسابيع', 30 => 'كل شهر', 45 => 'كل شهر ونص'];
}

const SUB_MAX = 5;

/** إنشاء اشتراك. يرجع [ok, message, id]. */
function sub_create(array $customer, int $productId, int $grams, ?string $grind, int $every, string $fulfilment, int $branch, int $startInDays, string $addressIn = ''): array
{
    if (!sub_on()) {
        return [false, 'الاشتراكات مش متاحة دلوقتي.', 0];
    }
    if (!isset(sub_intervals()[$every])) {
        return [false, 'اختار كل قد إيه يوصلك.', 0];
    }
    if (!isset(branches()[$branch])) {
        return [false, 'اختار الفرع.', 0];
    }
    $p = product_by_id($productId, $branch);
    if ($p === null) {
        return [false, 'المنتج ده مش متاح في الفرع ده.', 0];
    }
    if (!array_key_exists($grams, weight_options($p))) {
        return [false, 'الوزن ده مش متاح.', 0];
    }
    if (needs_grind($p)) {
        $grind = ($grind !== null && isset(grind_options()[$grind])) ? $grind : grind_default();
    } else {
        $grind = null;
    }
    $fulfilment = $fulfilment === 'pickup' ? 'pickup' : 'delivery';
    $address = null;
    $lat = null;
    $lng = null;
    if ($fulfilment === 'delivery') {
        $addressIn = trim($addressIn);
        $address = mb_strlen($addressIn) >= 10 ? $addressIn : trim((string) ($customer['address'] ?? ''));
        if (mb_strlen($address) < 10) {
            return [false, 'اكتب عنوانك بالتفصيل علشان الاشتراك يتوصّل عليه.', 0];
        }
        if (mb_strlen($addressIn) >= 10 && trim((string) ($customer['address'] ?? '')) === '') {
            q('UPDATE customers SET address = ? WHERE id = ?', [$addressIn, (int) $customer['id']]);
        }
        $lat = is_numeric($customer['lat'] ?? null) ? (string) $customer['lat'] : null;
        $lng = is_numeric($customer['lng'] ?? null) ? (string) $customer['lng'] : null;
    }
    $min = setting_int('min_order', 0);
    if ($min > 0 && price_for($p, $grams) < $min) {
        return [false, 'أقل طلب ' . money_short($min) . '، اختار وزن أكبر.', 0];
    }
    $active = (int) scalar("SELECT COUNT(*) FROM subscriptions WHERE customer_id = ? AND status <> 'cancelled'", [(int) $customer['id']]);
    if ($active >= SUB_MAX) {
        return [false, 'عندك ' . SUB_MAX . ' اشتراكات بالفعل. الغي واحد الأول.', 0];
    }
    $start = max(1, min(14, $startInDays));
    q(
        'INSERT INTO subscriptions(customer_id, branch, product_id, grams, grind, every_days, fulfilment, address, lat, lng, next_at, status, retries, created_at, updated_at)
         VALUES(?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)',
        [(int) $customer['id'], $branch, $productId, $grams, $grind, $every, $fulfilment, $address, $lat, $lng, day_at_nine($start), 'active', 0, now(), now()]
    );
    $id = (int) last_id();
    audit('customer', 'sub_create', '#' . $id . ' ' . $p['name'] . ' ' . qty_label($p, $grams) . ' ' . sub_intervals()[$every]);
    return [true, 'تمام! اشتراكك اتعمل، وأول طلب ' . ar_day(day_at_nine($start)) . '.', $id];
}

/** «بكرة»، «يوم الخميس ٢٠ ديسمبر». */
function ar_day(int $ts): string
{
    $days = (int) floor((strtotime(date('Y-m-d', $ts)) - strtotime(date('Y-m-d'))) / 86400);
    if ($days === 0) {
        return 'النهارده';
    }
    if ($days === 1) {
        return 'بكرة';
    }
    $names  = ['الأحد', 'الاتنين', 'التلات', 'الأربع', 'الخميس', 'الجمعة', 'السبت'];
    $months = ['يناير', 'فبراير', 'مارس', 'أبريل', 'مايو', 'يونيو', 'يوليو', 'أغسطس', 'سبتمبر', 'أكتوبر', 'نوفمبر', 'ديسمبر'];
    return 'يوم ' . $names[(int) date('w', $ts)] . ' ' . (int) date('j', $ts) . ' ' . $months[(int) date('n', $ts) - 1];
}

/** اشتراكات عميل مع اسم المنتج. */
function sub_list(int $customerId): array
{
    return all(
        "SELECT s.*, p.name AS product_name, p.slug AS product_slug, p.unit AS product_unit
           FROM subscriptions s LEFT JOIN products p ON p.id = s.product_id
          WHERE s.customer_id = ? AND s.status <> 'cancelled'
          ORDER BY s.status = 'active' DESC, s.next_at",
        [$customerId]
    );
}

/** وصف الاشتراك في سطر. */
function sub_label(array $s): string
{
    $p = ['unit' => $s['product_unit'] ?? 'kg'];
    $g = !empty($s['grind']) ? ' — ' . grind_label((string) $s['grind']) : '';
    return ($s['product_name'] ?? 'منتج') . ' ' . qty_label($p, (int) $s['grams']) . $g;
}

/**
 * تعديل اشتراك من صاحبه بس: pause / resume / skip / cancel / every.
 * يرجع [ok, message].
 */
function sub_action(int $customerId, int $subId, string $action, int $every = 0): array
{
    $s = one('SELECT * FROM subscriptions WHERE id = ? AND customer_id = ?', [$subId, $customerId]);
    if ($s === null || $s['status'] === 'cancelled') {
        return [false, 'الاشتراك ده مش موجود.'];
    }
    $now = now();
    switch ($action) {
        case 'pause':
            q("UPDATE subscriptions SET status = 'paused', updated_at = ? WHERE id = ?", [$now, $subId]);
            return [true, 'وقّفنا الاشتراك. رجّعه وقت ما تحب.'];
        case 'resume':
            $next = (int) $s['next_at'];
            if ($next < $now + 12 * 3600) {
                $next = day_at_nine(1);
            }
            q("UPDATE subscriptions SET status = 'active', next_at = ?, reminded_at = NULL, retries = 0, updated_at = ? WHERE id = ?", [$next, $now, $subId]);
            return [true, 'رجّعنا الاشتراك. الطلب الجاي ' . ar_day($next) . '.'];
        case 'skip':
            $next = (int) $s['next_at'] + (int) $s['every_days'] * 86400;
            q('UPDATE subscriptions SET next_at = ?, reminded_at = NULL, retries = 0, updated_at = ? WHERE id = ?', [$next, $now, $subId]);
            return [true, 'أجّلنا الطلب ده. الجاي ' . ar_day($next) . '.'];
        case 'cancel':
            q("UPDATE subscriptions SET status = 'cancelled', updated_at = ? WHERE id = ?", [$now, $subId]);
            audit('customer', 'sub_cancel', '#' . $subId);
            return [true, 'لغينا الاشتراك.'];
        case 'every':
            if (!isset(sub_intervals()[$every])) {
                return [false, 'اختار مدة صحيحة.'];
            }
            q('UPDATE subscriptions SET every_days = ?, updated_at = ? WHERE id = ?', [$every, $now, $subId]);
            return [true, 'تمام، هيوصلك ' . sub_intervals()[$every] . '.'];
    }
    return [false, 'طلب مش مفهوم.'];
}

/** تذكير قبل الطلب بيوم (من ١٠ الصبح لـ ٩ بالليل بس). */
function sub_remind_run(): int
{
    if (!sub_on() || !cron_hour_ok(10, 21)) {
        return 0;
    }
    $now  = now();
    $rows = all(
        "SELECT s.*, p.name AS product_name, p.unit AS product_unit FROM subscriptions s LEFT JOIN products p ON p.id = s.product_id
          WHERE s.status = 'active' AND s.next_at > ? AND s.next_at <= ? AND (s.reminded_at IS NULL OR s.reminded_at <> s.next_at)
          LIMIT 100",
        [$now, $now + 86400]
    );
    foreach ($rows as $s) {
        $claim = q('UPDATE subscriptions SET reminded_at = next_at WHERE id = ? AND (reminded_at IS NULL OR reminded_at <> next_at)', [(int) $s['id']]);
        if ($claim->rowCount() === 1) {
            push_customer((int) $s['customer_id'], 'طلب اشتراكك ' . ar_day((int) $s['next_at']) . ' ☕', sub_label($s) . '. لو عايز تأجّله أو تعدّله ادخل «اشتراكاتي».', 'subs');
        }
    }
    return count($rows);
}

/** تحويل الاشتراكات اللي معادها جه لطلبات. */
function sub_run(): int
{
    if (!sub_on() || orders_paused()) {
        return 0;
    }
    $made = 0;
    foreach (all("SELECT * FROM subscriptions WHERE status = 'active' AND next_at <= ? ORDER BY next_at LIMIT 50", [now()]) as $s) {
        $made += sub_place($s) ? 1 : 0;
    }
    return $made;
}

function sub_place(array $s): bool
{
    $sid = (int) $s['id'];
    $customer = one('SELECT * FROM customers WHERE id = ?', [(int) $s['customer_id']]);
    if ($customer === null) {
        q("UPDATE subscriptions SET status = 'cancelled', updated_at = ? WHERE id = ?", [now(), $sid]);
        return false;
    }
    $branch = (int) $s['branch'];
    $p = product_by_id((int) $s['product_id'], $branch);
    $grams = (int) $s['grams'];

    $retry = static function (string $why) use ($s, $sid): void {
        $tries = (int) $s['retries'] + 1;
        if ($tries < 3) {
            // نجرّب بكرة
            q('UPDATE subscriptions SET next_at = ?, retries = ?, updated_at = ? WHERE id = ? AND next_at = ?', [day_at_nine(1), $tries, now(), $sid, (int) $s['next_at']]);
            push_customer((int) $s['customer_id'], 'طلب اشتراكك اتأجّل ليوم', $why . ' هنجرّب تاني بكرة.', 'subs');
        } else {
            $next = (int) $s['next_at'] + (int) $s['every_days'] * 86400;
            while ($next < now()) {
                $next += (int) $s['every_days'] * 86400;
            }
            q('UPDATE subscriptions SET next_at = ?, retries = 0, reminded_at = NULL, updated_at = ? WHERE id = ? AND next_at = ?', [$next, now(), $sid, (int) $s['next_at']]);
            push_customer((int) $s['customer_id'], 'طلب اشتراكك اتأجّل', $why . ' هيوصلك في معاده الجاي ' . ar_day($next) . '.', 'subs');
        }
    };

    if ($p === null) {
        $retry('المنتج مش متاح في الفرع دلوقتي.');
        return false;
    }
    if ((int) $p['grams'] < $grams) {
        $retry('«' . $p['name'] . '» مش متوفر بالكمية دي النهارده.');
        return false;
    }

    // نحجز الدورة دي الأول (لو الكرون اشتغل مرتين في نفس الوقت، واحد بس يكمّل)
    $next = (int) $s['next_at'] + (int) $s['every_days'] * 86400;
    while ($next < now() + 86400) {
        $next += (int) $s['every_days'] * 86400;
    }
    $claim = q(
        "UPDATE subscriptions SET next_at = ?, retries = 0, reminded_at = NULL, updated_at = ? WHERE id = ? AND next_at = ? AND status = 'active'",
        [$next, now(), $sid, (int) $s['next_at']]
    );
    if ($claim->rowCount() !== 1) {
        return false;
    }

    $grind = needs_grind($p) ? ((!empty($s['grind']) && isset(grind_options()[$s['grind']])) ? (string) $s['grind'] : grind_default()) : null;
    $lines = [[
        'product' => $p, 'qty' => $grams, 'label' => qty_label($p, $grams),
        'amount' => price_for($p, $grams), 'short' => false, 'grind' => $grind,
    ]];
    $discount = sub_discount();
    $coupon = $discount > 0 ? [
        'id' => 0, 'code' => 'اشتراك', 'kind' => 'percent', 'value' => $discount,
        'max_uses' => 0, 'used_count' => 0, 'branch' => 0, 'min_order' => 0,
    ] : null;

    try {
        $order = order_create([
            'name'        => (string) ($customer['name'] ?: 'عميل'),
            'phone'       => (string) $customer['phone'],
            'fulfilment'  => (string) $s['fulfilment'],
            'address'     => $s['fulfilment'] === 'delivery' ? (string) $s['address'] : null,
            'note'        => 'طلب اشتراك (' . (sub_intervals()[(int) $s['every_days']] ?? '') . ')',
            'lat'         => $s['lat'],
            'lng'         => $s['lng'],
            'customer_id' => (int) $customer['id'],
            'coupon'      => $coupon,
            'sub_id'      => $sid,
        ], $lines, $branch);
    } catch (OutOfStock $e) {
        // رجّع المعاد زي ما كان ونجرّب بكرة
        q('UPDATE subscriptions SET next_at = ? WHERE id = ?', [(int) $s['next_at'], $sid]);
        $retry('«' . $e->itemName . '» خلص من الفرع النهارده.');
        return false;
    } catch (Throwable $e) {
        q('UPDATE subscriptions SET next_at = ? WHERE id = ?', [(int) $s['next_at'], $sid]);
        error_log('[badr-sub] ' . $e->getMessage());
        return false;
    }
    q('UPDATE subscriptions SET last_order_id = ? WHERE id = ?', [(int) $order['id'], $sid]);
    audit('system', 'sub_order', 'اشتراك #' . $sid . ' ← طلب ' . $order['ref']);

    send_message((string) $order['phone'], sprintf(
        "اتعمل طلب اشتراكك من محمصة بدر الدين.\nرقم الطلب: %s\nالإجمالي: %s\nمتابعة الطلب: %s",
        $order['ref'],
        money((int) $order['total']),
        url(r_raw('track', ['t' => $order['token']]))
    ), 'order');
    push_customer((int) $customer['id'], 'اتعمل طلب اشتراكك ☕', sub_label(['product_name' => $p['name'], 'product_unit' => $p['unit'] ?? 'kg', 'grams' => $grams, 'grind' => $grind]) . ' — بنجهّزه.', 'track/' . $order['token']);
    return true;
}

/* ================= «البن قرب يخلص» ================= */

function low_on(): bool
{
    return setting('low_on', '1') === '1';
}

/** كام يوم الكيلو بيقعد عند العميل (افتراضي ٤٠). */
function low_days_per_kg(): int
{
    return max(10, min(120, setting_int('low_days_per_kg', 40)));
}

/**
 * طلبات بن اتسلّمت والمفروض البن خلص أو قرب يخلص:
 * بنبعت تذكير واحد بس للطلب، ومن ١١ الصبح لـ ٨ بالليل.
 */
function low_run(): int
{
    if (!low_on() || !cron_hour_ok(11, 20)) {
        return 0;
    }
    $now  = now();
    $sent = 0;
    $rows = all(
        "SELECT o.id, o.phone, o.customer_id, o.created_at,
                (SELECT MAX(e.created_at) FROM order_events e WHERE e.order_id = o.id AND e.status = 'done') AS done_at
           FROM orders o
          WHERE o.status = 'done' AND o.low_at IS NULL AND o.created_at > ?
          ORDER BY o.id LIMIT 200",
        [$now - 150 * 86400]
    );
    foreach ($rows as $o) {
        $oid = (int) $o['id'];
        $mark = static fn () => q('UPDATE orders SET low_at = ? WHERE id = ? AND low_at IS NULL', [now(), $oid]);

        $items = all(
            'SELECT i.grams, p.slug, p.name FROM order_items i JOIN products p ON p.id = i.product_id
              WHERE i.order_id = ? AND p.grind = 1 AND p.active = 1 ORDER BY i.grams DESC',
            [$oid]
        );
        if ($items === []) {
            $mark();
            continue;
        }
        // طلب أحدث من نفس الرقم = العميل اشترى تاني، مفيش داعي
        $newer = (int) scalar("SELECT COUNT(*) FROM orders WHERE phone = ? AND id > ? AND status <> 'cancelled'", [(string) $o['phone'], $oid]);
        if ($newer > 0) {
            $mark();
            continue;
        }
        $cid = $o['customer_id'] !== null ? (int) $o['customer_id'] : 0;
        if ($cid > 0 && (int) scalar("SELECT COUNT(*) FROM subscriptions WHERE customer_id = ? AND status = 'active'", [$cid]) > 0) {
            $mark();
            continue;
        }
        $grams = array_sum(array_map(static fn ($i) => (int) $i['grams'], $items));
        $days  = max(7, (int) round($grams / 1000 * low_days_per_kg()));
        $since = (int) ($o['done_at'] ?: $o['created_at']);
        $due   = $since + $days * 86400;
        if ($now < $due) {
            continue; // لسه
        }
        if ($now > $due + 20 * 86400) {
            $mark(); // فات وقته
            continue;
        }

        $targets = [];
        if ($cid > 0) {
            $targets = push_customer_targets($cid);
        }
        foreach (all('SELECT d.id, d.token FROM push_orders po JOIN push_devices d ON d.id = po.device_id WHERE po.order_id = ?', [$oid]) as $r) {
            $targets[] = ['token' => (string) $r['token'], 'device' => (int) $r['id']];
        }
        $uniq = [];
        foreach ($targets as $t) {
            $uniq[$t['device']] = $t;
        }
        $targets = array_values($uniq);
        $claim = $mark();
        if ($targets === [] || $claim->rowCount() !== 1 || !push_ready()) {
            continue;
        }
        $top = $items[0];
        [$ok] = push_send($targets, push_message(
            'البن قرب يخلص؟ ☕',
            'اطلب «' . $top['name'] . '» تاني قبل ما يخلص، وهيوصلك طازة.',
            'product/' . $top['slug'],
            'offers'
        ));
        $sent += $ok > 0 ? 1 : 0;
    }
    return $sent;
}
