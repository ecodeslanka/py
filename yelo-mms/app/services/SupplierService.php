<?php
declare(strict_types=1);

/** Supplier ledger: credit = we owe more (GRN, opening); debit = we owe less (payment, return). */
final class SupplierService
{
    public static function balance(int $supplierId): float
    {
        return (float)(DB::val('SELECT balance_after FROM supplier_ledger WHERE supplier_id=? ORDER BY id DESC LIMIT 1', [$supplierId]) ?? 0);
    }

    public static function entry(int $supplierId, string $date, string $type, ?int $refId, ?string $refNo, float $debit, float $credit, ?string $remarks = null): void
    {
        DB::row('SELECT id FROM suppliers WHERE id=? FOR UPDATE', [$supplierId]);
        $bal = self::balance($supplierId) + $credit - $debit;
        DB::insert('supplier_ledger', [
            'supplier_id' => $supplierId, 'entry_date' => $date, 'entry_type' => $type, 'reference_id' => $refId, 'reference_no' => $refNo,
            'debit' => $debit, 'credit' => $credit, 'balance_after' => round($bal, 2), 'remarks' => $remarks, 'created_by' => Auth::id(), 'created_at' => now(),
        ]);
    }

    public static function refreshGrn(int $grnId): void
    {
        $g = DB::row('SELECT net_amount FROM grns WHERE id=?', [$grnId]);
        $paid = (float)DB::val('SELECT COALESCE(SUM(a.amount),0) FROM supplier_payment_allocations a JOIN supplier_payments p ON p.id=a.payment_id WHERE a.grn_id=? AND p.deleted_at IS NULL AND p.status=\'posted\'', [$grnId]);
        $bal = round((float)$g['net_amount'] - $paid, 2);
        $st = $paid <= 0 ? 'unpaid' : ($bal <= 0 ? 'paid' : 'part paid');
        DB::run('UPDATE grns SET paid_amount=?, balance_amount=?, payment_status=? WHERE id=?', [$paid, max(0, $bal), $st, $grnId]);
    }
}
