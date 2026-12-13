/* Yelo MMS - small, dependency-free UI helpers */
(function () {
  'use strict';
  const $ = (s, r = document) => r.querySelector(s);
  const $$ = (s, r = document) => Array.from(r.querySelectorAll(s));
  const csrf = () => ($('meta[name="csrf-token"]') || {}).content || ($('input[name="_csrf"]') || {}).value || '';

  // Sidebar ---------------------------------------------------------------
  const body = document.body;
  if (localStorage.getItem('yelo.side') === 'collapsed' && window.innerWidth >= 1024) body.classList.add('side-collapsed');
  document.addEventListener('click', (e) => {
    const t = e.target.closest('[data-toggle-sidebar]');
    if (t) {
      if (window.innerWidth >= 1024) {
        body.classList.toggle('side-collapsed');
        localStorage.setItem('yelo.side', body.classList.contains('side-collapsed') ? 'collapsed' : 'open');
      } else {
        body.classList.toggle('side-open');
      }
    }
    // Dropdowns
    const dd = e.target.closest('[data-dropdown]');
    $$('.dropdown.open').forEach((d) => { if (!dd || d !== dd.parentElement) d.classList.remove('open'); });
    if (dd) dd.parentElement.classList.toggle('open');
    // Alerts
    const x = e.target.closest('[data-close]');
    if (x) x.parentElement.remove();
  });
  setTimeout(() => $$('.alert-success[data-autoclose]').forEach((a) => a.remove()), 6000);

  // Modal confirm ----------------------------------------------------------
  function modal({ title, text, okText = 'Confirm', danger = true, reason = false }) {
    return new Promise((resolve) => {
      const bg = document.createElement('div');
      bg.className = 'modal-bg';
      bg.innerHTML = `<div class="modal" role="dialog" aria-modal="true"><div class="modal-body">
        <div class="modal-ic" style="${danger ? '' : 'background:#eff4ff;color:#1d4ed8'}"><svg class="ic" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 9v4M12 17h.01"/><circle cx="12" cy="12" r="10"/></svg></div>
        <h3></h3><p></p>${reason ? '<label class="lbl req">Reason</label><textarea class="input" rows="2" data-reason></textarea><div class="err hidden">Please enter a reason.</div>' : ''}
        </div><div class="modal-foot"><button type="button" class="btn" data-cancel>Cancel</button><button type="button" class="btn ${danger ? 'btn-brand' : 'btn-primary'}" data-ok></button></div></div>`;
      $('h3', bg).textContent = title || 'Are you sure?';
      $('p', bg).textContent = text || '';
      $('[data-ok]', bg).textContent = okText;
      document.body.appendChild(bg);
      const close = (v) => { bg.remove(); resolve(v); };
      $('[data-cancel]', bg).onclick = () => close(false);
      bg.addEventListener('click', (e) => { if (e.target === bg) close(false); });
      $('[data-ok]', bg).onclick = () => {
        if (reason) {
          const r = $('[data-reason]', bg).value.trim();
          if (!r) { $('.err', bg).classList.remove('hidden'); return; }
          close({ reason: r });
        } else close(true);
      };
      document.addEventListener('keydown', function esc(e) { if (e.key === 'Escape') { document.removeEventListener('keydown', esc); close(false); } });
      ($('[data-reason]', bg) || $('[data-ok]', bg)).focus();
    });
  }

  document.addEventListener('submit', async (e) => {
    const f = e.target;
    if (f.dataset.confirmed === '1') return;
    if (f.dataset.confirm) {
      e.preventDefault();
      const res = await modal({ title: f.dataset.confirm, text: f.dataset.confirmText || (f.dataset.reason ? 'This will be written to the audit log.' : 'This cannot be undone from this screen.'), okText: f.dataset.ok || 'Yes, continue', danger: f.dataset.tone !== 'info', reason: !!f.dataset.reason });
      if (!res) return;
      if (res.reason) {
        let h = f.querySelector('input[name="reason"]');
        if (!h) { h = document.createElement('input'); h.type = 'hidden'; h.name = 'reason'; f.appendChild(h); }
        h.value = res.reason;
      }
      f.dataset.confirmed = '1';
      if (e.submitter && e.submitter.name) {
        const h = document.createElement('input'); h.type = 'hidden'; h.name = e.submitter.name; h.value = e.submitter.value; f.appendChild(h);
      }
      f.submit();
      return;
    }
    // Prevent double submit
    $$('button[type="submit"], button:not([type])', f).forEach((b) => { setTimeout(() => { b.disabled = true; }, 0); setTimeout(() => { b.disabled = false; }, 8000); });
  });

  // Searchable select ------------------------------------------------------
  function initCombo(sel) {
    if (sel.dataset.comboReady) return;
    sel.dataset.comboReady = '1';
    const wrap = document.createElement('div');
    wrap.className = 'combo';
    const inp = document.createElement('input');
    inp.type = 'text';
    inp.className = sel.className.replace('combo-native', '') + ' input';
    inp.placeholder = sel.dataset.placeholder || 'Type to search…';
    inp.autocomplete = 'off';
    if (sel.required) inp.required = true;
    const list = document.createElement('div');
    list.className = 'combo-list';
    sel.parentNode.insertBefore(wrap, sel);
    wrap.appendChild(inp); wrap.appendChild(list); wrap.appendChild(sel);
    sel.classList.add('combo-native');
    sel.required = false;
    let hl = -1;
    const label = () => { const o = sel.options[sel.selectedIndex]; return o && o.value !== '' ? o.text : ''; };
    inp.value = label();
    const render = (q) => {
      q = (q || '').toLowerCase();
      const opts = Array.from(sel.options).filter((o) => o.value !== '' && (!q || o.text.toLowerCase().includes(q)));
      list.innerHTML = '';
      opts.slice(0, 300).forEach((o, i) => {
        const d = document.createElement('div');
        d.className = 'combo-opt' + (o.value === sel.value ? ' sel' : '');
        d.textContent = o.text; d.dataset.v = o.value;
        d.onmousedown = (ev) => { ev.preventDefault(); pick(o.value); };
        list.appendChild(d);
      });
      if (!opts.length) list.innerHTML = '<div class="combo-empty">No match</div>';
      hl = -1;
    };
    const pick = (v) => {
      sel.value = v; inp.value = label(); wrap.classList.remove('open');
      sel.dispatchEvent(new Event('change', { bubbles: true }));
    };
    inp.addEventListener('focus', () => { inp.select(); render(''); wrap.classList.add('open'); });
    inp.addEventListener('input', () => { render(inp.value); wrap.classList.add('open'); });
    inp.addEventListener('blur', () => { setTimeout(() => { wrap.classList.remove('open'); if (!inp.value) { if (sel.value) { sel.value = ''; sel.dispatchEvent(new Event('change', { bubbles: true })); } } else inp.value = label(); }, 120); });
    inp.addEventListener('keydown', (ev) => {
      const items = $$('.combo-opt', list);
      if (ev.key === 'ArrowDown') { hl = Math.min(hl + 1, items.length - 1); ev.preventDefault(); }
      else if (ev.key === 'ArrowUp') { hl = Math.max(hl - 1, 0); ev.preventDefault(); }
      else if (ev.key === 'Enter') { ev.preventDefault(); if (items[Math.max(hl, 0)]) pick(items[Math.max(hl, 0)].dataset.v); return; }
      else if (ev.key === 'Escape') { wrap.classList.remove('open'); return; }
      items.forEach((it, i) => it.classList.toggle('hl', i === hl));
      if (items[hl]) items[hl].scrollIntoView({ block: 'nearest' });
    });
    sel.addEventListener('combo:refresh', () => { inp.value = label(); });
  }
  const initCombos = (root = document) => $$('select[data-search]', root).forEach(initCombo);
  initCombos();

  // Line tables: <tbody data-lines> + <template data-line-tpl> ---------------
  document.addEventListener('click', (e) => {
    const add = e.target.closest('[data-add-line]');
    if (add) {
      const tb = $(add.dataset.addLine);
      const tpl = $(add.dataset.tpl || 'template[data-line-tpl]');
      const idx = Date.now() + Math.floor(Math.random() * 1000);
      const html = tpl.innerHTML.replace(/__i__/g, idx);
      tb.insertAdjacentHTML('beforeend', html);
      const row = tb.lastElementChild;
      initCombos(row);
      const first = row.querySelector('input:not([type=hidden]), select');
      if (first) first.focus();
      tb.dispatchEvent(new Event('lines:changed', { bubbles: true }));
    }
    const rm = e.target.closest('[data-remove-line]');
    if (rm) {
      const tr = rm.closest('tr'); const tb = tr.parentElement; tr.remove();
      tb.dispatchEvent(new Event('lines:changed', { bubbles: true }));
    }
  });

  // Select-all checkboxes ----------------------------------------------------
  document.addEventListener('change', (e) => {
    const a = e.target.closest('[data-check-all]');
    if (a) $$(a.dataset.checkAll).forEach((c) => { if (!c.disabled) { c.checked = a.checked; c.dispatchEvent(new Event('change', { bubbles: true })); } });
  });

  // Auto-submit filters -------------------------------------------------------
  document.addEventListener('change', (e) => {
    if (e.target.matches('[data-autosubmit]')) e.target.form.submit();
  });

  const fmt = (n, d = 2) => (Number(n) || 0).toLocaleString('en-US', { minimumFractionDigits: d, maximumFractionDigits: d });
  async function api(url, opts = {}) {
    const o = Object.assign({ headers: {} }, opts);
    o.headers['X-Requested-With'] = 'XMLHttpRequest';
    o.headers['Accept'] = 'application/json';
    o.headers['X-CSRF-TOKEN'] = csrf();
    const r = await fetch(url, o);
    const j = await r.json().catch(() => ({ ok: false, message: 'Unexpected server response' }));
    return j;
  }
  window.Yelo = { modal, initCombos, fmt, api, $, $$ };
})();
