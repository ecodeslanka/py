<?php
declare(strict_types=1);

/**
 * Rental availability rule (from source):
 *  - Reserved bookings may overlap each other.
 *  - Stitched / Delivered bookings block overlapping intervals.
 *  - Returned and cancelled bookings (or cancelled invoices) are excluded.
 * Date intervals are inclusive of both rent date and return date.
 */
final class RentalService
{
    public const STATUSES = ['reserved' => 'Reserved', 'stitched' => 'Stitched / Prepared', 'delivered' => 'Delivered', 'returned' => 'Returned', 'cancelled' => 'Cancelled'];
    public const EVENTS = ['deposit_received' => 'Deposit received', 'deposit_returned' => 'Deposit returned', 'nic_received' => 'NIC received', 'nic_returned' => 'NIC returned', 'status' => 'Status change', 'returned' => 'Item returned', 'damage_fee' => 'Damage / late fee'];

    public static function conflicts(int $shopId, int $rentoutItemId, string $from, string $to, ?int $excludeItemId, array $statuses): array
    {
        $params = [$shopId, $rentoutItemId, $to, $from];
        $sql = 'SELECT ii.*, i.invoice_no, c.name AS customer_name FROM invoice_items ii
                JOIN invoices i ON i.id = ii.invoice_id LEFT JOIN customers c ON c.id = i.customer_id
                WHERE ii.shop_id = ? AND ii.item_kind = "rentout" AND ii.ref_id = ? AND i.status = "active"
                  AND ii.rent_from <= ? AND ii.rent_to >= ? AND ii.rental_status IN ' . DB::in($statuses);
        $params = array_merge($params, $statuses);
        if ($excludeItemId) {
            $sql .= ' AND ii.id <> ?';
            $params[] = $excludeItemId;
        }
        return DB::all($sql . ' ORDER BY ii.rent_from', $params);
    }

    /** Throws when the booking would collide with a blocking (stitched/delivered) booking. */
    public static function assertAvailable(int $shopId, int $rentoutItemId, string $from, string $to, ?int $excludeItemId, string $forStatus): void
    {
        $blocking = self::conflicts($shopId, $rentoutItemId, $from, $to, $excludeItemId, ['stitched', 'delivered']);
        if ($blocking) {
            $c = $blocking[0];
            throw new DomainException(sprintf('Item is not available: already %s on %s (%s to %s).', $c['rental_status'], $c['invoice_no'], dmy($c['rent_from']), dmy($c['rent_to'])));
        }
    }

    public static function addEvent(int $itemId, string $type, float $amount = 0, string $notes = ''): void
    {
        $item = DB::one('SELECT shop_id, invoice_id FROM invoice_items WHERE id = ?', [$itemId]);
        DB::insert('rental_events', [
            'shop_id' => $item['shop_id'], 'invoice_id' => $item['invoice_id'], 'invoice_item_id' => $itemId,
            'event_type' => $type, 'amount' => round($amount, 2), 'notes' => mb_substr($notes, 0, 255) ?: null,
            'actor_id' => $_SESSION['user_id'] ?? null, 'created_at' => now(),
        ]);
    }

    public static function changeStatus(int $itemId, string $status, string $condition = '', string $notes = ''): void
    {
        if (!isset(self::STATUSES[$status])) {
            throw new DomainException('Invalid rental status.');
        }
        DB::tx(function () use ($itemId, $status, $condition, $notes) {
            $item = self::lockItem($itemId);
            if ($item['rental_status'] === $status) {
                return;
            }
            if (in_array($item['rental_status'], ['returned', 'cancelled'], true)) {
                throw new DomainException('This booking is already ' . $item['rental_status'] . '.');
            }
            if (in_array($status, ['stitched', 'delivered'], true)) {
                self::assertAvailable((int)$item['shop_id'], (int)$item['ref_id'], $item['rent_from'], $item['rent_to'], (int)$item['id'], $status);
            }
            $upd = ['rental_status' => $status, 'updated_at' => now()];
            if ($status === 'returned') {
                $upd['returned_at'] = now();
                $upd['item_condition'] = mb_substr($condition, 0, 255) ?: $item['item_condition'];
                if ($condition !== '') {
                    DB::update('rentout_items', ['item_condition' => mb_substr($condition, 0, 100)], 'id = ?', [$item['ref_id']]);
                }
            }
            DB::update('invoice_items', $upd, 'id = ?', [$itemId]);
            self::addEvent($itemId, $status === 'returned' ? 'returned' : 'status', 0, trim(self::STATUSES[$status] . '. ' . $notes . ($condition ? ' Condition: ' . $condition : '')));
            Audit::log('rental.status', 'invoice_item', $itemId, ['status' => $status]);
        });
    }

    public static function recordEvent(int $itemId, string $type, float $amount, string $notes): void
    {
        if (!in_array($type, ['deposit_received', 'deposit_returned', 'nic_received', 'nic_returned', 'damage_fee'], true)) {
            throw new DomainException('Invalid rental event.');
        }
        if ($type === 'nic_received' || $type === 'nic_returned') {
            // NIC custody belongs to the invoice, not the individual item.
            $item = self::lockItem($itemId);
            InvoiceService::setNic((int)$item['invoice_id'], $type === 'nic_received' ? 'received' : 'returned', $notes);
            return;
        }
        DB::tx(function () use ($itemId, $type, $amount, $notes) {
            $item = self::lockItem($itemId);
            $state = self::custody($itemId);
            if ($type === 'deposit_returned' && $amount > $state['deposit_held'] + 0.001) {
                throw new DomainException('Cannot return more deposit than is held (' . money($state['deposit_held']) . ').');
            }
            if ($type === 'deposit_received' && $amount <= 0) {
                throw new DomainException('Enter the deposit amount received.');
            }
            if ($type === 'deposit_returned' && $amount <= 0) {
                throw new DomainException('Enter the deposit amount returned.');
            }
            if ($type === 'damage_fee' && $amount <= 0) {
                throw new DomainException('Enter the fee amount.');
            }
            self::addEvent((int)$item['id'], $type, $amount, $notes);
            Audit::log('rental.' . $type, 'invoice_item', $itemId, ['amount' => $amount]);
        });
    }

    /**
     * Custody for one rental line: deposit received/returned (per item, with the latest timestamps)
     * and the invoice-level NIC state.
     */
    public static function custody(int $itemId): array
    {
        $rows = DB::all('SELECT event_type, amount, created_at FROM rental_events WHERE invoice_item_id = ? ORDER BY id', [$itemId]);
        $in = $out = 0.0;
        $inAt = $outAt = null;
        foreach ($rows as $r) {
            if ($r['event_type'] === 'deposit_received') { $in += (float)$r['amount']; $inAt = $r['created_at']; }
            if ($r['event_type'] === 'deposit_returned') { $out += (float)$r['amount']; $outAt = $r['created_at']; }
        }
        $nic = DB::one('SELECT i.nic_received_at, i.nic_returned_at FROM invoice_items ii JOIN invoices i ON i.id = ii.invoice_id WHERE ii.id = ?', [$itemId]);
        return [
            'deposit_received' => round($in, 2), 'deposit_returned' => round($out, 2), 'deposit_held' => round($in - $out, 2),
            'received_at' => $inAt, 'returned_at' => $outAt,
            'nic_held' => $nic && $nic['nic_received_at'] && !$nic['nic_returned_at'],
        ];
    }

    /** Bookings of one rentout catalogue item that touch a year, for the booking calendar. */
    public static function yearBookings(int $shopId, int $rentoutItemId, int $year): array
    {
        $from = sprintf('%04d-01-01', $year);
        $to = sprintf('%04d-12-31', $year);
        return DB::all(
            'SELECT ii.id, ii.rent_from, ii.rent_to, ii.rental_status, i.id AS invoice_id, i.invoice_no, c.name AS customer_name
             FROM invoice_items ii JOIN invoices i ON i.id = ii.invoice_id LEFT JOIN customers c ON c.id = i.customer_id
             WHERE ii.shop_id = ? AND ii.item_kind = "rentout" AND ii.ref_id = ? AND i.status = "active"
               AND ii.rental_status IN ("reserved","stitched","delivered","returned") AND ii.rent_from <= ? AND ii.rent_to >= ?
             ORDER BY ii.rent_from',
            [$shopId, $rentoutItemId, $to, $from]
        );
    }

    private static function lockItem(int $itemId): array
    {
        $item = DB::one('SELECT ii.*, i.branch_id, i.status AS invoice_status FROM invoice_items ii JOIN invoices i ON i.id = ii.invoice_id
                         WHERE ii.id = ? AND ii.shop_id = ? AND ii.item_kind = "rentout" FOR UPDATE', [$itemId, Tenant::shopId()]);
        if (!$item || !Tenant::branchAllowed($item['branch_id'])) {
            throw new DomainException('Rental booking not found.');
        }
        return $item;
    }
}
