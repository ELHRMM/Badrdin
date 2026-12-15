<?php
declare(strict_types=1);

/* ===========================================================
   وقت التوصيل التقريبي
   لو فيه مفتاح Google Maps بنسأل Distance Matrix عن زمن السواقة الحقيقي،
   ومن غيره بنحسب المسافة على الخريطة ونقسمها على متوسط سرعة في زحمة القاهرة.
   =========================================================== */

/** بيانات الفرع من الإعدادات (قابلة للتعديل من اللوحة). */
function branch_info(int $id): array
{
    $base = branches()[$id] ?? ['name' => '—', 'area' => '', 'short' => '', 'map' => '', 'lat' => 0, 'lng' => 0];
    $en   = function_exists('is_en') && is_en();
    return [
        'name'  => $en ? tr_branch($id) : $base['name'],
        'short' => $en && !empty($base['short_en']) ? (string) $base['short_en'] : ($base['short'] ?? ''),
        'area'  => $en && !empty($base['area_en'])
            ? (string) $base['area_en']
            : setting('branch_address_' . $id, (string) $base['area']),
        'map'   => setting('branch_map_' . $id, (string) $base['map']),
        'lat'   => (float) setting('branch_lat_' . $id, (string) $base['lat']),
        'lng'   => (float) setting('branch_lng_' . $id, (string) $base['lng']),
    ];
}

/** المسافة بين نقطتين بالكيلومتر. */
function haversine_km(float $lat1, float $lng1, float $lat2, float $lng2): float
{
    $r = 6371.0;
    $dLat = deg2rad($lat2 - $lat1);
    $dLng = deg2rad($lng2 - $lng1);
    $a = sin($dLat / 2) ** 2 + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLng / 2) ** 2;
    return $r * 2 * atan2(sqrt($a), sqrt(1 - $a));
}

/**
 * زمن التوصيل بالدقايق من الفرع لعنوان العميل.
 * يرجع [minutes, source] و source يا 'maps' يا 'estimate' يا 'default'.
 */
function delivery_eta(int $branch, ?float $lat, ?float $lng): array
{
    $prep = max(0, setting_int('prep_minutes', 20));

    if ($lat === null || $lng === null || ($lat === 0.0 && $lng === 0.0)) {
        return [$prep + 25, 'default'];
    }

    $b = branch_info($branch);
    $key = setting('maps_api_key');

    if ($key !== '') {
        $minutes = match (setting('maps_provider', 'google')) {
            'tomtom' => maps_eta_tomtom($b, $lat, $lng, $key),
            default  => maps_eta_routes($b, $lat, $lng, $key) ?? maps_eta_legacy($b, $lat, $lng, $key),
        };
        if ($minutes !== null) {
            return [$minutes, 'maps'];
        }
    }

    // تقدير: المسافة على الخريطة × ١٫٣٥ للشوارع، على متوسط السرعة
    $km    = haversine_km($b['lat'], $b['lng'], $lat, $lng) * 1.35;
    $speed = max(8, setting_int('avg_speed_kmh', 22));
    $drive = (int) ceil(($km / $speed) * 60);
    return [max(10, $drive + 5), 'estimate'];
}

/**
 * Routes API — ده اللي جوجل شغّال بيه دلوقتي.
 * المشاريع الجديدة على Google Cloud مابتقدرش تفعّل Distance Matrix القديم أصلًا.
 */
function maps_eta_routes(array $b, float $lat, float $lng, string $key): ?int
{
    $payload = [
        'origin'      => ['location' => ['latLng' => ['latitude' => (float) $b['lat'], 'longitude' => (float) $b['lng']]]],
        'destination' => ['location' => ['latLng' => ['latitude' => $lat, 'longitude' => $lng]]],
        'travelMode'  => 'DRIVE',
        'routingPreference' => 'TRAFFIC_AWARE',
        'languageCode'      => 'ar',
        'units'             => 'METRIC',
    ];
    [$status, $body] = http_post_json(
        'https://routes.googleapis.com/directions/v2:computeRoutes',
        $payload,
        [
            'X-Goog-Api-Key: ' . $key,
            'X-Goog-FieldMask: routes.duration,routes.distanceMeters',
        ]
    );
    if ($status !== 200) {
        return null;
    }
    $data = json_decode($body, true);
    $raw  = $data['routes'][0]['duration'] ?? '';          // بيرجع زي "1830s"
    $secs = (int) rtrim((string) $raw, 's');
    return $secs > 0 ? max(5, (int) ceil($secs / 60)) : null;
}

/**
 * TomTom Routing — مجاني من غير كارت، وبيحسب الزحمة الحقيقية.
 * الحساب المجاني فيه ٢٠ ألف طلب في الشهر، وده أكتر بكتير من اللي المحمصة محتاجاه.
 */
function maps_eta_tomtom(array $b, float $lat, float $lng, string $key): ?int
{
    $route = sprintf('%s,%s:%s,%s', $b['lat'], $b['lng'], $lat, $lng);

    // الحسابات الجديدة على خرايط Orbis، والقديمة على الكلاسيك — بنجرّب الاتنين
    $tries = [
        'https://api.tomtom.com/routing/1/calculateRoute/' . $route . '/json?' . http_build_query([
            'key'        => $key,
            'traffic'    => 'true',
            'travelMode' => 'car',
            'routeType'  => 'fastest',
        ]),
        'https://api.tomtom.com/maps/orbis/routing/calculateRoute/' . $route . '/json?' . http_build_query([
            'apiVersion' => '2',
            'key'        => $key,
            'traffic'    => 'true',
            'travelMode' => 'car',
            'routeType'  => 'fastest',
        ]),
    ];

    foreach ($tries as $url) {
        [$status, $body] = http_get($url);
        if ($status !== 200) {
            continue;
        }
        $data = json_decode($body, true);
        $secs = (int) ($data['routes'][0]['summary']['travelTimeInSeconds'] ?? 0);
        if ($secs > 0) {
            return max(5, (int) ceil($secs / 60));
        }
    }
    return null;
}

/** Distance Matrix القديم — للمشاريع اللي مفعّلاه من زمان. */
function maps_eta_legacy(array $b, float $lat, float $lng, string $key): ?int
{
    $url = 'https://maps.googleapis.com/maps/api/distancematrix/json?' . http_build_query([
        'origins'        => $b['lat'] . ',' . $b['lng'],
        'destinations'   => $lat . ',' . $lng,
        'mode'           => 'driving',
        'departure_time' => 'now',
        'language'       => 'ar',
        'key'            => $key,
    ]);
    [$status, $body] = http_get($url);
    if ($status !== 200) {
        return null;
    }
    $data    = json_decode($body, true);
    $element = $data['rows'][0]['elements'][0] ?? null;
    if (!is_array($element) || ($element['status'] ?? '') !== 'OK') {
        return null;
    }
    $secs = (int) ($element['duration_in_traffic']['value'] ?? $element['duration']['value'] ?? 0);
    return $secs > 0 ? max(5, (int) ceil($secs / 60)) : null;
}

/** الوقت المتبقي بالثواني لطلب خرج للتوصيل، أو null. */
function eta_remaining(array $order): ?int
{
    if (($order['status'] ?? '') !== 'shipping') {
        return null;
    }
    $minutes = (int) ($order['eta_minutes'] ?? 0);
    $since   = (int) ($order['shipped_at'] ?? 0);
    if ($minutes <= 0 || $since <= 0) {
        return null;
    }
    return ($since + $minutes * 60) - now();
}

/** صياغة الوقت بالعامية. */
function eta_text(int $seconds): string
{
    if ($seconds <= 0) {
        return 'وصل عندك أهو';
    }
    $minutes = (int) ceil($seconds / 60);
    if ($minutes <= 1) {
        return 'أقل من دقيقة';
    }
    if ($minutes < 60) {
        return $minutes . ' دقيقة';
    }
    $hours = intdiv($minutes, 60);
    $rest  = $minutes % 60;
    return $rest === 0 ? $hours . ' ساعة' : $hours . ' ساعة و' . $rest . ' دقيقة';
}

/** رابط خرايط لموقع العميل. */
function map_link(float $lat, float $lng): string
{
    return 'https://www.google.com/maps/search/?api=1&query=' . rawurlencode($lat . ',' . $lng);
}
