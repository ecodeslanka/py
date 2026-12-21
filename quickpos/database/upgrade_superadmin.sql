-- Upgrade an existing QuickPOS database to add the super admin panel.
-- Run once in phpMyAdmin (SQL tab) if you installed before the /admin panel existed.
SET NAMES utf8mb4;
ALTER TABLE shops
  ADD COLUMN status ENUM('active','suspended') NOT NULL DEFAULT 'active' AFTER is_verified,
  ADD COLUMN plan VARCHAR(30) NOT NULL DEFAULT 'trial' AFTER status,
  ADD COLUMN expires_at DATE NULL AFTER plan,
  ADD COLUMN admin_note VARCHAR(255) NOT NULL DEFAULT '' AFTER expires_at;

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


