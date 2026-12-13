<?php
declare(strict_types=1);

/* ===========================================================
   حسابات العملاء — دخول برقم الموبايل وكود تأكيد، من غير باسورد.
   =========================================================== */

function customer(): ?array
{
    if (empty($_SESSION['cid'])) {
        return null;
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
function customer_sign_in(array $row): array
{
    session_regenerate_id(true);
    $_SESSION['cid'] = (int) $row['id'];
    unset($_SESSION['_csrf']);
    q('UPDATE customers SET last_login = ? WHERE id = ?', [now(), (int) $row['id']]);
    return $row;
}

/** إنشاء حساب جديد. يرجع [ok, errorsOrRow]. */
function customer_register(string $name, string $phoneRaw, string $emailRaw, string $password, string $confirm, bool $terms): array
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
    if (mb_strlen($password) < 8) {
        $errors['password'] = 'كلمة المرور ٨ حروف على الأقل.';
    } elseif (preg_match('/[A-Za-z\x{0600}-\x{06FF}]/u', $password) !== 1 || preg_match('/\d/', $password) !== 1) {
        $errors['password'] = 'خليها حروف وأرقام مع بعض.';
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

    q(
        'INSERT INTO customers(phone, email, password_hash, name, terms_at, orders_count, created_at, last_login) VALUES(?,?,?,?,?,0,?,?)',
        [$phone, $email, password_hash($password, PASSWORD_DEFAULT), $name, now(), now(), now()]
    );
    $row = customer_by_phone((string) $phone);
    return [true, customer_sign_in($row ?? [])];
}

/** دخول بكلمة المرور مع حد للمحاولات. يرجع [ok, errorOrRow]. */
function customer_authenticate(string $identifier, string $password): array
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
    return [true, customer_sign_in($row)];
}

/** تغيير كلمة المرور بعد التأكد من الكود. */
function customer_set_password(int $id, string $password, string $confirm): array
{
    if (mb_strlen($password) < 8) {
        return [false, 'كلمة المرور ٨ حروف على الأقل.'];
    }
    if ($password !== $confirm) {
        return [false, 'كلمتين المرور مش زي بعض.'];
    }
    q('UPDATE customers SET password_hash = ? WHERE id = ?', [password_hash($password, PASSWORD_DEFAULT), $id]);
    return [true, ''];
}

function customer_logout(): void
{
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
