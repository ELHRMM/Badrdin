<?php
declare(strict_types=1);

/** تجهيز حساب المالك أول مرة من متغيرات البيئة. */
function ensure_owner(): void
{
    if ((int) scalar('SELECT COUNT(*) FROM users') > 0) {
        return;
    }
    $user = (string) env('ADMIN_USER', 'owner');
    $pass = (string) env('ADMIN_PASSWORD', '');
    if (strlen($pass) < 12) {
        return; // بدون باسورد قوي لا يُنشأ حساب
    }
    q(
        'INSERT INTO users(username, name, password_hash, role, active, created_at) VALUES(?,?,?,?,1,?)',
        [$user, 'OWNER', password_hash($pass, PASSWORD_DEFAULT), 'owner', now()]
    );
    audit('system', 'user_create', "تم إنشاء حساب $user من إعدادات السيرفر");
}

function auth_user(): ?array
{
    static $cached = null;
    if ($cached !== null && (int) ($_SESSION['uid'] ?? 0) === (int) $cached['id']) {
        return $cached;
    }
    if (empty($_SESSION['uid'])) {
        // جهاز فرع اتسجّل عليه قبل كده: بيرجع يدخل لوحده من غير باسورد
        $user = admin_keep_resume();
        return $cached = $user;
    }
    $user = one('SELECT * FROM users WHERE id = ? AND active = 1', [(int) $_SESSION['uid']]);
    if ($user === null) {
        auth_logout();
        return null;
    }
    // الخمول بيقفل جلسة الـOWNER بس؛ مستخدمين الفروع فاضلين داخلين على جهاز الفرع
    $idle = app_config('limits')['session_idle'];
    if (!admin_keeps($user) && ($_SESSION['last_seen'] ?? 0) + $idle < now()) {
        auth_logout();
        return null;
    }
    $_SESSION['last_seen'] = now();
    return $cached = $user;
}

/* ---------- دخول دايم لأجهزة الفروع ---------- */

/** مستخدمين الفروع (اللي المالك بيعملهم) جلستهم مابتنتهيش. */
function admin_keeps(array $user): bool
{
    return ($user['role'] ?? '') !== 'owner';
}

function admin_keep_table(): void
{
    $mysql = db_driver() === 'mysql';
    $pk    = $mysql ? 'INT AUTO_INCREMENT PRIMARY KEY' : 'INTEGER PRIMARY KEY AUTOINCREMENT';
    $txt   = $mysql ? 'VARCHAR(191)' : 'TEXT';
    q("CREATE TABLE IF NOT EXISTS admin_keep (
        id $pk,
        user_id INT NOT NULL,
        selector $txt NOT NULL UNIQUE,
        validator_hash $txt NOT NULL,
        created_at INT NOT NULL,
        used_at INT NOT NULL
    )");
    try {
        q('CREATE INDEX idx_admin_keep_user ON admin_keep(user_id)');
    } catch (PDOException $e) {
        // الفهرس موجود
    }
}

const ADMIN_KEEP_COOKIE = 'badr_keep';

function admin_keep_cookie(string $value, int $expires): void
{
    if (headers_sent()) {
        return;
    }
    setcookie(ADMIN_KEEP_COOKIE, $value, [
        'expires'  => $expires,
        'path'     => '/',
        'secure'   => is_https(),
        'httponly' => true,
        'samesite' => 'Strict',
    ]);
}

/** بعد دخول ناجح لمستخدم فرع: مفتاح عشوائي على الجهاز، والسيرفر شايل بصمته بس. */
function admin_keep_issue(int $userId): void
{
    $selector  = bin2hex(random_bytes(12));
    $validator = bin2hex(random_bytes(32));
    q('INSERT INTO admin_keep(user_id, selector, validator_hash, created_at, used_at) VALUES(?,?,?,?,?)',
      [$userId, $selector, hash('sha256', $validator), now(), now()]);
    // المتصفحات مابتقبلش كوكي أطول من ٤٠٠ يوم — بنجدّدها مع كل استخدام فمابتخلصش
    admin_keep_cookie($selector . ':' . $validator, now() + 400 * 86400);
}

/** يرجّع المستخدم من مفتاح الجهاز لو صالح، ويفتحله جلسة جديدة. */
function admin_keep_resume(): ?array
{
    $raw = (string) ($_COOKIE[ADMIN_KEEP_COOKIE] ?? '');
    if (!preg_match('/^([a-f0-9]{24}):([a-f0-9]{64})$/', $raw, $m)) {
        return null;
    }
    $row = one('SELECT * FROM admin_keep WHERE selector = ?', [$m[1]]);
    if ($row === null || !hash_equals((string) $row['validator_hash'], hash('sha256', $m[2]))) {
        admin_keep_cookie('', 1);
        return null;
    }
    $user = one('SELECT * FROM users WHERE id = ? AND active = 1', [(int) $row['user_id']]);
    if ($user === null || !admin_keeps($user)) {
        q('DELETE FROM admin_keep WHERE id = ?', [(int) $row['id']]);
        admin_keep_cookie('', 1);
        return null;
    }
    session_regenerate_id(true);
    $_SESSION['uid']       = (int) $user['id'];
    $_SESSION['last_seen'] = now();
    unset($_SESSION['_csrf']);
    if ((int) $row['used_at'] < now() - 86400) {
        q('UPDATE admin_keep SET used_at = ? WHERE id = ?', [now(), (int) $row['id']]);
        admin_keep_cookie($raw, now() + 400 * 86400);
    }
    return $user;
}

/** يقفل الدخول الدايم: لجهاز واحد (خروج) أو لكل أجهزة المستخدم (باسورد اتغيّر / الحساب اتقفل). */
function admin_keep_forget(?int $userId = null): void
{
    if ($userId !== null) {
        q('DELETE FROM admin_keep WHERE user_id = ?', [$userId]);
        return;
    }
    $raw = (string) ($_COOKIE[ADMIN_KEEP_COOKIE] ?? '');
    if (preg_match('/^([a-f0-9]{24}):/', $raw, $m)) {
        q('DELETE FROM admin_keep WHERE selector = ?', [$m[1]]);
    }
    admin_keep_cookie('', 1);
}

function require_admin(): array
{
    $user = auth_user();
    if ($user === null) {
        redirect(r_raw('admin.login'));
    }
    return $user;
}

function require_owner(): array
{
    $user = require_admin();
    if (($user['role'] ?? '') !== 'owner') {
        abort(403, 'الصفحة دي للـOWNER بس.');
    }
    return $user;
}

/** تسجيل الدخول مع حدّ للمحاولات. يرجع [ok, error]. */
function auth_login(string $username, string $password): array
{
    $limits = app_config('limits');
    $ipKey  = 'login-ip:' . client_ip();
    $userKey = 'login-user:' . mb_strtolower($username) . '|' . client_ip();

    if (!rate_limit($ipKey, $limits['login_attempts'] * 3, $limits['login_window'], false)
        || !rate_limit($userKey, $limits['login_attempts'], $limits['login_window'], false)) {
        audit($username, 'login_blocked', 'تجاوز عدد المحاولات');
        return [false, 'محاولات كتير. استنى ربع ساعة وجرّب تاني.'];
    }

    $user = one('SELECT * FROM users WHERE username = ? AND active = 1', [$username]);
    // هاش وهمي بنفس تكلفة الهاشات الحقيقية، علشان زمن الرد ما يفرقش
    $hash = $user['password_hash'] ?? decoy_hash();
    $ok   = password_verify($password, $hash);

    if (!$ok || $user === null) {
        rate_limit($ipKey, $limits['login_attempts'] * 3, $limits['login_window']);
        rate_limit($userKey, $limits['login_attempts'], $limits['login_window']);
        audit($username, 'login_failed', 'بيانات غير صحيحة');
        return [false, 'اسم المستخدم أو الباسورد غلط.'];
    }

    if (password_needs_rehash($hash, PASSWORD_DEFAULT)) {
        q('UPDATE users SET password_hash = ? WHERE id = ?', [password_hash($password, PASSWORD_DEFAULT), (int) $user['id']]);
    }

    session_regenerate_id(true);
    $_SESSION['uid']       = (int) $user['id'];
    $_SESSION['last_seen'] = now();
    unset($_SESSION['_csrf']);
    rate_reset($userKey);
    rate_reset($ipKey);
    q('UPDATE users SET last_login = ? WHERE id = ?', [now(), (int) $user['id']]);
    if (admin_keeps($user)) {
        admin_keep_issue((int) $user['id']);
    }
    audit($user['username'], 'login', 'دخول ناجح');
    return [true, ''];
}

function auth_logout(): void
{
    admin_keep_forget();
    $name = $_SESSION['uid'] ?? null;
    unset($_SESSION['uid'], $_SESSION['last_seen']);
    session_regenerate_id(true);
    if ($name !== null) {
        audit('user#' . $name, 'logout', '');
    }
}

/** تغيير الباسورد مع التحقق من القديم. */
function change_password(int $userId, string $current, string $new): array
{
    $user = one('SELECT * FROM users WHERE id = ?', [$userId]);
    if ($user === null || !password_verify($current, (string) $user['password_hash'])) {
        return [false, 'الباسورد الحالي غلط.'];
    }
    if (strlen($new) < 12) {
        return [false, 'الباسورد الجديد لازم ١٢ حرف على الأقل.'];
    }
    if (preg_match('/[A-Za-z]/', $new) !== 1 || preg_match('/\d/', $new) !== 1) {
        return [false, 'خلي الباسورد فيه حروف وأرقام.'];
    }
    q('UPDATE users SET password_hash = ? WHERE id = ?', [password_hash($new, PASSWORD_DEFAULT), $userId]);
    // أي جهاز تاني داخل بالحساب ده يطلع
    admin_keep_forget($userId);
    if (admin_keeps($user)) {
        admin_keep_issue($userId);
    }
    audit((string) $user['username'], 'password_change', '');
    return [true, ''];
}

/** هاش وهمي بنفس تكلفة PASSWORD_DEFAULT الحالية. */
function decoy_hash(): string
{
    static $hash = null;
    if ($hash !== null) {
        return $hash;
    }
    $stored = setting('decoy_hash');
    if ($stored !== '' && password_get_info($stored)['algo'] !== null && !password_needs_rehash($stored, PASSWORD_DEFAULT)) {
        return $hash = $stored;
    }
    $hash = password_hash(bin2hex(random_bytes(16)), PASSWORD_DEFAULT);
    setting_set('decoy_hash', $hash);
    return $hash;
}

/** فرع المستخدم الحالي: 0 يعني كل الفروع (الـOWNER). */
function user_branch(): int
{
    $u = auth_user();
    return $u === null ? 0 : (int) ($u['branch'] ?? 0);
}

/** الفرع اللي اللوحة هتشتغل عليه: مستخدم الفرع مربوط بفرعه ومش بيبدّل. */
function admin_branch(int $wanted = 0): int
{
    $mine = user_branch();
    if ($mine > 0) {
        return $mine;       // مستخدم الفرع مربوط بفرعه
    }
    return isset(branches()[$wanted]) ? $wanted : 0;   // صفر = كل الفروع للـOWNER
}

/** يمنع مستخدم الفرع من فتح بيانات فرع تاني. */
function require_branch(int $branch): void
{
    $mine = user_branch();
    if ($mine > 0 && $mine !== $branch) {
        abort(403, 'ده بيانات فرع تاني.');
    }
}

/** الـOWNER بس هو اللي بيشوف كل الفروع. */
function sees_all_branches(): bool
{
    return user_branch() === 0;
}
