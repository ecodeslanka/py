CREATE TABLE IF NOT EXISTS {prefix}users (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  email VARCHAR(190) NOT NULL UNIQUE,
  name VARCHAR(80) NOT NULL,
  password_hash VARCHAR(255) NOT NULL,
  plan VARCHAR(20) NOT NULL DEFAULT 'free',
  is_admin TINYINT NOT NULL DEFAULT 0,
  suspended TINYINT NOT NULL DEFAULT 0,
  session_version INT UNSIGNED NOT NULL DEFAULT 1,
  reset_hash CHAR(64) CHARACTER SET ascii NULL,
  reset_expires INT UNSIGNED NULL,
  created_at INT UNSIGNED NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS {prefix}sites (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  domain VARCHAR(190) NOT NULL,
  public_id CHAR(16) CHARACTER SET ascii NOT NULL UNIQUE,
  key_version INT UNSIGNED NOT NULL DEFAULT 1,
  verify_token CHAR(32) CHARACTER SET ascii NOT NULL,
  verified_at INT UNSIGNED NULL,
  verify_method VARCHAR(10) NULL,
  verify_checked INT UNSIGNED NOT NULL DEFAULT 0,
  verify_fails TINYINT UNSIGNED NOT NULL DEFAULT 0,
  options TEXT NOT NULL,
  public_details TINYINT NOT NULL DEFAULT 1,
  scan_requested TINYINT NOT NULL DEFAULT 0,
  last_seen INT UNSIGNED NULL,
  last_file_scan INT UNSIGNED NULL,
  files_checked INT UNSIGNED NOT NULL DEFAULT 0,
  last_check INT UNSIGNED NULL,
  score TINYINT UNSIGNED NULL,
  connector VARCHAR(20) NULL,
  created_at INT UNSIGNED NOT NULL,
  UNIQUE KEY uq_user_domain (user_id, domain),
  KEY k_domain (domain)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS {prefix}ip_rules (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  site_id INT UNSIGNED NOT NULL,
  cidr VARCHAR(49) NOT NULL,
  ip_start VARBINARY(16) NOT NULL,
  ip_end VARBINARY(16) NOT NULL,
  action ENUM('allow','block') NOT NULL,
  source ENUM('manual','auto','ai') NOT NULL,
  reason VARCHAR(255) NOT NULL DEFAULT '',
  bans INT UNSIGNED NOT NULL DEFAULT 1,
  created_at INT UNSIGNED NOT NULL,
  expires_at INT UNSIGNED NULL,
  UNIQUE KEY uq_cidr (site_id, cidr)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS {prefix}events (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  site_id INT UNSIGNED NOT NULL,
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
  KEY k_site (site_id, created_at),
  KEY k_subject (site_id, subject, created_at),
  KEY k_created (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS {prefix}daily (
  site_id INT UNSIGNED NOT NULL,
  day DATE NOT NULL,
  requests INT UNSIGNED NOT NULL DEFAULT 0,
  robots_ok INT UNSIGNED NOT NULL DEFAULT 0,
  robots_bad INT UNSIGNED NOT NULL DEFAULT 0,
  PRIMARY KEY (site_id, day)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS {prefix}checks (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  site_id INT UNSIGNED NOT NULL,
  created_at INT UNSIGNED NOT NULL,
  score TINYINT UNSIGNED NOT NULL,
  findings MEDIUMTEXT NOT NULL,
  page MEDIUMTEXT NOT NULL,
  KEY k_site (site_id, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS {prefix}ai_reports (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  site_id INT UNSIGNED NOT NULL,
  kind ENUM('site','attacks') NOT NULL,
  created_at INT UNSIGNED NOT NULL,
  report MEDIUMTEXT NOT NULL,
  KEY k_site (site_id, kind, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS {prefix}review (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  site_id INT UNSIGNED NOT NULL,
  created_at INT UNSIGNED NOT NULL,
  ip VARCHAR(45) NOT NULL,
  method VARCHAR(10) NOT NULL,
  path VARCHAR(255) NOT NULL,
  field VARCHAR(100) NOT NULL,
  sample TEXT NOT NULL,
  KEY k_site (site_id, id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS {prefix}files (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  site_id INT UNSIGNED NOT NULL,
  dedupe CHAR(40) CHARACTER SET ascii NOT NULL,
  created_at INT UNSIGNED NOT NULL,
  path TEXT NOT NULL,
  rule VARCHAR(60) NOT NULL,
  severity ENUM('high','medium','info') NOT NULL,
  sha256 CHAR(64) CHARACTER SET ascii NOT NULL,
  status ENUM('open','accepted') NOT NULL DEFAULT 'open',
  UNIQUE KEY uq_dedupe (site_id, dedupe),
  KEY k_status (site_id, status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS {prefix}used_tokens (
  id CHAR(64) CHARACTER SET ascii PRIMARY KEY,
  expires_at INT UNSIGNED NOT NULL,
  KEY k_expires (expires_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS {prefix}counters (
  id CHAR(40) CHARACTER SET ascii PRIMARY KEY,
  hits INT UNSIGNED NOT NULL,
  expires_at INT UNSIGNED NOT NULL,
  KEY k_expires (expires_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
