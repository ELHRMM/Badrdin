/* بيكسل فيسبوك — بيشتغل بس لما يكون فيه ID متظبط من لوحة الإدارة.
   كل الأحداث من هنا، مفيش سكربت جوه الصفحة عشان الـCSP يفضل صارم. */
(function () {
  'use strict';

  var tag = document.currentScript || document.querySelector('[data-pixel]');
  var id = tag && tag.getAttribute('data-pixel');
  if (!id) { return; }

  /* تحميل مكتبة فيسبوك */
  /* eslint-disable */
  !function (f, b, e, v, n, t, s) {
    if (f.fbq) return; n = f.fbq = function () {
      n.callMethod ? n.callMethod.apply(n, arguments) : n.queue.push(arguments);
    };
    if (!f._fbq) f._fbq = n;
    n.push = n; n.loaded = !0; n.version = '2.0'; n.queue = [];
    t = b.createElement(e); t.async = !0; t.src = v;
    s = b.getElementsByTagName(e)[0]; s.parentNode.insertBefore(t, s);
  }(window, document, 'script', 'https://connect.facebook.net/en_US/fbevents.js');
  /* eslint-enable */

  fbq('init', id);
  fbq('track', 'PageView');

  /* باب واحد لباقي ملفات الموقع تبعت منه أي حدث */
  window.badrTrack = function (name, params) {
    try { fbq('track', name, params || {}); } catch (e) { /* البيكسل مش جاهز */ }
  };

  /* أحداث الصفحة نفسها — بتتقري من data-track على <body> */
  var body = document.body;
  if (!body) { return; }

  var num = function (v) {
    var n = parseFloat(String(v || '').replace(/[^\d.]/g, ''));
    return isNaN(n) ? 0 : n;
  };

  var ev = body.getAttribute('data-track');
  if (ev === 'purchase') {
    window.badrTrack('Purchase', {
      value: num(body.getAttribute('data-track-value')),
      currency: 'EGP',
      content_type: 'product',
      contents: [],
      order_id: body.getAttribute('data-track-ref') || ''
    });
  } else if (ev === 'checkout') {
    window.badrTrack('InitiateCheckout', {
      value: num(body.getAttribute('data-track-value')),
      currency: 'EGP'
    });
  } else if (ev === 'product') {
    window.badrTrack('ViewContent', {
      content_name: body.getAttribute('data-track-name') || '',
      content_type: 'product',
      value: num(body.getAttribute('data-track-value')),
      currency: 'EGP'
    });
  }
}());
