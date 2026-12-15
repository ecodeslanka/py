<?php
/**
 * v1.9.1 - Repayment schedule settings on loan products and custom loans: the schedule balance column can show
 * the total payable still due (starts at the total payable and falls by each rental) or the principal outstanding,
 * and the rental can be rounded up to a whole rupee amount (the last instalment takes the difference).
 * Flat-rate rentals are now level: every instalment is the same amount and only the last one absorbs rounding.
 */
use App\Core\DB;
use App\Core\Migrator;

return function (): void {
    Migrator::addColumn('loan_product_versions', 'balance_basis', "ENUM('principal','total') NOT NULL DEFAULT 'principal' AFTER savings_value");
    Migrator::addColumn('loan_product_versions', 'rental_rounding', "INT UNSIGNED NOT NULL DEFAULT 0 AFTER balance_basis");

    if (!DB::value("SELECT id FROM system_updates WHERE version = '1.9.1'")) {
        DB::insert('system_updates', [
            'version' => '1.9.1', 'from_version' => '1.9.0', 'title' => 'Schedule balance and rental rounding',
            'notes' => "- Loan products and custom loans have a new setting for the schedule Balance column: total payable remaining (starts at the total payable and falls by each rental) or principal outstanding. New products use total payable.\n- Rentals can be rounded up to Rs. 1, 5, 10, 50 or 100; the last instalment takes the difference.\n- Flat-rate rentals are now the same amount every instalment; only the last one absorbs the cents.\n- Fees deducted upfront and compulsory savings still reduce only the amount paid out.",
            'status' => 'release_note', 'applied_at' => date('Y-m-d H:i:s'),
        ]);
    }
};
