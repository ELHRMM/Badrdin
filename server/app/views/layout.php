<?php
/** @var string $content */
$flash     = flash();
$cartCount = cart_count();
$branchId  = current_branch();
$me        = customer();
$route     = preg_replace('/[^a-z.]/', '', (string) ($_GET['r'] ?? 'home')) ?: 'home';
$cartTotal = cart_subtotal();
$backHere  = r_raw(preg_replace('/[^a-z.]/', '', (string) ($_GET['r'] ?? 'home')) ?: 'home');
?><!doctype html>
<html lang="<?= e(lang()) ?>" dir="<?= e(dir_attr()) ?>">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="theme-color" content="#2E1A10">
<meta name="description" content="<?= e(is_en() ? 'Badr Alden Roastery — seeds, nuts and coffee roasted every day. Order online from New Cairo or Zahraa El Maadi.' : 'محمصة بدر الدين — لب ومكسرات وبن بنحمصه كل يوم. اطلب أونلاين من فرع التجمع أو زهراء المعادي.') ?>">
<title><?= e($title ?? t('محمصة بدر الدين')) ?></title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Almarai:wght@400;700;800&family=IBM+Plex+Sans+Arabic:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= e(url('assets/css/app.css')) ?>">
<link rel="stylesheet" href="<?= e(url('assets/css/premium.css')) ?>">
<link rel="icon" href="<?= e(url('assets/img/favicon-48.png')) ?>" type="image/png" sizes="48x48">
<link rel="icon" href="<?= e(url('assets/img/favicon-96.png')) ?>" type="image/png" sizes="96x96">
<meta name="app-base" content="<?= e(url('')) ?>">
<link rel="manifest" href="<?= e(url('manifest.webmanifest')) ?>">
<link rel="apple-touch-icon" href="<?= e(url('assets/img/app-180.png')) ?>">

<?php
/* شكل اللينك لما يتبعت في واتساب أو فيسبوك */
$ogDesc = is_en()
    ? 'Seeds, nuts and coffee roasted every day. Order online in Cairo.'
    : 'لب ومكسرات وبن بنحمصه كل يوم على دفعات صغيرة. اطلب أونلاين ويوصلك البيت.';

/* وصف مخصص لكل صفحة — ده اللي بيظهر تحت العنوان في جوجل */
if (($route ?? '') === 'product' && isset($product) && is_array($product)) {
    $blurb   = trim((string) ($product['blurb'] ?? ''));
    $ogDesc  = ($blurb !== '' ? $blurb . ' ' : '')
             . 'اطلب ' . $product['name'] . ' من محمصة بدر الدين — بنحمص كل يوم ونوصلك.';
} elseif (($route ?? '') === 'shop' && isset($active) && is_array($active)) {
    $ogDesc  = $active['name'] . ' من محمصة بدر الدين — طازة كل يوم، وبيوصلك البيت في التجمع وزهراء المعادي.';
} elseif (($route ?? '') === 'branches') {
    $ogDesc  = 'فروع محمصة بدر الدين: التجمع الخامس وزهراء المعادي. مواعيد العمل والعناوين على الخريطة.';
}
$ogTitle = $title ?? t('محمصة بدر الدين');
$ogUrl   = mail_site_url() . (string) ($_SERVER['REQUEST_URI'] ?? '/');
?>
<meta property="og:site_name" content="<?= e(t('محمصة بدر الدين')) ?>">
<meta property="og:type" content="website">
<meta property="og:locale" content="<?= e(is_en() ? 'en_US' : 'ar_EG') ?>">
<meta property="og:title" content="<?= e($ogTitle) ?>">
<meta property="og:description" content="<?= e($ogDesc) ?>">
<meta property="og:url" content="<?= e($ogUrl) ?>">
<meta property="og:image" content="<?= e(mail_site_url() . '/assets/img/og.png') ?>">
<meta property="og:image:width" content="1200">
<meta property="og:image:height" content="630">
<meta property="og:image:alt" content="Badr Alden Roastery">
<meta name="twitter:card" content="summary_large_image">
<meta name="twitter:title" content="<?= e($ogTitle) ?>">
<meta name="twitter:description" content="<?= e($ogDesc) ?>">
<meta name="twitter:image" content="<?= e(mail_site_url() . '/assets/img/og.png') ?>">
<link rel="canonical" href="<?= e($ogUrl) ?>">

<?php
/* بيانات منظمة — جوجل بيقراها ويعرض المنتج بالسعر والصورة في نتايج البحث */
$site = rtrim(mail_site_url(), '/');
$ld   = null;

if ($route === 'product' && isset($product) && is_array($product)) {
    $ld = [
        '@context'    => 'https://schema.org',
        '@type'       => 'Product',
        'name'        => (string) $product['name'],
        'description' => (string) ($product['blurb'] ?? $ogDesc),
        'sku'         => 'BD-' . (int) $product['id'],
        'brand'       => ['@type' => 'Brand', 'name' => 'محمصة بدر الدين'],
        'offers'      => [
            '@type'         => 'Offer',
            'url'           => $ogUrl,
            'priceCurrency' => 'EGP',
            'price'         => number_format(((int) ($product['price'] ?? 0)) / 100, 2, '.', ''),
            'availability'  => ((int) ($product['grams'] ?? 0)) > 0
                ? 'https://schema.org/InStock' : 'https://schema.org/OutOfStock',
            'seller'        => ['@type' => 'Organization', 'name' => 'محمصة بدر الدين'],
        ],
    ];
    $pImg = product_image($product);
    if ($pImg !== null) {
        $ld['image'] = str_starts_with($pImg, 'http') ? $pImg : $site . '/' . ltrim($pImg, '/');
    }
} elseif ($route === 'shop' && isset($active) && is_array($active) && isset($groups)) {
    $list = [];
    $n = 0;
    foreach ((array) $groups as $g) {
        foreach ((array) ($g['items'] ?? $g) as $it) {
            if (!is_array($it) || empty($it['slug'])) { continue; }
            $n++;
            $list[] = [
                '@type'    => 'ListItem',
                'position' => $n,
                'name'     => (string) ($it['name'] ?? ''),
                'url'      => $site . '/product/' . $it['slug'],
            ];
            if ($n >= 30) { break 2; }
        }
    }
    $ld = [
        '@context'        => 'https://schema.org',
        '@type'           => 'ItemList',
        'name'            => (string) $active['name'],
        'numberOfItems'   => count($list),
        'itemListElement' => $list,
    ];
} elseif ($route === 'home' || $route === 'branches') {
    $places = [];
    foreach (branches() as $bid => $b) {
        $places[] = [
            '@type'   => 'Store',
            'name'    => 'محمصة بدر الدين — ' . $b['name'],
            'address' => ['@type' => 'PostalAddress', 'streetAddress' => (string) ($b['area'] ?? ''), 'addressLocality' => 'القاهرة', 'addressCountry' => 'EG'],
            'geo'     => ['@type' => 'GeoCoordinates', 'latitude' => (float) $b['lat'], 'longitude' => (float) $b['lng']],
            'url'     => $site,
        ];
    }
    $ld = [
        '@context'       => 'https://schema.org',
        '@type'          => 'Organization',
        'name'           => 'محمصة بدر الدين',
        'alternateName'  => 'Badr Alden Roastery',
        'url'            => $site,
        'logo'           => $site . '/assets/img/logo-round.png',
        'image'          => $site . '/assets/img/og.png',
        'description'    => $ogDesc,
        'areaServed'     => 'القاهرة',
        'subOrganization' => $places,
    ];
}
?>
<?php if ($ld !== null): ?>
<script type="application/ld+json" nonce="<?= e(csp_nonce()) ?>"><?= json_encode($ld, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?></script>
<?php endif; ?>
<meta name="apple-mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-title" content="بدر الدين">
<?php
/* أول بانر بيتحمل مع الصفحة نفسها مش بعدها — ده اللي بيقطع تأخير الظهور */
$pre = isset($banners) && is_array($banners) ? (string) ($banners[0]['image'] ?? '') : '';
if (($_GET['r'] ?? '') === 'home' && $pre !== ''):
    $preBig   = product_image(['image' => $pre]) ?? '';
    $preSmall = banner_small_src((string) $pre);
?>
<link rel="preload" as="image" href="<?= e($preBig) ?>"
      <?= $preSmall !== null ? 'imagesrcset="' . e($preSmall) . ' 800w, ' . e($preBig) . ' 1600w" imagesizes="(max-width: 860px) 100vw, 1180px"' : '' ?>
      fetchpriority="high">
<?php endif; ?>
<?php $pixelId = trim((string) setting('fb_pixel', '')); ?>
<?php if ($pixelId !== ''): ?>
  <script src="<?= e(url('assets/js/pixel.js')) ?>" data-pixel="<?= e($pixelId) ?>" defer></script>
<?php endif; ?>
<?php if (setting('maps_provider', 'google') === 'tomtom' && setting('maps_api_key', '') !== ''): ?>
  <script src="<?= e(url('assets/js/pickmap.js')) ?>" defer></script>
<?php endif; ?>
<script src="<?= e(url('assets/js/store.js')) ?>" defer></script>
<script src="<?= e(url('assets/js/premium.js')) ?>" defer></script>
<?php if (!empty($showcase)): ?>
<script src="<?= e(url('assets/js/showcase.js')) ?>" defer></script>
<script src="<?= e(url('assets/js/latte.js')) ?>" defer></script>
<?php endif; ?>
<?php if (($_GET['r'] ?? '') === 'track'): ?>
<script src="<?= e(url('assets/js/track.js')) ?>" defer></script>
<?php endif; ?>
<?php if (($route ?? '') === 'checkout'): ?>
<script src="<?= e(url('assets/js/otp.js')) ?>" defer></script>
<?php endif; ?>
</head>
<?php
/* أحداث البيكسل بتتقري من هنا */
$trk = ['ev' => '', 'val' => '', 'ref' => '', 'name' => ''];
if ($route === 'done' && isset($order) && is_array($order)) {
    $trk = ['ev' => 'purchase', 'val' => number_format(((int) $order['total']) / 100, 2, '.', ''),
            'ref' => (string) $order['ref'], 'name' => ''];
} elseif ($route === 'checkout') {
    $trk = ['ev' => 'checkout', 'val' => number_format(cart_subtotal() / 100, 2, '.', ''), 'ref' => '', 'name' => ''];
} elseif ($route === 'product' && isset($product) && is_array($product)) {
    $trk = ['ev' => 'product', 'val' => number_format(((int) ($product['price'] ?? 0)) / 100, 2, '.', ''),
            'ref' => '', 'name' => (string) ($product['name'] ?? '')];
}
?>
<body<?= $trk['ev'] !== '' ? ' data-track="' . e($trk['ev']) . '" data-track-value="' . e($trk['val']) . '" data-track-ref="' . e($trk['ref']) . '" data-track-name="' . e($trk['name']) . '"' : '' ?>>
<a class="skip" href="#main"><?= e(t('روح للمحتوى')) ?></a>

<form class="branchbar" method="post" action="<?= e(r('branch.set')) ?>">
  <?= csrf_field() ?>
  <input type="hidden" name="back" value="<?= e($backHere) ?>">
  <span class="branchbar-label"><?= e(t('بتطلب من فرع')) ?></span>
  <div class="branchbar-pick">
    <?php foreach (branches() as $id => $b): $info = branch_info((int) $id); ?>
      <button type="submit" name="branch" value="<?= (int) $id ?>" class="branchbar-btn<?= $id === $branchId ? ' is-on' : '' ?>"<?= $id === $branchId ? ' aria-current="true"' : '' ?>>
        <b><?= e(tr_branch((int) $id)) ?></b>
        <small><?= e($info['short']) ?></small>
      </button>
    <?php endforeach; ?>
  </div>
  <span class="branchbar-note"><?= e(t('كل فرع ليه أسعاره والمتاح فيه، وطلبك بيروح للفرع اللي اخترته')) ?></span>
</form>

<header class="top">
  <div class="top-in">
    <button type="button" class="burger" data-drawer-open aria-expanded="false" aria-controls="drawer">
      <span class="burger-bars" aria-hidden="true"><i></i><i></i><i></i></span>
      <span class="sr-only"><?= e(t('افتح القايمة')) ?></span>
    </button>

    <a class="brand" href="<?= e(r('home')) ?>">
      <img class="brand-logo" src="<?= e(url('assets/img/logo-wide.png')) ?>" alt="" width="68" height="30">
      <span class="brand-text">
        <strong><?= e(is_en() ? 'Badr Alden' : 'محمصة بدر الدين') ?></strong>
        <small><?= e(is_en() ? 'ROASTERY' : 'BADR ALDEN ROASTERY') ?></small>
      </span>
    </a>

    <nav class="nav" aria-label="<?= e(t('أقسام الموقع')) ?>">
      <a href="<?= e(r('shop')) ?>"><?= e(t('الأصناف')) ?></a>
      <a href="<?= e(r('branches')) ?>"><?= e(t('فروعنا')) ?></a>
      <a href="<?= e(r('track')) ?>"><?= e(t('تتبع طلبك')) ?></a>
    </nav>

    <div class="top-side">
      <?php if ($me !== null): ?>
        <a class="top-account" href="<?= e(r('orders')) ?>"><?= e(t('حسابي')) ?></a>
      <?php else: ?>
        <a class="top-account" href="<?= e(r('login')) ?>"><?= e(t('دخول')) ?></a>
      <?php endif; ?>
      <?php
      $langArgs = ['to' => is_en() ? 'ar' : 'en', 'from' => $route];
      foreach (['c', 'slug', 't', 'q', 'tab'] as $keep) {
          if (isset($_GET[$keep])) {
              $langArgs[$keep] = clean_text((string) $_GET[$keep], 60);
          }
      }
      ?>
      <a class="lang-btn" href="<?= e(r('lang', $langArgs)) ?>" hreflang="<?= is_en() ? 'ar' : 'en' ?>"><?= is_en() ? 'ع' : 'EN' ?></a>
      <a class="cart-link<?= $cartCount > 0 ? ' has' : '' ?>" href="<?= e(r('cart')) ?>">
        <?= e(t('السلة')) ?><span class="cart-count" data-cart-count><?= (int) $cartCount ?></span>
      </a>
    </div>
  </div>
</header>

<?php if (!shop_open()): ?>
  <p class="closed-bar"><?= e(t('الفرع قافل دلوقتي')) ?><?= orders_paused() ? e(is_en() ? ' and orders are paused' : ' وبنوقف الطلبات') : '' ?> <?= e(t('— بنفتح')) ?> <?= e(hours_text_l()) ?><?= e(t('. تقدر تتفرج على الأصناف عادي.')) ?></p>
<?php endif; ?>

<?php if ($flash !== null): ?>
<div class="flash flash-<?= e($flash['type']) ?>" role="status"><?= e($flash['message']) ?></div>
<?php endif; ?>

<div class="drawer" id="drawer" data-drawer hidden>
  <div class="drawer-veil" data-drawer-close></div>
  <aside class="drawer-panel" role="dialog" aria-modal="true" aria-label="<?= e(t('القايمة')) ?>">
    <header class="drawer-head">
      <span class="brand">
        <img class="brand-logo" src="<?= e(url('assets/img/logo-wide.png')) ?>" alt="" width="68" height="30">
        <span class="brand-text">
          <strong><?= e(t('محمصة بدر الدين')) ?></strong>
          <small>BADR ALDEN ROASTERY</small>
        </span>
      </span>
      <button type="button" class="drawer-x" data-drawer-close aria-label="<?= e(t('اقفل القايمة')) ?>">×</button>
    </header>

    <nav class="drawer-nav" aria-label="<?= e(t('الأقسام')) ?>">
      <a href="<?= e(r('home')) ?>"><span class="dn-ico" aria-hidden="true">⌂</span> <?= e(t('الرئيسية')) ?></a>
      <a href="<?= e(r('shop')) ?>"><span class="dn-ico" aria-hidden="true">☰</span> <?= e(t('كل الأصناف')) ?></a>
      <a href="<?= e($me !== null ? r('orders') : r('track')) ?>"><span class="dn-ico" aria-hidden="true">▤</span> <?= e($me !== null ? t('طلباتي') : t('تتبع طلبك')) ?></a>
      <a href="<?= e($me !== null ? r('profile') : r('login')) ?>"><span class="dn-ico" aria-hidden="true">◍</span> <?= e($me !== null ? t('حسابي') : t('تسجيل الدخول')) ?></a>
      <a href="<?= e(r('branches')) ?>"><span class="dn-ico" aria-hidden="true">◎</span> <?= e(t('فروعنا')) ?></a>
    </nav>


    <div class="drawer-foot">
      <?php $waNumber = setting('whatsapp_order_number'); ?>
      <?php if ($waNumber !== ''): ?>
        <a class="btn btn-ghost btn-small" href="https://wa.me/<?= e(phone_intl($waNumber)) ?>" rel="noopener nofollow"><?= e(t('واتساب الفرع')) ?></a>
        <a class="btn btn-main btn-small" href="tel:<?= e($waNumber) ?>"><?= e(t('اتصل بينا')) ?></a>
      <?php endif; ?>
      <?php if ($me !== null): ?>
        <form method="post" action="<?= e(r('logout')) ?>">
          <?= csrf_field() ?>
          <button class="btn btn-quiet btn-small"><?= e(t('اخرج من الحساب')) ?></button>
        </form>
      <?php endif; ?>
    </div>

    <p class="drawer-legal">
      <a href="<?= e(r('terms')) ?>"><?= e(t('الشروط')) ?></a>
      <a href="<?= e(r('privacy')) ?>"><?= e(t('سياسة الخصوصية')) ?></a>
    </p>
  </aside>
</div>

<main id="main"><?= $content ?></main>

<nav class="tabbar" aria-label="<?= e(t('تنقل سريع')) ?>">
  <a href="<?= e(r('home')) ?>"<?= $route === 'home' ? ' aria-current="page"' : '' ?>>
    <span class="tab-ico" aria-hidden="true">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M3 10.5 12 3l9 7.5"/><path d="M5.5 9.5V20h13V9.5"/><path d="M9.5 20v-5.5h5V20"/></svg>
    </span>
    <?= e(t('الرئيسية')) ?>
  </a>
  <a href="<?= e(r('shop')) ?>"<?= in_array($route, ['shop', 'product'], true) ? ' aria-current="page"' : '' ?>>
    <span class="tab-ico" aria-hidden="true">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M4 7h16"/><path d="M4 12h16"/><path d="M4 17h10"/></svg>
    </span>
    <?= e(t('الأصناف')) ?>
  </a>
  <a href="<?= e($me !== null ? r('orders') : r('track')) ?>"<?= in_array($route, ['orders', 'track'], true) ? ' aria-current="page"' : '' ?>>
    <span class="tab-ico" aria-hidden="true">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M5 4h14v16l-3-2-2 2-2-2-2 2-2-2-3 2Z"/><path d="M9 9h6"/><path d="M9 13h4"/></svg>
    </span>
    <?= e(t('طلباتي')) ?>
  </a>
  <a href="<?= e($me !== null ? r('profile') : r('login')) ?>"<?= in_array($route, ['profile', 'login'], true) ? ' aria-current="page"' : '' ?>>
    <span class="tab-ico" aria-hidden="true">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="8" r="3.4"/><path d="M5 20c1.2-3.4 4-5 7-5s5.8 1.6 7 5"/></svg>
    </span>
    <?= e(t('حسابي')) ?>
  </a>
</nav>

<?php if (!in_array($route, ['cart', 'checkout'], true)): ?>
<a class="cart-bar" href="<?= e(r('cart')) ?>"<?= $cartCount > 0 ? '' : ' hidden' ?>>
  <span class="cart-bar-count" data-cart-count><?= (int) $cartCount ?></span>
  <span class="cart-bar-label"><?= e(t('كمل طلبك')) ?></span>
  <b class="cart-bar-total" data-cart-total><?= e(money_short_l($cartTotal)) ?></b>
</a>
<?php endif; ?>

<footer class="foot">
  <div class="foot-in">
    <div class="foot-brand">
      <strong><?= e(t('محمصة بدر الدين')) ?></strong>
      <p><?= e(is_en() ? 'Your crunch, now online.' : 'قرمشتك بقت أونلاين') ?></p>
    </div>
    <div class="foot-col">
      <h3><?= e(t('فروعنا')) ?></h3>
      <ul>
        <?php foreach (branches() as $id => $b): $info = branch_info((int) $id); ?>
          <li>
            <b><?= e(tr_branch((int) $id)) ?></b><br>
            <?= e($info['area']) ?>
            <?php if ($info['map'] !== ''): ?>
              <br><a class="map-link" href="<?= e($info['map']) ?>" target="_blank" rel="noopener nofollow">
<?= e(t('افتحه على الخرايط')) ?><span class="map-go" aria-hidden="true">↗</span>
              </a>
            <?php endif; ?>
          </li>
        <?php endforeach; ?>
      </ul>
      <p class="foot-note"><?= e(is_en() ? 'Open ' . hours_text_l() . ' every day.' : 'فاتحين ' . hours_text_l() . '، طول أيام الأسبوع.') ?></p>
    </div>
  </div>
  <div class="foot-base">
    <span>© <?= date('Y') ?> <?= e(t('محمصة بدر الدين')) ?></span>
    <span class="foot-links">
      <a href="<?= e(r('terms')) ?>"><?= e(t('الشروط')) ?></a>
      <a href="<?= e(r('privacy')) ?>"><?= e(t('الخصوصية')) ?></a>
    </span>
  </div>
  <div class="foot-credit">
    <a href="https://instagram.com/elhrmm" target="_blank" rel="noopener" dir="ltr" aria-label="Coded by 3laa Nashat — Instagram">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
        <rect x="2.5" y="2.5" width="19" height="19" rx="5.5"></rect>
        <circle cx="12" cy="12" r="4.2"></circle>
        <circle cx="17.6" cy="6.4" r="1.1" fill="currentColor" stroke="none"></circle>
      </svg>
      Coded by 3laa Nashat
    </a>
  </div>
</footer>
</body>
</html>
