<?php
declare(strict_types=1);

final class SupplierPaymentsController
{
    public function index(): void
    {
        Auth::authorize('supplier_payments.view');
        $sql = 'SELECT p.*, s.supplier_name FROM supplier_payments p JOIN suppliers s ON s.id=p.supplier_id WHERE p.deleted_at IS NULL';
        $prm = [];
        if ($q = input('q')) { $sql .= ' AND (p.payment_no LIKE ? OR s.supplier_name LIKE ? OR p.cheque_no LIKE ?)'; array_push($prm, "%$q%", "%$q%", "%$q%"); }
        if ($s = input_int('f_supplier')) { $sql .= ' AND p.supplier_id=?'; $prm[] = $s; }
        view('purchasing/payments_index', ['page' => paginate($sql . ' ORDER BY p.payment_date DESC, p.id DESC', $prm, input_int('per', 25)), 'title' => 'Supplier payments']);
    }

    public function create(): void
    {
        Auth::authorize('supplier_payments.create');
        $sup = input_int('supplier_id');
        $open = $sup ? DB::all("SELECT id, grn_no, supplier_invoice_no, supplier_invoice_date, due_date, net_amount, balance_amount FROM grns WHERE supplier_id=? AND status='posted' AND balance_amount>0 ORDER BY supplier_invoice_date, id", [$sup]) : [];
        view('purchasing/payment_form', ['sup' => $sup, 'open' => $open, 'balance' => $sup ? SupplierService::balance($sup) : 0, 'title' => 'New supplier payment']);
    }

    public function save(): void
    {
        Auth::authorize('supplier_payments.create');
        $sup = input_int('supplier_id');
        $amount = input_dec('amount');
        $method = in_array(input('method'), ['cash', 'cheque', 'bank transfer'], true) ? input('method') : 'cash';
        $date = (string)input('payment_date') ?: today();
        if (!$sup || $amount <= 0) throw new UserError('Choose a supplier and enter an amount above zero.');
        if ($method === 'cheque' && !input('cheque_no')) throw new UserError('Enter the cheque number.');
        ensure_month_open($date);
        $alloc = [];
        foreach ((array)($_POST['alloc'] ?? []) as $gid => $a) {
            $a = round((float)$a, 2);
            if ($a > 0) $alloc[(int)$gid] = $a;
        }
        if (round(array_sum($alloc), 2) > $amount) throw new UserError('Allocated amounts are more than the payment amount.');
        $id = DB::tx(function () use ($sup, $amount, $method, $date, $alloc) {
            $no = CodeService::next('supplier_payments', 'payment_no', 'PAY-', 4);
            $id = DB::insert('supplier_payments', [
                'payment_no' => $no, 'supplier_id' => $sup, 'payment_date' => $date, 'method' => $method, 'cheque_no' => input('cheque_no') ?: null,
                'cheque_date' => input('cheque_date') ?: null, 'bank' => input('bank') ?: null, 'amount' => $amount, 'remarks' => input('remarks') ?: null,
                'status' => 'posted', 'created_by' => Auth::id(), 'created_at' => now(), 'updated_at' => now(),
            ]);
            foreach ($alloc as $gid => $a) {
                $g = DB::row("SELECT * FROM grns WHERE id=? AND supplier_id=? AND status='posted' FOR UPDATE", [$gid, $sup]);
                if (!$g) throw new UserError('An invoice in the allocation is not valid for this supplier.');
                if ($a > (float)$g['balance_amount'] + 0.001) throw new UserError("Allocation to {$g['grn_no']} is more than its balance " . money($g['balance_amount']) . '.');
                DB::insert('supplier_payment_allocations', ['payment_id' => $id, 'grn_id' => $gid, 'amount' => $a]);
                SupplierService::refreshGrn($gid);
            }
            SupplierService::entry($sup, $date, 'payment', $id, $no, $amount, 0, ucfirst($method) . (input('cheque_no') ? ' #' . input('cheque_no') : ''));
            audit('Supplier payment ' . $no, 'supplier_payments', $id, ['amount' => $amount, 'allocations' => $alloc]);
            return $id;
        });
        flash('success', 'Payment recorded.');
        redirect('supplier-payments/show', ['id' => $id]);
    }

    public function show(): void
    {
        Auth::authorize('supplier_payments.view');
        $p = DB::row('SELECT p.*, s.supplier_name, u.name user FROM supplier_payments p JOIN suppliers s ON s.id=p.supplier_id LEFT JOIN users u ON u.id=p.created_by WHERE p.id=?', [input_int('id')]);
        if (!$p) abort(404);
        $alloc = DB::all('SELECT a.*, g.grn_no, g.supplier_invoice_no FROM supplier_payment_allocations a JOIN grns g ON g.id=a.grn_id WHERE a.payment_id=?', [$p['id']]);
        view('purchasing/payment_show', ['p' => $p, 'alloc' => $alloc, 'title' => $p['payment_no']]);
    }

    public function delete(): void
    {
        Auth::authorize('supplier_payments.delete');
        $id = input_int('id');
        $reason = trim((string)input('reason'));
        DB::tx(function () use ($id, $reason) {
            $p = DB::row('SELECT * FROM supplier_payments WHERE id=? AND deleted_at IS NULL FOR UPDATE', [$id]);
            if (!$p) throw new UserError('Payment not found.');
            ensure_month_open($p['payment_date']);
            DB::run("UPDATE supplier_payments SET deleted_at=NOW(), status='cancelled', remarks=CONCAT(COALESCE(remarks,''), ' [Cancelled: ', ?, ']') WHERE id=?", [$reason, $id]);
            foreach (DB::col('SELECT grn_id FROM supplier_payment_allocations WHERE payment_id=?', [$id]) as $gid) {
                SupplierService::refreshGrn((int)$gid);
            }
            SupplierService::entry((int)$p['supplier_id'], today(), 'payment cancel', $id, $p['payment_no'], 0, (float)$p['amount'], 'Cancelled: ' . $reason);
            audit('Cancelled supplier payment ' . $p['payment_no'], 'supplier_payments', $id, ['reason' => $reason]);
        });
        flash('success', 'Payment cancelled and the ledger corrected.');
        redirect('supplier-payments');
    }
}
