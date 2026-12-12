<?php $v = fn($k, $d = '') => e($s[$k] ?? $d); ?>
<div class="page-head"><h1><?= e($title) ?></h1><a class="btn" href="<?= url('/app/services') ?>">Back</a></div>
<form method="post" enctype="multipart/form-data" class="card"><?= csrf_field() ?>
  <div class="form-grid">
    <label>Name<input name="name" value="<?= $v('name') ?>" required></label>
    <label>Category<select name="category_id"><option value="">–</option><?php foreach ($categories as $c): ?><option value="<?= $c['id'] ?>" <?= selected($s['category_id'] ?? '', $c['id']) ?>><?= e($c['name']) ?></option><?php endforeach; ?></select></label>
    <label>Type<select name="kind"><option value="service">Service</option><?php if (module_on('packages') || module_on('offers')): ?><option value="package" <?= selected($s['kind'] ?? '', 'package') ?>>Package</option><?php endif; ?></select></label>
    <label>Online booking mode<select name="booking_mode"><option value="instant">Instant booking (choose slot)</option><?php if (module_on('enquiries')): ?><option value="enquiry" <?= selected($s['booking_mode'] ?? '', 'enquiry') ?>>Enquiry / quote only</option><?php endif; ?><?php if (module_on('events')): ?><option value="multi_day" <?= selected($s['booking_mode'] ?? '', 'multi_day') ?>>Event / multi-day</option><?php endif; ?></select></label>
    <label class="span-2">Description<textarea name="description"><?= $v('description') ?></textarea></label>
    <label>Duration (minutes)<input type="number" name="duration_min" value="<?= $v('duration_min', '30') ?>" min="5" required></label>
    <label>Image<input type="file" name="image" accept="image/*"></label>
    <label>Pricing model<select name="price_type"><?php foreach (['fixed' => 'Fixed', 'starting_from' => 'Starting from', 'hourly' => 'Per hour', 'per_person' => 'Per person', 'quote' => 'Quote only', 'free' => 'Free'] as $k => $l): ?><option value="<?= $k ?>" <?= selected($s['price_type'] ?? 'fixed', $k) ?>><?= $l ?></option><?php endforeach; ?></select></label>
    <label>Price<input type="number" step="0.01" name="price" value="<?= $v('price', '0') ?>"></label>
    <label>Discount (amount off)<input type="number" step="0.01" name="discount" value="<?= $v('discount', '0') ?>"></label>
    <label>Deposit<div class="flex" style="flex-wrap:nowrap"><select name="deposit_type" style="max-width:130px"><option value="none">None</option><option value="fixed" <?= selected($s['deposit_type'] ?? '', 'fixed') ?>>Fixed</option><option value="percent" <?= selected($s['deposit_type'] ?? '', 'percent') ?>>Percent</option></select><input type="number" step="0.01" name="deposit_value" value="<?= $v('deposit_value', '0') ?>"></div></label>
    <label>Buffer before (min)<input type="number" name="buffer_before" value="<?= $v('buffer_before', '0') ?>" min="0"><span class="help">Setup time</span></label>
    <label>Buffer after (min)<input type="number" name="buffer_after" value="<?= $v('buffer_after', '0') ?>" min="0"><span class="help">Cleanup time</span></label>
    <?php if ($resources): ?><label>Requires resource<select name="resource_id"><option value="">None</option><?php foreach ($resources as $r): ?><option value="<?= $r['id'] ?>" <?= selected($s['resource_id'] ?? '', $r['id']) ?>><?= e($r['name']) ?> (cap <?= (int) $r['capacity'] ?>)</option><?php endforeach; ?></select></label><?php endif; ?>
    <?php if (module_on('packages')): ?>
      <label>Coverage hours<input type="number" step="0.5" name="coverage_hours" value="<?= $v('coverage_hours') ?>"></label>
      <label>Number of locations<input type="number" name="locations_count" value="<?= $v('locations_count') ?>"></label>
      <label class="span-2">Deliverables (one per line)<textarea name="deliverables"><?= $v('deliverables') ?></textarea></label>
      <label class="span-2">Add-ons<textarea name="addons"><?= $v('addons') ?></textarea></label>
      <label class="span-2">Terms<textarea name="terms"><?= $v('terms') ?></textarea></label>
    <?php endif; ?>
    <label>Display order<input type="number" name="display_order" value="<?= $v('display_order', '0') ?>"></label>
    <div><label class="check"><input type="checkbox" name="is_active" value="1" <?= checked($s['is_active'] ?? 1) ?>> Active</label><label class="check"><input type="checkbox" name="is_public" value="1" <?= checked($s['is_public'] ?? 1) ?>> Show on public booking page</label></div>
  </div>
  <?php if ($staff): ?><fieldset><legend>Who can perform this? (none ticked = everyone)</legend><div class="checks"><?php foreach ($staff as $st): ?><label class="check"><input type="checkbox" name="staff_ids[]" value="<?= $st['id'] ?>" <?= checked(in_array((int) $st['id'], $assigned, true)) ?>> <?= e($st['name']) ?></label><?php endforeach; ?></div></fieldset><?php endif; ?>
  <button class="btn btn-primary">Save</button>
</form>
