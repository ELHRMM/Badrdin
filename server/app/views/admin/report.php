<?php /** @var string $range @var int $since @var array $by_branch @var array $top @var array $totals */
$labels = ['today' => 'النهاردة', 'week' => 'آخر ٧ أيام', 'month' => 'الشهر ده', 'all' => 'من البداية'];
?>
<div class="block-head">
  <nav class="tabs" aria-label="المدة">
    <?php foreach ($labels as $key => $label): ?>
      <a href="<?= e(r('admin.report', ['range' => $key])) ?>"<?= $range === $key ? ' aria-current="page"' : '' ?>><?= e($label) ?></a>
    <?php endforeach; ?>
  </nav>
  <a class="btn btn-small" href="<?= e(r('admin.report.csv', ['since' => $since])) ?>">نزّل Excel</a>
</div>

<div class="cards">
  <div class="card"><span class="card-label">عدد الطلبات</span><b class="card-value"><?= (int) $totals['orders'] ?></b></div>
  <div class="card"><span class="card-label">المبيعات</span><b class="card-value"><?= e(money((int) $totals['revenue'])) ?></b></div>
  <div class="card"><span class="card-label">الخصومات</span><b class="card-value"><?= e(money((int) $totals['discounts'])) ?></b></div>
  <div class="card"><span class="card-label">التوصيل</span><b class="card-value"><?= e(money((int) $totals['delivery'])) ?></b></div>
  <div class="card"><span class="card-label">طلبات اتلغت</span><b class="card-value"><?= (int) $totals['cancelled'] ?></b></div>
</div>

<section class="block">
  <div class="block-head"><h2>كل فرع</h2></div>
  <table class="table">
    <thead><tr><th>الفرع</th><th>الطلبات</th><th>المبيعات</th><th>متوسط الطلب</th></tr></thead>
    <tbody>
      <?php foreach ($by_branch as $row): ?>
        <tr>
          <td><?= e($row['name']) ?></td>
          <td><?= (int) $row['orders'] ?></td>
          <td><?= e(money((int) $row['revenue'])) ?></td>
          <td><?= e(money((int) $row['avg'])) ?></td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</section>

<section class="block">
  <div class="block-head"><h2>الأكثر مبيعًا</h2></div>
  <?php if ($top === []): ?>
    <p class="muted">مفيش مبيعات في المدة دي.</p>
  <?php else: ?>
    <table class="table">
      <thead><tr><th>الصنف</th><th>اتباع كام مرة</th><th>الكمية</th><th>المبيعات</th></tr></thead>
      <tbody>
        <?php foreach ($top as $row): ?>
          <tr>
            <td><?= e($row['name']) ?></td>
            <td><?= (int) $row['times'] ?></td>
            <td><?= (int) $row['qty'] ?></td>
            <td><?= e(money((int) $row['revenue'])) ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  <?php endif; ?>
</section>
