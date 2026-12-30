CREATE TABLE IF NOT EXISTS {prefix}ip_rules (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  cidr VARCHAR(49) NOT NULL,
  ip_start VARBINARY(16) NOT NULL,
  ip_end VARBINARY(16) NOT NULL,
  action ENUM('allow','block') NOT NULL,
  source ENUM('manual','auto') NOT NULL,
  reason VARCHAR(255) NOT NULL DEFAULT '',
  hits INT UNSIGNED NOT NULL DEFAULT 0,
  bans INT UNSIGNED NOT NULL DEFAULT 1,
  created_at INT UNSIGNED NOT NULL,
  expires_at INT UNSIGNED NULL,
  UNIQUE KEY uq_cidr (cidr),
  KEY k_range (ip_start, ip_end)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS {prefix}events (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  created_at INT UNSIGNED NOT NULL,
  ip VARCHAR(45) NOT NULL,
  subject VARCHAR(49) NOT NULL,
  type VARCHAR(20) NOT NULL,
  rule VARCHAR(60) NOT NULL,
  score SMALLINT UNSIGNED NOT NULL,
  action ENUM('block','monitor') NOT NULL,
  method VARCHAR(10) NOT NULL,
  path VARCHAR(255) NOT NULL,
  detail VARCHAR(255) NOT NULL DEFAULT '',
  user_agent VARCHAR(255) NOT NULL DEFAULT '',
  KEY k_subject (subject, created_at),
  KEY k_created (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS {prefix}counters (
  id CHAR(40) CHARACTER SET ascii PRIMARY KEY,
  bucket VARCHAR(20) NOT NULL,
  hits INT UNSIGNED NOT NULL,
  expires_at INT UNSIGNED NOT NULL,
  KEY k_expires (expires_at),
  KEY k_bucket (bucket, expires_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS {prefix}files (
  id CHAR(40) CHARACTER SET ascii PRIMARY KEY,
  path TEXT NOT NULL,
  sha256 CHAR(64) CHARACTER SET ascii NOT NULL,
  scan_id INT UNSIGNED NOT NULL,
  KEY k_scan (scan_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS {prefix}findings (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  dedupe CHAR(40) CHARACTER SET ascii NOT NULL,
  created_at INT UNSIGNED NOT NULL,
  path TEXT NOT NULL,
  rule VARCHAR(60) NOT NULL,
  severity ENUM('high','medium','info') NOT NULL,
  sha256 CHAR(64) CHARACTER SET ascii NOT NULL,
  status ENUM('open','accepted','quarantined') NOT NULL DEFAULT 'open',
  quarantine_name VARCHAR(80) NULL,
  UNIQUE KEY uq_dedupe (dedupe),
  KEY k_status (status, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS {prefix}admins (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  username VARCHAR(60) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  created_at INT UNSIGNED NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS {prefix}meta (
  k VARCHAR(40) PRIMARY KEY,
  v VARCHAR(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
