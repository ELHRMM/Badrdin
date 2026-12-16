<?php /** @var int $code @var string $title @var string $message */ ?>
<section class="done">
  <p class="done-kicker"><?= (int) $code ?></p>
  <h1><?= e($title) ?></h1>
  <?php if ($message !== ''): ?><p class="done-line"><?= e($message) ?></p><?php endif; ?>
  <div class="done-actions">
    <a class="btn btn-main" href="<?= e(r('home')) ?>"><?= e(t('الرئيسية')) ?></a>
    <a class="btn btn-ghost" href="<?= e(r('shop')) ?>"><?= e(t('كل الأصناف')) ?></a>
  </div>
</section>
