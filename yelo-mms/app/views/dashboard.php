<?php
$u = Auth::user();
$hour = (int)date('G');
$greet = $hour < 12 ? 'Good morning' : ($hour < 17 ? 'Good afternoon' : 'Good evening');
partial('page_head', ['title' => $greet . ', ' . explode(' ', $u['name'])[0], 'crumbs' => ['Dashboard' => null]]);
$card = function (string $label, string $value, string $ic, string $tone, ?string $href = null) {
    $tag = $href ? 'a href="' . e($href) . '"' : 'div';
    echo '<' . $tag . ' class="stat tone-' . $tone . '"><div class="stat-ic">' . icon($ic) . '</div><div><div class="stat-label">' . e($label) . '</div><div class="stat-value">' . e($value) . '</div></div></' . ($href ? 'a' : 'div') . '>';
};
?>
<div class="grid grid-6 mb">
  <?php
  if (isset($d['customers'])) $card('Active customers', number_format($d['customers']), 'users', 'blue', url('customers'));
  if (isset($d['samples_month'])) $card('Samples placed this month', number_format($d['samples_month']), 'clipboard', 'purple', url('assigned-samples'));
  if (isset($d['open_sheets'])) $card('Open order sheets', number_format($d['open_sheets']), 'layers', 'amber', url('order-sheets'));
  if (isset($d['routes_out_today'])) $card('Routes out today', number_format($d['routes_out_today']), 'truck', 'green', url('order-sheets', ['f_status' => 'stock_out_processed']));
  if (isset($d['low_stock'])) $card('Low stock items', number_format($d['low_stock']), 'alert', 'red', url('stock', ['low' => 1]));
  if (isset($d['damaged_value'])) $card('Damaged stock value', money($d['damaged_value']), 'package', 'gray', url('stock', ['damaged' => 1]));
  ?>
</div>
<?php if (isset($d['payables'])): ?>
<div class="grid grid-4 mb">
  <?php $card('Supplier payables', money($d['payables']), 'dollar', 'red', url('reports/view', ['k' => 'supplier_ageing']));
  $card('Supplier invoices due in 7 days', money($d['due_week']), 'alert', 'amber', url('reports/view', ['k' => 'supplier_ageing']));
  $card('GRNs this month', number_format($d['grns_month']), 'package', 'blue', url('grn'));
  if (isset($d['stock_value'])) $card('Stock value (good, at cost)', money($d['stock_value']), 'database', 'green', url('stock')); ?>
</div>
<?php endif; ?>

<div class="grid grid-3">
  <?php if (isset($d['sheets_by_status'])): $statuses = ['pending', 'processed', 'stock_out_processed', 'unloaded', 'completed']; $by = array_column($d['sheets_by_status'], 'n', 'status'); $mx = max(1, ...array_values($by ?: [0])); ?>
  <div class="card"><div class="card-head"><h3>Order sheets by status</h3><span class="muted small">last 3 months</span></div><div class="card-body bars">
    <?php foreach ($statuses as $s): $n = (int)($by[$s] ?? 0); ?>
      <div class="bar-row"><span><?= status_badge($s) ?></span><div class="bar-track"><div class="bar-fill" style="width:<?= round($n / $mx * 100) ?>%"></div></div><span class="num"><?= $n ?></span></div>
    <?php endforeach; ?>
  </div></div>
  <?php endif; ?>
  <?php if (isset($d['samples_by_status'])): $mx = max(1, ...array_map(fn($r) => (int)$r['n'], $d['samples_by_status'] ?: [['n' => 0]])); ?>
  <div class="card"><div class="card-head"><h3>Samples by status</h3><a class="small" href="<?= e(url('assigned-samples')) ?>" style="margin-left:auto">Open</a></div><div class="card-body bars">
    <?php if (!$d['samples_by_status']): ?><div class="muted">No samples placed yet.</div><?php endif; ?>
    <?php foreach ($d['samples_by_status'] as $r): ?>
      <div class="bar-row"><span class="nowrap" style="overflow:hidden;text-overflow:ellipsis"><?= e($r['status']) ?></span><div class="bar-track"><div class="bar-fill" style="width:<?= round($r['n'] / $mx * 100) ?>%;background:var(--brand)"></div></div><span class="num"><?= (int)$r['n'] ?></span></div>
    <?php endforeach; ?>
  </div></div>
  <?php endif; ?>
  <?php if (isset($d['top_suppliers'])): ?>
  <div class="card"><div class="card-head"><h3>Top suppliers</h3><span class="muted small">by purchase value, 12 months</span></div>
    <table class="tbl"><tbody>
      <?php if (!$d['top_suppliers']) partial('empty', ['cols' => 2, 'text' => 'No posted GRNs yet.']); ?>
      <?php foreach ($d['top_suppliers'] as $s): ?><tr><td><?= e($s['supplier_name']) ?></td><td class="num"><?= money($s['v']) ?></td></tr><?php endforeach; ?>
    </tbody></table></div>
  <?php endif; ?>
</div>

<?php if (isset($d['movements'])): ?>
<div class="card"><div class="card-head"><h3>Latest stock movements</h3><a class="small" style="margin-left:auto" href="<?= e(url('movements')) ?>">View all</a></div>
  <div class="table-wrap"><table class="tbl"><thead><tr><th>Time</th><th>Item</th><th>Batch</th><th>Place</th><th>Movement</th><th>Reference</th><th class="num">In</th><th class="num">Out</th><th class="num">Balance</th></tr></thead><tbody>
    <?php if (!$d['movements']) partial('empty', ['cols' => 9, 'text' => 'No stock movements yet. Post a GRN or enter opening stock to begin.']); ?>
    <?php foreach ($d['movements'] as $m): ?>
      <tr><td class="nowrap"><?= e(fdate($m['moved_at'], 'd M H:i')) ?></td><td><?= e($m['item_code']) ?> <span class="muted"><?= e($m['item_name']) ?></span></td><td><?= e($m['batch_no']) ?></td><td><?= e($m['place']) ?></td><td><?= e(str_replace('_', ' ', $m['movement_type'])) ?><?= $m['condition_status'] === 'damaged' ? ' <span class="badge badge-red">damaged</span>' : '' ?></td><td><?= e($m['reference_no']) ?></td>
        <td class="num text-green"><?= $m['qty_in'] ? qty($m['qty_in']) : '' ?></td><td class="num text-red"><?= $m['qty_out'] ? qty($m['qty_out']) : '' ?></td><td class="num"><?= qty($m['item_balance_after']) ?></td></tr>
    <?php endforeach; ?>
  </tbody></table></div></div>
<?php endif; ?>
