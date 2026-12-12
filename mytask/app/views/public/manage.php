<?php $t = current_tenant(); $due = max(0, (float) $b['total'] - (float) $b['amount_paid']); $wf = workflow($t); ?>
<section class="pub-section" style="max-width:760px">
  <?php if ($isNew): ?>
    <div class="alert alert-success"><strong><?= icon('sparkles') ?> Booking received!</strong> Your reference is <strong><?= e($b['reference']) ?></strong>. Save this page – you can use it to view, reschedule or cancel your booking.</div>
  <?php endif; ?>
  <div class="card">
    <div class="card-head"><h1 class="mb0" style="color:var(--primary)">Booking <?= e($b['reference']) ?></h1><?= status_badge($b['status'], $wf) ?></div>
    <dl class="meta">
      <dt>Business</dt><dd><?= e($t['name']) ?></dd>
      <dt>Name</dt><dd><?= e($b['customer_name']) ?></dd>
      <dt>Services</dt><dd><?= e($b['services']) ?></dd>
      <dt>When</dt><dd><?= e(nice_dt($b['start_at'])) ?><?php if ($b['booking_type'] !== 'appointment'): ?> → <?= e(nice_dt($b['end_at'])) ?><?php endif; ?></dd>
      <?php if ($b['staff_name']): ?><dt><?= e(term('staff', 'Staff', $t)) ?></dt><dd><?= e($b['staff_name']) ?></dd><?php endif; ?>
      <?php if ($b['venue']): ?><dt>Venue</dt><dd><?= e($b['venue']) ?></dd><?php endif; ?>
      <dt>Total</dt><dd><?= money($b['total'], $b['currency']) ?><?= (float) $b['total'] == 0 ? ' <span class="small muted">(price to be confirmed)</span>' : '' ?></dd>
      <?php if ((float) $b['deposit_due'] > 0): ?><dt>Deposit</dt><dd><?= money($b['deposit_due'], $b['currency']) ?></dd><?php endif; ?>
      <dt>Paid</dt><dd><?= money($b['amount_paid'], $b['currency']) ?></dd>
      <dt>Balance</dt><dd><strong><?= money($due, $b['currency']) ?></strong></dd>
    </dl>
    <?php if ($b['hold_expires_at'] && (float) $b['amount_paid'] < (float) $b['deposit_due']): ?>
      <div class="alert alert-warn mt"><?= icon('hourglass') ?> Please pay the deposit of <strong><?= money($b['deposit_due'], $b['currency']) ?></strong> before <?= e(nice_dt($b['hold_expires_at'])) ?> to secure your booking. Contact <?= e($t['name']) ?> <?= $t['phone'] ? '(' . e($t['phone']) . ')' : '' ?> for bank transfer details.</div>
    <?php endif; ?>
    <div class="flex mt">
      <?php if ($payments): ?><a class="btn" href="<?= url('/booking/' . $b['manage_token'] . '/receipt') ?>" target="_blank"><?= icon('receipt') ?> Receipt</a><?php endif; ?>
      <?php if ($t['whatsapp'] ?: $t['phone']): ?><a class="btn" href="<?= e(PageService::whatsappLink($t['whatsapp'] ?: $t['phone'], 'Hi, about my booking ' . $b['reference'])) ?>" target="_blank"><?= icon('whatsapp') ?> WhatsApp the business</a><?php endif; ?>
    </div>
  </div>

  <?php if ($canReschedule): ?>
    <div class="card">
      <h2>Reschedule</h2>
      <form method="post" action="<?= url('/booking/' . $b['manage_token'] . '/reschedule') ?>">
        <?= csrf_field() ?>
        <?php foreach ($items as $i): if ($i['service_id']): ?><input type="checkbox" name="service_ids[]" value="<?= $i['service_id'] ?>" checked hidden><?php endif; endforeach; ?>
        <?php if ($b['staff_id']): ?><input type="hidden" name="staff_id" value="<?= (int) $b['staff_id'] ?>"><?php endif; ?>
        <div data-slot-picker data-endpoint="<?= url('/api/public/' . $t['slug'] . '/slots') ?>">
          <label>New date<input type="date" name="date" min="<?= today_local() ?>" required></label>
          <input type="hidden" name="time"><p class="slot-msg small muted"></p><div class="slots"></div>
        </div>
        <button class="btn btn-primary mt">Reschedule booking</button>
      </form>
    </div>
  <?php endif; ?>

  <?php if ($canCancel): ?>
    <div class="card">
      <h2>Cancel booking</h2>
      <form method="post" action="<?= url('/booking/' . $b['manage_token'] . '/cancel') ?>"><?= csrf_field() ?>
        <label>Reason (optional)<input name="reason"></label>
        <button class="btn btn-danger" data-confirm="Cancel this booking?">Cancel booking</button>
      </form>
    </div>
  <?php elseif (empty(BookingService::statusDef($t, $b['status'])['final'])): ?>
    <p class="small muted">Online changes close <?= (int) tcfg('booking.cancel_cutoff_hours', 24, $t) ?> hours before the booking. Please contact the business for changes.</p>
  <?php endif; ?>

  <?php if ($marketing): ?>
    <form method="post" action="<?= url('/booking/' . $b['manage_token'] . '/optout') ?>" class="small"><?= csrf_field() ?><button class="btn-link">Unsubscribe from promotional messages</button></form>
  <?php endif; ?>
</section>
