<div class="meta">
  <div><span>GRN no</span><b><?= e($g['grn_no']) ?></b></div>
  <div><span>GRN date</span><b><?= e($g['grn_date']) ?></b></div>
  <div><span>Supplier</span><b><?= e($g['supplier_code'] . ' ' . $g['supplier_name']) ?></b></div>
  <div><span>Supplier invoice</span><b><?= e($g['supplier_invoice_no']) ?> (<?= e($g['supplier_invoice_date']) ?>)</b></div>
  <div><span>Status</span><b><?= e(ucfirst($g['status'])) ?></b></div>
  <div><span>Received by</span><b><?= e($g['received_by']) ?></b></div>
  <div><span>PO ref</span><b><?= e($g['po_ref']) ?></b></div>
  <div><span>Due date</span><b><?= e($g['due_date']) ?></b></div>
</div>
<table>
  <thead><tr><th>#</th><th>Item</th><th>Batch</th><th class="num">Qty</th><th class="num">Free</th><th class="num">Price</th><th class="num">Disc.</th><th class="num">Total</th></tr></thead>
  <tbody><?php foreach ($lines as $i => $l): ?><tr><td><?= $i + 1 ?></td><td><?= e($l['item_code'] . ' ' . $l['item_name']) ?></td><td><?= e($l['batch_no']) ?></td><td class="num"><?= qty($l['qty']) ?></td><td class="num"><?= qty($l['free_qty']) ?></td><td class="num"><?= money($l['purchase_price']) ?></td><td class="num"><?= money($l['discount']) ?></td><td class="num"><?= money($l['line_total']) ?></td></tr><?php endforeach; ?></tbody>
  <tfoot>
    <tr><td colspan="7" class="num">Gross</td><td class="num"><?= money($g['gross_amount']) ?></td></tr>
    <tr><td colspan="7" class="num">Discount</td><td class="num"><?= money($g['discount_amount']) ?></td></tr>
    <tr><td colspan="7" class="num">Tax (<?= e($g['tax_pct']) ?>%)</td><td class="num"><?= money($g['tax_amount']) ?></td></tr>
    <tr><td colspan="7" class="num">Other charges</td><td class="num"><?= money($g['other_charges']) ?></td></tr>
    <tr><td colspan="7" class="num">Net</td><td class="num"><?= money($g['net_amount']) ?></td></tr>
  </tfoot>
</table>
<div class="signs"><div>Received by</div><div>Checked by</div><div>Approved by</div></div>
