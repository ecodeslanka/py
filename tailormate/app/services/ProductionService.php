<?php
declare(strict_types=1);

/** Item status transitions, work assignment and append-only status history. */
final class ProductionService
{
    public static function statuses(int $shopId): array
    {
        return DB::all('SELECT * FROM statuses WHERE shop_id = ? AND status = "active" ORDER BY sort_order, id', [$shopId]);
    }

    public static function change(int $itemId, int $toStatusId, ?int $tailorId, ?int $cutterId, ?float $tailorAmount, ?float $cutterAmount, string $notes = ''): void
    {
        $shopId = (int)Tenant::shopId();
        DB::tx(function () use ($shopId, $itemId, $toStatusId, $tailorId, $cutterId, $tailorAmount, $cutterAmount, $notes) {
            $item = DB::one('SELECT ii.*, i.branch_id, i.status AS invoice_status, i.invoice_no FROM invoice_items ii JOIN invoices i ON i.id = ii.invoice_id
                             WHERE ii.id = ? AND ii.shop_id = ? FOR UPDATE', [$itemId, $shopId]);
            if (!$item || !in_array($item['item_kind'], ['tailoring', 'custom'], true)) {
                throw new DomainException('Production item not found.');
            }
            if (!Tenant::branchAllowed($item['branch_id'])) {
                throw new DomainException('You are not assigned to this branch.');
            }
            if ($item['invoice_status'] !== 'active') {
                throw new DomainException('The invoice for this item is cancelled.');
            }
            $to = DB::one('SELECT * FROM statuses WHERE id = ? AND shop_id = ? AND status = "active"', [$toStatusId, $shopId]);
            if (!$to) {
                throw new DomainException('Select a valid status.');
            }
            $from = $item['status_id'] ? DB::one('SELECT * FROM statuses WHERE id = ?', [$item['status_id']]) : null;
            if ($from && (int)$from['id'] !== (int)$to['id'] && trim((string)$from['allowed_next']) !== '') {
                $allowed = array_map('intval', explode(',', (string)$from['allowed_next']));
                if (!in_array((int)$to['id'], $allowed, true)) {
                    throw new DomainException('Status "' . $from['name'] . '" cannot move to "' . $to['name'] . '".');
                }
            }
            $tailorId = Tenant::ref('shop_users', $tailorId);
            $cutterId = Tenant::ref('shop_users', $cutterId);
            $cat = $item['ref_id'] ? DB::one('SELECT tailor_rate, cutter_rate FROM tailoring_items WHERE id = ?', [$item['ref_id']]) : null;
            $tAmt = $tailorId ? round($tailorAmount ?? ((float)$item['tailor_amount'] ?: (float)($cat['tailor_rate'] ?? 0) * (float)$item['qty']), 2) : 0.0;
            $cAmt = $cutterId ? round($cutterAmount ?? ((float)$item['cutter_amount'] ?: (float)($cat['cutter_rate'] ?? 0) * (float)$item['qty']), 2) : 0.0;

            // Changing worker/amount on already-settled work is blocked to keep settlements reconcilable.
            foreach (['tailor' => [$tailorId, $tAmt], 'cutter' => [$cutterId, $cAmt]] as $role => [$wid, $amt]) {
                $settled = (float)DB::value('SELECT COALESCE(SUM(si.amount),0) FROM staff_settlement_items si JOIN staff_settlements s ON s.id = si.settlement_id
                                             WHERE si.invoice_item_id = ? AND si.work_role = ? AND s.status = "active"', [$itemId, $role]);
                if ($settled > 0 && ((int)$wid !== (int)$item[$role . '_id'] || $amt < $settled)) {
                    throw new DomainException(ucfirst($role) . ' work for this item is already settled; cancel the settlement before changing it.');
                }
            }

            $wasPending = !$from || (int)$from['is_pending'] === 1;
            $isPending = (int)$to['is_pending'] === 1;
            $mats = DB::all('SELECT * FROM invoice_materials WHERE invoice_item_id = ?', [$itemId]);
            foreach ($mats as $m) {
                if ($wasPending && !$isPending) {
                    InventoryService::applySource($shopId, (int)$item['branch_id'], 'invoice_materials', (int)$m['id'], 'material', (int)$m['material_id'], (float)$m['qty'], 'consumption', (float)$m['unit_price'], $item['invoice_no'] . ' / ' . $to['name']);
                } elseif (!$wasPending && $isPending) {
                    InventoryService::reverseSource($shopId, (int)$item['branch_id'], 'invoice_materials', (int)$m['id'], 'material', (int)$m['material_id'], (float)$m['qty'], $item['invoice_no'] . ' back to ' . $to['name']);
                }
            }

            DB::update('invoice_items', [
                'status_id' => $to['id'], 'tailor_id' => $tailorId, 'cutter_id' => $cutterId,
                'tailor_amount' => $tAmt, 'cutter_amount' => $cAmt, 'updated_at' => now(),
            ], 'id = ?', [$itemId]);
            DB::insert('invoice_status_logs', [
                'shop_id' => $shopId, 'invoice_id' => $item['invoice_id'], 'invoice_item_id' => $itemId,
                'from_status_id' => $item['status_id'], 'to_status_id' => $to['id'], 'tailor_id' => $tailorId, 'cutter_id' => $cutterId,
                'tailor_amount' => $tAmt, 'cutter_amount' => $cAmt, 'notes' => mb_substr($notes, 0, 255) ?: null,
                'actor_id' => Auth::id(), 'created_at' => now(),
            ]);
        });
    }

    public static function history(int $invoiceId): array
    {
        return DB::all(
            'SELECT l.*, fs.name AS from_name, fs.color AS from_color, ts.name AS to_name, ts.color AS to_color,
                    tu.name AS tailor_name, cu.name AS cutter_name, au.name AS actor_name, ii.description
             FROM invoice_status_logs l
             JOIN invoice_items ii ON ii.id = l.invoice_item_id
             LEFT JOIN statuses fs ON fs.id = l.from_status_id LEFT JOIN statuses ts ON ts.id = l.to_status_id
             LEFT JOIN shop_users t ON t.id = l.tailor_id LEFT JOIN users tu ON tu.id = t.user_id
             LEFT JOIN shop_users c ON c.id = l.cutter_id LEFT JOIN users cu ON cu.id = c.user_id
             LEFT JOIN users au ON au.id = l.actor_id
             WHERE l.invoice_id = ? ORDER BY l.id DESC',
            [$invoiceId]
        );
    }

    /** Staff who can be assigned work (shop members, by designation work type). */
    public static function workers(int $shopId, ?string $workType = null): array
    {
        $sql = 'SELECT su.id, u.name, d.name AS designation, d.work_type FROM shop_users su JOIN users u ON u.id = su.user_id
                LEFT JOIN designations d ON d.id = su.designation_id WHERE su.shop_id = ? AND su.status = "active"';
        $params = [$shopId];
        if ($workType) {
            $sql .= ' AND d.work_type = ?';
            $params[] = $workType;
        }
        return DB::all($sql . ' ORDER BY u.name', $params);
    }
}
