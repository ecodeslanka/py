<div class="page-head"><h1>Enquiry #<?= $e['id'] ?> <span class="badge"><?= e($statuses[$e['status']] ?? $e['status']) ?></span></h1>
  <div class="flex">
    <?php if ($e['customer_phone']): ?><a class="btn" target="_blank" rel="noopener" href="<?= e(PageService::whatsappLink($e['customer_phone'], 'Hi ' . $e['customer_name'] . ', thank you for your enquiry')) ?>">WhatsApp</a><?php endif; ?>
    <?php if (can('enquiries.edit') && !$e['converted_booking_id']): ?>
      <?php if (module_on('quotations')): ?><form method="post" class="inline" action="<?= url('/app/enquiries/' . $e['id'] . '/convert') ?>"><?= csrf_field() ?><input type="hidden" name="to" value="quotation"><button class="btn btn-primary"><?= icon('receipt') ?> Create quotation</button></form><?php endif; ?>
      <form method="post" class="inline" action="<?= url('/app/enquiries/' . $e['id'] . '/convert') ?>"><?= csrf_field() ?><input type="hidden" name="to" value="booking"><button class="btn" data-confirm="Create a booking directly from this enquiry?"><?= icon('calendar') ?> Convert to booking</button></form>
    <?php endif; ?>
    <?php if ($e['converted_booking_id']): ?><a class="btn btn-primary" href="<?= url('/app/bookings/' . $e['converted_booking_id']) ?>">View booking</a><?php endif; ?>
  </div></div>
<div class="grid grid-2" style="align-items:start">
  <div>
    <div class="card"><h3><?= e($e['customer_name']) ?></h3><p><?= icon('phone') ?> <?= e($e['customer_phone']) ?><br><?= icon('mail') ?> <?= e($e['customer_email']) ?><br><a href="<?= url('/app/customers/' . $e['customer_id']) ?>">Customer profile →</a></p></div>
    <div class="card"><h3>Details</h3>
      <table class="table"><tr><th>Source</th><td><?= e($e['source']) ?></td></tr><tr><th>Event</th><td><?= e($e['event_type']) ?></td></tr>
        <tr><th>Date</th><td><?= e($e['event_date']) ?><?= $e['event_end_date'] && $e['event_end_date'] !== $e['event_date'] ? ' → ' . e($e['event_end_date']) : '' ?> <?= e(substr((string) $e['start_time'], 0, 5)) ?><?= $e['end_time'] ? '–' . e(substr($e['end_time'], 0, 5)) : '' ?></td></tr>
        <tr><th>Venue</th><td><?= e($e['venue']) ?></td></tr><tr><th>Guests</th><td><?= e($e['guest_count']) ?></td></tr><tr><th>Budget</th><td><?= e($e['budget_range']) ?></td></tr>
        <tr><th>Subject</th><td><?= e($e['subject']) ?></td></tr><tr><th>Received</th><td><?= e(nice_dt($e['created_at'])) ?></td></tr>
        <?php foreach ($form as $k => $v): if (in_array($k, ['name', 'phone', 'email', 'message'], true)) continue; ?><tr><th><?= e(ucwords(str_replace('_', ' ', $k))) ?></th><td><?= e(is_array($v) ? implode(', ', $v) : $v) ?></td></tr><?php endforeach; ?></table>
      <?php if ($e['message']): ?><h4>Message</h4><p><?= nl2br(e($e['message'])) ?></p><?php endif; ?>
      <?php foreach ($files as $f): ?><a class="tag" target="_blank" href="<?= e(MediaService::signedUrl((int) $f['id'])) ?>"><?= icon('link') ?> <?= e($f['original_name']) ?></a> <?php endforeach; ?>
    </div>
  </div>
  <div>
    <div class="card"><h3>Availability check</h3>
      <?php if (!$e['event_date']): ?><p class="muted">No date given yet.</p>
      <?php elseif ($conflicts): ?><div class="alert alert-warn"><?= icon('alert') ?> <?= count($conflicts) ?> booking(s) already on this date:</div>
        <ul><?php foreach ($conflicts as $c): ?><li><a href="<?= url('/app/bookings/' . $c['id']) ?>"><?= e($c['reference']) ?></a> – <?= e($c['name']) ?>, <?= e(nice_dt($c['start_at'])) ?> (<?= e($c['status']) ?>)</li><?php endforeach; ?></ul>
        <?php $max = (int) tcfg('booking.max_events_per_day', 0); if ($max && count($conflicts) >= $max): ?><p class="text-danger">Your daily event limit (<?= $max ?>) is reached.</p><?php endif; ?>
      <?php else: ?><div class="alert alert-success"><?= icon('check-circle') ?> Date looks free.</div><?php endif; ?>
      <?php if ($e['hold_expires_at'] && $e['hold_expires_at'] > now_utc()): ?><p><?= icon('lock') ?> Provisional hold until <?= e(nice_dt($e['hold_expires_at'])) ?></p><?php endif; ?>
    </div>
    <?php if (can('enquiries.edit')): ?>
    <form method="post" class="card" action="<?= url('/app/enquiries/' . $e['id']) ?>"><?= csrf_field() ?><h3>Update</h3>
      <div class="form-grid">
        <label>Status<select name="status"><?php foreach ($statuses as $k => $l): ?><option value="<?= e($k) ?>" <?= selected($e['status'], $k) ?>><?= e($l) ?></option><?php endforeach; ?></select></label>
        <label>Assigned to<select name="assigned_to"><option value="">–</option><?php foreach ($staff as $s): ?><option value="<?= $s['id'] ?>" <?= selected($e['assigned_to'], $s['id']) ?>><?= e($s['name']) ?></option><?php endforeach; ?></select></label>
        <label>Event date<input type="date" name="event_date" value="<?= e($e['event_date']) ?>"></label><label>Follow-up date<input type="date" name="follow_up_date" value="<?= e($e['follow_up_date']) ?>"></label>
        <label>Venue<input name="venue" value="<?= e($e['venue']) ?>"></label>
        <label>Package<select name="service_id"><option value="">–</option><?php foreach ($services as $s): ?><option value="<?= $s['id'] ?>" <?= selected($e['service_id'], $s['id']) ?>><?= e($s['name']) ?></option><?php endforeach; ?></select></label>
        <label>Hold date provisionally<select name="hold_hours"><option value="">No hold</option><option value="24">24 hours</option><option value="48">48 hours</option><option value="72">72 hours</option><option value="168">7 days</option></select></label>
        <label class="span-2">Internal notes<textarea name="internal_notes"><?= e($e['internal_notes']) ?></textarea></label>
      </div><button class="btn btn-primary">Save</button></form>
    <?php endif; ?>
    <?php if ($quotations): ?><div class="card"><h3>Quotations</h3><table class="table"><?php foreach ($quotations as $q): ?><tr><td><a href="<?= url('/app/quotations/' . $q['id']) ?>"><?= e($q['number']) ?> r<?= (int) $q['revision'] ?></a></td><td><span class="badge"><?= e($q['status']) ?></span></td><td class="right"><?= money($q['total'], $q['currency']) ?></td></tr><?php endforeach; ?></table></div><?php endif; ?>
  </div>
</div>
