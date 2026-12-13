<?php
/** فروعنا على الخريطة — تصميم داكن بنمط أرابيسك ودبابيس. */
$current = current_branch();
?>
<section class="map-sec" id="branches" aria-labelledby="branches-h">
  <div class="map-grid" aria-hidden="true">
    <span class="map-road map-road-1"></span>
    <span class="map-road map-road-2"></span>
    <span class="map-road map-road-3"></span>
  </div>

  <div class="map-in">
    <header class="map-head">
      <p class="map-eyebrow"><?= e(t('فرعين في القاهرة')) ?></p>
      <h2 id="branches-h"><?= e(t('إحنا قريبين منك')) ?></h2>
      <p class="map-lead"><?= e(t('اختار الفرع اللي جنبك، وطلبك هيروح له على طول ويتجهّز منه.')) ?></p>
    </header>

    <div class="map-cards">
      <?php foreach (branches() as $id => $b): $info = branch_info((int) $id); ?>
        <article class="map-card<?= $id === $current ? ' is-on' : '' ?>">
          <span class="map-pin" aria-hidden="true"><i></i></span>
          <h3><?= e(tr_branch((int) $id)) ?></h3>
          <p class="map-address"><?= e($info['area']) ?></p>
          <dl class="map-facts">
            <div><dt><?= e(t('المواعيد')) ?></dt><dd><?= e(is_en() ? hours_text_l() : hours_short()) ?></dd></div>
            <div><dt><?= e(t('التوصيل')) ?></dt><dd><?= e(money_short_l(setting_int('delivery_fee_' . $id, 3000))) ?></dd></div>
          </dl>
          <div class="map-actions">
            <?php if ($info['map'] !== ''): ?>
              <a class="btn btn-ghost btn-small" href="<?= e($info['map']) ?>" rel="noopener nofollow"><?= e(t('افتحه على الخرايط')) ?></a>
            <?php endif; ?>
            <?php if ($id !== $current): ?>
              <form method="post" action="<?= e(r('branch.set')) ?>">
                <?= csrf_field() ?>
                <input type="hidden" name="branch" value="<?= (int) $id ?>">
                <input type="hidden" name="back" value="<?= e(r_raw('shop')) ?>">
                <button class="btn btn-main btn-small"><?= e(t('اطلب من هنا')) ?></button>
              </form>
            <?php else: ?>
              <span class="map-current"><?= e(t('الفرع اللي بتطلب منه دلوقتي')) ?></span>
            <?php endif; ?>
          </div>
        </article>
      <?php endforeach; ?>
    </div>
  </div>
</section>
