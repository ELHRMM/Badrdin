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
        if (typeof data.progress === 'number' && window.badrRideProgress) { window.badrRideProgress(data.progress); }
      })
      .catch(function () { /* الشبكة وقعت، العدّاد بيكمّل لوحده */ });
  }
  setInterval(refresh, 10000);
})();

/* ====== خريطة المندوب: بتتحرك على حسب الوقت الفاضل ====== */
(function () {
  'use strict';
  var box = document.querySelector('[data-ride]');
  if (!box) { return; }

  var path = box.querySelector('#ride-path');
  var done = box.querySelector('[data-ride-done]');
  var bike = box.querySelector('[data-ride-bike]');
  if (!path || !done || !bike || !path.getTotalLength) { return; }

  var len = path.getTotalLength();
  done.style.strokeDasharray = len + ' ' + len;

  var shown = -1;
  var target = parseFloat(box.getAttribute('data-progress')) || 0;

  function place(p) {
    p = Math.max(0.02, Math.min(0.98, p));
    done.style.strokeDashoffset = (len * (1 - p)).toFixed(2);
    var pt = path.getPointAtLength(len * p);
    bike.setAttribute('transform', 'translate(' + pt.x.toFixed(1) + ',' + pt.y.toFixed(1) + ')');
  }

  // حركة ناعمة من المكان الحالي للمكان الجديد
  function glide() {
    if (shown < 0) { shown = target; place(shown); return; }
    var step = (target - shown) * 0.08;
    if (Math.abs(target - shown) < 0.0005) { shown = target; }
    else { shown += step; }
    place(shown);
    requestAnimationFrame(glide);
  }
  requestAnimationFrame(glide);

  window.badrRideProgress = function (p) {
    if (typeof p === 'number' && p >= 0) { target = p; requestAnimationFrame(glide); }
  };
}());
