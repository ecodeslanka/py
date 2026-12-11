<?= View::partial('reports/_tabs', ['tab' => $tab]) ?>
<div class="card no-print">
  <form class="filters" method="get" style="border-radius:var(--radius)">
    <input type="hidden" name="r" value="reports/daily">
    <div class="field"><label>From</label><input type="date" name="from" value="<?= e($from) ?>"></div>
    <div class="field"><label>To</label><input type="date" name="to" value="<?= e($to) ?>"></div>
    <?php if (count(Tenant::branches()) > 1): ?><div class="field"><label>Branch</label><select name="branch_id"><option value="">All branches</option><?php foreach (Tenant::branches() as $b): ?><option value="<?= $b['id'] ?>"<?= selected($b['id'], $_GET['branch_id'] ?? '') ?>><?= e($b['name']) ?></option><?php endforeach; ?></select></div><?php endif; ?>
    <button class="btn btn-primary"><?= icon('filter') ?>Show</button>
    <a class="btn" href="<?= url('reports/daily', ['from' => date('Y-m-d', strtotime('-1 day')), 'to' => date('Y-m-d', strtotime('-1 day'))]) ?>">Yesterday</a>
    <a class="btn" href="<?= url('reports/daily', ['from' => date('Y-m-01'), 'to' => today()]) ?>">This month</a>
  </form>
</div>
<h2 style="margin-bottom:10px"><?= e(Tenant::shop()['name']) ?> &middot; <?= dmy($from) ?><?= $from !== $to ? ' &ndash; ' . dmy($to) : '' ?></h2>
<div class="grid g4" style="margin-bottom:14px">
  <div class="stat"><div class="si g"><?= icon('money') ?></div><div><div class="lbl">Income (receipts)</div><div class="val"><?= money($income) ?></div></div></div>
  <div class="stat"><div class="si o"><?= icon('wallet') ?></div><div><div class="lbl">Staff payments</div><div class="val"><?= money($staffTotal) ?></div></div></div>
  <div class="stat"><div class="si r"><?= icon('money') ?></div><div><div class="lbl">Expenses</div><div class="val"><?= money($expTotal) ?></div></div></div>
  <div class="stat"><div class="si"><?= icon('chart') ?></div><div><div class="lbl">Net (cash basis)</div><div class="val" style="color:<?= $net < 0 ? 'var(--danger)' : 'var(--success)' ?>"><?= money($net) ?></div></div></div>
</div>
<div class="grid g3">
  <div class="card"><div class="card-head"><h3>Receipts by invoice type</h3></div><div class="card-body tight"><table class="table"><tbody>
    <?php foreach ($byType as $t => $v): ?><tr><td><?= e($t) ?> &middot; <?= e(InvoiceService::TYPES[$t]) ?></td><td class="num"><?= money($v) ?></td></tr><?php endforeach; ?>
  </tbody><tfoot><tr><td>Total</td><td class="num"><?= money($income) ?></td></tr></tfoot></table></div></div>
  <div class="card"><div class="card-head"><h3>Receipts by method</h3></div><div class="card-body tight"><table class="table"><tbody>
    <?php foreach ($byMethod as $m => $v): ?><tr><td><?= e(InvoiceService::PAYMENT_METHODS[$m] ?? $m) ?></td><td class="num"><?= money($v) ?></td></tr><?php endforeach; ?>
    <?php if (!$byMethod): ?><tr><td class="empty">No receipts.</td></tr><?php endif; ?>
  </tbody></table></div></div>
  <div class="card"><div class="card-head"><h3>Rental deposits (held separately)</h3></div><div class="card-body tight"><table class="table"><tbody>
    <tr><td>Deposits received</td><td class="num"><?= money($depositIn) ?></td></tr>
    <tr><td>Deposits returned</td><td class="num"><?= money($depositOut) ?></td></tr>
  </tbody></table><p class="hint" style="padding:8px 10px">Deposits are not counted as income.</p></div></div>
</div>
<div class="card">
  <div class="card-head"><h3>Receipts</h3><span class="muted small"><?= count($receipts) ?> row(s)</span></div>
  <div class="table-wrap"><table class="table stack">
    <thead><tr><th>Time</th><th>Invoice</th><th>Customer</th><th>Method</th><th>Branch</th><th class="num">Amount</th></tr></thead>
    <tbody>
    <?php foreach ($receipts as $r): ?>
      <tr><td data-label="Time" class="nowrap"><?= dmy($r['paid_at'], true) ?></td>
        <td data-label="Invoice"><a href="<?= url('invoices/view', ['id' => $r['invoice_id']]) ?>"><?= e($r['invoice_no']) ?></a><?= $r['kind'] === 'reversal' ? ' <span class="badge badge-warning">Reversal</span>' : '' ?></td>
        <td data-label="Customer"><?= e($r['customer_name'] ?? 'Walk-in') ?></td><td data-label="Method"><?= e(InvoiceService::PAYMENT_METHODS[$r['method']] ?? $r['method']) ?></td>
        <td data-label="Branch"><?= e($r['branch_name']) ?></td><td data-label="Amount" class="num"><?= money($r['amount']) ?></td></tr>
    <?php endforeach; ?>
    <?php if (!$receipts): ?><tr><td colspan="6" class="empty">No receipts in this period.</td></tr><?php endif; ?>
    </tbody>
  </table></div>
</div>
<div class="grid g2">
  <div class="card"><div class="card-head"><h3>Staff payments</h3></div><div class="table-wrap"><table class="table stack">
    <thead><tr><th>Date</th><th>Person</th><th>Method</th><th class="num">Amount</th></tr></thead><tbody>
    <?php foreach ($staff as $s): ?><tr><td data-label="Date"><?= dmy($s['paid_at']) ?></td><td data-label="Person"><?= e($s['worker_name']) ?></td><td data-label="Method"><?= e($s['method']) ?></td><td data-label="Amount" class="num"><?= money($s['amount']) ?></td></tr><?php endforeach; ?>
    <?php if (!$staff): ?><tr><td colspan="4" class="empty">None.</td></tr><?php endif; ?>
  </tbody></table></div></div>
  <div class="card"><div class="card-head"><h3>Expenses</h3></div><div class="table-wrap"><table class="table stack">
    <thead><tr><th>Date</th><th>Category</th><th>Description</th><th class="num">Amount</th></tr></thead><tbody>
    <?php foreach ($expenses as $x): ?><tr><td data-label="Date"><?= dmy($x['expense_date']) ?></td><td data-label="Category"><?= e($x['category_name'] ?? '-') ?></td><td data-label="Description"><?= e($x['description'] ?? '') ?></td><td data-label="Amount" class="num"><?= money($x['amount']) ?></td></tr><?php endforeach; ?>
    <?php if (!$expenses): ?><tr><td colspan="4" class="empty">None.</td></tr><?php endif; ?>
  </tbody></table></div></div>
</div>
<p class="hint">Income is taken from payments received (including reversals), not from invoice totals. Net is a cash-basis result, not a full profit calculation.</p>
