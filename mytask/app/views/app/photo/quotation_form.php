<?php $v = fn($k, $d = '') => e($q[$k] ?? $d);
$cid = $q['customer_id'] ?? ($enq['customer_id'] ?? input_int('customer_id'));
$items = $items ?: [['description' => '', 'qty' => 1, 'unit_price' => 0]]; ?>
<div class="page-head"><h1><?= e($title) ?></h1><a class="btn" href="<?= url('/app/quotations') ?>">Back</a></div>
<form method="post" id="quote-form"><?= csrf_field() ?>
<script type="application/json" id="pkg-data"><?= $pickerJson ?></script>
<?php if ($enq): ?><input type="hidden" name="enquiry_id" value="<?= $enq['id'] ?>"><div class="alert alert-info">From enquiry #<?= $enq['id'] ?>: <?= e($enq['event_type']) ?> <?= e($enq['event_date']) ?> <?= e($enq['venue']) ?></div><?php endif; ?>
<div class="card"><div class="form-grid">
  <label>Customer<select name="customer_id" required><option value="">Choose…</option><?php foreach ($customers as $c): ?><option value="<?= $c['id'] ?>" <?= selected($cid, $c['id']) ?>><?= e($c['name']) ?> <?= e($c['phone']) ?></option><?php endforeach; ?></select></label>
  <label>Package<select name="service_id"><option value="">– No package –</option><?php foreach ($services as $s): ?><option value="<?= $s['id'] ?>" <?= selected($q['service_id'] ?? ($enq['service_id'] ?? ($pkg['id'] ?? '')), $s['id']) ?>><?= $s['kind'] === 'package' ? 'Package: ' : '' ?><?= e($s['name']) ?> (<?= money((float) $s['price'] - (float) $s['discount']) ?>)</option><?php endforeach; ?></select><small class="muted">Choosing a package adds it as a line and shows its add-ons.</small></label>
  <label>Title<input name="title" value="<?= $v('title', $enq['event_type'] ?? '') ?>" placeholder="Wedding photography"></label>
  <label>Venue<input name="venue" value="<?= $v('venue', $enq['venue'] ?? '') ?>"></label>
  <label>Event date<input type="date" name="event_date" value="<?= $v('event_date', $enq['event_date'] ?? '') ?>"></label>
  <label>End date<input type="date" name="event_end_date" value="<?= $v('event_end_date', $enq['event_end_date'] ?? '') ?>"></label>
  <label>Valid until<input type="date" name="valid_until" value="<?= $v('valid_until', date('Y-m-d', strtotime('+14 days'))) ?>"></label>
</div></div>
<div class="card"><h3><?= icon('list') ?> Line items</h3>
  <div id="addon-box" hidden><h4>Package add-ons</h4><div class="flex mb" id="addon-buttons"></div></div>
  <div class="rows-editor" id="q-items"><table class="table"><thead><tr><th>Description</th><th style="width:90px">Qty</th><th style="width:140px">Unit price</th><th style="width:130px" class="right">Total</th><th></th></tr></thead>
    <tbody class="rows"><?php foreach ($items as $i => $it): ?><tr class="row-item">
      <td><input name="items[<?= $i ?>][description]" value="<?= e($it['description']) ?>"></td><td><input type="number" step="0.01" name="items[<?= $i ?>][qty]" value="<?= e((float) $it['qty']) ?>" data-qty></td>
      <td><input type="number" step="0.01" name="items[<?= $i ?>][unit_price]" value="<?= e((float) $it['unit_price']) ?>" data-price></td><td class="right" data-line-total></td><td><button type="button" class="btn btn-sm" data-remove-row><?= icon('x') ?></button></td></tr><?php endforeach; ?></tbody></table>
  <template><tr class="row-item"><td><input name="items[__i__][description]"></td><td><input type="number" step="0.01" name="items[__i__][qty]" value="1" data-qty></td><td><input type="number" step="0.01" name="items[__i__][unit_price]" value="0" data-price></td><td class="right" data-line-total></td><td><button type="button" class="btn btn-sm" data-remove-row><?= icon('x') ?></button></td></tr></template></div>
  <button type="button" class="btn btn-sm" data-add-row="q-items"><?= icon('plus') ?> Add line (extra hours, album, drone, travel…)</button>
  <div class="grid grid-2 mt"><div>
      <label>Notes<textarea name="notes"><?= $v('notes') ?></textarea></label>
      <label>Terms & cancellation policy<textarea name="terms"><?= $v('terms', $pkg['terms'] ?? tcfg('booking.policy_text', '')) ?></textarea></label></div>
    <div class="summary-box">
      <p class="flex between"><span>Subtotal</span><strong id="q-sub">0.00</strong></p>
      <label>Discount<input type="number" step="0.01" name="discount" value="<?= $v('discount', '0') ?>" data-discount></label>
      <label>Travel fee<input type="number" step="0.01" name="travel_fee" value="<?= $v('travel_fee', '0') ?>" data-travel></label>
      <label>Tax %<input type="number" step="0.01" name="tax_pct" value="<?= $v('tax_pct', '0') ?>" data-tax-pct></label>
      <p class="flex between"><span>Tax</span><span id="q-tax">0.00</span></p>
      <p class="flex between" style="font-size:1.2rem"><span>Total</span><strong id="q-total">0.00</strong></p>
      <label>Deposit required<input type="number" step="0.01" name="deposit_required" value="<?= $v('deposit_required', $pkg && $pkg['deposit_type'] === 'fixed' ? $pkg['deposit_value'] : '0') ?>"></label>
    </div></div>
</div>
<div class="flex"><button class="btn btn-lg">Save draft</button><button class="btn btn-primary btn-lg" name="send" value="1">Save & send to customer</button></div>
</form>
