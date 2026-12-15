<?php
declare(strict_types=1);

namespace App\Core;

/** Permission catalogue and default role templates (seeded per tenant). */
final class Permissions
{
    public const ALL = [
        'dashboard.view'        => ['dashboard', 'View dashboard'],
        'customers.view'        => ['customers', 'View customers'],
        'customers.create'      => ['customers', 'Register customers'],
        'customers.edit'        => ['customers', 'Edit customers'],
        'customers.documents'   => ['customers', 'Upload / view customer documents'],
        'customers.notes_restricted' => ['customers', 'View restricted internal notes'],
        'guarantors.manage'     => ['customers', 'Manage guarantors & collateral'],
        'products.view'         => ['products', 'View loan products'],
        'products.manage'       => ['products', 'Create / version loan products'],
        'applications.view'     => ['applications', 'View loan applications'],
        'applications.create'   => ['applications', 'Create / submit applications'],
        'applications.approve'  => ['applications', 'Approve / reject applications'],
        'applications.custom'   => ['applications', 'Create loans with custom terms (no loan product)'],
        'loans.view'            => ['loans', 'View loans'],
        'loans.disburse'        => ['loans', 'Disburse loans'],
        'loans.reschedule'      => ['loans', 'Reschedule / restructure loans'],
        'loans.writeoff'        => ['loans', 'Write off loans'],
        'payments.create'       => ['collections', 'Record repayments'],
        'payments.reverse'      => ['collections', 'Request payment reversals'],
        'payments.approve_reversal' => ['collections', 'Approve payment reversals'],
        'centers.view'          => ['centers', 'View centers & groups'],
        'centers.manage'        => ['centers', 'Create / edit centers, groups & members'],
        'centers.collect'       => ['centers', 'Center (group) collection'],
        'savings.view'          => ['savings', 'View savings accounts'],
        'savings.deposit'       => ['savings', 'Open savings accounts & take deposits'],
        'savings.withdraw'      => ['savings', 'Savings withdrawals & reversals'],
        'collections.field'     => ['collections', 'Field collection workspace'],
        'collections.routes'    => ['collections', 'Manage collection routes'],
        'collections.reconcile' => ['collections', 'Cash reconciliation'],
        'recovery.view'         => ['recovery', 'View arrears & recovery'],
        'recovery.manage'       => ['recovery', 'Manage recovery cases & actions'],
        'accounting.view'       => ['accounting', 'View accounting'],
        'accounting.post'       => ['accounting', 'Post journals, expenses & transfers'],
        'accounting.close'      => ['accounting', 'Close accounting periods'],
        'reports.view'          => ['reports', 'View reports'],
        'reports.export'        => ['reports', 'Export reports (CSV)'],
        'branches.manage'       => ['admin', 'Manage branches'],
        'users.manage'          => ['admin', 'Manage users & roles'],
        'settings.manage'       => ['admin', 'Company settings'],
        'sms.manage'            => ['admin', 'SMS settings, templates & sending'],
        'audit.view'            => ['admin', 'View audit log'],
    ];

    /** slug => [name, all_branches, approval_limit, permissions ('*' = all)] */
    public const ROLE_TEMPLATES = [
        'company_admin'  => ['Company Admin', 1, '0', ['*']],
        'branch_manager' => ['Branch Manager', 0, '500000', ['dashboard.view', 'customers.view', 'customers.create', 'customers.edit', 'customers.documents', 'customers.notes_restricted', 'guarantors.manage', 'products.view', 'applications.view', 'applications.create', 'applications.custom', 'applications.approve', 'loans.view', 'loans.disburse', 'loans.reschedule', 'payments.create', 'payments.reverse', 'payments.approve_reversal', 'collections.field', 'collections.routes', 'collections.reconcile', 'recovery.view', 'recovery.manage', 'reports.view', 'reports.export', 'accounting.view', 'centers.view', 'centers.manage', 'centers.collect', 'savings.view', 'savings.deposit', 'savings.withdraw']],
        'loan_officer'   => ['Loan Officer', 0, '0', ['dashboard.view', 'customers.view', 'customers.create', 'customers.edit', 'customers.documents', 'guarantors.manage', 'products.view', 'applications.view', 'applications.create', 'applications.custom', 'loans.view', 'payments.create', 'collections.field', 'recovery.view', 'centers.view', 'centers.manage', 'centers.collect', 'savings.view', 'savings.deposit']],
        'credit_officer' => ['Credit / Approval Officer', 0, '250000', ['dashboard.view', 'customers.view', 'customers.documents', 'products.view', 'applications.view', 'applications.approve', 'loans.view', 'recovery.view', 'reports.view', 'centers.view', 'savings.view']],
        'collection_officer' => ['Collection Officer', 0, '0', ['dashboard.view', 'customers.view', 'loans.view', 'payments.create', 'collections.field', 'recovery.view', 'centers.view', 'centers.collect', 'savings.view', 'savings.deposit']],
        'cashier'        => ['Cashier', 0, '0', ['dashboard.view', 'customers.view', 'loans.view', 'loans.disburse', 'payments.create', 'payments.reverse', 'collections.reconcile', 'reports.view', 'centers.view', 'centers.collect', 'savings.view', 'savings.deposit', 'savings.withdraw']],
        'accountant'     => ['Accountant', 1, '0', ['dashboard.view', 'loans.view', 'accounting.view', 'accounting.post', 'accounting.close', 'collections.reconcile', 'reports.view', 'reports.export', 'savings.view']],
        'recovery_officer' => ['Recovery Officer', 0, '0', ['dashboard.view', 'customers.view', 'loans.view', 'payments.create', 'recovery.view', 'recovery.manage', 'collections.field', 'centers.view', 'centers.collect', 'savings.view', 'savings.deposit']],
        'auditor'        => ['Auditor / Viewer', 1, '0', ['dashboard.view', 'customers.view', 'products.view', 'applications.view', 'loans.view', 'recovery.view', 'accounting.view', 'reports.view', 'audit.view', 'centers.view', 'savings.view']],
    ];

    public static function sync(): void
    {
        foreach (self::ALL as $key => [$module, $desc]) {
            DB::query('INSERT INTO permissions (pkey, module, description) VALUES (?,?,?) ON DUPLICATE KEY UPDATE module = VALUES(module), description = VALUES(description)', [$key, $module, $desc]);
        }
    }

    /** Create the default role set for a new tenant. Returns slug => role id. */
    public static function seedRoles(int $tenantId): array
    {
        self::sync();
        $permIds = [];
        foreach (DB::all('SELECT id, pkey FROM permissions') as $p) {
            $permIds[$p['pkey']] = (int)$p['id'];
        }
        $out = [];
        foreach (self::ROLE_TEMPLATES as $slug => [$name, $all, $limit, $perms]) {
            $id = DB::insert('roles', ['tenant_id' => $tenantId, 'name' => $name, 'slug' => $slug, 'all_branches' => $all, 'approval_limit' => $limit, 'is_system' => 1]);
            $keys = $perms === ['*'] ? array_keys($permIds) : $perms;
            foreach ($keys as $k) {
                if (isset($permIds[$k])) {
                    DB::insert('role_permissions', ['role_id' => $id, 'permission_id' => $permIds[$k]]);
                }
            }
            $out[$slug] = $id;
        }
        return $out;
    }
}
