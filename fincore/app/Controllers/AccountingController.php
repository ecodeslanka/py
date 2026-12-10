<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Audit;
use App\Core\Auth;
use App\Core\DB;
use App\Core\Money;
use App\Services\AccountingService;

final class AccountingController extends Controller
{
    private const TYPES = ['asset' => 'Asset', 'liability' => 'Liability', 'equity' => 'Equity', 'income' => 'Income', 'expense' => 'Expense'];

    private function date(string $key, string $default): string
    {
        $v = (string)get($key, '');
        return preg_match('/^\d{4}-\d{2}-\d{2}$/', $v) ? $v : $default;
    }

    private function accountOptions(?string $type = null, bool $cashOnly = false): array
    {
        $o = [];
        $sql = "SELECT id, code, name FROM chart_of_accounts WHERE tenant_id = ? AND status = 'active'" . ($type ? ' AND type = ?' : '') . ($cashOnly ? ' AND is_cash_bank = 1' : '') . ' ORDER BY code';
        foreach (DB::all($sql, $type ? [$this->tid(), $type] : [$this->tid()]) as $a) {
            $o[$a['id']] = $a['code'] . ' · ' . $a['name'];
        }
        return $o;
    }

    private function branchParam(): ?int
    {
        $b = get_int('branch');
        return $b && Auth::canAccessBranch($b) ? $b : null;
    }

    // ------------------------------------------------------------------ chart of accounts
    public function accounts(): void
    {
        Auth::require('accounting.view');
        $rows = AccountingService::balances($this->tid(), null, today());
        $meta = [];
        foreach (DB::all('SELECT id, is_cash_bank, system_key, status FROM chart_of_accounts WHERE tenant_id = ?', [$this->tid()]) as $m) {
            $meta[$m['id']] = $m;
        }
        $this->render('accounting/accounts', ['title' => t('menu.coa'), 'rows' => $rows, 'meta' => $meta, 'types' => self::TYPES, 'edit' => get_int('edit') ? DB::row('SELECT * FROM chart_of_accounts WHERE id = ? AND tenant_id = ?', [get_int('edit'), $this->tid()]) : null]);
    }

    public function accountSave(): void
    {
        Auth::require('accounting.post');
        $this->requirePost();
        $tid = $this->tid();
        $id = (int)post('id');
        $code = preg_replace('/[^A-Za-z0-9.-]/', '', (string)post('code'));
        $name = mb_substr(trim((string)post('name')), 0, 120);
        $type = array_key_exists(post('type'), self::TYPES) ? post('type') : null;
        if ($code === '' || $name === '' || !$type) {
            flash('danger', 'Code, name and type are required.');
            redirect('accounting');
        }
        $data = ['code' => $code, 'name' => $name, 'type' => $type, 'is_cash_bank' => post('is_cash_bank') && $type === 'asset' ? 1 : 0, 'status' => post('status') === 'inactive' ? 'inactive' : 'active'];
        try {
            if ($id) {
                $old = DB::row('SELECT * FROM chart_of_accounts WHERE id = ? AND tenant_id = ?', [$id, $tid]);
                if (!$old) {
                    redirect('accounting');
                }
                if ($old['system_key']) { // system accounts keep their type and stay active
                    $data['type'] = $old['type'];
                    $data['status'] = 'active';
                    if (in_array($old['system_key'], ['CASH', 'BANK'], true)) {
                        $data['is_cash_bank'] = 1;
                    }
                }
                $used = (int)DB::value('SELECT COUNT(*) FROM journal_lines WHERE account_id = ?', [$id]);
                if ($used && $data['type'] !== $old['type']) {
                    throw new \RuntimeException('The type of an account with postings cannot be changed.');
                }
                DB::update('chart_of_accounts', $data, ['id' => $id, 'tenant_id' => $tid]);
                Audit::log('account_update', 'account', $id, $old, $data);
            } else {
                $id = DB::insert('chart_of_accounts', $data + ['tenant_id' => $tid]);
                Audit::log('account_create', 'account', $id, null, $data);
            }
            flash('success', 'Account saved.');
        } catch (\PDOException $e) {
            flash('danger', 'Account code already exists.');
        } catch (\RuntimeException $e) {
            flash('danger', $e->getMessage());
        }
        redirect('accounting');
    }

    // ------------------------------------------------------------------ journals
    public function journals(): void
    {
        Auth::require('accounting.view');
        $tid = $this->tid();
        $from = $this->date('from', date('Y-m-01'));
        $to = $this->date('to', today());
        $where = 'j.tenant_id = ? AND j.entry_date BETWEEN ? AND ?';
        $params = [$tid, $from, $to];
        if ($s = get('source')) {
            $where .= ' AND j.source_type = ?';
            $params[] = $s;
        }
        if ($q = trim((string)get('q'))) {
            $where .= ' AND (j.journal_no = ? OR j.description LIKE ?)';
            array_push($params, $q, "%$q%");
        }
        $rows = DB::all("SELECT j.*, u.full_name by_name, (SELECT SUM(debit) FROM journal_lines l WHERE l.journal_id = j.id) total FROM journal_entries j LEFT JOIN users u ON u.id = j.created_by WHERE $where ORDER BY j.entry_date DESC, j.id DESC LIMIT 500", $params);
        $sources = DB::all('SELECT DISTINCT source_type FROM journal_entries WHERE tenant_id = ? AND source_type IS NOT NULL', [$tid]);
        $this->render('accounting/journals', ['title' => t('menu.journals'), 'rows' => $rows, 'from' => $from, 'to' => $to, 'sources' => array_column($sources, 'source_type', 'source_type')]);
    }

    public function journal(): void
    {
        Auth::require('accounting.view');
        $j = DB::row('SELECT j.*, u.full_name by_name, b.name branch FROM journal_entries j LEFT JOIN users u ON u.id = j.created_by LEFT JOIN branches b ON b.id = j.branch_id WHERE j.id = ? AND j.tenant_id = ?', [get_int('id'), $this->tid()]);
        if (!$j) {
            http_response_code(404);
            $this->render('errors/404');
            return;
        }
        $lines = DB::all('SELECT l.*, a.code, a.name FROM journal_lines l JOIN chart_of_accounts a ON a.id = l.account_id WHERE l.journal_id = ? ORDER BY l.id', [$j['id']]);
        $reversedBy = DB::row('SELECT id, journal_no FROM journal_entries WHERE reversal_of = ? AND tenant_id = ?', [$j['id'], $this->tid()]);
        $sourceLink = null;
        if ($j['source_type'] === 'loan_txn') {
            $lt = DB::row('SELECT loan_id FROM loan_transactions WHERE id = ? AND tenant_id = ?', [$j['source_id'], $this->tid()]);
            $sourceLink = $lt ? url('loans/view', ['id' => $lt['loan_id'], 'tab' => 'txns']) : null;
        }
        $this->render('accounting/journal', ['title' => 'Journal ' . $j['journal_no'], 'j' => $j, 'lines' => $lines, 'reversedBy' => $reversedBy, 'sourceLink' => $sourceLink]);
    }

    public function journalNew(): void
    {
        Auth::require('accounting.post');
        $tid = $this->tid();
        if (is_post()) {
            $lines = [];
            $accs = (array)post('account', []);
            $drs = (array)post('debit', []);
            $crs = (array)post('credit', []);
            $memos = (array)post('memo', []);
            foreach ($accs as $i => $acc) {
                $d = Money::toCents((string)($drs[$i] ?? '0') ?: '0');
                $c = Money::toCents((string)($crs[$i] ?? '0') ?: '0');
                if (!(int)$acc || ($d === 0 && $c === 0)) {
                    continue;
                }
                if ($d < 0 || $c < 0 || ($d > 0 && $c > 0)) {
                    flash('danger', 'Each line must have either a debit or a credit (positive).');
                    keep_old($_POST);
                    redirect('accounting/journal_new');
                }
                $lines[] = [(int)$acc, $d, $c, mb_substr((string)($memos[$i] ?? ''), 0, 255)];
            }
            $date = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)post('date')) ? post('date') : today();
            $desc = trim((string)post('description'));
            try {
                if (count($lines) < 2 || $desc === '') {
                    throw new \RuntimeException('A journal needs a description and at least two lines.');
                }
                if ($date > today()) {
                    throw new \RuntimeException('Journal date cannot be in the future.');
                }
                $branch = (int)post('branch_id') ?: null;
                if ($branch && !Auth::canAccessBranch($branch)) {
                    $branch = null;
                }
                $jid = AccountingService::post($tid, $branch, $date, $desc, 'manual', null, $lines);
                Audit::log('journal_post', 'journal', $jid, null, ['lines' => $lines, 'date' => $date]);
                clear_old();
                flash('success', 'Journal posted.');
                redirect('accounting/journal', ['id' => $jid]);
            } catch (\RuntimeException $e) {
                keep_old($_POST);
                flash('danger', $e->getMessage());
                redirect('accounting/journal_new');
            }
        }
        $this->render('accounting/journal_new', ['title' => 'New journal', 'accounts' => $this->accountOptions(), 'branches' => $this->branchOptions()]);
    }

    public function journalReverse(): void
    {
        Auth::require('accounting.post');
        $this->requirePost();
        $tid = $this->tid();
        $j = DB::row('SELECT * FROM journal_entries WHERE id = ? AND tenant_id = ?', [(int)post('id'), $tid]);
        try {
            if (!$j) {
                throw new \RuntimeException('Journal not found.');
            }
            if (!in_array($j['source_type'], ['manual', 'expense', 'transfer'], true)) {
                throw new \RuntimeException('Loan journals are reversed through the payment reversal workflow, not directly.');
            }
            $reason = trim((string)post('reason'));
            if ($reason === '') {
                throw new \RuntimeException('A reason is required.');
            }
            $rid = AccountingService::reverse($tid, (int)$j['id'], today(), $reason);
            Audit::log('journal_reverse', 'journal', (int)$j['id'], $j, ['reversal_id' => $rid, 'reason' => $reason]);
            flash('success', 'Reversal journal posted.');
            redirect('accounting/journal', ['id' => $rid]);
        } catch (\RuntimeException $e) {
            flash('danger', $e->getMessage());
            redirect('accounting/journal', ['id' => (int)post('id')]);
        }
    }

    // ------------------------------------------------------------------ expenses & transfers
    public function expenses(): void
    {
        Auth::require('accounting.view');
        $tid = $this->tid();
        if (is_post()) {
            Auth::require('accounting.post');
            try {
                $acc = (int)post('account_id');
                $a = DB::row("SELECT * FROM chart_of_accounts WHERE id = ? AND tenant_id = ? AND type = 'expense' AND status = 'active'", [$acc, $tid]);
                if (!$a) {
                    throw new \RuntimeException('Select an expense account.');
                }
                $cash = AccountingService::cashAccount($tid, (int)post('paid_from_account_id'));
                $amt = Money::toCents((string)post('amount'));
                if ($amt <= 0) {
                    throw new \RuntimeException('Amount must be greater than zero.');
                }
                $date = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)post('date')) ? post('date') : today();
                if ($date > today()) {
                    throw new \RuntimeException('Expense date cannot be in the future.');
                }
                $branch = (int)post('branch_id') ?: null;
                if ($branch && !Auth::canAccessBranch($branch)) {
                    $branch = null;
                }
                $payee = mb_substr(trim((string)post('payee')), 0, 150);
                $desc = mb_substr(trim((string)post('description')), 0, 255);
                DB::transaction(function () use ($tid, $branch, $date, $a, $cash, $amt, $payee, $desc) {
                    $eid = DB::insert('expenses', ['tenant_id' => $tid, 'branch_id' => $branch, 'expense_date' => $date, 'account_id' => $a['id'], 'paid_from_account_id' => $cash['id'],
                        'amount' => Money::fromCents($amt), 'payee' => $payee ?: null, 'reference' => mb_substr((string)post('reference'), 0, 100) ?: null, 'description' => $desc ?: null, 'created_by' => Auth::id()]);
                    $jid = AccountingService::post($tid, $branch, $date, 'Expense: ' . $a['name'] . ($payee ? ' - ' . $payee : '') . ($desc ? ' - ' . $desc : ''), 'expense', $eid,
                        [[(int)$a['id'], $amt, 0, $desc], [(int)$cash['id'], 0, $amt, $payee]]);
                    DB::update('expenses', ['journal_id' => $jid], ['id' => $eid]);
                    Audit::log('expense', 'expense', $eid, null, ['amount' => $amt, 'account' => $a['code']]);
                });
                flash('success', 'Expense recorded.');
            } catch (\RuntimeException $e) {
                flash('danger', $e->getMessage());
            }
            redirect('accounting/expenses');
        }
        $from = $this->date('from', date('Y-m-01'));
        $to = $this->date('to', today());
        $rows = DB::all('SELECT e.*, a.name account, p.name paid_from, b.name branch, u.full_name by_name, j.status jstatus FROM expenses e JOIN chart_of_accounts a ON a.id = e.account_id JOIN chart_of_accounts p ON p.id = e.paid_from_account_id
            LEFT JOIN branches b ON b.id = e.branch_id LEFT JOIN users u ON u.id = e.created_by LEFT JOIN journal_entries j ON j.id = e.journal_id WHERE e.tenant_id = ? AND e.expense_date BETWEEN ? AND ? ORDER BY e.expense_date DESC, e.id DESC', [$tid, $from, $to]);
        if (get('export') === 'csv') {
            $this->csv('expenses', ['Date', 'Account', 'Paid from', 'Branch', 'Payee', 'Reference', 'Description', 'Amount', 'Status'],
                array_map(fn($r) => [$r['expense_date'], $r['account'], $r['paid_from'], $r['branch'], $r['payee'], $r['reference'], $r['description'], $r['amount'], $r['jstatus']], $rows));
        }
        $this->render('accounting/expenses', ['title' => t('menu.expenses'), 'rows' => $rows, 'from' => $from, 'to' => $to, 'expenseAccounts' => $this->accountOptions('expense'),
            'cashAccounts' => $this->accountOptions(null, true), 'branches' => $this->branchOptions()]);
    }

    public function transfer(): void
    {
        Auth::require('accounting.post');
        $tid = $this->tid();
        if (is_post()) {
            try {
                $from = AccountingService::cashAccount($tid, (int)post('from_account'));
                $to = AccountingService::cashAccount($tid, (int)post('to_account'));
                if ($from['id'] === $to['id']) {
                    throw new \RuntimeException('Choose two different accounts.');
                }
                $amt = Money::toCents((string)post('amount'));
                if ($amt <= 0) {
                    throw new \RuntimeException('Amount must be greater than zero.');
                }
                $date = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)post('date')) ? post('date') : today();
                if ($date > today()) {
                    throw new \RuntimeException('Date cannot be in the future.');
                }
                $memo = mb_substr(trim((string)post('reference')), 0, 200);
                $jid = AccountingService::post($tid, null, $date, 'Transfer ' . $from['name'] . ' → ' . $to['name'] . ($memo ? ' - ' . $memo : ''), 'transfer', null,
                    [[(int)$to['id'], $amt, 0, $memo], [(int)$from['id'], 0, $amt, $memo]]);
                Audit::log('transfer', 'journal', $jid, null, ['from' => $from['code'], 'to' => $to['code'], 'amount' => $amt]);
                flash('success', 'Transfer posted.');
                redirect('accounting/journal', ['id' => $jid]);
            } catch (\RuntimeException $e) {
                flash('danger', $e->getMessage());
                redirect('accounting/transfer');
            }
        }
        $bal = [];
        foreach (AccountingService::balances($tid, null, today()) as $b) {
            $bal[$b['id']] = $b['bal'];
        }
        $recent = DB::all("SELECT j.*, (SELECT SUM(debit) FROM journal_lines l WHERE l.journal_id = j.id) total FROM journal_entries j WHERE j.tenant_id = ? AND j.source_type = 'transfer' ORDER BY j.id DESC LIMIT 20", [$tid]);
        $this->render('accounting/transfer', ['title' => t('menu.transfer'), 'accounts' => AccountingService::cashAccounts($tid), 'bal' => $bal, 'recent' => $recent]);
    }

    // ------------------------------------------------------------------ periods
    public function periods(): void
    {
        Auth::require('accounting.close');
        $tid = $this->tid();
        if (is_post()) {
            $month = (string)post('month');
            if (!preg_match('/^\d{4}-\d{2}$/', $month)) {
                redirect('accounting/periods');
            }
            $start = $month . '-01';
            $end = date('Y-m-t', strtotime($start));
            if (post('do') === 'close') {
                if ($end >= today()) {
                    flash('danger', 'Only completed months can be closed.');
                    redirect('accounting/periods');
                }
                DB::query("INSERT INTO accounting_periods (tenant_id, period_start, period_end, status, closed_by, closed_at) VALUES (?,?,?,'closed',?,NOW())
                    ON DUPLICATE KEY UPDATE status = 'closed', closed_by = VALUES(closed_by), closed_at = NOW()", [$tid, $start, $end, Auth::id()]);
                Audit::log('period_close', 'accounting_period', null, null, ['month' => $month]);
                flash('success', "Period $month closed. Backdated postings into it are now blocked.");
            } elseif (post('do') === 'reopen') {
                $reason = trim((string)post('reason'));
                if ($reason === '') {
                    flash('danger', 'A reason is required to reopen a period.');
                    redirect('accounting/periods');
                }
                DB::query("UPDATE accounting_periods SET status = 'open' WHERE tenant_id = ? AND period_start = ?", [$tid, $start]);
                Audit::log('period_reopen', 'accounting_period', null, null, ['month' => $month, 'reason' => $reason]);
                flash('warning', "Period $month reopened.");
            }
            redirect('accounting/periods');
        }
        $periods = [];
        foreach (DB::all('SELECT p.*, u.full_name by_name FROM accounting_periods p LEFT JOIN users u ON u.id = p.closed_by WHERE p.tenant_id = ?', [$tid]) as $p) {
            $periods[substr($p['period_start'], 0, 7)] = $p;
        }
        $first = DB::value('SELECT MIN(entry_date) FROM journal_entries WHERE tenant_id = ?', [$tid]) ?: today();
        $months = [];
        for ($d = strtotime(date('Y-m-01')); $d >= strtotime(date('Y-m-01', strtotime($first))) && count($months) < 36; $d = strtotime('-1 month', $d)) {
            $months[] = date('Y-m', $d);
        }
        $this->render('accounting/periods', ['title' => t('menu.periods'), 'months' => $months, 'periods' => $periods]);
    }

    // ------------------------------------------------------------------ ledger / cashbook
    public function ledger(): void
    {
        Auth::require('accounting.view');
        $tid = $this->tid();
        $acc = get_int('account') ?: AccountingService::account($tid, 'CASH');
        $a = DB::row('SELECT * FROM chart_of_accounts WHERE id = ? AND tenant_id = ?', [$acc, $tid]);
        if (!$a) {
            redirect('accounting/ledger');
        }
        $from = $this->date('from', date('Y-m-01'));
        $to = $this->date('to', today());
        $branch = $this->branchParam();
        $bw = $branch ? ' AND j.branch_id = ' . (int)$branch : '';
        $open = Money::toCents(DB::value("SELECT COALESCE(SUM(l.debit - l.credit),0) FROM journal_lines l JOIN journal_entries j ON j.id = l.journal_id WHERE l.account_id = ? AND j.entry_date < ? $bw", [$acc, $from]));
        $lines = DB::all("SELECT j.id jid, j.journal_no, j.entry_date, j.description, j.source_type, l.debit, l.credit, l.memo, b.name branch FROM journal_lines l JOIN journal_entries j ON j.id = l.journal_id LEFT JOIN branches b ON b.id = j.branch_id
            WHERE l.account_id = ? AND j.entry_date BETWEEN ? AND ? $bw ORDER BY j.entry_date, j.id", [$acc, $from, $to]);
        $natural = in_array($a['type'], ['asset', 'expense'], true) ? 1 : -1;
        $run = $open;
        foreach ($lines as &$l) {
            $run += Money::toCents($l['debit']) - Money::toCents($l['credit']);
            $l['running'] = $run * $natural;
        }
        unset($l);
        if (get('export') === 'csv') {
            $this->csv('ledger_' . $a['code'], ['Date', 'Journal', 'Description', 'Memo', 'Branch', 'Debit', 'Credit', 'Balance'],
                array_merge([[$from, '', 'Opening balance', '', '', '', '', Money::fromCents($open * $natural)]], array_map(fn($l) => [$l['entry_date'], $l['journal_no'], $l['description'], $l['memo'], $l['branch'], $l['debit'], $l['credit'], Money::fromCents($l['running'])], $lines)));
        }
        $this->render('accounting/ledger', ['title' => t('menu.cashbook'), 'a' => $a, 'lines' => $lines, 'open' => $open * $natural, 'close' => $run * $natural, 'from' => $from, 'to' => $to,
            'accounts' => $this->accountOptions(), 'branches' => $this->branchOptions(), 'branch' => $branch]);
    }

    // ------------------------------------------------------------------ statements
    public function trialBalance(): void
    {
        Auth::require('accounting.view');
        $to = $this->date('to', today());
        $rows = array_values(array_filter(AccountingService::balances($this->tid(), null, $to, $this->branchParam()), fn($r) => $r['dr_c'] || $r['cr_c']));
        if (get('export') === 'csv') {
            $this->csv('trial_balance_' . $to, ['Code', 'Account', 'Type', 'Debit', 'Credit'], array_map(fn($r) => [$r['code'], $r['name'], $r['type'], $r['bal'] > 0 ? Money::fromCents($r['bal']) : '', $r['bal'] < 0 ? Money::fromCents(-$r['bal']) : ''], $rows));
        }
        $this->render('accounting/trial_balance', ['title' => t('menu.trial_balance'), 'rows' => $rows, 'to' => $to, 'branches' => $this->branchOptions()]);
    }

    public function profitLoss(): void
    {
        Auth::require('accounting.view');
        $from = $this->date('from', date('Y-01-01'));
        $to = $this->date('to', today());
        $rows = AccountingService::balances($this->tid(), $from, $to, $this->branchParam());
        $income = array_values(array_filter($rows, fn($r) => $r['type'] === 'income' && $r['bal'] !== 0));
        $expense = array_values(array_filter($rows, fn($r) => $r['type'] === 'expense' && $r['bal'] !== 0));
        $ti = -array_sum(array_column($income, 'bal'));
        $te = array_sum(array_column($expense, 'bal'));
        if (get('export') === 'csv') {
            $out = [];
            foreach ($income as $r) {
                $out[] = ['Income', $r['code'], $r['name'], Money::fromCents(-$r['bal'])];
            }
            foreach ($expense as $r) {
                $out[] = ['Expense', $r['code'], $r['name'], Money::fromCents($r['bal'])];
            }
            $out[] = ['', '', 'Net profit', Money::fromCents($ti - $te)];
            $this->csv('profit_loss', ['Section', 'Code', 'Account', 'Amount'], $out);
        }
        $this->render('accounting/pl', ['title' => t('menu.pl'), 'income' => $income, 'expense' => $expense, 'ti' => $ti, 'te' => $te, 'from' => $from, 'to' => $to, 'branches' => $this->branchOptions()]);
    }

    public function balanceSheet(): void
    {
        Auth::require('accounting.view');
        $to = $this->date('to', today());
        $rows = AccountingService::balances($this->tid(), null, $to, $this->branchParam());
        $sec = ['asset' => [], 'liability' => [], 'equity' => []];
        $earnings = 0;
        foreach ($rows as $r) {
            if (isset($sec[$r['type']])) {
                if ($r['bal'] !== 0) {
                    $sec[$r['type']][] = $r;
                }
            } else {
                $earnings -= $r['bal']; // income credit-positive, expense debit
            }
        }
        $ta = array_sum(array_column($sec['asset'], 'bal'));
        $tl = -array_sum(array_column($sec['liability'], 'bal'));
        $teq = -array_sum(array_column($sec['equity'], 'bal')) + $earnings;
        $this->render('accounting/balance_sheet', ['title' => t('menu.balance_sheet'), 'sec' => $sec, 'earnings' => $earnings, 'ta' => $ta, 'tl' => $tl, 'teq' => $teq, 'to' => $to, 'branches' => $this->branchOptions()]);
    }

    // ------------------------------------------------------------------ reconciliations
    public function bankRecon(): void
    {
        Auth::require('accounting.post');
        $tid = $this->tid();
        if (is_post()) {
            try {
                $a = AccountingService::cashAccount($tid, (int)post('account_id'));
                $date = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)post('statement_date')) ? post('statement_date') : today();
                $stmt = Money::toCents((string)post('statement_balance'));
                $book = Money::toCents(DB::value('SELECT COALESCE(SUM(l.debit - l.credit),0) FROM journal_lines l JOIN journal_entries j ON j.id = l.journal_id WHERE l.account_id = ? AND j.entry_date <= ?', [$a['id'], $date]));
                $id = DB::insert('bank_reconciliations', ['tenant_id' => $tid, 'account_id' => $a['id'], 'statement_date' => $date, 'statement_balance' => Money::fromCents($stmt),
                    'book_balance' => Money::fromCents($book), 'difference' => Money::fromCents($stmt - $book), 'note' => mb_substr((string)post('note'), 0, 255) ?: null, 'created_by' => Auth::id()]);
                Audit::log('bank_recon', 'bank_reconciliation', $id, null, ['account' => $a['code'], 'statement' => $stmt, 'book' => $book]);
                flash($stmt === $book ? 'success' : 'warning', 'Reconciliation saved. Difference ' . Money::format($stmt - $book) . '.');
            } catch (\RuntimeException $e) {
                flash('danger', $e->getMessage());
            }
            redirect('accounting/bank_recon');
        }
        $rows = DB::all('SELECT r.*, a.name account, u.full_name by_name FROM bank_reconciliations r JOIN chart_of_accounts a ON a.id = r.account_id LEFT JOIN users u ON u.id = r.created_by WHERE r.tenant_id = ? ORDER BY r.id DESC LIMIT 100', [$tid]);
        $this->render('accounting/bank_recon', ['title' => t('menu.bank_recon'), 'rows' => $rows, 'accounts' => $this->accountOptions(null, true)]);
    }

    /** Sub-ledger vs general ledger checks. */
    public function reconcileLoans(): void
    {
        Auth::require('accounting.view');
        $tid = $this->tid();
        $portfolioAcc = AccountingService::account($tid, 'LOAN_PORTFOLIO');
        $gl = Money::toCents(DB::value('SELECT COALESCE(SUM(l.debit - l.credit),0) FROM journal_lines l WHERE l.account_id = ? AND l.tenant_id = ?', [$portfolioAcc, $tid]));
        $sub = Money::toCents(DB::value("SELECT COALESCE(SUM(s.principal_due - s.principal_paid),0) FROM loans l JOIN loan_schedule_versions sv ON sv.loan_id = l.id AND sv.is_current = 1 JOIN loan_schedules s ON s.version_id = sv.id WHERE l.tenant_id = ? AND l.status = 'active'", [$tid]));
        $txnsNoJournal = DB::all("SELECT t.id, t.txn_no, t.txn_type, t.amount, t.txn_date, l.loan_no, l.id loan_id FROM loan_transactions t JOIN loans l ON l.id = t.loan_id WHERE t.tenant_id = ? AND t.journal_id IS NULL AND t.amount <> 0 LIMIT 100", [$tid]);
        $unbalanced = DB::all('SELECT j.id, j.journal_no, j.entry_date, SUM(l.debit) dr, SUM(l.credit) cr FROM journal_entries j JOIN journal_lines l ON l.journal_id = j.id WHERE j.tenant_id = ? GROUP BY j.id HAVING SUM(l.debit) <> SUM(l.credit) LIMIT 100', [$tid]);
        $receipts = DB::all("SELECT t.txn_date d, SUM(t.amount) sub,
                SUM((SELECT COALESCE(SUM(jl.debit - jl.credit),0) FROM journal_lines jl JOIN chart_of_accounts a ON a.id = jl.account_id WHERE jl.journal_id = t.journal_id AND a.is_cash_bank = 1)) gl
            FROM loan_transactions t WHERE t.tenant_id = ? AND t.txn_type IN ('repayment','settlement','recovery','reversal') AND t.txn_date > DATE_SUB(CURDATE(), INTERVAL 30 DAY) GROUP BY t.txn_date ORDER BY t.txn_date DESC", [$tid]);
        $this->render('accounting/reconcile_loans', ['title' => 'Loan sub-ledger reconciliation', 'gl' => $gl, 'sub' => $sub, 'txnsNoJournal' => $txnsNoJournal, 'unbalanced' => $unbalanced, 'receipts' => $receipts]);
    }
}
