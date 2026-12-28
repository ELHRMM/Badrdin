<?php
/** @var array $showcase @var array $categories @var array $featured @var array $banners @var int $branch */
$first = $showcase[0] ?? null;
?>
<?php if ($banners !== []): ?>
<section class="promo" aria-label="<?= e(t('عروض')) ?>" data-promo>
  <div class="promo-track" data-promo-track>
    <?php foreach ($banners as $i => $banner): ?>
      <a class="promo-slide<?= $banner['title'] === '' ? ' is-bare' : '' ?>" href="<?= e(banner_link($banner)) ?>" data-promo-slide
         aria-label="<?= e($banner['title'] !== '' ? $banner['title'] : t('عرض')) ?>">
        <?php if (!empty($banner['image'])):
            $src   = product_image(['image' => $banner['image']]) ?? '';
            $small = banner_small_src((string) $banner['image']);
        ?>
          <img src="<?= e($src) ?>" alt=""
               <?= $small !== null ? 'srcset="' . e($small) . ' 800w, ' . e($src) . ' 1600w" sizes="(max-width: 860px) 100vw, 1180px"' : '' ?>
               width="1600" height="700" decoding="async"
               loading="<?= $i === 0 ? 'eager' : 'lazy' ?>"
               fetchpriority="<?= $i === 0 ? 'high' : 'low' ?>">
        <?php endif; ?>
        <?php if ($banner['title'] !== ''): ?>
          <span class="promo-text">
            <b><?= e($banner['title']) ?></b>
            <?php if (!empty($banner['subtitle'])): ?><small><?= e($banner['subtitle']) ?></small><?php endif; ?>
            <em><?= e(t('اطلب دلوقتي')) ?></em>
          </span>
        <?php endif; ?>
      </a>
    <?php endforeach; ?>
  </div>
  <?php if (count($banners) > 1): ?>
    <div class="promo-dots" role="tablist" aria-label="<?= e(t('العروض')) ?>" data-promo-dots>
      <?php foreach ($banners as $i => $banner): ?>
        <button type="button" role="tab" class="promo-dot" data-go="<?= (int) $i ?>"
                aria-selected="<?= $i === 0 ? 'true' : 'false' ?>"
                aria-label="عرض <?= (int) $i + 1 ?> <?= e(t('من')) ?> <?= count($banners) ?>"></button>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</section>
<?php endif; ?>

<section class="show" id="show" data-pile="<?= e(url('assets/js/pile.js')) ?>" data-theme="<?= e($first['tone'] ?? 'syrian') ?>" aria-label="<?= e(t('أصناف اللب')) ?>">
  <canvas class="show-seeds" aria-hidden="true"></canvas>
  <div class="show-word" aria-hidden="true"><span data-word><?= e($first !== null ? str_replace(['لب ', 'Seeds', ' seeds'], '', tr_name($first)) : (is_en() ? 'Syrian' : 'سوري')) ?></span></div>

  <div class="show-in">
    <div class="show-copy">
      <h1><?= e(t('اللب اللي بتحبه')) ?></h1>
      <p class="show-lead"><?= e(t('لف الكيس بإيدك، واختار الوزن، والسعر بيتحسب قدامك.')) ?></p>
      <div class="show-actions">
        <a class="btn btn-main" href="<?= e(r('shop')) ?>"><?= e(t('شوف كل الأصناف')) ?></a>
      </div>
    </div>

    <div class="show-stage" data-stage>
      <div class="show-float">
        <div class="show-spin" data-spin>
          <div class="pouch">
            <img class="p-photo p-b2" src="<?= e(url('assets/img/' . ($first['image'] ?? 'pouch-syrian.webp'))) ?>" alt="" aria-hidden="true" width="560" height="887">
            <img class="p-photo p-b1" src="<?= e(url('assets/img/' . ($first['image'] ?? 'pouch-syrian.webp'))) ?>" alt="" aria-hidden="true" width="560" height="887">
            <img class="p-photo p-main" data-main src="<?= e(url('assets/img/' . ($first['image'] ?? 'pouch-syrian.webp'))) ?>" alt="<?= e($first !== null ? tr_name($first) : '') ?>" width="560" height="887">
          </div>
        </div>
      </div>
      <span class="p-shadow" aria-hidden="true"></span>
    </div>

    <div class="show-buy" data-buy>
      <?php foreach ($showcase as $i => $p): ?>
        <form class="show-form" method="post" action="<?= e(r('cart.add')) ?>" data-i="<?= (int) $i ?>"<?= $i === 0 ? '' : ' hidden' ?>>
          <?= csrf_field() ?>
          <input type="hidden" name="product_id" value="<?= (int) $p['id'] ?>">
          <input type="hidden" name="back" value="<?= e(r_raw('home')) ?>">
          <div class="buy-head">
            <h2><?= e(tr_name($p)) ?></h2>
            <span class="buy-rate"><?= e(money_short_l((int) $p['price'])) ?> <?= e(t('الكيلو')) ?> <?php if (!empty($p['price_before'])): ?><s class="was"><?= e(money_short_l((int) $p['price_before'])) ?></s><?php endif; ?></span>
          </div>
          <?php if ((int) $p['grams'] <= 0): ?>
            <p class="buy-out"><?= e(t('خلص من الفرع ده دلوقتي. جرب الفرع التاني من فوق.')) ?></p>
          <?php else: ?>
            <div class="qty" role="radiogroup" aria-label="<?= e(t('اختار الوزن')) ?>">
              <?php $defaultQty = default_qty($p); foreach (weight_options_l($p) as $g => $label):
                  $disabled = $g > (int) $p['grams']; ?>
                <label class="qty-pill">
                  <input type="radio" name="qty" value="<?= (int) $g ?>" data-amount="<?= (int) price_for($p, (int) $g) ?>"<?= (int) $g === $defaultQty ? ' checked' : '' ?><?= $disabled ? ' disabled' : '' ?>>
                  <span><?= e($label) ?></span>
                </label>
              <?php endforeach; ?>
            </div>
            <button class="btn btn-main btn-block btn-price"><span data-label data-added="<?= e(t('اتضاف')) ?>"><?= e(t('إضافة للسلة')) ?></span><b data-total><?= e(money_short_l((int) price_for($p, default_qty($p)))) ?></b></button>
          <?php endif; ?>
        </form>
      <?php endforeach; ?>
    </div>

    <div class="show-list" role="tablist" aria-label="<?= e(t('أنواع اللب')) ?>">
      <?php foreach ($showcase as $i => $p): ?>
        <button type="button" class="show-thumb" role="tab" aria-selected="<?= $i === 0 ? 'true' : 'false' ?>"
                data-i="<?= (int) $i ?>" data-tone="<?= e((string) $p['tone']) ?>"
                data-word="<?= e(str_replace('لب ', '', (string) $p['name'])) ?>"
                data-img="<?= e(url('assets/img/' . $p['image'])) ?>"
                data-alt="<?= e(tr_name($p)) ?>">
          <img src="<?= e(url('assets/img/' . $p['image'])) ?>" alt="" aria-hidden="true" width="560" height="887" loading="lazy">
          <span class="st-name"><?= e(tr_name($p)) ?></span>
        </button>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<section class="torn" id="torn" aria-label="<?= e(t('ليه بدر الدين')) ?>" data-t="<?= e((string) json_encode(is_en() ? ['Yesterday', 'Today', 'Roasted fresh', 'Over'] : ['إمبارح', 'النهارده', 'محمص طازة', 'خلص'], JSON_UNESCAPED_UNICODE)) ?>">
  <div class="torn-in">
    <div class="torn-copy">
      <h2><?= e(t('إمبارح خلص.')) ?></h2>
      <p><?= e(t('تحميص طازة..')) ?> <span><?= e(t('كل ساعتين!')) ?></span></p>
      <span class="torn-tip"><?= e(t('اقطع الورقة')) ?></span>
    </div>
    <button type="button" class="torn-cal" aria-label="<?= e(t('اقطع ورقة إمبارح')) ?>"><i></i><i></i><canvas></canvas></button>
  </div>
</section>
<script src="<?= e(url('assets/js/torn.js')) ?>" defer></script>

<section class="section best">
  <div class="section-head">
    <h2><?= e(t('الأكثر طلبًا')) ?></h2>
    <a class="more-link" href="<?= e(r('shop', ['c' => 'best'])) ?>"><?= e(t('شوف الكل')) ?></a>
  </div>
  <div class="rail">
    <?php foreach ($featured as $p): ?>
      <?php require __DIR__ . '/partials/product_tile.php'; ?>
    <?php endforeach; ?>
  </div>
</section>

<?php
/* كل الأقسام في مكان واحد: التبويب بيبدل المنتجات. من غير جافاسكريبت التبويب لينك عادي للقسم. */
$openCat = 0;
foreach ($shelves as $i => $shelf) {
    if ($shelf['cat']['slug'] !== 'lub') { $openCat = $i; break; }   // اللب ليه واجهته فوق، فبنفتح على اللي بعده
}
?>
<?php if ($shelves !== []): ?>
<section class="section all-cats" id="cats" data-cats>
  <h2><?= e(t('كل الأقسام')) ?></h2>
  <div class="cat-tabs" role="tablist" aria-label="<?= e(t('كل الأقسام')) ?>">
    <?php foreach ($shelves as $i => $shelf): $cat = $shelf['cat']; ?>
      <a role="tab" id="ct-<?= e($cat['slug']) ?>" aria-controls="cp-<?= e($cat['slug']) ?>" aria-selected="<?= $i === $openCat ? 'true' : 'false' ?>"
         href="<?= e(r('shop', ['c' => $cat['slug']])) ?>"><?= e(tr_name($cat)) ?></a>
    <?php endforeach; ?>
  </div>
  <?php foreach ($shelves as $i => $shelf): $cat = $shelf['cat']; ?>
    <div class="cat-panel" role="tabpanel" id="cp-<?= e($cat['slug']) ?>" aria-labelledby="ct-<?= e($cat['slug']) ?>"<?= $i === $openCat ? '' : ' hidden' ?>>
      <div class="cat-grid">
        <?php foreach ($shelf['items'] as $p): ?>
          <?php require __DIR__ . '/partials/product_tile.php'; ?>
        <?php endforeach; ?>
      </div>
      <a class="btn btn-ghost btn-block cat-all" href="<?= e(r('shop', ['c' => $cat['slug']])) ?>"><?= e(t('شوف كل')) ?> <?= e(tr_name($cat)) ?> (<?= (int) $shelf['total'] ?>)</a>
    </div>
  <?php endforeach; ?>
</section>
<?php endif; ?>

<?php require __DIR__ . '/partials/branches_map.php'; ?>
<?php require __DIR__ . '/partials/delivery_cta.php'; ?>
<?php require __DIR__ . '/partials/roast.php'; ?>
