(function () {
  const $$ = (s, r = document) => Array.from(r.querySelectorAll(s));
  // side drawer
  $$('[data-open-side]').forEach(b => b.addEventListener('click', () => document.body.classList.add('side-open')));
  $$('[data-close-side]').forEach(b => b.addEventListener('click', () => document.body.classList.remove('side-open')));
  // dismiss flash
  $$('[data-dismiss]').forEach(b => b.addEventListener('click', () => b.parentElement.remove()));
  setTimeout(() => $$('.flash.success').forEach(f => f.remove()), 6000);
  // confirm forms / links
  document.addEventListener('submit', e => {
    const f = e.target.closest('[data-confirm]');
    if (f && !confirm(f.dataset.confirm)) e.preventDefault();
  });
  document.addEventListener('click', e => {
    const a = e.target.closest('a[data-confirm]');
    if (a && !confirm(a.dataset.confirm)) e.preventDefault();
  });
  // simple rich text editor (bold / italic / underline) -> hidden input
  $$('[data-rte]').forEach(wrap => {
    const ed = wrap.querySelector('.rte'), hidden = wrap.querySelector('input[type=hidden]');
    wrap.querySelectorAll('[data-cmd]').forEach(b => b.addEventListener('click', ev => {
      ev.preventDefault(); ed.focus(); document.execCommand(b.dataset.cmd, false, null);
    }));
    const sync = () => hidden.value = ed.innerHTML;
    ed.addEventListener('input', sync);
    wrap.closest('form').addEventListener('submit', sync);
  });
  // toggle elements by select value: data-show-when="selectId:value1,value2"
  $$('[data-show-when]').forEach(el => {
    const [id, vals] = el.dataset.showWhen.split(':');
    const sel = document.getElementById(id);
    const upd = () => el.style.display = vals.split(',').includes(sel.value) ? '' : 'none';
    sel.addEventListener('change', upd); upd();
  });
  // auto-submit filters
  $$('[data-autosubmit]').forEach(el => el.addEventListener('change', () => el.form.submit()));

  // ---------- app-like behaviour ----------
  // loading bar on navigation + prevent double submits
  const bar = document.getElementById('progress');
  let busyT = 0;
  const busy = () => { if (!bar) return; bar.classList.remove('run'); void bar.offsetWidth; bar.classList.add('run'); clearTimeout(busyT); busyT = setTimeout(() => bar.classList.remove('run'), 9000); };
  document.addEventListener('click', e => {
    const a = e.target.closest('a[href]');
    if (!a || e.defaultPrevented || a.target || a.hasAttribute('download') || e.metaKey || e.ctrlKey || e.shiftKey) return;
    const h = a.getAttribute('href');
    if (!h || h.startsWith('#') || /^(tel|mailto|sms|whatsapp|javascript):/i.test(h) || a.origin !== location.origin) return;
    busy();
    document.body.classList.remove('side-open');
  });
  document.addEventListener('submit', e => {
    if (e.defaultPrevented) return;
    const f = e.target;
    if (f.target === '_blank') return;
    busy();
    if ((f.getAttribute('method') || 'get').toLowerCase() === 'get') return;
    const b = e.submitter;
    if (b && !b.name) setTimeout(() => { b.disabled = true; }, 0); // keep name/value buttons working
  });
  window.addEventListener('pageshow', ev => { if (bar) bar.classList.remove('run'); if (ev.persisted) $$('button[disabled]').forEach(b => b.disabled = false); });
  // show / hide password
  $$('[data-pw-toggle]').forEach(b => b.addEventListener('click', () => {
    const i = b.parentElement.querySelector('input'); i.type = i.type === 'password' ? 'text' : 'password';
  }));
  // close the drawer with Escape / back swipe on the scrim
  document.addEventListener('keydown', e => { if (e.key === 'Escape') document.body.classList.remove('side-open'); });
  // swipe from the left edge opens the menu, swipe left closes it (phones)
  let sx = null, sy = 0;
  document.addEventListener('touchstart', e => { const t = e.touches[0]; sx = t.clientX; sy = t.clientY; }, { passive: true });
  document.addEventListener('touchend', e => {
    if (sx === null || window.innerWidth >= 1024 || document.body.classList.contains('modal-open')) return;
    const t = e.changedTouches[0], dx = t.clientX - sx, dy = Math.abs(t.clientY - sy);
    if (dy < 50 && sx < 24 && dx > 70 && document.getElementById('side')) document.body.classList.add('side-open');
    if (dy < 50 && dx < -70 && document.body.classList.contains('side-open')) document.body.classList.remove('side-open');
    sx = null;
  }, { passive: true });

  // pull to refresh when installed as an app (browsers already have their own)
  const standalone = matchMedia('(display-mode: standalone)').matches || navigator.standalone;
  if (standalone && document.querySelector('.topbar')) {
    const ptr = document.createElement('div');
    ptr.className = 'ptr';
    ptr.innerHTML = '<svg class="ic" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"><path d="M21 12a9 9 0 1 1-3-6.7L21 8"/><path d="M21 3v5h-5"/></svg>';
    document.body.appendChild(ptr);
    let y0 = null, d = 0;
    addEventListener('touchstart', e => { y0 = (scrollY <= 0 && !document.body.classList.contains('modal-open') && !document.body.classList.contains('side-open')) ? e.touches[0].clientY : null; d = 0; }, { passive: true });
    addEventListener('touchmove', e => {
      if (y0 === null) return;
      d = Math.max(0, Math.min(120, (e.touches[0].clientY - y0) * .5));
      ptr.style.opacity = d > 10 ? Math.min(1, d / 70) : 0;
      ptr.style.transform = `translateY(${d - 80}px) rotate(${d * 3}deg)`;
    }, { passive: true });
    addEventListener('touchend', () => {
      if (y0 === null) return;
      if (d >= 70) { ptr.classList.add('spin'); ptr.style.transform = 'translateY(0)'; busy(); location.reload(); }
      else { ptr.style.opacity = 0; ptr.style.transform = 'translateY(-80px)'; }
      y0 = null;
    });
  }

  // install as app (PWA)
  if ('serviceWorker' in navigator && location.protocol === 'https:' || location.hostname === 'localhost') {
    navigator.serviceWorker && navigator.serviceWorker.register((window.APP_BASE || '') + '/sw.js', { scope: (window.APP_BASE || '') + '/' }).catch(() => {});
  }
  let deferred = null;
  const ib = document.getElementById('installBtn');
  addEventListener('beforeinstallprompt', e => { e.preventDefault(); deferred = e; if (ib) ib.hidden = false; });
  if (ib) ib.addEventListener('click', async () => { if (!deferred) return; deferred.prompt(); await deferred.userChoice; deferred = null; ib.hidden = true; });
  addEventListener('appinstalled', () => { if (ib) ib.hidden = true; });

  // language switch (Sinhala default) + manual search
  const setLang = l => {
    document.documentElement.dataset.lang = l;
    try { localStorage.setItem('lang', l); } catch (e) {}
    $$('[data-set-lang]').forEach(b => b.classList.toggle('on', b.dataset.setLang === l));
  };
  $$('[data-set-lang]').forEach(b => b.addEventListener('click', () => setLang(b.dataset.setLang)));
  setLang(document.documentElement.dataset.lang || 'si');
  const ms = document.querySelector('[data-man-search]');
  if (ms) ms.addEventListener('input', () => {
    const t = ms.value.trim().toLowerCase();
    $$('.man-sec').forEach(d => {
      const hit = !t || d.textContent.toLowerCase().includes(t);
      d.style.display = hit ? '' : 'none';
      if (t && hit) d.open = true;
    });
    document.querySelector('.man-toc').style.display = t ? 'none' : '';
  });
  $$('.man-toc a').forEach(a => a.addEventListener('click', () => { const d = document.querySelector(a.getAttribute('href')); if (d) d.open = true; }));
})();
