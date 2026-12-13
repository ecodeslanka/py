<?php
declare(strict_types=1);

/** Return to supplier by batch (debit note). */
final class SupplierReturnsController
{
    public function index(): void
    {
        Auth::authorize('supplier_returns.view');
        $sql = 'SELECT r.*, s.supplier_name FROM supplier_returns r JOIN suppliers s ON s.id=r.supplier_id WHERE r.deleted_at IS NULL';
        $p = [];
        if ($q = input('q')) { $sql .= ' AND (r.return_no LIKE ? OR s.supplier_name LIKE ?)'; array_push($p, "%$q%", "%$q%"); }
        view('purchasing/returns_index', ['page' => paginate($sql . ' ORDER BY r.id DESC', $p, input_int('per', 25)), 'title' => 'Supplier returns']);
    }

    private function find(int $id): array
    {
        $r = DB::row('SELECT r.*, s.supplier_name FROM supplier_returns r JOIN suppliers s ON s.id=r.supplier_id WHERE r.id=? AND r.deleted_at IS NULL', [$id]);
        if (!$r) abort(404);
        return $r;
    }

    public function create(): void
    {
        Auth::authorize('supplier_returns.create');
        view('purchasing/return_form', ['r' => ['id' => 0, 'return_no' => '(auto)', 'supplier_id' => input_int('supplier_id') ?: null, 'return_date' => today(), 'reason' => ''], 'lines' => [], 'title' => 'New supplier return']);
    }

    public function edit(): void
    {
        Auth::authorize('supplier_returns.edit');
        $r = $this->find(input_int('id'));
        if ($r['status'] !== 'draft') redirect('supplier-returns/show', ['id' => $r['id']]);
        view('purchasing/return_form', ['r' => $r, 'lines' => DB::all('SELECT ri.*, b.batch_no FROM supplier_return_items ri JOIN item_batches b ON b.id=ri.batch_id WHERE ri.return_id=?', [$r['id']]), 'title' => 'Edit ' . $r['return_no']]);
    }

    public function save(): void
    {
        $id = input_int('id');
        Auth::authorize($id ? 'supplier_returns.edit' : 'supplier_returns.create');
        if ($id && $this->find($id)['status'] !== 'draft') throw new UserError('Only drafts can be changed.');
        $sup = input_int('supplier_id');
        $reason = trim((string)input('reason'));
        if (!$sup || $reason === '') throw new UserError('Supplier and reason are required.');
        ensure_month_open((string)input('return_date'));
        $lines = [];
        $total = 0;
        foreach ((array)($_POST['lines'] ?? []) as $l) {
            if (empty($l['batch_id'])) continue;
            $b = DB::row('SELECT * FROM item_batches WHERE id=?', [(int)$l['batch_id']]);
            $q = (int)$l['qty'];
            if (!$b || $q <= 0) throw new UserError('Each line needs a batch and a quantity above zero.');
            $cond = ($l['condition_status'] ?? 'good') === 'damaged' ? 'damaged' : 'good';
            $lines[] = ['item_id' => $b['item_id'], 'batch_id' => $b['id'], 'qty' => $q, 'condition_status' => $cond, 'purchase_price' => $b['purchase_price']];
            $total += $q * (float)$b['purchase_price'];
        }
        if (!$lines) throw new UserError('Add at least one batch line.');
        $h = ['supplier_id' => $sup, 'return_date' => input('return_date') ?: today(), 'reason' => $reason, 'total' => round($total, 2), 'updated_by' => Auth::id(), 'updated_at' => now()];
        $id = DB::tx(function () use ($id, $h, $lines) {
            if ($id) {
                DB::update('supplier_returns', $h, 'id=?', [$id]);
                DB::run('DELETE FROM supplier_return_items WHERE return_id=?', [$id]);
            } else {
                $h += ['return_no' => CodeService::next('supplier_returns', 'return_no', 'PR-', 4), 'status' => 'draft', 'created_by' => Auth::id(), 'created_at' => now()];
                $id = DB::insert('supplier_returns', $h);
            }
            foreach ($lines as $l) DB::insert('supplier_return_items', $l + ['return_id' => $id]);
            audit('Saved supplier return', 'supplier_returns', $id, ['total' => $h['total']]);
            return $id;
        });
        flash('success', 'Return saved as draft.');
        redirect('supplier-returns/show', ['id' => $id]);
    }

    public function show(): void
    {
        Auth::authorize('supplier_returns.view');
        $r = $this->find(input_int('id'));
        $lines = DB::all('SELECT ri.*, i.item_code, i.item_name, b.batch_no, bl.qty_good, bl.qty_damaged FROM supplier_return_items ri JOIN items i ON i.id=ri.item_id JOIN item_batches b ON b.id=ri.batch_id LEFT JOIN batch_locations bl ON bl.batch_id=b.id AND bl.route_id=0 WHERE ri.return_id=?', [$r['id']]);
        view('purchasing/return_show', ['r' => $r, 'lines' => $lines, 'title' => $r['return_no']]);
    }

    public function post(): void
    {
        Auth::authorize('supplier_returns.approve');
        $id = input_int('id');
        DB::tx(function () use ($id) {
            $r = DB::row('SELECT * FROM supplier_returns WHERE id=? FOR UPDATE', [$id]);
            if (!$r || $r['status'] !== 'draft') throw new UserError('Only draft returns can be posted.');
            ensure_month_open($r['return_date']);
            foreach (DB::all('SELECT * FROM supplier_return_items WHERE return_id=?', [$id]) as $l) {
                StockService::takeFrom((int)$l['batch_id'], (int)$l['item_id'], 0, $l['condition_status'], (int)$l['qty'], 'supplier_return', 'supplier_return', $id, $r['return_no'], $r['reason']);
            }
            SupplierService::entry((int)$r['supplier_id'], $r['return_date'], 'return', $id, $r['return_no'], (float)$r['total'], 0, 'Debit note: ' . $r['reason']);
            DB::run("UPDATE supplier_returns SET status='posted', posted_by=?, posted_at=NOW() WHERE id=?", [Auth::id(), $id]);
            audit('Posted supplier return ' . $r['return_no'], 'supplier_returns', $id, ['total' => $r['total']]);
        });
        flash('success', 'Return posted. Stock taken out of the batches and a debit note added to the supplier ledger.');
        redirect('supplier-returns/show', ['id' => $id]);
    }

    public function delete(): void
    {
        Auth::authorize('supplier_returns.delete');
        $r = $this->find(input_int('id'));
        if ($r['status'] !== 'draft') throw new UserError('Posted returns cannot be deleted.');
        DB::run('UPDATE supplier_returns SET deleted_at=NOW() WHERE id=?', [$r['id']]);
        audit('Deleted supplier return draft ' . $r['return_no'], 'supplier_returns', $r['id']);
        flash('success', 'Draft deleted.');
        redirect('supplier-returns');
    }
}
