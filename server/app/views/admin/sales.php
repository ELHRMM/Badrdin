<?php /** @var array $sales @var array $cats @var ?array $edit */
$catNames = array_column($cats, 'name', 'id');
$e = $edit ?? null;
$eCats = $e ? sale_ids((string) $e['categories']) : [];
$eBr   = $e ? sale_ids((string) $e['branches']) : [];
$live  = array_column(sales_live(), 'id');
?>
<p class="muted">الخصم بينزل على سعر المنتج نفسه، والعميل بيشوف السعر القديم متشطّب جنبه في الموقع والتطبيق. لو أكتر من خصم بيطبّق على نفس المنتج، بياخد الأعلى بس (مابيتجمعوش). أكواد الخصم بتشتغل فوقه عادي.</p>

<?php if ($sales !== []): ?>
<table class="table">
  <thead><tr><th>الاسم</th><th>الخصم</th><th>على إيه</th><th>المدة</th><th>الحالة</th><th></th></tr></thead>
  <tbody>
    <?php foreach ($sales as $s): $on = in_array($s['id'], $live, false); ?>
      <tr>
        <td><b><?= e($s['name']) ?></b></td>
        <td><?= (int) $s['percent'] ?>٪</td>
        <td><?= e(sale_scope_text($s, $catNames)) ?></td>
        <td class="muted">
          <?php if (!empty($s['starts_at']) || !empty($s['ends_at'])): ?>
            <?= !empty($s['starts_at']) ? e(date('Y-m-d', (int) $s['starts_at'])) : '—' ?> → <?= !empty($s['ends_at']) ? e(date('Y-m-d', (int) $s['ends_at'])) : '—' ?>
          <?php else: ?>مفتوح<?php endif; ?>
        </td>
        <td><?= $on ? '<b class="ok-text">شغّال دلوقتي</b>' : ((int) $s['active'] === 1 ? 'مستني ميعاده / خلص' : 'متوقف') ?></td>
        <td class="actions">
          <a class="btn btn-quiet btn-small" href="<?= e(r('admin.sales', ['edit' => (int) $s['id']])) ?>">تعديل</a>
          <form method="post" action="<?= e(r('admin.sale.flip')) ?>" class="inline-form">
            <?= csrf_field() ?>
            <input type="hidden" name="id" value="<?= (int) $s['id'] ?>">
            <button class="btn btn-quiet btn-small"><?= (int) $s['active'] === 1 ? 'أوقفه' : 'شغّله' ?></button>
          </form>
          <form method="post" action="<?= e(r('admin.sale.del')) ?>" class="inline-form" data-confirm="تمسح خصم «<?= e($s['name']) ?>»؟ الأسعار هترجع زي ما كانت.">
            <?= csrf_field() ?>
            <input type="hidden" name="id" value="<?= (int) $s['id'] ?>">
            <button class="btn-del" title="امسح الخصم" aria-label="امسح خصم <?= e($s['name']) ?>">🗑</button>
          </form>
        </td>
      </tr>
    <?php endforeach; ?>
  </tbody>
</table>
<?php else: ?>
  <p class="muted">مفيش خصومات لسه.</p>
<?php endif; ?>

<form class="block form-wide" method="post" action="<?= e(r('admin.sale.save')) ?>">
  <?= csrf_field() ?>
  <input type="hidden" name="id" value="<?= (int) ($e['id'] ?? 0) ?>">
  <h2><?= $e ? 'تعديل الخصم' : 'خصم جديد' ?></h2>
  <div class="grid-2">
    <div class="field">
      <label for="sname">اسم الخصم <span class="opt">بيظهر لك هنا بس</span></label>
      <input id="sname" name="name" required maxlength="60" placeholder="عروض رمضان" value="<?= e((string) ($e['name'] ?? '')) ?>">
    </div>
    <div class="field">
      <label for="spercent">نسبة الخصم ٪</label>
      <input id="spercent" class="num" name="percent" type="number" min="1" max="90" required placeholder="10" value="<?= e((string) ($e['percent'] ?? '')) ?>">
    </div>
  </div>

  <fieldset class="field">
    <legend>يطبّق على</legend>
    <label class="choice-inline"><input type="radio" name="scope" value="all"<?= ($e['scope'] ?? 'all') === 'all' ? ' checked' : '' ?>> الموقع كله</label>
    <label class="choice-inline"><input type="radio" name="scope" value="cats"<?= ($e['scope'] ?? '') === 'cats' ? ' checked' : '' ?>> أقسام معيّنة بس</label>
    <div class="cat-picks">
      <p class="muted">لو اخترت «أقسام معيّنة»: علّم على الأقسام اللي عليها الخصم، والباقي مش هيتخصم.</p>
      <?php foreach ($cats as $c): ?>
        <label class="choice-inline"><input type="checkbox" name="cats[]" value="<?= (int) $c['id'] ?>"<?= in_array((int) $c['id'], $eCats, true) ? ' checked' : '' ?>> <?= e($c['name']) ?></label>
      <?php endforeach; ?>
    </div>
  </fieldset>

  <fieldset class="field">
    <legend>الفرع</legend>
    <label class="choice-inline"><input type="radio" name="branch" value="0"<?= $eBr === [] ? ' checked' : '' ?>> الفرعين</label>
    <?php foreach (branches() as $bid => $bb): ?>
      <label class="choice-inline"><input type="radio" name="branch" value="<?= (int) $bid ?>"<?= $eBr === [(int) $bid] ? ' checked' : '' ?>> <?= e($bb['name']) ?> بس</label>
    <?php endforeach; ?>
  </fieldset>

  <div class="grid-2">
    <div class="field">
      <label for="sstart">يبدأ من <span class="opt">اختياري — فاضي = من دلوقتي</span></label>
      <input id="sstart" name="starts_at" type="date" value="<?= !empty($e['starts_at']) ? e(date('Y-m-d', (int) $e['starts_at'])) : '' ?>">
    </div>
    <div class="field">
      <label for="send">ينتهي في <span class="opt">اختياري — فاضي = لحد ما توقفه</span></label>
      <input id="send" name="ends_at" type="date" value="<?= !empty($e['ends_at']) ? e(date('Y-m-d', (int) $e['ends_at'])) : '' ?>">
    </div>
  </div>
  <button class="btn btn-main"><?= $e ? 'احفظ التعديل' : 'شغّل الخصم' ?></button>
  <?php if ($e): ?><a class="btn btn-quiet" href="<?= e(r('admin.sales')) ?>">إلغاء</a><?php endif; ?>
</form>
