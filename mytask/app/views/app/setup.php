<?php $t = current_tenant(); $keys = array_keys(DashboardController::WIZARD); ?>
<div class="page-head"><h1>Setup wizard</h1><a href="<?= url('/app') ?>" class="btn btn-sm">Skip for now</a></div>
<div class="wizard-steps">
  <?php foreach (DashboardController::WIZARD as $k => $label): ?>
    <a href="?step=<?= $k ?>" class="<?= $k === $step ? 'on' : (in_array($k, $ob['done'], true) ? 'done' : '') ?>"><?= in_array($k, $ob['done'], true) ? icon('check') . ' ' : '' ?><?= e($label) ?></a>
  <?php endforeach; ?>
</div>
<div class="card">
<form method="post" enctype="multipart/form-data"><?= csrf_field() ?><input type="hidden" name="step" value="<?= e($step) ?>">
<?php switch ($step): case 'profile': ?>
  <h2>Tell us about your business</h2>
  <div class="form-grid">
    <label>Business name<input name="name" value="<?= e($t['name']) ?>" required></label>
    <label>Email<input type="email" name="email" value="<?= e($t['email']) ?>"></label>
    <label>Phone<input name="phone" value="<?= e($t['phone']) ?>"></label>
    <label>WhatsApp number<input name="whatsapp" value="<?= e($t['whatsapp']) ?>"></label>
    <label>Address<input name="address" value="<?= e($t['address']) ?>"></label>
    <label>City<input name="city" value="<?= e($t['city']) ?>"></label>
    <label>Timezone<select name="timezone"><?php foreach (['Asia/Colombo', 'Asia/Kolkata', 'Asia/Dubai', 'Asia/Singapore', 'Europe/London', 'Australia/Sydney', 'America/New_York', 'UTC'] as $z): ?><option <?= selected($t['timezone'], $z) ?>><?= $z ?></option><?php endforeach; ?></select></label>
    <label>Currency<input name="currency" value="<?= e($t['currency']) ?>" maxlength="3"></label>
    <label class="span-2">Tagline<input name="tagline" value="<?= e($profile['tagline'] ?? '') ?>" placeholder="e.g. Look good, feel great"></label>
    <label class="span-2">About your business<textarea name="about"><?= e($profile['about'] ?? '') ?></textarea></label>
  </div>
<?php break; case 'services': ?>
  <h2>Your <?= e(strtolower(term('services', 'services'))) ?></h2>
  <p class="muted">We added sample <?= e(strtolower(term('services', 'services'))) ?> from the <?= e(ucfirst(tcfg('industry'))) ?> template. Edit prices and durations to match your business.</p>
  <table class="table mb"><?php foreach ($services as $s): ?><tr><td><?= e($s['name']) ?></td><td><?= (int) $s['duration_min'] ?> min</td><td><?= e(PricingService::display($s)) ?></td><td class="right"><a href="<?= url('/app/services/' . $s['id'] . '/edit') ?>" class="btn btn-sm">Edit</a></td></tr><?php endforeach; ?></table>
  <fieldset><legend>Quick add</legend><div class="form-grid">
    <label>Name<input name="svc_name"></label><label>Type<select name="svc_kind"><option value="service">Service</option><?php if (module_on('packages')): ?><option value="package">Package</option><?php endif; ?></select></label>
    <label>Duration (min)<input type="number" name="svc_duration" value="30"></label><label>Price<input type="number" step="0.01" name="svc_price"></label></div>
    <button class="btn btn-sm" name="add" value="1">+ Add</button></fieldset>
<?php break; case 'staff': ?>
  <h2>Your <?= e(strtolower(term('staff_plural', 'team'))) ?></h2>
  <table class="table mb"><?php foreach ($staff as $s): ?><tr><td><?= e($s['name']) ?></td><td><?= e($s['role_title']) ?></td><td class="right"><a class="btn btn-sm" href="<?= url('/app/staff/' . $s['id'] . '/edit') ?>">Schedule & services</a></td></tr><?php endforeach; ?></table>
  <?php if (!$staff): ?><p class="muted">No staff yet. If you work alone you can skip this – bookings will use your business hours.</p><?php endif; ?>
  <fieldset><legend>Quick add</legend><div class="form-grid"><label>Name<input name="staff_name"></label><label>Role<input name="staff_role" placeholder="<?= e(term('staff', 'Stylist')) ?>"></label><label>Phone<input name="staff_phone"></label></div>
    <button class="btn btn-sm">+ Add</button></fieldset>
<?php break; case 'availability': ?>
  <h2>Opening hours</h2><?php partial('hours_editor', ['hours' => $hours]); ?>
  <p class="small muted">More rules (slot interval, lead time, booking window, blackout dates) are in <a href="<?= url('/app/availability') ?>">Availability</a>.</p>
<?php break; case 'form': ?>
  <h2>Booking form</h2>
  <p>Your form already includes the fields recommended for <?= e(ucfirst(tcfg('industry'))) ?> businesses:</p>
  <ul><li>Name, mobile/WhatsApp<?= tcfg('booking.require_email') ? ', email' : ', email (optional)' ?></li><?php foreach (tcfg('form_fields', []) as $f): ?><li><?= e($f['label']) ?> <span class="small muted">(<?= e($f['type']) ?><?= !empty($f['required']) ? ', required' : '' ?>)</span></li><?php endforeach; ?></ul>
  <p><a class="btn btn-sm" href="<?= url('/app/settings/form') ?>">Customise form fields</a></p>
<?php break; case 'notifications': ?>
  <h2>Notifications</h2>
  <p>Customers receive confirmations and reminders (<?= e(implode(' & ', array_map(fn($h) => $h . 'h', tcfg('notifications.reminder_hours', [])))) ?> before) by the channels enabled in your plan. You get an alert for each new booking at <strong><?= e($t['email'] ?: 'your email') ?></strong>.</p>
  <p><a class="btn btn-sm" href="<?= url('/app/notifications') ?>">Customise notifications</a></p>
<?php break; case 'payments': ?>
  <h2>Deposits & payments</h2>
  <label class="check"><input type="checkbox" name="require_deposit_online" value="1" <?= checked(tcfg('booking.require_deposit_online')) ?>> Hold online bookings until the deposit is paid</label>
  <label>Release unpaid holds after (minutes)<input type="number" name="deposit_hold_minutes" value="<?= (int) tcfg('booking.deposit_hold_minutes', 60) ?>"></label>
  <label>Payment instructions shown to customers (bank details etc.)<textarea name="payment_instructions"><?= e(tcfg('booking.payment_instructions', '')) ?></textarea></label>
  <p class="small muted">Record cash, bank and card payments on each booking. Deposit amounts are set per service.</p>
<?php break; case 'branding': ?>
  <h2>Branding</h2>
  <div class="form-grid"><label>Logo<input type="file" name="logo" accept="image/*"></label><label>Cover image<input type="file" name="cover" accept="image/*"></label>
    <label>Primary colour<input type="color" name="primary_color" value="<?= e($profile['primary_color'] ?? '#0b3b7a') ?>"></label><label>Accent colour<input type="color" name="accent_color" value="<?= e($profile['accent_color'] ?? '#22b14c') ?>"></label></div>
<?php break; case 'preview': ?>
  <h2>Preview</h2>
  <p>Check how customers will see your pages:</p>
  <div class="flex"><a class="btn" target="_blank" href="<?= url('/business/' . $t['slug'] . '?preview=1') ?>"><?= icon('globe') ?> Business profile</a><a class="btn" target="_blank" href="<?= url('/book/' . $t['slug']) ?>"><?= icon('calendar') ?> Booking page</a><?php if (module_on('contact_page')): ?><a class="btn" target="_blank" href="<?= url('/contact/' . $t['slug']) ?>"><?= icon('mail') ?> Contact page</a><?php endif; ?></div>
<?php break; case 'publish': ?>
  <h2>Publish your booking page</h2>
  <p>Your public link will be <code><?= e(url('/business/' . $t['slug'])) ?></code>. You can unpublish or temporarily close it any time.</p>
<?php endswitch; ?>
  <div class="form-actions mt">
    <button class="btn btn-primary"><?= $step === 'publish' ? icon('rocket') . ' Publish now' : 'Save & continue' ?></button>
    <?php if ($next): ?><a class="btn" href="?step=<?= $next ?>">Skip</a><?php endif; ?>
  </div>
</form>
</div>
