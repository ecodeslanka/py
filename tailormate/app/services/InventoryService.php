<?php
declare(strict_types=1);

/**
 * Branch stock ledger. Every change is a stock_movements row; balances are
 * locked (SELECT ... FOR UPDATE) so concurrent sales cannot oversell.
 */
final class InventoryService
{
    public const REASONS = ['receipt' => 'Receipt', 'sale' => 'Sale', 'consumption' => 'Consumption', 'adjustment' => 'Adjustment', 'reversal' => 'Reversal', 'transfer' => 'Transfer'];

    /**
     * @param float $delta positive = stock in, negative = stock out
     * @return int movement id
     */
    public static function move(int $shopId, int $branchId, string $type, int $itemId, float $delta, string $reason,
                                ?string $sourceType = null, ?int $sourceId = null, ?float $unitPrice = null,
                                ?string $notes = null, ?string $refKey = null): int
    {
        if (!in_array($type, ['material', 'readymade'], true)) {
            throw new DomainException('Invalid stock item type.');
        }
        return DB::tx(function () use ($shopId, $branchId, $type, $itemId, $delta, $reason, $sourceType, $sourceId, $unitPrice, $notes, $refKey) {
            DB::run(
                'INSERT IGNORE INTO stock_balances (shop_id, branch_id, item_type, item_id, qty, updated_at) VALUES (?, ?, ?, ?, 0, ?)',
                [$shopId, $branchId, $type, $itemId, now()]
            );
            $bal = DB::one(
                'SELECT id, qty FROM stock_balances WHERE branch_id = ? AND item_type = ? AND item_id = ? FOR UPDATE',
                [$branchId, $type, $itemId]
            );
            $newQty = round((float)$bal['qty'] + $delta, 3);
            if ($delta < 0 && $newQty < 0) {
                $name = self::itemName($type, $itemId);
                throw new DomainException(sprintf('Insufficient stock for "%s". Available: %s, required: %s.', $name, qty($bal['qty']), qty(-$delta)));
            }
            DB::update('stock_balances', ['qty' => $newQty, 'updated_at' => now()], 'id = ?', [$bal['id']]);
            try {
                return DB::insert('stock_movements', [
                    'shop_id' => $shopId, 'branch_id' => $branchId, 'item_type' => $type, 'item_id' => $itemId,
                    'qty' => $delta, 'balance_after' => $newQty, 'reason' => $reason, 'unit_price' => $unitPrice,
                    'source_type' => $sourceType, 'source_id' => $sourceId, 'ref_key' => $refKey, 'notes' => $notes,
                    'actor_id' => $_SESSION['user_id'] ?? null, 'created_at' => now(),
                ]);
            } catch (PDOException $e) {
                if ($refKey && str_contains($e->getMessage(), 'uq_sm_ref')) {
                    throw new DomainException('This stock movement has already been applied.');
                }
                throw $e;
            }
        });
    }

    public static function itemName(string $type, int $id): string
    {
        $table = $type === 'material' ? 'materials' : 'readymade_items';
        return (string)(DB::value('SELECT name FROM ' . $table . ' WHERE id = ?', [$id]) ?? ('#' . $id));
    }

    public static function balance(int $branchId, string $type, int $itemId): float
    {
        return (float)(DB::value('SELECT qty FROM stock_balances WHERE branch_id = ? AND item_type = ? AND item_id = ?', [$branchId, $type, $itemId]) ?? 0);
    }

    /** Deduct stock for a source row once; sets stock_applied flag. */
    public static function applySource(int $shopId, int $branchId, string $table, int $rowId, string $type, int $itemId, float $qty, string $reason, ?float $unitPrice, string $label): void
    {
        $row = DB::one('SELECT stock_applied FROM `' . $table . '` WHERE id = ? FOR UPDATE', [$rowId]);
        if (!$row || (int)$row['stock_applied'] === 1 || $qty <= 0) {
            return;
        }
        $seq = (int)DB::value('SELECT COUNT(*) FROM stock_movements WHERE source_type = ? AND source_id = ?', [$table, $rowId]);
        self::move($shopId, $branchId, $type, $itemId, -$qty, $reason, $table, $rowId, $unitPrice, $label, $table . ':' . $rowId . ':apply:' . $seq);
        DB::update($table, ['stock_applied' => 1], 'id = ?', [$rowId]);
    }

    /** Reverse a previously applied deduction once; clears stock_applied flag. */
    public static function reverseSource(int $shopId, int $branchId, string $table, int $rowId, string $type, int $itemId, float $qty, string $label): void
    {
        $row = DB::one('SELECT stock_applied FROM `' . $table . '` WHERE id = ? FOR UPDATE', [$rowId]);
        if (!$row || (int)$row['stock_applied'] !== 1 || $qty <= 0) {
            return;
        }
        $seq = (int)DB::value('SELECT COUNT(*) FROM stock_movements WHERE source_type = ? AND source_id = ?', [$table, $rowId]);
        self::move($shopId, $branchId, $type, $itemId, $qty, 'reversal', $table, $rowId, null, $label, $table . ':' . $rowId . ':reverse:' . $seq);
        DB::update($table, ['stock_applied' => 0], 'id = ?', [$rowId]);
    }
}
