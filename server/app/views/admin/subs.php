<?php /** @var array $rows @var int $active */ ?>
<p class="muted">
  <b><?= (int) $active ?></b> اشتراك شغّال. الطلب بيتعمل لوحده الساعة ٩ الصبح يوم معاده (أو أول ما الفرع يفتح)،
  والعميل بيوصله إشعار قبلها بيوم. طلبات الاشتراك عليها علامة 🔁 في صفحة الطلبات.
  <?= sub_discount() > 0 ? 'خصم الاشتراك الحالي ' . (int) sub_discount() . '٪.' : '' ?>
</p>
<?php if (setting_int('cron_last', 0) === 0): ?>
  <div class="flash flash-warn" role="status">المهام التلقائية لسه مااشتغلتش، فالاشتراكات مش هتتحوّل لطلبات.</div>
<?php endif; ?>

<?php if ($rows === []): ?>
  <p>مفيش اشتراكات لسه.</p>
<?php else: ?>
  <table class="table">
    <thead><tr><th>العميل</th><th>الصنف</th><th>كل</th><th>الفرع</th><th>الاستلام</th><th>الطلب الجاي</th><th>الحالة</th></tr></thead>
    <tbody>
      <?php foreach ($rows as $s): ?>
        <tr>
          <td><?= e((string) ($s['customer_name'] ?? '')) ?><br><span class="muted" dir="ltr"><?= e((string) ($s['customer_phone'] ?? '')) ?></span></td>
          <td><?= e(sub_label($s)) ?></td>
          <td><?= e(sub_intervals()[(int) $s['every_days']] ?? '') ?></td>
          <td><?= e(branch_name((int) $s['branch'])) ?></td>
          <td><?= $s['fulfilment'] === 'pickup' ? 'استلام' : 'توصيل' ?></td>
          <td><?= $s['status'] === 'active' ? e(ar_day((int) $s['next_at'])) : '—' ?></td>
          <td><?= $s['status'] === 'active' ? '<span class="ok-text">شغّال</span>' : '<span class="muted">متوقف</span>' ?></td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
<?php endif; ?>
