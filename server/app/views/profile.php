<?php /** @var array $me */ ?>
<section class="page-head">
  <div class="page-head-in">
    <h1><?= e(t('حسابي')) ?></h1>
    <p><?= e(t('البيانات دي بتتحط لوحدها في الطلب الجاي.')) ?></p>
  </div>
</section>

<?php if (loyalty_on()):
  $need  = stamps_needed();
  $have  = (int) ($me['stamps'] ?? 0);
  $gifts = (int) ($me['rewards'] ?? 0);
  $left  = max(0, $need - $have);
?>
<section class="panel panel-narrow loyal">
  <div class="loyal-head">
    <h2><?= e(t('كارت الولاء')) ?></h2>
    <?php if ($gifts > 0): ?>
      <span class="loyal-gifts"><?= e(t('عندك')) ?> <b><?= $gifts ?></b> <?= e($gifts === 1 ? t('هدية') : t('هدايا')) ?> 🎁</span>
    <?php endif; ?>
  </div>

  <div class="stamps" role="img" aria-label="<?= e($have . ' ' . t('من') . ' ' . $need) ?>">
    <?php for ($i = 1; $i <= $need; $i++): ?>
      <span class="stamp<?= $i <= $have ? ' is-on' : '' ?>"><?= $i <= $have ? '🌰' : '' ?></span>
    <?php endfor; ?>
  </div>

  <p class="loyal-note">
    <?php if ($gifts > 0): ?>
      <?= e(t('قول للكاشير أو اكتبها في ملاحظات الطلب وهتاخدها.')) ?>
    <?php elseif ($left === 0): ?>
      <?= e(t('طلب واحد كمان والهدية تبقى لك.')) ?>
    <?php else: ?>
      <?= e(t('فاضلك')) ?> <b><?= $left ?></b> <?= e($left === 1 ? t('طلب') : t('طلبات')) ?> <?= e(t('وتاخد هدية.')) ?>
    <?php endif; ?>
  </p>
</section>
<?php endif; ?>

<?php if (ref_on()): $refCode = ref_code_for((int) $me['id']); if ($refCode !== ''):
  $refLink = url('/?ref=' . $refCode);
  $refText = 'جرّب بن محمصة بدر الدين 🧡 استخدم كودي ' . $refCode . ' وخد ' . ref_reward_label() . ' على أول طلب: ' . $refLink;
?>
<section class="panel panel-narrow refer">
  <h2>🤝 <?= e(t('ادعي صاحبك', 'Invite a friend')) ?></h2>
  <p class="hint"><?= e(t('صاحبك ياخد', 'Your friend gets')) ?> <b><?= e(ref_reward_label()) ?></b> <?= e(t('على أول طلب', 'on their first order')) ?><?= loyalty_on() ? '، ' . e(t('وانت تاخد ختم زيادة في كارت الولاء لما يستلم طلبه.', 'and you get a bonus loyalty stamp when it arrives.')) : '.' ?></p>
  <div class="ref-code">
    <code dir="ltr"><?= e($refCode) ?></code>
    <button type="button" class="btn btn-small" data-copy="<?= e($refText) ?>"><?= e(t('انسخ الرسالة', 'Copy message')) ?></button>
    <a class="btn btn-small btn-ghost" href="https://wa.me/?text=<?= e(rawurlencode($refText)) ?>" target="_blank" rel="noopener"><?= e(t('ابعتها واتساب', 'Share on WhatsApp')) ?></a>
  </div>
</section>
<?php endif; endif; ?>

<?php if (sub_on()): $mySubs = sub_list((int) $me['id']); ?>
<section class="panel panel-narrow subs" id="subs">
  <h2>🔁 <?= e(t('اشتراكاتي', 'My subscriptions')) ?></h2>
  <?php if ($mySubs === []): ?>
    <p class="hint"><?= e(t('مفيش اشتراكات. افتح أي بن واختار «اشترك ويوصلك لوحده».', 'No subscriptions yet. Open any coffee and choose “Subscribe”.')) ?></p>
  <?php else: ?>
    <ul class="sub-list">
      <?php foreach ($mySubs as $s): $active = $s['status'] === 'active'; ?>
        <li class="sub-item<?= $active ? '' : ' is-paused' ?>">
          <div class="sub-info">
            <b><?= e(sub_label($s)) ?></b>
            <span><?= e(sub_intervals()[(int) $s['every_days']] ?? '') ?> — <?= e($s['fulfilment'] === 'pickup' ? t('استلام من فرع', 'pick up at') . ' ' . branch_name((int) $s['branch']) : t('توصيل', 'delivery')) ?></span>
            <span><?= $active ? e(t('الطلب الجاي', 'Next order')) . ' ' . e(ar_day((int) $s['next_at'])) : e(t('متوقف', 'Paused')) ?></span>
          </div>
          <form method="post" action="<?= e(r('sub.update')) ?>" class="sub-actions">
            <?= csrf_field() ?>
            <input type="hidden" name="id" value="<?= (int) $s['id'] ?>">
            <?php if ($active): ?>
              <button class="btn btn-small" name="action" value="skip"><?= e(t('أجّل الجاي', 'Skip next')) ?></button>
              <button class="btn btn-small btn-ghost" name="action" value="pause"><?= e(t('وقّف', 'Pause')) ?></button>
            <?php else: ?>
              <button class="btn btn-small" name="action" value="resume"><?= e(t('رجّعه', 'Resume')) ?></button>
            <?php endif; ?>
            <select name="every_days" aria-label="<?= e(t('كل قد إيه', 'How often')) ?>">
              <?php foreach (sub_intervals() as $d => $label): ?>
                <option value="<?= (int) $d ?>"<?= (int) $s['every_days'] === $d ? ' selected' : '' ?>><?= e($label) ?></option>
              <?php endforeach; ?>
            </select>
            <button class="btn btn-small btn-ghost" name="action" value="every"><?= e(t('غيّر المدة', 'Change')) ?></button>
            <button class="btn btn-small btn-ghost danger" name="action" value="cancel" data-confirm="<?= e(t('تلغي الاشتراك ده؟', 'Cancel this subscription?')) ?>"><?= e(t('الغي', 'Cancel')) ?></button>
          </form>
        </li>
      <?php endforeach; ?>
    </ul>
  <?php endif; ?>
</section>
<?php endif; ?>

<section class="panel panel-narrow">
  <h2><?= e(t('مكانك المحفوظ')) ?></h2>
  <p class="hint"><?= e(t('لما نعرف مكانك بنحسب وقت التوصيل صح، وبيتحط لوحده في طلباتك الجاية.')) ?></p>
  <form method="post" action="<?= e(r('profile.place')) ?>" data-place-form>
    <?= csrf_field() ?>
    <div class="locate" data-locate>
      <input type="hidden" name="lat" value="<?= e((string) ($me['lat'] ?? '')) ?>" data-lat>
      <input type="hidden" name="lng" value="<?= e((string) ($me['lng'] ?? '')) ?>" data-lng>
      <button type="button" class="btn btn-ghost btn-small" data-locate-btn data-again="<?= e(t('حدّث مكاني')) ?>">
        <?= e(!empty($me['lat']) ? t('حدّث مكاني') : t('خد مكاني الحالي')) ?>
      </button>
      <span class="locate-state" data-locate-state role="status">
        <?= !empty($me['lat']) ? e(t('مكانك محفوظ عندنا.')) : e(t('اضغط الزرار وهنمسك مكانك من الموبايل.')) ?>
      </span>


      <button type="button" class="btn btn-ghost btn-small map-pick-open" data-map-pick>
        <?= e(t('اختار مكانك على الخريطة')) ?>
      </button>

      <div class="pickmap" data-pickmap hidden
           data-lat="<?= e((string) ($me['lat'] ?? '')) ?>" data-lng="<?= e((string) ($me['lng'] ?? '')) ?>" data-zoom="15">
        <div class="pm-layer" data-tiles></div>
        <div class="pm-pin" aria-hidden="true"></div>
        <div class="pm-zoom">
          <button type="button" data-zoom-in aria-label="<?= e(t('تكبير')) ?>">+</button>
          <button type="button" data-zoom-out aria-label="<?= e(t('تصغير')) ?>">−</button>
        </div>
        <div class="pm-bar">
          <span><?= e(t('حرّك الخريطة لحد ما الدبوس يبقى على بيتك')) ?></span>
          <button type="button" class="btn btn-small" data-map-use><?= e(t('المكان ده')) ?></button>
        </div>
      </div>

      <div class="map-paste" data-map-paste>
        <label for="map-url-profile"><?= e(t('أو الصق لينك مكانك من خرايط جوجل — أو الإحداثيات نفسها')) ?></label>
        <div class="map-paste-row">
          <input id="map-url-profile" type="url" data-map-url inputmode="url" autocomplete="off"
                 placeholder="https://maps.app.goo.gl/...">
          <button type="button" class="btn btn-small" data-map-go><?= e(t('اقرا اللينك')) ?></button>
        </div>
        <span class="map-paste-state" data-map-state role="status">
          <?= e(t('خرايط جوجل ← دوس مطوّل على مكانك لحد ما يطلع دبوس ← انسخ الأرقام اللي فوق أو اعمل مشاركة ← الصقها هنا.')) ?>
        </span>
      </div>
    </div>
    <div class="place-actions">
      <button class="btn btn-small"><?= e(t('احفظ المكان')) ?></button>
      <?php if (!empty($me['lat'])): ?>
        <button class="btn btn-quiet btn-small" name="clear" value="1"><?= e(t('امسحه')) ?></button>
      <?php endif; ?>
    </div>
  </form>
</section>

<form class="panel panel-narrow" method="post" action="<?= e(r('profile')) ?>">
  <?= csrf_field() ?>
  <div class="field">
    <label for="name"><?= e(t('اسمك')) ?></label>
    <input id="name" name="name" maxlength="60" value="<?= e($me['name'] ?? '') ?>" autocomplete="name">
  </div>
  <div class="field">
    <label for="address"><?= e(t('عنوانك')) ?></label>
    <textarea id="address" name="address" rows="3" maxlength="300" placeholder="<?= e(t('المنطقة والشارع ورقم العمارة والدور')) ?>"><?= e($me['address'] ?? '') ?></textarea>
  </div>
  <div class="field">
    <label for="email"><?= e(t('البريد الإلكتروني')) ?> <span class="opt"><?= e(t('اختياري')) ?></span></label>
    <input id="email" name="email" type="email" maxlength="80" value="<?= e($me['email'] ?? '') ?>" autocomplete="email">
  </div>
  <div class="field">
    <label><?= e(t('رقم الموبايل')) ?></label>
    <p class="hint"><?= e(t('الرقم')) ?> <?= e($me['phone']) ?> <?= e(t('هو مفتاح حسابك، مابيتغيّرش من هنا.')) ?></p>
  </div>

  <h2><?= e(t('غيّر كلمة المرور')) ?> <span class="opt"><?= e(t('سيبها فاضية لو مش عايز تغيّرها')) ?></span></h2>
  <div class="field">
    <label for="current"><?= e(t('كلمة المرور الحالية')) ?></label>
    <input id="current" name="current" type="password" maxlength="100" autocomplete="current-password">
  </div>
  <div class="field">
    <label for="password"><?= e(t('كلمة المرور الجديدة')) ?></label>
    <input id="password" name="password" type="password" minlength="6" maxlength="100" autocomplete="new-password">
  </div>
  <div class="field">
    <label for="password_confirm"><?= e(t('تأكيد كلمة المرور')) ?></label>
    <input id="password_confirm" name="password_confirm" type="password" minlength="6" maxlength="100" autocomplete="new-password">
  </div>
  <button class="btn btn-main btn-block"><?= e(t('احفظ')) ?></button>
</form>

<section class="panel panel-narrow danger-zone">
  <h2><?= e(t('مسح الحساب')) ?></h2>
  <p class="hint"><?= e(t('لو عايز تمسح حسابك وكل بياناتك الشخصية عندنا نهائيًا.')) ?></p>
  <a class="btn btn-quiet btn-small" href="<?= e(r('delete')) ?>"><?= e(t('امسح حسابي')) ?></a>
</section>
