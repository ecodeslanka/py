<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Audit;
use App\Core\Auth;
use App\Core\DB;
use App\Core\Money;
use App\Core\Settings;
use App\Services\MailService;
use App\Services\SmsService;
use App\Services\UpdateService;
use App\Services\TenantService;

/**
 * Platform (super admin) console. Super admins manage companies, plans and billing
 * but never see tenant business data unless a company admin approves support access.
 */
final class AdminController extends Controller
{
    private const STATUSES = ['trial' => 'Trial', 'active' => 'Active', 'payment_pending' => 'Payment pending', 'suspended' => 'Suspended', 'expired' => 'Expired', 'closed' => 'Closed'];

    private function d(string $v): ?string
    {
        return preg_match('/^\d{4}-\d{2}-\d{2}$/', $v) ? $v : null;
    }

    public function dashboard(): void
    {
        $byStatus = array_column(DB::all('SELECT status, COUNT(*) n FROM tenants GROUP BY status'), 'n', 'status');
        $mrr = 0;
        foreach (DB::all("SELECT p.price, p.cycle_months FROM tenants t JOIN subscription_plans p ON p.id = t.plan_id WHERE t.status IN ('active','payment_pending')") as $r) {
            $mrr += Money::divRound(Money::toCents($r['price']), max(1, (int)$r['cycle_months']));
        }
        $this->render('admin/dashboard', [
            'title' => 'Platform dashboard', 'byStatus' => $byStatus, 'mrr' => $mrr,
            'unpaid' => DB::row("SELECT COUNT(*) n, COALESCE(SUM(amount),0) amt FROM subscription_invoices WHERE status = 'unpaid'"),
            'paidMonth' => DB::value("SELECT COALESCE(SUM(amount),0) FROM subscription_invoices WHERE status = 'paid' AND paid_at >= ?", [date('Y-m-01')]),
            'users' => (int)DB::value("SELECT COUNT(*) FROM users WHERE tenant_id IS NOT NULL AND status = 'active'"),
            'loans' => (int)DB::value("SELECT COUNT(*) FROM loans WHERE status = 'active'"),
            'expiring' => DB::all("SELECT id, code, name, status, subscription_end FROM tenants WHERE status IN ('trial','active','payment_pending') AND subscription_end <= DATE_ADD(CURDATE(), INTERVAL 14 DAY) ORDER BY subscription_end LIMIT 15"),
            'recent' => DB::all('SELECT t.*, p.name plan FROM tenants t LEFT JOIN subscription_plans p ON p.id = t.plan_id ORDER BY t.id DESC LIMIT 8'),
            'openSupport' => (int)DB::value("SELECT COUNT(*) FROM support_requests WHERE status = 'open'"),
        ]);
    }

    // ------------------------------------------------------------------ tenants
    public function tenants(): void
    {
        $where = '1=1';
        $params = [];
        if ($s = get('status')) {
            $where .= ' AND t.status = ?';
            $params[] = $s;
        }
        if ($q = trim((string)get('q'))) {
            $where .= ' AND (t.name LIKE ? OR t.code = ? OR t.email LIKE ?)';
            array_push($params, "%$q%", strtoupper($q), "%$q%");
        }
        $rows = DB::all("SELECT t.*, p.name plan, (SELECT COUNT(*) FROM users u WHERE u.tenant_id = t.id AND u.status = 'active') users,
                (SELECT COUNT(*) FROM branches b WHERE b.tenant_id = t.id AND b.status = 'active') branches,
                (SELECT MAX(u.last_login_at) FROM users u WHERE u.tenant_id = t.id) last_login,
                (SELECT svalue FROM tenant_settings ts WHERE ts.tenant_id = t.id AND ts.skey = 'sms_use_platform') sms_platform,
                (SELECT svalue FROM tenant_settings ts WHERE ts.tenant_id = t.id AND ts.skey = 'sms_username') sms_user,
                (SELECT COUNT(*) FROM sms_logs sl WHERE sl.tenant_id = t.id AND sl.status = 'sent' AND sl.created_at >= DATE_FORMAT(CURDATE(), '%Y-%m-01')) sms_month
            FROM tenants t LEFT JOIN subscription_plans p ON p.id = t.plan_id WHERE $where ORDER BY t.name", $params);
        $this->render('admin/tenants', ['title' => 'Tenants', 'rows' => $rows, 'statuses' => self::STATUSES]);
    }

    public function tenantNew(): void
    {
        if (is_post()) {
            try {
                $tid = TenantService::create([
                    'name' => trim((string)post('name')), 'code' => preg_replace('/[^A-Za-z0-9]/', '', (string)post('code')), 'legal_name' => post('legal_name'), 'registration_no' => post('registration_no'),
                    'address' => post('address'), 'phone' => post('phone'), 'email' => filter_var(post('email'), FILTER_VALIDATE_EMAIL) ?: null, 'plan_id' => (int)post('plan_id') ?: null,
                    'status' => post('status') === 'active' ? 'active' : 'trial', 'language' => in_array(post('language'), ['en', 'si', 'ta'], true) ? post('language') : 'en',
                    'admin_username' => trim((string)post('admin_username')), 'admin_password' => (string)post('admin_password'), 'admin_name' => trim((string)post('admin_name')),
                    'admin_email' => filter_var(post('admin_email'), FILTER_VALIDATE_EMAIL) ?: null, 'verified' => post('verified') ? 1 : 0,
                ]);
                flash('success', 'Company created. Share the admin username and temporary password securely; they must change it at first login.');
                redirect('admin/tenant', ['id' => $tid]);
            } catch (\RuntimeException $e) {
                keep_old($_POST);
                flash('danger', $e->getMessage());
                redirect('admin/tenant_new');
            }
        }
        $this->render('admin/tenant_new', ['title' => 'New company', 'plans' => array_column(DB::all("SELECT id, CONCAT(name, ' - ', price, ' / ', billing_cycle) n FROM subscription_plans WHERE status = 'active'"), 'n', 'id')]);
    }

    public function tenant(): void
    {
        $t = DB::row('SELECT t.*, p.name plan, p.price, p.cycle_months, p.max_users, p.max_branches, p.max_storage_mb FROM tenants t LEFT JOIN subscription_plans p ON p.id = t.plan_id WHERE t.id = ?', [get_int('id')]);
        if (!$t) {
            http_response_code(404);
            $this->render('errors/404');
            return;
        }
        if (is_post()) {
            $do = post('do');
            if ($do === 'subscription') {
                $data = ['plan_id' => (int)post('plan_id') ?: $t['plan_id'], 'subscription_start' => $this->d((string)post('subscription_start')) ?? $t['subscription_start'],
                    'subscription_end' => $this->d((string)post('subscription_end')) ?? $t['subscription_end'], 'grace_days' => max(0, min(90, (int)post('grace_days'))), 'verified' => post('verified') ? 1 : 0];
                DB::update('tenants', $data, ['id' => $t['id']]);
                Audit::log('tenant_subscription', 'tenant', (int)$t['id'], $t, $data, (int)$t['id']);
                flash('success', 'Subscription updated.');
            } elseif ($do === 'sms') {
                SmsService::saveAccount((int)$t['id'], $_POST);
                Audit::log('tenant_sms_account', 'tenant', (int)$t['id'], null, ['own' => post('sms_use_platform') !== '1', 'username' => post('sms_username'), 'enabled' => post('sms_enabled') ? 1 : 0], (int)$t['id']);
                flash('success', 'SMS account saved for ' . $t['name'] . '.');
            } elseif ($do === 'sms_test') {
                $id = SmsService::send((int)$t['id'], (string)post('test_mobile'), 'FINCORE test message for ' . $t['name'], 'custom');
                $log = DB::row('SELECT status, provider_response FROM sms_logs WHERE id = ?', [$id]);
                flash($log['status'] === 'sent' ? 'success' : 'danger', $log['status'] === 'sent' ? 'Test SMS sent from the company account.' : 'Test failed: ' . mb_substr((string)$log['provider_response'], 0, 300));
            } elseif ($do === 'invoice') {
                $start = $this->d((string)post('period_start')) ?? today();
                $plan = DB::row('SELECT * FROM subscription_plans WHERE id = ?', [$t['plan_id']]);
                $end = $this->d((string)post('period_end')) ?? date('Y-m-d', strtotime($start . ' +' . (int)($plan['cycle_months'] ?? 1) . ' months -1 day'));
                $amt = Money::toCents((string)post('amount', $plan['price'] ?? '0'));
                $no = 'INV-' . date('Ym') . '-' . str_pad((string)((int)DB::value('SELECT COALESCE(MAX(id),0)+1 FROM subscription_invoices')), 5, '0', STR_PAD_LEFT);
                $id = DB::insert('subscription_invoices', ['tenant_id' => $t['id'], 'invoice_no' => $no, 'plan_id' => $t['plan_id'], 'period_start' => $start, 'period_end' => $end,
                    'amount' => Money::fromCents($amt), 'due_date' => $this->d((string)post('due_date')) ?? $start]);
                Audit::log('invoice_create', 'subscription_invoice', $id, null, ['no' => $no, 'amount' => $amt], (int)$t['id']);
                flash('success', "Invoice $no created.");
            }
            redirect('admin/tenant', ['id' => $t['id']]);
        }
        $usage = [
            'users' => (int)DB::value("SELECT COUNT(*) FROM users WHERE tenant_id = ? AND status = 'active'", [$t['id']]),
            'branches' => (int)DB::value("SELECT COUNT(*) FROM branches WHERE tenant_id = ? AND status = 'active'", [$t['id']]),
            'customers' => (int)DB::value('SELECT COUNT(*) FROM customers WHERE tenant_id = ? AND deleted_at IS NULL', [$t['id']]),
            'loans' => (int)DB::value("SELECT COUNT(*) FROM loans WHERE tenant_id = ? AND status = 'active'", [$t['id']]),
            'storage_mb' => round((int)DB::value('SELECT COALESCE(SUM(size_bytes),0) FROM customer_documents WHERE tenant_id = ?', [$t['id']]) / 1048576, 1),
            'sms_month' => (int)DB::value("SELECT COUNT(*) FROM sms_logs WHERE tenant_id = ? AND status = 'sent' AND created_at >= ?", [$t['id'], date('Y-m-01')]),
        ];
        $admins = DB::all("SELECT u.id, u.username, u.full_name, u.email, u.status, u.last_login_at FROM users u JOIN roles r ON r.id = u.role_id WHERE u.tenant_id = ? AND r.slug = 'company_admin'", [$t['id']]);
        $invoices = DB::all('SELECT * FROM subscription_invoices WHERE tenant_id = ? ORDER BY id DESC', [$t['id']]);
        $access = DB::all('SELECT sa.*, u.full_name super_name FROM support_access sa JOIN users u ON u.id = sa.super_user_id WHERE sa.tenant_id = ? ORDER BY sa.id DESC LIMIT 10', [$t['id']]);
        $sms = SmsService::accountStatus((int)$t['id']);
        $sms['use_platform'] = Settings::get((int)$t['id'], 'sms_use_platform');
        $sms['has_password'] = (string)Settings::get((int)$t['id'], 'sms_password') !== '';
        $sms['own_username'] = (string)Settings::get((int)$t['id'], 'sms_username');
        $sms['own_mask'] = (string)Settings::get((int)$t['id'], 'sms_mask');
        $sms['switch'] = Settings::get((int)$t['id'], 'sms_enabled') === '1';
        $this->render('admin/tenant', ['title' => $t['name'], 't' => $t, 'usage' => $usage, 'sms' => $sms, 'allowPlatform' => SmsService::platformSharingAllowed(), 'admins' => $admins, 'invoices' => $invoices, 'access' => $access, 'statuses' => self::STATUSES,
            'plans' => array_column(DB::all('SELECT id, name FROM subscription_plans ORDER BY name'), 'name', 'id')]);
    }

    public function tenantStatus(): void
    {
        $this->requirePost();
        $t = DB::row('SELECT * FROM tenants WHERE id = ?', [(int)post('id')]);
        $status = post('status');
        if ($t && array_key_exists($status, self::STATUSES)) {
            $reason = trim((string)post('reason'));
            if ($reason === '') {
                flash('danger', 'Give a reason for the status change.');
                redirect('admin/tenant', ['id' => $t['id']]);
            }
            DB::update('tenants', ['status' => $status], ['id' => $t['id']]);
            Audit::log('tenant_status', 'tenant', (int)$t['id'], ['status' => $t['status']], ['status' => $status, 'reason' => $reason], (int)$t['id']);
            flash('success', 'Company status changed to ' . self::STATUSES[$status] . '.');
        }
        redirect('admin/tenant', ['id' => (int)post('id')]);
    }

    // ------------------------------------------------------------------ plans & invoices
    public function plans(): void
    {
        if (is_post()) {
            $id = (int)post('id');
            $data = ['name' => mb_substr(trim((string)post('name')), 0, 100), 'billing_cycle' => in_array(post('billing_cycle'), ['monthly', 'quarterly', 'annual', 'custom'], true) ? post('billing_cycle') : 'monthly',
                'cycle_months' => max(1, (int)post('cycle_months', 1)), 'price' => Money::fromCents(max(0, Money::toCents((string)post('price', '0')))), 'max_users' => max(0, (int)post('max_users')),
                'max_branches' => max(0, (int)post('max_branches')), 'max_storage_mb' => max(0, (int)post('max_storage_mb')), 'trial_days' => max(0, (int)post('trial_days')),
                'features' => mb_substr((string)post('features'), 0, 2000), 'status' => post('status') === 'inactive' ? 'inactive' : 'active'];
            if ($data['name'] === '') {
                flash('danger', 'Plan name is required.');
            } else {
                if ($id) {
                    DB::update('subscription_plans', $data, ['id' => $id]);
                } else {
                    $id = DB::insert('subscription_plans', $data);
                }
                Audit::log('plan_save', 'subscription_plan', $id, null, $data);
                flash('success', 'Plan saved.');
            }
            redirect('admin/plans');
        }
        $rows = DB::all('SELECT p.*, (SELECT COUNT(*) FROM tenants t WHERE t.plan_id = p.id) tenants FROM subscription_plans p ORDER BY p.price');
        $this->render('admin/plans', ['title' => 'Subscription plans', 'rows' => $rows, 'edit' => get_int('edit') ? DB::row('SELECT * FROM subscription_plans WHERE id = ?', [get_int('edit')]) : null]);
    }

    public function invoices(): void
    {
        if (is_post()) {
            $inv = DB::row('SELECT * FROM subscription_invoices WHERE id = ?', [(int)post('id')]);
            if ($inv && $inv['status'] === 'unpaid') {
                if (post('do') === 'paid') {
                    $ref = mb_substr(trim((string)post('payment_ref')), 0, 100);
                    DB::transaction(function () use ($inv, $ref) {
                        DB::update('subscription_invoices', ['status' => 'paid', 'paid_at' => date('Y-m-d H:i:s'), 'payment_ref' => $ref ?: null], ['id' => $inv['id']]);
                        $t = DB::row('SELECT * FROM tenants WHERE id = ? FOR UPDATE', [$inv['tenant_id']]);
                        $end = max((string)$t['subscription_end'], $inv['period_end']);
                        $status = in_array($t['status'], ['closed'], true) ? $t['status'] : 'active';
                        DB::update('tenants', ['subscription_end' => $end, 'status' => $status], ['id' => $t['id']]);
                        Audit::log('invoice_paid', 'subscription_invoice', (int)$inv['id'], $inv, ['ref' => $ref, 'subscription_end' => $end, 'status' => $status], (int)$t['id']);
                    });
                    flash('success', 'Payment recorded; the subscription has been extended and reactivated.');
                } elseif (post('do') === 'void') {
                    DB::update('subscription_invoices', ['status' => 'void'], ['id' => $inv['id']]);
                    Audit::log('invoice_void', 'subscription_invoice', (int)$inv['id'], $inv, null, (int)$inv['tenant_id']);
                    flash('success', 'Invoice voided.');
                }
            }
            redirect_back('admin/invoices');
        }
        $st = get('status', 'unpaid');
        $rows = DB::all('SELECT i.*, t.name tenant, t.code FROM subscription_invoices i JOIN tenants t ON t.id = i.tenant_id' . ($st !== 'all' ? ' WHERE i.status = ?' : '') . ' ORDER BY i.id DESC LIMIT 500', $st !== 'all' ? [$st] : []);
        $this->render('admin/invoices', ['title' => 'Invoices & payments', 'rows' => $rows, 'status' => $st]);
    }

    // ------------------------------------------------------------------ communication & support
    public function announcements(): void
    {
        if (is_post()) {
            if ($id = (int)post('toggle')) {
                DB::query('UPDATE announcements SET active = 1 - active WHERE id = ?', [$id]);
            } else {
                $title = mb_substr(trim((string)post('title')), 0, 200);
                $body = trim((string)post('body'));
                if ($title !== '' && $body !== '') {
                    $id = DB::insert('announcements', ['title' => $title, 'body' => mb_substr($body, 0, 2000)]);
                    Audit::log('announcement', 'announcement', $id, null, ['title' => $title]);
                    flash('success', 'Announcement published to all companies.');
                }
            }
            redirect('admin/announcements');
        }
        $this->render('admin/announcements', ['title' => 'Announcements', 'rows' => DB::all('SELECT * FROM announcements ORDER BY id DESC')]);
    }

    public function support(): void
    {
        if (is_post()) {
            $r = DB::row('SELECT * FROM support_requests WHERE id = ?', [(int)post('id')]);
            if ($r) {
                $data = ['reply' => mb_substr(trim((string)post('reply')), 0, 5000) ?: $r['reply'], 'status' => in_array(post('status'), ['open', 'answered', 'closed'], true) ? post('status') : 'answered'];
                DB::update('support_requests', $data, ['id' => $r['id']]);
                Audit::log('support_reply', 'support_request', (int)$r['id'], null, $data, (int)$r['tenant_id']);
                flash('success', 'Reply saved.');
            }
            redirect('admin/support');
        }
        $st = get('status', 'open');
        $rows = DB::all('SELECT s.*, t.name tenant, t.code, u.full_name, u.username FROM support_requests s JOIN tenants t ON t.id = s.tenant_id JOIN users u ON u.id = s.user_id' . ($st !== 'all' ? ' WHERE s.status = ?' : '') . ' ORDER BY s.id DESC LIMIT 300', $st !== 'all' ? [$st] : []);
        $mine = DB::all('SELECT sa.*, t.name tenant FROM support_access sa JOIN tenants t ON t.id = sa.tenant_id WHERE sa.super_user_id = ? ORDER BY sa.id DESC LIMIT 20', [Auth::id()]);
        $this->render('admin/support', ['title' => 'Support', 'rows' => $rows, 'status' => $st, 'mine' => $mine, 'tenants' => array_column(DB::all("SELECT id, name FROM tenants WHERE status <> 'closed' ORDER BY name"), 'name', 'id')]);
    }

    /** Request access to a tenant (needs the company admin's approval) or enter an approved session. */
    public function supportAccess(): void
    {
        $this->requirePost();
        if (post('do') === 'request') {
            $tid = (int)post('tenant_id');
            $reason = mb_substr(trim((string)post('reason')), 0, 255);
            if (!DB::value('SELECT id FROM tenants WHERE id = ?', [$tid]) || $reason === '') {
                flash('danger', 'Choose a company and give a reason.');
                redirect('admin/support');
            }
            $id = DB::insert('support_access', ['tenant_id' => $tid, 'super_user_id' => Auth::id(), 'reason' => $reason]);
            Audit::log('support_access_request', 'support_access', $id, null, ['reason' => $reason], $tid);
            flash('success', 'Access requested. A company admin must approve it under Support in their account.');
            redirect('admin/support');
        }
        $sa = DB::row("SELECT * FROM support_access WHERE id = ? AND super_user_id = ? AND status = 'approved' AND expires_at > NOW()", [(int)post('id'), Auth::id()]);
        if (!$sa) {
            flash('danger', 'That access grant is not approved or has expired.');
            redirect('admin/support');
        }
        $_SESSION['support_access_id'] = (int)$sa['id'];
        Audit::log('support_enter', 'support_access', (int)$sa['id'], null, null, (int)$sa['tenant_id']);
        flash('warning', 'Read-only support mode. All views are logged in the company\'s audit trail.');
        redirect('dashboard');
    }

    // ------------------------------------------------------------------ audit, settings, health
    public function audit(): void
    {
        $where = '1=1';
        $params = [];
        if ($t = get_int('tenant')) {
            $where .= ' AND a.tenant_id = ?';
            $params[] = $t;
        } elseif (get('scope', 'platform') === 'platform') {
            $where .= ' AND (a.tenant_id IS NULL OR u.is_super = 1 OR a.action LIKE \'tenant%\' OR a.action LIKE \'invoice%\' OR a.action LIKE \'support%\')';
        }
        if ($q = trim((string)get('action'))) {
            $where .= ' AND a.action LIKE ?';
            $params[] = "%$q%";
        }
        $rows = DB::all("SELECT a.*, u.full_name, u.username, t.name tenant FROM audit_logs a LEFT JOIN users u ON u.id = a.user_id LEFT JOIN tenants t ON t.id = a.tenant_id WHERE $where ORDER BY a.id DESC LIMIT 300", $params);
        $this->render('admin/audit', ['title' => 'Platform audit', 'rows' => $rows, 'tenants' => array_column(DB::all('SELECT id, name FROM tenants ORDER BY name'), 'name', 'id')]);
    }

    public function settings(): void
    {
        if (is_post()) {
            if (post('do') === 'test') {
                $m = (string)post('test_mobile');
                $id = SmsService::send(null, $m, 'FINCORE platform SMS test');
                $log = DB::row('SELECT status, provider_response FROM sms_logs WHERE id = ?', [$id]);
                flash($log['status'] === 'sent' ? 'success' : 'danger', $log['status'] === 'sent' ? 'Test message sent.' : 'Test failed: ' . mb_substr((string)$log['provider_response'], 0, 300));
                redirect('admin/settings');
            }
            Settings::setPlatform('sms_enabled', post('sms_enabled') ? '1' : '0');
            Settings::setPlatform('sms_allow_platform', post('sms_allow_platform') ? '1' : '0');
            Settings::setPlatform('sms_mask', mb_substr(trim((string)post('sms_mask')), 0, 11));
            if (trim((string)post('sms_username')) !== (string)Settings::platform('sms_username')) {
                Settings::setPlatform('sms_username', trim((string)post('sms_username')));
                Settings::setPlatform('sms_token', '');
            }
            if ((string)post('sms_password') !== '') {
                Settings::setPlatform('sms_password', (string)post('sms_password'));
                Settings::setPlatform('sms_token', '');
            }
            Settings::setPlatform('support_email', filter_var(post('support_email'), FILTER_VALIDATE_EMAIL) ?: '');
            Settings::setPlatform('support_phone', mb_substr((string)post('support_phone'), 0, 30));
            Audit::log('platform_settings', 'platform', null, null, ['sms_enabled' => post('sms_enabled') ? 1 : 0, 'mask' => post('sms_mask')]);
            flash('success', 'Platform settings saved.');
            redirect('admin/settings');
        }
        $s = [];
        foreach (['sms_enabled', 'sms_allow_platform', 'sms_username', 'sms_mask', 'support_email', 'support_phone', 'sms_wallet_balance', 'sms_token_exp'] as $k) {
            $s[$k] = Settings::platform($k);
        }
        $this->render('admin/settings', ['title' => 'Platform settings', 's' => $s, 'hasPassword' => (string)Settings::platform('sms_password') !== '' || (string)config('sms.password') !== '']);
    }

    public function health(): void
    {
        $storage = config('storage_path');
        $checks = [
            ['PHP version', PHP_VERSION, version_compare(PHP_VERSION, '8.1', '>=')],
            ['Database', (string)DB::value('SELECT VERSION()'), true],
            ['PDO MySQL', extension_loaded('pdo_mysql') ? 'loaded' : 'missing', extension_loaded('pdo_mysql')],
            ['cURL (SMS gateway)', extension_loaded('curl') ? 'loaded' : 'missing', extension_loaded('curl')],
            ['fileinfo (upload checks)', extension_loaded('fileinfo') ? 'loaded' : 'missing', extension_loaded('fileinfo')],
            ['mbstring', extension_loaded('mbstring') ? 'loaded' : 'missing', extension_loaded('mbstring')],
            ['Storage writable', $storage, is_dir($storage) && is_writable($storage)],
            ['Free disk', is_dir($storage) ? round(disk_free_space($storage) / 1073741824, 1) . ' GB' : '-', is_dir($storage) && disk_free_space($storage) > 1073741824],
            ['HTTPS enforced', config('force_https') ? 'yes' : 'no (set FINCORE_FORCE_HTTPS=1 in production)', (bool)config('force_https')],
            ['Environment', (string)config('env'), config('env') === 'production'],
            ['App version', \App\Core\Migrator::currentVersion() . (\App\Core\Migrator::pending() ? ' · ' . count(\App\Core\Migrator::pending()) . ' pending migration(s)' : ''), !\App\Core\Migrator::pending()],
            ['ZIP (system updates)', class_exists(\ZipArchive::class) ? 'loaded' : 'missing', class_exists(\ZipArchive::class)],
            ['App files writable (updates)', is_writable(FC_ROOT . '/app') && is_writable(FC_ROOT . '/public') ? 'yes' : 'no - updates must be copied manually', is_writable(FC_ROOT . '/app') && is_writable(FC_ROOT . '/public')],
            ['Email (SMTP)', \App\Services\MailService::enabled() ? 'configured' : 'not configured', \App\Services\MailService::enabled()],
            ['Daily job last run', (string)(Settings::platform('cron_last_run') ?: 'never'), Settings::platform('cron_last_run') && strtotime((string)Settings::platform('cron_last_run')) > time() - 26 * 3600],
        ];
        $stats = [
            'SMS failed (24h)' => DB::value("SELECT COUNT(*) FROM sms_logs WHERE status = 'failed' AND created_at > NOW() - INTERVAL 1 DAY"),
            'SMS sent (24h)' => DB::value("SELECT COUNT(*) FROM sms_logs WHERE status = 'sent' AND created_at > NOW() - INTERVAL 1 DAY"),
            'Failed field syncs (open)' => DB::value("SELECT COUNT(*) FROM collection_sync_logs WHERE status = 'failed'"),
            'Failed logins (24h)' => DB::value('SELECT COUNT(*) FROM login_attempts WHERE success = 0 AND created_at > NOW() - INTERVAL 1 DAY'),
            'Audit entries (24h)' => DB::value('SELECT COUNT(*) FROM audit_logs WHERE created_at > NOW() - INTERVAL 1 DAY'),
            'Database size (MB)' => DB::value('SELECT ROUND(SUM(data_length + index_length) / 1048576, 1) FROM information_schema.tables WHERE table_schema = DATABASE()'),
        ];
        $log = $storage . '/logs/php-error.log';
        $tail = is_file($log) ? array_slice(file($log, FILE_IGNORE_NEW_LINES) ?: [], -30) : [];
        $this->render('admin/health', ['title' => 'System health', 'checks' => $checks, 'stats' => $stats, 'tail' => $tail]);
    }

    // ------------------------------------------------------------------ system updates
    public function updates(): void
    {
        if (is_post()) {
            $do = (string)post('do');
            try {
                if ($do === 'upload') {
                    $id = UpdateService::upload($_FILES['package'] ?? []);
                    flash('success', 'Package checked and uploaded. Review it and click "Install".');
                    redirect('admin/updates', ['id' => $id]);
                } elseif ($do === 'inbox') {
                    $id = UpdateService::fromInbox((string)post('name'));
                    flash('success', 'Package checked. Review it and click "Install".');
                    redirect('admin/updates', ['id' => $id]);
                } elseif ($do === 'apply') {
                    $id = (int)post('id');
                    if (post('confirm') !== '1') {
                        throw new \RuntimeException('Tick the confirmation box to install the update.');
                    }
                    UpdateService::applyFiles($id);
                    // Next request runs the migrations with the freshly installed code.
                    $_SESSION['update_finish'] = ['id' => $id, 'token' => bin2hex(random_bytes(16)), 'notify' => post('notify') ? 1 : 0];
                    redirect('admin/update_finish', ['token' => $_SESSION['update_finish']['token']]);
                } elseif ($do === 'finish') {
                    // Recovery: files are installed but the database step did not run (e.g. the browser was closed).
                    $ran = UpdateService::finish((int)post('id'));
                    flash('success', 'Update completed.' . ($ran ? ' Migrations: ' . implode(', ', $ran) : ''));
                } elseif ($do === 'rollback') {
                    UpdateService::rollback((int)post('id'));
                    flash('success', 'Files restored from the backup. Database changes made by the update were kept.');
                } elseif ($do === 'delete') {
                    $u = DB::row("SELECT * FROM system_updates WHERE id = ? AND status IN ('uploaded','failed','rolled_back')", [(int)post('id')]);
                    if ($u) {
                        @unlink(UpdateService::dir() . '/package-' . $u['id'] . '.zip');
                        DB::query('DELETE FROM system_updates WHERE id = ?', [$u['id']]);
                        Audit::log('update_deleted', 'system_update', $u['id'], null, ['version' => $u['version']]);
                        flash('success', 'Uploaded package removed.');
                    }
                } elseif ($do === 'note') {
                    $id = (int)post('id');
                    $ver = trim((string)post('version'));
                    $title = mb_substr(trim((string)post('title')), 0, 200);
                    if (!UpdateService::isValidVersion($ver) || $title === '') {
                        throw new \RuntimeException('Version (e.g. 1.1.1) and title are required.');
                    }
                    $data = ['version' => $ver, 'title' => $title, 'notes' => mb_substr((string)post('notes'), 0, 20000)];
                    if ($id) {
                        DB::update('system_updates', $data, ['id' => $id]);
                    } else {
                        $id = DB::insert('system_updates', $data + ['status' => 'release_note', 'applied_at' => date('Y-m-d H:i:s'), 'applied_by' => Auth::id(), 'from_version' => \App\Core\Migrator::currentVersion()]);
                    }
                    Audit::log('release_note_saved', 'system_update', $id, null, ['version' => $ver]);
                    if (post('notify')) {
                        $n = UpdateService::notifyAdmins(DB::row('SELECT * FROM system_updates WHERE id = ?', [$id]));
                        flash('info', "Release note emailed to $n admin(s).");
                    }
                    flash('success', 'Release note saved. Users will see it under "What\'s new".');
                }
            } catch (\RuntimeException $e) {
                flash('danger', $e->getMessage());
            }
            redirect('admin/updates');
        }
        $rows = DB::all('SELECT s.*, u.username applied_by_name FROM system_updates s LEFT JOIN users u ON u.id = COALESCE(s.applied_by, s.uploaded_by) ORDER BY s.id DESC');
        $sel = get_int('id') ? DB::row('SELECT * FROM system_updates WHERE id = ?', [get_int('id')]) : null;
        $preview = null;
        if ($sel && in_array($sel['status'], ['uploaded', 'failed'], true) && !$sel['backup_path']) {
            try {
                [$m, $files, $deletes] = UpdateService::inspect(UpdateService::dir() . '/package-' . $sel['id'] . '.zip');
                $preview = ['files' => array_keys($files), 'deletes' => $deletes, 'unwritable' => UpdateService::unwritable(array_merge(array_keys($files), $deletes)),
                    'migrations' => array_values(array_filter(array_keys($files), fn($f) => str_starts_with($f, 'database/migrations/')))];
            } catch (\RuntimeException $e) {
                $preview = ['error' => $e->getMessage()];
            }
        }
        $limits = ['upload_max_filesize' => ini_get('upload_max_filesize'), 'post_max_size' => ini_get('post_max_size'), 'zip' => class_exists(\ZipArchive::class)];
        $this->render('admin/updates', ['title' => 'System updates', 'rows' => $rows, 'sel' => $sel, 'preview' => $preview, 'current' => \App\Core\Migrator::currentVersion(),
            'pending' => \App\Core\Migrator::pending(), 'limits' => $limits, 'inbox' => UpdateService::inbox(), 'maintenance' => UpdateService::inMaintenance()]);
    }

    /** Second step of an install: runs in a fresh request so the new code performs the migrations. */
    public function updateFinish(): void
    {
        $f = $_SESSION['update_finish'] ?? null;
        if (!$f || !hash_equals((string)$f['token'], (string)get('token'))) {
            flash('danger', 'This update step has expired. Check the update list.');
            redirect('admin/updates');
        }
        unset($_SESSION['update_finish']);
        try {
            $ran = UpdateService::finish((int)$f['id']);
            $u = DB::row('SELECT * FROM system_updates WHERE id = ?', [$f['id']]);
            flash('success', "FINCORE updated to {$u['version']}." . ($ran ? ' Database migrations: ' . implode(', ', $ran) . '.' : ''));
            if ($f['notify']) {
                $n = UpdateService::notifyAdmins($u);
                flash('info', "Update notice emailed to $n admin(s).");
            }
        } catch (\RuntimeException $e) {
            flash('danger', $e->getMessage());
        }
        redirect('admin/updates');
    }

    /** Run pending migrations (e.g. after files were copied by hand). */
    public function migrate(): void
    {
        $this->requirePost();
        try {
            \App\Core\Permissions::sync();
            $ran = \App\Core\Migrator::run();
            Settings::setPlatform('app_version', \App\Core\Migrator::codeVersion());
            Audit::log('migrations_run', 'platform', null, null, ['ran' => $ran]);
            flash('success', $ran ? 'Applied: ' . implode(', ', $ran) : 'Nothing to migrate.');
        } catch (\Throwable $e) {
            flash('danger', 'Migration failed: ' . $e->getMessage());
        }
        redirect('admin/updates');
    }

    // ------------------------------------------------------------------ demo data
    public function demo(): void
    {
        if (is_post()) {
            $do = (string)post('do');
            $codes = post('code') === 'ALL' ? array_keys(\App\Services\DemoService::COMPANIES) : [(string)post('code')];
            try {
                $done = [];
                foreach ($codes as $code) {
                    if (!isset(\App\Services\DemoService::COMPANIES[$code])) {
                        throw new \RuntimeException('Unknown demo company.');
                    }
                    $exists = (bool)DB::value('SELECT id FROM tenants WHERE code = ?', [$code]);
                    if ($do === 'remove') {
                        \App\Services\DemoService::remove($code);
                    } elseif ($do === 'reset' || ($do === 'create' && $exists)) {
                        if ($do === 'create') {
                            continue;
                        }
                        \App\Services\DemoService::reset($code);
                    } elseif ($do === 'create') {
                        \App\Services\DemoService::create($code);
                    } else {
                        throw new \RuntimeException('Unknown action.');
                    }
                    $done[] = $code;
                }
                Audit::log('demo_' . $do, 'platform', null, null, ['companies' => $done]);
                flash('success', $done ? ucfirst($do === 'remove' ? 'removed' : ($do === 'reset' ? 'refreshed' : 'created')) . ': ' . implode(', ', $done) . '.' : 'Nothing to do: the demo companies already exist.');
            } catch (\Throwable $e) {
                flash('danger', 'Demo data: ' . $e->getMessage());
            }
            redirect('admin/demo');
        }
        $this->render('admin/demo', ['title' => 'Demo data', 'status' => \App\Services\DemoService::status()]);
    }

    // ------------------------------------------------------------------ email (SMTP)
    public function email(): void
    {
        if (is_post()) {
            if (post('do') === 'test') {
                [$ok, $err] = MailService::send(null, (string)post('test_email'), 'FINCORE email test', "This is a test email from FINCORE.\n\nIf you received it, outgoing email (SMTP) is working.", 'test');
                flash($ok ? 'success' : 'danger', $ok ? 'Test email sent.' : 'Test failed: ' . $err);
                redirect('admin/email');
            }
            $before = [];
            foreach (MailService::KEYS as $k) {
                $before[$k] = Settings::platform($k);
            }
            self::saveSmtp(fn($k, $v) => Settings::setPlatform($k, $v));
            Audit::log('email_settings', 'platform', null, array_diff_key($before, ['smtp_password' => 1]), ['host' => post('smtp_host'), 'enabled' => post('smtp_enabled') ? 1 : 0]);
            flash('success', 'Email settings saved.');
            redirect('admin/email');
        }
        $s = [];
        foreach (MailService::KEYS as $k) {
            $s[$k] = (string)Settings::platform($k, '');
        }
        $logs = DB::all('SELECT e.*, t.name tenant_name FROM email_logs e LEFT JOIN tenants t ON t.id = e.tenant_id ORDER BY e.id DESC LIMIT 50');
        $this->render('admin/email', ['title' => 'Email (SMTP)', 's' => $s, 'logs' => $logs]);
    }

    /** Validate and store SMTP fields from POST through the given setter (platform or tenant). */
    public static function saveSmtp(callable $set): void
    {
        $set('smtp_enabled', post('smtp_enabled') ? '1' : '0');
        $set('smtp_host', mb_substr(preg_replace('/[^a-zA-Z0-9.\-]/', '', (string)post('smtp_host')), 0, 150));
        $port = (int)post('smtp_port');
        $set('smtp_port', (string)($port > 0 && $port < 65536 ? $port : 587));
        $set('smtp_encryption', in_array(post('smtp_encryption'), ['tls', 'ssl', 'none'], true) ? (string)post('smtp_encryption') : 'tls');
        $set('smtp_username', mb_substr(trim((string)post('smtp_username')), 0, 150));
        if ((string)post('smtp_password') !== '') {
            $set('smtp_password', (string)post('smtp_password'));
        }
        $set('smtp_from_email', filter_var(trim((string)post('smtp_from_email')), FILTER_VALIDATE_EMAIL) ?: '');
        $set('smtp_from_name', mb_substr(trim(str_replace(["\r", "\n"], ' ', (string)post('smtp_from_name'))), 0, 100));
        $set('smtp_reply_to', filter_var(trim((string)post('smtp_reply_to')), FILTER_VALIDATE_EMAIL) ?: '');
    }
}
