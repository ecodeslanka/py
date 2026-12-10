<div class="fc-page-head"><h1>Route: <?= e($r['name']) ?></h1><span class="fc-sub"><a href="<?= url('collections/routes') ?>">All routes</a> · <a href="<?= url('collections', ['route' => $r['id']]) ?>">Collection sheet for this route</a></span></div>
<div class="row g-3"><div class="col-lg-8"><div class="card"><div class="card-header">Customers in visit order</div>
<form method="post" id="orderForm"><?= csrf_field() ?><input type="hidden" name="do" value="order"></form>
<div class="table-wrap"><table class="table table-sm"><thead><tr><th style="width:80px">Order</th><th>Customer</th><th>Mobile</th><th>Address</th><th class="num">Active loans</th><th class="num">Arrears</th><th></th></tr></thead><tbody>
<?php foreach ($customers as $c): ?><tr><td><input form="orderForm" class="form-control form-control-sm" type="number" name="seq[<?= (int)$c['id'] ?>]" value="<?= (int)$c['sequence'] ?>"></td><td><a href="<?= url('customers/view', ['id' => $c['id']]) ?>"><?= e($c['full_name']) ?></a> <span class="small text-muted"><?= e($c['customer_no']) ?></span></td><td><?= e($c['mobile']) ?></td><td class="small"><?= e($c['curr_address']) ?></td><td class="num"><?= (int)$c['active_loans'] ?></td><td class="num"><?= money($c['arrears']) ?></td>
<td><form method="post" data-confirm="Remove from route?"><?= csrf_field() ?><input type="hidden" name="do" value="remove"><input type="hidden" name="customer_id" value="<?= (int)$c['id'] ?>"><button class="btn btn-sm btn-light py-0"><i class="bi bi-x"></i></button></form></td></tr><?php endforeach; ?>
<?php if (!$customers): ?><tr><td colspan="7" class="text-muted">No customers on this route yet.</td></tr><?php endif; ?></tbody></table></div>
<?php if ($customers): ?><div class="card-body py-2"><button form="orderForm" class="btn btn-sm btn-light">Save order</button></div><?php endif; ?></div></div>
<div class="col-lg-4">
 <div class="card mb-3"><div class="card-header">Add customer</div><div class="card-body"><form method="post" class="d-flex gap-2"><?= csrf_field() ?><input type="hidden" name="do" value="add"><input class="form-control form-control-sm" name="customer_ref" placeholder="Customer no or NIC" required><button class="btn btn-sm btn-primary">Add</button></form></div></div>
 <div class="card"><div class="card-header">Route details</div><div class="card-body"><form method="post" action="<?= url('collections/routes') ?>"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
  <label class="form-label">Name</label><input class="form-control mb-2" name="name" value="<?= e($r['name']) ?>" required>
  <label class="form-label">Branch</label><select class="form-select mb-2" name="branch_id"><?= options($branches, $r['branch_id']) ?></select>
  <label class="form-label">Officer</label><select class="form-select mb-2" name="officer_id"><?= options($officers, $r['officer_id'], true) ?></select>
  <label class="form-label">Description</label><input class="form-control mb-2" name="description" value="<?= e($r['description']) ?>">
  <label class="form-label">Status</label><select class="form-select mb-2" name="status"><?= options(['active' => 'Active', 'inactive' => 'Inactive'], $r['status']) ?></select>
  <button class="btn btn-primary btn-sm">Save</button></form></div></div>
</div></div>
