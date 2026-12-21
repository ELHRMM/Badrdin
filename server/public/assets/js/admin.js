/* تنبيه الطلبات الجديدة في اللوحة: بيسأل السيرفر كل ٢٠ ثانية ويصوّت لو جه طلب. */
(function () {
  'use strict';

  var bar = document.querySelector('[data-ping]');
  if (!bar) { return; }

  var url = bar.getAttribute('data-ping-url');
  var btn = bar.querySelector('[data-ping-toggle]');
  var out = bar.querySelector('[data-ping-count]');
  var lastId = parseInt(bar.getAttribute('data-last-id'), 10) || 0;
  var sound = false;
  var baseTitle = document.title;

  try {
    sound = localStorage.getItem('badr_sound') === '1';
  } catch (e) { /* المتصفح مانع التخزين */ }

  var paint = function () {
    btn.textContent = sound ? 'التنبيه شغّال ✓' : 'فعّل التنبيه';
    btn.setAttribute('aria-pressed', sound ? 'true' : 'false');
  };
  paint();

  // إشعار المتصفح — بيوصل حتى لو اللوحة في تاب تاني
  var notify = function (d) {
    if (!('Notification' in window) || Notification.permission !== 'granted') { return; }
    try {
      var n = new Notification('طلب جديد 🧡 ' + (d.last_ref || ''), {
        body: (d.last_name || 'عميل') + ' — ' + (d.last_total || '') + (d.last_branch ? ' — ' + d.last_branch : ''),
        tag: 'badr-order-' + d.last_id,
        requireInteraction: true
      });
      n.onclick = function () { window.focus(); if (d.url) { location.href = d.url; } n.close(); };
    } catch (e) { /* المتصفح رافض */ }
  };

  var beep = function () {
    if (!sound || !window.AudioContext) { return; }
    try {
      var ctx = new AudioContext();
      var play = function (at, freq) {
        var osc = ctx.createOscillator();
        var gain = ctx.createGain();
        osc.type = 'sine';
        osc.frequency.value = freq;
        gain.gain.setValueAtTime(0.0001, ctx.currentTime + at);
        gain.gain.exponentialRampToValueAtTime(0.25, ctx.currentTime + at + 0.02);
        gain.gain.exponentialRampToValueAtTime(0.0001, ctx.currentTime + at + 0.32);
        osc.connect(gain); gain.connect(ctx.destination);
        osc.start(ctx.currentTime + at); osc.stop(ctx.currentTime + at + 0.34);
      };
      play(0, 880); play(0.22, 1180);
      setTimeout(function () { ctx.close(); }, 1200);
    } catch (e) { /* الصوت محتاج تفاعل من المستخدم */ }
  };

  btn.addEventListener('click', function () {
    sound = !sound;
    try { localStorage.setItem('badr_sound', sound ? '1' : '0'); } catch (e) { /* تمام */ }
    paint();
    if (sound) {
      beep();
      if ('Notification' in window && Notification.permission === 'default') {
        Notification.requestPermission();
      }
    }
  });

  var ask = function () {
    fetch(url, { headers: { Accept: 'application/json' }, cache: 'no-store' })
      .then(function (r) { return r.ok ? r.json() : null; })
      .then(function (d) {
        if (!d) { return; }
        if (out) { out.textContent = d.new; }
        bar.classList.toggle('has-new', d.new > 0);
        document.title = d.new > 0 ? '(' + d.new + ') ' + baseTitle : baseTitle;
        if (d.last_id > lastId) {
          if (lastId > 0) {
            beep();
            notify(d);
            bar.classList.add('ping-flash');
            setTimeout(function () { bar.classList.remove('ping-flash'); }, 2500);
          }
          lastId = d.last_id;
        }
      })
      .catch(function () { /* الشبكة وقعت، هنجرب تاني */ });
  };

  setInterval(ask, 20000);
  ask();
})();

/* تأكيد قبل أي حاجة مش بترجع (مسح طلب مثلًا) */
(function () {
  'use strict';
  document.addEventListener('submit', function (ev) {
    var f = ev.target;
    if (!f || !f.getAttribute) { return; }
    var msg = f.getAttribute('data-confirm');
    if (msg && !window.confirm(msg)) { ev.preventDefault(); }
  });
}());

/* «علّم الكل» في جدول المنتجات */
(function () {
  'use strict';
  document.addEventListener('change', function (ev) {
    var all = ev.target;
    if (!all || !all.matches || !all.matches('[data-check-all]')) { return; }
    var cls = all.getAttribute('data-check-all');
    document.querySelectorAll('input.' + cls).forEach(function (b) { b.checked = all.checked; });
  });
}());
