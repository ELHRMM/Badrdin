<?php /** @var bool $has_user */ ?>
<section class="login">
  <div class="login-card">
    <span class="brand-mark" aria-hidden="true">بد</span>
    <h1>لوحة محمصة بدر الدين</h1>
    <?php if (!$has_user): ?>
      <p class="login-setup">مفيش حساب إدارة لسه. ضيف <code>ADMIN_USER</code> و<code>ADMIN_PASSWORD</code> في ملف <code>.env</code> (الباسورد ١٢ حرف على الأقل) وحدّث الصفحة.</p>
    <?php else: ?>
      <form method="post" action="<?= e(r('admin.login')) ?>">
        <?= csrf_field() ?>
        <div class="field">
          <label for="username">اسم المستخدم</label>
          <input id="username" name="username" required maxlength="40" autocomplete="username" autofocus>
        </div>
        <div class="field">
          <label for="password">الباسورد</label>
          <input id="password" name="password" type="password" required maxlength="200" autocomplete="current-password">
        </div>
        <button class="btn btn-main btn-block">دخول</button>
      </form>
    <?php endif; ?>
    <a class="login-back" href="<?= e(r('home')) ?>">رجوع للموقع</a>
  </div>
</section>
