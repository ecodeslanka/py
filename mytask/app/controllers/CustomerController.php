<?php
class CustomerController
{
    private function find(array $t, string $id): array
    {
        $c = row('SELECT * FROM customers WHERE id=? AND tenant_id=? AND deleted_at IS NULL', [(int) $id, $t['id']]);
        if (!$c) abort(404, 'Customer not found.');
        return $c;
    }

    public function index(): void
    {
        $t = require_tenant('customers.view');
        $sql = 'SELECT c.*, (SELECT COUNT(*) FROM bookings b WHERE b.customer_id=c.id AND b.deleted_at IS NULL) visits,
                       (SELECT MAX(start_at) FROM bookings b WHERE b.customer_id=c.id AND b.deleted_at IS NULL) last_visit,
                       (SELECT COALESCE(SUM(amount),0) FROM payments p WHERE p.customer_id=c.id AND p.type<>"refund") spent
                FROM customers c WHERE c.tenant_id=? AND c.deleted_at IS NULL';
        $p = [$t['id']];
        if ($s = trim((string) input('q'))) { $sql .= ' AND (c.name LIKE ? OR c.phone LIKE ? OR c.email LIKE ?)'; array_push($p, "%$s%", "%$s%", "%$s%"); }
        if ($tag = trim((string) input('tag'))) { $sql .= ' AND c.tags LIKE ?'; $p[] = "%$tag%"; }
        $sql .= ' ORDER BY ' . (input('sort') === 'name' ? 'c.name' : 'c.id DESC');
        if (input('export') && can('customers.export')) {
            $this->csv('customers.csv', ['Name', 'Phone', 'Email', 'Tags', 'Visits', 'Last visit', 'Spent', 'Created'],
                array_map(fn($c) => [$c['name'], $c['phone'], $c['email'], $c['tags'], $c['visits'], $c['last_visit'] ? local($c['last_visit'], 'Y-m-d') : '', $c['spent'], $c['created_at']], rows($sql, $p)));
        }
        render('app/customers/index', ['title' => term('customers', 'Customers'), 'page' => paginate($sql, $p, 30)]);
    }

    public static function csvOut(string $name, array $head, array $rows): never
    {
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $name . '"');
        $out = fopen('php://output', 'w');
        fwrite($out, "\xEF\xBB\xBF");
        fputcsv($out, $head);
        foreach ($rows as $r) fputcsv($out, array_map(fn($v) => is_string($v) && preg_match('/^[=+\-@]/', $v) ? "'" . $v : $v, $r)); // CSV injection guard
        fclose($out);
        exit;
    }
    private function csv(string $name, array $head, array $rows): never { self::csvOut($name, $head, $rows); }

    public function form(?string $id = null): void
    {
        $t = require_tenant($id ? 'customers.edit' : 'customers.create');
        $c = $id ? $this->find($t, $id) : null;
        if (method() === 'POST') {
            require_writable();
            $data = ['name' => trim((string) input('name')), 'phone' => normalize_phone((string) input('phone')) ?: null, 'email' => input('email') ?: null,
                'preferred_contact' => in_array(input('preferred_contact'), ['whatsapp', 'sms', 'email', 'phone'], true) ? input('preferred_contact') : 'whatsapp',
                'notes' => input('notes'), 'tags' => input('tags')];
            if (can('customers.sensitive')) $data['sensitive_notes'] = input('sensitive_notes');
            if (mb_strlen($data['name']) < 2) { keep_old(); flash('error', 'Name is required.'); back(); }
            if ($data['email'] && !valid_email($data['email'])) { keep_old(); flash('error', 'Email looks invalid.'); back(); }
            if (!$c && $data['phone'] && ($dup = val('SELECT id FROM customers WHERE tenant_id=? AND phone=? AND deleted_at IS NULL', [$t['id'], $data['phone']]))) {
                flash('warn', 'A customer with this phone already exists.'); redirect('/app/customers/' . $dup);
            }
            if ($c) { update('customers', $data, 'id=? AND tenant_id=?', [$c['id'], $t['id']]); $cid = (int) $c['id']; }
            else { $data['tenant_id'] = $t['id']; $data['source'] = 'manual'; $cid = insert('customers', $data); }
            foreach (['transactional', 'marketing'] as $purpose) {
                $want = checkbox('consent_' . $purpose);
                if ($want !== (int) NotificationService::hasConsent((int) $t['id'], $cid, $purpose)) BookingService::recordConsent((int) $t['id'], $cid, $purpose, (bool) $want, 'staff');
            }
            audit($c ? 'customer.updated' : 'customer.created', 'customer', $cid);
            clear_old();
            flash('success', 'Saved.');
            redirect('/app/customers/' . $cid);
        }
        $consents = [];
        if ($c) foreach (['transactional', 'marketing'] as $p) $consents[$p] = NotificationService::hasConsent((int) $t['id'], (int) $c['id'], $p);
        render('app/customers/form', ['title' => $c ? 'Edit ' . $c['name'] : 'New ' . strtolower(term('customer', 'customer')), 'c' => $c, 'consents' => $consents]);
    }

    public function show(string $id): void
    {
        $t = require_tenant('customers.view');
        $c = $this->find($t, $id);
        $tid = (int) $t['id'];
        render('app/customers/show', ['title' => $c['name'], 'c' => $c,
            'bookings' => rows('SELECT b.*, s.name staff_name, (SELECT GROUP_CONCAT(name SEPARATOR ", ") FROM booking_items i WHERE i.booking_id=b.id) items FROM bookings b LEFT JOIN staff s ON s.id=b.staff_id WHERE b.customer_id=? AND b.tenant_id=? AND b.deleted_at IS NULL ORDER BY b.start_at DESC', [$c['id'], $tid]),
            'payments' => rows('SELECT p.*, b.reference booking_ref FROM payments p LEFT JOIN bookings b ON b.id=p.booking_id WHERE p.customer_id=? AND p.tenant_id=? ORDER BY p.received_at DESC', [$c['id'], $tid]),
            'notes' => rows('SELECT n.*, u.name author FROM customer_notes n LEFT JOIN users u ON u.id=n.created_by WHERE n.customer_id=? AND n.tenant_id=? ORDER BY n.id DESC', [$c['id'], $tid]),
            'consents' => rows('SELECT * FROM customer_consents WHERE customer_id=? AND tenant_id=? ORDER BY id DESC LIMIT 20', [$c['id'], $tid]),
            'enquiries' => module_on('enquiries') ? rows('SELECT * FROM enquiries WHERE customer_id=? AND tenant_id=? ORDER BY id DESC', [$c['id'], $tid]) : [],
            'reviews' => rows('SELECT * FROM reviews WHERE customer_id=? AND tenant_id=? ORDER BY id DESC', [$c['id'], $tid])]);
    }

    public function note(string $id): void
    {
        $t = require_tenant('customers.edit');
        $c = $this->find($t, $id);
        if ($n = trim((string) input('note'))) insert('customer_notes', ['tenant_id' => $t['id'], 'customer_id' => $c['id'], 'note' => $n, 'is_treatment' => checkbox('is_treatment'), 'created_by' => current_user()['id']]);
        redirect('/app/customers/' . $c['id']);
    }

    /** Personal data export (data portability). */
    public function export(string $id): void
    {
        $t = require_tenant('customers.export');
        $c = $this->find($t, $id);
        audit('customer.exported', 'customer', (int) $c['id']);
        header('Content-Type: application/json');
        header('Content-Disposition: attachment; filename="customer-' . $c['id'] . '.json"');
        echo json_encode(['customer' => $c,
            'bookings' => rows('SELECT reference, status, start_at, end_at, total, amount_paid, venue FROM bookings WHERE customer_id=? AND tenant_id=?', [$c['id'], $t['id']]),
            'payments' => rows('SELECT receipt_no, amount, method, received_at FROM payments WHERE customer_id=? AND tenant_id=?', [$c['id'], $t['id']]),
            'consents' => rows('SELECT purpose, channel, granted, source, created_at FROM customer_consents WHERE customer_id=? AND tenant_id=?', [$c['id'], $t['id']]),
            'reviews' => rows('SELECT rating, review_text, status, created_at FROM reviews WHERE customer_id=? AND tenant_id=?', [$c['id'], $t['id']])], JSON_PRETTY_PRINT);
        exit;
    }

    /** Soft-delete + anonymise personal data while keeping financial history. */
    public function delete(string $id): void
    {
        $t = require_tenant('customers.delete');
        $c = $this->find($t, $id);
        update('customers', ['name' => 'Deleted customer', 'phone' => null, 'email' => null, 'notes' => null, 'sensitive_notes' => null, 'tags' => null, 'deleted_at' => now_utc()], 'id=? AND tenant_id=?', [$c['id'], $t['id']]);
        audit('customer.deleted', 'customer', (int) $c['id']);
        flash('success', 'Customer removed and personal details anonymised.');
        redirect('/app/customers');
    }
}
