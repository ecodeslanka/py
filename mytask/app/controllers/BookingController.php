<?php
class BookingController
{
    private function find(string $id): array
    {
        $t = current_tenant();
        $b = BookingService::get((int) $t['id'], (int) $id);
        if (!$b) abort(404, 'Booking not found.');
        $own = own_staff_id();
        if ($own !== null && (int) $b['staff_id'] !== $own && !val('SELECT id FROM booking_team WHERE booking_id=? AND staff_id=?', [$b['id'], $own])) abort(403, 'This booking is not assigned to you.');
        return $b;
    }

    public function index(): void
    {
        $t = require_tenant();
        if (!can('bookings.view') && !can('bookings.view_own')) abort(403);
        $tid = (int) $t['id'];
        $where = ['b.tenant_id=?', 'b.deleted_at IS NULL']; $p = [$tid];
        if ($own = own_staff_id()) { $where[] = '(b.staff_id=? OR b.id IN (SELECT booking_id FROM booking_team WHERE staff_id=?))'; $p[] = $own; $p[] = $own; }
        if ($s = input('status')) {
            if ($s === 'pending') { $where[] = 'b.status IN ("pending","awaiting_deposit")'; } else { $where[] = 'b.status=?'; $p[] = $s; }
        }
        if ($st = input_int('staff_id')) { $where[] = 'b.staff_id=?'; $p[] = $st; }
        if ($from = input('from')) { $where[] = 'b.start_at>=?'; $p[] = to_utc($from . ' 00:00'); }
        if ($to = input('to')) { $where[] = 'b.start_at<?'; $p[] = to_utc($to . ' 23:59:59'); }
        if ($type = input('type')) { $where[] = 'b.booking_type=?'; $p[] = $type; }
        if (input('balance')) $where[] = 'b.total>b.amount_paid';
        if ($q = input('q')) { $where[] = '(b.reference LIKE ? OR c.name LIKE ? OR c.phone LIKE ? OR c.email LIKE ?)'; array_push($p, "%$q%", "%$q%", '%' . ltrim(normalize_phone($q), '+') . '%', "%$q%"); }
        $when = input('when', ($q || input('from') || input('status')) ? 'all' : 'upcoming');
        if ($when === 'upcoming') $where[] = 'b.end_at>=UTC_TIMESTAMP()';
        if ($when === 'past') $where[] = 'b.end_at<UTC_TIMESTAMP()';
        $order = $when === 'past' || $when === 'all' ? 'b.start_at DESC' : 'b.start_at ASC';
        $sql = 'SELECT b.*, c.name customer_name, c.phone customer_phone, s.name staff_name, (SELECT GROUP_CONCAT(name SEPARATOR ", ") FROM booking_items WHERE booking_id=b.id) services
                FROM bookings b JOIN customers c ON c.id=b.customer_id LEFT JOIN staff s ON s.id=b.staff_id WHERE ' . implode(' AND ', $where) . " ORDER BY $order";
        $list = paginate($sql, $p, 30);
        // If searching, also show matching customers
        $customers = $q && can('customers.view') ? rows('SELECT * FROM customers WHERE tenant_id=? AND deleted_at IS NULL AND (name LIKE ? OR phone LIKE ? OR email LIKE ?) LIMIT 5', [$tid, "%$q%", '%' . ltrim(normalize_phone($q), '+') . '%', "%$q%"]) : [];
        render('app/bookings/index', ['title' => term('bookings', 'Bookings'), 'list' => $list, 'when' => $when, 'customers' => $customers,
            'staff' => rows('SELECT id, name FROM staff WHERE tenant_id=? AND deleted_at IS NULL ORDER BY name', [$tid])]);
    }

    public function create(): void
    {
        $t = require_tenant('bookings.create');
        $tid = (int) $t['id'];
        if (method() === 'POST') {
            require_writable();
            keep_old();
            $type = (string) input('booking_type', 'appointment');
            $walkin = $type === 'walk_in';
            try {
                $customerId = (int) input('customer_id');
                if (!$customerId) {
                    if (!input('customer_name')) throw new DomainException('Choose an existing customer or enter a new customer name.');
                    $customerId = BookingService::findOrCreateCustomer($tid, ['name' => input('customer_name'), 'phone' => input('customer_phone'), 'email' => input('customer_email'), 'source' => $walkin ? 'walk_in' : 'staff']);
                }
                if (input('consent_messages')) BookingService::recordConsent($tid, $customerId, 'transactional', true, 'staff-recorded');
                $date = (string) input('date'); $time = (string) input('time');
                if ($walkin) { $date = today_local(); $time = local(now_utc(), 'H:i'); }
                $custom = [];
                foreach ((array) tcfg('form_fields', []) as $f) {
                    $v = $_POST['cf'][$f['key']] ?? null;
                    if ($v !== null && $v !== '' && !in_array($f['key'], ['event_type', 'venue', 'guest_count'], true)) $custom[$f['key']] = is_array($v) ? implode(', ', $v) : mb_substr(trim($v), 0, 2000);
                }
                $booking = BookingService::create($t, [
                    'customer_id' => $customerId, 'service_ids' => array_map('intval', (array) ($_POST['service_ids'] ?? [])),
                    'staff_id' => input_int('staff_id'), 'branch_id' => input_int('branch_id'), 'date' => $date, 'time' => $time,
                    'booking_type' => $walkin ? 'appointment' : $type, 'end_date' => input('end_date') ?: $date, 'end_time' => input('end_time'),
                    'venue' => input('venue') ?: ($_POST['cf']['venue'] ?? null), 'event_type' => input('event_type') ?: ($_POST['cf']['event_type'] ?? null),
                    'guest_count' => input_int('guest_count') ?: (isset($_POST['cf']['guest_count']) && is_numeric($_POST['cf']['guest_count']) ? (int) $_POST['cf']['guest_count'] : null),
                    'customer_notes' => input('customer_notes'), 'internal_notes' => input('internal_notes'), 'custom_values' => $custom,
                    'discount' => (float) input('discount', 0), 'travel_fee' => (float) input('travel_fee', 0), 'promo_code' => input('promo_code'),
                    'price_override' => input('price_override'), 'duration_override' => input_int('duration_override'),
                    'status' => $walkin ? (BookingService::statusDef($t, 'checked_in') ? 'checked_in' : null) : (input('status') ?: null),
                    'ignore_hours' => (bool) input('ignore_hours') || $walkin, 'source' => $walkin ? 'walk_in' : 'staff',
                    'team' => array_map('intval', (array) ($_POST['team'] ?? [])),
                ], 'user', (int) current_user()['id']);
                if ($walkin) update('bookings', ['booking_type' => 'walk_in', 'checked_in_at' => now_utc()], 'id=?', [$booking['id']]);
                if ($wid = input_int('waitlist_id')) update('waitlist', ['status' => 'booked'], 'id=? AND tenant_id=?', [$wid, $tid]);
                clear_old();
                audit('booking.created', 'booking', (int) $booking['id'], ['ref' => $booking['reference']]);
                flash('success', term('booking', 'Booking') . ' ' . $booking['reference'] . ' created.');
                redirect('/app/bookings/' . $booking['id']);
            } catch (DomainException $e) { flash('error', $e->getMessage()); redirect('/app/bookings/new' . ($walkin ? '?walkin=1' : '')); }
        }
        $customer = input_int('customer_id') ? row('SELECT * FROM customers WHERE id=? AND tenant_id=?', [input_int('customer_id'), $tid]) : null;
        render('app/bookings/form', ['title' => 'New ' . strtolower(term('booking', 'booking')), 'customer' => $customer, 'walkin' => (bool) input('walkin'),
            'services' => rows('SELECT s.*, c.name category FROM services s LEFT JOIN service_categories c ON c.id=s.category_id WHERE s.tenant_id=? AND s.is_active=1 AND s.deleted_at IS NULL ORDER BY c.display_order, s.display_order, s.name', [$tid]),
            'staff' => rows('SELECT id, name FROM staff WHERE tenant_id=? AND is_active=1 AND deleted_at IS NULL ORDER BY display_order, name', [$tid]),
            'branches' => module_on('branches') ? rows('SELECT * FROM branches WHERE tenant_id=? AND deleted_at IS NULL', [$tid]) : [],
            'customers' => rows('SELECT id, name, phone FROM customers WHERE tenant_id=? AND deleted_at IS NULL ORDER BY name LIMIT 500', [$tid])]);
    }

    public function show(string $id): void
    {
        $t = require_tenant();
        if (!can('bookings.view') && !can('bookings.view_own')) abort(403);
        $b = $this->find($id);
        $tid = (int) $t['id'];
        $data = ['title' => 'Booking ' . $b['reference'], 'b' => $b,
            'customer' => row('SELECT * FROM customers WHERE id=?', [$b['customer_id']]),
            'items' => rows('SELECT * FROM booking_items WHERE booking_id=?', [$b['id']]),
            'history' => rows('SELECT h.*, u.name actor_name FROM booking_status_history h LEFT JOIN users u ON u.id=h.actor_id AND h.actor_type="user" WHERE h.booking_id=? AND h.tenant_id=? ORDER BY h.id DESC', [$b['id'], $tid]),
            'payments' => rows('SELECT * FROM payments WHERE booking_id=? AND tenant_id=? ORDER BY id', [$b['id'], $tid]),
            'team' => rows('SELECT bt.*, s.name FROM booking_team bt JOIN staff s ON s.id=bt.staff_id WHERE bt.booking_id=? AND bt.tenant_id=?', [$b['id'], $tid]),
            'deliverables' => rows('SELECT d.*, s.name assignee FROM deliverables d LEFT JOIN staff s ON s.id=d.assigned_to WHERE d.booking_id=? AND d.tenant_id=? ORDER BY d.due_date', [$b['id'], $tid]),
            'milestones' => rows('SELECT * FROM job_milestones WHERE booking_id=? AND tenant_id=? ORDER BY due_at', [$b['id'], $tid]),
            'files' => rows('SELECT * FROM media_files WHERE tenant_id=? AND ((owner_type="booking" AND owner_id=?) OR (owner_type="enquiry" AND owner_id=?))', [$tid, $b['id'], (int) $b['enquiry_id']]),
            'messages' => rows('SELECT * FROM notification_logs WHERE booking_id=? AND tenant_id=? ORDER BY id DESC LIMIT 30', [$b['id'], $tid]),
            'staff' => rows('SELECT id, name FROM staff WHERE tenant_id=? AND is_active=1 AND deleted_at IS NULL ORDER BY name', [$tid]),
            'review' => row('SELECT * FROM reviews WHERE booking_id=?', [$b['id']]),
            'transitions' => BookingService::allowedTransitions($t, $b['status'])];
        if (!can('bookings.edit')) $data['transitions'] = array_values(array_intersect($data['transitions'], (array) (workflow()['staff_allowed'] ?? [])));
        render('app/bookings/show', $data);
    }

    public function status(string $id): void
    {
        $t = require_tenant();
        require_writable();
        if (!can('bookings.edit') && !can('bookings.status')) abort(403);
        $b = $this->find($id);
        $to = (string) input('status');
        if (!can('bookings.edit') && !in_array($to, (array) (workflow()['staff_allowed'] ?? []), true)) abort(403, 'You cannot set this status.');
        try {
            $force = (bool) input('force') && role() === 'owner';
            BookingService::changeStatus($t, $b, $to, 'user', (int) current_user()['id'], input('reason') ?: null, $force);
            audit('booking.status', 'booking', (int) $b['id'], ['from' => $b['status'], 'to' => $to]);
            flash('success', 'Status updated.');
            if ($to === (workflow()['complete_status'] ?? 'completed') && module_on('rebooking') && !is_industry('photography')) {
                flash('info', '💡 Rebooking tip: suggest the next visit in ' . (int) tcfg('booking.rebook_after_days', 28) . ' days – use the Rebook button.');
            }
        } catch (DomainException $e) { flash('error', $e->getMessage()); }
        redirect('/app/bookings/' . $b['id']);
    }

    public function reschedule(string $id): void
    {
        $t = require_tenant('bookings.edit');
        require_writable();
        $b = $this->find($id);
        try {
            BookingService::reschedule($t, $b, (string) input('date'), (string) input('time'), input_int('staff_id'), 'user', (int) current_user()['id'], (bool) input('ignore_hours'));
            audit('booking.rescheduled', 'booking', (int) $b['id']);
            flash('success', 'Rescheduled. The customer has been notified.');
        } catch (DomainException $e) { flash('error', $e->getMessage()); }
        redirect('/app/bookings/' . $b['id']);
    }

    public function payment(string $id): void
    {
        $t = require_tenant('payments.create');
        require_writable();
        $b = $this->find($id);
        try {
            $type = in_array(input('type'), ['deposit', 'part', 'full', 'milestone', 'refund'], true) ? input('type') : 'part';
            $method = in_array(input('method'), ['cash', 'bank', 'card', 'online', 'other'], true) ? input('method') : 'cash';
            if ($type === 'refund' && !can('payments.refund') && role() !== 'owner') abort(403, 'Only owners can record refunds.');
            BookingService::recordPayment($t, $b, (float) input('amount'), $method, $type, input('reference'), (int) current_user()['id'], input('notes'));
            flash('success', 'Payment recorded and receipt generated.');
        } catch (DomainException $e) { flash('error', $e->getMessage()); }
        redirect('/app/bookings/' . $b['id']);
    }

    public function team(string $id): void
    {
        $t = require_tenant('bookings.edit');
        $b = $this->find($id);
        $sid = (int) input('staff_id');
        if (!val('SELECT id FROM staff WHERE id=? AND tenant_id=?', [$sid, $t['id']])) abort(404);
        $conf = AvailabilityService::rangeConflicts($t, [$sid], $b['block_start'], $b['block_end'], (int) $b['id']);
        if ($conf && !input('override')) { flash('error', 'Conflict: ' . implode('; ', $conf) . '. Tick "assign anyway" to override.'); redirect('/app/bookings/' . $b['id']); }
        $role = preg_replace('/[^a-z_]/', '', (string) input('role', 'assistant')) ?: 'assistant';
        q('INSERT INTO booking_team (tenant_id, booking_id, staff_id, role) VALUES (?,?,?,?) ON DUPLICATE KEY UPDATE role=VALUES(role)', [$t['id'], $b['id'], $sid, $role]);
        if ($role === 'lead' || !$b['staff_id']) update('bookings', ['staff_id' => $sid], 'id=?', [$b['id']]);
        audit('booking.team_assigned', 'booking', (int) $b['id'], ['staff' => $sid, 'role' => $role]);
        flash('success', 'Team member assigned.');
        redirect('/app/bookings/' . $b['id']);
    }

    public function teamRemove(string $id, string $staff): void
    {
        $t = require_tenant('bookings.edit');
        $b = $this->find($id);
        q('DELETE FROM booking_team WHERE booking_id=? AND staff_id=? AND tenant_id=?', [$b['id'], (int) $staff, $t['id']]);
        if ((int) $b['staff_id'] === (int) $staff) update('bookings', ['staff_id' => null], 'id=?', [$b['id']]);
        redirect('/app/bookings/' . $b['id']);
    }

    public function notes(string $id): void
    {
        $t = require_tenant('bookings.edit');
        $b = $this->find($id);
        update('bookings', ['internal_notes' => input('internal_notes'), 'venue' => input('venue', $b['venue']), 'event_type' => input('event_type', $b['event_type'])], 'id=? AND tenant_id=?', [$b['id'], $t['id']]);
        if (input('treatment_note') && module_on('customer_history')) insert('customer_notes', ['tenant_id' => $t['id'], 'customer_id' => $b['customer_id'], 'booking_id' => $b['id'], 'note' => input('treatment_note'), 'is_treatment' => 1, 'created_by' => current_user()['id']]);
        foreach (MediaService::files('files') as $f) {
            try { MediaService::upload($f, (int) $t['id'], 'booking', (int) $b['id'], false); } catch (DomainException $e) { flash('error', $e->getMessage()); }
        }
        flash('success', 'Saved.');
        redirect('/app/bookings/' . $b['id']);
    }

    public function addDeliverable(string $id): void
    {
        $t = require_tenant('deliverables.create');
        $b = $this->find($id);
        $types = ['photo_selection', 'editing', 'album', 'video', 'digital_delivery', 'prints', 'other'];
        insert('deliverables', ['tenant_id' => $t['id'], 'booking_id' => $b['id'], 'title' => input('title') ?: 'Deliverable', 'type' => in_array(input('type'), $types, true) ? input('type') : 'other',
            'assigned_to' => input_int('assigned_to'), 'due_date' => input('due_date') ?: null, 'notes' => input('notes')]);
        flash('success', 'Deliverable added.');
        redirect('/app/bookings/' . $b['id']);
    }

    public function addMilestone(string $id): void
    {
        $t = require_tenant('bookings.edit');
        $b = $this->find($id);
        insert('job_milestones', ['tenant_id' => $t['id'], 'booking_id' => $b['id'], 'title' => input('title') ?: 'Milestone', 'due_at' => input('due_at') ? to_utc((string) input('due_at')) : null, 'amount' => input('amount') !== '' ? input_dec('amount') : null]);
        redirect('/app/bookings/' . $b['id']);
    }

    public function reviewInvite(string $id): void
    {
        $t = require_tenant('reviews.invite');
        $b = $this->find($id);
        $tok = ReviewService::scheduleInvite($t, $b, true);
        if ($tok) flash('success', 'Review invitation sent. Direct link: ' . url('/review/' . $tok));
        else flash('error', 'Could not create an invitation (already reviewed, or reviews are disabled in your plan).');
        redirect('/app/bookings/' . $b['id']);
    }

    public function remind(string $id): void
    {
        $t = require_tenant('bookings.edit');
        $b = $this->find($id);
        NotificationService::bookingEvent('reminder', $t, $b, ':manual:' . token(4));
        flash('success', 'Reminder queued. See the message log below.');
        redirect('/app/bookings/' . $b['id']);
    }

    public function receipt(string $id, string $pid): void
    {
        $t = require_tenant('payments.view');
        $b = $this->find($id);
        $p = row('SELECT * FROM payments WHERE id=? AND booking_id=? AND tenant_id=?', [(int) $pid, $b['id'], $t['id']]);
        if (!$p) abort(404);
        render('app/bookings/receipt', ['b' => $b, 'p' => $p, 'title' => 'Receipt ' . $p['receipt_no']]);
    }

    public function slots(): void
    {
        $t = require_tenant();
        $r = AvailabilityService::slots($t, array_map('intval', (array) ($_GET['service_ids'] ?? [])), input_int('staff_id'), (string) input('date'), input_int('exclude'), true);
        json_out($r);
    }

    public function calendar(): void
    {
        $t = require_tenant('calendar');
        $tid = (int) $t['id'];
        $view = input('view', 'week') === 'day' ? 'day' : 'week';
        $date = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) input('date')) ? input('date') : today_local();
        $tz = new DateTimeZone($t['timezone']);
        $start = new DateTime($date, $tz);
        if ($view === 'week') $start->modify('monday this week');
        $days = $view === 'week' ? 7 : 1;
        $end = (clone $start)->modify("+$days days");
        $su = gmdate('Y-m-d H:i:s', $start->getTimestamp()); $eu = gmdate('Y-m-d H:i:s', $end->getTimestamp());
        $where = 'b.tenant_id=? AND b.deleted_at IS NULL AND b.start_at<? AND b.end_at>?';
        $p = [$tid, $eu, $su];
        if ($own = own_staff_id()) { $where .= ' AND (b.staff_id=? OR b.id IN (SELECT booking_id FROM booking_team WHERE staff_id=?))'; $p[] = $own; $p[] = $own; }
        elseif ($sf = input_int('staff_id')) { $where .= ' AND (b.staff_id=? OR b.id IN (SELECT booking_id FROM booking_team WHERE staff_id=?))'; $p[] = $sf; $p[] = $sf; }
        $bookings = rows("SELECT b.*, c.name customer_name, s.name staff_name, s.color, (SELECT GROUP_CONCAT(name SEPARATOR ', ') FROM booking_items WHERE booking_id=b.id) services
                          FROM bookings b JOIN customers c ON c.id=b.customer_id LEFT JOIN staff s ON s.id=b.staff_id WHERE $where ORDER BY b.start_at", $p);
        $blocks = rows('SELECT tb.*, s.name staff_name FROM time_blocks tb LEFT JOIN staff s ON s.id=tb.staff_id WHERE tb.tenant_id=? AND tb.start_at<? AND tb.end_at>?', [$tid, $eu, $su]);
        render('app/bookings/calendar', ['title' => 'Calendar', 'view' => $view, 'start' => $start, 'days' => $days, 'bookings' => $bookings, 'blocks' => $blocks, 'date' => $date,
            'staff' => rows('SELECT id, name, color FROM staff WHERE tenant_id=? AND deleted_at IS NULL AND is_active=1 ORDER BY name', [$tid])]);
    }

    public function blocks(): void
    {
        $t = require_tenant('availability.view');
        $tid = (int) $t['id'];
        if (method() === 'POST') {
            authorize('availability.edit');
            require_writable();
            $from = (string) input('start'); $to = (string) input('end');
            if (!$from || !$to || $to <= $from) { flash('error', 'Choose a valid start and end.'); redirect('/app/blocks'); }
            $staffIds = (array) ($_POST['staff_ids'] ?? []);
            $type = in_array(input('type'), ['block', 'leave', 'holiday', 'break'], true) ? input('type') : 'block';
            $targets = $staffIds ? array_map('intval', $staffIds) : [null];
            foreach ($targets as $sid) {
                if ($sid && !val('SELECT id FROM staff WHERE id=? AND tenant_id=?', [$sid, $tid])) continue;
                insert('time_blocks', ['tenant_id' => $tid, 'staff_id' => $sid, 'resource_id' => input_int('resource_id'), 'type' => $type,
                    'start_at' => to_utc(str_replace('T', ' ', $from)), 'end_at' => to_utc(str_replace('T', ' ', $to)), 'reason' => input('reason'), 'created_by' => current_user()['id']]);
            }
            flash('success', 'Time blocked. Online availability updated.');
            redirect('/app/blocks');
        }
        render('app/bookings/blocks', ['title' => 'Blocked time, leave & holidays',
            'blocks' => rows('SELECT tb.*, s.name staff_name, r.name resource_name FROM time_blocks tb LEFT JOIN staff s ON s.id=tb.staff_id LEFT JOIN resources r ON r.id=tb.resource_id WHERE tb.tenant_id=? AND tb.end_at>=UTC_TIMESTAMP() ORDER BY tb.start_at', [$tid]),
            'staff' => rows('SELECT id, name FROM staff WHERE tenant_id=? AND deleted_at IS NULL ORDER BY name', [$tid]),
            'resources' => rows('SELECT id, name FROM resources WHERE tenant_id=? AND deleted_at IS NULL', [$tid])]);
    }

    public function deleteBlock(string $id): void
    {
        $t = require_tenant('availability.edit');
        q('DELETE FROM time_blocks WHERE id=? AND tenant_id=?', [(int) $id, $t['id']]);
        flash('success', 'Block removed.');
        redirect('/app/blocks');
    }

    public function waitlist(): void
    {
        $t = require_tenant('waitlist.view');
        $tid = (int) $t['id'];
        if (method() === 'POST') {
            require_writable();
            if ($id = input_int('id')) {
                $st = in_array(input('status'), ['waiting', 'arrived', 'offered', 'booked', 'removed'], true) ? input('status') : 'waiting';
                update('waitlist', ['status' => $st], 'id=? AND tenant_id=?', [$id, $tid]);
            } else {
                $cid = input_int('customer_id') ?: BookingService::findOrCreateCustomer($tid, ['name' => input('customer_name') ?: 'Walk-in', 'phone' => input('customer_phone'), 'source' => 'walk_in']);
                insert('waitlist', ['tenant_id' => $tid, 'customer_id' => $cid, 'service_id' => input_int('service_id'), 'preferred_date' => input('preferred_date') ?: today_local(), 'notes' => input('notes'), 'status' => input('arrived') ? 'arrived' : 'waiting']);
                flash('success', 'Added to the queue.');
            }
            redirect('/app/waitlist');
        }
        render('app/bookings/waitlist', ['title' => 'Walk-ins & waitlist',
            'items' => rows('SELECT w.*, c.name customer_name, c.phone, s.name service_name FROM waitlist w JOIN customers c ON c.id=w.customer_id LEFT JOIN services s ON s.id=w.service_id WHERE w.tenant_id=? AND w.status IN ("waiting","arrived","offered") ORDER BY w.status="arrived" DESC, w.id', [$tid]),
            'services' => rows('SELECT id, name FROM services WHERE tenant_id=? AND is_active=1 AND deleted_at IS NULL ORDER BY name', [$tid])]);
    }
}
