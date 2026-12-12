<?php
/**
 * Channel-independent notification engine (spec 8). Every attempt is logged in notification_logs with an
 * idempotency key so the same event/channel/recipient is never sent twice. Provider adapters are configured by
 * the Super Admin (Integrations): email (log | mail | smtp), SMS (log | dialog | notifylk | twilio | http), WhatsApp (log | ecodes | cloud_api).
 */
class NotificationService
{
    public const EVENTS = [
        'booking_received' => 'New booking / enquiry received',
        'booking_confirmed' => 'Booking confirmed',
        'reminder' => 'Appointment reminder',
        'booking_rescheduled' => 'Booking rescheduled',
        'booking_cancelled' => 'Booking cancelled',
        'payment_received' => 'Payment received',
        'payment_due' => 'Payment due',
        'job_completed' => 'Job completed / delivered',
        'review_request' => 'Review request',
        'enquiry_received' => 'Contact enquiry received',
        'quotation_sent' => 'Quotation sent',
    ];
    public const VARIABLES = ['business_name', 'customer_name', 'booking_reference', 'service_name', 'package_name', 'booking_date', 'booking_time',
        'staff_name', 'venue', 'amount_due', 'amount_paid', 'total', 'payment_link', 'manage_booking_url', 'review_link', 'business_phone',
        'quotation_link', 'quotation_total', 'enquiry_subject', 'message', 'booking_status', 'amount_paid_now'];
    public const CHANNELS = ['email' => 'Email', 'sms' => 'SMS', 'whatsapp' => 'WhatsApp'];

    // ---------------------------------------------------------------- triggers
    public static function bookingEvent(string $event, array $tenant, array $booking, string $keySuffix = '', array $extra = []): void
    {
        try {
            $vars = self::bookingVars($tenant, $booking) + $extra;
            $customer = row('SELECT * FROM customers WHERE id=?', [$booking['customer_id']]);
            self::dispatch($event, $tenant, $vars, $customer, (int) $booking['id'], $event . ':' . $booking['id'] . $keySuffix);
        } catch (Throwable $e) { app_log("notify $event failed: " . $e->getMessage()); }
    }

    public static function bookingVars(array $tenant, array $b): array
    {
        $tz = $tenant['timezone'];
        $due = max(0, (float) $b['total'] - (float) $b['amount_paid']);
        return [
            'business_name' => $tenant['name'], 'business_phone' => $tenant['phone'] ?? '',
            'customer_name' => $b['customer_name'] ?? '', 'booking_reference' => $b['reference'],
            'service_name' => $b['services'] ?? '', 'package_name' => $b['services'] ?? '',
            'booking_date' => local($b['start_at'], 'D, j M Y', $tz), 'booking_time' => local($b['start_at'], 'g:i A', $tz),
            'staff_name' => $b['staff_name'] ?? '', 'venue' => $b['venue'] ?? '',
            'amount_due' => money($due, $b['currency']), 'amount_paid' => money($b['amount_paid'], $b['currency']), 'total' => money($b['total'], $b['currency']),
            'payment_link' => url('/booking/' . $b['manage_token']), 'manage_booking_url' => url('/booking/' . $b['manage_token']),
            'booking_status' => BookingService::statusDef($tenant, $b['status'])['label'] ?? $b['status'],
        ];
    }

    /**
     * Fan out an event to recipients/channels configured by the tenant.
     * @param array|null $customer customer row (for consent & addresses)
     */
    public static function dispatch(string $event, array $tenant, array $vars, ?array $customer, ?int $bookingId, string $baseKey, ?string $scheduleAt = null): void
    {
        if (!module_on('notifications', $tenant) && !in_array($event, ['booking_received', 'enquiry_received'], true)) return;
        $cfg = tcfg('notifications.events.' . $event, [], $tenant);
        foreach (['customer', 'business'] as $recipientType) {
            $channels = (array) ($cfg[$recipientType] ?? []);
            $sentOne = false;
            foreach ($channels as $channel) {
                if (!isset(self::CHANNELS[$channel])) continue;
                if ($recipientType === 'customer') {
                    if (!$customer) continue;
                    $to = $channel === 'email' ? $customer['email'] : $customer['phone'];
                } else {
                    $to = $channel === 'email' ? ($tenant['email'] ?? '') : ($channel === 'whatsapp' ? ($tenant['whatsapp'] ?: $tenant['phone']) : $tenant['phone']);
                }
                $key = "$baseKey:$channel:$recipientType";
                $skip = null;
                if (!$to) $skip = 'No ' . ($channel === 'email' ? 'email address' : 'phone number');
                elseif ($recipientType === 'customer' && $channel !== 'email' && !self::hasConsent((int) $tenant['id'], (int) $customer['id'], 'transactional')) $skip = 'No messaging consent';
                elseif ($channel !== 'email' && !EntitlementService::feature($channel, $tenant)) $skip = ucfirst($channel) . ' not included in plan';
                elseif (!EntitlementService::allows($tenant, $channel . '_quota')) $skip = 'Monthly ' . $channel . ' quota reached';
                $tpl = self::template((int) $tenant['id'], $event, $channel, $recipientType);
                if (!$tpl && !$skip) $skip = 'No active template';
                $subject = $tpl ? self::render($tpl['subject'] ?? '', $vars) : self::EVENTS[$event];
                $body = $tpl ? self::render($tpl['body'], $vars) : '';
                $when = $scheduleAt ?? self::respectQuietHours($tenant, $event);
                $id = self::log((int) $tenant['id'], $bookingId, $event, $channel, $recipientType, (string) ($to ?: '-'), $subject, $body, $key, $when, $skip);
                if ($id && !$skip) {
                    $sentOne = true;
                    if (strtotime($when . ' UTC') <= time()) self::deliver($id);
                }
            }
            // Fallback: if no customer channel could be used and SMS fallback is enabled
            if ($recipientType === 'customer' && !$sentOne && $channels && tcfg('notifications.fallback_to_sms', false, $tenant) && !in_array('sms', $channels, true)
                && $customer && $customer['phone'] && self::hasConsent((int) $tenant['id'], (int) $customer['id'], 'transactional') && EntitlementService::feature('sms', $tenant)) {
                $tpl = self::template((int) $tenant['id'], $event, 'sms', 'customer');
                if ($tpl) {
                    $id = self::log((int) $tenant['id'], $bookingId, $event, 'sms', 'customer', $customer['phone'], null, self::render($tpl['body'], $vars), "$baseKey:sms:fallback", $scheduleAt ?? now_utc(), null);
                    if ($id) self::deliver($id);
                }
            }
        }
    }

    public static function hasConsent(int $tenantId, int $customerId, string $purpose): bool
    {
        $g = val('SELECT granted FROM customer_consents WHERE tenant_id=? AND customer_id=? AND purpose=? ORDER BY id DESC LIMIT 1', [$tenantId, $customerId, $purpose]);
        return (int) $g === 1;
    }

    public static function template(int $tenantId, string $event, string $channel, string $recipient): ?array
    {
        $t = row('SELECT * FROM notification_templates WHERE tenant_id=? AND event=? AND channel=? AND recipient=?', [$tenantId, $event, $channel, $recipient]);
        if ($t) return $t['is_active'] ? $t : null;
        return row('SELECT * FROM notification_templates WHERE tenant_id IS NULL AND event=? AND channel=? AND recipient=? AND is_active=1', [$event, $channel, $recipient]);
    }

    public static function render(string $text, array $vars): string
    {
        return preg_replace_callback('/\{([a-z_]+)\}/', fn($m) => array_key_exists($m[1], $vars) ? (string) $vars[$m[1]] : $m[0], $text);
    }

    /** Returns list of unknown placeholders. */
    public static function invalidPlaceholders(string $text): array
    {
        preg_match_all('/\{([a-z_]+)\}/', $text, $m);
        return array_values(array_diff(array_unique($m[1]), self::VARIABLES));
    }

    private static function respectQuietHours(array $tenant, string $event): string
    {
        if (!in_array($event, ['reminder', 'review_request', 'payment_due'], true)) return now_utc();
        $q = tcfg('notifications.quiet_hours', null, $tenant);
        if (empty($q['start']) || empty($q['end'])) return now_utc();
        $tz = new DateTimeZone($tenant['timezone']);
        $now = new DateTime('now', $tz);
        $hm = $now->format('H:i');
        $inQuiet = $q['start'] > $q['end'] ? ($hm >= $q['start'] || $hm < $q['end']) : ($hm >= $q['start'] && $hm < $q['end']);
        if (!$inQuiet) return now_utc();
        $resume = new DateTime($now->format('Y-m-d') . ' ' . $q['end'], $tz);
        if ($resume <= $now) $resume->modify('+1 day');
        return gmdate('Y-m-d H:i:s', $resume->getTimestamp());
    }

    private static function log(?int $tenantId, ?int $bookingId, string $event, string $channel, string $rtype, string $to, ?string $subject, string $body, string $key, string $when, ?string $skip): ?int
    {
        $st = q('INSERT IGNORE INTO notification_logs (tenant_id, booking_id, event, channel, recipient_type, recipient, subject, body, status, error, idempotency_key, scheduled_at, next_attempt_at)
                 VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?)', [$tenantId, $bookingId, $event, $channel, $rtype, substr($to, 0, 190), $subject ? substr($subject, 0, 190) : null, $body,
            $skip ? 'skipped' : 'queued', $skip, substr($key, 0, 190), $when, $skip ? null : $when]);
        return $st->rowCount() ? (int) db()->lastInsertId() : null; // 0 rows = duplicate (idempotent)
    }

    // ---------------------------------------------------------------- delivery
    public static function deliver(int $logId): bool
    {
        $l = row('SELECT * FROM notification_logs WHERE id=?', [$logId]);
        if (!$l || !in_array($l['status'], ['queued', 'failed'], true)) return false;
        $driver = setting($l['channel'] . '_driver', 'log');
        try {
            $r = match ($l['channel']) {
                'email' => self::sendEmail($driver, $l['recipient'], (string) $l['subject'], (string) $l['body']),
                'sms' => self::sendSms($driver, $l['recipient'], (string) $l['body']),
                'whatsapp' => self::sendWhatsApp($driver, $l['recipient'], (string) $l['body']),
            };
            [$ok, $providerId, $err] = $r; $permanent = (bool) ($r[3] ?? false);
        } catch (Throwable $e) { $ok = false; $providerId = null; $err = $e->getMessage(); $permanent = false; }
        $attempts = (int) $l['attempts'] + 1;
        if ($ok) {
            update('notification_logs', ['status' => 'sent', 'provider' => $driver, 'provider_message_id' => $providerId, 'attempts' => $attempts, 'sent_at' => now_utc(), 'error' => null, 'next_attempt_at' => null], 'id=?', [$logId]);
        } else {
            $max = 5;
            if ($permanent) $attempts = max($attempts, $max); // retrying cannot help (bad credentials / invalid number)
            $next = $attempts < $max ? gmdate('Y-m-d H:i:s', time() + (int) (60 * pow(2, $attempts))) : null; // exponential backoff
            update('notification_logs', ['status' => 'failed', 'provider' => $driver, 'attempts' => $attempts, 'error' => substr((string) $err, 0, 500), 'next_attempt_at' => $next], 'id=?', [$logId]);
        }
        return (bool) $ok;
    }

    /** Process due/queued and retryable messages (cron). */
    public static function processQueue(int $limit = 100): int
    {
        $n = 0;
        foreach (rows('SELECT id FROM notification_logs WHERE status IN ("queued","failed") AND next_attempt_at IS NOT NULL AND next_attempt_at<=UTC_TIMESTAMP() AND attempts<5 ORDER BY id LIMIT ' . (int) $limit) as $r) {
            if (self::deliver((int) $r['id'])) $n++;
        }
        return $n;
    }

    /** Schedule reminders for upcoming bookings (cron, idempotent per booking/offset). */
    public static function scheduleReminders(): int
    {
        $n = 0;
        foreach (rows('SELECT * FROM tenants WHERE status IN ("trial","active") AND deleted_at IS NULL') as $tenant) {
            $tenant['cfg'] = jdec($tenant['config']);
            $hours = array_map('intval', (array) tcfg('notifications.reminder_hours', [24], $tenant));
            $nb = AvailabilityService::nonBlockingStatuses($tenant);
            $wf = workflow($tenant);
            $skip = array_merge($nb, [$wf['complete_status'] ?? 'completed']);
            $in = implode(',', array_fill(0, count($skip), '?'));
            foreach ($hours as $h) {
                if ($h <= 0) continue;
                // bookings starting within the next $h hours (but not already started), created more than $h hours before start
                $list = rows("SELECT b.id FROM bookings b WHERE b.tenant_id=? AND b.deleted_at IS NULL AND b.status NOT IN ($in)
                              AND b.start_at > UTC_TIMESTAMP() AND b.start_at <= DATE_ADD(UTC_TIMESTAMP(), INTERVAL ? HOUR)
                              AND b.created_at <= DATE_SUB(b.start_at, INTERVAL ? HOUR)", array_merge([$tenant['id']], $skip, [$h, $h]));
                foreach ($list as $r) {
                    $b = BookingService::get((int) $tenant['id'], (int) $r['id']);
                    self::bookingEvent('reminder', $tenant, $b, ':' . $h . 'h:' . md5($b['start_at']));
                    $n++;
                }
            }
            // payment due reminders: confirmed bookings in next 48h with balance
            $list = rows("SELECT b.id FROM bookings b WHERE b.tenant_id=? AND b.deleted_at IS NULL AND b.status NOT IN ($in) AND b.total>b.amount_paid
                          AND b.start_at > UTC_TIMESTAMP() AND b.start_at <= DATE_ADD(UTC_TIMESTAMP(), INTERVAL 48 HOUR)", array_merge([$tenant['id']], $skip));
            foreach ($list as $r) self::bookingEvent('payment_due', $tenant, BookingService::get((int) $tenant['id'], (int) $r['id']));
        }
        return $n;
    }

    /** Platform emails to business owners (welcome, trial ending, password reset). */
    public static function platformEmail(?string $to, string $subject, string $body, ?string $key = null, ?int $tenantId = null): void
    {
        if (!$to) return;
        $id = self::log($tenantId, null, 'platform', 'email', 'platform', $to, $subject, $body, $key ?? ('platform:' . token(8)), now_utc(), null);
        if ($id) self::deliver($id);
    }

    /** Super Admin integration test: returns [ok, error]. */
    public static function sendPlatformTest(string $channel, string $to): array
    {
        $id = self::log(null, null, 'test', $channel, 'platform', $to, 'MyTask test message', 'Test message from MyTask (' . gmdate('Y-m-d H:i') . ' UTC).', 'admintest:' . token(8), now_utc(), null);
        if (!$id) return [false, 'Could not queue the message'];
        $ok = self::deliver($id);
        return [$ok, $ok ? null : (val('SELECT error FROM notification_logs WHERE id=?', [$id]) ?: 'unknown error')];
    }

    public static function sendTest(array $tenant, string $channel, string $to): bool
    {
        $id = self::log((int) $tenant['id'], null, 'test', $channel, 'business', $to, 'MyTask test message', "This is a test message from {$tenant['name']} via MyTask.", 'test:' . token(8), now_utc(), null);
        return $id ? self::deliver($id) : false;
    }

    // ---------------------------------------------------------------- adapters
    private static function logDriver(string $channel, string $to, string $subject, string $body): array
    {
        @file_put_contents(BASE_PATH . '/storage/logs/messages.log', '[' . now_utc() . "] [$channel] to=$to subject=$subject\n$body\n---\n", FILE_APPEND);
        return [true, 'log-' . token(6), null];
    }

    private static function sendEmail(string $driver, string $to, string $subject, string $body): array
    {
        if (!valid_email($to)) return [false, null, 'Invalid email address'];
        $from = setting('mail_from_address', 'no-reply@' . (parse_url(base_url(), PHP_URL_HOST) ?: 'mytask.local'));
        $fromName = setting('mail_from_name', 'MyTask');
        if ($driver === 'mail') {
            $headers = "From: =?UTF-8?B?" . base64_encode($fromName) . "?= <$from>\r\nContent-Type: text/plain; charset=UTF-8\r\nMIME-Version: 1.0";
            $ok = @mail($to, '=?UTF-8?B?' . base64_encode($subject) . '?=', $body, $headers);
            return [$ok, null, $ok ? null : 'mail() failed'];
        }
        if ($driver === 'smtp') return self::smtp($to, $subject, $body, $from, $fromName);
        return self::logDriver('email', $to, $subject, $body);
    }

    /** Minimal SMTP client (STARTTLS/SSL + AUTH LOGIN). */
    private static function smtp(string $to, string $subject, string $body, string $from, string $fromName): array
    {
        $host = setting('smtp_host'); $port = (int) setting('smtp_port', 587); $user = setting('smtp_user'); $pass = setting('smtp_pass');
        $secure = setting('smtp_secure', 'tls');
        $remote = ($secure === 'ssl' ? 'ssl://' : '') . $host . ':' . $port;
        $fp = @stream_socket_client($remote, $errno, $errstr, 15);
        if (!$fp) return [false, null, "SMTP connect failed: $errstr"];
        stream_set_timeout($fp, 15);
        $read = function () use ($fp) { $data = ''; while ($line = fgets($fp, 515)) { $data .= $line; if (isset($line[3]) && $line[3] === ' ') break; } return $data; };
        $cmd = function (string $c, array $expect) use ($fp, $read) { fwrite($fp, $c . "\r\n"); $r = $read(); if (!in_array((int) substr($r, 0, 3), $expect, true)) throw new RuntimeException('SMTP: ' . trim($r)); return $r; };
        try {
            $read();
            $ehlo = 'EHLO ' . (parse_url(base_url(), PHP_URL_HOST) ?: 'localhost');
            $cmd($ehlo, [250]);
            if ($secure === 'tls') { $cmd('STARTTLS', [220]); stream_socket_enable_crypto($fp, true, STREAM_CRYPTO_METHOD_TLS_CLIENT); $cmd($ehlo, [250]); }
            if ($user) { $cmd('AUTH LOGIN', [334]); $cmd(base64_encode($user), [334]); $cmd(base64_encode((string) $pass), [235]); }
            $cmd("MAIL FROM:<$from>", [250]);
            $cmd("RCPT TO:<$to>", [250, 251]);
            $cmd('DATA', [354]);
            $msgId = '<' . token(12) . '@' . (parse_url(base_url(), PHP_URL_HOST) ?: 'mytask') . '>';
            $data = "From: =?UTF-8?B?" . base64_encode($fromName) . "?= <$from>\r\nTo: <$to>\r\nSubject: =?UTF-8?B?" . base64_encode($subject) . "?=\r\n"
                . "Message-ID: $msgId\r\nDate: " . date('r') . "\r\nMIME-Version: 1.0\r\nContent-Type: text/plain; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\n\r\n"
                . chunk_split(base64_encode($body)) . "\r\n.";
            $cmd($data, [250]);
            $cmd('QUIT', [221]);
            fclose($fp);
            return [true, $msgId, null];
        } catch (Throwable $e) { @fclose($fp); return [false, null, $e->getMessage()]; }
    }

    private static function http(string $method, string $url, $payload = null, array $headers = [], ?string $basicAuth = null): array
    {
        $ch = curl_init($url);
        curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 20, CURLOPT_CUSTOMREQUEST => $method, CURLOPT_HTTPHEADER => $headers]);
        if ($payload !== null) curl_setopt($ch, CURLOPT_POSTFIELDS, $payload);
        if ($basicAuth) curl_setopt($ch, CURLOPT_USERPWD, $basicAuth);
        $res = curl_exec($ch);
        $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $err = curl_error($ch);
        curl_close($ch);
        return [$code, (string) $res, $err];
    }

    private static function sendSms(string $driver, string $to, string $body): array
    {
        $to = normalize_phone($to);
        if (strlen($to) < 8) return [false, null, 'Invalid phone number'];
        switch ($driver) {
            case 'dialog': // Dialog eSMS (Sri Lanka) – 3rd party SMS API v1.7
                return MessagingProviders::dialogSend($to, $body);
            case 'notifylk': // Notify.lk (Sri Lanka)
                [$code, $res, $err] = self::http('GET', 'https://app.notify.lk/api/v1/send?' . http_build_query([
                    'user_id' => setting('sms_user_id'), 'api_key' => setting('sms_api_key'), 'sender_id' => setting('sms_sender_id', 'NotifyDEMO'),
                    'to' => ltrim($to, '+'), 'message' => $body]));
                $j = json_decode($res, true);
                return [($j['status'] ?? '') === 'success', null, ($j['status'] ?? '') === 'success' ? null : ($err ?: $res)];
            case 'twilio':
                $sid = setting('sms_user_id');
                [$code, $res, $err] = self::http('POST', "https://api.twilio.com/2010-04-01/Accounts/$sid/Messages.json",
                    http_build_query(['To' => $to, 'From' => setting('sms_sender_id'), 'Body' => $body]), [], $sid . ':' . setting('sms_api_key'));
                $j = json_decode($res, true);
                return [$code >= 200 && $code < 300, $j['sid'] ?? null, $code < 300 ? null : ($j['message'] ?? $err ?: $res)];
            case 'http': // generic JSON webhook provider
                [$code, $res, $err] = self::http('POST', (string) setting('sms_http_url'), jenc(['to' => $to, 'message' => $body, 'sender' => setting('sms_sender_id')]),
                    ['Content-Type: application/json', 'Authorization: Bearer ' . setting('sms_api_key')]);
                return [$code >= 200 && $code < 300, null, $code < 300 ? null : ($err ?: substr($res, 0, 300))];
            default:
                return self::logDriver('sms', $to, '', $body);
        }
    }

    private static function sendWhatsApp(string $driver, string $to, string $body): array
    {
        if ($driver === 'ecodes') return MessagingProviders::ecodesSend($to, $body); // ECODES WA API
        $to = normalize_phone($to);
        if ($driver === 'cloud_api') { // Official WhatsApp Business Platform (Cloud API)
            $phoneId = setting('wa_phone_number_id');
            $payload = ['messaging_product' => 'whatsapp', 'to' => ltrim($to, '+'), 'type' => 'text', 'text' => ['body' => $body]];
            // Outside the 24h customer-service window an approved template is required; configure wa_default_template to use one.
            if ($tplName = setting('wa_default_template')) {
                $payload = ['messaging_product' => 'whatsapp', 'to' => ltrim($to, '+'), 'type' => 'template',
                    'template' => ['name' => $tplName, 'language' => ['code' => setting('wa_template_lang', 'en')],
                        'components' => [['type' => 'body', 'parameters' => [['type' => 'text', 'text' => mb_substr($body, 0, 1000)]]]]]];
            }
            [$code, $res, $err] = self::http('POST', "https://graph.facebook.com/v19.0/$phoneId/messages", jenc($payload),
                ['Content-Type: application/json', 'Authorization: Bearer ' . setting('wa_access_token')]);
            $j = json_decode($res, true);
            return [$code >= 200 && $code < 300, $j['messages'][0]['id'] ?? null, $code < 300 ? null : ($j['error']['message'] ?? $err ?: $res)];
        }
        return self::logDriver('whatsapp', $to, '', $body);
    }

    /** Provider webhook: delivery status updates. */
    public static function handleWebhook(string $provider, string $payload): void
    {
        insert('webhook_events', ['provider' => substr($provider, 0, 40), 'payload' => $payload]);
        $j = json_decode($payload, true);
        if ($provider === 'whatsapp' && $j) {
            foreach ($j['entry'] ?? [] as $entry) foreach ($entry['changes'] ?? [] as $ch) foreach ($ch['value']['statuses'] ?? [] as $st) {
                $map = ['delivered' => 'delivered', 'read' => 'delivered', 'failed' => 'failed', 'sent' => 'sent'];
                if (isset($map[$st['status']])) q('UPDATE notification_logs SET status=? WHERE provider_message_id=?', [$map[$st['status']], $st['id']]);
            }
        }
    }
}
