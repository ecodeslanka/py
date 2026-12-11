<?php
$isTailoring = in_array($type, InvoiceService::TAILORING_TYPES, true);
$typeHints = ['SO' => 'Tailoring order', 'SUB' => 'Additional order', 'FF' => 'Fitting stage', 'RO' => 'Rental booking', 'RM' => 'Stock sale', 'MAT' => 'Fabric sale'];
$cfg = [
    'type' => $type,
    'catalog' => $catalog,
    'workers' => array_map(fn($w) => ['id' => (int)$w['id'], 'name' => $w['name'], 'work' => $w['work_type']], $workers),
    'today' => today(),
    'urls' => ['search' => url('customers/search'), 'quick' => url('customers/quick'), 'nic' => url('customers/nic')],
];
?>
<div class="page-head">
  <div><h1>New Invoice</h1><div class="sub">Choose the invoice type, add items and record any advance payment.</div></div>
  <div class="actions"><a class="btn" href="<?= url('invoices') ?>"><?= icon('chevron-left') ?>Invoices</a></div>
</div>
<div class="type-tabs">
  <?php foreach (InvoiceService::TYPES as $k => $v): ?>
    <a class="<?= $k === $type ? 'active' : '' ?>" href="<?= url('invoices/create', array_filter(['type' => $k, 'customer_id' => $customer['id'] ?? null])) ?>"><b><?= e($k) ?> &middot; <?= e($v) ?></b><span><?= e($typeHints[$k]) ?></span></a>
  <?php endforeach; ?>
</div>

<form method="post" action="<?= url('invoices/store') ?>" id="invoiceForm" autocomplete="off">
  <?= csrf_field() ?><?= idem_field() ?>
  <input type="hidden" name="type" value="<?= e($type) ?>">
  <?php if ($parent): ?><input type="hidden" name="parent_invoice_id" value="<?= (int)$parent['id'] ?>"><?php endif; ?>
  <div class="split">
    <div>
      <div class="card">
        <div class="card-head"><h2>Customer &amp; dates</h2><?php if ($parent): ?><span class="badge badge-info">Linked to <?= e($parent['invoice_no']) ?></span><?php endif; ?></div>
        <div class="card-body">
          <div class="form-grid">
            <div class="field col-6">
              <label class="<?= in_array($type, ['RM', 'MAT'], true) ? '' : 'req' ?>">Customer</label>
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
            <div class="field col-3"><label class="req">Invoice date</label><input type="date" name="invoice_date" value="<?= today() ?>" required></div>
            <div class="field col-3"><label>Branch</label>
              <select name="branch_id"><?php foreach ($branches as $b): ?><option value="<?= $b['id'] ?>"<?= selected($b['id'], $branchId) ?>><?= e($b['name']) ?></option><?php endforeach; ?></select></div>
            <?php if ($isTailoring): ?>
              <div class="field col-3"><label>Delivery date</label><input type="date" name="delivery_date" id="hdrDelivery"></div>
              <div class="field col-3"><label>Fit-on date</label><input type="date" name="fitting_date"></div>
            <?php elseif ($type === 'RO'): ?>
              <div class="field col-3"><label class="req">Rent date</label><input type="date" name="rent_date" id="hdrRentFrom" required></div>
              <div class="field col-3"><label class="req">Return date</label><input type="date" name="return_date" id="hdrRentTo" required></div>
              <div class="field col-3"><label>Fit-on date</label><input type="date" name="fitting_date"></div>
            <?php endif; ?>
            <div class="field col-3"><label>Salesperson</label>
              <select name="salesperson_id"><option value="">-</option><?php foreach ($staff as $s): ?><option value="<?= $s['id'] ?>"<?= selected($s['id'], Tenant::shopUserId()) ?>><?= e($s['name']) ?></option><?php endforeach; ?></select></div>
          </div>
        </div>
      </div>

      <div class="card">
        <div class="card-head"><h2><?= $type === 'RO' ? 'Rental items' : ($type === 'RM' ? 'Ready-made items' : ($type === 'MAT' ? 'Materials' : 'Tailoring items')) ?></h2>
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
              <select name="discount_type" id="discType"><option value="fixed">Amount</option><option value="percent">Percent %</option></select></div>
            <div class="field col-6 col-sm-6"><label>&nbsp;</label><input type="number" step="0.01" min="0" name="discount_value" id="discValue" value="0"></div>
          </div>
          <table class="totals">
            <tr><td>Items</td><td id="tItems">0.00</td></tr>
            <tr><td>Materials</td><td id="tMats">0.00</td></tr>
            <tr><td>Discount</td><td id="tDisc">0.00</td></tr>
            <tr class="grand"><td>Total</td><td id="tTotal">0.00</td></tr>
            <?php if ($type === 'RO'): ?><tr><td>Refundable deposit</td><td id="tDeposit">0.00</td></tr><?php endif; ?>
          </table>
          <?php if (can('orders.payment')): ?>
          <hr>
          <div class="form-grid">
            <div class="field col-6 col-sm-6"><label>Advance / payment</label><input type="number" step="0.01" min="0" name="pay_amount" id="payAmount" value="0"></div>
            <div class="field col-6 col-sm-6"><label>Method</label><select name="pay_method"><?php foreach (InvoiceService::PAYMENT_METHODS as $k => $v): ?><option value="<?= $k ?>"><?= e($v) ?></option><?php endforeach; ?></select></div>
            <div class="field col-12"><label>Reference</label><input name="pay_reference" placeholder="Card / cheque / transfer ref (optional)"></div>
          </div>
          <table class="totals" style="margin-top:6px"><tr class="bal"><td>Balance</td><td id="tBalance">0.00</td></tr></table>
          <p style="margin:4px 0 0"><button type="button" class="btn btn-sm btn-link" id="payFull">Pay full amount</button></p>
          <?php endif; ?>
          <?php if ($type === 'RO'): ?>
            <hr>
            <label class="check"><input type="checkbox" name="deposit_received" value="1"> Deposit received now</label><br>
            <label class="check" style="margin-top:4px"><input type="checkbox" name="nic_received" value="1"> Customer NIC received</label>
          <?php endif; ?>
          <hr>
          <div class="field" style="margin-bottom:8px"><label>Notes (printed on bill)</label><textarea name="notes" rows="2"></textarea></div>
          <div class="field"><label>Staff notes (internal)</label><textarea name="staff_notes" rows="2"></textarea></div>
          <?php if (SmsService::settings(Tenant::shopId())['enabled']): ?>
            <label class="check" style="margin-top:8px"><input type="checkbox" name="send_sms" value="1" checked> Send SMS to customer</label>
          <?php endif; ?>
          <div class="form-actions" style="justify-content:stretch">
            <button class="btn btn-primary" name="after" value="view" style="flex:1"><?= icon('check') ?>Save</button>
            <button class="btn btn-accent" name="after" value="print" style="flex:1"><?= icon('printer') ?>Save &amp; print</button>
          </div>
        </div>
      </div>
    </div>
  </div>
</form>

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
