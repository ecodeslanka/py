<?php
/**
 * BookingService: create, confirm, reschedule, cancel bookings safely; record payments.
 * Double-booking prevention (spec 16.1): every create/reschedule runs in a DB transaction that locks the tenant row
 * (SELECT ... FOR UPDATE), re-validates availability for the exact time, then inserts. Concurrent requests for the
 * same tenant are serialised, so two customers cannot both confirm the same slot.
 */
class BookingService
{
    public static function statusDef(array $tenant, string $key): ?array
    {
        foreach (workflow($tenant)['statuses'] ?? [] as $s) if ($s['key'] === $key) return $s;
        return null;
    }

    public static function allowedTransitions(array $tenant, string $from): array
    {
        return (array) (workflow($tenant)['transitions'][$from] ?? []);
    }

    /** Find an existing customer of this tenant by phone/email or create one. */
    public static function findOrCreateCustomer(int $tenantId, array $c): int
    {
        $phone = normalize_phone($c['phone'] ?? '');
        $email = strtolower(trim($c['email'] ?? ''));
        $existing = null;
        if ($phone) $existing = row('SELECT * FROM customers WHERE tenant_id=? AND phone=? AND deleted_at IS NULL LIMIT 1', [$tenantId, $phone]);
        if (!$existing && $email) $existing = row('SELECT * FROM customers WHERE tenant_id=? AND email=? AND deleted_at IS NULL LIMIT 1', [$tenantId, $email]);
        if ($existing) {
            $upd = [];
            if (!$existing['email'] && $email) $upd['email'] = $email;
            if (!$existing['phone'] && $phone) $upd['phone'] = $phone;
            if (!empty($c['preferred_contact'])) $upd['preferred_contact'] = $c['preferred_contact'];
            if ($upd) update('customers', $upd, 'id=?', [$existing['id']]);
            return (int) $existing['id'];
        }
        $t = ['id' => $tenantId];
        if (!EntitlementService::allows($t, 'max_customers')) throw new DomainException('This business cannot accept new customers right now (plan limit reached).');
        return insert('customers', ['tenant_id' => $tenantId, 'name' => $c['name'], 'phone' => $phone ?: null, 'email' => $email ?: null,
            'preferred_contact' => $c['preferred_contact'] ?? null, 'source' => $c['source'] ?? 'online']);
    }

    public static function recordConsent(int $tenantId, int $customerId, string $purpose, bool $granted, string $source): void
    {
        insert('customer_consents', ['tenant_id' => $tenantId, 'customer_id' => $customerId, 'purpose' => $purpose, 'channel' => 'any',
            'granted' => $granted ? 1 : 0, 'source' => $source, 'ip' => PHP_SAPI === 'cli' ? null : client_ip()]);
    }

    /**
     * Create a booking.
     * $d keys: customer_id | customer{name,phone,email}, service_ids[], staff_id (null=any), date (Y-m-d local), time (H:i local),
     *          booking_type, end_date, end_time, venue, event_type, guest_count, customer_notes, internal_notes, custom_values[],
     *          source, status (admin override), ignore_hours (admin), discount, promo_code, travel_fee, consent_transactional, consent_marketing,
     *          price_override, deposit_override, quotation_id, enquiry_id, team[]
     */
    public static function create(array $tenant, array $d, string $actorType = 'customer', ?int $actorId = null): array
    {
        $result = transaction(function () use ($tenant, $d, $actorType, $actorId) {
            $tid = (int) $tenant['id'];
            row('SELECT id FROM tenants WHERE id=? FOR UPDATE', [$tid]); // serialise bookings for this tenant

            if (!EntitlementService::allows($tenant, 'max_bookings_month')) throw new DomainException('This business has reached its monthly booking limit. Please contact them directly.');

            $services = AvailabilityService::loadServices($tenant, $d['service_ids'] ?? []);
            if (!$services && empty($d['quotation_id']) && empty($d['allow_no_service'])) throw new DomainException('Please choose at least one service.');
            if (count($services) > 1 && !tcfg('booking.allow_multi_service', false, $tenant) && $actorType === 'customer') throw new DomainException('Only one service can be booked per appointment.');

            $tz = new DateTimeZone($tenant['timezone']);
            $type = $d['booking_type'] ?? 'appointment';
            $totals = AvailabilityService::totals($services, !empty($d['duration_override']) ? (int) $d['duration_override'] : null);
            if (empty($d['date']) || empty($d['time'])) throw new DomainException('Please choose a date and time.');
            $start = new DateTime($d['date'] . ' ' . $d['time'], $tz);
            $startTs = $start->getTimestamp();
            $staffId = !empty($d['staff_id']) ? (int) $d['staff_id'] : null;
            $team = array_map('intval', $d['team'] ?? []);

            if (in_array($type, ['event', 'multi_day'], true)) {
                $endDate = $d['end_date'] ?: $d['date'];
                $endTime = $d['end_time'] ?: (clone $start)->modify('+' . $totals['duration'] . ' minutes')->format('H:i');
                $end = new DateTime($endDate . ' ' . $endTime, $tz);
                if ($end <= $start) throw new DomainException('End must be after the start.');
                $endTs = $end->getTimestamp();
                $buf = (int) tcfg('booking.travel_buffer_min', 0, $tenant) * 60;
                $bs = $startTs - $buf; $be = $endTs + $buf;
                $check = array_values(array_unique(array_filter(array_merge([$staffId], $team))));
                $conf = AvailabilityService::rangeConflicts($tenant, $check, gmdate('Y-m-d H:i:s', $bs), gmdate('Y-m-d H:i:s', $be));
                if ($conf) throw new DomainException('Not available: ' . implode('; ', $conf));
                $maxPerDay = (int) tcfg('booking.max_events_per_day', 0, $tenant);
                if ($maxPerDay > 0) {
                    $nb = AvailabilityService::nonBlockingStatuses($tenant);
                    $in = implode(',', array_fill(0, count($nb), '?'));
                    $cnt = (int) val("SELECT COUNT(*) FROM bookings WHERE tenant_id=? AND booking_type IN ('event','multi_day') AND deleted_at IS NULL AND status NOT IN ($in) AND start_at<? AND end_at>?",
                        array_merge([$tid], $nb, [gmdate('Y-m-d H:i:s', $endTs), gmdate('Y-m-d H:i:s', $startTs)]));
                    if ($cnt >= $maxPerDay) throw new DomainException('This date is fully booked for events. Please choose another date or send an enquiry.');
                }
                if (!$staffId && $actorType === 'customer') {
                    // assign an available photographer automatically when possible
                    foreach (AvailabilityService::eligibleStaff($tenant, $services) as $s) {
                        if (!AvailabilityService::rangeConflicts($tenant, [(int) $s['id']], gmdate('Y-m-d H:i:s', $bs), gmdate('Y-m-d H:i:s', $be))) { $staffId = (int) $s['id']; break; }
                    }
                }
            } else {
                $endTs = $startTs + $totals['duration'] * 60;
                $bs = $startTs - $totals['buffer_before'] * 60;
                $be = $endTs + $totals['buffer_after'] * 60;
                if ($actorType === 'customer') {
                    $lead = (int) tcfg('booking.lead_time_min', 0, $tenant) * 60;
                    if ($startTs < time() + $lead) throw new DomainException('This time is too soon to book online. Please pick a later time.');
                }
                $free = AvailabilityService::freeStaffAt($tenant, $services, $staffId, $startTs, null, !empty($d['ignore_hours']), !empty($d['duration_override']) ? (int) $d['duration_override'] : null);
                if (!$free) throw new DomainException('Sorry, that time was just taken or is unavailable. Please choose another time.');
                if (!$staffId && $free[0] !== 0) $staffId = self::leastBusy($tenant, $free, $d['date']);
            }

            $customerId = !empty($d['customer_id']) ? (int) $d['customer_id'] : self::findOrCreateCustomer($tid, ($d['customer'] ?? []) + ['source' => $d['source'] ?? 'online']);
            if (!val('SELECT id FROM customers WHERE id=? AND tenant_id=?', [$customerId, $tid])) throw new DomainException('Customer not found.');

            $price = PricingService::quote($tenant, $services, [
                'guests' => (int) ($d['guest_count'] ?? 0), 'hours' => ($endTs - $startTs) / 3600, 'promo_code' => $d['promo_code'] ?? null,
                'discount' => (float) ($d['discount'] ?? 0), 'travel_fee' => (float) ($d['travel_fee'] ?? 0),
            ]);
            if (isset($d['price_override']) && $d['price_override'] !== '' && $d['price_override'] !== null) {
                $price['total'] = (float) $d['price_override'];
                $price['deposit'] = isset($d['deposit_override']) ? (float) $d['deposit_override'] : $price['deposit'];
            }

            $wf = workflow($tenant);
            $status = $d['status'] ?? null;
            $hold = null;
            if (!$status || !self::statusDef($tenant, $status)) {
                $status = tcfg('booking.auto_confirm', false, $tenant) ? ($wf['auto_confirm_status'] ?? 'confirmed') : ($wf['initial'] ?? 'pending');
                if ($price['deposit'] > 0 && tcfg('booking.require_deposit_online', false, $tenant) && module_on('deposits', $tenant) && $actorType === 'customer') {
                    $status = $wf['deposit_status'] ?? 'awaiting_deposit';
                    $hold = gmdate('Y-m-d H:i:s', time() + (int) tcfg('booking.deposit_hold_minutes', 60, $tenant) * 60);
                }
            }

            $ref = null;
            for ($i = 0; $i < 5 && !$ref; $i++) { $c = short_ref('MT'); if (!val('SELECT id FROM bookings WHERE tenant_id=? AND reference=?', [$tid, $c])) $ref = $c; }
            $bookingId = insert('bookings', [
                'tenant_id' => $tid, 'uuid' => uuid4(), 'reference' => $ref, 'manage_token' => token(24), 'booking_type' => $type,
                'customer_id' => $customerId, 'branch_id' => $d['branch_id'] ?? null, 'staff_id' => $staffId, 'status' => $status,
                'start_at' => gmdate('Y-m-d H:i:s', $startTs), 'end_at' => gmdate('Y-m-d H:i:s', $endTs),
                'block_start' => gmdate('Y-m-d H:i:s', $bs), 'block_end' => gmdate('Y-m-d H:i:s', $be),
                'event_type' => $d['event_type'] ?? null, 'venue' => $d['venue'] ?? null, 'guest_count' => !empty($d['guest_count']) ? (int) $d['guest_count'] : null,
                'subtotal' => $price['subtotal'], 'discount' => $price['discount'], 'travel_fee' => $price['travel_fee'], 'tax' => $price['tax'],
                'total' => $price['total'], 'deposit_due' => $price['deposit'], 'currency' => $tenant['currency'],
                'customer_notes' => $d['customer_notes'] ?? null, 'internal_notes' => $d['internal_notes'] ?? null,
                'custom_values' => !empty($d['custom_values']) ? jenc($d['custom_values']) : null,
                'source' => $d['source'] ?? 'online', 'hold_expires_at' => $hold,
                'quotation_id' => $d['quotation_id'] ?? null, 'enquiry_id' => $d['enquiry_id'] ?? null,
                'created_by' => $actorType === 'user' ? $actorId : null,
                'checked_in_at' => ($d['booking_type'] ?? '') === 'walk_in' ? now_utc() : null,
            ]);
            $cursor = $startTs;
            foreach ($services as $s) {
                $dur = (int) $s['duration_min'];
                insert('booking_items', ['tenant_id' => $tid, 'booking_id' => $bookingId, 'service_id' => $s['id'], 'name' => $s['name'], 'duration_min' => $dur,
                    'price' => PricingService::linePrice($s, ['guests' => (int) ($d['guest_count'] ?? 0), 'hours' => ($endTs - $startTs) / 3600]),
                    'staff_id' => $staffId, 'resource_id' => $s['resource_id'] ?: null,
                    'start_at' => gmdate('Y-m-d H:i:s', $cursor), 'end_at' => gmdate('Y-m-d H:i:s', $cursor + $dur * 60)]);
                if ($type === 'appointment' || $type === 'walk_in') $cursor += $dur * 60;
            }
            if ($staffId && module_on('team', $tenant)) insert('booking_team', ['tenant_id' => $tid, 'booking_id' => $bookingId, 'staff_id' => $staffId, 'role' => 'lead']);
            foreach ($team as $mem) if ($mem && $mem !== $staffId) insert('booking_team', ['tenant_id' => $tid, 'booking_id' => $bookingId, 'staff_id' => $mem, 'role' => 'assistant']);

            insert('booking_status_history', ['tenant_id' => $tid, 'booking_id' => $bookingId, 'from_status' => null, 'to_status' => $status,
                'actor_type' => $actorType, 'actor_id' => $actorId, 'reason' => 'Booking created (' . ($d['source'] ?? 'online') . ')']);
            if (isset($d['consent_transactional'])) self::recordConsent($tid, $customerId, 'transactional', (bool) $d['consent_transactional'], 'booking:' . $ref);
            if (!empty($d['consent_marketing'])) self::recordConsent($tid, $customerId, 'marketing', true, 'booking:' . $ref);
            return $bookingId;
        });

        $booking = self::get((int) $tenant['id'], $result);
        NotificationService::bookingEvent('booking_received', $tenant, $booking);
        $def = self::statusDef($tenant, $booking['status']);
        if (!empty($def['notify'])) NotificationService::bookingEvent($def['notify'], $tenant, $booking);
        return $booking;
    }

    private static function leastBusy(array $tenant, array $staffIds, string $date): int
    {
        $tz = new DateTimeZone($tenant['timezone']);
        $ds = gmdate('Y-m-d H:i:s', (new DateTime($date, $tz))->getTimestamp());
        $de = gmdate('Y-m-d H:i:s', (new DateTime($date, $tz))->modify('+1 day')->getTimestamp());
        $best = $staffIds[0]; $min = PHP_INT_MAX;
        foreach ($staffIds as $sid) {
            $n = (int) val('SELECT COUNT(*) FROM bookings WHERE tenant_id=? AND staff_id=? AND start_at>=? AND start_at<? AND deleted_at IS NULL', [$tenant['id'], $sid, $ds, $de]);
            if ($n < $min) { $min = $n; $best = $sid; }
        }
        return (int) $best;
    }

    public static function get(int $tenantId, int $id): ?array
    {
        return row('SELECT b.*, c.name customer_name, c.phone customer_phone, c.email customer_email, s.name staff_name,
                    (SELECT GROUP_CONCAT(name SEPARATOR ", ") FROM booking_items WHERE booking_id=b.id) services
                    FROM bookings b JOIN customers c ON c.id=b.customer_id LEFT JOIN staff s ON s.id=b.staff_id
                    WHERE b.tenant_id=? AND b.id=? AND b.deleted_at IS NULL', [$tenantId, $id]);
    }

    /** Change status following workflow transitions; record history; run side effects. */
    public static function changeStatus(array $tenant, array $booking, string $to, string $actorType, ?int $actorId, ?string $reason = null, bool $force = false): array
    {
        if ($booking['status'] === $to) return $booking;
        if (!self::statusDef($tenant, $to)) throw new DomainException('Unknown status.');
        if (!$force && !in_array($to, self::allowedTransitions($tenant, $booking['status']), true)) {
            throw new DomainException('Cannot change from "' . $booking['status'] . '" to "' . $to . '".');
        }
        transaction(function () use ($tenant, $booking, $to, $actorType, $actorId, $reason) {
            $data = ['status' => $to];
            $wf = workflow($tenant);
            if ($to === 'checked_in') $data['checked_in_at'] = now_utc();
            if ($to === ($wf['complete_status'] ?? 'completed')) $data['completed_at'] = now_utc();
            if ($to === 'cancelled') $data['cancel_reason'] = $reason;
            if (in_array($to, ['confirmed'], true)) $data['hold_expires_at'] = null;
            update('bookings', $data, 'id=? AND tenant_id=?', [$booking['id'], $tenant['id']]);
            insert('booking_status_history', ['tenant_id' => $tenant['id'], 'booking_id' => $booking['id'], 'from_status' => $booking['status'],
                'to_status' => $to, 'actor_type' => $actorType, 'actor_id' => $actorId, 'reason' => $reason]);
        });
        $b = self::get((int) $tenant['id'], (int) $booking['id']);
        $def = self::statusDef($tenant, $to);
        if (!empty($def['notify'])) NotificationService::bookingEvent($def['notify'], $tenant, $b);
        if (!empty($def['review']) && module_on('reviews', $tenant) && tcfg('review.enabled', true, $tenant)) {
            ReviewService::scheduleInvite($tenant, $b);
        }
        return $b;
    }

    public static function reschedule(array $tenant, array $booking, string $date, string $time, ?int $staffId, string $actorType, ?int $actorId, bool $ignoreHours = false): array
    {
        transaction(function () use ($tenant, $booking, $date, $time, $staffId, $actorType, $actorId, $ignoreHours) {
            row('SELECT id FROM tenants WHERE id=? FOR UPDATE', [$tenant['id']]);
            $tz = new DateTimeZone($tenant['timezone']);
            $startTs = (new DateTime("$date $time", $tz))->getTimestamp();
            $items = rows('SELECT service_id FROM booking_items WHERE booking_id=?', [$booking['id']]);
            $services = AvailabilityService::loadServices($tenant, array_column($items, 'service_id'));
            $durationMin = (int) ((strtotime($booking['end_at'] . ' UTC') - strtotime($booking['start_at'] . ' UTC')) / 60);
            $t = AvailabilityService::totals($services, $durationMin);
            $staffId = $staffId ?: ($booking['staff_id'] ? (int) $booking['staff_id'] : null);
            if (in_array($booking['booking_type'], ['event', 'multi_day'], true)) {
                $endTs = $startTs + $durationMin * 60;
                $team = array_map('intval', array_column(rows('SELECT staff_id FROM booking_team WHERE booking_id=?', [$booking['id']]), 'staff_id'));
                $conf = AvailabilityService::rangeConflicts($tenant, array_unique(array_filter(array_merge([$staffId], $team))), gmdate('Y-m-d H:i:s', $startTs), gmdate('Y-m-d H:i:s', $endTs), (int) $booking['id']);
                if ($conf) throw new DomainException('Not available: ' . implode('; ', $conf));
                $bs = $startTs; $be = $endTs;
            } else {
                $free = AvailabilityService::freeStaffAt($tenant, $services, $staffId, $startTs, (int) $booking['id'], $ignoreHours, $durationMin);
                if (!$free) throw new DomainException('That time is not available.');
                if (!$staffId && $free[0] !== 0) $staffId = (int) $free[0];
                $endTs = $startTs + $t['duration'] * 60;
                $bs = $startTs - $t['buffer_before'] * 60; $be = $endTs + $t['buffer_after'] * 60;
            }
            update('bookings', ['start_at' => gmdate('Y-m-d H:i:s', $startTs), 'end_at' => gmdate('Y-m-d H:i:s', $endTs),
                'block_start' => gmdate('Y-m-d H:i:s', $bs), 'block_end' => gmdate('Y-m-d H:i:s', $be), 'staff_id' => $staffId], 'id=? AND tenant_id=?', [$booking['id'], $tenant['id']]);
            $offset = $startTs - strtotime($booking['start_at'] . ' UTC');
            q('UPDATE booking_items SET start_at=DATE_ADD(start_at, INTERVAL ? SECOND), end_at=DATE_ADD(end_at, INTERVAL ? SECOND), staff_id=? WHERE booking_id=?', [$offset, $offset, $staffId, $booking['id']]);
            // allow reminders to be sent again for the new time
            q('DELETE FROM notification_logs WHERE booking_id=? AND event="reminder" AND status="queued"', [$booking['id']]);
            q('UPDATE notification_logs SET idempotency_key=CONCAT(idempotency_key, ":old", id) WHERE booking_id=? AND event="reminder"', [$booking['id']]);
            insert('booking_status_history', ['tenant_id' => $tenant['id'], 'booking_id' => $booking['id'], 'from_status' => $booking['status'], 'to_status' => $booking['status'],
                'actor_type' => $actorType, 'actor_id' => $actorId, 'reason' => 'Rescheduled from ' . local($booking['start_at'], 'Y-m-d H:i', $tenant['timezone']) . " to $date $time"]);
        });
        $b = self::get((int) $tenant['id'], (int) $booking['id']);
        NotificationService::bookingEvent('booking_rescheduled', $tenant, $b, ':' . md5($b['start_at']));
        return $b;
    }

    public static function recordPayment(array $tenant, array $booking, float $amount, string $method, string $type, ?string $reference, ?int $userId, ?string $notes = null): int
    {
        if ($amount == 0.0) throw new DomainException('Enter an amount.');
        $pid = transaction(function () use ($tenant, $booking, $amount, $method, $type, $reference, $userId, $notes) {
            $tid = (int) $tenant['id'];
            $signed = $type === 'refund' ? -abs($amount) : abs($amount);
            $no = 'RC-' . str_pad((string) ((int) val('SELECT COUNT(*) FROM payments WHERE tenant_id=?', [$tid]) + 1), 5, '0', STR_PAD_LEFT);
            $pid = insert('payments', ['tenant_id' => $tid, 'booking_id' => $booking['id'], 'customer_id' => $booking['customer_id'], 'receipt_no' => $no,
                'type' => $type, 'method' => $method, 'amount' => $signed, 'currency' => $tenant['currency'], 'reference' => $reference, 'notes' => $notes,
                'received_at' => now_utc(), 'recorded_by' => $userId]);
            q('UPDATE bookings SET amount_paid=amount_paid+? WHERE id=? AND tenant_id=?', [$signed, $booking['id'], $tid]);
            return $pid;
        });
        $b = self::get((int) $tenant['id'], (int) $booking['id']);
        NotificationService::bookingEvent('payment_received', $tenant, $b, ':' . $pid, ['amount_paid_now' => money($amount, $tenant['currency'])]);
        // Deposit received -> confirm
        $wf = workflow($tenant);
        if ($b['status'] === ($wf['deposit_status'] ?? 'awaiting_deposit') && (float) $b['amount_paid'] + 0.001 >= (float) $b['deposit_due']) {
            self::changeStatus($tenant, $b, $wf['auto_confirm_status'] ?? 'confirmed', 'system', null, 'Deposit received', true);
        }
        audit('booking.payment', 'booking', (int) $booking['id'], ['amount' => $amount, 'method' => $method, 'type' => $type]);
        return $pid;
    }

    /** Release unpaid holds (cron). */
    public static function expireHolds(): int
    {
        $n = 0;
        foreach (rows('SELECT b.*, t.id tid FROM bookings b JOIN tenants t ON t.id=b.tenant_id WHERE b.hold_expires_at IS NOT NULL AND b.hold_expires_at < UTC_TIMESTAMP() AND b.deleted_at IS NULL') as $b) {
            $tenant = row('SELECT * FROM tenants WHERE id=?', [$b['tid']]);
            $tenant['cfg'] = jdec($tenant['config']);
            $wf = workflow($tenant);
            if ($b['status'] === ($wf['deposit_status'] ?? 'awaiting_deposit')) {
                try { self::changeStatus($tenant, $b, 'cancelled', 'system', null, 'Payment hold expired', true); $n++; } catch (Throwable $e) { app_log($e->getMessage()); }
            }
            update('bookings', ['hold_expires_at' => null], 'id=?', [$b['id']]);
        }
        // tentative date holds on enquiries
        q('UPDATE enquiries SET hold_expires_at=NULL WHERE hold_expires_at IS NOT NULL AND hold_expires_at < UTC_TIMESTAMP()');
        return $n;
    }
}
