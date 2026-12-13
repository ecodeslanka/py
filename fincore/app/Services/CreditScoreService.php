<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\DB;

/**
 * Internal customer credit score (0-100) built only from the customer's own history with
 * this company: on-time instalments, late instalments, days overdue today, finished loans,
 * written-off loans, broken promises to pay and blacklisting.
 *
 * Grade  Score   Risk band
 *   A    80-100  Very low risk
 *   B    65-79   Low risk
 *   C    50-64   Medium risk
 *   D    35-49   High risk
 *   E    0-34    Very high risk
 * A customer with no repayment history yet scores 50 (grade C, "No history").
 */
final class CreditScoreService
{
    public const GRADES = [
        'A' => [80, 'Very low risk', 'success'],
        'B' => [65, 'Low risk', 'primary'],
        'C' => [50, 'Medium risk', 'warning'],
        'D' => [35, 'High risk', 'orange'],
        'E' => [0, 'Very high risk', 'danger'],
    ];

    public static function grade(int $score): string
    {
        foreach (self::GRADES as $g => [$min]) {
            if ($score >= $min) {
                return $g;
            }
        }
        return 'E';
    }

    public static function forCustomer(int $customerId): array
    {
        $tid = (int)DB::value('SELECT tenant_id FROM customers WHERE id = ?', [$customerId]);
        return self::forCustomers($tid, [$customerId])[$customerId] ?? self::compute([]);
    }

    /**
     * Scores for many customers at once (all customers of the company when $ids is null).
     * Returns [customer_id => result].
     */
    public static function forCustomers(int $tenantId, ?array $ids = null): array
    {
        $ids = $ids === null ? null : array_values(array_unique(array_map('intval', $ids)));
        if ($ids === []) {
            return [];
        }
        $in = $ids === null ? '' : ' AND c.id IN ' . DB::in($ids);
        $p = $ids === null ? [$tenantId] : array_merge([$tenantId], $ids);

        $data = [];
        foreach (DB::all("SELECT c.id, c.status FROM customers c WHERE c.tenant_id = ? AND c.deleted_at IS NULL$in", $p) as $r) {
            $data[(int)$r['id']] = ['blacklisted' => $r['status'] === 'blacklisted'];
        }
        // Instalments that have fallen due (up to settlement for settled loans).
        foreach (DB::all("SELECT l.customer_id cid, COUNT(*) due_n,
                SUM(s.status IN ('paid','waived') AND COALESCE(s.paid_on, s.due_date) <= DATE_ADD(s.due_date, INTERVAL v.grace_days DAY)) ontime,
                SUM((s.status IN ('paid','waived') AND DATEDIFF(COALESCE(s.paid_on, s.due_date), s.due_date) > 30)
                    OR (s.status NOT IN ('paid','waived') AND DATEDIFF(CURDATE(), s.due_date) > 30)) late30
            FROM loan_schedules s JOIN loan_schedule_versions sv ON sv.id = s.version_id AND sv.is_current = 1
            JOIN loans l ON l.id = s.loan_id JOIN loan_product_versions v ON v.id = l.product_version_id JOIN customers c ON c.id = l.customer_id
            WHERE c.tenant_id = ?$in AND s.due_date <= LEAST(CURDATE(), COALESCE(l.settled_on, CURDATE()))
            GROUP BY l.customer_id", $p) as $r) {
            $data[(int)$r['cid']] = ($data[(int)$r['cid']] ?? []) + ['due_n' => (int)$r['due_n'], 'ontime' => (int)$r['ontime'], 'late30' => (int)$r['late30']];
        }
        foreach (DB::all("SELECT l.customer_id cid, COUNT(*) loans,
                SUM(l.status = 'active') active, SUM(l.status IN ('settled','closed')) finished, SUM(l.status = 'written_off') written_off,
                MAX(CASE WHEN l.status = 'active' THEN l.days_overdue ELSE 0 END) dpd, SUM(CASE WHEN l.status = 'active' THEN l.arrears_amount ELSE 0 END) arrears
            FROM loans l JOIN customers c ON c.id = l.customer_id WHERE c.tenant_id = ?$in GROUP BY l.customer_id", $p) as $r) {
            $data[(int)$r['cid']] = ($data[(int)$r['cid']] ?? []) + ['loans' => (int)$r['loans'], 'active' => (int)$r['active'], 'finished' => (int)$r['finished'],
                'written_off' => (int)$r['written_off'], 'dpd' => (int)$r['dpd'], 'arrears' => $r['arrears']];
        }
        foreach (DB::all("SELECT l.customer_id cid, SUM(ra.ptp_status = 'broken') broken, SUM(ra.ptp_status = 'kept') kept
            FROM recovery_actions ra JOIN loans l ON l.id = ra.loan_id JOIN customers c ON c.id = l.customer_id
            WHERE c.tenant_id = ?$in GROUP BY l.customer_id", $p) as $r) {
            $data[(int)$r['cid']] = ($data[(int)$r['cid']] ?? []) + ['broken' => (int)$r['broken'], 'kept' => (int)$r['kept']];
        }
        $out = [];
        foreach ($data as $cid => $d) {
            $out[$cid] = self::compute($d);
        }
        return $out;
    }

    /** Score one customer's facts. Returns score, grade, band, colour, no_history and the factors with their points. */
    public static function compute(array $d): array
    {
        $d += ['blacklisted' => false, 'due_n' => 0, 'ontime' => 0, 'late30' => 0, 'loans' => 0, 'active' => 0, 'finished' => 0, 'written_off' => 0, 'dpd' => 0, 'arrears' => '0', 'broken' => 0, 'kept' => 0];
        $f = [];
        $score = 50;
        $f[] = ['Starting score', '', 50];
        $onPct = $d['due_n'] ? round($d['ontime'] * 100 / $d['due_n']) : null;
        if ($d['due_n']) {
            // Full weight after 12 instalments; fewer instalments count for less.
            $w = min(1, $d['due_n'] / 12);
            $pts = (int)round((40 * $d['ontime'] / $d['due_n'] - 10) * $w);
            $f[] = ['Instalments paid on time', $d['ontime'] . ' of ' . $d['due_n'] . " ($onPct%)", $pts];
            $score += $pts;
        }
        if ($d['late30']) {
            $pts = -min(15, 3 * $d['late30']);
            $f[] = ['Instalments paid or still unpaid more than 30 days late', (string)$d['late30'], $pts];
            $score += $pts;
        }
        if ($d['active']) {
            $dpd = $d['dpd'];
            $pts = $dpd <= 0 ? 10 : ($dpd <= 7 ? 0 : ($dpd <= 30 ? -10 : ($dpd <= 60 ? -20 : ($dpd <= 90 ? -30 : -40))));
            $f[] = ['Days overdue today', (string)$dpd, $pts];
            $score += $pts;
        }
        if ($d['finished']) {
            $pts = min(12, 4 * $d['finished']);
            $f[] = ['Loans fully repaid', (string)$d['finished'], $pts];
            $score += $pts;
        }
        if ($d['written_off']) {
            $pts = -min(50, 30 * $d['written_off']);
            $f[] = ['Loans written off', (string)$d['written_off'], $pts];
            $score += $pts;
        }
        if ($d['broken']) {
            $pts = -min(20, 5 * $d['broken']);
            $f[] = ['Promises to pay broken', (string)$d['broken'], $pts];
            $score += $pts;
        }
        $score = max(0, min(100, $score));
        if ($d['blacklisted']) {
            $f[] = ['Customer is blacklisted', '', min(0, 10 - $score)];
            $score = min($score, 10);
        }
        $g = self::grade($score);
        $noHistory = !$d['due_n'] && !$d['written_off'] && !$d['blacklisted'];
        return ['score' => $score, 'grade' => $g, 'band' => $noHistory ? 'No history' : self::GRADES[$g][1], 'risk' => self::GRADES[$g][1], 'colour' => self::GRADES[$g][2],
            'no_history' => $noHistory, 'ontime_pct' => $onPct, 'factors' => $f, 'facts' => $d];
    }
}
