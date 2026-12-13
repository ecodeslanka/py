<?php
partial('page_head', ['title' => $title, 'crumbs' => ['Order sheets' => url('order-sheets'), $s['order_sheet_no'] => null]]); ?>
<form method="post" action="<?= e(url('order-sheets/save')) ?>" class="card" id="os-form" data-route="<?= (int)old('route_id', $s['route_id']) ?: '' ?>"><?= csrf_field() ?>
  <input type="hidden" name="id" value="<?= (int)$s['id'] ?>"><input type="hidden" name="sales_order_id" value="<?= (int)$s['sales_order_id'] ?: '' ?>">
  <div class="card-body"><div class="form-grid">
    <div class="field col-2"><label class="req">Route</label><select class="input" name="route_id" id="os-route" data-search required><?= select_options(lookup('routes'), old('route_id', $s['route_id'])) ?></select></div>
    <div class="field"><label class="req">Month</label><input class="input" type="month" name="order_month" id="os-month" value="<?= e(old('order_month', $s['order_month'])) ?>" required></div>
    <div class="field"><label>&nbsp;</label><button type="button" class="btn btn-primary" id="os-load" title="Fill the grid from this route's sales orders for the month"><?= icon('download') ?>Load items</button></div>
    <div class="field col-full"><label>Remarks</label><input class="input" name="remarks" id="os-remarks" maxlength="255" value="<?= e(old('remarks', $s['remarks'])) ?>"></div>
    <div class="col-full small muted" id="os-load-info">Choose the route and month, then <b>Load items</b>: order qty comes from the customers' sales orders, sample qty from sample orders. Loading qty = order + sample and is taken out of warehouse stock when the sheet is processed. You can still add, change or remove lines.</div>
  </div></div>
  <?php $gridId = 'os-lines'; include __DIR__ . '/_grid.php'; ?>
  <div class="sticky-actions"><button class="btn btn-primary" data-save><?= icon('check') ?>Save order sheet</button><a class="btn btn-ghost" href="<?= e(url('order-sheets')) ?>">Cancel</a></div>
</form>
<script>
document.getElementById('os-load').addEventListener('click', async () => {
  const f = document.getElementById('os-form'), route = document.getElementById('os-route').value, month = document.getElementById('os-month').value, info = document.getElementById('os-load-info');
  if (!route || !month) { info.innerHTML = '<span class="text-red strong">Choose the route and month first.</span>'; return; }
  const j = await Yelo.api(<?= json_encode(url('api/route-orders')) ?> + '&route_id=' + route + '&month=' + month);
  if (!j.ok) { info.innerHTML = '<span class="text-red strong"></span>'; info.firstChild.textContent = j.message || 'Could not load.'; return; }
  const myId = +f.querySelector('input[name=id]').value;
  if (j.sheet && +j.sheet.id !== myId) { info.innerHTML = '<span class="text-red strong"></span>'; info.firstChild.textContent = 'Order sheet ' + j.sheet.order_sheet_no + ' already exists for this route and month.'; return; }
  if (!j.lines.length) { info.innerHTML = '<span class="text-red strong">No sales orders for this route and month. Add the lines by hand, or enter the sales orders first.</span>'; return; }
  const tb = document.getElementById('os-lines'), have = Array.from(tb.querySelectorAll('[data-item]')).some(x => x.value);
  if (have && !await Yelo.modal({ title: 'Replace the lines?', text: 'The grid already has items. Loading replaces them with the sales order quantities.', okText: 'Replace', danger: false })) return;
  tb.innerHTML = '';
  const tpl = f.querySelector('template[data-line-tpl]').innerHTML;
  j.lines.forEach((l, n) => {
    tb.insertAdjacentHTML('beforeend', tpl.replace(/__i__/g, 'L' + Date.now() + n));
    const tr = tb.lastElementChild;
    tr.querySelector('[data-item]').value = l.item_id; tr.querySelector('[data-o]').value = +l.order_qty || ''; tr.querySelector('[data-s]').value = +l.sample_qty || '';
  });
  Yelo.initCombos(tb);
  const rm = document.getElementById('os-remarks'); if (!rm.value) rm.value = ('From ' + j.orders.map(o => o.order_no).join(', ')).slice(0, 255);
  info.innerHTML = '<span class="text-green strong"></span>'; info.firstChild.textContent = j.lines.length + ' item(s) loaded from ' + j.orders.length + ' sales order(s). Check the stock column before saving.';
  f.dispatchEvent(new Event('route:changed'));
});
document.getElementById('os-route').addEventListener('change', (e) => { const f = document.getElementById('os-form'); f.dataset.route = e.target.value; f.dispatchEvent(new Event('route:changed')); });
</script>
