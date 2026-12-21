-- QuickPOS Cloud - MySQL / MariaDB schema
-- Import with phpMyAdmin or: mysql -u USER -p DBNAME < database/schema.sql
SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

CREATE TABLE IF NOT EXISTS shops (
  id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name          VARCHAR(150) NOT NULL,
  address       VARCHAR(255) NOT NULL DEFAULT '',
  mobile        VARCHAR(15)  NOT NULL,
  email         VARCHAR(150) NOT NULL DEFAULT '',
  currency      VARCHAR(10)  NOT NULL DEFAULT 'Rs.',
  receipt_header VARCHAR(255) NOT NULL DEFAULT '',
  receipt_footer VARCHAR(255) NOT NULL DEFAULT 'Thank you! Come again.',
  printer_width TINYINT UNSIGNED NOT NULL DEFAULT 58,   -- 58 or 80 (mm)
  print_sinhala TINYINT(1) NOT NULL DEFAULT 1,
  allow_negative_stock TINYINT(1) NOT NULL DEFAULT 1,
  invoice_prefix VARCHAR(10) NOT NULL DEFAULT 'INV',
  is_verified   TINYINT(1) NOT NULL DEFAULT 0,
  status        ENUM('active','suspended') NOT NULL DEFAULT 'active',
  plan          VARCHAR(30) NOT NULL DEFAULT 'trial',
  expires_at    DATE NULL,                       -- NULL = never expires
  admin_note    VARCHAR(255) NOT NULL DEFAULT '',
  created_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_shop_mobile (mobile)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS users (
  id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  shop_id       INT UNSIGNED NOT NULL,
  name          VARCHAR(120) NOT NULL,
  mobile        VARCHAR(15)  NOT NULL,          -- login id (unique system-wide)
  password_hash VARCHAR(255) NOT NULL,
  role          ENUM('owner','staff') NOT NULL DEFAULT 'staff',
  permissions   TEXT NULL,                       -- JSON array of permission keys
  active        TINYINT(1) NOT NULL DEFAULT 1,
  created_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_user_mobile (mobile),
  KEY k_shop (shop_id),
  CONSTRAINT fk_users_shop FOREIGN KEY (shop_id) REFERENCES shops(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS otps (
  id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  mobile      VARCHAR(15) NOT NULL,
  purpose     VARCHAR(20) NOT NULL,              -- register | reset
  code_hash   VARCHAR(255) NOT NULL,
  attempts    TINYINT UNSIGNED NOT NULL DEFAULT 0,
  used        TINYINT(1) NOT NULL DEFAULT 0,
  expires_at  DATETIME NOT NULL,
  created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY k_mobile (mobile, purpose)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS auth_tokens (
  id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id     INT UNSIGNED NOT NULL,
  token_hash  CHAR(64) NOT NULL,
  device      VARCHAR(150) NOT NULL DEFAULT '',
  created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  last_used   DATETIME NULL,
  expires_at  DATETIME NOT NULL,
  UNIQUE KEY uq_token (token_hash),
  CONSTRAINT fk_tok_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS sms_tokens (
  id          TINYINT UNSIGNED PRIMARY KEY,
  token       TEXT NOT NULL,
  expires_at  DATETIME NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS sms_log (
  id             INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  mobile         VARCHAR(15) NOT NULL,
  message        VARCHAR(500) NOT NULL,
  transaction_id BIGINT UNSIGNED NOT NULL,
  status         VARCHAR(20) NOT NULL,
  response       TEXT NULL,
  created_at     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS items (
  id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  shop_id       INT UNSIGNED NOT NULL,
  code          VARCHAR(50)  NOT NULL,           -- item code / barcode
  name          VARCHAR(150) NOT NULL,
  name_si       VARCHAR(150) NOT NULL DEFAULT '',-- Sinhala name
  category      VARCHAR(80)  NOT NULL DEFAULT '',
  unit          VARCHAR(15)  NOT NULL DEFAULT 'pcs',
  cost_price    DECIMAL(12,2) NOT NULL DEFAULT 0,
  sell_price    DECIMAL(12,2) NOT NULL DEFAULT 0, -- label / MRP price
  our_price     DECIMAL(12,2) NOT NULL DEFAULT 0, -- our (discounted) selling price
  stock_qty     DECIMAL(12,3) NOT NULL DEFAULT 0, -- cached total of batches
  reorder_level DECIMAL(12,3) NOT NULL DEFAULT 0,
  active        TINYINT(1) NOT NULL DEFAULT 1,
  created_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_item_code (shop_id, code),
  KEY k_upd (shop_id, updated_at),
  CONSTRAINT fk_items_shop FOREIGN KEY (shop_id) REFERENCES shops(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- One batch per (item, cost, sell, our) price combination.
CREATE TABLE IF NOT EXISTS batches (
  id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  shop_id     INT UNSIGNED NOT NULL,
  item_id     INT UNSIGNED NOT NULL,
  batch_no    VARCHAR(30) NOT NULL,
  cost_price  DECIMAL(12,2) NOT NULL DEFAULT 0,
  sell_price  DECIMAL(12,2) NOT NULL DEFAULT 0,
  our_price   DECIMAL(12,2) NOT NULL DEFAULT 0,
  qty         DECIMAL(12,3) NOT NULL DEFAULT 0,
  expiry_date DATE NULL,
  created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  KEY k_item (item_id),
  CONSTRAINT fk_batch_item FOREIGN KEY (item_id) REFERENCES items(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS stock_logs (
  id          BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  shop_id     INT UNSIGNED NOT NULL,
  item_id     INT UNSIGNED NOT NULL,
  batch_id    INT UNSIGNED NULL,
  type        VARCHAR(20) NOT NULL,   -- OPENING, GRN, SALE, SALE_VOID, ADJ_IN, ADJ_OUT, DAMAGE, RETURN_IN
  qty_in      DECIMAL(12,3) NOT NULL DEFAULT 0,
  qty_out     DECIMAL(12,3) NOT NULL DEFAULT 0,
  balance     DECIMAL(12,3) NOT NULL DEFAULT 0, -- item balance after movement
  cost_price  DECIMAL(12,2) NOT NULL DEFAULT 0,
  ref_type    VARCHAR(20) NOT NULL DEFAULT '',
  ref_id      INT UNSIGNED NULL,
  description VARCHAR(255) NOT NULL DEFAULT '',
  user_id     INT UNSIGNED NULL,
  created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY k_item_date (shop_id, item_id, created_at),
  KEY k_shop_date (shop_id, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS price_changes (
  id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  shop_id     INT UNSIGNED NOT NULL,
  item_id     INT UNSIGNED NOT NULL,
  old_cost DECIMAL(12,2), new_cost DECIMAL(12,2),
  old_sell DECIMAL(12,2), new_sell DECIMAL(12,2),
  old_our  DECIMAL(12,2), new_our  DECIMAL(12,2),
  user_id     INT UNSIGNED NULL,
  created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY k_item (shop_id, item_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS suppliers (
  id        INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  shop_id   INT UNSIGNED NOT NULL,
  name      VARCHAR(150) NOT NULL,
  mobile    VARCHAR(15) NOT NULL DEFAULT '',
  address   VARCHAR(255) NOT NULL DEFAULT '',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY k_shop (shop_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS grns (
  id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  shop_id     INT UNSIGNED NOT NULL,
  grn_no      VARCHAR(30) NOT NULL,
  supplier_id INT UNSIGNED NULL,
  supplier_invoice VARCHAR(50) NOT NULL DEFAULT '',
  total       DECIMAL(14,2) NOT NULL DEFAULT 0,
  note        VARCHAR(255) NOT NULL DEFAULT '',
  user_id     INT UNSIGNED NULL,
  created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY k_shop (shop_id, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS grn_items (
  id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  grn_id     INT UNSIGNED NOT NULL,
  item_id    INT UNSIGNED NOT NULL,
  batch_id   INT UNSIGNED NOT NULL,
  qty        DECIMAL(12,3) NOT NULL,
  cost_price DECIMAL(12,2) NOT NULL,
  sell_price DECIMAL(12,2) NOT NULL,
  our_price  DECIMAL(12,2) NOT NULL,
  line_total DECIMAL(14,2) NOT NULL,
  KEY k_grn (grn_id),
  CONSTRAINT fk_grni_grn FOREIGN KEY (grn_id) REFERENCES grns(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS customers (
  id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  shop_id     INT UNSIGNED NOT NULL,
  client_uuid VARCHAR(40) NULL,                  -- for customers created offline
  name        VARCHAR(150) NOT NULL,
  mobile      VARCHAR(15) NOT NULL DEFAULT '',
  address     VARCHAR(255) NOT NULL DEFAULT '',
  credit_balance DECIMAL(14,2) NOT NULL DEFAULT 0, -- amount the customer owes
  created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  KEY k_shop (shop_id),
  UNIQUE KEY uq_cust_uuid (shop_id, client_uuid)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS sales (
  id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  shop_id      INT UNSIGNED NOT NULL,
  client_uuid  VARCHAR(40) NOT NULL,             -- idempotency key (offline sync)
  invoice_no   VARCHAR(30) NOT NULL,
  customer_id  INT UNSIGNED NULL,
  subtotal     DECIMAL(14,2) NOT NULL DEFAULT 0,
  discount     DECIMAL(14,2) NOT NULL DEFAULT 0,
  total        DECIMAL(14,2) NOT NULL DEFAULT 0,
  paid         DECIMAL(14,2) NOT NULL DEFAULT 0,
  change_amount DECIMAL(14,2) NOT NULL DEFAULT 0,
  credit_amount DECIMAL(14,2) NOT NULL DEFAULT 0,
  cost_total   DECIMAL(14,2) NOT NULL DEFAULT 0,
  status       ENUM('completed','void') NOT NULL DEFAULT 'completed',
  offline      TINYINT(1) NOT NULL DEFAULT 0,
  user_id      INT UNSIGNED NULL,
  sold_at      DATETIME NOT NULL,                -- device time of the bill
  created_at   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_sale_uuid (shop_id, client_uuid),
  KEY k_shop_date (shop_id, sold_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS sale_items (
  id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  sale_id    INT UNSIGNED NOT NULL,
  item_id    INT UNSIGNED NOT NULL,
  batch_id   INT UNSIGNED NULL,
  name       VARCHAR(150) NOT NULL,
  name_si    VARCHAR(150) NOT NULL DEFAULT '',
  qty        DECIMAL(12,3) NOT NULL,
  cost_price DECIMAL(12,2) NOT NULL DEFAULT 0,
  sell_price DECIMAL(12,2) NOT NULL DEFAULT 0,   -- label price (for "you saved")
  price      DECIMAL(12,2) NOT NULL,             -- charged unit price
  line_total DECIMAL(14,2) NOT NULL,
  KEY k_sale (sale_id),
  KEY k_item (item_id),
  CONSTRAINT fk_si_sale FOREIGN KEY (sale_id) REFERENCES sales(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS sale_payments (
  id        INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  sale_id   INT UNSIGNED NOT NULL,
  method    VARCHAR(20) NOT NULL,                -- cash, card, bank, qr, credit
  amount    DECIMAL(14,2) NOT NULL,
  reference VARCHAR(80) NOT NULL DEFAULT '',
  KEY k_sale (sale_id),
  CONSTRAINT fk_sp_sale FOREIGN KEY (sale_id) REFERENCES sales(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS customer_payments (
  id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  shop_id     INT UNSIGNED NOT NULL,
  customer_id INT UNSIGNED NOT NULL,
  amount      DECIMAL(14,2) NOT NULL,
  method      VARCHAR(20) NOT NULL DEFAULT 'cash',
  note        VARCHAR(255) NOT NULL DEFAULT '',
  user_id     INT UNSIGNED NULL,
  created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY k_cust (shop_id, customer_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS expenses (
  id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  shop_id      INT UNSIGNED NOT NULL,
  category     VARCHAR(60) NOT NULL,
  description  VARCHAR(255) NOT NULL DEFAULT '',
  amount       DECIMAL(14,2) NOT NULL,
  method       VARCHAR(20) NOT NULL DEFAULT 'cash',
  expense_date DATE NOT NULL,
  user_id      INT UNSIGNED NULL,
  created_at   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY k_shop_date (shop_id, expense_date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS counters (
  shop_id INT UNSIGNED NOT NULL,
  name    VARCHAR(20) NOT NULL,
  value   INT UNSIGNED NOT NULL DEFAULT 0,
  PRIMARY KEY (shop_id, name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Super admin (platform owner) panel at /admin
CREATE TABLE IF NOT EXISTS super_admins (
  id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  username      VARCHAR(50) NOT NULL,
  name          VARCHAR(100) NOT NULL,
  password_hash VARCHAR(255) NOT NULL,
  must_change   TINYINT(1) NOT NULL DEFAULT 1,     -- force password change on first login
  active        TINYINT(1) NOT NULL DEFAULT 1,
  last_login    DATETIME NULL,
  created_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_admin_user (username)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS admin_tokens (
  id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  admin_id    INT UNSIGNED NOT NULL,
  token_hash  CHAR(64) NOT NULL,
  created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  expires_at  DATETIME NOT NULL,
  UNIQUE KEY uq_atoken (token_hash),
  CONSTRAINT fk_atok_admin FOREIGN KEY (admin_id) REFERENCES super_admins(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS admin_log (
  id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  admin_id   INT UNSIGNED NULL,
  action     VARCHAR(60) NOT NULL,
  shop_id    INT UNSIGNED NULL,
  details    VARCHAR(255) NOT NULL DEFAULT '',
  ip         VARCHAR(45) NOT NULL DEFAULT '',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY k_date (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Default super admin login:  admin / admin123  (you must change it on first login)
INSERT IGNORE INTO super_admins (username, name, password_hash, must_change)
VALUES ('admin', 'Super Admin', '$2y$10$vwqFpznZ9tLCEDmzsGRU3eYzyShbOyFw8rGHBeJkD759vZ1qSn0Nq', 1);

SET FOREIGN_KEY_CHECKS = 1;
