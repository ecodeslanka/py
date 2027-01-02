<?php
$tab = $action === 'index' ? 'sales' : $action;
$tabs = ['sales' => 'Invoice report', 'profit' => 'Profit report', 'payments' => 'Payments', 'outstanding' => 'Outstanding', 'stock' => 'Stock value', 'batches' => 'Stock batches (FIFO)', 'low' => 'Low stock / Re-order'];
if (!can('reports', 'profit')) unset($tabs['profit'], $tabs['stock'], $tabs['batches']);
if (!isset($tabs[$tab])) redirect('reports');
$from = get('from', date('Y-m-01'));
$to = get('to', date('Y-m-d'));
$csv = get('export') === 'csv';

function csv_out(string $name, array $head, array $rows): never
{
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $name . '-' . date('Ymd') . '.csv"');
    $o = fopen('php://output', 'w');
    fwrite($o, "\xEF\xBB\xBF");
    fputcsv($o, $head);
    foreach ($rows as $r) fputcsv($o, $r);
    exit;
}

$data = [];
if ($tab === 'sales') {
    $data = rows("SELECT i.*, c.name cname, c.mobile cmobile, u.username FROM invoices i LEFT JOIN customers c ON c.id=i.customer_id LEFT JOIN users u ON u.id=i.created_by
        WHERE i.doc_type=? AND i.doc_date BETWEEN ? AND ? ORDER BY i.doc_date, i.id", [get('type', 'invoice') === 'quotation' ? 'quotation' : 'invoice', $from, $to]);
    if ($csv) csv_out('invoice-report', ['No', 'Date', 'Customer', 'Mobile', 'Sub total', 'Discounts', 'Total', 'Paid', 'Balance', 'User'],
        array_map(fn($r) => [$r['doc_no'], $r['doc_date'], $r['cname'], $r['cmobile'], $r['subtotal'], $r['line_discount'] + $r['discount_amount'], $r['total'], $r['paid'], $r['balance'], $r['username']], $data));
}
if ($tab === 'profit') {
    $by = get('by', 'invoice');
    if ($by === 'item') {
        $data = rows("SELECT COALESCE(ii.item_code,'') code, ii.name, SUM(ii.qty) qty,
            SUM(ii.line_total * (1 - IF(i.subtotal - i.line_discount > 0, i.discount_amount / (i.subtotal - i.line_discount), 0))) revenue,
            SUM(ii.qty * ii.cost_price) cost
            FROM invoice_items ii JOIN invoices i ON i.id=ii.invoice_id WHERE i.doc_type='invoice' AND i.doc_date BETWEEN ? AND ?
            GROUP BY COALESCE(ii.item_id, CONCAT('c', ii.name)), ii.item_code, ii.name ORDER BY revenue DESC", [$from, $to]);
    } else {
        $data = rows("SELECT i.id, i.doc_no, i.doc_date, c.name cname, i.total revenue, (SELECT COALESCE(SUM(qty*cost_price),0) FROM invoice_items WHERE invoice_id=i.id) cost
            FROM invoices i LEFT JOIN customers c ON c.id=i.customer_id WHERE i.doc_type='invoice' AND i.doc_date BETWEEN ? AND ? ORDER BY i.doc_date, i.id", [$from, $to]);
    }
    if ($csv) csv_out('profit-report', $by === 'item' ? ['Code', 'Item', 'Qty', 'Revenue', 'Cost', 'Profit'] : ['Invoice', 'Date', 'Customer', 'Revenue', 'Cost', 'Profit'],
        array_map(fn($r) => $by === 'item' ? [$r['code'], $r['name'], $r['qty'], round($r['revenue'], 2), $r['cost'], round($r['revenue'] - $r['cost'], 2)] : [$r['doc_no'], $r['doc_date'], $r['cname'], $r['revenue'], $r['cost'], $r['revenue'] - $r['cost']], $data));
}
if ($tab === 'payments') {
    $data = rows("SELECT p.*, i.doc_no, i.id inv_id, c.name cname FROM invoice_payments p JOIN invoices i ON i.id=p.invoice_id LEFT JOIN customers c ON c.id=i.customer_id
        WHERE COALESCE(p.paid_date, i.doc_date) BETWEEN ? AND ? ORDER BY COALESCE(p.paid_date, i.doc_date), p.id", [$from, $to]);
    if ($csv) csv_out('payments', ['Date', 'Invoice', 'Customer', 'Method', 'Reference', 'Cheque date', 'Remark', 'Amount'],
        array_map(fn($r) => [$r['paid_date'], $r['doc_no'], $r['cname'], $r['method'], $r['reference'], $r['cheque_date'], $r['remark'], $r['amount']], $data));
}
if ($tab === 'outstanding') {
    $data = rows("SELECT i.*, c.name cname, c.mobile cmobile, DATEDIFF(CURDATE(), i.doc_date) age FROM invoices i LEFT JOIN customers c ON c.id=i.customer_id WHERE i.doc_type='invoice' AND i.balance > 0.001 ORDER BY i.doc_date");
    if ($csv) csv_out('outstanding', ['Invoice', 'Date', 'Customer', 'Mobile', 'Total', 'Paid', 'Balance', 'Days'], array_map(fn($r) => [$r['doc_no'], $r['doc_date'], $r['cname'], $r['cmobile'], $r['total'], $r['paid'], $r['balance'], $r['age']], $data));
}
if ($tab === 'stock') {
    $data = rows("SELECT i.*, (SELECT COALESCE(SUM(b.qty_left*b.unit_cost),0) FROM stock_batches b WHERE b.item_id=i.id AND b.qty_left>0) fifo, (SELECT COUNT(*) FROM stock_batches b WHERE b.item_id=i.id AND b.qty_left>0) nb FROM items i WHERE i.is_active=1 AND i.is_service=0 ORDER BY i.name");
    foreach ($data as &$r) { $r['price_now'] = fifo_price_of($r); $r['avg'] = $r['stock_qty'] > 0 ? $r['fifo'] / $r['stock_qty'] : (float)$r['cost_price']; } unset($r);
    if ($csv) csv_out('stock', ['Code', 'Item', 'Qty', 'Batches', 'Avg FIFO cost', 'Selling', 'Cost value (FIFO)', 'Sales value'], array_map(fn($r) => [$r['item_code'], $r['name'], $r['stock_qty'], $r['nb'], round($r['avg'], 2), $r['price_now'], $r['fifo'], max(0, $r['stock_qty']) * $r['price_now']], $data));
}
if ($tab === 'batches') {
    $bq = get('q');
    $bw = $bq !== '' ? ' AND (i.name LIKE ? OR i.item_code LIKE ? OR b.batch_no LIKE ?)' : '';
    $data = rows("SELECT b.*, i.name, i.item_code, i.selling_price, g.grn_no, s.name sname, DATEDIFF(CURDATE(), b.received_date) age FROM stock_batches b JOIN items i ON i.id=b.item_id
        LEFT JOIN grns g ON g.id=b.grn_id LEFT JOIN suppliers s ON s.id=g.supplier_id WHERE b.qty_left>0$bw ORDER BY i.name, b.received_date, b.id", $bq !== '' ? ["%$bq%", "%$bq%", "%$bq%"] : []);
    if ($csv) csv_out('stock-batches', ['Batch', 'Code', 'Item', 'Received', 'Age (days)', 'Source', 'Supplier', 'Unit cost', 'Sell price', 'Qty in', 'Qty left', 'Value'], array_map(fn($r) => [$r['batch_no'], $r['item_code'], $r['name'], $r['received_date'], $r['age'], $r['grn_no'] ?: (BATCH_SOURCES[$r['source']] ?? $r['source']), $r['sname'], $r['unit_cost'], $r['sell_price'] ?? $r['selling_price'], $r['qty_in'], $r['qty_left'], $r['qty_left'] * $r['unit_cost']], $data));
}
if ($tab === 'low') {
    $lf = get('t'); // '' all, 'spare' spare-part types only
    $data = rows("SELECT i.*, t.name tname, t.is_spare, u.short_name ushort, COALESCE(i.reorder_level, " . low_stock_default() . ") lvl,
        (SELECT COALESCE(SUM(ii.qty),0) FROM invoice_items ii JOIN invoices x ON x.id=ii.invoice_id WHERE ii.item_id=i.id AND x.doc_type='invoice' AND x.doc_date >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)) sold30,
        (SELECT s.name FROM grn_items gi JOIN grns g ON g.id=gi.grn_id LEFT JOIN suppliers s ON s.id=g.supplier_id WHERE gi.item_id=i.id ORDER BY g.grn_date DESC, g.id DESC LIMIT 1) last_supplier
        FROM items i LEFT JOIN item_types t ON t.id=i.type_id LEFT JOIN units u ON u.id=i.unit_id
        WHERE " . low_stock_where('i') . ($lf === 'spare' ? ' AND t.is_spare=1' : '') . " ORDER BY i.stock_qty > 0, i.name");
    // suggested order: back up to twice the alert qty (at least the last 30 days' sales)
    foreach ($data as &$r) { $r['suggest'] = max(1, max(2 * (float)$r['lvl'], (float)$r['sold30']) - max(0, (float)$r['stock_qty'])); } unset($r);
    if ($csv) csv_out('reorder', ['Code', 'Item', 'Type', 'Unit', 'In stock', 'Alert qty', 'Sold 30 days', 'Suggested order', 'Unit cost', 'Order value', 'Last supplier'],
        array_map(fn($r) => [$r['item_code'], $r['name'], $r['tname'], $r['ushort'], $r['stock_qty'], $r['lvl'], $r['sold30'], $r['suggest'], $r['cost_price'], $r['suggest'] * $r['cost_price'], $r['last_supplier']], $data));
}
$qs = fn(array $x) => '?' . http_build_query(array_merge(['from' => $from, 'to' => $to, 'by' => get('by'), 'type' => get('type')], $x));
layout_start('Reports', 'reports');
?>
<div class="tabs"><?php foreach ($tabs as $k => $v): ?><a href="<?= e(url('reports/' . $k) . $qs([])) ?>" class="<?= $tab === $k ? 'on' : '' ?>"><?= $v ?></a><?php endforeach; ?></div>

<?php if (!in_array($tab, ['outstanding', 'stock', 'low', 'batches'], true)): ?>
<form class="card"><div class="card-b filters">
  <div class="field"><label>From</label><input type="date" name="from" value="<?= e($from) ?>"></div>
  <div class="field"><label>To</label><input type="date" name="to" value="<?= e($to) ?>"></div>
  <?php if ($tab === 'sales'): ?><div class="field"><label>Type</label><select name="type"><option value="invoice">Invoices</option><option value="quotation" <?= get('type') === 'quotation' ? 'selected' : '' ?>>Quotations</option></select></div><?php endif; ?>
  <?php if ($tab === 'profit'): ?><div class="field"><label>Group by</label><select name="by"><option value="invoice">Invoice</option><option value="item" <?= get('by') === 'item' ? 'selected' : '' ?>>Item</option></select></div><?php endif; ?>
  <button class="btn primary">Show</button>
  <div class="btns" style="flex-basis:100%"><?php foreach (['Today' => [date('Y-m-d'), date('Y-m-d')], 'This month' => [date('Y-m-01'), date('Y-m-d')], 'Last month' => [date('Y-m-01', strtotime('first day of last month')), date('Y-m-t', strtotime('last day of last month'))], 'This year' => [date('Y-01-01'), date('Y-m-d')]] as $l => [$a, $b]): ?>
    <a class="btn sm ghost" href="<?= e($qs(['from' => $a, 'to' => $b])) ?>"><?= $l ?></a><?php endforeach; ?></div>
</div></form>
<?php endif; ?>

<?php if ($tab === 'sales'):
  $t = ['sub' => 0, 'disc' => 0, 'total' => 0, 'paid' => 0, 'bal' => 0];
  foreach ($data as $r) { $t['sub'] += $r['subtotal']; $t['disc'] += $r['line_discount'] + $r['discount_amount']; $t['total'] += $r['total']; $t['paid'] += $r['paid']; $t['bal'] += $r['balance']; } ?>
  <div class="stats">
    <div class="stat blue"><div class="k">Count</div><div class="v"><?= count($data) ?></div></div>
    <div class="stat"><div class="k">Total</div><div class="v"><?= money($t['total']) ?></div><div class="s">Discounts <?= money($t['disc']) ?></div></div>
    <div class="stat green"><div class="k">Paid</div><div class="v"><?= money($t['paid']) ?></div></div>
    <div class="stat red"><div class="k">Balance</div><div class="v"><?= money($t['bal']) ?></div></div>
  </div>
  <div class="card"><div class="card-h"><h2><?= fdate($from) ?> – <?= fdate($to) ?></h2><a class="btn sm" href="<?= e($qs(['export' => 'csv'])) ?>">Export CSV</a></div>
    <table class="tbl cards"><thead><tr><th>No</th><th>Date</th><th>Customer</th><th class="num">Sub total</th><th class="num">Discount</th><th class="num">Total</th><th class="num">Paid</th><th class="num">Balance</th></tr></thead>
    <tbody><?php foreach ($data as $r): ?><tr><td class="t-main"><a href="<?= e(url('invoices/view/' . $r['id'])) ?>"><b><?= e($r['doc_no']) ?></b></a></td><td data-l="Date"><?= fdate($r['doc_date']) ?></td><td data-l="Customer"><?= e($r['cname'] ?: 'Walk-in') ?></td>
      <td data-l="Sub total" class="num"><?= money($r['subtotal'], false) ?></td><td data-l="Discount" class="num"><?= money($r['line_discount'] + $r['discount_amount'], false) ?></td><td data-l="Total" class="num b"><?= money($r['total'], false) ?></td><td data-l="Paid" class="num"><?= money($r['paid'], false) ?></td><td data-l="Balance" class="num"><?= money($r['balance'], false) ?></td></tr><?php endforeach; ?></tbody>
    <?php if ($data): ?><tfoot><tr><td data-l="Totals">Totals</td><td></td><td></td><td data-l="Sub total" class="num"><?= money($t['sub'], false) ?></td><td data-l="Discount" class="num"><?= money($t['disc'], false) ?></td><td data-l="Total" class="num"><?= money($t['total'], false) ?></td><td data-l="Paid" class="num"><?= money($t['paid'], false) ?></td><td data-l="Balance" class="num"><?= money($t['bal'], false) ?></td></tr></tfoot><?php endif; ?>
    </table><?= $data ? '' : '<div class="empty">No records in this period.</div>' ?></div>

<?php elseif ($tab === 'profit'):
  $rev = array_sum(array_column($data, 'revenue')); $cost = array_sum(array_column($data, 'cost')); $by = get('by', 'invoice'); ?>
  <div class="stats">
    <div class="stat blue"><div class="k">Revenue</div><div class="v"><?= money($rev) ?></div></div>
    <div class="stat"><div class="k">Cost</div><div class="v"><?= money($cost) ?></div></div>
    <div class="stat green"><div class="k">Gross profit</div><div class="v"><?= money($rev - $cost) ?></div></div>
    <div class="stat amber"><div class="k">Margin</div><div class="v"><?= $rev > 0 ? number_format(($rev - $cost) / $rev * 100, 1) : '0.0' ?>%</div></div>
  </div>
  <div class="card"><div class="card-h"><h2>Profit by <?= $by ?></h2><a class="btn sm" href="<?= e($qs(['export' => 'csv'])) ?>">Export CSV</a></div>
    <table class="tbl cards"><thead><tr><?= $by === 'item' ? '<th>Item</th><th class="num">Qty</th>' : '<th>Invoice</th><th>Customer</th>' ?><th class="num">Revenue</th><th class="num">Cost</th><th class="num">Profit</th><th class="num">Margin</th></tr></thead>
    <tbody><?php foreach ($data as $r): $pr = $r['revenue'] - $r['cost']; ?><tr>
      <?php if ($by === 'item'): ?><td class="t-main"><b><?= e($r['name']) ?></b><small><?= e($r['code']) ?></small></td><td data-l="Qty" class="num"><?= (float)$r['qty'] ?></td>
      <?php else: ?><td class="t-main"><a href="<?= e(url('invoices/view/' . $r['id'])) ?>"><b><?= e($r['doc_no']) ?></b></a><small><?= fdate($r['doc_date']) ?></small></td><td data-l="Customer"><?= e($r['cname'] ?: 'Walk-in') ?></td><?php endif; ?>
      <td data-l="Revenue" class="num"><?= money($r['revenue'], false) ?></td><td data-l="Cost" class="num"><?= money($r['cost'], false) ?></td><td data-l="Profit" class="num b <?= $pr < 0 ? 'text-red' : 'text-green' ?>"><?= money($pr, false) ?></td><td data-l="Margin" class="num"><?= $r['revenue'] > 0 ? number_format($pr / $r['revenue'] * 100, 1) . '%' : '-' ?></td></tr><?php endforeach; ?></tbody>
    </table><?= $data ? '' : '<div class="empty">No sales in this period.</div>' ?></div>

<?php elseif ($tab === 'payments'):
  $byM = []; foreach ($data as $r) $byM[$r['method']] = ($byM[$r['method']] ?? 0) + $r['amount'];
  $names = PAY_METHODS; $ded = $byM['deduction'] ?? 0; unset($byM['deduction']); ?>
  <div class="stats"><?php foreach ($names as $k => $v): ?><div class="stat"><div class="k"><?= $v ?></div><div class="v"><?= money($byM[$k] ?? 0) ?></div></div><?php endforeach; ?><?php if ($ded > 0): ?><div class="stat amber"><div class="k">Deductions (not cash)</div><div class="v"><?= money($ded) ?></div></div><?php endif; ?></div>
  <div class="card"><div class="card-h"><h2>Payments received · <?= money(array_sum($byM)) ?></h2><a class="btn sm" href="<?= e($qs(['export' => 'csv'])) ?>">Export CSV</a></div>
    <table class="tbl cards"><thead><tr><th>Invoice</th><th>Date</th><th>Customer</th><th>Method</th><th>Reference</th><th class="num">Amount</th></tr></thead>
    <tbody><?php foreach ($data as $r): ?><tr><td class="t-main"><a href="<?= e(url('invoices/view/' . $r['inv_id'])) ?>"><b><?= e($r['doc_no']) ?></b></a></td><td data-l="Date"><?= fdate($r['paid_date']) ?></td><td data-l="Customer"><?= e($r['cname']) ?></td><td data-l="Method"><?= e(PAY_LABELS[$r['method']] ?? $r['method']) ?></td>
      <td data-l="Reference"><?= e($r['reference']) ?><?= $r['cheque_date'] ? ' <small>(' . fdate($r['cheque_date']) . ')</small>' : '' ?><?= $r['remark'] ? '<br><small>' . e($r['remark']) . '</small>' : '' ?></td><td data-l="Amount" class="num b"><?= money($r['amount'], false) ?></td></tr><?php endforeach; ?></tbody>
    </table><?= $data ? '' : '<div class="empty">No payments in this period.</div>' ?></div>

<?php elseif ($tab === 'outstanding'): ?>
  <div class="card"><div class="card-h"><h2>Outstanding balance · <?= money(array_sum(array_column($data, 'balance'))) ?></h2><a class="btn sm" href="<?= e($qs(['export' => 'csv'])) ?>">Export CSV</a></div>
    <table class="tbl cards"><thead><tr><th>Invoice</th><th>Customer</th><th class="num">Total</th><th class="num">Paid</th><th class="num">Balance</th><th class="num">Days</th></tr></thead>
    <tbody><?php foreach ($data as $r): ?><tr><td class="t-main"><a href="<?= e(url('invoices/view/' . $r['id'])) ?>"><b><?= e($r['doc_no']) ?></b></a><small><?= fdate($r['doc_date']) ?></small></td><td data-l="Customer"><?= e($r['cname'] ?: 'Walk-in') ?> <small><?= e($r['cmobile']) ?></small></td>
      <td data-l="Total" class="num"><?= money($r['total'], false) ?></td><td data-l="Paid" class="num"><?= money($r['paid'], false) ?></td><td data-l="Balance" class="num b text-red"><?= money($r['balance'], false) ?></td><td data-l="Days" class="num"><?= (int)$r['age'] ?></td></tr><?php endforeach; ?></tbody>
    </table><?= $data ? '' : '<div class="empty">No outstanding invoices. 🎉</div>' ?></div>

<?php elseif ($tab === 'batches'):
  $bv = array_sum(array_map(fn($r) => $r['qty_left'] * $r['unit_cost'], $data)); $old = count(array_filter($data, fn($r) => $r['age'] > 180)); ?>
  <div class="stats"><div class="stat"><div class="k">Open batches</div><div class="v"><?= count($data) ?></div></div><div class="stat blue"><div class="k">Stock value (FIFO)</div><div class="v"><?= money($bv) ?></div></div><div class="stat amber"><div class="k">Older than 180 days</div><div class="v"><?= $old ?></div></div><div class="stat"><div class="k">Items with stock</div><div class="v"><?= count(array_unique(array_column($data, 'item_id'))) ?></div></div></div>
  <div class="card"><div class="card-h"><h2>Stock on hand by batch — oldest sells first</h2><a class="btn sm" href="<?= e($qs(['export' => 'csv'])) ?>">Export CSV</a></div>
    <form class="filters card-b"><div class="field grow"><label>Search</label><input type="search" name="q" value="<?= e(get('q')) ?>" placeholder="Item, code or batch no"></div><button class="btn"><?= icon('search', 16) ?> Search</button></form>
    <table class="tbl cards"><thead><tr><th>Item / batch</th><th>Received</th><th>Source</th><th class="num">Cost</th><th class="num">Sell price</th><th class="num">Left / in</th><th class="num">Value</th></tr></thead>
    <tbody><?php $prev = null; foreach ($data as $r): $isNext = $prev !== $r['item_id']; $prev = $r['item_id']; ?><tr>
      <td class="t-main"><a href="<?= e(url('items/view/' . $r['item_id'])) ?>"><b><?= e($r['name']) ?></b></a><small><?= e($r['batch_no']) ?> · <?= e($r['item_code']) ?><?= $isNext ? ' · <span class="text-green b">next to sell</span>' : '' ?></small></td>
      <td data-l="Received"><?= fdate($r['received_date']) ?><br><small class="<?= $r['age'] > 180 ? 'text-amber b' : '' ?>"><?= (int)$r['age'] ?> days</small></td>
      <td data-l="Source"><?= $r['grn_no'] ? '<a href="' . e(url('grn/view/' . $r['grn_id'])) . '">' . e($r['grn_no']) . '</a><br><small>' . e((string)$r['sname']) . '</small>' : e(BATCH_SOURCES[$r['source']] ?? ucfirst($r['source'])) ?></td>
      <td data-l="Cost" class="num b"><?= money($r['unit_cost'], false) ?></td>
      <td data-l="Sell price" class="num"><?= money($r['sell_price'] ?? $r['selling_price'], false) ?></td>
      <td data-l="Left / in" class="num"><b><?= (float)$r['qty_left'] ?></b> / <?= (float)$r['qty_in'] ?></td>
      <td data-l="Value" class="num"><?= money($r['qty_left'] * $r['unit_cost'], false) ?></td></tr><?php endforeach; ?></tbody>
    </table><?= $data ? '' : '<div class="empty">No stock on hand.</div>' ?></div>

<?php elseif ($tab === 'stock'):
  $cv = 0; $sv = 0; foreach ($data as $r) { $cv += $r['fifo']; $sv += max(0, $r['stock_qty']) * $r['price_now']; } ?>
  <div class="stats"><div class="stat"><div class="k">Items</div><div class="v"><?= count($data) ?></div></div><div class="stat blue"><div class="k">Stock at cost</div><div class="v"><?= money($cv) ?></div></div><div class="stat green"><div class="k">Stock at selling</div><div class="v"><?= money($sv) ?></div></div><div class="stat amber"><div class="k">Potential profit</div><div class="v"><?= money($sv - $cv) ?></div></div></div>
  <div class="card"><div class="card-h"><h2>Stock valuation (FIFO)</h2><a class="btn sm ghost" href="<?= e(url('reports/batches')) ?>">By batch</a><a class="btn sm" href="<?= e($qs(['export' => 'csv'])) ?>">Export CSV</a></div>
    <table class="tbl cards"><thead><tr><th>Item</th><th class="num">Qty</th><th class="num">Avg cost</th><th class="num">Selling</th><th class="num">Cost value</th><th class="num">Sales value</th></tr></thead>
    <tbody><?php foreach ($data as $r): ?><tr><td class="t-main"><a href="<?= e(url('items/view/' . $r['id'])) ?>"><b><?= e($r['name']) ?></b></a><small><?= e($r['item_code']) ?> · <?= (int)$r['nb'] ?> batch(es)</small></td><td data-l="Qty" class="num"><?= (float)$r['stock_qty'] ?></td><td data-l="Avg cost" class="num"><?= money($r['avg'], false) ?></td><td data-l="Selling" class="num"><?= money($r['price_now'], false) ?></td><td data-l="Cost value" class="num"><?= money($r['fifo'], false) ?></td><td data-l="Sales value" class="num"><?= money(max(0, $r['stock_qty']) * $r['price_now'], false) ?></td></tr><?php endforeach; ?></tbody>
    </table></div>

<?php elseif ($tab === 'low'):
  $out = count(array_filter($data, fn($r) => $r['stock_qty'] <= 0)); $ov = 0; foreach ($data as $r) $ov += $r['suggest'] * $r['cost_price']; ?>
  <div class="chips" style="margin-bottom:10px"><a href="<?= e(url('reports/low')) ?>" class="<?= get('t') !== 'spare' ? 'on' : '' ?>">All items</a><a href="<?= e(url('reports/low?t=spare')) ?>" class="<?= get('t') === 'spare' ? 'on' : '' ?>">Spare parts only</a></div>
  <div class="stats"><div class="stat amber"><div class="k"><?= icon('alert', 16) ?> Low stock</div><div class="v"><?= count($data) ?></div><div class="s">at or below alert qty</div></div><div class="stat red"><div class="k">Out of stock</div><div class="v"><?= $out ?></div></div><?php if (is_admin()): ?><div class="stat blue"><div class="k">Suggested order value</div><div class="v"><?= money($ov) ?></div><div class="s">at last cost price</div></div><?php endif; ?></div>
  <div class="card"><div class="card-h"><h2>Re-order list</h2><a class="btn sm" href="<?= e(url('reports/low') . '?' . http_build_query(['t' => get('t'), 'export' => 'csv'])) ?>">Export CSV</a> <a class="btn sm primary" href="<?= e(url('grn/new')) ?>"><?= icon('inbox', 14) ?> New GRN</a></div>
    <table class="tbl cards"><thead><tr><th>Item</th><th>Type</th><th class="num">In stock</th><th class="num">Alert qty</th><th class="num">Sold 30d</th><th class="num">Suggested order</th><th>Last supplier</th></tr></thead>
    <tbody><?php foreach ($data as $r): ?><tr><td class="t-main"><a href="<?= e(url('items/view/' . $r['id'] . ($r['is_spare'] ? '?from=spare' : ''))) ?>"><b><?= e($r['name']) ?></b></a><small><?= e($r['item_code']) ?></small></td><td data-l="Type"><small><?= e($r['tname'] ?: '-') ?></small></td><td data-l="In stock" class="num"><?= stock_badge($r) ?></td><td data-l="Alert qty" class="num"><?= e(qty_unit($r['lvl'], $r['ushort'])) ?></td><td data-l="Sold 30d" class="num"><?= (float)$r['sold30'] ?: '-' ?></td><td data-l="Suggested" class="num b"><?= e(qty_unit($r['suggest'], $r['ushort'])) ?></td><td data-l="Last supplier"><small><?= e($r['last_supplier'] ?: '-') ?></small></td></tr><?php endforeach; ?></tbody>
    </table><?= $data ? '' : '<div class="empty">All stock is above the alert qty. 👍</div>' ?></div>
<?php endif; ?>
<?php layout_end('reports');
