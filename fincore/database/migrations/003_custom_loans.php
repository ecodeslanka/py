<?php
/**
 * v1.3.0 - loans with custom terms (no loan product needed).
 * Each custom application keeps its terms in its own version of a hidden per-company "Custom loan" product,
 * so schedules, approvals, disbursement and accounting work exactly as for product loans.
 */
use App\Core\DB;
use App\Core\Migrator;

return function (): void {
    Migrator::addColumn('loan_products', 'is_custom', "TINYINT(1) NOT NULL DEFAULT 0 AFTER status");
    Migrator::grant(['applications.custom'], ['company_admin', 'branch_manager', 'loan_officer']);
    if (!DB::value("SELECT id FROM system_updates WHERE version = '1.3.0'")) {
        DB::insert('system_updates', [
            'version' => '1.3.0', 'from_version' => '1.2.0', 'title' => 'Custom loans without a product, better mobile layout',
            'notes' => "- New loan application: choose \"Custom loan - enter terms\" to set the interest method, rate, fees and penalty for one customer without creating a loan product. Custom loans go through the normal approval and disbursement.\n- New permission \"Create loans with custom terms\" (company admin, branch manager and loan officer by default).\n- Filter bars, page headers, buttons and tables fit better on phones and tablets.",
            'status' => 'release_note', 'applied_at' => date('Y-m-d H:i:s'),
        ]);
    }
};
