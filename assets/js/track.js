/* متابعة الطلب: الوقت المتبقي بيتحدّث كل ثانية، والحالة بتتسأل من السيرفر كل ١٠ ثواني. */
(function () {
  'use strict';
  var box = document.querySelector('[data-eta]');
  if (!box) { return; }

  var out = box.querySelector('[data-eta-value]');
  var url = box.getAttribute('data-eta-url');
  var remaining = parseInt(box.getAttribute('data-eta-remaining'), 10);
  if (isNaN(remaining)) { remaining = 0; }

  function label(seconds) {
    if (seconds <= 0) { return 'وصل عندك أهو'; }
    var minutes = Math.ceil(seconds / 60);
    if (minutes <= 1) { return 'أقل من دقيقة'; }
    if (minutes < 60) { return minutes + ' دقيقة'; }
    var hours = Math.floor(minutes / 60), rest = minutes % 60;
    return rest === 0 ? hours + ' ساعة' : hours + ' ساعة و' + rest + ' دقيقة';
  }

  function tick() {
    remaining -= 1;
    out.textContent = label(remaining);
  }
  var timer = setInterval(tick, 1000);
  out.textContent = label(remaining);

  function refresh() {
    if (!url) { return; }
    fetch(url, { headers: { 'Accept': 'application/json' }, cache: 'no-store' })
      .then(function (r) { return r.ok ? r.json() : null; })
      .then(function (data) {
        if (!data) { return; }
        if (data.status !== 'shipping') {
          clearInterval(timer);
          location.reload();
          return;
        }
        if (typeof data.remaining === 'number') { remaining = data.remaining; out.textContent = label(remaining); }
      })
      .catch(function () { /* الشبكة وقعت، العدّاد بيكمّل لوحده */ });
  }
  setInterval(refresh, 10000);
})();
