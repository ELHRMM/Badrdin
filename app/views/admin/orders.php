<?php /** @var array $orders @var int $total @var int $page @var int $per @var array $filters */
$pages = max(1, (int) ceil($total / $per));
?>
<div class="ping" data-ping data-last-id="<?= (int) ($orders[0]['id'] ?? 0) ?>"
     data-ping-url="<?= e(r('admin.ping', array_filter(['branch' => (int) $filters['branch']]))) ?>">
  <span class="ping-dot" aria-hidden="true"></span>
  <span>طلبات جديدة مستنية: <b data-ping-count>—</b></span>
  <button type="button" class="btn btn-small" data-ping-toggle aria-pressed="false">فعّل التنبيه الصوتي</button>
  <span class="ping-note">سيب الصفحة دي مفتوحة في الفرع، هتصوّت أول ما يدخل طلب.</span>
</div>

<div class="block-head">
  <?php if (sees_all_branches()): ?>
    <nav class="tabs" aria-label="الفرع">
      <a href="<?= e(r('admin.orders')) ?>"<?= (int) $filters['branch'] === 0 ? ' aria-current="page"' : '' ?>>الفرعين</a>
      <?php foreach (branches() as $bid => $bb): ?>
        <a href="<?= e(r('admin.orders', ['branch' => $bid])) ?>"<?= (int) $filters['branch'] === (int) $bid ? ' aria-current="page"' : '' ?>><?= e($bb['name']) ?></a>
      <?php endforeach; ?>
    </nav>
  <?php else: ?>
    <span class="tabs-static">فرع <?= e(branch_name(user_branch())) ?></span>
  <?php endif; ?>
  <span class="muted"><?= (int) $total ?> طلب</span>
</div>

<form class="filters-bar" method="get" action="<?= e(url('index.php')) ?>">
  <input type="hidden" name="r" value="admin.orders">
  <label class="sr-only" for="fq">بحث</label>
  <input id="fq" name="q" type="search" value="<?= e($filters['q']) ?>" placeholder="رقم طلب، اسم، موبايل">
  <label class="sr-only" for="fs">الحالة</label>
  <select id="fs" name="status">
    <option value="">كل الحالات</option>
    <?php foreach (order_statuses() as $key => $label): ?>
      <option value="<?= e($key) ?>"<?= $filters['status'] === $key ? ' selected' : '' ?>><?= e($label) ?></option>
    <?php endforeach; ?>
  </select>
  <?php if (sees_all_branches()): ?>
    <label class="sr-only" for="fb">الفرع</label>
    <select id="fb" name="branch">
      <option value="0">الفرعين</option>
      <?php foreach (branches() as $id => $b): ?>
        <option value="<?= (int) $id ?>"<?= (int) $filters['branch'] === (int) $id ? ' selected' : '' ?>><?= e($b['name']) ?></option>
      <?php endforeach; ?>
    </select>
  <?php endif; ?>
  <button class="btn btn-small">عرض</button>
</form>

<?php if ($orders === []): ?>
  <p class="muted">مفيش طلبات بالفلاتر دي.</p>
<?php else: ?>
<table class="table">
  <thead><tr><th>الطلب</th><th>العميل</th><th>الاستلام</th><th>الفرع</th><th>الإجمالي</th><th>الحالة</th><th>الوقت</th><?= sees_all_branches() ? '<th><span class="sr-only">مسح</span></th>' : '' ?></tr></thead>
  <tbody>
    <?php foreach ($orders as $o): ?>
      <tr>
        <td><a href="<?= e(r('admin.order', ['id' => (int) $o['id']])) ?>"><?= e($o['ref']) ?></a></td>
        <td><?= e($o['customer']) ?><br><span class="muted"><?= e($o['phone']) ?></span></td>
        <td><?= e(fulfilment_label((string) $o['fulfilment'])) ?></td>
        <td><?= e(branch_name((int) $o['branch'])) ?></td>
        <td><?= e(money((int) $o['total'])) ?></td>
        <td><span class="pill pill-<?= e($o['status']) ?>"><?= e(status_label((string) $o['status'])) ?></span></td>
        <td class="muted"><?= e(ar_date((int) $o['created_at'])) ?></td>
        <?php if (sees_all_branches()): ?>
          <td class="cell-del">
            <form method="post" action="<?= e(r('admin.order.delete')) ?>"
                  data-confirm="تمسح الطلب <?= e((string) $o['ref']) ?> نهائي؟ مفيش رجوع بعد كده.">
              <?= csrf_field() ?>
              <input type="hidden" name="id" value="<?= (int) $o['id'] ?>">
              <button class="btn-del" title="امسح الطلب" aria-label="امسح الطلب <?= e((string) $o['ref']) ?>">🗑</button>
            </form>
          </td>
        <?php endif; ?>
      </tr>
    <?php endforeach; ?>
  </tbody>
</table>

<?php if ($pages > 1): ?>
<nav class="pager" aria-label="صفحات">
  <?php for ($i = 1; $i <= $pages; $i++): ?>
    <a href="<?= e(r('admin.orders', array_filter(['page' => $i, 'status' => $filters['status'], 'branch' => $filters['branch'], 'q' => $filters['q']]))) ?>"<?= $i === $page ? ' aria-current="page"' : '' ?>><?= $i ?></a>
  <?php endfor; ?>
</nav>
<?php endif; ?>
<?php endif; ?>
