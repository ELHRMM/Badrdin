/* صبّ اللبن: معادلات Navier–Stokes مكتوبة بـC ومترجمة لـWebAssembly، والرسم بـCanvas. */
(function () {
  'use strict';

  var root = document.getElementById('latte');
  if (!root || !window.WebAssembly) { return; }

  var cv = root.querySelector('canvas');
  var ctx = cv.getContext('2d', { alpha: false });
  var pourBtn = root.querySelector('[data-pour]');
  var clearBtn = root.querySelector('[data-clear]');
  var reduce = window.matchMedia && matchMedia('(prefers-reduced-motion: reduce)').matches;

  var fl = null, N = 0, small = document.createElement('canvas'), sctx, img;
  var visible = false, raf = 0, auto = null, down = false, last = null, lastPaint = 0;
  var vig = null;

  function sm(a, b, x) { x = Math.max(0, Math.min(1, (x - a) / (b - a))); return x * x * (3 - 2 * x); }
  function mix(a, b, t) { return a + (b - a) * t; }

  /* جدول التظليل بيتحسب مرة واحدة بدل كل فريم */
  function buildVignette() {
    vig = new Float32Array(N * N);
    for (var j = 0; j < N; j++) {
      for (var i = 0; i < N; i++) {
        var vx = (i - N / 2) / (N / 2), vy = (j - N / 2) / (N / 2);
        vig[j * N + i] = 1 - 0.28 * (vx * vx + vy * vy);
      }
    }
  }

  function paint() {
    var D = new Float32Array(fl.memory.buffer, fl.fl_dens(), (N + 2) * (N + 2));
    var px = img.data, W = N + 2;
    for (var j = 1; j <= N; j++) {
      for (var i = 1; i <= N; i++) {
        var d = D[i + W * j];
        var gx = D[i + 1 + W * j] - D[i - 1 + W * j];
        var gy = D[i + W * (j + 1)] - D[i + W * (j - 1)];
        var edge = Math.min(1, (Math.abs(gx) + Math.abs(gy)) * 2.4);
        var v = vig[(j - 1) * N + (i - 1)];
        var r = 58 * v, g = 31 * v, b = 16 * v;            // إسبريسو
        var rim = sm(0.02, 0.16, d) * (1 - sm(0.16, 0.5, d)); // هالة كراميل
        r = mix(r, 170, rim * 0.7); g = mix(g, 106, rim * 0.7); b = mix(b, 52, rim * 0.7);
        var m = sm(0.1, 0.5, d);
        r = mix(r, 248, m); g = mix(g, 233, m); b = mix(b, 205, m); // رغوة اللبن
        var shade = 1 - edge * 0.32;
        var o = ((j - 1) * N + (i - 1)) * 4;
        px[o] = r * shade; px[o + 1] = g * shade; px[o + 2] = b * shade; px[o + 3] = 255;
      }
    }
    sctx.putImageData(img, 0, 0);
    ctx.imageSmoothingEnabled = true;
    ctx.imageSmoothingQuality = 'medium';
    ctx.drawImage(small, 0, 0, cv.width, cv.height);
  }

  function frame(now) {
    raf = 0;
    if (auto) {
      var t = (now - auto.t0) / 1000;
      if (t < 2.6) {
        var k = t / 2.6, amp = 0.13 * (1 - 0.4 * k);
        fl.fl_splat(0.5 + amp * Math.sin(t * 11), 0.22 + 0.3 * k, amp * 11 * Math.cos(t * 11) * 0.016 * N * 0.3, 0.22, 0.95, 3.1);
      } else if (t < 3.5) {
        fl.fl_splat(0.5, 0.5 + ((t - 2.6) / 0.9) * 0.4, 0, 0.9, 0.35, 1.9);
      } else {
        auto = null;
      }
    }
    fl.fl_step(1 / 60);
    /* الرسم على ٤٠ إطار في الثانية يكفي ويريّح الموبايل */
    if (now - lastPaint > 24) { paint(); lastPaint = now; }
    if (visible && !document.hidden && !reduce) { raf = requestAnimationFrame(frame); }
  }

  function kick() { if (!raf) { raf = requestAnimationFrame(frame); } }

  function pos(e) {
    var r = cv.getBoundingClientRect();
    return { x: (e.clientX - r.left) / r.width, y: (e.clientY - r.top) / r.height };
  }

  cv.style.touchAction = 'none';
  cv.addEventListener('pointerdown', function (e) {
    if (!fl) { return; }
    down = true; last = pos(e);
    try { cv.setPointerCapture(e.pointerId); } catch (err) { /* لا شيء */ }
    fl.fl_splat(last.x, last.y, 0, 0, 0.9, 3.2);
    kick();
  });
  cv.addEventListener('pointermove', function (e) {
    if (!down || !fl) { return; }
    var p = pos(e);
    var dx = (p.x - last.x) * N * 1.4, dy = (p.y - last.y) * N * 1.4;
    var cl = function (v) { return Math.max(-3, Math.min(3, v)); };
    fl.fl_splat(p.x, p.y, cl(dx * 0.2), cl(dy * 0.2), 0.8, 3.2);
    last = p;
    kick();
    if (reduce) { fl.fl_step(1 / 60); paint(); }
  });
  ['pointerup', 'pointercancel', 'pointerleave'].forEach(function (n) {
    cv.addEventListener(n, function () { down = false; });
  });

  pourBtn.addEventListener('click', function () {
    if (!fl) { return; }
    fl.fl_clear();
    if (reduce) {
      for (var i = 0; i < 220; i++) {
        var t = i / 60;
        if (t < 2.6) {
          var k = t / 2.6, amp = 0.13 * (1 - 0.4 * k);
          fl.fl_splat(0.5 + amp * Math.sin(t * 11), 0.22 + 0.3 * k, amp * 11 * Math.cos(t * 11) * 0.016 * N * 0.3, 0.22, 0.95, 3.1);
        } else if (t < 3.5) {
          fl.fl_splat(0.5, 0.5 + (t - 2.6) / 0.9 * 0.4, 0, 0.9, 0.35, 1.9);
        }
        fl.fl_step(1 / 60);
      }
      paint();
      return;
    }
    auto = { t0: performance.now() };
    kick();
  });

  clearBtn.addEventListener('click', function () {
    if (!fl) { return; }
    fl.fl_clear(); paint(); kick();
  });

  function start(mod) {
    fl = (mod.instance || mod).exports;
    N = fl.fl_size();
    small.width = small.height = N;
    sctx = small.getContext('2d');
    img = sctx.createImageData(N, N);
    buildVignette();
    fl.fl_clear();
    paint();
    if ('IntersectionObserver' in window) {
      new IntersectionObserver(function (entries) {
        visible = entries[0].isIntersecting;
        if (visible) { lastPaint = 0; kick(); }
      }, { threshold: 0.2 }).observe(root);
    } else {
      visible = true; kick();
    }
    document.addEventListener('visibilitychange', function () { if (!document.hidden) { kick(); } });
  }

  var src = root.getAttribute('data-wasm') || 'assets/wasm/fluid.wasm';
  if (WebAssembly.instantiateStreaming) {
    WebAssembly.instantiateStreaming(fetch(src), {}).then(start).catch(function () {
      fetch(src).then(function (r) { return r.arrayBuffer(); })
        .then(function (b) { return WebAssembly.instantiate(b, {}); })
        .then(start).catch(function () { root.hidden = true; });
    });
  } else {
    fetch(src).then(function (r) { return r.arrayBuffer(); })
      .then(function (b) { return WebAssembly.instantiate(b, {}); })
      .then(start).catch(function () { root.hidden = true; });
  }
})();
