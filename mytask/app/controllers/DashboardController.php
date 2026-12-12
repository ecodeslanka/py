<?php
class DashboardController
{
    public const WIZARD = ['profile' => 'Business profile', 'services' => 'Services / packages', 'staff' => 'Staff', 'availability' => 'Availability',
        'form' => 'Booking form', 'notifications' => 'Notifications', 'payments' => 'Payments', 'branding' => 'Branding', 'preview' => 'Preview', 'publish' => 'Publish'];

    public function index(): void
    {
        $t = require_tenant('dashboard');
        $tid = (int) $t['id'];
        $tz = new DateTimeZone($t['timezone']);
        $dayStart = (new DateTime('today', $tz))->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s');
        $dayEnd = (new DateTime('tomorrow', $tz))->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s');
        $weekStart = (new DateTime('monday this week', $tz))->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s');
        $monthStart = (new DateTime('first day of this month 00:00', $tz))->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s');
        $wf = workflow($t);
        $nb = AvailabilityService::nonBlockingStatuses($t);
        $nbIn = "'" . implode("','", array_map(fn($s) => preg_replace('/[^a-z_]/', '', $s), $nb)) . "'";
        $own = own_staff_id();
        $ownSql = $own ? ' AND (b.staff_id=' . (int) $own . ' OR b.id IN (SELECT booking_id FROM booking_team WHERE staff_id=' . (int) $own . '))' : '';

        $today = rows("SELECT b.*, c.name customer_name, c.phone customer_phone, s.name staff_name, s.color staff_color,
                       (SELECT GROUP_CONCAT(name SEPARATOR ', ') FROM booking_items WHERE booking_id=b.id) services
                       FROM bookings b JOIN customers c ON c.id=b.customer_id LEFT JOIN staff s ON s.id=b.staff_id
                       WHERE b.tenant_id=? AND b.deleted_at IS NULL AND b.start_at<? AND b.end_at>=? $ownSql ORDER BY b.start_at", [$tid, $dayEnd, $dayStart]);
        $count = fn($st) => count(array_filter($today, fn($b) => $b['status'] === $st));
        $sumPaid = fn($from, $to = null) => (float) val('SELECT COALESCE(SUM(amount),0) FROM payments WHERE tenant_id=? AND received_at>=?' . ($to ? ' AND received_at<?' : ''), $to ? [$tid, $from, $to] : [$tid, $from]);
        $stats = [
            'today_total' => count(array_filter($today, fn($b) => !in_array($b['status'], $nb, true))),
            'pending' => (int) val("SELECT COUNT(*) FROM bookings b WHERE b.tenant_id=? AND b.status IN ('pending','awaiting_deposit') AND b.deleted_at IS NULL AND b.end_at>=UTC_TIMESTAMP() $ownSql", [$tid]),
            'checked_in' => $count('checked_in'),
            'completed_today' => $count($wf['complete_status'] ?? 'completed'),
            'revenue_today' => $sumPaid($dayStart, $dayEnd), 'revenue_week' => $sumPaid($weekStart), 'revenue_month' => $sumPaid($monthStart),
            'outstanding' => (float) val("SELECT COALESCE(SUM(total-amount_paid),0) FROM bookings WHERE tenant_id=? AND deleted_at IS NULL AND total>amount_paid AND status NOT IN ($nbIn)", [$tid]),
            'deposits_due' => (float) val("SELECT COALESCE(SUM(deposit_due-amount_paid),0) FROM bookings WHERE tenant_id=? AND deleted_at IS NULL AND deposit_due>amount_paid AND status NOT IN ($nbIn) AND end_at>=UTC_TIMESTAMP()", [$tid]),
            'cancel_30' => (int) val("SELECT COUNT(*) FROM bookings WHERE tenant_id=? AND status='cancelled' AND start_at>=DATE_SUB(UTC_TIMESTAMP(), INTERVAL 30 DAY)", [$tid]),
            'noshow_30' => (int) val("SELECT COUNT(*) FROM bookings WHERE tenant_id=? AND status='no_show' AND start_at>=DATE_SUB(UTC_TIMESTAMP(), INTERVAL 30 DAY)", [$tid]),
            'repeat' => (int) val('SELECT COUNT(*) FROM (SELECT customer_id FROM bookings WHERE tenant_id=? AND deleted_at IS NULL GROUP BY customer_id HAVING COUNT(*)>1) x', [$tid]),
            'customers' => (int) val('SELECT COUNT(*) FROM customers WHERE tenant_id=? AND deleted_at IS NULL', [$tid]),
        ];
        $popular = rows("SELECT i.name, COUNT(*) n, SUM(i.price) revenue FROM booking_items i JOIN bookings b ON b.id=i.booking_id WHERE b.tenant_id=? AND b.start_at>=DATE_SUB(UTC_TIMESTAMP(), INTERVAL 90 DAY) AND b.status NOT IN ($nbIn) GROUP BY i.name ORDER BY n DESC LIMIT 5", [$tid]);
        $staffToday = rows("SELECT s.id, s.name, s.color, (SELECT COUNT(*) FROM bookings b WHERE b.staff_id=s.id AND b.start_at>=? AND b.start_at<? AND b.status NOT IN ($nbIn)) n,
                            (SELECT GROUP_CONCAT(CONCAT(TIME_FORMAT(start_time,'%H:%i'),'-',TIME_FORMAT(end_time,'%H:%i')) ORDER BY start_time SEPARATOR ', ') FROM staff_schedules WHERE staff_id=s.id AND weekday=?) shift,
                            (SELECT COUNT(*) FROM time_blocks tb WHERE tb.staff_id=s.id AND tb.start_at<? AND tb.end_at>?) on_leave
                            FROM staff s WHERE s.tenant_id=? AND s.is_active=1 AND s.deleted_at IS NULL ORDER BY s.display_order, s.name",
            [$dayStart, $dayEnd, (int) (new DateTime('now', $tz))->format('w'), $dayEnd, $dayStart, $tid]);

        $photo = [];
        if (is_industry('photography')) {
            $photo['upcoming'] = rows("SELECT b.*, c.name customer_name, s.name staff_name FROM bookings b JOIN customers c ON c.id=b.customer_id LEFT JOIN staff s ON s.id=b.staff_id
                                       WHERE b.tenant_id=? AND b.deleted_at IS NULL AND b.start_at>=UTC_TIMESTAMP() AND b.status NOT IN ($nbIn) $ownSql ORDER BY b.start_at LIMIT 8", [$tid]);
            $photo['pipeline'] = [];
            foreach (tcfg('enquiry_statuses', []) as $k => $label) $photo['pipeline'][$label] = (int) val('SELECT COUNT(*) FROM enquiries WHERE tenant_id=? AND status=?', [$tid, $k]);
            $photo['quotes_waiting'] = (int) val('SELECT COUNT(*) FROM quotations WHERE tenant_id=? AND status="sent"', [$tid]);
            $photo['awaiting_deposit'] = (int) val('SELECT COUNT(*) FROM bookings WHERE tenant_id=? AND status="awaiting_deposit" AND deleted_at IS NULL', [$tid]);
            $photo['tentative'] = rows('SELECT e.*, c.name customer_name FROM enquiries e LEFT JOIN customers c ON c.id=e.customer_id WHERE e.tenant_id=? AND e.hold_expires_at>UTC_TIMESTAMP() ORDER BY e.event_date LIMIT 5', [$tid]);
            $photo['deliverables'] = rows('SELECT d.*, b.reference, c.name customer_name FROM deliverables d JOIN bookings b ON b.id=d.booking_id JOIN customers c ON c.id=b.customer_id WHERE d.tenant_id=? AND d.status<>"delivered" ORDER BY d.due_date IS NULL, d.due_date LIMIT 8', [$tid]);
            $photo['editing'] = (int) val("SELECT COUNT(*) FROM bookings WHERE tenant_id=? AND status IN ('editing','customer_selection','final_production') AND deleted_at IS NULL", [$tid]);
            $photo['by_package'] = rows("SELECT i.name, COALESCE(SUM(b.amount_paid),0) revenue FROM booking_items i JOIN bookings b ON b.id=i.booking_id WHERE b.tenant_id=? AND b.status NOT IN ($nbIn) GROUP BY i.name ORDER BY revenue DESC LIMIT 5", [$tid]);
            $photo['by_photographer'] = rows("SELECT s.name, COALESCE(SUM(b.amount_paid),0) revenue FROM bookings b JOIN staff s ON s.id=b.staff_id WHERE b.tenant_id=? AND b.status NOT IN ($nbIn) GROUP BY s.name ORDER BY revenue DESC LIMIT 5", [$tid]);
        }
        $onboarding = jdec($t['onboarding']);
        render('app/dashboard', ['title' => 'Dashboard', 'today' => $today, 'stats' => $stats, 'popular' => $popular, 'staffToday' => $staffToday, 'photo' => $photo, 'onboarding' => $onboarding]);
    }

    public function setup(): void
    {
        $t = require_tenant('settings');
        $ob = jdec($t['onboarding']) + ['step' => 'profile', 'done' => []];
        $step = (string) input('step', $ob['step'] === 'done' ? 'profile' : $ob['step']);
        if (!isset(self::WIZARD[$step])) $step = 'profile';
        $keys = array_keys(self::WIZARD);
        $next = $keys[array_search($step, $keys) + 1] ?? null;

        if (method() === 'POST') {
            require_writable();
            $tid = (int) $t['id'];
            try {
                switch ($step) {
                    case 'profile':
                        update('tenants', ['name' => input('name') ?: $t['name'], 'phone' => normalize_phone((string) input('phone')) ?: null, 'whatsapp' => normalize_phone((string) input('whatsapp')) ?: null,
                            'email' => input('email') ?: null, 'address' => input('address'), 'city' => input('city'), 'timezone' => in_array(input('timezone'), timezone_identifiers_list(), true) ? input('timezone') : $t['timezone'],
                            'currency' => strtoupper(substr((string) input('currency', 'LKR'), 0, 3))], 'id=?', [$tid]);
                        update('business_profiles', ['tagline' => input('tagline'), 'about' => input('about')], 'tenant_id=?', [$tid]);
                        break;
                    case 'services':
                        if (input('svc_name')) {
                            EntitlementService::enforce('max_services');
                            insert('services', ['tenant_id' => $tid, 'name' => input('svc_name'), 'duration_min' => max(5, (int) input('svc_duration', 30)), 'price' => input_dec('svc_price'), 'kind' => input('svc_kind') === 'package' ? 'package' : 'service']);
                            flash('success', 'Service added.');
                            redirect('/app/setup?step=services');
                        }
                        break;
                    case 'staff':
                        if (input('staff_name')) {
                            EntitlementService::enforce('max_staff');
                            $sid = insert('staff', ['tenant_id' => $tid, 'name' => input('staff_name'), 'role_title' => input('staff_role'), 'phone' => normalize_phone((string) input('staff_phone')) ?: null]);
                            foreach (rows('SELECT id FROM services WHERE tenant_id=? AND deleted_at IS NULL', [$tid]) as $s) insert('staff_services', ['staff_id' => $sid, 'service_id' => $s['id'], 'tenant_id' => $tid]);
                            flash('success', 'Staff member added. They can perform all services – adjust in Staff.');
                            redirect('/app/setup?step=staff');
                        }
                        break;
                    case 'availability':
                        CatalogController::saveBusinessHours($tid);
                        break;
                    case 'payments':
                        $cfg = $t['cfg'];
                        $cfg['booking']['require_deposit_online'] = (bool) checkbox('require_deposit_online');
                        $cfg['booking']['deposit_hold_minutes'] = max(10, (int) input('deposit_hold_minutes', 60));
                        $cfg['booking']['payment_instructions'] = (string) input('payment_instructions');
                        save_tenant_config($cfg);
                        break;
                    case 'branding':
                        $logo = MediaService::upload($_FILES['logo'] ?? [], $tid, 'logo', $tid, true, true);
                        if ($logo) update('tenants', ['logo_media_id' => $logo], 'id=?', [$tid]);
                        $cover = MediaService::upload($_FILES['cover'] ?? [], $tid, 'cover', $tid, true, true);
                        $data = ['primary_color' => preg_match('/^#[0-9a-f]{6}$/i', (string) input('primary_color')) ? input('primary_color') : '#0b3b7a',
                            'accent_color' => preg_match('/^#[0-9a-f]{6}$/i', (string) input('accent_color')) ? input('accent_color') : '#22b14c'];
                        if ($cover) $data['cover_media_id'] = $cover;
                        update('business_profiles', $data, 'tenant_id=?', [$tid]);
                        break;
                    case 'publish':
                        update('business_profiles', ['status' => 'published', 'published_at' => now_utc()], 'tenant_id=?', [$tid]);
                        $ob['done'][] = 'publish';
                        $ob['step'] = 'done';
                        update('tenants', ['onboarding' => jenc($ob)], 'id=?', [$tid]);
                        audit('profile.published', 'business_profile', $tid);
                        flash('success', '🎉 Your booking page is live! Share your link with customers.');
                        redirect('/app/share');
                }
            } catch (DomainException $e) { flash('error', $e->getMessage()); redirect('/app/setup?step=' . $step); }
            $ob['done'] = array_values(array_unique(array_merge($ob['done'], [$step])));
            $ob['step'] = $next ?? 'done';
            update('tenants', ['onboarding' => jenc($ob)], 'id=?', [$tid]);
            redirect('/app/setup?step=' . ($next ?? 'publish'));
        }
        $tid = (int) $t['id'];
        render('app/setup', ['title' => 'Setup wizard', 'step' => $step, 'ob' => $ob, 'next' => $next,
            'services' => rows('SELECT * FROM services WHERE tenant_id=? AND deleted_at IS NULL ORDER BY display_order', [$tid]),
            'staff' => rows('SELECT * FROM staff WHERE tenant_id=? AND deleted_at IS NULL', [$tid]),
            'hours' => rows('SELECT * FROM business_hours WHERE tenant_id=? ORDER BY weekday, open_time', [$tid]),
            'profile' => PageService::profile($tid)]);
    }
}
