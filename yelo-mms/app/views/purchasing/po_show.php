<?php
$a = '<a class="btn" target="_blank" href="' . e(url('purchase-orders/show', ['id' => $po['id'], 'print' => 1])) . '">' . icon('printer') . 'Print</a>';
$st = $po['status'];
$btn = fn($to, $label, $cls = 'btn') => '<form class="inline" method="post" action="' . e(url('purchase-orders/approve')) . '" data-confirm="Mark ' . e($po['po_no']) . ' as ' . $to . '?" data-tone="info">' . csrf_field() . '<input type="hidden" name="id" value="' . (int)$po['id'] . '"><input type="hidden" name="to" value="' . $to . '"><button class="' . $cls . '">' . e($label) . '</button></form>';
if (Auth::can('purchase_orders.approve')) {
    if ($st === 'draft') $a .= $btn('sent', 'Mark as sent', 'btn btn-primary');
    if (in_array($st, ['draft', 'sent'], true)) $a .= $btn('cancelled', 'Cancel PO', 'btn btn-danger');
    if ($st === 'sent') $a .= $btn('closed', 'Close');
}
if (in_array($st, ['draft', 'sent'], true) && Auth::can('purchase_orders.edit')) $a .= '<a class="btn" href="' . e(url('purchase-orders/edit', ['id' => $po['id']])) . '">' . icon('edit') . 'Edit</a>';
if (in_array($st, ['draft', 'sent'], true) && Auth::can('grn.create')) $a .= '<a class="btn btn-success" href="' . e(url('grn/create', ['po_id' => $po['id']])) . '">' . icon('package') . 'Receive (GRN)</a>';
if (Auth::can('purchase_orders.delete') && $st !== 'closed') $a .= '<form class="inline" method="post" action="' . e(url('purchase-orders/delete')) . '" data-confirm="Delete ' . e($po['po_no']) . '?">' . csrf_field() . '<input type="hidden" name="id" value="' . (int)$po['id'] . '"><button class="btn btn-danger">' . icon('trash') . '</button></form>';
partial('page_head', ['title' => $po['po_no'], 'crumbs' => ['Purchase orders' => url('purchase-orders'), $po['po_no'] => null], 'actions' => $a]);
?>
<div class="card"><div class="card-body"><div class="dl"><div><span>Supplier</span><b><?= e($po['supplier_name']) ?></b></div><div><span>PO date</span><b><?= e($po['po_date']) ?></b></div><div><span>Expected</span><b><?= e($po['expected_date'] ?: '—') ?></b></div><div><span>Status</span><b><?= status_badge($st) ?></b></div></div></div>
<div class="table-wrap"><table class="tbl"><thead><tr><th>Item</th><th class="num">Ordered</th><th class="num">Received</th><th class="num">Pending</th><th class="num">Price</th><th class="num">Total</th></tr></thead><tbody>
<?php foreach ($lines as $l): ?><tr><td><?= e($l['item_code'] . ' ' . $l['item_name']) ?></td><td class="num"><?= qty($l['qty']) ?></td><td class="num"><?= qty($l['received_qty']) ?></td><td class="num <?= $l['qty'] > $l['received_qty'] ? 'text-amber strong' : '' ?>"><?= qty(max(0, $l['qty'] - $l['received_qty'])) ?></td><td class="num"><?= money($l['price']) ?></td><td class="num"><?= money($l['qty'] * $l['price']) ?></td></tr><?php endforeach; ?>
</tbody><tfoot><tr><td colspan="5" class="right">Total</td><td class="num"><?= money($po['total']) ?></td></tr></tfoot></table></div></div>
