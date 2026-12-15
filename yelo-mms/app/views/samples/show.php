<?php
$a = '';
if (Auth::can('sample_assign.create') && $s['is_active']) $a .= '<a class="btn btn-primary" href="' . e(url('assigned-samples/create', ['sample_id' => $s['id']])) . '">' . icon('send') . 'Assign to customer</a>';
if (Auth::can('samples.edit')) $a .= '<a class="btn" href="' . e(url('samples/edit', ['id' => $s['id']])) . '">' . icon('edit') . 'Edit</a>';
if (Auth::can('samples.create')) $a .= '<a class="btn" href="' . e(url('samples/create', ['copy' => $s['id']])) . '">' . icon('copy') . 'Duplicate</a>';
partial('page_head', ['title' => $s['sample_code'] . ' · ' . $s['sample_name'], 'crumbs' => ['Samples' => url('samples'), $s['sample_code'] => null], 'actions' => $a]); ?>
<div class="card mb"><div class="card-body"><div class="dl">
  <div><span>Plan</span><b><?= e($s['plan_code'] ?: '—') ?><?= $s['plan_total'] ? ' · ' . money($s['plan_total']) : '' ?></b></div>
  <div><span>Sample total</span><b><?= money($s['total']) ?></b></div>
  <div><span>Status</span><b><?= status_badge($s['is_active'] ? 'active' : 'inactive') ?></b></div>
  <div><span>With customers now</span><b><?= count($assigned) ?></b></div>
</div></div></div>
<div class="grid grid-2">
  <div class="card"><div class="card-head"><h3>Items</h3></div><div class="table-wrap"><table class="tbl"><thead><tr><th>Item</th><th class="num">Qty</th><th class="num">Price</th><th class="num">Amount</th></tr></thead><tbody>
  <?php foreach ($lines as $l): ?><tr><td><?= e($l['item_code']) ?> <span class="muted"><?= e($l['item_name']) ?></span><?= ref_si($l['ref_name'] ?? '') ?></td><td class="num"><?= qty($l['qty']) ?></td><td class="num"><?= money($l['price']) ?></td><td class="num"><?= money($l['qty'] * $l['price']) ?></td></tr><?php endforeach; ?>
  </tbody></table></div></div>
  <div class="card"><div class="card-head"><h3>Placed with customers</h3></div><div class="table-wrap scroll-y"><table class="tbl"><thead><tr><th>Code</th><th>Route</th><th>Customer</th><th>Assigned</th><th>Status</th></tr></thead><tbody>
  <?php if (!$assigned) partial('empty', ['cols' => 5, 'text' => 'Not placed with any customer.']); foreach ($assigned as $r): ?><tr><td><a href="<?= e(url('assigned-samples/show', ['id' => $r['id']])) ?>"><?= e($r['customer_sample_code']) ?></a></td><td><?= e($r['route_code']) ?></td><td><?= e($r['customer_code']) ?> <span class="muted"><?= e($r['customer_name']) ?></span></td><td><?= e($r['assigned_date']) ?></td><td><?= e($r['status']) ?></td></tr><?php endforeach; ?>
  </tbody></table></div></div>
</div>
