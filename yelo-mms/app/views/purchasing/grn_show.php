<?php
$a = '<a class="btn" target="_blank" href="' . e(url('grn/print', ['id' => $g['id']])) . '">' . icon('printer') . 'Print</a>';
if ($g['status'] === 'draft') {
    if (Auth::can('grn.delete')) $a .= '<form method="post" action="' . e(url('grn/delete')) . '" class="inline" data-confirm="Delete draft ' . e($g['grn_no']) . '?">' . csrf_field() . '<input type="hidden" name="id" value="' . (int)$g['id'] . '"><button class="btn btn-danger">' . icon('trash') . 'Delete</button></form>';
    if (Auth::can('grn.edit')) $a .= '<a class="btn" href="' . e(url('grn/edit', ['id' => $g['id']])) . '">' . icon('edit') . 'Edit</a>';
    if (Auth::can('grn.approve')) $a .= '<form method="post" action="' . e(url('grn/post')) . '" class="inline" data-confirm="Post GRN ' . e($g['grn_no']) . '?" data-confirm-text="Stock, batches, price log and the supplier ledger will be updated. A posted GRN is read only." data-tone="info" data-ok="Post GRN">' . csrf_field() . '<input type="hidden" name="id" value="' . (int)$g['id'] . '"><button class="btn btn-success">' . icon('send') . 'Post GRN</button></form>';
}
if ($g['status'] === 'posted' && Auth::can('grn.reverse')) {
    $a .= '<form method="post" action="' . e(url('grn/reverse')) . '" class="inline" data-confirm="Cancel GRN ' . e($g['grn_no']) . '?" data-reason="1" data-ok="Cancel GRN">' . csrf_field() . '<input type="hidden" name="id" value="' . (int)$g['id'] . '"><button class="btn btn-danger">' . icon('undo') . 'Cancel GRN</button></form>';
}
if ($g['status'] === 'posted' && (float)$g['balance_amount'] > 0 && Auth::can('supplier_payments.create')) {
    $a .= '<a class="btn btn-primary" href="' . e(url('supplier-payments/create', ['supplier_id' => $g['supplier_id']])) . '">' . icon('dollar') . 'Pay</a>';
}
partial('page_head', ['title' => 'GRN ' . $g['grn_no'], 'crumbs' => ['GRN' => url('grn'), $g['grn_no'] => null], 'actions' => $a]);
$diff = round((float)$g['net_amount'] - (float)$g['supplier_invoice_total'], 2);
?>
<?php if ($g['status'] === 'draft' && $diff != 0.0): ?><div class="alert alert-warning"><?= icon('alert') ?><span>Net total <?= money($g['net_amount']) ?> does not match the supplier invoice total <?= money($g['supplier_invoice_total']) ?> (difference <?= money($diff) ?>). Edit the GRN before posting.</span></div><?php endif; ?>
<div class="card"><div class="card-body"><div class="dl">
  <div><span>Supplier</span><b><a href="<?= e(url('suppliers/show', ['id' => $g['supplier_id']])) ?>"><?= e($g['supplier_name']) ?></a></b></div>
  <div><span>Supplier invoice</span><b><?= e($g['supplier_invoice_no']) ?> · <?= e($g['supplier_invoice_date']) ?></b></div>
  <div><span>GRN date</span><b><?= e($g['grn_date']) ?></b></div>
  <div><span>Status</span><b><?= status_badge($g['status']) ?> <?= $g['status'] === 'posted' ? status_badge($g['payment_status']) : '' ?></b></div>
  <div><span>Received by</span><b><?= e($g['received_by'] ?: '—') ?></b></div>
  <div><span>PO ref</span><b><?= e($g['po_ref'] ?: '—') ?></b></div>
  <div><span>Due date</span><b><?= e($g['due_date'] ?: '—') ?></b></div>
  <div><span>Attachment</span><b><?= $g['attachment_path'] ? '<a target="_blank" href="' . e(url('grn/attachment', ['id' => $g['id']])) . '">' . icon('log') . ' View invoice</a>' : '—' ?></b></div>
  <?php if ($g['remarks']): ?><div style="grid-column:1/-1"><span>Remarks</span><b><?= e($g['remarks']) ?></b></div><?php endif; ?>
</div></div></div>
<div class="card"><div class="table-wrap"><table class="tbl">
  <thead><tr><th>Item</th><th>Batch</th><th class="num">Qty</th><th class="num">Free</th><th class="num">Price</th><th class="num">Discount</th><th class="num">Line total</th><th class="num">Landed cost</th><th class="num">Last price</th><th class="num">Change</th><th class="num">Assortment</th><th class="num">Ready cash</th></tr></thead>
  <tbody><?php foreach ($lines as $l): $chg = $l['last_purchase_price'] > 0 ? ($l['purchase_price'] - $l['last_purchase_price']) / $l['last_purchase_price'] * 100 : 0; ?>
    <tr><td><?= e($l['item_code']) ?> <span class="muted"><?= e($l['item_name']) ?></span></td><td><?= e($l['batch_no'] ?: '—') ?></td><td class="num"><?= qty($l['qty']) ?></td><td class="num"><?= qty($l['free_qty']) ?></td><td class="num"><?= money($l['purchase_price']) ?></td><td class="num"><?= money($l['discount']) ?></td><td class="num"><?= money($l['line_total']) ?></td><td class="num"><?= money($l['landed_cost']) ?></td><td class="num muted"><?= money($l['last_purchase_price']) ?></td>
      <td class="num <?= abs($chg) > $alert ? 'text-red strong' : 'muted' ?>"><?= $l['last_purchase_price'] > 0 ? number_format($chg, 1) . '%' : '' ?></td><td class="num"><?= money($l['assortment_price']) ?></td><td class="num"><?= money($l['ready_cash_price']) ?></td></tr>
  <?php endforeach; ?></tbody>
  <tfoot>
    <tr><td colspan="6" class="right">Gross</td><td class="num"><?= money($g['gross_amount']) ?></td><td colspan="5"></td></tr>
    <tr><td colspan="6" class="right">Invoice discount / tax (<?= e($g['tax_pct']) ?>%) / other charges</td><td class="num"><?= money(-$g['discount_amount']) ?> / <?= money($g['tax_amount']) ?> / <?= money($g['other_charges']) ?></td><td colspan="5"></td></tr>
    <tr><td colspan="6" class="right">Net amount (invoice total <?= money($g['supplier_invoice_total']) ?>)</td><td class="num"><?= money($g['net_amount']) ?></td><td colspan="5"></td></tr>
    <?php if ($g['status'] === 'posted'): ?><tr><td colspan="6" class="right">Paid / balance</td><td class="num"><?= money($g['paid_amount']) ?> / <?= money($g['balance_amount']) ?></td><td colspan="5"></td></tr><?php endif; ?>
  </tfoot>
</table></div></div>
<?php if ($payments): ?><div class="card"><div class="card-head"><h3>Payments</h3></div><table class="tbl"><tbody><?php foreach ($payments as $p): ?><tr><td><?= e($p['payment_no']) ?></td><td><?= e($p['payment_date']) ?></td><td><?= e($p['method']) ?></td><td class="num"><?= money($p['amount']) ?></td></tr><?php endforeach; ?></tbody></table></div><?php endif; ?>
