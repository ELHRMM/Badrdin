<?php
declare(strict_types=1);

/* ===========================================================
   اللغة: عربي (الأساس) وإنجليزي.
   النص العربي نفسه هو المفتاح، والإنجليزي جنبه في الجدول تحت.
   =========================================================== */

function lang(): string
{
    return ($_SESSION['lang'] ?? 'ar') === 'en' ? 'en' : 'ar';
}

function is_en(): bool
{
    return lang() === 'en';
}

function set_lang(string $code): void
{
    $_SESSION['lang'] = $code === 'en' ? 'en' : 'ar';
}

function dir_attr(): string
{
    return is_en() ? 'ltr' : 'rtl';
}

/** ترجمة نص واجهة. لو مفيش ترجمة بيرجع العربي زي ما هو. */
function t(string $ar, ?string $en = null): string
{
    if (!is_en()) {
        return $ar;
    }
    if ($en !== null) {
        return $en;
    }
    static $map = null;
    if ($map === null) {
        $map = require __DIR__ . '/lang_en.php';
    }
    return $map[$ar] ?? $ar;
}

/** اسم المنتج أو القسم بلغة الزائر. */
function tr_name(array $row): string
{
    if (is_en() && !empty($row['name_en'])) {
        return (string) $row['name_en'];
    }
    return (string) ($row['name'] ?? '');
}

function tr_blurb(array $row): string
{
    if (is_en() && !empty($row['blurb_en'])) {
        return (string) $row['blurb_en'];
    }
    return (string) ($row['blurb'] ?? '');
}

/** اسم الفرع بلغة الزائر. */
function tr_branch(int $id): string
{
    $name = branch_name($id);
    if (!is_en()) {
        return $name;
    }
    return ['التجمع' => 'New Cairo', 'المعادي' => 'Maadi'][$name] ?? $name;
}

/** السعر بصيغة اللغة. */
function money_l(int $piastres): string
{
    $value = number_format($piastres / 100, 2);
    return is_en() ? $value . ' EGP' : $value . ' جنيه';
}

function money_short_l(int $piastres): string
{
    $value = rtrim(rtrim(number_format($piastres / 100, 2), '0'), '.');
    return is_en() ? $value . ' EGP' : $value . ' جنيه';
}

/** وصف الكمية بلغة الزائر. */
function qty_label_l(array $product, int $qty): string
{
    if (!is_en()) {
        return qty_label($product, $qty);
    }
    if (($product['unit'] ?? 'kg') === 'piece') {
        return $qty . ($qty === 1 ? ' box' : ' boxes');
    }
    return $qty >= 1000
        ? rtrim(rtrim(number_format($qty / 1000, 2), '0'), '.') . ' kg'
        : $qty . ' g';
}

function unit_suffix_l(array $product): string
{
    if (!is_en()) {
        return unit_suffix($product);
    }
    return ($product['unit'] ?? 'kg') === 'piece' ? 'per box' : 'per kilo';
}

/** أوزان البيع بلغة الزائر. */
function weight_options_l(array $product): array
{
    if (!is_en()) {
        return weight_options($product);
    }
    if (($product['unit'] ?? 'kg') === 'piece') {
        return [1 => 'One box', 2 => 'Two boxes', 3 => '3 boxes', 5 => '5 boxes'];
    }
    return [125 => '125 g', 250 => '250 g', 500 => '500 g', 1000 => '1 kilo', 2000 => '2 kilos'];
}

function status_label_l(string $key): string
{
    if (!is_en()) {
        return status_label($key);
    }
    return [
        'new'       => 'New order',
        'preparing' => 'Being prepared',
        'ready'     => 'Ready at the shop',
        'shipping'  => 'On the way',
        'done'      => 'Delivered',
        'cancelled' => 'Cancelled',
    ][$key] ?? $key;
}

function fulfilment_label_l(string $key): string
{
    if (!is_en()) {
        return fulfilment_label($key);
    }
    return $key === 'pickup' ? 'Pick up from the shop' : 'Delivered to you';
}

function eta_text_l(int $seconds): string
{
    if (!is_en()) {
        return eta_text($seconds);
    }
    if ($seconds <= 0) {
        return 'Arriving now';
    }
    $minutes = (int) ceil($seconds / 60);
    if ($minutes <= 1) {
        return 'Less than a minute';
    }
    if ($minutes < 60) {
        return $minutes . ' minutes';
    }
    $hours = intdiv($minutes, 60);
    $rest  = $minutes % 60;
    return $rest === 0 ? $hours . ' hours' : $hours . 'h ' . $rest . 'm';
}

function date_l(int $ts): string
{
    if (!is_en()) {
        return ar_date($ts);
    }
    return date('j M Y, g:i a', $ts);
}

function delivery_range_text_l(): string
{
    if (!is_en()) {
        return delivery_range_text();
    }
    [$min, $max] = delivery_range();
    return $min === $max ? money_short_l($min) : money_short_l($min) . ' – ' . money_short_l($max);
}

function hours_text_l(): string
{
    if (!is_en()) {
        return hours_text();
    }
    return setting('open_from', '09:00') . ' – ' . setting('open_to', '04:00');
}
