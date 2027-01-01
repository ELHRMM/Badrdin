<?php
/** بطاقة منتج على الرف. @var array $p */
$img  = product_card_image($p);
$out  = (int) $p['grams'] <= 0;
$inCart = (int) (cart_raw()[(int) $p['id']] ?? 0);
// صور المحمصة (العلب) بتملى المربع، وصور المنتجات المغلفة والأكياس بتبان كاملة
$fit  = image_fit($p);
$href = r('product', ['slug' => $p['slug']]);

// سادة ومحوج: بطاقة واحدة، وتحتها اختيار. كل اختيار ليه سعره وزراره
$tileP    = $p;
$variants = isset($p['spiced']) ? [$p, $p['spiced']] : [$p];
$GLOBALS['tile_no'] = ($GLOBALS['tile_no'] ?? 0) + 1;
$vName = 'v' . $GLOBALS['tile_no'];

// رابط العودة بعد الإضافة: نبنيه من الراوت الحالي بدل ما نعكس مدخلات المستخدم
$backRoute = preg_replace('/[^a-z.]/', '', (string) ($_GET['r'] ?? 'home')) ?: 'home';
$backArgs  = [];
if (isset($_GET['c'])) {
    $backArgs['c'] = clean_text((string) $_GET['c'], 40);
}
if (isset($_GET['q'])) {
    $backArgs['q'] = clean_text((string) $_GET['q'], 40);
}
$back = r_raw($backRoute, $backArgs);
?>
<article class="tile <?= $fit ?><?= $out ? ' tile-out' : '' ?>">
  <a class="tile-art" href="<?= e($href) ?>" aria-label="<?= e(tr_name($p)) ?>">
    <?php if ($img !== null): ?>
      <img src="<?= e($img) ?>" alt="" loading="lazy" width="560" height="887">
    <?php else: ?>
      <span class="tile-mark" aria-hidden="true"><?= e(product_mark(tr_name($p))) ?></span>
    <?php endif; ?>
    <?php if (!empty($p['sale_percent'])): ?>
      <span class="tile-sale"><?= e(is_en() ? '-' . (int) $p['sale_percent'] . '%' : 'خصم ' . (int) $p['sale_percent'] . '٪') ?></span>
    <?php endif; ?>
  </a>
  <div class="tile-body">
    <h3><a href="<?= e($href) ?>"><?= e(pair_name($p)) ?></a></h3>
    <?php if (count($variants) > 1): ?>
      <?php foreach ($variants as $vi => $v): ?><input class="v-in" type="radio" name="<?= $vName ?>" id="<?= $vName . '-' . $vi ?>"<?= $vi === (cart_raw()[(int) $variants[1]['id']] ?? 0 ? 1 : 0) ? ' checked' : '' ?>><?php endforeach; ?>
      <div class="v-seg" role="group" aria-label="<?= e(t('سادة ولا محوج')) ?>"><label for="<?= $vName ?>-0"><?= e(t('سادة')) ?></label><label for="<?= $vName ?>-1"><?= e(t('محوج')) ?></label></div>
    <?php endif; ?>
    <?php foreach ($variants as $vi => $p): $out = (int) $p['grams'] <= 0; $inCart = (int) (cart_raw()[(int) $p['id']] ?? 0); ?>
    <?php if (count($variants) > 1): ?><div class="v-pane"><?php endif; ?>
    <p class="tile-rate<?= !empty($p['price_before']) ? ' on-sale' : '' ?><?= $inCart > 0 ? ' is-qty' : '' ?>"><b data-amt="<?= e(money_short_l((int) $p['price'])) ?>"><?= e($inCart > 0 ? money_short_l(price_for($p, $inCart)) : money_short_l((int) $p['price'])) ?></b> <span data-per="<?= e(unit_suffix_l($p)) ?>"><?= e($inCart > 0 ? qty_label_l($p, $inCart) : unit_suffix_l($p)) ?></span><?php if (!empty($p['price_before'])): ?> <s class="was"><?= e(money_short_l((int) $p['price_before'])) ?></s><?php endif; ?></p>
    <?php if ($out): ?>
      <p class="tile-note"><?= e(t('خلص من')) ?> <?= e(tr_branch(current_branch())) ?></p>
    <?php else: ?>
      <?php
      // الأوزان المتاحة للعداد: الكمية، شكلها، وسعرها
      $opts = [];
      foreach (weight_options_l($p) as $g => $label) {
          if ($g <= (int) $p['grams']) {
              $opts[] = [(int) $g, qty_label_l($p, (int) $g), money_short_l(price_for($p, (int) $g))];
          }
      }
      ?>
      <form class="tile-buy<?= $inCart > 0 ? ' is-on' : '' ?>" method="post" action="<?= e(r('cart.add')) ?>"
            data-step="<?= e((string) json_encode($opts, JSON_UNESCAPED_UNICODE)) ?>" data-id="<?= (int) $p['id'] ?>" data-qty="<?= $inCart ?>"
            data-update="<?= e(r('cart.update')) ?>">
        <?= csrf_field() ?>
        <input type="hidden" name="product_id" value="<?= (int) $p['id'] ?>">
        <input type="hidden" name="back" value="<?= e($back) ?>">
        <input type="hidden" name="qty" value="<?= default_qty($p) ?>">
        <button class="btn-add" aria-label="<?= e(t('إضافة') . ' ' . tr_name($p)) ?>"><i class="i-plus" aria-hidden="true"></i><?= e(t('إضافة')) ?></button>
        <div class="stepper">
          <button type="button" data-d="1" aria-label="<?= e(t('زود')) ?>"><i class="i-plus" aria-hidden="true"></i></button>
          <output><?= $inCart > 0 ? e(qty_label_l($p, $inCart)) : '' ?></output>
          <button type="button" data-d="-1" aria-label="<?= e(t('قلل')) ?>"><i class="i-minus" aria-hidden="true"></i></button>
        </div>
      </form>
    <?php endif; ?>
    <?php if (count($variants) > 1): ?></div><?php endif; ?>
    <?php endforeach; $p = $tileP; ?>
  </div>
</article>
