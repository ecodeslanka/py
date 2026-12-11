<?php
declare(strict_types=1);

final class CustomersController extends Controller
{
    public function index(): void
    {
        $this->authorize('customers.view');
        $q = trim((string)input('q', ''));
        $where = 'shop_id = ?';
        $params = [$this->shopId()];
        if ($q !== '') {
            $where .= ' AND (name LIKE ? OR mobile LIKE ? OR nic LIKE ?)';
            $like = '%' . $q . '%';
            array_push($params, $like, $like, $like);
        }
        $p = paginate((int)DB::value("SELECT COUNT(*) FROM customers WHERE $where", $params));
        $rows = DB::all(
            "SELECT c.*, (SELECT COUNT(*) FROM invoices i WHERE i.customer_id = c.id AND i.status = 'active') AS invoices,
                    (SELECT COALESCE(SUM(balance),0) FROM invoices i WHERE i.customer_id = c.id AND i.status = 'active') AS balance
             FROM customers c WHERE $where ORDER BY c.id DESC LIMIT {$p['per']} OFFSET {$p['offset']}",
            $params
        );
        $this->render('customers/index', ['title' => 'Customers', 'rows' => $rows, 'p' => $p, 'q' => $q]);
    }

    public function create(): void
    {
        $this->authorize('customers.add');
        $this->render('customers/form', ['title' => 'New Customer', 'c' => []]);
    }

    public function edit(): void
    {
        $this->authorize('customers.edit');
        $c = Tenant::owned('customers', input_int('id'));
        $this->render('customers/form', ['title' => 'Edit Customer', 'c' => $c]);
    }

    private function validated(): array
    {
        $d = [
            'name' => trim((string)input('name')),
            'mobile' => trim((string)input('mobile')) ?: null,
            'nic' => strtoupper(trim((string)input('nic'))) ?: null,
            'email' => trim((string)input('email')) ?: null,
            'address' => trim((string)input('address')) ?: null,
            'notes' => trim((string)input('notes')) ?: null,
            'birthday' => input_date('birthday'),
        ];
        if ($d['name'] === '' || mb_strlen($d['name']) > 150) {
            throw new DomainException('Customer name is required.');
        }
        if ($d['mobile'] && !Nic::validMobile($d['mobile'])) {
            throw new DomainException('Enter a valid Sri Lankan mobile number (e.g. 0771234567).');
        }
        if ($d['nic']) {
            if (!Nic::valid($d['nic'])) {
                throw new DomainException('NIC number is not valid (old: 9 digits + V/X, new: 12 digits).');
            }
            $d['birthday'] = $d['birthday'] ?: Nic::birthday($d['nic']);
        }
        if ($d['email'] && !filter_var($d['email'], FILTER_VALIDATE_EMAIL)) {
            throw new DomainException('Email address is not valid.');
        }
        return $d;
    }

    public function save(): void
    {
        $this->requirePost();
        $id = input_int('id');
        $d = $this->validated();
        if ($id) {
            $this->authorize('customers.edit');
            Tenant::owned('customers', $id);
            DB::update('customers', $d + ['updated_at' => now()], 'id = ? AND shop_id = ?', [$id, $this->shopId()]);
            Audit::log('customer.updated', 'customer', $id);
            flash('success', 'Customer updated.');
        } else {
            $this->authorize('customers.add');
            $id = DB::insert('customers', $d + ['shop_id' => $this->shopId(), 'created_by' => Auth::id(), 'created_at' => now()]);
            flash('success', 'Customer added.');
        }
        redirect(url('customers/view', ['id' => $id]));
    }

    public function view(): void
    {
        $this->authorize('customers.view');
        $c = Tenant::owned('customers', input_int('id'));
        $b = Tenant::branchIds();
        $invoices = DB::all(
            'SELECT * FROM invoices WHERE customer_id = ? AND shop_id = ? AND branch_id IN ' . DB::in($b) . ' ORDER BY id DESC LIMIT 100',
            array_merge([$c['id'], $this->shopId()], $b)
        );
        $last = DB::all(
            'SELECT ii.description, ii.created_at, m.name, m.value FROM invoice_item_measurements m JOIN invoice_items ii ON ii.id = m.invoice_item_id
             JOIN invoices i ON i.id = ii.invoice_id WHERE i.customer_id = ? AND i.shop_id = ? ORDER BY ii.id DESC, m.id LIMIT 60',
            [$c['id'], $this->shopId()]
        );
        $this->render('customers/view', ['title' => $c['name'], 'c' => $c, 'invoices' => $invoices, 'measurements' => $last]);
    }

    public function delete(): void
    {
        $this->requirePost();
        $this->authorize('customers.delete');
        $c = Tenant::owned('customers', input_int('id'));
        if (DB::value('SELECT id FROM invoices WHERE customer_id = ? LIMIT 1', [$c['id']])) {
            throw new DomainException('This customer has invoices and cannot be deleted.');
        }
        DB::run('DELETE FROM customers WHERE id = ? AND shop_id = ?', [$c['id'], $this->shopId()]);
        Audit::log('customer.deleted', 'customer', (int)$c['id'], ['name' => $c['name']]);
        flash('success', 'Customer deleted.');
        redirect(url('customers'));
    }

    /** JSON search for the invoice form. */
    public function search(): void
    {
        if (!can('customers.view') && !can('orders.add')) {
            json_out(['error' => 'Forbidden'], 403);
        }
        $q = trim((string)input('q', ''));
        if (mb_strlen($q) < 2) {
            json_out([]);
        }
        $like = '%' . $q . '%';
        $rows = DB::all('SELECT id, name, mobile, nic FROM customers WHERE shop_id = ? AND (name LIKE ? OR mobile LIKE ? OR nic LIKE ?) ORDER BY name LIMIT 12',
            [$this->shopId(), $like, $like, $like]);
        foreach ($rows as &$r) {
            $r['nic'] = mask_nic($r['nic']);
        }
        json_out($rows);
    }

    /** JSON quick-add from the invoice form. */
    public function quick(): void
    {
        $this->requirePost();
        if (!can('customers.add')) {
            json_out(['error' => 'You do not have permission to add customers.'], 403);
        }
        $d = $this->validated();
        $id = DB::insert('customers', $d + ['shop_id' => $this->shopId(), 'created_by' => Auth::id(), 'created_at' => now()]);
        json_out(['id' => $id, 'name' => $d['name'], 'mobile' => $d['mobile'], 'nic' => $d['nic']]);
    }

    public function nic(): void
    {
        $nic = (string)input('nic', '');
        $p = Nic::parse($nic);
        json_out($p ? ['valid' => true, 'birthday' => Nic::birthday($nic), 'gender' => $p['gender']] : ['valid' => false]);
    }
}
