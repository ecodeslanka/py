<?php
declare(strict_types=1);

/**
 * Every stock change goes through here, inside a transaction, with row locks
 * (SELECT ... FOR UPDATE) so two users can never push stock below zero.
 *
 * Stock lives in batch_locations: one row per batch per place.
 * route_id = 0 is the warehouse; any other value is that route (vehicle).
 */
final class StockService
{
    public const WAREHOUSE = 0;

    private static function requireTx(): void
    {
        if (!DB::inTransaction()) {
            throw new LogicException('StockService must be called inside DB::tx()');
        }
    }

    public static function locType(int $routeId): string
    {
        return $routeId === self::WAREHOUSE ? 'warehouse' : 'route';
    }

    /** Creates a new batch with its stock in the warehouse. Returns batch id. */
    public static function createBatch(int $itemId, array $b, string $movementType, string $refType, ?int $refId, ?string $refNo): int
    {
        self::requireTx();
        $item = DB::row('SELECT id, item_code FROM items WHERE id=? FOR UPDATE', [$itemId]);
        if (!$item) {
            throw new UserError('Item not found.');
        }
        $qty = (int)($b['qty'] ?? 0);
        $free = (int)($b['free_qty'] ?? 0);
        if ($qty < 0 || $free < 0 || ($qty + $free) <= 0) {
            throw new UserError('Batch quantity must be more than zero for ' . $item['item_code'] . '.');
        }
        $date = $b['received_date'] ?? today();
        $batchNo = $b['batch_no'] ?? CodeService::batchNo($item['item_code'], $date);
        $batchId = DB::insert('item_batches', [
            'batch_no' => $batchNo, 'item_id' => $itemId, 'supplier_id' => $b['supplier_id'] ?? null, 'grn_item_id' => $b['grn_item_id'] ?? null,
            'source' => $b['source'] ?? 'grn', 'received_date' => $date, 'qty_received' => $qty, 'free_qty' => $free,
            'purchase_price' => $b['purchase_price'] ?? 0, 'landed_cost' => $b['landed_cost'] ?? ($b['purchase_price'] ?? 0),
            'assortment_price' => $b['assortment_price'] ?? 0, 'ready_cash_price' => $b['ready_cash_price'] ?? 0,
            'status' => 'open', 'created_by' => Auth::id(), 'created_at' => now(), 'updated_at' => now(),
        ]);
        DB::insert('batch_locations', ['batch_id' => $batchId, 'item_id' => $itemId, 'location_type' => 'warehouse', 'route_id' => 0, 'qty_good' => 0, 'qty_damaged' => 0, 'updated_at' => now()]);
        $cost = (float)($b['landed_cost'] ?? ($b['purchase_price'] ?? 0));
        if ($qty > 0) {
            self::addTo($batchId, $itemId, 0, 'good', $qty, $movementType, $refType, $refId, $refNo, $cost, $b['remarks'] ?? null);
        }
        if ($free > 0) {
            self::addTo($batchId, $itemId, 0, 'good', $free, $movementType, $refType, $refId, $refNo, 0, 'Free qty');
        }
        return $batchId;
    }

    private static function lockLoc(int $batchId, int $routeId): array
    {
        $row = DB::row('SELECT * FROM batch_locations WHERE batch_id=? AND route_id=? FOR UPDATE', [$batchId, $routeId]);
        if (!$row) {
            $itemId = (int)DB::val('SELECT item_id FROM item_batches WHERE id=?', [$batchId]);
            DB::run('INSERT IGNORE INTO batch_locations (batch_id, item_id, location_type, route_id, qty_good, qty_damaged, updated_at) VALUES (?,?,?,?,0,0,NOW())',
                [$batchId, $itemId, self::locType($routeId), $routeId]);
            $row = DB::row('SELECT * FROM batch_locations WHERE batch_id=? AND route_id=? FOR UPDATE', [$batchId, $routeId]);
        }
        return $row;
    }

    public static function balance(int $itemId, int $routeId = 0, string $cond = 'good'): int
    {
        $col = $cond === 'damaged' ? 'qty_damaged' : 'qty_good';
        return (int)DB::val("SELECT COALESCE(SUM($col),0) FROM batch_locations WHERE item_id=? AND route_id=?", [$itemId, $routeId]);
    }

    /** Good stock per item at a location: [item_id => qty] */
    public static function balances(int $routeId = 0, ?array $itemIds = null): array
    {
        $sql = 'SELECT item_id, SUM(qty_good) q FROM batch_locations WHERE route_id=?';
        $p = [$routeId];
        if ($itemIds !== null) {
            if (!$itemIds) {
                return [];
            }
            $sql .= ' AND item_id IN (' . implode(',', array_fill(0, count($itemIds), '?')) . ')';
            $p = array_merge($p, array_map('intval', $itemIds));
        }
        $out = [];
        foreach (DB::all($sql . ' GROUP BY item_id', $p) as $r) {
            $out[(int)$r['item_id']] = (int)$r['q'];
        }
        return $out;
    }

    private static function log(int $itemId, int $batchId, int $routeId, string $cond, string $type, int $in, int $out, float $cost, string $refType, ?int $refId, ?string $refNo, ?string $remarks, ?int $customerId = null): void
    {
        $col = $cond === 'damaged' ? 'qty_damaged' : 'qty_good';
        $itemBal = (int)DB::val("SELECT COALESCE(SUM($col),0) FROM batch_locations WHERE item_id=? AND route_id=?", [$itemId, $routeId]);
        $batchBal = (int)DB::val("SELECT COALESCE($col,0) FROM batch_locations WHERE batch_id=? AND route_id=?", [$batchId, $routeId]);
        DB::insert('item_movements', [
            'moved_at' => now(), 'item_id' => $itemId, 'batch_id' => $batchId, 'location_type' => self::locType($routeId), 'route_id' => $routeId,
            'movement_type' => $type, 'qty_in' => $in, 'qty_out' => $out, 'item_balance_after' => $itemBal, 'batch_balance_after' => $batchBal,
            'condition_status' => $cond, 'unit_cost' => $cost, 'reference_type' => $refType, 'reference_id' => $refId, 'reference_no' => $refNo,
            'customer_id' => $customerId, 'remarks' => $remarks, 'created_by' => Auth::id(),
        ]);
    }

    private static function refreshBatch(int $batchId): void
    {
        $tot = (int)DB::val('SELECT COALESCE(SUM(qty_good+qty_damaged),0) FROM batch_locations WHERE batch_id=?', [$batchId]);
        $onCustomers = (int)DB::val('SELECT COALESCE(SUM(csi.qty),0) FROM customer_sample_items csi JOIN customer_samples cs ON cs.id=csi.customer_sample_id WHERE csi.batch_id=? AND cs.is_removed=0', [$batchId]);
        DB::run("UPDATE item_batches SET status = CASE WHEN status='blocked' THEN 'blocked' WHEN ? > 0 THEN 'open' ELSE 'finished' END, updated_at=NOW() WHERE id=?", [$tot + $onCustomers, $batchId]);
    }

    /** Adds qty to one batch at one place. */
    public static function addTo(int $batchId, int $itemId, int $routeId, string $cond, int $qty, string $type, string $refType, ?int $refId, ?string $refNo, ?float $cost = null, ?string $remarks = null, ?int $customerId = null): void
    {
        self::requireTx();
        if ($qty <= 0) {
            return;
        }
        self::lockLoc($batchId, $routeId);
        $col = $cond === 'damaged' ? 'qty_damaged' : 'qty_good';
        DB::run("UPDATE batch_locations SET $col = $col + ?, updated_at=NOW() WHERE batch_id=? AND route_id=?", [$qty, $batchId, $routeId]);
        $cost ??= (float)DB::val('SELECT landed_cost FROM item_batches WHERE id=?', [$batchId]);
        self::log($itemId, $batchId, $routeId, $cond, $type, $qty, 0, $cost, $refType, $refId, $refNo, $remarks, $customerId);
        self::refreshBatch($batchId);
    }

    /** Takes qty out of one batch at one place; never below zero. */
    public static function takeFrom(int $batchId, int $itemId, int $routeId, string $cond, int $qty, string $type, string $refType, ?int $refId, ?string $refNo, ?string $remarks = null, ?int $customerId = null): void
    {
        self::requireTx();
        if ($qty <= 0) {
            return;
        }
        $loc = self::lockLoc($batchId, $routeId);
        $col = $cond === 'damaged' ? 'qty_damaged' : 'qty_good';
        if ((int)$loc[$col] < $qty) {
            $b = DB::row('SELECT b.batch_no, i.item_code FROM item_batches b JOIN items i ON i.id=b.item_id WHERE b.id=?', [$batchId]);
            throw new UserError(sprintf('Only %d %s available for %s in batch %s.', (int)$loc[$col], $cond, $b['item_code'] ?? '', $b['batch_no'] ?? ''));
        }
        DB::run("UPDATE batch_locations SET $col = $col - ?, updated_at=NOW() WHERE batch_id=? AND route_id=?", [$qty, $batchId, $routeId]);
        $cost = (float)DB::val('SELECT landed_cost FROM item_batches WHERE id=?', [$batchId]);
        self::log($itemId, $batchId, $routeId, $cond, $type, 0, $qty, $cost, $refType, $refId, $refNo, $remarks, $customerId);
        self::refreshBatch($batchId);
    }

    /**
     * Picks batches FIFO (oldest received first) and locks them. Returns [[batch_id, qty], ...].
     * Throws UserError "Only N available for item X" when short.
     */
    public static function pickFifo(int $itemId, int $routeId, int $qty, string $cond = 'good', ?int $batchId = null): array
    {
        self::requireTx();
        $col = $cond === 'damaged' ? 'qty_damaged' : 'qty_good';
        $sql = "SELECT bl.batch_id, bl.$col q FROM batch_locations bl JOIN item_batches b ON b.id=bl.batch_id
                WHERE bl.item_id=? AND bl.route_id=? AND bl.$col > 0 AND b.status <> 'blocked'";
        $p = [$itemId, $routeId];
        if ($batchId) {
            $sql .= ' AND bl.batch_id=?';
            $p[] = $batchId;
        }
        $rows = DB::all($sql . ' ORDER BY b.received_date, b.id FOR UPDATE', $p);
        $avail = array_sum(array_map(fn($r) => (int)$r['q'], $rows));
        if ($avail < $qty) {
            $code = (string)DB::val('SELECT item_code FROM items WHERE id=?', [$itemId]);
            $where = $routeId === 0 ? 'in the warehouse' : 'on route ' . DB::val('SELECT route_code FROM routes WHERE id=?', [$routeId]);
            throw new UserError("Only $avail available for item $code $where (needed $qty).");
        }
        $parts = [];
        $left = $qty;
        foreach ($rows as $r) {
            if ($left <= 0) {
                break;
            }
            $take = min($left, (int)$r['q']);
            $parts[] = [(int)$r['batch_id'], $take];
            $left -= $take;
        }
        return $parts;
    }

    /**
     * Moves qty of an item from one place to another, FIFO by batch (or a given batch).
     * $toRoute = null removes it from stock places (e.g. placed with a customer, returned to supplier).
     * Returns the batch parts moved.
     */
    public static function transfer(int $itemId, int $qty, int $fromRoute, ?int $toRoute, string $type, string $refType, ?int $refId, ?string $refNo, array $opt = []): array
    {
        self::requireTx();
        if ($qty <= 0) {
            return [];
        }
        $fromCond = $opt['from_cond'] ?? 'good';
        $toCond = $opt['to_cond'] ?? $fromCond;
        $parts = $opt['parts'] ?? self::pickFifo($itemId, $fromRoute, $qty, $fromCond, $opt['batch_id'] ?? null);
        foreach ($parts as [$bid, $q]) {
            self::takeFrom($bid, $itemId, $fromRoute, $fromCond, $q, $opt['out_type'] ?? $type, $refType, $refId, $refNo, $opt['remarks'] ?? null, $opt['customer_id'] ?? null);
            if ($toRoute !== null) {
                self::addTo($bid, $itemId, $toRoute, $toCond, $q, $opt['in_type'] ?? $type, $refType, $refId, $refNo, null, $opt['remarks'] ?? null, $opt['customer_id'] ?? null);
            }
        }
        return $parts;
    }

    /** Warehouse/route stock value at landed cost. */
    public static function value(int $routeId = 0, string $cond = 'good'): float
    {
        $col = $cond === 'damaged' ? 'qty_damaged' : 'qty_good';
        return (float)DB::val("SELECT COALESCE(SUM(bl.$col * b.landed_cost),0) FROM batch_locations bl JOIN item_batches b ON b.id=bl.batch_id WHERE bl.route_id=?", [$routeId]);
    }
}
