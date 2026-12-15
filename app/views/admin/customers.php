<?php
/** @var array $rows @var int $total @var int $pages @var int $page @var array $filters @var array $stats */
$qs = static fn (array $extra = []): array => array_filter(array_merge([
    'q'      => $filters['q'],
    'has'    => $filters['has'],
    'sort'   => $filters['sort'],
    'branch' => $filters['branch'],
], $extra), static fn ($v) => $v !== '' && $v !== 0);
?>

<div class="cust-stats">
  <div class="stat"><b><?= (int) $stats['all'] ?></b><span>كل العملاء</span></div>
  <div class="stat"><b><?= (int) $stats['emails'] ?></b><span>عندهم إيميل</span></div>
  <div class="stat"><b><?= (int) $stats['account'] ?></b><span>عاملين حساب</span></div>
  <div class="stat"><b><?= (int) $stats['new30'] ?></b><span>جداد آخر ٣٠ يوم</span></div>
</div>

<form class="filters-bar" method="get" action="<?= e(r('admin.customers')) ?>">
  <input type="hidden" name="r" value="admin.customers">
  <label class="sr-only" for="q">بحث</label>
  <input id="q" name="q" type="search" value="<?= e($filters['q']) ?>" placeholder="اسم أو موبايل أو إيميل" maxlength="60">

  <label class="sr-only" for="has">فلتر</label>
  <select id="has" name="has">
    <option value="">الكل</option>
    <option value="email"<?= $filters['has'] === 'email' ? ' selected' : '' ?>>اللي عندهم إيميل</option>
    <option value="account"<?= $filters['has'] === 'account' ? ' selected' : '' ?>>اللي عاملين حساب</option>
    <option value="orders"<?= $filters['has'] === 'orders' ? ' selected' : '' ?>>اللي طلبوا قبل كده</option>
  </select>

  <label class="sr-only" for="sort">الترتيب</label>
  <select id="sort" name="sort">
    <option value="new"<?= $filters['sort'] === 'new' ? ' selected' : '' ?>>الأحدث</option>
    <option value="spend"<?= $filters['sort'] === 'spend' ? ' selected' : '' ?>>الأكتر شراء</option>
    <option value="count"<?= $filters['sort'] === 'count' ? ' selected' : '' ?>>الأكتر طلبات</option>
    <option value="name"<?= $filters['sort'] === 'name' ? ' selected' : '' ?>>بالاسم</option>
  </select>

  <?php if (sees_all_branches()): ?>
    <label class="sr-only" for="branch">الفرع</label>
    <select id="branch" name="branch">
      <option value="0">كل الفروع</option>
      <?php foreach (branches() as $id => $b): ?>
        <option value="<?= (int) $id ?>"<?= (int) $filters['branch'] === (int) $id ? ' selected' : '' ?>><?= e($b['name']) ?></option>
      <?php endforeach; ?>
    </select>
  <?php endif; ?>

  <button class="btn btn-small">عرض</button>
  <a class="btn btn-small btn-ghost" href="<?= e(r('admin.export', $qs())) ?>">⬇ نزّل Excel/CSV</a>
</form>

<p class="muted">التصدير بينزّل نفس اللي ظاهر قدامك بالفلاتر دي — <b><?= (int) $total ?></b> عميل. الملف فيه الموبايل بالكود الدولي كمان، وده اللي فيسبوك وجوجل بيطلبوه في حملات Custom Audience.</p>

<?php if ($rows === []): ?>
  <p class="muted">مفيش عملاء بالفلاتر دي.</p>
<?php else: ?>
<table class="table">
  <thead>
    <tr>
      <th>العميل</th>
      <th>الموبايل</th>
      <th>الإيميل</th>
      <th>طلبات</th>
      <th>هدايا</th>
      <th>إجمالي شرائه</th>
      <th>آخر طلب</th>
      <th>المكان</th>
      <th>مسجّل من</th>
    </tr>
  </thead>
  <tbody>
    <?php foreach ($rows as $c): ?>
      <tr>
        <td>
          <?= e((string) ($c['name'] ?? '—')) ?>
          <?php if (!empty($c['password_hash'])): ?><span class="tag-acc" title="عنده حساب على الموقع">حساب</span><?php endif; ?>
        </td>
        <td dir="ltr"><a href="tel:<?= e((string) $c['phone']) ?>"><?= e((string) $c['phone']) ?></a></td>
        <td dir="ltr" class="muted"><?= e((string) ($c['email'] ?? '—')) ?></td>
        <td><?= (int) $c['orders_done'] ?></td>
        <td>
          <?php if ((int) ($c['rewards'] ?? 0) > 0): ?>
            <a class="gift-count" href="<?= e(r('admin.gifts')) ?>">🎁 <?= (int) $c['rewards'] ?></a>
          <?php else: ?>
            <span class="muted">—</span>
          <?php endif; ?>
        </td>
        <td><?= e(money((int) $c['spent'])) ?></td>
        <td class="muted"><?= !empty($c['last_order']) ? e(ar_date((int) $c['last_order'])) : '—' ?></td>
        <td>
          <?php if ($c['lat'] !== null && $c['lng'] !== null): ?>
            <a class="pin-link" href="<?= e(map_link((float) $c['lat'], (float) $c['lng'])) ?>"
               target="_blank" rel="noopener nofollow" title="افتح على الخرايط">📍 الخريطة</a>
          <?php else: ?>
            <span class="muted">—</span>
          <?php endif; ?>
        </td>
        <td class="muted"><?= !empty($c['created_at']) ? e(ar_date((int) $c['created_at'])) : '—' ?></td>
      </tr>
    <?php endforeach; ?>
  </tbody>
</table>

<?php if ($pages > 1): ?>
<nav class="pager" aria-label="صفحات">
  <?php for ($i = 1; $i <= $pages; $i++): ?>
    <a href="<?= e(r('admin.customers', $qs(['page' => $i]))) ?>"<?= $i === $page ? ' aria-current="page"' : '' ?>><?= $i ?></a>
  <?php endfor; ?>
</nav>
<?php endif; ?>
<?php endif; ?>
