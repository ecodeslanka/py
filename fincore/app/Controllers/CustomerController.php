<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Audit;
use App\Core\Auth;
use App\Core\DB;
use App\Core\Nic;
use App\Core\Sequence;
use App\Core\Settings;
use App\Core\Upload;
use App\Services\LoanService;

final class CustomerController extends Controller
{
    private const FIELDS = ['title', 'full_name', 'initials', 'preferred_name', 'name_local', 'id_type', 'nic', 'dob', 'gender', 'mobile', 'mobile2', 'email', 'language',
        'perm_address', 'curr_address', 'district', 'ds_division', 'gn_division', 'occupation', 'employer', 'monthly_income', 'monthly_expenses',
        'emergency_name', 'emergency_phone', 'emergency_relation', 'status', 'branch_id', 'officer_id', 'center_id', 'group_id', 'sms_opt_in'];

    public const DISTRICTS = ['Ampara', 'Anuradhapura', 'Badulla', 'Batticaloa', 'Colombo', 'Galle', 'Gampaha', 'Hambantota', 'Jaffna', 'Kalutara', 'Kandy', 'Kegalle', 'Kilinochchi', 'Kurunegala', 'Mannar', 'Matale', 'Matara', 'Monaragala', 'Mullaitivu', 'Nuwara Eliya', 'Polonnaruwa', 'Puttalam', 'Ratnapura', 'Trincomalee', 'Vavuniya'];

    public function index(): void
    {
        Auth::require('customers.view');
        $tid = $this->tid();
        [$w, $p] = Auth::branchScope('c.branch_id');
        $where = "c.tenant_id = ? AND c.deleted_at IS NULL AND $w";
        $params = array_merge([$tid], $p);
        $q = (string)get('q', '');
        if ($q !== '') {
            // Quick search also matches loan numbers
            $loan = DB::row('SELECT customer_id FROM loans WHERE tenant_id = ? AND loan_no = ?', [$tid, $q]);
            if ($loan) {
                redirect('loans/view', ['id' => DB::value('SELECT id FROM loans WHERE tenant_id = ? AND loan_no = ?', [$tid, $q])]);
            }
            $where .= ' AND (c.customer_no = ? OR c.nic = ? OR c.mobile LIKE ? OR c.full_name LIKE ? OR c.preferred_name LIKE ?)';
            $digits = preg_replace('/\D/', '', $q);
            array_push($params, $q, Nic::normalize($q), strlen($digits) >= 4 ? '%' . $digits . '%' : '__none__', "%$q%", "%$q%");
        }
        if ($b = get_int('branch')) {
            $where .= ' AND c.branch_id = ?';
            $params[] = $b;
        }
        if ($s = get('status')) {
            $where .= ' AND c.status = ?';
            $params[] = $s;
        }
        if ($o = get_int('officer')) {
            $where .= ' AND c.officer_id = ?';
            $params[] = $o;
        }
        $page = max(1, get_int('page', 1));
        $per = 50;
        $total = (int)DB::value("SELECT COUNT(*) FROM customers c WHERE $where", $params);
        $rows = DB::all("SELECT c.*, b.name branch_name, u.full_name officer_name,
                (SELECT COUNT(*) FROM loans l WHERE l.customer_id = c.id AND l.status = 'active') active_loans
                FROM customers c JOIN branches b ON b.id = c.branch_id LEFT JOIN users u ON u.id = c.officer_id
                WHERE $where ORDER BY c.id DESC LIMIT $per OFFSET " . (($page - 1) * $per), $params);
        if (get('export') === 'csv') {
            $all = DB::all("SELECT c.customer_no, c.full_name, c.nic, c.mobile, c.district, b.name, c.status, c.created_at FROM customers c JOIN branches b ON b.id = c.branch_id WHERE $where ORDER BY c.id", $params);
            $this->csv('customers', ['Customer No', 'Name', 'NIC', 'Mobile', 'District', 'Branch', 'Status', 'Registered'], $all);
        }
        if (count($rows) === 1 && $q !== '' && $page === 1) {
            redirect('customers/view', ['id' => $rows[0]['id']]);
        }
        $this->render('customers/index', ['title' => t('menu.customers'), 'rows' => $rows, 'total' => $total, 'page' => $page, 'per' => $per, 'q' => $q, 'branches' => $this->branchOptions(), 'officers' => $this->officers()]);
    }

    public function create(): void
    {
        Auth::require('customers.create');
        if (is_post()) {
            $this->save(null);
        }
        $this->render('customers/form', ['title' => t('menu.new_customer'), 'c' => ['branch_id' => Auth::user()['primary_branch_id'], 'officer_id' => Auth::id(), 'language' => 'en', 'id_type' => 'nic', 'status' => 'active', 'sms_opt_in' => 1, 'center_id' => get_int('center_id') ?: null] + array_fill_keys(self::FIELDS, ''), 'branches' => $this->branchOptions(), 'officers' => $this->officers()] + $this->centerData());
    }

    public function edit(): void
    {
        Auth::require('customers.edit');
        $c = $this->findOr404('customers', get_int('id'));
        if (is_post()) {
            $this->save($c);
        }
        $this->render('customers/form', ['title' => 'Edit customer', 'c' => $c, 'branches' => $this->branchOptions(), 'officers' => $this->officers()] + $this->centerData());
    }

    /** Centers and their groups the user can assign customers to. */
    private function centerData(): array
    {
        [$w, $p] = Auth::branchScope('ce.branch_id');
        $centers = DB::all("SELECT ce.id, ce.code, ce.name, ce.branch_id FROM centers ce WHERE ce.tenant_id = ? AND ce.status = 'active' AND $w ORDER BY ce.name", array_merge([$this->tid()], $p));
        $ids = array_column($centers, 'id');
        $groups = $ids ? DB::all("SELECT id, center_id, code, name FROM customer_groups WHERE status = 'active' AND center_id IN (" . implode(',', array_map('intval', $ids)) . ') ORDER BY code') : [];
        return ['centers' => $centers, 'groups' => $groups];
    }

    private function save(?array $existing): void
    {
        $tid = $this->tid();
        $d = [];
        foreach (self::FIELDS as $f) {
            $v = $_POST[$f] ?? null;
            $d[$f] = is_string($v) ? trim($v) : $v;
            if ($d[$f] === '') {
                $d[$f] = null;
            }
        }
        $d['sms_opt_in'] = isset($_POST['sms_opt_in']) ? 1 : 0;
        $d['status'] = in_array($d['status'], ['active', 'inactive', 'blacklisted'], true) ? $d['status'] : 'active';
        $d['id_type'] = in_array($d['id_type'], ['nic', 'passport', 'driving_licence', 'other'], true) ? $d['id_type'] : 'nic';
        $d['language'] = in_array($d['language'], ['en', 'si', 'ta'], true) ? $d['language'] : 'en';
        $d['gender'] = in_array($d['gender'], ['male', 'female', 'other'], true) ? $d['gender'] : null;
        $errors = [];
        if (!$d['full_name']) {
            $errors[] = 'Full name is required.';
        }
        if (!$d['mobile'] || !preg_match('/^(?:\+?94|0)?7\d{8}$/', preg_replace('/[\s-]/', '', $d['mobile']))) {
            $errors[] = 'A valid Sri Lankan mobile number is required (e.g. 0771234567).';
        }
        if (!$d['branch_id'] || !Auth::canAccessBranch($d['branch_id']) || !DB::value('SELECT id FROM branches WHERE id = ? AND tenant_id = ?', [$d['branch_id'], $tid])) {
            $errors[] = 'Select a valid branch.';
        }
        if ($d['officer_id'] && !DB::value('SELECT id FROM users WHERE id = ? AND tenant_id = ?', [$d['officer_id'], $tid])) {
            $d['officer_id'] = null;
        }
        $d['center_id'] = $d['center_id'] ? (int)$d['center_id'] : null;
        $d['group_id'] = $d['group_id'] ? (int)$d['group_id'] : null;
        if ($d['center_id']) {
            $ctr = DB::row("SELECT id, branch_id FROM centers WHERE id = ? AND tenant_id = ? AND status = 'active'", [$d['center_id'], $tid]);
            if (!$ctr || !Auth::canAccessBranch($ctr['branch_id'])) {
                $errors[] = 'Select a valid center.';
            } elseif ((int)$ctr['branch_id'] !== (int)$d['branch_id']) {
                $errors[] = 'The center belongs to a different branch than the customer.';
            }
        }
        if ($d['group_id'] && (!$d['center_id'] || !DB::value('SELECT id FROM customer_groups WHERE id = ? AND center_id = ? AND tenant_id = ?', [$d['group_id'], $d['center_id'], $tid]))) {
            $d['group_id'] = null;
        }
        foreach (['monthly_income', 'monthly_expenses'] as $m) {
            if ($d[$m] !== null && !is_numeric(str_replace(',', '', $d[$m]))) {
                $errors[] = 'Income and expenses must be numbers.';
            } elseif ($d[$m] !== null) {
                $d[$m] = str_replace(',', '', $d[$m]);
            }
        }
        if ($d['nic']) {
            $d['nic'] = Nic::normalize($d['nic']);
            if ($d['id_type'] === 'nic') {
                $parsed = Nic::parse($d['nic']);
                $mode = Settings::get($tid, 'nic_validation');
                if (!$parsed && $mode === 'strict' && empty($_POST['nic_override'])) {
                    $errors[] = 'NIC number format is invalid. Tick "authorised exception" to save anyway.';
                }
                if ($parsed) {
                    $d['dob'] = $d['dob'] ?: $parsed['dob'];
                    $d['gender'] = $d['gender'] ?: $parsed['gender'];
                }
            }
            $dupNic = DB::value('SELECT customer_no FROM customers WHERE tenant_id = ? AND nic = ? AND deleted_at IS NULL AND id <> ?', [$tid, $d['nic'], $existing['id'] ?? 0]);
            if ($dupNic && empty($_POST['dup_override'])) {
                $errors[] = "A customer with this NIC already exists ($dupNic). Tick \"reviewed duplicate warning\" to continue.";
            }
        } elseif ($d['id_type'] === 'nic') {
            $errors[] = 'NIC number is required (or choose another ID type).';
        }
        if ($d['dob'] && !strtotime($d['dob'])) {
            $d['dob'] = null;
        }
        if ($errors) {
            foreach ($errors as $er) {
                flash('danger', $er);
            }
            keep_old($_POST);
            redirect_back();
        }
        clear_old();
        if ($existing) {
            $d['updated_at'] = date('Y-m-d H:i:s');
            DB::update('customers', $d, ['id' => $existing['id'], 'tenant_id' => $tid]);
            $changed = array_filter($d, fn($v, $k) => (string)($existing[$k] ?? '') !== (string)$v && $k !== 'updated_at', ARRAY_FILTER_USE_BOTH);
            Audit::log('customer_updated', 'customer', $existing['id'], array_intersect_key($existing, $changed), $changed);
            flash('success', 'Customer updated.');
            redirect('customers/view', ['id' => $existing['id']]);
        }
        $d['tenant_id'] = $tid;
        $d['customer_no'] = Sequence::forTenant($tid, 'customer');
        $d['created_by'] = Auth::id();
        $id = DB::insert('customers', $d);
        if (!empty($_POST['dup_override'])) {
            Audit::log('duplicate_warning_overridden', 'customer', $id, null, ['nic' => $d['nic'], 'mobile' => $d['mobile']]);
        }
        Audit::log('customer_created', 'customer', $id, null, ['customer_no' => $d['customer_no'], 'name' => $d['full_name']]);
        flash('success', 'Customer ' . $d['customer_no'] . ' registered.');
        redirect('customers/view', ['id' => $id]);
    }

    /** AJAX duplicate check using configurable rules (NIC, mobile, name). */
    public function dupCheck(): void
    {
        Auth::require('customers.view');
        $tid = $this->tid();
        $conds = [];
        $params = [$tid, get_int('exclude')];
        if (Settings::get($tid, 'dup_match_nic') === '1' && ($nic = Nic::normalize((string)get('nic', ''))) !== '') {
            $conds[] = 'nic = ?';
            $params[] = $nic;
        }
        $mob = preg_replace('/\D/', '', (string)get('mobile', ''));
        if (Settings::get($tid, 'dup_match_mobile') === '1' && strlen($mob) >= 9) {
            $conds[] = 'RIGHT(REPLACE(mobile, " ", ""), 9) = ?';
            $params[] = substr($mob, -9);
        }
        if (Settings::get($tid, 'dup_match_name') === '1' && mb_strlen((string)get('name', '')) >= 5) {
            $conds[] = 'full_name = ?';
            $params[] = get('name');
        }
        $nicInfo = null;
        if (get('nic')) {
            $nicInfo = Nic::parse((string)get('nic'));
        }
        $matches = $conds ? DB::all('SELECT id, customer_no, full_name, nic, mobile FROM customers WHERE tenant_id = ? AND id <> ? AND deleted_at IS NULL AND (' . implode(' OR ', $conds) . ') LIMIT 5', $params) : [];
        json_response(['matches' => $matches, 'nic' => $nicInfo, 'nic_valid' => get('nic') ? $nicInfo !== null : null]);
    }

    /** AJAX search used by application/payment forms. */
    public function search(): void
    {
        Auth::require('customers.view');
        $q = (string)get('q', '');
        [$w, $p] = Auth::branchScope('branch_id');
        $rows = DB::all("SELECT id, customer_no, full_name, nic, mobile FROM customers WHERE tenant_id = ? AND deleted_at IS NULL AND $w AND (customer_no LIKE ? OR nic LIKE ? OR mobile LIKE ? OR full_name LIKE ?) ORDER BY full_name LIMIT 15",
            array_merge([$this->tid()], $p, ["%$q%", "%$q%", "%$q%", "%$q%"]));
        json_response($rows);
    }

    public function view(): void
    {
        Auth::require('customers.view');
        $tid = $this->tid();
        $c = $this->findOr404('customers', get_int('id'));
        $c['branch_name'] = DB::value('SELECT name FROM branches WHERE id = ?', [$c['branch_id']]);
        $c['officer_name'] = DB::value('SELECT full_name FROM users WHERE id = ?', [$c['officer_id']]);
        $c['center'] = $c['center_id'] ? DB::row('SELECT id, code, name FROM centers WHERE id = ?', [$c['center_id']]) : null;
        $c['group_name'] = $c['group_id'] ? DB::value('SELECT name FROM customer_groups WHERE id = ?', [$c['group_id']]) : null;
        $loans = DB::all('SELECT l.*, p.name product FROM loans l JOIN loan_product_versions v ON v.id = l.product_version_id JOIN loan_products p ON p.id = v.product_id WHERE l.tenant_id = ? AND l.customer_id = ? ORDER BY l.id DESC', [$tid, $c['id']]);
        foreach ($loans as &$l) {
            $l['pos'] = LoanService::position((int)$l['id']);
        }
        unset($l);
        $apps = DB::all('SELECT a.*, p.name product FROM loan_applications a JOIN loan_products p ON p.id = a.product_id WHERE a.tenant_id = ? AND a.customer_id = ? ORDER BY a.id DESC', [$tid, $c['id']]);
        $docs = Auth::can('customers.documents') ? DB::all('SELECT d.*, u.full_name uploader FROM customer_documents d LEFT JOIN users u ON u.id = d.uploaded_by WHERE d.tenant_id = ? AND d.customer_id = ? ORDER BY d.id DESC', [$tid, $c['id']]) : [];
        $notes = DB::all('SELECT n.*, u.full_name author FROM customer_notes n LEFT JOIN users u ON u.id = n.created_by WHERE n.tenant_id = ? AND n.customer_id = ?' . (Auth::can('customers.notes_restricted') ? '' : ' AND n.is_restricted = 0') . ' ORDER BY n.id DESC', [$tid, $c['id']]);
        $guarantees = DB::all('SELECT g.*, a.application_no, lg.relationship FROM guarantors g JOIN loan_guarantors lg ON lg.guarantor_id = g.id JOIN loan_applications a ON a.id = lg.application_id WHERE g.tenant_id = ? AND (g.customer_id = ? OR (g.nic IS NOT NULL AND g.nic = ?))', [$tid, $c['id'], $c['nic']]);
        $txns = DB::all("SELECT t.*, l.loan_no FROM loan_transactions t JOIN loans l ON l.id = t.loan_id WHERE t.tenant_id = ? AND l.customer_id = ? ORDER BY t.id DESC LIMIT 50", [$tid, $c['id']]);
        $comms = DB::all('SELECT * FROM sms_logs WHERE tenant_id = ? AND customer_id = ? ORDER BY id DESC LIMIT 30', [$tid, $c['id']]);
        $recovery = DB::all('SELECT ra.*, l.loan_no, u.full_name by_name FROM recovery_actions ra JOIN loans l ON l.id = ra.loan_id LEFT JOIN users u ON u.id = ra.user_id WHERE ra.tenant_id = ? AND l.customer_id = ? ORDER BY ra.id DESC LIMIT 30', [$tid, $c['id']]);
        $photo = DB::row("SELECT id FROM customer_documents WHERE tenant_id = ? AND customer_id = ? AND doc_type = 'photo' AND mime LIKE 'image/%' ORDER BY id DESC LIMIT 1", [$tid, $c['id']]);
        Audit::log('customer_viewed', 'customer', $c['id']);
        $this->render('customers/view', compact('c', 'loans', 'apps', 'docs', 'notes', 'guarantees', 'txns', 'comms', 'recovery', 'photo') + ['title' => $c['full_name']]);
    }

    public function upload(): void
    {
        Auth::require('customers.documents');
        $this->requirePost();
        $c = $this->findOr404('customers', get_int('id'));
        try {
            $meta = Upload::store($_FILES['file'] ?? [], $this->tid());
            $type = preg_replace('/[^a-z_]/', '', (string)post('doc_type', 'other')) ?: 'other';
            $docId = DB::insert('customer_documents', ['tenant_id' => $this->tid(), 'customer_id' => $c['id'], 'doc_type' => $type, 'uploaded_by' => Auth::id()] + $meta);
            Audit::log('document_uploaded', 'customer_document', $docId, null, ['customer' => $c['customer_no'], 'type' => $type]);
            flash('success', 'Document uploaded.');
        } catch (\RuntimeException $e) {
            flash('danger', $e->getMessage());
        }
        redirect('customers/view', ['id' => $c['id'], 'tab' => 'docs']);
    }

    /** Stream a document after tenant + permission checks (files are never publicly addressable). */
    public function doc(): void
    {
        Auth::require('customers.documents');
        $d = DB::row('SELECT * FROM customer_documents WHERE id = ? AND tenant_id = ?', [get_int('id'), $this->tid()]);
        if (!$d) {
            http_response_code(404);
            exit('Not found');
        }
        if ($d['customer_id']) {
            $branch = DB::value('SELECT branch_id FROM customers WHERE id = ?', [$d['customer_id']]);
            if (!Auth::canAccessBranch($branch)) {
                http_response_code(403);
                exit('Forbidden');
            }
        }
        if (($d['storage'] ?? 'local') === 'r2') {
            // Kept in the private R2 bucket: send the browser a link that works for 5 minutes.
            if (get('inline') !== '1') {
                Audit::log('document_downloaded', 'customer_document', $d['id']);
            }
            try {
                $link = \App\Services\CdnService::documentLink($d, (bool)get('download'));
            } catch (\Throwable $e) {
                error_log('[cdn] ' . $e->getMessage());
                http_response_code(503);
                exit('The file storage is not available right now.');
            }
            header('Cache-Control: private, no-store');
            header('Location: ' . $link);
            exit;
        }
        $path = Upload::path($this->tid(), $d['stored_name']);
        if (!is_file($path)) {
            http_response_code(404);
            exit('File missing');
        }
        if (get('inline') !== '1') {
            Audit::log('document_downloaded', 'customer_document', $d['id']);
        }
        header('Content-Type: ' . $d['mime']);
        header('Content-Length: ' . filesize($path));
        header('Content-Disposition: ' . (get('download') ? 'attachment' : 'inline') . '; filename="' . preg_replace('/[^\w.\-]/', '_', $d['original_name']) . '"');
        header('Cache-Control: private, no-store');
        readfile($path);
        exit;
    }

    public function verifyDoc(): void
    {
        Auth::require('customers.documents');
        $this->requirePost();
        $d = DB::row('SELECT * FROM customer_documents WHERE id = ? AND tenant_id = ?', [get_int('id'), $this->tid()]);
        if ($d) {
            DB::update('customer_documents', ['verified' => 1, 'verified_by' => Auth::id()], ['id' => $d['id']]);
            Audit::log('document_verified', 'customer_document', $d['id']);
            flash('success', 'Document marked as verified.');
        }
        redirect_back();
    }

    public function note(): void
    {
        Auth::require('customers.view');
        $this->requirePost();
        $c = $this->findOr404('customers', get_int('id'));
        $note = trim((string)post('note'));
        if ($note !== '') {
            $restricted = isset($_POST['is_restricted']) && Auth::can('customers.notes_restricted') ? 1 : 0;
            DB::insert('customer_notes', ['tenant_id' => $this->tid(), 'customer_id' => $c['id'], 'note' => mb_substr($note, 0, 5000), 'is_restricted' => $restricted, 'created_by' => Auth::id()]);
            flash('success', 'Note added.');
        }
        redirect('customers/view', ['id' => $c['id'], 'tab' => 'notes']);
    }
}
