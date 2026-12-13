<?php
$a = Auth::can('unloading.export') ? '<a class="btn" href="?' . e(http_build_query(query_except([], ['export' => 1]))) . '">' . icon('download') . 'Export</a>' : '';
partial('page_head', ['title' => 'Unloading', 'crumbs' => ['Loading' => null, 'Unloading' => null], 'actions' => $a]); ?>
<div class="card">
  <div class="tabs">
    <a class="<?= $tab === 'waiting' ? 'active' : '' ?>" href="<?= e(url('unloading', ['tab' => 'waiting'])) ?>">Waiting to unload <span class="badge badge-amber"><?= (int)($counts['stock_out_processed'] ?? 0) ?></span></a>
    <a class="<?= $tab === 'unloaded' ? 'active' : '' ?>" href="<?= e(url('unloading', ['tab' => 'unloaded'])) ?>">Unloaded, to complete <span class="badge badge-purple"><?= (int)($counts['unloaded'] ?? 0) ?></span></a>
    <a class="<?= $tab === 'completed' ? 'active' : '' ?>" href="<?= e(url('unloading', ['tab' => 'completed'])) ?>">Completed</a>
  </div>
  <form class="filters" method="get"><input type="hidden" name="r" value="unloading"><input type="hidden" name="tab" value="<?= e($tab) ?>">
    <div class="field"><label>Route</label><select class="input" name="route_id" data-search data-autosubmit><?= select_options(lookup('routes'), input('route_id'), 'id', 'name', true, 'All') ?></select></div>
    <div class="field"><label>Month</label><input class="input" type="month" name="month" value="<?= e(input('month')) ?>" data-autosubmit></div>
    <div class="field"><label>&nbsp;</label><button class="btn">Filter</button></div></form>
  <div class="table-wrap"><table class="tbl"><thead><tr><th>Sheet no</th><th>Month</th><th>Route</th><th>Stock out</th><th class="num">Loading</th><th class="num">Unload</th><th class="num">Damage</th><th class="num">Remain</th><th>Status</th><th></th></tr></thead><tbody>
  <?php if (!$page['rows']) partial('empty', ['cols' => 10, 'text' => $tab === 'waiting' ? 'No vehicle is waiting to be unloaded.' : 'Nothing here.']); foreach ($page['rows'] as $s): ?>
    <tr><td><a href="<?= e(url('order-sheets/show', ['id' => $s['id']])) ?>"><b><?= e($s['order_sheet_no']) ?></b></a></td><td><?= e($s['order_month']) ?></td><td><?= e($s['route_code']) ?> <span class="muted"><?= e($s['route_name']) ?></span></td><td class="small"><?= e(fdate($s['stock_out_at'], 'Y-m-d H:i')) ?></td>
      <td class="num"><?= qty($s['loading_total']) ?></td><td class="num"><?= $s['status'] !== 'stock_out_processed' ? qty($s['unload_total']) : '' ?></td><td class="num <?= $s['damage_total'] ? 'text-red' : '' ?>"><?= $s['status'] !== 'stock_out_processed' ? qty($s['damage_total']) : '' ?></td><td class="num"><?= $s['status'] !== 'stock_out_processed' ? qty($s['remain_total']) : '' ?></td><td><?= status_badge($s['status']) ?></td>
      <td class="nowrap"><?php if ($s['status'] === 'stock_out_processed' && Auth::can('unloading.create')): ?><a class="btn btn-sm btn-primary" href="<?= e(url('unloading/entry', ['id' => $s['id']])) ?>"><?= icon('download') ?>Unload</a><?php elseif ($s['status'] === 'unloaded' && Auth::can('unloading.approve')): ?><form method="post" action="<?= e(url('unloading/complete')) ?>" class="inline" data-confirm="Complete <?= e($s['order_sheet_no']) ?>?" data-tone="info" data-ok="Complete"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$s['id'] ?>"><button class="btn btn-sm btn-success"><?= icon('check') ?>Complete</button></form><?php endif; ?></td></tr>
  <?php endforeach; ?></tbody></table></div><?php partial('pager', ['page' => $page]); ?>
</div>
