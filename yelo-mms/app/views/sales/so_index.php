<?php
$a = Auth::can('sales_orders.create') ? '<a class="btn btn-primary" href="' . e(url('sales-orders/create')) . '">' . icon('plus') . 'New sales order</a>' : '';
partial('page_head', ['title' => 'Sales orders', 'crumbs' => ['Sales' => null, 'Sales orders' => null], 'actions' => $a]); ?>
<div class="card">
  <form class="filters" method="get"><input type="hidden" name="r" value="sales-orders">
    <div class="field grow"><label>Search</label><div class="search-wrap"><?= icon('search') ?><input class="input" type="search" name="q" value="<?= e(input('q')) ?>" placeholder="Order no or customer"></div></div>
    <div class="field"><label>Route</label><select class="input" name="route_id" data-search data-autosubmit><?= select_options(lookup('routes'), input('route_id'), 'id', 'name', true, 'All') ?></select></div>
    <div class="field"><label>Month</label><input class="input" type="month" name="month" value="<?= e(input('month')) ?>" data-autosubmit></div>
    <div class="field"><label>Status</label><select class="input" name="status" data-autosubmit><?= select_options(['open' => 'Open', 'linked' => 'Linked to sheet', 'cancelled' => 'Cancelled'], input('status'), 'id', 'name', true, 'All') ?></select></div>
    <div class="field"><label>&nbsp;</label><button class="btn">Filter</button></div></form>
  <div class="table-wrap"><table class="tbl"><thead><tr><th>Order no</th><th>Month</th><th>Route</th><th>Customer</th><th class="num">Lines</th><th class="num">Qty</th><th>Order sheet</th><th>Status</th></tr></thead><tbody>
  <?php if (!$page['rows']) partial('empty', ['cols' => 8]); foreach ($page['rows'] as $o): ?>
    <tr><td><a href="<?= e(url('sales-orders/show', ['id' => $o['id']])) ?>"><b><?= e($o['order_no']) ?></b></a></td><td><?= e($o['order_month']) ?></td><td><?= e($o['route_code']) ?></td><td><?= $o['customer_id'] ? e($o['customer_code'] . ' ' . $o['customer_name']) : '<span class="muted">Route order</span>' ?></td><td class="num"><?= (int)$o['line_count'] ?></td><td class="num"><?= qty($o['total_qty']) ?></td>
      <td><?= $o['sheet_id'] ? '<a href="' . e(url('order-sheets/show', ['id' => $o['sheet_id']])) . '">' . e($o['order_sheet_no']) . '</a>' : '' ?></td><td><?= status_badge($o['status']) ?></td></tr>
  <?php endforeach; ?></tbody></table></div><?php partial('pager', ['page' => $page]); ?>
</div>
