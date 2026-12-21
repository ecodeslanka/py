<?php
// Items, batches, price change, stock adjustment.
if (!defined('QP_ROOT')) { http_response_code(403); exit; }

function hide_cost(array $it): array
{
    if (!can('profit') && !can('grn') && !can('price_change')) {
        unset($it['cost_price']);
        if (isset($it['batches'])) foreach ($it['batches'] as &$b) unset($b['cost_price']);
    }
    return $it;
}

function item_batches_map(array $itemIds): array
{
    if (!$itemIds) return [];
    $in = implode(',', array_map('intval', $itemIds));
    $map = [];
    foreach (rows("SELECT id, item_id, batch_no, cost_price, sell_price, our_price, qty, expiry_date FROM batches
                   WHERE item_id IN ($in) AND qty <> 0 ORDER BY id") as $b) {
        $map[$b['item_id']][] = $b;
    }
    return $map;
}

function save_price_change(int $sid, array $old, float $cost, float $sell, float $our, bool $applyToStock): void
{
    if (money($old['cost_price']) == money($cost) && money($old['sell_price']) == money($sell) && money($old['our_price']) == money($our)) return;
    q('UPDATE items SET cost_price = ?, sell_price = ?, our_price = ? WHERE id = ?', [money($cost), money($sell), money($our), $old['id']]);
    q('INSERT INTO price_changes (shop_id, item_id, old_cost, new_cost, old_sell, new_sell, old_our, new_our, user_id) VALUES (?,?,?,?,?,?,?,?,?)',
        [$sid, $old['id'], $old['cost_price'], money($cost), $old['sell_price'], money($sell), $old['our_price'], money($our), auth()['id']]);
    if ($applyToStock) {
        // remaining stock is now sold at the new selling prices (cost of each batch is kept for profit)
        q('UPDATE batches SET sell_price = ?, our_price = ? WHERE item_id = ? AND qty > 0', [money($sell), money($our), $old['id']]);
    }
}

return [
    'items/list' => function () {
        need_any(['billing', 'items', 'grn', 'reports']);
        $sid = shop_id();
        $s = in_str('search');
        $where = 'shop_id = ? AND active = 1';
        $p = [$sid];
        if ($s !== '') {
            $where .= ' AND (code = ? OR name LIKE ? OR name_si LIKE ? OR code LIKE ? OR category LIKE ?)';
            array_push($p, $s, "%$s%", "%$s%", "$s%", "%$s%");
        }
        if (in_str('filter') === 'low') $where .= ' AND stock_qty <= reorder_level';
        $limit = min(500, max(1, in_int('limit', 50)));
        $offset = max(0, in_int('offset'));
        $items = rows("SELECT * FROM items WHERE $where ORDER BY (code = ?) DESC, name LIMIT $limit OFFSET $offset", array_merge($p, [$s]));
        $total = (int)val("SELECT COUNT(*) FROM items WHERE $where", $p);
        return ['items' => array_map('hide_cost', $items), 'total' => $total];
    },

    'items/get' => function () {
        need_any(['billing', 'items', 'grn', 'reports', 'price_change', 'stock_adjust']);
        $sid = shop_id();
        $id = in_int('id');
        if (!$id && in_str('code') !== '') $id = (int)val('SELECT id FROM items WHERE shop_id = ? AND code = ?', [$sid, in_str('code')]);
        $it = $id ? item_with_batches($sid, $id) : null;
        if (!$it) fail('Item not found', 404);
        return ['item' => hide_cost($it)];
    },

    'items/save' => function () {
        need('items');
        $sid = shop_id();
        $id = in_int('id');
        $name = mb_substr(in_str('name'), 0, 150);
        if ($name === '') fail('Item name is required', 422);
        $code = mb_substr(preg_replace('/\s+/', '', in_str('code')), 0, 50);
        $cost = in_num('cost_price');
        $sell = in_num('sell_price');
        $our = in_str('our_price') === '' ? $sell : in_num('our_price');
        if ($sell < 0 || $cost < 0 || $our < 0) fail('Prices cannot be negative', 422);

        db()->beginTransaction();
        if ($code === '') $code = (string)(100000 + next_counter($sid, 'item_code'));
        $dupe = val('SELECT id FROM items WHERE shop_id = ? AND code = ? AND id <> ?', [$sid, $code, $id]);
        if ($dupe) fail("Item code / barcode $code already exists", 409);
        $fields = [$code, $name, mb_substr(in_str('name_si'), 0, 150), mb_substr(in_str('category'), 0, 80),
                   mb_substr(in_str('unit', 'pcs') ?: 'pcs', 0, 15), in_num('reorder_level')];
        if ($id) {
            $old = item_for_update($sid, $id);
            q('UPDATE items SET code = ?, name = ?, name_si = ?, category = ?, unit = ?, reorder_level = ?, active = 1 WHERE id = ?', array_merge($fields, [$id]));
            if (can('price_change')) save_price_change($sid, $old, $cost, $sell, $our, true);
        } else {
            q('INSERT INTO items (code, name, name_si, category, unit, reorder_level, cost_price, sell_price, our_price, shop_id) VALUES (?,?,?,?,?,?,?,?,?,?)',
                array_merge($fields, [money($cost), money($sell), money($our), $sid]));
            $id = (int)db()->lastInsertId();
            $bid = find_or_create_batch($sid, $id, $cost, $sell, $our);
            $open = in_num('opening_qty');
            if ($open > 0) stock_in($sid, $id, $bid, $open, 'OPENING', 'Opening stock', 'item', $id);
        }
        db()->commit();
        return ['item' => item_with_batches($sid, $id)];
    },

    'items/delete' => function () {
        need('items');
        q('UPDATE items SET active = 0 WHERE id = ? AND shop_id = ?', [in_int('id'), shop_id()]);
        return [];
    },

    'items/price-change' => function () {
        need('price_change');
        $sid = shop_id();
        db()->beginTransaction();
        $old = item_for_update($sid, in_int('id'));
        $sell = in_num('sell_price', (float)$old['sell_price']);
        $our = in_str('our_price') === '' ? $sell : in_num('our_price');
        save_price_change($sid, $old, in_num('cost_price', (float)$old['cost_price']), $sell, $our, (bool)in_int('apply_to_stock', 1));
        db()->commit();
        return ['item' => item_with_batches($sid, (int)$old['id'])];
    },

    'items/price-history' => function () {
        need_any(['price_change', 'reports']);
        return ['rows' => rows('SELECT pc.*, u.name AS user_name FROM price_changes pc LEFT JOIN users u ON u.id = pc.user_id
                                 WHERE pc.shop_id = ? AND pc.item_id = ? ORDER BY pc.id DESC LIMIT 50', [shop_id(), in_int('id')])];
    },

    // Manual stock movement: ADJ_IN, ADJ_OUT, DAMAGE, RETURN_IN, EXPIRED
    'items/adjust' => function () {
        need('stock_adjust');
        $sid = shop_id();
        $type = strtoupper(in_str('type'));
        $types = ['ADJ_IN' => 1, 'RETURN_IN' => 1, 'ADJ_OUT' => -1, 'DAMAGE' => -1, 'EXPIRED' => -1, 'OWN_USE' => -1];
        if (!isset($types[$type])) fail('Invalid adjustment type', 422);
        $qty = in_num('qty');
        if ($qty <= 0) fail('Quantity must be more than 0', 422);
        $desc = in_str('description') ?: ucwords(strtolower(str_replace('_', ' ', $type)));
        db()->beginTransaction();
        $it = item_for_update($sid, in_int('item_id'));
        $bid = in_int('batch_id') ?: null;
        if ($types[$type] > 0) {
            $bid = $bid ?: find_or_create_batch($sid, (int)$it['id'], (float)$it['cost_price'], (float)$it['sell_price'], (float)$it['our_price']);
            stock_in($sid, (int)$it['id'], $bid, $qty, $type, $desc, 'adjust');
        } else {
            stock_out($sid, (int)$it['id'], $qty, $type, $desc, 'adjust', null, $bid);
        }
        db()->commit();
        return ['item' => item_with_batches($sid, (int)$it['id'])];
    },

    'items/categories' => function () {
        auth();
        return ['categories' => array_column(rows('SELECT DISTINCT category FROM items WHERE shop_id = ? AND category <> "" ORDER BY category', [shop_id()]), 'category')];
    },
];
