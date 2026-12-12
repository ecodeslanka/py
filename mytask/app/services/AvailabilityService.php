<?php
/**
 * Shared availability engine (spec 7). Calculates valid slots from business hours, staff schedules (split shifts),
 * service duration and buffers, existing bookings, resources, manual blocks/leave/holidays, lead time and horizon.
 * All stored times are UTC; calculation happens in the tenant's timezone.
 */
class AvailabilityService
{
    /** Statuses that do not occupy the calendar. */
    public static function nonBlockingStatuses(array $tenant): array
    {
        $out = [];
        foreach ((workflow($tenant)['statuses'] ?? []) as $s) if (empty($s['blocking'])) $out[] = $s['key'];
        return $out ?: ['cancelled'];
    }

    public static function loadServices(array $tenant, array $serviceIds): array
    {
        $ids = array_values(array_filter(array_map('intval', $serviceIds)));
        if (!$ids) return [];
        $in = implode(',', array_fill(0, count($ids), '?'));
        $list = rows("SELECT * FROM services WHERE tenant_id=? AND deleted_at IS NULL AND is_active=1 AND id IN ($in)", array_merge([$tenant['id']], $ids));
        // keep requested order
        usort($list, fn($a, $b) => array_search($a['id'], $ids) <=> array_search($b['id'], $ids));
        return $list;
    }

    public static function totals(array $services, ?int $durationOverride = null): array
    {
        $dur = 0; $bb = 0; $ba = 0; $res = [];
        foreach ($services as $s) {
            $dur += (int) $s['duration_min'];
            $bb = max($bb, (int) $s['buffer_before']);
            $ba = max($ba, (int) $s['buffer_after']);
            if ($s['resource_id']) $res[] = (int) $s['resource_id'];
        }
        return ['duration' => $durationOverride ?: max(5, $dur), 'buffer_before' => $bb, 'buffer_after' => $ba, 'resources' => array_values(array_unique($res))];
    }

    /** Staff eligible to perform ALL given services. Empty list + 'general' mode when the business has no bookable staff. */
    public static function eligibleStaff(array $tenant, array $services, ?int $staffId = null): array
    {
        $staff = rows('SELECT id, name, color FROM staff WHERE tenant_id=? AND deleted_at IS NULL AND is_active=1 AND is_bookable=1 ORDER BY display_order, name', [$tenant['id']]);
        if (!$staff || !module_on('staff', $tenant)) return [];
        $svcIds = array_map(fn($s) => (int) $s['id'], $services);
        if ($svcIds) {
            $in = implode(',', $svcIds);
            $assigned = rows("SELECT staff_id, service_id FROM staff_services WHERE tenant_id=? AND service_id IN ($in)", [$tenant['id']]);
            $byStaff = [];
            $assignedServices = [];
            foreach ($assigned as $a) { $byStaff[$a['staff_id']][] = (int) $a['service_id']; $assignedServices[(int) $a['service_id']] = true; }
            $staff = array_values(array_filter($staff, function ($s) use ($svcIds, $byStaff, $assignedServices) {
                foreach ($svcIds as $sid) {
                    // A service nobody is assigned to can be done by anyone
                    if (!isset($assignedServices[$sid])) continue;
                    if (!in_array($sid, $byStaff[$s['id']] ?? [], true)) return false;
                }
                return true;
            }));
        }
        if ($staffId) $staff = array_values(array_filter($staff, fn($s) => (int) $s['id'] === $staffId));
        return $staff;
    }

    /**
     * Build all data needed to test candidate times on one local date.
     */
    public static function dayContext(array $tenant, string $date, array $staffList, ?int $excludeBookingId = null, array $resources = []): array
    {
        $tzName = $tenant['timezone'];
        $tzObj = new DateTimeZone($tzName);
        $dayStart = new DateTime($date . ' 00:00:00', $tzObj);
        $dayEnd = (clone $dayStart)->modify('+1 day');
        $ds = $dayStart->getTimestamp(); $de = $dayEnd->getTimestamp();
        $dsU = gmdate('Y-m-d H:i:s', $ds); $deU = gmdate('Y-m-d H:i:s', $de);
        $weekday = (int) $dayStart->format('w');
        $toTs = fn(string $time) => (new DateTime($date . ' ' . $time, $tzObj))->getTimestamp();

        $hours = [];
        foreach (rows('SELECT open_time, close_time FROM business_hours WHERE tenant_id=? AND weekday=? ORDER BY open_time', [$tenant['id'], $weekday]) as $h) {
            $hours[] = [$toTs($h['open_time']), $toTs($h['close_time'])];
        }

        $nonBlocking = self::nonBlockingStatuses($tenant);
        $nb = $nonBlocking ? 'AND b.status NOT IN (' . implode(',', array_fill(0, count($nonBlocking), '?')) . ')' : '';
        $excl = $excludeBookingId ? ' AND b.id<>' . (int) $excludeBookingId : '';
        $holdSql = ' AND (b.hold_expires_at IS NULL OR b.hold_expires_at > UTC_TIMESTAMP())';

        $global = [];
        foreach (rows('SELECT start_at, end_at FROM time_blocks WHERE tenant_id=? AND staff_id IS NULL AND resource_id IS NULL AND start_at<? AND end_at>?', [$tenant['id'], $deU, $dsU]) as $b) {
            $global[] = [strtotime($b['start_at'] . ' UTC'), strtotime($b['end_at'] . ' UTC')];
        }

        $staffCtx = [];
        if ($staffList) {
            $ids = array_map(fn($s) => (int) $s['id'], $staffList);
            $in = implode(',', $ids);
            $sched = [];
            $hasAnySchedule = [];
            foreach (rows("SELECT staff_id, weekday, start_time, end_time FROM staff_schedules WHERE tenant_id=? AND staff_id IN ($in)", [$tenant['id']]) as $r) {
                $hasAnySchedule[$r['staff_id']] = true;
                if ((int) $r['weekday'] === $weekday) $sched[$r['staff_id']][] = [$toTs($r['start_time']), $toTs($r['end_time'])];
            }
            $busy = [];
            $params = array_merge([$tenant['id'], $deU, $dsU], $nonBlocking);
            foreach (rows("SELECT b.staff_id, b.block_start, b.block_end FROM bookings b WHERE b.tenant_id=? AND b.deleted_at IS NULL AND b.block_start<? AND b.block_end>? $nb $excl $holdSql AND b.staff_id IN ($in)", $params) as $b) {
                $busy[$b['staff_id']][] = [strtotime($b['block_start'] . ' UTC'), strtotime($b['block_end'] . ' UTC')];
            }
            foreach (rows("SELECT t.staff_id, b.block_start, b.block_end FROM booking_team t JOIN bookings b ON b.id=t.booking_id WHERE b.tenant_id=? AND b.deleted_at IS NULL AND b.block_start<? AND b.block_end>? $nb $excl $holdSql AND t.staff_id IN ($in)", $params) as $b) {
                $busy[$b['staff_id']][] = [strtotime($b['block_start'] . ' UTC'), strtotime($b['block_end'] . ' UTC')];
            }
            foreach (rows("SELECT staff_id, start_at, end_at FROM time_blocks WHERE tenant_id=? AND staff_id IN ($in) AND start_at<? AND end_at>?", [$tenant['id'], $deU, $dsU]) as $b) {
                $busy[$b['staff_id']][] = [strtotime($b['start_at'] . ' UTC'), strtotime($b['end_at'] . ' UTC')];
            }
            foreach ($ids as $id) {
                $work = isset($hasAnySchedule[$id]) ? self::intersect($sched[$id] ?? [], $hours) : $hours;
                $staffCtx[$id] = ['work' => $work, 'busy' => array_merge($busy[$id] ?? [], $global)];
            }
        } else {
            // General capacity mode (no bookable staff): count overlapping bookings against capacity
            $params = array_merge([$tenant['id'], $deU, $dsU], $nonBlocking);
            $all = [];
            foreach (rows("SELECT b.block_start, b.block_end FROM bookings b WHERE b.tenant_id=? AND b.deleted_at IS NULL AND b.block_start<? AND b.block_end>? $nb $excl $holdSql", $params) as $b) {
                $all[] = [strtotime($b['block_start'] . ' UTC'), strtotime($b['block_end'] . ' UTC')];
            }
            $staffCtx[0] = ['work' => $hours, 'busy' => $global, 'capacity_busy' => $all, 'capacity' => max(1, (int) tcfg('booking.capacity', 1, $tenant))];
        }

        $resCtx = [];
        foreach ($resources as $rid) {
            $cap = (int) (val('SELECT capacity FROM resources WHERE id=? AND tenant_id=? AND is_active=1 AND deleted_at IS NULL', [$rid, $tenant['id']]) ?? 0);
            $list = [];
            $params = array_merge([$tenant['id'], $rid, $deU, $dsU], $nonBlocking);
            foreach (rows("SELECT b.block_start, b.block_end FROM booking_items i JOIN bookings b ON b.id=i.booking_id WHERE b.tenant_id=? AND i.resource_id=? AND b.deleted_at IS NULL AND b.block_start<? AND b.block_end>? $nb $excl $holdSql", $params) as $b) {
                $list[] = [strtotime($b['block_start'] . ' UTC'), strtotime($b['block_end'] . ' UTC')];
            }
            $blocks = [];
            foreach (rows('SELECT start_at, end_at FROM time_blocks WHERE tenant_id=? AND resource_id=? AND start_at<? AND end_at>?', [$tenant['id'], $rid, $deU, $dsU]) as $b) {
                $blocks[] = [strtotime($b['start_at'] . ' UTC'), strtotime($b['end_at'] . ' UTC')];
            }
            $resCtx[$rid] = ['capacity' => max(0, $cap), 'busy' => $list, 'blocks' => $blocks];
        }

        return ['date' => $date, 'day_start' => $ds, 'day_end' => $de, 'hours' => $hours, 'staff' => $staffCtx, 'resources' => $resCtx];
    }

    private static function intersect(array $a, array $b): array
    {
        $out = [];
        foreach ($a as [$s1, $e1]) foreach ($b as [$s2, $e2]) {
            $s = max($s1, $s2); $e = min($e1, $e2);
            if ($s < $e) $out[] = [$s, $e];
        }
        return $out;
    }
    private static function overlaps(int $s, int $e, array $intervals): int
    {
        $n = 0;
        foreach ($intervals as [$a, $b]) if ($s < $b && $e > $a) $n++;
        return $n;
    }

    /** Does the given start time fit for this staff key? */
    public static function fits(array $ctx, int $staffKey, int $start, array $t, bool $ignoreHours = false): bool
    {
        $sc = $ctx['staff'][$staffKey] ?? null;
        if (!$sc) return false;
        $end = $start + $t['duration'] * 60;
        $bs = $start - $t['buffer_before'] * 60;
        $be = $end + $t['buffer_after'] * 60;
        if (!$ignoreHours) {
            $inside = false;
            foreach ($sc['work'] as [$ws, $we]) if ($start >= $ws && $end <= $we) { $inside = true; break; }
            if (!$inside) return false;
        }
        if (self::overlaps($bs, $be, $sc['busy'])) return false;
        if (isset($sc['capacity_busy']) && self::overlaps($bs, $be, $sc['capacity_busy']) >= $sc['capacity']) return false;
        foreach ($ctx['resources'] as $r) {
            if (self::overlaps($bs, $be, $r['blocks'])) return false;
            if (self::overlaps($bs, $be, $r['busy']) >= $r['capacity']) return false;
        }
        return true;
    }

    /**
     * Available slots for a local date.
     * @return array{slots: array, duration: int, message: ?string}
     */
    public static function slots(array $tenant, array $serviceIds, ?int $staffId, string $date, ?int $excludeBookingId = null, bool $admin = false): array
    {
        $services = self::loadServices($tenant, $serviceIds);
        if (!$services) return ['slots' => [], 'duration' => 0, 'message' => 'Please choose a service.'];
        $t = self::totals($services);
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) return ['slots' => [], 'duration' => $t['duration'], 'message' => 'Invalid date.'];

        $b = tcfg('booking', [], $tenant);
        $tzObj = new DateTimeZone($tenant['timezone']);
        $today = (new DateTime('now', $tzObj))->format('Y-m-d');
        if (!$admin) {
            if ($date < $today) return ['slots' => [], 'duration' => $t['duration'], 'message' => 'This date has passed.'];
            if (empty($b['allow_same_day']) && $date === $today) return ['slots' => [], 'duration' => $t['duration'], 'message' => 'Same-day bookings are not available. Please choose another date.'];
            $horizon = (new DateTime('now', $tzObj))->modify('+' . (int) ($b['horizon_days'] ?? 60) . ' days')->format('Y-m-d');
            if ($date > $horizon) return ['slots' => [], 'duration' => $t['duration'], 'message' => 'Bookings are open up to ' . (int) ($b['horizon_days'] ?? 60) . ' days ahead.'];
        }

        $staff = self::eligibleStaff($tenant, $services, $staffId);
        $hasStaff = (int) val('SELECT COUNT(*) FROM staff WHERE tenant_id=? AND deleted_at IS NULL AND is_active=1 AND is_bookable=1', [$tenant['id']]) > 0 && module_on('staff', $tenant);
        if ($hasStaff && !$staff) return ['slots' => [], 'duration' => $t['duration'], 'message' => 'No team member offers this combination of services.'];

        $ctx = self::dayContext($tenant, $date, $staff, $excludeBookingId, $t['resources']);
        if (!$ctx['hours']) return ['slots' => [], 'duration' => $t['duration'], 'message' => 'Closed on this day.'];

        $interval = max(5, (int) ($b['slot_interval'] ?? 15)) * 60;
        $earliest = $admin ? 0 : time() + (int) ($b['lead_time_min'] ?? 0) * 60;
        $first = min(array_column($ctx['hours'], 0));
        $last = max(array_column($ctx['hours'], 1));
        $slots = [];
        for ($ts = $first; $ts + $t['duration'] * 60 <= $last; $ts += $interval) {
            if ($ts < $earliest) continue;
            $free = [];
            foreach (array_keys($ctx['staff']) as $sk) if (self::fits($ctx, $sk, $ts, $t)) $free[] = $sk;
            if ($free) {
                $dt = (new DateTime('@' . $ts))->setTimezone($tzObj);
                $slots[] = ['time' => $dt->format('H:i'), 'label' => $dt->format('g:i A'), 'start_utc' => gmdate('Y-m-d H:i:s', $ts), 'staff_ids' => $free];
            }
        }
        return ['slots' => $slots, 'duration' => $t['duration'], 'message' => $slots ? null : 'No available times on this date. Please try another day.'];
    }

    /**
     * Re-check one exact start time at submission (never trust the earlier slot list).
     * @return int[] free staff keys (0 = general capacity)
     */
    public static function freeStaffAt(array $tenant, array $services, ?int $staffId, int $startTs, ?int $excludeBookingId = null, bool $ignoreHours = false, ?int $durationOverride = null): array
    {
        $t = self::totals($services, $durationOverride);
        $date = (new DateTime('@' . $startTs))->setTimezone(new DateTimeZone($tenant['timezone']))->format('Y-m-d');
        $staff = self::eligibleStaff($tenant, $services, $staffId);
        $hasStaff = (int) val('SELECT COUNT(*) FROM staff WHERE tenant_id=? AND deleted_at IS NULL AND is_active=1 AND is_bookable=1', [$tenant['id']]) > 0 && module_on('staff', $tenant);
        if ($hasStaff && !$staff) return [];
        $ctx = self::dayContext($tenant, $date, $staff, $excludeBookingId, $t['resources']);
        if (!$ignoreHours && !$ctx['hours']) return [];
        $free = [];
        foreach (array_keys($ctx['staff']) as $sk) if (self::fits($ctx, $sk, $startTs, $t, $ignoreHours)) $free[] = $sk;
        return $free;
    }

    /** Conflicts for a date range (multi-day events / team assignment). Returns list of human-readable conflicts. */
    public static function rangeConflicts(array $tenant, array $staffIds, string $startUtc, string $endUtc, ?int $excludeBookingId = null): array
    {
        $conf = [];
        $nonBlocking = self::nonBlockingStatuses($tenant);
        $nb = $nonBlocking ? 'AND b.status NOT IN (' . implode(',', array_fill(0, count($nonBlocking), '?')) . ')' : '';
        $excl = $excludeBookingId ? ' AND b.id<>' . (int) $excludeBookingId : '';
        foreach (rows('SELECT reason, start_at FROM time_blocks WHERE tenant_id=? AND staff_id IS NULL AND resource_id IS NULL AND start_at<? AND end_at>?', [$tenant['id'], $endUtc, $startUtc]) as $b) {
            $conf[] = 'Business closed: ' . ($b['reason'] ?: 'blocked') . ' (' . local($b['start_at'], 'j M', $tenant['timezone']) . ')';
        }
        foreach ($staffIds as $sid) {
            $sid = (int) $sid;
            $name = val('SELECT name FROM staff WHERE id=? AND tenant_id=?', [$sid, $tenant['id']]);
            $params = array_merge([$tenant['id'], $endUtc, $startUtc], $nonBlocking, [$sid, $sid]);
            $b = row("SELECT b.reference, b.start_at FROM bookings b WHERE b.tenant_id=? AND b.deleted_at IS NULL AND b.block_start<? AND b.block_end>? $nb $excl
                      AND (b.staff_id=? OR b.id IN (SELECT booking_id FROM booking_team WHERE staff_id=?)) AND (b.hold_expires_at IS NULL OR b.hold_expires_at > UTC_TIMESTAMP()) LIMIT 1", $params);
            if ($b) $conf[] = "$name is already booked ({$b['reference']}, " . local($b['start_at'], 'j M g:i A', $tenant['timezone']) . ')';
            $blk = row('SELECT reason FROM time_blocks WHERE tenant_id=? AND staff_id=? AND start_at<? AND end_at>? LIMIT 1', [$tenant['id'], $sid, $endUtc, $startUtc]);
            if ($blk) $conf[] = "$name is unavailable (" . ($blk['reason'] ?: 'leave/block') . ')';
        }
        return $conf;
    }
}
