<?php
class CatalogController
{
    // ---------------------------------------------------------------- services
    public function services(): void
    {
        $t = require_tenant('services.view');
        $tid = (int) $t['id'];
        render('app/catalog/services', ['title' => term('services', 'Services'),
            'services' => rows('SELECT s.*, c.name category, (SELECT COUNT(*) FROM staff_services ss WHERE ss.service_id=s.id) staff_count FROM services s LEFT JOIN service_categories c ON c.id=s.category_id WHERE s.tenant_id=? AND s.deleted_at IS NULL ORDER BY c.display_order, s.display_order, s.name', [$tid]),
            'categories' => rows('SELECT c.*, (SELECT COUNT(*) FROM services s WHERE s.category_id=c.id AND s.deleted_at IS NULL) n FROM service_categories c WHERE c.tenant_id=? AND c.deleted_at IS NULL ORDER BY display_order, name', [$tid]),
            'usage' => EntitlementService::usage($t, 'max_services'), 'limit' => EntitlementService::limit($t, 'max_services')]);
    }

    public function serviceForm(?string $id = null): void
    {
        $t = require_tenant($id ? 'services.edit' : 'services.create');
        $tid = (int) $t['id'];
        $s = $id ? row('SELECT * FROM services WHERE id=? AND tenant_id=? AND deleted_at IS NULL', [(int) $id, $tid]) : null;
        if ($id && !$s) abort(404);
        if (method() === 'POST') {
            require_writable();
            if (!$s) EntitlementService::enforce('max_services');
            $data = [
                'category_id' => input_int('category_id'), 'kind' => input('kind') === 'package' ? 'package' : 'service', 'name' => (string) input('name'),
                'description' => input('description'), 'duration_min' => max(5, (int) input('duration_min', 30)), 'price' => input_dec('price'),
                'price_type' => in_array(input('price_type'), TemplateProvisioner::PRICING_MODELS, true) ? input('price_type') : 'fixed', 'discount' => input_dec('discount'),
                'deposit_type' => in_array(input('deposit_type'), ['none', 'fixed', 'percent'], true) ? input('deposit_type') : 'none', 'deposit_value' => input_dec('deposit_value'),
                'buffer_before' => max(0, (int) input('buffer_before')), 'buffer_after' => max(0, (int) input('buffer_after')),
                'booking_mode' => in_array(input('booking_mode'), ['instant', 'enquiry', 'multi_day'], true) ? input('booking_mode') : 'instant',
                'resource_id' => input_int('resource_id') && val('SELECT id FROM resources WHERE id=? AND tenant_id=?', [input_int('resource_id'), $tid]) ? input_int('resource_id') : null,
                'coverage_hours' => input('coverage_hours') !== '' && input('coverage_hours') !== null ? (float) input('coverage_hours') : null,
                'locations_count' => input_int('locations_count'), 'deliverables' => input('deliverables'), 'addons' => input('addons'), 'terms' => input('terms'),
                'is_public' => checkbox('is_public'), 'is_active' => checkbox('is_active'), 'display_order' => (int) input('display_order', 0),
            ];
            if ($data['category_id'] && !val('SELECT id FROM service_categories WHERE id=? AND tenant_id=?', [$data['category_id'], $tid])) $data['category_id'] = null;
            if (mb_strlen($data['name']) < 2) { flash('error', 'Name is required.'); back(); }
            try {
                if ($img = MediaService::upload($_FILES['image'] ?? [], $tid, 'service', $s['id'] ?? null, true, true)) $data['image_media_id'] = $img;
            } catch (DomainException $e) { flash('error', $e->getMessage()); }
            if ($s) { update('services', $data, 'id=? AND tenant_id=?', [$s['id'], $tid]); $sid = (int) $s['id']; }
            else { $data['tenant_id'] = $tid; $sid = insert('services', $data); }
            q('DELETE FROM staff_services WHERE service_id=? AND tenant_id=?', [$sid, $tid]);
            foreach ((array) ($_POST['staff_ids'] ?? []) as $st) if (val('SELECT id FROM staff WHERE id=? AND tenant_id=?', [(int) $st, $tid])) insert('staff_services', ['staff_id' => (int) $st, 'service_id' => $sid, 'tenant_id' => $tid]);
            audit($s ? 'service.updated' : 'service.created', 'service', $sid);
            flash('success', 'Saved.');
            redirect('/app/services');
        }
        render('app/catalog/service_form', ['title' => $s ? 'Edit ' . $s['name'] : 'New ' . strtolower(term('service', 'service')), 's' => $s,
            'categories' => rows('SELECT * FROM service_categories WHERE tenant_id=? AND deleted_at IS NULL ORDER BY display_order', [$tid]),
            'resources' => rows('SELECT * FROM resources WHERE tenant_id=? AND deleted_at IS NULL', [$tid]),
            'staff' => rows('SELECT id, name FROM staff WHERE tenant_id=? AND deleted_at IS NULL ORDER BY name', [$tid]),
            'assigned' => $s ? array_map('intval', array_column(rows('SELECT staff_id FROM staff_services WHERE service_id=?', [$s['id']]), 'staff_id')) : []]);
    }

    public function serviceDelete(string $id): void
    {
        $t = require_tenant('services.delete');
        update('services', ['deleted_at' => now_utc(), 'is_active' => 0], 'id=? AND tenant_id=?', [(int) $id, $t['id']]);
        audit('service.deleted', 'service', (int) $id);
        flash('success', 'Service removed (existing bookings keep their details).');
        redirect('/app/services');
    }

    public function categorySave(): void
    {
        $t = require_tenant('services.edit');
        if ($id = input_int('id')) update('service_categories', ['name' => input('name'), 'display_order' => (int) input('display_order')], 'id=? AND tenant_id=?', [$id, $t['id']]);
        elseif (input('name')) insert('service_categories', ['tenant_id' => $t['id'], 'name' => input('name'), 'display_order' => (int) input('display_order')]);
        redirect('/app/services');
    }

    public function categoryDelete(string $id): void
    {
        $t = require_tenant('services.delete');
        update('service_categories', ['deleted_at' => now_utc()], 'id=? AND tenant_id=?', [(int) $id, $t['id']]);
        q('UPDATE services SET category_id=NULL WHERE category_id=? AND tenant_id=?', [(int) $id, $t['id']]);
        redirect('/app/services');
    }

    // ---------------------------------------------------------------- staff
    public function staff(): void
    {
        $t = require_tenant('staff.view');
        $tid = (int) $t['id'];
        render('app/catalog/staff', ['title' => term('staff_plural', 'Staff'),
            'staff' => rows('SELECT s.*, (SELECT COUNT(*) FROM staff_services ss WHERE ss.staff_id=s.id) svc, (SELECT GROUP_CONCAT(DISTINCT weekday) FROM staff_schedules WHERE staff_id=s.id) days, u.email login_email
                             FROM staff s LEFT JOIN users u ON u.id=s.user_id WHERE s.tenant_id=? AND s.deleted_at IS NULL ORDER BY s.display_order, s.name', [$tid]),
            'usage' => EntitlementService::usage($t, 'max_staff'), 'limit' => EntitlementService::limit($t, 'max_staff')]);
    }

    public function staffForm(?string $id = null): void
    {
        $t = require_tenant($id ? 'staff.edit' : 'staff.create');
        $tid = (int) $t['id'];
        $s = $id ? row('SELECT * FROM staff WHERE id=? AND tenant_id=? AND deleted_at IS NULL', [(int) $id, $tid]) : null;
        if ($id && !$s) abort(404);
        if (method() === 'POST') {
            require_writable();
            if (!$s) EntitlementService::enforce('max_staff');
            $data = ['name' => (string) input('name'), 'role_title' => input('role_title'), 'email' => input('email') ?: null, 'phone' => normalize_phone((string) input('phone')) ?: null,
                'bio' => input('bio'), 'color' => preg_match('/^#[0-9a-f]{6}$/i', (string) input('color')) ? input('color') : '#16a34a', 'commission_pct' => input_dec('commission_pct'),
                'is_bookable' => checkbox('is_bookable'), 'is_public' => checkbox('is_public'), 'is_active' => checkbox('is_active'), 'display_order' => (int) input('display_order'),
                'branch_id' => input_int('branch_id')];
            if (mb_strlen($data['name']) < 2) { flash('error', 'Name is required.'); back(); }
            try { if ($ph = MediaService::upload($_FILES['photo'] ?? [], $tid, 'staff', $s['id'] ?? null, true, true)) $data['photo_media_id'] = $ph; } catch (DomainException $e) { flash('error', $e->getMessage()); }
            transaction(function () use (&$s, $data, $tid) {
                if ($s) { update('staff', $data, 'id=? AND tenant_id=?', [$s['id'], $tid]); $sid = (int) $s['id']; }
                else { $data['tenant_id'] = $tid; $sid = insert('staff', $data); $s = ['id' => $sid]; }
                q('DELETE FROM staff_services WHERE staff_id=? AND tenant_id=?', [$sid, $tid]);
                foreach ((array) ($_POST['service_ids'] ?? []) as $sv) if (val('SELECT id FROM services WHERE id=? AND tenant_id=?', [(int) $sv, $tid])) insert('staff_services', ['staff_id' => $sid, 'service_id' => (int) $sv, 'tenant_id' => $tid]);
                q('DELETE FROM staff_schedules WHERE staff_id=? AND tenant_id=?', [$sid, $tid]);
                foreach ((array) ($_POST['sched'] ?? []) as $day => $ranges) {
                    foreach ((array) $ranges as $r) {
                        if (empty($r['start']) || empty($r['end']) || $r['end'] <= $r['start']) continue;
                        insert('staff_schedules', ['tenant_id' => $tid, 'staff_id' => $sid, 'weekday' => (int) $day, 'start_time' => $r['start'], 'end_time' => $r['end']]);
                    }
                }
            });
            // Optional: invite a login for this staff member
            if (input('create_login') && valid_email((string) input('email')) && can('team')) {
                SettingsController::inviteUser($t, (string) input('email'), (string) input('name'), 'staff', (int) $s['id']);
            }
            audit('staff.saved', 'staff', (int) $s['id']);
            flash('success', 'Saved.');
            redirect('/app/staff');
        }
        $sched = [];
        if ($s) foreach (rows('SELECT * FROM staff_schedules WHERE staff_id=? ORDER BY weekday, start_time', [$s['id']]) as $r) $sched[(int) $r['weekday']][] = $r;
        render('app/catalog/staff_form', ['title' => $s ? 'Edit ' . $s['name'] : 'Add ' . strtolower(term('staff', 'staff')), 's' => $s, 'sched' => $sched,
            'services' => rows('SELECT id, name FROM services WHERE tenant_id=? AND deleted_at IS NULL ORDER BY name', [$tid]),
            'assigned' => $s ? array_map('intval', array_column(rows('SELECT service_id FROM staff_services WHERE staff_id=?', [$s['id']]), 'service_id')) : null,
            'branches' => rows('SELECT * FROM branches WHERE tenant_id=? AND deleted_at IS NULL', [$tid]),
            'hours' => rows('SELECT * FROM business_hours WHERE tenant_id=? ORDER BY weekday, open_time', [$tid])]);
    }

    public function staffDelete(string $id): void
    {
        $t = require_tenant('staff.delete');
        update('staff', ['deleted_at' => now_utc(), 'is_active' => 0], 'id=? AND tenant_id=?', [(int) $id, $t['id']]);
        audit('staff.deleted', 'staff', (int) $id);
        flash('success', 'Staff member removed.');
        redirect('/app/staff');
    }

    // ---------------------------------------------------------------- resources
    public function resources(): void
    {
        $t = require_tenant('resources.view');
        $tid = (int) $t['id'];
        if (method() === 'POST') {
            authorize('resources.edit');
            $data = ['name' => input('name'), 'type' => input('type'), 'capacity' => max(1, (int) input('capacity', 1)), 'is_active' => checkbox('is_active')];
            if ($id = input_int('id')) update('resources', $data, 'id=? AND tenant_id=?', [$id, $tid]);
            elseif (input('name')) insert('resources', $data + ['tenant_id' => $tid]);
            flash('success', 'Saved.');
            redirect('/app/resources');
        }
        render('app/catalog/resources', ['title' => 'Resources & equipment', 'items' => rows('SELECT r.*, (SELECT COUNT(*) FROM services s WHERE s.resource_id=r.id AND s.deleted_at IS NULL) svc FROM resources r WHERE r.tenant_id=? AND r.deleted_at IS NULL ORDER BY name', [$tid])]);
    }

    public function resourceDelete(string $id): void
    {
        $t = require_tenant('resources.edit');
        update('resources', ['deleted_at' => now_utc(), 'is_active' => 0], 'id=? AND tenant_id=?', [(int) $id, $t['id']]);
        q('UPDATE services SET resource_id=NULL WHERE resource_id=? AND tenant_id=?', [(int) $id, $t['id']]);
        redirect('/app/resources');
    }

    // ---------------------------------------------------------------- availability rules
    public static function saveBusinessHours(int $tid): void
    {
        transaction(function () use ($tid) {
            q('DELETE FROM business_hours WHERE tenant_id=?', [$tid]);
            foreach ((array) ($_POST['hours'] ?? []) as $day => $ranges) {
                foreach ((array) $ranges as $r) {
                    if (empty($r['open']) || empty($r['close']) || $r['close'] <= $r['open']) continue;
                    insert('business_hours', ['tenant_id' => $tid, 'weekday' => (int) $day % 7, 'open_time' => $r['open'], 'close_time' => $r['close']]);
                }
            }
        });
    }

    public function availability(): void
    {
        $t = require_tenant('availability.view');
        $tid = (int) $t['id'];
        if (method() === 'POST') {
            authorize('availability.edit');
            require_writable();
            self::saveBusinessHours($tid);
            $cfg = $t['cfg'];
            $b = $cfg['booking'] ?? [];
            foreach (['slot_interval' => [5, 240], 'lead_time_min' => [0, 525600], 'horizon_days' => [1, 730], 'capacity' => [1, 100], 'max_events_per_day' => [0, 50], 'travel_buffer_min' => [0, 600]] as $k => [$min, $max]) {
                if (input($k) !== null) $b[$k] = max($min, min($max, (int) input($k)));
            }
            $b['allow_same_day'] = (bool) checkbox('allow_same_day');
            $cfg['booking'] = $b;
            save_tenant_config($cfg);
            audit('availability.updated', 'tenant', $tid);
            flash('success', 'Availability rules saved.');
            redirect('/app/availability');
        }
        render('app/catalog/availability', ['title' => 'Availability', 'hours' => rows('SELECT * FROM business_hours WHERE tenant_id=? ORDER BY weekday, open_time', [$tid])]);
    }

    // ---------------------------------------------------------------- offers
    public function offers(): void
    {
        $t = require_tenant('offers.view');
        $tid = (int) $t['id'];
        if (method() === 'POST') {
            authorize('offers.edit');
            $data = ['type' => in_array(input('type'), ['bundle', 'prepaid', 'voucher', 'promo_code'], true) ? input('type') : 'promo_code', 'name' => input('name'),
                'code' => input('code') ? strtoupper(preg_replace('/[^A-Za-z0-9_-]/', '', (string) input('code'))) : null, 'description' => input('description'),
                'discount_type' => input('discount_type') === 'fixed' ? 'fixed' : 'percent', 'discount_value' => input_dec('discount_value'),
                'price' => input('price') !== '' ? input_dec('price') : null, 'sessions' => input_int('sessions'), 'valid_from' => input('valid_from') ?: null,
                'valid_until' => input('valid_until') ?: null, 'is_active' => checkbox('is_active')];
            if ($id = input_int('id')) update('offers', $data, 'id=? AND tenant_id=?', [$id, $tid]);
            elseif (input('name')) insert('offers', $data + ['tenant_id' => $tid]);
            flash('success', 'Saved.');
            redirect('/app/offers');
        }
        render('app/catalog/offers', ['title' => 'Packages, offers & vouchers', 'items' => rows('SELECT * FROM offers WHERE tenant_id=? ORDER BY id DESC', [$tid])]);
    }

    public function offerDelete(string $id): void
    {
        $t = require_tenant('offers.edit');
        q('DELETE FROM offers WHERE id=? AND tenant_id=?', [(int) $id, $t['id']]);
        redirect('/app/offers');
    }
}
