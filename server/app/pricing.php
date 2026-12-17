<?php
declare(strict_types=1);

/* ===========================================================
   التوصيل بالمسافة، أكواد الخصم، مواعيد العمل، ونقاط الولاء
   =========================================================== */

/** شرايح التوصيل: "كيلومتر:سعر|..." مرتّبة من الأقرب للأبعد. */
function delivery_bands(): array
{
    $raw   = setting('delivery_bands', '3:2000|6:3500|10:5500|99:8000');
    $bands = [];
    foreach (explode('|', $raw) as $part) {
        $bits = explode(':', trim($part));
        if (count($bits) !== 2) {
            continue;
        }
        $km  = (float) $bits[0];
        $fee = (int) $bits[1];
        if ($km > 0 && $fee >= 0) {
            $bands[] = ['km' => $km, 'fee' => $fee];
        }
    }
    if ($bands === []) {
        $bands = [['km' => 99, 'fee' => setting_int('delivery_default', 3500)]];
    }
    usort($bands, static fn($a, $b) => $a['km'] <=> $b['km']);
    return $bands;
}

/** أقل وأكبر سعر توصيل، للعرض قبل الطلب. */
function delivery_range(): array
{
    $fees = array_column(delivery_bands(), 'fee');
    return [min($fees), max($fees)];
}

function delivery_range_text(): string
{
    [$min, $max] = delivery_range();
    if ($min === $max) {
        return money_short($min);
    }
    return 'من ' . money_short($min) . ' لـ ' . money_short($max);
}

/** سعر التوصيل الفعلي حسب بُعد العميل عن الفرع. */
function delivery_fee_for(int $branch, ?float $lat, ?float $lng, string $fulfilment): array
{
    if ($fulfilment === 'pickup') {
        return [0, null];
    }
    if ($lat === null || $lng === null) {
        return [setting_int('delivery_default', 3500), null];
    }
    $b  = branch_info($branch);
    $km = haversine_km($b['lat'], $b['lng'], $lat, $lng) * 1.35;
    foreach (delivery_bands() as $band) {
        if ($km <= $band['km']) {
            return [$band['fee'], round($km, 1)];
        }
    }
    $last = delivery_bands();
    return [(int) end($last)['fee'], round($km, 1)];
}

/* ---------------- مواعيد العمل ---------------- */

/** هل الفرع فاتح دلوقتي؟ */
function shop_open(): bool
{
    $from = setting('open_from', '09:00');
    $to   = setting('open_to', '04:00');
    $now  = (int) date('G') * 60 + (int) date('i');
    $mins = static function (string $hhmm): int {
        $bits = explode(':', $hhmm);
        return ((int) ($bits[0] ?? 0)) * 60 + ((int) ($bits[1] ?? 0));
    };
    $start = $mins($from);
    $end   = $mins($to);
    if ($end === $start) {
        return true; // ٢٤ ساعة
    }
    if ($end < $start) {
        // بيقفل بعد منتصف الليل
        return $now >= $start || $now < $end;
    }
    return $now >= $start && $now < $end;
}

/** الساعة بصيغة ١٢ ساعة بالعربي: 09:00 ← ٩ الصبح، 16:00 ← ٤ العصر. */
function clock_ar(string $hhmm): string
{
    [$h, $m] = array_pad(explode(':', $hhmm), 2, '00');
    $h = (int) $h;
    $m = (int) $m;
    $part = match (true) {
        $h === 0  => 'بعد نص الليل',
        $h < 5    => 'بعد نص الليل',
        $h < 12   => 'الصبح',
        $h === 12 => 'الضهر',
        $h < 16   => 'الضهر',
        $h < 19   => 'العصر',
        default   => 'بالليل',
    };
    $h12 = $h % 12;
    if ($h12 === 0) {
        $h12 = 12;
    }
    $digits = ['0' => '٠', '1' => '١', '2' => '٢', '3' => '٣', '4' => '٤', '5' => '٥', '6' => '٦', '7' => '٧', '8' => '٨', '9' => '٩'];
    $num = strtr((string) $h12, $digits);
    if ($m > 0) {
        $num .= ':' . strtr(str_pad((string) $m, 2, '0', STR_PAD_LEFT), $digits);
    }
    return $num . ' ' . $part;
}

/** «من ٩ الصبح لـ ٤ بعد نص الليل» — بتتقرا من الإعدادات دايمًا. */
function hours_text(): string
{
    return 'من ' . clock_ar(setting('open_from', '09:00')) . ' لـ ' . clock_ar(setting('open_to', '04:00'));
}

/** نسخة قصيرة للكروت: «٩ ص — ٤ ص». */
function hours_short(): string
{
    $fmt = static function (string $hhmm): string {
        [$h] = array_pad(explode(':', $hhmm), 2, '00');
        $h   = (int) $h;
        $mark = $h < 12 ? 'ص' : 'م';
        $h12 = $h % 12;
        if ($h12 === 0) {
            $h12 = 12;
        }
        return strtr((string) $h12, ['0' => '٠', '1' => '١', '2' => '٢', '3' => '٣', '4' => '٤', '5' => '٥', '6' => '٦', '7' => '٧', '8' => '٨', '9' => '٩']) . ' ' . $mark;
    };
    return $fmt(setting('open_from', '09:00')) . ' — ' . $fmt(setting('open_to', '04:00'));
}

/** هل الطلب متوقف دلوقتي بسبب المواعيد؟ */
function orders_paused(): bool
{
    return setting_int('closed_blocks_orders', 1) === 1 && !shop_open();
}

/* ---------------- أكواد الخصم ---------------- */

function coupon_find(string $code): ?array
{
    $code = mb_strtoupper(trim($code));
    if ($code === '') {
        return null;
    }
    $row = one('SELECT * FROM coupons WHERE code = ? AND active = 1', [$code]);
    if ($row !== null) {
        return $row;
    }
    // كود «ادعي صاحبك» بيمشي في نفس طريق الكوبونات
    $ref = ref_find($code);
    return $ref !== null ? ref_coupon($ref) : null;
}

/** التحقق من الكود على سلة معيّنة. يرجع [ok, couponOrNull, message]. */
function coupon_check(string $code, int $subtotal, int $branch): array
{
    $row = coupon_find($code);
    if ($row === null) {
        return [false, null, 'الكود ده مش موجود أو انتهى.'];
    }
    $now = now();
    if (!empty($row['starts_at']) && $now < (int) $row['starts_at']) {
        return [false, null, 'الكود ده لسه مابدأش.'];
    }
    if (!empty($row['ends_at']) && $now > (int) $row['ends_at']) {
        return [false, null, 'الكود ده خلصت مدته.'];
    }
    if ((int) $row['max_uses'] > 0 && (int) $row['used_count'] >= (int) $row['max_uses']) {
        return [false, null, 'الكود ده خلص عدد استخدامه.'];
    }
    if ((int) $row['branch'] !== 0 && (int) $row['branch'] !== $branch) {
        return [false, null, 'الكود ده لفرع تاني.'];
    }
    if ((int) $row['min_order'] > 0 && $subtotal < (int) $row['min_order']) {
        return [false, null, 'الكود ده للطلبات من ' . money_short((int) $row['min_order']) . ' وفوق.'];
    }
    return [true, $row, 'الخصم اتطبّق.'];
}

/** قيمة الخصم بالقرش. */
function coupon_amount(array $coupon, int $subtotal): int
{
    if (($coupon['kind'] ?? 'percent') === 'fixed') {
        return min((int) $coupon['value'], $subtotal);
    }
    $percent = max(0, min(100, (int) $coupon['value']));
    return (int) floor($subtotal * $percent / 100);
}

function coupon_label(array $coupon): string
{
    if (!empty($coupon['referrer_id'])) {
        return 'هدية من صاحبك: ' . (($coupon['kind'] ?? 'percent') === 'fixed' ? money_short((int) $coupon['value']) : (int) $coupon['value'] . '%') . ' خصم';
    }
    return ($coupon['kind'] ?? 'percent') === 'fixed'
        ? money_short((int) $coupon['value']) . ' خصم'
        : (int) $coupon['value'] . '% خصم';
}

/** الكود المحفوظ في الجلسة، بعد إعادة التحقق منه. */
function active_coupon(int $subtotal, int $branch): ?array
{
    $code = (string) ($_SESSION['coupon'] ?? '');
    if ($code === '') {
        return null;
    }
    [$ok, $row] = coupon_check($code, $subtotal, $branch);
    if (!$ok) {
        unset($_SESSION['coupon']);
        return null;
    }
    return $row;
}

/* ---------------- نقاط الولاء ---------------- */

function loyalty_on(): bool
{
    return setting_int('loyalty_on', 1) === 1;
}

function stamps_needed(): int
{
    return max(2, setting_int('stamps_per_reward', 5));
}

/** ختم بعد كل طلب، ومكافأة كل ما الأختام تكمل. */
function loyalty_add_stamp(int $customerId): void
{
    if (!loyalty_on()) {
        return;
    }
    $need = max(1, stamps_needed());
    // الزيادة بتتعمل جوه الداتابيز في خطوة واحدة، مش «اقرا وبعدين اكتب»،
    // علشان ختمين في نفس اللحظة ما يضيعش واحد فيهم
    q(
        'UPDATE customers
            SET rewards = rewards + ((stamps + 1) / ?),
                stamps  = (stamps + 1) % ?
          WHERE id = ?',
        [$need, $need, $customerId]
    );
}

/* ================= وضع الافتتاح (صفحة العدّاد) ================= */

/** معاد الافتتاح كـtimestamp، أو 0 لو مش متحدد. */
function soon_target(): int
{
    $raw = trim(setting('soon_at', ''));
    if ($raw === '') {
        return 0;
    }
    $ts = strtotime(str_replace('T', ' ', $raw));
    return $ts === false ? 0 : $ts;
}

/** صفحة العدّاد شغّالة للزوار دلوقتي ولا لأ. */
function soon_on(): bool
{
    if (setting_int('soon', 0) !== 1) {
        return false;
    }
    // لو المعاد عدّى والفتح التلقائي مفعّل، الموقع يفتح لوحده
    $target = soon_target();
    if (setting_int('soon_auto', 1) === 1 && $target > 0 && $target <= time()) {
        return false;
    }
    return true;
}

/** [الثواني الفاضلة، مدة العدّ كلها] — بتتحسب في السيرفر. */
function soon_countdown(): array
{
    $target = soon_target();
    $now    = time();
    $left   = $target > 0 ? max(0, $target - $now) : 7 * 86400;

    $from = (int) setting('soon_from', '0');
    $span = ($target > 0 && $from > 0 && $target > $from) ? $target - $from : 7 * 86400;

    return [$left, max(60, $span)];
}

/* ================= طحن البن ================= */

/**
 * اختيارات الطحن المتاحة: [slug => اسم].
 *
 * @return array<string,string>
 */
function grind_options(): array
{
    $raw = (string) setting('grind_options', '');

    // بيقبل أي شكل: سطر لكل اختيار، أو مفصولين بـ | أو ، أو فاصلة عادية.
    // والاسم لوحده كفاية — الكود بيتولّد لوحده لو مكتبتوش.
    $parts = preg_split('~[\r\n|،,]+~u', $raw) ?: [];
    $out   = [];

    foreach ($parts as $part) {
        $part = trim((string) $part);
        if ($part === '') {
            continue;
        }

        $slug  = '';
        $label = $part;

        // الشكل الصريح: كود:الاسم — بس بشرط الكود يكون إنجليزي فعلاً،
        // عشان كلام زي «تركي: ناعم» ميتقراش غلط
        if (str_contains($part, ':')) {
            [$maybe, $rest] = explode(':', $part, 2);
            $maybe = trim($maybe);
            $rest  = trim($rest);
            if ($rest !== '' && preg_match('/^[A-Za-z0-9_-]+$/', $maybe) === 1) {
                $slug  = strtolower($maybe);
                $label = $rest;
            }
        }

        if ($slug === '') {
            // اسم عربي أو أي كلام تاني: بنولّد كود ثابت منه
            $ascii = preg_replace('/[^a-z0-9]+/', '-', strtolower($label)) ?? '';
            $ascii = trim((string) $ascii, '-');
            $slug  = $ascii !== '' ? $ascii : 'g' . substr(md5($label), 0, 8);
        }

        if (!isset($out[$slug])) {
            $out[$slug] = $label;
        }
    }

    return $out;
}

function needs_grind(array $product): bool
{
    return (int) ($product['grind'] ?? 0) === 1 && grind_options() !== [];
}

/** اسم الطحن من الكود، أو null. */
function grind_label(?string $slug): ?string
{
    if ($slug === null || $slug === '') {
        return null;
    }
    $options = grind_options();
    // لو الأدمن غيّر الاختيارات والطلب كان بيتعمل في نفس اللحظة، منضيّعش المعلومة
    return $options[$slug] ?? $slug;
}

/** أول اختيار كافتراضي. */
function grind_default(): string
{
    $options = grind_options();
    return (string) (array_key_first($options) ?? '');
}
