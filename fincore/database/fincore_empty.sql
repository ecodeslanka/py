-- FINCORE 1.9.1 database (empty) - import with phpMyAdmin (Import tab) or: mysql -u USER -p DBNAME < fincore_empty.sql
-- Then copy config/config.local.example.php to config/config.local.php and enter the database details.
-- Login: superadmin / Admin@12345 (you must change it at first login).


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0 */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;
DROP TABLE IF EXISTS `accounting_periods`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `accounting_periods` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` int(10) unsigned NOT NULL,
  `period_start` date NOT NULL,
  `period_end` date NOT NULL,
  `status` enum('open','closed') NOT NULL DEFAULT 'closed',
  `closed_by` int(10) unsigned DEFAULT NULL,
  `closed_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_period` (`tenant_id`,`period_start`),
  CONSTRAINT `accounting_periods_ibfk_1` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `accounting_periods` WRITE;
/*!40000 ALTER TABLE `accounting_periods` DISABLE KEYS */;
/*!40000 ALTER TABLE `accounting_periods` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `announcements`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `announcements` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `title` varchar(200) NOT NULL,
  `body` text NOT NULL,
  `active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `announcements` WRITE;
/*!40000 ALTER TABLE `announcements` DISABLE KEYS */;
/*!40000 ALTER TABLE `announcements` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `app_tokens`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `app_tokens` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` int(10) unsigned NOT NULL,
  `user_id` int(10) unsigned NOT NULL,
  `token_hash` char(64) NOT NULL,
  `pw_sig` char(16) NOT NULL,
  `device_id` varchar(64) DEFAULT NULL,
  `device_name` varchar(120) DEFAULT NULL,
  `ip` varchar(45) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `last_used_at` datetime DEFAULT NULL,
  `expires_at` datetime NOT NULL,
  `revoked_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_app_token` (`token_hash`),
  KEY `idx_app_token_user` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `app_tokens` WRITE;
/*!40000 ALTER TABLE `app_tokens` DISABLE KEYS */;
/*!40000 ALTER TABLE `app_tokens` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `audit_logs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `audit_logs` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` int(10) unsigned DEFAULT NULL,
  `user_id` int(10) unsigned DEFAULT NULL,
  `branch_id` int(10) unsigned DEFAULT NULL,
  `action` varchar(60) NOT NULL,
  `entity` varchar(60) DEFAULT NULL,
  `entity_id` bigint(20) unsigned DEFAULT NULL,
  `before_json` mediumtext DEFAULT NULL,
  `after_json` mediumtext DEFAULT NULL,
  `ip` varchar(45) DEFAULT NULL,
  `user_agent` varchar(255) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_audit_tenant` (`tenant_id`,`created_at`),
  KEY `idx_audit_entity` (`entity`,`entity_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `audit_logs` WRITE;
/*!40000 ALTER TABLE `audit_logs` DISABLE KEYS */;
/*!40000 ALTER TABLE `audit_logs` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `bank_reconciliations`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `bank_reconciliations` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` int(10) unsigned NOT NULL,
  `account_id` int(10) unsigned NOT NULL,
  `statement_date` date NOT NULL,
  `statement_balance` decimal(15,2) NOT NULL,
  `book_balance` decimal(15,2) NOT NULL,
  `difference` decimal(15,2) NOT NULL,
  `note` varchar(255) DEFAULT NULL,
  `created_by` int(10) unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `tenant_id` (`tenant_id`),
  CONSTRAINT `bank_reconciliations_ibfk_1` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `bank_reconciliations` WRITE;
/*!40000 ALTER TABLE `bank_reconciliations` DISABLE KEYS */;
/*!40000 ALTER TABLE `bank_reconciliations` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `branches`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `branches` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` int(10) unsigned NOT NULL,
  `code` varchar(20) NOT NULL,
  `name` varchar(120) NOT NULL,
  `address` varchar(255) DEFAULT NULL,
  `phone` varchar(30) DEFAULT NULL,
  `email` varchar(150) DEFAULT NULL,
  `status` enum('active','inactive') NOT NULL DEFAULT 'active',
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_branch` (`tenant_id`,`code`),
  CONSTRAINT `branches_ibfk_1` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `branches` WRITE;
/*!40000 ALTER TABLE `branches` DISABLE KEYS */;
/*!40000 ALTER TABLE `branches` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `cash_reconciliations`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `cash_reconciliations` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` int(10) unsigned NOT NULL,
  `branch_id` int(10) unsigned DEFAULT NULL,
  `user_id` int(10) unsigned NOT NULL,
  `recon_date` date NOT NULL,
  `system_amount` decimal(15,2) NOT NULL,
  `counted_amount` decimal(15,2) NOT NULL,
  `difference` decimal(15,2) NOT NULL,
  `note` varchar(255) DEFAULT NULL,
  `status` enum('submitted','approved') NOT NULL DEFAULT 'submitted',
  `approved_by` int(10) unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_recon` (`tenant_id`,`user_id`,`recon_date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `cash_reconciliations` WRITE;
/*!40000 ALTER TABLE `cash_reconciliations` DISABLE KEYS */;
/*!40000 ALTER TABLE `cash_reconciliations` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `center_collections`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `center_collections` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` int(10) unsigned NOT NULL,
  `center_id` int(10) unsigned NOT NULL,
  `branch_id` int(10) unsigned NOT NULL,
  `batch_no` varchar(30) NOT NULL,
  `collection_date` date NOT NULL,
  `collected_by` int(10) unsigned NOT NULL,
  `source` enum('cashier','field') NOT NULL DEFAULT 'cashier',
  `total_amount` decimal(15,2) NOT NULL DEFAULT 0.00,
  `items_count` int(11) NOT NULL DEFAULT 0,
  `failed_count` int(11) NOT NULL DEFAULT 0,
  `attendance` int(11) DEFAULT NULL,
  `note` varchar(255) DEFAULT NULL,
  `idempotency_key` varchar(80) NOT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_cc_key` (`tenant_id`,`idempotency_key`),
  KEY `idx_cc_center` (`tenant_id`,`center_id`,`collection_date`),
  KEY `center_id` (`center_id`),
  CONSTRAINT `center_collections_ibfk_1` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`),
  CONSTRAINT `center_collections_ibfk_2` FOREIGN KEY (`center_id`) REFERENCES `centers` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `center_collections` WRITE;
/*!40000 ALTER TABLE `center_collections` DISABLE KEYS */;
/*!40000 ALTER TABLE `center_collections` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `centers`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `centers` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` int(10) unsigned NOT NULL,
  `branch_id` int(10) unsigned NOT NULL,
  `code` varchar(30) NOT NULL,
  `name` varchar(150) NOT NULL,
  `village` varchar(150) DEFAULT NULL,
  `address` varchar(255) DEFAULT NULL,
  `meeting_day` tinyint(4) DEFAULT NULL COMMENT '1=Mon..7=Sun',
  `meeting_time` time DEFAULT NULL,
  `officer_id` int(10) unsigned DEFAULT NULL,
  `leader_name` varchar(150) DEFAULT NULL,
  `leader_phone` varchar(20) DEFAULT NULL,
  `status` enum('active','inactive') NOT NULL DEFAULT 'active',
  `created_by` int(10) unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_center_code` (`tenant_id`,`code`),
  KEY `idx_center_branch` (`tenant_id`,`branch_id`),
  KEY `branch_id` (`branch_id`),
  CONSTRAINT `centers_ibfk_1` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`),
  CONSTRAINT `centers_ibfk_2` FOREIGN KEY (`branch_id`) REFERENCES `branches` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `centers` WRITE;
/*!40000 ALTER TABLE `centers` DISABLE KEYS */;
/*!40000 ALTER TABLE `centers` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `chart_of_accounts`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `chart_of_accounts` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` int(10) unsigned NOT NULL,
  `code` varchar(20) NOT NULL,
  `name` varchar(120) NOT NULL,
  `type` enum('asset','liability','equity','income','expense') NOT NULL,
  `is_cash_bank` tinyint(1) NOT NULL DEFAULT 0,
  `branch_id` int(10) unsigned DEFAULT NULL,
  `system_key` varchar(40) DEFAULT NULL,
  `status` enum('active','inactive') NOT NULL DEFAULT 'active',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_coa` (`tenant_id`,`code`),
  KEY `idx_coa_sys` (`tenant_id`,`system_key`),
  CONSTRAINT `chart_of_accounts_ibfk_1` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `chart_of_accounts` WRITE;
/*!40000 ALTER TABLE `chart_of_accounts` DISABLE KEYS */;
/*!40000 ALTER TABLE `chart_of_accounts` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `collateral_records`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `collateral_records` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` int(10) unsigned NOT NULL,
  `application_id` int(10) unsigned NOT NULL,
  `collateral_type` varchar(50) NOT NULL,
  `description` varchar(255) NOT NULL,
  `estimated_value` decimal(15,2) NOT NULL DEFAULT 0.00,
  `ownership_ref` varchar(150) DEFAULT NULL,
  `custody_status` enum('with_customer','in_custody','released') NOT NULL DEFAULT 'with_customer',
  `created_by` int(10) unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `tenant_id` (`tenant_id`),
  CONSTRAINT `collateral_records_ibfk_1` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `collateral_records` WRITE;
/*!40000 ALTER TABLE `collateral_records` DISABLE KEYS */;
/*!40000 ALTER TABLE `collateral_records` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `collection_routes`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `collection_routes` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` int(10) unsigned NOT NULL,
  `branch_id` int(10) unsigned NOT NULL,
  `name` varchar(100) NOT NULL,
  `officer_id` int(10) unsigned DEFAULT NULL,
  `description` varchar(255) DEFAULT NULL,
  `status` enum('active','inactive') NOT NULL DEFAULT 'active',
  PRIMARY KEY (`id`),
  KEY `tenant_id` (`tenant_id`),
  CONSTRAINT `collection_routes_ibfk_1` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `collection_routes` WRITE;
/*!40000 ALTER TABLE `collection_routes` DISABLE KEYS */;
/*!40000 ALTER TABLE `collection_routes` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `collection_sync_logs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `collection_sync_logs` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` int(10) unsigned NOT NULL,
  `user_id` int(10) unsigned NOT NULL,
  `device_id` varchar(64) DEFAULT NULL,
  `client_uuid` varchar(64) NOT NULL,
  `kind` varchar(20) NOT NULL DEFAULT 'payment',
  `payload` text NOT NULL,
  `status` enum('synced','duplicate','failed','resolved') NOT NULL,
  `error` varchar(255) DEFAULT NULL,
  `txn_id` int(10) unsigned DEFAULT NULL,
  `ref_id` int(10) unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_sync` (`tenant_id`,`status`),
  KEY `idx_sync_uuid` (`tenant_id`,`client_uuid`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `collection_sync_logs` WRITE;
/*!40000 ALTER TABLE `collection_sync_logs` DISABLE KEYS */;
/*!40000 ALTER TABLE `collection_sync_logs` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `collection_visits`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `collection_visits` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` int(10) unsigned NOT NULL,
  `loan_id` int(10) unsigned NOT NULL,
  `officer_id` int(10) unsigned NOT NULL,
  `visit_date` date NOT NULL,
  `outcome` enum('paid','partial','promise','not_home','refused','other') NOT NULL,
  `ptp_date` date DEFAULT NULL,
  `ptp_amount` decimal(15,2) DEFAULT NULL,
  `note` varchar(255) DEFAULT NULL,
  `lat` decimal(10,7) DEFAULT NULL,
  `lng` decimal(10,7) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `tenant_id` (`tenant_id`),
  CONSTRAINT `collection_visits_ibfk_1` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `collection_visits` WRITE;
/*!40000 ALTER TABLE `collection_visits` DISABLE KEYS */;
/*!40000 ALTER TABLE `collection_visits` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `customer_documents`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `customer_documents` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` int(10) unsigned NOT NULL,
  `customer_id` int(10) unsigned DEFAULT NULL,
  `application_id` int(10) unsigned DEFAULT NULL,
  `guarantor_id` int(10) unsigned DEFAULT NULL,
  `doc_type` varchar(50) NOT NULL,
  `original_name` varchar(255) NOT NULL,
  `stored_name` varchar(100) NOT NULL,
  `mime` varchar(100) NOT NULL,
  `size_bytes` int(10) unsigned NOT NULL,
  `storage` varchar(10) NOT NULL DEFAULT 'local',
  `verified` tinyint(1) NOT NULL DEFAULT 0,
  `verified_by` int(10) unsigned DEFAULT NULL,
  `uploaded_by` int(10) unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_doc_cust` (`tenant_id`,`customer_id`),
  CONSTRAINT `customer_documents_ibfk_1` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `customer_documents` WRITE;
/*!40000 ALTER TABLE `customer_documents` DISABLE KEYS */;
/*!40000 ALTER TABLE `customer_documents` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `customer_groups`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `customer_groups` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` int(10) unsigned NOT NULL,
  `center_id` int(10) unsigned NOT NULL,
  `code` varchar(30) NOT NULL,
  `name` varchar(150) NOT NULL,
  `leader_customer_id` int(10) unsigned DEFAULT NULL,
  `status` enum('active','inactive') NOT NULL DEFAULT 'active',
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_group_code` (`center_id`,`code`),
  KEY `idx_group_tenant` (`tenant_id`),
  CONSTRAINT `customer_groups_ibfk_1` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`),
  CONSTRAINT `customer_groups_ibfk_2` FOREIGN KEY (`center_id`) REFERENCES `centers` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `customer_groups` WRITE;
/*!40000 ALTER TABLE `customer_groups` DISABLE KEYS */;
/*!40000 ALTER TABLE `customer_groups` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `customer_notes`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `customer_notes` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` int(10) unsigned NOT NULL,
  `customer_id` int(10) unsigned NOT NULL,
  `note` text NOT NULL,
  `is_restricted` tinyint(1) NOT NULL DEFAULT 0,
  `created_by` int(10) unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `tenant_id` (`tenant_id`),
  KEY `customer_id` (`customer_id`),
  CONSTRAINT `customer_notes_ibfk_1` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`),
  CONSTRAINT `customer_notes_ibfk_2` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `customer_notes` WRITE;
/*!40000 ALTER TABLE `customer_notes` DISABLE KEYS */;
/*!40000 ALTER TABLE `customer_notes` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `customers`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `customers` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` int(10) unsigned NOT NULL,
  `branch_id` int(10) unsigned NOT NULL,
  `officer_id` int(10) unsigned DEFAULT NULL,
  `center_id` int(10) unsigned DEFAULT NULL,
  `group_id` int(10) unsigned DEFAULT NULL,
  `customer_no` varchar(30) NOT NULL,
  `title` varchar(10) DEFAULT NULL,
  `full_name` varchar(200) NOT NULL,
  `initials` varchar(50) DEFAULT NULL,
  `preferred_name` varchar(100) DEFAULT NULL,
  `name_local` varchar(200) DEFAULT NULL,
  `id_type` enum('nic','passport','driving_licence','other') NOT NULL DEFAULT 'nic',
  `nic` varchar(20) DEFAULT NULL,
  `dob` date DEFAULT NULL,
  `gender` enum('male','female','other') DEFAULT NULL,
  `mobile` varchar(20) NOT NULL,
  `mobile2` varchar(20) DEFAULT NULL,
  `email` varchar(150) DEFAULT NULL,
  `language` enum('en','si','ta') NOT NULL DEFAULT 'en',
  `perm_address` varchar(255) DEFAULT NULL,
  `curr_address` varchar(255) DEFAULT NULL,
  `district` varchar(60) DEFAULT NULL,
  `ds_division` varchar(80) DEFAULT NULL,
  `gn_division` varchar(80) DEFAULT NULL,
  `geo_lat` decimal(10,7) DEFAULT NULL,
  `geo_lng` decimal(10,7) DEFAULT NULL,
  `geo_accuracy` smallint(5) unsigned DEFAULT NULL,
  `geo_at` datetime DEFAULT NULL,
  `geo_by` int(10) unsigned DEFAULT NULL,
  `occupation` varchar(100) DEFAULT NULL,
  `employer` varchar(150) DEFAULT NULL,
  `monthly_income` decimal(15,2) DEFAULT NULL,
  `monthly_expenses` decimal(15,2) DEFAULT NULL,
  `emergency_name` varchar(150) DEFAULT NULL,
  `emergency_phone` varchar(20) DEFAULT NULL,
  `emergency_relation` varchar(50) DEFAULT NULL,
  `photo_doc_id` int(10) unsigned DEFAULT NULL,
  `status` enum('active','inactive','blacklisted') NOT NULL DEFAULT 'active',
  `sms_opt_in` tinyint(1) NOT NULL DEFAULT 1,
  `created_by` int(10) unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT NULL,
  `deleted_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_customer_no` (`tenant_id`,`customer_no`),
  KEY `idx_cust_nic` (`tenant_id`,`nic`),
  KEY `idx_cust_mobile` (`tenant_id`,`mobile`),
  KEY `branch_id` (`branch_id`),
  KEY `idx_cust_center` (`tenant_id`,`center_id`,`group_id`),
  CONSTRAINT `customers_ibfk_1` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`),
  CONSTRAINT `customers_ibfk_2` FOREIGN KEY (`branch_id`) REFERENCES `branches` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `customers` WRITE;
/*!40000 ALTER TABLE `customers` DISABLE KEYS */;
/*!40000 ALTER TABLE `customers` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `email_logs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `email_logs` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` int(10) unsigned DEFAULT NULL,
  `to_email` varchar(190) NOT NULL,
  `subject` varchar(255) NOT NULL,
  `event` varchar(50) DEFAULT NULL,
  `status` enum('sent','failed','disabled') NOT NULL,
  `error` varchar(500) DEFAULT NULL,
  `created_by` int(10) unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_email_tenant` (`tenant_id`,`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `email_logs` WRITE;
/*!40000 ALTER TABLE `email_logs` DISABLE KEYS */;
/*!40000 ALTER TABLE `email_logs` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `expenses`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `expenses` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` int(10) unsigned NOT NULL,
  `branch_id` int(10) unsigned DEFAULT NULL,
  `expense_date` date NOT NULL,
  `account_id` int(10) unsigned NOT NULL,
  `paid_from_account_id` int(10) unsigned NOT NULL,
  `amount` decimal(15,2) NOT NULL,
  `payee` varchar(150) DEFAULT NULL,
  `reference` varchar(100) DEFAULT NULL,
  `description` varchar(255) DEFAULT NULL,
  `journal_id` int(10) unsigned DEFAULT NULL,
  `created_by` int(10) unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `tenant_id` (`tenant_id`),
  CONSTRAINT `expenses_ibfk_1` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `expenses` WRITE;
/*!40000 ALTER TABLE `expenses` DISABLE KEYS */;
/*!40000 ALTER TABLE `expenses` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `guarantors`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `guarantors` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` int(10) unsigned NOT NULL,
  `customer_id` int(10) unsigned DEFAULT NULL,
  `full_name` varchar(200) NOT NULL,
  `nic` varchar(20) DEFAULT NULL,
  `mobile` varchar(20) DEFAULT NULL,
  `address` varchar(255) DEFAULT NULL,
  `occupation` varchar(100) DEFAULT NULL,
  `monthly_income` decimal(15,2) DEFAULT NULL,
  `verification_status` enum('pending','verified','rejected') NOT NULL DEFAULT 'pending',
  `created_by` int(10) unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_guar_nic` (`tenant_id`,`nic`),
  CONSTRAINT `guarantors_ibfk_1` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `guarantors` WRITE;
/*!40000 ALTER TABLE `guarantors` DISABLE KEYS */;
/*!40000 ALTER TABLE `guarantors` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `journal_entries`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `journal_entries` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` int(10) unsigned NOT NULL,
  `branch_id` int(10) unsigned DEFAULT NULL,
  `journal_no` varchar(30) NOT NULL,
  `entry_date` date NOT NULL,
  `description` varchar(255) NOT NULL,
  `source_type` varchar(30) DEFAULT NULL,
  `source_id` int(10) unsigned DEFAULT NULL,
  `status` enum('posted','reversed') NOT NULL DEFAULT 'posted',
  `reversal_of` int(10) unsigned DEFAULT NULL,
  `created_by` int(10) unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_jno` (`tenant_id`,`journal_no`),
  KEY `idx_je_date` (`tenant_id`,`entry_date`),
  KEY `idx_je_src` (`source_type`,`source_id`),
  CONSTRAINT `journal_entries_ibfk_1` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `journal_entries` WRITE;
/*!40000 ALTER TABLE `journal_entries` DISABLE KEYS */;
/*!40000 ALTER TABLE `journal_entries` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `journal_lines`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `journal_lines` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` int(10) unsigned NOT NULL,
  `journal_id` int(10) unsigned NOT NULL,
  `account_id` int(10) unsigned NOT NULL,
  `debit` decimal(15,2) NOT NULL DEFAULT 0.00,
  `credit` decimal(15,2) NOT NULL DEFAULT 0.00,
  `memo` varchar(255) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_jl_acc` (`tenant_id`,`account_id`),
  KEY `journal_id` (`journal_id`),
  KEY `account_id` (`account_id`),
  CONSTRAINT `journal_lines_ibfk_1` FOREIGN KEY (`journal_id`) REFERENCES `journal_entries` (`id`),
  CONSTRAINT `journal_lines_ibfk_2` FOREIGN KEY (`account_id`) REFERENCES `chart_of_accounts` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `journal_lines` WRITE;
/*!40000 ALTER TABLE `journal_lines` DISABLE KEYS */;
/*!40000 ALTER TABLE `journal_lines` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `loan_applications`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `loan_applications` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` int(10) unsigned NOT NULL,
  `branch_id` int(10) unsigned NOT NULL,
  `customer_id` int(10) unsigned NOT NULL,
  `product_id` int(10) unsigned NOT NULL,
  `product_version_id` int(10) unsigned NOT NULL,
  `topup_loan_id` int(10) unsigned DEFAULT NULL,
  `application_no` varchar(30) NOT NULL,
  `requested_amount` decimal(15,2) NOT NULL,
  `requested_term` int(11) NOT NULL,
  `frequency` enum('daily','weekly','fortnightly','monthly') NOT NULL,
  `purpose` varchar(255) DEFAULT NULL,
  `monthly_income` decimal(15,2) DEFAULT NULL,
  `monthly_expenses` decimal(15,2) DEFAULT NULL,
  `assessment_notes` text DEFAULT NULL,
  `status` enum('draft','submitted','returned','info_requested','approved','rejected','cancelled','disbursed') NOT NULL DEFAULT 'draft',
  `approved_amount` decimal(15,2) DEFAULT NULL,
  `approved_term` int(11) DEFAULT NULL,
  `approved_frequency` enum('daily','weekly','fortnightly','monthly') DEFAULT NULL,
  `approved_rate` decimal(9,4) DEFAULT NULL,
  `approvals_done` int(11) NOT NULL DEFAULT 0,
  `assigned_to` int(10) unsigned DEFAULT NULL,
  `created_by` int(10) unsigned DEFAULT NULL,
  `submitted_at` datetime DEFAULT NULL,
  `decided_at` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_app_no` (`tenant_id`,`application_no`),
  KEY `idx_app_status` (`tenant_id`,`status`),
  KEY `customer_id` (`customer_id`),
  KEY `product_version_id` (`product_version_id`),
  CONSTRAINT `loan_applications_ibfk_1` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`),
  CONSTRAINT `loan_applications_ibfk_2` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`),
  CONSTRAINT `loan_applications_ibfk_3` FOREIGN KEY (`product_version_id`) REFERENCES `loan_product_versions` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `loan_applications` WRITE;
/*!40000 ALTER TABLE `loan_applications` DISABLE KEYS */;
/*!40000 ALTER TABLE `loan_applications` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `loan_approvals`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `loan_approvals` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` int(10) unsigned NOT NULL,
  `application_id` int(10) unsigned NOT NULL,
  `level` int(11) NOT NULL DEFAULT 0,
  `action` enum('submit','approve','reject','return','request_info','comment','verify','cancel','edit') NOT NULL,
  `user_id` int(10) unsigned NOT NULL,
  `amount` decimal(15,2) DEFAULT NULL,
  `term` int(11) DEFAULT NULL,
  `rate` decimal(9,4) DEFAULT NULL,
  `reason` text DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_appr` (`application_id`),
  KEY `tenant_id` (`tenant_id`),
  CONSTRAINT `loan_approvals_ibfk_1` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `loan_approvals` WRITE;
/*!40000 ALTER TABLE `loan_approvals` DISABLE KEYS */;
/*!40000 ALTER TABLE `loan_approvals` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `loan_guarantors`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `loan_guarantors` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` int(10) unsigned NOT NULL,
  `application_id` int(10) unsigned NOT NULL,
  `guarantor_id` int(10) unsigned NOT NULL,
  `relationship` varchar(50) DEFAULT NULL,
  `consent` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_lg` (`application_id`,`guarantor_id`),
  KEY `tenant_id` (`tenant_id`),
  KEY `guarantor_id` (`guarantor_id`),
  CONSTRAINT `loan_guarantors_ibfk_1` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`),
  CONSTRAINT `loan_guarantors_ibfk_2` FOREIGN KEY (`guarantor_id`) REFERENCES `guarantors` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `loan_guarantors` WRITE;
/*!40000 ALTER TABLE `loan_guarantors` DISABLE KEYS */;
/*!40000 ALTER TABLE `loan_guarantors` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `loan_product_versions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `loan_product_versions` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` int(10) unsigned NOT NULL,
  `product_id` int(10) unsigned NOT NULL,
  `version_no` int(11) NOT NULL,
  `effective_date` date NOT NULL,
  `expiry_date` date DEFAULT NULL,
  `min_amount` decimal(15,2) NOT NULL,
  `max_amount` decimal(15,2) NOT NULL,
  `default_amount` decimal(15,2) DEFAULT NULL,
  `min_term` int(11) NOT NULL,
  `max_term` int(11) NOT NULL,
  `frequencies` varchar(60) NOT NULL DEFAULT 'monthly',
  `interest_method` enum('flat','reducing','bullet') NOT NULL DEFAULT 'flat',
  `interest_rate` decimal(9,4) NOT NULL,
  `rate_period` enum('annual','monthly') NOT NULL DEFAULT 'annual',
  `processing_fee_type` enum('fixed','percent') NOT NULL DEFAULT 'percent',
  `processing_fee` decimal(15,4) NOT NULL DEFAULT 0.0000,
  `service_fee` decimal(15,2) NOT NULL DEFAULT 0.00,
  `documentation_fee` decimal(15,2) NOT NULL DEFAULT 0.00,
  `insurance_fee` decimal(15,2) NOT NULL DEFAULT 0.00,
  `fee_collection` enum('upfront','financed','separate') NOT NULL DEFAULT 'upfront',
  `penalty_type` enum('none','percent_month','fixed_day') NOT NULL DEFAULT 'percent_month',
  `penalty_rate` decimal(15,4) NOT NULL DEFAULT 0.0000,
  `grace_days` int(11) NOT NULL DEFAULT 0,
  `allow_partial` tinyint(1) NOT NULL DEFAULT 1,
  `allow_advance` tinyint(1) NOT NULL DEFAULT 1,
  `early_settlement_pct` decimal(9,4) NOT NULL DEFAULT 0.0000,
  `allow_reschedule` tinyint(1) NOT NULL DEFAULT 1,
  `allow_topup` tinyint(1) NOT NULL DEFAULT 1,
  `topup_min_paid_pct` decimal(5,2) NOT NULL DEFAULT 0.00,
  `topup_min_installments` int(11) NOT NULL DEFAULT 0,
  `savings_type` enum('none','fixed','percent') NOT NULL DEFAULT 'none',
  `savings_value` decimal(15,4) NOT NULL DEFAULT 0.0000,
  `balance_basis` enum('principal','total') NOT NULL DEFAULT 'principal',
  `rental_rounding` int(10) unsigned NOT NULL DEFAULT 0,
  `allocation_order` varchar(60) NOT NULL DEFAULT 'penalty,fee,interest,principal',
  `required_guarantors` int(11) NOT NULL DEFAULT 0,
  `required_documents` varchar(255) DEFAULT NULL,
  `approval_levels` int(11) NOT NULL DEFAULT 1,
  `min_age` int(11) DEFAULT NULL,
  `max_age` int(11) DEFAULT NULL,
  `first_due_rule` enum('one_period','fixed_day') NOT NULL DEFAULT 'one_period',
  `due_day` int(11) DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `created_by` int(10) unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_pv` (`product_id`,`version_no`),
  KEY `tenant_id` (`tenant_id`),
  CONSTRAINT `loan_product_versions_ibfk_1` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`),
  CONSTRAINT `loan_product_versions_ibfk_2` FOREIGN KEY (`product_id`) REFERENCES `loan_products` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `loan_product_versions` WRITE;
/*!40000 ALTER TABLE `loan_product_versions` DISABLE KEYS */;
/*!40000 ALTER TABLE `loan_product_versions` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `loan_products`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `loan_products` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` int(10) unsigned NOT NULL,
  `code` varchar(20) NOT NULL,
  `name` varchar(120) NOT NULL,
  `description` text DEFAULT NULL,
  `category` enum('personal','business','emergency','group','vehicle','gold','custom') NOT NULL DEFAULT 'personal',
  `customer_type` varchar(50) DEFAULT NULL,
  `branch_ids` varchar(255) DEFAULT NULL,
  `status` enum('draft','active','inactive') NOT NULL DEFAULT 'active',
  `is_custom` tinyint(1) NOT NULL DEFAULT 0,
  `current_version_id` int(10) unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_product` (`tenant_id`,`code`),
  CONSTRAINT `loan_products_ibfk_1` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `loan_products` WRITE;
/*!40000 ALTER TABLE `loan_products` DISABLE KEYS */;
/*!40000 ALTER TABLE `loan_products` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `loan_schedule_versions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `loan_schedule_versions` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` int(10) unsigned NOT NULL,
  `loan_id` int(10) unsigned NOT NULL,
  `version_no` int(11) NOT NULL,
  `reason` varchar(255) NOT NULL,
  `effective_date` date NOT NULL,
  `is_current` tinyint(1) NOT NULL DEFAULT 1,
  `approved_by` int(10) unsigned DEFAULT NULL,
  `created_by` int(10) unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_lsv` (`loan_id`,`version_no`),
  CONSTRAINT `loan_schedule_versions_ibfk_1` FOREIGN KEY (`loan_id`) REFERENCES `loans` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `loan_schedule_versions` WRITE;
/*!40000 ALTER TABLE `loan_schedule_versions` DISABLE KEYS */;
/*!40000 ALTER TABLE `loan_schedule_versions` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `loan_schedules`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `loan_schedules` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` int(10) unsigned NOT NULL,
  `loan_id` int(10) unsigned NOT NULL,
  `version_id` int(10) unsigned NOT NULL,
  `inst_no` int(11) NOT NULL,
  `due_date` date NOT NULL,
  `principal_due` decimal(15,2) NOT NULL DEFAULT 0.00,
  `interest_due` decimal(15,2) NOT NULL DEFAULT 0.00,
  `fee_due` decimal(15,2) NOT NULL DEFAULT 0.00,
  `penalty_due` decimal(15,2) NOT NULL DEFAULT 0.00,
  `principal_paid` decimal(15,2) NOT NULL DEFAULT 0.00,
  `interest_paid` decimal(15,2) NOT NULL DEFAULT 0.00,
  `fee_paid` decimal(15,2) NOT NULL DEFAULT 0.00,
  `penalty_paid` decimal(15,2) NOT NULL DEFAULT 0.00,
  `interest_waived` decimal(15,2) NOT NULL DEFAULT 0.00,
  `balance_after` decimal(15,2) NOT NULL DEFAULT 0.00,
  `penalty_assessed_to` date DEFAULT NULL,
  `status` enum('pending','partial','paid','waived') NOT NULL DEFAULT 'pending',
  `paid_on` date DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_ls_loan` (`loan_id`,`version_id`,`inst_no`),
  KEY `idx_ls_due` (`tenant_id`,`due_date`,`status`),
  KEY `version_id` (`version_id`),
  CONSTRAINT `loan_schedules_ibfk_1` FOREIGN KEY (`loan_id`) REFERENCES `loans` (`id`),
  CONSTRAINT `loan_schedules_ibfk_2` FOREIGN KEY (`version_id`) REFERENCES `loan_schedule_versions` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `loan_schedules` WRITE;
/*!40000 ALTER TABLE `loan_schedules` DISABLE KEYS */;
/*!40000 ALTER TABLE `loan_schedules` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `loan_transactions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `loan_transactions` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` int(10) unsigned NOT NULL,
  `branch_id` int(10) unsigned NOT NULL,
  `loan_id` int(10) unsigned NOT NULL,
  `txn_no` varchar(30) NOT NULL,
  `txn_type` enum('disbursement','repayment','settlement','reversal','waiver','writeoff','recovery') NOT NULL,
  `txn_date` date NOT NULL,
  `amount` decimal(15,2) NOT NULL,
  `principal` decimal(15,2) NOT NULL DEFAULT 0.00,
  `interest` decimal(15,2) NOT NULL DEFAULT 0.00,
  `fee` decimal(15,2) NOT NULL DEFAULT 0.00,
  `penalty` decimal(15,2) NOT NULL DEFAULT 0.00,
  `charge` decimal(15,2) NOT NULL DEFAULT 0.00,
  `method` varchar(30) DEFAULT NULL,
  `reference` varchar(100) DEFAULT NULL,
  `cash_account_id` int(10) unsigned DEFAULT NULL,
  `received_by` int(10) unsigned DEFAULT NULL,
  `idempotency_key` varchar(64) DEFAULT NULL,
  `source` enum('web','mobile','offline','system') NOT NULL DEFAULT 'web',
  `reversed_txn_id` int(10) unsigned DEFAULT NULL,
  `is_reversed` tinyint(1) NOT NULL DEFAULT 0,
  `journal_id` int(10) unsigned DEFAULT NULL,
  `balance_after` decimal(15,2) DEFAULT NULL,
  `notes` varchar(255) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `collection_batch_id` int(10) unsigned DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_txn_no` (`tenant_id`,`txn_no`),
  UNIQUE KEY `uq_idem` (`tenant_id`,`idempotency_key`),
  KEY `idx_txn_loan` (`loan_id`),
  KEY `idx_txn_date` (`tenant_id`,`txn_date`,`txn_type`),
  KEY `idx_txn_batch` (`collection_batch_id`),
  CONSTRAINT `loan_transactions_ibfk_1` FOREIGN KEY (`loan_id`) REFERENCES `loans` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `loan_transactions` WRITE;
/*!40000 ALTER TABLE `loan_transactions` DISABLE KEYS */;
/*!40000 ALTER TABLE `loan_transactions` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `loans`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `loans` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` int(10) unsigned NOT NULL,
  `branch_id` int(10) unsigned NOT NULL,
  `customer_id` int(10) unsigned NOT NULL,
  `application_id` int(10) unsigned NOT NULL,
  `topup_of_loan_id` int(10) unsigned DEFAULT NULL,
  `topup_payoff` decimal(15,2) DEFAULT NULL,
  `product_version_id` int(10) unsigned NOT NULL,
  `officer_id` int(10) unsigned DEFAULT NULL,
  `loan_no` varchar(30) NOT NULL,
  `principal` decimal(15,2) NOT NULL,
  `interest_method` enum('flat','reducing','bullet') NOT NULL,
  `interest_rate` decimal(9,4) NOT NULL,
  `rate_period` enum('annual','monthly') NOT NULL,
  `term` int(11) NOT NULL,
  `frequency` enum('daily','weekly','fortnightly','monthly') NOT NULL,
  `total_interest` decimal(15,2) NOT NULL,
  `total_fees` decimal(15,2) NOT NULL DEFAULT 0.00,
  `upfront_fees` decimal(15,2) NOT NULL DEFAULT 0.00,
  `savings_deduction` decimal(15,2) NOT NULL DEFAULT 0.00,
  `savings_account_id` int(10) unsigned DEFAULT NULL,
  `net_disbursed` decimal(15,2) NOT NULL,
  `total_payable` decimal(15,2) NOT NULL,
  `disbursed_on` date NOT NULL,
  `first_due_date` date NOT NULL,
  `maturity_date` date NOT NULL,
  `status` enum('active','settled','written_off','closed') NOT NULL DEFAULT 'active',
  `disbursement_method` varchar(30) NOT NULL,
  `disbursement_ref` varchar(100) DEFAULT NULL,
  `cash_account_id` int(10) unsigned NOT NULL,
  `days_overdue` int(11) NOT NULL DEFAULT 0,
  `arrears_amount` decimal(15,2) NOT NULL DEFAULT 0.00,
  `settled_on` date DEFAULT NULL,
  `calc_snapshot` mediumtext DEFAULT NULL,
  `disbursed_by` int(10) unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_loan_no` (`tenant_id`,`loan_no`),
  UNIQUE KEY `uq_loan_app` (`application_id`),
  KEY `idx_loan_status` (`tenant_id`,`status`),
  KEY `customer_id` (`customer_id`),
  CONSTRAINT `loans_ibfk_1` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`),
  CONSTRAINT `loans_ibfk_2` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`),
  CONSTRAINT `loans_ibfk_3` FOREIGN KEY (`application_id`) REFERENCES `loan_applications` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `loans` WRITE;
/*!40000 ALTER TABLE `loans` DISABLE KEYS */;
/*!40000 ALTER TABLE `loans` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `login_attempts`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `login_attempts` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `username` varchar(60) NOT NULL,
  `ip` varchar(45) NOT NULL,
  `success` tinyint(1) NOT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_login_ip` (`ip`,`created_at`),
  KEY `idx_login_user` (`username`,`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `login_attempts` WRITE;
/*!40000 ALTER TABLE `login_attempts` DISABLE KEYS */;
/*!40000 ALTER TABLE `login_attempts` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `number_sequences`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `number_sequences` (
  `tenant_id` int(10) unsigned NOT NULL,
  `seq_key` varchar(30) NOT NULL,
  `next_value` bigint(20) unsigned NOT NULL DEFAULT 1,
  PRIMARY KEY (`tenant_id`,`seq_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `number_sequences` WRITE;
/*!40000 ALTER TABLE `number_sequences` DISABLE KEYS */;
/*!40000 ALTER TABLE `number_sequences` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `password_resets`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `password_resets` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` int(10) unsigned NOT NULL,
  `token_hash` char(64) NOT NULL,
  `expires_at` datetime NOT NULL,
  `used` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `user_id` (`user_id`),
  CONSTRAINT `password_resets_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `password_resets` WRITE;
/*!40000 ALTER TABLE `password_resets` DISABLE KEYS */;
/*!40000 ALTER TABLE `password_resets` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `payment_allocations`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `payment_allocations` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` int(10) unsigned NOT NULL,
  `txn_id` int(10) unsigned NOT NULL,
  `schedule_id` int(10) unsigned NOT NULL,
  `principal` decimal(15,2) NOT NULL DEFAULT 0.00,
  `interest` decimal(15,2) NOT NULL DEFAULT 0.00,
  `fee` decimal(15,2) NOT NULL DEFAULT 0.00,
  `penalty` decimal(15,2) NOT NULL DEFAULT 0.00,
  PRIMARY KEY (`id`),
  KEY `idx_pa_txn` (`txn_id`),
  KEY `schedule_id` (`schedule_id`),
  CONSTRAINT `payment_allocations_ibfk_1` FOREIGN KEY (`txn_id`) REFERENCES `loan_transactions` (`id`),
  CONSTRAINT `payment_allocations_ibfk_2` FOREIGN KEY (`schedule_id`) REFERENCES `loan_schedules` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `payment_allocations` WRITE;
/*!40000 ALTER TABLE `payment_allocations` DISABLE KEYS */;
/*!40000 ALTER TABLE `payment_allocations` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `permissions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `permissions` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `pkey` varchar(80) NOT NULL,
  `module` varchar(50) NOT NULL,
  `description` varchar(200) NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `pkey` (`pkey`)
) ENGINE=InnoDB AUTO_INCREMENT=329 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `permissions` WRITE;
/*!40000 ALTER TABLE `permissions` DISABLE KEYS */;
INSERT INTO `permissions` VALUES
(1,'dashboard.view','dashboard','View dashboard'),
(2,'customers.view','customers','View customers'),
(3,'customers.create','customers','Register customers'),
(4,'customers.edit','customers','Edit customers'),
(5,'customers.documents','customers','Upload / view customer documents'),
(6,'customers.notes_restricted','customers','View restricted internal notes'),
(7,'guarantors.manage','customers','Manage guarantors & collateral'),
(8,'products.view','products','View loan products'),
(9,'products.manage','products','Create / version loan products'),
(10,'applications.view','applications','View loan applications'),
(11,'applications.create','applications','Create / submit applications'),
(12,'applications.approve','applications','Approve / reject applications'),
(13,'applications.custom','applications','Create loans with custom terms (no loan product)'),
(14,'loans.view','loans','View loans'),
(15,'loans.disburse','loans','Disburse loans'),
(16,'loans.reschedule','loans','Reschedule / restructure loans'),
(17,'loans.writeoff','loans','Write off loans'),
(18,'payments.create','collections','Record repayments'),
(19,'payments.reverse','collections','Request payment reversals'),
(20,'payments.approve_reversal','collections','Approve payment reversals'),
(21,'centers.view','centers','View centers & groups'),
(22,'centers.manage','centers','Create / edit centers, groups & members'),
(23,'centers.collect','centers','Center (group) collection'),
(24,'savings.view','savings','View savings accounts'),
(25,'savings.deposit','savings','Open savings accounts & take deposits'),
(26,'savings.withdraw','savings','Savings withdrawals & reversals'),
(27,'collections.field','collections','Field collection workspace'),
(28,'collections.routes','collections','Manage collection routes'),
(29,'collections.reconcile','collections','Cash reconciliation'),
(30,'recovery.view','recovery','View arrears & recovery'),
(31,'recovery.manage','recovery','Manage recovery cases & actions'),
(32,'accounting.view','accounting','View accounting'),
(33,'accounting.post','accounting','Post journals, expenses & transfers'),
(34,'accounting.close','accounting','Close accounting periods'),
(35,'reports.view','reports','View reports'),
(36,'reports.export','reports','Export reports (CSV)'),
(37,'branches.manage','admin','Manage branches'),
(38,'users.manage','admin','Manage users & roles'),
(39,'settings.manage','admin','Company settings'),
(40,'sms.manage','admin','SMS settings, templates & sending'),
(41,'audit.view','admin','View audit log');
/*!40000 ALTER TABLE `permissions` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `platform_settings`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `platform_settings` (
  `skey` varchar(80) NOT NULL,
  `svalue` text DEFAULT NULL,
  PRIMARY KEY (`skey`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `platform_settings` WRITE;
/*!40000 ALTER TABLE `platform_settings` DISABLE KEYS */;
INSERT INTO `platform_settings` VALUES
('app_version','1.9.1'),
('site_enabled','1'),
('site_home','0'),
('site_show_releases','0'),
('sms_allow_platform','1');
/*!40000 ALTER TABLE `platform_settings` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `recovery_actions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `recovery_actions` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` int(10) unsigned NOT NULL,
  `case_id` int(10) unsigned DEFAULT NULL,
  `loan_id` int(10) unsigned NOT NULL,
  `action_type` enum('call','visit','sms','letter','legal','other') NOT NULL,
  `outcome` varchar(255) DEFAULT NULL,
  `ptp_date` date DEFAULT NULL,
  `ptp_amount` decimal(15,2) DEFAULT NULL,
  `ptp_status` enum('none','pending','kept','broken') NOT NULL DEFAULT 'none',
  `next_followup` date DEFAULT NULL,
  `user_id` int(10) unsigned NOT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_ra_loan` (`loan_id`),
  KEY `tenant_id` (`tenant_id`),
  CONSTRAINT `recovery_actions_ibfk_1` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `recovery_actions` WRITE;
/*!40000 ALTER TABLE `recovery_actions` DISABLE KEYS */;
/*!40000 ALTER TABLE `recovery_actions` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `recovery_cases`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `recovery_cases` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` int(10) unsigned NOT NULL,
  `loan_id` int(10) unsigned NOT NULL,
  `assigned_to` int(10) unsigned DEFAULT NULL,
  `status` enum('open','dispute','hardship','escalated','legal','closed') NOT NULL DEFAULT 'open',
  `priority` enum('low','medium','high') NOT NULL DEFAULT 'medium',
  `next_followup` date DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `opened_by` int(10) unsigned DEFAULT NULL,
  `opened_at` datetime NOT NULL DEFAULT current_timestamp(),
  `closed_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `tenant_id` (`tenant_id`),
  KEY `loan_id` (`loan_id`),
  CONSTRAINT `recovery_cases_ibfk_1` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`),
  CONSTRAINT `recovery_cases_ibfk_2` FOREIGN KEY (`loan_id`) REFERENCES `loans` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `recovery_cases` WRITE;
/*!40000 ALTER TABLE `recovery_cases` DISABLE KEYS */;
/*!40000 ALTER TABLE `recovery_cases` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `reversal_requests`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `reversal_requests` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` int(10) unsigned NOT NULL,
  `txn_id` int(10) unsigned NOT NULL,
  `reason` varchar(255) NOT NULL,
  `status` enum('pending','approved','rejected') NOT NULL DEFAULT 'pending',
  `requested_by` int(10) unsigned NOT NULL,
  `decided_by` int(10) unsigned DEFAULT NULL,
  `decided_at` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `txn_id` (`txn_id`),
  CONSTRAINT `reversal_requests_ibfk_1` FOREIGN KEY (`txn_id`) REFERENCES `loan_transactions` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `reversal_requests` WRITE;
/*!40000 ALTER TABLE `reversal_requests` DISABLE KEYS */;
/*!40000 ALTER TABLE `reversal_requests` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `role_permissions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `role_permissions` (
  `role_id` int(10) unsigned NOT NULL,
  `permission_id` int(10) unsigned NOT NULL,
  PRIMARY KEY (`role_id`,`permission_id`),
  KEY `permission_id` (`permission_id`),
  CONSTRAINT `role_permissions_ibfk_1` FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`) ON DELETE CASCADE,
  CONSTRAINT `role_permissions_ibfk_2` FOREIGN KEY (`permission_id`) REFERENCES `permissions` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `role_permissions` WRITE;
/*!40000 ALTER TABLE `role_permissions` DISABLE KEYS */;
/*!40000 ALTER TABLE `role_permissions` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `roles`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `roles` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` int(10) unsigned NOT NULL,
  `name` varchar(80) NOT NULL,
  `slug` varchar(50) NOT NULL,
  `all_branches` tinyint(1) NOT NULL DEFAULT 0,
  `approval_limit` decimal(15,2) NOT NULL DEFAULT 0.00,
  `is_system` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_role` (`tenant_id`,`slug`),
  CONSTRAINT `roles_ibfk_1` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `roles` WRITE;
/*!40000 ALTER TABLE `roles` DISABLE KEYS */;
/*!40000 ALTER TABLE `roles` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `route_customers`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `route_customers` (
  `route_id` int(10) unsigned NOT NULL,
  `customer_id` int(10) unsigned NOT NULL,
  `sequence` int(11) NOT NULL DEFAULT 0,
  PRIMARY KEY (`route_id`,`customer_id`),
  KEY `customer_id` (`customer_id`),
  CONSTRAINT `route_customers_ibfk_1` FOREIGN KEY (`route_id`) REFERENCES `collection_routes` (`id`) ON DELETE CASCADE,
  CONSTRAINT `route_customers_ibfk_2` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `route_customers` WRITE;
/*!40000 ALTER TABLE `route_customers` DISABLE KEYS */;
/*!40000 ALTER TABLE `route_customers` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `savings_accounts`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `savings_accounts` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` int(10) unsigned NOT NULL,
  `branch_id` int(10) unsigned NOT NULL,
  `customer_id` int(10) unsigned NOT NULL,
  `account_no` varchar(30) NOT NULL,
  `status` enum('active','closed') NOT NULL DEFAULT 'active',
  `balance` decimal(15,2) NOT NULL DEFAULT 0.00,
  `opened_on` date NOT NULL,
  `closed_on` date DEFAULT NULL,
  `opened_via` varchar(20) NOT NULL DEFAULT 'manual',
  `created_by` int(10) unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_sav_no` (`tenant_id`,`account_no`),
  KEY `idx_sav_cust` (`tenant_id`,`customer_id`),
  KEY `customer_id` (`customer_id`),
  CONSTRAINT `savings_accounts_ibfk_1` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`),
  CONSTRAINT `savings_accounts_ibfk_2` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `savings_accounts` WRITE;
/*!40000 ALTER TABLE `savings_accounts` DISABLE KEYS */;
/*!40000 ALTER TABLE `savings_accounts` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `savings_transactions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `savings_transactions` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` int(10) unsigned NOT NULL,
  `branch_id` int(10) unsigned NOT NULL,
  `account_id` int(10) unsigned NOT NULL,
  `txn_no` varchar(30) NOT NULL,
  `txn_type` enum('deposit','withdrawal','loan_deduction','reversal') NOT NULL,
  `txn_date` date NOT NULL,
  `amount` decimal(15,2) NOT NULL,
  `balance_after` decimal(15,2) NOT NULL,
  `method` varchar(30) DEFAULT NULL,
  `reference` varchar(100) DEFAULT NULL,
  `cash_account_id` int(10) unsigned DEFAULT NULL,
  `loan_id` int(10) unsigned DEFAULT NULL,
  `journal_id` int(10) unsigned DEFAULT NULL,
  `received_by` int(10) unsigned DEFAULT NULL,
  `source` enum('web','mobile','offline','system') NOT NULL DEFAULT 'web',
  `idempotency_key` varchar(64) DEFAULT NULL,
  `is_reversed` tinyint(1) NOT NULL DEFAULT 0,
  `reversed_txn_id` int(10) unsigned DEFAULT NULL,
  `notes` varchar(255) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_svt_no` (`tenant_id`,`txn_no`),
  UNIQUE KEY `uq_svt_idem` (`tenant_id`,`idempotency_key`),
  KEY `idx_svt_acc` (`account_id`),
  KEY `idx_svt_date` (`tenant_id`,`txn_date`,`txn_type`),
  CONSTRAINT `savings_transactions_ibfk_1` FOREIGN KEY (`account_id`) REFERENCES `savings_accounts` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `savings_transactions` WRITE;
/*!40000 ALTER TABLE `savings_transactions` DISABLE KEYS */;
/*!40000 ALTER TABLE `savings_transactions` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `schema_migrations`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `schema_migrations` (
  `migration` varchar(150) NOT NULL,
  `applied_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`migration`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `schema_migrations` WRITE;
/*!40000 ALTER TABLE `schema_migrations` DISABLE KEYS */;
INSERT INTO `schema_migrations` VALUES
('001_centers_updates_email.php','2026-12-15 12:37:29'),
('002_sms_per_company.php','2026-12-15 12:37:29'),
('003_custom_loans.php','2026-12-15 12:37:29'),
('004_website.php','2026-12-15 12:37:29'),
('005_site_requests.php','2026-12-15 12:37:29'),
('006_cdn_manual.php','2026-12-15 12:37:29'),
('007_field_app.php','2026-12-15 12:37:29'),
('008_billing.php','2026-12-15 12:37:29'),
('009_topup_credit.php','2026-12-15 12:37:29'),
('010_update_emails_names.php','2026-12-15 12:37:29'),
('011_savings.php','2026-12-15 12:37:29'),
('012_schedule_balance.php','2026-12-15 12:37:29');
/*!40000 ALTER TABLE `schema_migrations` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `site_links`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `site_links` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `label_en` varchar(80) NOT NULL,
  `label_si` varchar(80) DEFAULT NULL,
  `label_ta` varchar(80) DEFAULT NULL,
  `url` varchar(255) NOT NULL,
  `place` enum('header','hero','footer') NOT NULL DEFAULT 'footer',
  `new_tab` tinyint(1) NOT NULL DEFAULT 1,
  `sort` int(11) NOT NULL DEFAULT 0,
  `active` tinyint(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `site_links` WRITE;
/*!40000 ALTER TABLE `site_links` DISABLE KEYS */;
/*!40000 ALTER TABLE `site_links` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `site_notices`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `site_notices` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `kind` enum('news','update','offer','important') NOT NULL DEFAULT 'news',
  `title_en` varchar(200) NOT NULL,
  `title_si` varchar(200) DEFAULT NULL,
  `title_ta` varchar(200) DEFAULT NULL,
  `body_en` text DEFAULT NULL,
  `body_si` text DEFAULT NULL,
  `body_ta` text DEFAULT NULL,
  `link_url` varchar(255) DEFAULT NULL,
  `show_bar` tinyint(1) NOT NULL DEFAULT 0,
  `start_date` date DEFAULT NULL,
  `end_date` date DEFAULT NULL,
  `active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `site_notices` WRITE;
/*!40000 ALTER TABLE `site_notices` DISABLE KEYS */;
/*!40000 ALTER TABLE `site_notices` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `site_requests`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `site_requests` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `company` varchar(150) NOT NULL,
  `contact_name` varchar(120) NOT NULL,
  `phone` varchar(30) NOT NULL,
  `email` varchar(150) DEFAULT NULL,
  `city` varchar(100) DEFAULT NULL,
  `branches` int(11) DEFAULT NULL,
  `message` text DEFAULT NULL,
  `lang` char(2) NOT NULL DEFAULT 'en',
  `ip` varchar(45) DEFAULT NULL,
  `status` enum('new','contacted','account_created','closed') NOT NULL DEFAULT 'new',
  `admin_note` varchar(500) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_site_req_status` (`status`,`created_at`),
  KEY `idx_site_req_ip` (`ip`,`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `site_requests` WRITE;
/*!40000 ALTER TABLE `site_requests` DISABLE KEYS */;
/*!40000 ALTER TABLE `site_requests` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `site_shots`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `site_shots` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `code` varchar(40) DEFAULT NULL,
  `file` varchar(120) NOT NULL COMMENT 'img/<name> = bundled with the site, up/<name> = uploaded (storage/site)',
  `kind` enum('desktop','phone') NOT NULL DEFAULT 'desktop',
  `caption_en` varchar(160) NOT NULL,
  `caption_si` varchar(160) DEFAULT NULL,
  `caption_ta` varchar(160) DEFAULT NULL,
  `in_gallery` tinyint(1) NOT NULL DEFAULT 1,
  `sort` int(11) NOT NULL DEFAULT 0,
  `active` tinyint(1) NOT NULL DEFAULT 1,
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_site_shot_code` (`code`)
) ENGINE=InnoDB AUTO_INCREMENT=22 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `site_shots` WRITE;
/*!40000 ALTER TABLE `site_shots` DISABLE KEYS */;
INSERT INTO `site_shots` VALUES
(1,'dashboard','img/dashboard.webp','desktop','Dashboard','උපකරණ පුවරුව','முகப்புப் பலகை',1,10,1,'2026-12-15 12:37:29'),
(2,'customer','img/customer.webp','desktop','Customer profile','පාරිභෝගික පැතිකඩ','வாடிக்கையாளர் விவரம்',1,20,1,'2026-12-15 12:37:29'),
(3,'custom-loan','img/custom-loan.webp','desktop','New loan with custom terms','විශේෂ කොන්දේසි සහිත නව ණය','சிறப்பு நிபந்தனைகளுடன் புதிய கடன்',1,30,1,'2026-12-15 12:37:29'),
(4,'application','img/application.webp','desktop','Application with checks','පරීක්ෂා සහිත අයදුම්පත','சோதனைகளுடன் விண்ணப்பம்',1,40,1,'2026-12-15 12:37:29'),
(5,'loan','img/loan.webp','desktop','Loan account and schedule','ණය ගිණුම සහ සැලැස්ම','கடன் கணக்கும் அட்டவணையும்',1,50,1,'2026-12-15 12:37:29'),
(6,'center','img/center.webp','desktop','Center with groups','කණ්ඩායම් සහිත මධ්‍යස්ථානය','குழுக்களுடன் மையம்',1,60,1,'2026-12-15 12:37:29'),
(7,'center-collect','img/center-collect.webp','desktop','Center collection','මධ්‍යස්ථාන එකතුව','மைய வசூல்',1,70,1,'2026-12-15 12:37:29'),
(8,'recovery','img/recovery.webp','desktop','Arrears and recovery','හිඟ සහ අයකර ගැනීම','நிலுவையும் மீட்பும்',1,80,1,'2026-12-15 12:37:29'),
(9,'accounting','img/accounting.webp','desktop','Profit and loss','ලාභ අලාභ','இலாப நட்டம்',1,90,1,'2026-12-15 12:37:29'),
(10,'reports','img/reports.webp','desktop','Portfolio at risk report','අවදානම් ණය කළඹ වාර්තාව','ஆபத்துக் கடன் தொகுப்பு அறிக்கை',1,100,1,'2026-12-15 12:37:29'),
(11,'sms','img/sms.webp','desktop','SMS log','SMS ලොගය','SMS பதிவு',1,110,1,'2026-12-15 12:37:29'),
(12,'sinhala','img/sinhala.webp','desktop','Sinhala dashboard','සිංහල උපකරණ පුවරුව','சிங்கள முகப்புப் பலகை',1,120,1,'2026-12-15 12:37:29'),
(13,'platform','img/platform.webp','desktop','Companies (platform admin)','සමාගම් (වේදිකා පරිපාලනය)','நிறுவனங்கள் (தள நிர்வாகம்)',1,130,0,'2026-12-15 12:37:29'),
(14,'updates','img/updates.webp','desktop','System updates','පද්ධති යාවත්කාලීන','அமைப்புப் புதுப்பிப்புகள்',1,140,0,'2026-12-15 12:37:29'),
(15,'demo-data','img/demo-data.webp','desktop','Demo data','Demo දත්ත','Demo தரவு',1,150,0,'2026-12-15 12:37:29'),
(16,'setup-wizard','img/setup-wizard.webp','desktop','Setup wizard','ස්ථාපන විශාරදයා','நிறுவல் வழிகாட்டி',1,160,0,'2026-12-15 12:37:29'),
(17,'m-field','img/m-field.webp','phone','Field app: today\'s customers','ක්ෂේත්‍ර යෙදුම: අද පාරිභෝගිකයින්','களப் பயன்பாடு: இன்றைய வாடிக்கையாளர்கள்',1,170,1,'2026-12-15 12:37:29'),
(18,'m-field-center','img/m-field-center.webp','phone','Field app: choose a center','ක්ෂේත්‍ර යෙදුම: මධ්‍යස්ථානය තෝරන්න','களப் பயன்பாடு: மையத்தைத் தேர்ந்தெடுங்கள்',0,180,1,'2026-12-15 12:37:29'),
(19,'m-center-modal','img/m-center-modal.webp','phone','Center collection on the phone','දුරකථනයෙන් මධ්‍යස්ථාන එකතුව','கைபேசியில் மைய வசூல்',1,190,1,'2026-12-15 12:37:29'),
(20,'m-dashboard','img/m-dashboard.webp','phone','Dashboard on the phone','දුරකථනයේ උපකරණ පුවරුව','கைபேசியில் முகப்புப் பலகை',1,200,1,'2026-12-15 12:37:29'),
(21,'m-customers','img/m-customers.webp','phone','Customers on the phone','දුරකථනයේ පාරිභෝගිකයින්','கைபேசியில் வாடிக்கையாளர்கள்',1,210,1,'2026-12-15 12:37:29');
/*!40000 ALTER TABLE `site_shots` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `sms_logs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `sms_logs` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` int(10) unsigned DEFAULT NULL,
  `customer_id` int(10) unsigned DEFAULT NULL,
  `loan_id` int(10) unsigned DEFAULT NULL,
  `event_key` varchar(40) DEFAULT NULL,
  `mobile` varchar(20) NOT NULL,
  `message` text NOT NULL,
  `transaction_id` bigint(20) unsigned DEFAULT NULL,
  `campaign_id` varchar(40) DEFAULT NULL,
  `status` enum('queued','sent','failed','skipped') NOT NULL DEFAULT 'queued',
  `campaign_status` varchar(40) DEFAULT NULL,
  `provider_response` text DEFAULT NULL,
  `attempts` int(11) NOT NULL DEFAULT 0,
  `created_by` int(10) unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `sent_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_sms_tenant` (`tenant_id`,`created_at`),
  KEY `idx_sms_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `sms_logs` WRITE;
/*!40000 ALTER TABLE `sms_logs` DISABLE KEYS */;
/*!40000 ALTER TABLE `sms_logs` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `sms_templates`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `sms_templates` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` int(10) unsigned NOT NULL,
  `event_key` varchar(40) NOT NULL,
  `language` enum('en','si','ta') NOT NULL,
  `body` text NOT NULL,
  `active` tinyint(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_tpl` (`tenant_id`,`event_key`,`language`),
  CONSTRAINT `sms_templates_ibfk_1` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `sms_templates` WRITE;
/*!40000 ALTER TABLE `sms_templates` DISABLE KEYS */;
/*!40000 ALTER TABLE `sms_templates` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `subscription_invoices`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `subscription_invoices` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` int(10) unsigned NOT NULL,
  `invoice_no` varchar(30) NOT NULL,
  `plan_id` int(10) unsigned DEFAULT NULL,
  `period_start` date NOT NULL,
  `period_end` date NOT NULL,
  `amount` decimal(15,2) NOT NULL,
  `kind` varchar(20) NOT NULL DEFAULT 'subscription',
  `description` varchar(255) DEFAULT NULL,
  `line_items` text DEFAULT NULL,
  `emailed_at` datetime DEFAULT NULL,
  `status` enum('unpaid','paid','void') NOT NULL DEFAULT 'unpaid',
  `due_date` date DEFAULT NULL,
  `paid_at` datetime DEFAULT NULL,
  `payment_ref` varchar(100) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `invoice_no` (`invoice_no`),
  KEY `tenant_id` (`tenant_id`),
  CONSTRAINT `subscription_invoices_ibfk_1` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `subscription_invoices` WRITE;
/*!40000 ALTER TABLE `subscription_invoices` DISABLE KEYS */;
/*!40000 ALTER TABLE `subscription_invoices` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `subscription_plans`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `subscription_plans` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(100) NOT NULL,
  `billing_cycle` enum('monthly','quarterly','annual','custom') NOT NULL DEFAULT 'monthly',
  `cycle_months` int(11) NOT NULL DEFAULT 1,
  `price` decimal(15,2) NOT NULL DEFAULT 0.00,
  `max_users` int(11) NOT NULL DEFAULT 5,
  `max_branches` int(11) NOT NULL DEFAULT 1,
  `max_storage_mb` int(11) NOT NULL DEFAULT 500,
  `trial_days` int(11) NOT NULL DEFAULT 14,
  `setup_fee` decimal(15,2) NOT NULL DEFAULT 0.00,
  `included_branches` int(11) NOT NULL DEFAULT 1,
  `branch_setup_fee` decimal(15,2) NOT NULL DEFAULT 0.00,
  `branch_monthly_fee` decimal(15,2) NOT NULL DEFAULT 0.00,
  `features` text DEFAULT NULL,
  `status` enum('active','inactive') NOT NULL DEFAULT 'active',
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `subscription_plans` WRITE;
/*!40000 ALTER TABLE `subscription_plans` DISABLE KEYS */;
INSERT INTO `subscription_plans` VALUES
(1,'FINCORE Standard','monthly',1,1500.00,0,0,5120,14,25000.00,1,10000.00,1500.00,'Every feature, the FINCORE Field app, setup, training, updates and support','active','2026-12-15 12:37:29');
/*!40000 ALTER TABLE `subscription_plans` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `support_access`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `support_access` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` int(10) unsigned NOT NULL,
  `super_user_id` int(10) unsigned NOT NULL,
  `reason` varchar(255) NOT NULL,
  `status` enum('requested','approved','rejected','expired') NOT NULL DEFAULT 'requested',
  `approved_by` int(10) unsigned DEFAULT NULL,
  `expires_at` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `tenant_id` (`tenant_id`),
  CONSTRAINT `support_access_ibfk_1` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `support_access` WRITE;
/*!40000 ALTER TABLE `support_access` DISABLE KEYS */;
/*!40000 ALTER TABLE `support_access` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `support_requests`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `support_requests` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` int(10) unsigned NOT NULL,
  `user_id` int(10) unsigned NOT NULL,
  `subject` varchar(200) NOT NULL,
  `message` text NOT NULL,
  `status` enum('open','answered','closed') NOT NULL DEFAULT 'open',
  `reply` text DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `tenant_id` (`tenant_id`),
  CONSTRAINT `support_requests_ibfk_1` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `support_requests` WRITE;
/*!40000 ALTER TABLE `support_requests` DISABLE KEYS */;
/*!40000 ALTER TABLE `support_requests` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `system_updates`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `system_updates` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `version` varchar(20) NOT NULL,
  `from_version` varchar(20) DEFAULT NULL,
  `title` varchar(200) NOT NULL,
  `notes` text DEFAULT NULL,
  `file_name` varchar(200) DEFAULT NULL,
  `sha256` char(64) DEFAULT NULL,
  `files_count` int(11) NOT NULL DEFAULT 0,
  `status` enum('uploaded','applied','failed','rolled_back','release_note') NOT NULL DEFAULT 'uploaded',
  `backup_path` varchar(255) DEFAULT NULL,
  `log` text DEFAULT NULL,
  `notify_users` tinyint(1) NOT NULL DEFAULT 1,
  `emailed_at` datetime DEFAULT NULL,
  `emailed_count` int(11) NOT NULL DEFAULT 0,
  `uploaded_by` int(10) unsigned DEFAULT NULL,
  `applied_by` int(10) unsigned DEFAULT NULL,
  `applied_at` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_upd_version` (`version`)
) ENGINE=InnoDB AUTO_INCREMENT=13 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `system_updates` WRITE;
/*!40000 ALTER TABLE `system_updates` DISABLE KEYS */;
INSERT INTO `system_updates` VALUES
(1,'1.1.0','1.0.0','Centers, group collection, updates & email','- Centers (kendras) with customer groups: register members into a center and group.\n- Center collection: load a whole center and post every member\'s installment in one go (cashier screen).\n- Field app: pick a center and collect the whole center at the meeting, even offline.\n- Center collection sheets (printable) and a center portfolio report.\n- Email (SMTP) settings: password reset links and notices are now emailed.\n- System updates are installed by uploading a ZIP package; release notes appear here.',NULL,NULL,0,'release_note',NULL,NULL,1,NULL,0,NULL,NULL,'2026-12-15 12:37:29','2026-12-15 12:37:29'),
(2,'1.2.0','1.1.0','Own SMS account per company, richer demo data','- Every company can use its own Dialog eSMS account (username, password, sender mask) with sending status and monthly counts.\n- The platform admin can set a company\'s SMS account from the company page and can require every company to use its own account.\n- Three demo companies with customers, centers, groups, loans, payments, recovery cases and SMS history; demo data can be created, refreshed or removed from Platform -> Demo data.',NULL,NULL,0,'release_note',NULL,NULL,1,NULL,0,NULL,NULL,'2026-12-15 12:37:29','2026-12-15 12:37:29'),
(3,'1.3.0','1.2.0','Custom loans without a product, better mobile layout','- New loan application: choose \"Custom loan - enter terms\" to set the interest method, rate, fees and penalty for one customer without creating a loan product. Custom loans go through the normal approval and disbursement.\n- New permission \"Create loans with custom terms\" (company admin, branch manager and loan officer by default).\n- Filter bars, page headers, buttons and tables fit better on phones and tablets.',NULL,NULL,0,'release_note',NULL,NULL,1,NULL,0,NULL,NULL,'2026-12-15 12:37:29','2026-12-15 12:37:29'),
(4,'1.4.0','1.3.0','Product website inside FINCORE','- New public website at /site in English, Sinhala and Tamil, with feature details, screenshots, loan options, reports and FAQ.\n- Platform admin > Website: turn the site on or off, show it as the home page, add links and contact details, publish notices and replace screenshots.\n- The website shows the latest release notes and links straight to the FINCORE login.',NULL,NULL,0,'release_note',NULL,NULL,1,NULL,0,NULL,NULL,'2026-12-15 12:37:29','2026-12-15 12:37:29'),
(5,'1.4.1','1.4.0','Website: account requests instead of install steps','- The website now speaks to customers who rent FINCORE: a Get started section and an account request form replace the install instructions and demo logins.\n- New requests are listed under Platform admin > Website > Requests (and emailed to the website email if SMTP is set up). Turn a request into a company with one click.\n- Admin-only screenshots and release notes are no longer shown on the website by default.',NULL,NULL,0,'release_note',NULL,NULL,1,NULL,0,NULL,NULL,'2026-12-15 12:37:29','2026-12-15 12:37:29'),
(6,'1.5.0','1.4.1','User manual and Cloudflare R2 / CDN','- New Help menu: a user manual inside FINCORE in English, Sinhala and Tamil, with step-by-step instructions and screenshots for every part of the system and every report. The ? button on each page opens the matching chapter.\n- Platform admin > Cloudflare CDN & R2: serve styles, icons, website pictures and manual screenshots from Cloudflare, keep uploaded documents in a private R2 bucket, move existing files to R2 and back, and clear the Cloudflare cache.',NULL,NULL,0,'release_note',NULL,NULL,1,NULL,0,NULL,NULL,'2026-12-15 12:37:29','2026-12-15 12:37:29'),
(7,'1.6.0','1.5.0','FINCORE Field mobile app, customer GPS and subdomains','- New FINCORE Field app for officers\' phones: install it from the browser, sign in once and keep working without internet (sign-in, customer search, collections, center collection, new customer registration with photo and GPS). Everything syncs automatically when the phone is back online.\n- Customer locations: pin a customer\'s home on the phone, see customers on a map, sort by distance and get directions.\n- Platform admin > Domains: run the website, the system and the mobile app on their own subdomains.\n- Website: cleaner, smaller fonts.',NULL,NULL,0,'release_note',NULL,NULL,1,NULL,0,NULL,NULL,'2026-12-15 12:37:29','2026-12-15 12:37:29'),
(8,'1.7.0','1.6.2','Company billing: setup, monthly and branch fees','- Plans carry a setup fee, monthly fee, included branches and a fee for each extra branch.\n- New companies get a setup invoice by email with their login details and bank details; monthly invoices are created and emailed automatically from one month after setup.\n- A one-time fee is invoiced when a company adds a branch beyond its plan.',NULL,NULL,0,'release_note',NULL,NULL,1,NULL,0,NULL,NULL,'2026-12-15 12:37:29','2026-12-15 12:37:29'),
(9,'1.8.0','1.7.0','Top-up loans and customer credit score','- Top up a running loan: the new loan settles the old loan and only the balance is paid to the customer.\n- Loan products set who can get a top-up (instalments paid, % repaid, no arrears).\n- Customer credit score (0-100) with grade and risk band on the customer and application pages.\n- New reports: Customer credit score, Credit risk by band, High-risk watch list and Top-up loans.',NULL,NULL,0,'release_note',NULL,NULL,1,NULL,0,NULL,NULL,'2026-12-15 12:37:29','2026-12-15 12:37:29'),
(10,'1.8.1','1.8.0','Name with initials and update emails','- **Name with initials** and **preferred name** are filled in for you from the customer\'s full name (you can still change them).\n- **Update emails**: every company admin now gets a clear email when FINCORE is updated, in their own language, listing what is new and what they need to do.',NULL,NULL,0,'release_note',NULL,NULL,1,NULL,0,NULL,NULL,'2026-12-15 12:37:29','2026-12-15 12:37:29'),
(11,'1.9.0','1.8.1','Customer savings accounts','- Savings accounts for customers (turned on for each company by FINCORE support).\n- Optional: open a savings account automatically when a customer is registered. Account numbers follow the company\'s own prefix and are unique in the company.\n- Loan products and custom loans can hold back a compulsory savings amount (fixed or % of the loan). It is deducted from the amount paid out and credited to the customer\'s savings account; the loan amount, interest and instalments do not change.\n- Savings deposits and withdrawals with printed receipts in the system, and savings deposits with Bluetooth receipts in the FINCORE Field app (works offline).\n- New reports: Savings balances and Savings transactions.',NULL,NULL,0,'release_note',NULL,NULL,1,NULL,0,NULL,NULL,'2026-12-15 12:37:29','2026-12-15 12:37:29'),
(12,'1.9.1','1.9.0','Schedule balance and rental rounding','- Loan products and custom loans have a new setting for the schedule Balance column: total payable remaining (starts at the total payable and falls by each rental) or principal outstanding. New products use total payable.\n- Rentals can be rounded up to Rs. 1, 5, 10, 50 or 100; the last instalment takes the difference.\n- Flat-rate rentals are now the same amount every instalment; only the last one absorbs the cents.\n- Fees deducted upfront and compulsory savings still reduce only the amount paid out.',NULL,NULL,0,'release_note',NULL,NULL,1,NULL,0,NULL,NULL,'2026-12-15 12:37:29','2026-12-15 12:37:29');
/*!40000 ALTER TABLE `system_updates` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `tenant_settings`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `tenant_settings` (
  `tenant_id` int(10) unsigned NOT NULL,
  `skey` varchar(80) NOT NULL,
  `svalue` text DEFAULT NULL,
  PRIMARY KEY (`tenant_id`,`skey`),
  CONSTRAINT `tenant_settings_ibfk_1` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `tenant_settings` WRITE;
/*!40000 ALTER TABLE `tenant_settings` DISABLE KEYS */;
/*!40000 ALTER TABLE `tenant_settings` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `tenants`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `tenants` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `code` varchar(20) NOT NULL,
  `name` varchar(150) NOT NULL,
  `legal_name` varchar(200) DEFAULT NULL,
  `registration_no` varchar(60) DEFAULT NULL,
  `address` varchar(255) DEFAULT NULL,
  `phone` varchar(30) DEFAULT NULL,
  `email` varchar(150) DEFAULT NULL,
  `status` enum('trial','active','payment_pending','suspended','expired','closed') NOT NULL DEFAULT 'trial',
  `plan_id` int(10) unsigned DEFAULT NULL,
  `subscription_start` date DEFAULT NULL,
  `subscription_end` date DEFAULT NULL,
  `grace_days` int(11) NOT NULL DEFAULT 7,
  `default_language` enum('en','si','ta') NOT NULL DEFAULT 'en',
  `verified` tinyint(1) NOT NULL DEFAULT 0,
  `auto_billing` tinyint(1) NOT NULL DEFAULT 0,
  `next_invoice_date` date DEFAULT NULL,
  `billed_branches` int(11) NOT NULL DEFAULT 1,
  `savings_enabled` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `code` (`code`),
  KEY `plan_id` (`plan_id`),
  CONSTRAINT `tenants_ibfk_1` FOREIGN KEY (`plan_id`) REFERENCES `subscription_plans` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `tenants` WRITE;
/*!40000 ALTER TABLE `tenants` DISABLE KEYS */;
/*!40000 ALTER TABLE `tenants` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `user_branches`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `user_branches` (
  `user_id` int(10) unsigned NOT NULL,
  `branch_id` int(10) unsigned NOT NULL,
  PRIMARY KEY (`user_id`,`branch_id`),
  KEY `branch_id` (`branch_id`),
  CONSTRAINT `user_branches_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `user_branches_ibfk_2` FOREIGN KEY (`branch_id`) REFERENCES `branches` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `user_branches` WRITE;
/*!40000 ALTER TABLE `user_branches` DISABLE KEYS */;
/*!40000 ALTER TABLE `user_branches` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `user_permissions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `user_permissions` (
  `user_id` int(10) unsigned NOT NULL,
  `permission_id` int(10) unsigned NOT NULL,
  `allow` tinyint(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`user_id`,`permission_id`),
  KEY `permission_id` (`permission_id`),
  CONSTRAINT `user_permissions_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `user_permissions_ibfk_2` FOREIGN KEY (`permission_id`) REFERENCES `permissions` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `user_permissions` WRITE;
/*!40000 ALTER TABLE `user_permissions` DISABLE KEYS */;
/*!40000 ALTER TABLE `user_permissions` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `users`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `users` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` int(10) unsigned DEFAULT NULL,
  `role_id` int(10) unsigned DEFAULT NULL,
  `username` varchar(60) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `full_name` varchar(150) NOT NULL,
  `email` varchar(150) DEFAULT NULL,
  `phone` varchar(30) DEFAULT NULL,
  `language` enum('en','si','ta') NOT NULL DEFAULT 'en',
  `is_super` tinyint(1) NOT NULL DEFAULT 0,
  `status` enum('active','inactive','locked') NOT NULL DEFAULT 'active',
  `employment_status` varchar(40) DEFAULT NULL,
  `reports_to` int(10) unsigned DEFAULT NULL,
  `failed_attempts` int(11) NOT NULL DEFAULT 0,
  `locked_until` datetime DEFAULT NULL,
  `totp_secret` varchar(64) DEFAULT NULL,
  `totp_enabled` tinyint(1) NOT NULL DEFAULT 0,
  `must_change_password` tinyint(1) NOT NULL DEFAULT 0,
  `last_login_at` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `last_seen_version` varchar(20) DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `username` (`username`),
  KEY `tenant_id` (`tenant_id`),
  KEY `role_id` (`role_id`),
  CONSTRAINT `users_ibfk_1` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`),
  CONSTRAINT `users_ibfk_2` FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `users` WRITE;
/*!40000 ALTER TABLE `users` DISABLE KEYS */;
INSERT INTO `users` VALUES
(1,NULL,NULL,'superadmin','$2y$10$PsZaNntW51HN5ZhgS9CusOwAtlPFdSAEDNc6dR8a0VFYDdeEd./Aq','Platform Administrator',NULL,NULL,'en',1,'active',NULL,NULL,0,NULL,NULL,0,1,NULL,'2026-12-15 12:37:29',NULL);
/*!40000 ALTER TABLE `users` ENABLE KEYS */;
UNLOCK TABLES;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

