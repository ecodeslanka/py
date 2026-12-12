<div class="page-head"><h1>Booking rules & policies</h1></div>
<?php include __DIR__ . '/_tabs.php'; ?>
<form method="post"><?= csrf_field() ?>
<div class="grid grid-2" style="align-items:start">
  <div class="card"><h3>Online booking</h3>
    <?php foreach (['auto_confirm' => 'Confirm online bookings automatically', 'allow_staff_choice' => 'Customers can choose a ' . strtolower(term('staff', 'staff member')), 'allow_multi_service' => 'Customers can book several services at once', 'require_email' => 'Email address is required', 'require_deposit_online' => 'Deposit required before confirmation (booking held until paid)', 'waitlist' => 'Enable waitlist'] + (module_on('branches') ? ['branch_selection' => 'Customers choose a branch'] : []) as $k => $l): ?>
      <label class="check"><input type="checkbox" name="<?= $k ?>" value="1" <?= checked($b[$k] ?? false) ?>> <?= e($l) ?></label><?php endforeach; ?>
    <p class="small muted">Slot interval, lead time and booking window are on the <a href="<?= url('/app/availability') ?>">Availability</a> page.</p></div>
  <div class="card"><h3>Changes, holds & payments</h3><div class="form-grid">
    <label>Customers can cancel up to (hours before)<input type="number" name="cancel_cutoff_hours" value="<?= (int) ($b['cancel_cutoff_hours'] ?? 12) ?>" min="0"></label>
    <label>Customers can reschedule up to (hours before)<input type="number" name="reschedule_cutoff_hours" value="<?= (int) ($b['reschedule_cutoff_hours'] ?? 12) ?>" min="0"></label>
    <label>Unpaid deposit hold expires after (minutes)<input type="number" name="deposit_hold_minutes" value="<?= (int) ($b['deposit_hold_minutes'] ?? 60) ?>" min="0"></label>
    <label>Default tax %<input type="number" step="0.01" name="default_tax_pct" value="<?= e($b['default_tax_pct'] ?? 0) ?>"></label>
    <?php if (module_on('rebooking')): ?><label>Suggest rebooking after (days)<input type="number" name="rebook_after_days" value="<?= (int) ($b['rebook_after_days'] ?? 28) ?>"></label><label>Late arrival allowance (min)<input type="number" name="late_arrival_minutes" value="<?= (int) ($b['late_arrival_minutes'] ?? 15) ?>"></label><?php endif; ?>
    <?php if (module_on('enquiries')): ?><label>Provisional date hold (days)<input type="number" name="date_hold_days" value="<?= (int) ($b['date_hold_days'] ?? 3) ?>"></label><label>Quotation valid for (days)<input type="number" name="quote_validity_days" value="<?= (int) ($b['quote_validity_days'] ?? 14) ?>"></label><?php endif; ?>
    <label>Max customer upload size (MB)<input type="number" name="max_upload_mb" value="<?= (int) ($b['max_upload_mb'] ?? 5) ?>" min="1" max="20"></label>
  </div></div>
  <div class="card"><h3>Policies shown to customers</h3><textarea name="policies" rows="6"><?= e($b['policies'] ?? ($b['policy_text'] ?? '')) ?></textarea></div>
  <div class="card"><h3>Payment instructions</h3><p class="small muted">Shown on the booking confirmation & manage page (bank transfer details, payment link…).</p><textarea name="payment_instructions" rows="6"><?= e($b['payment_instructions'] ?? '') ?></textarea></div>
</div>
<button class="btn btn-primary">Save</button>
</form>
