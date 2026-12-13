<?php
declare(strict_types=1);

/** Sample templates: a named set of items (with prices) that is placed with a customer. */
final class SamplesController
{
    public function index(): void
    {
        Auth::authorize('samples.view');
        $sql = "SELECT s.*, p.plan_code, (SELECT COUNT(*) FROM sample_items WHERE sample_id=s.id) item_count, (SELECT COALESCE(SUM(qty),0) FROM sample_items WHERE sample_id=s.id) qty_total,
            (SELECT COUNT(*) FROM customer_samples WHERE sample_id=s.id AND is_removed=0) active_count
            FROM samples s LEFT JOIN plans p ON p.id=s.plan_id WHERE s.deleted_at IS NULL";
        $p = [];
        if ($q = input('q')) { $sql .= ' AND (s.sample_code LIKE ? OR s.sample_name LIKE ?)'; array_push($p, "%$q%", "%$q%"); }
        if ($pl = input_int('plan_id')) { $sql .= ' AND s.plan_id=?'; $p[] = $pl; }
        view('samples/index', ['page' => paginate($sql . ' ORDER BY s.sample_code', $p), 'title' => 'Samples']);
    }

    public function create(): void
    {
        Auth::authorize('samples.create');
        $src = input_int('copy') ? $this->find(input_int('copy')) : null;
        $s = ['id' => 0, 'sample_code' => CodeService::next('samples', 'sample_code', 'SMP', 4), 'sample_name' => $src ? $src['sample_name'] . ' (copy)' : '', 'plan_id' => $src['plan_id'] ?? null, 'is_active' => 1, 'total' => 0];
        view('samples/form', ['s' => $s, 'lines' => $src ? $this->lines((int)$src['id']) : [], 'title' => 'New sample']);
    }

    public function edit(): void
    {
        Auth::authorize('samples.edit');
        $s = $this->find(input_int('id'));
        view('samples/form', ['s' => $s, 'lines' => $this->lines((int)$s['id']), 'title' => 'Edit sample ' . $s['sample_code']]);
    }

    public function show(): void
    {
        Auth::authorize('samples.view');
        $s = $this->find(input_int('id'));
        $assigned = DB::all("SELECT cs.id, cs.customer_sample_code, cs.assigned_date, cs.status, c.customer_code, c.customer_name, r.route_code FROM customer_samples cs JOIN customers c ON c.id=cs.customer_id JOIN routes r ON r.id=cs.route_id WHERE cs.sample_id=? AND cs.is_removed=0 ORDER BY cs.id DESC LIMIT 200", [$s['id']]);
        view('samples/show', ['s' => $s, 'lines' => $this->lines((int)$s['id']), 'assigned' => $assigned, 'title' => $s['sample_code']]);
    }

    public function save(): void
    {
        $id = input_int('id');
        Auth::authorize($id ? 'samples.edit' : 'samples.create');
        keep_old();
        $name = trim((string)input('sample_name'));
        if ($name === '') throw new UserError('Sample name is required.');
        $lines = [];
        foreach ((array)($_POST['lines'] ?? []) as $l) {
            $iid = (int)($l['item_id'] ?? 0);
            $q = (int)($l['qty'] ?? 0);
            if ($iid <= 0 || $q <= 0) continue;
            if (isset($lines[$iid])) throw new UserError('An item is listed twice. Put it on one line.');
            $lines[$iid] = ['item_id' => $iid, 'qty' => $q, 'price' => max(0, (float)($l['price'] ?? 0))];
        }
        if (!$lines) throw new UserError('Add at least one item.');
        $total = array_sum(array_map(fn($l) => $l['qty'] * $l['price'], $lines));
        $id = DB::tx(function () use ($id, $name, $lines, $total) {
            $data = ['sample_name' => $name, 'plan_id' => nullable_id(input('plan_id')), 'total' => $total, 'is_active' => input('is_active') ? 1 : 0, 'updated_by' => Auth::id(), 'updated_at' => now()];
            if ($id) {
                $old = $this->find($id);
                DB::update('samples', $data, 'id=?', [$id]);
                DB::run('DELETE FROM sample_items WHERE sample_id=?', [$id]);
                audit("Updated sample {$old['sample_code']}", 'samples', $id, ['old_total' => $old['total'], 'new_total' => $total]);
            } else {
                $data += ['sample_code' => CodeService::next('samples', 'sample_code', 'SMP', 4), 'created_by' => Auth::id(), 'created_at' => now()];
                $id = DB::insert('samples', $data);
                audit("Created sample {$data['sample_code']}", 'samples', $id);
            }
            foreach ($lines as $l) DB::insert('sample_items', ['sample_id' => $id] + $l);
            return $id;
        });
        clear_old();
        flash('success', 'Sample saved.');
        redirect('samples/show', ['id' => $id]);
    }

    public function delete(): void
    {
        Auth::authorize('samples.delete');
        $s = $this->find(input_int('id'));
        if ((int)DB::val('SELECT COUNT(*) FROM customer_samples WHERE sample_id=? AND is_removed=0', [$s['id']])) {
            throw new UserError('This sample is still placed with customers. Remove those first.');
        }
        DB::run('UPDATE samples SET deleted_at=NOW(), updated_by=? WHERE id=?', [Auth::id(), $s['id']]);
        audit("Deleted sample {$s['sample_code']}", 'samples', $s['id']);
        flash('success', 'Sample deleted.');
        redirect('samples');
    }

    private function find(int $id): array
    {
        $s = DB::row('SELECT s.*, p.plan_code, p.total_amount plan_total FROM samples s LEFT JOIN plans p ON p.id=s.plan_id WHERE s.id=? AND s.deleted_at IS NULL', [$id]);
        if (!$s) abort(404);
        return $s;
    }

    private function lines(int $id): array
    {
        return DB::all('SELECT si.*, i.item_code, i.item_name FROM sample_items si JOIN items i ON i.id=si.item_id WHERE si.sample_id=? ORDER BY si.id', [$id]);
    }
}

/** Samples placed with customers: assign, status flow with history, reverse, remove. */
final class AssignedSamplesController
{
    public function index(): void
    {
        Auth::authorize('sample_assign.view');
        $sql = "SELECT cs.*, c.customer_code, c.customer_name, r.route_code, s.sample_code, s.sample_name, rep.employee_code rep_code, drv.employee_code driver_code,
            DATEDIFF(CURDATE(), cs.assigned_date) age
            FROM customer_samples cs JOIN customers c ON c.id=cs.customer_id JOIN routes r ON r.id=cs.route_id JOIN samples s ON s.id=cs.sample_id
            LEFT JOIN employees rep ON rep.id=cs.representative_id LEFT JOIN employees drv ON drv.id=cs.driver_id WHERE 1=1";
        $p = [];
        if (!input('removed')) $sql .= ' AND cs.is_removed=0'; else $sql .= ' AND cs.is_removed=1';
        if ($r = input_int('route_id')) { $sql .= ' AND cs.route_id=?'; $p[] = $r; }
        if ($q = input('q')) { $sql .= ' AND (cs.customer_sample_code LIKE ? OR c.customer_code LIKE ? OR c.customer_name LIKE ?)'; array_push($p, "%$q%", "%$q%", "%$q%"); }
        if ($st = input('status')) { $sql .= ' AND cs.status=?'; $p[] = $st; }
        if ($sm = input_int('sample_id')) { $sql .= ' AND cs.sample_id=?'; $p[] = $sm; }
        if ($rep = input_int('rep_id')) { $sql .= ' AND cs.representative_id=?'; $p[] = $rep; }
        if ($f = input('from')) { $sql .= ' AND cs.assigned_date>=?'; $p[] = $f; }
        if ($t = input('to')) { $sql .= ' AND cs.assigned_date<=?'; $p[] = $t; }
        $sql .= ' ORDER BY cs.id DESC';
        if (input('export') && Auth::can('reports.export')) {
            csv_download('assigned_samples_' . date('Ymd') . '.csv', ['Code', 'Assigned', 'Route', 'Customer', 'Sample', 'Rep', 'Driver', 'Status', 'Reason', 'Total', 'Age days'],
                array_map(fn($r) => [$r['customer_sample_code'], $r['assigned_date'], $r['route_code'], $r['customer_code'] . ' ' . $r['customer_name'], $r['sample_code'], $r['rep_code'], $r['driver_code'], $r['status'], $r['status2'] ? (sample_reasons()[$r['status2']] ?? $r['status2']) : '', $r['total'], $r['age']], DB::all($sql, $p)));
        }
        $counts = DB::all("SELECT status, COUNT(*) n FROM customer_samples WHERE is_removed=0 GROUP BY status ORDER BY n DESC");
        view('samples/assigned_index', ['page' => paginate($sql, $p, input_int('per', 50)), 'counts' => $counts, 'title' => 'Assigned samples']);
    }

    public function create(): void
    {
        Auth::authorize('sample_assign.create');
        view('samples/assign_form', ['title' => 'Assign sample to customer']);
    }

    public function save(): void
    {
        Auth::authorize('sample_assign.create');
        keep_old();
        $route = input_int('route_id');
        $cust = input_int('customer_id');
        $sid = input_int('sample_id');
        $date = input('assigned_date') ?: today();
        if (!$route || !$cust || !$sid) throw new UserError('Choose the route, customer and sample.');
        ensure_month_open($date);
        $c = DB::row('SELECT * FROM customers WHERE id=? AND route_id=? AND deleted_at IS NULL', [$cust, $route]);
        if (!$c) throw new UserError('That customer is not on the selected route.');
        $s = DB::row('SELECT * FROM samples WHERE id=? AND deleted_at IS NULL AND is_active=1', [$sid]);
        if (!$s) throw new UserError('Sample not found or inactive.');
        $items = DB::all('SELECT si.*, i.item_code FROM sample_items si JOIN items i ON i.id=si.item_id WHERE si.sample_id=?', [$sid]);
        if (!$items) throw new UserError('This sample has no items.');
        $id = DB::tx(function () use ($route, $c, $s, $items, $date) {
            $code = CodeService::monthly('customer_samples', 'customer_sample_code', 'CS', $date);
            $id = DB::insert('customer_samples', [
                'customer_id' => $c['id'], 'sample_id' => $s['id'], 'route_id' => $route, 'driver_id' => nullable_id(input('driver_id')), 'representative_id' => nullable_id(input('representative_id')),
                'customer_sample_code' => $code, 'assigned_date' => $date, 'last_update' => now(), 'status' => 'Assigned', 'total' => $s['total'],
                'created_by' => Auth::id(), 'created_at' => now(), 'updated_at' => now(),
            ]);
            foreach ($items as $it) {
                $parts = StockService::transfer((int)$it['item_id'], (int)$it['qty'], $route, null, 'sample_assigned', 'customer_sample', $id, $code, ['customer_id' => (int)$c['id'], 'remarks' => 'To customer ' . $c['customer_code']]);
                foreach ($parts as [$bid, $q]) {
                    DB::insert('customer_sample_items', ['customer_sample_id' => $id, 'item_id' => $it['item_id'], 'batch_id' => $bid, 'qty' => $q, 'price' => $it['price']]);
                }
            }
            DB::insert('status_history', ['sample_id' => $id, 'status' => 'Assigned', 'remarks' => 'Assigned to ' . $c['customer_code'], 'updated_by' => Auth::id(), 'updated_at' => now()]);
            audit("Assigned sample {$s['sample_code']} to {$c['customer_code']} ($code)", 'customer_samples', $id);
            return $id;
        });
        clear_old();
        flash('success', 'Sample assigned. Stock moved off the route.');
        if (input('again')) redirect('assigned-samples/create', ['route_id' => $route, 'sample_id' => $sid]);
        redirect('assigned-samples/show', ['id' => $id]);
    }

    public function show(): void
    {
        Auth::authorize('sample_assign.view');
        $cs = $this->find(input_int('id'));
        $items = DB::all('SELECT csi.*, i.item_code, i.item_name, b.batch_no FROM customer_sample_items csi JOIN items i ON i.id=csi.item_id LEFT JOIN item_batches b ON b.id=csi.batch_id WHERE csi.customer_sample_id=? ORDER BY csi.id', [$cs['id']]);
        $history = DB::all('SELECT h.*, u.name user FROM status_history h LEFT JOIN users u ON u.id=h.updated_by WHERE h.sample_id=? ORDER BY h.id DESC', [$cs['id']]);
        view('samples/assigned_show', ['cs' => $cs, 'items' => $items, 'history' => $history, 'title' => $cs['customer_sample_code']]);
    }

    /** Single or bulk status update: ids[] or id */
    public function updateStatus(): void
    {
        Auth::authorize('sample_status.edit');
        $ids = $this->ids();
        $status = (string)input('status');
        if (!in_array($status, sample_statuses(), true)) throw new UserError('Choose a valid status.');
        $reason = input_int('status2') ?: null;
        if ($reason !== null && !isset(sample_reasons()[$reason])) throw new UserError('Choose a valid reason code.');
        $remarks = trim((string)input('remarks')) ?: null;
        $n = DB::tx(function () use ($ids, $status, $reason, $remarks) {
            $n = 0;
            foreach ($ids as $id) {
                $cs = DB::row('SELECT * FROM customer_samples WHERE id=? AND is_removed=0 FOR UPDATE', [$id]);
                if (!$cs) continue;
                DB::insert('status_history', ['sample_id' => $id, 'status' => $status, 'status2' => $reason, 'previous_status' => $cs['status'], 'previous_status2' => $cs['status2'], 'remarks' => $remarks, 'updated_by' => Auth::id(), 'updated_at' => now()]);
                DB::run('UPDATE customer_samples SET status=?, status2=?, last_update=NOW(), updated_by=?, updated_at=NOW() WHERE id=?', [$status, $reason, Auth::id(), $id]);
                $n++;
            }
            audit("Sample status set to $status for $n sample(s)", 'customer_samples', count($ids) === 1 ? $ids[0] : null, ['ids' => $ids, 'status' => $status, 'reason' => $reason]);
            return $n;
        });
        flash('success', "Status updated for $n sample(s).");
        back();
    }

    public function reverseStatus(): void
    {
        Auth::authorize('samples.reverse');
        $id = input_int('id');
        DB::tx(function () use ($id) {
            $cs = DB::row('SELECT * FROM customer_samples WHERE id=? AND is_removed=0 FOR UPDATE', [$id]);
            if (!$cs) throw new UserError('Sample not found or removed.');
            $h = DB::row('SELECT * FROM status_history WHERE sample_id=? AND is_reversed=0 AND previous_status IS NOT NULL ORDER BY id DESC LIMIT 1', [$id]);
            if (!$h) throw new UserError('There is no status change to reverse.');
            DB::run('UPDATE status_history SET is_reversed=1 WHERE id=?', [$h['id']]);
            DB::insert('status_history', ['sample_id' => $id, 'status' => $h['previous_status'], 'status2' => $h['previous_status2'], 'previous_status' => $cs['status'], 'previous_status2' => $cs['status2'], 'remarks' => 'Reversed: ' . (input('reason') ?: ''), 'is_reversed' => 1, 'updated_by' => Auth::id(), 'updated_at' => now()]);
            DB::run('UPDATE customer_samples SET status=?, status2=?, last_update=NOW(), updated_by=?, updated_at=NOW() WHERE id=?', [$h['previous_status'], $h['previous_status2'], Auth::id(), $id]);
            audit("Reversed sample status {$cs['customer_sample_code']}: {$cs['status']} → {$h['previous_status']}", 'customer_samples', $id, ['reason' => input('reason')]);
        });
        flash('success', 'Last status change reversed.');
        back();
    }

    /** Removes samples from customers. When items came back, they return to the route, to the same batch. */
    public function bulkRemove(): void
    {
        Auth::authorize('sample_assign.delete');
        $ids = $this->ids();
        $reason = trim((string)input('reason'));
        if ($reason === '') throw new UserError('A reason is required to remove samples.');
        ensure_month_open(today());
        $back = (bool)input('return_stock');
        $n = DB::tx(function () use ($ids, $reason, $back) {
            $n = 0;
            foreach ($ids as $id) {
                $cs = DB::row('SELECT cs.*, c.customer_code FROM customer_samples cs JOIN customers c ON c.id=cs.customer_id WHERE cs.id=? AND cs.is_removed=0 FOR UPDATE', [$id]);
                if (!$cs) continue;
                DB::run('UPDATE customer_samples SET is_removed=1, removed_reason=?, removed_at=NOW(), removed_by=?, updated_at=NOW() WHERE id=?', [$reason . ($back ? ' (items returned)' : ''), Auth::id(), $id]);
                if ($back) {
                    foreach (DB::all('SELECT * FROM customer_sample_items WHERE customer_sample_id=?', [$id]) as $it) {
                        if ($it['batch_id']) {
                            StockService::addTo((int)$it['batch_id'], (int)$it['item_id'], (int)$cs['route_id'], 'good', (int)$it['qty'], 'sample_returned', 'customer_sample', $id, $cs['customer_sample_code'], null, 'From customer ' . $cs['customer_code'], (int)$cs['customer_id']);
                        }
                    }
                }
                DB::insert('status_history', ['sample_id' => $id, 'status' => 'Removed', 'previous_status' => $cs['status'], 'previous_status2' => $cs['status2'], 'remarks' => $reason, 'is_reversed' => 1, 'updated_by' => Auth::id(), 'updated_at' => now()]);
                $n++;
            }
            audit("Removed $n sample(s) from customers", 'customer_samples', count($ids) === 1 ? $ids[0] : null, ['ids' => $ids, 'reason' => $reason, 'items_returned' => $back]);
            return $n;
        });
        flash('success', "$n sample(s) removed" . ($back ? ' and items returned to route stock.' : '.'));
        back();
    }

    private function ids(): array
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', (array)($_POST['ids'] ?? [input_int('id')])))));
        if (!$ids) throw new UserError('Tick at least one sample.');
        return $ids;
    }

    private function find(int $id): array
    {
        $cs = DB::row("SELECT cs.*, c.customer_code, c.customer_name, c.phone1, c.address, r.route_code, r.route_name, s.sample_code, s.sample_name,
            CONCAT(rep.employee_code,' - ',rep.employee_name) rep, CONCAT(drv.employee_code,' - ',drv.employee_name) driver, ru.name removed_user
            FROM customer_samples cs JOIN customers c ON c.id=cs.customer_id JOIN routes r ON r.id=cs.route_id JOIN samples s ON s.id=cs.sample_id
            LEFT JOIN employees rep ON rep.id=cs.representative_id LEFT JOIN employees drv ON drv.id=cs.driver_id LEFT JOIN users ru ON ru.id=cs.removed_by WHERE cs.id=?", [$id]);
        if (!$cs) abort(404);
        return $cs;
    }
}
