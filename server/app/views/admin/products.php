<?php /** @var array $products @var int $branch */ ?>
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

<p class="muted">عدّل السعر (بالجنيه للكيلو أو للعلبة) والمتاح (بالجرام أو بعدد العلب) لفرع <?= e(branch_name($branch)) ?>، وبعدين احفظ.</p>

<form method="post" action="<?= e(r('admin.stock')) ?>">
  <?= csrf_field() ?>
  <input type="hidden" name="branch" value="<?= (int) $branch ?>">
  <table class="table table-edit">
    <thead><tr><th>المنتج</th><th>القسم</th><th>السعر</th><th>المتاح</th><th>الحالة</th><th></th></tr></thead>
    <tbody>
      <?php foreach ($products as $p): ?>
        <tr>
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
          <td><?= (int) $p['active'] === 1 ? 'معروض' : 'مخفي' ?></td>
          <td><a href="<?= e(r('admin.product', ['id' => (int) $p['id']])) ?>">تعديل</a></td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
  <button class="btn btn-main">احفظ أسعار <?= e(branch_name($branch)) ?></button>
</form>
