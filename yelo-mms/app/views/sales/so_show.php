<?php
$a = '';
if ($o['status'] === 'open' && Auth::can('order_sheets.create')) $a .= '<a class="btn btn-primary" href="' . e(url('order-sheets/create', ['so_id' => $o['id']])) . '">' . icon('clipboard') . 'Create order sheet</a>';
if ($o['status'] === 'open' && Auth::can('sales_orders.edit')) $a .= '<a class="btn" href="' . e(url('sales-orders/edit', ['id' => $o['id']])) . '">' . icon('edit') . 'Edit</a>';
partial('page_head', ['title' => 'Sales order ' . $o['order_no'], 'crumbs' => ['Sales orders' => url('sales-orders'), $o['order_no'] => null], 'actions' => $a]); ?>
<div class="card mb"><div class="card-body"><div class="dl">
  <div><span>Route</span><b><?= e($o['route_code'] . ' · ' . $o['route_name']) ?></b></div>
  <div><span>Customer</span><b><?= $o['customer_id'] ? e($o['customer_code'] . ' · ' . $o['customer_name']) : 'Route-level order' ?></b></div>
  <div><span>Month</span><b><?= e($o['order_month']) ?></b></div>
  <div><span>Status</span><b><?= status_badge($o['status']) ?><?= $sheet ? ' <a href="' . e(url('order-sheets/show', ['id' => $sheet['id']])) . '">' . e($sheet['order_sheet_no']) . '</a>' : '' ?></b></div>
  <div style="grid-column:span 3"><span>Remarks</span><b><?= e($o['remarks'] ?: '—') ?></b></div>
  <div><span>Created by</span><b><?= e($o['created_user']) ?></b></div>
</div></div></div>
<div class="card"><div class="table-wrap"><table class="tbl"><thead><tr><th>List no</th><th>Item</th><th class="num">Qty</th><th class="num">Multiplier</th><th class="num">Total</th><th>Sample</th></tr></thead><tbody>
<?php $t = 0; foreach ($lines as $l): $t += $l['qty'] * $l['qty_multiplier']; ?><tr><td><?= e($l['list_no']) ?></td><td><?= e($l['item_code']) ?> <span class="muted"><?= e($l['item_name']) ?></span></td><td class="num"><?= qty($l['qty']) ?></td><td class="num"><?= (int)$l['qty_multiplier'] ?></td><td class="num strong"><?= qty($l['qty'] * $l['qty_multiplier']) ?></td><td><?= e($l['sample_code']) ?></td></tr><?php endforeach; ?>
</tbody><tfoot><tr><th colspan="4" class="right">Total</th><th class="num"><?= qty($t) ?></th><th></th></tr></tfoot></table></div>
<?php if ($o['status'] === 'open' && Auth::can('sales_orders.delete')): ?><div class="pad"><form method="post" action="<?= e(url('sales-orders/cancel')) ?>" data-confirm="Cancel sales order <?= e($o['order_no']) ?>?" data-reason="1" data-ok="Cancel order"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$o['id'] ?>"><button class="btn btn-sm btn-danger"><?= icon('x') ?>Cancel order</button></form></div><?php endif; ?>
</div>
