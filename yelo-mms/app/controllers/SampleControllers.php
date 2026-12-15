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
        $s = ['id' => 0, 'sample_code' => '', 'sample_name' => $src ? $src['sample_name'] . ' (copy)' : '', 'plan_id' => $src['plan_id'] ?? null, 'is_active' => 1, 'total' => 0];
        view('samples/form', ['s' => $s, 'lines' => $src ? $this->lines((int)$src['id']) : []] + $this->formData() + ['title' => 'New sample']);
    }

    public function edit(): void
    {
        Auth::authorize('samples.edit');
        $s = $this->find(input_int('id'));
        view('samples/form', ['s' => $s, 'lines' => $this->lines((int)$s['id'])] + $this->formData((int)$s['id']) + ['title' => 'Edit sample ' . $s['sample_code']]);
    }

    /** Categories, items (with warehouse stock), plans (with the next code) and samples to copy from. */
    private function formData(int $exclude = 0): array
    {
        $stock = StockService::balances(0);
        $items = DB::all('SELECT id, category_id cat, item_code code, item_name name, COALESCE(ref_name, \'\') ref, assortment_price price FROM items WHERE deleted_at IS NULL AND is_active=1 ORDER BY item_code');
        foreach ($items as &$i) {
            $i['id'] = (int)$i['id']; $i['cat'] = (int)$i['cat']; $i['price'] = (float)$i['price']; $i['stock'] = (int)($stock[$i['id']] ?? 0);
        }
        unset($i);
        $plans = DB::all('SELECT id, plan_code, total_amount FROM plans WHERE deleted_at IS NULL ORDER BY plan_code');
        foreach ($plans as &$pl) $pl['next'] = self::nextCode((int)$pl['id']);
        unset($pl);
        return [
            'cats' => DB::all('SELECT c.id, c.code, c.name, (SELECT COUNT(*) FROM items i WHERE i.category_id=c.id AND i.deleted_at IS NULL AND i.is_active=1) n FROM categories c WHERE c.deleted_at IS NULL ORDER BY c.name'),
            'items' => $items,
            'plans' => $plans,
            'copyFrom' => DB::all("SELECT id, CONCAT(sample_code,' - ',sample_name) name FROM samples WHERE deleted_at IS NULL AND id<>? ORDER BY id DESC", [$exclude]),
        ];
    }

    /** Old system code: plan code + running number for the plan + (plan value), e.g. P2503(2500). */
    public static function nextCode(?int $planId): string
    {
        $pl = $planId ? DB::row('SELECT plan_code, total_amount FROM plans WHERE id=?', [$planId]) : null;
        if (!$pl) return CodeService::next('samples', 'sample_code', 'SMP', 4);
        $no = (int)DB::val('SELECT COUNT(*) FROM samples WHERE plan_id=?', [$planId]) + 1;
        do {
            $code = $pl['plan_code'] . str_pad((string)$no, 2, '0', STR_PAD_LEFT) . '(' . (int)$pl['total_amount'] . ')';
            $no++;
        } while (DB::val('SELECT id FROM samples WHERE sample_code=?', [$code]));
        return $code;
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
        if (!$lines) throw new UserError('Add at least one item to the sample.');
        if (!input_int('plan_id')) throw new UserError('Choose the plan.');
        $total = array_sum(array_map(fn($l) => $l['qty'] * $l['price'], $lines));
        $id = DB::tx(function () use ($id, $name, $lines, $total) {
            $data = ['sample_name' => $name, 'plan_id' => nullable_id(input('plan_id')), 'total' => $total, 'is_active' => input('is_active') ? 1 : 0, 'updated_by' => Auth::id(), 'updated_at' => now()];
            if ($id) {
                $old = $this->find($id);
                DB::update('samples', $data, 'id=?', [$id]);
                DB::run('DELETE FROM sample_items WHERE sample_id=?', [$id]);
                audit("Updated sample {$old['sample_code']}", 'samples', $id, ['old_total' => $old['total'], 'new_total' => $total]);
            } else {
                $data += ['sample_code' => self::nextCode($data['plan_id'] ? (int)$data['plan_id'] : null), 'created_by' => Auth::id(), 'created_at' => now()];
                $id = DB::insert('samples', $data);
                audit("Created sample {$data['sample_code']}", 'samples', $id);
            }
            foreach ($lines as $l) DB::insert('sample_items', ['sample_id' => $id] + $l);
            return $id;
        });
        clear_old();
        flash('success', 'Sample saved: ' . DB::val('SELECT sample_code FROM samples WHERE id=?', [$id]));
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
        return DB::all('SELECT si.*, i.item_code, i.item_name, i.ref_name FROM sample_items si JOIN items i ON i.id=si.item_id WHERE si.sample_id=? ORDER BY si.id', [$id]);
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
            csv_download('assigned_samples_' . date('Ymd') . '.csv', ['Code', 'Assigned', 'Route', 'Customer', 'Sample', 'Rep', 'Driver', 'Status', 'Chit code', 'Total', 'Age days'],
                array_map(fn($r) => [$r['customer_sample_code'], $r['assigned_date'], $r['route_code'], $r['customer_code'] . ' ' . $r['customer_name'], $r['sample_code'], $r['rep_code'], $r['driver_code'], sample_status_label($r['status'], $r['status2']), (string)$r['seettu_code'], $r['total'], $r['age']], DB::all($sql, $p)));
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
        $items = DB::all('SELECT csi.*, i.item_code, i.item_name, i.ref_name, b.batch_no FROM customer_sample_items csi JOIN items i ON i.id=csi.item_id LEFT JOIN item_batches b ON b.id=csi.batch_id WHERE csi.customer_sample_id=? ORDER BY csi.id', [$cs['id']]);
        $history = DB::all('SELECT h.*, u.name user FROM status_history h LEFT JOIN users u ON u.id=h.updated_by WHERE h.sample_id=? ORDER BY h.id DESC', [$cs['id']]);
        view('samples/assigned_show', ['cs' => $cs, 'items' => $items, 'history' => $history, 'title' => $cs['customer_sample_code']]);
    }

    /**
     * "Update sample" screen (old system method): choose a customer, see the samples placed
     * there in two lists (main and On & Hold), and update each one with SO / SR / SH / Reason.
     */
    public function update(): void
    {
        Auth::authorize('sample_status.edit');
        $cust = input_int('customer_id');
        $c = $cust ? DB::row('SELECT c.*, r.route_code, r.route_name FROM customers c LEFT JOIN routes r ON r.id=c.route_id WHERE c.id=? AND c.deleted_at IS NULL', [$cust]) : null;
        $rows = $c ? $this->customerRows((int)$c['id']) : [];
        if (is_ajax()) {
            ob_start();
            view('samples/_update_lists', ['rows' => $rows, 'c' => $c], null);
            json_out(['ok' => true, 'html' => ob_get_clean()]);
        }
        $customers = DB::all("SELECT c.id, CONCAT(c.customer_code,' - ',c.customer_name, IF(r.route_code IS NULL,'',CONCAT('  (',r.route_code,')'))) name,
            (SELECT COUNT(*) FROM customer_samples cs WHERE cs.customer_id=c.id AND cs.is_removed=0) n
            FROM customers c LEFT JOIN routes r ON r.id=c.route_id WHERE c.deleted_at IS NULL ORDER BY c.customer_code");
        view('samples/update', ['customers' => $customers, 'c' => $c, 'rows' => $rows, 'title' => 'Update samples']);
    }

    private function customerRows(int $customerId): array
    {
        return DB::all("SELECT cs.*, s.sample_code, s.sample_name, r.route_code FROM customer_samples cs JOIN samples s ON s.id=cs.sample_id JOIN routes r ON r.id=cs.route_id
            WHERE cs.customer_id=? AND cs.is_removed=0 ORDER BY cs.last_update DESC, cs.id DESC", [$customerId]);
    }

    /** True when a main-list sample is already closed with SO or SR (old rule: the row is locked). */
    public static function isLocked(array $cs): bool
    {
        return (int)$cs['sor'] !== 2 && in_array($cs['status'], ['SO', 'SR'], true);
    }

    /**
     * Status update, single or bulk (ids[] or id). Takes status + status2, or choice = "SO|On & Return".
     * Old rules: SO creates the chit code, SO "On & Hold" opens a copy in the On & Hold list,
     * main-list samples already on SO / SR are locked until the change is reversed.
     */
    public function updateStatus(): void
    {
        Auth::authorize('sample_status.edit');
        $ids = $this->ids();
        $status = (string)input('status');
        $detail = trim((string)input('status2'));
        if (($ch = (string)input('choice')) !== '') {
            [$status, $detail] = array_pad(explode('|', $ch, 2), 2, '');
            if ($status === 'SH' && trim((string)input('members')) !== '') $detail = trim((string)input('members'));
        }
        if (!in_array($status, sample_statuses(), true)) throw new UserError('Choose SO, SR, SH or a reason.');
        if ($status === 'SH') {
            $detail = mb_substr($detail !== '' ? $detail : '5(no) Members', 0, 60);
        } elseif ($status === 'Reason') {
            if (!isset(sample_reasons()[(int)$detail])) throw new UserError('Please select a reason.');
            $detail = (string)(int)$detail;
        }
        $date = (string)(input('update_date') ?: today());
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) || strtotime($date) === false) throw new UserError('Enter a valid update date.');
        if ($date > today()) throw new UserError('The update date cannot be in the future.');
        ensure_month_open($date);
        $remarks = trim((string)input('remarks')) ?: null;
        $done = DB::tx(function () use ($ids, $status, $detail, $date, $remarks) {
            $done = [];
            foreach ($ids as $id) {
                $cs = DB::row('SELECT * FROM customer_samples WHERE id=? AND is_removed=0 FOR UPDATE', [$id]);
                if (!$cs) continue;
                $hold = (int)$cs['sor'] === 2;
                if (in_array($status, ['SO', 'SR'], true) && !in_array($detail, sample_status_options($status, $hold), true)) {
                    throw new UserError("Choose a valid $status option for {$cs['customer_sample_code']}.");
                }
                if (self::isLocked($cs)) {
                    if (count($ids) === 1) throw new UserError("{$cs['customer_sample_code']} is already {$cs['status']}. Reverse it first to change it.");
                    continue;
                }
                $when = $date . ' ' . date('H:i:s');
                $chit = $status === 'SO' ? $cs['customer_sample_code'] . ' - ON' : null;
                DB::insert('status_history', ['sample_id' => $id, 'status' => $status, 'status2' => $detail, 'previous_status' => $cs['status'], 'previous_status2' => $cs['status2'], 'remarks' => $remarks, 'status_date' => $date, 'updated_by' => Auth::id(), 'updated_at' => now()]);
                DB::run('UPDATE customer_samples SET status=?, status2=?, seettu_code=?, last_update=?, updated_by=?, updated_at=NOW() WHERE id=?', [$status, $detail, $chit, $when, Auth::id(), $id]);
                // SO + On & Hold on a main-list sample: open its copy in the On & Hold list (old: code-SO&H, sor 2).
                if ($status === 'SO' && $detail === 'On & Hold' && !$hold) {
                    $code = $cs['customer_sample_code'] . '-SO&H';
                    if (!DB::val('SELECT id FROM customer_samples WHERE customer_sample_code=?', [$code])) {
                        $hid = DB::insert('customer_samples', [
                            'customer_id' => $cs['customer_id'], 'sample_id' => $cs['sample_id'], 'route_id' => $cs['route_id'], 'driver_id' => $cs['driver_id'], 'representative_id' => $cs['representative_id'],
                            'customer_sample_code' => $code, 'assigned_date' => $cs['assigned_date'], 'last_update' => $when, 'status' => 'SO', 'status2' => 'On & Hold', 'sor' => 2, 'parent_id' => $id,
                            'total' => $cs['total'], 'created_by' => Auth::id(), 'created_at' => now(), 'updated_at' => now(),
                        ]);
                        DB::insert('status_history', ['sample_id' => $hid, 'status' => 'SO', 'status2' => 'On & Hold', 'remarks' => 'On & Hold copy of ' . $cs['customer_sample_code'], 'status_date' => $date, 'updated_by' => Auth::id(), 'updated_at' => now()]);
                    }
                }
                $done[] = ['id' => $id, 'code' => $cs['customer_sample_code']];
            }
            audit('Sample status set to ' . sample_status_label($status, $detail) . ' for ' . count($done) . ' sample(s)', 'customer_samples', count($ids) === 1 ? $ids[0] : null, ['ids' => array_column($done, 'id'), 'status' => $status, 'status2' => $detail, 'date' => $date]);
            return $done;
        });
        $skipped = count($ids) - count($done);
        $msg = 'Status updated for ' . count($done) . ' sample(s).' . ($skipped ? " $skipped skipped (already SO / SR or removed)." : '');
        if (is_ajax()) json_out(['ok' => true, 'message' => $msg]);
        flash('success', $msg);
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
            // Reversing "On & Hold" also takes back its copy, if nothing was done with it yet.
            if ($cs['status'] === 'SO' && $cs['status2'] === 'On & Hold' && (int)$cs['sor'] !== 2) {
                $copy = DB::row('SELECT * FROM customer_samples WHERE parent_id=? AND is_removed=0', [$id]);
                if ($copy) {
                    if ($copy['status'] !== 'SO' || $copy['status2'] !== 'On & Hold') throw new UserError("Its On & Hold copy {$copy['customer_sample_code']} was already updated. Reverse that first.");
                    DB::run('DELETE FROM status_history WHERE sample_id=?', [$copy['id']]);
                    DB::run('DELETE FROM customer_samples WHERE id=?', [$copy['id']]);
                }
            }
            $chit = $h['previous_status'] === 'SO' ? $cs['customer_sample_code'] . ' - ON' : null;
            DB::run('UPDATE status_history SET is_reversed=1 WHERE id=?', [$h['id']]);
            DB::insert('status_history', ['sample_id' => $id, 'status' => $h['previous_status'], 'status2' => $h['previous_status2'], 'previous_status' => $cs['status'], 'previous_status2' => $cs['status2'], 'remarks' => 'Reversed: ' . (input('reason') ?: ''), 'is_reversed' => 1, 'updated_by' => Auth::id(), 'updated_at' => now()]);
            DB::run('UPDATE customer_samples SET status=?, status2=?, seettu_code=?, last_update=NOW(), updated_by=?, updated_at=NOW() WHERE id=?', [$h['previous_status'], $h['previous_status2'], $chit, Auth::id(), $id]);
            audit('Reversed sample status ' . $cs['customer_sample_code'] . ': ' . sample_status_label($cs['status'], $cs['status2']) . ' → ' . sample_status_label($h['previous_status'], $h['previous_status2']), 'customer_samples', $id, ['reason' => input('reason')]);
        });
        if (is_ajax()) json_out(['ok' => true, 'message' => 'Last status change reversed.']);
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
