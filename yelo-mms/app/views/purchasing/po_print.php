<div class="meta"><div><span>PO no</span><b><?= e($po['po_no']) ?></b></div><div><span>Date</span><b><?= e($po['po_date']) ?></b></div><div><span>Supplier</span><b><?= e($po['supplier_name']) ?></b></div><div><span>Expected</span><b><?= e($po['expected_date']) ?></b></div></div>
<table><thead><tr><th>#</th><th>Item</th><th class="num">Qty</th><th class="num">Price</th><th class="num">Total</th></tr></thead><tbody>
<?php foreach ($lines as $i => $l): ?><tr><td><?= $i + 1 ?></td><td><?= e($l['item_code'] . ' ' . $l['item_name']) ?></td><td class="num"><?= qty($l['qty']) ?></td><td class="num"><?= money($l['price']) ?></td><td class="num"><?= money($l['qty'] * $l['price']) ?></td></tr><?php endforeach; ?>
</tbody><tfoot><tr><td colspan="4" class="num">Total</td><td class="num"><?= money($po['total']) ?></td></tr></tfoot></table>
<?php if ($po['remarks']): ?><p><?= e($po['remarks']) ?></p><?php endif; ?>
<div class="signs"><div>Prepared by</div><div>Approved by</div><div>Supplier acceptance</div></div>
