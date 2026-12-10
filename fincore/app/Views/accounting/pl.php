<?php $route = 'accounting/pl'; $net = $ti - $te; ?>
<div class="fc-page-head"><h1><?= e(t('menu.pl')) ?></h1><span class="fc-sub"><?= e($from) ?> to <?= e($to) ?></span></div>
<?php include __DIR__ . '/_dates.php'; ?>
<div class="card" style="max-width:760px"><div class="card-body"><table class="table table-sm">
<tr class="table-light"><th colspan="2">Income</th></tr>
<?php foreach ($income as $r): ?><tr><td class="ps-3"><?= e($r['code'] . ' · ' . $r['name']) ?></td><td class="num"><?= money(-$r['bal']) ?></td></tr><?php endforeach; ?>
<tr class="total"><td>Total income</td><td class="num"><?= money($ti) ?></td></tr>
<tr class="table-light"><th colspan="2">Expenses</th></tr>
<?php foreach ($expense as $r): ?><tr><td class="ps-3"><?= e($r['code'] . ' · ' . $r['name']) ?></td><td class="num"><?= money($r['bal']) ?></td></tr><?php endforeach; ?>
<tr class="total"><td>Total expenses</td><td class="num"><?= money($te) ?></td></tr>
<tr class="total fs-6"><td><?= $net >= 0 ? 'Net profit' : 'Net loss' ?></td><td class="num <?= $net >= 0 ? 'text-success' : 'text-danger' ?>"><?= money($net) ?></td></tr>
</table></div></div>
