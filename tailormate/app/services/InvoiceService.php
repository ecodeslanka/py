<?php
declare(strict_types=1);

final class InvoiceService
{
    public const TYPES = [
        'SO' => 'Sales Order', 'SUB' => 'Sub Order', 'FF' => 'First Fit-on',
        'RO' => 'Rentout', 'RM' => 'Ready Made', 'MAT' => 'Material',
    ];
    public const TAILORING_TYPES = ['SO', 'SUB', 'FF'];
    public const PAYMENT_METHODS = ['cash' => 'Cash', 'card' => 'Card', 'bank' => 'Bank transfer', 'cheque' => 'Cheque', 'online' => 'Online / Mobile', 'other' => 'Other'];

    public static function prefix(string $type): string
    {
        $p = trim((string)Tenant::pref('prefix_' . $type, ''));
        return $p !== '' ? $p : $type;
    }

    /** Allocate the next invoice number for shop/type/year inside the current transaction. */
    public static function nextNumber(int $shopId, string $type, string $date): string
    {
        $year = (int)substr($date, 0, 4);
        DB::run(
            'INSERT INTO invoice_sequences (shop_id, invoice_type, seq_year, last_no) VALUES (?, ?, ?, LAST_INSERT_ID(1))
             ON DUPLICATE KEY UPDATE last_no = LAST_INSERT_ID(last_no + 1)',
            [$shopId, $type, $year]
        );
        $n = (int)DB::value('SELECT LAST_INSERT_ID()');
        return sprintf('%s-%d-%05d', self::prefix($type), $year, $n);
    }

    public static function pendingStatusId(int $shopId): ?int
    {
        $id = DB::value('SELECT id FROM statuses WHERE shop_id = ? AND status = "active" ORDER BY is_pending DESC, sort_order, id LIMIT 1', [$shopId]);
        return $id ? (int)$id : null;
    }

    public static function discountAmount(float $subtotal, string $type, float $value): float
    {
        if ($value < 0) {
            throw new DomainException('Discount cannot be negative.');
        }
        $amount = $type === 'percent' ? round($subtotal * min($value, 100) / 100, 2) : round($value, 2);
        if ($amount > $subtotal + 0.001) {
            throw new DomainException('Discount cannot exceed the subtotal (' . money($subtotal) . ').');
        }
        return $amount;
    }

    /**
     * Create an invoice in one transaction.
     * $d keys: type, branch_id, customer_id, invoice_date, delivery_date, fitting_date, rent_date, return_date,
     * salesperson_id, discount_type, discount_value, notes, staff_notes, idem, items[], materials[], payment[],
     * deposit_received(bool), nic_received(bool)
     */
    public static function create(array $d): int
    {
        $shopId = (int)Tenant::shopId();
        $type = (string)$d['type'];
        if (!isset(self::TYPES[$type])) {
            throw new DomainException('Unknown invoice type.');
        }
        $branchId = (int)$d['branch_id'];
        if (!Tenant::branchAllowed($branchId)) {
            throw new DomainException('You are not assigned to the selected branch.');
        }
        if (!empty($d['idem'])) {
            $existing = DB::value('SELECT id FROM invoices WHERE idempotency_key = ?', [$d['idem']]);
            if ($existing) {
                return (int)$existing;
            }
        }
        $customerId = Tenant::ref('customers', $d['customer_id'] ?? 0);
        if (!$customerId && $type !== 'RM' && $type !== 'MAT') {
            throw new DomainException('Please select or add a customer.');
        }
        $salesId = Tenant::ref('shop_users', $d['salesperson_id'] ?? 0);
        $items = array_values(array_filter($d['items'] ?? [], fn($i) => !empty($i['ref_id']) || trim((string)($i['description'] ?? '')) !== ''));
        $materials = array_values(array_filter($d['materials'] ?? [], fn($m) => !empty($m['material_id']) && (float)($m['qty'] ?? 0) > 0));
        if (!$items && !$materials) {
            throw new DomainException('Add at least one item to the invoice.');
        }
        $invoiceDate = $d['invoice_date'] ?: today();

        return DB::tx(function () use ($d, $shopId, $type, $branchId, $customerId, $salesId, $items, $materials, $invoiceDate) {
            $ts = now();
            $uid = Auth::id();
            $pendingId = in_array($type, self::TAILORING_TYPES, true) ? self::pendingStatusId($shopId) : null;
            $invoiceNo = self::nextNumber($shopId, $type, $invoiceDate);

            $invoiceId = DB::insert('invoices', [
                'shop_id' => $shopId, 'branch_id' => $branchId, 'customer_id' => $customerId, 'invoice_type' => $type,
                'invoice_no' => $invoiceNo, 'parent_invoice_id' => !empty($d['parent_invoice_id']) ? Tenant::ref('invoices', $d['parent_invoice_id']) : null,
                'invoice_date' => $invoiceDate,
                'delivery_date' => $d['delivery_date'] ?: null, 'fitting_date' => $d['fitting_date'] ?: null,
                'rent_date' => $d['rent_date'] ?: null, 'return_date' => $d['return_date'] ?: null,
                'salesperson_id' => $salesId, 'discount_type' => $d['discount_type'] === 'percent' ? 'percent' : 'fixed',
                'discount_value' => max(0, (float)$d['discount_value']), 'notes' => $d['notes'] ?: null, 'staff_notes' => $d['staff_notes'] ?: null,
                'idempotency_key' => $d['idem'] ?: null, 'created_by' => $uid, 'created_at' => $ts,
            ]);

            foreach ($items as $i => $it) {
                self::addItem($invoiceId, $shopId, $branchId, $type, $it, $pendingId, $d, $i + 1);
            }
            foreach ($materials as $m) {
                $matId = (int)Tenant::ref('materials', $m['material_id']);
                $mat = DB::one('SELECT * FROM materials WHERE id = ?', [$matId]);
                $q = round((float)$m['qty'], 3);
                $price = isset($m['unit_price']) && $m['unit_price'] !== '' ? round((float)$m['unit_price'], 2) : (float)$mat['selling_price'];
                $mid = DB::insert('invoice_materials', [
                    'shop_id' => $shopId, 'invoice_id' => $invoiceId, 'invoice_item_id' => null, 'material_id' => $matId,
                    'qty' => $q, 'unit_price' => $price, 'amount' => round($q * $price, 2), 'created_at' => $ts,
                ]);
                // Standalone invoice materials deduct immediately.
                InventoryService::applySource($shopId, $branchId, 'invoice_materials', $mid, 'material', $matId, $q, 'sale', $price, $invoiceNo);
            }

            self::recalc($invoiceId);

            if (!empty($d['deposit_received']) || !empty($d['nic_received'])) {
                foreach (DB::all('SELECT id, deposit FROM invoice_items WHERE invoice_id = ? AND item_kind = "rentout"', [$invoiceId]) as $ri) {
                    if (!empty($d['deposit_received']) && (float)$ri['deposit'] > 0) {
                        RentalService::addEvent((int)$ri['id'], 'deposit_received', (float)$ri['deposit'], 'Received at booking');
                    }
                    if (!empty($d['nic_received'])) {
                        RentalService::addEvent((int)$ri['id'], 'nic_received', 0, 'NIC received at booking');
                    }
                }
            }

            $pay = $d['payment'] ?? [];
            if ((float)($pay['amount'] ?? 0) > 0) {
                PaymentService::add($invoiceId, (float)$pay['amount'], (string)($pay['method'] ?? 'cash'), $pay['reference'] ?? null, null, $d['idem'] ? $d['idem'] . '-p' : null);
            }
            Audit::log('invoice.created', 'invoice', $invoiceId, ['no' => $invoiceNo, 'type' => $type]);
            return $invoiceId;
        });
    }

    private static function addItem(int $invoiceId, int $shopId, int $branchId, string $type, array $it, ?int $pendingId, array $d, int $line): void
    {
        $ts = now();
        $qtyV = round(max(0.001, (float)($it['qty'] ?? 1)), 3);
        $price = round(max(0, (float)($it['unit_price'] ?? 0)), 2);
        $row = [
            'shop_id' => $shopId, 'invoice_id' => $invoiceId, 'qty' => $qtyV, 'unit_price' => $price,
            'amount' => round($qtyV * $price, 2), 'notes' => trim((string)($it['notes'] ?? '')) ?: null, 'created_at' => $ts,
        ];
        $measurements = [];
        $linkedMaterials = [];

        if (in_array($type, self::TAILORING_TYPES, true)) {
            $refId = Tenant::ref('tailoring_items', $it['ref_id'] ?? 0);
            $cat = $refId ? DB::one('SELECT * FROM tailoring_items WHERE id = ?', [$refId]) : null;
            $row['item_kind'] = $refId ? 'tailoring' : 'custom';
            $row['ref_id'] = $refId;
            $row['description'] = trim((string)($it['description'] ?? '')) ?: ($cat['name'] ?? 'Item');
            $row['status_id'] = $pendingId;
            $row['item_date'] = self::date($it['item_date'] ?? null) ?? ($d['delivery_date'] ?: null);
            $row['tailor_id'] = self::worker($it['tailor_id'] ?? 0);
            $row['cutter_id'] = self::worker($it['cutter_id'] ?? 0);
            $row['tailor_amount'] = $row['tailor_id'] ? round(isset($it['tailor_amount']) && $it['tailor_amount'] !== '' ? (float)$it['tailor_amount'] : (float)($cat['tailor_rate'] ?? 0) * $qtyV, 2) : 0;
            $row['cutter_amount'] = $row['cutter_id'] ? round(isset($it['cutter_amount']) && $it['cutter_amount'] !== '' ? (float)$it['cutter_amount'] : (float)($cat['cutter_rate'] ?? 0) * $qtyV, 2) : 0;
            foreach ((array)($it['m'] ?? []) as $name => $value) {
                $name = trim((string)$name);
                $value = trim((string)$value);
                if ($name !== '' && $value !== '') {
                    $measurements[mb_substr($name, 0, 80)] = mb_substr($value, 0, 80);
                }
            }
            foreach ((array)($it['mats'] ?? []) as $m) {
                if (!empty($m['material_id']) && (float)($m['qty'] ?? 0) > 0) {
                    $linkedMaterials[] = $m;
                }
            }
        } elseif ($type === 'RO') {
            $refId = (int)Tenant::ref('rentout_items', $it['ref_id'] ?? 0);
            if (!$refId) {
                throw new DomainException('Select a rentout item on line ' . $line . '.');
            }
            $cat = DB::one('SELECT * FROM rentout_items WHERE id = ?', [$refId]);
            $from = self::date($it['rent_from'] ?? null) ?? ($d['rent_date'] ?: null);
            $to = self::date($it['rent_to'] ?? null) ?? ($d['return_date'] ?: null);
            if (!$from || !$to || $to < $from) {
                throw new DomainException('Line ' . $line . ': a valid rent date and return date are required.');
            }
            RentalService::assertAvailable($shopId, $refId, $from, $to, null, 'reserved');
            $row += [
                'item_kind' => 'rentout', 'ref_id' => $refId, 'description' => $cat['name'] . ($cat['size'] ? ' (' . $cat['size'] . ')' : ''),
                'rent_from' => $from, 'rent_to' => $to, 'item_date' => $d['fitting_date'] ?: null,
                'deposit' => round(max(0, isset($it['deposit']) && $it['deposit'] !== '' ? (float)$it['deposit'] : (float)$cat['deposit']), 2),
                'rental_status' => 'reserved', 'item_condition' => $cat['item_condition'],
            ];
        } elseif ($type === 'RM') {
            $refId = (int)Tenant::ref('readymade_items', $it['ref_id'] ?? 0);
            if (!$refId) {
                throw new DomainException('Select a ready-made item on line ' . $line . '.');
            }
            $cat = DB::one('SELECT * FROM readymade_items WHERE id = ?', [$refId]);
            $row += ['item_kind' => 'readymade', 'ref_id' => $refId, 'description' => $cat['name'] . ($cat['size'] ? ' (' . $cat['size'] . ')' : '')];
        } else { // MAT
            $refId = (int)Tenant::ref('materials', $it['ref_id'] ?? 0);
            if (!$refId) {
                throw new DomainException('Select a material on line ' . $line . '.');
            }
            $cat = DB::one('SELECT * FROM materials WHERE id = ?', [$refId]);
            $row += ['item_kind' => 'material', 'ref_id' => $refId, 'description' => $cat['name']];
        }

        $itemId = DB::insert('invoice_items', $row);
        $invoiceNo = (string)DB::value('SELECT invoice_no FROM invoices WHERE id = ?', [$invoiceId]);

        foreach ($measurements as $name => $value) {
            DB::insert('invoice_item_measurements', ['invoice_item_id' => $itemId, 'name' => $name, 'value' => $value]);
        }
        foreach ($linkedMaterials as $m) {
            $matId = (int)Tenant::ref('materials', $m['material_id']);
            $mat = DB::one('SELECT selling_price FROM materials WHERE id = ?', [$matId]);
            $q = round((float)$m['qty'], 3);
            $p = isset($m['unit_price']) && $m['unit_price'] !== '' ? round((float)$m['unit_price'], 2) : (float)$mat['selling_price'];
            DB::insert('invoice_materials', [
                'shop_id' => $shopId, 'invoice_id' => $invoiceId, 'invoice_item_id' => $itemId, 'material_id' => $matId,
                'qty' => $q, 'unit_price' => $p, 'amount' => round($q * $p, 2), 'created_at' => $ts,
            ]);
            // Linked materials are deducted when the item leaves Pending (see ProductionService).
        }
        if ($row['item_kind'] === 'readymade' || $row['item_kind'] === 'material') {
            InventoryService::applySource($shopId, $branchId, 'invoice_items', $itemId, $row['item_kind'], (int)$row['ref_id'], $qtyV, 'sale', $price, $invoiceNo);
        }
        if (in_array($type, self::TAILORING_TYPES, true)) {
            DB::insert('invoice_status_logs', [
                'shop_id' => $shopId, 'invoice_id' => $invoiceId, 'invoice_item_id' => $itemId, 'from_status_id' => null,
                'to_status_id' => $pendingId, 'tailor_id' => $row['tailor_id'], 'cutter_id' => $row['cutter_id'],
                'tailor_amount' => $row['tailor_amount'], 'cutter_amount' => $row['cutter_amount'],
                'notes' => 'Item created', 'actor_id' => Auth::id(), 'created_at' => $ts,
            ]);
        }
        if ($type === 'RO') {
            RentalService::addEvent($itemId, 'status', 0, 'Reserved');
        }
    }

    private static function worker($id): ?int
    {
        return Tenant::ref('shop_users', $id);
    }

    private static function date($v): ?string
    {
        $v = (string)$v;
        return preg_match('/^\d{4}-\d{2}-\d{2}$/', $v) && strtotime($v) ? $v : null;
    }

    /** Recompute subtotal, discount, total, paid and balance from rows. */
    public static function recalc(int $invoiceId): array
    {
        $inv = DB::one('SELECT * FROM invoices WHERE id = ? FOR UPDATE', [$invoiceId]);
        $items = (float)DB::value('SELECT COALESCE(SUM(amount),0) FROM invoice_items WHERE invoice_id = ?', [$invoiceId]);
        $mats = (float)DB::value('SELECT COALESCE(SUM(amount),0) FROM invoice_materials WHERE invoice_id = ?', [$invoiceId]);
        $deposit = (float)DB::value('SELECT COALESCE(SUM(deposit),0) FROM invoice_items WHERE invoice_id = ?', [$invoiceId]);
        $subtotal = round($items + $mats, 2);
        $discount = self::discountAmount($subtotal, $inv['discount_type'], (float)$inv['discount_value']);
        $total = round($subtotal - $discount, 2);
        $paid = round((float)DB::value('SELECT COALESCE(SUM(amount),0) FROM invoice_payments WHERE invoice_id = ?', [$invoiceId]), 2);
        $data = [
            'subtotal' => $subtotal, 'discount_amount' => $discount, 'total' => $total, 'paid' => $paid,
            'balance' => round($total - $paid, 2), 'deposit_total' => $deposit, 'updated_at' => now(),
        ];
        DB::update('invoices', $data, 'id = ?', [$invoiceId]);
        return $data;
    }

    public static function updateHeader(int $invoiceId, array $d): void
    {
        DB::tx(function () use ($invoiceId, $d) {
            $inv = DB::one('SELECT * FROM invoices WHERE id = ? FOR UPDATE', [$invoiceId]);
            if ($inv['status'] !== 'active') {
                throw new DomainException('Cancelled invoices cannot be edited.');
            }
            $upd = [
                'customer_id' => Tenant::ref('customers', $d['customer_id'] ?? $inv['customer_id']) ?? $inv['customer_id'],
                'invoice_date' => $d['invoice_date'] ?: $inv['invoice_date'],
                'delivery_date' => $d['delivery_date'] ?: null, 'fitting_date' => $d['fitting_date'] ?: null,
                'rent_date' => $d['rent_date'] ?: null, 'return_date' => $d['return_date'] ?: null,
                'salesperson_id' => Tenant::ref('shop_users', $d['salesperson_id'] ?? 0),
                'discount_type' => ($d['discount_type'] ?? '') === 'percent' ? 'percent' : 'fixed',
                'discount_value' => max(0, (float)($d['discount_value'] ?? 0)),
                'notes' => $d['notes'] ?: null, 'staff_notes' => $d['staff_notes'] ?: null, 'updated_by' => Auth::id(),
            ];
            DB::update('invoices', $upd, 'id = ?', [$invoiceId]);
            foreach ((array)($d['items'] ?? []) as $itemId => $it) {
                $item = DB::one('SELECT * FROM invoice_items WHERE id = ? AND invoice_id = ?', [(int)$itemId, $invoiceId]);
                if (!$item) {
                    continue;
                }
                DB::update('invoice_items', [
                    'item_date' => self::date($it['item_date'] ?? null) ?? $item['item_date'],
                    'notes' => trim((string)($it['notes'] ?? '')) ?: null, 'updated_at' => now(),
                ], 'id = ?', [$item['id']]);
                if (isset($it['m']) && is_array($it['m'])) {
                    DB::run('DELETE FROM invoice_item_measurements WHERE invoice_item_id = ?', [$item['id']]);
                    foreach ($it['m'] as $name => $value) {
                        if (trim((string)$name) !== '' && trim((string)$value) !== '') {
                            DB::insert('invoice_item_measurements', ['invoice_item_id' => $item['id'], 'name' => mb_substr(trim((string)$name), 0, 80), 'value' => mb_substr(trim((string)$value), 0, 80)]);
                        }
                    }
                }
            }
            $totals = self::recalc($invoiceId);
            if ($totals['total'] < $totals['paid'] - 0.001) {
                throw new DomainException('The new total (' . money($totals['total']) . ') is lower than the amount already paid. Reverse a payment first.');
            }
            Audit::log('invoice.updated', 'invoice', $invoiceId, ['no' => $inv['invoice_no']]);
        });
    }

    public static function cancel(int $invoiceId, string $reason): void
    {
        if (trim($reason) === '') {
            throw new DomainException('A cancellation reason is required.');
        }
        DB::tx(function () use ($invoiceId, $reason) {
            $inv = DB::one('SELECT * FROM invoices WHERE id = ? FOR UPDATE', [$invoiceId]);
            if ($inv['status'] === 'cancelled') {
                throw new DomainException('This invoice is already cancelled.');
            }
            $label = 'Cancel ' . $inv['invoice_no'];
            foreach (DB::all('SELECT * FROM invoice_items WHERE invoice_id = ?', [$invoiceId]) as $it) {
                if (in_array($it['item_kind'], ['readymade', 'material'], true)) {
                    InventoryService::reverseSource((int)$inv['shop_id'], (int)$inv['branch_id'], 'invoice_items', (int)$it['id'], $it['item_kind'], (int)$it['ref_id'], (float)$it['qty'], $label);
                }
                if ($it['item_kind'] === 'rentout' && !in_array($it['rental_status'], ['returned', 'cancelled'], true)) {
                    DB::update('invoice_items', ['rental_status' => 'cancelled', 'updated_at' => now()], 'id = ?', [$it['id']]);
                    RentalService::addEvent((int)$it['id'], 'status', 0, 'Cancelled with invoice');
                }
            }
            foreach (DB::all('SELECT * FROM invoice_materials WHERE invoice_id = ?', [$invoiceId]) as $m) {
                InventoryService::reverseSource((int)$inv['shop_id'], (int)$inv['branch_id'], 'invoice_materials', (int)$m['id'], 'material', (int)$m['material_id'], (float)$m['qty'], $label);
            }
            DB::update('invoices', [
                'status' => 'cancelled', 'cancel_reason' => mb_substr($reason, 0, 255), 'cancelled_by' => Auth::id(), 'cancelled_at' => now(),
            ], 'id = ?', [$invoiceId]);
            Audit::log('invoice.cancelled', 'invoice', $invoiceId, ['no' => $inv['invoice_no'], 'reason' => $reason]);
        });
    }

    /** Full invoice with lines for view/print. */
    public static function load(int $invoiceId): array
    {
        $inv = DB::one(
            'SELECT i.*, c.name AS customer_name, c.mobile AS customer_mobile, c.nic AS customer_nic, c.address AS customer_address,
                    b.name AS branch_name, b.address AS branch_address, b.phone AS branch_phone, u.name AS salesperson_name,
                    cu.name AS created_by_name, xu.name AS cancelled_by_name, p.invoice_no AS parent_no
             FROM invoices i
             LEFT JOIN customers c ON c.id = i.customer_id
             JOIN branches b ON b.id = i.branch_id
             LEFT JOIN shop_users su ON su.id = i.salesperson_id LEFT JOIN users u ON u.id = su.user_id
             LEFT JOIN users cu ON cu.id = i.created_by LEFT JOIN users xu ON xu.id = i.cancelled_by
             LEFT JOIN invoices p ON p.id = i.parent_invoice_id
             WHERE i.id = ?',
            [$invoiceId]
        );
        $items = DB::all(
            'SELECT ii.*, s.name AS status_name, s.color AS status_color, s.is_pending,
                    tu.name AS tailor_name, cu.name AS cutter_name
             FROM invoice_items ii
             LEFT JOIN statuses s ON s.id = ii.status_id
             LEFT JOIN shop_users ts ON ts.id = ii.tailor_id LEFT JOIN users tu ON tu.id = ts.user_id
             LEFT JOIN shop_users cs ON cs.id = ii.cutter_id LEFT JOIN users cu ON cu.id = cs.user_id
             WHERE ii.invoice_id = ? ORDER BY ii.id',
            [$invoiceId]
        );
        $ids = array_column($items, 'id');
        $meas = $ids ? DB::all('SELECT * FROM invoice_item_measurements WHERE invoice_item_id IN ' . DB::in($ids) . ' ORDER BY id', $ids) : [];
        foreach ($items as &$it) {
            $it['measurements'] = array_values(array_filter($meas, fn($m) => (int)$m['invoice_item_id'] === (int)$it['id']));
        }
        unset($it);
        $materials = DB::all(
            'SELECT im.*, m.name AS material_name, m.unit FROM invoice_materials im JOIN materials m ON m.id = im.material_id WHERE im.invoice_id = ? ORDER BY im.id',
            [$invoiceId]
        );
        $payments = DB::all(
            'SELECT p.*, u.name AS created_by_name FROM invoice_payments p LEFT JOIN users u ON u.id = p.created_by WHERE p.invoice_id = ? ORDER BY p.paid_at, p.id',
            [$invoiceId]
        );
        return ['invoice' => $inv, 'items' => $items, 'materials' => $materials, 'payments' => $payments];
    }
}
