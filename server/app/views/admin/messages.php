<?php /** @var array $messages */ ?>
<p class="muted">آخر ١٠٠ رسالة اتبعتت من الموقع. في وضع التجربة هتلاقي كود التأكيد هنا.</p>
<?php if ($messages === []): ?>
  <p class="muted">مفيش رسائل لسه.</p>
<?php else: ?>
<table class="table">
  <thead><tr><th>الوقت</th><th>القناة</th><th>المستلم</th><th>الرسالة</th><th>الحالة</th></tr></thead>
  <tbody>
    <?php foreach ($messages as $m): ?>
      <tr>
        <td class="muted"><?= e(ar_date((int) $m['created_at'])) ?></td>
        <td><?= e($m['channel']) ?></td>
        <td><?= e($m['target']) ?></td>
        <td class="msg-body"><?= nl2br(e($m['body'])) ?></td>
        <td>
          <?php if ($m['status'] === 'sent'): ?>
            <span class="pill pill-done">اتبعتت</span>
          <?php else: ?>
            <span class="pill pill-cancelled">فشلت</span>
            <?php if (!empty($m['error'])): ?><br><span class="muted"><?= e($m['error']) ?></span><?php endif; ?>
          <?php endif; ?>
        </td>
      </tr>
    <?php endforeach; ?>
  </tbody>
</table>
<?php endif; ?>
