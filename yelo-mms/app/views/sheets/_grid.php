<?php
/** Shared item grid for order sheets. Needs $lines and $gridId; JS reads stock for the chosen route. */
$items = lookup('items');
$row = function ($i, $l) use ($items) { ob_start(); ?>
  <tr data-line>
    <td style="min-width:280px"><select class="input input-sm" name="lines[<?= $i ?>][item_id]" data-item data-search><?= select_options($items, $l['item_id'] ?? '') ?></select></td>
    <td class="num" data-wh>–</td>
    <td class="num muted" data-rb>–</td>
    <td><input class="input input-sm num" type="number" min="0" name="lines[<?= $i ?>][order_qty]" value="<?= e($l['order_qty'] ?? '') ?>" style="width:84px" data-o></td>
    <td><input class="input input-sm num" type="number" min="0" name="lines[<?= $i ?>][sample_qty]" value="<?= e($l['sample_qty'] ?? '') ?>" style="width:84px" data-s></td>
    <td><input class="input input-sm num" type="number" value="<?= e(($l['order_qty'] ?? 0) + ($l['sample_qty'] ?? 0)) ?>" style="width:84px;background:var(--gray-bg)" readonly tabindex="-1" data-l title="Order + sample (calculated)"></td>
    <td data-st></td>
    <td><button type="button" class="icon-btn danger" data-remove-line><?= icon('trash') ?></button></td>
  </tr>
<?php return ob_get_clean(); }; ?>
<div class="table-wrap"><table class="tbl"><thead><tr><th>Item</th><th class="num">Warehouse</th><th class="num">On route</th><th class="num">Order qty</th><th class="num">Sample qty</th><th class="num">Loading qty</th><th></th><th></th></tr></thead>
  <tbody id="<?= e($gridId) ?>"><?php foreach ($lines ?: [[]] as $i => $l) echo $row($i, $l); ?></tbody>
  <tfoot><tr><th colspan="3" class="right">Totals</th><th class="num" data-to>0</th><th class="num" data-ts>0</th><th class="num" data-tl>0</th><th colspan="2" data-tbad></th></tr></tfoot></table></div>
<template data-line-tpl><?= $row('__i__', []) ?></template>
<div class="pad flex gap wrap">
  <button type="button" class="btn btn-sm" data-add-line="#<?= e($gridId) ?>"><?= icon('plus') ?>Add item</button>
  <button type="button" class="btn btn-sm btn-ghost" data-fill-stock><?= icon('layers') ?>Add every item with warehouse stock</button>
  <span class="muted small">Loading = order + sample. Red rows have less stock than the loading quantity and block saving.</span>
</div>
<script>
(() => {
  const tb = document.getElementById(<?= json_encode($gridId) ?>), form = tb.closest('form');
  const mult = () => +(form.dataset.mult || 1);
  let wh = {}, rb = {};
  const calc = () => {
    let to = 0, ts = 0, tl = 0, bad = 0;
    tb.querySelectorAll('tr').forEach(tr => {
      const it = tr.querySelector('[data-item]').value, o = +tr.querySelector('[data-o]').value || 0, s = +tr.querySelector('[data-s]').value || 0, l = o + s;
      tr.querySelector('[data-l]').value = l; to += o; ts += s; tl += l;
      const av = it ? (wh[it] || 0) : null;
      tr.querySelector('[data-wh]').textContent = it ? av : '–';
      tr.querySelector('[data-rb]').textContent = it && form.dataset.route ? (rb[it] || 0) : '–';
      const short = it && l * mult() > av;
      tr.classList.toggle('row-red', !!short); if (short) bad++;
      tr.querySelector('[data-st]').innerHTML = !it || !l ? '' : (short ? '<span class="badge badge-red">Short ' + (l * mult() - av) + '</span>' : '<span class="badge badge-green">OK</span>');
    });
    form.querySelector('[data-to]').textContent = to; form.querySelector('[data-ts]').textContent = ts; form.querySelector('[data-tl]').textContent = tl;
    form.querySelector('[data-tbad]').innerHTML = bad ? `<span class="text-red strong">${bad} row(s) short</span>` : '';
    form.querySelectorAll('[data-save]').forEach(b => b.disabled = bad > 0);
  };
  async function loadStock() {
    const j = await Yelo.api('<?= url('api/stock') ?>&route_id=0'); wh = j.stock || {};
    if (form.dataset.route) { const k = await Yelo.api('<?= url('api/stock') ?>&route_id=' + form.dataset.route); rb = k.stock || {}; } else rb = {};
    calc();
  }
  form.addEventListener('input', calc); form.addEventListener('change', calc); form.addEventListener('lines:changed', calc);
  form.addEventListener('route:changed', loadStock);
  form.querySelector('[data-fill-stock]').addEventListener('click', () => {
    const have = new Set(Array.from(tb.querySelectorAll('[data-item]')).map(s => s.value).filter(Boolean));
    tb.querySelectorAll('tr').forEach(tr => { if (!tr.querySelector('[data-item]').value) tr.remove(); });
    const tpl = form.querySelector('template[data-line-tpl]').innerHTML;
    Object.keys(wh).filter(id => wh[id] > 0 && !have.has(id)).forEach((id, n) => {
      tb.insertAdjacentHTML('beforeend', tpl.replace(/__i__/g, 'f' + Date.now() + n));
      const sel = tb.lastElementChild.querySelector('[data-item]'); sel.value = id;
    });
    Yelo.initCombos(tb); calc();
  });
  loadStock();
})();
</script>
