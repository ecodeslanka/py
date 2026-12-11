<?php
$inv = $invoice;
$active = $inv['status'] === 'active';
$isTailoring = in_array($inv['invoice_type'], InvoiceService::TAILORING_TYPES, true);
$isRent = $inv['invoice_type'] === 'RO';
?>
<div class="page-head">
  <div>
    <h1><?= e($inv['invoice_no']) ?> <span class="badge badge-primary" style="vertical-align:3px"><?= e(invoice_type_label($inv['invoice_type'])) ?></span> <?= status_badge($inv['status']) ?></h1>
    <div class="sub"><?= e($inv['branch_name']) ?> &middot; created <?= dmy($inv['created_at'], true) ?> by <?= e($inv['created_by_name'] ?? '-') ?><?= $inv['parent_no'] ? ' &middot; linked to <a href="' . url('invoices/view', ['id' => $inv['parent_invoice_id']]) . '">' . e($inv['parent_no']) . '</a>' : '' ?></div>
  </div>
  <div class="actions">
    <a class="btn" href="<?= url('invoices/print', ['id' => $inv['id']]) ?>" target="_blank"><?= icon('printer') ?>Print</a>
    <?php if ($active && can('orders.payment') && (float)$inv['balance'] > 0): ?><button class="btn btn-success" data-open="payModal"><?= icon('money') ?>Add payment</button><?php endif; ?>
    <?php if ($active && can('orders.edit')): ?><a class="btn" href="<?= url('invoices/edit', ['id' => $inv['id']]) ?>"><?= icon('edit') ?>Edit</a><?php endif; ?>
    <?php if ($active && $inv['invoice_type'] === 'SO' && can('orders.add')): ?>
      <details class="dropdown"><summary class="btn"><?= icon('plus') ?>Linked order<?= icon('chevron-down') ?></summary>
        <div class="dropdown-menu"><a href="<?= url('invoices/create', ['type' => 'SUB', 'parent_id' => $inv['id']]) ?>">Sub Order</a><a href="<?= url('invoices/create', ['type' => 'FF', 'parent_id' => $inv['id']]) ?>">First Fit-on</a></div></details>
    <?php endif; ?>
    <?php if ($active && $sms_enabled && (can('sms.manage') || can('orders.edit'))): ?>
      <form method="post" action="<?= url('invoices/sms') ?>"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $inv['id'] ?>"><button class="btn"><?= icon('message') ?>SMS</button></form>
    <?php endif; ?>
    <?php if ($active && can('orders.cancel')): ?><button class="btn btn-danger" data-open="cancelModal"><?= icon('x') ?>Cancel</button><?php endif; ?>
  </div>
</div>

<?php if (!$active): ?>
  <div class="alert alert-error"><?= icon('alert') ?><div><b>Cancelled</b> on <?= dmy($inv['cancelled_at'], true) ?> by <?= e($inv['cancelled_by_name'] ?? '-') ?>. Reason: <?= e($inv['cancel_reason']) ?></div></div>
<?php endif; ?>

<div class="split">
  <div>
    <div class="card">
      <div class="card-head"><h2>Items</h2></div>
      <div class="table-wrap">
        <table class="table stack">
          <thead><tr><th>Item</th><th class="num">Qty</th><th class="num">Price</th><th class="num">Amount</th>
            <?php if ($isTailoring): ?><th>Status</th><th>Tailor / Cutter</th><th>Due</th><?php endif; ?>
            <?php if ($isRent): ?><th>Rental period</th><th class="num">Deposit</th><th>Status</th><?php endif; ?>
            <th></th></tr></thead>
          <tbody>
          <?php foreach ($items as $it): ?>
            <tr>
              <td data-label="Item"><span class="strong"><?= e($it['description']) ?></span>
                <?php if ($it['notes']): ?><span class="sub"><?= e($it['notes']) ?></span><?php endif; ?>
                <?php $lm = array_filter($materials, fn($m) => (int)$m['invoice_item_id'] === (int)$it['id']); if ($lm): ?>
                  <span class="sub"><?= icon('layers') ?> <?= e(implode(', ', array_map(fn($m) => $m['material_name'] . ' ' . qty($m['qty']) . $m['unit'] . ($m['stock_applied'] ? '' : ' (not yet deducted)'), $lm))) ?></span>
                <?php endif; ?>
              </td>
              <td data-label="Qty" class="num"><?= qty($it['qty']) ?></td>
              <td data-label="Price" class="num"><?= money($it['unit_price']) ?></td>
              <td data-label="Amount" class="num"><?= money($it['amount']) ?></td>
              <?php if ($isTailoring): ?>
                <td data-label="Status"><?= color_badge($it['status_name'], $it['status_color']) ?></td>
                <td data-label="Tailor / Cutter" class="small"><?= e($it['tailor_name'] ?? '-') ?><?= $it['tailor_name'] ? ' <span class="muted">(' . money($it['tailor_amount']) . ')</span>' : '' ?><br><?= e($it['cutter_name'] ?? '-') ?><?= $it['cutter_name'] ? ' <span class="muted">(' . money($it['cutter_amount']) . ')</span>' : '' ?></td>
                <td data-label="Due" class="nowrap"><?= dmy($it['item_date']) ?></td>
              <?php endif; ?>
              <?php if ($isRent): $cu = $custody[$it['id']] ?? ['deposit_held' => 0, 'nic_held' => false]; ?>
                <td data-label="Period" class="nowrap"><?= dmy($it['rent_from']) ?> &rarr; <?= dmy($it['rent_to']) ?><?= $it['rental_status'] === 'delivered' && $it['rent_to'] < today() ? ' <span class="badge badge-danger">Overdue</span>' : '' ?></td>
                <td data-label="Deposit" class="num"><?= money($it['deposit']) ?><span class="sub">Held: <?= money($cu['deposit_held']) ?><?= $cu['nic_held'] ? ' &middot; NIC held' : '' ?></span></td>
                <td data-label="Status"><?= status_badge((string)$it['rental_status']) ?></td>
              <?php endif; ?>
              <td class="act">
                <?php if ($active && $isTailoring && can('orders.status')): ?>
                  <button class="btn btn-sm" data-status-item='<?= e(json_encode(['id' => $it['id'], 'desc' => $it['description'], 'status' => $it['status_id'], 'tailor' => $it['tailor_id'], 'cutter' => $it['cutter_id'], 'tamt' => $it['tailor_amount'], 'camt' => $it['cutter_amount']])) ?>'><?= icon('refresh') ?>Status</button>
                <?php endif; ?>
                <?php if ($active && $isRent && can('orders.status') && !in_array($it['rental_status'], ['returned', 'cancelled'], true)): ?>
                  <button class="btn btn-sm" data-rental-item='<?= e(json_encode(['id' => $it['id'], 'desc' => $it['description'], 'status' => $it['rental_status'], 'held' => $cu['deposit_held'], 'nic' => $cu['nic_held'], 'deposit' => $it['deposit']])) ?>'><?= icon('calendar') ?>Update</button>
                <?php endif; ?>
              </td>
            </tr>
            <?php if ($it['measurements']): ?>
              <tr><td colspan="<?= $isTailoring ? 8 : 5 ?>" style="background:#fbfcfe;padding-top:0">
                <div class="meas-grid"><?php foreach ($it['measurements'] as $m): ?><div><label><?= e($m['name']) ?></label><b><?= e($m['value']) ?></b></div><?php endforeach; ?></div>
              </td></tr>
            <?php endif; ?>
          <?php endforeach; ?>
          <?php foreach (array_filter($materials, fn($m) => !$m['invoice_item_id']) as $m): ?>
            <tr><td data-label="Material"><span class="strong"><?= e($m['material_name']) ?></span><span class="sub">Additional material</span></td>
              <td data-label="Qty" class="num"><?= qty($m['qty']) ?> <?= e($m['unit']) ?></td><td data-label="Price" class="num"><?= money($m['unit_price']) ?></td><td data-label="Amount" class="num"><?= money($m['amount']) ?></td>
              <?php if ($isTailoring): ?><td colspan="3"></td><?php endif; ?><td></td></tr>
          <?php endforeach; ?>
          <?php foreach (array_filter($materials, fn($m) => $m['invoice_item_id']) as $m): ?>
            <tr><td data-label="Material"><span class="strong"><?= e($m['material_name']) ?></span><span class="sub">Material for item</span></td>
              <td data-label="Qty" class="num"><?= qty($m['qty']) ?> <?= e($m['unit']) ?></td><td data-label="Price" class="num"><?= money($m['unit_price']) ?></td><td data-label="Amount" class="num"><?= money($m['amount']) ?></td>
              <?php if ($isTailoring): ?><td colspan="3"></td><?php endif; ?><td></td></tr>
          <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>

    <div class="card">
      <div class="card-head"><h2>Payments</h2></div>
      <div class="table-wrap">
        <table class="table stack">
          <thead><tr><th>Date</th><th>Method</th><th>Reference</th><th>By</th><th class="num">Amount</th><th>Status</th><th></th></tr></thead>
          <tbody>
          <?php foreach ($payments as $p): ?>
            <tr>
              <td data-label="Date" class="nowrap"><?= dmy($p['paid_at'], true) ?></td>
              <td data-label="Method"><?= e(InvoiceService::PAYMENT_METHODS[$p['method']] ?? $p['method']) ?><?= $p['kind'] === 'reversal' ? ' <span class="badge badge-warning">Reversal</span>' : '' ?></td>
              <td data-label="Reference"><?= e($p['reference'] ?: '-') ?><?= $p['reason'] ? '<span class="sub">' . e($p['reason']) . '</span>' : '' ?></td>
              <td data-label="By"><?= e($p['created_by_name'] ?? '-') ?></td>
              <td data-label="Amount" class="num" style="<?= (float)$p['amount'] < 0 ? 'color:var(--danger)' : '' ?>"><?= money($p['amount']) ?></td>
              <td data-label="Status"><?= $p['kind'] === 'payment' ? status_badge($p['status']) : '' ?></td>
              <td class="act"><?php if ($p['kind'] === 'payment' && $p['status'] === 'active' && can('payments.cancel')): ?>
                <button class="btn btn-sm btn-danger" data-reverse="<?= $p['id'] ?>" data-amount="<?= money($p['amount']) ?>"><?= icon('undo') ?>Reverse</button><?php endif; ?></td>
            </tr>
          <?php endforeach; ?>
          <?php if (!$payments): ?><tr><td colspan="7" class="empty">No payments recorded.</td></tr><?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>

    <?php if ($history): ?>
    <div class="card"><div class="card-head"><h2>Production history</h2></div><div class="card-body">
      <ul class="timeline">
        <?php foreach ($history as $h): ?>
          <li><b><?= e($h['description']) ?></b>: <?= $h['from_name'] ? color_badge($h['from_name'], $h['from_color']) . ' &rarr; ' : '' ?><?= color_badge($h['to_name'], $h['to_color']) ?>
            <div class="muted small"><?= dmy($h['created_at'], true) ?> &middot; <?= e($h['actor_name'] ?? '-') ?><?= $h['tailor_name'] ? ' &middot; Tailor: ' . e($h['tailor_name']) . ' (' . money($h['tailor_amount']) . ')' : '' ?><?= $h['cutter_name'] ? ' &middot; Cutter: ' . e($h['cutter_name']) . ' (' . money($h['cutter_amount']) . ')' : '' ?><?= $h['notes'] ? ' &middot; ' . e($h['notes']) : '' ?></div></li>
        <?php endforeach; ?>
      </ul>
    </div></div>
    <?php endif; ?>

    <?php if ($rental_events): ?>
    <div class="card"><div class="card-head"><h2>Rental custody &amp; events</h2></div><div class="card-body">
      <ul class="timeline">
        <?php foreach ($rental_events as $ev): ?>
          <li><b><?= e(RentalService::EVENTS[$ev['event_type']] ?? $ev['event_type']) ?></b><?= (float)$ev['amount'] ? ' &middot; ' . money($ev['amount']) : '' ?> &middot; <?= e($ev['description']) ?>
            <div class="muted small"><?= dmy($ev['created_at'], true) ?> &middot; <?= e($ev['actor_name'] ?? '-') ?><?= $ev['notes'] ? ' &middot; ' . e($ev['notes']) : '' ?></div></li>
        <?php endforeach; ?>
      </ul>
    </div></div>
    <?php endif; ?>
  </div>

  <div>
    <div class="card">
      <div class="card-head"><h2>Totals</h2></div>
      <div class="card-body">
        <table class="totals">
          <tr><td>Subtotal</td><td><?= money($inv['subtotal']) ?></td></tr>
          <tr><td>Discount<?= $inv['discount_type'] === 'percent' ? ' (' . (float)$inv['discount_value'] . '%)' : '' ?></td><td>- <?= money($inv['discount_amount']) ?></td></tr>
          <tr class="grand"><td>Total</td><td><?= money($inv['total']) ?></td></tr>
          <tr><td>Paid</td><td><?= money($inv['paid']) ?></td></tr>
          <tr class="bal"><td>Balance</td><td><?= money($inv['balance']) ?></td></tr>
          <?php if ($isRent): ?><tr><td>Refundable deposit</td><td><?= money($inv['deposit_total']) ?></td></tr><?php endif; ?>
        </table>
      </div>
    </div>
    <div class="card">
      <div class="card-head"><h2>Details</h2></div>
      <div class="card-body">
        <dl class="kv">
          <dt>Customer</dt><dd><?php if ($inv['customer_id']): ?><a href="<?= url('customers/view', ['id' => $inv['customer_id']]) ?>"><?= e($inv['customer_name']) ?></a><?php else: ?>Walk-in<?php endif; ?></dd>
          <dt>Mobile</dt><dd><?= e($inv['customer_mobile'] ?: '-') ?></dd>
          <?php if ($isRent): ?><dt>NIC</dt><dd class="mono"><?= e(mask_nic($inv['customer_nic']) ?: '-') ?></dd><?php endif; ?>
          <dt>Invoice date</dt><dd><?= dmy($inv['invoice_date']) ?></dd>
          <?php if ($inv['delivery_date']): ?><dt>Delivery</dt><dd><?= dmy($inv['delivery_date']) ?></dd><?php endif; ?>
          <?php if ($inv['fitting_date']): ?><dt>Fit-on</dt><dd><?= dmy($inv['fitting_date']) ?></dd><?php endif; ?>
          <?php if ($isRent): ?><dt>Rent / return</dt><dd><?= dmy($inv['rent_date']) ?> &rarr; <?= dmy($inv['return_date']) ?></dd><?php endif; ?>
          <dt>Salesperson</dt><dd><?= e($inv['salesperson_name'] ?? '-') ?></dd>
          <dt>Branch</dt><dd><?= e($inv['branch_name']) ?></dd>
        </dl>
        <?php if ($inv['notes']): ?><hr><div class="small"><b>Bill notes</b><br><?= nl2br(e($inv['notes'])) ?></div><?php endif; ?>
        <?php if ($inv['staff_notes']): ?><hr><div class="small"><b>Staff notes</b> <span class="muted">(not printed)</span><br><?= nl2br(e($inv['staff_notes'])) ?></div><?php endif; ?>
      </div>
    </div>
    <?php if ($children): ?>
      <div class="card"><div class="card-head"><h2>Linked orders</h2></div><div class="card-body tight"><table class="table"><tbody>
        <?php foreach ($children as $ch): ?><tr><td><a class="strong" href="<?= url('invoices/view', ['id' => $ch['id']]) ?>"><?= e($ch['invoice_no']) ?></a><span class="sub"><?= e(invoice_type_label($ch['invoice_type'])) ?></span></td><td class="num"><?= money($ch['total']) ?></td><td><?= status_badge($ch['status']) ?></td></tr><?php endforeach; ?>
      </tbody></table></div></div>
    <?php endif; ?>
    <?php if ($sms_logs): ?>
      <div class="card"><div class="card-head"><h2>SMS log</h2></div><div class="card-body">
        <?php foreach ($sms_logs as $s): ?><div class="small" style="margin-bottom:8px"><?= status_badge($s['status']) ?> <?= e($s['mobile']) ?> &middot; <?= dmy($s['created_at'], true) ?><div class="muted"><?= e($s['response']) ?></div></div><?php endforeach; ?>
        <p class="hint">"Accepted" means the provider accepted the message; handset delivery is not confirmed.</p>
      </div></div>
    <?php endif; ?>
  </div>
</div>

<?php if ($active && can('orders.payment')): ?>
<dialog class="modal" id="payModal"><form method="post" action="<?= url('invoices/payment') ?>">
  <?= csrf_field() ?><?= idem_field() ?><input type="hidden" name="id" value="<?= $inv['id'] ?>">
  <div class="modal-head"><h3>Add payment</h3><button type="button" class="btn btn-sm btn-icon" data-close><?= icon('x') ?></button></div>
  <div class="modal-body"><div class="form-grid">
    <div class="field col-6"><label class="req">Amount</label><input type="number" name="amount" step="0.01" min="0.01" max="<?= e($inv['balance']) ?>" value="<?= e($inv['balance']) ?>" required></div>
    <div class="field col-6"><label>Method</label><select name="method"><?php foreach (InvoiceService::PAYMENT_METHODS as $k => $v): ?><option value="<?= $k ?>"><?= e($v) ?></option><?php endforeach; ?></select></div>
    <div class="field col-12"><label>Reference</label><input name="reference"></div>
  </div><p class="hint">Balance due: <?= money($inv['balance'], true) ?></p></div>
  <div class="modal-foot"><button type="button" class="btn" data-close>Close</button><button class="btn btn-success" data-once><?= icon('check') ?>Record payment</button></div>
</form></dialog>
<?php endif; ?>

<?php if (can('payments.cancel')): ?>
<dialog class="modal" id="reverseModal"><form method="post" action="<?= url('invoices/reverse_payment') ?>">
  <?= csrf_field() ?><input type="hidden" name="payment_id" id="reversePid">
  <div class="modal-head"><h3>Reverse payment <span id="reverseAmt"></span></h3><button type="button" class="btn btn-sm btn-icon" data-close><?= icon('x') ?></button></div>
  <div class="modal-body"><p class="muted small">The original receipt is kept and a negative reversal row is added. This cannot be undone.</p>
    <div class="field"><label class="req">Reason</label><input name="reason" required maxlength="255"></div></div>
  <div class="modal-foot"><button type="button" class="btn" data-close>Close</button><button class="btn btn-danger" data-once>Reverse payment</button></div>
</form></dialog>
<?php endif; ?>

<?php if ($active && can('orders.cancel')): ?>
<dialog class="modal" id="cancelModal"><form method="post" action="<?= url('invoices/cancel') ?>">
  <?= csrf_field() ?><input type="hidden" name="id" value="<?= $inv['id'] ?>">
  <div class="modal-head"><h3>Cancel <?= e($inv['invoice_no']) ?></h3><button type="button" class="btn btn-sm btn-icon" data-close><?= icon('x') ?></button></div>
  <div class="modal-body"><p class="muted small">Stock deducted by this invoice is returned once, and rental bookings are released. Payments are kept; reverse them separately if money is refunded.</p>
    <div class="field"><label class="req">Reason</label><input name="reason" required maxlength="255"></div></div>
  <div class="modal-foot"><button type="button" class="btn" data-close>Close</button><button class="btn btn-danger" data-once>Cancel invoice</button></div>
</form></dialog>
<?php endif; ?>

<?php if ($active && can('orders.status') && $isTailoring): ?>
<dialog class="modal" id="statusModal"><form method="post" action="<?= url('production/status') ?>">
  <?= csrf_field() ?><input type="hidden" name="item_id" id="stItem"><input type="hidden" name="back" value="<?= e(url('invoices/view', ['id' => $inv['id']])) ?>">
  <div class="modal-head"><h3>Update <span id="stDesc"></span></h3><button type="button" class="btn btn-sm btn-icon" data-close><?= icon('x') ?></button></div>
  <div class="modal-body"><div class="form-grid">
    <div class="field col-12"><label class="req">Status</label><select name="status_id" id="stStatus"><?php foreach ($statuses as $s): ?><option value="<?= $s['id'] ?>"><?= e($s['name']) ?></option><?php endforeach; ?></select></div>
    <div class="field col-6"><label>Tailor</label><select name="tailor_id" id="stTailor"><option value="">-</option><?php foreach ($workers as $w): ?><option value="<?= $w['id'] ?>"><?= e($w['name']) ?><?= $w['designation'] ? ' (' . e($w['designation']) . ')' : '' ?></option><?php endforeach; ?></select></div>
    <div class="field col-6"><label>Tailor amount</label><input type="number" step="0.01" min="0" name="tailor_amount" id="stTamt"></div>
    <div class="field col-6"><label>Cutter</label><select name="cutter_id" id="stCutter"><option value="">-</option><?php foreach ($workers as $w): ?><option value="<?= $w['id'] ?>"><?= e($w['name']) ?><?= $w['designation'] ? ' (' . e($w['designation']) . ')' : '' ?></option><?php endforeach; ?></select></div>
    <div class="field col-6"><label>Cutter amount</label><input type="number" step="0.01" min="0" name="cutter_amount" id="stCamt"></div>
    <div class="field col-12"><label>Notes</label><input name="notes" maxlength="255"></div>
  </div><p class="hint">Leave amounts empty to use the item's standard rate.</p></div>
  <div class="modal-foot"><button type="button" class="btn" data-close>Close</button><button class="btn btn-primary" data-once>Save status</button></div>
</form></dialog>
<?php endif; ?>

<?php if ($active && can('orders.status') && $isRent): ?>
<dialog class="modal" id="rentalModal">
  <div class="modal-head"><h3><span id="rtDesc"></span></h3><button type="button" class="btn btn-sm btn-icon" data-close><?= icon('x') ?></button></div>
  <div class="modal-body">
    <form method="post" action="<?= url('rentals/status') ?>" style="margin-bottom:14px">
      <?= csrf_field() ?><input type="hidden" name="item_id" class="rtItem"><input type="hidden" name="back" value="<?= e(url('invoices/view', ['id' => $inv['id']])) ?>">
      <h4 style="margin-bottom:6px">Booking status</h4>
      <div class="form-grid">
        <div class="field col-6"><select name="status" id="rtStatus"><?php foreach (RentalService::STATUSES as $k => $v): ?><option value="<?= $k ?>"><?= e($v) ?></option><?php endforeach; ?></select></div>
        <div class="field col-6"><input name="condition" placeholder="Condition on return (optional)"></div>
        <div class="field col-12"><input name="notes" placeholder="Notes"></div>
      </div>
      <div style="text-align:right;margin-top:8px"><button class="btn btn-primary btn-sm" data-once>Update status</button></div>
    </form>
    <form method="post" action="<?= url('rentals/event') ?>">
      <?= csrf_field() ?><input type="hidden" name="item_id" class="rtItem"><input type="hidden" name="back" value="<?= e(url('invoices/view', ['id' => $inv['id']])) ?>">
      <h4 style="margin-bottom:6px">Deposit &amp; NIC custody <span class="muted small" id="rtHeld"></span></h4>
      <div class="form-grid">
        <div class="field col-6"><select name="event_type"><?php foreach (['deposit_received', 'deposit_returned', 'nic_received', 'nic_returned', 'damage_fee'] as $k): ?><option value="<?= $k ?>"><?= e(RentalService::EVENTS[$k]) ?></option><?php endforeach; ?></select></div>
        <div class="field col-6"><input type="number" step="0.01" min="0" name="amount" placeholder="Amount (for deposit/fee)"></div>
        <div class="field col-12"><input name="notes" placeholder="Notes"></div>
      </div>
      <div style="text-align:right;margin-top:8px"><button class="btn btn-sm" data-once>Record event</button></div>
    </form>
  </div>
</dialog>
<?php endif; ?>
