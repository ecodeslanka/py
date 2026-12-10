<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Audit;
use App\Core\Auth;
use App\Core\DB;
use App\Core\Money;
use App\Core\Settings;
use App\Services\LoanService;

final class RecoveryController extends Controller
{
    /** Parse "1-7,8-30,31-60,61-90,91+" into [[label, min, max|null], ...]. */
    public static function bands(int $tid): array
    {
        $out = [];
        foreach (explode(',', (string)Settings::get($tid, 'ageing_bands')) as $b) {
            $b = trim($b);
            if (preg_match('/^(\d+)\s*-\s*(\d+)$/', $b, $m)) {
                $out[] = [$m[1] . '-' . $m[2] . ' days', (int)$m[1], (int)$m[2]];
            } elseif (preg_match('/^(\d+)\+$/', $b, $m)) {
                $out[] = [$m[1] . '+ days', (int)$m[1], null];
            }
        }
        return $out ?: [['1-30 days', 1, 30], ['31-90 days', 31, 90], ['91+ days', 91, null]];
    }

    public function index(): void
    {
        Auth::require('recovery.view');
        $tid = $this->tid();
        $tab = get('tab', 'ageing');
        [$w, $p] = Auth::branchScope('l.branch_id');
        $bands = self::bands($tid);
        $data = ['title' => t('menu.recovery'), 'tab' => $tab, 'bands' => $bands];

        // ageing summary (always shown)
        $summary = [];
        foreach ($bands as $i => [$label, $min, $max]) {
            $r = DB::row("SELECT COUNT(*) n, COALESCE(SUM(l.arrears_amount),0) arrears,
                    COALESCE(SUM((SELECT SUM(s.principal_due - s.principal_paid) FROM loan_schedules s JOIN loan_schedule_versions sv ON sv.id = s.version_id AND sv.is_current = 1 WHERE s.loan_id = l.id)),0) principal
                FROM loans l WHERE l.tenant_id = ? AND l.status = 'active' AND l.days_overdue >= ?" . ($max !== null ? ' AND l.days_overdue <= ?' : '') . " AND $w",
                array_merge([$tid, $min], $max !== null ? [$max] : [], $p));
            $summary[$i] = $r + ['label' => $label];
        }
        $data['summary'] = $summary;
        $data['portfolio'] = DB::value("SELECT COALESCE(SUM(s.principal_due - s.principal_paid),0) FROM loans l JOIN loan_schedule_versions sv ON sv.loan_id = l.id AND sv.is_current = 1 JOIN loan_schedules s ON s.version_id = sv.id WHERE l.tenant_id = ? AND l.status = 'active' AND $w", array_merge([$tid], $p));

        if ($tab === 'ageing') {
            $where = "l.tenant_id = ? AND l.status = 'active' AND l.days_overdue > 0 AND $w";
            $params = array_merge([$tid], $p);
            $band = get('band');
            if ($band !== null && isset($bands[(int)$band])) {
                [, $min, $max] = $bands[(int)$band];
                $where .= ' AND l.days_overdue >= ?' . ($max !== null ? ' AND l.days_overdue <= ?' : '');
                $params[] = $min;
                if ($max !== null) {
                    $params[] = $max;
                }
            }
            if ($v = get_int('officer')) {
                $where .= ' AND l.officer_id = ?';
                $params[] = $v;
            }
            if ($v = get_int('branch')) {
                $where .= ' AND l.branch_id = ?';
                $params[] = $v;
            }
            $rows = DB::all("SELECT l.id, l.loan_no, l.days_overdue, l.arrears_amount, l.principal, c.full_name, c.mobile, c.customer_no, b.name branch, u.full_name officer,
                    (SELECT MAX(t.txn_date) FROM loan_transactions t WHERE t.loan_id = l.id AND t.txn_type IN ('repayment','settlement') AND t.is_reversed = 0) last_paid,
                    (SELECT rc.id FROM recovery_cases rc WHERE rc.loan_id = l.id AND rc.status <> 'closed' ORDER BY rc.id DESC LIMIT 1) case_id,
                    (SELECT MAX(ra.created_at) FROM recovery_actions ra WHERE ra.loan_id = l.id) last_action
                FROM loans l JOIN customers c ON c.id = l.customer_id JOIN branches b ON b.id = l.branch_id LEFT JOIN users u ON u.id = l.officer_id
                WHERE $where ORDER BY l.days_overdue DESC LIMIT 500", $params);
            if (get('export') === 'csv') {
                $this->csv('arrears', ['Loan', 'Customer No', 'Customer', 'Mobile', 'Branch', 'Officer', 'Days overdue', 'Arrears', 'Last paid', 'Last action'],
                    array_map(fn($r) => [$r['loan_no'], $r['customer_no'], $r['full_name'], $r['mobile'], $r['branch'], $r['officer'], $r['days_overdue'], $r['arrears_amount'], $r['last_paid'], $r['last_action']], $rows));
            }
            $data['rows'] = $rows;
            $data['branches'] = $this->branchOptions();
            $data['officers'] = $this->officers();
        } elseif ($tab === 'cases') {
            $st = get('status', 'active');
            $rows = DB::all("SELECT rc.*, l.loan_no, l.days_overdue, l.arrears_amount, c.full_name, c.mobile, u.full_name assignee
                FROM recovery_cases rc JOIN loans l ON l.id = rc.loan_id JOIN customers c ON c.id = l.customer_id LEFT JOIN users u ON u.id = rc.assigned_to
                WHERE rc.tenant_id = ? AND $w " . ($st === 'active' ? "AND rc.status <> 'closed'" : ($st === 'all' ? '' : 'AND rc.status = ?')) . '
                ORDER BY rc.next_followup IS NULL, rc.next_followup, rc.priority DESC LIMIT 500', array_merge([$tid], $p, !in_array($st, ['active', 'all'], true) ? [$st] : []));
            $data['rows'] = $rows;
            $data['status'] = $st;
        } else { // ptp
            $st = get('status', 'pending');
            $rows = DB::all("SELECT ra.*, l.loan_no, c.full_name, c.mobile, u.full_name by_name,
                    (SELECT COALESCE(SUM(t.amount),0) FROM loan_transactions t WHERE t.loan_id = ra.loan_id AND t.is_reversed = 0 AND t.txn_type IN ('repayment','settlement') AND t.txn_date >= DATE(ra.created_at)) paid_since
                FROM recovery_actions ra JOIN loans l ON l.id = ra.loan_id JOIN customers c ON c.id = l.customer_id LEFT JOIN users u ON u.id = ra.user_id
                WHERE ra.tenant_id = ? AND ra.ptp_date IS NOT NULL AND $w" . ($st !== 'all' ? ' AND ra.ptp_status = ?' : '') . ' ORDER BY ra.ptp_date LIMIT 500',
                array_merge([$tid], $p, $st !== 'all' ? [$st] : []));
            $data['rows'] = $rows;
            $data['status'] = $st;
        }
        $this->render('recovery/index', $data);
    }

    public function open(): void
    {
        Auth::require('recovery.manage');
        $tid = $this->tid();
        $loan = $this->findOr404('loans', get_int('loan_id'));
        $existing = DB::value("SELECT id FROM recovery_cases WHERE loan_id = ? AND status <> 'closed'", [$loan['id']]);
        if ($existing) {
            redirect('recovery/case', ['id' => $existing]);
        }
        $id = DB::insert('recovery_cases', ['tenant_id' => $tid, 'loan_id' => $loan['id'], 'assigned_to' => $loan['officer_id'] ?: Auth::id(), 'status' => 'open',
            'priority' => $loan['days_overdue'] > 60 ? 'high' : ($loan['days_overdue'] > 14 ? 'medium' : 'low'), 'next_followup' => today(), 'opened_by' => Auth::id()]);
        Audit::log('recovery_open', 'recovery_case', $id, null, ['loan_id' => $loan['id']]);
        flash('success', 'Recovery case opened.');
        redirect('recovery/case', ['id' => $id]);
    }

    public function caseView(): void
    {
        Auth::require('recovery.view');
        $tid = $this->tid();
        $c = DB::row('SELECT * FROM recovery_cases WHERE id = ? AND tenant_id = ?', [get_int('id'), $tid]);
        if (!$c) {
            http_response_code(404);
            $this->render('errors/404');
            return;
        }
        $l = $this->findOr404('loans', (int)$c['loan_id']);
        $l += DB::row('SELECT c.full_name, c.customer_no, c.nic, c.mobile, c.mobile2, c.curr_address, c.employer, c.emergency_name, c.emergency_phone FROM customers c WHERE c.id = ?', [$l['customer_id']]);
        $actions = DB::all('SELECT ra.*, u.full_name by_name FROM recovery_actions ra LEFT JOIN users u ON u.id = ra.user_id WHERE ra.loan_id = ? ORDER BY ra.id DESC', [$l['id']]);
        $visits = DB::all('SELECT v.*, u.full_name by_name FROM collection_visits v LEFT JOIN users u ON u.id = v.officer_id WHERE v.loan_id = ? ORDER BY v.id DESC LIMIT 30', [$l['id']]);
        $guarantors = DB::all('SELECT g.full_name, g.mobile, g.nic, lg.relationship FROM loan_guarantors lg JOIN guarantors g ON g.id = lg.guarantor_id WHERE lg.application_id = ?', [$l['application_id']]);
        $this->render('recovery/case', ['title' => 'Recovery case · ' . $l['loan_no'], 'c' => $c, 'l' => $l, 'pos' => LoanService::position((int)$l['id']), 'actions' => $actions, 'visits' => $visits,
            'guarantors' => $guarantors, 'officers' => $this->officers()]);
    }

    /** Log a follow-up action (call / visit / letter ...) with optional promise-to-pay. */
    public function action(): void
    {
        Auth::require('recovery.manage');
        $this->requirePost();
        $tid = $this->tid();
        $loan = $this->findOr404('loans', get_int('loan_id') ?: (int)post('loan_id'));
        $type = in_array(post('action_type'), ['call', 'visit', 'sms', 'letter', 'legal', 'other'], true) ? post('action_type') : 'other';
        $ptpDate = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)post('ptp_date')) ? post('ptp_date') : null;
        $ptpAmt = $ptpDate && is_numeric(post('ptp_amount')) ? Money::fromCents(Money::toCents(post('ptp_amount'))) : null;
        $next = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)post('next_followup')) ? post('next_followup') : null;
        if ($ptpDate && $ptpDate < today()) {
            flash('danger', 'Promise-to-pay date cannot be in the past.');
            redirect_back();
        }
        $case = DB::value("SELECT id FROM recovery_cases WHERE loan_id = ? AND status <> 'closed' ORDER BY id DESC LIMIT 1", [$loan['id']]);
        $id = DB::insert('recovery_actions', ['tenant_id' => $tid, 'case_id' => $case ?: null, 'loan_id' => $loan['id'], 'action_type' => $type,
            'outcome' => mb_substr(trim((string)post('outcome')), 0, 255), 'ptp_date' => $ptpDate, 'ptp_amount' => $ptpAmt, 'ptp_status' => $ptpDate ? 'pending' : 'none',
            'next_followup' => $next ?? $ptpDate, 'user_id' => Auth::id()]);
        if ($case && ($next || $ptpDate)) {
            DB::update('recovery_cases', ['next_followup' => $next ?? $ptpDate], ['id' => $case]);
        }
        Audit::log('recovery_action', 'recovery_action', $id, null, ['loan_id' => $loan['id'], 'type' => $type]);
        flash('success', 'Follow-up logged.');
        redirect_back();
    }

    public function update(): void
    {
        Auth::require('recovery.manage');
        $this->requirePost();
        $tid = $this->tid();
        $c = DB::row('SELECT * FROM recovery_cases WHERE id = ? AND tenant_id = ?', [(int)post('id'), $tid]);
        if (!$c) {
            redirect('recovery', ['tab' => 'cases']);
        }
        $this->findOr404('loans', (int)$c['loan_id']);
        $assignee = (int)post('assigned_to') ?: null;
        if ($assignee && !DB::value('SELECT id FROM users WHERE id = ? AND tenant_id = ?', [$assignee, $tid])) {
            $assignee = $c['assigned_to'];
        }
        $status = in_array(post('status'), ['open', 'dispute', 'hardship', 'escalated', 'legal', 'closed'], true) ? post('status') : $c['status'];
        $data = ['assigned_to' => $assignee, 'status' => $status, 'priority' => in_array(post('priority'), ['low', 'medium', 'high'], true) ? post('priority') : $c['priority'],
            'next_followup' => preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)post('next_followup')) ? post('next_followup') : null,
            'notes' => mb_substr((string)post('notes'), 0, 5000), 'closed_at' => $status === 'closed' ? date('Y-m-d H:i:s') : null];
        DB::update('recovery_cases', $data, ['id' => $c['id']]);
        Audit::log('recovery_update', 'recovery_case', (int)$c['id'], $c, $data);
        // manual PTP status change
        if ($aid = (int)post('ptp_action_id')) {
            $ps = in_array(post('ptp_status'), ['kept', 'broken', 'pending'], true) ? post('ptp_status') : null;
            if ($ps) {
                DB::query('UPDATE recovery_actions SET ptp_status = ? WHERE id = ? AND tenant_id = ? AND loan_id = ?', [$ps, $aid, $tid, $c['loan_id']]);
            }
        }
        flash('success', 'Case updated.');
        redirect('recovery/case', ['id' => $c['id']]);
    }
}
