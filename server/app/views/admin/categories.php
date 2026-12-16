<p class="muted">الترتيب هنا هو نفس الترتيب اللي العميل بيشوفه في المتجر وفي قايمة الأقسام.</p>

<section class="panel">
  <h2>زوّد قسم جديد</h2>
  <form method="post" action="<?= e(r('admin.category.save')) ?>">
    <?= csrf_field() ?>
    <div class="grid-2">
      <div class="field">
        <label for="new-name">اسم القسم</label>
        <input id="new-name" name="name" maxlength="60" required autocomplete="off" placeholder="مثلاً: العسل">
      </div>
      <div class="field">
        <label for="new-name-en">الاسم بالإنجليزي <span class="muted">(اختياري)</span></label>
        <input id="new-name-en" name="name_en" maxlength="60" autocomplete="off" placeholder="Honey">
      </div>
    </div>
    <button class="btn btn-main">زوّد القسم</button>
    <small class="hint">لو سبت الإنجليزي فاضي، هيتولّد كود للقسم لوحده.</small>
  </form>
</section>

<section class="panel">
  <h2>الأقسام الموجودة <span class="muted">(<?= count($rows) ?>)</span></h2>

  <table class="table">
      <thead>
        <tr>
          <th scope="col">الترتيب</th>
          <th scope="col">الاسم</th>
          <th scope="col">بالإنجليزي</th>
          <th scope="col">الكود</th>
          <th scope="col">المنتجات</th>
          <th scope="col">تعديل</th>
          <th scope="col">حذف</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($rows as $i => $row): $items = (int) $row['items']; ?>
          <tr>
            <td class="cat-ord">
              <form method="post" action="<?= e(r('admin.category.move')) ?>" class="inline-form">
                <?= csrf_field() ?>
                <input type="hidden" name="id" value="<?= (int) $row['id'] ?>">
                <button class="btn btn-small btn-quiet" name="dir" value="up"
                        aria-label="طلّع <?= e($row['name']) ?>"<?= $i === 0 ? ' disabled' : '' ?>>▲</button>
                <button class="btn btn-small btn-quiet" name="dir" value="down"
                        aria-label="نزّل <?= e($row['name']) ?>"<?= $i === count($rows) - 1 ? ' disabled' : '' ?>>▼</button>
              </form>
            </td>

            <td>
              <form method="post" action="<?= e(r('admin.category.save')) ?>" class="inline-form" id="cat-<?= (int) $row['id'] ?>">
                <?= csrf_field() ?>
                <input type="hidden" name="id" value="<?= (int) $row['id'] ?>">
                <input name="name" value="<?= e($row['name']) ?>" maxlength="60" required
                       aria-label="اسم القسم" class="cell-input">
              </form>
            </td>

            <td>
              <input name="name_en" value="<?= e((string) ($row['name_en'] ?? '')) ?>" maxlength="60"
                     form="cat-<?= (int) $row['id'] ?>" aria-label="الاسم بالإنجليزي"
                     class="cell-input" dir="ltr" placeholder="—">
            </td>

            <td class="muted" dir="ltr"><?= e($row['slug']) ?></td>

            <td>
              <?php if ($items > 0): ?>
                <?= $items ?> منتج
              <?php else: ?>
                <span class="muted">فاضي</span>
              <?php endif; ?>
            </td>

            <td>
              <button class="btn btn-small" form="cat-<?= (int) $row['id'] ?>">احفظ</button>
            </td>

            <td>
              <?php if ($items > 0): ?>
                <span class="muted" title="انقل المنتجات الأول">—</span>
              <?php else: ?>
                <form method="post" action="<?= e(r('admin.category.delete')) ?>" class="inline-form"
                      data-confirm="تمسح قسم «<?= e($row['name']) ?>»؟">
                  <?= csrf_field() ?>
                  <input type="hidden" name="id" value="<?= (int) $row['id'] ?>">
                    <button class="btn-del" title="امسح القسم" aria-label="امسح قسم <?= e($row['name']) ?>">🗑</button>
                </form>
              <?php endif; ?>
            </td>
          </tr>
        <?php endforeach; ?>
    </tbody>
  </table>

  <p class="hint">
    القسم اللي فيه منتجات مابيتمسحش. افتح منتجاته، غيّر قسمهم من صفحة المنتج، وبعدين امسحه.
    وكود القسم مابيتغيّرش بعد ما يتعمل، عشان أي لينك قديم للقسم يفضل شغال.
  </p>
</section>
