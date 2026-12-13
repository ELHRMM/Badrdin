<?php /** صبّ اللبن بإيدك — محاكاة سوائل بـ C/WebAssembly، آخر حاجة في الصفحة. */ ?>
<section class="latte" id="latte" aria-labelledby="latte-h" data-wasm="<?= e(url('assets/wasm/fluid.wasm')) ?>">
  <div class="cup-wrap">
    <span class="saucer" aria-hidden="true"></span>
    <span class="handle" aria-hidden="true"></span>
    <div class="cup">
      <canvas width="420" height="420" aria-label="<?= e(t('فنجان قهوة تقدر ترسم عليه باللبن')) ?>"></canvas>
    </div>
  </div>

  <div class="latte-copy">
    <p class="show-eyebrow"><?= e(t('ارسم على قهوتك')) ?></p>
    <h2 id="latte-h"><?= e(t('صبّ اللبن بإيدك')) ?></h2>
    <p><?= e(t('اسحب بصباعك على الفنجان واللبن هيتحرك زي السوائل الحقيقية. أو سيب الباريستا يصبّلك ورقة شجر.')) ?></p>
    <div class="latte-actions">
      <button type="button" class="btn btn-main" data-pour><?= e(t('صبّ ورقة شجر')) ?></button>
      <button type="button" class="btn btn-ghost" data-clear><?= e(t('فنجان جديد')) ?></button>
    </div>
    <p class="latte-note"><?= e(t('دي معادلات Navier–Stokes الحقيقية، مكتوبة بلغة C وشغّالة جوه متصفحك بـWebAssembly.')) ?></p>
  </div>
</section>
