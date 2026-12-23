<?php
$channel = otp_channel();
$mask    = static fn(string $name): string => setting($name) !== '' ? '********' : '';
?>
<form class="block form-wide" method="post" action="<?= e(r('admin.settings.save')) ?>">
  <?= csrf_field() ?>

  <section class="setting-group">
    <h2>قناة تأكيد الطلبات</h2>
    <p class="muted">العميل بياخد كود من ٦ أرقام قبل ما الطلب يتسجّل، وبنبعتله نفس القناة لما تتغيّر حالة الطلب.</p>
    <label class="check-line">
      <input type="checkbox" name="order_code" value="1"<?= order_code_on() ? ' checked' : '' ?>>
      <span><b>تأكيد الطلب بكود</b> — لو شيلت العلامة، الطلب بيتسجّل على طول من غير كود (في الموقع والتطبيق). رجّعها لما خدمة الرسايل تشتغل.</span>
    </label>
    <div class="choice choice-grid">
      <?php foreach (['whatsapp' => 'واتساب', 'sms' => 'رسائل SMS', 'email' => 'إيميل', 'log' => 'وضع التجربة'] as $key => $label): ?>
        <label class="choice-item">
          <input type="radio" name="otp_channel" value="<?= e($key) ?>"<?= $channel === $key ? ' checked' : '' ?>>
          <span>
            <b><?= e($label) ?></b>
            <small><?= e([
                'whatsapp' => 'WhatsApp Cloud API من فيسبوك',
                'sms'      => 'أي بوابة SMS بتشتغل برابط HTTP',
                'email'    => 'السيرفر أو حساب SMTP',
                'log'      => 'الكود يتسجّل في سجل الرسائل، للتجربة بس',
            ][$key]) ?></small>
          </span>
        </label>
      <?php endforeach; ?>
    </div>
  </section>

  <section class="setting-group">
    <h2>واتساب</h2>
    <p class="muted">من لوحة Meta for Developers: رقم المرسل (Phone number ID) والتوكن الدائم.</p>
    <div class="grid-2">
      <div class="field">
        <label for="wa_phone_id">Phone number ID</label>
        <input id="wa_phone_id" name="wa_phone_id" maxlength="40" value="<?= e(setting('wa_phone_id')) ?>" autocomplete="off">
      </div>
      <div class="field">
        <label for="wa_token">التوكن الدائم</label>
        <input id="wa_token" name="wa_token" type="password" maxlength="400" placeholder="<?= e($mask('wa_token')) ?>" autocomplete="off">
      </div>
      <div class="field">
        <label for="wa_template">اسم القالب المعتمد <span class="opt">اختياري</span></label>
        <input id="wa_template" name="wa_template" maxlength="60" value="<?= e(setting('wa_template')) ?>" autocomplete="off">
      </div>
      <div class="field">
        <label for="wa_kind">نوع القالب</label>
        <select id="wa_kind" name="wa_kind">
          <option value="auth"<?= setting('wa_kind', 'auth') === 'auth' ? ' selected' : '' ?>>تحقق (Authentication) — فيه زرار نسخ الكود</option>
          <option value="plain"<?= setting('wa_kind', 'auth') === 'plain' ? ' selected' : '' ?>>عادي (Utility) — من غير زرار</option>
        </select>
        <small class="hint">لو عملت القالب من نوع Authentication سيبها على «تحقق».</small>
      </div>
      <div class="field">
        <label for="wa_lang">لغة القالب</label>
        <input id="wa_lang" name="wa_lang" maxlength="10" value="<?= e(setting('wa_lang', 'ar')) ?>">
      </div>
    </div>
    <p class="hint">من غير قالب معتمد، واتساب بيسمح بالرسائل النصية بس خلال ٢٤ ساعة من آخر رسالة من العميل. لأكواد التأكيد اعمل قالب نوع Authentication.</p>
  </section>

  <section class="setting-group">
    <h2>رسائل SMS</h2>
    <label class="check-line">
      <input type="checkbox" name="signup_code" value="1"<?= signup_code_on() ? ' checked' : '' ?>>
      <span><b>تأكيد الرقم برسالة عند إنشاء حساب على الموقع</b> — العميل بيوصله كود SMS ولازم يكتبه قبل ما الحساب يتفتح.</span>
    </label>
    <?php $bal = zadx_balance(); if ($bal !== null): ?>
      <p class="notice">رصيد الرسايل: <b><?= (int) $bal['left'] ?></b> من <?= (int) $bal['quota'] ?><?= $bal['expires'] !== '' ? ' — الباقة لحد ' . e(substr($bal['expires'], 0, 10)) : '' ?></p>
    <?php endif; ?>
    <fieldset class="field">
      <legend>البوابة</legend>
      <label class="choice-inline"><input type="radio" name="sms_provider" value="zadx"<?= setting('sms_provider') === 'zadx' ? ' checked' : '' ?>> ZADX</label>
      <label class="choice-inline"><input type="radio" name="sms_provider" value="url"<?= setting('sms_provider') !== 'zadx' ? ' checked' : '' ?>> بوابة تانية برابط</label>
    </fieldset>
    <div class="grid-2">
      <div class="field">
        <label for="zadx_key">ZADX — X-API-KEY</label>
        <input id="zadx_key" name="zadx_key" type="password" maxlength="200" placeholder="<?= e($mask('zadx_key')) ?>" autocomplete="off">
      </div>
      <div class="field">
        <label for="zadx_secret">ZADX — X-API-SECRET</label>
        <input id="zadx_secret" name="zadx_secret" type="password" maxlength="200" placeholder="<?= e($mask('zadx_secret')) ?>" autocomplete="off">
      </div>
      <div class="field">
        <label for="zadx_template">رقم قالب الكود (Template ID) <span class="opt">اختياري</span></label>
        <input id="zadx_template" name="zadx_template" class="num" inputmode="numeric" maxlength="12" value="<?= e(setting('zadx_template')) ?>">
      </div>
    </div>
    <p class="muted">لو اخترت «بوابة تانية برابط»: حط رابط البوابة بتاعتك. المتغيرات دي بتتبدّل وقت الإرسال: <code>{phone}</code> و<code>{phone_intl}</code> و<code>{text}</code> و<code>{sender}</code> و<code>{user}</code> و<code>{pass}</code>.</p>
    <div class="field">
      <label for="sms_url">رابط البوابة</label>
      <input id="sms_url" name="sms_url" maxlength="300" value="<?= e(setting('sms_url')) ?>" placeholder="https://api.smsmisr.com/v1/send?username={user}&password={pass}&to={phone}&message={text}" autocomplete="off">
    </div>
    <div class="field">
      <label for="sms_body">جسم الطلب JSON <span class="opt">سيبه فاضي لو البوابة بتستقبل GET</span></label>
      <textarea id="sms_body" name="sms_body" rows="2" maxlength="500" placeholder='{"to":"{phone_intl}","text":"{text}"}'><?= e(setting('sms_body')) ?></textarea>
    </div>
    <div class="grid-2">
      <div class="field">
        <label for="sms_sender">اسم المرسل</label>
        <input id="sms_sender" name="sms_sender" maxlength="40" value="<?= e(setting('sms_sender')) ?>">
      </div>
      <div class="field">
        <label for="sms_user">اسم المستخدم</label>
        <input id="sms_user" name="sms_user" maxlength="60" value="<?= e(setting('sms_user')) ?>" autocomplete="off">
      </div>
      <div class="field">
        <label for="sms_pass">الباسورد أو المفتاح</label>
        <input id="sms_pass" name="sms_pass" type="password" maxlength="200" placeholder="<?= e($mask('sms_pass')) ?>" autocomplete="off">
      </div>
      <div class="field">
        <label for="sms_auth_header">ترويسة إضافية <span class="opt">اختياري</span></label>
        <input id="sms_auth_header" name="sms_auth_header" type="password" maxlength="300" placeholder="<?= e($mask('sms_auth_header')) ?>" autocomplete="off">
      </div>
    </div>
  </section>

  <section class="setting-group">
    <h2>الإيميل</h2>
    <p class="muted">سيب خانة السيرفر فاضية علشان يستخدم بريد الاستضافة نفسه.</p>
    <div class="grid-2">
      <div class="field">
        <label for="smtp_host">سيرفر SMTP</label>
        <input id="smtp_host" name="smtp_host" maxlength="120" value="<?= e(setting('smtp_host')) ?>" placeholder="smtp.gmail.com" autocomplete="off">
      </div>
      <div class="field">
        <label for="smtp_port">البورت</label>
        <input id="smtp_port" class="num" name="smtp_port" type="number" min="0" max="65535" value="<?= e(setting('smtp_port', '587')) ?>">
      </div>
      <div class="field">
        <label for="smtp_secure">التشفير</label>
        <select id="smtp_secure" name="smtp_secure">
          <?php foreach (['tls' => 'STARTTLS (587)', 'ssl' => 'SSL (465)', 'none' => 'بدون'] as $k => $l): ?>
            <option value="<?= e($k) ?>"<?= setting('smtp_secure', 'tls') === $k ? ' selected' : '' ?>><?= e($l) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="field">
        <label for="grind_options">اختيارات طحن البن</label>
        <textarea id="grind_options" name="grind_options" rows="6" maxlength="600" autocomplete="off" dir="auto"
          placeholder="حبوب زي ما هي&#10;تركي — ناعم جدًا&#10;إسبريسو&#10;فلتر / V60&#10;فرنش برس — خشن"><?= e(setting('grind_options')) ?></textarea>
        <small class="hint">اكتب كل طحنة في سطر لوحدها، زي المكتوب في الخانة. سيبها فاضية لو مش عايز اختيار طحن خالص — ولو كتبت طحنة واحدة بس، العميل مش هيبقى قدامه اختيار.</small>
      </div>
      <div class="field">
        <label for="welcome_coupon">كوبون الترحيب <span class="opt">اختياري</span></label>
        <input id="welcome_coupon" name="welcome_coupon" maxlength="24" value="<?= e(setting('welcome_coupon')) ?>" placeholder="WELCOME10" autocomplete="off">
        <small class="hint">بيتبعت في رسالة الترحيب لكل عميل جديد. لازم يكون معمول في «أكواد الخصم» وشغّال.</small>
      </div>
      <div class="field">
        <label for="fb_pixel">Meta Pixel ID <span class="opt">اختياري</span></label>
        <input id="fb_pixel" name="fb_pixel" maxlength="30" value="<?= e(setting('fb_pixel')) ?>" placeholder="١٥ رقم من Events Manager" autocomplete="off" inputmode="numeric">
        <small class="hint">بيخلي إعلانات فيسبوك تعرف مين اشترى وتدوّر على زيّه. سيبه فاضي لو مش بتعلن.</small>
      </div>
      <div class="field">
        <label for="site_url">رابط الموقع في الرسايل</label>
        <input id="site_url" name="site_url" maxlength="120" value="<?= e(setting('site_url')) ?>" placeholder="https://badralden.com" autocomplete="off">
        <small class="hint">بيظهر في رسايل الترحيب واسترجاع كلمة المرور.</small>
      </div>
      <div class="field">
        <label for="smtp_from">الإيميل المرسل منه</label>
        <input id="smtp_from" name="smtp_from" type="email" maxlength="120" value="<?= e(setting('smtp_from')) ?>" autocomplete="off">
      </div>
      <div class="field">
        <label for="smtp_user">اسم المستخدم</label>
        <input id="smtp_user" name="smtp_user" maxlength="120" value="<?= e(setting('smtp_user')) ?>" autocomplete="off">
      </div>
      <div class="field">
        <label for="smtp_pass">الباسورد</label>
        <input id="smtp_pass" name="smtp_pass" type="password" maxlength="200" placeholder="<?= e($mask('smtp_pass')) ?>" autocomplete="off">
      </div>
    </div>
  </section>

  <section class="setting-group">
    <h2>الفروع والتوصيل</h2>
    <p class="muted">العنوان بيظهر للعميل، والإحداثيات بنحسب بيها وقت التوصيل. تقدر تاخدهم من جوجل ماب: دوس مطوّل على مكان الفرع وانسخ الرقمين. تأكد إن الدبوس على الفرع بالظبط علشان الوقت يطلع صح.</p>
    <?php foreach (branches() as $bid => $bb): ?>
      <h3>فرع <?= e($bb['name']) ?></h3>
      <div class="field">
        <label for="addr-<?= (int) $bid ?>">العنوان</label>
        <input id="addr-<?= (int) $bid ?>" name="branch_address[<?= (int) $bid ?>]" maxlength="200" value="<?= e(branch_info((int) $bid)['area']) ?>">
      </div>
      <div class="grid-2">
        <div class="field">
          <label for="map-<?= (int) $bid ?>">رابط جوجل ماب</label>
          <input id="map-<?= (int) $bid ?>" name="branch_map[<?= (int) $bid ?>]" maxlength="300" value="<?= e(branch_info((int) $bid)['map']) ?>">
        </div>
        <div class="field">
          <label for="lat-<?= (int) $bid ?>">خط العرض (Latitude)</label>
          <input id="lat-<?= (int) $bid ?>" class="num" name="branch_lat[<?= (int) $bid ?>]" value="<?= e((string) branch_info((int) $bid)['lat']) ?>">
        </div>
        <div class="field">
          <label for="lng-<?= (int) $bid ?>">خط الطول (Longitude)</label>
          <input id="lng-<?= (int) $bid ?>" class="num" name="branch_lng[<?= (int) $bid ?>]" value="<?= e((string) branch_info((int) $bid)['lng']) ?>">
        </div>
      </div>
    <?php endforeach; ?>

    <h3>سعر التوصيل بالمسافة</h3>
    <p class="muted">العميل بيشوف «<?= e(delivery_range_text()) ?> على حسب مكانك»، والسعر الفعلي بيتحسب بعد التأكيد من بُعده عن الفرع.</p>
    <div class="bands">
      <?php foreach (delivery_bands() as $i => $band): ?>
        <div class="band-row">
          <label class="sr-only" for="bk<?= (int) $i ?>">لحد كام كيلو</label>
          <input id="bk<?= (int) $i ?>" class="num" type="number" step="0.5" min="0.5" name="band_km[]" value="<?= e((string) $band['km']) ?>">
          <label class="sr-only" for="bf<?= (int) $i ?>">السعر</label>
          <input id="bf<?= (int) $i ?>" class="num" type="number" step="0.01" min="0" name="band_fee[]" value="<?= e(number_format($band['fee'] / 100, 2, '.', '')) ?>">
          <span>لحد <?= e((string) $band['km']) ?> كم = <?= e(money_short($band['fee'])) ?></span>
        </div>
      <?php endforeach; ?>
      <div class="band-row">
        <input class="num" type="number" step="0.5" min="0" name="band_km[]" placeholder="كيلومتر">
        <input class="num" type="number" step="0.01" min="0" name="band_fee[]" placeholder="السعر">
        <span>شريحة جديدة</span>
      </div>
    </div>
    <div class="field">
      <label for="dfault">السعر لو العميل مابعتش لوكيشنه</label>
      <input id="dfault" class="num" type="number" step="0.01" min="0" name="delivery_default" value="<?= e(number_format(setting_int('delivery_default', 3500) / 100, 2, '.', '')) ?>">
    </div>

    <h3>حساب وقت التوصيل</h3>
    <p class="muted">لما تدوس «خرج للتوصيل» الموقع بيحسب الوقت ويبدأ العد عند العميل، وبيتحدّث كل ١٠ ثواني. لو حطيت مفتاح Google Maps هياخد الزمن الحقيقي بالزحمة، ومن غيره بيحسب بالمسافة ومتوسط السرعة.</p>
    <div class="grid-2">
      <div class="field">
        <label for="maps_provider">مزوّد حساب وقت التوصيل</label>
        <select id="maps_provider" name="maps_provider">
          <option value="tomtom"<?= setting('maps_provider', 'google') === 'tomtom' ? ' selected' : '' ?>>TomTom — مجاني من غير كارت، وبيحسب الزحمة</option>
          <option value="google"<?= setting('maps_provider', 'google') === 'google' ? ' selected' : '' ?>>Google Routes API — محتاج كارت</option>
        </select>
        <small class="hint">من غير مفتاح خالص الموقع بيحسب الوقت بالمسافة، وشغّال عادي.</small>
      </div>
      <div class="field">
        <label for="maps_key">مفتاح الخريطة <span class="opt">اختياري</span></label>
        <input id="maps_key" name="maps_api_key" type="password" maxlength="200" placeholder="<?= e($mask('maps_api_key')) ?>" autocomplete="off">
        <small class="hint">مفتاح المزوّد اللي فوق. TomTom: سجّل على developer.tomtom.com وخد المفتاح على طول.</small>
      </div>
      <div class="field">
        <label for="prep">وقت التجهيز بالدقايق</label>
        <input id="prep" class="num" type="number" min="0" max="240" name="prep_minutes" value="<?= e((string) setting_int('prep_minutes', 20)) ?>">
      </div>
      <div class="field">
        <label for="speed">متوسط سرعة المندوب (كم/ساعة)</label>
        <input id="speed" class="num" type="number" min="5" max="80" name="avg_speed_kmh" value="<?= e((string) setting_int('avg_speed_kmh', 22)) ?>">
      </div>
    </div>
  </section>

  <section class="setting-group">
    <h2>المتجر</h2>
    <div class="grid-2">
      <?php foreach (branches() as $id => $b): ?>
        <div class="field">
          <label for="fee-<?= (int) $id ?>">توصيل <?= e($b['name']) ?> (بالجنيه)</label>
          <input id="fee-<?= (int) $id ?>" class="num" type="number" step="0.01" min="0" name="delivery_fee[<?= (int) $id ?>]" value="<?= e(number_format(setting_int('delivery_fee_' . $id, 3000) / 100, 2, '.', '')) ?>">
        </div>
      <?php endforeach; ?>
      <div class="field">
        <label for="free_over">توصيل مجاني فوق</label>
        <input id="free_over" class="num" type="number" step="0.01" min="0" name="free_delivery_over" value="<?= e(number_format(setting_int('free_delivery_over', 0) / 100, 2, '.', '')) ?>">
      </div>
      <div class="field">
        <label for="min_order">أقل قيمة طلب</label>
        <input id="min_order" class="num" type="number" step="0.01" min="0" name="min_order" value="<?= e(number_format(setting_int('min_order', 0) / 100, 2, '.', '')) ?>">
      </div>
      <div class="field">
        <label for="wa_order">رقم واتساب الفرع <span class="opt">للعرض فقط</span></label>
        <input id="wa_order" name="whatsapp_order_number" maxlength="20" value="<?= e(setting('whatsapp_order_number')) ?>" placeholder="01012345678">
      </div>
    </div>
  </section>

  <section class="setting-group">
    <h2>زيادة البيع</h2>
    <p class="muted">كل ميزة ليها مفتاح. لو قفلتها بتختفي من الموقع والتطبيق على طول.</p>
    <?php $cronLast = setting_int('cron_last', 0); ?>
    <p class="muted">المهام التلقائية (الاشتراكات و«البن قرب يخلص»):
      <?= $cronLast > 0 ? 'آخر تشغيل ' . e(ar_date($cronLast)) . ' — ' . e(setting('cron_last_result', '')) : '<b>لسه مااشتغلتش</b>' ?></p>

    <h3>🤝 ادعي صاحبك</h3>
    <div class="grid-2">
      <label class="check-line"><input type="checkbox" name="ref_on" value="1"<?= ref_on() ? ' checked' : '' ?>> شغّال — كل عميل ليه كود، وصاحبه ياخد خصم على أول طلب، وهو ياخد ختم زيادة لما صاحبه يستلم</label>
      <div class="field">
        <label for="ref_kind">نوع خصم صاحبه</label>
        <select id="ref_kind" name="ref_kind">
          <option value="percent"<?= setting('ref_kind', 'percent') !== 'fixed' ? ' selected' : '' ?>>نسبة ٪</option>
          <option value="fixed"<?= setting('ref_kind', 'percent') === 'fixed' ? ' selected' : '' ?>>مبلغ ثابت</option>
        </select>
      </div>
      <div class="field">
        <label for="ref_value">النسبة ٪ <span class="opt">لو نسبة — من ١ لـ ٥٠</span></label>
        <input id="ref_value" class="num" type="number" min="1" max="50" name="ref_value" value="<?= (int) setting_int('ref_value', 10) ?>">
      </div>
      <div class="field">
        <label for="ref_value_fixed">المبلغ بالجنيه <span class="opt">لو مبلغ ثابت</span></label>
        <input id="ref_value_fixed" class="num" type="number" step="0.01" min="0" name="ref_value_fixed" value="<?= e(number_format(setting_int('ref_value_fixed', 3000) / 100, 2, '.', '')) ?>">
      </div>
    </div>

    <h3>🎁 الهدايا</h3>
    <div class="grid-2">
      <label class="check-line"><input type="checkbox" name="gift_on" value="1"<?= gift_on() ? ' checked' : '' ?>> العميل يقدر يبعت طلبه هدية لعنوان حد تاني مع رسالة</label>
      <div class="field">
        <label for="gift_wrap_fee">تغليف الهدية (بالجنيه) <span class="opt">٠ = ببلاش</span></label>
        <input id="gift_wrap_fee" class="num" type="number" step="0.01" min="0" name="gift_wrap_fee" value="<?= e(number_format(gift_wrap_fee() / 100, 2, '.', '')) ?>">
      </div>
    </div>

    <h3>🔁 اشتراك البن</h3>
    <div class="grid-2">
      <label class="check-line"><input type="checkbox" name="sub_on" value="1"<?= sub_on() ? ' checked' : '' ?>> العميل يشترك والطلب يتعمل لوحده كل فترة</label>
      <div class="field">
        <label for="sub_discount">خصم الاشتراك ٪ <span class="opt">٠ = من غير خصم</span></label>
        <input id="sub_discount" class="num" type="number" min="0" max="50" name="sub_discount" value="<?= (int) sub_discount() ?>">
      </div>
    </div>

    <h3>☕ «البن قرب يخلص»</h3>
    <div class="grid-2">
      <label class="check-line"><input type="checkbox" name="low_on" value="1"<?= low_on() ? ' checked' : '' ?>> إشعار للعميل لما البن اللي اشتراه يقرب يخلص (مرة واحدة لكل طلب)</label>
      <div class="field">
        <label for="low_days">الكيلو بيقعد كام يوم عند العميل</label>
        <input id="low_days" class="num" type="number" min="10" max="120" name="low_days_per_kg" value="<?= (int) low_days_per_kg() ?>">
      </div>
    </div>
  </section>

  <section class="setting-group">
    <h2>مواعيد العمل</h2>
    <p class="muted">بره المواعيد بيظهر للزوار إن الفرع قافل. تقدر تخلي الطلب يتوقف كمان.</p>
    <div class="grid-2">
      <div class="field">
        <label for="open_from">بنفتح</label>
        <input id="open_from" name="open_from" type="time" value="<?= e(setting('open_from', '09:00')) ?>">
      </div>
      <div class="field">
        <label for="open_to">بنقفل</label>
        <input id="open_to" name="open_to" type="time" value="<?= e(setting('open_to', '04:00')) ?>">
      </div>
    </div>
    <div class="switches">
      <label><input type="checkbox" name="closed_blocks_orders" value="1"<?= setting_int('closed_blocks_orders', 1) === 1 ? ' checked' : '' ?>> أوقف الطلبات بره المواعيد</label>
    </div>
  </section>

  <section class="setting-group">
    <h2>نقاط الولاء</h2>
    <div class="switches">
      <label><input type="checkbox" name="loyalty_on" value="1"<?= setting_int('loyalty_on', 1) === 1 ? ' checked' : '' ?>> فعّل كارت الولاء</label>
    </div>
    <div class="field">
      <label for="stamps">عدد الطلبات اللي تدّي مكافأة</label>
      <input id="stamps" class="num" type="number" min="2" max="20" name="stamps_per_reward" value="<?= e((string) setting_int('stamps_per_reward', 5)) ?>">
    </div>
    <p class="muted">العميل بيشوف أختامه في «طلباتي»، ولما تكمل بتظهرله مكافأة يستلمها من الفرع برقم موبايله.</p>
  </section>

  <section class="setting-group">
    <h2>وضع التطوير</h2>
    <p class="muted">لما تقفله، الزوار هيشوفوا صفحة «بنظبّط الموقع»، وإنت وأي حساب إدارة داخل هتشوفوا الموقع عادي وتكملوا شغل.</p>
    <div class="switches">
      <label><input type="checkbox" name="maintenance" value="1"<?= setting_int('maintenance', 0) === 1 ? ' checked' : '' ?>> اقفل الموقع للزوار مؤقتًا</label>
    </div>
    <div class="field">
      <label for="maint_note">الرسالة اللي تظهر للزوار <span class="opt">اختياري</span></label>
      <input id="maint_note" name="maintenance_note" maxlength="200" value="<?= e(setting('maintenance_note')) ?>" placeholder="بنحدّث الأسعار، ارجعلنا بعد شوية">
    </div>
  </section>

  <section class="setting-group">
    <h2>صفحة «قربنا نفتح»</h2>
    <p class="muted">
      لما تشغّلها، أي زائر هيشوف صفحة العدّاد بدل الموقع، وإنت وأي حساب إدارة داخل هتشوفوا الموقع عادي.
      أول ما توصل لمعاد الافتتاح، الموقع بيفتح لوحده من غير ما تعمل حاجة — أو اقفلها من هنا في أي وقت.
    </p>
    <div class="switches">
      <label><input type="checkbox" name="soon" value="1"<?= setting_int('soon', 0) === 1 ? ' checked' : '' ?>> ورّي الزوار صفحة العدّاد</label>
      <label><input type="checkbox" name="soon_auto" value="1"<?= setting_int('soon_auto', 1) === 1 ? ' checked' : '' ?>> افتح الموقع لوحده أول ما المعاد يجي</label>
      <label><input type="checkbox" name="app_open_when_soon" value="1"<?= setting_int('app_open_when_soon', 0) === 1 ? ' checked' : '' ?>> خلي تطبيق الموبايل شغّال حتى والعدّاد ظاهر (للمختبرين ومراجعة جوجل بلاي)</label>
    </div>
    <div class="field">
      <label for="soon_at">معاد الافتتاح</label>
      <input id="soon_at" type="datetime-local" name="soon_at" value="<?= e(setting('soon_at')) ?>">
      <p class="hint">بتوقيت القاهرة. سيبها فاضية والعدّاد هيشتغل ٧ أيام من ساعة ما تشغّله.</p>
    </div>
  </section>

  <div class="form-actions">
    <button class="btn btn-main">احفظ الإعدادات</button>
  </div>
</form>

<form class="block form-wide" method="post" action="<?= e(r('admin.test')) ?>">
  <?= csrf_field() ?>
  <h2>جرّب الإرسال</h2>
  <p class="muted">بنبعت رسالة تجربة بالقناة المحفوظة دلوقتي (<?= e(channel_label(otp_channel())) ?>).</p>
  <div class="field">
    <label for="target"><?= $channel === 'email' ? 'إيميل للتجربة' : 'رقم موبايل للتجربة' ?></label>
    <input id="target" name="target" maxlength="80" required>
  </div>
  <button class="btn btn-ghost">ابعت رسالة تجربة</button>
</form>
