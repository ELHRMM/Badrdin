<?php /** @var ?array $product @var array $stock @var array $categories */ ?>
<form class="block form-wide" method="post" action="<?= e(r('admin.product.save')) ?>" enctype="multipart/form-data">
  <?= csrf_field() ?>
  <input type="hidden" name="id" value="<?= (int) ($product['id'] ?? 0) ?>">

  <div class="grid-2">
    <div class="field">
      <label for="name">اسم المنتج</label>
      <input id="name" name="name" required maxlength="60" value="<?= e($product['name'] ?? '') ?>">
    </div>
    <div class="field">
      <label for="name_en">الاسم بالإنجليزي <span class="muted">(اختياري — بيظهر لو الزائر فتح الموقع English)</span></label>
      <input id="name_en" name="name_en" maxlength="60" dir="ltr" value="<?= e($product['name_en'] ?? '') ?>">
    </div>
    <div class="field">
      <label for="slug">الاسم في الرابط <span class="opt">حروف إنجليزية</span></label>
      <input id="slug" name="slug" maxlength="60" value="<?= e($product['slug'] ?? '') ?>" placeholder="lub-soury">
    </div>
    <div class="field">
      <label for="category_id">القسم</label>
      <select id="category_id" name="category_id">
        <?php foreach ($categories as $c): ?>
          <option value="<?= (int) $c['id'] ?>"<?= (int) ($product['category_id'] ?? 0) === (int) $c['id'] ? ' selected' : '' ?>><?= e($c['name']) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="field">
      <label for="unit">طريقة البيع</label>
      <select id="unit" name="unit">
        <option value="kg"<?= ($product['unit'] ?? 'kg') === 'kg' ? ' selected' : '' ?>>بالوزن (سعر الكيلو)</option>
        <option value="piece"<?= ($product['unit'] ?? '') === 'piece' ? ' selected' : '' ?>>بالعلبة (سعر العلبة)</option>
      </select>
    </div>
  </div>

  <div class="field">
    <label for="blurb">وصف قصير</label>
    <textarea id="blurb" name="blurb" rows="2" maxlength="300"><?= e($product['blurb'] ?? '') ?></textarea>
  </div>
  <div class="field">
    <label for="blurb_en">الوصف بالإنجليزي <span class="muted">(اختياري)</span></label>
    <textarea id="blurb_en" name="blurb_en" rows="2" maxlength="300" dir="ltr"><?= e($product['blurb_en'] ?? '') ?></textarea>
  </div>

  <div class="field">
    <label for="image">صورة المنتج <span class="opt">JPG أو PNG أو WEBP، أقل من ٣ ميجا</span></label>
    <input id="image" name="image" type="file" accept="image/jpeg,image/png,image/webp">
    <?php if (!empty($product['image'])): ?>
      <p class="muted">فيه صورة محفوظة. ارفع صورة جديدة لو عايز تبدّلها.</p>
    <?php endif; ?>
  </div>

  <fieldset class="prices">
    <legend>السعر والمتاح في كل فرع</legend>
    <?php foreach (branches() as $id => $b): ?>
      <div class="grid-2">
        <div class="field">
          <label for="price-<?= (int) $id ?>">سعر <?= e($b['name']) ?> (بالجنيه)</label>
          <input id="price-<?= (int) $id ?>" class="num" type="number" step="0.01" min="0" name="price[<?= (int) $id ?>]" value="<?= e(number_format(((int) ($stock[$id]['price'] ?? 0)) / 100, 2, '.', '')) ?>">
        </div>
        <div class="field">
          <label for="grams-<?= (int) $id ?>">المتاح في <?= e($b['name']) ?></label>
          <input id="grams-<?= (int) $id ?>" class="num" type="number" step="1" min="0" name="grams[<?= (int) $id ?>]" value="<?= (int) ($stock[$id]['grams'] ?? 0) ?>">
        </div>
      </div>
    <?php endforeach; ?>
  </fieldset>

  <div class="switches">
    <label><input type="checkbox" name="featured" value="1"<?= (int) ($product['featured'] ?? 0) === 1 ? ' checked' : '' ?>> يظهر في «اختيارات البيت»</label>
    <label><input type="checkbox" name="active" value="1"<?= (int) ($product['active'] ?? 1) === 1 ? ' checked' : '' ?>> معروض في الموقع</label>
    <label><input type="checkbox" name="grind" value="1"<?= (int) ($product['grind'] ?? 0) === 1 ? ' checked' : '' ?>> العميل يختار الطحن (للبن)</label>
  </div>

  <div class="form-actions">
    <button class="btn btn-main">احفظ</button>
    <a class="btn btn-quiet" href="<?= e(r('admin.products')) ?>">رجوع</a>
  </div>
</form>
