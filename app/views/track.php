<?php
/** @var ?array $order @var array $items @var array $events @var ?int $remaining @var array $list */
$flow = ['new', 'preparing', 'ready', 'shipping', 'done'];
?>
<section class="page-head">
  <div class="page-head-in">
    <h1><?= e(t('طلبك فين؟')) ?></h1>
    <p><?= e($order === null ? t('اكتب رقم موبايلك وهنوريك طلبك اللي شغّال دلوقتي.') : t('الصفحة دي بتتحدّث لوحدها، خليك فاتحها.')) ?></p>
  </div>
</section>

<?php if ($order === null): ?>
  <?php if ($list !== []): ?>
    <div class="order-list order-list-wide">
      <?php foreach ($list as $o): $rem = eta_remaining($o); ?>
        <article class="order-row">
          <div class="order-main">
            <p class="order-ref"><?= e($o['ref']) ?></p>
            <h2><?= e(status_label_l((string) $o['status'])) ?></h2>
            <p class="order-meta"><?= e(t('فرع')) ?> <?= e(tr_branch((int) $o['branch'])) ?> — <?= e(date_l((int) $o['created_at'])) ?></p>
            <?php if ($rem !== null): ?><p class="order-eta"><?= e(t('يوصلك خلال')) ?> <?= e(eta_text_l($rem)) ?></p><?php endif; ?>
          </div>
          <div class="order-side">
            <b><?= e(money_l((int) $o['total'])) ?></b>
            <a class="btn btn-small" href="<?= e(r('track', ['t' => $o['token']])) ?>"><?= e(t('تفاصيل')) ?></a>
          </div>
        </article>
      <?php endforeach; ?>
    </div>
  <?php else: ?>
  <form class="panel panel-narrow" method="post" action="<?= e(r('track.phone')) ?>">
    <?= csrf_field() ?>
    <div class="field">
      <label for="tphone"><?= e(t('رقم موبايلك')) ?></label>
      <input id="tphone" name="phone" required inputmode="tel" maxlength="20" placeholder="01012345678" autocomplete="tel" autofocus>
    </div>
    <button class="btn btn-main btn-block"><?= e(t('وريني طلبي')) ?></button>
    <p class="hint"><?= e(t('بنعرض الطلبات اللي لسه شغّالة بس. الطلب اللي اتسلّم بيختفي من هنا، وتلاقيه في «طلباتي» لو عامل حساب.')) ?></p>
  </form>
  <?php endif; ?>
<?php else: ?>
  <?php
  $status  = (string) $order['status'];
  $isDone  = $status === 'done';
  $cancel  = $status === 'cancelled';
  $current = array_search($status, $flow, true);
  $current = $current === false ? 0 : (int) $current;
  $steps   = (string) $order['fulfilment'] === 'pickup'
      ? ['new' => 'استلمنا الطلب', 'preparing' => 'بنجهّزه', 'ready' => 'جاهز في الفرع', 'done' => 'استلمته']
      : ['new' => 'استلمنا الطلب', 'preparing' => 'بنجهّزه', 'shipping' => 'في السكة', 'done' => 'وصلك'];
  ?>
  <section class="track">
    <header class="track-head">
      <div>
        <p class="track-ref"><?= e(t('طلب')) ?> <b><?= e($order['ref']) ?></b></p>
        <h2><?= e(status_label_l($status)) ?></h2>
        <p class="track-meta"><?= e(fulfilment_label_l((string) $order['fulfilment'])) ?> <?= e(t('من فرع')) ?> <?= e(tr_branch((int) $order['branch'])) ?></p>
      </div>
      <div class="track-total">
        <span><?= e(t('الإجمالي')) ?></span>
        <b><?= e(money_l((int) $order['total'])) ?></b>
      </div>
    </header>

    <?php if ($remaining !== null): ?>
      <div class="eta" data-eta data-eta-remaining="<?= (int) $remaining ?>" data-eta-url="<?= e(r('track.status', ['t' => $order['token']])) ?>">
        <span class="eta-label"><?= e(t('المندوب في السكة، يوصلك خلال')) ?></span>
        <b class="eta-value" data-eta-value><?= e(eta_text_l($remaining)) ?></b>
        <span class="eta-note"><?= e(t('الوقت تقريبي وبيتحدّث لوحده حسب الزحمة.')) ?></span>
      </div>
    <?php endif; ?>
    </header>

    <?php if ($cancel): ?>
      <p class="track-cancel"><?= e(t('الطلب ده اتلغى. لو ده مش صح كلّمنا على الفرع وهنظبطها.')) ?></p>
    <?php else: ?>
      <ol class="steps">
        <?php foreach ($steps as $key => $label):
            $index = array_search($key, $flow, true);
            $state = $index !== false && (int) $index <= $current ? 'done' : 'todo';
            if ($key === $status) { $state = 'now'; }
        ?>
          <li class="step step-<?= e($state) ?>">
            <span class="step-dot" aria-hidden="true"></span>
            <span class="step-label"><?= e($label) ?></span>
          </li>
        <?php endforeach; ?>
      </ol>
    <?php endif; ?>

    <div class="track-grid">
      <div class="track-card">
        <h3><?= e(t('الأصناف')) ?></h3>
        <ul class="mini-list">
          <?php foreach ($items as $item): ?>
            <li>
              <span><?= e($item['name']) ?> — <?= e(order_item_label($item)) ?></span>
              <b><?= e(money_l((int) $item['amount'])) ?></b>
            </li>
          <?php endforeach; ?>
        </ul>
      </div>
      <div class="track-card">
        <h3><?= e(t('اللي حصل في الطلب')) ?></h3>
        <ul class="events">
          <?php foreach (array_reverse($events) as $ev): ?>
            <li>
              <b><?= e(status_label_l((string) $ev['status'])) ?></b>
              <span><?= e(date_l((int) $ev['created_at'])) ?></span>
              <?php if (!empty($ev['note'])): ?><em><?= e($ev['note']) ?></em><?php endif; ?>
            </li>
          <?php endforeach; ?>
        </ul>
      </div>
    </div>
  </section>
<?php endif; ?>
