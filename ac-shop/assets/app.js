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
  // FIFO preview on the item Stock in / out form: which batches a stock out will use
  const fp = document.getElementById('fifo-prev');
  if (fp) {
    const form = fp.closest('form'), B = JSON.parse(fp.dataset.batches || '[]'), mv = form.querySelector('#mv');
    const fmt = n => Number(n).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    const draw = () => {
      const t = mv.value;
      let qty = 0, lines = [], cost = 0;
      if (t === 'in') { fp.innerHTML = B.length ? 'New stock is saved as a new batch. Oldest batch <b>' + B[0].n + '</b> (' + B[0].q + ' @ ' + fmt(B[0].c) + ') still sells first.' : 'New stock is saved as a new batch.'; return; }
      if (fp.dataset.serial === '1') {
        const sel = [...form.querySelectorAll('[name="serials_out[]"]:checked')];
        if (!sel.length) { fp.innerHTML = ''; return; }
        fp.innerHTML = '<b>Stock out from batch:</b> ' + sel.map(c => c.value + ' → ' + (c.dataset.batch || 'no batch')).join('<br>');
        return;
      }
      const qi = form.querySelector('[name=qty]');
      qty = parseFloat(qi && qi.value) || 0;
      if (t === 'adjust') qty = Math.max(0, parseFloat(fp.dataset.stock) - qty);
      if (qty <= 0) { fp.innerHTML = t === 'adjust' && qi.value !== '' ? 'Count increase → saved as a new batch.' : ''; return; }
      let left = qty;
      for (const b of B) { if (left <= 0) break; const x = Math.min(left, b.q); lines.push('<b>' + b.n + '</b> ' + x + ' @ ' + fmt(b.c)); cost += x * b.c; left -= x; }
      if (left > 0) lines.push('<span class="text-red">' + left + ' not in stock</span>');
      fp.innerHTML = '<b>FIFO — oldest first:</b> ' + lines.join(' · ') + '<br><small>Cost ' + fmt(cost) + (qty - left > 0 ? ' · avg ' + fmt(cost / (qty - left)) : '') + '</small>';
    };
    form.addEventListener('input', draw); form.addEventListener('change', draw); draw();
  }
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
    $$('.man-part').forEach(h => h.style.display = t ? 'none' : '');
  });
  $$('.man-toc a').forEach(a => a.addEventListener('click', () => { const d = document.querySelector(a.getAttribute('href')); if (d) d.open = true; }));
})();

/* ===== Searchable select (Select2-style, no dependencies) =====
 * Enhances <select data-search> and any single select with more than 8 options (opt out: data-no-search).
 * The native <select> stays in the form (value, required, change events), the box is only the UI.
 * Option extras: data-hint="right text", data-sub="second line". Call SS.enhance(root) for added rows,
 * SS.refresh(select) after changing select.value from code. */
(function () {
  const esc = s => String(s ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
  let open = null;
  function label(sel) {
    const o = sel.selectedOptions[0];
    return o && o.value !== '' ? o.textContent.trim() : '';
  }
  function placeholder(sel) {
    const o = sel.querySelector('option[value=""]');
    return sel.dataset.placeholder || (o ? o.textContent.trim() : 'Select…');
  }
  function refresh(sel) {
    const w = sel._ss; if (!w) return;
    const l = label(sel);
    w.val.textContent = l || placeholder(sel);
    w.box.classList.toggle('ss-ph', !l);
    w.box.classList.toggle('ss-dis', sel.disabled);
  }
  function close() {
    if (!open) return;
    open.box.classList.remove('ss-open', 'ss-up');
    open = null;
  }
  function render(w) {
    const q = w.q.value.trim().toLowerCase();
    const sel = w.sel;
    let h = '', n = 0;
    const add = o => {
      if (o.hidden) return;
      const txt = o.textContent.trim();
      const hay = (txt + ' ' + (o.dataset.hint || '') + ' ' + (o.dataset.sub || '')).toLowerCase();
      if (q && !q.split(/\s+/).every(t => hay.includes(t))) return;
      if (o.value === '' && q) return;
      h += `<li class="ss-o${o.selected ? ' on' : ''}${o.value === '' ? ' ss-none' : ''}${o.disabled ? ' dis' : ''}" data-v="${esc(o.value)}"><span class="t">${esc(txt)}${o.dataset.sub ? `<small>${esc(o.dataset.sub)}</small>` : ''}</span>${o.dataset.hint ? `<span class="h">${esc(o.dataset.hint)}</span>` : ''}</li>`;
      n++;
    };
    for (const c of sel.children) {
      if (c.tagName === 'OPTGROUP') {
        const before = h; const nb = n;
        let inner = ''; h = '';
        for (const o of c.children) add(o);
        inner = h; h = before;
        if (n > nb) h += `<li class="ss-g">${esc(c.label)}</li>` + inner;
      } else add(c);
    }
    w.list.innerHTML = h || '<li class="ss-empty">No match</li>';
    const act = w.list.querySelector('.ss-o.on:not(.ss-none)') || w.list.querySelector('.ss-o:not(.dis)');
    setActive(w, act);
  }
  function setActive(w, li) {
    w.list.querySelectorAll('.act').forEach(x => x.classList.remove('act'));
    if (li) { li.classList.add('act'); li.scrollIntoView({ block: 'nearest' }); }
  }
  function choose(w, v) {
    const sel = w.sel;
    if (sel.value !== v) { sel.value = v; sel.dispatchEvent(new Event('change', { bubbles: true })); sel.dispatchEvent(new Event('input', { bubbles: true })); }
    refresh(sel); close(); w.btn.focus();
  }
  function show(w) {
    if (w.sel.disabled) return;
    close();
    open = w;
    w.q.value = '';
    render(w);
    w.box.classList.add('ss-open');
    const r = w.box.getBoundingClientRect();
    const below = innerHeight - r.bottom, need = 320;
    w.box.classList.toggle('ss-up', below < need && r.top > below);
    w.q.focus();
  }
  function enhance(root) {
    (root || document).querySelectorAll('select').forEach(sel => {
      if (sel._ss || sel.multiple || sel.dataset.noSearch !== undefined || sel.closest('template')) return;
      if (sel.dataset.search === undefined && sel.options.length <= 8) return;
      const box = document.createElement('div');
      box.className = 'ss' + (sel.classList.contains('sm') ? ' sm' : '');
      box.innerHTML = '<button type="button" class="ss-btn"><span class="ss-val"></span><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m6 9 6 6 6-6"/></svg></button><div class="ss-drop"><input type="search" class="ss-q" placeholder="Type to search…" autocomplete="off"><ul class="ss-list" role="listbox"></ul></div>';
      sel.parentNode.insertBefore(box, sel);
      box.appendChild(sel);
      sel.classList.add('ss-native');
      sel.tabIndex = -1;
      const w = { sel, box, btn: box.querySelector('.ss-btn'), val: box.querySelector('.ss-val'), q: box.querySelector('.ss-q'), list: box.querySelector('.ss-list') };
      sel._ss = w;
      w.btn.addEventListener('click', () => (open === w ? close() : show(w)));
      w.btn.addEventListener('keydown', e => { if (e.key === 'ArrowDown' || e.key === 'Enter' || e.key === ' ') { e.preventDefault(); show(w); } else if (e.key.length === 1 && !e.ctrlKey && !e.metaKey) { show(w); w.q.value = e.key; render(w); e.preventDefault(); } });
      w.q.addEventListener('input', () => render(w));
      w.q.addEventListener('keydown', e => {
        const items = [...w.list.querySelectorAll('.ss-o:not(.dis)')];
        const i = items.indexOf(w.list.querySelector('.act'));
        if (e.key === 'ArrowDown') { e.preventDefault(); setActive(w, items[Math.min(i + 1, items.length - 1)]); }
        else if (e.key === 'ArrowUp') { e.preventDefault(); setActive(w, items[Math.max(i - 1, 0)]); }
        else if (e.key === 'Enter') { e.preventDefault(); const a = w.list.querySelector('.act'); if (a) choose(w, a.dataset.v); }
        else if (e.key === 'Escape' || e.key === 'Tab') { close(); if (e.key === 'Escape') w.btn.focus(); }
      });
      w.list.addEventListener('mousedown', e => e.preventDefault());
      w.list.addEventListener('click', e => { const li = e.target.closest('.ss-o'); if (li && !li.classList.contains('dis')) choose(w, li.dataset.v); });
      sel.addEventListener('change', () => refresh(sel));
      sel.addEventListener('invalid', () => box.classList.add('ss-err'));
      sel.addEventListener('change', () => box.classList.toggle('ss-err', false));
      refresh(sel);
    });
  }
  document.addEventListener('mousedown', e => { if (open && !open.box.contains(e.target)) close(); });
  window.addEventListener('resize', () => close());
  window.SS = { enhance, refresh };
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', () => enhance()); else enhance();
})();
