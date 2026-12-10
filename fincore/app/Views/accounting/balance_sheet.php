<?php $route = 'accounting/balance_sheet'; $ok = $ta === $tl + $teq; ?>
<div class="fc-page-head"><h1><?= e(t('menu.balance_sheet')) ?></h1><span class="fc-sub">As at <?= e($to) ?></span></div>
<?php include __DIR__ . '/_dates.php'; ?>
<div class="row g-3"><div class="col-lg-6"><div class="card"><div class="card-header">Assets</div><div class="card-body"><table class="table table-sm">
<?php foreach ($sec['asset'] as $r): ?><tr><td><?= e($r['code'] . ' · ' . $r['name']) ?></td><td class="num"><?= money($r['bal']) ?></td></tr><?php endforeach; ?>
<tr class="total"><td>Total assets</td><td class="num"><?= money($ta) ?></td></tr></table></div></div></div>
<div class="col-lg-6"><div class="card"><div class="card-header">Liabilities & equity</div><div class="card-body"><table class="table table-sm">
<?php foreach ($sec['liability'] as $r): ?><tr><td><?= e($r['code'] . ' · ' . $r['name']) ?></td><td class="num"><?= money(-$r['bal']) ?></td></tr><?php endforeach; ?>
<tr class="total"><td>Total liabilities</td><td class="num"><?= money($tl) ?></td></tr>
<?php foreach ($sec['equity'] as $r): ?><tr><td><?= e($r['code'] . ' · ' . $r['name']) ?></td><td class="num"><?= money(-$r['bal']) ?></td></tr><?php endforeach; ?>
<tr><td>Current earnings (unappropriated profit)</td><td class="num"><?= money($earnings) ?></td></tr>
<tr class="total"><td>Total equity</td><td class="num"><?= money($teq) ?></td></tr>
<tr class="total"><td>Total liabilities & equity</td><td class="num"><?= money($tl + $teq) ?></td></tr></table>
<div class="text-end"><?= $ok ? '<span class="badge text-bg-success">Balanced</span>' : '<span class="badge text-bg-danger">Does not balance</span>' ?></div></div></div></div></div>
