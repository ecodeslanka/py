<div class="page-head"><h1>Payments</h1><a class="btn" href="<?= url('/app/reports/export/payments?from=' . $from . '&to=' . $to) ?>">⬇ CSV</a></div>
<?php include __DIR__ . '/_range.php'; ?>
<div class="grid grid-4">
  <div class="stat"><div class="label">Received</div><div class="value"><?= money($tot['received']) ?></div></div>
  <div class="stat"><div class="label">Refunded</div><div class="value"><?= money($tot['refunded']) ?></div></div>
  <div class="stat"><div class="label">Net</div><div class="value"><?= money($tot['received'] - $tot['refunded']) ?></div></div>
  <div class="stat"><div class="label">Outstanding (all upcoming)</div><div class="value"><?= money(array_sum(array_map(fn($b) => $b['total'] - $b['amount_paid'], $outstanding))) ?></div></div>
</div>
<div class="grid" style="grid-template-columns:2fr 1fr;align-items:start">
  <div class="card"><div class="table-wrap"><table class="table"><tr><th>Receipt</th><th>Date</th><th>Booking</th><th>Customer</th><th>Method</th><th>By</th><th class="right">Amount</th></tr>
    <?php foreach ($page['items'] as $p): ?><tr><td><?= e($p['receipt_no']) ?></td><td class="small"><?= e(nice_dt($p['received_at'])) ?></td><td><a href="<?= url('/app/bookings/' . $p['booking_id']) ?>"><?= e($p['booking_ref']) ?></a></td><td><?= e($p['customer_name']) ?></td>
      <td><?= e($p['method']) ?> <?= $p['type'] !== 'payment' ? '<span class="tag">' . e($p['type']) . '</span>' : '' ?></td><td class="small"><?= e($p['recorder']) ?></td><td class="right <?= $p['type'] === 'refund' ? 'text-danger' : '' ?>"><?= $p['type'] === 'refund' ? '-' : '' ?><?= money($p['amount']) ?></td></tr><?php endforeach; ?>
    <?php if (!$page['items']): ?><tr><td colspan="7" class="empty">No payments in this period.</td></tr><?php endif; ?></table></div><?php partial('pagination', ['page' => $page]); ?></div>
  <div><div class="card"><h3>By method</h3><table class="table"><?php foreach ($byMethod as $m): ?><tr><td><?= e($m['method']) ?></td><td><?= (int) $m['n'] ?></td><td class="right"><?= money($m['total']) ?></td></tr><?php endforeach; ?></table></div>
    <div class="card"><h3>Balances due</h3><table class="table"><?php foreach ($outstanding as $b): ?><tr><td><a href="<?= url('/app/bookings/' . $b['id']) ?>"><?= e($b['reference']) ?></a><br><span class="small muted"><?= e($b['customer_name']) ?> · <?= e(nice_date($b['start_at'])) ?></span></td><td class="right"><?= money($b['total'] - $b['amount_paid']) ?></td></tr><?php endforeach; ?>
      <?php if (!$outstanding): ?><tr><td class="empty">All paid up <?= icon('sparkles') ?></td></tr><?php endif; ?></table></div></div>
</div>
