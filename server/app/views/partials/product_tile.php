<?php
/** بطاقة منتج على الرف. @var array $p */
$img  = product_image($p);
$out  = (int) $p['grams'] <= 0;
$href = r('product', ['slug' => $p['slug']]);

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
<article class="tile<?= $out ? ' tile-out' : '' ?>">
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
    <h3><a href="<?= e($href) ?>"><?= e(tr_name($p)) ?></a></h3>
    <p class="tile-rate<?= !empty($p['price_before']) ? ' on-sale' : '' ?>"><?= e(money_short_l((int) $p['price'])) ?> <span><?= e(unit_suffix_l($p)) ?></span> <?php if (!empty($p['price_before'])): ?><s class="was"><?= e(money_short_l((int) $p['price_before'])) ?></s><?php endif; ?></p>
    <?php if ($out): ?>
      <p class="tile-note"><?= e(t('خلص من')) ?> <?= e(tr_branch(current_branch())) ?></p>
    <?php else: ?>
      <form class="tile-buy" method="post" action="<?= e(r('cart.add')) ?>">
        <?= csrf_field() ?>
        <input type="hidden" name="product_id" value="<?= (int) $p['id'] ?>">
        <input type="hidden" name="back" value="<?= e($back) ?>">
        <label class="sr-only" for="q-<?= (int) $p['id'] ?>"><?= e(t('الكمية')) ?></label>
        <select id="q-<?= (int) $p['id'] ?>" name="qty">
          <?php $defaultQty = default_qty($p); foreach (weight_options_l($p) as $g => $label): ?>
            <?php if ($g <= (int) $p['grams']): ?>
              <?php /* في رف الأقسام (٣ جنب بعض) الخانة ضيقة، فبنكتفي بالوزن — السعر فوق */ ?>
              <option value="<?= (int) $g ?>"<?= (int) $g === $defaultQty ? ' selected' : '' ?>><?= e($label) ?><?= empty($compact) ? ' — ' . e(money_short_l(price_for($p, (int) $g))) : '' ?></option>
            <?php endif; ?>
          <?php endforeach; ?>
        </select>
        <button class="btn btn-small btn-add" data-added="<?= e(t('اتضاف')) ?>"><?= e(t('إضافة')) ?></button>
      </form>
    <?php endif; ?>
  </div>
</article>
