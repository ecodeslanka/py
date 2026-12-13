<?php
$a = '';
if (Auth::can('purchase_orders.create')) $a .= '<a class="btn" href="' . e(url('purchase-orders/create', ['low' => 1])) . '">' . icon('alert') . 'Draft from low stock</a><a class="btn btn-primary" href="' . e(url('purchase-orders/create')) . '">' . icon('plus') . 'New PO</a>';
partial('page_head', ['title' => 'Purchase orders', 'crumbs' => ['Purchasing' => null, 'Purchase orders' => null], 'actions' => $a]);
?>
<div class="card">
  <form class="filters" method="get"><input type="hidden" name="r" value="purchase-orders">
    <div class="field grow"><label>Search</label><input class="input" type="search" name="q" value="<?= e(input('q')) ?>" placeholder="PO no or supplier"></div>
    <div class="field"><label>Status</label><select class="input" name="f_status" data-autosubmit><?= select_options(['draft' => 'Draft', 'sent' => 'Sent', 'closed' => 'Closed', 'cancelled' => 'Cancelled'], input('f_status'), 'id', 'name', true, 'All') ?></select></div>
    <div class="field"><label>&nbsp;</label><button class="btn">Filter</button></div>
  </form>
  <div class="table-wrap"><table class="tbl"><thead><tr><th>PO no</th><th>Date</th><th>Supplier</th><th>Expected</th><th class="num">Ordered</th><th class="num">Received</th><th class="num">Total</th><th>Status</th><th></th></tr></thead><tbody>
    <?php if (!$page['rows']) partial('empty', ['cols' => 9]); foreach ($page['rows'] as $p): ?>
      <tr><td><a href="<?= e(url('purchase-orders/show', ['id' => $p['id']])) ?>"><b><?= e($p['po_no']) ?></b></a></td><td><?= e($p['po_date']) ?></td><td><?= e($p['supplier_name']) ?></td><td><?= e($p['expected_date']) ?></td><td class="num"><?= qty($p['qty']) ?></td><td class="num"><?= qty($p['received']) ?></td><td class="num"><?= money($p['total']) ?></td><td><?= status_badge($p['status']) ?></td>
        <td><div class="row-actions"><a class="icon-btn" href="<?= e(url('purchase-orders/show', ['id' => $p['id']])) ?>"><?= icon('eye') ?></a></div></td></tr>
    <?php endforeach; ?>
  </tbody></table></div>
  <?php partial('pager', ['page' => $page]); ?>
</div>
