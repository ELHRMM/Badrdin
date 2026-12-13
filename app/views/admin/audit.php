<?php /** @var array $rows */ ?>
<p class="muted">آخر ٢٠٠ عملية على الموقع: دخول، تعديل أسعار، تغيير حالات، وتجارب الإرسال.</p>
<table class="table">
  <thead><tr><th>الوقت</th><th>المستخدم</th><th>العملية</th><th>التفاصيل</th><th>IP</th></tr></thead>
  <tbody>
    <?php foreach ($rows as $row): ?>
      <tr>
        <td class="muted"><?= e(ar_date((int) $row['created_at'])) ?></td>
        <td><?= e($row['actor'] ?? '—') ?></td>
        <td><?= e($row['action']) ?></td>
        <td><?= e($row['detail'] ?? '') ?></td>
        <td class="muted"><?= e($row['ip'] ?? '') ?></td>
      </tr>
    <?php endforeach; ?>
  </tbody>
</table>
