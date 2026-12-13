<?php
partial('page_head', ['title' => $title, 'crumbs' => ['Purchase orders' => url('purchase-orders'), $po['po_no'] => null]]);
$items = lookup('items');
$row = function ($i, $l) use ($items) { ob_start(); ?>
  <tr data-line><td style="min-width:320px"><select class="input input-sm" name="lines[<?= $i ?>][item_id]" data-search><?= select_options($items, $l['item_id'] ?? '') ?></select></td>
  <td><input class="input input-sm num" type="number" min="1" name="lines[<?= $i ?>][qty]" value="<?= e($l['qty'] ?? '') ?>" data-q style="width:90px"></td>
  <td><input class="input input-sm num" type="number" min="0" step="0.01" name="lines[<?= $i ?>][price]" value="<?= e($l['price'] ?? '') ?>" data-p style="width:120px"></td>
  <td class="num" data-t></td><td><button type="button" class="icon-btn danger" data-remove-line><?= icon('trash') ?></button></td></tr>
<?php return ob_get_clean(); }; ?>
<form method="post" action="<?= e(url('purchase-orders/save')) ?>" class="card" id="po-form"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$po['id'] ?>">
  <div class="card-body"><div class="form-grid">
    <div class="field col-2"><label class="req">Supplier</label><select class="input" name="supplier_id" data-search><?= select_options(lookup('suppliers'), $po['supplier_id']) ?></select></div>
    <div class="field"><label class="req">PO date</label><input class="input" type="date" name="po_date" value="<?= e($po['po_date']) ?>"></div>
    <div class="field"><label>Expected date</label><input class="input" type="date" name="expected_date" value="<?= e($po['expected_date']) ?>"></div>
    <div class="field col-4"><label>Remarks</label><input class="input" name="remarks" value="<?= e($po['remarks']) ?>"></div>
  </div></div>
  <div class="table-wrap"><table class="tbl"><thead><tr><th>Item</th><th class="num">Qty</th><th class="num">Agreed price</th><th class="num">Total</th><th></th></tr></thead>
    <tbody id="lines"><?php foreach ($lines ?: [[]] as $i => $l) echo $row($i, $l); ?></tbody>
    <tfoot><tr><td colspan="3" class="right">Total</td><td class="num" id="tot"></td><td></td></tr></tfoot></table></div>
  <template data-line-tpl><?= $row('__i__', []) ?></template>
  <div class="pad"><button type="button" class="btn btn-sm" data-add-line="#lines"><?= icon('plus') ?>Add line</button></div>
  <div class="sticky-actions"><button class="btn btn-primary"><?= icon('check') ?>Save</button><a class="btn btn-ghost" href="<?= e(url('purchase-orders')) ?>">Cancel</a></div>
</form>
<script>(function(){const f=document.getElementById('po-form');const c=()=>{let t=0;f.querySelectorAll('tr[data-line]').forEach(r=>{const v=(parseFloat(r.querySelector('[data-q]').value)||0)*(parseFloat(r.querySelector('[data-p]').value)||0);t+=v;r.querySelector('[data-t]').textContent=Yelo.fmt(v)});document.getElementById('tot').textContent=Yelo.fmt(t)};f.addEventListener('input',c);f.addEventListener('lines:changed',c);c();})();</script>
