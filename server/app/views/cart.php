<?php
/** @var array $lines @var int $subtotal @var int $discount @var ?array $coupon @var int $min */
$short     = $min > 0 && $subtotal < $min;
$afterCut  = max(0, $subtotal - $discount);
$freeOver  = setting_int('free_delivery_over', 0);
$freeNow   = $freeOver > 0 && $afterCut >= $freeOver;
?>
<section class="page-head">
  <div class="page-head-in">
    <h1><?= e(t('سلتك')) ?></h1>
    <p><?= e(t('الطلب ده من فرع')) ?> <?= e(tr_branch(current_branch())) ?>.</p>
  </div>
</section>

<?php if ($lines === []): ?>
  <div class="empty">
    <h2><?= e(t('السلة لسه فاضية')) ?></h2>
    <p><?= e(t('ابدأ باللب، أو اتفرج على كل الأصناف.')) ?></p>
    <a class="btn btn-main" href="<?= e(r('shop')) ?>"><?= e(t('يلا نتسوق')) ?></a>
  </div>
<?php else: ?>
<div class="cart">
  <form class="cart-items" method="post" action="<?= e(r('cart.update')) ?>">
    <?= csrf_field() ?>
    <?php foreach ($lines as $line): $p = $line['product']; $img = product_card_image($p); ?>
      <article class="line">
        <a class="line-art <?= image_fit($p) ?>" href="<?= e(r('product', ['slug' => $p['slug']])) ?>" tabindex="-1" aria-hidden="true">
          <?php if ($img !== null): ?>
            <img src="<?= e($img) ?>" alt="" width="560" height="887" loading="lazy">
          <?php else: ?>
            <span class="tile-mark" aria-hidden="true"><?= e(product_mark(tr_name($p))) ?></span>
          <?php endif; ?>
        </a>

        <div class="line-main">
          <h2><a href="<?= e(r('product', ['slug' => $p['slug']])) ?>"><?= e(tr_name($p)) ?></a></h2>
          <p class="line-rate"><?= e(money_short_l((int) $p['price'])) ?> <?= e(unit_suffix_l($p)) ?> <?php if (!empty($p['price_before'])): ?><s class="was"><?= e(money_short_l((int) $p['price_before'])) ?></s><?php endif; ?></p>

          <div class="line-chips">
            <span class="pill-select">
              <label class="sr-only" for="qty-<?= (int) $p['id'] ?>"><?= e(t('الكمية')) ?></label>
              <select id="qty-<?= (int) $p['id'] ?>" name="qty[<?= (int) $p['id'] ?>]" data-line="<?= (int) $p['id'] ?>">
                <?php
                $options = weight_options_l($p);
                if (!array_key_exists((int) $line['qty'], $options)) {
                    $options[(int) $line['qty']] = qty_label_l($p, (int) $line['qty']);
                    ksort($options);
                }
                foreach ($options as $g => $label): ?>
                  <option value="<?= (int) $g ?>"<?= (int) $g === (int) $line['qty'] ? ' selected' : '' ?>><?= e($label) ?></option>
                <?php endforeach; ?>
              </select>
            </span>

            <?php if (!empty($line['grind'])): ?>
              <span class="pill-select pill-grind">
                <label class="sr-only" for="grind-<?= (int) $p['id'] ?>"><?= e(t('الطحن')) ?></label>
                <select id="grind-<?= (int) $p['id'] ?>" name="grind" data-grind form="grind-f-<?= (int) $p['id'] ?>">
                  <?php foreach (grind_options() as $slug => $label): ?>
                    <option value="<?= e($slug) ?>"<?= $slug === $line['grind'] ? ' selected' : '' ?>><?= e($label) ?></option>
                  <?php endforeach; ?>
                </select>
              </span>
            <?php endif; ?>
          </div>

          <?php if ($line['short']): ?>
            <p class="line-warn"><?= e(t('اللي متاح في الفرع أقل من كده، فظبطناها على المتاح.')) ?></p>
          <?php endif; ?>
        </div>

        <div class="line-side">
          <div class="line-amount" data-amount="<?= (int) $p['id'] ?>"><?= e(money_l((int) $line['amount'])) ?></div>
          <button class="line-del" type="submit" formaction="<?= e(r('cart.remove')) ?>" formnovalidate
                  name="remove" value="<?= (int) $p['id'] ?>"
                  aria-label="<?= e(t('شيل')) ?> <?= e(tr_name($p)) ?>">
            <span class="line-del-ico" aria-hidden="true">🗑</span><span><?= e(t('شيله')) ?></span>
          </button>
        </div>
      </article>
    <?php endforeach; ?>
    <div class="cart-actions">
      <button class="btn btn-ghost" data-qty-submit><?= e(t('ظبط الكميات')) ?></button>
      <a class="btn btn-quiet" href="<?= e(r('shop')) ?>"><?= e(t('نسيت حاجة؟ دوس هنا')) ?></a>
    </div>
  </form>

  <?php /* فورمة الطحن لكل صنف — بره فورمة السلة، عشان الفورم متتعششش في بعضها */ ?>
  <?php foreach ($lines as $line): if (empty($line['grind'])) { continue; } $p = $line['product']; ?>
    <form id="grind-f-<?= (int) $p['id'] ?>" class="line-grind-form" method="post" action="<?= e(r('cart.grind')) ?>">
      <?= csrf_field() ?>
      <input type="hidden" name="product_id" value="<?= (int) $p['id'] ?>">
      <noscript><button class="btn btn-small"><?= e(t('غير الطحن')) ?></button></noscript>
    </form>
  <?php endforeach; ?>

  <?php if (!empty($withIt)): ?>
    <section class="with-it" aria-labelledby="with-it-h">
      <h2 id="with-it-h"><?= e(t('ناس كتير بتاخد معاه', 'People also add')) ?></h2>
      <ul class="wi-list">
        <?php foreach (array_slice($withIt, 0, 6) as $p): ?>
          <?php $qty = default_qty($p); $img = product_card_image($p); ?>
          <li class="wi-row">
            <a class="wi-thumb <?= image_fit($p) ?>" href="<?= e(r('product', ['slug' => $p['slug']])) ?>" tabindex="-1" aria-hidden="true">
              <?php if ($img !== null): ?>
                <img src="<?= e($img) ?>" alt="" loading="lazy" width="132" height="132">
              <?php else: ?>
                <span><?= e(product_mark(tr_name($p))) ?></span>
              <?php endif; ?>
            </a>
            <span class="wi-name">
              <a href="<?= e(r('product', ['slug' => $p['slug']])) ?>"><?= e(tr_name($p)) ?></a>
              <small><?= e(qty_label_l($p, $qty)) ?> · <?= e(money_short_l(price_for($p, $qty))) ?></small>
            </span>
            <form method="post" action="<?= e(r('cart.add')) ?>">
              <?= csrf_field() ?>
              <input type="hidden" name="product_id" value="<?= (int) $p['id'] ?>">
              <input type="hidden" name="qty" value="<?= (int) $qty ?>">
              <input type="hidden" name="back" value="<?= e(r_raw('cart')) ?>">
              <button class="wi-add" aria-label="<?= e(t('زوده')) ?>">+</button>
            </form>
          </li>
        <?php endforeach; ?>
      </ul>
    </section>
  <?php endif; ?>

  <aside class="summary">
    <?php if ($freeOver > 0): ?>
      <?php $fbPct = min(100, (int) floor(max(0, $afterCut) * 100 / $freeOver)); ?>
      <div class="free-bar<?= $freeNow ? ' is-done' : '' ?>">
        <p>
          <?php if ($freeNow): ?>
            🎉 <?= e(t('التوصيل بقى ببلاش', 'Delivery is now free')) ?>
          <?php else: ?>
            <?= e(t('فاضلك', 'Add')) ?> <b><?= e(money_short_l($freeOver - $afterCut)) ?></b> <?= e(t('وتوصيلك يبقى ببلاش', 'more for free delivery')) ?>
          <?php endif; ?>
        </p>
        <progress max="100" value="<?= $fbPct ?>" aria-label="<?= e(t('التوصيل المجاني', 'Free delivery')) ?>"><?= $fbPct ?>%</progress>
      </div>
    <?php endif; ?>
    <h2><?= e(t('الحساب')) ?></h2>
    <dl>
      <div><dt><?= e(t('المنتجات')) ?></dt><dd data-sum-items><?= e(money_l($subtotal)) ?></dd></div>
      <?php if ($discount > 0): ?>
        <div class="sum-cut"><dt><?= e(t('خصم')) ?> <?= e((string) $coupon['code']) ?></dt><dd>− <?= e(money_l($discount)) ?></dd></div>
      <?php endif; ?>
      <div>
        <dt><?= e(t('التوصيل')) ?></dt>
        <dd><?= $freeNow ? 'مجاني' : e(delivery_range_text_l()) ?></dd>
      </div>
      <div class="sum-total"><dt><?= e(t('الإجمالي قبل التوصيل')) ?></dt><dd data-sum-total><?= e(money_l($afterCut)) ?></dd></div>
    </dl>
    <?php if (!$freeNow): ?><p class="summary-note"><?= e(t('سعر التوصيل بيتحدد على حسب مكانك، وبيظهرلك بعد ما تأكد الطلب.')) ?></p><?php endif; ?>

    <form class="coupon" method="post" action="<?= e(r('cart.coupon')) ?>">
      <?= csrf_field() ?>
      <?php if ($coupon !== null): ?>
        <div class="coupon-on">
          <span><?= e((string) $coupon['code']) ?> — <?= e(coupon_label($coupon)) ?></span>
          <button class="btn btn-quiet btn-small" name="remove" value="1"><?= e(t('شيله')) ?></button>
        </div>
      <?php else: ?>
        <details class="coupon-more">
        <summary><?= e(t('عندك كود خصم؟')) ?></summary>
        <label class="sr-only" for="coupon"><?= e(t('عندك كود خصم؟')) ?></label>
        <div class="coupon-row">
          <input id="coupon" name="code" maxlength="24" placeholder="BADR10" autocomplete="off">
          <button class="btn btn-small"><?= e(t('طبقه')) ?></button>
        </div>
        </details>
      <?php endif; ?>
    </form>
    <?php if (orders_paused()): ?>
      <p class="summary-warn"><?= e(t('الفرع قافل دلوقتي، بناخد الطلبات')) ?> <?= e(hours_text_l()) ?>.</p>
    <?php endif; ?>
    <?php if ($short): ?>
      <p class="summary-warn"><?= e(t('أقل طلب')) ?> <?= e(money_short_l($min)) ?><?= e(t('. ناقصك')) ?> <?= e(money_short_l($min - $subtotal)) ?> <?= e(t('وتقدر تكمل.')) ?></p>
    <?php endif; ?>
    <?php $blocked = $short || orders_paused(); ?>
    <a class="btn btn-main btn-block<?= $blocked ? ' is-disabled' : '' ?>" href="<?= e(r('checkout')) ?>"<?= $blocked ? ' aria-disabled="true"' : '' ?>><?= e(t('يلا نكمل')) ?></a>
    <p class="summary-note"><?= e(order_code_on() ? t('هنبعتلك كود على الموبايل تأكيد للطلب، والدفع كاش وانت بتستلم.') : t('الدفع كاش وانت بتستلم.')) ?></p>
  </aside>
</div>
<?php endif; ?>
