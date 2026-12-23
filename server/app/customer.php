<?php
declare(strict_types=1);

/* ===========================================================
   حسابات العملاء — دخول برقم الموبايل وكود تأكيد، من غير باسورد.
   =========================================================== */

function customer(): ?array
{
    if (empty($_SESSION['cid'])) {
        return remember_login();          // الجلسة راحت؟ نرجّعه من كوكي «فضّلني داخل»
    }
    $row = one('SELECT * FROM customers WHERE id = ?', [(int) $_SESSION['cid']]);
    if ($row === null) {
        unset($_SESSION['cid']);
    }
    return $row;
}

function customer_by_phone(string $phone): ?array
{
    return one('SELECT * FROM customers WHERE phone = ?', [$phone]);
}

function customer_by_email(string $email): ?array
{
    return one('SELECT * FROM customers WHERE email = ?', [mb_strtolower($email)]);
}

/** البحث برقم الموبايل أو الإيميل. */
function customer_by_identifier(string $identifier): ?array
{
    $phone = normalize_phone($identifier);
    if ($phone !== null) {
        return customer_by_phone($phone);
    }
    $email = valid_email($identifier);
    return $email !== null ? customer_by_email($email) : null;
}

/** تسجيل الجلسة لعميل. */
function customer_sign_in(array $row, bool $remember = true): array
{
    session_regenerate_id(true);
    $_SESSION['cid'] = (int) $row['id'];
    unset($_SESSION['_csrf']);
    q('UPDATE customers SET last_login = ? WHERE id = ?', [now(), (int) $row['id']]);
    if ($remember) {
        remember_issue((int) $row['id']);
    }
    return $row;
}

/** إنشاء حساب جديد. يرجع [ok, errorsOrRow]. */
function customer_register(string $name, string $phoneRaw, string $emailRaw, string $password, string $confirm, bool $terms, bool $signIn = true, bool $verify = false): array
{
    $errors = [];
    $name = clean_text($name, 60);
    if (mb_strlen($name) < 3) {
        $errors['name'] = 'اكتب اسمك بالكامل.';
    }
    $phone = normalize_phone($phoneRaw);
    if ($phone === null) {
        $errors['phone'] = 'رقم موبايل مصري صح، زي 01012345678.';
    }
    $email = null;
    if (trim($emailRaw) !== '') {
        $email = valid_email($emailRaw);
        if ($email === null) {
            $errors['email'] = 'الإيميل ده مش مظبوط.';
        } else {
            $email = mb_strtolower($email);
        }
    }
    if (mb_strlen($password) < 6) {
        $errors['password'] = 'كلمة المرور ٦ حروف على الأقل.';
    }
    if ($password !== $confirm) {
        $errors['confirm'] = 'كلمتين المرور مش زي بعض.';
    }
    if (!$terms) {
        $errors['terms'] = 'لازم توافق على الشروط وسياسة الخصوصية.';
    }
    $existing = $phone !== null ? customer_by_phone($phone) : null;
    if ($existing !== null && !empty($existing['password_hash'])) {
        $errors['phone'] = 'الرقم ده معمول بيه حساب. ادخل بيه أو اعمل كلمة مرور جديدة.';
    }
    if ($email !== null && customer_by_email($email) !== null) {
        $errors['email'] = 'الإيميل ده معمول بيه حساب.';
    }
    if ($errors !== []) {
        return [false, $errors];
    }

    // الرقم ده طلب قبل كده كضيف: نتأكد منه بكود قبل ما نديله كلمة مرور
    if ($existing !== null) {
        return [false, ['claim' => (int) $existing['id'], 'phone' => $phone, 'name' => $name, 'email' => $email, 'password' => $password]];
    }
    // تأكيد الرقم برسالة مفعّل: الحساب مابيتعملش غير بعد الكود (claim = 0 يعني حساب جديد)
    if ($verify) {
        return [false, ['claim' => 0, 'phone' => $phone, 'name' => $name, 'email' => $email, 'password' => $password]];
    }

    q(
        'INSERT INTO customers(phone, email, password_hash, name, terms_at, orders_count, created_at, last_login) VALUES(?,?,?,?,?,0,?,?)',
        [$phone, $email, password_hash($password, PASSWORD_DEFAULT), $name, now(), now(), now()]
    );
    $row = customer_by_phone((string) $phone);
    if (!$signIn) {
        return [true, $row ?? []];                 // التطبيق بيدّيله توكن بدل الجلسة
    }
    return [true, customer_sign_in($row ?? [])];
}

/** التحقق من الرقم وكلمة المرور مع حد للمحاولات، من غير جلسة. يرجع [ok, errorOrRow]. */
function customer_check_password(string $identifier, string $password): array
{
    $key = 'cust-login:' . mb_strtolower(trim($identifier)) . '|' . client_ip();
    if (!rate_limit($key, 6, 900, false) || !rate_limit('cust-login-ip:' . client_ip(), 20, 900, false)) {
        return [false, 'حاولت مرات كتير. استنى ربع ساعة وجرّب تاني.'];
    }
    $row  = customer_by_identifier($identifier);
    $hash = $row['password_hash'] ?? decoy_hash();
    $ok   = $hash !== null && password_verify($password, (string) $hash);

    if (!$ok || $row === null) {
        rate_limit($key, 6, 900);
        rate_limit('cust-login-ip:' . client_ip(), 20, 900);
        return [false, 'الرقم أو كلمة المرور غلط.'];
    }
    if (password_needs_rehash((string) $row['password_hash'], PASSWORD_DEFAULT)) {
        q('UPDATE customers SET password_hash = ? WHERE id = ?', [password_hash($password, PASSWORD_DEFAULT), (int) $row['id']]);
    }
    rate_reset($key);
    return [true, $row];
}

/** دخول بكلمة المرور مع حد للمحاولات. يرجع [ok, errorOrRow]. */
function customer_authenticate(string $identifier, string $password): array
{
    [$ok, $result] = customer_check_password($identifier, $password);
    if (!$ok) {
        return [false, $result];
    }
    return [true, customer_sign_in($result)];
}

/** تغيير كلمة المرور بعد التأكد من الكود. */
function customer_set_password(int $id, string $password, string $confirm): array
{
    if (mb_strlen($password) < 6) {
        return [false, 'كلمة المرور ٦ حروف على الأقل.'];
    }
    if ($password !== $confirm) {
        return [false, 'كلمتين المرور مش زي بعض.'];
    }
    q('UPDATE customers SET password_hash = ? WHERE id = ?', [password_hash($password, PASSWORD_DEFAULT), $id]);
    return [true, ''];
}

/**
 * مسح حساب العميل نهائيًا (شرط من جوجل بلاي ومن حق العميل).
 * بيانات التواصل والعنوان والمكان بتتمسح من الحساب ومن كل طلباته،
 * وبيفضل من الطلبات القديمة المبالغ والأصناف بس — من غير أي بيانات شخصية — للحسابات.
 * مابنمسحش لو فيه طلب لسه شغّال، علشان مانضيّعش عنوان طلب في الطريق.
 * يرجع [ok, message].
 */
function customer_delete(int $id): array
{
    $me = one('SELECT * FROM customers WHERE id = ?', [$id]);
    if ($me === null) {
        return [false, 'الحساب ده مش موجود.'];
    }
    $phone = (string) $me['phone'];
    $email = (string) ($me['email'] ?? '');

    $active = (int) scalar(
        "SELECT COUNT(*) FROM orders WHERE (customer_id = ? OR phone = ?) AND status IN ('new','preparing','ready','shipping')",
        [$id, $phone]
    );
    if ($active > 0) {
        return [false, 'عندك طلب لسه شغّال. استنى لما يوصلك وبعدين امسح الحساب.'];
    }

    db()->beginTransaction();
    try {
        q(
            "UPDATE orders SET customer = 'عميل محذوف', phone = 'deleted', address = NULL, note = NULL,
                    lat = NULL, lng = NULL, customer_id = NULL,
                    gift_name = NULL, gift_phone = NULL, gift_message = NULL
              WHERE customer_id = ? OR phone = ?",
            [$id, $phone]
        );
        q('UPDATE orders SET referrer_id = NULL WHERE referrer_id = ?', [$id]);
        q('DELETE FROM subscriptions WHERE customer_id = ?', [$id]);
        q('DELETE FROM remember_tokens WHERE customer_id = ?', [$id]);
        q('DELETE FROM api_tokens WHERE customer_id = ?', [$id]);
        push_forget_customer($id);
        q('DELETE FROM api_flows WHERE customer_id = ?', [$id]);
        q('DELETE FROM otp_codes WHERE phone = ?', [$phone]);
        q('DELETE FROM stock_alerts WHERE phone = ?', [$phone]);
        q('DELETE FROM messages WHERE target = ?', [$phone]);
        if ($email !== '') {
            q('DELETE FROM messages WHERE target = ?', [$email]);
        }
        q('DELETE FROM customers WHERE id = ?', [$id]);
        db()->commit();
    } catch (Throwable $e) {
        db()->rollBack();
        throw $e;
    }
    audit('customer', 'customer_delete', 'حساب اتمسح بطلب صاحبه');
    return [true, 'مسحنا حسابك وكل بياناتك الشخصية.'];
}

function customer_logout(): void
{
    remember_forget();
    unset($_SESSION['cid']);
    session_regenerate_id(true);
}

/** حفظ بيانات العميل بعد كل طلب علشان المرة الجاية تبقى أسرع. */
function customer_remember(array $order): void
{
    $phone = (string) $order['phone'];
    $row   = customer_by_phone($phone);
    if ($row === null) {
        q(
            'INSERT INTO customers(phone, name, address, lat, lng, orders_count, created_at) VALUES(?,?,?,?,?,1,?)',
            [$phone, $order['customer'], $order['address'], $order['lat'], $order['lng'], now()]
        );
        return;
    }
    q(
        'UPDATE customers SET name = ?, address = COALESCE(?, address), lat = COALESCE(?, lat), lng = COALESCE(?, lng), orders_count = orders_count + 1 WHERE id = ?',
        [$order['customer'], $order['address'], $order['lat'], $order['lng'], (int) $row['id']]
    );
}

/** طلبات العميل. */
function customer_orders(int $customerId, string $phone, int $limit = 20): array
{
    return all(
        'SELECT * FROM orders WHERE customer_id = ? OR phone = ? ORDER BY id DESC LIMIT ' . (int) $limit,
        [$customerId, $phone]
    );
}

/** الطلبات اللي لسه شغّالة لرقم موبايل (للتتبع السريع). */
function active_orders_for_phone(string $phone): array
{
    return all(
        "SELECT * FROM orders WHERE phone = ? AND status IN ('new','preparing','ready','shipping') ORDER BY id DESC LIMIT 5",
        [$phone]
    );
}

/* ================= فضّلني داخل (كوكي طويلة المدى) ================= */

const REMEMBER_COOKIE = 'badr_rm';
const REMEMBER_DAYS   = 180;

/** إنشاء توكن تذكُّر وحفظه في كوكي. */
function remember_issue(int $customerId): void
{
    $selector  = bin2hex(random_bytes(9));
    $validator = bin2hex(random_bytes(32));
    $expires   = now() + (REMEMBER_DAYS * 86400);

    q(
        'INSERT INTO remember_tokens(customer_id, selector, validator_hash, expires_at, created_at, used_at) VALUES(?,?,?,?,?,?)',
        [$customerId, $selector, hash('sha256', $validator), $expires, now(), now()]
    );
    // مش أكتر من ٨ أجهزة محفوظة للعميل الواحد
    q(
        'DELETE FROM remember_tokens WHERE customer_id = ? AND id NOT IN
         (SELECT id FROM remember_tokens WHERE customer_id = ? ORDER BY id DESC LIMIT 8)',
        [$customerId, $customerId]
    );
    remember_cookie($selector . ':' . $validator, $expires);
}

/** كتابة أو مسح الكوكي. */
function remember_cookie(string $value, int $expires): void
{
    if (headers_sent()) {
        return;
    }
    setcookie(REMEMBER_COOKIE, $value, [
        'expires'  => $expires,
        'path'     => '/',
        'secure'   => is_https(),
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
}

/** مسح توكن الجهاز الحالي. */
function remember_forget(): void
{
    $raw = (string) ($_COOKIE[REMEMBER_COOKIE] ?? '');
    if ($raw !== '' && str_contains($raw, ':')) {
        [$selector] = explode(':', $raw, 2);
        q('DELETE FROM remember_tokens WHERE selector = ?', [preg_replace('/[^a-f0-9]/', '', $selector) ?? '']);
    }
    remember_cookie('', now() - 3600);
}

/**
 * محاولة الدخول من الكوكي. بترجع صف العميل أو null.
 * التوكن بيتغيّر مع كل استخدام، فلو حد سرق الكوكي القديمة مابتنفعش.
 */
function remember_login(): ?array
{
    $raw = (string) ($_COOKIE[REMEMBER_COOKIE] ?? '');
    if ($raw === '' || !str_contains($raw, ':')) {
        return null;
    }
    [$selector, $validator] = explode(':', $raw, 2);
    $selector  = preg_replace('/[^a-f0-9]/', '', $selector) ?? '';
    $validator = preg_replace('/[^a-f0-9]/', '', $validator) ?? '';
    if (strlen($selector) !== 18 || strlen($validator) !== 64) {
        remember_cookie('', now() - 3600);
        return null;
    }

    $row = one('SELECT * FROM remember_tokens WHERE selector = ?', [$selector]);
    if ($row === null) {
        remember_cookie('', now() - 3600);
        return null;
    }
    if ((int) $row['expires_at'] < now() || !hash_equals((string) $row['validator_hash'], hash('sha256', $validator))) {
        q('DELETE FROM remember_tokens WHERE selector = ?', [$selector]);
        remember_cookie('', now() - 3600);
        return null;
    }

    $customer = one('SELECT * FROM customers WHERE id = ?', [(int) $row['customer_id']]);
    if ($customer === null) {
        q('DELETE FROM remember_tokens WHERE selector = ?', [$selector]);
        remember_cookie('', now() - 3600);
        return null;
    }

    // تدوير التوكن
    $fresh   = bin2hex(random_bytes(32));
    $expires = now() + (REMEMBER_DAYS * 86400);
    q(
        'UPDATE remember_tokens SET validator_hash = ?, expires_at = ?, used_at = ? WHERE id = ?',
        [hash('sha256', $fresh), $expires, now(), (int) $row['id']]
    );
    remember_cookie($selector . ':' . $fresh, $expires);

    session_regenerate_id(true);
    $_SESSION['cid'] = (int) $customer['id'];
    unset($_SESSION['_csrf']);
    return $customer;
}

/** تنضيف التوكنات المنتهية. */
function remember_gc(): void
{
    q('DELETE FROM remember_tokens WHERE expires_at < ?', [now()]);
}

/* ================= قايمة العملاء في لوحة الإدارة ================= */

/**
 * بحث وفلترة العملاء مع إحصائياتهم.
 *
 * @param array{q?:string,has?:string,branch?:int,sort?:string} $f
 * @return array{rows:array<int,array<string,mixed>>,total:int}
 */
function customers_board(array $f = [], int $page = 1, int $per = 40): array
{
    $q      = trim((string) ($f['q'] ?? ''));
    $has    = (string) ($f['has'] ?? '');
    $branch = (int) ($f['branch'] ?? 0);
    $sort   = (string) ($f['sort'] ?? 'new');

    $where  = ['1 = 1'];
    $params = [];

    if ($q !== '') {
        $where[]  = '(c.name LIKE ? OR c.phone LIKE ? OR c.email LIKE ?)';
        $like     = '%' . $q . '%';
        $params[] = $like;
        $params[] = $like;
        $params[] = $like;
    }
    if ($has === 'email') {
        $where[] = "c.email IS NOT NULL AND c.email <> ''";
    } elseif ($has === 'account') {
        $where[] = 'c.password_hash IS NOT NULL';
    } elseif ($has === 'orders') {
        $where[] = '(SELECT COUNT(*) FROM orders o WHERE o.phone = c.phone) > 0';
    } elseif ($has === 'gift') {
        $where[] = 'c.rewards > 0';
    }
    // مستخدم الفرع يشوف عملاء فرعه بس
    if ($branch > 0) {
        $where[]  = 'EXISTS (SELECT 1 FROM orders o WHERE o.phone = c.phone AND o.branch = ?)';
        $params[] = $branch;
    }

    $order = match ($sort) {
        'gift'  => 'c.rewards DESC, c.id DESC',
        'spend' => 'spent DESC, c.id DESC',
        'count' => 'orders_done DESC, c.id DESC',
        'name'  => 'c.name COLLATE NOCASE ASC',
        default => 'c.id DESC',
    };
    if (db_driver() === 'mysql' && $sort === 'name') {
        $order = 'c.name ASC';
    }

    $sql = 'SELECT c.*,
              (SELECT COUNT(*) FROM orders o WHERE o.phone = c.phone AND o.status <> \'cancelled\') AS orders_done,
              (SELECT COALESCE(SUM(o.total), 0) FROM orders o WHERE o.phone = c.phone AND o.status <> \'cancelled\') AS spent,
              (SELECT MAX(o.created_at) FROM orders o WHERE o.phone = c.phone) AS last_order
            FROM customers c
            WHERE ' . implode(' AND ', $where) . '
            ORDER BY ' . $order;

    $total = (int) (scalar('SELECT COUNT(*) FROM customers c WHERE ' . implode(' AND ', $where), $params) ?? 0);
    $rows  = all($sql . ' LIMIT ' . (int) $per . ' OFFSET ' . (int) (($page - 1) * $per), $params);

    return ['rows' => $rows, 'total' => $total];
}

/** كل العملاء بالفلاتر دي من غير صفحات — للتصدير. */
function customers_all(array $f = []): array
{
    return customers_board($f, 1, 100000)['rows'];
}

/** أرقام سريعة فوق الصفحة. */
function customers_stats(int $branch = 0): array
{
    $extra  = $branch > 0 ? ' AND EXISTS (SELECT 1 FROM orders o WHERE o.phone = c.phone AND o.branch = ' . (int) $branch . ')' : '';
    $month  = now() - (30 * 86400);
    return [
        'all'     => (int) (scalar('SELECT COUNT(*) FROM customers c WHERE 1 = 1' . $extra) ?? 0),
        'emails'  => (int) (scalar("SELECT COUNT(*) FROM customers c WHERE c.email IS NOT NULL AND c.email <> ''" . $extra) ?? 0),
        'account' => (int) (scalar('SELECT COUNT(*) FROM customers c WHERE c.password_hash IS NOT NULL' . $extra) ?? 0),
        'new30'   => (int) (scalar('SELECT COUNT(*) FROM customers c WHERE c.created_at >= ?' . $extra, [$month]) ?? 0),
    ];
}

/** تسليم هدية للعميل: بننقص واحدة ونسجّلها. */
function reward_give(int $customerId, string $actor): bool
{
    $row = one('SELECT id, phone, name, rewards, rewards_given FROM customers WHERE id = ?', [$customerId]);
    if ($row === null || (int) $row['rewards'] < 1) {
        return false;
    }
    q(
        'UPDATE customers SET rewards = rewards - 1, rewards_given = rewards_given + 1, reward_at = ? WHERE id = ?',
        [now(), $customerId]
    );
    audit($actor, 'reward_given', ($row['name'] ?: $row['phone']) . ' — فاضل ' . ((int) $row['rewards'] - 1));
    return true;
}

/** إلغاء كل هدايا العميل من غير تسليم. */
function reward_clear(int $customerId, string $actor): bool
{
    $row = one('SELECT id, phone, name, rewards FROM customers WHERE id = ?', [$customerId]);
    if ($row === null || (int) $row['rewards'] < 1) {
        return false;
    }
    q('UPDATE customers SET rewards = 0, reward_at = ? WHERE id = ?', [now(), $customerId]);
    audit($actor, 'reward_cleared', ($row['name'] ?: $row['phone']) . ' — اتلغت ' . (int) $row['rewards']);
    return true;
}

/** أرقام صفحة الهدايا. */
function rewards_stats(int $branch = 0): array
{
    $extra = $branch > 0 ? ' AND EXISTS (SELECT 1 FROM orders o WHERE o.phone = c.phone AND o.branch = ' . (int) $branch . ')' : '';
    return [
        'waiting'  => (int) (scalar('SELECT COUNT(*) FROM customers c WHERE c.rewards > 0' . $extra) ?? 0),
        'gifts'    => (int) (scalar('SELECT COALESCE(SUM(c.rewards), 0) FROM customers c WHERE 1 = 1' . $extra) ?? 0),
        'given'    => (int) (scalar('SELECT COALESCE(SUM(c.rewards_given), 0) FROM customers c WHERE 1 = 1' . $extra) ?? 0),
        'close'    => (int) (scalar('SELECT COUNT(*) FROM customers c WHERE c.stamps = ?' . $extra, [stamps_needed() - 1]) ?? 0),
    ];
}
