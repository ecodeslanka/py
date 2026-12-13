<?php partial('page_head', ['title' => 'New supplier payment', 'crumbs' => ['Supplier payments' => url('supplier-payments'), 'New' => null]]); ?>
<form method="get" class="card filters"><input type="hidden" name="r" value="supplier-payments/create">
  <div class="field grow"><label class="req">Supplier</label><select class="input" name="supplier_id" data-search data-autosubmit><?= select_options(lookup('suppliers'), $sup) ?></select></div>
  <?php if ($sup): ?><div class="field"><label>Ledger balance</label><div class="strong" style="padding-top:7px"><?= money($balance) ?></div></div><?php endif; ?>
</form>
<?php if ($sup): ?>
<form method="post" action="<?= e(url('supplier-payments/save')) ?>" class="card" id="pay-form"><?= csrf_field() ?><input type="hidden" name="supplier_id" value="<?= (int)$sup ?>">
  <div class="card-body"><div class="form-grid">
    <div class="field"><label class="req">Payment date</label><input class="input" type="date" name="payment_date" value="<?= e(today()) ?>"></div>
    <div class="field"><label class="req">Method</label><select class="input" name="method" id="method"><option value="cash">Cash</option><option value="cheque">Cheque</option><option value="bank transfer">Bank transfer</option></select></div>
    <div class="field"><label class="req">Amount</label><input class="input num" type="number" step="0.01" min="0.01" name="amount" id="amount" required></div>
    <div class="field"><label>Bank</label><input class="input" name="bank"></div>
    <div class="field cq"><label>Cheque no</label><input class="input" name="cheque_no"></div>
    <div class="field cq"><label>Cheque date</label><input class="input" type="date" name="cheque_date"></div>
    <div class="field col-2"><label>Remarks</label><input class="input" name="remarks"></div>
  </div></div>
  <div class="card-head"><h3>Allocate to open supplier invoices</h3><span class="muted small">Oldest first by default; change the amounts if needed.</span></div>
  <div class="table-wrap"><table class="tbl"><thead><tr><th>GRN</th><th>Supplier invoice</th><th>Invoice date</th><th>Due</th><th class="num">Net</th><th class="num">Balance</th><th class="num">Allocate</th></tr></thead><tbody>
    <?php if (!$open) partial('empty', ['cols' => 7, 'text' => 'No open invoices. The payment will be an advance on the ledger.']); ?>
    <?php foreach ($open as $g): ?><tr><td><?= e($g['grn_no']) ?></td><td><?= e($g['supplier_invoice_no']) ?></td><td><?= e($g['supplier_invoice_date']) ?></td><td class="<?= $g['due_date'] < today() ? 'text-red' : '' ?>"><?= e($g['due_date']) ?></td><td class="num"><?= money($g['net_amount']) ?></td><td class="num"><?= money($g['balance_amount']) ?></td>
      <td class="num"><input class="input input-sm num" type="number" step="0.01" min="0" max="<?= e($g['balance_amount']) ?>" name="alloc[<?= (int)$g['id'] ?>]" data-bal="<?= e($g['balance_amount']) ?>" style="width:120px"></td></tr><?php endforeach; ?>
  </tbody><tfoot><tr><td colspan="6" class="right">Allocated / unallocated</td><td class="num" id="alloc-sum">0.00</td></tr></tfoot></table></div>
  <div class="sticky-actions"><button class="btn btn-primary"><?= icon('check') ?>Save payment</button><a class="btn btn-ghost" href="<?= e(url('supplier-payments')) ?>">Cancel</a></div>
</form>
<script>
(function(){
  const f = document.getElementById('pay-form'), amt = document.getElementById('amount'), m = document.getElementById('method');
  const inputs = [...f.querySelectorAll('[data-bal]')];
  const sum = () => { const s = inputs.reduce((t, i) => t + (parseFloat(i.value) || 0), 0), a = parseFloat(amt.value) || 0; const el = document.getElementById('alloc-sum'); el.textContent = Yelo.fmt(s) + ' / ' + Yelo.fmt(a - s); el.className = 'num ' + (s > a ? 'text-red strong' : ''); };
  amt.addEventListener('input', () => { let left = parseFloat(amt.value) || 0; inputs.forEach(i => { const b = parseFloat(i.dataset.bal); const v = Math.min(b, left); i.value = v > 0 ? v.toFixed(2) : ''; left -= v; }); sum(); });
  f.addEventListener('input', e => { if (e.target.matches('[data-bal]')) sum(); });
  const cq = () => f.querySelectorAll('.cq').forEach(x => x.style.display = m.value === 'cheque' ? '' : 'none'); m.addEventListener('change', cq); cq();
})();
</script>
<?php endif; ?>
