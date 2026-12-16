<?php /** @var string $phone @var string $channel */ ?>
<section class="page-head">
  <div class="page-head-in">
    <p class="auth-kicker"><?= e(t('خطوة أخيرة')) ?></p>
    <h1><?= e(t('أكّد رقمك')) ?></h1>
    <p><?= e(t('الرقم')) ?> <?= e($phone) ?> <?= e(t('عليه طلبات قبل كده، فبنتأكد إنه رقمك قبل ما نربط الحساب.')) ?></p>
  </div>
</section>

<div class="auth">
  <div class="auth-card">
    <?php if ($channel === 'log'): ?>
      <p class="hint"><?= e(t('وضع التجربة شغّال: الكود بيتسجّل في «سجل الرسائل» بلوحة الإدارة.')) ?></p>
    <?php endif; ?>
    <form method="post" action="<?= e(r('claim.verify')) ?>">
      <?= csrf_field() ?>
      <label class="sr-only" for="code"><?= e(t('الكود')) ?></label>
      <input id="code" name="code" class="otp-input" inputmode="numeric" autocomplete="one-time-code" pattern="[0-9]{6}" maxlength="6" required autofocus>
      <button class="btn btn-main btn-block"><?= e(t('أكّد وافتح حسابي')) ?></button>
    </form>
    <form class="resend" method="post" action="<?= e(r('claim.resend')) ?>">
      <?= csrf_field() ?>
      <button class="btn btn-quiet"><?= e(t('مجاش؟ ابعته تاني')) ?></button>
    </form>
  </div>
</div>
