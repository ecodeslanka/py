<div class="page-head"><h1>Notifications</h1></div>
<?php $tab = 'logs'; include __DIR__ . '/_tabs.php'; ?>
<form class="filters card" method="get">
  <select name="status"><option value="">Any status</option><?php foreach (['queued', 'sent', 'delivered', 'read', 'failed', 'skipped'] as $s): ?><option <?= selected(input('status'), $s) ?>><?= $s ?></option><?php endforeach; ?></select>
  <select name="channel"><option value="">Any channel</option><?php foreach (NotificationService::CHANNELS as $k => $l): ?><option value="<?= $k ?>" <?= selected(input('channel'), $k) ?>><?= $l ?></option><?php endforeach; ?></select>
  <select name="event"><option value="">Any event</option><?php foreach (NotificationService::EVENTS as $k => $l): ?><option value="<?= $k ?>" <?= selected(input('event'), $k) ?>><?= e($l) ?></option><?php endforeach; ?></select><button class="btn">Filter</button></form>
<div class="card"><div class="table-wrap"><table class="table">
  <tr><th>When</th><th>Event</th><th>Channel</th><th>To</th><th>Booking</th><th>Status</th><th>Attempts</th></tr>
  <?php foreach ($page['items'] as $l): ?><tr><td class="small nowrap"><?= e(nice_dt($l['created_at'])) ?><?= $l['status'] === 'queued' ? '<br>⏰ ' . e(nice_dt($l['scheduled_at'])) : '' ?></td>
    <td class="small"><?= e(NotificationService::EVENTS[$l['event']] ?? $l['event']) ?></td><td><?= e($l['channel']) ?></td><td class="small"><?= e($l['recipient_type']) ?>: <?= e($l['recipient']) ?></td>
    <td><?= $l['booking_id'] ? '<a href="' . url('/app/bookings/' . $l['booking_id']) . '">' . e($l['reference']) . '</a>' : '' ?></td>
    <td><span class="badge <?= $l['status'] === 'failed' ? 'badge-cancelled' : (in_array($l['status'], ['sent', 'delivered', 'read'], true) ? 'badge-confirmed' : '') ?>"><?= e($l['status']) ?></span><?= $l['error'] ? '<br><span class="small text-danger">' . e($l['error']) . '</span>' : '' ?></td>
    <td><?= (int) $l['attempts'] ?></td></tr><?php endforeach; ?>
  <?php if (!$page['items']): ?><tr><td colspan="7" class="empty">No messages yet.</td></tr><?php endif; ?>
</table></div><?php partial('pagination', ['page' => $page]); ?></div>
