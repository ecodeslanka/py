<?php $row = function ($i, $it) { ob_start(); ?>
<tr class="row-item"><td><input type="hidden" name="items[<?= $i ?>][service_id]" value="<?= (int) ($it['service_id'] ?? 0) ?>" data-svc><input name="items[<?= $i ?>][name]" value="<?= e($it['name'] ?? '') ?>" required data-name></td>
  <td><input type="number" min="1" step="1" name="items[<?= $i ?>][qty]" value="<?= (int) ($it['qty'] ?? 1) ?>" data-qty></td>
  <td><input type="number" min="0" step="0.01" name="items[<?= $i ?>][price]" value="<?= e((float) ($it['price'] ?? 0)) ?>" data-price></td>
  <td class="right nowrap" data-line-total>0.00</td><td><button type="button" class="btn btn-sm btn-icon" data-remove-row aria-label="Remove"><?= icon('trash') ?></button></td></tr>
<?php return ob_get_clean(); }; ?>
<div class="page-head"><div><h1><?= icon('receipt') ?> Package & bill</h1><div class="muted"><?= e($b['reference']) ?> · <?= e($b['customer_name'] ?? '') ?> · <?= e(nice_dt($b['start_at'])) ?></div></div>
  <a class="btn" href="<?= url('/app/bookings/' . $b['id']) ?>">Back to booking</a></div>
<form method="post" id="bill-form" data-tax="<?= e($taxPct) ?>" data-paid="<?= e((float) $b['amount_paid']) ?>"><?= csrf_field() ?>
<script type="application/json" id="pkg-data"><?= $pickerJson ?></script>
<?php if ($packages): ?>
<div class="card"><div class="card-head"><h3><?= icon('package') ?> Package</h3><span class="small muted">Choosing a package replaces the current package line and keeps your extras.</span></div>
  <div class="pkg-grid">
    <?php foreach ($packages as $p): ?><label class="pkg-card" style="cursor:pointer;margin:0"><span class="flex between"><strong><?= e($p['name']) ?></strong><input type="radio" name="pkg_pick" value="<?= $p['id'] ?>" <?= checked($current === (int) $p['id']) ?> data-pkg-pick></span>
      <span class="price"><?= money((float) $p['price'] - (float) $p['discount']) ?></span>
      <span class="small muted"><?= $p['coverage_hours'] !== null ? e((float) $p['coverage_hours']) . ' h coverage' : (int) $p['duration_min'] . ' min' ?></span></label><?php endforeach; ?>
  </div>
  <div id="addon-box" class="mt" hidden><h4>Add-ons for this package</h4><div class="flex" id="addon-buttons"></div></div>
</div>
<?php endif; ?>
<div class="card"><div class="card-head"><h3><?= icon('list') ?> Bill lines</h3>
  <div class="flex"><?php if ($services): ?><select id="svc-add" style="margin:0;min-width:180px"><option value="">+ Add service…</option><?php foreach ($services as $s): ?><option value="<?= $s['id'] ?>" data-name="<?= e($s['name']) ?>" data-price="<?= e((float) $s['price'] - (float) $s['discount']) ?>"><?= e($s['name']) ?> (<?= money((float) $s['price'] - (float) $s['discount']) ?>)</option><?php endforeach; ?></select><?php endif; ?>
    <button type="button" class="btn btn-sm" data-add-row="bill-items"><?= icon('plus') ?> Custom line</button></div></div>
  <div class="rows-editor" id="bill-items"><table class="table"><thead><tr><th>Item</th><th style="width:90px">Qty</th><th style="width:150px">Unit price</th><th style="width:130px" class="right">Total</th><th style="width:50px"></th></tr></thead>
    <tbody class="rows"><?php foreach ($items as $i => $it) echo $row($i, $it); ?></tbody></table>
    <template><?= $row('__i__', ['qty' => 1, 'price' => 0]) ?></template></div>
  <div class="grid grid-2 mt" style="align-items:end">
    <div class="form-grid"><label>Discount<input type="number" step="0.01" min="0" name="discount" value="<?= e((float) $b['discount']) ?>" data-discount></label>
      <label>Travel fee<input type="number" step="0.01" min="0" name="travel_fee" value="<?= e((float) $b['travel_fee']) ?>" data-travel></label></div>
    <div class="summary-box totals" style="max-width:none">
      <div><span>Subtotal</span><span id="b-sub">0.00</span></div>
      <?php if ($taxPct > 0): ?><div><span>Tax (<?= e($taxPct) ?>%)</span><span id="b-tax">0.00</span></div><?php endif; ?>
      <div class="grand"><span>Total</span><span id="b-total">0.00</span></div>
      <div class="small muted"><span>Paid so far</span><span><?= money($b['amount_paid']) ?></span></div>
      <div><span>Balance after change</span><strong id="b-balance">0.00</strong></div>
    </div></div>
</div>
<div class="form-actions"><button class="btn btn-primary btn-lg"><?= icon('check') ?> Save bill</button><a class="btn btn-lg" href="<?= url('/app/bookings/' . $b['id']) ?>">Cancel</a></div>
</form>
