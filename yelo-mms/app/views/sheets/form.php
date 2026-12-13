<?php
partial('page_head', ['title' => $title, 'crumbs' => ['Order sheets' => url('order-sheets'), $s['order_sheet_no'] => null]]); ?>
<form method="post" action="<?= e(url('order-sheets/save')) ?>" class="card" id="os-form" data-route="<?= (int)old('route_id', $s['route_id']) ?: '' ?>"><?= csrf_field() ?>
  <input type="hidden" name="id" value="<?= (int)$s['id'] ?>"><input type="hidden" name="sales_order_id" value="<?= (int)$s['sales_order_id'] ?: '' ?>">
  <div class="card-body"><div class="form-grid">
    <div class="field col-2"><label class="req">Route</label><select class="input" name="route_id" id="os-route" data-search required><?= select_options(lookup('routes'), old('route_id', $s['route_id'])) ?></select></div>
    <div class="field"><label class="req">Month</label><input class="input" type="month" name="order_month" value="<?= e(old('order_month', $s['order_month'])) ?>" required></div>
    <div class="field col-3"><label>Remarks</label><input class="input" name="remarks" maxlength="255" value="<?= e(old('remarks', $s['remarks'])) ?>"></div>
  </div></div>
  <?php $gridId = 'os-lines'; include __DIR__ . '/_grid.php'; ?>
  <div class="sticky-actions"><button class="btn btn-primary" data-save><?= icon('check') ?>Save order sheet</button><a class="btn btn-ghost" href="<?= e(url('order-sheets')) ?>">Cancel</a></div>
</form>
<script>
document.getElementById('os-route').addEventListener('change', (e) => { const f = document.getElementById('os-form'); f.dataset.route = e.target.value; f.dispatchEvent(new Event('route:changed')); });
</script>
