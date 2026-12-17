<?php
/** Change stock of an item and write the inventory log */
function stock_change(int $itemId, string $type, float $qty, array $serials = [], ?int $invoiceId = null, string $remark = '', ?int $grnId = null, ?float $unitCost = null): void
{
    q("UPDATE items SET stock_qty = stock_qty + ?, updated_at = NOW() WHERE id = ?", [$qty, $itemId]);
    $bal = (float)val("SELECT stock_qty FROM items WHERE id = ?", [$itemId]);
    q("INSERT INTO stock_log (item_id, log_type, qty, unit_cost, balance_after, serials, invoice_id, grn_id, remark, user_id) VALUES (?,?,?,?,?,?,?,?,?,?)",
        [$itemId, $type, $qty, $unitCost, $bal, $serials ? implode(', ', $serials) : null, $invoiceId, $grnId, $remark ?: null, user()['id'] ?? null]);
}

/** Parse a textarea / comma list of serial numbers */
function parse_serials($raw): array
{
    if (is_array($raw)) $list = $raw;
    else $list = preg_split('/[\r\n,;]+/', (string)$raw);
    $out = [];
    foreach ($list as $s) {
        $s = trim((string)$s);
        if ($s !== '' && !in_array($s, $out, true)) $out[] = mb_substr($s, 0, 120);
    }
    return $out;
}

/** Add serial numbers to an item (status in_stock). Returns [added, duplicates] */
function add_serials(int $itemId, array $serials): array
{
    $added = []; $dups = [];
    foreach ($serials as $s) {
        $ex = row("SELECT id, status FROM item_serials WHERE item_id=? AND serial_no=?", [$itemId, $s]);
        if ($ex && $ex['status'] !== 'removed') { $dups[] = $s; continue; }
        if ($ex) q("UPDATE item_serials SET status='in_stock', invoice_id=NULL WHERE id=?", [$ex['id']]);
        else q("INSERT INTO item_serials (item_id, serial_no) VALUES (?,?)", [$itemId, $s]);
        $added[] = $s;
    }
    return [$added, $dups];
}

function invoice_apply_stock(int $invoiceId): void
{
    $inv = row("SELECT * FROM invoices WHERE id=?", [$invoiceId]);
    if (!$inv || $inv['doc_type'] !== 'invoice') return;
    // service items (no stock) are skipped
    foreach (rows("SELECT ii.* FROM invoice_items ii JOIN items it ON it.id=ii.item_id AND it.is_service=0 WHERE ii.invoice_id=?", [$invoiceId]) as $l) {
        $serials = parse_serials($l['serial_nos']);
        foreach ($serials as $s) {
            q("UPDATE item_serials SET status='sold', invoice_id=? WHERE item_id=? AND serial_no=? AND status='in_stock'", [$invoiceId, $l['item_id'], $s]);
        }
        stock_change((int)$l['item_id'], 'sale', -(float)$l['qty'], $serials, $invoiceId, 'Sold - ' . $inv['doc_no'], null, (float)$l['cost_price']);
    }
}

function invoice_reverse_stock(int $invoiceId, string $why = 'Invoice edited'): void
{
    $inv = row("SELECT * FROM invoices WHERE id=?", [$invoiceId]);
    if (!$inv || $inv['doc_type'] !== 'invoice') return;
    foreach (rows("SELECT ii.* FROM invoice_items ii JOIN items it ON it.id=ii.item_id AND it.is_service=0 WHERE ii.invoice_id=? AND ii.item_id IS NOT NULL", [$invoiceId]) as $l) {
        $serials = parse_serials($l['serial_nos']);
        q("UPDATE item_serials SET status='in_stock', invoice_id=NULL WHERE item_id=? AND invoice_id=?", [$l['item_id'], $invoiceId]);
        stock_change((int)$l['item_id'], 'sale_reverse', (float)$l['qty'], $serials, $invoiceId, $why . ' - ' . $inv['doc_no'], null, (float)$l['cost_price']);
    }
}

/** service plan JSON -> array of [label, months, free] */
function plan_decode(?string $json): array
{
    $a = json_decode((string)$json, true);
    return is_array($a) ? $a : [];
}
function plan_text(array $plan): string
{
    if (!$plan) return '';
    $parts = [];
    foreach ($plan as $p) $parts[] = ($p['label'] ?? 'Service') . ' @ ' . (int)$p['months'] . 'm' . (!empty($p['free']) ? '' : ' (paid)');
    return implode(', ', $parts);
}

/** (Re)generate service schedules for an invoice */
function invoice_build_schedules(int $invoiceId): void
{
    $inv = row("SELECT * FROM invoices WHERE id=?", [$invoiceId]);
    q("DELETE FROM service_schedules WHERE invoice_id=? AND status='pending'", [$invoiceId]);
    if (!$inv || $inv['doc_type'] !== 'invoice') return;
    // services are counted from the installation date; no date yet = waiting for installation (no schedule)
    $start = $inv['installation_date'] ?? null;
    if (!$start) return;
    foreach (rows("SELECT * FROM invoice_items WHERE invoice_id=?", [$invoiceId]) as $l) {
        $plan = plan_decode($l['service_plan']);
        foreach ($plan as $p) {
            $label = trim((string)($p['label'] ?? 'Service'));
            $done = val("SELECT COUNT(*) FROM service_schedules WHERE invoice_id=? AND item_name=? AND label=? AND status<>'pending'", [$invoiceId, $l['name'], $label]);
            if ($done) continue;
            $due = date('Y-m-d', strtotime($start . ' +' . (int)$p['months'] . ' months'));
            q("INSERT INTO service_schedules (invoice_id, invoice_item_id, customer_id, item_name, serial_no, label, due_date) VALUES (?,?,?,?,?,?,?)",
                [$invoiceId, $l['id'], $inv['customer_id'], $l['name'], $l['serial_nos'], $label . (!empty($p['free']) ? '' : ' (paid)'), $due]);
        }
    }
    // keep links of done/cancelled schedules pointing at the latest line ids
    q("UPDATE service_schedules s JOIN invoice_items ii ON ii.invoice_id = s.invoice_id AND ii.name = s.item_name SET s.invoice_item_id = ii.id, s.customer_id = ? WHERE s.invoice_id = ?", [$inv['customer_id'], $invoiceId]);
}

function invoice_sms_text(int $invoiceId): array
{
    $inv = row("SELECT i.*, c.name cname, c.mobile cmobile FROM invoices i LEFT JOIN customers c ON c.id=i.customer_id WHERE i.id=?", [$invoiceId]);
    if (!$inv) return ['', ''];
    $tpl = $inv['doc_type'] === 'quotation' ? setting('sms_tpl_quotation') : setting('sms_tpl_invoice');
    $msg = sms_render($tpl, [
        'customer' => $inv['cname'] ?: 'Customer', 'invoice_no' => $inv['doc_no'], 'date' => fdate($inv['doc_date']),
        'total' => money($inv['total']), 'paid' => money($inv['paid']), 'balance' => money($inv['balance']),
        'link' => bill_link($inv),
    ]);
    return [(string)$inv['cmobile'], $msg];
}

function service_sms_text(int $sid): array
{
    $s = row("SELECT s.*, c.name cname, c.mobile cmobile FROM service_schedules s LEFT JOIN customers c ON c.id=s.customer_id WHERE s.id=?", [$sid]);
    if (!$s) return ['', ''];
    return [(string)$s['cmobile'], sms_render(setting('sms_tpl_service'), [
        'customer' => $s['cname'] ?: 'Customer', 'item' => $s['item_name'], 'service' => $s['label'], 'due_date' => fdate($s['due_date']), 'serial' => $s['serial_no'],
    ])];
}

/** Find customer by id or create a new one from inline fields */
function resolve_customer(): ?int
{
    $cid = (int)post('customer_id');
    $name = post('cust_name');
    $mobile = post('cust_mobile');
    if ($cid && val("SELECT id FROM customers WHERE id=?", [$cid])) {
        // allow quick update of details from invoice
        if ($name !== '') q("UPDATE customers SET name=?, mobile=?, address=?, remark=? WHERE id=?", [$name, $mobile, post('cust_address'), post('cust_remark'), $cid]);
        return $cid;
    }
    if ($name === '' && $mobile === '') return null;
    if ($mobile !== '' && ($ex = val("SELECT id FROM customers WHERE mobile=? AND name=? LIMIT 1", [$mobile, $name]))) return (int)$ex;
    q("INSERT INTO customers (name, mobile, address, remark) VALUES (?,?,?,?)", [$name ?: 'Walk-in Customer', $mobile, post('cust_address'), post('cust_remark')]);
    return (int)db()->lastInsertId();
}

function warranty_status(?string $expiry): string
{
    if (!$expiry) return 'none';
    return $expiry >= date('Y-m-d') ? 'active' : 'expired';
}

/* ------------------------------------------------ line warranties (several per line) */
/** Clean the posted JSON list: [{wid, name, count, unit}] */
function parse_line_warranties($json): array
{
    $a = is_array($json) ? $json : json_decode((string)$json, true);
    if (!is_array($a)) return [];
    $out = [];
    foreach ($a as $w) {
        $wid = (int)($w['wid'] ?? 0);
        $name = trim((string)($w['name'] ?? ''));
        if ($wid && $name === '') $name = (string)val("SELECT name FROM warranties WHERE id=?", [$wid]);
        $count = max(1, (int)($w['count'] ?? 1));
        $unit = in_array($w['unit'] ?? '', ['days', 'weeks', 'months', 'years'], true) ? $w['unit'] : 'years';
        if ($name === '') continue;
        $out[] = ['wid' => $wid ?: null, 'name' => mb_substr($name, 0, 150), 'count' => $count, 'unit' => $unit];
    }
    return $out;
}
function warranty_summary(array $warr): string
{
    return implode(', ', array_map(fn($w) => $w['name'] . ' (' . period_text((int)$w['count'], $w['unit']) . ')', $warr));
}
function save_line_warranties(int $invoiceId, int $lineId, string $date, array $warr): void
{
    foreach ($warr as $w) {
        q("INSERT INTO invoice_item_warranties (invoice_id, invoice_item_id, warranty_id, name, period_count, period_unit, expiry_date) VALUES (?,?,?,?,?,?,?)",
            [$invoiceId, $lineId, $w['wid'], $w['name'], $w['count'], $w['unit'], add_period($date, $w['count'], $w['unit'])]);
    }
}
/** Adds ['warranties' => rows] to each invoice line */
function attach_line_warranties(array $lines): array
{
    if (!$lines) return $lines;
    $ids = array_map(fn($l) => (int)$l['id'], $lines);
    $map = [];
    foreach (rows("SELECT * FROM invoice_item_warranties WHERE invoice_item_id IN (" . implode(',', $ids) . ") ORDER BY id") as $w) $map[$w['invoice_item_id']][] = $w;
    foreach ($lines as &$l) $l['warranties'] = $map[$l['id']] ?? [];
    return $lines;
}

/** "Compressor (5 Years) until 11 Oct 2031" lines for screens */
function warranty_lines_html(array $ws, bool $withExpiry = true): string
{
    $h = '';
    foreach ($ws as $w) {
        $st = warranty_status($w['expiry_date'] ?? null);
        $h .= '<small>' . icon('shield', 12) . ' ' . e($w['name']) . ' (' . e(period_text((int)$w['period_count'], $w['period_unit'])) . ')'
            . ($withExpiry && !empty($w['expiry_date']) ? ' — until ' . fdate($w['expiry_date']) . ' ' . ($st === 'expired' ? '<span class="badge red">Expired</span>' : '') : '') . '</small>';
    }
    return $h;
}

/** Validate a posted installation date (empty = not installed yet) */
function post_install_date(string $field = 'installation_date'): ?string
{
    $v = post($field);
    return preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)$v) ? $v : null;
}
/** Invoices that have a service plan but no installation date yet */
function awaiting_installation_count(): int
{
    return (int)val("SELECT COUNT(DISTINCT i.id) FROM invoices i JOIN invoice_items ii ON ii.invoice_id=i.id
        WHERE i.doc_type='invoice' AND i.installation_date IS NULL AND ii.service_plan IS NOT NULL AND ii.service_plan <> '[]'");
}
