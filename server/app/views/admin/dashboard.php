<?php /** @var array $stats @var array $recent @var string $channel */ ?>
<div class="cards">
  <div class="card">
    <span class="card-label">طلبات النهاردة</span>
    <b class="card-value"><?= (int) $stats['today_orders'] ?></b>
  </div>
  <div class="card">
    <span class="card-label">مبيعات النهاردة</span>
    <b class="card-value"><?= e(money((int) $stats['today_revenue'])) ?></b>
  </div>
  <div class="card">
    <span class="card-label">طلبات شغّالة</span>
    <b class="card-value"><?= (int) $stats['open_orders'] ?></b>
  </div>
  <div class="card">
    <span class="card-label">مبيعات الشهر</span>
    <b class="card-value"><?= e(money((int) $stats['month_revenue'])) ?></b>
  </div>
</div>

<?php if (($user['role'] ?? '') === 'owner'): ?>
<form class="maint-bar<?= setting_int('maintenance', 0) === 1 ? ' is-closed' : '' ?>" method="post" action="<?= e(r('admin.maintenance')) ?>">
  <?= csrf_field() ?>
  <span>
    <?php if (setting_int('maintenance', 0) === 1): ?>
      الموقع مقفول للزوار دلوقتي — إنت شايفه لأنك داخل باللوحة.
    <?php else: ?>
      الموقع مفتوح للزوار.
    <?php endif; ?>
  </span>
  <button class="btn btn-small<?= setting_int('maintenance', 0) === 1 ? ' btn-main' : '' ?>">
    <?= setting_int('maintenance', 0) === 1 ? 'افتح الموقع' : 'اقفل الموقع للتطوير' ?>
  </button>
</form>

<form class="maint-bar<?= soon_on() ? ' is-closed' : '' ?>" method="post" action="<?= e(r('admin.soon')) ?>">
  <?= csrf_field() ?>
  <span>
    <?php if (soon_on()): ?>
      <?php [$left] = soon_countdown(); ?>
      صفحة «قربنا نفتح» شغّالة — الزوار شايفين العدّاد، وفاضل
      <b><?= (int) floor($left / 86400) ?></b> يوم و<b><?= (int) floor(($left % 86400) / 3600) ?></b> ساعة.
    <?php else: ?>
      الموقع مفتوح للزوار من غير عدّاد.
    <?php endif; ?>
  </span>
  <button class="btn btn-small<?= soon_on() ? ' btn-main' : '' ?>">
    <?= soon_on() ? 'اقفل العدّاد وافتح الموقع' : 'شغّل صفحة «قربنا نفتح»' ?>
  </button>
</form>
<?php endif; ?>

<section class="block">
  <div class="block-head"><h2>النهاردة في كل فرع</h2></div>
  <table class="table">
    <thead><tr><th>الفرع</th><th>طلبات النهاردة</th><th>شغّالة دلوقتي</th><th>مبيعات النهاردة</th><th></th></tr></thead>
    <tbody>
      <?php foreach ($stats['by_branch'] as $bid => $row): ?>
        <tr>
          <td><?= e($row['name']) ?></td>
          <td><?= (int) $row['orders'] ?></td>
          <td><?= (int) $row['open'] ?></td>
          <td><?= e(money((int) $row['revenue'])) ?></td>
          <td><a href="<?= e(r('admin.orders', ['branch' => $bid])) ?>">طلبات الفرع</a></td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</section>

<?php if ($channel === 'log'): ?>
  <p class="notice">قناة التأكيد شغّالة على «وضع التجربة»: الأكواد بتتسجّل في سجل الرسائل بدل ما تتبعت للعميل. اظبط واتساب أو SMS أو الإيميل من <a href="<?= e(r('admin.settings')) ?>">الإعدادات</a> قبل ما تفتح الموقع للناس.</p>
<?php endif; ?>

<section class="block">
  <div class="block-head">
    <h2>آخر الطلبات</h2>
    <a href="<?= e(r('admin.orders')) ?>">كل الطلبات</a>
  </div>
  <?php if ($recent === []): ?>
    <p class="muted">مفيش طلبات لسه.</p>
  <?php else: ?>
    <table class="table">
      <thead><tr><th>الطلب</th><th>العميل</th><th>الفرع</th><th>الإجمالي</th><th>الحالة</th><th>الوقت</th></tr></thead>
      <tbody>
        <?php foreach ($recent as $o): ?>
          <tr>
            <td><a href="<?= e(r('admin.order', ['id' => (int) $o['id']])) ?>"><?= e($o['ref']) ?></a><?= !empty($o['sub_id']) ? ' <span title="اشتراك">🔁</span>' : '' ?><?= (int) ($o['gift'] ?? 0) === 1 ? ' <span title="هدية">🎁</span>' : '' ?></td>
            <td><?= e($o['customer']) ?><br><span class="muted"><?= e($o['phone']) ?></span></td>
            <td><?= e(branch_name((int) $o['branch'])) ?></td>
            <td><?= e(money((int) $o['total'])) ?></td>
            <td><span class="pill pill-<?= e($o['status']) ?>"><?= e(status_label((string) $o['status'])) ?></span></td>
            <td class="muted"><?= e(ar_date((int) $o['created_at'])) ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  <?php endif; ?>
</section>
