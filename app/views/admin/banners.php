<?php /** @var array $banners @var array $products @var array $categories */ ?>
<p class="muted">البانر بيظهر فوق في الصفحة الرئيسية وبيودّي على منتج أو قسم. الترتيب من الأسهم ▲▼، والبانرات بتلف لوحدها كل ٥ ثواني. تقدر تحط صورة من غير أي كلام عادي.</p>

<?php if ($banners !== []): ?>
<table class="table">
  <thead><tr><th>الصورة</th><th>العنوان</th><th>بيودّي على</th><th>الترتيب</th><th>الحالة</th><th></th></tr></thead>
  <tbody>
    <?php foreach ($banners as $i => $b): ?>
      <tr>
        <td class="bn-thumb">
          <?php $thumb = !empty($b['image']) ? product_image(['image' => $b['image']]) : null; ?>
          <?php if ($thumb !== null): ?>
            <img src="<?= e($thumb) ?>" alt="" width="72" height="40" loading="lazy">
          <?php else: ?>
            <span class="muted">—</span>
          <?php endif; ?>
        </td>
        <td>
          <?= $b['title'] !== '' ? e($b['title']) : '<span class="muted">صورة بس</span>' ?>
          <?php if (!empty($b['subtitle'])): ?><br><span class="muted"><?= e($b['subtitle']) ?></span><?php endif; ?>
        </td>
        <td class="muted"><?= e($b['target_type'] === 'category' ? 'قسم' : 'منتج') ?>: <?= e($b['target_slug'] ?? '—') ?></td>
        <td class="bn-move">
          <form method="post" action="<?= e(r('admin.banner.move')) ?>" class="inline-form">
            <?= csrf_field() ?>
            <input type="hidden" name="id" value="<?= (int) $b['id'] ?>">
            <input type="hidden" name="dir" value="up">
            <button class="btn-move"<?= $i === 0 ? ' disabled' : '' ?> title="فوق" aria-label="حرّك فوق">▲</button>
          </form>
          <form method="post" action="<?= e(r('admin.banner.move')) ?>" class="inline-form">
            <?= csrf_field() ?>
            <input type="hidden" name="id" value="<?= (int) $b['id'] ?>">
            <input type="hidden" name="dir" value="down">
            <button class="btn-move"<?= $i === count($banners) - 1 ? ' disabled' : '' ?> title="تحت" aria-label="حرّك تحت">▼</button>
          </form>
        </td>
        <td><?= (int) $b['active'] === 1 ? 'شغّال' : 'متوقف' ?></td>
        <td>
          <form method="post" action="<?= e(r('admin.banner.del')) ?>" class="inline-form">
            <?= csrf_field() ?>
            <input type="hidden" name="id" value="<?= (int) $b['id'] ?>">
            <button class="btn btn-quiet btn-small">حذف</button>
          </form>
        </td>
      </tr>
    <?php endforeach; ?>
  </tbody>
</table>
<?php else: ?>
  <p class="muted">مفيش بانرات لسه.</p>
<?php endif; ?>

<form class="block form-wide" method="post" action="<?= e(r('admin.banner.save')) ?>" enctype="multipart/form-data">
  <?= csrf_field() ?>
  <h2>بانر جديد</h2>
  <div class="grid-2">
    <div class="field">
      <label for="btitle">العنوان <span class="opt">اختياري</span></label>
      <input id="btitle" name="title" maxlength="80" placeholder="سيبه فاضي لو الصورة فيها الكلام">
    </div>
    <div class="field">
      <label for="bsub">سطر تحته <span class="opt">اختياري</span></label>
      <input id="bsub" name="subtitle" maxlength="120" placeholder="العرض ساري لحد آخر الشهر">
    </div>
    <div class="field">
      <label for="btype">بيودّي على</label>
      <select id="btype" name="target_type">
        <option value="product">منتج</option>
        <option value="category">قسم</option>
      </select>
    </div>
    <div class="field">
      <label for="bslug">المنتج أو القسم</label>
      <input id="bslug" name="target_slug" list="slug-list" maxlength="60" placeholder="lub-soury">
      <datalist id="slug-list">
        <?php foreach ($products as $p): ?><option value="<?= e($p['slug']) ?>"><?= e($p['name']) ?></option><?php endforeach; ?>
        <?php foreach ($categories as $c): ?><option value="<?= e($c['slug']) ?>"><?= e($c['name']) ?></option><?php endforeach; ?>
      </datalist>
    </div>
    <div class="field">
      <label for="bsort">الترتيب</label>
      <input id="bsort" class="num" type="number" min="0" max="99" name="sort" value="0">
    </div>
    <div class="field">
      <label for="bimg">صورة البانر <span class="opt">عرض ١٢٠٠ × ٤٠٠ تقريبًا</span></label>
      <input id="bimg" name="image" type="file" accept="image/jpeg,image/png,image/webp">
    </div>
  </div>
  <div class="switches">
    <label><input type="checkbox" name="active" value="1" checked> شغّال</label>
  </div>
  <button class="btn btn-main">احفظ البانر</button>
</form>
