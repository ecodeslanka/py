<?php
/**
 * v1.8.0 - Top-up loans (a new loan that settles the running loan and pays out the rest)
 * and customer credit score / credit risk reports.
 */
use App\Core\DB;
use App\Core\Migrator;

return function (): void {
    Migrator::addColumn('loan_product_versions', 'allow_topup', "TINYINT(1) NOT NULL DEFAULT 1 AFTER allow_reschedule");
    Migrator::addColumn('loan_product_versions', 'topup_min_paid_pct', "DECIMAL(5,2) NOT NULL DEFAULT 0 AFTER allow_topup");
    Migrator::addColumn('loan_product_versions', 'topup_min_installments', "INT NOT NULL DEFAULT 0 AFTER topup_min_paid_pct");
    Migrator::addColumn('loan_applications', 'topup_loan_id', "INT UNSIGNED NULL AFTER product_version_id");
    Migrator::addColumn('loans', 'topup_of_loan_id', "INT UNSIGNED NULL AFTER application_id");
    Migrator::addColumn('loans', 'topup_payoff', "DECIMAL(15,2) NULL AFTER topup_of_loan_id");

    if (!DB::value("SELECT id FROM system_updates WHERE version = '1.8.0'")) {
        DB::insert('system_updates', [
            'version' => '1.8.0', 'from_version' => '1.7.0', 'title' => 'Top-up loans and customer credit score',
            'notes' => "- Top up a running loan: the new loan settles the old loan and only the balance is paid to the customer.\n- Loan products set who can get a top-up (instalments paid, % repaid, no arrears).\n- Customer credit score (0-100) with grade and risk band on the customer and application pages.\n- New reports: Customer credit score, Credit risk by band, High-risk watch list and Top-up loans.",
            'status' => 'release_note', 'applied_at' => date('Y-m-d H:i:s'),
        ]);
    }
};
