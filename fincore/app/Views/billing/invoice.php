<?php /** Printable FINCORE subscription invoice (platform admin and the company's own billing page). */ ?>
<div class="d-flex justify-content-between align-items-start border-bottom pb-3 mb-3">
 <div><img class="doc-logo" src="<?= asset('img/logo-word-t.png') ?>" alt="FINCORE" style="height:44px">
  <div class="fw-bold mt-2"><?= e($i['seller']['name']) ?></div>
  <div class="small text-muted"><?= e($i['seller']['address']) ?><?= $i['seller']['phone'] ? ' · ' . e($i['seller']['phone']) : '' ?><?= $i['seller']['email'] ? ' · ' . e($i['seller']['email']) : '' ?><?= $i['seller']['web'] ? ' · ' . e($i['seller']['web']) : '' ?></div></div>
 <div class="text-end"><h2 class="mb-1">INVOICE</h2><div class="fw-bold fs-5"><?= e($i['invoice_no']) ?></div><div class="small text-muted"><?= e(\App\Services\BillingService::KINDS[$i['kind']] ?? '') ?></div>
  <div class="mt-1"><?= status_badge($i['status']) ?></div></div>
</div>
<div class="row mb-3"><div class="col-7"><div class="small text-muted text-uppercase">Bill to</div><div class="fw-bold"><?= e($i['legal_name'] ?: $i['company']) ?></div><div class="small">Company code <?= e($i['code']) ?><br><?= e($i['address']) ?><br><?= e($i['phone']) ?> <?= e($i['email']) ?></div></div>
 <div class="col-5 text-end small"><div>Invoice date: <b><?= e(substr((string)$i['created_at'], 0, 10)) ?></b></div><div>Due date: <b><?= e($i['due_date']) ?></b></div><?php if ($i['kind'] !== 'branch'): ?><div>Period: <?= e($i['period_start']) ?> to <?= e($i['period_end']) ?></div><?php endif; ?><?php if ($i['plan_name']): ?><div>Plan: <?= e($i['plan_name']) ?></div><?php endif; ?></div></div>
<table class="table table-sm table-bordered"><thead><tr><th>Description</th><th class="num" style="width:28%">Amount (LKR)</th></tr></thead><tbody>
<?php foreach ($i['lines'] as $l): ?><tr><td><?= e($l['text']) ?></td><td class="num"><?= money($l['amount']) ?></td></tr><?php endforeach; ?>
<tr><th class="text-end">Total</th><th class="num fs-5"><?= money($i['amount']) ?></th></tr></tbody></table>
<?php if ($i['description'] && $i['kind'] === 'branch'): ?><p class="small"><?= e($i['description']) ?></p><?php endif; ?>
<?php if ($i['status'] === 'paid'): ?><div class="alert alert-success py-2">Paid on <?= e(substr((string)$i['paid_at'], 0, 10)) ?><?= $i['payment_ref'] ? ' · ref ' . e($i['payment_ref']) : '' ?>. Thank you.</div>
<?php elseif ($i['bank']): ?><div class="border rounded p-3 mb-3" style="background:#fff7ed"><div class="fw-bold mb-1">Pay by bank transfer</div><table class="table table-sm table-borderless mb-1 small" style="width:auto;--bs-table-bg:transparent"><?php foreach ($i['bank'] as $k => $v): ?><tr><td class="text-muted pe-4"><?= e($k) ?></td><td class="fw-semibold"><?= e($v) ?></td></tr><?php endforeach; ?><tr><td class="text-muted pe-4">Reference</td><td class="fw-bold"><?= e($i['invoice_no']) ?></td></tr></table><div class="small text-muted">Please use the invoice number as the payment reference and send us the transfer slip.</div></div><?php endif; ?>
<?php if ($i['note'] !== ''): ?><p class="small text-muted"><?= nl2br(e($i['note'])) ?></p><?php endif; ?>
<p class="text-center small text-muted mt-4">Computer generated invoice · FINCORE Loan Management System</p>
