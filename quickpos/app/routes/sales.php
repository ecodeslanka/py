<?php
// Billing: create sale (online or synced from offline), list, view, void.
if (!defined('QP_ROOT')) { http_response_code(403); exit; }

const PAY_METHODS = ['cash', 'card', 'bank', 'qr', 'cheque', 'credit'];

/**
 * $s = {uuid, customer_id?, customer_uuid?, sold_at?, discount, lines:[{item_id,batch_id?,qty,price}], payments:[{method,amount,reference?}]}
 * Idempotent on uuid: a sale already saved is returned as-is (safe for offline re-sync).
 */
function create_sale(array $s, bool $offline): array
{
    $sid = shop_id();
    $uuid = substr(preg_replace('/[^A-Za-z0-9\-]/', '', (string)($s['uuid'] ?? '')), 0, 40);
    if ($uuid === '') fail('Missing bill id', 422);
    $exists = row('SELECT id, invoice_no FROM sales WHERE shop_id = ? AND client_uuid = ?', [$sid, $uuid]);
    if ($exists) return ['id' => (int)$exists['id'], 'invoice_no' => $exists['invoice_no'], 'uuid' => $uuid, 'duplicate' => true];

    $lines = $s['lines'] ?? [];
    if (!is_array($lines) || !$lines) fail('Bill has no items', 422);
    $soldAt = (!empty($s['sold_at']) && strtotime($s['sold_at'])) ? date('Y-m-d H:i:s', strtotime($s['sold_at'])) : now();
    if (strtotime($soldAt) > time() + 300) $soldAt = now();

    db()->beginTransaction();
    $customerId = (int)($s['customer_id'] ?? 0) ?: null;
    if (!$customerId && !empty($s['customer_uuid'])) {
        $customerId = (int)val('SELECT id FROM customers WHERE shop_id = ? AND client_uuid = ?', [$sid, $s['customer_uuid']]) ?: null;
    }
    if ($customerId && !val('SELECT id FROM customers WHERE id = ? AND shop_id = ?', [$customerId, $sid])) $customerId = null;

    $shop = row('SELECT invoice_prefix FROM shops WHERE id = ?', [$sid]);
    $invoice = $shop['invoice_prefix'] . str_pad((string)next_counter($sid, 'invoice'), 6, '0', STR_PAD_LEFT);
    q('INSERT INTO sales (shop_id, client_uuid, invoice_no, customer_id, offline, user_id, sold_at) VALUES (?,?,?,?,?,?,?)',
        [$sid, $uuid, $invoice, $customerId, $offline ? 1 : 0, auth()['id'], $soldAt]);
    $saleId = (int)db()->lastInsertId();

    $subtotal = 0; $costTotal = 0;
    foreach ($lines as $l) {
        $qty = round((float)($l['qty'] ?? 0), 3);
        if ($qty == 0) continue;
        $it = item_for_update($sid, (int)($l['item_id'] ?? 0));
        $batchId = (int)($l['batch_id'] ?? 0) ?: null;
        if ($batchId && !val('SELECT id FROM batches WHERE id = ? AND item_id = ?', [$batchId, $it['id']])) $batchId = null;
        $bp = $batchId ? row('SELECT sell_price, our_price FROM batches WHERE id = ?', [$batchId]) : null;
        $listPrice = (float)($bp['our_price'] ?? $it['our_price']);
        $price = isset($l['price']) && is_numeric($l['price']) ? (float)$l['price'] : $listPrice;
        if (!$offline && $price < $listPrice - 0.001 && !can('discount')) fail('You are not allowed to reduce prices', 403);
        $desc = "Sale $invoice";
        if ($qty > 0) {
            $out = stock_out($sid, (int)$it['id'], $qty, 'SALE', $desc, 'sale', $saleId, $batchId, $soldAt);
        } else { // negative qty = item returned in the bill
            $bid = $batchId ?: find_or_create_batch($sid, (int)$it['id'], (float)$it['cost_price'], (float)$it['sell_price'], (float)$it['our_price']);
            stock_in($sid, (int)$it['id'], $bid, -$qty, 'RETURN_IN', "Return in $invoice", 'sale', $saleId);
            $out = ['cost' => $qty * (float)val('SELECT cost_price FROM batches WHERE id = ?', [$bid]), 'batch_id' => $bid];
        }
        $lt = money($qty * $price);
        $subtotal += $lt;
        $costTotal += $out['cost'];
        q('INSERT INTO sale_items (sale_id, item_id, batch_id, name, name_si, qty, cost_price, sell_price, price, line_total) VALUES (?,?,?,?,?,?,?,?,?,?)',
            [$saleId, $it['id'], $out['batch_id'], $it['name'], $it['name_si'], $qty, money($qty ? $out['cost'] / $qty : 0),
             money($bp['sell_price'] ?? $it['sell_price']), money($price), $lt]);
    }
    $discount = money(max(0, (float)($s['discount'] ?? 0)));
    if (!$offline && $discount > 0 && !can('discount')) fail('You are not allowed to give discounts', 403);
    $total = money($subtotal - $discount);

    $paid = 0; $credit = 0; $cashIdx = null; $pays = [];
    foreach (($s['payments'] ?? []) as $p) {
        $m = strtolower((string)($p['method'] ?? 'cash'));
        if (!in_array($m, PAY_METHODS, true)) $m = 'cash';
        $amt = money($p['amount'] ?? 0);
        if ($amt <= 0) continue;
        if ($m === 'credit') { $credit += $amt; continue; }
        $pays[] = ['method' => $m, 'amount' => $amt, 'reference' => mb_substr((string)($p['reference'] ?? ''), 0, 80)];
        if ($m === 'cash') $cashIdx = count($pays) - 1;
        $paid += $amt;
    }
    $change = 0;
    if ($paid > $total && $total >= 0) {
        $change = money($paid - $total);
        if ($cashIdx === null) fail('Overpayment allowed only with cash', 422);
        $pays[$cashIdx]['amount'] = money($pays[$cashIdx]['amount'] - $change); // store net cash received
        if ($pays[$cashIdx]['amount'] < 0) fail('Overpayment allowed only with cash', 422);
        $credit = 0;
    }
    $shortfall = money($total - ($paid - $change));
    if ($shortfall > 0.009) {
        if (!$customerId) fail('Bill is not fully paid. Select a customer to add the balance as credit.', 422);
        $credit = $shortfall;
    } else {
        $credit = 0;
    }
    if ($credit > 0) $pays[] = ['method' => 'credit', 'amount' => $credit, 'reference' => ''];
    foreach ($pays as $p) {
        if ($p['amount'] > 0) q('INSERT INTO sale_payments (sale_id, method, amount, reference) VALUES (?,?,?,?)', [$saleId, $p['method'], $p['amount'], $p['reference']]);
    }
    if ($credit > 0) q('UPDATE customers SET credit_balance = credit_balance + ? WHERE id = ?', [$credit, $customerId]);

    q('UPDATE sales SET subtotal = ?, discount = ?, total = ?, paid = ?, change_amount = ?, credit_amount = ?, cost_total = ? WHERE id = ?',
        [money($subtotal), $discount, $total, money($paid), $change, $credit, money($costTotal), $saleId]);
    db()->commit();
    return ['id' => $saleId, 'invoice_no' => $invoice, 'uuid' => $uuid, 'total' => $total, 'change' => $change, 'credit' => $credit];
}

function sale_full(int $id): ?array
{
    $s = row('SELECT s.*, c.name AS customer_name, c.mobile AS customer_mobile, c.credit_balance AS customer_balance, u.name AS cashier
              FROM sales s LEFT JOIN customers c ON c.id = s.customer_id LEFT JOIN users u ON u.id = s.user_id
              WHERE s.id = ? AND s.shop_id = ?', [$id, shop_id()]);
    if (!$s) return null;
    $s['lines'] = rows('SELECT si.*, i.code, i.unit FROM sale_items si LEFT JOIN items i ON i.id = si.item_id WHERE si.sale_id = ?', [$id]);
    $s['payments'] = rows('SELECT method, amount, reference FROM sale_payments WHERE sale_id = ?', [$id]);
    if (!can('profit')) { unset($s['cost_total']); foreach ($s['lines'] as &$l) unset($l['cost_price']); }
    return $s;
}

return [
    'sales/create' => function () {
        need('billing');
        $r = create_sale(input(), false);
        return ['sale' => $r, 'full' => sale_full((int)$r['id'])];
    },

    'sales/list' => function () {
        need_any(['billing', 'reports']);
        $sid = shop_id();
        $from = in_str('from', date('Y-m-d'));
        $to = in_str('to', date('Y-m-d'));
        $where = 's.shop_id = ? AND DATE(s.sold_at) BETWEEN ? AND ?';
        $p = [$sid, $from, $to];
        if (!can('reports')) { $where .= ' AND s.user_id = ?'; $p[] = auth()['id']; }
        if (in_str('search') !== '') { $where .= ' AND (s.invoice_no LIKE ? OR c.name LIKE ? OR c.mobile LIKE ?)'; $x = '%' . in_str('search') . '%'; array_push($p, $x, $x, $x); }
        if (in_int('customer_id')) { $where .= ' AND s.customer_id = ?'; $p[] = in_int('customer_id'); }
        return ['sales' => rows("SELECT s.id, s.invoice_no, s.total, s.status, s.offline, s.sold_at, s.credit_amount, c.name AS customer_name, u.name AS cashier
                                 FROM sales s LEFT JOIN customers c ON c.id = s.customer_id LEFT JOIN users u ON u.id = s.user_id
                                 WHERE $where ORDER BY s.sold_at DESC LIMIT 300", $p)];
    },

    'sales/get' => function () {
        need_any(['billing', 'reports']);
        $s = sale_full(in_int('id'));
        if (!$s) fail('Bill not found', 404);
        return ['sale' => $s];
    },

    'sales/void' => function () {
        need('void_sale');
        $sid = shop_id();
        db()->beginTransaction();
        $s = row('SELECT * FROM sales WHERE id = ? AND shop_id = ? FOR UPDATE', [in_int('id'), $sid]);
        if (!$s) fail('Bill not found', 404);
        if ($s['status'] === 'void') fail('Bill already void', 409);
        $reason = in_str('reason') ?: 'Voided';
        foreach (rows('SELECT * FROM sale_items WHERE sale_id = ?', [$s['id']]) as $l) {
            $qty = (float)$l['qty'];
            $bid = (int)$l['batch_id'] ?: find_or_create_batch($sid, (int)$l['item_id'], (float)$l['cost_price'], (float)$l['sell_price'], (float)$l['price']);
            if ($qty > 0) stock_in($sid, (int)$l['item_id'], $bid, $qty, 'SALE_VOID', "Void {$s['invoice_no']}: $reason", 'sale', (int)$s['id']);
            else stock_out($sid, (int)$l['item_id'], -$qty, 'SALE_VOID', "Void {$s['invoice_no']}: $reason", 'sale', (int)$s['id'], $bid);
        }
        if ($s['customer_id'] && (float)$s['credit_amount'] > 0) {
            q('UPDATE customers SET credit_balance = credit_balance - ? WHERE id = ?', [$s['credit_amount'], $s['customer_id']]);
        }
        q('UPDATE sales SET status = "void" WHERE id = ?', [$s['id']]);
        db()->commit();
        return ['sale' => sale_full((int)$s['id'])];
    },
];
