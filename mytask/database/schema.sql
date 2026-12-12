-- MyTask SaaS Booking Management System
-- MySQL 5.7+/8.0 / MariaDB 10.4+ schema
-- All timestamps are stored in UTC. Money uses DECIMAL. Every tenant-owned table has tenant_id.

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

-- =========================================================
-- Identity & tenancy
-- =========================================================
CREATE TABLE IF NOT EXISTS users (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(150) NOT NULL,
  email VARCHAR(190) NOT NULL UNIQUE,
  phone VARCHAR(40) NULL,
  password_hash VARCHAR(255) NOT NULL,
  is_super_admin TINYINT(1) NOT NULL DEFAULT 0,
  platform_role VARCHAR(30) NULL COMMENT 'super_admin|support|billing|content',
  language VARCHAR(5) NOT NULL DEFAULT 'en',
  status ENUM('active','disabled') NOT NULL DEFAULT 'active',
  last_login_at DATETIME NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NULL ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS industries (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(120) NOT NULL,
  code VARCHAR(60) NOT NULL UNIQUE,
  description TEXT NULL,
  icon VARCHAR(20) NULL,
  status ENUM('draft','published','archived') NOT NULL DEFAULT 'draft',
  default_template_id INT UNSIGNED NULL,
  display_order INT NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NULL ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS modules (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  code VARCHAR(60) NOT NULL UNIQUE,
  name VARCHAR(120) NOT NULL,
  description VARCHAR(255) NULL,
  category VARCHAR(40) NOT NULL DEFAULT 'core',
  is_core TINYINT(1) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS industry_templates (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  industry_id INT UNSIGNED NOT NULL,
  name VARCHAR(150) NOT NULL,
  code VARCHAR(60) NOT NULL UNIQUE,
  description TEXT NULL,
  icon VARCHAR(20) NULL,
  default_language VARCHAR(5) NOT NULL DEFAULT 'en',
  status ENUM('draft','published','archived') NOT NULL DEFAULT 'draft',
  draft_config LONGTEXT NULL COMMENT 'JSON working copy',
  current_version_id INT UNSIGNED NULL,
  created_by INT UNSIGNED NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NULL ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (industry_id) REFERENCES industries(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS template_versions (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  template_id INT UNSIGNED NOT NULL,
  version_no INT UNSIGNED NOT NULL,
  config LONGTEXT NOT NULL COMMENT 'immutable JSON snapshot',
  notes VARCHAR(255) NULL,
  published_by INT UNSIGNED NULL,
  published_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_tpl_ver (template_id, version_no),
  FOREIGN KEY (template_id) REFERENCES industry_templates(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS plans (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(120) NOT NULL,
  code VARCHAR(60) NOT NULL UNIQUE,
  description TEXT NULL,
  currency CHAR(3) NOT NULL DEFAULT 'LKR',
  monthly_price DECIMAL(12,2) NOT NULL DEFAULT 0,
  annual_price DECIMAL(12,2) NOT NULL DEFAULT 0,
  onetime_price DECIMAL(12,2) NOT NULL DEFAULT 0,
  setup_fee DECIMAL(12,2) NOT NULL DEFAULT 0,
  customization_fee DECIMAL(12,2) NOT NULL DEFAULT 0,
  trial_days INT NOT NULL DEFAULT 0,
  trial_requires_payment TINYINT(1) NOT NULL DEFAULT 0,
  grace_days INT NOT NULL DEFAULT 7,
  expiry_mode ENUM('read_only','restricted','suspended') NOT NULL DEFAULT 'read_only',
  limits LONGTEXT NULL COMMENT 'JSON: max_staff, max_services, max_bookings_month, ...',
  features LONGTEXT NULL COMMENT 'JSON: reviews, contact_page, custom_domain, modules[] ...',
  support_tier VARCHAR(60) NULL,
  is_public TINYINT(1) NOT NULL DEFAULT 1,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  display_order INT NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NULL ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS tenants (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  uuid CHAR(36) NOT NULL UNIQUE,
  name VARCHAR(150) NOT NULL,
  slug VARCHAR(120) NOT NULL UNIQUE,
  custom_domain VARCHAR(190) NULL UNIQUE,
  industry_id INT UNSIGNED NULL,
  template_id INT UNSIGNED NULL,
  template_version_id INT UNSIGNED NULL,
  config LONGTEXT NULL COMMENT 'JSON tenant configuration (copied from template, then overridden)',
  config_defaults LONGTEXT NULL COMMENT 'JSON snapshot of template defaults at provisioning (for safe migrations)',
  timezone VARCHAR(60) NOT NULL DEFAULT 'Asia/Colombo',
  currency CHAR(3) NOT NULL DEFAULT 'LKR',
  language VARCHAR(5) NOT NULL DEFAULT 'en',
  email VARCHAR(190) NULL,
  phone VARCHAR(40) NULL,
  whatsapp VARCHAR(40) NULL,
  website VARCHAR(190) NULL,
  address VARCHAR(255) NULL,
  city VARCHAR(100) NULL,
  country VARCHAR(80) NULL DEFAULT 'Sri Lanka',
  logo_media_id INT UNSIGNED NULL,
  status ENUM('trial','active','read_only','suspended','archived') NOT NULL DEFAULT 'trial',
  onboarding LONGTEXT NULL COMMENT 'JSON setup wizard progress',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NULL ON UPDATE CURRENT_TIMESTAMP,
  deleted_at DATETIME NULL,
  KEY idx_tenant_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS tenant_users (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tenant_id INT UNSIGNED NOT NULL,
  user_id INT UNSIGNED NOT NULL,
  role ENUM('owner','manager','receptionist','staff','accountant') NOT NULL DEFAULT 'staff',
  permission_overrides LONGTEXT NULL COMMENT 'JSON {"perm":true|false}',
  staff_id INT UNSIGNED NULL,
  status ENUM('active','disabled') NOT NULL DEFAULT 'active',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_tenant_user (tenant_id, user_id),
  FOREIGN KEY (tenant_id) REFERENCES tenants(id),
  FOREIGN KEY (user_id) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS branches (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tenant_id INT UNSIGNED NOT NULL,
  name VARCHAR(150) NOT NULL,
  address VARCHAR(255) NULL,
  phone VARCHAR(40) NULL,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NULL ON UPDATE CURRENT_TIMESTAMP,
  deleted_at DATETIME NULL,
  KEY idx_branch_tenant (tenant_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- =========================================================
-- SaaS billing
-- =========================================================
CREATE TABLE IF NOT EXISTS subscriptions (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tenant_id INT UNSIGNED NOT NULL,
  plan_id INT UNSIGNED NOT NULL,
  status ENUM('trial','active','renewal_due','grace','past_due','suspended','cancelled','expired') NOT NULL DEFAULT 'trial',
  billing_cycle ENUM('monthly','annual','onetime','custom') NOT NULL DEFAULT 'monthly',
  price DECIMAL(12,2) NOT NULL DEFAULT 0,
  currency CHAR(3) NOT NULL DEFAULT 'LKR',
  custom_limits LONGTEXT NULL COMMENT 'JSON overrides for custom enterprise deals',
  trial_ends_at DATETIME NULL,
  current_period_start DATETIME NULL,
  current_period_end DATETIME NULL,
  grace_ends_at DATETIME NULL,
  cancelled_at DATETIME NULL,
  notes VARCHAR(255) NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NULL ON UPDATE CURRENT_TIMESTAMP,
  KEY idx_sub_tenant (tenant_id, status),
  FOREIGN KEY (tenant_id) REFERENCES tenants(id),
  FOREIGN KEY (plan_id) REFERENCES plans(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS invoices (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tenant_id INT UNSIGNED NOT NULL,
  subscription_id INT UNSIGNED NULL,
  number VARCHAR(40) NOT NULL UNIQUE,
  type ENUM('subscription','setup_fee','onetime','addon','custom') NOT NULL DEFAULT 'subscription',
  status ENUM('draft','open','paid','void','overdue') NOT NULL DEFAULT 'open',
  currency CHAR(3) NOT NULL DEFAULT 'LKR',
  subtotal DECIMAL(12,2) NOT NULL DEFAULT 0,
  discount DECIMAL(12,2) NOT NULL DEFAULT 0,
  tax DECIMAL(12,2) NOT NULL DEFAULT 0,
  total DECIMAL(12,2) NOT NULL DEFAULT 0,
  amount_paid DECIMAL(12,2) NOT NULL DEFAULT 0,
  due_date DATE NULL,
  paid_at DATETIME NULL,
  notes VARCHAR(255) NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NULL ON UPDATE CURRENT_TIMESTAMP,
  KEY idx_inv_tenant (tenant_id, status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS invoice_items (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  invoice_id INT UNSIGNED NOT NULL,
  description VARCHAR(255) NOT NULL,
  qty DECIMAL(10,2) NOT NULL DEFAULT 1,
  unit_price DECIMAL(12,2) NOT NULL DEFAULT 0,
  total DECIMAL(12,2) NOT NULL DEFAULT 0,
  FOREIGN KEY (invoice_id) REFERENCES invoices(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS platform_payments (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tenant_id INT UNSIGNED NOT NULL,
  invoice_id INT UNSIGNED NULL,
  amount DECIMAL(12,2) NOT NULL,
  currency CHAR(3) NOT NULL DEFAULT 'LKR',
  method ENUM('bank','cash','card','online','adjustment','refund') NOT NULL DEFAULT 'bank',
  reference VARCHAR(120) NULL,
  recorded_by INT UNSIGNED NULL,
  paid_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_pp_tenant (tenant_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS coupons (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  code VARCHAR(40) NOT NULL UNIQUE,
  discount_type ENUM('percent','fixed') NOT NULL DEFAULT 'percent',
  discount_value DECIMAL(12,2) NOT NULL DEFAULT 0,
  valid_until DATE NULL,
  max_uses INT NULL,
  used_count INT NOT NULL DEFAULT 0,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- =========================================================
-- Booking core
-- =========================================================
CREATE TABLE IF NOT EXISTS service_categories (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tenant_id INT UNSIGNED NOT NULL,
  name VARCHAR(120) NOT NULL,
  display_order INT NOT NULL DEFAULT 0,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NULL ON UPDATE CURRENT_TIMESTAMP,
  deleted_at DATETIME NULL,
  KEY idx_cat_tenant (tenant_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS resources (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tenant_id INT UNSIGNED NOT NULL,
  name VARCHAR(120) NOT NULL,
  type VARCHAR(60) NULL COMMENT 'chair, room, bed, camera kit, studio...',
  capacity INT NOT NULL DEFAULT 1,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NULL ON UPDATE CURRENT_TIMESTAMP,
  deleted_at DATETIME NULL,
  KEY idx_res_tenant (tenant_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS services (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tenant_id INT UNSIGNED NOT NULL,
  category_id INT UNSIGNED NULL,
  kind ENUM('service','package') NOT NULL DEFAULT 'service',
  name VARCHAR(150) NOT NULL,
  description TEXT NULL,
  image_media_id INT UNSIGNED NULL,
  duration_min INT NOT NULL DEFAULT 30,
  price DECIMAL(12,2) NOT NULL DEFAULT 0,
  price_type ENUM('fixed','starting_from','hourly','per_person','quote','free') NOT NULL DEFAULT 'fixed',
  discount DECIMAL(12,2) NOT NULL DEFAULT 0,
  deposit_type ENUM('none','fixed','percent') NOT NULL DEFAULT 'none',
  deposit_value DECIMAL(12,2) NOT NULL DEFAULT 0,
  buffer_before INT NOT NULL DEFAULT 0,
  buffer_after INT NOT NULL DEFAULT 0,
  booking_mode ENUM('instant','enquiry','multi_day') NOT NULL DEFAULT 'instant',
  resource_id INT UNSIGNED NULL,
  coverage_hours DECIMAL(6,2) NULL,
  locations_count INT NULL,
  deliverables TEXT NULL,
  addons TEXT NULL,
  terms TEXT NULL,
  is_public TINYINT(1) NOT NULL DEFAULT 1,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  display_order INT NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NULL ON UPDATE CURRENT_TIMESTAMP,
  deleted_at DATETIME NULL,
  KEY idx_svc_tenant (tenant_id, is_active)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS staff (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tenant_id INT UNSIGNED NOT NULL,
  branch_id INT UNSIGNED NULL,
  user_id INT UNSIGNED NULL,
  name VARCHAR(150) NOT NULL,
  role_title VARCHAR(100) NULL,
  email VARCHAR(190) NULL,
  phone VARCHAR(40) NULL,
  bio TEXT NULL,
  photo_media_id INT UNSIGNED NULL,
  color VARCHAR(10) NOT NULL DEFAULT '#16a34a',
  commission_pct DECIMAL(5,2) NOT NULL DEFAULT 0,
  is_bookable TINYINT(1) NOT NULL DEFAULT 1,
  is_public TINYINT(1) NOT NULL DEFAULT 1,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  display_order INT NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NULL ON UPDATE CURRENT_TIMESTAMP,
  deleted_at DATETIME NULL,
  KEY idx_staff_tenant (tenant_id, is_active)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS staff_services (
  staff_id INT UNSIGNED NOT NULL,
  service_id INT UNSIGNED NOT NULL,
  tenant_id INT UNSIGNED NOT NULL,
  PRIMARY KEY (staff_id, service_id),
  KEY idx_ss_tenant (tenant_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Working hours. Multiple rows per weekday allow split shifts (gaps act as breaks).
CREATE TABLE IF NOT EXISTS staff_schedules (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tenant_id INT UNSIGNED NOT NULL,
  staff_id INT UNSIGNED NOT NULL,
  weekday TINYINT NOT NULL COMMENT '0=Sun..6=Sat',
  start_time TIME NOT NULL,
  end_time TIME NOT NULL,
  KEY idx_sched (tenant_id, staff_id, weekday)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS business_hours (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tenant_id INT UNSIGNED NOT NULL,
  branch_id INT UNSIGNED NULL,
  weekday TINYINT NOT NULL,
  open_time TIME NOT NULL,
  close_time TIME NOT NULL,
  KEY idx_bh (tenant_id, weekday)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Manual blocks, staff leave, holidays, blackout dates (staff_id NULL & resource_id NULL = whole business)
CREATE TABLE IF NOT EXISTS time_blocks (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tenant_id INT UNSIGNED NOT NULL,
  staff_id INT UNSIGNED NULL,
  resource_id INT UNSIGNED NULL,
  type ENUM('block','leave','holiday','break') NOT NULL DEFAULT 'block',
  start_at DATETIME NOT NULL,
  end_at DATETIME NOT NULL,
  reason VARCHAR(255) NULL,
  created_by INT UNSIGNED NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_tb (tenant_id, start_at, end_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS customers (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tenant_id INT UNSIGNED NOT NULL,
  name VARCHAR(150) NOT NULL,
  phone VARCHAR(40) NULL,
  email VARCHAR(190) NULL,
  preferred_contact VARCHAR(20) NULL,
  notes TEXT NULL,
  sensitive_notes TEXT NULL COMMENT 'allergies/sensitivities - only if business chooses to collect',
  tags VARCHAR(255) NULL,
  source VARCHAR(40) NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NULL ON UPDATE CURRENT_TIMESTAMP,
  deleted_at DATETIME NULL,
  KEY idx_cust_tenant (tenant_id),
  KEY idx_cust_phone (tenant_id, phone),
  KEY idx_cust_email (tenant_id, email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS customer_consents (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tenant_id INT UNSIGNED NOT NULL,
  customer_id INT UNSIGNED NOT NULL,
  purpose ENUM('transactional','marketing','reviews') NOT NULL,
  channel ENUM('whatsapp','sms','email','any') NOT NULL DEFAULT 'any',
  granted TINYINT(1) NOT NULL,
  source VARCHAR(60) NULL,
  ip VARCHAR(45) NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_consent (tenant_id, customer_id, purpose)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS customer_notes (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tenant_id INT UNSIGNED NOT NULL,
  customer_id INT UNSIGNED NOT NULL,
  booking_id INT UNSIGNED NULL,
  note TEXT NOT NULL,
  is_treatment TINYINT(1) NOT NULL DEFAULT 0,
  created_by INT UNSIGNED NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_cn (tenant_id, customer_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS bookings (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tenant_id INT UNSIGNED NOT NULL,
  uuid CHAR(36) NOT NULL UNIQUE,
  reference VARCHAR(20) NOT NULL,
  manage_token CHAR(48) NOT NULL UNIQUE,
  booking_type ENUM('appointment','event','multi_day','walk_in') NOT NULL DEFAULT 'appointment',
  customer_id INT UNSIGNED NOT NULL,
  branch_id INT UNSIGNED NULL,
  staff_id INT UNSIGNED NULL COMMENT 'primary staff / lead photographer',
  resource_id INT UNSIGNED NULL,
  status VARCHAR(40) NOT NULL,
  start_at DATETIME NOT NULL COMMENT 'UTC',
  end_at DATETIME NOT NULL COMMENT 'UTC',
  block_start DATETIME NOT NULL COMMENT 'UTC incl. buffer before',
  block_end DATETIME NOT NULL COMMENT 'UTC incl. buffer after',
  event_type VARCHAR(100) NULL,
  venue VARCHAR(255) NULL,
  guest_count INT NULL,
  subtotal DECIMAL(12,2) NOT NULL DEFAULT 0,
  discount DECIMAL(12,2) NOT NULL DEFAULT 0,
  travel_fee DECIMAL(12,2) NOT NULL DEFAULT 0,
  tax DECIMAL(12,2) NOT NULL DEFAULT 0,
  total DECIMAL(12,2) NOT NULL DEFAULT 0,
  deposit_due DECIMAL(12,2) NOT NULL DEFAULT 0,
  amount_paid DECIMAL(12,2) NOT NULL DEFAULT 0,
  currency CHAR(3) NOT NULL DEFAULT 'LKR',
  customer_notes TEXT NULL,
  internal_notes TEXT NULL,
  custom_values LONGTEXT NULL COMMENT 'JSON answers to custom form fields',
  source VARCHAR(30) NOT NULL DEFAULT 'online',
  hold_expires_at DATETIME NULL,
  quotation_id INT UNSIGNED NULL,
  enquiry_id INT UNSIGNED NULL,
  cancel_reason VARCHAR(255) NULL,
  checked_in_at DATETIME NULL,
  completed_at DATETIME NULL,
  created_by INT UNSIGNED NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NULL ON UPDATE CURRENT_TIMESTAMP,
  deleted_at DATETIME NULL,
  UNIQUE KEY uq_booking_ref (tenant_id, reference),
  KEY idx_bk_tenant_date (tenant_id, start_at),
  KEY idx_bk_status (tenant_id, status),
  KEY idx_bk_staff (tenant_id, staff_id, block_start, block_end),
  KEY idx_bk_customer (tenant_id, customer_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS booking_items (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tenant_id INT UNSIGNED NOT NULL,
  booking_id INT UNSIGNED NOT NULL,
  service_id INT UNSIGNED NULL,
  name VARCHAR(150) NOT NULL,
  duration_min INT NOT NULL DEFAULT 0,
  qty INT NOT NULL DEFAULT 1,
  price DECIMAL(12,2) NOT NULL DEFAULT 0,
  staff_id INT UNSIGNED NULL,
  resource_id INT UNSIGNED NULL,
  start_at DATETIME NULL,
  end_at DATETIME NULL,
  KEY idx_bi_booking (booking_id),
  KEY idx_bi_resource (tenant_id, resource_id, start_at, end_at),
  FOREIGN KEY (booking_id) REFERENCES bookings(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Team assignment (photographer, assistant, videographer, editor...)
CREATE TABLE IF NOT EXISTS booking_team (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tenant_id INT UNSIGNED NOT NULL,
  booking_id INT UNSIGNED NOT NULL,
  staff_id INT UNSIGNED NOT NULL,
  role VARCHAR(60) NOT NULL DEFAULT 'assistant',
  UNIQUE KEY uq_bt (booking_id, staff_id),
  KEY idx_bt_staff (tenant_id, staff_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Append-only status history / audit trail
CREATE TABLE IF NOT EXISTS booking_status_history (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tenant_id INT UNSIGNED NOT NULL,
  booking_id INT UNSIGNED NOT NULL,
  from_status VARCHAR(40) NULL,
  to_status VARCHAR(40) NOT NULL,
  actor_type ENUM('user','customer','system') NOT NULL DEFAULT 'user',
  actor_id INT UNSIGNED NULL,
  reason VARCHAR(255) NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_bsh (tenant_id, booking_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS payments (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tenant_id INT UNSIGNED NOT NULL,
  booking_id INT UNSIGNED NULL,
  customer_id INT UNSIGNED NULL,
  receipt_no VARCHAR(30) NOT NULL,
  type ENUM('deposit','part','full','milestone','refund') NOT NULL DEFAULT 'part',
  method ENUM('cash','bank','card','online','other') NOT NULL DEFAULT 'cash',
  amount DECIMAL(12,2) NOT NULL,
  currency CHAR(3) NOT NULL DEFAULT 'LKR',
  reference VARCHAR(120) NULL,
  notes VARCHAR(255) NULL,
  received_at DATETIME NOT NULL,
  recorded_by INT UNSIGNED NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_receipt (tenant_id, receipt_no),
  KEY idx_pay_tenant (tenant_id, received_at),
  KEY idx_pay_booking (booking_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS waitlist (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tenant_id INT UNSIGNED NOT NULL,
  customer_id INT UNSIGNED NOT NULL,
  service_id INT UNSIGNED NULL,
  preferred_date DATE NULL,
  notes VARCHAR(255) NULL,
  status ENUM('waiting','arrived','offered','booked','removed') NOT NULL DEFAULT 'waiting',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_wl (tenant_id, status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS offers (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tenant_id INT UNSIGNED NOT NULL,
  type ENUM('bundle','prepaid','voucher','promo_code') NOT NULL DEFAULT 'promo_code',
  name VARCHAR(150) NOT NULL,
  code VARCHAR(40) NULL,
  description TEXT NULL,
  discount_type ENUM('percent','fixed') NOT NULL DEFAULT 'percent',
  discount_value DECIMAL(12,2) NOT NULL DEFAULT 0,
  price DECIMAL(12,2) NULL,
  sessions INT NULL,
  valid_from DATE NULL,
  valid_until DATE NULL,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_off (tenant_id, code)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- =========================================================
-- Photography extension (enquiries also store Contact-page enquiries)
-- =========================================================
CREATE TABLE IF NOT EXISTS enquiries (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tenant_id INT UNSIGNED NOT NULL,
  customer_id INT UNSIGNED NULL,
  source ENUM('booking_page','contact_page','manual','phone','whatsapp','social','referral') NOT NULL DEFAULT 'booking_page',
  service_id INT UNSIGNED NULL,
  subject VARCHAR(190) NULL,
  event_type VARCHAR(100) NULL,
  event_date DATE NULL,
  event_end_date DATE NULL,
  start_time TIME NULL,
  end_time TIME NULL,
  venue VARCHAR(255) NULL,
  budget_range VARCHAR(60) NULL,
  guest_count INT NULL,
  message TEXT NULL,
  form_data LONGTEXT NULL COMMENT 'JSON',
  status ENUM('new','contacted','in_progress','quoted','converted','lost','closed') NOT NULL DEFAULT 'new',
  assigned_to INT UNSIGNED NULL,
  follow_up_date DATE NULL,
  internal_notes TEXT NULL,
  hold_expires_at DATETIME NULL COMMENT 'tentative date hold',
  converted_booking_id INT UNSIGNED NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NULL ON UPDATE CURRENT_TIMESTAMP,
  KEY idx_enq (tenant_id, status),
  KEY idx_enq_date (tenant_id, event_date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS quotations (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tenant_id INT UNSIGNED NOT NULL,
  enquiry_id INT UNSIGNED NULL,
  customer_id INT UNSIGNED NOT NULL,
  service_id INT UNSIGNED NULL,
  number VARCHAR(30) NOT NULL,
  revision INT NOT NULL DEFAULT 1,
  parent_id INT UNSIGNED NULL,
  token CHAR(48) NOT NULL UNIQUE,
  status ENUM('draft','sent','accepted','rejected','expired','superseded') NOT NULL DEFAULT 'draft',
  title VARCHAR(190) NULL,
  event_date DATE NULL,
  event_end_date DATE NULL,
  venue VARCHAR(255) NULL,
  valid_until DATE NULL,
  subtotal DECIMAL(12,2) NOT NULL DEFAULT 0,
  discount DECIMAL(12,2) NOT NULL DEFAULT 0,
  travel_fee DECIMAL(12,2) NOT NULL DEFAULT 0,
  tax_pct DECIMAL(5,2) NOT NULL DEFAULT 0,
  tax DECIMAL(12,2) NOT NULL DEFAULT 0,
  total DECIMAL(12,2) NOT NULL DEFAULT 0,
  deposit_required DECIMAL(12,2) NOT NULL DEFAULT 0,
  currency CHAR(3) NOT NULL DEFAULT 'LKR',
  notes TEXT NULL,
  terms TEXT NULL,
  sent_at DATETIME NULL,
  accepted_at DATETIME NULL,
  booking_id INT UNSIGNED NULL,
  created_by INT UNSIGNED NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NULL ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_quote_no (tenant_id, number, revision),
  KEY idx_quote (tenant_id, status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS quotation_items (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  quotation_id INT UNSIGNED NOT NULL,
  description VARCHAR(255) NOT NULL,
  qty DECIMAL(10,2) NOT NULL DEFAULT 1,
  unit_price DECIMAL(12,2) NOT NULL DEFAULT 0,
  total DECIMAL(12,2) NOT NULL DEFAULT 0,
  FOREIGN KEY (quotation_id) REFERENCES quotations(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS deliverables (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tenant_id INT UNSIGNED NOT NULL,
  booking_id INT UNSIGNED NOT NULL,
  title VARCHAR(190) NOT NULL,
  type ENUM('photo_selection','editing','album','video','digital_delivery','prints','other') NOT NULL DEFAULT 'other',
  assigned_to INT UNSIGNED NULL,
  due_date DATE NULL,
  status ENUM('pending','in_progress','ready','delivered') NOT NULL DEFAULT 'pending',
  delivery_link VARCHAR(500) NULL,
  delivered_at DATETIME NULL,
  notes TEXT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NULL ON UPDATE CURRENT_TIMESTAMP,
  KEY idx_deliv (tenant_id, status, due_date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS job_milestones (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tenant_id INT UNSIGNED NOT NULL,
  booking_id INT UNSIGNED NOT NULL,
  title VARCHAR(190) NOT NULL,
  due_at DATETIME NULL,
  amount DECIMAL(12,2) NULL COMMENT 'milestone payment amount if any',
  is_done TINYINT(1) NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_ms (tenant_id, booking_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- =========================================================
-- Media / files (stored outside the web root)
-- =========================================================
CREATE TABLE IF NOT EXISTS media_files (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tenant_id INT UNSIGNED NULL,
  path VARCHAR(255) NOT NULL,
  original_name VARCHAR(255) NOT NULL,
  mime VARCHAR(100) NOT NULL,
  size_bytes INT UNSIGNED NOT NULL DEFAULT 0,
  is_public TINYINT(1) NOT NULL DEFAULT 0,
  owner_type VARCHAR(40) NULL COMMENT 'booking, enquiry, profile, staff, service...',
  owner_id INT UNSIGNED NULL,
  uploaded_by INT UNSIGNED NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_media (tenant_id, owner_type, owner_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- =========================================================
-- Messaging
-- =========================================================
CREATE TABLE IF NOT EXISTS notification_templates (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tenant_id INT UNSIGNED NULL COMMENT 'NULL = platform default',
  event VARCHAR(60) NOT NULL,
  channel ENUM('email','sms','whatsapp') NOT NULL,
  recipient ENUM('customer','business') NOT NULL DEFAULT 'customer',
  category ENUM('transactional','marketing') NOT NULL DEFAULT 'transactional',
  subject VARCHAR(190) NULL,
  body TEXT NOT NULL,
  provider_template_name VARCHAR(120) NULL COMMENT 'approved WhatsApp template name',
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NULL ON UPDATE CURRENT_TIMESTAMP,
  KEY idx_nt (tenant_id, event, channel, recipient)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS notification_logs (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tenant_id INT UNSIGNED NULL,
  booking_id INT UNSIGNED NULL,
  event VARCHAR(60) NOT NULL,
  channel ENUM('email','sms','whatsapp') NOT NULL,
  recipient_type ENUM('customer','business','staff','platform') NOT NULL DEFAULT 'customer',
  recipient VARCHAR(190) NOT NULL,
  subject VARCHAR(190) NULL,
  body TEXT NULL,
  status ENUM('queued','sent','delivered','failed','skipped') NOT NULL DEFAULT 'queued',
  provider VARCHAR(40) NULL,
  provider_message_id VARCHAR(190) NULL,
  attempts INT NOT NULL DEFAULT 0,
  error VARCHAR(500) NULL,
  idempotency_key VARCHAR(190) NOT NULL,
  scheduled_at DATETIME NOT NULL,
  next_attempt_at DATETIME NULL,
  sent_at DATETIME NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_idem (idempotency_key),
  KEY idx_nl_queue (status, next_attempt_at),
  KEY idx_nl_tenant (tenant_id, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS webhook_events (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  provider VARCHAR(40) NOT NULL,
  payload LONGTEXT NOT NULL,
  processed TINYINT(1) NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- =========================================================
-- Pages & content
-- =========================================================
CREATE TABLE IF NOT EXISTS business_profiles (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tenant_id INT UNSIGNED NOT NULL UNIQUE,
  status ENUM('draft','published','unpublished','closed') NOT NULL DEFAULT 'draft',
  visibility ENUM('full','selected','contact_only') NOT NULL DEFAULT 'full',
  tagline VARCHAR(190) NULL,
  short_description VARCHAR(500) NULL,
  about TEXT NULL,
  contact_person VARCHAR(150) NULL,
  service_areas VARCHAR(255) NULL,
  languages VARCHAR(120) NULL,
  holiday_notice VARCHAR(255) NULL,
  map_embed_url VARCHAR(500) NULL,
  cover_media_id INT UNSIGNED NULL,
  theme VARCHAR(30) NOT NULL DEFAULT 'fresh',
  primary_color VARCHAR(10) NOT NULL DEFAULT '#0b3b7a',
  accent_color VARCHAR(10) NOT NULL DEFAULT '#22b14c',
  font VARCHAR(60) NOT NULL DEFAULT 'system',
  primary_cta ENUM('book','quote','contact','whatsapp') NOT NULL DEFAULT 'book',
  cta_label VARCHAR(60) NULL,
  sections LONGTEXT NULL COMMENT 'JSON ordered [{key,visible}]',
  show_prices TINYINT(1) NOT NULL DEFAULT 1,
  show_staff TINYINT(1) NOT NULL DEFAULT 1,
  show_gallery TINYINT(1) NOT NULL DEFAULT 1,
  show_reviews TINYINT(1) NOT NULL DEFAULT 1,
  show_address TINYINT(1) NOT NULL DEFAULT 1,
  show_contact TINYINT(1) NOT NULL DEFAULT 1,
  policies TEXT NULL,
  seo_title VARCHAR(190) NULL,
  seo_description VARCHAR(300) NULL,
  noindex TINYINT(1) NOT NULL DEFAULT 0,
  published_at DATETIME NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NULL ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS profile_social_links (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tenant_id INT UNSIGNED NOT NULL,
  platform VARCHAR(30) NOT NULL,
  url VARCHAR(500) NOT NULL,
  display_order INT NOT NULL DEFAULT 0,
  KEY idx_psl (tenant_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS profile_media (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tenant_id INT UNSIGNED NOT NULL,
  media_file_id INT UNSIGNED NOT NULL,
  category VARCHAR(60) NULL,
  caption VARCHAR(255) NULL,
  display_order INT NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_pm (tenant_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS contact_pages (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tenant_id INT UNSIGNED NOT NULL UNIQUE,
  status ENUM('draft','published','unpublished') NOT NULL DEFAULT 'published',
  heading VARCHAR(190) NULL,
  intro TEXT NULL,
  fields_config LONGTEXT NULL COMMENT 'JSON [{key,label,type,required,visible,options}]',
  show_phone TINYINT(1) NOT NULL DEFAULT 1,
  show_whatsapp TINYINT(1) NOT NULL DEFAULT 1,
  show_email TINYINT(1) NOT NULL DEFAULT 1,
  show_address TINYINT(1) NOT NULL DEFAULT 1,
  show_hours TINYINT(1) NOT NULL DEFAULT 1,
  recipient_email VARCHAR(190) NULL,
  auto_reply TEXT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NULL ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS reviews (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tenant_id INT UNSIGNED NOT NULL,
  booking_id INT UNSIGNED NULL,
  customer_id INT UNSIGNED NULL,
  rating TINYINT NOT NULL,
  dimensions LONGTEXT NULL COMMENT 'JSON {service_quality:5,...}',
  review_text TEXT NULL,
  display_name VARCHAR(100) NULL,
  status ENUM('pending','approved','rejected','flagged') NOT NULL DEFAULT 'pending',
  is_verified TINYINT(1) NOT NULL DEFAULT 0,
  verified_at DATETIME NULL,
  ip VARCHAR(45) NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NULL ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_review_booking (booking_id),
  KEY idx_rev (tenant_id, status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS review_replies (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  review_id INT UNSIGNED NOT NULL,
  tenant_id INT UNSIGNED NOT NULL,
  user_id INT UNSIGNED NULL,
  reply_text TEXT NOT NULL,
  published_at DATETIME NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_rr (tenant_id, review_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS review_invitations (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tenant_id INT UNSIGNED NOT NULL,
  booking_id INT UNSIGNED NOT NULL,
  channel VARCHAR(20) NULL,
  token_hash CHAR(64) NOT NULL UNIQUE,
  status ENUM('pending','sent','used','expired') NOT NULL DEFAULT 'pending',
  sent_at DATETIME NULL,
  expires_at DATETIME NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_ri (tenant_id, booking_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS review_moderation_logs (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  review_id INT UNSIGNED NOT NULL,
  tenant_id INT UNSIGNED NOT NULL,
  actor_id INT UNSIGNED NULL,
  action VARCHAR(30) NOT NULL,
  reason VARCHAR(255) NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_rml (tenant_id, review_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS public_page_events (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tenant_id INT UNSIGNED NOT NULL,
  page_type VARCHAR(20) NOT NULL,
  event_type VARCHAR(30) NOT NULL,
  anonymous_session_id VARCHAR(64) NULL,
  occurred_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_ppe (tenant_id, occurred_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS tutorial_categories (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(120) NOT NULL,
  audience VARCHAR(30) NOT NULL DEFAULT 'all' COMMENT 'all|salon|photography',
  display_order INT NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS tutorials (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  category_id INT UNSIGNED NULL,
  title VARCHAR(190) NOT NULL,
  slug VARCHAR(190) NOT NULL,
  language VARCHAR(5) NOT NULL DEFAULT 'en',
  type ENUM('article','video','pdf','faq') NOT NULL DEFAULT 'article',
  video_url VARCHAR(500) NULL,
  body LONGTEXT NULL,
  audience VARCHAR(30) NOT NULL DEFAULT 'all',
  is_premium TINYINT(1) NOT NULL DEFAULT 0,
  status ENUM('draft','published') NOT NULL DEFAULT 'draft',
  publish_at DATETIME NULL,
  display_order INT NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NULL ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_tut (slug, language)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS tutorial_progress (
  user_id INT UNSIGNED NOT NULL,
  tutorial_id INT UNSIGNED NOT NULL,
  completed_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (user_id, tutorial_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- =========================================================
-- Governance
-- =========================================================
CREATE TABLE IF NOT EXISTS audit_logs (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tenant_id INT UNSIGNED NULL,
  user_id INT UNSIGNED NULL,
  impersonator_id INT UNSIGNED NULL,
  action VARCHAR(80) NOT NULL,
  entity VARCHAR(60) NULL,
  entity_id INT UNSIGNED NULL,
  meta LONGTEXT NULL,
  ip VARCHAR(45) NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_audit (tenant_id, created_at),
  KEY idx_audit_action (action)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS login_logs (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NULL,
  email VARCHAR(190) NULL,
  success TINYINT(1) NOT NULL,
  ip VARCHAR(45) NULL,
  user_agent VARCHAR(255) NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_ll_ip (ip, created_at),
  KEY idx_ll_email (email, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS rate_limits (
  rl_key VARCHAR(190) NOT NULL,
  hits INT NOT NULL DEFAULT 0,
  window_start DATETIME NOT NULL,
  PRIMARY KEY (rl_key)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS support_tickets (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tenant_id INT UNSIGNED NULL,
  user_id INT UNSIGNED NULL,
  subject VARCHAR(190) NOT NULL,
  priority ENUM('low','normal','high','urgent') NOT NULL DEFAULT 'normal',
  status ENUM('open','pending','resolved','closed') NOT NULL DEFAULT 'open',
  assigned_to INT UNSIGNED NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NULL ON UPDATE CURRENT_TIMESTAMP,
  KEY idx_st (tenant_id, status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS support_messages (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  ticket_id INT UNSIGNED NOT NULL,
  user_id INT UNSIGNED NULL,
  body TEXT NOT NULL,
  is_internal TINYINT(1) NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_sm (ticket_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS platform_settings (
  skey VARCHAR(100) NOT NULL PRIMARY KEY,
  svalue LONGTEXT NULL,
  is_encrypted TINYINT(1) NOT NULL DEFAULT 0,
  updated_at DATETIME NULL ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS password_resets (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  token_hash CHAR(64) NOT NULL UNIQUE,
  expires_at DATETIME NOT NULL,
  used_at DATETIME NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

SET FOREIGN_KEY_CHECKS = 1;

-- System updater (Super Admin → System update)
CREATE TABLE IF NOT EXISTS schema_migrations (
  migration VARCHAR(190) NOT NULL PRIMARY KEY,
  applied_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS system_updates (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  version_from VARCHAR(30) NULL,
  version_to VARCHAR(30) NULL,
  status ENUM('running','applied','failed','rolled_back') NOT NULL DEFAULT 'running',
  file_name VARCHAR(190) NULL,
  sha256 CHAR(64) NULL,
  backup_code VARCHAR(190) NULL,
  backup_db VARCHAR(190) NULL,
  notes TEXT NULL,
  log MEDIUMTEXT NULL,
  user_id INT UNSIGNED NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  finished_at DATETIME NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
