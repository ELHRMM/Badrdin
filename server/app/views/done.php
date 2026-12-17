<?php
/** @var array $order @var array $items */
?>
<section class="done">
  <p class="done-kicker"><?= e(t('تمام، الطلب اتأكد')) ?></p>
  <h1><?= e(t('طلبك وصلنا يا')) ?> <?= e($order['customer']) ?></h1>
  <p class="done-ref"><?= e(t('رقم الطلب')) ?> <b><?= e($order['ref']) ?></b></p>
  <p class="done-line"><?= e(t('هنجهّزه من فرع')) ?> <?= e(tr_branch((int) $order['branch'])) ?><?= e(t('، و')) ?><?= e(fulfilment_label_l((string) $order['fulfilment'])) ?><?= e(t('. الدفع كاش وانت بتستلم.')) ?></p>

  <div class="done-card">
    <ul class="mini-list">
      <?php foreach ($items as $item): ?>
        <li>
          <span><?= e($item['name']) ?> — <?= e(order_item_label($item)) ?><?= !empty($item['grind']) ? ' · ' . e((string) $item['grind']) : '' ?></span>
          <b><?= e(money_l((int) $item['amount'])) ?></b>
        </li>
      <?php endforeach; ?>
    </ul>
    <dl>
      <div><dt><?= e(t('المنتجات')) ?></dt><dd><?= e(money_l((int) $order['subtotal'])) ?></dd></div>
      <?php if ((int) $order['discount'] > 0): ?>
        <div class="sum-cut"><dt><?= e(t('خصم')) ?> <?= e((string) $order['coupon']) ?></dt><dd>− <?= e(money_l((int) $order['discount'])) ?></dd></div>
      <?php endif; ?>
      <div>
        <dt><?= e(t('التوصيل')) ?><?= $order['distance_km'] !== null ? ' (' . e((string) $order['distance_km']) . ' كم)' : '' ?></dt>
        <dd><?= (int) $order['delivery'] > 0 ? e(money_l((int) $order['delivery'])) : 'مجاني' ?></dd>
      </div>
      <?php if ((int) ($order['gift_wrap'] ?? 0) > 0): ?>
        <div><dt><?= e(t('تغليف هدية', 'Gift wrap')) ?></dt><dd><?= e(money_l((int) $order['gift_wrap'])) ?></dd></div>
      <?php endif; ?>
      <div class="sum-total"><dt><?= e(t('الإجمالي')) ?></dt><dd><?= e(money_l((int) $order['total'])) ?></dd></div>
    </dl>
    <?php if ((int) ($order['gift'] ?? 0) === 1): ?>
      <p class="done-fee">🎁 <?= e(t('هديتك لـ', 'Your gift for')) ?> <b><?= e((string) ($order['gift_name'] ?? '')) ?></b>. <?= e(t('هنكلمك تحوّل المبلغ قبل ما نبعتها، علشان هو مايدفعش حاجة.', 'We will call you to settle the payment first, so they pay nothing.')) ?></p>
    <?php endif; ?>
    <?php if ((string) $order['fulfilment'] === 'delivery'): ?>
      <p class="done-fee"><?= e(t('سعر التوصيل اتحسب على حسب مكانك:')) ?> <b><?= (int) $order['delivery'] > 0 ? e(money_l((int) $order['delivery'])) : 'مجاني' ?></b></p>
    <?php endif; ?>
  </div>

  <div class="done-actions">
    <a class="btn btn-main" href="<?= e(r('track', ['t' => $order['token']])) ?>"><?= e(t('تابع طلبك')) ?></a>
    <a class="btn btn-ghost" href="<?= e(r('shop')) ?>"><?= e(t('كمّل تسوّق')) ?></a>
  </div>
  <p class="hint">احتفظ برقم الطلب، تقدر تتابع بيه من «طلبك فين» برقم موبايلك.
</section>
