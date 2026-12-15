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
 * Loan lifecycle operations. Every multi-step financial operation runs inside a DB transaction,
 * locks the rows it changes, and records an audit entry and accounting journal.
 */
final class LoanService
{
    public const COMPONENTS = ['penalty', 'fee', 'interest', 'principal'];

    // ------------------------------------------------------------------ disbursement
    public static function disburse(int $tenantId, int $applicationId, array $d): int
    {
        $loanId = DB::transaction(function () use ($tenantId, $applicationId, $d) {
            $app = DB::row('SELECT * FROM loan_applications WHERE id = ? AND tenant_id = ? FOR UPDATE', [$applicationId, $tenantId]);
            if (!$app) {
                throw new \RuntimeException('Application not found.');
            }
            if (!Auth::canAccessBranch($app['branch_id'])) {
                throw new \RuntimeException('You do not have access to this branch.');
            }
            $existing = DB::value('SELECT id FROM loans WHERE application_id = ?', [$applicationId]);
            if ($existing) {
                return (int)$existing; // idempotent: already disbursed
            }
            if ($app['status'] !== 'approved') {
                throw new \RuntimeException('Only approved applications can be disbursed.');
            }
            $date = $d['date'] ?? today();
            if ($date > today()) {
                throw new \RuntimeException('Disbursement date cannot be in the future.');
            }
            $cash = AccountingService::cashAccount($tenantId, (int)$d['cash_account_id']);
            $pv = DB::row('SELECT * FROM loan_product_versions WHERE id = ? AND tenant_id = ?', [$app['product_version_id'], $tenantId]);

            $calc = LoanCalculator::calculate(self::calcParams($pv, $app['approved_amount'], (int)$app['approved_term'], $app['approved_frequency'], $app['approved_rate'], $date));

            $loanNo = Sequence::forTenant($tenantId, 'loan');
            $loanId = DB::insert('loans', [
                'tenant_id' => $tenantId, 'branch_id' => $app['branch_id'], 'customer_id' => $app['customer_id'],
                'application_id' => $applicationId, 'product_version_id' => $pv['id'],
                'officer_id' => DB::value('SELECT officer_id FROM customers WHERE id = ?', [$app['customer_id']]) ?: $app['created_by'],
                'loan_no' => $loanNo, 'principal' => Money::fromCents($calc['principal']),
                'interest_method' => $pv['interest_method'], 'interest_rate' => $app['approved_rate'], 'rate_period' => $pv['rate_period'],
                'term' => $app['approved_term'], 'frequency' => $app['approved_frequency'],
                'total_interest' => Money::fromCents($calc['total_interest']), 'total_fees' => Money::fromCents($calc['total_fees']),
                'upfront_fees' => Money::fromCents($calc['upfront_fees']), 'savings_deduction' => Money::fromCents($calc['savings_deduction']), 'net_disbursed' => Money::fromCents($calc['net_disbursed']),
                'total_payable' => Money::fromCents($calc['total_payable']),
                'disbursed_on' => $date, 'first_due_date' => $calc['first_due_date'], 'maturity_date' => $calc['maturity_date'],
                'status' => 'active', 'disbursement_method' => $d['method'] ?? 'cash', 'disbursement_ref' => $d['reference'] ?? null,
                'cash_account_id' => $cash['id'], 'calc_snapshot' => json_encode(['inputs' => self::calcParams($pv, $app['approved_amount'], (int)$app['approved_term'], $app['approved_frequency'], $app['approved_rate'], $date), 'result' => LoanCalculator::toStrings($calc)]),
                'disbursed_by' => Auth::id(),
            ]);
            self::writeScheduleVersion($tenantId, $loanId, 1, 'Original contractual schedule', $date, $calc['schedule']);

            $txnNo = Sequence::next($tenantId, 'disbursement', 'DSB');
            $txnId = DB::insert('loan_transactions', [
                'tenant_id' => $tenantId, 'branch_id' => $app['branch_id'], 'loan_id' => $loanId, 'txn_no' => $txnNo,
                'txn_type' => 'disbursement', 'txn_date' => $date, 'amount' => Money::fromCents($calc['net_disbursed']),
                'principal' => Money::fromCents($calc['principal']), 'fee' => Money::fromCents($calc['upfront_fees']),
                'method' => $d['method'] ?? 'cash', 'reference' => $d['reference'] ?? null, 'cash_account_id' => $cash['id'],
                'received_by' => Auth::id(), 'idempotency_key' => $d['idempotency_key'] ?? null, 'source' => 'web',
                'balance_after' => Money::fromCents($calc['principal']),
            ]);
            $jid = AccountingService::post($tenantId, (int)$app['branch_id'], $date, "Loan disbursement $loanNo", 'loan_txn', $txnId, [
                [AccountingService::account($tenantId, 'LOAN_PORTFOLIO'), $calc['principal'], 0, $loanNo],
                [(int)$cash['id'], 0, $calc['net_disbursed'], $loanNo],
                [AccountingService::account($tenantId, 'FEE_INCOME'), 0, $calc['upfront_fees'], 'Upfront fees ' . $loanNo],
                [$calc['savings_deduction'] > 0 ? SavingsService::ledgerAccount($tenantId) : 0, 0, $calc['savings_deduction'], 'Compulsory savings ' . $loanNo],
            ]);
            DB::update('loan_transactions', ['journal_id' => $jid], ['id' => $txnId]);
            if ($calc['savings_deduction'] > 0) {
                DB::update('loan_transactions', ['notes' => 'Compulsory savings held back: ' . Money::fromCents($calc['savings_deduction'])], ['id' => $txnId]);
                [$savAcc] = SavingsService::fromLoan($tenantId, ['id' => $loanId, 'loan_no' => $loanNo, 'customer_id' => $app['customer_id'], 'disbursed_on' => $date], $calc['savings_deduction'], $jid);
                DB::update('loans', ['savings_account_id' => $savAcc], ['id' => $loanId]);
            }
            $payoff = 0;
            if (!empty($app['topup_loan_id'])) {
                // Top-up: the old loan is settled from this loan; only the balance goes to the customer.
                $payoff = TopupService::settleFromNewLoan($tenantId, $app, $loanId, $loanNo, $date, (int)$cash['id'], $calc['net_disbursed']);
                DB::update('loan_transactions', ['notes' => 'Top-up: ' . Money::fromCents($payoff) . ' settled the previous loan; cash paid ' . Money::fromCents($calc['net_disbursed'] - $payoff) . ($calc['savings_deduction'] > 0 ? '; savings ' . Money::fromCents($calc['savings_deduction']) : '')], ['id' => $txnId]);
            }
            DB::update('loan_applications', ['status' => 'disbursed', 'updated_at' => date('Y-m-d H:i:s')], ['id' => $applicationId]);
            // Link guarantors/collateral history is kept on the application.
            Audit::log('loan_disbursed', 'loan', $loanId, null, ['loan_no' => $loanNo, 'principal' => Money::fromCents($calc['principal']), 'net' => Money::fromCents($calc['net_disbursed']), 'savings' => Money::fromCents($calc['savings_deduction']), 'txn' => $txnNo, 'topup_payoff' => Money::fromCents($payoff)]);
            return $loanId;
        });
        SmsService::event($tenantId, 'loan_disbursed', $loanId);
        return $loanId;
    }

    /**
     * Which balance a stored schedule shows in balance_after: 'total' (total payable remaining) when the first row's
     * balance equals the schedule total less the first instalment, otherwise 'principal'.
     */
    public static function scheduleBasis(array $schedule): string
    {
        if (!$schedule) {
            return 'principal';
        }
        $row = fn($s) => Money::toCents($s['principal_due']) + Money::toCents($s['interest_due']) + Money::toCents($s['fee_due']);
        $all = 0;
        foreach ($schedule as $s) {
            $all += $row($s);
        }
        $first = $schedule[0];
        $asTotal = $all - $row($first);
        $asPrin = 0;
        foreach (array_slice($schedule, 1) as $s) {
            $asPrin += Money::toCents($s['principal_due']);
        }
        return $asTotal !== $asPrin && abs(Money::toCents($first['balance_after']) - $asTotal) <= 1 ? 'total' : 'principal';
    }

    public static function calcParams(array $pv, $amount, int $term, string $frequency, $rate, string $startDate): array
    {
        return [
            'principal' => (string)$amount, 'rate' => (string)$rate, 'rate_period' => $pv['rate_period'], 'term' => $term,
            'frequency' => $frequency, 'method' => $pv['interest_method'], 'start_date' => $startDate,
            'first_due_rule' => $pv['first_due_rule'], 'due_day' => $pv['due_day'],
            'processing_fee_type' => $pv['processing_fee_type'], 'processing_fee' => $pv['processing_fee'],
            'service_fee' => $pv['service_fee'], 'documentation_fee' => $pv['documentation_fee'],
            'insurance_fee' => $pv['insurance_fee'], 'fee_collection' => $pv['fee_collection'],
            'savings_type' => SavingsService::enabled(isset($pv['tenant_id']) ? (int)$pv['tenant_id'] : Auth::tenantIdOrNull()) ? ($pv['savings_type'] ?? 'none') : 'none',
            'savings_value' => (string)($pv['savings_value'] ?? '0'),
            'balance_basis' => ($pv['balance_basis'] ?? 'principal') === 'total' ? 'total' : 'principal',
            'rental_rounding' => max(0, (int)($pv['rental_rounding'] ?? 0)) * 100,
        ];
    }

    private static function writeScheduleVersion(int $tenantId, int $loanId, int $versionNo, string $reason, string $effective, array $rows, array $carry = []): int
    {
        DB::query('UPDATE loan_schedule_versions SET is_current = 0 WHERE loan_id = ?', [$loanId]);
        $vid = DB::insert('loan_schedule_versions', [
            'tenant_id' => $tenantId, 'loan_id' => $loanId, 'version_no' => $versionNo, 'reason' => $reason,
            'effective_date' => $effective, 'is_current' => 1, 'created_by' => Auth::id(), 'approved_by' => Auth::id(),
        ]);
        foreach ($rows as $i => $r) {
            DB::insert('loan_schedules', [
                'tenant_id' => $tenantId, 'loan_id' => $loanId, 'version_id' => $vid, 'inst_no' => $r['inst_no'],
                'due_date' => $r['due_date'], 'principal_due' => Money::fromCents($r['principal']),
                'interest_due' => Money::fromCents($r['interest'] + ($i === 0 ? ($carry['interest'] ?? 0) : 0)),
                'fee_due' => Money::fromCents($r['fee'] + ($i === 0 ? ($carry['fee'] ?? 0) : 0)),
                'penalty_due' => Money::fromCents($i === 0 ? ($carry['penalty'] ?? 0) : 0),
                'balance_after' => Money::fromCents($r['balance']),
            ]);
        }
        return $vid;
    }

    // ------------------------------------------------------------------ schedule helpers
    public static function currentRows(int $loanId, bool $lock = false): array
    {
        $vid = DB::value('SELECT id FROM loan_schedule_versions WHERE loan_id = ? AND is_current = 1', [$loanId]);
        return DB::all('SELECT * FROM loan_schedules WHERE loan_id = ? AND version_id = ? ORDER BY inst_no' . ($lock ? ' FOR UPDATE' : ''), [$loanId, $vid]);
    }

    /** Unpaid cents per component for a schedule row. */
    public static function rowOutstanding(array $r): array
    {
        return [
            'principal' => Money::toCents($r['principal_due']) - Money::toCents($r['principal_paid']),
            'interest' => Money::toCents($r['interest_due']) - Money::toCents($r['interest_paid']) - Money::toCents($r['interest_waived']),
            'fee' => Money::toCents($r['fee_due']) - Money::toCents($r['fee_paid']),
            'penalty' => Money::toCents($r['penalty_due']) - Money::toCents($r['penalty_paid']),
        ];
    }

    /** Summary of a loan's position as at a date (cents). */
    public static function position(int $loanId, ?string $asAt = null): array
    {
        $asAt ??= today();
        $rows = self::currentRows($loanId);
        $out = ['principal' => 0, 'interest' => 0, 'fee' => 0, 'penalty' => 0, 'total' => 0, 'due_now' => 0, 'arrears' => 0, 'overdue_count' => 0, 'next_due' => null, 'next_due_amount' => 0, 'oldest_overdue' => null];
        foreach ($rows as $r) {
            $o = self::rowOutstanding($r);
            $sum = array_sum($o);
            foreach ($o as $k => $v) {
                $out[$k] += $v;
            }
            $out['total'] += $sum;
            if ($sum > 0 && $r['due_date'] <= $asAt) {
                $out['due_now'] += $sum;
            }
            if ($sum > 0 && $r['due_date'] < $asAt) {
                $out['arrears'] += $sum;
                $out['overdue_count']++;
                $out['oldest_overdue'] ??= $r['due_date'];
            }
            if ($sum > 0 && $r['due_date'] >= $asAt && $out['next_due'] === null) {
                $out['next_due'] = $r['due_date'];
                $out['next_due_amount'] = $sum;
            }
        }
        $out['days_overdue'] = $out['oldest_overdue'] ? (int)((strtotime($asAt) - strtotime($out['oldest_overdue'])) / 86400) : 0;
        return $out;
    }

    // ------------------------------------------------------------------ penalties
    /** Accrue late-payment penalties up to $upto (incremental; never reduces past penalties). */
    public static function accruePenalties(int $tenantId, int $loanId, string $upto): void
    {
        $loan = DB::row('SELECT l.*, v.penalty_type, v.penalty_rate, v.grace_days FROM loans l JOIN loan_product_versions v ON v.id = l.product_version_id WHERE l.id = ? AND l.tenant_id = ?', [$loanId, $tenantId]);
        if (!$loan || $loan['status'] !== 'active' || $loan['penalty_type'] === 'none' || Money::rateMicro($loan['penalty_rate']) === 0) {
            return;
        }
        $grace = (int)$loan['grace_days'];
        foreach (self::currentRows($loanId, true) as $r) {
            if ($r['status'] === 'paid') {
                continue;
            }
            $start = date('Y-m-d', strtotime($r['due_date'] . " +$grace days"));
            if ($start >= $upto) {
                continue;
            }
            $from = $r['penalty_assessed_to'] && $r['penalty_assessed_to'] > $start ? $r['penalty_assessed_to'] : $start;
            $days = (int)((strtotime($upto) - strtotime($from)) / 86400);
            if ($days <= 0) {
                continue;
            }
            $o = self::rowOutstanding($r);
            $base = $o['principal'] + $o['interest'];
            if ($base <= 0) {
                continue;
            }
            $pen = $loan['penalty_type'] === 'percent_month'
                ? Money::divRound($base * Money::rateMicro($loan['penalty_rate']) * $days, 100000000 * 30)
                : Money::toCents($loan['penalty_rate']) * $days;
            DB::update('loan_schedules', [
                'penalty_due' => Money::fromCents(Money::toCents($r['penalty_due']) + $pen),
                'penalty_assessed_to' => $upto,
            ], ['id' => $r['id']]);
        }
    }

    public static function refreshArrears(int $loanId): void
    {
        $p = self::position($loanId);
        DB::update('loans', ['days_overdue' => $p['days_overdue'], 'arrears_amount' => Money::fromCents($p['arrears'])], ['id' => $loanId]);
    }

    // ------------------------------------------------------------------ settlement quote
    public static function settlementQuote(int $loanId, string $date): array
    {
        $loan = DB::row('SELECT l.*, v.early_settlement_pct FROM loans l JOIN loan_product_versions v ON v.id = l.product_version_id WHERE l.id = ?', [$loanId]);
        $q = ['principal' => 0, 'interest' => 0, 'fee' => 0, 'penalty' => 0, 'interest_waived' => 0, 'charge' => 0];
        $currentTaken = false;
        foreach (self::currentRows($loanId) as $r) {
            $o = self::rowOutstanding($r);
            $q['principal'] += $o['principal'];
            $q['fee'] += $o['fee'];
            $q['penalty'] += $o['penalty'];
            if ($r['due_date'] <= $date) {
                $q['interest'] += $o['interest'];
            } elseif (!$currentTaken) {
                $q['interest'] += $o['interest']; // interest for the current running period
                $currentTaken = true;
            } else {
                $q['interest_waived'] += $o['interest'];
            }
        }
        $q['charge'] = Money::percentOf($q['principal'], $loan['early_settlement_pct']);
        $q['total'] = $q['principal'] + $q['interest'] + $q['fee'] + $q['penalty'] + $q['charge'];
        return $q;
    }

    // ------------------------------------------------------------------ repayment
    /**
     * Record a repayment (or settlement). Idempotent on $d['idempotency_key'].
     * $d: amount, date, method, cash_account_id, reference, idempotency_key, source, settlement(bool), notes
     */
    public static function repay(int $tenantId, int $loanId, array $d): int
    {
        $key = $d['idempotency_key'] ?? null;
        if ($key) {
            $dup = DB::value('SELECT id FROM loan_transactions WHERE tenant_id = ? AND idempotency_key = ?', [$tenantId, $key]);
            if ($dup) {
                return (int)$dup;
            }
        }
        $isSettlement = !empty($d['settlement']);
        try {
            $txnId = DB::transaction(function () use ($tenantId, $loanId, $d, $key, $isSettlement) {
                $loan = DB::row('SELECT l.*, v.allow_partial, v.allow_advance, v.allocation_order FROM loans l JOIN loan_product_versions v ON v.id = l.product_version_id WHERE l.id = ? AND l.tenant_id = ? FOR UPDATE', [$loanId, $tenantId]);
                if (!$loan) {
                    throw new \RuntimeException('Loan not found.');
                }
                if (!Auth::canAccessBranch($loan['branch_id'])) {
                    throw new \RuntimeException('You do not have access to this branch.');
                }
                if (!in_array($loan['status'], ['active', 'written_off'], true)) {
                    throw new \RuntimeException('Payments can only be recorded on active or written-off loans.');
                }
                $date = $d['date'] ?? today();
                if ($date > today()) {
                    throw new \RuntimeException('Payment date cannot be in the future.');
                }
                if ($date < $loan['disbursed_on']) {
                    throw new \RuntimeException('Payment date cannot be before the disbursement date.');
                }
                $amount = Money::toCents($d['amount']);
                if ($amount <= 0) {
                    throw new \RuntimeException('Payment amount must be greater than zero.');
                }
                $cash = AccountingService::cashAccount($tenantId, (int)$d['cash_account_id']);

                self::accruePenalties($tenantId, $loanId, $date);
                $rows = self::currentRows($loanId, true);
                $pos = self::position($loanId, $date);
                $charge = 0;

                if ($isSettlement) {
                    $q = self::settlementQuote($loanId, $date);
                    if ($amount !== $q['total']) {
                        throw new \RuntimeException('Settlement amount must equal the settlement quote of ' . Money::format($q['total']) . '.');
                    }
                    $charge = $q['charge'];
                    // Waive unearned future interest (recorded separately; original dues retained).
                    $currentTaken = false;
                    foreach ($rows as &$r) {
                        if ($r['due_date'] > $date) {
                            if (!$currentTaken) {
                                $currentTaken = true;
                                continue;
                            }
                            $o = self::rowOutstanding($r);
                            if ($o['interest'] > 0) {
                                $r['interest_waived'] = Money::fromCents(Money::toCents($r['interest_waived']) + $o['interest']);
                                DB::update('loan_schedules', ['interest_waived' => $r['interest_waived']], ['id' => $r['id']]);
                            }
                        }
                    }
                    unset($r);
                    $amountToAllocate = $amount - $charge;
                } else {
                    if ($amount > $pos['total']) {
                        throw new \RuntimeException('Amount exceeds the total outstanding of ' . Money::format($pos['total']) . '. Use early settlement to close the loan.');
                    }
                    if (!$loan['allow_partial'] && $amount < min($pos['due_now'] ?: $pos['next_due_amount'], $pos['total'])) {
                        throw new \RuntimeException('Partial payments are not allowed for this product. Minimum: ' . Money::format(min($pos['due_now'] ?: $pos['next_due_amount'], $pos['total'])));
                    }
                    if (!$loan['allow_advance'] && $amount > $pos['due_now'] + $pos['next_due_amount']) {
                        throw new \RuntimeException('Advance payments are not allowed for this product. Maximum: ' . Money::format($pos['due_now'] + $pos['next_due_amount']));
                    }
                    $amountToAllocate = $amount;
                }

                // ---- allocate
                $order = array_values(array_intersect(explode(',', $loan['allocation_order']), self::COMPONENTS));
                foreach (self::COMPONENTS as $c) {
                    if (!in_array($c, $order, true)) {
                        $order[] = $c;
                    }
                }
                $remaining = $amountToAllocate;
                $totals = ['principal' => 0, 'interest' => 0, 'fee' => 0, 'penalty' => 0];
                $allocs = [];
                foreach ($rows as $r) {
                    if ($remaining <= 0) {
                        break;
                    }
                    $o = self::rowOutstanding($r);
                    $a = ['principal' => 0, 'interest' => 0, 'fee' => 0, 'penalty' => 0];
                    foreach ($order as $c) {
                        $take = min($remaining, max(0, $o[$c]));
                        $a[$c] = $take;
                        $remaining -= $take;
                    }
                    if (array_sum($a) > 0) {
                        $allocs[] = [$r, $a];
                        foreach ($a as $k => $v) {
                            $totals[$k] += $v;
                        }
                    }
                }
                if ($remaining !== 0) {
                    throw new \RuntimeException('Payment could not be fully allocated.');
                }

                $prefix = \App\Core\Settings::get($tenantId, 'prefix_receipt') ?? 'RCP';
                $txnNo = Sequence::next($tenantId, 'receipt', $prefix);
                $txnId = DB::insert('loan_transactions', [
                    'tenant_id' => $tenantId, 'branch_id' => $loan['branch_id'], 'loan_id' => $loanId, 'txn_no' => $txnNo,
                    'txn_type' => $isSettlement ? 'settlement' : ($loan['status'] === 'written_off' ? 'recovery' : 'repayment'),
                    'txn_date' => $date, 'amount' => Money::fromCents($amount),
                    'principal' => Money::fromCents($totals['principal']), 'interest' => Money::fromCents($totals['interest']),
                    'fee' => Money::fromCents($totals['fee']), 'penalty' => Money::fromCents($totals['penalty']), 'charge' => Money::fromCents($charge),
                    'method' => $d['method'] ?? 'cash', 'reference' => $d['reference'] ?? null, 'cash_account_id' => $cash['id'],
                    'received_by' => Auth::id(), 'idempotency_key' => $key, 'source' => $d['source'] ?? 'web',
                    'notes' => isset($d['notes']) ? mb_substr((string)$d['notes'], 0, 255) : null,
                ]);
                foreach ($allocs as [$r, $a]) {
                    DB::insert('payment_allocations', ['tenant_id' => $tenantId, 'txn_id' => $txnId, 'schedule_id' => $r['id'],
                        'principal' => Money::fromCents($a['principal']), 'interest' => Money::fromCents($a['interest']),
                        'fee' => Money::fromCents($a['fee']), 'penalty' => Money::fromCents($a['penalty'])]);
                    DB::query('UPDATE loan_schedules SET principal_paid = principal_paid + ?, interest_paid = interest_paid + ?, fee_paid = fee_paid + ?, penalty_paid = penalty_paid + ? WHERE id = ?',
                        [Money::fromCents($a['principal']), Money::fromCents($a['interest']), Money::fromCents($a['fee']), Money::fromCents($a['penalty']), $r['id']]);
                }
                self::refreshRowStatuses($loanId, $date);

                // ---- accounting
                $written = $loan['status'] === 'written_off';
                $lines = [[(int)$cash['id'], $amount, 0, $loan['loan_no'] . ' ' . $txnNo]];
                if ($written) {
                    $lines[] = [AccountingService::account($tenantId, 'RECOVERY_INCOME'), 0, $amount, 'Recovery ' . $loan['loan_no']];
                } else {
                    $lines[] = [AccountingService::account($tenantId, 'LOAN_PORTFOLIO'), 0, $totals['principal'], 'Principal ' . $loan['loan_no']];
                    $lines[] = [AccountingService::account($tenantId, 'INTEREST_INCOME'), 0, $totals['interest'], 'Interest ' . $loan['loan_no']];
                    $lines[] = [AccountingService::account($tenantId, 'FEE_INCOME'), 0, $totals['fee'], 'Fees ' . $loan['loan_no']];
                    $lines[] = [AccountingService::account($tenantId, 'PENALTY_INCOME'), 0, $totals['penalty'], 'Penalty ' . $loan['loan_no']];
                    $lines[] = [AccountingService::account($tenantId, 'SETTLEMENT_INCOME'), 0, $charge, 'Settlement charge ' . $loan['loan_no']];
                }
                $jid = AccountingService::post($tenantId, (int)$loan['branch_id'], $date, ($isSettlement ? 'Early settlement ' : 'Repayment ') . $loan['loan_no'] . ' ' . $txnNo, 'loan_txn', $txnId, $lines);

                $newPos = self::position($loanId, $date);
                DB::update('loan_transactions', ['journal_id' => $jid, 'balance_after' => Money::fromCents($newPos['total'])], ['id' => $txnId]);
                if ($newPos['total'] === 0 && $loan['status'] === 'active') {
                    DB::update('loans', ['status' => 'settled', 'settled_on' => $date], ['id' => $loanId]);
                }
                self::refreshArrears($loanId);
                self::markPromisesKept($tenantId, $loanId, $date);
                Audit::log($isSettlement ? 'loan_settled' : 'payment_recorded', 'loan_txn', $txnId, null, ['loan' => $loan['loan_no'], 'receipt' => $txnNo, 'amount' => Money::fromCents($amount), 'alloc' => array_map([Money::class, 'fromCents'], $totals), 'source' => $d['source'] ?? 'web']);
                return $txnId;
            });
        } catch (\PDOException $e) {
            // Concurrent duplicate submit with the same idempotency key
            if ($key && str_contains($e->getMessage(), 'uq_idem')) {
                return (int)DB::value('SELECT id FROM loan_transactions WHERE tenant_id = ? AND idempotency_key = ?', [$tenantId, $key]);
            }
            throw $e;
        }
        if (empty($d['no_sms'])) {
            SmsService::event($tenantId, 'payment_received', $loanId, $txnId);
        }
        return $txnId;
    }

    private static function refreshRowStatuses(int $loanId, string $date): void
    {
        foreach (self::currentRows($loanId) as $r) {
            $o = self::rowOutstanding($r);
            $paid = Money::toCents($r['principal_paid']) + Money::toCents($r['interest_paid']) + Money::toCents($r['fee_paid']) + Money::toCents($r['penalty_paid']);
            $status = array_sum($o) <= 0 ? 'paid' : ($paid > 0 ? 'partial' : 'pending');
            if ($status !== $r['status']) {
                DB::update('loan_schedules', ['status' => $status, 'paid_on' => $status === 'paid' ? $date : null], ['id' => $r['id']]);
            }
        }
    }

    private static function markPromisesKept(int $tenantId, int $loanId, string $date): void
    {
        DB::query("UPDATE recovery_actions SET ptp_status = 'kept' WHERE tenant_id = ? AND loan_id = ? AND ptp_status = 'pending' AND ptp_date >= ?", [$tenantId, $loanId, $date]);
    }

    // ------------------------------------------------------------------ reversal
    public static function requestReversal(int $tenantId, int $txnId, string $reason): array
    {
        $txn = DB::row('SELECT * FROM loan_transactions WHERE id = ? AND tenant_id = ?', [$txnId, $tenantId]);
        if (!$txn || !in_array($txn['txn_type'], ['repayment', 'settlement', 'recovery'], true) || $txn['is_reversed']) {
            throw new \RuntimeException('This transaction cannot be reversed.');
        }
        if ($txn['txn_type'] === 'settlement' && $txn['method'] === 'topup') {
            throw new \RuntimeException('This loan was settled by top-up loan ' . $txn['reference'] . '. It cannot be reversed here.');
        }
        if (DB::value("SELECT id FROM reversal_requests WHERE txn_id = ? AND status = 'pending'", [$txnId])) {
            throw new \RuntimeException('A reversal request is already pending for this receipt.');
        }
        if (trim($reason) === '') {
            throw new \RuntimeException('A reason is required.');
        }
        // Reversals at or below the configured threshold are applied immediately; larger ones
        // (or all, when the threshold is 0) wait for approval by a different user.
        $threshold = Money::toCents(Settings::get($tenantId, 'reversal_threshold') ?? '0');
        $rid = DB::insert('reversal_requests', ['tenant_id' => $tenantId, 'txn_id' => $txnId, 'reason' => mb_substr($reason, 0, 255), 'requested_by' => Auth::id()]);
        Audit::log('reversal_requested', 'loan_txn', $txnId, null, ['reason' => $reason]);
        if ($threshold > 0 && Money::toCents($txn['amount']) <= $threshold) {
            self::approveReversal($tenantId, $rid, true);
            return ['status' => 'reversed'];
        }
        return ['status' => 'pending'];
    }

    public static function approveReversal(int $tenantId, int $requestId, bool $auto = false): void
    {
        DB::transaction(function () use ($tenantId, $requestId, $auto) {
            $rq = DB::row('SELECT * FROM reversal_requests WHERE id = ? AND tenant_id = ? FOR UPDATE', [$requestId, $tenantId]);
            if (!$rq || $rq['status'] !== 'pending') {
                throw new \RuntimeException('Reversal request is not pending.');
            }
            if (!$auto && (int)$rq['requested_by'] === Auth::id()) {
                throw new \RuntimeException('A reversal must be approved by a different user (maker-checker).');
            }
            $txn = DB::row('SELECT * FROM loan_transactions WHERE id = ? AND tenant_id = ? FOR UPDATE', [$rq['txn_id'], $tenantId]);
            if ($txn['is_reversed']) {
                throw new \RuntimeException('Transaction already reversed.');
            }
            $loan = DB::row('SELECT * FROM loans WHERE id = ? FOR UPDATE', [$txn['loan_id']]);
            $date = today();
            foreach (DB::all('SELECT * FROM payment_allocations WHERE txn_id = ?', [$txn['id']]) as $a) {
                DB::query('UPDATE loan_schedules SET principal_paid = principal_paid - ?, interest_paid = interest_paid - ?, fee_paid = fee_paid - ?, penalty_paid = penalty_paid - ? WHERE id = ?',
                    [$a['principal'], $a['interest'], $a['fee'], $a['penalty'], $a['schedule_id']]);
            }
            if ($txn['txn_type'] === 'settlement') {
                DB::query('UPDATE loan_schedules SET interest_waived = 0 WHERE loan_id = ?', [$loan['id']]);
            }
            $revNo = Sequence::next($tenantId, 'reversal', 'REV');
            $revId = DB::insert('loan_transactions', [
                'tenant_id' => $tenantId, 'branch_id' => $txn['branch_id'], 'loan_id' => $txn['loan_id'], 'txn_no' => $revNo,
                'txn_type' => 'reversal', 'txn_date' => $date, 'amount' => '-' . $txn['amount'],
                'principal' => '-' . $txn['principal'], 'interest' => '-' . $txn['interest'], 'fee' => '-' . $txn['fee'],
                'penalty' => '-' . $txn['penalty'], 'charge' => '-' . $txn['charge'], 'method' => $txn['method'],
                'cash_account_id' => $txn['cash_account_id'], 'received_by' => Auth::id(), 'reversed_txn_id' => $txn['id'],
                'source' => 'web', 'notes' => mb_substr('Reversal of ' . $txn['txn_no'] . ': ' . $rq['reason'], 0, 255),
            ]);
            $jid = $txn['journal_id'] ? AccountingService::reverse($tenantId, (int)$txn['journal_id'], $date, 'Receipt ' . $txn['txn_no'] . ' reversed') : null;
            DB::update('loan_transactions', ['journal_id' => $jid], ['id' => $revId]);
            DB::update('loan_transactions', ['is_reversed' => 1], ['id' => $txn['id']]);
            if (!empty($txn['collection_batch_id'])) {
                CenterService::recalc((int)$txn['collection_batch_id']);
            }
            DB::update('reversal_requests', ['status' => 'approved', 'decided_by' => Auth::id(), 'decided_at' => date('Y-m-d H:i:s')], ['id' => $requestId]);
            if ($loan['status'] === 'settled') {
                DB::update('loans', ['status' => 'active', 'settled_on' => null], ['id' => $loan['id']]);
            }
            self::refreshRowStatuses((int)$loan['id'], $date);
            $pos = self::position((int)$loan['id']);
            DB::update('loan_transactions', ['balance_after' => Money::fromCents($pos['total'])], ['id' => $revId]);
            self::refreshArrears((int)$loan['id']);
            Audit::log('payment_reversed', 'loan_txn', $txn['id'], ['receipt' => $txn['txn_no'], 'amount' => $txn['amount']], ['reversal' => $revNo, 'reason' => $rq['reason']]);
        });
    }

    public static function rejectReversal(int $tenantId, int $requestId): void
    {
        $n = DB::query("UPDATE reversal_requests SET status = 'rejected', decided_by = ?, decided_at = NOW() WHERE id = ? AND tenant_id = ? AND status = 'pending'", [Auth::id(), $requestId, $tenantId])->rowCount();
        if ($n) {
            Audit::log('reversal_rejected', 'reversal_request', $requestId);
        }
    }

    // ------------------------------------------------------------------ reschedule
    public static function reschedule(int $tenantId, int $loanId, array $d): void
    {
        DB::transaction(function () use ($tenantId, $loanId, $d) {
            $loan = DB::row('SELECT l.*, v.allow_reschedule FROM loans l JOIN loan_product_versions v ON v.id = l.product_version_id WHERE l.id = ? AND l.tenant_id = ? FOR UPDATE', [$loanId, $tenantId]);
            if (!$loan || $loan['status'] !== 'active') {
                throw new \RuntimeException('Only active loans can be rescheduled.');
            }
            if (!$loan['allow_reschedule']) {
                throw new \RuntimeException('Rescheduling is not permitted for this product.');
            }
            if (trim((string)($d['reason'] ?? '')) === '') {
                throw new \RuntimeException('A reason is required for rescheduling.');
            }
            $date = $d['date'] ?? today();
            self::accruePenalties($tenantId, $loanId, $date);
            $rows = self::currentRows($loanId, true);
            $carry = ['interest' => 0, 'fee' => 0, 'penalty' => 0];
            $principal = 0;
            foreach ($rows as $r) {
                $o = self::rowOutstanding($r);
                $principal += $o['principal'];
                if ($r['due_date'] <= $date) {
                    $carry['interest'] += $o['interest'];
                    $carry['fee'] += $o['fee'];
                }
                $carry['penalty'] += $o['penalty'];
            }
            if ($principal <= 0) {
                throw new \RuntimeException('No principal outstanding to reschedule.');
            }
            $pv = DB::row('SELECT * FROM loan_product_versions WHERE id = ?', [$loan['product_version_id']]);
            $pv['interest_method'] = $d['method'] ?? $loan['interest_method'];
            $pv['fee_collection'] = 'upfront';
            $pv['processing_fee'] = '0'; $pv['service_fee'] = '0'; $pv['documentation_fee'] = '0'; $pv['insurance_fee'] = '0';
            $pv['savings_type'] = 'none'; // compulsory savings are taken only once, at disbursement
            $calc = LoanCalculator::calculate(self::calcParams($pv, Money::fromCents($principal), (int)$d['term'], $d['frequency'], $d['rate'], $date));
            $ver = (int)DB::value('SELECT MAX(version_no) FROM loan_schedule_versions WHERE loan_id = ?', [$loanId]) + 1;
            $before = ['version' => $ver - 1, 'maturity' => $loan['maturity_date']];
            self::writeScheduleVersion($tenantId, $loanId, $ver, mb_substr('Rescheduled: ' . $d['reason'], 0, 255), $date, $calc['schedule'], $carry);
            DB::update('loans', ['maturity_date' => $calc['maturity_date']], ['id' => $loanId]);
            self::refreshArrears($loanId);
            Audit::log('loan_rescheduled', 'loan', $loanId, $before, ['version' => $ver, 'principal' => Money::fromCents($principal), 'term' => $d['term'], 'rate' => $d['rate'], 'frequency' => $d['frequency'], 'carried' => array_map([Money::class, 'fromCents'], $carry), 'reason' => $d['reason']]);
        });
    }

    // ------------------------------------------------------------------ write-off
    public static function writeOff(int $tenantId, int $loanId, string $reason): void
    {
        DB::transaction(function () use ($tenantId, $loanId, $reason) {
            $loan = DB::row('SELECT * FROM loans WHERE id = ? AND tenant_id = ? FOR UPDATE', [$loanId, $tenantId]);
            if (!$loan || $loan['status'] !== 'active') {
                throw new \RuntimeException('Only active loans can be written off.');
            }
            if (trim($reason) === '') {
                throw new \RuntimeException('A reason is required.');
            }
            $pos = self::position($loanId);
            $date = today();
            $no = Sequence::next($tenantId, 'writeoff', 'WO');
            $tid = DB::insert('loan_transactions', [
                'tenant_id' => $tenantId, 'branch_id' => $loan['branch_id'], 'loan_id' => $loanId, 'txn_no' => $no,
                'txn_type' => 'writeoff', 'txn_date' => $date, 'amount' => Money::fromCents($pos['principal']),
                'principal' => Money::fromCents($pos['principal']), 'received_by' => Auth::id(), 'source' => 'web', 'notes' => mb_substr($reason, 0, 255),
                'balance_after' => Money::fromCents($pos['total']),
            ]);
            $jid = AccountingService::post($tenantId, (int)$loan['branch_id'], $date, 'Write-off ' . $loan['loan_no'], 'loan_txn', $tid, [
                [AccountingService::account($tenantId, 'WRITEOFF_EXPENSE'), $pos['principal'], 0, $loan['loan_no']],
                [AccountingService::account($tenantId, 'LOAN_PORTFOLIO'), 0, $pos['principal'], $loan['loan_no']],
            ]);
            DB::update('loan_transactions', ['journal_id' => $jid], ['id' => $tid]);
            DB::update('loans', ['status' => 'written_off'], ['id' => $loanId]);
            Audit::log('loan_written_off', 'loan', $loanId, null, ['principal' => Money::fromCents($pos['principal']), 'reason' => $reason]);
        });
    }
}
