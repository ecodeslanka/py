<?php
$a = Auth::can('supplier_returns.create') ? '<a class="btn btn-primary" href="' . e(url('supplier-returns/create')) . '">' . icon('plus') . 'New return</a>' : '';
partial('page_head', ['title' => 'Supplier returns', 'crumbs' => ['Purchasing' => null, 'Supplier returns' => null], 'actions' => $a]); ?>
<div class="card">
  <form class="filters" method="get"><input type="hidden" name="r" value="supplier-returns"><div class="field grow"><label>Search</label><input class="input" type="search" name="q" value="<?= e(input('q')) ?>" placeholder="Return no or supplier"></div><div class="field"><label>&nbsp;</label><button class="btn">Filter</button></div></form>
  <div class="table-wrap"><table class="tbl"><thead><tr><th>Return no</th><th>Date</th><th>Supplier</th><th>Reason</th><th class="num">Total</th><th>Status</th></tr></thead><tbody>
  <?php if (!$page['rows']) partial('empty', ['cols' => 6]); foreach ($page['rows'] as $r): ?><tr><td><a href="<?= e(url('supplier-returns/show', ['id' => $r['id']])) ?>"><b><?= e($r['return_no']) ?></b></a></td><td><?= e($r['return_date']) ?></td><td><?= e($r['supplier_name']) ?></td><td><?= e($r['reason']) ?></td><td class="num"><?= money($r['total']) ?></td><td><?= status_badge($r['status']) ?></td></tr><?php endforeach; ?>
  </tbody></table></div><?php partial('pager', ['page' => $page]); ?>
</div>
