<?php
declare(strict_types=1);

/* ===========================================================
   واجهة تطبيق الموبايل — /api/v1/...
   كل الردود JSON. مفيش جلسات ولا كوكيز، فمفيش CSRF أصلاً:
   الهوية بتيجي من توكن في الترويسة، ومتصفح غريب مايقدرش يبعته.
   =========================================================== */

function api_dispatch(string $path, string $method): never
{
    set_exception_handler(static function (Throwable $e): void {
        error_log('[badr-api] ' . $e->getMessage() . ' @ ' . $e->getFile() . ':' . $e->getLine());
        api_send(['ok' => false, 'error' => 'server', 'message' => 'حصل عطل مؤقت. جرّب تاني بعد شوية.'], 500);
    });

    if ($method === 'OPTIONS') {
        api_fail('method', 'مش مسموح.', 405);   // مابنفتحش الواجهة لمتصفحات من مواقع تانية
    }
    if (!in_array($method, ['GET', 'POST'], true)) {
        api_fail('method', 'مش مسموح.', 405);
    }

    api_throttle('all', 900, 600);

    $routes = [
        'GET v1/config'            => 'api_config',
        'GET v1/home'              => 'api_home',
        'GET v1/categories'        => 'api_categories',
        'GET v1/products'          => 'api_products',
        'GET v1/product'           => 'api_product_get',
        'POST v1/quote'            => 'api_quote',
        'POST v1/checkout/start'   => 'api_checkout_start',
        'POST v1/checkout/resend'  => 'api_checkout_resend',
        'POST v1/checkout/verify'  => 'api_checkout_verify',
        'GET v1/track'             => 'api_track',
        'POST v1/track/find'       => 'api_track_find',
        'POST v1/track/phone'      => 'api_track_phone',
        'POST v1/stock-alert'      => 'api_stock_alert',
        'POST v1/push/register'    => 'api_push_register',
        'POST v1/push/forget'      => 'api_push_forget',
        'POST v1/auth/login'       => 'api_auth_login',
        'POST v1/auth/register'    => 'api_auth_register',
        'POST v1/auth/claim'       => 'api_auth_claim',
        'POST v1/auth/forgot/start'  => 'api_forgot_start',
        'POST v1/auth/forgot/verify' => 'api_forgot_verify',
        'POST v1/auth/forgot/reset'  => 'api_forgot_reset',
        'POST v1/auth/logout'      => 'api_auth_logout',
        'GET v1/me'                => 'api_me_get',
        'POST v1/me'               => 'api_me_update',
        'POST v1/me/password'      => 'api_me_password',
        'POST v1/me/place'         => 'api_me_place',
        'GET v1/me/orders'         => 'api_me_orders',
        'GET v1/me/order'          => 'api_me_order',
        'GET v1/me/subs'           => 'api_subs_list',
        'POST v1/me/subs/create'   => 'api_subs_create',
        'POST v1/me/subs/update'   => 'api_subs_update',
        'POST v1/me/delete'        => 'api_me_delete',
    ];
    $handler = $routes[$method . ' ' . $path] ?? null;
    if ($handler === null) {
        api_fail('not_found', 'المسار ده مش موجود.', 404);
    }

    // وضع التطوير ووضع الافتتاح: الإعدادات بس اللي بتشتغل، علشان التطبيق يعرض الشاشة المناسبة
    if ($handler !== 'api_config') {
        if (setting_int('maintenance', 0) === 1) {
            api_fail('maintenance', setting('maintenance_note', '') ?: 'بنظبط حاجات بسيطة وراجعين على طول.', 503);
        }
        if (soon_on() && setting_int('app_open_when_soon', 0) !== 1) {
            api_fail('soon', 'قربنا نفتح — لسه بيتحمص 😉', 503);
        }
    }

    $handler();
    api_ok();
}

/* ---------------- إعدادات عامة ---------------- */

function api_config(): never
{
    $branches = [];
    foreach (branches() as $id => $b) {
        $info = branch_info((int) $id);
        $branches[] = [
            'id'    => (int) $id,
            'name'  => (string) $b['name'],
            'short' => (string) $info['short'],
            'area'  => (string) $info['area'],
            'map'   => (string) $info['map'],
            'lat'   => (float) $info['lat'],
            'lng'   => (float) $info['lng'],
        ];
    }
    $grinds = [];
    foreach (grind_options() as $code => $label) {
        $grinds[] = ['code' => (string) $code, 'label' => (string) $label];
    }
    [$dMin, $dMax] = delivery_range();
    $soon = soon_on() && setting_int('app_open_when_soon', 0) !== 1;
    [$left] = $soon ? soon_countdown() : [0];
    $wa = setting('whatsapp_order_number');

    api_ok([
        'brand'      => ['name' => 'محمصة بدر الدين', 'latin' => 'BADR ALDEN ROASTERY'],
        'branches'   => $branches,
        'hours'      => ['from' => setting('open_from', '09:00'), 'to' => setting('open_to', '04:00'), 'text' => hours_text()],
        'open'       => shop_open(),
        'orders_paused' => orders_paused(),
        'min_order'  => setting_int('min_order', 0),
        'free_delivery_over' => setting_int('free_delivery_over', 0),
        'delivery_range' => ['min' => $dMin, 'max' => $dMax],
        'otp_channel' => otp_channel(),
        'email_required' => order_code_on() && otp_channel() === 'email',
        'order_code' => order_code_on(),
        'grind_options' => $grinds,
        'loyalty'    => ['on' => loyalty_on(), 'needed' => stamps_needed()],
        'soon'       => ['on' => $soon, 'seconds_left' => (int) $left],
        'maintenance' => ['on' => setting_int('maintenance', 0) === 1, 'note' => setting('maintenance_note', '')],
        'support'    => ['whatsapp' => $wa !== '' ? phone_intl($wa) : null, 'phone' => $wa !== '' ? $wa : null],
        'links'      => [
            'site'    => api_abs('/'),
            'privacy' => api_abs('/privacy'),
            'terms'   => api_abs('/terms'),
            'delete_account' => api_abs('/delete-account'),
        ],
        'growth'     => [
            'ref_on'        => ref_on(),
            'ref_reward'    => ref_reward_label(),
            'gift_on'       => gift_on(),
            'gift_wrap_fee' => gift_wrap_fee(),
            'sub_on'        => sub_on(),
            'sub_discount'  => sub_discount(),
            'sub_intervals' => array_map(static fn ($d, $l) => ['days' => $d, 'label' => $l], array_keys(sub_intervals()), array_values(sub_intervals())),
        ],
        'min_app_version' => setting_int('min_app_version', 1),
        'min_ios_version' => setting_int('min_ios_version', 1),
        'tiles'      => setting('maps_provider', 'google') === 'tomtom' && setting('maps_api_key') !== '',
    ]);
}

/* ---------------- الكتالوج ---------------- */

function api_home(): never
{
    $branch  = api_branch($_GET['branch'] ?? 1);
    $shelves = [];
    foreach (categories() as $cat) {
        $items = top_in_category($branch, (string) $cat['slug'], 3);
        if ($items === []) {
            continue;
        }
        $shelves[] = [
            'category' => api_category($cat),
            'items'    => array_map('api_product', $items),
            'total'    => (int) scalar(
                'SELECT COUNT(*) FROM products p JOIN stock s ON s.product_id = p.id AND s.branch = ?
                 WHERE p.category_id = ? AND p.active = 1',
                [$branch, (int) $cat['id']]
            ),
        ];
    }
    api_ok([
        'branch'   => $branch,
        'banners'  => array_map('api_banner', active_banners()),
        'best'     => array_map('api_product', best_sellers($branch, 8)),
        'shelves'  => $shelves,
        'open'     => shop_open(),
    ]);
}

function api_categories(): never
{
    api_ok(['categories' => array_map('api_category', categories_live())]);
}

function api_products(): never
{
    $branch   = api_branch($_GET['branch'] ?? 1);
    $category = clean_text((string) ($_GET['category'] ?? ''), 40);
    $search   = clean_text((string) ($_GET['q'] ?? ''), 40);
    if ($category !== '' && category_by_slug($category) === null) {
        api_fail('not_found', 'القسم ده مش موجود.', 404);
    }
    $items = products($branch, ['category' => $category, 'q' => $search]);
    api_ok(['products' => array_map('api_product', $items)]);
}

function api_product_get(): never
{
    $branch  = api_branch($_GET['branch'] ?? 1);
    $slug    = clean_text((string) ($_GET['slug'] ?? ''), 60);
    $id      = is_numeric($_GET['id'] ?? null) ? (int) $_GET['id'] : 0;
    $product = $slug !== '' ? product_by_slug($slug, $branch) : ($id > 0 ? product_by_id($id, $branch) : null);
    if ($product === null) {
        api_fail('not_found', 'المنتج ده مش موجود في الفرع ده.', 404);
    }
    $related = array_slice(array_values(array_filter(
        products($branch, ['category' => $product['category_slug'], 'limit' => 7]),
        static fn($p) => (int) $p['id'] !== (int) $product['id']
    )), 0, 6);
    api_ok([
        'product' => api_product($product),
        'related' => array_map('api_product', $related),
    ]);
}

/* ---------------- السلة والحساب ---------------- */

function api_quote(): never
{
    api_throttle('quote', 240, 600);
    $branch     = api_branch(api_body()['branch'] ?? 1);
    $fulfilment = api_str('fulfilment', 10) === 'pickup' ? 'pickup' : 'delivery';
    [$lat, $lng] = api_coords();
    [$lines, $issues] = api_lines(api_body()['items'] ?? [], $branch);
    $code = mb_strtoupper(api_str('coupon', 24));
    if ($code !== '') {
        api_throttle('coupon', 40, 600);
    }
    $totals = api_totals($lines, $branch, $code, $fulfilment, $lat, $lng);
    unset($totals['_coupon_row']);
    // الهدية: تغليف بيتضاف على الإجمالي
    $wantGift = in_array(api_body()['gift'] ?? null, [true, 1, '1'], true) && gift_on() && $lines !== [];
    $totals['gift_wrap'] = $wantGift ? gift_wrap_fee() : 0;
    $totals['total'] += $totals['gift_wrap'];

    $ids  = array_map(static fn($l) => (int) $l['product']['id'], $lines);
    $with = $lines === [] ? [] : bought_with($ids, $branch, 6);

    api_ok([
        'branch' => $branch,
        'lines'  => array_map('api_line', $lines),
        'issues' => $issues,
        'totals' => $totals,
        'with'   => array_map('api_product', $with),
        'orders_paused' => orders_paused(),
    ]);
}

/** الخطوة ١: بيانات العميل ← كود تأكيد. السلة والبيانات بيتحفظوا عندنا لحد ما الكود يتأكد. */
function api_checkout_start(): never
{
    api_throttle('checkout', 30, 3600);
    if (orders_paused()) {
        api_fail('closed', 'الفرع قافل دلوقتي. بناخد الطلبات ' . hours_text() . '.', 409);
    }
    $me         = api_customer();
    $branch     = api_branch(api_body()['branch'] ?? 1);
    $fulfilment = api_str('fulfilment', 10) === 'pickup' ? 'pickup' : 'delivery';
    [$lat, $lng] = api_coords();
    [$lines, $issues] = api_lines(api_body()['items'] ?? [], $branch);
    if ($lines === []) {
        api_fail('empty', 'السلة فاضية أو الأصناف خلصت. راجع السلة.', 409, ['issues' => $issues]);
    }
    if ($issues !== []) {
        // حاجة اتغيّرت في المتاح — العميل لازم يشوف السلة الجديدة قبل ما نبعت كود
        api_fail('cart_changed', 'فيه أصناف اتغيّرت في المتاح. راجع السلة وكمّل.', 409, ['issues' => $issues]);
    }
    $min = setting_int('min_order', 0);
    if ($min > 0 && cart_subtotal($lines) < $min) {
        api_fail('min_order', 'أقل طلب ' . money_short($min) . '. زوّد شوية وكمّل.', 409);
    }

    $name    = api_str('name', 60);
    $phone   = normalize_phone(api_str('phone', 20));
    $email   = api_str('email', 80);
    $address = api_multiline('address', 300);
    $note    = api_multiline('note', 300);

    $errors = [];
    if (mb_strlen($name) < 3) {
        $errors['name'] = 'اكتب اسمك كامل.';
    }
    if ($phone === null) {
        $errors['phone'] = 'رقم موبايل مصري صحيح، مثال 01012345678.';
    }
    if ($fulfilment === 'delivery' && mb_strlen($address) < 10) {
        $errors['address'] = 'اكتب العنوان بالتفصيل: المنطقة والشارع ورقم العمارة.';
    }
    if ($email !== '') {
        $clean = valid_email($email);
        if ($clean === null) {
            $errors['email'] = 'الإيميل ده مش مظبوط.';
        } else {
            $email = mb_strtolower($clean);
        }
    }
    $codeOn = order_code_on();
    if ($codeOn && otp_channel() === 'email' && $email === '') {
        $errors['email'] = 'اكتب إيميل صحيح علشان نبعتلك كود التأكيد.';
    }
    [$gift, $giftErrors] = gift_read(api_body(), $fulfilment);
    $errors += $giftErrors;
    if ($errors !== []) {
        api_fail('invalid', 'راجع البيانات اللي باللون الأحمر.', 422, ['fields' => $errors]);
    }

    $limits = app_config('limits');
    if (!rate_limit('order:' . $phone, $limits['order_per_hour'], 3600, false)) {
        api_fail('too_many_orders', 'عملت طلبات كتير من نفس الرقم. كلّمنا على الفرع وهنكمّل معاك.', 429);
    }
    if (!order_nocode_ok('ip:' . client_ip())) {
        api_fail('too_many_orders', 'طلبات كتير من نفس الجهاز. كلّمنا على الفرع وهنكمّل معاك.', 429);
    }

    $code = mb_strtoupper(api_str('coupon', 24));
    if ($code !== '') {
        $ref = ref_find($code);
        if ($ref !== null && !ref_eligible((string) $phone, (int) $ref['id'])) {
            api_fail('coupon', REF_NOT_ELIGIBLE, 422, ['fields' => ['coupon' => REF_NOT_ELIGIBLE]]);
        }
    }
    $message = 'بنسجّل طلبك.';
    if ($codeOn) {
        [$ok, $message] = otp_send((string) $phone, $email !== '' ? $email : null);
        if (!$ok) {
            api_fail('otp', $message, 429);
        }
    }

    $items = array_map(static fn($l) => [
        'product_id' => (int) $l['product']['id'],
        'qty'        => (int) $l['qty'],
        'grind'      => $l['grind'],
    ], $lines);

    $id = api_flow_create('checkout', 'verify', [
        'branch'     => $branch,
        'items'      => $items,
        'coupon'     => $code,
        'name'       => $name,
        'phone'      => $phone,
        'email'      => $email,
        'fulfilment' => $fulfilment,
        'address'    => $fulfilment === 'delivery' ? $address : '',
        'note'       => $note,
        'lat'        => $lat,
        'lng'        => $lng,
        'gift'       => $gift,
    ], $me !== null ? (int) $me['id'] : null);

    $channel = otp_channel();
    api_ok([
        'checkout_id' => $id,
        'channel'     => $channel,
        'sent_to'     => $channel === 'email' ? mask_email($email) : mask_phone((string) $phone),
        'message'     => $message,
        'resend_after' => 30,
        'expires_in'  => API_FLOW_TTL,
        // false = التأكيد بالكود مقفول: التطبيق يأكّد على طول من غير شاشة الكود
        'verify'      => $codeOn,
    ]);
}

function api_checkout_resend(): never
{
    $flow = api_flow_get(api_str('checkout_id', 40), 'checkout', 'verify');
    if ($flow === null) {
        api_fail('expired', 'الخطوة دي خلصت صلاحيتها. ابعت الطلب من الأول.', 410);
    }
    $d = $flow['data'];
    [$ok, $message] = otp_send((string) $d['phone'], ($d['email'] ?? '') !== '' ? (string) $d['email'] : null);
    if (!$ok) {
        api_fail('otp', $message, 429);
    }
    api_ok(['message' => $message, 'resend_after' => 30]);
}

/** الخطوة ٢: الكود ← الطلب. الأسعار بتتحسب تاني من الداتابيز لحظة التأكيد. */
function api_checkout_verify(): never
{
    $flow = api_flow_get(api_str('checkout_id', 40), 'checkout', 'verify');
    if ($flow === null) {
        api_fail('expired', 'الخطوة دي خلصت صلاحيتها. ابعت الطلب من الأول.', 410);
    }
    $d = $flow['data'];
    if (order_code_on()) {
        [$ok, $error] = otp_verify((string) $d['phone'], api_str('code', 10));
        if (!$ok) {
            api_fail('bad_code', $error, 422);
        }
    }
    // ضغطتين على «أكّد» في نفس اللحظة: واحدة بس اللي تعمل الطلب
    if (!api_flow_advance((int) $flow['id'], 'verify', 'placing')) {
        api_fail('already', 'الطلب ده بيتسجّل بالفعل.', 409);
    }

    $branch = api_branch($d['branch'] ?? 1);
    [$lines, $issues] = api_lines($d['items'] ?? [], $branch);
    if ($lines === []) {
        api_flow_drop((int) $flow['id']);
        api_fail('cart_changed', 'الأصناف خلصت قبل ما الطلب يتأكد. راجع السلة.', 409, ['issues' => $issues]);
    }
    $subtotal = cart_subtotal($lines);
    $min      = setting_int('min_order', 0);
    if ($min > 0 && $subtotal < $min) {
        api_flow_drop((int) $flow['id']);
        api_fail('min_order', 'أقل طلب ' . money_short($min) . '.', 409);
    }
    $coupon = null;
    if (($d['coupon'] ?? '') !== '') {
        [$okC, $row] = coupon_check((string) $d['coupon'], $subtotal, $branch);
        $coupon = $okC ? $row : null;
    }

    $limits = app_config('limits');
    rate_limit('order:' . $d['phone'], $limits['order_per_hour'], 3600);

    try {
        $order = order_create([
            'name'        => (string) $d['name'],
            'phone'       => (string) $d['phone'],
            'fulfilment'  => (string) $d['fulfilment'],
            'address'     => ($d['address'] ?? '') !== '' ? (string) $d['address'] : null,
            'note'        => ($d['note'] ?? '') !== '' ? (string) $d['note'] : null,
            'lat'         => $d['lat'] ?? null,
            'lng'         => $d['lng'] ?? null,
            'customer_id' => $flow['customer_id'] !== null ? (int) $flow['customer_id'] : null,
            'coupon'      => $coupon,
            'gift'        => is_array($d['gift'] ?? null) ? $d['gift'] : null,
        ], $lines, $branch);
    } catch (OutOfStock $e) {
        api_flow_drop((int) $flow['id']);
        api_fail('out_of_stock', '«' . $e->itemName . '» خلص من الفرع في نفس اللحظة دي. ظبّط السلة وابعت الطلب تاني.', 409);
    }
    api_flow_drop((int) $flow['id']);

    // الموبايل اللي اتعمل منه الطلب يوصله إشعار بكل تغيير في حالته
    $pushToken = api_push_token();
    if ($pushToken !== null) {
        try {
            $device = push_device_save($pushToken, $branch, $flow['customer_id'] !== null ? (int) $flow['customer_id'] : null);
            push_link_order((int) $order['id'], $device);
        } catch (Throwable $e) {
            error_log('[badr-push] ' . $e->getMessage());
        }
    }

    $text = sprintf(
        "تم تأكيد طلبك من محمصة بدر الدين.\nرقم الطلب: %s\nالإجمالي: %s\nمتابعة الطلب: %s",
        $order['ref'],
        money((int) $order['total']),
        api_abs('/track/' . $order['token'])
    );
    $email = (string) ($d['email'] ?? '');
    if (otp_channel() === 'email') {
        if ($email !== '') {
            send_message($email, $text, 'order', 'email');
        }
    } else {
        send_message((string) $order['phone'], $text, 'order');
    }

    api_ok(['order' => api_order($order, true)], 201);
}

/* ---------------- التتبع ---------------- */

function api_track(): never
{
    // الكود قصير، فبنمنع حد يجرّب أكواد عشوائية لحد ما يوصل لطلب حد تاني
    api_throttle('track', 60, 600);
    $order = order_by_token(clean_text((string) ($_GET['t'] ?? ''), 40));
    if ($order === null) {
        api_fail('not_found', 'الطلب ده مش موجود.', 404);
    }
    $out = api_order($order, true);
    unset($out['customer'], $out['address'], $out['gift_name'], $out['gift_message']);        // التتبع بالكود مايكشفش اسم ولا عنوان
    api_ok(['order' => $out]);
}

function api_track_find(): never
{
    api_throttle('track-find', 20, 600);
    $ref   = mb_strtoupper(api_str('ref', 20));
    $phone = normalize_phone(api_str('phone', 20));
    if ($phone === null || $ref === '') {
        api_fail('invalid', 'اكتب رقم الطلب ورقم الموبايل اللي طلبت بيه.', 422);
    }
    $order = one('SELECT token FROM orders WHERE ref = ? AND phone = ?', [$ref, $phone]);
    if ($order === null) {
        api_fail('not_found', 'مفيش طلب بالبيانات دي.', 404);
    }
    api_ok(['token' => (string) $order['token']]);
}

/**
 * تتبع برقم الموبايل بس.
 * بيرجّع حالة الطلبات الشغالة (وأي طلب خلص في آخر ٣ أيام) من غير أي بيانات شخصية:
 * لا عنوان ولا اسم ولا أصناف ولا مبالغ ولا رابط التتبع الكامل — اللي يعرف رقم حد مايعرفش عنه حاجة.
 */
function api_track_phone(): never
{
    api_throttle('track-phone', 15, 600);
    $phone = normalize_phone(api_str('phone', 20));
    if ($phone === null) {
        api_fail('invalid', 'اكتب رقم الموبايل اللي طلبت بيه، مثال 01012345678.', 422, ['fields' => ['phone' => 'رقم موبايل مصري صحيح.']]);
    }
    // حد أقصى لكل رقم كمان، مش لكل جهاز بس
    if (!rate_limit('api:track-phone-num:' . $phone, 30, 3600)) {
        api_fail('slow_down', 'طلبات كتير ورا بعض. استنى شوية وجرّب تاني.', 429);
    }
    $rows = all(
        "SELECT ref, branch, status, fulfilment, created_at, eta_minutes, shipped_at, id
           FROM orders
          WHERE phone = ? AND (status NOT IN ('done', 'cancelled') OR created_at >= ?)
          ORDER BY created_at DESC LIMIT 5",
        [$phone, time() - 3 * 86400]
    );
    if ($rows === []) {
        api_fail('not_found', 'مفيش طلبات قريبة على الرقم ده. اتأكد إنه نفس الرقم اللي طلبت بيه.', 404);
    }
    $out = [];
    foreach ($rows as $o) {
        $remaining = eta_remaining($o);
        $out[] = [
            'ref'          => (string) $o['ref'],
            'branch_name'  => branch_name((int) $o['branch']),
            'status'       => (string) $o['status'],
            'status_label' => status_label((string) $o['status']),
            'fulfilment'   => (string) $o['fulfilment'],
            'created_at'   => (int) $o['created_at'],
            'eta_seconds'  => $remaining,
            'items'        => (int) scalar('SELECT COUNT(*) FROM order_items WHERE order_id = ?', [(int) $o['id']]),
        ];
    }
    api_ok(['orders' => $out]);
}

function api_stock_alert(): never
{
    api_throttle('alert', 20, 3600);
    $productId = api_int('product_id');
    $branch    = api_branch(api_body()['branch'] ?? 1);
    $phone     = api_str('phone', 20);
    $pushToken = api_push_token();

    // على الموبايل بس (من غير رقم): إشعار لما يرجع
    if ($phone === '' && $pushToken !== null) {
        if (one('SELECT id FROM products WHERE id = ? AND active = 1', [$productId]) === null) {
            api_fail('invalid', 'المنتج ده مش موجود.', 422);
        }
        $me = api_customer();
        $device = push_device_save($pushToken, $branch, $me !== null ? (int) $me['id'] : null);
        push_stock_add($productId, $branch, $device);
        api_ok(['message' => 'تمام، أول ما يرجع هيوصلك إشعار على طول.']);
    }

    [$ok, $message] = alert_add($productId, $branch, $phone);
    if (!$ok) {
        api_fail('invalid', $message, 422);
    }
    if ($pushToken !== null) {
        try {
            $me = api_customer();
            push_stock_add($productId, $branch, push_device_save($pushToken, $branch, $me !== null ? (int) $me['id'] : null));
        } catch (Throwable $e) {
            error_log('[badr-push] ' . $e->getMessage());
        }
    }
    api_ok(['message' => $message]);
}

/* ---------------- الإشعارات ---------------- */

/** عنوان الإشعارات اللي التطبيق بعته (لو موجود وشكله سليم). */
function api_push_token(): ?string
{
    $v = api_body()['push_token'] ?? null;
    if (!is_string($v) || !push_valid_token($v)) {
        return null;
    }
    return $v;
}

/**
 * التطبيق بيسجّل الموبايل أول ما يفتح، ولما العميل يدخل أو يخرج أو يغيّر الفرع.
 * لو داخل بحسابه بنربط الموبايل بيه، ولو خرج بنفك الربط.
 */
function api_push_register(): never
{
    api_throttle('push', 30, 3600);
    $token = api_push_token();
    if ($token === null) {
        api_fail('invalid', 'عنوان الإشعارات مش سليم.', 422);
    }
    $me = api_customer();
    push_device_save($token, api_branch(api_body()['branch'] ?? 1), $me !== null ? (int) $me['id'] : null);
    api_ok(['topic' => 'all']);
}

/** العميل قفل الإشعارات من التطبيق: بنمسح الموبايل وكل اللي مربوط بيه. */
function api_push_forget(): never
{
    api_throttle('push', 30, 3600);
    $token = api_push_token();
    if ($token !== null) {
        $id = push_device_id($token);
        if ($id !== null) {
            push_device_drop($id);
        }
    }
    api_ok();
}

/* ---------------- الدخول والحساب ---------------- */

function api_device(): string
{
    return api_str('device', 60) ?: 'Android';
}

function api_auth_login(): never
{
    [$ok, $result] = customer_check_password(api_str('identifier', 80), api_secret('password'));
    if (!$ok) {
        api_fail('bad_login', (string) $result, 401);
    }
    audit('customer', 'customer_login', 'دخول عميل من التطبيق');
    api_ok(['token' => api_token_issue((int) $result['id'], api_device()), 'me' => api_me($result)]);
}

function api_auth_register(): never
{
    api_throttle('register', 10, 3600);
    $password = api_secret('password');
    [$ok, $result] = customer_register(
        api_str('name', 60),
        api_str('phone', 20),
        api_str('email', 80),
        $password,
        api_secret('password_confirm'),
        api_bool('terms'),
        false
    );

    // رقم عليه طلبات قديمة: نتأكد إنه بتاعه بكود قبل ما نربطه بكلمة مرور
    if (!$ok && isset($result['claim'])) {
        [$sent, $message] = otp_send((string) $result['phone'], $result['email'] ?: null);
        if (!$sent) {
            api_fail('otp', $message, 429);
        }
        $id = api_flow_create('claim', 'verify', [
            'phone'         => (string) $result['phone'],
            'name'          => (string) ($result['name'] ?? ''),
            'email'         => $result['email'] ?: null,
            'password_hash' => password_hash($password, PASSWORD_DEFAULT),
        ], (int) $result['claim']);
        api_ok([
            'claim_id' => $id,
            'sent_to'  => mask_phone((string) $result['phone']),
            'message'  => 'الرقم ده عليه طلبات قبل كده. بعتنالك كود عليه، أكّده وحسابك يبقى جاهز.',
        ], 202);
    }
    if (!$ok) {
        api_fail('invalid', 'راجع البيانات اللي باللون الأحمر.', 422, ['fields' => $result]);
    }
    audit('customer', 'customer_register', 'حساب جديد من التطبيق');
    mail_welcome($result);
    api_ok(['token' => api_token_issue((int) $result['id'], api_device()), 'me' => api_me($result)], 201);
}

function api_auth_claim(): never
{
    $flow = api_flow_get(api_str('claim_id', 40), 'claim', 'verify');
    if ($flow === null) {
        api_fail('expired', 'الخطوة دي خلصت صلاحيتها. ابدأ إنشاء الحساب من الأول.', 410);
    }
    $d = $flow['data'];
    [$ok, $error] = otp_verify((string) $d['phone'], api_str('code', 10));
    if (!$ok) {
        api_fail('bad_code', $error, 422);
    }
    if (!api_flow_advance((int) $flow['id'], 'verify', 'done')) {
        api_fail('already', 'اتأكد بالفعل.', 409);
    }
    $cid = (int) $flow['customer_id'];
    q(
        'UPDATE customers SET password_hash = ?, name = COALESCE(?, name), email = COALESCE(?, email), terms_at = ? WHERE id = ?',
        [(string) $d['password_hash'], ($d['name'] ?? '') !== '' ? (string) $d['name'] : null, $d['email'] ?? null, now(), $cid]
    );
    api_flow_drop((int) $flow['id']);
    $row = one('SELECT * FROM customers WHERE id = ?', [$cid]);
    if ($row === null) {
        api_fail('not_found', 'الحساب ده مش موجود.', 404);
    }
    mail_welcome($row);
    audit('customer', 'customer_claim', 'ربط حساب برقم عليه طلبات من التطبيق');
    api_ok(['token' => api_token_issue($cid, api_device()), 'me' => api_me($row)]);
}

/** نسيت كلمة المرور — نفس الرد سواء الحساب موجود أو لأ، علشان محدش يعرف الأرقام المسجّلة. */
function api_forgot_start(): never
{
    api_throttle('forgot', 10, 3600);
    $row     = customer_by_identifier(api_str('identifier', 80));
    $generic = 'لو الحساب ده عندنا، هيوصلك كود على الإيميل أو الموبايل المسجّل.';

    if ($row === null || empty($row['password_hash'])) {
        $id = api_flow_create('reset', 'verify', ['ghost' => true, 'tries' => 0]);
        api_ok(['reset_id' => $id, 'message' => $generic]);
    }
    $email = valid_email((string) ($row['email'] ?? ''));
    $via   = $email !== null && smtp_ready() ? 'email' : null;
    [$ok, $message] = otp_send((string) $row['phone'], $email, $via, 'reset');
    if (!$ok) {
        api_fail('otp', $message, 429);
    }
    $id = api_flow_create('reset', 'verify', ['phone' => (string) $row['phone']], (int) $row['id']);
    api_ok(['reset_id' => $id, 'message' => $generic]);
}

function api_forgot_verify(): never
{
    $flow = api_flow_get(api_str('reset_id', 40), 'reset', 'verify');
    if ($flow === null) {
        api_fail('expired', 'الخطوة دي خلصت صلاحيتها. ابدأ من الأول.', 410);
    }
    $d = $flow['data'];
    if (!empty($d['ghost'])) {
        // حساب مش موجود: بنرد زي الكود الغلط بالظبط، وبنقفل بعد ٥ محاولات زي الحقيقي
        $tries = (int) ($d['tries'] ?? 0) + 1;
        q('UPDATE api_flows SET data = ? WHERE id = ?', [json_encode(['ghost' => true, 'tries' => $tries]), (int) $flow['id']]);
        if ($tries > app_config('limits')['otp_attempts']) {
            api_flow_drop((int) $flow['id']);
            api_fail('bad_code', 'حاولت مرات كتير. اطلب كود جديد.', 422);
        }
        password_verify('000000', decoy_hash());            // نفس الوقت تقريبًا
        api_fail('bad_code', 'الكود غير صحيح.', 422);
    }
    [$ok, $error] = otp_verify((string) $d['phone'], api_str('code', 10));
    if (!$ok) {
        api_fail('bad_code', $error, 422);
    }
    if (!api_flow_advance((int) $flow['id'], 'verify', 'reset')) {
        api_fail('already', 'اتأكد بالفعل.', 409);
    }
    api_ok(['message' => 'تمام. اكتب كلمة المرور الجديدة.']);
}

function api_forgot_reset(): never
{
    $flow = api_flow_get(api_str('reset_id', 40), 'reset', 'reset');
    if ($flow === null) {
        api_fail('expired', 'الخطوة دي خلصت صلاحيتها. ابدأ من الأول.', 410);
    }
    $cid = (int) $flow['customer_id'];
    [$ok, $error] = customer_set_password($cid, api_secret('password'), api_secret('password_confirm'));
    if (!$ok) {
        api_fail('invalid', $error, 422, ['fields' => ['password' => $error]]);
    }
    if (!api_flow_advance((int) $flow['id'], 'reset', 'done')) {
        api_fail('already', 'اتغيّرت بالفعل.', 409);
    }
    api_flow_drop((int) $flow['id']);
    // كلمة مرور جديدة = كل الأجهزة القديمة تطلع
    q('DELETE FROM api_tokens WHERE customer_id = ?', [$cid]);
    q('DELETE FROM remember_tokens WHERE customer_id = ?', [$cid]);
    $row = one('SELECT * FROM customers WHERE id = ?', [$cid]);
    if ($row === null) {
        api_fail('not_found', 'الحساب ده مش موجود.', 404);
    }
    audit('customer', 'customer_password_reset', 'من التطبيق');
    api_ok(['token' => api_token_issue($cid, api_device()), 'me' => api_me($row)]);
}

function api_auth_logout(): never
{
    api_token_revoke();
    api_ok(['message' => 'خرجت من حسابك.']);
}

function api_me_get(): never
{
    api_ok(['me' => api_me(api_require_customer())]);
}

function api_me_update(): never
{
    $me      = api_require_customer();
    $name    = api_str('name', 60);
    $address = api_multiline('address', 300);
    $emailIn = api_str('email', 80);
    $email   = $emailIn === '' ? null : valid_email($emailIn);
    if ($emailIn !== '' && $email === null) {
        api_fail('invalid', 'الإيميل ده مش مظبوط.', 422, ['fields' => ['email' => 'الإيميل ده مش مظبوط.']]);
    }
    if ($email !== null) {
        $clash = customer_by_email($email);
        if ($clash !== null && (int) $clash['id'] !== (int) $me['id']) {
            api_fail('invalid', 'الإيميل ده معمول بيه حساب تاني.', 422, ['fields' => ['email' => 'الإيميل ده معمول بيه حساب تاني.']]);
        }
    }
    if ($name !== '' && mb_strlen($name) < 3) {
        api_fail('invalid', 'اكتب اسمك بالكامل.', 422, ['fields' => ['name' => 'اكتب اسمك بالكامل.']]);
    }
    q('UPDATE customers SET name = ?, address = ?, email = ? WHERE id = ?', [
        $name !== '' ? $name : null,
        $address !== '' ? $address : null,
        $email !== null ? mb_strtolower($email) : null,
        (int) $me['id'],
    ]);
    $row = one('SELECT * FROM customers WHERE id = ?', [(int) $me['id']]);
    api_ok(['me' => api_me($row ?? $me), 'message' => 'حفظنا بياناتك.']);
}

function api_me_password(): never
{
    $me = api_require_customer();
    api_throttle('password', 10, 900);
    if (!password_verify(api_secret('current'), (string) ($me['password_hash'] ?? ''))) {
        api_fail('invalid', 'كلمة المرور الحالية غلط.', 422, ['fields' => ['current' => 'كلمة المرور الحالية غلط.']]);
    }
    [$ok, $error] = customer_set_password((int) $me['id'], api_secret('password'), api_secret('password_confirm'));
    if (!$ok) {
        api_fail('invalid', $error, 422, ['fields' => ['password' => $error]]);
    }
    // الجهاز ده يفضل داخل، وأي جهاز تاني يطلع
    $parts = api_token_parts();
    q('DELETE FROM api_tokens WHERE customer_id = ? AND selector <> ?', [(int) $me['id'], $parts[0] ?? '']);
    q('DELETE FROM remember_tokens WHERE customer_id = ?', [(int) $me['id']]);
    api_ok(['message' => 'غيّرنا كلمة المرور.']);
}

function api_me_place(): never
{
    $me = api_require_customer();
    if (api_bool('clear')) {
        q('UPDATE customers SET lat = NULL, lng = NULL WHERE id = ?', [(int) $me['id']]);
        api_ok(['message' => 'مسحنا مكانك المحفوظ.']);
    }
    [$lat, $lng] = api_coords();
    if ($lat === null) {
        api_fail('invalid', 'المكان مش مظبوط.', 422);
    }
    q('UPDATE customers SET lat = ?, lng = ? WHERE id = ?', [$lat, $lng, (int) $me['id']]);
    api_ok(['message' => 'تمام، خدنا لوكيشنك. هنوصلك تحت بيتك من غير ما نتصل ونزعجك.']);
}

function api_me_orders(): never
{
    $me = api_require_customer();
    $orders = customer_orders((int) $me['id'], (string) $me['phone'], 30);
    api_ok(['orders' => array_map(static fn($o) => api_order($o), $orders)]);
}

function api_me_order(): never
{
    $me    = api_require_customer();
    $order = order_by_token(clean_text((string) ($_GET['t'] ?? ''), 40));
    $mine  = $order !== null && ((int) ($order['customer_id'] ?? 0) === (int) $me['id'] || (string) $order['phone'] === (string) $me['phone']);
    if (!$mine) {
        api_fail('not_found', 'الطلب ده مش موجود.', 404);
    }
    api_ok(['order' => api_order($order, true)]);
}

/** مسح الحساب من جوه التطبيق — بكلمة المرور علشان محدش ماسك الموبايل يمسحه بالغلط. */
function api_me_delete(): never
{
    $me = api_require_customer();
    api_throttle('delete', 10, 3600);
    if (!password_verify(api_secret('password'), (string) ($me['password_hash'] ?? ''))) {
        api_fail('invalid', 'كلمة المرور غلط.', 422, ['fields' => ['password' => 'كلمة المرور غلط.']]);
    }
    [$ok, $message] = customer_delete((int) $me['id']);
    if (!$ok) {
        api_fail('blocked', $message, 409);
    }
    api_ok(['message' => $message]);
}


/* ---------------- اشتراك البن ---------------- */

function api_sub(array $s): array
{
    return [
        'id'          => (int) $s['id'],
        'label'       => sub_label($s),
        'product_slug' => (string) ($s['product_slug'] ?? ''),
        'branch'      => (int) $s['branch'],
        'branch_name' => branch_name((int) $s['branch']),
        'every_days'  => (int) $s['every_days'],
        'every_label' => sub_intervals()[(int) $s['every_days']] ?? '',
        'fulfilment'  => (string) $s['fulfilment'],
        'status'      => (string) $s['status'],
        'next_at'     => (int) $s['next_at'],
        'next_text'   => ar_day((int) $s['next_at']),
    ];
}

function api_subs_list(): never
{
    $me = api_require_customer();
    api_ok(['subs' => array_map('api_sub', sub_list((int) $me['id'])), 'discount' => sub_discount()]);
}

function api_subs_create(): never
{
    $me = api_require_customer();
    api_throttle('subs', 30, 3600);
    $b = api_body();
    $grind = is_string($b['grind'] ?? null) ? (string) $b['grind'] : null;
    [$ok, $message, $id] = sub_create(
        $me,
        api_int('product_id'),
        api_int('grams'),
        $grind,
        api_int('every_days'),
        api_str('fulfilment', 10),
        api_branch($b['branch'] ?? 1),
        max(1, api_int('start_in_days')),
        api_multiline('address', 300)
    );
    if (!$ok) {
        api_fail('invalid', $message, 422);
    }
    api_ok(['message' => $message, 'id' => $id, 'subs' => array_map('api_sub', sub_list((int) $me['id']))]);
}

function api_subs_update(): never
{
    $me = api_require_customer();
    api_throttle('subs', 60, 3600);
    $action = api_str('action', 10);
    [$ok, $message] = sub_action((int) $me['id'], api_int('id'), $action, api_int('every_days'));
    if (!$ok) {
        api_fail('invalid', $message, 422);
    }
    api_ok(['message' => $message, 'subs' => array_map('api_sub', sub_list((int) $me['id']))]);
}
