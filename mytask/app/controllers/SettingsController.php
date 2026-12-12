<?php
class SettingsController
{
    // ---------------------------------------------------------------- general
    public function index(): void
    {
        $t = require_tenant('settings');
        $tid = (int) $t['id'];
        if (method() === 'POST') {
            require_writable();
            $tz = in_array(input('timezone'), DateTimeZone::listIdentifiers(), true) ? input('timezone') : $t['timezone'];
            $slug = slugify((string) input('slug')) ?: $t['slug'];
            if ($slug !== $t['slug'] && (val('SELECT id FROM tenants WHERE slug=? AND id<>?', [$slug, $tid]) || in_array($slug, ['admin', 'app', 'api', 'login', 'register', 'book', 'business'], true))) { flash('error', 'That page address is taken.'); back(); }
            $data = ['name' => trim((string) input('name')) ?: $t['name'], 'slug' => $slug, 'timezone' => $tz, 'currency' => strtoupper(substr((string) input('currency', 'LKR'), 0, 3)),
                'language' => in_array(input('language'), ['en', 'si', 'ta'], true) ? input('language') : 'en'];
            if (EntitlementService::feature('custom_domain')) {
                $d = strtolower(trim((string) input('custom_domain')));
                $data['custom_domain'] = $d && preg_match('/^([a-z0-9-]+\.)+[a-z]{2,}$/', $d) && !val('SELECT id FROM tenants WHERE custom_domain=? AND id<>?', [$d, $tid]) ? $d : null;
            }
            update('tenants', $data, 'id=?', [$tid]);
            $cfg = $t['cfg'];
            foreach (['staff', 'staff_plural', 'service', 'services', 'booking', 'bookings', 'customer', 'customers'] as $k) {
                if (($v = trim((string) ($_POST['term'][$k] ?? ''))) !== '') $cfg['terminology'][$k] = mb_substr($v, 0, 40);
            }
            save_tenant_config($cfg);
            audit('settings.general', 'tenant', $tid);
            flash('success', 'Settings saved.');
            redirect('/app/settings');
        }
        render('app/settings/index', ['title' => 'Settings', 't' => row('SELECT * FROM tenants WHERE id=?', [$tid]), 'terms' => tcfg('terminology', []),
            'tpl' => row('SELECT it.name, tv.version_no, (SELECT MAX(version_no) FROM template_versions WHERE template_id=it.id) latest FROM industry_templates it LEFT JOIN template_versions tv ON tv.id=? WHERE it.id=?', [$t['template_version_id'], $t['template_id']])]);
    }

    // ---------------------------------------------------------------- booking rules & policies
    public function booking(): void
    {
        $t = require_tenant('settings');
        if (method() === 'POST') {
            require_writable();
            $cfg = $t['cfg'];
            $b = $cfg['booking'] ?? [];
            foreach (['auto_confirm', 'allow_staff_choice', 'allow_multi_service', 'require_email', 'require_deposit_online', 'waitlist', 'branch_selection'] as $k) $b[$k] = (bool) checkbox($k);
            foreach (['cancel_cutoff_hours', 'reschedule_cutoff_hours', 'deposit_hold_minutes', 'rebook_after_days', 'late_arrival_minutes', 'date_hold_days', 'quote_validity_days', 'max_upload_mb'] as $k) if (input($k) !== null) $b[$k] = max(0, (int) input($k));
            $b['default_tax_pct'] = max(0, (float) input('default_tax_pct'));
            $b['policies'] = mb_substr((string) input('policies'), 0, 5000);
            $b['policy_text'] = $b['policies'];
            $b['payment_instructions'] = mb_substr((string) input('payment_instructions'), 0, 2000);
            $cfg['booking'] = $b;
            save_tenant_config($cfg);
            audit('settings.booking', 'tenant', (int) $t['id']);
            flash('success', 'Booking rules saved.');
            redirect('/app/settings/booking');
        }
        render('app/settings/booking', ['title' => 'Booking rules & policies', 'b' => tcfg('booking', [])]);
    }

    // ---------------------------------------------------------------- booking form builder
    public function form(): void
    {
        $t = require_tenant('settings');
        if (method() === 'POST') {
            require_writable();
            $fields = [];
            $seen = [];
            foreach ((array) ($_POST['fields'] ?? []) as $f) {
                $label = trim((string) ($f['label'] ?? ''));
                if ($label === '') continue;
                $key = preg_replace('/[^a-z0-9_]/', '', strtolower((string) ($f['key'] ?? ''))) ?: str_replace('-', '_', slugify($label));
                if (isset($seen[$key])) $key .= '_' . count($seen);
                $seen[$key] = true;
                $fields[] = ['key' => $key, 'label' => mb_substr($label, 0, 80), 'type' => in_array($f['type'] ?? '', TemplateProvisioner::FIELD_TYPES, true) ? $f['type'] : 'text',
                    'required' => !empty($f['required']), 'visible' => !empty($f['visible']), 'help' => mb_substr((string) ($f['help'] ?? ''), 0, 200),
                    'options' => array_values(array_filter(array_map('trim', explode(',', (string) ($f['options'] ?? '')))))];
            }
            $cfg = $t['cfg'];
            $cfg['form_fields'] = $fields;
            save_tenant_config($cfg);
            audit('settings.form', 'tenant', (int) $t['id']);
            flash('success', 'Booking form saved.');
            redirect('/app/settings/form');
        }
        render('app/settings/form', ['title' => 'Booking form', 'fields' => tcfg('form_fields', [])]);
    }

    // ---------------------------------------------------------------- workflow
    public function workflow(): void
    {
        $t = require_tenant('settings');
        $wf = workflow();
        if (method() === 'POST') {
            require_writable();
            // Business can rename and recolour statuses and choose notification; keys/structure come from the template (safe).
            foreach ($wf['statuses'] as &$s) {
                $in = $_POST['st'][$s['key']] ?? null;
                if (!$in) continue;
                if (trim((string) ($in['label'] ?? '')) !== '') $s['label'] = mb_substr(trim($in['label']), 0, 40);
                if (preg_match('/^#[0-9a-f]{6}$/i', (string) ($in['color'] ?? ''))) $s['color'] = $in['color'];
                $s['notify'] = isset(NotificationService::EVENTS[$in['notify'] ?? '']) ? $in['notify'] : null;
                $s['review'] = !empty($in['review']);
            }
            unset($s);
            $keys = array_column($wf['statuses'], 'key');
            $tr = [];
            foreach ($keys as $from) $tr[$from] = array_values(array_intersect($keys, array_keys((array) ($_POST['tr'][$from] ?? []))));
            $wf['transitions'] = $tr;
            $cfg = $t['cfg'];
            $cfg['workflow'] = $wf;
            save_tenant_config($cfg);
            audit('settings.workflow', 'tenant', (int) $t['id']);
            flash('success', 'Workflow saved.');
            redirect('/app/settings/workflow');
        }
        render('app/settings/workflow', ['title' => 'Booking workflow', 'wf' => $wf]);
    }

    // ---------------------------------------------------------------- branches
    public function branches(): void
    {
        $t = require_tenant('settings');
        $tid = (int) $t['id'];
        if (method() === 'POST') {
            require_writable();
            if ($del = input_int('delete')) update('branches', ['deleted_at' => now_utc()], 'id=? AND tenant_id=?', [$del, $tid]);
            elseif (input('name')) {
                EntitlementService::enforce('max_branches');
                insert('branches', ['tenant_id' => $tid, 'name' => input('name'), 'address' => input('address'), 'phone' => normalize_phone((string) input('phone')) ?: null]);
            }
            flash('success', 'Branches updated.');
            redirect('/app/settings/branches');
        }
        render('app/settings/branches', ['title' => 'Branches', 'items' => rows('SELECT * FROM branches WHERE tenant_id=? AND deleted_at IS NULL ORDER BY name', [$tid]),
            'limit' => EntitlementService::limit($t, 'max_branches')]);
    }

    // ---------------------------------------------------------------- team & roles
    public static function inviteUser(array $t, string $email, string $name, string $role, ?int $staffId = null): bool
    {
        $email = strtolower(trim($email));
        if (!valid_email($email) || !isset(ROLE_LABELS[$role]) || $role === 'owner' && role() !== 'owner') return false;
        if (!EntitlementService::allows($t, 'max_users')) { flash('error', 'Your plan’s team login limit has been reached.'); return false; }
        $u = row('SELECT * FROM users WHERE email=?', [$email]);
        $isNew = !$u;
        if (!$u) $u = ['id' => insert('users', ['name' => $name ?: $email, 'email' => $email, 'password_hash' => password_hash(token(16), PASSWORD_DEFAULT), 'status' => 'active']), 'name' => $name ?: $email, 'email' => $email];
        if (val('SELECT id FROM tenant_users WHERE tenant_id=? AND user_id=?', [$t['id'], $u['id']])) { flash('warn', 'That person already has access.'); return false; }
        insert('tenant_users', ['tenant_id' => $t['id'], 'user_id' => $u['id'], 'role' => $role, 'staff_id' => $staffId, 'status' => 'active']);
        if ($staffId) update('staff', ['user_id' => $u['id']], 'id=? AND tenant_id=?', [$staffId, $t['id']]);
        $tok = token(24);
        insert('password_resets', ['user_id' => $u['id'], 'token_hash' => hash('sha256', $tok), 'expires_at' => gmdate('Y-m-d H:i:s', time() + 7 * 86400)]);
        NotificationService::platformEmail($email, "You've been invited to {$t['name']} on MyTask",
            "Hi {$u['name']},\n\n{$t['name']} has given you access to MyTask as " . ROLE_LABELS[$role] . ".\n\n" .
            ($isNew ? "Set your password here (link valid 7 days):\n" . url('/reset-password/' . $tok) : "Log in with your existing account:\n" . url('/login') . "\n(Forgot your password? " . url('/reset-password/' . $tok) . ")"), null, (int) $t['id']);
        audit('team.invited', 'user', (int) $u['id'], ['role' => $role, 'email' => $email], (int) $t['id']);
        flash('success', "Invitation sent to $email.");
        return true;
    }

    public function team(): void
    {
        $t = require_tenant('team');
        $tid = (int) $t['id'];
        if (method() === 'POST') {
            require_writable();
            self::inviteUser($t, (string) input('email'), (string) input('name'), (string) input('role'), input_int('staff_id') && val('SELECT id FROM staff WHERE id=? AND tenant_id=?', [input_int('staff_id'), $tid]) ? input_int('staff_id') : null);
            redirect('/app/team');
        }
        render('app/settings/team', ['title' => 'Team & roles',
            'members' => rows('SELECT tu.*, u.name, u.email, u.last_login_at, s.name staff_name FROM tenant_users tu JOIN users u ON u.id=tu.user_id LEFT JOIN staff s ON s.id=tu.staff_id WHERE tu.tenant_id=? ORDER BY FIELD(tu.role,"owner","manager","receptionist","accountant","staff"), u.name', [$tid]),
            'staff' => rows('SELECT id, name FROM staff WHERE tenant_id=? AND deleted_at IS NULL AND user_id IS NULL ORDER BY name', [$tid]),
            'usage' => EntitlementService::usage($t, 'max_users'), 'limit' => EntitlementService::limit($t, 'max_users')]);
    }

    public function teamUpdate(string $id): void
    {
        $t = require_tenant('team');
        require_writable();
        $m = row('SELECT * FROM tenant_users WHERE id=? AND tenant_id=?', [(int) $id, $t['id']]);
        if (!$m) abort(404);
        $owners = (int) val('SELECT COUNT(*) FROM tenant_users WHERE tenant_id=? AND role="owner" AND status="active"', [$t['id']]);
        if ($m['role'] === 'owner' && $owners <= 1 && (input('action') === 'remove' || input('role') !== 'owner' || input('status') === 'disabled')) { flash('error', 'A business must keep at least one active owner.'); back(); }
        if ((int) $m['user_id'] === (int) current_user()['id'] && input('action') === 'remove') { flash('error', 'You cannot remove yourself.'); back(); }
        if (input('action') === 'remove') {
            q('DELETE FROM tenant_users WHERE id=?', [$m['id']]);
            q('UPDATE staff SET user_id=NULL WHERE user_id=? AND tenant_id=?', [$m['user_id'], $t['id']]);
            audit('team.removed', 'user', (int) $m['user_id']);
            flash('success', 'Access removed.');
            redirect('/app/team');
        }
        $role = isset(ROLE_LABELS[input('role')]) ? input('role') : $m['role'];
        if ($role === 'owner' && role() !== 'owner') $role = $m['role'];
        $overrides = [];
        foreach (['bookings.delete', 'payments.refund', 'customers.export', 'reports.view', 'settings', 'customers.sensitive'] as $p) {
            $v = $_POST['perm'][$p] ?? '';
            if ($v === 'allow') $overrides[$p] = true; elseif ($v === 'deny') $overrides[$p] = false;
        }
        update('tenant_users', ['role' => $role, 'status' => input('status') === 'disabled' ? 'disabled' : 'active', 'permission_overrides' => $overrides ? jenc($overrides) : null,
            'staff_id' => input_int('staff_id') && val('SELECT id FROM staff WHERE id=? AND tenant_id=?', [input_int('staff_id'), $t['id']]) ? input_int('staff_id') : null], 'id=?', [$m['id']]);
        audit('team.updated', 'user', (int) $m['user_id'], ['role' => $role, 'overrides' => $overrides]);
        flash('success', 'Team member updated.');
        redirect('/app/team');
    }

    // ---------------------------------------------------------------- billing (tenant side)
    public function billing(): void
    {
        $t = require_tenant('billing.view');
        $tid = (int) $t['id'];
        $sub = EntitlementService::subscription($t);
        $usage = [];
        foreach (EntitlementService::LIMITS as $k => $l) $usage[$k] = [$l, EntitlementService::usage($t, $k), EntitlementService::limit($t, $k)];
        render('app/settings/billing', ['title' => 'Plan & billing', 'sub' => $sub, 'usage' => $usage, 'trialLeft' => SubscriptionService::trialDaysLeft($t),
            'plans' => rows('SELECT * FROM plans WHERE is_public=1 AND is_active=1 ORDER BY display_order'),
            'invoices' => rows('SELECT * FROM invoices WHERE tenant_id=? ORDER BY id DESC LIMIT 50', [$tid]),
            'bank' => setting('bank_details', '')]);
    }

    public function billingRequest(): void
    {
        $t = require_tenant('billing');
        $tid = (int) $t['id'];
        if (input('action') === 'reference') {
            $inv = row('SELECT * FROM invoices WHERE id=? AND tenant_id=?', [input_int('invoice_id'), $tid]);
            if ($inv && ($ref = trim((string) input('reference')))) {
                update('invoices', ['notes' => trim(($inv['notes'] ?? '') . "\nPayment reference submitted " . gmdate('Y-m-d') . ': ' . mb_substr($ref, 0, 200))], 'id=?', [$inv['id']]);
                NotificationService::platformEmail(setting('platform_email'), "Payment reference for {$inv['number']}", "{$t['name']} submitted a payment reference for {$inv['number']}: $ref\n" . url('/admin/billing'), null, $tid);
                audit('billing.reference_submitted', 'invoice', (int) $inv['id']);
                flash('success', 'Thank you. We will confirm your payment shortly.');
            }
            redirect('/app/billing');
        }
        $plan = row('SELECT * FROM plans WHERE id=? AND is_public=1 AND is_active=1', [input_int('plan_id')]);
        $cycle = in_array(input('cycle'), ['monthly', 'annual', 'onetime'], true) ? input('cycle') : 'monthly';
        if (!$plan || ($cycle === 'onetime' && (float) $plan['onetime_price'] <= 0)) { flash('error', 'Please choose a valid plan.'); redirect('/app/billing'); }
        if ($plan['code'] === 'enterprise' || ($cycle !== 'onetime' && (float) $plan['monthly_price'] <= 0 && (float) $plan['annual_price'] <= 0 && $plan['code'] !== 'trial')) {
            $tk = insert('support_tickets', ['tenant_id' => $tid, 'user_id' => current_user()['id'], 'subject' => 'Plan enquiry: ' . $plan['name'], 'priority' => 'normal', 'status' => 'open']);
            insert('support_messages', ['ticket_id' => $tk, 'user_id' => current_user()['id'], 'body' => "We are interested in the {$plan['name']} plan ($cycle). " . input('message')]);
            flash('success', 'Thanks! Our team will contact you about a custom quote.');
            redirect('/app/support/' . $tk);
        }
        SubscriptionService::changePlan($tid, $plan, $cycle, null);
        NotificationService::platformEmail(setting('platform_email'), "Plan change: {$t['name']} → {$plan['name']}", "{$t['name']} selected {$plan['name']} ($cycle). Invoice raised.\n" . url('/admin/tenants/' . $tid), null, $tid);
        flash('success', "You're now on {$plan['name']}. Please settle the invoice below to keep your account active.");
        redirect('/app/billing');
    }

    public function invoice(string $id): void
    {
        $t = require_tenant('billing.view');
        $inv = row('SELECT * FROM invoices WHERE id=? AND tenant_id=?', [(int) $id, $t['id']]);
        if (!$inv) abort(404);
        render('app/settings/invoice', ['title' => 'Invoice ' . $inv['number'], 'inv' => $inv, 'items' => rows('SELECT * FROM invoice_items WHERE invoice_id=?', [$inv['id']]),
            'payments' => rows('SELECT * FROM platform_payments WHERE invoice_id=?', [$inv['id']]), 't' => $t, 'bank' => setting('bank_details', '')], 'public');
    }

    public function audit(): void
    {
        $t = require_tenant('audit');
        $sql = 'SELECT a.*, u.name user_name, im.name imp_name FROM audit_logs a LEFT JOIN users u ON u.id=a.user_id LEFT JOIN users im ON im.id=a.impersonator_id WHERE a.tenant_id=?';
        $p = [$t['id']];
        if ($s = input('q')) { $sql .= ' AND a.action LIKE ?'; $p[] = "%$s%"; }
        render('app/settings/audit', ['title' => 'Audit log', 'page' => paginate($sql . ' ORDER BY a.id DESC', $p, 50)]);
    }
}
