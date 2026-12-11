<?php $inv = $invoice; $isRent = $inv['invoice_type'] === 'RO'; $isTailoring = in_array($inv['invoice_type'], InvoiceService::TAILORING_TYPES, true); ?>
<div class="page-head">
  <div><h1>Edit <?= e($inv['invoice_no']) ?></h1><div class="sub">Change dates, discount, notes and measurements. To change items or quantities, cancel and re-create the invoice.</div></div>
  <div class="actions"><a class="btn" href="<?= url('invoices/view', ['id' => $inv['id']]) ?>"><?= icon('chevron-left') ?>Back</a></div>
</div>
<form method="post" action="<?= url('invoices/update') ?>">
  <?= csrf_field() ?><input type="hidden" name="id" value="<?= $inv['id'] ?>"><input type="hidden" name="customer_id" value="<?= (int)$inv['customer_id'] ?>">
  <div class="card"><div class="card-head"><h2>Invoice details</h2></div><div class="card-body"><div class="form-grid">
    <div class="field col-3"><label>Invoice date</label><input type="date" name="invoice_date" value="<?= e($inv['invoice_date']) ?>" required></div>
    <?php if ($isTailoring): ?>
      <div class="field col-3"><label>Delivery date</label><input type="date" name="delivery_date" value="<?= e($inv['delivery_date']) ?>"></div>
    <?php endif; ?>
    <?php if ($isTailoring || $isRent): ?>
      <div class="field col-3"><label>Fit-on date</label><input type="date" name="fitting_date" value="<?= e($inv['fitting_date']) ?>"></div>
    <?php endif; ?>
    <?php if ($isRent): ?>
      <input type="hidden" name="rent_date" value="<?= e($inv['rent_date']) ?>"><input type="hidden" name="return_date" value="<?= e($inv['return_date']) ?>">
    <?php endif; ?>
    <div class="field col-3"><label>Salesperson</label><select name="salesperson_id"><option value="">-</option><?php foreach ($staff as $s): ?><option value="<?= $s['id'] ?>"<?= selected($s['id'], $inv['salesperson_id']) ?>><?= e($s['name']) ?></option><?php endforeach; ?></select></div>
    <div class="field col-3"><label>Discount type</label><select name="discount_type"><option value="fixed"<?= selected('fixed', $inv['discount_type']) ?>>Amount</option><option value="percent"<?= selected('percent', $inv['discount_type']) ?>>Percent %</option></select></div>
    <div class="field col-3"><label>Discount value</label><input type="number" step="0.01" min="0" name="discount_value" value="<?= e($inv['discount_value']) ?>"></div>
    <div class="field col-6"><label>Notes (printed)</label><textarea name="notes"><?= e($inv['notes']) ?></textarea></div>
    <div class="field col-6"><label>Staff notes (internal)</label><textarea name="staff_notes"><?= e($inv['staff_notes']) ?></textarea></div>
  </div></div></div>
  <?php foreach ($items as $it): ?>
    <div class="card"><div class="card-head"><h3><?= e($it['description']) ?></h3><span class="muted small"><?= qty($it['qty']) ?> &times; <?= money($it['unit_price']) ?></span></div><div class="card-body">
      <div class="form-grid">
        <?php if (!$isRent): ?><div class="field col-3"><label>Item due date</label><input type="date" name="items[<?= $it['id'] ?>][item_date]" value="<?= e($it['item_date']) ?>"></div><?php endif; ?>
        <div class="field col-9"><label>Item notes</label><input name="items[<?= $it['id'] ?>][notes]" value="<?= e($it['notes']) ?>"></div>
      </div>
      <?php if ($isTailoring): ?>
        <?php $names = array_column($it['measurements'], 'value', 'name');
          $tpl = $it['ref_id'] ? array_filter(array_map('trim', preg_split('/\R|,/', (string)DB::value('SELECT measurements FROM tailoring_items WHERE id = ?', [$it['ref_id']])))) : [];
          foreach ($tpl as $t) { $names += [$t => '']; } ?>
        <div class="meas-grid">
          <?php foreach ($names as $n => $v): ?><div><label><?= e($n) ?></label><input class="input input-sm" name="items[<?= $it['id'] ?>][m][<?= e($n) ?>]" value="<?= e($v) ?>"></div><?php endforeach; ?>
          <?php if (!$names): ?><span class="muted small">No measurement fields defined for this item.</span><?php endif; ?>
        </div>
      <?php endif; ?>
    </div></div>
  <?php endforeach; ?>
  <div class="form-actions"><a class="btn" href="<?= url('invoices/view', ['id' => $inv['id']]) ?>">Cancel</a><button class="btn btn-primary"><?= icon('check') ?>Save changes</button></div>
</form>
