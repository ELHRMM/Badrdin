<?php
declare(strict_types=1);

if (PHP_VERSION_ID < 80100) {
    http_response_code(500);
    exit('يحتاج الموقع PHP 8.1 أو أحدث.');
}

mb_internal_encoding('UTF-8');
date_default_timezone_set('Africa/Cairo');

require __DIR__ . '/helpers.php';
require __DIR__ . '/db.php';
require __DIR__ . '/security.php';
require __DIR__ . '/catalog.php';
require __DIR__ . '/cart.php';
require __DIR__ . '/orders.php';
require __DIR__ . '/coffee.php';
require __DIR__ . '/delivery.php';
require __DIR__ . '/customer.php';
require __DIR__ . '/pricing.php';
require __DIR__ . '/lang.php';
require __DIR__ . '/alerts.php';
require __DIR__ . '/push.php';
require __DIR__ . '/growth.php';
require __DIR__ . '/sales.php';
require __DIR__ . '/otp.php';
require __DIR__ . '/mail.php';
require __DIR__ . '/images.php';
require __DIR__ . '/auth.php';

$config = app_config();

// إظهار الأخطاء في التطوير فقط؛ في التشغيل تسجل ولا تعرض
ini_set('display_errors', $config['debug'] ? '1' : '0');
ini_set('log_errors', '1');
if (!is_dir($config['storage'])) {
    @mkdir($config['storage'], 0770, true);
}
ini_set('error_log', $config['storage'] . '/php-error.log');
error_reporting(E_ALL);

send_security_headers();
if (!defined('BADR_API')) {
    start_session();
}

set_exception_handler(static function (Throwable $e): void {
    error_log('[badr] ' . $e->getMessage() . ' @ ' . $e->getFile() . ':' . $e->getLine());
    if (app_config('debug')) {
        http_response_code(500);
        header('Content-Type: text/plain; charset=utf-8');
        echo $e->getMessage() . "\n" . $e->getTraceAsString();
        exit;
    }
    abort(500, 'حصل عطل مؤقت. جرب تاني بعد شوية.');
});

try {
    db_install();
} catch (Throwable $e) {
    error_log('[badr-install] ' . $e->getMessage());
    if (app_config('debug')) {
        throw $e;
    }
    abort(500, 'تعذر الاتصال بقاعدة البيانات.');
}

// العميل فاضل داخل: لو الجلسة راحت وفيه كوكي «فضلني داخل» بنرجعه قبل أي إخراج
if (!defined('BADR_API') && empty($_SESSION['cid']) && isset($_COOKIE[REMEMBER_COOKIE])) {
    try {
        remember_login();
    } catch (Throwable $e) {
        error_log('[badr-remember] ' . $e->getMessage());
    }
}
