<?php
declare(strict_types=1);

final class RentalsController extends Controller
{
    public function index(): void
    {
        $this->authorize('orders.view');
        $shopId = $this->shopId();
        $month = preg_match('/^\d{4}-\d{2}$/', (string)input('month', '')) ? (string)input('month') : date('Y-m');
        $start = $month . '-01';
        $end = date('Y-m-t', strtotime($start));
        $b = Tenant::branchFilter();
        $itemFilter = input_int('item_id');
        $items = DB::all('SELECT * FROM rentout_items WHERE shop_id = ? AND status = "active"' . ($itemFilter ? ' AND id = ' . $itemFilter : '') . ' ORDER BY name', [$shopId]);
        $bookings = DB::all(
            "SELECT ii.id, ii.ref_id, ii.rent_from, ii.rent_to, ii.rental_status, i.id AS invoice_id, i.invoice_no, c.name AS customer_name
             FROM invoice_items ii JOIN invoices i ON i.id = ii.invoice_id LEFT JOIN customers c ON c.id = i.customer_id
             WHERE ii.shop_id = ? AND ii.item_kind = 'rentout' AND i.status = 'active' AND i.branch_id IN " . DB::in($b) . "
               AND ii.rental_status IN ('reserved','stitched','delivered') AND ii.rent_from <= ? AND ii.rent_to >= ?",
            array_merge([$shopId], $b, [$end, $start])
        );
        $grid = [];
        foreach ($bookings as $bk) {
            $d = max($bk['rent_from'], $start);
            $last = min($bk['rent_to'], $end);
            while ($d <= $last) {
                $grid[$bk['ref_id']][$d][] = $bk;
                $d = date('Y-m-d', strtotime($d . ' +1 day'));
            }
        }

        // Booking list
        $where = "ii.shop_id = ? AND ii.item_kind = 'rentout' AND i.branch_id IN " . DB::in($b);
        $params = array_merge([$shopId], $b);
        $st = (string)input('status', 'open');
        if ($st === 'open') {
            $where .= " AND i.status = 'active' AND ii.rental_status IN ('reserved','stitched','delivered')";
        } elseif (isset(RentalService::STATUSES[$st])) {
            $where .= ' AND ii.rental_status = ?';
            $params[] = $st;
        } elseif ($st === 'overdue') {
            $where .= " AND i.status = 'active' AND ii.rental_status = 'delivered' AND ii.rent_to < ?";
            $params[] = today();
        }
        $q = trim((string)input('q', ''));
        if ($q !== '') {
            $where .= ' AND (i.invoice_no LIKE ? OR c.name LIKE ? OR c.mobile LIKE ? OR ii.description LIKE ?)';
            $like = "%$q%";
            array_push($params, $like, $like, $like, $like);
        }
        if ($itemFilter) {
            $where .= ' AND ii.ref_id = ?';
            $params[] = $itemFilter;
        }
        $base = "FROM invoice_items ii JOIN invoices i ON i.id = ii.invoice_id LEFT JOIN customers c ON c.id = i.customer_id WHERE $where";
        $p = paginate((int)DB::value("SELECT COUNT(*) $base", $params));
        $list = DB::all("SELECT ii.*, i.invoice_no, i.id AS invoice_id, i.balance, c.name AS customer_name, c.mobile $base
                         ORDER BY ii.rent_from DESC, ii.id DESC LIMIT {$p['per']} OFFSET {$p['offset']}", $params);
        foreach ($list as &$l) {
            $l['custody'] = RentalService::custody((int)$l['id']);
        }
        unset($l);
        $this->render('rentals/index', [
            'title' => 'Rentals', 'month' => $month, 'start' => $start, 'end' => $end, 'items' => $items, 'grid' => $grid,
            'list' => $list, 'p' => $p, 'f' => $_GET + ['status' => 'open'], 'allItems' => DB::all('SELECT id, name, size FROM rentout_items WHERE shop_id = ? ORDER BY name', [$shopId]),
        ]);
    }

    public function status(): void
    {
        $this->requirePost();
        $this->authorize('orders.status');
        RentalService::changeStatus(input_int('item_id'), (string)input('status'), trim((string)input('condition', '')), trim((string)input('notes', '')));
        flash('success', 'Rental booking updated.');
        $this->goBack();
    }

    public function event(): void
    {
        $this->requirePost();
        $this->authorize('orders.status');
        RentalService::recordEvent(input_int('item_id'), (string)input('event_type'), input_dec('amount'), trim((string)input('notes', '')));
        flash('success', 'Rental event recorded.');
        $this->goBack();
    }

    /** JSON availability check for an item and period. */
    public function check(): void
    {
        $this->authorize('orders.view');
        $from = input_date('from');
        $to = input_date('to');
        $id = input_int('item_id');
        if (!$from || !$to || !$id) {
            json_out(['ok' => false]);
        }
        $exclude = input_int('exclude') ?: null;
        $blocking = RentalService::conflicts($this->shopId(), $id, $from, $to, $exclude, ['stitched', 'delivered']);
        $reserved = RentalService::conflicts($this->shopId(), $id, $from, $to, $exclude, ['reserved']);
        json_out(['ok' => !$blocking, 'blocking' => count($blocking), 'reserved' => count($reserved)]);
    }

    /** JSON bookings of one rentout item for a year (booking calendar dialog). */
    public function calendar(): void
    {
        $this->authorize('orders.view');
        $id = (int)DB::value('SELECT id FROM rentout_items WHERE id = ? AND shop_id = ?', [input_int('item_id'), $this->shopId()]);
        $year = max(2000, min(2100, input_int('year') ?: (int)date('Y')));
        if (!$id) {
            json_out(['ok' => false, 'error' => 'Select a rentout item first.']);
        }
        $item = DB::one('SELECT name, size, code FROM rentout_items WHERE id = ?', [$id]);
        $rows = array_map(fn($r) => [
            'id' => (int)$r['id'], 'from' => $r['rent_from'], 'to' => $r['rent_to'], 'status' => $r['rental_status'],
            'invoice' => $r['invoice_no'], 'customer' => (string)$r['customer_name'],
        ], RentalService::yearBookings($this->shopId(), $id, $year));
        json_out(['ok' => true, 'year' => $year, 'item' => $item['name'] . ($item['size'] ? ' (' . $item['size'] . ')' : ''), 'bookings' => $rows, 'today' => today()]);
    }
}
