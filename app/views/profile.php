<?php /** @var array $me */ ?>
<section class="page-head">
  <div class="page-head-in">
    <h1><?= e(t('حسابي')) ?></h1>
    <p><?= e(t('البيانات دي بتتحط لوحدها في الطلب الجاي.')) ?></p>
  </div>
</section>

<form class="panel panel-narrow" method="post" action="<?= e(r('profile')) ?>">
  <?= csrf_field() ?>
  <div class="field">
    <label for="name"><?= e(t('اسمك')) ?></label>
    <input id="name" name="name" maxlength="60" value="<?= e($me['name'] ?? '') ?>" autocomplete="name">
  </div>
  <div class="field">
    <label for="address"><?= e(t('عنوانك')) ?></label>
    <textarea id="address" name="address" rows="3" maxlength="300" placeholder="<?= e(t('المنطقة والشارع ورقم العمارة والدور')) ?>"><?= e($me['address'] ?? '') ?></textarea>
  </div>
  <div class="field">
    <label for="email"><?= e(t('البريد الإلكتروني')) ?> <span class="opt"><?= e(t('اختياري')) ?></span></label>
    <input id="email" name="email" type="email" maxlength="80" value="<?= e($me['email'] ?? '') ?>" autocomplete="email">
  </div>
  <div class="field">
    <label><?= e(t('رقم الموبايل')) ?></label>
    <p class="hint"><?= e(t('الرقم')) ?> <?= e($me['phone']) ?> <?= e(t('هو مفتاح حسابك، مابيتغيّرش من هنا.')) ?></p>
  </div>

  <h2><?= e(t('غيّر كلمة المرور')) ?> <span class="opt"><?= e(t('سيبها فاضية لو مش عايز تغيّرها')) ?></span></h2>
  <div class="field">
    <label for="current"><?= e(t('كلمة المرور الحالية')) ?></label>
    <input id="current" name="current" type="password" maxlength="100" autocomplete="current-password">
  </div>
  <div class="field">
    <label for="password"><?= e(t('كلمة المرور الجديدة')) ?></label>
    <input id="password" name="password" type="password" minlength="6" maxlength="100" autocomplete="new-password">
  </div>
  <div class="field">
    <label for="password_confirm"><?= e(t('تأكيد كلمة المرور')) ?></label>
    <input id="password_confirm" name="password_confirm" type="password" minlength="6" maxlength="100" autocomplete="new-password">
  </div>
  <button class="btn btn-main btn-block"><?= e(t('احفظ')) ?></button>
</form>
