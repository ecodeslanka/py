<?php
declare(strict_types=1);

final class InventoryController extends Controller
{
    public function index(): void
    {
        $this->authorize('inventory.view');
        $shopId = $this->shopId();
        $type = input('type') === 'readymade' ? 'readymade' : 'material';
        $branches = Tenant::branches();
        $b = Tenant::branchFilter();
        $table = $type === 'material' ? 'materials' : 'readymade_items';
        $cols = $type === 'material' ? 'x.unit, x.code' : 'x.size, x.code';
        $q = trim((string)input('q', ''));
        $params = array_merge($b, [$shopId]);
        $where = 'x.shop_id = ? AND x.status = "active"';
        if ($q !== '') {
            $where .= ' AND (x.name LIKE ? OR x.code LIKE ?)';
            array_push($params, "%$q%", "%$q%");
        }
        $rows = DB::all(
            "SELECT x.id, x.name, $cols, x.cost_price, x.selling_price, x.reorder_level, COALESCE(SUM(sb.qty),0) AS qty
             FROM $table x LEFT JOIN stock_balances sb ON sb.item_type = '$type' AND sb.item_id = x.id AND sb.branch_id IN " . DB::in($b) . "
             WHERE $where GROUP BY x.id ORDER BY x.name",
            $params
        );
        if (input('low') === '1') {
            $rows = array_values(array_filter($rows, fn($r) => (float)$r['reorder_level'] > 0 && (float)$r['qty'] <= (float)$r['reorder_level']));
        }
        $value = array_sum(array_map(fn($r) => (float)$r['qty'] * (float)$r['cost_price'], $rows));
        $this->render('inventory/index', ['title' => 'Inventory', 'type' => $type, 'rows' => $rows, 'branches' => $branches, 'value' => $value, 'f' => $_GET]);
    }

    public function movements(): void
    {
        $this->authorize('inventory.view');
        $shopId = $this->shopId();
        $b = Tenant::branchFilter();
        $where = 'sm.shop_id = ? AND sm.branch_id IN ' . DB::in($b);
        $params = array_merge([$shopId], $b);
        $type = (string)input('type', '');
        if (in_array($type, ['material', 'readymade'], true)) {
            $where .= ' AND sm.item_type = ?';
            $params[] = $type;
            if ($id = input_int('item_id')) {
                $where .= ' AND sm.item_id = ?';
                $params[] = $id;
            }
        }
        if (isset(InventoryService::REASONS[(string)input('reason', '')])) {
            $where .= ' AND sm.reason = ?';
            $params[] = input('reason');
        }
        if ($from = input_date('from')) {
            $where .= ' AND sm.created_at >= ?';
            $params[] = $from . ' 00:00:00';
        }
        if ($to = input_date('to')) {
            $where .= ' AND sm.created_at <= ?';
            $params[] = $to . ' 23:59:59';
        }
        $p = paginate((int)DB::value("SELECT COUNT(*) FROM stock_movements sm WHERE $where", $params), 50);
        $rows = DB::all(
            "SELECT sm.*, b.name AS branch_name, u.name AS actor_name,
                    CASE sm.item_type WHEN 'material' THEN m.name ELSE r.name END AS item_name, m.unit
             FROM stock_movements sm JOIN branches b ON b.id = sm.branch_id LEFT JOIN users u ON u.id = sm.actor_id
             LEFT JOIN materials m ON sm.item_type = 'material' AND m.id = sm.item_id
             LEFT JOIN readymade_items r ON sm.item_type = 'readymade' AND r.id = sm.item_id
             WHERE $where ORDER BY sm.id DESC LIMIT {$p['per']} OFFSET {$p['offset']}",
            $params
        );
        $this->render('inventory/movements', ['title' => 'Stock Movements', 'rows' => $rows, 'p' => $p, 'f' => $_GET]);
    }

    public function adjust(): void
    {
        $this->requirePost();
        $this->authorize('inventory.adjust');
        $shopId = $this->shopId();
        $type = input('type') === 'readymade' ? 'readymade' : 'material';
        $itemId = (int)Tenant::ref($type === 'material' ? 'materials' : 'readymade_items', input_int('item_id'));
        $branchId = input_int('branch_id');
        if (!$itemId || !Tenant::branchAllowed($branchId)) {
            throw new DomainException('Select a valid item and branch.');
        }
        $qtyV = round((float)input('qty', 0), 3);
        if ($qtyV <= 0) {
            throw new DomainException('Quantity must be greater than zero.');
        }
        $mode = (string)input('mode', 'receipt');
        $notes = trim((string)input('notes', ''));
        $cost = input('unit_price') !== '' && input('unit_price') !== null ? input_dec('unit_price') : null;
        if ($mode === 'transfer') {
            $to = input_int('to_branch_id');
            if (!Tenant::branchAllowed($to) || $to === $branchId) {
                throw new DomainException('Select a different destination branch.');
            }
            DB::tx(function () use ($shopId, $branchId, $to, $type, $itemId, $qtyV, $notes) {
                $toName = DB::value('SELECT name FROM branches WHERE id = ?', [$to]);
                $fromName = DB::value('SELECT name FROM branches WHERE id = ?', [$branchId]);
                InventoryService::move($shopId, $branchId, $type, $itemId, -$qtyV, 'transfer', 'transfer', null, null, trim('To ' . $toName . '. ' . $notes));
                InventoryService::move($shopId, $to, $type, $itemId, $qtyV, 'transfer', 'transfer', null, null, trim('From ' . $fromName . '. ' . $notes));
            });
        } elseif ($mode === 'out') {
            if ($notes === '') {
                throw new DomainException('A reason is required for stock-out adjustments.');
            }
            InventoryService::move($shopId, $branchId, $type, $itemId, -$qtyV, 'adjustment', 'manual', null, $cost, $notes);
        } else {
            InventoryService::move($shopId, $branchId, $type, $itemId, $qtyV, $mode === 'in' ? 'adjustment' : 'receipt', 'manual', null, $cost, $notes ?: null);
        }
        Audit::log('stock.' . $mode, $type, $itemId, ['qty' => $qtyV, 'branch' => $branchId]);
        flash('success', 'Stock updated.');
        redirect(url('inventory', ['type' => $type]));
    }
}
