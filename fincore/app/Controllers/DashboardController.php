<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\DB;
use App\Core\Money;

final class DashboardController extends Controller
{
    public function index(): void
    {
        Auth::require('dashboard.view');
        $tid = $this->tid();
        $from = (string)get('from', date('Y-m-01'));
        $to = (string)get('to', today());
        $branch = get_int('branch');
        if ($branch && !Auth::canAccessBranch($branch)) {
            $branch = 0;
        }
        [$bw, $bp] = Auth::branchScope('x.branch_id');
        $bf = function (string $alias) use ($branch, $bw, $bp) {
            $w = str_replace('x.', $alias . '.', $bw);
            $p = $bp;
            if ($branch) {
                $w .= " AND $alias.branch_id = ?";
                $p[] = $branch;
            }
            return [$w, $p];
        };
        $today = today();

        [$w, $p] = $bf('c');
        $k['customers'] = (int)DB::value("SELECT COUNT(*) FROM customers c WHERE c.tenant_id = ? AND c.deleted_at IS NULL AND $w", array_merge([$tid], $p));
        $k['new_customers'] = (int)DB::value("SELECT COUNT(*) FROM customers c WHERE c.tenant_id = ? AND c.deleted_at IS NULL AND DATE(c.created_at) BETWEEN ? AND ? AND $w", array_merge([$tid, $from, $to], $p));

        [$w, $p] = $bf('l');
        $k['active_loans'] = (int)DB::value("SELECT COUNT(*) FROM loans l WHERE l.tenant_id = ? AND l.status = 'active' AND $w", array_merge([$tid], $p));
        $dis = DB::row("SELECT COALESCE(SUM(CASE WHEN l.disbursed_on = ? THEN l.principal END),0) d_today,
                COALESCE(SUM(CASE WHEN l.disbursed_on >= ? THEN l.principal END),0) d_month,
                COALESCE(SUM(CASE WHEN l.disbursed_on BETWEEN ? AND ? THEN l.principal END),0) d_period
                FROM loans l WHERE l.tenant_id = ? AND $w", array_merge([$today, date('Y-m-01'), $from, $to, $tid], $p));
        [$wa, $pa] = $bf('a');
        $k['pending'] = (int)DB::value("SELECT COUNT(*) FROM loan_applications a WHERE a.tenant_id = ? AND a.status = 'submitted' AND $wa", array_merge([$tid], $pa));

        $cur = "FROM loan_schedules s JOIN loan_schedule_versions v ON v.id = s.version_id AND v.is_current = 1 JOIN loans l ON l.id = s.loan_id WHERE l.tenant_id = ? AND l.status = 'active' AND $w";
        $port = DB::row("SELECT COALESCE(SUM(s.principal_due - s.principal_paid),0) prin,
                COALESCE(SUM(s.principal_due + s.interest_due + s.fee_due + s.penalty_due - s.principal_paid - s.interest_paid - s.fee_paid - s.penalty_paid - s.interest_waived),0) recv,
                COALESCE(SUM(CASE WHEN s.due_date = ? THEN s.principal_due + s.interest_due + s.fee_due END),0) due_today,
                COALESCE(SUM(CASE WHEN s.due_date = ? THEN s.principal_paid + s.interest_paid + s.fee_paid END),0) due_today_paid,
                COALESCE(SUM(CASE WHEN s.due_date < ? THEN s.principal_due + s.interest_due + s.fee_due + s.penalty_due - s.principal_paid - s.interest_paid - s.fee_paid - s.penalty_paid - s.interest_waived END),0) arrears,
                COUNT(DISTINCT CASE WHEN s.due_date < ? AND s.status <> 'paid' THEN s.loan_id END) overdue_loans,
                COUNT(CASE WHEN s.due_date < ? AND s.status <> 'paid' THEN 1 END) overdue_inst
                $cur", array_merge([$today, $today, $today, $today, $today, $tid], $p));

        [$wt, $pt] = $bf('t');
        $inc = DB::row("SELECT COALESCE(SUM(t.interest),0) i, COALESCE(SUM(t.fee + t.charge),0) f, COALESCE(SUM(t.penalty),0) pn
                FROM loan_transactions t WHERE t.tenant_id = ? AND t.txn_type IN ('repayment','settlement','reversal','recovery') AND t.txn_date BETWEEN ? AND ? AND $wt", array_merge([$tid, $from, $to], $pt));
        $upfront = DB::value("SELECT COALESCE(SUM(t.fee),0) FROM loan_transactions t WHERE t.tenant_id = ? AND t.txn_type = 'disbursement' AND t.txn_date BETWEEN ? AND ? AND $wt", array_merge([$tid, $from, $to], $pt));
        $collectedToday = DB::value("SELECT COALESCE(SUM(t.amount),0) FROM loan_transactions t WHERE t.tenant_id = ? AND t.txn_type IN ('repayment','settlement','recovery','reversal') AND t.txn_date = ? AND $wt", array_merge([$tid, $today], $pt));
        [$we, $pe] = $bf('e');
        $expenses = DB::value("SELECT COALESCE(SUM(e.amount),0) FROM expenses e WHERE e.tenant_id = ? AND e.expense_date BETWEEN ? AND ? AND $we", array_merge([$tid, $from, $to], $pe));

        // Charts
        $trend = DB::all("SELECT t.txn_date d, SUM(t.amount) amt FROM loan_transactions t WHERE t.tenant_id = ? AND t.txn_type IN ('repayment','settlement','recovery','reversal') AND t.txn_date > DATE_SUB(CURDATE(), INTERVAL 30 DAY) AND $wt GROUP BY t.txn_date ORDER BY t.txn_date", array_merge([$tid], $pt));
        $disTrend = DB::all("SELECT DATE_FORMAT(l.disbursed_on, '%Y-%m') m, SUM(l.principal) amt, COUNT(*) n FROM loans l WHERE l.tenant_id = ? AND l.disbursed_on >= DATE_SUB(DATE_FORMAT(CURDATE(), '%Y-%m-01'), INTERVAL 5 MONTH) AND $w GROUP BY m ORDER BY m", array_merge([$tid], $p));
        $quality = DB::all("SELECT bucket, SUM(prin) prin, COUNT(*) n FROM (
                SELECT l.id, SUM(s.principal_due - s.principal_paid) prin,
                  CASE WHEN MIN(CASE WHEN s.due_date < CURDATE() AND s.status <> 'paid' THEN s.due_date END) IS NULL THEN '0 Current'
                       WHEN DATEDIFF(CURDATE(), MIN(CASE WHEN s.due_date < CURDATE() AND s.status <> 'paid' THEN s.due_date END)) <= 30 THEN '1 1-30 days'
                       WHEN DATEDIFF(CURDATE(), MIN(CASE WHEN s.due_date < CURDATE() AND s.status <> 'paid' THEN s.due_date END)) <= 60 THEN '2 31-60 days'
                       WHEN DATEDIFF(CURDATE(), MIN(CASE WHEN s.due_date < CURDATE() AND s.status <> 'paid' THEN s.due_date END)) <= 90 THEN '3 61-90 days'
                       ELSE '4 90+ days' END bucket
                $cur GROUP BY l.id) q GROUP BY bucket ORDER BY bucket", array_merge([$tid], $p));

        $branchPerf = DB::all("SELECT b.name,
                (SELECT COUNT(*) FROM loans l2 WHERE l2.branch_id = b.id AND l2.status = 'active') active,
                (SELECT COALESCE(SUM(l3.principal),0) FROM loans l3 WHERE l3.branch_id = b.id AND l3.disbursed_on BETWEEN ? AND ?) disbursed,
                (SELECT COALESCE(SUM(t.amount),0) FROM loan_transactions t WHERE t.branch_id = b.id AND t.txn_type IN ('repayment','settlement','recovery','reversal') AND t.txn_date BETWEEN ? AND ?) collected,
                (SELECT COALESCE(SUM(l4.arrears_amount),0) FROM loans l4 WHERE l4.branch_id = b.id AND l4.status = 'active') arrears
            FROM branches b WHERE b.tenant_id = ? AND " . str_replace('x.branch_id', 'b.id', $bw) . ($branch ? ' AND b.id = ?' : '') . ' ORDER BY b.name',
            array_merge([$from, $to, $from, $to, $tid], $bp, $branch ? [$branch] : []));
        $officerPerf = DB::all("SELECT u.full_name, COUNT(DISTINCT CASE WHEN l.status='active' THEN l.id END) active,
                COALESCE(SUM(CASE WHEN l.disbursed_on BETWEEN ? AND ? THEN l.principal END),0) disbursed,
                COALESCE(SUM(CASE WHEN l.status='active' THEN l.arrears_amount END),0) arrears,
                (SELECT COALESCE(SUM(t.amount),0) FROM loan_transactions t WHERE t.received_by = u.id AND t.txn_type IN ('repayment','settlement','recovery') AND t.txn_date BETWEEN ? AND ?) collected
            FROM users u JOIN loans l ON l.officer_id = u.id WHERE u.tenant_id = ? AND $w GROUP BY u.id ORDER BY disbursed DESC LIMIT 10",
            array_merge([$from, $to, $from, $to, $tid], $p));

        // Alerts
        $alerts = [];
        if ($k['pending'] && Auth::can('applications.approve')) {
            $alerts[] = ['warning', "{$k['pending']} loan application(s) awaiting approval.", url('applications', ['status' => 'pending'])];
        }
        $rev = (int)DB::value("SELECT COUNT(*) FROM reversal_requests WHERE tenant_id = ? AND status = 'pending'", [$tid]);
        if ($rev && Auth::can('payments.approve_reversal')) {
            $alerts[] = ['danger', "$rev payment reversal request(s) need approval.", url('reversals')];
        }
        $sync = (int)DB::value("SELECT COUNT(*) FROM collection_sync_logs WHERE tenant_id = ? AND status = 'failed'", [$tid]);
        if ($sync && Auth::can('collections.reconcile')) {
            $alerts[] = ['danger', "$sync offline collection(s) failed to sync.", url('collections/sync_log')];
        }
        $fu = (int)DB::value("SELECT COUNT(*) FROM recovery_cases WHERE tenant_id = ? AND status <> 'closed' AND next_followup <= CURDATE()", [$tid]);
        if ($fu && Auth::can('recovery.view')) {
            $alerts[] = ['warning', "$fu recovery follow-up(s) due or overdue.", url('recovery', ['tab' => 'cases'])];
        }
        $broken = (int)DB::value("SELECT COUNT(*) FROM recovery_actions WHERE tenant_id = ? AND ptp_status = 'pending' AND ptp_date < CURDATE()", [$tid]);
        if ($broken && Auth::can('recovery.view')) {
            $alerts[] = ['danger', "$broken promise(s) to pay have passed their date.", url('recovery', ['tab' => 'ptp'])];
        }
        $t = Auth::user()['tenant'];
        if ($t['subscription_end'] && $t['subscription_end'] <= date('Y-m-d', strtotime('+7 days'))) {
            $alerts[] = ['info', 'Subscription ' . ($t['status'] === 'trial' ? 'trial ' : '') . 'ends on ' . $t['subscription_end'] . '.', url('billing')];
        }
        foreach (DB::all('SELECT title, body FROM announcements WHERE active = 1 ORDER BY id DESC LIMIT 3') as $a) {
            $alerts[] = ['primary', $a['title'] . ': ' . $a['body'], null];
        }

        $this->render('dashboard', [
            'title' => t('menu.dashboard'), 'branchOptions' => $this->branchOptions(), 'from' => $from, 'to' => $to, 'branch' => $branch, 'k' => $k, 'dis' => $dis, 'port' => $port,
            'inc' => $inc, 'upfront' => $upfront, 'collectedToday' => $collectedToday, 'expenses' => $expenses, 'trend' => $trend,
            'disTrend' => $disTrend, 'quality' => $quality, 'branchPerf' => $branchPerf, 'officerPerf' => $officerPerf, 'alerts' => $alerts,
            'rate' => Money::toCents($port['due_today']) > 0 ? round(Money::toCents($port['due_today_paid']) * 100 / Money::toCents($port['due_today']), 1) : null,
        ]);
    }
}
