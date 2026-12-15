<?php
declare(strict_types=1);

/**
 * Order sheet flow: pending → processed (loaded) → stock_out_processed → unloaded → completed.
 * loading_qty = order_qty + sample_qty (always calculated here, never trusted from the form).
 */
final class OrderSheetsController
{
    public const FLOW = ['pending' => 'Pending', 'processed' => 'Loaded', 'stock_out_processed' => 'Stock out', 'unloaded' => 'Unloaded', 'completed' => 'Completed'];

    public function index(): void
    {
        Auth::authorize('order_sheets.view');
        $sql = "SELECT os.*, r.route_code, r.route_name, so.order_no,
            (SELECT COUNT(*) FROM order_sheet_items WHERE order_sheet_id=os.id) line_count,
            (SELECT COALESCE(SUM(loading_qty),0) FROM order_sheet_items WHERE order_sheet_id=os.id) loading_total
            FROM order_sheets os JOIN routes r ON r.id=os.route_id LEFT JOIN sales_orders so ON so.id=os.sales_order_id WHERE os.deleted_at IS NULL";
        $p = [];
        if ($q = input('q')) { $sql .= ' AND (os.order_sheet_no LIKE ? OR r.route_code LIKE ? OR r.route_name LIKE ?)'; array_push($p, "%$q%", "%$q%", "%$q%"); }
        if ($r = input_int('route_id')) { $sql .= ' AND os.route_id=?'; $p[] = $r; }
        if ($m = input('month')) { $sql .= ' AND os.order_month=?'; $p[] = $m; }
        if ($s = input('status')) { $sql .= ' AND os.status=?'; $p[] = $s; }
        $counts = DB::all('SELECT status, COUNT(*) n FROM order_sheets WHERE deleted_at IS NULL' . (input('month') ? ' AND order_month=?' : '') . ' GROUP BY status', input('month') ? [input('month')] : []);
        view('sheets/index', ['page' => paginate($sql . ' ORDER BY os.order_month DESC, r.route_code', $p, input_int('per', 50)), 'counts' => array_column($counts, 'n', 'status'), 'title' => 'Order sheets']);
    }

    public function create(): void
    {
        Auth::authorize('order_sheets.create');
        $s = ['id' => 0, 'order_sheet_no' => '(new)', 'route_id' => input_int('route_id') ?: null, 'order_month' => date('Y-m'), 'sales_order_id' => null, 'remarks' => '', 'status' => 'pending'];
        $lines = [];
        if ($soId = input_int('so_id')) {
            $so = DB::row("SELECT * FROM sales_orders WHERE id=? AND status='open' AND deleted_at IS NULL", [$soId]);
            if (!$so) throw new UserError('That sales order is not open.');
            $s = array_merge($s, ['route_id' => $so['route_id'], 'order_month' => $so['order_month'], 'sales_order_id' => $so['id'], 'remarks' => 'From ' . $so['order_no']]);
            foreach (DB::all('SELECT item_id, qty*qty_multiplier q, sample_id FROM sales_order_items WHERE order_id=?', [$soId]) as $l) {
                $k = (int)$l['item_id'];
                $lines[$k] ??= ['item_id' => $k, 'order_qty' => 0, 'sample_qty' => 0];
                $lines[$k][$l['sample_id'] ? 'sample_qty' : 'order_qty'] += (int)$l['q'];
            }
        }
        view('sheets/form', ['s' => $s, 'lines' => array_values($lines), 'title' => 'New order sheet']);
    }

    public function edit(): void
    {
        Auth::authorize('order_sheets.edit');
        $s = $this->find(input_int('id'));
        if ($s['status'] !== 'pending') throw new UserError('Only pending sheets can be edited. Reverse the loading first.');
        view('sheets/form', ['s' => $s, 'lines' => $this->lines((int)$s['id']), 'title' => 'Edit ' . $s['order_sheet_no']]);
    }

    /** Reads, merges and checks posted lines. Returns [item_id => [order, sample, loading]]. */
    private function readLines(): array
    {
        $out = [];
        foreach ((array)($_POST['lines'] ?? []) as $l) {
            $iid = (int)($l['item_id'] ?? 0);
            $o = max(0, (int)($l['order_qty'] ?? 0));
            $sm = max(0, (int)($l['sample_qty'] ?? 0));
            if ($iid <= 0 || ($o + $sm) === 0) continue;
            $out[$iid] ??= ['order_qty' => 0, 'sample_qty' => 0];
            $out[$iid]['order_qty'] += $o;
            $out[$iid]['sample_qty'] += $sm;
        }
        foreach ($out as &$l) $l['loading_qty'] = $l['order_qty'] + $l['sample_qty'];
        return $out;
    }

    /** Blocks when any loading_qty is more than the warehouse can give (taking other pending sheets into account). */
    private function checkStock(array $needByItem, int $excludeSheet = 0): void
    {
        if (!$needByItem) return;
        $ids = array_keys($needByItem);
        $have = StockService::balances(0, $ids);
        $ph = implode(',', array_fill(0, count($ids), '?'));
        $reserved = [];
        foreach (DB::all("SELECT osi.item_id, SUM(osi.loading_qty) q FROM order_sheet_items osi JOIN order_sheets os ON os.id=osi.order_sheet_id
            WHERE os.status='pending' AND os.deleted_at IS NULL AND os.id<>? AND osi.item_id IN ($ph) GROUP BY osi.item_id", array_merge([$excludeSheet], $ids)) as $r) {
            $reserved[(int)$r['item_id']] = (int)$r['q'];
        }
        $bad = [];
        foreach ($needByItem as $iid => $need) {
            $free = ($have[$iid] ?? 0) - (setting('reserve_pending', '0') === '1' ? ($reserved[$iid] ?? 0) : 0);
            if ($need > $free) {
                $bad[] = DB::val('SELECT item_code FROM items WHERE id=?', [$iid]) . " (need $need, available $free)";
            }
        }
        if ($bad) throw new UserError('Loading is more than available stock: ' . implode(', ', array_slice($bad, 0, 8)) . (count($bad) > 8 ? ' …' : ''));
    }

    private function sheetNo(int $route, string $month, int $exclude = 0): string
    {
        $code = (string)DB::val('SELECT route_code FROM routes WHERE id=?', [$route]);
        $base = 'OS-' . str_replace('-', '', $month) . '-' . $code;
        $n = (int)DB::val('SELECT COUNT(*) FROM order_sheets WHERE route_id=? AND order_month=? AND deleted_at IS NULL AND id<>?', [$route, $month, $exclude]);
        if ($n > 0 && setting('allow_second_sheet', '0') !== '1') {
            throw new UserError("Route $code already has an order sheet for $month. Edit that sheet, or allow a second sheet in Settings.");
        }
        $no = $base . ($n ? '-' . ($n + 1) : '');
        while (DB::val('SELECT id FROM order_sheets WHERE order_sheet_no=?', [$no])) $no = $base . '-' . (++$n + 1);
        return $no;
    }

    public function save(): void
    {
        $id = input_int('id');
        Auth::authorize($id ? 'order_sheets.edit' : 'order_sheets.create');
        keep_old();
        $route = input_int('route_id');
        $month = (string)input('order_month');
        if (!$route) throw new UserError('Choose a route.');
        if (!preg_match('/^\d{4}-\d{2}$/', $month)) throw new UserError('Choose the month.');
        ensure_month_open($month . '-01');
        $lines = $this->readLines();
        if (!$lines) throw new UserError('Add at least one item with an order or sample quantity.');
        $id = DB::tx(function () use ($id, $route, $month, $lines) {
            $this->checkStock(array_map(fn($l) => $l['loading_qty'], $lines), $id);
            $data = ['route_id' => $route, 'order_month' => $month, 'remarks' => input('remarks') ?: null, 'updated_by' => Auth::id(), 'updated_at' => now()];
            if ($id) {
                $s = DB::row('SELECT * FROM order_sheets WHERE id=? AND deleted_at IS NULL FOR UPDATE', [$id]);
                if (!$s || $s['status'] !== 'pending') throw new UserError('Only pending sheets can be edited.');
                if ((int)$s['route_id'] !== $route || $s['order_month'] !== $month) $data['order_sheet_no'] = $this->sheetNo($route, $month, $id);
                DB::update('order_sheets', $data, 'id=?', [$id]);
                DB::run('DELETE FROM order_sheet_items WHERE order_sheet_id=?', [$id]);
                audit("Updated order sheet {$s['order_sheet_no']}", 'order_sheets', $id);
            } else {
                $soId = nullable_id(input('sales_order_id'));
                $data += ['order_sheet_no' => $this->sheetNo($route, $month), 'sales_order_id' => $soId, 'status' => 'pending', 'created_by' => Auth::id(), 'created_at' => now()];
                $id = DB::insert('order_sheets', $data);
                if ($soId) DB::run("UPDATE sales_orders SET status='linked' WHERE id=? AND status='open'", [$soId]);
                audit("Created order sheet {$data['order_sheet_no']}", 'order_sheets', $id);
            }
            foreach ($lines as $iid => $l) DB::insert('order_sheet_items', ['order_sheet_id' => $id, 'item_id' => $iid] + $l);
            return $id;
        });
        clear_old();
        flash('success', 'Order sheet saved.');
        redirect('order-sheets/show', ['id' => $id]);
    }

    public function bulk(): void
    {
        Auth::authorize('order_sheets.create');
        $month = input('month') ?: date('Y-m');
        $routes = DB::all("SELECT r.id, r.route_code, r.route_name, (SELECT os.order_sheet_no FROM order_sheets os WHERE os.route_id=r.id AND os.order_month=? AND os.deleted_at IS NULL LIMIT 1) existing FROM routes r WHERE r.deleted_at IS NULL ORDER BY r.route_code", [$month]);
        $pending = DB::all("SELECT os.id, os.order_sheet_no, r.route_code FROM order_sheets os JOIN routes r ON r.id=os.route_id WHERE os.status='pending' AND os.deleted_at IS NULL ORDER BY os.order_month DESC, r.route_code");
        view('sheets/bulk', ['month' => $month, 'routes' => $routes, 'pending' => $pending, 'title' => 'Bulk order sheets']);
    }

    /** Same item list for many routes: one sheet per route. */
    public function bulkCreate(): void
    {
        Auth::authorize('order_sheets.create');
        $month = (string)input('order_month');
        if (!preg_match('/^\d{4}-\d{2}$/', $month)) throw new UserError('Choose the month.');
        ensure_month_open($month . '-01');
        $routes = array_values(array_unique(array_filter(array_map('intval', (array)($_POST['routes'] ?? [])))));
        if (!$routes) throw new UserError('Tick at least one route.');
        $lines = $this->readLines();
        if (!$lines) throw new UserError('Add at least one item.');
        [$made, $skipped] = DB::tx(function () use ($month, $routes, $lines) {
            $this->checkStock(array_map(fn($l) => $l['loading_qty'] * count($routes), $lines));
            $made = []; $skipped = [];
            foreach ($routes as $r) {
                try { $no = $this->sheetNo($r, $month); } catch (UserError $e) { $skipped[] = DB::val('SELECT route_code FROM routes WHERE id=?', [$r]); continue; }
                $id = DB::insert('order_sheets', ['order_sheet_no' => $no, 'order_month' => $month, 'route_id' => $r, 'status' => 'pending', 'remarks' => input('remarks') ?: 'Bulk created', 'created_by' => Auth::id(), 'created_at' => now(), 'updated_at' => now()]);
                foreach ($lines as $iid => $l) DB::insert('order_sheet_items', ['order_sheet_id' => $id, 'item_id' => $iid] + $l);
                $made[] = $no;
            }
            if ($made) audit('Bulk created order sheets: ' . implode(', ', $made), 'order_sheets', null, ['month' => $month]);
            return [$made, $skipped];
        });
        flash($made ? 'success' : 'warning', count($made) . ' order sheet(s) created.' . ($skipped ? ' Skipped (already have a sheet): ' . implode(', ', $skipped) . '.' : ''));
        redirect('order-sheets', ['month' => $month]);
    }

    /** Adds the same items to many pending sheets (adds to existing quantities). */
    public function bulkAdd(): void
    {
        Auth::authorize('order_sheets.edit');
        $ids = array_values(array_unique(array_filter(array_map('intval', (array)($_POST['sheets'] ?? [])))));
        if (!$ids) throw new UserError('Tick at least one pending sheet.');
        $lines = $this->readLines();
        if (!$lines) throw new UserError('Add at least one item.');
        $n = DB::tx(function () use ($ids, $lines) {
            $this->checkStock(array_map(fn($l) => $l['loading_qty'] * count($ids), $lines));
            $n = 0;
            foreach ($ids as $id) {
                $s = DB::row("SELECT * FROM order_sheets WHERE id=? AND status='pending' AND deleted_at IS NULL FOR UPDATE", [$id]);
                if (!$s) continue;
                foreach ($lines as $iid => $l) {
                    DB::run('INSERT INTO order_sheet_items (order_sheet_id, item_id, order_qty, sample_qty, loading_qty) VALUES (?,?,?,?,?)
                        ON DUPLICATE KEY UPDATE order_qty=order_qty+VALUES(order_qty), sample_qty=sample_qty+VALUES(sample_qty), loading_qty=loading_qty+VALUES(loading_qty)',
                        [$id, $iid, $l['order_qty'], $l['sample_qty'], $l['loading_qty']]);
                }
                $n++;
            }
            // re-check the combined totals per sheet
            foreach ($ids as $id) $this->checkStock(array_column(DB::all('SELECT item_id, loading_qty FROM order_sheet_items WHERE order_sheet_id=?', [$id]), 'loading_qty', 'item_id'), $id);
            audit("Bulk added items to $n order sheet(s)", 'order_sheets', null, ['sheets' => $ids, 'items' => array_keys($lines)]);
            return $n;
        });
        flash('success', "Items added to $n sheet(s).");
        redirect('order-sheets', ['status' => 'pending']);
    }

    public function show(): void
    {
        Auth::authorize('order_sheets.view');
        $s = $this->find(input_int('id'));
        $lines = $this->lines((int)$s['id']);
        $batches = [];
        foreach (DB::all('SELECT ob.*, b.batch_no, osi.item_id FROM order_sheet_item_batches ob JOIN order_sheet_items osi ON osi.id=ob.order_sheet_item_id JOIN item_batches b ON b.id=ob.batch_id WHERE osi.order_sheet_id=? ORDER BY ob.id', [$s['id']]) as $b) {
            $batches[(int)$b['item_id']][$b['kind']][] = $b;
        }
        $avail = $s['status'] === 'pending' ? StockService::balances(0, array_column($lines, 'item_id')) : [];
        view('sheets/show', ['s' => $s, 'lines' => $lines, 'batches' => $batches, 'avail' => $avail, 'title' => $s['order_sheet_no']]);
    }

    public function print(): void
    {
        Auth::authorize('order_sheets.view');
        $s = $this->find(input_int('id'));
        $batches = [];
        foreach (DB::all("SELECT ob.qty, ob.kind, b.batch_no, osi.item_id FROM order_sheet_item_batches ob JOIN order_sheet_items osi ON osi.id=ob.order_sheet_item_id JOIN item_batches b ON b.id=ob.batch_id WHERE osi.order_sheet_id=? ORDER BY ob.id", [$s['id']]) as $b) {
            $batches[(int)$b['item_id']][$b['kind']][] = $b['batch_no'] . ' ×' . $b['qty'];
        }
        view('sheets/print', ['s' => $s, 'lines' => $this->lines((int)$s['id']), 'batches' => $batches, 'kind' => input('kind') === 'unloading' ? 'unloading' : 'loading', 'title' => (input('kind') === 'unloading' ? 'Unloading sheet' : 'Loading sheet')], 'print');
    }

    /** Loading: warehouse → route, FIFO by batch. */
    public function process(): void
    {
        Auth::authorize('loading.approve');
        $id = input_int('id');
        DB::tx(function () use ($id) {
            $s = DB::row('SELECT * FROM order_sheets WHERE id=? AND deleted_at IS NULL FOR UPDATE', [$id]);
            if (!$s || $s['status'] !== 'pending') throw new UserError('Only pending sheets can be loaded.');
            ensure_month_open(today());
            foreach (DB::all('SELECT * FROM order_sheet_items WHERE order_sheet_id=? AND loading_qty>0', [$id]) as $l) {
                $parts = StockService::transfer((int)$l['item_id'], (int)$l['loading_qty'], 0, (int)$s['route_id'], 'loading', 'order_sheet', $id, $s['order_sheet_no'], ['out_type' => 'loading_out', 'in_type' => 'loading_in']);
                foreach ($parts as [$bid, $q]) DB::insert('order_sheet_item_batches', ['order_sheet_item_id' => $l['id'], 'batch_id' => $bid, 'kind' => 'loading', 'qty' => $q]);
            }
            DB::run("UPDATE order_sheets SET status='processed', loaded_at=NOW(), loaded_by=? WHERE id=?", [Auth::id(), $id]);
            audit("Loaded order sheet {$s['order_sheet_no']} (warehouse → route)", 'order_sheets', $id);
        });
        flash('success', 'Loading processed. Stock moved from the warehouse to the route.');
        back();
    }

    public function stockOut(): void
    {
        Auth::authorize('route_stock_out.approve');
        $s = $this->find(input_int('id'));
        if ($s['status'] !== 'processed') throw new UserError('Only loaded sheets can be marked as stock out.');
        DB::run("UPDATE order_sheets SET status='stock_out_processed', stock_out_at=NOW(), stock_out_by=? WHERE id=? AND status='processed'", [Auth::id(), $s['id']]);
        audit("Route stock out {$s['order_sheet_no']}", 'order_sheets', $s['id']);
        flash('success', 'Marked as stock out. The sheet is ready for unloading when the vehicle returns.');
        back();
    }

    /** One step back: stock out → loaded, or loaded → pending (stock goes back to the same batches). */
    public function reverse(): void
    {
        Auth::authorize('order_sheets.reverse');
        $id = input_int('id');
        $reason = trim((string)input('reason'));
        if ($reason === '') throw new UserError('A reason is required.');
        $to = DB::tx(function () use ($id, $reason) {
            $s = DB::row('SELECT * FROM order_sheets WHERE id=? AND deleted_at IS NULL FOR UPDATE', [$id]);
            if (!$s) throw new UserError('Sheet not found.');
            if ($s['status'] === 'stock_out_processed') {
                DB::run("UPDATE order_sheets SET status='processed', stock_out_at=NULL, stock_out_by=NULL WHERE id=?", [$id]);
                $to = 'processed';
            } elseif ($s['status'] === 'processed') {
                ensure_month_open(today());
                $rows = DB::all("SELECT ob.*, osi.item_id FROM order_sheet_item_batches ob JOIN order_sheet_items osi ON osi.id=ob.order_sheet_item_id WHERE osi.order_sheet_id=? AND ob.kind='loading'", [$id]);
                foreach ($rows as $b) {
                    StockService::takeFrom((int)$b['batch_id'], (int)$b['item_id'], (int)$s['route_id'], 'good', (int)$b['qty'], 'loading_reversed', 'order_sheet', $id, $s['order_sheet_no'], $reason);
                    StockService::addTo((int)$b['batch_id'], (int)$b['item_id'], 0, 'good', (int)$b['qty'], 'loading_reversed', 'order_sheet', $id, $s['order_sheet_no'], null, $reason);
                }
                DB::run("DELETE ob FROM order_sheet_item_batches ob JOIN order_sheet_items osi ON osi.id=ob.order_sheet_item_id WHERE osi.order_sheet_id=? AND ob.kind='loading'", [$id]);
                DB::run("UPDATE order_sheets SET status='pending', loaded_at=NULL, loaded_by=NULL WHERE id=?", [$id]);
                $to = 'pending';
            } else {
                throw new UserError('Use Unloading → Reverse for unloaded sheets. Pending sheets need no reversal.');
            }
            audit("Reversed order sheet {$s['order_sheet_no']}: {$s['status']} → $to", 'order_sheets', $id, ['reason' => $reason]);
            return $to;
        });
        flash('success', 'Sheet moved back to ' . (self::FLOW[$to] ?? $to) . '.');
        back();
    }

    public function delete(): void
    {
        Auth::authorize('order_sheets.delete');
        $s = $this->find(input_int('id'));
        if ($s['status'] !== 'pending') throw new UserError('Only pending sheets can be deleted.');
        DB::tx(function () use ($s) {
            DB::run('UPDATE order_sheets SET deleted_at=NOW(), updated_by=? WHERE id=?', [Auth::id(), $s['id']]);
            if ($s['sales_order_id']) DB::run("UPDATE sales_orders SET status='open' WHERE id=? AND status='linked'", [$s['sales_order_id']]);
            audit("Deleted order sheet {$s['order_sheet_no']}", 'order_sheets', $s['id'], ['reason' => input('reason')]);
        });
        flash('success', 'Order sheet deleted.');
        redirect('order-sheets');
    }

    public function find(int $id): array
    {
        $s = DB::row("SELECT os.*, r.route_code, r.route_name, so.order_no, cu.name created_user, lu.name loaded_user, su.name stock_out_user, uu.name unloaded_user, pu.name completed_user,
            CONCAT(rep.employee_code,' - ',rep.employee_name) rep, CONCAT(drv.employee_code,' - ',drv.employee_name) driver
            FROM order_sheets os JOIN routes r ON r.id=os.route_id LEFT JOIN sales_orders so ON so.id=os.sales_order_id
            LEFT JOIN employees rep ON rep.id=r.default_rep_id LEFT JOIN employees drv ON drv.id=r.default_driver_id
            LEFT JOIN users cu ON cu.id=os.created_by LEFT JOIN users lu ON lu.id=os.loaded_by LEFT JOIN users su ON su.id=os.stock_out_by
            LEFT JOIN users uu ON uu.id=os.unloaded_by LEFT JOIN users pu ON pu.id=os.completed_by WHERE os.id=? AND os.deleted_at IS NULL", [$id]);
        if (!$s) abort(404);
        return $s;
    }

    public function lines(int $id): array
    {
        return DB::all('SELECT osi.*, i.item_code, i.item_name, i.ref_name FROM order_sheet_items osi JOIN items i ON i.id=osi.item_id WHERE osi.order_sheet_id=? ORDER BY i.item_code', [$id]);
    }
}
