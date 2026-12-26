<?php
/**
 * Change stock of an item and write the inventory log.
 * FIFO: stock coming in (GRN, opening, stock in, count up) becomes a new batch at its unit cost;
 * stock going out (sale, stock out, count down, GRN reverse) is taken from the oldest batches first.
 * Returns the unit cost used (FIFO cost for stock going out).
 */
function stock_change(int $itemId, string $type, float $qty, array $serials = [], ?int $invoiceId = null, string $remark = '', ?int $grnId = null, ?float $unitCost = null, bool $fifo = true, ?string $date = null, ?float $sellPrice = null): float
{
    if ($fifo && abs($qty) > 0.0001) {
        if ($qty > 0) {
            $unitCost ??= (float)val("SELECT cost_price FROM items WHERE id=?", [$itemId]);
            batch_add($itemId, $qty, $unitCost, $type, $remark, $grnId, $date, $sellPrice, $serials);
        } else {
            $prefer = $type === 'grn_reverse' && $grnId ? array_map('intval', array_column(rows("SELECT id FROM stock_batches WHERE grn_id=? AND item_id=?", [$grnId, $itemId]), 'id')) : [];
            $unitCost = batch_take($itemId, -$qty, $type, $invoiceId, null, $serials, $prefer);
            if ($type === 'grn_reverse') $grnId = null;
        }
    }
    // which batches this movement used (FIFO) — shown in the inventory log
    if (!empty($GLOBALS['fifo_used'])) {
        $remark = trim($remark . ' · ' . ($qty > 0 ? 'Batch ' : 'FIFO ') . implode(', ', $GLOBALS['fifo_used']), ' ·');
        $GLOBALS['fifo_used'] = [];
    }
    q("UPDATE items SET stock_qty = stock_qty + ?, updated_at = NOW() WHERE id = ?", [$qty, $itemId]);
    $bal = (float)val("SELECT stock_qty FROM items WHERE id = ?", [$itemId]);
    q("INSERT INTO stock_log (item_id, log_type, qty, unit_cost, balance_after, serials, invoice_id, grn_id, remark, user_id) VALUES (?,?,?,?,?,?,?,?,?,?)",
        [$itemId, $type, $qty, $unitCost, $bal, $serials ? implode(', ', $serials) : null, $invoiceId, $grnId, mb_substr($remark, 0, 250) ?: null, user()['id'] ?? null]);
    fifo_sync_item($itemId);
    return (float)$unitCost;
}

/* ------------------------------------------------------------------ FIFO batches */
const BATCH_SOURCES = ['grn' => 'GRN', 'opening' => 'Opening', 'in' => 'Stock in', 'adjust' => 'Count adjust', 'sale_reverse' => 'Return'];

/** New batch for stock coming in. Settles earlier sales that went below zero first (they get this batch's cost). */
function batch_add(int $itemId, float $qty, float $cost, string $source, string $ref = '', ?int $grnId = null, ?string $date = null, ?float $sell = null, array $serials = []): int
{
    $date = $date && preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) ? $date : date('Y-m-d');
    if ($sell === null || $sell <= 0) $sell = fifo_latest_price($itemId);
    q("INSERT INTO stock_batches (item_id, received_date, source, grn_id, ref, unit_cost, sell_price, qty_in, qty_left) VALUES (?,?,?,?,?,?,?,?,?)",
        [$itemId, $date, $source, $grnId, mb_substr($ref, 0, 150) ?: null, round($cost, 2), $sell !== null && $sell > 0 ? round($sell, 2) : null, $qty, $qty]);
    $bid = (int)db()->lastInsertId();
    q("UPDATE stock_batches SET batch_no=? WHERE id=?", ['B' . str_pad((string)$bid, 5, '0', STR_PAD_LEFT), $bid]);
    $GLOBALS['fifo_used'] = ['B' . str_pad((string)$bid, 5, '0', STR_PAD_LEFT) . ' @ ' . number_format($cost, 2)];
    foreach ($serials as $sn) q("UPDATE item_serials SET batch_id=? WHERE item_id=? AND serial_no=?", [$bid, $itemId, $sn]);
    // sales made while the stock was short (no batch) take their cost from this batch
    $left = $qty; $fix = [];
    foreach (rows("SELECT * FROM stock_batch_moves WHERE item_id=? AND batch_id IS NULL ORDER BY id", [$itemId]) as $m) {
        if ($left <= 0.0001) break;
        $take = min($left, (float)$m['qty']);
        if ($take < (float)$m['qty'] - 0.0001) {
            q("UPDATE stock_batch_moves SET qty=qty-? WHERE id=?", [$take, $m['id']]);
            q("INSERT INTO stock_batch_moves (batch_id, item_id, qty, unit_cost, log_type, invoice_id, invoice_item_id, created_at) VALUES (?,?,?,?,?,?,?,?)",
                [$bid, $itemId, $take, $cost, $m['log_type'], $m['invoice_id'], $m['invoice_item_id'], $m['created_at']]);
        } else q("UPDATE stock_batch_moves SET batch_id=?, unit_cost=? WHERE id=?", [$bid, $cost, $m['id']]);
        $left -= $take;
        if ($m['invoice_item_id']) $fix[(int)$m['invoice_item_id']] = true;
    }
    if ($left < $qty) q("UPDATE stock_batches SET qty_left=? WHERE id=?", [max(0, $left), $bid]);
    foreach (array_keys($fix) as $iiid) batch_update_line_cost($iiid);
    return $bid;
}

/**
 * Take stock out, oldest batch first (serial numbers come out of their own batch).
 * Records every batch used so the movement can be reversed exactly. Returns the average unit cost.
 */
function batch_take(int $itemId, float $qty, string $type, ?int $invoiceId = null, ?int $invoiceItemId = null, array $serials = [], array $preferBatches = []): float
{
    if ($qty <= 0) return 0.0;
    $left = $qty; $cost = 0.0;
    $GLOBALS['fifo_used'] = [];
    $use = function (array $b, float $take) use (&$left, &$cost, $itemId, $type, $invoiceId, $invoiceItemId) {
        $GLOBALS['fifo_used'][] = $b['batch_no'] . ' ' . (float)$take . ' @ ' . number_format((float)$b['unit_cost'], 2);
        q("UPDATE stock_batches SET qty_left=qty_left-? WHERE id=?", [$take, $b['id']]);
        q("INSERT INTO stock_batch_moves (batch_id, item_id, qty, unit_cost, log_type, invoice_id, invoice_item_id) VALUES (?,?,?,?,?,?,?)", [$b['id'], $itemId, $take, $b['unit_cost'], $type, $invoiceId, $invoiceItemId]);
        $left -= $take; $cost += $take * (float)$b['unit_cost'];
    };
    // 1) the batch each serial number came in with, 2) preferred batches (e.g. the GRN being reversed)
    $first = [];
    foreach ($serials as $sn) if ($b = val("SELECT batch_id FROM item_serials WHERE item_id=? AND serial_no=?", [$itemId, $sn])) $first[] = (int)$b;
    foreach (array_merge($first, $preferBatches) as $bid) {
        if ($left <= 0.0001) break;
        $b = row("SELECT * FROM stock_batches WHERE id=? AND item_id=? AND qty_left>0", [$bid, $itemId]);
        if ($b) $use($b, min($left, in_array($bid, $first, true) && !in_array($bid, $preferBatches, true) ? 1.0 : (float)$b['qty_left'], (float)$b['qty_left']));
    }
    // 3) FIFO: oldest received first
    if ($left > 0.0001) foreach (rows("SELECT * FROM stock_batches WHERE item_id=? AND qty_left>0 ORDER BY received_date, id", [$itemId]) as $b) {
        if ($left <= 0.0001) break;
        $use($b, min($left, (float)$b['qty_left']));
    }
    // 4) not enough stock: record the shortfall at the item cost; the next batch received settles it
    if ($left > 0.0001) {
        $c = (float)val("SELECT cost_price FROM items WHERE id=?", [$itemId]);
        q("INSERT INTO stock_batch_moves (batch_id, item_id, qty, unit_cost, log_type, invoice_id, invoice_item_id) VALUES (NULL,?,?,?,?,?,?)", [$itemId, $left, $c, $type, $invoiceId, $invoiceItemId]);
        $cost += $left * $c;
        $GLOBALS['fifo_used'][] = 'no batch ' . (float)$left . ' @ ' . number_format($c, 2);
        $left = 0;
    }
    return round($cost / $qty, 2);
}

/** Put back everything an invoice took (exact batches) — used when an invoice is edited or deleted */
function batch_return_invoice(int $invoiceId): void
{
    foreach (rows("SELECT * FROM stock_batch_moves WHERE invoice_id=?", [$invoiceId]) as $m)
        if ($m['batch_id']) q("UPDATE stock_batches SET qty_left=qty_left+? WHERE id=?", [$m['qty'], $m['batch_id']]);
    q("DELETE FROM stock_batch_moves WHERE invoice_id=?", [$invoiceId]);
}

/**
 * Item cost price / selling price always follow FIFO: they are the cost and price of the oldest batch
 * that still has stock. With no stock left they keep the latest batch's cost and price.
 */
function fifo_sync_item(int $itemId): void
{
    $b = row("SELECT unit_cost, sell_price FROM stock_batches WHERE item_id=? AND qty_left>0 ORDER BY received_date, id LIMIT 1", [$itemId])
      ?: row("SELECT unit_cost, sell_price FROM stock_batches WHERE item_id=? ORDER BY received_date DESC, id DESC LIMIT 1", [$itemId]);
    if (!$b) return;
    $sell = $b['sell_price'] !== null && setting('fifo_sell_price', '1') === '1' ? (float)$b['sell_price'] : null;
    if ($sell === null) $sell = fifo_latest_price($itemId);
    q("UPDATE items SET cost_price=?, selling_price=? WHERE id=?", [$b['unit_cost'], $sell, $itemId]);
}
/** price of the newest batch (the current price for new stock) */
function fifo_latest_price(int $itemId): float
{
    $p = val("SELECT sell_price FROM stock_batches WHERE item_id=? AND sell_price IS NOT NULL ORDER BY received_date DESC, id DESC LIMIT 1", [$itemId]);
    return $p !== null && $p !== false ? (float)$p : (float)val("SELECT selling_price FROM items WHERE id=?", [$itemId]);
}
/** a new selling price arrives with new stock: FIFO keeps old stock at its price; without FIFO pricing all stock gets it */
function fifo_new_price(int $itemId, ?float $sell): void
{
    if ($sell === null || $sell <= 0) return;
    if (setting('fifo_sell_price', '1') !== '1') q("UPDATE stock_batches SET sell_price=? WHERE item_id=? AND qty_left>0", [$sell, $itemId]);
}
/** open batches of many items at once: item_id => [batch rows, oldest first] */
function fifo_open_batches(array $itemIds): array
{
    $itemIds = array_values(array_filter(array_map('intval', $itemIds)));
    if (!$itemIds) return [];
    $m = [];
    foreach (rows("SELECT * FROM stock_batches WHERE qty_left>0 AND item_id IN (" . implode(',', $itemIds) . ") ORDER BY received_date, id") as $b) $m[(int)$b['item_id']][] = $b;
    return $m;
}

/** invoice line cost = weighted cost of the batches it used */
function batch_update_line_cost(int $invoiceItemId): void
{
    $r = row("SELECT SUM(qty) q, SUM(qty*unit_cost) c FROM stock_batch_moves WHERE invoice_item_id=?", [$invoiceItemId]);
    if ($r && (float)$r['q'] > 0) q("UPDATE invoice_items SET cost_price=? WHERE id=?", [round($r['c'] / $r['q'], 2), $invoiceItemId]);
}

/** cost of the next unit sold (oldest batch with stock) */
function fifo_next_cost(int $itemId): ?float
{
    $c = val("SELECT unit_cost FROM stock_batches WHERE item_id=? AND qty_left>0 ORDER BY received_date, id LIMIT 1", [$itemId]);
    return $c === null || $c === false ? null : (float)$c;
}
/** selling price of the oldest batch that has its own price (when the shop uses batch prices) */
function fifo_sell_price(int $itemId, float $default): float
{
    if (setting('fifo_sell_price', '1') !== '1') return $default;
    $b = row("SELECT sell_price FROM stock_batches WHERE item_id=? AND qty_left>0 ORDER BY received_date, id LIMIT 1", [$itemId]);
    return $b && $b['sell_price'] !== null ? (float)$b['sell_price'] : $default;
}
/** item_id => [sell_price|null, unit_cost] of the oldest batch with stock (one query, for editors) */
function fifo_heads(): array
{
    static $m = null;
    if ($m !== null) return $m;
    $m = [];
    foreach (rows("SELECT b.item_id, b.sell_price, b.unit_cost FROM stock_batches b JOIN (SELECT item_id, MIN(CONCAT(received_date, LPAD(id, 10, '0'))) k FROM stock_batches WHERE qty_left>0 GROUP BY item_id) x
        ON x.item_id=b.item_id AND CONCAT(b.received_date, LPAD(b.id, 10, '0'))=x.k") as $r) $m[(int)$r['item_id']] = [$r['sell_price'] === null ? null : (float)$r['sell_price'], (float)$r['unit_cost']];
    return $m;
}
function fifo_price_of(array $item): float
{
    $h = fifo_heads()[(int)$item['id']] ?? null;
    return $h && $h[0] !== null && setting('fifo_sell_price', '1') === '1' ? $h[0] : (float)$item['selling_price'];
}
function fifo_cost_of(array $item): float
{
    $h = fifo_heads()[(int)$item['id']] ?? null;
    return $h ? $h[1] : (float)$item['cost_price'];
}

/** FIFO value of the stock on hand (sum of batch qty × batch cost) — one item or all */
function fifo_value(?int $itemId = null): float
{
    return $itemId ? (float)val("SELECT COALESCE(SUM(qty_left*unit_cost),0) FROM stock_batches WHERE item_id=? AND qty_left>0", [$itemId])
                   : (float)val("SELECT COALESCE(SUM(b.qty_left*b.unit_cost),0) FROM stock_batches b JOIN items i ON i.id=b.item_id WHERE b.qty_left>0 AND i.is_service=0");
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
        // FIFO cost of exactly the batches this line used
        $cost = batch_take((int)$l['item_id'], (float)$l['qty'], 'sale', $invoiceId, (int)$l['id'], $serials);
        q("UPDATE invoice_items SET cost_price=? WHERE id=?", [$cost, $l['id']]);
        stock_change((int)$l['item_id'], 'sale', -(float)$l['qty'], $serials, $invoiceId, 'Sold - ' . $inv['doc_no'], null, $cost, false);
    }
}

function invoice_reverse_stock(int $invoiceId, string $why = 'Invoice edited'): void
{
    $inv = row("SELECT * FROM invoices WHERE id=?", [$invoiceId]);
    if (!$inv || $inv['doc_type'] !== 'invoice') return;
    batch_return_invoice($invoiceId);   // the stock goes back to the batches it came from
    foreach (rows("SELECT ii.* FROM invoice_items ii JOIN items it ON it.id=ii.item_id AND it.is_service=0 WHERE ii.invoice_id=? AND ii.item_id IS NOT NULL", [$invoiceId]) as $l) {
        $serials = parse_serials($l['serial_nos']);
        q("UPDATE item_serials SET status='in_stock', invoice_id=NULL WHERE item_id=? AND invoice_id=?", [$l['item_id'], $invoiceId]);
        stock_change((int)$l['item_id'], 'sale_reverse', (float)$l['qty'], $serials, $invoiceId, $why . ' - ' . $inv['doc_no'], null, (float)$l['cost_price'], false);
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
