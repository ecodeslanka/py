<?php
$a = Auth::can('stock_ledger.export') ? '<a class="btn" href="?' . e(http_build_query(query_except([], ['export' => 1]))) . '">' . icon('download') . 'Export</a>' : '';
partial('page_head', ['title' => 'Stock balance', 'crumbs' => ['Stock' => null, 'Balance' => null], 'actions' => $a]);
$routes = lookup('routes');
?>
<div class="grid grid-4 mb">
  <div class="stat tone-green"><div class="stat-ic"><?= icon('home') ?></div><div><div class="stat-label">Warehouse (good)</div><div class="stat-value"><?= qty($tot['wg']) ?></div></div></div>
  <div class="stat tone-blue"><div class="stat-ic"><?= icon('truck') ?></div><div><div class="stat-label">On routes (good)</div><div class="stat-value"><?= qty($tot['rg']) ?></div></div></div>
  <div class="stat tone-red"><div class="stat-ic"><?= icon('alert') ?></div><div><div class="stat-label">Damaged (all places)</div><div class="stat-value"><?= qty($tot['wd'] + $tot['rd']) ?></div></div></div>
  <div class="stat tone-gray"><div class="stat-ic"><?= icon('dollar') ?></div><div><div class="stat-label">Good stock value (landed cost)</div><div class="stat-value"><?= money($tot['v']) ?></div></div></div>
</div>
<div class="card">
  <form class="filters" method="get"><input type="hidden" name="r" value="stock">
    <div class="field grow"><label>Search</label><div class="search-wrap"><?= icon('search') ?><input class="input" type="search" name="q" value="<?= e(input('q')) ?>" placeholder="Item code or name"></div></div>
    <div class="field"><label>Category</label><select class="input" name="category_id" data-autosubmit><?= select_options(lookup('categories'), input('category_id'), 'id', 'name', true, 'All') ?></select></div>
    <div class="field"><label>Place</label><select class="input" name="route" data-autosubmit><option value="all">All places</option><option value="0" <?= $route === '0' ? 'selected' : '' ?>>Warehouse</option><?php foreach ($routes as $r): ?><option value="<?= (int)$r['id'] ?>" <?= (string)$route === (string)$r['id'] ? 'selected' : '' ?>><?= e($r['name']) ?></option><?php endforeach; ?></select></div>
    <div class="field"><label>&nbsp;</label><label class="check"><input type="checkbox" name="nonzero" value="1" <?= input('nonzero') ? 'checked' : '' ?> data-autosubmit> With stock only</label></div>
    <div class="field"><label>&nbsp;</label><label class="check"><input type="checkbox" name="low" value="1" <?= input('low') ? 'checked' : '' ?> data-autosubmit> Low stock</label></div>
    <div class="field"><label>&nbsp;</label><label class="check"><input type="checkbox" name="damaged" value="1" <?= input('damaged') ? 'checked' : '' ?> data-autosubmit> Has damaged</label></div>
    <div class="field"><label>&nbsp;</label><button class="btn">Filter</button></div>
  </form>
  <div class="table-wrap"><table class="tbl">
    <thead><tr><th>Item</th><th class="hide-md">Category</th><th class="num">Warehouse good</th><th class="num">Warehouse damaged</th><th class="num">Routes good</th><th class="num">Routes damaged</th><th class="num">Total</th><th class="num">Reorder level</th><th class="num">Value</th><th></th></tr></thead>
    <tbody>
    <?php if (!$page['rows']) partial('empty', ['cols' => 10]); ?>
    <?php foreach ($page['rows'] as $r): $low = $r['reorder_level'] > 0 && $r['wh_good'] <= $r['reorder_level']; ?>
      <tr><td><a href="<?= e(url('items/show', ['id' => $r['id']])) ?>"><?= e($r['item_code']) ?></a> <span class="muted"><?= e($r['item_name']) ?></span></td><td class="hide-md"><?= e($r['category']) ?></td>
        <td class="num <?= $low ? 'text-red strong' : '' ?>"><?= qty($r['wh_good']) ?></td><td class="num"><?= $r['wh_damaged'] ? qty($r['wh_damaged']) : '' ?></td><td class="num"><?= qty($r['route_good']) ?></td><td class="num"><?= $r['route_damaged'] ? qty($r['route_damaged']) : '' ?></td>
        <td class="num strong"><?= qty($r['wh_good'] + $r['wh_damaged'] + $r['route_good'] + $r['route_damaged']) ?></td><td class="num muted"><?= $r['reorder_level'] ? qty($r['reorder_level']) : '' ?></td><td class="num"><?= money($r['value']) ?></td>
        <td><div class="row-actions"><a class="icon-btn" title="Stock card" href="<?= e(url('items/show', ['id' => $r['id'], 'tab' => 'card'])) ?>"><?= icon('log') ?></a><a class="icon-btn" title="Batches" href="<?= e(url('items/show', ['id' => $r['id'], 'tab' => 'batches'])) ?>"><?= icon('layers') ?></a></div></td></tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
  <?php partial('pager', ['page' => $page]); ?>
</div>
