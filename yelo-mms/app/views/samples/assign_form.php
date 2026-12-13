<?php
partial('page_head', ['title' => 'Assign sample to customer', 'crumbs' => ['Assigned samples' => url('assigned-samples'), 'Assign' => null]]); ?>
<form method="post" action="<?= e(url('assigned-samples/save')) ?>" class="card" id="as-form"><?= csrf_field() ?>
  <div class="card-body">
    <div class="form-grid">
      <div class="field col-2"><label class="req">Route</label><select class="input" name="route_id" id="as-route" data-search required><?= select_options(lookup('routes'), old('route_id', input('route_id'))) ?></select></div>
      <div class="field col-2"><label class="req">Customer</label><select class="input" name="customer_id" id="as-cust" data-search required><option value="">Choose a route first</option></select></div>
      <div class="field col-2"><label class="req">Sample</label><select class="input" name="sample_id" id="as-sample" data-search required><?= select_options(lookup('samples'), old('sample_id', input('sample_id'))) ?></select></div>
      <div class="field"><label>Sales rep</label><select class="input" name="representative_id" id="as-rep"><?= select_options(lookup('reps'), old('representative_id')) ?></select></div>
      <div class="field"><label>Driver</label><select class="input" name="driver_id" id="as-drv"><?= select_options(lookup('drivers'), old('driver_id')) ?></select></div>
      <div class="field"><label class="req">Date</label><input class="input" type="date" name="assigned_date" value="<?= e(old('assigned_date', today())) ?>" required></div>
    </div>
  </div>
  <div class="card-head"><h3>Sample items and route stock</h3><span class="muted small" id="as-msg">Choose a route and a sample to check stock.</span></div>
  <div class="table-wrap"><table class="tbl"><thead><tr><th>Item</th><th class="num">Qty needed</th><th class="num">On route now</th><th class="num">Price</th><th></th></tr></thead><tbody id="as-items"><?php partial('empty', ['cols' => 5, 'text' => 'No sample chosen.']); ?></tbody></table></div>
  <div class="sticky-actions">
    <button class="btn btn-primary" id="as-save"><?= icon('check') ?>Assign sample</button>
    <button class="btn" name="again" value="1" id="as-save2">Assign and add another</button>
    <a class="btn btn-ghost" href="<?= e(url('assigned-samples')) ?>">Cancel</a>
  </div>
</form>
<script>
(() => {
  const $ = (s) => document.getElementById(s);
  const oldCust = <?= json_encode((string)old('customer_id')) ?>;
  async function loadCustomers() {
    const r = $('as-route').value, sel = $('as-cust');
    sel.innerHTML = '<option value="">' + (r ? 'Loading…' : 'Choose a route first') + '</option>';
    if (!r) return sel.dispatchEvent(new Event('combo:refresh'));
    const j = await Yelo.api('<?= url('api/customers') ?>&route_id=' + r);
    sel.innerHTML = '<option value="">— Select —</option>' + (j.customers || []).map(c => `<option value="${c.id}" ${String(c.id) === oldCust ? 'selected' : ''}>${c.name.replace(/</g, '&lt;')}</option>`).join('');
    sel.dispatchEvent(new Event('combo:refresh'));
  }
  async function loadItems() {
    const r = $('as-route').value, s = $('as-sample').value, tb = $('as-items');
    if (!r || !s) return;
    const j = await Yelo.api('<?= url('api/sample-items') ?>&route_id=' + r + '&sample_id=' + s);
    let short = 0;
    tb.innerHTML = (j.items || []).map(i => { const bad = +i.available < +i.qty; if (bad) short++; return `<tr class="${bad ? 'row-red' : 'row-ok'}"><td>${i.item_code} <span class="muted">${i.item_name}</span></td><td class="num">${i.qty}</td><td class="num ${bad ? 'text-red strong' : ''}">${i.available}</td><td class="num">${Yelo.fmt(i.price)}</td><td>${bad ? '<span class="badge badge-red">Short ' + (i.qty - i.available) + '</span>' : '<span class="badge badge-green">OK</span>'}</td></tr>`; }).join('');
    $('as-msg').innerHTML = short ? `<span class="text-red strong">${short} item(s) short on this route. Load them with an order sheet first.</span>` : '<span class="text-green">All items are on the route.</span>';
    $('as-save').disabled = $('as-save2').disabled = !!short;
    if (j.route) {
      if (j.route.default_rep_id && !$('as-rep').value) Yelo.setValue($('as-rep'), j.route.default_rep_id);
      if (j.route.default_driver_id && !$('as-drv').value) Yelo.setValue($('as-drv'), j.route.default_driver_id);
    }
  }
  $('as-route').addEventListener('change', () => { loadCustomers(); loadItems(); });
  $('as-sample').addEventListener('change', loadItems);
  if ($('as-route').value) { loadCustomers(); loadItems(); }
})();
</script>
