<div class="page-head"><h1>New enquiry</h1><a class="btn" href="<?= url('/app/enquiries') ?>">Back</a></div>
<form method="post" class="card"><?= csrf_field() ?>
  <fieldset><legend>Customer</legend><div class="form-grid">
    <label class="span-2">Existing customer<select name="customer_id"><option value="">— New customer —</option><?php foreach ($customers as $c): ?><option value="<?= $c['id'] ?>"><?= e($c['name']) ?> <?= e($c['phone']) ?></option><?php endforeach; ?></select></label>
    <label>New customer name<input name="customer_name" value="<?= e(old('customer_name')) ?>"></label><label>Phone<input name="customer_phone" value="<?= e(old('customer_phone')) ?>"></label>
    <label>Email<input type="email" name="customer_email" value="<?= e(old('customer_email')) ?>"></label>
    <label>Source<select name="source"><?php foreach (['phone' => 'Phone call', 'whatsapp' => 'WhatsApp', 'social' => 'Facebook / Instagram', 'referral' => 'Referral', 'manual' => 'Walk-in / other'] as $k => $l): ?><option value="<?= $k ?>"><?= $l ?></option><?php endforeach; ?></select></label>
  </div></fieldset>
  <fieldset><legend>Event</legend><div class="form-grid">
    <label>Event type<input name="event_type" value="<?= e(old('event_type')) ?>" placeholder="Wedding, homecoming, corporate…"></label>
    <label>Package interested in<select name="service_id"><option value="">–</option><?php foreach ($services as $s): ?><option value="<?= $s['id'] ?>"><?= e($s['name']) ?></option><?php endforeach; ?></select></label>
    <label>Event date<input type="date" name="event_date" value="<?= e(old('event_date')) ?>"></label><label>End date (multi-day)<input type="date" name="event_end_date"></label>
    <label>Start time<input type="time" name="start_time"></label><label>End time<input type="time" name="end_time"></label>
    <label>Venue / location<input name="venue" value="<?= e(old('venue')) ?>"></label><label>Guests<input type="number" name="guest_count"></label>
    <label>Budget range<input name="budget_range"></label><label>Subject<input name="subject"></label>
    <label class="span-2">Message / requirements<textarea name="message"><?= e(old('message')) ?></textarea></label>
    <label>Assign to<select name="assigned_to"><option value="">–</option><?php foreach ($staff as $s): ?><option value="<?= $s['id'] ?>"><?= e($s['name']) ?></option><?php endforeach; ?></select></label>
    <label>Follow-up date<input type="date" name="follow_up_date" value="<?= e(date('Y-m-d', strtotime('+1 day'))) ?>"></label>
  </div></fieldset>
  <button class="btn btn-primary">Save enquiry</button>
</form>
