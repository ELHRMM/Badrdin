<?php /** @var ?array $me */ ?>
<section class="page-head">
  <div class="page-head-in">
    <h1><?= e(t('مسح الحساب')) ?></h1>
    <p><?= e(t('من حقك تمسح حسابك وبياناتك الشخصية في أي وقت.')) ?></p>
  </div>
</section>

<section class="panel panel-narrow">
  <h2><?= e(t('إيه اللي بيتمسح؟')) ?></h2>
  <ul class="plain-list">
    <li><?= e(t('حسابك وكلمة المرور، وكل الأجهزة اللي داخل منها.')) ?></li>
    <li><?= e(t('اسمك ورقمك وإيميلك وعنوانك ومكانك المحفوظ — من الحساب ومن كل طلباتك القديمة.')) ?></li>
    <li><?= e(t('أختام كارت الولاء والهدايا اللي لسه ماخدتهاش.')) ?></li>
    <li><?= e(t('رسايل التأكيد وتنبيهات «رجع المتاح» المسجّلة على رقمك.')) ?></li>
  </ul>
  <p class="hint"><?= e(t('بنحتفظ بس بقيمة الفواتير والأصناف من غير أي بيانات تخصك، علشان الحسابات.')) ?></p>
</section>

<?php if ($me === null): ?>
  <section class="panel panel-narrow">
    <p><?= e(t('ادخل بحسابك الأول، وبعدين ارجع للصفحة دي من «حسابي».')) ?></p>
    <a class="btn btn-main btn-block" href="<?= e(r('login')) ?>"><?= e(t('تسجيل الدخول')) ?></a>
  </section>
<?php else: ?>
  <form class="panel panel-narrow" method="post" action="<?= e(r('delete')) ?>">
    <?= csrf_field() ?>
    <p><?= e(t('الحساب:')) ?> <b dir="ltr"><?= e($me['phone']) ?></b></p>
    <div class="field">
      <label for="password"><?= e(t('اكتب كلمة المرور علشان نتأكد إنه انت')) ?></label>
      <input id="password" name="password" type="password" required maxlength="100" autocomplete="current-password">
    </div>
    <label class="check">
      <input type="checkbox" name="sure" value="1" required>
      <span><?= e(t('فاهم إن المسح نهائي ومينفعش يرجع.')) ?></span>
    </label>
    <button class="btn btn-main btn-block"><?= e(t('امسح حسابي نهائيًا')) ?></button>
  </form>
<?php endif; ?>
