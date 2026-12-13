<?php
partial('page_head', ['title' => $title, 'crumbs' => ['Supplier returns' => url('supplier-returns'), $r['return_no'] => null]]);
$items = lookup('items');
$row = function ($i, $l) use ($items) { ob_start(); ?>
  <tr data-line>
    <td style="min-width:260px"><select class="input input-sm" data-item data-search><?= select_options($items, $l['item_id'] ?? '') ?></select></td>
    <td style="min-width:260px"><select class="input input-sm" name="lines[<?= $i ?>][batch_id]" data-batch><?php if (!empty($l['batch_id'])): ?><option value="<?= (int)$l['batch_id'] ?>" selected><?= e($l['batch_no']) ?></option><?php else: ?><option value="">Pick an item first</option><?php endif; ?></select></td>
    <td><select class="input input-sm" name="lines[<?= $i ?>][condition_status]"><option value="good" <?= ($l['condition_status'] ?? '') === 'good' ? 'selected' : '' ?>>Good</option><option value="damaged" <?= ($l['condition_status'] ?? '') === 'damaged' ? 'selected' : '' ?>>Damaged</option></select></td>
    <td><input class="input input-sm num" type="number" min="1" name="lines[<?= $i ?>][qty]" value="<?= e($l['qty'] ?? '') ?>" style="width:90px"></td>
    <td><button type="button" class="icon-btn danger" data-remove-line><?= icon('trash') ?></button></td>
  </tr>
<?php return ob_get_clean(); }; ?>
<form method="post" action="<?= e(url('supplier-returns/save')) ?>" class="card" id="ret-form"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
  <div class="card-body"><div class="form-grid">
    <div class="field col-2"><label class="req">Supplier</label><select class="input" name="supplier_id" data-search><?= select_options(lookup('suppliers'), $r['supplier_id']) ?></select></div>
    <div class="field"><label class="req">Return date</label><input class="input" type="date" name="return_date" value="<?= e($r['return_date']) ?>"></div>
    <div class="field col-4"><label class="req">Reason</label><input class="input" name="reason" value="<?= e($r['reason']) ?>" maxlength="255"></div>
  </div></div>
  <div class="table-wrap"><table class="tbl"><thead><tr><th>Item</th><th>Batch (warehouse stock)</th><th>Condition</th><th class="num">Qty</th><th></th></tr></thead>
    <tbody id="lines"><?php foreach ($lines ?: [[]] as $i => $l) echo $row($i, $l); ?></tbody></table></div>
  <template data-line-tpl><?= $row('__i__', []) ?></template>
  <div class="pad"><button type="button" class="btn btn-sm" data-add-line="#lines"><?= icon('plus') ?>Add line</button></div>
  <div class="sticky-actions"><button class="btn btn-primary"><?= icon('check') ?>Save draft</button><a class="btn btn-ghost" href="<?= e(url('supplier-returns')) ?>">Cancel</a></div>
</form>
<script>
document.getElementById('ret-form').addEventListener('change', async (e) => {
  if (!e.target.matches('[data-item]')) return;
  const tr = e.target.closest('tr'), sel = tr.querySelector('[data-batch]');
  sel.innerHTML = '<option>Loading…</option>';
  const j = await Yelo.api('<?= url('api/batches') ?>&route_id=0&item_id=' + e.target.value);
  sel.innerHTML = (j.batches || []).map(b => `<option value="${b.id}">${b.batch_no} · good ${b.qty_good} · damaged ${b.qty_damaged}</option>`).join('') || '<option value="">No stock in warehouse</option>';
});
</script>
