<div class="page-head"><h1>Deliverables</h1></div>
<div class="tabs"><?php foreach (['open' => 'Open', 'pending' => 'Pending', 'in_progress' => 'In progress', 'ready' => 'Ready', 'delivered' => 'Delivered', 'all' => 'All'] as $k => $l): ?><a class="<?= $status === $k ? 'active' : '' ?>" href="?status=<?= $k ?>"><?= $l ?></a><?php endforeach; ?></div>
<div class="card"><div class="table-wrap"><table class="table">
  <tr><th>Deliverable</th><th>Job</th><th>Assigned</th><th>Due</th><th>Update</th></tr>
  <?php foreach ($items as $d): $late = $d['due_date'] && $d['due_date'] < today_local() && $d['status'] !== 'delivered'; ?><tr>
    <td><strong><?= e($d['title']) ?></strong><br><span class="tag"><?= e(str_replace('_', ' ', $d['type'])) ?></span><?php if ($d['delivery_link']): ?> <a href="<?= e($d['delivery_link']) ?>" target="_blank" rel="noopener">link</a><?php endif; ?></td>
    <td><a href="<?= url('/app/bookings/' . $d['booking_id']) ?>"><?= e($d['reference']) ?></a><br><span class="small muted"><?= e($d['customer_name']) ?> · <?= e(nice_date($d['start_at'])) ?></span></td>
    <td class="small"><?= e($d['assignee']) ?></td><td class="nowrap <?= $late ? 'text-danger' : '' ?>"><?= e($d['due_date']) ?><?= $late ? ' ' . icon('alert') : '' ?></td>
    <td><?php if (can('deliverables.update')): ?><form method="post" action="<?= url('/app/deliverables/' . $d['id']) ?>" class="flex" style="flex-wrap:nowrap"><?= csrf_field() ?>
      <select name="status" style="margin:0"><?php foreach (['pending', 'in_progress', 'ready', 'delivered'] as $s): ?><option value="<?= $s ?>" <?= selected($d['status'], $s) ?>><?= ucfirst(str_replace('_', ' ', $s)) ?></option><?php endforeach; ?></select>
      <input name="delivery_link" placeholder="Delivery link (https://…)" value="<?= e($d['delivery_link']) ?>" style="margin:0"><button class="btn btn-sm">Save</button></form><?php else: ?><span class="badge"><?= e($d['status']) ?></span><?php endif; ?></td></tr>
  <?php endforeach; ?>
  <?php if (!$items): ?><tr><td colspan="5" class="empty">Nothing here.</td></tr><?php endif; ?>
</table></div></div>
<?php if ($milestones && can('bookings.edit')): ?><div class="card"><h3>Open milestones</h3><table class="table"><?php foreach ($milestones as $m): ?><tr><td><?= e($m['title']) ?></td><td><a href="<?= url('/app/bookings/' . $m['booking_id']) ?>"><?= e($m['reference']) ?></a></td><td><?= $m['due_at'] ? e(nice_dt($m['due_at'])) : '' ?></td><td><?= $m['amount'] !== null ? money($m['amount']) : '' ?></td>
  <td><form method="post" action="<?= url('/app/milestones/' . $m['id'] . '/toggle') ?>"><?= csrf_field() ?><button class="btn btn-sm"><?= icon('check') ?> Done</button></form></td></tr><?php endforeach; ?></table></div><?php endif; ?>
