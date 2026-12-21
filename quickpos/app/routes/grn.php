<?php
// GRN (goods received note) + suppliers.
if (!defined('QP_ROOT')) { http_response_code(403); exit; }

return [
    'suppliers/list' => function () {
        need_any(['grn', 'reports']);
        return ['suppliers' => rows('SELECT * FROM suppliers WHERE shop_id = ? ORDER BY name', [shop_id()])];
    },

    'suppliers/save' => function () {
        need('grn');
        $sid = shop_id();
        $name = mb_substr(in_str('name'), 0, 150);
        if ($name === '') fail('Supplier name is required', 422);
        $id = in_int('id');
        if ($id) {
            q('UPDATE suppliers SET name = ?, mobile = ?, address = ? WHERE id = ? AND shop_id = ?', [$name, in_str('mobile'), in_str('address'), $id, $sid]);
        } else {
            q('INSERT INTO suppliers (shop_id, name, mobile, address) VALUES (?,?,?,?)', [$sid, $name, in_str('mobile'), in_str('address')]);
            $id = (int)db()->lastInsertId();
        }
        return ['supplier' => row('SELECT * FROM suppliers WHERE id = ?', [$id])];
    },

    /*
     * lines: [{item_id, qty, cost_price, sell_price, our_price, expiry_date?}]
     * New prices create a new batch. Item master prices are updated to the latest GRN prices.
     */
    'grn/create' => function () {
        need('grn');
        $sid = shop_id();
        $lines = input()['lines'] ?? [];
        if (!is_array($lines) || !$lines) fail('Add at least one item', 422);
        db()->beginTransaction();
        $no = 'GRN' . str_pad((string)next_counter($sid, 'grn'), 5, '0', STR_PAD_LEFT);
        $supplierId = in_int('supplier_id') ?: null;
        if ($supplierId && !val('SELECT id FROM suppliers WHERE id = ? AND shop_id = ?', [$supplierId, $sid])) $supplierId = null;
        q('INSERT INTO grns (shop_id, grn_no, supplier_id, supplier_invoice, note, user_id) VALUES (?,?,?,?,?,?)',
            [$sid, $no, $supplierId, mb_substr(in_str('supplier_invoice'), 0, 50), mb_substr(in_str('note'), 0, 255), auth()['id']]);
        $grnId = (int)db()->lastInsertId();
        $supName = $supplierId ? val('SELECT name FROM suppliers WHERE id = ?', [$supplierId]) : '';
        $total = 0;
        foreach ($lines as $l) {
            $qty = (float)($l['qty'] ?? 0);
            if ($qty <= 0) continue;
            $it = item_for_update($sid, (int)($l['item_id'] ?? 0));
            $cost = (float)($l['cost_price'] ?? $it['cost_price']);
            $sell = (float)($l['sell_price'] ?? $it['sell_price']);
            $our = isset($l['our_price']) && $l['our_price'] !== '' ? (float)$l['our_price'] : $sell;
            $exp = !empty($l['expiry_date']) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $l['expiry_date']) ? $l['expiry_date'] : null;
            $bid = find_or_create_batch($sid, (int)$it['id'], $cost, $sell, $our, $exp);
            stock_in($sid, (int)$it['id'], $bid, $qty, 'GRN', trim("GRN $no " . ($supName ? "from $supName" : '')), 'grn', $grnId);
            $lt = money($qty * $cost);
            $total += $lt;
            q('INSERT INTO grn_items (grn_id, item_id, batch_id, qty, cost_price, sell_price, our_price, line_total) VALUES (?,?,?,?,?,?,?,?)',
                [$grnId, $it['id'], $bid, $qty, money($cost), money($sell), money($our), $lt]);
            if (money($it['cost_price']) != money($cost) || money($it['sell_price']) != money($sell) || money($it['our_price']) != money($our)) {
                q('INSERT INTO price_changes (shop_id, item_id, old_cost, new_cost, old_sell, new_sell, old_our, new_our, user_id) VALUES (?,?,?,?,?,?,?,?,?)',
                    [$sid, $it['id'], $it['cost_price'], money($cost), $it['sell_price'], money($sell), $it['our_price'], money($our), auth()['id']]);
                q('UPDATE items SET cost_price = ?, sell_price = ?, our_price = ? WHERE id = ?', [money($cost), money($sell), money($our), $it['id']]);
            }
        }
        if ($total <= 0 && !rows('SELECT id FROM grn_items WHERE grn_id = ?', [$grnId])) fail('Add at least one item with quantity', 422);
        q('UPDATE grns SET total = ? WHERE id = ?', [money($total), $grnId]);
        db()->commit();
        return ['grn' => ['id' => $grnId, 'grn_no' => $no, 'total' => money($total)]];
    },

    'grn/list' => function () {
        need_any(['grn', 'reports']);
        $from = in_str('from', date('Y-m-01'));
        $to = in_str('to', date('Y-m-d'));
        return ['grns' => rows('SELECT g.*, s.name AS supplier_name, u.name AS user_name,
                                  (SELECT COUNT(*) FROM grn_items gi WHERE gi.grn_id = g.id) AS lines_count
                                FROM grns g LEFT JOIN suppliers s ON s.id = g.supplier_id LEFT JOIN users u ON u.id = g.user_id
                                WHERE g.shop_id = ? AND DATE(g.created_at) BETWEEN ? AND ? ORDER BY g.id DESC LIMIT 300', [shop_id(), $from, $to])];
    },

    'grn/get' => function () {
        need_any(['grn', 'reports']);
        $g = row('SELECT g.*, s.name AS supplier_name FROM grns g LEFT JOIN suppliers s ON s.id = g.supplier_id WHERE g.id = ? AND g.shop_id = ?', [in_int('id'), shop_id()]);
        if (!$g) fail('GRN not found', 404);
        $g['lines'] = rows('SELECT gi.*, i.name, i.name_si, i.code, b.batch_no FROM grn_items gi JOIN items i ON i.id = gi.item_id
                            LEFT JOIN batches b ON b.id = gi.batch_id WHERE gi.grn_id = ?', [$g['id']]);
        return ['grn' => $g];
    },
];
