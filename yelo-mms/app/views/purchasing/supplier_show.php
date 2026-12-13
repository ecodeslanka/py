<?php
$a = '';
if (Auth::can('grn.create')) $a .= '<a class="btn" href="' . e(url('grn/create', ['supplier_id' => $s['id']])) . '">' . icon('package') . 'New GRN</a>';
if (Auth::can('supplier_payments.create')) $a .= '<a class="btn" href="' . e(url('supplier-payments/create', ['supplier_id' => $s['id']])) . '">' . icon('dollar') . 'Pay</a>';
if (Auth::can('suppliers.edit')) $a .= '<a class="btn btn-primary" href="' . e(url('suppliers/edit', ['id' => $s['id']])) . '">' . icon('edit') . 'Edit</a>';
partial('page_head', ['title' => $s['supplier_name'], 'crumbs' => ['Suppliers' => url('suppliers'), $s['supplier_code'] => null], 'actions' => $a]);
$tabs = ['details' => 'Details', 'grns' => 'GRNs', 'items' => 'Items supplied', 'returns' => 'Returns', 'payments' => 'Payments'];
if (Auth::can('supplier_ledger.view')) $tabs['ledger'] = 'Ledger';
?>
<div class="grid grid-3 mb">
  <div class="stat tone-red"><div class="stat-ic"><?= icon('dollar') ?></div><div><div class="stat-label">Payable balance</div><div class="stat-value"><?= money($summary['balance']) ?></div></div></div>
  <div class="stat tone-amber"><div class="stat-ic"><?= icon('alert') ?></div><div><div class="stat-label">Overdue</div><div class="stat-value"><?= money($summary['overdue']) ?></div></div></div>
  <div class="stat tone-blue"><div class="stat-ic"><?= icon('package') ?></div><div><div class="stat-label">Posted GRNs</div><div class="stat-value"><?= (int)$summary['grns'] ?></div></div></div>
</div>
<div class="card">
  <div class="tabs"><?php foreach ($tabs as $k => $l): ?><a class="<?= $tab === $k ? 'active' : '' ?>" href="<?= e(url('suppliers/show', ['id' => $s['id'], 'tab' => $k])) ?>"><?= e($l) ?></a><?php endforeach; ?></div>
  <?php if ($tab === 'details'): ?>
    <div class="card-body"><div class="dl">
      <?php foreach (['supplier_code' => 'Code', 'contact_person' => 'Contact person', 'contact1' => 'Phone 1', 'contact2' => 'Phone 2', 'email' => 'Email', 'address' => 'Address', 'br_no' => 'BR no', 'vat_no' => 'VAT / TIN', 'credit_days' => 'Credit days', 'credit_limit' => 'Credit limit', 'opening_balance' => 'Opening balance', 'opening_date' => 'Opening date', 'bank_name' => 'Bank', 'bank_branch' => 'Bank branch', 'account_name' => 'Account name', 'account_no' => 'Account no'] as $k => $l): ?>
        <div><span><?= e($l) ?></span><b><?= e(in_array($k, ['credit_limit', 'opening_balance'], true) ? money($s[$k]) : ($s[$k] ?: '—')) ?></b></div>
      <?php endforeach; ?>
      <div><span>Status</span><b><?= status_badge((int)$s['is_active'] ? 'active' : 'inactive') ?></b></div>
    </div></div>
  <?php elseif ($tab === 'grns'): ?>
    <div class="table-wrap"><table class="tbl"><thead><tr><th>GRN</th><th>Date</th><th>Invoice</th><th class="num">Net</th><th class="num">Paid</th><th class="num">Balance</th><th>Due</th><th>Status</th></tr></thead><tbody>
      <?php if (!$data) partial('empty', ['cols' => 8]); foreach ($data as $g): ?><tr><td><a href="<?= e(url('grn/show', ['id' => $g['id']])) ?>"><?= e($g['grn_no']) ?></a></td><td><?= e($g['grn_date']) ?></td><td><?= e($g['supplier_invoice_no']) ?><?= $g['attachment_path'] ? ' <a target="_blank" href="' . e(url('grn/attachment', ['id' => $g['id']])) . '">' . icon('log') . '</a>' : '' ?></td><td class="num"><?= money($g['net_amount']) ?></td><td class="num"><?= money($g['paid_amount']) ?></td><td class="num"><?= money($g['balance_amount']) ?></td><td><?= e($g['due_date']) ?></td><td><?= status_badge($g['status']) ?> <?= $g['status'] === 'posted' ? status_badge($g['payment_status']) : '' ?></td></tr><?php endforeach; ?>
    </tbody></table></div>
  <?php elseif ($tab === 'items'): ?>
    <div class="table-wrap"><table class="tbl"><thead><tr><th>Item</th><th class="num">Total qty</th><th>Last GRN date</th><th class="num">Last price</th></tr></thead><tbody>
      <?php if (!$data) partial('empty', ['cols' => 4]); foreach ($data as $r): ?><tr><td><?= e($r['item_code'] . ' ' . $r['item_name']) ?></td><td class="num"><?= qty($r['qty']) ?></td><td><?= e($r['last_date']) ?></td><td class="num"><?= money($r['last_price']) ?></td></tr><?php endforeach; ?>
    </tbody></table></div>
  <?php elseif ($tab === 'returns'): ?>
    <div class="table-wrap"><table class="tbl"><thead><tr><th>Return no</th><th>Date</th><th>Reason</th><th class="num">Total</th><th>Status</th></tr></thead><tbody>
      <?php if (!$data) partial('empty', ['cols' => 5]); foreach ($data as $r): ?><tr><td><a href="<?= e(url('supplier-returns/show', ['id' => $r['id']])) ?>"><?= e($r['return_no']) ?></a></td><td><?= e($r['return_date']) ?></td><td><?= e($r['reason']) ?></td><td class="num"><?= money($r['total']) ?></td><td><?= status_badge($r['status']) ?></td></tr><?php endforeach; ?>
    </tbody></table></div>
  <?php elseif ($tab === 'payments'): ?>
    <div class="table-wrap"><table class="tbl"><thead><tr><th>Payment no</th><th>Date</th><th>Method</th><th>Cheque</th><th class="num">Amount</th></tr></thead><tbody>
      <?php if (!$data) partial('empty', ['cols' => 5]); foreach ($data as $r): ?><tr><td><a href="<?= e(url('supplier-payments/show', ['id' => $r['id']])) ?>"><?= e($r['payment_no']) ?></a></td><td><?= e($r['payment_date']) ?></td><td><?= e(ucfirst($r['method'])) ?></td><td><?= e(trim($r['cheque_no'] . ' ' . $r['cheque_date'])) ?></td><td class="num"><?= money($r['amount']) ?></td></tr><?php endforeach; ?>
    </tbody></table></div>
  <?php else: ?>
    <div class="table-wrap"><table class="tbl"><thead><tr><th>Date</th><th>Type</th><th>Reference</th><th>Remarks</th><th class="num">Debit</th><th class="num">Credit</th><th class="num">Balance</th></tr></thead><tbody>
      <?php if (!$data) partial('empty', ['cols' => 7]); foreach ($data as $r): ?><tr><td><?= e($r['entry_date']) ?></td><td><?= e(ucfirst($r['entry_type'])) ?></td><td><?= e($r['reference_no']) ?></td><td><?= e($r['remarks']) ?></td><td class="num"><?= (float)$r['debit'] ? money($r['debit']) : '' ?></td><td class="num"><?= (float)$r['credit'] ? money($r['credit']) : '' ?></td><td class="num strong"><?= money($r['balance_after']) ?></td></tr><?php endforeach; ?>
    </tbody></table></div>
  <?php endif; ?>
</div>
