<?php
/** مش قادر تطلع؟ هنجيلك — تطبيقات التوصيل قريبًا. */
$branchName = tr_branch(current_branch());
?>
<section class="cta" aria-labelledby="cta-h">
  <div class="cta-in">
    <div class="cta-copy">
      <h2 id="cta-h"><?= e(t('مش قادر تطلع؟ هنجيلك')) ?></h2>
      <p><?= e(t('اطلب من الموقع على طول، أو من تطبيقات التوصيل أول ما نخلص تعاقد معاهم.')) ?></p>
    </div>
    <div class="cta-apps">
      <a class="btn btn-main" href="<?= e(r('shop')) ?>"><?= e(t('اطلب من الموقع')) ?></a>
      <span class="app-btn" aria-disabled="true">
        <?= e(is_en() ? 'Talabat' : 'طلبات') ?> — <?= e($branchName) ?>
        <small><?= e(t('قريبًا')) ?></small>
      </span>
      <span class="app-btn" aria-disabled="true">
        <?= e(is_en() ? 'Instashop' : 'انستاشوب') ?> — <?= e($branchName) ?>
        <small><?= e(t('قريبًا')) ?></small>
      </span>
    </div>
  </div>
</section>
