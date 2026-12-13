<?php
partial('page_head', ['title' => $title, 'crumbs' => ['Samples' => url('samples'), $s['sample_code'] => null]]);
$items = DB::all("SELECT id, CONCAT(item_code,' - ',item_name) name, assortment_price FROM items WHERE deleted_at IS NULL AND is_active=1 ORDER BY item_code");
$opts = function ($sel) use ($items) { $h = '<option value="">— Select —</option>'; foreach ($items as $i) $h .= '<option value="' . (int)$i['id'] . '" data-price="' . e($i['assortment_price']) . '"' . ((string)$sel === (string)$i['id'] ? ' selected' : '') . '>' . e($i['name']) . '</option>'; return $h; };
$row = function ($i, $l) use ($opts) { ob_start(); ?>
  <tr data-line>
    <td style="min-width:300px"><select class="input input-sm" name="lines[<?= $i ?>][item_id]" data-item data-search><?= $opts($l['item_id'] ?? '') ?></select></td>
    <td><input class="input input-sm num" type="number" min="1" name="lines[<?= $i ?>][qty]" value="<?= e($l['qty'] ?? 1) ?>" style="width:80px" data-calc></td>
    <td><input class="input input-sm num" type="number" min="0" step="0.01" name="lines[<?= $i ?>][price]" value="<?= e($l['price'] ?? '') ?>" style="width:110px" data-price data-calc></td>
    <td class="num" data-amount></td>
    <td><button type="button" class="icon-btn danger" data-remove-line><?= icon('trash') ?></button></td>
  </tr>
<?php return ob_get_clean(); }; ?>
<form method="post" action="<?= e(url('samples/save')) ?>" class="card" id="smp-form"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$s['id'] ?>">
  <div class="card-body"><div class="form-grid">
    <div class="field"><label>Code</label><input class="input" value="<?= e($s['sample_code']) ?>" readonly></div>
    <div class="field col-2"><label class="req">Sample name</label><input class="input" name="sample_name" maxlength="200" value="<?= e(old('sample_name', $s['sample_name'])) ?>" required></div>
    <div class="field"><label>Plan</label><select class="input" name="plan_id"><?= select_options(lookup('plans'), old('plan_id', $s['plan_id'])) ?></select></div>
    <div class="field"><label>&nbsp;</label><label class="check"><input type="checkbox" name="is_active" value="1" <?= old('is_active', $s['is_active']) ? 'checked' : '' ?>> Active</label></div>
  </div></div>
  <div class="table-wrap"><table class="tbl"><thead><tr><th>Item</th><th class="num">Qty</th><th class="num">Price</th><th class="num">Amount</th><th></th></tr></thead>
    <tbody id="smp-lines"><?php foreach ($lines ?: [[]] as $i => $l) echo $row($i, $l); ?></tbody>
    <tfoot><tr><th colspan="3" class="right">Sample total</th><th class="num" id="smp-total">0.00</th><th></th></tr></tfoot></table></div>
  <template data-line-tpl><?= $row('__i__', []) ?></template>
  <div class="pad"><button type="button" class="btn btn-sm" data-add-line="#smp-lines"><?= icon('plus') ?>Add item</button></div>
  <div class="sticky-actions"><button class="btn btn-primary"><?= icon('check') ?>Save sample</button><a class="btn btn-ghost" href="<?= e(url('samples')) ?>">Cancel</a></div>
</form>
<script>
(() => {
  const f = document.getElementById('smp-form');
  const calc = () => { let t = 0; f.querySelectorAll('#smp-lines tr').forEach(tr => { const a = (+tr.querySelector('[name$="[qty]"]').value || 0) * (+tr.querySelector('input[data-price]').value || 0); tr.querySelector('[data-amount]').textContent = Yelo.fmt(a); t += a; }); document.getElementById('smp-total').textContent = Yelo.fmt(t); };
  f.addEventListener('input', calc); f.addEventListener('lines:changed', calc);
  f.addEventListener('change', (e) => { if (e.target.matches('[data-item]')) { const o = e.target.selectedOptions[0], p = e.target.closest('tr').querySelector('input[data-price]'); if (o && !+p.value) p.value = o.dataset.price || ''; calc(); } });
  calc();
})();
</script>
