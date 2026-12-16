<?php /** @var array $me @var array $orders */ ?>
<section class="page-head">
  <div class="page-head-in">
    <h1><?= e(t('طلباتي')) ?></h1>
    <p><?= e(t('كل اللي طلبته من بدر الدين على رقم')) ?> <?= e($me['phone']) ?>.</p>
  </div>
</section>

<div class="orders-wrap">
  <?php if ($orders === []): ?>
    <div class="empty">
      <h2><?= e(t('لسه مطلبتش حاجة')) ?></h2>
      <p><?= e(t('أول طلب ليك هيظهر هنا، وتقدر تتابعه لحظة بلحظة.')) ?></p>
      <a class="btn btn-main" href="<?= e(r('shop')) ?>"><?= e(t('يلا نتسوّق')) ?></a>
    </div>
  <?php else: ?>
    <div class="order-list">
      <?php foreach ($orders as $o): $rem = eta_remaining($o); ?>
        <article class="order-row">
          <div class="order-main">
            <p class="order-ref"><?= e($o['ref']) ?></p>
            <h2><?= e(status_label_l((string) $o['status'])) ?></h2>
            <p class="order-meta"><?= e(date_l((int) $o['created_at'])) ?> <?= e(t('— فرع')) ?> <?= e(tr_branch((int) $o['branch'])) ?></p>
            <?php if ($rem !== null): ?>
              <p class="order-eta"><?= e(t('يوصلك خلال')) ?> <?= e(eta_text_l($rem)) ?></p>
            <?php endif; ?>
          </div>
          <div class="order-side">
            <b><?= e(money_l((int) $o['total'])) ?></b>
            <div class="order-btns">
              <a class="btn btn-small" href="<?= e(r('track', ['t' => $o['token']])) ?>"><?= e(t('تفاصيل')) ?></a>
              <form method="post" action="<?= e(r('reorder')) ?>">
                <?= csrf_field() ?>
                <input type="hidden" name="t" value="<?= e((string) $o['token']) ?>">
                <button class="btn btn-main btn-small"><?= e(t('اطلب تاني')) ?></button>
              </form>
            </div>
          </div>
        </article>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>

  <aside class="panel account-card">
    <?php if (loyalty_on()): ?>
      <?php $need = stamps_needed(); $have = (int) $me['stamps']; ?>
      <div class="loyal">
        <h2><?= e(t('كارت الولاء')) ?></h2>
        <p class="loyal-line"><?= e(t('كل')) ?> <?= (int) $need ?> <?= e(t('طلبات تاخد')) ?> <b><?= e(t('قهوة مجانًا')) ?></b> <?= e(t('من الفرع.')) ?></p>
        <div class="stamps" role="img" aria-label="<?= (int) $have ?> <?= e(t('من')) ?> <?= (int) $need ?> أختام">
          <?php for ($i = 0; $i < $need; $i++): ?>
            <span class="stamp<?= $i < $have ? ' is-on' : '' ?>" aria-hidden="true"><?= $i < $have ? '✓' : '' ?></span>
          <?php endfor; ?>
        </div>
        <?php if ((int) $me['rewards'] > 0): ?>
          <p class="loyal-win"><?= e(t('معاك')) ?> <b><?= (int) $me['rewards'] ?></b> <?= e(t('مكافأة جاهزة. قول للكاشير رقم موبايلك واستلمها.')) ?></p>
        <?php else: ?>
          <p class="loyal-left"><?= e(t('فاضلك')) ?> <?= (int) max(0, $need - $have) ?> <?= e(t('طلبات.')) ?></p>
        <?php endif; ?>
      </div>
    <?php endif; ?>

    <h2><?= e(t('بياناتك')) ?></h2>
    <dl class="facts">
      <div><dt><?= e(t('الاسم')) ?></dt><dd><?= e($me['name'] ?? '—') ?></dd></div>
      <div><dt><?= e(t('الموبايل')) ?></dt><dd><?= e($me['phone']) ?></dd></div>
      <div><dt><?= e(t('عدد الطلبات')) ?></dt><dd><?= (int) $me['orders_count'] ?></dd></div>
    </dl>
    <a class="btn btn-ghost btn-small" href="<?= e(r('profile')) ?>"><?= e(t('عدّل بياناتك')) ?></a>
    <form method="post" action="<?= e(r('logout')) ?>" class="logout-form">
      <?= csrf_field() ?>
      <button class="btn btn-quiet"><?= e(t('اخرج من الحساب')) ?></button>
    </form>
  </aside>
</div>
