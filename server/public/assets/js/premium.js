/* الشكل الجديد: عداد الوزن على المنتج، السعر المتحرك، التبويبات، وطيران المنتج للسلة. */
(function () {
  'use strict';
  var calm = matchMedia('(prefers-reduced-motion: reduce)').matches;
  var all = function (s, el) { return Array.prototype.slice.call((el || document).querySelectorAll(s)); };

  /** الرقم بيعد لحد القيمة الجديدة بدل ما ينط. النص زي «1,160 جنيه». */
  function countTo(el, text) {
    var num = function (s) { return parseFloat((String(s).match(/[\d,.]+/) || ['0'])[0].replace(/,/g, '')) || 0; };
    var to = num(text), from = num(el.textContent), dec = (String(text).match(/\.(\d+)/) || ['', ''])[1].length;
    cancelAnimationFrame(el._raf);
    if (calm || from === to) { el.textContent = text; return; }
    var t0 = performance.now();
    var tick = function (now) {
      var k = Math.min(1, (now - t0) / 420), v = from + (to - from) * (1 - Math.pow(1 - k, 3));
      if (k === 1) { el.textContent = text; return; }
      el.textContent = String(text).replace(/[\d,.]*\d/, v.toLocaleString('en-US', { minimumFractionDigits: dec, maximumFractionDigits: dec }));
      el._raf = requestAnimationFrame(tick);
    };
    el._raf = requestAnimationFrame(tick);
  }

  /* ---------- السلة ---------- */
  /* ---------- «كمل طلبك»: التوتال بيترعش بالأحمر كل ما يزيد ---------- */
  var sum = document.querySelector('.cart-bar-total');
  if (sum && window.MutationObserver) {
    var num = function () { return parseFloat(sum.textContent.replace(/,/g, '').replace(/[^\d.]/g, '')) || 0; }, was = num();
    new MutationObserver(function () {
      var now = num(), up = now > was;
      was = now;
      // السعر بيعد لفوق خطوة خطوة، فالرعشة بتبدأ مرة واحدة
      if (!up || sum.classList.contains('shiver')) { return; }
      sum.classList.add('shiver');
      if (navigator.vibrate) { try { navigator.vibrate(30); } catch (e) { /* مش مهم */ } }
    }).observe(sum, { childList: true, characterData: true, subtree: true });
    sum.addEventListener('animationend', function (ev) { if (ev.animationName === 'pr-red') { sum.classList.remove('shiver'); } });
  }

  var bar = document.querySelector('.cart-bar');
  function cart(count, total) {
    var was = bar ? bar.hidden : true;
    var spots = all('[data-cart-total]'), old = spots.map(function (e) { return e.textContent; });
    if (window.badrSetCount) { window.badrSetCount(count, total); }
    if (total) { spots.forEach(function (e, i) { e.textContent = old[i]; countTo(e, total); }); }
    if (bar && was && count > 0) { bar.classList.remove('rise'); void bar.offsetWidth; bar.classList.add('rise'); }
  }

  /** صورة المنتج بتطير للسلة. */
  function fly(img) {
    if (calm || !img || !img.animate) { return; }
    var a = img.getBoundingClientRect(), s = Math.min(a.width, 140);
    var x = a.left + a.width / 2 - s / 2, y = a.top + a.height / 2 - s / 2;
    var small = matchMedia('(max-width: 860px)').matches, goal = document.querySelector('.cart-link .cart-count');
    var g = goal ? goal.getBoundingClientRect() : { left: innerWidth / 2, top: 0, width: 0, height: 0 };
    var gx = g.left + g.width / 2, gy = g.top + g.height / 2;
    if (small) { gx = document.documentElement.dir === 'rtl' ? innerWidth - 44 : 44; gy = innerHeight - 105; }
    var n = document.createElement('div'), m = new Image();
    n.className = 'fly'; n.setAttribute('aria-hidden', 'true');
    n.style.left = x + 'px'; n.style.top = y + 'px'; n.style.width = s + 'px'; n.style.height = s + 'px';
    m.alt = ''; m.src = img.currentSrc || img.src;
    if (img.naturalHeight > img.naturalWidth * 1.2) { m.style.objectFit = 'contain'; }
    n.appendChild(m); document.body.appendChild(n);
    var dx = gx - x - s / 2, dy = gy - y - s / 2;
    n.animate([
      { transform: 'none' },
      { transform: 'translate(' + dx * 0.35 + 'px,' + (dy * 0.1 - 50) + 'px) scale(.8) rotate(-6deg)', offset: 0.35 },
      { transform: 'translate(' + dx + 'px,' + dy + 'px) scale(.12) rotate(8deg)', opacity: 0.5 }
    ], { duration: 700, easing: 'cubic-bezier(.5,0,.3,1)' }).onfinish = function () {
      n.remove();
      all('[data-cart-count]').forEach(function (c) { c.animate([{ transform: 'scale(1.5)' }, { transform: 'none' }], { duration: 350, easing: 'cubic-bezier(.16,1,.3,1)' }); });
    };
  }

  /* ---------- عداد الوزن ---------- */
  var opts = function (f) { if (!f._o) { try { f._o = JSON.parse(f.dataset.step) || []; } catch (e) { f._o = []; } } return f._o; };

  /** يرسم حالة المنتج في كل مكان ظاهر فيه في الصفحة. */
  function paint(id, qty, label) {
    all('.tile-buy[data-id="' + id + '"]').forEach(function (f) {
      var o = opts(f).filter(function (x) { return x[0] === qty; })[0];
      var out = f.querySelector('output'), tile = f.closest('.tile');
      var amt = tile.querySelector('[data-amt]'), per = tile.querySelector('[data-per]');
      f.dataset.qty = qty;
      f.classList.toggle('is-on', qty > 0);
      amt.parentNode.classList.toggle('is-qty', qty > 0);
      if (qty > 0) {
        var text = o ? o[1] : (label || out.textContent);
        if (out.textContent !== text) { out.textContent = text; out.classList.remove('bump'); void out.offsetWidth; out.classList.add('bump'); }
        if (o) { countTo(amt, o[2]); per.textContent = o[1]; }
      } else { countTo(amt, amt.dataset.amt); per.textContent = per.dataset.per; }
    });
  }

  function save(f) {
    clearTimeout(f._t);
    f._t = setTimeout(function () {
      if (f._adding) { f._again = true; return; }
      var body = new FormData(), id = f.dataset.id, want = parseInt(f.dataset.qty, 10) || 0;
      body.append('_csrf', (f.querySelector('[name=_csrf]') || {}).value || '');
      body.append('line', id); body.append('value', want); body.append('ajax', '1');
      fetch(f.dataset.update, { method: 'POST', body: body, credentials: 'same-origin', headers: { 'X-Requested-With': 'XMLHttpRequest' } })
        .then(function (r) { return r.json(); })
        .then(function (d) {
          cart(d.count, d.short);
          // لو العميل ضغط تاني وإحنا بنحفظ، آخر ضغطة هي اللي تمشي
          if ((parseInt(f.dataset.qty, 10) || 0) === want && d.qty !== want) { paint(id, d.qty); }
        })
        .catch(function () { location.reload(); });
    }, 260);
  }

  document.addEventListener('click', function (ev) {
    var b = ev.target.closest && ev.target.closest('.stepper [data-d]');
    if (!b) { return; }
    var f = b.closest('.tile-buy'), o = opts(f), q = parseInt(f.dataset.qty, 10) || 0, d = parseInt(b.dataset.d, 10), next = 0;
    if (d > 0) {
      next = q;
      for (var i = 0; i < o.length; i++) { if (o[i][0] > q) { next = o[i][0]; break; } }
    } else {
      for (var j = o.length - 1; j >= 0; j--) { if (o[j][0] < q) { next = o[j][0]; break; } }
    }
    if (next === q) { return; }
    paint(f.dataset.id, next);
    save(f);
  });

  // أول ضغطة: الزرار يتحول على طول، والسيرفر بيأكد وراه
  document.addEventListener('submit', function (ev) {
    var f = ev.target;
    if (!f.matches || !f.matches('.tile-buy') || !window.fetch) { return; }
    f._adding = true;
    paint(f.dataset.id, parseInt(f.elements.qty.value, 10) || 0);
    fly(f.closest('.tile').querySelector('img'));
  }, true);

  document.addEventListener('badr:added', function (ev) {
    var d = ev.detail.d, f = ev.detail.form, btn = ev.detail.btn, id = (f.elements.product_id || {}).value;
    if (typeof d.count === 'number' && d.total) { cart(d.count, d.total); }
    if (f.matches('.tile-buy')) {
      f._adding = false;
      if (!d.ok) { paint(id, 0); }
      else if (f._again) { f._again = false; save(f); }
      return;
    }
    if (d.ok && d.qty) { paint(id, d.qty); }
    if (d.ok && btn && btn.classList.contains('btn-price')) {
      var s = btn.querySelector('[data-label]'), text = s.dataset.text || (s.dataset.text = s.textContent);
      s.textContent = s.dataset.added;
      btn.classList.remove('ok'); void btn.offsetWidth; btn.classList.add('ok');
      clearTimeout(btn._t);
      btn._t = setTimeout(function () { s.textContent = text; btn.classList.remove('ok'); }, 1200);
      if (f.closest('.roast')) { return; } // المحمصة ليها حركتها
      fly(f.closest('.pdp') ? document.querySelector('.pdp-art img') : document.querySelector('.show [data-main]'));
    }
  });

  /* ---------- وزن اللب: المؤشر بيتزحلق والسعر بيعد ---------- */
  all('.show-form, .pdp-buy').forEach(function (form) {
    var box = form.querySelector('.qty'), total = form.querySelector('[data-total]');
    if (!box) { return; }
    var radios = all('input[name=qty]', box), shown = total ? total.textContent : '';
    var place = function () {
      box.style.setProperty('--n', radios.length);
      box.style.setProperty('--i', Math.max(0, radios.findIndex(function (r) { return r.checked; })));
    };
    place();
    var unit = shown.replace(/[\d,.]*\d/, '#');
    form.addEventListener('change', function (ev) {
      place();
      if (!total || !ev.target.dataset.amount) { return; }
      var v = (parseInt(ev.target.dataset.amount, 10) || 0) / 100;
      total.textContent = shown;
      shown = unit.replace('#', v.toLocaleString('en-US', { maximumFractionDigits: 2 }));
      countTo(total, shown);
    });
  });

  /* ---------- «حمص بنك بإيدك»: بتتحمل لما العميل يقرب منها، ولو مش مدعومة تبقى اختيار عادي ---------- */
  var roast = document.getElementById('roast');
  if (roast) {
    var loadRoast = function () { import(roast.getAttribute('data-src')).catch(function () { roast.classList.add('is-dead'); }); };
    if ('IntersectionObserver' in window) {
      var ro = new IntersectionObserver(function (en) { if (en[0].isIntersecting) { ro.disconnect(); loadRoast(); } }, { rootMargin: '900px 0px' });
      ro.observe(roast);
    } else { loadRoast(); }
  }

  /* ---------- الأقسام ---------- */
  var cats = document.querySelector('[data-cats]');
  if (cats) {
    var tabs = all('[role=tab]', cats), strip = cats.querySelector('[role=tablist]');
    var show = function (tab) {
      tabs.forEach(function (t) {
        var on = t === tab, panel = document.getElementById(t.getAttribute('aria-controls'));
        t.setAttribute('aria-selected', on ? 'true' : 'false');
        panel.hidden = !on;
        panel.classList.toggle('is-in', on);
      });
      var a = tab.getBoundingClientRect(), s = strip.getBoundingClientRect();
      strip.scrollBy({ left: a.left + a.width / 2 - s.left - s.width / 2, behavior: calm ? 'auto' : 'smooth' });
      // لو نازل في نص القسم، نرجعه لأول المنتجات الجديدة
      var gap = strip.nextElementSibling.parentNode.querySelector('.cat-panel:not([hidden])').getBoundingClientRect().top - s.bottom;
      if (gap < -40) { scrollBy({ top: gap, behavior: calm ? 'auto' : 'smooth' }); }
    };
    tabs.forEach(function (t) {
      t.addEventListener('click', function (ev) {
        if (ev.metaKey || ev.ctrlKey || ev.shiftKey) { return; }
        ev.preventDefault(); show(t);
      });
    });
  }

  // شريط الأقسام في صفحة الأصناف: القسم المفتوح يبان في النص من أول ما الصفحة تفتح
  var strip2 = document.querySelector('.cat-list'), here = strip2 && strip2.querySelector('[aria-current]');
  if (here) {
    var h = here.getBoundingClientRect(), z = strip2.getBoundingClientRect();
    strip2.scrollBy({ left: h.left + h.width / 2 - z.left - z.width / 2, behavior: 'instant' });
  }

  /* ---------- كل الأصناف: اسم القسم بيتحرك في الشريط وانت بتسكرول ---------- */
  var groups = all('.group[data-cat]');
  if (strip2 && groups.length > 1) {
    var tabs = {}, first = strip2.querySelector('a'), nowTab = here || first, lock = 0, tick = false;
    all('a[data-cat]', strip2).forEach(function (a) { tabs[a.getAttribute('data-cat')] = a; });
    var calm = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    var mark = function (a) {
      if (!a || a === nowTab) { return; }
      nowTab.removeAttribute('aria-current');
      a.setAttribute('aria-current', 'true');
      nowTab = a;
      var h = a.getBoundingClientRect(), z = strip2.getBoundingClientRect();
      strip2.scrollBy({ left: h.left + h.width / 2 - z.left - z.width / 2, behavior: calm ? 'auto' : 'smooth' });
    };
    var spy = function () {
      tick = false;
      if (Date.now() < lock) { return; }
      var line = strip2.getBoundingClientRect().bottom + 90, on = null;
      for (var i = 0; i < groups.length && groups[i].getBoundingClientRect().top <= line; i++) { on = groups[i]; }
      // في أول الصفحة لسه «كل الأصناف»
      mark(on && groups[0].getBoundingClientRect().top < strip2.getBoundingClientRect().bottom - 4 ? tabs[on.getAttribute('data-cat')] : first);
    };
    window.addEventListener('scroll', function () { if (!tick) { tick = true; requestAnimationFrame(spy); } }, { passive: true });
    window.addEventListener('scrollend', function () { lock = 0; spy(); });
    // الضغط على قسم بينزل له في نفس الصفحة بدل ما يفتح صفحة جديدة
    strip2.addEventListener('click', function (ev) {
      var a = ev.target.closest('a');
      if (!a || ev.metaKey || ev.ctrlKey || ev.shiftKey) { return; }
      var g = groups.filter(function (x) { return tabs[x.getAttribute('data-cat')] === a; })[0];
      if (!g && a !== first) { return; }
      ev.preventDefault();
      mark(a);
      lock = Date.now() + 1200;
      var y = g ? g.getBoundingClientRect().top + window.scrollY - strip2.offsetHeight - (parseFloat(getComputedStyle(strip2).top) || 0) - 8 : 0;
      window.scrollTo({ top: y, behavior: calm ? 'auto' : 'smooth' });
      setTimeout(spy, 1250);
    });
    spy();
  }

  /* ---------- السلة: نفس العداد بدل القايمة المنسدلة ---------- */
  function stepLines() {
    all('select[data-line]').forEach(function (sel) {
      if (sel._step || sel.options.length < 2) { return; }
      sel._step = true;
      var box = document.createElement('div');
      box.className = 'tile-buy is-on line-step';
      box.innerHTML = '<div class="stepper"><button type="button"><i class="i-plus" aria-hidden="true"></i></button><output></output><button type="button"><i class="i-minus" aria-hidden="true"></i></button></div>';
      var b = all('button', box), out = box.querySelector('output'), t = null;
      var en = document.documentElement.lang === 'en';
      b[0].setAttribute('aria-label', en ? 'Increase' : 'زود'); b[1].setAttribute('aria-label', en ? 'Decrease' : 'قلل');
      var draw = function () {
        out.textContent = sel.options[sel.selectedIndex].text;
        b[0].disabled = sel.selectedIndex >= sel.options.length - 1; b[1].disabled = sel.selectedIndex <= 0;
      };
      var move = function (d) {
        var i = sel.selectedIndex + d;
        if (i < 0 || i >= sel.options.length) { return; }
        sel.selectedIndex = i; draw();
        out.classList.remove('bump'); void out.offsetWidth; out.classList.add('bump');
        clearTimeout(t);
        t = setTimeout(function () { sel.dispatchEvent(new Event('change', { bubbles: true })); }, 280);
      };
      b[0].addEventListener('click', function () { move(1); });
      b[1].addEventListener('click', function () { move(-1); });
      sel.parentNode.hidden = true;
      sel.parentNode.parentNode.insertBefore(box, sel.parentNode);
      draw();
    });
  }
  var cartBox = document.querySelector('.cart');
  if (cartBox) { stepLines(); new MutationObserver(stepLines).observe(cartBox, { childList: true, subtree: true }); }

  var top = document.querySelector('header.top');
  var size = function () { if (top) { document.documentElement.style.setProperty('--top-h', top.offsetHeight - 1 + 'px'); } };
  size(); addEventListener('resize', size);
}());
