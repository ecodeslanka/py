<div class="fc-page-head"><h1><?= e(t('menu.reports')) ?></h1><span class="fc-sub">All reports respect your branch access. CSV exports are logged in the audit trail.</span></div>
<?php $groups = []; foreach ($reports as $k => $r) { $groups[$r[1]][$k] = $r; } ?>
<div class="row g-3"><?php foreach ($groups as $g => $items): ?><div class="col-md-6 col-xl-4"><div class="card h-100"><div class="card-header"><?= e($g) ?></div><div class="list-group list-group-flush">
<?php foreach ($items as $k => $r): ?><a class="list-group-item list-group-item-action" href="<?= url('reports/view', ['type' => $k]) ?>"><div class="fw-semibold"><?= e($r[0]) ?></div><div class="small text-muted"><?= e($r[2]) ?></div></a><?php endforeach; ?>
</div></div></div><?php endforeach; ?>
<?php if (can('accounting.view')): ?><div class="col-md-6 col-xl-4"><div class="card h-100"><div class="card-header">Financial statements</div><div class="list-group list-group-flush">
<a class="list-group-item list-group-item-action" href="<?= url('accounting/trial_balance') ?>"><div class="fw-semibold"><?= e(t('menu.trial_balance')) ?></div></a>
<a class="list-group-item list-group-item-action" href="<?= url('accounting/pl') ?>"><div class="fw-semibold"><?= e(t('menu.pl')) ?></div></a>
<a class="list-group-item list-group-item-action" href="<?= url('accounting/balance_sheet') ?>"><div class="fw-semibold"><?= e(t('menu.balance_sheet')) ?></div></a>
<a class="list-group-item list-group-item-action" href="<?= url('accounting/ledger') ?>"><div class="fw-semibold"><?= e(t('menu.cashbook')) ?></div></a>
<a class="list-group-item list-group-item-action" href="<?= url('accounting/reconcile_loans') ?>"><div class="fw-semibold">Loan sub-ledger reconciliation</div></a></div></div></div><?php endif; ?>
</div>
