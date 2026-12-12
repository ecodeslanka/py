<?php
/** Package creation, assignment to customers/bookings and editing the bill (package + add-ons) of a booking. */
class PackageController
{
    public function index(): void
    {
        $t = require_tenant('services.view');
        render('app/packages/index', ['title' => 'Packages', 'packages' => PackageService::list((int) $t['id'])]);
    }

    public function form(?string $id = null): void
    {
        $t = require_tenant($id ? 'services.edit' : 'services.create');
        $tid = (int) $t['id'];
        $p = $id ? PackageService::get($tid, (int) $id) : null;
        if ($id && !$p) abort(404);
        if (method() === 'POST') {
            require_writable();
            if (!$p) EntitlementService::enforce('max_services');
            $addons = [];
            foreach ((array) ($_POST['addon'] ?? []) as $a) $addons[] = ['name' => (string) ($a['name'] ?? ''), 'price' => (float) ($a['price'] ?? 0)];
            $deliv = array_filter(array_map('trim', (array) ($_POST['deliverable'] ?? [])), fn($d) => $d !== '');
            $data = [
                'kind' => 'package', 'name' => trim((string) input('name')), 'description' => input('description'),
                'category_id' => input_int('category_id') && val('SELECT id FROM service_categories WHERE id=? AND tenant_id=?', [input_int('category_id'), $tid]) ? input_int('category_id') : null,
                'price' => input_dec('price'), 'discount' => input_dec('discount'),
                'price_type' => in_array(input('price_type'), ['fixed', 'starting_from', 'quote'], true) ? input('price_type') : 'fixed',
                'deposit_type' => in_array(input('deposit_type'), ['none', 'fixed', 'percent'], true) ? input('deposit_type') : 'none', 'deposit_value' => input_dec('deposit_value'),
                'coverage_hours' => is_numeric(input('coverage_hours')) ? (float) input('coverage_hours') : null,
                'duration_min' => is_numeric(input('coverage_hours')) && (float) input('coverage_hours') > 0 ? (int) round((float) input('coverage_hours') * 60) : max(30, (int) input('duration_min', 60)),
                'locations_count' => input_int('locations_count'),
                'booking_mode' => in_array(input('booking_mode'), ['instant', 'enquiry', 'multi_day'], true) ? input('booking_mode') : 'enquiry',
                'deliverables' => implode("\n", $deliv), 'addons' => PackageService::addonsToText($addons), 'terms' => input('terms'),
                'is_public' => checkbox('is_public'), 'is_active' => checkbox('is_active'), 'display_order' => (int) input('display_order', 0),
            ];
            if (mb_strlen($data['name']) < 2) { flash('error', 'Package name is required.'); back(); }
            if ($p) { update('services', $data, 'id=? AND tenant_id=?', [$p['id'], $tid]); $pid = (int) $p['id']; }
            else { $pid = insert('services', $data + ['tenant_id' => $tid]); }
            q('DELETE FROM staff_services WHERE service_id=? AND tenant_id=?', [$pid, $tid]);
            foreach ((array) ($_POST['staff_ids'] ?? []) as $st) if (val('SELECT id FROM staff WHERE id=? AND tenant_id=?', [(int) $st, $tid])) insert('staff_services', ['staff_id' => (int) $st, 'service_id' => $pid, 'tenant_id' => $tid]);
            audit($p ? 'package.updated' : 'package.created', 'service', $pid);
            flash('success', 'Package saved.');
            redirect('/app/packages');
        }
        render('app/packages/form', ['title' => $p ? 'Edit package' : 'New package', 'p' => $p,
            'addons' => PackageService::addons($p['addons'] ?? ''), 'deliverables' => PackageService::lines($p['deliverables'] ?? ''),
            'categories' => rows('SELECT * FROM service_categories WHERE tenant_id=? AND deleted_at IS NULL ORDER BY display_order', [$tid]),
            'staff' => rows('SELECT id, name FROM staff WHERE tenant_id=? AND deleted_at IS NULL ORDER BY name', [$tid]),
            'assigned' => $p ? array_map('intval', array_column(rows('SELECT staff_id FROM staff_services WHERE service_id=?', [$p['id']]), 'staff_id')) : []]);
    }

    public function duplicate(string $id): void
    {
        $t = require_tenant('services.create');
        require_writable();
        EntitlementService::enforce('max_services');
        $p = PackageService::get((int) $t['id'], (int) $id) ?? abort(404);
        unset($p['id'], $p['created_at'], $p['updated_at'], $p['deleted_at'], $p['used']);
        $p['name'] = mb_substr($p['name'] . ' (copy)', 0, 150);
        $p['is_public'] = 0;
        $nid = insert('services', $p);
        audit('package.duplicated', 'service', $nid);
        flash('success', 'Package duplicated (hidden from the public page until you publish it).');
        redirect('/app/packages/' . $nid . '/edit');
    }

    /** Assign a package to a customer: start a new booking (or a quotation) with the package pre-selected. */
    public function assign(string $id): void
    {
        $t = require_tenant('bookings.create');
        $p = PackageService::get((int) $t['id'], input_int('pkg') ?: (int) $id) ?? abort(404);
        $cid = input_int('customer_id');
        if ($cid && !val('SELECT id FROM customers WHERE id=? AND tenant_id=?', [$cid, $t['id']])) $cid = null;
        if (input('to') === 'quotation' && module_on('quotations')) redirect('/app/quotations/new?service_id=' . $p['id'] . ($cid ? '&customer_id=' . $cid : ''));
        redirect('/app/bookings/new?service_id=' . $p['id'] . ($cid ? '&customer_id=' . $cid : ''));
    }

    /** Bill editor for a booking: change package, add add-ons / extra lines, discount and travel fee. */
    public function bill(string $id): void
    {
        $t = require_tenant('bookings.edit');
        $tid = (int) $t['id'];
        $b = BookingService::get($tid, (int) $id) ?? abort(404);
        $items = rows('SELECT * FROM booking_items WHERE booking_id=? AND tenant_id=? ORDER BY id', [$b['id'], $tid]);
        if (method() === 'POST') {
            require_writable();
            if (in_array($b['status'], ['cancelled', 'no_show'], true)) { flash('error', 'Cancelled bookings cannot be re-billed.'); back(); }
            $lines = [];
            foreach ((array) ($_POST['items'] ?? []) as $l) $lines[] = ['service_id' => (int) ($l['service_id'] ?? 0), 'name' => $l['name'] ?? '', 'qty' => $l['qty'] ?? 1, 'price' => $l['price'] ?? 0];
            $before = ['total' => $b['total'], 'items' => array_map(fn($i) => $i['name'] . ' x' . $i['qty'] . ' @' . $i['price'], $items)];
            try { $res = PackageService::saveBill($t, $b, $lines, (float) input('discount', 0), (float) input('travel_fee', 0)); }
            catch (DomainException $e) { flash('error', $e->getMessage()); back(); }
            insert('booking_status_history', ['tenant_id' => $tid, 'booking_id' => $b['id'], 'from_status' => $b['status'], 'to_status' => $b['status'],
                'actor_type' => 'user', 'actor_id' => current_user()['id'], 'reason' => mb_substr('Bill updated: total ' . money($before['total']) . ' → ' . money($res['total']), 0, 255)]);
            audit('booking.bill_updated', 'booking', (int) $b['id'], ['before' => $before, 'after' => $res]);
            flash('success', 'Bill updated. New total ' . money($res['total']) . '.');
            redirect('/app/bookings/' . $b['id']);
        }
        $current = null;
        foreach ($items as $i) if ($i['service_id'] && val('SELECT kind FROM services WHERE id=?', [$i['service_id']]) === 'package') { $current = (int) $i['service_id']; break; }
        render('app/packages/bill', ['title' => 'Package & bill · ' . $b['reference'], 'b' => $b, 'items' => $items, 'current' => $current,
            'packages' => PackageService::list($tid, true), 'pickerJson' => PackageService::pickerJson($tid),
            'services' => rows('SELECT id, name, price, discount FROM services WHERE tenant_id=? AND kind="service" AND is_active=1 AND deleted_at IS NULL ORDER BY name', [$tid]),
            'taxPct' => (float) tcfg('booking.default_tax_pct', 0)]);
    }
}
