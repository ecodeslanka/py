<?php
declare(strict_types=1);

final class PriceService
{
    public const COLUMNS = ['cost_price' => 'cost', 'purchase_price' => 'purchase', 'assortment_price' => 'assortment', 'ready_cash_price' => 'ready cash'];

    public static function log(int $itemId, ?int $batchId, string $type, float $old, float $new, string $source, ?string $ref = null, ?string $reason = null, string $status = 'applied'): void
    {
        if (round($old, 2) === round($new, 2)) {
            return;
        }
        $pct = $old > 0 ? round(($new - $old) / $old * 100, 2) : 100.0;
        DB::insert('item_price_logs', [
            'item_id' => $itemId, 'batch_id' => $batchId, 'price_type' => $type, 'old_price' => $old, 'new_price' => $new,
            'change_pct' => $pct, 'source' => $source, 'reference_no' => $ref, 'reason' => $reason, 'status' => $status,
            'approved_by' => $status === 'applied' ? Auth::id() : null, 'approved_at' => $status === 'applied' ? now() : null,
            'created_by' => Auth::id(), 'created_at' => now(),
        ]);
    }

    public static function alertPct(): float
    {
        return (float)setting('price_alert_pct', '10');
    }

    public static function rule(): string
    {
        return (string)setting('price_rule', 'latest');
    }

    /** Current prices for an item by the rule chosen in Settings. Null when the item has no open batch. */
    public static function current(int $itemId): ?array
    {
        $rule = self::rule();
        if ($rule === 'average') {
            $r = DB::row('SELECT SUM(t.q) q, SUM(t.q*b.purchase_price) pp, SUM(t.q*b.landed_cost) lc, SUM(t.q*b.assortment_price) ap, SUM(t.q*b.ready_cash_price) rc
                FROM (SELECT batch_id, SUM(qty_good) q FROM batch_locations WHERE item_id=? GROUP BY batch_id) t
                JOIN item_batches b ON b.id=t.batch_id WHERE t.q>0', [$itemId]);
            if (!$r || (int)$r['q'] <= 0) {
                return null;
            }
            $q = (float)$r['q'];
            return ['purchase_price' => round($r['pp'] / $q, 2), 'landed_cost' => round($r['lc'] / $q, 2), 'assortment_price' => round($r['ap'] / $q, 2), 'ready_cash_price' => round($r['rc'] / $q, 2)];
        }
        if ($rule === 'fifo') {
            $b = DB::row("SELECT b.* FROM item_batches b JOIN batch_locations bl ON bl.batch_id=b.id AND bl.route_id=0
                WHERE b.item_id=? AND b.status='open' AND bl.qty_good>0 ORDER BY b.received_date, b.id LIMIT 1", [$itemId]);
        } else {
            $b = DB::row("SELECT * FROM item_batches WHERE item_id=? AND source IN ('grn','opening') ORDER BY received_date DESC, id DESC LIMIT 1", [$itemId]);
        }
        if (!$b) {
            return null;
        }
        return ['purchase_price' => (float)$b['purchase_price'], 'landed_cost' => (float)$b['landed_cost'], 'assortment_price' => (float)$b['assortment_price'], 'ready_cash_price' => (float)$b['ready_cash_price']];
    }

    /** Re-applies the current price rule to the item master; logs changes. Returns notices. */
    public static function refreshItem(int $itemId, string $source, ?string $ref = null): array
    {
        $cur = self::current($itemId);
        if (!$cur) {
            return [];
        }
        $item = DB::row('SELECT * FROM items WHERE id=?', [$itemId]);
        $notices = [];
        $upd = [];
        foreach (['purchase_price' => 'purchase', 'assortment_price' => 'assortment', 'ready_cash_price' => 'ready cash'] as $col => $label) {
            $old = (float)$item[$col];
            $new = (float)$cur[$col];
            if (round($old, 2) !== round($new, 2)) {
                $upd[$col] = $new;
                self::log($itemId, null, 'current ' . $label, $old, $new, $source, $ref);
                $notices[] = ucfirst($label) . ' price of ' . $item['item_code'] . ' changes from ' . money($old) . ' to ' . money($new);
            }
        }
        if ((float)$item['cost_price'] !== (float)$cur['landed_cost'] && $cur['landed_cost'] > 0) {
            $upd['cost_price'] = $cur['landed_cost'];
            self::log($itemId, null, 'cost', (float)$item['cost_price'], (float)$cur['landed_cost'], $source, $ref);
        }
        if ($upd) {
            $upd['updated_at'] = now();
            DB::update('items', $upd, 'id=?', [$itemId]);
        }
        return $notices;
    }

    /** Suggested selling prices for a purchase price, from the item markup or the cost-range markup. */
    public static function suggest(int $itemId, float $cost): array
    {
        $item = DB::row('SELECT assortment_markup_pct, ready_cash_markup_pct, assortment_price, ready_cash_price FROM items WHERE id=?', [$itemId]);
        $ap = $item['assortment_markup_pct'] ?? null;
        $rp = $item['ready_cash_markup_pct'] ?? null;
        if ($ap === null || $rp === null) {
            $r = DB::row('SELECT assortment_pct, ready_cash_pct FROM price_update_history WHERE ? BETWEEN range_start AND range_end ORDER BY id DESC LIMIT 1', [$cost]);
            if ($r) {
                $ap ??= $r['assortment_pct'];
                $rp ??= $r['ready_cash_pct'];
            }
        }
        return [
            'assortment_price' => $ap !== null ? round($cost * (1 + $ap / 100), 2) : (float)($item['assortment_price'] ?? 0),
            'ready_cash_price' => $rp !== null ? round($cost * (1 + $rp / 100), 2) : (float)($item['ready_cash_price'] ?? 0),
        ];
    }
}
