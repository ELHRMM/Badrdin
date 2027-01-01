<?php
declare(strict_types=1);

/* ================= لوحة الإدارة ================= */

function admin_login(): void
{
    if (auth_user() !== null) {
        redirect(r_raw('admin'));
    }
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
        $username = clean_text($_POST['username'] ?? '', 40);
        $password = (string) ($_POST['password'] ?? '');
        [$ok, $error] = auth_login($username, $password);
        if ($ok) {
            redirect(r_raw('admin'));
        }
        flash($error, 'warn');
        redirect(r_raw('admin.login'));
    }
    $hasUser = (int) scalar('SELECT COUNT(*) FROM users') > 0;
    render('admin/login', ['title' => 'دخول الإدارة', 'has_user' => $hasUser], 'admin/plain');
}

function admin_logout(): void
{
    auth_logout();
    flash('خرجت من اللوحة.');
    redirect(r_raw('admin.login'));
}

function admin_dashboard(): void
{
    $user = require_admin();
    $mine = user_branch();
    render('admin/dashboard', [
        'user'    => $user,
        'stats'   => dashboard_stats($mine),
        'recent'  => orders_list($mine > 0 ? ['branch' => $mine] : [], 8),
        'channel' => otp_channel(),
        'title'   => 'لوحة الإدارة',
    ], 'admin/layout');
}

function admin_orders(): void
{
    $user    = require_admin();
    $status  = clean_text($_GET['status'] ?? '', 20);
    $branch  = admin_branch((int) ($_GET['branch'] ?? 0));
    $search  = clean_text($_GET['q'] ?? '', 40);
    $page    = max(1, (int) ($_GET['page'] ?? 1));
    $perPage = 25;
    $filters = array_filter([
        'status' => array_key_exists($status, order_statuses()) ? $status : '',
        'branch' => isset(branches()[$branch]) ? $branch : 0,
        'q'      => $search,
    ]);

    render('admin/orders', [
        'user'    => $user,
        'orders'  => orders_list($filters, $perPage, ($page - 1) * $perPage),
        'total'   => orders_count($filters),
        'page'    => $page,
        'per'     => $perPage,
        'filters' => ['status' => $status, 'branch' => $branch, 'q' => $search],
        'title'   => 'الطلبات',
    ], 'admin/layout');
}

function admin_order(): void
{
    $user  = require_admin();
    $order = order_by_id((int) ($_GET['id'] ?? 0));
    if ($order === null) {
        abort(404, t('الطلب مش موجود.'));
    }
    require_branch((int) $order['branch']);
    render('admin/order', [
        'user'   => $user,
        'order'  => $order,
        'items'  => order_items((int) $order['id']),
        'events' => order_events((int) $order['id']),
        'title'  => 'طلب ' . $order['ref'],
    ], 'admin/layout');
}

/** فاتورة تتطبع — صفحة لوحدها من غير قايمة اللوحة. */
function admin_invoice(): void
{
    require_admin();
    $order = order_by_id((int) ($_GET['id'] ?? 0));
    if ($order === null) {
        abort(404, t('الطلب مش موجود.'));
    }
    require_branch((int) $order['branch']);

    render('admin/invoice', [
        'order'  => $order,
        'items'  => order_items((int) $order['id']),
        'branch' => branch_info((int) $order['branch']),
        'title'  => 'فاتورة ' . $order['ref'],
    ], null);
}

function admin_order_status(): void
{
    $user   = require_admin();
    $id     = (int) ($_POST['id'] ?? 0);
    $status = clean_text($_POST['status'] ?? '', 20);
    $note   = clean_text($_POST['note'] ?? '', 200);
    $target = order_by_id($id);
    if ($target !== null) {
        require_branch((int) $target['branch']);
    }
    if (!order_set_status($id, $status, (string) $user['username'], $note)) {
        flash('مقدرناش نغير الحالة.', 'warn');
    } else {
        flash('حدثنا حالة الطلب وبعتنا رسالة للعميل.');
    }
    redirect(r_raw('admin.order', ['id' => $id]));
}

function admin_products(): void
{
    $user   = require_admin();
    $branch = admin_branch((int) ($_GET['branch'] ?? 1));
    if (!isset(branches()[$branch])) {
        $branch = 1;
    }
    // فلتر بالقسم وبالظهور — الصفحة ممكن يبقى فيها مئات المنتجات
    $cat  = (int) ($_GET['cat'] ?? 0);
    $show = (string) ($_GET['show'] ?? '');
    $sql  = 'SELECT p.*, c.name AS category_name, s.price, s.grams
             FROM products p
             JOIN categories c ON c.id = p.category_id
             LEFT JOIN stock s ON s.product_id = p.id AND s.branch = ?
             WHERE 1 = 1';
    $args = [$branch];
    if ($cat > 0) {
        $sql .= ' AND p.category_id = ?';
        $args[] = $cat;
    }
    if ($show === 'on' || $show === 'off') {
        $sql .= ' AND p.active = ?';
        $args[] = $show === 'on' ? 1 : 0;
    }
    $rows = all($sql . ' ORDER BY c.sort, p.sort, p.id', $args);
    $counts = all('SELECT category_id, COUNT(*) AS n, SUM(active) AS shown FROM products GROUP BY category_id');
    render('admin/products', [
        'user'     => $user,
        'products' => $rows,
        'branch'   => $branch,
        'cat'      => $cat,
        'show'     => $show,
        'cats'     => categories(),
        'counts'   => array_column($counts, null, 'category_id'),
        'title'    => 'المنتجات والأسعار',
    ], 'admin/layout');
}

function admin_product_edit(): void
{
    $user = require_admin();
    $id   = (int) ($_GET['id'] ?? 0);
    $product = $id > 0 ? one('SELECT * FROM products WHERE id = ?', [$id]) : null;
    if ($id > 0 && $product === null) {
        abort(404, t('المنتج مش موجود.'));
    }
    $stock = [];
    foreach (array_keys(branches()) as $b) {
        $stock[$b] = one('SELECT * FROM stock WHERE product_id = ? AND branch = ?', [$id, $b]) ?? ['price' => 0, 'grams' => 0];
    }
    render('admin/product_edit', [
        'user'       => $user,
        'product'    => $product,
        'stock'      => $stock,
        'categories' => categories(),
        'title'      => $product !== null ? 'تعديل ' . $product['name'] : 'منتج جديد',
    ], 'admin/layout');
}

function admin_product_save(): void
{
    $user = require_admin();
    $id   = (int) ($_POST['id'] ?? 0);
    $name = clean_text($_POST['name'] ?? '', 60);
    $blurb = clean_text($_POST['blurb'] ?? '', 300);
    $nameEn  = clean_text($_POST['name_en'] ?? '', 60) ?: null;
    $blurbEn = clean_text($_POST['blurb_en'] ?? '', 300) ?: null;
    $categoryId = (int) ($_POST['category_id'] ?? 0);
    $unit = ($_POST['unit'] ?? 'kg') === 'piece' ? 'piece' : 'kg';
    $featured = isset($_POST['featured']) ? 1 : 0;
    $grind    = isset($_POST['grind']) ? 1 : 0;
    $active   = isset($_POST['active']) ? 1 : 0;

    if ($name === '' || scalar('SELECT 1 FROM categories WHERE id = ?', [$categoryId]) === null) {
        flash('اكتب اسم المنتج واختار القسم.', 'warn');
        redirect(r_raw('admin.product', ['id' => $id]));
    }

    $slug = clean_text($_POST['slug'] ?? '', 60);
    $slug = strtolower(preg_replace('/[^a-zA-Z0-9-]+/', '-', $slug) ?? '');
    $slug = trim($slug, '-');
    if ($slug === '') {
        $slug = 'p-' . substr(bin2hex(random_bytes(4)), 0, 8);
    }
    $clash = one('SELECT id FROM products WHERE slug = ? AND id <> ?', [$slug, $id]);
    if ($clash !== null) {
        $slug .= '-' . substr(bin2hex(random_bytes(2)), 0, 4);
    }

    $image = null;
    if (!empty($_FILES['image']['tmp_name'])) {
        $stored = store_upload($_FILES['image']);
        if ($stored === null) {
            flash('الصورة لازم تكون JPG أو PNG أو WEBP وأقل من ٣ ميجا.', 'warn');
            redirect(r_raw('admin.product', ['id' => $id]));
        }
        $image = 'u:' . $stored;
    }

    if ($id > 0) {
        $sql = 'UPDATE products SET name = ?, name_en = ?, slug = ?, category_id = ?, blurb = ?, blurb_en = ?, unit = ?, featured = ?, active = ?, grind = ?';
        $args = [$name, $nameEn, $slug, $categoryId, $blurb, $blurbEn, $unit, $featured, $active, $grind];
        // لو اتنقل لقسم تاني يقف في آخره
        $oldCat = (int) scalar('SELECT category_id FROM products WHERE id = ?', [$id]);
        if ($oldCat !== $categoryId) {
            $sql .= ', sort = ?';
            $args[] = product_next_sort($categoryId);
        }
        if ($image !== null) {
            $sql .= ', image = ?';
            $args[] = $image;
        }
        $sql .= ' WHERE id = ?';
        $args[] = $id;
        q($sql, $args);
        audit((string) $user['username'], 'product_update', $name);
    } else {
        q(
            'INSERT INTO products(name, name_en, slug, category_id, blurb, blurb_en, image, unit, featured, active, grind, sort) VALUES(?,?,?,?,?,?,?,?,?,?,?,?)',
            [$name, $nameEn, $slug, $categoryId, $blurb, $blurbEn, $image, $unit, $featured, $active, $grind, product_next_sort($categoryId)]
        );
        $id = last_id();
        foreach (array_keys(branches()) as $b) {
            q('INSERT INTO stock(product_id, branch, price, grams) VALUES(?,?,0,0)', [$id, $b]);
        }
        audit((string) $user['username'], 'product_create', $name);
    }

    if ($image !== null) {
        media_cards_build(5);
    }

    // الأسعار والمتاح لكل فرع
    $told = 0;
    foreach (array_keys(branches()) as $b) {
        $price = money_input($_POST['price'][$b] ?? 0);
        $qty   = qty_input($_POST['grams'][$b] ?? 0);
        $exists = scalar('SELECT 1 FROM stock WHERE product_id = ? AND branch = ?', [$id, $b]);
        if ($exists) {
            q('UPDATE stock SET price = ?, grams = ? WHERE product_id = ? AND branch = ?', [$price, $qty, $id, $b]);
        } else {
            q('INSERT INTO stock(product_id, branch, price, grams) VALUES(?,?,?,?)', [$id, $b, $price, $qty]);
        }
        $told += alerts_flush($id, $b, $qty);
    }

    flash('حفظنا المنتج.' . ($told > 0 ? ' وبعتنا لـ' . $told . ' عميل كانوا مستنيين المنتج ده.' : ''));
    redirect(r_raw('admin.products'));
}

/** آخر مكان في القسم (المنتج الجديد بيقف في الآخر). */
function product_next_sort(int $categoryId): int
{
    return (int) scalar('SELECT COALESCE(MAX(sort), 0) + 1 FROM products WHERE category_id = ?', [$categoryId]);
}

/** طلع/نزل منتج جوه قسمه — نفس الترتيب اللي العميل بيشوفه. */
function admin_product_move(): void
{
    require_admin();
    $raw    = (string) ($_POST['move'] ?? '');
    $branch = (int) ($_POST['branch'] ?? 1);
    $back   = r_raw('admin.products', ['branch' => $branch]);
    if (!preg_match('/^(\d{1,9}):(up|down)$/', $raw, $m)) {
        redirect($back);
    }
    $id  = (int) $m[1];
    $dir = $m[2];
    $cat = scalar('SELECT category_id FROM products WHERE id = ?', [$id]);
    if ($cat === null) {
        redirect($back);
    }

    $list = all('SELECT id FROM products WHERE category_id = ? ORDER BY sort, id', [(int) $cat]);
    $at = null;
    foreach ($list as $i => $row) {
        if ((int) $row['id'] === $id) {
            $at = $i;
            break;
        }
    }
    $swap = $dir === 'up' ? $at - 1 : $at + 1;
    if ($at === null || $swap < 0 || $swap >= count($list)) {
        redirect($back);
    }
    [$list[$at], $list[$swap]] = [$list[$swap], $list[$at]];

    db()->beginTransaction();
    try {
        foreach ($list as $i => $row) {
            q('UPDATE products SET sort = ? WHERE id = ?', [$i + 1, (int) $row['id']]);
        }
        db()->commit();
    } catch (Throwable $e) {
        db()->rollBack();
        throw $e;
    }
    redirect($back . '#p-' . $id);
}

/**
 * مسح منتج نهائيًا — المالك بس.
 * الطلبات القديمة بتفضل زي ما هي (اسم المنتج وسعره محفوظين في الطلب نفسه)،
 * والاشتراكات عليه بتتلغي، وتنبيهات «رجع المتاح» بتتمسح.
 */
function admin_product_delete(): void
{
    $user   = require_owner();
    $id     = (int) ($_POST['id'] ?? 0);
    $branch = (int) ($_POST['branch'] ?? 1);
    $back   = r_raw('admin.products', ['branch' => $branch]);
    $row    = one('SELECT name, slug FROM products WHERE id = ?', [$id]);
    if ($row === null) {
        flash('المنتج ده مش موجود.', 'warn');
        redirect($back);
    }

    $subs = (int) scalar("SELECT COUNT(*) FROM subscriptions WHERE product_id = ? AND status <> 'cancelled'", [$id]);
    $now  = time();
    db()->beginTransaction();
    try {
        q('UPDATE order_items SET product_id = NULL WHERE product_id = ?', [$id]);
        q("UPDATE subscriptions SET status = 'cancelled', updated_at = ? WHERE product_id = ? AND status <> 'cancelled'", [$now, $id]);
        q('DELETE FROM stock_alerts WHERE product_id = ?', [$id]);
        q('DELETE FROM push_stock WHERE product_id = ?', [$id]);
        q("UPDATE banners SET active = 0 WHERE target_type = 'product' AND target_slug = ?", [(string) $row['slug']]);
        q('DELETE FROM stock WHERE product_id = ?', [$id]);
        q('DELETE FROM products WHERE id = ?', [$id]);
        db()->commit();
    } catch (Throwable $e) {
        db()->rollBack();
        throw $e;
    }
    audit((string) $user['username'], 'product_delete', (string) $row['name']);
    flash('اتمسح «' . $row['name'] . '».' . ($subs > 0 ? ' واتلغى ' . $subs . ' اشتراك كان عليه.' : ''));
    redirect($back);
}

/** تعديل سريع للسعر والمتاح من جدول المنتجات. */
function admin_stock_save(): void
{
    $user   = require_admin();
    $branch = admin_branch((int) ($_POST['branch'] ?? 1));
    if (!isset(branches()[$branch])) {
        $branch = 1;
    }
    $prices = $_POST['price'] ?? [];
    $qtys   = $_POST['grams'] ?? [];
    $shown  = $_POST['show'] ?? [];
    $shown  = is_array($shown) ? $shown : [];
    $told   = 0;
    $flips  = 0;
    if (is_array($prices)) {
        foreach ($prices as $pid => $value) {
            $pid   = (int) $pid;
            $price = money_input($value);
            $qty   = qty_input($qtys[$pid] ?? 0);
            // صف المنتج ممكن يبقى ناقصه صف مخزون للفرع ده (منتج جديد)
            if (scalar('SELECT 1 FROM stock WHERE product_id = ? AND branch = ?', [$pid, $branch]) === null) {
                // المنتج مش متسجل في الفرع ده: بيدخل الفرع بس لما يتحطله سعر
                if ($price > 0) {
                    q('INSERT INTO stock(product_id, branch, price, grams) VALUES(?,?,?,?)', [$pid, $branch, $price, $qty]);
                }
            } else {
                q('UPDATE stock SET price = ?, grams = ? WHERE product_id = ? AND branch = ?', [$price, $qty, $pid, $branch]);
            }
            // «معروض» بقى من نفس الجدول: علم وشيل واحفظ مرة واحدة
            $want = isset($shown[$pid]) ? 1 : 0;
            $flips += q('UPDATE products SET active = ? WHERE id = ? AND active <> ?', [$want, $pid, $want])->rowCount();
            $told += alerts_flush($pid, $branch, $qty);
        }
    }
    audit((string) $user['username'], 'stock_update', 'فرع ' . branch_name($branch));
    flash('حدثنا الأسعار والمتاح في فرع ' . branch_name($branch) . '.'
        . ($flips > 0 ? ' واتغير ظهور ' . $flips . ' منتج.' : '')
        . ($told > 0 ? ' وبعتنا لـ' . $told . ' عميل كانوا مستنيين.' : ''));
    $back = ['branch' => $branch];
    $cat  = (int) ($_POST['cat'] ?? 0);
    $show = (string) ($_POST['show_filter'] ?? '');
    if ($cat > 0) {
        $back['cat'] = $cat;
    }
    if ($show === 'on' || $show === 'off') {
        $back['show'] = $show;
    }
    redirect(r_raw('admin.products', $back));
}

function admin_settings(): void
{
    $user = require_owner();
    render('admin/settings', [
        'user'  => $user,
        'title' => 'الإعدادات',
    ], 'admin/layout');
}

function admin_settings_save(): void
{
    $user = require_owner();
    $channel = (string) ($_POST['otp_channel'] ?? 'log');
    if (!in_array($channel, ['log', 'sms', 'whatsapp', 'email'], true)) {
        $channel = 'log';
    }
    setting_set('otp_channel', $channel);
    setting_set('order_code', isset($_POST['order_code']) ? '1' : '0');

    // واتساب
    setting_set('wa_phone_id', clean_text($_POST['wa_phone_id'] ?? '', 40));
    setting_set('wa_template', clean_text($_POST['wa_template'] ?? '', 60));
    setting_set('wa_lang', clean_text($_POST['wa_lang'] ?? 'ar', 10));
    setting_set('wa_kind', ($_POST['wa_kind'] ?? 'auth') === 'plain' ? 'plain' : 'auth');
    setting_set('maps_provider', ($_POST['maps_provider'] ?? 'google') === 'tomtom' ? 'tomtom' : 'google');
    $waToken = (string) ($_POST['wa_token'] ?? '');
    if ($waToken !== '' && $waToken !== '********') {
        setting_set('wa_token', $waToken, true);
    }

    // SMS
    setting_set('signup_code', isset($_POST['signup_code']) ? '1' : '0');
    setting_set('sms_provider', ($_POST['sms_provider'] ?? '') === 'zadx' ? 'zadx' : 'url');
    foreach (['zadx_key', 'zadx_secret'] as $k) {
        $v = trim((string) ($_POST[$k] ?? ''));
        if ($v !== '' && $v !== '********') {
            setting_set($k, header_safe(mb_substr($v, 0, 200)), true);
        }
    }
    setting_set('zadx_template', preg_replace('/\D+/', '', (string) ($_POST['zadx_template'] ?? '')) ?? '');
    setting_set('zadx_balance_cache', '');
    setting_set('sms_url', clean_text($_POST['sms_url'] ?? '', 300));
    setting_set('sms_body', clean_text($_POST['sms_body'] ?? '', 500));
    setting_set('sms_sender', clean_text($_POST['sms_sender'] ?? '', 40));
    setting_set('sms_user', clean_text($_POST['sms_user'] ?? '', 60));
    $smsPass = (string) ($_POST['sms_pass'] ?? '');
    if ($smsPass !== '' && $smsPass !== '********') {
        setting_set('sms_pass', $smsPass, true);
    }
    $smsAuth = (string) ($_POST['sms_auth_header'] ?? '');
    if ($smsAuth !== '' && $smsAuth !== '********') {
        setting_set('sms_auth_header', clean_text($smsAuth, 300), true);
    }

    // إيميل
    setting_set('smtp_host', clean_text($_POST['smtp_host'] ?? '', 120));
    setting_set('smtp_port', (string) max(0, (int) ($_POST['smtp_port'] ?? 587)));
    $smtpSecure = (string) ($_POST['smtp_secure'] ?? 'tls');
    setting_set('smtp_secure', in_array($smtpSecure, ['tls', 'ssl', 'none'], true) ? $smtpSecure : 'tls');
    setting_set('smtp_user', clean_text($_POST['smtp_user'] ?? '', 120));
    setting_set('smtp_from', clean_text($_POST['smtp_from'] ?? '', 120));
    setting_set('fb_pixel', preg_replace('/\D+/', '', (string) ($_POST['fb_pixel'] ?? '')) ?? '');
    setting_set('welcome_coupon', strtoupper(clean_text($_POST['welcome_coupon'] ?? '', 24)));
    // بنسيب الأسطر زي ما هي عشان كل طحنة في سطر
    $grindRaw = (string) ($_POST['grind_options'] ?? '');
    $grindRaw = preg_replace('~\R~u', "\n", $grindRaw) ?? '';
    $grindRaw = trim(mb_substr(strip_tags($grindRaw), 0, 600));
    setting_set('grind_options', $grindRaw);
    $siteUrl = trim(clean_text($_POST['site_url'] ?? '', 120));
    setting_set('site_url', preg_match('#^https?://#i', $siteUrl) === 1 ? rtrim($siteUrl, '/') : '');
    $smtpPass = (string) ($_POST['smtp_pass'] ?? '');
    if ($smtpPass !== '' && $smtpPass !== '********') {
        setting_set('smtp_pass', $smtpPass, true);
    }

    // الفروع والتوصيل
    foreach (array_keys(branches()) as $b) {
        setting_set('branch_address_' . $b, clean_text($_POST['branch_address'][$b] ?? '', 200));
        $mapLink = clean_text($_POST['branch_map'][$b] ?? '', 300);
        if ($mapLink === '' || preg_match('#^https://[a-z0-9.\-/_?=&%]+$#i', $mapLink) === 1) {
            setting_set('branch_map_' . $b, $mapLink);
        }
        $lat = (float) ($_POST['branch_lat'][$b] ?? 0);
        $lng = (float) ($_POST['branch_lng'][$b] ?? 0);
        if (abs($lat) <= 90 && abs($lng) <= 180) {
            setting_set('branch_lat_' . $b, (string) round($lat, 6));
            setting_set('branch_lng_' . $b, (string) round($lng, 6));
        }
    }
    setting_set('prep_minutes', (string) max(0, min(240, (int) ($_POST['prep_minutes'] ?? 20))));
    setting_set('avg_speed_kmh', (string) max(5, min(80, (int) ($_POST['avg_speed_kmh'] ?? 22))));
    $mapsKey = (string) ($_POST['maps_api_key'] ?? '');
    if ($mapsKey !== '' && $mapsKey !== '********') {
        setting_set('maps_api_key', clean_text($mapsKey, 200), true);
    }

    // المتجر
    foreach (array_keys(branches()) as $b) {
        setting_set('delivery_fee_' . $b, (string) money_input($_POST['delivery_fee'][$b] ?? 0));
    }
    setting_set('free_delivery_over', (string) money_input($_POST['free_delivery_over'] ?? 0));
    setting_set('min_order', (string) money_input($_POST['min_order'] ?? 0));
    setting_set('whatsapp_order_number', clean_text($_POST['whatsapp_order_number'] ?? '', 20));
    setting_set('maintenance', isset($_POST['maintenance']) ? '1' : '0');

    // زيادة البيع
    setting_set('ref_on', isset($_POST['ref_on']) ? '1' : '0');
    setting_set('ref_kind', ($_POST['ref_kind'] ?? '') === 'fixed' ? 'fixed' : 'percent');
    setting_set('ref_value', (string) max(1, min(50, (int) ($_POST['ref_value'] ?? 10))));
    setting_set('ref_value_fixed', (string) max(0, money_input($_POST['ref_value_fixed'] ?? 0)));
    setting_set('gift_on', isset($_POST['gift_on']) ? '1' : '0');
    setting_set('gift_wrap_fee', (string) max(0, money_input($_POST['gift_wrap_fee'] ?? 0)));
    setting_set('sub_on', isset($_POST['sub_on']) ? '1' : '0');
    setting_set('sub_discount', (string) max(0, min(50, (int) ($_POST['sub_discount'] ?? 0))));
    setting_set('low_on', isset($_POST['low_on']) ? '1' : '0');
    setting_set('low_days_per_kg', (string) max(10, min(120, (int) ($_POST['low_days_per_kg'] ?? 40))));

    // وضع الافتتاح (صفحة العداد)
    $soonOn  = isset($_POST['soon']) ? '1' : '0';
    $soonAt  = clean_text($_POST['soon_at'] ?? '', 20);
    $wasOn   = setting_int('soon', 0) === 1;
    setting_set('soon', $soonOn);
    setting_set('soon_at', $soonAt);
    setting_set('soon_auto', isset($_POST['soon_auto']) ? '1' : '0');
    setting_set('app_open_when_soon', isset($_POST['app_open_when_soon']) ? '1' : '0');
    if ($soonOn === '1' && (!$wasOn || setting('soon_from', '') === '')) {
        setting_set('soon_from', (string) time());
    }

    // المواعيد
    $time = static function ($v): string {
        $v = trim((string) $v);
        return preg_match('/^([01]?\d|2[0-3]):[0-5]\d$/', $v) === 1 ? $v : '';
    };
    $from = $time($_POST['open_from'] ?? '');
    $to   = $time($_POST['open_to'] ?? '');
    if ($from !== '') {
        setting_set('open_from', $from);
    }
    if ($to !== '') {
        setting_set('open_to', $to);
    }
    setting_set('closed_blocks_orders', isset($_POST['closed_blocks_orders']) ? '1' : '0');

    // شرايح التوصيل بالمسافة
    $bands = [];
    $kms   = $_POST['band_km'] ?? [];
    $fees  = $_POST['band_fee'] ?? [];
    if (is_array($kms)) {
        foreach ($kms as $i => $km) {
            $km  = (float) $km;
            $fee = money_input($fees[$i] ?? 0);
            if ($km > 0) {
                $bands[] = rtrim(rtrim(number_format($km, 1, '.', ''), '0'), '.') . ':' . $fee;
            }
        }
    }
    if ($bands !== []) {
        setting_set('delivery_bands', implode('|', $bands));
    }
    setting_set('delivery_default', (string) money_input($_POST['delivery_default'] ?? 3500));

    // الولاء
    setting_set('loyalty_on', isset($_POST['loyalty_on']) ? '1' : '0');
    setting_set('stamps_per_reward', (string) max(2, min(20, (int) ($_POST['stamps_per_reward'] ?? 5))));
    setting_set('maintenance_note', clean_text($_POST['maintenance_note'] ?? '', 200));

    audit((string) $user['username'], 'settings_update', 'قناة التأكيد: ' . $channel);
    flash('حفظنا الإعدادات.');
    redirect(r_raw('admin.settings'));
}

/** إرسال رسالة تجربة للتأكد من إعدادات القناة. */
function admin_settings_test(): void
{
    $user   = require_owner();
    $target = clean_text($_POST['target'] ?? '', 80);
    if (otp_channel() === 'email') {
        $clean = valid_email($target);
        if ($clean === null) {
            flash('اكتب إيميل صحيح للتجربة.', 'warn');
            redirect(r_raw('admin.settings'));
        }
        $target = $clean;
    } else {
        $phone = normalize_phone($target);
        if ($phone === null) {
            flash('اكتب رقم موبايل مصري صحيح للتجربة.', 'warn');
            redirect(r_raw('admin.settings'));
        }
        $target = $phone;
    }
    [$ok, $error] = send_message($target, 'رسالة تجربة من موقع محمصة بدر الدين. لو وصلتك يبقى الإعدادات تمام.', 'test');
    audit((string) $user['username'], 'settings_test', otp_channel() . ' → ' . ($ok ? 'نجحت' : 'فشلت'));
    flash($ok ? 'بعتنا رسالة التجربة.' : 'فشل الإرسال: ' . (string) $error, $ok ? 'ok' : 'warn');
    redirect(r_raw('admin.settings'));
}

function admin_messages(): void
{
    // السجل فيه أكواد التأكيد، فهو لصاحب المحمصة بس
    $user = require_owner();
    render('admin/messages', [
        'user'     => $user,
        'messages' => all('SELECT * FROM messages ORDER BY id DESC LIMIT 100'),
        'title'    => 'سجل الرسائل',
    ], 'admin/layout');
}

function admin_audit(): void
{
    $user = require_owner();
    render('admin/audit', [
        'user'  => $user,
        'rows'  => all('SELECT * FROM audit ORDER BY id DESC LIMIT 200'),
        'title' => 'سجل العمليات',
    ], 'admin/layout');
}

function admin_account(): void
{
    $user = require_admin();
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
        [$ok, $error] = change_password((int) $user['id'], (string) ($_POST['current'] ?? ''), (string) ($_POST['new'] ?? ''));
        flash($ok ? 'غيرنا الباسورد.' : $error, $ok ? 'ok' : 'warn');
        redirect(r_raw('admin.account'));
    }
    render('admin/account', ['user' => $user, 'title' => 'حسابي'], 'admin/layout');
}

/** حفظ صورة مرفوعة بعد التحقق منها. يرجع اسم الملف أو null. */
/**
 * خلية CSV آمنة: لو العميل كتب اسمه يبدأ بـ = أو + أو - أو @،
 * إكسل بيعتبرها معادلة وبيشغلها. بنحط ' قبلها فتفضل نص عادي.
 */
function csv_cell(mixed $value): string
{
    $v = (string) $value;
    if ($v !== '' && str_contains("=+-@\t\r", $v[0])) {
        return "'" . $v;
    }
    return $v;
}

function store_upload(array $file): ?string
{
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        return null;
    }
    if (($file['size'] ?? 0) > 12 * 1024 * 1024) {
        return null;
    }
    $tmp = (string) $file['tmp_name'];
    if (!is_uploaded_file($tmp)) {
        return null;
    }
    $info = @getimagesize($tmp);
    if ($info === false) {
        return null;
    }
    $allowed = [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_WEBP => 'webp'];
    $type = $info[2] ?? 0;
    if (!isset($allowed[$type])) {
        return null;
    }
    // صورة صغيرة الحجم ممكن تكون أبعادها ضخمة، وفكها بياكل رامة السيرفر كلها
    // (الحد ده أكبر من أي كاميرا موبايل بكتير، فمش هيعطل رفع عادي)
    $pixels = (int) ($info[0] ?? 0) * (int) ($info[1] ?? 0);
    if ($pixels <= 0 || $pixels > 50_000_000) {
        flash('الصورة دي أبعادها كبيرة جدًا. صغرها الأول وبعدين ارفعها.', 'warn');
        return null;
    }
    // التصغير + WebP + الحفظ في media/ علشان الصفحة تفتح بسرعة
    $stored = image_store($tmp, $type, 1600, 80);
    if ($stored !== null) {
        return $stored['file'];
    }

    // لو GD مش متاحة لأي سبب: نرجع للطريقة القديمة
    $dir = app_config('uploads');
    if (!is_dir($dir) && !@mkdir($dir, 0770, true) && !is_dir($dir)) {
        return null;
    }
    $name = bin2hex(random_bytes(16)) . '.' . $allowed[$type];
    if (!@move_uploaded_file($tmp, $dir . '/' . $name)) {
        return null;
    }
    @chmod($dir . '/' . $name, 0640);
    return $name;
}

/* ================= بانرات العروض ================= */

function admin_banners(): void
{
    $user = require_owner();
    render('admin/banners', [
        'user'       => $user,
        'banners'    => all('SELECT * FROM banners ORDER BY sort, id'),
        'products'   => all('SELECT slug, name FROM products WHERE active = 1 ORDER BY name'),
        'categories' => categories(),
        'title'      => 'بانرات العروض',
    ], 'admin/layout');
}

function admin_banner_save(): void
{
    $user  = require_owner();
    $id    = (int) ($_POST['id'] ?? 0);
    $title = clean_text($_POST['title'] ?? '', 80);
    $sub   = clean_text($_POST['subtitle'] ?? '', 120);
    $type  = ($_POST['target_type'] ?? 'product') === 'category' ? 'category' : 'product';
    $slug  = clean_text($_POST['target_slug'] ?? '', 60);
    $sort  = max(0, min(99, (int) ($_POST['sort'] ?? 0)));
    $active = isset($_POST['active']) ? 1 : 0;

    $image = null;
    if (!empty($_FILES['image']['tmp_name'])) {
        $stored = store_upload($_FILES['image']);
        if ($stored === null) {
            flash('الصورة لازم تكون JPG أو PNG أو WEBP.', 'warn');
            redirect(r_raw('admin.banners'));
        }
        $image = 'u:' . $stored;
    }

    // صورة من غير كلام تمام، بس لازم يكون فيه حاجة تتعرض
    $hasImage = $image !== null;
    if (!$hasImage && $id > 0) {
        $old      = one('SELECT image FROM banners WHERE id = ?', [$id]);
        $hasImage = !empty($old['image']);
    }
    if ($title === '' && !$hasImage) {
        flash('حط صورة للبانر، أو اكتب عنوان.', 'warn');
        redirect(r_raw('admin.banners'));
    }

    if ($id > 0) {
        $sql  = 'UPDATE banners SET title = ?, subtitle = ?, target_type = ?, target_slug = ?, sort = ?, active = ?';
        $args = [$title, $sub, $type, $slug, $sort, $active];
        if ($image !== null) {
            $sql .= ', image = ?';
            $args[] = $image;
        }
        $sql .= ' WHERE id = ?';
        $args[] = $id;
        q($sql, $args);
        audit((string) $user['username'], 'banner_update', $title);
    } else {
        q(
            'INSERT INTO banners(title, subtitle, image, target_type, target_slug, active, sort) VALUES(?,?,?,?,?,?,?)',
            [$title, $sub, $image, $type, $slug, $active, $sort]
        );
        audit((string) $user['username'], 'banner_create', $title);
    }
    flash('حفظنا البانر.');
    redirect(r_raw('admin.banners'));
}

function admin_banner_delete(): void
{
    $user = require_owner();
    $id   = (int) ($_POST['id'] ?? 0);
    $row  = one('SELECT title FROM banners WHERE id = ?', [$id]);
    if ($row !== null) {
        q('DELETE FROM banners WHERE id = ?', [$id]);
        audit((string) $user['username'], 'banner_delete', (string) $row['title']);
        flash('شلنا البانر.');
    }
    redirect(r_raw('admin.banners'));
}

/** تبديل سريع لوضع التطوير من لوحة النظرة العامة. */
function admin_maintenance_toggle(): void
{
    $user = require_owner();
    $on   = setting_int('maintenance', 0) === 1 ? '0' : '1';
    setting_set('maintenance', $on);
    audit((string) $user['username'], 'maintenance', $on === '1' ? 'قفل الموقع' : 'فتح الموقع');
    flash($on === '1' ? 'قفلنا الموقع للزوار. إنت لسه شايفه عادي وإنت داخل باللوحة.' : 'الموقع رجع شغال للزوار.');
    redirect(r_raw('admin'));
}

/* ================= تحويل الطلب لفرع تاني ================= */

function admin_order_branch(): void
{
    $user   = require_owner();
    $id     = (int) ($_POST['id'] ?? 0);
    $branch = admin_branch((int) ($_POST['branch'] ?? 0));
    $note   = clean_text($_POST['note'] ?? '', 200);

    [$ok, $message] = order_move_branch($id, $branch, (string) $user['username'], $note);
    flash($message, $ok ? 'ok' : 'warn');
    redirect(r_raw('admin.order', ['id' => $id]));
}

/** مسح طلب — المالك بس. */
function admin_order_delete(): void
{
    $user = require_owner();
    $id   = (int) ($_POST['id'] ?? 0);
    if ($id > 0 && order_delete($id, (string) $user['username'])) {
        flash('ok', 'الطلب اتمسح خلاص.');
    } else {
        flash('err', 'مفيش طلب بالرقم ده.');
    }
    redirect(r_raw('admin.orders'));
}

/** تحريك بانر فوق أو تحت في الترتيب. */
function admin_banner_move(): void
{
    require_owner();
    $id  = (int) ($_POST['id'] ?? 0);
    $dir = ($_POST['dir'] ?? 'up') === 'down' ? 'down' : 'up';

    $list = all('SELECT id, sort FROM banners ORDER BY sort, id');
    $at   = null;
    foreach ($list as $i => $row) {
        if ((int) $row['id'] === $id) {
            $at = $i;
            break;
        }
    }
    if ($at === null) {
        redirect(r_raw('admin.banners'));
    }
    $swap = $dir === 'up' ? $at - 1 : $at + 1;
    if ($swap < 0 || $swap >= count($list)) {
        redirect(r_raw('admin.banners'));
    }

    // بنعيد ترقيم الكل بالترتيب الجديد علشان ما يحصلش تساوي في الأرقام
    $order = $list;
    [$order[$at], $order[$swap]] = [$order[$swap], $order[$at]];
    foreach ($order as $i => $row) {
        q('UPDATE banners SET sort = ? WHERE id = ?', [$i + 1, (int) $row['id']]);
    }
    flash('اتظبط الترتيب.');
    redirect(r_raw('admin.banners'));
}

/* ---------------- الأقسام ---------------- */

/** صفحة الأقسام: إضافة، تعديل اسم، ترتيب، حذف. */
function admin_categories(): void
{
    $user = require_owner();

    $rows = all(
        'SELECT c.id, c.name, c.name_en, c.slug, c.sort,
                (SELECT COUNT(*) FROM products p WHERE p.category_id = c.id) AS items
         FROM categories c ORDER BY c.sort, c.id'
    );

    render('admin/categories', [
        'user'  => $user,
        'rows'  => $rows,
        'route' => 'admin.categories',
        'title' => 'الأقسام',
    ], 'admin/layout');
}

/** كود القسم من الاسم — إنجليزي لو متكتب، وإلا رقم ثابت من الاسم العربي. */
function category_slug(string $name, string $nameEn = ''): string
{
    $base = trim($nameEn) !== '' ? $nameEn : $name;
    $slug = strtolower(trim((string) preg_replace('/[^A-Za-z0-9]+/', '-', $base), '-'));
    if ($slug === '') {
        $slug = 'c' . substr(md5($name), 0, 6);
    }
    return substr($slug, 0, 40);
}

/** إضافة قسم أو تعديل اسمه — المالك بس. */
function admin_category_save(): void
{
    $user   = require_owner();
    $id     = (int) ($_POST['id'] ?? 0);
    $name   = clean_text($_POST['name'] ?? '', 60);
    $nameEn = clean_text($_POST['name_en'] ?? '', 60);

    if ($name === '') {
        flash('اكتب اسم القسم الأول.', 'warn');
        redirect(r_raw('admin.categories'));
    }

    if ($id > 0) {
        $row = one('SELECT name FROM categories WHERE id = ?', [$id]);
        if ($row === null) {
            flash('القسم ده مش موجود.', 'warn');
            redirect(r_raw('admin.categories'));
        }
        // الكود مابيتغيرش بعد ما القسم يتعمل، عشان اللينكات القديمة تفضل شغالة
        q('UPDATE categories SET name = ?, name_en = ? WHERE id = ?', [$name, $nameEn, $id]);
        audit((string) $user['username'], 'category_edit', $name);
        flash('اتظبط اسم القسم.');
        redirect(r_raw('admin.categories'));
    }

    // قسم جديد: الكود لازم يكون مش متكرر
    $slug = category_slug($name, $nameEn);
    $try  = $slug;
    $n    = 2;
    while (one('SELECT id FROM categories WHERE slug = ?', [$try]) !== null) {
        $try = $slug . '-' . $n++;
    }

    $next = (int) scalar('SELECT COALESCE(MAX(sort), 0) + 1 FROM categories');
    q('INSERT INTO categories(name, name_en, slug, sort) VALUES(?, ?, ?, ?)', [$name, $nameEn, $try, $next]);
    audit((string) $user['username'], 'category_add', $name);
    flash('اتضاف قسم «' . $name . '».');
    redirect(r_raw('admin.categories'));
}

/** ترتيب الأقسام — المالك بس. */
function admin_category_move(): void
{
    require_owner();
    $id  = (int) ($_POST['id'] ?? 0);
    $dir = ($_POST['dir'] ?? 'up') === 'down' ? 'down' : 'up';

    $list = all('SELECT id FROM categories ORDER BY sort, id');
    $at   = null;
    foreach ($list as $i => $row) {
        if ((int) $row['id'] === $id) {
            $at = $i;
            break;
        }
    }
    if ($at === null) {
        redirect(r_raw('admin.categories'));
    }
    $swap = $dir === 'up' ? $at - 1 : $at + 1;
    if ($swap < 0 || $swap >= count($list)) {
        redirect(r_raw('admin.categories'));
    }

    $order = $list;
    [$order[$at], $order[$swap]] = [$order[$swap], $order[$at]];
    foreach ($order as $i => $row) {
        q('UPDATE categories SET sort = ? WHERE id = ?', [$i + 1, (int) $row['id']]);
    }
    flash('اتظبط الترتيب.');
    redirect(r_raw('admin.categories'));
}

/** حذف قسم — المالك بس، والقسم لازم يكون فاضي. */
function admin_category_delete(): void
{
    $user = require_owner();
    $id   = (int) ($_POST['id'] ?? 0);
    $row  = one('SELECT name FROM categories WHERE id = ?', [$id]);
    if ($row === null) {
        flash('القسم ده مش موجود.', 'warn');
        redirect(r_raw('admin.categories'));
    }

    // مابنمسحش قسم فيه منتجات — المنتجات تتنقل الأول
    $items = (int) scalar('SELECT COUNT(*) FROM products WHERE category_id = ?', [$id]);
    if ($items > 0) {
        flash('القسم ده فيه ' . $items . ' منتج. انقلهم لقسم تاني الأول وبعدين امسحه.', 'warn');
        redirect(r_raw('admin.categories'));
    }
    if ((int) scalar('SELECT COUNT(*) FROM categories') <= 1) {
        flash('ده آخر قسم — لازم يفضل واحد على الأقل.', 'warn');
        redirect(r_raw('admin.categories'));
    }

    q('DELETE FROM categories WHERE id = ?', [$id]);
    audit((string) $user['username'], 'category_delete', (string) $row['name']);
    flash('اتمسح قسم «' . $row['name'] . '».');
    redirect(r_raw('admin.categories'));
}

/** حذف كود خصم — المالك بس. */
function admin_coupon_delete(): void
{
    $user = require_owner();
    $id   = (int) ($_POST['id'] ?? 0);
    $row  = one('SELECT code, used_count FROM coupons WHERE id = ?', [$id]);
    if ($row === null) {
        flash('الكود ده مش موجود.', 'warn');
        redirect(r_raw('admin.coupons'));
    }

    q('DELETE FROM coupons WHERE id = ?', [$id]);
    audit((string) $user['username'], 'coupon_delete', (string) $row['code']);

    // لو الكود اتبعت في رسايل الترحيب نوقفها عشان مايتبعتش كود ماشي
    if (strtoupper(trim((string) setting('welcome_coupon', ''))) === strtoupper((string) $row['code'])) {
        setting_set('welcome_coupon', '');
        flash('اتمسح الكود، وشلناه من رسالة الترحيب كمان.');
    } else {
        flash('اتمسح الكود.');
    }
    redirect(r_raw('admin.coupons'));
}

/* ================= الهدايا ================= */

function admin_gifts(): void
{
    $user   = require_admin();
    $branch = sees_all_branches() ? (int) ($_GET['branch'] ?? 0) : user_branch();
    $page   = max(1, (int) ($_GET['page'] ?? 1));
    $per    = 40;

    $f = [
        'q'      => clean_text($_GET['q'] ?? '', 60),
        'has'    => 'gift',
        'branch' => $branch,
        'sort'   => 'gift',
    ];
    $board = customers_board($f, $page, $per);

    render('admin/gifts', [
        'title'   => 'الهدايا',
        'user'    => $user,
        'rows'    => $board['rows'],
        'total'   => $board['total'],
        'pages'   => (int) max(1, ceil($board['total'] / $per)),
        'page'    => $page,
        'filters' => $f,
        'stats'   => rewards_stats($branch),
        'need'    => stamps_needed(),
    ], 'admin/layout');
}

/** تسليم هدية أو إلغاؤها. */
function admin_gift_act(): void
{
    $user = require_admin();
    $id   = (int) ($_POST['id'] ?? 0);
    $act  = ($_POST['act'] ?? 'give') === 'clear' ? 'clear' : 'give';

    if ($act === 'clear') {
        if (!sees_all_branches()) {
            flash('إلغاء الهدايا للمالك بس.', 'warn');
            redirect(r_raw('admin.gifts'));
        }
        flash(reward_clear($id, (string) $user['username']) ? 'اتلغت هدايا العميل.' : 'مفيش هدايا عند العميل ده.', 'ok');
    } else {
        flash(reward_give($id, (string) $user['username']) ? 'اتسلمت. نقصنا هدية من رصيده.' : 'مفيش هدايا عند العميل ده.', 'ok');
    }
    redirect(r_raw('admin.gifts'));
}

/* ================= العملاء ================= */

function admin_customers(): void
{
    $user   = require_admin();
    $branch = sees_all_branches() ? (int) ($_GET['branch'] ?? 0) : user_branch();
    $page   = max(1, (int) ($_GET['page'] ?? 1));
    $f = [
        'q'      => clean_text($_GET['q'] ?? '', 60),
        'has'    => in_array((string) ($_GET['has'] ?? ''), ['email', 'account', 'orders'], true) ? (string) $_GET['has'] : '',
        'branch' => $branch,
        'sort'   => in_array((string) ($_GET['sort'] ?? ''), ['new', 'spend', 'count', 'name'], true) ? (string) $_GET['sort'] : 'new',
    ];
    $per   = 40;
    $board = customers_board($f, $page, $per);

    render('admin/customers', [
        'title'   => 'العملاء',
        'user'    => $user,
        'rows'    => $board['rows'],
        'total'   => $board['total'],
        'pages'   => (int) max(1, ceil($board['total'] / $per)),
        'page'    => $page,
        'filters' => $f,
        'stats'   => customers_stats($branch),
    ], 'admin/layout');
}

/** تصدير العملاء CSV — بنفس الفلاتر اللي على الشاشة. */
function admin_customers_export(): void
{
    $user   = require_admin();
    $branch = sees_all_branches() ? (int) ($_GET['branch'] ?? 0) : user_branch();
    $f = [
        'q'      => clean_text($_GET['q'] ?? '', 60),
        'has'    => in_array((string) ($_GET['has'] ?? ''), ['email', 'account', 'orders'], true) ? (string) $_GET['has'] : '',
        'branch' => $branch,
        'sort'   => in_array((string) ($_GET['sort'] ?? ''), ['new', 'spend', 'count', 'name'], true) ? (string) $_GET['sort'] : 'new',
    ];
    $rows = customers_all($f);
    audit((string) $user['username'], 'customers_export', count($rows) . ' عميل');

    $name = 'badr-customers-' . date('Y-m-d') . '.csv';
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $name . '"');
    header('Cache-Control: no-store');

    $out = fopen('php://output', 'w');
    fwrite($out, "\xEF\xBB\xBF");          // علشان إكسل يقرا العربي صح
    fputcsv($out, ['الاسم', 'الموبايل', 'الموبايل بالكود الدولي', 'الإيميل', 'عدد الطلبات',
                   'إجمالي المشتريات', 'آخر طلب', 'عنده حساب', 'تاريخ التسجيل', 'العنوان', 'لينك المكان']);
    foreach ($rows as $r) {
        fputcsv($out, [
            csv_cell($r['name'] ?? ''),
            csv_cell($r['phone'] ?? ''),
            csv_cell(phone_intl((string) ($r['phone'] ?? ''))),
            csv_cell($r['email'] ?? ''),
            (int) ($r['orders_done'] ?? 0),
            number_format(((int) ($r['spent'] ?? 0)) / 100, 2, '.', ''),
            !empty($r['last_order']) ? date('Y-m-d', (int) $r['last_order']) : '',
            !empty($r['password_hash']) ? 'نعم' : 'لا',
            !empty($r['created_at']) ? date('Y-m-d', (int) $r['created_at']) : '',
            csv_cell($r['address'] ?? ''),
            ($r['lat'] !== null && $r['lng'] !== null) ? map_link((float) $r['lat'], (float) $r['lng']) : '',
        ]);
    }
    fclose($out);
}

/* ================= أكواد الخصم ================= */

/* ---------- الخصومات العامة ---------- */

function admin_sales(): void
{
    $user = require_owner();
    $edit = isset($_GET['edit']) ? one('SELECT * FROM sales WHERE id = ?', [(int) $_GET['edit']]) : null;
    render('admin/sales', [
        'user'  => $user,
        'sales' => all('SELECT * FROM sales ORDER BY active DESC, id DESC'),
        'cats'  => categories(),
        'edit'  => $edit,
        'title' => 'الخصومات',
    ], 'admin/layout');
}

function admin_sale_save(): void
{
    $user    = require_owner();
    $id      = (int) ($_POST['id'] ?? 0);
    $name    = clean_text($_POST['name'] ?? '', 60);
    $percent = (int) ($_POST['percent'] ?? 0);
    $scope   = ($_POST['scope'] ?? 'all') === 'cats' ? 'cats' : 'all';
    $valid   = array_map('intval', array_column(categories(), 'id'));
    $cats    = array_values(array_intersect(array_map('intval', (array) ($_POST['cats'] ?? [])), $valid));
    $branch  = (int) ($_POST['branch'] ?? 0);
    $branchesCsv = isset(branches()[$branch]) ? (string) $branch : '';
    $starts  = trim((string) ($_POST['starts_at'] ?? '')) !== '' ? strtotime((string) $_POST['starts_at'] . ' 00:00:00') : null;
    $ends    = trim((string) ($_POST['ends_at'] ?? '')) !== '' ? strtotime((string) $_POST['ends_at'] . ' 23:59:59') : null;
    $back    = $id > 0 ? r_raw('admin.sales', ['edit' => $id]) : r_raw('admin.sales');

    if ($name === '' || $percent < 1 || $percent > 90) {
        flash('اكتب اسم للخصم ونسبة من ١ لـ ٩٠٪.', 'warn');
        redirect($back);
    }
    if ($scope === 'cats' && $cats === []) {
        flash('اخترت «أقسام معينة» بس ماعلمتش على أي قسم.', 'warn');
        redirect($back);
    }
    if ($starts === false || $ends === false || ($starts !== null && $ends !== null && $ends <= $starts)) {
        flash('راجع التاريخ: النهاية لازم تبقى بعد البداية.', 'warn');
        redirect($back);
    }
    $catsCsv = $scope === 'cats' ? implode(',', $cats) : '';
    if ($id > 0) {
        q('UPDATE sales SET name = ?, percent = ?, scope = ?, categories = ?, branches = ?, starts_at = ?, ends_at = ? WHERE id = ?',
          [$name, $percent, $scope, $catsCsv, $branchesCsv, $starts, $ends, $id]);
        audit((string) $user['username'], 'sale_update', $name . ' ' . $percent . '%');
        flash('اتعدل خصم «' . $name . '».');
    } else {
        q('INSERT INTO sales(name, percent, scope, categories, branches, active, starts_at, ends_at, created_at) VALUES(?,?,?,?,?,1,?,?,?)',
          [$name, $percent, $scope, $catsCsv, $branchesCsv, $starts, $ends, now()]);
        audit((string) $user['username'], 'sale_create', $name . ' ' . $percent . '%');
        flash('الخصم «' . $name . '» اتعمل' . ($starts !== null && $starts > now() ? ' وهيبدأ في ميعاده.' : ' وشغال دلوقتي.'));
    }
    redirect(r_raw('admin.sales'));
}

function admin_sale_flip(): void
{
    $user = require_owner();
    $id   = (int) ($_POST['id'] ?? 0);
    q('UPDATE sales SET active = 1 - active WHERE id = ?', [$id]);
    audit((string) $user['username'], 'sale_flip', (string) $id);
    redirect(r_raw('admin.sales'));
}

function admin_sale_delete(): void
{
    $user = require_owner();
    $id   = (int) ($_POST['id'] ?? 0);
    $name = scalar('SELECT name FROM sales WHERE id = ?', [$id]);
    q('DELETE FROM sales WHERE id = ?', [$id]);
    audit((string) $user['username'], 'sale_delete', (string) $name);
    flash('اتمسح الخصم، والأسعار رجعت زي ما كانت.');
    redirect(r_raw('admin.sales'));
}

function admin_coupons(): void
{
    $user = require_owner();
    render('admin/coupons', [
        'user'    => $user,
        'coupons' => all('SELECT * FROM coupons ORDER BY active DESC, id DESC'),
        'title'   => 'أكواد الخصم',
    ], 'admin/layout');
}

function admin_coupon_save(): void
{
    $user = require_owner();
    $code = mb_strtoupper(preg_replace('/[^A-Za-z0-9\-]/', '', (string) ($_POST['code'] ?? '')) ?? '');
    $kind = ($_POST['kind'] ?? 'percent') === 'fixed' ? 'fixed' : 'percent';
    $value = max(0, (int) ($_POST['value'] ?? 0));
    if ($kind === 'percent') {
        $value = min(90, $value);
    } else {
        $value = money_input($_POST['value'] ?? 0);
    }
    if ($code === '' || $value <= 0) {
        flash('اكتب الكود وقيمة الخصم.', 'warn');
        redirect(r_raw('admin.coupons'));
    }
    if (one('SELECT id FROM coupons WHERE code = ?', [$code]) !== null) {
        flash('الكود ده موجود قبل كده.', 'warn');
        redirect(r_raw('admin.coupons'));
    }
    $starts = trim((string) ($_POST['starts_at'] ?? '')) !== '' ? strtotime((string) $_POST['starts_at']) : null;
    $ends   = trim((string) ($_POST['ends_at'] ?? '')) !== '' ? strtotime((string) $_POST['ends_at'] . ' 23:59:59') : null;
    $branch = admin_branch((int) ($_POST['branch'] ?? 0));

    q(
        'INSERT INTO coupons(code, kind, value, min_order, max_uses, used_count, starts_at, ends_at, branch, active, created_at)
         VALUES(?,?,?,?,?,0,?,?,?,1,?)',
        [
            $code, $kind, $value,
            money_input($_POST['min_order'] ?? 0),
            max(0, (int) ($_POST['max_uses'] ?? 0)),
            $starts !== false ? $starts : null,
            $ends !== false ? $ends : null,
            isset(branches()[$branch]) ? $branch : 0,
            now(),
        ]
    );
    audit((string) $user['username'], 'coupon_create', $code);
    flash('ضفنا الكود ' . $code . '.');
    redirect(r_raw('admin.coupons'));
}

function admin_coupon_toggle(): void
{
    $user = require_owner();
    $id   = (int) ($_POST['id'] ?? 0);
    $row  = one('SELECT code, active FROM coupons WHERE id = ?', [$id]);
    if ($row !== null) {
        q('UPDATE coupons SET active = ? WHERE id = ?', [(int) $row['active'] === 1 ? 0 : 1, $id]);
        audit((string) $user['username'], 'coupon_toggle', (string) $row['code']);
    }
    redirect(r_raw('admin.coupons'));
}

/* ================= تقرير المبيعات ================= */

function admin_report(): void
{
    $user  = require_admin();
    $wanted = (string) ($_GET['range'] ?? 'month');
    $range  = in_array($wanted, ['today', 'week', 'month', 'all'], true) ? $wanted : 'month';
    $since = match ($range) {
        'today' => strtotime('today 00:00'),
        'week'  => strtotime('-7 days'),
        'all'   => 0,
        default => strtotime('first day of this month 00:00'),
    };

    $byBranch = [];
    foreach (branches() as $id => $b) {
        $byBranch[$id] = [
            'name'    => $b['name'],
            'orders'  => (int) scalar("SELECT COUNT(*) FROM orders WHERE branch = ? AND created_at >= ? AND status <> 'cancelled'", [$id, $since]),
            'revenue' => (int) scalar("SELECT COALESCE(SUM(total),0) FROM orders WHERE branch = ? AND created_at >= ? AND status <> 'cancelled'", [$id, $since]),
            'avg'     => 0,
        ];
        if ($byBranch[$id]['orders'] > 0) {
            $byBranch[$id]['avg'] = (int) round($byBranch[$id]['revenue'] / $byBranch[$id]['orders']);
        }
    }

    $top = all(
        "SELECT oi.name, SUM(oi.amount) AS revenue, COUNT(*) AS times, SUM(oi.grams) AS qty
         FROM order_items oi JOIN orders o ON o.id = oi.order_id
         WHERE o.created_at >= ? AND o.status <> 'cancelled'
         GROUP BY oi.name ORDER BY revenue DESC LIMIT 15",
        [$since]
    );

    render('admin/report', [
        'user'      => $user,
        'range'     => $range,
        'since'     => $since,
        'by_branch' => $byBranch,
        'top'       => $top,
        'totals'    => [
            'orders'    => (int) scalar("SELECT COUNT(*) FROM orders WHERE created_at >= ? AND status <> 'cancelled'", [$since]),
            'revenue'   => (int) scalar("SELECT COALESCE(SUM(total),0) FROM orders WHERE created_at >= ? AND status <> 'cancelled'", [$since]),
            'discounts' => (int) scalar("SELECT COALESCE(SUM(discount),0) FROM orders WHERE created_at >= ? AND status <> 'cancelled'", [$since]),
            'delivery'  => (int) scalar("SELECT COALESCE(SUM(delivery),0) FROM orders WHERE created_at >= ? AND status <> 'cancelled'", [$since]),
            'cancelled' => (int) scalar("SELECT COUNT(*) FROM orders WHERE created_at >= ? AND status = 'cancelled'", [$since]),
        ],
        'title' => 'تقرير المبيعات',
    ], 'admin/layout');
}

/** تصدير الطلبات CSV يفتح في إكسل. */
function admin_report_csv(): void
{
    $user  = require_admin();
    $since = (int) ($_GET['since'] ?? 0);
    $rows  = all('SELECT * FROM orders WHERE created_at >= ? ORDER BY id', [$since]);

    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="badr-orders-' . date('Y-m-d') . '.csv"');
    $out = fopen('php://output', 'w');
    fwrite($out, "\xEF\xBB\xBF"); // علشان إكسل يقرا العربي
    fputcsv($out, ['رقم الطلب', 'التاريخ', 'الفرع', 'العميل', 'الموبايل', 'الاستلام', 'المنتجات', 'الخصم', 'التوصيل', 'الإجمالي', 'الحالة']);
    foreach ($rows as $o) {
        fputcsv($out, [
            csv_cell($o['ref']), date('Y-m-d H:i', (int) $o['created_at']), branch_name((int) $o['branch']),
            csv_cell($o['customer']), csv_cell($o['phone']), fulfilment_label((string) $o['fulfilment']),
            number_format((int) $o['subtotal'] / 100, 2, '.', ''),
            number_format((int) $o['discount'] / 100, 2, '.', ''),
            number_format((int) $o['delivery'] / 100, 2, '.', ''),
            number_format((int) $o['total'] / 100, 2, '.', ''),
            status_label((string) $o['status']),
        ]);
    }
    fclose($out);
    audit((string) $user['username'], 'report_export', 'تصدير ' . count($rows) . ' طلب');
    exit;
}

/** عدد الطلبات الجديدة — بتتسأل من صفحة الطلبات كل ٢٠ ثانية. */
function admin_orders_ping(): void
{
    require_admin();
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    $branch = admin_branch((int) ($_GET['branch'] ?? 0));
    $sql    = "SELECT COUNT(*) FROM orders WHERE status = 'new'";
    $args   = [];
    if (isset(branches()[$branch])) {
        $sql .= ' AND branch = ?';
        $args[] = $branch;
    }
    $lastSql = 'SELECT id, ref, customer, total, branch FROM orders WHERE verified = 1';
    if (isset(branches()[$branch])) {
        $lastSql .= ' AND branch = ' . (int) $branch;
    }
    $last = one($lastSql . ' ORDER BY id DESC LIMIT 1');
    echo json_encode([
        'new'        => (int) scalar($sql, $args),
        'last_id'    => (int) ($last['id'] ?? 0),
        'last_ref'   => (string) ($last['ref'] ?? ''),
        'last_name'  => (string) ($last['customer'] ?? ''),
        'last_total' => $last !== null ? money((int) $last['total']) : '',
        'last_branch' => $last !== null ? branch_info((int) $last['branch'])['name'] : '',
        'url'        => url(link_path('admin.orders')),
    ], JSON_UNESCAPED_UNICODE);
}

/** قائمة اللي مستنيين «رجع المتاح». */
function admin_alerts(): void
{
    require_admin();
    $branch = admin_branch((int) ($_GET['branch'] ?? current_branch()));
    if (!isset(branches()[$branch])) {
        $branch = 1;
    }
    render('admin/alerts', [
        'title'  => 'مستنيين المتاح',
        'rows'   => alerts_board($branch),
        'branch' => $branch,
    ], 'admin/layout');
}

/** فتح وقفل صفحة «قربنا نفتح» بضغطة. */
function admin_soon_toggle(): void
{
    $user = require_owner();
    $on   = setting_int('soon', 0) === 1 ? '0' : '1';
    setting_set('soon', $on);
    if ($on === '1') {
        setting_set('soon_from', (string) time());
        if (setting('soon_at', '') === '') {
            setting_set('soon_at', date('Y-m-d\\TH:i', time() + 7 * 86400));
        }
    }
    audit((string) $user['username'], 'soon', $on === '1' ? 'شغل صفحة الافتتاح' : 'فتح الموقع');
    flash($on === '1'
        ? 'شغلنا صفحة «قربنا نفتح». الزوار هيشوفوا العداد، وإنت شايف الموقع عادي.'
        : 'قفلنا صفحة العداد. الموقع ظاهر للكل دلوقتي.');
    redirect(r_raw('admin'));
}

/* ================= مستخدمي الفروع ================= */

function admin_users(): void
{
    $user = require_owner();
    render('admin/users', [
        'user'  => $user,
        'rows'  => all('SELECT id, username, name, role, branch, active, last_login FROM users ORDER BY role DESC, id'),
        'title' => 'المستخدمين',
    ], 'admin/layout');
}

function admin_user_save(): void
{
    $user = require_owner();
    csrf_check();

    $id       = (int) ($_POST['id'] ?? 0);
    $username = strtolower(clean_text($_POST['username'] ?? '', 32));
    $name     = clean_text($_POST['name'] ?? '', 60);
    $branch   = (int) ($_POST['branch'] ?? 0);
    $pass     = (string) ($_POST['password'] ?? '');
    $active   = isset($_POST['active']) ? 1 : 0;

    if (!preg_match('/^[a-z0-9._-]{3,32}$/', $username)) {
        flash('اسم المستخدم لاتيني من 3 لـ32 حرف، من غير مسافات.', 'warn');
        redirect(r_raw('admin.users'));
    }
    if (!isset(branches()[$branch])) {
        $branch = 0;
    }
    if ($name === '') {
        $name = $username;
    }

    if ($id > 0) {
        $row = one('SELECT * FROM users WHERE id = ?', [$id]);
        if ($row === null) {
            abort(404, 'المستخدم مش موجود.');
        }
        // الـOWNER مايتقفلش ومايتنقلش لفرع
        if (($row['role'] ?? '') === 'owner') {
            $branch = 0;
            $active = 1;
        }
        q('UPDATE users SET username = ?, name = ?, branch = ?, active = ? WHERE id = ?',
          [$username, $name, $branch, $active, $id]);
        if ($pass !== '') {
            if (strlen($pass) < 10) {
                flash('كلمة المرور لازم 10 حروف على الأقل.', 'warn');
                redirect(r_raw('admin.users'));
            }
            q('UPDATE users SET password_hash = ? WHERE id = ?', [password_hash($pass, PASSWORD_DEFAULT), $id]);
            admin_keep_forget($id);   // الأجهزة اللي كانت داخلة بالباسورد القديم تطلع
        }
        if ($active === 0) {
            admin_keep_forget($id);
        }
        audit((string) $user['username'], 'user_update', $username);
        flash('حدثنا بيانات ' . $username . '.');
    } else {
        if (scalar('SELECT 1 FROM users WHERE username = ?', [$username])) {
            flash('الاسم ده مستخدم قبل كده.', 'warn');
            redirect(r_raw('admin.users'));
        }
        if (strlen($pass) < 10) {
            flash('كلمة المرور لازم 10 حروف على الأقل.', 'warn');
            redirect(r_raw('admin.users'));
        }
        q('INSERT INTO users(username, name, password_hash, role, branch, active, created_at) VALUES(?,?,?,?,?,?,?)',
          [$username, $name, password_hash($pass, PASSWORD_DEFAULT), 'manager', $branch, $active, now()]);
        audit((string) $user['username'], 'user_create', $username . ' فرع ' . ($branch > 0 ? branch_name($branch) : 'الكل'));
        flash('ضفنا ' . $username . '.');
    }
    redirect(r_raw('admin.users'));
}

function admin_user_flip(): void
{
    $user = require_owner();
    csrf_check();
    $id  = (int) ($_POST['id'] ?? 0);
    $row = one('SELECT * FROM users WHERE id = ?', [$id]);
    if ($row === null || ($row['role'] ?? '') === 'owner') {
        flash('مينفعش تقفل حساب الـOWNER.', 'warn');
        redirect(r_raw('admin.users'));
    }
    $on = (int) $row['active'] === 1 ? 0 : 1;
    q('UPDATE users SET active = ? WHERE id = ?', [$on, $id]);
    if ($on === 0) {
        admin_keep_forget($id);
    }
    audit((string) $user['username'], 'user_flip', $row['username'] . ($on ? ' شغال' : ' مقفول'));
    flash($on ? 'فتحنا الحساب.' : 'قفلنا الحساب.');
    redirect(r_raw('admin.users'));
}

/* ================= إشعارات الموبايل ================= */

function admin_push(): void
{
    $user = require_owner();
    $counts = [];
    foreach (all('SELECT branch, COUNT(*) AS n FROM push_devices GROUP BY branch') as $r) {
        $counts[(int) $r['branch']] = (int) $r['n'];
    }
    render('admin/push', [
        'user'       => $user,
        'title'      => 'إشعارات الموبايل',
        'ready'      => push_ready(),
        'counts'     => $counts,
        'log'        => all('SELECT * FROM push_log ORDER BY id DESC LIMIT 20'),
        'products'   => all('SELECT name, slug FROM products WHERE active = 1 ORDER BY name'),
        'categories' => categories(),
    ], 'admin/layout');
}

function admin_push_send(): void
{
    $user  = require_owner();
    $title = clean_text((string) ($_POST['title'] ?? ''), 60);
    $body  = clean_text((string) ($_POST['body'] ?? ''), 180);
    if ($title === '' || $body === '') {
        flash('اكتب عنوان ونص الإشعار.', 'warn');
        redirect(r_raw('admin.push'));
    }
    if (!push_ready()) {
        flash('مفتاح Firebase مش موجود على السيرفر لسه.', 'warn');
        redirect(r_raw('admin.push'));
    }
    if (!rate_limit('push-send', 10, 3600)) {
        flash('بعت إشعارات كتير في ساعة. استنى شوية علشان العملاء ميتضايقوش.', 'warn');
        redirect(r_raw('admin.push'));
    }
    $branch = (int) ($_POST['branch'] ?? 0);
    $branch = isset(branches()[$branch]) ? $branch : 0;

    // الإشعار يفتح على إيه: الرئيسية، منتج، أو قسم — من القوايم الموجودة بس
    $open = '';
    $to   = (string) ($_POST['open'] ?? '');
    if (str_starts_with($to, 'product:')) {
        $slug = substr($to, 8);
        if (one('SELECT id FROM products WHERE slug = ? AND active = 1', [$slug]) !== null) {
            $open = 'product/' . $slug;
        }
    } elseif (str_starts_with($to, 'cat:')) {
        $slug = substr($to, 4);
        if (one('SELECT id FROM categories WHERE slug = ?', [$slug]) !== null) {
            $open = 'shop?cat=' . $slug;
        }
    }

    [$sent] = push_send([['topic' => push_topic($branch)]], push_message($title, $body, $open, 'offers'));
    $audience = $branch > 0 ? 'فرع ' . branch_name($branch) : 'الكل';
    q(
        'INSERT INTO push_log(title, body, audience, open_to, ok, actor, created_at) VALUES(?,?,?,?,?,?,?)',
        [$title, $body, $audience, $open !== '' ? $open : null, $sent > 0 ? 1 : 0, (string) $user['username'], now()]
    );
    audit((string) $user['username'], 'push_send', $audience . ': ' . $title);
    if ($sent > 0) {
        flash('اتبعت الإشعار لـ' . $audience . '. بيوصل خلال ثواني.');
    } else {
        flash('جوجل مقبلتش الإشعار. اتأكد من مفتاح Firebase وجرب تاني.', 'warn');
    }
    redirect(r_raw('admin.push'));
}

/* ================= اشتراكات البن ================= */

function admin_subs(): void
{
    $user = require_admin();
    $rows = all(
        "SELECT s.*, p.name AS product_name, p.unit AS product_unit, c.name AS customer_name, c.phone AS customer_phone
           FROM subscriptions s
           LEFT JOIN products p ON p.id = s.product_id
           LEFT JOIN customers c ON c.id = s.customer_id
          WHERE s.status <> 'cancelled'
          ORDER BY s.status = 'active' DESC, s.next_at
          LIMIT 500"
    );
    $active = count(array_filter($rows, static fn ($r) => $r['status'] === 'active'));
    render('admin/subs', ['user' => $user, 'title' => 'اشتراكات البن', 'rows' => $rows, 'active' => $active], 'admin/layout');
}
