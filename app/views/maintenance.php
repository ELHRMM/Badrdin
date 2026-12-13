<?php /** @var string $message */ ?>
<section class="maint">
  <span class="brand-mark" aria-hidden="true">بد</span>
  <h1>بنظبّط الموقع</h1>
  <p><?= $message !== '' ? e($message) : 'إحنا بنعمل تحديث صغير ونرجع على طول. تقدر تعدّي على الفرع في أي وقت من ١٠ الصبح لـ ١٢ بالليل.' ?></p>
  <div class="maint-branches">
    <?php foreach (branches() as $id => $b): $info = branch_info((int) $id); ?>
      <div class="maint-branch">
        <b>فرع <?= e($b['name']) ?></b>
        <span><?= e($info['area']) ?></span>
        <?php if ($info['map'] !== ''): ?>
          <a href="<?= e($info['map']) ?>" rel="noopener nofollow"><?= e(t('افتحه على الخرايط')) ?></a>
        <?php endif; ?>
      </div>
    <?php endforeach; ?>
  </div>
</section>
