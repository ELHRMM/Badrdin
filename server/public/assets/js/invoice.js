/* زرار الطباعة — ملف منفصل عشان الـCSP مابيسمحش بسكربت جوه الصفحة */
(function () {
  'use strict';
  var btn = document.querySelector('[data-print]');
  if (btn) { btn.addEventListener('click', function () { window.print(); }); }
  // لو فتحتها بـ?print=1 بتطبع لوحدها
  if (location.search.indexOf('print=1') !== -1) {
    window.addEventListener('load', function () { setTimeout(window.print, 400); });
  }
}());
