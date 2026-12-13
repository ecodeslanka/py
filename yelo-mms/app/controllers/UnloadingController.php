<?php
declare(strict_types=1);

/**
 * Unloading: what came back from the route.
 * Tally rule per item: (Unload + Damage + Remaining on route) − Route balance = 0.
 * Good unload returns to the warehouse in the same batch; damage goes to warehouse damaged stock.
 */
final class UnloadingController
{
    public function index(): void
    {
        Auth::authorize('unloading.view');
        $tab = input('tab', 'waiting');
        $status = ['waiting' => ['stock_out_processed'], 'unloaded' => ['unloaded'], 'completed' => ['completed']][$tab] ?? ['stock_out_processed'];
        $sql = "SELECT os.*, r.route_code, r.route_name, (SELECT COALESCE(SUM(loading_qty),0) FROM order_sheet_items WHERE order_sheet_id=os.id) loading_total,
            (SELECT COALESCE(SUM(unloading_qty),0) FROM order_sheet_items WHERE order_sheet_id=os.id) unload_total,
            (SELECT COALESCE(SUM(damaged_qty),0) FROM order_sheet_items WHERE order_sheet_id=os.id) damage_total,
            (SELECT COALESCE(SUM(remain_qty),0) FROM order_sheet_items WHERE order_sheet_id=os.id) remain_total
            FROM order_sheets os JOIN routes r ON r.id=os.route_id WHERE os.deleted_at IS NULL AND os.status IN ('" . implode("','", $status) . "')";
        $p = [];
        if ($m = input('month')) { $sql .= ' AND os.order_month=?'; $p[] = $m; }
        if ($r = input_int('route_id')) { $sql .= ' AND os.route_id=?'; $p[] = $r; }
        $sql .= ' ORDER BY os.order_month DESC, r.route_code';
        if (input('export') && Auth::can('unloading.export')) {
            csv_download('unloading_' . date('Ymd') . '.csv', ['Sheet', 'Month', 'Route', 'Status', 'Loading', 'Unload', 'Damage', 'Remain'],
                array_map(fn($r) => [$r['order_sheet_no'], $r['order_month'], $r['route_code'], $r['status'], $r['loading_total'], $r['unload_total'], $r['damage_total'], $r['remain_total']], DB::all($sql, $p)));
        }
        $counts = array_column(DB::all("SELECT status, COUNT(*) n FROM order_sheets WHERE deleted_at IS NULL AND status IN ('stock_out_processed','unloaded') GROUP BY status"), 'n', 'status');
        view('sheets/unloading_index', ['page' => paginate($sql, $p), 'tab' => $tab, 'counts' => $counts, 'title' => 'Unloading']);
    }

    /** Rows: every sheet item plus any other item that has good stock on the route right now. */
    private function rows(array $s): array
    {
        $lines = [];
        foreach ((new OrderSheetsController())->lines((int)$s['id']) as $l) $lines[(int)$l['item_id']] = $l;
        $bal = StockService::balances((int)$s['route_id']);
        foreach ($bal as $iid => $q) {
            if ($q > 0 && !isset($lines[$iid])) {
                $it = DB::row('SELECT item_code, item_name FROM items WHERE id=?', [$iid]);
                $lines[$iid] = ['id' => 0, 'item_id' => $iid, 'item_code' => $it['item_code'], 'item_name' => $it['item_name'], 'order_qty' => 0, 'sample_qty' => 0, 'loading_qty' => 0, 'unloading_qty' => 0, 'damaged_qty' => 0, 'remain_qty' => 0];
            }
        }
        foreach ($lines as $iid => &$l) $l['route_balance_qty'] = $bal[$iid] ?? 0;
        uasort($lines, fn($a, $b) => strcmp($a['item_code'], $b['item_code']));
        return $lines;
    }

    public function entry(): void
    {
        Auth::authorize('unloading.create');
        $s = (new OrderSheetsController())->find(input_int('id'));
        if ($s['status'] !== 'stock_out_processed') throw new UserError('Only sheets marked as stock out can be unloaded.');
        view('sheets/unloading_form', ['s' => $s, 'rows' => $this->rows($s), 'title' => 'Unloading ' . $s['order_sheet_no']]);
    }

    public function saveUnload(): void
    {
        Auth::authorize('unloading.create');
        $id = input_int('id');
        $posted = (array)($_POST['rows'] ?? []);
        DB::tx(function () use ($id, $posted) {
            $s = DB::row('SELECT * FROM order_sheets WHERE id=? AND deleted_at IS NULL FOR UPDATE', [$id]);
            if (!$s || $s['status'] !== 'stock_out_processed') throw new UserError('Only sheets marked as stock out can be unloaded.');
            ensure_month_open(today());
            $route = (int)$s['route_id'];
            $rows = $this->rows($s);
            $bad = [];
            foreach ($rows as $iid => &$r) {
                $p = $posted[$iid] ?? [];
                $r['u'] = (int)($p['u'] ?? 0); $r['d'] = (int)($p['d'] ?? 0); $r['rm'] = (int)($p['r'] ?? 0);
                if ($r['u'] < 0 || $r['d'] < 0 || $r['rm'] < 0) throw new UserError("Quantities cannot be negative ({$r['item_code']}).");
                if ((int)($p['bal'] ?? $r['route_balance_qty']) !== (int)$r['route_balance_qty']) throw new UserError("Route stock of {$r['item_code']} changed while you were entering. Reload the page.");
                $diff = $r['u'] + $r['d'] + $r['rm'] - (int)$r['route_balance_qty'];
                if ($diff !== 0) $bad[] = "{$r['item_code']} (" . ($diff > 0 ? '+' : '') . $diff . ')';
            }
            unset($r);
            if ($bad) throw new UserError('Tally does not match for: ' . implode(', ', array_slice($bad, 0, 10)) . (count($bad) > 10 ? ' …' : '') . '. Unload + Damage + Remaining must equal the route balance.');
            foreach ($rows as $iid => $r) {
                $osiId = (int)$r['id'];
                if (!$osiId) {
                    if ($r['u'] + $r['d'] + $r['rm'] === 0 && !$r['route_balance_qty']) continue;
                    $osiId = DB::insert('order_sheet_items', ['order_sheet_id' => $id, 'item_id' => $iid, 'order_qty' => 0, 'sample_qty' => 0, 'loading_qty' => 0]);
                }
                if ($r['u'] > 0) {
                    foreach (StockService::transfer($iid, $r['u'], $route, 0, 'unloading', 'order_sheet', $id, $s['order_sheet_no'], ['out_type' => 'unloading_out', 'in_type' => 'unloading']) as [$bid, $q]) {
                        DB::insert('order_sheet_item_batches', ['order_sheet_item_id' => $osiId, 'batch_id' => $bid, 'kind' => 'unload', 'qty' => $q]);
                    }
                }
                if ($r['d'] > 0) {
                    foreach (StockService::transfer($iid, $r['d'], $route, 0, 'damage', 'order_sheet', $id, $s['order_sheet_no'], ['from_cond' => 'good', 'to_cond' => 'damaged', 'remarks' => 'Damaged on route']) as [$bid, $q]) {
                        DB::insert('order_sheet_item_batches', ['order_sheet_item_id' => $osiId, 'batch_id' => $bid, 'kind' => 'damage', 'qty' => $q]);
                    }
                }
                DB::run('UPDATE order_sheet_items SET route_balance_qty=?, unloading_qty=?, damaged_qty=?, remain_qty=? WHERE id=?', [$r['route_balance_qty'], $r['u'], $r['d'], $r['rm'], $osiId]);
            }
            DB::run("UPDATE order_sheets SET status='unloaded', unloaded_at=NOW(), unloaded_by=? WHERE id=?", [Auth::id(), $id]);
            audit("Unloaded order sheet {$s['order_sheet_no']}", 'order_sheets', $id, ['unload' => array_sum(array_column($rows, 'u')), 'damage' => array_sum(array_column($rows, 'd')), 'remain' => array_sum(array_column($rows, 'rm'))]);
        });
        flash('success', 'Unloading saved. Good stock is back in the warehouse; damaged stock is in warehouse damaged.');
        redirect('order-sheets/show', ['id' => $id]);
    }

    public function complete(): void
    {
        Auth::authorize('unloading.approve');
        $s = (new OrderSheetsController())->find(input_int('id'));
        if ($s['status'] !== 'unloaded') throw new UserError('Only unloaded sheets can be completed.');
        DB::run("UPDATE order_sheets SET status='completed', completed_at=NOW(), completed_by=? WHERE id=? AND status='unloaded'", [Auth::id(), $s['id']]);
        audit("Completed order sheet {$s['order_sheet_no']}", 'order_sheets', $s['id']);
        flash('success', 'Order sheet completed.');
        back();
    }

    public function reverse(): void
    {
        Auth::authorize('unloading.reverse');
        $id = input_int('id');
        $reason = trim((string)input('reason'));
        if ($reason === '') throw new UserError('A reason is required.');
        DB::tx(function () use ($id, $reason) {
            $s = DB::row('SELECT * FROM order_sheets WHERE id=? AND deleted_at IS NULL FOR UPDATE', [$id]);
            if (!$s || $s['status'] !== 'unloaded') throw new UserError('Only unloaded (not completed) sheets can be reversed.');
            ensure_month_open(today());
            $route = (int)$s['route_id'];
            foreach (DB::all("SELECT ob.*, osi.item_id FROM order_sheet_item_batches ob JOIN order_sheet_items osi ON osi.id=ob.order_sheet_item_id WHERE osi.order_sheet_id=? AND ob.kind IN ('unload','damage') ORDER BY ob.id DESC", [$id]) as $b) {
                $cond = $b['kind'] === 'damage' ? 'damaged' : 'good';
                StockService::takeFrom((int)$b['batch_id'], (int)$b['item_id'], 0, $cond, (int)$b['qty'], 'unloading_reversed', 'order_sheet', $id, $s['order_sheet_no'], $reason);
                StockService::addTo((int)$b['batch_id'], (int)$b['item_id'], $route, 'good', (int)$b['qty'], 'unloading_reversed', 'order_sheet', $id, $s['order_sheet_no'], null, $reason);
            }
            DB::run("DELETE ob FROM order_sheet_item_batches ob JOIN order_sheet_items osi ON osi.id=ob.order_sheet_item_id WHERE osi.order_sheet_id=? AND ob.kind IN ('unload','damage')", [$id]);
            DB::run('DELETE FROM order_sheet_items WHERE order_sheet_id=? AND loading_qty=0 AND order_qty=0 AND sample_qty=0', [$id]);
            DB::run('UPDATE order_sheet_items SET route_balance_qty=0, unloading_qty=0, damaged_qty=0, remain_qty=0 WHERE order_sheet_id=?', [$id]);
            DB::run("UPDATE order_sheets SET status='stock_out_processed', unloaded_at=NULL, unloaded_by=NULL WHERE id=?", [$id]);
            audit("Reversed unloading {$s['order_sheet_no']}", 'order_sheets', $id, ['reason' => $reason]);
        });
        flash('success', 'Unloading reversed. Stock is back on the route; you can enter unloading again.');
        back();
    }
}
