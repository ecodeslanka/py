<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Audit;
use App\Core\Auth;
use App\Core\DB;
use App\Core\Permissions;
use App\Core\Settings;
use App\Services\TenantService;

final class OrgController extends Controller
{
    private function plan(): array
    {
        return Auth::user()['tenant'] ?? [];
    }

    // ------------------------------------------------------------------ branches
    public function branches(): void
    {
        Auth::require('branches.manage');
        $tid = $this->tid();
        if (is_post()) {
            $id = (int)post('id');
            $data = ['code' => strtoupper(preg_replace('/[^A-Za-z0-9-]/', '', (string)post('code'))), 'name' => mb_substr(trim((string)post('name')), 0, 120),
                'address' => mb_substr((string)post('address'), 0, 255) ?: null, 'phone' => mb_substr((string)post('phone'), 0, 30) ?: null,
                'email' => filter_var(post('email'), FILTER_VALIDATE_EMAIL) ?: null, 'status' => post('status') === 'inactive' ? 'inactive' : 'active'];
            try {
                if ($data['code'] === '' || $data['name'] === '') {
                    throw new \RuntimeException('Branch code and name are required.');
                }
                if ($id) {
                    $old = $this->findOr404('branches', $id, null);
                    if ($data['status'] === 'inactive' && DB::value("SELECT COUNT(*) FROM loans WHERE branch_id = ? AND status = 'active'", [$id])) {
                        throw new \RuntimeException('A branch with active loans cannot be deactivated.');
                    }
                    DB::update('branches', $data, ['id' => $id, 'tenant_id' => $tid]);
                    Audit::log('branch_update', 'branch', $id, $old, $data);
                    if (($old['status'] ?? '') !== 'active' && $data['status'] === 'active') {
                        \App\Services\BillingService::branchAdded($tid, (string)$data['name']);
                    }
                } else {
                    $max = (int)($this->plan()['max_branches'] ?? 0);
                    $count = (int)DB::value("SELECT COUNT(*) FROM branches WHERE tenant_id = ? AND status = 'active'", [$tid]);
                    if ($max && $count >= $max) {
                        throw new \RuntimeException("Your plan allows $max branch(es). Upgrade your subscription to add more.");
                    }
                    $id = DB::insert('branches', $data + ['tenant_id' => $tid]);
                    Audit::log('branch_create', 'branch', $id, null, $data);
                    if ($inv = \App\Services\BillingService::branchAdded($tid, (string)$data['name'])) {
                        $no = DB::value('SELECT invoice_no FROM subscription_invoices WHERE id = ?', [$inv]);
                        flash('info', "Branch fee invoice $no was added under Subscription & billing.");
                    }
                }
                flash('success', 'Branch saved.');
            } catch (\PDOException $e) {
                flash('danger', 'Branch code already exists.');
            } catch (\RuntimeException $e) {
                flash('danger', $e->getMessage());
            }
            redirect('branches');
        }
        $rows = DB::all("SELECT b.*, (SELECT COUNT(*) FROM customers c WHERE c.branch_id = b.id AND c.deleted_at IS NULL) customers,
                (SELECT COUNT(*) FROM loans l WHERE l.branch_id = b.id AND l.status = 'active') loans,
                (SELECT COUNT(*) FROM user_branches ub WHERE ub.branch_id = b.id) staff
            FROM branches b WHERE b.tenant_id = ? ORDER BY b.code", [$tid]);
        $this->render('org/branches', ['title' => t('menu.branches'), 'rows' => $rows, 'edit' => get_int('edit') ? DB::row('SELECT * FROM branches WHERE id = ? AND tenant_id = ?', [get_int('edit'), $tid]) : null,
            'plan' => $this->plan() + (\App\Services\BillingService::plan((int)($this->plan()['plan_id'] ?? 0) ?: null) ?? [])]);
    }

    // ------------------------------------------------------------------ users
    public function users(): void
    {
        Auth::require('users.manage');
        $tid = $this->tid();
        $rows = DB::all("SELECT u.*, r.name role, (SELECT GROUP_CONCAT(b.code ORDER BY b.code SEPARATOR ', ') FROM user_branches ub JOIN branches b ON b.id = ub.branch_id WHERE ub.user_id = u.id) branch_codes
            FROM users u LEFT JOIN roles r ON r.id = u.role_id WHERE u.tenant_id = ? ORDER BY u.status, u.full_name", [$tid]);
        $this->render('org/users', ['title' => t('menu.users'), 'rows' => $rows, 'plan' => $this->plan()]);
    }

    public function userEdit(): void
    {
        Auth::require('users.manage');
        $tid = $this->tid();
        $id = get_int('id');
        $u = $id ? $this->findOr404('users', $id, null) : null;
        $roles = DB::all('SELECT id, name, slug, all_branches FROM roles WHERE tenant_id = ? ORDER BY name', [$tid]);
        $roleIds = array_map('intval', array_column($roles, 'id'));
        $branchIds = array_map('intval', array_column(DB::all('SELECT id FROM branches WHERE tenant_id = ?', [$tid]), 'id'));

        if (is_post()) {
            $do = post('do', 'save');
            try {
                if ($do === 'reset_password' && $u) {
                    $pw = (string)post('new_password');
                    TenantService::assertPassword($pw);
                    DB::update('users', ['password_hash' => password_hash($pw, PASSWORD_DEFAULT), 'must_change_password' => 1, 'failed_attempts' => 0, 'locked_until' => null], ['id' => $u['id']]);
                    Audit::log('user_password_reset', 'user', (int)$u['id']);
                    flash('success', 'Temporary password set. The user must change it at next login.');
                    redirect('users/edit', ['id' => $u['id']]);
                }
                if ($do === 'reset_mfa' && $u) {
                    DB::update('users', ['totp_enabled' => 0, 'totp_secret' => null], ['id' => $u['id']]);
                    Audit::log('user_mfa_reset', 'user', (int)$u['id']);
                    flash('success', 'Two-factor authentication reset.');
                    redirect('users/edit', ['id' => $u['id']]);
                }
                if ($do === 'unlock' && $u) {
                    DB::update('users', ['failed_attempts' => 0, 'locked_until' => null, 'status' => $u['status'] === 'locked' ? 'active' : $u['status']], ['id' => $u['id']]);
                    Audit::log('user_unlock', 'user', (int)$u['id']);
                    flash('success', 'Account unlocked.');
                    redirect('users/edit', ['id' => $u['id']]);
                }

                $roleId = (int)post('role_id');
                if (!in_array($roleId, $roleIds, true)) {
                    throw new \RuntimeException('Select a role.');
                }
                $data = ['full_name' => mb_substr(trim((string)post('full_name')), 0, 150), 'email' => filter_var(post('email'), FILTER_VALIDATE_EMAIL) ?: null,
                    'phone' => mb_substr((string)post('phone'), 0, 30) ?: null, 'role_id' => $roleId, 'language' => in_array(post('language'), ['en', 'si', 'ta'], true) ? post('language') : 'en',
                    'status' => in_array(post('status'), ['active', 'inactive'], true) ? post('status') : 'active', 'employment_status' => mb_substr((string)post('employment_status'), 0, 40) ?: null,
                    'reports_to' => (int)post('reports_to') ?: null];
                if ($data['full_name'] === '') {
                    throw new \RuntimeException('Full name is required.');
                }
                if ($data['reports_to'] && !DB::value('SELECT id FROM users WHERE id = ? AND tenant_id = ?', [$data['reports_to'], $tid])) {
                    $data['reports_to'] = null;
                }
                $branches = array_values(array_intersect(array_map('intval', (array)post('branches', [])), $branchIds));
                if (!$branches) {
                    throw new \RuntimeException('Assign at least one branch.');
                }
                $adminRole = (int)DB::value("SELECT id FROM roles WHERE tenant_id = ? AND slug = 'company_admin'", [$tid]);
                if ($u) {
                    if ((int)$u['id'] === Auth::id() && $data['status'] !== 'active') {
                        throw new \RuntimeException('You cannot deactivate your own account.');
                    }
                    if ((int)$u['role_id'] === $adminRole && ($roleId !== $adminRole || $data['status'] !== 'active')) {
                        $admins = (int)DB::value("SELECT COUNT(*) FROM users WHERE tenant_id = ? AND role_id = ? AND status = 'active'", [$tid, $adminRole]);
                        if ($admins <= 1) {
                            throw new \RuntimeException('At least one active Company Admin is required.');
                        }
                    }
                } else {
                    $username = trim((string)post('username'));
                    if (!preg_match('/^[A-Za-z0-9_.@-]{4,60}$/', $username)) {
                        throw new \RuntimeException('Username must be 4-60 characters (letters, numbers, . _ - @).');
                    }
                    if (DB::value('SELECT id FROM users WHERE username = ?', [$username])) {
                        throw new \RuntimeException('That username is already taken. Usernames are unique across the whole FINCORE platform.');
                    }
                    $max = (int)($this->plan()['max_users'] ?? 0);
                    if ($max && (int)DB::value("SELECT COUNT(*) FROM users WHERE tenant_id = ? AND status = 'active'", [$tid]) >= $max) {
                        throw new \RuntimeException("Your plan allows $max active user(s). Upgrade your subscription to add more.");
                    }
                    $pw = (string)post('password');
                    TenantService::assertPassword($pw);
                    $data += ['tenant_id' => $tid, 'username' => $username, 'password_hash' => password_hash($pw, PASSWORD_DEFAULT), 'must_change_password' => 1];
                }
                $id = DB::transaction(function () use ($u, $data, $branches, $tid) {
                    if ($u) {
                        DB::update('users', $data, ['id' => $u['id'], 'tenant_id' => $tid]);
                        $id = (int)$u['id'];
                    } else {
                        $id = DB::insert('users', $data);
                    }
                    DB::query('DELETE FROM user_branches WHERE user_id = ?', [$id]);
                    foreach ($branches as $b) {
                        DB::insert('user_branches', ['user_id' => $id, 'branch_id' => $b]);
                    }
                    // per-user overrides: perm[key] = allow|deny|'' (inherit)
                    DB::query('DELETE FROM user_permissions WHERE user_id = ?', [$id]);
                    foreach ((array)post('perm', []) as $key => $v) {
                        if (($v === 'allow' || $v === 'deny') && isset(Permissions::ALL[$key])) {
                            $pid = DB::value('SELECT id FROM permissions WHERE pkey = ?', [$key]);
                            DB::insert('user_permissions', ['user_id' => $id, 'permission_id' => $pid, 'allow' => $v === 'allow' ? 1 : 0]);
                        }
                    }
                    return $id;
                });
                $after = $data;
                unset($after['password_hash']);
                Audit::log($u ? 'user_update' : 'user_create', 'user', $id, $u ? array_diff_key($u, ['password_hash' => 1, 'totp_secret' => 1]) : null, $after + ['branches' => $branches, 'overrides' => array_filter((array)post('perm', []))]);
                flash('success', 'User saved.');
                redirect('users/edit', ['id' => $id]);
            } catch (\RuntimeException $e) {
                keep_old($_POST);
                flash('danger', $e->getMessage());
                redirect('users/edit', $id ? ['id' => $id] : []);
            }
        }
        $ub = $u ? array_map('intval', array_column(DB::all('SELECT branch_id FROM user_branches WHERE user_id = ?', [$u['id']]), 'branch_id')) : [];
        $ov = [];
        if ($u) {
            foreach (DB::all('SELECT p.pkey, up.allow FROM user_permissions up JOIN permissions p ON p.id = up.permission_id WHERE up.user_id = ?', [$u['id']]) as $o) {
                $ov[$o['pkey']] = $o['allow'] ? 'allow' : 'deny';
            }
        }
        $this->render('org/user_edit', ['title' => $u ? 'Edit user' : 'New user', 'u' => $u, 'roles' => $roles, 'branchesAll' => DB::all('SELECT id, code, name FROM branches WHERE tenant_id = ? ORDER BY code', [$tid]),
            'ub' => $ub, 'ov' => $ov, 'officers' => $this->officers()]);
    }

    // ------------------------------------------------------------------ roles
    public function roles(): void
    {
        Auth::require('users.manage');
        $tid = $this->tid();
        $rows = DB::all('SELECT r.*, (SELECT COUNT(*) FROM users u WHERE u.role_id = r.id) users, (SELECT COUNT(*) FROM role_permissions rp WHERE rp.role_id = r.id) perms FROM roles r WHERE r.tenant_id = ? ORDER BY r.name', [$tid]);
        $this->render('org/roles', ['title' => t('menu.roles'), 'rows' => $rows, 'total' => count(Permissions::ALL)]);
    }

    public function roleEdit(): void
    {
        Auth::require('users.manage');
        $tid = $this->tid();
        $id = get_int('id');
        $r = $id ? $this->findOr404('roles', $id, null) : null;
        if (is_post()) {
            if ($r && $r['slug'] === 'company_admin') {
                flash('warning', 'The Company Admin role always has every permission.');
                redirect('roles');
            }
            $name = mb_substr(trim((string)post('name')), 0, 80);
            if ($name === '') {
                flash('danger', 'Role name is required.');
                redirect('roles/edit', $id ? ['id' => $id] : []);
            }
            $data = ['name' => $name, 'all_branches' => post('all_branches') ? 1 : 0, 'approval_limit' => \App\Core\Money::fromCents(max(0, \App\Core\Money::toCents((string)post('approval_limit', '0'))))];
            $keys = array_values(array_intersect((array)post('perms', []), array_keys(Permissions::ALL)));
            $id = DB::transaction(function () use ($r, $data, $keys, $tid, $name) {
                if ($r) {
                    DB::update('roles', $data, ['id' => $r['id'], 'tenant_id' => $tid]);
                    $id = (int)$r['id'];
                } else {
                    $slug = substr(preg_replace('/[^a-z0-9]+/', '_', strtolower($name)), 0, 40) . '_' . substr(bin2hex(random_bytes(3)), 0, 6);
                    $id = DB::insert('roles', $data + ['tenant_id' => $tid, 'slug' => $slug]);
                }
                DB::query('DELETE FROM role_permissions WHERE role_id = ?', [$id]);
                foreach ($keys as $k) {
                    DB::query('INSERT INTO role_permissions (role_id, permission_id) SELECT ?, id FROM permissions WHERE pkey = ?', [$id, $k]);
                }
                return $id;
            });
            Audit::log($r ? 'role_update' : 'role_create', 'role', $id, $r, $data + ['perms' => $keys]);
            flash('success', 'Role saved.');
            redirect('roles');
        }
        $have = $r ? array_column(DB::all('SELECT p.pkey FROM role_permissions rp JOIN permissions p ON p.id = rp.permission_id WHERE rp.role_id = ?', [$r['id']]), 'pkey') : [];
        $this->render('org/role_edit', ['title' => $r ? 'Role: ' . $r['name'] : 'New role', 'r' => $r, 'have' => $have]);
    }

    // ------------------------------------------------------------------ settings
    public function settings(): void
    {
        Auth::require('settings.manage');
        $tid = $this->tid();
        $keys = ['prefix_customer', 'prefix_application', 'prefix_loan', 'prefix_receipt', 'prefix_journal', 'prefix_savings', 'prefix_savings_receipt', 'savings_auto_create', 'reversal_threshold', 'nic_validation', 'dup_match_nic', 'dup_match_mobile', 'dup_match_name',
            'ageing_bands', 'reminder_days_before', 'receipt_footer', 'app_auto_print'];
        if (is_post() && post('do') === 'savings_open_all') {
            if (!\App\Services\SavingsService::enabled($tid)) {
                redirect('settings');
            }
            $n = 0;
            foreach (DB::all('SELECT c.id FROM customers c WHERE c.tenant_id = ? AND c.deleted_at IS NULL AND c.status <> "inactive" AND NOT EXISTS (SELECT 1 FROM savings_accounts s WHERE s.customer_id = c.id AND s.status = "active") ORDER BY c.id', [$tid]) as $c) {
                \App\Services\SavingsService::open($tid, (int)$c['id'], 'bulk');
                $n++;
            }
            flash('success', $n . ' savings account' . ($n === 1 ? '' : 's') . ' opened for customers who did not have one.');
            redirect('settings');
        }
        if (is_post()) {
            $t = DB::row('SELECT * FROM tenants WHERE id = ?', [$tid]);
            $company = ['name' => mb_substr(trim((string)post('name')), 0, 150) ?: $t['name'], 'legal_name' => mb_substr((string)post('legal_name'), 0, 200) ?: null,
                'registration_no' => mb_substr((string)post('registration_no'), 0, 60) ?: null, 'address' => mb_substr((string)post('address'), 0, 255) ?: null,
                'phone' => mb_substr((string)post('phone'), 0, 30) ?: null, 'email' => filter_var(post('email'), FILTER_VALIDATE_EMAIL) ?: null,
                'default_language' => in_array(post('default_language'), ['en', 'si', 'ta'], true) ? post('default_language') : 'en'];
            DB::update('tenants', $company, ['id' => $tid]);
            $safe = fn(array $a) => array_diff_key($a, array_flip(['sms_password', 'sms_token', 'sms_token_exp', 'smtp_password']));
            $before = $safe(Settings::all($tid));
            $savOn = \App\Services\SavingsService::enabled($tid);
            foreach ($keys as $k) {
                if (!$savOn && str_contains($k, 'savings')) {
                    continue; // not on the form while the module is off
                }
                $v = trim((string)post($k, ''));
                if (str_starts_with($k, 'prefix_')) {
                    $v = strtoupper(preg_replace('/[^A-Za-z0-9-]/', '', $v)) ?: Settings::DEFAULTS[$k];
                } elseif (str_starts_with($k, 'dup_match_') || $k === 'app_auto_print' || $k === 'savings_auto_create') {
                    $v = post($k) ? '1' : '0';
                } elseif ($k === 'nic_validation') {
                    $v = in_array($v, ['strict', 'warn', 'off'], true) ? $v : 'strict';
                } elseif ($k === 'reversal_threshold') {
                    $v = \App\Core\Money::fromCents(max(0, \App\Core\Money::toCents($v ?: '0')));
                } elseif ($k === 'reminder_days_before') {
                    $v = (string)max(0, min(15, (int)$v));
                } elseif ($k === 'ageing_bands') {
                    $v = preg_match('/^(\d+-\d+,)*\d+\+$/', str_replace(' ', '', $v)) ? str_replace(' ', '', $v) : Settings::DEFAULTS[$k];
                } else {
                    $v = mb_substr($v, 0, 255);
                }
                Settings::set($tid, $k, $v);
            }
            Audit::log('settings_update', 'tenant', $tid, ['company' => $t, 'settings' => $before], ['company' => $company, 'settings' => $safe(Settings::all($tid))]);
            flash('success', 'Settings saved.');
            redirect('settings');
        }
        $this->render('org/settings', ['title' => t('menu.settings'), 't' => DB::row('SELECT * FROM tenants WHERE id = ?', [$tid]), 's' => Settings::all($tid) + Settings::DEFAULTS,
            'savingsOn' => \App\Services\SavingsService::enabled($tid), 'noSavings' => (int)DB::value('SELECT COUNT(*) FROM customers c WHERE c.tenant_id = ? AND c.deleted_at IS NULL AND NOT EXISTS (SELECT 1 FROM savings_accounts s WHERE s.customer_id = c.id AND s.status = "active")', [$tid])]);
    }

    // ------------------------------------------------------------------ email
    public function email(): void
    {
        Auth::require('settings.manage');
        $tid = $this->tid();
        if (is_post()) {
            if (post('do') === 'test') {
                [$ok, $err] = \App\Services\MailService::send($tid, (string)post('test_email'), 'FINCORE email test', "This is a test email from FINCORE for your company.\n\nIf you received it, email notifications are working.", 'test');
                flash($ok ? 'success' : 'danger', $ok ? 'Test email sent.' : 'Test failed: ' . $err);
                redirect('settings/email');
            }
            Settings::set($tid, 'email_enabled', post('email_enabled') ? '1' : '0');
            Settings::set($tid, 'email_from_name', mb_substr(trim(str_replace(["\r", "\n"], ' ', (string)post('email_from_name'))), 0, 100));
            Settings::set($tid, 'email_reply_to', filter_var(trim((string)post('email_reply_to')), FILTER_VALIDATE_EMAIL) ?: '');
            Settings::set($tid, 'email_own_smtp', post('email_own_smtp') ? '1' : '0');
            if (post('email_own_smtp')) {
                AdminController::saveSmtp(fn($k, $v) => Settings::set($tid, $k, $v));
            }
            Audit::log('email_settings', 'tenant', $tid, null, ['enabled' => post('email_enabled') ? 1 : 0, 'own_smtp' => post('email_own_smtp') ? 1 : 0, 'host' => post('smtp_host')]);
            flash('success', 'Email settings saved.');
            redirect('settings/email');
        }
        $s = Settings::all($tid);
        foreach (\App\Services\MailService::KEYS as $k) {
            $s[$k] = (string)($s[$k] ?? '');
        }
        $logs = DB::all('SELECT * FROM email_logs WHERE tenant_id = ? ORDER BY id DESC LIMIT 30', [$tid]);
        $this->render('org/email', ['title' => t('menu.email'), 's' => $s, 'platformReady' => \App\Services\MailService::enabled(), 'logs' => $logs]);
    }

    // ------------------------------------------------------------------ audit
    public function audit(): void
    {
        Auth::require('audit.view');
        $tid = $this->tid();
        $where = 'a.tenant_id = ?';
        $params = [$tid];
        $from = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)get('from')) ? get('from') : date('Y-m-d', strtotime('-7 days'));
        $to = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)get('to')) ? get('to') : today();
        $where .= ' AND a.created_at BETWEEN ? AND ?';
        array_push($params, $from . ' 00:00:00', $to . ' 23:59:59');
        if ($v = get_int('user')) {
            $where .= ' AND a.user_id = ?';
            $params[] = $v;
        }
        if ($v = trim((string)get('action'))) {
            $where .= ' AND (a.action LIKE ? OR a.entity LIKE ?)';
            array_push($params, "%$v%", "%$v%");
        }
        if ($v = get_int('entity_id')) {
            $where .= ' AND a.entity_id = ?';
            $params[] = $v;
        }
        $page = max(1, get_int('page', 1));
        $per = 100;
        $total = (int)DB::value("SELECT COUNT(*) FROM audit_logs a WHERE $where", $params);
        $rows = DB::all("SELECT a.*, u.full_name, u.username, u.is_super FROM audit_logs a LEFT JOIN users u ON u.id = a.user_id WHERE $where ORDER BY a.id DESC LIMIT $per OFFSET " . (($page - 1) * $per), $params);
        $this->render('org/audit', ['title' => t('menu.audit'), 'rows' => $rows, 'from' => $from, 'to' => $to, 'users' => $this->officers(), 'total' => $total, 'page' => $page, 'per' => $per]);
    }

    // ------------------------------------------------------------------ subscription & support
    public function billing(): void
    {
        $tid = $this->tid();
        $t = DB::row('SELECT t.*, p.name plan_name, p.price, p.billing_cycle, p.max_users, p.max_branches, p.max_storage_mb, p.setup_fee, p.included_branches, p.branch_setup_fee, p.branch_monthly_fee FROM tenants t LEFT JOIN subscription_plans p ON p.id = t.plan_id WHERE t.id = ?', [$tid]);
        $usage = [
            'users' => (int)DB::value("SELECT COUNT(*) FROM users WHERE tenant_id = ? AND status = 'active'", [$tid]),
            'branches' => (int)DB::value("SELECT COUNT(*) FROM branches WHERE tenant_id = ? AND status = 'active'", [$tid]),
            'storage_mb' => round((int)DB::value('SELECT COALESCE(SUM(size_bytes),0) FROM customer_documents WHERE tenant_id = ?', [$tid]) / 1048576, 1),
        ];
        $invoices = DB::all('SELECT * FROM subscription_invoices WHERE tenant_id = ? ORDER BY id DESC', [$tid]);
        $plan = \App\Services\BillingService::plan($t['plan_id'] ? (int)$t['plan_id'] : null);
        $this->render('org/billing', ['title' => t('menu.billing'), 't' => $t, 'usage' => $usage, 'invoices' => $invoices, 'access' => Auth::tenantAccess(),
            'cycle' => $plan ? \App\Services\BillingService::cycleLines($plan, max(1, $usage['branches'])) : [], 'bank' => \App\Services\BillingService::bank()]);
    }

    /** The company's own invoice, printable. */
    public function billingInvoice(): void
    {
        $id = (int)DB::value('SELECT id FROM subscription_invoices WHERE id = ? AND tenant_id = ?', [get_int('id'), $this->tid()]);
        $i = $id ? \App\Services\BillingService::doc($id) : null;
        if (!$i) {
            http_response_code(404);
            $this->render('errors/404');
            return;
        }
        \App\Core\View::render('billing/invoice', ['title' => 'Invoice ' . $i['invoice_no'], 'i' => $i], 'print_layout');
    }

    public function support(): void
    {
        $tid = $this->tid();
        if (is_post()) {
            $subject = mb_substr(trim((string)post('subject')), 0, 200);
            $msg = trim((string)post('message'));
            if ($subject === '' || $msg === '') {
                flash('danger', 'Subject and message are required.');
            } else {
                $id = DB::insert('support_requests', ['tenant_id' => $tid, 'user_id' => Auth::id(), 'subject' => $subject, 'message' => mb_substr($msg, 0, 5000)]);
                Audit::log('support_request', 'support_request', $id);
                flash('success', 'Your request was sent to FINCORE support.');
            }
            redirect('support');
        }
        $rows = DB::all('SELECT s.*, u.full_name FROM support_requests s JOIN users u ON u.id = s.user_id WHERE s.tenant_id = ? ORDER BY s.id DESC', [$tid]);
        $access = DB::all('SELECT sa.*, u.full_name super_name, a.full_name approver FROM support_access sa JOIN users u ON u.id = sa.super_user_id LEFT JOIN users a ON a.id = sa.approved_by WHERE sa.tenant_id = ? ORDER BY sa.id DESC LIMIT 20', [$tid]);
        $announcements = DB::all('SELECT * FROM announcements WHERE active = 1 ORDER BY id DESC LIMIT 5');
        $this->render('org/support', ['title' => t('menu.support'), 'rows' => $rows, 'access' => $access, 'announcements' => $announcements]);
    }

    /** Company admin approves / rejects / revokes a platform support-access request. */
    public function supportAccess(): void
    {
        Auth::require('settings.manage');
        $this->requirePost();
        $tid = $this->tid();
        $sa = DB::row('SELECT * FROM support_access WHERE id = ? AND tenant_id = ?', [(int)post('id'), $tid]);
        if ($sa) {
            $do = post('do');
            if ($do === 'approve' && $sa['status'] === 'requested') {
                $hours = max(1, min(72, (int)post('hours', 4)));
                DB::update('support_access', ['status' => 'approved', 'approved_by' => Auth::id(), 'expires_at' => date('Y-m-d H:i:s', time() + $hours * 3600)], ['id' => $sa['id']]);
                flash('success', "Support access granted for $hours hour(s). It is read-only and fully audited.");
            } elseif ($do === 'reject' && $sa['status'] === 'requested') {
                DB::update('support_access', ['status' => 'rejected', 'approved_by' => Auth::id()], ['id' => $sa['id']]);
                flash('success', 'Support access rejected.');
            } elseif ($do === 'revoke' && $sa['status'] === 'approved') {
                DB::update('support_access', ['status' => 'expired', 'expires_at' => date('Y-m-d H:i:s')], ['id' => $sa['id']]);
                flash('success', 'Support access revoked.');
            }
            Audit::log('support_access_' . $do, 'support_access', (int)$sa['id'], $sa, null);
        }
        redirect('support');
    }

    public function exitSupport(): void
    {
        if (Auth::inSupportMode()) {
            Audit::log('support_exit', 'support_access', (int)($_SESSION['support_access_id'] ?? 0));
        }
        unset($_SESSION['support_access_id']);
        redirect('admin');
    }
}
