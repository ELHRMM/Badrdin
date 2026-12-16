<?php /** @var array $coupons */ ?>
<p class="muted">الكود بيتكتب في السلة قبل الطلب، والخصم بينزل من قيمة المنتجات. مش بيتطبّق على التوصيل.</p>

<?php if ($coupons !== []): ?>
<table class="table">
  <thead><tr><th>الكود</th><th>الخصم</th><th>أقل طلب</th><th>الاستخدام</th><th>المدة</th><th>الفرع</th><th>الحالة</th><th></th></tr></thead>
  <tbody>
    <?php foreach ($coupons as $c): ?>
      <tr>
        <td><b><?= e($c['code']) ?></b></td>
        <td><?= e(coupon_label($c)) ?></td>
        <td><?= (int) $c['min_order'] > 0 ? e(money_short((int) $c['min_order'])) : '—' ?></td>
        <td><?= (int) $c['used_count'] ?><?= (int) $c['max_uses'] > 0 ? ' / ' . (int) $c['max_uses'] : '' ?></td>
        <td class="muted">
          <?php if (!empty($c['starts_at']) || !empty($c['ends_at'])): ?>
            <?= !empty($c['starts_at']) ? e(date('Y-m-d', (int) $c['starts_at'])) : '—' ?>
            →
            <?= !empty($c['ends_at']) ? e(date('Y-m-d', (int) $c['ends_at'])) : '—' ?>
          <?php else: ?>
            مفتوح
          <?php endif; ?>
        </td>
        <td><?= (int) $c['branch'] === 0 ? 'الفرعين' : e(branch_name((int) $c['branch'])) ?></td>
        <td><?= (int) $c['active'] === 1 ? 'شغّال' : 'متوقف' ?></td>
        <td>
          <form method="post" action="<?= e(r('admin.coupon.flip')) ?>" class="inline-form">
            <?= csrf_field() ?>
            <input type="hidden" name="id" value="<?= (int) $c['id'] ?>">
            <button class="btn btn-quiet btn-small"><?= (int) $c['active'] === 1 ? 'أوقفه' : 'شغّله' ?></button>
          </form>
          <?php if (sees_all_branches()): ?>
            <form method="post" action="<?= e(r('admin.coupon.del')) ?>" class="inline-form"
                  data-confirm="تمسح الكود <?= e((string) $c['code']) ?> نهائي؟<?= (int) $c['used_count'] > 0 ? ' اتستخدم ' . (int) $c['used_count'] . ' مرة قبل كده.' : '' ?>">
              <?= csrf_field() ?>
              <input type="hidden" name="id" value="<?= (int) $c['id'] ?>">
              <button class="btn-del" title="امسح الكود" aria-label="امسح الكود <?= e((string) $c['code']) ?>">🗑</button>
            </form>
          <?php endif; ?>
        </td>
      </tr>
    <?php endforeach; ?>
  </tbody>
</table>
<?php else: ?>
  <p class="muted">مفيش أكواد لسه.</p>
<?php endif; ?>

<form class="block form-wide" method="post" action="<?= e(r('admin.coupon.save')) ?>">
  <?= csrf_field() ?>
  <h2>كود جديد</h2>
  <div class="grid-2">
    <div class="field">
      <label for="code">الكود</label>
      <input id="code" name="code" required maxlength="24" placeholder="BADR10" autocomplete="off">
    </div>
    <div class="field">
      <label for="kind">نوع الخصم</label>
      <select id="kind" name="kind">
        <option value="percent">نسبة %</option>
        <option value="fixed">مبلغ بالجنيه</option>
      </select>
    </div>
    <div class="field">
      <label for="value">القيمة</label>
      <input id="value" class="num" name="value" type="number" step="0.01" min="1" required placeholder="10">
    </div>
    <div class="field">
      <label for="min_order">أقل طلب (بالجنيه)</label>
      <input id="min_order" class="num" name="min_order" type="number" step="0.01" min="0" value="0">
    </div>
    <div class="field">
      <label for="max_uses">أقصى عدد استخدام <span class="opt">صفر = مفتوح</span></label>
      <input id="max_uses" class="num" name="max_uses" type="number" min="0" value="0">
    </div>
    <div class="field">
      <label for="cbranch">الفرع</label>
      <select id="cbranch" name="branch">
        <option value="0">الفرعين</option>
        <?php foreach (branches() as $bid => $bb): ?>
          <option value="<?= (int) $bid ?>"><?= e($bb['name']) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="field">
      <label for="starts_at">يبدأ من <span class="opt">اختياري</span></label>
      <input id="starts_at" name="starts_at" type="date">
    </div>
    <div class="field">
      <label for="ends_at">ينتهي في <span class="opt">اختياري</span></label>
      <input id="ends_at" name="ends_at" type="date">
    </div>
  </div>
  <button class="btn btn-main">ضيف الكود</button>
</form>
