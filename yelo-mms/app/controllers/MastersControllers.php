<?php
declare(strict_types=1);

// All master-data screens are config-driven CRUD controllers.
// They share this one file; the autoloader in bootstrap.php falls back to it.

final class BranchesController extends CrudController
{
    protected function config(): array
    {
        return [
            'table' => 'branches', 'module' => 'branches', 'route' => 'branches', 'title' => 'Branches', 'singular' => 'Branch',
            'order' => 't.code', 'search' => ['code', 'name', 'address'],
            'fields' => [
                'code' => ['label' => 'Code', 'required' => true, 'unique' => true, 'max' => 30, 'list' => true],
                'name' => ['label' => 'Name', 'required' => true, 'max' => 150, 'list' => true, 'span' => 2],
                'email' => ['label' => 'Email', 'type' => 'email', 'max' => 150, 'list' => true],
                'address' => ['label' => 'Address', 'max' => 255, 'span' => 2, 'list' => true],
                'contact1' => ['label' => 'Contact 1', 'max' => 30, 'list' => true],
                'contact2' => ['label' => 'Contact 2', 'max' => 30],
            ],
            'in_use' => [
                ['SELECT COUNT(*) FROM routes WHERE branch_id=? AND deleted_at IS NULL', 'This branch has routes and cannot be deleted.'],
                ['SELECT COUNT(*) FROM users WHERE branch_id=? AND deleted_at IS NULL', 'This branch has users and cannot be deleted.'],
            ],
        ];
    }
}

final class CategoriesController extends CrudController
{
    protected function config(): array
    {
        return [
            'table' => 'categories', 'module' => 'categories', 'route' => 'categories', 'title' => 'Categories', 'singular' => 'Category',
            'order' => 't.code', 'search' => ['code', 'name'],
            'list_sql' => 'SELECT t.*, (SELECT COUNT(*) FROM items i WHERE i.category_id=t.id AND i.deleted_at IS NULL) item_count FROM categories t WHERE 1=1',
            'columns' => ['code' => 'Code', 'name' => 'Name', 'item_count' => ['label' => 'Items', 'type' => 'number']],
            'fields' => [
                'code' => ['label' => 'Code', 'required' => true, 'unique' => true, 'max' => 30, 'help' => 'Used as the item code prefix, e.g. RG → RG-0001'],
                'name' => ['label' => 'Name', 'required' => true, 'max' => 150, 'span' => 2],
            ],
            'in_use' => [['SELECT COUNT(*) FROM items WHERE category_id=? AND deleted_at IS NULL', 'This category has items and cannot be deleted.']],
        ];
    }
}

final class PlansController extends CrudController
{
    protected function config(): array
    {
        return [
            'table' => 'plans', 'module' => 'plans', 'route' => 'plans', 'title' => 'Plans', 'singular' => 'Plan',
            'order' => 't.plan_code', 'search' => ['plan_code'],
            'fields' => [
                'plan_code' => ['label' => 'Plan code', 'required' => true, 'unique' => true, 'max' => 30, 'list' => true],
                'installment_value' => ['label' => 'Instalment value', 'type' => 'decimal', 'required' => true, 'list' => true, 'attrs' => 'data-plan-calc'],
                'repayment_count' => ['label' => 'Repayment count', 'type' => 'number', 'required' => true, 'list' => true, 'attrs' => 'data-plan-calc'],
                'total_amount' => ['label' => 'Total amount', 'type' => 'decimal', 'readonly' => true, 'list' => true, 'help' => 'Instalment × count, calculated'],
            ],
            'in_use' => [['SELECT COUNT(*) FROM samples WHERE plan_id=? AND deleted_at IS NULL', 'This plan is used by samples and cannot be deleted.']],
            'form_script' => '<script>document.addEventListener("input",e=>{if(!e.target.matches("[data-plan-calc]"))return;const v=parseFloat(document.getElementById("f_installment_value").value)||0,c=parseInt(document.getElementById("f_repayment_count").value)||0;document.getElementById("f_total_amount").value=(v*c).toFixed(2);});</script>',
        ];
    }

    protected function beforeSave(array $d, ?array $old, array &$errors): array
    {
        if (isset($d['repayment_count']) && (int)$d['repayment_count'] < 1) {
            $errors['repayment_count'] = 'Repayment count must be at least 1.';
        }
        $d['total_amount'] = round((float)($d['installment_value'] ?? 0) * (int)($d['repayment_count'] ?? 0), 2);
        return $d;
    }
}

final class RoutesController extends CrudController
{
    protected function config(): array
    {
        return [
            'table' => 'routes', 'module' => 'routes', 'route' => 'routes', 'title' => 'Routes', 'singular' => 'Route',
            'order' => 't.route_code', 'search' => ['route_code', 'route_name'],
            'list_sql' => "SELECT t.*, b.name branch, CONCAT(r.employee_code,' ',r.employee_name) rep, CONCAT(d.employee_code,' ',d.employee_name) driver,
                (SELECT COUNT(*) FROM customers c WHERE c.route_id=t.id AND c.deleted_at IS NULL) customers
                FROM routes t LEFT JOIN branches b ON b.id=t.branch_id LEFT JOIN employees r ON r.id=t.default_rep_id LEFT JOIN employees d ON d.id=t.default_driver_id WHERE 1=1",
            'columns' => ['route_code' => 'Code', 'route_name' => 'Route name', 'branch' => 'Branch', 'rep' => 'Default rep', 'driver' => 'Default driver', 'customers' => ['label' => 'Customers', 'type' => 'number']],
            'filters' => ['branch_id' => ['label' => 'Branch', 'options' => 'branches']],
            'fields' => [
                'route_code' => ['label' => 'Route code', 'required' => true, 'unique' => true, 'max' => 30],
                'route_name' => ['label' => 'Route name', 'required' => true, 'max' => 150, 'span' => 2],
                'branch_id' => ['label' => 'Branch', 'type' => 'select', 'options' => 'branches'],
                'default_rep_id' => ['label' => 'Default sales rep', 'type' => 'select', 'options' => 'reps'],
                'default_driver_id' => ['label' => 'Default driver', 'type' => 'select', 'options' => 'drivers'],
            ],
            'in_use' => [
                ['SELECT COUNT(*) FROM customers WHERE route_id=? AND deleted_at IS NULL', 'This route has customers and cannot be deleted.'],
                ['SELECT COUNT(*) FROM order_sheets WHERE route_id=? AND deleted_at IS NULL', 'This route has order sheets and cannot be deleted.'],
                ['SELECT COUNT(*) FROM batch_locations WHERE route_id=? AND (qty_good>0 OR qty_damaged>0)', 'This route still holds stock and cannot be deleted.'],
            ],
        ];
    }
}

final class EmployeesController extends CrudController
{
    protected function config(): array
    {
        return [
            'table' => 'employees', 'module' => 'employees', 'route' => 'employees', 'title' => 'Employees', 'singular' => 'Employee',
            'order' => 't.employee_code', 'search' => ['employee_code', 'employee_name', 'phone', 'nic'],
            'filters' => ['employee_type' => ['label' => 'Type', 'options' => ['Sales Representative' => 'Sales Representative', 'Driver' => 'Driver']], 'is_active' => ['label' => 'Status', 'options' => [1 => 'Active', 0 => 'Inactive']]],
            'fields' => [
                'employee_type' => ['label' => 'Type', 'type' => 'select', 'required' => true, 'options' => ['Sales Representative' => 'Sales Representative', 'Driver' => 'Driver'], 'list' => true, 'locked' => true],
                'employee_code' => ['label' => 'Code', 'readonly' => true, 'list' => true, 'help' => 'Generated on save (SR0001 / DR0001) and locked'],
                'employee_name' => ['label' => 'Name', 'required' => true, 'max' => 150, 'list' => true, 'span' => 2],
                'phone' => ['label' => 'Phone', 'max' => 30, 'list' => true],
                'nic' => ['label' => 'NIC', 'max' => 20, 'list' => true, 'pattern' => '/^([0-9]{9}[VvXx]|[0-9]{12})$/', 'pattern_msg' => 'NIC must be 9 digits + V/X or 12 digits.'],
                'is_active' => ['label' => 'Active', 'type' => 'checkbox', 'default' => 1, 'list' => true],
            ],
        ];
    }

    protected function beforeSave(array $d, ?array $old, array &$errors): array
    {
        if (!$old) {
            $d['employee_code'] = CodeService::employee((string)($d['employee_type'] ?? 'Sales Representative'));
        }
        return $d;
    }

    public function delete(): void
    {
        $id = input_int('id');
        if ((int)DB::val('SELECT COUNT(*) FROM routes WHERE (default_rep_id=? OR default_driver_id=?) AND deleted_at IS NULL', [$id, $id]) > 0) {
            Auth::authorize('employees.delete');
            flash('error', 'This employee is a default on a route. Change the route first.');
            back();
        }
        if ((int)DB::val('SELECT COUNT(*) FROM customer_samples WHERE (driver_id=? OR representative_id=?) AND is_removed=0', [$id, $id]) > 0) {
            Auth::authorize('employees.delete');
            flash('error', 'This employee has placed samples. Deactivate instead of deleting.');
            back();
        }
        parent::delete();
    }
}

final class CustomersController extends CrudController
{
    protected function config(): array
    {
        return [
            'table' => 'customers', 'module' => 'customers', 'route' => 'customers', 'title' => 'Customers', 'singular' => 'Customer', 'import' => true,
            'order' => 'r.route_code, t.customer_code', 'search' => ['customer_code', 'customer_name', 'phone1', 'nic', 'address'],
            'list_sql' => "SELECT t.*, CONCAT(r.route_code,' - ',r.route_name) route,
                (SELECT COUNT(*) FROM customer_samples cs WHERE cs.customer_id=t.id AND cs.is_removed=0) samples
                FROM customers t JOIN routes r ON r.id=t.route_id WHERE 1=1",
            'columns' => ['customer_code' => 'Code', 'customer_name' => 'Name', 'route' => 'Route', 'phone1' => 'Phone', 'nic' => ['label' => 'NIC', 'class' => 'hide-md'], 'address' => ['label' => 'Address', 'class' => 'hide-md'], 'samples' => ['label' => 'Samples', 'type' => 'number'], 'is_active' => ['label' => 'Status', 'type' => 'active']],
            'filters' => ['route_id' => ['label' => 'Route', 'options' => 'routes'], 'is_active' => ['label' => 'Status', 'options' => [1 => 'Active', 0 => 'Inactive']]],
            'fields' => [
                'route_id' => ['label' => 'Route', 'type' => 'select', 'options' => 'routes', 'required' => true, 'resolve' => 'SELECT id FROM routes WHERE route_code=? AND deleted_at IS NULL'],
                'customer_code' => ['label' => 'Customer code', 'required' => true, 'unique' => true, 'unique_with' => ['route_id'], 'max' => 40],
                'customer_name' => ['label' => 'Customer name', 'required' => true, 'max' => 200, 'span' => 2],
                'phone1' => ['label' => 'Phone 1', 'max' => 30],
                'phone2' => ['label' => 'Phone 2', 'max' => 30],
                'nic' => ['label' => 'NIC', 'max' => 20, 'pattern' => '/^([0-9]{9}[VvXx]|[0-9]{12})$/', 'pattern_msg' => 'NIC must be 9 digits + V/X or 12 digits.'],
                'is_active' => ['label' => 'Active', 'type' => 'checkbox', 'default' => 1],
                'address' => ['label' => 'Address', 'type' => 'textarea', 'max' => 255, 'span' => 4],
            ],
            'in_use' => [
                ['SELECT COUNT(*) FROM customer_samples WHERE customer_id=? AND is_removed=0', 'This customer has samples and cannot be deleted.'],
                ['SELECT COUNT(*) FROM sales_orders WHERE customer_id=? AND deleted_at IS NULL', 'This customer has sales orders and cannot be deleted.'],
            ],
        ];
    }
}

final class SuppliersController extends CrudController
{
    protected function config(): array
    {
        return [
            'table' => 'suppliers', 'module' => 'suppliers', 'route' => 'suppliers', 'title' => 'Suppliers', 'singular' => 'Supplier', 'group' => 'Purchasing', 'import' => true,
            'order' => 't.supplier_name', 'search' => ['supplier_code', 'supplier_name', 'contact_person', 'contact1', 'email'],
            'list_sql' => "SELECT t.*, (SELECT balance_after FROM supplier_ledger l WHERE l.supplier_id=t.id ORDER BY l.id DESC LIMIT 1) balance FROM suppliers t WHERE 1=1",
            'columns' => ['supplier_code' => 'Code', 'supplier_name' => ['label' => 'Name', 'render' => fn($r) => '<a href="' . e(url('suppliers/show', ['id' => $r['id']])) . '">' . e($r['supplier_name']) . '</a>'], 'contact_person' => 'Contact person', 'contact1' => 'Phone', 'credit_days' => ['label' => 'Credit days', 'type' => 'number'], 'balance' => ['label' => 'Payable', 'type' => 'money', 'perm' => 'supplier_ledger.view'], 'is_active' => ['label' => 'Status', 'type' => 'active']],
            'filters' => ['is_active' => ['label' => 'Status', 'options' => [1 => 'Active', 0 => 'Inactive']]],
            'row_actions' => fn($r) => '<a class="icon-btn" title="Profile" href="' . e(url('suppliers/show', ['id' => $r['id']])) . '">' . icon('eye') . '</a>',
            'fields' => [
                'supplier_code' => ['label' => 'Supplier code', 'readonly' => true, 'help' => 'Generated on save (SUP-0001)', 'section' => 'Basic'],
                'supplier_name' => ['label' => 'Supplier name', 'required' => true, 'max' => 200, 'span' => 2],
                'contact_person' => ['label' => 'Contact person', 'max' => 150],
                'address' => ['label' => 'Address', 'max' => 255, 'span' => 2, 'section' => 'Contact'],
                'contact1' => ['label' => 'Phone 1', 'max' => 30],
                'contact2' => ['label' => 'Phone 2', 'max' => 30],
                'email' => ['label' => 'Email', 'type' => 'email', 'max' => 150, 'span' => 2],
                'br_no' => ['label' => 'BR number', 'max' => 50, 'section' => 'Tax and legal'],
                'vat_no' => ['label' => 'VAT / TIN number', 'max' => 50],
                'credit_days' => ['label' => 'Credit days', 'type' => 'number', 'section' => 'Credit'],
                'credit_limit' => ['label' => 'Credit limit', 'type' => 'decimal'],
                'opening_balance' => ['label' => 'Opening balance (payable)', 'type' => 'decimal', 'locked' => true, 'help' => 'Posted to the ledger once, on first save'],
                'opening_date' => ['label' => 'Opening date', 'type' => 'date', 'locked' => true],
                'bank_name' => ['label' => 'Bank', 'max' => 100, 'section' => 'Bank'],
                'bank_branch' => ['label' => 'Branch', 'max' => 100],
                'account_name' => ['label' => 'Account name', 'max' => 150],
                'account_no' => ['label' => 'Account number', 'max' => 50],
                'is_active' => ['label' => 'Active', 'type' => 'checkbox', 'default' => 1],
            ],
            'in_use' => [
                ['SELECT COUNT(*) FROM grns WHERE supplier_id=? AND deleted_at IS NULL', 'This supplier has GRNs and cannot be deleted. Deactivate it instead.'],
                ['SELECT COUNT(*) FROM supplier_payments WHERE supplier_id=? AND deleted_at IS NULL', 'This supplier has payments and cannot be deleted. Deactivate it instead.'],
            ],
        ];
    }

    protected function beforeSave(array $d, ?array $old, array &$errors): array
    {
        if (!$old) {
            $d['supplier_code'] = CodeService::next('suppliers', 'supplier_code', 'SUP-', 4);
        }
        return $d;
    }

    protected function afterSave(int $id, array $d, ?array $old): void
    {
        if (!$old && (float)($d['opening_balance'] ?? 0) > 0) {
            DB::tx(fn() => SupplierService::entry($id, $d['opening_date'] ?: today(), 'opening', null, 'Opening', 0, (float)$d['opening_balance'], 'Opening balance'));
        }
    }

    public function show(): void
    {
        Auth::authorize('suppliers.view');
        $s = $this->find(input_int('id'));
        $tab = (string)input('tab', 'details');
        $data = [];
        switch ($tab) {
            case 'grns':
                $data = DB::all('SELECT * FROM grns WHERE supplier_id=? AND deleted_at IS NULL ORDER BY grn_date DESC, id DESC LIMIT 500', [$s['id']]);
                break;
            case 'items':
                $data = DB::all('SELECT i.item_code, i.item_name, MAX(g.grn_date) last_date, SUM(gi.qty) qty,
                    (SELECT gi2.purchase_price FROM grn_items gi2 JOIN grns g2 ON g2.id=gi2.grn_id WHERE gi2.item_id=i.id AND g2.supplier_id=? AND g2.status=\'posted\' ORDER BY g2.grn_date DESC, gi2.id DESC LIMIT 1) last_price
                    FROM grn_items gi JOIN grns g ON g.id=gi.grn_id JOIN items i ON i.id=gi.item_id WHERE g.supplier_id=? AND g.status=\'posted\' GROUP BY i.id ORDER BY i.item_code', [$s['id'], $s['id']]);
                break;
            case 'returns':
                $data = DB::all('SELECT * FROM supplier_returns WHERE supplier_id=? AND deleted_at IS NULL ORDER BY return_date DESC', [$s['id']]);
                break;
            case 'payments':
                $data = DB::all('SELECT * FROM supplier_payments WHERE supplier_id=? AND deleted_at IS NULL ORDER BY payment_date DESC', [$s['id']]);
                break;
            case 'ledger':
                if (!Auth::can('supplier_ledger.view')) {
                    abort(403);
                }
                $data = DB::all('SELECT * FROM supplier_ledger WHERE supplier_id=? ORDER BY id', [$s['id']]);
                break;
        }
        $summary = [
            'balance' => SupplierService::balance((int)$s['id']),
            'grns' => (int)DB::val("SELECT COUNT(*) FROM grns WHERE supplier_id=? AND status='posted'", [$s['id']]),
            'overdue' => (float)DB::val("SELECT COALESCE(SUM(balance_amount),0) FROM grns WHERE supplier_id=? AND status='posted' AND balance_amount>0 AND due_date < CURDATE()", [$s['id']]),
        ];
        view('purchasing/supplier_show', ['s' => $s, 'tab' => $tab, 'data' => $data, 'summary' => $summary, 'title' => $s['supplier_name']]);
    }
}
