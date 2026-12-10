<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Audit;
use App\Core\Auth;
use App\Core\DB;
use App\Core\Money;
use App\Core\Sequence;
use App\Services\AccountingService;
use App\Services\CenterService;
use App\Services\LoanService;

/**
 * Centers (kendras) -> customer groups -> members, and center (group) collection:
 * load a whole center, see every member's installment and post all payments in one submit.
 */
final class CenterController extends Controller
{
    public const DAYS = [1 => 'Monday', 2 => 'Tuesday', 3 => 'Wednesday', 4 => 'Thursday', 5 => 'Friday', 6 => 'Saturday', 7 => 'Sunday'];

    public function index(): void
    {
        Auth::require('centers.view');
        $tid = $this->tid();
        [$w, $p] = Auth::branchScope('ce.branch_id');
        $where = "ce.tenant_id = ? AND $w";
        $params = array_merge([$tid], $p);
        if ($b = get_int('branch')) {
            $where .= ' AND ce.branch_id = ?';
            $params[] = $b;
        }
        if ($o = get_int('officer')) {
            $where .= ' AND ce.officer_id = ?';
            $params[] = $o;
        }
        if ($d = get_int('day')) {
            $where .= ' AND ce.meeting_day = ?';
            $params[] = $d;
        }
        if (get('today')) {
            $where .= ' AND ce.meeting_day = ?';
            $params[] = (int)date('N');
        }
        $status = (string)get('status', 'active');
        if ($status !== 'all') {
            $where .= ' AND ce.status = ?';
            $params[] = $status === 'inactive' ? 'inactive' : 'active';
        }
        if ($q = trim((string)get('q'))) {
            $where .= ' AND (ce.code LIKE ? OR ce.name LIKE ? OR ce.village LIKE ?)';
            array_push($params, "%$q%", "%$q%", "%$q%");
        }
        $rows = DB::all("SELECT ce.*, b.name branch_name, u.full_name officer_name,
                (SELECT COUNT(*) FROM customer_groups g WHERE g.center_id = ce.id AND g.status = 'active') groups_count,
                (SELECT COUNT(*) FROM customers c WHERE c.center_id = ce.id AND c.deleted_at IS NULL AND c.status = 'active') members,
                (SELECT COUNT(*) FROM loans l JOIN customers c ON c.id = l.customer_id WHERE c.center_id = ce.id AND l.status = 'active') active_loans,
                (SELECT COALESCE(SUM(s.principal_due + s.interest_due + s.fee_due + s.penalty_due - s.principal_paid - s.interest_paid - s.fee_paid - s.penalty_paid - s.interest_waived),0)
                   FROM loan_schedules s JOIN loan_schedule_versions sv ON sv.id = s.version_id AND sv.is_current = 1 JOIN loans l ON l.id = s.loan_id JOIN customers c ON c.id = l.customer_id
                   WHERE c.center_id = ce.id AND l.status = 'active') outstanding
            FROM centers ce JOIN branches b ON b.id = ce.branch_id LEFT JOIN users u ON u.id = ce.officer_id
            WHERE $where ORDER BY ce.meeting_day IS NULL, ce.meeting_day, ce.meeting_time, ce.name", $params);
        if (get('export') === 'csv') {
            $this->csv('centers', ['Code', 'Center', 'Village', 'Branch', 'Officer', 'Meeting day', 'Time', 'Groups', 'Members', 'Active loans', 'Outstanding', 'Status'],
                array_map(fn($r) => [$r['code'], $r['name'], $r['village'], $r['branch_name'], $r['officer_name'], self::DAYS[(int)$r['meeting_day']] ?? '', $r['meeting_time'], $r['groups_count'], $r['members'], $r['active_loans'], $r['outstanding'], $r['status']], $rows));
        }
        $this->render('centers/index', ['title' => t('menu.centers'), 'rows' => $rows, 'branches' => $this->branchOptions(), 'officers' => $this->officers(), 'status' => $status]);
    }

    public function edit(): void
    {
        Auth::require('centers.manage');
        $tid = $this->tid();
        $id = get_int('id');
        $c = $id ? $this->findOr404('centers', $id) : ['id' => null, 'branch_id' => Auth::user()['primary_branch_id'] ?? null, 'officer_id' => Auth::id(), 'code' => '', 'name' => '', 'village' => '', 'address' => '', 'meeting_day' => null, 'meeting_time' => null, 'leader_name' => '', 'leader_phone' => '', 'status' => 'active'];
        if (is_post()) {
            $d = [
                'branch_id' => (int)post('branch_id'), 'officer_id' => (int)post('officer_id') ?: null,
                'code' => strtoupper(trim((string)post('code'))), 'name' => trim((string)post('name')),
                'village' => trim((string)post('village')) ?: null, 'address' => trim((string)post('address')) ?: null,
                'meeting_day' => (int)post('meeting_day') ?: null, 'meeting_time' => preg_match('/^\d{2}:\d{2}$/', (string)post('meeting_time')) ? post('meeting_time') : null,
                'leader_name' => trim((string)post('leader_name')) ?: null, 'leader_phone' => trim((string)post('leader_phone')) ?: null,
                'status' => post('status') === 'inactive' ? 'inactive' : 'active',
            ];
            $err = null;
            if ($d['name'] === '') {
                $err = 'Center name is required.';
            } elseif (!$d['branch_id'] || !Auth::canAccessBranch($d['branch_id']) || !DB::value('SELECT id FROM branches WHERE id = ? AND tenant_id = ?', [$d['branch_id'], $tid])) {
                $err = 'Select a valid branch.';
            } elseif ($d['meeting_day'] !== null && !isset(self::DAYS[$d['meeting_day']])) {
                $err = 'Invalid meeting day.';
            }
            if ($d['officer_id'] && !DB::value('SELECT id FROM users WHERE id = ? AND tenant_id = ?', [$d['officer_id'], $tid])) {
                $d['officer_id'] = null;
            }
            if (!$err && $d['code'] === '') {
                $d['code'] = Sequence::next($tid, 'center', 'CTR', 4);
            }
            if (!$err && !preg_match('/^[A-Z0-9-]{1,30}$/', $d['code'])) {
                $err = 'Center code may contain letters, numbers and dashes only.';
            }
            if (!$err && DB::value('SELECT id FROM centers WHERE tenant_id = ? AND code = ? AND id <> ?', [$tid, $d['code'], $id])) {
                $err = 'Another center already uses this code.';
            }
            if ($err) {
                flash('danger', $err);
                $c = array_merge($c, $d);
            } else {
                if ($id) {
                    DB::update('centers', $d, ['id' => $id, 'tenant_id' => $tid]);
                    Audit::log('center_updated', 'center', $id, null, $d);
                } else {
                    $id = DB::insert('centers', $d + ['tenant_id' => $tid, 'created_by' => Auth::id()]);
                    Audit::log('center_created', 'center', $id, null, $d);
                    // Every center starts with one group so members can be added straight away.
                    DB::insert('customer_groups', ['tenant_id' => $tid, 'center_id' => $id, 'code' => 'G1', 'name' => 'Group 1']);
                }
                flash('success', 'Center saved.');
                redirect('centers/view', ['id' => $id]);
            }
        }
        $this->render('centers/edit', ['title' => $id ? 'Edit center' : 'New center', 'c' => $c, 'branches' => $this->branchOptions(), 'officers' => $this->officers()]);
    }

    public function show(): void
    {
        Auth::require('centers.view');
        $tid = $this->tid();
        $c = $this->findOr404('centers', get_int('id'));
        $c['branch_name'] = DB::value('SELECT name FROM branches WHERE id = ?', [$c['branch_id']]);
        $c['officer_name'] = $c['officer_id'] ? DB::value('SELECT full_name FROM users WHERE id = ?', [$c['officer_id']]) : null;
        $groups = DB::all('SELECT g.*, lc.full_name leader_name FROM customer_groups g LEFT JOIN customers lc ON lc.id = g.leader_customer_id WHERE g.center_id = ? AND g.tenant_id = ? ORDER BY g.code', [$c['id'], $tid]);
        $members = DB::all("SELECT c.id, c.customer_no, c.full_name, c.nic, c.mobile, c.group_id, c.status,
                (SELECT COUNT(*) FROM loans l WHERE l.customer_id = c.id AND l.status = 'active') active_loans
            FROM customers c WHERE c.tenant_id = ? AND c.center_id = ? AND c.deleted_at IS NULL ORDER BY c.full_name", [$tid, $c['id']]);
        $sheet = CenterService::sheet($tid, (int)$c['id'], today());
        $batches = DB::all('SELECT b.*, u.full_name collector FROM center_collections b LEFT JOIN users u ON u.id = b.collected_by WHERE b.tenant_id = ? AND b.center_id = ? ORDER BY b.id DESC LIMIT 10', [$tid, $c['id']]);
        $this->render('centers/view', ['title' => $c['name'], 'c' => $c, 'groups' => $groups, 'members' => $members, 'sheet' => $sheet, 'batches' => $batches]);
    }

    /** POST: add / rename / deactivate a group. */
    public function group(): void
    {
        Auth::require('centers.manage');
        $this->requirePost();
        $tid = $this->tid();
        $c = $this->findOr404('centers', get_int('center_id') ?: (int)post('center_id'));
        $gid = (int)post('group_id');
        $name = trim((string)post('name'));
        $code = strtoupper(trim((string)post('code')));
        $leader = (int)post('leader_customer_id') ?: null;
        if ($leader && !DB::value('SELECT id FROM customers WHERE id = ? AND tenant_id = ? AND center_id = ?', [$leader, $tid, $c['id']])) {
            $leader = null;
        }
        if ($gid) {
            $g = DB::row('SELECT * FROM customer_groups WHERE id = ? AND center_id = ? AND tenant_id = ?', [$gid, $c['id'], $tid]);
            if (!$g) {
                flash('danger', 'Group not found.');
                redirect('centers/view', ['id' => $c['id']]);
            }
            $upd = ['leader_customer_id' => $leader, 'status' => post('status') === 'inactive' ? 'inactive' : 'active'];
            if ($name !== '') {
                $upd['name'] = mb_substr($name, 0, 150);
            }
            DB::update('customer_groups', $upd, ['id' => $gid]);
            Audit::log('group_updated', 'customer_group', $gid, $g, $upd);
            flash('success', 'Group updated.');
        } else {
            $n = (int)DB::value('SELECT COUNT(*) FROM customer_groups WHERE center_id = ?', [$c['id']]) + 1;
            $code = $code !== '' && preg_match('/^[A-Z0-9-]{1,30}$/', $code) ? $code : 'G' . $n;
            while (DB::value('SELECT id FROM customer_groups WHERE center_id = ? AND code = ?', [$c['id'], $code])) {
                $code = 'G' . (++$n);
            }
            $gid = DB::insert('customer_groups', ['tenant_id' => $tid, 'center_id' => $c['id'], 'code' => $code, 'name' => $name !== '' ? mb_substr($name, 0, 150) : 'Group ' . $n, 'leader_customer_id' => $leader]);
            Audit::log('group_created', 'customer_group', $gid, null, ['center' => $c['code'], 'code' => $code]);
            flash('success', 'Group added.');
        }
        redirect('centers/view', ['id' => $c['id']]);
    }

    /** POST: add a customer (by number / NIC / mobile) to a group, move a member, or remove a member. */
    public function member(): void
    {
        Auth::require('centers.manage');
        $this->requirePost();
        $tid = $this->tid();
        $c = $this->findOr404('centers', (int)post('center_id'));
        $do = (string)post('do');
        $groupId = (int)post('group_id') ?: null;
        if ($groupId && !DB::value('SELECT id FROM customer_groups WHERE id = ? AND center_id = ? AND tenant_id = ?', [$groupId, $c['id'], $tid])) {
            $groupId = null;
        }
        if ($do === 'add') {
            $q = trim((string)post('customer'));
            $cust = $q === '' ? null : DB::row('SELECT * FROM customers WHERE tenant_id = ? AND deleted_at IS NULL AND (customer_no = ? OR nic = ? OR mobile = ? OR id = ?) LIMIT 1', [$tid, $q, strtoupper($q), $q, ctype_digit($q) ? (int)$q : 0]);
            if (!$cust || !Auth::canAccessBranch($cust['branch_id'])) {
                flash('danger', 'Customer not found. Search by customer number, NIC or mobile.');
            } elseif ($cust['center_id'] && (int)$cust['center_id'] !== (int)$c['id'] && !post('move')) {
                $other = DB::value('SELECT name FROM centers WHERE id = ?', [$cust['center_id']]);
                flash('warning', "{$cust['full_name']} is already a member of center \"$other\". Tick \"move from another center\" to transfer them.");
            } else {
                DB::update('customers', ['center_id' => $c['id'], 'group_id' => $groupId], ['id' => $cust['id']]);
                Audit::log('center_member_added', 'customer', $cust['id'], ['center_id' => $cust['center_id'], 'group_id' => $cust['group_id']], ['center_id' => $c['id'], 'group_id' => $groupId]);
                flash('success', "{$cust['full_name']} added to {$c['name']}.");
            }
        } elseif ($do === 'move' || $do === 'remove') {
            $cust = DB::row('SELECT * FROM customers WHERE id = ? AND tenant_id = ? AND center_id = ?', [(int)post('customer_id'), $tid, $c['id']]);
            if ($cust) {
                $new = $do === 'move' ? ['group_id' => $groupId] : ['center_id' => null, 'group_id' => null];
                DB::update('customers', $new, ['id' => $cust['id']]);
                if ($do === 'remove') {
                    DB::query('UPDATE customer_groups SET leader_customer_id = NULL WHERE leader_customer_id = ?', [$cust['id']]);
                }
                Audit::log($do === 'move' ? 'center_member_moved' : 'center_member_removed', 'customer', $cust['id'], ['center_id' => $cust['center_id'], 'group_id' => $cust['group_id']], $new);
                flash('success', $do === 'move' ? 'Member moved.' : 'Member removed from center.');
            }
        }
        redirect('centers/view', ['id' => $c['id']]);
    }

    /** Meetings scheduled for a day (default today) with expected collection. */
    public function meetings(): void
    {
        Auth::require('centers.view');
        $tid = $this->tid();
        $date = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)get('date')) ? get('date') : today();
        $dow = (int)date('N', strtotime($date));
        [$w, $p] = Auth::branchScope('ce.branch_id');
        $params = array_merge([$tid, $dow], $p);
        $extra = '';
        if (get('mine')) {
            $extra = ' AND ce.officer_id = ?';
            $params[] = Auth::id();
        }
        $centers = DB::all("SELECT ce.*, b.name branch_name, u.full_name officer_name FROM centers ce JOIN branches b ON b.id = ce.branch_id LEFT JOIN users u ON u.id = ce.officer_id
            WHERE ce.tenant_id = ? AND ce.status = 'active' AND ce.meeting_day = ? AND $w $extra ORDER BY ce.meeting_time, ce.name", $params);
        foreach ($centers as &$ce) {
            $s = CenterService::sheet($tid, (int)$ce['id'], $date);
            $ce['expected'] = $s['totals']['suggested'];
            $ce['loans'] = $s['totals']['loans'];
            $ce['collected'] = (int)Money::toCents((string)DB::value("SELECT COALESCE(SUM(total_amount),0) FROM center_collections WHERE tenant_id = ? AND center_id = ? AND collection_date = ?", [$tid, $ce['id'], $date]));
        }
        unset($ce);
        $this->render('centers/meetings', ['title' => t('menu.center_meetings'), 'centers' => $centers, 'date' => $date, 'dayName' => self::DAYS[$dow]]);
    }

    /**
     * Cashier center collection: GET loads the whole center with each member's installment prefilled;
     * POST posts every non-zero amount as a receipt under one collection batch (idempotent).
     */
    public function collect(): void
    {
        Auth::require('centers.collect');
        Auth::require('payments.create');
        $tid = $this->tid();
        $date = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)(post('date') ?? get('date'))) ? (string)(post('date') ?? get('date')) : today();
        $centerId = get_int('id') ?: (int)post('center_id');
        if (!$centerId) {
            // Center picker
            [$w, $p] = Auth::branchScope('ce.branch_id');
            $list = DB::all("SELECT ce.id, ce.code, ce.name, ce.village, ce.meeting_day, ce.meeting_time, u.full_name officer_name FROM centers ce LEFT JOIN users u ON u.id = ce.officer_id
                WHERE ce.tenant_id = ? AND ce.status = 'active' AND $w ORDER BY (ce.meeting_day = ?) DESC, ce.name", array_merge([$tid], $p, [(int)date('N')]));
            $this->render('centers/pick', ['title' => t('menu.center_collect'), 'list' => $list]);
            return;
        }
        $c = $this->findOr404('centers', $centerId);
        if (is_post()) {
            $amounts = is_array($_POST['amount'] ?? null) ? $_POST['amount'] : [];
            $present = is_array($_POST['present'] ?? null) ? $_POST['present'] : [];
            try {
                $res = CenterService::post($tid, $c, $date, $amounts, [
                    'key' => (string)post('idempotency_key'), 'source' => 'cashier', 'cash_account_id' => (int)post('cash_account_id'),
                    'note' => mb_substr(trim((string)post('note')), 0, 255) ?: null, 'attendance' => count($present) ?: null,
                ]);
                if ($res['duplicate']) {
                    flash('info', 'This collection was already posted (batch ' . $res['batch_no'] . '). Nothing was posted twice.');
                    redirect('centers/batch', ['id' => $res['batch_id']]);
                }
                if ($res['failed']) {
                    flash('warning', count($res['failed']) . ' payment(s) could not be posted: ' . implode('; ', array_slice($res['failed'], 0, 5)));
                }
                flash('success', $res['posted'] . ' payment(s) posted under batch ' . $res['batch_no'] . ' totalling ' . Money::format($res['total']) . '.');
                redirect('centers/batch', ['id' => $res['batch_id']]);
            } catch (\RuntimeException $e) {
                flash('danger', $e->getMessage());
            }
        }
        $sheet = CenterService::sheet($tid, (int)$c['id'], $date);
        $this->render('centers/collect', ['title' => t('menu.center_collect') . ' · ' . $c['name'], 'c' => $c, 'sheet' => $sheet, 'date' => $date, 'cashAccounts' => AccountingService::cashAccounts($tid)]);
    }

    public function batch(): void
    {
        Auth::require('centers.view');
        $tid = $this->tid();
        $b = $this->findOr404('center_collections', get_int('id'));
        $c = DB::row('SELECT * FROM centers WHERE id = ?', [$b['center_id']]);
        $b['collector'] = DB::value('SELECT full_name FROM users WHERE id = ?', [$b['collected_by']]);
        $txns = DB::all("SELECT t.id, t.txn_no, t.amount, t.is_reversed, l.loan_no, c.full_name, c.customer_no, g.name group_name
            FROM loan_transactions t JOIN loans l ON l.id = t.loan_id JOIN customers c ON c.id = l.customer_id LEFT JOIN customer_groups g ON g.id = c.group_id
            WHERE t.tenant_id = ? AND t.collection_batch_id = ? ORDER BY g.code, c.full_name", [$tid, $b['id']]);
        $layout = get('print') ? 'print_layout' : 'layout';
        \App\Core\View::render('centers/batch', ['title' => 'Center collection ' . $b['batch_no'], 'b' => $b, 'c' => $c, 'txns' => $txns, 'print' => (bool)get('print'), 'tenant' => DB::row('SELECT name FROM tenants WHERE id = ?', [$tid])], $layout);
    }

    /** Printable center meeting / collection sheet (for officers to take to the meeting). */
    public function sheet(): void
    {
        Auth::require('centers.view');
        $tid = $this->tid();
        $c = $this->findOr404('centers', get_int('id'));
        $date = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)get('date')) ? get('date') : today();
        $c['officer_name'] = $c['officer_id'] ? DB::value('SELECT full_name FROM users WHERE id = ?', [$c['officer_id']]) : '';
        $c['branch_name'] = DB::value('SELECT name FROM branches WHERE id = ?', [$c['branch_id']]);
        \App\Core\View::render('centers/sheet', ['title' => 'Center sheet ' . $c['name'], 'c' => $c, 'sheet' => CenterService::sheet($tid, (int)$c['id'], $date), 'date' => $date, 'tenant' => DB::row('SELECT name FROM tenants WHERE id = ?', [$tid])], 'print_layout');
    }

    /** JSON for selects: groups of a center. */
    public function apiGroups(): void
    {
        Auth::require('customers.view');
        $tid = $this->tid();
        $cid = get_int('center_id');
        $center = DB::row('SELECT id, branch_id FROM centers WHERE id = ? AND tenant_id = ?', [$cid, $tid]);
        if (!$center || !Auth::canAccessBranch($center['branch_id'])) {
            json_response(['ok' => true, 'groups' => []]);
        }
        json_response(['ok' => true, 'groups' => DB::all("SELECT id, code, name FROM customer_groups WHERE center_id = ? AND status = 'active' ORDER BY code", [$cid])]);
    }
}
