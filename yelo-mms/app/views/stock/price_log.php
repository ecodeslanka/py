<?php
$a = Auth::can('price_log.export') ? '<a class="btn" href="?' . e(http_build_query(query_except([], ['export' => 1]))) . '">' . icon('download') . 'Export</a>' : '';
partial('page_head', ['title' => 'Price change log', 'crumbs' => ['Stock' => null, 'Price log' => null], 'actions' => $a]);
$alert = PriceService::alertPct(); ?>
<div class="card">
  <form class="filters" method="get"><input type="hidden" name="r" value="price-log">
    <div class="field grow"><label>Search</label><input class="input" type="search" name="q" value="<?= e(input('q')) ?>" placeholder="Item or reference"></div>
    <div class="field"><label>Source</label><select class="input" name="source" data-autosubmit><option value="">All</option><?php foreach ($sources as $s): ?><option <?= input('source') === $s ? 'selected' : '' ?>><?= e($s) ?></option><?php endforeach; ?></select></div>
    <div class="field"><label>Status</label><select class="input" name="status" data-autosubmit><?= select_options(['applied' => 'Applied', 'pending approval' => 'Pending approval', 'rejected' => 'Rejected'], input('status'), 'id', 'name', true, 'All') ?></select></div>
    <div class="field"><label>From</label><input class="input" type="date" name="from" value="<?= e(input('from')) ?>"></div>
    <div class="field"><label>To</label><input class="input" type="date" name="to" value="<?= e(input('to')) ?>"></div>
    <div class="field"><label>&nbsp;</label><label class="check"><input type="checkbox" name="alert" value="1" <?= input('alert') ? 'checked' : '' ?> data-autosubmit> Above <?= e($alert) ?>% only</label></div>
    <div class="field"><label>&nbsp;</label><button class="btn">Filter</button></div>
  </form>
  <div class="table-wrap"><table class="tbl">
    <thead><tr><th>Date</th><th>Item</th><th>Batch</th><th>Price type</th><th class="num">Old</th><th class="num">New</th><th class="num">Change</th><th>Source</th><th>Reference</th><th class="hide-md">Reason</th><th>Status</th><th>User</th><th></th></tr></thead>
    <tbody>
    <?php if (!$page['rows']) partial('empty', ['cols' => 13]); ?>
    <?php foreach ($page['rows'] as $l): ?>
      <tr><td class="nowrap"><?= e(fdate($l['created_at'], 'Y-m-d H:i')) ?></td><td><a href="<?= e(url('items/show', ['id' => $l['item_id'], 'tab' => 'prices'])) ?>"><?= e($l['item_code']) ?></a></td><td class="nowrap"><?= e($l['batch_no']) ?></td><td><?= e($l['price_type']) ?></td><td class="num"><?= money($l['old_price']) ?></td><td class="num"><?= money($l['new_price']) ?></td>
        <td class="num <?= abs((float)$l['change_pct']) > $alert ? 'text-red strong' : '' ?>"><?= number_format((float)$l['change_pct'], 2) ?>%</td><td><?= e($l['source']) ?></td><td><?= e($l['reference_no']) ?></td><td class="hide-md small"><?= e($l['reason']) ?></td><td><?= status_badge($l['status']) ?></td><td><?= e($l['user']) ?><?= $l['approver'] && $l['status'] !== 'applied' || ($l['approver'] && $l['approved_by'] != $l['created_by']) ? '<div class="small muted">by ' . e($l['approver']) . '</div>' : '' ?></td>
        <td><?php if ($l['status'] === 'pending approval' && Auth::can('price_log.approve')): ?><div class="row-actions">
          <form method="post" action="<?= e(url('price-log/approve-price')) ?>" data-confirm="Apply this <?= e($l['price_type']) ?> price (<?= money($l['old_price']) ?> → <?= money($l['new_price']) ?>)?" data-tone="info" data-ok="Approve"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$l['id'] ?>"><button class="icon-btn" title="Approve"><?= icon('check') ?></button></form>
          <form method="post" action="<?= e(url('price-log/reject-price')) ?>" data-confirm="Reject this price change?" data-reason="note" data-ok="Reject"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$l['id'] ?>"><button class="icon-btn" title="Reject"><?= icon('x') ?></button></form>
        </div><?php endif; ?></td></tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
  <?php partial('pager', ['page' => $page]); ?>
</div>
