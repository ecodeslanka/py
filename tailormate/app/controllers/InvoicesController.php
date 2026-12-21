<?php
declare(strict_types=1);

final class InvoicesController extends Controller
{
    public function index(): void
    {
        $this->authorize('orders.view');
        $shopId = $this->shopId();
        $b = Tenant::branchFilter();
        $where = 'i.shop_id = ? AND i.branch_id IN ' . DB::in($b);
        $params = array_merge([$shopId], $b);
        $type = (string)input('type', '');
        if (isset(InvoiceService::TYPES[$type])) {
            $where .= ' AND i.invoice_type = ?';
            $params[] = $type;
        }
        $status = (string)input('status', '');
        if (in_array($status, ['active', 'cancelled'], true)) {
            $where .= ' AND i.status = ?';
            $params[] = $status;
        }
        if (input('due') === '1') {
            $where .= ' AND i.status = "active" AND i.balance > 0';
        }
        if ($from = input_date('from')) {
            $where .= ' AND i.invoice_date >= ?';
            $params[] = $from;
        }
        if ($to = input_date('to')) {
            $where .= ' AND i.invoice_date <= ?';
            $params[] = $to;
        }
        $q = trim((string)input('q', ''));
        if ($q !== '') {
            $where .= ' AND (i.invoice_no LIKE ? OR c.name LIKE ? OR c.mobile LIKE ?)';
            $like = '%' . $q . '%';
            array_push($params, $like, $like, $like);
        }
        $base = "FROM invoices i LEFT JOIN customers c ON c.id = i.customer_id JOIN branches b ON b.id = i.branch_id WHERE $where";
        $p = paginate((int)DB::value("SELECT COUNT(*) $base", $params));
        $sum = DB::one("SELECT COALESCE(SUM(CASE WHEN i.status='active' THEN i.total END),0) AS total, COALESCE(SUM(CASE WHEN i.status='active' THEN i.paid END),0) AS paid,
                               COALESCE(SUM(CASE WHEN i.status='active' THEN i.balance END),0) AS balance $base", $params);
        $rows = DB::all("SELECT i.*, c.name AS customer_name, c.mobile AS customer_mobile, b.name AS branch_name $base
                         ORDER BY i.id DESC LIMIT {$p['per']} OFFSET {$p['offset']}", $params);
        $this->render('invoices/index', ['title' => 'Invoices', 'rows' => $rows, 'p' => $p, 'sum' => $sum, 'f' => $_GET]);
    }

    public function create(): void
    {
        $this->authorize('orders.add');
        $type = (string)input('type', 'SO');
        if (!isset(InvoiceService::TYPES[$type])) {
            $type = 'SO';
        }
        $shopId = $this->shopId();
        $customer = null;
        if ($cid = input_int('customer_id')) {
            $customer = DB::one('SELECT id, name, mobile, nic FROM customers WHERE id = ? AND shop_id = ?', [$cid, $shopId]);
        }
        $parent = null;
        if ($pid = input_int('parent_id')) {
            $parent = DB::one('SELECT id, invoice_no, customer_id FROM invoices WHERE id = ? AND shop_id = ?', [$pid, $shopId]);
            if ($parent && !$customer && $parent['customer_id']) {
                $customer = DB::one('SELECT id, name, mobile, nic FROM customers WHERE id = ?', [$parent['customer_id']]);
            }
        }
        $branchId = (int)Tenant::branchId();
        $catalog = $this->catalog($shopId, $branchId);
        $this->render('invoices/create', [
            'title' => 'New ' . InvoiceService::TYPES[$type],
            'type' => $type, 'catalog' => $catalog, 'customer' => $customer, 'parent' => $parent,
            'workers' => ProductionService::workers($shopId), 'staff' => ProductionService::workers($shopId),
            'branches' => Tenant::branches(), 'branchId' => $branchId,
        ]);
    }

    public function store(): void
    {
        $this->requirePost();
        $this->authorize('orders.add');
        $type = (string)input('type');
        $data = [
            'type' => $type,
            'branch_id' => input_int('branch_id') ?: (int)Tenant::branchId(),
            'customer_id' => input_int('customer_id'),
            'parent_invoice_id' => input_int('parent_invoice_id'),
            'invoice_date' => input_date('invoice_date', today()),
            'delivery_date' => input_date('delivery_date'),
            'fitting_date' => input_date('fitting_date'),
            'rent_date' => input_date('rent_date'),
            'return_date' => input_date('return_date'),
            'salesperson_id' => input_int('salesperson_id'),
            'discount_type' => (string)input('discount_type', 'fixed'),
            'discount_value' => input_dec('discount_value'),
            'notes' => trim((string)input('notes', '')),
            'staff_notes' => trim((string)input('staff_notes', '')),
            'idem' => preg_match('/^[a-f0-9]{32}$/', (string)input('_idem')) ? (string)input('_idem') : null,
            'items' => is_array($_POST['items'] ?? null) ? $_POST['items'] : [],
            'materials' => is_array($_POST['materials'] ?? null) ? $_POST['materials'] : [],
            'payments' => can('orders.payment') ? $this->paymentInput() : [],
            'deposit_received' => input('deposit_received') === '1',
            'nic_received' => input('nic_received') === '1',
        ];
        $id = InvoiceService::create($data);
        $inv = DB::one('SELECT invoice_no FROM invoices WHERE id = ?', [$id]);
        flash('success', 'Invoice ' . $inv['invoice_no'] . ' saved.');
        $sms = SmsService::settings($this->shopId());
        if ($sms['enabled'] && $sms['send_on_create'] && input('send_sms', '0') === '1') {
            [$ok, $msg] = SmsService::sendForInvoice($id);
            flash($ok ? 'info' : 'warning', $msg);
        }
        redirect(input('after') === 'print' ? url('invoices/print', ['id' => $id]) : url('invoices/view', ['id' => $id]));
    }

    /** Payment grid rows from the save dialog (payments[n][method|paid_at|amount|reference]). */
    private function paymentInput(): array
    {
        $rows = is_array($_POST['payments'] ?? null) ? array_values($_POST['payments']) : [];
        if (!$rows && input_dec('pay_amount') > 0) { // single-row form (older clients)
            $rows[] = ['amount' => input_dec('pay_amount'), 'method' => (string)input('pay_method', 'cash'), 'reference' => (string)input('pay_reference', ''), 'paid_at' => today()];
        }
        return $rows;
    }

    /** Catalogue for the invoice builder, with stock for the given branch. */
    private function catalog(int $shopId, int $branchId): array
    {
        $catalog = [
            'tailoring' => DB::all('SELECT id, name, code, price, tailor_rate, cutter_rate, measurements FROM tailoring_items WHERE shop_id = ? AND status = "active" ORDER BY name', [$shopId]),
            'materials' => DB::all('SELECT m.id, m.name, m.code, m.unit, m.selling_price AS price, COALESCE(sb.qty,0) AS stock FROM materials m
                                    LEFT JOIN stock_balances sb ON sb.item_type = "material" AND sb.item_id = m.id AND sb.branch_id = ?
                                    WHERE m.shop_id = ? AND m.status = "active" ORDER BY m.name', [$branchId, $shopId]),
            'readymade' => DB::all('SELECT r.id, CONCAT(r.name, IF(r.size IS NULL OR r.size = "", "", CONCAT(" (", r.size, ")"))) AS name, r.code, r.selling_price AS price, COALESCE(sb.qty,0) AS stock
                                    FROM readymade_items r LEFT JOIN stock_balances sb ON sb.item_type = "readymade" AND sb.item_id = r.id AND sb.branch_id = ?
                                    WHERE r.shop_id = ? AND r.status = "active" ORDER BY r.name', [$branchId, $shopId]),
            'rentout' => DB::all('SELECT id, CONCAT(name, IF(size IS NULL OR size = "", "", CONCAT(" (", size, ")"))) AS name, code, rent_price AS price, deposit FROM rentout_items
                                  WHERE shop_id = ? AND status = "active" ORDER BY name', [$shopId]),
        ];
        foreach ($catalog['tailoring'] as &$t) {
            $t['measurements'] = array_values(array_filter(array_map('trim', preg_split('/\R|,/', (string)$t['measurements']))));
        }
        unset($t);
        return $catalog;
    }

    private function loadOwned(): array
    {
        $this->authorize('orders.view');
        $inv = Tenant::owned('invoices', input_int('id'), true);
        return InvoiceService::load((int)$inv['id']);
    }

    public function view(): void
    {
        $d = $this->loadOwned();
        $inv = $d['invoice'];
        $d['history'] = ProductionService::history((int)$inv['id']);
        $d['rental_events'] = DB::all('SELECT e.*, u.name AS actor_name, ii.description FROM rental_events e JOIN invoice_items ii ON ii.id = e.invoice_item_id
                                       LEFT JOIN users u ON u.id = e.actor_id WHERE e.invoice_id = ? ORDER BY e.id DESC', [$inv['id']]);
        $d['custody'] = [];
        foreach ($d['items'] as $it) {
            if ($it['item_kind'] === 'rentout') {
                $d['custody'][$it['id']] = RentalService::custody((int)$it['id']);
            }
        }
        $d['statuses'] = ProductionService::statuses($this->shopId());
        $d['workers'] = ProductionService::workers($this->shopId());
        $d['sms_logs'] = DB::all('SELECT * FROM sms_logs WHERE invoice_id = ? ORDER BY id DESC LIMIT 10', [$inv['id']]);
        $d['children'] = DB::all('SELECT id, invoice_no, invoice_type, total, status FROM invoices WHERE parent_invoice_id = ?', [$inv['id']]);
        $d['sms_enabled'] = (bool)SmsService::settings($this->shopId())['enabled'];
        $d['title'] = $inv['invoice_no'];
        $this->render('invoices/view', $d);
    }

    public function print(): void
    {
        $d = $this->loadOwned();
        $d['shop'] = Tenant::shop();
        $d['title'] = $d['invoice']['invoice_no'];
        $size = (string)input('size', '');
        $d['size'] = in_array($size, ['a4', '80'], true) ? $size : (Tenant::pref('print_size', 'a4') === '80' ? '80' : 'a4');
        $d['custody'] = ['deposit_held' => 0.0, 'deposit_returned' => 0.0, 'nic_held' => (bool)$d['invoice']['nic_held']];
        foreach ($d['items'] as $it) {
            if ($it['item_kind'] === 'rentout') {
                $c = RentalService::custody((int)$it['id']);
                $d['custody']['deposit_held'] += $c['deposit_held'];
                $d['custody']['deposit_returned'] += $c['deposit_returned'];
            }
        }
        View::render('invoices/print', $d, 'blank');
    }

    public function edit(): void
    {
        $this->authorize('orders.edit');
        $d = $this->loadOwned();
        $inv = $d['invoice'];
        if ($inv['status'] !== 'active') {
            throw new DomainException('Cancelled invoices cannot be edited.');
        }
        $shopId = $this->shopId();
        $d['type'] = $inv['invoice_type'];
        $d['catalog'] = $this->catalog($shopId, (int)$inv['branch_id']);
        // Keep lines whose catalogue item was deactivated after billing editable.
        $map = ['tailoring' => ['tailoring', 'tailoring_items', 'name, code, price, measurements'], 'custom' => null,
                'rentout' => ['rentout', 'rentout_items', 'CONCAT(name, IF(size IS NULL OR size = "", "", CONCAT(" (", size, ")"))) AS name, code, rent_price AS price, deposit'],
                'readymade' => ['readymade', 'readymade_items', 'CONCAT(name, IF(size IS NULL OR size = "", "", CONCAT(" (", size, ")"))) AS name, code, selling_price AS price, 0 AS stock'],
                'material' => ['materials', 'materials', 'name, code, unit, selling_price AS price, 0 AS stock']];
        foreach ($d['items'] as $it) {
            $m = $map[$it['item_kind']] ?? null;
            if (!$m || !$it['ref_id'] || in_array((int)$it['ref_id'], array_map('intval', array_column($d['catalog'][$m[0]], 'id')), true)) {
                continue;
            }
            $row = DB::one('SELECT id, ' . $m[2] . ' FROM ' . $m[1] . ' WHERE id = ? AND shop_id = ?', [$it['ref_id'], $shopId]);
            if ($row) {
                if ($m[0] === 'tailoring') {
                    $row['measurements'] = array_values(array_filter(array_map('trim', preg_split('/\R|,/', (string)$row['measurements']))));
                }
                $row['name'] .= ' (inactive)';
                $d['catalog'][$m[0]][] = $row;
            }
        }
        $d['workers'] = ProductionService::workers($shopId);
        $d['staff'] = $d['workers'];
        $d['customer'] = $inv['customer_id'] ? ['id' => $inv['customer_id'], 'name' => $inv['customer_name'], 'mobile' => $inv['customer_mobile']] : null;
        $d['settled'] = [];
        foreach ($d['items'] as $it) {
            $d['settled'][$it['id']] = (int)DB::value('SELECT COUNT(*) FROM staff_settlement_items si JOIN staff_settlements s ON s.id = si.settlement_id WHERE si.invoice_item_id = ? AND s.status = "active"', [$it['id']]);
        }
        $d['title'] = 'Edit ' . $inv['invoice_no'];
        $this->render('invoices/edit', $d);
    }

    public function update(): void
    {
        $this->requirePost();
        $this->authorize('orders.edit');
        $inv = Tenant::owned('invoices', input_int('id'), true);
        InvoiceService::update((int)$inv['id'], [
            'customer_id' => input_int('customer_id') ?: $inv['customer_id'],
            'invoice_date' => input_date('invoice_date', $inv['invoice_date']),
            'delivery_date' => input_date('delivery_date'), 'fitting_date' => input_date('fitting_date'),
            'rent_date' => input_date('rent_date'), 'return_date' => input_date('return_date'),
            'salesperson_id' => input_int('salesperson_id'),
            'discount_type' => (string)input('discount_type', 'fixed'), 'discount_value' => input_dec('discount_value'),
            'notes' => trim((string)input('notes', '')), 'staff_notes' => trim((string)input('staff_notes', '')),
            'items' => is_array($_POST['items'] ?? null) ? $_POST['items'] : [],
            'materials' => is_array($_POST['materials'] ?? null) ? $_POST['materials'] : [],
        ]);
        flash('success', 'Invoice updated. Items, materials and stock were rebuilt.');
        redirect(url('invoices/view', ['id' => $inv['id']]));
    }

    public function delete(): void
    {
        $this->requirePost();
        $this->authorize('orders.delete');
        $inv = Tenant::owned('invoices', input_int('id'), true);
        $no = InvoiceService::delete((int)$inv['id'], trim((string)input('reason', '')));
        flash('success', 'Invoice ' . $no . ' was deleted.');
        redirect(url('invoices'));
    }

    /** Invoice-level NIC custody: action = received | returned. */
    public function nic(): void
    {
        $this->requirePost();
        $this->authorize('orders.status');
        $inv = Tenant::owned('invoices', input_int('id'), true);
        $action = (string)input('action');
        InvoiceService::setNic((int)$inv['id'], $action, trim((string)input('notes', '')));
        flash('success', $action === 'returned' ? 'NIC marked as returned to the customer.' : 'NIC marked as received.');
        redirect(url('invoices/view', ['id' => $inv['id']]));
    }

    public function cancel(): void
    {
        $this->requirePost();
        $this->authorize('orders.cancel');
        $inv = Tenant::owned('invoices', input_int('id'), true);
        InvoiceService::cancel((int)$inv['id'], trim((string)input('reason', '')));
        $paid = (float)DB::value('SELECT paid FROM invoices WHERE id = ?', [$inv['id']]);
        flash('success', 'Invoice cancelled. Stock and rental bookings were released.');
        if ($paid > 0) {
            flash('warning', 'This invoice still has ' . money($paid) . ' in receipts. Reverse the payments if money was refunded.');
        }
        redirect(url('invoices/view', ['id' => $inv['id']]));
    }

    public function payment(): void
    {
        $this->requirePost();
        $this->authorize('orders.payment');
        $inv = Tenant::owned('invoices', input_int('id'), true);
        $idem = preg_match('/^[a-f0-9]{32}$/', (string)input('_idem')) ? (string)input('_idem') : null;
        $rows = InvoiceService::paymentRows([['amount' => input_dec('amount'), 'method' => (string)input('method', 'cash'), 'reference' => (string)input('reference', ''), 'paid_at' => input_date('paid_at', today())]]);
        if (!$rows) {
            throw new DomainException('Payment amount must be greater than zero.');
        }
        PaymentService::add((int)$inv['id'], $rows[0]['amount'], $rows[0]['method'], $rows[0]['reference'], $rows[0]['paid_at'], $idem);
        flash('success', 'Payment of ' . money(input_dec('amount')) . ' recorded.');
        $sms = SmsService::settings($this->shopId());
        if ($sms['enabled'] && $sms['send_on_payment']) {
            [$ok, $msg] = SmsService::sendForInvoice((int)$inv['id']);
            flash($ok ? 'info' : 'warning', $msg);
        }
        redirect(url('invoices/view', ['id' => $inv['id']]));
    }

    public function reversePayment(): void
    {
        $this->requirePost();
        $this->authorize('payments.cancel');
        $pay = DB::one('SELECT * FROM invoice_payments WHERE id = ? AND shop_id = ?', [input_int('payment_id'), $this->shopId()]);
        if (!$pay || !Tenant::branchAllowed($pay['branch_id'])) {
            View::abort(404);
        }
        PaymentService::reverse((int)$pay['id'], trim((string)input('reason', '')));
        flash('success', 'Payment reversed.');
        redirect(url('invoices/view', ['id' => $pay['invoice_id']]));
    }

    public function sms(): void
    {
        $this->requirePost();
        $this->authorize('sms.manage', 'orders.edit');
        $inv = Tenant::owned('invoices', input_int('id'), true);
        [$ok, $msg] = SmsService::sendForInvoice((int)$inv['id'], true);
        flash($ok ? 'success' : 'error', $msg);
        redirect(url('invoices/view', ['id' => $inv['id']]));
    }
}
