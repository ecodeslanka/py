/* Yelo MMS - small, dependency-free UI helpers */
(function () {
  'use strict';
  const $ = (s, r = document) => r.querySelector(s);
  const $$ = (s, r = document) => Array.from(r.querySelectorAll(s));
  const csrf = () => ($('meta[name="csrf-token"]') || {}).content || ($('input[name="_csrf"]') || {}).value || '';

  // Sidebar ---------------------------------------------------------------
  // app.js loads in <head> so page scripts can use window.Yelo straight away;
  // anything that needs the page itself waits for DOMContentLoaded.
  const ready = (fn) => (document.readyState === 'loading' ? document.addEventListener('DOMContentLoaded', fn) : fn());
  ready(() => { if (localStorage.getItem('yelo.side') === 'collapsed' && window.innerWidth >= 1024) document.body.classList.add('side-collapsed'); });
  document.addEventListener('click', (e) => {
    const t = e.target.closest('[data-toggle-sidebar]');
    if (t) {
      const body = document.body;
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
  // Select2 dropdowns -------------------------------------------------------
  // Every select.input becomes a Select2 box (same look everywhere). Lists marked data-search,
  // or longer than 8 options, get a search field. Add data-native to keep a plain select.
  const jq = window.jQuery;
  function initCombo(sel) {
    if (!jq || !jq.fn.select2 || sel.dataset.comboReady || sel.multiple || sel.closest('template')) return;
    sel.dataset.comboReady = '1';
    const $s = jq(sel);
    const modal = sel.closest('.modal');
    $s.select2({
      width: '100%',
      placeholder: sel.dataset.placeholder || (sel.options[0] && sel.options[0].value === '' ? sel.options[0].text : ''),
      allowClear: false,
      minimumResultsForSearch: sel.hasAttribute('data-search') ? 0 : 8,
      dropdownParent: modal ? jq(modal) : jq(document.body),
      language: { noResults: () => 'No match', searching: () => 'Searching…' },
    });
    const box = $s.next('.select2');
    if (sel.classList.contains('input-sm')) box.addClass('select2-sm');
    if (sel.disabled) box.addClass('select2-disabled');
    // Select2 fires jQuery events only; send a real "change" so page scripts (and data-autosubmit) see it.
    $s.on('select2:select select2:clear', () => sel.dispatchEvent(new Event('change', { bubbles: true })));
    // Focus the search box when opened, and keep keyboard flow (Enter opens the next list).
    $s.on('select2:open', () => { const f = document.querySelector('.select2-container--open .select2-search__field'); if (f) f.focus(); });
    // Options replaced by a script (e.g. customers for a route): redraw the box.
    new MutationObserver(() => $s.trigger('change.select2')).observe(sel, { childList: true });
    sel.addEventListener('combo:refresh', () => $s.trigger('change.select2'));
  }
  const initCombos = (root = document) => $$('select.input:not([data-native]), select[data-search]', root).forEach(initCombo);
  ready(() => initCombos());
  // A script that sets select.value directly can call Yelo.setValue(sel, v) to redraw the box.
  const setValue = (sel, v) => { sel.value = v; if (jq && sel.dataset.comboReady) jq(sel).trigger('change.select2'); };

  // Table columns follow their heading -------------------------------------
  // A cell with no alignment of its own takes the heading's (num / right / center), so numbers,
  // inputs and totals always line up under the heading. Rows added later are aligned too.
  const ALIGN = ['num', 'right', 'center'];
  function alignTable(t) {
    const hr = t.tHead && t.tHead.rows[t.tHead.rows.length - 1];
    if (!hr) return;
    const cols = [];
    for (const th of hr.cells) { const a = ALIGN.find((c) => th.classList.contains(c)) || ''; for (let k = 0; k < th.colSpan; k++) cols.push(a); }
    const rows = [...t.tBodies].flatMap((b) => [...b.rows]).concat(t.tFoot ? [...t.tFoot.rows] : []);
    rows.forEach((tr) => {
      let c = 0;
      for (const td of tr.cells) {
        if (td.colSpan === 1 && cols[c] && !ALIGN.some((x) => td.classList.contains(x)) && !td.classList.contains('left')) td.classList.add(cols[c]);
        c += td.colSpan;
      }
    });
  }
  const alignTables = (root = document) => $$('table.tbl', root).forEach((t) => {
    alignTable(t);
    if (!t.dataset.alignWatch) { t.dataset.alignWatch = '1'; [...t.tBodies].forEach((b) => new MutationObserver(() => alignTable(t)).observe(b, { childList: true })); }
  });
  ready(() => alignTables());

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
  window.Yelo = { modal, initCombos, alignTables, setValue, fmt, api, $, $$ };
})();
