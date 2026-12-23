<?php
declare(strict_types=1);

/* ===========================================================
   قنوات الإرسال: واتساب، SMS، إيميل، أو وضع التجربة (سجل داخلي)
   كل محاولة تتسجّل في جدول messages علشان تتابعها من اللوحة.
   =========================================================== */

function otp_channel(): string
{
    $c = setting('otp_channel', 'log');
    return in_array($c, ['log', 'sms', 'whatsapp', 'email'], true) ? $c : 'log';
}

/**
 * لما الكود مقفول مفيش حاجة بتثبت إن الرقم حقيقي، فبنحدّ عدد الطلبات
 * من نفس الجهاز/الشبكة علشان محدش يغرق الفروع بطلبات وهمية.
 */
function order_nocode_ok(string $who): bool
{
    return order_code_on() || rate_limit('order-nocode:' . $who, 8, 3600);
}

/** تأكيد رقم الموبايل برسالة عند إنشاء حساب على الموقع (من الإعدادات). */
function signup_code_on(): bool
{
    return setting('signup_code', '0') === '1';
}

/** القناة اللي بيروح عليها كود إنشاء الحساب: SMS لو مظبوطة، وإلا قناة التأكيد العامة. */
function signup_via(): string
{
    return sms_ready() ? 'sms' : otp_channel();
}

function sms_ready(): bool
{
    return setting('sms_provider') === 'zadx'
        ? setting('zadx_key') !== '' && setting('zadx_secret') !== ''
        : setting('sms_url') !== '';
}

/** تأكيد الطلب بكود شغّال؟ لو مقفول الطلب بيتسجّل على طول (من الإعدادات). */
function order_code_on(): bool
{
    return setting('order_code', '1') !== '0';
}

function channel_label(string $c): string
{
    return [
        'log'      => 'وضع التجربة (الكود يظهر في سجل الرسائل)',
        'sms'      => 'رسائل SMS',
        'whatsapp' => 'واتساب',
        'email'    => 'إيميل',
    ][$c] ?? $c;
}

/** توليد كود وإرساله. يرجع [ok, message]. */
function otp_send(string $phone, ?string $email = null, ?string $via = null, string $purpose = 'order'): array
{
    $limits = app_config('limits');
    if (!rate_limit('otp:' . $phone, $limits['otp_per_hour'], 3600)) {
        return [false, 'طلبت الكود مرات كتير. استنى شوية وجرّب تاني.'];
    }
    if (!rate_limit('otp-ip:' . client_ip(), $limits['otp_per_hour'] * 4, 3600)) {
        return [false, 'طلبات كتير من نفس الجهاز. استنى شوية.'];
    }

    // رصيد الرسايل محدود: حد إضافي لأكواد إنشاء الحساب علشان محدش يصرفه بأرقام عشوائية
    if ($purpose === 'signup' && (!rate_limit('otp-signup-ip:' . client_ip(), 4, 3600) || !rate_limit('otp-signup-all', 30, 3600))) {
        return [false, 'طلبات كتير دلوقتي. استنى شوية وجرّب تاني.'];
    }

    $code    = (string) random_int(100000, 999999);
    $hash    = password_hash($code, PASSWORD_DEFAULT);
    $channel = $via !== null && $via !== '' ? $via : otp_channel();
    q('UPDATE otp_codes SET used = 1 WHERE phone = ? AND used = 0', [$phone]);
    q(
        'INSERT INTO otp_codes(phone, code_hash, channel, attempts, used, expires_at, created_at) VALUES(?,?,?,0,0,?,?)',
        [$phone, $hash, $channel, now() + $limits['otp_ttl'], now()]
    );

    $minutes = (int) ceil($limits['otp_ttl'] / 60);

    // كود تغيير كلمة المرور بيروح بالبريد بتصميم المحمصة
    if ($channel === 'email' && $purpose === 'reset') {
        if ($email === null || valid_email($email) === null) {
            return [false, 'اكتب إيميل صحيح علشان نبعتلك الكود.'];
        }
        [$ok] = mail_reset_code($email, $code, $minutes);
        if (!$ok) {
            return [false, 'تعذّر إرسال الكود على الإيميل دلوقتي. جرّب تاني أو كلّمنا على الفرع.'];
        }
        return [true, 'بعتنالك الكود على الإيميل. بُص في سبام كمان لو مالقتهوش.'];
    }

    $text = match ($purpose) {
        'reset'  => "كود تغيير كلمة المرور في محمصة بدر الدين: $code\nصالح لمدة $minutes دقايق. متديهوش لحد.",
        'signup' => "كود التحقق الخاص بـ محمصة بدر الدين هو: $code",
        default  => "كود تأكيد طلبك من محمصة بدر الدين: $code\nصالح لمدة $minutes دقايق. متديهوش لحد.",
    };
    $target = $channel === 'email' ? (string) $email : $phone;

    if ($channel === 'email' && ($email === null || $email === '')) {
        return [false, 'اكتب إيميل صحيح علشان نبعتلك الكود.'];
    }

    [$ok, $err] = send_message($target, $text, 'otp', $channel, $code);
    if (!$ok) {
        return [false, 'تعذّر إرسال الكود دلوقتي. جرّب تاني أو كلّمنا على الفرع.'];
    }
    return [true, $channel === 'log' ? 'وضع التجربة شغّال: هتلاقي الكود في سجل الرسائل بلوحة الإدارة.' : 'بعتنالك الكود.'];
}

/** التحقق من الكود. */
function otp_verify(string $phone, string $code): array
{
    $limits = app_config('limits');
    $code   = preg_replace('/\D+/', '', $code) ?? '';
    if (strlen($code) !== 6) {
        return [false, 'الكود ٦ أرقام.'];
    }
    $row = one('SELECT * FROM otp_codes WHERE phone = ? AND used = 0 ORDER BY id DESC LIMIT 1', [$phone]);
    if ($row === null) {
        return [false, 'اطلب كود جديد الأول.'];
    }
    if ((int) $row['expires_at'] < now()) {
        q('UPDATE otp_codes SET used = 1 WHERE id = ?', [(int) $row['id']]);
        return [false, 'الكود انتهت صلاحيته. اطلب كود جديد.'];
    }
    // العدّاد نفسه هو البوابة: الزيادة والتحقق من الحد في خطوة واحدة،
    // علشان ولا محاولة تعدّي الحد حتى لو جم كلهم في نفس اللحظة
    $claim = q(
        'UPDATE otp_codes SET attempts = attempts + 1 WHERE id = ? AND used = 0 AND attempts < ?',
        [(int) $row['id'], (int) $limits['otp_attempts']]
    );
    if ($claim->rowCount() === 0) {
        q('UPDATE otp_codes SET used = 1 WHERE id = ?', [(int) $row['id']]);
        return [false, 'حاولت مرات كتير. اطلب كود جديد.'];
    }

    if (!password_verify($code, (string) $row['code_hash'])) {
        return [false, 'الكود غير صحيح.'];
    }
    q('UPDATE otp_codes SET used = 1 WHERE id = ?', [(int) $row['id']]);
    return [true, ''];
}

/** إرسال رسالة عبر القناة المفعّلة. يرجع [ok, error]. */
function send_message(string $target, string $text, string $purpose = 'general', ?string $via = null, ?string $code = null): array
{
    $channel = $via !== null && $via !== '' ? $via : otp_channel();
    $ok      = false;
    $error   = null;

    try {
        switch ($channel) {
            case 'whatsapp':
                [$ok, $error] = send_whatsapp($target, $text);
                break;
            case 'sms':
                [$ok, $error] = send_sms($target, $text, $code);
                break;
            case 'email':
                [$ok, $error] = send_email($target, 'محمصة بدر الدين', $text);
                break;
            default:
                $ok = true; // وضع التجربة: الرسالة تُحفظ في السجل فقط
        }
    } catch (Throwable $e) {
        $ok    = false;
        $error = $e->getMessage();
    }

    q(
        'INSERT INTO messages(channel, target, body, status, error, created_at) VALUES(?,?,?,?,?,?)',
        [$channel, mb_substr($target, 0, 120), mb_substr($text, 0, 1000), $ok ? 'sent' : 'failed', $error !== null ? mb_substr($error, 0, 400) : null, now()]
    );
    return [$ok, $error];
}

/** واتساب عبر WhatsApp Cloud API. */
function send_whatsapp(string $phone, string $text): array
{
    $token   = setting('wa_token');
    $phoneId = setting('wa_phone_id');
    if ($token === '' || $phoneId === '') {
        return [false, 'إعدادات واتساب ناقصة'];
    }
    $to  = phone_intl($phone);
    $url = 'https://graph.facebook.com/v21.0/' . rawurlencode($phoneId) . '/messages';

    $template = setting('wa_template');
    if ($template !== '') {
        // قالب معتمد: يُستخدم للرسائل خارج نافذة الـ 24 ساعة
        $code = '';
        if (preg_match('/\b(\d{6})\b/', $text, $m) === 1) {
            $code = $m[1];
        }
        $value      = $code !== '' ? $code : mb_substr($text, 0, 120);
        $components = [[
            'type'       => 'body',
            'parameters' => [['type' => 'text', 'text' => $value]],
        ]];

        // قوالب «التحقق» في واتساب لازم يتبعت معاها زرار نسخ الكود،
        // وإلا ميتا بترفض الرسالة بخطأ 132000
        if (setting('wa_kind', 'auth') === 'auth' && $code !== '') {
            $components[] = [
                'type'       => 'button',
                'sub_type'   => 'url',
                'index'      => '0',
                'parameters' => [['type' => 'text', 'text' => $code]],
            ];
        }

        $payload = [
            'messaging_product' => 'whatsapp',
            'to'                => $to,
            'type'              => 'template',
            'template'          => [
                'name'       => $template,
                'language'   => ['code' => setting('wa_lang', 'ar')],
                'components' => $components,
            ],
        ];
    } else {
        $payload = [
            'messaging_product' => 'whatsapp',
            'to'                => $to,
            'type'              => 'text',
            'text'              => ['preview_url' => false, 'body' => $text],
        ];
    }

    [$status, $body, $err] = http_post_json($url, $payload, ['Authorization: Bearer ' . $token]);
    if ($err !== null) {
        return [false, $err];
    }
    if ($status >= 200 && $status < 300) {
        return [true, null];
    }
    return [false, 'HTTP ' . $status . ' — ' . mb_substr($body, 0, 200)];
}

/**
 * SMS عبر بوابة HTTP عامة.
 * الرابط والجسم يتظبطوا من اللوحة، والمتغيرات {phone} و{text} بتتبدّل.
 */
function send_sms(string $phone, string $text, ?string $code = null): array
{
    if (setting('sms_provider') === 'zadx') {
        return zadx_send($phone, $text, $code);
    }
    $url = setting('sms_url');
    if ($url === '') {
        return [false, 'رابط بوابة SMS غير مضبوط'];
    }
    $vars = [
        '{phone}'      => $phone,
        '{phone_intl}' => phone_intl($phone),
        '{text}'       => $text,
        '{sender}'     => setting('sms_sender', 'BadrElDin'),
        '{user}'       => setting('sms_user'),
        '{pass}'       => setting('sms_pass'),
    ];
    $url  = strtr($url, array_map('rawurlencode', $vars));
    $body = setting('sms_body');
    $headers = [];
    $auth = header_safe(setting('sms_auth_header'));
    if ($auth !== '') {
        $headers[] = $auth;
    }

    if ($body === '') {
        [$status, $resp, $err] = http_get($url, $headers);
    } else {
        $json = strtr($body, array_map(static fn($v) => trim(json_encode($v, JSON_UNESCAPED_UNICODE), '"'), $vars));
        [$status, $resp, $err] = http_post_raw($url, $json, array_merge($headers, ['Content-Type: application/json']));
    }
    if ($err !== null) {
        return [false, $err];
    }
    if ($status >= 200 && $status < 300) {
        return [true, null];
    }
    return [false, 'HTTP ' . $status . ' — ' . mb_substr((string) $resp, 0, 200)];
}

const ZADX_API = 'https://smsapi.zadx.net/api/v1';

function zadx_headers(bool $write): array
{
    $h = [
        'Accept: application/json',
        'X-Api-Key: ' . header_safe(setting('zadx_key')),
        'X-Api-Secret: ' . header_safe(setting('zadx_secret')),
    ];
    if ($write) {
        $h[] = 'Idempotency-Key: ' . bin2hex(random_bytes(16));
        $h[] = 'Content-Type: application/json';
    }
    return $h;
}

/** رقم الموبايل بالصيغة الدولية اللي ZADX بتستقبلها: +2010… */
function zadx_to(string $phone): string
{
    return '+' . phone_intl($phone);
}

/**
 * إرسال عن طريق ZADX. الأكواد بتروح على مسار OTP بالقالب المعتمد؛
 * لو القالب مش متحدد والبوابة رفضت، بنبعت الكود كرسالة عادية.
 */
function zadx_send(string $phone, string $text, ?string $code = null): array
{
    if (setting('zadx_key') === '' || setting('zadx_secret') === '') {
        return [false, 'مفاتيح ZADX مش مظبوطة'];
    }
    $to = zadx_to($phone);
    if ($code !== null) {
        $payload  = ['to' => $to, 'otp' => $code];
        $template = (int) setting('zadx_template');
        if ($template > 0) {
            $payload['template_id'] = $template;
        }
        [$status, $resp, $err] = http_post_raw(ZADX_API . '/otp/send', (string) json_encode($payload), zadx_headers(true));
        if ($err === null && $status >= 200 && $status < 300) {
            return [true, null];
        }
        if ($template > 0 || $err !== null || $status >= 500 || $status === 401 || $status === 402 || $status === 403) {
            return [false, $err ?? ('HTTP ' . $status . ' — ' . mb_substr((string) $resp, 0, 200))];
        }
    }
    [$status, $resp, $err] = http_post_raw(
        ZADX_API . '/sms/send',
        (string) json_encode(['to' => $to, 'message' => $text], JSON_UNESCAPED_UNICODE),
        zadx_headers(true)
    );
    if ($err !== null) {
        return [false, $err];
    }
    if ($status >= 200 && $status < 300) {
        return [true, null];
    }
    return [false, 'HTTP ' . $status . ' — ' . mb_substr((string) $resp, 0, 200)];
}

/** رصيد رسايل ZADX للوحة الإدارة (بيتخزّن ١٠ دقايق). null لو مش متاح. */
function zadx_balance(): ?array
{
    if (setting('sms_provider') !== 'zadx' || setting('zadx_key') === '') {
        return null;
    }
    $cached = json_decode(setting('zadx_balance_cache'), true);
    if (is_array($cached) && ($cached['at'] ?? 0) > now() - 600) {
        return ($cached['left'] ?? -1) >= 0 ? $cached : null;
    }
    [$status, $resp] = http_get(ZADX_API . '/sms/balance', zadx_headers(false));
    $d = json_decode((string) $resp, true);
    if ($status !== 200 || !is_array($d)) {
        // البوابة مش بترد: مانستناهاش تاني كل مرة تفتح الإعدادات
        setting_set('zadx_balance_cache', (string) json_encode(['at' => now(), 'left' => -1]));
        return null;
    }
    $out = [
        'at'      => now(),
        'left'    => (int) ($d['remaining_credits'] ?? 0),
        'quota'   => (int) ($d['quota'] ?? 0),
        'expires' => (string) ($d['expires_at'] ?? ''),
    ];
    setting_set('zadx_balance_cache', (string) json_encode($out));
    return $out;
}

/** إيميل عبر SMTP أو دالة mail() حسب الإعداد. */
function send_email(string $to, string $subject, string $text, ?string $html = null): array
{
    $to = valid_email($to) ?? '';
    if ($to === '') {
        return [false, 'إيميل غير صحيح'];
    }
    $from = valid_email(setting('smtp_from')) ?? ('no-reply@' . preg_replace('/[^A-Za-z0-9.\-]/', '', (string) ($_SERVER['HTTP_HOST'] ?? 'localhost')));
    $host = header_safe(setting('smtp_host'));

    if ($host === '') {
        $subjectEnc = '=?UTF-8?B?' . base64_encode($subject) . '?=';
        $headers  = "From: =?UTF-8?B?" . base64_encode('محمصة بدر الدين') . "?= <$from>\r\n";
        $headers .= "MIME-Version: 1.0\r\n";
        if ($html !== null) {
            $boundary = 'bd' . bin2hex(random_bytes(8));
            $headers .= "Content-Type: multipart/alternative; boundary=\"$boundary\"\r\n";
            $body  = "--$boundary\r\nContent-Type: text/plain; charset=UTF-8\r\n\r\n" . $text . "\r\n";
            $body .= "--$boundary\r\nContent-Type: text/html; charset=UTF-8\r\n\r\n" . $html . "\r\n--$boundary--";
        } else {
            $headers .= "Content-Type: text/plain; charset=UTF-8\r\n";
            $body = $text;
        }
        $ok = @mail($to, $subjectEnc, $body, $headers);
        return [$ok, $ok ? null : 'فشل إرسال البريد من السيرفر'];
    }
    return smtp_send($to, $subject, $text, $from, $html);
}

/** عميل SMTP بسيط يدعم SSL و STARTTLS. */
function smtp_send(string $to, string $subject, string $text, string $from, ?string $html = null): array
{
    $host   = header_safe(setting('smtp_host'));
    $port   = setting_int('smtp_port', 587);
    $secure = setting('smtp_secure', 'tls'); // tls | ssl | none
    $user   = setting('smtp_user');
    $pass   = setting('smtp_pass');

    $target = ($secure === 'ssl' ? 'ssl://' : '') . $host . ':' . $port;
    $ctx    = stream_context_create(['ssl' => ['verify_peer' => true, 'verify_peer_name' => true, 'SNI_enabled' => true]]);
    $fp     = @stream_socket_client($target, $errno, $errstr, 12, STREAM_CLIENT_CONNECT, $ctx);
    if ($fp === false) {
        return [false, "تعذّر الاتصال بخادم البريد: $errstr"];
    }
    stream_set_timeout($fp, 12);

    $read = static function ($fp): string {
        $data = '';
        while (($line = fgets($fp, 2048)) !== false) {
            $data .= $line;
            if (strlen($line) < 4 || $line[3] !== '-') {
                break;
            }
        }
        return $data;
    };
    $cmd = static function ($fp, string $line) use ($read): string {
        fwrite($fp, $line . "\r\n");
        return $read($fp);
    };

    $banner = $read($fp);
    if (!str_starts_with($banner, '220')) {
        fclose($fp);
        return [false, 'رد غير متوقع من خادم البريد'];
    }
    $ehloHost = preg_replace('/[^A-Za-z0-9.\-:]/', '', (string) ($_SERVER['HTTP_HOST'] ?? 'localhost')) ?: 'localhost';
    $cmd($fp, 'EHLO ' . $ehloHost);

    if ($secure === 'tls') {
        $resp = $cmd($fp, 'STARTTLS');
        if (!str_starts_with($resp, '220')) {
            fclose($fp);
            return [false, 'خادم البريد رفض STARTTLS'];
        }
        if (!stream_socket_enable_crypto($fp, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) {
            fclose($fp);
            return [false, 'فشل تأمين الاتصال بخادم البريد'];
        }
        $cmd($fp, 'EHLO ' . $ehloHost);
    }

    if ($user !== '') {
        $resp = $cmd($fp, 'AUTH LOGIN');
        if (!str_starts_with($resp, '334')) {
            fclose($fp);
            return [false, 'خادم البريد رفض تسجيل الدخول'];
        }
        $cmd($fp, base64_encode($user));
        $resp = $cmd($fp, base64_encode($pass));
        if (!str_starts_with($resp, '235')) {
            fclose($fp);
            return [false, 'بيانات دخول البريد غير صحيحة'];
        }
    }

    $cmd($fp, 'MAIL FROM:<' . $from . '>');
    $resp = $cmd($fp, 'RCPT TO:<' . $to . '>');
    if (!str_starts_with($resp, '25')) {
        fclose($fp);
        return [false, 'الخادم رفض المستلم'];
    }
    $cmd($fp, 'DATA');

    $headers = [
        'From: =?UTF-8?B?' . base64_encode('محمصة بدر الدين') . '?= <' . $from . '>',
        'To: <' . $to . '>',
        'Subject: =?UTF-8?B?' . base64_encode(header_safe($subject)) . '?=',
        'MIME-Version: 1.0',
        'Date: ' . date('r'),
    ];
    if ($html !== null) {
        $boundary  = 'bd' . bin2hex(random_bytes(8));
        $headers[] = 'Content-Type: multipart/alternative; boundary="' . $boundary . '"';
        $body  = "--$boundary\r\nContent-Type: text/plain; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\n\r\n"
               . chunk_split(base64_encode($text));
        $body .= "--$boundary\r\nContent-Type: text/html; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\n\r\n"
               . chunk_split(base64_encode($html));
        $body .= "--$boundary--";
    } else {
        $headers[] = 'Content-Type: text/plain; charset=UTF-8';
        $headers[] = 'Content-Transfer-Encoding: base64';
        $body = chunk_split(base64_encode($text));
    }
    $resp = $cmd($fp, implode("\r\n", $headers) . "\r\n\r\n" . $body . "\r\n.");
    $cmd($fp, 'QUIT');
    fclose($fp);

    if (!str_starts_with($resp, '250')) {
        return [false, 'الخادم رفض الرسالة'];
    }
    return [true, null];
}

/* ------------------ أدوات HTTP آمنة ------------------ */

/**
 * يمنع الطلبات للعناوين الداخلية (SSRF).
 * يرجع [الرابط, العنوان المسموح, المضيف, البورت] أو null لو مرفوض.
 */
function safe_url(string $url): ?array
{
    $parts = parse_url($url);
    if ($parts === false || empty($parts['host'])) {
        return null;
    }
    $scheme = strtolower($parts['scheme'] ?? '');
    if (!in_array($scheme, ['https', 'http'], true)) {
        return null;
    }
    $port = (int) ($parts['port'] ?? ($scheme === 'https' ? 443 : 80));
    if (!in_array($port, [80, 443], true)) {
        return null;
    }

    $host = trim($parts['host'], '[]');
    $ips  = [];
    if (filter_var($host, FILTER_VALIDATE_IP) !== false) {
        $ips[] = $host;
    } else {
        foreach (@dns_get_record($host, DNS_A | DNS_AAAA) ?: [] as $record) {
            if (!empty($record['ip'])) {
                $ips[] = $record['ip'];
            }
            if (!empty($record['ipv6'])) {
                $ips[] = $record['ipv6'];
            }
        }
        if ($ips === [] && function_exists('gethostbynamel')) {
            // بعض الاستضافات بتقفل dns_get_record
            $ips = @gethostbynamel($host) ?: [];
        }
    }

    // مفيش عنوان مؤكد = مرفوض (مابنفتحش الباب لما يفشل التحقق)
    if ($ips === []) {
        return null;
    }
    foreach ($ips as $ip) {
        if (!public_ip($ip)) {
            return null;
        }
    }

    return [$url, $ips[0], $host, $port];
}

/** هل العنوان عام فعلاً؟ يرفض الشبكات الداخلية وأي IPv4 متنكّر في IPv6. */
function public_ip(string $ip): bool
{
    $ip = trim($ip, '[]');
    if (filter_var($ip, FILTER_VALIDATE_IP) === false) {
        return false;
    }
    // IPv4 جوه IPv6 مثل ::ffff:127.0.0.1
    if (stripos($ip, '::ffff:') === 0) {
        $tail = substr($ip, 7);
        return filter_var($tail, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4) !== false && public_ip($tail);
    }
    if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4) !== false) {
        $first = (int) explode('.', $ip)[0];
        if ($first === 0 || $first === 127) {
            return false;
        }
    }
    return filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) !== false;
}

function http_request(string $url, string $method, ?string $body, array $headers): array
{
    $safe = safe_url($url);
    if ($safe === null) {
        return [0, '', 'الرابط غير مسموح به'];
    }
    [$target, $ip, $host, $port] = $safe;
    if (!function_exists('curl_init')) {
        return [0, '', 'إضافة cURL غير مفعّلة على السيرفر'];
    }
    $ch = curl_init($target);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CUSTOMREQUEST  => $method,
        CURLOPT_TIMEOUT        => 15,
        CURLOPT_CONNECTTIMEOUT => 8,
        CURLOPT_FOLLOWLOCATION => false,
        CURLOPT_SSL_VERIFYPEER => true,
        CURLOPT_SSL_VERIFYHOST => 2,
        CURLOPT_HTTPHEADER     => $headers,
        CURLOPT_PROTOCOLS      => CURLPROTO_HTTP | CURLPROTO_HTTPS,
        // تثبيت العنوان اللي اتفحص، علشان مايتغيّرش بين الفحص والاتصال
        CURLOPT_RESOLVE        => [$host . ':' . $port . ':' . $ip],
    ]);
    if ($body !== null) {
        curl_setopt($ch, CURLOPT_POSTFIELDS, $body);
    }
    $resp   = curl_exec($ch);
    $status = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
    $err    = curl_errno($ch) !== 0 ? curl_error($ch) : null;
    curl_close($ch);
    return [$status, is_string($resp) ? $resp : '', $err];
}

function http_post_json(string $url, array $payload, array $headers = []): array
{
    return http_request($url, 'POST', json_encode($payload, JSON_UNESCAPED_UNICODE), array_merge($headers, ['Content-Type: application/json']));
}

function http_post_raw(string $url, string $body, array $headers = []): array
{
    return http_request($url, 'POST', $body, $headers);
}

function http_get(string $url, array $headers = []): array
{
    return http_request($url, 'GET', null, $headers);
}
