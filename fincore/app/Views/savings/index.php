<div class="fc-page-head"><h1><?= e(t('menu.savings')) ?></h1><span class="fc-sub"><?= number_format($total) ?> account<?= $total == 1 ? '' : 's' ?> · total balance <strong><?= money($sum, true) ?></strong><?= $autoOn ? ' · new customers get an account automatically' : '' ?></span>
 <div class="fc-actions"><?php if (can('reports.export')): ?><a class="btn btn-sm btn-outline-secondary" href="index.php?<?= e(http_build_query(array_merge($_GET, ['export' => 'csv']))) ?>"><i class="bi bi-download"></i> <?= e(t('common.export')) ?></a><?php endif; ?></div></div>
<form class="filter-bar d-flex flex-wrap gap-2" method="get"><input type="hidden" name="r" value="savings">
 <input class="form-control form-control-sm" style="max-width:240px" name="q" value="<?= e($q) ?>" placeholder="Account no, customer, NIC, mobile">
 <select class="form-select form-select-sm" style="max-width:140px" name="status"><?= options(['active' => 'Active', 'closed' => 'Closed', 'all' => 'All'], $status) ?></select>
 <select class="form-select form-select-sm" style="max-width:160px" name="branch"><?= options(['' => t('common.all_branches')] + $branches, get('branch')) ?></select>
 <button class="btn btn-sm btn-primary"><?= e(t('common.filter')) ?></button></form>
<div class="card"><div class="table-wrap"><table class="table table-hover table-sticky">
<thead><tr><th>Account No</th><th><?= e(t('common.customer')) ?></th><th><?= e(t('common.branch')) ?></th><th>Opened</th><th>Last transaction</th><th class="num">Balance</th><th><?= e(t('common.status')) ?></th></tr></thead><tbody>
<?php foreach ($rows as $r): ?><tr>
 <td><a href="<?= url('savings/view', ['id' => $r['id']]) ?>" class="fw-semibold"><?= e($r['account_no']) ?></a></td>
 <td><a href="<?= url('customers/view', ['id' => $r['customer_id']]) ?>"><?= e($r['full_name']) ?></a><div class="small text-muted"><?= e($r['customer_no']) ?> · <?= e($r['mobile']) ?></div></td>
 <td><?= e($r['branch']) ?></td><td><?= e($r['opened_on']) ?><div class="small text-muted"><?= e($r['opened_via']) ?></div></td><td><?= e($r['last_txn'] ?? '-') ?></td>
 <td class="num fw-semibold"><?= money($r['balance']) ?></td><td><?= status_badge($r['status']) ?></td>
</tr><?php endforeach; ?>
<?php if (!$rows): ?><tr><td colspan="7" class="text-muted text-center py-3"><?= e(t('common.no_records')) ?> Open an account from the customer's page.</td></tr><?php endif; ?>
</tbody></table></div></div>
<?php include __DIR__ . '/../partials_pager.php'; ?>
