<?php
$a = Auth::can('item_movements.export') ? '<a class="btn" href="?' . e(http_build_query(query_except([], ['export' => 1]))) . '">' . icon('download') . 'Export</a>' : '';
partial('page_head', ['title' => 'Item in / out log', 'crumbs' => ['Stock' => null, 'Movements' => null], 'actions' => $a]); ?>
<div class="card">
  <form class="filters" method="get"><input type="hidden" name="r" value="movements">
    <div class="field" style="min-width:260px"><label>Item</label><select class="input" name="item_id" data-search data-autosubmit><?= select_options(lookup('items'), input('item_id'), 'id', 'name', true, 'All items') ?></select></div>
    <div class="field"><label>Batch / reference</label><input class="input" name="q" value="<?= e(input('q')) ?>"></div>
    <div class="field"><label>Type</label><select class="input" name="type" data-autosubmit><option value="">All</option><?php foreach ($types as $t): ?><option value="<?= e($t) ?>" <?= input('type') === $t ? 'selected' : '' ?>><?= e(str_replace('_', ' ', $t)) ?></option><?php endforeach; ?></select></div>
    <div class="field"><label>Place</label><select class="input" name="loc" data-autosubmit><option value="">All</option><option value="0" <?= input('loc') === '0' ? 'selected' : '' ?>>Warehouse</option><?php foreach (lookup('routes') as $r): ?><option value="<?= (int)$r['id'] ?>" <?= input('loc') === (string)$r['id'] ? 'selected' : '' ?>><?= e($r['name']) ?></option><?php endforeach; ?></select></div>
    <div class="field"><label>From</label><input class="input" type="date" name="from" value="<?= e(input('from')) ?>"></div>
    <div class="field"><label>To</label><input class="input" type="date" name="to" value="<?= e(input('to')) ?>"></div>
    <div class="field"><label>&nbsp;</label><button class="btn">Filter</button></div>
  </form>
  <div class="table-wrap"><table class="tbl">
    <thead><tr><th>Date</th><th>Item</th><th>Batch</th><th>Place</th><th>Movement</th><th>Reference</th><th class="num">In</th><th class="num">Out</th><th class="num">Item bal.</th><th class="num">Batch bal.</th><th class="hide-md">Remarks</th><th>User</th></tr></thead>
    <tbody>
    <?php if (!$page['rows']) partial('empty', ['cols' => 12]); ?>
    <?php foreach ($page['rows'] as $m): ?>
      <tr><td class="nowrap"><?= e(fdate($m['moved_at'], 'Y-m-d H:i')) ?></td><td><a href="<?= e(url('items/show', ['id' => $m['item_id'], 'tab' => 'card'])) ?>"><?= e($m['item_code']) ?></a></td><td class="nowrap"><?= e($m['batch_no']) ?></td><td><?= e($m['place']) ?></td>
        <td class="nowrap"><?= e(str_replace('_', ' ', $m['movement_type'])) ?><?= $m['condition_status'] === 'damaged' ? ' <span class="badge badge-red">dmg</span>' : '' ?></td><td><?= e($m['reference_no']) ?></td>
        <td class="num text-green"><?= $m['qty_in'] ? qty($m['qty_in']) : '' ?></td><td class="num text-red"><?= $m['qty_out'] ? qty($m['qty_out']) : '' ?></td><td class="num"><?= qty($m['item_balance_after']) ?></td><td class="num"><?= qty($m['batch_balance_after']) ?></td><td class="hide-md small muted"><?= e($m['remarks']) ?></td><td><?= e($m['user']) ?></td></tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
  <?php partial('pager', ['page' => $page]); ?>
</div>
