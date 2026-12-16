<?php
/** @var array $rows @var int $total @var int $pages @var int $page @var array $filters @var array $stats @var int $need */
?>

<div class="cust-stats">
  <div class="stat"><b><?= (int) $stats['waiting'] ?></b><span>عملاء مستنيين هديتهم</span></div>
  <div class="stat"><b><?= (int) $stats['gifts'] ?></b><span>إجمالي الهدايا المستحقة</span></div>
  <div class="stat"><b><?= (int) $stats['given'] ?></b><span>هدايا اتسلّمت</span></div>
  <div class="stat"><b><?= (int) $stats['close'] ?></b><span>فاضلهم طلب واحد</span></div>
</div>

<form class="filters-bar" method="get" action="<?= e(r('admin.gifts')) ?>">
  <input type="hidden" name="r" value="admin.gifts">
  <label class="sr-only" for="q">بحث</label>
  <input id="q" name="q" type="search" value="<?= e($filters['q']) ?>" placeholder="اسم أو موبايل" maxlength="60">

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
</form>

<p class="muted">كل <b><?= (int) $need ?></b> طلبات بتدّي العميل هدية. لما تديله الهدية في الفرع دوس «تم التسليم» وهتتشال من رصيده.</p>

<?php if ($rows === []): ?>
  <p class="muted">مفيش حد مستحق هدية دلوقتي.</p>
<?php else: ?>
<table class="table">
  <thead>
    <tr><th>العميل</th><th>الموبايل</th><th>هدايا مستحقة</th><th>تقدّمه للهدية الجاية</th><th>طلبات</th><th>اتسلّم قبل كده</th><th></th></tr>
  </thead>
  <tbody>
    <?php foreach ($rows as $c): ?>
      <tr>
        <td><?= e((string) ($c['name'] ?? '—')) ?></td>
        <td dir="ltr"><a href="tel:<?= e((string) $c['phone']) ?>"><?= e((string) $c['phone']) ?></a></td>
        <td><span class="gift-count">🎁 <?= (int) $c['rewards'] ?></span></td>
        <td class="muted"><?= (int) $c['stamps'] ?> / <?= (int) $need ?></td>
        <td><?= (int) $c['orders_done'] ?></td>
        <td class="muted"><?= (int) ($c['rewards_given'] ?? 0) ?></td>
        <td class="gift-acts">
          <form method="post" action="<?= e(r('admin.gift')) ?>" class="inline-form"
                data-confirm="تأكيد تسليم هدية لـ<?= e((string) ($c['name'] ?: $c['phone'])) ?>؟">
            <?= csrf_field() ?>
            <input type="hidden" name="id" value="<?= (int) $c['id'] ?>">
            <input type="hidden" name="act" value="give">
            <button class="btn btn-small">تم التسليم</button>
          </form>
          <?php if (sees_all_branches()): ?>
            <form method="post" action="<?= e(r('admin.gift')) ?>" class="inline-form"
                  data-confirm="تلغي كل هدايا <?= e((string) ($c['name'] ?: $c['phone'])) ?> من غير تسليم؟">
              <?= csrf_field() ?>
              <input type="hidden" name="id" value="<?= (int) $c['id'] ?>">
              <input type="hidden" name="act" value="clear">
              <button class="btn-del" title="الغي الهدايا" aria-label="الغي الهدايا">🗑</button>
            </form>
          <?php endif; ?>
        </td>
      </tr>
    <?php endforeach; ?>
  </tbody>
</table>

<?php if ($pages > 1): ?>
<nav class="pager" aria-label="صفحات">
  <?php for ($i = 1; $i <= $pages; $i++): ?>
    <a href="<?= e(r('admin.gifts', array_filter(['q' => $filters['q'], 'branch' => $filters['branch'], 'page' => $i]))) ?>"<?= $i === $page ? ' aria-current="page"' : '' ?>><?= $i ?></a>
  <?php endfor; ?>
</nav>
<?php endif; ?>
<?php endif; ?>
