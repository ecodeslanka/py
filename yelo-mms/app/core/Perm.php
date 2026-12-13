<?php
declare(strict_types=1);

/** Permission matrix: module => [label, group, allowed actions]. Names are module.action */
final class Perm
{
    public const ACTIONS = [
        'view' => 'View', 'create' => 'Create', 'edit' => 'Edit', 'delete' => 'Delete',
        'approve' => 'Approve', 'reverse' => 'Reverse', 'export' => 'Export', 'price' => 'Price', 'select' => 'Select',
    ];

    public static function modules(): array
    {
        $crud = ['view', 'create', 'edit', 'delete', 'export'];
        return [
            'dashboard' => ['Dashboard', 'General', ['view']],
            'branches' => ['Branches', 'Master data', $crud],
            'categories' => ['Categories', 'Master data', $crud],
            'items' => ['Items', 'Master data', array_merge($crud, ['price'])],
            'pricing' => ['Pricing', 'Master data', ['view', 'edit']],
            'plans' => ['Plans', 'Master data', $crud],
            'routes' => ['Routes', 'Master data', $crud],
            'employees' => ['Employees', 'Master data', $crud],
            'customers' => ['Customers', 'Master data', $crud],
            'suppliers' => ['Suppliers', 'Purchasing', $crud],
            'purchase_orders' => ['Purchase orders', 'Purchasing', array_merge($crud, ['approve'])],
            'grn' => ['GRN', 'Purchasing', array_merge($crud, ['approve', 'reverse'])],
            'item_batches' => ['Item batches', 'Stock', ['view', 'select', 'price', 'export']],
            'item_movements' => ['Item movements', 'Stock', ['view', 'export']],
            'price_log' => ['Price log', 'Stock', ['view', 'export', 'approve']],
            'supplier_returns' => ['Supplier returns', 'Purchasing', array_merge($crud, ['approve'])],
            'supplier_payments' => ['Supplier payments', 'Purchasing', $crud],
            'supplier_ledger' => ['Supplier ledger', 'Purchasing', ['view', 'export']],
            'opening_stock' => ['Opening stock', 'Stock', ['view', 'create', 'edit', 'delete']],
            'stock_adjustment' => ['Stock adjustment', 'Stock', ['view', 'create', 'edit', 'delete']],
            'stock_ledger' => ['Stock ledger', 'Stock', ['view', 'export']],
            'samples' => ['Samples', 'Samples', array_merge($crud, ['reverse'])],
            'sample_assign' => ['Assign samples', 'Samples', ['view', 'create', 'edit', 'delete']],
            'sample_status' => ['Sample status', 'Samples', ['view', 'edit']],
            'sales_orders' => ['Sales orders', 'Sales', $crud],
            'order_sheets' => ['Order sheets', 'Loading', array_merge($crud, ['approve', 'reverse'])],
            'loading' => ['Loading', 'Loading', ['view', 'approve']],
            'route_stock_out' => ['Route stock out', 'Loading', ['view', 'approve']],
            'unloading' => ['Unloading', 'Loading', ['view', 'create', 'edit', 'approve', 'reverse', 'export']],
            'reports' => ['Reports', 'Reports', ['view', 'export']],
            'users' => ['Users', 'Administration', ['view', 'create', 'edit', 'delete']],
            'roles' => ['Roles', 'Administration', ['view', 'create', 'edit', 'delete']],
            'audit_log' => ['Audit log', 'Administration', ['view', 'export']],
            'settings' => ['Settings', 'Administration', ['view', 'edit']],
        ];
    }

    public static function all(): array
    {
        $out = [];
        foreach (self::modules() as $m => [, , $acts]) {
            foreach ($acts as $a) {
                $out[] = "$m.$a";
            }
        }
        return $out;
    }

    /** Default permission sets for the seeded roles (Super Admin bypasses all checks). */
    public static function defaults(string $role): array
    {
        $all = self::all();
        $pick = function (array $modules, ?array $actions = null) use ($all): array {
            return array_values(array_filter($all, function ($p) use ($modules, $actions) {
                [$m, $a] = explode('.', $p);
                return in_array($m, $modules, true) && ($actions === null || in_array($a, $actions, true));
            }));
        };
        $ops = ['dashboard', 'branches', 'categories', 'items', 'pricing', 'plans', 'routes', 'employees', 'customers', 'suppliers',
            'purchase_orders', 'grn', 'item_batches', 'item_movements', 'price_log', 'supplier_returns', 'supplier_payments',
            'supplier_ledger', 'opening_stock', 'stock_adjustment', 'stock_ledger', 'samples', 'sample_assign', 'sample_status',
            'sales_orders', 'order_sheets', 'loading', 'route_stock_out', 'unloading', 'reports'];
        switch ($role) {
            case 'Admin':
                return $all;
            case 'Manager':
                $p = array_filter($pick($ops), function ($x) {
                    [$m, $a] = explode('.', $x);
                    if ($a !== 'delete') {
                        return true;
                    }
                    return in_array($m, ['branches', 'categories', 'items', 'plans', 'routes', 'employees', 'customers', 'suppliers', 'samples', 'sample_assign', 'sales_orders'], true);
                });
                return array_values(array_merge($p, ['audit_log.view']));
            case 'Stock Keeper':
                return array_values(array_merge(
                    ['dashboard.view', 'items.view', 'suppliers.view', 'routes.view', 'customers.view', 'reports.view', 'order_sheets.delete'],
                    $pick(['grn', 'purchase_orders', 'supplier_returns'], ['view', 'create', 'edit', 'export']),
                    $pick(['item_batches', 'item_movements', 'stock_ledger', 'opening_stock', 'stock_adjustment', 'loading', 'route_stock_out'], null),
                    $pick(['order_sheets', 'unloading'], ['view', 'create', 'edit', 'approve', 'export'])
                ));
            case 'Data Entry':
                return array_values(array_merge(
                    ['dashboard.view', 'items.view', 'routes.view', 'plans.view', 'employees.view', 'reports.view'],
                    $pick(['customers', 'samples', 'sample_assign', 'sales_orders', 'order_sheets'], ['view', 'create', 'edit']),
                    ['sample_status.view', 'sample_status.edit']
                ));
            case 'Viewer':
                return array_values(array_filter($all, fn($p) => str_ends_with($p, '.view') && !str_starts_with($p, 'users') && !str_starts_with($p, 'roles') && !str_starts_with($p, 'settings') && !str_starts_with($p, 'audit_log')));
        }
        return [];
    }
}
