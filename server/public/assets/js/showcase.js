/* واجهة اللب: تبديل النوع، لف الكيس بالماوس أو اللمس، ولب بيتساقط ورا الكيس. */
(function () {
  'use strict';

  var root = document.getElementById('show');
  if (!root) { return; }

  var reduce = window.matchMedia && matchMedia('(prefers-reduced-motion: reduce)').matches;
  var fine = window.matchMedia && matchMedia('(hover: hover) and (pointer: fine)').matches;

  var thumbs = Array.prototype.slice.call(root.querySelectorAll('.show-thumb'));
  if (thumbs.length === 0) { return; }

  var stage = root.querySelector('[data-stage]');
  var spin = root.querySelector('[data-spin]');
  var pouch = spin ? spin.querySelector('.pouch') : null;
  var mainImg = root.querySelector('[data-main]');
  var photos = Array.prototype.slice.call(root.querySelectorAll('.p-photo'));
  var word = root.querySelector('[data-word]');
  var forms = Array.prototype.slice.call(root.querySelectorAll('.show-form'));
  var canvas = root.querySelector('.show-seeds');

  /* ---------- اللب المتساقط ---------- */

  var PALETTE = {
    syrian: [['#f4ecd6', '#cdbf93', '#6f5f33'], ['#e7dcbd', '#b9a876', '#5c4d26']],
    super: [['#fbe3a2', '#e6b452', '#9a6c1c'], ['#f6d78c', '#d8a03f', '#8a5d12']],
    wood: [['#d8b188', '#a97c4e', '#5e3c1d'], ['#c49b70', '#946a3e', '#4c2f14']],
    white: [['#fffdf4', '#e8ddc4', '#a89a76'], ['#f6efdc', '#d9cdae', '#938463']]
  };

  var seeds = [];
  var ctx = canvas ? canvas.getContext('2d') : null;
  var dpr = Math.min(window.devicePixelRatio || 1, 2);
  var W = 0, H = 0, tone = thumbs[0].dataset.tone || 'syrian';
  var pointer = { x: -999, y: -999, on: false };
  var raf = 0, prev = 0;

  function sizeCanvas() {
    if (!canvas) { return; }
    W = root.clientWidth;
    H = root.clientHeight;
    canvas.width = Math.max(1, Math.floor(W * dpr));
    canvas.height = Math.max(1, Math.floor(H * dpr));
  }

  function makeSeed(fresh) {
    var pal = PALETTE[tone] || PALETTE.syrian;
    return {
      x: Math.random() * W,
      y: fresh ? -Math.random() * H : Math.random() * H,
      len: 12 + Math.random() * 12,
      vy: 16 + Math.random() * 34,
      vx: (Math.random() - 0.5) * 10,
      a: Math.random() * Math.PI * 2,
      spin: (Math.random() - 0.5) * 1.6,
      c: pal[Math.random() < 0.5 ? 0 : 1],
      depth: 0.5 + Math.random() * 0.8
    };
  }

  function fillSeeds() {
    var count = W < 700 ? 34 : 64;
    seeds = [];
    for (var i = 0; i < count; i++) { seeds.push(makeSeed(false)); }
  }

  function drawSeed(s) {
    var rx = s.len / 2, ry = s.len * 0.3;
    ctx.save();
    ctx.translate(s.x * dpr, s.y * dpr);
    ctx.rotate(s.a);
    ctx.scale(dpr, dpr);
    var grad = ctx.createLinearGradient(-rx, -ry, rx, ry);
    grad.addColorStop(0, s.c[0]);
    grad.addColorStop(0.55, s.c[1]);
    grad.addColorStop(1, s.c[2]);
    ctx.fillStyle = grad;
    ctx.beginPath();
    ctx.moveTo(rx, 0);
    ctx.bezierCurveTo(rx * 0.35, -ry * 1.15, -rx * 0.95, -ry * 1.05, -rx, 0);
    ctx.bezierCurveTo(-rx * 0.95, ry * 1.05, rx * 0.35, ry * 1.15, rx, 0);
    ctx.closePath();
    ctx.fill();
    ctx.strokeStyle = 'rgba(60,40,15,.28)';
    ctx.lineWidth = Math.max(0.5, s.len * 0.03);
    ctx.stroke();
    ctx.restore();
  }

  function step(dt) {
    if (!ctx) { return; }
    ctx.setTransform(1, 0, 0, 1, 0, 0);
    ctx.clearRect(0, 0, canvas.width, canvas.height);
    for (var i = 0; i < seeds.length; i++) {
      var s = seeds[i];
      s.y += s.vy * s.depth * dt;
      s.x += s.vx * dt;
      s.a += s.spin * dt;
      if (pointer.on) {
        var dx = s.x - pointer.x, dy = s.y - pointer.y;
        var d2 = dx * dx + dy * dy;
        if (d2 < 19000 && d2 > 1) {
          var push = (1 - d2 / 19000) * 240 * dt;
          var d = Math.sqrt(d2);
          s.x += (dx / d) * push;
          s.y += (dy / d) * push;
        }
      }
      if (s.y > H + 30 || s.x < -40 || s.x > W + 40) {
        seeds[i] = makeSeed(true);
      } else {
        drawSeed(s);
      }
    }
  }

  /* ---------- اللف والميل ---------- */

  var cur = 0;
  var tilt = { rx: 0, ry: 0, sc: 1, lift: 0 };
  var target = { rx: 0, ry: 0, sc: 1, lift: 0 };
  var dragging = false, dragFrom = 0, dragBase = 0, dragOffset = 0;

  function frame(now) {
    raf = 0;
    var dt = Math.min(0.05, prev ? (now - prev) / 1000 : 0.016);
    prev = now;
    // كوم اللب الحقيقي شغال؟ يبقى مفيش لب بيمطر
    if (!reduce && !root.classList.contains('has-pile')) { step(dt); }
    if (pouch) {
      ['rx', 'ry', 'sc', 'lift'].forEach(function (k) {
        tilt[k] += (target[k] - tilt[k]) * Math.min(1, dt * 9);
      });
      if (!dragging) { dragOffset += (0 - dragOffset) * Math.min(1, dt * 6); }
      pouch.style.setProperty('--rx', tilt.rx.toFixed(2) + 'deg');
      pouch.style.setProperty('--ry', (tilt.ry + dragOffset).toFixed(2) + 'deg');
      pouch.style.setProperty('--sc', tilt.sc.toFixed(3));
      pouch.style.setProperty('--lift', tilt.lift.toFixed(1) + 'px');
    }
    if (word && fine) {
      root.style.setProperty('--wx', (tilt.ry * -1.1).toFixed(1) + 'px');
    }
    // الكيس ثابت ومفيش لب بيمطر: نوقف لحد ما حد يلمسه
    var rest = (reduce || root.classList.contains('has-pile')) && !dragging && Math.abs(dragOffset) < 0.05 &&
      ['rx', 'ry', 'sc', 'lift'].every(function (k) { return Math.abs(target[k] - tilt[k]) < 0.004; });
    if (!rest) { kick(); }
  }

  var visible = true;
  function kick() {
    if (!raf && visible && !document.hidden) { raf = requestAnimationFrame(frame); }
  }

  function pointerTargets(event) {
    if (!pouch) { return; }
    var box = pouch.getBoundingClientRect();
    var cx = box.left + box.width / 2;
    var cy = box.top + box.height / 2;
    var dx = Math.max(-1.4, Math.min(1.4, (event.clientX - cx) / (box.width * 2.2)));
    var dy = Math.max(-1.4, Math.min(1.4, (event.clientY - cy) / (box.height * 1.9)));
    var inside = event.clientX > box.left && event.clientX < box.right && event.clientY > box.top && event.clientY < box.bottom;
    target.ry = dx * 20;
    target.rx = -dy * 13;
    target.sc = inside ? 1.05 : 1;
    target.lift = inside ? -10 : 0;
  }

  root.addEventListener('pointermove', function (event) {
    var box = root.getBoundingClientRect();
    pointer.x = event.clientX - box.left;
    pointer.y = event.clientY - box.top;
    pointer.on = true;
    if (fine && !reduce) { pointerTargets(event); }
    if (dragging) {
      dragOffset = Math.max(-80, Math.min(80, dragBase + (event.clientX - dragFrom) * 0.45));
    }
    kick();
  });

  root.addEventListener('pointerleave', function () {
    pointer.on = false;
    target.rx = 0; target.ry = 0; target.sc = 1; target.lift = 0;
    kick();
  });

  if (stage) {
    stage.addEventListener('pointerdown', function (event) {
      if (event.target.closest('.show-buy')) { return; }
      dragging = true;
      dragFrom = event.clientX;
      dragBase = dragOffset;
      try { stage.setPointerCapture(event.pointerId); } catch (e) { /* لا شيء */ }
    });
    var release = function (event) {
      if (!dragging) { return; }
      dragging = false;
      var moved = event.clientX - dragFrom;
      if (Math.abs(moved) > 70) { go(cur + (moved < 0 ? 1 : -1), true); }
      kick();
    };
    stage.addEventListener('pointerup', release);
    stage.addEventListener('pointercancel', release);
  }

  /* ---------- تبديل النوع ---------- */

  var auto = true, timer = 0;

  function apply(index, animate) {
    var thumb = thumbs[index];
    cur = index;
    tone = thumb.dataset.tone || 'syrian';
    root.dataset.theme = tone;

    thumbs.forEach(function (t, i) { t.setAttribute('aria-selected', i === index ? 'true' : 'false'); });
    forms.forEach(function (f) { f.hidden = parseInt(f.dataset.i, 10) !== index; });

    var swap = function () {
      photos.forEach(function (img) { img.src = thumb.dataset.img; });
      if (mainImg) { mainImg.alt = thumb.dataset.alt || ''; }
      if (word) { word.textContent = thumb.dataset.word || ''; }
    };

    if (animate && !reduce && spin) {
      spin.classList.remove('go');
      void spin.offsetWidth;
      spin.classList.add('go');
      setTimeout(swap, 420);
    } else {
      swap();
    }
    if (!reduce) {
      fillSeeds();
      for (var i = 0; i < seeds.length; i++) { seeds[i].y = -Math.random() * H; }
    }
  }

  function go(index, byUser) {
    index = (index + thumbs.length) % thumbs.length;
    if (index === cur) { return; }
    if (byUser) {
      auto = false;
      clearInterval(timer);
    }
    apply(index, true);
  }

  thumbs.forEach(function (thumb, i) {
    thumb.addEventListener('click', function () { go(i, true); });
  });

  document.addEventListener('keydown', function (event) {
    var tag = (document.activeElement && document.activeElement.tagName) || '';
    if (/INPUT|TEXTAREA|SELECT/.test(tag)) { return; }
    if (event.key === 'ArrowLeft') { go(cur + 1, true); }
    if (event.key === 'ArrowRight') { go(cur - 1, true); }
  });

  if (!reduce) {
    timer = setInterval(function () {
      if (auto && visible && !dragging) { go(cur + 1, false); }
    }, 8000);
  }

  if ('IntersectionObserver' in window) {
    new IntersectionObserver(function (entries) {
      visible = entries[0].isIntersecting;
      if (visible) { prev = 0; kick(); }
    }, { threshold: 0.05 }).observe(root);
  }
  // اللي بيختار وزن ميتغيرش عليه النوع لوحده
  root.addEventListener('change', function () { auto = false; clearInterval(timer); });

  document.addEventListener('visibilitychange', function () { prev = 0; kick(); });

  var resizeTimer;
  window.addEventListener('resize', function () {
    clearTimeout(resizeTimer);
    resizeTimer = setTimeout(function () { sizeCanvas(); fillSeeds(); }, 150);
  });

  sizeCanvas();
  fillSeeds();
  apply(0, false);
  kick();

  // كوم اللب المجسم بيتحمل بعد ما الصفحة تخلص، ولو فشل القسم بيفضل زي ما هو
  var pile = root.getAttribute('data-pile');
  if (pile && !reduce && window.WebAssembly && !(navigator.connection && navigator.connection.saveData)) {
    var load = function () { import(pile).catch(function () { root.classList.remove('has-pile'); }); };
    if (document.readyState === 'complete') { setTimeout(load, 200); } else { window.addEventListener('load', function () { setTimeout(load, 200); }); }
  }
})();
