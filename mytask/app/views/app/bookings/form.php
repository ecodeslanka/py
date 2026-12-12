<?php $t = current_tenant(); $events = module_on('events'); ?>
<div class="page-head"><h1><?= $walkin ? icon('user-plus') . ' Walk-in' : 'New ' . e(strtolower(term('booking', 'booking'))) ?></h1><a class="btn" href="<?= url('/app/bookings') ?>">Cancel</a></div>
<form method="post" class="grid" style="grid-template-columns:2fr 1fr;align-items:start"><?= csrf_field() ?>
  <div>
    <div class="card"><h2><?= e(term('customer', 'Customer')) ?></h2>
      <label>Existing customer<select name="customer_id"><option value="">– New customer –</option>
        <?php foreach ($customers as $c): ?><option value="<?= $c['id'] ?>" <?= selected($customer['id'] ?? old('customer_id'), $c['id']) ?>><?= e($c['name'] . ' · ' . $c['phone']) ?></option><?php endforeach; ?></select></label>
      <div class="form-grid"><label>New customer name<input name="customer_name" value="<?= e(old('customer_name')) ?>"></label><label>Mobile<input name="customer_phone" value="<?= e(old('customer_phone')) ?>"></label>
        <label class="span-2">Email<input type="email" name="customer_email" value="<?= e(old('customer_email')) ?>"></label></div>
      <label class="check"><input type="checkbox" name="consent_messages" value="1" checked> Customer agreed to receive booking messages (WhatsApp/SMS)</label>
    </div>
    <div class="card"><h2><?= e(term('services', 'Services')) ?></h2>
      <?php if ($walkin): ?><input type="hidden" name="booking_type" value="walk_in">
      <?php elseif ($events): ?><label>Booking type<select name="booking_type"><option value="appointment">Appointment / studio session</option><option value="event">Event (single day)</option><option value="multi_day">Multi-day event</option></select></label>
      <?php else: ?><input type="hidden" name="booking_type" value="appointment"><?php endif; ?>
      <div class="checks" style="grid-template-columns:repeat(auto-fill,minmax(260px,1fr))">
        <?php foreach ($services as $s): ?><label class="svc-pick"><input type="checkbox" name="service_ids[]" value="<?= $s['id'] ?>" <?= checked(in_array($s['id'], (array) old('service_ids', [input_int('service_id')]))) ?>>
          <span><strong><?= e($s['name']) ?></strong><br><span class="small muted"><?= (int) $s['duration_min'] ?> min · <?= e(PricingService::display($s)) ?></span></span></label><?php endforeach; ?>
      </div>
    </div>
    <div class="card"><h2>Date & time</h2>
      <?php if ($staff): ?><label>Lead <?= e(strtolower(term('staff', 'staff'))) ?><select name="staff_id"><option value="">Any available</option><?php foreach ($staff as $s): ?><option value="<?= $s['id'] ?>" <?= selected(old('staff_id'), $s['id']) ?>><?= e($s['name']) ?></option><?php endforeach; ?></select></label><?php endif; ?>
      <?php if ($branches): ?><label>Branch<select name="branch_id"><?php foreach ($branches as $br): ?><option value="<?= $br['id'] ?>"><?= e($br['name']) ?></option><?php endforeach; ?></select></label><?php endif; ?>
      <?php if ($walkin): ?><p class="muted">Walk-in starts now (<?= e(local(now_utc(), 'g:i A')) ?>) and is checked in immediately.</p>
      <?php else: ?>
        <div data-appt-only data-slot-picker data-endpoint="<?= url('/app/api/slots') ?>">
          <label>Date<input type="date" name="date" value="<?= e(old('date', today_local())) ?>"></label>
          <div class="slot-msg small muted"></div><div class="slots mb"></div>
          <label>Time (pick a slot above or type any time)<input type="time" name="time" value="<?= e(old('time')) ?>"></label>
          <label class="check"><input type="checkbox" name="ignore_hours" value="1"> Allow outside working hours (still prevents double-booking)</label>
        </div>
        <?php if ($events): ?><div data-event-only class="form-grid">
          <label>End date<input type="date" name="end_date" value="<?= e(old('end_date')) ?>"></label><label>End time<input type="time" name="end_time" value="<?= e(old('end_time', '17:00')) ?>"></label>
          <label>Event type<input name="event_type" value="<?= e(old('event_type')) ?>"></label><label>Guest count<input type="number" name="guest_count" value="<?= e(old('guest_count')) ?>"></label>
          <label class="span-2">Venue<input name="venue" value="<?= e(old('venue')) ?>"></label>
          <?php if (module_on('team')): ?><div class="span-2"><strong class="small">Additional team</strong><div class="checks"><?php foreach ($staff as $s): ?><label class="check"><input type="checkbox" name="team[]" value="<?= $s['id'] ?>"> <?= e($s['name']) ?></label><?php endforeach; ?></div></div><?php endif; ?>
        </div><?php endif; ?>
      <?php endif; ?>
    </div>
    <div class="card"><h2>Details</h2>
      <?php foreach ((array) tcfg('form_fields', []) as $f): if (in_array($f['type'], ['file', 'image'], true) || in_array($f['key'], ['event_type', 'venue', 'guest_count'], true)) continue; ?>
        <?php if (in_array($f['type'], ['select', 'radio'], true)): ?><label><?= e($f['label']) ?><select name="cf[<?= e($f['key']) ?>]"><option value=""></option><?php foreach ((array) $f['options'] as $o): ?><option><?= e($o) ?></option><?php endforeach; ?></select></label>
        <?php elseif ($f['type'] === 'textarea'): ?><label><?= e($f['label']) ?><textarea name="cf[<?= e($f['key']) ?>]"></textarea></label>
        <?php elseif ($f['type'] !== 'multiselect'): ?><label><?= e($f['label']) ?><input name="cf[<?= e($f['key']) ?>]"></label><?php endif; ?>
      <?php endforeach; ?>
      <label>Customer notes<textarea name="customer_notes"><?= e(old('customer_notes')) ?></textarea></label>
      <label>Internal notes (staff only)<textarea name="internal_notes"><?= e(old('internal_notes')) ?></textarea></label>
    </div>
  </div>
  <div class="card" style="position:sticky;top:70px">
    <h2>Pricing & status</h2>
    <label>Discount<input type="number" step="0.01" name="discount" value="<?= e(old('discount', '0')) ?>"></label>
    <?php if ($events): ?><label>Travel fee<input type="number" step="0.01" name="travel_fee" value="<?= e(old('travel_fee', '0')) ?>"></label><?php endif; ?>
    <?php if (module_on('offers')): ?><label>Promo code<input name="promo_code"></label><?php endif; ?>
    <label>Price override (optional)<input type="number" step="0.01" name="price_override" placeholder="Leave empty to calculate"></label>
    <label>Duration override (min)<input type="number" name="duration_override" placeholder="Auto"></label>
    <?php if (!$walkin): ?><label>Initial status<select name="status"><option value="">Default (<?= e(tcfg('booking.auto_confirm') ? workflow()['auto_confirm_status'] : workflow()['initial']) ?>)</option>
      <?php foreach (workflow()['statuses'] as $s): if (!empty($s['final'])) continue; ?><option value="<?= e($s['key']) ?>"><?= e($s['label']) ?></option><?php endforeach; ?></select></label><?php endif; ?>
    <?php if ($wid = input_int('waitlist_id')): ?><input type="hidden" name="waitlist_id" value="<?= $wid ?>"><?php endif; ?>
    <button class="btn btn-accent btn-block btn-lg">Create <?= e(strtolower(term('booking', 'booking'))) ?></button>
  </div>
</form>
<style>@media(max-width:900px){form.grid[style*="2fr 1fr"]{grid-template-columns:1fr!important}}</style>
