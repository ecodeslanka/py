<?php
partial('page_head', ['title' => 'New stock adjustment', 'crumbs' => ['Adjustments' => url('adjustments'), 'New' => null]]);
$items = lookup('items');
$types = AdjustmentsController::TYPES;
$row = function ($i) use ($items, $types) { ob_start(); ?>
  <tr data-line>
    <td style="min-width:260px"><select class="input input-sm" data-item data-search><?= select_options($items, '') ?></select></td>
    <td style="min-width:280px"><select class="input input-sm" name="lines[<?= $i ?>][batch_id]" data-batch><option value="">Pick an item first</option></select></td>
    <td><select class="input input-sm" name="lines[<?= $i ?>][adj_type]"><?php foreach ($types as $k => $v): ?><option value="<?= e($k) ?>"><?= e($v) ?></option><?php endforeach; ?></select></td>
    <td><input class="input input-sm num" type="number" min="1" name="lines[<?= $i ?>][qty]" style="width:90px"></td>
    <td><button type="button" class="icon-btn danger" data-remove-line><?= icon('trash') ?></button></td>
  </tr>
<?php return ob_get_clean(); }; ?>
<form method="post" action="<?= e(url('adjustments/save')) ?>" class="card" id="adj-form" data-confirm="Post this stock adjustment?" data-confirm-text="Stock changes at once and is written to the item in/out log." data-tone="info" data-ok="Post adjustment"><?= csrf_field() ?>
  <div class="card-body"><div class="form-grid">
    <div class="field"><label class="req">Date</label><input class="input" type="date" name="adj_date" value="<?= e(old('adj_date', today())) ?>"></div>
    <div class="field"><label class="req">Place</label><select class="input" name="route_id" id="adj-route"><option value="0">Warehouse</option><?= select_options(lookup('routes'), old('route_id'), 'id', 'name', false) ?></select></div>
    <div class="field col-2"><label class="req">Reason</label><input class="input" name="reason" maxlength="255" value="<?= e(old('reason')) ?>" placeholder="e.g. Stock count difference"></div>
    <div class="field"><label class="req">Reference</label><input class="input" name="reference" maxlength="100" value="<?= e(old('reference')) ?>" placeholder="Count sheet no."></div>
  </div></div>
  <div class="table-wrap"><table class="tbl"><thead><tr><th>Item</th><th>Batch (stock at this place)</th><th>Adjustment</th><th class="num">Qty</th><th></th></tr></thead>
    <tbody id="adj-lines"><?= $row(0) ?></tbody></table></div>
  <template data-line-tpl><?= $row('__i__') ?></template>
  <div class="pad"><button type="button" class="btn btn-sm" data-add-line="#adj-lines"><?= icon('plus') ?>Add line</button></div>
  <div class="sticky-actions"><button class="btn btn-primary"><?= icon('check') ?>Post adjustment</button><a class="btn btn-ghost" href="<?= e(url('adjustments')) ?>">Cancel</a></div>
</form>
<script>
(() => {
  const f = document.getElementById('adj-form');
  async function load(tr) {
    const it = tr.querySelector('[data-item]').value, sel = tr.querySelector('[data-batch]');
    if (!it) return;
    sel.innerHTML = '<option>Loading…</option>';
    const route = document.getElementById('adj-route').value;
    // Show batches at this place; for "add" also offer every open batch of the item
    const j = await Yelo.api('<?= url('api/batches') ?>&all=1&route_id=' + route + '&item_id=' + it);
    sel.innerHTML = (j.batches || []).map(b => `<option value="${b.id}">${b.batch_no} · good ${b.qty_good ?? 0} · damaged ${b.qty_damaged ?? 0}</option>`).join('') || '<option value="">No batch for this item</option>';
  }
  f.addEventListener('change', (e) => {
    if (e.target.matches('[data-item]')) load(e.target.closest('tr'));
    if (e.target.id === 'adj-route') f.querySelectorAll('tbody tr').forEach(load);
  });
})();
</script>
