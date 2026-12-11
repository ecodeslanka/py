<div class="page-head">
  <div><h1>Invoices</h1><div class="sub">All six invoice types across your branches.</div></div>
  <div class="actions"><?php if (can('orders.add')): ?><a class="btn btn-accent" href="<?= url('invoices/create', ['type' => $f['type'] ?? 'SO']) ?>"><?= icon('plus') ?>New invoice</a><?php endif; ?></div>
</div>
<div class="chip-row" style="margin-bottom:12px">
  <?php $qs = $f; unset($qs['page']); ?>
  <a class="chip<?= empty($f['type']) ? ' active' : '' ?>" href="<?= url('invoices', array_diff_key($qs, ['r' => 1, 'type' => 1])) ?>">All</a>
  <?php foreach (InvoiceService::TYPES as $k => $v): ?>
    <a class="chip<?= ($f['type'] ?? '') === $k ? ' active' : '' ?>" href="<?= url('invoices', ['type' => $k] + array_diff_key($qs, ['r' => 1, 'type' => 1])) ?>"><?= e($v) ?></a>
  <?php endforeach; ?>
</div>
<div class="card">
  <form class="filters" method="get">
    <input type="hidden" name="r" value="invoices"><input type="hidden" name="type" value="<?= e($f['type'] ?? '') ?>">
    <div class="field grow"><label>Search</label><input name="q" value="<?= e($f['q'] ?? '') ?>" placeholder="Invoice no, customer, mobile"></div>
    <div class="field"><label>From</label><input type="date" name="from" value="<?= e($f['from'] ?? '') ?>"></div>
    <div class="field"><label>To</label><input type="date" name="to" value="<?= e($f['to'] ?? '') ?>"></div>
    <?php if (count(Tenant::branches()) > 1): ?>
    <div class="field"><label>Branch</label><select name="branch_id"><option value="">All branches</option><?php foreach (Tenant::branches() as $b): ?><option value="<?= $b['id'] ?>"<?= selected($b['id'], $f['branch_id'] ?? '') ?>><?= e($b['name']) ?></option><?php endforeach; ?></select></div>
    <?php endif; ?>
    <div class="field"><label>Status</label><select name="status"><option value="">Any</option><option value="active"<?= selected('active', $f['status'] ?? '') ?>>Active</option><option value="cancelled"<?= selected('cancelled', $f['status'] ?? '') ?>>Cancelled</option></select></div>
    <label class="check" style="height:33px"><input type="checkbox" name="due" value="1"<?= checked(($f['due'] ?? '') === '1') ?>> Balance due</label>
    <button class="btn"><?= icon('filter') ?>Filter</button>
  </form>
  <div class="table-wrap">
    <table class="table stack">
      <thead><tr><th>Invoice</th><th>Customer</th><th>Date</th><th>Delivery / Return</th><th>Branch</th><th class="num">Total</th><th class="num">Paid</th><th class="num">Balance</th><th>Status</th><th></th></tr></thead>
      <tbody>
      <?php foreach ($rows as $r): ?>
        <tr class="<?= $r['status'] === 'cancelled' ? 'is-cancelled' : '' ?>">
          <td data-label="Invoice"><a class="strong" href="<?= url('invoices/view', ['id' => $r['id']]) ?>"><?= e($r['invoice_no']) ?></a><span class="sub"><?= e(invoice_type_label($r['invoice_type'])) ?></span></td>
          <td data-label="Customer"><?= e($r['customer_name'] ?? 'Walk-in') ?><span class="sub"><?= e($r['customer_mobile'] ?? '') ?></span></td>
          <td data-label="Date" class="nowrap"><?= dmy($r['invoice_date']) ?></td>
          <td data-label="Delivery" class="nowrap"><?= dmy($r['invoice_type'] === 'RO' ? $r['return_date'] : $r['delivery_date']) ?></td>
          <td data-label="Branch"><?= e($r['branch_name']) ?></td>
          <td data-label="Total" class="num"><?= money($r['total']) ?></td>
          <td data-label="Paid" class="num"><?= money($r['paid']) ?></td>
          <td data-label="Balance" class="num"><?= (float)$r['balance'] > 0 && $r['status'] === 'active' ? '<b style="color:var(--orange-2)">' . money($r['balance']) . '</b>' : money($r['balance']) ?></td>
          <td data-label="Status"><?= status_badge($r['status']) ?></td>
          <td class="act">
            <a class="btn btn-sm btn-icon" href="<?= url('invoices/view', ['id' => $r['id']]) ?>" title="View"><?= icon('eye') ?></a>
            <a class="btn btn-sm btn-icon" href="<?= url('invoices/print', ['id' => $r['id']]) ?>" target="_blank" title="Print"><?= icon('printer') ?></a>
          </td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$rows): ?><tr><td colspan="10" class="empty">No invoices match these filters.</td></tr><?php endif; ?>
      </tbody>
      <?php if ($rows): ?>
      <tfoot><tr><td colspan="5" data-label="">Totals (active, all pages)</td><td class="num" data-label="Total"><?= money($sum['total']) ?></td><td class="num" data-label="Paid"><?= money($sum['paid']) ?></td><td class="num" data-label="Balance"><?= money($sum['balance']) ?></td><td colspan="2"></td></tr></tfoot>
      <?php endif; ?>
    </table>
  </div>
  <?= pager($p) ?>
</div>
