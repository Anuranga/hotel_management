-- MariaDB dump 10.19  Distrib 10.4.32-MariaDB, for Win64 (AMD64)
--
-- Host: localhost    Database: hotel_management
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
-- Table structure for table `audit_logs`
--

DROP TABLE IF EXISTS `audit_logs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `audit_logs` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint(20) unsigned DEFAULT NULL,
  `event_type` varchar(255) NOT NULL COMMENT 'discount_override, item_cancellation, price_update',
  `auditable_type` varchar(255) NOT NULL,
  `auditable_id` bigint(20) unsigned NOT NULL,
  `old_values` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`old_values`)),
  `new_values` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`new_values`)),
  `ip_address` varchar(45) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `audit_logs_user_id_foreign` (`user_id`),
  KEY `audit_logs_auditable_type_auditable_id_index` (`auditable_type`,`auditable_id`),
  KEY `audit_logs_event_type_index` (`event_type`),
  CONSTRAINT `audit_logs_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `audit_logs`
--

LOCK TABLES `audit_logs` WRITE;
/*!40000 ALTER TABLE `audit_logs` DISABLE KEYS */;
/*!40000 ALTER TABLE `audit_logs` ENABLE KEYS */;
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
-- Table structure for table `categories`
--

DROP TABLE IF EXISTS `categories`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `categories` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `shop_id` bigint(20) unsigned DEFAULT NULL,
  `name` varchar(255) NOT NULL,
  `slug` varchar(255) NOT NULL,
  `station` enum('kitchen','bar') NOT NULL DEFAULT 'kitchen',
  `display_order` int(11) NOT NULL DEFAULT 0,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `categories_shop_slug_unique` (`shop_id`,`slug`),
  CONSTRAINT `categories_shop_id_foreign` FOREIGN KEY (`shop_id`) REFERENCES `shops` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `categories`
--

LOCK TABLES `categories` WRITE;
/*!40000 ALTER TABLE `categories` DISABLE KEYS */;
INSERT INTO `categories` VALUES (1,1,'Starters','starters','kitchen',1,1,'2026-11-29 03:39:08','2026-11-29 03:39:08'),(2,1,'Mains','mains','kitchen',2,1,'2026-11-29 03:39:08','2026-11-29 03:39:08'),(3,1,'Desserts','desserts','bar',3,1,'2026-11-29 03:39:08','2026-11-29 03:39:08'),(4,1,'Beverages','beverages','bar',4,1,'2026-11-29 03:39:08','2026-11-29 03:39:08'),(5,2,'Rice & Mixed Rice Specials','rice-and-mix-rice','kitchen',1,1,'2026-11-29 03:39:10','2026-11-29 03:39:10'),(6,2,'Fresh Juices & Cool Drinks','fresh-juices-drinks','bar',2,1,'2026-11-29 03:39:10','2026-11-29 03:39:10');
/*!40000 ALTER TABLE `categories` ENABLE KEYS */;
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
-- Table structure for table `inventory_logs`
--

DROP TABLE IF EXISTS `inventory_logs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `inventory_logs` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `menu_item_id` bigint(20) unsigned NOT NULL,
  `order_id` bigint(20) unsigned DEFAULT NULL,
  `quantity_change` int(11) NOT NULL,
  `reason` varchar(255) NOT NULL COMMENT 'sale, spoilage, restock',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `inventory_logs_menu_item_id_foreign` (`menu_item_id`),
  KEY `inventory_logs_order_id_foreign` (`order_id`),
  CONSTRAINT `inventory_logs_menu_item_id_foreign` FOREIGN KEY (`menu_item_id`) REFERENCES `menu_items` (`id`) ON DELETE CASCADE,
  CONSTRAINT `inventory_logs_order_id_foreign` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `inventory_logs`
--

LOCK TABLES `inventory_logs` WRITE;
/*!40000 ALTER TABLE `inventory_logs` DISABLE KEYS */;
/*!40000 ALTER TABLE `inventory_logs` ENABLE KEYS */;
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
-- Table structure for table `menu_items`
--

DROP TABLE IF EXISTS `menu_items`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `menu_items` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `shop_id` bigint(20) unsigned DEFAULT NULL,
  `category_id` bigint(20) unsigned NOT NULL,
  `name` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `price` decimal(10,2) NOT NULL,
  `discount_percentage` decimal(5,2) NOT NULL DEFAULT 0.00,
  `cost_price` decimal(10,2) NOT NULL DEFAULT 0.00,
  `is_available` tinyint(1) NOT NULL DEFAULT 1,
  `is_vat_exempt` tinyint(1) NOT NULL DEFAULT 0,
  `current_stock` int(11) NOT NULL DEFAULT -1 COMMENT '-1 = unlimited stock',
  `image_path` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `menu_items_category_id_foreign` (`category_id`),
  KEY `menu_items_shop_id_foreign` (`shop_id`),
  CONSTRAINT `menu_items_category_id_foreign` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`),
  CONSTRAINT `menu_items_shop_id_foreign` FOREIGN KEY (`shop_id`) REFERENCES `shops` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=16 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `menu_items`
--

LOCK TABLES `menu_items` WRITE;
/*!40000 ALTER TABLE `menu_items` DISABLE KEYS */;
INSERT INTO `menu_items` VALUES (1,1,1,'Negombo Crispy Calamari Rings','Golden fried lagoon calamari tossed with curry leaves, crushed black pepper, and lime aioli.',1850.00,0.00,680.00,1,0,40,NULL,'2026-11-29 03:39:08','2026-11-29 03:39:08'),(2,1,1,'Roasted Pumpkin & Coconut Veloute','Silky heirloom pumpkin soup infused with toasted cumin and Ceylon cinnamon croutons.',1250.00,0.00,390.00,1,0,-1,NULL,'2026-11-29 03:39:08','2026-11-29 03:39:08'),(3,1,1,'Mutton Rolls with Kochchi Dip (3 Pcs)','Traditional spiced slow-cooked mutton and potato croquettes crumb-fried to perfection.',1450.00,0.00,520.00,1,0,25,NULL,'2026-11-29 03:39:08','2026-11-29 03:39:08'),(4,1,2,'Jaffna Lagoon Crab Curry & Roast Paan','Signature mud crab simmered in roasted northern spices, drumstick leaves, and thick coconut milk.',4600.00,0.00,1950.00,1,0,15,NULL,'2026-11-29 03:39:08','2026-11-29 03:39:08'),(5,1,2,'Odara Signature Lamprais','Dutch-Burgher banana-leaf baked samba rice with mixed meat curry, seeni sambol, frikkadels, and ash plantain.',2950.00,0.00,1100.00,1,0,30,NULL,'2026-11-29 03:39:08','2026-11-29 03:39:08'),(6,1,2,'Chargrilled Mahi-Mahi Fillet','Southern coast mahi-mahi with garlic herb butter, whipped potato mash, and grilled asparagus.',3400.00,0.00,1320.00,1,0,20,NULL,'2026-11-29 03:39:08','2026-11-29 03:39:08'),(7,1,3,'Kithul Jaggery Watalappan','Steamed spiced coconut custard sweetened with pure kithul jaggery and roasted cashews.',1150.00,0.00,340.00,1,0,35,NULL,'2026-11-29 03:39:08','2026-11-29 03:39:08'),(8,1,3,'Warm Dark Chocolate Lava Cake','70% single-origin chocolate fondant served with Madagascar vanilla bean gelato.',1550.00,0.00,490.00,1,0,20,NULL,'2026-11-29 03:39:08','2026-11-29 03:39:08'),(9,1,4,'Chilled King Coconut (Thambili)','Freshly harvested golden Sri Lankan king coconut served chilled (VAT Exempt natural produce).',650.00,0.00,180.00,1,1,-1,NULL,'2026-11-29 03:39:08','2026-11-29 03:39:08'),(10,1,4,'Ceylon Artisanal Iced Peach Tea','Nuwara Eliya high-grown broken orange pekoe brewed cold with white peach and mint.',890.00,0.00,210.00,1,0,-1,NULL,'2026-11-29 03:39:08','2026-11-29 03:39:08'),(11,1,4,'Knuckles Mountain Spring Water (750ml)','Still natural mineral water bottled at the source.',450.00,0.00,140.00,1,1,100,NULL,'2026-11-29 03:39:08','2026-11-29 03:39:08'),(12,2,5,'Ampara Special Mixed Rice (Chicken, Prawn, Cuttlefish & Egg)','Wok-tossed Keeri Samba basmati with roasted chicken, lagoon prawns, devilled cuttlefish, and bullseye egg.',1650.00,10.00,750.00,1,1,60,NULL,'2026-11-29 03:39:10','2026-11-29 03:39:10'),(13,2,5,'Crispy Chicken Fried Rice & Chili Paste','Classic Sri Lankan street-style chicken fried rice served with chop suey gravy and homemade prawn chili paste.',1250.00,0.00,520.00,1,1,80,NULL,'2026-11-29 03:39:10','2026-11-29 03:39:10'),(14,2,5,'Ampara Village Red Rice & 5 Traditional Curries','Organic Gal Oya red rice with country chicken curry, parippu, polos ambula, gotukola sambol, and papadam.',850.00,5.00,360.00,1,1,100,NULL,'2026-11-29 03:39:10','2026-11-29 03:39:10'),(15,2,6,'Fresh Ampara Woodapple Juice','Chilled thick woodapple nectar blended with palm jaggery and a pinch of salt.',450.00,0.00,140.00,1,1,-1,NULL,'2026-11-29 03:39:10','2026-11-29 03:39:10');
/*!40000 ALTER TABLE `menu_items` ENABLE KEYS */;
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
) ENGINE=InnoDB AUTO_INCREMENT=15 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `migrations`
--

LOCK TABLES `migrations` WRITE;
/*!40000 ALTER TABLE `migrations` DISABLE KEYS */;
INSERT INTO `migrations` VALUES (1,'0000_01_01_000000_create_roles_table',1),(2,'0001_01_01_000000_create_users_table',1),(3,'0001_01_01_000001_create_cache_table',1),(4,'0001_01_01_000002_create_jobs_table',1),(5,'2026_11_09_040038_create_restaurant_tables_table',1),(6,'2026_11_09_040039_create_categories_table',1),(7,'2026_11_09_040040_create_menu_items_table',1),(8,'2026_11_09_040041_create_orders_table',1),(9,'2026_11_09_040042_create_order_batches_table',1),(10,'2026_11_09_040043_create_order_items_table',1),(11,'2026_11_09_040044_create_inventory_logs_table',1),(12,'2026_11_09_040045_create_audit_logs_table',1),(13,'2026_11_09_180000_add_billing_fields_to_orders_table',1),(14,'2026_11_29_120000_create_ampara_food_portal_shops_and_columns',1);
/*!40000 ALTER TABLE `migrations` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `order_batches`
--

DROP TABLE IF EXISTS `order_batches`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `order_batches` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `order_id` bigint(20) unsigned NOT NULL,
  `batch_number` int(11) NOT NULL DEFAULT 1 COMMENT '1 = initial, 2+ = add-ons',
  `status` enum('pending','confirmed','preparing','ready','delivered') NOT NULL DEFAULT 'pending',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `order_batches_order_id_foreign` (`order_id`),
  CONSTRAINT `order_batches_order_id_foreign` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `order_batches`
--

LOCK TABLES `order_batches` WRITE;
/*!40000 ALTER TABLE `order_batches` DISABLE KEYS */;
/*!40000 ALTER TABLE `order_batches` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `order_items`
--

DROP TABLE IF EXISTS `order_items`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `order_items` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `order_batch_id` bigint(20) unsigned NOT NULL,
  `menu_item_id` bigint(20) unsigned NOT NULL,
  `quantity` int(11) NOT NULL,
  `unit_price` decimal(10,2) NOT NULL,
  `total_price` decimal(10,2) NOT NULL,
  `notes` varchar(255) DEFAULT NULL,
  `item_status` enum('pending','cooking','ready','served','cancelled') NOT NULL DEFAULT 'pending',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `order_items_order_batch_id_foreign` (`order_batch_id`),
  KEY `order_items_menu_item_id_foreign` (`menu_item_id`),
  CONSTRAINT `order_items_menu_item_id_foreign` FOREIGN KEY (`menu_item_id`) REFERENCES `menu_items` (`id`),
  CONSTRAINT `order_items_order_batch_id_foreign` FOREIGN KEY (`order_batch_id`) REFERENCES `order_batches` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `order_items`
--

LOCK TABLES `order_items` WRITE;
/*!40000 ALTER TABLE `order_items` DISABLE KEYS */;
/*!40000 ALTER TABLE `order_items` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `orders`
--

DROP TABLE IF EXISTS `orders`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `orders` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `shop_id` bigint(20) unsigned DEFAULT NULL,
  `restaurant_table_id` bigint(20) unsigned NOT NULL,
  `order_type` varchar(30) NOT NULL DEFAULT 'dine_in',
  `session_token` char(36) NOT NULL,
  `customer_name` varchar(100) NOT NULL,
  `customer_phone` varchar(20) NOT NULL,
  `delivery_notes` varchar(255) DEFAULT NULL,
  `order_status` enum('pending_confirmation','confirmed','preparing','served','settled','cancelled') NOT NULL DEFAULT 'pending_confirmation',
  `gross_subtotal` decimal(10,2) NOT NULL DEFAULT 0.00,
  `discount_percentage` decimal(5,2) NOT NULL DEFAULT 0.00,
  `discount_amount` decimal(10,2) NOT NULL DEFAULT 0.00,
  `discount_approved_by` bigint(20) unsigned DEFAULT NULL,
  `vat_rate` decimal(5,2) NOT NULL DEFAULT 0.00,
  `vat_amount` decimal(10,2) NOT NULL DEFAULT 0.00,
  `service_charge_rate` decimal(5,2) NOT NULL DEFAULT 0.00,
  `service_charge_amount` decimal(10,2) NOT NULL DEFAULT 0.00,
  `extra_charge_label` varchar(100) DEFAULT NULL,
  `extra_charge_amount` decimal(10,2) NOT NULL DEFAULT 0.00,
  `grand_total` decimal(10,2) NOT NULL DEFAULT 0.00,
  `payment_method` enum('cash','card','online','unpaid') NOT NULL DEFAULT 'unpaid',
  `bill_requested_at` timestamp NULL DEFAULT NULL,
  `settled_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `orders_restaurant_table_id_foreign` (`restaurant_table_id`),
  KEY `orders_discount_approved_by_foreign` (`discount_approved_by`),
  KEY `orders_session_token_index` (`session_token`),
  KEY `orders_customer_phone_index` (`customer_phone`),
  KEY `orders_order_status_index` (`order_status`),
  KEY `orders_shop_id_foreign` (`shop_id`),
  CONSTRAINT `orders_discount_approved_by_foreign` FOREIGN KEY (`discount_approved_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `orders_restaurant_table_id_foreign` FOREIGN KEY (`restaurant_table_id`) REFERENCES `restaurant_tables` (`id`),
  CONSTRAINT `orders_shop_id_foreign` FOREIGN KEY (`shop_id`) REFERENCES `shops` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `orders`
--

LOCK TABLES `orders` WRITE;
/*!40000 ALTER TABLE `orders` DISABLE KEYS */;
/*!40000 ALTER TABLE `orders` ENABLE KEYS */;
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
-- Table structure for table `restaurant_tables`
--

DROP TABLE IF EXISTS `restaurant_tables`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `restaurant_tables` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `shop_id` bigint(20) unsigned DEFAULT NULL,
  `table_number` varchar(255) NOT NULL,
  `qr_token` char(36) NOT NULL,
  `status` enum('vacant','occupied','reserved') NOT NULL DEFAULT 'vacant',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `restaurant_tables_qr_token_unique` (`qr_token`),
  UNIQUE KEY `restaurant_tables_shop_table_unique` (`shop_id`,`table_number`),
  CONSTRAINT `restaurant_tables_shop_id_foreign` FOREIGN KEY (`shop_id`) REFERENCES `shops` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=14 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `restaurant_tables`
--

LOCK TABLES `restaurant_tables` WRITE;
/*!40000 ALTER TABLE `restaurant_tables` DISABLE KEYS */;
INSERT INTO `restaurant_tables` VALUES (1,1,'T-01','a423b6c6-9a27-44c2-adc5-514780dc65b6','vacant','2026-11-29 03:39:08','2026-11-29 03:39:08'),(2,1,'T-02','1ad439b1-7a7a-41b9-ba91-77fd8ba2274c','vacant','2026-11-29 03:39:08','2026-11-29 03:39:08'),(3,1,'T-03','24d9b194-7d2f-41ec-891c-1cf20e62d1dc','vacant','2026-11-29 03:39:08','2026-11-29 03:39:08'),(4,1,'T-04','26746ecd-9e23-420c-9312-03881f04b95d','vacant','2026-11-29 03:39:08','2026-11-29 03:39:08'),(5,1,'T-05','8e70783d-792f-44b5-81ca-292d142478e0','vacant','2026-11-29 03:39:08','2026-11-29 03:39:08'),(6,1,'T-06','d5fce10c-58a5-4cf6-9645-51e9ef587732','vacant','2026-11-29 03:39:08','2026-11-29 03:39:08'),(7,1,'T-07','494fb503-baf4-4e73-ab74-ab9b946ce3f9','vacant','2026-11-29 03:39:08','2026-11-29 03:39:08'),(8,1,'T-08','5ff41917-b7ef-493f-9209-699f1be5dfe9','vacant','2026-11-29 03:39:08','2026-11-29 03:39:08'),(9,1,'ONLINE-TAKEAWAY','d71e8887-dd09-4d7d-ab5b-59cd5ef9d20a','vacant','2026-11-29 03:39:08','2026-11-29 03:39:08'),(10,2,'T-01','191179f8-9bd9-49ae-895e-8ed1567ccded','vacant','2026-11-29 03:39:10','2026-11-29 03:39:10'),(11,2,'T-02','3d711acd-73f6-48f2-a273-d62123b7ad24','vacant','2026-11-29 03:39:10','2026-11-29 03:39:10'),(12,2,'T-03','e8814d50-0a10-444f-9191-c0180dbe5af0','vacant','2026-11-29 03:39:10','2026-11-29 03:39:10'),(13,2,'ONLINE-TAKEAWAY','842695f1-28d1-43b9-9da0-442dd2829fa7','vacant','2026-11-29 03:39:10','2026-11-29 03:39:10');
/*!40000 ALTER TABLE `restaurant_tables` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `roles`
--

DROP TABLE IF EXISTS `roles`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `roles` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL COMMENT 'Unique role key: admin, manager, staff, cashier, kitchen',
  `label` varchar(255) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `roles_name_unique` (`name`)
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `roles`
--

LOCK TABLES `roles` WRITE;
/*!40000 ALTER TABLE `roles` DISABLE KEYS */;
INSERT INTO `roles` VALUES (1,'admin','Shop Owner / Administrator','2026-11-29 03:39:06','2026-11-29 03:39:06'),(2,'manager','Shop Duty Manager','2026-11-29 03:39:06','2026-11-29 03:39:06'),(3,'staff','Sales Assistant / Waitstaff','2026-11-29 03:39:06','2026-11-29 03:39:06'),(4,'cashier','Cashier & Billing Officer','2026-11-29 03:39:06','2026-11-29 03:39:06'),(5,'kitchen','Kitchen / Food Maker (Chef)','2026-11-29 03:39:06','2026-11-29 03:39:06');
/*!40000 ALTER TABLE `roles` ENABLE KEYS */;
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
-- Table structure for table `shops`
--

DROP TABLE IF EXISTS `shops`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `shops` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(140) NOT NULL,
  `slug` varchar(160) NOT NULL,
  `owner_name` varchar(120) NOT NULL,
  `phone` varchar(30) NOT NULL,
  `address` varchar(255) NOT NULL DEFAULT 'Main Street, Ampara',
  `description` text DEFAULT NULL,
  `vat_rate` decimal(5,2) NOT NULL DEFAULT 18.00,
  `service_charge_rate` decimal(5,2) NOT NULL DEFAULT 10.00,
  `max_cashier_discount` decimal(5,2) NOT NULL DEFAULT 10.00,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `shops_slug_unique` (`slug`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `shops`
--

LOCK TABLES `shops` WRITE;
/*!40000 ALTER TABLE `shops` DISABLE KEYS */;
INSERT INTO `shops` VALUES (1,'Odara Food Pvt Limited (Ampara Flagship)','odara-food-ampara','Nuwan Wijesinghe','0771234567','No. 42, D.S. Senanayake Street, Ampara','Signature Rice & Curry, Lamprais, Lagoon Seafood, Mixed Rice & Artisanal Beverages in Ampara.',18.00,10.00,10.00,1,'2026-11-29 03:39:06','2026-11-29 03:39:06'),(2,'Ampara Rice & Mix Rice Hub','ampara-rice-mix-rice-hub','chaminda Bandara','0714567890','Clock Tower Junction, Ampara Town','Famous in Ampara for Special Chicken & Seafood Mix Rice, Basmati Fried Rice, Village Rice & Curry, and Devilled Dishes.',0.00,5.00,15.00,1,'2026-11-29 03:39:08','2026-11-29 03:39:08');
/*!40000 ALTER TABLE `shops` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `users`
--

DROP TABLE IF EXISTS `users`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `users` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `shop_id` bigint(20) unsigned DEFAULT NULL,
  `role_id` bigint(20) unsigned NOT NULL,
  `name` varchar(255) NOT NULL,
  `email` varchar(255) NOT NULL,
  `email_verified_at` timestamp NULL DEFAULT NULL,
  `password` varchar(255) NOT NULL,
  `pin_code` varchar(255) DEFAULT NULL COMMENT 'Hashed PIN code for quick manager/admin authorization',
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `remember_token` varchar(100) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `users_email_unique` (`email`),
  KEY `users_role_id_foreign` (`role_id`),
  KEY `users_shop_id_foreign` (`shop_id`),
  CONSTRAINT `users_role_id_foreign` FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`),
  CONSTRAINT `users_shop_id_foreign` FOREIGN KEY (`shop_id`) REFERENCES `shops` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `users`
--

LOCK TABLES `users` WRITE;
/*!40000 ALTER TABLE `users` DISABLE KEYS */;
INSERT INTO `users` VALUES (1,1,1,'Nuwan Wijesinghe (Shop Owner / Admin)','admin@hotel.local',NULL,'$2y$12$FazU/a6CltOfVDLOm381..ymkuCElAsxPKptUsqKy3fzDlGX0U7yS','$2y$12$Au7UIg1lHeVNLU9eywZFJuZWBMVO0oZDJtSEPB3Wa/fiYMyulZ99m',1,NULL,'2026-11-29 03:39:07','2026-11-29 03:39:07'),(2,1,2,'Dilshan Fernando (Manager)','manager@hotel.local',NULL,'$2y$12$8ISLWGr6SE5dlMcBwTzY1O1xI8buFMvvmg91pY56E0RAoOd18CCbe','$2y$12$YWYavpzwl59BlYAaQDUR/.vRQhlV0e43NKDBRDolSTQdtO1Iy/sr6',1,NULL,'2026-11-29 03:39:07','2026-11-29 03:39:07'),(3,1,3,'Kavindu Silva (Sales Assistant)','staff@hotel.local',NULL,'$2y$12$0YLfd1t2pephda1VkLkTXOjuq2OfpytAvYo7WMIAyOoq6J6eVPeAK',NULL,1,NULL,'2026-11-29 03:39:08','2026-11-29 03:39:08'),(4,1,4,'Nadeesha Perera (Cashier)','cashier@hotel.local',NULL,'$2y$12$5asZd9x577adAXV4DFtEBuVXPQfHRtWbmikSgedb4V3gAa5hIi11i',NULL,1,NULL,'2026-11-29 03:39:08','2026-11-29 03:39:08'),(5,1,5,'Chef Rohan De Silva (Kitchen)','kitchen@hotel.local',NULL,'$2y$12$v8ciwGpFUI7GJTVpQgh5qeXJ20WCgw0a5wnI41kgxluUTZE3.O3Pq',NULL,1,NULL,'2026-11-29 03:39:08','2026-11-29 03:39:08'),(6,2,1,'Chaminda Bandara (Ampara Mix Rice Owner)','owner.rice@ampara.local',NULL,'$2y$12$LcNZJZlkUpSvIcaPHcCOMeMhRP2ifYk8ymxW1x8/BM.b5EpIeLN0S','$2y$12$KVJffqjYRzR/vGMSZymVG.SIYg1QSpHG4.LmXRNeZwNV4CuIdNO6y',1,NULL,'2026-11-29 03:39:09','2026-11-29 03:39:09'),(7,2,5,'Kasun (Mix Rice Wok Chef)','chef.rice@ampara.local',NULL,'$2y$12$2.2l6tHI.Axissd9tAWL9eOtvpGB1iOuFGrtnl4rD3cZd5b4fkJ3K',NULL,1,NULL,'2026-11-29 03:39:10','2026-11-29 03:39:10'),(8,2,4,'Sanduni (Mix Rice Cashier)','cashier.rice@ampara.local',NULL,'$2y$12$hHZhuguMhLLgWzLcvFwydeo3/6uS17X5bPCXi/tFYoBqkub1/H5MC',NULL,1,NULL,'2026-11-29 03:39:10','2026-11-29 03:39:10');
/*!40000 ALTER TABLE `users` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Dumping routines for database 'hotel_management'
--
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

-- Dump completed on 2026-11-29 14:39:10
