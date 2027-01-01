// «حمص بنك بإيدك»: الفيزيا C/WebAssembly، والألوان والنار والدخان والطحن شيدرز على كارت الشاشة.
import * as T from './three-2.min.js';
import physics from './roast-physics.js';
import logo from './roast-logo.js';

const root = document.getElementById('roast'), $ = (id) => root.querySelector('[data-r="' + id + '"]'), calm = matchMedia('(prefers-reduced-motion: reduce)').matches;
const BEAN = JSON.parse(root.dataset.kinds), L = JSON.parse(root.dataset.t);
// درجات التحميص الحقيقية تقريبًا: الطقة الأولى حوالي 196، والحرق بعد 238
const LIGHT = 200, MED = 212, DARK = 224, BURN = 238, CRACK = 194;
const rand = ((s) => () => (s = (s * 16807) % 2147483647) / 2147483647)(91);

let temp = 25, heat = 0, holding = false, phase = 'play', kind = 1, spiced = 0, wi = 1, arm = 0, armV = 0, last = 0, acc = 0, time = 0, run = false, seen = true, slow = 0, cracked = 0, shake = 0, gT = -1, spiceN = 0, bean = 0, KIND = BEAN[0].lv;
const N = 330;
// البن اللي ليه درجة واحدة: الشاطر يقف عليها
const only = () => { const k = KIND.map((x, i) => (x ? i : -1)).filter((i) => i >= 0); return k.length === 1 ? k[0] : -1; };
if (!KIND[kind]) kind = KIND.findIndex(Boolean);

const txt = (id, s) => { if ($(id).textContent !== s) $(id).textContent = s; };
// المنتج والسعر المختارين. الأسعار والمتاح جايين من السيرفر جاهزين
function price() {
  const p = KIND[kind][spiced] || KIND[kind][0]; if (!p.w[wi].ok) { const f = p.w.findIndex((x) => x.ok); if (f >= 0) wi = f; }
  const out = !p.w[wi].ok, add = $('add'), form = $('got'); form.elements.product_id.value = p.id; form.elements.qty.value = p.w[wi].g;
  txt('name', p.name); txt('rate', p.rate); txt('was', p.was); $('was').hidden = !p.was; txt('total', out ? L.out : p.w[wi].t); add.disabled = out; add.classList.toggle('is-out', out);
  const seg = (id, i) => { $(id).style.setProperty('--n', $(id).children.length); $(id).style.setProperty('--i', i); [...$(id).children].forEach((b, k) => b.setAttribute('aria-pressed', k === i)); };
  seg('ks', kind); [...$('ks').children].forEach((b, k) => (b.disabled = !KIND[k])); seg('sp', spiced); seg('w', wi); $('sp').hidden = !KIND[kind][1]; [...$('w').children].forEach((b, k) => (b.disabled = !p.w[k].ok));
}
function pickBean(i) {
  bean = i; KIND = BEAN[i].lv; const o = only(); kind = o >= 0 ? o : KIND[1] ? 1 : KIND.findIndex(Boolean); spiced = 0;
  [...$('pick').children].forEach((b, k) => b.setAttribute('aria-pressed', k === i));
  const z = $('zone'); z.hidden = o < 0; if (o >= 0) { z.style.setProperty('--a', [0.58, 0.685, 0.795][o]); z.style.setProperty('--b', [0.1, 0.105, 0.115][o]); }
  [...$('marks').children].forEach((m, k) => (m.hidden = !KIND[k]));
  L.lead1 = o >= 0 ? L.pick + ' ' + L.k[o] + '. ' + L.notes[o] : L.lead; txt('lead', L.lead1); L.hint1 = o >= 0 ? L.aim : L.hint;
}
function choose() { phase = 'got'; $('ks').hidden = only() >= 0; $('play').hidden = true; $('got').hidden = false; price(); txt('lead', L.notes[kind]); }
[...$('w').children].forEach((b, i) => (b.onclick = () => { wi = i; price(); }));
[...$('sp').children].forEach((b, i) => (b.onclick = () => { spiced = i; price(); spice(i); }));
[...$('ks').children].forEach((b, i) => (b.onclick = () => { kind = i; if (!KIND[i][1]) spiced = 0; price(); txt('lead', L.notes[i]); level(i); }));
let spice = () => {}, level = () => {};
pickBean(0); price();
[...$('pick').children].forEach((b, i) => (b.onclick = () => { pickBean(i); fresh(); const p = $('pick'), q = b.getBoundingClientRect(), w = p.getBoundingClientRect(); p.scrollBy({ left: q.left + q.width / 2 - w.left - w.width / 2, behavior: calm ? 'auto' : 'smooth' }); }));

const canvas = $('c');
let R; try { R = new T.WebGLRenderer({ canvas, alpha: true, antialias: true, powerPreference: 'high-performance' }); } catch (e) { root.classList.add('is-dead'); choose(); throw e; }
let dpr = Math.min(devicePixelRatio || 1, 2); R.setPixelRatio(dpr); R.toneMapping = T.NeutralToneMapping; R.toneMappingExposure = 1.05; R.shadowMap.enabled = true; R.shadowMap.type = T.PCFShadowMap;
const scene = new T.Scene(), cam = new T.PerspectiveCamera(32, 1, 1, 80);
{
  const env = new T.Scene(); env.background = new T.Color(0x140d08);
  const box = (c, k, x, y, z, w, h) => { const m = new T.Mesh(new T.PlaneGeometry(w, h), new T.MeshBasicMaterial({ color: new T.Color(c).multiplyScalar(k), side: T.DoubleSide })); m.position.set(x, y, z); m.lookAt(0, 0, 0); env.add(m); };
  box(0xfff1da, 9, 0, 9, 3, 9, 4); box(0xffd9a8, 5, -9, 3, 4, 3, 9); box(0xfff6ea, 6, 9, 4, 5, 2, 9); box(0xffb070, 2, 0, 2, -10, 14, 3);
  const pm = new T.PMREMGenerator(R); scene.environment = pm.fromScene(env, 0.03).texture; scene.environmentIntensity = 0.55;
}
const key = new T.SpotLight(0xffe6c6, 560, 44, 0.5, 0.6, 1.6); key.position.set(5.5, 16, 7); key.castShadow = true; key.shadow.mapSize.set(1024, 1024); key.shadow.camera.near = 6; key.shadow.camera.far = 32; key.shadow.bias = -0.0006; key.shadow.normalBias = 0.03;
const under = new T.PointLight(0xff8a3a, 0, 30, 1.6); under.position.set(0, -2.2, 3); const glow = new T.PointLight(0xff9544, 0, 24, 1.5); glow.position.set(0, 4, -7);
scene.add(key, key.target, under, glow, new T.HemisphereLight(0xffeed8, 0x2a170c, 0.4));

/* ---------- حبة البن ---------- */
const NOISE = `float h3(vec3 p){p=fract(p*.3183+.1);p*=17.;return fract(p.x*p.y*p.z*(p.x+p.y+p.z));}
float n3(vec3 x){vec3 i=floor(x),f=fract(x);f=f*f*(3.-2.*f);return mix(mix(mix(h3(i),h3(i+vec3(1,0,0)),f.x),mix(h3(i+vec3(0,1,0)),h3(i+vec3(1,1,0)),f.x),f.y),mix(mix(h3(i+vec3(0,0,1)),h3(i+vec3(1,0,1)),f.x),mix(h3(i+vec3(0,1,1)),h3(i+vec3(1,1,1)),f.x),f.y),f.z);}
float fb(vec3 p){return n3(p)*.55+n3(p*2.1)*.28+n3(p*4.3)*.17;}`;
function beanGeo() {
  const A = 26, B = 34, p = [], ix = [];
  for (let i = 0; i <= A; i++) for (let j = 0; j <= B; j++) {
    const u = (i / A) * Math.PI, f = (j / B) * Math.PI * 2, sx = Math.cos(u), r = Math.sin(u), z = Math.cos(f) * r, y = Math.sin(f) * r, seam = 0.045 * Math.sin(sx * 2.6);
    let Y = y > 0 ? y * 0.27 : y * 0.13; if (y < 0) { const d = (z * 0.33 - seam) / 0.05; Y += 0.1 * Math.exp(-d * d) * Math.min(1, -y * 2.4); Y -= 0.035 * Math.exp(-((Math.abs(z * 0.33 - seam) - 0.12) ** 2) / 0.006) * r; }
    p.push(sx * 0.47, Y, z * 0.33 * (1 - 0.06 * sx));
  }
  for (let i = 0; i < A; i++) for (let j = 0; j < B; j++) { const a = i * (B + 1) + j, b = a + B + 1; ix.push(a, a + 1, b, b, a + 1, b + 1); }
  const g = new T.BufferGeometry(); g.setAttribute('position', new T.Float32BufferAttribute(p, 3)); g.setIndex(ix); g.computeVertexNormals(); return g;
}
const U = { uT: { value: 25 }, uTime: { value: 0 }, uHeat: { value: 0 } };
const beanMat = new T.MeshPhysicalMaterial({ roughness: 0.6, clearcoat: 0, clearcoatRoughness: 0.3 });
beanMat.onBeforeCompile = (s) => {
  Object.assign(s.uniforms, U);
  s.vertexShader = 'attribute vec2 aR;varying vec2 vR;varying vec3 vP;uniform float uT;\n' + s.vertexShader.replace('#include <begin_vertex>', `vR=aR;vP=position;float loc=uT+(aR.x-.5)*9.;
    vec3 transformed=position*(1.+.17*smoothstep(${CRACK}.,206.,loc))*vec3(1.,1.+.12*smoothstep(${CRACK}.,206.,loc),1.);`);
  s.fragmentShader = `varying vec2 vR;varying vec3 vP;uniform float uT,uTime,uHeat;${NOISE}
  vec3 roast(float t){vec3 c=vec3(.205,.235,.105);c=mix(c,vec3(.46,.33,.10),smoothstep(95.,155.,t));c=mix(c,vec3(.37,.165,.04),smoothstep(155.,186.,t));c=mix(c,vec3(.175,.062,.018),smoothstep(186.,203.,t));c=mix(c,vec3(.078,.027,.011),smoothstep(204.,217.,t));c=mix(c,vec3(.026,.0105,.0065),smoothstep(217.,230.,t));return mix(c,vec3(.004),smoothstep(233.,243.,t));}
  ` + s.fragmentShader.replace('#include <color_fragment>', `#include <color_fragment>
    float mot=fb(vP*9.+vR.y*40.);float loc=uT+(vR.x-.5)*9.+(mot-.5)*11.;diffuseColor.rgb=roast(loc)*(.82+.36*mot);
    float sm=abs(vP.z-.045*sin(vP.x/.47*2.6));float gr=(1.-smoothstep(.018,.045,sm))*step(vP.y,0.02);diffuseColor.rgb=mix(diffuseColor.rgb,mix(diffuseColor.rgb*.25,vec3(.42,.26,.12),smoothstep(190.,204.,loc)*(1.-smoothstep(222.,236.,loc))*.55),gr);`)
    .replace('#include <roughnessmap_fragment>', '#include <roughnessmap_fragment>\nroughnessFactor=mix(roughnessFactor,.34,smoothstep(214.,230.,uT));')
    .replace('#include <emissivemap_fragment>', `#include <emissivemap_fragment>
    float em=smoothstep(234.,246.,uT+(vR.x-.5)*10.);totalEmissiveRadiance+=vec3(1.,.2,.02)*em*(.25+uHeat)*pow(fb(vP*7.+vec3(0,uTime*.4,vR.y*30.)),4.)*9.;`);
};
const beans = new T.InstancedMesh(beanGeo(), beanMat, N); beans.instanceMatrix.setUsage(T.DynamicDrawUsage); beans.frustumCulled = false; beans.castShadow = beans.receiveShadow = true;
{ const a = new Float32Array(N * 2); for (let i = 0; i < N * 2; i++) a[i] = rand(); beans.geometry.setAttribute('aR', new T.InstancedBufferAttribute(a, 2)); } scene.add(beans);

// حبهان المحوج
const podGeo = new T.SphereGeometry(1, 18, 12); { const q = podGeo.attributes.position; for (let i = 0; i < q.count; i++) { const x = q.getX(i), y = q.getY(i), z = q.getZ(i), a = Math.atan2(z, y), w = Math.pow(1 - x * x, 0.18) * (1 + 0.1 * Math.cos(a * 3)) * (1 + 0.035 * Math.cos(a * 18)); q.setXYZ(i, x * 0.4, y * w * 0.17, z * w * 0.17); } podGeo.computeVertexNormals(); }
const pods = new T.InstancedMesh(podGeo, new T.MeshStandardMaterial({ color: 0x8fa35a, roughness: 0.62 }), 46); pods.castShadow = true; pods.frustumCulled = false; pods.count = 0; scene.add(pods);
const pod = Array.from({ length: 46 }, () => { const a = rand() * 6.28, r = Math.sqrt(rand()) * 4.3; return { x: Math.cos(a) * r, z: Math.sin(a) * r, y: 9 + rand() * 7, v: 0, r: rand() * 6.28, q: rand() * 6 }; });

/* ---------- صينية المحمصة ---------- */
const armG = new T.Group();
{
  const c = document.createElement('canvas'); c.width = c.height = 1024; const x = c.getContext('2d'); x.fillStyle = '#fff'; x.fillRect(0, 0, 1024, 1024);
  const e = document.createElement('canvas'); e.width = e.height = 1024; const y = e.getContext('2d'); y.fillStyle = '#000'; y.fillRect(0, 0, 1024, 1024);
  for (let r = 70; r < 500; r += 21) { const n = Math.floor((r * 6.28) / 23); for (let i = 0; i < n; i++) { const a = (i / n) * 6.2832 + r, px = 512 + Math.cos(a) * r, py = 512 + Math.sin(a) * r; x.fillStyle = '#0a0705'; x.beginPath(); x.arc(px, py, 5.4, 0, 7); x.fill(); y.fillStyle = '#ff7a22'; y.beginPath(); y.arc(px, py, 5.4, 0, 7); y.fill(); } }
  const map = new T.CanvasTexture(c), em = new T.CanvasTexture(e); map.colorSpace = em.colorSpace = T.SRGBColorSpace; map.anisotropy = em.anisotropy = 8;
  const plate = new T.Mesh(new T.CylinderGeometry(5.54, 5.54, 0.06, 96), new T.MeshStandardMaterial({ color: 0x5f5147, map, emissiveMap: em, emissive: 0xffffff, emissiveIntensity: 0, metalness: 0.85, roughness: 0.42 })); plate.position.y = -0.03; plate.receiveShadow = true; plate.name = 'plate'; scene.add(plate);
  const copper = new T.MeshStandardMaterial({ color: 0xc8703a, metalness: 1, roughness: 0.26, side: T.DoubleSide });
  const P = [[5.52, 0], [5.6, 1.5], [5.72, 1.62], [5.86, 1.55], [5.8, 1.3], [5.74, -0.5], [5.5, -0.75]].map((q) => new T.Vector2(...q)); const wall = new T.Mesh(new T.LatheGeometry(P, 120), copper); wall.receiveShadow = true; scene.add(wall);
  const riv = new T.InstancedMesh(new T.SphereGeometry(0.085, 10, 8), new T.MeshStandardMaterial({ color: 0xe0a56a, metalness: 1, roughness: 0.3 }), 40), o = new T.Object3D(); for (let i = 0; i < 40; i++) { const a = (i / 40) * 6.2832; o.position.set(Math.cos(a) * 5.79, 0.45, Math.sin(a) * 5.79); o.updateMatrix(); riv.setMatrixAt(i, o.matrix); } scene.add(riv);
  // الدراعين والمحور
  const steel = new T.MeshStandardMaterial({ color: 0xb9aea2, metalness: 1, roughness: 0.32 }), hub = new T.Mesh(new T.CylinderGeometry(0.42, 0.5, 1.5, 28), copper); hub.position.y = 0.75; hub.castShadow = true; const cap = new T.Mesh(new T.SphereGeometry(0.42, 24, 14, 0, 6.2832, 0, 1.571), copper); cap.position.y = 1.5; armG.add(hub, cap);
  for (const s of [1, -1]) { const b = new T.Mesh(new T.CylinderGeometry(0.075, 0.075, 4.9, 12), steel); b.rotation.z = Math.PI / 2; b.position.set(s * 2.75, 1.22, 0); b.castShadow = true; armG.add(b); for (let i = 0; i < 4; i++) { const v = new T.Mesh(new T.BoxGeometry(0.85, 0.95, 0.07), steel); v.position.set(s * (1.35 + i * 1.12), 0.62, 0); v.rotation.y = s * 0.5; v.castShadow = true; armG.add(v); } }
  scene.add(armG); scene.userData.plate = plate;
}

/* ---------- النار والدخان والشرر ---------- */
const fire = new T.Mesh(new T.CylinderGeometry(6.75, 6.0, 4.6, 120, 24, true), new T.ShaderMaterial({ uniforms: U, transparent: true, depthWrite: false, side: T.DoubleSide, blending: T.AdditiveBlending,
  vertexShader: `varying vec2 v;varying vec3 w;uniform float uTime;${NOISE}void main(){v=uv;vec3 p=position;float n=fb(vec3(p.x*.7,p.y*.5-uTime*2.2,p.z*.7));p.xz*=1.+(n-.5)*.16*uv.y;w=p;gl_Position=projectionMatrix*modelViewMatrix*vec4(p,1.);}`,
  fragmentShader: `varying vec2 v;varying vec3 w;uniform float uTime,uHeat;${NOISE}void main(){float n=fb(vec3(w.x*1.25,w.y*.75-uTime*3.4,w.z*1.25));float tongue=fb(vec3(w.x*.55,uTime*.9,w.z*.55));float top=uHeat*(.22+1.05*tongue);float y=v.y+(n-.5)*.62;float a=1.-smoothstep(top*.1,top,y);a*=smoothstep(0.,.3,v.y+(n-.5)*.2)*uHeat;vec3 c=mix(vec3(1.,.16,.02),vec3(1.,.62,.16),smoothstep(.35,.95,a));c=mix(c,vec3(1.,.9,.6),smoothstep(.86,1.,a)*.7);gl_FragColor=vec4(c,a*.95);}` }));
fire.position.y = 0.35; fire.renderOrder = 2; scene.add(fire);
function sprites(n, vert, frag, add) { const g = new T.BufferGeometry(), a = new Float32Array(n * 4); for (let i = 0; i < a.length; i++) a[i] = rand(); g.setAttribute('position', new T.Float32BufferAttribute(new Float32Array(n * 3), 3)); g.setAttribute('a', new T.Float32BufferAttribute(a, 4)); const m = new T.Points(g, new T.ShaderMaterial({ uniforms: { ...U, uPx: PX, uSmoke: SM }, vertexShader: vert, fragmentShader: frag, transparent: true, depthWrite: false, ...(add ? { blending: T.AdditiveBlending } : {}) })); m.frustumCulled = false; scene.add(m); return m; }
const PX = { value: 40 }, SM = { value: 0 };
const smoke = sprites(70, `attribute vec4 a;varying float o;varying float r;uniform float uTime,uPx,uSmoke;void main(){float l=fract(a.x+uTime*(.09+a.y*.07));float g=a.z*6.283;float d=sqrt(a.w)*4.2;vec3 p=vec3(cos(g)*d*(1.-l*.35)+sin(uTime*.6+a.x*20.)*l*1.3,1.+l*11.,sin(g)*d*(1.-l*.35));o=smoothstep(0.,.14,l)*(1.-l)*uSmoke;r=a.y*9.;vec4 m=modelViewMatrix*vec4(p,1.);gl_PointSize=uPx*(2.6+l*6.5);gl_Position=projectionMatrix*m;}`,
  `varying float o;varying float r;uniform float uTime,uT;${NOISE}void main(){vec2 q=gl_PointCoord*2.-1.;float d=length(q);float n=fb(vec3(q*1.7,r+uTime*.25));float al=smoothstep(1.,.1,d+(n-.5)*.9)*o;vec3 c=mix(vec3(.85,.78,.7),vec3(.1,.085,.08),smoothstep(232.,246.,uT));gl_FragColor=vec4(c,al*mix(.13,.5,smoothstep(232.,246.,uT)));}`);
smoke.renderOrder = 5;
const sparks = sprites(80, `attribute vec4 a;varying float o;uniform float uTime,uPx,uHeat;void main(){float l=fract(a.x+uTime*(.35+a.y*.5));float g=a.z*6.283;float d=5.9+a.w*.8;vec3 p=vec3(cos(g)*d+sin(uTime*2.+a.x*30.)*l,-1.+l*(5.+a.w*4.),sin(g)*d);o=(1.-l)*smoothstep(.35,1.,uHeat);vec4 m=modelViewMatrix*vec4(p,1.);gl_PointSize=uPx*.13*(1.-l*.6);gl_Position=projectionMatrix*m;}`, `varying float o;void main(){float d=length(gl_PointCoord*2.-1.);float k=max(0.,1.-d)*o;gl_FragColor=vec4(vec3(1.,.6,.2),k);}`, true);

/* ---------- الطحن: البن يبقى بودرة ويرسم اللوجو ---------- */
const DN = 27000, dU = { uG: { value: 0 }, uTime: U.uTime, uPx: PX, uC: { value: new T.Color() } }, dustG = new T.BufferGeometry();
{ const t = new Float32Array(DN * 3), r = new Float32Array(DN * 4); for (let i = 0; i < DN; i++) { const k = (i % 9000) * 3; t[i * 3] = (logo[k] / 255 - 0.5) * 10.4 + (rand() - 0.5) * 0.07; t[i * 3 + 1] = (0.5 - logo[k + 1] / 255) * 4.55 + (rand() - 0.5) * 0.07; t[i * 3 + 2] = logo[k + 2]; for (let q = 0; q < 4; q++) r[i * 4 + q] = rand(); } dustG.setAttribute('position', new T.Float32BufferAttribute(new Float32Array(DN * 3), 3)); dustG.setAttribute('t', new T.Float32BufferAttribute(t, 3)); dustG.setAttribute('a', new T.Float32BufferAttribute(r, 4)); }
const dust = new T.Points(dustG, new T.ShaderMaterial({ uniforms: dU, transparent: true, depthWrite: false,
  vertexShader: `attribute vec3 t;attribute vec4 a;varying vec4 c;uniform float uG,uTime,uPx;uniform vec3 uC;${NOISE}
  void main(){float d=a.w*.35;float up=smoothstep(d*.5,1.+d*.5,uG),in1=smoothstep(1.+d,2.3+d,uG),dn=smoothstep(4.6+d*1.5,5.9+d*1.5,uG);
  vec3 s=position;float g=atan(s.z,s.x)+up*(2.5+a.x*3.)+uTime*.6;float r=mix(length(s.xz),2.2+a.y*3.4,up);vec3 w=vec3(cos(g)*r,s.y+up*(1.5+a.z*5.5),sin(g)*r);w+=(vec3(n3(w*.6+uTime*.5),n3(w*.6+7.),n3(w*.6+13.))-.5)*2.4*up;
  float cs=cos(-.62),sn=sin(-.62);vec3 L=vec3(t.x*.92,t.y*.92*cs+3.1,t.y*.92*sn+.6);L+=(vec3(n3(L*1.3+uTime*.7),n3(L*1.3+3.),n3(L*1.3+9.))-.5)*.16;
  vec3 e=vec3(cos(a.x*6.283)*sqrt(a.y)*4.9,.16+a.z*.5*(1.-a.y*.6),sin(a.x*6.283)*sqrt(a.y)*4.9);vec3 p=mix(mix(w,L,in1),e,dn);
  float lit=in1*(1.-dn);vec3 k=mix(uC*(.8+a.x*1.1),mix(vec3(.93,.42,.12),vec3(.98,.86,.66),t.z)*(.8+a.x*.35),lit);c=vec4(k,smoothstep(0.,.12,uG));
  vec4 m=modelViewMatrix*vec4(p,1.);gl_PointSize=uPx*(.055+a.z*.05);gl_Position=projectionMatrix*m;}`,
  fragmentShader: `varying vec4 c;void main(){float d=length(gl_PointCoord*2.-1.);if(d>1.)discard;gl_FragColor=vec4(pow(c.rgb*(1.15-.45*d),vec3(.4545)),c.a);}` })); dust.visible = false; dust.frustumCulled = false; dust.renderOrder = 4; scene.add(dust);

/* ---------- الفيزيا والصوت ---------- */
const { instance: { exports: P } } = await WebAssembly.instantiate(physics, {}); const buf = () => new Float32Array(P.memory.buffer, P.out(), 700 * 16);
canvas.addEventListener('webglcontextlost', () => { seen = false; run = false; root.classList.add('is-dead'); choose(); });
let ac = null, on = false, nb = null, hiss = null;
function click(f, v, len = 1) { if (!on || !ac) return; const s = ac.createBufferSource(), q = ac.createBiquadFilter(), g = ac.createGain(); s.buffer = nb; s.playbackRate.value = len * (0.8 + Math.random() * 0.5); q.type = 'bandpass'; q.frequency.value = f * (0.8 + Math.random() * 0.5); q.Q.value = 1.8; g.gain.value = v; s.connect(q).connect(g).connect(ac.destination); s.start(ac.currentTime + Math.random() * 0.015); }
$('snd').onclick = () => { if (!ac) { ac = new (window.AudioContext || window.webkitAudioContext)(); nb = ac.createBuffer(1, 2400, ac.sampleRate); let d = nb.getChannelData(0); for (let i = 0; i < 2400; i++) d[i] = (Math.random() * 2 - 1) * Math.exp(-i / 260); const b = ac.createBuffer(1, ac.sampleRate * 2, ac.sampleRate); d = b.getChannelData(0); let z = 0; for (let i = 0; i < d.length; i++) { z = z * 0.96 + (Math.random() * 2 - 1) * 0.04; d[i] = z * 4; } const s = ac.createBufferSource(); s.buffer = b; s.loop = true; hiss = ac.createGain(); hiss.gain.value = 0; s.connect(hiss).connect(ac.destination); s.start(); } ac.resume(); on = !on; $('snd').textContent = L.snd[on ? 1 : 0]; $('snd').setAttribute('aria-pressed', on); };

/* ---------- اللعبة ---------- */
const stageOf = (t) => (t < 90 ? L.st[0] : t < 155 ? L.st[1] : t < CRACK ? L.st[2] : t < LIGHT ? L.st[3] : t < MED ? L.k[0] : t < DARK ? L.k[1] : t < BURN ? L.k[2] : L.st[4]);
const pos = (t) => Math.min(1, t < 150 ? ((t - 25) / 125) * 0.3 : t < 200 ? 0.3 + ((t - 150) / 50) * 0.28 : 0.58 + ((t - 200) / 41) * 0.36);
function start() { if (phase === 'burnt') return fresh(); if (phase !== 'play') return; holding = true; $('fire').classList.add('on'); txt('fireT', L.on); txt('fireS', L.onS); wake(); }
function stop() { if (!holding) return; holding = false; $('fire').classList.remove('on'); const k = temp < MED ? 0 : temp < DARK ? 1 : 2; if (temp >= LIGHT && temp < BURN && KIND[k]) done(); else if (temp >= LIGHT && phase === 'play' && KIND.findIndex(Boolean) < k) burn(L.past); else if (phase === 'play') { txt('fireT', temp >= LIGHT ? L.more : temp > 60 ? L.raw : L.hold); txt('fireS', L.hint1); } }
function done() { phase = 'got'; kind = temp < MED ? 0 : temp < DARK ? 1 : 2; spiced = 0; price(); $('ks').hidden = true; $('play').hidden = true; $('got').hidden = false; txt('lead', L.nice + ' ' + L.notes[kind]); txt('say', L.k[kind]); }
function burn(why) { phase = 'burnt'; holding = false; $('fire').classList.remove('on'); shake = 1; txt('fireT', typeof why === 'string' ? why : L.burn); txt('fireS', L.burnS); txt('lead', L.burnL); }
function fresh() { phase = 'play'; temp = 25; heat = 0; cracked = 0; gT = -1; dust.visible = false; beans.visible = true; spiced = 0; spiceN = 0; P.reset(2); P.nozzle(0, 8, 0); arm = 0; $('play').hidden = false; $('got').hidden = true; txt('fireT', L.hold); txt('fireS', L.hint1); txt('lead', L.lead1); wake(); }
function grind() {
  if (gT >= 0) return; const b = buf(), q = dustG.attributes.position, n = P.count(); for (let i = 0; i < DN; i++) { const k = (i % n) * 16, a = rand() * 6.28, r = rand() * 0.33; q.setXYZ(i, b[k + 12] + Math.cos(a) * r, b[k + 13] + (rand() - 0.5) * 0.3, b[k + 14] + Math.sin(a) * r); } q.needsUpdate = true;
  dU.uC.value.setRGB(...[[0.2, 0.08, 0.03], [0.11, 0.043, 0.02], [0.055, 0.024, 0.014]][kind]); gT = 0; dust.visible = true; txt('lead', L.ground); for (let i = 0; i < 16; i++) setTimeout(() => click(900, 0.5, 0.5), i * 45); wake();
}
const F = $('fire'); F.addEventListener('pointerdown', (e) => { e.preventDefault(); try { F.setPointerCapture(e.pointerId); } catch {} start(); }); for (const k of ['pointerup', 'pointercancel', 'lostpointercapture', 'blur', 'keyup']) F.addEventListener(k, stop); F.addEventListener('contextmenu', (e) => e.preventDefault()); F.addEventListener('keydown', (e) => { if ((e.key === ' ' || e.key === 'Enter') && !e.repeat) { e.preventDefault(); start(); } });
spice = (i) => { if (i && !spiceN) { spiceN = 46; pod.forEach((p) => { p.y = 9 + rand() * 7; p.v = 0; }); } if (!i) spiceN = 0; wake(); };
// الاختيار من غير تحميص: البن بياخد لون الدرجة على طول
level = (i) => { if (gT >= 0) { gT = -1; dust.visible = false; beans.visible = true; } temp = [206, 218, 231][i]; txt('say', L.k[i]); txt('lead', L.notes[i]); wake(); };
$('skip').onclick = () => { stop(); if (phase === 'burnt') fresh(); choose(); level(kind); };
$('again').onclick = fresh;
document.addEventListener('badr:added', (e) => { if (e.detail.form === $('got') && e.detail.d.ok && gT < 0) grind(); });
const ray = new T.Raycaster(), pl = new T.Plane(new T.Vector3(0, 1, 0), -0.5), hit = new T.Vector3(), nd = new T.Vector2(); let drag = false;
const aim = (e) => { const b = canvas.getBoundingClientRect(); nd.set(((e.clientX - b.left) / b.width) * 2 - 1, 1 - ((e.clientY - b.top) / b.height) * 2); ray.setFromCamera(nd, cam); if (ray.ray.intersectPlane(pl, hit)) P.stir(1, hit.x, hit.z); wake(); };
canvas.addEventListener('pointerdown', (e) => { drag = true; aim(e); }); canvas.addEventListener('pointermove', (e) => drag && aim(e)); for (const k of ['pointerup', 'pointercancel']) addEventListener(k, () => { drag = false; P.stir(0, 0, 0); });

/* ---------- الحركة ---------- */
const o3 = new T.Object3D();
function size() { const w = canvas.clientWidth, h = canvas.clientHeight; if (!w || !h) return; R.setSize(w, h, false); const S = $('stage').clientHeight; cam.aspect = w / S; const t = Math.tan((cam.fov * Math.PI) / 360), d = Math.max(13.2 / (2 * t * cam.aspect), 13.6 / (2 * t)); cam.position.set(0, 0.9 + d * 0.62, d * 0.785); cam.lookAt(0, 0.9, 0); cam.setViewOffset(w, S, 0, S - h, w, h); PX.value = (S / (2 * t * d)) * R.getPixelRatio(); if (P.count()) draw(); wake(); }
// اللوجو بيتفكك ويطير ذرة ذرة لحد السلة، والصينية تتملي تاني
function toCart() {
  const box = canvas.getBoundingClientRect(), v = new T.Vector3(), cs = Math.cos(-0.62), sn = Math.sin(-0.62), n = calm ? 0 : 1500, a = [];
  gT = -1; dust.visible = false; beans.visible = true; P.reset(2); P.nozzle(0, 8, 0); if (spiced) { spiceN = 0; spice(1); }
  const small = matchMedia('(max-width: 860px)').matches, goal = document.querySelector(small ? '.cart-bar:not([hidden]) .cart-bar-count' : '.cart-link .cart-count') || document.querySelector('.cart-link .cart-count');
  if (!n || !goal || box.bottom < 0 || box.top > innerHeight) return;
  scene.updateMatrixWorld(); cam.updateMatrixWorld();
  for (let i = 0; i < n; i++) {
    const k = i * 18, x = (logo[k] / 255 - 0.5) * 9.57, y = (0.5 - logo[k + 1] / 255) * 4.19; v.set(x, y * cs + 3.1, y * sn + 0.6).project(cam);
    a.push({ x: box.left + (v.x * 0.5 + 0.5) * box.width, y: box.top + (0.5 - v.y * 0.5) * box.height, c: logo[k + 2] ? '#fadfb0' : '#ed8a3c', d: (logo[k] / 255) * 0.35 + Math.random() * 0.25, r: 1.1 + Math.random() * 1.5, bx: (Math.random() - 0.5) * 190, by: -60 - Math.random() * 130 });
  }
  const o = document.createElement('canvas'), q = Math.min(2, devicePixelRatio || 1), g = o.getContext('2d'); o.className = 'roast-fly'; o.setAttribute('aria-hidden', 'true'); o.width = innerWidth * q; o.height = innerHeight * q; g.scale(q, q); document.body.append(o);
  const t0 = performance.now(), D = 0.85, count = document.querySelectorAll('[data-cart-count]'); let hit = 0;
  const step = (now) => {
    const t = (now - t0) / 1000, r = goal.getBoundingClientRect(), gx = r.left + r.width / 2, gy = r.top + r.height / 2; let live = 0, inn = 0; g.clearRect(0, 0, innerWidth, innerHeight);
    for (const p of a) {
      const l = (t - p.d) / D; if (l >= 1) { inn++; continue; } live++; const e = l <= 0 ? 0 : l * l * (3 - 2 * l) * (0.4 + 0.6 * l), i = 1 - e, mx = (p.x + gx) / 2 + p.bx, my = Math.min(p.y, gy) + p.by * (gy > p.y ? 1 : -0.4);
      g.globalAlpha = e > 0.9 ? (1 - e) * 10 : 1; g.fillStyle = p.c; const s = p.r * (1.25 - e * 0.5); g.fillRect(i * i * p.x + 2 * i * e * mx + e * e * gx - s, i * i * p.y + 2 * i * e * my + e * e * gy - s, s * 2, s * 2);
    }
    // السلة بتنبض وهي بتستقبل البن
    if (inn > hit) { hit = inn + 260; count.forEach((c) => c.animate([{ transform: 'scale(1.45)' }, { transform: 'none' }], { duration: 240, easing: 'cubic-bezier(.16,1,.3,1)' })); click(2600, 0.25, 1.3); }
    if (live) requestAnimationFrame(step); else o.remove();
  };
  requestAnimationFrame(step);
}
function sim(dt) {
  time += dt; U.uTime.value = time; const n = P.count(); if (n < N) P.add(Math.min(4, N - n));
  heat += ((holding ? 1 : phase === 'burnt' ? 0.25 : 0) - heat) * Math.min(1, dt * (holding ? 3.2 : 2.2));
  if (holding) { temp += (temp < 120 ? 62 : temp < 185 ? 34 : temp < LIGHT ? 11 : 7.2) * heat * dt; if (temp >= BURN + 3) burn(); }
  else if (phase === 'play' && temp > 25) temp = Math.max(25, temp - 7 * dt);
  if (phase === 'burnt' && temp >= BURN) temp = Math.min(250, temp + 14 * dt);
  // الطقة الأولى
  if (holding && temp > CRACK && temp < 209) { cracked += dt * 34; while (cracked > 1) { cracked--; P.pop(Math.floor(Math.random() * n), 5 + Math.random() * 5); click(1500, 0.55, 1.2); shake = Math.min(0.35, shake + 0.05); } }
  if (holding && Math.random() < 0.12) click(500, 0.12, 0.7); if (hiss) hiss.gain.value = on ? heat * 0.22 : 0;
  armV += ((holding || (gT < 0 && phase === 'play' && temp > 60) ? 1.15 : phase === 'got' && gT < 0 ? 0.4 : 0) - armV) * Math.min(1, dt * 2.5); if (calm) armV *= 0.5; arm += armV * dt; P.arms(arm, armV > 0.05 ? 1 : 0);
  P.step(dt); const hits = P.hits(); if (hits && Math.random() < 0.3) click(3200, Math.min(0.12, hits * 0.012));
  if (gT >= 0) { gT += dt * 1.25; dU.uG.value = gT; if (gT > 0.1) beans.visible = false; if (gT > 3.1) toCart(); }
  shake *= Math.pow(0.04, dt); const s = gT >= 0 ? 0 : spiceN; pods.count = s;
  for (let i = 0; i < s; i++) { const p = pod[i]; p.v -= 22 * dt; p.y += p.v * dt; const g = 1.05 + (i % 3) * 0.12; if (p.y < g) { p.y = g; p.v *= -0.25; } const a = armV * dt * 0.55; if (p.y < g + 0.05) { const c = Math.cos(a), q = Math.sin(a), x = p.x; p.x = x * c - p.z * q; p.z = x * q + p.z * c; } else p.q += dt * 5; o3.position.set(p.x, p.y, p.z); o3.rotation.set(p.q, p.r, 0.12); o3.updateMatrix(); pods.setMatrixAt(i, o3.matrix); } pods.instanceMatrix.needsUpdate = true;
}
function draw() {
  const n = P.count(); beans.instanceMatrix.array.set(buf().subarray(0, n * 16)); beans.instanceMatrix.needsUpdate = true; beans.count = n;
  U.uT.value = temp; U.uHeat.value = heat; SM.value = Math.min(1, Math.max(0, (temp - 120) / 80)) * (phase === 'got' ? 0.45 : 1) * (gT >= 0 ? 0.3 : 1); armG.rotation.y = -arm; beanMat.clearcoat = Math.min(0.8, Math.max(0, (temp - 212) / 18));
  const f = 0.85 + 0.15 * Math.sin(time * 17) * Math.sin(time * 11.3); under.intensity = heat * 70 * f; glow.intensity = heat * 110 * f; scene.userData.plate.material.emissiveIntensity = heat * 3.2 * f + Math.max(0, temp - 160) * 0.004; root.style.setProperty('--h', (heat * f).toFixed(3));
  scene.position.set((Math.random() - 0.5) * shake * 0.22, (Math.random() - 0.5) * shake * 0.22, 0); txt('deg', Math.round(temp) + '°'); if (phase !== 'got') txt('say', stageOf(temp)); $('bar').style.setProperty('--p', pos(temp).toFixed(4)); R.render(scene, cam);
}
function frame(now) { if (!run) return; const el = Math.min(0.05, (now - last) / 1000 || 0.016); last = now; slow = slow * 0.95 + (el > 0.027 ? 0.05 : 0); if (slow > 0.6 && dpr > 1.1) { dpr = Math.max(1, dpr * 0.8); R.setPixelRatio(dpr); size(); slow = 0; } acc = Math.min(acc + el, 0.05); while (acc >= 1 / 60) { sim(1 / 60); acc -= 1 / 60; } draw(); idle = phase === 'play' && !holding && temp < 26 && P.count() >= N ? idle + el : 0; if (!seen || document.hidden || idle > 6) { run = false; return; } requestAnimationFrame(frame); } // ساكنة وباردة: نوقف ونوفر البطارية
let idle = 0;
function wake() { idle = 0; if (!run && seen && !document.hidden && !window.__hold) { run = true; last = performance.now(); requestAnimationFrame(frame); } }
new ResizeObserver(size).observe(canvas); new IntersectionObserver((e) => { seen = e[0].isIntersecting; if (!seen) stop(); wake(); }).observe(canvas); document.addEventListener('visibilitychange', () => { if (document.hidden) stop(); wake(); });
fresh(); size();
window.__c = { step: (k) => { for (let i = 0; i < k; i++) sim(1 / 60); draw(); }, start, stop, grind, fresh, get t() { return temp; }, get phase() { return phase; }, R, P };
