/* خانات كود التأكيد — ٦ مربعات بدل خانة واحدة، مع لزق الكود وإرسال تلقائي */
(function () {
  'use strict';

  var form = document.querySelector('[data-otp]');
  if (!form) { return; }

  var real = form.querySelector('[data-otp-real]');
  if (!real) { return; }

  var LEN   = 6;
  var boxes = [];
  var wrap  = document.createElement('div');
  wrap.className = 'otp-boxes';
  wrap.setAttribute('dir', 'ltr');

  for (var i = 0; i < LEN; i++) {
    var b = document.createElement('input');
    b.type = 'text';
    b.className = 'otp-box';
    b.inputMode = 'numeric';
    b.maxLength = 1;
    b.autocomplete = i === 0 ? 'one-time-code' : 'off';
    b.setAttribute('aria-label', 'رقم ' + (i + 1) + ' من ' + LEN);
    boxes.push(b);
    wrap.appendChild(b);
  }

  real.parentNode.insertBefore(wrap, real);
  real.classList.add('is-swapped');
  real.setAttribute('tabindex', '-1');
  real.setAttribute('aria-hidden', 'true');
  real.removeAttribute('required');

  var label = form.querySelector('.otp-label');
  if (label) { label.classList.add('sr-only'); }

  function digitsOnly(v) {
    return (v || '').replace(/[^0-9٠-٩]/g, '').replace(/[٠-٩]/g, function (d) {
      return String(d.charCodeAt(0) - 0x0660);
    });
  }

  function sync() {
    var code = '';
    for (var i = 0; i < LEN; i++) {
      code += boxes[i].value;
      boxes[i].classList.toggle('is-on', boxes[i].value !== '');
    }
    real.value = code;
    return code;
  }

  function fill(code) {
    code = digitsOnly(code).slice(0, LEN);
    for (var i = 0; i < LEN; i++) { boxes[i].value = code.charAt(i) || ''; }
    var next = Math.min(code.length, LEN - 1);
    boxes[next].focus();
    done(sync());
  }

  var sent = false;
  function done(code) {
    if (code.length === LEN && !sent) {
      sent = true;
      if (form.requestSubmit) { form.requestSubmit(); } else { form.submit(); }
    }
  }

  wrap.addEventListener('input', function (ev) {
    var box = ev.target;
    var at  = boxes.indexOf(box);
    if (at < 0) { return; }

    var v = digitsOnly(box.value);
    if (v.length > 1) { fill(v); return; }   // لزق في خانة واحدة
    box.value = v;
    if (v && at < LEN - 1) { boxes[at + 1].focus(); }
    done(sync());
  });

  wrap.addEventListener('keydown', function (ev) {
    var at = boxes.indexOf(ev.target);
    if (at < 0) { return; }

    if (ev.key === 'Backspace' && ev.target.value === '' && at > 0) {
      ev.preventDefault();
      boxes[at - 1].value = '';
      boxes[at - 1].focus();
      sync();
    } else if (ev.key === 'ArrowLeft' && at > 0) {
      ev.preventDefault(); boxes[at - 1].focus();
    } else if (ev.key === 'ArrowRight' && at < LEN - 1) {
      ev.preventDefault(); boxes[at + 1].focus();
    }
  });

  wrap.addEventListener('paste', function (ev) {
    var txt = (ev.clipboardData || window.clipboardData).getData('text');
    if (!txt) { return; }
    ev.preventDefault();
    fill(txt);
  });

  form.addEventListener('submit', function () { sync(); });

  if (real.value) { fill(real.value); } else { boxes[0].focus(); }

  /* ابعته تاني — عدّاد ٣٠ ثانية عشان ميضغطش عليه كل شوية */
  var rf  = document.querySelector('[data-resend]');
  var btn = rf && rf.querySelector('[data-resend-btn]');
  if (btn) {
    var left = 30;
    var word = btn.textContent;
    btn.disabled = true;
    btn.classList.add('is-waiting');
    var tick = function () {
      if (left <= 0) {
        clearInterval(timer);
        btn.disabled = false;
        btn.classList.remove('is-waiting');
        btn.textContent = word;
        return;
      }
      btn.textContent = 'ابعته تاني بعد ' + left + ' ثانية';
      left--;
    };
    tick();
    var timer = setInterval(tick, 1000);
  }
}());
