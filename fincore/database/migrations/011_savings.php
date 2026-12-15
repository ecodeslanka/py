<?php
/**
 * v1.9.0 - Customer savings accounts: turned on per company by the platform admin, optional
 * automatic account on customer registration, compulsory savings deducted from a loan at
 * disbursement (product or custom loan), deposits and withdrawals with receipts on the web
 * and in the FINCORE Field app.
 */
use App\Core\DB;
use App\Core\Migrator;

return function (): void {
    Migrator::addColumn('tenants', 'savings_enabled', "TINYINT(1) NOT NULL DEFAULT 0 AFTER billed_branches");
    Migrator::addColumn('loan_product_versions', 'savings_type', "ENUM('none','fixed','percent') NOT NULL DEFAULT 'none' AFTER topup_min_installments");
    Migrator::addColumn('loan_product_versions', 'savings_value', "DECIMAL(15,4) NOT NULL DEFAULT 0 AFTER savings_type");
    Migrator::addColumn('loans', 'savings_deduction', "DECIMAL(15,2) NOT NULL DEFAULT 0 AFTER upfront_fees");
    Migrator::addColumn('loans', 'savings_account_id', "INT UNSIGNED NULL AFTER savings_deduction");

    DB::pdo()->exec("CREATE TABLE IF NOT EXISTS savings_accounts (
      id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
      tenant_id INT UNSIGNED NOT NULL,
      branch_id INT UNSIGNED NOT NULL,
      customer_id INT UNSIGNED NOT NULL,
      account_no VARCHAR(30) NOT NULL,
      status ENUM('active','closed') NOT NULL DEFAULT 'active',
      balance DECIMAL(15,2) NOT NULL DEFAULT 0,
      opened_on DATE NOT NULL,
      closed_on DATE NULL,
      opened_via VARCHAR(20) NOT NULL DEFAULT 'manual',
      created_by INT UNSIGNED NULL,
      created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
      UNIQUE KEY uq_sav_no (tenant_id, account_no),
      KEY idx_sav_cust (tenant_id, customer_id),
      FOREIGN KEY (tenant_id) REFERENCES tenants(id),
      FOREIGN KEY (customer_id) REFERENCES customers(id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    DB::pdo()->exec("CREATE TABLE IF NOT EXISTS savings_transactions (
      id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
      tenant_id INT UNSIGNED NOT NULL,
      branch_id INT UNSIGNED NOT NULL,
      account_id INT UNSIGNED NOT NULL,
      txn_no VARCHAR(30) NOT NULL,
      txn_type ENUM('deposit','withdrawal','loan_deduction','reversal') NOT NULL,
      txn_date DATE NOT NULL,
      amount DECIMAL(15,2) NOT NULL,
      balance_after DECIMAL(15,2) NOT NULL,
      method VARCHAR(30) NULL,
      reference VARCHAR(100) NULL,
      cash_account_id INT UNSIGNED NULL,
      loan_id INT UNSIGNED NULL,
      journal_id INT UNSIGNED NULL,
      received_by INT UNSIGNED NULL,
      source ENUM('web','mobile','offline','system') NOT NULL DEFAULT 'web',
      idempotency_key VARCHAR(64) NULL,
      is_reversed TINYINT(1) NOT NULL DEFAULT 0,
      reversed_txn_id INT UNSIGNED NULL,
      notes VARCHAR(255) NULL,
      created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
      UNIQUE KEY uq_svt_no (tenant_id, txn_no),
      UNIQUE KEY uq_svt_idem (tenant_id, idempotency_key),
      KEY idx_svt_acc (account_id),
      KEY idx_svt_date (tenant_id, txn_date, txn_type),
      FOREIGN KEY (account_id) REFERENCES savings_accounts(id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    // Liability account for customer savings in every existing company.
    foreach (DB::all('SELECT id FROM tenants') as $t) {
        \App\Services\SavingsService::ledgerAccount((int)$t['id']);
    }

    Migrator::grant(['savings.view'], ['company_admin', 'branch_manager', 'loan_officer', 'credit_officer', 'collection_officer', 'cashier', 'accountant', 'recovery_officer', 'auditor']);
    Migrator::grant(['savings.deposit'], ['company_admin', 'branch_manager', 'loan_officer', 'collection_officer', 'cashier', 'recovery_officer']);
    Migrator::grant(['savings.withdraw'], ['company_admin', 'branch_manager', 'cashier']);

    if (!DB::value("SELECT id FROM system_updates WHERE version = '1.9.0'")) {
        DB::insert('system_updates', [
            'version' => '1.9.0', 'from_version' => '1.8.1', 'title' => 'Customer savings accounts',
            'notes' => "- Savings accounts for customers (turned on for each company by FINCORE support).\n- Optional: open a savings account automatically when a customer is registered. Account numbers follow the company's own prefix and are unique in the company.\n- Loan products and custom loans can hold back a compulsory savings amount (fixed or % of the loan). It is deducted from the amount paid out and credited to the customer's savings account; the loan amount, interest and instalments do not change.\n- Savings deposits and withdrawals with printed receipts in the system, and savings deposits with Bluetooth receipts in the FINCORE Field app (works offline).\n- New reports: Savings balances and Savings transactions.",
            'status' => 'release_note', 'applied_at' => date('Y-m-d H:i:s'),
        ]);
    }
};
