<?php
declare(strict_types=1);

/* ================= حساب العميل والتتبع ================= */

function page_login(): void
{
    if (customer() !== null) {
        redirect(r_raw('orders'));
    }
    $tab = ($_GET['tab'] ?? '') === 'register' ? 'register' : 'login';
    $errors = $_SESSION['auth_errors'] ?? [];
    unset($_SESSION['auth_errors']);
    render('login', [
        'tab'    => $tab,
        'errors' => $errors,
        'title'  => $tab === 'register' ? t('إنشاء حساب') : t('تسجيل الدخول'),
    ]);
}

/** دخول برقم الموبايل أو الإيميل وكلمة المرور. */
function action_login(): void
{
    $identifier = clean_text($_POST['identifier'] ?? '', 80);
    $password   = (string) ($_POST['password'] ?? '');

    [$ok, $result] = customer_authenticate($identifier, $password);
    if (!$ok) {
        keep_old(['identifier' => $identifier]);
        flash((string) $result, 'warn');
        redirect(r_raw('login'));
    }
    audit('customer', 'customer_login', 'دخول عميل');
    flash(t('أهلاً بيك تاني.'));
    redirect(r_raw('orders'));
}

/** إنشاء حساب جديد. */
function action_register(): void
{
    [$ok, $result] = customer_register(
        (string) ($_POST['name'] ?? ''),
        (string) ($_POST['phone'] ?? ''),
        (string) ($_POST['email'] ?? ''),
        (string) ($_POST['password'] ?? ''),
        (string) ($_POST['password_confirm'] ?? ''),
        isset($_POST['terms']),
        true,
        signup_code_on()
    );
    // رقم عليه طلبات قديمة، أو تأكيد الرقم برسالة مفعّل: كود تأكيد الأول
    if (!$ok && isset($result['claim'])) {
        [$sent, $message] = otp_send((string) $result['phone'], $result['email'] ?: null, signup_via(), 'signup');
        if ($sent) {
            // كلمة المرور مابتتخزنش كنص في ملف الجلسة — الهاش بس
            $result['password_hash'] = password_hash((string) $result['password'], PASSWORD_DEFAULT);
            unset($result['password']);
            $_SESSION['claim'] = $result;
            flash((int) $result['claim'] === 0
                ? t('بعتنالك رسالة فيها كود على رقمك. اكتبه وحسابك يبقى جاهز.')
                : t('الرقم ده عليه طلبات قبل كده. بعتنالك كود عليه، أكّده وحسابك يبقى جاهز.'));
            redirect(r_raw('claim'));
        }
        flash($message, 'warn');
        redirect(r_raw('login', ['tab' => 'register']));
    }

    if (!$ok) {
        $_SESSION['auth_errors'] = $result;
        keep_old([
            'name'  => (string) ($_POST['name'] ?? ''),
            'phone' => (string) ($_POST['phone'] ?? ''),
            'email' => (string) ($_POST['email'] ?? ''),
        ]);
        redirect(r_raw('login', ['tab' => 'register']));
    }
    audit('customer', 'customer_register', 'حساب جديد');
    if (is_array($result)) {
        mail_welcome($result);                     // رسالة ترحيب على الإيميل
    }
    flash(t('أهلاً بيك في بدر الدين. حسابك جاهز.'));
    redirect(r_raw('orders'));
}

function action_logout(): void
{
    customer_logout();
    flash(t('خرجت من حسابك.'));
    redirect(r_raw('home'));
}

/* ---------- نسيت كلمة المرور ---------- */

function page_forgot(): void
{
    if (customer() !== null) {
        redirect(r_raw('profile'));
    }
    $stage = $_SESSION['forgot']['stage'] ?? 'ask';
    render('forgot', [
        'stage'   => in_array($stage, ['ask', 'code', 'reset'], true) ? $stage : 'ask',
        'pending' => $_SESSION['forgot'] ?? [],
        'channel' => otp_channel(),
        'title'   => t('نسيت كلمة المرور'),
    ]);
}

/** الخطوة ١: الرقم أو الإيميل ← كود على الموبايل. */
function action_forgot_start(): void
{
    $identifier = clean_text($_POST['identifier'] ?? '', 80);
    $row = customer_by_identifier($identifier);

    // نفس الرسالة في الحالتين علشان محدش يعرف الأرقام المسجّلة
    if ($row === null) {
        flash(t('لو الرقم ده عندنا، هيوصلك كود دلوقتي.'), 'ok');
        redirect(r_raw('forgot'));
    }

    // الإيميل هو الأساس في استرجاع كلمة المرور، والموبايل بديل لو مفيش إيميل
    $email = valid_email((string) ($row['email'] ?? '')) ;
    $via   = $email !== null && smtp_ready() ? 'email' : null;

    [$ok, $message] = otp_send((string) $row['phone'], $email, $via, 'reset');
    if (!$ok) {
        flash($message, 'warn');
        redirect(r_raw('forgot'));
    }
    $_SESSION['forgot'] = [
        'stage' => 'code',
        'cid'   => (int) $row['id'],
        'phone' => $row['phone'],
        'where' => $via === 'email' ? mask_email((string) $email) : mask_phone((string) $row['phone']),
    ];
    flash($via === 'email'
        ? t('بعتنالك الكود على الإيميل. بُص في سبام كمان لو مالقتهوش.')
        : t('لو الرقم ده عندنا، هيوصلك كود دلوقتي.'));
    redirect(r_raw('forgot'));
}

/** الخطوة ٢: الكود. */
function action_forgot_verify(): void
{
    $pending = $_SESSION['forgot'] ?? null;
    if ($pending === null || ($pending['stage'] ?? '') !== 'code') {
        redirect(r_raw('forgot'));
    }
    [$ok, $error] = otp_verify((string) $pending['phone'], clean_text($_POST['code'] ?? '', 10));
    if (!$ok) {
        flash($error, 'warn');
        redirect(r_raw('forgot'));
    }
    $_SESSION['forgot']['stage'] = 'reset';
    redirect(r_raw('forgot'));
}

/** الخطوة ٣: كلمة مرور جديدة. */
function action_forgot_reset(): void
{
    $pending = $_SESSION['forgot'] ?? null;
    if ($pending === null || ($pending['stage'] ?? '') !== 'reset') {
        redirect(r_raw('forgot'));
    }
    [$ok, $error] = customer_set_password(
        (int) $pending['cid'],
        (string) ($_POST['password'] ?? ''),
        (string) ($_POST['password_confirm'] ?? '')
    );
    if (!$ok) {
        flash($error, 'warn');
        redirect(r_raw('forgot'));
    }
    unset($_SESSION['forgot']);
    $row = one('SELECT * FROM customers WHERE id = ?', [(int) $pending['cid']]);
    if ($row !== null) {
        customer_sign_in($row);
    }
    audit('customer', 'customer_password_reset', '');
    flash(t('غيّرنا كلمة المرور ودخلناك على حسابك.'));
    redirect(r_raw('orders'));
}

/* ---------- صفحات الحساب ---------- */

function page_orders(): void
{
    $me = customer();
    if ($me === null) {
        flash(t('ادخل بحسابك الأول علشان تشوف طلباتك.'), 'warn');
        redirect(r_raw('login'));
    }
    render('orders', [
        'me'     => $me,
        'orders' => customer_orders((int) $me['id'], (string) $me['phone']),
        'title'  => t('طلباتي'),
    ]);
}

function page_profile(): void
{
    $me = customer();
    if ($me === null) {
        redirect(r_raw('login'));
    }
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
        $name    = clean_text($_POST['name'] ?? '', 60);
        $address = clean_multiline($_POST['address'] ?? '', 300);
        $emailIn = trim((string) ($_POST['email'] ?? ''));
        $email   = $emailIn === '' ? null : valid_email($emailIn);
        if ($emailIn !== '' && $email === null) {
            flash(t('الإيميل ده مش مظبوط.'), 'warn');
            redirect(r_raw('profile'));
        }
        if ($email !== null) {
            $clash = customer_by_email($email);
            if ($clash !== null && (int) $clash['id'] !== (int) $me['id']) {
                flash(t('الإيميل ده معمول بيه حساب تاني.'), 'warn');
                redirect(r_raw('profile'));
            }
        }
        q('UPDATE customers SET name = ?, address = ?, email = ? WHERE id = ?', [
            $name !== '' ? $name : null,
            $address !== '' ? $address : null,
            $email !== null ? mb_strtolower($email) : null,
            (int) $me['id'],
        ]);

        // تغيير كلمة المرور لو كتبها
        $new = (string) ($_POST['password'] ?? '');
        if ($new !== '') {
            if (!password_verify((string) ($_POST['current'] ?? ''), (string) ($me['password_hash'] ?? ''))) {
                flash(t('كلمة المرور الحالية غلط.'), 'warn');
                redirect(r_raw('profile'));
            }
            [$ok, $error] = customer_set_password((int) $me['id'], $new, (string) ($_POST['password_confirm'] ?? ''));
            if (!$ok) {
                flash($error, 'warn');
                redirect(r_raw('profile'));
            }
        }
        flash(t('حفظنا بياناتك.'));
        redirect(r_raw('profile'));
    }
    render('profile', ['me' => $me, 'title' => t('حسابي')]);
}

/** حفظ أو مسح مكان العميل من صفحة حسابي. */
function action_profile_place(): void
{
    $me = customer();
    if ($me === null) {
        redirect(r_raw('login'));
    }
    csrf_check();

    if (!empty($_POST['clear'])) {
        q('UPDATE customers SET lat = NULL, lng = NULL WHERE id = ?', [(int) $me['id']]);
        flash(t('مسحنا مكانك المحفوظ.'));
        redirect(r_raw('profile'));
    }

    $lat = is_numeric($_POST['lat'] ?? null) ? (float) $_POST['lat'] : null;
    $lng = is_numeric($_POST['lng'] ?? null) ? (float) $_POST['lng'] : null;
    if ($lat === null || $lng === null || abs($lat) > 90 || abs($lng) > 180) {
        flash(t('اضغط «خد مكاني الحالي» الأول.'), 'warn');
        redirect(r_raw('profile'));
    }

    q('UPDATE customers SET lat = ?, lng = ? WHERE id = ?', [$lat, $lng, (int) $me['id']]);
    flash(t('حفظنا مكانك. هنحسب بيه وقت التوصيل.'));
    redirect(r_raw('profile'));
}

/* ---------- تتبع سريع برقم الموبايل ---------- */

function action_track_phone(): void
{
    $phone = normalize_phone(clean_text($_POST['phone'] ?? '', 20));
    if (!rate_limit('trackphone:' . client_ip(), 12, 600)) {
        flash(t('حاولت مرات كتير. استنى شوية.'), 'warn');
        redirect(r_raw('track'));
    }
    if ($phone === null) {
        flash(t('اكتب رقم موبايل مصري صح.'), 'warn');
        redirect(r_raw('track'));
    }
    $orders = active_orders_for_phone($phone);
    if ($orders === []) {
        flash(t('مفيش طلب شغّال على الرقم ده دلوقتي.'), 'warn');
        redirect(r_raw('track'));
    }
    if (count($orders) === 1) {
        redirect(r_raw('track', ['t' => $orders[0]['token']]));
    }
    $_SESSION['track_list'] = array_map(static fn($o) => (string) $o['token'], $orders);
    redirect(r_raw('track'));
}

/* ---------- الشروط والخصوصية ---------- */

function page_terms(): void
{
    render('terms', ['title' => t('الشروط والأحكام')]);
}

function page_privacy(): void
{
    render('privacy', ['title' => t('سياسة الخصوصية')]);
}

/* ---------- تأكيد رقم عليه طلبات قديمة ---------- */

function page_claim(): void
{
    if (empty($_SESSION['claim'])) {
        redirect(r_raw('login', ['tab' => 'register']));
    }
    render('claim', [
        'phone'   => (string) $_SESSION['claim']['phone'],
        'isNew'   => (int) ($_SESSION['claim']['claim'] ?? 0) === 0,
        'channel' => signup_via(),
        'title'   => t('أكّد رقمك'),
    ]);
}

function action_claim_verify(): void
{
    $pending = $_SESSION['claim'] ?? null;
    if ($pending === null) {
        redirect(r_raw('login', ['tab' => 'register']));
    }
    if (empty($pending['password_hash'])) {
        unset($_SESSION['claim']);
        flash(t('ابدأ إنشاء الحساب من الأول لو سمحت.'), 'warn');
        redirect(r_raw('login', ['tab' => 'register']));
    }
    [$ok, $error] = otp_verify((string) $pending['phone'], clean_text($_POST['code'] ?? '', 10));
    if (!$ok) {
        flash($error, 'warn');
        redirect(r_raw('claim'));
    }
    $claimId = (int) $pending['claim'];
    if ($claimId === 0) {
        // حساب جديد بعد تأكيد الرقم. بنراجع تاني لأن ممكن حد سبق وعمل حساب بنفس الرقم أو الإيميل
        $phone    = (string) $pending['phone'];
        $existing = customer_by_phone($phone);
        $email    = $pending['email'] ?: null;
        if (($existing !== null && !empty($existing['password_hash']))
            || ($email !== null && ($byEmail = customer_by_email((string) $email)) !== null && (int) $byEmail['id'] !== (int) ($existing['id'] ?? 0))) {
            unset($_SESSION['claim']);
            flash(t('الرقم أو الإيميل ده اتعمل بيه حساب. ادخل بيه أو اعمل كلمة مرور جديدة.'), 'warn');
            redirect(r_raw('login'));
        }
        if ($existing !== null) {
            $claimId = (int) $existing['id'];   // طلب كضيف في النص: نربطه بنفس الحساب
        } else {
            q(
                'INSERT INTO customers(phone, email, password_hash, name, terms_at, orders_count, created_at, last_login) VALUES(?,?,?,?,?,0,?,?)',
                [$phone, $email, (string) $pending['password_hash'], (string) $pending['name'], now(), now(), now()]
            );
            $row = customer_by_phone($phone);
            unset($_SESSION['claim']);
            if ($row !== null) {
                customer_sign_in($row);
                mail_welcome($row);
            }
            audit('customer', 'customer_register', 'حساب جديد (الرقم متأكد برسالة)');
            flash(t('أهلاً بيك في بدر الدين. حسابك جاهز.'));
            redirect(r_raw('orders'));
        }
    }
    q(
        'UPDATE customers SET password_hash = ?, name = COALESCE(?, name), email = COALESCE(?, email), terms_at = ? WHERE id = ?',
        [(string) ($pending['password_hash'] ?? ''), $pending['name'] ?: null, $pending['email'] ?: null, now(), $claimId]
    );
    $row = one('SELECT * FROM customers WHERE id = ?', [$claimId]);
    unset($_SESSION['claim']);
    if ($row !== null) {
        customer_sign_in($row);
        mail_welcome($row);
    }
    audit('customer', 'customer_claim', 'ربط حساب برقم عليه طلبات');
    flash(t('تمام، حسابك جاهز وطلباتك القديمة ظهرت.'));
    redirect(r_raw('orders'));
}

function action_claim_resend(): void
{
    $pending = $_SESSION['claim'] ?? null;
    if ($pending === null) {
        redirect(r_raw('login'));
    }
    [$ok, $message] = otp_send((string) $pending['phone'], $pending['email'] ?: null, signup_via(), 'signup');
    flash($message, $ok ? 'ok' : 'warn');
    redirect(r_raw('claim'));
}

/* ---------- مسح الحساب (شرط جوجل بلاي: لينك على الويب كمان) ---------- */

function page_delete_account(): void
{
    $me = customer();
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
        if ($me === null) {
            redirect(r_raw('login'));
        }
        if (!rate_limit('delete-web:' . client_ip(), 10, 3600)) {
            flash(t('محاولات كتير. استنى شوية.'), 'warn');
            redirect(r_raw('delete'));
        }
        if (empty($_POST['sure']) || !password_verify((string) ($_POST['password'] ?? ''), (string) ($me['password_hash'] ?? ''))) {
            flash(t('كلمة المرور غلط، أو ماعلّمتش على التأكيد.'), 'warn');
            redirect(r_raw('delete'));
        }
        [$ok, $message] = customer_delete((int) $me['id']);
        if (!$ok) {
            flash($message, 'warn');
            redirect(r_raw('delete'));
        }
        remember_forget();
        unset($_SESSION['cid']);
        session_regenerate_id(true);
        flash($message);
        redirect(r_raw('home'));
    }
    render('delete_account', ['me' => $me, 'title' => t('مسح الحساب')]);
}



/* ---------------- اشتراك البن (الموقع) ---------------- */

function action_sub_create(): void
{
    $me = customer();
    if ($me === null) {
        redirect(r_raw('login'));
    }
    if (!rate_limit('subs:' . (int) $me['id'], 30, 3600, false)) {
        flash(t('محاولات كتير، جرّب بعد شوية.'), 'warn');
        redirect(r_raw('profile'));
    }
    $pid = (int) ($_POST['product_id'] ?? 0);
    $grind = isset($_POST['grind']) && is_string($_POST['grind']) ? (string) $_POST['grind'] : null;
    [$ok, $message] = sub_create(
        $me,
        $pid,
        (int) ($_POST['grams'] ?? 0),
        $grind,
        (int) ($_POST['every_days'] ?? 0),
        (string) ($_POST['fulfilment'] ?? 'delivery'),
        current_branch(),
        (int) ($_POST['start_in_days'] ?? 1),
        clean_multiline($_POST['address'] ?? '', 300)
    );
    flash($message, $ok ? 'ok' : 'warn');
    if ($ok) {
        redirect(r_raw('profile') . '#subs');
    }
    $p = one('SELECT slug FROM products WHERE id = ?', [$pid]);
    redirect($p !== null ? r_raw('product', ['slug' => $p['slug']]) : r_raw('shop'));
}

function action_sub_update(): void
{
    $me = customer();
    if ($me === null) {
        redirect(r_raw('login'));
    }
    if (!rate_limit('subs:' . (int) $me['id'], 60, 3600, false)) {
        flash(t('محاولات كتير، جرّب بعد شوية.'), 'warn');
        redirect(r_raw('profile'));
    }
    [$ok, $message] = sub_action(
        (int) $me['id'],
        (int) ($_POST['id'] ?? 0),
        (string) ($_POST['action'] ?? ''),
        (int) ($_POST['every_days'] ?? 0)
    );
    flash($message, $ok ? 'ok' : 'warn');
    redirect(r_raw('profile') . '#subs');
}
