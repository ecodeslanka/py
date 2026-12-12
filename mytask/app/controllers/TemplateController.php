<?php
/** Industry Template Generator (spec 6): build, validate, version and publish industry configurations. */
class TemplateController
{
    private function tpl(string $id): array
    {
        $t = row('SELECT it.*, i.name industry_name, i.code industry_code FROM industry_templates it JOIN industries i ON i.id=it.industry_id WHERE it.id=?', [(int) $id]);
        if (!$t) abort(404, 'Template not found.');
        return $t;
    }

    public function industries(): void
    {
        require_super('templates');
        if (method() === 'POST') {
            $code = preg_replace('/[^a-z0-9_]/', '', strtolower((string) input('code')));
            if (!$code || !input('name')) { flash('error', 'Name and code are required.'); back(); }
            $data = ['name' => input('name'), 'code' => $code, 'description' => input('description'), 'icon' => mb_substr((string) input('icon'), 0, 20),
                'status' => in_array(input('status'), ['draft', 'published', 'archived'], true) ? input('status') : 'draft', 'display_order' => (int) input('display_order')];
            if ($id = input_int('id')) update('industries', $data, 'id=?', [$id]);
            else {
                if (val('SELECT id FROM industries WHERE code=?', [$code])) { flash('error', 'Industry code exists.'); back(); }
                $id = insert('industries', $data);
                // start a draft template from the closest default
                $cfg = TemplateProvisioner::defaultConfig(input('base') === 'photography' ? 'photography' : 'salon');
                $cfg['industry'] = $code;
                $tid = insert('industry_templates', ['industry_id' => $id, 'name' => input('name') . ' template', 'code' => $code, 'icon' => $data['icon'], 'status' => 'draft', 'draft_config' => jenc($cfg), 'created_by' => current_user()['id']]);
                update('industries', ['default_template_id' => $tid], 'id=?', [$id]);
            }
            audit('admin.industry_saved', 'industry', $id, ['code' => $code]);
            flash('success', 'Industry saved.');
            redirect('/admin/industries');
        }
        render('admin/templates/industries', ['title' => 'Industries', 'items' => rows('SELECT i.*, (SELECT COUNT(*) FROM tenants t WHERE t.industry_id=i.id) tenants, (SELECT COUNT(*) FROM industry_templates it WHERE it.industry_id=i.id) templates FROM industries i ORDER BY display_order, name')], 'admin');
    }

    public function index(): void
    {
        require_super('templates');
        render('admin/templates/index', ['title' => 'Template builder', 'items' => rows('SELECT it.*, i.name industry_name, tv.version_no, (SELECT COUNT(*) FROM tenants t WHERE t.template_id=it.id) tenants FROM industry_templates it JOIN industries i ON i.id=it.industry_id LEFT JOIN template_versions tv ON tv.id=it.current_version_id ORDER BY i.display_order, it.name')], 'admin');
    }

    public function create(): void
    {
        require_super('templates');
        if (method() === 'POST') {
            $ind = row('SELECT * FROM industries WHERE id=?', [input_int('industry_id')]);
            if (!$ind) { flash('error', 'Choose an industry.'); back(); }
            $src = input_int('copy_from') ? row('SELECT draft_config FROM industry_templates WHERE id=?', [input_int('copy_from')]) : null;
            $cfg = $src ? jdec($src['draft_config']) : TemplateProvisioner::defaultConfig('salon');
            $cfg['industry'] = $ind['code'];
            $id = insert('industry_templates', ['industry_id' => $ind['id'], 'name' => input('name') ?: $ind['name'] . ' template', 'code' => $ind['code'] . '_' . token(3), 'icon' => $ind['icon'],
                'status' => 'draft', 'draft_config' => jenc($cfg), 'created_by' => current_user()['id']]);
            audit('admin.template_created', 'industry_template', $id);
            redirect('/admin/templates/' . $id);
        }
        render('admin/templates/create', ['title' => 'New template', 'industries' => rows('SELECT * FROM industries ORDER BY name'), 'templates' => rows('SELECT id, name FROM industry_templates ORDER BY name')], 'admin');
    }

    public function edit(string $id): void
    {
        require_super('templates');
        $tp = $this->tpl($id);
        $cfg = jdec($tp['draft_config']);
        if (method() === 'POST') {
            $section = (string) input('section');
            if ($section === 'json') {
                $new = json_decode((string) input('json'), true);
                if (!is_array($new)) { flash('error', 'Invalid JSON: ' . json_last_error_msg()); back(); }
                $cfg = $new;
            } elseif ($section === 'basics') {
                update('industry_templates', ['name' => input('name') ?: $tp['name'], 'description' => input('description'), 'icon' => mb_substr((string) input('icon'), 0, 20), 'default_language' => input('default_language') ?: 'en'], 'id=?', [$tp['id']]);
                $cfg['modules'] = array_values(array_intersect(array_keys(TemplateProvisioner::MODULES), (array) ($_POST['modules'] ?? [])));
                foreach ((array) ($_POST['term'] ?? []) as $k => $v) if (trim($v) !== '') $cfg['terminology'][$k] = mb_substr(trim($v), 0, 40);
                foreach (['slot_interval', 'lead_time_min', 'horizon_days', 'cancel_cutoff_hours', 'reschedule_cutoff_hours', 'deposit_hold_minutes', 'max_events_per_day', 'capacity'] as $k) if (input('b_' . $k) !== null) $cfg['booking'][$k] = (int) input('b_' . $k);
                foreach (['auto_confirm', 'allow_staff_choice', 'allow_multi_service', 'require_email', 'allow_same_day', 'require_deposit_online', 'waitlist'] as $k) $cfg['booking'][$k] = !empty($_POST['bb'][$k]);
                $cfg['booking']['modes'] = array_values(array_intersect(['instant', 'package', 'enquiry', 'multi_day', 'location'], (array) ($_POST['modes'] ?? [])));
                $cfg['booking']['policies'] = (string) input('policies');
                $cfg['page']['cta'] = in_array(input('page_cta'), ['book', 'quote', 'contact', 'whatsapp'], true) ? input('page_cta') : 'book';
                $cfg['page']['cta_label'] = (string) input('page_cta_label');
                $cfg['page']['theme'] = in_array(input('page_theme'), ['fresh', 'elegant', 'bold'], true) ? input('page_theme') : 'fresh';
            } elseif ($section === 'form') {
                $fields = [];
                foreach ((array) ($_POST['fields'] ?? []) as $f) {
                    if (trim((string) ($f['label'] ?? '')) === '') continue;
                    $fields[] = ['key' => preg_replace('/[^a-z0-9_]/', '', strtolower((string) ($f['key'] ?: str_replace('-', '_', slugify($f['label']))))), 'label' => trim($f['label']),
                        'type' => (string) ($f['type'] ?? 'text'), 'required' => !empty($f['required']), 'visible' => !empty($f['visible']), 'help' => (string) ($f['help'] ?? ''),
                        'options' => array_values(array_filter(array_map('trim', explode(',', (string) ($f['options'] ?? '')))))];
                }
                $cfg['form_fields'] = $fields;
            } elseif ($section === 'workflow') {
                $sts = [];
                foreach ((array) ($_POST['st'] ?? []) as $s) {
                    $key = preg_replace('/[^a-z0-9_]/', '', strtolower((string) ($s['key'] ?? '')));
                    if (!$key) continue;
                    $sts[] = ['key' => $key, 'label' => trim((string) ($s['label'] ?? $key)) ?: $key, 'color' => preg_match('/^#[0-9a-f]{6}$/i', (string) ($s['color'] ?? '')) ? $s['color'] : '#64748b',
                        'blocking' => !empty($s['blocking']), 'final' => !empty($s['final']), 'notify' => isset(NotificationService::EVENTS[$s['notify'] ?? '']) ? $s['notify'] : null, 'review' => !empty($s['review'])];
                }
                $cfg['workflow']['statuses'] = $sts;
                $keys = array_column($sts, 'key');
                $tr = [];
                foreach ($keys as $from) $tr[$from] = array_values(array_intersect($keys, array_keys((array) ($_POST['tr'][$from] ?? []))));
                $cfg['workflow']['transitions'] = $tr;
                foreach (['initial', 'auto_confirm_status', 'deposit_status', 'complete_status'] as $k) $cfg['workflow'][$k] = in_array(input('wf_' . $k), $keys, true) ? input('wf_' . $k) : null;
                $cfg['workflow']['staff_allowed'] = array_values(array_intersect($keys, (array) ($_POST['staff_allowed'] ?? [])));
            } elseif ($section === 'notifications') {
                foreach (array_keys(NotificationService::EVENTS) as $ev) foreach (['customer', 'business'] as $r)
                    $cfg['notifications']['events'][$ev][$r] = array_values(array_intersect(array_keys(NotificationService::CHANNELS), array_keys((array) ($_POST['ev'][$ev][$r] ?? []))));
                $cfg['notifications']['reminder_hours'] = array_values(array_filter(array_map('intval', explode(',', (string) input('reminder_hours')))));
            }
            update('industry_templates', ['draft_config' => jenc($cfg)], 'id=?', [$tp['id']]);
            $errors = TemplateProvisioner::validate($cfg);
            flash($errors ? 'warn' : 'success', $errors ? 'Draft saved with ' . count($errors) . ' validation issue(s) – fix them before publishing.' : 'Draft saved. It passes validation.');
            redirect('/admin/templates/' . $tp['id'] . '?tab=' . $section);
        }
        render('admin/templates/edit', ['title' => 'Template: ' . $tp['name'], 'tp' => $tp, 'cfg' => $cfg, 'errors' => TemplateProvisioner::validate($cfg), 'tab' => (string) input('tab', 'basics'),
            'versions' => rows('SELECT v.*, u.name publisher FROM template_versions v LEFT JOIN users u ON u.id=v.published_by WHERE v.template_id=? ORDER BY v.version_no DESC', [$tp['id']]),
            'tenants' => (int) val('SELECT COUNT(*) FROM tenants WHERE template_id=?', [$tp['id']])], 'admin');
    }

    /** Validate and publish the draft as a new immutable version. Existing tenants keep their version until migrated. */
    public function publish(string $id): void
    {
        $u = require_super('templates');
        $tp = $this->tpl($id);
        $cfg = jdec($tp['draft_config']);
        if ($errors = TemplateProvisioner::validate($cfg)) { flash('error', 'Cannot publish: ' . implode(' ', array_slice($errors, 0, 5))); redirect('/admin/templates/' . $tp['id']); }
        $vid = transaction(function () use ($tp, $cfg, $u) {
            $no = (int) val('SELECT COALESCE(MAX(version_no),0) FROM template_versions WHERE template_id=?', [$tp['id']]) + 1;
            $vid = insert('template_versions', ['template_id' => $tp['id'], 'version_no' => $no, 'config' => jenc($cfg), 'notes' => input('notes'), 'published_by' => $u['id'], 'published_at' => now_utc()]);
            update('industry_templates', ['current_version_id' => $vid, 'status' => 'published'], 'id=?', [$tp['id']]);
            update('industries', ['status' => 'published'], 'id=? AND status="draft"', [$tp['industry_id']]);
            q('UPDATE industries SET default_template_id=? WHERE id=? AND default_template_id IS NULL', [$tp['id'], $tp['industry_id']]);
            return $vid;
        });
        audit('admin.template_published', 'industry_template', (int) $tp['id'], ['version_id' => $vid, 'notes' => input('notes')]);
        flash('success', 'Published. New businesses use this version; existing tenants can be migrated from their tenant page.');
        redirect('/admin/templates/' . $tp['id']);
    }

    public function status(string $id): void
    {
        require_super('templates');
        $tp = $this->tpl($id);
        $st = in_array(input('status'), ['draft', 'published', 'archived'], true) ? input('status') : $tp['status'];
        if ($st === 'published' && !$tp['current_version_id']) { flash('error', 'Publish a version first.'); back(); }
        update('industry_templates', ['status' => $st], 'id=?', [$tp['id']]);
        if (input('rollback_version') && ($v = row('SELECT * FROM template_versions WHERE id=? AND template_id=?', [input_int('rollback_version'), $tp['id']]))) {
            update('industry_templates', ['draft_config' => $v['config']], 'id=?', [$tp['id']]);
            flash('success', 'Version ' . $v['version_no'] . ' loaded into the draft. Publish to make it current.');
        } else flash('success', 'Template status: ' . $st);
        audit('admin.template_status', 'industry_template', (int) $tp['id'], ['status' => $st]);
        redirect('/admin/templates/' . $tp['id']);
    }

    /** Preview what a business and its customers will see with the draft configuration. */
    public function preview(string $id): void
    {
        require_super('templates');
        $tp = $this->tpl($id);
        render('admin/templates/preview', ['title' => 'Preview: ' . $tp['name'], 'tp' => $tp, 'cfg' => jdec($tp['draft_config'])], 'admin');
    }

    /** Create a sandbox tenant from the published version, owned by the current admin. */
    public function testTenant(string $id): void
    {
        $u = require_super('templates');
        $tp = $this->tpl($id);
        if (!$tp['current_version_id']) { flash('error', 'Publish the template first.'); back(); }
        $plan = row('SELECT id FROM plans WHERE code IN ("professional","enterprise") AND is_active=1 ORDER BY display_order LIMIT 1') ?: row('SELECT id FROM plans WHERE is_active=1 LIMIT 1');
        $tid = TemplateProvisioner::provision(['name' => 'TEST ' . $tp['name'] . ' ' . gmdate('md-His'), 'email' => $u['email']], (int) $u['id'], (int) $tp['id'], (int) $plan['id'], true);
        update('business_profiles', ['noindex' => 1], 'tenant_id=?', [$tid]);
        $_SESSION['tenant_id'] = $tid;
        audit('admin.test_tenant_created', 'tenant', $tid, ['template' => $tp['id']], $tid);
        flash('success', 'Test business created – you are now its owner. Explore the setup wizard and booking page.');
        redirect('/app');
    }
}
