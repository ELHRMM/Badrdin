<?php
declare(strict_types=1);

// واجهة تطبيق الموبايل: /api/v1/... — من غير جلسة ولا كوكيز
$apiPath = null;
if (preg_match('#^/(?:index\.php/)?api/(v1(?:/[a-z\-]{1,20}){1,3})/?$#', (string) parse_url((string) ($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH), $apiMatch) === 1) {
    $apiPath = $apiMatch[1];
    define('BADR_API', true);
}

require dirname(__DIR__) . '/app/bootstrap.php';

if ($apiPath !== null) {
    $_SESSION = [];                          // مصفوفة عادية مابتتحفظش في أي مكان
    require dirname(__DIR__) . '/app/api.php';
    require dirname(__DIR__) . '/app/controllers/api.php';
    api_dispatch($apiPath, (string) ($_SERVER['REQUEST_METHOD'] ?? 'GET'));
}

require dirname(__DIR__) . '/app/controllers/site.php';
require dirname(__DIR__) . '/app/controllers/admin.php';
require dirname(__DIR__) . '/app/controllers/account.php';

ensure_owner();

$route  = (string) ($_GET['r'] ?? '');
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$raw    = $route !== '';          // جاي من ?r= مش من رابط نضيف

// صفحات الإدارة متتفتحش من ?r=admin المعروف — المسار السري بس
if ($raw && pretty_urls() && $method === 'GET' && str_starts_with($route, 'admin')) {
    abort(404);
}

// دعم الروابط النظيفة لو كان إعادة الكتابة مفعلة (/shop/nuts)
if ($route === '') {
    $path = trim((string) parse_url((string) ($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH), '/');
    $path = preg_replace('#^index\.php/?#', '', $path) ?? '';
    $seg  = $path === '' ? [] : explode('/', $path);
    $route = path_to_route($seg);
    $_GET['r'] = $route;          // علشان الصفحات تعرف هي فين (الروابط النضيفة)
}

if (!preg_match('/^[a-z.]{0,40}$/', $route)) {
    abort(404);
}

if ($method === 'POST') {
    csrf_check();
}

$routes = [
    ''                   => 'page_home',
    'home'               => 'page_home',
    'shop'               => 'page_shop',
    'product'            => 'page_product',
    'branches'           => 'page_branches',
    'cart'               => 'page_cart',
    'cart.add'           => 'action_cart_add',
    'cart.update'        => 'action_cart_update',
    'cart.remove'        => 'action_cart_remove',
    'cart.grind'         => 'action_cart_grind',
    'cart.coupon'        => 'action_coupon',
    'reorder'            => 'action_reorder',
    'token'              => 'action_token',
    'branch.set'         => 'action_branch_set',
    'checkout'           => 'page_checkout',
    'checkout.start'     => 'action_checkout_start',
    'checkout.verify'    => 'action_checkout_verify',
    'checkout.resend'    => 'action_checkout_resend',
    'done'               => 'page_done',
    'track'              => 'page_track',
    'track.find'         => 'action_track_find',
    'track.status'       => 'action_track_status',
    'media'              => 'action_media',
    'lang'               => 'action_lang',
    'stock.alert'        => 'action_stock_alert',
    'track.phone'        => 'action_track_phone',
    'login'              => 'page_login',
    'login.submit'       => 'action_login',
    'register'           => 'action_register',
    'claim'              => 'page_claim',
    'claim.verify'       => 'action_claim_verify',
    'claim.resend'       => 'action_claim_resend',
    'forgot'             => 'page_forgot',
    'forgot.start'       => 'action_forgot_start',
    'forgot.verify'      => 'action_forgot_verify',
    'forgot.reset'       => 'action_forgot_reset',
    'logout'             => 'action_logout',
    'terms'              => 'page_terms',
    'privacy'            => 'page_privacy',
    'orders'             => 'page_orders',
    'profile'            => 'page_profile',
    'delete'             => 'page_delete_account',
    'sub.create'         => 'action_sub_create',
    'sub.update'         => 'action_sub_update',

    'admin'              => 'admin_dashboard',
    'admin.login'        => 'admin_login',
    'admin.logout'       => 'admin_logout',
    'admin.orders'       => 'admin_orders',
    'admin.order'        => 'admin_order',
    'admin.order.status' => 'admin_order_status',
    'admin.order.branch' => 'admin_order_branch',
    'admin.order.delete' => 'admin_order_delete',
    'admin.invoice'      => 'admin_invoice',
    'admin.categories'      => 'admin_categories',
    'admin.category.save'   => 'admin_category_save',
    'admin.category.move'   => 'admin_category_move',
    'admin.category.delete' => 'admin_category_delete',
    'profile.place'      => 'action_profile_place',
    'maps.resolve'       => 'action_maps_resolve',
    'tile'               => 'action_tile',
    'sitemap'            => 'action_sitemap',
    'admin.banner.move'  => 'admin_banner_move',
    'admin.gifts'        => 'admin_gifts',
    'admin.gift'         => 'admin_gift_act',
    'admin.customers'    => 'admin_customers',
    'admin.export'       => 'admin_customers_export',
    'admin.maintenance'  => 'admin_maintenance_toggle',
    'admin.soon'         => 'admin_soon_toggle',
    'admin.products'     => 'admin_products',
    'admin.product'      => 'admin_product_edit',
    'admin.product.save' => 'admin_product_save',
    'admin.product.move' => 'admin_product_move',
    'admin.product.delete' => 'admin_product_delete',
    'admin.stock'        => 'admin_stock_save',
    'admin.settings'     => 'admin_settings',
    'admin.settings.save' => 'admin_settings_save',
    'admin.test'         => 'admin_settings_test',
    'admin.banners'      => 'admin_banners',
    'admin.banner.save'  => 'admin_banner_save',
    'admin.banner.del'   => 'admin_banner_delete',
    'admin.coupons'      => 'admin_coupons',
    'admin.sales'        => 'admin_sales',
    'admin.sale.save'    => 'admin_sale_save',
    'admin.sale.flip'    => 'admin_sale_flip',
    'admin.sale.del'     => 'admin_sale_delete',
    'admin.coupon.save'  => 'admin_coupon_save',
    'admin.coupon.flip'  => 'admin_coupon_toggle',
    'admin.coupon.del'   => 'admin_coupon_delete',
    'admin.alerts'       => 'admin_alerts',
    'admin.push'         => 'admin_push',
    'admin.subs'         => 'admin_subs',
    'admin.push.send'    => 'admin_push_send',
    'admin.users'        => 'admin_users',
    'admin.user.save'    => 'admin_user_save',
    'admin.user.flip'    => 'admin_user_flip',
    'admin.report'       => 'admin_report',
    'admin.report.csv'   => 'admin_report_csv',
    'admin.ping'         => 'admin_orders_ping',
    'admin.messages'     => 'admin_messages',
    'admin.audit'        => 'admin_audit',
    'admin.account'      => 'admin_account',
];

// وضع التطوير: الموقع مقفول للزوار، والإدارة بتشوفه عادي
if (setting_int('maintenance', 0) === 1) {
    $openRoutes = ['admin', 'admin.login', 'admin.logout', 'media', 'token', 'tile', 'maps.resolve', 'sitemap'];
    $isAdminArea = str_starts_with($route, 'admin');
    if (!$isAdminArea && auth_user() === null && !in_array($route, $openRoutes, true)) {
        http_response_code(503);
        header('Retry-After: 3600');
        render('maintenance', [
            'message' => setting('maintenance_note', ''),
            'title'   => 'الموقع بيتظبط',
        ], 'plain');
        exit;
    }
}

// وضع الافتتاح: الزوار يشوفوا العداد لحد ما المعاد يجي أو تقفلها من اللوحة
if (soon_on()) {
    $openRoutes = ['admin', 'admin.login', 'admin.logout', 'media', 'token', 'tile', 'maps.resolve', 'sitemap'];
    if (!str_starts_with($route, 'admin') && auth_user() === null && !in_array($route, $openRoutes, true)) {
        [$left, $span] = soon_countdown();
        render('soon', [
            'title' => 'قربنا نفتح — محمصة بدر الدين',
            'left'  => $left,
            'span'  => $span,
            'auto'  => setting_int('soon_auto', 1) === 1,
        ], 'soonlayout');
        exit;
    }
}

$handler = $routes[$route] ?? null;
if ($handler === null || !function_exists($handler)) {
    abort(404);
}

$handler();

/** تحويل مسار نظيف إلى اسم راوت. */
function path_to_route(array $seg): string
{
    if ($seg === []) {
        return 'home';
    }
    $map = [
        'shop'      => 'shop',
        'product'   => 'product',
        'cart'      => 'cart',
        'checkout'  => 'checkout',
        'track'     => 'track',
        'branches'  => 'branches',
        'login'     => 'login',
        'sitemap.xml' => 'sitemap',
        'orders'    => 'orders',
        'profile'   => 'profile',
        'forgot'    => 'forgot',
        'claim'     => 'claim',
        'terms'     => 'terms',
        'privacy'   => 'privacy',
        'delete-account' => 'delete',
    ];
    $first = $seg[0];
    if ($first === admin_path()) {
        return isset($seg[1]) ? 'admin.' . preg_replace('/[^a-z.]/', '', $seg[1]) : 'admin';
    }
    if (!isset($map[$first])) {
        return 'notfound';
    }
    if ($first === 'product' && isset($seg[1])) {
        $_GET['slug'] = $seg[1];
    }
    if ($first === 'shop' && isset($seg[1])) {
        $_GET['c'] = $seg[1];
    }
    if ($first === 'track' && isset($seg[1])) {
        $_GET['t'] = $seg[1];
    }
    return $map[$first];
}
