<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Auth;
use App\Core\DB;
use App\Core\Money;
use App\Core\Sequence;

/**
 * Double-entry accounting. Posted journals are never edited or deleted;
 * corrections are made by reversal entries that reference the original.
 */
final class AccountingService
{
    public const DEFAULT_CHART = [
        // code, name, type, is_cash_bank, system_key
        ['1000', 'Cash in Hand', 'asset', 1, 'CASH'],
        ['1010', 'Bank - Current Account', 'asset', 1, 'BANK'],
        ['1100', 'Loan Portfolio (Principal Outstanding)', 'asset', 0, 'LOAN_PORTFOLIO'],
        ['1200', 'Other Receivables', 'asset', 0, null],
        ['1500', 'Furniture & Equipment', 'asset', 0, null],
        ['2000', 'Accounts Payable', 'liability', 0, null],
        ['2100', 'Borrowings', 'liability', 0, null],
        ['2200', 'Unallocated Customer Receipts', 'liability', 0, 'SUSPENSE'],
        ['2300', 'Customer Savings Deposits', 'liability', 0, 'SAVINGS_DEPOSITS'],
        ['3000', 'Owner Capital', 'equity', 0, 'CAPITAL'],
        ['3100', 'Retained Earnings', 'equity', 0, 'RETAINED'],
        ['4000', 'Interest Income', 'income', 0, 'INTEREST_INCOME'],
        ['4010', 'Fee Income', 'income', 0, 'FEE_INCOME'],
        ['4020', 'Penalty Income', 'income', 0, 'PENALTY_INCOME'],
        ['4030', 'Recoveries on Written-off Loans', 'income', 0, 'RECOVERY_INCOME'],
        ['4040', 'Early Settlement Charges', 'income', 0, 'SETTLEMENT_INCOME'],
        ['4090', 'Other Income', 'income', 0, null],
        ['5000', 'Salaries & Wages', 'expense', 0, null],
        ['5010', 'Rent', 'expense', 0, null],
        ['5020', 'Utilities', 'expense', 0, null],
        ['5030', 'Stationery & Office', 'expense', 0, null],
        ['5040', 'Travel & Transport', 'expense', 0, null],
        ['5050', 'SMS & Communication', 'expense', 0, null],
        ['5060', 'Bank Charges', 'expense', 0, null],
        ['5900', 'Loan Write-off Expense', 'expense', 0, 'WRITEOFF_EXPENSE'],
    ];

    public static function seedChart(int $tenantId): void
    {
        foreach (self::DEFAULT_CHART as [$code, $name, $type, $cash, $key]) {
            DB::query('INSERT IGNORE INTO chart_of_accounts (tenant_id, code, name, type, is_cash_bank, system_key) VALUES (?,?,?,?,?,?)', [$tenantId, $code, $name, $type, $cash, $key]);
        }
    }

    public static function account(int $tenantId, string $systemKey): int
    {
        $id = DB::value('SELECT id FROM chart_of_accounts WHERE tenant_id = ? AND system_key = ? LIMIT 1', [$tenantId, $systemKey]);
        if (!$id) {
            self::seedChart($tenantId);
            $id = DB::value('SELECT id FROM chart_of_accounts WHERE tenant_id = ? AND system_key = ? LIMIT 1', [$tenantId, $systemKey]);
        }
        return (int)$id;
    }

    /** Validate a cash/bank account belongs to the tenant. */
    public static function cashAccount(int $tenantId, int $accountId): array
    {
        $a = DB::row("SELECT * FROM chart_of_accounts WHERE id = ? AND tenant_id = ? AND is_cash_bank = 1 AND status = 'active'", [$accountId, $tenantId]);
        if (!$a) {
            throw new \RuntimeException('Select a valid cash or bank account.');
        }
        return $a;
    }

    public static function cashAccounts(int $tenantId): array
    {
        return DB::all("SELECT id, code, name FROM chart_of_accounts WHERE tenant_id = ? AND is_cash_bank = 1 AND status = 'active' ORDER BY code", [$tenantId]);
    }

    public static function isLocked(int $tenantId, string $date): bool
    {
        return (bool)DB::value("SELECT COUNT(*) FROM accounting_periods WHERE tenant_id = ? AND status = 'closed' AND ? BETWEEN period_start AND period_end", [$tenantId, $date]);
    }

    /**
     * Post a balanced journal.
     * @param array $lines list of [account_id, debit_cents, credit_cents, memo]
     */
    public static function post(int $tenantId, ?int $branchId, string $date, string $description, ?string $sourceType, ?int $sourceId, array $lines, ?int $reversalOf = null): int
    {
        if (self::isLocked($tenantId, $date)) {
            throw new \RuntimeException('The accounting period for ' . $date . ' is closed. Backdated postings are not allowed.');
        }
        $lines = array_values(array_filter($lines, fn($l) => $l[1] !== 0 || $l[2] !== 0));
        $dr = array_sum(array_column($lines, 1));
        $cr = array_sum(array_column($lines, 2));
        if ($dr !== $cr || $dr === 0) {
            throw new \RuntimeException('Journal is not balanced (Dr ' . Money::fromCents($dr) . ' / Cr ' . Money::fromCents($cr) . ').');
        }
        return DB::transaction(function () use ($tenantId, $branchId, $date, $description, $sourceType, $sourceId, $lines, $reversalOf) {
            $no = Sequence::forTenant($tenantId, 'journal');
            $jid = DB::insert('journal_entries', [
                'tenant_id' => $tenantId, 'branch_id' => $branchId, 'journal_no' => $no, 'entry_date' => $date,
                'description' => mb_substr($description, 0, 255), 'source_type' => $sourceType, 'source_id' => $sourceId,
                'status' => 'posted', 'reversal_of' => $reversalOf, 'created_by' => Auth::id(),
            ]);
            foreach ($lines as [$acc, $d, $c, $memo]) {
                $ok = DB::value('SELECT id FROM chart_of_accounts WHERE id = ? AND tenant_id = ?', [$acc, $tenantId]);
                if (!$ok) {
                    throw new \RuntimeException('Invalid account in journal.');
                }
                DB::insert('journal_lines', ['tenant_id' => $tenantId, 'journal_id' => $jid, 'account_id' => $acc, 'debit' => Money::fromCents($d), 'credit' => Money::fromCents($c), 'memo' => $memo ? mb_substr($memo, 0, 255) : null]);
            }
            return $jid;
        });
    }

    /** Reverse a posted journal by posting the mirror entry. */
    public static function reverse(int $tenantId, int $journalId, string $date, string $reason): int
    {
        return DB::transaction(function () use ($tenantId, $journalId, $date, $reason) {
            $j = DB::row('SELECT * FROM journal_entries WHERE id = ? AND tenant_id = ? FOR UPDATE', [$journalId, $tenantId]);
            if (!$j || $j['status'] !== 'posted') {
                throw new \RuntimeException('Journal cannot be reversed.');
            }
            $lines = [];
            foreach (DB::all('SELECT * FROM journal_lines WHERE journal_id = ?', [$journalId]) as $l) {
                $lines[] = [(int)$l['account_id'], Money::toCents($l['credit']), Money::toCents($l['debit']), 'Reversal: ' . ($l['memo'] ?? '')];
            }
            $rid = self::post($tenantId, $j['branch_id'] ? (int)$j['branch_id'] : null, $date, 'REVERSAL of ' . $j['journal_no'] . ' - ' . $reason, 'reversal', $journalId, $lines, $journalId);
            DB::update('journal_entries', ['status' => 'reversed'], ['id' => $journalId]);
            return $rid;
        });
    }

    /** Account balances (debit - credit, cents) up to a date, optionally from a date. */
    public static function balances(int $tenantId, ?string $from, string $to, ?int $branchId = null): array
    {
        $sql = 'SELECT a.id, a.code, a.name, a.type, COALESCE(SUM(l.debit),0) AS dr, COALESCE(SUM(l.credit),0) AS cr
                FROM chart_of_accounts a
                LEFT JOIN journal_lines l ON l.account_id = a.id
                LEFT JOIN journal_entries j ON j.id = l.journal_id
                WHERE a.tenant_id = ? AND (j.id IS NULL OR (j.entry_date <= ?' . ($from ? ' AND j.entry_date >= ?' : '') . ($branchId ? ' AND j.branch_id = ?' : '') . '))
                GROUP BY a.id ORDER BY a.code';
        $params = [$tenantId, $to];
        if ($from) {
            $params[] = $from;
        }
        if ($branchId) {
            $params[] = $branchId;
        }
        $out = [];
        foreach (DB::all($sql, $params) as $r) {
            $r['dr_c'] = Money::toCents($r['dr']);
            $r['cr_c'] = Money::toCents($r['cr']);
            $r['bal'] = $r['dr_c'] - $r['cr_c'];
            $out[] = $r;
        }
        return $out;
    }
}
