-- FINCORE - Microfinance & Loan Management Platform
-- MySQL 8 / MariaDB 10.6+ schema. All money columns are DECIMAL(15,2).
-- Every tenant-owned table carries tenant_id; all application queries are scoped by it.

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

-- ---------------------------------------------------------------- platform
CREATE TABLE IF NOT EXISTS subscription_plans (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL,
  billing_cycle ENUM('monthly','quarterly','annual','custom') NOT NULL DEFAULT 'monthly',
  cycle_months INT NOT NULL DEFAULT 1,
  price DECIMAL(15,2) NOT NULL DEFAULT 0,
  max_users INT NOT NULL DEFAULT 5,
  max_branches INT NOT NULL DEFAULT 1,
  max_storage_mb INT NOT NULL DEFAULT 500,
  trial_days INT NOT NULL DEFAULT 14,
  setup_fee DECIMAL(15,2) NOT NULL DEFAULT 0,
  included_branches INT NOT NULL DEFAULT 1,
  branch_setup_fee DECIMAL(15,2) NOT NULL DEFAULT 0,
  branch_monthly_fee DECIMAL(15,2) NOT NULL DEFAULT 0,
  features TEXT NULL,
  status ENUM('active','inactive') NOT NULL DEFAULT 'active',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS tenants (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  code VARCHAR(20) NOT NULL UNIQUE,
  name VARCHAR(150) NOT NULL,
  legal_name VARCHAR(200) NULL,
  registration_no VARCHAR(60) NULL,
  address VARCHAR(255) NULL,
  phone VARCHAR(30) NULL,
  email VARCHAR(150) NULL,
  status ENUM('trial','active','payment_pending','suspended','expired','closed') NOT NULL DEFAULT 'trial',
  plan_id INT UNSIGNED NULL,
  subscription_start DATE NULL,
  subscription_end DATE NULL,
  grace_days INT NOT NULL DEFAULT 7,
  default_language ENUM('en','si','ta') NOT NULL DEFAULT 'en',
  verified TINYINT(1) NOT NULL DEFAULT 0,
  auto_billing TINYINT(1) NOT NULL DEFAULT 0,
  next_invoice_date DATE NULL,
  billed_branches INT NOT NULL DEFAULT 1,
  savings_enabled TINYINT(1) NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (plan_id) REFERENCES subscription_plans(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS subscription_invoices (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tenant_id INT UNSIGNED NOT NULL,
  invoice_no VARCHAR(30) NOT NULL UNIQUE,
  plan_id INT UNSIGNED NULL,
  period_start DATE NOT NULL,
  period_end DATE NOT NULL,
  amount DECIMAL(15,2) NOT NULL,
  kind VARCHAR(20) NOT NULL DEFAULT 'subscription',
  description VARCHAR(255) NULL,
  line_items TEXT NULL,
  emailed_at DATETIME NULL,
  status ENUM('unpaid','paid','void') NOT NULL DEFAULT 'unpaid',
  due_date DATE NULL,
  paid_at DATETIME NULL,
  payment_ref VARCHAR(100) NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (tenant_id) REFERENCES tenants(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS platform_settings (
  skey VARCHAR(80) PRIMARY KEY,
  svalue TEXT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS announcements (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  title VARCHAR(200) NOT NULL,
  body TEXT NOT NULL,
  active TINYINT(1) NOT NULL DEFAULT 1,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------------------------------------------------------------- org & access
CREATE TABLE IF NOT EXISTS branches (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tenant_id INT UNSIGNED NOT NULL,
  code VARCHAR(20) NOT NULL,
  name VARCHAR(120) NOT NULL,
  address VARCHAR(255) NULL,
  phone VARCHAR(30) NULL,
  email VARCHAR(150) NULL,
  status ENUM('active','inactive') NOT NULL DEFAULT 'active',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_branch (tenant_id, code),
  FOREIGN KEY (tenant_id) REFERENCES tenants(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS permissions (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  pkey VARCHAR(80) NOT NULL UNIQUE,
  module VARCHAR(50) NOT NULL,
  description VARCHAR(200) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS roles (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tenant_id INT UNSIGNED NOT NULL,
  name VARCHAR(80) NOT NULL,
  slug VARCHAR(50) NOT NULL,
  all_branches TINYINT(1) NOT NULL DEFAULT 0,
  approval_limit DECIMAL(15,2) NOT NULL DEFAULT 0,
  is_system TINYINT(1) NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_role (tenant_id, slug),
  FOREIGN KEY (tenant_id) REFERENCES tenants(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS role_permissions (
  role_id INT UNSIGNED NOT NULL,
  permission_id INT UNSIGNED NOT NULL,
  PRIMARY KEY (role_id, permission_id),
  FOREIGN KEY (role_id) REFERENCES roles(id) ON DELETE CASCADE,
  FOREIGN KEY (permission_id) REFERENCES permissions(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS users (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tenant_id INT UNSIGNED NULL,
  role_id INT UNSIGNED NULL,
  username VARCHAR(60) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  full_name VARCHAR(150) NOT NULL,
  email VARCHAR(150) NULL,
  phone VARCHAR(30) NULL,
  language ENUM('en','si','ta') NOT NULL DEFAULT 'en',
  is_super TINYINT(1) NOT NULL DEFAULT 0,
  status ENUM('active','inactive','locked') NOT NULL DEFAULT 'active',
  employment_status VARCHAR(40) NULL,
  reports_to INT UNSIGNED NULL,
  failed_attempts INT NOT NULL DEFAULT 0,
  locked_until DATETIME NULL,
  totp_secret VARCHAR(64) NULL,
  totp_enabled TINYINT(1) NOT NULL DEFAULT 0,
  must_change_password TINYINT(1) NOT NULL DEFAULT 0,
  last_login_at DATETIME NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (tenant_id) REFERENCES tenants(id),
  FOREIGN KEY (role_id) REFERENCES roles(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS user_branches (
  user_id INT UNSIGNED NOT NULL,
  branch_id INT UNSIGNED NOT NULL,
  PRIMARY KEY (user_id, branch_id),
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (branch_id) REFERENCES branches(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS user_permissions (
  user_id INT UNSIGNED NOT NULL,
  permission_id INT UNSIGNED NOT NULL,
  allow TINYINT(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (user_id, permission_id),
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (permission_id) REFERENCES permissions(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS tenant_settings (
  tenant_id INT UNSIGNED NOT NULL,
  skey VARCHAR(80) NOT NULL,
  svalue TEXT NULL,
  PRIMARY KEY (tenant_id, skey),
  FOREIGN KEY (tenant_id) REFERENCES tenants(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS number_sequences (
  tenant_id INT UNSIGNED NOT NULL,
  seq_key VARCHAR(30) NOT NULL,
  next_value BIGINT UNSIGNED NOT NULL DEFAULT 1,
  PRIMARY KEY (tenant_id, seq_key)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS audit_logs (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tenant_id INT UNSIGNED NULL,
  user_id INT UNSIGNED NULL,
  branch_id INT UNSIGNED NULL,
  action VARCHAR(60) NOT NULL,
  entity VARCHAR(60) NULL,
  entity_id BIGINT UNSIGNED NULL,
  before_json MEDIUMTEXT NULL,
  after_json MEDIUMTEXT NULL,
  ip VARCHAR(45) NULL,
  user_agent VARCHAR(255) NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_audit_tenant (tenant_id, created_at),
  KEY idx_audit_entity (entity, entity_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS login_attempts (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  username VARCHAR(60) NOT NULL,
  ip VARCHAR(45) NOT NULL,
  success TINYINT(1) NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_login_ip (ip, created_at),
  KEY idx_login_user (username, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS password_resets (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  token_hash CHAR(64) NOT NULL,
  expires_at DATETIME NOT NULL,
  used TINYINT(1) NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS support_requests (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tenant_id INT UNSIGNED NOT NULL,
  user_id INT UNSIGNED NOT NULL,
  subject VARCHAR(200) NOT NULL,
  message TEXT NOT NULL,
  status ENUM('open','answered','closed') NOT NULL DEFAULT 'open',
  reply TEXT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (tenant_id) REFERENCES tenants(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS support_access (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tenant_id INT UNSIGNED NOT NULL,
  super_user_id INT UNSIGNED NOT NULL,
  reason VARCHAR(255) NOT NULL,
  status ENUM('requested','approved','rejected','expired') NOT NULL DEFAULT 'requested',
  approved_by INT UNSIGNED NULL,
  expires_at DATETIME NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (tenant_id) REFERENCES tenants(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------------------------------------------------------------- CRM
CREATE TABLE IF NOT EXISTS customers (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tenant_id INT UNSIGNED NOT NULL,
  branch_id INT UNSIGNED NOT NULL,
  officer_id INT UNSIGNED NULL,
  customer_no VARCHAR(30) NOT NULL,
  title VARCHAR(10) NULL,
  full_name VARCHAR(200) NOT NULL,
  initials VARCHAR(50) NULL,
  preferred_name VARCHAR(100) NULL,
  name_local VARCHAR(200) NULL,
  id_type ENUM('nic','passport','driving_licence','other') NOT NULL DEFAULT 'nic',
  nic VARCHAR(20) NULL,
  dob DATE NULL,
  gender ENUM('male','female','other') NULL,
  mobile VARCHAR(20) NOT NULL,
  mobile2 VARCHAR(20) NULL,
  email VARCHAR(150) NULL,
  language ENUM('en','si','ta') NOT NULL DEFAULT 'en',
  perm_address VARCHAR(255) NULL,
  curr_address VARCHAR(255) NULL,
  district VARCHAR(60) NULL,
  ds_division VARCHAR(80) NULL,
  gn_division VARCHAR(80) NULL,
  occupation VARCHAR(100) NULL,
  employer VARCHAR(150) NULL,
  monthly_income DECIMAL(15,2) NULL,
  monthly_expenses DECIMAL(15,2) NULL,
  emergency_name VARCHAR(150) NULL,
  emergency_phone VARCHAR(20) NULL,
  emergency_relation VARCHAR(50) NULL,
  photo_doc_id INT UNSIGNED NULL,
  status ENUM('active','inactive','blacklisted') NOT NULL DEFAULT 'active',
  sms_opt_in TINYINT(1) NOT NULL DEFAULT 1,
  created_by INT UNSIGNED NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NULL,
  deleted_at DATETIME NULL,
  UNIQUE KEY uq_customer_no (tenant_id, customer_no),
  KEY idx_cust_nic (tenant_id, nic),
  KEY idx_cust_mobile (tenant_id, mobile),
  FOREIGN KEY (tenant_id) REFERENCES tenants(id),
  FOREIGN KEY (branch_id) REFERENCES branches(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS customer_documents (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tenant_id INT UNSIGNED NOT NULL,
  customer_id INT UNSIGNED NULL,
  application_id INT UNSIGNED NULL,
  guarantor_id INT UNSIGNED NULL,
  doc_type VARCHAR(50) NOT NULL,
  original_name VARCHAR(255) NOT NULL,
  stored_name VARCHAR(100) NOT NULL,
  mime VARCHAR(100) NOT NULL,
  size_bytes INT UNSIGNED NOT NULL,
  verified TINYINT(1) NOT NULL DEFAULT 0,
  verified_by INT UNSIGNED NULL,
  uploaded_by INT UNSIGNED NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_doc_cust (tenant_id, customer_id),
  FOREIGN KEY (tenant_id) REFERENCES tenants(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS customer_notes (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tenant_id INT UNSIGNED NOT NULL,
  customer_id INT UNSIGNED NOT NULL,
  note TEXT NOT NULL,
  is_restricted TINYINT(1) NOT NULL DEFAULT 0,
  created_by INT UNSIGNED NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (tenant_id) REFERENCES tenants(id),
  FOREIGN KEY (customer_id) REFERENCES customers(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS guarantors (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tenant_id INT UNSIGNED NOT NULL,
  customer_id INT UNSIGNED NULL,
  full_name VARCHAR(200) NOT NULL,
  nic VARCHAR(20) NULL,
  mobile VARCHAR(20) NULL,
  address VARCHAR(255) NULL,
  occupation VARCHAR(100) NULL,
  monthly_income DECIMAL(15,2) NULL,
  verification_status ENUM('pending','verified','rejected') NOT NULL DEFAULT 'pending',
  created_by INT UNSIGNED NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_guar_nic (tenant_id, nic),
  FOREIGN KEY (tenant_id) REFERENCES tenants(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS loan_guarantors (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tenant_id INT UNSIGNED NOT NULL,
  application_id INT UNSIGNED NOT NULL,
  guarantor_id INT UNSIGNED NOT NULL,
  relationship VARCHAR(50) NULL,
  consent TINYINT(1) NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_lg (application_id, guarantor_id),
  FOREIGN KEY (tenant_id) REFERENCES tenants(id),
  FOREIGN KEY (guarantor_id) REFERENCES guarantors(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS collateral_records (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tenant_id INT UNSIGNED NOT NULL,
  application_id INT UNSIGNED NOT NULL,
  collateral_type VARCHAR(50) NOT NULL,
  description VARCHAR(255) NOT NULL,
  estimated_value DECIMAL(15,2) NOT NULL DEFAULT 0,
  ownership_ref VARCHAR(150) NULL,
  custody_status ENUM('with_customer','in_custody','released') NOT NULL DEFAULT 'with_customer',
  created_by INT UNSIGNED NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (tenant_id) REFERENCES tenants(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------------------------------------------------------------- products
CREATE TABLE IF NOT EXISTS loan_products (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tenant_id INT UNSIGNED NOT NULL,
  code VARCHAR(20) NOT NULL,
  name VARCHAR(120) NOT NULL,
  description TEXT NULL,
  category ENUM('personal','business','emergency','group','vehicle','gold','custom') NOT NULL DEFAULT 'personal',
  customer_type VARCHAR(50) NULL,
  branch_ids VARCHAR(255) NULL,
  status ENUM('draft','active','inactive') NOT NULL DEFAULT 'active',
  current_version_id INT UNSIGNED NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_product (tenant_id, code),
  FOREIGN KEY (tenant_id) REFERENCES tenants(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS loan_product_versions (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tenant_id INT UNSIGNED NOT NULL,
  product_id INT UNSIGNED NOT NULL,
  version_no INT NOT NULL,
  effective_date DATE NOT NULL,
  expiry_date DATE NULL,
  min_amount DECIMAL(15,2) NOT NULL,
  max_amount DECIMAL(15,2) NOT NULL,
  default_amount DECIMAL(15,2) NULL,
  min_term INT NOT NULL,
  max_term INT NOT NULL,
  frequencies VARCHAR(60) NOT NULL DEFAULT 'monthly',
  interest_method ENUM('flat','reducing','bullet') NOT NULL DEFAULT 'flat',
  interest_rate DECIMAL(9,4) NOT NULL,
  rate_period ENUM('annual','monthly') NOT NULL DEFAULT 'annual',
  processing_fee_type ENUM('fixed','percent') NOT NULL DEFAULT 'percent',
  processing_fee DECIMAL(15,4) NOT NULL DEFAULT 0,
  service_fee DECIMAL(15,2) NOT NULL DEFAULT 0,
  documentation_fee DECIMAL(15,2) NOT NULL DEFAULT 0,
  insurance_fee DECIMAL(15,2) NOT NULL DEFAULT 0,
  fee_collection ENUM('upfront','financed','separate') NOT NULL DEFAULT 'upfront',
  penalty_type ENUM('none','percent_month','fixed_day') NOT NULL DEFAULT 'percent_month',
  penalty_rate DECIMAL(15,4) NOT NULL DEFAULT 0,
  grace_days INT NOT NULL DEFAULT 0,
  allow_partial TINYINT(1) NOT NULL DEFAULT 1,
  allow_advance TINYINT(1) NOT NULL DEFAULT 1,
  early_settlement_pct DECIMAL(9,4) NOT NULL DEFAULT 0,
  allow_reschedule TINYINT(1) NOT NULL DEFAULT 1,
  allow_topup TINYINT(1) NOT NULL DEFAULT 1,
  topup_min_paid_pct DECIMAL(5,2) NOT NULL DEFAULT 0,
  topup_min_installments INT NOT NULL DEFAULT 0,
  savings_type ENUM('none','fixed','percent') NOT NULL DEFAULT 'none',
  savings_value DECIMAL(15,4) NOT NULL DEFAULT 0,
  balance_basis ENUM('principal','total') NOT NULL DEFAULT 'principal',
  rental_rounding INT UNSIGNED NOT NULL DEFAULT 0,
  allocation_order VARCHAR(60) NOT NULL DEFAULT 'penalty,fee,interest,principal',
  required_guarantors INT NOT NULL DEFAULT 0,
  required_documents VARCHAR(255) NULL,
  approval_levels INT NOT NULL DEFAULT 1,
  min_age INT NULL,
  max_age INT NULL,
  first_due_rule ENUM('one_period','fixed_day') NOT NULL DEFAULT 'one_period',
  due_day INT NULL,
  notes TEXT NULL,
  created_by INT UNSIGNED NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_pv (product_id, version_no),
  FOREIGN KEY (tenant_id) REFERENCES tenants(id),
  FOREIGN KEY (product_id) REFERENCES loan_products(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------------------------------------------------------------- applications
CREATE TABLE IF NOT EXISTS loan_applications (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tenant_id INT UNSIGNED NOT NULL,
  branch_id INT UNSIGNED NOT NULL,
  customer_id INT UNSIGNED NOT NULL,
  product_id INT UNSIGNED NOT NULL,
  product_version_id INT UNSIGNED NOT NULL,
  topup_loan_id INT UNSIGNED NULL,
  application_no VARCHAR(30) NOT NULL,
  requested_amount DECIMAL(15,2) NOT NULL,
  requested_term INT NOT NULL,
  frequency ENUM('daily','weekly','fortnightly','monthly') NOT NULL,
  purpose VARCHAR(255) NULL,
  monthly_income DECIMAL(15,2) NULL,
  monthly_expenses DECIMAL(15,2) NULL,
  assessment_notes TEXT NULL,
  status ENUM('draft','submitted','returned','info_requested','approved','rejected','cancelled','disbursed') NOT NULL DEFAULT 'draft',
  approved_amount DECIMAL(15,2) NULL,
  approved_term INT NULL,
  approved_frequency ENUM('daily','weekly','fortnightly','monthly') NULL,
  approved_rate DECIMAL(9,4) NULL,
  approvals_done INT NOT NULL DEFAULT 0,
  assigned_to INT UNSIGNED NULL,
  created_by INT UNSIGNED NULL,
  submitted_at DATETIME NULL,
  decided_at DATETIME NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NULL,
  UNIQUE KEY uq_app_no (tenant_id, application_no),
  KEY idx_app_status (tenant_id, status),
  FOREIGN KEY (tenant_id) REFERENCES tenants(id),
  FOREIGN KEY (customer_id) REFERENCES customers(id),
  FOREIGN KEY (product_version_id) REFERENCES loan_product_versions(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS loan_approvals (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tenant_id INT UNSIGNED NOT NULL,
  application_id INT UNSIGNED NOT NULL,
  level INT NOT NULL DEFAULT 0,
  action ENUM('submit','approve','reject','return','request_info','comment','verify','cancel','edit') NOT NULL,
  user_id INT UNSIGNED NOT NULL,
  amount DECIMAL(15,2) NULL,
  term INT NULL,
  rate DECIMAL(9,4) NULL,
  reason TEXT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_appr (application_id),
  FOREIGN KEY (tenant_id) REFERENCES tenants(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------------------------------------------------------------- accounting (needed by loans)
CREATE TABLE IF NOT EXISTS chart_of_accounts (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tenant_id INT UNSIGNED NOT NULL,
  code VARCHAR(20) NOT NULL,
  name VARCHAR(120) NOT NULL,
  type ENUM('asset','liability','equity','income','expense') NOT NULL,
  is_cash_bank TINYINT(1) NOT NULL DEFAULT 0,
  branch_id INT UNSIGNED NULL,
  system_key VARCHAR(40) NULL,
  status ENUM('active','inactive') NOT NULL DEFAULT 'active',
  UNIQUE KEY uq_coa (tenant_id, code),
  KEY idx_coa_sys (tenant_id, system_key),
  FOREIGN KEY (tenant_id) REFERENCES tenants(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS journal_entries (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tenant_id INT UNSIGNED NOT NULL,
  branch_id INT UNSIGNED NULL,
  journal_no VARCHAR(30) NOT NULL,
  entry_date DATE NOT NULL,
  description VARCHAR(255) NOT NULL,
  source_type VARCHAR(30) NULL,
  source_id INT UNSIGNED NULL,
  status ENUM('posted','reversed') NOT NULL DEFAULT 'posted',
  reversal_of INT UNSIGNED NULL,
  created_by INT UNSIGNED NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_jno (tenant_id, journal_no),
  KEY idx_je_date (tenant_id, entry_date),
  KEY idx_je_src (source_type, source_id),
  FOREIGN KEY (tenant_id) REFERENCES tenants(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS journal_lines (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tenant_id INT UNSIGNED NOT NULL,
  journal_id INT UNSIGNED NOT NULL,
  account_id INT UNSIGNED NOT NULL,
  debit DECIMAL(15,2) NOT NULL DEFAULT 0,
  credit DECIMAL(15,2) NOT NULL DEFAULT 0,
  memo VARCHAR(255) NULL,
  KEY idx_jl_acc (tenant_id, account_id),
  FOREIGN KEY (journal_id) REFERENCES journal_entries(id),
  FOREIGN KEY (account_id) REFERENCES chart_of_accounts(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS expenses (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tenant_id INT UNSIGNED NOT NULL,
  branch_id INT UNSIGNED NULL,
  expense_date DATE NOT NULL,
  account_id INT UNSIGNED NOT NULL,
  paid_from_account_id INT UNSIGNED NOT NULL,
  amount DECIMAL(15,2) NOT NULL,
  payee VARCHAR(150) NULL,
  reference VARCHAR(100) NULL,
  description VARCHAR(255) NULL,
  journal_id INT UNSIGNED NULL,
  created_by INT UNSIGNED NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (tenant_id) REFERENCES tenants(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS accounting_periods (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tenant_id INT UNSIGNED NOT NULL,
  period_start DATE NOT NULL,
  period_end DATE NOT NULL,
  status ENUM('open','closed') NOT NULL DEFAULT 'closed',
  closed_by INT UNSIGNED NULL,
  closed_at DATETIME NULL,
  UNIQUE KEY uq_period (tenant_id, period_start),
  FOREIGN KEY (tenant_id) REFERENCES tenants(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS bank_reconciliations (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tenant_id INT UNSIGNED NOT NULL,
  account_id INT UNSIGNED NOT NULL,
  statement_date DATE NOT NULL,
  statement_balance DECIMAL(15,2) NOT NULL,
  book_balance DECIMAL(15,2) NOT NULL,
  difference DECIMAL(15,2) NOT NULL,
  note VARCHAR(255) NULL,
  created_by INT UNSIGNED NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (tenant_id) REFERENCES tenants(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------------------------------------------------------------- loans
CREATE TABLE IF NOT EXISTS loans (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tenant_id INT UNSIGNED NOT NULL,
  branch_id INT UNSIGNED NOT NULL,
  customer_id INT UNSIGNED NOT NULL,
  application_id INT UNSIGNED NOT NULL,
  topup_of_loan_id INT UNSIGNED NULL,
  topup_payoff DECIMAL(15,2) NULL,
  product_version_id INT UNSIGNED NOT NULL,
  officer_id INT UNSIGNED NULL,
  loan_no VARCHAR(30) NOT NULL,
  principal DECIMAL(15,2) NOT NULL,
  interest_method ENUM('flat','reducing','bullet') NOT NULL,
  interest_rate DECIMAL(9,4) NOT NULL,
  rate_period ENUM('annual','monthly') NOT NULL,
  term INT NOT NULL,
  frequency ENUM('daily','weekly','fortnightly','monthly') NOT NULL,
  total_interest DECIMAL(15,2) NOT NULL,
  total_fees DECIMAL(15,2) NOT NULL DEFAULT 0,
  upfront_fees DECIMAL(15,2) NOT NULL DEFAULT 0,
  savings_deduction DECIMAL(15,2) NOT NULL DEFAULT 0,
  savings_account_id INT UNSIGNED NULL,
  net_disbursed DECIMAL(15,2) NOT NULL,
  total_payable DECIMAL(15,2) NOT NULL,
  disbursed_on DATE NOT NULL,
  first_due_date DATE NOT NULL,
  maturity_date DATE NOT NULL,
  status ENUM('active','settled','written_off','closed') NOT NULL DEFAULT 'active',
  disbursement_method VARCHAR(30) NOT NULL,
  disbursement_ref VARCHAR(100) NULL,
  cash_account_id INT UNSIGNED NOT NULL,
  days_overdue INT NOT NULL DEFAULT 0,
  arrears_amount DECIMAL(15,2) NOT NULL DEFAULT 0,
  settled_on DATE NULL,
  calc_snapshot MEDIUMTEXT NULL,
  disbursed_by INT UNSIGNED NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_loan_no (tenant_id, loan_no),
  UNIQUE KEY uq_loan_app (application_id),
  KEY idx_loan_status (tenant_id, status),
  FOREIGN KEY (tenant_id) REFERENCES tenants(id),
  FOREIGN KEY (customer_id) REFERENCES customers(id),
  FOREIGN KEY (application_id) REFERENCES loan_applications(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS loan_schedule_versions (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tenant_id INT UNSIGNED NOT NULL,
  loan_id INT UNSIGNED NOT NULL,
  version_no INT NOT NULL,
  reason VARCHAR(255) NOT NULL,
  effective_date DATE NOT NULL,
  is_current TINYINT(1) NOT NULL DEFAULT 1,
  approved_by INT UNSIGNED NULL,
  created_by INT UNSIGNED NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_lsv (loan_id, version_no),
  FOREIGN KEY (loan_id) REFERENCES loans(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS loan_schedules (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tenant_id INT UNSIGNED NOT NULL,
  loan_id INT UNSIGNED NOT NULL,
  version_id INT UNSIGNED NOT NULL,
  inst_no INT NOT NULL,
  due_date DATE NOT NULL,
  principal_due DECIMAL(15,2) NOT NULL DEFAULT 0,
  interest_due DECIMAL(15,2) NOT NULL DEFAULT 0,
  fee_due DECIMAL(15,2) NOT NULL DEFAULT 0,
  penalty_due DECIMAL(15,2) NOT NULL DEFAULT 0,
  principal_paid DECIMAL(15,2) NOT NULL DEFAULT 0,
  interest_paid DECIMAL(15,2) NOT NULL DEFAULT 0,
  fee_paid DECIMAL(15,2) NOT NULL DEFAULT 0,
  penalty_paid DECIMAL(15,2) NOT NULL DEFAULT 0,
  interest_waived DECIMAL(15,2) NOT NULL DEFAULT 0,
  balance_after DECIMAL(15,2) NOT NULL DEFAULT 0,
  penalty_assessed_to DATE NULL,
  status ENUM('pending','partial','paid','waived') NOT NULL DEFAULT 'pending',
  paid_on DATE NULL,
  KEY idx_ls_loan (loan_id, version_id, inst_no),
  KEY idx_ls_due (tenant_id, due_date, status),
  FOREIGN KEY (loan_id) REFERENCES loans(id),
  FOREIGN KEY (version_id) REFERENCES loan_schedule_versions(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS loan_transactions (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tenant_id INT UNSIGNED NOT NULL,
  branch_id INT UNSIGNED NOT NULL,
  loan_id INT UNSIGNED NOT NULL,
  txn_no VARCHAR(30) NOT NULL,
  txn_type ENUM('disbursement','repayment','settlement','reversal','waiver','writeoff','recovery') NOT NULL,
  txn_date DATE NOT NULL,
  amount DECIMAL(15,2) NOT NULL,
  principal DECIMAL(15,2) NOT NULL DEFAULT 0,
  interest DECIMAL(15,2) NOT NULL DEFAULT 0,
  fee DECIMAL(15,2) NOT NULL DEFAULT 0,
  penalty DECIMAL(15,2) NOT NULL DEFAULT 0,
  charge DECIMAL(15,2) NOT NULL DEFAULT 0,
  method VARCHAR(30) NULL,
  reference VARCHAR(100) NULL,
  cash_account_id INT UNSIGNED NULL,
  received_by INT UNSIGNED NULL,
  idempotency_key VARCHAR(64) NULL,
  source ENUM('web','mobile','offline','system') NOT NULL DEFAULT 'web',
  reversed_txn_id INT UNSIGNED NULL,
  is_reversed TINYINT(1) NOT NULL DEFAULT 0,
  journal_id INT UNSIGNED NULL,
  balance_after DECIMAL(15,2) NULL,
  notes VARCHAR(255) NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_txn_no (tenant_id, txn_no),
  UNIQUE KEY uq_idem (tenant_id, idempotency_key),
  KEY idx_txn_loan (loan_id),
  KEY idx_txn_date (tenant_id, txn_date, txn_type),
  FOREIGN KEY (loan_id) REFERENCES loans(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS payment_allocations (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tenant_id INT UNSIGNED NOT NULL,
  txn_id INT UNSIGNED NOT NULL,
  schedule_id INT UNSIGNED NOT NULL,
  principal DECIMAL(15,2) NOT NULL DEFAULT 0,
  interest DECIMAL(15,2) NOT NULL DEFAULT 0,
  fee DECIMAL(15,2) NOT NULL DEFAULT 0,
  penalty DECIMAL(15,2) NOT NULL DEFAULT 0,
  KEY idx_pa_txn (txn_id),
  FOREIGN KEY (txn_id) REFERENCES loan_transactions(id),
  FOREIGN KEY (schedule_id) REFERENCES loan_schedules(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS reversal_requests (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tenant_id INT UNSIGNED NOT NULL,
  txn_id INT UNSIGNED NOT NULL,
  reason VARCHAR(255) NOT NULL,
  status ENUM('pending','approved','rejected') NOT NULL DEFAULT 'pending',
  requested_by INT UNSIGNED NOT NULL,
  decided_by INT UNSIGNED NULL,
  decided_at DATETIME NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (txn_id) REFERENCES loan_transactions(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------------------------------------------------------------- collections & recovery
CREATE TABLE IF NOT EXISTS collection_routes (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tenant_id INT UNSIGNED NOT NULL,
  branch_id INT UNSIGNED NOT NULL,
  name VARCHAR(100) NOT NULL,
  officer_id INT UNSIGNED NULL,
  description VARCHAR(255) NULL,
  status ENUM('active','inactive') NOT NULL DEFAULT 'active',
  FOREIGN KEY (tenant_id) REFERENCES tenants(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS route_customers (
  route_id INT UNSIGNED NOT NULL,
  customer_id INT UNSIGNED NOT NULL,
  sequence INT NOT NULL DEFAULT 0,
  PRIMARY KEY (route_id, customer_id),
  FOREIGN KEY (route_id) REFERENCES collection_routes(id) ON DELETE CASCADE,
  FOREIGN KEY (customer_id) REFERENCES customers(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS collection_visits (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tenant_id INT UNSIGNED NOT NULL,
  loan_id INT UNSIGNED NOT NULL,
  officer_id INT UNSIGNED NOT NULL,
  visit_date DATE NOT NULL,
  outcome ENUM('paid','partial','promise','not_home','refused','other') NOT NULL,
  ptp_date DATE NULL,
  ptp_amount DECIMAL(15,2) NULL,
  note VARCHAR(255) NULL,
  lat DECIMAL(10,7) NULL,
  lng DECIMAL(10,7) NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (tenant_id) REFERENCES tenants(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS collection_sync_logs (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tenant_id INT UNSIGNED NOT NULL,
  user_id INT UNSIGNED NOT NULL,
  device_id VARCHAR(64) NULL,
  client_uuid VARCHAR(64) NOT NULL,
  payload TEXT NOT NULL,
  status ENUM('synced','duplicate','failed','resolved') NOT NULL,
  error VARCHAR(255) NULL,
  txn_id INT UNSIGNED NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_sync (tenant_id, status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS cash_reconciliations (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tenant_id INT UNSIGNED NOT NULL,
  branch_id INT UNSIGNED NULL,
  user_id INT UNSIGNED NOT NULL,
  recon_date DATE NOT NULL,
  system_amount DECIMAL(15,2) NOT NULL,
  counted_amount DECIMAL(15,2) NOT NULL,
  difference DECIMAL(15,2) NOT NULL,
  note VARCHAR(255) NULL,
  status ENUM('submitted','approved') NOT NULL DEFAULT 'submitted',
  approved_by INT UNSIGNED NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_recon (tenant_id, user_id, recon_date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS recovery_cases (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tenant_id INT UNSIGNED NOT NULL,
  loan_id INT UNSIGNED NOT NULL,
  assigned_to INT UNSIGNED NULL,
  status ENUM('open','dispute','hardship','escalated','legal','closed') NOT NULL DEFAULT 'open',
  priority ENUM('low','medium','high') NOT NULL DEFAULT 'medium',
  next_followup DATE NULL,
  notes TEXT NULL,
  opened_by INT UNSIGNED NULL,
  opened_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  closed_at DATETIME NULL,
  FOREIGN KEY (tenant_id) REFERENCES tenants(id),
  FOREIGN KEY (loan_id) REFERENCES loans(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS recovery_actions (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tenant_id INT UNSIGNED NOT NULL,
  case_id INT UNSIGNED NULL,
  loan_id INT UNSIGNED NOT NULL,
  action_type ENUM('call','visit','sms','letter','legal','other') NOT NULL,
  outcome VARCHAR(255) NULL,
  ptp_date DATE NULL,
  ptp_amount DECIMAL(15,2) NULL,
  ptp_status ENUM('none','pending','kept','broken') NOT NULL DEFAULT 'none',
  next_followup DATE NULL,
  user_id INT UNSIGNED NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_ra_loan (loan_id),
  FOREIGN KEY (tenant_id) REFERENCES tenants(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------------------------------------------------------------- notifications
CREATE TABLE IF NOT EXISTS sms_templates (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tenant_id INT UNSIGNED NOT NULL,
  event_key VARCHAR(40) NOT NULL,
  language ENUM('en','si','ta') NOT NULL,
  body TEXT NOT NULL,
  active TINYINT(1) NOT NULL DEFAULT 1,
  UNIQUE KEY uq_tpl (tenant_id, event_key, language),
  FOREIGN KEY (tenant_id) REFERENCES tenants(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS sms_logs (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tenant_id INT UNSIGNED NULL,
  customer_id INT UNSIGNED NULL,
  loan_id INT UNSIGNED NULL,
  event_key VARCHAR(40) NULL,
  mobile VARCHAR(20) NOT NULL,
  message TEXT NOT NULL,
  transaction_id BIGINT UNSIGNED NULL,
  campaign_id VARCHAR(40) NULL,
  status ENUM('queued','sent','failed','skipped') NOT NULL DEFAULT 'queued',
  campaign_status VARCHAR(40) NULL,
  provider_response TEXT NULL,
  attempts INT NOT NULL DEFAULT 0,
  created_by INT UNSIGNED NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  sent_at DATETIME NULL,
  KEY idx_sms_tenant (tenant_id, created_at),
  KEY idx_sms_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

SET FOREIGN_KEY_CHECKS = 1;
