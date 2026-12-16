<?php /** @var array $rows @var int $branch */ ?>
<div class="block-head">
  <?php if (sees_all_branches()): ?>
  <nav class="tabs" aria-label="الفرع">
    <?php foreach (branches() as $id => $b): ?>
      <a href="<?= e(r('admin.alerts', ['branch' => $id])) ?>"<?= (int) $id === $branch ? ' aria-current="page"' : '' ?>><?= e($b['name']) ?></a>
    <?php endforeach; ?>
  </nav>
  <?php else: ?>
    <span class="tabs-static">فرع <?= e(branch_name($branch)) ?></span>
  <?php endif; ?>
</div>

<p class="muted">
  العملاء اللي سابوا رقمهم على منتج خلص من فرع <?= e(branch_name($branch)) ?>.
  أول ما تزوّد المتاح للمنتج من صفحة المنتجات، الرسايل تروح لهم لوحدها ويختفوا من هنا.
</p>

<?php if ($rows === []): ?>
  <p class="empty-note">مفيش حد مستني حاجة في الفرع ده دلوقتي.</p>
<?php else: ?>
  <table class="table">
    <thead><tr><th>المنتج</th><th>مستنيين</th><th>المتاح حاليًا</th><th>آخر تسجيل</th><th></th></tr></thead>
    <tbody>
      <?php foreach ($rows as $row): ?>
        <tr>
          <td><?= e($row['name']) ?></td>
          <td><b><?= (int) $row['waiting'] ?></b></td>
          <td class="<?= (int) $row['grams'] > 0 ? 'ok-text' : 'muted' ?>">
            <?= (int) $row['grams'] > 0 ? 'رجع (' . (int) $row['grams'] . ')' : 'خلصان' ?>
          </td>
          <td class="muted"><?= e(ar_date((int) $row['last_at'])) ?></td>
          <td><a href="<?= e(r('admin.product', ['id' => (int) $row['product_id']])) ?>">زوّد المتاح</a></td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
<?php endif; ?>
