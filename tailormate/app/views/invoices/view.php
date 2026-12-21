<?php
$inv = $invoice;
$active = $inv['status'] === 'active';
$isTailoring = in_array($inv['invoice_type'], InvoiceService::TAILORING_TYPES, true);
$isRent = $inv['invoice_type'] === 'RO';
$back = url('invoices/view', ['id' => $inv['id']]);
$colspan = 5 + ($isTailoring ? 3 : 0) + ($isRent ? 2 : 0);
$depTotals = ['expected' => 0.0, 'received' => 0.0, 'returned' => 0.0, 'held' => 0.0];
foreach ($items as $it) {
    if ($it['item_kind'] === 'rentout') {
        $cu = $custody[$it['id']];
        $depTotals['expected'] += (float)$it['deposit'];
        $depTotals['received'] += $cu['deposit_received'];
        $depTotals['returned'] += $cu['deposit_returned'];
        $depTotals['held'] += $cu['deposit_held'];
    }
}
$canDelete = can('orders.delete');
?>
<div class="page-head">
  <div>
    <h1><?= e($inv['invoice_no']) ?> <span class="badge badge-primary" style="vertical-align:3px"><?= e(invoice_type_label($inv['invoice_type'])) ?></span> <?= status_badge($inv['status']) ?></h1>
    <div class="sub"><?= e($inv['branch_name']) ?> &middot; created <?= dmy($inv['created_at'], true) ?> by <?= e($inv['created_by_name'] ?? '-') ?><?= $inv['updated_by_name'] && $inv['updated_at'] ? ' &middot; last edited by ' . e($inv['updated_by_name']) : '' ?><?= $inv['parent_no'] ? ' &middot; linked to <a href="' . url('invoices/view', ['id' => $inv['parent_invoice_id']]) . '">' . e($inv['parent_no']) . '</a>' : '' ?></div>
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
    <?php if ($canDelete): ?><button class="btn btn-danger" data-open="deleteModal"><?= icon('trash') ?>Delete</button><?php endif; ?>
  </div>
</div>

<?php if (!$active): ?>
  <div class="alert alert-error"><?= icon('alert') ?><div><b>Cancelled</b> on <?= dmy($inv['cancelled_at'], true) ?> by <?= e($inv['cancelled_by_name'] ?? '-') ?>. Reason: <?= e($inv['cancel_reason']) ?></div></div>
<?php endif; ?>

<div class="inv-band">
  <div><span>Customer</span><b><?php if ($inv['customer_id']): ?><a href="<?= url('customers/view', ['id' => $inv['customer_id']]) ?>"><?= e($inv['customer_name']) ?></a><?php else: ?>Walk-in<?php endif; ?></b>
    <small><?= e(implode(' · ', array_filter([$inv['customer_mobile'], $isRent ? mask_nic($inv['customer_nic']) : null]))) ?: '&nbsp;' ?></small></div>
  <div><span>Order date</span><b><?= dmy($inv['invoice_date']) ?></b></div>
  <?php if ($isTailoring): ?>
    <div><span>Delivery date</span><b><?= dmy($inv['delivery_date']) ?: '-' ?></b></div>
    <div><span>Fit-on date</span><b><?= dmy($inv['fitting_date']) ?: '-' ?></b></div>
  <?php elseif ($isRent): ?>
    <div><span>Rent &rarr; return</span><b><?= dmy($inv['rent_date']) ?> &rarr; <?= dmy($inv['return_date']) ?></b></div>
    <div><span>Fit-on date</span><b><?= dmy($inv['fitting_date']) ?: '-' ?></b></div>
  <?php endif; ?>
  <div><span>Salesperson</span><b><?= e($inv['salesperson_name'] ?? '-') ?></b></div>
  <div><span>Branch</span><b><?= e($inv['branch_name']) ?></b></div>
</div>

<div class="split">
  <div>
    <div class="card">
      <div class="card-head"><h2>Items</h2><span class="muted small"><?= count($items) ?> item<?= count($items) === 1 ? '' : 's' ?></span></div>
      <div class="table-wrap">
        <table class="table stack">
          <thead><tr><th>Item</th><th class="num">Qty</th><th class="num">Price</th><th class="num">Amount</th>
            <?php if ($isTailoring): ?><th>Dates</th><th>Status</th><th>Production</th><?php endif; ?>
            <?php if ($isRent): ?><th>Rental period</th><th class="num">Deposit</th><?php endif; ?>
            <th></th></tr></thead>
          <tbody>
          <?php foreach ($items as $n => $it): $cu = $custody[$it['id']] ?? null; ?>
            <tr>
              <td data-label="Item"><span class="muted small"><?= sprintf('%02d', $n + 1) ?></span> <span class="strong"><?= e($it['description']) ?></span>
                <?php if ($it['notes']): ?><span class="sub"><?= e($it['notes']) ?></span><?php endif; ?>
                <?php $lm = array_filter($materials, fn($m) => (int)$m['invoice_item_id'] === (int)$it['id']); if ($lm): ?>
                  <span class="sub"><?= icon('layers') ?> <?= e(implode(', ', array_map(fn($m) => $m['material_name'] . ' ' . qty($m['qty']) . $m['unit'] . ($m['stock_applied'] ? '' : ' (not yet deducted)'), $lm))) ?></span>
                <?php endif; ?>
              </td>
              <td data-label="Qty" class="num"><?= qty($it['qty']) ?></td>
              <td data-label="Price" class="num"><?= money($it['unit_price']) ?></td>
              <td data-label="Amount" class="num"><?= money($it['amount']) ?></td>
              <?php if ($isTailoring): $over = $it['item_date'] && $it['item_date'] < today() && (int)$it['is_pending'] === 1; ?>
                <td data-label="Dates"><span class="date-pair">Delivery <b style="<?= $over ? 'color:var(--danger)' : '' ?>"><?= dmy($it['item_date']) ?: '-' ?></b></span><span class="date-pair">Fit-on <b><?= dmy($it['fit_date']) ?: '-' ?></b></span></td>
                <td data-label="Status"><?= color_badge($it['status_name'], $it['status_color']) ?></td>
                <td data-label="Production" class="small"><span class="date-pair">Tailor <b><?= e($it['tailor_name'] ?? '-') ?></b><?= $it['tailor_name'] ? ' (' . money($it['tailor_amount']) . ')' : '' ?></span><span class="date-pair">Cutter <b><?= e($it['cutter_name'] ?? '-') ?></b><?= $it['cutter_name'] ? ' (' . money($it['cutter_amount']) . ')' : '' ?></span></td>
              <?php endif; ?>
              <?php if ($isRent): ?>
                <td data-label="Period"><span class="date-pair"><b><?= dmy($it['rent_from']) ?> &rarr; <?= dmy($it['rent_to']) ?></b></span><span class="date-pair">Fit-on <b><?= dmy($it['fit_date']) ?: '-' ?></b></span>
                  <?= status_badge((string)$it['rental_status']) ?><?= $it['rental_status'] === 'delivered' && $it['rent_to'] < today() ? ' <span class="badge badge-danger">Overdue</span>' : '' ?></td>
                <td data-label="Deposit" class="num"><?= money($it['deposit']) ?><span class="sub">Held <?= money($cu['deposit_held']) ?></span></td>
              <?php endif; ?>
              <td class="act">
                <?php if ($active && $isTailoring && can('orders.status')): ?>
                  <button class="btn btn-sm" data-status-item='<?= e(json_encode(['id' => $it['id'], 'desc' => $it['description'], 'status' => $it['status_id'], 'tailor' => $it['tailor_id'], 'cutter' => $it['cutter_id'], 'tamt' => $it['tailor_amount'], 'camt' => $it['cutter_amount']])) ?>'><?= icon('refresh') ?>Status</button>
                <?php endif; ?>
                <?php if ($active && $isRent && can('orders.status') && !in_array($it['rental_status'], ['returned', 'cancelled'], true)): ?>
                  <button class="btn btn-sm" data-rental-item='<?= e(json_encode(['id' => $it['id'], 'desc' => $it['description'], 'status' => $it['rental_status'], 'held' => $cu['deposit_held'], 'nic' => $inv['nic_held'], 'deposit' => $it['deposit']])) ?>'><?= icon('calendar') ?>Booking</button>
                <?php endif; ?>
              </td>
            </tr>
            <?php if ($it['measurements']): ?>
              <tr class="meas-row"><td colspan="<?= $colspan ?>" style="background:#fbfcfe;padding-top:0">
                <div class="meas-grid"><?php foreach ($it['measurements'] as $m): ?><div><label><?= e($m['name']) ?></label><b><?= e($m['value']) ?></b></div><?php endforeach; ?></div>
              </td></tr>
            <?php endif; ?>
          <?php endforeach; ?>
          <?php foreach (array_filter($materials, fn($m) => !$m['invoice_item_id']) as $m): ?>
            <tr><td data-label="Material"><span class="strong"><?= e($m['material_name']) ?></span><span class="sub">Additional material</span></td>
              <td data-label="Qty" class="num"><?= qty($m['qty']) ?> <?= e($m['unit']) ?></td><td data-label="Price" class="num"><?= money($m['unit_price']) ?></td><td data-label="Amount" class="num"><?= money($m['amount']) ?></td>
              <?php if ($isTailoring): ?><td colspan="3"></td><?php endif; ?><?php if ($isRent): ?><td colspan="2"></td><?php endif; ?><td></td></tr>
          <?php endforeach; ?>
          <?php foreach (array_filter($materials, fn($m) => $m['invoice_item_id']) as $m): ?>
            <tr><td data-label="Material"><span class="strong"><?= e($m['material_name']) ?></span><span class="sub">Material for item<?= $m['stock_applied'] ? '' : ' &middot; deducted when the item leaves pending' ?></span></td>
              <td data-label="Qty" class="num"><?= qty($m['qty']) ?> <?= e($m['unit']) ?></td><td data-label="Price" class="num"><?= money($m['unit_price']) ?></td><td data-label="Amount" class="num"><?= money($m['amount']) ?></td>
              <?php if ($isTailoring): ?><td colspan="3"></td><?php endif; ?><td></td></tr>
          <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>

    <?php if ($isRent): ?>
    <div class="card">
      <div class="card-head"><h2>Rental custody</h2><span class="muted small">NIC per invoice &middot; deposits per item</span></div>
      <div class="card-body">
        <div class="custody">
          <div><div class="ttl">Customer NIC <?= $inv['nic_held'] ? '<span class="badge badge-warning">Held</span>' : ($inv['nic_returned_at'] ? '<span class="badge badge-success">Returned</span>' : '<span class="badge">Not received</span>') ?></div>
            <div class="meta"><?= $inv['nic_received_at'] ? 'Received ' . dmy($inv['nic_received_at'], true) : 'No NIC recorded for this invoice' ?><?= $inv['nic_returned_at'] ? ' &middot; returned ' . dmy($inv['nic_returned_at'], true) : '' ?><?= $inv['customer_nic'] ? ' &middot; ' . e(mask_nic($inv['customer_nic'])) : '' ?></div></div>
          <?php if (can('orders.status')): ?>
            <?php if ($inv['nic_held']): ?>
              <form method="post" action="<?= url('invoices/nic') ?>" data-confirm="Mark the customer NIC as returned?"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $inv['id'] ?>"><input type="hidden" name="action" value="returned"><button class="btn btn-sm btn-success" data-once><?= icon('check') ?>Mark NIC returned</button></form>
            <?php elseif ($active): ?>
              <form method="post" action="<?= url('invoices/nic') ?>"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $inv['id'] ?>"><input type="hidden" name="action" value="received"><button class="btn btn-sm" data-once><?= icon('check') ?>Mark NIC received</button></form>
            <?php endif; ?>
          <?php endif; ?>
        </div>
        <div class="table-wrap">
          <table class="table stack">
            <thead><tr><th>Item</th><th class="num">Deposit</th><th>Received</th><th>Returned</th><th class="num">Held</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($items as $it): if ($it['item_kind'] !== 'rentout') continue; $cu = $custody[$it['id']]; ?>
              <tr>
                <td data-label="Item"><span class="strong"><?= e($it['description']) ?></span><span class="sub"><?= dmy($it['rent_from']) ?> &rarr; <?= dmy($it['rent_to']) ?></span></td>
                <td data-label="Deposit" class="num"><?= money($it['deposit']) ?></td>
                <td data-label="Received"><?= $cu['deposit_received'] > 0 ? money($cu['deposit_received']) . '<span class="sub">' . dmy($cu['received_at'], true) . '</span>' : '<span class="muted">-</span>' ?></td>
                <td data-label="Returned"><?= $cu['deposit_returned'] > 0 ? money($cu['deposit_returned']) . '<span class="sub">' . dmy($cu['returned_at'], true) . '</span>' : '<span class="muted">-</span>' ?></td>
                <td data-label="Held" class="num strong"><?= money($cu['deposit_held']) ?></td>
                <td class="act">
                  <?php if (can('orders.status')): ?>
                    <?php if ($active && $cu['deposit_received'] + 0.001 < (float)$it['deposit']): ?>
                      <button class="btn btn-sm" data-deposit='<?= e(json_encode(['id' => $it['id'], 'desc' => $it['description'], 'type' => 'deposit_received', 'amount' => round((float)$it['deposit'] - $cu['deposit_received'], 2)])) ?>'>Receive</button>
                    <?php endif; ?>
                    <?php if ($cu['deposit_held'] > 0): ?>
                      <button class="btn btn-sm btn-success" data-deposit='<?= e(json_encode(['id' => $it['id'], 'desc' => $it['description'], 'type' => 'deposit_returned', 'amount' => $cu['deposit_held']])) ?>'>Return deposit</button>
                    <?php endif; ?>
                  <?php endif; ?>
                </td>
              </tr>
            <?php endforeach; ?>
            </tbody>
            <tfoot><tr><td class="strong">Total deposits</td><td data-label="Deposit" class="num strong"><?= money($depTotals['expected']) ?></td><td data-label="Received"><?= money($depTotals['received']) ?></td><td data-label="Returned"><?= money($depTotals['returned']) ?></td><td data-label="Held" class="num strong"><?= money($depTotals['held']) ?></td><td></td></tr></tfoot>
          </table>
        </div>
        <p class="hint" style="margin-bottom:0">Deposits are held money, not customer receipts, and are not included in the invoice total or the daily summary. Recording a return does not by itself prove that cash or a bank refund was handed over.</p>
      </div>
    </div>
    <?php endif; ?>

    <div class="card">
      <div class="card-head"><h2>Payments</h2><?php if ($active && can('orders.payment') && (float)$inv['balance'] > 0): ?><button class="btn btn-sm btn-success" data-open="payModal"><?= icon('plus') ?>Add payment</button><?php endif; ?></div>
      <div class="table-wrap">
        <table class="table stack">
          <thead><tr><th>Payment date</th><th>Method</th><th>Reference</th><th>By</th><th class="num">Amount</th><th>Status</th><th></th></tr></thead>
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
          <?php if ($payments): ?><tfoot><tr><td colspan="4" class="strong">Paid total</td><td data-label="Amount" class="num strong"><?= money($inv['paid']) ?></td><td colspan="2"></td></tr></tfoot><?php endif; ?>
        </table>
      </div>
    </div>

    <?php if ($history): ?>
    <div class="card"><div class="card-head"><h2>Status history</h2></div><div class="card-body">
      <ul class="timeline">
        <?php foreach ($history as $h): ?>
          <li><b><?= e($h['description']) ?></b>: <?= $h['from_name'] ? color_badge($h['from_name'], $h['from_color']) . ' &rarr; ' : '' ?><?= color_badge($h['to_name'], $h['to_color']) ?>
            <div class="muted small"><?= dmy($h['created_at'], true) ?> &middot; <?= e($h['actor_name'] ?? '-') ?><?= $h['tailor_name'] ? ' &middot; Tailor: ' . e($h['tailor_name']) . ' (' . money($h['tailor_amount']) . ')' : '' ?><?= $h['cutter_name'] ? ' &middot; Cutter: ' . e($h['cutter_name']) . ' (' . money($h['cutter_amount']) . ')' : '' ?><?= $h['notes'] ? ' &middot; ' . e($h['notes']) : '' ?></div></li>
        <?php endforeach; ?>
      </ul>
    </div></div>
    <?php endif; ?>

    <?php if ($rental_events): ?>
    <div class="card"><div class="card-head"><h2>Rental history</h2></div><div class="card-body">
      <ul class="timeline">
        <?php foreach ($rental_events as $ev): ?>
          <li><b><?= e(RentalService::EVENTS[$ev['event_type']] ?? $ev['event_type']) ?></b><?= (float)$ev['amount'] ? ' &middot; ' . money($ev['amount']) : '' ?> &middot; <?= in_array($ev['event_type'], ['nic_received', 'nic_returned'], true) ? 'Invoice' : e($ev['description']) ?>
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
          <?php if ($isRent): ?><tr><td>Deposits (held)</td><td><?= money($inv['deposit_total']) ?> <span class="muted small">(<?= money($depTotals['held']) ?>)</span></td></tr><?php endif; ?>
        </table>
      </div>
    </div>
    <div class="card">
      <div class="card-head"><h2>Customer</h2></div>
      <div class="card-body">
        <dl class="kv">
          <dt>Name</dt><dd><?php if ($inv['customer_id']): ?><a href="<?= url('customers/view', ['id' => $inv['customer_id']]) ?>"><?= e($inv['customer_name']) ?></a><?php else: ?>Walk-in<?php endif; ?></dd>
          <dt>Mobile</dt><dd><?= e($inv['customer_mobile'] ?: '-') ?></dd>
          <dt>NIC</dt><dd class="mono"><?= e(mask_nic($inv['customer_nic']) ?: '-') ?></dd>
          <?php if ($inv['customer_address']): ?><dt>Address</dt><dd><?= e($inv['customer_address']) ?></dd><?php endif; ?>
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
    <div class="field col-6"><label class="req">Payment date</label><input type="date" name="paid_at" value="<?= today() ?>" max="<?= today() ?>" required></div>
    <div class="field col-6"><label>Method</label><select name="method"><?php foreach (InvoiceService::PAYMENT_METHODS as $k => $v): ?><option value="<?= $k ?>"><?= e($v) ?></option><?php endforeach; ?></select></div>
    <div class="field col-6"><label>Reference</label><input name="reference" placeholder="Optional"></div>
  </div><p class="hint">Balance due: <?= money($inv['balance'], true) ?>. Use the real receipt date; the daily summary counts receipts by this date.</p></div>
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

<?php if ($canDelete): ?>
<dialog class="modal" id="deleteModal"><form method="post" action="<?= url('invoices/delete') ?>">
  <?= csrf_field() ?><input type="hidden" name="id" value="<?= $inv['id'] ?>">
  <div class="modal-head"><h3>Delete <?= e($inv['invoice_no']) ?></h3><button type="button" class="btn btn-sm btn-icon" data-close><?= icon('x') ?></button></div>
  <div class="modal-body">
    <p class="small"><?= $active ? 'This invoice is <b>active</b>. Its stock and bookings are reversed first, then the invoice is removed permanently.' : 'This invoice is <b>cancelled</b>. Its stock was already returned when it was cancelled, so nothing is restored again.' ?></p>
    <p class="muted small">Receipts must be reversed, held deposits returned, the NIC returned and tailor/cutter payments cancelled before deleting. The deletion is kept in the audit log. Use Cancel instead if you want to keep the record.</p>
    <div class="field"><label class="req">Reason</label><input name="reason" required maxlength="255"></div></div>
  <div class="modal-foot"><button type="button" class="btn" data-close>Close</button><button class="btn btn-danger" data-once><?= icon('trash') ?>Delete permanently</button></div>
</form></dialog>
<?php endif; ?>

<?php if ($active && can('orders.status') && $isTailoring): ?>
<dialog class="modal" id="statusModal"><form method="post" action="<?= url('production/status') ?>">
  <?= csrf_field() ?><input type="hidden" name="item_id" id="stItem"><input type="hidden" name="back" value="<?= e($back) ?>">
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

<?php if ($isRent && can('orders.status')): ?>
<dialog class="modal" id="depositModal"><form method="post" action="<?= url('rentals/event') ?>">
  <?= csrf_field() ?><input type="hidden" name="item_id" id="dpItem"><input type="hidden" name="event_type" id="dpType"><input type="hidden" name="back" value="<?= e($back) ?>">
  <div class="modal-head"><h3 id="dpTitle">Deposit</h3><button type="button" class="btn btn-sm btn-icon" data-close><?= icon('x') ?></button></div>
  <div class="modal-body"><p class="muted small" id="dpDesc"></p><div class="form-grid">
    <div class="field col-6"><label class="req">Amount</label><input type="number" step="0.01" min="0.01" name="amount" id="dpAmount" required></div>
    <div class="field col-6"><label>Notes</label><input name="notes" maxlength="255" placeholder="Cash / bank, condition..."></div>
  </div><p class="hint">The date and time are recorded automatically.</p></div>
  <div class="modal-foot"><button type="button" class="btn" data-close>Close</button><button class="btn btn-primary" data-once>Save</button></div>
</form></dialog>
<?php endif; ?>

<?php if ($active && can('orders.status') && $isRent): ?>
<dialog class="modal" id="rentalModal">
  <div class="modal-head"><h3><span id="rtDesc"></span></h3><button type="button" class="btn btn-sm btn-icon" data-close><?= icon('x') ?></button></div>
  <div class="modal-body">
    <form method="post" action="<?= url('rentals/status') ?>" style="margin-bottom:14px">
      <?= csrf_field() ?><input type="hidden" name="item_id" class="rtItem"><input type="hidden" name="back" value="<?= e($back) ?>">
      <h4 style="margin-bottom:6px">Booking status <span class="muted small" id="rtHeld"></span></h4>
      <div class="form-grid">
        <div class="field col-6"><select name="status" id="rtStatus"><?php foreach (RentalService::STATUSES as $k => $v): ?><option value="<?= $k ?>"><?= e($v) ?></option><?php endforeach; ?></select></div>
        <div class="field col-6"><input name="condition" placeholder="Condition on return (optional)"></div>
        <div class="field col-12"><input name="notes" placeholder="Notes"></div>
      </div>
      <div style="text-align:right;margin-top:8px"><button class="btn btn-primary btn-sm" data-once>Update status</button></div>
    </form>
    <form method="post" action="<?= url('rentals/event') ?>">
      <?= csrf_field() ?><input type="hidden" name="item_id" class="rtItem"><input type="hidden" name="event_type" value="damage_fee"><input type="hidden" name="back" value="<?= e($back) ?>">
      <h4 style="margin-bottom:6px">Damage / late fee</h4>
      <div class="form-grid">
        <div class="field col-6"><input type="number" step="0.01" min="0.01" name="amount" placeholder="Amount" required></div>
        <div class="field col-6"><input name="notes" placeholder="Reason"></div>
      </div>
      <div style="text-align:right;margin-top:8px"><button class="btn btn-sm" data-once>Record fee</button></div>
    </form>
    <p class="hint">Deposits and the NIC are handled in the Rental custody section.</p>
  </div>
</dialog>
<?php endif; ?>
