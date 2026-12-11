<?= View::partial('reports/_tabs', ['tab' => $tab]) ?>
<div class="card">
  <form class="filters no-print" method="get">
    <input type="hidden" name="r" value="reports/rentouts">
    <div class="field"><label>Period from</label><input type="date" name="from" value="<?= e($from) ?>"></div>
    <div class="field"><label>Period to</label><input type="date" name="to" value="<?= e($to) ?>"></div>
    <div class="field"><label>Status</label><select name="status"><option value="">Any</option><option value="due"<?= selected('due', $f['status'] ?? '') ?>>Return due (delivered)</option><option value="overdue"<?= selected('overdue', $f['status'] ?? '') ?>>Overdue</option><?php foreach (RentalService::STATUSES as $k => $v): ?><option value="<?= $k ?>"<?= selected($k, $f['status'] ?? '') ?>><?= e($v) ?></option><?php endforeach; ?></select></div>
    <div class="field"><label>Salesperson</label><select name="worker_id"><option value="">Anyone</option><?php foreach ($workers as $w): ?><option value="<?= $w['id'] ?>"<?= selected($w['id'], $f['worker_id'] ?? '') ?>><?= e($w['name']) ?></option><?php endforeach; ?></select></div>
    <?php if (count(Tenant::branches()) > 1): ?><div class="field"><label>Branch</label><select name="branch_id"><option value="">All</option><?php foreach (Tenant::branches() as $b): ?><option value="<?= $b['id'] ?>"<?= selected($b['id'], $f['branch_id'] ?? '') ?>><?= e($b['name']) ?></option><?php endforeach; ?></select></div><?php endif; ?>
    <button class="btn btn-primary"><?= icon('filter') ?>Search</button>
  </form>
  <div class="card-head"><h3>Rentals overlapping <?= dmy($from) ?> &ndash; <?= dmy($to) ?></h3><span class="muted small"><?= count($rows) ?> row(s)</span></div>
  <div class="table-wrap">
    <table class="table stack">
      <thead><tr><th>Invoice</th><th>Item</th><th>Customer</th><th>Period</th><th>Status</th><th class="num">Rent</th><th class="num">Deposit held</th><th>NIC</th><th class="num">Balance</th></tr></thead>
      <tbody>
      <?php foreach ($rows as $r): ?>
        <tr>
          <td data-label="Invoice"><a class="strong" href="<?= url('invoices/view', ['id' => $r['invoice_id']]) ?>"><?= e($r['invoice_no']) ?></a></td>
          <td data-label="Item"><?= e($r['description']) ?></td>
          <td data-label="Customer"><?= e($r['customer_name'] ?? '') ?><span class="sub"><?= e($r['mobile'] ?? '') ?></span></td>
          <td data-label="Period" class="nowrap"><?= dmy($r['rent_from']) ?> &rarr; <?= dmy($r['rent_to']) ?></td>
          <td data-label="Status"><?= status_badge((string)$r['rental_status']) ?><?= $r['overdue'] ? ' <span class="badge badge-danger">Overdue</span>' : '' ?></td>
          <td data-label="Rent" class="num"><?= money($r['amount']) ?></td>
          <td data-label="Deposit held" class="num"><?= money($r['custody']['deposit_held']) ?></td>
          <td data-label="NIC"><?= $r['custody']['nic_held'] ? 'Held' : '-' ?></td>
          <td data-label="Balance" class="num"><?= money($r['balance']) ?></td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$rows): ?><tr><td colspan="9" class="empty">No rentals match.</td></tr><?php endif; ?>
      </tbody>
      <?php if ($rows): ?><tfoot><tr><td colspan="5">Total</td><td class="num" data-label="Rent"><?= money(array_sum(array_column($rows, 'amount'))) ?></td><td class="num" data-label="Deposit held"><?= money(array_sum(array_map(fn($r) => $r['custody']['deposit_held'], $rows))) ?></td><td></td><td></td></tr></tfoot><?php endif; ?>
    </table>
  </div>
</div>
