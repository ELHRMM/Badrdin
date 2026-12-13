<section class="page-head">
  <div class="page-head-in">
    <h1><?= e(t('فروعنا')) ?></h1>
    <p><?= e(t('اطلب أونلاين من أقرب فرع ليك، أو تعال اتفرّج ودوق قبل ما تشتري.')) ?></p>
  </div>
</section>

<div class="branches">
  <?php foreach (array_keys(branches()) as $id): $b = branch_info((int) $id); ?>
    <article class="branch-card">
      <h2><?= e($b['name']) ?></h2>
      <p class="branch-area"><?= e($b['area']) ?></p>
      <dl class="branch-facts">
        <div><dt><?= e(t('المواعيد')) ?></dt><dd><?= e(is_en() ? hours_text_l() . ' — every day' : hours_text() . '، طول الأسبوع') ?></dd></div>
        <div><dt><?= e(t('الاستلام')) ?></dt><dd><?= e(t('جاهز خلال ساعة من تأكيد الطلب')) ?></dd></div>
        <div><dt><?= e(t('التوصيل')) ?></dt><dd><?= e(money_short_l(setting_int('delivery_fee_' . $id, 3000))) ?> <?= e(t('للمنطقة القريبة')) ?></dd></div>
      </dl>
      <form method="post" action="<?= e(r('branch.set')) ?>">
        <?= csrf_field() ?>
        <input type="hidden" name="branch" value="<?= (int) $id ?>">
        <input type="hidden" name="back" value="<?= e(r_raw('shop')) ?>">
        <button class="btn btn-main"><?= e(t('اطلب من')) ?> <?= e($b['name']) ?></button>
      </form>
    </article>
  <?php endforeach; ?>
</div>

<section class="visit">
  <div class="visit-in">
    <h2><?= e(t('التوصيل')) ?></h2>
    <p><?= e(t('بنوصّل من الفرع اللي اخترته للمناطق القريبة منه. لو عنوانك بعيد، اختار «استلام من الفرع» وهنجهّز طلبك وتعدّي تاخده.')) ?></p>
  </div>
</section>
