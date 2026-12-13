<?php
$a = Auth::can('supplier_payments.create') ? '<a class="btn btn-primary" href="' . e(url('supplier-payments/create')) . '">' . icon('plus') . 'New payment</a>' : '';
partial('page_head', ['title' => 'Supplier payments', 'crumbs' => ['Purchasing' => null, 'Supplier payments' => null], 'actions' => $a]); ?>
<div class="card">
  <form class="filters" method="get"><input type="hidden" name="r" value="supplier-payments">
    <div class="field grow"><label>Search</label><input class="input" type="search" name="q" value="<?= e(input('q')) ?>" placeholder="Payment no, supplier or cheque"></div>
    <div class="field"><label>Supplier</label><select class="input" name="f_supplier" data-search data-autosubmit><?= select_options(lookup('suppliers'), input('f_supplier'), 'id', 'name', true, 'All') ?></select></div>
    <div class="field"><label>&nbsp;</label><button class="btn">Filter</button></div></form>
  <div class="table-wrap"><table class="tbl"><thead><tr><th>Payment no</th><th>Date</th><th>Supplier</th><th>Method</th><th>Cheque</th><th class="num">Amount</th></tr></thead><tbody>
  <?php if (!$page['rows']) partial('empty', ['cols' => 6]); foreach ($page['rows'] as $p): ?><tr><td><a href="<?= e(url('supplier-payments/show', ['id' => $p['id']])) ?>"><b><?= e($p['payment_no']) ?></b></a></td><td><?= e($p['payment_date']) ?></td><td><?= e($p['supplier_name']) ?></td><td><?= e(ucfirst($p['method'])) ?></td><td><?= e(trim($p['cheque_no'] . ' ' . $p['cheque_date'])) ?></td><td class="num"><?= money($p['amount']) ?></td></tr><?php endforeach; ?>
  </tbody></table></div><?php partial('pager', ['page' => $page]); ?>
</div>
