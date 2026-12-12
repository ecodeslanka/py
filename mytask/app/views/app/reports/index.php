<?php $bar = function (array $rows, string $label, string $val) { $max = max(1, ...array_map(fn($r) => (float) $r[$val], $rows ?: [[$val => 1]]));
  foreach ($rows as $r) echo '<div class="hbar"><span>' . e($r[$label]) . '</span><div><i style="width:' . round((float) $r[$val] / $max * 100) . '%"></i></div><b>' . e($r[$val]) . '</b></div>'; }; ?>
<div class="page-head"><h1>Reports</h1>
  <div class="flex"><?php foreach (['bookings', 'payments', 'staff'] + (module_on('enquiries') ? [3 => 'enquiries'] : []) as $x): ?><a class="btn btn-sm" href="<?= url('/app/reports/export/' . $x . '?from=' . $from . '&to=' . $to) ?>">⬇ <?= ucfirst($x) ?> CSV</a><?php endforeach; ?></div></div>
<?php include __DIR__ . '/_range.php'; ?>
<div class="grid grid-4">
  <div class="stat"><div class="label"><?= e(term('bookings', 'Bookings')) ?></div><div class="value"><?= (int) $kpi['n'] ?></div></div>
  <div class="stat"><div class="label">Booked value</div><div class="value"><?= money($kpi['value']) ?></div></div>
  <div class="stat"><div class="label">Payments received</div><div class="value"><?= money($revenue) ?></div></div>
  <div class="stat"><div class="label">Cancelled / no-show</div><div class="value"><?= (int) $kpi['cancelled'] ?> / <?= (int) $kpi['no_show'] ?></div></div>
  <div class="stat"><div class="label">Online bookings</div><div class="value"><?= (int) $kpi['online'] ?></div></div>
  <div class="stat"><div class="label">Customers (returning)</div><div class="value"><?= (int) $customers['total'] ?> (<?= (int) $customers['returning_n'] ?>)</div></div>
  <div class="stat"><div class="label">Rating</div><div class="value"><?= $reviews['avg'] ?: '–' ?> ★ <small class="muted">(<?= $reviews['count'] ?>)</small></div></div>
  <?php if ($enq): ?><div class="stat"><div class="label">Enquiry conversion</div><div class="value"><?= $enq['n'] ? round($enq['converted'] / $enq['n'] * 100) : 0 ?>% <small class="muted"><?= (int) $enq['converted'] ?>/<?= (int) $enq['n'] ?></small></div></div><?php endif; ?>
</div>
<div class="grid grid-2">
  <div class="card"><h3>Bookings per day</h3><?php $bar($daily, 'd', 'n'); ?><?php if (!$daily): ?><p class="empty">No data.</p><?php endif; ?></div>
  <div class="card"><h3>Top <?= e(strtolower(term('services', 'services'))) ?></h3><?php $bar($services, 'name', 'n'); ?></div>
  <div class="card"><h3><?= e(term('staff', 'Staff')) ?> performance & commission</h3><table class="table"><tr><th>Name</th><th>Jobs</th><th class="right">Value</th><th class="right">Commission</th></tr>
    <?php foreach ($staff as $s): ?><tr><td><?= e($s['name']) ?></td><td><?= (int) $s['n'] ?></td><td class="right"><?= money($s['value']) ?></td><td class="right"><?= (float) $s['commission_pct'] ? money($s['commission']) . ' <span class="small muted">(' . (float) $s['commission_pct'] . '%)</span>' : '–' ?></td></tr><?php endforeach; ?></table></div>
  <div class="card"><h3>Booking sources</h3><?php $bar($sources, 'source', 'n'); ?><h3 class="mt">Status breakdown</h3><?php $bar($statuses, 'status', 'n'); ?></div>
  <?php if ($pages): ?><div class="card"><h3>Public page analytics</h3><table class="table"><tr><th>Page</th><th>Event</th><th>Count</th></tr><?php foreach ($pages as $p): ?><tr><td><?= e($p['page_type']) ?></td><td><?= e(str_replace('_', ' ', $p['event_type'])) ?></td><td><?= (int) $p['n'] ?></td></tr><?php endforeach; ?></table></div><?php endif; ?>
  <div class="card"><h3>Notification delivery</h3><table class="table"><tr><th>Channel</th><th>Status</th><th>Count</th></tr><?php foreach ($notif as $n): ?><tr><td><?= e($n['channel']) ?></td><td><?= e($n['status']) ?></td><td><?= (int) $n['n'] ?></td></tr><?php endforeach; ?></table></div>
</div>
