<?php
/** @var array $product @var array $related */
$img = product_image($product);
$out = (int) $product['grams'] <= 0;
?>
<nav class="crumbs" aria-label="<?= e(t('مسار الصفحة')) ?>">
  <a href="<?= e(r('home')) ?>"><?= e(t('الرئيسية')) ?></a>
  <a href="<?= e(r('shop', ['c' => $product['category_slug']])) ?>"><?= e(is_en() && !empty($product['category_name_en']) ? $product['category_name_en'] : $product['category_name']) ?></a>
  <span aria-current="page"><?= e($product['name']) ?></span>
</nav>

<article class="pdp">
  <?php $fit = image_fit($product); ?>
  <div class="pdp-art <?= $fit ?><?= $img === null ? ' pdp-art-mark' : '' ?>">
    <?php if ($img !== null): ?>
      <img src="<?= e($img) ?>" alt="<?= e(tr_name($product)) ?>" width="560" height="887">
    <?php else: ?>
      <span class="tile-mark" aria-hidden="true"><?= e(product_mark(tr_name($product))) ?></span>
    <?php endif; ?>
  </div>

  <div class="pdp-body">
    <p class="pdp-cat"><?= e(is_en() && !empty($product['category_name_en']) ? $product['category_name_en'] : $product['category_name']) ?></p>
    <h1><?= e(tr_name($product)) ?></h1>
    <?php if (!empty($product['blurb'])): ?>
      <p class="pdp-blurb"><?= e(tr_blurb($product)) ?></p>
    <?php endif; ?>
    <?php if (!empty($product['sale_percent'])): ?><p class="sale-badge"><?= e(is_en() ? (int) $product['sale_percent'] . '% off' : 'خصم ' . (int) $product['sale_percent'] . '٪') ?></p><?php endif; ?>
    <?php if (!empty($pair)): ?>
      <nav class="v-seg pdp-v" aria-label="<?= e(t('سادة ولا محوج')) ?>">
        <?php foreach ($pair as $vi => $v): ?><a href="<?= e(r('product', ['slug' => $v['slug']])) ?>"<?= (int) $v['id'] === (int) $product['id'] ? ' aria-current="true"' : '' ?>><?= e($vi === 0 ? t('سادة') : t('محوج')) ?></a><?php endforeach; ?>
      </nav>
    <?php endif; ?>
    <p class="pdp-rate<?= !empty($product['price_before']) ? ' on-sale' : '' ?>"><?= e(money_short_l((int) $product['price'])) ?> <span><?= e(unit_suffix_l($product)) ?></span> <?php if (!empty($product['price_before'])): ?><s class="was"><?= e(money_short_l((int) $product['price_before'])) ?></s><?php endif; ?></p>

    <?php if ($out): ?>
      <p class="buy-out">
        <?= e(is_en()
            ? 'Sold out in ' . tr_branch(current_branch()) . ' right now. Switch shops from the bar above, or leave us your number and we will tell you the moment it is back.'
            : 'خلص من فرع ' . tr_branch(current_branch()) . ' دلوقتي. بدل الفرع من فوق، أو سيبلنا رقمك وأول ما يرجع هنبعتلك.') ?>
      </p>
      <form class="alert-form" method="post" action="<?= e(r_raw('stock.alert')) ?>">
        <?= csrf_field() ?>
        <input type="hidden" name="product_id" value="<?= (int) $product['id'] ?>">
        <label for="alert-phone"><?= e(is_en() ? 'Tell me when it is back' : 'قولي أول ما يرجع') ?></label>
        <div class="alert-row">
          <input id="alert-phone" type="tel" name="phone" inputmode="tel" autocomplete="tel"
                 placeholder="01xxxxxxxxx" maxlength="20" required
                 value="<?= e(customer()['phone'] ?? '') ?>">
          <button class="btn btn-ghost" type="submit"><?= e(is_en() ? 'Notify me' : 'نبهني') ?></button>
        </div>
        <p class="alert-note"><?= e(is_en() ? 'One message only, about this product. No ads.' : 'رسالة واحدة بس عن المنتج ده. مفيش إعلانات.') ?></p>
      </form>
    <?php else: ?>
      <form class="pdp-buy" method="post" action="<?= e(r('cart.add')) ?>">
        <?= csrf_field() ?>
        <input type="hidden" name="product_id" value="<?= (int) $product['id'] ?>">
        <input type="hidden" name="back" value="<?= e(r_raw('product', ['slug' => $product['slug']])) ?>">
        <fieldset>
          <legend><?= e(t('عايز قد إيه؟')) ?></legend>
          <div class="qty" role="radiogroup">
            <?php $defaultQty = default_qty($product); foreach (weight_options_l($product) as $g => $label): ?>
              <label class="qty-pill">
                <input type="radio" name="qty" value="<?= (int) $g ?>" data-amount="<?= (int) price_for($product, (int) $g) ?>"<?= (int) $g === $defaultQty ? ' checked' : '' ?><?= $g > (int) $product['grams'] ? ' disabled' : '' ?>>
                <span><?= e($label) ?></span>
              </label>
            <?php endforeach; ?>
          </div>
        </fieldset>
        <?php if (needs_grind($product)): $picked = grind_for((int) $product['id']) ?? grind_default(); ?>
          <fieldset class="grind-set">
            <legend><?= e(t('تحبه مطحون إزاي؟')) ?></legend>
            <div class="grind" role="radiogroup">
              <?php foreach (grind_options() as $slug => $label): ?>
                <label class="grind-pill">
                  <input type="radio" name="grind" value="<?= e($slug) ?>"<?= $slug === $picked ? ' checked' : '' ?>>
                  <span><?= e($label) ?></span>
                </label>
              <?php endforeach; ?>
            </div>
            <p class="grind-note"><?= e(t('بنطحنه وقت ما نجهز طلبك — مش قبلها، عشان يفضل بريحته.')) ?></p>
          </fieldset>
        <?php endif; ?>

        <button class="btn btn-main btn-block btn-price"><span data-label data-added="<?= e(t('اتضاف')) ?>"><?= e(t('إضافة للسلة')) ?></span><b data-total><?= e(money_short_l(price_for($product, default_qty($product)))) ?></b></button>
      </form>
      <?php if (sub_on()): $meSub = customer(); $sd = sub_discount(); ?>
        <details class="sub-box">
          <summary>🔁 <?= e(t('اشترك ويوصلك لوحده', 'Subscribe & get it on repeat')) ?><?= $sd > 0 ? ' — ' . e(t('وفر', 'save')) . ' ' . $sd . '%' : '' ?></summary>
          <?php if ($meSub === null): ?>
            <p class="hint"><?= e(t('اختار كل قد إيه يوصلك والطلب بيتعمل لوحده، وتقدر توقفه أو تأجله في أي وقت.', 'Pick how often and the order is placed for you. Pause or skip anytime.')) ?></p>
            <a class="btn btn-block" href="<?= e(r('login')) ?>"><?= e(t('ادخل حسابك علشان تشترك', 'Sign in to subscribe')) ?></a>
          <?php else: ?>
            <form method="post" action="<?= e(r('sub.create')) ?>">
              <?= csrf_field() ?>
              <input type="hidden" name="product_id" value="<?= (int) $product['id'] ?>">
              <div class="field">
                <label for="sub-grams"><?= e(t('الوزن', 'Size')) ?></label>
                <select id="sub-grams" name="grams">
                  <?php foreach (weight_options_l($product) as $g => $label): ?>
                    <option value="<?= (int) $g ?>"<?= (int) $g === default_qty($product) ? ' selected' : '' ?>><?= e($label) ?> — <?= e(money_short_l(price_for($product, (int) $g))) ?></option>
                  <?php endforeach; ?>
                </select>
              </div>
              <?php if (needs_grind($product)): ?>
                <div class="field">
                  <label for="sub-grind"><?= e(t('الطحن', 'Grind')) ?></label>
                  <select id="sub-grind" name="grind">
                    <?php foreach (grind_options() as $slug => $label): ?>
                      <option value="<?= e($slug) ?>"<?= $slug === grind_default() ? ' selected' : '' ?>><?= e($label) ?></option>
                    <?php endforeach; ?>
                  </select>
                </div>
              <?php endif; ?>
              <div class="field">
                <label for="sub-every"><?= e(t('يوصلك', 'Every')) ?></label>
                <select id="sub-every" name="every_days">
                  <?php foreach (sub_intervals() as $d => $label): ?>
                    <option value="<?= (int) $d ?>"<?= $d === 21 ? ' selected' : '' ?>><?= e($label) ?></option>
                  <?php endforeach; ?>
                </select>
              </div>
              <div class="field">
                <label for="sub-start"><?= e(t('أول طلب', 'First order')) ?></label>
                <select id="sub-start" name="start_in_days">
                  <option value="1"><?= e(t('بكرة', 'Tomorrow')) ?></option>
                  <option value="3"><?= e(t('بعد ٣ أيام', 'In 3 days')) ?></option>
                  <option value="7"><?= e(t('بعد أسبوع', 'In a week')) ?></option>
                  <option value="14"><?= e(t('بعد أسبوعين', 'In 2 weeks')) ?></option>
                </select>
              </div>
              <div class="choice-row">
                <label class="check"><input type="radio" name="fulfilment" value="delivery" checked> <span><?= e(t('توصيل', 'Delivery')) ?></span></label>
                <label class="check"><input type="radio" name="fulfilment" value="pickup"> <span><?= e(t('استلام من الفرع', 'Pick up at the shop')) ?></span></label>
              </div>
              <div class="field">
                <label for="sub-address"><?= e(t('عنوان التوصيل', 'Delivery address')) ?></label>
                <textarea id="sub-address" name="address" rows="2" maxlength="300" placeholder="<?= e(t('المنطقة والشارع ورقم العمارة والدور')) ?>"><?= e((string) ($meSub['address'] ?? '')) ?></textarea>
              </div>
              <button class="btn btn-block"><?= e(t('اشترك', 'Subscribe')) ?></button>
              <p class="hint"><?= e(t('هيوصلك إشعار قبل كل طلب بيوم. الدفع كاش وانت بتستلم، وتقدر توقف أو تأجل من «حسابي».', 'You get a reminder a day before each order. Cash on delivery; pause or skip from your account.')) ?></p>
            </form>
          <?php endif; ?>
        </details>
      <?php endif; ?>
      <?php if (!needs_grind($product)): ?>
        <p class="pdp-hint"><?= e(t('بنجهز طلبك في نفس اليوم، ولو عايز حاجة مخصوص اكتبهالنا في ملاحظات الطلب.')) ?></p>
      <?php endif; ?>
    <?php endif; ?>
  </div>
</article>

<?php if ($related !== []): ?>
<section class="section">
  <div class="section-head"><h2><?= e(t('كمان من نفس القسم')) ?></h2></div>
  <div class="rail">
    <?php foreach ($related as $p): ?>
      <?php require __DIR__ . '/partials/product_tile.php'; ?>
    <?php endforeach; ?>
  </div>
</section>
<?php endif; ?>
