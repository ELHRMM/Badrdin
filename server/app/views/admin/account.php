<?php /** @var array $user */ ?>
<div class="two-col">
  <form class="block form-wide" method="post" action="<?= e(r('admin.account')) ?>">
    <?= csrf_field() ?>
    <h2>غيّر الباسورد</h2>
    <div class="field">
      <label for="current">الباسورد الحالي</label>
      <input id="current" name="current" type="password" required autocomplete="current-password" maxlength="200">
    </div>
    <div class="field">
      <label for="new">الباسورد الجديد <span class="opt">١٢ حرف على الأقل، حروف وأرقام</span></label>
      <input id="new" name="new" type="password" required autocomplete="new-password" minlength="12" maxlength="200">
    </div>
    <button class="btn btn-main">احفظ</button>
  </form>

  <aside class="block">
    <h2>بيانات الحساب</h2>
    <dl class="facts">
      <div><dt>اسم المستخدم</dt><dd><?= e($user['username']) ?></dd></div>
      <div><dt>الصلاحية</dt><dd><?= $user['role'] === 'owner' ? 'OWNER' : e('مدير فرع ' . branch_name((int) ($user['branch'] ?? 0))) ?></dd></div>
      <div><dt>آخر دخول</dt><dd><?= $user['last_login'] ? e(ar_date((int) $user['last_login'])) : '—' ?></dd></div>
    </dl>
    <p class="muted">الجلسة بتنتهي لوحدها بعد ساعتين من غير نشاط.</p>
  </aside>
</div>
