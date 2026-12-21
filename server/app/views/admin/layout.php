<?php
/** @var string $content @var array $user */
$flash = flash();
$route = preg_replace('/[^a-z.]/', '', (string) ($_GET['r'] ?? 'admin'));
$isOwner  = ($user['role'] ?? '') === 'owner';
$myBranch = (int) ($user['branch'] ?? 0);
$waiting  = alerts_total($myBranch > 0 ? $myBranch : current_branch());
$items = [
    'admin'          => 'نظرة عامة',
    'admin.orders'   => 'الطلبات',
    'admin.products' => 'المنتجات والأسعار',
    'admin.alerts'   => 'مستنيين المتاح' . ($waiting > 0 ? ' (' . $waiting . ')' : ''),
    'admin.customers' => 'العملاء',
    'admin.gifts'    => 'الهدايا',
    'admin.report'   => 'تقرير المبيعات',
];
if ($isOwner) {
    $items['admin.categories'] = 'الأقسام';
    $items['admin.banners']  = 'بانرات العروض';
    $items['admin.sales']    = 'الخصومات';
    $items['admin.coupons']  = 'أكواد الخصم';
    $items['admin.push']     = 'إشعارات الموبايل';
    $items['admin.subs']     = 'اشتراكات البن';
    $items['admin.users']    = 'المستخدمين';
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
      <img class="brand-logo" src="<?= e(url('assets/img/logo-wide.png')) ?>" alt="" width="60" height="26">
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
      <div class="who-bar">
        <p class="who">
          <?= e($user['name'] ?? '') ?> —
          <?= $isOwner ? 'OWNER' : e('مدير فرع ' . branch_name($myBranch)) ?>
        </p>
        <form method="post" action="<?= e(r('admin.logout')) ?>" class="inline-form"
              data-confirm="<?= $isOwner ? 'تسجّل خروج من اللوحة؟' : 'تسجّل خروج؟ الجهاز ده هيحتاج الباسورد تاني علشان يدخل.' ?>">
          <?= csrf_field() ?>
          <button class="btn btn-small btn-out">تسجيل خروج</button>
        </form>
      </div>
    </header>
    <?php if ($flash !== null): ?><div class="flash flash-<?= e($flash['type']) ?>" role="status"><?= e($flash['message']) ?></div><?php endif; ?>

    <div class="ping" data-ping data-last-id="<?= (int) (scalar('SELECT MAX(id) FROM orders WHERE verified = 1') ?? 0) ?>"
         data-ping-url="<?= e(r('admin.ping')) ?>">
      <span class="ping-dot" aria-hidden="true"></span>
      <span>طلبات جديدة مستنية: <b data-ping-count>—</b></span>
      <button type="button" class="btn btn-small" data-ping-toggle aria-pressed="false">فعّل التنبيه</button>
      <span class="ping-note">سيب اللوحة مفتوحة — هتصوّت ويطلعلك إشعار أول ما يدخل طلب.</span>
    </div>

    <?= $content ?>
  </div>
</div>
</body>
</html>
