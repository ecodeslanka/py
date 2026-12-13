<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\DB;
use App\Core\Money;

/**
 * Top-up loans. A top-up is a new loan for the same customer that settles the running loan
 * on the day it is paid out: the settlement amount of the old loan is taken from the new
 * loan and only the balance is paid to the customer.
 */
final class TopupService
{
    /**
     * Can this loan be topped up today? Returns
     * ['ok' => bool, 'reasons' => [...], 'paid_inst' => int, 'total_inst' => int, 'paid_pct' => float,
     *  'quote' => settlement quote (cents), 'payoff' => cents, 'loan' => row]
     */
    public static function check(int $tenantId, int $loanId, ?int $ignoreApplicationId = null): array
    {
        $loan = DB::row('SELECT l.*, v.allow_topup, v.topup_min_paid_pct, v.topup_min_installments, c.status customer_status
            FROM loans l JOIN loan_product_versions v ON v.id = l.product_version_id JOIN customers c ON c.id = l.customer_id
            WHERE l.id = ? AND l.tenant_id = ?', [$loanId, $tenantId]);
        if (!$loan) {
            return ['ok' => false, 'reasons' => ['Loan not found.'], 'loan' => null, 'paid_inst' => 0, 'total_inst' => 0, 'paid_pct' => 0.0, 'payoff' => 0, 'quote' => null];
        }
        $reasons = [];
        $paidInst = 0;
        $totalInst = 0;
        $paidPct = 0.0;
        $quote = null;
        if ($loan['status'] !== 'active') {
            $reasons[] = 'Only an active loan can be topped up.';
        } else {
            LoanService::accruePenalties($tenantId, $loanId, today());
            LoanService::refreshArrears($loanId);
            $loan['days_overdue'] = DB::value('SELECT days_overdue FROM loans WHERE id = ?', [$loanId]);
            $loan['arrears_amount'] = DB::value('SELECT arrears_amount FROM loans WHERE id = ?', [$loanId]);
            $rows = LoanService::currentRows($loanId);
            $totalInst = count($rows);
            $principalPaid = 0;
            foreach ($rows as $r) {
                if ($r['status'] === 'paid') {
                    $paidInst++;
                }
                $principalPaid += Money::toCents($r['principal_paid']);
            }
            $principal = Money::toCents($loan['principal']);
            $paidPct = $principal > 0 ? round($principalPaid * 100 / $principal, 1) : 0.0;
            $quote = LoanService::settlementQuote($loanId, today());

            if (!(int)$loan['allow_topup']) {
                $reasons[] = 'The loan product does not allow top-up loans.';
            }
            if ((int)$loan['days_overdue'] > 0 || Money::toCents($loan['arrears_amount']) > 0) {
                $reasons[] = 'The loan is in arrears (' . Money::format($loan['arrears_amount']) . ', ' . (int)$loan['days_overdue'] . ' days). Clear the arrears first.';
            }
            if ($paidInst < (int)$loan['topup_min_installments']) {
                $reasons[] = "At least {$loan['topup_min_installments']} instalments must be paid (paid: $paidInst).";
            }
            if ($paidPct + 0.0001 < (float)$loan['topup_min_paid_pct']) {
                $reasons[] = 'At least ' . (float)$loan['topup_min_paid_pct'] . "% of the principal must be repaid (repaid: $paidPct%).";
            }
            if ($loan['customer_status'] !== 'active') {
                $reasons[] = 'The customer is not active (' . $loan['customer_status'] . ').';
            }
            $open = DB::row("SELECT application_no FROM loan_applications WHERE tenant_id = ? AND topup_loan_id = ? AND status NOT IN ('rejected','cancelled','disbursed') AND id <> ?",
                [$tenantId, $loanId, (int)$ignoreApplicationId]);
            if ($open) {
                $reasons[] = 'Top-up application ' . $open['application_no'] . ' is already open for this loan.';
            }
        }
        return ['ok' => !$reasons, 'reasons' => $reasons, 'loan' => $loan, 'paid_inst' => $paidInst, 'total_inst' => $totalInst, 'paid_pct' => $paidPct,
            'quote' => $quote, 'payoff' => $quote['total'] ?? 0];
    }

    /**
     * Settle the old loan from the proceeds of the new one. Called inside the disbursement
     * transaction after the new loan is booked. Returns the payoff in cents.
     */
    public static function settleFromNewLoan(int $tenantId, array $app, int $newLoanId, string $newLoanNo, string $date, int $cashAccountId, int $netDisbursedCents): int
    {
        $oldId = (int)$app['topup_loan_id'];
        $old = DB::row('SELECT * FROM loans WHERE id = ? AND tenant_id = ? FOR UPDATE', [$oldId, $tenantId]);
        if (!$old || $old['status'] !== 'active') {
            throw new \RuntimeException('The loan being topped up is no longer active. Edit the application and remove the top-up, or cancel it.');
        }
        if ((int)$old['customer_id'] !== (int)$app['customer_id']) {
            throw new \RuntimeException('The loan being topped up belongs to another customer.');
        }
        LoanService::accruePenalties($tenantId, $oldId, $date);
        $q = LoanService::settlementQuote($oldId, $date);
        if ($q['total'] >= $netDisbursedCents) {
            throw new \RuntimeException('The new loan (' . Money::format(Money::fromCents($netDisbursedCents)) . ' after fees) must be more than the settlement amount of '
                . $old['loan_no'] . ' (' . Money::format(Money::fromCents($q['total'])) . ').');
        }
        LoanService::repay($tenantId, $oldId, [
            'amount' => Money::fromCents($q['total']), 'date' => $date, 'method' => 'topup', 'reference' => $newLoanNo,
            'cash_account_id' => $cashAccountId, 'settlement' => true, 'source' => 'system', 'no_sms' => true,
            'notes' => 'Settled by top-up loan ' . $newLoanNo,
        ]);
        DB::update('loans', ['topup_of_loan_id' => $oldId, 'topup_payoff' => Money::fromCents($q['total'])], ['id' => $newLoanId]);
        return $q['total'];
    }
}
