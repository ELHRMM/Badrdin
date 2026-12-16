<?php
// سيرفر الاختبار: داتابيز جديدة من البذرة، مفتوحة ٢٤ ساعة، والكود في سجل الرسايل
require __DIR__ . '/../server/app/bootstrap.php';
setting_set('soon', '0');
setting_set('maintenance', '0');
setting_set('otp_channel', 'log');
setting_set('open_from', '00:00');
setting_set('open_to', '00:00');
setting_set('min_order', '10000');
setting_set('loyalty_on', '1');
setting_set('whatsapp_order_number', '01000000000');
echo "server ready: ", scalar('SELECT COUNT(*) FROM products'), " products\n";
