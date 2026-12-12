<?php
/** Public tenant pages: /business, /book, /contact, /reviews, /review/{token}, /booking/{token}, /quote/{token}. No customer login required. */
class PublicController
{
    // ---------------------------------------------------------------- profile
    public function profile(string $slug): void
    {
        $t = PageService::tenantBySlug($slug);
        $p = PageService::profile((int) $t['id']);
        $owner = current_user() && val('SELECT id FROM tenant_users WHERE tenant_id=? AND user_id=?', [$t['id'], current_user()['id']]);
        $preview = isset($_GET['preview']) && ($owner || is_super_admin());
        if (!module_on('public_profile', $t) || !EntitlementService::feature('public_profile', $t)) redirect('/book/' . $slug);
        if (($p['status'] ?? 'draft') !== 'published' && !$preview) {
            if (($p['status'] ?? '') === 'closed') render('public/closed', ['profile' => $p, 'pageType' => 'profile'], 'business');
            abort(404, 'This business page is not published yet.');
        }
        if (!$preview) PageService::track((int) $t['id'], 'profile', 'view');
        $services = rows('SELECT s.*, c.name category FROM services s LEFT JOIN service_categories c ON c.id=s.category_id WHERE s.tenant_id=? AND s.is_active=1 AND s.is_public=1 AND s.deleted_at IS NULL ORDER BY c.display_order, s.display_order, s.name', [$t['id']]);
        $staff = rows('SELECT * FROM staff WHERE tenant_id=? AND is_active=1 AND is_public=1 AND deleted_at IS NULL ORDER BY display_order, name', [$t['id']]);
        $gallery = rows('SELECT pm.*, m.id mid FROM profile_media pm JOIN media_files m ON m.id=pm.media_file_id WHERE pm.tenant_id=? ORDER BY pm.display_order, pm.id DESC LIMIT 60', [$t['id']]);
        $reviews = rows('SELECT r.*, (SELECT reply_text FROM review_replies WHERE review_id=r.id AND published_at IS NOT NULL ORDER BY id DESC LIMIT 1) reply FROM reviews r WHERE r.tenant_id=? AND r.status="approved" ORDER BY r.id DESC LIMIT 6', [$t['id']]);
        $social = rows('SELECT * FROM profile_social_links WHERE tenant_id=? ORDER BY display_order', [$t['id']]);
        render('public/profile', ['profile' => $p, 'services' => $services, 'staff' => $staff, 'gallery' => $gallery, 'reviews' => $reviews,
            'summary' => ReviewService::summary((int) $t['id']), 'hours' => PageService::hours((int) $t['id']), 'social' => $social, 'preview' => $preview, 'pageType' => 'profile'], 'business');
    }

    public function trackEvent(string $slug): void
    {
        $t = row('SELECT id FROM tenants WHERE slug=?', [$slug]);
        if ($t && rate_limit('evt:' . client_ip(), 120, 3600)) {
            $ev = preg_replace('/[^a-z_]/', '', (string) input('event'));
            $page = preg_replace('/[^a-z_]/', '', (string) input('page'));
            if (in_array($ev, ['book_click', 'contact_click', 'whatsapp_click', 'call_click', 'share_click', 'quote_click'], true)) PageService::track((int) $t['id'], $page ?: 'profile', $ev);
        }
        json_out(['ok' => true]);
    }

    // ---------------------------------------------------------------- booking
    public function bookForm(string $slug): void
    {
        $t = PageService::tenantBySlug($slug);
        $mode = (string) input('mode', 'instant');
        $modes = (array) tcfg('booking.modes', ['instant'], $t);
        if (!module_on('events', $t)) $modes = array_values(array_diff($modes, ['multi_day', 'location', 'package']));
        if (!module_on('enquiries', $t)) $modes = array_values(array_diff($modes, ['enquiry']));
        if (!in_array($mode, ['instant', 'event', 'enquiry'], true)) $mode = 'instant';
        if ($mode === 'event' && !module_on('events', $t)) $mode = 'instant';
        if ($mode === 'enquiry' && !module_on('enquiries', $t)) $mode = 'instant';
        PageService::track((int) $t['id'], 'booking', 'view');

        $where = match ($mode) { 'enquiry' => '1=1', 'event' => 's.booking_mode IN ("instant","multi_day") AND s.kind="package"', default => 's.booking_mode="instant"' };
        $services = rows("SELECT s.*, c.name category FROM services s LEFT JOIN service_categories c ON c.id=s.category_id
                          WHERE s.tenant_id=? AND s.is_active=1 AND s.is_public=1 AND s.deleted_at IS NULL AND $where ORDER BY c.display_order, s.display_order, s.name", [$t['id']]);
        if ($mode === 'event' && !$services) $services = rows('SELECT s.*, c.name category FROM services s LEFT JOIN service_categories c ON c.id=s.category_id WHERE s.tenant_id=? AND s.is_active=1 AND s.is_public=1 AND s.deleted_at IS NULL AND s.booking_mode<>"enquiry" ORDER BY s.display_order', [$t['id']]);
        $staff = (tcfg('booking.allow_staff_choice', false, $t) && module_on('staff', $t)) ? rows('SELECT id, name, role_title FROM staff WHERE tenant_id=? AND is_active=1 AND is_bookable=1 AND deleted_at IS NULL ORDER BY display_order, name', [$t['id']]) : [];
        $branches = (tcfg('booking.branch_selection', false, $t) && module_on('branches', $t)) ? rows('SELECT * FROM branches WHERE tenant_id=? AND is_active=1 AND deleted_at IS NULL', [$t['id']]) : [];
        render('public/book', ['mode' => $mode, 'modes' => $modes, 'services' => $services, 'staff' => $staff, 'branches' => $branches,
            'fields' => array_values(array_filter((array) tcfg('form_fields', [], $t), fn($f) => !empty($f['visible']))),
            'preselect' => (int) input('service'), 'pageType' => 'booking', 'title' => 'Book with ' . $t['name']], 'business');
    }

    public function slots(string $slug): void
    {
        $t = PageService::tenantBySlug($slug);
        if (!rate_limit('slots:' . client_ip(), 300, 600)) json_out(['slots' => [], 'message' => 'Too many requests.'], 429);
        $ids = array_map('intval', (array) ($_GET['service_ids'] ?? []));
        $staffId = (int) input('staff_id') ?: null;
        if ($staffId && !tcfg('booking.allow_staff_choice', false, $t)) $staffId = null;
        $r = AvailabilityService::slots($t, $ids, $staffId, (string) input('date'));
        $r['slots'] = array_map(fn($s) => ['time' => $s['time'], 'label' => $s['label']], $r['slots']); // do not expose staff ids
        json_out($r);
    }

    public function bookSubmit(string $slug): void
    {
        $t = PageService::tenantBySlug($slug);
        if (!rate_limit('book:' . client_ip(), 15, 3600)) { flash('error', 'Too many booking attempts. Please try again later.'); back(); }
        if (!empty($_POST['website_hp'])) abort(400);
        keep_old();
        $mode = (string) input('mode', 'instant');
        $name = (string) input('name'); $phone = (string) input('phone'); $email = strtolower((string) input('email'));
        $errors = [];
        if (mb_strlen($name) < 2) $errors[] = 'Please enter your name.';
        if (strlen(normalize_phone($phone)) < 9) $errors[] = 'Please enter a valid mobile / WhatsApp number.';
        if ($email && !valid_email($email)) $errors[] = 'Please enter a valid email address.';
        if (!$email && tcfg('booking.require_email', false, $t)) $errors[] = 'Email is required.';
        if (!input('accept_terms')) $errors[] = 'Please accept the booking policies.';

        // Custom fields from the industry template / tenant configuration
        $custom = []; $columns = []; $fileFields = [];
        foreach ((array) tcfg('form_fields', [], $t) as $f) {
            if (empty($f['visible'])) continue;
            $k = $f['key'];
            if (in_array($f['type'], ['file', 'image'], true)) { $fileFields[] = $f; if (!empty($f['required']) && empty($_FILES['cf_' . $k]['name'][0] ?? $_FILES['cf_' . $k]['name'] ?? '')) $errors[] = $f['label'] . ' is required.'; continue; }
            $v = $_POST['cf'][$k] ?? null;
            if (is_array($v)) $v = array_values(array_intersect($v, (array) ($f['options'] ?? [])));
            elseif ($v !== null) $v = trim((string) $v);
            if (!empty($f['required']) && ($v === null || $v === '' || $v === [])) { $errors[] = $f['label'] . ' is required.'; continue; }
            if ($v === null || $v === '') continue;
            if (in_array($f['type'], ['select', 'radio'], true) && !in_array($v, (array) $f['options'], true)) { $errors[] = 'Invalid value for ' . $f['label']; continue; }
            if ($f['type'] === 'number' && !is_numeric($v)) { $errors[] = $f['label'] . ' must be a number.'; continue; }
            if (in_array($k, ['event_type', 'venue', 'guest_count'], true)) $columns[$k] = $v; else $custom[$k] = is_array($v) ? implode(', ', $v) : mb_substr($v, 0, 2000);
        }
        if ($errors) { foreach ($errors as $e) flash('error', $e); back(); }

        try {
            if ($mode === 'enquiry') {
                $tid = (int) $t['id'];
                $cid = BookingService::findOrCreateCustomer($tid, ['name' => $name, 'phone' => $phone, 'email' => $email, 'preferred_contact' => $custom['preferred_contact'] ?? null, 'source' => 'enquiry']);
                BookingService::recordConsent($tid, $cid, 'transactional', (bool) input('consent_messages'), 'enquiry');
                if (input('consent_marketing')) BookingService::recordConsent($tid, $cid, 'marketing', true, 'enquiry');
                $holdDays = (int) tcfg('booking.date_hold_days', 0, $t);
                $eid = insert('enquiries', ['tenant_id' => $tid, 'customer_id' => $cid, 'source' => 'booking_page', 'service_id' => (int) input('service_id') ?: null,
                    'subject' => 'Booking enquiry', 'event_type' => $columns['event_type'] ?? ($custom['photography_type'] ?? null), 'event_date' => input('date') ?: null,
                    'event_end_date' => input('end_date') ?: null, 'start_time' => input('start_time') ?: null, 'end_time' => input('end_time') ?: null,
                    'venue' => $columns['venue'] ?? null, 'guest_count' => isset($columns['guest_count']) ? (int) $columns['guest_count'] : null,
                    'budget_range' => input('budget_range') ?: null, 'message' => input('message') ?: ($custom['special_requirements'] ?? null),
                    'form_data' => jenc($custom), 'hold_expires_at' => $holdDays && input('date') ? gmdate('Y-m-d H:i:s', time() + $holdDays * 86400) : null]);
                $this->storeFiles($t, $fileFields, 'enquiry', $eid);
                $customer = row('SELECT * FROM customers WHERE id=?', [$cid]);
                NotificationService::dispatch('enquiry_received', $t, ['business_name' => $t['name'], 'customer_name' => $name, 'enquiry_subject' => 'Booking enquiry' . (input('date') ? ' for ' . input('date') : ''),
                    'message' => 'We will review your request and send you a quotation shortly.'], $customer, null, 'enquiry_received:' . $eid);
                clear_old();
                render('public/enquiry_done', ['pageType' => 'booking'], 'business');
            }

            $serviceIds = array_map('intval', (array) ($_POST['service_ids'] ?? []));
            if (!tcfg('booking.allow_multi_service', false, $t)) $serviceIds = array_slice($serviceIds, 0, 1);
            $staffId = tcfg('booking.allow_staff_choice', false, $t) ? ((int) input('staff_id') ?: null) : null;
            $data = [
                'customer' => ['name' => $name, 'phone' => $phone, 'email' => $email, 'preferred_contact' => $custom['preferred_contact'] ?? null],
                'service_ids' => $serviceIds, 'staff_id' => $staffId, 'branch_id' => (int) input('branch_id') ?: null,
                'date' => (string) input('date'), 'time' => (string) ($mode === 'event' ? input('start_time') : input('time')),
                'booking_type' => $mode === 'event' ? ((input('end_date') && input('end_date') !== input('date')) ? 'multi_day' : 'event') : 'appointment',
                'end_date' => input('end_date') ?: input('date'), 'end_time' => input('end_time'),
                'venue' => $columns['venue'] ?? null, 'event_type' => $columns['event_type'] ?? ($custom['photography_type'] ?? null), 'guest_count' => $columns['guest_count'] ?? null,
                'customer_notes' => $custom['special_request'] ?? ($custom['special_requirements'] ?? null), 'custom_values' => $custom,
                'promo_code' => input('promo_code'), 'source' => 'online',
                'consent_transactional' => (bool) input('consent_messages'), 'consent_marketing' => (bool) input('consent_marketing'),
            ];
            if ($mode === 'event' && !$data['time']) throw new DomainException('Please enter a start time.');
            $booking = BookingService::create($t, $data, 'customer', null);
            $this->storeFiles($t, $fileFields, 'booking', (int) $booking['id']);
            clear_old();
            redirect('/booking/' . $booking['manage_token'] . '?new=1');
        } catch (DomainException $e) {
            flash('error', $e->getMessage());
            back();
        }
    }

    private function storeFiles(array $t, array $fileFields, string $ownerType, int $ownerId): void
    {
        foreach ($fileFields as $f) {
            foreach (array_slice(MediaService::files('cf_' . $f['key']), 0, 5) as $file) {
                try { MediaService::upload($file, (int) $t['id'], $ownerType, $ownerId, false, $f['type'] === 'image', (int) tcfg('booking.max_upload_mb', 8, $t)); }
                catch (DomainException $e) { flash('info', 'A file was not uploaded: ' . $e->getMessage()); }
            }
        }
    }

    // ---------------------------------------------------------------- customer self-service
    private function bookingByToken(string $token): array
    {
        if (!preg_match('/^[a-f0-9]{48}$/', $token)) abort(404);
        $b = row('SELECT * FROM bookings WHERE manage_token=? AND deleted_at IS NULL', [$token]);
        if (!$b) abort(404, 'Booking not found.');
        $t = row('SELECT * FROM tenants WHERE id=?', [$b['tenant_id']]);
        set_tenant($t, null);
        return [current_tenant(), BookingService::get((int) $t['id'], (int) $b['id'])];
    }

    public function manageBooking(string $token): void
    {
        [$t, $b] = $this->bookingByToken($token);
        $def = BookingService::statusDef($t, $b['status']);
        $hoursLeft = (strtotime($b['start_at'] . ' UTC') - time()) / 3600;
        $canCancel = empty($def['final']) && $b['status'] !== 'cancelled' && $hoursLeft >= (int) tcfg('booking.cancel_cutoff_hours', 24, $t)
            && in_array('cancelled', BookingService::allowedTransitions($t, $b['status']), true);
        $canReschedule = empty($def['final']) && $b['status'] !== 'cancelled' && $hoursLeft >= (int) tcfg('booking.reschedule_cutoff_hours', 24, $t) && $b['booking_type'] === 'appointment';
        $items = rows('SELECT * FROM booking_items WHERE booking_id=?', [$b['id']]);
        $payments = rows('SELECT * FROM payments WHERE booking_id=? ORDER BY id', [$b['id']]);
        $marketing = NotificationService::hasConsent((int) $t['id'], (int) $b['customer_id'], 'marketing');
        render('public/manage', ['b' => $b, 'items' => $items, 'payments' => $payments, 'canCancel' => $canCancel, 'canReschedule' => $canReschedule,
            'marketing' => $marketing, 'isNew' => isset($_GET['new']), 'pageType' => 'manage', 'title' => 'Booking ' . $b['reference']], 'business');
    }

    public function cancelBooking(string $token): void
    {
        [$t, $b] = $this->bookingByToken($token);
        $hoursLeft = (strtotime($b['start_at'] . ' UTC') - time()) / 3600;
        if ($hoursLeft < (int) tcfg('booking.cancel_cutoff_hours', 24, $t)) { flash('error', 'Online cancellation is no longer available for this booking. Please contact the business.'); back(); }
        try {
            BookingService::changeStatus($t, $b, 'cancelled', 'customer', (int) $b['customer_id'], 'Cancelled by customer: ' . mb_substr((string) input('reason'), 0, 200));
            flash('success', 'Your booking has been cancelled.');
        } catch (DomainException $e) { flash('error', $e->getMessage()); }
        redirect('/booking/' . $token);
    }

    public function rescheduleBooking(string $token): void
    {
        [$t, $b] = $this->bookingByToken($token);
        $hoursLeft = (strtotime($b['start_at'] . ' UTC') - time()) / 3600;
        if ($hoursLeft < (int) tcfg('booking.reschedule_cutoff_hours', 24, $t)) { flash('error', 'Online rescheduling is no longer available. Please contact the business.'); back(); }
        $start = strtotime(input('date') . ' ' . input('time'));
        $lead = (int) tcfg('booking.lead_time_min', 0, $t) * 60;
        try {
            if (!input('date') || !input('time')) throw new DomainException('Choose a new date and time.');
            $newTs = (new DateTime(input('date') . ' ' . input('time'), new DateTimeZone($t['timezone'])))->getTimestamp();
            if ($newTs < time() + $lead) throw new DomainException('That time is too soon.');
            BookingService::reschedule($t, $b, (string) input('date'), (string) input('time'), null, 'customer', (int) $b['customer_id']);
            flash('success', 'Your booking has been rescheduled.');
        } catch (DomainException $e) { flash('error', $e->getMessage()); }
        redirect('/booking/' . $token);
    }

    public function optOut(string $token): void
    {
        [$t, $b] = $this->bookingByToken($token);
        BookingService::recordConsent((int) $t['id'], (int) $b['customer_id'], 'marketing', false, 'self-service opt-out');
        flash('success', 'You have been opted out of promotional messages. You will still receive booking updates.');
        redirect('/booking/' . $token);
    }

    public function receipt(string $token): void
    {
        [$t, $b] = $this->bookingByToken($token);
        $items = rows('SELECT * FROM booking_items WHERE booking_id=?', [$b['id']]);
        $payments = rows('SELECT * FROM payments WHERE booking_id=? ORDER BY id', [$b['id']]);
        render('public/receipt', ['b' => $b, 'items' => $items, 'payments' => $payments, 'hideHeader' => true, 'pageType' => 'manage'], 'business');
    }

    // ---------------------------------------------------------------- contact page
    public function contactForm(string $slug): void
    {
        $t = PageService::tenantBySlug($slug);
        $c = row('SELECT * FROM contact_pages WHERE tenant_id=?', [$t['id']]);
        if (!module_on('contact_page', $t) || !EntitlementService::feature('contact_page', $t) || !$c || $c['status'] !== 'published') abort(404, 'Contact page not available.');
        PageService::track((int) $t['id'], 'contact', 'view');
        render('public/contact', ['c' => $c, 'fields' => array_values(array_filter(jdec($c['fields_config']), fn($f) => !empty($f['visible']))),
            'hours' => PageService::hours((int) $t['id']), 'captcha' => captcha_question('contact'), 'pageType' => 'contact', 'title' => 'Contact ' . $t['name']], 'business');
    }

    public function contactSubmit(string $slug): void
    {
        $t = PageService::tenantBySlug($slug);
        $c = row('SELECT * FROM contact_pages WHERE tenant_id=? AND status="published"', [$t['id']]);
        if (!$c || !module_on('contact_page', $t)) abort(404);
        if (!rate_limit('contact:' . client_ip(), 6, 3600)) { flash('error', 'Too many messages. Please try again later.'); back(); }
        keep_old();
        if (!captcha_check('contact')) { flash('error', 'Please answer the spam-check question correctly.'); back(); }
        if (!input('consent')) { flash('error', 'Please accept the privacy notice.'); back(); }
        if (!EntitlementService::allows($t, 'enquiries_month')) { flash('error', 'This business cannot accept online enquiries right now. Please call them instead.'); back(); }
        $data = [];
        foreach (jdec($c['fields_config']) as $f) {
            if (empty($f['visible'])) continue;
            $v = trim((string) ($_POST['f'][$f['key']] ?? ''));
            if (!empty($f['required']) && $v === '') { flash('error', $f['label'] . ' is required.'); back(); }
            if ($f['type'] === 'email' && $v && !valid_email($v)) { flash('error', 'Please enter a valid email.'); back(); }
            if ($v !== '') $data[$f['key']] = mb_substr($v, 0, 3000);
        }
        if (empty($data['name']) || (empty($data['phone']) && empty($data['email']))) { flash('error', 'Please enter your name and a phone number or email.'); back(); }
        $tid = (int) $t['id'];
        $cid = BookingService::findOrCreateCustomer($tid, ['name' => $data['name'], 'phone' => $data['phone'] ?? '', 'email' => $data['email'] ?? '', 'source' => 'contact']);
        BookingService::recordConsent($tid, $cid, 'transactional', true, 'contact form');
        $eid = insert('enquiries', ['tenant_id' => $tid, 'customer_id' => $cid, 'source' => 'contact_page', 'subject' => $data['subject'] ?? ($data['enquiry_type'] ?? 'Website enquiry'),
            'event_type' => $data['event_type'] ?? null, 'event_date' => !empty($data['event_date']) ? $data['event_date'] : (!empty($data['preferred_date']) ? $data['preferred_date'] : null),
            'venue' => $data['venue'] ?? null, 'budget_range' => $data['budget_range'] ?? null, 'message' => $data['message'] ?? null, 'form_data' => jenc($data)]);
        clear_old();
        $customer = row('SELECT * FROM customers WHERE id=?', [$cid]);
        $vars = ['business_name' => $t['name'], 'customer_name' => $data['name'], 'enquiry_subject' => $data['subject'] ?? 'Website enquiry',
            'message' => NotificationService::render((string) ($c['auto_reply'] ?: 'We will get back to you soon.'), ['business_name' => $t['name'], 'customer_name' => $data['name']])];
        NotificationService::dispatch('enquiry_received', $t, $vars, $customer, null, 'enquiry_received:' . $eid);
        if ($c['recipient_email'] && $c['recipient_email'] !== $t['email']) {
            NotificationService::platformEmail($c['recipient_email'], 'New enquiry from ' . $data['name'], "New enquiry via your contact page:\n\n" . implode("\n", array_map(fn($k, $v) => "$k: $v", array_keys($data), $data)), 'enq-recipient:' . $eid, $tid);
        }
        flash('success', 'Thank you! Your message has been sent. ' . NotificationService::render((string) $c['auto_reply'], ['business_name' => $t['name'], 'customer_name' => $data['name']]));
        redirect('/contact/' . $slug);
    }

    // ---------------------------------------------------------------- reviews
    public function reviews(string $slug): void
    {
        $t = PageService::tenantBySlug($slug);
        if (!module_on('reviews', $t)) abort(404);
        PageService::track((int) $t['id'], 'reviews', 'view');
        $list = paginate('SELECT r.*, (SELECT reply_text FROM review_replies WHERE review_id=r.id AND published_at IS NOT NULL ORDER BY id DESC LIMIT 1) reply FROM reviews r WHERE r.tenant_id=? AND r.status="approved" ORDER BY r.id DESC', [$t['id']], 20);
        render('public/reviews', ['list' => $list, 'summary' => ReviewService::summary((int) $t['id']), 'pageType' => 'reviews', 'title' => 'Reviews – ' . $t['name']], 'business');
    }

    public function reviewForm(string $token): void
    {
        $inv = ReviewService::findInvitation($token);
        if (!$inv) abort(404, 'This review link is not valid.');
        $t = row('SELECT * FROM tenants WHERE id=?', [$inv['tenant_id']]);
        set_tenant($t, null); $t = current_tenant();
        $booking = BookingService::get((int) $t['id'], (int) $inv['booking_id']);
        $existing = val('SELECT id FROM reviews WHERE booking_id=?', [$inv['booking_id']]);
        if ($existing || $inv['status'] === 'used') render('public/review_done', ['already' => true, 'pageType' => 'reviews'], 'business');
        if (strtotime($inv['expires_at'] . ' UTC') < time()) abort(410, 'This review link has expired.');
        if (method() === 'POST') {
            if (!rate_limit('review:' . client_ip(), 10, 3600)) abort(429);
            $rating = (int) input('rating');
            if ($rating < 1 || $rating > 5) { flash('error', 'Please choose a star rating.'); back(); }
            $dims = [];
            foreach ((array) tcfg('review.dimensions', [], $t) as $k => $label) { $v = (int) ($_POST['dim'][$k] ?? 0); if ($v >= 1 && $v <= 5) $dims[$k] = $v; }
            $auto = (bool) tcfg('review.auto_publish', false, $t);
            try {
                $rid = transaction(function () use ($t, $inv, $booking, $rating, $dims, $auto) {
                    $rid = insert('reviews', ['tenant_id' => $t['id'], 'booking_id' => $inv['booking_id'], 'customer_id' => $booking['customer_id'], 'rating' => $rating,
                        'dimensions' => $dims ? jenc($dims) : null, 'review_text' => mb_substr((string) input('review_text'), 0, 3000),
                        'display_name' => mb_substr((string) input('display_name') ?: explode(' ', $booking['customer_name'])[0], 0, 100),
                        'status' => $auto ? 'approved' : 'pending', 'is_verified' => 1, 'verified_at' => now_utc(), 'ip' => client_ip()]);
                    update('review_invitations', ['status' => 'used'], 'id=?', [$inv['id']]);
                    insert('review_moderation_logs', ['review_id' => $rid, 'tenant_id' => $t['id'], 'actor_id' => null, 'action' => 'submitted', 'reason' => $auto ? 'auto-published' : null]);
                    return $rid;
                });
            } catch (PDOException $e) { render('public/review_done', ['already' => true, 'pageType' => 'reviews'], 'business'); }
            if ($t['email']) NotificationService::platformEmail($t['email'], "New $rating★ review", "{$booking['customer_name']} left a $rating-star review for booking {$booking['reference']}.\nModerate: " . url('/app/reviews'), 'review-new:' . $rid, (int) $t['id']);
            render('public/review_done', ['already' => false, 'auto' => $auto, 'pageType' => 'reviews'], 'business');
        }
        render('public/review_form', ['booking' => $booking, 'dims' => (array) tcfg('review.dimensions', [], $t), 'pageType' => 'reviews', 'title' => 'Review ' . $t['name']], 'business');
    }

    // ---------------------------------------------------------------- quotation
    public function quotation(string $token): void
    {
        if (!preg_match('/^[a-f0-9]{48}$/', $token)) abort(404);
        $qt = row('SELECT * FROM quotations WHERE token=?', [$token]);
        if (!$qt || $qt['status'] === 'draft') abort(404, 'Quotation not found.');
        $t = row('SELECT * FROM tenants WHERE id=?', [$qt['tenant_id']]);
        set_tenant($t, null); $t = current_tenant();
        $expired = $qt['valid_until'] && $qt['valid_until'] < today_local($t['timezone']);
        if (method() === 'POST' && $qt['status'] === 'sent' && !$expired) {
            if (input('action') === 'accept') {
                if (!input('accept_terms')) { flash('error', 'Please accept the terms to continue.'); back(); }
                try {
                    $b = QuotationService::accept($t, $qt, 'customer', (int) $qt['customer_id']);
                    flash('success', 'Thank you! Your quotation has been accepted.' . ((float) $qt['deposit_required'] > 0 ? ' Please pay the deposit to confirm your date.' : ''));
                    redirect('/booking/' . $b['manage_token'] . '?new=1');
                } catch (DomainException $e) { flash('error', $e->getMessage()); back(); }
            }
            if (input('action') === 'reject') {
                update('quotations', ['status' => 'rejected'], 'id=?', [$qt['id']]);
                if ($qt['enquiry_id']) update('enquiries', ['status' => 'lost', 'internal_notes' => 'Quotation declined: ' . mb_substr((string) input('reason'), 0, 200)], 'id=?', [$qt['enquiry_id']]);
                flash('info', 'You declined this quotation. The business has been notified.');
                redirect('/quote/' . $token);
            }
        }
        $items = rows('SELECT * FROM quotation_items WHERE quotation_id=?', [$qt['id']]);
        $customer = row('SELECT name, email, phone FROM customers WHERE id=?', [$qt['customer_id']]);
        render('public/quotation', ['q' => $qt, 'items' => $items, 'customer' => $customer, 'expired' => $expired, 'pageType' => 'quote', 'title' => 'Quotation ' . $qt['number']], 'business');
    }
}
