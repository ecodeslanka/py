<?php
declare(strict_types=1);

/** Tailor / cutter earnings and settlements. Earned = assigned work amounts; balance = earned - settled. */
final class SettlementService
{
    /** Work rows (one per item + role) with settled and remaining amounts. */
    public static function workRows(int $shopId, array $branchIds, array $f = []): array
    {
        if (!$branchIds) {
            return [];
        }
        $rows = [];
        foreach (['tailor', 'cutter'] as $role) {
            if (!empty($f['role']) && $f['role'] !== $role) {
                continue;
            }
            $params = $branchIds;
            $sql = "SELECT ii.id AS item_id, '$role' AS work_role, ii.{$role}_id AS worker_id, ii.{$role}_amount AS earned,
                           ii.description, ii.qty, i.id AS invoice_id, i.invoice_no, i.invoice_date, i.branch_id, b.name AS branch_name,
                           u.name AS worker_name, d.name AS designation, s.name AS status_name, s.color AS status_color,
                           (SELECT COALESCE(SUM(si.amount),0) FROM staff_settlement_items si JOIN staff_settlements st ON st.id = si.settlement_id
                             WHERE si.invoice_item_id = ii.id AND si.work_role = '$role' AND st.status = 'active') AS settled
                    FROM invoice_items ii
                    JOIN invoices i ON i.id = ii.invoice_id
                    JOIN branches b ON b.id = i.branch_id
                    JOIN shop_users su ON su.id = ii.{$role}_id
                    JOIN users u ON u.id = su.user_id
                    LEFT JOIN designations d ON d.id = su.designation_id
                    LEFT JOIN statuses s ON s.id = ii.status_id
                    WHERE i.status = 'active' AND ii.{$role}_amount > 0 AND i.branch_id IN " . DB::in($branchIds);
            $sql .= ' AND ii.shop_id = ?';
            $params[] = $shopId;
            if (!empty($f['worker_id'])) {
                $sql .= " AND ii.{$role}_id = ?";
                $params[] = (int)$f['worker_id'];
            }
            if (!empty($f['designation_id'])) {
                $sql .= ' AND su.designation_id = ?';
                $params[] = (int)$f['designation_id'];
            }
            if (!empty($f['from'])) {
                $sql .= ' AND i.invoice_date >= ?';
                $params[] = $f['from'];
            }
            if (!empty($f['to'])) {
                $sql .= ' AND i.invoice_date <= ?';
                $params[] = $f['to'];
            }
            if (!empty($f['completed_only'])) {
                $sql .= ' AND s.is_pending = 0';
            }
            $rows = array_merge($rows, DB::all($sql, $params));
        }
        foreach ($rows as &$r) {
            $r['remaining'] = round((float)$r['earned'] - (float)$r['settled'], 2);
        }
        unset($r);
        if (!empty($f['unsettled_only'])) {
            $rows = array_values(array_filter($rows, fn($r) => $r['remaining'] > 0.001));
        }
        usort($rows, fn($a, $b) => [$a['worker_name'], $a['invoice_date'], $a['item_id']] <=> [$b['worker_name'], $b['invoice_date'], $b['item_id']]);
        return $rows;
    }

    /**
     * Settle selected work lines. $keys are "itemId:role". One settlement per worker, sharing a group_ref.
     * @return string group ref
     */
    public static function settle(array $keys, string $method, string $paidAt, string $notes): string
    {
        $shopId = (int)Tenant::shopId();
        if (!$keys) {
            throw new DomainException('Select at least one work item to settle.');
        }
        return DB::tx(function () use ($shopId, $keys, $method, $paidAt, $notes) {
            $byWorker = [];
            foreach (array_unique($keys) as $key) {
                if (!preg_match('/^(\d+):(tailor|cutter)$/', (string)$key, $m)) {
                    continue;
                }
                [$itemId, $role] = [(int)$m[1], $m[2]];
                $item = DB::one("SELECT ii.*, i.branch_id, i.status AS inv_status FROM invoice_items ii JOIN invoices i ON i.id = ii.invoice_id
                                 WHERE ii.id = ? AND ii.shop_id = ? FOR UPDATE", [$itemId, $shopId]);
                if (!$item || $item['inv_status'] !== 'active' || !Tenant::branchAllowed($item['branch_id']) || !$item[$role . '_id']) {
                    throw new DomainException('One of the selected work items is not available for settlement.');
                }
                $settled = (float)DB::value('SELECT COALESCE(SUM(si.amount),0) FROM staff_settlement_items si JOIN staff_settlements s ON s.id = si.settlement_id
                                            WHERE si.invoice_item_id = ? AND si.work_role = ? AND s.status = "active"', [$itemId, $role]);
                $remaining = round((float)$item[$role . '_amount'] - $settled, 2);
                if ($remaining <= 0) {
                    continue;
                }
                $wid = (int)$item[$role . '_id'];
                $byWorker[$wid]['branch_id'] = $byWorker[$wid]['branch_id'] ?? (int)$item['branch_id'];
                $byWorker[$wid]['lines'][] = [$itemId, $role, $remaining];
            }
            if (!$byWorker) {
                throw new DomainException('Nothing left to settle for the selected items.');
            }
            $group = 'STL-' . date('ymdHis') . '-' . strtoupper(bin2hex(random_bytes(2)));
            foreach ($byWorker as $wid => $w) {
                $total = round(array_sum(array_column($w['lines'], 2)), 2);
                $sid = DB::insert('staff_settlements', [
                    'shop_id' => $shopId, 'branch_id' => $w['branch_id'], 'shop_user_id' => $wid, 'group_ref' => $group,
                    'amount' => $total, 'method' => isset(InvoiceService::PAYMENT_METHODS[$method]) ? $method : 'cash',
                    'paid_at' => $paidAt ?: now(), 'notes' => mb_substr($notes, 0, 255) ?: null, 'status' => 'active',
                    'created_by' => Auth::id(), 'created_at' => now(),
                ]);
                foreach ($w['lines'] as [$itemId, $role, $amt]) {
                    DB::insert('staff_settlement_items', ['settlement_id' => $sid, 'invoice_item_id' => $itemId, 'work_role' => $role, 'amount' => $amt]);
                }
                Audit::log('settlement.created', 'staff_settlement', $sid, ['amount' => $total, 'group' => $group]);
            }
            return $group;
        });
    }

    public static function cancel(int $settlementId, string $reason): void
    {
        if (trim($reason) === '') {
            throw new DomainException('A cancellation reason is required.');
        }
        DB::tx(function () use ($settlementId, $reason) {
            $s = DB::one('SELECT * FROM staff_settlements WHERE id = ? AND shop_id = ? FOR UPDATE', [$settlementId, Tenant::shopId()]);
            if (!$s) {
                throw new DomainException('Settlement not found.');
            }
            if ($s['status'] !== 'active') {
                throw new DomainException('This settlement is already cancelled.');
            }
            DB::update('staff_settlements', ['status' => 'cancelled', 'cancel_reason' => mb_substr($reason, 0, 255), 'cancelled_by' => Auth::id(), 'cancelled_at' => now()], 'id = ?', [$settlementId]);
            Audit::log('settlement.cancelled', 'staff_settlement', $settlementId, ['reason' => $reason, 'amount' => $s['amount']]);
        });
    }
}
