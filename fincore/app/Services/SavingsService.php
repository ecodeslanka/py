<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Audit;
use App\Core\Auth;
use App\Core\DB;
use App\Core\Money;
use App\Core\Sequence;
use App\Core\Settings;

/**
 * Customer savings accounts.
 *
 * Accounting: savings are money the company owes the customer, so they sit in the liability
 * account "Customer Savings Deposits" (SAVINGS_DEPOSITS).
 *   Deposit:     Dr Cash/Bank        Cr Customer Savings Deposits
 *   Withdrawal:  Dr Customer Savings Cr Cash/Bank
 *   Compulsory savings held back from a loan (posted inside the disbursement journal):
 *                Dr Loan Portfolio (full principal)  Cr Cash (net paid)  Cr Fee Income (upfront fees)
 *                Cr Customer Savings Deposits (savings held back)
 * The loan principal, interest and schedule are not changed by the savings deduction.
 */
final class SavingsService
{
    public const LEDGER_KEY = 'SAVINGS_DEPOSITS';

    /** Savings module switched on for the company by the platform admin. */
    public static function enabled(?int $tenantId): bool
    {
        return $tenantId ? (bool)DB::value('SELECT savings_enabled FROM tenants WHERE id = ?', [$tenantId]) : false;
    }

    public static function autoCreate(int $tenantId): bool
    {
        return self::enabled($tenantId) && Settings::get($tenantId, 'savings_auto_create') === '1';
    }

    /** The liability account for savings (added to the chart when missing, even if code 2300 is taken). */
    public static function ledgerAccount(int $tenantId): int
    {
        $id = DB::value('SELECT id FROM chart_of_accounts WHERE tenant_id = ? AND system_key = ? LIMIT 1', [$tenantId, self::LEDGER_KEY]);
        if ($id) {
            return (int)$id;
        }
        $code = 2300;
        while (DB::value('SELECT id FROM chart_of_accounts WHERE tenant_id = ? AND code = ?', [$tenantId, (string)$code])) {
            $code++;
        }
        return DB::insert('chart_of_accounts', ['tenant_id' => $tenantId, 'code' => (string)$code, 'name' => 'Customer Savings Deposits', 'type' => 'liability',
            'is_cash_bank' => 0, 'system_key' => self::LEDGER_KEY]);
    }

    /** Savings amount (cents) held back from a loan of $principalCents for a product version. */
    public static function deduction(array $pv, int $principalCents): int
    {
        $type = (string)($pv['savings_type'] ?? 'none');
        $val = (string)($pv['savings_value'] ?? '0');
        return match ($type) {
            'fixed' => Money::toCents($val),
            'percent' => Money::percentOf($principalCents, $val),
            default => 0,
        };
    }

    public static function account(int $tenantId, int $id, bool $lock = false): ?array
    {
        return DB::row('SELECT * FROM savings_accounts WHERE id = ? AND tenant_id = ?' . ($lock ? ' FOR UPDATE' : ''), [$id, $tenantId]);
    }

    /** The customer's active savings account, if any. */
    public static function forCustomer(int $tenantId, int $customerId): ?array
    {
        return DB::row("SELECT * FROM savings_accounts WHERE tenant_id = ? AND customer_id = ? AND status = 'active' ORDER BY id LIMIT 1", [$tenantId, $customerId]);
    }

    /** Open a savings account (returns the existing active one when the customer already has one). */
    public static function open(int $tenantId, int $customerId, string $via = 'manual', ?int $userId = null): int
    {
        if (!self::enabled($tenantId)) {
            throw new \RuntimeException('Savings accounts are not turned on for this company.');
        }
        return DB::transaction(function () use ($tenantId, $customerId, $via, $userId) {
            $c = DB::row('SELECT id, branch_id, customer_no, full_name FROM customers WHERE id = ? AND tenant_id = ? AND deleted_at IS NULL FOR UPDATE', [$customerId, $tenantId]);
            if (!$c) {
                throw new \RuntimeException('Customer not found.');
            }
            $have = self::forCustomer($tenantId, $customerId);
            if ($have) {
                return (int)$have['id'];
            }
            self::ledgerAccount($tenantId);
            $no = Sequence::forTenant($tenantId, 'savings');
            while (DB::value('SELECT id FROM savings_accounts WHERE tenant_id = ? AND account_no = ?', [$tenantId, $no])) {
                $no = Sequence::forTenant($tenantId, 'savings'); // prefix was changed back to one used before
            }
            $id = DB::insert('savings_accounts', ['tenant_id' => $tenantId, 'branch_id' => $c['branch_id'], 'customer_id' => $customerId, 'account_no' => $no,
                'status' => 'active', 'balance' => '0.00', 'opened_on' => today(), 'opened_via' => $via, 'created_by' => $userId ?? Auth::id()]);
            Audit::log('savings_opened', 'savings_account', $id, null, ['account_no' => $no, 'customer' => $c['customer_no'], 'via' => $via]);
            return $id;
        });
    }

    /** Called after a customer is registered: opens an account when the company asked for that. */
    public static function afterCustomerCreated(int $tenantId, int $customerId, string $via, ?int $userId = null): ?int
    {
        if (!self::autoCreate($tenantId)) {
            return null;
        }
        return self::open($tenantId, $customerId, $via, $userId);
    }

    /**
     * Deposit or withdrawal. $d: amount, date, cash_account_id, method, reference, notes, idempotency_key, source.
     * Returns the savings transaction id (the existing one when the idempotency key was used before).
     */
    public static function post(int $tenantId, int $accountId, string $type, array $d): int
    {
        if (!in_array($type, ['deposit', 'withdrawal'], true)) {
            throw new \InvalidArgumentException('Unknown savings transaction.');
        }
        return DB::transaction(function () use ($tenantId, $accountId, $type, $d) {
            $key = $d['idempotency_key'] ?? null;
            if ($key) {
                $dup = DB::value('SELECT id FROM savings_transactions WHERE tenant_id = ? AND idempotency_key = ?', [$tenantId, $key]);
                if ($dup) {
                    return (int)$dup;
                }
            }
            $a = self::account($tenantId, $accountId, true);
            if (!$a) {
                throw new \RuntimeException('Savings account not found.');
            }
            if (!Auth::canAccessBranch($a['branch_id'])) {
                throw new \RuntimeException('This savings account is not in your branch.');
            }
            if ($a['status'] !== 'active') {
                throw new \RuntimeException('This savings account is closed.');
            }
            $amt = Money::toCents((string)($d['amount'] ?? '0'));
            if ($amt <= 0) {
                throw new \RuntimeException('Enter an amount greater than zero.');
            }
            $date = $d['date'] ?? today();
            if ($date > today()) {
                throw new \RuntimeException('The date cannot be in the future.');
            }
            $bal = Money::toCents($a['balance']);
            if ($type === 'withdrawal' && $amt > $bal) {
                throw new \RuntimeException('The withdrawal is more than the savings balance (' . money(Money::fromCents($bal)) . ').');
            }
            $cash = AccountingService::cashAccount($tenantId, (int)$d['cash_account_id']);
            $new = $type === 'deposit' ? $bal + $amt : $bal - $amt;
            $no = Sequence::forTenant($tenantId, 'savings_receipt');
            $txnId = DB::insert('savings_transactions', [
                'tenant_id' => $tenantId, 'branch_id' => $a['branch_id'], 'account_id' => $a['id'], 'txn_no' => $no, 'txn_type' => $type, 'txn_date' => $date,
                'amount' => Money::fromCents($amt), 'balance_after' => Money::fromCents($new), 'method' => mb_substr((string)($d['method'] ?? 'cash'), 0, 30),
                'reference' => isset($d['reference']) && $d['reference'] !== '' ? mb_substr((string)$d['reference'], 0, 100) : null, 'cash_account_id' => $cash['id'],
                'received_by' => Auth::id(), 'source' => in_array($d['source'] ?? 'web', ['web', 'mobile', 'offline', 'system'], true) ? ($d['source'] ?? 'web') : 'web',
                'idempotency_key' => $key, 'notes' => isset($d['notes']) && $d['notes'] !== '' ? mb_substr((string)$d['notes'], 0, 255) : null,
            ]);
            $sav = self::ledgerAccount($tenantId);
            $desc = ($type === 'deposit' ? 'Savings deposit ' : 'Savings withdrawal ') . $a['account_no'] . ' ' . $no;
            $lines = $type === 'deposit'
                ? [[(int)$cash['id'], $amt, 0, $a['account_no']], [$sav, 0, $amt, $a['account_no']]]
                : [[$sav, $amt, 0, $a['account_no']], [(int)$cash['id'], 0, $amt, $a['account_no']]];
            $jid = AccountingService::post($tenantId, (int)$a['branch_id'], $date, $desc, 'savings_txn', $txnId, $lines);
            DB::update('savings_transactions', ['journal_id' => $jid], ['id' => $txnId]);
            DB::update('savings_accounts', ['balance' => Money::fromCents($new)], ['id' => $a['id']]);
            Audit::log('savings_' . $type, 'savings_account', (int)$a['id'], null, ['txn' => $no, 'amount' => Money::fromCents($amt), 'balance' => Money::fromCents($new), 'source' => $d['source'] ?? 'web']);
            return $txnId;
        });
    }

    /**
     * Compulsory savings held back from a loan. Runs inside the disbursement transaction; the money is
     * already credited to the savings ledger by the disbursement journal ($journalId).
     * Returns [account id, savings transaction id].
     */
    public static function fromLoan(int $tenantId, array $loan, int $amountCents, int $journalId): array
    {
        $accId = self::forCustomer($tenantId, (int)$loan['customer_id'])['id'] ?? self::open($tenantId, (int)$loan['customer_id'], 'loan');
        $a = self::account($tenantId, (int)$accId, true);
        $new = Money::toCents($a['balance']) + $amountCents;
        $no = Sequence::forTenant($tenantId, 'savings_receipt');
        $txnId = DB::insert('savings_transactions', [
            'tenant_id' => $tenantId, 'branch_id' => $a['branch_id'], 'account_id' => $a['id'], 'txn_no' => $no, 'txn_type' => 'loan_deduction',
            'txn_date' => $loan['disbursed_on'], 'amount' => Money::fromCents($amountCents), 'balance_after' => Money::fromCents($new), 'method' => 'loan',
            'reference' => $loan['loan_no'], 'loan_id' => $loan['id'], 'journal_id' => $journalId, 'received_by' => Auth::id(), 'source' => 'system',
            'notes' => 'Compulsory savings from loan ' . $loan['loan_no'],
        ]);
        DB::update('savings_accounts', ['balance' => Money::fromCents($new)], ['id' => $a['id']]);
        Audit::log('savings_loan_deduction', 'savings_account', (int)$a['id'], null, ['txn' => $no, 'loan' => $loan['loan_no'], 'amount' => Money::fromCents($amountCents)]);
        return [(int)$a['id'], $txnId];
    }

    /** Reverse a deposit or withdrawal (mirror journal, balance restored). */
    public static function reverse(int $tenantId, int $txnId, string $reason): int
    {
        return DB::transaction(function () use ($tenantId, $txnId, $reason) {
            $t = DB::row('SELECT * FROM savings_transactions WHERE id = ? AND tenant_id = ? FOR UPDATE', [$txnId, $tenantId]);
            if (!$t || !in_array($t['txn_type'], ['deposit', 'withdrawal'], true)) {
                throw new \RuntimeException('Only deposits and withdrawals can be reversed.');
            }
            if ($t['is_reversed']) {
                throw new \RuntimeException('This transaction is already reversed.');
            }
            $a = self::account($tenantId, (int)$t['account_id'], true);
            if (!Auth::canAccessBranch($a['branch_id'])) {
                throw new \RuntimeException('This savings account is not in your branch.');
            }
            $amt = Money::toCents($t['amount']);
            $bal = Money::toCents($a['balance']);
            $new = $t['txn_type'] === 'deposit' ? $bal - $amt : $bal + $amt;
            if ($new < 0) {
                throw new \RuntimeException('The balance is too low to reverse this deposit (money was withdrawn after it).');
            }
            $no = Sequence::forTenant($tenantId, 'savings_receipt');
            $rid = DB::insert('savings_transactions', [
                'tenant_id' => $tenantId, 'branch_id' => $a['branch_id'], 'account_id' => $a['id'], 'txn_no' => $no, 'txn_type' => 'reversal', 'txn_date' => today(),
                'amount' => $t['amount'], 'balance_after' => Money::fromCents($new), 'method' => $t['method'], 'cash_account_id' => $t['cash_account_id'],
                'received_by' => Auth::id(), 'source' => 'web', 'reversed_txn_id' => $t['id'], 'notes' => mb_substr('Reversal of ' . $t['txn_no'] . ': ' . $reason, 0, 255),
            ]);
            if ($t['journal_id']) {
                $jid = AccountingService::reverse($tenantId, (int)$t['journal_id'], today(), 'Savings ' . $t['txn_no'] . ' - ' . $reason);
                DB::update('savings_transactions', ['journal_id' => $jid], ['id' => $rid]);
            }
            DB::update('savings_transactions', ['is_reversed' => 1], ['id' => $t['id']]);
            DB::update('savings_accounts', ['balance' => Money::fromCents($new)], ['id' => $a['id']]);
            Audit::log('savings_reversed', 'savings_account', (int)$a['id'], ['txn' => $t['txn_no']], ['reversal' => $no, 'reason' => $reason]);
            return $rid;
        });
    }

    /** Close an account with a zero balance. */
    public static function close(int $tenantId, int $accountId): void
    {
        $a = self::account($tenantId, $accountId);
        if (!$a || $a['status'] !== 'active') {
            throw new \RuntimeException('Savings account not found.');
        }
        if (Money::toCents($a['balance']) !== 0) {
            throw new \RuntimeException('Withdraw the balance before closing the account.');
        }
        DB::update('savings_accounts', ['status' => 'closed', 'closed_on' => today()], ['id' => $accountId]);
        Audit::log('savings_closed', 'savings_account', $accountId, null, ['account_no' => $a['account_no']]);
    }
}
