<?php /** @var array $products @var int $branch @var array $user @var int $cat @var string $show @var array $cats @var array $counts */
$isOwner = ($user['role'] ?? '') === 'owner';
$n = count($products);
?>
<div class="block-head">
  <?php if (sees_all_branches()): ?>
  <nav class="tabs" aria-label="الفرع">
    <?php foreach (branches() as $id => $b): ?>
      <a href="<?= e(r('admin.products', ['branch' => $id])) ?>"<?= (int) $id === $branch ? ' aria-current="page"' : '' ?>><?= e($b['name']) ?></a>
    <?php endforeach; ?>
  </nav>
  <?php else: ?>
    <span class="tabs-static">فرع <?= e(branch_name($branch)) ?></span>
  <?php endif; ?>
  <a class="btn btn-main btn-small" href="<?= e(r('admin.product')) ?>">منتج جديد</a>
</div>

<form method="get" class="prod-filter" action="<?= e(r('admin.products')) ?>">
  <input type="hidden" name="branch" value="<?= (int) $branch ?>">
  <label>القسم
    <select name="cat">
      <option value="0">كل الأقسام</option>
      <?php foreach ($cats as $c): $cn = $counts[$c['id']] ?? ['n' => 0, 'shown' => 0]; ?>
        <option value="<?= (int) $c['id'] ?>"<?= (int) $c['id'] === $cat ? ' selected' : '' ?>><?= e($c['name']) ?> (<?= (int) $cn['shown'] ?>/<?= (int) $cn['n'] ?> معروض)</option>
      <?php endforeach; ?>
    </select>
  </label>
  <label>الظهور
    <select name="show">
      <option value="">الكل</option>
      <option value="on"<?= $show === 'on' ? ' selected' : '' ?>>المعروض بس</option>
      <option value="off"<?= $show === 'off' ? ' selected' : '' ?>>المخفي بس</option>
    </select>
  </label>
  <button class="btn btn-small">اعرض</button>
</form>

<p class="muted">▲▼ بتغيّر ترتيب المنتج جوه قسمه، وده نفس الترتيب اللي العميل بيشوفه. عدّل السعر (بالجنيه للكيلو أو للعلبة) والمتاح (بالجرام أو بعدد العلب) لفرع <?= e(branch_name($branch)) ?>. علامة «معروض» بتظهر المنتج للعملاء في الموقع والتطبيق، وشيلها تخفيه. وبعدين احفظ.</p>

<form method="post" action="<?= e(r('admin.stock')) ?>">
  <?= csrf_field() ?>
  <input type="hidden" name="branch" value="<?= (int) $branch ?>">
  <input type="hidden" name="cat" value="<?= (int) $cat ?>">
  <input type="hidden" name="show_filter" value="<?= e($show) ?>">
  <table class="table table-edit">
    <thead><tr><th scope="col">الترتيب</th><th>المنتج</th><th>القسم</th><th>السعر</th><th>المتاح</th><th scope="col"><label class="check-all"><input type="checkbox" data-check-all="show-box"> معروض</label></th><th></th><?php if ($isOwner): ?><th scope="col">حذف</th><?php endif; ?></tr></thead>
    <tbody>
      <?php foreach ($products as $i => $p):
        $pid   = (int) $p['id'];
        $first = $i === 0 || (int) $products[$i - 1]['category_id'] !== (int) $p['category_id'];
        $last  = $i === $n - 1 || (int) $products[$i + 1]['category_id'] !== (int) $p['category_id'];
      ?>
        <tr id="p-<?= $pid ?>">
          <td class="cat-ord">
            <button class="btn btn-small btn-quiet" form="prod-move" name="move" value="<?= $pid ?>:up"
                    aria-label="طلّع <?= e($p['name']) ?>"<?= $first ? ' disabled' : '' ?>>▲</button>
            <button class="btn btn-small btn-quiet" form="prod-move" name="move" value="<?= $pid ?>:down"
                    aria-label="نزّل <?= e($p['name']) ?>"<?= $last ? ' disabled' : '' ?>>▼</button>
          </td>
          <td><?= e($p['name']) ?></td>
          <td class="muted"><?= e($p['category_name']) ?></td>
          <td>
            <label class="sr-only" for="pr-<?= (int) $p['id'] ?>">سعر <?= e($p['name']) ?></label>
            <input id="pr-<?= (int) $p['id'] ?>" class="num" type="number" step="0.01" min="0" name="price[<?= (int) $p['id'] ?>]" value="<?= e(number_format(((int) ($p['price'] ?? 0)) / 100, 2, '.', '')) ?>">
          </td>
          <td>
            <label class="sr-only" for="st-<?= (int) $p['id'] ?>">متاح <?= e($p['name']) ?></label>
            <input id="st-<?= (int) $p['id'] ?>" class="num" type="number" step="1" min="0" name="grams[<?= (int) $p['id'] ?>]" value="<?= (int) ($p['grams'] ?? 0) ?>">
          </td>
          <td class="show-cell">
            <label><input type="checkbox" class="show-box" name="show[<?= $pid ?>]" value="1"<?= (int) $p['active'] === 1 ? ' checked' : '' ?>>
              <span class="sr-only">اعرض <?= e($p['name']) ?></span></label>
          </td>
          <td><a href="<?= e(r('admin.product', ['id' => (int) $p['id']])) ?>">تعديل</a></td>
          <?php if ($isOwner): ?>
          <td><button class="btn-del" form="prod-del-<?= $pid ?>" title="امسح المنتج" aria-label="امسح <?= e($p['name']) ?>">🗑</button></td>
          <?php endif; ?>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
  <?php if ($products === []): ?><p class="muted">مفيش منتجات بالفلتر ده.</p><?php endif; ?>
  <div class="save-bar"><button class="btn btn-main">احفظ أسعار <?= e(branch_name($branch)) ?> والظهور</button></div>
</form>

<?php /* فورمات الترتيب والمسح برّه فورم الأسعار (مينفعش فورم جوه فورم) */ ?>
<form method="post" action="<?= e(r('admin.product.move')) ?>" id="prod-move" hidden>
  <?= csrf_field() ?>
  <input type="hidden" name="branch" value="<?= (int) $branch ?>">
</form>
<?php if ($isOwner): foreach ($products as $p): ?>
<form method="post" action="<?= e(r('admin.product.delete')) ?>" id="prod-del-<?= (int) $p['id'] ?>" hidden
      data-confirm="تمسح «<?= e($p['name']) ?>» نهائيًا؟ الطلبات القديمة مش هتتأثر، بس المنتج هيختفي من المتجر والتطبيق ومش هيرجع. لو عايز تخفيه بس، شيل علامة «معروض» من صفحة تعديله.">
  <?= csrf_field() ?>
  <input type="hidden" name="id" value="<?= (int) $p['id'] ?>">
  <input type="hidden" name="branch" value="<?= (int) $branch ?>">
</form>
<?php endforeach; endif; ?>
