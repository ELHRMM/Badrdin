<?php /** @var array $banners @var array $products @var array $categories */ ?>
<p class="muted">البانر بيظهر فوق في الصفحة الرئيسية، وبيودّي على منتج أو قسم فعلي. أول بانر هو اللي بيبان الأول.</p>

<?php if ($banners !== []): ?>
<table class="table">
  <thead><tr><th>العنوان</th><th>بيودّي على</th><th>الترتيب</th><th>الحالة</th><th></th></tr></thead>
  <tbody>
    <?php foreach ($banners as $b): ?>
      <tr>
        <td><?= e($b['title']) ?><?php if (!empty($b['subtitle'])): ?><br><span class="muted"><?= e($b['subtitle']) ?></span><?php endif; ?></td>
        <td class="muted"><?= e($b['target_type'] === 'category' ? 'قسم' : 'منتج') ?>: <?= e($b['target_slug'] ?? '—') ?></td>
        <td><?= (int) $b['sort'] ?></td>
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
      <label for="btitle">العنوان</label>
      <input id="btitle" name="title" required maxlength="80" placeholder="عرض اللب: ٢ كيلو بسعر واحد">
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
