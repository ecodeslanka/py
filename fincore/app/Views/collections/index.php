<?php $qs = $_GET; ?>
<div class="fc-page-head d-flex justify-content-between align-items-end flex-wrap gap-2"><div><h1><?= e(t('menu.due_today')) ?></h1><span class="fc-sub">Instalments due on or before <?= e($date) ?></span></div>
 <div class="d-flex gap-1 no-print"><button class="btn btn-sm btn-light" onclick="window.print()"><i class="bi bi-printer"></i> Print sheet</button><?php if (can('reports.export')): $qs['export'] = 'csv'; ?><a class="btn btn-sm btn-light" href="index.php?<?= e(http_build_query($qs)) ?>"><i class="bi bi-download"></i> CSV</a><?php endif; ?></div></div>
<form class="filter-bar row g-2 no-print" method="get"><input type="hidden" name="r" value="collections">
 <div class="col-md-2"><input class="form-control form-control-sm" type="date" name="date" value="<?= e($date) ?>"></div>
 <div class="col-md-2"><select class="form-select form-select-sm" name="view"><?= options(['due' => 'Due + arrears', 'today' => 'Due on date only', 'arrears' => 'Arrears only'], $viewMode) ?></select></div>
 <div class="col-md-2"><select class="form-select form-select-sm" name="branch"><?= options($branches, get('branch'), true, 'All branches') ?></select></div>
 <div class="col-md-2"><select class="form-select form-select-sm" name="officer"><?= options($officers, get('officer'), true, 'All officers') ?></select></div>
 <div class="col-md-2"><select class="form-select form-select-sm" name="route"><?= options($routes, get('route'), true, 'All routes') ?></select></div>
 <div class="col-md-2"><button class="btn btn-sm btn-primary w-100"><?= e(t('common.filter')) ?></button></div></form>
<?php $sumDue = $sumArr = $sumCol = 0; foreach ($rows as $r) { $sumDue += \App\Core\Money::toCents($r['due_today']); $sumArr += \App\Core\Money::toCents($r['arrears']); $sumCol += \App\Core\Money::toCents($r['collected']); } ?>
<div class="row g-2 mb-2">
 <div class="col-6 col-md-3"><div class="kpi"><div class="kpi-label">Loans on sheet</div><div class="kpi-value"><?= count($rows) ?></div></div></div>
 <div class="col-6 col-md-3"><div class="kpi k-orange"><div class="kpi-label">Due on <?= e($date) ?></div><div class="kpi-value"><?= money($sumDue) ?></div></div></div>
 <div class="col-6 col-md-3"><div class="kpi k-red"><div class="kpi-label">Arrears</div><div class="kpi-value"><?= money($sumArr) ?></div></div></div>
 <div class="col-6 col-md-3"><div class="kpi k-green"><div class="kpi-label">Collected on date</div><div class="kpi-value"><?= money($sumCol) ?></div></div></div>
</div>
<div class="card"><div class="table-wrap"><table class="table table-sm table-hover"><thead><tr><th>Loan</th><th>Customer</th><th>Mobile</th><th>Address</th><th>Officer</th><th class="num">Due</th><th class="num">Arrears</th><th class="num">DPD</th><th class="num">Collected</th><th class="no-print"></th><th class="print-only">Signature</th></tr></thead><tbody>
<?php foreach ($rows as $r): ?><tr><td><a href="<?= url('loans/view', ['id' => $r['id']]) ?>"><?= e($r['loan_no']) ?></a></td><td><?= e($r['full_name']) ?><div class="small text-muted"><?= e($r['customer_no']) ?></div></td><td><a href="tel:<?= e($r['mobile']) ?>"><?= e($r['mobile']) ?></a></td><td class="small"><?= e($r['curr_address']) ?></td><td class="small"><?= e($r['officer']) ?></td>
 <td class="num"><?= money($r['due_today']) ?></td><td class="num <?= (float)$r['arrears'] > 0 ? 'text-danger' : '' ?>"><?= money($r['arrears']) ?></td><td class="num"><?= (int)$r['days_overdue'] ?></td><td class="num text-success"><?= (float)$r['collected'] ? money($r['collected']) : '' ?></td>
 <td class="no-print"><?php if (can('payments.create')): ?><a class="btn btn-sm btn-success py-0" href="<?= url('loans/pay', ['id' => $r['id']]) ?>">Pay</a><?php endif; ?></td><td class="print-only"></td></tr><?php endforeach; ?>
<?php if (!$rows): ?><tr><td colspan="11" class="text-muted"><?= e(t('common.no_records')) ?></td></tr><?php endif; ?></tbody></table></div></div>
