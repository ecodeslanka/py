<?php $wf = workflow(); ?>
<div class="page-head"><h1><?= e(term('bookings', 'Bookings')) ?></h1>
  <?php if (can('bookings.create')): ?><a class="btn btn-primary" href="<?= url('/app/bookings/new') ?>">+ New <?= e(strtolower(term('booking', 'booking'))) ?></a><?php endif; ?></div>
<?php if ($customers): ?><div class="card"><strong>Matching customers:</strong> <?php foreach ($customers as $c): ?><a class="tag" href="<?= url('/app/customers/' . $c['id']) ?>"><?= e($c['name']) ?> <?= e($c['phone']) ?></a><?php endforeach; ?></div><?php endif; ?>
<div class="tabs">
  <?php foreach (['upcoming' => 'Upcoming', 'past' => 'Past', 'all' => 'All'] as $k => $l): ?><a class="<?= $when === $k ? 'active' : '' ?>" href="?<?= e(http_build_query(array_merge($_GET, ['when' => $k, 'page' => 1]))) ?>"><?= $l ?></a><?php endforeach; ?>
</div>
<form class="filters">
  <input type="hidden" name="when" value="<?= e($when) ?>">
  <label>Search<input name="q" value="<?= e(input('q')) ?>" placeholder="Ref, name, phone"></label>
  <label>Status<select name="status"><option value="">All</option><?php foreach ($wf['statuses'] as $s): ?><option value="<?= e($s['key']) ?>" <?= selected(input('status'), $s['key']) ?>><?= e($s['label']) ?></option><?php endforeach; ?></select></label>
  <?php if ($staff && can('bookings.view')): ?><label><?= e(term('staff', 'Staff')) ?><select name="staff_id"><option value="">All</option><?php foreach ($staff as $s): ?><option value="<?= $s['id'] ?>" <?= selected(input('staff_id'), $s['id']) ?>><?= e($s['name']) ?></option><?php endforeach; ?></select></label><?php endif; ?>
  <label>From<input type="date" name="from" value="<?= e(input('from')) ?>"></label>
  <label>To<input type="date" name="to" value="<?= e(input('to')) ?>"></label>
  <label class="check" style="margin:0 0 .4rem"><input type="checkbox" name="balance" value="1" <?= checked(input('balance')) ?>> Balance due</label>
  <button class="btn btn-sm">Filter</button>
</form>
<div class="card"><div class="table-wrap">
<table class="table">
  <tr><th>When</th><th>Ref</th><th><?= e(term('customer', 'Customer')) ?></th><th>Services</th><th><?= e(term('staff', 'Staff')) ?></th><th>Status</th><th class="right">Total</th><th class="right">Balance</th></tr>
  <?php foreach ($list['items'] as $b): ?>
    <tr><td class="nowrap"><?= e(local($b['start_at'], 'D j M')) ?><br><span class="small muted"><?= e(local($b['start_at'], 'g:i A')) ?></span></td>
      <td><a href="<?= url('/app/bookings/' . $b['id']) ?>"><strong><?= e($b['reference']) ?></strong></a><?php if ($b['booking_type'] !== 'appointment'): ?><br><span class="tag"><?= e(str_replace('_', ' ', $b['booking_type'])) ?></span><?php endif; ?></td>
      <td><?= e($b['customer_name']) ?><br><span class="small muted"><?= e($b['customer_phone']) ?></span></td>
      <td class="small"><?= e($b['services']) ?></td><td class="small"><?= e($b['staff_name'] ?: '–') ?></td>
      <td><?= status_badge($b['status'], $wf) ?></td>
      <td class="right nowrap"><?= money($b['total']) ?></td>
      <td class="right nowrap <?= $b['total'] > $b['amount_paid'] ? 'text-danger' : '' ?>"><?= money(max(0, $b['total'] - $b['amount_paid'])) ?></td></tr>
  <?php endforeach; ?>
  <?php if (!$list['items']): ?><tr><td colspan="8" class="empty">No <?= e(strtolower(term('bookings', 'bookings'))) ?> found.</td></tr><?php endif; ?>
</table></div>
<?php partial('pagination', ['list' => $list]); ?></div>
