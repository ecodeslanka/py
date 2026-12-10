<?php use App\Core\Money; ?>
<div class="fc-page-head"><h1>Early settlement</h1><span class="fc-sub"><a href="<?= url('loans/view', ['id' => $l['id']]) ?>"><?= e($l['loan_no']) ?></a> · <?= e($l['full_name']) ?></span></div>
<div class="row g-3"><div class="col-lg-5"><div class="card"><div class="card-header">Settlement quotation as at <?= e($date) ?></div><div class="card-body">
 <form method="get" class="d-flex gap-2 mb-3"><input type="hidden" name="r" value="loans/settle"><input type="hidden" name="id" value="<?= (int)$l['id'] ?>"><input class="form-control form-control-sm" type="date" name="date" value="<?= e($date) ?>" max="<?= today() ?>"><button class="btn btn-sm btn-light">Recalculate</button></form>
 <table class="table table-sm"><tbody>
  <tr><td>Outstanding principal</td><td class="num"><?= money($q['principal']) ?></td></tr>
  <tr><td>Interest due (to date + current period)</td><td class="num"><?= money($q['interest']) ?></td></tr>
  <tr><td>Fees outstanding</td><td class="num"><?= money($q['fee']) ?></td></tr>
  <tr><td>Penalties</td><td class="num"><?= money($q['penalty']) ?></td></tr>
  <tr><td>Early settlement charge (<?= (float)$l['early_settlement_pct'] ?>%)</td><td class="num"><?= money($q['charge']) ?></td></tr>
  <tr class="total"><td>Settlement amount</td><td class="num fs-6"><?= money($q['total']) ?></td></tr>
  <tr><td class="text-success">Future interest waived</td><td class="num text-success"><?= money($q['interest_waived']) ?></td></tr>
 </tbody></table>
 <?php if ($l['status'] === 'active' && can('payments.create')): ?>
 <form method="post" data-once data-confirm="Record full settlement of <?= e(Money::format($q['total'])) ?>?"><?= csrf_field() ?><?= idempotency_field() ?><input type="hidden" name="date" value="<?= e($date) ?>">
  <div class="row g-2"><div class="col-6"><select class="form-select form-select-sm" name="method"><?= options(['cash' => 'Cash', 'bank_deposit' => 'Bank deposit', 'bank_transfer' => 'Bank transfer', 'cheque' => 'Cheque']) ?></select></div>
  <div class="col-6"><select class="form-select form-select-sm" name="cash_account_id"><?php foreach ($cashAccounts as $ca): ?><option value="<?= (int)$ca['id'] ?>"><?= e($ca['name']) ?></option><?php endforeach; ?></select></div>
  <div class="col-12"><input class="form-control form-control-sm" name="reference" placeholder="Reference"></div></div>
  <button class="btn btn-success w-100 mt-2">Receive <?= money($q['total']) ?> & close loan</button></form><?php endif; ?>
</div></div></div></div>
