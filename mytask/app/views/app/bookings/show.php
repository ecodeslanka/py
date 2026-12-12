<?php $t = current_tenant(); $wf = workflow(); $due = max(0, (float) $b['total'] - (float) $b['amount_paid']); $cv = jdec($b['custom_values']); $fields = []; foreach (tcfg('form_fields', []) as $f) $fields[$f['key']] = $f['label']; ?>
<div class="page-head">
  <div><h1><?= e(term('booking', 'Booking')) ?> <?= e($b['reference']) ?> <?= status_badge($b['status'], $wf) ?></h1>
    <div class="muted"><?= e(nice_dt($b['start_at'])) ?><?= $b['booking_type'] !== 'appointment' && $b['booking_type'] !== 'walk_in' ? ' → ' . e(nice_dt($b['end_at'])) : ' – ' . e(local($b['end_at'], 'g:i A')) ?> · <?= e(ucfirst(str_replace('_', ' ', $b['booking_type']))) ?> · source: <?= e($b['source']) ?></div></div>
  <div class="flex">
    <a class="btn btn-sm" target="_blank" href="<?= url('/booking/' . $b['manage_token']) ?>">Customer view ↗</a>
    <?php if (can('bookings.edit')): ?><form method="post" action="<?= url('/app/bookings/' . $b['id'] . '/remind') ?>" class="inline"><?= csrf_field() ?><button class="btn btn-sm"><?= icon('bell') ?> Send reminder</button></form><?php endif; ?>
    <?php if (can('bookings.create') && module_on('rebooking')): ?><a class="btn btn-sm" href="<?= url('/app/bookings/new?customer_id=' . $b['customer_id']) ?>"><?= icon('refresh') ?> Rebook</a><?php endif; ?>
  </div>
</div>
<?php if ($b['hold_expires_at']): ?><div class="alert alert-warn"><?= icon('hourglass') ?> Held until <?= e(nice_dt($b['hold_expires_at'])) ?> awaiting deposit of <?= money($b['deposit_due']) ?>. It will be released automatically if unpaid.</div><?php endif; ?>
<div class="grid" style="grid-template-columns:2fr 1fr;align-items:start">
<div>
  <?php if ($transitions): ?>
  <div class="card"><h3>Update status</h3>
    <form method="post" action="<?= url('/app/bookings/' . $b['id'] . '/status') ?>" class="flex"><?= csrf_field() ?>
      <?php foreach ($transitions as $to): $def = BookingService::statusDef($t, $to); ?>
        <button class="btn btn-sm" name="status" value="<?= e($to) ?>" style="border-color:<?= e($def['color'] ?? '#ccc') ?>" <?= in_array($to, ['cancelled', 'no_show', 'lost', 'refunded'], true) ? 'data-confirm="Mark as ' . e($def['label']) . '?"' : '' ?>><?= e($def['label'] ?? $to) ?></button>
      <?php endforeach; ?>
      <input name="reason" placeholder="Reason / note (optional)" style="max-width:260px;margin:0">
    </form></div>
  <?php endif; ?>

  <div class="card"><div class="card-head"><h3>Details</h3><?php if (can('bookings.edit') && !in_array($b['status'], ['cancelled', 'no_show'], true)): ?><a class="btn btn-sm" href="<?= url('/app/bookings/' . $b['id'] . '/bill') ?>"><?= icon('package') ?> <?= is_industry('photography') ? 'Change package / add-ons' : 'Edit items' ?></a><?php endif; ?></div>
    <dl class="meta">
      <dt><?= e(term('customer', 'Customer')) ?></dt><dd><?php if (can('customers.view')): ?><a href="<?= url('/app/customers/' . $customer['id']) ?>"><?= e($customer['name']) ?></a><?php else: ?><?= e($customer['name']) ?><?php endif; ?> · <?= e($customer['phone']) ?> <?= e($customer['email']) ?>
        <?php if ($customer['phone']): ?> · <a href="<?= e(PageService::whatsappLink($customer['phone'], 'Hi ' . $customer['name'] . ', ')) ?>" target="_blank">WhatsApp</a><?php endif; ?></dd>
      <dt><?= is_industry('photography') ? 'Package & items' : 'Services' ?></dt><dd><?php foreach ($items as $i): ?><?= e($i['name']) ?><?= (int) $i['qty'] > 1 ? ' × ' . (int) $i['qty'] : '' ?> <span class="small muted">(<?= $i['duration_min'] ? (int) $i['duration_min'] . ' min, ' : '' ?><?= money($i['price']) ?>)</span><br><?php endforeach; ?></dd>
      <dt><?= e(term('staff', 'Staff')) ?></dt><dd><?= e($b['staff_name'] ?: 'Unassigned') ?></dd>
      <?php if ($b['event_type']): ?><dt>Event type</dt><dd><?= e($b['event_type']) ?></dd><?php endif; ?>
      <?php if ($b['venue']): ?><dt>Venue</dt><dd><?= e($b['venue']) ?></dd><?php endif; ?>
      <?php if ($b['guest_count']): ?><dt>Guests</dt><dd><?= (int) $b['guest_count'] ?></dd><?php endif; ?>
      <?php foreach ($cv as $k => $v): ?><dt><?= e($fields[$k] ?? ucfirst(str_replace('_', ' ', $k))) ?></dt><dd><?= nl2br(e($v)) ?></dd><?php endforeach; ?>
      <?php if ($b['customer_notes']): ?><dt>Customer notes</dt><dd><?= nl2br(e($b['customer_notes'])) ?></dd><?php endif; ?>
      <?php if ($b['cancel_reason']): ?><dt>Cancel reason</dt><dd><?= e($b['cancel_reason']) ?></dd><?php endif; ?>
      <?php if ($customer['sensitive_notes'] && can('customers.view')): ?><dt><?= icon('alert') ?> Sensitivities</dt><dd><?= e($customer['sensitive_notes']) ?></dd><?php endif; ?>
    </dl>
    <?php if ($files): ?><h4 class="mt">Files</h4><?php foreach ($files as $f): ?><a class="tag" target="_blank" href="<?= e(MediaService::signedUrl((int) $f['id'])) ?>"><?= icon('link') ?> <?= e($f['original_name']) ?></a><?php endforeach; ?><?php endif; ?>
  </div>

  <?php if (module_on('team') || module_on('events')): ?>
  <div class="card"><h3>Team</h3>
    <ul class="list-plain"><?php foreach ($team as $m): ?><li class="flex between"><span><?= e($m['name']) ?> <span class="tag"><?= e(tcfg('team_roles', [])[$m['role']] ?? $m['role']) ?></span></span>
      <?php if (can('bookings.edit')): ?><form method="post" action="<?= url('/app/bookings/' . $b['id'] . '/team/' . $m['staff_id'] . '/remove') ?>" class="inline"><?= csrf_field() ?><button class="btn btn-sm btn-danger">Remove</button></form><?php endif; ?></li><?php endforeach; ?></ul>
    <?php if (can('bookings.edit')): ?><form method="post" action="<?= url('/app/bookings/' . $b['id'] . '/team') ?>" class="flex mt"><?= csrf_field() ?>
      <select name="staff_id" style="max-width:200px;margin:0"><?php foreach ($staff as $s): ?><option value="<?= $s['id'] ?>"><?= e($s['name']) ?></option><?php endforeach; ?></select>
      <select name="role" style="max-width:180px;margin:0"><?php foreach (tcfg('team_roles', ['lead' => 'Lead', 'assistant' => 'Assistant']) as $k => $l): ?><option value="<?= e($k) ?>"><?= e($l) ?></option><?php endforeach; ?></select>
      <label class="check" style="margin:0"><input type="checkbox" name="override" value="1"> assign anyway</label><button class="btn btn-sm">Assign</button></form><?php endif; ?>
  </div>
  <?php endif; ?>

  <?php if (module_on('deliverables')): ?>
  <div class="card"><h3>Deliverables</h3>
    <table class="table"><?php foreach ($deliverables as $d): ?><tr><td><?= e($d['title']) ?> <span class="tag"><?= e(str_replace('_', ' ', $d['type'])) ?></span><br><span class="small muted"><?= e($d['assignee'] ?: '') ?></span></td><td><?= status_badge($d['status']) ?></td><td><?= e($d['due_date'] ? nice_date($d['due_date']) : '') ?></td>
      <td><form method="post" action="<?= url('/app/deliverables/' . $d['id']) ?>" class="flex"><?= csrf_field() ?><select name="status" style="margin:0;padding:.25rem" onchange="this.form.submit()"><?php foreach (['pending', 'in_progress', 'ready', 'delivered'] as $s): ?><option <?= selected($d['status'], $s) ?>><?= $s ?></option><?php endforeach; ?></select></form></td></tr><?php endforeach; ?></table>
    <?php if (can('deliverables.create')): ?><form method="post" action="<?= url('/app/bookings/' . $b['id'] . '/deliverable') ?>" class="flex mt"><?= csrf_field() ?>
      <input name="title" placeholder="e.g. 300 edited photos" style="max-width:220px;margin:0" required>
      <select name="type" style="max-width:160px;margin:0"><?php foreach (['photo_selection', 'editing', 'album', 'video', 'digital_delivery', 'prints', 'other'] as $ty): ?><option value="<?= $ty ?>"><?= str_replace('_', ' ', $ty) ?></option><?php endforeach; ?></select>
      <select name="assigned_to" style="max-width:150px;margin:0"><option value="">Assignee</option><?php foreach ($staff as $s): ?><option value="<?= $s['id'] ?>"><?= e($s['name']) ?></option><?php endforeach; ?></select>
      <input type="date" name="due_date" style="max-width:160px;margin:0"><button class="btn btn-sm">Add</button></form><?php endif; ?>
  </div>
  <?php endif; ?>

  <?php if (module_on('milestones')): ?>
  <div class="card"><h3>Shoot schedule & milestones</h3>
    <ul class="list-plain"><?php foreach ($milestones as $m): ?><li class="flex between"><span><?= $m['is_done'] ? icon('check-circle','text-success') : icon('circle','muted') ?> <?= e($m['title']) ?> <span class="small muted"><?= e($m['due_at'] ? nice_dt($m['due_at']) : '') ?> <?= $m['amount'] ? '· ' . money($m['amount']) : '' ?></span></span>
      <form method="post" action="<?= url('/app/milestones/' . $m['id'] . '/toggle') ?>" class="inline"><?= csrf_field() ?><button class="btn btn-sm"><?= $m['is_done'] ? 'Undo' : 'Done' ?></button></form></li><?php endforeach; ?></ul>
    <?php if (can('bookings.edit')): ?><form method="post" action="<?= url('/app/bookings/' . $b['id'] . '/milestone') ?>" class="flex mt"><?= csrf_field() ?>
      <input name="title" placeholder="Call time / coverage block / milestone payment" style="max-width:280px;margin:0" required><input type="datetime-local" name="due_at" style="max-width:220px;margin:0"><input type="number" step="0.01" name="amount" placeholder="Amount" style="max-width:120px;margin:0"><button class="btn btn-sm">Add</button></form><?php endif; ?>
  </div>
  <?php endif; ?>

  <?php if (can('bookings.edit')): ?>
  <div class="card"><h3>Notes & files</h3>
    <form method="post" action="<?= url('/app/bookings/' . $b['id'] . '/notes') ?>" enctype="multipart/form-data"><?= csrf_field() ?>
      <label>Internal notes<textarea name="internal_notes"><?= e($b['internal_notes']) ?></textarea></label>
      <?php if (module_on('customer_history')): ?><label>Add treatment / session note to customer history<input name="treatment_note"></label><?php endif; ?>
      <?php if (module_on('events')): ?><div class="form-grid"><label>Event type<input name="event_type" value="<?= e($b['event_type']) ?>"></label><label>Venue<input name="venue" value="<?= e($b['venue']) ?>"></label></div><?php endif; ?>
      <label>Attach files<input type="file" name="files[]" multiple></label>
      <button class="btn btn-sm">Save</button></form></div>
  <?php endif; ?>

  <div class="card"><h3>Messages</h3>
    <?php if (!$messages): ?><p class="small muted">No messages yet.</p><?php endif; ?>
    <table class="table small"><?php foreach ($messages as $m): ?><tr><td class="nowrap"><?= e(local($m['created_at'], 'j M g:i A')) ?></td><td><?= e(NotificationService::EVENTS[$m['event']] ?? $m['event']) ?></td><td><?= e($m['channel']) ?> → <?= e($m['recipient_type']) ?></td><td><?= status_badge($m['status']) ?><?= $m['error'] ? '<br><span class="muted">' . e($m['error']) . '</span>' : '' ?></td></tr><?php endforeach; ?></table></div>
</div>

<div>
  <div class="card"><div class="card-head"><h3>Payment</h3><?php if (can('bookings.edit') && !in_array($b['status'], ['cancelled', 'no_show'], true)): ?><a class="btn btn-sm" href="<?= url('/app/bookings/' . $b['id'] . '/bill') ?>"><?= icon('edit') ?> Edit bill</a><?php endif; ?></div>
    <dl class="meta"><dt>Subtotal</dt><dd><?= money($b['subtotal']) ?></dd>
      <?php if ((float) $b['discount']): ?><dt>Discount</dt><dd>-<?= money($b['discount']) ?></dd><?php endif; ?>
      <?php if ((float) $b['travel_fee']): ?><dt>Travel</dt><dd><?= money($b['travel_fee']) ?></dd><?php endif; ?>
      <?php if ((float) $b['tax']): ?><dt>Tax</dt><dd><?= money($b['tax']) ?></dd><?php endif; ?>
      <dt>Total</dt><dd><strong><?= money($b['total']) ?></strong></dd><dt>Deposit</dt><dd><?= money($b['deposit_due']) ?></dd>
      <dt>Paid</dt><dd class="text-success"><?= money($b['amount_paid']) ?></dd><dt>Balance</dt><dd class="<?= $due > 0 ? 'text-danger' : '' ?>"><strong><?= money($due) ?></strong></dd></dl>
    <?php if ($payments): ?><hr><ul class="list-plain small"><?php foreach ($payments as $p): ?><li class="flex between"><span><?= e($p['receipt_no']) ?> · <?= e($p['method']) ?> · <?= e($p['type']) ?><br><span class="muted"><?= e(local($p['received_at'], 'j M Y')) ?></span></span>
      <span><?= money($p['amount']) ?><?php if (can('payments.view')): ?> <a href="<?= url('/app/bookings/' . $b['id'] . '/receipt/' . $p['id']) ?>"><?= icon('receipt') ?></a><?php endif; ?></span></li><?php endforeach; ?></ul><?php endif; ?>
    <?php if (can('payments.create')): ?><hr><form method="post" action="<?= url('/app/bookings/' . $b['id'] . '/payment') ?>"><?= csrf_field() ?>
      <label>Amount<input type="number" step="0.01" name="amount" value="<?= $due > 0 ? number_format(min($due, max((float) $b['deposit_due'] - (float) $b['amount_paid'], 0) ?: $due), 2, '.', '') : '' ?>" required></label>
      <div class="form-grid"><label>Type<select name="type"><option value="deposit">Deposit</option><option value="part">Part payment</option><option value="full" selected>Full / balance</option><?php if (module_on('milestones')): ?><option value="milestone">Milestone</option><?php endif; ?><option value="refund">Refund</option></select></label>
        <label>Method<select name="method"><option value="cash">Cash</option><option value="bank">Bank transfer</option><option value="card">Card</option><option value="online">Online</option><option value="other">Other</option></select></label></div>
      <label>Reference<input name="reference"></label><button class="btn btn-primary btn-block">Record payment</button></form><?php endif; ?>
  </div>

  <?php if (can('bookings.edit') && empty(BookingService::statusDef($t, $b['status'])['final'])): ?>
  <div class="card"><h3>Reschedule</h3>
    <form method="post" action="<?= url('/app/bookings/' . $b['id'] . '/reschedule') ?>"><?= csrf_field() ?>
      <label>Date<input type="date" name="date" value="<?= e(local($b['start_at'], 'Y-m-d')) ?>" required></label>
      <label>Time<input type="time" name="time" value="<?= e(local($b['start_at'], 'H:i')) ?>" required></label>
      <?php if ($staff): ?><label><?= e(term('staff', 'Staff')) ?><select name="staff_id"><option value="">Keep current</option><?php foreach ($staff as $s): ?><option value="<?= $s['id'] ?>"><?= e($s['name']) ?></option><?php endforeach; ?></select></label><?php endif; ?>
      <label class="check"><input type="checkbox" name="ignore_hours" value="1"> Allow outside working hours</label>
      <button class="btn btn-block">Reschedule & notify</button></form></div>
  <?php endif; ?>

  <?php if (module_on('reviews')): ?>
  <div class="card"><h3>Review</h3>
    <?php if ($review): ?><?= ReviewService::stars((float) $review['rating']) ?> <?= status_badge($review['status']) ?><p class="small"><?= e($review['review_text']) ?></p>
    <?php elseif (can('reviews.invite') || can('reviews.view')): ?><form method="post" action="<?= url('/app/bookings/' . $b['id'] . '/review-invite') ?>"><?= csrf_field() ?><button class="btn btn-sm btn-block"><?= icon('star') ?> Send review invitation</button></form><?php endif; ?>
  </div>
  <?php endif; ?>

  <div class="card"><h3>History</h3>
    <ul class="timeline"><?php foreach ($history as $h): ?><li><strong><?= e(BookingService::statusDef($t, $h['to_status'])['label'] ?? $h['to_status']) ?></strong><?= $h['from_status'] && $h['from_status'] !== $h['to_status'] ? ' <span class="muted small">from ' . e($h['from_status']) . '</span>' : '' ?>
      <br><span class="small muted"><?= e(local($h['created_at'], 'j M Y g:i A')) ?> · <?= e($h['actor_type'] === 'user' ? ($h['actor_name'] ?: 'Staff') : ucfirst($h['actor_type'])) ?></span><?php if ($h['reason']): ?><br><span class="small"><?= e($h['reason']) ?></span><?php endif; ?></li><?php endforeach; ?></ul></div>
</div>
</div>
<style>@media(max-width:1000px){.content>.grid[style*="2fr 1fr"]{grid-template-columns:1fr!important}}</style>
