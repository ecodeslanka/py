<?php
partial('page_head', ['title' => $title, 'crumbs' => ['Sales orders' => url('sales-orders'), $o['order_no'] => null]]);
$items = lookup('items'); $samples = lookup('samples');
$row = function ($i, $l) use ($items, $samples) { ob_start(); ?>
  <tr data-line>
    <td><input class="input input-sm num" type="number" min="1" name="lines[<?= $i ?>][list_no]" value="<?= e($l['list_no'] ?? '') ?>" style="width:64px"></td>
    <td style="min-width:280px"><select class="input input-sm" name="lines[<?= $i ?>][item_id]" data-search><?= select_options($items, $l['item_id'] ?? '') ?></select></td>
    <td><input class="input input-sm num" type="number" min="1" name="lines[<?= $i ?>][qty]" value="<?= e($l['qty'] ?? '') ?>" style="width:80px" data-q></td>
    <td><input class="input input-sm num" type="number" min="1" name="lines[<?= $i ?>][qty_multiplier]" value="<?= e($l['qty_multiplier'] ?? 1) ?>" style="width:70px" data-m></td>
    <td class="num" data-t></td>
    <td style="min-width:200px"><select class="input input-sm" name="lines[<?= $i ?>][sample_id]"><?= select_options($samples, $l['sample_id'] ?? '', 'id', 'name', true, '— Not a sample —') ?></select></td>
    <td><button type="button" class="icon-btn danger" data-remove-line><?= icon('trash') ?></button></td>
  </tr>
<?php return ob_get_clean(); }; ?>
<form method="post" action="<?= e(url('sales-orders/save')) ?>" class="card" id="so-form"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$o['id'] ?>">
  <div class="card-body"><div class="form-grid">
    <div class="field col-2"><label class="req">Route</label><select class="input" name="route_id" id="so-route" data-search required><?= select_options(lookup('routes'), old('route_id', $o['route_id'])) ?></select></div>
    <div class="field col-2"><label>Customer <span class="muted">(leave blank for a route-level order)</span></label><select class="input" name="customer_id" id="so-cust" data-search><option value="">— Route-level order —</option></select></div>
    <div class="field"><label class="req">Order month</label><input class="input" type="month" name="order_month" value="<?= e(old('order_month', $o['order_month'])) ?>" required></div>
    <div class="field col-3"><label>Remarks</label><input class="input" name="remarks" maxlength="255" value="<?= e(old('remarks', $o['remarks'])) ?>"></div>
  </div></div>
  <div class="table-wrap"><table class="tbl"><thead><tr><th>List no</th><th>Item</th><th class="num">Qty</th><th class="num">× Multiplier</th><th class="num">Total</th><th>For sample</th><th></th></tr></thead>
    <tbody id="so-lines"><?php foreach ($lines ?: [[]] as $i => $l) echo $row($i, $l); ?></tbody>
    <tfoot><tr><th colspan="4" class="right">Total quantity</th><th class="num" id="so-total">0</th><th colspan="2"></th></tr></tfoot></table></div>
  <template data-line-tpl><?= $row('__i__', []) ?></template>
  <div class="pad"><button type="button" class="btn btn-sm" data-add-line="#so-lines"><?= icon('plus') ?>Add line</button></div>
  <div class="sticky-actions"><button class="btn btn-primary"><?= icon('check') ?>Save order</button><a class="btn btn-ghost" href="<?= e(url('sales-orders')) ?>">Cancel</a></div>
</form>
<script>
(() => {
  const f = document.getElementById('so-form'), cust = document.getElementById('so-cust'), sel = <?= json_encode((string)old('customer_id', $o['customer_id'])) ?>;
  const calc = () => { let t = 0; f.querySelectorAll('#so-lines tr').forEach(tr => { const v = (+tr.querySelector('[data-q]').value || 0) * (+tr.querySelector('[data-m]').value || 1); tr.querySelector('[data-t]').textContent = v || ''; t += v; }); document.getElementById('so-total').textContent = t; };
  f.addEventListener('input', calc); f.addEventListener('lines:changed', calc); calc();
  async function loadCust() {
    const r = document.getElementById('so-route').value;
    cust.innerHTML = '<option value="">— Route-level order —</option>';
    if (r) { const j = await Yelo.api('<?= url('api/customers') ?>&route_id=' + r); cust.innerHTML += (j.customers || []).map(c => `<option value="${c.id}" ${String(c.id) === sel ? 'selected' : ''}>${c.name.replace(/</g, '&lt;')}</option>`).join(''); }
    cust.dispatchEvent(new Event('combo:refresh'));
  }
  document.getElementById('so-route').addEventListener('change', loadCust); loadCust();
})();
</script>
