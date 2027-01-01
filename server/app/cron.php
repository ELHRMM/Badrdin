<?php
declare(strict_types=1);

/*
 * المهام المتكررة — بتشتغل من Cron Job في Hostinger كل ساعة:
 *   /usr/bin/php /home/<user>/domains/badralden.com/public_html/app/cron.php
 *
 * - تذكير الاشتراكات قبل معادها بيوم
 * - تحويل الاشتراكات اللي معادها جه لطلبات
 * - تنبيه «البن قرب يخلص»
 *
 * من سطر الأوامر بس — مجلد app مقفول على الويب أصلاً، والسطر ده ضمان زيادة.
 */
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require __DIR__ . '/bootstrap.php';

// مرة واحدة بس في نفس الوقت
$lock = fopen(dirname(__DIR__) . '/storage/cron.lock', 'c');
if ($lock === false || !flock($lock, LOCK_EX | LOCK_NB)) {
    exit(0);
}

try {
    db_migrate();
    // الموقع مقفول (عداد الافتتاح أو صيانة): مفيش طلبات ولا إشعارات
    $closed = soon_on() || setting_int('maintenance', 0) === 1;
    $r = $closed ? [0, 0, 0] : [sub_remind_run(), sub_run(), low_run()];
    media_cards_build(200);
    setting_set('cron_last', (string) now());
    setting_set('cron_last_result', ($closed ? 'مقفول' : 'تمام') . ' — تذكير ' . $r[0] . '، طلبات اشتراك ' . $r[1] . '، «قرب يخلص» ' . $r[2]);
} catch (Throwable $e) {
    error_log('[badr-cron] ' . $e->getMessage());
    setting_set('cron_last', (string) now());
    setting_set('cron_last_result', 'خطأ: ' . mb_substr($e->getMessage(), 0, 120));
} finally {
    flock($lock, LOCK_UN);
    fclose($lock);
}
