<div class="page-head"><h1>Enquiries</h1><?php if (can('enquiries.create')): ?><a class="btn btn-primary" href="<?= url('/app/enquiries/new') ?>">+ Record enquiry</a><?php endif; ?></div>
<div class="tabs"><a class="<?= $status === 'open' ? 'active' : '' ?>" href="?status=open">Open pipeline</a>
  <?php foreach ($statuses as $k => $l): ?><a class="<?= $status === $k ? 'active' : '' ?>" href="?status=<?= e($k) ?>"><?= e($l) ?> <span class="muted">(<?= $counts[$k] ?? 0 ?>)</span></a><?php endforeach; ?>
  <a class="<?= $status === 'all' ? 'active' : '' ?>" href="?status=all">All</a></div>
<form class="filters card" method="get"><input type="hidden" name="status" value="<?= e($status) ?>"><input name="q" value="<?= e(input('q')) ?>" placeholder="Search customer, subject, venue">
  <select name="source"><option value="">Any source</option><?php foreach (['booking_page', 'contact_page', 'manual', 'phone', 'whatsapp', 'social', 'referral'] as $s): ?><option <?= selected(input('source'), $s) ?>><?= $s ?></option><?php endforeach; ?></select><button class="btn">Filter</button></form>
<div class="card"><div class="table-wrap"><table class="table">
  <tr><th>#</th><th>Customer</th><th>Event</th><th>Date</th><th>Package</th><th>Source</th><th>Status</th><th>Follow up</th><th>Assigned</th></tr>
  <?php foreach ($page['items'] as $e): $overdue = $e['follow_up_date'] && $e['follow_up_date'] < today_local(); ?><tr>
    <td><a href="<?= url('/app/enquiries/' . $e['id']) ?>">#<?= $e['id'] ?></a></td>
    <td><a href="<?= url('/app/enquiries/' . $e['id']) ?>"><strong><?= e($e['customer_name']) ?></strong></a><br><span class="small muted"><?= e($e['customer_phone']) ?></span></td>
    <td><?= e($e['event_type'] ?: $e['subject']) ?><br><span class="small muted"><?= e($e['venue']) ?></span></td>
    <td class="nowrap"><?= e($e['event_date'] ?: '–') ?></td><td class="small"><?= e($e['service_name']) ?></td><td class="small"><?= e($e['source']) ?></td>
    <td><span class="badge"><?= e($statuses[$e['status']] ?? $e['status']) ?></span></td>
    <td class="nowrap <?= $overdue ? 'text-danger' : '' ?>"><?= e($e['follow_up_date'] ?: '') ?><?= $overdue ? ' ' . icon('alert') : '' ?></td><td class="small"><?= e($e['assignee']) ?></td></tr>
  <?php endforeach; ?>
  <?php if (!$page['items']): ?><tr><td colspan="9" class="empty">No enquiries here.</td></tr><?php endif; ?>
</table></div><?php partial('pagination', ['page' => $page]); ?></div>
