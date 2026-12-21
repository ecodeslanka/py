<?php
/**
 * Invoice builder shared by New Invoice and Edit Invoice.
 * Expects: $mode ('create'|'edit'), $type, $catalog, $workers, $staff, $customer, and for create: $parent,
 * $branches, $branchId; for edit: $invoice, $items, $materials, $payments, $settled.
 */
$edit = $mode === 'edit';
$inv = $edit ? $invoice : null;
$isTailoring = in_array($type, InvoiceService::TAILORING_TYPES, true);
$isRent = $type === 'RO';
$simple = !$isTailoring && !$isRent;
$canPay = !$edit && can('orders.payment');
$val = fn(string $k, $default = '') => $edit ? (string)($inv[$k] ?? '') : $default;

$prefill = [];
$prefillMats = [];
if ($edit) {
    $catNames = array_column($catalog['tailoring'], 'name', 'id');
    foreach ($items as $it) {
        $prefill[] = [
            'item_id' => (int)$it['id'], 'ref_id' => $it['ref_id'] ? (int)$it['ref_id'] : '', 'kind' => $it['item_kind'],
            'description' => $it['item_kind'] === 'custom' || ($isTailoring && $it['description'] !== ($catNames[$it['ref_id']] ?? null)) ? $it['description'] : '', 'qty' => (float)$it['qty'], 'unit_price' => (float)$it['unit_price'],
            'item_date' => $it['item_date'], 'fit_date' => $it['fit_date'], 'notes' => $it['notes'],
            'rent_from' => $it['rent_from'], 'rent_to' => $it['rent_to'], 'deposit' => (float)$it['deposit'],
            'm' => (object)array_column($it['measurements'], 'value', 'name'),
            'mats' => array_values(array_map(fn($m) => ['id' => (int)$m['id'], 'material_id' => (int)$m['material_id'], 'qty' => (float)$m['qty'], 'unit_price' => (float)$m['unit_price'], 'applied' => (int)$m['stock_applied']],
                array_filter($materials, fn($m) => (int)$m['invoice_item_id'] === (int)$it['id']))),
            'status_name' => $it['status_name'], 'status_color' => $it['status_color'],
            'tailor_name' => $it['tailor_name'], 'cutter_name' => $it['cutter_name'],
            'rental_status' => $it['rental_status'],
            'locked' => $it['item_kind'] === 'rentout' && in_array($it['rental_status'], ['returned', 'cancelled'], true),
            'settled' => (int)($settled[$it['id']] ?? 0),
        ];
    }
    foreach ($materials as $m) {
        if (!$m['invoice_item_id']) {
            $prefillMats[] = ['id' => (int)$m['id'], 'material_id' => (int)$m['material_id'], 'qty' => (float)$m['qty'], 'unit_price' => (float)$m['unit_price']];
        }
    }
}
$cfg = [
    'mode' => $mode,
    'type' => $type,
    'catalog' => $catalog,
    'workers' => array_map(fn($w) => ['id' => (int)$w['id'], 'name' => $w['name'], 'work' => $w['work_type']], $workers),
    'today' => today(),
    'paid' => $edit ? (float)$inv['paid'] : 0,
    'lines' => $prefill,
    'mats' => $prefillMats,
    'invoiceId' => $edit ? (int)$inv['id'] : 0,
    'methods' => InvoiceService::PAYMENT_METHODS,
    'urls' => ['search' => url('customers/search'), 'quick' => url('customers/quick'), 'nic' => url('customers/nic'), 'calendar' => url('rentals/calendar'), 'check' => url('rentals/check')],
];
$typeHints = ['SO' => 'Tailoring order', 'SUB' => 'Additional order', 'FF' => 'Fitting stage', 'RO' => 'Rental booking', 'RM' => 'Stock sale', 'MAT' => 'Fabric sale'];
?>
<div class="page-head">
  <?php if ($edit): ?>
    <div><h1>Edit <?= e($inv['invoice_no']) ?> <span class="badge badge-primary" style="vertical-align:3px"><?= e(invoice_type_label($type)) ?></span></h1>
      <div class="sub">Change the customer, dates, items, quantities, materials and measurements. Stock and bookings are rebuilt on save; production status and history stay with each item.</div></div>
    <div class="actions"><a class="btn" href="<?= url('invoices/view', ['id' => $inv['id']]) ?>"><?= icon('chevron-left') ?>Back to invoice</a></div>
  <?php else: ?>
    <div><h1>New Invoice</h1><div class="sub">Select the branch and customer, add items with their dates, then enter payments in the save dialog.</div></div>
    <div class="actions"><a class="btn" href="<?= url('invoices') ?>"><?= icon('chevron-left') ?>Invoices</a></div>
  <?php endif; ?>
</div>
<?php if (!$edit): ?>
<div class="type-tabs">
  <?php foreach (InvoiceService::TYPES as $k => $v): ?>
    <a class="<?= $k === $type ? 'active' : '' ?>" href="<?= url('invoices/create', array_filter(['type' => $k, 'customer_id' => $customer['id'] ?? null])) ?>"><b><?= e($k) ?> &middot; <?= e($v) ?></b><span><?= e($typeHints[$k]) ?></span></a>
  <?php endforeach; ?>
</div>
<?php endif; ?>

<form method="post" action="<?= url($edit ? 'invoices/update' : 'invoices/store') ?>" id="invoiceForm" autocomplete="off">
  <?= csrf_field() ?><?= $edit ? '' : idem_field() ?>
  <input type="hidden" name="type" value="<?= e($type) ?>">
  <?php if ($edit): ?><input type="hidden" name="id" value="<?= (int)$inv['id'] ?>"><?php endif; ?>
  <?php if (!$edit && $parent): ?><input type="hidden" name="parent_invoice_id" value="<?= (int)$parent['id'] ?>"><?php endif; ?>
  <div class="split">
    <div>
      <div class="card">
        <div class="card-head"><h2>Customer &amp; <?= $isRent ? 'rental dates' : ($simple ? 'order date' : 'common dates') ?></h2>
          <?php if (!$edit && $parent): ?><span class="badge badge-info">Linked to <?= e($parent['invoice_no']) ?></span><?php endif; ?></div>
        <div class="card-body">
          <div class="form-grid">
            <div class="field col-6">
              <label class="<?= $simple ? '' : 'req' ?>">Customer</label>
              <input type="hidden" name="customer_id" id="customerId" value="<?= (int)($customer['id'] ?? 0) ?>">
              <div id="custSelected" class="selected-cust" style="<?= $customer ? '' : 'display:none' ?>">
                <div><b id="custName"><?= e($customer['name'] ?? '') ?></b> <span class="muted small" id="custMeta"><?= e($customer['mobile'] ?? '') ?></span></div>
                <button type="button" class="btn btn-sm" id="custClear">Change</button>
              </div>
              <div id="custPicker" class="autocomplete" style="<?= $customer ? 'display:none' : '' ?>">
                <div style="display:flex;gap:6px">
                  <input class="input" id="custSearch" placeholder="Search name, mobile or NIC">
                  <?php if (can('customers.add')): ?><button type="button" class="btn" id="custNewBtn" title="New customer"><?= icon('plus') ?>New</button><?php endif; ?>
                </div>
                <div class="ac-list" id="custList"></div>
              </div>
            </div>
            <div class="field col-3"><label class="req">Order date</label><input type="date" name="invoice_date" value="<?= e($val('invoice_date', today())) ?>" required></div>
            <?php if ($edit): ?>
              <div class="field col-3"><label>Branch</label><input value="<?= e($inv['branch_name']) ?>" readonly tabindex="-1"></div>
            <?php else: ?>
              <div class="field col-3"><label>Branch</label>
                <select name="branch_id"><?php foreach ($branches as $b): ?><option value="<?= $b['id'] ?>"<?= selected($b['id'], $branchId) ?>><?= e($b['name']) ?></option><?php endforeach; ?></select></div>
            <?php endif; ?>
            <?php if ($isTailoring): ?>
              <div class="field col-3"><label>Delivery date</label><input type="date" name="delivery_date" id="hdrDelivery" value="<?= e($val('delivery_date')) ?>"></div>
              <div class="field col-3"><label>Fit-on date</label><input type="date" name="fitting_date" id="hdrFit" value="<?= e($val('fitting_date')) ?>"></div>
            <?php elseif ($isRent): ?>
              <div class="field col-3"><label class="req">Rent date</label><input type="date" name="rent_date" id="hdrRentFrom" value="<?= e($val('rent_date')) ?>" required></div>
              <div class="field col-3"><label class="req">Return date</label><input type="date" name="return_date" id="hdrRentTo" value="<?= e($val('return_date')) ?>" required></div>
              <div class="field col-3"><label>Fit-on date</label><input type="date" name="fitting_date" id="hdrFit" value="<?= e($val('fitting_date')) ?>"></div>
            <?php endif; ?>
            <div class="field col-3"><label>Salesperson</label>
              <select name="salesperson_id"><option value="">-</option><?php foreach ($staff as $s): ?><option value="<?= $s['id'] ?>"<?= selected($s['id'], $edit ? $inv['salesperson_id'] : Tenant::shopUserId()) ?>><?= e($s['name']) ?></option><?php endforeach; ?></select></div>
            <?php if ($isRent): ?>
              <div class="field col-6"><label>Common deposit (per item)</label>
                <div style="display:flex;gap:6px"><input type="number" step="0.01" min="0" id="hdrDeposit" placeholder="Amount"><button type="button" class="btn" id="applyDeposit">Apply to all items</button></div></div>
            <?php endif; ?>
          </div>
          <p class="hint" style="margin:8px 0 0"><?php if ($isRent): ?>Common rent and return dates fill newly added items and items you have not changed individually. Use <b>Calendar</b> on an item to see its bookings for the year.<?php elseif ($isTailoring): ?>Common delivery and fit-on dates fill each item; change an item's own dates when it has a different schedule.<?php else: ?>Ready-made and material sales use the order date only. Stock is deducted when the invoice is saved.<?php endif; ?></p>
        </div>
      </div>

      <div class="card">
        <div class="card-head"><h2><?= $isRent ? 'Rental items' : ($type === 'RM' ? 'Ready-made items' : ($type === 'MAT' ? 'Materials' : 'Tailoring items')) ?></h2>
          <button type="button" class="btn btn-sm btn-primary" id="addLine"><?= icon('plus') ?>Add item</button></div>
        <div class="card-body" id="lines"></div>
      </div>

      <?php if ($isTailoring): ?>
      <div class="card">
        <div class="card-head"><h2>Additional materials</h2><button type="button" class="btn btn-sm" id="addMat"><?= icon('plus') ?>Add material</button></div>
        <div class="card-body"><p class="hint" style="margin:0 0 6px">Fabric or accessories sold separately on this invoice. Stock is deducted immediately.</p><div id="mats"></div></div>
      </div>
      <?php endif; ?>
    </div>

    <div>
      <div class="card sticky-side">
        <div class="card-head"><h2>Summary</h2><span class="badge badge-primary"><?= e($type) ?></span></div>
        <div class="card-body">
          <div class="form-grid" style="margin-bottom:10px">
            <div class="field col-6 col-sm-6"><label>Discount</label>
              <select name="discount_type" id="discType"><option value="fixed"<?= selected('fixed', $val('discount_type', 'fixed')) ?>>Amount</option><option value="percent"<?= selected('percent', $val('discount_type')) ?>>Percent %</option></select></div>
            <div class="field col-6 col-sm-6"><label>&nbsp;</label><input type="number" step="0.01" min="0" name="discount_value" id="discValue" value="<?= e($edit ? (float)$inv['discount_value'] : '0') ?>"></div>
          </div>
          <table class="totals">
            <tr><td>Items</td><td id="tItems">0.00</td></tr>
            <tr><td>Materials</td><td id="tMats">0.00</td></tr>
            <tr><td>Discount</td><td id="tDisc">0.00</td></tr>
            <tr class="grand"><td>Total</td><td id="tTotal">0.00</td></tr>
            <?php if ($edit): ?>
              <tr><td>Paid</td><td><?= money($inv['paid']) ?></td></tr>
              <tr class="bal"><td>Balance</td><td id="tBalance">0.00</td></tr>
            <?php endif; ?>
            <?php if ($isRent): ?><tr><td>Refundable deposits</td><td id="tDeposit">0.00</td></tr><?php endif; ?>
          </table>
          <?php if ($isRent && !$edit): ?>
            <hr>
            <div class="small strong" style="margin-bottom:4px">Rental custody</div>
            <label class="check"><input type="checkbox" name="deposit_received" value="1"> Deposits received now</label><br>
            <label class="check" style="margin-top:4px"><input type="checkbox" name="nic_received" value="1"> Customer NIC received</label>
          <?php elseif ($isRent && $edit): ?>
            <p class="hint">Deposit and NIC custody are recorded on the invoice page.</p>
          <?php endif; ?>
          <hr>
          <div class="field" style="margin-bottom:8px"><label>Notes (printed on bill)</label><textarea name="notes" rows="2"><?= e($val('notes')) ?></textarea></div>
          <div class="field"><label>Staff notes (internal)</label><textarea name="staff_notes" rows="2"><?= e($val('staff_notes')) ?></textarea></div>
          <?php if (!$edit && SmsService::settings(Tenant::shopId())['enabled']): ?>
            <label class="check" style="margin-top:8px"><input type="checkbox" name="send_sms" value="1" checked> Send SMS to customer</label>
          <?php endif; ?>
          <div class="form-actions" style="justify-content:stretch">
            <?php if ($edit): ?>
              <a class="btn" href="<?= url('invoices/view', ['id' => $inv['id']]) ?>" style="flex:1">Cancel</a>
              <button class="btn btn-primary" name="after" value="view" style="flex:2"><?= icon('check') ?>Save changes</button>
            <?php elseif ($canPay): ?>
              <button type="button" class="btn btn-primary" id="openSave" style="flex:1"><?= icon('check') ?>Save</button>
            <?php else: ?>
              <button class="btn btn-primary" name="after" value="view" style="flex:1"><?= icon('check') ?>Save</button>
              <button class="btn btn-accent" name="after" value="print" style="flex:1"><?= icon('printer') ?>Save &amp; print</button>
            <?php endif; ?>
          </div>
          <?php if ($edit && $payments): ?><p class="hint">Payments are kept in the payments ledger. Add or reverse them on the invoice page.</p><?php endif; ?>
        </div>
      </div>
    </div>
  </div>

  <?php if ($canPay): ?>
  <dialog class="modal modal-lg" id="saveModal">
    <div class="modal-head"><h3>Save invoice &middot; payments</h3><button type="button" class="btn btn-sm btn-icon" data-close><?= icon('x') ?></button></div>
    <div class="modal-body">
      <div class="save-sum">
        <div><span>Invoice total</span><b id="sTotal">0.00</b></div>
        <div><span>Payments</span><b id="sPaid">0.00</b></div>
        <div class="due"><span>Balance</span><b id="sBalance">0.00</b></div>
      </div>
      <div class="table-wrap">
        <table class="table pay-grid">
          <thead><tr><th style="width:26%">Method</th><th style="width:22%">Payment date</th><th class="num" style="width:20%">Amount</th><th>Reference</th><th></th></tr></thead>
          <tbody id="payRows"></tbody>
        </table>
      </div>
      <div style="display:flex;gap:8px;flex-wrap:wrap;margin-top:8px">
        <button type="button" class="btn btn-sm" id="addPay"><?= icon('plus') ?>Add payment row</button>
        <button type="button" class="btn btn-sm btn-link" id="payFull">Pay the full balance</button>
      </div>
      <p class="hint" style="margin-bottom:0">Record each receipt with its real method and date. Leave the grid empty to save without a payment. Deposits are tracked separately and are not entered here.</p>
      <div class="alert alert-error" id="payErr" style="display:none;margin-top:8px"></div>
    </div>
    <div class="modal-foot">
      <button type="button" class="btn" data-close>Back</button>
      <button class="btn btn-primary" name="after" value="view"><?= icon('check') ?>Save</button>
      <button class="btn btn-accent" name="after" value="print"><?= icon('printer') ?>Save &amp; print</button>
    </div>
  </dialog>
  <?php endif; ?>
</form>

<?php if ($isRent): ?>
<dialog class="modal modal-xl" id="calModal">
  <div class="modal-head"><h3 id="calTitle">Booking calendar</h3><button type="button" class="btn btn-sm btn-icon" data-close><?= icon('x') ?></button></div>
  <div class="modal-body">
    <div class="cal-bar">
      <button type="button" class="btn btn-sm" id="calPrev"><?= icon('chevron-left') ?></button>
      <b id="calYear"></b>
      <button type="button" class="btn btn-sm" id="calNext"><?= icon('chevron-right') ?></button>
      <span class="cal-legend"><i class="st-reserved"></i>Reserved <i class="st-stitched"></i>Stitched <i class="st-delivered"></i>Delivered <i class="st-returned"></i>Returned <i class="st-pick"></i>This item</span>
    </div>
    <div class="cal-year" id="calGrid"></div>
    <p class="hint" id="calHint">Click a day to set the rent date, then click again to set the return date for this item.</p>
    <div id="calList" class="small"></div>
  </div>
  <div class="modal-foot"><button type="button" class="btn" data-close>Done</button></div>
</dialog>
<?php endif; ?>

<?php if (can('customers.add')): ?>
<dialog class="modal" id="custModal">
  <form id="custForm">
    <div class="modal-head"><h3>New customer</h3><button type="button" class="btn btn-sm btn-icon" data-close><?= icon('x') ?></button></div>
    <div class="modal-body">
      <div class="alert alert-error" id="custErr" style="display:none"></div>
      <div class="form-grid">
        <div class="field col-12"><label class="req">Name</label><input name="name" required></div>
        <div class="field col-6"><label>Mobile</label><input name="mobile" placeholder="07XXXXXXXX"></div>
        <div class="field col-6"><label>NIC</label><input name="nic"></div>
        <div class="field col-12"><label>Address</label><input name="address"></div>
      </div>
    </div>
    <div class="modal-foot"><button type="button" class="btn" data-close>Cancel</button><button class="btn btn-primary">Add customer</button></div>
  </form>
</dialog>
<?php endif; ?>
<script>window.TM_INV = <?= json_encode($cfg, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;</script>
