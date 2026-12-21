<?php
declare(strict_types=1);

/* ===========================================================
   واجهة تطبيق الموبايل (JSON) — الأساسيات.
   - من غير جلسات ولا كوكيز: الدخول بتوكن في ترويسة Authorization.
   - الأسعار والمتاح والخصم والتوصيل كلها بتتحسب هنا من قاعدة البيانات،
     بنفس دوال الموقع بالظبط. التطبيق مابيبعتش سعر أبدًا.
   =========================================================== */

const API_TOKEN_DAYS  = 365;
const API_FLOW_TTL    = 900;      // ربع ساعة لأي خطوة معلّقة
const API_BODY_MAX    = 65536;    // أقصى حجم لطلب JSON
const API_ITEMS_MAX   = 40;       // نفس حد السلة في الموقع

/** رد ناجح. */
function api_ok(array $data = [], int $code = 200): never
{
    api_send(['ok' => true, 'data' => $data], $code);
}

/** رد خطأ برسالة بالعامية يقدر التطبيق يعرضها كما هي. */
function api_fail(string $error, string $message, int $code = 400, array $extra = []): never
{
    api_send(['ok' => false, 'error' => $error, 'message' => $message] + $extra, $code);
}

function api_send(array $payload, int $code): never
{
    if (!headers_sent()) {
        http_response_code($code);
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');
        header('X-Content-Type-Options: nosniff');
        header_remove('Set-Cookie');
    }
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRESERVE_ZERO_FRACTION);
    exit;
}

/** جسم الطلب كـ JSON — بحد أقصى للحجم، ومن غير ما نقبل أي نوع تاني. */
function api_body(): array
{
    static $body = null;
    if ($body !== null) {
        return $body;
    }
    $type = strtolower((string) ($_SERVER['CONTENT_TYPE'] ?? ''));
    if (!str_starts_with($type, 'application/json')) {
        api_fail('bad_request', 'الطلب لازم يكون JSON.', 415);
    }
    $len = (int) ($_SERVER['CONTENT_LENGTH'] ?? 0);
    if ($len > API_BODY_MAX) {
        api_fail('too_large', 'الطلب كبير زيادة.', 413);
    }
    $raw = (string) file_get_contents('php://input', false, null, 0, API_BODY_MAX + 1);
    if (strlen($raw) > API_BODY_MAX) {
        api_fail('too_large', 'الطلب كبير زيادة.', 413);
    }
    $data = json_decode($raw === '' ? '{}' : $raw, true, 16);
    if (!is_array($data)) {
        api_fail('bad_request', 'الطلب مش مفهوم.', 400);
    }
    return $body = $data;
}

/** قيمة نصية من الجسم. */
function api_str(string $key, int $max = 200): string
{
    $v = api_body()[$key] ?? '';
    return is_scalar($v) ? clean_text((string) $v, $max) : '';
}

/** نص بسطور (عنوان/ملاحظة). */
function api_multiline(string $key, int $max = 300): string
{
    $v = api_body()[$key] ?? '';
    return is_scalar($v) ? clean_multiline((string) $v, $max) : '';
}

/** كلمة مرور كما هي (من غير تنضيف) بس بحد أقصى. */
function api_secret(string $key): string
{
    $v = api_body()[$key] ?? '';
    return is_string($v) ? mb_substr($v, 0, 200) : '';
}

function api_int(string $key, int $default = 0): int
{
    $v = api_body()[$key] ?? $default;
    return is_numeric($v) ? (int) $v : $default;
}

function api_float(string $key): ?float
{
    $v = api_body()[$key] ?? null;
    return is_numeric($v) && is_finite((float) $v) ? (float) $v : null;
}

function api_bool(string $key): bool
{
    $v = api_body()[$key] ?? false;
    return $v === true || $v === 1 || $v === '1' || $v === 'true';
}

/** فرع صالح من الطلب أو الأول. */
function api_branch(mixed $raw): int
{
    $b = is_numeric($raw) ? (int) $raw : 1;
    return isset(branches()[$b]) ? $b : 1;
}

/** حد عام لكل جهاز على الواجهة كلها. */
function api_throttle(string $bucket, int $max, int $seconds): void
{
    if (!rate_limit('api:' . $bucket . ':' . client_ip(), $max, $seconds)) {
        api_fail('slow_down', 'طلبات كتير ورا بعض. استنى شوية وجرّب تاني.', 429);
    }
}

/* ---------------- رابط كامل للصور ---------------- */

function api_abs(?string $path): ?string
{
    if ($path === null || $path === '') {
        return null;
    }
    if (preg_match('#^https?://#i', $path) === 1) {
        return $path;
    }
    $base = rtrim((string) app_config('url'), '/');
    if ($base === '' || !preg_match('#^https?://#i', $base)) {
        $base = rtrim(site_url(''), '/');
    }
    return $base . '/' . ltrim($path, '/');
}

/* ---------------- التوكنات ---------------- */

/** إصدار توكن دخول جديد لجهاز. التوكن نفسه مابيتخزنش — بس الهاش بتاعه. */
function api_token_issue(int $customerId, string $device): string
{
    $selector  = bin2hex(random_bytes(9));
    $validator = bin2hex(random_bytes(32));
    q(
        'INSERT INTO api_tokens(customer_id, selector, validator_hash, device, expires_at, created_at, used_at) VALUES(?,?,?,?,?,?,?)',
        [$customerId, $selector, hash('sha256', $validator), mb_substr(clean_text($device, 60), 0, 60) ?: null,
         now() + API_TOKEN_DAYS * 86400, now(), now()]
    );
    // مش أكتر من ١٠ أجهزة للعميل الواحد
    q(
        'DELETE FROM api_tokens WHERE customer_id = ? AND id NOT IN
         (SELECT id FROM api_tokens WHERE customer_id = ? ORDER BY id DESC LIMIT 10)',
        [$customerId, $customerId]
    );
    q('UPDATE customers SET last_login = ? WHERE id = ?', [now(), $customerId]);
    return $selector . '.' . $validator;
}

/** التوكن المبعوث مع الطلب، مفكوك لـ [selector, validator] أو null. */
function api_token_parts(): ?array
{
    $hdr = (string) ($_SERVER['HTTP_AUTHORIZATION'] ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? '');
    if ($hdr === '' && function_exists('getallheaders')) {
        foreach ((array) getallheaders() as $k => $v) {
            if (strcasecmp((string) $k, 'Authorization') === 0) {
                $hdr = (string) $v;
            }
        }
    }
    if (preg_match('/^Bearer\s+([a-f0-9]{18})\.([a-f0-9]{64})$/', trim($hdr), $m) !== 1) {
        return null;
    }
    return [$m[1], $m[2]];
}

/** العميل صاحب التوكن، أو null. التوكن الغلط بيتلغي على طول. */
function api_customer(): ?array
{
    static $resolved = false;
    static $me = null;
    if ($resolved) {
        return $me;
    }
    $resolved = true;
    $parts = api_token_parts();
    if ($parts === null) {
        return null;
    }
    [$selector, $validator] = $parts;
    $row = one('SELECT * FROM api_tokens WHERE selector = ?', [$selector]);
    if ($row === null) {
        return null;
    }
    if ((int) $row['expires_at'] < now() || !hash_equals((string) $row['validator_hash'], hash('sha256', $validator))) {
        q('DELETE FROM api_tokens WHERE id = ?', [(int) $row['id']]);
        return null;
    }
    $customer = one('SELECT * FROM customers WHERE id = ?', [(int) $row['customer_id']]);
    if ($customer === null) {
        q('DELETE FROM api_tokens WHERE id = ?', [(int) $row['id']]);
        return null;
    }
    // تمديد الصلاحية مع الاستخدام — مرة في اليوم بس علشان مانكتبش في الداتابيز مع كل طلب
    if ((int) $row['used_at'] < now() - 86400) {
        q('UPDATE api_tokens SET used_at = ?, expires_at = ? WHERE id = ?', [now(), now() + API_TOKEN_DAYS * 86400, (int) $row['id']]);
    }
    $me = $customer;
    return $me;
}

/** لازم يكون داخل. */
function api_require_customer(): array
{
    $me = api_customer();
    if ($me === null) {
        api_fail('unauthorized', 'ادخل بحسابك الأول.', 401);
    }
    return $me;
}

/** خروج: إلغاء توكن الجهاز ده بس. */
function api_token_revoke(): void
{
    $parts = api_token_parts();
    if ($parts !== null) {
        q('DELETE FROM api_tokens WHERE selector = ?', [$parts[0]]);
    }
}

/* ---------------- الخطوات المعلّقة (كود تأكيد) ---------------- */

function api_flow_create(string $kind, string $stage, array $data, ?int $customerId = null): string
{
    q('DELETE FROM api_flows WHERE expires_at < ?', [now()]);
    $id = bin2hex(random_bytes(16));
    q(
        'INSERT INTO api_flows(public_id, kind, stage, customer_id, data, expires_at, created_at) VALUES(?,?,?,?,?,?,?)',
        [$id, $kind, $stage, $customerId, json_encode($data, JSON_UNESCAPED_UNICODE), now() + API_FLOW_TTL, now()]
    );
    return $id;
}

/** خطوة معلّقة من نوع معيّن في مرحلة معيّنة، أو null. */
function api_flow_get(string $publicId, string $kind, string $stage): ?array
{
    if (preg_match('/^[a-f0-9]{32}$/', $publicId) !== 1) {
        return null;
    }
    $row = one('SELECT * FROM api_flows WHERE public_id = ? AND kind = ? AND expires_at >= ?', [$publicId, $kind, now()]);
    if ($row === null || $row['stage'] !== $stage) {
        return null;
    }
    $row['data'] = json_decode((string) $row['data'], true) ?: [];
    return $row;
}

/**
 * نقل خطوة من مرحلة لمرحلة بخطوة واحدة في الداتابيز.
 * لو ضغطتين وصلوا في نفس اللحظة، واحدة بس هي اللي تعدّي.
 */
function api_flow_advance(int $id, string $from, string $to): bool
{
    return q('UPDATE api_flows SET stage = ? WHERE id = ? AND stage = ?', [$to, $id, $from])->rowCount() === 1;
}

function api_flow_drop(int $id): void
{
    q('DELETE FROM api_flows WHERE id = ?', [$id]);
}

/* ---------------- شكل البيانات اللي بتروح للتطبيق ---------------- */

function api_category(array $c): array
{
    return ['id' => (int) $c['id'], 'slug' => (string) $c['slug'], 'name' => (string) $c['name']];
}

/** منتج بكل اللي التطبيق محتاجه علشان يعرضه ويحسب الأوزان. */
function api_product(array $p): array
{
    $stock   = (int) ($p['grams'] ?? 0);
    $weights = [];
    foreach (weight_options($p) as $qty => $label) {
        $weights[] = [
            'qty'       => (int) $qty,
            'label'     => (string) $label,
            'price'     => price_for($p, (int) $qty),
            'available' => $stock >= (int) $qty,
        ];
    }
    return [
        'id'        => (int) $p['id'],
        'slug'      => (string) $p['slug'],
        'name'      => (string) $p['name'],
        'blurb'     => (string) ($p['blurb'] ?? ''),
        'image'     => api_abs(product_image($p)),
        'mark'      => product_mark((string) $p['name']),
        'tone'      => (string) ($p['tone'] ?? ''),
        'unit'      => ($p['unit'] ?? 'kg') === 'piece' ? 'piece' : 'kg',
        'unit_label' => unit_suffix($p),
        'price'     => (int) ($p['price'] ?? 0),
        'price_before' => isset($p['price_before']) ? (int) $p['price_before'] : null,
        'sale_percent' => (int) ($p['sale_percent'] ?? 0),
        'stock'     => $stock,
        'in_stock'  => $stock > 0,
        'grind'     => needs_grind($p),
        'category'  => [
            'slug' => (string) ($p['category_slug'] ?? ''),
            'name' => (string) ($p['category_name'] ?? ''),
        ],
        'weights'     => $weights,
        'default_qty' => default_qty($p),
    ];
}

function api_banner(array $b): array
{
    $img = (string) ($b['image'] ?? '');
    $src = null;
    if ($img !== '') {
        $src = str_starts_with($img, 'u:') ? product_image(['image' => $img]) : url('assets/img/' . rawurlencode($img));
    }
    return [
        'id'       => (int) $b['id'],
        'title'    => (string) $b['title'],
        'subtitle' => (string) ($b['subtitle'] ?? ''),
        'image'    => api_abs($src),
        'target'   => [
            'type' => ($b['target_type'] ?? 'product') === 'category' ? 'category' : 'product',
            'slug' => (string) ($b['target_slug'] ?? ''),
        ],
    ];
}

/** طلب للعرض في التطبيق — من غير أي بيانات داخلية. */
function api_order(array $o, bool $withItems = false): array
{
    $remaining = eta_remaining($o);
    $out = [
        'ref'         => (string) $o['ref'],
        'token'       => (string) $o['token'],
        'branch'      => (int) $o['branch'],
        'branch_name' => branch_name((int) $o['branch']),
        'status'      => (string) $o['status'],
        'status_label' => status_label((string) $o['status']),
        'fulfilment'  => (string) $o['fulfilment'],
        'subtotal'    => (int) $o['subtotal'],
        'delivery'    => (int) $o['delivery'],
        'discount'    => (int) $o['discount'],
        'coupon'      => $o['coupon'] !== null ? (string) $o['coupon'] : null,
        'total'       => (int) $o['total'],
        'created_at'  => (int) $o['created_at'],
        'eta_seconds' => $remaining,
        'eta_text'    => $remaining !== null ? eta_text($remaining) : null,
        'gift'        => (int) ($o['gift'] ?? 0) === 1,
        'gift_wrap'   => (int) ($o['gift_wrap'] ?? 0),
        'sub'         => !empty($o['sub_id']),
    ];
    if ($withItems) {
        $out['gift_name']    = !empty($o['gift']) && $o['gift_name'] !== null ? (string) $o['gift_name'] : null;
        $out['gift_message'] = !empty($o['gift']) && $o['gift_message'] !== null ? (string) $o['gift_message'] : null;
        $out['customer'] = (string) $o['customer'];
        $out['address']  = $o['address'] !== null ? (string) $o['address'] : null;
        $out['items'] = array_map(static fn(array $i) => [
            'product_id' => $i['product_id'] !== null ? (int) $i['product_id'] : null,
            'name'       => (string) $i['name'],
            'qty'        => (int) $i['grams'],
            'label'      => order_item_label($i),
            'amount'     => (int) $i['amount'],
            'grind'      => isset($i['grind']) && $i['grind'] !== null ? (string) $i['grind'] : null,
        ], order_items((int) $o['id']));
        $out['events'] = array_map(static fn(array $e) => [
            'status' => (string) $e['status'],
            'label'  => status_label((string) $e['status']),
            'note'   => $e['note'] !== null ? (string) $e['note'] : null,
            'at'     => (int) $e['created_at'],
        ], order_events((int) $o['id']));
    }
    return $out;
}

/** بيانات العميل لصفحة حسابي. */
function api_me(array $c): array
{
    return [
        'id'      => (int) $c['id'],
        'name'    => (string) ($c['name'] ?? ''),
        'phone'   => (string) $c['phone'],
        'email'   => $c['email'] !== null ? (string) $c['email'] : null,
        'address' => $c['address'] !== null ? (string) $c['address'] : null,
        'lat'     => is_numeric($c['lat'] ?? null) ? (float) $c['lat'] : null,
        'lng'     => is_numeric($c['lng'] ?? null) ? (float) $c['lng'] : null,
        'orders_count' => (int) $c['orders_count'],
        'ref_code' => ref_on() ? ref_code_for((int) $c['id']) : null,
        'loyalty' => [
            'on'      => loyalty_on(),
            'stamps'  => (int) $c['stamps'],
            'rewards' => (int) $c['rewards'],
            'needed'  => stamps_needed(),
        ],
    ];
}

/* ---------------- السلة: من التطبيق للأسعار الحقيقية ---------------- */

/**
 * بيحوّل أصناف التطبيق لسطور محسوبة من الداتابيز، بنفس قواعد سلة الموقع:
 * الوزن لازم يكون من القايمة، والمنتج مفعّل وموجود في الفرع، والكمية متتعداش المتاح.
 * يرجع [lines, issues] — issues للأصناف اللي اتشالت أو اتقصّت علشان التطبيق يبلّغ العميل.
 */
function api_lines(mixed $items, int $branch): array
{
    if (!is_array($items) || !array_is_list($items)) {
        api_fail('bad_request', 'السلة مش مفهومة.', 400);
    }
    if (count($items) > API_ITEMS_MAX) {
        api_fail('too_many', 'السلة فيها أصناف كتير. الحد ' . API_ITEMS_MAX . ' صنف.', 400);
    }
    $lines  = [];
    $issues = [];
    $seen   = [];
    $grinds = grind_options();

    foreach ($items as $raw) {
        if (!is_array($raw)) {
            continue;
        }
        $pid = is_numeric($raw['product_id'] ?? null) ? (int) $raw['product_id'] : 0;
        $qty = is_numeric($raw['qty'] ?? null) ? (int) $raw['qty'] : 0;
        if ($pid <= 0 || isset($seen[$pid])) {
            continue;                                   // صنف مكرر أو فاضي
        }
        $seen[$pid] = true;

        $product = product_by_id($pid, $branch);
        if ($product === null) {
            $issues[] = ['product_id' => $pid, 'kind' => 'gone', 'message' => 'صنف مش متاح في الفرع ده واتشال من السلة.'];
            continue;
        }
        $allowed = array_keys(weight_options($product));
        if (!in_array($qty, $allowed, true)) {
            $issues[] = ['product_id' => $pid, 'kind' => 'bad_qty', 'message' => '«' . $product['name'] . '»: الوزن ده مش متاح.'];
            continue;
        }
        $available = (int) $product['grams'];
        if ($available <= 0) {
            $issues[] = ['product_id' => $pid, 'kind' => 'out', 'message' => '«' . $product['name'] . '» خلص من الفرع.'];
            continue;
        }
        $short = false;
        if ($qty > $available) {
            // بنقص لأكبر وزن من القايمة متاح فعلاً، مش لرقم عشوائي
            $fit = array_values(array_filter($allowed, static fn($q) => $q <= $available));
            if ($fit === []) {
                $issues[] = ['product_id' => $pid, 'kind' => 'out', 'message' => '«' . $product['name'] . '» المتاح منه أقل من أصغر وزن.'];
                continue;
            }
            $qty   = (int) max($fit);
            $short = true;
            $issues[] = ['product_id' => $pid, 'kind' => 'short', 'qty' => $qty, 'message' => '«' . $product['name'] . '»: المتاح أقل، فقلّلناه لـ ' . qty_label($product, $qty) . '.'];
        }

        $grind = null;
        if (needs_grind($product)) {
            $g = is_string($raw['grind'] ?? null) ? (string) $raw['grind'] : '';
            $grind = isset($grinds[$g]) ? $g : grind_default();
        }

        $lines[] = [
            'product' => $product,
            'qty'     => $qty,
            'label'   => qty_label($product, $qty),
            'amount'  => price_for($product, $qty),
            'short'   => $short,
            'grind'   => $grind,
        ];
    }
    return [$lines, $issues];
}

/** الحسبة الكاملة: المجموع والخصم والتوصيل والإجمالي — نفس ترتيب order_create. */
function api_totals(array $lines, int $branch, string $couponCode, string $fulfilment, ?float $lat, ?float $lng): array
{
    $subtotal     = cart_subtotal($lines);
    $coupon       = null;
    $couponError  = null;
    $discount     = 0;
    if ($couponCode !== '') {
        [$okC, $row, $msg] = coupon_check($couponCode, $subtotal, $branch);
        if ($okC) {
            $coupon   = $row;
            $discount = coupon_amount($row, $subtotal);
        } else {
            $couponError = $msg;
        }
    }
    [$fee, $km] = $lines === [] ? [0, null] : delivery_fee($branch, $subtotal - $discount, $fulfilment, $lat, $lng);
    $min = setting_int('min_order', 0);
    return [
        'subtotal'     => $subtotal,
        'discount'     => $discount,
        'coupon'       => $coupon !== null ? ['code' => (string) $coupon['code'], 'label' => coupon_label($coupon)] : null,
        'coupon_error' => $couponError,
        'delivery'     => $fee,
        'distance_km'  => $km,
        'delivery_estimated' => $fulfilment === 'delivery' && ($lat === null || $lng === null),
        'total'        => max(0, $subtotal - $discount) + $fee,
        'min_order'    => $min,
        'meets_min'    => $min <= 0 || $subtotal >= $min,
        '_coupon_row'  => $coupon,
    ];
}

/** سطر سلة للعرض. */
function api_line(array $l): array
{
    return [
        'product'     => api_product($l['product']),
        'qty'         => (int) $l['qty'],
        'label'       => (string) $l['label'],
        'amount'      => (int) $l['amount'],
        'short'       => (bool) $l['short'],
        'grind'       => $l['grind'],
        'grind_label' => $l['grind'] !== null ? grind_label((string) $l['grind']) : null,
    ];
}

/** إحداثيات صالحة أو null. */
function api_coords(): array
{
    $lat = api_float('lat');
    $lng = api_float('lng');
    if ($lat === null || $lng === null || abs($lat) > 90 || abs($lng) > 180 || ($lat === 0.0 && $lng === 0.0)) {
        return [null, null];
    }
    return [round($lat, 6), round($lng, 6)];
}
