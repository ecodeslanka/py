<div class="fc-page-head"><h1><?= e(t('menu.bank_recon')) ?></h1><span class="fc-sub">Compare bank statement balances to the book balance</span></div>
<div class="row g-3"><div class="col-lg-4"><div class="card"><div class="card-body"><form method="post"><?= csrf_field() ?>
 <label class="form-label">Account</label><select class="form-select mb-2" name="account_id"><?= options($accounts) ?></select>
 <label class="form-label">Statement date</label><input class="form-control mb-2" type="date" name="statement_date" value="<?= today() ?>">
 <label class="form-label req">Statement balance</label><input class="form-control mb-2" name="statement_balance" required inputmode="decimal">
 <label class="form-label">Note (unpresented items etc.)</label><input class="form-control mb-2" name="note"><button class="btn btn-primary">Reconcile</button></form></div></div></div>
<div class="col-lg-8"><div class="card"><div class="table-wrap"><table class="table table-sm"><thead><tr><th>Date</th><th>Account</th><th class="num">Statement</th><th class="num">Book</th><th class="num">Difference</th><th>Note</th><th>By</th></tr></thead><tbody>
<?php foreach ($rows as $r): ?><tr><td><?= e($r['statement_date']) ?></td><td><?= e($r['account']) ?></td><td class="num"><?= money($r['statement_balance']) ?></td><td class="num"><?= money($r['book_balance']) ?></td><td class="num <?= (float)$r['difference'] != 0 ? 'text-danger' : 'text-success' ?>"><?= money($r['difference']) ?></td><td class="small"><?= e($r['note']) ?></td><td class="small"><?= e($r['by_name']) ?></td></tr><?php endforeach; ?>
<?php if (!$rows): ?><tr><td colspan="7" class="text-muted"><?= e(t('common.no_records')) ?></td></tr><?php endif; ?></tbody></table></div></div></div></div>
