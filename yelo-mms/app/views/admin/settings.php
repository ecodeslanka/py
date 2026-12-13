<?php
partial('page_head', ['title' => 'Settings', 'crumbs' => ['Administration' => null, 'Settings' => null]]);
$ed = Auth::can('settings.edit');
$dis = $ed ? '' : 'disabled';
?>
<div class="grid" style="grid-template-columns: minmax(0,2fr) minmax(0,1fr); align-items:start">
<form class="card" method="post" action="<?= e(url('settings/save-settings')) ?>" enctype="multipart/form-data"><?= csrf_field() ?>
  <div class="card-head"><h2>Company and rules</h2></div>
  <div class="card-body"><div class="form-grid" style="grid-template-columns:repeat(2,minmax(0,1fr))">
    <div class="section-title">Company</div>
    <div class="field col-2"><label class="req">Company name</label><input class="input" name="company_name" value="<?= e($vals['company_name']) ?>" <?= $dis ?>></div>
    <div class="field col-2"><label>Address</label><input class="input" name="company_address" value="<?= e($vals['company_address']) ?>" <?= $dis ?>></div>
    <div class="field"><label>Phone</label><input class="input" name="company_phone" value="<?= e($vals['company_phone']) ?>" <?= $dis ?>></div>
    <div class="field"><label>Email</label><input class="input" name="company_email" value="<?= e($vals['company_email']) ?>" <?= $dis ?>></div>
    <div class="field col-2"><label>Logo (PNG)</label><div style="display:flex;gap:10px;align-items:center"><img src="<?= e(asset('img/logo.png')) ?>" style="width:36px;height:36px;object-fit:contain;border:1px solid var(--line);border-radius:6px;padding:3px" alt=""><input class="input" type="file" name="logo" accept="image/png" style="padding-top:5px" <?= $dis ?>></div></div>
    <div class="section-title">Codes</div>
    <div class="field"><label>Sales rep code prefix</label><input class="input" name="prefix_rep" value="<?= e($vals['prefix_rep']) ?>" maxlength="4" <?= $dis ?>></div>
    <div class="field"><label>Driver code prefix</label><input class="input" name="prefix_driver" value="<?= e($vals['prefix_driver']) ?>" maxlength="4" <?= $dis ?>></div>
    <div class="section-title">Prices</div>
    <div class="field"><label>Item current price rule</label><select class="input" name="price_rule" <?= $dis ?>>
      <?php foreach (['latest' => 'Latest batch (default)', 'average' => 'Weighted average of open batches', 'fifo' => 'Oldest open batch (FIFO)'] as $k => $l): ?><option value="<?= $k ?>" <?= $vals['price_rule'] === $k ? 'selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?></select>
      <div class="help">The price shown on the item and used for new samples and order sheets.</div></div>
    <div class="field"><label>Price change alert limit %</label><input class="input num" type="number" step="0.5" min="0" name="price_alert_pct" value="<?= e($vals['price_alert_pct']) ?>" <?= $dis ?>></div>
    <div class="field col-2"><label class="check"><input type="checkbox" name="price_approval_required" value="1" <?= $vals['price_approval_required'] === '1' ? 'checked' : '' ?> <?= $dis ?>> Price changes above the alert limit need Manager approval before the GRN can be posted</label></div>
    <div class="section-title">Order sheets and stock</div>
    <div class="field col-2"><label class="check"><input type="checkbox" name="allow_second_sheet" value="1" <?= $vals['allow_second_sheet'] === '1' ? 'checked' : '' ?> <?= $dis ?>> Allow more than one order sheet per route in the same month</label></div>
    <div class="field col-2"><label class="check"><input type="checkbox" name="opening_stock_locked" value="1" <?= $vals['opening_stock_locked'] === '1' ? 'checked' : '' ?> <?= $dis ?>> Lock opening stock entry</label></div>
  </div></div>
  <?php if ($ed): ?><div class="sticky-actions"><button class="btn btn-primary"><?= icon('check') ?>Save settings</button></div><?php endif; ?>
</form>
<div class="card">
  <div class="card-head"><h2>Month-end lock</h2></div>
  <div class="card-body">
    <p class="muted mt0">In a locked month nothing can be posted, edited or deleted.</p>
    <?php if ($ed): ?>
    <form method="post" action="<?= e(url('settings/lock')) ?>" style="display:flex;gap:8px" data-confirm="Lock this month?" data-tone="info"><?= csrf_field() ?><input class="input" type="month" name="month" value="<?= e(date('Y-m', strtotime('first day of last month'))) ?>"><button class="btn btn-primary"><?= icon('lock') ?>Lock</button></form>
    <?php endif; ?>
    <table class="tbl mt"><tbody>
      <?php if (!$locked): ?><tr><td class="muted">No months are locked.</td></tr><?php endif; ?>
      <?php foreach (array_reverse($locked) as $m): ?><tr><td><?= icon('lock') ?> <?= e(date('F Y', strtotime($m . '-01'))) ?></td><td class="right"><?php if ($ed): ?><form method="post" action="<?= e(url('settings/unlock')) ?>" data-confirm="Unlock <?= e($m) ?>?" data-tone="info"><?= csrf_field() ?><input type="hidden" name="month" value="<?= e($m) ?>"><button class="btn btn-sm">Unlock</button></form><?php endif; ?></td></tr><?php endforeach; ?>
    </tbody></table>
  </div>
</div>
</div>
