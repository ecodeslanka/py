// Hasthi Containers – site scripts
(function () {
  // Sticky header shadow
  var header = document.getElementById('header');
  var onScroll = function () { header && header.classList.toggle('scrolled', window.scrollY > 10); };
  window.addEventListener('scroll', onScroll, { passive: true }); onScroll();

  // Mobile menu
  var burger = document.getElementById('burger'), nav = document.getElementById('nav');
  if (burger && nav) {
    burger.addEventListener('click', function () {
      var open = nav.classList.toggle('open');
      burger.classList.toggle('open', open);
      burger.setAttribute('aria-expanded', open);
      document.body.style.overflow = open ? 'hidden' : '';
    });
    nav.querySelectorAll('a').forEach(function (a) {
      a.addEventListener('click', function () { nav.classList.remove('open'); burger.classList.remove('open'); document.body.style.overflow = ''; });
    });
  }

  // Reveal on scroll
  var els = document.querySelectorAll('.reveal');
  if ('IntersectionObserver' in window) {
    var io = new IntersectionObserver(function (entries) {
      entries.forEach(function (en) { if (en.isIntersecting) { en.target.classList.add('in'); io.unobserve(en.target); } });
    }, { threshold: 0.12 });
    els.forEach(function (el) { io.observe(el); });
  } else { els.forEach(function (el) { el.classList.add('in'); }); }

  // Counters
  var counters = document.querySelectorAll('[data-count]');
  var runCount = function (el) {
    var target = parseInt(el.getAttribute('data-count'), 10), suffix = el.getAttribute('data-suffix') || '', start = null;
    var step = function (t) {
      if (!start) start = t;
      var p = Math.min((t - start) / 1400, 1);
      el.textContent = Math.floor(p * target) + suffix;
      if (p < 1) requestAnimationFrame(step);
    };
    requestAnimationFrame(step);
  };
  if ('IntersectionObserver' in window) {
    var co = new IntersectionObserver(function (entries) {
      entries.forEach(function (en) { if (en.isIntersecting) { runCount(en.target); co.unobserve(en.target); } });
    }, { threshold: 0.5 });
    counters.forEach(function (c) { co.observe(c); });
  }

  // Gallery / work filter
  var filterBtns = document.querySelectorAll('.filters button');
  filterBtns.forEach(function (btn) {
    btn.addEventListener('click', function () {
      filterBtns.forEach(function (b) { b.classList.remove('on'); });
      btn.classList.add('on');
      var f = btn.getAttribute('data-filter');
      document.querySelectorAll('[data-cat]').forEach(function (it) {
        it.classList.toggle('hide', f !== 'all' && it.getAttribute('data-cat') !== f);
      });
    });
  });

  // Lightbox with next / previous (photos on project pages)
  var lb = document.getElementById('lightbox');
  var items = Array.prototype.slice.call(document.querySelectorAll('.g-item[data-full]'));
  if (lb && items.length) {
    var stage = lb.querySelector('.lb-stage'), cap = lb.querySelector('.lb-cap'), idx = 0;
    var show = function (i) {
      idx = (i + items.length) % items.length;
      var it = items[idx];
      stage.innerHTML = '';
      var img = document.createElement('img');
      img.src = it.getAttribute('data-full'); img.alt = it.getAttribute('data-caption') || '';
      stage.appendChild(img);
      cap.textContent = (it.getAttribute('data-caption') || '') + (items.length > 1 ? '  (' + (idx + 1) + ' / ' + items.length + ')' : '');
      lb.classList.toggle('single', items.length < 2);
    };
    var open = function (i) { show(i); lb.classList.add('open'); lb.setAttribute('aria-hidden', 'false'); document.body.style.overflow = 'hidden'; };
    var close = function () { lb.classList.remove('open'); lb.setAttribute('aria-hidden', 'true'); stage.innerHTML = ''; document.body.style.overflow = ''; };
    items.forEach(function (it, i) { it.addEventListener('click', function () { open(i); }); });
    lb.querySelector('.lb-prev').addEventListener('click', function (e) { e.stopPropagation(); show(idx - 1); });
    lb.querySelector('.lb-next').addEventListener('click', function (e) { e.stopPropagation(); show(idx + 1); });
    lb.addEventListener('click', function (e) { if (e.target === lb || e.target.classList.contains('lb-close') || e.target === stage) close(); });
    document.addEventListener('keydown', function (e) {
      if (!lb.classList.contains('open')) return;
      if (e.key === 'Escape') close();
      if (e.key === 'ArrowRight') show(idx + 1);
      if (e.key === 'ArrowLeft') show(idx - 1);
    });
    // Swipe on phones
    var sx = null;
    lb.addEventListener('touchstart', function (e) { sx = e.touches[0].clientX; }, { passive: true });
    lb.addEventListener('touchend', function (e) {
      if (sx === null) return; var dx = e.changedTouches[0].clientX - sx; sx = null;
      if (Math.abs(dx) > 50) show(idx + (dx < 0 ? 1 : -1));
    });
  }

  var reduce = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

  // Stagger items inside grids so they appear one after another
  document.querySelectorAll('.grid-2,.grid-3,.grid-4,.why-grid,.steps,.gallery,.work-grid,.stats-grid,.video-grid').forEach(function (g) {
    var n = 0;
    Array.prototype.forEach.call(g.children, function (c) { if (c.classList.contains('reveal')) c.style.setProperty('--si', n++ % 6); });
  });

  // Scroll progress bar
  var bar = document.getElementById('scrollProgress');
  if (bar) {
    var upd = function () {
      var h = document.documentElement.scrollHeight - innerHeight;
      bar.style.transform = 'scaleX(' + (h > 0 ? Math.min(1, scrollY / h) : 0) + ')';
    };
    addEventListener('scroll', upd, { passive: true }); upd();
  }

  // Hero slideshow
  var hx = document.querySelector('.hx');
  if (hx) {
    var slides = hx.querySelectorAll('.hx-slide'), caps = hx.querySelectorAll('.hx-cap > div'), dots = hx.querySelectorAll('.hx-dots button');
    var interval = +hx.getAttribute('data-interval') || 6000, cur = 0, timer = null;
    hx.style.setProperty('--int', interval + 'ms');
    var go = function (n) {
      if (slides.length < 2) return;
      n = (n + slides.length) % slides.length;
      [slides, caps].forEach(function (list) { if (list[cur]) list[cur].classList.remove('on'); if (list[n]) list[n].classList.add('on'); });
      dots.forEach(function (d, i) { d.classList.remove('on'); d.classList.toggle('done', i < n); });
      if (dots[n]) { void dots[n].offsetWidth; dots[n].classList.add('on'); }
      var img = slides[n].querySelector('img'); if (img && img.loading === 'lazy') img.loading = 'eager';
      cur = n; restart();
    };
    var restart = function () { clearTimeout(timer); if (!reduce) timer = setTimeout(function () { go(cur + 1); }, interval); };
    dots.forEach(function (d, i) { d.addEventListener('click', function () { go(i); }); });
    var pv = hx.querySelector('.hx-prev'), nx = hx.querySelector('.hx-next');
    if (pv) pv.addEventListener('click', function () { go(cur - 1); });
    if (nx) nx.addEventListener('click', function () { go(cur + 1); });
    var sx = null;
    hx.addEventListener('touchstart', function (e) { sx = e.touches[0].clientX; }, { passive: true });
    hx.addEventListener('touchend', function (e) { if (sx === null) return; var dx = e.changedTouches[0].clientX - sx; sx = null; if (Math.abs(dx) > 60) go(cur + (dx < 0 ? 1 : -1)); });
    document.addEventListener('visibilitychange', function () { if (document.hidden) clearTimeout(timer); else restart(); });
    restart();

    // Rotating words
    var words = hx.querySelectorAll('.rot > span'), wi = 0;
    if (words.length > 1 && !reduce) setInterval(function () {
      var old = words[wi]; old.classList.remove('on'); old.classList.add('out');
      setTimeout(function () { old.classList.remove('out'); }, 650);
      wi = (wi + 1) % words.length; words[wi].classList.add('on');
    }, 2600);

    // Redraw the container every few seconds while the hero is visible
    var art = hx.querySelector('.cart.auto');
    if (art && !reduce) setInterval(function () {
      if (document.hidden || hx.getBoundingClientRect().bottom < 0) return;
      art.classList.add('restart'); void art.getBoundingClientRect(); art.classList.remove('restart');
    }, 15000);
  }

  // Build section: container builds as you scroll through the steps
  var build = document.querySelector('.build');
  if (build) {
    var steps = build.querySelectorAll('.bstep'), groups = build.querySelectorAll('.cart.stage .st'), list = build.querySelector('.build-steps');
    var lblN = build.querySelector('.bl-n'), lblT = build.querySelector('.bl-t');
    var setStep = function (idx) {
      var st = steps[idx], stage = +st.getAttribute('data-stage');
      steps.forEach(function (x, i) { x.classList.toggle('on', i <= idx); });
      groups.forEach(function (g) { g.classList.toggle('on', +g.getAttribute('data-s') <= stage); });
      if (lblN) { lblN.textContent = st.getAttribute('data-n'); lblT.textContent = st.querySelector('h3').textContent; }
      if (list) list.style.setProperty('--prog', (steps.length > 1 ? idx / (steps.length - 1) * 100 : 100) + '%');
    };
    if (reduce || !('IntersectionObserver' in window)) setStep(steps.length - 1);
    else {
      var bo = new IntersectionObserver(function (en) {
        en.forEach(function (e) { if (e.isIntersecting) setStep(Array.prototype.indexOf.call(steps, e.target)); });
      }, { rootMargin: '-45% 0px -45% 0px' });
      steps.forEach(function (x) { bo.observe(x); });
      setStep(0);
    }
  }
})();
