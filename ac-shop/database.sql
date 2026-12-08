-- AC Shop Management System - MySQL schema
-- (The app runs this automatically on first start; you can also import it in phpMyAdmin.)

CREATE TABLE IF NOT EXISTS settings (
  skey VARCHAR(80) NOT NULL PRIMARY KEY,
  svalue MEDIUMTEXT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_type ENUM('admin','staff') NOT NULL DEFAULT 'staff',
  username VARCHAR(60) NOT NULL UNIQUE,
  full_name VARCHAR(120) NULL,
  description VARCHAR(255) NULL,
  password_hash VARCHAR(255) NOT NULL,
  active TINYINT(1) NOT NULL DEFAULT 1,
  last_login DATETIME NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS warranties (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(120) NOT NULL,
  description TEXT NULL,
  period_unit ENUM('days','weeks','months','years') NOT NULL DEFAULT 'months',
  period_count INT NOT NULL DEFAULT 12,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS items (
  id INT AUTO_INCREMENT PRIMARY KEY,
  item_code VARCHAR(60) NOT NULL UNIQUE,
  name VARCHAR(200) NOT NULL,
  description TEXT NULL,
  cost_price DECIMAL(14,2) NOT NULL DEFAULT 0,
  selling_price DECIMAL(14,2) NOT NULL DEFAULT 0,
  stock_qty DECIMAL(14,2) NOT NULL DEFAULT 0,
  track_serial TINYINT(1) NOT NULL DEFAULT 0,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS item_warranties (
  item_id INT NOT NULL,
  warranty_id INT NOT NULL,
  PRIMARY KEY (item_id, warranty_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Service plan of an item: each row = one service visit N months after sale
CREATE TABLE IF NOT EXISTS item_services (
  id INT AUTO_INCREMENT PRIMARY KEY,
  item_id INT NOT NULL,
  label VARCHAR(120) NOT NULL,
  after_months INT NOT NULL,
  is_free TINYINT(1) NOT NULL DEFAULT 1,
  KEY (item_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS item_serials (
  id INT AUTO_INCREMENT PRIMARY KEY,
  item_id INT NOT NULL,
  serial_no VARCHAR(120) NOT NULL,
  status ENUM('in_stock','sold','removed') NOT NULL DEFAULT 'in_stock',
  invoice_id INT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_item_serial (item_id, serial_no),
  KEY (serial_no)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS stock_log (
  id INT AUTO_INCREMENT PRIMARY KEY,
  item_id INT NOT NULL,
  log_type ENUM('opening','in','out','sale','sale_reverse','adjust') NOT NULL,
  qty DECIMAL(14,2) NOT NULL,
  balance_after DECIMAL(14,2) NOT NULL DEFAULT 0,
  serials TEXT NULL,
  invoice_id INT NULL,
  remark VARCHAR(255) NULL,
  user_id INT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY (item_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS customers (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(150) NOT NULL,
  mobile VARCHAR(30) NULL,
  address VARCHAR(255) NULL,
  remark VARCHAR(255) NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY (mobile)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS invoices (
  id INT AUTO_INCREMENT PRIMARY KEY,
  doc_type ENUM('invoice','quotation') NOT NULL DEFAULT 'invoice',
  doc_no VARCHAR(40) NOT NULL,
  doc_date DATE NOT NULL,
  installation_date DATE NULL,
  customer_id INT NULL,
  subtotal DECIMAL(14,2) NOT NULL DEFAULT 0,
  line_discount DECIMAL(14,2) NOT NULL DEFAULT 0,
  discount_type ENUM('amount','percent') NOT NULL DEFAULT 'amount',
  discount_value DECIMAL(14,2) NOT NULL DEFAULT 0,
  discount_amount DECIMAL(14,2) NOT NULL DEFAULT 0,
  total DECIMAL(14,2) NOT NULL DEFAULT 0,
  paid DECIMAL(14,2) NOT NULL DEFAULT 0,
  balance DECIMAL(14,2) NOT NULL DEFAULT 0,
  notes TEXT NULL,
  converted_from INT NULL,
  public_token VARCHAR(32) NULL,
  created_by INT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NULL,
  UNIQUE KEY uq_doc (doc_type, doc_no),
  UNIQUE KEY uq_public_token (public_token),
  KEY (doc_date),
  KEY (customer_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS invoice_items (
  id INT AUTO_INCREMENT PRIMARY KEY,
  invoice_id INT NOT NULL,
  item_id INT NULL,
  item_code VARCHAR(60) NULL,
  name VARCHAR(200) NOT NULL,
  description TEXT NULL,
  serial_nos TEXT NULL,
  qty DECIMAL(14,2) NOT NULL DEFAULT 1,
  unit_price DECIMAL(14,2) NOT NULL DEFAULT 0,
  cost_price DECIMAL(14,2) NOT NULL DEFAULT 0,
  discount_type ENUM('amount','percent') NOT NULL DEFAULT 'amount',
  discount_value DECIMAL(14,2) NOT NULL DEFAULT 0,
  discount_amount DECIMAL(14,2) NOT NULL DEFAULT 0,
  line_total DECIMAL(14,2) NOT NULL DEFAULT 0,
  warranty_id INT NULL,
  warranty_text VARCHAR(255) NULL,
  warranty_expiry DATE NULL,
  service_plan TEXT NULL,
  sort_order INT NOT NULL DEFAULT 0,
  KEY (invoice_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Warranties given on each invoice line (a line can have several)
CREATE TABLE IF NOT EXISTS invoice_item_warranties (
  id INT AUTO_INCREMENT PRIMARY KEY,
  invoice_id INT NOT NULL,
  invoice_item_id INT NOT NULL,
  warranty_id INT NULL,
  name VARCHAR(150) NOT NULL,
  period_count INT NOT NULL DEFAULT 1,
  period_unit ENUM('days','weeks','months','years') NOT NULL DEFAULT 'years',
  expiry_date DATE NULL,
  KEY (invoice_item_id),
  KEY (invoice_id),
  KEY (expiry_date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS invoice_payments (
  id INT AUTO_INCREMENT PRIMARY KEY,
  invoice_id INT NOT NULL,
  method ENUM('cash','card','bank','cheque') NOT NULL DEFAULT 'cash',
  amount DECIMAL(14,2) NOT NULL DEFAULT 0,
  reference VARCHAR(120) NULL,
  cheque_date DATE NULL,
  remark VARCHAR(255) NULL,
  paid_date DATE NULL,
  KEY (invoice_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS service_schedules (
  id INT AUTO_INCREMENT PRIMARY KEY,
  invoice_id INT NULL,
  invoice_item_id INT NULL,
  customer_id INT NULL,
  item_name VARCHAR(200) NULL,
  serial_no VARCHAR(255) NULL,
  label VARCHAR(120) NULL,
  due_date DATE NOT NULL,
  status ENUM('pending','done','cancelled') NOT NULL DEFAULT 'pending',
  done_date DATE NULL,
  technician VARCHAR(120) NULL,
  notes TEXT NULL,
  sms_sent_at DATETIME NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY (due_date),
  KEY (invoice_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS warranty_claims (
  id INT AUTO_INCREMENT PRIMARY KEY,
  claim_no VARCHAR(40) NULL,
  invoice_id INT NULL,
  invoice_item_id INT NULL,
  customer_id INT NULL,
  item_name VARCHAR(200) NULL,
  serial_no VARCHAR(255) NULL,
  claim_date DATE NOT NULL,
  issue TEXT NULL,
  status ENUM('open','in_progress','resolved','rejected') NOT NULL DEFAULT 'open',
  resolution TEXT NULL,
  closed_date DATE NULL,
  created_by INT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS sms_log (
  id INT AUTO_INCREMENT PRIMARY KEY,
  mobile VARCHAR(30) NOT NULL,
  message TEXT NOT NULL,
  context VARCHAR(60) NULL,
  ok TINYINT(1) NOT NULL DEFAULT 0,
  response TEXT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Default login: admin / admin123
INSERT INTO users (user_type, username, full_name, description, password_hash) VALUES ('admin','admin','Administrator','Default administrator','$2y$10$YYmnfKvMscr0XvtfF95ysuvb9hQZu1RVXYHMZdZ7Jgqf9oYl5xEbC');
INSERT INTO settings (skey, svalue) VALUES ('shop_name','My AC Shop'),('invoice_prefix','INV-'),('quotation_prefix','QT-'),('claim_prefix','WC-'),('currency','Rs.'),('service_reminder_days','3'),('sms_enabled','0'),('sms_provider','dialog_url'),('sms_phone_format','0'),('db_version','4'),('sms_tpl_invoice','Dear {customer}, thank you for shopping at {shop}. Invoice {invoice_no} total {total}, paid {paid}, balance {balance}. View bill: {link}'),('sms_tpl_quotation','Dear {customer}, your quotation {invoice_no} from {shop} totals {total}. View: {link} Call {shop_mobile}');
