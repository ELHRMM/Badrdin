/* عدّاد صفحة «قربنا نفتح». الثواني الفاضلة جاية من السيرفر،
   فالعدّاد مظبوط حتى لو ساعة جهاز الزائر غلط. */
(function () {
  'use strict';

  var root = document.getElementById('soon');
  if (!root) { return; }

  var left = parseInt(root.getAttribute('data-left'), 10) || 0;
  var hasCount = !!document.getElementById('d');
  var span = parseInt(root.getAttribute('data-span'), 10) || (7 * 24 * 3600);
  var started = Date.now();

  var el = {
    d: document.getElementById('d'), h: document.getElementById('h'),
    m: document.getElementById('m'), s: document.getElementById('s'),
    bar: document.getElementById('bar'), stage: document.getElementById('stage'),
    head: document.getElementById('head'), lede: document.getElementById('lede')
  };

  var STAGES = [[0, 'لسه فاتح'], [0.30, 'وسط'], [0.62, 'بيغمق'], [0.86, 'قربنا خالص']];

  function two(n) { return n < 10 ? '0' + n : '' + n; }

  function put(node, value) {
    if (node.textContent === value) { return; }
    node.textContent = value;
    node.classList.remove('tick');
    void node.offsetWidth;
    node.classList.add('tick');
  }

  function frame() {
    if (!hasCount) { return; }
    var rest = left - Math.floor((Date.now() - started) / 1000);

    if (rest <= 0) {
      document.body.classList.add('opened');
      el.head.setAttribute('dir', 'rtl');
      el.head.textContent = 'فتحنا';
      el.lede.textContent = 'الموقع بقى شغّال.';
      return;
    }

    put(el.d, two(Math.floor(rest / 86400)));
    put(el.h, two(Math.floor((rest % 86400) / 3600)));
    put(el.m, two(Math.floor((rest % 3600) / 60)));
    put(el.s, two(rest % 60));

    var done = Math.min(1, Math.max(0, 1 - rest / span));
    el.bar.style.setProperty('--p', (done * 100).toFixed(1) + '%');
    for (var i = STAGES.length - 1; i >= 0; i--) {
      if (done >= STAGES[i][0]) { el.stage.textContent = STAGES[i][1]; break; }
    }
  }

  frame();
  setInterval(frame, 1000);

  /* حبّات اللب في الخلفية */
  var canvas = document.getElementById('seeds');
  if (!canvas) { return; }
  var ctx = canvas.getContext('2d');
  var slow = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  var TONES = ['#b8873a', '#8a5a2b', '#ed6a1e', '#6d4423'];
  var seeds = [], w = 0, h = 0;

  function size() {
    var dpr = Math.min(window.devicePixelRatio || 1, 2);
    w = canvas.clientWidth; h = canvas.clientHeight;
    canvas.width = Math.round(w * dpr); canvas.height = Math.round(h * dpr);
    ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
    var want = Math.min(34, Math.round(w * h / 32000));
    seeds = [];
    for (var i = 0; i < want; i++) {
      seeds.push({
        x: Math.random() * w, y: Math.random() * h,
        r: 4 + Math.random() * 6, a: Math.random() * Math.PI,
        spin: (Math.random() - 0.5) * 0.011,
        vy: 0.07 + Math.random() * 0.18, vx: (Math.random() - 0.5) * 0.12,
        tone: TONES[(Math.random() * TONES.length) | 0],
        dim: 0.09 + Math.random() * 0.14
      });
    }
  }

  function seed(s) {
    ctx.save();
    ctx.translate(s.x, s.y); ctx.rotate(s.a);
    ctx.globalAlpha = s.dim; ctx.fillStyle = s.tone;
    ctx.beginPath();
    ctx.ellipse(0, 0, s.r * 0.62, s.r, 0, 0, Math.PI * 2);
    ctx.fill();
    ctx.globalAlpha = s.dim * 0.75;
    ctx.strokeStyle = '#2e1a10';
    ctx.lineWidth = Math.max(0.8, s.r * 0.14);
    ctx.beginPath();
    ctx.moveTo(0, -s.r * 0.6);
    ctx.quadraticCurveTo(s.r * 0.2, 0, 0, s.r * 0.6);
    ctx.stroke();
    ctx.restore();
  }

  function draw() {
    ctx.clearRect(0, 0, w, h);
    for (var i = 0; i < seeds.length; i++) {
      var s = seeds[i];
      s.y += s.vy; s.x += s.vx; s.a += s.spin;
      if (s.y - s.r > h) { s.y = -s.r * 2; s.x = Math.random() * w; }
      if (s.x < -20) { s.x = w + 20; } else if (s.x > w + 20) { s.x = -20; }
      seed(s);
    }
    if (!document.hidden) { requestAnimationFrame(draw); }
  }

  function still() { for (var i = 0; i < seeds.length; i++) { seed(seeds[i]); } }

  size();
  if (slow) { still(); } else {
    requestAnimationFrame(draw);
    document.addEventListener('visibilitychange', function () {
      if (!document.hidden) { requestAnimationFrame(draw); }
    });
  }
  var t;
  window.addEventListener('resize', function () {
    clearTimeout(t);
    t = setTimeout(function () { size(); if (slow) { still(); } }, 180);
  });
}());
