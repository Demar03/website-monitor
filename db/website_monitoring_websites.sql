-- MySQL dump 10.13  Distrib 8.0.41, for Win64 (x86_64)
--
-- Host: localhost    Database: website_monitoring
-- ------------------------------------------------------
-- Server version	9.2.0

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!50503 SET NAMES utf8 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0 */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;

--
-- Table structure for table `websites`
--

DROP TABLE IF EXISTS `websites`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `websites` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `client_id` bigint unsigned NOT NULL,
  `url` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `last_checked_at` timestamp NULL DEFAULT NULL,
  `status` enum('up','down','unknown') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'unknown',
  `last_error_message` text COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `websites_client_id_is_active_index` (`client_id`,`is_active`),
  CONSTRAINT `websites_client_id_foreign` FOREIGN KEY (`client_id`) REFERENCES `clients` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=11 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `websites`
--

LOCK TABLES `websites` WRITE;
/*!40000 ALTER TABLE `websites` DISABLE KEYS */;
INSERT INTO `websites` VALUES (1,1,'google.com','Google',1,'2025-09-23 00:45:02','up',NULL,'2025-09-22 22:51:57','2025-09-23 00:45:14'),(2,1,'github.com','GitHub',1,'2025-09-23 00:45:05','up',NULL,'2025-09-22 22:51:57','2025-09-23 00:45:14'),(3,2,'stackoverflow.com','Stack Overflow',1,'2025-09-23 00:45:08','up',NULL,'2025-09-22 22:51:57','2025-09-23 00:45:14'),(4,2,'laravel.com','Laravel',1,'2025-09-23 00:45:10','up',NULL,'2025-09-22 22:51:57','2025-09-23 00:45:14'),(5,2,'vuejs.org','Vue.js',1,'2025-09-23 00:45:12','up',NULL,'2025-09-22 22:51:57','2025-09-23 00:45:15'),(6,3,'nonexistentsite12345.com','Non-existent Site (for testing down status)',1,'2025-09-23 00:45:12','down','cURL: DNS resolution failed: nonexistentsite12345.com for https://nonexistentsite12345.com','2025-09-22 22:51:57','2025-09-23 00:45:15'),(7,3,'httpstat.us/500','HTTP 500 Test',1,'2025-09-23 00:45:14','down','cURL: Empty reply from server for https://httpstat.us/500','2025-09-22 22:51:57','2025-09-23 00:45:15'),(8,4,'https://invalidwebsite123456789.com',NULL,1,'2025-09-23 00:45:14','down','cURL: DNS resolution failed: invalidwebsite123456789.com for https://invalidwebsite123456789.com','2025-09-22 23:20:56','2025-09-23 00:45:15'),(9,4,'https://nonexistentsite987654321.xyz',NULL,1,'2025-09-23 00:45:14','down','cURL: DNS resolution failed: nonexistentsite987654321.xyz for https://nonexistentsite987654321.xyz','2025-09-22 23:20:56','2025-09-23 00:45:15'),(10,4,'https://definitelynotworkingsite123456.com',NULL,1,'2025-09-23 00:45:14','down','cURL: DNS resolution failed: definitelynotworkingsite123456.com for https://definitelynotworkingsite123456.com','2025-09-22 23:36:23','2025-09-23 00:45:15');
/*!40000 ALTER TABLE `websites` ENABLE KEYS */;
UNLOCK TABLES;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

-- Dump completed on 2025-09-23 16:45:19
