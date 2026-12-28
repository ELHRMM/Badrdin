// كوم اللب حوالين الكيس في «اللب اللي بتحبه»: بيزيد وينقص مع الوزن المختار.
// لو المتصفح ضعيف أو مش بيدعم، القسم بيفضل بشكله العادي.
import * as T from './three-2.min.js';
import physics from './pile-physics.js';

const root = document.getElementById('show'), pouch = root.querySelector('.pouch'), stage = root.querySelector('[data-stage]');
const rand = ((s) => () => (s = (s * 16807) % 2147483647) / 2147483647)(77);
function seedGeo(id) {
  const L = 12, S = 14, p = [], uv = [], ix = [];
  const shape = {
    syrian: [(t) => 0.31 * Math.pow(1 - t, 0.72) * Math.pow(1 + t, 0.42), (w) => w * 0.62, 0.56],
    super: [(t) => 0.335 * Math.pow(1 - t, 0.6) * Math.pow(1 + t, 0.4), (w) => 0.045 + w * 0.26, 0.52],
    wood: [(t) => 0.205 * Math.pow(1 - Math.pow(Math.abs(t), 3.4), 0.5) * (1 - 0.16 * t), (w) => w * 0.72, 0.55],
    white: [(t) => 0.33 * Math.pow(1 - t, 0.68) * Math.pow(1 + t, 0.4), (w) => 0.04 + w * 0.28, 0.55],
  }[id];
  for (let i = 0; i <= L; i++) {
    const t = -Math.cos((i / L) * Math.PI), w = i === 0 || i === L ? 0.004 : shape[0](t), h = i === 0 || i === L ? 0.004 : shape[1](w);
    for (let j = 0; j <= S; j++) {
      const a = (j / S) * Math.PI * 2, c = Math.cos(a), s = Math.sin(a);
      const lip = id === 'super' || id === 'white' ? 1 + 0.3 * Math.pow(Math.abs(c), 10) : 1; // حرف بارز حوالين حبة القرع
      p.push(t * shape[2], Math.sign(s) * Math.pow(Math.abs(s), 0.85) * h * lip, c * w); uv.push(j / S, i / L);
    }
  }
  for (let i = 0; i < L; i++) for (let j = 0; j < S; j++) { const a = i * (S + 1) + j, b = a + S + 1; ix.push(a, b, a + 1, b, b + 1, a + 1); }
  const g = new T.BufferGeometry(); g.setAttribute('position', new T.Float32BufferAttribute(p, 3)); g.setAttribute('uv', new T.Float32BufferAttribute(uv, 2)); g.setIndex(ix); g.computeVertexNormals(); return g;
}
// اللب الخشب: برميل مفلطح، نهاياته مقطوعة، عقدة على كل ركن، وضلوع بارزة بالطول
function woodGeo() {
  const p = [], uv = [], ix = [], S = 28, g2 = (x, m, w) => Math.exp(-(((x - m) / w) ** 2)), wrap = (a) => Math.atan2(Math.sin(a), Math.cos(a));
  const rows = [[-0.485, 0], [-0.482, 0.42], [-0.468, 0.74], [-0.44, 0.93], [-0.405, 1], [-0.36, 1], [-0.3, 1], [-0.2, 1], [-0.1, 1], [0, 1], [0.1, 1], [0.2, 1], [0.3, 1], [0.36, 1], [0.405, 1], [0.44, 0.93], [0.468, 0.74], [0.482, 0.42], [0.485, 0]], L = rows.length - 1;
  rows.forEach(([x, k], i) => {
    const a = Math.abs(x) / 0.485, body = 0.24 * (1 - 0.46 * a ** 2) * (1 - 0.14 * x), end = g2(a, 0.9, 0.13);
    for (let j = 0; j <= S; j++) {
      const f = (j / S) * Math.PI * 2, c = Math.cos(f), s = Math.sin(f);
      let knob = 0, rib = 0;
      for (const q of [0.62, Math.PI - 0.62, Math.PI + 0.62, -0.62]) { knob += g2(wrap(f - q), 0, 0.36); rib += g2(wrap(f - q), 0, 0.15); }
      for (const q of [Math.PI / 2, -Math.PI / 2]) rib += 0.55 * g2(wrap(f - q), 0, 0.12);
      const r = k * (1 + 0.4 * knob * end + 0.1 * rib * (1 - 0.6 * end));
      p.push(x + Math.sign(x) * 0.035 * knob * end, s * body * 0.74 * r, c * body * r); uv.push(j / S, i / L);
    }
  });
  for (let i = 0; i < L; i++) for (let j = 0; j < S; j++) { const a = i * (S + 1) + j, b = a + S + 1; ix.push(a, b, a + 1, b, b + 1, a + 1); }
  const g = new T.BufferGeometry(); g.setAttribute('position', new T.Float32BufferAttribute(p, 3)); g.setAttribute('uv', new T.Float32BufferAttribute(uv, 2)); g.setIndex(ix); g.computeVertexNormals(); return g;
}
function seedTex(id) {
  const c = document.createElement('canvas'); c.width = 256; c.height = 128; const x = c.getContext('2d');
  const fill = { syrian: '#1b1917', super: '#cf9128', wood: '#a88672', white: '#eadfc6' }[id]; x.fillStyle = fill; x.fillRect(0, 0, 256, 128);
  const line = (u, w, col, al) => { x.globalAlpha = al; x.strokeStyle = col; x.lineWidth = w; x.beginPath(); for (let y = 0; y <= 128; y += 8) x.lineTo(u + Math.sin(y * 0.07 + u) * 1.6 + (rand() - 0.5) * 1.6, y); x.stroke(); };
  if (id === 'syrian') { for (const u of [4, 30, 47, 80, 98, 124, 132, 158, 175, 208, 226, 252]) line(u, 3 + rand() * 4.5, '#efe4cd', 0.92); for (let i = 0; i < 26; i++) line(rand() * 256, 1, '#6b6156', 0.5); }
  if (id === 'super' || id === 'white') { const e = id === 'super' ? '#f0bd55' : '#fff8e6', d = id === 'super' ? '#8f5a12' : '#b89f72'; for (const u of [0, 128, 256]) { line(u, 22, e, 0.9); } for (const u of [15, 113, 143, 241]) line(u, 3, d, 0.55); for (let i = 0; i < 260; i++) { x.globalAlpha = 0.13; x.fillStyle = rand() > 0.5 ? d : e; x.beginPath(); x.arc(rand() * 256, rand() * 128, 1 + rand() * 5, 0, 7); x.fill(); } }
  if (id === 'wood') {
    for (let i = 0; i < 420; i++) { x.globalAlpha = 0.1; x.fillStyle = rand() > 0.5 ? '#6f503c' : '#c4a283'; x.beginPath(); x.arc(rand() * 256, rand() * 128, 1 + rand() * 6, 0, 7); x.fill(); }
    for (const q of [0.62, Math.PI - 0.62, Math.PI + 0.62, Math.PI * 2 - 0.62]) { const u = (q / Math.PI / 2) * 256; line(u, 5, '#cfae8e', 0.8); line(u - 7, 3, '#5f4433', 0.75); line(u + 7, 3, '#5f4433', 0.75); }
  }
  const g = x.createLinearGradient(0, 0, 0, 128); g.addColorStop(0, 'rgba(60,34,14,.6)'); g.addColorStop(0.16, 'rgba(60,34,14,0)'); g.addColorStop(0.9, 'rgba(60,34,14,0)'); g.addColorStop(1, 'rgba(60,34,14,.45)'); x.globalAlpha = 1; x.fillStyle = g; x.fillRect(0, 0, 256, 128);
  const t = new T.CanvasTexture(c); t.colorSpace = T.SRGBColorSpace; t.anisotropy = 4; return t;
}
const looks = {}, look = (id) => looks[id] || (looks[id] = { geo: id === 'wood' ? woodGeo() : seedGeo(id), tex: seedTex(id) });
const known = ['syrian', 'super', 'wood', 'white'], tone = () => (known.includes(root.dataset.theme) ? root.dataset.theme : 'syrian');
const RIM = { syrian: 0xc6dd7a, super: 0xffb94a, wood: 0xff9a5a, white: 0x7fe0d0 }, MAX = 420;

const canvas = document.createElement('canvas'); canvas.className = 'show-pile'; canvas.setAttribute('aria-hidden', 'true');
const R = new T.WebGLRenderer({ canvas, alpha: true, antialias: true });
let dpr = Math.min(devicePixelRatio || 1, 2); R.setPixelRatio(dpr);
R.toneMapping = T.NeutralToneMapping; R.toneMappingExposure = 1.05; R.shadowMap.enabled = true; R.shadowMap.type = T.PCFShadowMap;
const scene = new T.Scene(), cam = new T.PerspectiveCamera(20, 1, 1, 80);
{
  const env = new T.Scene(); env.background = new T.Color(0x17110a);
  const box = (c, k, x, y, z, w, h) => { const m = new T.Mesh(new T.PlaneGeometry(w, h), new T.MeshBasicMaterial({ color: new T.Color(c).multiplyScalar(k), side: T.DoubleSide })); m.position.set(x, y, z); m.lookAt(0, 0, 0); env.add(m); };
  box(0xfff1da, 9, 0, 9, 3, 9, 5); box(0xffd9a8, 5, -9, 3, 4, 3, 9); box(0xfff6ea, 6, 9, 4, 5, 2.4, 9);
  const pm = new T.PMREMGenerator(R); scene.environment = pm.fromScene(env, 0.03).texture; scene.environmentIntensity = 0.62;
}
const key = new T.SpotLight(0xffe8c8, 520, 40, 0.5, 0.6, 1.6); key.position.set(5.5, 15, 8); key.castShadow = true;
key.shadow.mapSize.set(1024, 1024); key.shadow.camera.near = 6; key.shadow.camera.far = 30; key.shadow.bias = -0.0006; key.shadow.normalBias = 0.03;
const rim = new T.PointLight(RIM[tone()], 120, 30, 1.7); rim.position.set(-7, 5, -5);
scene.add(key, key.target, rim, new T.HemisphereLight(0xfff0d8, 0x2a1c10, 0.5));
const mat = new T.MeshStandardMaterial({ map: look(tone()).tex, bumpMap: look(tone()).tex, bumpScale: 1.4, roughness: 0.5 });
const inst = () => { const m = new T.InstancedMesh(look(tone()).geo, mat, MAX), c = new T.Color(); m.instanceMatrix.setUsage(T.DynamicDrawUsage); m.frustumCulled = false; for (let i = 0; i < MAX; i++) m.setColorAt(i, c.setHSL(0.08, 0.18 * rand(), 0.72 + 0.28 * rand())); m.count = 0; scene.add(m); return m; };
// اللب الخشب درجاته متفاوتة أكتر من الباقي
const tint = (id) => { const c = new T.Color(); for (const m of [seeds, ghosts]) { for (let i = 0; i < MAX; i++) m.setColorAt(i, id === 'wood' ? c.setHSL(0.03, 0.16 * rand(), 0.42 + 0.55 * rand()) : c.setHSL(0.08, 0.18 * rand(), 0.72 + 0.28 * rand())); m.instanceColor.needsUpdate = true; } };
const seeds = inst(), ghosts = inst(); tint(tone()); seeds.castShadow = seeds.receiveShadow = true;
const floor = new T.Mesh(new T.PlaneGeometry(40, 40), new T.ShadowMaterial({ opacity: 0.42 })); floor.rotation.x = -Math.PI / 2; floor.receiveShadow = true; scene.add(floor);
// الكيس نفسه صورة في الصفحة. ده ظله الشفاف: بيخفي الحبات اللي وراه
const PW = 4.1, PH = PW * 887 / 560, TILT = 0.27;
const mask = new T.Mesh(new T.PlaneGeometry(PW, PH), new T.MeshBasicMaterial({ colorWrite: false, side: T.DoubleSide })); { const p = mask.geometry.attributes.position; for (let i = 0; i < p.count; i++) { const b = p.getY(i) < 0; p.setX(i, p.getX(i) * (b ? 0.87 : 0.965)); p.setY(i, p.getY(i) + PH / 2 - (b ? 0 : 0.06)); } }
mask.renderOrder = -1; mask.rotation.x = -TILT; scene.add(mask);

const { instance: { exports: P } } = await WebAssembly.instantiate(physics, {});
const buf = () => new Float32Array(P.memory.buffer, P.out(), 700 * 16), gv = new Float32Array(MAX * 4); let gn = 0;
function eject(k) {
  const n = P.count(), b = buf(); k = Math.min(k, n);
  for (let i = n - k; i < n && gn < MAX; i++) { ghosts.instanceMatrix.array.set(b.subarray(i * 16, i * 16 + 16), gn * 16); gv.set([(rand() - 0.5) * 6, 9 + rand() * 8, (rand() - 0.5) * 4, 1], gn * 4); gn++; }
  P.drop(k);
}
// الوزن المختار -> عدد حبات
const G = [[0, 0], [125, 60], [250, 105], [500, 170], [1000, 235], [2000, 310]];
const amount = () => {
  const f = [...root.querySelectorAll('.show-form')].find((x) => !x.hidden), q = f && f.querySelector('input[name=qty]:checked'), g = q ? +q.value : 0;
  for (let i = 1; i < G.length; i++) if (g <= G[i][0]) return Math.round(G[i - 1][1] + ((G[i][1] - G[i - 1][1]) * (g - G[i - 1][0])) / (G[i][0] - G[i - 1][0]));
  return G[5][1];
};
let target = 0, cur = tone(), swapAt = 0, baseW = 1, run = false, last = 0, acc = 0, quiet = 0, seen = true, slow = 0, dead = false;
function sync() {
  const t = tone(); if (t !== cur) { cur = t; eject(P.count()); swapAt = performance.now() + 380; rim.color.set(RIM[t]); }
  target = amount(); if (P.count() > target) eject(P.count() - target); wake();
}
function size() {
  const w = root.clientWidth, h = root.clientHeight; if (!w || !h) return;
  let x = 0, y = 0; for (let e = pouch; e && e !== root; e = e.offsetParent) { x += e.offsetLeft; y += e.offsetTop; }
  baseW = pouch.offsetWidth; const bx = x + baseW / 2, by = y + pouch.offsetHeight - baseW * 0.05, u = PW / baseW, D = 26;
  R.setSize(w, h, false); cam.aspect = w / h; cam.fov = (Math.atan((h * u) / 2 / D) * 360) / Math.PI; cam.position.set(0, Math.sin(TILT) * D, Math.cos(TILT) * D); cam.lookAt(0, 0, 0);
  cam.setViewOffset(w, h, w / 2 - bx, h / 2 - by, w, h);
  const half = (matchMedia('(min-width: 1001px)').matches ? stage.clientWidth / 2 : Math.min(bx, w - bx)) * u - 0.35; P.room(Math.max(3, Math.min(5.6, half)), 2.9); P.nozzle(0, Math.min(14, by * u + 0.5), 0); wake();
}
function sim(dt) {
  if (swapAt && performance.now() > swapAt) { swapAt = 0; const l = look(cur); seeds.geometry = ghosts.geometry = l.geo; mat.map = mat.bumpMap = l.tex; mat.roughness = cur === 'wood' ? 0.72 : 0.5; tint(cur); }
  if (!swapAt && P.count() < target) P.add(Math.min(4, target - P.count()));
  P.turn((parseFloat(pouch.style.getPropertyValue('--ry')) || 0) * Math.PI / 180); P.step(dt);
  const a = ghosts.instanceMatrix.array;
  for (let i = 0; i < gn; i++) { const v = i * 4, m = i * 16; gv[v + 1] -= 20 * dt; gv[v + 3] -= dt * 1.5; if (gv[v + 3] <= 0) { gn--; a.copyWithin(m, gn * 16, gn * 16 + 16); gv.copyWithin(v, gn * 4, gn * 4 + 4); i--; continue; } a[m + 12] += gv[v] * dt; a[m + 13] += gv[v + 1] * dt; a[m + 14] += gv[v + 2] * dt; if (gv[v + 3] < 0.4) for (let q = 0; q < 11; q++) a[m + q] *= 1 - dt * 7; }
}
function draw() {
  const n = P.count(); seeds.instanceMatrix.array.set(buf().subarray(0, n * 16)); seeds.instanceMatrix.needsUpdate = true; seeds.count = n; ghosts.count = gn; ghosts.instanceMatrix.needsUpdate = true;
  mask.scale.x = Math.max(0.04, Math.min(1.05, pouch.getBoundingClientRect().width / baseW)); R.render(scene, cam);
}
function frame(now) {
  if (!run || dead) return; const el = Math.min(0.05, (now - last) / 1000 || 0.016); last = now;
  slow = slow * 0.95 + (el > 0.027 ? 0.05 : 0); if (slow > 0.6 && dpr > 1.1) { dpr = Math.max(1, dpr * 0.8); R.setPixelRatio(dpr); size(); slow = 0; }
  acc = Math.min(acc + el, 0.05); while (acc >= 1 / 60) { sim(1 / 60); acc -= 1 / 60; } draw();
  quiet = !gn && !swapAt && P.count() === target && P.speed() < 0.02 && !held ? quiet + 1 : 0;
  if (quiet > 90 || !seen || document.hidden) { run = false; return; } // الكوم هدي: نوقف ونوفر البطارية
  requestAnimationFrame(frame);
}
let held = false;
function wake() { quiet = 0; if (!run && seen && !dead && !document.hidden && !window.__hold) { run = true; last = performance.now(); requestAnimationFrame(frame); } }

P.reset(1); root.append(canvas); root.classList.add('has-pile'); size(); sync();
canvas.addEventListener('webglcontextlost', () => { dead = true; root.classList.remove('has-pile'); canvas.remove(); });
new ResizeObserver(size).observe(root); new IntersectionObserver((e) => { seen = e[0].isIntersecting; wake(); }).observe(root);
new MutationObserver(sync).observe(root, { attributes: true, attributeFilter: ['data-theme'] }); root.addEventListener('change', sync); document.addEventListener('visibilitychange', wake);
stage.addEventListener('pointerdown', () => { held = true; wake(); }); for (const k of ['pointerup', 'pointercancel']) addEventListener(k, () => { held = false; });
window.__pile = { step: (k) => { for (let i = 0; i < k; i++) sim(1 / 60); draw(); }, P, get t() { return target; } };
