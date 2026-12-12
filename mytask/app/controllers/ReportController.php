<?php
class ReportController
{
    /** Date range in tenant-local dates → UTC bounds. */
    private function range(): array
    {
        $from = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) input('from')) ? input('from') : date('Y-m-01', strtotime(today_local()));
        $to = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) input('to')) ? input('to') : today_local();
        return [$from, $to, to_utc($from . ' 00:00'), to_utc($to . ' 23:59:59')];
    }

    public function payments(): void
    {
        $t = require_tenant('payments.view');
        [$from, $to, $fu, $tu] = $this->range();
        $sql = 'SELECT p.*, b.reference booking_ref, c.name customer_name, u.name recorder FROM payments p LEFT JOIN bookings b ON b.id=p.booking_id LEFT JOIN customers c ON c.id=p.customer_id
                LEFT JOIN users u ON u.id=p.recorded_by WHERE p.tenant_id=? AND p.received_at BETWEEN ? AND ?';
        $p = [$t['id'], $fu, $tu];
        if (input('method')) { $sql .= ' AND p.method=?'; $p[] = input('method'); }
        $sql .= ' ORDER BY p.received_at DESC';
        $tot = row('SELECT COALESCE(SUM(CASE WHEN type<>"refund" THEN amount ELSE 0 END),0) received, COALESCE(SUM(CASE WHEN type="refund" THEN amount ELSE 0 END),0) refunded FROM payments WHERE tenant_id=? AND received_at BETWEEN ? AND ?', [$t['id'], $fu, $tu]);
        $outstanding = rows('SELECT b.id, b.reference, b.start_at, b.total, b.amount_paid, b.deposit_due, b.status, c.name customer_name FROM bookings b LEFT JOIN customers c ON c.id=b.customer_id
                             WHERE b.tenant_id=? AND b.deleted_at IS NULL AND b.total > b.amount_paid AND b.status NOT IN ("cancelled","refunded","lost","no_show","closed") ORDER BY b.start_at LIMIT 100', [$t['id']]);
        render('app/reports/payments', ['title' => 'Payments', 'page' => paginate($sql, $p, 50), 'from' => $from, 'to' => $to, 'tot' => $tot, 'outstanding' => $outstanding,
            'byMethod' => rows('SELECT method, SUM(amount) total, COUNT(*) n FROM payments WHERE tenant_id=? AND type<>"refund" AND received_at BETWEEN ? AND ? GROUP BY method', [$t['id'], $fu, $tu])]);
    }

    public function index(): void
    {
        $t = require_tenant('reports.view');
        if (!module_on('reports')) abort(403, 'Reports are not included in your plan.');
        [$from, $to, $fu, $tu] = $this->range();
        $tid = (int) $t['id'];
        $nb = AvailabilityService::nonBlockingStatuses($t);
        $in = $nb ? implode(',', array_fill(0, count($nb), '?')) : '""';
        $kpi = row('SELECT COUNT(*) n, COALESCE(SUM(total),0) value, SUM(status IN ("cancelled")) cancelled, SUM(status="no_show") no_show, SUM(source IN ("online","booking_page")) online
                    FROM bookings WHERE tenant_id=? AND deleted_at IS NULL AND start_at BETWEEN ? AND ?', [$tid, $fu, $tu]);
        $revenue = (float) val('SELECT COALESCE(SUM(CASE WHEN type="refund" THEN -amount ELSE amount END),0) FROM payments WHERE tenant_id=? AND received_at BETWEEN ? AND ?', [$tid, $fu, $tu]);
        $daily = rows('SELECT DATE(CONVERT_TZ(start_at, "+00:00", ?)) d, COUNT(*) n FROM bookings WHERE tenant_id=? AND deleted_at IS NULL AND start_at BETWEEN ? AND ? GROUP BY d ORDER BY d', [$this->offset($t), $tid, $fu, $tu]);
        $services = rows('SELECT i.name, COUNT(*) n, SUM(i.price) value FROM booking_items i JOIN bookings b ON b.id=i.booking_id WHERE b.tenant_id=? AND b.deleted_at IS NULL AND b.start_at BETWEEN ? AND ? AND b.status NOT IN (' . $in . ') GROUP BY i.name ORDER BY n DESC LIMIT 15', array_merge([$tid, $fu, $tu], $nb));
        $staff = rows('SELECT s.name, COUNT(b.id) n, COALESCE(SUM(b.total),0) value, s.commission_pct, ROUND(COALESCE(SUM(b.total),0) * s.commission_pct / 100, 2) commission FROM staff s LEFT JOIN bookings b ON b.staff_id=s.id AND b.deleted_at IS NULL AND b.start_at BETWEEN ? AND ? AND b.status NOT IN (' . $in . ')
                       WHERE s.tenant_id=? AND s.deleted_at IS NULL GROUP BY s.id ORDER BY n DESC', array_merge([$fu, $tu], $nb, [$tid]));
        $sources = rows('SELECT COALESCE(source,"–") source, COUNT(*) n FROM bookings WHERE tenant_id=? AND deleted_at IS NULL AND start_at BETWEEN ? AND ? GROUP BY source ORDER BY n DESC', [$tid, $fu, $tu]);
        $statuses = rows('SELECT status, COUNT(*) n FROM bookings WHERE tenant_id=? AND deleted_at IS NULL AND start_at BETWEEN ? AND ? GROUP BY status ORDER BY n DESC', [$tid, $fu, $tu]);
        $customers = row('SELECT COUNT(DISTINCT customer_id) total, COUNT(DISTINCT CASE WHEN (SELECT COUNT(*) FROM bookings b2 WHERE b2.customer_id=b.customer_id AND b2.start_at < b.start_at AND b2.deleted_at IS NULL) > 0 THEN customer_id END) returning_n
                          FROM bookings b WHERE b.tenant_id=? AND b.deleted_at IS NULL AND b.start_at BETWEEN ? AND ?', [$tid, $fu, $tu]);
        $enq = module_on('enquiries') ? row('SELECT COUNT(*) n, SUM(status="converted") converted, SUM(status="lost") lost FROM enquiries WHERE tenant_id=? AND created_at BETWEEN ? AND ?', [$tid, $fu, $tu]) : null;
        $pages = module_on('public_profile') ? rows('SELECT page_type, event_type, COUNT(*) n FROM public_page_events WHERE tenant_id=? AND occurred_at BETWEEN ? AND ? GROUP BY page_type, event_type ORDER BY page_type, n DESC', [$tid, $fu, $tu]) : [];
        $reviews = ReviewService::summary($tid);
        $notif = rows('SELECT channel, status, COUNT(*) n FROM notification_logs WHERE tenant_id=? AND created_at BETWEEN ? AND ? GROUP BY channel, status', [$tid, $fu, $tu]);
        render('app/reports/index', compact('from', 'to', 'kpi', 'revenue', 'daily', 'services', 'staff', 'sources', 'statuses', 'customers', 'enq', 'pages', 'reviews', 'notif') + ['title' => 'Reports']);
    }

    private function offset(array $t): string
    {
        $o = (new DateTime('now', new DateTimeZone($t['timezone'])))->getOffset();
        return sprintf('%s%02d:%02d', $o < 0 ? '-' : '+', intdiv(abs($o), 3600), intdiv(abs($o) % 3600, 60));
    }

    public function export(string $type): void
    {
        $t = require_tenant($type === 'payments' ? 'payments.view' : 'reports.view');
        if ($type !== 'payments') EntitlementService::requireFeature('exports');
        [$from, $to, $fu, $tu] = $this->range();
        $tid = (int) $t['id'];
        audit('report.exported', 'report', null, ['type' => $type, 'from' => $from, 'to' => $to]);
        switch ($type) {
            case 'bookings':
                $r = rows('SELECT b.reference, b.status, b.start_at, b.end_at, c.name, c.phone, s.name staff, (SELECT GROUP_CONCAT(name SEPARATOR "; ") FROM booking_items i WHERE i.booking_id=b.id) items, b.total, b.amount_paid, b.source, b.venue
                           FROM bookings b LEFT JOIN customers c ON c.id=b.customer_id LEFT JOIN staff s ON s.id=b.staff_id WHERE b.tenant_id=? AND b.deleted_at IS NULL AND b.start_at BETWEEN ? AND ? ORDER BY b.start_at', [$tid, $fu, $tu]);
                CustomerController::csvOut("bookings-$from-$to.csv", ['Reference', 'Status', 'Start', 'End', 'Customer', 'Phone', 'Staff', 'Services', 'Total', 'Paid', 'Source', 'Venue'],
                    array_map(fn($x) => [$x['reference'], $x['status'], local($x['start_at'], 'Y-m-d H:i'), local($x['end_at'], 'Y-m-d H:i'), $x['name'], $x['phone'], $x['staff'], $x['items'], $x['total'], $x['amount_paid'], $x['source'], $x['venue']], $r));
            case 'payments':
                $r = rows('SELECT p.receipt_no, p.received_at, b.reference, c.name, p.type, p.method, p.amount, p.reference ref FROM payments p LEFT JOIN bookings b ON b.id=p.booking_id LEFT JOIN customers c ON c.id=p.customer_id WHERE p.tenant_id=? AND p.received_at BETWEEN ? AND ? ORDER BY p.received_at', [$tid, $fu, $tu]);
                CustomerController::csvOut("payments-$from-$to.csv", ['Receipt', 'Date', 'Booking', 'Customer', 'Type', 'Method', 'Amount', 'Reference'],
                    array_map(fn($x) => [$x['receipt_no'], local($x['received_at'], 'Y-m-d H:i'), $x['reference'], $x['name'], $x['type'], $x['method'], $x['amount'], $x['ref']], $r));
            case 'staff':
                $r = rows('SELECT s.name, COUNT(b.id) n, COALESCE(SUM(b.total),0) value, s.commission_pct FROM staff s LEFT JOIN bookings b ON b.staff_id=s.id AND b.deleted_at IS NULL AND b.start_at BETWEEN ? AND ? WHERE s.tenant_id=? AND s.deleted_at IS NULL GROUP BY s.id', [$fu, $tu, $tid]);
                CustomerController::csvOut("staff-$from-$to.csv", ['Staff', 'Bookings', 'Value', 'Commission %', 'Commission'], array_map(fn($x) => [$x['name'], $x['n'], $x['value'], $x['commission_pct'], round($x['value'] * $x['commission_pct'] / 100, 2)], $r));
            case 'enquiries':
                $r = rows('SELECT e.id, e.created_at, c.name, c.phone, e.source, e.event_type, e.event_date, e.venue, e.status FROM enquiries e LEFT JOIN customers c ON c.id=e.customer_id WHERE e.tenant_id=? AND e.created_at BETWEEN ? AND ?', [$tid, $fu, $tu]);
                CustomerController::csvOut("enquiries-$from-$to.csv", ['#', 'Received', 'Customer', 'Phone', 'Source', 'Event', 'Event date', 'Venue', 'Status'], array_map('array_values', $r));
        }
        abort(404);
    }
}
