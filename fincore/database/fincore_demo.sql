-- FINCORE 1.1.0 database (demo) - import with phpMyAdmin (Import tab) or: mysql -u USER -p DBNAME < fincore_demo.sql
-- Then copy config/config.local.example.php to config/config.local.php and enter the database details.
-- Login: superadmin / Admin@12345 (you must change it at first login). Demo users: demo.admin, demo.cashier, demo.collector, demo.recovery ... password Demo@1234. Demo dates are from 2026-12-10.
/*M!999999\- enable the sandbox mode */ 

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
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE IF NOT EXISTS `accounting_periods` (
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
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE IF NOT EXISTS `announcements` (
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
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE IF NOT EXISTS `audit_logs` (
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
) ENGINE=InnoDB AUTO_INCREMENT=54 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `audit_logs` WRITE;
/*!40000 ALTER TABLE `audit_logs` DISABLE KEYS */;
INSERT INTO `audit_logs` VALUES
(1,1,NULL,NULL,'tenant_created','tenant',1,NULL,'{\"name\":\"Demo Micro Credit (Pvt) Ltd\",\"code\":\"DEMO\",\"admin\":\"demo.admin\"}','cli','cli','2026-12-10 11:16:18'),
(2,NULL,NULL,NULL,'loan_disbursed','loan',1,NULL,'{\"loan_no\":\"LN-000001\",\"principal\":\"100000.00\",\"net\":\"97500.00\",\"txn\":\"DSB-000001\"}','cli','cli','2026-12-10 11:16:19'),
(3,NULL,NULL,NULL,'payment_recorded','loan_txn',2,NULL,'{\"loan\":\"LN-000001\",\"receipt\":\"RCP-000001\",\"amount\":\"10333.33\",\"alloc\":{\"principal\":\"8333.33\",\"interest\":\"2000.00\",\"fee\":\"0.00\",\"penalty\":\"0.00\"},\"source\":\"web\"}','cli','cli','2026-12-10 11:16:19'),
(4,NULL,NULL,NULL,'payment_recorded','loan_txn',3,NULL,'{\"loan\":\"LN-000001\",\"receipt\":\"RCP-000002\",\"amount\":\"10333.33\",\"alloc\":{\"principal\":\"8333.33\",\"interest\":\"2000.00\",\"fee\":\"0.00\",\"penalty\":\"0.00\"},\"source\":\"web\"}','cli','cli','2026-12-10 11:16:19'),
(5,NULL,NULL,NULL,'payment_recorded','loan_txn',4,NULL,'{\"loan\":\"LN-000001\",\"receipt\":\"RCP-000003\",\"amount\":\"10333.33\",\"alloc\":{\"principal\":\"8333.33\",\"interest\":\"2000.00\",\"fee\":\"0.00\",\"penalty\":\"0.00\"},\"source\":\"web\"}','cli','cli','2026-12-10 11:16:19'),
(6,NULL,NULL,NULL,'payment_recorded','loan_txn',5,NULL,'{\"loan\":\"LN-000001\",\"receipt\":\"RCP-000004\",\"amount\":\"10333.33\",\"alloc\":{\"principal\":\"8333.33\",\"interest\":\"2000.00\",\"fee\":\"0.00\",\"penalty\":\"0.00\"},\"source\":\"web\"}','cli','cli','2026-12-10 11:16:19'),
(7,NULL,NULL,NULL,'payment_recorded','loan_txn',6,NULL,'{\"loan\":\"LN-000001\",\"receipt\":\"RCP-000005\",\"amount\":\"10333.33\",\"alloc\":{\"principal\":\"8333.33\",\"interest\":\"2000.00\",\"fee\":\"0.00\",\"penalty\":\"0.00\"},\"source\":\"web\"}','cli','cli','2026-12-10 11:16:19'),
(8,NULL,NULL,NULL,'loan_disbursed','loan',2,NULL,'{\"loan_no\":\"LN-000002\",\"principal\":\"50000.00\",\"net\":\"48500.00\",\"txn\":\"DSB-000002\"}','cli','cli','2026-12-10 11:16:19'),
(9,NULL,NULL,NULL,'payment_recorded','loan_txn',8,NULL,'{\"loan\":\"LN-000002\",\"receipt\":\"RCP-000006\",\"amount\":\"9333.33\",\"alloc\":{\"principal\":\"8333.33\",\"interest\":\"1000.00\",\"fee\":\"0.00\",\"penalty\":\"0.00\"},\"source\":\"web\"}','cli','cli','2026-12-10 11:16:19'),
(10,NULL,NULL,NULL,'payment_recorded','loan_txn',9,NULL,'{\"loan\":\"LN-000002\",\"receipt\":\"RCP-000007\",\"amount\":\"9333.33\",\"alloc\":{\"principal\":\"8333.33\",\"interest\":\"1000.00\",\"fee\":\"0.00\",\"penalty\":\"0.00\"},\"source\":\"web\"}','cli','cli','2026-12-10 11:16:19'),
(11,NULL,NULL,NULL,'loan_disbursed','loan',3,NULL,'{\"loan_no\":\"LN-000003\",\"principal\":\"500000.00\",\"net\":\"500000.00\",\"txn\":\"DSB-000003\"}','cli','cli','2026-12-10 11:16:19'),
(12,NULL,NULL,NULL,'payment_recorded','loan_txn',11,NULL,'{\"loan\":\"LN-000003\",\"receipt\":\"RCP-000008\",\"amount\":\"27249.78\",\"alloc\":{\"principal\":\"16103.95\",\"interest\":\"10833.33\",\"fee\":\"312.50\",\"penalty\":\"0.00\"},\"source\":\"web\"}','cli','cli','2026-12-10 11:16:19'),
(13,NULL,NULL,NULL,'payment_recorded','loan_txn',12,NULL,'{\"loan\":\"LN-000003\",\"receipt\":\"RCP-000009\",\"amount\":\"27249.78\",\"alloc\":{\"principal\":\"16452.87\",\"interest\":\"10484.41\",\"fee\":\"312.50\",\"penalty\":\"0.00\"},\"source\":\"web\"}','cli','cli','2026-12-10 11:16:19'),
(14,NULL,NULL,NULL,'payment_recorded','loan_txn',13,NULL,'{\"loan\":\"LN-000003\",\"receipt\":\"RCP-000010\",\"amount\":\"27249.78\",\"alloc\":{\"principal\":\"16809.34\",\"interest\":\"10127.94\",\"fee\":\"312.50\",\"penalty\":\"0.00\"},\"source\":\"web\"}','cli','cli','2026-12-10 11:16:19'),
(15,NULL,NULL,NULL,'loan_disbursed','loan',4,NULL,'{\"loan_no\":\"LN-000004\",\"principal\":\"150000.00\",\"net\":\"146500.00\",\"txn\":\"DSB-000004\"}','cli','cli','2026-12-10 11:16:19'),
(16,NULL,NULL,NULL,'payment_recorded','loan_txn',15,NULL,'{\"loan\":\"LN-000004\",\"receipt\":\"RCP-000011\",\"amount\":\"15500.00\",\"alloc\":{\"principal\":\"12500.00\",\"interest\":\"3000.00\",\"fee\":\"0.00\",\"penalty\":\"0.00\"},\"source\":\"web\"}','cli','cli','2026-12-10 11:16:19'),
(17,NULL,NULL,NULL,'payment_recorded','loan_txn',16,NULL,'{\"loan\":\"LN-000004\",\"receipt\":\"RCP-000012\",\"amount\":\"15500.00\",\"alloc\":{\"principal\":\"12500.00\",\"interest\":\"3000.00\",\"fee\":\"0.00\",\"penalty\":\"0.00\"},\"source\":\"web\"}','cli','cli','2026-12-10 11:16:19'),
(18,NULL,NULL,NULL,'payment_recorded','loan_txn',17,NULL,'{\"loan\":\"LN-000004\",\"receipt\":\"RCP-000013\",\"amount\":\"15500.00\",\"alloc\":{\"principal\":\"12500.00\",\"interest\":\"3000.00\",\"fee\":\"0.00\",\"penalty\":\"0.00\"},\"source\":\"web\"}','cli','cli','2026-12-10 11:16:19'),
(19,NULL,NULL,NULL,'loan_disbursed','loan',5,NULL,'{\"loan_no\":\"LN-000005\",\"principal\":\"30000.00\",\"net\":\"29500.00\",\"txn\":\"DSB-000005\"}','cli','cli','2026-12-10 11:16:19'),
(20,NULL,NULL,NULL,'payment_recorded','loan_txn',19,NULL,'{\"loan\":\"LN-000005\",\"receipt\":\"RCP-000014\",\"amount\":\"529.58\",\"alloc\":{\"principal\":\"500.00\",\"interest\":\"29.58\",\"fee\":\"0.00\",\"penalty\":\"0.00\"},\"source\":\"web\"}','cli','cli','2026-12-10 11:16:19'),
(21,NULL,NULL,NULL,'payment_recorded','loan_txn',20,NULL,'{\"loan\":\"LN-000005\",\"receipt\":\"RCP-000015\",\"amount\":\"529.58\",\"alloc\":{\"principal\":\"500.00\",\"interest\":\"29.58\",\"fee\":\"0.00\",\"penalty\":\"0.00\"},\"source\":\"web\"}','cli','cli','2026-12-10 11:16:19'),
(22,NULL,NULL,NULL,'payment_recorded','loan_txn',21,NULL,'{\"loan\":\"LN-000005\",\"receipt\":\"RCP-000016\",\"amount\":\"529.58\",\"alloc\":{\"principal\":\"500.00\",\"interest\":\"29.58\",\"fee\":\"0.00\",\"penalty\":\"0.00\"},\"source\":\"web\"}','cli','cli','2026-12-10 11:16:19'),
(23,NULL,NULL,NULL,'payment_recorded','loan_txn',22,NULL,'{\"loan\":\"LN-000005\",\"receipt\":\"RCP-000017\",\"amount\":\"529.58\",\"alloc\":{\"principal\":\"500.00\",\"interest\":\"29.58\",\"fee\":\"0.00\",\"penalty\":\"0.00\"},\"source\":\"web\"}','cli','cli','2026-12-10 11:16:19'),
(24,NULL,NULL,NULL,'payment_recorded','loan_txn',23,NULL,'{\"loan\":\"LN-000005\",\"receipt\":\"RCP-000018\",\"amount\":\"529.58\",\"alloc\":{\"principal\":\"500.00\",\"interest\":\"29.58\",\"fee\":\"0.00\",\"penalty\":\"0.00\"},\"source\":\"web\"}','cli','cli','2026-12-10 11:16:19'),
(25,NULL,NULL,NULL,'payment_recorded','loan_txn',24,NULL,'{\"loan\":\"LN-000005\",\"receipt\":\"RCP-000019\",\"amount\":\"529.58\",\"alloc\":{\"principal\":\"500.00\",\"interest\":\"29.58\",\"fee\":\"0.00\",\"penalty\":\"0.00\"},\"source\":\"web\"}','cli','cli','2026-12-10 11:16:19'),
(26,NULL,NULL,NULL,'payment_recorded','loan_txn',25,NULL,'{\"loan\":\"LN-000005\",\"receipt\":\"RCP-000020\",\"amount\":\"529.58\",\"alloc\":{\"principal\":\"500.00\",\"interest\":\"29.58\",\"fee\":\"0.00\",\"penalty\":\"0.00\"},\"source\":\"web\"}','cli','cli','2026-12-10 11:16:19'),
(27,NULL,NULL,NULL,'payment_recorded','loan_txn',26,NULL,'{\"loan\":\"LN-000005\",\"receipt\":\"RCP-000021\",\"amount\":\"529.58\",\"alloc\":{\"principal\":\"500.00\",\"interest\":\"29.58\",\"fee\":\"0.00\",\"penalty\":\"0.00\"},\"source\":\"web\"}','cli','cli','2026-12-10 11:16:19'),
(28,NULL,NULL,NULL,'payment_recorded','loan_txn',27,NULL,'{\"loan\":\"LN-000005\",\"receipt\":\"RCP-000022\",\"amount\":\"529.58\",\"alloc\":{\"principal\":\"500.00\",\"interest\":\"29.58\",\"fee\":\"0.00\",\"penalty\":\"0.00\"},\"source\":\"web\"}','cli','cli','2026-12-10 11:16:19'),
(29,NULL,NULL,NULL,'payment_recorded','loan_txn',28,NULL,'{\"loan\":\"LN-000005\",\"receipt\":\"RCP-000023\",\"amount\":\"529.58\",\"alloc\":{\"principal\":\"500.00\",\"interest\":\"29.58\",\"fee\":\"0.00\",\"penalty\":\"0.00\"},\"source\":\"web\"}','cli','cli','2026-12-10 11:16:19'),
(30,NULL,NULL,NULL,'payment_recorded','loan_txn',29,NULL,'{\"loan\":\"LN-000005\",\"receipt\":\"RCP-000024\",\"amount\":\"529.58\",\"alloc\":{\"principal\":\"500.00\",\"interest\":\"29.58\",\"fee\":\"0.00\",\"penalty\":\"0.00\"},\"source\":\"web\"}','cli','cli','2026-12-10 11:16:19'),
(31,NULL,NULL,NULL,'payment_recorded','loan_txn',30,NULL,'{\"loan\":\"LN-000005\",\"receipt\":\"RCP-000025\",\"amount\":\"529.58\",\"alloc\":{\"principal\":\"500.00\",\"interest\":\"29.58\",\"fee\":\"0.00\",\"penalty\":\"0.00\"},\"source\":\"web\"}','cli','cli','2026-12-10 11:16:19'),
(32,NULL,NULL,NULL,'payment_recorded','loan_txn',31,NULL,'{\"loan\":\"LN-000005\",\"receipt\":\"RCP-000026\",\"amount\":\"529.58\",\"alloc\":{\"principal\":\"500.00\",\"interest\":\"29.58\",\"fee\":\"0.00\",\"penalty\":\"0.00\"},\"source\":\"web\"}','cli','cli','2026-12-10 11:16:19'),
(33,NULL,NULL,NULL,'payment_recorded','loan_txn',32,NULL,'{\"loan\":\"LN-000005\",\"receipt\":\"RCP-000027\",\"amount\":\"529.58\",\"alloc\":{\"principal\":\"500.00\",\"interest\":\"29.58\",\"fee\":\"0.00\",\"penalty\":\"0.00\"},\"source\":\"web\"}','cli','cli','2026-12-10 11:16:19'),
(34,NULL,NULL,NULL,'payment_recorded','loan_txn',33,NULL,'{\"loan\":\"LN-000005\",\"receipt\":\"RCP-000028\",\"amount\":\"529.58\",\"alloc\":{\"principal\":\"500.00\",\"interest\":\"29.58\",\"fee\":\"0.00\",\"penalty\":\"0.00\"},\"source\":\"web\"}','cli','cli','2026-12-10 11:16:19'),
(35,NULL,NULL,NULL,'payment_recorded','loan_txn',34,NULL,'{\"loan\":\"LN-000005\",\"receipt\":\"RCP-000029\",\"amount\":\"529.58\",\"alloc\":{\"principal\":\"500.00\",\"interest\":\"29.58\",\"fee\":\"0.00\",\"penalty\":\"0.00\"},\"source\":\"web\"}','cli','cli','2026-12-10 11:16:19'),
(36,NULL,NULL,NULL,'payment_recorded','loan_txn',35,NULL,'{\"loan\":\"LN-000005\",\"receipt\":\"RCP-000030\",\"amount\":\"529.58\",\"alloc\":{\"principal\":\"500.00\",\"interest\":\"29.58\",\"fee\":\"0.00\",\"penalty\":\"0.00\"},\"source\":\"web\"}','cli','cli','2026-12-10 11:16:19'),
(37,NULL,NULL,NULL,'payment_recorded','loan_txn',36,NULL,'{\"loan\":\"LN-000005\",\"receipt\":\"RCP-000031\",\"amount\":\"529.58\",\"alloc\":{\"principal\":\"500.00\",\"interest\":\"29.58\",\"fee\":\"0.00\",\"penalty\":\"0.00\"},\"source\":\"web\"}','cli','cli','2026-12-10 11:16:19'),
(38,NULL,NULL,NULL,'payment_recorded','loan_txn',37,NULL,'{\"loan\":\"LN-000005\",\"receipt\":\"RCP-000032\",\"amount\":\"529.58\",\"alloc\":{\"principal\":\"500.00\",\"interest\":\"29.58\",\"fee\":\"0.00\",\"penalty\":\"0.00\"},\"source\":\"web\"}','cli','cli','2026-12-10 11:16:19'),
(39,NULL,NULL,NULL,'payment_recorded','loan_txn',38,NULL,'{\"loan\":\"LN-000005\",\"receipt\":\"RCP-000033\",\"amount\":\"529.58\",\"alloc\":{\"principal\":\"500.00\",\"interest\":\"29.58\",\"fee\":\"0.00\",\"penalty\":\"0.00\"},\"source\":\"web\"}','cli','cli','2026-12-10 11:16:19'),
(40,NULL,NULL,NULL,'payment_recorded','loan_txn',39,NULL,'{\"loan\":\"LN-000005\",\"receipt\":\"RCP-000034\",\"amount\":\"529.58\",\"alloc\":{\"principal\":\"500.00\",\"interest\":\"29.58\",\"fee\":\"0.00\",\"penalty\":\"0.00\"},\"source\":\"web\"}','cli','cli','2026-12-10 11:16:19'),
(41,NULL,NULL,NULL,'payment_recorded','loan_txn',40,NULL,'{\"loan\":\"LN-000005\",\"receipt\":\"RCP-000035\",\"amount\":\"529.58\",\"alloc\":{\"principal\":\"500.00\",\"interest\":\"29.58\",\"fee\":\"0.00\",\"penalty\":\"0.00\"},\"source\":\"web\"}','cli','cli','2026-12-10 11:16:19'),
(42,NULL,NULL,NULL,'payment_recorded','loan_txn',41,NULL,'{\"loan\":\"LN-000005\",\"receipt\":\"RCP-000036\",\"amount\":\"529.58\",\"alloc\":{\"principal\":\"500.00\",\"interest\":\"29.58\",\"fee\":\"0.00\",\"penalty\":\"0.00\"},\"source\":\"web\"}','cli','cli','2026-12-10 11:16:19'),
(43,NULL,NULL,NULL,'payment_recorded','loan_txn',42,NULL,'{\"loan\":\"LN-000005\",\"receipt\":\"RCP-000037\",\"amount\":\"529.58\",\"alloc\":{\"principal\":\"500.00\",\"interest\":\"29.58\",\"fee\":\"0.00\",\"penalty\":\"0.00\"},\"source\":\"web\"}','cli','cli','2026-12-10 11:16:19'),
(44,NULL,NULL,NULL,'payment_recorded','loan_txn',43,NULL,'{\"loan\":\"LN-000005\",\"receipt\":\"RCP-000038\",\"amount\":\"529.58\",\"alloc\":{\"principal\":\"500.00\",\"interest\":\"29.58\",\"fee\":\"0.00\",\"penalty\":\"0.00\"},\"source\":\"web\"}','cli','cli','2026-12-10 11:16:19'),
(45,NULL,NULL,NULL,'loan_disbursed','loan',6,NULL,'{\"loan_no\":\"LN-000006\",\"principal\":\"800000.00\",\"net\":\"800000.00\",\"txn\":\"DSB-000006\"}','cli','cli','2026-12-10 11:16:19'),
(46,NULL,NULL,NULL,'payment_recorded','loan_txn',45,NULL,'{\"loan\":\"LN-000006\",\"receipt\":\"RCP-000039\",\"amount\":\"32565.83\",\"alloc\":{\"principal\":\"14899.17\",\"interest\":\"17333.33\",\"fee\":\"333.33\",\"penalty\":\"0.00\"},\"source\":\"web\"}','cli','cli','2026-12-10 11:16:19'),
(47,NULL,NULL,NULL,'loan_disbursed','loan',7,NULL,'{\"loan_no\":\"LN-000007\",\"principal\":\"75000.00\",\"net\":\"73000.00\",\"txn\":\"DSB-000007\"}','cli','cli','2026-12-10 11:16:19'),
(48,NULL,NULL,NULL,'payment_recorded','loan_txn',47,NULL,'{\"loan\":\"LN-000007\",\"receipt\":\"RCP-000040\",\"amount\":\"9000.00\",\"alloc\":{\"principal\":\"7500.00\",\"interest\":\"1500.00\",\"fee\":\"0.00\",\"penalty\":\"0.00\"},\"source\":\"web\"}','cli','cli','2026-12-10 11:16:19'),
(49,NULL,NULL,NULL,'payment_recorded','loan_txn',48,NULL,'{\"loan\":\"LN-000007\",\"receipt\":\"RCP-000041\",\"amount\":\"9000.00\",\"alloc\":{\"principal\":\"7500.00\",\"interest\":\"1500.00\",\"fee\":\"0.00\",\"penalty\":\"0.00\"},\"source\":\"web\"}','cli','cli','2026-12-10 11:16:19'),
(50,NULL,NULL,NULL,'payment_recorded','loan_txn',49,NULL,'{\"loan\":\"LN-000007\",\"receipt\":\"RCP-000042\",\"amount\":\"9000.00\",\"alloc\":{\"principal\":\"7500.00\",\"interest\":\"1500.00\",\"fee\":\"0.00\",\"penalty\":\"0.00\"},\"source\":\"web\"}','cli','cli','2026-12-10 11:16:19'),
(51,NULL,NULL,NULL,'payment_recorded','loan_txn',50,NULL,'{\"loan\":\"LN-000007\",\"receipt\":\"RCP-000043\",\"amount\":\"9000.00\",\"alloc\":{\"principal\":\"7500.00\",\"interest\":\"1500.00\",\"fee\":\"0.00\",\"penalty\":\"0.00\"},\"source\":\"web\"}','cli','cli','2026-12-10 11:16:19'),
(52,NULL,NULL,NULL,'payment_recorded','loan_txn',51,NULL,'{\"loan\":\"LN-000007\",\"receipt\":\"RCP-000044\",\"amount\":\"9000.00\",\"alloc\":{\"principal\":\"7500.00\",\"interest\":\"1500.00\",\"fee\":\"0.00\",\"penalty\":\"0.00\"},\"source\":\"web\"}','cli','cli','2026-12-10 11:16:19'),
(53,NULL,NULL,NULL,'payment_recorded','loan_txn',52,NULL,'{\"loan\":\"LN-000007\",\"receipt\":\"RCP-000045\",\"amount\":\"9000.00\",\"alloc\":{\"principal\":\"7500.00\",\"interest\":\"1500.00\",\"fee\":\"0.00\",\"penalty\":\"0.00\"},\"source\":\"web\"}','cli','cli','2026-12-10 11:16:19');
/*!40000 ALTER TABLE `audit_logs` ENABLE KEYS */;
UNLOCK TABLES;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE IF NOT EXISTS `bank_reconciliations` (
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
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE IF NOT EXISTS `branches` (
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
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `branches` WRITE;
/*!40000 ALTER TABLE `branches` DISABLE KEYS */;
INSERT INTO `branches` VALUES
(1,1,'HO','Head Office','No. 1, Main Street, Kurunegala','0370000000',NULL,'active','2026-12-10 11:16:18'),
(2,1,'KGL','Kuliyapitiya Branch','Kuliyapitiya','0370000001',NULL,'active','2026-12-10 11:16:18');
/*!40000 ALTER TABLE `branches` ENABLE KEYS */;
UNLOCK TABLES;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE IF NOT EXISTS `cash_reconciliations` (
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
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE IF NOT EXISTS `center_collections` (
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
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE IF NOT EXISTS `centers` (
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
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `centers` WRITE;
/*!40000 ALTER TABLE `centers` DISABLE KEYS */;
INSERT INTO `centers` VALUES
(1,1,1,'CTR-0001','Wewagama Kantha Samithiya','Wewagama','Wewagama community hall',4,'09:30:00',6,'Center leader 1','0710000010','active',NULL,'2026-12-10 11:16:19'),
(2,1,1,'CTR-0002','Pothuhera Diriya Kendraya','Pothuhera','Pothuhera community hall',5,'15:00:00',10,'Center leader 2','0710000011','active',NULL,'2026-12-10 11:16:19');
/*!40000 ALTER TABLE `centers` ENABLE KEYS */;
UNLOCK TABLES;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE IF NOT EXISTS `chart_of_accounts` (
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
) ENGINE=InnoDB AUTO_INCREMENT=25 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `chart_of_accounts` WRITE;
/*!40000 ALTER TABLE `chart_of_accounts` DISABLE KEYS */;
INSERT INTO `chart_of_accounts` VALUES
(1,1,'1000','Cash in Hand','asset',1,NULL,'CASH','active'),
(2,1,'1010','Bank - Current Account','asset',1,NULL,'BANK','active'),
(3,1,'1100','Loan Portfolio (Principal Outstanding)','asset',0,NULL,'LOAN_PORTFOLIO','active'),
(4,1,'1200','Other Receivables','asset',0,NULL,NULL,'active'),
(5,1,'1500','Furniture & Equipment','asset',0,NULL,NULL,'active'),
(6,1,'2000','Accounts Payable','liability',0,NULL,NULL,'active'),
(7,1,'2100','Borrowings','liability',0,NULL,NULL,'active'),
(8,1,'2200','Unallocated Customer Receipts','liability',0,NULL,'SUSPENSE','active'),
(9,1,'3000','Owner Capital','equity',0,NULL,'CAPITAL','active'),
(10,1,'3100','Retained Earnings','equity',0,NULL,'RETAINED','active'),
(11,1,'4000','Interest Income','income',0,NULL,'INTEREST_INCOME','active'),
(12,1,'4010','Fee Income','income',0,NULL,'FEE_INCOME','active'),
(13,1,'4020','Penalty Income','income',0,NULL,'PENALTY_INCOME','active'),
(14,1,'4030','Recoveries on Written-off Loans','income',0,NULL,'RECOVERY_INCOME','active'),
(15,1,'4040','Early Settlement Charges','income',0,NULL,'SETTLEMENT_INCOME','active'),
(16,1,'4090','Other Income','income',0,NULL,NULL,'active'),
(17,1,'5000','Salaries & Wages','expense',0,NULL,NULL,'active'),
(18,1,'5010','Rent','expense',0,NULL,NULL,'active'),
(19,1,'5020','Utilities','expense',0,NULL,NULL,'active'),
(20,1,'5030','Stationery & Office','expense',0,NULL,NULL,'active'),
(21,1,'5040','Travel & Transport','expense',0,NULL,NULL,'active'),
(22,1,'5050','SMS & Communication','expense',0,NULL,NULL,'active'),
(23,1,'5060','Bank Charges','expense',0,NULL,NULL,'active'),
(24,1,'5900','Loan Write-off Expense','expense',0,NULL,'WRITEOFF_EXPENSE','active');
/*!40000 ALTER TABLE `chart_of_accounts` ENABLE KEYS */;
UNLOCK TABLES;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE IF NOT EXISTS `collateral_records` (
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
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE IF NOT EXISTS `collection_routes` (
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
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `collection_routes` WRITE;
/*!40000 ALTER TABLE `collection_routes` DISABLE KEYS */;
INSERT INTO `collection_routes` VALUES
(1,1,1,'Kurunegala Town Route',6,NULL,'active');
/*!40000 ALTER TABLE `collection_routes` ENABLE KEYS */;
UNLOCK TABLES;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE IF NOT EXISTS `collection_sync_logs` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` int(10) unsigned NOT NULL,
  `user_id` int(10) unsigned NOT NULL,
  `device_id` varchar(64) DEFAULT NULL,
  `client_uuid` varchar(64) NOT NULL,
  `payload` text NOT NULL,
  `status` enum('synced','duplicate','failed','resolved') NOT NULL,
  `error` varchar(255) DEFAULT NULL,
  `txn_id` int(10) unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_sync` (`tenant_id`,`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `collection_sync_logs` WRITE;
/*!40000 ALTER TABLE `collection_sync_logs` DISABLE KEYS */;
/*!40000 ALTER TABLE `collection_sync_logs` ENABLE KEYS */;
UNLOCK TABLES;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE IF NOT EXISTS `collection_visits` (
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
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE IF NOT EXISTS `customer_documents` (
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
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE IF NOT EXISTS `customer_groups` (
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
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `customer_groups` WRITE;
/*!40000 ALTER TABLE `customer_groups` DISABLE KEYS */;
INSERT INTO `customer_groups` VALUES
(1,1,1,'G1','Group 1',NULL,'active','2026-12-10 11:16:19'),
(2,1,1,'G2','Group 2',NULL,'active','2026-12-10 11:16:19'),
(3,1,2,'G1','Group 1',NULL,'active','2026-12-10 11:16:19'),
(4,1,2,'G2','Group 2',NULL,'active','2026-12-10 11:16:19');
/*!40000 ALTER TABLE `customer_groups` ENABLE KEYS */;
UNLOCK TABLES;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE IF NOT EXISTS `customer_notes` (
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
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE IF NOT EXISTS `customers` (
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
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `customers` WRITE;
/*!40000 ALTER TABLE `customers` DISABLE KEYS */;
INSERT INTO `customers` VALUES
(1,1,1,4,1,1,'CUS-000001',NULL,'Wijesinghe Mudiyanselage Sunil Kumara','W.M.','Sunil',NULL,'nic','197812345678','1978-05-02','male','0771234501',NULL,NULL,'si','No. 10, Temple Road, Kurunegala','No. 10, Temple Road, Kurunegala','Kurunegala',NULL,NULL,'Farmer',NULL,65000.00,32500.00,NULL,NULL,NULL,NULL,'active',1,4,'2026-06-03 11:16:19',NULL,NULL),
(2,1,1,4,1,1,'CUS-000002',NULL,'Herath Mudiyanselage Kumari Herath','H.M.','Kumari',NULL,'nic','198565432109','1985-06-02','female','0712345602',NULL,NULL,'si','No. 11, Temple Road, Kurunegala','No. 11, Temple Road, Kurunegala','Kurunegala',NULL,NULL,'Tailor',NULL,45000.00,22500.00,NULL,NULL,NULL,NULL,'active',1,4,'2026-06-13 11:16:19',NULL,NULL),
(3,1,1,4,1,2,'CUS-000003',NULL,'Rajendran Suresh','R.','Suresh',NULL,'nic','199023400123','1990-08-21','male','0752345603',NULL,NULL,'ta','No. 12, Temple Road, Puttalam','No. 12, Temple Road, Puttalam','Puttalam',NULL,NULL,'Shop owner',NULL,120000.00,60000.00,NULL,NULL,NULL,NULL,'active',1,4,'2026-06-23 11:16:19',NULL,NULL),
(4,1,2,4,NULL,NULL,'CUS-000004',NULL,'Pathirana Arachchige Nadeesha','P.A.','Nadeesha',NULL,'nic','199271200234','1992-07-30','female','0763456704',NULL,NULL,'en','No. 13, Temple Road, Kuliyapitiya','No. 13, Temple Road, Kuliyapitiya','Kuliyapitiya',NULL,NULL,'Teacher',NULL,85000.00,42500.00,NULL,NULL,NULL,NULL,'active',1,4,'2026-07-03 11:16:19',NULL,NULL),
(5,1,1,4,1,2,'CUS-000005',NULL,'Gunawardena Chaminda','G.','Chaminda',NULL,'nic','853400937V','1985-12-05','male','0784567805',NULL,NULL,'si','No. 14, Temple Road, Kurunegala','No. 14, Temple Road, Kurunegala','Kurunegala',NULL,NULL,'Three-wheel driver',NULL,70000.00,35000.00,NULL,NULL,NULL,NULL,'active',1,4,'2026-07-13 11:16:19',NULL,NULL),
(6,1,1,4,2,3,'CUS-000006',NULL,'Mohamed Rizwan','M.','Rizwan',NULL,'nic','198811002345','1988-04-19','male','0705678906',NULL,NULL,'en','No. 15, Temple Road, Kurunegala','No. 15, Temple Road, Kurunegala','Kurunegala',NULL,NULL,'Trader',NULL,150000.00,75000.00,NULL,NULL,NULL,NULL,'active',1,4,'2026-07-23 11:16:19',NULL,NULL),
(7,1,1,4,2,3,'CUS-000007',NULL,'Senanayake Dilrukshi','S.','Dilrukshi',NULL,'nic','199580500456','1995-10-31','female','0776789007',NULL,NULL,'si','No. 16, Temple Road, Kuliyapitiya','No. 16, Temple Road, Kuliyapitiya','Kuliyapitiya',NULL,NULL,'Beautician',NULL,60000.00,30000.00,NULL,NULL,NULL,NULL,'active',1,4,'2026-08-02 11:16:19',NULL,NULL),
(8,1,2,4,NULL,NULL,'CUS-000008',NULL,'Thevarajah Kamala','T.','Kamala',NULL,'nic','197965400567','1979-06-02','female','0717890108',NULL,NULL,'ta','No. 17, Temple Road, Puttalam','No. 17, Temple Road, Puttalam','Puttalam',NULL,NULL,'Vegetable seller',NULL,40000.00,20000.00,NULL,NULL,NULL,NULL,'active',1,4,'2026-08-12 11:16:19',NULL,NULL);
/*!40000 ALTER TABLE `customers` ENABLE KEYS */;
UNLOCK TABLES;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE IF NOT EXISTS `email_logs` (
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
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE IF NOT EXISTS `expenses` (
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
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `expenses` WRITE;
/*!40000 ALTER TABLE `expenses` DISABLE KEYS */;
INSERT INTO `expenses` VALUES
(1,1,1,'2026-11-30',18,2,45000.00,'Landlord',NULL,'Office rent',54,NULL,'2026-12-10 11:16:19');
/*!40000 ALTER TABLE `expenses` ENABLE KEYS */;
UNLOCK TABLES;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE IF NOT EXISTS `guarantors` (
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
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE IF NOT EXISTS `journal_entries` (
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
) ENGINE=InnoDB AUTO_INCREMENT=55 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `journal_entries` WRITE;
/*!40000 ALTER TABLE `journal_entries` DISABLE KEYS */;
INSERT INTO `journal_entries` VALUES
(1,1,1,'JV-000001','2026-05-24','Opening capital introduced','opening',NULL,'posted',NULL,NULL,'2026-12-10 11:16:19'),
(2,1,1,'JV-000002','2026-06-13','Loan disbursement LN-000001','loan_txn',1,'posted',NULL,NULL,'2026-12-10 11:16:19'),
(3,1,1,'JV-000003','2026-07-13','Repayment LN-000001 RCP-000001','loan_txn',2,'posted',NULL,NULL,'2026-12-10 11:16:19'),
(4,1,1,'JV-000004','2026-08-13','Repayment LN-000001 RCP-000002','loan_txn',3,'posted',NULL,NULL,'2026-12-10 11:16:19'),
(5,1,1,'JV-000005','2026-09-13','Repayment LN-000001 RCP-000003','loan_txn',4,'posted',NULL,NULL,'2026-12-10 11:16:19'),
(6,1,1,'JV-000006','2026-10-13','Repayment LN-000001 RCP-000004','loan_txn',5,'posted',NULL,NULL,'2026-12-10 11:16:19'),
(7,1,1,'JV-000007','2026-11-13','Repayment LN-000001 RCP-000005','loan_txn',6,'posted',NULL,NULL,'2026-12-10 11:16:19'),
(8,1,1,'JV-000008','2026-07-13','Loan disbursement LN-000002','loan_txn',7,'posted',NULL,NULL,'2026-12-10 11:16:19'),
(9,1,1,'JV-000009','2026-08-13','Repayment LN-000002 RCP-000006','loan_txn',8,'posted',NULL,NULL,'2026-12-10 11:16:19'),
(10,1,1,'JV-000010','2026-09-13','Repayment LN-000002 RCP-000007','loan_txn',9,'posted',NULL,NULL,'2026-12-10 11:16:19'),
(11,1,1,'JV-000011','2026-08-12','Loan disbursement LN-000003','loan_txn',10,'posted',NULL,NULL,'2026-12-10 11:16:19'),
(12,1,1,'JV-000012','2026-09-12','Repayment LN-000003 RCP-000008','loan_txn',11,'posted',NULL,NULL,'2026-12-10 11:16:19'),
(13,1,1,'JV-000013','2026-10-12','Repayment LN-000003 RCP-000009','loan_txn',12,'posted',NULL,NULL,'2026-12-10 11:16:19'),
(14,1,1,'JV-000014','2026-11-12','Repayment LN-000003 RCP-000010','loan_txn',13,'posted',NULL,NULL,'2026-12-10 11:16:19'),
(15,1,2,'JV-000015','2026-09-06','Loan disbursement LN-000004','loan_txn',14,'posted',NULL,NULL,'2026-12-10 11:16:19'),
(16,1,2,'JV-000016','2026-10-06','Repayment LN-000004 RCP-000011','loan_txn',15,'posted',NULL,NULL,'2026-12-10 11:16:19'),
(17,1,2,'JV-000017','2026-11-06','Repayment LN-000004 RCP-000012','loan_txn',16,'posted',NULL,NULL,'2026-12-10 11:16:19'),
(18,1,2,'JV-000018','2026-12-06','Repayment LN-000004 RCP-000013','loan_txn',17,'posted',NULL,NULL,'2026-12-10 11:16:19'),
(19,1,1,'JV-000019','2026-10-31','Loan disbursement LN-000005','loan_txn',18,'posted',NULL,NULL,'2026-12-10 11:16:19'),
(20,1,1,'JV-000020','2026-11-01','Repayment LN-000005 RCP-000014','loan_txn',19,'posted',NULL,NULL,'2026-12-10 11:16:19'),
(21,1,1,'JV-000021','2026-11-02','Repayment LN-000005 RCP-000015','loan_txn',20,'posted',NULL,NULL,'2026-12-10 11:16:19'),
(22,1,1,'JV-000022','2026-11-03','Repayment LN-000005 RCP-000016','loan_txn',21,'posted',NULL,NULL,'2026-12-10 11:16:19'),
(23,1,1,'JV-000023','2026-11-04','Repayment LN-000005 RCP-000017','loan_txn',22,'posted',NULL,NULL,'2026-12-10 11:16:19'),
(24,1,1,'JV-000024','2026-11-05','Repayment LN-000005 RCP-000018','loan_txn',23,'posted',NULL,NULL,'2026-12-10 11:16:19'),
(25,1,1,'JV-000025','2026-11-06','Repayment LN-000005 RCP-000019','loan_txn',24,'posted',NULL,NULL,'2026-12-10 11:16:19'),
(26,1,1,'JV-000026','2026-11-07','Repayment LN-000005 RCP-000020','loan_txn',25,'posted',NULL,NULL,'2026-12-10 11:16:19'),
(27,1,1,'JV-000027','2026-11-08','Repayment LN-000005 RCP-000021','loan_txn',26,'posted',NULL,NULL,'2026-12-10 11:16:19'),
(28,1,1,'JV-000028','2026-11-09','Repayment LN-000005 RCP-000022','loan_txn',27,'posted',NULL,NULL,'2026-12-10 11:16:19'),
(29,1,1,'JV-000029','2026-11-10','Repayment LN-000005 RCP-000023','loan_txn',28,'posted',NULL,NULL,'2026-12-10 11:16:19'),
(30,1,1,'JV-000030','2026-11-11','Repayment LN-000005 RCP-000024','loan_txn',29,'posted',NULL,NULL,'2026-12-10 11:16:19'),
(31,1,1,'JV-000031','2026-11-12','Repayment LN-000005 RCP-000025','loan_txn',30,'posted',NULL,NULL,'2026-12-10 11:16:19'),
(32,1,1,'JV-000032','2026-11-13','Repayment LN-000005 RCP-000026','loan_txn',31,'posted',NULL,NULL,'2026-12-10 11:16:19'),
(33,1,1,'JV-000033','2026-11-14','Repayment LN-000005 RCP-000027','loan_txn',32,'posted',NULL,NULL,'2026-12-10 11:16:19'),
(34,1,1,'JV-000034','2026-11-15','Repayment LN-000005 RCP-000028','loan_txn',33,'posted',NULL,NULL,'2026-12-10 11:16:19'),
(35,1,1,'JV-000035','2026-11-16','Repayment LN-000005 RCP-000029','loan_txn',34,'posted',NULL,NULL,'2026-12-10 11:16:19'),
(36,1,1,'JV-000036','2026-11-17','Repayment LN-000005 RCP-000030','loan_txn',35,'posted',NULL,NULL,'2026-12-10 11:16:19'),
(37,1,1,'JV-000037','2026-11-18','Repayment LN-000005 RCP-000031','loan_txn',36,'posted',NULL,NULL,'2026-12-10 11:16:19'),
(38,1,1,'JV-000038','2026-11-19','Repayment LN-000005 RCP-000032','loan_txn',37,'posted',NULL,NULL,'2026-12-10 11:16:19'),
(39,1,1,'JV-000039','2026-11-20','Repayment LN-000005 RCP-000033','loan_txn',38,'posted',NULL,NULL,'2026-12-10 11:16:19'),
(40,1,1,'JV-000040','2026-11-21','Repayment LN-000005 RCP-000034','loan_txn',39,'posted',NULL,NULL,'2026-12-10 11:16:19'),
(41,1,1,'JV-000041','2026-11-22','Repayment LN-000005 RCP-000035','loan_txn',40,'posted',NULL,NULL,'2026-12-10 11:16:19'),
(42,1,1,'JV-000042','2026-11-23','Repayment LN-000005 RCP-000036','loan_txn',41,'posted',NULL,NULL,'2026-12-10 11:16:19'),
(43,1,1,'JV-000043','2026-11-24','Repayment LN-000005 RCP-000037','loan_txn',42,'posted',NULL,NULL,'2026-12-10 11:16:19'),
(44,1,1,'JV-000044','2026-11-25','Repayment LN-000005 RCP-000038','loan_txn',43,'posted',NULL,NULL,'2026-12-10 11:16:19'),
(45,1,1,'JV-000045','2026-10-11','Loan disbursement LN-000006','loan_txn',44,'posted',NULL,NULL,'2026-12-10 11:16:19'),
(46,1,1,'JV-000046','2026-11-11','Repayment LN-000006 RCP-000039','loan_txn',45,'posted',NULL,NULL,'2026-12-10 11:16:19'),
(47,1,1,'JV-000047','2026-05-24','Loan disbursement LN-000007','loan_txn',46,'posted',NULL,NULL,'2026-12-10 11:16:19'),
(48,1,1,'JV-000048','2026-06-24','Repayment LN-000007 RCP-000040','loan_txn',47,'posted',NULL,NULL,'2026-12-10 11:16:19'),
(49,1,1,'JV-000049','2026-07-24','Repayment LN-000007 RCP-000041','loan_txn',48,'posted',NULL,NULL,'2026-12-10 11:16:19'),
(50,1,1,'JV-000050','2026-08-24','Repayment LN-000007 RCP-000042','loan_txn',49,'posted',NULL,NULL,'2026-12-10 11:16:19'),
(51,1,1,'JV-000051','2026-09-24','Repayment LN-000007 RCP-000043','loan_txn',50,'posted',NULL,NULL,'2026-12-10 11:16:19'),
(52,1,1,'JV-000052','2026-10-24','Repayment LN-000007 RCP-000044','loan_txn',51,'posted',NULL,NULL,'2026-12-10 11:16:19'),
(53,1,1,'JV-000053','2026-11-24','Repayment LN-000007 RCP-000045','loan_txn',52,'posted',NULL,NULL,'2026-12-10 11:16:19'),
(54,1,1,'JV-000054','2026-11-30','Office rent','expense',NULL,'posted',NULL,NULL,'2026-12-10 11:16:19');
/*!40000 ALTER TABLE `journal_entries` ENABLE KEYS */;
UNLOCK TABLES;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE IF NOT EXISTS `journal_lines` (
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
) ENGINE=InnoDB AUTO_INCREMENT=164 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `journal_lines` WRITE;
/*!40000 ALTER TABLE `journal_lines` DISABLE KEYS */;
INSERT INTO `journal_lines` VALUES
(1,1,1,2,5000000.00,0.00,'Capital'),
(2,1,1,1,1000000.00,0.00,'Capital'),
(3,1,1,9,0.00,6000000.00,'Owner capital'),
(4,1,2,3,100000.00,0.00,'LN-000001'),
(5,1,2,1,0.00,97500.00,'LN-000001'),
(6,1,2,12,0.00,2500.00,'Upfront fees LN-000001'),
(7,1,3,1,10333.33,0.00,'LN-000001 RCP-000001'),
(8,1,3,3,0.00,8333.33,'Principal LN-000001'),
(9,1,3,11,0.00,2000.00,'Interest LN-000001'),
(10,1,4,1,10333.33,0.00,'LN-000001 RCP-000002'),
(11,1,4,3,0.00,8333.33,'Principal LN-000001'),
(12,1,4,11,0.00,2000.00,'Interest LN-000001'),
(13,1,5,1,10333.33,0.00,'LN-000001 RCP-000003'),
(14,1,5,3,0.00,8333.33,'Principal LN-000001'),
(15,1,5,11,0.00,2000.00,'Interest LN-000001'),
(16,1,6,1,10333.33,0.00,'LN-000001 RCP-000004'),
(17,1,6,3,0.00,8333.33,'Principal LN-000001'),
(18,1,6,11,0.00,2000.00,'Interest LN-000001'),
(19,1,7,1,10333.33,0.00,'LN-000001 RCP-000005'),
(20,1,7,3,0.00,8333.33,'Principal LN-000001'),
(21,1,7,11,0.00,2000.00,'Interest LN-000001'),
(22,1,8,3,50000.00,0.00,'LN-000002'),
(23,1,8,1,0.00,48500.00,'LN-000002'),
(24,1,8,12,0.00,1500.00,'Upfront fees LN-000002'),
(25,1,9,1,9333.33,0.00,'LN-000002 RCP-000006'),
(26,1,9,3,0.00,8333.33,'Principal LN-000002'),
(27,1,9,11,0.00,1000.00,'Interest LN-000002'),
(28,1,10,1,9333.33,0.00,'LN-000002 RCP-000007'),
(29,1,10,3,0.00,8333.33,'Principal LN-000002'),
(30,1,10,11,0.00,1000.00,'Interest LN-000002'),
(31,1,11,3,500000.00,0.00,'LN-000003'),
(32,1,11,1,0.00,500000.00,'LN-000003'),
(33,1,12,1,27249.78,0.00,'LN-000003 RCP-000008'),
(34,1,12,3,0.00,16103.95,'Principal LN-000003'),
(35,1,12,11,0.00,10833.33,'Interest LN-000003'),
(36,1,12,12,0.00,312.50,'Fees LN-000003'),
(37,1,13,1,27249.78,0.00,'LN-000003 RCP-000009'),
(38,1,13,3,0.00,16452.87,'Principal LN-000003'),
(39,1,13,11,0.00,10484.41,'Interest LN-000003'),
(40,1,13,12,0.00,312.50,'Fees LN-000003'),
(41,1,14,1,27249.78,0.00,'LN-000003 RCP-000010'),
(42,1,14,3,0.00,16809.34,'Principal LN-000003'),
(43,1,14,11,0.00,10127.94,'Interest LN-000003'),
(44,1,14,12,0.00,312.50,'Fees LN-000003'),
(45,1,15,3,150000.00,0.00,'LN-000004'),
(46,1,15,1,0.00,146500.00,'LN-000004'),
(47,1,15,12,0.00,3500.00,'Upfront fees LN-000004'),
(48,1,16,1,15500.00,0.00,'LN-000004 RCP-000011'),
(49,1,16,3,0.00,12500.00,'Principal LN-000004'),
(50,1,16,11,0.00,3000.00,'Interest LN-000004'),
(51,1,17,1,15500.00,0.00,'LN-000004 RCP-000012'),
(52,1,17,3,0.00,12500.00,'Principal LN-000004'),
(53,1,17,11,0.00,3000.00,'Interest LN-000004'),
(54,1,18,1,15500.00,0.00,'LN-000004 RCP-000013'),
(55,1,18,3,0.00,12500.00,'Principal LN-000004'),
(56,1,18,11,0.00,3000.00,'Interest LN-000004'),
(57,1,19,3,30000.00,0.00,'LN-000005'),
(58,1,19,1,0.00,29500.00,'LN-000005'),
(59,1,19,12,0.00,500.00,'Upfront fees LN-000005'),
(60,1,20,1,529.58,0.00,'LN-000005 RCP-000014'),
(61,1,20,3,0.00,500.00,'Principal LN-000005'),
(62,1,20,11,0.00,29.58,'Interest LN-000005'),
(63,1,21,1,529.58,0.00,'LN-000005 RCP-000015'),
(64,1,21,3,0.00,500.00,'Principal LN-000005'),
(65,1,21,11,0.00,29.58,'Interest LN-000005'),
(66,1,22,1,529.58,0.00,'LN-000005 RCP-000016'),
(67,1,22,3,0.00,500.00,'Principal LN-000005'),
(68,1,22,11,0.00,29.58,'Interest LN-000005'),
(69,1,23,1,529.58,0.00,'LN-000005 RCP-000017'),
(70,1,23,3,0.00,500.00,'Principal LN-000005'),
(71,1,23,11,0.00,29.58,'Interest LN-000005'),
(72,1,24,1,529.58,0.00,'LN-000005 RCP-000018'),
(73,1,24,3,0.00,500.00,'Principal LN-000005'),
(74,1,24,11,0.00,29.58,'Interest LN-000005'),
(75,1,25,1,529.58,0.00,'LN-000005 RCP-000019'),
(76,1,25,3,0.00,500.00,'Principal LN-000005'),
(77,1,25,11,0.00,29.58,'Interest LN-000005'),
(78,1,26,1,529.58,0.00,'LN-000005 RCP-000020'),
(79,1,26,3,0.00,500.00,'Principal LN-000005'),
(80,1,26,11,0.00,29.58,'Interest LN-000005'),
(81,1,27,1,529.58,0.00,'LN-000005 RCP-000021'),
(82,1,27,3,0.00,500.00,'Principal LN-000005'),
(83,1,27,11,0.00,29.58,'Interest LN-000005'),
(84,1,28,1,529.58,0.00,'LN-000005 RCP-000022'),
(85,1,28,3,0.00,500.00,'Principal LN-000005'),
(86,1,28,11,0.00,29.58,'Interest LN-000005'),
(87,1,29,1,529.58,0.00,'LN-000005 RCP-000023'),
(88,1,29,3,0.00,500.00,'Principal LN-000005'),
(89,1,29,11,0.00,29.58,'Interest LN-000005'),
(90,1,30,1,529.58,0.00,'LN-000005 RCP-000024'),
(91,1,30,3,0.00,500.00,'Principal LN-000005'),
(92,1,30,11,0.00,29.58,'Interest LN-000005'),
(93,1,31,1,529.58,0.00,'LN-000005 RCP-000025'),
(94,1,31,3,0.00,500.00,'Principal LN-000005'),
(95,1,31,11,0.00,29.58,'Interest LN-000005'),
(96,1,32,1,529.58,0.00,'LN-000005 RCP-000026'),
(97,1,32,3,0.00,500.00,'Principal LN-000005'),
(98,1,32,11,0.00,29.58,'Interest LN-000005'),
(99,1,33,1,529.58,0.00,'LN-000005 RCP-000027'),
(100,1,33,3,0.00,500.00,'Principal LN-000005'),
(101,1,33,11,0.00,29.58,'Interest LN-000005'),
(102,1,34,1,529.58,0.00,'LN-000005 RCP-000028'),
(103,1,34,3,0.00,500.00,'Principal LN-000005'),
(104,1,34,11,0.00,29.58,'Interest LN-000005'),
(105,1,35,1,529.58,0.00,'LN-000005 RCP-000029'),
(106,1,35,3,0.00,500.00,'Principal LN-000005'),
(107,1,35,11,0.00,29.58,'Interest LN-000005'),
(108,1,36,1,529.58,0.00,'LN-000005 RCP-000030'),
(109,1,36,3,0.00,500.00,'Principal LN-000005'),
(110,1,36,11,0.00,29.58,'Interest LN-000005'),
(111,1,37,1,529.58,0.00,'LN-000005 RCP-000031'),
(112,1,37,3,0.00,500.00,'Principal LN-000005'),
(113,1,37,11,0.00,29.58,'Interest LN-000005'),
(114,1,38,1,529.58,0.00,'LN-000005 RCP-000032'),
(115,1,38,3,0.00,500.00,'Principal LN-000005'),
(116,1,38,11,0.00,29.58,'Interest LN-000005'),
(117,1,39,1,529.58,0.00,'LN-000005 RCP-000033'),
(118,1,39,3,0.00,500.00,'Principal LN-000005'),
(119,1,39,11,0.00,29.58,'Interest LN-000005'),
(120,1,40,1,529.58,0.00,'LN-000005 RCP-000034'),
(121,1,40,3,0.00,500.00,'Principal LN-000005'),
(122,1,40,11,0.00,29.58,'Interest LN-000005'),
(123,1,41,1,529.58,0.00,'LN-000005 RCP-000035'),
(124,1,41,3,0.00,500.00,'Principal LN-000005'),
(125,1,41,11,0.00,29.58,'Interest LN-000005'),
(126,1,42,1,529.58,0.00,'LN-000005 RCP-000036'),
(127,1,42,3,0.00,500.00,'Principal LN-000005'),
(128,1,42,11,0.00,29.58,'Interest LN-000005'),
(129,1,43,1,529.58,0.00,'LN-000005 RCP-000037'),
(130,1,43,3,0.00,500.00,'Principal LN-000005'),
(131,1,43,11,0.00,29.58,'Interest LN-000005'),
(132,1,44,1,529.58,0.00,'LN-000005 RCP-000038'),
(133,1,44,3,0.00,500.00,'Principal LN-000005'),
(134,1,44,11,0.00,29.58,'Interest LN-000005'),
(135,1,45,3,800000.00,0.00,'LN-000006'),
(136,1,45,1,0.00,800000.00,'LN-000006'),
(137,1,46,1,32565.83,0.00,'LN-000006 RCP-000039'),
(138,1,46,3,0.00,14899.17,'Principal LN-000006'),
(139,1,46,11,0.00,17333.33,'Interest LN-000006'),
(140,1,46,12,0.00,333.33,'Fees LN-000006'),
(141,1,47,3,75000.00,0.00,'LN-000007'),
(142,1,47,1,0.00,73000.00,'LN-000007'),
(143,1,47,12,0.00,2000.00,'Upfront fees LN-000007'),
(144,1,48,1,9000.00,0.00,'LN-000007 RCP-000040'),
(145,1,48,3,0.00,7500.00,'Principal LN-000007'),
(146,1,48,11,0.00,1500.00,'Interest LN-000007'),
(147,1,49,1,9000.00,0.00,'LN-000007 RCP-000041'),
(148,1,49,3,0.00,7500.00,'Principal LN-000007'),
(149,1,49,11,0.00,1500.00,'Interest LN-000007'),
(150,1,50,1,9000.00,0.00,'LN-000007 RCP-000042'),
(151,1,50,3,0.00,7500.00,'Principal LN-000007'),
(152,1,50,11,0.00,1500.00,'Interest LN-000007'),
(153,1,51,1,9000.00,0.00,'LN-000007 RCP-000043'),
(154,1,51,3,0.00,7500.00,'Principal LN-000007'),
(155,1,51,11,0.00,1500.00,'Interest LN-000007'),
(156,1,52,1,9000.00,0.00,'LN-000007 RCP-000044'),
(157,1,52,3,0.00,7500.00,'Principal LN-000007'),
(158,1,52,11,0.00,1500.00,'Interest LN-000007'),
(159,1,53,1,9000.00,0.00,'LN-000007 RCP-000045'),
(160,1,53,3,0.00,7500.00,'Principal LN-000007'),
(161,1,53,11,0.00,1500.00,'Interest LN-000007'),
(162,1,54,18,45000.00,0.00,'Rent'),
(163,1,54,2,0.00,45000.00,'Rent');
/*!40000 ALTER TABLE `journal_lines` ENABLE KEYS */;
UNLOCK TABLES;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE IF NOT EXISTS `loan_applications` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` int(10) unsigned NOT NULL,
  `branch_id` int(10) unsigned NOT NULL,
  `customer_id` int(10) unsigned NOT NULL,
  `product_id` int(10) unsigned NOT NULL,
  `product_version_id` int(10) unsigned NOT NULL,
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
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `loan_applications` WRITE;
/*!40000 ALTER TABLE `loan_applications` DISABLE KEYS */;
INSERT INTO `loan_applications` VALUES
(1,1,1,1,1,1,'APP-000001',100000.00,12,'monthly','Business expansion',NULL,NULL,NULL,'disbursed',100000.00,12,'monthly',24.0000,1,NULL,4,'2026-06-10 11:16:19','2026-06-12 11:16:19','2026-06-09 11:16:19','2026-12-10 11:16:19'),
(2,1,1,2,1,1,'APP-000002',50000.00,6,'monthly','Business expansion',NULL,NULL,NULL,'disbursed',50000.00,6,'monthly',24.0000,1,NULL,4,'2026-07-10 11:16:19','2026-07-12 11:16:19','2026-07-09 11:16:19','2026-12-10 11:16:19'),
(3,1,1,3,2,2,'APP-000003',500000.00,24,'monthly','Business expansion',NULL,NULL,NULL,'disbursed',500000.00,24,'monthly',26.0000,2,NULL,4,'2026-08-09 11:16:19','2026-08-11 11:16:19','2026-08-08 11:16:19','2026-12-10 11:16:19'),
(4,1,2,4,1,1,'APP-000004',150000.00,12,'monthly','Business expansion',NULL,NULL,NULL,'disbursed',150000.00,12,'monthly',24.0000,1,NULL,4,'2026-09-03 11:16:19','2026-09-05 11:16:19','2026-09-02 11:16:19','2026-12-10 11:16:19'),
(5,1,1,5,3,3,'APP-000005',30000.00,60,'daily','Business expansion',NULL,NULL,NULL,'disbursed',30000.00,60,'daily',3.0000,1,NULL,4,'2026-10-28 11:16:19','2026-10-30 11:16:19','2026-10-27 11:16:19','2026-12-10 11:16:19'),
(6,1,1,6,2,2,'APP-000006',800000.00,36,'monthly','Business expansion',NULL,NULL,NULL,'disbursed',800000.00,36,'monthly',26.0000,2,NULL,4,'2026-10-08 11:16:19','2026-10-10 11:16:19','2026-10-07 11:16:19','2026-12-10 11:16:19'),
(7,1,1,7,1,1,'APP-000007',75000.00,10,'monthly','Business expansion',NULL,NULL,NULL,'disbursed',75000.00,10,'monthly',24.0000,1,NULL,4,'2026-05-21 11:16:19','2026-05-23 11:16:19','2026-05-20 11:16:19','2026-12-10 11:16:19'),
(8,1,1,8,2,2,'APP-000008',250000.00,12,'monthly','Stock purchase',NULL,NULL,NULL,'submitted',NULL,NULL,NULL,NULL,0,NULL,4,'2026-12-10 11:16:19',NULL,'2026-12-10 11:16:19',NULL);
/*!40000 ALTER TABLE `loan_applications` ENABLE KEYS */;
UNLOCK TABLES;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE IF NOT EXISTS `loan_approvals` (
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
) ENGINE=InnoDB AUTO_INCREMENT=15 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `loan_approvals` WRITE;
/*!40000 ALTER TABLE `loan_approvals` DISABLE KEYS */;
INSERT INTO `loan_approvals` VALUES
(1,1,1,0,'submit',4,NULL,NULL,NULL,NULL,'2026-12-10 11:16:19'),
(2,1,1,1,'approve',5,100000.00,12,24.0000,'Meets criteria','2026-12-10 11:16:19'),
(3,1,2,0,'submit',4,NULL,NULL,NULL,NULL,'2026-12-10 11:16:19'),
(4,1,2,1,'approve',5,50000.00,6,24.0000,'Meets criteria','2026-12-10 11:16:19'),
(5,1,3,0,'submit',4,NULL,NULL,NULL,NULL,'2026-12-10 11:16:19'),
(6,1,3,1,'approve',5,500000.00,24,26.0000,'Meets criteria','2026-12-10 11:16:19'),
(7,1,4,0,'submit',4,NULL,NULL,NULL,NULL,'2026-12-10 11:16:19'),
(8,1,4,1,'approve',5,150000.00,12,24.0000,'Meets criteria','2026-12-10 11:16:19'),
(9,1,5,0,'submit',4,NULL,NULL,NULL,NULL,'2026-12-10 11:16:19'),
(10,1,5,1,'approve',5,30000.00,60,3.0000,'Meets criteria','2026-12-10 11:16:19'),
(11,1,6,0,'submit',4,NULL,NULL,NULL,NULL,'2026-12-10 11:16:19'),
(12,1,6,1,'approve',5,800000.00,36,26.0000,'Meets criteria','2026-12-10 11:16:19'),
(13,1,7,0,'submit',4,NULL,NULL,NULL,NULL,'2026-12-10 11:16:19'),
(14,1,7,1,'approve',5,75000.00,10,24.0000,'Meets criteria','2026-12-10 11:16:19');
/*!40000 ALTER TABLE `loan_approvals` ENABLE KEYS */;
UNLOCK TABLES;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE IF NOT EXISTS `loan_guarantors` (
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
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE IF NOT EXISTS `loan_product_versions` (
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
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `loan_product_versions` WRITE;
/*!40000 ALTER TABLE `loan_product_versions` DISABLE KEYS */;
INSERT INTO `loan_product_versions` VALUES
(1,1,1,1,'2025-12-10',NULL,25000.00,500000.00,100000.00,3,36,'monthly','flat',24.0000,'annual','percent',2.0000,0.00,500.00,0.00,'upfront','percent_month',3.0000,3,1,1,2.0000,1,'penalty,fee,interest,principal',1,'NIC copy,Utility bill',1,NULL,NULL,'one_period',NULL,NULL,NULL,'2026-12-10 11:16:19'),
(2,1,2,1,'2025-12-10',NULL,100000.00,2000000.00,500000.00,6,60,'monthly,fortnightly','reducing',26.0000,'annual','percent',1.5000,0.00,0.00,0.00,'financed','percent_month',2.0000,5,1,1,3.0000,1,'penalty,fee,interest,principal',2,'NIC copy,Business registration',2,NULL,NULL,'one_period',NULL,NULL,NULL,'2026-12-10 11:16:19'),
(3,1,3,1,'2025-12-10',NULL,10000.00,100000.00,30000.00,30,120,'daily,weekly','flat',3.0000,'monthly','fixed',500.0000,0.00,0.00,0.00,'upfront','fixed_day',20.0000,1,1,1,0.0000,1,'penalty,fee,interest,principal',0,NULL,1,NULL,NULL,'one_period',NULL,NULL,NULL,'2026-12-10 11:16:19');
/*!40000 ALTER TABLE `loan_product_versions` ENABLE KEYS */;
UNLOCK TABLES;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE IF NOT EXISTS `loan_products` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` int(10) unsigned NOT NULL,
  `code` varchar(20) NOT NULL,
  `name` varchar(120) NOT NULL,
  `description` text DEFAULT NULL,
  `category` enum('personal','business','emergency','group','vehicle','gold','custom') NOT NULL DEFAULT 'personal',
  `customer_type` varchar(50) DEFAULT NULL,
  `branch_ids` varchar(255) DEFAULT NULL,
  `status` enum('draft','active','inactive') NOT NULL DEFAULT 'active',
  `current_version_id` int(10) unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_product` (`tenant_id`,`code`),
  CONSTRAINT `loan_products_ibfk_1` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `loan_products` WRITE;
/*!40000 ALTER TABLE `loan_products` DISABLE KEYS */;
INSERT INTO `loan_products` VALUES
(1,1,'PL','Personal Loan','Monthly flat-rate personal loan','personal',NULL,NULL,'active',1,'2026-12-10 11:16:19'),
(2,1,'BL','Business Loan','Reducing balance business loan','business',NULL,NULL,'active',2,'2026-12-10 11:16:19'),
(3,1,'DL','Daily Micro Loan','Daily collection micro loan','emergency',NULL,NULL,'active',3,'2026-12-10 11:16:19');
/*!40000 ALTER TABLE `loan_products` ENABLE KEYS */;
UNLOCK TABLES;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE IF NOT EXISTS `loan_schedule_versions` (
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
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `loan_schedule_versions` WRITE;
/*!40000 ALTER TABLE `loan_schedule_versions` DISABLE KEYS */;
INSERT INTO `loan_schedule_versions` VALUES
(1,1,1,1,'Original contractual schedule','2026-06-13',1,NULL,NULL,'2026-12-10 11:16:19'),
(2,1,2,1,'Original contractual schedule','2026-07-13',1,NULL,NULL,'2026-12-10 11:16:19'),
(3,1,3,1,'Original contractual schedule','2026-08-12',1,NULL,NULL,'2026-12-10 11:16:19'),
(4,1,4,1,'Original contractual schedule','2026-09-06',1,NULL,NULL,'2026-12-10 11:16:19'),
(5,1,5,1,'Original contractual schedule','2026-10-31',1,NULL,NULL,'2026-12-10 11:16:19'),
(6,1,6,1,'Original contractual schedule','2026-10-11',1,NULL,NULL,'2026-12-10 11:16:19'),
(7,1,7,1,'Original contractual schedule','2026-05-24',1,NULL,NULL,'2026-12-10 11:16:19');
/*!40000 ALTER TABLE `loan_schedule_versions` ENABLE KEYS */;
UNLOCK TABLES;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE IF NOT EXISTS `loan_schedules` (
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
) ENGINE=InnoDB AUTO_INCREMENT=161 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `loan_schedules` WRITE;
/*!40000 ALTER TABLE `loan_schedules` DISABLE KEYS */;
INSERT INTO `loan_schedules` VALUES
(1,1,1,1,1,'2026-07-13',8333.33,2000.00,0.00,0.00,8333.33,2000.00,0.00,0.00,0.00,91666.67,NULL,'paid','2026-07-13'),
(2,1,1,1,2,'2026-08-13',8333.33,2000.00,0.00,0.00,8333.33,2000.00,0.00,0.00,0.00,83333.34,NULL,'paid','2026-08-13'),
(3,1,1,1,3,'2026-09-13',8333.33,2000.00,0.00,0.00,8333.33,2000.00,0.00,0.00,0.00,75000.01,NULL,'paid','2026-09-13'),
(4,1,1,1,4,'2026-10-13',8333.33,2000.00,0.00,0.00,8333.33,2000.00,0.00,0.00,0.00,66666.68,NULL,'paid','2026-10-13'),
(5,1,1,1,5,'2026-11-13',8333.33,2000.00,0.00,0.00,8333.33,2000.00,0.00,0.00,0.00,58333.35,NULL,'paid','2026-11-13'),
(6,1,1,1,6,'2026-12-13',8333.33,2000.00,0.00,0.00,0.00,0.00,0.00,0.00,0.00,50000.02,NULL,'pending',NULL),
(7,1,1,1,7,'2027-01-13',8333.33,2000.00,0.00,0.00,0.00,0.00,0.00,0.00,0.00,41666.69,NULL,'pending',NULL),
(8,1,1,1,8,'2027-02-13',8333.33,2000.00,0.00,0.00,0.00,0.00,0.00,0.00,0.00,33333.36,NULL,'pending',NULL),
(9,1,1,1,9,'2027-03-13',8333.33,2000.00,0.00,0.00,0.00,0.00,0.00,0.00,0.00,25000.03,NULL,'pending',NULL),
(10,1,1,1,10,'2027-04-13',8333.33,2000.00,0.00,0.00,0.00,0.00,0.00,0.00,0.00,16666.70,NULL,'pending',NULL),
(11,1,1,1,11,'2027-05-13',8333.33,2000.00,0.00,0.00,0.00,0.00,0.00,0.00,0.00,8333.37,NULL,'pending',NULL),
(12,1,1,1,12,'2027-06-13',8333.37,2000.00,0.00,0.00,0.00,0.00,0.00,0.00,0.00,0.00,NULL,'pending',NULL),
(13,1,2,2,1,'2026-08-13',8333.33,1000.00,0.00,0.00,8333.33,1000.00,0.00,0.00,0.00,41666.67,NULL,'paid','2026-08-13'),
(14,1,2,2,2,'2026-09-13',8333.33,1000.00,0.00,0.00,8333.33,1000.00,0.00,0.00,0.00,33333.34,NULL,'paid','2026-09-13'),
(15,1,2,2,3,'2026-10-13',8333.33,1000.00,0.00,513.33,0.00,0.00,0.00,0.00,0.00,25000.01,'2026-12-10','pending',NULL),
(16,1,2,2,4,'2026-11-13',8333.33,1000.00,0.00,224.00,0.00,0.00,0.00,0.00,0.00,16666.68,'2026-12-10','pending',NULL),
(17,1,2,2,5,'2026-12-13',8333.33,1000.00,0.00,0.00,0.00,0.00,0.00,0.00,0.00,8333.35,NULL,'pending',NULL),
(18,1,2,2,6,'2027-01-13',8333.35,1000.00,0.00,0.00,0.00,0.00,0.00,0.00,0.00,0.00,NULL,'pending',NULL),
(19,1,3,3,1,'2026-09-12',16103.95,10833.33,312.50,0.00,16103.95,10833.33,312.50,0.00,0.00,483896.05,NULL,'paid','2026-09-12'),
(20,1,3,3,2,'2026-10-12',16452.87,10484.41,312.50,0.00,16452.87,10484.41,312.50,0.00,0.00,467443.18,NULL,'paid','2026-10-12'),
(21,1,3,3,3,'2026-11-12',16809.34,10127.94,312.50,0.00,16809.34,10127.94,312.50,0.00,0.00,450633.84,NULL,'paid','2026-11-12'),
(22,1,3,3,4,'2026-12-12',17173.55,9763.73,312.50,0.00,0.00,0.00,0.00,0.00,0.00,433460.29,NULL,'pending',NULL),
(23,1,3,3,5,'2027-01-12',17545.64,9391.64,312.50,0.00,0.00,0.00,0.00,0.00,0.00,415914.65,NULL,'pending',NULL),
(24,1,3,3,6,'2027-02-12',17925.80,9011.48,312.50,0.00,0.00,0.00,0.00,0.00,0.00,397988.85,NULL,'pending',NULL),
(25,1,3,3,7,'2027-03-12',18314.19,8623.09,312.50,0.00,0.00,0.00,0.00,0.00,0.00,379674.66,NULL,'pending',NULL),
(26,1,3,3,8,'2027-04-12',18711.00,8226.28,312.50,0.00,0.00,0.00,0.00,0.00,0.00,360963.66,NULL,'pending',NULL),
(27,1,3,3,9,'2027-05-12',19116.40,7820.88,312.50,0.00,0.00,0.00,0.00,0.00,0.00,341847.26,NULL,'pending',NULL),
(28,1,3,3,10,'2027-06-12',19530.59,7406.69,312.50,0.00,0.00,0.00,0.00,0.00,0.00,322316.67,NULL,'pending',NULL),
(29,1,3,3,11,'2027-07-12',19953.75,6983.53,312.50,0.00,0.00,0.00,0.00,0.00,0.00,302362.92,NULL,'pending',NULL),
(30,1,3,3,12,'2027-08-12',20386.08,6551.20,312.50,0.00,0.00,0.00,0.00,0.00,0.00,281976.84,NULL,'pending',NULL),
(31,1,3,3,13,'2027-09-12',20827.78,6109.50,312.50,0.00,0.00,0.00,0.00,0.00,0.00,261149.06,NULL,'pending',NULL),
(32,1,3,3,14,'2027-10-12',21279.05,5658.23,312.50,0.00,0.00,0.00,0.00,0.00,0.00,239870.01,NULL,'pending',NULL),
(33,1,3,3,15,'2027-11-12',21740.10,5197.18,312.50,0.00,0.00,0.00,0.00,0.00,0.00,218129.91,NULL,'pending',NULL),
(34,1,3,3,16,'2027-12-12',22211.13,4726.15,312.50,0.00,0.00,0.00,0.00,0.00,0.00,195918.78,NULL,'pending',NULL),
(35,1,3,3,17,'2028-01-12',22692.37,4244.91,312.50,0.00,0.00,0.00,0.00,0.00,0.00,173226.41,NULL,'pending',NULL),
(36,1,3,3,18,'2028-02-12',23184.04,3753.24,312.50,0.00,0.00,0.00,0.00,0.00,0.00,150042.37,NULL,'pending',NULL),
(37,1,3,3,19,'2028-03-12',23686.36,3250.92,312.50,0.00,0.00,0.00,0.00,0.00,0.00,126356.01,NULL,'pending',NULL),
(38,1,3,3,20,'2028-04-12',24199.57,2737.71,312.50,0.00,0.00,0.00,0.00,0.00,0.00,102156.44,NULL,'pending',NULL),
(39,1,3,3,21,'2028-05-12',24723.89,2213.39,312.50,0.00,0.00,0.00,0.00,0.00,0.00,77432.55,NULL,'pending',NULL),
(40,1,3,3,22,'2028-06-12',25259.57,1677.71,312.50,0.00,0.00,0.00,0.00,0.00,0.00,52172.98,NULL,'pending',NULL),
(41,1,3,3,23,'2028-07-12',25806.87,1130.41,312.50,0.00,0.00,0.00,0.00,0.00,0.00,26366.11,NULL,'pending',NULL),
(42,1,3,3,24,'2028-08-12',26366.11,571.27,312.50,0.00,0.00,0.00,0.00,0.00,0.00,0.00,NULL,'pending',NULL),
(43,1,4,4,1,'2026-10-06',12500.00,3000.00,0.00,0.00,12500.00,3000.00,0.00,0.00,0.00,137500.00,NULL,'paid','2026-10-06'),
(44,1,4,4,2,'2026-11-06',12500.00,3000.00,0.00,0.00,12500.00,3000.00,0.00,0.00,0.00,125000.00,NULL,'paid','2026-11-06'),
(45,1,4,4,3,'2026-12-06',12500.00,3000.00,0.00,0.00,12500.00,3000.00,0.00,0.00,0.00,112500.00,NULL,'paid','2026-12-06'),
(46,1,4,4,4,'2027-01-06',12500.00,3000.00,0.00,0.00,0.00,0.00,0.00,0.00,0.00,100000.00,NULL,'pending',NULL),
(47,1,4,4,5,'2027-02-06',12500.00,3000.00,0.00,0.00,0.00,0.00,0.00,0.00,0.00,87500.00,NULL,'pending',NULL),
(48,1,4,4,6,'2027-03-06',12500.00,3000.00,0.00,0.00,0.00,0.00,0.00,0.00,0.00,75000.00,NULL,'pending',NULL),
(49,1,4,4,7,'2027-04-06',12500.00,3000.00,0.00,0.00,0.00,0.00,0.00,0.00,0.00,62500.00,NULL,'pending',NULL),
(50,1,4,4,8,'2027-05-06',12500.00,3000.00,0.00,0.00,0.00,0.00,0.00,0.00,0.00,50000.00,NULL,'pending',NULL),
(51,1,4,4,9,'2027-06-06',12500.00,3000.00,0.00,0.00,0.00,0.00,0.00,0.00,0.00,37500.00,NULL,'pending',NULL),
(52,1,4,4,10,'2027-07-06',12500.00,3000.00,0.00,0.00,0.00,0.00,0.00,0.00,0.00,25000.00,NULL,'pending',NULL),
(53,1,4,4,11,'2027-08-06',12500.00,3000.00,0.00,0.00,0.00,0.00,0.00,0.00,0.00,12500.00,NULL,'pending',NULL),
(54,1,4,4,12,'2027-09-06',12500.00,3000.00,0.00,0.00,0.00,0.00,0.00,0.00,0.00,0.00,NULL,'pending',NULL),
(55,1,5,5,1,'2026-11-01',500.00,29.58,0.00,0.00,500.00,29.58,0.00,0.00,0.00,29500.00,NULL,'paid','2026-11-01'),
(56,1,5,5,2,'2026-11-02',500.00,29.58,0.00,0.00,500.00,29.58,0.00,0.00,0.00,29000.00,NULL,'paid','2026-11-02'),
(57,1,5,5,3,'2026-11-03',500.00,29.58,0.00,0.00,500.00,29.58,0.00,0.00,0.00,28500.00,NULL,'paid','2026-11-03'),
(58,1,5,5,4,'2026-11-04',500.00,29.58,0.00,0.00,500.00,29.58,0.00,0.00,0.00,28000.00,NULL,'paid','2026-11-04'),
(59,1,5,5,5,'2026-11-05',500.00,29.58,0.00,0.00,500.00,29.58,0.00,0.00,0.00,27500.00,NULL,'paid','2026-11-05'),
(60,1,5,5,6,'2026-11-06',500.00,29.58,0.00,0.00,500.00,29.58,0.00,0.00,0.00,27000.00,NULL,'paid','2026-11-06'),
(61,1,5,5,7,'2026-11-07',500.00,29.58,0.00,0.00,500.00,29.58,0.00,0.00,0.00,26500.00,NULL,'paid','2026-11-07'),
(62,1,5,5,8,'2026-11-08',500.00,29.58,0.00,0.00,500.00,29.58,0.00,0.00,0.00,26000.00,NULL,'paid','2026-11-08'),
(63,1,5,5,9,'2026-11-09',500.00,29.58,0.00,0.00,500.00,29.58,0.00,0.00,0.00,25500.00,NULL,'paid','2026-11-09'),
(64,1,5,5,10,'2026-11-10',500.00,29.58,0.00,0.00,500.00,29.58,0.00,0.00,0.00,25000.00,NULL,'paid','2026-11-10'),
(65,1,5,5,11,'2026-11-11',500.00,29.58,0.00,0.00,500.00,29.58,0.00,0.00,0.00,24500.00,NULL,'paid','2026-11-11'),
(66,1,5,5,12,'2026-11-12',500.00,29.58,0.00,0.00,500.00,29.58,0.00,0.00,0.00,24000.00,NULL,'paid','2026-11-12'),
(67,1,5,5,13,'2026-11-13',500.00,29.58,0.00,0.00,500.00,29.58,0.00,0.00,0.00,23500.00,NULL,'paid','2026-11-13'),
(68,1,5,5,14,'2026-11-14',500.00,29.58,0.00,0.00,500.00,29.58,0.00,0.00,0.00,23000.00,NULL,'paid','2026-11-14'),
(69,1,5,5,15,'2026-11-15',500.00,29.58,0.00,0.00,500.00,29.58,0.00,0.00,0.00,22500.00,NULL,'paid','2026-11-15'),
(70,1,5,5,16,'2026-11-16',500.00,29.58,0.00,0.00,500.00,29.58,0.00,0.00,0.00,22000.00,NULL,'paid','2026-11-16'),
(71,1,5,5,17,'2026-11-17',500.00,29.58,0.00,0.00,500.00,29.58,0.00,0.00,0.00,21500.00,NULL,'paid','2026-11-17'),
(72,1,5,5,18,'2026-11-18',500.00,29.58,0.00,0.00,500.00,29.58,0.00,0.00,0.00,21000.00,NULL,'paid','2026-11-18'),
(73,1,5,5,19,'2026-11-19',500.00,29.58,0.00,0.00,500.00,29.58,0.00,0.00,0.00,20500.00,NULL,'paid','2026-11-19'),
(74,1,5,5,20,'2026-11-20',500.00,29.58,0.00,0.00,500.00,29.58,0.00,0.00,0.00,20000.00,NULL,'paid','2026-11-20'),
(75,1,5,5,21,'2026-11-21',500.00,29.58,0.00,0.00,500.00,29.58,0.00,0.00,0.00,19500.00,NULL,'paid','2026-11-21'),
(76,1,5,5,22,'2026-11-22',500.00,29.58,0.00,0.00,500.00,29.58,0.00,0.00,0.00,19000.00,NULL,'paid','2026-11-22'),
(77,1,5,5,23,'2026-11-23',500.00,29.58,0.00,0.00,500.00,29.58,0.00,0.00,0.00,18500.00,NULL,'paid','2026-11-23'),
(78,1,5,5,24,'2026-11-24',500.00,29.58,0.00,0.00,500.00,29.58,0.00,0.00,0.00,18000.00,NULL,'paid','2026-11-24'),
(79,1,5,5,25,'2026-11-25',500.00,29.58,0.00,0.00,500.00,29.58,0.00,0.00,0.00,17500.00,NULL,'paid','2026-11-25'),
(80,1,5,5,26,'2026-11-26',500.00,29.58,0.00,260.00,0.00,0.00,0.00,0.00,0.00,17000.00,'2026-12-10','pending',NULL),
(81,1,5,5,27,'2026-11-27',500.00,29.58,0.00,240.00,0.00,0.00,0.00,0.00,0.00,16500.00,'2026-12-10','pending',NULL),
(82,1,5,5,28,'2026-11-28',500.00,29.58,0.00,220.00,0.00,0.00,0.00,0.00,0.00,16000.00,'2026-12-10','pending',NULL),
(83,1,5,5,29,'2026-11-29',500.00,29.58,0.00,200.00,0.00,0.00,0.00,0.00,0.00,15500.00,'2026-12-10','pending',NULL),
(84,1,5,5,30,'2026-11-30',500.00,29.58,0.00,180.00,0.00,0.00,0.00,0.00,0.00,15000.00,'2026-12-10','pending',NULL),
(85,1,5,5,31,'2026-12-01',500.00,29.58,0.00,160.00,0.00,0.00,0.00,0.00,0.00,14500.00,'2026-12-10','pending',NULL),
(86,1,5,5,32,'2026-12-02',500.00,29.58,0.00,140.00,0.00,0.00,0.00,0.00,0.00,14000.00,'2026-12-10','pending',NULL),
(87,1,5,5,33,'2026-12-03',500.00,29.58,0.00,120.00,0.00,0.00,0.00,0.00,0.00,13500.00,'2026-12-10','pending',NULL),
(88,1,5,5,34,'2026-12-04',500.00,29.58,0.00,100.00,0.00,0.00,0.00,0.00,0.00,13000.00,'2026-12-10','pending',NULL),
(89,1,5,5,35,'2026-12-05',500.00,29.58,0.00,80.00,0.00,0.00,0.00,0.00,0.00,12500.00,'2026-12-10','pending',NULL),
(90,1,5,5,36,'2026-12-06',500.00,29.58,0.00,60.00,0.00,0.00,0.00,0.00,0.00,12000.00,'2026-12-10','pending',NULL),
(91,1,5,5,37,'2026-12-07',500.00,29.58,0.00,40.00,0.00,0.00,0.00,0.00,0.00,11500.00,'2026-12-10','pending',NULL),
(92,1,5,5,38,'2026-12-08',500.00,29.58,0.00,20.00,0.00,0.00,0.00,0.00,0.00,11000.00,'2026-12-10','pending',NULL),
(93,1,5,5,39,'2026-12-09',500.00,29.58,0.00,0.00,0.00,0.00,0.00,0.00,0.00,10500.00,NULL,'pending',NULL),
(94,1,5,5,40,'2026-12-10',500.00,29.58,0.00,0.00,0.00,0.00,0.00,0.00,0.00,10000.00,NULL,'pending',NULL),
(95,1,5,5,41,'2026-12-11',500.00,29.58,0.00,0.00,0.00,0.00,0.00,0.00,0.00,9500.00,NULL,'pending',NULL),
(96,1,5,5,42,'2026-12-12',500.00,29.58,0.00,0.00,0.00,0.00,0.00,0.00,0.00,9000.00,NULL,'pending',NULL),
(97,1,5,5,43,'2026-12-13',500.00,29.58,0.00,0.00,0.00,0.00,0.00,0.00,0.00,8500.00,NULL,'pending',NULL),
(98,1,5,5,44,'2026-12-14',500.00,29.58,0.00,0.00,0.00,0.00,0.00,0.00,0.00,8000.00,NULL,'pending',NULL),
(99,1,5,5,45,'2026-12-15',500.00,29.58,0.00,0.00,0.00,0.00,0.00,0.00,0.00,7500.00,NULL,'pending',NULL),
(100,1,5,5,46,'2026-12-16',500.00,29.58,0.00,0.00,0.00,0.00,0.00,0.00,0.00,7000.00,NULL,'pending',NULL),
(101,1,5,5,47,'2026-12-17',500.00,29.58,0.00,0.00,0.00,0.00,0.00,0.00,0.00,6500.00,NULL,'pending',NULL),
(102,1,5,5,48,'2026-12-18',500.00,29.58,0.00,0.00,0.00,0.00,0.00,0.00,0.00,6000.00,NULL,'pending',NULL),
(103,1,5,5,49,'2026-12-19',500.00,29.58,0.00,0.00,0.00,0.00,0.00,0.00,0.00,5500.00,NULL,'pending',NULL),
(104,1,5,5,50,'2026-12-20',500.00,29.58,0.00,0.00,0.00,0.00,0.00,0.00,0.00,5000.00,NULL,'pending',NULL),
(105,1,5,5,51,'2026-12-21',500.00,29.58,0.00,0.00,0.00,0.00,0.00,0.00,0.00,4500.00,NULL,'pending',NULL),
(106,1,5,5,52,'2026-12-22',500.00,29.58,0.00,0.00,0.00,0.00,0.00,0.00,0.00,4000.00,NULL,'pending',NULL),
(107,1,5,5,53,'2026-12-23',500.00,29.58,0.00,0.00,0.00,0.00,0.00,0.00,0.00,3500.00,NULL,'pending',NULL),
(108,1,5,5,54,'2026-12-24',500.00,29.58,0.00,0.00,0.00,0.00,0.00,0.00,0.00,3000.00,NULL,'pending',NULL),
(109,1,5,5,55,'2026-12-25',500.00,29.58,0.00,0.00,0.00,0.00,0.00,0.00,0.00,2500.00,NULL,'pending',NULL),
(110,1,5,5,56,'2026-12-26',500.00,29.58,0.00,0.00,0.00,0.00,0.00,0.00,0.00,2000.00,NULL,'pending',NULL),
(111,1,5,5,57,'2026-12-27',500.00,29.58,0.00,0.00,0.00,0.00,0.00,0.00,0.00,1500.00,NULL,'pending',NULL),
(112,1,5,5,58,'2026-12-28',500.00,29.58,0.00,0.00,0.00,0.00,0.00,0.00,0.00,1000.00,NULL,'pending',NULL),
(113,1,5,5,59,'2026-12-29',500.00,29.58,0.00,0.00,0.00,0.00,0.00,0.00,0.00,500.00,NULL,'pending',NULL),
(114,1,5,5,60,'2026-12-30',500.00,30.12,0.00,0.00,0.00,0.00,0.00,0.00,0.00,0.00,NULL,'pending',NULL),
(115,1,6,6,1,'2026-11-11',14899.17,17333.33,333.33,0.00,14899.17,17333.33,333.33,0.00,0.00,785100.83,NULL,'paid','2026-11-11'),
(116,1,6,6,2,'2026-12-11',15221.98,17010.52,333.33,0.00,0.00,0.00,0.00,0.00,0.00,769878.85,NULL,'pending',NULL),
(117,1,6,6,3,'2027-01-11',15551.79,16680.71,333.33,0.00,0.00,0.00,0.00,0.00,0.00,754327.06,NULL,'pending',NULL),
(118,1,6,6,4,'2027-02-11',15888.75,16343.75,333.33,0.00,0.00,0.00,0.00,0.00,0.00,738438.31,NULL,'pending',NULL),
(119,1,6,6,5,'2027-03-11',16233.00,15999.50,333.33,0.00,0.00,0.00,0.00,0.00,0.00,722205.31,NULL,'pending',NULL),
(120,1,6,6,6,'2027-04-11',16584.72,15647.78,333.33,0.00,0.00,0.00,0.00,0.00,0.00,705620.59,NULL,'pending',NULL),
(121,1,6,6,7,'2027-05-11',16944.05,15288.45,333.33,0.00,0.00,0.00,0.00,0.00,0.00,688676.54,NULL,'pending',NULL),
(122,1,6,6,8,'2027-06-11',17311.17,14921.33,333.33,0.00,0.00,0.00,0.00,0.00,0.00,671365.37,NULL,'pending',NULL),
(123,1,6,6,9,'2027-07-11',17686.25,14546.25,333.33,0.00,0.00,0.00,0.00,0.00,0.00,653679.12,NULL,'pending',NULL),
(124,1,6,6,10,'2027-08-11',18069.45,14163.05,333.33,0.00,0.00,0.00,0.00,0.00,0.00,635609.67,NULL,'pending',NULL),
(125,1,6,6,11,'2027-09-11',18460.96,13771.54,333.33,0.00,0.00,0.00,0.00,0.00,0.00,617148.71,NULL,'pending',NULL),
(126,1,6,6,12,'2027-10-11',18860.94,13371.56,333.33,0.00,0.00,0.00,0.00,0.00,0.00,598287.77,NULL,'pending',NULL),
(127,1,6,6,13,'2027-11-11',19269.60,12962.90,333.33,0.00,0.00,0.00,0.00,0.00,0.00,579018.17,NULL,'pending',NULL),
(128,1,6,6,14,'2027-12-11',19687.11,12545.39,333.33,0.00,0.00,0.00,0.00,0.00,0.00,559331.06,NULL,'pending',NULL),
(129,1,6,6,15,'2028-01-11',20113.66,12118.84,333.33,0.00,0.00,0.00,0.00,0.00,0.00,539217.40,NULL,'pending',NULL),
(130,1,6,6,16,'2028-02-11',20549.46,11683.04,333.33,0.00,0.00,0.00,0.00,0.00,0.00,518667.94,NULL,'pending',NULL),
(131,1,6,6,17,'2028-03-11',20994.69,11237.81,333.33,0.00,0.00,0.00,0.00,0.00,0.00,497673.25,NULL,'pending',NULL),
(132,1,6,6,18,'2028-04-11',21449.58,10782.92,333.33,0.00,0.00,0.00,0.00,0.00,0.00,476223.67,NULL,'pending',NULL),
(133,1,6,6,19,'2028-05-11',21914.32,10318.18,333.33,0.00,0.00,0.00,0.00,0.00,0.00,454309.35,NULL,'pending',NULL),
(134,1,6,6,20,'2028-06-11',22389.13,9843.37,333.33,0.00,0.00,0.00,0.00,0.00,0.00,431920.22,NULL,'pending',NULL),
(135,1,6,6,21,'2028-07-11',22874.23,9358.27,333.33,0.00,0.00,0.00,0.00,0.00,0.00,409045.99,NULL,'pending',NULL),
(136,1,6,6,22,'2028-08-11',23369.84,8862.66,333.33,0.00,0.00,0.00,0.00,0.00,0.00,385676.15,NULL,'pending',NULL),
(137,1,6,6,23,'2028-09-11',23876.18,8356.32,333.33,0.00,0.00,0.00,0.00,0.00,0.00,361799.97,NULL,'pending',NULL),
(138,1,6,6,24,'2028-10-11',24393.50,7839.00,333.33,0.00,0.00,0.00,0.00,0.00,0.00,337406.47,NULL,'pending',NULL),
(139,1,6,6,25,'2028-11-11',24922.03,7310.47,333.33,0.00,0.00,0.00,0.00,0.00,0.00,312484.44,NULL,'pending',NULL),
(140,1,6,6,26,'2028-12-11',25462.00,6770.50,333.33,0.00,0.00,0.00,0.00,0.00,0.00,287022.44,NULL,'pending',NULL),
(141,1,6,6,27,'2029-01-11',26013.68,6218.82,333.33,0.00,0.00,0.00,0.00,0.00,0.00,261008.76,NULL,'pending',NULL),
(142,1,6,6,28,'2029-02-11',26577.31,5655.19,333.33,0.00,0.00,0.00,0.00,0.00,0.00,234431.45,NULL,'pending',NULL),
(143,1,6,6,29,'2029-03-11',27153.15,5079.35,333.33,0.00,0.00,0.00,0.00,0.00,0.00,207278.30,NULL,'pending',NULL),
(144,1,6,6,30,'2029-04-11',27741.47,4491.03,333.33,0.00,0.00,0.00,0.00,0.00,0.00,179536.83,NULL,'pending',NULL),
(145,1,6,6,31,'2029-05-11',28342.54,3889.96,333.33,0.00,0.00,0.00,0.00,0.00,0.00,151194.29,NULL,'pending',NULL),
(146,1,6,6,32,'2029-06-11',28956.62,3275.88,333.33,0.00,0.00,0.00,0.00,0.00,0.00,122237.67,NULL,'pending',NULL),
(147,1,6,6,33,'2029-07-11',29584.02,2648.48,333.33,0.00,0.00,0.00,0.00,0.00,0.00,92653.65,NULL,'pending',NULL),
(148,1,6,6,34,'2029-08-11',30225.00,2007.50,333.33,0.00,0.00,0.00,0.00,0.00,0.00,62428.65,NULL,'pending',NULL),
(149,1,6,6,35,'2029-09-11',30879.88,1352.62,333.33,0.00,0.00,0.00,0.00,0.00,0.00,31548.77,NULL,'pending',NULL),
(150,1,6,6,36,'2029-10-11',31548.77,683.56,333.45,0.00,0.00,0.00,0.00,0.00,0.00,0.00,NULL,'pending',NULL),
(151,1,7,7,1,'2026-06-24',7500.00,1500.00,0.00,0.00,7500.00,1500.00,0.00,0.00,0.00,67500.00,NULL,'paid','2026-06-24'),
(152,1,7,7,2,'2026-07-24',7500.00,1500.00,0.00,0.00,7500.00,1500.00,0.00,0.00,0.00,60000.00,NULL,'paid','2026-07-24'),
(153,1,7,7,3,'2026-08-24',7500.00,1500.00,0.00,0.00,7500.00,1500.00,0.00,0.00,0.00,52500.00,NULL,'paid','2026-08-24'),
(154,1,7,7,4,'2026-09-24',7500.00,1500.00,0.00,0.00,7500.00,1500.00,0.00,0.00,0.00,45000.00,NULL,'paid','2026-09-24'),
(155,1,7,7,5,'2026-10-24',7500.00,1500.00,0.00,0.00,7500.00,1500.00,0.00,0.00,0.00,37500.00,NULL,'paid','2026-10-24'),
(156,1,7,7,6,'2026-11-24',7500.00,1500.00,0.00,0.00,7500.00,1500.00,0.00,0.00,0.00,30000.00,NULL,'paid','2026-11-24'),
(157,1,7,7,7,'2026-12-24',7500.00,1500.00,0.00,0.00,0.00,0.00,0.00,0.00,0.00,22500.00,NULL,'pending',NULL),
(158,1,7,7,8,'2027-01-24',7500.00,1500.00,0.00,0.00,0.00,0.00,0.00,0.00,0.00,15000.00,NULL,'pending',NULL),
(159,1,7,7,9,'2027-02-24',7500.00,1500.00,0.00,0.00,0.00,0.00,0.00,0.00,0.00,7500.00,NULL,'pending',NULL),
(160,1,7,7,10,'2027-03-24',7500.00,1500.00,0.00,0.00,0.00,0.00,0.00,0.00,0.00,0.00,NULL,'pending',NULL);
/*!40000 ALTER TABLE `loan_schedules` ENABLE KEYS */;
UNLOCK TABLES;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE IF NOT EXISTS `loan_transactions` (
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
) ENGINE=InnoDB AUTO_INCREMENT=53 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `loan_transactions` WRITE;
/*!40000 ALTER TABLE `loan_transactions` DISABLE KEYS */;
INSERT INTO `loan_transactions` VALUES
(1,1,1,1,'DSB-000001','disbursement','2026-06-13',97500.00,100000.00,0.00,2500.00,0.00,0.00,'cash',NULL,1,NULL,NULL,'web',NULL,0,2,100000.00,NULL,'2026-12-10 11:16:19',NULL),
(2,1,1,1,'RCP-000001','repayment','2026-07-13',10333.33,8333.33,2000.00,0.00,0.00,0.00,'cash',NULL,1,NULL,NULL,'web',NULL,0,3,113666.67,NULL,'2026-12-10 11:16:19',NULL),
(3,1,1,1,'RCP-000002','repayment','2026-08-13',10333.33,8333.33,2000.00,0.00,0.00,0.00,'cash',NULL,1,NULL,NULL,'web',NULL,0,4,103333.34,NULL,'2026-12-10 11:16:19',NULL),
(4,1,1,1,'RCP-000003','repayment','2026-09-13',10333.33,8333.33,2000.00,0.00,0.00,0.00,'cash',NULL,1,NULL,NULL,'web',NULL,0,5,93000.01,NULL,'2026-12-10 11:16:19',NULL),
(5,1,1,1,'RCP-000004','repayment','2026-10-13',10333.33,8333.33,2000.00,0.00,0.00,0.00,'cash',NULL,1,NULL,NULL,'web',NULL,0,6,82666.68,NULL,'2026-12-10 11:16:19',NULL),
(6,1,1,1,'RCP-000005','repayment','2026-11-13',10333.33,8333.33,2000.00,0.00,0.00,0.00,'cash',NULL,1,NULL,NULL,'web',NULL,0,7,72333.35,NULL,'2026-12-10 11:16:19',NULL),
(7,1,1,2,'DSB-000002','disbursement','2026-07-13',48500.00,50000.00,0.00,1500.00,0.00,0.00,'cash',NULL,1,NULL,NULL,'web',NULL,0,8,50000.00,NULL,'2026-12-10 11:16:19',NULL),
(8,1,1,2,'RCP-000006','repayment','2026-08-13',9333.33,8333.33,1000.00,0.00,0.00,0.00,'cash',NULL,1,NULL,NULL,'web',NULL,0,9,46666.67,NULL,'2026-12-10 11:16:19',NULL),
(9,1,1,2,'RCP-000007','repayment','2026-09-13',9333.33,8333.33,1000.00,0.00,0.00,0.00,'cash',NULL,1,NULL,NULL,'web',NULL,0,10,37333.34,NULL,'2026-12-10 11:16:19',NULL),
(10,1,1,3,'DSB-000003','disbursement','2026-08-12',500000.00,500000.00,0.00,0.00,0.00,0.00,'cash',NULL,1,NULL,NULL,'web',NULL,0,11,500000.00,NULL,'2026-12-10 11:16:19',NULL),
(11,1,1,3,'RCP-000008','repayment','2026-09-12',27249.78,16103.95,10833.33,312.50,0.00,0.00,'cash',NULL,1,NULL,NULL,'web',NULL,0,12,626745.04,NULL,'2026-12-10 11:16:19',NULL),
(12,1,1,3,'RCP-000009','repayment','2026-10-12',27249.78,16452.87,10484.41,312.50,0.00,0.00,'cash',NULL,1,NULL,NULL,'web',NULL,0,13,599495.26,NULL,'2026-12-10 11:16:19',NULL),
(13,1,1,3,'RCP-000010','repayment','2026-11-12',27249.78,16809.34,10127.94,312.50,0.00,0.00,'cash',NULL,1,NULL,NULL,'web',NULL,0,14,572245.48,NULL,'2026-12-10 11:16:19',NULL),
(14,1,2,4,'DSB-000004','disbursement','2026-09-06',146500.00,150000.00,0.00,3500.00,0.00,0.00,'cash',NULL,1,NULL,NULL,'web',NULL,0,15,150000.00,NULL,'2026-12-10 11:16:19',NULL),
(15,1,2,4,'RCP-000011','repayment','2026-10-06',15500.00,12500.00,3000.00,0.00,0.00,0.00,'cash',NULL,1,NULL,NULL,'web',NULL,0,16,170500.00,NULL,'2026-12-10 11:16:19',NULL),
(16,1,2,4,'RCP-000012','repayment','2026-11-06',15500.00,12500.00,3000.00,0.00,0.00,0.00,'cash',NULL,1,NULL,NULL,'web',NULL,0,17,155000.00,NULL,'2026-12-10 11:16:19',NULL),
(17,1,2,4,'RCP-000013','repayment','2026-12-06',15500.00,12500.00,3000.00,0.00,0.00,0.00,'cash',NULL,1,NULL,NULL,'web',NULL,0,18,139500.00,NULL,'2026-12-10 11:16:19',NULL),
(18,1,1,5,'DSB-000005','disbursement','2026-10-31',29500.00,30000.00,0.00,500.00,0.00,0.00,'cash',NULL,1,NULL,NULL,'web',NULL,0,19,30000.00,NULL,'2026-12-10 11:16:19',NULL),
(19,1,1,5,'RCP-000014','repayment','2026-11-01',529.58,500.00,29.58,0.00,0.00,0.00,'cash',NULL,1,NULL,NULL,'web',NULL,0,20,31245.76,NULL,'2026-12-10 11:16:19',NULL),
(20,1,1,5,'RCP-000015','repayment','2026-11-02',529.58,500.00,29.58,0.00,0.00,0.00,'cash',NULL,1,NULL,NULL,'web',NULL,0,21,30716.18,NULL,'2026-12-10 11:16:19',NULL),
(21,1,1,5,'RCP-000016','repayment','2026-11-03',529.58,500.00,29.58,0.00,0.00,0.00,'cash',NULL,1,NULL,NULL,'web',NULL,0,22,30186.60,NULL,'2026-12-10 11:16:19',NULL),
(22,1,1,5,'RCP-000017','repayment','2026-11-04',529.58,500.00,29.58,0.00,0.00,0.00,'cash',NULL,1,NULL,NULL,'web',NULL,0,23,29657.02,NULL,'2026-12-10 11:16:19',NULL),
(23,1,1,5,'RCP-000018','repayment','2026-11-05',529.58,500.00,29.58,0.00,0.00,0.00,'cash',NULL,1,NULL,NULL,'web',NULL,0,24,29127.44,NULL,'2026-12-10 11:16:19',NULL),
(24,1,1,5,'RCP-000019','repayment','2026-11-06',529.58,500.00,29.58,0.00,0.00,0.00,'cash',NULL,1,NULL,NULL,'web',NULL,0,25,28597.86,NULL,'2026-12-10 11:16:19',NULL),
(25,1,1,5,'RCP-000020','repayment','2026-11-07',529.58,500.00,29.58,0.00,0.00,0.00,'cash',NULL,1,NULL,NULL,'web',NULL,0,26,28068.28,NULL,'2026-12-10 11:16:19',NULL),
(26,1,1,5,'RCP-000021','repayment','2026-11-08',529.58,500.00,29.58,0.00,0.00,0.00,'cash',NULL,1,NULL,NULL,'web',NULL,0,27,27538.70,NULL,'2026-12-10 11:16:19',NULL),
(27,1,1,5,'RCP-000022','repayment','2026-11-09',529.58,500.00,29.58,0.00,0.00,0.00,'cash',NULL,1,NULL,NULL,'web',NULL,0,28,27009.12,NULL,'2026-12-10 11:16:19',NULL),
(28,1,1,5,'RCP-000023','repayment','2026-11-10',529.58,500.00,29.58,0.00,0.00,0.00,'cash',NULL,1,NULL,NULL,'web',NULL,0,29,26479.54,NULL,'2026-12-10 11:16:19',NULL),
(29,1,1,5,'RCP-000024','repayment','2026-11-11',529.58,500.00,29.58,0.00,0.00,0.00,'cash',NULL,1,NULL,NULL,'web',NULL,0,30,25949.96,NULL,'2026-12-10 11:16:19',NULL),
(30,1,1,5,'RCP-000025','repayment','2026-11-12',529.58,500.00,29.58,0.00,0.00,0.00,'cash',NULL,1,NULL,NULL,'web',NULL,0,31,25420.38,NULL,'2026-12-10 11:16:19',NULL),
(31,1,1,5,'RCP-000026','repayment','2026-11-13',529.58,500.00,29.58,0.00,0.00,0.00,'cash',NULL,1,NULL,NULL,'web',NULL,0,32,24890.80,NULL,'2026-12-10 11:16:19',NULL),
(32,1,1,5,'RCP-000027','repayment','2026-11-14',529.58,500.00,29.58,0.00,0.00,0.00,'cash',NULL,1,NULL,NULL,'web',NULL,0,33,24361.22,NULL,'2026-12-10 11:16:19',NULL),
(33,1,1,5,'RCP-000028','repayment','2026-11-15',529.58,500.00,29.58,0.00,0.00,0.00,'cash',NULL,1,NULL,NULL,'web',NULL,0,34,23831.64,NULL,'2026-12-10 11:16:19',NULL),
(34,1,1,5,'RCP-000029','repayment','2026-11-16',529.58,500.00,29.58,0.00,0.00,0.00,'cash',NULL,1,NULL,NULL,'web',NULL,0,35,23302.06,NULL,'2026-12-10 11:16:19',NULL),
(35,1,1,5,'RCP-000030','repayment','2026-11-17',529.58,500.00,29.58,0.00,0.00,0.00,'cash',NULL,1,NULL,NULL,'web',NULL,0,36,22772.48,NULL,'2026-12-10 11:16:19',NULL),
(36,1,1,5,'RCP-000031','repayment','2026-11-18',529.58,500.00,29.58,0.00,0.00,0.00,'cash',NULL,1,NULL,NULL,'web',NULL,0,37,22242.90,NULL,'2026-12-10 11:16:19',NULL),
(37,1,1,5,'RCP-000032','repayment','2026-11-19',529.58,500.00,29.58,0.00,0.00,0.00,'cash',NULL,1,NULL,NULL,'web',NULL,0,38,21713.32,NULL,'2026-12-10 11:16:19',NULL),
(38,1,1,5,'RCP-000033','repayment','2026-11-20',529.58,500.00,29.58,0.00,0.00,0.00,'cash',NULL,1,NULL,NULL,'web',NULL,0,39,21183.74,NULL,'2026-12-10 11:16:19',NULL),
(39,1,1,5,'RCP-000034','repayment','2026-11-21',529.58,500.00,29.58,0.00,0.00,0.00,'cash',NULL,1,NULL,NULL,'web',NULL,0,40,20654.16,NULL,'2026-12-10 11:16:19',NULL),
(40,1,1,5,'RCP-000035','repayment','2026-11-22',529.58,500.00,29.58,0.00,0.00,0.00,'cash',NULL,1,NULL,NULL,'web',NULL,0,41,20124.58,NULL,'2026-12-10 11:16:19',NULL),
(41,1,1,5,'RCP-000036','repayment','2026-11-23',529.58,500.00,29.58,0.00,0.00,0.00,'cash',NULL,1,NULL,NULL,'web',NULL,0,42,19595.00,NULL,'2026-12-10 11:16:19',NULL),
(42,1,1,5,'RCP-000037','repayment','2026-11-24',529.58,500.00,29.58,0.00,0.00,0.00,'cash',NULL,1,NULL,NULL,'web',NULL,0,43,19065.42,NULL,'2026-12-10 11:16:19',NULL),
(43,1,1,5,'RCP-000038','repayment','2026-11-25',529.58,500.00,29.58,0.00,0.00,0.00,'cash',NULL,1,NULL,NULL,'web',NULL,0,44,18535.84,NULL,'2026-12-10 11:16:19',NULL),
(44,1,1,6,'DSB-000006','disbursement','2026-10-11',800000.00,800000.00,0.00,0.00,0.00,0.00,'cash',NULL,1,NULL,NULL,'web',NULL,0,45,800000.00,NULL,'2026-12-10 11:16:19',NULL),
(45,1,1,6,'RCP-000039','repayment','2026-11-11',32565.83,14899.17,17333.33,333.33,0.00,0.00,'cash',NULL,1,NULL,NULL,'web',NULL,0,46,1139804.00,NULL,'2026-12-10 11:16:19',NULL),
(46,1,1,7,'DSB-000007','disbursement','2026-05-24',73000.00,75000.00,0.00,2000.00,0.00,0.00,'cash',NULL,1,NULL,NULL,'web',NULL,0,47,75000.00,NULL,'2026-12-10 11:16:19',NULL),
(47,1,1,7,'RCP-000040','repayment','2026-06-24',9000.00,7500.00,1500.00,0.00,0.00,0.00,'cash',NULL,1,NULL,NULL,'web',NULL,0,48,81000.00,NULL,'2026-12-10 11:16:19',NULL),
(48,1,1,7,'RCP-000041','repayment','2026-07-24',9000.00,7500.00,1500.00,0.00,0.00,0.00,'cash',NULL,1,NULL,NULL,'web',NULL,0,49,72000.00,NULL,'2026-12-10 11:16:19',NULL),
(49,1,1,7,'RCP-000042','repayment','2026-08-24',9000.00,7500.00,1500.00,0.00,0.00,0.00,'cash',NULL,1,NULL,NULL,'web',NULL,0,50,63000.00,NULL,'2026-12-10 11:16:19',NULL),
(50,1,1,7,'RCP-000043','repayment','2026-09-24',9000.00,7500.00,1500.00,0.00,0.00,0.00,'cash',NULL,1,NULL,NULL,'web',NULL,0,51,54000.00,NULL,'2026-12-10 11:16:19',NULL),
(51,1,1,7,'RCP-000044','repayment','2026-10-24',9000.00,7500.00,1500.00,0.00,0.00,0.00,'cash',NULL,1,NULL,NULL,'web',NULL,0,52,45000.00,NULL,'2026-12-10 11:16:19',NULL),
(52,1,1,7,'RCP-000045','repayment','2026-11-24',9000.00,7500.00,1500.00,0.00,0.00,0.00,'cash',NULL,1,NULL,NULL,'web',NULL,0,53,36000.00,NULL,'2026-12-10 11:16:19',NULL);
/*!40000 ALTER TABLE `loan_transactions` ENABLE KEYS */;
UNLOCK TABLES;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE IF NOT EXISTS `loans` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` int(10) unsigned NOT NULL,
  `branch_id` int(10) unsigned NOT NULL,
  `customer_id` int(10) unsigned NOT NULL,
  `application_id` int(10) unsigned NOT NULL,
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
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `loans` WRITE;
/*!40000 ALTER TABLE `loans` DISABLE KEYS */;
INSERT INTO `loans` VALUES
(1,1,1,1,1,1,4,'LN-000001',100000.00,'flat',24.0000,'annual',12,'monthly',24000.00,2500.00,2500.00,97500.00,124000.00,'2026-06-13','2026-07-13','2027-06-13','active','cash',NULL,1,0,0.00,NULL,'{\"inputs\":{\"principal\":\"100000.00\",\"rate\":\"24.0000\",\"rate_period\":\"annual\",\"term\":12,\"frequency\":\"monthly\",\"method\":\"flat\",\"start_date\":\"2026-06-13\",\"first_due_rule\":\"one_period\",\"due_day\":null,\"processing_fee_type\":\"percent\",\"processing_fee\":\"2.0000\",\"service_fee\":\"0.00\",\"documentation_fee\":\"500.00\",\"insurance_fee\":\"0.00\",\"fee_collection\":\"upfront\"},\"result\":{\"principal\":\"100000.00\",\"term\":12,\"frequency\":\"monthly\",\"method\":\"flat\",\"annual_rate\":\"24.000000\",\"fees\":{\"processing\":\"2000.00\",\"service\":\"0.00\",\"documentation\":\"500.00\",\"insurance\":\"0.00\"},\"total_fees\":\"2500.00\",\"upfront_fees\":\"2500.00\",\"fee_collection\":\"upfront\",\"net_disbursed\":\"97500.00\",\"total_interest\":\"24000.00\",\"total_payable\":\"124000.00\",\"instalment\":\"10333.33\",\"first_due_date\":\"2026-07-13\",\"maturity_date\":\"2027-06-13\",\"effective_annual_rate\":\"46.89\",\"schedule\":[{\"inst_no\":1,\"due_date\":\"2026-07-13\",\"principal\":\"8333.33\",\"interest\":\"2000.00\",\"fee\":\"0.00\",\"total\":\"10333.33\",\"balance\":\"91666.67\"},{\"inst_no\":2,\"due_date\":\"2026-08-13\",\"principal\":\"8333.33\",\"interest\":\"2000.00\",\"fee\":\"0.00\",\"total\":\"10333.33\",\"balance\":\"83333.34\"},{\"inst_no\":3,\"due_date\":\"2026-09-13\",\"principal\":\"8333.33\",\"interest\":\"2000.00\",\"fee\":\"0.00\",\"total\":\"10333.33\",\"balance\":\"75000.01\"},{\"inst_no\":4,\"due_date\":\"2026-10-13\",\"principal\":\"8333.33\",\"interest\":\"2000.00\",\"fee\":\"0.00\",\"total\":\"10333.33\",\"balance\":\"66666.68\"},{\"inst_no\":5,\"due_date\":\"2026-11-13\",\"principal\":\"8333.33\",\"interest\":\"2000.00\",\"fee\":\"0.00\",\"total\":\"10333.33\",\"balance\":\"58333.35\"},{\"inst_no\":6,\"due_date\":\"2026-12-13\",\"principal\":\"8333.33\",\"interest\":\"2000.00\",\"fee\":\"0.00\",\"total\":\"10333.33\",\"balance\":\"50000.02\"},{\"inst_no\":7,\"due_date\":\"2027-01-13\",\"principal\":\"8333.33\",\"interest\":\"2000.00\",\"fee\":\"0.00\",\"total\":\"10333.33\",\"balance\":\"41666.69\"},{\"inst_no\":8,\"due_date\":\"2027-02-13\",\"principal\":\"8333.33\",\"interest\":\"2000.00\",\"fee\":\"0.00\",\"total\":\"10333.33\",\"balance\":\"33333.36\"},{\"inst_no\":9,\"due_date\":\"2027-03-13\",\"principal\":\"8333.33\",\"interest\":\"2000.00\",\"fee\":\"0.00\",\"total\":\"10333.33\",\"balance\":\"25000.03\"},{\"inst_no\":10,\"due_date\":\"2027-04-13\",\"principal\":\"8333.33\",\"interest\":\"2000.00\",\"fee\":\"0.00\",\"total\":\"10333.33\",\"balance\":\"16666.70\"},{\"inst_no\":11,\"due_date\":\"2027-05-13\",\"principal\":\"8333.33\",\"interest\":\"2000.00\",\"fee\":\"0.00\",\"total\":\"10333.33\",\"balance\":\"8333.37\"},{\"inst_no\":12,\"due_date\":\"2027-06-13\",\"principal\":\"8333.37\",\"interest\":\"2000.00\",\"fee\":\"0.00\",\"total\":\"10333.37\",\"balance\":\"0.00\"}]}}',7,'2026-12-10 11:16:19'),
(2,1,1,2,2,1,4,'LN-000002',50000.00,'flat',24.0000,'annual',6,'monthly',6000.00,1500.00,1500.00,48500.00,56000.00,'2026-07-13','2026-08-13','2027-01-13','active','cash',NULL,1,58,19403.99,NULL,'{\"inputs\":{\"principal\":\"50000.00\",\"rate\":\"24.0000\",\"rate_period\":\"annual\",\"term\":6,\"frequency\":\"monthly\",\"method\":\"flat\",\"start_date\":\"2026-07-13\",\"first_due_rule\":\"one_period\",\"due_day\":null,\"processing_fee_type\":\"percent\",\"processing_fee\":\"2.0000\",\"service_fee\":\"0.00\",\"documentation_fee\":\"500.00\",\"insurance_fee\":\"0.00\",\"fee_collection\":\"upfront\"},\"result\":{\"principal\":\"50000.00\",\"term\":6,\"frequency\":\"monthly\",\"method\":\"flat\",\"annual_rate\":\"24.000000\",\"fees\":{\"processing\":\"1000.00\",\"service\":\"0.00\",\"documentation\":\"500.00\",\"insurance\":\"0.00\"},\"total_fees\":\"1500.00\",\"upfront_fees\":\"1500.00\",\"fee_collection\":\"upfront\",\"net_disbursed\":\"48500.00\",\"total_interest\":\"6000.00\",\"total_payable\":\"56000.00\",\"instalment\":\"9333.33\",\"first_due_date\":\"2026-08-13\",\"maturity_date\":\"2027-01-13\",\"effective_annual_rate\":\"51.24\",\"schedule\":[{\"inst_no\":1,\"due_date\":\"2026-08-13\",\"principal\":\"8333.33\",\"interest\":\"1000.00\",\"fee\":\"0.00\",\"total\":\"9333.33\",\"balance\":\"41666.67\"},{\"inst_no\":2,\"due_date\":\"2026-09-13\",\"principal\":\"8333.33\",\"interest\":\"1000.00\",\"fee\":\"0.00\",\"total\":\"9333.33\",\"balance\":\"33333.34\"},{\"inst_no\":3,\"due_date\":\"2026-10-13\",\"principal\":\"8333.33\",\"interest\":\"1000.00\",\"fee\":\"0.00\",\"total\":\"9333.33\",\"balance\":\"25000.01\"},{\"inst_no\":4,\"due_date\":\"2026-11-13\",\"principal\":\"8333.33\",\"interest\":\"1000.00\",\"fee\":\"0.00\",\"total\":\"9333.33\",\"balance\":\"16666.68\"},{\"inst_no\":5,\"due_date\":\"2026-12-13\",\"principal\":\"8333.33\",\"interest\":\"1000.00\",\"fee\":\"0.00\",\"total\":\"9333.33\",\"balance\":\"8333.35\"},{\"inst_no\":6,\"due_date\":\"2027-01-13\",\"principal\":\"8333.35\",\"interest\":\"1000.00\",\"fee\":\"0.00\",\"total\":\"9333.35\",\"balance\":\"0.00\"}]}}',7,'2026-12-10 11:16:19'),
(3,1,1,3,3,2,4,'LN-000003',500000.00,'reducing',26.0000,'annual',24,'monthly',146494.82,7500.00,0.00,500000.00,653994.82,'2026-08-12','2026-09-12','2028-08-12','active','cash',NULL,1,0,0.00,NULL,'{\"inputs\":{\"principal\":\"500000.00\",\"rate\":\"26.0000\",\"rate_period\":\"annual\",\"term\":24,\"frequency\":\"monthly\",\"method\":\"reducing\",\"start_date\":\"2026-08-12\",\"first_due_rule\":\"one_period\",\"due_day\":null,\"processing_fee_type\":\"percent\",\"processing_fee\":\"1.5000\",\"service_fee\":\"0.00\",\"documentation_fee\":\"0.00\",\"insurance_fee\":\"0.00\",\"fee_collection\":\"financed\"},\"result\":{\"principal\":\"500000.00\",\"term\":24,\"frequency\":\"monthly\",\"method\":\"reducing\",\"annual_rate\":\"26.000000\",\"fees\":{\"processing\":\"7500.00\",\"service\":\"0.00\",\"documentation\":\"0.00\",\"insurance\":\"0.00\"},\"total_fees\":\"7500.00\",\"upfront_fees\":\"0.00\",\"fee_collection\":\"financed\",\"net_disbursed\":\"500000.00\",\"total_interest\":\"146494.82\",\"total_payable\":\"653994.82\",\"instalment\":\"27249.78\",\"first_due_date\":\"2026-09-12\",\"maturity_date\":\"2028-08-12\",\"effective_annual_rate\":\"27.24\",\"schedule\":[{\"inst_no\":1,\"due_date\":\"2026-09-12\",\"principal\":\"16103.95\",\"interest\":\"10833.33\",\"fee\":\"312.50\",\"total\":\"27249.78\",\"balance\":\"483896.05\"},{\"inst_no\":2,\"due_date\":\"2026-10-12\",\"principal\":\"16452.87\",\"interest\":\"10484.41\",\"fee\":\"312.50\",\"total\":\"27249.78\",\"balance\":\"467443.18\"},{\"inst_no\":3,\"due_date\":\"2026-11-12\",\"principal\":\"16809.34\",\"interest\":\"10127.94\",\"fee\":\"312.50\",\"total\":\"27249.78\",\"balance\":\"450633.84\"},{\"inst_no\":4,\"due_date\":\"2026-12-12\",\"principal\":\"17173.55\",\"interest\":\"9763.73\",\"fee\":\"312.50\",\"total\":\"27249.78\",\"balance\":\"433460.29\"},{\"inst_no\":5,\"due_date\":\"2027-01-12\",\"principal\":\"17545.64\",\"interest\":\"9391.64\",\"fee\":\"312.50\",\"total\":\"27249.78\",\"balance\":\"415914.65\"},{\"inst_no\":6,\"due_date\":\"2027-02-12\",\"principal\":\"17925.80\",\"interest\":\"9011.48\",\"fee\":\"312.50\",\"total\":\"27249.78\",\"balance\":\"397988.85\"},{\"inst_no\":7,\"due_date\":\"2027-03-12\",\"principal\":\"18314.19\",\"interest\":\"8623.09\",\"fee\":\"312.50\",\"total\":\"27249.78\",\"balance\":\"379674.66\"},{\"inst_no\":8,\"due_date\":\"2027-04-12\",\"principal\":\"18711.00\",\"interest\":\"8226.28\",\"fee\":\"312.50\",\"total\":\"27249.78\",\"balance\":\"360963.66\"},{\"inst_no\":9,\"due_date\":\"2027-05-12\",\"principal\":\"19116.40\",\"interest\":\"7820.88\",\"fee\":\"312.50\",\"total\":\"27249.78\",\"balance\":\"341847.26\"},{\"inst_no\":10,\"due_date\":\"2027-06-12\",\"principal\":\"19530.59\",\"interest\":\"7406.69\",\"fee\":\"312.50\",\"total\":\"27249.78\",\"balance\":\"322316.67\"},{\"inst_no\":11,\"due_date\":\"2027-07-12\",\"principal\":\"19953.75\",\"interest\":\"6983.53\",\"fee\":\"312.50\",\"total\":\"27249.78\",\"balance\":\"302362.92\"},{\"inst_no\":12,\"due_date\":\"2027-08-12\",\"principal\":\"20386.08\",\"interest\":\"6551.20\",\"fee\":\"312.50\",\"total\":\"27249.78\",\"balance\":\"281976.84\"},{\"inst_no\":13,\"due_date\":\"2027-09-12\",\"principal\":\"20827.78\",\"interest\":\"6109.50\",\"fee\":\"312.50\",\"total\":\"27249.78\",\"balance\":\"261149.06\"},{\"inst_no\":14,\"due_date\":\"2027-10-12\",\"principal\":\"21279.05\",\"interest\":\"5658.23\",\"fee\":\"312.50\",\"total\":\"27249.78\",\"balance\":\"239870.01\"},{\"inst_no\":15,\"due_date\":\"2027-11-12\",\"principal\":\"21740.10\",\"interest\":\"5197.18\",\"fee\":\"312.50\",\"total\":\"27249.78\",\"balance\":\"218129.91\"},{\"inst_no\":16,\"due_date\":\"2027-12-12\",\"principal\":\"22211.13\",\"interest\":\"4726.15\",\"fee\":\"312.50\",\"total\":\"27249.78\",\"balance\":\"195918.78\"},{\"inst_no\":17,\"due_date\":\"2028-01-12\",\"principal\":\"22692.37\",\"interest\":\"4244.91\",\"fee\":\"312.50\",\"total\":\"27249.78\",\"balance\":\"173226.41\"},{\"inst_no\":18,\"due_date\":\"2028-02-12\",\"principal\":\"23184.04\",\"interest\":\"3753.24\",\"fee\":\"312.50\",\"total\":\"27249.78\",\"balance\":\"150042.37\"},{\"inst_no\":19,\"due_date\":\"2028-03-12\",\"principal\":\"23686.36\",\"interest\":\"3250.92\",\"fee\":\"312.50\",\"total\":\"27249.78\",\"balance\":\"126356.01\"},{\"inst_no\":20,\"due_date\":\"2028-04-12\",\"principal\":\"24199.57\",\"interest\":\"2737.71\",\"fee\":\"312.50\",\"total\":\"27249.78\",\"balance\":\"102156.44\"},{\"inst_no\":21,\"due_date\":\"2028-05-12\",\"principal\":\"24723.89\",\"interest\":\"2213.39\",\"fee\":\"312.50\",\"total\":\"27249.78\",\"balance\":\"77432.55\"},{\"inst_no\":22,\"due_date\":\"2028-06-12\",\"principal\":\"25259.57\",\"interest\":\"1677.71\",\"fee\":\"312.50\",\"total\":\"27249.78\",\"balance\":\"52172.98\"},{\"inst_no\":23,\"due_date\":\"2028-07-12\",\"principal\":\"25806.87\",\"interest\":\"1130.41\",\"fee\":\"312.50\",\"total\":\"27249.78\",\"balance\":\"26366.11\"},{\"inst_no\":24,\"due_date\":\"2028-08-12\",\"principal\":\"26366.11\",\"interest\":\"571.27\",\"fee\":\"312.50\",\"total\":\"27249.88\",\"balance\":\"0.00\"}]}}',7,'2026-12-10 11:16:19'),
(4,1,2,4,4,1,4,'LN-000004',150000.00,'flat',24.0000,'annual',12,'monthly',36000.00,3500.00,3500.00,146500.00,186000.00,'2026-09-06','2026-10-06','2027-09-06','active','cash',NULL,1,0,0.00,NULL,'{\"inputs\":{\"principal\":\"150000.00\",\"rate\":\"24.0000\",\"rate_period\":\"annual\",\"term\":12,\"frequency\":\"monthly\",\"method\":\"flat\",\"start_date\":\"2026-09-06\",\"first_due_rule\":\"one_period\",\"due_day\":null,\"processing_fee_type\":\"percent\",\"processing_fee\":\"2.0000\",\"service_fee\":\"0.00\",\"documentation_fee\":\"500.00\",\"insurance_fee\":\"0.00\",\"fee_collection\":\"upfront\"},\"result\":{\"principal\":\"150000.00\",\"term\":12,\"frequency\":\"monthly\",\"method\":\"flat\",\"annual_rate\":\"24.000000\",\"fees\":{\"processing\":\"3000.00\",\"service\":\"0.00\",\"documentation\":\"500.00\",\"insurance\":\"0.00\"},\"total_fees\":\"3500.00\",\"upfront_fees\":\"3500.00\",\"fee_collection\":\"upfront\",\"net_disbursed\":\"146500.00\",\"total_interest\":\"36000.00\",\"total_payable\":\"186000.00\",\"instalment\":\"15500.00\",\"first_due_date\":\"2026-10-06\",\"maturity_date\":\"2027-09-06\",\"effective_annual_rate\":\"46.54\",\"schedule\":[{\"inst_no\":1,\"due_date\":\"2026-10-06\",\"principal\":\"12500.00\",\"interest\":\"3000.00\",\"fee\":\"0.00\",\"total\":\"15500.00\",\"balance\":\"137500.00\"},{\"inst_no\":2,\"due_date\":\"2026-11-06\",\"principal\":\"12500.00\",\"interest\":\"3000.00\",\"fee\":\"0.00\",\"total\":\"15500.00\",\"balance\":\"125000.00\"},{\"inst_no\":3,\"due_date\":\"2026-12-06\",\"principal\":\"12500.00\",\"interest\":\"3000.00\",\"fee\":\"0.00\",\"total\":\"15500.00\",\"balance\":\"112500.00\"},{\"inst_no\":4,\"due_date\":\"2027-01-06\",\"principal\":\"12500.00\",\"interest\":\"3000.00\",\"fee\":\"0.00\",\"total\":\"15500.00\",\"balance\":\"100000.00\"},{\"inst_no\":5,\"due_date\":\"2027-02-06\",\"principal\":\"12500.00\",\"interest\":\"3000.00\",\"fee\":\"0.00\",\"total\":\"15500.00\",\"balance\":\"87500.00\"},{\"inst_no\":6,\"due_date\":\"2027-03-06\",\"principal\":\"12500.00\",\"interest\":\"3000.00\",\"fee\":\"0.00\",\"total\":\"15500.00\",\"balance\":\"75000.00\"},{\"inst_no\":7,\"due_date\":\"2027-04-06\",\"principal\":\"12500.00\",\"interest\":\"3000.00\",\"fee\":\"0.00\",\"total\":\"15500.00\",\"balance\":\"62500.00\"},{\"inst_no\":8,\"due_date\":\"2027-05-06\",\"principal\":\"12500.00\",\"interest\":\"3000.00\",\"fee\":\"0.00\",\"total\":\"15500.00\",\"balance\":\"50000.00\"},{\"inst_no\":9,\"due_date\":\"2027-06-06\",\"principal\":\"12500.00\",\"interest\":\"3000.00\",\"fee\":\"0.00\",\"total\":\"15500.00\",\"balance\":\"37500.00\"},{\"inst_no\":10,\"due_date\":\"2027-07-06\",\"principal\":\"12500.00\",\"interest\":\"3000.00\",\"fee\":\"0.00\",\"total\":\"15500.00\",\"balance\":\"25000.00\"},{\"inst_no\":11,\"due_date\":\"2027-08-06\",\"principal\":\"12500.00\",\"interest\":\"3000.00\",\"fee\":\"0.00\",\"total\":\"15500.00\",\"balance\":\"12500.00\"},{\"inst_no\":12,\"due_date\":\"2027-09-06\",\"principal\":\"12500.00\",\"interest\":\"3000.00\",\"fee\":\"0.00\",\"total\":\"15500.00\",\"balance\":\"0.00\"}]}}',7,'2026-12-10 11:16:19'),
(5,1,1,5,5,3,4,'LN-000005',30000.00,'flat',3.0000,'monthly',60,'daily',1775.34,500.00,500.00,29500.00,31775.34,'2026-10-31','2026-11-01','2026-12-30','active','cash',NULL,1,14,9234.12,NULL,'{\"inputs\":{\"principal\":\"30000.00\",\"rate\":\"3.0000\",\"rate_period\":\"monthly\",\"term\":60,\"frequency\":\"daily\",\"method\":\"flat\",\"start_date\":\"2026-10-31\",\"first_due_rule\":\"one_period\",\"due_day\":null,\"processing_fee_type\":\"fixed\",\"processing_fee\":\"500.0000\",\"service_fee\":\"0.00\",\"documentation_fee\":\"0.00\",\"insurance_fee\":\"0.00\",\"fee_collection\":\"upfront\"},\"result\":{\"principal\":\"30000.00\",\"term\":60,\"frequency\":\"daily\",\"method\":\"flat\",\"annual_rate\":\"36.000000\",\"fees\":{\"processing\":\"500.00\",\"service\":\"0.00\",\"documentation\":\"0.00\",\"insurance\":\"0.00\"},\"total_fees\":\"500.00\",\"upfront_fees\":\"500.00\",\"fee_collection\":\"upfront\",\"net_disbursed\":\"29500.00\",\"total_interest\":\"1775.34\",\"total_payable\":\"31775.34\",\"instalment\":\"529.58\",\"first_due_date\":\"2026-11-01\",\"maturity_date\":\"2026-12-30\",\"effective_annual_rate\":\"90.12\",\"schedule\":[{\"inst_no\":1,\"due_date\":\"2026-11-01\",\"principal\":\"500.00\",\"interest\":\"29.58\",\"fee\":\"0.00\",\"total\":\"529.58\",\"balance\":\"29500.00\"},{\"inst_no\":2,\"due_date\":\"2026-11-02\",\"principal\":\"500.00\",\"interest\":\"29.58\",\"fee\":\"0.00\",\"total\":\"529.58\",\"balance\":\"29000.00\"},{\"inst_no\":3,\"due_date\":\"2026-11-03\",\"principal\":\"500.00\",\"interest\":\"29.58\",\"fee\":\"0.00\",\"total\":\"529.58\",\"balance\":\"28500.00\"},{\"inst_no\":4,\"due_date\":\"2026-11-04\",\"principal\":\"500.00\",\"interest\":\"29.58\",\"fee\":\"0.00\",\"total\":\"529.58\",\"balance\":\"28000.00\"},{\"inst_no\":5,\"due_date\":\"2026-11-05\",\"principal\":\"500.00\",\"interest\":\"29.58\",\"fee\":\"0.00\",\"total\":\"529.58\",\"balance\":\"27500.00\"},{\"inst_no\":6,\"due_date\":\"2026-11-06\",\"principal\":\"500.00\",\"interest\":\"29.58\",\"fee\":\"0.00\",\"total\":\"529.58\",\"balance\":\"27000.00\"},{\"inst_no\":7,\"due_date\":\"2026-11-07\",\"principal\":\"500.00\",\"interest\":\"29.58\",\"fee\":\"0.00\",\"total\":\"529.58\",\"balance\":\"26500.00\"},{\"inst_no\":8,\"due_date\":\"2026-11-08\",\"principal\":\"500.00\",\"interest\":\"29.58\",\"fee\":\"0.00\",\"total\":\"529.58\",\"balance\":\"26000.00\"},{\"inst_no\":9,\"due_date\":\"2026-11-09\",\"principal\":\"500.00\",\"interest\":\"29.58\",\"fee\":\"0.00\",\"total\":\"529.58\",\"balance\":\"25500.00\"},{\"inst_no\":10,\"due_date\":\"2026-11-10\",\"principal\":\"500.00\",\"interest\":\"29.58\",\"fee\":\"0.00\",\"total\":\"529.58\",\"balance\":\"25000.00\"},{\"inst_no\":11,\"due_date\":\"2026-11-11\",\"principal\":\"500.00\",\"interest\":\"29.58\",\"fee\":\"0.00\",\"total\":\"529.58\",\"balance\":\"24500.00\"},{\"inst_no\":12,\"due_date\":\"2026-11-12\",\"principal\":\"500.00\",\"interest\":\"29.58\",\"fee\":\"0.00\",\"total\":\"529.58\",\"balance\":\"24000.00\"},{\"inst_no\":13,\"due_date\":\"2026-11-13\",\"principal\":\"500.00\",\"interest\":\"29.58\",\"fee\":\"0.00\",\"total\":\"529.58\",\"balance\":\"23500.00\"},{\"inst_no\":14,\"due_date\":\"2026-11-14\",\"principal\":\"500.00\",\"interest\":\"29.58\",\"fee\":\"0.00\",\"total\":\"529.58\",\"balance\":\"23000.00\"},{\"inst_no\":15,\"due_date\":\"2026-11-15\",\"principal\":\"500.00\",\"interest\":\"29.58\",\"fee\":\"0.00\",\"total\":\"529.58\",\"balance\":\"22500.00\"},{\"inst_no\":16,\"due_date\":\"2026-11-16\",\"principal\":\"500.00\",\"interest\":\"29.58\",\"fee\":\"0.00\",\"total\":\"529.58\",\"balance\":\"22000.00\"},{\"inst_no\":17,\"due_date\":\"2026-11-17\",\"principal\":\"500.00\",\"interest\":\"29.58\",\"fee\":\"0.00\",\"total\":\"529.58\",\"balance\":\"21500.00\"},{\"inst_no\":18,\"due_date\":\"2026-11-18\",\"principal\":\"500.00\",\"interest\":\"29.58\",\"fee\":\"0.00\",\"total\":\"529.58\",\"balance\":\"21000.00\"},{\"inst_no\":19,\"due_date\":\"2026-11-19\",\"principal\":\"500.00\",\"interest\":\"29.58\",\"fee\":\"0.00\",\"total\":\"529.58\",\"balance\":\"20500.00\"},{\"inst_no\":20,\"due_date\":\"2026-11-20\",\"principal\":\"500.00\",\"interest\":\"29.58\",\"fee\":\"0.00\",\"total\":\"529.58\",\"balance\":\"20000.00\"},{\"inst_no\":21,\"due_date\":\"2026-11-21\",\"principal\":\"500.00\",\"interest\":\"29.58\",\"fee\":\"0.00\",\"total\":\"529.58\",\"balance\":\"19500.00\"},{\"inst_no\":22,\"due_date\":\"2026-11-22\",\"principal\":\"500.00\",\"interest\":\"29.58\",\"fee\":\"0.00\",\"total\":\"529.58\",\"balance\":\"19000.00\"},{\"inst_no\":23,\"due_date\":\"2026-11-23\",\"principal\":\"500.00\",\"interest\":\"29.58\",\"fee\":\"0.00\",\"total\":\"529.58\",\"balance\":\"18500.00\"},{\"inst_no\":24,\"due_date\":\"2026-11-24\",\"principal\":\"500.00\",\"interest\":\"29.58\",\"fee\":\"0.00\",\"total\":\"529.58\",\"balance\":\"18000.00\"},{\"inst_no\":25,\"due_date\":\"2026-11-25\",\"principal\":\"500.00\",\"interest\":\"29.58\",\"fee\":\"0.00\",\"total\":\"529.58\",\"balance\":\"17500.00\"},{\"inst_no\":26,\"due_date\":\"2026-11-26\",\"principal\":\"500.00\",\"interest\":\"29.58\",\"fee\":\"0.00\",\"total\":\"529.58\",\"balance\":\"17000.00\"},{\"inst_no\":27,\"due_date\":\"2026-11-27\",\"principal\":\"500.00\",\"interest\":\"29.58\",\"fee\":\"0.00\",\"total\":\"529.58\",\"balance\":\"16500.00\"},{\"inst_no\":28,\"due_date\":\"2026-11-28\",\"principal\":\"500.00\",\"interest\":\"29.58\",\"fee\":\"0.00\",\"total\":\"529.58\",\"balance\":\"16000.00\"},{\"inst_no\":29,\"due_date\":\"2026-11-29\",\"principal\":\"500.00\",\"interest\":\"29.58\",\"fee\":\"0.00\",\"total\":\"529.58\",\"balance\":\"15500.00\"},{\"inst_no\":30,\"due_date\":\"2026-11-30\",\"principal\":\"500.00\",\"interest\":\"29.58\",\"fee\":\"0.00\",\"total\":\"529.58\",\"balance\":\"15000.00\"},{\"inst_no\":31,\"due_date\":\"2026-12-01\",\"principal\":\"500.00\",\"interest\":\"29.58\",\"fee\":\"0.00\",\"total\":\"529.58\",\"balance\":\"14500.00\"},{\"inst_no\":32,\"due_date\":\"2026-12-02\",\"principal\":\"500.00\",\"interest\":\"29.58\",\"fee\":\"0.00\",\"total\":\"529.58\",\"balance\":\"14000.00\"},{\"inst_no\":33,\"due_date\":\"2026-12-03\",\"principal\":\"500.00\",\"interest\":\"29.58\",\"fee\":\"0.00\",\"total\":\"529.58\",\"balance\":\"13500.00\"},{\"inst_no\":34,\"due_date\":\"2026-12-04\",\"principal\":\"500.00\",\"interest\":\"29.58\",\"fee\":\"0.00\",\"total\":\"529.58\",\"balance\":\"13000.00\"},{\"inst_no\":35,\"due_date\":\"2026-12-05\",\"principal\":\"500.00\",\"interest\":\"29.58\",\"fee\":\"0.00\",\"total\":\"529.58\",\"balance\":\"12500.00\"},{\"inst_no\":36,\"due_date\":\"2026-12-06\",\"principal\":\"500.00\",\"interest\":\"29.58\",\"fee\":\"0.00\",\"total\":\"529.58\",\"balance\":\"12000.00\"},{\"inst_no\":37,\"due_date\":\"2026-12-07\",\"principal\":\"500.00\",\"interest\":\"29.58\",\"fee\":\"0.00\",\"total\":\"529.58\",\"balance\":\"11500.00\"},{\"inst_no\":38,\"due_date\":\"2026-12-08\",\"principal\":\"500.00\",\"interest\":\"29.58\",\"fee\":\"0.00\",\"total\":\"529.58\",\"balance\":\"11000.00\"},{\"inst_no\":39,\"due_date\":\"2026-12-09\",\"principal\":\"500.00\",\"interest\":\"29.58\",\"fee\":\"0.00\",\"total\":\"529.58\",\"balance\":\"10500.00\"},{\"inst_no\":40,\"due_date\":\"2026-12-10\",\"principal\":\"500.00\",\"interest\":\"29.58\",\"fee\":\"0.00\",\"total\":\"529.58\",\"balance\":\"10000.00\"},{\"inst_no\":41,\"due_date\":\"2026-12-11\",\"principal\":\"500.00\",\"interest\":\"29.58\",\"fee\":\"0.00\",\"total\":\"529.58\",\"balance\":\"9500.00\"},{\"inst_no\":42,\"due_date\":\"2026-12-12\",\"principal\":\"500.00\",\"interest\":\"29.58\",\"fee\":\"0.00\",\"total\":\"529.58\",\"balance\":\"9000.00\"},{\"inst_no\":43,\"due_date\":\"2026-12-13\",\"principal\":\"500.00\",\"interest\":\"29.58\",\"fee\":\"0.00\",\"total\":\"529.58\",\"balance\":\"8500.00\"},{\"inst_no\":44,\"due_date\":\"2026-12-14\",\"principal\":\"500.00\",\"interest\":\"29.58\",\"fee\":\"0.00\",\"total\":\"529.58\",\"balance\":\"8000.00\"},{\"inst_no\":45,\"due_date\":\"2026-12-15\",\"principal\":\"500.00\",\"interest\":\"29.58\",\"fee\":\"0.00\",\"total\":\"529.58\",\"balance\":\"7500.00\"},{\"inst_no\":46,\"due_date\":\"2026-12-16\",\"principal\":\"500.00\",\"interest\":\"29.58\",\"fee\":\"0.00\",\"total\":\"529.58\",\"balance\":\"7000.00\"},{\"inst_no\":47,\"due_date\":\"2026-12-17\",\"principal\":\"500.00\",\"interest\":\"29.58\",\"fee\":\"0.00\",\"total\":\"529.58\",\"balance\":\"6500.00\"},{\"inst_no\":48,\"due_date\":\"2026-12-18\",\"principal\":\"500.00\",\"interest\":\"29.58\",\"fee\":\"0.00\",\"total\":\"529.58\",\"balance\":\"6000.00\"},{\"inst_no\":49,\"due_date\":\"2026-12-19\",\"principal\":\"500.00\",\"interest\":\"29.58\",\"fee\":\"0.00\",\"total\":\"529.58\",\"balance\":\"5500.00\"},{\"inst_no\":50,\"due_date\":\"2026-12-20\",\"principal\":\"500.00\",\"interest\":\"29.58\",\"fee\":\"0.00\",\"total\":\"529.58\",\"balance\":\"5000.00\"},{\"inst_no\":51,\"due_date\":\"2026-12-21\",\"principal\":\"500.00\",\"interest\":\"29.58\",\"fee\":\"0.00\",\"total\":\"529.58\",\"balance\":\"4500.00\"},{\"inst_no\":52,\"due_date\":\"2026-12-22\",\"principal\":\"500.00\",\"interest\":\"29.58\",\"fee\":\"0.00\",\"total\":\"529.58\",\"balance\":\"4000.00\"},{\"inst_no\":53,\"due_date\":\"2026-12-23\",\"principal\":\"500.00\",\"interest\":\"29.58\",\"fee\":\"0.00\",\"total\":\"529.58\",\"balance\":\"3500.00\"},{\"inst_no\":54,\"due_date\":\"2026-12-24\",\"principal\":\"500.00\",\"interest\":\"29.58\",\"fee\":\"0.00\",\"total\":\"529.58\",\"balance\":\"3000.00\"},{\"inst_no\":55,\"due_date\":\"2026-12-25\",\"principal\":\"500.00\",\"interest\":\"29.58\",\"fee\":\"0.00\",\"total\":\"529.58\",\"balance\":\"2500.00\"},{\"inst_no\":56,\"due_date\":\"2026-12-26\",\"principal\":\"500.00\",\"interest\":\"29.58\",\"fee\":\"0.00\",\"total\":\"529.58\",\"balance\":\"2000.00\"},{\"inst_no\":57,\"due_date\":\"2026-12-27\",\"principal\":\"500.00\",\"interest\":\"29.58\",\"fee\":\"0.00\",\"total\":\"529.58\",\"balance\":\"1500.00\"},{\"inst_no\":58,\"due_date\":\"2026-12-28\",\"principal\":\"500.00\",\"interest\":\"29.58\",\"fee\":\"0.00\",\"total\":\"529.58\",\"balance\":\"1000.00\"},{\"inst_no\":59,\"due_date\":\"2026-12-29\",\"principal\":\"500.00\",\"interest\":\"29.58\",\"fee\":\"0.00\",\"total\":\"529.58\",\"balance\":\"500.00\"},{\"inst_no\":60,\"due_date\":\"2026-12-30\",\"principal\":\"500.00\",\"interest\":\"30.12\",\"fee\":\"0.00\",\"total\":\"530.12\",\"balance\":\"0.00\"}]}}',7,'2026-12-10 11:16:19'),
(6,1,1,6,6,2,4,'LN-000006',800000.00,'reducing',26.0000,'annual',36,'monthly',360369.83,12000.00,0.00,800000.00,1172369.83,'2026-10-11','2026-11-11','2029-10-11','active','cash',NULL,1,0,0.00,NULL,'{\"inputs\":{\"principal\":\"800000.00\",\"rate\":\"26.0000\",\"rate_period\":\"annual\",\"term\":36,\"frequency\":\"monthly\",\"method\":\"reducing\",\"start_date\":\"2026-10-11\",\"first_due_rule\":\"one_period\",\"due_day\":null,\"processing_fee_type\":\"percent\",\"processing_fee\":\"1.5000\",\"service_fee\":\"0.00\",\"documentation_fee\":\"0.00\",\"insurance_fee\":\"0.00\",\"fee_collection\":\"financed\"},\"result\":{\"principal\":\"800000.00\",\"term\":36,\"frequency\":\"monthly\",\"method\":\"reducing\",\"annual_rate\":\"26.000000\",\"fees\":{\"processing\":\"12000.00\",\"service\":\"0.00\",\"documentation\":\"0.00\",\"insurance\":\"0.00\"},\"total_fees\":\"12000.00\",\"upfront_fees\":\"0.00\",\"fee_collection\":\"financed\",\"net_disbursed\":\"800000.00\",\"total_interest\":\"360369.83\",\"total_payable\":\"1172369.83\",\"instalment\":\"32565.83\",\"first_due_date\":\"2026-11-11\",\"maturity_date\":\"2029-10-11\",\"effective_annual_rate\":\"26.78\",\"schedule\":[{\"inst_no\":1,\"due_date\":\"2026-11-11\",\"principal\":\"14899.17\",\"interest\":\"17333.33\",\"fee\":\"333.33\",\"total\":\"32565.83\",\"balance\":\"785100.83\"},{\"inst_no\":2,\"due_date\":\"2026-12-11\",\"principal\":\"15221.98\",\"interest\":\"17010.52\",\"fee\":\"333.33\",\"total\":\"32565.83\",\"balance\":\"769878.85\"},{\"inst_no\":3,\"due_date\":\"2027-01-11\",\"principal\":\"15551.79\",\"interest\":\"16680.71\",\"fee\":\"333.33\",\"total\":\"32565.83\",\"balance\":\"754327.06\"},{\"inst_no\":4,\"due_date\":\"2027-02-11\",\"principal\":\"15888.75\",\"interest\":\"16343.75\",\"fee\":\"333.33\",\"total\":\"32565.83\",\"balance\":\"738438.31\"},{\"inst_no\":5,\"due_date\":\"2027-03-11\",\"principal\":\"16233.00\",\"interest\":\"15999.50\",\"fee\":\"333.33\",\"total\":\"32565.83\",\"balance\":\"722205.31\"},{\"inst_no\":6,\"due_date\":\"2027-04-11\",\"principal\":\"16584.72\",\"interest\":\"15647.78\",\"fee\":\"333.33\",\"total\":\"32565.83\",\"balance\":\"705620.59\"},{\"inst_no\":7,\"due_date\":\"2027-05-11\",\"principal\":\"16944.05\",\"interest\":\"15288.45\",\"fee\":\"333.33\",\"total\":\"32565.83\",\"balance\":\"688676.54\"},{\"inst_no\":8,\"due_date\":\"2027-06-11\",\"principal\":\"17311.17\",\"interest\":\"14921.33\",\"fee\":\"333.33\",\"total\":\"32565.83\",\"balance\":\"671365.37\"},{\"inst_no\":9,\"due_date\":\"2027-07-11\",\"principal\":\"17686.25\",\"interest\":\"14546.25\",\"fee\":\"333.33\",\"total\":\"32565.83\",\"balance\":\"653679.12\"},{\"inst_no\":10,\"due_date\":\"2027-08-11\",\"principal\":\"18069.45\",\"interest\":\"14163.05\",\"fee\":\"333.33\",\"total\":\"32565.83\",\"balance\":\"635609.67\"},{\"inst_no\":11,\"due_date\":\"2027-09-11\",\"principal\":\"18460.96\",\"interest\":\"13771.54\",\"fee\":\"333.33\",\"total\":\"32565.83\",\"balance\":\"617148.71\"},{\"inst_no\":12,\"due_date\":\"2027-10-11\",\"principal\":\"18860.94\",\"interest\":\"13371.56\",\"fee\":\"333.33\",\"total\":\"32565.83\",\"balance\":\"598287.77\"},{\"inst_no\":13,\"due_date\":\"2027-11-11\",\"principal\":\"19269.60\",\"interest\":\"12962.90\",\"fee\":\"333.33\",\"total\":\"32565.83\",\"balance\":\"579018.17\"},{\"inst_no\":14,\"due_date\":\"2027-12-11\",\"principal\":\"19687.11\",\"interest\":\"12545.39\",\"fee\":\"333.33\",\"total\":\"32565.83\",\"balance\":\"559331.06\"},{\"inst_no\":15,\"due_date\":\"2028-01-11\",\"principal\":\"20113.66\",\"interest\":\"12118.84\",\"fee\":\"333.33\",\"total\":\"32565.83\",\"balance\":\"539217.40\"},{\"inst_no\":16,\"due_date\":\"2028-02-11\",\"principal\":\"20549.46\",\"interest\":\"11683.04\",\"fee\":\"333.33\",\"total\":\"32565.83\",\"balance\":\"518667.94\"},{\"inst_no\":17,\"due_date\":\"2028-03-11\",\"principal\":\"20994.69\",\"interest\":\"11237.81\",\"fee\":\"333.33\",\"total\":\"32565.83\",\"balance\":\"497673.25\"},{\"inst_no\":18,\"due_date\":\"2028-04-11\",\"principal\":\"21449.58\",\"interest\":\"10782.92\",\"fee\":\"333.33\",\"total\":\"32565.83\",\"balance\":\"476223.67\"},{\"inst_no\":19,\"due_date\":\"2028-05-11\",\"principal\":\"21914.32\",\"interest\":\"10318.18\",\"fee\":\"333.33\",\"total\":\"32565.83\",\"balance\":\"454309.35\"},{\"inst_no\":20,\"due_date\":\"2028-06-11\",\"principal\":\"22389.13\",\"interest\":\"9843.37\",\"fee\":\"333.33\",\"total\":\"32565.83\",\"balance\":\"431920.22\"},{\"inst_no\":21,\"due_date\":\"2028-07-11\",\"principal\":\"22874.23\",\"interest\":\"9358.27\",\"fee\":\"333.33\",\"total\":\"32565.83\",\"balance\":\"409045.99\"},{\"inst_no\":22,\"due_date\":\"2028-08-11\",\"principal\":\"23369.84\",\"interest\":\"8862.66\",\"fee\":\"333.33\",\"total\":\"32565.83\",\"balance\":\"385676.15\"},{\"inst_no\":23,\"due_date\":\"2028-09-11\",\"principal\":\"23876.18\",\"interest\":\"8356.32\",\"fee\":\"333.33\",\"total\":\"32565.83\",\"balance\":\"361799.97\"},{\"inst_no\":24,\"due_date\":\"2028-10-11\",\"principal\":\"24393.50\",\"interest\":\"7839.00\",\"fee\":\"333.33\",\"total\":\"32565.83\",\"balance\":\"337406.47\"},{\"inst_no\":25,\"due_date\":\"2028-11-11\",\"principal\":\"24922.03\",\"interest\":\"7310.47\",\"fee\":\"333.33\",\"total\":\"32565.83\",\"balance\":\"312484.44\"},{\"inst_no\":26,\"due_date\":\"2028-12-11\",\"principal\":\"25462.00\",\"interest\":\"6770.50\",\"fee\":\"333.33\",\"total\":\"32565.83\",\"balance\":\"287022.44\"},{\"inst_no\":27,\"due_date\":\"2029-01-11\",\"principal\":\"26013.68\",\"interest\":\"6218.82\",\"fee\":\"333.33\",\"total\":\"32565.83\",\"balance\":\"261008.76\"},{\"inst_no\":28,\"due_date\":\"2029-02-11\",\"principal\":\"26577.31\",\"interest\":\"5655.19\",\"fee\":\"333.33\",\"total\":\"32565.83\",\"balance\":\"234431.45\"},{\"inst_no\":29,\"due_date\":\"2029-03-11\",\"principal\":\"27153.15\",\"interest\":\"5079.35\",\"fee\":\"333.33\",\"total\":\"32565.83\",\"balance\":\"207278.30\"},{\"inst_no\":30,\"due_date\":\"2029-04-11\",\"principal\":\"27741.47\",\"interest\":\"4491.03\",\"fee\":\"333.33\",\"total\":\"32565.83\",\"balance\":\"179536.83\"},{\"inst_no\":31,\"due_date\":\"2029-05-11\",\"principal\":\"28342.54\",\"interest\":\"3889.96\",\"fee\":\"333.33\",\"total\":\"32565.83\",\"balance\":\"151194.29\"},{\"inst_no\":32,\"due_date\":\"2029-06-11\",\"principal\":\"28956.62\",\"interest\":\"3275.88\",\"fee\":\"333.33\",\"total\":\"32565.83\",\"balance\":\"122237.67\"},{\"inst_no\":33,\"due_date\":\"2029-07-11\",\"principal\":\"29584.02\",\"interest\":\"2648.48\",\"fee\":\"333.33\",\"total\":\"32565.83\",\"balance\":\"92653.65\"},{\"inst_no\":34,\"due_date\":\"2029-08-11\",\"principal\":\"30225.00\",\"interest\":\"2007.50\",\"fee\":\"333.33\",\"total\":\"32565.83\",\"balance\":\"62428.65\"},{\"inst_no\":35,\"due_date\":\"2029-09-11\",\"principal\":\"30879.88\",\"interest\":\"1352.62\",\"fee\":\"333.33\",\"total\":\"32565.83\",\"balance\":\"31548.77\"},{\"inst_no\":36,\"due_date\":\"2029-10-11\",\"principal\":\"31548.77\",\"interest\":\"683.56\",\"fee\":\"333.45\",\"total\":\"32565.78\",\"balance\":\"0.00\"}]}}',7,'2026-12-10 11:16:19'),
(7,1,1,7,7,1,4,'LN-000007',75000.00,'flat',24.0000,'annual',10,'monthly',15000.00,2000.00,2000.00,73000.00,90000.00,'2026-05-24','2026-06-24','2027-03-24','active','cash',NULL,1,0,0.00,NULL,'{\"inputs\":{\"principal\":\"75000.00\",\"rate\":\"24.0000\",\"rate_period\":\"annual\",\"term\":10,\"frequency\":\"monthly\",\"method\":\"flat\",\"start_date\":\"2026-05-24\",\"first_due_rule\":\"one_period\",\"due_day\":null,\"processing_fee_type\":\"percent\",\"processing_fee\":\"2.0000\",\"service_fee\":\"0.00\",\"documentation_fee\":\"500.00\",\"insurance_fee\":\"0.00\",\"fee_collection\":\"upfront\"},\"result\":{\"principal\":\"75000.00\",\"term\":10,\"frequency\":\"monthly\",\"method\":\"flat\",\"annual_rate\":\"24.000000\",\"fees\":{\"processing\":\"1500.00\",\"service\":\"0.00\",\"documentation\":\"500.00\",\"insurance\":\"0.00\"},\"total_fees\":\"2000.00\",\"upfront_fees\":\"2000.00\",\"fee_collection\":\"upfront\",\"net_disbursed\":\"73000.00\",\"total_interest\":\"15000.00\",\"total_payable\":\"90000.00\",\"instalment\":\"9000.00\",\"first_due_date\":\"2026-06-24\",\"maturity_date\":\"2027-03-24\",\"effective_annual_rate\":\"47.99\",\"schedule\":[{\"inst_no\":1,\"due_date\":\"2026-06-24\",\"principal\":\"7500.00\",\"interest\":\"1500.00\",\"fee\":\"0.00\",\"total\":\"9000.00\",\"balance\":\"67500.00\"},{\"inst_no\":2,\"due_date\":\"2026-07-24\",\"principal\":\"7500.00\",\"interest\":\"1500.00\",\"fee\":\"0.00\",\"total\":\"9000.00\",\"balance\":\"60000.00\"},{\"inst_no\":3,\"due_date\":\"2026-08-24\",\"principal\":\"7500.00\",\"interest\":\"1500.00\",\"fee\":\"0.00\",\"total\":\"9000.00\",\"balance\":\"52500.00\"},{\"inst_no\":4,\"due_date\":\"2026-09-24\",\"principal\":\"7500.00\",\"interest\":\"1500.00\",\"fee\":\"0.00\",\"total\":\"9000.00\",\"balance\":\"45000.00\"},{\"inst_no\":5,\"due_date\":\"2026-10-24\",\"principal\":\"7500.00\",\"interest\":\"1500.00\",\"fee\":\"0.00\",\"total\":\"9000.00\",\"balance\":\"37500.00\"},{\"inst_no\":6,\"due_date\":\"2026-11-24\",\"principal\":\"7500.00\",\"interest\":\"1500.00\",\"fee\":\"0.00\",\"total\":\"9000.00\",\"balance\":\"30000.00\"},{\"inst_no\":7,\"due_date\":\"2026-12-24\",\"principal\":\"7500.00\",\"interest\":\"1500.00\",\"fee\":\"0.00\",\"total\":\"9000.00\",\"balance\":\"22500.00\"},{\"inst_no\":8,\"due_date\":\"2027-01-24\",\"principal\":\"7500.00\",\"interest\":\"1500.00\",\"fee\":\"0.00\",\"total\":\"9000.00\",\"balance\":\"15000.00\"},{\"inst_no\":9,\"due_date\":\"2027-02-24\",\"principal\":\"7500.00\",\"interest\":\"1500.00\",\"fee\":\"0.00\",\"total\":\"9000.00\",\"balance\":\"7500.00\"},{\"inst_no\":10,\"due_date\":\"2027-03-24\",\"principal\":\"7500.00\",\"interest\":\"1500.00\",\"fee\":\"0.00\",\"total\":\"9000.00\",\"balance\":\"0.00\"}]}}',7,'2026-12-10 11:16:19');
/*!40000 ALTER TABLE `loans` ENABLE KEYS */;
UNLOCK TABLES;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE IF NOT EXISTS `login_attempts` (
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
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE IF NOT EXISTS `number_sequences` (
  `tenant_id` int(10) unsigned NOT NULL,
  `seq_key` varchar(30) NOT NULL,
  `next_value` bigint(20) unsigned NOT NULL DEFAULT 1,
  PRIMARY KEY (`tenant_id`,`seq_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `number_sequences` WRITE;
/*!40000 ALTER TABLE `number_sequences` DISABLE KEYS */;
INSERT INTO `number_sequences` VALUES
(1,'application',9),
(1,'center',3),
(1,'customer',9),
(1,'disbursement',8),
(1,'journal',55),
(1,'loan',8),
(1,'receipt',46);
/*!40000 ALTER TABLE `number_sequences` ENABLE KEYS */;
UNLOCK TABLES;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE IF NOT EXISTS `password_resets` (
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
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE IF NOT EXISTS `payment_allocations` (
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
) ENGINE=InnoDB AUTO_INCREMENT=46 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `payment_allocations` WRITE;
/*!40000 ALTER TABLE `payment_allocations` DISABLE KEYS */;
INSERT INTO `payment_allocations` VALUES
(1,1,2,1,8333.33,2000.00,0.00,0.00),
(2,1,3,2,8333.33,2000.00,0.00,0.00),
(3,1,4,3,8333.33,2000.00,0.00,0.00),
(4,1,5,4,8333.33,2000.00,0.00,0.00),
(5,1,6,5,8333.33,2000.00,0.00,0.00),
(6,1,8,13,8333.33,1000.00,0.00,0.00),
(7,1,9,14,8333.33,1000.00,0.00,0.00),
(8,1,11,19,16103.95,10833.33,312.50,0.00),
(9,1,12,20,16452.87,10484.41,312.50,0.00),
(10,1,13,21,16809.34,10127.94,312.50,0.00),
(11,1,15,43,12500.00,3000.00,0.00,0.00),
(12,1,16,44,12500.00,3000.00,0.00,0.00),
(13,1,17,45,12500.00,3000.00,0.00,0.00),
(14,1,19,55,500.00,29.58,0.00,0.00),
(15,1,20,56,500.00,29.58,0.00,0.00),
(16,1,21,57,500.00,29.58,0.00,0.00),
(17,1,22,58,500.00,29.58,0.00,0.00),
(18,1,23,59,500.00,29.58,0.00,0.00),
(19,1,24,60,500.00,29.58,0.00,0.00),
(20,1,25,61,500.00,29.58,0.00,0.00),
(21,1,26,62,500.00,29.58,0.00,0.00),
(22,1,27,63,500.00,29.58,0.00,0.00),
(23,1,28,64,500.00,29.58,0.00,0.00),
(24,1,29,65,500.00,29.58,0.00,0.00),
(25,1,30,66,500.00,29.58,0.00,0.00),
(26,1,31,67,500.00,29.58,0.00,0.00),
(27,1,32,68,500.00,29.58,0.00,0.00),
(28,1,33,69,500.00,29.58,0.00,0.00),
(29,1,34,70,500.00,29.58,0.00,0.00),
(30,1,35,71,500.00,29.58,0.00,0.00),
(31,1,36,72,500.00,29.58,0.00,0.00),
(32,1,37,73,500.00,29.58,0.00,0.00),
(33,1,38,74,500.00,29.58,0.00,0.00),
(34,1,39,75,500.00,29.58,0.00,0.00),
(35,1,40,76,500.00,29.58,0.00,0.00),
(36,1,41,77,500.00,29.58,0.00,0.00),
(37,1,42,78,500.00,29.58,0.00,0.00),
(38,1,43,79,500.00,29.58,0.00,0.00),
(39,1,45,115,14899.17,17333.33,333.33,0.00),
(40,1,47,151,7500.00,1500.00,0.00,0.00),
(41,1,48,152,7500.00,1500.00,0.00,0.00),
(42,1,49,153,7500.00,1500.00,0.00,0.00),
(43,1,50,154,7500.00,1500.00,0.00,0.00),
(44,1,51,155,7500.00,1500.00,0.00,0.00),
(45,1,52,156,7500.00,1500.00,0.00,0.00);
/*!40000 ALTER TABLE `payment_allocations` ENABLE KEYS */;
UNLOCK TABLES;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE IF NOT EXISTS `permissions` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `pkey` varchar(80) NOT NULL,
  `module` varchar(50) NOT NULL,
  `description` varchar(200) NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `pkey` (`pkey`)
) ENGINE=InnoDB AUTO_INCREMENT=186 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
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
(13,'loans.view','loans','View loans'),
(14,'loans.disburse','loans','Disburse loans'),
(15,'loans.reschedule','loans','Reschedule / restructure loans'),
(16,'loans.writeoff','loans','Write off loans'),
(17,'payments.create','collections','Record repayments'),
(18,'payments.reverse','collections','Request payment reversals'),
(19,'payments.approve_reversal','collections','Approve payment reversals'),
(20,'centers.view','centers','View centers & groups'),
(21,'centers.manage','centers','Create / edit centers, groups & members'),
(22,'centers.collect','centers','Center (group) collection'),
(23,'collections.field','collections','Field collection workspace'),
(24,'collections.routes','collections','Manage collection routes'),
(25,'collections.reconcile','collections','Cash reconciliation'),
(26,'recovery.view','recovery','View arrears & recovery'),
(27,'recovery.manage','recovery','Manage recovery cases & actions'),
(28,'accounting.view','accounting','View accounting'),
(29,'accounting.post','accounting','Post journals, expenses & transfers'),
(30,'accounting.close','accounting','Close accounting periods'),
(31,'reports.view','reports','View reports'),
(32,'reports.export','reports','Export reports (CSV)'),
(33,'branches.manage','admin','Manage branches'),
(34,'users.manage','admin','Manage users & roles'),
(35,'settings.manage','admin','Company settings'),
(36,'sms.manage','admin','SMS settings, templates & sending'),
(37,'audit.view','admin','View audit log');
/*!40000 ALTER TABLE `permissions` ENABLE KEYS */;
UNLOCK TABLES;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE IF NOT EXISTS `platform_settings` (
  `skey` varchar(80) NOT NULL,
  `svalue` text DEFAULT NULL,
  PRIMARY KEY (`skey`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `platform_settings` WRITE;
/*!40000 ALTER TABLE `platform_settings` DISABLE KEYS */;
INSERT INTO `platform_settings` VALUES
('app_version','1.1.0');
/*!40000 ALTER TABLE `platform_settings` ENABLE KEYS */;
UNLOCK TABLES;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE IF NOT EXISTS `recovery_actions` (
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
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE IF NOT EXISTS `recovery_cases` (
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
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE IF NOT EXISTS `reversal_requests` (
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
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE IF NOT EXISTS `role_permissions` (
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
INSERT INTO `role_permissions` VALUES
(1,1),
(1,2),
(1,3),
(1,4),
(1,5),
(1,6),
(1,7),
(1,8),
(1,9),
(1,10),
(1,11),
(1,12),
(1,13),
(1,14),
(1,15),
(1,16),
(1,17),
(1,18),
(1,19),
(1,20),
(1,21),
(1,22),
(1,23),
(1,24),
(1,25),
(1,26),
(1,27),
(1,28),
(1,29),
(1,30),
(1,31),
(1,32),
(1,33),
(1,34),
(1,35),
(1,36),
(1,37),
(2,1),
(2,2),
(2,3),
(2,4),
(2,5),
(2,6),
(2,7),
(2,8),
(2,10),
(2,11),
(2,12),
(2,13),
(2,14),
(2,15),
(2,17),
(2,18),
(2,19),
(2,20),
(2,21),
(2,22),
(2,23),
(2,24),
(2,25),
(2,26),
(2,27),
(2,28),
(2,31),
(2,32),
(3,1),
(3,2),
(3,3),
(3,4),
(3,5),
(3,7),
(3,8),
(3,10),
(3,11),
(3,13),
(3,17),
(3,20),
(3,21),
(3,22),
(3,23),
(3,26),
(4,1),
(4,2),
(4,5),
(4,8),
(4,10),
(4,12),
(4,13),
(4,20),
(4,26),
(4,31),
(5,1),
(5,2),
(5,13),
(5,17),
(5,20),
(5,22),
(5,23),
(5,26),
(6,1),
(6,2),
(6,13),
(6,14),
(6,17),
(6,18),
(6,20),
(6,22),
(6,25),
(6,31),
(7,1),
(7,13),
(7,25),
(7,28),
(7,29),
(7,30),
(7,31),
(7,32),
(8,1),
(8,2),
(8,13),
(8,17),
(8,20),
(8,22),
(8,23),
(8,26),
(8,27),
(9,1),
(9,2),
(9,8),
(9,10),
(9,13),
(9,20),
(9,26),
(9,28),
(9,31),
(9,37);
/*!40000 ALTER TABLE `role_permissions` ENABLE KEYS */;
UNLOCK TABLES;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE IF NOT EXISTS `roles` (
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
) ENGINE=InnoDB AUTO_INCREMENT=10 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `roles` WRITE;
/*!40000 ALTER TABLE `roles` DISABLE KEYS */;
INSERT INTO `roles` VALUES
(1,1,'Company Admin','company_admin',1,0.00,1,'2026-12-10 11:16:18'),
(2,1,'Branch Manager','branch_manager',0,500000.00,1,'2026-12-10 11:16:18'),
(3,1,'Loan Officer','loan_officer',0,0.00,1,'2026-12-10 11:16:18'),
(4,1,'Credit / Approval Officer','credit_officer',0,250000.00,1,'2026-12-10 11:16:18'),
(5,1,'Collection Officer','collection_officer',0,0.00,1,'2026-12-10 11:16:18'),
(6,1,'Cashier','cashier',0,0.00,1,'2026-12-10 11:16:18'),
(7,1,'Accountant','accountant',1,0.00,1,'2026-12-10 11:16:18'),
(8,1,'Recovery Officer','recovery_officer',0,0.00,1,'2026-12-10 11:16:18'),
(9,1,'Auditor / Viewer','auditor',1,0.00,1,'2026-12-10 11:16:18');
/*!40000 ALTER TABLE `roles` ENABLE KEYS */;
UNLOCK TABLES;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE IF NOT EXISTS `route_customers` (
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
INSERT INTO `route_customers` VALUES
(1,1,1),
(1,2,2),
(1,3,3),
(1,4,4),
(1,5,5),
(1,6,6);
/*!40000 ALTER TABLE `route_customers` ENABLE KEYS */;
UNLOCK TABLES;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE IF NOT EXISTS `schema_migrations` (
  `migration` varchar(150) NOT NULL,
  `applied_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`migration`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `schema_migrations` WRITE;
/*!40000 ALTER TABLE `schema_migrations` DISABLE KEYS */;
INSERT INTO `schema_migrations` VALUES
('001_centers_updates_email.php','2026-12-10 11:16:18');
/*!40000 ALTER TABLE `schema_migrations` ENABLE KEYS */;
UNLOCK TABLES;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE IF NOT EXISTS `sms_logs` (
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
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE IF NOT EXISTS `sms_templates` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` int(10) unsigned NOT NULL,
  `event_key` varchar(40) NOT NULL,
  `language` enum('en','si','ta') NOT NULL,
  `body` text NOT NULL,
  `active` tinyint(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_tpl` (`tenant_id`,`event_key`,`language`),
  CONSTRAINT `sms_templates_ibfk_1` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=16 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `sms_templates` WRITE;
/*!40000 ALTER TABLE `sms_templates` DISABLE KEYS */;
INSERT INTO `sms_templates` VALUES
(1,1,'payment_received','en','Dear {customer_name}, payment of Rs.{amount} received for loan {loan_no} on {date}. Receipt {receipt_no}. Balance Rs.{balance}. - {company}',1),
(2,1,'payment_received','si','හිතවත් {customer_name}, ණය {loan_no} සඳහා රු.{amount} ක ගෙවීම {date} දින ලැබුණි. රිසිට්පත {receipt_no}. ශේෂය රු.{balance}. - {company}',1),
(3,1,'payment_received','ta','அன்புள்ள {customer_name}, கடன் {loan_no} க்கு ரூ.{amount} செலுத்தல் {date} அன்று பெறப்பட்டது. ரசீது {receipt_no}. மீதி ரூ.{balance}. - {company}',1),
(4,1,'loan_disbursed','en','Dear {customer_name}, your loan {loan_no} of Rs.{amount} has been disbursed. First instalment Rs.{instalment} due on {due_date}. - {company}',1),
(5,1,'loan_disbursed','si','හිතවත් {customer_name}, ඔබගේ රු.{amount} ණය {loan_no} නිකුත් කරන ලදී. පළමු වාරිකය රු.{instalment} {due_date} දිනට ගෙවිය යුතුය. - {company}',1),
(6,1,'loan_disbursed','ta','அன்புள்ள {customer_name}, உங்கள் ரூ.{amount} கடன் {loan_no} வழங்கப்பட்டது. முதல் தவணை ரூ.{instalment} {due_date} அன்று செலுத்த வேண்டும். - {company}',1),
(7,1,'application_approved','en','Dear {customer_name}, your loan application {application_no} for Rs.{amount} has been approved. - {company}',1),
(8,1,'application_approved','si','හිතවත් {customer_name}, ඔබගේ රු.{amount} ණය අයදුම්පත {application_no} අනුමත කර ඇත. - {company}',1),
(9,1,'application_approved','ta','அன்புள்ள {customer_name}, உங்கள் ரூ.{amount} கடன் விண்ணப்பம் {application_no} அங்கீகரிக்கப்பட்டது. - {company}',1),
(10,1,'due_reminder','en','Reminder: Dear {customer_name}, instalment of Rs.{amount} for loan {loan_no} is due on {due_date}. - {company} {branch}',1),
(11,1,'due_reminder','si','මතක් කිරීම: හිතවත් {customer_name}, ණය {loan_no} සඳහා රු.{amount} වාරිකය {due_date} දිනට ගෙවිය යුතුය. - {company} {branch}',1),
(12,1,'due_reminder','ta','நினைவூட்டல்: அன்புள்ள {customer_name}, கடன் {loan_no} க்கான ரூ.{amount} தவணை {due_date} அன்று செலுத்த வேண்டும். - {company} {branch}',1),
(13,1,'overdue_notice','en','Dear {customer_name}, loan {loan_no} has an overdue amount of Rs.{amount} ({days} days). Please settle immediately. - {company} {branch}',1),
(14,1,'overdue_notice','si','හිතවත් {customer_name}, ණය {loan_no} හි රු.{amount} ක හිඟ මුදලක් ඇත (දින {days}). කරුණාකර වහාම ගෙවන්න. - {company} {branch}',1),
(15,1,'overdue_notice','ta','அன்புள்ள {customer_name}, கடன் {loan_no} இல் ரூ.{amount} நிலுவை உள்ளது ({days} நாட்கள்). உடனடியாக செலுத்தவும். - {company} {branch}',1);
/*!40000 ALTER TABLE `sms_templates` ENABLE KEYS */;
UNLOCK TABLES;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE IF NOT EXISTS `subscription_invoices` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` int(10) unsigned NOT NULL,
  `invoice_no` varchar(30) NOT NULL,
  `plan_id` int(10) unsigned DEFAULT NULL,
  `period_start` date NOT NULL,
  `period_end` date NOT NULL,
  `amount` decimal(15,2) NOT NULL,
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
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE IF NOT EXISTS `subscription_plans` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(100) NOT NULL,
  `billing_cycle` enum('monthly','quarterly','annual','custom') NOT NULL DEFAULT 'monthly',
  `cycle_months` int(11) NOT NULL DEFAULT 1,
  `price` decimal(15,2) NOT NULL DEFAULT 0.00,
  `max_users` int(11) NOT NULL DEFAULT 5,
  `max_branches` int(11) NOT NULL DEFAULT 1,
  `max_storage_mb` int(11) NOT NULL DEFAULT 500,
  `trial_days` int(11) NOT NULL DEFAULT 14,
  `features` text DEFAULT NULL,
  `status` enum('active','inactive') NOT NULL DEFAULT 'active',
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `subscription_plans` WRITE;
/*!40000 ALTER TABLE `subscription_plans` DISABLE KEYS */;
INSERT INTO `subscription_plans` VALUES
(1,'Starter','monthly',1,7500.00,5,1,1024,14,'Core lending, SMS','active','2026-12-10 11:16:18'),
(2,'Growth','monthly',1,18000.00,25,5,5120,14,'Core lending, accounting, field collection, SMS','active','2026-12-10 11:16:18'),
(3,'Enterprise (Annual)','annual',12,480000.00,0,0,51200,30,'Unlimited users and branches','active','2026-12-10 11:16:18');
/*!40000 ALTER TABLE `subscription_plans` ENABLE KEYS */;
UNLOCK TABLES;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE IF NOT EXISTS `support_access` (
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
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE IF NOT EXISTS `support_requests` (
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
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE IF NOT EXISTS `system_updates` (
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
  `uploaded_by` int(10) unsigned DEFAULT NULL,
  `applied_by` int(10) unsigned DEFAULT NULL,
  `applied_at` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_upd_version` (`version`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `system_updates` WRITE;
/*!40000 ALTER TABLE `system_updates` DISABLE KEYS */;
INSERT INTO `system_updates` VALUES
(1,'1.1.0','1.0.0','Centers, group collection, updates & email','- Centers (kendras) with customer groups: register members into a center and group.\n- Center collection: load a whole center and post every member\'s installment in one go (cashier screen).\n- Field app: pick a center and collect the whole center at the meeting, even offline.\n- Center collection sheets (printable) and a center portfolio report.\n- Email (SMTP) settings: password reset links and notices are now emailed.\n- System updates are installed by uploading a ZIP package; release notes appear here.',NULL,NULL,0,'release_note',NULL,NULL,1,NULL,NULL,'2026-12-10 11:16:18','2026-12-10 11:16:18');
/*!40000 ALTER TABLE `system_updates` ENABLE KEYS */;
UNLOCK TABLES;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE IF NOT EXISTS `tenant_settings` (
  `tenant_id` int(10) unsigned NOT NULL,
  `skey` varchar(80) NOT NULL,
  `svalue` text DEFAULT NULL,
  PRIMARY KEY (`tenant_id`,`skey`),
  CONSTRAINT `tenant_settings_ibfk_1` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `tenant_settings` WRITE;
/*!40000 ALTER TABLE `tenant_settings` DISABLE KEYS */;
INSERT INTO `tenant_settings` VALUES
(1,'company_created','2026-12-10T11:16:18+05:30');
/*!40000 ALTER TABLE `tenant_settings` ENABLE KEYS */;
UNLOCK TABLES;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE IF NOT EXISTS `tenants` (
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
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `code` (`code`),
  KEY `plan_id` (`plan_id`),
  CONSTRAINT `tenants_ibfk_1` FOREIGN KEY (`plan_id`) REFERENCES `subscription_plans` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `tenants` WRITE;
/*!40000 ALTER TABLE `tenants` DISABLE KEYS */;
INSERT INTO `tenants` VALUES
(1,'DEMO','Demo Micro Credit (Pvt) Ltd','Demo Micro Credit (Private) Limited','PV 000000','No. 1, Main Street, Kurunegala','0370000000','info@demo.lk','active',2,'2026-12-10','2027-01-10',7,'en',1,'2026-12-10 11:16:18');
/*!40000 ALTER TABLE `tenants` ENABLE KEYS */;
UNLOCK TABLES;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE IF NOT EXISTS `user_branches` (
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
INSERT INTO `user_branches` VALUES
(2,1),
(3,1),
(3,2),
(4,1),
(5,1),
(5,2),
(6,1),
(7,1),
(8,1),
(9,1),
(10,1);
/*!40000 ALTER TABLE `user_branches` ENABLE KEYS */;
UNLOCK TABLES;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE IF NOT EXISTS `user_permissions` (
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
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE IF NOT EXISTS `users` (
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
) ENGINE=InnoDB AUTO_INCREMENT=11 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `users` WRITE;
/*!40000 ALTER TABLE `users` DISABLE KEYS */;
INSERT INTO `users` VALUES
(1,NULL,NULL,'superadmin','$2y$10$viOxqWTnyJBR1N2u3PerjOoVuI65frbv/66I1fZX0CGHzSVLAG5mG','Platform Administrator',NULL,NULL,'en',1,'active',NULL,NULL,0,NULL,NULL,0,1,NULL,'2026-12-10 11:16:18',NULL),
(2,1,1,'demo.admin','$2y$10$1ksk38b8HjXQpqPwRVKEzO0r2Aod7P9jbiQevexIVYVFkPkpjTxNu','Demo Company Admin','info@demo.lk',NULL,'en',0,'active',NULL,NULL,0,NULL,NULL,0,0,NULL,'2026-12-10 11:16:18',NULL),
(3,1,2,'demo.manager','$2y$10$nB4bcDxCjAcC0lB3EY6V9OG4J2WuHczxVKXf2xEhFUtsyY3EumktO','Nimal Perera',NULL,'0770000000','en',0,'active',NULL,NULL,0,NULL,NULL,0,0,NULL,'2026-12-10 11:16:18',NULL),
(4,1,3,'demo.officer','$2y$10$OVx4yTHJcnMe77KAFfZYkeF4eb4cm81wu1z6G5qw1LOXpbCMUxt9K','Kasun Silva',NULL,'0770000000','en',0,'active',NULL,NULL,0,NULL,NULL,0,0,NULL,'2026-12-10 11:16:18',NULL),
(5,1,4,'demo.credit','$2y$10$6JcJ9tbBjGXqr6Uh0jYl1eY/mjEq7BhukBUwCeafJgzmRK.2/0OBG','Dilani Fernando',NULL,'0770000000','en',0,'active',NULL,NULL,0,NULL,NULL,0,0,NULL,'2026-12-10 11:16:18',NULL),
(6,1,5,'demo.collector','$2y$10$h745mkt2FoyvZwQpNVXcUeHfkewIfpqHge35KV7V8.V1PxH/y/UiW','Saman Kumara',NULL,'0770000000','en',0,'active',NULL,NULL,0,NULL,NULL,0,0,NULL,'2026-12-10 11:16:18',NULL),
(7,1,6,'demo.cashier','$2y$10$Q7.D4bMrhrxgm1PHlWJ78u9H.vXRxOX8JhTq8O47ZpV16ZdxNRNf2','Ishara Jayasinghe',NULL,'0770000000','en',0,'active',NULL,NULL,0,NULL,NULL,0,0,NULL,'2026-12-10 11:16:18',NULL),
(8,1,7,'demo.accountant','$2y$10$hlEAS9vgLzlSxEJ/RlFZG.BS5IckjEugFZhZu1n2GCFZm5B2fIg72','Ruwan Bandara',NULL,'0770000000','en',0,'active',NULL,NULL,0,NULL,NULL,0,0,NULL,'2026-12-10 11:16:18',NULL),
(9,1,9,'demo.auditor','$2y$10$6/dPAzYXq/HhdXGfY7ESyuIT68aPkn9lO5C/EgkSITtESRtatiEQe','Auditor View',NULL,'0770000000','en',0,'active',NULL,NULL,0,NULL,NULL,0,0,NULL,'2026-12-10 11:16:19',NULL),
(10,1,8,'demo.recovery','$2y$10$5fuaHE9jxaxmcNdRmD/TD.ruxQ7G3KeTlRpFcA8rS4YPNsy1Lccou','Ruwan Bandara',NULL,'0770000000','en',0,'active',NULL,NULL,0,NULL,NULL,0,0,NULL,'2026-12-10 11:16:19',NULL);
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

