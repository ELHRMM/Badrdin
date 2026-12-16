<?php
/** @var bool $ready @var array $counts @var array $log @var array $products @var array $categories */
$total = array_sum($counts);
?>
<p class="muted">
  الإشعار بيوصل لكل اللي نزّلوا التطبيق ووافقوا على الإشعارات. إشعارات حالة الطلب و«الصنف رجع»
  بتتبعت لوحدها، الصفحة دي للعروض والأخبار بس.
</p>

<?php if (!$ready): ?>
  <div class="flash flash-warn" role="status">
    مفتاح Firebase لسه مش على السيرفر، فالإشعارات متوقفة. ارفع ملف <b>fcm-key.json</b> جنب مجلد public_html (مش جواه).
  </div>
<?php endif; ?>

<div class="block">
  <h2>الموبايلات المسجّلة</h2>
  <p>
    <b><?= (int) $total ?></b> موبايل
    <?php foreach (branches() as $bid => $bb): ?>
      <span class="muted">— <?= e($bb['name']) ?>: <?= (int) ($counts[(int) $bid] ?? 0) ?></span>
    <?php endforeach; ?>
  </p>
</div>

<form class="block form-wide" method="post" action="<?= e(r('admin.push.send')) ?>"
      data-confirm="تبعت الإشعار ده للعملاء دلوقتي؟ مفيش رجوع بعد الإرسال.">
  <?= csrf_field() ?>
  <h2>إشعار جديد</h2>
  <div class="grid-2">
    <div class="field">
      <label for="ptitle">العنوان <span class="opt">لحد ٦٠ حرف</span></label>
      <input id="ptitle" name="title" required maxlength="60" placeholder="عرض الويك إند ☕" autocomplete="off">
    </div>
    <div class="field">
      <label for="pbranch">يوصل لمين</label>
      <select id="pbranch" name="branch">
        <option value="0">كل العملاء</option>
        <?php foreach (branches() as $bid => $bb): ?>
          <option value="<?= (int) $bid ?>">عملاء فرع <?= e($bb['name']) ?> بس</option>
        <?php endforeach; ?>
      </select>
    </div>
  </div>
  <div class="field">
    <label for="pbody">النص <span class="opt">لحد ١٨٠ حرف</span></label>
    <textarea id="pbody" name="body" required maxlength="180" rows="3" placeholder="خصم ١٥٪ على كل أنواع البن لحد يوم الأحد."></textarea>
  </div>
  <div class="field">
    <label for="popen">لما العميل يدوس عليه يفتح</label>
    <select id="popen" name="open">
      <option value="">الرئيسية</option>
      <optgroup label="قسم">
        <?php foreach ($categories as $c): ?>
          <option value="cat:<?= e((string) $c['slug']) ?>"><?= e((string) $c['name']) ?></option>
        <?php endforeach; ?>
      </optgroup>
      <optgroup label="منتج">
        <?php foreach ($products as $p): ?>
          <option value="product:<?= e((string) $p['slug']) ?>"><?= e((string) $p['name']) ?></option>
        <?php endforeach; ?>
      </optgroup>
    </select>
  </div>
  <button class="btn"<?= $ready ? '' : ' disabled' ?>>ابعت الإشعار</button>
</form>

<?php if ($log !== []): ?>
  <h2>آخر الإشعارات</h2>
  <table class="table">
    <thead><tr><th>العنوان</th><th>النص</th><th>لمين</th><th>الحالة</th><th>مين بعت</th><th>إمتى</th></tr></thead>
    <tbody>
      <?php foreach ($log as $row): ?>
        <tr>
          <td><b><?= e((string) $row['title']) ?></b></td>
          <td class="muted"><?= e((string) $row['body']) ?></td>
          <td><?= e((string) $row['audience']) ?></td>
          <td class="<?= (int) $row['ok'] === 1 ? 'ok-text' : 'muted' ?>"><?= (int) $row['ok'] === 1 ? 'اتبعت' : 'فشل' ?></td>
          <td><?= e((string) $row['actor']) ?></td>
          <td class="muted"><?= e(ar_date((int) $row['created_at'])) ?></td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
<?php endif; ?>
