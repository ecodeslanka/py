<div class="fc-page-head">
  <h1><?= e(t('menu.customers')) ?></h1><span class="fc-sub"><?= number_format($total) ?> records</span>
  <div class="fc-actions">
    <?php if (can('reports.export')): ?><a class="btn btn-sm btn-outline-secondary" href="index.php?<?= e(http_build_query(array_merge($_GET, ['export' => 'csv']))) ?>"><i class="bi bi-download"></i> <?= e(t('common.export')) ?></a><?php endif; ?>
    <?php if (can('customers.create')): ?><a class="btn btn-sm btn-primary" href="<?= url('customers/new') ?>"><i class="bi bi-person-plus"></i> <?= e(t('menu.new_customer')) ?></a><?php endif; ?>
  </div>
</div>
<form class="filter-bar d-flex flex-wrap gap-2" method="get">
  <input type="hidden" name="r" value="customers">
  <input class="form-control form-control-sm" style="max-width:260px" name="q" value="<?= e($q) ?>" placeholder="Name, customer no, NIC, mobile, loan no">
  <select class="form-select form-select-sm" style="max-width:170px" name="branch"><?= options(['' => t('common.all_branches')] + $branches, get('branch')) ?></select>
  <select class="form-select form-select-sm" style="max-width:170px" name="officer"><?= options(['' => 'All officers'] + $officers, get('officer')) ?></select>
  <select class="form-select form-select-sm" style="max-width:140px" name="status"><?= options(['' => 'Any status', 'active' => 'Active', 'inactive' => 'Inactive', 'blacklisted' => 'Blacklisted'], get('status')) ?></select>
  <button class="btn btn-sm btn-primary"><i class="bi bi-search"></i> <?= e(t('common.search')) ?></button>
</form>
<div class="card"><div class="table-wrap"><table class="table table-hover table-sticky">
<thead><tr><th>Cust. No</th><th><?= e(t('common.name')) ?></th><th><?= e(t('common.nic')) ?></th><th><?= e(t('common.mobile')) ?></th><th>District</th><th><?= e(t('common.branch')) ?></th><th><?= e(t('common.officer')) ?></th><th class="num">Active loans</th><th><?= e(t('common.status')) ?></th></tr></thead>
<tbody>
<?php foreach ($rows as $r): ?>
<tr>
  <td><a href="<?= url('customers/view', ['id' => $r['id']]) ?>"><?= e($r['customer_no']) ?></a></td>
  <td><a class="text-reset fw-medium" href="<?= url('customers/view', ['id' => $r['id']]) ?>"><?= e($r['full_name']) ?></a><?php if ($r['name_local']): ?><div class="small text-muted"><?= e($r['name_local']) ?></div><?php endif; ?></td>
  <td><?= e($r['nic']) ?></td><td><?= e($r['mobile']) ?></td><td><?= e($r['district']) ?></td>
  <td><?= e($r['branch_name']) ?></td><td><?= e($r['officer_name']) ?></td>
  <td class="num"><?= (int)$r['active_loans'] ?></td><td><?= status_badge($r['status']) ?></td>
</tr>
<?php endforeach; ?>
<?php if (!$rows): ?><tr><td colspan="9" class="text-muted text-center py-3"><?= e(t('common.no_records')) ?></td></tr><?php endif; ?>
</tbody></table></div></div>
<?php include __DIR__ . '/../partials_pager.php'; ?>
