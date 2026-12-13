<?php
partial('page_head', ['title' => 'Unloading · ' . $s['order_sheet_no'], 'crumbs' => ['Unloading' => url('unloading'), $s['order_sheet_no'] => url('order-sheets/show', ['id' => $s['id']]), 'Entry' => null],
    'actions' => '<a class="btn" target="_blank" href="' . e(url('order-sheets/print', ['id' => $s['id']])) . '">' . icon('printer') . 'Loading sheet</a>']); ?>
<div class="alert alert-info mb"><?= icon('alert') ?> <span>For every item: <b>Unload + Damage + Remaining on route − Route balance = 0</b>. Rows that do not tally are red and saving is blocked. Route balance is the good stock on <?= e($s['route_code']) ?> right now.</span></div>
<form method="post" action="<?= e(url('unloading/save-unload')) ?>" class="card" id="un-form" data-confirm="Save unloading for <?= e($s['order_sheet_no']) ?>?" data-confirm-text="Good stock returns to the warehouse (same batches), damaged stock goes to warehouse damaged." data-tone="info" data-ok="Save unloading"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$s['id'] ?>">
  <div class="pad flex gap wrap"><div class="search-wrap" style="max-width:280px"><?= icon('search') ?><input class="input input-sm" type="search" placeholder="Find item" id="un-find"></div>
    <button type="button" class="btn btn-sm" id="un-all-unload">Unload everything</button><button type="button" class="btn btn-sm" id="un-all-remain">Leave everything on route</button><button type="button" class="btn btn-sm btn-ghost" id="un-clear">Clear</button>
    <span class="grow"></span><span class="small" id="un-sum"></span></div>
  <div class="table-wrap"><table class="tbl" id="un-tbl"><thead><tr><th>Item</th><th class="num">Loading</th><th class="num">Route balance</th><th class="num">Unload (good)</th><th class="num">Damage</th><th class="num">Remaining on route</th><th class="num">Result</th></tr></thead><tbody>
  <?php foreach ($rows as $iid => $r): $b = (int)$r['route_balance_qty']; ?>
    <tr data-row data-bal="<?= $b ?>"><td><b><?= e($r['item_code']) ?></b> <span class="muted"><?= e($r['item_name']) ?></span><?= !$r['id'] ? ' <span class="badge badge-gray" title="Not on this sheet but has stock on the route">extra</span>' : '' ?><input type="hidden" name="rows[<?= (int)$iid ?>][bal]" value="<?= $b ?>"></td>
      <td class="num"><?= qty($r['loading_qty']) ?></td><td class="num strong"><?= qty($b) ?></td>
      <td><input class="input input-sm num" type="number" min="0" name="rows[<?= (int)$iid ?>][u]" value="" style="width:90px" data-u></td>
      <td><input class="input input-sm num" type="number" min="0" name="rows[<?= (int)$iid ?>][d]" value="" style="width:90px" data-d></td>
      <td><input class="input input-sm num" type="number" min="0" name="rows[<?= (int)$iid ?>][r]" value="" style="width:90px" data-r></td>
      <td class="num" data-res></td></tr>
  <?php endforeach; ?>
  <?php if (!$rows) partial('empty', ['cols' => 7, 'text' => 'Nothing on the route.']); ?>
  </tbody><tfoot><tr><th colspan="2" class="right">Totals</th><th class="num" id="t-b"></th><th class="num" id="t-u"></th><th class="num" id="t-d"></th><th class="num" id="t-r"></th><th class="num" id="t-x"></th></tr></tfoot></table></div>
  <div class="sticky-actions"><button class="btn btn-primary" id="un-save"><?= icon('check') ?>Save unloading</button><a class="btn btn-ghost" href="<?= e(url('order-sheets/show', ['id' => $s['id']])) ?>">Cancel</a></div>
</form>
<script>
(() => {
  const rows = Array.from(document.querySelectorAll('[data-row]')), v = (el) => +el.value || 0;
  const calc = () => {
    let t = { b: 0, u: 0, d: 0, r: 0 }, bad = 0;
    rows.forEach(tr => {
      const b = +tr.dataset.bal, u = v(tr.querySelector('[data-u]')), d = v(tr.querySelector('[data-d]')), r = v(tr.querySelector('[data-r]')), x = u + d + r - b;
      t.b += b; t.u += u; t.d += d; t.r += r;
      tr.querySelector('[data-res]').innerHTML = x === 0 ? '<span class="badge badge-green">0 ✓</span>' : `<span class="badge badge-red">${x > 0 ? '+' : ''}${x}</span>`;
      tr.classList.toggle('row-red', x !== 0); if (x !== 0) bad++;
    });
    ['b', 'u', 'd', 'r'].forEach(k => document.getElementById('t-' + k).textContent = t[k]);
    document.getElementById('t-x').innerHTML = bad ? `<span class="text-red strong">${bad} not tallied</span>` : '<span class="text-green strong">All tallied</span>';
    document.getElementById('un-sum').innerHTML = bad ? `<span class="text-red strong">${bad} of ${rows.length} rows do not tally</span>` : `<span class="text-green strong">All ${rows.length} rows tally</span>`;
    document.getElementById('un-save').disabled = bad > 0;
  };
  const fill = (key) => rows.forEach(tr => { tr.querySelectorAll('[data-u],[data-d],[data-r]').forEach(i => i.value = ''); if (key) tr.querySelector('[data-' + key + ']').value = tr.dataset.bal; });
  document.getElementById('un-all-unload').onclick = () => { fill('u'); calc(); };
  document.getElementById('un-all-remain').onclick = () => { fill('r'); calc(); };
  document.getElementById('un-clear').onclick = () => { fill(null); calc(); };
  document.getElementById('un-find').addEventListener('input', (e) => { const q = e.target.value.toLowerCase(); rows.forEach(tr => tr.style.display = !q || tr.cells[0].textContent.toLowerCase().includes(q) ? '' : 'none'); });
  // Enter moves to next field like a spreadsheet
  document.getElementById('un-tbl').addEventListener('keydown', (e) => { if (e.key === 'Enter' && e.target.matches('input')) { e.preventDefault(); const all = Array.from(document.querySelectorAll('#un-tbl input[type=number]')); const n = all[all.indexOf(e.target) + 1]; if (n) n.focus(); } });
  document.getElementById('un-form').addEventListener('input', calc); calc();
})();
</script>
