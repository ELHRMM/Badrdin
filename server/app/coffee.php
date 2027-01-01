<?php
/** خط البن: كل نوع ليه سادة ومحوج، وبيظهروا في الموقع بطاقة واحدة باختيارين. */

/** الأنواع بترتيب المحل: [السادة، المحوج، اسم السادة، اسم المحوج]. */
function coffee_line(): array
{
    return [
        ['item-129', 'item-129-spiced', 'بن هندي أرابيكا سادة', 'بن هندي أرابيكا محوج'],
        ['item-131', 'item-132', 'بن كولومبي سادة', 'بن كولومبي محوج'],
        ['espresso', 'espresso-spiced', 'بن إسبريسو جولد سادة', 'بن إسبريسو جولد محوج'],
        ['item-1957', 'item-1958', 'بن برازيلي سادة', 'بن برازيلي محوج'],
        ['item-865', 'item-137', 'بن حبشي سادة', 'بن حبشي محوج'],
        ['coffee-dark', 'coffee-dark-spiced', 'بن غامق سادة', 'بن غامق محوج'],
        ['coffee-light', 'coffee-light-spiced', 'بن بدر الدين فاتح سادة', 'بن بدر الدين فاتح محوج'],
        ['coffee-medium', 'coffee-medium-spiced', 'بن بدر الدين وسط سادة', 'بن بدر الدين وسط محوج'],
        ['item-144', 'item-145', 'بن ملوكي وسط سادة', 'بن ملوكي وسط محوج'],
        ['item-146', 'item-146-spiced', 'بن ملوكي فاتح سادة', 'بن ملوكي فاتح محوج'],
        ['item-148', 'item-149', 'بن اسبيشيال وسط سادة', 'بن اسبيشيال وسط محوج'],
        ['item-1963', 'item-151', 'بن اسبيشيال فاتح سادة', 'بن اسبيشيال فاتح محوج'],
    ];
}

/** بتتعمل مرة واحدة: تسمية وترتيب وربط كل محوج بالسادة بتاعه. الأسعار والصور مبتتلمسش. */
function coffee_line_setup(): void
{
    $sort = 0;
    foreach (coffee_line() as [$plain, $spiced, $name, $spicedName]) {
        $base = one('SELECT id FROM products WHERE slug = ?', [$plain]);
        if ($base === null) {
            continue;
        }
        q('UPDATE products SET name = ?, sort = ?, spiced_of = NULL WHERE id = ?', [$name, $sort++, (int) $base['id']]);
        if ($spiced !== null) {
            // المحوج اللي مش موجود بيتعمل من السادة بتاعه بسعر مبدئي ١٠٠٠ للكيلو، والمالك بيعدله من اللوحة
            if (scalar('SELECT 1 FROM products WHERE slug = ?', [$spiced]) === null) {
                q("INSERT INTO products(name, slug, category_id, blurb, image, tone, unit, featured, active, sort, grind)
                   SELECT ?, ?, category_id, '', image, tone, unit, 0, active, sort, grind FROM products WHERE id = ?", [$spicedName, $spiced, (int) $base['id']]);
                q('INSERT INTO stock(product_id, branch, price, grams) SELECT ?, branch, 100000, grams FROM stock WHERE product_id = ?', [last_id(), (int) $base['id']]);
            }
            q('UPDATE products SET name = ?, sort = ?, spiced_of = ? WHERE slug = ?', [$spicedName, $sort++, (int) $base['id'], $spiced]);
        }
    }
    q("UPDATE products SET sort = sort + 100 WHERE category_id = (SELECT id FROM categories WHERE slug = 'coffee') AND sort < 100
       AND slug NOT IN ('" . implode("','", array_filter(array_merge(...array_map(static fn($r) => [$r[0], $r[1]], coffee_line())))) . "')");
}

/** بيضم كل محوج لبطاقة السادة بتاعه لو الاتنين في نفس القايمة. */
function pair_rows(array $rows, int $branch, int $limit = 0): array
{
    $ids = array_map(static fn($r) => (int) $r['id'], $rows);
    if ($ids !== []) {
        $in   = implode(',', $ids);
        $kids = [];
        foreach (sale_rows(all(
            "SELECT p.*, c.name AS category_name, c.name_en AS category_name_en, c.slug AS category_slug, s.price, s.grams
             FROM products p JOIN categories c ON c.id = p.category_id JOIN stock s ON s.product_id = p.id AND s.branch = ?
             WHERE p.active = 1 AND p.spiced_of IN ($in)",
            [$branch]
        ), $branch) as $kid) {
            $kids[(int) $kid['spiced_of']] = $kid;
        }
        $out = [];
        foreach ($rows as $row) {
            if (!empty($row['spiced_of']) && in_array((int) $row['spiced_of'], $ids, true)) {
                continue;
            }
            if (isset($kids[(int) $row['id']])) {
                $row['spiced'] = $kids[(int) $row['id']];
            }
            $out[] = $row;
        }
        $rows = $out;
    }
    return $limit > 0 ? array_slice($rows, 0, $limit) : $rows;
}

/** النوع كامل (سادة + محوج) من أي واحد فيهم، لصفحة المنتج. */
function pair_of(array $product, int $branch): ?array
{
    $slug = !empty($product['spiced_of']) ? (string) scalar('SELECT slug FROM products WHERE id = ?', [(int) $product['spiced_of']]) : (string) $product['slug'];
    $base = $slug !== '' ? product_by_slug($slug, $branch) : null;
    if ($base === null) {
        return null;
    }
    $row = pair_rows([$base], $branch)[0];
    return isset($row['spiced']) ? [$row, $row['spiced']] : null;
}

/** اسم النوع من غير كلمة سادة، لما الاختيار ظاهر تحته. */
function pair_name(array $p): string
{
    return isset($p['spiced']) ? trim((string) preg_replace('/\s*(سادة|ساده|plain)$/ui', '', tr_name($p))) : tr_name($p);
}

/**
 * لعبة التحميص: كل بن ليه درجاته.
 * التوليفات بتتحمص فاتح ووسط، والغامق واحد مشترك. الأصول ليها درجة واحدة بتظبط عليها.
 */
function roast_beans(): array
{
    return [
        ['بدر الدين', 'Badr Alden', ['coffee-light', 'coffee-medium', 'coffee-dark']],
        ['ملوكي', 'Royal', ['item-146', 'item-144', 'coffee-dark']],
        ['اسبيشيال', 'Special', ['item-1963', 'item-148', 'coffee-dark']],
        ['كولومبي', 'Colombian', [null, 'item-131', null]],
        ['برازيلي', 'Brazilian', [null, 'item-1957', null]],
        ['حبشي', 'Ethiopian', ['item-865', null, null]],
        ['هندي', 'Indian', [null, 'item-129', null]],
        ['إسبريسو جولد', 'Espresso Gold', [null, null, 'espresso']],
    ];
}
