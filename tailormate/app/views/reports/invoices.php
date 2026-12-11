<?= View::partial('reports/_tabs', ['tab' => $tab]) ?>
<div class="card">
  <form class="filters no-print" method="get">
    <input type="hidden" name="r" value="reports/invoices">
    <div class="field"><label>From</label><input type="date" name="from" value="<?= e($from) ?>"></div>
    <div class="field"><label>To</label><input type="date" name="to" value="<?= e($to) ?>"></div>
    <div class="field"><label>Type</label><select name="type"><option value="">SO, SUB &amp; FF</option><?php foreach (InvoiceService::TAILORING_TYPES as $t): ?><option value="<?= $t ?>"<?= selected($t, $f['type'] ?? '') ?>><?= e(InvoiceService::TYPES[$t]) ?></option><?php endforeach; ?></select></div>
    <div class="field"><label>Status</label><select name="status_id"><option value="">Any</option><?php foreach ($statuses as $s): ?><option value="<?= $s['id'] ?>"<?= selected($s['id'], $f['status_id'] ?? '') ?>><?= e($s['name']) ?></option><?php endforeach; ?></select></div>
    <div class="field"><label>Person</label><select name="worker_id"><option value="">Anyone</option><?php foreach ($workers as $w): ?><option value="<?= $w['id'] ?>"<?= selected($w['id'], $f['worker_id'] ?? '') ?>><?= e($w['name']) ?></option><?php endforeach; ?></select></div>
    <?php if (count(Tenant::branches()) > 1): ?><div class="field"><label>Branch</label><select name="branch_id"><option value="">All</option><?php foreach (Tenant::branches() as $b): ?><option value="<?= $b['id'] ?>"<?= selected($b['id'], $f['branch_id'] ?? '') ?>><?= e($b['name']) ?></option><?php endforeach; ?></select></div><?php endif; ?>
    <label class="check" style="height:33px"><input type="checkbox" name="cancelled" value="1"<?= checked(($f['cancelled'] ?? '') === '1') ?>> Include cancelled</label>
    <button class="btn btn-primary"><?= icon('filter') ?>Search</button>
  </form>
  <div class="card-head"><h3>Invoice items <?= dmy($from) ?> &ndash; <?= dmy($to) ?></h3><span class="muted small"><?= count($rows) ?> row(s)<?= count($rows) >= 5000 ? ' (limit reached, narrow the dates)' : '' ?></span></div>
  <div class="table-wrap">
    <table class="table stack">
      <thead><tr><th>Invoice</th><th>Date</th><th>Customer</th><th>Item</th><th class="num">Qty</th><th class="num">Amount</th><th>Status</th><th>Due</th><th>Tailor / Cutter</th><th>Branch</th></tr></thead>
      <tbody>
      <?php foreach ($rows as $r): ?>
        <tr class="<?= $r['invoice_status'] === 'cancelled' ? 'is-cancelled' : '' ?>">
          <td data-label="Invoice"><a class="strong" href="<?= url('invoices/view', ['id' => $r['invoice_id']]) ?>"><?= e($r['invoice_no']) ?></a></td>
          <td data-label="Date" class="nowrap"><?= dmy($r['invoice_date']) ?></td>
          <td data-label="Customer"><?= e($r['customer_name'] ?? '') ?><span class="sub"><?= e($r['mobile'] ?? '') ?></span></td>
          <td data-label="Item"><?= e($r['description']) ?></td>
          <td data-label="Qty" class="num"><?= qty($r['qty']) ?></td>
          <td data-label="Amount" class="num"><?= money($r['amount']) ?></td>
          <td data-label="Status"><?= color_badge($r['status_name'], $r['status_color']) ?></td>
          <td data-label="Due" class="nowrap"><?= dmy($r['item_date']) ?></td>
          <td data-label="Tailor / Cutter" class="small"><?= e($r['tailor_name'] ?? '-') ?> / <?= e($r['cutter_name'] ?? '-') ?></td>
          <td data-label="Branch"><?= e($r['branch_name']) ?></td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$rows): ?><tr><td colspan="10" class="empty">No items match.</td></tr><?php endif; ?>
      </tbody>
      <?php if ($rows): ?><tfoot><tr><td colspan="4">Total</td><td class="num" data-label="Qty"><?= qty(array_sum(array_column($rows, 'qty'))) ?></td><td class="num" data-label="Amount"><?= money(array_sum(array_column($rows, 'amount'))) ?></td><td colspan="4"></td></tr></tfoot><?php endif; ?>
    </table>
  </div>
</div>
