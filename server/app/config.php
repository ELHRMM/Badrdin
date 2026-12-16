<?php
declare(strict_types=1);

/**
 * إعدادات التطبيق.
 * القيم الحساسة تُقرأ من متغيرات البيئة أو من ملف .env بجوار هذا المجلد.
 */

function env(string $key, ?string $default = null): ?string
{
    static $vars = null;
    if ($vars === null) {
        $vars = [];
        $file = dirname(__DIR__) . '/.env';
        if (is_readable($file)) {
            foreach (file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
                $line = trim($line);
                if ($line === '' || $line[0] === '#') {
                    continue;
                }
                $pos = strpos($line, '=');
                if ($pos === false) {
                    continue;
                }
                $name  = trim(substr($line, 0, $pos));
                $value = trim(substr($line, $pos + 1));
                if (strlen($value) > 1 && ($value[0] === '"' || $value[0] === "'") && $value[-1] === $value[0]) {
                    $value = substr($value, 1, -1);
                }
                $vars[$name] = $value;
            }
        }
    }
    $fromEnv = getenv($key);
    if ($fromEnv !== false && $fromEnv !== '') {
        return $fromEnv;
    }
    if (isset($vars[$key]) && $vars[$key] !== '') {
        return $vars[$key];
    }
    return $default;
}

return [
    // بيئة التشغيل: production أو development
    'env'        => env('APP_ENV', 'production'),
    'debug'      => env('APP_DEBUG', '0') === '1',
    'url'        => rtrim((string) env('APP_URL', ''), '/'),

    // مفتاح تشفير بيانات الإعدادات الحساسة (32 بايت على الأقل)
    'app_key'    => env('APP_KEY', ''),

    // قاعدة البيانات: sqlite (افتراضي) أو mysql
    'db' => [
        'driver'   => env('DB_DRIVER', 'sqlite'),
        'sqlite'   => env('DB_SQLITE', dirname(__DIR__) . '/storage/badr.sqlite'),
        'host'     => env('DB_HOST', '127.0.0.1'),
        'port'     => env('DB_PORT', '3306'),
        'name'     => env('DB_NAME', 'badr'),
        'user'     => env('DB_USER', 'root'),
        'pass'     => env('DB_PASS', ''),
        'charset'  => 'utf8mb4',
    ],

    'storage'    => dirname(__DIR__) . '/storage',
    'uploads'    => dirname(__DIR__) . '/storage/uploads',
    'public'     => is_dir(dirname(__DIR__) . '/public') ? dirname(__DIR__) . '/public' : dirname(__DIR__),

    'brand' => [
        'name'    => 'محمصة بدر الدين',
        'latin'   => 'BADR ALDEN ROASTERY',
        'phone'   => env('BRAND_PHONE', ''),
    ],

    // الفروع. العناوين والإحداثيات تتعدّل من لوحة الإدارة.
    'branches' => [
        1 => [
            'name'  => 'التجمع',
            'area'  => 'التسعين الشمالي، تقاطع محور السادات، تحت كوبري النائب العام، اللوتس الشمالية — Muse Mall',
            'area_en' => 'North 90th St, Sadat Axis junction, under the Attorney General bridge, North Lotus — Muse Mall',
            'short' => 'التسعين الشمالي — Muse Mall',
            'short_en' => 'North 90th St — Muse Mall',
            'map'   => 'https://maps.app.goo.gl/hsTgXqfv2SqAt3229',
            'plus'  => '2GRF+P4 قسم أول القاهرة الجديدة',
            'lat'   => 30.0418293,
            'lng'   => 31.5228314,
        ],
        2 => [
            'name'  => 'المعادي',
            'area'  => 'زهراء المعادي، الشطر الثالث عشر، قدام HUB 50 Mall',
            'area_en' => 'Zahraa El Maadi, 13th district, facing HUB 50 Mall',
            'short' => 'زهراء المعادي — قدام HUB 50',
            'short_en' => 'Zahraa El Maadi — by HUB 50',
            'map'   => 'https://maps.app.goo.gl/LqFNtsVDg1qcSeQT6',
            'plus'  => 'X897+FQ قسم البساتين',
            'lat'   => 29.9686438,
            'lng'   => 31.3144077,
        ],
    ],

    // حدود الأمان
    'limits' => [
        'login_attempts'   => 5,     // محاولات دخول لكل 15 دقيقة
        'login_window'     => 900,
        'otp_per_hour'     => 5,     // طلبات كود لكل رقم في الساعة
        'otp_attempts'     => 5,     // محاولات إدخال الكود
        'otp_ttl'          => 600,   // صلاحية الكود بالثواني
        'session_idle'     => 7200,  // انتهاء جلسة الإدارة بالخمول
        'cart_max_items'   => 40,
        'order_per_hour'   => 6,     // طلبات لكل رقم في الساعة
    ],
];
