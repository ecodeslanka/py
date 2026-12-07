/* =========================================================
   Varan.lk — front-end behaviour
   ========================================================= */
document.addEventListener('DOMContentLoaded', function () {
  var I18N = window.VARAN_I18N || {};
  function tr(key, fallback, vars) {
    var s = I18N[key] || fallback;
    if (vars) Object.keys(vars).forEach(function (k) { s = s.replace('{' + k + '}', vars[k]); });
    return s;
  }
  var reduceMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

  /* ------------------------------------------------------------
     Mobile drawer menu
  ------------------------------------------------------------ */
  var hamburgerBtn = document.getElementById('hamburgerBtn');
  var menuCloseBtn = document.getElementById('menuCloseBtn');
  var mobileMenu   = document.getElementById('mobileMenu');
  var menuOverlay  = document.getElementById('menuOverlay');

  function openMenu() {
    if (!mobileMenu || !menuOverlay) return;
    mobileMenu.classList.add('open');
    menuOverlay.classList.add('show');
    mobileMenu.setAttribute('aria-hidden', 'false');
    if (hamburgerBtn) hamburgerBtn.setAttribute('aria-expanded', 'true');
    document.body.classList.add('no-scroll');
  }
  function closeMenu() {
    if (!mobileMenu || !menuOverlay) return;
    mobileMenu.classList.remove('open');
    menuOverlay.classList.remove('show');
    mobileMenu.setAttribute('aria-hidden', 'true');
    if (hamburgerBtn) hamburgerBtn.setAttribute('aria-expanded', 'false');
    document.body.classList.remove('no-scroll');
  }
  if (hamburgerBtn) hamburgerBtn.addEventListener('click', function (e) {
    e.preventDefault(); e.stopPropagation();
    mobileMenu && mobileMenu.classList.contains('open') ? closeMenu() : openMenu();
  });
  if (menuCloseBtn) menuCloseBtn.addEventListener('click', function (e) { e.preventDefault(); closeMenu(); });
  if (menuOverlay) menuOverlay.addEventListener('click', closeMenu);
  if (mobileMenu) mobileMenu.querySelectorAll('a').forEach(function (a) { a.addEventListener('click', closeMenu); });
  document.addEventListener('keydown', function (e) { if (e.key === 'Escape') closeMenu(); });

  /* ------------------------------------------------------------
     Header shadow + back-to-top on scroll
  ------------------------------------------------------------ */
  var header = document.getElementById('siteHeader');
  var toTop = document.getElementById('backToTop');
  var timeline = document.getElementById('stepsTimeline');
  function onScroll() {
    var y = window.scrollY || window.pageYOffset;
    if (header) header.classList.toggle('scrolled', y > 10);
    if (toTop) toTop.classList.toggle('show', y > 600);
    if (timeline) {
      var r = timeline.getBoundingClientRect();
      var vh = window.innerHeight;
      var p = Math.min(1, Math.max(0, (vh * 0.65 - r.top) / r.height));
      timeline.style.setProperty('--progress', (p * 100).toFixed(1) + '%');
    }
  }
  window.addEventListener('scroll', onScroll, { passive: true });
  onScroll();
  if (toTop) toTop.addEventListener('click', function () { window.scrollTo({ top: 0, behavior: 'smooth' }); });

  /* ------------------------------------------------------------
     Scroll-reveal (.reveal, .fade-in-up, timeline steps) with stagger
  ------------------------------------------------------------ */
  var revealTargets = document.querySelectorAll('.reveal, .fade-in-up, .timeline-step');
  if ('IntersectionObserver' in window && revealTargets.length && !reduceMotion) {
    var observer = new IntersectionObserver(function (entries) {
      var i = 0;
      entries.forEach(function (entry) {
        if (entry.isIntersecting) {
          var el = entry.target;
          el.style.transitionDelay = (Math.min(i, 6) * 0.08) + 's';
          el.classList.add('is-visible');
          observer.unobserve(el);
          i++;
        }
      });
    }, { threshold: 0.01, rootMargin: '0px 0px -30px 0px' });
    revealTargets.forEach(function (el) { observer.observe(el); });
  } else {
    revealTargets.forEach(function (el) { el.classList.add('is-visible'); });
  }

  /* ------------------------------------------------------------
     Animated number counters (homepage stats)
  ------------------------------------------------------------ */
  var counters = document.querySelectorAll('[data-count]');
  function runCounter(el) {
    var target = parseInt(el.getAttribute('data-count'), 10) || 0;
    var suffix = el.getAttribute('data-suffix') || (target > 0 ? '+' : '');
    if (el.getAttribute('data-suffix') === '%') suffix = '%';
    if (reduceMotion) { el.textContent = target + suffix; return; }
    var start = null, dur = 1600;
    function step(ts) {
      if (!start) start = ts;
      var p = Math.min(1, (ts - start) / dur);
      var eased = 1 - Math.pow(1 - p, 3);
      el.textContent = Math.round(target * eased) + (p === 1 ? suffix : '');
      if (p < 1) requestAnimationFrame(step);
    }
    requestAnimationFrame(step);
  }
  if (counters.length) {
    if ('IntersectionObserver' in window) {
      var cObs = new IntersectionObserver(function (entries) {
        entries.forEach(function (en) { if (en.isIntersecting) { runCounter(en.target); cObs.unobserve(en.target); } });
      }, { threshold: 0.5 });
      counters.forEach(function (c) { cObs.observe(c); });
    } else {
      counters.forEach(runCounter);
    }
  }

  /* ------------------------------------------------------------
     Falling jasmine / marigold / rose petals in the hero
  ------------------------------------------------------------ */
  var petalField = document.getElementById('petalField');
  if (petalField && !reduceMotion) {
    var kinds = ['jasmine', 'jasmine', 'marigold', 'rose'];
    var maxPetals = window.innerWidth < 640 ? 9 : 18;
    var live = 0;
    function spawnPetal() {
      if (document.hidden || live >= maxPetals) return;
      var p = document.createElement('span');
      p.className = 'petal ' + kinds[Math.floor(Math.random() * kinds.length)];
      var size = 9 + Math.random() * 10;
      var dur = 7 + Math.random() * 7;
      p.style.left = (Math.random() * 100) + '%';
      p.style.width = size + 'px';
      p.style.height = size + 'px';
      p.style.animationDuration = dur + 's';
      p.style.setProperty('--drift', ((Math.random() - 0.5) * 220).toFixed(0) + 'px');
      p.style.setProperty('--spin', ((Math.random() > 0.5 ? 1 : -1) * (300 + Math.random() * 500)).toFixed(0) + 'deg');
      petalField.appendChild(p);
      live++;
      p.addEventListener('animationend', function () { p.remove(); live--; });
    }
    for (var k = 0; k < Math.ceil(maxPetals / 3); k++) setTimeout(spawnPetal, k * 400);
    setInterval(spawnPetal, 900);
  }

  /* ------------------------------------------------------------
     Age preview from date of birth (post-ad form)
  ------------------------------------------------------------ */
  var dobInput = document.getElementById('dob');
  var agePreview = document.getElementById('agePreview');
  if (dobInput && agePreview) {
    var showAge = function () {
      var dob = new Date(dobInput.value);
      if (isNaN(dob.getTime())) { agePreview.textContent = ''; return; }
      var age = Math.floor((Date.now() - dob.getTime()) / (365.25 * 24 * 3600 * 1000));
      agePreview.textContent = age >= 0 ? tr('age', 'Age: {n} years', { n: age }) : '';
    };
    dobInput.addEventListener('change', showAge);
    showAge();
  }

  /* ------------------------------------------------------------
     NIC input: live format hint + uppercase
  ------------------------------------------------------------ */
  var nicInput = document.getElementById('nicInput');
  var nicHint = document.getElementById('nicHint');
  if (nicInput) {
    nicInput.addEventListener('input', function () {
      this.value = this.value.toUpperCase();
      if (!nicHint) return;
      var v = this.value.trim();
      if (/^\d{9}[VX]$/.test(v) || /^\d{12}$/.test(v)) {
        nicHint.textContent = tr('nicOk', 'Looks like a valid NIC format.');
        nicHint.style.color = '#1B7A43';
      } else {
        nicHint.textContent = tr('nicHint', 'Old (9 digits + V/X) or new (12 digit) Sri Lanka NIC format.');
        nicHint.style.color = '';
      }
    });
  }

  /* ------------------------------------------------------------
     Password show/hide + strength meter
  ------------------------------------------------------------ */
  document.querySelectorAll('.pw-toggle').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var input = btn.parentElement.querySelector('input');
      if (!input) return;
      var show = input.type === 'password';
      input.type = show ? 'text' : 'password';
      btn.innerHTML = show ? '<i class="fa-regular fa-eye-slash"></i>' : '<i class="fa-regular fa-eye"></i>';
    });
  });
  var pwInput = document.getElementById('pwInput');
  var pwMeter = document.getElementById('pwMeter');
  var pwLabel = document.getElementById('pwLabel');
  if (pwInput && pwMeter) {
    pwInput.addEventListener('input', function () {
      var v = pwInput.value, score = 0;
      if (v.length >= 6) score++;
      if (v.length >= 10) score++;
      if (/[A-Z]/.test(v) && /[a-z]/.test(v)) score++;
      if (/\d/.test(v)) score++;
      if (/[^A-Za-z0-9]/.test(v)) score++;
      var pct = Math.min(100, score * 20);
      var color = score <= 2 ? '#C0392B' : (score === 3 ? '#D4A017' : '#1B7A43');
      pwMeter.style.width = (v ? Math.max(pct, 12) : 0) + '%';
      pwMeter.style.background = color;
      if (pwLabel) pwLabel.textContent = !v ? '' : (score <= 2 ? tr('pwWeak', 'Weak') : (score === 3 ? tr('pwOk', 'Good') : tr('pwStrong', 'Strong')));
    });
  }

  /* ------------------------------------------------------------
     OTP split inputs — 6 boxes that write into a hidden field,
     with paste support and auto-advance.
  ------------------------------------------------------------ */
  document.querySelectorAll('[data-otp]').forEach(function (wrap) {
    var hidden = wrap.querySelector('input[type="hidden"]');
    var boxes = Array.prototype.slice.call(wrap.querySelectorAll('input.otp-digit'));
    function sync() { if (hidden) hidden.value = boxes.map(function (b) { return b.value; }).join(''); }
    boxes.forEach(function (box, idx) {
      box.addEventListener('input', function () {
        box.value = box.value.replace(/\D/g, '').slice(-1);
        if (box.value && boxes[idx + 1]) boxes[idx + 1].focus();
        sync();
      });
      box.addEventListener('keydown', function (e) {
        if (e.key === 'Backspace' && !box.value && boxes[idx - 1]) { boxes[idx - 1].focus(); }
      });
      box.addEventListener('paste', function (e) {
        var text = (e.clipboardData || window.clipboardData).getData('text').replace(/\D/g, '').slice(0, boxes.length);
        if (!text) return;
        e.preventDefault();
        text.split('').forEach(function (ch, i) { if (boxes[i]) boxes[i].value = ch; });
        (boxes[text.length] || boxes[boxes.length - 1]).focus();
        sync();
      });
    });
  });

  /* Resend countdown buttons: <button data-cooldown="45"> */
  document.querySelectorAll('[data-cooldown]').forEach(function (btn) {
    var left = parseInt(btn.getAttribute('data-cooldown'), 10) || 0;
    if (left <= 0) return;
    var label = btn.innerHTML;
    btn.disabled = true;
    var tick = function () {
      if (left <= 0) { btn.disabled = false; btn.innerHTML = label; return; }
      btn.innerHTML = '<i class="fa-regular fa-clock"></i> ' + tr('resendIn', 'Resend in {s}s', { s: left });
      left--;
      setTimeout(tick, 1000);
    };
    tick();
  });

  /* ------------------------------------------------------------
     Post-ad form: file upload label, contact channel toggles
  ------------------------------------------------------------ */
  document.querySelectorAll('.file-upload-box input[type="file"]').forEach(function (input) {
    input.addEventListener('change', function () {
      var labelSpan = this.closest('.file-upload-box').querySelector('label span');
      if (!labelSpan) return;
      labelSpan.textContent = (this.files && this.files[0]) ? this.files[0].name : (labelSpan.getAttribute('data-default') || 'Upload File');
    });
  });

  var receiveCall = document.getElementById('receiveCall');
  var callFields = document.getElementById('callFields');
  var receiveWhatsapp = document.getElementById('receiveWhatsapp');
  var whatsappFields = document.getElementById('whatsappFields');
  var whatsappSame = document.getElementById('whatsappSame');
  var whatsappCountrySelect = document.getElementById('whatsappCountrySelect');
  var whatsappPhone = document.getElementById('whatsappPhone');
  var callPhoneInput = document.getElementById('callPhone');

  function syncSubfields(checkbox, box) { if (checkbox && box) box.classList.toggle('is-disabled', !checkbox.checked); }
  if (receiveCall) { syncSubfields(receiveCall, callFields); receiveCall.addEventListener('change', function () { syncSubfields(receiveCall, callFields); }); }
  if (receiveWhatsapp) { syncSubfields(receiveWhatsapp, whatsappFields); receiveWhatsapp.addEventListener('change', function () { syncSubfields(receiveWhatsapp, whatsappFields); }); }

  function bindToggle(selectId, fieldId, wanted) {
    var sel = document.getElementById(selectId), field = document.getElementById(fieldId);
    if (!sel || !field) return;
    var sync = function () { field.style.display = (sel.value === wanted) ? '' : 'none'; };
    sync();
    sel.addEventListener('change', sync);
    if (window.jQuery) window.jQuery(sel).on('change', sync);
  }
  // Show/hide rules for the ad form now come from data-show-if (includes/profile-fields.php).

  function applyWhatsappSame() {
    if (!whatsappSame) return;
    var same = whatsappSame.checked;
    if (whatsappCountrySelect) {
      whatsappCountrySelect.disabled = same;
      if (window.jQuery) window.jQuery(whatsappCountrySelect).prop('disabled', same).trigger('change.select2');
    }
    if (whatsappPhone) {
      whatsappPhone.readOnly = same;
      if (same && callPhoneInput) whatsappPhone.value = callPhoneInput.value;
    }
  }
  if (whatsappSame) { whatsappSame.addEventListener('change', applyWhatsappSame); applyWhatsappSame(); }
  if (callPhoneInput && whatsappSame) {
    callPhoneInput.addEventListener('input', function () { if (whatsappSame.checked && whatsappPhone) whatsappPhone.value = callPhoneInput.value; });
  }
  // A disabled <select> isn't submitted — re-enable just before submit so the value is posted.
  document.querySelectorAll('form').forEach(function (f) {
    f.addEventListener('submit', function () { if (whatsappCountrySelect) whatsappCountrySelect.disabled = false; });
  });

  /* ------------------------------------------------------------
     Select2 on every .select2-field
  ------------------------------------------------------------ */
  if (window.jQuery && window.jQuery.fn && window.jQuery.fn.select2) {
    window.jQuery('.select2-field').select2({
      minimumResultsForSearch: 6,
      width: '100%',
      language: { noResults: function () { return tr('noResults', 'No results found'); } }
    });
  }

  /* ------------------------------------------------------------
     Auto-dismiss flash banners
  ------------------------------------------------------------ */
  document.querySelectorAll('.alert[data-autohide], .flash-banner[data-autohide]').forEach(function (box) {
    setTimeout(function () {
      box.style.transition = 'opacity .4s ease, max-height .4s ease';
      box.style.opacity = '0';
      setTimeout(function () { box.remove(); }, 400);
    }, 6000);
  });

  /* ------------------------------------------------------------
     Horoscope viewer modal (view-ad page)
  ------------------------------------------------------------ */
  var horoscopeModal = document.getElementById('horoscopeModal');
  var horoscopeImg = document.getElementById('horoscopeModalImg');
  var horoscopeLabel = document.getElementById('horoscopeModalLabel');
  var horoscopeCloseBtn = document.getElementById('horoscopeModalClose');
  function openHoroscopeModal(src, label) {
    if (!horoscopeModal || !horoscopeImg) return;
    if (/\.pdf($|\?)/i.test(src)) { window.open(src, '_blank', 'noopener'); return; }
    horoscopeImg.src = src;
    if (horoscopeLabel) horoscopeLabel.textContent = label || 'Horoscope';
    horoscopeModal.classList.add('open');
    horoscopeModal.setAttribute('aria-hidden', 'false');
    document.body.classList.add('no-scroll');
  }
  function closeHoroscopeModal() {
    if (!horoscopeModal || !horoscopeImg) return;
    horoscopeModal.classList.remove('open');
    horoscopeModal.setAttribute('aria-hidden', 'true');
    horoscopeImg.src = '';
    document.body.classList.remove('no-scroll');
  }
  document.querySelectorAll('.js-horoscope-btn').forEach(function (btn) {
    btn.addEventListener('click', function () { openHoroscopeModal(btn.getAttribute('data-src'), btn.getAttribute('data-label')); });
  });
  if (horoscopeCloseBtn) horoscopeCloseBtn.addEventListener('click', closeHoroscopeModal);
  if (horoscopeModal) horoscopeModal.addEventListener('click', function (e) { if (e.target === horoscopeModal) closeHoroscopeModal(); });
  document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && horoscopeModal && horoscopeModal.classList.contains('open')) closeHoroscopeModal(); });
});
