<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\DB;
use App\Core\Money;
use App\Services\CreditScoreService;

/**
 * Operational & financial reports. Every report is branch-scoped, filterable and
 * exportable to CSV (export requires reports.export and is audited).
 */
final class ReportController extends Controller
{
    /** key => [title, group, description, filters] */
    public const REPORTS = [
        'customers'     => ['Customer register', 'Customers', 'All customers with status, branch and active loan count', ['branch', 'date']],
        'pipeline'      => ['Application pipeline', 'Lending', 'Applications by status, product and officer', ['branch', 'officer', 'date']],
        'disbursements' => ['Disbursements', 'Lending', 'Loans disbursed in a period', ['branch', 'officer', 'date']],
        'outstanding'   => ['Loan portfolio / outstanding', 'Lending', 'Active loans with principal, interest and total outstanding', ['branch', 'officer']],
        'portfolio'     => ['Portfolio quality (PAR)', 'Lending', 'Portfolio at risk by branch and product', ['branch']],
        'collections'   => ['Collections', 'Collections', 'Receipts in a period with component allocation', ['branch', 'officer', 'date']],
        'daily'         => ['Daily collection summary', 'Collections', 'Collections per day and collector', ['branch', 'date']],
        'expected'      => ['Expected vs collected', 'Collections', 'Instalments falling due in the period and amounts recovered against them', ['branch', 'officer', 'date']],
        'arrears'       => ['Arrears', 'Recovery', 'Overdue loans with days past due and amount', ['branch', 'officer']],
        'recovery'      => ['Recovery activity', 'Recovery', 'Follow-ups, promises to pay and their outcome', ['branch', 'date']],
        'reversals'     => ['Reversals & write-offs', 'Control', 'Reversed receipts and written-off loans', ['branch', 'date']],
        'income'        => ['Income', 'Finance', 'Interest, fee, penalty and other income by month', ['branch', 'date']],
        'centers'       => ['Center portfolio', 'Centers', 'Members, loans, outstanding, arrears and collections per center', ['branch', 'officer', 'date']],
        'center_batches' => ['Center collection batches', 'Centers', 'Center (group) collections posted by cashiers and the field app', ['branch', 'date']],
        'officers'      => ['Officer performance', 'Control', 'Disbursements, collections and arrears by officer', ['branch', 'date']],
        'credit_score'  => ['Customer credit score', 'Credit risk', 'Score (0-100), grade and risk band of every borrower, from their repayment history', ['branch', 'officer']],
        'credit_risk'   => ['Credit risk by band', 'Credit risk', 'Customers, outstanding and arrears in each risk band (A very low to E very high)', ['branch', 'officer']],
        'risk_watch'    => ['High-risk watch list', 'Credit risk', 'Borrowers with running loans in the high and very high risk bands (D and E)', ['branch', 'officer']],
        'topups'        => ['Top-up loans', 'Lending', 'Top-up loans paid out in a period, the loan each one settled and the cash paid', ['branch', 'officer', 'date']],
        'savings_balances' => ['Savings balances', 'Savings', 'Every savings account with money paid in, withdrawn and the balance on the end date', ['branch', 'officer', 'date']],
        'savings_txns'  => ['Savings transactions', 'Savings', 'Deposits, withdrawals and compulsory savings from loans in a period, with receipt numbers', ['branch', 'officer', 'date']],
    ];

    /** Reports that only show when the company has the savings module. */
    private const SAVINGS_REPORTS = ['savings_balances', 'savings_txns'];

    public static function visibleReports(?int $tid): array
    {
        return \App\Services\SavingsService::enabled($tid) ? self::REPORTS : array_diff_key(self::REPORTS, array_flip(self::SAVINGS_REPORTS));
    }

    public function index(): void
    {
        Auth::require('reports.view');
        $this->render('reports/index', ['title' => t('menu.reports'), 'reports' => self::visibleReports($this->tid())]);
    }

    public function show(): void
    {
        Auth::require('reports.view');
        $type = (string)get('type');
        if (!isset(self::visibleReports($this->tid())[$type])) {
            redirect('reports');
        }
        $tid = $this->tid();
        $from = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)get('from')) ? get('from') : date('Y-m-01');
        $to = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)get('to')) ? get('to') : today();
        $branch = get_int('branch');
        if ($branch && !Auth::canAccessBranch($branch)) {
            $branch = 0;
        }
        $officer = get_int('officer');
        $f = compact('tid', 'from', 'to', 'branch', 'officer');
        [$headers, $rows, $numeric, $totals] = $this->{'r_' . $type}($f);
        if (get('export') === 'csv') {
            $this->csv('report_' . $type, $headers, $rows);
        }
        $this->render('reports/view', ['title' => self::REPORTS[$type][0], 'type' => $type, 'meta' => self::REPORTS[$type], 'headers' => $headers, 'rows' => $rows, 'numeric' => $numeric, 'totals' => $totals,
            'from' => $from, 'to' => $to, 'branches' => $this->branchOptions(), 'officers' => $this->officers()]);
    }

    // ------------------------------------------------------------------ helpers
    /** Branch scope + optional branch/officer filters on a loan alias. */
    private function scope(array $f, string $branchCol, ?string $officerCol = null): array
    {
        [$w, $p] = Auth::branchScope($branchCol);
        if ($f['branch']) {
            $w .= " AND $branchCol = ?";
            $p[] = $f['branch'];
        }
        if ($officerCol && $f['officer']) {
            $w .= " AND $officerCol = ?";
            $p[] = $f['officer'];
        }
        return [$w, $p];
    }

    private static function totals(array $rows, array $cols): array
    {
        $t = [];
        foreach ($cols as $c) {
            $t[$c] = Money::fromCents(array_sum(array_map(fn($r) => Money::toCents($r[$c] ?? 0), $rows)));
        }
        return $t;
    }

    // ------------------------------------------------------------------ reports
    private function r_customers(array $f): array
    {
        [$w, $p] = $this->scope($f, 'c.branch_id', 'c.officer_id');
        $rows = DB::all("SELECT c.customer_no, c.full_name, c.nic, c.mobile, c.district, b.name branch, u.full_name officer, c.status, DATE(c.created_at) registered,
                (SELECT COUNT(*) FROM loans l WHERE l.customer_id = c.id AND l.status = 'active') active_loans
            FROM customers c JOIN branches b ON b.id = c.branch_id LEFT JOIN users u ON u.id = c.officer_id
            WHERE c.tenant_id = ? AND c.deleted_at IS NULL AND DATE(c.created_at) <= ? AND $w ORDER BY c.customer_no", array_merge([$f['tid'], $f['to']], $p));
        return [['Customer no', 'Name', 'NIC', 'Mobile', 'District', 'Branch', 'Officer', 'Status', 'Registered', 'Active loans'], $rows, [], []];
    }

    private function r_pipeline(array $f): array
    {
        [$w, $p] = $this->scope($f, 'a.branch_id', 'a.created_by');
        $rows = DB::all("SELECT a.application_no, DATE(a.created_at) created, c.full_name, pr.name product, b.name branch, u.full_name officer, a.requested_amount, a.approved_amount, a.requested_term, a.frequency, a.status
            FROM loan_applications a JOIN customers c ON c.id = a.customer_id JOIN loan_product_versions v ON v.id = a.product_version_id JOIN loan_products pr ON pr.id = v.product_id
            JOIN branches b ON b.id = a.branch_id LEFT JOIN users u ON u.id = a.created_by
            WHERE a.tenant_id = ? AND DATE(a.created_at) BETWEEN ? AND ? AND $w ORDER BY a.id DESC", array_merge([$f['tid'], $f['from'], $f['to']], $p));
        return [['Application', 'Created', 'Customer', 'Product', 'Branch', 'Created by', 'Requested', 'Approved', 'Term', 'Frequency', 'Status'], $rows, ['requested_amount', 'approved_amount'], self::totals($rows, ['requested_amount', 'approved_amount'])];
    }

    private function r_disbursements(array $f): array
    {
        [$w, $p] = $this->scope($f, 'l.branch_id', 'l.officer_id');
        $rows = DB::all("SELECT l.disbursed_on, l.loan_no, c.full_name, pr.name product, b.name branch, u.full_name officer, l.principal, l.upfront_fees, l.net_disbursed, l.total_interest, l.disbursement_method
            FROM loans l JOIN customers c ON c.id = l.customer_id JOIN loan_product_versions v ON v.id = l.product_version_id JOIN loan_products pr ON pr.id = v.product_id
            JOIN branches b ON b.id = l.branch_id LEFT JOIN users u ON u.id = l.officer_id
            WHERE l.tenant_id = ? AND l.disbursed_on BETWEEN ? AND ? AND $w ORDER BY l.disbursed_on, l.id", array_merge([$f['tid'], $f['from'], $f['to']], $p));
        $n = ['principal', 'upfront_fees', 'net_disbursed', 'total_interest'];
        return [['Date', 'Loan', 'Customer', 'Product', 'Branch', 'Officer', 'Principal', 'Upfront fees', 'Net disbursed', 'Contract interest', 'Method'], $rows, $n, self::totals($rows, $n)];
    }

    private function outstandingSql(string $w): string
    {
        return "SELECT l.loan_no, c.full_name, pr.name product, b.name branch, u.full_name officer, l.disbursed_on, l.maturity_date, l.principal,
                SUM(s.principal_due - s.principal_paid) principal_os, SUM(s.interest_due - s.interest_paid - s.interest_waived) interest_os,
                SUM(s.fee_due - s.fee_paid) fee_os, SUM(s.penalty_due - s.penalty_paid) penalty_os,
                SUM(s.principal_due + s.interest_due + s.fee_due + s.penalty_due - s.principal_paid - s.interest_paid - s.fee_paid - s.penalty_paid - s.interest_waived) total_os,
                l.days_overdue, l.arrears_amount
            FROM loans l JOIN customers c ON c.id = l.customer_id JOIN loan_product_versions v ON v.id = l.product_version_id JOIN loan_products pr ON pr.id = v.product_id
            JOIN branches b ON b.id = l.branch_id LEFT JOIN users u ON u.id = l.officer_id
            JOIN loan_schedule_versions sv ON sv.loan_id = l.id AND sv.is_current = 1 JOIN loan_schedules s ON s.version_id = sv.id
            WHERE l.tenant_id = ? AND l.status = 'active' AND $w GROUP BY l.id";
    }

    private function r_outstanding(array $f): array
    {
        [$w, $p] = $this->scope($f, 'l.branch_id', 'l.officer_id');
        $rows = DB::all($this->outstandingSql($w) . ' ORDER BY b.name, l.loan_no', array_merge([$f['tid']], $p));
        $n = ['principal', 'principal_os', 'interest_os', 'fee_os', 'penalty_os', 'total_os', 'arrears_amount'];
        return [['Loan', 'Customer', 'Product', 'Branch', 'Officer', 'Disbursed', 'Maturity', 'Principal', 'Principal O/S', 'Interest O/S', 'Fees O/S', 'Penalty O/S', 'Total O/S', 'DPD', 'Arrears'], $rows, $n, self::totals($rows, $n)];
    }

    private function r_arrears(array $f): array
    {
        [$w, $p] = $this->scope($f, 'l.branch_id', 'l.officer_id');
        $rows = DB::all("SELECT l.loan_no, c.full_name, c.mobile, b.name branch, u.full_name officer, l.days_overdue,
                CASE WHEN l.days_overdue <= 30 THEN '1-30' WHEN l.days_overdue <= 60 THEN '31-60' WHEN l.days_overdue <= 90 THEN '61-90' ELSE '90+' END band,
                l.arrears_amount, (SELECT MAX(t.txn_date) FROM loan_transactions t WHERE t.loan_id = l.id AND t.txn_type IN ('repayment','settlement') AND t.is_reversed = 0) last_payment
            FROM loans l JOIN customers c ON c.id = l.customer_id JOIN branches b ON b.id = l.branch_id LEFT JOIN users u ON u.id = l.officer_id
            WHERE l.tenant_id = ? AND l.status = 'active' AND l.days_overdue > 0 AND $w ORDER BY l.days_overdue DESC", array_merge([$f['tid']], $p));
        return [['Loan', 'Customer', 'Mobile', 'Branch', 'Officer', 'DPD', 'Band', 'Arrears', 'Last payment'], $rows, ['arrears_amount'], self::totals($rows, ['arrears_amount'])];
    }

    private function r_portfolio(array $f): array
    {
        [$w, $p] = $this->scope($f, 'l.branch_id');
        $base = DB::all($this->outstandingSql($w), array_merge([$f['tid']], $p));
        $g = [];
        foreach ($base as $r) {
            $k = $r['branch'] . '|' . $r['product'];
            $g[$k] ??= ['branch' => $r['branch'], 'product' => $r['product'], 'loans' => 0, 'principal_os' => 0, 'par1' => 0, 'par30' => 0, 'par90' => 0];
            $po = Money::toCents($r['principal_os']);
            $g[$k]['loans']++;
            $g[$k]['principal_os'] += $po;
            $d = (int)$r['days_overdue'];
            if ($d > 0) {
                $g[$k]['par1'] += $po;
            }
            if ($d > 30) {
                $g[$k]['par30'] += $po;
            }
            if ($d > 90) {
                $g[$k]['par90'] += $po;
            }
        }
        $rows = [];
        foreach ($g as $r) {
            $pct = fn($v) => $r['principal_os'] ? number_format($v * 100 / $r['principal_os'], 2) . '%' : '0.00%';
            $rows[] = ['branch' => $r['branch'], 'product' => $r['product'], 'loans' => $r['loans'], 'principal_os' => Money::fromCents($r['principal_os']),
                'par1' => Money::fromCents($r['par1']), 'par1_pct' => $pct($r['par1']), 'par30' => Money::fromCents($r['par30']), 'par30_pct' => $pct($r['par30']), 'par90' => Money::fromCents($r['par90']), 'par90_pct' => $pct($r['par90'])];
        }
        $n = ['principal_os', 'par1', 'par30', 'par90'];
        return [['Branch', 'Product', 'Loans', 'Principal O/S', 'PAR>0', 'PAR>0 %', 'PAR>30', 'PAR>30 %', 'PAR>90', 'PAR>90 %'], $rows, $n, self::totals($rows, $n)];
    }

    private function r_collections(array $f): array
    {
        [$w, $p] = $this->scope($f, 't.branch_id', 't.received_by');
        $rows = DB::all("SELECT t.txn_date, t.txn_no, t.txn_type, l.loan_no, c.full_name, b.name branch, u.full_name collector, t.method, t.source, t.amount, t.principal, t.interest, t.fee, t.penalty, t.charge,
                CASE WHEN t.is_reversed = 1 THEN 'reversed' ELSE '' END flag
            FROM loan_transactions t JOIN loans l ON l.id = t.loan_id JOIN customers c ON c.id = l.customer_id JOIN branches b ON b.id = t.branch_id LEFT JOIN users u ON u.id = t.received_by
            WHERE t.tenant_id = ? AND t.txn_type IN ('repayment','settlement','recovery','reversal') AND t.txn_date BETWEEN ? AND ? AND $w ORDER BY t.txn_date, t.id", array_merge([$f['tid'], $f['from'], $f['to']], $p));
        $n = ['amount', 'principal', 'interest', 'fee', 'penalty', 'charge'];
        return [['Date', 'Receipt', 'Type', 'Loan', 'Customer', 'Branch', 'Collector', 'Method', 'Source', 'Amount', 'Principal', 'Interest', 'Fees', 'Penalty', 'Charge', 'Flag'], $rows, $n, self::totals($rows, $n)];
    }

    private function r_daily(array $f): array
    {
        [$w, $p] = $this->scope($f, 't.branch_id');
        $rows = DB::all("SELECT t.txn_date, b.name branch, u.full_name collector, COUNT(*) receipts,
                SUM(CASE WHEN t.method = 'cash' THEN t.amount ELSE 0 END) cash, SUM(CASE WHEN t.method <> 'cash' THEN t.amount ELSE 0 END) non_cash, SUM(t.amount) total
            FROM loan_transactions t JOIN branches b ON b.id = t.branch_id LEFT JOIN users u ON u.id = t.received_by
            WHERE t.tenant_id = ? AND t.txn_type IN ('repayment','settlement','recovery','reversal') AND t.txn_date BETWEEN ? AND ? AND $w
            GROUP BY t.txn_date, t.branch_id, t.received_by ORDER BY t.txn_date DESC, b.name", array_merge([$f['tid'], $f['from'], $f['to']], $p));
        $n = ['cash', 'non_cash', 'total'];
        return [['Date', 'Branch', 'Collector', 'Receipts', 'Cash', 'Non-cash', 'Total'], $rows, $n, self::totals($rows, $n)];
    }

    private function r_expected(array $f): array
    {
        [$w, $p] = $this->scope($f, 'l.branch_id', 'l.officer_id');
        $rows = DB::all("SELECT s.due_date, l.loan_no, c.full_name, b.name branch, u.full_name officer, s.inst_no,
                (s.principal_due + s.interest_due + s.fee_due) expected, (s.principal_paid + s.interest_paid + s.fee_paid) recovered,
                (s.principal_due + s.interest_due + s.fee_due - s.principal_paid - s.interest_paid - s.fee_paid - s.interest_waived) shortfall, s.status
            FROM loan_schedules s JOIN loan_schedule_versions sv ON sv.id = s.version_id AND sv.is_current = 1 JOIN loans l ON l.id = s.loan_id
            JOIN customers c ON c.id = l.customer_id JOIN branches b ON b.id = l.branch_id LEFT JOIN users u ON u.id = l.officer_id
            WHERE l.tenant_id = ? AND l.status IN ('active','settled') AND s.due_date BETWEEN ? AND ? AND $w ORDER BY s.due_date, l.loan_no", array_merge([$f['tid'], $f['from'], $f['to']], $p));
        $n = ['expected', 'recovered', 'shortfall'];
        return [['Due date', 'Loan', 'Customer', 'Branch', 'Officer', 'Inst #', 'Expected', 'Recovered', 'Shortfall', 'Status'], $rows, $n, self::totals($rows, $n)];
    }

    private function r_recovery(array $f): array
    {
        [$w, $p] = $this->scope($f, 'l.branch_id');
        $rows = DB::all("SELECT DATE(ra.created_at) d, l.loan_no, c.full_name, ra.action_type, ra.outcome, ra.ptp_date, ra.ptp_amount, ra.ptp_status, u.full_name by_name
            FROM recovery_actions ra JOIN loans l ON l.id = ra.loan_id JOIN customers c ON c.id = l.customer_id LEFT JOIN users u ON u.id = ra.user_id
            WHERE ra.tenant_id = ? AND DATE(ra.created_at) BETWEEN ? AND ? AND $w ORDER BY ra.id DESC", array_merge([$f['tid'], $f['from'], $f['to']], $p));
        return [['Date', 'Loan', 'Customer', 'Action', 'Outcome', 'PTP date', 'PTP amount', 'PTP status', 'By'], $rows, ['ptp_amount'], self::totals($rows, ['ptp_amount'])];
    }

    private function r_reversals(array $f): array
    {
        [$w, $p] = $this->scope($f, 't.branch_id');
        $rows = DB::all("SELECT t.txn_date, t.txn_no, t.txn_type, l.loan_no, c.full_name, t.amount, t.notes, u.full_name by_name
            FROM loan_transactions t JOIN loans l ON l.id = t.loan_id JOIN customers c ON c.id = l.customer_id LEFT JOIN users u ON u.id = t.received_by
            WHERE t.tenant_id = ? AND t.txn_type IN ('reversal','writeoff') AND t.txn_date BETWEEN ? AND ? AND $w ORDER BY t.txn_date", array_merge([$f['tid'], $f['from'], $f['to']], $p));
        return [['Date', 'Ref', 'Type', 'Loan', 'Customer', 'Amount', 'Notes', 'By'], $rows, ['amount'], self::totals($rows, ['amount'])];
    }

    private function r_income(array $f): array
    {
        $bw = $f['branch'] ? ' AND j.branch_id = ' . (int)$f['branch'] : '';
        $rows = DB::all("SELECT DATE_FORMAT(j.entry_date, '%Y-%m') month, a.code, a.name, SUM(l.credit - l.debit) amount
            FROM journal_lines l JOIN journal_entries j ON j.id = l.journal_id JOIN chart_of_accounts a ON a.id = l.account_id
            WHERE j.tenant_id = ? AND a.type = 'income' AND j.entry_date BETWEEN ? AND ? $bw GROUP BY month, a.id ORDER BY month, a.code", [$f['tid'], $f['from'], $f['to']]);
        return [['Month', 'Code', 'Account', 'Amount'], $rows, ['amount'], self::totals($rows, ['amount'])];
    }

    private function r_officers(array $f): array
    {
        $rows = DB::all("SELECT u.full_name officer,
                (SELECT COUNT(*) FROM loans l WHERE l.officer_id = u.id AND l.disbursed_on BETWEEN ? AND ?" . ($f['branch'] ? ' AND l.branch_id = ' . (int)$f['branch'] : '') . ") disbursed_count,
                (SELECT COALESCE(SUM(l.principal),0) FROM loans l WHERE l.officer_id = u.id AND l.disbursed_on BETWEEN ? AND ?" . ($f['branch'] ? ' AND l.branch_id = ' . (int)$f['branch'] : '') . ") disbursed_amount,
                (SELECT COALESCE(SUM(t.amount),0) FROM loan_transactions t WHERE t.received_by = u.id AND t.txn_type IN ('repayment','settlement','recovery','reversal') AND t.txn_date BETWEEN ? AND ?" . ($f['branch'] ? ' AND t.branch_id = ' . (int)$f['branch'] : '') . ") collected,
                (SELECT COUNT(*) FROM loans l WHERE l.officer_id = u.id AND l.status = 'active') active_loans,
                (SELECT COUNT(*) FROM loans l WHERE l.officer_id = u.id AND l.status = 'active' AND l.days_overdue > 0) overdue_loans,
                (SELECT COALESCE(SUM(l.arrears_amount),0) FROM loans l WHERE l.officer_id = u.id AND l.status = 'active') arrears
            FROM users u WHERE u.tenant_id = ? AND u.status = 'active' ORDER BY u.full_name", [$f['from'], $f['to'], $f['from'], $f['to'], $f['from'], $f['to'], $f['tid']]);
        $rows = array_values(array_filter($rows, fn($r) => $r['disbursed_count'] || (float)$r['collected'] || $r['active_loans']));
        $n = ['disbursed_amount', 'collected', 'arrears'];
        return [['Officer', 'Loans disbursed', 'Amount disbursed', 'Collected', 'Active loans', 'Overdue loans', 'Arrears'], $rows, $n, self::totals($rows, $n)];
    }

    private function r_centers(array $f): array
    {
        [$w, $p] = $this->scope($f, 'ce.branch_id', 'ce.officer_id');
        $rows = DB::all("SELECT ce.code, ce.name, b.name branch, u.full_name officer,
                (SELECT COUNT(*) FROM customer_groups g WHERE g.center_id = ce.id AND g.status = 'active') groups_n,
                (SELECT COUNT(*) FROM customers c WHERE c.center_id = ce.id AND c.deleted_at IS NULL AND c.status = 'active') members,
                (SELECT COUNT(*) FROM loans l JOIN customers c ON c.id = l.customer_id WHERE c.center_id = ce.id AND l.status = 'active') active_loans,
                (SELECT COALESCE(SUM(s.principal_due - s.principal_paid),0) FROM loan_schedules s JOIN loan_schedule_versions sv ON sv.id = s.version_id AND sv.is_current = 1
                   JOIN loans l ON l.id = s.loan_id JOIN customers c ON c.id = l.customer_id WHERE c.center_id = ce.id AND l.status = 'active') principal_outstanding,
                (SELECT COUNT(*) FROM loans l JOIN customers c ON c.id = l.customer_id WHERE c.center_id = ce.id AND l.status = 'active' AND l.days_overdue > 0) overdue_loans,
                (SELECT COALESCE(SUM(l.arrears_amount),0) FROM loans l JOIN customers c ON c.id = l.customer_id WHERE c.center_id = ce.id AND l.status = 'active') arrears,
                (SELECT COALESCE(SUM(t.amount),0) FROM loan_transactions t JOIN loans l ON l.id = t.loan_id JOIN customers c ON c.id = l.customer_id
                   WHERE c.center_id = ce.id AND t.txn_type IN ('repayment','settlement','recovery','reversal') AND t.txn_date BETWEEN ? AND ?) collected
            FROM centers ce JOIN branches b ON b.id = ce.branch_id LEFT JOIN users u ON u.id = ce.officer_id
            WHERE ce.tenant_id = ? AND $w ORDER BY b.name, ce.name", array_merge([$f['from'], $f['to'], $f['tid']], $p));
        $n = ['principal_outstanding', 'arrears', 'collected'];
        return [['Code', 'Center', 'Branch', 'Officer', 'Groups', 'Members', 'Active loans', 'Principal outstanding', 'Overdue loans', 'Arrears', 'Collected (period)'], $rows, $n, self::totals($rows, $n)];
    }

    private function r_center_batches(array $f): array
    {
        [$w, $p] = $this->scope($f, 'cc.branch_id');
        $rows = DB::all("SELECT cc.batch_no, cc.collection_date, ce.name center, u.full_name collected_by, cc.source, cc.items_count, cc.failed_count, cc.attendance, cc.total_amount
            FROM center_collections cc JOIN centers ce ON ce.id = cc.center_id LEFT JOIN users u ON u.id = cc.collected_by
            WHERE cc.tenant_id = ? AND cc.collection_date BETWEEN ? AND ? AND $w ORDER BY cc.collection_date DESC, cc.id DESC", array_merge([$f['tid'], $f['from'], $f['to']], $p));
        return [['Batch', 'Date', 'Center', 'Collected by', 'Source', 'Receipts', 'Not posted', 'Attendance', 'Total'], $rows, ['total_amount'], self::totals($rows, ['total_amount'])];
    }
    // ------------------------------------------------------------------ credit risk
    /** Borrowers (customers with at least one loan) in scope, with their running-loan totals and score. */
    private function borrowers(array $f): array
    {
        [$w, $p] = $this->scope($f, 'c.branch_id', 'c.officer_id');
        $rows = DB::all("SELECT c.id, c.customer_no, c.full_name, c.mobile, b.name branch, u.full_name officer,
                (SELECT COUNT(*) FROM loans l WHERE l.customer_id = c.id) loans,
                (SELECT COUNT(*) FROM loans l WHERE l.customer_id = c.id AND l.status = 'active') active_loans,
                (SELECT COALESCE(SUM(s.principal_due + s.interest_due + s.fee_due + s.penalty_due - s.principal_paid - s.interest_paid - s.fee_paid - s.penalty_paid - s.interest_waived), 0)
                   FROM loans l JOIN loan_schedule_versions sv ON sv.loan_id = l.id AND sv.is_current = 1 JOIN loan_schedules s ON s.version_id = sv.id
                   WHERE l.customer_id = c.id AND l.status = 'active') outstanding,
                (SELECT COALESCE(SUM(l.arrears_amount), 0) FROM loans l WHERE l.customer_id = c.id AND l.status = 'active') arrears,
                (SELECT MAX(t.txn_date) FROM loan_transactions t JOIN loans l ON l.id = t.loan_id WHERE l.customer_id = c.id AND t.txn_type IN ('repayment','settlement','recovery') AND t.is_reversed = 0) last_payment
            FROM customers c JOIN branches b ON b.id = c.branch_id LEFT JOIN users u ON u.id = c.officer_id
            WHERE c.tenant_id = ? AND c.deleted_at IS NULL AND EXISTS (SELECT 1 FROM loans l WHERE l.customer_id = c.id) AND $w", array_merge([$f['tid']], $p));
        $scores = CreditScoreService::forCustomers($f['tid'], array_column($rows, 'id'));
        foreach ($rows as &$r) {
            $r['cs'] = $scores[(int)$r['id']] ?? CreditScoreService::compute([]);
        }
        return $rows;
    }

    private function r_credit_score(array $f): array
    {
        $out = [];
        foreach ($this->borrowers($f) as $r) {
            $cs = $r['cs'];
            $out[] = ['customer_no' => $r['customer_no'], 'full_name' => $r['full_name'], 'mobile' => $r['mobile'], 'branch' => $r['branch'], 'officer' => $r['officer'],
                'loans' => $r['loans'], 'active_loans' => $r['active_loans'], 'outstanding' => $r['outstanding'], 'dpd' => $cs['facts']['dpd'],
                'ontime' => $cs['ontime_pct'] === null ? '—' : $cs['ontime_pct'] . '%', 'broken' => $cs['facts']['broken'], 'score' => $cs['score'], 'grade' => $cs['grade'], 'band' => $cs['band']];
        }
        usort($out, fn($a, $b) => [$b['score'], $a['customer_no']] <=> [$a['score'], $b['customer_no']]);
        return [['Customer no', 'Name', 'Mobile', 'Branch', 'Officer', 'Loans', 'Running', 'Outstanding', 'DPD', 'On time', 'Broken promises', 'Score', 'Grade', 'Risk band'], $out, ['outstanding'], self::totals($out, ['outstanding'])];
    }

    private function r_credit_risk(array $f): array
    {
        $bands = [];
        foreach (CreditScoreService::GRADES as $g => [$min, $label]) {
            $bands[$g] = ['grade' => $g, 'band' => $label, 'range' => $min . '-' . ($g === 'A' ? 100 : ($prev ?? 100) - 1), 'customers' => 0, 'running' => 0, 'active_loans' => 0, 'outstanding' => 0, 'arrears' => 0, 'in_arrears' => 0, 'share' => '', 'score_sum' => 0];
            $prev = $min;
        }
        $bands['N'] = ['grade' => '—', 'band' => 'No history yet', 'range' => '50', 'customers' => 0, 'running' => 0, 'active_loans' => 0, 'outstanding' => 0, 'arrears' => 0, 'in_arrears' => 0, 'share' => '', 'score_sum' => 0];
        $total = 0;
        foreach ($this->borrowers($f) as $r) {
            $k = $r['cs']['no_history'] ? 'N' : $r['cs']['grade'];
            $o = Money::toCents($r['outstanding']);
            $b = &$bands[$k];
            $b['customers']++;
            $b['running'] += (int)$r['active_loans'] > 0 ? 1 : 0;
            $b['active_loans'] += (int)$r['active_loans'];
            $b['outstanding'] += $o;
            $b['arrears'] += Money::toCents($r['arrears']);
            $b['in_arrears'] += Money::toCents($r['arrears']) > 0 ? $o : 0;
            $b['score_sum'] += $r['cs']['score'];
            unset($b);
            $total += $o;
        }
        $rows = [];
        foreach ($bands as $b) {
            $rows[] = ['grade' => $b['grade'], 'band' => $b['band'], 'range' => $b['range'], 'customers' => $b['customers'], 'running' => $b['running'], 'active_loans' => $b['active_loans'],
                'avg_score' => $b['customers'] ? (string)round($b['score_sum'] / $b['customers']) : '—',
                'outstanding' => Money::fromCents($b['outstanding']), 'share' => $total ? round($b['outstanding'] * 100 / $total, 1) . '%' : '0%',
                'arrears' => Money::fromCents($b['arrears']), 'in_arrears' => Money::fromCents($b['in_arrears']),
                'par' => $b['outstanding'] ? round($b['in_arrears'] * 100 / $b['outstanding'], 1) . '%' : '0%'];
        }
        $n = ['outstanding', 'arrears', 'in_arrears'];
        return [['Grade', 'Risk band', 'Score', 'Customers', 'With running loans', 'Running loans', 'Average score', 'Outstanding', '% of portfolio', 'Arrears', 'Outstanding of loans in arrears', '% at risk'], $rows, $n, self::totals($rows, $n)];
    }

    private function r_risk_watch(array $f): array
    {
        $out = [];
        foreach ($this->borrowers($f) as $r) {
            $cs = $r['cs'];
            if ((int)$r['active_loans'] === 0 || !in_array($cs['grade'], ['D', 'E'], true)) {
                continue;
            }
            $dpd = $cs['facts']['dpd'];
            $action = $cs['facts']['written_off'] ? 'Recovery / legal; no new loans'
                : ($dpd > 60 ? 'Visit with guarantor; recovery case' : ($dpd > 0 ? 'Call and visit; take a promise to pay' : 'Watch closely; no top-up or new loan'));
            $out[] = ['customer_no' => $r['customer_no'], 'full_name' => $r['full_name'], 'mobile' => $r['mobile'], 'branch' => $r['branch'], 'officer' => $r['officer'],
                'score' => $cs['score'], 'grade' => $cs['grade'], 'outstanding' => $r['outstanding'], 'arrears' => $r['arrears'], 'dpd' => $dpd,
                'broken' => $cs['facts']['broken'], 'last_payment' => $r['last_payment'], 'action' => $action];
        }
        usort($out, fn($a, $b) => [$a['score'], -$a['dpd']] <=> [$b['score'], -$b['dpd']]);
        $n = ['outstanding', 'arrears'];
        return [['Customer no', 'Name', 'Mobile', 'Branch', 'Officer', 'Score', 'Grade', 'Outstanding', 'Arrears', 'DPD', 'Broken promises', 'Last payment', 'Suggested action'], $out, $n, self::totals($out, $n)];
    }

    private function r_topups(array $f): array
    {
        [$w, $p] = $this->scope($f, 'l.branch_id', 'l.officer_id');
        $rows = DB::all("SELECT l.disbursed_on, l.loan_no, c.customer_no, c.full_name, o.loan_no old_loan, o.principal old_principal, b.name branch, u.full_name officer,
                l.principal, l.upfront_fees, l.topup_payoff, (l.net_disbursed - l.topup_payoff) cash_paid
            FROM loans l JOIN loans o ON o.id = l.topup_of_loan_id JOIN customers c ON c.id = l.customer_id JOIN branches b ON b.id = l.branch_id LEFT JOIN users u ON u.id = l.officer_id
            WHERE l.tenant_id = ? AND l.disbursed_on BETWEEN ? AND ? AND $w ORDER BY l.disbursed_on, l.id", array_merge([$f['tid'], $f['from'], $f['to']], $p));
        $n = ['old_principal', 'principal', 'upfront_fees', 'topup_payoff', 'cash_paid'];
        return [['Date', 'New loan', 'Customer no', 'Customer', 'Settled loan', 'Old principal', 'Branch', 'Officer', 'New principal', 'Upfront fees', 'Paid to settle old loan', 'Cash to customer'], $rows, $n, self::totals($rows, $n)];
    }

    private function r_savings_balances(array $f): array
    {
        [$w, $p] = $this->scope($f, 's.branch_id', 'c.officer_id');
        $rows = DB::all("SELECT s.account_no, c.customer_no, c.full_name, b.name branch, u.full_name officer, s.opened_on, s.status,
                COALESCE(SUM(CASE WHEN t.txn_type = 'deposit' AND t.is_reversed = 0 THEN t.amount END),0) deposits,
                COALESCE(SUM(CASE WHEN t.txn_type = 'loan_deduction' THEN t.amount END),0) from_loans,
                COALESCE(SUM(CASE WHEN t.txn_type = 'withdrawal' AND t.is_reversed = 0 THEN t.amount END),0) withdrawals,
                COALESCE(SUM(CASE WHEN t.txn_type IN ('deposit','loan_deduction') AND t.is_reversed = 0 THEN t.amount WHEN t.txn_type = 'withdrawal' AND t.is_reversed = 0 THEN -t.amount END),0) balance
            FROM savings_accounts s JOIN customers c ON c.id = s.customer_id JOIN branches b ON b.id = s.branch_id LEFT JOIN users u ON u.id = c.officer_id
            LEFT JOIN savings_transactions t ON t.account_id = s.id AND t.txn_date <= ?
            WHERE s.tenant_id = ? AND s.opened_on <= ? AND $w GROUP BY s.id ORDER BY s.account_no", array_merge([$f['to'], $f['tid'], $f['to']], $p));
        $n = ['deposits', 'from_loans', 'withdrawals', 'balance'];
        return [['Account no', 'Customer no', 'Customer', 'Branch', 'Officer', 'Opened', 'Status', 'Deposits', 'From loans', 'Withdrawals', 'Balance on ' . $f['to']], $rows, $n, self::totals($rows, $n)];
    }

    private function r_savings_txns(array $f): array
    {
        [$w, $p] = $this->scope($f, 't.branch_id', 't.received_by');
        $rows = DB::all("SELECT t.txn_date, t.txn_no, s.account_no, c.full_name, CASE t.txn_type WHEN 'deposit' THEN 'Deposit' WHEN 'withdrawal' THEN 'Withdrawal' WHEN 'loan_deduction' THEN 'From loan' ELSE 'Reversal' END type,
                COALESCE(l.loan_no, t.reference, '') ref, t.method, t.source, u.full_name received_by,
                CASE WHEN t.txn_type IN ('deposit','loan_deduction') THEN t.amount ELSE 0 END paid_in, CASE WHEN t.txn_type = 'withdrawal' THEN t.amount ELSE 0 END paid_out,
                IF(t.is_reversed = 1, 'reversed', '') note
            FROM savings_transactions t JOIN savings_accounts s ON s.id = t.account_id JOIN customers c ON c.id = s.customer_id LEFT JOIN loans l ON l.id = t.loan_id LEFT JOIN users u ON u.id = t.received_by
            WHERE t.tenant_id = ? AND t.txn_date BETWEEN ? AND ? AND $w ORDER BY t.txn_date, t.id", array_merge([$f['tid'], $f['from'], $f['to']], $p));
        $n = ['paid_in', 'paid_out'];
        return [['Date', 'Receipt', 'Account', 'Customer', 'Type', 'Loan / ref', 'Method', 'Source', 'By', 'Paid in', 'Paid out', ''], $rows, $n, self::totals(array_filter($rows, fn($r) => $r['note'] === ''), $n)];
    }
}
