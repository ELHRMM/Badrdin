<?php /** @var string $stage @var array $pending @var string $channel */ ?>
<section class="page-head">
  <div class="page-head-in">
    <p class="auth-kicker"><?= e(t('نسيت كلمة المرور')) ?></p>
    <h1><?= e(t('هنرجّعلك حسابك')) ?></h1>
    <p><?= e(t('هنبعتلك كود على الإيميل، وبعدها تعمل كلمة مرور جديدة.')) ?></p>
  </div>
</section>

<div class="auth">
  <div class="auth-card">
    <?php if ($stage === 'code'): ?>
      <form method="post" action="<?= e(r('forgot.verify')) ?>">
        <?= csrf_field() ?>
        <h2><?= e(t('اكتب الكود')) ?></h2>
        <?php if (($pending['where'] ?? '') !== ''): ?>
          <p class="hint"><?= e(t('بعتنا الكود على')) ?> <b dir="ltr"><?= e((string) $pending['where']) ?></b></p>
        <?php endif; ?>
        <?php if ($channel === 'log' && ($pending['where'] ?? '') === ''): ?>
          <p class="hint"><?= e(t('وضع التجربة شغّال: الكود بيتسجّل في «سجل الرسائل» بلوحة الإدارة.')) ?></p>
        <?php endif; ?>
        <label class="sr-only" for="code"><?= e(t('الكود')) ?></label>
        <input id="code" name="code" class="otp-input" inputmode="numeric" autocomplete="one-time-code" pattern="[0-9]{6}" maxlength="6" required autofocus>
        <button class="btn btn-main btn-block"><?= e(t('تأكيد')) ?></button>
      </form>
    <?php elseif ($stage === 'reset'): ?>
      <form method="post" action="<?= e(r('forgot.reset')) ?>">
        <?= csrf_field() ?>
        <h2><?= e(t('كلمة مرور جديدة')) ?></h2>
        <div class="field">
          <label for="password"><?= e(t('كلمة المرور')) ?></label>
          <input id="password" name="password" type="password" required minlength="6" maxlength="100" autocomplete="new-password" autofocus>
        </div>
        <div class="field">
          <label for="password_confirm"><?= e(t('تأكيد كلمة المرور')) ?></label>
          <input id="password_confirm" name="password_confirm" type="password" required minlength="6" maxlength="100" autocomplete="new-password">
        </div>
        <button class="btn btn-main btn-block"><?= e(t('احفظ وادخل')) ?></button>
      </form>
    <?php else: ?>
      <form method="post" action="<?= e(r('forgot.start')) ?>">
        <?= csrf_field() ?>
        <div class="field">
          <label for="identifier"><?= e(t('رقم الموبايل أو البريد الإلكتروني')) ?></label>
          <input id="identifier" name="identifier" required maxlength="80" autocomplete="username" autofocus>
        </div>
        <button class="btn btn-main btn-block"><?= e(t('ابعتلي الكود')) ?></button>
        <p class="auth-switch"><a href="<?= e(r('login')) ?>"><?= e(t('رجوع لتسجيل الدخول')) ?></a></p>
      </form>
    <?php endif; ?>
  </div>
</div>
