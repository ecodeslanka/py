-- Yelo Marketing Management System v2.0 - initial schema
-- MySQL 8 / MariaDB 10.6+, InnoDB, utf8mb4
-- Old table and column names are kept so old data can be copied across.

CREATE TABLE IF NOT EXISTS settings (
  `key` VARCHAR(100) NOT NULL PRIMARY KEY,
  `value` TEXT NULL,
  updated_at DATETIME NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS branches (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  code VARCHAR(30) NOT NULL,
  name VARCHAR(150) NOT NULL,
  address VARCHAR(255) NULL,
  email VARCHAR(150) NULL,
  contact1 VARCHAR(30) NULL,
  contact2 VARCHAR(30) NULL,
  created_by BIGINT UNSIGNED NULL, updated_by BIGINT UNSIGNED NULL,
  created_at DATETIME NULL, updated_at DATETIME NULL, deleted_at DATETIME NULL,
  UNIQUE KEY uq_branches_code (code)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS roles (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(80) NOT NULL,
  description VARCHAR(255) NULL,
  is_system TINYINT(1) NOT NULL DEFAULT 0,
  created_at DATETIME NULL, updated_at DATETIME NULL,
  UNIQUE KEY uq_roles_name (name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS role_permissions (
  role_id BIGINT UNSIGNED NOT NULL,
  permission VARCHAR(100) NOT NULL,
  PRIMARY KEY (role_id, permission),
  CONSTRAINT fk_rp_role FOREIGN KEY (role_id) REFERENCES roles(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS employees (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  employee_type VARCHAR(40) NOT NULL,
  employee_code VARCHAR(20) NOT NULL,
  employee_name VARCHAR(150) NOT NULL,
  phone VARCHAR(30) NULL,
  nic VARCHAR(20) NULL,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  created_by BIGINT UNSIGNED NULL, updated_by BIGINT UNSIGNED NULL,
  created_at DATETIME NULL, updated_at DATETIME NULL, deleted_at DATETIME NULL,
  UNIQUE KEY uq_emp_code (employee_code)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS users (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(150) NOT NULL,
  username VARCHAR(60) NOT NULL,
  description VARCHAR(255) NULL,
  email VARCHAR(150) NULL,
  mobile VARCHAR(30) NULL,
  password VARCHAR(255) NOT NULL,
  role_id BIGINT UNSIGNED NULL,
  branch_id BIGINT UNSIGNED NULL,
  employee_id BIGINT UNSIGNED NULL,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  must_change_password TINYINT(1) NOT NULL DEFAULT 0,
  failed_attempts INT NOT NULL DEFAULT 0,
  locked_until DATETIME NULL,
  last_login_at DATETIME NULL,
  last_login_ip VARCHAR(45) NULL,
  created_by BIGINT UNSIGNED NULL, updated_by BIGINT UNSIGNED NULL,
  created_at DATETIME NULL, updated_at DATETIME NULL, deleted_at DATETIME NULL,
  UNIQUE KEY uq_users_username (username),
  CONSTRAINT fk_users_role FOREIGN KEY (role_id) REFERENCES roles(id) ON DELETE RESTRICT,
  CONSTRAINT fk_users_branch FOREIGN KEY (branch_id) REFERENCES branches(id) ON DELETE RESTRICT,
  CONSTRAINT fk_users_emp FOREIGN KEY (employee_id) REFERENCES employees(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS activity_log (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  log_name VARCHAR(60) NULL,
  description VARCHAR(255) NOT NULL,
  subject_type VARCHAR(80) NULL,
  subject_id BIGINT UNSIGNED NULL,
  causer_id BIGINT UNSIGNED NULL,
  properties LONGTEXT NULL,
  ip VARCHAR(45) NULL,
  created_at DATETIME NOT NULL,
  KEY ix_al_subject (subject_type, subject_id),
  KEY ix_al_causer (causer_id),
  KEY ix_al_created (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS categories (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  code VARCHAR(30) NOT NULL,
  name VARCHAR(150) NOT NULL,
  created_by BIGINT UNSIGNED NULL, updated_by BIGINT UNSIGNED NULL,
  created_at DATETIME NULL, updated_at DATETIME NULL, deleted_at DATETIME NULL,
  UNIQUE KEY uq_cat_code (code)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS items (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  category_id BIGINT UNSIGNED NOT NULL,
  item_code VARCHAR(40) NOT NULL,
  item_name VARCHAR(200) NOT NULL,
  ref_name VARCHAR(200) NULL,
  gold_type VARCHAR(40) NULL,
  carat VARCHAR(20) NULL,
  weight_grams DECIMAL(10,3) NOT NULL DEFAULT 0,
  weight_lb DECIMAL(10,3) NOT NULL DEFAULT 0,
  cost_price DECIMAL(12,2) NOT NULL DEFAULT 0,
  purchase_price DECIMAL(12,2) NOT NULL DEFAULT 0,
  assortment_price DECIMAL(12,2) NOT NULL DEFAULT 0,
  ready_cash_price DECIMAL(12,2) NOT NULL DEFAULT 0,
  assortment_markup_pct DECIMAL(6,2) NULL,
  ready_cash_markup_pct DECIMAL(6,2) NULL,
  reorder_level INT NOT NULL DEFAULT 0,
  reorder_qty INT NOT NULL DEFAULT 0,
  warranty VARCHAR(100) NULL,
  manufacturer_name VARCHAR(150) NULL,
  manufacturer_code VARCHAR(60) NULL,
  manufacturer_item_name VARCHAR(150) NULL,
  item_image VARCHAR(255) NULL,
  opening_stock_updated TINYINT(1) NOT NULL DEFAULT 0,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  created_by BIGINT UNSIGNED NULL, updated_by BIGINT UNSIGNED NULL,
  created_at DATETIME NULL, updated_at DATETIME NULL, deleted_at DATETIME NULL,
  UNIQUE KEY uq_item_code (item_code),
  KEY ix_items_cat (category_id),
  KEY ix_items_cost (cost_price),
  CONSTRAINT fk_items_cat FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS plans (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  plan_code VARCHAR(30) NOT NULL,
  installment_value DECIMAL(12,2) NOT NULL DEFAULT 0,
  repayment_count INT NOT NULL DEFAULT 1,
  total_amount DECIMAL(12,2) NOT NULL DEFAULT 0,
  created_by BIGINT UNSIGNED NULL, updated_by BIGINT UNSIGNED NULL,
  created_at DATETIME NULL, updated_at DATETIME NULL, deleted_at DATETIME NULL,
  UNIQUE KEY uq_plan_code (plan_code)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS routes (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  route_code VARCHAR(30) NOT NULL,
  route_name VARCHAR(150) NOT NULL,
  branch_id BIGINT UNSIGNED NULL,
  default_rep_id BIGINT UNSIGNED NULL,
  default_driver_id BIGINT UNSIGNED NULL,
  created_by BIGINT UNSIGNED NULL, updated_by BIGINT UNSIGNED NULL,
  created_at DATETIME NULL, updated_at DATETIME NULL, deleted_at DATETIME NULL,
  UNIQUE KEY uq_route_code (route_code),
  CONSTRAINT fk_routes_branch FOREIGN KEY (branch_id) REFERENCES branches(id) ON DELETE RESTRICT,
  CONSTRAINT fk_routes_rep FOREIGN KEY (default_rep_id) REFERENCES employees(id) ON DELETE RESTRICT,
  CONSTRAINT fk_routes_drv FOREIGN KEY (default_driver_id) REFERENCES employees(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS customers (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  customer_code VARCHAR(40) NOT NULL,
  customer_name VARCHAR(200) NOT NULL,
  route_id BIGINT UNSIGNED NOT NULL,
  address VARCHAR(255) NULL,
  phone1 VARCHAR(30) NULL,
  phone2 VARCHAR(30) NULL,
  nic VARCHAR(20) NULL,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  created_by BIGINT UNSIGNED NULL, updated_by BIGINT UNSIGNED NULL,
  created_at DATETIME NULL, updated_at DATETIME NULL, deleted_at DATETIME NULL,
  UNIQUE KEY uq_cust_route_code (route_id, customer_code),
  KEY ix_cust_name (customer_name),
  CONSTRAINT fk_cust_route FOREIGN KEY (route_id) REFERENCES routes(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS suppliers (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  supplier_code VARCHAR(30) NOT NULL,
  supplier_name VARCHAR(200) NOT NULL,
  contact_person VARCHAR(150) NULL,
  address VARCHAR(255) NULL,
  contact1 VARCHAR(30) NULL,
  contact2 VARCHAR(30) NULL,
  email VARCHAR(150) NULL,
  br_no VARCHAR(50) NULL,
  vat_no VARCHAR(50) NULL,
  credit_days INT NOT NULL DEFAULT 0,
  credit_limit DECIMAL(12,2) NOT NULL DEFAULT 0,
  opening_balance DECIMAL(12,2) NOT NULL DEFAULT 0,
  opening_date DATE NULL,
  bank_name VARCHAR(100) NULL,
  bank_branch VARCHAR(100) NULL,
  account_name VARCHAR(150) NULL,
  account_no VARCHAR(50) NULL,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  created_by BIGINT UNSIGNED NULL, updated_by BIGINT UNSIGNED NULL,
  created_at DATETIME NULL, updated_at DATETIME NULL, deleted_at DATETIME NULL,
  UNIQUE KEY uq_sup_code (supplier_code)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS price_update_history (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  range_start DECIMAL(12,2) NOT NULL,
  range_end DECIMAL(12,2) NOT NULL,
  assortment_pct DECIMAL(6,2) NOT NULL,
  ready_cash_pct DECIMAL(6,2) NOT NULL,
  items_count INT NOT NULL DEFAULT 0,
  updated_by BIGINT UNSIGNED NULL,
  updated_at DATETIME NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Purchase side ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS purchase_orders (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  po_no VARCHAR(30) NOT NULL,
  supplier_id BIGINT UNSIGNED NOT NULL,
  po_date DATE NOT NULL,
  expected_date DATE NULL,
  status VARCHAR(20) NOT NULL DEFAULT 'draft',
  total DECIMAL(12,2) NOT NULL DEFAULT 0,
  remarks VARCHAR(255) NULL,
  created_by BIGINT UNSIGNED NULL, updated_by BIGINT UNSIGNED NULL,
  created_at DATETIME NULL, updated_at DATETIME NULL, deleted_at DATETIME NULL,
  UNIQUE KEY uq_po_no (po_no),
  CONSTRAINT fk_po_sup FOREIGN KEY (supplier_id) REFERENCES suppliers(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS purchase_order_items (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  po_id BIGINT UNSIGNED NOT NULL,
  item_id BIGINT UNSIGNED NOT NULL,
  qty INT NOT NULL DEFAULT 0,
  price DECIMAL(12,2) NOT NULL DEFAULT 0,
  received_qty INT NOT NULL DEFAULT 0,
  CONSTRAINT fk_poi_po FOREIGN KEY (po_id) REFERENCES purchase_orders(id) ON DELETE CASCADE,
  CONSTRAINT fk_poi_item FOREIGN KEY (item_id) REFERENCES items(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS grns (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  grn_no VARCHAR(30) NOT NULL,
  supplier_id BIGINT UNSIGNED NOT NULL,
  supplier_invoice_no VARCHAR(60) NOT NULL,
  supplier_invoice_date DATE NOT NULL,
  supplier_invoice_total DECIMAL(12,2) NOT NULL DEFAULT 0,
  grn_date DATE NOT NULL,
  po_id BIGINT UNSIGNED NULL,
  po_ref VARCHAR(60) NULL,
  received_by VARCHAR(150) NULL,
  remarks VARCHAR(255) NULL,
  gross_amount DECIMAL(12,2) NOT NULL DEFAULT 0,
  discount_amount DECIMAL(12,2) NOT NULL DEFAULT 0,
  tax_pct DECIMAL(6,2) NOT NULL DEFAULT 0,
  tax_amount DECIMAL(12,2) NOT NULL DEFAULT 0,
  other_charges DECIMAL(12,2) NOT NULL DEFAULT 0,
  net_amount DECIMAL(12,2) NOT NULL DEFAULT 0,
  paid_amount DECIMAL(12,2) NOT NULL DEFAULT 0,
  balance_amount DECIMAL(12,2) NOT NULL DEFAULT 0,
  due_date DATE NULL,
  payment_status VARCHAR(20) NOT NULL DEFAULT 'unpaid',
  status VARCHAR(20) NOT NULL DEFAULT 'draft',
  attachment_path VARCHAR(255) NULL,
  posted_by BIGINT UNSIGNED NULL,
  posted_at DATETIME NULL,
  created_by BIGINT UNSIGNED NULL, updated_by BIGINT UNSIGNED NULL,
  created_at DATETIME NULL, updated_at DATETIME NULL, deleted_at DATETIME NULL,
  UNIQUE KEY uq_grn_no (grn_no),
  UNIQUE KEY uq_grn_sup_inv (supplier_id, supplier_invoice_no),
  CONSTRAINT fk_grn_sup FOREIGN KEY (supplier_id) REFERENCES suppliers(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS grn_items (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  grn_id BIGINT UNSIGNED NOT NULL,
  item_id BIGINT UNSIGNED NOT NULL,
  qty INT NOT NULL DEFAULT 0,
  free_qty INT NOT NULL DEFAULT 0,
  purchase_price DECIMAL(12,2) NOT NULL DEFAULT 0,
  discount DECIMAL(12,2) NOT NULL DEFAULT 0,
  line_total DECIMAL(12,2) NOT NULL DEFAULT 0,
  landed_cost DECIMAL(12,2) NOT NULL DEFAULT 0,
  last_purchase_price DECIMAL(12,2) NOT NULL DEFAULT 0,
  assortment_price DECIMAL(12,2) NOT NULL DEFAULT 0,
  ready_cash_price DECIMAL(12,2) NOT NULL DEFAULT 0,
  batch_id BIGINT UNSIGNED NULL,
  CONSTRAINT fk_grni_grn FOREIGN KEY (grn_id) REFERENCES grns(id) ON DELETE CASCADE,
  CONSTRAINT fk_grni_item FOREIGN KEY (item_id) REFERENCES items(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS item_batches (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  batch_no VARCHAR(60) NOT NULL,
  item_id BIGINT UNSIGNED NOT NULL,
  supplier_id BIGINT UNSIGNED NULL,
  grn_item_id BIGINT UNSIGNED NULL,
  source VARCHAR(20) NOT NULL DEFAULT 'grn',
  received_date DATE NOT NULL,
  qty_received INT NOT NULL DEFAULT 0,
  free_qty INT NOT NULL DEFAULT 0,
  purchase_price DECIMAL(12,2) NOT NULL DEFAULT 0,
  landed_cost DECIMAL(12,2) NOT NULL DEFAULT 0,
  assortment_price DECIMAL(12,2) NOT NULL DEFAULT 0,
  ready_cash_price DECIMAL(12,2) NOT NULL DEFAULT 0,
  status VARCHAR(20) NOT NULL DEFAULT 'open',
  created_by BIGINT UNSIGNED NULL,
  created_at DATETIME NULL, updated_at DATETIME NULL,
  UNIQUE KEY uq_batch_no (batch_no),
  KEY ix_batch_fifo (item_id, status, received_date),
  CONSTRAINT fk_batch_item FOREIGN KEY (item_id) REFERENCES items(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- route_id = 0 means the warehouse
CREATE TABLE IF NOT EXISTS batch_locations (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  batch_id BIGINT UNSIGNED NOT NULL,
  item_id BIGINT UNSIGNED NOT NULL,
  location_type VARCHAR(12) NOT NULL DEFAULT 'warehouse',
  route_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
  qty_good INT NOT NULL DEFAULT 0,
  qty_damaged INT NOT NULL DEFAULT 0,
  updated_at DATETIME NULL,
  UNIQUE KEY uq_bl (batch_id, route_id),
  KEY ix_bl_item (item_id, route_id),
  CONSTRAINT fk_bl_batch FOREIGN KEY (batch_id) REFERENCES item_batches(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS item_movements (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  moved_at DATETIME NOT NULL,
  item_id BIGINT UNSIGNED NOT NULL,
  batch_id BIGINT UNSIGNED NULL,
  location_type VARCHAR(12) NOT NULL,
  route_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
  movement_type VARCHAR(30) NOT NULL,
  qty_in INT NOT NULL DEFAULT 0,
  qty_out INT NOT NULL DEFAULT 0,
  item_balance_after INT NOT NULL DEFAULT 0,
  batch_balance_after INT NOT NULL DEFAULT 0,
  condition_status VARCHAR(10) NOT NULL DEFAULT 'good',
  unit_cost DECIMAL(12,2) NOT NULL DEFAULT 0,
  reference_type VARCHAR(30) NULL,
  reference_id BIGINT UNSIGNED NULL,
  reference_no VARCHAR(60) NULL,
  customer_id BIGINT UNSIGNED NULL,
  remarks VARCHAR(255) NULL,
  created_by BIGINT UNSIGNED NULL,
  KEY ix_mv_item (item_id, moved_at),
  KEY ix_mv_batch (batch_id),
  KEY ix_mv_ref (reference_type, reference_id),
  KEY ix_mv_route (route_id, item_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS item_price_logs (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  item_id BIGINT UNSIGNED NOT NULL,
  batch_id BIGINT UNSIGNED NULL,
  price_type VARCHAR(30) NOT NULL,
  old_price DECIMAL(12,2) NOT NULL DEFAULT 0,
  new_price DECIMAL(12,2) NOT NULL DEFAULT 0,
  change_pct DECIMAL(8,2) NOT NULL DEFAULT 0,
  source VARCHAR(30) NOT NULL,
  reference_no VARCHAR(60) NULL,
  reason VARCHAR(255) NULL,
  status VARCHAR(20) NOT NULL DEFAULT 'applied',
  approved_by BIGINT UNSIGNED NULL,
  approved_at DATETIME NULL,
  created_by BIGINT UNSIGNED NULL,
  created_at DATETIME NOT NULL,
  KEY ix_ipl_item (item_id, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS supplier_returns (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  return_no VARCHAR(30) NOT NULL,
  supplier_id BIGINT UNSIGNED NOT NULL,
  return_date DATE NOT NULL,
  reason VARCHAR(255) NULL,
  total DECIMAL(12,2) NOT NULL DEFAULT 0,
  status VARCHAR(20) NOT NULL DEFAULT 'draft',
  posted_by BIGINT UNSIGNED NULL, posted_at DATETIME NULL,
  created_by BIGINT UNSIGNED NULL, updated_by BIGINT UNSIGNED NULL,
  created_at DATETIME NULL, updated_at DATETIME NULL, deleted_at DATETIME NULL,
  UNIQUE KEY uq_ret_no (return_no),
  CONSTRAINT fk_sr_sup FOREIGN KEY (supplier_id) REFERENCES suppliers(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS supplier_return_items (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  return_id BIGINT UNSIGNED NOT NULL,
  item_id BIGINT UNSIGNED NOT NULL,
  batch_id BIGINT UNSIGNED NOT NULL,
  qty INT NOT NULL DEFAULT 0,
  condition_status VARCHAR(10) NOT NULL DEFAULT 'good',
  purchase_price DECIMAL(12,2) NOT NULL DEFAULT 0,
  CONSTRAINT fk_sri_ret FOREIGN KEY (return_id) REFERENCES supplier_returns(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS supplier_payments (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  payment_no VARCHAR(30) NOT NULL,
  supplier_id BIGINT UNSIGNED NOT NULL,
  payment_date DATE NOT NULL,
  method VARCHAR(20) NOT NULL DEFAULT 'cash',
  cheque_no VARCHAR(40) NULL,
  cheque_date DATE NULL,
  bank VARCHAR(100) NULL,
  amount DECIMAL(12,2) NOT NULL DEFAULT 0,
  remarks VARCHAR(255) NULL,
  status VARCHAR(20) NOT NULL DEFAULT 'posted',
  created_by BIGINT UNSIGNED NULL, updated_by BIGINT UNSIGNED NULL,
  created_at DATETIME NULL, updated_at DATETIME NULL, deleted_at DATETIME NULL,
  UNIQUE KEY uq_pay_no (payment_no),
  CONSTRAINT fk_sp_sup FOREIGN KEY (supplier_id) REFERENCES suppliers(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS supplier_payment_allocations (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  payment_id BIGINT UNSIGNED NOT NULL,
  grn_id BIGINT UNSIGNED NOT NULL,
  amount DECIMAL(12,2) NOT NULL DEFAULT 0,
  CONSTRAINT fk_spa_pay FOREIGN KEY (payment_id) REFERENCES supplier_payments(id) ON DELETE CASCADE,
  CONSTRAINT fk_spa_grn FOREIGN KEY (grn_id) REFERENCES grns(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS supplier_ledger (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  supplier_id BIGINT UNSIGNED NOT NULL,
  entry_date DATE NOT NULL,
  entry_type VARCHAR(20) NOT NULL,
  reference_id BIGINT UNSIGNED NULL,
  reference_no VARCHAR(60) NULL,
  debit DECIMAL(12,2) NOT NULL DEFAULT 0,
  credit DECIMAL(12,2) NOT NULL DEFAULT 0,
  balance_after DECIMAL(12,2) NOT NULL DEFAULT 0,
  remarks VARCHAR(255) NULL,
  created_by BIGINT UNSIGNED NULL,
  created_at DATETIME NOT NULL,
  KEY ix_sl_sup (supplier_id, id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS stock_adjustments (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  adj_no VARCHAR(30) NOT NULL,
  adj_date DATE NOT NULL,
  route_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
  reason VARCHAR(255) NOT NULL,
  reference VARCHAR(100) NOT NULL,
  status VARCHAR(20) NOT NULL DEFAULT 'posted',
  created_by BIGINT UNSIGNED NULL,
  created_at DATETIME NULL,
  UNIQUE KEY uq_adj_no (adj_no)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS stock_adjustment_items (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  adjustment_id BIGINT UNSIGNED NOT NULL,
  item_id BIGINT UNSIGNED NOT NULL,
  batch_id BIGINT UNSIGNED NOT NULL,
  adj_type VARCHAR(20) NOT NULL,
  qty INT NOT NULL,
  CONSTRAINT fk_sai_adj FOREIGN KEY (adjustment_id) REFERENCES stock_adjustments(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Samples ------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS samples (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  plan_id BIGINT UNSIGNED NULL,
  customer_id BIGINT UNSIGNED NULL,
  sample_name VARCHAR(200) NOT NULL,
  sample_code VARCHAR(40) NOT NULL,
  total DECIMAL(12,2) NOT NULL DEFAULT 0,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  created_by BIGINT UNSIGNED NULL, updated_by BIGINT UNSIGNED NULL,
  created_at DATETIME NULL, updated_at DATETIME NULL, deleted_at DATETIME NULL,
  UNIQUE KEY uq_sample_code (sample_code),
  CONSTRAINT fk_sample_plan FOREIGN KEY (plan_id) REFERENCES plans(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS sample_items (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  sample_id BIGINT UNSIGNED NOT NULL,
  item_id BIGINT UNSIGNED NOT NULL,
  qty INT NOT NULL DEFAULT 1,
  price DECIMAL(12,2) NOT NULL DEFAULT 0,
  CONSTRAINT fk_si_sample FOREIGN KEY (sample_id) REFERENCES samples(id) ON DELETE CASCADE,
  CONSTRAINT fk_si_item FOREIGN KEY (item_id) REFERENCES items(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS customer_samples (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  customer_id BIGINT UNSIGNED NOT NULL,
  sample_id BIGINT UNSIGNED NOT NULL,
  route_id BIGINT UNSIGNED NOT NULL,
  driver_id BIGINT UNSIGNED NULL,
  representative_id BIGINT UNSIGNED NULL,
  customer_sample_code VARCHAR(40) NOT NULL,
  assigned_date DATE NOT NULL,
  last_update DATETIME NULL,
  status VARCHAR(40) NOT NULL DEFAULT 'Assigned',
  status2 TINYINT NULL,
  total DECIMAL(12,2) NOT NULL DEFAULT 0,
  is_removed TINYINT(1) NOT NULL DEFAULT 0,
  removed_reason VARCHAR(255) NULL,
  removed_at DATETIME NULL,
  removed_by BIGINT UNSIGNED NULL,
  created_by BIGINT UNSIGNED NULL, updated_by BIGINT UNSIGNED NULL,
  created_at DATETIME NULL, updated_at DATETIME NULL,
  UNIQUE KEY uq_cs_code (customer_sample_code),
  KEY ix_cs_cust_status (customer_id, status),
  KEY ix_cs_route (route_id),
  CONSTRAINT fk_cs_cust FOREIGN KEY (customer_id) REFERENCES customers(id) ON DELETE RESTRICT,
  CONSTRAINT fk_cs_sample FOREIGN KEY (sample_id) REFERENCES samples(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS customer_sample_items (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  customer_sample_id BIGINT UNSIGNED NOT NULL,
  item_id BIGINT UNSIGNED NOT NULL,
  batch_id BIGINT UNSIGNED NULL,
  qty INT NOT NULL DEFAULT 0,
  price DECIMAL(12,2) NOT NULL DEFAULT 0,
  CONSTRAINT fk_csi_cs FOREIGN KEY (customer_sample_id) REFERENCES customer_samples(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS status_history (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  sample_id BIGINT UNSIGNED NOT NULL COMMENT 'customer_samples.id',
  status VARCHAR(40) NOT NULL,
  status2 TINYINT NULL,
  previous_status VARCHAR(40) NULL,
  previous_status2 TINYINT NULL,
  remarks VARCHAR(255) NULL,
  is_reversed TINYINT(1) NOT NULL DEFAULT 0,
  updated_by BIGINT UNSIGNED NULL,
  updated_at DATETIME NOT NULL,
  KEY ix_sh_sample (sample_id, id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Sales orders and order sheets ------------------------------------------
CREATE TABLE IF NOT EXISTS sales_orders (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  order_no VARCHAR(30) NOT NULL,
  route_id BIGINT UNSIGNED NOT NULL,
  customer_id BIGINT UNSIGNED NULL,
  order_month CHAR(7) NOT NULL,
  status VARCHAR(20) NOT NULL DEFAULT 'open',
  remarks VARCHAR(255) NULL,
  created_by BIGINT UNSIGNED NULL, updated_by BIGINT UNSIGNED NULL,
  created_at DATETIME NULL, updated_at DATETIME NULL, deleted_at DATETIME NULL,
  UNIQUE KEY uq_so_no (order_no),
  CONSTRAINT fk_so_route FOREIGN KEY (route_id) REFERENCES routes(id) ON DELETE RESTRICT,
  CONSTRAINT fk_so_cust FOREIGN KEY (customer_id) REFERENCES customers(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS sales_order_items (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  order_id BIGINT UNSIGNED NOT NULL,
  item_id BIGINT UNSIGNED NOT NULL,
  qty INT NOT NULL DEFAULT 0,
  qty_multiplier INT NOT NULL DEFAULT 1,
  list_no INT NULL,
  sample_id BIGINT UNSIGNED NULL,
  CONSTRAINT fk_soi_so FOREIGN KEY (order_id) REFERENCES sales_orders(id) ON DELETE CASCADE,
  CONSTRAINT fk_soi_item FOREIGN KEY (item_id) REFERENCES items(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS order_sheets (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  order_sheet_no VARCHAR(40) NOT NULL,
  order_month CHAR(7) NOT NULL,
  route_id BIGINT UNSIGNED NOT NULL,
  sales_order_id BIGINT UNSIGNED NULL,
  status VARCHAR(30) NOT NULL DEFAULT 'pending',
  remarks VARCHAR(255) NULL,
  loaded_at DATETIME NULL, loaded_by BIGINT UNSIGNED NULL,
  stock_out_at DATETIME NULL, stock_out_by BIGINT UNSIGNED NULL,
  unloaded_at DATETIME NULL, unloaded_by BIGINT UNSIGNED NULL,
  completed_at DATETIME NULL, completed_by BIGINT UNSIGNED NULL,
  created_by BIGINT UNSIGNED NULL, updated_by BIGINT UNSIGNED NULL,
  created_at DATETIME NULL, updated_at DATETIME NULL, deleted_at DATETIME NULL,
  UNIQUE KEY uq_os_no (order_sheet_no),
  KEY ix_os_route_month (route_id, order_month),
  CONSTRAINT fk_os_route FOREIGN KEY (route_id) REFERENCES routes(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS order_sheet_items (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  order_sheet_id BIGINT UNSIGNED NOT NULL,
  item_id BIGINT UNSIGNED NOT NULL,
  order_qty INT NOT NULL DEFAULT 0,
  sample_qty INT NOT NULL DEFAULT 0,
  loading_qty INT NOT NULL DEFAULT 0,
  route_balance_qty INT NOT NULL DEFAULT 0,
  unloading_qty INT NOT NULL DEFAULT 0,
  damaged_qty INT NOT NULL DEFAULT 0,
  remain_qty INT NOT NULL DEFAULT 0,
  UNIQUE KEY uq_osi (order_sheet_id, item_id),
  CONSTRAINT fk_osi_os FOREIGN KEY (order_sheet_id) REFERENCES order_sheets(id) ON DELETE CASCADE,
  CONSTRAINT fk_osi_item FOREIGN KEY (item_id) REFERENCES items(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS order_sheet_item_batches (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  order_sheet_item_id BIGINT UNSIGNED NOT NULL,
  batch_id BIGINT UNSIGNED NOT NULL,
  kind VARCHAR(12) NOT NULL DEFAULT 'loading',
  qty INT NOT NULL DEFAULT 0,
  KEY ix_osib (order_sheet_item_id),
  CONSTRAINT fk_osib_osi FOREIGN KEY (order_sheet_item_id) REFERENCES order_sheet_items(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- System -------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS update_history (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  version_from VARCHAR(30) NULL,
  version_to VARCHAR(30) NULL,
  file_name VARCHAR(255) NULL,
  files_count INT NOT NULL DEFAULT 0,
  migrations_run TEXT NULL,
  backup_file VARCHAR(255) NULL,
  status VARCHAR(20) NOT NULL,
  message TEXT NULL,
  applied_by BIGINT UNSIGNED NULL,
  applied_at DATETIME NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
