<div class="page-head"><h1>Platform dashboard</h1><a class="btn btn-primary" href="<?= url('/admin/tenants/new') ?>">+ New tenant</a></div>
<div class="grid grid-4">
  <?php foreach ([['Tenants', $s['tenants'], $s['new30'] . ' new in 30 days'], ['Active / trial', $s['active'] . ' / ' . $s['trial'], 'Trial → paid ' . $conversion . '%'], ['MRR', money($s['mrr']), 'Revenue 30d: ' . money($s['revenue30'])], ['Overdue invoices', money($s['overdue']), $s['suspended'] . ' read-only/suspended'],
      ['Bookings (30d)', $s['bookings30'], 'across all tenants'], ['Open tickets', $s['tickets'], '<a href="' . url('/admin/support') . '">View</a>'], ['Failed messages (30d)', $s['failed'], '<a href="' . url('/admin/messages?status=failed') . '">View</a>'], ['Flagged reviews', $s['flagged'], '<a href="' . url('/admin/reviews') . '">Moderate</a>']] as [$l, $v, $sub]): ?>
  <div class="stat"><div class="label"><?= e($l) ?></div><div class="value"><?= e((string) $v) ?></div><div class="sub"><?= $sub ?></div></div><?php endforeach; ?>
</div>
<div class="grid grid-2 mt">
  <div class="card"><h3>Tenants by industry</h3><?php foreach ($byIndustry as $r): ?><div class="hbar"><span><?= e($r['name']) ?></span><div><i style="width:<?= $s['tenants'] ? round($r['n'] / $s['tenants'] * 100) : 0 ?>%"></i></div><b><?= (int) $r['n'] ?></b></div><?php endforeach; ?>
    <h3 class="mt">Subscriptions by plan</h3><?php foreach ($byPlan as $r): ?><div class="hbar"><span><?= e($r['name']) ?></span><div><i style="width:<?= $s['tenants'] ? min(100, round($r['n'] / $s['tenants'] * 100)) : 0 ?>%"></i></div><b><?= (int) $r['n'] ?></b></div><?php endforeach; ?></div>
  <div class="card"><h3>Trials ending soon</h3><table class="table"><?php foreach ($expiring as $r): ?><tr><td><a href="<?= url('/admin/tenants/' . $r['id']) ?>"><?= e($r['name']) ?></a></td><td class="right"><?= e(nice_date($r['trial_ends_at'])) ?></td></tr><?php endforeach; ?><?php if (!$expiring): ?><tr><td class="empty">None this week.</td></tr><?php endif; ?></table>
    <h3>Newest tenants</h3><table class="table"><?php foreach ($recent as $r): ?><tr><td><a href="<?= url('/admin/tenants/' . $r['id']) ?>"><?= e($r['name']) ?></a></td><td><span class="badge"><?= e($r['status']) ?></span></td><td class="small right"><?= e(nice_date($r['created_at'])) ?></td></tr><?php endforeach; ?></table>
    <h3>Messages sent (30d)</h3><p><?php foreach ($usage as $u): ?><span class="tag"><?= e($u['channel']) ?>: <?= (int) $u['n'] ?></span> <?php endforeach; ?></p></div>
</div>
