<?php /** قالب صفحة «قربنا نفتح» — مستقل بستايله */ ?><!doctype html>
<html lang="ar" dir="rtl">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($title ?? 'قربنا نفتح — محمصة بدر الدين') ?></title>
<meta name="description" content="موقع محمصة بدر الدين بيتجهّز. لب ومكسرات وبن بنحمّصه كل يوم، وقريب تقدر تطلب أونلاين.">
<meta name="theme-color" content="#2e1a10">

<?php $soonImg = mail_site_url() . '/assets/img/og.png'; ?>
<meta property="og:site_name" content="محمصة بدر الدين">
<meta property="og:type" content="website">
<meta property="og:locale" content="ar_EG">
<meta property="og:title" content="محمصة بدر الدين — قربنا نفتح">
<meta property="og:description" content="لب ومكسرات وبن بنحمّصه كل يوم على دفعات صغيرة. الموقع بيتجهّز، وقريب تطلب أونلاين ويوصلك البيت.">
<meta property="og:url" content="<?= e(mail_site_url()) ?>">
<meta property="og:image" content="<?= e($soonImg) ?>">
<meta property="og:image:width" content="1200">
<meta property="og:image:height" content="630">
<meta name="twitter:card" content="summary_large_image">
<meta name="twitter:title" content="محمصة بدر الدين — قربنا نفتح">
<meta name="twitter:image" content="<?= e($soonImg) ?>">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Almarai:wght@400;700;800&family=IBM+Plex+Sans+Arabic:wght@400;500&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= e(url('assets/css/soon.css')) ?>">
<link rel="icon" href="<?= e(url('assets/img/favicon.svg')) ?>" type="image/svg+xml">
</head>
<body>
<?= $content ?>
<script src="<?= e(url('assets/js/soon.js')) ?>" defer></script>
</body>
</html>
