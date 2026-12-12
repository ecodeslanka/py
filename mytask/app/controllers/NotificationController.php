<?php
class NotificationController
{
    public function index(): void
    {
        $t = require_tenant('notifications.view');
        if (method() === 'POST') {
            authorize('notifications.edit');
            require_writable();
            $cfg = $t['cfg'];
            $events = [];
            foreach (array_keys(NotificationService::EVENTS) as $ev) foreach (['customer', 'business'] as $r) {
                $events[$ev][$r] = array_values(array_intersect(array_keys(NotificationService::CHANNELS), array_keys((array) ($_POST['ev'][$ev][$r] ?? []))));
            }
            $hours = array_values(array_unique(array_filter(array_map('intval', explode(',', (string) input('reminder_hours'))), fn($h) => $h > 0 && $h <= 168)));
            $cfg['notifications'] = array_merge($cfg['notifications'] ?? [], ['events' => $events, 'reminder_hours' => $hours ?: [24],
                'quiet_hours' => input('quiet_start') && input('quiet_end') ? ['start' => input('quiet_start'), 'end' => input('quiet_end')] : null,
                'fallback_to_sms' => (bool) checkbox('fallback_to_sms')]);
            save_tenant_config($cfg);
            audit('notifications.settings', 'tenant', (int) $t['id']);
            flash('success', 'Notification settings saved.');
            redirect('/app/notifications');
        }
        $usage = [];
        foreach (['email', 'sms', 'whatsapp'] as $c) $usage[$c] = [EntitlementService::usage($t, $c . '_quota'), EntitlementService::limit($t, $c . '_quota'), $c === 'email' || EntitlementService::feature($c)];
        render('app/notifications/index', ['title' => 'Notifications', 'n' => tcfg('notifications', []), 'usage' => $usage]);
    }

    public function templates(): void
    {
        $t = require_tenant('notifications.view');
        $tid = (int) $t['id'];
        $event = array_key_exists((string) input('event'), NotificationService::EVENTS) ? input('event') : 'booking_confirmed';
        if (method() === 'POST') {
            authorize('notifications.edit');
            require_writable();
            $channel = isset(NotificationService::CHANNELS[input('channel')]) ? input('channel') : 'email';
            $recipient = input('recipient') === 'business' ? 'business' : 'customer';
            if (input('reset')) {
                q('DELETE FROM notification_templates WHERE tenant_id=? AND event=? AND channel=? AND recipient=?', [$tid, $event, $channel, $recipient]);
                flash('success', 'Template reset to the platform default.');
                redirect('/app/notifications/templates?event=' . $event);
            }
            $body = (string) input('body');
            if ($bad = NotificationService::invalidPlaceholders($body . ' ' . input('subject'))) { flash('error', 'Unknown placeholders: {' . implode('}, {', $bad) . '}'); redirect('/app/notifications/templates?event=' . $event); }
            if (trim($body) === '') { flash('error', 'Message body is required.'); redirect('/app/notifications/templates?event=' . $event); }
            $data = ['subject' => mb_substr((string) input('subject'), 0, 190) ?: null, 'body' => $body, 'is_active' => checkbox('is_active'), 'category' => 'transactional'];
            if ($id = val('SELECT id FROM notification_templates WHERE tenant_id=? AND event=? AND channel=? AND recipient=?', [$tid, $event, $channel, $recipient])) update('notification_templates', $data, 'id=?', [$id]);
            else insert('notification_templates', $data + ['tenant_id' => $tid, 'event' => $event, 'channel' => $channel, 'recipient' => $recipient]);
            audit('notification_template.saved', 'notification_template', null, compact('event', 'channel', 'recipient'));
            flash('success', 'Template saved.');
            redirect('/app/notifications/templates?event=' . $event);
        }
        $list = [];
        foreach (['customer', 'business'] as $r) foreach (array_keys(NotificationService::CHANNELS) as $c) {
            $own = row('SELECT * FROM notification_templates WHERE tenant_id=? AND event=? AND channel=? AND recipient=?', [$tid, $event, $c, $r]);
            $def = row('SELECT * FROM notification_templates WHERE tenant_id IS NULL AND event=? AND channel=? AND recipient=?', [$event, $c, $r]);
            if ($own || $def) $list[] = ['recipient' => $r, 'channel' => $c, 'tpl' => $own ?: $def, 'custom' => (bool) $own];
        }
        // sample preview vars
        $sample = ['business_name' => $t['name'], 'customer_name' => 'Nimali Perera', 'booking_reference' => 'MT-ABC123', 'service_name' => 'Haircut & Blow-dry', 'package_name' => 'Gold Wedding Package',
            'booking_date' => nice_date(now_utc()), 'booking_time' => '10:30 AM', 'staff_name' => 'Kasun', 'venue' => 'Cinnamon Grand, Colombo', 'amount_due' => money(5000), 'amount_paid' => money(2000),
            'total' => money(7000), 'payment_link' => url('/booking/sample'), 'manage_booking_url' => url('/booking/sample'), 'review_link' => url('/review/sample'), 'business_phone' => $t['phone'],
            'quotation_link' => url('/quote/sample'), 'quotation_total' => money(150000), 'enquiry_subject' => 'Wedding enquiry', 'message' => 'Hello!', 'booking_status' => 'Confirmed', 'amount_paid_now' => money(2000)];
        render('app/notifications/templates', ['title' => 'Message templates', 'event' => $event, 'list' => $list, 'sample' => $sample]);
    }

    public function logs(): void
    {
        $t = require_tenant('notifications.view');
        $sql = 'SELECT l.*, b.reference FROM notification_logs l LEFT JOIN bookings b ON b.id=l.booking_id WHERE l.tenant_id=?';
        $p = [$t['id']];
        foreach (['status', 'channel', 'event'] as $f) if (input($f)) { $sql .= " AND l.$f=?"; $p[] = input($f); }
        $sql .= ' ORDER BY l.id DESC';
        render('app/notifications/logs', ['title' => 'Delivery log', 'page' => paginate($sql, $p, 50)]);
    }

    public function test(): void
    {
        $t = require_tenant('notifications.edit');
        if (!rate_limit('notif-test:' . $t['id'], 10, 3600)) { flash('error', 'Too many test messages. Try again later.'); back(); }
        $channel = isset(NotificationService::CHANNELS[input('channel')]) ? input('channel') : 'email';
        $to = $channel === 'email' ? (string) input('to') : normalize_phone((string) input('to'));
        $ok = $to && NotificationService::sendTest($t, $channel, $to);
        flash($ok ? 'success' : 'error', $ok ? 'Test message sent. Check the delivery log.' : 'Test message failed. Check the delivery log for the error.');
        redirect('/app/notifications/logs');
    }
}
