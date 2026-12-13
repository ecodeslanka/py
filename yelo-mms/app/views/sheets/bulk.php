<?php
partial('page_head', ['title' => 'Bulk order sheets', 'crumbs' => ['Order sheets' => url('order-sheets'), 'Bulk' => null]]);
$lines = []; ?>
<div class="tabs mb"><a href="#" class="active" data-tab="new">Create sheets for many routes</a><?php if (Auth::can('order_sheets.edit')): ?><a href="#" data-tab="add">Add items to pending sheets</a><?php endif; ?></div>
<form method="post" action="<?= e(url('order-sheets/bulk-create')) ?>" class="card" id="bk-new" data-tabpane="new"><?= csrf_field() ?>
  <div class="card-body">
    <div class="form-grid mb">
      <div class="field"><label class="req">Month</label><input class="input" type="month" name="order_month" value="<?= e($month) ?>" onchange="location='<?= e(url('order-sheets/bulk')) ?>&month='+this.value"></div>
      <div class="field col-3"><label>Remarks</label><input class="input" name="remarks" maxlength="255"></div>
    </div>
    <div class="section-title flex gap">Routes <label class="check small"><input type="checkbox" data-check-all=".rt-pick"> All without a sheet</label></div>
    <div class="grid grid-4">
      <?php foreach ($routes as $r): ?><label class="check"><input type="checkbox" class="<?= $r['existing'] ? '' : 'rt-pick' ?>" name="routes[]" value="<?= (int)$r['id'] ?>" <?= $r['existing'] ? 'disabled' : '' ?> data-rt> <?= e($r['route_code'] . ' · ' . $r['route_name']) ?><?= $r['existing'] ? ' <span class="muted small">(' . e($r['existing']) . ')</span>' : '' ?></label><?php endforeach; ?>
    </div>
  </div>
  <div class="card-head"><h3>Items for every ticked route</h3><span class="muted small">Stock check uses quantity × number of routes ticked.</span></div>
  <?php $gridId = 'bk-lines'; include __DIR__ . '/_grid.php'; ?>
  <div class="sticky-actions"><button class="btn btn-primary" data-save><?= icon('check') ?>Create sheets</button><a class="btn btn-ghost" href="<?= e(url('order-sheets')) ?>">Cancel</a></div>
</form>
<?php if (Auth::can('order_sheets.edit')): ?>
<form method="post" action="<?= e(url('order-sheets/bulk-add')) ?>" class="card hidden" id="bk-add" data-tabpane="add"><?= csrf_field() ?>
  <div class="card-body">
    <div class="section-title flex gap">Pending sheets <label class="check small"><input type="checkbox" data-check-all=".sh-pick"> All</label></div>
    <div class="grid grid-4"><?php if (!$pending): ?><span class="muted">No pending sheets.</span><?php endif; foreach ($pending as $p): ?><label class="check"><input type="checkbox" class="sh-pick" name="sheets[]" value="<?= (int)$p['id'] ?>" data-rt> <?= e($p['order_sheet_no']) ?></label><?php endforeach; ?></div>
  </div>
  <div class="card-head"><h3>Items to add to every ticked sheet</h3><span class="muted small">Quantities are added to what the sheet already has.</span></div>
  <?php $gridId = 'ba-lines'; include __DIR__ . '/_grid.php'; ?>
  <div class="sticky-actions"><button class="btn btn-primary" data-save><?= icon('plus') ?>Add to sheets</button></div>
</form>
<?php endif; ?>
<script>
document.querySelectorAll('[data-tab]').forEach(a => a.addEventListener('click', (e) => { e.preventDefault(); document.querySelectorAll('[data-tab]').forEach(x => x.classList.toggle('active', x === a)); document.querySelectorAll('[data-tabpane]').forEach(p => p.classList.toggle('hidden', p.dataset.tabpane !== a.dataset.tab)); }));
document.querySelectorAll('#bk-new, #bk-add').forEach(f => f.addEventListener('change', (e) => { if (e.target.matches('[data-rt], [data-check-all]')) { f.dataset.mult = Math.max(1, f.querySelectorAll('[data-rt]:checked').length); f.dispatchEvent(new Event('input')); } }));
</script>
