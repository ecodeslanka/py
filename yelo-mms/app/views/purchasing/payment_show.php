<?php
$a = '';
if (!$p['deleted_at'] && Auth::can('supplier_payments.delete')) $a .= '<form class="inline" method="post" action="' . e(url('supplier-payments/delete')) . '" data-confirm="Cancel payment ' . e($p['payment_no']) . '?" data-reason="1">' . csrf_field() . '<input type="hidden" name="id" value="' . (int)$p['id'] . '"><button class="btn btn-danger">' . icon('undo') . 'Cancel payment</button></form>';
partial('page_head', ['title' => 'Payment ' . $p['payment_no'], 'crumbs' => ['Supplier payments' => url('supplier-payments'), $p['payment_no'] => null], 'actions' => $a]); ?>
<div class="card"><div class="card-body"><div class="dl">
  <div><span>Supplier</span><b><a href="<?= e(url('suppliers/show', ['id' => $p['supplier_id'], 'tab' => 'payments'])) ?>"><?= e($p['supplier_name']) ?></a></b></div><div><span>Date</span><b><?= e($p['payment_date']) ?></b></div><div><span>Method</span><b><?= e(ucfirst($p['method'])) ?></b></div><div><span>Amount</span><b><?= money($p['amount']) ?></b></div>
  <div><span>Cheque</span><b><?= e(trim($p['cheque_no'] . ' ' . $p['cheque_date']) ?: '—') ?></b></div><div><span>Bank</span><b><?= e($p['bank'] ?: '—') ?></b></div><div><span>Status</span><b><?= status_badge($p['status']) ?></b></div><div><span>Entered by</span><b><?= e($p['user']) ?></b></div>
  <?php if ($p['remarks']): ?><div style="grid-column:1/-1"><span>Remarks</span><b><?= e($p['remarks']) ?></b></div><?php endif; ?>
</div></div>
<table class="tbl"><thead><tr><th>Settles GRN</th><th>Supplier invoice</th><th class="num">Amount</th></tr></thead><tbody>
<?php if (!$alloc) partial('empty', ['cols' => 3, 'text' => 'Not allocated to invoices (advance).']); foreach ($alloc as $a): ?><tr><td><a href="<?= e(url('grn/show', ['id' => $a['grn_id']])) ?>"><?= e($a['grn_no']) ?></a></td><td><?= e($a['supplier_invoice_no']) ?></td><td class="num"><?= money($a['amount']) ?></td></tr><?php endforeach; ?>
</tbody></table></div>
