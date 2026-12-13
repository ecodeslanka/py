<?php
/**
 * v1.7.0 - Company billing: setup fee, monthly fee and branch fees on each plan, automatic
 * monthly invoices, a setup invoice emailed to new companies, and invoice line items.
 */
use App\Core\DB;
use App\Core\Migrator;

return function (): void {
    Migrator::addColumn('subscription_plans', 'setup_fee', "DECIMAL(15,2) NOT NULL DEFAULT 0 AFTER trial_days");
    Migrator::addColumn('subscription_plans', 'included_branches', "INT NOT NULL DEFAULT 1 AFTER setup_fee");
    Migrator::addColumn('subscription_plans', 'branch_setup_fee', "DECIMAL(15,2) NOT NULL DEFAULT 0 AFTER included_branches");
    Migrator::addColumn('subscription_plans', 'branch_monthly_fee', "DECIMAL(15,2) NOT NULL DEFAULT 0 AFTER branch_setup_fee");
    Migrator::addColumn('tenants', 'auto_billing', "TINYINT(1) NOT NULL DEFAULT 0 AFTER verified");
    Migrator::addColumn('tenants', 'next_invoice_date', "DATE NULL AFTER auto_billing");
    Migrator::addColumn('tenants', 'billed_branches', "INT NOT NULL DEFAULT 1 AFTER next_invoice_date");
    Migrator::addColumn('subscription_invoices', 'kind', "VARCHAR(20) NOT NULL DEFAULT 'subscription' AFTER amount");
    Migrator::addColumn('subscription_invoices', 'description', "VARCHAR(255) NULL AFTER kind");
    Migrator::addColumn('subscription_invoices', 'line_items', "TEXT NULL AFTER description");
    Migrator::addColumn('subscription_invoices', 'emailed_at', "DATETIME NULL AFTER line_items");

    // Existing companies: branches they already have are not charged a branch fee; the next
    // monthly invoice date follows the end of their current subscription. Automatic billing
    // stays off until the platform admin turns it on (per company or for all companies on a plan).
    DB::query("UPDATE tenants t SET billed_branches = GREATEST(1, (SELECT COUNT(*) FROM branches b WHERE b.tenant_id = t.id AND b.status = 'active'))");
    DB::query("UPDATE tenants SET next_invoice_date = DATE_ADD(GREATEST(COALESCE(subscription_end, CURDATE()), CURDATE()), INTERVAL 1 DAY) WHERE next_invoice_date IS NULL");

    if (!DB::value("SELECT id FROM subscription_plans WHERE name = 'FINCORE Standard'")) {
        DB::insert('subscription_plans', ['name' => 'FINCORE Standard', 'billing_cycle' => 'monthly', 'cycle_months' => 1, 'price' => '1500.00', 'setup_fee' => '25000.00',
            'included_branches' => 1, 'branch_setup_fee' => '10000.00', 'branch_monthly_fee' => '1500.00', 'max_users' => 0, 'max_branches' => 0, 'max_storage_mb' => 5120,
            'trial_days' => 14, 'features' => 'Every feature, the FINCORE Field app, setup, training, updates and support']);
    }

    if (!DB::value("SELECT id FROM system_updates WHERE version = '1.7.0'")) {
        DB::insert('system_updates', [
            'version' => '1.7.0', 'from_version' => '1.6.2', 'title' => 'Company billing: setup, monthly and branch fees',
            'notes' => "- Plans carry a setup fee, monthly fee, included branches and a fee for each extra branch.\n- New companies get a setup invoice by email with their login details and bank details; monthly invoices are created and emailed automatically from one month after setup.\n- A one-time fee is invoiced when a company adds a branch beyond its plan.",
            'status' => 'release_note', 'applied_at' => date('Y-m-d H:i:s'),
        ]);
    }
};
