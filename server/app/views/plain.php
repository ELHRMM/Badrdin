<?php /** قالب بسيط من غير هيدر ولا فوتر */ ?><!doctype html>
<html lang="ar" dir="rtl">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex">
<title><?= e($title ?? 'محمصة بدر الدين') ?></title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Almarai:wght@400;700;800&family=IBM+Plex+Sans+Arabic:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= e(url('assets/css/app.css')) ?>">
<link rel="icon" href="<?= e(url('assets/img/favicon-48.png')) ?>" type="image/png" sizes="48x48">
<link rel="icon" href="<?= e(url('assets/img/favicon-96.png')) ?>" type="image/png" sizes="96x96">
<link rel="apple-touch-icon" href="<?= e(url('assets/img/app-180.png')) ?>">
</head>
<body class="plain-page">
<main><?= $content ?></main>
</body>
</html>
