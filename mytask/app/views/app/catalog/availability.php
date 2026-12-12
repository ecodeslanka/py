<?php $b = tcfg('booking', []); ?>
<div class="page-head"><h1>Availability</h1><a class="btn" href="<?= url('/app/blocks') ?>"><?= icon('lock') ?> Blocked time, leave & holidays</a></div>
<form method="post"><?= csrf_field() ?>
<div class="grid grid-2" style="align-items:start">
  <div class="card"><h3>Business hours</h3><?php partial('hours_editor', ['hours' => $hours]); ?></div>
  <div class="card"><h3>Booking rules</h3>
    <label>Slot interval (minutes)<input type="number" name="slot_interval" value="<?= (int) ($b['slot_interval'] ?? 15) ?>" min="5"><span class="help">How often start times are offered (e.g. every 15 minutes)</span></label>
    <label>Minimum notice (minutes)<input type="number" name="lead_time_min" value="<?= (int) ($b['lead_time_min'] ?? 60) ?>" min="0"><span class="help">Lead time before a booking can start</span></label>
    <label>Booking window (days ahead)<input type="number" name="horizon_days" value="<?= (int) ($b['horizon_days'] ?? 60) ?>" min="1"></label>
    <label class="check"><input type="checkbox" name="allow_same_day" value="1" <?= checked($b['allow_same_day'] ?? true) ?>> Allow same-day bookings</label>
    <label>General capacity (used when there are no bookable staff)<input type="number" name="capacity" value="<?= (int) ($b['capacity'] ?? 1) ?>" min="1"><span class="help">How many overlapping bookings you can handle</span></label>
    <?php if (module_on('events')): ?>
      <label>Max events per day<input type="number" name="max_events_per_day" value="<?= (int) ($b['max_events_per_day'] ?? 0) ?>" min="0"><span class="help">0 = unlimited</span></label>
      <label>Travel buffer around events (minutes)<input type="number" name="travel_buffer_min" value="<?= (int) ($b['travel_buffer_min'] ?? 0) ?>" min="0"></label>
    <?php endif; ?>
    <p class="small muted">Service-specific buffers are set on each service. Staff shifts and breaks are set on each staff member.</p>
  </div>
</div>
<?php if (can('availability.edit')): ?><button class="btn btn-primary btn-lg">Save</button><?php endif; ?>
</form>
