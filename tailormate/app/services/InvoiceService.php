<?php
declare(strict_types=1);

/**
 * Invoices: create, full edit, cancel, delete, NIC custody and loading.
 * All writes run in one transaction; stock and rental side effects are applied
 * or reversed exactly once through InventoryService source flags.
 */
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

    /** Payment rows from the save dialog: [{method, paid_at, amount, reference}], empty rows dropped. */
    public static function paymentRows(array $rows): array
    {
        $out = [];
        foreach ($rows as $r) {
            if (!is_array($r) || round((float)($r['amount'] ?? 0), 2) <= 0) {
                continue;
            }
            $date = self::date($r['paid_at'] ?? null) ?? today();
            if ($date > today()) {
                throw new DomainException('A payment date cannot be in the future.');
            }
            $out[] = [
                'method' => isset(self::PAYMENT_METHODS[$r['method'] ?? '']) ? (string)$r['method'] : 'cash',
                'paid_at' => self::paidAt($date),
                'amount' => round((float)$r['amount'], 2),
                'reference' => trim((string)($r['reference'] ?? '')) ?: null,
            ];
        }
        return $out;
    }

    /** A receipt dated today keeps the current time; a back-dated receipt is stamped at midday. */
    public static function paidAt(string $date): string
    {
        return $date === today() ? now() : $date . ' 12:00:00';
    }

    /**
     * Create an invoice in one transaction.
     * $d keys: type, branch_id, customer_id, parent_invoice_id, invoice_date, delivery_date, fitting_date, rent_date,
     * return_date, salesperson_id, discount_type, discount_value, notes, staff_notes, idem, items[], materials[],
     * payments[] (method, paid_at, amount, reference), deposit_received(bool), nic_received(bool)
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
        $items = self::lines($d['items'] ?? []);
        $materials = self::matLines($d['materials'] ?? []);
        if (!$items && !$materials) {
            throw new DomainException('Add at least one item to the invoice.');
        }
        $payments = self::paymentRows($d['payments'] ?? []);
        $invoiceDate = $d['invoice_date'] ?: today();

        return DB::tx(function () use ($d, $shopId, $type, $branchId, $customerId, $salesId, $items, $materials, $payments, $invoiceDate) {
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
                'nic_received_at' => $type === 'RO' && !empty($d['nic_received']) ? $ts : null,
                'idempotency_key' => $d['idem'] ?: null, 'created_by' => $uid, 'created_at' => $ts,
            ]);

            foreach ($items as $i => $it) {
                self::addItem($invoiceId, $shopId, $branchId, $type, $it, $pendingId, $d, $i + 1);
            }
            foreach ($materials as $m) {
                self::addStandaloneMaterial($invoiceId, $shopId, $branchId, $m, $invoiceNo);
            }

            self::recalc($invoiceId);

            if ($type === 'RO') {
                $first = true;
                foreach (DB::all('SELECT id, deposit FROM invoice_items WHERE invoice_id = ? AND item_kind = "rentout" ORDER BY id', [$invoiceId]) as $ri) {
                    if (!empty($d['deposit_received']) && (float)$ri['deposit'] > 0) {
                        RentalService::addEvent((int)$ri['id'], 'deposit_received', (float)$ri['deposit'], 'Received at booking');
                    }
                    if ($first && !empty($d['nic_received'])) {
                        RentalService::addEvent((int)$ri['id'], 'nic_received', 0, 'Customer NIC received at booking');
                    }
                    $first = false;
                }
            }

            foreach ($payments as $k => $p) {
                PaymentService::add($invoiceId, $p['amount'], $p['method'], $p['reference'], $p['paid_at'], $d['idem'] ? $d['idem'] . '-p' . $k : null);
            }
            Audit::log('invoice.created', 'invoice', $invoiceId, ['no' => $invoiceNo, 'type' => $type]);
            return $invoiceId;
        });
    }

    private static function lines(array $items): array
    {
        return array_values(array_filter($items, fn($i) => is_array($i) && (!empty($i['ref_id']) || !empty($i['item_id']) || trim((string)($i['description'] ?? '')) !== '')));
    }

    private static function matLines(array $mats): array
    {
        return array_values(array_filter($mats, fn($m) => is_array($m) && !empty($m['material_id']) && (float)($m['qty'] ?? 0) > 0));
    }

    private static function addStandaloneMaterial(int $invoiceId, int $shopId, int $branchId, array $m, string $invoiceNo): void
    {
        $matId = (int)Tenant::ref('materials', $m['material_id']);
        if (!$matId) {
            throw new DomainException('Select a valid material.');
        }
        $mat = DB::one('SELECT * FROM materials WHERE id = ?', [$matId]);
        $q = round((float)$m['qty'], 3);
        $price = isset($m['unit_price']) && $m['unit_price'] !== '' ? round(max(0, (float)$m['unit_price']), 2) : (float)$mat['selling_price'];
        $mid = DB::insert('invoice_materials', [
            'shop_id' => $shopId, 'invoice_id' => $invoiceId, 'invoice_item_id' => null, 'material_id' => $matId,
            'qty' => $q, 'unit_price' => $price, 'amount' => round($q * $price, 2), 'created_at' => now(),
        ]);
        // Standalone invoice materials deduct immediately.
        InventoryService::applySource($shopId, $branchId, 'invoice_materials', $mid, 'material', $matId, $q, 'sale', $price, $invoiceNo);
    }

    /** Build the column values for a line, shared by create and edit. */
    private static function lineRow(int $shopId, string $type, array $it, array $d, int $line, ?array $existing): array
    {
        $qtyV = round(max(0.001, (float)($it['qty'] ?? 1)), 3);
        $price = round(max(0, (float)($it['unit_price'] ?? 0)), 2);
        $row = ['qty' => $qtyV, 'unit_price' => $price, 'amount' => round($qtyV * $price, 2), 'notes' => mb_substr(trim((string)($it['notes'] ?? '')), 0, 255) ?: null];

        if (in_array($type, self::TAILORING_TYPES, true)) {
            $refId = Tenant::ref('tailoring_items', $it['ref_id'] ?? 0);
            $cat = $refId ? DB::one('SELECT * FROM tailoring_items WHERE id = ?', [$refId]) : null;
            $desc = mb_substr(trim((string)($it['description'] ?? '')), 0, 255);
            if (!$refId && $desc === '') {
                throw new DomainException('Line ' . $line . ': select an item or enter a description.');
            }
            $row += [
                'item_kind' => $refId ? 'tailoring' : 'custom', 'ref_id' => $refId,
                'description' => $desc ?: ($cat['name'] ?? 'Item'),
                'item_date' => self::date($it['item_date'] ?? null) ?? ($d['delivery_date'] ?: null),
                'fit_date' => self::date($it['fit_date'] ?? null) ?? ($d['fitting_date'] ?: null),
                '_cat' => $cat,
            ];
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
            $row['qty'] = 1.0;
            $row['amount'] = $price;
            $row += [
                'item_kind' => 'rentout', 'ref_id' => $refId, 'description' => $cat['name'] . ($cat['size'] ? ' (' . $cat['size'] . ')' : ''),
                'rent_from' => $from, 'rent_to' => $to,
                'fit_date' => self::date($it['fit_date'] ?? null) ?? ($d['fitting_date'] ?: null),
                'deposit' => round(max(0, isset($it['deposit']) && $it['deposit'] !== '' ? (float)$it['deposit'] : (float)$cat['deposit']), 2),
                '_cat' => $cat,
            ];
        } elseif ($type === 'RM') {
            $refId = (int)Tenant::ref('readymade_items', $it['ref_id'] ?? 0);
            if (!$refId) {
                throw new DomainException('Select a ready-made item on line ' . $line . '.');
            }
            $cat = DB::one('SELECT * FROM readymade_items WHERE id = ?', [$refId]);
            $row += ['item_kind' => 'readymade', 'ref_id' => $refId, 'description' => $cat['name'] . ($cat['size'] ? ' (' . $cat['size'] . ')' : ''), '_cat' => $cat];
        } else { // MAT
            $refId = (int)Tenant::ref('materials', $it['ref_id'] ?? 0);
            if (!$refId) {
                throw new DomainException('Select a material on line ' . $line . '.');
            }
            $cat = DB::one('SELECT * FROM materials WHERE id = ?', [$refId]);
            $row += ['item_kind' => 'material', 'ref_id' => $refId, 'description' => $cat['name'], '_cat' => $cat];
        }
        return $row;
    }

    private static function measurementsOf(array $it): ?array
    {
        if (!isset($it['m']) || !is_array($it['m'])) {
            return null;
        }
        $out = [];
        foreach ($it['m'] as $name => $value) {
            $name = trim((string)$name);
            $value = trim((string)$value);
            if ($name !== '' && $value !== '') {
                $out[mb_substr($name, 0, 80)] = mb_substr($value, 0, 80);
            }
        }
        return $out;
    }

    private static function saveMeasurements(int $itemId, array $measurements): void
    {
        DB::run('DELETE FROM invoice_item_measurements WHERE invoice_item_id = ?', [$itemId]);
        foreach ($measurements as $name => $value) {
            DB::insert('invoice_item_measurements', ['invoice_item_id' => $itemId, 'name' => $name, 'value' => $value]);
        }
    }

    private static function addItem(int $invoiceId, int $shopId, int $branchId, string $type, array $it, ?int $pendingId, array $d, int $line): int
    {
        $ts = now();
        $row = self::lineRow($shopId, $type, $it, $d, $line, null);
        $cat = $row['_cat'];
        unset($row['_cat']);
        $row += ['shop_id' => $shopId, 'invoice_id' => $invoiceId, 'created_at' => $ts];
        $isTailoring = in_array($type, self::TAILORING_TYPES, true);

        if ($isTailoring) {
            $row['status_id'] = $pendingId;
            $row['tailor_id'] = self::worker($it['tailor_id'] ?? 0);
            $row['cutter_id'] = self::worker($it['cutter_id'] ?? 0);
            $row['tailor_amount'] = $row['tailor_id'] ? round(isset($it['tailor_amount']) && $it['tailor_amount'] !== '' ? (float)$it['tailor_amount'] : (float)($cat['tailor_rate'] ?? 0) * $row['qty'], 2) : 0;
            $row['cutter_amount'] = $row['cutter_id'] ? round(isset($it['cutter_amount']) && $it['cutter_amount'] !== '' ? (float)$it['cutter_amount'] : (float)($cat['cutter_rate'] ?? 0) * $row['qty'], 2) : 0;
        }
        if ($type === 'RO') {
            RentalService::assertAvailable($shopId, (int)$row['ref_id'], $row['rent_from'], $row['rent_to'], null, 'reserved');
            $row['rental_status'] = 'reserved';
            $row['item_condition'] = $cat['item_condition'];
        }

        $itemId = DB::insert('invoice_items', $row);
        $invoiceNo = (string)DB::value('SELECT invoice_no FROM invoices WHERE id = ?', [$invoiceId]);

        if ($isTailoring) {
            self::saveMeasurements($itemId, self::measurementsOf($it) ?? []);
            self::syncItemMaterials($itemId, $invoiceId, $shopId, $branchId, (array)($it['mats'] ?? []), $invoiceNo);
            DB::insert('invoice_status_logs', [
                'shop_id' => $shopId, 'invoice_id' => $invoiceId, 'invoice_item_id' => $itemId, 'from_status_id' => null,
                'to_status_id' => $pendingId, 'tailor_id' => $row['tailor_id'], 'cutter_id' => $row['cutter_id'],
                'tailor_amount' => $row['tailor_amount'], 'cutter_amount' => $row['cutter_amount'],
                'notes' => 'Item created', 'actor_id' => Auth::id(), 'created_at' => $ts,
            ]);
        }
        if ($row['item_kind'] === 'readymade' || $row['item_kind'] === 'material') {
            InventoryService::applySource($shopId, $branchId, 'invoice_items', $itemId, $row['item_kind'], (int)$row['ref_id'], (float)$row['qty'], 'sale', (float)$row['unit_price'], $invoiceNo);
        }
        if ($type === 'RO') {
            RentalService::addEvent($itemId, 'status', 0, 'Reserved');
        }
        return $itemId;
    }

    /**
     * Make an item's attached materials match the submitted rows. Rows carry an optional id;
     * unchanged rows are kept, changed or removed rows are reversed (if applied) and deleted.
     * New rows are deducted at once when the item has already left a pending status.
     */
    private static function syncItemMaterials(int $itemId, int $invoiceId, int $shopId, int $branchId, array $rows, string $invoiceNo): void
    {
        $existing = [];
        foreach (DB::all('SELECT * FROM invoice_materials WHERE invoice_item_id = ?', [$itemId]) as $m) {
            $existing[(int)$m['id']] = $m;
        }
        $item = DB::one('SELECT ii.status_id, s.is_pending FROM invoice_items ii LEFT JOIN statuses s ON s.id = ii.status_id WHERE ii.id = ?', [$itemId]);
        $leftPending = $item['status_id'] && (int)$item['is_pending'] === 0;
        $keep = [];
        foreach (self::matLines($rows) as $r) {
            $matId = (int)Tenant::ref('materials', $r['material_id']);
            if (!$matId) {
                continue;
            }
            $q = round((float)$r['qty'], 3);
            $mat = DB::one('SELECT selling_price FROM materials WHERE id = ?', [$matId]);
            $p = isset($r['unit_price']) && $r['unit_price'] !== '' ? round(max(0, (float)$r['unit_price']), 2) : (float)$mat['selling_price'];
            $id = (int)($r['id'] ?? 0);
            if ($id && isset($existing[$id]) && (int)$existing[$id]['material_id'] === $matId && abs((float)$existing[$id]['qty'] - $q) < 0.0005) {
                DB::update('invoice_materials', ['unit_price' => $p, 'amount' => round($q * $p, 2)], 'id = ?', [$id]);
                $keep[] = $id;
                continue;
            }
            $newId = DB::insert('invoice_materials', [
                'shop_id' => $shopId, 'invoice_id' => $invoiceId, 'invoice_item_id' => $itemId, 'material_id' => $matId,
                'qty' => $q, 'unit_price' => $p, 'amount' => round($q * $p, 2), 'created_at' => now(),
            ]);
            if ($leftPending) {
                InventoryService::applySource($shopId, $branchId, 'invoice_materials', $newId, 'material', $matId, $q, 'consumption', $p, $invoiceNo . ' / edited');
            }
            $keep[] = $newId;
        }
        foreach ($existing as $id => $m) {
            if (!in_array($id, $keep, true)) {
                InventoryService::reverseSource($shopId, $branchId, 'invoice_materials', $id, 'material', (int)$m['material_id'], (float)$m['qty'], $invoiceNo . ' / material removed');
                DB::run('DELETE FROM invoice_materials WHERE id = ?', [$id]);
            }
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

    /** Active staff settlements that reference an invoice item. */
    private static function settledCount(int $itemId): int
    {
        return (int)DB::value('SELECT COUNT(*) FROM staff_settlement_items si JOIN staff_settlements s ON s.id = si.settlement_id
                                WHERE si.invoice_item_id = ? AND s.status = "active"', [$itemId]);
    }

    /**
     * Full edit: header, dates, discount, notes, and every line with its materials, measurements and
     * stock effects. Existing lines keep their id, production status and history. Payments are
     * managed through the payments ledger (add / reverse), never rewritten.
     */
    public static function update(int $invoiceId, array $d): void
    {
        DB::tx(function () use ($invoiceId, $d) {
            $inv = DB::one('SELECT * FROM invoices WHERE id = ? FOR UPDATE', [$invoiceId]);
            if ($inv['status'] !== 'active') {
                throw new DomainException('Cancelled invoices cannot be edited.');
            }
            $type = $inv['invoice_type'];
            $shopId = (int)$inv['shop_id'];
            $branchId = (int)$inv['branch_id'];
            $customerId = Tenant::ref('customers', $d['customer_id'] ?? 0) ?? ($inv['customer_id'] ? (int)$inv['customer_id'] : null);
            if (!$customerId && $type !== 'RM' && $type !== 'MAT') {
                throw new DomainException('Please select a customer.');
            }
            $hdr = [
                'customer_id' => $customerId,
                'invoice_date' => self::date($d['invoice_date'] ?? null) ?? $inv['invoice_date'],
                'delivery_date' => self::date($d['delivery_date'] ?? null), 'fitting_date' => self::date($d['fitting_date'] ?? null),
                'rent_date' => self::date($d['rent_date'] ?? null), 'return_date' => self::date($d['return_date'] ?? null),
                'salesperson_id' => Tenant::ref('shop_users', $d['salesperson_id'] ?? 0),
                'discount_type' => ($d['discount_type'] ?? '') === 'percent' ? 'percent' : 'fixed',
                'discount_value' => max(0, (float)($d['discount_value'] ?? 0)),
                'notes' => trim((string)($d['notes'] ?? '')) ?: null, 'staff_notes' => trim((string)($d['staff_notes'] ?? '')) ?: null,
                'updated_by' => Auth::id(),
            ];
            DB::update('invoices', $hdr, 'id = ?', [$invoiceId]);
            $ctx = $hdr + ['type' => $type];

            $existing = [];
            foreach (DB::all('SELECT * FROM invoice_items WHERE invoice_id = ? ORDER BY id', [$invoiceId]) as $row) {
                $existing[(int)$row['id']] = $row;
            }
            $lines = self::lines($d['items'] ?? []);
            $mats = self::matLines($d['materials'] ?? []);
            if (!$lines && !$mats) {
                throw new DomainException('An invoice needs at least one item. Cancel the invoice instead.');
            }
            $pendingId = in_array($type, self::TAILORING_TYPES, true) ? self::pendingStatusId($shopId) : null;
            $keep = [];
            foreach ($lines as $i => $it) {
                $id = (int)($it['item_id'] ?? 0);
                if ($id && isset($existing[$id])) {
                    self::updateItem($inv, $existing[$id], $it, $ctx, $i + 1);
                    $keep[] = $id;
                } else {
                    $keep[] = self::addItem($invoiceId, $shopId, $branchId, $type, $it, $pendingId, $ctx, $i + 1);
                }
            }
            foreach ($existing as $id => $row) {
                if (!in_array($id, $keep, true)) {
                    self::removeItem($inv, $row);
                }
            }

            // Standalone materials: keep unchanged rows (matched by id), replace the rest.
            $oldMats = [];
            foreach (DB::all('SELECT * FROM invoice_materials WHERE invoice_id = ? AND invoice_item_id IS NULL', [$invoiceId]) as $m) {
                $oldMats[(int)$m['id']] = $m;
            }
            $keepMats = [];
            foreach ($mats as $m) {
                $id = (int)($m['id'] ?? 0);
                $matId = (int)Tenant::ref('materials', $m['material_id']);
                $q = round((float)$m['qty'], 3);
                if ($id && isset($oldMats[$id]) && (int)$oldMats[$id]['material_id'] === $matId && abs((float)$oldMats[$id]['qty'] - $q) < 0.0005) {
                    $p = isset($m['unit_price']) && $m['unit_price'] !== '' ? round(max(0, (float)$m['unit_price']), 2) : (float)$oldMats[$id]['unit_price'];
                    DB::update('invoice_materials', ['unit_price' => $p, 'amount' => round($q * $p, 2)], 'id = ?', [$id]);
                    $keepMats[] = $id;
                    continue;
                }
                self::addStandaloneMaterial($invoiceId, $shopId, $branchId, $m, $inv['invoice_no'] . ' / edited');
            }
            foreach ($oldMats as $id => $m) {
                if (!in_array($id, $keepMats, true)) {
                    InventoryService::reverseSource($shopId, $branchId, 'invoice_materials', $id, 'material', (int)$m['material_id'], (float)$m['qty'], $inv['invoice_no'] . ' / material removed');
                    DB::run('DELETE FROM invoice_materials WHERE id = ?', [$id]);
                }
            }

            $totals = self::recalc($invoiceId);
            if ($totals['total'] < $totals['paid'] - 0.001) {
                throw new DomainException('The new total (' . money($totals['total']) . ') is lower than the amount already paid (' . money($totals['paid']) . '). Reverse a payment first.');
            }
            Audit::log('invoice.updated', 'invoice', $invoiceId, ['no' => $inv['invoice_no']]);
        });
    }

    private static function updateItem(array $inv, array $old, array $it, array $ctx, int $line): void
    {
        $type = $inv['invoice_type'];
        $shopId = (int)$inv['shop_id'];
        $branchId = (int)$inv['branch_id'];
        $itemId = (int)$old['id'];
        $label = $inv['invoice_no'] . ' / edited';

        if ($old['item_kind'] === 'rentout' && in_array($old['rental_status'], ['returned', 'cancelled'], true)) {
            // A closed booking only takes notes and the fit-on date.
            DB::update('invoice_items', ['notes' => mb_substr(trim((string)($it['notes'] ?? '')), 0, 255) ?: null, 'fit_date' => self::date($it['fit_date'] ?? null), 'updated_at' => now()], 'id = ?', [$itemId]);
            return;
        }
        $row = self::lineRow($shopId, $type, $it, $ctx, $line, $old);
        unset($row['_cat']);
        $row['updated_at'] = now();

        if ($old['item_kind'] === 'readymade' || $old['item_kind'] === 'material') {
            $changed = (int)$old['ref_id'] !== (int)$row['ref_id'] || abs((float)$old['qty'] - (float)$row['qty']) >= 0.0005;
            if ($changed) {
                InventoryService::reverseSource($shopId, $branchId, 'invoice_items', $itemId, $old['item_kind'], (int)$old['ref_id'], (float)$old['qty'], $label);
            }
            DB::update('invoice_items', $row, 'id = ?', [$itemId]);
            if ($changed) {
                InventoryService::applySource($shopId, $branchId, 'invoice_items', $itemId, $row['item_kind'], (int)$row['ref_id'], (float)$row['qty'], 'sale', (float)$row['unit_price'], $label);
            }
            return;
        }
        if ($old['item_kind'] === 'rentout') {
            if ((int)$old['ref_id'] !== (int)$row['ref_id'] || $old['rent_from'] !== $row['rent_from'] || $old['rent_to'] !== $row['rent_to']) {
                RentalService::assertAvailable($shopId, (int)$row['ref_id'], $row['rent_from'], $row['rent_to'], $itemId, (string)$old['rental_status']);
                if (in_array($old['rental_status'], ['stitched', 'delivered'], true)) {
                    // A blocking booking must not land on another blocking booking either way.
                    $clash = RentalService::conflicts($shopId, (int)$row['ref_id'], $row['rent_from'], $row['rent_to'], $itemId, ['stitched', 'delivered']);
                    if ($clash) {
                        throw new DomainException('Line ' . $line . ': the new period overlaps ' . $clash[0]['invoice_no'] . '.');
                    }
                }
                RentalService::addEvent($itemId, 'status', 0, sprintf('Booking changed to %s - %s', dmy($row['rent_from']), dmy($row['rent_to'])));
            }
            DB::update('invoice_items', $row, 'id = ?', [$itemId]);
            return;
        }
        // Tailoring / custom: status, assignments and history stay with the line.
        DB::update('invoice_items', $row, 'id = ?', [$itemId]);
        $meas = self::measurementsOf($it);
        if ($meas !== null) {
            self::saveMeasurements($itemId, $meas);
        }
        self::syncItemMaterials($itemId, (int)$inv['id'], $shopId, $branchId, (array)($it['mats'] ?? []), $inv['invoice_no']);
    }

    private static function removeItem(array $inv, array $it): void
    {
        $shopId = (int)$inv['shop_id'];
        $branchId = (int)$inv['branch_id'];
        $label = $inv['invoice_no'] . ' / item removed';
        if (self::settledCount((int)$it['id']) > 0) {
            throw new DomainException('"' . $it['description'] . '" has tailor/cutter payments recorded. Cancel those payments before removing the item.');
        }
        if ($it['item_kind'] === 'rentout') {
            $c = RentalService::custody((int)$it['id']);
            if ($c['deposit_held'] > 0.001) {
                throw new DomainException('"' . $it['description'] . '" still holds a deposit of ' . money($c['deposit_held']) . '. Return the deposit before removing the item.');
            }
        }
        if (in_array($it['item_kind'], ['readymade', 'material'], true)) {
            InventoryService::reverseSource($shopId, $branchId, 'invoice_items', (int)$it['id'], $it['item_kind'], (int)$it['ref_id'], (float)$it['qty'], $label);
        }
        foreach (DB::all('SELECT * FROM invoice_materials WHERE invoice_item_id = ?', [$it['id']]) as $m) {
            InventoryService::reverseSource($shopId, $branchId, 'invoice_materials', (int)$m['id'], 'material', (int)$m['material_id'], (float)$m['qty'], $label);
        }
        DB::run('DELETE FROM invoice_materials WHERE invoice_item_id = ?', [$it['id']]);
        DB::run('DELETE FROM invoice_item_measurements WHERE invoice_item_id = ?', [$it['id']]);
        DB::run('DELETE FROM invoice_status_logs WHERE invoice_item_id = ?', [$it['id']]);
        DB::run('DELETE FROM rental_events WHERE invoice_item_id = ?', [$it['id']]);
        DB::run('DELETE FROM invoice_items WHERE id = ?', [$it['id']]);
        Audit::log('invoice.item_removed', 'invoice', (int)$inv['id'], ['item' => $it['description'], 'amount' => $it['amount']]);
    }

    /** Return applied stock once and release rental bookings. */
    private static function releaseEffects(array $inv, string $label): void
    {
        foreach (DB::all('SELECT * FROM invoice_items WHERE invoice_id = ?', [$inv['id']]) as $it) {
            if (in_array($it['item_kind'], ['readymade', 'material'], true)) {
                InventoryService::reverseSource((int)$inv['shop_id'], (int)$inv['branch_id'], 'invoice_items', (int)$it['id'], $it['item_kind'], (int)$it['ref_id'], (float)$it['qty'], $label);
            }
            if ($it['item_kind'] === 'rentout' && !in_array($it['rental_status'], ['returned', 'cancelled'], true)) {
                DB::update('invoice_items', ['rental_status' => 'cancelled', 'updated_at' => now()], 'id = ?', [$it['id']]);
                RentalService::addEvent((int)$it['id'], 'status', 0, 'Cancelled with invoice');
            }
        }
        foreach (DB::all('SELECT * FROM invoice_materials WHERE invoice_id = ?', [$inv['id']]) as $m) {
            InventoryService::reverseSource((int)$inv['shop_id'], (int)$inv['branch_id'], 'invoice_materials', (int)$m['id'], 'material', (int)$m['material_id'], (float)$m['qty'], $label);
        }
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
            self::releaseEffects($inv, 'Cancel ' . $inv['invoice_no']);
            DB::update('invoices', [
                'status' => 'cancelled', 'cancel_reason' => mb_substr($reason, 0, 255), 'cancelled_by' => Auth::id(), 'cancelled_at' => now(),
            ], 'id = ?', [$invoiceId]);
            Audit::log('invoice.cancelled', 'invoice', $invoiceId, ['no' => $inv['invoice_no'], 'reason' => $reason]);
        });
    }

    /**
     * Permanently delete an invoice. An active invoice has its effects reversed first; a cancelled
     * invoice was already reversed, so nothing is restored a second time. Receipts, held deposits
     * and staff settlements must be reconciled first, so financial history is never lost silently.
     */
    public static function delete(int $invoiceId, string $reason): string
    {
        if (trim($reason) === '') {
            throw new DomainException('A reason is required to delete an invoice.');
        }
        return DB::tx(function () use ($invoiceId, $reason) {
            $inv = DB::one('SELECT * FROM invoices WHERE id = ? FOR UPDATE', [$invoiceId]);
            $net = round((float)DB::value('SELECT COALESCE(SUM(amount),0) FROM invoice_payments WHERE invoice_id = ?', [$invoiceId]), 2);
            if (abs($net) > 0.001) {
                throw new DomainException('This invoice has ' . money($net) . ' in receipts. Reverse the payments before deleting it.');
            }
            $items = DB::all('SELECT * FROM invoice_items WHERE invoice_id = ?', [$invoiceId]);
            foreach ($items as $it) {
                if (self::settledCount((int)$it['id']) > 0) {
                    throw new DomainException('"' . $it['description'] . '" has tailor/cutter payments recorded. Cancel those payments first.');
                }
                if ($it['item_kind'] === 'rentout' && RentalService::custody((int)$it['id'])['deposit_held'] > 0.001) {
                    throw new DomainException('A rental deposit is still held on this invoice. Return it before deleting.');
                }
            }
            if ($inv['nic_received_at'] && !$inv['nic_returned_at']) {
                throw new DomainException('The customer NIC is still held. Mark it returned before deleting.');
            }
            if ($inv['status'] === 'active') {
                self::releaseEffects($inv, 'Delete ' . $inv['invoice_no']);
            }
            $ids = array_map(fn($r) => (int)$r['id'], $items);
            if ($ids) {
                DB::run('DELETE FROM invoice_item_measurements WHERE invoice_item_id IN ' . DB::in($ids), $ids);
            }
            DB::run('DELETE FROM rental_events WHERE invoice_id = ?', [$invoiceId]);
            DB::run('DELETE FROM invoice_status_logs WHERE invoice_id = ?', [$invoiceId]);
            DB::run('DELETE FROM invoice_materials WHERE invoice_id = ?', [$invoiceId]);
            DB::run('DELETE FROM invoice_items WHERE invoice_id = ?', [$invoiceId]);
            DB::run('DELETE FROM invoice_payments WHERE invoice_id = ? AND kind = "reversal"', [$invoiceId]);
            DB::run('DELETE FROM invoice_payments WHERE invoice_id = ?', [$invoiceId]);
            DB::run('UPDATE invoices SET parent_invoice_id = NULL WHERE parent_invoice_id = ?', [$invoiceId]);
            DB::run('UPDATE sms_logs SET invoice_id = NULL WHERE invoice_id = ?', [$invoiceId]);
            DB::run('DELETE FROM invoices WHERE id = ?', [$invoiceId]);
            Audit::log('invoice.deleted', 'invoice', $invoiceId, [
                'no' => $inv['invoice_no'], 'type' => $inv['invoice_type'], 'status' => $inv['status'], 'total' => $inv['total'], 'reason' => $reason,
            ]);
            return (string)$inv['invoice_no'];
        });
    }

    /** NIC custody is tracked on the rentout invoice: received, then returned. */
    public static function setNic(int $invoiceId, string $action, string $notes = ''): void
    {
        DB::tx(function () use ($invoiceId, $action, $notes) {
            $inv = DB::one('SELECT * FROM invoices WHERE id = ? FOR UPDATE', [$invoiceId]);
            if (!$inv || $inv['invoice_type'] !== 'RO') {
                throw new DomainException('NIC custody applies to rentout invoices only.');
            }
            $held = $inv['nic_received_at'] && !$inv['nic_returned_at'];
            if ($action === 'received') {
                if ($held) {
                    throw new DomainException('The NIC is already recorded as received.');
                }
                if ($inv['status'] !== 'active') {
                    throw new DomainException('This invoice is cancelled.');
                }
                DB::update('invoices', ['nic_received_at' => now(), 'nic_returned_at' => null], 'id = ?', [$invoiceId]);
            } elseif ($action === 'returned') {
                if (!$held) {
                    throw new DomainException('No NIC is currently held for this invoice.');
                }
                DB::update('invoices', ['nic_returned_at' => now()], 'id = ?', [$invoiceId]);
            } else {
                throw new DomainException('Invalid NIC action.');
            }
            $first = DB::value('SELECT id FROM invoice_items WHERE invoice_id = ? AND item_kind = "rentout" ORDER BY id LIMIT 1', [$invoiceId]);
            if ($first) {
                RentalService::addEvent((int)$first, 'nic_' . $action, 0, $notes !== '' ? $notes : 'Customer NIC ' . $action);
            }
            Audit::log('rental.nic_' . $action, 'invoice', $invoiceId, []);
        });
    }

    /** Full invoice with lines for view/print. */
    public static function load(int $invoiceId): array
    {
        $inv = DB::one(
            'SELECT i.*, c.name AS customer_name, c.mobile AS customer_mobile, c.nic AS customer_nic, c.address AS customer_address,
                    b.name AS branch_name, b.address AS branch_address, b.phone AS branch_phone, u.name AS salesperson_name,
                    cu.name AS created_by_name, xu.name AS cancelled_by_name, uu.name AS updated_by_name, p.invoice_no AS parent_no
             FROM invoices i
             LEFT JOIN customers c ON c.id = i.customer_id
             JOIN branches b ON b.id = i.branch_id
             LEFT JOIN shop_users su ON su.id = i.salesperson_id LEFT JOIN users u ON u.id = su.user_id
             LEFT JOIN users cu ON cu.id = i.created_by LEFT JOIN users xu ON xu.id = i.cancelled_by
             LEFT JOIN users uu ON uu.id = i.updated_by
             LEFT JOIN invoices p ON p.id = i.parent_invoice_id
             WHERE i.id = ?',
            [$invoiceId]
        );
        $inv['nic_held'] = $inv['nic_received_at'] && !$inv['nic_returned_at'];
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
