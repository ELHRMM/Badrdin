<?php
declare(strict_types=1);

/** إنشاء طلب من السلة بعد التحقق من الرقم. */
/** الصنف خلص من الفرع في نفس اللحظة اللي العميل بيأكّد فيها. */
class OutOfStock extends RuntimeException
{
    public function __construct(public readonly string $itemName)
    {
        parent::__construct('out_of_stock');
    }
}

function order_create(array $customer, array $lines, int $branch): array
{
    $subtotal = cart_subtotal($lines);
    $coupon   = $customer['coupon'] ?? null;
    // كود صاحبك: أول طلب بس ومش لصاحب الكود — بنتأكد هنا تاني لحظة التسجيل
    if ($coupon !== null && !empty($coupon['referrer_id']) && !ref_eligible((string) $customer['phone'], (int) $coupon['referrer_id'])) {
        $coupon = null;
    }
    $referrer = $coupon !== null && !empty($coupon['referrer_id']) ? (int) $coupon['referrer_id'] : null;
    $gift     = $customer['gift'] ?? null;
    $wrap     = $gift !== null ? gift_wrap_fee() : 0;
    $discount = $coupon !== null ? coupon_amount($coupon, $subtotal) : 0;
    $lat      = isset($customer['lat']) ? (float) $customer['lat'] : null;
    $lng      = isset($customer['lng']) ? (float) $customer['lng'] : null;
    [$fee, $km] = delivery_fee($branch, $subtotal - $discount, $customer['fulfilment'], $lat, $lng);
    $total    = max(0, $subtotal - $discount) + $fee + $wrap;
    $now      = now();
    $token    = order_token();
    $ref      = order_ref();

    db()->beginTransaction();
    try {
        // حجز الكوبون أول حاجة وبشرط في نفس الجملة: لو خلص نصيبه،
        // الطلب يعدّي من غير خصم بدل ما نفس الكود يتصرف أكتر من مرة
        if ($coupon !== null && (int) ($coupon['id'] ?? 0) > 0) {
            $claimed = q(
                'UPDATE coupons SET used_count = used_count + 1 WHERE id = ? AND (max_uses = 0 OR used_count < max_uses)',
                [(int) $coupon['id']]
            );
            if ($claimed->rowCount() === 0) {
                $coupon   = null;
                $discount = 0;
                [$fee, $km] = delivery_fee($branch, $subtotal, $customer['fulfilment'], $lat, $lng);
                $total = $subtotal + $fee + $wrap;
            }
        }

        q(
            'INSERT INTO orders(ref, token, branch, customer, phone, fulfilment, address, note, subtotal, delivery, discount, coupon, distance_km, total, status, verified, customer_id, lat, lng, created_at, updated_at)
             VALUES(?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)',
            [
                $ref, $token, $branch, $customer['name'], $customer['phone'], $customer['fulfilment'],
                $customer['address'], $customer['note'], $subtotal, $fee, $discount,
                $coupon['code'] ?? null, $km !== null ? (string) $km : null,
                $total, 'new', 1,
                $customer['customer_id'] ?? null,
                $customer['lat'] ?? null, $customer['lng'] ?? null, $now, $now,
            ]
        );
        $orderId = last_id();
        if ($referrer !== null || $gift !== null || !empty($customer['sub_id'])) {
            q(
                'UPDATE orders SET referrer_id = ?, gift = ?, gift_name = ?, gift_phone = ?, gift_message = ?, gift_wrap = ?, sub_id = ? WHERE id = ?',
                [
                    $referrer, $gift !== null ? 1 : 0, $gift['name'] ?? null, $gift['phone'] ?? null,
                    ($gift['message'] ?? '') !== '' ? $gift['message'] : null, $wrap,
                    !empty($customer['sub_id']) ? (int) $customer['sub_id'] : null, $orderId,
                ]
            );
        }

        foreach ($lines as $l) {
            $p = $l['product'];
            q(
                'INSERT INTO order_items(order_id, product_id, name, grams, unit, unit_price, amount, grind) VALUES(?,?,?,?,?,?,?,?)',
                [$orderId, (int) $p['id'], $p['name'], (int) $l['qty'], $p['unit'] ?? 'kg', (int) $p['price'], (int) $l['amount'],
                 !empty($l['grind']) ? grind_label((string) $l['grind']) : null]
            );
            // خصم المتاح في الفرع — بشرط إن الكمية موجودة فعلاً في نفس الجملة،
            // عشان طلبين في نفس اللحظة مايبيعوش أكتر من اللي في الفرع
            $taken = q(
                'UPDATE stock SET grams = grams - ? WHERE product_id = ? AND branch = ? AND grams >= ?',
                [(int) $l['qty'], (int) $p['id'], $branch, (int) $l['qty']]
            );
            if ($taken->rowCount() === 0) {
                throw new OutOfStock((string) $p['name']);
            }
        }

        q('INSERT INTO order_events(order_id, status, note, created_at) VALUES(?,?,?,?)', [$orderId, 'new', 'تم استلام الطلب', $now]);
        db()->commit();
    } catch (Throwable $e) {
        db()->rollBack();
        throw $e;
    }

    audit('customer', 'order_create', "طلب $ref بقيمة " . money($total));
    $created = order_by_token($token) ?? [];
    if ($created !== []) {
        customer_remember($created);
        // الختم مابيتحطش هنا — بيتحط لما الطلب يتسلّم فعلاً (شوف order_set_status)
    }
    return $created;
}

function order_ref(): string
{
    // مرجع قصير للعميل: BD- + تاريخ + حروف عشوائية
    $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
    $suffix   = '';
    for ($i = 0; $i < 4; $i++) {
        $suffix .= $alphabet[random_int(0, strlen($alphabet) - 1)];
    }
    return 'BD' . date('ymd') . '-' . $suffix;
}

function order_by_token(string $token): ?array
{
    $token = trim($token);
    // الأكواد الجديدة ٨ حروف كبيرة وأرقام، والقديمة ٣٢ hex — الاتنين شغّالين
    $short = preg_match('/^[A-Z0-9]{6,12}$/', mb_strtoupper($token)) === 1;
    $long  = preg_match('/^[a-f0-9]{32}$/', $token) === 1;
    if (!$short && !$long) {
        return null;
    }
    if ($short) {
        $token = mb_strtoupper($token);     // العميل ممكن يكتبه صغير
    }
    return one('SELECT * FROM orders WHERE token = ?', [$token]);
}

function order_by_id(int $id): ?array
{
    return one('SELECT * FROM orders WHERE id = ?', [$id]);
}

function order_items(int $orderId): array
{
    return all('SELECT * FROM order_items WHERE order_id = ? ORDER BY id', [$orderId]);
}

function order_events(int $orderId): array
{
    return all('SELECT * FROM order_events WHERE order_id = ? ORDER BY id', [$orderId]);
}

function order_set_status(int $orderId, string $status, string $actor, string $note = ''): bool
{
    if (!array_key_exists($status, order_statuses())) {
        return false;
    }
    $order = order_by_id($orderId);
    if ($order === null) {
        return false;
    }
    q('UPDATE orders SET status = ?, updated_at = ? WHERE id = ?', [$status, now(), $orderId]);

    // أول ما يخرج للتوصيل بنحسب الوقت المتوقع ونبدأ العد
    if ($status === 'shipping') {
        [$minutes, $source] = delivery_eta(
            (int) $order['branch'],
            $order['lat'] !== null ? (float) $order['lat'] : null,
            $order['lng'] !== null ? (float) $order['lng'] : null
        );
        q('UPDATE orders SET eta_minutes = ?, shipped_at = ? WHERE id = ?', [$minutes, now(), $orderId]);
        $order['eta_minutes'] = $minutes;
        $order['shipped_at']  = now();
        audit($actor, 'order_eta', $order['ref'] . ' ← ' . $minutes . ' دقيقة (' . $source . ')');
    }
    q('INSERT INTO order_events(order_id, status, note, created_at) VALUES(?,?,?,?)', [$orderId, $status, $note !== '' ? $note : null, now()]);

    // ختم الولاء بيتحط لما الطلب يتسلّم فعلاً، ومرة واحدة بس مهما اتغيّرت الحالة بعد كده
    if ($status === 'done' && (int) ($order['stamped'] ?? 0) === 0) {
        $me = customer_by_phone((string) $order['phone']);
        if ($me !== null) {
            // بنحجز الختم بخطوة واحدة: لو اتنين دوسوا «اتسلّم» في نفس اللحظة،
            // واحد بس هو اللي هياخد الحجز والتاني ميعملش حاجة
            $claim = q('UPDATE orders SET stamped = 1 WHERE id = ? AND stamped = 0', [$orderId]);
            if ($claim->rowCount() === 1) {
                loyalty_add_stamp((int) $me['id']);
                audit($actor, 'loyalty_stamp', $order['ref'] . ' ← ختم للعميل');
            }
        }
    }

    if ($status === 'done') {
        ref_reward_on_done($order, $actor);
    }

    // إرجاع الكميات عند الإلغاء
    if ($status === 'cancelled' && $order['status'] !== 'cancelled') {
        foreach (order_items($orderId) as $item) {
            if ($item['product_id'] !== null) {
                q('UPDATE stock SET grams = grams + ? WHERE product_id = ? AND branch = ?', [(int) $item['grams'], (int) $item['product_id'], (int) $order['branch']]);
            }
        }
    }

    audit($actor, 'order_status', $order['ref'] . ' ← ' . status_label($status));
    notify_customer_status($order, $status);
    if ($order['status'] !== $status) {
        push_order_status($order, $status);
    }
    return true;
}

/** رسالة تحديث الحالة للعميل عبر القناة المفعّلة. */
function notify_customer_status(array $order, string $status): void
{
    $extra = '';
    if ($status === 'shipping' && (int) ($order['eta_minutes'] ?? 0) > 0) {
        $extra = "\nالمندوب في السكة، يوصلك خلال " . (int) $order['eta_minutes'] . " دقيقة تقريبًا.";
    }
    $text = sprintf(
        "محمصة بدر الدين\nطلبك %s: %s%s\nتابع الطلب: %s",
        $order['ref'],
        status_label($status),
        $extra,
        url('index.php?r=track&t=' . $order['token'])
    );
    try {
        send_message((string) $order['phone'], $text, 'order');
    } catch (Throwable $e) {
        error_log('[badr-notify] ' . $e->getMessage());
    }
}

/** قائمة الطلبات للوحة الإدارة. */
function orders_list(array $filters = [], int $limit = 50, int $offset = 0): array
{
    $sql  = 'SELECT * FROM orders WHERE 1 = 1';
    $args = [];
    if (!empty($filters['status'])) {
        $sql .= ' AND status = ?';
        $args[] = (string) $filters['status'];
    }
    if (!empty($filters['branch'])) {
        $sql .= ' AND branch = ?';
        $args[] = (int) $filters['branch'];
    }
    if (!empty($filters['q'])) {
        $sql .= ' AND (ref LIKE ? OR phone LIKE ? OR customer LIKE ?)';
        $like = '%' . str_replace(['%', '_'], ' ', (string) $filters['q']) . '%';
        $args[] = $like;
        $args[] = $like;
        $args[] = $like;
    }
    $sql .= ' ORDER BY id DESC LIMIT ' . (int) $limit . ' OFFSET ' . (int) $offset;
    return all($sql, $args);
}

function orders_count(array $filters = []): int
{
    $sql  = 'SELECT COUNT(*) FROM orders WHERE 1 = 1';
    $args = [];
    if (!empty($filters['status'])) {
        $sql .= ' AND status = ?';
        $args[] = (string) $filters['status'];
    }
    if (!empty($filters['branch'])) {
        $sql .= ' AND branch = ?';
        $args[] = (int) $filters['branch'];
    }
    return (int) scalar($sql, $args);
}

/** أرقام لوحة اليوم. */
function dashboard_stats(int $branch = 0): array
{
    $dayStart = strtotime('today 00:00');
    // فرع واحد لما يكون المستخدم بتاع فرع، وكل الفروع للـOWNER
    $w    = $branch > 0 ? ' AND branch = ?' : '';
    $b    = $branch > 0 ? [$branch] : [];
    return [
        'today_orders'  => (int) scalar('SELECT COUNT(*) FROM orders WHERE created_at >= ?' . $w, array_merge([$dayStart], $b)),
        'today_revenue' => (int) scalar("SELECT COALESCE(SUM(total),0) FROM orders WHERE created_at >= ? AND status <> 'cancelled'" . $w, array_merge([$dayStart], $b)),
        'open_orders'   => (int) scalar("SELECT COUNT(*) FROM orders WHERE status IN ('new','preparing','ready','shipping')" . $w, $b),
        'month_revenue' => (int) scalar("SELECT COALESCE(SUM(total),0) FROM orders WHERE created_at >= ? AND status <> 'cancelled'" . $w, array_merge([strtotime('first day of this month 00:00')], $b)),
        'by_branch'     => branch_today($branch),
    ];
}

/** وصف الكمية في صنف داخل طلب محفوظ. */
function order_item_label(array $item): string
{
    $qty = (int) $item['grams'];
    if (($item['unit'] ?? 'kg') === 'piece') {
        return $qty . ' علبة';
    }
    return $qty >= 1000
        ? rtrim(rtrim(number_format($qty / 1000, 2), '0'), '.') . ' كيلو'
        : $qty . ' جم';
}

/** طلبات ومبيعات النهاردة لكل فرع. */
function branch_today(int $only = 0): array
{
    $dayStart = strtotime('today 00:00');
    $out = [];
    foreach (branches() as $id => $b) {
        if ($only > 0 && (int) $id !== $only) {
            continue;
        }
        $out[$id] = [
            'name'    => $b['name'],
            'orders'  => (int) scalar('SELECT COUNT(*) FROM orders WHERE branch = ? AND created_at >= ?', [$id, $dayStart]),
            'open'    => (int) scalar("SELECT COUNT(*) FROM orders WHERE branch = ? AND status IN ('new','preparing','ready','shipping')", [$id]),
            'revenue' => (int) scalar("SELECT COALESCE(SUM(total),0) FROM orders WHERE branch = ? AND created_at >= ? AND status <> 'cancelled'", [$id, $dayStart]),
        ];
    }
    return $out;
}

/** الأكثر طلبًا فعليًا خلال آخر شهرين، ولو مفيش بيانات بيرجع المميّز. */
/**
 * أكتر منتجات بتتطلب جوه قسم معيّن — آخر ٦٠ يوم.
 * لو القسم لسه مفيهوش طلبات كفاية، بنكمّل بالمميّز وبترتيب القسم.
 */
function top_in_category(int $branch, string $slug, int $limit = 3): array
{
    $since = now() - 60 * 86400;
    $rows  = all(
        "SELECT p.*, c.name AS category_name, c.name_en AS category_name_en, c.slug AS category_slug, s.price, s.grams,
                SUM(oi.amount) AS sold
         FROM order_items oi
         JOIN orders o ON o.id = oi.order_id AND o.created_at >= ? AND o.status <> 'cancelled' AND o.branch = ?
         JOIN products p ON p.id = oi.product_id AND p.active = 1
         JOIN categories c ON c.id = p.category_id AND c.slug = ?
         JOIN stock s ON s.product_id = p.id AND s.branch = ?
         GROUP BY p.id
         ORDER BY sold DESC
         LIMIT " . (int) $limit,
        [$since, $branch, $slug, $branch]
    );
        $rows = sale_rows($rows, $branch);

    if (count($rows) >= $limit) {
        return $rows;
    }

    $seen = [];
    $out  = [];
    foreach ($rows as $row) {
        $seen[$row['id']] = true;
        $out[] = $row;
    }
    foreach (products($branch, ['category' => $slug]) as $row) {
        if (count($out) >= $limit) {
            break;
        }
        if (isset($seen[$row['id']])) {
            continue;
        }
        $seen[$row['id']] = true;
        $out[] = $row;
    }
    return $out;
}

function best_sellers(int $branch, int $limit = 8): array
{
    $since = now() - 60 * 86400;
    $rows = all(
        "SELECT p.*, c.name AS category_name, c.name_en AS category_name_en, c.slug AS category_slug, s.price, s.grams,
                SUM(oi.amount) AS sold
         FROM order_items oi
         JOIN orders o ON o.id = oi.order_id AND o.created_at >= ? AND o.status <> 'cancelled' AND o.branch = ?
         JOIN products p ON p.id = oi.product_id AND p.active = 1
         JOIN categories c ON c.id = p.category_id
         JOIN stock s ON s.product_id = p.id AND s.branch = ?
         GROUP BY p.id
         ORDER BY sold DESC
         LIMIT " . (int) $limit,
        [$since, $branch, $branch]
    );
        $rows = sale_rows($rows, $branch);
    if (count($rows) >= 4) {
        return $rows;
    }
    $featured = products($branch, ['featured' => true, 'limit' => $limit]);
    $seen = [];
    $out  = [];
    foreach (array_merge($rows, $featured) as $row) {
        if (isset($seen[$row['id']])) {
            continue;
        }
        $seen[$row['id']] = true;
        $out[] = $row;
    }
    return array_slice($out, 0, $limit);
}

/** بيانات قسم «الأكثر طلبًا» الافتراضي. */
function best_category(): array
{
    return ['id' => 0, 'slug' => 'best', 'name' => 'الأكثر طلبًا', 'name_en' => 'Best sellers'];
}

/** صفحة «الأكثر طلبًا»: اللي اتباع فعلاً الأول، ولو قليلين نكمّل بالمميّز. */
function best_page(int $branch, int $limit = 24): array
{
    $out = [];
    foreach ([best_sellers($branch, $limit), products($branch, ['featured' => true, 'limit' => $limit])] as $list) {
        foreach ($list as $row) {
            $out[(int) $row['id']] ??= $row;
        }
        if (count($out) >= 12) {
            break;
        }
    }
    return array_slice(array_values($out), 0, $limit);
}

/**
 * تحويل طلب من فرع للتاني: بنرجّع الكميات للفرع القديم ونخصمها من الجديد،
 * والأسعار المتفق عليها مع العميل بتفضل زي ما هي.
 */
function order_move_branch(int $orderId, int $branch, string $actor, string $note = ''): array
{
    $order = order_by_id($orderId);
    if ($order === null) {
        return [false, 'الطلب مش موجود.'];
    }
    if (!isset(branches()[$branch])) {
        return [false, 'الفرع ده مش موجود.'];
    }
    $from = (int) $order['branch'];
    if ($from === $branch) {
        return [false, 'الطلب أصلاً على الفرع ده.'];
    }
    if (in_array($order['status'], ['done', 'cancelled'], true)) {
        return [false, 'مينفعش تحوّل طلب خلص أو اتلغى.'];
    }

    $items = order_items($orderId);
    $short = [];

    db()->beginTransaction();
    try {
        foreach ($items as $item) {
            $pid = $item['product_id'] !== null ? (int) $item['product_id'] : 0;
            if ($pid === 0) {
                continue;
            }
            $qty = (int) $item['grams'];
            // رجّع للفرع القديم
            q('UPDATE stock SET grams = grams + ? WHERE product_id = ? AND branch = ?', [$qty, $pid, $from]);
            // اخصم من الجديد
            $available = (int) (scalar('SELECT grams FROM stock WHERE product_id = ? AND branch = ?', [$pid, $branch]) ?? 0);
            if ($available < $qty) {
                $short[] = (string) $item['name'];
            }
            q(
                'UPDATE stock SET grams = CASE WHEN grams >= ? THEN grams - ? ELSE 0 END WHERE product_id = ? AND branch = ?',
                [$qty, $qty, $pid, $branch]
            );
        }

        [$fee, $km] = delivery_fee(
            $branch,
            (int) $order['subtotal'] - (int) $order['discount'],
            (string) $order['fulfilment'],
            $order['lat'] !== null ? (float) $order['lat'] : null,
            $order['lng'] !== null ? (float) $order['lng'] : null
        );
        $total = max(0, (int) $order['subtotal'] - (int) $order['discount']) + $fee;
        q(
            'UPDATE orders SET branch = ?, delivery = ?, distance_km = ?, total = ?, eta_minutes = NULL, shipped_at = NULL, updated_at = ? WHERE id = ?',
            [$branch, $fee, $km !== null ? (string) $km : null, $total, now(), $orderId]
        );

        $line = 'اتحوّل من فرع ' . branch_name($from) . ' لفرع ' . branch_name($branch);
        if ($note !== '') {
            $line .= ' — ' . $note;
        }
        q('INSERT INTO order_events(order_id, status, note, created_at) VALUES(?,?,?,?)', [$orderId, (string) $order['status'], $line, now()]);
        db()->commit();
    } catch (Throwable $e) {
        db()->rollBack();
        throw $e;
    }

    audit($actor, 'order_branch', $order['ref'] . ': ' . branch_name($from) . ' ← ' . branch_name($branch));

    $text = sprintf(
        "محمصة بدر الدين\nطلبك %s هيتجهّز من فرع %s بدل %s.\nتابع الطلب: %s",
        $order['ref'],
        branch_name($branch),
        branch_name($from),
        url('index.php?r=track&t=' . $order['token'])
    );
    try {
        send_message((string) $order['phone'], $text, 'order');
    } catch (Throwable $e) {
        error_log('[badr-notify] ' . $e->getMessage());
    }

    $message = 'حوّلنا الطلب لفرع ' . branch_name($branch) . ' وبعتنا رسالة للعميل.';
    if ($short !== []) {
        $message .= ' خد بالك: ' . implode('، ', $short) . ' مش متوفر بالكمية دي في الفرع الجديد.';
    }
    return [true, $message];
}

/**
 * «دايمًا بيتطلب مع» — منتجات اتطلبت فعليًا مع اللي في السلة.
 * بنحسبها من الطلبات القديمة في نفس الفرع، ولو لسه مفيش بيانات
 * بنرجّع الأكثر مبيعًا بدالها.
 */
function bought_with(array $productIds, int $branch, int $limit = 6): array
{
    $ids = array_values(array_unique(array_filter(array_map('intval', $productIds))));
    $rows = [];

    if ($ids !== []) {
        $in = implode(',', array_fill(0, count($ids), '?'));
        $rows = all(
            "SELECT p.*, c.name AS category_name, c.name_en AS category_name_en, c.slug AS category_slug,
                    s.price, s.grams, COUNT(DISTINCT a.order_id) AS together
               FROM order_items a
               JOIN order_items b ON b.order_id = a.order_id AND b.product_id <> a.product_id
               JOIN orders o ON o.id = a.order_id AND o.status <> 'cancelled' AND o.branch = ?
               JOIN products p ON p.id = b.product_id AND p.active = 1
               JOIN categories c ON c.id = p.category_id
               JOIN stock s ON s.product_id = p.id AND s.branch = ? AND s.grams > 0
              WHERE a.product_id IN ($in) AND b.product_id NOT IN ($in)
              GROUP BY p.id
              ORDER BY together DESC, s.grams DESC
              LIMIT " . (int) $limit,
            array_merge([$branch, $branch], $ids, $ids)
        );
            $rows = sale_rows($rows, $branch);
    }

    if (count($rows) >= $limit) {
        return $rows;
    }

    // مكمّل من الأكثر مبيعًا، من غير اللي في السلة أصلاً
    $have = array_map(static fn($r) => (int) $r['id'], $rows);
    foreach (best_sellers($branch, $limit + count($ids) + 4) as $row) {
        if (count($rows) >= $limit) {
            break;
        }
        $pid = (int) $row['id'];
        if (in_array($pid, $ids, true) || in_array($pid, $have, true) || (int) ($row['grams'] ?? 0) <= 0) {
            continue;
        }
        $rows[] = $row;
        $have[] = $pid;
    }

    return $rows;
}

/**
 * مسح طلب نهائيًا (المالك بس). بيرجّع الكميات للمخزن لو الطلب لسه مش ملغي،
 * وبيشيل كل حاجة مرتبطة بيه.
 */
/**
 * كود متابعة قصير: ٨ حروف وأرقام من غير الحروف اللي بتتلخبط (I, L, O, 0, 1)
 * علشان الرابط يبقى قصير ويتقال في التليفون من غير غلط.
 */
function order_token(): string
{
    $abc = 'ABCDEFGHJKMNPQRSTUVWXYZ23456789';
    $max = strlen($abc) - 1;
    for ($try = 0; $try < 12; $try++) {
        $token = '';
        for ($i = 0; $i < 8; $i++) {
            $token .= $abc[random_int(0, $max)];
        }
        if ((int) (scalar('SELECT COUNT(*) FROM orders WHERE token = ?', [$token]) ?? 0) === 0) {
            return $token;
        }
    }
    return bin2hex(random_bytes(16));   // مستحيل عمليًا، بس احتياطي
}

function order_delete(int $orderId, string $actor): bool
{
    $order = order_by_id($orderId);
    if ($order === null) {
        return false;
    }
    if ($order['status'] !== 'cancelled') {
        foreach (order_items($orderId) as $item) {
            if ($item['product_id'] !== null) {
                q('UPDATE stock SET grams = grams + ? WHERE product_id = ? AND branch = ?',
                  [(int) $item['grams'], (int) $item['product_id'], (int) $order['branch']]);
            }
        }
    }
    q('DELETE FROM order_events WHERE order_id = ?', [$orderId]);
    q('DELETE FROM order_items WHERE order_id = ?',  [$orderId]);
    q('DELETE FROM orders WHERE id = ?',             [$orderId]);
    audit($actor, 'order_delete', (string) $order['ref']);
    return true;
}
