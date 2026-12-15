<?php $cur = $versions[0] ?? null; ?>
<div class="fc-page-head"><h1><?= e($p['name']) ?></h1><span class="fc-sub"><?= e($p['code']) ?> · <?= e(ucfirst($p['category'])) ?></span> <?= status_badge($p['status']) ?>
 <div class="fc-actions">
  <a class="btn btn-sm btn-outline-secondary" href="<?= url('calculator', ['product_id' => $p['id']]) ?>"><i class="bi bi-calculator"></i> Calculator</a>
  <?php if (can('products.manage')): ?>
   <form method="post" action="<?= url('products/status', ['id' => $p['id']]) ?>"><?= csrf_field() ?><button class="btn btn-sm btn-outline-secondary"><?= $p['status'] === 'active' ? 'Deactivate' : 'Activate' ?></button></form>
   <a class="btn btn-sm btn-primary" href="<?= url('products/edit', ['id' => $p['id']]) ?>"><i class="bi bi-pencil"></i> Edit / new version</a>
  <?php endif; ?></div></div>
<?php if ($p['description']): ?><p class="text-muted"><?= e($p['description']) ?></p><?php endif; ?>
<div class="card"><div class="card-header">Version history</div><div class="table-wrap"><table class="table table-hover">
<thead><tr><th>Ver.</th><th>Effective</th><th>Method</th><th class="num">Rate</th><th class="num">Amount</th><th>Term</th><th>Frequencies</th><th>Fees</th><th>Penalty</th><th>Rules</th><th class="num">Loans</th><th>Created</th></tr></thead><tbody>
<?php foreach ($versions as $v): ?><tr class="<?= (int)$v['id'] === (int)$p['current_version_id'] ? 'table-primary' : '' ?>">
 <td>v<?= (int)$v['version_no'] ?><?= (int)$v['id'] === (int)$p['current_version_id'] ? ' <span class="badge text-bg-primary">current</span>' : '' ?></td>
 <td><?= e($v['effective_date']) ?><?= $v['expiry_date'] ? ' → ' . e($v['expiry_date']) : '' ?></td><td><?= e(ucfirst($v['interest_method'])) ?></td>
 <td class="num"><?= e((float)$v['interest_rate']) ?>% <?= $v['rate_period'] === 'monthly' ? 'p.m.' : 'p.a.' ?></td>
 <td class="num"><?= money($v['min_amount']) ?>–<?= money($v['max_amount']) ?></td><td><?= (int)$v['min_term'] ?>–<?= (int)$v['max_term'] ?></td>
 <td><?= e($v['frequencies']) ?></td>
 <td class="small">Proc <?= e((float)$v['processing_fee']) ?><?= $v['processing_fee_type'] === 'percent' ? '%' : '' ?>, svc <?= e((float)$v['service_fee']) ?>, doc <?= e((float)$v['documentation_fee']) ?>, ins <?= e((float)$v['insurance_fee']) ?> · <?= e($v['fee_collection']) ?></td>
 <td class="small"><?= e($v['penalty_type']) ?> <?= e((float)$v['penalty_rate']) ?> · grace <?= (int)$v['grace_days'] ?>d</td>
 <td class="small"><?= $v['allow_partial'] ? 'partial ✓' : 'partial ✗' ?>, <?= $v['allow_advance'] ? 'advance ✓' : 'advance ✗' ?>, settle <?= e((float)$v['early_settlement_pct']) ?>%, balance: <?= ($v['balance_basis'] ?? 'principal') === 'total' ? 'total payable' : 'principal' ?>,<?= (int)($v['rental_rounding'] ?? 0) > 0 ? ' rental rounded up to Rs.' . (int)$v['rental_rounding'] . ',' : '' ?><?= ($v['savings_type'] ?? 'none') !== 'none' ? ' savings ' . ($v['savings_type'] === 'percent' ? (float)$v['savings_value'] . '%' : money($v['savings_value'])) . ',' : '' ?> <?= (int)$v['approval_levels'] ?> approval lvl, <?= (int)$v['required_guarantors'] ?> guarantor(s) · order: <?= e($v['allocation_order']) ?></td>
 <td class="num"><?= (int)$v['loans'] ?></td><td class="small"><?= e($v['created_at']) ?><br><?= e($v['creator']) ?></td>
</tr><?php endforeach; ?></tbody></table></div></div>
