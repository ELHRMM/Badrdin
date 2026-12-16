<?php
declare(strict_types=1);

/* ===========================================================
   تنبيه «رجع المتاح»: العميل بيسيب رقمه على منتج خلص،
   وأول ما الأدمن يزوّد الكمية في نفس الفرع بنبعتله رسالة.
   =========================================================== */

/** تسجيل طلب تنبيه. بيرجع رسالة للعميل. */
function alert_add(int $productId, int $branch, string $phone): array
{
    $phone = normalize_phone($phone);
    if ($phone === null || $phone === '') {
        return [false, t('اكتب رقم موبايل صح.')];
    }
    if (!isset(branches()[$branch])) {
        return [false, t('الفرع غلط.')];
    }
    $product = one('SELECT id FROM products WHERE id = ? AND active = 1', [$productId]);
    if ($product === null) {
        return [false, t('المنتج ده مش موجود.')];
    }
    if (!rate_limit('alert:' . $phone, 5, 3600)) {
        return [false, t('سجّلنالك كتير على طول. استنى شوية.')];
    }
    $already = one(
        'SELECT id FROM stock_alerts WHERE product_id = ? AND branch = ? AND phone = ? AND notified_at IS NULL',
        [$productId, $branch, $phone]
    );
    if ($already !== null) {
        return [true, t('رقمك مسجّل عندنا بالفعل، وأول ما يرجع هنبعتلك.')];
    }
    q(
        'INSERT INTO stock_alerts(product_id, branch, phone, created_at) VALUES(?,?,?,?)',
        [$productId, $branch, $phone, time()]
    );
    return [true, t('تمام، أول ما يرجع هنبعتلك رسالة على طول.')];
}

/** عدد اللي مستنيين تنبيه على منتج في فرع. */
function alerts_pending(int $productId, int $branch): int
{
    return (int) scalar(
        'SELECT COUNT(*) FROM stock_alerts WHERE product_id = ? AND branch = ? AND notified_at IS NULL',
        [$productId, $branch]
    );
}

/** كل اللي مستنيين في فرع، مجمّعين على المنتج. */
function alerts_board(int $branch): array
{
    return all(
        'SELECT a.product_id, p.name, COUNT(*) AS waiting, MAX(a.created_at) AS last_at,
                COALESCE(s.grams, 0) AS grams
           FROM stock_alerts a
           JOIN products p ON p.id = a.product_id
           LEFT JOIN stock s ON s.product_id = a.product_id AND s.branch = a.branch
          WHERE a.branch = ? AND a.notified_at IS NULL
          GROUP BY a.product_id, p.name, s.grams
          ORDER BY waiting DESC, last_at DESC',
        [$branch]
    );
}

function alerts_total(int $branch): int
{
    return (int) scalar('SELECT COUNT(*) FROM stock_alerts WHERE branch = ? AND notified_at IS NULL', [$branch]);
}

/**
 * بنتنادى بعد أي تعديل على المتاح. لو الكمية بقت أكبر من صفر
 * وفيه ناس مستنية، بنبعتلهم ونعلّم إننا بعتنا.
 */
function alerts_flush(int $productId, int $branch, int $grams): int
{
    if ($grams <= 0) {
        return 0;
    }
    $pushed = push_stock_flush($productId, $branch);
    $rows = all(
        'SELECT id, phone FROM stock_alerts WHERE product_id = ? AND branch = ? AND notified_at IS NULL',
        [$productId, $branch]
    );
    if ($rows === []) {
        return $pushed;
    }
    $name = (string) scalar('SELECT name FROM products WHERE id = ?', [$productId]);
    $slug = (string) scalar('SELECT slug FROM products WHERE id = ?', [$productId]);
    $link = site_url(r_raw('product', ['slug' => $slug]));
    $text = sprintf(
        "محمصة بدر الدين 🌰\n%s رجع تاني في فرع %s!\nاطلبه من هنا: %s",
        $name,
        branch_name($branch),
        $link
    );
    $sent = 0;
    foreach ($rows as $row) {
        send_message((string) $row['phone'], $text);
        q('UPDATE stock_alerts SET notified_at = ? WHERE id = ?', [time(), (int) $row['id']]);
        $sent++;
    }
    return $sent + $pushed;
}
