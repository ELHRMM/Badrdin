<?php
declare(strict_types=1);

/** تهريب المخرجات — يُستخدم مع كل قيمة تظهر في HTML. */
function e($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE | ENT_HTML5, 'UTF-8');
}

function app_config(?string $key = null)
{
    static $cfg = null;
    if ($cfg === null) {
        $cfg = require __DIR__ . '/config.php';
    }
    if ($key === null) {
        return $cfg;
    }
    return $cfg[$key] ?? null;
}

/** مفتاح التشفير: من الإعدادات أو من ملف محمي داخل storage. */
function app_key(): string
{
    static $key = null;
    if ($key !== null) {
        return $key;
    }
    $fromConfig = (string) app_config('app_key');
    if (strlen($fromConfig) >= 32) {
        return $key = $fromConfig;
    }
    $file = app_config('storage') . '/app.key';
    if (is_readable($file)) {
        $stored = trim((string) file_get_contents($file));
        if (strlen($stored) >= 32) {
            return $key = $stored;
        }
    }
    if (!is_dir(app_config('storage'))) {
        @mkdir(app_config('storage'), 0770, true);
    }
    $new = bin2hex(random_bytes(32));
    $written = @file_put_contents($file, $new, LOCK_EX);
    if ($written === false) {
        error_log('[badr] تعذّر حفظ مفتاح التشفير في ' . $file);
        abort(500, 'الموقع محتاج صلاحية كتابة على مجلد storage. كلّم الاستضافة أو خلي الصلاحية 770.');
    }
    @chmod($file, 0600);
    return $key = $new;
}

/** السعر بالقرش ← نص بالجنيه. */
function money(int $piastres): string
{
    return number_format($piastres / 100, 2) . ' ج.م';
}

function money_short(int $piastres): string
{
    $pounds = $piastres / 100;
    return rtrim(rtrim(number_format($pounds, 2), '0'), '.') . ' ج.م';
}

function url(string $path = '/'): string
{
    $base = app_config('url');
    if ($base !== '') {
        return $base . '/' . ltrim($path, '/');
    }
    return '/' . ltrim($path, '/');
}

/** رابط صفحة داخل الموقع. */
function r(string $route, array $params = []): string
{
    $query = array_merge(['r' => $route], $params);
    // الفاصل عادي (&) لأن كل استخدام بيمرّ على e() اللي بيهرّبه لـ&amp;
    return url('index.php?' . http_build_query($query, '', '&', PHP_QUERY_RFC3986));
}

/** نفس الرابط بدون تهريب & — للاستخدام في redirect. */
function r_raw(string $route, array $params = []): string
{
    return 'index.php?' . http_build_query(array_merge(['r' => $route], $params));
}

function redirect(string $path, int $code = 303): void
{
    header('Location: ' . url($path), true, $code);
    exit;
}

function abort(int $code, string $message = ''): void
{
    http_response_code($code);
    $titles = [403 => t('ممنوع الوصول'), 404 => t('الصفحة غير موجودة'), 419 => t('انتهت صلاحية الصفحة'), 429 => t('محاولات كتير'), 500 => t('عطل مؤقت')];
    render('error', [
        'code'    => $code,
        'title'   => $titles[$code] ?? 'خطأ',
        'message' => $message,
    ]);
    exit;
}

/** رسالة تظهر مرة واحدة بعد التحويل. */
function flash(?string $message = null, string $type = 'ok'): ?array
{
    if ($message !== null) {
        $_SESSION['_flash'] = ['message' => $message, 'type' => $type];
        return null;
    }
    $f = $_SESSION['_flash'] ?? null;
    unset($_SESSION['_flash']);
    return $f;
}

/** عرض صفحة داخل القالب العام. */
function render(string $view, array $data = [], string $layout = 'layout'): void
{
    $file = __DIR__ . '/views/' . $view . '.php';
    if (!is_file($file)) {
        http_response_code(500);
        echo 'View missing';
        return;
    }
    extract($data, EXTR_SKIP);
    ob_start();
    require $file;
    $content = (string) ob_get_clean();
    $layoutFile = __DIR__ . '/views/' . $layout . '.php';
    if (is_file($layoutFile)) {
        require $layoutFile;
    } else {
        echo $content;
    }
}

function old(string $key, string $default = ''): string
{
    $v = $_SESSION['_old'][$key] ?? $default;
    return (string) $v;
}

function keep_old(array $data): void
{
    unset($data['_csrf']);
    $_SESSION['_old'] = array_map(static fn($v) => is_scalar($v) ? (string) $v : '', $data);
}

function clear_old(): void
{
    unset($_SESSION['_old']);
}

/** توحيد رقم الموبايل المصري: 01XXXXXXXXX. */
function normalize_phone(string $raw): ?string
{
    $digits = preg_replace('/\D+/', '', $raw) ?? '';
    // تحويل الصيغ الدولية
    if (str_starts_with($digits, '0020')) {
        $digits = '0' . substr($digits, 4);
    } elseif (str_starts_with($digits, '20') && strlen($digits) === 12) {
        $digits = '0' . substr($digits, 2);
    }
    if (preg_match('/^01[0125]\d{8}$/', $digits) !== 1) {
        return null;
    }
    return $digits;
}

function phone_intl(string $local): string
{
    return '20' . ltrim($local, '0');
}

function valid_email(string $raw): ?string
{
    $v = filter_var(trim($raw), FILTER_VALIDATE_EMAIL);
    return $v === false ? null : (string) $v;
}

/** نص نظيف من مدخلات المستخدم: بدون أي رموز تحكم ولا سطور جديدة. */
function clean_text(?string $raw, int $max = 200): string
{
    $v = trim((string) $raw);
    $v = preg_replace('/[\x00-\x1F\x7F]/u', ' ', $v) ?? '';
    $v = preg_replace('/\s{2,}/u', ' ', $v) ?? '';
    return mb_substr(trim($v), 0, $max);
}

/** نص طويل (عنوان أو ملاحظات): بيسمح بالسطور الجديدة بس. */
function clean_multiline(?string $raw, int $max = 300): string
{
    $v = str_replace(["\r\n", "\r"], "\n", (string) $raw);
    $v = preg_replace('/[\x00-\x09\x0B-\x1F\x7F]/u', ' ', $v) ?? '';
    $v = preg_replace('/\n{3,}/u', "\n\n", $v) ?? '';
    return mb_substr(trim($v), 0, $max);
}

/** قيمة آمنة للاستخدام داخل ترويسة (بدون CR/LF). */
function header_safe(string $value): string
{
    return trim(preg_replace('/[\r\n\x00]/', '', $value) ?? '');
}

/** قيمة فلوس من فورم: بالجنيه ← قرش، بحد أقصى معقول. */
function money_input($raw): int
{
    $value = (float) str_replace(',', '', (string) $raw);
    if (!is_finite($value) || $value < 0) {
        return 0;
    }
    return (int) min(round($value * 100), 100000000); // مليون جنيه كحد أقصى
}

/** كمية من فورم: بحد أقصى معقول. */
function qty_input($raw): int
{
    $value = (int) $raw;
    return max(0, min($value, 10000000));
}

function branches(): array
{
    return app_config('branches');
}

function branch_name(int $id): string
{
    return branches()[$id]['name'] ?? '—';
}

function current_branch(): int
{
    $b = (int) ($_SESSION['branch'] ?? 1);
    return isset(branches()[$b]) ? $b : 1;
}

function set_branch(int $b): void
{
    if (isset(branches()[$b])) {
        $_SESSION['branch'] = $b;
    }
}

/** الإعدادات المخزّنة في قاعدة البيانات. */
function setting(string $name, string $default = '', bool $forget = false): string
{
    static $cache = [];
    if ($forget) {
        $cache = [];
        return '';
    }
    if (array_key_exists($name, $cache)) {
        return $cache[$name];
    }
    $row = one('SELECT value, secret FROM settings WHERE name = ?', [$name]);
    if ($row === null) {
        return $cache[$name] = $default;
    }
    $value = (string) ($row['value'] ?? '');
    if ((int) $row['secret'] === 1 && $value !== '') {
        $value = decrypt_value($value);
    }
    return $cache[$name] = ($value === '' ? $default : $value);
}

function setting_set(string $name, string $value, bool $secret = false): void
{
    $stored = $secret && $value !== '' ? encrypt_value($value) : $value;
    $exists = scalar('SELECT 1 FROM settings WHERE name = ?', [$name]);
    if ($exists) {
        q('UPDATE settings SET value = ?, secret = ? WHERE name = ?', [$stored, $secret ? 1 : 0, $name]);
    } else {
        q('INSERT INTO settings(name, value, secret) VALUES(?,?,?)', [$name, $stored, $secret ? 1 : 0]);
    }
    setting('', '', true); // تفريغ الكاش
}

function setting_int(string $name, int $default = 0): int
{
    $v = setting($name, (string) $default);
    return is_numeric($v) ? (int) $v : $default;
}

/** حالات الطلب بالترتيب. */
function order_statuses(): array
{
    return [
        'new'       => 'طلب جديد',
        'preparing' => 'بنجهّزه',
        'ready'     => 'جاهز في الفرع',
        'shipping'  => 'خرج للتوصيل',
        'done'      => 'اتسلّم',
        'cancelled' => 'اتلغى',
    ];
}

function status_label(string $key): string
{
    return order_statuses()[$key] ?? $key;
}

function fulfilment_label(string $key): string
{
    return $key === 'pickup' ? 'هتستلمه من الفرع' : 'هنوصّله لعندك';
}

/** صورة المنتج أو البديل المرسوم. */
function product_image(array $product): ?string
{
    $img = $product['image'] ?? '';
    if ($img === '' || $img === null) {
        return null;
    }
    if (str_starts_with($img, 'u:')) {
        return url('index.php?r=media&f=' . rawurlencode(substr($img, 2)));
    }
    return url('assets/img/' . rawurlencode($img));
}

/** الكلمة اللي تظهر في الميدالية لما المنتج من غير صورة. */
function product_mark(string $name): string
{
    $parts = preg_split('/\s+/u', trim($name)) ?: [];
    $word  = (string) ($parts[0] ?? '');
    if (mb_strlen($word) <= 2 && isset($parts[1])) {
        $word .= ' ' . $parts[1];
    }
    return mb_substr($word, 0, 12);
}

function now(): int
{
    return time();
}

function ar_date(int $ts): string
{
    $months = [1 => 'يناير', 'فبراير', 'مارس', 'إبريل', 'مايو', 'يونيو', 'يوليو', 'أغسطس', 'سبتمبر', 'أكتوبر', 'نوفمبر', 'ديسمبر'];
    $d = (int) date('j', $ts);
    $m = $months[(int) date('n', $ts)];
    $y = date('Y', $ts);
    $t = date('g:i', $ts);
    $ampm = (int) date('G', $ts) < 12 ? 'ص' : 'م';
    return "$d $m $y الساعة $t $ampm";
}

/** رابط كامل للموقع، بياخد base_url لو مظبوط وإلا بيبني من الدومين الحالي. */
function site_url(string $path = ''): string
{
    $base = trim((string) app_config('base_url'), '/');
    if ($base === '') {
        $scheme = (($_SERVER['HTTPS'] ?? '') === 'on' || ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https') ? 'https' : 'http';
        $host   = preg_replace('/[^A-Za-z0-9.:\-]/', '', (string) ($_SERVER['HTTP_HOST'] ?? 'localhost'));
        $base   = $scheme . '://' . $host;
    }
    return $base . '/' . ltrim($path, '/');
}

/** الطلب جاي من جافاسكريبت ومستني JSON؟ */
function wants_json(): bool
{
    if (($_POST['ajax'] ?? $_GET['ajax'] ?? '') === '1') {
        return true;
    }
    return str_contains((string) ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? ''), 'XMLHttpRequest');
}

/** يرجّع JSON ويقف. */
function json_out(array $data, int $code = 200): void
{
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}
