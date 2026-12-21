<?php
declare(strict_types=1);

/**
 * بريد المحمصة — قالب HTML بهوية بدر الدين + نسخة نصية لأي برنامج بريد قديم.
 * كل الإرسال بيعدّي على send_email() في otp.php (SMTP أو mail()) وبيتسجّل في جدول messages.
 */

/** الرابط الأساسي للموقع في الرسايل. */
function mail_site_url(): string
{
    $url = trim((string) setting('site_url', ''));
    if ($url !== '' && preg_match('#^https?://#i', $url) === 1) {
        return rtrim($url, '/');
    }
    $host = preg_replace('/[^A-Za-z0-9.\-:]/', '', (string) ($_SERVER['HTTP_HOST'] ?? 'badralden.com'));
    return 'https://' . ($host === '' ? 'badralden.com' : $host);
}

/**
 * قالب الرسالة.
 *
 * @param array<int,string>              $paragraphs فقرات نصية
 * @param array{label:string,url:string} $cta        زرار (اختياري)
 * @param string                         $highlight  صندوق مميّز (كود مثلًا)
 */
function mail_html(string $heading, array $paragraphs, ?array $cta = null, string $highlight = '', string $footNote = ''): string
{
    $site = mail_site_url();
    $body = '';
    foreach ($paragraphs as $p) {
        $body .= '<p style="margin:0 0 14px;font-size:15px;line-height:1.85;color:#4a3426">' . e($p) . '</p>';
    }
    if ($highlight !== '') {
        $body .= '<div style="margin:22px 0;padding:18px 20px;background:#fdf3e6;border:1px dashed #e0b483;border-radius:14px;'
               . 'text-align:center;font-size:30px;letter-spacing:8px;font-weight:700;color:#2e1a10;direction:ltr">'
               . e($highlight) . '</div>';
    }
    if ($cta !== null) {
        $body .= '<p style="margin:26px 0 6px"><a href="' . e($cta['url']) . '" '
               . 'style="display:inline-block;background:#ed6a1e;color:#ffffff;text-decoration:none;'
               . 'padding:13px 30px;border-radius:999px;font-weight:700;font-size:15px">' . e($cta['label']) . '</a></p>';
    }
    if ($footNote !== '') {
        $body .= '<p style="margin:18px 0 0;font-size:13px;line-height:1.7;color:#8a7466">' . e($footNote) . '</p>';
    }

    return '<!DOCTYPE html><html lang="ar" dir="rtl"><head><meta charset="utf-8">'
        . '<meta name="viewport" content="width=device-width,initial-scale=1"><title>' . e($heading) . '</title></head>'
        . '<body style="margin:0;padding:0;background:#f7f1e6;font-family:-apple-system,Segoe UI,Tahoma,Arial,sans-serif">'
        . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f7f1e6;padding:28px 12px">'
        . '<tr><td align="center">'
        . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:560px;background:#fffdf8;'
        . 'border:1px solid #ecdcc5;border-radius:22px;overflow:hidden">'
        . '<tr><td style="background:#2e1a10;padding:18px 24px">'
        . '<table role="presentation" cellpadding="0" cellspacing="0" border="0"><tr>'
        . '<td style="padding-left:12px" valign="middle">'
        . '<img src="' . e($site) . '/assets/img/logo-round.png" width="52" height="52" alt="محمصة بدر الدين"'
        . ' style="display:block;width:52px;height:52px;border:0;border-radius:50%;outline:none;text-decoration:none">'
        . '</td>'
        . '<td valign="middle">'
        . '<div style="color:#ed6a1e;font-size:19px;font-weight:800;letter-spacing:1px;line-height:1.2">BADR ALDEN</div>'
        . '<div style="color:#f1e4d2;font-size:13.5px;line-height:1.5">محمصة بدر الدين</div>'
        . '</td>'
        . '</tr></table>'
        . '</td></tr>'
        . '<tr><td style="padding:28px 26px 30px">'
        . '<h1 style="margin:0 0 16px;font-size:21px;color:#2e1a10">' . e($heading) . '</h1>'
        . $body
        . '</td></tr>'
        . '<tr><td style="padding:16px 26px 22px;border-top:1px solid #f0e3d0;background:#fdf9f2">'
        . '<p style="margin:0;font-size:12.5px;line-height:1.8;color:#8a7466">'
        . 'محمصة بدر الدين — التجمع الخامس وزهراء المعادي<br>'
        . '<a href="' . e($site) . '" style="color:#ed6a1e;text-decoration:none">' . e($site) . '</a>'
        . '</p></td></tr>'
        . '</table></td></tr></table></body></html>';
}

/**
 * إرسال رسالة بريد مصمّمة. بيرجّع [ok, error].
 *
 * @param array<int,string>              $paragraphs
 * @param array{label:string,url:string} $cta
 */
function mail_send(
    string $to,
    string $subject,
    string $heading,
    array $paragraphs,
    ?array $cta = null,
    string $highlight = '',
    string $footNote = '',
    string $purpose = 'mail'
): array {
    $to = valid_email($to) ?? '';
    if ($to === '') {
        return [false, 'إيميل غير صحيح'];
    }

    $text = $heading . "\n\n" . implode("\n\n", $paragraphs);
    if ($highlight !== '') {
        $text .= "\n\n" . $highlight;
    }
    if ($cta !== null) {
        $text .= "\n\n" . $cta['label'] . ': ' . $cta['url'];
    }
    if ($footNote !== '') {
        $text .= "\n\n" . $footNote;
    }
    $text .= "\n\n— محمصة بدر الدين\n" . mail_site_url();

    $html = mail_html($heading, $paragraphs, $cta, $highlight, $footNote);

    $ok    = false;
    $error = null;
    try {
        [$ok, $error] = send_email($to, $subject, $text, $html);
    } catch (Throwable $e) {
        $error = $e->getMessage();
    }

    q(
        'INSERT INTO messages(channel, target, body, status, error, created_at) VALUES(?,?,?,?,?,?)',
        ['email', mb_substr($to, 0, 120), mb_substr($purpose . ' — ' . $subject . "\n" . $text, 0, 1000),
         $ok ? 'sent' : 'failed', $error !== null ? mb_substr((string) $error, 0, 400) : null, now()]
    );
    return [$ok, $error];
}

/** رسالة ترحيب لكل عميل جديد. */
function mail_welcome(array $customer): array
{
    $email = (string) ($customer['email'] ?? '');
    if (valid_email($email) === null) {
        return [false, 'لا يوجد إيميل'];
    }
    $name  = trim((string) ($customer['name'] ?? ''));
    $first = $name === '' ? 'يا فندم' : (explode(' ', $name)[0]);

    $lines = [
        'حسابك اتفتح خلاص. من دلوقتي تقدر تطلب لب ومكسرات وبن متحمّص في نفس اليوم، ويتبعتلك لحد باب البيت.',
        'عندك في الحساب: طلباتك كلها في مكان واحد، تتبع الطلب لحظة بلحظة، وإعادة أي طلب قديم بضغطة واحدة.',
        'بنحمّص كل يوم على دفعات صغيرة — يعني اللي بيوصلك طازة مش قاعد على الرف.',
    ];

    // كوبون أول طلب — بيتحط بس لو متظبط وشغّال
    $code = welcome_coupon();
    $gift = '';
    $note = 'لو مش انت اللي سجّلت، اتجاهل الرسالة دي أو كلّمنا على الفرع.';
    if ($code !== null) {
        $lines[] = 'وهدية أول طلب: اكتب الكود ده في السلة وخصمه بينزل على طول.';
        $gift    = $code['code'];
        $note    = coupon_words($code) . ' — ' . $note;
    }

    return mail_send(
        $email,
        'أهلًا بيك في محمصة بدر الدين 🧡',
        'أهلًا ' . $first . '، نوّرت المحمصة',
        $lines,
        ['label' => 'اطلب دلوقتي', 'url' => mail_site_url() . '/shop'],
        $gift,
        $note,
        'welcome'
    );
}

/** كود تغيير كلمة المرور. */
function mail_reset_code(string $email, string $code, int $minutes): array
{
    return mail_send(
        $email,
        'كود تغيير كلمة المرور — محمصة بدر الدين',
        'كود تغيير كلمة المرور',
        ['اكتب الكود ده في صفحة «نسيت كلمة المرور» علشان تعمل كلمة مرور جديدة.'],
        null,
        $code,
        'الكود صالح ' . $minutes . ' دقايق وميتديش لحد. لو مش انت اللي طلبته، متعملش حاجة — حسابك زي ما هو.',
        'reset'
    );
}

/** هل إعدادات البريد جاهزة؟ (SMTP مظبوط أو دالة mail شغّالة على السيرفر) */
function smtp_ready(): bool
{
    if (header_safe(setting('smtp_host')) !== '') {
        return true;
    }
    return function_exists('mail');
}

/** تغطية الإيميل في الشاشة: ah•••@gmail.com */
function mask_email(string $email): string
{
    $at = strpos($email, '@');
    if ($at === false) {
        return '•••';
    }
    $name = substr($email, 0, $at);
    $rest = substr($email, $at);
    $keep = mb_substr($name, 0, min(2, mb_strlen($name)));
    return $keep . '•••' . $rest;
}

/** تغطية الموبايل: 010•••1234 */
function mask_phone(string $phone): string
{
    $digits = preg_replace('/\D+/', '', $phone) ?? '';
    if (strlen($digits) < 7) {
        return '•••';
    }
    return substr($digits, 0, 3) . '•••' . substr($digits, -3);
}

/** كوبون الترحيب لو متظبط في الإعدادات ولسه شغّال. */
function welcome_coupon(): ?array
{
    $code = strtoupper(trim((string) setting('welcome_coupon', '')));
    if ($code === '') {
        return null;
    }
    $row = one('SELECT * FROM coupons WHERE UPPER(code) = ? AND active = 1', [$code]);
    if ($row === null) {
        return null;
    }
    if (!empty($row['ends_at']) && (int) $row['ends_at'] < now()) {
        return null;
    }
    return $row;
}

/** وصف الكوبون بالعامية: «خصم ١٠٪ على أول طلب من ١٥٠ جنيه». */
function coupon_words(array $c): string
{
    $amount = ($c['kind'] ?? 'percent') === 'percent'
        ? ((int) $c['value']) . '٪'
        : money((int) $c['value']);
    $words = 'الكود بيخصم ' . $amount;
    if ((int) ($c['min_order'] ?? 0) > 0) {
        $words .= ' على الطلبات من ' . money((int) $c['min_order']) . ' وفوق';
    }
    if (!empty($c['ends_at'])) {
        $words .= '، وساري لحد ' . date('Y/m/d', (int) $c['ends_at']);
    }
    return $words;
}
