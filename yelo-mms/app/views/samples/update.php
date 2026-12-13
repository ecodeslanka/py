<?php
$a = '<a class="btn" href="' . e(url('assigned-samples')) . '">' . icon('list') . 'All assigned samples</a>';
partial('page_head', ['title' => 'Update samples', 'crumbs' => ['Samples' => url('samples'), 'Update' => null], 'actions' => $a]); ?>
<div class="card mb"><div class="card-body"><div class="form-grid">
  <div class="field col-3"><label class="req">Customer</label>
    <select class="input" id="upd-cust" data-search><option value="">— Select customer —</option><?php foreach ($customers as $cu): ?><option value="<?= (int)$cu['id'] ?>"<?= $c && (int)$c['id'] === (int)$cu['id'] ? ' selected' : '' ?>><?= e($cu['name']) ?><?= $cu['n'] ? '  · ' . (int)$cu['n'] . ' sample(s)' : '' ?></option><?php endforeach; ?></select>
  </div>
</div></div></div>
<div id="upd-lists"><?php view('samples/_update_lists', ['rows' => $rows, 'c' => $c], null); ?></div>
<script>
(() => {
  const box = document.getElementById('upd-lists'), sel = document.getElementById('upd-cust');
  const base = <?= json_encode(url('assigned-samples/update')) ?>;
  const load = async (id) => {
    if (!id) { box.innerHTML = ''; return; }
    box.style.opacity = .5;
    const j = await Yelo.api(base + '&customer_id=' + id);
    box.style.opacity = 1;
    box.innerHTML = j.ok ? j.html : '<div class="alert alert-error"><span>' + (j.message || 'Could not load') + '</span></div>';
    Yelo.alignTables(box);
    history.replaceState(null, '', base + '&customer_id=' + id);
  };
  sel.addEventListener('change', () => load(sel.value));
  const toast = (msg, ok = true) => {
    const d = document.createElement('div'); d.className = 'alert ' + (ok ? 'alert-success' : 'alert-error'); d.style.cssText = 'position:fixed;right:20px;bottom:20px;z-index:99;max-width:420px';
    d.innerHTML = '<span></span>'; d.firstChild.textContent = msg; document.body.appendChild(d); setTimeout(() => d.remove(), 4000);
  };
  const post = async (url, data) => {
    const fd = new FormData(); Object.entries(data).forEach(([k, v]) => fd.append(k, v));
    return Yelo.api(url, { method: 'POST', body: fd });
  };
  box.addEventListener('click', async (e) => {
    const seg = e.target.closest('.seg[data-act]');
    if (seg && !seg.disabled) {
      // Old method: one column is active per row; only its control can be edited.
      const tr = seg.closest('tr');
      tr.querySelectorAll('.seg').forEach(b => b.classList.toggle('active', b === seg));
      tr.querySelectorAll('[data-for]').forEach(x => { x.hidden = x.dataset.for !== seg.dataset.act; });
      tr.querySelector('[data-hint]').hidden = true;
      const f = tr.querySelector('[data-for="' + seg.dataset.act + '"]'); if (f) f.focus();
      return;
    }
    const up = e.target.closest('[data-upd]');
    if (up && !up.disabled) {
      const tr = up.closest('tr'), act = tr.querySelector('.seg.active');
      if (!act) { toast('Click SO, SR, SH or Reason first.', false); return; }
      const status = act.dataset.act, ctl = tr.querySelector('[data-for="' + status + '"]');
      let status2 = ctl.value.trim();
      if (status === 'Reason' && !status2) { toast('Please select a reason.', false); ctl.focus(); return; }
      if (status === 'SH' && !status2) status2 = '5(no) Members';
      const date = tr.querySelector('.upd-date').value;
      if (!date) { toast('Please select an update date.', false); return; }
      up.disabled = true;
      const j = await post(<?= json_encode(url('assigned-samples/update-status')) ?>, { id: tr.dataset.id, status, status2, update_date: date });
      up.disabled = false;
      toast(j.message || (j.ok ? 'Updated.' : 'Could not update.'), !!j.ok);
      if (j.ok) load(sel.value);
      return;
    }
    const rev = e.target.closest('[data-rev]');
    if (rev && !rev.disabled) {
      const tr = rev.closest('tr');
      const res = await Yelo.modal({ title: 'Reverse the last status change?', text: 'The sample goes back to its previous status.', okText: 'Reverse', reason: true });
      if (!res) return;
      const j = await post(<?= json_encode(url('assigned-samples/reverse-status')) ?>, { id: tr.dataset.id, reason: res.reason });
      toast(j.message || (j.ok ? 'Reversed.' : 'Could not reverse.'), !!j.ok);
      if (j.ok) load(sel.value);
    }
  });
})();
</script>
