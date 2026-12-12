<?php $t = current_tenant(); $multi = tcfg('booking.allow_multi_service', false, $t) && $mode === 'instant'; $policies = PageService::profile((int) $t['id'])['policies'] ?? tcfg('booking.policies', '', $t); ?>
<section class="pub-section" style="max-width:820px">
  <h1 style="color:var(--primary)">Book with <?= e($t['name']) ?></h1>
  <?php if (count($modes) > 1): ?>
    <div class="tabs">
      <a href="?mode=instant" class="<?= $mode === 'instant' ? 'active' : '' ?>"><?= is_industry('photography', $t) ? icon('camera') . ' Studio session' : icon('calendar') . ' Appointment' ?></a>
      <?php if (module_on('events', $t) && array_intersect(['multi_day', 'package', 'location'], $modes)): ?><a href="?mode=event" class="<?= $mode === 'event' ? 'active' : '' ?>"><?= icon('sparkles') ?> Event / package</a><?php endif; ?>
      <?php if (in_array('enquiry', $modes, true)): ?><a href="?mode=enquiry" class="<?= $mode === 'enquiry' ? 'active' : '' ?>"><?= icon('inbox') ?> Request a quote</a><?php endif; ?>
    </div>
  <?php endif; ?>

  <form method="post" action="<?= url('/book/' . $t['slug']) ?>" enctype="multipart/form-data" class="card">
    <?= csrf_field() ?><input type="hidden" name="mode" value="<?= e($mode) ?>">
    <input type="text" name="website_hp" class="hp" tabindex="-1" autocomplete="off">

    <h2>1. <?= $mode === 'enquiry' ? 'What are you interested in?' : e(__('Choose a service')) ?></h2>
    <?php if (!$services && $mode !== 'enquiry'): ?><p class="muted">No online services are available right now. Please <a href="<?= url('/contact/' . $t['slug']) ?>">contact us</a>.</p><?php endif; ?>
    <?php if ($mode === 'enquiry'): ?>
      <label>Service / package (optional)<select name="service_id"><option value="">Not sure yet</option>
        <?php foreach ($services as $s): ?><option value="<?= $s['id'] ?>" <?= selected($preselect, $s['id']) ?>><?= e($s['name']) ?></option><?php endforeach; ?></select></label>
    <?php else: $cats = []; foreach ($services as $s) $cats[$s['category'] ?? 'Services'][] = $s; ?>
      <?php foreach ($cats as $cat => $list): ?>
        <div class="small muted" style="font-weight:700;margin:.6rem 0 .3rem"><?= e($cat) ?></div>
        <?php foreach ($list as $s): $chk = in_array((int) $s['id'], array_map('intval', (array) old('service_ids', [$preselect])), true); ?>
          <label class="svc-pick"><input type="<?= $multi ? 'checkbox' : 'radio' ?>" name="service_ids[]" value="<?= $s['id'] ?>" <?= checked($chk) ?>
                 data-price="<?= (float) $s['price'] - (float) $s['discount'] ?>" data-duration="<?= (int) $s['duration_min'] ?>" data-name="<?= e($s['name']) ?>">
            <span class="grow"><strong><?= e($s['name']) ?></strong><br><span class="small muted"><?= e(mb_strimwidth((string) $s['description'], 0, 120, '…')) ?></span>
              <?php if ($s['deposit_type'] !== 'none'): ?><br><span class="small">Deposit: <?= $s['deposit_type'] === 'percent' ? (float) $s['deposit_value'] . '%' : money($s['deposit_value']) ?></span><?php endif; ?></span>
            <span class="right small"><strong><?= e(PricingService::display($s)) ?></strong><br><span class="muted"><?= $mode === 'instant' ? (int) $s['duration_min'] . ' min' : ($s['coverage_hours'] ? (float) $s['coverage_hours'] . ' hrs' : '') ?></span></span>
          </label>
        <?php endforeach; ?>
      <?php endforeach; ?>
      <?php if ($multi): ?><p class="small muted">You can choose more than one service for the same visit.</p><?php endif; ?>
    <?php endif; ?>

    <?php if ($branches): ?><label>Location<select name="branch_id"><?php foreach ($branches as $br): ?><option value="<?= $br['id'] ?>"><?= e($br['name']) ?></option><?php endforeach; ?></select></label><?php endif; ?>

    <h2 class="mt">2. <?= e(__('Choose date & time')) ?></h2>
    <?php if ($mode === 'instant'): ?>
      <?php if ($staff): ?><label><?= e(term('staff', 'Staff', $t)) ?> preference<select name="staff_id"><option value="">Any available</option>
        <?php foreach ($staff as $s): ?><option value="<?= $s['id'] ?>" <?= selected(old('staff_id'), $s['id']) ?>><?= e($s['name'] . ($s['role_title'] ? ' – ' . $s['role_title'] : '')) ?></option><?php endforeach; ?></select></label><?php endif; ?>
      <div data-slot-picker data-endpoint="<?= url('/api/public/' . $t['slug'] . '/slots') ?>">
        <label>Date<input type="date" name="date" value="<?= e(old('date', today_local())) ?>" min="<?= today_local() ?>" max="<?= date('Y-m-d', strtotime('+' . (int) tcfg('booking.horizon_days', 60, $t) . ' days')) ?>" required></label>
        <input type="hidden" name="time" value="">
        <p class="slot-msg small muted"></p>
        <div class="slots"></div>
      </div>
    <?php elseif ($mode === 'event'): ?>
      <div class="form-grid">
        <label>Event date<input type="date" name="date" value="<?= e(old('date')) ?>" min="<?= today_local() ?>" required></label>
        <label>End date (multi-day events)<input type="date" name="end_date" value="<?= e(old('end_date')) ?>" min="<?= today_local() ?>"></label>
        <label>Start time<input type="time" name="start_time" value="<?= e(old('start_time', '09:00')) ?>" required></label>
        <label>End time<input type="time" name="end_time" value="<?= e(old('end_time', '17:00')) ?>"></label>
      </div>
      <p class="small muted">We will check that our team is available for the whole event.</p>
    <?php else: ?>
      <div class="form-grid">
        <label>Preferred / event date<input type="date" name="date" value="<?= e(old('date')) ?>" min="<?= today_local() ?>"></label>
        <label>End date (optional)<input type="date" name="end_date" value="<?= e(old('end_date')) ?>"></label>
        <label>Start time<input type="time" name="start_time" value="<?= e(old('start_time')) ?>"></label>
        <label>End time<input type="time" name="end_time" value="<?= e(old('end_time')) ?>"></label>
        <label class="span-2">Budget range<select name="budget_range"><option value="">Prefer not to say</option><?php foreach (['Under 50,000', '50,000 – 150,000', '150,000 – 300,000', 'Above 300,000'] as $b): ?><option><?= $b ?></option><?php endforeach; ?></select></label>
      </div>
      <?php if ((int) tcfg('booking.date_hold_days', 0, $t)): ?><p class="small muted">We will tentatively hold your date for <?= (int) tcfg('booking.date_hold_days', 0, $t) ?> day(s) while we prepare your quotation.</p><?php endif; ?>
    <?php endif; ?>

    <h2 class="mt">3. <?= e(__('Your details')) ?></h2>
    <div class="form-grid">
      <label>Name<input name="name" value="<?= e(old('name')) ?>" required autocomplete="name"></label>
      <label>Mobile / WhatsApp<input type="tel" name="phone" value="<?= e(old('phone')) ?>" required autocomplete="tel" placeholder="07X XXX XXXX"></label>
      <label class="span-2">Email <?= tcfg('booking.require_email', false, $t) ? '' : '<span class="help" style="display:inline">(optional)</span>' ?><input type="email" name="email" value="<?= e(old('email')) ?>" <?= tcfg('booking.require_email', false, $t) ? 'required' : '' ?> autocomplete="email"></label>
      <?php foreach ($fields as $f): $k = $f['key']; $name = 'cf[' . e($k) . ']'; $ov = old('cf', [])[$k] ?? ''; $req = !empty($f['required']) ? 'required' : ''; ?>
        <?php if (in_array($f['type'], ['textarea'], true)): ?>
          <label class="span-2"><?= e($f['label']) ?><textarea name="<?= $name ?>" <?= $req ?>><?= e($ov) ?></textarea><?php if ($f['help']): ?><span class="help"><?= e($f['help']) ?></span><?php endif; ?></label>
        <?php elseif (in_array($f['type'], ['select'], true)): ?>
          <label><?= e($f['label']) ?><select name="<?= $name ?>" <?= $req ?>><option value="">Select…</option><?php foreach ((array) $f['options'] as $o): ?><option <?= selected($ov, $o) ?>><?= e($o) ?></option><?php endforeach; ?></select></label>
        <?php elseif ($f['type'] === 'multiselect'): ?>
          <div class="span-2"><strong class="small"><?= e($f['label']) ?></strong><div class="checks"><?php foreach ((array) $f['options'] as $o): ?><label class="check"><input type="checkbox" name="<?= $name ?>[]" value="<?= e($o) ?>"> <?= e($o) ?></label><?php endforeach; ?></div></div>
        <?php elseif ($f['type'] === 'radio'): ?>
          <div><strong class="small"><?= e($f['label']) ?></strong><div class="flex"><?php foreach ((array) $f['options'] as $o): ?><label class="check" style="margin:0"><input type="radio" name="<?= $name ?>" value="<?= e($o) ?>" <?= checked($ov === $o) ?>> <?= e($o) ?></label><?php endforeach; ?></div></div>
        <?php elseif ($f['type'] === 'checkbox'): ?>
          <label class="check span-2"><input type="checkbox" name="<?= $name ?>" value="Yes" <?= $req ?>> <?= e($f['label']) ?></label>
        <?php elseif (in_array($f['type'], ['file', 'image'], true)): ?>
          <label class="span-2"><?= e($f['label']) ?><input type="file" name="cf_<?= e($k) ?>[]" multiple accept="<?= $f['type'] === 'image' ? 'image/*' : 'image/*,.pdf' ?>" <?= $req ?>><span class="help"><?= e($f['help'] ?: 'Up to 5 files') ?></span></label>
        <?php else: $type = ['number' => 'number', 'date' => 'date', 'time' => 'time', 'phone' => 'tel', 'email' => 'email'][$f['type']] ?? 'text'; ?>
          <label><?= e($f['label']) ?><input type="<?= $type ?>" name="<?= $name ?>" value="<?= e($ov) ?>" <?= $req ?>><?php if ($f['help']): ?><span class="help"><?= e($f['help']) ?></span><?php endif; ?></label>
        <?php endif; ?>
      <?php endforeach; ?>
      <?php if ($mode === 'enquiry'): ?><label class="span-2">Tell us about your requirements<textarea name="message"><?= e(old('message')) ?></textarea></label><?php endif; ?>
      <?php if ($mode !== 'enquiry' && module_on('offers', $t)): ?><label>Promo / voucher code<input name="promo_code" value="<?= e(old('promo_code')) ?>"></label><?php endif; ?>
    </div>

    <h2 class="mt">4. <?= e(__('Confirm booking')) ?></h2>
    <?php if ($mode === 'instant'): ?><div id="booking-summary" class="summary-box mb" data-currency="<?= e($t['currency']) ?>"></div><?php endif; ?>
    <?php if ($policies): ?><details class="mb"><summary><strong>Booking policies</strong></summary><p class="small"><?= nl2br(e($policies)) ?></p></details><?php endif; ?>
    <label class="check"><input type="checkbox" name="accept_terms" value="1" required> I accept the booking, cancellation and deposit policies and the privacy notice.</label>
    <label class="check"><input type="checkbox" name="consent_messages" value="1" checked> Send me booking confirmations and reminders by WhatsApp/SMS.</label>
    <label class="check"><input type="checkbox" name="consent_marketing" value="1"> Send me occasional offers and news (optional).</label>
    <button class="btn btn-lg btn-block" style="background:var(--accent);color:#fff;border:0"><?= $mode === 'enquiry' ? 'Send enquiry' : e(__('Confirm booking')) ?></button>
  </form>
</section>
