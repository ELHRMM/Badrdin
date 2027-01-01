/* تفاعلات بسيطة: السعر الحي، تبديل الفرع، وطريقة الاستلام. */
(function () {
  'use strict';

  var money = function (piastres) {
    return (piastres / 100).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 }) + ' جنيه';
  };

  function ready(fn) {
    if (document.readyState !== 'loading') { fn(); }
    else { document.addEventListener('DOMContentLoaded', fn); }
  }

  ready(function () {
    // الإجمالي بيتحدث مع اختيار الوزن
    document.querySelectorAll('form').forEach(function (form) {
      var out = form.querySelector('[data-total]');
      if (!out) { return; }
      form.addEventListener('change', function (event) {
        var input = event.target;
        if (!input || input.name !== 'qty' || !input.dataset.amount) { return; }
        out.textContent = money(parseInt(input.dataset.amount, 10) || 0);
      });
    });

    // تبديل الفرع من القائمة مباشرة
    document.querySelectorAll('select[data-autosubmit]').forEach(function (select) {
      select.addEventListener('change', function () {
        if (select.form) { select.form.submit(); }
      });
    });

    // قايمة الشرط الـ٣
    var drawer = document.querySelector('[data-drawer]');
    var opener = document.querySelector('[data-drawer-open]');
    if (drawer && opener) {
      var panel = drawer.querySelector('.drawer-panel');
      var lastFocus = null;

      var openDrawer = function () {
        lastFocus = document.activeElement;
        drawer.hidden = false;
        document.body.classList.add('drawer-on');
        opener.setAttribute('aria-expanded', 'true');
        requestAnimationFrame(function () { drawer.classList.add('is-open'); });
        var first = panel.querySelector('a, button');
        if (first) { first.focus(); }
      };
      var closeDrawer = function () {
        drawer.classList.remove('is-open');
        opener.setAttribute('aria-expanded', 'false');
        document.body.classList.remove('drawer-on');
        setTimeout(function () { drawer.hidden = true; }, 220);
        if (lastFocus && lastFocus.focus) { lastFocus.focus(); }
      };

      opener.addEventListener('click', openDrawer);
      drawer.querySelectorAll('[data-drawer-close]').forEach(function (el) {
        el.addEventListener('click', closeDrawer);
      });
      document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape' && !drawer.hidden) { closeDrawer(); }
      });
    }

    // سلايدر العروض
    var promo = document.querySelector('[data-promo]');
    if (promo) {
      var track = promo.querySelector('[data-promo-track]');
      var slides = Array.prototype.slice.call(promo.querySelectorAll('[data-promo-slide]'));
      var dots = Array.prototype.slice.call(promo.querySelectorAll('.promo-dot'));
      if (slides.length > 1) {
        var at = 0, auto = true, timer = 0;

        var mark = function (index) {
          at = index;
          dots.forEach(function (d, i) { d.setAttribute('aria-selected', i === index ? 'true' : 'false'); });
        };

        var per = function () { return Math.max(1, Math.min(slides.length, Math.round(track.clientWidth / slides[0].offsetWidth))); };
        var spot = function (slide) {
          var left = slide.offsetLeft - track.offsetLeft;
          return document.documentElement.dir === 'rtl' ? left + slide.offsetWidth - track.clientWidth : left;
        };
        var trim = function () { var n = slides.length - per(); dots.forEach(function (d, i) { d.hidden = i > n || n === 0; }); };
        trim();
        window.addEventListener('resize', trim);

        var goTo = function (index, smooth) {
          // على الكمبيوتر بيظهر بانرين مع بعض، فآخر وقفة قبل النهاية بواحد
          var stops = slides.length - per() + 1;
          index = (index + stops) % stops;
          track.scrollTo({ left: spot(slides[index]), behavior: smooth === false ? 'auto' : 'smooth' });
          mark(index);
        };

        dots.forEach(function (dot) {
          dot.addEventListener('click', function () {
            pause();
            goTo(parseInt(dot.dataset.go, 10) || 0);
          });
        });

        var scrollTick;
        track.addEventListener('scroll', function () {
          clearTimeout(scrollTick);
          scrollTick = setTimeout(function () {
            var best = 0, bestGap = Infinity;
            slides.forEach(function (slide, i) {
              var gap = Math.abs(spot(slide) - track.scrollLeft);
              if (gap < bestGap) { bestGap = gap; best = i; }
            });
            mark(best);
          }, 90);
        }, { passive: true });

        // لمس أو ضغط بيوقفها مؤقت بس، وبترجع تلف لوحدها بعد ١٠ ثواني
        var wake;
        var pause = function () {
          auto = false;
          clearTimeout(wake);
          wake = setTimeout(function () { auto = true; }, 10000);
        };
        ['pointerdown', 'touchstart', 'keydown'].forEach(function (evt) {
          promo.addEventListener(evt, pause, { passive: true });
        });
        promo.addEventListener('mouseenter', function () { auto = false; });
        promo.addEventListener('mouseleave', function () { auto = true; });

        if (!matchMedia('(prefers-reduced-motion: reduce)').matches) {
          timer = setInterval(function () {
            if (auto && !document.hidden) { goTo(at + 1); }
          }, 5000);
        }
      }
    }

    // لوكيشن العميل
    var locate = document.querySelector('[data-locate]');
    var askLocation = null;
    if (locate) {
      var btn = locate.querySelector('[data-locate-btn]');
      var state = locate.querySelector('[data-locate-state]');
      var paste = locate.querySelector('[data-map-paste]');
      var opener = locate.querySelector('[data-map-show]');
      var latField = locate.querySelector('[data-lat]');
      var lngField = locate.querySelector('[data-lng]');
      var secure = window.isSecureContext || location.hostname === 'localhost' || location.hostname === '127.0.0.1';

      // في صفحة «حسابي» بنحفظ على طول — العميل مش لازم يدوس زرار تاني
      var placeForm = locate.closest('[data-place-form]');
      var autoSave = function (msg) {
        if (!placeForm) { return; }
        if (state) { state.textContent = msg + ' بنحفظه…'; }
        setTimeout(function () { placeForm.submit(); }, 350);
      };

      // الخريطة: العميل بيحركها والدبوس ثابت في النص
      var mapBox  = locate.querySelector('[data-pickmap]');
      var mapOpen = locate.querySelector('[data-map-pick]');
      var mapUse  = locate.querySelector('[data-map-use]');
      var picker  = null;

      if (mapBox && mapOpen && window.badrPickMap) {
        mapOpen.addEventListener('click', function () {
          mapBox.hidden = false;
          mapOpen.hidden = true;
          if (!picker) {
            if (latField.value && lngField.value) {
              mapBox.setAttribute('data-lat', latField.value);
              mapBox.setAttribute('data-lng', lngField.value);
            }
            picker = window.badrPickMap(mapBox);
          }
          if (picker) { setTimeout(picker.render, 60); }
        });

        if (mapUse) {
          mapUse.addEventListener('click', function () {
            if (!picker) { return; }
            var c = picker.centre();
            latField.value = c[0].toFixed(6);
            lngField.value = c[1].toFixed(6);
            locate.classList.remove('is-blocked');
            locate.classList.add('is-set');
            state.textContent = 'تمام، خدنا مكانك من الخريطة. هنوصلك تحت بيتك من غير ما نتصل ونزعجك.';
            autoSave('تمام، خدنا مكانك من الخريطة.');
          });
        }
      }

      // خانة لينك خرايط جوجل — شغالة سواء اللوكيشن متاح أو لأ
      var wirePaste = function () {
          // بديل: الصق لينك مكانك من خرايط جوجل
          if (opener && paste) {
            opener.addEventListener('click', function () {
              paste.hidden = false;
              opener.hidden = true;
              var f = paste.querySelector('[data-map-url]');
              if (f) { f.focus(); }
            });
          }

          if (paste) {
            var field = paste.querySelector('[data-map-url]');
            var go    = paste.querySelector('[data-map-go]');
            var say   = paste.querySelector('[data-map-state]');

            // الأرقام العربية ← إنجليزية، عشان اللي بيكتب من كيبورد عربي
            var latin = function (t) {
              return String(t || '')
                .replace(/[\u0660-\u0669]/g, function (d) { return String(d.charCodeAt(0) - 0x0660); })
                .replace(/[\u06F0-\u06F9]/g, function (d) { return String(d.charCodeAt(0) - 0x06F0); })
                .replace(/٫/g, '.');
            };

            var fromUrl = function (raw) {
              var u = latin(raw);
              var m = u.match(/!3d(-?\d+\.\d+)!4d(-?\d+\.\d+)/)       // مكان محدد — الأدق
                   || u.match(/@(-?\d+\.\d+),(-?\d+\.\d+)/)          // .../@30.03,31.48,17z
                   || u.match(/[?&]q=(-?\d+\.\d+),\s*(-?\d+\.\d+)/)  // ...?q=30.03,31.48
                   || u.match(/^[^\d-]*(-?\d{1,3}\.\d+)\s*[,،]\s*(-?\d{1,3}\.\d+)[^\d]*$/); // إحداثيات مكتوبة
              return m ? [parseFloat(m[1]), parseFloat(m[2])] : null;
            };

            var use = function (lat, lng) {
              latField.value = lat.toFixed(6);
              lngField.value = lng.toFixed(6);
              say.textContent = 'تمام، خدنا مكانك. هنوصلك تحت بيتك من غير ما نتصل ونزعجك.';
              locate.classList.remove('is-blocked');
              locate.classList.add('is-set');
              autoSave('تمام، خدنا مكانك.');
            };

            go.addEventListener('click', function () {
              var u = latin((field.value || '').trim());
              if (u === '') { say.textContent = 'الصق اللينك الأول.'; return; }

              var here = fromUrl(u);
              if (here) { use(here[0], here[1]); return; }

              // اللينكات القصيرة (maps.app.goo.gl) محتاجة السيرفر يفتحها
              say.textContent = 'بنفتح اللينك…';
              go.disabled = true;
              var body = new FormData();
              body.append('url', u);
              var csrf = document.querySelector('input[name="_csrf"]');
              if (csrf) { body.append('_csrf', csrf.value); }
              fetch((document.querySelector('meta[name="app-base"]') || {}).content + 'index.php?r=maps.resolve', {
                method: 'POST', body: body, credentials: 'same-origin'
              })
                .then(function (r) { return r.json(); })
                .then(function (d) {
                  go.disabled = false;
                  if (d && d.ok) { use(d.lat, d.lng); }
                  else {
                  say.innerHTML = 'اللينك ده مفيهوش مكان محدد. افتح خرايط جوجل ← دوس مطول على مكانك لحد ما يطلع دبوس أحمر '
                    + '← هتلاقي أرقام فوق زي <b dir="ltr">30.0305, 31.4880</b> ← انسخها والصقها هنا.';
                }
                })
                .catch(function () {
                  go.disabled = false;
                  say.textContent = 'النت وقع. جرب تاني.';
                });
            });
          }
      };
      wirePaste();

      if (!navigator.geolocation || !secure) {
        state.textContent = !secure
          ? 'اللوكيشن بيشتغل على الروابط الآمنة (https) بس — الصق لينك مكانك تحت.'
          : 'متصفحك مش شايل خاصية اللوكيشن — الصق لينك مكانك تحت.';
        btn.hidden = true;
        if (paste) { paste.hidden = false; }
        if (opener) { opener.hidden = true; }
      } else {
        var blocked = function (why) {
          locate.classList.add('is-blocked');
          var ios = /iPhone|iPad|iPod/i.test(navigator.userAgent);
          var tip = ios
            ? 'افتح إعدادات الآيفون ← الخصوصية والأمان ← خدمات الموقع ← اتأكد إنها مفتوحة وإن المتصفح مسموح له.'
            : 'افتح علامة القفل 🔒 جنب عنوان الموقع فوق ← الأذونات ← الموقع ← اسمح، وجرب تاني.';
          state.innerHTML = 'اللوكيشن مقفول من إعدادات جهازك. ' + tip
            + ' <span class="muted-inline">أو الصق لينك مكانك من خرايط جوجل تحت — نفس النتيجة بالظبط.</span>'
            + (why || '');
          if (paste) { paste.hidden = false; }
          if (opener) { opener.hidden = true; }
        };

        var ask = function (fromClick) {
          state.textContent = 'بنجيب مكانك…';
          btn.disabled = true;
          navigator.geolocation.getCurrentPosition(function (p) {
            latField.value = p.coords.latitude.toFixed(6);
            lngField.value = p.coords.longitude.toFixed(6);
            state.textContent = 'تمام، خدنا لوكيشنك. هنوصلك تحت بيتك من غير ما نتصل ونزعجك.';
            locate.classList.remove('is-blocked');
            locate.classList.add('is-set');
            btn.disabled = false;
            btn.textContent = btn.dataset.again || 'ابعته تاني';
            if (picker) { picker.goTo(p.coords.latitude, p.coords.longitude, 16); }
            autoSave('تمام، خدنا مكانك.');
          }, function (err) {
            btn.disabled = false;
            // رسالة المتصفح بتتنضف قبل ما تتعرض، مانحطش نص جاهز كـHTML
            var esc = function (t) {
              return String(t).replace(/[&<>"']/g, function (c) {
                return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
              });
            };
            var why = ' <span class="muted-inline">(' + (err && err.code ? 'كود ' + esc(err.code) : 'مش معروف')
                    + (err && err.message ? ' — ' + esc(err.message) : '') + ')</span>';
            if (err.code === 1) { blocked(why); }
            else if (err.code === 3) {
              state.innerHTML = 'الـGPS واخد وقت. اتأكد إن اللوكيشن مفتوح في الموبايل وجرب تاني.' + why;
              if (paste) { paste.hidden = false; }
              if (opener) { opener.hidden = true; }
            } else {
              state.innerHTML = 'مقدرناش نجيب مكانك دلوقتي.' + why;
              if (paste) { paste.hidden = false; }
              if (opener) { opener.hidden = true; }
            }
          }, { enableHighAccuracy: true, timeout: 20000, maximumAge: 60000 });
        };

        btn.addEventListener('click', function () { ask(true); });

        // بنسمع لتغير الإذن بس — مابنمنعش المحاولة بناءً عليه،
        // لأن بعض المتصفحات (سفاري) بترجع denied وهي أصلًا هتسأل
        if (navigator.permissions && navigator.permissions.query) {
          navigator.permissions.query({ name: 'geolocation' }).then(function (res) {
            res.onchange = function () { if (res.state === 'granted') { ask(false); } };
          }).catch(function () { /* المتصفح مش شايل الـAPI دي */ });
        }

        // أول ما يختار «نوصلك لحد عندك» بنحاول على طول — الدوسة دي كفاية للمتصفح
        var asked = false;
        askLocation = function () {
          if (asked || !latField || latField.value) { return; }
          asked = true;
          ask(false);
        };
      }
    }

    // طريقة الاستلام: العنوان يظهر للتوصيل بس، والإجمالي بيتحدث
    var choice = document.querySelector('[data-fulfilment]');
    var addressBlock = document.querySelector('[data-address]');
    var summary = document.querySelector('[data-summary]');
    var grand = document.querySelector('[data-grand]');

    if (choice) {
      var apply = function () {
        var picked = choice.querySelector('input[name="fulfilment"]:checked');
        var pickup = picked && picked.value === 'pickup';
        if (addressBlock) {
          addressBlock.hidden = pickup;
          var field = addressBlock.querySelector('textarea');
          if (field) { field.disabled = pickup; }
        }
        if (summary && grand) {
          var subtotal = parseInt(summary.dataset.subtotal, 10) || 0;
          var fee = pickup ? 0 : (parseInt(summary.dataset.fee, 10) || 0);
          grand.textContent = money(subtotal + fee);
          var feeCell = summary.querySelector('[data-fee-cell]');
          if (feeCell) { feeCell.textContent = fee > 0 ? money(fee) : 'مجاني'; }
        }
      };
      choice.addEventListener('change', function () {
        apply();
        var picked = choice.querySelector('input[name="fulfilment"]:checked');
        if (picked && picked.value !== 'pickup' && askLocation) { askLocation(); }
      });
      apply();
    }
  });
})();


/* ====== تثبيت الموقع كتطبيق (PWA) ====== */
(function () {
  'use strict';
  if ('serviceWorker' in navigator && location.protocol !== 'file:') {
    window.addEventListener('load', function () {
      var base = document.querySelector('meta[name="app-base"]');
      var path = (base ? base.content : './').replace(/\/?$/, '/') + 'sw.js';
      navigator.serviceWorker.register(path).catch(function () { /* عادي، الموقع شغال من غيره */ });
    });
  }

  // مفيش شريط «ثبت التطبيق»، ومانعين شريط المتصفح التلقائي كمان
  window.addEventListener('beforeinstallprompt', function (e) { e.preventDefault(); });
}());

/* ====== الإضافة للسلة من غير ريفريش ====== */
(function () {
  'use strict';

  function setCount(n, total) {
    document.querySelectorAll('[data-cart-count]').forEach(function (el) { el.textContent = n; });
    var link = document.querySelector('.cart-link');
    if (link) { link.classList.toggle('has', n > 0); }
    var bar = document.querySelector('.cart-bar');
    if (bar) {
      bar.hidden = n === 0;
      if (n > 0) { bar.classList.remove('pop'); void bar.offsetWidth; bar.classList.add('pop'); }
    }
    if (total) {
      document.querySelectorAll('[data-cart-total]').forEach(function (el) { el.textContent = total; });
    }
  }

  var toastBox = null;
  function toast(text, bad) {
    if (!toastBox) {
      toastBox = document.createElement('div');
      toastBox.className = 'toast-stack';
      document.body.appendChild(toastBox);
    }
    var t = document.createElement('div');
    t.className = 'toast' + (bad ? ' is-bad' : '');
    t.setAttribute('role', 'status');
    t.textContent = text;
    toastBox.appendChild(t);
    setTimeout(function () { t.classList.add('out'); }, 2400);
    setTimeout(function () { if (t.parentNode) { t.parentNode.removeChild(t); } }, 2900);
  }

  /** يحدث محتوى صفحة السلة من غير ريلود. */
  function refreshCart() {
    fetch(location.href, { credentials: 'same-origin', headers: { 'X-Requested-With': 'XMLHttpRequest' } })
      .then(function (r) { return r.text(); })
      .then(function (html) {
        var doc = new DOMParser().parseFromString(html, 'text/html');
        ['.cart-items', '.summary', '.with-it'].forEach(function (sel) {
          var next = doc.querySelector(sel);
          var now  = document.querySelector(sel);
          if (next && now) { now.replaceWith(next); }
          else if (next && !now) {
            var host = document.querySelector('.cart');
            if (host) { host.appendChild(next); }
          }
          else if (!next && now) { now.remove(); }
        });
      })
      .catch(function () { /* عادي، الصفحة زي ما هي */ });
  }

  // تحديث صندوق الملخص بس — عشان زرار «يلا نكمل» وحد أقل طلب
  // والتوصيل المجاني يتظبطوا من غير ما نلمس خانات الكميات
  function refreshSummary() {
    fetch(location.href, { credentials: 'same-origin', headers: { 'X-Requested-With': 'XMLHttpRequest' } })
      .then(function (r) { return r.text(); })
      .then(function (html) {
        var doc  = new DOMParser().parseFromString(html, 'text/html');
        var next = doc.querySelector('.summary');
        var now  = document.querySelector('.summary');
        if (next && now) { now.replaceWith(next); }
      })
      .catch(function () { /* عادي */ });
  }

  window.badrSetCount      = setCount;
  window.badrToast         = toast;
  window.badrRefreshCart   = refreshCart;
  window.badrRefreshSummary = refreshSummary;

  document.addEventListener('submit', function (ev) {
    var form = ev.target;
    if (!form || !window.fetch) { return; }
    var submitter = ev.submitter || null;
    var url = (submitter && submitter.getAttribute('formaction')) || form.action || '';

    // شيل صنف من السلة: بنشيل السطر من الصفحة على طول
    if (url.indexOf('r=cart.remove') !== -1) {
      ev.preventDefault();
      var row = submitter.closest('.line');
      var body = new FormData(form);
      body.set('remove', submitter.value);
      body.append('ajax', '1');
      fetch(url, { method: 'POST', body: body, credentials: 'same-origin',
                   headers: { 'X-Requested-With': 'XMLHttpRequest' } })
        .then(function (r) { return r.json(); })
        .then(function (d) {
          if (row) { row.style.transition = 'opacity .2s'; row.style.opacity = '0';
                     setTimeout(function () { row.remove(); }, 200); }
          setCount(d.count || 0, d.total);
          toast(d.message || '');
          if (d.empty) { setTimeout(function () { location.reload(); }, 300); }
          else { refreshCart(); }
        })
        .catch(function () { form.submit(); });
      return;
    }

    if (url.indexOf('r=cart.add') === -1) { return; }

    ev.preventDefault();
    var btn = submitter || form.querySelector('button, [type=submit]');
    if (btn) { btn.disabled = true; btn.classList.add('is-busy'); }

    var data = new FormData(form);
    data.append('ajax', '1');

    fetch(form.action, {
      method: 'POST',
      body: data,
      credentials: 'same-origin',
      headers: { 'X-Requested-With': 'XMLHttpRequest' }
    })
      .then(function (r) { return r.json(); })
      .then(function (d) {
        if (typeof d.count === 'number') { setCount(d.count, d.total); }
        // أزرار «إضافة» الجديدة بتبين النتيجة بنفسها (premium.js)، فالرسالة تظهر لو فيه مشكلة بس
        var own = btn && (btn.classList.contains('btn-add') || btn.classList.contains('btn-price'));
        document.dispatchEvent(new CustomEvent('badr:added', { detail: { d: d, form: form, btn: btn } }));
        if (!own || !d.ok) { toast(d.message || '', !d.ok); }
        if (d.ok && document.querySelector('.cart-items')) { refreshCart(); }
        if (btn && !own) {
          var old = btn.getAttribute('data-done') || btn.textContent;
          btn.setAttribute('data-done', old);
          btn.textContent = '✓';
          setTimeout(function () { btn.textContent = old; }, 1200);
        }
      })
      .catch(function () { form.submit(); })
      .then(function () {
        if (btn) { setTimeout(function () { btn.disabled = false; btn.classList.remove('is-busy'); }, 400); }
      });
  });
}());

/* ====== السلة: الكمية بتتعدل على طول ====== */
(function () {
  'use strict';
  if (!window.fetch) { return; }

  function money(el, text) {
    if (el && text) { el.textContent = text; el.classList.remove('pulse'); void el.offsetWidth; el.classList.add('pulse'); }
  }

  // زرار «ظبط الكميات» مش محتاجينه، التعديل بقى فوري
  function hideSubmit() {
    var b = document.querySelector('[data-qty-submit]');
    if (b) { b.hidden = true; }
  }
  hideSubmit();
  if (document.querySelector('.cart-items')) { new MutationObserver(hideSubmit).observe(document.querySelector('main') || document.body, { childList: true, subtree: true }); }

  // تغيير الطحن من السلة
  document.addEventListener('change', function (ev) {
    var sel = ev.target;
    if (!sel || !sel.matches || !sel.matches('select[data-grind]')) { return; }
    // الـselect مربوط بفورمة بره السلة عن طريق form=""
    var form = (sel.form) || sel.closest('form');
    if (!form) { return; }
    // مهم: نجهز البيانات الأول وبعدين نقفل الخانة —
    // الخانة المقفولة بتتشال من البيانات فكان الطحن بيوصل فاضي
    var data = new FormData(form);
    data.set('grind', sel.value);
    sel.classList.add('is-busy');
    fetch(form.action, {
      method: 'POST', body: data, credentials: 'same-origin',
      headers: { 'X-Requested-With': 'XMLHttpRequest' }
    })
      .then(function (r) { return r.json(); })
      .then(function (d) {
        if (window.badrToast) {
          window.badrToast(d && d.label ? 'ظبطنا الطحن: ' + d.label : 'ظبطنا الطحن.');
        }
      })
      .catch(function () { form.submit(); })
      .then(function () { sel.classList.remove('is-busy'); });
  });

  var sumTimer = null;
  document.addEventListener('change', function (ev) {
    var sel = ev.target;
    if (!sel || !sel.matches || !sel.matches('select[data-line]')) { return; }
    var form = sel.closest('form.cart-items');
    if (!form) { return; }

    var id = sel.getAttribute('data-line');
    var body = new FormData();
    var tok = form.querySelector('[name=_csrf]');
    body.append('_csrf', tok ? tok.value : '');
    body.append('line', id);
    body.append('value', sel.value);
    body.append('ajax', '1');
    sel.disabled = true;

    fetch(form.action, { method: 'POST', body: body, credentials: 'same-origin',
                         headers: { 'X-Requested-With': 'XMLHttpRequest' } })
      .then(function (r) { return r.json(); })
      .then(function (d) {
        money(document.querySelector('[data-amount="' + id + '"]'), d.amount);
        money(document.querySelector('[data-sum-items]'), d.subtotal);
        money(document.querySelector('[data-sum-total]'), d.total);
        document.querySelectorAll('[data-cart-total]').forEach(function (el) { el.textContent = d.total; });

        // الملخص كله (زرار «يلا نكمل» وتنبيه أقل طلب) بيتجدد من السيرفر
        clearTimeout(sumTimer);
        sumTimer = setTimeout(function () {
          if (window.badrRefreshSummary) { window.badrRefreshSummary(); }
        }, 260);
      })
      .catch(function () { form.submit(); })
      .then(function () { sel.disabled = false; });
  });
}());

/* نسخ رسالة «ادعي صاحبك» + تأكيد قبل الأزرار الخطيرة */
(function () {
  'use strict';
  document.addEventListener('click', function (ev) {
    var t = ev.target;
    if (!t || !t.closest) { return; }
    var copy = t.closest('[data-copy]');
    if (copy) {
      ev.preventDefault();
      var text = copy.getAttribute('data-copy') || '';
      var done = function () { if (window.badrToast) { window.badrToast('اتنسخت ✓ ابعتها لصاحبك'); } };
      if (navigator.clipboard && navigator.clipboard.writeText) {
        navigator.clipboard.writeText(text).then(done, function () { window.prompt('انسخ الرسالة:', text); });
      } else {
        window.prompt('انسخ الرسالة:', text);
      }
      return;
    }
    var warn = t.closest('button[data-confirm]');
    if (warn && !window.confirm(warn.getAttribute('data-confirm') || '')) {
      ev.preventDefault();
    }
  });
}());

/* ====== الصفحة اللي فضلت مفتوحة: رمزها بيتجدد أول ما ترجعلها ====== */
(function () {
  'use strict';
  if (!window.fetch) { return; }
  var last = Date.now();
  function fresh(force) {
    if (!force && Date.now() - last < 15000) { return; }
    if (!document.querySelector('input[name="_csrf"]')) { return; }
    last = Date.now();
    var base = (document.querySelector('meta[name="app-base"]') || {}).content || '/';
    fetch(base.replace(/\/?$/, '/') + 'index.php?r=token', { credentials: 'same-origin', cache: 'no-store',
      headers: { 'X-Requested-With': 'XMLHttpRequest' } })
      .then(function (r) { return r.ok ? r.json() : {}; })
      .then(function (d) {
        if (!d.t) { return; }
        document.querySelectorAll('input[name="_csrf"]').forEach(function (i) { i.value = d.t; });
      })
      .catch(function () { /* من غير نت: السيرفر بيتصرف */ });
  }
  window.addEventListener('pageshow', function (e) { if (e.persisted) { fresh(true); } });
  document.addEventListener('visibilitychange', function () { if (!document.hidden) { fresh(false); } });
}());
