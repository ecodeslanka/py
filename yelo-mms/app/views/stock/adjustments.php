<?php
$a = Auth::can('stock_adjustment.create') ? '<a class="btn btn-primary" href="' . e(url('adjustments/create')) . '">' . icon('plus') . 'New adjustment</a>' : '';
partial('page_head', ['title' => 'Stock adjustments', 'crumbs' => ['Stock' => null, 'Adjustments' => null], 'actions' => $a]); ?>
<div class="card">
  <form class="filters" method="get"><input type="hidden" name="r" value="adjustments">
    <div class="field grow"><label>Search</label><input class="input" type="search" name="q" value="<?= e(input('q')) ?>" placeholder="Number, reason or reference"></div>
    <div class="field"><label>From</label><input class="input" type="date" name="from" value="<?= e(input('from')) ?>"></div>
    <div class="field"><label>To</label><input class="input" type="date" name="to" value="<?= e(input('to')) ?>"></div>
    <div class="field"><label>&nbsp;</label><button class="btn">Filter</button></div></form>
  <div class="table-wrap"><table class="tbl"><thead><tr><th>Number</th><th>Date</th><th>Place</th><th>Reason</th><th>Reference</th><th class="num">Lines</th><th class="num">Qty</th><th>By</th></tr></thead><tbody>
  <?php if (!$page['rows']) partial('empty', ['cols' => 8]); foreach ($page['rows'] as $r): ?>
    <tr><td><a href="<?= e(url('adjustments/show', ['id' => $r['id']])) ?>"><b><?= e($r['adj_no']) ?></b></a></td><td><?= e($r['adj_date']) ?></td><td><?= e($r['place']) ?></td><td><?= e($r['reason']) ?></td><td><?= e($r['reference']) ?></td><td class="num"><?= (int)$r['line_count'] ?></td><td class="num"><?= qty($r['total_qty']) ?></td><td><?= e($r['user']) ?></td></tr>
  <?php endforeach; ?></tbody></table></div><?php partial('pager', ['page' => $page]); ?>
</div>
