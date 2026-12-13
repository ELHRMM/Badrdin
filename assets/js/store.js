/* تفاعلات بسيطة: السعر الحي، تبديل الفرع، وطريقة الاستلام. */
(function () {
  'use strict';

  var money = function (piastres) {
    return (piastres / 100).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 }) + ' ج.م';
  };

  function ready(fn) {
    if (document.readyState !== 'loading') { fn(); }
    else { document.addEventListener('DOMContentLoaded', fn); }
  }

  ready(function () {
    // الإجمالي بيتحدّث مع اختيار الوزن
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

        var goTo = function (index, smooth) {
          index = (index + slides.length) % slides.length;
          var target = slides[index];
          track.scrollTo({ left: target.offsetLeft - track.offsetLeft, behavior: smooth === false ? 'auto' : 'smooth' });
          mark(index);
        };

        dots.forEach(function (dot) {
          dot.addEventListener('click', function () {
            auto = false;
            clearInterval(timer);
            goTo(parseInt(dot.dataset.go, 10) || 0);
          });
        });

        var scrollTick;
        track.addEventListener('scroll', function () {
          clearTimeout(scrollTick);
          scrollTick = setTimeout(function () {
            var mid = track.scrollLeft + track.clientWidth / 2;
            var best = 0, bestGap = Infinity;
            slides.forEach(function (slide, i) {
              var centre = slide.offsetLeft - track.offsetLeft + slide.offsetWidth / 2;
              var gap = Math.abs(centre - mid);
              if (gap < bestGap) { bestGap = gap; best = i; }
            });
            mark(best);
          }, 90);
        }, { passive: true });

        ['pointerdown', 'touchstart', 'keydown'].forEach(function (evt) {
          promo.addEventListener(evt, function () { auto = false; clearInterval(timer); }, { passive: true });
        });

        if (!matchMedia('(prefers-reduced-motion: reduce)').matches) {
          timer = setInterval(function () {
            if (auto && !document.hidden) { goTo(at + 1); }
          }, 6000);
        }
      }
    }

    // لوكيشن العميل
    var locate = document.querySelector('[data-locate]');
    if (locate) {
      var btn = locate.querySelector('[data-locate-btn]');
      var state = locate.querySelector('[data-locate-state]');
      var latField = locate.querySelector('[data-lat]');
      var lngField = locate.querySelector('[data-lng]');
      if (!navigator.geolocation) {
        locate.hidden = true;
      } else {
        btn.addEventListener('click', function () {
          state.textContent = 'بنجيب مكانك…';
          btn.disabled = true;
          navigator.geolocation.getCurrentPosition(function (p) {
            latField.value = p.coords.latitude.toFixed(6);
            lngField.value = p.coords.longitude.toFixed(6);
            state.textContent = 'تمام، مسكنا لوكيشنك. هنحسب بيه وقت التوصيل.';
            locate.classList.add('is-set');
            btn.disabled = false;
            btn.textContent = 'ابعته تاني';
          }, function (err) {
            btn.disabled = false;
            state.textContent = err.code === 1
              ? 'المتصفح رفض يدّينا اللوكيشن. مفيش مشكلة، العنوان المكتوب يكفي.'
              : 'مقدرناش نجيب مكانك دلوقتي. اكتب العنوان بالتفصيل وهنوصلك.';
          }, { enableHighAccuracy: true, timeout: 12000, maximumAge: 60000 });
        });
      }
    }

    // طريقة الاستلام: العنوان يظهر للتوصيل بس، والإجمالي بيتحدّث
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
      choice.addEventListener('change', apply);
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

  var deferred = null;
  var bar = null;

  function hide() {
    if (bar) { bar.remove(); bar = null; }
  }

  window.addEventListener('beforeinstallprompt', function (e) {
    e.preventDefault();
    deferred = e;
    if (sessionStorage.getItem('badr-install-off') === '1') { return; }
    if (document.querySelector('.install-bar')) { return; }

    bar = document.createElement('div');
    bar.className = 'install-bar';
    bar.innerHTML = '<span>حطّ بدر الدين على شاشتك، يفتح أسرع من المتصفح.</span>';

    var yes = document.createElement('button');
    yes.className = 'btn btn-main btn-small';
    yes.type = 'button';
    yes.textContent = 'ثبّت التطبيق';
    yes.addEventListener('click', function () {
      hide();
      if (!deferred) { return; }
      deferred.prompt();
      deferred.userChoice.then(function () { deferred = null; });
    });

    var no = document.createElement('button');
    no.className = 'install-x';
    no.type = 'button';
    no.setAttribute('aria-label', 'اقفل');
    no.textContent = '\u00d7';
    no.addEventListener('click', function () {
      try { sessionStorage.setItem('badr-install-off', '1'); } catch (err) { /* لا شيء */ }
      hide();
    });

    bar.appendChild(yes);
    bar.appendChild(no);
    document.body.appendChild(bar);
  });

  window.addEventListener('appinstalled', function () {
    deferred = null;
    hide();
  });
}());

/* ====== الإضافة للسلة من غير ريفريش ====== */
(function () {
  'use strict';

  var counters = function () { return document.querySelectorAll('[data-cart-count], .cart-bar-count'); };

  function setCount(n) {
    counters().forEach(function (el) { el.textContent = n; });
    var link = document.querySelector('.cart-link');
    if (link) { link.classList.toggle('has', n > 0); }
    var bar = document.querySelector('.cart-bar');
    if (bar && n > 0) { bar.hidden = false; }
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
          setCount(d.count || 0);
          toast(d.message || '');
          setTimeout(function () { location.reload(); }, 350);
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
        if (typeof d.count === 'number') { setCount(d.count); }
        toast(d.message || '', !d.ok);
        if (btn) {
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

  var form = document.querySelector('.cart-items');
  if (!form || !window.fetch) { return; }

  var submitBtn = form.querySelector('[data-qty-submit]');
  if (submitBtn) { submitBtn.hidden = true; }      // مش محتاجينه، التعديل فوري

  function money(el, text) {
    if (el && text) { el.textContent = text; el.classList.remove('pulse'); void el.offsetWidth; el.classList.add('pulse'); }
  }

  form.addEventListener('change', function (ev) {
    var sel = ev.target;
    if (!sel || !sel.matches('select[data-line]')) { return; }

    var id = sel.getAttribute('data-line');
    var body = new FormData();
    body.append('_csrf', (form.querySelector('[name=_csrf]') || {}).value || '');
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
        var warn = document.querySelector('.summary-warn-min');
        if (warn) { warn.hidden = !d.min_left; }
      })
      .catch(function () { form.submit(); })
      .then(function () { sel.disabled = false; });
  });
}());
