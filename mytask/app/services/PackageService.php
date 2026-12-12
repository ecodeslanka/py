<?php
/**
 * Packages (photography & other bundles): services rows with kind='package'.
 * Add-ons are stored one per line as "Name | price" (legacy free text lines without a price are kept as price 0).
 * Also edits the bill (booking_items) of a booking: change package, add add-ons / custom lines and recalculate totals.
 */
class PackageService
{
    public static function list(int $tid, bool $activeOnly = false): array
    {
        return rows('SELECT s.*, (SELECT COUNT(*) FROM booking_items bi JOIN bookings b ON b.id=bi.booking_id AND b.deleted_at IS NULL WHERE bi.service_id=s.id) used
                     FROM services s WHERE s.tenant_id=? AND s.kind="package" AND s.deleted_at IS NULL' . ($activeOnly ? ' AND s.is_active=1' : '') . ' ORDER BY s.display_order, s.price', [$tid]);
    }

    public static function get(int $tid, int $id): ?array
    {
        return row('SELECT * FROM services WHERE id=? AND tenant_id=? AND kind="package" AND deleted_at IS NULL', [$id, $tid]);
    }

    /** @return array<int, array{name:string, price:float}> */
    public static function addons(?string $text): array
    {
        $out = [];
        foreach (preg_split('/\r?\n/', (string) $text) as $line) {
            $line = trim($line, " \t-•*");
            if ($line === '') continue;
            if (str_contains($line, '|')) { [$n, $p] = array_map('trim', explode('|', $line, 2)); }
            elseif (preg_match('/^(.*?)[\s:–-]+(?:rs\.?|lkr)?\s*([\d,]+(?:\.\d+)?)$/iu', $line, $m)) { $n = trim($m[1]); $p = $m[2]; }
            else { $n = $line; $p = '0'; }
            $out[] = ['name' => mb_substr($n, 0, 150), 'price' => round((float) str_replace(',', '', (string) $p), 2)];
        }
        return $out;
    }

    public static function addonsToText(array $rows): string
    {
        $lines = [];
        foreach ($rows as $r) {
            $n = trim(str_replace('|', '/', (string) ($r['name'] ?? '')));
            if ($n !== '') $lines[] = $n . ' | ' . number_format((float) ($r['price'] ?? 0), 2, '.', '');
        }
        return implode("\n", $lines);
    }

    public static function lines(?string $text): array
    {
        return array_values(array_filter(array_map(fn($l) => trim($l, " \t-•*"), preg_split('/\r?\n/', (string) $text)), fn($l) => $l !== ''));
    }

    /** Client-side data for package pickers (quotation & bill editors). */
    public static function pickerJson(int $tid): string
    {
        $out = [];
        foreach (self::list($tid, true) as $p) {
            $out[$p['id']] = ['id' => (int) $p['id'], 'name' => $p['name'], 'price' => (float) $p['price'] - (float) $p['discount'], 'duration' => (int) $p['duration_min'],
                'coverage' => $p['coverage_hours'] !== null ? (float) $p['coverage_hours'] : null, 'deliverables' => self::lines($p['deliverables']),
                'addons' => self::addons($p['addons']), 'deposit_type' => $p['deposit_type'], 'deposit_value' => (float) $p['deposit_value'], 'terms' => (string) $p['terms']];
        }
        return json_encode($out, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
    }

    public static function deposit(array $pkg, float $total): float
    {
        return match ($pkg['deposit_type']) {
            'fixed' => min($total, (float) $pkg['deposit_value']),
            'percent' => round($total * (float) $pkg['deposit_value'] / 100, 2),
            default => 0.0,
        };
    }

    /**
     * Replace the bill of a booking. $lines: [['service_id'?, 'name', 'qty', 'price']]. The first line keeps the booking's
     * schedule (start/end, staff, resource) so availability data stays intact; totals are recalculated server-side.
     */
    public static function saveBill(array $tenant, array $booking, array $lines, float $discount, float $travel): array
    {
        $tid = (int) $tenant['id'];
        $clean = [];
        foreach ($lines as $l) {
            $name = trim((string) ($l['name'] ?? ''));
            $qty = max(0, (int) ($l['qty'] ?? 1));
            if ($name === '' || $qty === 0) continue;
            $sid = (int) ($l['service_id'] ?? 0);
            $svc = $sid ? row('SELECT id, duration_min FROM services WHERE id=? AND tenant_id=? AND deleted_at IS NULL', [$sid, $tid]) : null;
            $clean[] = ['service_id' => $svc ? (int) $svc['id'] : null, 'name' => mb_substr($name, 0, 150), 'qty' => min($qty, 999),
                'price' => round(max(0, (float) ($l['price'] ?? 0)), 2), 'duration_min' => $svc ? (int) $svc['duration_min'] : 0];
        }
        if (!$clean) throw new DomainException('A bill needs at least one line.');
        $subtotal = 0.0;
        foreach ($clean as $c) $subtotal += $c['qty'] * $c['price'];
        $discount = round(min(max(0, $discount), $subtotal), 2);
        $travel = round(max(0, $travel), 2);
        $taxPct = (float) tcfg('booking.default_tax_pct', 0, $tenant);
        $tax = round(($subtotal - $discount + $travel) * $taxPct / 100, 2);
        $total = round($subtotal - $discount + $travel + $tax, 2);

        transaction(function () use ($tid, $booking, $clean, $subtotal, $discount, $travel, $tax, $total) {
            $old = rows('SELECT * FROM booking_items WHERE booking_id=? AND tenant_id=? ORDER BY id', [$booking['id'], $tid]);
            $sched = $old[0] ?? ['staff_id' => null, 'resource_id' => null, 'start_at' => $booking['start_at'], 'end_at' => $booking['end_at']];
            q('DELETE FROM booking_items WHERE booking_id=? AND tenant_id=?', [$booking['id'], $tid]);
            foreach ($clean as $i => $c) {
                insert('booking_items', $c + ['tenant_id' => $tid, 'booking_id' => $booking['id'],
                    'staff_id' => $i === 0 ? $sched['staff_id'] : null, 'resource_id' => $i === 0 ? $sched['resource_id'] : null,
                    'start_at' => $i === 0 ? $sched['start_at'] : null, 'end_at' => $i === 0 ? $sched['end_at'] : null]);
            }
            $deposit = min((float) $booking['deposit_due'], $total);
            $pkgId = null;
            foreach ($clean as $c) if ($c['service_id'] && val('SELECT kind FROM services WHERE id=?', [$c['service_id']]) === 'package') { $pkgId = $c['service_id']; break; }
            if ($pkgId && (float) $booking['amount_paid'] <= 0 && ($pkg = row('SELECT * FROM services WHERE id=?', [$pkgId])) && $pkg['deposit_type'] !== 'none') $deposit = self::deposit($pkg, $total);
            update('bookings', ['subtotal' => round($subtotal, 2), 'discount' => $discount, 'travel_fee' => $travel, 'tax' => $tax, 'total' => $total, 'deposit_due' => $deposit],
                'id=? AND tenant_id=?', [$booking['id'], $tid]);
        });
        return ['subtotal' => round($subtotal, 2), 'discount' => $discount, 'travel_fee' => $travel, 'tax' => $tax, 'total' => $total];
    }
}
