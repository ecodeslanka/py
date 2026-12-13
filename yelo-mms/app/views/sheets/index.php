<?php
$a = '';
if (Auth::can('order_sheets.create')) $a .= '<a class="btn" href="' . e(url('order-sheets/bulk')) . '">' . icon('layers') . 'Bulk sheets</a><a class="btn btn-primary" href="' . e(url('order-sheets/create')) . '">' . icon('plus') . 'New order sheet</a>';
partial('page_head', ['title' => 'Order sheets', 'crumbs' => ['Loading' => null, 'Order sheets' => null], 'actions' => $a]); ?>
<div class="grid grid-6 mb">
  <?php $tones = ['pending' => 'gray', 'processed' => 'blue', 'stock_out_processed' => 'amber', 'unloaded' => 'purple', 'completed' => 'green'];
  foreach (OrderSheetsController::FLOW as $k => $label): ?>
    <a class="stat tone-<?= $tones[$k] ?>" href="?<?= e(http_build_query(query_except(['page'], ['status' => $k]))) ?>" style="<?= input('status') === $k ? 'border-color:var(--ink)' : '' ?>"><div class="stat-ic"><?= icon($k === 'completed' ? 'check' : ($k === 'pending' ? 'clipboard' : 'truck')) ?></div><div><div class="stat-label"><?= e($label) ?></div><div class="stat-value"><?= (int)($counts[$k] ?? 0) ?></div></div></a>
  <?php endforeach; ?>
  <a class="stat tone-gray" href="?<?= e(http_build_query(query_except(['page', 'status']))) ?>"><div class="stat-ic"><?= icon('layers') ?></div><div><div class="stat-label">All</div><div class="stat-value"><?= array_sum($counts) ?></div></div></a>
</div>
<div class="card">
  <form class="filters" method="get"><input type="hidden" name="r" value="order-sheets">
    <div class="field grow"><label>Search</label><div class="search-wrap"><?= icon('search') ?><input class="input" type="search" name="q" value="<?= e(input('q')) ?>" placeholder="Sheet no or route"></div></div>
    <div class="field"><label>Route</label><select class="input" name="route_id" data-search data-autosubmit><?= select_options(lookup('routes'), input('route_id'), 'id', 'name', true, 'All') ?></select></div>
    <div class="field"><label>Month</label><input class="input" type="month" name="month" value="<?= e(input('month')) ?>" data-autosubmit></div>
    <div class="field"><label>Status</label><select class="input" name="status" data-autosubmit><?= select_options(OrderSheetsController::FLOW, input('status'), 'id', 'name', true, 'All') ?></select></div>
    <div class="field"><label>&nbsp;</label><button class="btn">Filter</button></div></form>
  <div class="table-wrap"><table class="tbl"><thead><tr><th>Sheet no</th><th>Month</th><th>Route</th><th>Sales order</th><th class="num">Items</th><th class="num">Loading qty</th><th>Status</th><th class="hide-md">Updated</th><th></th></tr></thead><tbody>
  <?php if (!$page['rows']) partial('empty', ['cols' => 9]); foreach ($page['rows'] as $s): ?>
    <tr><td class="nowrap"><a href="<?= e(url('order-sheets/show', ['id' => $s['id']])) ?>"><b><?= e($s['order_sheet_no']) ?></b></a></td><td><?= e($s['order_month']) ?></td><td><?= e($s['route_code']) ?> <span class="muted"><?= e($s['route_name']) ?></span></td><td><?= e($s['order_no']) ?></td><td class="num"><?= (int)$s['line_count'] ?></td><td class="num"><?= qty($s['loading_total']) ?></td><td><?= status_badge($s['status']) ?></td><td class="hide-md small muted"><?= e(fdate($s['updated_at'], 'Y-m-d H:i')) ?></td>
      <td><div class="row-actions">
        <?php if ($s['status'] === 'pending' && Auth::can('order_sheets.edit')): ?><a class="icon-btn" title="Edit" href="<?= e(url('order-sheets/edit', ['id' => $s['id']])) ?>"><?= icon('edit') ?></a><?php endif; ?>
        <?php if ($s['status'] === 'stock_out_processed' && Auth::can('unloading.create')): ?><a class="icon-btn" title="Unload" href="<?= e(url('unloading/entry', ['id' => $s['id']])) ?>"><?= icon('download') ?></a><?php endif; ?>
        <a class="icon-btn" title="Print" target="_blank" href="<?= e(url('order-sheets/print', ['id' => $s['id']])) ?>"><?= icon('printer') ?></a>
      </div></td></tr>
  <?php endforeach; ?></tbody></table></div><?php partial('pager', ['page' => $page]); ?>
</div>
