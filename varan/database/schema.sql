-- ============================================================
-- Varan.lk — Find Your Life Partner
-- Database schema (complete, v3 — extended application form)
--
-- FRESH INSTALL (phpMyAdmin):
--   1. Create / select your database (e.g. varan_matrimonial)
--   2. Import this file
--   3. (optional) Import database/sample-data.sql for demo content
--   4. Visit /admin/setup to create your admin login
--
-- CLI:  mysql -u USER -p DB_NAME < database/schema.sql
--
-- Safe to re-run: every table uses IF NOT EXISTS, and the
-- "UPGRADE" section at the bottom adds any missing columns to a
-- database created by an older version of the site.
-- ============================================================

SET NAMES utf8mb4;

-- ------------------------------------------------------------
-- Member accounts
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS users (
    id              INT AUTO_INCREMENT PRIMARY KEY,
    on_behalf       ENUM('Self','Son','Daughter','Brother','Sister','Friend','Relative') NOT NULL DEFAULT 'Self',
    first_name      VARCHAR(80)  NOT NULL,
    last_name       VARCHAR(80)  NOT NULL,
    nic             VARCHAR(12)  NOT NULL UNIQUE,
    phone           VARCHAR(20)  NOT NULL,
    email           VARCHAR(190) DEFAULT NULL,
    email_verified  TINYINT(1)   NOT NULL DEFAULT 0,
    phone_verified  TINYINT(1)   NOT NULL DEFAULT 0,
    password        VARCHAR(255) NOT NULL,
    created_at      TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at      TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uniq_email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- Matrimonial ads — each gets a unique Ad No (VRN-000123)
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS ads (
    id                      INT AUTO_INCREMENT PRIMARY KEY,
    ad_no                   VARCHAR(20) UNIQUE DEFAULT NULL,
    user_id                 INT NOT NULL,

    looking_for             ENUM('Bride','Groom') NOT NULL,
    marital_status          VARCHAR(30)  DEFAULT NULL,
    has_children            VARCHAR(3)   DEFAULT NULL,
    children_count          TINYINT UNSIGNED DEFAULT NULL,
    gender                  ENUM('Male','Female') NOT NULL,
    dob                     DATE NOT NULL,
    caste                   VARCHAR(100) DEFAULT NULL,
    complexion              VARCHAR(30)  DEFAULT NULL,
    religion                VARCHAR(30)  DEFAULT NULL,
    disability_status       VARCHAR(30)  DEFAULT NULL,
    disability_details      VARCHAR(255) DEFAULT NULL,
    ancestral_origin        VARCHAR(100) DEFAULT NULL,
    zodiac_sign             VARCHAR(60)  DEFAULT NULL,
    star_nakshatram         VARCHAR(60)  DEFAULT NULL,
    sevvai_dosham           VARCHAR(30)  DEFAULT NULL,
    education               VARCHAR(100) DEFAULT NULL,
    field_of_study          VARCHAR(60)  DEFAULT NULL,
    career_designation      VARCHAR(100) DEFAULT NULL,
    height_feet             VARCHAR(20)  DEFAULT NULL,
    living_country          VARCHAR(80)  DEFAULT 'Sri Lanka',
    living_place            VARCHAR(150) DEFAULT NULL,
    partner_from            VARCHAR(30)  DEFAULT NULL,
    partner_from_country    VARCHAR(60)  DEFAULT NULL,

    birth_horoscope         VARCHAR(255) DEFAULT NULL,   -- Horoscope chart photo
    navamsam_horoscope      VARCHAR(255) DEFAULT NULL,
    profile_photo           VARCHAR(255) DEFAULT NULL,   -- uploads/photos/
    note                    TEXT DEFAULT NULL,           -- "Extra details"
    -- Every other application-form answer (names, birth time/place, paatham,
    -- addresses, school/university, lifestyle, health, partner expectations,
    -- parents, grandparents, siblings, panchangam, kiraha pavam ...) as JSON.
    -- The field list lives in includes/profile-fields.php.
    profile_details         LONGTEXT DEFAULT NULL,

    receive_call            TINYINT(1) NOT NULL DEFAULT 0,
    call_country_code       VARCHAR(6)  DEFAULT '94',
    call_phone              VARCHAR(20) DEFAULT NULL,
    receive_whatsapp        TINYINT(1) NOT NULL DEFAULT 0,
    whatsapp_same_as_call   TINYINT(1) NOT NULL DEFAULT 0,
    whatsapp_country_code   VARCHAR(6)  DEFAULT '94',
    whatsapp_phone          VARCHAR(20) DEFAULT NULL,

    status                  ENUM('pending','approved','rejected') NOT NULL DEFAULT 'pending',
    otp_verified            TINYINT(1) NOT NULL DEFAULT 0,
    created_at              TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at              TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

    CONSTRAINT fk_ads_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_status (status),
    INDEX idx_looking_for (looking_for),
    INDEX idx_gender (gender),
    INDEX idx_living_country (living_country)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- Admin panel users (separate from members).
-- No default admin — visit /admin/setup once to create it.
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS admin_users (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    username    VARCHAR(50)  NOT NULL UNIQUE,
    password    VARCHAR(255) NOT NULL,
    created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- Homepage "Families who found their match"
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS success_stories (
    id            INT AUTO_INCREMENT PRIMARY KEY,
    couple_names  VARCHAR(150) NOT NULL,
    subtitle      VARCHAR(150) DEFAULT NULL,
    quote         TEXT NOT NULL,
    initials      VARCHAR(10)  DEFAULT NULL,
    sort_order    INT NOT NULL DEFAULT 0,
    is_active     TINYINT(1) NOT NULL DEFAULT 1,
    created_at    TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at    TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- Ad view tracking (view counts + viewer list in admin)
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS ad_views (
    id              INT AUTO_INCREMENT PRIMARY KEY,
    ad_id           INT NOT NULL,
    viewer_user_id  INT DEFAULT NULL,
    ip_address      VARCHAR(45) DEFAULT NULL,
    user_agent      VARCHAR(255) DEFAULT NULL,
    viewed_at       TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_ad_id (ad_id),
    INDEX idx_viewed_at (viewed_at),
    CONSTRAINT fk_ad_views_ad FOREIGN KEY (ad_id) REFERENCES ads(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- SMS gateway (Dialog eSMS) — single row, Admin -> SMS Gateway
-- require_otp_* switches are edited on Admin -> OTP & Verification
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS sms_settings (
    id                          INT PRIMARY KEY DEFAULT 1,
    enabled                     TINYINT(1) NOT NULL DEFAULT 0,
    send_method                 VARCHAR(10) NOT NULL DEFAULT 'api',   -- api | url
    esms_username               VARCHAR(100) DEFAULT NULL,
    esms_password               VARCHAR(255) DEFAULT NULL,
    url_key                     TEXT DEFAULT NULL,                   -- esmsqk (URL method)
    default_mask                VARCHAR(11) DEFAULT NULL,
    api_base_url                VARCHAR(190) DEFAULT NULL,           -- blank = https://e-sms.dialog.lk/api/v1
    access_token                TEXT DEFAULT NULL,
    token_expires_at            DATETIME DEFAULT NULL,
    wallet_balance              VARCHAR(30) DEFAULT NULL,
    account_masks               TEXT DEFAULT NULL,
    last_login_error            VARCHAR(255) DEFAULT NULL,
    last_login_fail_at          DATETIME DEFAULT NULL,
    require_otp_registration    TINYINT(1) NOT NULL DEFAULT 0,
    require_otp_post_ad         TINYINT(1) NOT NULL DEFAULT 0,
    updated_at                  TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
INSERT IGNORE INTO sms_settings (id, enabled) VALUES (1, 0);

-- Every SMS sent (or failed) — shown in Admin -> SMS Gateway.
-- OTP codes are masked before saving.
CREATE TABLE IF NOT EXISTS sms_logs (
    id              INT AUTO_INCREMENT PRIMARY KEY,
    mobile          VARCHAR(255) NOT NULL,
    message         TEXT,
    purpose         VARCHAR(40) DEFAULT NULL,
    method          VARCHAR(10) DEFAULT NULL,
    transaction_id  VARCHAR(20) DEFAULT NULL,
    status          VARCHAR(10) NOT NULL,
    campaign_id     VARCHAR(40) DEFAULT NULL,
    response        TEXT,
    created_at      TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_created (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- Admin-manageable dropdown lists (Field of Study, Career)
-- Seeded automatically by the site on first use.
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS custom_options (
    id            INT AUTO_INCREMENT PRIMARY KEY,
    option_type   VARCHAR(40) NOT NULL,
    option_value  VARCHAR(150) NOT NULL,
    sort_order    INT NOT NULL DEFAULT 0,
    is_active     TINYINT(1) NOT NULL DEFAULT 1,
    created_at    TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uniq_type_value (option_type, option_value)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- One-time codes (SMS + email). `mobile` holds either a 9-digit
-- Sri Lankan mobile number or an email address.
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS otp_verifications (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    mobile      VARCHAR(190) NOT NULL,
    purpose     VARCHAR(40) NOT NULL,
    otp         VARCHAR(10) NOT NULL,
    verified    TINYINT(1) NOT NULL DEFAULT 0,
    expires_at  DATETIME NOT NULL,
    created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_mobile_purpose (mobile, purpose)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- Key/value site settings: contact details, Email (SMTP),
-- OTP options. Edited from Admin -> Site & Contact,
-- Email (SMTP) Settings and OTP & Verification.
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS site_settings (
    setting_key   VARCHAR(80) PRIMARY KEY,
    setting_value TEXT DEFAULT NULL,
    updated_at    TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO site_settings (setting_key, setting_value) VALUES
  -- Contact (Admin -> Site & Contact)
  ('contact_phone',        '0755325335'),
  ('contact_whatsapp',     '0755325335'),
  ('contact_email',        'info@varan.lk'),
  ('contact_address',      'Jaffna & Colombo, Sri Lanka'),
  ('contact_hours',        'Mon – Sat, 8.00 AM – 8.00 PM'),
  -- Email / SMTP (Admin -> Email Settings) — OFF until you configure it
  ('mail_enabled',         '0'),
  ('mail_mailer',          'smtp'),
  ('mail_host',            ''),
  ('mail_port',            '587'),
  ('mail_encryption',      'tls'),
  ('mail_username',        ''),
  ('mail_password',        ''),
  ('mail_from_email',      'no-reply@varan.lk'),
  ('mail_from_name',       'Varan.lk'),
  ('mail_reply_to',        'info@varan.lk'),
  ('mail_admin_email',     ''),
  ('mail_send_welcome',          '1'),
  ('mail_notify_member_status',  '1'),
  ('mail_notify_admin_new_ad',   '1'),
  ('mail_notify_admin_new_user', '0'),
  -- OTP (Admin -> OTP & Verification)
  ('otp_email_register',   '0'),
  ('otp_expiry_minutes',   '10'),
  ('otp_resend_cooldown',  '60');

-- ============================================================
-- UPGRADE — only matters for a database created by an OLDER
-- version (Vivaham.lk). Adds any missing columns. Needs MariaDB
-- 10.0.2+ / MySQL 8.0.29+ for "ADD COLUMN IF NOT EXISTS".
-- (The site also adds these automatically on first page load.)
-- ============================================================
ALTER TABLE users ADD COLUMN IF NOT EXISTS email VARCHAR(190) DEFAULT NULL AFTER phone;
ALTER TABLE users ADD COLUMN IF NOT EXISTS email_verified TINYINT(1) NOT NULL DEFAULT 0 AFTER email;
ALTER TABLE users ADD COLUMN IF NOT EXISTS phone_verified TINYINT(1) NOT NULL DEFAULT 0 AFTER email_verified;

ALTER TABLE ads ADD COLUMN IF NOT EXISTS has_children VARCHAR(3) DEFAULT NULL AFTER marital_status;
ALTER TABLE ads ADD COLUMN IF NOT EXISTS children_count TINYINT UNSIGNED DEFAULT NULL AFTER has_children;
ALTER TABLE ads ADD COLUMN IF NOT EXISTS complexion VARCHAR(30) DEFAULT NULL AFTER caste;
ALTER TABLE ads ADD COLUMN IF NOT EXISTS religion VARCHAR(30) DEFAULT NULL AFTER complexion;
ALTER TABLE ads ADD COLUMN IF NOT EXISTS disability_status VARCHAR(30) DEFAULT NULL AFTER religion;
ALTER TABLE ads ADD COLUMN IF NOT EXISTS disability_details VARCHAR(255) DEFAULT NULL AFTER disability_status;
ALTER TABLE ads ADD COLUMN IF NOT EXISTS sevvai_dosham VARCHAR(30) DEFAULT NULL AFTER star_nakshatram;
ALTER TABLE ads ADD COLUMN IF NOT EXISTS field_of_study VARCHAR(60) DEFAULT NULL AFTER education;
ALTER TABLE ads ADD COLUMN IF NOT EXISTS partner_from VARCHAR(30) DEFAULT NULL AFTER living_place;
ALTER TABLE ads ADD COLUMN IF NOT EXISTS partner_from_country VARCHAR(60) DEFAULT NULL AFTER partner_from;
ALTER TABLE ads ADD COLUMN IF NOT EXISTS otp_verified TINYINT(1) NOT NULL DEFAULT 0 AFTER status;
-- v3: extended application form
ALTER TABLE ads ADD COLUMN IF NOT EXISTS profile_photo VARCHAR(255) DEFAULT NULL AFTER navamsam_horoscope;
ALTER TABLE ads ADD COLUMN IF NOT EXISTS profile_details LONGTEXT DEFAULT NULL AFTER note;

ALTER TABLE otp_verifications MODIFY mobile VARCHAR(190) NOT NULL;

ALTER TABLE sms_settings ADD COLUMN IF NOT EXISTS send_method VARCHAR(10) NOT NULL DEFAULT 'api' AFTER enabled;
ALTER TABLE sms_settings ADD COLUMN IF NOT EXISTS url_key TEXT DEFAULT NULL AFTER esms_password;
ALTER TABLE sms_settings ADD COLUMN IF NOT EXISTS api_base_url VARCHAR(190) DEFAULT NULL AFTER default_mask;
ALTER TABLE sms_settings ADD COLUMN IF NOT EXISTS wallet_balance VARCHAR(30) DEFAULT NULL AFTER token_expires_at;
ALTER TABLE sms_settings ADD COLUMN IF NOT EXISTS account_masks TEXT DEFAULT NULL AFTER wallet_balance;
ALTER TABLE sms_settings ADD COLUMN IF NOT EXISTS last_login_error VARCHAR(255) DEFAULT NULL AFTER account_masks;
ALTER TABLE sms_settings ADD COLUMN IF NOT EXISTS last_login_fail_at DATETIME DEFAULT NULL AFTER last_login_error;
-- Old installs saved a token from the wrong (v2) address — clear it.
UPDATE sms_settings SET access_token = NULL, token_expires_at = NULL WHERE id = 1;
