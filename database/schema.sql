-- MariaDB dump 10.19  Distrib 10.4.32-MariaDB, for Win64 (AMD64)
--
-- Host: localhost    Database: kendathomes_db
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
-- Table structure for table `applications`
--

DROP TABLE IF EXISTS `applications`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `applications` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `job_id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `email` varchar(150) NOT NULL,
  `phone` varchar(30) NOT NULL,
  `cover_letter` text DEFAULT NULL,
  `resume_path` varchar(255) NOT NULL,
  `submitted_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `fk_application_job` (`job_id`),
  CONSTRAINT `fk_application_job` FOREIGN KEY (`job_id`) REFERENCES `careers` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `applications`
--

LOCK TABLES `applications` WRITE;
/*!40000 ALTER TABLE `applications` DISABLE KEYS */;
/*!40000 ALTER TABLE `applications` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `audit_logs`
--

DROP TABLE IF EXISTS `audit_logs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `audit_logs` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `username` varchar(100) NOT NULL,
  `action` varchar(255) NOT NULL,
  `ip_address` varchar(45) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `audit_logs`
--

LOCK TABLES `audit_logs` WRITE;
/*!40000 ALTER TABLE `audit_logs` DISABLE KEYS */;
INSERT INTO `audit_logs` VALUES (1,'admin@kendathomes.com','System Login Authenticated','127.0.0.1','2026-08-31 11:25:50'),(2,'admin@kendathomes.com','Database Schema migration executed','127.0.0.1','2026-08-31 11:25:50');
/*!40000 ALTER TABLE `audit_logs` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `careers`
--

DROP TABLE IF EXISTS `careers`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `careers` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `title` varchar(255) NOT NULL,
  `department` enum('Agriculture','Estate & Property Management','Environmental Consulting','Development Consulting','Administration') NOT NULL,
  `location` varchar(100) NOT NULL,
  `description` text NOT NULL,
  `requirements` text NOT NULL,
  `status` enum('open','closed') DEFAULT 'open',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_status` (`status`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `careers`
--

LOCK TABLES `careers` WRITE;
/*!40000 ALTER TABLE `careers` DISABLE KEYS */;
INSERT INTO `careers` VALUES (1,'Senior Property Valuer','Estate & Property Management','Jimeta-Yola Office','We are seeking an RICS or NIESV-accredited valuer to coordinate property assessments and portfolio audits throughout Adamawa.','ÔÇó Minimum of 5 years in property valuation.\nÔÇó Certified NIESV/RICS registration.','open','2026-08-31 11:25:50'),(2,'Lead Agronomy Consultant','Agriculture','Jimeta & Field Locations','Lead field agronomy consults, soil quality audits, irrigation planning, and crop forecasting.','ÔÇó B.Sc. or M.Sc. in Agronomy.\nÔÇó Hands-on experience with mechanized grain setups.','open','2026-08-31 11:25:50');
/*!40000 ALTER TABLE `careers` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `contacts`
--

DROP TABLE IF EXISTS `contacts`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `contacts` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(100) NOT NULL,
  `email` varchar(150) NOT NULL,
  `phone` varchar(30) DEFAULT NULL,
  `subject` varchar(200) NOT NULL,
  `message` text NOT NULL,
  `booking_date` date DEFAULT NULL,
  `booking_time` time DEFAULT NULL,
  `status` enum('unread','read') DEFAULT 'unread',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `contacts`
--

LOCK TABLES `contacts` WRITE;
/*!40000 ALTER TABLE `contacts` DISABLE KEYS */;
/*!40000 ALTER TABLE `contacts` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `news`
--

DROP TABLE IF EXISTS `news`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `news` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `title` varchar(255) NOT NULL,
  `summary` text NOT NULL,
  `content` longtext NOT NULL,
  `author` varchar(100) NOT NULL,
  `category` enum('Agriculture','Real Estate','Environment','Investment','Events') DEFAULT 'Real Estate',
  `image_url` varchar(255) DEFAULT NULL,
  `published_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `status` enum('draft','published') DEFAULT 'draft',
  PRIMARY KEY (`id`),
  KEY `idx_status` (`status`),
  KEY `idx_category` (`category`),
  KEY `idx_published_at` (`published_at`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `news`
--

LOCK TABLES `news` WRITE;
/*!40000 ALTER TABLE `news` DISABLE KEYS */;
INSERT INTO `news` VALUES (1,'Agricultural Assets and Credit Readiness in Nigeria','Exploring how crop forecasting, soil auditing, and mechanized asset valuation enable local farmers to access bank credit loans.','Agricultural enterprise scale-up remains a critical pillar for food security across Sub-Saharan Africa. However, securing formal credit from commercial lenders historically poses significant challenges for local farmers.\n\nAt KendatHomes, our Agronomy and Agribusiness Valuation teams have engineered a comprehensive advisory system to bridge this structural gap. By mapping soil capabilities, designing detailed crop cycle budgets, and certifying farm machinery asset valuations, we construct audit-ready corporate dossiers that satisfy formal bank risk profiles.\n\nThis publication examines the core guidelines of crop risk mitigation, mechanized asset cataloging, and soil sustainability audits needed to secure expansion credit from financial institutions.','Dr. Ken Davies','Agriculture','https://images.unsplash.com/photo-1593113598332-cd288d649433?auto=format&fit=crop&w=800&q=80','2026-08-31 11:25:50','published'),(2,'The Future of Real Estate Valuation Post-2026','Analyzing how sustainability audits, solar integrations, and green structural indices impact property asset values.','The real estate landscapes of emerging markets are undergoing major structural transformations. Modern property assets are no longer valued solely on square footage or geographical positioning.\n\nToday, institutional buyers and certified valuation systems evaluate properties based on energy resilience, green gridding capabilities, environmental mitigation scores, and smart utility efficiencies.\n\nThis article outlines the emerging benchmarks of eco-audits, detailing how building materials and sustainable installations impact real estate valuations.','Arc. Aminu Yola','Real Estate','https://images.unsplash.com/photo-1486406146926-c627a92ad1ab?auto=format&fit=crop&w=800&q=80','2026-08-31 11:25:50','published');
/*!40000 ALTER TABLE `news` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `payments`
--

DROP TABLE IF EXISTS `payments`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `payments` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `tenant_name` varchar(100) NOT NULL,
  `amount` decimal(15,2) NOT NULL,
  `gateway` enum('Paystack','Flutterwave','Bank Transfer','USSD') NOT NULL,
  `status` enum('paid','pending','failed') DEFAULT 'pending',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_status` (`status`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `payments`
--

LOCK TABLES `payments` WRITE;
/*!40000 ALTER TABLE `payments` DISABLE KEYS */;
INSERT INTO `payments` VALUES (1,'Premium Client Account',18000000.00,'Paystack','paid','2026-08-31 11:25:50'),(2,'Alhaji Ibrahim Musa',4500000.00,'Bank Transfer','paid','2026-08-31 11:25:50');
/*!40000 ALTER TABLE `payments` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `projects`
--

DROP TABLE IF EXISTS `projects`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `projects` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `title` varchar(255) NOT NULL,
  `description` text NOT NULL,
  `division` enum('agriculture','estate','environmental','development') NOT NULL,
  `location` varchar(255) NOT NULL,
  `completion_date` date DEFAULT NULL,
  `status` enum('completed','ongoing') DEFAULT 'completed',
  `image_url` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_division` (`division`),
  KEY `idx_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `projects`
--

LOCK TABLES `projects` WRITE;
/*!40000 ALTER TABLE `projects` DISABLE KEYS */;
/*!40000 ALTER TABLE `projects` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `properties`
--

DROP TABLE IF EXISTS `properties`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `properties` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `title` varchar(255) NOT NULL,
  `description` text NOT NULL,
  `price` decimal(15,2) NOT NULL,
  `location` varchar(255) NOT NULL,
  `beds` int(11) DEFAULT 0,
  `baths` int(11) DEFAULT 0,
  `area_sqft` int(11) DEFAULT 0,
  `land_size_sqft` int(11) DEFAULT 0,
  `type` enum('sale','rent','lease') NOT NULL,
  `category` enum('residential','commercial','industrial','land') NOT NULL,
  `status` enum('active','sold','rented') DEFAULT 'active',
  `image_url` varchar(255) DEFAULT NULL,
  `video_url` varchar(255) DEFAULT NULL,
  `agent_name` varchar(100) DEFAULT 'Kendat Advisory Team',
  `gallery_urls` text DEFAULT NULL,
  `is_short_let` tinyint(1) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_status` (`status`),
  KEY `idx_location` (`location`),
  KEY `idx_price` (`price`),
  KEY `idx_type` (`type`),
  KEY `idx_short_let` (`is_short_let`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `properties`
--

LOCK TABLES `properties` WRITE;
/*!40000 ALTER TABLE `properties` DISABLE KEYS */;
INSERT INTO `properties` VALUES (1,NULL,'Rolls-Royce Residences & Sky Villas','An architectural masterpiece of sheer opulence inspired by Rolls-Royce engineering. Features private helipad access, automated climate control, temperature-controlled infinity swimming pool, 6-car glass-enclosed showroom garage, and multi-layered biometric security.',450000000.00,'Maitama Extension, Abuja, Nigeria',9.07650000,7.39860000,6,7,7500,15000,'sale','residential','active','active','https://images.unsplash.com/photo-1600585154340-be6161a56a0c?auto=format&fit=crop&w=800&q=80','https://www.w3schools.com/html/mov_bbb.mp4','Arc. Aminu Yola','https://images.unsplash.com/photo-1600607687939-ce8a6c25118c?auto=format&fit=crop&w=800&q=80,https://images.unsplash.com/photo-1600566753376-12c8ab7fb75b?auto=format&fit=crop&w=800&q=80',0,'2026-08-31 11:25:50'),(2,NULL,'Maybach Executive Corporate Towers','Ultra-modern Grade-A luxury office complex honoring Maybach precision. Complete with centralized climate automation, executive penthouse suites, massive subterranean parking, dedicated optical fiber connectivity, and dual generator backup arrays.',12500000.00,'Victoria Island Commercial Hub, Lagos, Nigeria',6.42810000,3.42190000,0,6,14000,28000,'rent','commercial','active','active','https://images.unsplash.com/photo-1486406146926-c627a92ad1ab?auto=format&fit=crop&w=800&q=80','https://www.w3schools.com/html/mov_bbb.mp4','Dr. Ken Davies','https://images.unsplash.com/photo-1497366216548-37526070297c?auto=format&fit=crop&w=800&q=80',0,'2026-08-31 11:25:50'),(3,NULL,'Lamborghini Apex Agribusiness Hectares','Vast agricultural acreage with rich fertile loam assessed by our Agronomy division. Optimal terrain for high-yield mechanized farming routines. Complete boundary surveys and state C of O.',25000000.00,'Kofare Agric Zone, Yola, Nigeria',9.25500000,12.43000000,0,0,435600,871200,'lease','land','active','active','https://images.unsplash.com/photo-1500937386664-56d1dfef3854?auto=format&fit=crop&w=800&q=80',NULL,'Dr. Ken Davies',NULL,0,'2026-08-31 11:25:50'),(4,NULL,'Bugatti Horizon Sky Villa & Suites','Exclusive ultra-speed luxury penthouse suites offering breathtaking skyline views, Italian leather furnishings, private concierge, and rooftop heated infinity spa.',150000.00,'Asokoro Heights, Abuja, Nigeria',9.04000000,7.52000000,3,3,2200,4400,'rent','residential','active','active','https://images.unsplash.com/photo-1545324418-cc1a3fa10c00?auto=format&fit=crop&w=800&q=80','https://www.w3schools.com/html/mov_bbb.mp4','Arc. Aminu Yola','https://images.unsplash.com/photo-1502672260266-1c1ef2d93688?auto=format&fit=crop&w=800&q=80',1,'2026-08-31 11:25:50');
/*!40000 ALTER TABLE `properties` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `users`
--

DROP TABLE IF EXISTS `users`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `users` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(100) NOT NULL,
  `email` varchar(150) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `role` enum('super_admin','admin','landlord','tenant','staff','client') NOT NULL DEFAULT 'client',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `email` (`email`)
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `users`
--

LOCK TABLES `users` WRITE;
/*!40000 ALTER TABLE `users` DISABLE KEYS */;
INSERT INTO `users` VALUES (1,'System Administrator','admin@kendathomes.com','$2y$10$tkwIYufv6KM7tBCEkqlW1OzvDJptz9GBzzKj/vVYX2YYOHlUiQAUq','admin','2026-08-31 11:25:50'),(2,'Corporate Staff Member','staff@kendathomes.com','$2y$10$w2MO7LB48m9p7pIYqyqLgOGCQkabg3FVpIXVcNlhmgIxaI0af4.0u','staff','2026-08-31 11:25:50'),(3,'Premium Client Account','client@kendathomes.com','$2y$10$7xxYk1YI3y7TQsFR2fHgDO3A7cck64xlOGuPt6fR98/aOtdZzdafm','client','2026-08-31 11:25:50'),(4,'Kendat Super Admin','superadmin@kendathomes.com','$2y$10$AA6ZYqNLRUE.wpeJvf6v8.J1elVyUqh67L6j8Whh7pgGUKDDVx4V2','super_admin','2026-09-01 09:20:24'),(5,'Alhaji Ahmadu Landlord','landlord@kendathomes.com','$2y$10$1L0xNe9tXQj6K5.UcKJeZODcaWogySoHinrIx5ik42WjdVwD5C9EK','landlord','2026-09-01 09:20:25'),(6,'Emmanuel Okonkwo (Tenant)','tenant@kendathomes.com','$2y$10$4qEvVFv.H3N9YmVzezsDo.XgMcXeGDBH3NwSf8TaWAvkSWeYIIKE6','tenant','2026-09-01 09:20:25');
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

-- Dump completed on 2026-09-01 11:55:49
