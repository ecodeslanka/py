<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\DB;
use App\Core\Lang;
use App\Core\Settings;
use App\Core\View;
use App\Services\AccountingService;
use App\Services\SavingsService;

/** Customer savings accounts: list, account page, deposits, withdrawals, reversals and receipts. */
final class SavingsController extends Controller
{
    private function guard(string $perm = 'savings.view'): void
    {
        Auth::require($perm);
        if (!SavingsService::enabled($this->tid())) {
            flash('warning', 'Savings accounts are not turned on for your company. Contact FINCORE support to turn them on.');
            redirect('dashboard');
        }
    }

    public function index(): void
    {
        $this->guard();
        $tid = $this->tid();
        [$w, $p] = Auth::branchScope('s.branch_id');
        $where = "s.tenant_id = ? AND $w";
        $params = array_merge([$tid], $p);
        $q = trim((string)get('q', ''));
        if ($q !== '') {
            $where .= ' AND (s.account_no LIKE ? OR c.full_name LIKE ? OR c.customer_no LIKE ? OR c.nic LIKE ? OR c.mobile LIKE ?)';
            array_push($params, "%$q%", "%$q%", "%$q%", "%$q%", "%$q%");
        }
        if (get('branch')) {
            $where .= ' AND s.branch_id = ?';
            $params[] = get_int('branch');
        }
        $status = (string)get('status', 'active');
        if (in_array($status, ['active', 'closed'], true)) {
            $where .= ' AND s.status = ?';
            $params[] = $status;
        }
        $from = "FROM savings_accounts s JOIN customers c ON c.id = s.customer_id JOIN branches b ON b.id = s.branch_id WHERE $where";
        if (get('export') === 'csv') {
            $all = DB::all("SELECT s.account_no, c.customer_no, c.full_name, c.nic, c.mobile, b.name, s.opened_on, s.status, s.balance $from ORDER BY s.account_no", $params);
            $this->csv('savings_accounts', ['Account No', 'Customer No', 'Name', 'NIC', 'Mobile', 'Branch', 'Opened', 'Status', 'Balance'], $all);
        }
        $total = (int)DB::value("SELECT COUNT(*) $from", $params);
        $sum = (string)DB::value("SELECT COALESCE(SUM(s.balance),0) $from", $params);
        $per = 50;
        $page = max(1, get_int('page') ?: 1);
        $rows = DB::all("SELECT s.*, c.full_name, c.customer_no, c.mobile, b.name branch,
                (SELECT MAX(t.txn_date) FROM savings_transactions t WHERE t.account_id = s.id) last_txn
            $from ORDER BY s.id DESC LIMIT $per OFFSET " . (($page - 1) * $per), $params);
        if (count($rows) === 1 && $q !== '' && $page === 1) {
            redirect('savings/view', ['id' => $rows[0]['id']]);
        }
        $this->render('savings/index', ['title' => t('menu.savings'), 'rows' => $rows, 'total' => $total, 'sum' => $sum, 'page' => $page, 'per' => $per, 'q' => $q,
            'status' => $status, 'branches' => $this->branchOptions(), 'autoOn' => SavingsService::autoCreate($tid)]);
    }

    /** Open an account for a customer (from the customer page). */
    public function open(): void
    {
        $this->guard('savings.deposit');
        $this->requirePost();
        $c = $this->findOr404('customers', (int)post('customer_id'));
        try {
            $id = SavingsService::open($this->tid(), (int)$c['id']);
            flash('success', 'Savings account ' . DB::value('SELECT account_no FROM savings_accounts WHERE id = ?', [$id]) . ' is open.');
            redirect('savings/view', ['id' => $id]);
        } catch (\RuntimeException $e) {
            flash('danger', $e->getMessage());
            redirect('customers/view', ['id' => $c['id']]);
        }
    }

    public function view(): void
    {
        $this->guard();
        $tid = $this->tid();
        $a = $this->findOr404('savings_accounts', get_int('id'));
        if (is_post()) {
            $do = post('do');
            try {
                if ($do === 'deposit' || $do === 'withdrawal') {
                    Auth::require($do === 'deposit' ? 'savings.deposit' : 'savings.withdraw');
                    $txn = SavingsService::post($tid, (int)$a['id'], $do, ['amount' => str_replace(',', '', (string)post('amount')), 'date' => post('date') ?: today(),
                        'cash_account_id' => (int)post('cash_account_id'), 'method' => post('method') ?: 'cash', 'reference' => post('reference'), 'notes' => post('notes'),
                        'idempotency_key' => mb_substr((string)post('idempotency_key'), 0, 64) ?: null, 'source' => 'web']);
                    redirect('savings/view', ['id' => $a['id'], 'printed' => $txn]);
                } elseif ($do === 'reverse') {
                    Auth::require('savings.withdraw');
                    $reason = trim((string)post('reason'));
                    if ($reason === '') {
                        throw new \RuntimeException('Give a reason for the reversal.');
                    }
                    SavingsService::reverse($tid, (int)post('txn_id'), $reason);
                    flash('success', 'Transaction reversed.');
                } elseif ($do === 'close') {
                    Auth::require('savings.withdraw');
                    SavingsService::close($tid, (int)$a['id']);
                    flash('success', 'Savings account closed.');
                }
            } catch (\RuntimeException $e) {
                flash('danger', $e->getMessage());
            }
            redirect('savings/view', ['id' => $a['id']]);
        }
        $c = DB::row('SELECT c.*, b.name branch FROM customers c JOIN branches b ON b.id = c.branch_id WHERE c.id = ?', [$a['customer_id']]);
        $txns = DB::all('SELECT t.*, u.full_name received_by_name, l.loan_no FROM savings_transactions t LEFT JOIN users u ON u.id = t.received_by LEFT JOIN loans l ON l.id = t.loan_id
            WHERE t.account_id = ? ORDER BY t.id DESC LIMIT 300', [$a['id']]);
        $totals = DB::row("SELECT COALESCE(SUM(CASE WHEN txn_type IN ('deposit','loan_deduction') AND is_reversed = 0 THEN amount END),0) paid_in,
                COALESCE(SUM(CASE WHEN txn_type = 'withdrawal' AND is_reversed = 0 THEN amount END),0) paid_out FROM savings_transactions WHERE account_id = ?", [$a['id']]);
        $this->render('savings/view', ['title' => 'Savings ' . $a['account_no'], 'a' => $a, 'c' => $c, 'txns' => $txns, 'totals' => $totals,
            'cashAccounts' => AccountingService::cashAccounts($tid), 'printed' => get_int('printed')]);
    }

    /** Printable receipt (A5/A4 page; English, Sinhala or Tamil). */
    public function receipt(): void
    {
        $this->guard();
        $tid = $this->tid();
        $t = DB::row('SELECT * FROM savings_transactions WHERE id = ? AND tenant_id = ?', [get_int('id'), $tid]);
        $a = $t ? DB::row('SELECT * FROM savings_accounts WHERE id = ?', [$t['account_id']]) : null;
        if (!$t || !Auth::canAccessBranch($a['branch_id'])) {
            http_response_code(404);
            $this->render('errors/404');
            return;
        }
        $c = DB::row('SELECT full_name, customer_no, nic, language FROM customers WHERE id = ?', [$a['customer_id']]);
        $tenant = DB::row('SELECT * FROM tenants WHERE id = ?', [$tid]);
        $branch = DB::row('SELECT name, address, phone FROM branches WHERE id = ?', [$a['branch_id']]);
        $lang = in_array(get('lang'), ['en', 'si', 'ta'], true) ? get('lang') : ($c['language'] ?: 'en');
        Lang::set($lang);
        View::render('savings/receipt', ['title' => 'Savings receipt ' . $t['txn_no'], 't' => $t, 'a' => $a, 'c' => $c, 'tenant' => $tenant, 'branch' => $branch,
            'receiver' => DB::value('SELECT full_name FROM users WHERE id = ?', [$t['received_by']]), 'loanNo' => $t['loan_id'] ? DB::value('SELECT loan_no FROM loans WHERE id = ?', [$t['loan_id']]) : null,
            'footer' => Settings::get($tid, 'receipt_footer'), 'lang' => $lang], 'print_layout');
    }
}
