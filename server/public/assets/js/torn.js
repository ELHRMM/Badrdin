/* نتيجة الحيطة: ورقة إمبارح قماشة من نقط مربوطة ببعض (Verlet 3D)، بتتشد من الصباع وتتقطع من فوق مسمار مسمار. */
(function () {
  'use strict';
  var root = document.getElementById('torn'); if (!root) { return; }
  var cal = root.querySelector('.torn-cal'), base = cal.querySelector('canvas'), T = JSON.parse(root.dataset.t);
  var en = document.documentElement.lang === 'en', calm = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  var dpr = Math.min(2, window.devicePixelRatio || 1), W = 0, H = 0, sheet = null, air = null, g = null, P = [], L = [], run = false, grab = null, state = 'wait', auto = 0, ox = 0, oy = 0, CX = 8, CY = 10;

  function part(d, o) { o.timeZone = 'Africa/Cairo'; return new Intl.DateTimeFormat(en ? 'en-GB' : 'ar-EG-u-nu-latn', o).format(d); }
  function paint(c, old) {
    var d = new Date(Date.now() - (old ? 864e5 : 0)), x = c.getContext('2d'); c.width = W * dpr; c.height = H * dpr; x.scale(dpr, dpr);
    x.fillStyle = old ? '#efe3cc' : '#fffaf0'; x.fillRect(0, 0, W, H);
    x.fillStyle = old ? '#8b7461' : '#2e1a10'; x.fillRect(0, 0, W, H * 0.25);
    x.textAlign = 'center'; x.textBaseline = 'middle'; x.direction = en ? 'ltr' : 'rtl';
    var f = function (s, w) { x.font = (w || 800) + ' ' + H * s + 'px Almarai, Tahoma, sans-serif'; };
    x.fillStyle = '#fff'; f(0.105); x.fillText(old ? T[0] : T[1], W / 2, H * 0.155);
    x.fillStyle = old ? '#8b7461' : '#ed6a1e'; f(0.36); x.fillText(part(d, { day: 'numeric' }).replace(/[^0-9]/g, ''), W / 2, H * 0.51);
    x.fillStyle = old ? '#8b7461' : '#2e1a10'; f(0.082, 700); x.fillText(part(d, { weekday: 'long' }) + (en ? ' ' : '، ') + part(d, { month: 'long' }), W / 2, H * 0.755);
    f(0.075); x.fillStyle = old ? '#a08a75' : '#a8480c'; x.fillText(old ? T[3] : T[2], W / 2, H * 0.89);
  }
  function setup() {
    W = cal.clientWidth; H = cal.clientHeight; if (!W) { return; }
    paint(base, state !== 'done' && !calm); sheet = document.createElement('canvas'); paint(sheet, true);
    if (calm) { state = 'done'; root.classList.add('is-torn'); }
  }
  function build() {
    var a = root.getBoundingClientRect(), b = cal.getBoundingClientRect(), i, j; ox = b.left - a.left; oy = b.top - a.top; P = []; L = [];
    air = document.createElement('canvas'); air.className = 'torn-air'; air.width = a.width * dpr; air.height = a.height * dpr; root.appendChild(air); g = air.getContext('2d');
    for (j = 0; j <= CY; j++) { for (i = 0; i <= CX; i++) { var x = W * i / CX, y = H * j / CY; P.push({ x: x, y: y, z: 0, a: x, b: y, c: 0, hx: x, hy: y, pin: j === 0 }); } }
    var link = function (p, q, k) { var m = P[p], n = P[q]; L.push([m, n, Math.hypot(m.x - n.x, m.y - n.y), k]); }, w = CX + 1;
    for (j = 0; j <= CY; j++) { for (i = 0; i <= CX; i++) { var n = j * w + i; if (i < CX) { link(n, n + 1, 1); } if (j < CY) { link(n, n + w, 1); } if (i < CX && j < CY) { link(n, n + w + 1, 0.7); link(n + 1, n + w, 0.7); } if (i < CX - 1) { link(n, n + 2, 0.22); } if (j < CY - 1) { link(n, n + 2 * w, 0.22); } } }
    paint(base, false);
  }
  function near(x, y) { var best = null, d = 1e9; P.forEach(function (p) { if (p.hy < H * 0.35) { return; } var q = Math.hypot(p.x - x, p.y - y); if (q < d) { d = q; best = p; } }); return best; }
  var loose = 0, t = 0;
  function sim(dt) {
    t += dt; var i, k, wind = loose ? Math.sin(t * 9) * 260 : 0;
    P.forEach(function (p) {
      if (p.pin) { return; }
      var vx = (p.x - p.a) * 0.985, vy = (p.y - p.b) * 0.985, vz = (p.z - p.c) * 0.96; p.a = p.x; p.b = p.y; p.c = p.z;
      p.x += vx + (loose ? Math.sin(t * 5 + p.hy * 0.02) * 320 : 0) * dt * dt; p.y += vy + (loose ? 1050 : 500) * dt * dt; p.z += vz + (wind + Math.sin(p.hx * 0.05 + t * 7) * 190) * dt * dt;
    });
    if (auto) {
      // ايد خفية بتشد الطرف لو العميل ماقطعهاش بنفسه
      auto += dt; var e = Math.min(1, auto / 0.75); grab.x = W * (0.94 - e * 0.75); grab.y = H * (1 + 0.62 * e * e) - Math.sin(e * 3.14) * H * 0.2; grab.z = Math.sin(e * 3.14) * 90;
    }
    for (k = 0; k < 9; k++) {
      if (grab) { grab.p.x = grab.x; grab.p.y = grab.y; grab.p.z = grab.z; }
      for (i = 0; i < L.length; i++) { var l = L[i], a = l[0], b = l[1], x = b.x - a.x, y = b.y - a.y, z = b.z - a.z, d = Math.sqrt(x * x + y * y + z * z) || 1e-4, f = (d - l[2]) / d * 0.5 * l[3]; if (!a.pin) { a.x += x * f; a.y += y * f; a.z += z * f; } if (!b.pin) { b.x -= x * f; b.y -= y * f; b.z -= z * f; } }
    }
    // المسمار بيسيب لما الشد عليه يزيد، والقطع بيمشي للي جنبه
    var left = 0, w = CX + 1, snap = null, most = 0;
    for (i = 0; i <= CX; i++) { if (!P[i].pin) { continue; } left++; var q = P[i + w], s = Math.hypot(q.x - P[i].x, q.y - P[i].y, q.z - P[i].z) / (H / CY), lim = (i > 0 && !P[i - 1].pin) || (i < CX && !P[i + 1].pin) ? 1.05 : 1.17; if (s > lim && s - lim > most) { most = s - lim; snap = P[i]; } }
    if (snap) { snap.pin = false; left--; }
    if (!left && !loose) { loose = 1; grab = null; auto = 0; root.classList.add('is-torn'); cal.animate([{ transform: 'rotate(-3deg) scale(1.04)' }, { transform: 'rotate(2deg)' }, { transform: 'none' }], { duration: 420, easing: 'ease-out' }); if (navigator.vibrate) { try { navigator.vibrate(20); } catch (er) { /* مش مهم */ } } }
  }
  function tri(p, q, r, u0, v0, u1, v1, u2, v2) {
    var nx = (q.y - p.y) * (r.z - p.z) - (q.z - p.z) * (r.y - p.y), ny = (q.z - p.z) * (r.x - p.x) - (q.x - p.x) * (r.z - p.z), nz = (q.x - p.x) * (r.y - p.y) - (q.y - p.y) * (r.x - p.x), nl = Math.hypot(nx, ny, nz) || 1;
    var s = function (m) { var k = 1 + m.z / 700; return [ox + W / 2 + (m.x - W / 2) * k, oy + H / 2 + (m.y - H / 2) * k]; }, A = s(p), B = s(q), C = s(r), mx = (A[0] + B[0] + C[0]) / 3, my = (A[1] + B[1] + C[1]) / 3;
    var o = function (m) { var x = m[0] - mx, y = m[1] - my, d = Math.hypot(x, y) || 1; return [m[0] + x / d * 0.7, m[1] + y / d * 0.7]; }, a = o(A), b = o(B), c = o(C);
    g.save(); g.beginPath(); g.moveTo(a[0], a[1]); g.lineTo(b[0], b[1]); g.lineTo(c[0], c[1]); g.closePath();
    var light = Math.abs(nz / nl) * 0.75 + 0.25 + (nx / nl) * 0.18 * (nz > 0 ? 1 : -1);
    if (nz > 0) {
      g.clip(); var du1 = u1 - u0, dv1 = v1 - v0, du2 = u2 - u0, dv2 = v2 - v0, D = du1 * dv2 - du2 * dv1, m11 = ((B[0] - A[0]) * dv2 - (C[0] - A[0]) * dv1) / D, m12 = ((B[1] - A[1]) * dv2 - (C[1] - A[1]) * dv1) / D, m21 = ((C[0] - A[0]) * du1 - (B[0] - A[0]) * du2) / D, m22 = ((C[1] - A[1]) * du1 - (B[1] - A[1]) * du2) / D;
      g.transform(m11, m12, m21, m22, A[0] - m11 * u0 - m21 * v0, A[1] - m12 * u0 - m22 * v0); g.drawImage(sheet, 0, 0, W, H); g.globalAlpha = Math.max(0, Math.min(0.6, 1 - light)); g.fillStyle = '#3a1c08'; g.fillRect(-5, -5, W + 10, H + 10);
    } else { g.fillStyle = '#e2d2b4'; g.fill(); g.globalAlpha = Math.max(0, Math.min(0.55, 1.05 - light)); g.fillStyle = '#4a2a10'; g.fill(); }
    g.restore();
  }
  function draw() {
    g.setTransform(dpr, 0, 0, dpr, 0, 0); g.clearRect(0, 0, air.width, air.height); var q = [], w = CX + 1, i, j;
    for (j = 0; j < CY; j++) { for (i = 0; i < CX; i++) { var n = j * w + i; q.push([n, P[n].z + P[n + w + 1].z]); } }
    q.sort(function (a, b) { return a[1] - b[1]; });
    // ضل الورقة على اللي تحتها
    g.save(); g.shadowColor = 'rgba(60,20,0,.35)'; g.shadowBlur = 14 * dpr; g.shadowOffsetY = 8 * dpr; g.fillStyle = '#e2d2b4'; g.beginPath(); var edge = []; for (i = 0; i <= CX; i++) { edge.push(P[i]); } for (j = 1; j <= CY; j++) { edge.push(P[j * w + CX]); } for (i = CX - 1; i >= 0; i--) { edge.push(P[CY * w + i]); } for (j = CY - 1; j > 0; j--) { edge.push(P[j * w]); }
    edge.forEach(function (p, k) { var s = 1 + p.z / 700, x = ox + W / 2 + (p.x - W / 2) * s, y = oy + H / 2 + (p.y - H / 2) * s; if (k) { g.lineTo(x, y); } else { g.moveTo(x, y); } }); g.fill(); g.restore();
    q.forEach(function (e) { var n = e[0], a = n % w, b = (n - a) / w, u = W * a / CX, v = H * b / CY, uu = W * (a + 1) / CX, vv = H * (b + 1) / CY; tri(P[n], P[n + 1], P[n + w], u, v, uu, v, u, vv); tri(P[n + 1], P[n + w + 1], P[n + w], uu, v, uu, vv, u, vv); });
  }
  var last = 0, acc = 0;
  function frame(now) {
    if (!run) { return; } acc = Math.min(0.05, acc + (now - last) / 1000 || 0.016); last = now;
    while (acc >= 1 / 90) { sim(1 / 90); acc -= 1 / 90; } draw();
    var low = Math.min.apply(null, P.map(function (p) { return p.y; }));
    if (loose && (oy + low > root.clientHeight + 30 || t > 7)) { run = false; state = 'done'; air.remove(); air = null; return; }
    requestAnimationFrame(frame);
  }
  function go(kind, ev) {
    if (state === 'done' && !calm) { state = 'wait'; root.classList.remove('is-torn'); setup(); if (kind !== 'auto') { return; } }
    if (state !== 'wait' || !W) { return; }
    state = 'run'; loose = 0; t = 0; build(); run = true; last = performance.now(); acc = 0;
    if (kind === 'drag') { hold(ev); } else { auto = 0.001; grab = { p: P[P.length - 1], x: W, y: H, z: 0 }; }
    requestAnimationFrame(frame);
  }
  function at(ev) { var b = root.getBoundingClientRect(); return [ev.clientX - b.left - ox, ev.clientY - b.top - oy]; }
  function hold(ev) { var m = at(ev), p = near(m[0], m[1]); auto = 0; grab = { p: p, x: p.x, y: p.y, z: 30, dx: p.x - m[0], dy: p.y - m[1] }; }
  var down = null;
  cal.addEventListener('pointerdown', function (ev) { down = [ev.clientX, ev.clientY]; if (state === 'run' && !loose) { hold(ev); } try { cal.setPointerCapture(ev.pointerId); } catch (e) { /* قديم */ } });
  cal.addEventListener('pointermove', function (ev) {
    if (!down) { return; }
    if (state === 'wait' && Math.hypot(ev.clientX - down[0], ev.clientY - down[1]) > 5) { go('drag', ev); }
    if (grab && !auto && !loose) { var m = at(ev); grab.x = m[0] + grab.dx; grab.y = m[1] + grab.dy; grab.z = 40; }
  });
  // ساب الورقة قبل ما تتقطع كلها؟ تكمل لوحدها
  function up() { if (down && grab && !auto && !loose) { auto = 0.001; grab.p = P[P.length - 1]; } down = null; }
  cal.addEventListener('pointerup', up); cal.addEventListener('pointercancel', up);
  cal.addEventListener('click', function () { if (state !== 'run') { go('tap'); } });
  window.addEventListener('resize', function () { if (state !== 'run') { setup(); } });
  (document.fonts && document.fonts.load ? Promise.all([document.fonts.load('800 20px Almarai', 'إمبارح'), document.fonts.load('700 20px Almarai', 'إمبارح')]).catch(function () {}) : Promise.resolve()).then(function () {
    setup();
    if (!('IntersectionObserver' in window)) { return; }
    var tm, io = new IntersectionObserver(function (e) { clearTimeout(tm); if (e[0].isIntersecting && state === 'wait') { tm = setTimeout(function () { if (state === 'wait' && !down) { io.disconnect(); go('auto'); } }, 1600); } }, { threshold: 0.8 });
    io.observe(root);
  });
}());
