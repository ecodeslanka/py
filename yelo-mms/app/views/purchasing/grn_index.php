<?php
$a = '';
if (Auth::can('grn.export')) $a .= '<a class="btn" href="?' . e(http_build_query(query_except([], ['export' => 1]))) . '">' . icon('download') . 'Export</a>';
if (Auth::can('grn.create')) $a .= '<a class="btn btn-primary" href="' . e(url('grn/create')) . '">' . icon('plus') . 'New GRN</a>';
partial('page_head', ['title' => 'Goods received (GRN)', 'crumbs' => ['Purchasing' => null, 'GRN' => null], 'actions' => $a]);
?>
<div class="card">
  <form class="filters" method="get"><input type="hidden" name="r" value="grn">
    <div class="field grow"><label>Search</label><div class="search-wrap"><?= icon('search') ?><input class="input" type="search" name="q" value="<?= e(input('q')) ?>" placeholder="GRN no, invoice no or supplier"></div></div>
    <div class="field"><label>Supplier</label><select class="input" name="f_supplier" data-search data-autosubmit><?= select_options(lookup('suppliers'), input('f_supplier'), 'id', 'name', true, 'All') ?></select></div>
    <div class="field"><label>Status</label><select class="input" name="f_status" data-autosubmit><?= select_options(['draft' => 'Draft', 'posted' => 'Posted', 'cancelled' => 'Cancelled'], input('f_status'), 'id', 'name', true, 'All') ?></select></div>
    <div class="field"><label>Payment</label><select class="input" name="f_pay" data-autosubmit><?= select_options(['unpaid' => 'Unpaid', 'part paid' => 'Part paid', 'paid' => 'Paid'], input('f_pay'), 'id', 'name', true, 'All') ?></select></div>
    <div class="field"><label>From</label><input class="input" type="date" name="from" value="<?= e(input('from')) ?>"></div>
    <div class="field"><label>To</label><input class="input" type="date" name="to" value="<?= e(input('to')) ?>"></div>
    <div class="field"><label>&nbsp;</label><button class="btn">Filter</button></div>
  </form>
  <div class="table-wrap"><table class="tbl">
    <thead><tr><th>GRN no</th><th>Date</th><th>Supplier</th><th>Supplier invoice</th><th class="num">Net</th><th class="num">Balance</th><th>Due</th><th>Status</th><th>Payment</th><th class="right">Actions</th></tr></thead>
    <tbody>
    <?php if (!$page['rows']) partial('empty', ['cols' => 10]); ?>
    <?php foreach ($page['rows'] as $g): $over = $g['status'] === 'posted' && $g['balance_amount'] > 0 && $g['due_date'] && $g['due_date'] < today(); ?>
      <tr><td><a href="<?= e(url('grn/show', ['id' => $g['id']])) ?>"><b><?= e($g['grn_no']) ?></b></a></td><td><?= e($g['grn_date']) ?></td><td><?= e($g['supplier_name']) ?></td><td><?= e($g['supplier_invoice_no']) ?><?= $g['attachment_path'] ? ' ' . icon('log', 'muted') : '' ?></td>
        <td class="num"><?= money($g['net_amount']) ?></td><td class="num <?= $over ? 'text-red strong' : '' ?>"><?= $g['status'] === 'posted' ? money($g['balance_amount']) : '' ?></td><td class="<?= $over ? 'text-red' : '' ?>"><?= e($g['due_date']) ?></td>
        <td><?= status_badge($g['status']) ?></td><td><?= $g['status'] === 'posted' ? status_badge($g['payment_status']) : '' ?></td>
        <td><div class="row-actions">
          <a class="icon-btn" title="View" href="<?= e(url('grn/show', ['id' => $g['id']])) ?>"><?= icon('eye') ?></a>
          <?php if ($g['status'] === 'draft' && Auth::can('grn.edit')): ?><a class="icon-btn" title="Edit" href="<?= e(url('grn/edit', ['id' => $g['id']])) ?>"><?= icon('edit') ?></a><?php endif; ?>
          <a class="icon-btn" title="Print" href="<?= e(url('grn/print', ['id' => $g['id']])) ?>" target="_blank"><?= icon('printer') ?></a>
        </div></td></tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
  <?php partial('pager', ['page' => $page]); ?>
</div>
