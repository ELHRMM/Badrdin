/* محمصة بدر الدين — خدمة الكاش. نسخة الكاش بتتغير مع كل تحديث للملفات. */
const VERSION = 'badr-v4';
const SHELL   = VERSION + '-shell';
const PAGES   = VERSION + '-pages';

const PRECACHE = [
  'offline.html',
  'assets/css/app.css',
  'assets/js/store.js',
  'assets/js/showcase.js',
  'assets/img/favicon.svg',
  'assets/img/pattern.svg',
  'assets/img/icon-192.png',
  'assets/img/icon-512.png',
  'manifest.webmanifest'
];

self.addEventListener('install', (event) => {
  event.waitUntil(
    caches.open(SHELL)
      .then((cache) => cache.addAll(PRECACHE.map((p) => new URL(p, self.registration.scope).toString())))
      .then(() => self.skipWaiting())
      .catch(() => self.skipWaiting())
  );
});

self.addEventListener('activate', (event) => {
  event.waitUntil(
    caches.keys()
      .then((keys) => Promise.all(keys.filter((k) => !k.startsWith(VERSION)).map((k) => caches.delete(k))))
      .then(() => self.clients.claim())
  );
});

/** مسارات ممنوع تتخزن: الإدارة، السلة، الحساب، الطلب، أي حاجة فيها بيانات شخصية. */
function isPrivate(url) {
  const r = url.searchParams.get('r') || '';
  if (r.startsWith('admin')) return true;
  const blocked = ['cart', 'checkout', 'checkout.verify', 'done', 'orders', 'profile', 'login',
                   'register', 'forgot', 'claim', 'track', 'track.status', 'track.phone', 'logout', 'lang'];
  if (blocked.indexOf(r) !== -1) return true;
  return url.pathname.indexOf('/admin') === 0;
}

self.addEventListener('fetch', (event) => {
  const req = event.request;
  if (req.method !== 'GET') return;

  const url = new URL(req.url);
  if (url.origin !== self.location.origin) return;
  if (isPrivate(url)) return;                       // سيبها تعدّي للشبكة من غير كاش

  // الملفات الثابتة: من الكاش الأول، وبنحدّثها في الخلفية
  if (url.pathname.indexOf('/assets/') !== -1 || url.pathname.endsWith('.webmanifest')) {
    event.respondWith(
      caches.match(req).then((hit) => {
        const live = fetch(req).then((res) => {
          if (res && res.status === 200) {
            const copy = res.clone();
            caches.open(SHELL).then((c) => c.put(req, copy));
          }
          return res;
        }).catch(() => hit);
        return hit || live;
      })
    );
    return;
  }

  // الصفحات: الشبكة الأول علشان الأسعار والمتاح يبقوا صح
  if (req.mode === 'navigate' || (req.headers.get('accept') || '').indexOf('text/html') !== -1) {
    event.respondWith(
      fetch(req).then((res) => {
        if (res && res.status === 200 && res.type === 'basic') {
          const copy = res.clone();
          caches.open(PAGES).then((c) => c.put(req, copy));
        }
        return res;
      }).catch(() =>
        caches.match(req).then((hit) =>
          hit || caches.match(new URL('offline.html', self.registration.scope).toString())
        )
      )
    );
  }
});
