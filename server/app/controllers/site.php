<?php
declare(strict_types=1);

/* ================= صفحات المتجر ================= */

function page_home(): void
{
    // رابط «ادعي صاحبك»: الكود بيتحط في السلة لوحده
    $refIn = mb_strtoupper(trim((string) ($_GET['ref'] ?? '')));
    if ($refIn !== '' && empty($_SESSION['coupon']) && ref_find($refIn) !== null) {
        $_SESSION['coupon'] = $refIn;
        flash('🎁 كود صاحبك اتحط في السلة: ' . ref_reward_label() . ' على أول طلب.');
        redirect(r_raw('home'));
    }
    $branch = current_branch();

    // كل قسم ومعاه أكتر ٦ منتجات بيتطلبوا فيه، في مكان واحد بيتبدل — الأقسام الفاضية بتتشال
    $shelves = [];
    foreach (categories() as $cat) {
        $items = pair_rows(top_in_category($branch, (string) $cat['slug'], 12), $branch, 6);
        if ($items === []) {
            continue;
        }
        $shelves[] = [
            'cat'   => $cat,
            'items' => $items,
            'total' => (int) scalar(
                'SELECT COUNT(*) FROM products p JOIN stock s ON s.product_id = p.id AND s.branch = ?
                 WHERE p.category_id = ? AND p.active = 1 AND p.spiced_of IS NULL',
                [$branch, (int) $cat['id']]
            ),
        ];
    }

    render('home', [
        'showcase'   => showcase_products($branch),
        'shelves'    => $shelves,
        'is_open'    => shop_open(),
        'categories' => categories_live(),
        'banners'    => active_banners(),
        'featured'   => pair_rows(best_sellers($branch, 8), $branch),
        'branch'     => $branch,
        'title'      => is_en() ? 'Badr Alden Roastery — seeds, nuts and coffee roasted daily' : 'محمصة بدر الدين — لب ومكسرات وبن محمص كل يوم',
    ]);
}

function page_shop(): void
{
    $branch   = current_branch();
    $category = clean_text($_GET['c'] ?? '', 40);
    $search   = clean_text($_GET['q'] ?? '', 40);
    // «الأكثر طلبًا» قسم افتراضي: مالوش صف في قاعدة البيانات، وبيتحسب من الطلبات الفعلية
    $best     = $category === 'best' && category_by_slug('best') === null;
    $cat      = $best ? best_category() : ($category !== '' ? category_by_slug($category) : null);
    if ($category !== '' && $cat === null) {
        abort(404, t('القسم ده مش موجود.'));
    }

    if ($best && $search === '') {
        $items = best_page($branch, 24);
    } else {
        // البحث من جوه «الأكثر طلبًا» بيدور في الموقع كله
        $cat   = $best ? null : $cat;
        $items = products($branch, ['category' => $cat['slug'] ?? '', 'q' => $search]);
    }
    $items  = pair_rows($items, $branch);
    $groups = [];
    foreach ($items as $item) {
        $key = is_en() && !empty($item['category_name_en']) ? (string) $item['category_name_en'] : (string) $item['category_name'];
        $groups[$best && $search === '' ? 'best' : $key][] = $item;
    }

    render('shop', [
        'groups'     => $groups,
        'categories' => categories_live(),
        'active'     => $cat,
        'search'     => $search,
        'count'      => count($items),
        'branch'     => $branch,
        'title'      => $cat !== null ? tr_name($cat) . ' — ' . t('محمصة بدر الدين') : t('كل الأصناف — محمصة بدر الدين'),
    ]);
}

function page_product(): void
{
    $branch  = current_branch();
    $slug    = clean_text($_GET['slug'] ?? '', 60);
    $product = $slug !== '' ? product_by_slug($slug, $branch) : null;
    if ($product === null) {
        abort(404, t('المنتج ده مش موجود في الفرع ده.'));
    }
    $mine    = (int) ($product['spiced_of'] ?: $product['id']);
    $related = array_slice(array_filter(
        pair_rows(products($branch, ['category' => $product['category_slug'], 'limit' => 12]), $branch),
        static fn($p) => (int) $p['id'] !== $mine && (int) $p['id'] !== (int) $product['id']
    ), 0, 4);

    render('product', [
        'product' => $product,
        'related' => $related,
        'pair'    => pair_of($product, $branch),
        'branch'  => $branch,
        'title'   => tr_name($product) . ' — ' . t('محمصة بدر الدين'),
    ]);
}

function page_branches(): void
{
    render('branches', ['title' => t('فرعينا — محمصة بدر الدين')]);
}

function page_cart(): void
{
    $lines = cart_lines();
    [$subtotal, $discount, $coupon] = cart_after_discount($lines);
    $inCart = array_map(static fn($l) => (int) $l['product']['id'], $lines);
    render('cart', [
        'lines'    => $lines,
        'subtotal' => $subtotal,
        'discount' => $discount,
        'coupon'   => $coupon,
        'min'      => setting_int('min_order', 0),
        'withIt'   => $lines === [] ? [] : bought_with($inCart, current_branch(), 6),
        'title'    => t('سلة المشتريات'),
    ]);
}

/** تطبيق أو شيل كود الخصم. */
function action_coupon(): void
{
    if (isset($_POST['remove'])) {
        unset($_SESSION['coupon']);
        flash(t('شلنا كود الخصم.'));
        redirect(r_raw('cart'));
    }
    $code = mb_strtoupper(clean_text($_POST['code'] ?? '', 24));
    if (!rate_limit('coupon:' . client_ip(), 20, 600)) {
        flash(t('جربت أكواد كتير. استنى شوية.'), 'warn');
        redirect(r_raw('cart'));
    }
    $subtotal = cart_subtotal();
    [$ok, $row, $message] = coupon_check($code, $subtotal, current_branch());
    if (!$ok) {
        unset($_SESSION['coupon']);
        flash($message, 'warn');
        redirect(r_raw('cart'));
    }
    $_SESSION['coupon'] = (string) $row['code'];
    flash('تمام، ' . coupon_label($row) . ' اتطبق.');
    redirect(r_raw('cart'));
}

/** اطلب تاني: نفس أصناف طلب قديم. */
function action_reorder(): void
{
    $me = customer();
    $token = clean_text($_POST['t'] ?? '', 40);
    $order = order_by_token($token);
    if ($order === null || ($me !== null && (string) $order['phone'] !== (string) $me['phone'] && (int) ($order['customer_id'] ?? 0) !== (int) $me['id'])) {
        flash(t('مش لاقيين الطلب ده.'), 'warn');
        redirect(r_raw('orders'));
    }
    if ($me === null) {
        redirect(r_raw('login'));
    }
    set_branch((int) $order['branch']);
    cart_clear();
    $added = 0;
    $missing = [];
    foreach (order_items((int) $order['id']) as $item) {
        $pid = $item['product_id'] !== null ? (int) $item['product_id'] : 0;
        if ($pid === 0 || !cart_add($pid, (int) $item['grams'])) {
            $missing[] = (string) $item['name'];
            continue;
        }
        $added++;
    }
    if ($added === 0) {
        flash(t('الأصناف دي مش متاحة دلوقتي في الفرع.'), 'warn');
        redirect(r_raw('orders'));
    }
    flash($missing === [] ? 'حطينالك نفس الطلب في السلة.' : 'حطينا اللي متاح. مش متوفر: ' . implode('، ', $missing), $missing === [] ? 'ok' : 'warn');
    redirect(r_raw('cart'));
}

function action_cart_add(): void
{
    $pid = (int) ($_POST['product_id'] ?? 0);
    $qty = (int) ($_POST['qty'] ?? 0);
    $ok  = cart_add($pid, $qty, isset($_POST['grind']) ? (string) $_POST['grind'] : null);
    $msg = $ok ? t('زودنا الصنف في السلة.') : t('مقدرناش نضيف الصنف ده. جرب تاني.');

    // الإضافة من غير ما الصفحة تعمل ريفريش
    if (wants_json()) {
        $product = $pid > 0 ? product_by_id($pid, current_branch()) : null;
        json_out([
            'ok'      => $ok,
            'message' => $msg,
            'count'   => cart_count(),
            'total'   => money_short_l(cart_subtotal()),
            'full'    => money_l(cart_subtotal()),
            'qty'     => (int) (cart_raw()[$pid] ?? 0),
            'name'    => $product !== null ? tr_name($product) : '',
        ]);
    }

    flash($msg, $ok ? 'ok' : 'warn');
    $back = clean_text($_POST['back'] ?? '', 120);
    redirect(safe_back($back, r_raw('cart')));
}

/** تغيير الطحن من السلة. */
function action_cart_grind(): void
{
    csrf_check();
    $pid   = (int) ($_POST['product_id'] ?? 0);
    $grind = (string) ($_POST['grind'] ?? '');
    grind_pick($pid, $grind);

    if (wants_json()) {
        $label = grind_label($grind);
        json_out(['ok' => true, 'label' => $label ?? '']);
    }
    redirect(safe_back((string) ($_POST['back'] ?? ''), r_raw('cart')));
}

function action_cart_update(): void
{
    csrf_check();

    // تعديل سطر واحد من غير ريلود
    if (isset($_POST['line'])) {
        $pid = (int) $_POST['line'];
        cart_set($pid, (int) ($_POST['value'] ?? 0));
        $lines = cart_lines();
        [$subtotal, $discount, $coupon] = cart_after_discount($lines);
        $amount = 0;
        $qty    = 0;
        foreach ($lines as $l) {
            if ((int) $l['product']['id'] === $pid) {
                $amount = (int) $l['amount'];
                $qty    = (int) $l['qty'];
            }
        }
        if (wants_json()) {
            json_out([
                'ok'       => true,
                'amount'   => money_l($amount),
                'qty'      => $qty,
                'count'    => cart_count(),
                'subtotal' => money_l($subtotal),
                'discount' => $discount > 0 ? money_l($discount) : '',
                'total'    => money_l($subtotal),
                'short'    => money_short_l($subtotal),
                'min_left' => max(0, setting_int('min_order', 0) - $subtotal),
            ]);
        }
        redirect(r_raw('cart'));
    }

    $items = $_POST['qty'] ?? [];
    if (is_array($items)) {
        foreach ($items as $pid => $qty) {
            cart_set((int) $pid, (int) $qty);
        }
    }
    flash(t('حدثنا السلة.'));
    redirect(r_raw('cart'));
}

function action_cart_remove(): void
{
    csrf_check();
    $pid = (int) ($_POST['remove'] ?? $_POST['product_id'] ?? 0);
    cart_remove($pid);

    if (wants_json()) {
        json_out([
            'ok'       => true,
            'message'  => t('شلنا الصنف من السلة.'),
            'count'    => cart_count(),
            'empty'    => cart_count() === 0,
            'total'    => money_short_l(cart_subtotal()),
            'subtotal' => money_l(cart_subtotal()),
        ]);
    }
    flash(t('شلنا الصنف من السلة.'));
    redirect(r_raw('cart'));
}

function action_branch_set(): void
{
    $b = (int) ($_POST['branch'] ?? 1);
    set_branch($b);
    cart_clear();
    flash('بدلنا الفرع لـ' . branch_name(current_branch()) . '. السلة بدأت من جديد لأن الأسعار والمتاح بيختلفوا.');
    $back = clean_text($_POST['back'] ?? '', 120);
    redirect(safe_back($back, r_raw('home')));
}

/* ================= الطلب والتأكيد ================= */

function page_checkout(): void
{
    if (orders_paused()) {
        flash('الفرع قافل دلوقتي. بناخد الطلبات ' . hours_text() . '.', 'warn');
        redirect(r_raw('cart'));
    }
    $lines = cart_lines();
    if ($lines === []) {
        flash(t('السلة فاضية. اختار أصنافك الأول.'), 'warn');
        redirect(r_raw('shop'));
    }
    [$subtotal, $discount, $coupon] = cart_after_discount($lines);
    $min = setting_int('min_order', 0);
    if ($min > 0 && $subtotal < $min) {
        flash('أقل طلب ' . money_short($min) . '. زود شوية وكمل.', 'warn');
        redirect(r_raw('cart'));
    }

    $stage = ($_SESSION['checkout']['stage'] ?? '') === 'verify' ? 'verify' : 'details';
    $me    = customer();
    render('checkout', [
        'me'       => $me,
        'lines'    => $lines,
        'subtotal' => $subtotal,
        'discount' => $discount,
        'coupon'   => $coupon,
        'branch'   => current_branch(),
        'stage'    => $stage,
        'pending'  => $_SESSION['checkout'] ?? [],
        'channel'  => otp_channel(),
        'codeOn'   => order_code_on(),
        'title'    => t('إتمام الطلب'),
    ]);
}

/** الخطوة الأولى: بيانات العميل ثم إرسال كود التأكيد. */
function action_checkout_start(): void
{
    if (orders_paused()) {
        flash('الفرع قافل دلوقتي. بناخد الطلبات ' . hours_text() . '.', 'warn');
        redirect(r_raw('cart'));
    }
    $lines = cart_lines();
    if ($lines === []) {
        redirect(r_raw('cart'));
    }

    $subtotalNow = cart_subtotal($lines);
    $minNow      = setting_int('min_order', 0);
    if ($minNow > 0 && $subtotalNow < $minNow) {
        flash('أقل طلب ' . money_short($minNow) . '.', 'warn');
        redirect(r_raw('cart'));
    }

    $name       = clean_text($_POST['name'] ?? '', 60);
    $phoneRaw   = clean_text($_POST['phone'] ?? '', 20);
    $email      = clean_text($_POST['email'] ?? '', 80);
    $fulfilment = ($_POST['fulfilment'] ?? 'delivery') === 'pickup' ? 'pickup' : 'delivery';
    $address    = clean_multiline($_POST['address'] ?? '', 300);
    $note       = clean_multiline($_POST['note'] ?? '', 300);
    $lat        = $_POST['lat'] ?? '';
    $lng        = $_POST['lng'] ?? '';
    $lat        = is_numeric($lat) && abs((float) $lat) <= 90 ? round((float) $lat, 6) : null;
    $lng        = is_numeric($lng) && abs((float) $lng) <= 180 ? round((float) $lng, 6) : null;
    $branch     = (int) ($_POST['branch'] ?? current_branch());
    if (!isset(branches()[$branch])) {
        $branch = current_branch();
    }
    set_branch($branch);

    $errors = [];
    if (mb_strlen($name) < 3) {
        $errors['name'] = 'اكتب اسمك كامل.';
    }
    $phone = normalize_phone($phoneRaw);
    if ($phone === null) {
        $errors['phone'] = 'رقم موبايل مصري صحيح، مثال 01012345678.';
    }
    if ($fulfilment === 'delivery' && mb_strlen($address) < 10) {
        $errors['address'] = 'اكتب العنوان بالتفصيل: المنطقة والشارع ورقم العمارة.';
    }
    if (order_code_on() && otp_channel() === 'email') {
        $clean = valid_email($email);
        if ($clean === null) {
            $errors['email'] = 'اكتب إيميل صحيح علشان نبعتلك كود التأكيد.';
        } else {
            $email = $clean;
        }
    }
    [$gift, $giftErrors] = gift_read($_POST, $fulfilment);
    $errors += $giftErrors;

    if ($errors !== []) {
        keep_old($_POST);
        $_SESSION['checkout_errors'] = $errors;
        redirect(r_raw('checkout'));
    }

    // كود صاحبك على رقم طلب قبل كده (أو رقم صاحب الكود نفسه): بنشيله ونوضح
    $cpn = active_coupon($subtotalNow, $branch);
    if ($cpn !== null && !empty($cpn['referrer_id']) && !ref_eligible((string) $phone, (int) $cpn['referrer_id'])) {
        unset($_SESSION['coupon']);
        keep_old($_POST);
        flash(REF_NOT_ELIGIBLE, 'warn');
        redirect(r_raw('checkout'));
    }

    $limits = app_config('limits');
    if (!rate_limit('order:' . $phone, $limits['order_per_hour'], 3600, false)) {
        flash(t('عملت طلبات كتير من نفس الرقم. كلمنا على الفرع وهنكمل معاك.'), 'warn');
        redirect(r_raw('cart'));
    }
    if (!order_nocode_ok('ip:' . client_ip())) {
        flash(t('طلبات كتير من نفس الجهاز. كلمنا على الفرع وهنكمل معاك.'), 'warn');
        redirect(r_raw('cart'));
    }

    $codeOn  = order_code_on();
    $message = '';
    if ($codeOn) {
        [$ok, $message] = otp_send((string) $phone, $email !== '' ? $email : null);
        if (!$ok) {
            flash($message, 'warn');
            keep_old($_POST);
            redirect(r_raw('checkout'));
        }
    }

    $_SESSION['checkout'] = [
        'stage'      => 'verify',
        'name'       => $name,
        'phone'      => $phone,
        'email'      => $email,
        'fulfilment' => $fulfilment,
        'address'    => $fulfilment === 'delivery' ? $address : '',
        'note'       => $note,
        'branch'     => $branch,
        'lat'        => $lat,
        'lng'        => $lng,
        'gift'       => $gift,
        'sent_at'    => now(),
    ];
    clear_old();
    if (!$codeOn) {
        // التأكيد بالكود مقفول من الإعدادات: الطلب يتسجل على طول
        action_checkout_verify();
    }
    flash($message);
    redirect(r_raw('checkout'));
}

function action_checkout_resend(): void
{
    $pending = $_SESSION['checkout'] ?? null;
    if ($pending === null || ($pending['stage'] ?? '') !== 'verify') {
        redirect(r_raw('checkout'));
    }
    [$ok, $message] = otp_send((string) $pending['phone'], $pending['email'] ?: null);
    flash($message, $ok ? 'ok' : 'warn');
    redirect(r_raw('checkout'));
}

/** الخطوة الثانية: التحقق من الكود وإنشاء الطلب. */
function action_checkout_verify(): void
{
    $pending = $_SESSION['checkout'] ?? null;
    if ($pending === null || ($pending['stage'] ?? '') !== 'verify') {
        redirect(r_raw('checkout'));
    }
    if (order_code_on()) {
        $code = clean_text($_POST['code'] ?? '', 10);
        [$ok, $error] = otp_verify((string) $pending['phone'], $code);
        if (!$ok) {
            flash($error, 'warn');
            redirect(r_raw('checkout'));
        }
    }

    $lines = cart_lines();
    if ($lines === []) {
        unset($_SESSION['checkout']);
        redirect(r_raw('cart'));
    }
    $min = setting_int('min_order', 0);
    if ($min > 0 && cart_subtotal($lines) < $min) {
        flash('أقل طلب ' . money_short($min) . '.', 'warn');
        redirect(r_raw('cart'));
    }

    $limits = app_config('limits');
    rate_limit('order:' . $pending['phone'], $limits['order_per_hour'], 3600);

    try {
        $order = order_create([
        'name'       => $pending['name'],
        'phone'      => $pending['phone'],
        'fulfilment' => $pending['fulfilment'],
        'address'    => $pending['address'] ?: null,
        'note'       => $pending['note'] ?: null,
        'lat'        => $pending['lat'] ?? null,
        'lng'        => $pending['lng'] ?? null,
        'customer_id' => customer()['id'] ?? null,
        'coupon'      => active_coupon(cart_subtotal($lines), (int) $pending['branch']),
        'gift'        => $pending['gift'] ?? null,
        ], $lines, (int) $pending['branch']);
    } catch (OutOfStock $e) {
        // حد سبقه بثواني على آخر كمية — بنقوله بوضوح بدل ما نوعده بحاجة مش موجودة
        unset($_SESSION['checkout']);
        flash('«' . $e->itemName . '» خلص من الفرع في نفس اللحظة دي. ظبط السلة وابعت الطلب تاني وهيوصلك كود جديد.', 'warn');
        redirect(r_raw('cart'));
    }

    cart_clear();
    unset($_SESSION['checkout'], $_SESSION['coupon']);
    $_SESSION['last_order'] = $order['token'];

    $text = sprintf(
        "تم تأكيد طلبك من محمصة بدر الدين.\nرقم الطلب: %s\nالإجمالي: %s\nمتابعة الطلب: %s",
        $order['ref'],
        money((int) $order['total']),
        url(r_raw('track', ['t' => $order['token']]))
    );
    send_message((string) $order['phone'], $text, 'order');

    redirect(r_raw('done', ['t' => $order['token']]));
}

function page_done(): void
{
    $token = clean_text($_GET['t'] ?? '', 40);
    $order = order_by_token($token);
    if ($order === null) {
        abort(404, t('الطلب ده مش موجود.'));
    }
    render('done', [
        'order' => $order,
        'items' => order_items((int) $order['id']),
        'title' => t('تم تأكيد الطلب'),
    ]);
}

function page_track(): void
{
    $token = clean_text($_GET['t'] ?? '', 40);

    // الكود قصير، فبنمنع حد يجرب أكواد عشوائية لحد ما يوصل لطلب حد تاني
    if ($token !== '' && !rate_limit('track-link:' . client_ip(), 60, 600)) {
        abort(429, 'محاولات كتير. استنى شوية وجرب تاني.');
    }

    $order = $token !== '' ? order_by_token($token) : null;
    $list = [];
    if ($order === null && !empty($_SESSION['track_list'])) {
        foreach ($_SESSION['track_list'] as $tk) {
            $found = order_by_token((string) $tk);
            if ($found !== null && in_array($found['status'], ['new', 'preparing', 'ready', 'shipping'], true)) {
                $list[] = $found;
            }
        }
        unset($_SESSION['track_list']);
    }
    render('track', [
        'list'      => $list,
        'order'     => $order,
        'items'     => $order !== null ? order_items((int) $order['id']) : [],
        'events'    => $order !== null ? order_events((int) $order['id']) : [],
        'remaining' => $order !== null ? eta_remaining($order) : null,
        'title'     => t('متابعة الطلب'),
    ]);
}

/** البحث عن طلب برقم الطلب ورقم الموبايل. */
function action_track_find(): void
{
    $ref   = mb_strtoupper(clean_text($_POST['ref'] ?? '', 20));
    $phone = normalize_phone(clean_text($_POST['phone'] ?? '', 20));
    if (!rate_limit('track:' . client_ip(), 20, 600)) {
        flash(t('محاولات كتير. استنى شوية.'), 'warn');
        redirect(r_raw('track'));
    }
    if ($phone === null || $ref === '') {
        flash(t('اكتب رقم الطلب ورقم الموبايل اللي طلبت بيه.'), 'warn');
        redirect(r_raw('track'));
    }
    $order = one('SELECT * FROM orders WHERE ref = ? AND phone = ?', [$ref, $phone]);
    if ($order === null) {
        flash(t('مفيش طلب بالبيانات دي.'), 'warn');
        redirect(r_raw('track'));
    }
    redirect(r_raw('track', ['t' => $order['token']]));
}

/** تقديم صور المنتجات المرفوعة من خارج مجلد الويب. */
function action_media(): void
{
    $file = (string) ($_GET['f'] ?? '');
    if (preg_match('/^[a-f0-9]{32}\.(webp|jpg|png)$/', $file) !== 1) {
        abort(404);
    }
    $path = app_config('uploads') . '/' . $file;
    if (!is_file($path)) {
        abort(404);
    }
    $types = ['webp' => 'image/webp', 'jpg' => 'image/jpeg', 'png' => 'image/png'];
    $ext   = strtolower((string) pathinfo($path, PATHINFO_EXTENSION));
    $mtime = (int) filemtime($path);
    $etag  = '"' . md5($file . $mtime) . '"';

    header('Content-Type: ' . ($types[$ext] ?? 'application/octet-stream'));
    header('Cache-Control: public, max-age=31536000, immutable');
    header('Last-Modified: ' . gmdate('D, d M Y H:i:s', $mtime) . ' GMT');
    header('ETag: ' . $etag);
    header('X-Content-Type-Options: nosniff');

    // المتصفح معاه نفس النسخة؟ مانبعتش الصورة تاني
    $since = (string) ($_SERVER['HTTP_IF_MODIFIED_SINCE'] ?? '');
    $match = (string) ($_SERVER['HTTP_IF_NONE_MATCH'] ?? '');
    if ($match === $etag || ($since !== '' && @strtotime($since) >= $mtime)) {
        http_response_code(304);
        return;
    }

    header('Content-Length: ' . (string) filesize($path));
    readfile($path);
}

/** حالة الطلب ووقت الوصول كـ JSON — بتتنادى من صفحة المتابعة كل ١٠ ثواني. */
function action_track_status(): void
{
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    if (!rate_limit('track-api:' . client_ip(), 300, 600)) {
        http_response_code(429);
        echo json_encode(['error' => 'slow_down']);
        return;
    }
    $order = order_by_token(clean_text($_GET['t'] ?? '', 40));
    if ($order === null) {
        http_response_code(404);
        echo json_encode(['error' => 'not_found']);
        return;
    }
    $remaining = eta_remaining($order);
    $total     = max(60, (int) $order['eta_minutes'] * 60);
    $progress  = $remaining === null ? null : max(0.0, min(1.0, 1 - ($remaining / $total)));
    echo json_encode([
        'status'       => $order['status'],
        'status_label' => status_label((string) $order['status']),
        'remaining'    => $remaining,
        'eta_text'     => $remaining !== null ? eta_text($remaining) : null,
        'progress'     => $progress,
        'updated'      => (int) $order['updated_at'],
    ], JSON_UNESCAPED_UNICODE);
}

/** تبديل لغة الموقع. */
function action_lang(): void
{
    set_lang((string) ($_GET['to'] ?? 'ar'));
    $back = preg_replace('/[^a-z.]/', '', (string) ($_GET['from'] ?? 'home')) ?: 'home';
    $args = [];
    foreach (['c', 'slug', 't', 'q', 'tab'] as $key) {
        if (isset($_GET[$key])) {
            $args[$key] = clean_text((string) $_GET[$key], 60);
        }
    }
    redirect(r_raw($back, $args));
}

/** تسجيل تنبيه «رجع المتاح». */
/** خريطة الموقع لمحركات البحث. */
function action_sitemap(): void
{
    header('Content-Type: application/xml; charset=utf-8');
    header('Cache-Control: public, max-age=3600');

    $base = rtrim(mail_site_url(), '/');
    $out  = '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
    $out .= '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";

    $add = static function (string $path, string $freq, string $priority) use (&$out, $base): void {
        $out .= "  <url>\n    <loc>" . e($base . $path) . "</loc>\n"
              . "    <changefreq>$freq</changefreq>\n    <priority>$priority</priority>\n  </url>\n";
    };

    $add('/', 'daily', '1.0');
    $add('/shop', 'daily', '0.9');
    $add('/branches', 'monthly', '0.6');
    $add('/terms', 'yearly', '0.2');
    $add('/privacy', 'yearly', '0.2');

    foreach (all('SELECT slug FROM categories ORDER BY sort') as $c) {
        $add('/shop/' . $c['slug'], 'weekly', '0.8');
    }
    foreach (all('SELECT slug FROM products WHERE active = 1 ORDER BY id') as $p) {
        $add('/product/' . $p['slug'], 'weekly', '0.7');
    }

    $out .= '</urlset>';
    echo $out;
}

const TILE_CACHE_MAX = 25000;   // ≈ 350 ميجا

/** البلاطة دي جوه مصر ولا لأ؟ (بنحسب حدود الصندوق على مستوى الزوم) */
function tile_in_service_area(int $z, int $x, int $y): bool
{
    // صندوق واسع حوالين مصر
    [$north, $south, $west, $east] = [32.2, 21.5, 24.3, 37.5];
    $n = 1 << $z;

    $xFrom = (int) floor(($west + 180) / 360 * $n);
    $xTo   = (int) floor(($east + 180) / 360 * $n);

    $toY = static function (float $lat) use ($n): int {
        $r = deg2rad($lat);
        return (int) floor((1 - log(tan($r) + 1 / cos($r)) / M_PI) / 2 * $n);
    };
    $yFrom = $toY($north);
    $yTo   = $toY($south);

    return $x >= $xFrom - 1 && $x <= $xTo + 1 && $y >= $yFrom - 1 && $y <= $yTo + 1;
}

/** عدد البلاطات المحفوظة — محسوبة ومخزنة عشان مانعدش الملفات كل مرة. */
function tiles_cached(): int
{
    $n = (int) setting('tiles_cached', '0');
    if ($n === 0) {
        $n = count((array) @glob(app_config('storage') . '/tiles/*/*/*.png'));
        setting_set('tiles_cached', (string) $n);
    }
    return $n;
}

/**
 * بروكسي بلاطات الخريطة: بنجيبها من TomTom بمفتاح السيرفر ونخزنها عندنا.
 * كده المفتاح مابيظهرش في المتصفح، والبلاطة المتكررة مابتتجابش تاني.
 */
function action_tile(): void
{
    $key = trim((string) setting('maps_api_key', ''));
    if ($key === '' || setting('maps_provider', 'google') !== 'tomtom') {
        abort(404);
    }

    $z = (int) ($_GET['z'] ?? 0);
    $x = (int) ($_GET['x'] ?? 0);
    $y = (int) ($_GET['y'] ?? 0);
    $max = (1 << $z) - 1;
    // الخريطة بتشتغل من زوم 4 لـ 18 بس — أي حاجة بره دي مش طلب حقيقي
    if ($z < 4 || $z > 18 || $x < 0 || $y < 0 || $x > $max || $y > $max) {
        abort(404);
    }
    // ومحصورة في مصر: ده بيقفل الملايين من البلاطات اللي محدش محتاجها
    if (!tile_in_service_area($z, $x, $y)) {
        abort(404);
    }

    $dir  = app_config('storage') . '/tiles/' . $z . '/' . $x;
    $file = $dir . '/' . $y . '.png';

    if (!is_file($file)) {
        if (!rate_limit('tile:' . client_ip(), 120, 600)) {
            abort(429);
        }
        $base = sprintf(
            'https://api.tomtom.com/map/1/tile/basic/main/%d/%d/%d.png?key=%s',
            $z, $x, $y, rawurlencode($key)
        );
        // بنجرب الأسماء بالعربي الأول، ولو الخدمة مارضيتش بناخد الافتراضي
        $status = 0;
        $body   = '';
        foreach ([$base . '&language=ar', $base] as $try) {
            [$status, $body] = http_get($try);
            if ($status === 200 && strlen((string) $body) > 100) {
                break;
            }
        }
        if ($status !== 200 || strlen((string) $body) < 100) {
            abort(404);
        }
        // سقف للكاش: لو اتملى، بنوصل البلاطة للعميل من غير ما نحفظها،
        // عشان حد ميقدرش يملا مساحة الاستضافة ويوقع الموقع
        if (tiles_cached() >= TILE_CACHE_MAX) {
            header('Content-Type: image/png');
            header('Cache-Control: public, max-age=86400');
            echo $body;
            return;
        }
        if (!is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }
        @file_put_contents($file, $body);
        setting_set('tiles_cached', (string) (tiles_cached() + 1));
    }

    $mtime = (int) @filemtime($file);
    $etag  = '"t' . $z . '-' . $x . '-' . $y . '-' . $mtime . '"';
    header('Content-Type: image/png');
    header('Cache-Control: public, max-age=2592000, immutable');
    header('ETag: ' . $etag);
    header('X-Content-Type-Options: nosniff');
    if ((string) ($_SERVER['HTTP_IF_NONE_MATCH'] ?? '') === $etag) {
        http_response_code(304);
        return;
    }
    header('Content-Length: ' . (string) filesize($file));
    readfile($file);
}

/**
 * فك لينك خرايط جوجل القصير وإرجاع الإحداثيات.
 * بنقبل نطاقات جوجل بس، وبنتبع التحويلة مرة واحدة.
 */
function action_maps_resolve(): void
{
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    csrf_check();

    if (!rate_limit('maps:' . client_ip(), 20, 600)) {
        echo json_encode(['ok' => false, 'why' => 'slow']);
        return;
    }

    $url = trim((string) ($_POST['url'] ?? ''));
    if ($url === '' || !preg_match('#^https://(maps\.app\.goo\.gl|goo\.gl|maps\.google\.[a-z.]+|www\.google\.[a-z.]+/maps)/#i', $url)) {
        echo json_encode(['ok' => false, 'why' => 'bad_url']);
        return;
    }

    $final = $url;
    for ($hop = 0; $hop < 4; $hop++) {
        $safe = safe_url($final);
        if ($safe === null) {
            break;
        }
        [$target, $ip, $host, $port] = $safe;
        $ch = curl_init($target);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HEADER         => true,
            CURLOPT_NOBODY         => true,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_TIMEOUT        => 8,
            CURLOPT_RESOLVE        => [$host . ':' . $port . ':' . $ip],
            CURLOPT_USERAGENT      => 'Mozilla/5.0 (compatible; BadrAlden/1.0)',
        ]);
        $head = (string) curl_exec($ch);
        $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($code >= 300 && $code < 400 && preg_match('/^location:\s*(\S+)/im', $head, $m)) {
            $final = trim($m[1]);
            continue;
        }
        break;
    }

    $coords = maps_coords($final);

    // بعض اللينكات القصيرة الإحداثيات بتبقى جوه الصفحة نفسها مش في الرابط
    if ($coords === null) {
        $safe = safe_url($final);
        if ($safe !== null) {
            [$target, $ip, $host, $port] = $safe;
            $ch = curl_init($target);
            curl_setopt_array($ch, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_FOLLOWLOCATION => false,
                CURLOPT_TIMEOUT        => 10,
                CURLOPT_RESOLVE        => [$host . ':' . $port . ':' . $ip],
                CURLOPT_USERAGENT      => 'Mozilla/5.0 (compatible; BadrAlden/1.0)',
                CURLOPT_RANGE          => '0-200000',
            ]);
            $body = (string) curl_exec($ch);
            curl_close($ch);
            $coords = maps_coords($body);
        }
    }

    if ($coords === null) {
        echo json_encode(['ok' => false, 'why' => 'no_coords']);
        return;
    }
    echo json_encode(['ok' => true, 'lat' => $coords[0], 'lng' => $coords[1]]);
}

/** استخراج الإحداثيات من أي شكل من أشكال روابط خرايط جوجل. */
function maps_coords(string $url): ?array
{
    $url = urldecode($url);
    $patterns = [
        '/!3d(-?\d+\.\d+)!4d(-?\d+\.\d+)/',   // مكان محدد — أدق من مركز الخريطة
        '/@(-?\d+\.\d+),(-?\d+\.\d+)/',
        '/[?&]q=(-?\d+\.\d+),\s*(-?\d+\.\d+)/',
        '/[?&]ll=(-?\d+\.\d+),\s*(-?\d+\.\d+)/',
        '/[?&]destination=(-?\d+\.\d+),\s*(-?\d+\.\d+)/',
    ];
    foreach ($patterns as $re) {
        if (preg_match($re, $url, $m) === 1) {
            $lat = (float) $m[1];
            $lng = (float) $m[2];
            if (abs($lat) <= 90 && abs($lng) <= 180 && ($lat !== 0.0 || $lng !== 0.0)) {
                return [$lat, $lng];
            }
        }
    }
    return null;
}

function action_stock_alert(): void
{
    csrf_check();
    $productId = (int) ($_POST['product_id'] ?? 0);
    $phone     = clean_text((string) ($_POST['phone'] ?? ''), 20);
    [$ok, $message] = alert_add($productId, current_branch(), $phone);
    flash($message, $ok ? 'ok' : 'warn');
    $slug = (string) scalar('SELECT slug FROM products WHERE id = ?', [$productId]);
    redirect($slug !== '' ? r_raw('product', ['slug' => $slug]) : r_raw('shop'));
}
