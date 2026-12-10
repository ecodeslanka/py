<div class="fc-page-head"><h1><?= e(t('menu.loans')) ?></h1><span class="fc-sub"><?= number_format($total) ?> loans</span>
 <div class="fc-actions"><?php if (can('reports.export')): ?><a class="btn btn-sm btn-outline-secondary" href="index.php?<?= e(http_build_query(array_merge($_GET, ['export' => 'csv']))) ?>"><i class="bi bi-download"></i> <?= e(t('common.export')) ?></a><?php endif; ?></div></div>
<form class="filter-bar d-flex flex-wrap gap-2" method="get"><input type="hidden" name="r" value="loans">
 <input class="form-control form-control-sm" style="max-width:220px" name="q" value="<?= e(get('q')) ?>" placeholder="Loan no, customer, NIC, mobile">
 <select class="form-select form-select-sm" style="max-width:150px" name="status"><?= options(['' => 'All statuses', 'active' => 'Active', 'overdue' => 'Overdue', 'settled' => 'Settled', 'written_off' => 'Written off'], get('status')) ?></select>
 <select class="form-select form-select-sm" style="max-width:160px" name="branch"><?= options(['' => t('common.all_branches')] + $branches, get('branch')) ?></select>
 <select class="form-select form-select-sm" style="max-width:160px" name="product"><?= options(['' => 'All products'] + $products, get('product')) ?></select>
 <select class="form-select form-select-sm" style="max-width:160px" name="officer"><?= options(['' => 'All officers'] + $officers, get('officer')) ?></select>
 <button class="btn btn-sm btn-primary"><?= e(t('common.filter')) ?></button></form>
<div class="card"><div class="table-wrap"><table class="table table-hover table-sticky">
<thead><tr><th>Loan No</th><th><?= e(t('common.customer')) ?></th><th>Product</th><th><?= e(t('common.branch')) ?></th><th>Disbursed</th><th class="num"><?= e(t('common.principal')) ?></th><th>Terms</th><th class="num">Outstanding</th><th class="num">Arrears</th><th class="num">DPD</th><th><?= e(t('common.officer')) ?></th><th><?= e(t('common.status')) ?></th></tr></thead><tbody>
<?php foreach ($rows as $r): ?><tr>
 <td><a href="<?= url('loans/view', ['id' => $r['id']]) ?>"><?= e($r['loan_no']) ?></a></td><td><?= e($r['full_name']) ?><div class="small text-muted"><?= e($r['customer_no']) ?> · <?= e($r['mobile']) ?></div></td>
 <td><?= e($r['product']) ?></td><td><?= e($r['branch']) ?></td><td><?= e($r['disbursed_on']) ?></td><td class="num"><?= money($r['principal']) ?></td>
 <td class="small"><?= (int)$r['term'] ?> × <?= e(frequency_label($r['frequency'])) ?> @ <?= (float)$r['interest_rate'] ?>%</td>
 <td class="num"><?= money($r['outstanding']) ?></td><td class="num <?= (float)$r['arrears_amount'] > 0 ? 'text-danger fw-semibold' : '' ?>"><?= (float)$r['arrears_amount'] > 0 ? money($r['arrears_amount']) : '' ?></td>
 <td class="num <?= $r['days_overdue'] > 30 ? 'text-danger' : '' ?>"><?= (int)$r['days_overdue'] ?: '' ?></td><td><?= e($r['officer']) ?></td><td><?= status_badge($r['status']) ?></td>
</tr><?php endforeach; ?>
<?php if (!$rows): ?><tr><td colspan="12" class="text-muted text-center py-3"><?= e(t('common.no_records')) ?></td></tr><?php endif; ?>
</tbody></table></div></div>
<?php include __DIR__ . '/../partials_pager.php'; ?>
