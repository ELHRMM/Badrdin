<?php
/** @var string $content @var array $user */
$flash = flash();
$route = preg_replace('/[^a-z.]/', '', (string) ($_GET['r'] ?? 'admin'));
$isOwner = ($user['role'] ?? '') === 'owner';
$items = [
    'admin'          => 'نظرة عامة',
    'admin.orders'   => 'الطلبات',
    'admin.products' => 'المنتجات والأسعار',
    'admin.banners'  => 'بانرات العروض',
    'admin.coupons'  => 'أكواد الخصم',
    'admin.alerts'   => 'مستنيين المتاح' . (alerts_total(current_branch()) > 0 ? ' (' . alerts_total(current_branch()) . ')' : ''),
    'admin.report'   => 'تقرير المبيعات',
];
if ($isOwner) {
    $items['admin.messages'] = 'سجل الرسائل';
    $items['admin.settings'] = 'الإعدادات والتأكيد';
    $items['admin.audit']    = 'سجل العمليات';
}
$items['admin.account'] = 'حسابي';
?><!doctype html>
<html lang="ar" dir="rtl">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title><?= e($title ?? 'الإدارة') ?> — بدر الدين</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Almarai:wght@400;700;800&family=IBM+Plex+Sans+Arabic:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= e(url('assets/css/app.css')) ?>">
<link rel="stylesheet" href="<?= e(url('assets/css/admin.css')) ?>">
<script src="<?= e(url('assets/js/store.js')) ?>" defer></script>
<script src="<?= e(url('assets/js/admin.js')) ?>" defer></script>
</head>
<body class="admin">
<div class="shell">
  <aside class="rail">
    <a class="rail-brand" href="<?= e(r('home')) ?>">
      <span class="brand-mark" aria-hidden="true">بد</span>
      <span>محمصة بدر الدين</span>
    </a>
    <nav class="rail-nav">
      <?php foreach ($items as $key => $label): ?>
        <a href="<?= e(r($key)) ?>"<?= $route === $key ? ' aria-current="page"' : '' ?>><?= e($label) ?></a>
      <?php endforeach; ?>
    </nav>
    <form class="rail-out" method="post" action="<?= e(r('admin.logout')) ?>">
      <?= csrf_field() ?>
      <button class="btn btn-quiet">خروج</button>
    </form>
  </aside>

  <div class="work">
    <header class="work-head">
      <h1><?= e($title ?? '') ?></h1>
      <p class="who"><?= e($user['name'] ?? '') ?> — <?= e($isOwner ? 'صاحب المحمصة' : 'مدير') ?></p>
    </header>
    <?php if ($flash !== null): ?><div class="flash flash-<?= e($flash['type']) ?>" role="status"><?= e($flash['message']) ?></div><?php endif; ?>
    <?= $content ?>
  </div>
</div>
</body>
</html>
