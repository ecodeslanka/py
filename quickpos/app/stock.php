<?php
// Batch based stock engine. Every movement writes a stock_logs row (IN / OUT with description).
declare(strict_types=1);
if (!defined('QP_ROOT')) { http_response_code(403); exit; }

function item_for_update(int $shopId, int $itemId): array
{
    $it = row('SELECT * FROM items WHERE id = ? AND shop_id = ? FOR UPDATE', [$itemId, $shopId]);
    if (!$it) fail('Item not found', 404);
    return $it;
}

/** A batch is a unique price set (cost / sell / our) of an item. Same prices => same batch. */
function find_or_create_batch(int $shopId, int $itemId, float $cost, float $sell, float $our, ?string $expiry = null): int
{
    $b = row('SELECT id FROM batches WHERE item_id = ? AND shop_id = ? AND cost_price = ? AND sell_price = ? AND our_price = ?
              ORDER BY id DESC LIMIT 1', [$itemId, $shopId, money($cost), money($sell), money($our)]);
    if ($b) {
        if ($expiry) q('UPDATE batches SET expiry_date = ? WHERE id = ?', [$expiry, $b['id']]);
        return (int)$b['id'];
    }
    $n = (int)val('SELECT COUNT(*) FROM batches WHERE item_id = ?', [$itemId]) + 1;
    q('INSERT INTO batches (shop_id, item_id, batch_no, cost_price, sell_price, our_price, qty, expiry_date) VALUES (?,?,?,?,?,?,0,?)',
        [$shopId, $itemId, 'B' . str_pad((string)$n, 3, '0', STR_PAD_LEFT), money($cost), money($sell), money($our), $expiry ?: null]);
    return (int)db()->lastInsertId();
}

function refresh_item_qty(int $itemId): float
{
    q('UPDATE items SET stock_qty = (SELECT COALESCE(SUM(qty),0) FROM batches WHERE item_id = ?) WHERE id = ?', [$itemId, $itemId]);
    return (float)val('SELECT stock_qty FROM items WHERE id = ?', [$itemId]);
}

function log_stock(int $shopId, int $itemId, ?int $batchId, string $type, float $in, float $out, float $cost,
                   string $desc, string $refType = '', ?int $refId = null, ?string $at = null): void
{
    $bal = refresh_item_qty($itemId);
    $uid = null;
    try { $uid = (int)auth()['id']; } catch (Throwable $e) {}
    q('INSERT INTO stock_logs (shop_id, item_id, batch_id, type, qty_in, qty_out, balance, cost_price, ref_type, ref_id, description, user_id, created_at)
       VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?)',
        [$shopId, $itemId, $batchId, $type, $in, $out, $bal, money($cost), $refType, $refId, mb_substr($desc, 0, 255), $uid, $at ?? now()]);
}

function stock_in(int $shopId, int $itemId, int $batchId, float $qty, string $type, string $desc, string $refType = '', ?int $refId = null): void
{
    if ($qty <= 0) return;
    q('UPDATE batches SET qty = qty + ? WHERE id = ? AND item_id = ?', [$qty, $batchId, $itemId]);
    $cost = (float)val('SELECT cost_price FROM batches WHERE id = ?', [$batchId]);
    log_stock($shopId, $itemId, $batchId, $type, $qty, 0, $cost, $desc, $refType, $refId);
}

/**
 * Take stock out. If $batchId is given that batch is used first, then FIFO over other batches.
 * If stock runs short the remainder is taken from the newest batch (negative stock).
 * Returns ['cost' => total cost, 'batch_id' => first batch used].
 */
function stock_out(int $shopId, int $itemId, float $qty, string $type, string $desc, string $refType = '', ?int $refId = null,
                   ?int $batchId = null, ?string $at = null): array
{
    $res = ['cost' => 0.0, 'batch_id' => $batchId];
    if ($qty <= 0) return $res;
    $batches = rows('SELECT id, qty, cost_price FROM batches WHERE item_id = ? AND shop_id = ? ORDER BY (id = ?) DESC, id ASC FOR UPDATE',
        [$itemId, $shopId, $batchId ?? 0]);
    if (!$batches) {
        $it = row('SELECT cost_price, sell_price, our_price FROM items WHERE id = ?', [$itemId]);
        $bid = find_or_create_batch($shopId, $itemId, (float)$it['cost_price'], (float)$it['sell_price'], (float)$it['our_price']);
        $batches = [['id' => $bid, 'qty' => 0, 'cost_price' => $it['cost_price']]];
    }
    $left = $qty;
    $plan = [];
    foreach ($batches as $b) {
        if ($left <= 0) break;
        $avail = max(0, (float)$b['qty']);
        if ($avail <= 0) continue;
        $take = min($avail, $left);
        $plan[] = [$b, $take];
        $left -= $take;
    }
    if ($left > 0.0000001) {
        if (!(int)val('SELECT allow_negative_stock FROM shops WHERE id = ?', [$shopId])) {
            $name = val('SELECT name FROM items WHERE id = ?', [$itemId]);
            fail("Not enough stock for $name", 409);
        }
        $target = $batchId ? $batches[0] : end($batches);
        $merged = false;
        foreach ($plan as &$p) if ($p[0]['id'] == $target['id']) { $p[1] += $left; $merged = true; }
        unset($p);
        if (!$merged) $plan[] = [$target, $left];
    }
    foreach ($plan as [$b, $take]) {
        q('UPDATE batches SET qty = qty - ? WHERE id = ?', [$take, $b['id']]);
        $res['cost'] += $take * (float)$b['cost_price'];
        $res['batch_id'] = $res['batch_id'] ?? (int)$b['id'];
        log_stock($shopId, $itemId, (int)$b['id'], $type, 0, $take, (float)$b['cost_price'], $desc, $refType, $refId, $at);
    }
    return $res;
}

function item_with_batches(int $shopId, int $itemId): ?array
{
    $it = row('SELECT * FROM items WHERE id = ? AND shop_id = ?', [$itemId, $shopId]);
    if (!$it) return null;
    $it['batches'] = rows('SELECT id, batch_no, cost_price, sell_price, our_price, qty, expiry_date FROM batches WHERE item_id = ? ORDER BY id', [$itemId]);
    return $it;
}
