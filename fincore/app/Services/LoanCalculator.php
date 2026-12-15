<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Money;

/**
 * FINCORE loan calculation engine.
 *
 * Rounding policy (documented, applied centrally):
 *  - All amounts are integer cents. Each component is rounded half-up to the cent.
 *  - Flat: total interest = P x annual rate x (n / periods-per-year). Principal and interest are
 *    split equally per instalment (floored to the cent); the final instalment absorbs the remainder,
 *    so components always reconcile exactly to the contract totals.
 *  - Reducing balance: the level instalment (EMI) is rounded to the cent; interest for each period is
 *    balance x periodic rate (half-up); the final instalment clears the remaining principal exactly.
 *  - Bullet: a single payment of principal + flat interest at maturity.
 *  - Periodic rate = annual rate / periods per year (daily 365, weekly 52, fortnightly 26, monthly 12).
 *    A monthly rate is converted to annual as monthly x 12.
 *  - Monthly due dates keep the anchor day and clamp to month end (31 Jan -> 28/29 Feb -> 31 Mar).
 */
final class LoanCalculator
{
    public const PERIODS_PER_YEAR = ['daily' => 365, 'weekly' => 52, 'fortnightly' => 26, 'monthly' => 12];

    /**
     * @param array $p principal, rate, rate_period, term, frequency, method, start_date,
     *                 first_due_rule?, due_day?, processing_fee_type?, processing_fee?, service_fee?,
     *                 documentation_fee?, insurance_fee?, fee_collection?
     */
    /** "Round rental up to" choices for forms: rupees => label. */
    public static function roundingOptions(): array
    {
        return ['0' => 'No rounding (to the cent)', '1' => 'Rs. 1', '5' => 'Rs. 5', '10' => 'Rs. 10', '50' => 'Rs. 50', '100' => 'Rs. 100'];
    }

    public static function calculate(array $p): array
    {
        $P = Money::toCents($p['principal']);
        $n = (int)$p['term'];
        $freq = $p['frequency'];
        $method = $p['method'];
        if ($P <= 0) {
            throw new \InvalidArgumentException('Loan amount must be greater than zero.');
        }
        if ($n < 1 || $n > 3650) {
            throw new \InvalidArgumentException('Term must be between 1 and 3650 instalments.');
        }
        if (!isset(self::PERIODS_PER_YEAR[$freq])) {
            throw new \InvalidArgumentException('Unsupported repayment frequency.');
        }
        $ppy = self::PERIODS_PER_YEAR[$freq];
        $annualMicro = Money::rateMicro($p['rate']) * (($p['rate_period'] ?? 'annual') === 'monthly' ? 12 : 1);
        $den = 100000000 * $ppy; // micro-percent * periods

        // ---------- fees
        $procFee = ($p['processing_fee_type'] ?? 'percent') === 'percent'
            ? Money::percentOf($P, $p['processing_fee'] ?? '0')
            : Money::toCents($p['processing_fee'] ?? '0');
        $fees = [
            'processing' => $procFee,
            'service' => Money::toCents($p['service_fee'] ?? '0'),
            'documentation' => Money::toCents($p['documentation_fee'] ?? '0'),
            'insurance' => Money::toCents($p['insurance_fee'] ?? '0'),
        ];
        $totalFees = array_sum($fees);
        $feeMode = $p['fee_collection'] ?? 'upfront';
        if ($feeMode === 'upfront' && $totalFees >= $P) {
            throw new \InvalidArgumentException('Upfront fees cannot exceed the loan amount.');
        }
        // Compulsory savings held back at disbursement (customer's money, not a charge): reduces the cash paid
        // out only. Interest, fees and instalments stay on the full principal.
        $savings = match ($p['savings_type'] ?? 'none') {
            'fixed' => Money::toCents($p['savings_value'] ?? '0'),
            'percent' => Money::percentOf($P, $p['savings_value'] ?? '0'),
            default => 0,
        };
        if ($savings < 0 || $savings + ($feeMode === 'upfront' ? $totalFees : 0) >= $P) {
            throw new \InvalidArgumentException('The savings deduction and upfront fees together must be less than the loan amount.');
        }

        // ---------- dates
        $dates = self::dueDates($p['start_date'], $n, $freq, $p['first_due_rule'] ?? 'one_period', isset($p['due_day']) ? (int)$p['due_day'] : null, $method === 'bullet');

        // ---------- fees spread into the instalments (financed) or all in the first (separate)
        $count = $method === 'bullet' ? 1 : $n;
        $feeRows = array_fill(0, $count, 0);
        if ($feeMode === 'financed' && $totalFees > 0) {
            $fEach = intdiv($totalFees, $count);
            for ($i = 0; $i < $count; $i++) {
                $feeRows[$i] = $i === $count - 1 ? $totalFees - $fEach * ($count - 1) : $fEach;
            }
        } elseif ($feeMode === 'separate' && $totalFees > 0) {
            $feeRows[0] = $totalFees;
        }
        // Rental rounding: the instalment (rental) is rounded UP to this many cents (100 = whole rupees);
        // the last instalment takes the difference, so totals never change.
        $unit = max(0, (int)($p['rental_rounding'] ?? 0));
        $roundUp = fn(int $c) => $unit > 0 ? intdiv($c + $unit - 1, $unit) * $unit : $c;

        // ---------- principal & interest
        $rows = [];
        if ($method === 'bullet') {
            $interest = self::flatInterest($P, $annualMicro, $n, $den);
            $rows[] = ['principal' => $P, 'interest' => $interest];
        } elseif ($method === 'flat') {
            $interest = self::flatInterest($P, $annualMicro, $n, $den);
            $iEach = intdiv($interest, $n);
            $fin = $feeMode === 'financed' ? $totalFees : 0;
            // Level rental = (principal + interest + financed fees) / instalments, rounded to the cent
            // (or up to the rounding unit). Interest is spread evenly; principal is the rest of the rental.
            $rental = $roundUp(Money::divRound($P + $interest + $fin, $n));
            if ($n > 1 && $rental * ($n - 1) >= $P + $interest + $fin) {
                $rental = Money::divRound($P + $interest + $fin, $n); // rounding would leave nothing for the last instalment
            }
            $remP = $P;
            $remI = $interest;
            for ($k = 1; $k <= $n; $k++) {
                $last = $k === $n;
                $int = $last ? $remI : min($iEach, $remI);
                $prin = $last ? $remP : max(0, min($remP, $rental - $int - $feeRows[$k - 1]));
                $rows[] = ['principal' => $prin, 'interest' => $int];
                $remP -= $prin;
                $remI -= $int;
            }
        } elseif ($method === 'reducing') {
            if ($annualMicro === 0) {
                $pEach = $roundUp(intdiv($P, $n));
                if ($n > 1 && $pEach * ($n - 1) >= $P) {
                    $pEach = intdiv($P, $n);
                }
                for ($k = 1; $k <= $n; $k++) {
                    $rows[] = ['principal' => $k === $n ? $P - $pEach * ($n - 1) : $pEach, 'interest' => 0];
                }
            } else {
                // Level instalment amount. Float is used only to find the instalment size,
                // which is then fixed to whole cents; all per-period math is integer.
                $r = $annualMicro / $den;
                $emi0 = (int)round($P * $r / (1 - (1 + $r) ** (-$n)));
                foreach ($unit > 0 ? [$roundUp($emi0), $emi0] : [$emi0] as $emi) {
                    $rows = [];
                    $bal = $P;
                    for ($k = 1; $k <= $n; $k++) {
                        $int = Money::divRound($bal * $annualMicro, $den);
                        $prin = $k === $n ? $bal : min($bal, max(0, $emi - $int));
                        $rows[] = ['principal' => $prin, 'interest' => $int];
                        $bal -= $prin;
                    }
                    if ($rows[$n - 1]['principal'] > 0 || $n === 1) {
                        break; // the rounded instalment still leaves a last instalment
                    }
                }
            }
        } else {
            throw new \InvalidArgumentException('Unsupported interest method.');
        }

        $schedule = [];
        $bal = $P;
        $totInt = 0;
        foreach ($rows as $i => $r) {
            $bal -= $r['principal'];
            $totInt += $r['interest'];
            $schedule[] = [
                'inst_no' => $i + 1,
                'due_date' => $dates[$i],
                'principal' => $r['principal'],
                'interest' => $r['interest'],
                'fee' => $feeRows[$i],
                'total' => $r['principal'] + $r['interest'] + $feeRows[$i],
                'balance' => $bal,
            ];
        }

        $upfront = $feeMode === 'upfront' ? $totalFees : 0;
        $scheduledFees = $totalFees - $upfront;
        $net = $P - $upfront - $savings;
        $totalPayable = $P + $totInt + $scheduledFees;
        // Balance column: principal still owed (default) or the total still to pay (all remaining rentals).
        $basis = ($p['balance_basis'] ?? 'principal') === 'total' ? 'total' : 'principal';
        if ($basis === 'total') {
            $left = $totalPayable;
            foreach ($schedule as &$row) {
                $left -= $row['total'];
                $row['balance'] = $left;
            }
            unset($row);
        }

        return [
            'principal' => $P,
            'term' => $n,
            'frequency' => $freq,
            'method' => $method,
            'annual_rate' => self::microToRate($annualMicro),
            'fees' => $fees,
            'total_fees' => $totalFees,
            'upfront_fees' => $upfront,
            'fee_collection' => $feeMode,
            'balance_basis' => $basis,
            'rental_rounding' => $unit,
            'savings_deduction' => $savings,
            'net_disbursed' => $net,
            'total_interest' => $totInt,
            'total_payable' => $totalPayable,
            'instalment' => $schedule[0]['total'],
            'first_due_date' => $schedule[0]['due_date'],
            'maturity_date' => end($schedule)['due_date'],
            // Cost of credit: based on the amount after upfront fees. The savings held back still belong to the customer.
            'effective_annual_rate' => self::effectiveRate($P - $upfront, $schedule, $ppy),
            'schedule' => $schedule,
        ];
    }

    /** P x annualMicro x n / den with overflow-safe, half-up rounding. */
    private static function flatInterest(int $P, int $annualMicro, int $n, int $den): int
    {
        $a = $P * $annualMicro;
        $q = intdiv($a, $den);
        $rem = $a % $den;
        return $q * $n + Money::divRound($rem * $n, $den);
    }

    private static function microToRate(int $micro): string
    {
        return intdiv($micro, 1000000) . '.' . str_pad((string)($micro % 1000000), 6, '0', STR_PAD_LEFT);
    }

    /** Due dates for each instalment. */
    public static function dueDates(string $start, int $n, string $freq, string $rule = 'one_period', ?int $dueDay = null, bool $bullet = false): array
    {
        $s = new \DateTimeImmutable($start);
        if ($bullet) {
            return [self::addPeriods($s, $n, $freq, (int)$s->format('d'))->format('Y-m-d')];
        }
        if ($freq === 'monthly') {
            if ($rule === 'fixed_day' && $dueDay >= 1 && $dueDay <= 31) {
                // First due date: the chosen day in the next month (at least ~2 weeks away).
                $first = self::addMonthsClamp($s->modify('first day of this month'), 1, $dueDay);
                if ((int)$s->diff($first)->format('%a') < 15) {
                    $first = self::addMonthsClamp($s->modify('first day of this month'), 2, $dueDay);
                }
                $anchorDay = $dueDay;
                $anchor = $first;
                $out = [];
                for ($k = 0; $k < $n; $k++) {
                    $out[] = self::addMonthsClamp($anchor->modify('first day of this month'), $k, $anchorDay)->format('Y-m-d');
                }
                return $out;
            }
            $anchorDay = (int)$s->format('d');
            $out = [];
            for ($k = 1; $k <= $n; $k++) {
                $out[] = self::addMonthsClamp($s->modify('first day of this month'), $k, $anchorDay)->format('Y-m-d');
            }
            return $out;
        }
        $out = [];
        for ($k = 1; $k <= $n; $k++) {
            $out[] = self::addPeriods($s, $k, $freq, (int)$s->format('d'))->format('Y-m-d');
        }
        return $out;
    }

    private static function addPeriods(\DateTimeImmutable $s, int $k, string $freq, int $anchorDay): \DateTimeImmutable
    {
        return match ($freq) {
            'daily' => $s->modify("+$k days"),
            'weekly' => $s->modify('+' . (7 * $k) . ' days'),
            'fortnightly' => $s->modify('+' . (14 * $k) . ' days'),
            'monthly' => self::addMonthsClamp($s->modify('first day of this month'), $k, $anchorDay),
        };
    }

    /** $firstOfMonth + $k months, on $day clamped to the last day of that month. */
    private static function addMonthsClamp(\DateTimeImmutable $firstOfMonth, int $k, int $day): \DateTimeImmutable
    {
        $m = $firstOfMonth->modify("+$k months");
        $last = (int)$m->format('t');
        return $m->setDate((int)$m->format('Y'), (int)$m->format('m'), min($day, $last));
    }

    /** Effective annual rate (IRR based), for disclosure only. Returns a percentage string. */
    private static function effectiveRate(int $net, array $schedule, int $ppy): string
    {
        if ($net <= 0) {
            return '0.00';
        }
        $flows = array_map(fn($r) => $r['total'] / 100, $schedule);
        $pv = fn(float $r) => array_sum(array_map(fn($cf, $k) => $cf / (1 + $r) ** ($k + 1), $flows, array_keys($flows)));
        $lo = 0.0;
        $hi = 1.0;
        $target = $net / 100;
        if ($pv(0.0) <= $target) {
            return '0.00';
        }
        while ($pv($hi) > $target && $hi < 100) {
            $hi *= 2;
        }
        for ($i = 0; $i < 100; $i++) {
            $mid = ($lo + $hi) / 2;
            if ($pv($mid) > $target) {
                $lo = $mid;
            } else {
                $hi = $mid;
            }
        }
        if (count($schedule) === 1) {
            return number_format($lo * 100, 2, '.', ''); // per-term rate for bullet
        }
        return number_format($lo * $ppy * 100, 2, '.', '');
    }

    /** Convert a calculated schedule (cents) to DECIMAL strings for display/storage. */
    public static function toStrings(array $calc): array
    {
        foreach (['principal', 'total_fees', 'upfront_fees', 'savings_deduction', 'net_disbursed', 'total_interest', 'total_payable', 'instalment'] as $k) {
            $calc[$k] = Money::fromCents($calc[$k]);
        }
        foreach ($calc['fees'] as $k => $v) {
            $calc['fees'][$k] = Money::fromCents($v);
        }
        foreach ($calc['schedule'] as &$r) {
            foreach (['principal', 'interest', 'fee', 'total', 'balance'] as $k) {
                $r[$k] = Money::fromCents($r[$k]);
            }
        }
        return $calc;
    }
}
