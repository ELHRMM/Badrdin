<?php /** @var array $rows */ ?>
<p class="muted">
  الـOWNER بيشوف كل حاجة ويعدّل في الموقع. مستخدم الفرع بيشوف طلبات فرعه وإحصائياته بس،
  ومش بيقدر يفتح الإعدادات ولا سجل الرسائل ولا بيانات الفرع التاني.
</p>

<table class="table">
  <thead><tr><th>المستخدم</th><th>الاسم</th><th>الصلاحية</th><th>الفرع</th><th>آخر دخول</th><th></th></tr></thead>
  <tbody>
    <?php foreach ($rows as $row): ?>
      <tr<?= (int) $row['active'] === 0 ? ' class="is-off"' : '' ?>>
        <td><b dir="ltr"><?= e($row['username']) ?></b></td>
        <td><?= e($row['name']) ?></td>
        <td><?= $row['role'] === 'owner' ? 'OWNER' : 'مدير فرع' ?></td>
        <td><?= (int) $row['branch'] > 0 ? e(branch_name((int) $row['branch'])) : 'كل الفروع' ?></td>
        <td class="muted"><?= $row['last_login'] ? e(ar_date((int) $row['last_login'])) : '—' ?></td>
        <td>
          <?php if ($row['role'] !== 'owner'): ?>
            <form method="post" action="<?= e(r('admin.user.flip')) ?>" class="inline">
              <?= csrf_field() ?>
              <input type="hidden" name="id" value="<?= (int) $row['id'] ?>">
              <button class="btn btn-quiet btn-small"><?= (int) $row['active'] === 1 ? 'اقفل' : 'افتح' ?></button>
            </form>
          <?php endif; ?>
        </td>
      </tr>
    <?php endforeach; ?>
  </tbody>
</table>

<section class="setting-group">
  <h2>زوّد مستخدم فرع</h2>
  <form method="post" action="<?= e(r('admin.user.save')) ?>" class="grid-form">
    <?= csrf_field() ?>
    <div class="field">
      <label for="u-username">اسم المستخدم <span class="muted">(لاتيني)</span></label>
      <input id="u-username" name="username" dir="ltr" required maxlength="32" placeholder="tagamo3">
    </div>
    <div class="field">
      <label for="u-name">الاسم اللي يظهر</label>
      <input id="u-name" name="name" maxlength="60" placeholder="مدير فرع التجمع">
    </div>
    <div class="field">
      <label for="u-branch">الفرع</label>
      <select id="u-branch" name="branch">
        <?php foreach (branches() as $id => $b): ?>
          <option value="<?= (int) $id ?>"><?= e($b['name']) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="field">
      <label for="u-pass">كلمة المرور <span class="muted">(10 حروف على الأقل)</span></label>
      <input id="u-pass" name="password" type="text" dir="ltr" required minlength="10" autocomplete="new-password">
    </div>
    <div class="switches">
      <label><input type="checkbox" name="active" value="1" checked> الحساب شغّال</label>
    </div>
    <div class="form-actions">
      <button class="btn btn-main">احفظ المستخدم</button>
    </div>
  </form>
</section>
