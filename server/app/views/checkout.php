<?php
/** @var array $lines @var int $subtotal @var int $discount @var ?array $coupon @var int $branch @var string $stage @var array $pending @var string $channel @var ?array $me @var bool $codeOn */
$codeOn = $codeOn ?? true;
$errors = $_SESSION['checkout_errors'] ?? [];
unset($_SESSION['checkout_errors']);
$afterCut = max(0, $subtotal - $discount);
$freeOver = setting_int('free_delivery_over', 0);
$freeNow  = $freeOver > 0 && $afterCut >= $freeOver;
$channelWord = $channel === 'email' ? 'الإيميل' : ($channel === 'whatsapp' ? 'واتساب' : 'الموبايل');
?>
<section class="page-head">
  <div class="page-head-in">
    <h1><?= e(t('إتمام الطلب')) ?></h1>
    <?php if ($codeOn): ?>
    <p><?= e(t('خطوتين وخلاص: بياناتك، وكود بيوصلك على')) ?> <?= e($channelWord) ?>.</p>
    <?php else: ?>
    <p><?= e(t('اكتب بياناتك وطلبك يتسجّل على طول.')) ?></p>
    <?php endif; ?>
  </div>
</section>

<div class="checkout">
  <?php if ($stage === 'verify'): ?>
    <section class="panel verify">
      <span class="verify-seal" aria-hidden="true">
        <svg viewBox="0 0 24 24" width="26" height="26" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round">
          <rect x="3.5" y="5" width="17" height="14" rx="3"/><path d="m4.5 7 7.5 5.5L19.5 7"/>
        </svg>
      </span>
      <h2><?= e(t('اكتب الكود')) ?></h2>
      <p class="verify-to">
        <?= e(t('بعتنالك ٦ أرقام على')) ?>
        <b dir="ltr"><?= e($channel === 'email' ? (string) ($pending['email'] ?? '') : (string) ($pending['phone'] ?? '')) ?></b>
      </p>
      <?php if ($channel === 'log'): ?>
        <p class="hint"><?= e(t('وضع التجربة شغّال دلوقتي: الكود بيتسجّل في «سجل الرسائل» في لوحة الإدارة بدل ما يتبعت.')) ?></p>
      <?php endif; ?>
      <form method="post" action="<?= e(r('checkout.verify')) ?>" class="otp-form" data-otp>
        <?= csrf_field() ?>
        <label for="code" class="otp-label"><?= e(t('الكود')) ?></label>
        <input id="code" name="code" inputmode="numeric" autocomplete="one-time-code"
               pattern="[0-9]{6}" maxlength="6" required class="otp-input" data-otp-real>
        <button class="btn btn-main btn-block"><?= e(t('أكّد الطلب')) ?></button>
      </form>
      <form method="post" action="<?= e(r('checkout.resend')) ?>" class="resend" data-resend>
        <?= csrf_field() ?>
        <button class="btn btn-quiet" data-resend-btn><?= e(t('مجاش؟ ابعته تاني')) ?></button>
      </form>
    </section>
  <?php else: ?>
    <form class="panel" method="post" action="<?= e(r('checkout.start')) ?>">
      <?= csrf_field() ?>
      <input type="hidden" name="branch" value="<?= (int) $branch ?>">

      <?php if ($me === null): ?>
        <p class="hint auth-hint"><?= e(t('عندك حساب؟')) ?> <a href="<?= e(r('login')) ?>"><?= e(t('ادخل بيه')) ?></a> <?= e(t('وبياناتك هتتكتب لوحدها.')) ?></p>
      <?php endif; ?>
      <h2><?= e(t('بياناتك')) ?></h2>
      <div class="field">
        <label for="name"><?= e(t('اسمك')) ?></label>
        <input id="name" name="name" required maxlength="60" value="<?= e(old('name', (string) ($pending['name'] ?? ($me['name'] ?? '')))) ?>" autocomplete="name">
        <?php if (isset($errors['name'])): ?><p class="field-error"><?= e($errors['name']) ?></p><?php endif; ?>
      </div>

      <div class="field">
        <label for="phone"><?= e(t('رقم موبايلك')) ?></label>
        <input id="phone" name="phone" required inputmode="tel" maxlength="20" placeholder="01012345678" value="<?= e(old('phone', (string) ($pending['phone'] ?? ($me['phone'] ?? '')))) ?>" autocomplete="tel">
        <?php if (isset($errors['phone'])): ?><p class="field-error"><?= e($errors['phone']) ?></p><?php endif; ?>
      </div>

      <?php if ($codeOn && $channel === 'email'): ?>
      <div class="field">
        <label for="email"><?= e(t('إيميلك')) ?></label>
        <input id="email" name="email" type="email" required maxlength="80" value="<?= e(old('email', (string) ($pending['email'] ?? ''))) ?>" autocomplete="email">
        <?php if (isset($errors['email'])): ?><p class="field-error"><?= e($errors['email']) ?></p><?php endif; ?>
      </div>
      <?php endif; ?>

      <h2><?= e(t('هتستلم إزاي؟')) ?></h2>
      <div class="choice" data-fulfilment>
        <label class="choice-item">
          <input type="radio" name="fulfilment" value="delivery" checked>
          <span>
            <b><?= e(t('نوصّلك لحد عندك')) ?></b>
            <small><?= $freeNow ? 'توصيل مجاني' : 'التوصيل ' . e(delivery_range_text_l()) . ' على حسب مكانك' ?></small>
          </span>
        </label>
        <label class="choice-item">
          <input type="radio" name="fulfilment" value="pickup">
          <span>
            <b><?= e(t('هاجي آخده من فرع')) ?> <?= e(tr_branch($branch)) ?></b>
            <small><?= e(t('هنبعتلك رسالة أول ما يبقى جاهز')) ?></small>
          </span>
        </label>
      </div>

      <div class="field" data-address>
        <label for="address"><?= e(t('عنوانك بالتفصيل')) ?></label>
        <textarea id="address" name="address" rows="3" maxlength="300" placeholder="<?= e(t('المنطقة والشارع ورقم العمارة والدور')) ?>"><?= e(old('address', (string) ($pending['address'] ?? ($me['address'] ?? '')))) ?></textarea>
        <?php if (isset($errors['address'])): ?><p class="field-error"><?= e($errors['address']) ?></p><?php endif; ?>

        <div class="locate" data-locate>
          <?php
          /* لو العميل حافظ مكانه في حسابه بنستخدمه على طول */
          $cLat = $pending['lat'] ?? ($me['lat'] ?? '');
          $cLng = $pending['lng'] ?? ($me['lng'] ?? '');
          $saved = empty($pending['lat']) && !empty($me['lat']);
          ?>
          <input type="hidden" name="lat" value="<?= e((string) $cLat) ?>" data-lat>
          <input type="hidden" name="lng" value="<?= e((string) $cLng) ?>" data-lng>
          <button type="button" class="btn btn-ghost btn-small" data-locate-btn><?= e(t('ابعت لوكيشنك')) ?></button>
          <span class="locate-state" data-locate-state role="status">
            <?php if (!empty($pending['lat'])): ?>
              لوكيشنك معانا — هنوصلك تحت بيتك من غير ما نتصل ونزعجك
            <?php elseif ($saved): ?>
              شغّالين على المكان المحفوظ في حسابك. اضغط الزرار لو انت في مكان تاني.
            <?php else: ?>
              اضغط الزرار وهنعرف مكانك بالظبط ونحسب وقت التوصيل
            <?php endif; ?>
          </span>


      <button type="button" class="btn btn-ghost btn-small map-pick-open" data-map-pick>
        <?= e(t('اختار مكانك على الخريطة')) ?>
      </button>

      <div class="pickmap" data-pickmap hidden
           data-lat="<?= e((string) $cLat) ?>" data-lng="<?= e((string) $cLng) ?>" data-zoom="15">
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

      <button type="button" class="map-paste-open" data-map-show><?= e(t('مش شغال؟ الصق لينك مكانك')) ?></button>
      <div class="map-paste" data-map-paste hidden>
        <label for="map-url-checkout"><?= e(t('أو الصق لينك مكانك من خرايط جوجل')) ?></label>
        <div class="map-paste-row">
          <input id="map-url-checkout" type="url" data-map-url inputmode="url" autocomplete="off"
                 placeholder="https://maps.app.goo.gl/...">
          <button type="button" class="btn btn-small" data-map-go><?= e(t('اقرا اللينك')) ?></button>
        </div>
        <span class="map-paste-state" data-map-state role="status">
          <?= e(t('افتح خرايط جوجل على مكانك ← مشاركة ← نسخ الرابط ← الصقه هنا.')) ?>
        </span>
      </div>
        </div>
      </div>

      <?php if (gift_on()): ?>
        <?php $giftOld = old('gift') === '1'; $wrapFee = gift_wrap_fee(); ?>
        <details class="gift-box"<?= $giftOld || isset($errors['gift_name']) || isset($errors['gift_phone']) ? ' open' : '' ?>>
          <summary>🎁 <?= e(t('ابعته هدية لحد بتحبه', 'Send it as a gift')) ?></summary>
          <label class="check">
            <input type="checkbox" name="gift" value="1"<?= $giftOld ? ' checked' : '' ?>>
            <span><?= e(t('أيوة، الطلب ده هدية', 'Yes, this order is a gift')) ?><?= $wrapFee > 0 ? ' — ' . e(t('تغليف هدية', 'gift wrap')) . ' ' . e(money_short_l($wrapFee)) : '' ?></span>
          </label>
          <p class="hint"><?= e(t('هنوصّلها على العنوان اللي فوق من غير أي أسعار جوه العلبة، وهنكلمك تحوّل المبلغ (InstaPay أو محفظة) قبل ما نبعتها علشان المستلم مايدفعش حاجة.', 'We deliver to the address above with no prices inside, and call you to pay first so the recipient pays nothing.')) ?></p>
          <div class="field">
            <label for="gift_name"><?= e(t('اسم اللي هتوصله الهدية', 'Recipient name')) ?></label>
            <input id="gift_name" name="gift_name" maxlength="60" autocomplete="off" value="<?= e(old('gift_name')) ?>">
            <?php if (isset($errors['gift_name'])): ?><p class="field-error"><?= e($errors['gift_name']) ?></p><?php endif; ?>
          </div>
          <div class="field">
            <label for="gift_phone"><?= e(t('موبايله', 'Recipient phone')) ?></label>
            <input id="gift_phone" name="gift_phone" type="tel" inputmode="numeric" maxlength="20" autocomplete="off" value="<?= e(old('gift_phone')) ?>" placeholder="01xxxxxxxxx">
            <?php if (isset($errors['gift_phone'])): ?><p class="field-error"><?= e($errors['gift_phone']) ?></p><?php endif; ?>
          </div>
          <div class="field">
            <label for="gift_message"><?= e(t('رسالة على الكارت', 'Card message')) ?> <span class="opt"><?= e(t('اختياري')) ?></span></label>
            <textarea id="gift_message" name="gift_message" rows="2" maxlength="200" placeholder="<?= e(t('كل سنة وانت طيب يا صاحبي ☕', 'Happy birthday ☕')) ?>"><?= e(old('gift_message')) ?></textarea>
          </div>
          <?php if (isset($errors['fulfilment'])): ?><p class="field-error"><?= e($errors['fulfilment']) ?></p><?php endif; ?>
        </details>
      <?php endif; ?>

      <div class="field">
        <label for="note"><?= e(t('أي ملاحظة')) ?> <span class="opt"><?= e(t('اختياري')) ?></span></label>
        <textarea id="note" name="note" rows="2" maxlength="300" placeholder="<?= e(t('اطحنوا البن ناعم، أو ميعاد يناسبك للتوصيل')) ?>"><?= e(old('note')) ?></textarea>
      </div>

      <button class="btn btn-main btn-block"><?= e($codeOn ? t('ابعتلي الكود') : t('أكّد الطلب')) ?></button>
      <p class="hint"><?= e(t('الدفع كاش وانت بتستلم. مابناخدش أي بيانات فيزا ولا محافظ.')) ?></p>
    </form>
  <?php endif; ?>

  <aside class="summary" data-summary data-subtotal="<?= (int) $afterCut ?>" data-fee="0">
    <h2><?= e(t('طلبك')) ?></h2>
    <ul class="mini-list">
      <?php foreach ($lines as $line): ?>
        <li>
          <span><?= e(tr_name($line['product'])) ?> — <?= e(qty_label_l($line['product'], (int) $line['qty'])) ?></span>
          <b><?= e(money_l((int) $line['amount'])) ?></b>
        </li>
      <?php endforeach; ?>
    </ul>
    <dl>
      <div><dt><?= e(t('المنتجات')) ?></dt><dd><?= e(money_l($subtotal)) ?></dd></div>
      <?php if ($discount > 0): ?>
        <div class="sum-cut"><dt><?= e(t('خصم')) ?> <?= e((string) $coupon['code']) ?></dt><dd>− <?= e(money_l($discount)) ?></dd></div>
      <?php endif; ?>
      <div><dt><?= e(t('التوصيل')) ?></dt><dd data-fee-cell><?= $freeNow ? 'مجاني' : e(delivery_range_text_l()) ?></dd></div>
      <div class="sum-total"><dt><?= e(t('الإجمالي قبل التوصيل')) ?></dt><dd data-grand><?= e(money_l($afterCut)) ?></dd></div>
    </dl>
    <p class="summary-note"><?= e(t('سعر التوصيل بيتحدد على حسب مكانك وبيظهر بعد التأكيد. لو هتاخده من الفرع مفيش توصيل أصلاً.')) ?></p>
  </aside>
</div>
