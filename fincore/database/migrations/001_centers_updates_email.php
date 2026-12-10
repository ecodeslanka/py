<?php
/**
 * v1.1.0 - centers & customer groups, center collections, system updates, release notes, email.
 */
use App\Core\DB;
use App\Core\Migrator;

return function (): void {
    $pdo = DB::pdo();

    $pdo->exec("CREATE TABLE IF NOT EXISTS centers (
      id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
      tenant_id INT UNSIGNED NOT NULL,
      branch_id INT UNSIGNED NOT NULL,
      code VARCHAR(30) NOT NULL,
      name VARCHAR(150) NOT NULL,
      village VARCHAR(150) NULL,
      address VARCHAR(255) NULL,
      meeting_day TINYINT NULL COMMENT '1=Mon..7=Sun',
      meeting_time TIME NULL,
      officer_id INT UNSIGNED NULL,
      leader_name VARCHAR(150) NULL,
      leader_phone VARCHAR(20) NULL,
      status ENUM('active','inactive') NOT NULL DEFAULT 'active',
      created_by INT UNSIGNED NULL,
      created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
      UNIQUE KEY uq_center_code (tenant_id, code),
      KEY idx_center_branch (tenant_id, branch_id),
      FOREIGN KEY (tenant_id) REFERENCES tenants(id),
      FOREIGN KEY (branch_id) REFERENCES branches(id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    $pdo->exec("CREATE TABLE IF NOT EXISTS customer_groups (
      id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
      tenant_id INT UNSIGNED NOT NULL,
      center_id INT UNSIGNED NOT NULL,
      code VARCHAR(30) NOT NULL,
      name VARCHAR(150) NOT NULL,
      leader_customer_id INT UNSIGNED NULL,
      status ENUM('active','inactive') NOT NULL DEFAULT 'active',
      created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
      UNIQUE KEY uq_group_code (center_id, code),
      KEY idx_group_tenant (tenant_id),
      FOREIGN KEY (tenant_id) REFERENCES tenants(id),
      FOREIGN KEY (center_id) REFERENCES centers(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    Migrator::addColumn('customers', 'center_id', 'INT UNSIGNED NULL AFTER officer_id');
    Migrator::addColumn('customers', 'group_id', 'INT UNSIGNED NULL AFTER center_id');
    Migrator::addIndex('customers', 'idx_cust_center', 'tenant_id, center_id, group_id');

    $pdo->exec("CREATE TABLE IF NOT EXISTS center_collections (
      id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
      tenant_id INT UNSIGNED NOT NULL,
      center_id INT UNSIGNED NOT NULL,
      branch_id INT UNSIGNED NOT NULL,
      batch_no VARCHAR(30) NOT NULL,
      collection_date DATE NOT NULL,
      collected_by INT UNSIGNED NOT NULL,
      source ENUM('cashier','field') NOT NULL DEFAULT 'cashier',
      total_amount DECIMAL(15,2) NOT NULL DEFAULT 0,
      items_count INT NOT NULL DEFAULT 0,
      failed_count INT NOT NULL DEFAULT 0,
      attendance INT NULL,
      note VARCHAR(255) NULL,
      idempotency_key VARCHAR(80) NOT NULL,
      created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
      UNIQUE KEY uq_cc_key (tenant_id, idempotency_key),
      KEY idx_cc_center (tenant_id, center_id, collection_date),
      FOREIGN KEY (tenant_id) REFERENCES tenants(id),
      FOREIGN KEY (center_id) REFERENCES centers(id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    Migrator::addColumn('loan_transactions', 'collection_batch_id', 'INT UNSIGNED NULL');
    Migrator::addIndex('loan_transactions', 'idx_txn_batch', 'collection_batch_id');

    $pdo->exec("CREATE TABLE IF NOT EXISTS system_updates (
      id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
      version VARCHAR(20) NOT NULL,
      from_version VARCHAR(20) NULL,
      title VARCHAR(200) NOT NULL,
      notes TEXT NULL,
      file_name VARCHAR(200) NULL,
      sha256 CHAR(64) NULL,
      files_count INT NOT NULL DEFAULT 0,
      status ENUM('uploaded','applied','failed','rolled_back','release_note') NOT NULL DEFAULT 'uploaded',
      backup_path VARCHAR(255) NULL,
      log TEXT NULL,
      notify_users TINYINT(1) NOT NULL DEFAULT 1,
      uploaded_by INT UNSIGNED NULL,
      applied_by INT UNSIGNED NULL,
      applied_at DATETIME NULL,
      created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
      KEY idx_upd_version (version)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    Migrator::addColumn('users', 'last_seen_version', 'VARCHAR(20) NULL');

    $pdo->exec("CREATE TABLE IF NOT EXISTS email_logs (
      id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
      tenant_id INT UNSIGNED NULL,
      to_email VARCHAR(190) NOT NULL,
      subject VARCHAR(255) NOT NULL,
      event VARCHAR(50) NULL,
      status ENUM('sent','failed','disabled') NOT NULL,
      error VARCHAR(500) NULL,
      created_by INT UNSIGNED NULL,
      created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
      KEY idx_email_tenant (tenant_id, created_at)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    // Release note for this version, shown to users in "What's new".
    if (!DB::value("SELECT id FROM system_updates WHERE version = '1.1.0'")) {
        DB::insert('system_updates', [
            'version' => '1.1.0', 'from_version' => '1.0.0', 'title' => 'Centers, group collection, updates & email',
            'notes' => "- Centers (kendras) with customer groups: register members into a center and group.\n- Center collection: load a whole center and post every member's installment in one go (cashier screen).\n- Field app: pick a center and collect the whole center at the meeting, even offline.\n- Center collection sheets (printable) and a center portfolio report.\n- Email (SMTP) settings: password reset links and notices are now emailed.\n- System updates are installed by uploading a ZIP package; release notes appear here.",
            'status' => 'release_note', 'applied_at' => date('Y-m-d H:i:s'),
        ]);
    }

    // New permissions for existing companies' roles
    Migrator::grant(['centers.view'], ['company_admin', 'branch_manager', 'loan_officer', 'credit_officer', 'collection_officer', 'cashier', 'recovery_officer', 'auditor']);
    Migrator::grant(['centers.manage'], ['company_admin', 'branch_manager', 'loan_officer']);
    Migrator::grant(['centers.collect'], ['company_admin', 'branch_manager', 'loan_officer', 'collection_officer', 'cashier', 'recovery_officer']);
};
