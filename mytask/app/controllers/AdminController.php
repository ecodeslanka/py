<?php
/** Super Admin / platform staff console (spec 9). */
class AdminController
{
    private function tenantRow(string $id): array
    {
        $t = row('SELECT t.*, i.name industry FROM tenants t LEFT JOIN industries i ON i.id=t.industry_id WHERE t.id=?', [(int) $id]);
        if (!$t) abort(404, 'Tenant not found.');
        return $t;
    }

    // ---------------------------------------------------------------- dashboard & platform reports
    public function index(): void
    {
        require_super('dashboard');
        $m30 = gmdate('Y-m-d H:i:s', strtotime('-30 days'));
        $stats = [
            'tenants' => (int) val('SELECT COUNT(*) FROM tenants WHERE deleted_at IS NULL'),
            'active' => (int) val('SELECT COUNT(*) FROM tenants WHERE status="active" AND deleted_at IS NULL'),
            'trial' => (int) val('SELECT COUNT(*) FROM tenants WHERE status="trial" AND deleted_at IS NULL'),
            'suspended' => (int) val('SELECT COUNT(*) FROM tenants WHERE status IN ("suspended","read_only") AND deleted_at IS NULL'),
            'new30' => (int) val('SELECT COUNT(*) FROM tenants WHERE created_at>=?', [$m30]),
            'bookings30' => (int) val('SELECT COUNT(*) FROM bookings WHERE created_at>=?', [$m30]),
            'revenue30' => (float) val('SELECT COALESCE(SUM(amount),0) FROM platform_payments WHERE paid_at>=?', [$m30]),
            'mrr' => (float) val('SELECT COALESCE(SUM(CASE billing_cycle WHEN "annual" THEN price/12 WHEN "monthly" THEN price ELSE 0 END),0) FROM subscriptions WHERE status IN ("active","renewal_due","grace")'),
            'overdue' => (float) val('SELECT COALESCE(SUM(total-amount_paid),0) FROM invoices WHERE status IN ("open","overdue") AND due_date<CURDATE()'),
            'tickets' => (int) val('SELECT COUNT(*) FROM support_tickets WHERE status IN ("open","pending")'),
            'failed' => (int) val('SELECT COUNT(*) FROM notification_logs WHERE status="failed" AND created_at>=?', [$m30]),
            'flagged' => (int) val('SELECT COUNT(*) FROM reviews WHERE status="flagged"'),
        ];
        $converted = (int) val('SELECT COUNT(DISTINCT s.tenant_id) FROM subscriptions s JOIN plans p ON p.id=s.plan_id WHERE p.code<>"trial" AND s.status IN ("active","renewal_due")');
        render('admin/index', ['title' => 'Platform dashboard', 's' => $stats, 'conversion' => $stats['tenants'] ? round($converted / $stats['tenants'] * 100) : 0,
            'byIndustry' => rows('SELECT i.name, COUNT(t.id) n FROM industries i LEFT JOIN tenants t ON t.industry_id=i.id AND t.deleted_at IS NULL GROUP BY i.id ORDER BY n DESC'),
            'byPlan' => rows('SELECT p.name, COUNT(*) n FROM subscriptions s JOIN plans p ON p.id=s.plan_id WHERE s.status NOT IN ("cancelled","expired") GROUP BY p.id ORDER BY n DESC'),
            'expiring' => rows('SELECT t.id, t.name, s.trial_ends_at FROM subscriptions s JOIN tenants t ON t.id=s.tenant_id WHERE s.status="trial" AND s.trial_ends_at < ? ORDER BY s.trial_ends_at LIMIT 10', [gmdate('Y-m-d H:i:s', strtotime('+7 days'))]),
            'recent' => rows('SELECT id, name, slug, status, created_at FROM tenants WHERE deleted_at IS NULL ORDER BY id DESC LIMIT 8'),
            'usage' => rows('SELECT channel, COUNT(*) n FROM notification_logs WHERE created_at>=? AND status IN ("sent","delivered","read") GROUP BY channel', [$m30])], 'admin');
    }

    // ---------------------------------------------------------------- tenants
    public function tenants(): void
    {
        require_super('tenants');
        $sql = 'SELECT t.*, i.name industry, (SELECT p.name FROM subscriptions s JOIN plans p ON p.id=s.plan_id WHERE s.tenant_id=t.id ORDER BY s.id DESC LIMIT 1) plan_name,
                (SELECT COUNT(*) FROM bookings b WHERE b.tenant_id=t.id) bookings, (SELECT u.email FROM tenant_users tu JOIN users u ON u.id=tu.user_id WHERE tu.tenant_id=t.id AND tu.role="owner" LIMIT 1) owner_email
                FROM tenants t LEFT JOIN industries i ON i.id=t.industry_id WHERE t.deleted_at IS NULL';
        $p = [];
        if ($q = trim((string) input('q'))) { $sql .= ' AND (t.name LIKE ? OR t.slug LIKE ? OR t.email LIKE ? OR t.phone LIKE ?)'; array_push($p, "%$q%", "%$q%", "%$q%", "%$q%"); }
        if (input('status')) { $sql .= ' AND t.status=?'; $p[] = input('status'); }
        if (input('industry')) { $sql .= ' AND t.industry_id=?'; $p[] = (int) input('industry'); }
        render('admin/tenants/index', ['title' => 'Tenants', 'page' => paginate($sql . ' ORDER BY t.id DESC', $p, 30), 'industries' => rows('SELECT id, name FROM industries ORDER BY name')], 'admin');
    }

    public function tenantCreate(): void
    {
        require_super('tenants');
        if (method() === 'POST') {
            $email = strtolower(trim((string) input('owner_email')));
            if (!valid_email($email) || !input('name')) { keep_old(); flash('error', 'Business name and a valid owner email are required.'); back(); }
            try {
                $u = row('SELECT * FROM users WHERE email=?', [$email]);
                $uid = $u ? (int) $u['id'] : insert('users', ['name' => input('owner_name') ?: $email, 'email' => $email, 'phone' => normalize_phone((string) input('phone')) ?: null, 'password_hash' => password_hash(token(16), PASSWORD_DEFAULT)]);
                $tid = TemplateProvisioner::provision(['name' => input('name'), 'email' => $email, 'phone' => normalize_phone((string) input('phone')), 'city' => input('city'), 'timezone' => input('timezone') ?: 'Asia/Colombo'],
                    $uid, (int) input('template_id'), (int) input('plan_id'), (bool) checkbox('samples'));
                if (!$u) {
                    $tok = token(24);
                    insert('password_resets', ['user_id' => $uid, 'token_hash' => hash('sha256', $tok), 'expires_at' => gmdate('Y-m-d H:i:s', time() + 7 * 86400)]);
                    NotificationService::platformEmail($email, 'Your MyTask account is ready', "Hi,\n\nYour business \"" . input('name') . "\" has been set up on MyTask.\nSet your password: " . url('/reset-password/' . $tok) . "\n\nThen log in at " . url('/login'), null, $tid);
                }
                audit('admin.tenant_created', 'tenant', $tid, [], $tid);
                clear_old();
                flash('success', 'Tenant created.');
                redirect('/admin/tenants/' . $tid);
            } catch (Throwable $e) { keep_old(); flash('error', $e->getMessage()); back(); }
        }
        render('admin/tenants/create', ['title' => 'New tenant',
            'templates' => rows('SELECT it.id, it.name, i.name industry FROM industry_templates it JOIN industries i ON i.id=it.industry_id WHERE it.current_version_id IS NOT NULL AND it.status="published"'),
            'plans' => rows('SELECT * FROM plans WHERE is_active=1 ORDER BY display_order')], 'admin');
    }

    public function tenant(string $id): void
    {
        require_super('tenants');
        $t = $this->tenantRow($id);
        $tt = $t + ['cfg' => jdec($t['config'])];
        $usage = [];
        foreach (EntitlementService::LIMITS as $k => $l) $usage[$k] = [$l, EntitlementService::usage($tt, $k), EntitlementService::limit($tt, $k)];
        render('admin/tenants/show', ['title' => $t['name'], 't' => $t, 'sub' => EntitlementService::subscription($tt), 'usage' => $usage,
            'members' => rows('SELECT tu.role, tu.status, u.name, u.email, u.last_login_at FROM tenant_users tu JOIN users u ON u.id=tu.user_id WHERE tu.tenant_id=?', [$t['id']]),
            'invoices' => rows('SELECT * FROM invoices WHERE tenant_id=? ORDER BY id DESC LIMIT 20', [$t['id']]),
            'plans' => rows('SELECT * FROM plans WHERE is_active=1 ORDER BY display_order'),
            'migration' => TemplateProvisioner::migrationPlan($t),
            'counts' => row('SELECT (SELECT COUNT(*) FROM bookings WHERE tenant_id=?) bookings, (SELECT COUNT(*) FROM customers WHERE tenant_id=?) customers, (SELECT COUNT(*) FROM staff WHERE tenant_id=? AND deleted_at IS NULL) staff, (SELECT COUNT(*) FROM services WHERE tenant_id=? AND deleted_at IS NULL) services', [$t['id'], $t['id'], $t['id'], $t['id']]),
            'audit' => rows('SELECT a.*, u.name FROM audit_logs a LEFT JOIN users u ON u.id=a.user_id WHERE a.tenant_id=? ORDER BY a.id DESC LIMIT 25', [$t['id']])], 'admin');
    }

    public function tenantStatus(string $id): void
    {
        require_super('tenants');
        $t = $this->tenantRow($id);
        $st = in_array(input('status'), ['trial', 'active', 'read_only', 'suspended', 'archived'], true) ? input('status') : $t['status'];
        update('tenants', ['status' => $st], 'id=?', [$t['id']]);
        if (input('extend_trial_days')) {
            $days = min(90, max(1, (int) input('extend_trial_days')));
            q('UPDATE subscriptions SET trial_ends_at = DATE_ADD(GREATEST(COALESCE(trial_ends_at, UTC_TIMESTAMP()), UTC_TIMESTAMP()), INTERVAL ? DAY), status="trial" WHERE tenant_id=? ORDER BY id DESC LIMIT 1', [$days, $t['id']]);
            update('tenants', ['status' => 'trial'], 'id=?', [$t['id']]);
            $st = 'trial (+' . $days . ' days)';
        }
        audit('admin.tenant_status', 'tenant', (int) $t['id'], ['status' => $st, 'reason' => input('reason')], (int) $t['id']);
        flash('success', 'Tenant status updated: ' . $st);
        redirect('/admin/tenants/' . $t['id']);
    }

    public function tenantSubscription(string $id): void
    {
        require_super('billing');
        $t = $this->tenantRow($id);
        $plan = row('SELECT * FROM plans WHERE id=?', [input_int('plan_id')]);
        if (!$plan) { flash('error', 'Choose a plan.'); back(); }
        $custom = [];
        foreach (array_keys(EntitlementService::LIMITS) as $k) if (($v = $_POST['limit'][$k] ?? '') !== '') $custom[$k] = $v === 'unlimited' ? null : (int) $v;
        SubscriptionService::changePlan((int) $t['id'], $plan, in_array(input('cycle'), ['monthly', 'annual', 'onetime'], true) ? input('cycle') : 'monthly', input('custom_price'), $custom, (bool) checkbox('mark_active'));
        flash('success', 'Subscription updated.');
        redirect('/admin/tenants/' . $t['id']);
    }

    /** Audited, time-limited support access to a tenant (requires a reason). */
    public function impersonate(string $id): void
    {
        $u = require_super('support');
        $t = $this->tenantRow($id);
        $reason = trim((string) input('reason'));
        if (mb_strlen($reason) < 5) { flash('error', 'Please give a reason for accessing this account.'); back(); }
        $mins = min(120, max(5, (int) input('minutes', 30)));
        $_SESSION['impersonate_tenant_id'] = (int) $t['id'];
        $_SESSION['impersonate_until'] = time() + $mins * 60;
        $_SESSION['impersonator_id'] = (int) $u['id'];
        $_SESSION['tenant_id'] = (int) $t['id'];
        audit('admin.impersonation_started', 'tenant', (int) $t['id'], ['reason' => $reason, 'minutes' => $mins], (int) $t['id']);
        flash('info', "Support mode: you are viewing {$t['name']} for $mins minutes. All actions are audited.");
        redirect('/app');
    }

    public function stopImpersonating(): void
    {
        require_login();
        $tid = (int) ($_SESSION['impersonate_tenant_id'] ?? 0);
        if ($tid) audit('admin.impersonation_ended', 'tenant', $tid, [], $tid);
        unset($_SESSION['impersonate_tenant_id'], $_SESSION['impersonate_until'], $_SESSION['impersonator_id'], $_SESSION['tenant_id']);
        redirect($tid ? '/admin/tenants/' . $tid : '/admin');
    }

    public function tenantMigrate(string $id): void
    {
        require_super('tenants');
        $t = $this->tenantRow($id);
        $plan = TemplateProvisioner::migrate((int) $t['id'], (bool) checkbox('include_conflicts'));
        flash('success', $plan['version'] ? 'Template migrated: ' . count($plan['changes']) . ' setting(s) updated, ' . count($plan['conflicts']) . ' customised setting(s) ' . (checkbox('include_conflicts') ? 'overwritten' : 'kept (new items merged)') . '.' : 'Tenant already on the latest template version.');
        redirect('/admin/tenants/' . $t['id']);
    }

    public function tenantInvoice(string $id): void
    {
        require_super('billing');
        $t = $this->tenantRow($id);
        $desc = trim((string) input('description')); $amt = (float) input('amount');
        if ($desc === '' || $amt <= 0) { flash('error', 'Description and amount are required.'); back(); }
        $type = in_array(input('type'), ['addon', 'custom', 'setup_fee', 'subscription'], true) ? input('type') : 'custom';
        $sub = EntitlementService::subscription($t);
        $inv = SubscriptionService::invoice((int) $t['id'], $sub['id'] ?? null, $type, [[$desc, max(1, (int) input('qty', 1)), $amt]], $t['currency'] ?: setting('platform_currency', 'LKR'), input('due_date') ?: null);
        audit('admin.invoice_created', 'invoice', $inv, ['amount' => $amt], (int) $t['id']);
        flash('success', 'Invoice created.');
        redirect('/admin/tenants/' . $t['id']);
    }

    // ---------------------------------------------------------------- plans
    public function plans(): void
    {
        require_super('plans');
        render('admin/plans/index', ['title' => 'Plans & packages', 'plans' => rows('SELECT p.*, (SELECT COUNT(*) FROM subscriptions s WHERE s.plan_id=p.id AND s.status NOT IN ("cancelled","expired")) subs FROM plans p ORDER BY display_order')], 'admin');
    }

    public function planForm(?string $id = null): void
    {
        require_super('plans');
        $p = $id ? row('SELECT * FROM plans WHERE id=?', [(int) $id]) : null;
        if ($id && !$p) abort(404);
        if (method() === 'POST') {
            $limits = [];
            foreach (array_keys(EntitlementService::LIMITS) as $k) { $v = trim((string) ($_POST['limits'][$k] ?? '')); $limits[$k] = $v === '' ? null : max(0, (int) $v); }
            $features = [];
            foreach (array_keys(EntitlementService::FEATURES) as $k) $features[$k] = !empty($_POST['features'][$k]);
            $features['modules'] = array_values(array_intersect(array_keys(TemplateProvisioner::MODULES), (array) ($_POST['modules'] ?? [])));
            $code = slugify((string) input('code')) ?: slugify((string) input('name'));
            if (val('SELECT id FROM plans WHERE code=? AND id<>?', [$code, $p['id'] ?? 0])) { flash('error', 'Plan code already used.'); back(); }
            $data = ['name' => input('name'), 'code' => $code, 'description' => input('description'), 'currency' => strtoupper(substr((string) input('currency', 'LKR'), 0, 3)),
                'monthly_price' => input_dec('monthly_price'), 'annual_price' => input_dec('annual_price'), 'onetime_price' => input_dec('onetime_price'), 'setup_fee' => input_dec('setup_fee'),
                'customization_fee' => input_dec('customization_fee'), 'trial_days' => max(0, (int) input('trial_days')), 'trial_requires_payment' => checkbox('trial_requires_payment'),
                'grace_days' => max(0, (int) input('grace_days')), 'expiry_mode' => in_array(input('expiry_mode'), ['read_only', 'restricted', 'suspended'], true) ? input('expiry_mode') : 'read_only',
                'limits' => jenc($limits), 'features' => jenc($features), 'support_tier' => input('support_tier'), 'is_public' => checkbox('is_public'), 'is_active' => checkbox('is_active'), 'display_order' => (int) input('display_order')];
            if ($p) update('plans', $data, 'id=?', [$p['id']]); else $p = ['id' => insert('plans', $data)];
            EntitlementService::flush();
            audit('admin.plan_saved', 'plan', (int) $p['id'], ['code' => $code]);
            flash('success', 'Plan saved. Existing subscribers get the new limits immediately (use custom limits per tenant to grandfather).');
            redirect('/admin/plans');
        }
        render('admin/plans/form', ['title' => $p ? 'Edit plan: ' . $p['name'] : 'New plan', 'p' => $p, 'limits' => jdec($p['limits'] ?? null), 'features' => jdec($p['features'] ?? null)], 'admin');
    }

    // ---------------------------------------------------------------- billing
    public function billing(): void
    {
        require_super('billing');
        $sql = 'SELECT i.*, t.name tenant_name FROM invoices i JOIN tenants t ON t.id=i.tenant_id WHERE 1';
        $p = [];
        $st = (string) input('status', 'open');
        if ($st !== 'all') { $sql .= ' AND i.status=?'; $p[] = $st; }
        render('admin/billing', ['title' => 'Invoices & payments', 'status' => $st, 'page' => paginate($sql . ' ORDER BY i.id DESC', $p, 40),
            'payments' => rows('SELECT pp.*, t.name tenant_name, i.number FROM platform_payments pp JOIN tenants t ON t.id=pp.tenant_id LEFT JOIN invoices i ON i.id=pp.invoice_id ORDER BY pp.id DESC LIMIT 20'),
            'totals' => row('SELECT COALESCE(SUM(CASE WHEN status IN ("open","overdue") THEN total-amount_paid END),0) outstanding, COALESCE(SUM(CASE WHEN status="paid" AND paid_at>=? THEN total END),0) month FROM invoices', [gmdate('Y-m-01')])], 'admin');
    }

    public function invoicePay(string $id): void
    {
        require_super('billing');
        $inv = row('SELECT * FROM invoices WHERE id=?', [(int) $id]);
        if (!$inv || !in_array($inv['status'], ['open', 'overdue'], true)) { flash('error', 'Invoice cannot be paid.'); back(); }
        $amt = input('amount') !== null && input('amount') !== '' ? (float) input('amount') : (float) $inv['total'] - (float) $inv['amount_paid'];
        SubscriptionService::recordPayment((int) $inv['id'], $amt, in_array(input('method'), ['bank', 'cash', 'card', 'online', 'adjustment'], true) ? input('method') : 'bank', input('reference') ?: null);
        $owner = row('SELECT u.email FROM tenant_users tu JOIN users u ON u.id=tu.user_id WHERE tu.tenant_id=? AND tu.role="owner" LIMIT 1', [$inv['tenant_id']]);
        if ($owner) NotificationService::platformEmail($owner['email'], "Payment received – {$inv['number']}", 'Thank you! We received ' . money($amt, $inv['currency']) . " for invoice {$inv['number']}.", 'inv-paid:' . $inv['id'] . ':' . $amt, (int) $inv['tenant_id']);
        flash('success', 'Payment recorded.');
        back();
    }

    public function invoiceVoid(string $id): void
    {
        require_super('billing');
        update('invoices', ['status' => 'void'], 'id=? AND status IN ("open","overdue","draft")', [(int) $id]);
        audit('admin.invoice_void', 'invoice', (int) $id, ['reason' => input('reason')]);
        flash('success', 'Invoice voided.');
        back();
    }

    public function coupons(): void
    {
        require_super('billing');
        if (method() === 'POST') {
            if ($d = input_int('delete')) q('DELETE FROM coupons WHERE id=?', [$d]);
            elseif (input('code')) insert('coupons', ['code' => strtoupper(preg_replace('/[^A-Za-z0-9_-]/', '', (string) input('code'))), 'discount_type' => input('discount_type') === 'fixed' ? 'fixed' : 'percent',
                'discount_value' => input_dec('discount_value'), 'valid_until' => input('valid_until') ?: null, 'max_uses' => input_int('max_uses'), 'is_active' => 1]);
            redirect('/admin/coupons');
        }
        render('admin/coupons', ['title' => 'Coupons', 'items' => rows('SELECT * FROM coupons ORDER BY id DESC')], 'admin');
    }

    // ---------------------------------------------------------------- integrations (encrypted credentials)
    private const SECRET_KEYS = ['smtp_pass', 'sms_api_key', 'dialog_esmsqk', 'wa_access_token', 'wa_app_secret', 'wa_ecodes_key', 'payment_secret'];
    private const INTEGRATION_KEYS = ['email_driver', 'mail_from_address', 'mail_from_name', 'smtp_host', 'smtp_port', 'smtp_user', 'smtp_pass', 'smtp_secure',
        'sms_driver', 'sms_user_id', 'sms_api_key', 'sms_sender_id', 'sms_http_url', 'dialog_mode', 'dialog_esmsqk', 'whatsapp_driver', 'wa_ecodes_url', 'wa_ecodes_key', 'wa_phone_number_id', 'wa_access_token', 'wa_app_secret', 'wa_verify_token', 'wa_default_template', 'wa_template_lang',
        'payment_gateway', 'payment_merchant_id', 'payment_secret'];

    public function integrations(): void
    {
        require_super('integrations');
        if (method() === 'POST') {
            foreach (self::INTEGRATION_KEYS as $k) {
                if (!array_key_exists($k, $_POST)) continue;
                $v = trim((string) $_POST[$k]);
                $secret = in_array($k, self::SECRET_KEYS, true);
                if ($secret && $v === '') continue; // keep existing secret when left blank
                set_setting($k, $v, $secret);
            }
            audit('admin.integrations_updated', 'platform', null, ['keys' => array_values(array_intersect(self::INTEGRATION_KEYS, array_keys($_POST)))]);
            flash('success', 'Integrations saved. Secrets are stored encrypted.');
            redirect('/admin/integrations');
        }
        $vals = [];
        foreach (self::INTEGRATION_KEYS as $k) $vals[$k] = in_array($k, self::SECRET_KEYS, true) ? (setting($k) ? '••••••••' : '') : setting($k, '');
        render('admin/integrations', ['title' => 'Integrations', 'v' => $vals, 'webhook' => url('/webhooks/whatsapp')], 'admin');
    }

    /** Live connection checks for the messaging providers (Dialog eSMS, ECODES WA) and a test send. */
    public function integrationCheck(): void
    {
        require_super('integrations');
        $what = (string) input('check');
        $fmt = fn($j) => is_array($j) ? mb_substr(json_encode($j['data'] ?? $j, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE), 0, 400) : (string) $j;
        switch ($what) {
            case 'dialog_login':
                [$tok, $err, $ud] = MessagingProviders::dialogLogin(true);
                $tok ? flash('success', 'Dialog eSMS login OK' . ($ud ? ' · default mask: ' . ($ud['defaultMask'] ?? '-') . ' · wallet balance: Rs. ' . ($ud['walletBalance'] ?? '-') : '') . '. Token cached for 12 hours.')
                     : flash('error', $err);
                break;
            case 'wa_status':
            case 'wa_usage':
                [$code, $j, $err] = $what === 'wa_status' ? MessagingProviders::ecodesStatus() : MessagingProviders::ecodesUsage();
                $code >= 200 && $code < 300 ? flash('success', 'ECODES ' . ($what === 'wa_status' ? 'status' : 'usage') . ': ' . $fmt($j))
                    : flash('error', 'ECODES: ' . (MessagingProviders::ECODES_ERRORS[$code] ?? ($err ?: 'HTTP ' . $code)));
                break;
            case 'wa_on':
                $n = (string) input('number');
                [$code, $j, $err] = MessagingProviders::ecodesOnWhatsApp($n);
                $code >= 200 && $code < 300 ? flash('success', e($n) . ': ' . $fmt($j)) : flash('error', 'ECODES: ' . (MessagingProviders::ECODES_ERRORS[$code] ?? ($err ?: 'HTTP ' . $code)));
                break;
            case 'send_test':
                $ch = in_array(input('channel'), ['email', 'sms', 'whatsapp'], true) ? input('channel') : 'sms';
                $to = trim((string) input('to'));
                if ($to === '') { flash('error', 'Enter a recipient.'); break; }
                [$ok, $err] = NotificationService::sendPlatformTest($ch, $to);
                $ok ? flash('success', 'Test ' . $ch . ' sent to ' . $to . ' via ' . setting($ch . '_driver', 'log') . '.') : flash('error', 'Test failed: ' . $err);
                break;
        }
        audit('admin.integration_check', 'platform', null, ['check' => $what]);
        redirect('/admin/integrations');
    }

    public function notificationTemplates(): void
    {
        require_super('content');
        $event = array_key_exists((string) input('event'), NotificationService::EVENTS) ? input('event') : 'booking_confirmed';
        if (method() === 'POST') {
            $body = (string) input('body');
            if ($bad = NotificationService::invalidPlaceholders($body . ' ' . input('subject'))) { flash('error', 'Unknown placeholders: ' . implode(', ', $bad)); back(); }
            $ch = isset(NotificationService::CHANNELS[input('channel')]) ? input('channel') : 'email';
            $rc = input('recipient') === 'business' ? 'business' : 'customer';
            $data = ['subject' => input('subject') ?: null, 'body' => $body, 'is_active' => checkbox('is_active'), 'provider_template_name' => input('provider_template_name') ?: null];
            if ($id = val('SELECT id FROM notification_templates WHERE tenant_id IS NULL AND event=? AND channel=? AND recipient=?', [$event, $ch, $rc])) update('notification_templates', $data, 'id=?', [$id]);
            else insert('notification_templates', $data + ['event' => $event, 'channel' => $ch, 'recipient' => $rc]);
            audit('admin.notification_template', 'notification_template', null, compact('event', 'ch', 'rc'));
            flash('success', 'Default template saved.');
            redirect('/admin/notification-templates?event=' . $event);
        }
        render('admin/notification_templates', ['title' => 'Default message templates', 'event' => $event,
            'list' => rows('SELECT * FROM notification_templates WHERE tenant_id IS NULL AND event=? ORDER BY recipient, channel', [$event])], 'admin');
    }

    public function messages(): void
    {
        require_super('support');
        $sql = 'SELECT l.*, t.name tenant_name FROM notification_logs l LEFT JOIN tenants t ON t.id=l.tenant_id WHERE 1';
        $p = [];
        foreach (['status', 'channel'] as $f) if (input($f)) { $sql .= " AND l.$f=?"; $p[] = input($f); }
        if (input('tenant')) { $sql .= ' AND t.name LIKE ?'; $p[] = '%' . input('tenant') . '%'; }
        render('admin/messages', ['title' => 'Message logs', 'page' => paginate($sql . ' ORDER BY l.id DESC', $p, 50),
            'summary' => rows('SELECT channel, status, COUNT(*) n FROM notification_logs WHERE created_at>=? GROUP BY channel, status', [gmdate('Y-m-d H:i:s', strtotime('-7 days'))])], 'admin');
    }

    // ---------------------------------------------------------------- tutorials
    public function tutorials(): void
    {
        require_super('tutorials');
        if (method() === 'POST' && input('category_name')) {
            insert('tutorial_categories', ['name' => input('category_name'), 'audience' => input('audience') ?: 'all', 'display_order' => (int) input('display_order')]);
            redirect('/admin/tutorials');
        }
        render('admin/tutorials/index', ['title' => 'Tutorials & help centre', 'categories' => rows('SELECT * FROM tutorial_categories ORDER BY display_order'),
            'items' => rows('SELECT t.*, c.name category, (SELECT COUNT(*) FROM tutorial_progress p WHERE p.tutorial_id=t.id) completions FROM tutorials t LEFT JOIN tutorial_categories c ON c.id=t.category_id ORDER BY c.display_order, t.display_order')], 'admin');
    }

    public function tutorialForm(string $id): void
    {
        require_super('tutorials');
        $tu = $id === 'new' ? null : row('SELECT * FROM tutorials WHERE id=?', [(int) $id]);
        if ($id !== 'new' && !$tu) abort(404);
        if (method() === 'POST') {
            if (input('delete') && $tu) { q('DELETE FROM tutorials WHERE id=?', [$tu['id']]); flash('success', 'Deleted.'); redirect('/admin/tutorials'); }
            $slug = slugify((string) (input('slug') ?: input('title')));
            $lang = in_array(input('language'), ['en', 'si', 'ta'], true) ? input('language') : 'en';
            if (val('SELECT id FROM tutorials WHERE slug=? AND language=? AND id<>?', [$slug, $lang, $tu['id'] ?? 0])) { flash('error', 'Slug already used for this language.'); back(); }
            $v = (string) input('video_url');
            $data = ['category_id' => input_int('category_id'), 'title' => input('title'), 'slug' => $slug, 'language' => $lang,
                'type' => in_array(input('type'), ['article', 'video', 'pdf', 'faq'], true) ? input('type') : 'article',
                'video_url' => preg_match('#^https://(www\.)?(youtube\.com|youtu\.be|vimeo\.com)/#', $v) ? $v : null, 'body' => input('body'),
                'audience' => input('audience') ?: 'all', 'is_premium' => checkbox('is_premium'), 'status' => input('status') === 'published' ? 'published' : 'draft',
                'publish_at' => input('publish_at') ? str_replace('T', ' ', input('publish_at')) . ':00' : null, 'display_order' => (int) input('display_order')];
            if ($tu) update('tutorials', $data, 'id=?', [$tu['id']]); else insert('tutorials', $data);
            audit('admin.tutorial_saved', 'tutorial', $tu['id'] ?? null, ['slug' => $slug]);
            flash('success', 'Tutorial saved.');
            redirect('/admin/tutorials');
        }
        render('admin/tutorials/form', ['title' => $tu ? 'Edit tutorial' : 'New tutorial', 'tu' => $tu, 'categories' => rows('SELECT * FROM tutorial_categories ORDER BY display_order')], 'admin');
    }

    // ---------------------------------------------------------------- audit, settings, staff, reviews
    public function audit(): void
    {
        require_super('audit');
        $sql = 'SELECT a.*, u.name user_name, im.name imp_name, t.name tenant_name FROM audit_logs a LEFT JOIN users u ON u.id=a.user_id LEFT JOIN users im ON im.id=a.impersonator_id LEFT JOIN tenants t ON t.id=a.tenant_id WHERE 1';
        $p = [];
        if ($q = input('q')) { $sql .= ' AND a.action LIKE ?'; $p[] = "%$q%"; }
        if (input('impersonation')) $sql .= ' AND a.impersonator_id IS NOT NULL';
        render('admin/audit', ['title' => 'Audit & security', 'page' => paginate($sql . ' ORDER BY a.id DESC', $p, 50),
            'logins' => rows('SELECT l.*, u.name FROM login_logs l LEFT JOIN users u ON u.id=l.user_id ORDER BY l.id DESC LIMIT 20')], 'admin');
    }

    public function settings(): void
    {
        require_super('settings');
        $keys = ['platform_name', 'platform_email', 'platform_currency', 'platform_tax_pct', 'bank_details', 'support_phone', 'support_whatsapp', 'default_signup_plan', 'terms_url', 'privacy_url', 'maintenance_message'];
        if (method() === 'POST') {
            foreach ($keys as $k) if (array_key_exists($k, $_POST)) set_setting($k, trim((string) $_POST[$k]));
            audit('admin.settings_updated', 'platform');
            flash('success', 'Platform settings saved.');
            redirect('/admin/settings');
        }
        $v = [];
        foreach ($keys as $k) $v[$k] = setting($k, '');
        render('admin/settings', ['title' => 'Platform settings', 'v' => $v, 'plans' => rows('SELECT code, name FROM plans WHERE is_active=1')], 'admin');
    }

    public function users(): void
    {
        $me = require_super('users');
        if (method() === 'POST') {
            if ($me['platform_role'] && $me['platform_role'] !== 'super_admin') abort(403);
            $email = strtolower(trim((string) input('email')));
            $role = in_array(input('platform_role'), ['super_admin', 'support', 'billing', 'content'], true) ? input('platform_role') : 'support';
            if (input('remove')) {
                if ((int) input('remove') === (int) $me['id']) { flash('error', 'You cannot remove yourself.'); back(); }
                update('users', ['is_super_admin' => 0, 'platform_role' => null], 'id=?', [(int) input('remove')]);
                audit('admin.staff_removed', 'user', (int) input('remove'));
            } elseif (valid_email($email)) {
                $u = row('SELECT * FROM users WHERE email=?', [$email]);
                if ($u) update('users', ['is_super_admin' => 1, 'platform_role' => $role], 'id=?', [$u['id']]);
                else {
                    $uid = insert('users', ['name' => input('name') ?: $email, 'email' => $email, 'password_hash' => password_hash(token(16), PASSWORD_DEFAULT), 'is_super_admin' => 1, 'platform_role' => $role]);
                    $tok = token(24);
                    insert('password_resets', ['user_id' => $uid, 'token_hash' => hash('sha256', $tok), 'expires_at' => gmdate('Y-m-d H:i:s', time() + 7 * 86400)]);
                    NotificationService::platformEmail($email, 'MyTask platform access', "You have been given MyTask platform access ($role).\nSet your password: " . url('/reset-password/' . $tok));
                }
                audit('admin.staff_added', 'user', null, ['email' => $email, 'role' => $role]);
            }
            redirect('/admin/users');
        }
        render('admin/users', ['title' => 'Platform staff', 'users' => rows('SELECT * FROM users WHERE is_super_admin=1 ORDER BY name')], 'admin');
    }

    public function reviews(): void
    {
        require_super('support');
        render('admin/reviews', ['title' => 'Flagged reviews', 'items' => rows('SELECT r.*, t.name tenant_name FROM reviews r JOIN tenants t ON t.id=r.tenant_id WHERE r.status IN ("flagged","pending") ORDER BY r.status="flagged" DESC, r.id DESC LIMIT 100')], 'admin');
    }

    public function reviewModerate(string $id): void
    {
        $u = require_super('support');
        $r = row('SELECT * FROM reviews WHERE id=?', [(int) $id]);
        if (!$r) abort(404);
        try { ReviewService::moderate((int) $r['tenant_id'], (int) $r['id'], (string) input('action'), input('reason') ?: 'Platform moderation', (int) $u['id']); flash('success', 'Review updated.'); }
        catch (DomainException $e) { flash('error', $e->getMessage()); }
        audit('admin.review_moderated', 'review', (int) $r['id'], ['action' => input('action')], (int) $r['tenant_id']);
        back();
    }
}
