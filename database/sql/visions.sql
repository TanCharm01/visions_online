-- Visions Braid Bar: database with demo data (stylists, services, reviews, bookings, demo logins).
-- Generated 2026-12-12 from the Laravel migrations and seeders. Demo password for every account: password
-- Import in phpMyAdmin (Import tab) or: mysql -u root < database/sql/visions.sql
-- Creates the database 'visions' if it does not exist. Do not use on a live server: the live
-- package has its own dump with the passwords from DEMO_PASSWORD and ADMIN_PASSWORD.

-- MariaDB dump 10.19  Distrib 10.4.32-MariaDB, for Win64 (AMD64)
--
-- Host: 127.0.0.1    Database: visions
-- ------------------------------------------------------
-- Server version	10.4.32-MariaDB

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

--
-- Current Database: `visions`
--

CREATE DATABASE /*!32312 IF NOT EXISTS*/ `visions` /*!40100 DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci */;

USE `visions`;

--
-- Table structure for table `application_photos`
--

DROP TABLE IF EXISTS `application_photos`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `application_photos` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `application_id` bigint(20) unsigned NOT NULL,
  `path` varchar(255) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `application_photos_application_id_foreign` (`application_id`),
  CONSTRAINT `application_photos_application_id_foreign` FOREIGN KEY (`application_id`) REFERENCES `stylist_applications` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `application_photos`
--

LOCK TABLES `application_photos` WRITE;
/*!40000 ALTER TABLE `application_photos` DISABLE KEYS */;
/*!40000 ALTER TABLE `application_photos` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `blocked_dates`
--

DROP TABLE IF EXISTS `blocked_dates`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `blocked_dates` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `stylist_id` bigint(20) unsigned NOT NULL,
  `date` date NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `blocked_dates_stylist_id_date_unique` (`stylist_id`,`date`),
  CONSTRAINT `blocked_dates_stylist_id_foreign` FOREIGN KEY (`stylist_id`) REFERENCES `stylists` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `blocked_dates`
--

LOCK TABLES `blocked_dates` WRITE;
/*!40000 ALTER TABLE `blocked_dates` DISABLE KEYS */;
/*!40000 ALTER TABLE `blocked_dates` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `booking_addons`
--

DROP TABLE IF EXISTS `booking_addons`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `booking_addons` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `booking_id` bigint(20) unsigned NOT NULL,
  `name` varchar(255) NOT NULL,
  `price` int(10) unsigned NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `booking_addons_booking_id_foreign` (`booking_id`),
  CONSTRAINT `booking_addons_booking_id_foreign` FOREIGN KEY (`booking_id`) REFERENCES `bookings` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `booking_addons`
--

LOCK TABLES `booking_addons` WRITE;
/*!40000 ALTER TABLE `booking_addons` DISABLE KEYS */;
/*!40000 ALTER TABLE `booking_addons` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `booking_slots`
--

DROP TABLE IF EXISTS `booking_slots`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `booking_slots` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `booking_id` bigint(20) unsigned NOT NULL,
  `stylist_id` bigint(20) unsigned NOT NULL,
  `slot_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `booking_slots_stylist_id_slot_at_unique` (`stylist_id`,`slot_at`),
  KEY `booking_slots_booking_id_foreign` (`booking_id`),
  CONSTRAINT `booking_slots_booking_id_foreign` FOREIGN KEY (`booking_id`) REFERENCES `bookings` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=55 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `booking_slots`
--

LOCK TABLES `booking_slots` WRITE;
/*!40000 ALTER TABLE `booking_slots` DISABLE KEYS */;
INSERT INTO `booking_slots` VALUES (1,1,1,'2026-12-22 10:00:00'),(2,1,1,'2026-12-22 10:30:00'),(3,1,1,'2026-12-22 11:00:00'),(4,1,1,'2026-12-22 11:30:00'),(5,1,1,'2026-12-22 12:00:00'),(6,1,1,'2026-12-22 12:30:00'),(7,1,1,'2026-12-22 13:00:00'),(8,1,1,'2026-12-22 13:30:00'),(9,1,1,'2026-12-22 14:00:00'),(10,1,1,'2026-12-22 14:30:00'),(11,1,1,'2026-12-22 15:00:00'),(12,1,1,'2026-12-22 15:30:00'),(13,1,1,'2026-12-22 16:00:00'),(14,2,3,'2026-12-26 10:00:00'),(15,2,3,'2026-12-26 10:30:00'),(16,2,3,'2026-12-26 11:00:00'),(17,2,3,'2026-12-26 11:30:00'),(18,2,3,'2026-12-26 12:00:00'),(19,2,3,'2026-12-26 12:30:00'),(20,2,3,'2026-12-26 13:00:00'),(21,2,3,'2026-12-26 13:30:00'),(22,2,3,'2026-12-26 14:00:00'),(23,2,3,'2026-12-26 14:30:00'),(24,2,3,'2026-12-26 15:00:00'),(25,2,3,'2026-12-26 15:30:00'),(26,4,1,'2026-12-15 09:00:00'),(27,4,1,'2026-12-15 09:30:00'),(28,4,1,'2026-12-15 10:00:00'),(29,4,1,'2026-12-15 10:30:00'),(30,4,1,'2026-12-15 11:00:00'),(31,4,1,'2026-12-15 11:30:00'),(32,4,1,'2026-12-15 12:00:00'),(33,4,1,'2026-12-15 12:30:00'),(34,4,1,'2026-12-15 13:00:00'),(35,4,1,'2026-12-15 13:30:00'),(36,4,1,'2026-12-15 14:00:00'),(37,4,1,'2026-12-15 14:30:00'),(38,4,1,'2026-12-15 15:00:00'),(39,4,1,'2026-12-15 15:30:00'),(40,4,1,'2026-12-15 16:00:00'),(41,5,1,'2026-12-17 11:00:00'),(42,5,1,'2026-12-17 11:30:00'),(43,5,1,'2026-12-17 12:00:00'),(44,5,1,'2026-12-17 12:30:00'),(45,5,1,'2026-12-17 13:00:00'),(46,5,1,'2026-12-17 13:30:00'),(47,5,1,'2026-12-17 14:00:00'),(48,5,1,'2026-12-17 14:30:00'),(49,5,1,'2026-12-17 15:00:00'),(50,5,1,'2026-12-17 15:30:00'),(51,5,1,'2026-12-17 16:00:00'),(52,5,1,'2026-12-17 16:30:00'),(53,5,1,'2026-12-17 17:00:00'),(54,5,1,'2026-12-17 17:30:00');
/*!40000 ALTER TABLE `booking_slots` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `bookings`
--

DROP TABLE IF EXISTS `bookings`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `bookings` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `reference` varchar(20) NOT NULL,
  `customer_id` bigint(20) unsigned NOT NULL,
  `stylist_id` bigint(20) unsigned NOT NULL,
  `service_id` bigint(20) unsigned DEFAULT NULL,
  `service_name` varchar(255) NOT NULL,
  `length_key` varchar(20) NOT NULL,
  `length_label` varchar(40) NOT NULL,
  `starts_at` datetime NOT NULL,
  `ends_at` datetime NOT NULL,
  `duration_min` smallint(5) unsigned NOT NULL,
  `mode` varchar(12) NOT NULL,
  `address_line` varchar(255) DEFAULT NULL,
  `address_area` varchar(255) DEFAULT NULL,
  `access_notes` varchar(255) DEFAULT NULL,
  `contact_name` varchar(255) NOT NULL,
  `contact_email` varchar(255) NOT NULL,
  `contact_phone` varchar(30) NOT NULL,
  `subtotal` int(10) unsigned NOT NULL,
  `travel_fee` int(10) unsigned NOT NULL DEFAULT 0,
  `booking_fee` int(10) unsigned NOT NULL,
  `total` int(10) unsigned NOT NULL,
  `commission_rate` decimal(5,2) NOT NULL,
  `commission_amount` int(10) unsigned NOT NULL,
  `stylist_earnings` int(10) unsigned NOT NULL,
  `payment_option` varchar(10) NOT NULL DEFAULT 'deposit',
  `amount_due_now` int(10) unsigned NOT NULL,
  `amount_paid` int(10) unsigned NOT NULL DEFAULT 0,
  `payment_status` varchar(20) NOT NULL DEFAULT 'unpaid',
  `status` varchar(20) NOT NULL DEFAULT 'pending',
  `cancel_reason` varchar(255) DEFAULT NULL,
  `payout_id` bigint(20) unsigned DEFAULT NULL,
  `expires_at` timestamp NULL DEFAULT NULL,
  `confirmed_at` timestamp NULL DEFAULT NULL,
  `completed_at` timestamp NULL DEFAULT NULL,
  `cancelled_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `bookings_reference_unique` (`reference`),
  KEY `bookings_service_id_foreign` (`service_id`),
  KEY `bookings_stylist_id_starts_at_index` (`stylist_id`,`starts_at`),
  KEY `bookings_customer_id_starts_at_index` (`customer_id`,`starts_at`),
  KEY `bookings_payment_status_index` (`payment_status`),
  KEY `bookings_status_index` (`status`),
  KEY `bookings_payout_id_index` (`payout_id`),
  CONSTRAINT `bookings_customer_id_foreign` FOREIGN KEY (`customer_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `bookings_service_id_foreign` FOREIGN KEY (`service_id`) REFERENCES `services` (`id`) ON DELETE SET NULL,
  CONSTRAINT `bookings_stylist_id_foreign` FOREIGN KEY (`stylist_id`) REFERENCES `stylists` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `bookings`
--

LOCK TABLES `bookings` WRITE;
/*!40000 ALTER TABLE `bookings` DISABLE KEYS */;
INSERT INTO `bookings` VALUES (1,'VBB-21418',2,1,1,'Knotless Braids','mid-back','Mid-back','2026-12-22 10:00:00','2026-12-22 16:30:00',390,'studio',NULL,NULL,NULL,'Ama Mensah','ama@visions.test','(301) 555-0102',27500,0,1375,28875,15.00,4125,23375,'deposit',8663,8663,'deposit_paid','pending',NULL,NULL,NULL,NULL,NULL,NULL,'2026-12-12 09:18:07','2026-12-12 09:18:07'),(2,'VBB-21402',2,3,9,'Passion Twists','mid-back','Mid-back','2026-12-26 10:00:00','2026-12-26 16:00:00',360,'house_call','4810 Palmer Road','Oxon Hill',NULL,'Ama Mensah','ama@visions.test','(301) 555-0102',24500,3500,1225,29225,15.00,3675,24325,'deposit',8768,8768,'deposit_paid','confirmed',NULL,NULL,NULL,'2026-12-24 10:00:00',NULL,NULL,'2026-12-12 09:18:07','2026-12-12 09:18:07'),(3,'VBB-20988',2,2,5,'Fulani Braids','mid-back','Mid-back','2026-11-02 10:00:00','2026-11-02 14:00:00',240,'studio',NULL,NULL,NULL,'Ama Mensah','ama@visions.test','(301) 555-0102',19500,0,975,20475,15.00,2925,16575,'full',20475,20475,'paid_in_full','completed',NULL,NULL,NULL,'2026-10-31 10:00:00','2026-11-02 14:00:00',NULL,'2026-10-28 10:00:00','2026-12-12 09:18:07'),(4,'VBB-21431',3,1,2,'Boho Braids','mid-back','Mid-back','2026-12-15 09:00:00','2026-12-15 16:30:00',450,'house_call','220 Waterfront Street','National Harbor',NULL,'Selina Tetteh','selina@visions.test','(301) 555-0121',32500,2500,1625,36625,15.00,4875,30125,'deposit',10988,10988,'deposit_paid','pending',NULL,NULL,NULL,NULL,NULL,NULL,'2026-12-10 09:00:00','2026-12-12 09:18:07'),(5,'VBB-21425',4,1,3,'Box Braids','mid-back','Mid-back','2026-12-17 11:00:00','2026-12-17 18:00:00',420,'studio',NULL,NULL,NULL,'Mavis Appiah','mavis@visions.test','(240) 555-0122',24500,0,1225,25725,15.00,3675,20825,'full',25725,25725,'paid_in_full','confirmed',NULL,NULL,NULL,'2026-12-15 11:00:00',NULL,NULL,'2026-12-12 09:18:07','2026-12-12 09:18:07'),(6,'VBB-21390',5,1,4,'Passion Twists','mid-back','Mid-back','2026-12-05 10:00:00','2026-12-05 16:00:00',360,'studio',NULL,NULL,NULL,'Akosua Darko','akosua@visions.test','(301) 555-0123',24500,0,1225,25725,15.00,3675,20825,'full',25725,25725,'paid_in_full','completed',NULL,NULL,NULL,'2026-12-03 10:00:00','2026-12-05 16:00:00',NULL,'2026-11-30 10:00:00','2026-12-12 09:18:07'),(7,'VBB-21377',6,1,1,'Knotless Braids','mid-back','Mid-back','2026-11-28 09:00:00','2026-11-28 15:30:00',390,'studio',NULL,NULL,NULL,'Adwoa Nyarko','adwoa@visions.test','(202) 555-0124',27500,0,1375,28875,15.00,4125,23375,'full',28875,28875,'paid_in_full','completed',NULL,NULL,NULL,'2026-11-26 09:00:00','2026-11-28 15:30:00',NULL,'2026-11-23 09:00:00','2026-12-12 09:18:07');
/*!40000 ALTER TABLE `bookings` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `cache`
--

DROP TABLE IF EXISTS `cache`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `cache` (
  `key` varchar(255) NOT NULL,
  `value` mediumtext NOT NULL,
  `expiration` bigint(20) NOT NULL,
  PRIMARY KEY (`key`),
  KEY `cache_expiration_index` (`expiration`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `cache`
--

LOCK TABLES `cache` WRITE;
/*!40000 ALTER TABLE `cache` DISABLE KEYS */;
/*!40000 ALTER TABLE `cache` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `cache_locks`
--

DROP TABLE IF EXISTS `cache_locks`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `cache_locks` (
  `key` varchar(255) NOT NULL,
  `owner` varchar(255) NOT NULL,
  `expiration` bigint(20) NOT NULL,
  PRIMARY KEY (`key`),
  KEY `cache_locks_expiration_index` (`expiration`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `cache_locks`
--

LOCK TABLES `cache_locks` WRITE;
/*!40000 ALTER TABLE `cache_locks` DISABLE KEYS */;
/*!40000 ALTER TABLE `cache_locks` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `failed_jobs`
--

DROP TABLE IF EXISTS `failed_jobs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `failed_jobs` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `uuid` varchar(255) NOT NULL,
  `connection` varchar(255) NOT NULL,
  `queue` varchar(255) NOT NULL,
  `payload` longtext NOT NULL,
  `exception` longtext NOT NULL,
  `failed_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `failed_jobs_uuid_unique` (`uuid`),
  KEY `failed_jobs_connection_queue_failed_at_index` (`connection`,`queue`,`failed_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `failed_jobs`
--

LOCK TABLES `failed_jobs` WRITE;
/*!40000 ALTER TABLE `failed_jobs` DISABLE KEYS */;
/*!40000 ALTER TABLE `failed_jobs` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `job_batches`
--

DROP TABLE IF EXISTS `job_batches`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `job_batches` (
  `id` varchar(255) NOT NULL,
  `name` varchar(255) NOT NULL,
  `total_jobs` int(11) NOT NULL,
  `pending_jobs` int(11) NOT NULL,
  `failed_jobs` int(11) NOT NULL,
  `failed_job_ids` longtext NOT NULL,
  `options` mediumtext DEFAULT NULL,
  `cancelled_at` int(11) DEFAULT NULL,
  `created_at` int(11) NOT NULL,
  `finished_at` int(11) DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `job_batches`
--

LOCK TABLES `job_batches` WRITE;
/*!40000 ALTER TABLE `job_batches` DISABLE KEYS */;
/*!40000 ALTER TABLE `job_batches` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `jobs`
--

DROP TABLE IF EXISTS `jobs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `jobs` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `queue` varchar(255) NOT NULL,
  `payload` longtext NOT NULL,
  `attempts` smallint(5) unsigned NOT NULL,
  `reserved_at` int(10) unsigned DEFAULT NULL,
  `available_at` int(10) unsigned NOT NULL,
  `created_at` int(10) unsigned NOT NULL,
  PRIMARY KEY (`id`),
  KEY `jobs_queue_index` (`queue`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `jobs`
--

LOCK TABLES `jobs` WRITE;
/*!40000 ALTER TABLE `jobs` DISABLE KEYS */;
/*!40000 ALTER TABLE `jobs` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `migrations`
--

DROP TABLE IF EXISTS `migrations`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `migrations` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `migration` varchar(255) NOT NULL,
  `batch` int(11) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `migrations`
--

LOCK TABLES `migrations` WRITE;
/*!40000 ALTER TABLE `migrations` DISABLE KEYS */;
INSERT INTO `migrations` VALUES (1,'0001_01_01_000000_create_users_table',1),(2,'0001_01_01_000001_create_cache_table',1),(3,'0001_01_01_000002_create_jobs_table',1),(4,'2026_12_04_100000_create_stylist_tables',1),(5,'2026_12_08_100000_create_booking_tables',1),(6,'2026_12_09_100000_create_payments_table',1),(7,'2026_12_10_100000_create_payouts_table',1),(8,'2026_12_11_100000_create_stylist_applications_table',1);
/*!40000 ALTER TABLE `migrations` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `password_reset_tokens`
--

DROP TABLE IF EXISTS `password_reset_tokens`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `password_reset_tokens` (
  `email` varchar(255) NOT NULL,
  `token` varchar(255) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `password_reset_tokens`
--

LOCK TABLES `password_reset_tokens` WRITE;
/*!40000 ALTER TABLE `password_reset_tokens` DISABLE KEYS */;
/*!40000 ALTER TABLE `password_reset_tokens` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `payments`
--

DROP TABLE IF EXISTS `payments`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `payments` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `booking_id` bigint(20) unsigned NOT NULL,
  `gateway` varchar(20) NOT NULL,
  `method` varchar(20) NOT NULL,
  `reference` varchar(120) NOT NULL,
  `amount` int(10) unsigned NOT NULL,
  `currency` varchar(3) NOT NULL,
  `status` varchar(12) NOT NULL DEFAULT 'pending',
  `gateway_payload` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`gateway_payload`)),
  `paid_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `payments_reference_unique` (`reference`),
  KEY `payments_booking_id_foreign` (`booking_id`),
  KEY `payments_status_index` (`status`),
  CONSTRAINT `payments_booking_id_foreign` FOREIGN KEY (`booking_id`) REFERENCES `bookings` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `payments`
--

LOCK TABLES `payments` WRITE;
/*!40000 ALTER TABLE `payments` DISABLE KEYS */;
/*!40000 ALTER TABLE `payments` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `payouts`
--

DROP TABLE IF EXISTS `payouts`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `payouts` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `stylist_id` bigint(20) unsigned NOT NULL,
  `booking_count` int(10) unsigned NOT NULL,
  `gross` int(10) unsigned NOT NULL,
  `commission` int(10) unsigned NOT NULL,
  `collected` int(10) unsigned NOT NULL,
  `amount` int(11) NOT NULL,
  `paid_at` timestamp NULL DEFAULT NULL,
  `paid_by` bigint(20) unsigned DEFAULT NULL,
  `note` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `payouts_stylist_id_foreign` (`stylist_id`),
  KEY `payouts_paid_by_foreign` (`paid_by`),
  CONSTRAINT `payouts_paid_by_foreign` FOREIGN KEY (`paid_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `payouts_stylist_id_foreign` FOREIGN KEY (`stylist_id`) REFERENCES `stylists` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `payouts`
--

LOCK TABLES `payouts` WRITE;
/*!40000 ALTER TABLE `payouts` DISABLE KEYS */;
/*!40000 ALTER TABLE `payouts` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `portfolio_photos`
--

DROP TABLE IF EXISTS `portfolio_photos`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `portfolio_photos` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `stylist_id` bigint(20) unsigned NOT NULL,
  `path` varchar(255) DEFAULT NULL,
  `art_key` varchar(32) DEFAULT NULL,
  `sort` smallint(5) unsigned NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `portfolio_photos_stylist_id_foreign` (`stylist_id`),
  CONSTRAINT `portfolio_photos_stylist_id_foreign` FOREIGN KEY (`stylist_id`) REFERENCES `stylists` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=49 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `portfolio_photos`
--

LOCK TABLES `portfolio_photos` WRITE;
/*!40000 ALTER TABLE `portfolio_photos` DISABLE KEYS */;
INSERT INTO `portfolio_photos` VALUES (1,1,NULL,'knotless',0,'2026-12-12 09:18:07','2026-12-12 09:18:07'),(2,1,NULL,'boho',1,'2026-12-12 09:18:07','2026-12-12 09:18:07'),(3,1,NULL,'box',2,'2026-12-12 09:18:07','2026-12-12 09:18:07'),(4,1,NULL,'passion',3,'2026-12-12 09:18:07','2026-12-12 09:18:07'),(5,1,NULL,'knotless',4,'2026-12-12 09:18:07','2026-12-12 09:18:07'),(6,1,NULL,'boho',5,'2026-12-12 09:18:07','2026-12-12 09:18:07'),(7,1,NULL,'box',6,'2026-12-12 09:18:07','2026-12-12 09:18:07'),(8,1,NULL,'passion',7,'2026-12-12 09:18:07','2026-12-12 09:18:07'),(9,2,NULL,'fulani',0,'2026-12-12 09:18:07','2026-12-12 09:18:07'),(10,2,NULL,'stitch',1,'2026-12-12 09:18:07','2026-12-12 09:18:07'),(11,2,NULL,'feedin',2,'2026-12-12 09:18:07','2026-12-12 09:18:07'),(12,2,NULL,'goddess',3,'2026-12-12 09:18:07','2026-12-12 09:18:07'),(13,2,NULL,'fulani',4,'2026-12-12 09:18:07','2026-12-12 09:18:07'),(14,2,NULL,'stitch',5,'2026-12-12 09:18:07','2026-12-12 09:18:07'),(15,2,NULL,'feedin',6,'2026-12-12 09:18:07','2026-12-12 09:18:07'),(16,2,NULL,'goddess',7,'2026-12-12 09:18:07','2026-12-12 09:18:07'),(17,3,NULL,'passion',0,'2026-12-12 09:18:07','2026-12-12 09:18:07'),(18,3,NULL,'faux',1,'2026-12-12 09:18:07','2026-12-12 09:18:07'),(19,3,NULL,'locs',2,'2026-12-12 09:18:07','2026-12-12 09:18:07'),(20,3,NULL,'boho',3,'2026-12-12 09:18:07','2026-12-12 09:18:07'),(21,3,NULL,'passion',4,'2026-12-12 09:18:07','2026-12-12 09:18:07'),(22,3,NULL,'faux',5,'2026-12-12 09:18:07','2026-12-12 09:18:07'),(23,3,NULL,'locs',6,'2026-12-12 09:18:07','2026-12-12 09:18:07'),(24,3,NULL,'boho',7,'2026-12-12 09:18:07','2026-12-12 09:18:07'),(25,4,NULL,'goddess',0,'2026-12-12 09:18:07','2026-12-12 09:18:07'),(26,4,NULL,'bridal',1,'2026-12-12 09:18:07','2026-12-12 09:18:07'),(27,4,NULL,'silk',2,'2026-12-12 09:18:07','2026-12-12 09:18:07'),(28,4,NULL,'knotless',3,'2026-12-12 09:18:07','2026-12-12 09:18:07'),(29,4,NULL,'goddess',4,'2026-12-12 09:18:07','2026-12-12 09:18:07'),(30,4,NULL,'bridal',5,'2026-12-12 09:18:07','2026-12-12 09:18:07'),(31,4,NULL,'silk',6,'2026-12-12 09:18:07','2026-12-12 09:18:07'),(32,4,NULL,'knotless',7,'2026-12-12 09:18:07','2026-12-12 09:18:07'),(33,5,NULL,'box',0,'2026-12-12 09:18:07','2026-12-12 09:18:07'),(34,5,NULL,'feedin',1,'2026-12-12 09:18:07','2026-12-12 09:18:07'),(35,5,NULL,'stitch',2,'2026-12-12 09:18:07','2026-12-12 09:18:07'),(36,5,NULL,'fulani',3,'2026-12-12 09:18:07','2026-12-12 09:18:07'),(37,5,NULL,'box',4,'2026-12-12 09:18:07','2026-12-12 09:18:07'),(38,5,NULL,'feedin',5,'2026-12-12 09:18:07','2026-12-12 09:18:07'),(39,5,NULL,'stitch',6,'2026-12-12 09:18:07','2026-12-12 09:18:07'),(40,5,NULL,'fulani',7,'2026-12-12 09:18:07','2026-12-12 09:18:07'),(41,6,NULL,'locs',0,'2026-12-12 09:18:07','2026-12-12 09:18:07'),(42,6,NULL,'silk',1,'2026-12-12 09:18:07','2026-12-12 09:18:07'),(43,6,NULL,'wash',2,'2026-12-12 09:18:07','2026-12-12 09:18:07'),(44,6,NULL,'passion',3,'2026-12-12 09:18:07','2026-12-12 09:18:07'),(45,6,NULL,'locs',4,'2026-12-12 09:18:07','2026-12-12 09:18:07'),(46,6,NULL,'silk',5,'2026-12-12 09:18:07','2026-12-12 09:18:07'),(47,6,NULL,'wash',6,'2026-12-12 09:18:07','2026-12-12 09:18:07'),(48,6,NULL,'passion',7,'2026-12-12 09:18:07','2026-12-12 09:18:07');
/*!40000 ALTER TABLE `portfolio_photos` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `reviews`
--

DROP TABLE IF EXISTS `reviews`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `reviews` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `booking_id` bigint(20) unsigned DEFAULT NULL,
  `customer_id` bigint(20) unsigned NOT NULL,
  `stylist_id` bigint(20) unsigned NOT NULL,
  `rating` tinyint(3) unsigned NOT NULL,
  `body` text NOT NULL,
  `service_name` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `reviews_booking_id_unique` (`booking_id`),
  KEY `reviews_customer_id_foreign` (`customer_id`),
  KEY `reviews_stylist_id_created_at_index` (`stylist_id`,`created_at`),
  CONSTRAINT `reviews_customer_id_foreign` FOREIGN KEY (`customer_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `reviews_stylist_id_foreign` FOREIGN KEY (`stylist_id`) REFERENCES `stylists` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=37 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `reviews`
--

LOCK TABLES `reviews` WRITE;
/*!40000 ALTER TABLE `reviews` DISABLE KEYS */;
INSERT INTO `reviews` VALUES (1,NULL,3,1,5,'Gentle hands and so patient. The finish looked exactly like the photos on her page.','Knotless Braids','2026-12-06 15:00:00','2026-12-12 09:18:07'),(2,NULL,4,1,5,'Always on time. I book her every time I need a new style.','Boho Braids','2026-11-25 15:00:00','2026-12-12 09:18:07'),(3,NULL,5,1,5,'Easy to book, and the calendar showed exactly when she was free.','Box Braids','2026-11-14 15:00:00','2026-12-12 09:18:07'),(4,NULL,6,1,5,'My braids were neat, light and not tight at all. I slept well the same night.','Passion Twists','2026-11-03 15:00:00','2026-12-12 09:18:07'),(5,NULL,7,1,5,'She explained the aftercare and the style lasted almost eight weeks.','Knotless Braids','2026-10-23 15:00:00','2026-12-12 09:18:07'),(6,NULL,8,1,5,'Clean space, good music and the time flew. Worth every penny.','Boho Braids','2026-10-12 15:00:00','2026-12-12 09:18:07'),(7,NULL,9,1,5,'The travel fee was clear upfront and she arrived with everything she needed.','Box Braids','2026-10-01 15:00:00','2026-12-12 09:18:07'),(8,NULL,3,1,4,'Lovely result. It took a little longer than the estimate, but she kept me updated.','Passion Twists','2026-09-20 15:00:00','2026-12-12 09:18:07'),(9,NULL,4,2,5,'Parts were crisp and even. I have had so many compliments.','Fulani Braids','2026-12-03 15:00:00','2026-12-12 09:18:07'),(10,NULL,5,2,5,'Gentle hands and so patient. The finish looked exactly like the photos on her page.','Stitch Cornrows','2026-11-22 15:00:00','2026-12-12 09:18:07'),(11,NULL,6,2,5,'Always on time. I book her every time I need a new style.','Feed-in Braids','2026-11-11 15:00:00','2026-12-12 09:18:07'),(12,NULL,7,2,5,'Easy to book, and the calendar showed exactly when she was free.','Goddess Braids','2026-10-31 15:00:00','2026-12-12 09:18:07'),(13,NULL,8,2,4,'Great work and fair price. Parking near the studio was the only tricky part.','Fulani Braids','2026-10-20 15:00:00','2026-12-12 09:18:07'),(14,NULL,5,3,5,'My braids were neat, light and not tight at all. I slept well the same night.','Passion Twists','2026-11-30 15:00:00','2026-12-12 09:18:07'),(15,NULL,6,3,5,'She explained the aftercare and the style lasted almost eight weeks.','Faux Locs','2026-11-19 15:00:00','2026-12-12 09:18:07'),(16,NULL,7,3,5,'Clean space, good music and the time flew. Worth every penny.','Loc Retwist','2026-11-08 15:00:00','2026-12-12 09:18:07'),(17,NULL,8,3,5,'The travel fee was clear upfront and she arrived with everything she needed.','Boho Braids','2026-10-28 15:00:00','2026-12-12 09:18:07'),(18,NULL,9,3,4,'Lovely result. It took a little longer than the estimate, but she kept me updated.','Passion Twists','2026-10-17 15:00:00','2026-12-12 09:18:07'),(19,NULL,3,3,4,'Great work and fair price. Parking near the studio was the only tricky part.','Faux Locs','2026-10-06 15:00:00','2026-12-12 09:18:07'),(20,NULL,6,4,5,'Parts were crisp and even. I have had so many compliments.','Goddess Braids','2026-11-27 15:00:00','2026-12-12 09:18:07'),(21,NULL,7,4,5,'Gentle hands and so patient. The finish looked exactly like the photos on her page.','Bridal Updo','2026-11-16 15:00:00','2026-12-12 09:18:07'),(22,NULL,8,4,5,'Always on time. I book her every time I need a new style.','Silk Press','2026-11-05 15:00:00','2026-12-12 09:18:07'),(23,NULL,9,4,5,'Easy to book, and the calendar showed exactly when she was free.','Knotless Braids','2026-10-25 15:00:00','2026-12-12 09:18:07'),(24,NULL,3,4,5,'My braids were neat, light and not tight at all. I slept well the same night.','Goddess Braids','2026-10-14 15:00:00','2026-12-12 09:18:07'),(25,NULL,4,4,5,'She explained the aftercare and the style lasted almost eight weeks.','Bridal Updo','2026-10-03 15:00:00','2026-12-12 09:18:07'),(26,NULL,5,4,4,'Lovely result. It took a little longer than the estimate, but she kept me updated.','Silk Press','2026-09-22 15:00:00','2026-12-12 09:18:07'),(27,NULL,7,5,5,'Clean space, good music and the time flew. Worth every penny.','Box Braids','2026-11-24 15:00:00','2026-12-12 09:18:07'),(28,NULL,8,5,5,'The travel fee was clear upfront and she arrived with everything she needed.','Feed-in Braids','2026-11-13 15:00:00','2026-12-12 09:18:07'),(29,NULL,9,5,4,'Great work and fair price. Parking near the studio was the only tricky part.','Stitch Cornrows','2026-11-02 15:00:00','2026-12-12 09:18:07'),(30,NULL,3,5,5,'Parts were crisp and even. I have had so many compliments.','Fulani Braids','2026-10-22 15:00:00','2026-12-12 09:18:07'),(31,NULL,4,5,4,'Lovely result. It took a little longer than the estimate, but she kept me updated.','Box Braids','2026-10-11 15:00:00','2026-12-12 09:18:07'),(32,NULL,8,6,5,'Gentle hands and so patient. The finish looked exactly like the photos on her page.','Loc Retwist','2026-11-21 15:00:00','2026-12-12 09:18:07'),(33,NULL,9,6,5,'Always on time. I book her every time I need a new style.','Silk Press','2026-11-10 15:00:00','2026-12-12 09:18:07'),(34,NULL,3,6,5,'Easy to book, and the calendar showed exactly when she was free.','Wash and Style','2026-10-30 15:00:00','2026-12-12 09:18:07'),(35,NULL,4,6,4,'Great work and fair price. Parking near the studio was the only tricky part.','Passion Twists','2026-10-19 15:00:00','2026-12-12 09:18:07'),(36,NULL,5,6,5,'My braids were neat, light and not tight at all. I slept well the same night.','Loc Retwist','2026-10-08 15:00:00','2026-12-12 09:18:07');
/*!40000 ALTER TABLE `reviews` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `service_addons`
--

DROP TABLE IF EXISTS `service_addons`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `service_addons` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `service_id` bigint(20) unsigned NOT NULL,
  `name` varchar(255) NOT NULL,
  `price` int(10) unsigned NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `service_addons_service_id_foreign` (`service_id`),
  CONSTRAINT `service_addons_service_id_foreign` FOREIGN KEY (`service_id`) REFERENCES `services` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=81 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `service_addons`
--

LOCK TABLES `service_addons` WRITE;
/*!40000 ALTER TABLE `service_addons` DISABLE KEYS */;
INSERT INTO `service_addons` VALUES (1,1,'Curly ends',3000,'2026-12-12 09:18:07','2026-12-12 09:18:07'),(2,1,'Beads',1500,'2026-12-12 09:18:07','2026-12-12 09:18:07'),(3,1,'Gold cuffs',1000,'2026-12-12 09:18:07','2026-12-12 09:18:07'),(4,1,'Wash and blow-dry',3500,'2026-12-12 09:18:07','2026-12-12 09:18:07'),(5,2,'Curly ends',3000,'2026-12-12 09:18:07','2026-12-12 09:18:07'),(6,2,'Beads',1500,'2026-12-12 09:18:07','2026-12-12 09:18:07'),(7,2,'Gold cuffs',1000,'2026-12-12 09:18:07','2026-12-12 09:18:07'),(8,2,'Wash and blow-dry',3500,'2026-12-12 09:18:07','2026-12-12 09:18:07'),(9,3,'Curly ends',3000,'2026-12-12 09:18:07','2026-12-12 09:18:07'),(10,3,'Beads',1500,'2026-12-12 09:18:07','2026-12-12 09:18:07'),(11,3,'Gold cuffs',1000,'2026-12-12 09:18:07','2026-12-12 09:18:07'),(12,3,'Wash and blow-dry',3500,'2026-12-12 09:18:07','2026-12-12 09:18:07'),(13,4,'Curly ends',3000,'2026-12-12 09:18:07','2026-12-12 09:18:07'),(14,4,'Beads',1500,'2026-12-12 09:18:07','2026-12-12 09:18:07'),(15,4,'Gold cuffs',1000,'2026-12-12 09:18:07','2026-12-12 09:18:07'),(16,4,'Wash and blow-dry',3500,'2026-12-12 09:18:07','2026-12-12 09:18:07'),(17,5,'Curly ends',3000,'2026-12-12 09:18:07','2026-12-12 09:18:07'),(18,5,'Beads',1500,'2026-12-12 09:18:07','2026-12-12 09:18:07'),(19,5,'Gold cuffs',1000,'2026-12-12 09:18:07','2026-12-12 09:18:07'),(20,5,'Wash and blow-dry',3500,'2026-12-12 09:18:07','2026-12-12 09:18:07'),(21,6,'Curly ends',3000,'2026-12-12 09:18:07','2026-12-12 09:18:07'),(22,6,'Beads',1500,'2026-12-12 09:18:07','2026-12-12 09:18:07'),(23,6,'Gold cuffs',1000,'2026-12-12 09:18:07','2026-12-12 09:18:07'),(24,6,'Wash and blow-dry',3500,'2026-12-12 09:18:07','2026-12-12 09:18:07'),(25,7,'Curly ends',3000,'2026-12-12 09:18:07','2026-12-12 09:18:07'),(26,7,'Beads',1500,'2026-12-12 09:18:07','2026-12-12 09:18:07'),(27,7,'Gold cuffs',1000,'2026-12-12 09:18:07','2026-12-12 09:18:07'),(28,7,'Wash and blow-dry',3500,'2026-12-12 09:18:07','2026-12-12 09:18:07'),(29,8,'Curly ends',3000,'2026-12-12 09:18:07','2026-12-12 09:18:07'),(30,8,'Beads',1500,'2026-12-12 09:18:07','2026-12-12 09:18:07'),(31,8,'Gold cuffs',1000,'2026-12-12 09:18:07','2026-12-12 09:18:07'),(32,8,'Wash and blow-dry',3500,'2026-12-12 09:18:07','2026-12-12 09:18:07'),(33,9,'Curly ends',3000,'2026-12-12 09:18:07','2026-12-12 09:18:07'),(34,9,'Beads',1500,'2026-12-12 09:18:07','2026-12-12 09:18:07'),(35,9,'Gold cuffs',1000,'2026-12-12 09:18:07','2026-12-12 09:18:07'),(36,9,'Wash and blow-dry',3500,'2026-12-12 09:18:07','2026-12-12 09:18:07'),(37,10,'Curly ends',3000,'2026-12-12 09:18:07','2026-12-12 09:18:07'),(38,10,'Beads',1500,'2026-12-12 09:18:07','2026-12-12 09:18:07'),(39,10,'Gold cuffs',1000,'2026-12-12 09:18:07','2026-12-12 09:18:07'),(40,10,'Wash and blow-dry',3500,'2026-12-12 09:18:07','2026-12-12 09:18:07'),(41,11,'Wash and blow-dry',3500,'2026-12-12 09:18:07','2026-12-12 09:18:07'),(42,12,'Curly ends',3000,'2026-12-12 09:18:07','2026-12-12 09:18:07'),(43,12,'Beads',1500,'2026-12-12 09:18:07','2026-12-12 09:18:07'),(44,12,'Gold cuffs',1000,'2026-12-12 09:18:07','2026-12-12 09:18:07'),(45,12,'Wash and blow-dry',3500,'2026-12-12 09:18:07','2026-12-12 09:18:07'),(46,13,'Curly ends',3000,'2026-12-12 09:18:07','2026-12-12 09:18:07'),(47,13,'Beads',1500,'2026-12-12 09:18:07','2026-12-12 09:18:07'),(48,13,'Gold cuffs',1000,'2026-12-12 09:18:07','2026-12-12 09:18:07'),(49,13,'Wash and blow-dry',3500,'2026-12-12 09:18:07','2026-12-12 09:18:07'),(50,14,'Curly ends',3000,'2026-12-12 09:18:07','2026-12-12 09:18:07'),(51,14,'Beads',1500,'2026-12-12 09:18:07','2026-12-12 09:18:07'),(52,14,'Gold cuffs',1000,'2026-12-12 09:18:07','2026-12-12 09:18:07'),(53,14,'Wash and blow-dry',3500,'2026-12-12 09:18:07','2026-12-12 09:18:07'),(54,15,'Wash and blow-dry',3500,'2026-12-12 09:18:07','2026-12-12 09:18:07'),(55,16,'Curly ends',3000,'2026-12-12 09:18:07','2026-12-12 09:18:07'),(56,16,'Beads',1500,'2026-12-12 09:18:07','2026-12-12 09:18:07'),(57,16,'Gold cuffs',1000,'2026-12-12 09:18:07','2026-12-12 09:18:07'),(58,16,'Wash and blow-dry',3500,'2026-12-12 09:18:07','2026-12-12 09:18:07'),(59,17,'Curly ends',3000,'2026-12-12 09:18:07','2026-12-12 09:18:07'),(60,17,'Beads',1500,'2026-12-12 09:18:07','2026-12-12 09:18:07'),(61,17,'Gold cuffs',1000,'2026-12-12 09:18:07','2026-12-12 09:18:07'),(62,17,'Wash and blow-dry',3500,'2026-12-12 09:18:07','2026-12-12 09:18:07'),(63,18,'Curly ends',3000,'2026-12-12 09:18:07','2026-12-12 09:18:07'),(64,18,'Beads',1500,'2026-12-12 09:18:07','2026-12-12 09:18:07'),(65,18,'Gold cuffs',1000,'2026-12-12 09:18:07','2026-12-12 09:18:07'),(66,18,'Wash and blow-dry',3500,'2026-12-12 09:18:07','2026-12-12 09:18:07'),(67,19,'Curly ends',3000,'2026-12-12 09:18:07','2026-12-12 09:18:07'),(68,19,'Beads',1500,'2026-12-12 09:18:07','2026-12-12 09:18:07'),(69,19,'Gold cuffs',1000,'2026-12-12 09:18:07','2026-12-12 09:18:07'),(70,19,'Wash and blow-dry',3500,'2026-12-12 09:18:07','2026-12-12 09:18:07'),(71,20,'Curly ends',3000,'2026-12-12 09:18:07','2026-12-12 09:18:07'),(72,20,'Beads',1500,'2026-12-12 09:18:07','2026-12-12 09:18:07'),(73,20,'Gold cuffs',1000,'2026-12-12 09:18:07','2026-12-12 09:18:07'),(74,20,'Wash and blow-dry',3500,'2026-12-12 09:18:07','2026-12-12 09:18:07'),(75,21,'Wash and blow-dry',3500,'2026-12-12 09:18:07','2026-12-12 09:18:07'),(76,22,'Wash and blow-dry',3500,'2026-12-12 09:18:07','2026-12-12 09:18:07'),(77,24,'Curly ends',3000,'2026-12-12 09:18:07','2026-12-12 09:18:07'),(78,24,'Beads',1500,'2026-12-12 09:18:07','2026-12-12 09:18:07'),(79,24,'Gold cuffs',1000,'2026-12-12 09:18:07','2026-12-12 09:18:07'),(80,24,'Wash and blow-dry',3500,'2026-12-12 09:18:07','2026-12-12 09:18:07');
/*!40000 ALTER TABLE `service_addons` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `services`
--

DROP TABLE IF EXISTS `services`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `services` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `stylist_id` bigint(20) unsigned NOT NULL,
  `name` varchar(255) NOT NULL,
  `category` varchar(255) NOT NULL,
  `description` varchar(255) DEFAULT NULL,
  `price` int(10) unsigned NOT NULL,
  `duration_min` smallint(5) unsigned NOT NULL,
  `art_key` varchar(32) NOT NULL DEFAULT 'knotless',
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `sort` smallint(5) unsigned NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `services_stylist_id_is_active_index` (`stylist_id`,`is_active`),
  KEY `services_category_index` (`category`),
  CONSTRAINT `services_stylist_id_foreign` FOREIGN KEY (`stylist_id`) REFERENCES `stylists` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=25 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `services`
--

LOCK TABLES `services` WRITE;
/*!40000 ALTER TABLE `services` DISABLE KEYS */;
INSERT INTO `services` VALUES (1,1,'Knotless Braids','Braids','Feather-light braids that start flat at the root.',25000,360,'knotless',1,0,'2026-12-12 09:18:07','2026-12-12 09:18:07'),(2,1,'Boho Braids','Braids','Knotless braids with soft, curly boho ends.',30000,420,'boho',1,1,'2026-12-12 09:18:07','2026-12-12 09:18:07'),(3,1,'Box Braids','Braids','Classic square-parted protective braids.',22000,390,'box',1,2,'2026-12-12 09:18:07','2026-12-12 09:18:07'),(4,1,'Passion Twists','Twists & Locs','Wavy, lightweight twists with bohemian movement.',22000,330,'passion',1,3,'2026-12-12 09:18:07','2026-12-12 09:18:07'),(5,2,'Fulani Braids','Cornrows','Centre-part cornrows with side tails and gold beads.',17000,210,'fulani',1,0,'2026-12-12 09:18:07','2026-12-12 09:18:07'),(6,2,'Stitch Cornrows','Cornrows','Crisp, graphic stitched partings.',14500,180,'stitch',1,1,'2026-12-12 09:18:07','2026-12-12 09:18:07'),(7,2,'Feed-in Braids','Cornrows','Tapered cornrows with a seamless, natural flow.',13500,180,'feedin',1,2,'2026-12-12 09:18:07','2026-12-12 09:18:07'),(8,2,'Goddess Braids','Updos & Styled','Sculpted braids swept into a crown.',19000,300,'goddess',1,3,'2026-12-12 09:18:07','2026-12-12 09:18:07'),(9,3,'Passion Twists','Twists & Locs','Wavy, lightweight twists with bohemian movement.',22000,330,'passion',1,0,'2026-12-12 09:18:07','2026-12-12 09:18:07'),(10,3,'Faux Locs','Twists & Locs','Soft, natural-looking faux locs.',26000,360,'faux',1,1,'2026-12-12 09:18:07','2026-12-12 09:18:07'),(11,3,'Loc Retwist','Natural Hair','Tidy, healthy retwist for mature locs.',10000,150,'locs',1,2,'2026-12-12 09:18:07','2026-12-12 09:18:07'),(12,3,'Boho Braids','Braids','Knotless braids with soft, curly boho ends.',30000,420,'boho',1,3,'2026-12-12 09:18:07','2026-12-12 09:18:07'),(13,4,'Goddess Braids','Updos & Styled','Sculpted braids swept into a crown.',25000,300,'goddess',1,0,'2026-12-12 09:18:07','2026-12-12 09:18:07'),(14,4,'Bridal Updo','Updos & Styled','Elegant updo styled for your big day.',22500,180,'bridal',1,1,'2026-12-12 09:18:07','2026-12-12 09:18:07'),(15,4,'Silk Press','Natural Hair','Smooth, shiny, bouncy straight hair.',12000,150,'silk',1,2,'2026-12-12 09:18:07','2026-12-12 09:18:07'),(16,4,'Knotless Braids','Braids','Feather-light braids that start flat at the root.',31500,360,'knotless',1,3,'2026-12-12 09:18:07','2026-12-12 09:18:07'),(17,5,'Box Braids','Braids','Classic square-parted protective braids.',18500,390,'box',1,0,'2026-12-12 09:18:07','2026-12-12 09:18:07'),(18,5,'Feed-in Braids','Cornrows','Tapered cornrows with a seamless, natural flow.',12000,180,'feedin',1,1,'2026-12-12 09:18:07','2026-12-12 09:18:07'),(19,5,'Stitch Cornrows','Cornrows','Crisp, graphic stitched partings.',13000,180,'stitch',1,2,'2026-12-12 09:18:07','2026-12-12 09:18:07'),(20,5,'Fulani Braids','Cornrows','Centre-part cornrows with side tails and gold beads.',15500,210,'fulani',1,3,'2026-12-12 09:18:07','2026-12-12 09:18:07'),(21,6,'Loc Retwist','Natural Hair','Tidy, healthy retwist for mature locs.',9000,150,'locs',1,0,'2026-12-12 09:18:07','2026-12-12 09:18:07'),(22,6,'Silk Press','Natural Hair','Smooth, shiny, bouncy straight hair.',8500,150,'silk',1,1,'2026-12-12 09:18:07','2026-12-12 09:18:07'),(23,6,'Wash and Style','Natural Hair','Cleanse, condition and a defined style.',6500,120,'wash',1,2,'2026-12-12 09:18:07','2026-12-12 09:18:07'),(24,6,'Passion Twists','Twists & Locs','Wavy, lightweight twists with bohemian movement.',20000,330,'passion',1,3,'2026-12-12 09:18:07','2026-12-12 09:18:07');
/*!40000 ALTER TABLE `services` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `sessions`
--

DROP TABLE IF EXISTS `sessions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `sessions` (
  `id` varchar(255) NOT NULL,
  `user_id` bigint(20) unsigned DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` text DEFAULT NULL,
  `payload` longtext NOT NULL,
  `last_activity` int(11) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `sessions_user_id_index` (`user_id`),
  KEY `sessions_last_activity_index` (`last_activity`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `sessions`
--

LOCK TABLES `sessions` WRITE;
/*!40000 ALTER TABLE `sessions` DISABLE KEYS */;
/*!40000 ALTER TABLE `sessions` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `stylist_applications`
--

DROP TABLE IF EXISTS `stylist_applications`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `stylist_applications` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint(20) unsigned NOT NULL,
  `business_name` varchar(255) NOT NULL,
  `owner_name` varchar(255) NOT NULL,
  `email` varchar(255) NOT NULL,
  `phone` varchar(40) NOT NULL,
  `categories` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL CHECK (json_valid(`categories`)),
  `offers_studio` tinyint(1) NOT NULL DEFAULT 0,
  `offers_house_call` tinyint(1) NOT NULL DEFAULT 0,
  `area` varchar(255) NOT NULL,
  `bio` text DEFAULT NULL,
  `status` varchar(12) NOT NULL DEFAULT 'pending',
  `decision_note` varchar(255) DEFAULT NULL,
  `reviewed_by` bigint(20) unsigned DEFAULT NULL,
  `reviewed_at` timestamp NULL DEFAULT NULL,
  `stylist_id` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `stylist_applications_user_id_foreign` (`user_id`),
  KEY `stylist_applications_reviewed_by_foreign` (`reviewed_by`),
  KEY `stylist_applications_stylist_id_foreign` (`stylist_id`),
  KEY `stylist_applications_status_index` (`status`),
  CONSTRAINT `stylist_applications_reviewed_by_foreign` FOREIGN KEY (`reviewed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `stylist_applications_stylist_id_foreign` FOREIGN KEY (`stylist_id`) REFERENCES `stylists` (`id`) ON DELETE SET NULL,
  CONSTRAINT `stylist_applications_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `stylist_applications`
--

LOCK TABLES `stylist_applications` WRITE;
/*!40000 ALTER TABLE `stylist_applications` DISABLE KEYS */;
/*!40000 ALTER TABLE `stylist_applications` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `stylists`
--

DROP TABLE IF EXISTS `stylists`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `stylists` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint(20) unsigned NOT NULL,
  `slug` varchar(255) NOT NULL,
  `business_name` varchar(255) NOT NULL,
  `area` varchar(255) NOT NULL,
  `tagline` varchar(255) DEFAULT NULL,
  `bio` text DEFAULT NULL,
  `offers_studio` tinyint(1) NOT NULL DEFAULT 1,
  `offers_house_call` tinyint(1) NOT NULL DEFAULT 0,
  `travel_fee` int(10) unsigned NOT NULL DEFAULT 0,
  `coverage_areas` varchar(255) DEFAULT NULL,
  `commission_rate` decimal(5,2) NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `avatar_colour` varchar(7) NOT NULL DEFAULT '#F6D9C9',
  `cover_art` varchar(32) NOT NULL DEFAULT 'knotless',
  `rating_avg` decimal(2,1) DEFAULT NULL,
  `review_count` int(10) unsigned NOT NULL DEFAULT 0,
  `approved_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `stylists_user_id_unique` (`user_id`),
  UNIQUE KEY `stylists_slug_unique` (`slug`),
  KEY `stylists_is_active_index` (`is_active`),
  CONSTRAINT `stylists_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `stylists`
--

LOCK TABLES `stylists` WRITE;
/*!40000 ALTER TABLE `stylists` DISABLE KEYS */;
INSERT INTO `stylists` VALUES (1,10,'naa-adjeley-braids','Naa Adjeley Braids','Oxon Hill','Knotless and boho braids, made gentle.','Naa has braided for over a decade and is known for light, tension-free knotless braids. She works from her studio in Oxon Hill and travels to clients across Prince George\'s County.',1,1,2500,'Oxon Hill, National Harbor, Temple Hills, Fort Washington',15.00,1,'#F6D9C9','knotless',4.9,8,'2026-06-12 09:18:06','2026-12-12 09:18:06','2026-12-12 09:18:07'),(2,11,'esi-crown-studio','Esi Crown Studio','Temple Hills','Sharp cornrows, stitch work and Fulani styles.','Esi specialises in precise cornrows and heritage styles. Her Temple Hills studio is calm, spotless and built for long sittings.',1,0,0,NULL,15.00,1,'#E9D3B8','fulani',4.8,5,'2026-07-12 09:18:07','2026-12-12 09:18:07','2026-12-12 09:18:07'),(3,12,'kukua-twists-locs','Kukua Twists & Locs','Fort Washington','Twists and faux locs, brought to your door.','Kukua is a mobile stylist. She brings everything she needs to your home and sets up in under ten minutes.',0,1,3500,'Fort Washington, Oxon Hill, National Harbor, Temple Hills',15.00,1,'#D9DFC6','passion',4.7,6,'2026-08-12 09:18:07','2026-12-12 09:18:07','2026-12-12 09:18:07'),(4,13,'yaa-updo-atelier','Yaa Updo Atelier','National Harbor','Goddess braids, bridal updos and silk press.','Yaa styles brides and event guests across the DC area. Book her early in wedding season.',1,1,4500,'National Harbor, Oxon Hill, Alexandria, Washington, DC',15.00,1,'#F3E2D6','goddess',4.9,7,'2026-09-12 09:18:07','2026-12-12 09:18:07','2026-12-12 09:18:07'),(5,14,'abena-hair-bar','Abena Hair Bar','Washington, DC','Box braids and feed-ins at friendly prices.','Abena runs a busy studio in Southeast DC with fast, neat box braids and feed-ins.',1,0,0,NULL,15.00,1,'#F0DCCB','box',4.6,5,'2026-10-12 09:18:07','2026-12-12 09:18:07','2026-12-12 09:18:07'),(6,15,'efia-natural-roots','Efia Natural Roots','Alexandria','Locs, silk press and healthy natural hair.','Efia focuses on healthy natural hair, locs and gentle styling in Old Town Alexandria.',1,1,3000,'Alexandria, National Harbor',15.00,1,'#E6C9B8','locs',4.8,5,'2026-11-12 09:18:07','2026-12-12 09:18:07','2026-12-12 09:18:07');
/*!40000 ALTER TABLE `stylists` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `users`
--

DROP TABLE IF EXISTS `users`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `users` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL,
  `email` varchar(255) NOT NULL,
  `phone` varchar(32) DEFAULT NULL,
  `role` varchar(20) NOT NULL DEFAULT 'customer',
  `saved_address` varchar(255) DEFAULT NULL,
  `email_verified_at` timestamp NULL DEFAULT NULL,
  `password` varchar(255) NOT NULL,
  `remember_token` varchar(100) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `users_email_unique` (`email`),
  KEY `users_role_index` (`role`)
) ENGINE=InnoDB AUTO_INCREMENT=16 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `users`
--

LOCK TABLES `users` WRITE;
/*!40000 ALTER TABLE `users` DISABLE KEYS */;
INSERT INTO `users` VALUES (1,'Visions Admin','admin@visions.test','(301) 555-0101','admin',NULL,'2026-12-12 09:18:06','$2y$12$TryAtYUMW9CLapeFWTAv.e/CID/BWWD1.cOBKrsEmiHRWHY17btc2',NULL,'2026-12-12 09:18:06','2026-12-12 09:18:06'),(2,'Ama Mensah','ama@visions.test','(301) 555-0102','customer',NULL,'2026-12-12 09:18:06','$2y$12$BAtBV3iTuHpT6jWb5zniyu3Ig.hwzQoyF1UL2KlRm7x5CTpBegGMq',NULL,'2026-12-12 09:18:06','2026-12-12 09:18:06'),(3,'Selina Tetteh','selina@visions.test','(301) 555-0121','customer',NULL,'2026-12-12 09:18:06','$2y$12$BAtBV3iTuHpT6jWb5zniyu3Ig.hwzQoyF1UL2KlRm7x5CTpBegGMq',NULL,'2026-12-12 09:18:06','2026-12-12 09:18:06'),(4,'Mavis Appiah','mavis@visions.test','(240) 555-0122','customer',NULL,'2026-12-12 09:18:06','$2y$12$BAtBV3iTuHpT6jWb5zniyu3Ig.hwzQoyF1UL2KlRm7x5CTpBegGMq',NULL,'2026-12-12 09:18:06','2026-12-12 09:18:06'),(5,'Akosua Darko','akosua@visions.test','(301) 555-0123','customer',NULL,'2026-12-12 09:18:06','$2y$12$BAtBV3iTuHpT6jWb5zniyu3Ig.hwzQoyF1UL2KlRm7x5CTpBegGMq',NULL,'2026-12-12 09:18:06','2026-12-12 09:18:06'),(6,'Adwoa Nyarko','adwoa@visions.test','(202) 555-0124','customer',NULL,'2026-12-12 09:18:06','$2y$12$BAtBV3iTuHpT6jWb5zniyu3Ig.hwzQoyF1UL2KlRm7x5CTpBegGMq',NULL,'2026-12-12 09:18:06','2026-12-12 09:18:06'),(7,'Dzifa Agbeko','dzifa@visions.test','(301) 555-0125','customer',NULL,'2026-12-12 09:18:06','$2y$12$BAtBV3iTuHpT6jWb5zniyu3Ig.hwzQoyF1UL2KlRm7x5CTpBegGMq',NULL,'2026-12-12 09:18:06','2026-12-12 09:18:06'),(8,'Nana Ama Ofori','nanaama@visions.test','(240) 555-0126','customer',NULL,'2026-12-12 09:18:06','$2y$12$BAtBV3iTuHpT6jWb5zniyu3Ig.hwzQoyF1UL2KlRm7x5CTpBegGMq',NULL,'2026-12-12 09:18:06','2026-12-12 09:18:06'),(9,'Efua Bonsu','efua@visions.test','(703) 555-0127','customer',NULL,'2026-12-12 09:18:06','$2y$12$BAtBV3iTuHpT6jWb5zniyu3Ig.hwzQoyF1UL2KlRm7x5CTpBegGMq',NULL,'2026-12-12 09:18:06','2026-12-12 09:18:06'),(10,'Naa Adjeley','naa@visions.test','(301) 555-0111','stylist',NULL,'2026-12-12 09:18:06','$2y$12$BAtBV3iTuHpT6jWb5zniyu3Ig.hwzQoyF1UL2KlRm7x5CTpBegGMq',NULL,'2026-12-12 09:18:06','2026-12-12 09:18:06'),(11,'Esi Quaye','esi@visions.test','(301) 555-0112','stylist',NULL,'2026-12-12 09:18:06','$2y$12$BAtBV3iTuHpT6jWb5zniyu3Ig.hwzQoyF1UL2KlRm7x5CTpBegGMq',NULL,'2026-12-12 09:18:06','2026-12-12 09:18:06'),(12,'Kukua Danso','kukua@visions.test','(240) 555-0113','stylist',NULL,'2026-12-12 09:18:06','$2y$12$BAtBV3iTuHpT6jWb5zniyu3Ig.hwzQoyF1UL2KlRm7x5CTpBegGMq',NULL,'2026-12-12 09:18:06','2026-12-12 09:18:06'),(13,'Yaa Boateng','yaa@visions.test','(301) 555-0114','stylist',NULL,'2026-12-12 09:18:06','$2y$12$BAtBV3iTuHpT6jWb5zniyu3Ig.hwzQoyF1UL2KlRm7x5CTpBegGMq',NULL,'2026-12-12 09:18:06','2026-12-12 09:18:06'),(14,'Abena Owusu','abena@visions.test','(202) 555-0115','stylist',NULL,'2026-12-12 09:18:06','$2y$12$BAtBV3iTuHpT6jWb5zniyu3Ig.hwzQoyF1UL2KlRm7x5CTpBegGMq',NULL,'2026-12-12 09:18:06','2026-12-12 09:18:06'),(15,'Efia Asante','efia@visions.test','(703) 555-0116','stylist',NULL,'2026-12-12 09:18:06','$2y$12$BAtBV3iTuHpT6jWb5zniyu3Ig.hwzQoyF1UL2KlRm7x5CTpBegGMq',NULL,'2026-12-12 09:18:06','2026-12-12 09:18:06');
/*!40000 ALTER TABLE `users` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `weekly_hours`
--

DROP TABLE IF EXISTS `weekly_hours`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `weekly_hours` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `stylist_id` bigint(20) unsigned NOT NULL,
  `weekday` tinyint(3) unsigned NOT NULL,
  `start_time` time NOT NULL,
  `end_time` time NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `weekly_hours_stylist_id_weekday_unique` (`stylist_id`,`weekday`),
  CONSTRAINT `weekly_hours_stylist_id_foreign` FOREIGN KEY (`stylist_id`) REFERENCES `stylists` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=33 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `weekly_hours`
--

LOCK TABLES `weekly_hours` WRITE;
/*!40000 ALTER TABLE `weekly_hours` DISABLE KEYS */;
INSERT INTO `weekly_hours` VALUES (1,1,2,'09:00:00','18:00:00','2026-12-12 09:18:07','2026-12-12 09:18:07'),(2,1,3,'09:00:00','18:00:00','2026-12-12 09:18:07','2026-12-12 09:18:07'),(3,1,4,'09:00:00','18:00:00','2026-12-12 09:18:07','2026-12-12 09:18:07'),(4,1,5,'09:00:00','18:00:00','2026-12-12 09:18:07','2026-12-12 09:18:07'),(5,1,6,'09:00:00','18:00:00','2026-12-12 09:18:07','2026-12-12 09:18:07'),(6,2,1,'08:00:00','17:00:00','2026-12-12 09:18:07','2026-12-12 09:18:07'),(7,2,2,'08:00:00','17:00:00','2026-12-12 09:18:07','2026-12-12 09:18:07'),(8,2,3,'08:00:00','17:00:00','2026-12-12 09:18:07','2026-12-12 09:18:07'),(9,2,4,'08:00:00','17:00:00','2026-12-12 09:18:07','2026-12-12 09:18:07'),(10,2,5,'08:00:00','17:00:00','2026-12-12 09:18:07','2026-12-12 09:18:07'),(11,2,6,'08:00:00','17:00:00','2026-12-12 09:18:07','2026-12-12 09:18:07'),(12,3,0,'09:00:00','18:00:00','2026-12-12 09:18:07','2026-12-12 09:18:07'),(13,3,2,'09:00:00','18:00:00','2026-12-12 09:18:07','2026-12-12 09:18:07'),(14,3,3,'09:00:00','18:00:00','2026-12-12 09:18:07','2026-12-12 09:18:07'),(15,3,4,'09:00:00','18:00:00','2026-12-12 09:18:07','2026-12-12 09:18:07'),(16,3,5,'09:00:00','18:00:00','2026-12-12 09:18:07','2026-12-12 09:18:07'),(17,3,6,'09:00:00','18:00:00','2026-12-12 09:18:07','2026-12-12 09:18:07'),(18,4,3,'10:00:00','19:00:00','2026-12-12 09:18:07','2026-12-12 09:18:07'),(19,4,4,'10:00:00','19:00:00','2026-12-12 09:18:07','2026-12-12 09:18:07'),(20,4,5,'10:00:00','19:00:00','2026-12-12 09:18:07','2026-12-12 09:18:07'),(21,4,6,'10:00:00','19:00:00','2026-12-12 09:18:07','2026-12-12 09:18:07'),(22,5,1,'08:00:00','18:00:00','2026-12-12 09:18:07','2026-12-12 09:18:07'),(23,5,2,'08:00:00','18:00:00','2026-12-12 09:18:07','2026-12-12 09:18:07'),(24,5,3,'08:00:00','18:00:00','2026-12-12 09:18:07','2026-12-12 09:18:07'),(25,5,4,'08:00:00','18:00:00','2026-12-12 09:18:07','2026-12-12 09:18:07'),(26,5,5,'08:00:00','18:00:00','2026-12-12 09:18:07','2026-12-12 09:18:07'),(27,5,6,'08:00:00','18:00:00','2026-12-12 09:18:07','2026-12-12 09:18:07'),(28,6,1,'09:00:00','17:00:00','2026-12-12 09:18:07','2026-12-12 09:18:07'),(29,6,2,'09:00:00','17:00:00','2026-12-12 09:18:07','2026-12-12 09:18:07'),(30,6,3,'09:00:00','17:00:00','2026-12-12 09:18:07','2026-12-12 09:18:07'),(31,6,4,'09:00:00','17:00:00','2026-12-12 09:18:07','2026-12-12 09:18:07'),(32,6,5,'09:00:00','17:00:00','2026-12-12 09:18:07','2026-12-12 09:18:07');
/*!40000 ALTER TABLE `weekly_hours` ENABLE KEYS */;
UNLOCK TABLES;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

-- Dump completed
