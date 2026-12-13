<?php
partial('page_head', ['title' => 'Opening stock', 'crumbs' => ['Stock' => null, 'Opening stock' => null]]);
$items = lookup('items');
$row = function ($i) use ($items) { ob_start(); ?>
  <tr data-line>
    <td style="min-width:280px"><select class="input input-sm" name="lines[<?= $i ?>][item_id]" data-search><?= select_options($items, '') ?></select></td>
    <td><input class="input input-sm num" type="number" min="1" name="lines[<?= $i ?>][qty]" style="width:90px"></td>
    <?php if (Auth::can('items.price')): ?><td><input class="input input-sm num" type="number" step="0.01" min="0" name="lines[<?= $i ?>][cost]" placeholder="item cost" style="width:110px"></td><?php endif; ?>
    <td><input class="input input-sm num" type="number" step="0.01" min="0" name="lines[<?= $i ?>][assortment_price]" placeholder="item price" style="width:110px"></td>
    <td><input class="input input-sm num" type="number" step="0.01" min="0" name="lines[<?= $i ?>][ready_cash_price]" placeholder="item price" style="width:110px"></td>
    <td><button type="button" class="icon-btn danger" data-remove-line><?= icon('trash') ?></button></td>
  </tr>
<?php return ob_get_clean(); }; ?>
<?php if ($locked): ?>
  <div class="alert alert-warning mb"><?= icon('lock') ?> Opening stock is locked in Settings. Use a <a href="<?= e(url('adjustments/create')) ?>">stock adjustment</a> to correct stock.</div>
<?php elseif (Auth::can('opening_stock.create')): ?>
<form method="post" action="<?= e(url('opening-stock/save')) ?>" class="card mb" data-confirm="Create opening stock batches?" data-tone="info" data-confirm-text="Each line becomes its own batch in the warehouse." data-ok="Create batches"><?= csrf_field() ?>
  <div class="card-head"><h3>Enter opening stock</h3><span class="muted small">Each line becomes one batch in the warehouse. Leave prices blank to use the item's current prices.</span></div>
  <div class="card-body"><div class="form-grid">
    <div class="field"><label class="req">Stock date</label><input class="input" type="date" name="stock_date" value="<?= e(today()) ?>"></div>
    <div class="field col-2"><label>&nbsp;</label><label class="check"><input type="checkbox" name="allow_again" value="1"> Add again for items that already have opening stock</label></div>
  </div></div>
  <div class="table-wrap"><table class="tbl"><thead><tr><th>Item</th><th class="num">Qty</th><?php if (Auth::can('items.price')): ?><th class="num">Cost</th><?php endif; ?><th class="num">Assortment price</th><th class="num">Ready cash price</th><th></th></tr></thead>
    <tbody id="op-lines"><?= $row(0) ?></tbody></table></div>
  <template data-line-tpl><?= $row('__i__') ?></template>
  <div class="pad flex gap"><button type="button" class="btn btn-sm" data-add-line="#op-lines"><?= icon('plus') ?>Add line</button><span class="grow"></span><button class="btn btn-primary"><?= icon('check') ?>Create opening stock</button></div>
</form>
<?php endif; ?>
<div class="card">
  <div class="card-head"><h3>Opening stock batches</h3></div>
  <form class="filters" method="get"><input type="hidden" name="r" value="opening-stock"><div class="field grow"><label>Search</label><input class="input" type="search" name="q" value="<?= e(input('q')) ?>" placeholder="Item or batch"></div><div class="field"><label>&nbsp;</label><button class="btn">Filter</button></div></form>
  <div class="table-wrap"><table class="tbl"><thead><tr><th>Batch</th><th>Item</th><th>Date</th><th class="num">Qty</th><th class="num">On hand now</th><?php if (Auth::can('items.price')): ?><th class="num">Cost</th><?php endif; ?><th class="num">Assortment</th><th>Entered by</th></tr></thead><tbody>
  <?php if (!$page['rows']) partial('empty', ['cols' => 8, 'text' => 'No opening stock entered yet.']); foreach ($page['rows'] as $b): ?>
    <tr><td><b><?= e($b['batch_no']) ?></b></td><td><?= e($b['item_code']) ?> <span class="muted"><?= e($b['item_name']) ?></span></td><td><?= e($b['received_date']) ?></td><td class="num"><?= qty($b['qty_received']) ?></td><td class="num"><?= qty($b['on_hand']) ?></td><?php if (Auth::can('items.price')): ?><td class="num"><?= money($b['landed_cost']) ?></td><?php endif; ?><td class="num"><?= money($b['assortment_price']) ?></td><td><?= e($b['user']) ?></td></tr>
  <?php endforeach; ?></tbody></table></div><?php partial('pager', ['page' => $page]); ?>
</div>
