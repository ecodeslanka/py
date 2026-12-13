<?php
$a = Auth::can('reports.export') ? '<a class="btn" href="?' . e(http_build_query(query_except([], ['export' => 1]))) . '">' . icon('download') . 'Export CSV</a>' : '';
$a .= '<button class="btn" onclick="window.print()">' . icon('printer') . 'Print</button>';
partial('page_head', ['title' => $def[0], 'crumbs' => ['Reports' => url('reports'), $def[1] => null, $def[0] => null], 'actions' => $a]);
$f = $def[2];
?>
<div class="card">
  <form class="filters" method="get"><input type="hidden" name="r" value="reports/view"><input type="hidden" name="k" value="<?= e($k) ?>">
    <?php if (in_array('from', $f, true)): ?><div class="field"><label>From</label><input class="input" type="date" name="from" value="<?= e(input('from')) ?>"></div><div class="field"><label>To</label><input class="input" type="date" name="to" value="<?= e(input('to')) ?>"></div><?php endif; ?>
    <?php if (in_array('month', $f, true)): ?><div class="field"><label>Month</label><input class="input" type="month" name="month" value="<?= e(input('month')) ?>"></div><?php endif; ?>
    <?php if (in_array('route_id', $f, true)): ?><div class="field"><label>Route</label><select class="input" name="route_id" data-search><?= select_options(lookup('routes'), input('route_id'), 'id', 'name', true, 'All') ?></select></div><?php endif; ?>
    <?php if (in_array('supplier_id', $f, true)): ?><div class="field"><label>Supplier</label><select class="input" name="supplier_id" data-search><?= select_options(lookup('suppliers'), input('supplier_id'), 'id', 'name', true, 'All') ?></select></div><?php endif; ?>
    <?php if (in_array('item_id', $f, true)): ?><div class="field" style="min-width:240px"><label>Item</label><select class="input" name="item_id" data-search><?= select_options(lookup('items'), input('item_id'), 'id', 'name', true, 'All') ?></select></div><?php endif; ?>
    <?php if (in_array('category_id', $f, true)): ?><div class="field"><label>Category</label><select class="input" name="category_id"><?= select_options(lookup('categories'), input('category_id'), 'id', 'name', true, 'All') ?></select></div><?php endif; ?>
    <?php if (in_array('rep_id', $f, true)): ?><div class="field"><label>Rep</label><select class="input" name="rep_id"><?= select_options(lookup('reps'), input('rep_id'), 'id', 'name', true, 'All') ?></select></div><?php endif; ?>
    <?php if (in_array('user_id', $f, true)): ?><div class="field"><label>User</label><select class="input" name="user_id"><?= select_options(DB::all('SELECT id, name FROM users ORDER BY name'), input('user_id'), 'id', 'name', true, 'All') ?></select></div><?php endif; ?>
    <?php if (in_array('status', $f, true)): ?><div class="field"><label>Status</label><?php if (str_starts_with($k, 'sample')): ?><select class="input" name="status"><option value="">All</option><?php foreach (array_merge(['Assigned'], sample_statuses()) as $s): ?><option <?= input('status') === $s ? 'selected' : '' ?>><?= e($s) ?></option><?php endforeach; ?></select><?php else: ?><select class="input" name="status"><?= select_options(['draft' => 'Draft', 'posted' => 'Posted', 'reversed' => 'Reversed'], input('status'), 'id', 'name', true, 'All') ?></select><?php endif; ?></div><?php endif; ?>
    <div class="field"><label>&nbsp;</label><button class="btn btn-primary"><?= icon('search') ?>Run</button></div>
    <?php if (query_except(['r', 'k', 'page', 'per'])): ?><div class="field"><label>&nbsp;</label><a class="btn btn-ghost" href="<?= e(url('reports/view', ['k' => $k])) ?>">Clear</a></div><?php endif; ?>
  </form>
  <div class="table-wrap"><table class="tbl">
    <thead><tr><?php foreach ($columns as $c): ?><th class="<?= in_array($c['type'], ['num', 'money', 'pct'], true) ? 'num' : '' ?>"><?= e($c['label']) ?></th><?php endforeach; ?></tr></thead>
    <tbody>
    <?php if (!$page['rows']) partial('empty', ['cols' => count($columns), 'text' => 'No data for these filters.']); ?>
    <?php foreach ($page['rows'] as $r): ?><tr><?php foreach ($columns as $key => $c): $v = $r[$key]; ?>
      <?php switch ($c['type']):
        case 'money': ?><td class="num"><?= $v === null ? '' : money($v) ?></td><?php break;
        case 'num': ?><td class="num"><?= $v === null ? '' : qty($v) ?></td><?php break;
        case 'pct': ?><td class="num <?= abs((float)$v) > PriceService::alertPct() && $k === 'price_variance' ? 'text-red strong' : '' ?>"><?= $v === null ? '' : number_format((float)$v, 2) . '%' ?></td><?php break;
        case 'date': ?><td class="nowrap"><?= e($v ? (strlen((string)$v) > 10 ? fdate($v, 'Y-m-d H:i') : $v) : '') ?></td><?php break;
        case 'badge': ?><td><?= $v ? status_badge((string)$v) : '' ?></td><?php break;
        default: ?><td><?= e($v) ?></td><?php endswitch; ?>
    <?php endforeach; ?></tr><?php endforeach; ?>
    </tbody>
    <?php if ($tot && $page['total']): ?><tfoot><tr><?php $first = true; foreach ($columns as $key => $c): ?><th class="<?= isset($tot[$key]) ? 'num' : '' ?>"><?= isset($tot[$key]) ? ($c['type'] === 'money' ? money($tot[$key]) : qty($tot[$key])) : ($first ? 'Total (' . number_format($page['total']) . ' rows)' : '') ?></th><?php $first = false; endforeach; ?></tr></tfoot><?php endif; ?>
  </table></div>
  <?php partial('pager', ['page' => $page]); ?>
</div>
