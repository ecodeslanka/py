<?php $route = 'accounting/trial_balance'; $d = $c = 0; ?>
<div class="fc-page-head"><h1><?= e(t('menu.trial_balance')) ?></h1><span class="fc-sub">As at <?= e($to) ?></span></div>
<?php include __DIR__ . '/_dates.php'; ?>
<div class="card"><div class="table-wrap"><table class="table table-sm"><thead><tr><th>Code</th><th>Account</th><th>Type</th><th class="num">Debit</th><th class="num">Credit</th></tr></thead><tbody>
<?php foreach ($rows as $r): if ($r['bal'] > 0) { $d += $r['bal']; } else { $c -= $r['bal']; } ?><tr><td><?= e($r['code']) ?></td><td><a href="<?= url('accounting/ledger', ['account' => $r['id'], 'to' => $to]) ?>"><?= e($r['name']) ?></a></td><td><?= e(ucfirst($r['type'])) ?></td><td class="num"><?= $r['bal'] > 0 ? money($r['bal']) : '' ?></td><td class="num"><?= $r['bal'] < 0 ? money(-$r['bal']) : '' ?></td></tr><?php endforeach; ?>
<tr class="total"><td colspan="3">Total <?= $d === $c ? '<span class="badge text-bg-success">Balanced</span>' : '<span class="badge text-bg-danger">Out of balance</span>' ?></td><td class="num"><?= money($d) ?></td><td class="num"><?= money($c) ?></td></tr></tbody></table></div></div>
