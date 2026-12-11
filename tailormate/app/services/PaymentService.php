<?php
declare(strict_types=1);

/** Invoice receipts. Posted payments are never edited: they are reversed with a linked reversal row. */
final class PaymentService
{
    public static function add(int $invoiceId, float $amount, string $method, ?string $reference = null, ?string $paidAt = null, ?string $idem = null): int
    {
        $amount = round($amount, 2);
        if ($amount <= 0) {
            throw new DomainException('Payment amount must be greater than zero.');
        }
        if (!isset(InvoiceService::PAYMENT_METHODS[$method])) {
            $method = 'cash';
        }
        if ($idem) {
            $existing = DB::value('SELECT id FROM invoice_payments WHERE idempotency_key = ?', [$idem]);
            if ($existing) {
                return (int)$existing;
            }
        }
        return DB::tx(function () use ($invoiceId, $amount, $method, $reference, $paidAt, $idem) {
            $inv = DB::one('SELECT * FROM invoices WHERE id = ? FOR UPDATE', [$invoiceId]);
            if (!$inv || $inv['status'] !== 'active') {
                throw new DomainException('Payments can only be added to active invoices.');
            }
            $balance = round((float)$inv['total'] - (float)DB::value('SELECT COALESCE(SUM(amount),0) FROM invoice_payments WHERE invoice_id = ?', [$invoiceId]), 2);
            if ($amount > $balance + 0.001) {
                throw new DomainException('Payment (' . money($amount) . ') exceeds the balance due (' . money($balance) . ').');
            }
            $id = DB::insert('invoice_payments', [
                'shop_id' => $inv['shop_id'], 'branch_id' => $inv['branch_id'], 'invoice_id' => $invoiceId, 'kind' => 'payment',
                'amount' => $amount, 'method' => $method, 'reference' => $reference ? mb_substr($reference, 0, 100) : null,
                'paid_at' => $paidAt ?: now(), 'status' => 'active', 'idempotency_key' => $idem,
                'created_by' => Auth::id(), 'created_at' => now(),
            ]);
            InvoiceService::recalc($invoiceId);
            Audit::log('payment.added', 'invoice', $invoiceId, ['payment_id' => $id, 'amount' => $amount]);
            return $id;
        });
    }

    public static function reverse(int $paymentId, string $reason): void
    {
        if (trim($reason) === '') {
            throw new DomainException('A reason is required to reverse a payment.');
        }
        DB::tx(function () use ($paymentId, $reason) {
            $p = DB::one('SELECT * FROM invoice_payments WHERE id = ? AND shop_id = ? FOR UPDATE', [$paymentId, Tenant::shopId()]);
            if (!$p || $p['kind'] !== 'payment') {
                throw new DomainException('Payment not found.');
            }
            if ($p['status'] !== 'active') {
                throw new DomainException('This payment has already been reversed.');
            }
            DB::insert('invoice_payments', [
                'shop_id' => $p['shop_id'], 'branch_id' => $p['branch_id'], 'invoice_id' => $p['invoice_id'], 'kind' => 'reversal',
                'amount' => -(float)$p['amount'], 'method' => $p['method'], 'reference' => $p['reference'], 'paid_at' => now(),
                'status' => 'active', 'reversal_of' => $p['id'], 'reason' => mb_substr($reason, 0, 255),
                'created_by' => Auth::id(), 'created_at' => now(),
            ]);
            DB::update('invoice_payments', ['status' => 'reversed', 'reason' => mb_substr($reason, 0, 255)], 'id = ?', [$p['id']]);
            InvoiceService::recalc((int)$p['invoice_id']);
            Audit::log('payment.reversed', 'invoice', (int)$p['invoice_id'], ['payment_id' => $p['id'], 'amount' => $p['amount'], 'reason' => $reason]);
        });
    }
}
