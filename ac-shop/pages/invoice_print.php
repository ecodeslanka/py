<?php
/**
 * Invoice / quotation print — A4 (Modern · Classic · Compact) or an 80 / 58 mm receipt.
 * The size and style come from ?size= / ?style= (toolbar) or Shop Settings → Printing.
 * @var array $inv  (from load_invoice / load_invoice_public)   $public (bool) for the customer link
 */
$isInv = $inv['doc_type'] === 'invoice';
$size = print_req_size();
$style = print_req_style($inv['doc_type']);
$isPublic = ($public ?? false) === true;   // customer link (/b/...) — no way back into the system
$tb = [
    'back' => $isPublic ? null : url('invoices/view/' . $inv['id']),
    'public' => $isPublic,
    'styles' => array_keys(PRINT_STYLES), 'style' => $style,
];

if ($size === 'a4' && $style === 'classic') {
    require __DIR__ . '/invoice_print_classic.php';
    exit;
}

$cur = setting('currency', 'Rs.');
$m = fn($v) => money($v, false);
$svcs = rows("SELECT * FROM service_schedules WHERE invoice_id=? ORDER BY due_date", [$inv['id']]);
$title = doc_kind_title($inv['doc_type'], $inv['doc_kind'] ?? null);
$short = $isInv ? 'Invoice' : (stripos($title, 'estimate') !== false ? 'Estimate' : 'Quotation');

$rows = [];
$anyDisc = false;
foreach ($inv['lines'] as $l) {
    $sub = []; $sub80 = [];
    if ($l['description']) { $sub[] = nl2br(e($l['description'])); $sub80[] = $l['description']; }
    if ($l['item_code'] && setting('print_item_code', '0') === '1') $sub[] = 'Code: ' . e($l['item_code']);
    if ($l['serial_nos']) { $sub[] = 'Serial No: <b>' . e($l['serial_nos']) . '</b>'; $sub80[] = 'S/N: ' . $l['serial_nos']; }
    foreach ($l['warranties'] as $w) {
        $t = $w['name'] . ' (' . period_text((int)$w['period_count'], $w['period_unit']) . ')';
        $sub[] = 'Warranty: ' . e($t) . ($isInv && $w['expiry_date'] ? ' — until <b>' . fdate($w['expiry_date']) . '</b>' : '');
        $sub80[] = 'Warranty: ' . $t . ($isInv && $w['expiry_date'] ? ' to ' . fdate($w['expiry_date']) : '');
    }
    if ($l['service_plan']) $sub[] = 'Service: ' . e(plan_text(plan_decode($l['service_plan'])));
    if ($l['discount_amount'] > 0) $anyDisc = true;
    $rows[] = [$l['name'], $sub, print_qty((float)$l['qty'], $l['unit'] ?? null), $m($l['unit_price']),
        $l['discount_amount'] > 0 ? $m($l['discount_amount']) . ($l['discount_type'] === 'percent' ? ' (' . (float)$l['discount_value'] . '%)' : '') : '', $m($l['line_total']), $sub80];
}

$totals = [];
if ($inv['line_discount'] > 0 || $inv['discount_amount'] > 0) {
    $totals[] = ['Sub total', $m($inv['subtotal'])];
    if ($inv['line_discount'] > 0) $totals[] = ['Item discounts', '-' . $m($inv['line_discount'])];
    if ($inv['discount_amount'] > 0) $totals[] = ['Discount' . ($inv['discount_type'] === 'percent' ? ' (' . (float)$inv['discount_value'] . '%)' : ''), '-' . $m($inv['discount_amount'])];
}
$after = $isInv ? [['Paid', $m($inv['paid'])], ['Balance', $m($inv['balance']), true]] : [];

$terms = trim((string)($inv['doc_terms'] ?? ''));
if ($terms === '' && !$isInv) $terms = trim(setting('invoice_terms'));
$terms = array_values(array_filter(array_map('trim', explode("\n", $terms))));

$meta = [];
$validTo = null;
if (!$isInv && !empty($inv['valid_days'])) { $meta[] = ['Valid for', (int)$inv['valid_days'] . ' days']; $validTo = date('Y-m-d', strtotime($inv['doc_date'] . ' +' . (int)$inv['valid_days'] . ' days')); }
if ($isInv && !empty($inv['installation_date']) && $inv['installation_date'] !== $inv['doc_date']) $meta[] = ['Installed', fdate($inv['installation_date'])];

$status = $inv['balance'] <= 0.001 ? ['paid', 'PAID'] : ($inv['paid'] > 0 ? ['part', 'PARTLY PAID'] : ['unpaid', 'UNPAID']);
$d = [
    'title' => $title, 'num_label' => $short . ' number', 'no' => $inv['doc_no'], 'date' => date('d/m/Y', strtotime($inv['doc_date'])),
    'meta' => $meta,
    'party' => [$isInv ? 'Bill to' : 'Prepared for', $inv['cname'] ?: 'Walk-in Customer', [$inv['caddress'] ?? '', $inv['cmobile'] ?? '']],
    'party2' => $isInv ? ['Payment status', $inv['balance'] > 0.001 ? 'Balance ' . money($inv['balance']) : 'Fully paid', [], $status] : null,
    'party2_80' => $isInv ? [['Status', $status[1]]] : [],
    'rows' => $rows, 'disc' => $anyDisc,
    'totals' => $totals, 'grand' => ['Total', ($size === 'a4' ? $cur . ' ' : '') . $m($inv['total'])], 'after' => $after,
    'terms' => $terms,
    'note' => $validTo ? 'This ' . strtolower($short) . ' is valid until <b>' . fdate($validTo) . '</b>.' : '',
    'note80' => $validTo ? 'Valid until ' . fdate($validTo) : '',
    'sign_right' => $isInv ? 'Customer signature' : null,
    'sections' => [], 'r80' => [],
];
if (!empty($inv['notes'])) array_unshift($d['sections'], ['Notes', '<div style="font-size:13px;line-height:1.55">' . nl2br(e($inv['notes'])) . '</div>']);

if ($isInv && $inv['payments']) {
    $d['sections'][] = ['Payments', print_mini(['Date', 'Method', 'Reference', 'Amount'], array_map(fn($p) => [fdate($p['paid_date']), e(PAY_LABELS[$p['method']] ?? $p['method']), e(trim($p['reference'] . ($p['cheque_date'] ? ' (' . fdate($p['cheque_date']) . ')' : '') . ($p['remark'] ? ' · ' . $p['remark'] : ''))), $m($p['amount'])], $inv['payments']), [3])];
    $d['r80'][] = ['Payments', array_map(fn($p) => [(PAY_LABELS[$p['method']] ?? $p['method']) . ' ' . date('d/m', strtotime($p['paid_date'])), $m($p['amount'])], $inv['payments'])];
}
$wr = [];
if ($isInv) foreach ($inv['lines'] as $l) foreach ($l['warranties'] as $w) $wr[] = [e($l['name']), e($l['serial_nos'] ?: '-'), e($w['name'] . ' (' . period_text((int)$w['period_count'], $w['period_unit']) . ')'), '<b>' . fdate($w['expiry_date']) . '</b>'];
if ($wr) $d['sections'][] = ['Warranty details', print_mini(['Item', 'Serial No', 'Warranty', 'Valid until'], $wr)];
if ($isInv && $svcs) {
    $d['sections'][] = ['AC service schedule', print_mini(['Item', 'Service', 'Due date', 'Status'], array_map(fn($s) => [e($s['item_name']), e($s['label']), fdate($s['due_date']), e(ucfirst($s['status']))], $svcs))];
    $d['r80'][] = ['Free services', array_map(fn($s) => [$s['label'], fdate($s['due_date'])], $svcs)];
}

print_page_start($inv['doc_no'], $size, $tb);
if ($size === '80mm') print_doc_80($d);
else print_doc_a4($d, $style);
print_page_end();
