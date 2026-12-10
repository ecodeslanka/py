<?php use App\Core\Money; ?>
<div class="fc-page-head"><h1>Receive payment</h1><span class="fc-sub"><a href="<?= url('loans/view', ['id' => $l['id']]) ?>"><?= e($l['loan_no']) ?></a> · <?= e($l['full_name']) ?> · <?= e($l['customer_no']) ?> · <?= e($l['nic']) ?></span></div>
<div class="row g-3">
 <div class="col-lg-5"><div class="card"><div class="card-header">Payment</div><div class="card-body">
  <?php if ($l['status'] === 'written_off'): ?><div class="alert alert-warning py-1 small">Written-off loan: this payment is recorded as a recovery.</div><?php endif; ?>
  <form method="post" data-once><?= csrf_field() ?><?= idempotency_field() ?>
   <div class="row g-2">
    <div class="col-7"><label class="form-label req"><?= e(t('common.amount')) ?></label><input class="form-control form-control-lg fw-bold" name="amount" id="amt" required inputmode="decimal" value="<?= e(Money::fromCents($pos['due_now'] ?: $pos['next_due_amount'])) ?>"></div>
    <div class="col-5"><label class="form-label req"><?= e(t('common.date')) ?></label><input class="form-control form-control-lg" type="date" name="date" value="<?= today() ?>" max="<?= today() ?>"></div>
    <div class="col-12 d-flex flex-wrap gap-1">
     <button type="button" class="btn btn-sm btn-light" data-amt="<?= e(Money::fromCents($pos['arrears'])) ?>">Arrears <?= money($pos['arrears']) ?></button>
     <button type="button" class="btn btn-sm btn-light" data-amt="<?= e(Money::fromCents($pos['due_now'])) ?>">Due now <?= money($pos['due_now']) ?></button>
     <button type="button" class="btn btn-sm btn-light" data-amt="<?= e(Money::fromCents($pos['due_now'] + $pos['next_due_amount'])) ?>">+ next instalment</button></div>
    <div class="col-6"><label class="form-label">Method</label><select class="form-select" name="method"><?= options(['cash' => 'Cash', 'bank_deposit' => 'Bank deposit', 'bank_transfer' => 'Bank transfer', 'cheque' => 'Cheque', 'card' => 'Card', 'mobile_wallet' => 'Mobile wallet']) ?></select></div>
    <div class="col-6"><label class="form-label">Received into</label><select class="form-select" name="cash_account_id"><?php foreach ($cashAccounts as $ca): ?><option value="<?= (int)$ca['id'] ?>"><?= e($ca['name']) ?></option><?php endforeach; ?></select></div>
    <div class="col-12"><label class="form-label">Reference (slip / cheque / txn no)</label><input class="form-control" name="reference"></div>
    <div class="col-12"><label class="form-label">Notes</label><input class="form-control" name="notes"></div>
   </div>
   <button class="btn btn-success w-100 mt-3"><i class="bi bi-check2-circle"></i> Record payment & print receipt</button>
   <div class="form-text">Allocation order: <?= e($l['allocation_order']) ?> (oldest instalment first). Partial payments <?= $l['allow_partial'] ? 'allowed' : 'not allowed' ?>, advance payments <?= $l['allow_advance'] ? 'allowed' : 'not allowed' ?>.</div>
  </form>
 </div></div></div>
 <div class="col-lg-7">
  <div class="row g-2 mb-2">
   <div class="col-4"><div class="kpi k-red"><div class="kpi-label">Arrears</div><div class="kpi-value"><?= money($pos['arrears']) ?></div><div class="kpi-sub"><?= (int)$pos['days_overdue'] ?> days overdue</div></div></div>
   <div class="col-4"><div class="kpi k-orange"><div class="kpi-label">Due now (incl. today)</div><div class="kpi-value"><?= money($pos['due_now']) ?></div></div></div>
   <div class="col-4"><div class="kpi"><div class="kpi-label">Total outstanding</div><div class="kpi-value"><?= money($pos['total']) ?></div></div></div>
  </div>
  <div class="card"><div class="card-header">Due instalments</div><div class="table-wrap"><table class="table table-sm"><thead><tr><th>#</th><th>Due</th><th class="num">Principal</th><th class="num">Interest</th><th class="num">Fees</th><th class="num">Penalty</th><th class="num">Unpaid</th></tr></thead><tbody>
  <?php foreach ($due as $s): $o = \App\Services\LoanService::rowOutstanding($s); ?><tr class="<?= $s['due_date'] < today() ? 'table-danger' : '' ?>"><td><?= (int)$s['inst_no'] ?></td><td><?= e($s['due_date']) ?></td><td class="num"><?= money($o['principal']) ?></td><td class="num"><?= money($o['interest']) ?></td><td class="num"><?= money($o['fee']) ?></td><td class="num"><?= money($o['penalty']) ?></td><td class="num fw-semibold"><?= money(array_sum($o)) ?></td></tr><?php endforeach; ?>
  </tbody></table></div></div>
 </div>
</div>
<?php push_script('<script>document.querySelectorAll("[data-amt]").forEach(b=>b.addEventListener("click",()=>{document.getElementById("amt").value=b.dataset.amt;}));</script>'); ?>
