<?php
declare(strict_types=1);

/** هل الاتصال آمن (HTTPS أو خلف بروكسي موثوق)؟ */
function is_https(): bool
{
    if (!empty($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off') {
        return true;
    }
    if (($_SERVER['SERVER_PORT'] ?? '') === '443') {
        return true;
    }
    // يقرأ فقط عندما يسمح به صراحة، حتى لا يتلاعب به العميل
    if (env('TRUST_PROXY', '0') === '1' && strtolower((string) ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')) === 'https') {
        return true;
    }
    return false;
}

/** ترويسات الحماية. سياسة محتوى صارمة بدون سكربت داخل الصفحة. */
/** رقم عشوائي لكل طلب — بيسمح للبيانات المنظمة تعدي الـCSP من غير ما نفتح inline للكل. */
function csp_nonce(): string
{
    static $nonce = null;
    if ($nonce === null) {
        $nonce = base64_encode(random_bytes(12));
    }
    return $nonce;
}

function send_security_headers(): void
{
    // بيكسل فيسبوك محتاج نفتحله ٣ عناوين — وبس لما يكون متفعل فعلًا
    // في أول تشغيل خالص الجداول لسه ماتعملتش — مايصحش الموقع يقع بسبب دي
    try {
        $pixel = function_exists('setting') && trim((string) setting('fb_pixel', '')) !== '';
    } catch (Throwable $e) {
        $pixel = false;
    }
    $fbScript = $pixel ? ' https://connect.facebook.net' : '';
    $fbImg    = $pixel ? ' https://www.facebook.com' : '';
    $fbConn   = $pixel ? ' https://www.facebook.com https://connect.facebook.net' : '';

    $csp = implode('; ', [
        "default-src 'self'",
        "base-uri 'none'",
        "object-src 'none'",
        "frame-ancestors 'none'",
        "form-action 'self'",
        "img-src 'self' data:" . $fbImg,
        "script-src 'self' 'wasm-unsafe-eval' 'nonce-" . csp_nonce() . "'" . $fbScript,
        "style-src 'self' https://fonts.googleapis.com",
        "font-src 'self' https://fonts.gstatic.com",
        "connect-src 'self'" . $fbConn,
        "manifest-src 'self'",
        "worker-src 'self'",
        "upgrade-insecure-requests",
    ]);
    header('Content-Security-Policy: ' . $csp);
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: DENY');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header('Permissions-Policy: geolocation=(self), camera=(), microphone=(), payment=()');
    header('Cross-Origin-Opener-Policy: same-origin');
    header('Cross-Origin-Resource-Policy: same-origin');
    header_remove('X-Powered-By');
    if (is_https()) {
        header('Strict-Transport-Security: max-age=31536000; includeSubDomains');
    }
}

/** جلسة محصنة. */
function start_session(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }
    // الجلسة بتعيش ٣٠ يوم، وملفاتها في مجلد الموقع نفسه علشان ماحدش تاني
    // على نفس السيرفر يمسحها بالـGC بتاعه (ده اللي كان بيطلع العميل فجأة)
    $life = 60 * 60 * 24 * 30;
    $dir  = app_config('storage') . '/sessions';
    if (!is_dir($dir)) {
        @mkdir($dir, 0770, true);
    }
    if (is_dir($dir) && is_writable($dir)) {
        session_save_path($dir);
        ini_set('session.gc_probability', '1');
        ini_set('session.gc_divisor', '200');
    }

    session_name('badr_sid');
    session_set_cookie_params([
        'lifetime' => $life,
        'path'     => '/',
        'domain'   => '',
        'secure'   => is_https(),
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    ini_set('session.cookie_httponly', '1');
    ini_set('session.gc_maxlifetime', (string) $life);
    session_start();

    // تمديد الكوكي مع كل زيارة علشان ما تنتهيش على اللي بيدخل بانتظام
    if (!headers_sent()) {
        $params = session_get_cookie_params();
        setcookie(session_name(), session_id(), [
            'expires'  => time() + $life,
            'path'     => $params['path'],
            'domain'   => $params['domain'],
            'secure'   => $params['secure'],
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
    }

    // تثبيت الجلسة على المتصفح لتقليل خطر سرقة الكوكي.
    // بنشيل أرقام الإصدارات من الـUser-Agent علشان تحديث المتصفح ما يطلعش العميل.
    $ua = preg_replace('#[0-9]+(\.[0-9]+)*#', '', (string) ($_SERVER['HTTP_USER_AGENT'] ?? '')) ?? '';
    $fp = hash('sha256', $ua . '|' . app_key());
    if (!isset($_SESSION['_fp'])) {
        $_SESSION['_fp'] = $fp;
    } elseif (!hash_equals((string) $_SESSION['_fp'], $fp)) {
        $_SESSION = [];
        session_regenerate_id(true);
        $_SESSION['_fp'] = $fp;
    }
}

/** رمز CSRF للجلسة. */
function csrf_token(): string
{
    if (empty($_SESSION['_csrf'])) {
        $_SESSION['_csrf'] = bin2hex(random_bytes(32));
    }
    return (string) $_SESSION['_csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="_csrf" value="' . e(csrf_token()) . '">';
}

/**
 * هل المتصفح نفسه بيأكد إن الطلب طالع من موقعنا؟
 * الـOrigin والـSec-Fetch-Site المتصفح بيكتبهم، وموقع تاني مايقدرش يزورهم. الغايب معناه لأ.
 */
function same_origin_proof(): bool
{
    $o    = parse_url((string) ($_SERVER['HTTP_ORIGIN'] ?? ''));
    $host = strtolower((string) ($_SERVER['HTTP_HOST'] ?? ''));
    if (!is_array($o) || empty($o['host']) || $host === '') {
        return false;
    }
    if (is_https() && ($o['scheme'] ?? '') !== 'https') {
        return false;
    }
    if (strtolower($o['host'] . (isset($o['port']) ? ':' . $o['port'] : '')) !== $host) {
        return false;
    }
    return in_array((string) ($_SERVER['HTTP_SEC_FETCH_SITE'] ?? 'same-origin'), ['same-origin', ''], true);
}

/** حاجات السلة والفرع بس: لو رمز الصفحة قدم والمتصفح أكد المصدر، بتكمل عادي. */
const CSRF_SOFT = ['cart.add', 'cart.update', 'cart.remove', 'cart.grind', 'branch.set'];

/** التحقق من رمز CSRF ومن مصدر الطلب. */
function csrf_check(): void
{
    $sent = is_string($_POST['_csrf'] ?? null) ? $_POST['_csrf'] : '';
    if ($sent === '' || !hash_equals(csrf_token(), $sent)) {
        if (same_origin_proof()) {
            if (in_array((string) ($_GET['r'] ?? ''), CSRF_SOFT, true)) {
                return;
            }
            csrf_stale();
        }
        abort(419, t('انتهت صلاحية الصفحة. حدث الصفحة وحاول تاني.'));
    }
    $origin = $_SERVER['HTTP_ORIGIN'] ?? '';
    if ($origin !== '') {
        $host = $_SERVER['HTTP_HOST'] ?? '';
        $ok   = parse_url($origin, PHP_URL_HOST) === parse_url('http://' . $host, PHP_URL_HOST);
        if (!$ok) {
            abort(403, t('طلب غير مسموح.'));
        }
    }
}

/** صفحة قديمة من موقعنا: الطلب مابيتنفذش، وبنرجعه لنفس الصفحة متجددة بدل صفحة الخطأ. */
function csrf_stale(): never
{
    $msg = t('الصفحة كانت مفتوحة من بدري فجددناها. جرب تاني.');
    if (wants_json()) {
        json_out(['ok' => false, 'message' => $msg, 'token' => csrf_token()], 419);
    }
    $ref  = parse_url((string) ($_SERVER['HTTP_REFERER'] ?? ''));
    $to   = '/';
    $host = strtolower((string) ($_SERVER['HTTP_HOST'] ?? ''));
    if (is_array($ref) && strtolower(($ref['host'] ?? '') . (isset($ref['port']) ? ':' . $ref['port'] : '')) === $host) {
        $path = ($ref['path'] ?? '/') . (isset($ref['query']) ? '?' . $ref['query'] : '');
        if (preg_match('#^/(?![/\\\\])[!-~]*$#', $path) === 1 && $path !== (string) ($_SERVER['REQUEST_URI'] ?? '')) {
            $to = $path;
        }
    }
    flash($msg, 'warn');
    header('Location: ' . $to, true, 303);
    exit;
}

/** رمز متجدد لصفحة مفتوحة من بدري (store.js). الرد مابيتقريش من موقع تاني. */
function action_token(): void
{
    if (!in_array((string) ($_SERVER['HTTP_SEC_FETCH_SITE'] ?? 'same-origin'), ['same-origin', ''], true) || !wants_json()) {
        abort(404);
    }
    json_out(['t' => csrf_token()]);
}

function client_ip(): string
{
    $ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
    if (env('TRUST_PROXY', '0') === '1' && !empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
        $parts = explode(',', (string) $_SERVER['HTTP_X_FORWARDED_FOR']);
        $first = trim($parts[0]);
        if (filter_var($first, FILTER_VALIDATE_IP)) {
            $ip = $first;
        }
    }
    return substr($ip, 0, 45);
}

/**
 * حد المعدل: يسجل محاولة ويرجع false لو تخطى الحد.
 * المفاتيح تجزأ (hash) حتى لا تخزن أرقام الهواتف كما هي.
 */
function rate_limit(string $key, int $max, int $seconds, bool $record = true): bool
{
    $bucket = substr(hash_hmac('sha256', $key, app_key()), 0, 32);
    $since  = time() - $seconds;
    q('DELETE FROM rate_hits WHERE created_at < ?', [time() - 86400]);
    $count = (int) scalar('SELECT COUNT(*) FROM rate_hits WHERE bucket = ? AND created_at >= ?', [$bucket, $since]);
    if ($count >= $max) {
        return false;
    }
    if ($record) {
        q('INSERT INTO rate_hits(bucket, created_at) VALUES(?,?)', [$bucket, time()]);
    }
    return true;
}

function rate_reset(string $key): void
{
    $bucket = substr(hash_hmac('sha256', $key, app_key()), 0, 32);
    q('DELETE FROM rate_hits WHERE bucket = ?', [$bucket]);
}

/** تشفير القيم الحساسة المخزنة في قاعدة البيانات (مفاتيح واتساب والرسائل). */
function encrypt_value(string $plain): string
{
    $key = hash('sha256', 'settings|' . app_key(), true);
    $iv  = random_bytes(16);
    $ct  = openssl_encrypt($plain, 'aes-256-cbc', $key, OPENSSL_RAW_DATA, $iv);
    if ($ct === false) {
        return '';
    }
    $mac = hash_hmac('sha256', $iv . $ct, $key, true);
    return base64_encode($iv . $mac . $ct);
}

function decrypt_value(string $blob): string
{
    $raw = base64_decode($blob, true);
    if ($raw === false || strlen($raw) < 49) {
        return '';
    }
    $key = hash('sha256', 'settings|' . app_key(), true);
    $iv  = substr($raw, 0, 16);
    $mac = substr($raw, 16, 32);
    $ct  = substr($raw, 48);
    if (!hash_equals(hash_hmac('sha256', $iv . $ct, $key, true), $mac)) {
        return '';
    }
    $plain = openssl_decrypt($ct, 'aes-256-cbc', $key, OPENSSL_RAW_DATA, $iv);
    return $plain === false ? '' : $plain;
}

/** تسجيل في سجل العمليات. */
function audit(string $actor, string $action, string $detail = ''): void
{
    try {
        q(
            'INSERT INTO audit(actor, action, detail, ip, created_at) VALUES(?,?,?,?,?)',
            [mb_substr($actor, 0, 60), mb_substr($action, 0, 60), mb_substr($detail, 0, 500), client_ip(), time()]
        );
    } catch (Throwable $e) {
        // السجل لا يوقف العملية
    }
}
