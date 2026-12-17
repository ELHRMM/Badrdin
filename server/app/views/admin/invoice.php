<?php
/** @var array $order @var array $items @var array $branch */
$fulfil = $order['fulfilment'] === 'pickup' ? 'استلام من الفرع' : 'توصيل';
?>
<!doctype html>
<html lang="ar" dir="rtl">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title>فاتورة <?= e((string) $order['ref']) ?></title>
<link rel="stylesheet" href="<?= e(url('assets/css/invoice.css')) ?>">
</head>
<body>

<div class="sheet">

  <header class="inv-head">
    <div class="inv-brand">
      <img src="<?= e(url('assets/img/logo-round.png')) ?>" width="54" height="54" alt="">
      <div>
        <b>BADR ALDEN</b>
        <span>محمصة بدر الدين</span>
      </div>
    </div>
    <div class="inv-ref">
      <b><?= e((string) $order['ref']) ?></b>
      <span><?= e(ar_date((int) $order['created_at'])) ?></span>
    </div>
  </header>

  <section class="inv-grid">
    <div class="inv-box">
      <h2>العميل</h2>
      <p class="big"><?= e((string) $order['customer']) ?></p>
      <p dir="ltr" class="phone"><?= e((string) $order['phone']) ?></p>
      <?php if (!empty($order['address'])): ?>
        <p><?= e((string) $order['address']) ?></p>
      <?php endif; ?>
      <?php if (!empty($order['lat']) && !empty($order['lng'])): ?>
        <p class="muted">لوكيشن محدد: <span dir="ltr"><?= e(number_format((float) $order['lat'], 5)) ?>, <?= e(number_format((float) $order['lng'], 5)) ?></span></p>
      <?php endif; ?>
    </div>

    <div class="inv-box">
      <h2>الطلب</h2>
      <p><b>الفرع:</b> <?= e($branch['name']) ?></p>
      <p><b>النوع:</b> <?= e($fulfil) ?></p>
      <?php if ((float) ($order['distance_km'] ?? 0) > 0): ?>
        <p><b>المسافة:</b> <?= e(number_format((float) $order['distance_km'], 1)) ?> كم</p>
      <?php endif; ?>
      <p><b>الحالة:</b> <?= e(status_label((string) $order['status'])) ?></p>
    </div>
  </section>

  <table class="inv-items">
    <thead>
      <tr><th>الصنف</th><th>الكمية</th><th>السعر</th><th>الإجمالي</th></tr>
    </thead>
    <tbody>
      <?php foreach ($items as $item): ?>
        <tr>
          <td>
            <?= e((string) $item['name']) ?>
            <?php if (!empty($item['grind'])): ?>
              <span class="grind">⚙ <?= e((string) $item['grind']) ?></span>
            <?php endif; ?>
          </td>
          <td><?= e(order_item_label($item)) ?></td>
          <td><?= e(money((int) $item['unit_price'])) ?></td>
          <td><?= e(money((int) $item['amount'])) ?></td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>

  <section class="inv-sum">
    <div class="row"><span>المجموع</span><b><?= e(money((int) $order['subtotal'])) ?></b></div>
    <?php if ((int) $order['discount'] > 0): ?>
      <div class="row"><span>خصم <?= e((string) ($order['coupon'] ?? '')) ?></span><b>− <?= e(money((int) $order['discount'])) ?></b></div>
    <?php endif; ?>
    <div class="row"><span>التوصيل</span><b><?= (int) $order['delivery'] > 0 ? e(money((int) $order['delivery'])) : 'مجانًا' ?></b></div>
    <?php if ((int) ($order['gift_wrap'] ?? 0) > 0): ?>
      <div class="row"><span>تغليف هدية</span><b><?= e(money((int) $order['gift_wrap'])) ?></b></div>
    <?php endif; ?>
    <div class="row total"><span>الإجمالي</span><b><?= e(money((int) $order['total'])) ?></b></div>
  </section>

  <?php if ((int) ($order['gift'] ?? 0) === 1): ?>
    <section class="inv-note">
      <h2>🎁 هدية — الفاتورة دي للمحل بس، متتحطش في العلبة</h2>
      <p><b>المستلم:</b> <?= e((string) ($order['gift_name'] ?? '')) ?> — <span dir="ltr"><?= e((string) ($order['gift_phone'] ?? '')) ?></span></p>
      <p>المبلغ بيتحصّل من المرسل، مش من المستلم.</p>
    </section>
    <section class="inv-gift-card">
      <p class="cut">✂ قص الكارت ده وحطه مع الهدية</p>
      <div class="card">
        <p class="to">إلى <?= e((string) ($order['gift_name'] ?? '')) ?></p>
        <?php if (!empty($order['gift_message'])): ?>
          <p class="msg"><?= nl2br(e((string) $order['gift_message'])) ?></p>
        <?php endif; ?>
        <p class="from">من <?= e((string) $order['customer']) ?> 🧡</p>
        <p class="brand">محمصة بدر الدين</p>
      </div>
    </section>
  <?php endif; ?>

  <?php if (!empty($order['note'])): ?>
    <section class="inv-note">
      <h2>ملاحظات العميل</h2>
      <p><?= e((string) $order['note']) ?></p>
    </section>
  <?php endif; ?>

  <footer class="inv-foot">
    <p><b><?= e($branch['name']) ?></b> — <?= e((string) ($branch['area'] ?? $branch['short'] ?? '')) ?></p>
    <p><?= e(mail_site_url()) ?></p>
    <p class="thanks">شكرًا إنك طلبت من بدر الدين 🧡 بنحمّص كل يوم على دفعات صغيرة.</p>
  </footer>

</div>

<div class="inv-actions no-print">
  <button type="button" data-print>اطبع الفاتورة</button>
  <a href="<?= e(r('admin.order', ['id' => (int) $order['id']])) ?>">ارجع للطلب</a>
</div>

<script src="<?= e(url('assets/js/invoice.js')) ?>" defer></script>
</body>
</html>
