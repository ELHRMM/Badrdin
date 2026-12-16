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
  <div class="pdp-art<?= $img === null ? ' pdp-art-mark' : '' ?>">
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
    <p class="pdp-rate"><?= e(money_l((int) $product['price'])) ?> <span><?= e(unit_suffix_l($product)) ?></span></p>

    <?php if ($out): ?>
      <p class="buy-out">
        <?= e(is_en()
            ? 'Sold out in ' . tr_branch(current_branch()) . ' right now. Switch shops from the bar above, or leave us your number and we will tell you the moment it is back.'
            : 'خلص من فرع ' . tr_branch(current_branch()) . ' دلوقتي. بدّل الفرع من فوق، أو سيبلنا رقمك وأول ما يرجع هنبعتلك.') ?>
      </p>
      <form class="alert-form" method="post" action="<?= e(r_raw('stock.alert')) ?>">
        <?= csrf_field() ?>
        <input type="hidden" name="product_id" value="<?= (int) $product['id'] ?>">
        <label for="alert-phone"><?= e(is_en() ? 'Tell me when it is back' : 'قولّي أول ما يرجع') ?></label>
        <div class="alert-row">
          <input id="alert-phone" type="tel" name="phone" inputmode="tel" autocomplete="tel"
                 placeholder="01xxxxxxxxx" maxlength="20" required
                 value="<?= e(customer()['phone'] ?? '') ?>">
          <button class="btn btn-ghost" type="submit"><?= e(is_en() ? 'Notify me' : 'نبّهني') ?></button>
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
            <p class="grind-note"><?= e(t('بنطحنه وقت ما نجهّز طلبك — مش قبلها، عشان يفضل بريحته.')) ?></p>
          </fieldset>
        <?php endif; ?>

        <div class="buy-total">
          <span><?= e(t('الإجمالي')) ?></span>
          <b data-total><?= e(money_l(price_for($product, default_qty($product)))) ?></b>
        </div>
        <button class="btn btn-main btn-block"><?= e(t('حطّه في السلة')) ?></button>
      </form>
      <?php if (!needs_grind($product)): ?>
        <p class="pdp-hint"><?= e(t('بنجهّز طلبك في نفس اليوم، ولو عايز حاجة مخصوص اكتبهالنا في ملاحظات الطلب.')) ?></p>
      <?php endif; ?>
    <?php endif; ?>
  </div>
</article>

<?php if ($related !== []): ?>
<section class="section">
  <div class="section-head"><h2><?= e(t('كمان من نفس القسم')) ?></h2></div>
  <div class="shelf">
    <?php foreach ($related as $p): ?>
      <?php require __DIR__ . '/partials/product_tile.php'; ?>
    <?php endforeach; ?>
  </div>
</section>
<?php endif; ?>
