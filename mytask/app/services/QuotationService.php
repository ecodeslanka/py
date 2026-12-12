<?php
/** Quotation builder logic: totals, numbering, revisions, acceptance -> booking. */
class QuotationService
{
    public static function totals(array $items, float $discount, float $travel, float $taxPct): array
    {
        $sub = 0;
        foreach ($items as $i) $sub += round((float) $i['qty'] * (float) $i['unit_price'], 2);
        $discount = min(max(0, $discount), $sub);
        $tax = round(($sub - $discount + $travel) * $taxPct / 100, 2);
        return ['subtotal' => round($sub, 2), 'discount' => round($discount, 2), 'travel_fee' => round($travel, 2), 'tax' => $tax, 'total' => round($sub - $discount + $travel + $tax, 2)];
    }

    public static function nextNumber(int $tenantId): string
    {
        return 'Q-' . str_pad((string) ((int) val('SELECT COUNT(DISTINCT number) FROM quotations WHERE tenant_id=?', [$tenantId]) + 1), 4, '0', STR_PAD_LEFT);
    }

    public static function send(array $tenant, array $q): void
    {
        update('quotations', ['status' => 'sent', 'sent_at' => now_utc()], 'id=? AND tenant_id=?', [$q['id'], $tenant['id']]);
        if ($q['enquiry_id']) update('enquiries', ['status' => 'quoted'], 'id=? AND tenant_id=?', [$q['enquiry_id'], $tenant['id']]);
        $customer = row('SELECT * FROM customers WHERE id=?', [$q['customer_id']]);
        NotificationService::dispatch('quotation_sent', $tenant, ['business_name' => $tenant['name'], 'customer_name' => $customer['name'] ?? '',
            'quotation_link' => url('/quote/' . $q['token']), 'quotation_total' => money($q['total'], $q['currency'])], $customer, null, 'quotation_sent:' . $q['id'] . ':' . $q['revision']);
    }

    /** Accept a quotation and create the booking (awaiting deposit when a deposit is required). */
    public static function accept(array $tenant, array $q, string $actorType, ?int $actorId): array
    {
        if ($q['status'] !== 'sent' && $actorType === 'customer') throw new DomainException('This quotation can no longer be accepted.');
        if ($q['booking_id']) return BookingService::get((int) $tenant['id'], (int) $q['booking_id']);
        $enq = $q['enquiry_id'] ? row('SELECT * FROM enquiries WHERE id=? AND tenant_id=?', [$q['enquiry_id'], $tenant['id']]) : null;
        $date = $q['event_date'] ?: ($enq['event_date'] ?? null);
        if (!$date) $date = (new DateTime('+7 days', new DateTimeZone($tenant['timezone'])))->format('Y-m-d');
        $endDate = $q['event_end_date'] ?: ($enq['event_end_date'] ?? $date);
        $start = $enq['start_time'] ?? null ?: '09:00';
        $end = $enq['end_time'] ?? null ?: '18:00';
        $wf = workflow($tenant);
        $status = (float) $q['deposit_required'] > 0 ? ($wf['deposit_status'] ?? 'awaiting_deposit') : ($wf['auto_confirm_status'] ?? 'confirmed');
        $b = BookingService::create($tenant, [
            'customer_id' => $q['customer_id'], 'service_ids' => $q['service_id'] ? [$q['service_id']] : [], 'quotation_id' => $q['id'], 'enquiry_id' => $q['enquiry_id'],
            'booking_type' => $endDate !== $date ? 'multi_day' : 'event', 'date' => $date, 'time' => substr($start, 0, 5), 'end_date' => $endDate, 'end_time' => substr($end, 0, 5),
            'venue' => $q['venue'] ?: ($enq['venue'] ?? null), 'event_type' => $enq['event_type'] ?? $q['title'], 'guest_count' => $enq['guest_count'] ?? null,
            'price_override' => $q['total'], 'deposit_override' => $q['deposit_required'], 'status' => $status, 'source' => 'quotation',
        ], $actorType === 'customer' ? 'customer' : 'user', $actorId);
        transaction(function () use ($tenant, $q, $b) {
            q('DELETE FROM booking_items WHERE booking_id=?', [$b['id']]);
            foreach (rows('SELECT * FROM quotation_items WHERE quotation_id=?', [$q['id']]) as $i) {
                insert('booking_items', ['tenant_id' => $tenant['id'], 'booking_id' => $b['id'], 'service_id' => $q['service_id'], 'name' => $i['description'], 'qty' => max(1, (int) $i['qty']), 'price' => $i['total'], 'duration_min' => 0]);
            }
            update('bookings', ['subtotal' => $q['subtotal'], 'discount' => $q['discount'], 'travel_fee' => $q['travel_fee'], 'tax' => $q['tax'], 'total' => $q['total'], 'deposit_due' => $q['deposit_required'],
                'hold_expires_at' => (float) $q['deposit_required'] > 0 ? gmdate('Y-m-d H:i:s', time() + (int) tcfg('booking.deposit_hold_minutes', 1440, $tenant) * 60) : null], 'id=?', [$b['id']]);
            update('quotations', ['status' => 'accepted', 'accepted_at' => now_utc(), 'booking_id' => $b['id']], 'id=?', [$q['id']]);
            if ($q['enquiry_id']) update('enquiries', ['status' => 'converted', 'converted_booking_id' => $b['id']], 'id=?', [$q['enquiry_id']]);
        });
        audit('quotation.accepted', 'quotation', (int) $q['id'], ['booking' => $b['reference'], 'by' => $actorType], (int) $tenant['id']);
        return BookingService::get((int) $tenant['id'], (int) $b['id']);
    }
}
