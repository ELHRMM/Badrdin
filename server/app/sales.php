<?php
declare(strict_types=1);

/* ===========================================================
   الخصومات العامة: نسبة على الموقع كله أو أقسام معيّنة،
   في فرع واحد أو الفرعين، ولمدة محددة لو عايز.
   السعر بيتخصم من مكان واحد (لحظة قراية المنتج من الداتابيز)،
   فالموقع والتطبيق والسلة والطلب كلهم بيشوفوا نفس السعر.
   =========================================================== */

function db_sales_table(): void
{
    $mysql = db_driver() === 'mysql';
    $pk    = $mysql ? 'INT AUTO_INCREMENT PRIMARY KEY' : 'INTEGER PRIMARY KEY AUTOINCREMENT';
    $txt   = $mysql ? 'VARCHAR(191)' : 'TEXT';
    q("CREATE TABLE IF NOT EXISTS sales (
        id $pk,
        name $txt NOT NULL,
        percent INT NOT NULL,
        scope $txt NOT NULL DEFAULT 'all',
        categories $txt NOT NULL DEFAULT '',
        branches $txt NOT NULL DEFAULT '',
        active INT NOT NULL DEFAULT 1,
        starts_at INT NULL,
        ends_at INT NULL,
        created_at INT NOT NULL
    )");
}

/** الخصومات الشغالة دلوقتي (مرة واحدة لكل طلب صفحة). */
function sales_live(): array
{
    static $rows = null;
    if ($rows !== null) {
        return $rows;
    }
    try {
        $t    = now();
        $rows = all(
            'SELECT * FROM sales WHERE active = 1 AND percent > 0
               AND (starts_at IS NULL OR starts_at <= ?) AND (ends_at IS NULL OR ends_at > ?)',
            [$t, $t]
        );
    } catch (PDOException $e) {
        $rows = []; // الجدول لسه ماتعملش
    }
    return $rows;
}

function sale_ids(string $csv): array
{
    return array_values(array_filter(array_map('intval', explode(',', $csv)), static fn ($v) => $v > 0));
}

/** أعلى نسبة خصم تنطبق على منتج في فرع (الخصومات مابتتجمعش على بعض). */
function sale_percent(int $categoryId, int $branch): int
{
    $best = 0;
    foreach (sales_live() as $s) {
        $br = sale_ids((string) $s['branches']);
        if ($br !== [] && !in_array($branch, $br, true)) {
            continue;
        }
        if ($s['scope'] === 'cats' && !in_array($categoryId, sale_ids((string) $s['categories']), true)) {
            continue;
        }
        $best = max($best, min(90, max(0, (int) $s['percent'])));
    }
    return $best;
}

/** السعر بعد الخصم — لأقرب نص جنيه. */
function sale_price(int $price, int $percent): int
{
    if ($percent <= 0 || $price <= 0) {
        return $price;
    }
    return (int) (round($price * (100 - $percent) / 100 / 50) * 50);
}

/** بيطبّق الخصم على صف منتج (فيه price و category_id). آمن لو اتنادى مرتين. */
function sale_row(?array $row, int $branch): ?array
{
    if ($row === null || isset($row['price_before']) || !isset($row['price'], $row['category_id'])) {
        return $row;
    }
    $pct = sale_percent((int) $row['category_id'], $branch);
    if ($pct > 0) {
        $row['price_before'] = (int) $row['price'];
        $row['price']        = sale_price((int) $row['price'], $pct);
        $row['sale_percent'] = $pct;
    }
    return $row;
}

function sale_rows(array $rows, int $branch): array
{
    if (sales_live() === []) {
        return $rows;
    }
    return array_map(static fn ($r) => sale_row($r, $branch), $rows);
}

/** وصف مختصر للخصم في لوحة الإدارة. */
function sale_scope_text(array $s, array $catNames): string
{
    $where = $s['scope'] === 'cats'
        ? implode('، ', array_map(static fn ($id) => $catNames[$id] ?? ('#' . $id), sale_ids((string) $s['categories'])))
        : 'الموقع كله';
    $br = sale_ids((string) $s['branches']);
    $branches = $br === [] || count($br) >= count(branches())
        ? 'الفرعين'
        : implode(' و', array_map(static fn ($b) => 'فرع ' . branch_name($b), $br));
    return $where . ' — ' . $branches;
}
