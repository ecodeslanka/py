<?php $v = fn($k, $d = '') => e($p[$k] ?? $d); $addons = $addons ?: []; $deliverables = $deliverables ?: ['']; ?>
<div class="page-head"><h1><?= e($title) ?></h1><a class="btn" href="<?= url('/app/packages') ?>">Back</a></div>
<form method="post"><?= csrf_field() ?>
<div class="grid" style="grid-template-columns:minmax(0,3fr) minmax(0,2fr);align-items:start">
<div>
  <div class="card"><h3><?= icon('package') ?> Package details</h3>
    <div class="form-grid">
      <label class="span-2">Package name<input name="name" required value="<?= $v('name') ?>" placeholder="Wedding Gold – full day"></label>
      <label class="span-2">Description<textarea name="description" placeholder="What's included, style, who it's for…"><?= $v('description') ?></textarea></label>
      <label>Category<select name="category_id"><option value="">–</option><?php foreach ($categories as $c): ?><option value="<?= $c['id'] ?>" <?= selected($p['category_id'] ?? '', $c['id']) ?>><?= e($c['name']) ?></option><?php endforeach; ?></select></label>
      <label>Booking type<select name="booking_mode"><?php foreach (['enquiry' => 'Enquiry / quotation first', 'instant' => 'Instant booking (studio session)', 'multi_day' => 'Multi-day event'] as $k => $l): ?><option value="<?= $k ?>" <?= selected($p['booking_mode'] ?? 'enquiry', $k) ?>><?= $l ?></option><?php endforeach; ?></select></label>
      <label>Coverage hours<input type="number" step="0.5" min="0" name="coverage_hours" value="<?= $v('coverage_hours') ?>" placeholder="8"></label>
      <label>Locations included<input type="number" min="0" name="locations_count" value="<?= $v('locations_count') ?>"></label>
    </div></div>
  <div class="card"><div class="card-head"><h3><?= icon('check-circle') ?> Deliverables</h3><button type="button" class="btn btn-sm" data-add-row="deliv-ed"><?= icon('plus') ?> Add</button></div>
    <div class="rows-editor" id="deliv-ed"><div class="rows">
      <?php foreach ($deliverables as $i => $d): ?><div class="row-item" style="grid-template-columns:1fr auto"><input name="deliverable[]" value="<?= e($d) ?>" placeholder="300 edited photos · 40-page album · highlight video"><button type="button" class="btn btn-sm btn-icon" data-remove-row><?= icon('x') ?></button></div><?php endforeach; ?>
    </div><template><div class="row-item" style="grid-template-columns:1fr auto"><input name="deliverable[]" placeholder="Deliverable"><button type="button" class="btn btn-sm btn-icon" data-remove-row><?= icon('x') ?></button></div></template></div></div>
  <div class="card"><div class="card-head"><h3><?= icon('plus') ?> Optional add-ons</h3><button type="button" class="btn btn-sm" data-add-row="addon-ed"><?= icon('plus') ?> Add</button></div>
    <p class="small muted">Extras clients can add on the quotation or bill – extra hours, second shooter, drone, album upgrade…</p>
    <div class="rows-editor" id="addon-ed"><div class="rows">
      <?php foreach ($addons as $i => $a): ?><div class="row-item" style="grid-template-columns:2fr 1fr auto"><label>Add-on<input name="addon[<?= $i ?>][name]" value="<?= e($a['name']) ?>"></label><label>Price<input type="number" step="0.01" min="0" name="addon[<?= $i ?>][price]" value="<?= e($a['price']) ?>"></label><button type="button" class="btn btn-sm btn-icon" data-remove-row><?= icon('x') ?></button></div><?php endforeach; ?>
    </div><template><div class="row-item" style="grid-template-columns:2fr 1fr auto"><label>Add-on<input name="addon[__i__][name]" placeholder="Extra hour"></label><label>Price<input type="number" step="0.01" min="0" name="addon[__i__][price]" value="0"></label><button type="button" class="btn btn-sm btn-icon" data-remove-row><?= icon('x') ?></button></div></template></div></div>
  <div class="card"><h3><?= icon('file-text') ?> Terms</h3><textarea name="terms" placeholder="Deposit is non-refundable within 30 days of the event…"><?= $v('terms') ?></textarea></div>
</div>
<div>
  <div class="card"><h3><?= icon('dollar') ?> Pricing</h3>
    <label>Price type<select name="price_type"><?php foreach (['fixed' => 'Fixed price', 'starting_from' => 'Starting from', 'quote' => 'Price on quotation'] as $k => $l): ?><option value="<?= $k ?>" <?= selected($p['price_type'] ?? 'fixed', $k) ?>><?= $l ?></option><?php endforeach; ?></select></label>
    <div class="form-grid"><label>Price<input type="number" step="0.01" min="0" name="price" value="<?= $v('price', '0') ?>" required></label><label>Discount<input type="number" step="0.01" min="0" name="discount" value="<?= $v('discount', '0') ?>"></label>
      <label>Deposit<select name="deposit_type"><?php foreach (['none' => 'No deposit', 'fixed' => 'Fixed amount', 'percent' => 'Percentage'] as $k => $l): ?><option value="<?= $k ?>" <?= selected($p['deposit_type'] ?? 'none', $k) ?>><?= $l ?></option><?php endforeach; ?></select></label>
      <label>Deposit value<input type="number" step="0.01" min="0" name="deposit_value" value="<?= $v('deposit_value', '0') ?>"></label></div></div>
  <div class="card"><h3><?= icon('users') ?> Team</h3><div class="checks"><?php foreach ($staff as $s): ?><label class="check"><input type="checkbox" name="staff_ids[]" value="<?= $s['id'] ?>" <?= checked(in_array((int) $s['id'], $assigned, true)) ?>> <?= e($s['name']) ?></label><?php endforeach; ?></div>
    <?php if (!$staff): ?><p class="small muted">No team members yet.</p><?php endif; ?></div>
  <div class="card"><h3><?= icon('eye') ?> Visibility</h3>
    <label class="check"><input type="checkbox" name="is_active" value="1" <?= checked($p['is_active'] ?? 1) ?>> Active</label>
    <label class="check"><input type="checkbox" name="is_public" value="1" <?= checked($p['is_public'] ?? 1) ?>> Show on public profile & booking page</label>
    <label>Display order<input type="number" name="display_order" value="<?= $v('display_order', '0') ?>"></label></div>
  <button class="btn btn-primary btn-lg btn-block"><?= icon('check') ?> Save package</button>
</div>
</div>
</form>
