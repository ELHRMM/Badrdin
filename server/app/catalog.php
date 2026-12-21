<?php
declare(strict_types=1);

/** كل الأقسام بالترتيب. */
function categories(): array
{
    static $rows = null;
    if ($rows === null) {
        $rows = all('SELECT * FROM categories ORDER BY sort, id');
    }
    return $rows;
}

/** الأقسام اللي فيها منتج معروض واحد على الأقل — ده اللي العميل بيشوفه (القسم الفاضي مابيظهرش). */
function categories_live(): array
{
    static $rows = null;
    if ($rows === null) {
        $ids  = array_map('intval', array_column(all('SELECT DISTINCT category_id FROM products WHERE active = 1'), 'category_id'));
        $rows = array_values(array_filter(categories(), static fn ($c) => in_array((int) $c['id'], $ids, true)));
    }
    return $rows;
}

function category_by_slug(string $slug): ?array
{
    foreach (categories() as $c) {
        if ($c['slug'] === $slug) {
            return $c;
        }
    }
    return null;
}

/**
 * منتجات الفرع مع السعر والمتاح.
 * $filters: category (slug), q (بحث), featured (bool), limit
 */
function products(int $branch, array $filters = []): array
{
    $sql = 'SELECT p.*, c.name AS category_name, c.name_en AS category_name_en, c.slug AS category_slug, s.price, s.grams
            FROM products p
            JOIN categories c ON c.id = p.category_id
            JOIN stock s ON s.product_id = p.id AND s.branch = ?
            WHERE p.active = 1';
    $args = [$branch];

    if (!empty($filters['category'])) {
        $sql .= ' AND c.slug = ?';
        $args[] = (string) $filters['category'];
    }
    if (!empty($filters['q'])) {
        $sql .= ' AND p.name LIKE ?';
        $args[] = '%' . str_replace(['%', '_'], ' ', (string) $filters['q']) . '%';
    }
    if (!empty($filters['featured'])) {
        $sql .= ' AND p.featured = 1';
    }
    if (!empty($filters['in_stock'])) {
        $sql .= ' AND s.grams > 0';
    }
    $sql .= ' ORDER BY c.sort, p.sort, p.id';
    if (!empty($filters['limit'])) {
        $sql .= ' LIMIT ' . (int) $filters['limit'];
    }
    return sale_rows(all($sql, $args), $branch);
}

function product_by_slug(string $slug, int $branch): ?array
{
    return sale_row(one(
        'SELECT p.*, c.name AS category_name, c.name_en AS category_name_en, c.slug AS category_slug, s.price, s.grams
         FROM products p
         JOIN categories c ON c.id = p.category_id
         JOIN stock s ON s.product_id = p.id AND s.branch = ?
         WHERE p.slug = ? AND p.active = 1',
        [$branch, $slug]
    ), $branch);
}

function product_by_id(int $id, int $branch): ?array
{
    return sale_row(one(
        'SELECT p.*, c.name AS category_name, c.name_en AS category_name_en, c.slug AS category_slug, s.price, s.grams
         FROM products p
         JOIN categories c ON c.id = p.category_id
         JOIN stock s ON s.product_id = p.id AND s.branch = ?
         WHERE p.id = ? AND p.active = 1',
        [$branch, $id]
    ), $branch);
}

/** منتجات اللب المميزة لواجهة الصفحة الرئيسية. */
function showcase_products(int $branch): array
{
    $slugs = ['lub-soury', 'lub-super', 'lub-khashab', 'lub-abyad'];
    $in    = implode(',', array_fill(0, count($slugs), '?'));
    $rows  = all(
        "SELECT p.*, s.price, s.grams FROM products p
         JOIN stock s ON s.product_id = p.id AND s.branch = ?
         WHERE p.slug IN ($in) AND p.active = 1",
        array_merge([$branch], $slugs)
    );
    $rows   = sale_rows($rows, $branch);
    $byslug = [];
    foreach ($rows as $r) {
        $byslug[$r['slug']] = $r;
    }
    $out = [];
    foreach ($slugs as $slug) {
        if (isset($byslug[$slug])) {
            $out[] = $byslug[$slug];
        }
    }
    return $out;
}

/** أوزان البيع المتاحة لمنتج. */
function weight_options(array $product): array
{
    if (($product['unit'] ?? 'kg') === 'piece') {
        return [1 => 'علبة واحدة', 2 => 'علبتين', 3 => '٣ علب', 5 => '٥ علب'];
    }
    return [125 => '125 جم', 250 => '250 جم', 500 => '500 جم', 1000 => 'كيلو', 2000 => '٢ كيلو'];
}

/**
 * حساب سعر كمية. السعر مخزّن لكل كيلو (أو لكل علبة).
 * التقريب لأقرب قرش بنفس طريقة النظام القديم.
 */
function price_for(array $product, int $qty): int
{
    $price = max(0, (int) $product['price']);
    $qty   = max(0, min($qty, 10000000));
    if (($product['unit'] ?? 'kg') === 'piece') {
        return $price * max(1, $qty);
    }
    return intdiv($price * $qty + 500, 1000);
}

function unit_suffix(array $product): string
{
    return ($product['unit'] ?? 'kg') === 'piece' ? 'للعلبة' : 'للكيلو';
}

function qty_label(array $product, int $qty): string
{
    if (($product['unit'] ?? 'kg') === 'piece') {
        return $qty . ' علبة';
    }
    return $qty >= 1000 ? rtrim(rtrim(number_format($qty / 1000, 2), '0'), '.') . ' كيلو' : $qty . ' جم';
}

/** الوزن المختار افتراضيًا: ٢٥٠ جم للي بالوزن، وأول خيار متاح لغيره. */
function default_qty(array $product): int
{
    $options = array_keys(weight_options($product));
    $stock   = (int) ($product['grams'] ?? 0);
    $usable  = array_values(array_filter($options, static fn($q) => $stock <= 0 || $q <= $stock));
    if ($usable === []) {
        return (int) ($options[0] ?? 1);
    }
    if (in_array(250, $usable, true)) {
        return 250;
    }
    return (int) $usable[0];
}

/** بانرات العروض المعروضة. */
function active_banners(): array
{
    return all('SELECT * FROM banners WHERE active = 1 ORDER BY sort, id');
}

/** رابط البانر حسب نوعه. */
function banner_link(array $banner): string
{
    $slug = (string) ($banner['target_slug'] ?? '');
    if ($slug === '') {
        return r('shop');
    }
    return ($banner['target_type'] ?? 'product') === 'category'
        ? r('shop', ['c' => $slug])
        : r('product', ['slug' => $slug]);
}
