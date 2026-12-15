<?php /** @var string $tab @var array $errors */ ?>
<section class="page-head">
  <div class="page-head-in">
    <p class="auth-kicker"><?= e($tab === 'register' ? t('إنشاء حساب') : t('تسجيل الدخول')) ?></p>
    <h1><?= e($tab === 'register' ? t('انضم لعيلة بدر الدين') : t('أهلاً بعودتك')) ?></h1>
    <p><?= e($tab === 'register' ? t('حساب واحد وطلباتك كلها قدامك.') : t('سجّل دخولك علشان تتابع طلباتك.')) ?></p>
  </div>
</section>

<div class="auth">
  <div class="auth-card">
    <div class="auth-tabs" role="tablist">
      <a role="tab" aria-selected="<?= $tab === 'login' ? 'true' : 'false' ?>" href="<?= e(r('login')) ?>"><?= e(t('تسجيل الدخول')) ?></a>
      <a role="tab" aria-selected="<?= $tab === 'register' ? 'true' : 'false' ?>" href="<?= e(r('login', ['tab' => 'register'])) ?>"><?= e(t('إنشاء حساب')) ?></a>
    </div>

    <?php if ($tab === 'register'): ?>
      <form method="post" action="<?= e(r('register')) ?>" autocomplete="on">
        <?= csrf_field() ?>
        <div class="field">
          <label for="name"><?= e(t('الاسم بالكامل')) ?></label>
          <input id="name" name="name" required maxlength="60" value="<?= e(old('name')) ?>" autocomplete="name">
          <?php if (isset($errors['name'])): ?><p class="field-error"><?= e($errors['name']) ?></p><?php endif; ?>
        </div>
        <div class="field">
          <label for="phone"><?= e(t('رقم الموبايل')) ?></label>
          <input id="phone" name="phone" required inputmode="tel" maxlength="20" placeholder="01012345678" value="<?= e(old('phone')) ?>" autocomplete="tel">
          <?php if (isset($errors['phone'])): ?><p class="field-error"><?= e($errors['phone']) ?></p><?php endif; ?>
        </div>
        <div class="field">
          <label for="email"><?= e(t('البريد الإلكتروني')) ?> <span class="opt"><?= e(t('(اختياري)')) ?></span></label>
          <input id="email" name="email" type="email" maxlength="80" value="<?= e(old('email')) ?>" autocomplete="email"
                 aria-describedby="email-why">
          <p class="hint hint-warm" id="email-why"><?= e(t('بس هتخسر أي أكواد خصم بتنزل لو مكتبتوش.')) ?></p>
          <?php if (isset($errors['email'])): ?><p class="field-error"><?= e($errors['email']) ?></p><?php endif; ?>
        </div>
        <div class="field">
          <label for="password"><?= e(t('كلمة المرور')) ?></label>
          <input id="password" name="password" type="password" required minlength="6" maxlength="100" autocomplete="new-password">
          <?php if (isset($errors['password'])): ?><p class="field-error"><?= e($errors['password']) ?></p><?php endif; ?>
        </div>
        <div class="field">
          <label for="password_confirm"><?= e(t('تأكيد كلمة المرور')) ?></label>
          <input id="password_confirm" name="password_confirm" type="password" required minlength="6" maxlength="100" autocomplete="new-password">
          <?php if (isset($errors['confirm'])): ?><p class="field-error"><?= e($errors['confirm']) ?></p><?php endif; ?>
        </div>
        <label class="agree">
          <input type="checkbox" name="terms" value="1" required>
          <span><?= e(t('أوافق على')) ?> <a href="<?= e(r('terms')) ?>"><?= e(t('الشروط')) ?></a> <?= e(t('و')) ?><a href="<?= e(r('privacy')) ?>"><?= e(t('سياسة الخصوصية')) ?></a></span>
        </label>
        <?php if (isset($errors['terms'])): ?><p class="field-error"><?= e($errors['terms']) ?></p><?php endif; ?>
        <button class="btn btn-main btn-block"><?= e(t('إنشاء حساب')) ?></button>
        <p class="auth-switch"><?= e(t('عندك حساب؟')) ?> <a href="<?= e(r('login')) ?>"><?= e(t('سجّل دخولك')) ?></a></p>
      </form>
    <?php else: ?>
      <form method="post" action="<?= e(r('login.submit')) ?>" autocomplete="on">
        <?= csrf_field() ?>
        <div class="field">
          <label for="identifier"><?= e(t('رقم الموبايل أو البريد الإلكتروني')) ?></label>
          <input id="identifier" name="identifier" required maxlength="80" value="<?= e(old('identifier')) ?>" autocomplete="username" autofocus>
        </div>
        <div class="field">
          <label for="password"><?= e(t('كلمة المرور')) ?></label>
          <input id="password" name="password" type="password" required maxlength="100" autocomplete="current-password">
        </div>
        <p class="auth-forgot"><a href="<?= e(r('forgot')) ?>"><?= e(t('نسيت كلمة المرور؟')) ?></a></p>
        <button class="btn btn-main btn-block"><?= e(t('تسجيل الدخول')) ?></button>
        <p class="auth-switch"><?= e(t('لسه معندكش حساب؟')) ?> <a href="<?= e(r('login', ['tab' => 'register'])) ?>"><?= e(t('اعمل حساب')) ?></a></p>
      </form>
    <?php endif; ?>
  </div>
</div>
