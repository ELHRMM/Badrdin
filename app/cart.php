<?php
declare(strict_types=1);

/** السلة محفوظة في الجلسة: [product_id => qty]. */
function cart_raw(): array
{
    $c = $_SESSION['cart'] ?? [];
    return is_array($c) ? $c : [];
}

function cart_add(int $productId, int $qty): bool
{
    $branch  = current_branch();
    $product = product_by_id($productId, $branch);
    if ($product === null) {
        return false;
    }
    $allowed = array_keys(weight_options($product));
    if (!in_array($qty, $allowed, true)) {
        return false;
    }
    if ((int) $product['grams'] <= 0) {
        return false; // خلص من الفرع
    }
    $cart = cart_raw();
    if (!isset($cart[$productId]) && count($cart) >= app_config('limits')['cart_max_items']) {
        return false;
    }
    $cart[$productId] = (int) ($cart[$productId] ?? 0) + $qty;
    $max = (int) $product['grams'];
    if ($cart[$productId] > $max) {
        $cart[$productId] = $max;
    }
    $_SESSION['cart'] = $cart;
    return true;
}

function cart_set(int $productId, int $qty): void
{
    $cart = cart_raw();
    if ($qty <= 0) {
        unset($cart[$productId]);
        $_SESSION['cart'] = $cart;
        return;
    }
    $product = product_by_id($productId, current_branch());
    if ($product === null) {
        unset($cart[$productId]);
        $_SESSION['cart'] = $cart;
        return;
    }
    // الكمية لازم تكون واحدة من الأوزان المعروضة، أو كمية سابقة مسموحة
    $allowed = array_keys(weight_options($product));
    if (!in_array($qty, $allowed, true)) {
        return;
    }
    $max = (int) $product['grams'];
    if ($max <= 0) {
        unset($cart[$productId]);
        $_SESSION['cart'] = $cart;
        return;
    }
    $cart[$productId] = min($qty, $max);
    $_SESSION['cart'] = $cart;
}

function cart_remove(int $productId): void
{
    $cart = cart_raw();
    unset($cart[$productId]);
    $_SESSION['cart'] = $cart;
}

function cart_clear(): void
{
    unset($_SESSION['cart']);
}

/** تفاصيل السلة محسوبة من قاعدة البيانات (الأسعار لا تأتي من العميل أبدًا). */
function cart_lines(): array
{
    $cart   = cart_raw();
    $branch = current_branch();
    $lines  = [];
    foreach ($cart as $pid => $qty) {
        $pid = (int) $pid;
        $qty = (int) $qty;
        if ($qty <= 0) {
            continue;
        }
        $product = product_by_id($pid, $branch);
        if ($product === null) {
            continue;
        }
        $available = (int) $product['grams'];
        $short     = $available > 0 && $qty > $available;
        if ($short) {
            $qty = $available;
        }
        if ($qty <= 0) {
            continue;
        }
        $lines[] = [
            'product'   => $product,
            'qty'       => $qty,
            'label'     => qty_label($product, $qty),
            'amount'    => price_for($product, $qty),
            'short'     => $short,
        ];
    }
    return $lines;
}

function cart_count(): int
{
    return count(cart_raw());
}

function cart_subtotal(?array $lines = null): int
{
    $lines ??= cart_lines();
    $sum = 0;
    foreach ($lines as $l) {
        $sum += (int) $l['amount'];
    }
    return $sum;
}

/**
 * مصاريف التوصيل: بتتحسب من مكان العميل بعد التأكيد.
 * قبل كده بنعرض مدى السعر بس.
 */
function delivery_fee(int $branch, int $subtotal, string $fulfilment, ?float $lat = null, ?float $lng = null): array
{
    if ($fulfilment === 'pickup') {
        return [0, null];
    }
    $free = setting_int('free_delivery_over', 0);
    if ($free > 0 && $subtotal >= $free) {
        return [0, null];
    }
    return delivery_fee_for($branch, $lat, $lng, $fulfilment);
}

/** إجمالي السلة بعد الخصم، من غير التوصيل. */
function cart_after_discount(?array $lines = null): array
{
    $lines    = $lines ?? cart_lines();
    $subtotal = cart_subtotal($lines);
    $coupon   = active_coupon($subtotal, current_branch());
    $discount = $coupon !== null ? coupon_amount($coupon, $subtotal) : 0;
    return [$subtotal, $discount, $coupon];
}
