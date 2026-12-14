-- --------------------------------------------------------
-- Host:                         127.0.0.1
-- Server version:               10.11.19-MariaDB - MariaDB Server
-- Server OS:                    Win64
-- HeidiSQL Version:             12.21.0.7344
-- --------------------------------------------------------

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET NAMES utf8 */;
/*!50503 SET NAMES utf8mb4 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;


-- Dumping database structure for malumate
CREATE DATABASE IF NOT EXISTS `malumate` /*!40100 DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci */;
USE `malumate`;

-- Dumping structure for table malumate.advance_recoveries
CREATE TABLE IF NOT EXISTS `advance_recoveries` (
                                                    `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
    `advance_id` bigint(20) unsigned NOT NULL,
    `settlement_line_id` bigint(20) unsigned NOT NULL,
    `amount` decimal(14,2) NOT NULL,
    `created_at` timestamp NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_ar_pair` (`advance_id`,`settlement_line_id`),
    KEY `advance_recoveries_settlement_line_id_foreign` (`settlement_line_id`),
    CONSTRAINT `advance_recoveries_advance_id_foreign` FOREIGN KEY (`advance_id`) REFERENCES `worker_advances` (`id`),
    CONSTRAINT `advance_recoveries_settlement_line_id_foreign` FOREIGN KEY (`settlement_line_id`) REFERENCES `settlement_lines` (`id`)
    ) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table malumate.advance_recoveries: ~3 rows (approximately)
INSERT IGNORE INTO `advance_recoveries` (`id`, `advance_id`, `settlement_line_id`, `amount`, `created_at`) VALUES
	(1, 1, 1, 5000.00, '2026-12-10 23:26:57'),
	(2, 3, 3, 14754.85, '2026-12-10 23:26:57'),
	(3, 2, 5, 5000.00, '2026-12-10 23:26:57');

-- Dumping structure for table malumate.boat_loss_ledger
CREATE TABLE IF NOT EXISTS `boat_loss_ledger` (
                                                  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
    `owner_id` bigint(20) unsigned NOT NULL,
    `boat_id` bigint(20) unsigned NOT NULL,
    `trip_id` bigint(20) unsigned NOT NULL,
    `settlement_id` bigint(20) unsigned DEFAULT NULL,
    `entry_type` enum('LOSS','RECOVERY','ADJUSTMENT','REVERSAL') NOT NULL,
    `amount` decimal(14,2) NOT NULL,
    `note` varchar(255) DEFAULT NULL,
    `created_by` bigint(20) unsigned NOT NULL,
    `created_at` timestamp NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    KEY `boat_loss_ledger_owner_id_foreign` (`owner_id`),
    KEY `boat_loss_ledger_boat_id_foreign` (`boat_id`),
    KEY `boat_loss_ledger_trip_id_foreign` (`trip_id`),
    KEY `boat_loss_ledger_settlement_id_foreign` (`settlement_id`),
    KEY `boat_loss_ledger_created_by_foreign` (`created_by`),
    CONSTRAINT `boat_loss_ledger_boat_id_foreign` FOREIGN KEY (`boat_id`) REFERENCES `boats` (`id`),
    CONSTRAINT `boat_loss_ledger_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`),
    CONSTRAINT `boat_loss_ledger_owner_id_foreign` FOREIGN KEY (`owner_id`) REFERENCES `owners` (`id`),
    CONSTRAINT `boat_loss_ledger_settlement_id_foreign` FOREIGN KEY (`settlement_id`) REFERENCES `trip_settlements` (`id`),
    CONSTRAINT `boat_loss_ledger_trip_id_foreign` FOREIGN KEY (`trip_id`) REFERENCES `trips` (`id`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table malumate.boat_loss_ledger: ~0 rows (approximately)

-- Dumping structure for table malumate.boats
CREATE TABLE IF NOT EXISTS `boats` (
                                       `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
    `owner_id` bigint(20) unsigned NOT NULL,
    `name` varchar(100) NOT NULL,
    `registration_no` varchar(50) DEFAULT NULL,
    `boat_type` varchar(50) DEFAULT NULL,
    `owner_share_bp` smallint(5) unsigned NOT NULL DEFAULT 3750,
    `loss_allowance_pool` decimal(14,2) NOT NULL DEFAULT 0.00,
    `loss_allowance_in_carryforward` tinyint(1) NOT NULL DEFAULT 0,
    `supin_mode` enum('MANUAL','FIXED','PERCENT_OF_DISTRIBUTABLE') NOT NULL DEFAULT 'MANUAL',
    `supin_fixed_amount` decimal(14,2) NOT NULL DEFAULT 0.00,
    `supin_percent_bp` smallint(5) unsigned NOT NULL DEFAULT 0,
    `is_active` tinyint(1) NOT NULL DEFAULT 1,
    `deleted_at` timestamp NULL DEFAULT NULL,
    `created_at` timestamp NULL DEFAULT NULL,
    `updated_at` timestamp NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    KEY `idx_boats_owner` (`owner_id`,`is_active`),
    CONSTRAINT `boats_owner_id_foreign` FOREIGN KEY (`owner_id`) REFERENCES `owners` (`id`)
    ) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table malumate.boats: ~3 rows (approximately)
INSERT IGNORE INTO `boats` (`id`, `owner_id`, `name`, `registration_no`, `boat_type`, `owner_share_bp`, `loss_allowance_pool`, `loss_allowance_in_carryforward`, `supin_mode`, `supin_fixed_amount`, `supin_percent_bp`, `is_active`, `deleted_at`, `created_at`, `updated_at`) VALUES
	(1, 1, 'කවීෂා  1', '0001', 'Multi-day boat', 3750, 5000.00, 0, 'MANUAL', 0.00, 0, 1, NULL, '2026-12-10 08:31:55', '2026-12-10 08:31:55'),
	(2, 1, 'කවීෂා  2', '0002', 'Multi-day boat', 3750, 0.00, 0, 'MANUAL', 0.00, 0, 1, NULL, '2026-12-10 09:47:14', '2026-12-10 09:47:15'),
	(5, 2, 'කවීෂා  5', '00045', 'Multi-day boat', 3750, 0.00, 0, 'MANUAL', 0.00, 0, 1, NULL, '2026-12-11 04:30:33', NULL);

-- Dumping structure for table malumate.expense_bills
CREATE TABLE IF NOT EXISTS `expense_bills` (
                                               `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
    `expense_id` bigint(20) unsigned NOT NULL,
    `file_id` bigint(20) unsigned NOT NULL,
    `created_at` timestamp NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_expense_bills_file` (`file_id`),
    KEY `expense_bills_expense_id_foreign` (`expense_id`),
    CONSTRAINT `expense_bills_expense_id_foreign` FOREIGN KEY (`expense_id`) REFERENCES `expenses` (`id`) ON DELETE CASCADE,
    CONSTRAINT `expense_bills_file_id_foreign` FOREIGN KEY (`file_id`) REFERENCES `files` (`id`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table malumate.expense_bills: ~0 rows (approximately)

-- Dumping structure for table malumate.expense_categories
CREATE TABLE IF NOT EXISTS `expense_categories` (
                                                    `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
    `owner_id` bigint(20) unsigned DEFAULT NULL,
    `code` varchar(30) NOT NULL,
    `name_si` varchar(100) DEFAULT NULL,
    `name_en` varchar(100) DEFAULT NULL,
    `sort_order` smallint(6) NOT NULL DEFAULT 0,
    `is_system` tinyint(1) NOT NULL DEFAULT 0,
    `is_active` tinyint(1) NOT NULL DEFAULT 1,
    `created_at` timestamp NULL DEFAULT NULL,
    `updated_at` timestamp NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_expense_categories_code` (`owner_id`,`code`),
    CONSTRAINT `expense_categories_owner_id_foreign` FOREIGN KEY (`owner_id`) REFERENCES `owners` (`id`)
    ) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table malumate.expense_categories: ~8 rows (approximately)
INSERT IGNORE INTO `expense_categories` (`id`, `owner_id`, `code`, `name_si`, `name_en`, `sort_order`, `is_system`, `is_active`, `created_at`, `updated_at`) VALUES
	(1, NULL, 'ICE', 'අයිස්', 'Ice', 1, 1, 1, '2026-12-10 08:31:42', '2026-12-10 08:31:42'),
	(2, NULL, 'DIESEL', 'ඩීසල්', 'Diesel', 2, 1, 1, '2026-12-10 08:31:42', '2026-12-10 08:31:42'),
	(3, NULL, 'FOOD', 'සිල්ලර බඩු ', 'Food', 3, 1, 1, '2026-12-10 08:31:42', '2026-12-10 08:31:42'),
	(4, NULL, 'VEGETABLES', 'එළවළු', 'Vegetables', 4, 1, 1, '2026-12-10 08:31:42', '2026-12-10 08:31:42'),
	(5, NULL, 'WATER', 'වතුර', 'Water', 5, 1, 1, '2026-12-10 08:31:42', '2026-12-10 08:31:42'),
	(6, NULL, 'REPAIRS', 'අලුත්වැඩියා', 'Repairs', 6, 1, 1, '2026-12-10 08:31:42', '2026-12-10 08:31:42'),
	(7, NULL, 'MEDICINE', 'බෙහෙත් ', 'Medicine', 7, 1, 1, '2026-12-10 08:31:42', '2026-12-10 08:31:42'),
	(8, NULL, 'OTHER', 'වෙනත්', 'Other', 8, 1, 1, '2026-12-10 08:31:42', '2026-12-10 08:31:42');

-- Dumping structure for table malumate.expenses
CREATE TABLE IF NOT EXISTS `expenses` (
                                          `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
    `owner_id` bigint(20) unsigned NOT NULL,
    `boat_id` bigint(20) unsigned NOT NULL,
    `trip_id` bigint(20) unsigned DEFAULT NULL,
    `category_id` bigint(20) unsigned NOT NULL,
    `amount` decimal(14,2) NOT NULL,
    `quantity` decimal(10,3) DEFAULT NULL,
    `unit` varchar(20) DEFAULT NULL,
    `expense_date` date NOT NULL,
    `vendor` varchar(150) DEFAULT NULL,
    `description` varchar(255) DEFAULT NULL,
    `no_bill_reason` varchar(255) DEFAULT NULL,
    `created_by` bigint(20) unsigned NOT NULL,
    `created_at` timestamp NULL DEFAULT NULL,
    `updated_at` timestamp NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    KEY `expenses_owner_id_foreign` (`owner_id`),
    KEY `expenses_boat_id_foreign` (`boat_id`),
    KEY `expenses_trip_id_foreign` (`trip_id`),
    KEY `expenses_category_id_foreign` (`category_id`),
    KEY `expenses_created_by_foreign` (`created_by`),
    CONSTRAINT `expenses_boat_id_foreign` FOREIGN KEY (`boat_id`) REFERENCES `boats` (`id`),
    CONSTRAINT `expenses_category_id_foreign` FOREIGN KEY (`category_id`) REFERENCES `expense_categories` (`id`),
    CONSTRAINT `expenses_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`),
    CONSTRAINT `expenses_owner_id_foreign` FOREIGN KEY (`owner_id`) REFERENCES `owners` (`id`),
    CONSTRAINT `expenses_trip_id_foreign` FOREIGN KEY (`trip_id`) REFERENCES `trips` (`id`)
    ) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table malumate.expenses: ~4 rows (approximately)
INSERT IGNORE INTO `expenses` (`id`, `owner_id`, `boat_id`, `trip_id`, `category_id`, `amount`, `quantity`, `unit`, `expense_date`, `vendor`, `description`, `no_bill_reason`, `created_by`, `created_at`, `updated_at`) VALUES
	(1, 1, 1, 4, 1, 50000.00, NULL, NULL, '2026-11-10', NULL, NULL, NULL, 1, '2026-12-10 23:22:04', '2026-12-10 23:22:04'),
	(2, 1, 1, 4, 2, 70000.00, NULL, NULL, '2026-12-11', NULL, NULL, NULL, 1, '2026-12-10 23:22:25', '2026-12-10 23:22:25'),
	(3, 1, 1, 4, 3, 40000.00, NULL, NULL, '2026-11-05', NULL, NULL, NULL, 1, '2026-12-10 23:22:38', '2026-12-10 23:22:38'),
	(4, 1, 1, 4, 5, 5000.00, NULL, NULL, '2026-11-12', NULL, NULL, NULL, 1, '2026-12-10 23:22:52', '2026-12-10 23:22:52');

-- Dumping structure for table malumate.files
CREATE TABLE IF NOT EXISTS `files` (
                                       `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
    `owner_id` bigint(20) unsigned NOT NULL,
    `stored_path` varchar(255) NOT NULL,
    `original_name` varchar(255) NOT NULL,
    `mime_type` varchar(100) NOT NULL,
    `size_bytes` int(10) unsigned NOT NULL,
    `sha256` char(64) DEFAULT NULL,
    `uploaded_by` bigint(20) unsigned DEFAULT NULL,
    `created_at` timestamp NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_files_path` (`stored_path`),
    KEY `files_owner_id_foreign` (`owner_id`),
    KEY `files_uploaded_by_foreign` (`uploaded_by`),
    CONSTRAINT `files_owner_id_foreign` FOREIGN KEY (`owner_id`) REFERENCES `owners` (`id`),
    CONSTRAINT `files_uploaded_by_foreign` FOREIGN KEY (`uploaded_by`) REFERENCES `users` (`id`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table malumate.files: ~0 rows (approximately)

-- Dumping structure for table malumate.fish_prices
CREATE TABLE IF NOT EXISTS `fish_prices` (
                                             `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
    `owner_id` bigint(20) unsigned NOT NULL,
    `fish_type_id` bigint(20) unsigned NOT NULL,
    `price_date` date NOT NULL,
    `price_per_kg` decimal(10,2) NOT NULL,
    `created_by` bigint(20) unsigned DEFAULT NULL,
    `created_at` timestamp NULL DEFAULT NULL,
    `updated_at` timestamp NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_fish_prices_day` (`owner_id`,`fish_type_id`,`price_date`),
    KEY `fish_prices_fish_type_id_foreign` (`fish_type_id`),
    KEY `fish_prices_created_by_foreign` (`created_by`),
    CONSTRAINT `fish_prices_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`),
    CONSTRAINT `fish_prices_fish_type_id_foreign` FOREIGN KEY (`fish_type_id`) REFERENCES `fish_types` (`id`),
    CONSTRAINT `fish_prices_owner_id_foreign` FOREIGN KEY (`owner_id`) REFERENCES `owners` (`id`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table malumate.fish_prices: ~0 rows (approximately)

-- Dumping structure for table malumate.fish_types
CREATE TABLE IF NOT EXISTS `fish_types` (
                                            `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
    `owner_id` bigint(20) unsigned DEFAULT NULL,
    `name_si` varchar(100) DEFAULT NULL,
    `name_en` varchar(100) DEFAULT NULL,
    `sort_order` smallint(6) NOT NULL DEFAULT 0,
    `is_active` tinyint(1) NOT NULL DEFAULT 1,
    `deleted_at` timestamp NULL DEFAULT NULL,
    `created_at` timestamp NULL DEFAULT NULL,
    `updated_at` timestamp NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    KEY `fish_types_owner_id_foreign` (`owner_id`),
    CONSTRAINT `fish_types_owner_id_foreign` FOREIGN KEY (`owner_id`) REFERENCES `owners` (`id`)
    ) ENGINE=InnoDB AUTO_INCREMENT=15 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table malumate.fish_types: ~14 rows (approximately)
INSERT IGNORE INTO `fish_types` (`id`, `owner_id`, `name_si`, `name_en`, `sort_order`, `is_active`, `deleted_at`, `created_at`, `updated_at`) VALUES
	(1, NULL, 'කෙලවල්ලා', 'Yellowfin tuna', 1, 1, NULL, '2026-12-10 08:31:42', '2026-12-10 08:31:42'),
	(2, NULL, 'බලයා', 'Skipjack tuna', 2, 1, NULL, '2026-12-10 08:31:42', '2026-12-10 08:31:42'),
	(3, NULL, 'තෝරා', 'Seer fish', 3, 1, NULL, '2026-12-10 08:31:42', '2026-12-10 08:31:42'),
	(4, NULL, 'පරවා', 'Trevally (Paraw)', 4, 1, NULL, '2026-12-10 08:31:42', '2026-12-10 08:31:42'),
	(5, NULL, 'තලපත්', 'Sailfish', 5, 1, NULL, '2026-12-10 08:31:42', '2026-12-10 08:31:42'),
	(6, NULL, 'මෝරා', 'Shark', 6, 1, NULL, '2026-12-10 08:31:42', '2026-12-10 08:31:42'),
	(7, NULL, 'සාලයා', 'Sardine', 7, 1, NULL, '2026-12-10 08:31:42', '2026-12-10 08:31:42'),
	(8, NULL, 'හල්මැස්සා', 'Anchovy', 8, 1, NULL, '2026-12-10 08:31:42', '2026-12-10 08:31:42'),
	(9, NULL, 'ඉස්සා', 'Prawn', 9, 1, NULL, '2026-12-10 08:31:42', '2026-12-10 08:31:42'),
	(10, NULL, 'කකුළුවා', 'Crab', 10, 1, NULL, '2026-12-10 08:31:42', '2026-12-10 08:31:42'),
	(11, NULL, 'දැල්ලා', 'Squid', 11, 1, NULL, '2026-12-10 08:31:42', '2026-12-10 08:31:42'),
	(12, NULL, 'ලොබ්ස්ටර්', 'Lobster', 12, 1, NULL, '2026-12-10 08:31:42', '2026-12-10 08:31:42'),
	(13, NULL, 'මිශ්‍ර කුඩා මාළු', 'Mixed small fish', 13, 1, NULL, '2026-12-10 08:31:42', '2026-12-10 08:31:42'),
	(14, NULL, 'වෙනත් මාළු', 'Other fish', 14, 1, NULL, '2026-12-10 08:31:42', '2026-12-10 08:31:42');

-- Dumping structure for table malumate.migrations
CREATE TABLE IF NOT EXISTS `migrations` (
                                            `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
    `migration` varchar(255) NOT NULL,
    `batch` int(11) NOT NULL,
    PRIMARY KEY (`id`)
    ) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table malumate.migrations: ~7 rows (approximately)
INSERT IGNORE INTO `migrations` (`id`, `migration`, `batch`) VALUES
	(1, '0001_01_01_000000_create_owners_table', 1),
	(2, '0001_01_01_000001_create_workers_table', 1),
	(3, '2026_12_10_000000_create_users_table', 1),
	(4, '2026_12_10_000001_create_phase2_boat_crew_tables', 1),
	(5, '2026_12_10_000002_create_phase3_trip_tables', 1),
	(6, '2026_12_10_000003_create_phase4_finance_tables', 1),
	(7, '2026_12_10_000004_create_phase5_settlement_tables', 1);

-- Dumping structure for table malumate.owners
CREATE TABLE IF NOT EXISTS `owners` (
                                        `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
    `business_name` varchar(150) NOT NULL,
    `contact_name` varchar(150) DEFAULT NULL,
    `phone` varchar(20) DEFAULT NULL,
    `default_locale` enum('si','en') NOT NULL DEFAULT 'si',
    `created_at` timestamp NULL DEFAULT NULL,
    `updated_at` timestamp NULL DEFAULT NULL,
    PRIMARY KEY (`id`)
    ) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table malumate.owners: ~2 rows (approximately)
INSERT IGNORE INTO `owners` (`id`, `business_name`, `contact_name`, `phone`, `default_locale`, `created_at`, `updated_at`) VALUES
	(1, 'කවීෂා  ධීවර ව්‍යාපාරය', 'අජිත් ', '0711798532', 'si', '2026-12-10 08:31:55', '2026-12-10 08:31:55'),
	(2, 'කවීෂා  ධීවර ව්‍යාපාරය', 'මදුශාන් ', '0770000000', 'en', '2026-12-10 09:50:38', '2026-12-10 09:50:39');

-- Dumping structure for table malumate.settlement_lines
CREATE TABLE IF NOT EXISTS `settlement_lines` (
                                                  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
    `settlement_id` bigint(20) unsigned NOT NULL,
    `worker_id` bigint(20) unsigned NOT NULL,
    `worker_name_snapshot` varchar(150) NOT NULL,
    `crew_role` enum('CAPTAIN','CREW') NOT NULL DEFAULT 'CREW',
    `share_weight` decimal(5,2) NOT NULL DEFAULT 1.00,
    `gross_share` decimal(14,2) NOT NULL DEFAULT 0.00,
    `supin_amount` decimal(14,2) NOT NULL DEFAULT 0.00,
    `loss_allowance` decimal(14,2) NOT NULL DEFAULT 0.00,
    `advance_deducted` decimal(14,2) NOT NULL DEFAULT 0.00,
    `net_payable` decimal(14,2) GENERATED ALWAYS AS (`gross_share` + `supin_amount` + `loss_allowance` - `advance_deducted`) STORED,
    `acknowledged_at` timestamp NULL DEFAULT NULL,
    `created_at` timestamp NULL DEFAULT NULL,
    `updated_at` timestamp NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_sl_settlement_worker` (`settlement_id`,`worker_id`),
    KEY `settlement_lines_worker_id_foreign` (`worker_id`),
    CONSTRAINT `settlement_lines_settlement_id_foreign` FOREIGN KEY (`settlement_id`) REFERENCES `trip_settlements` (`id`),
    CONSTRAINT `settlement_lines_worker_id_foreign` FOREIGN KEY (`worker_id`) REFERENCES `workers` (`id`)
    ) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table malumate.settlement_lines: ~5 rows (approximately)
INSERT IGNORE INTO `settlement_lines` (`id`, `settlement_id`, `worker_id`, `worker_name_snapshot`, `crew_role`, `share_weight`, `gross_share`, `supin_amount`, `loss_allowance`, `advance_deducted`, `acknowledged_at`, `created_at`, `updated_at`) VALUES
	(1, 1, 1, 'සුනිල් පෙරේරා', 'CREW', 1.00, 14754.85, 0.00, 0.00, 5000.00, NULL, '2026-12-10 23:26:57', '2026-12-10 23:26:57'),
	(2, 1, 2, 'නිමල් ප්‍රනාන්දු', 'CAPTAIN', 1.00, 14754.85, 5000.00, 0.00, 0.00, NULL, '2026-12-10 23:26:57', '2026-12-10 23:26:57'),
	(3, 1, 3, 'කමල් සිල්වා', 'CREW', 1.00, 14754.85, 0.00, 0.00, 14754.85, NULL, '2026-12-10 23:26:57', '2026-12-10 23:26:57'),
	(4, 1, 4, 'රංජිත් ජයසිංහ', 'CREW', 1.00, 14754.85, 0.00, 0.00, 0.00, NULL, '2026-12-10 23:26:57', '2026-12-10 23:26:57'),
	(5, 1, 5, 'ලසන්ත ප්‍රේමසිරි', 'CREW', 1.00, 14754.85, 0.00, 0.00, 5000.00, NULL, '2026-12-10 23:26:57', '2026-12-10 23:26:57');

-- Dumping structure for table malumate.trip_catch_lines
CREATE TABLE IF NOT EXISTS `trip_catch_lines` (
                                                  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
    `trip_id` bigint(20) unsigned NOT NULL,
    `fish_type_id` bigint(20) unsigned NOT NULL,
    `price_date` date NOT NULL,
    `weight_kg` decimal(10,3) NOT NULL,
    `price_per_kg` decimal(10,2) NOT NULL,
    `price_overridden` tinyint(1) NOT NULL DEFAULT 0,
    `line_total` decimal(14,2) GENERATED ALWAYS AS (round(`weight_kg` * `price_per_kg`,2)) STORED,
    `notes` varchar(255) DEFAULT NULL,
    `created_at` timestamp NULL DEFAULT NULL,
    `updated_at` timestamp NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    KEY `trip_catch_lines_trip_id_foreign` (`trip_id`),
    KEY `trip_catch_lines_fish_type_id_foreign` (`fish_type_id`),
    CONSTRAINT `trip_catch_lines_fish_type_id_foreign` FOREIGN KEY (`fish_type_id`) REFERENCES `fish_types` (`id`),
    CONSTRAINT `trip_catch_lines_trip_id_foreign` FOREIGN KEY (`trip_id`) REFERENCES `trips` (`id`) ON DELETE CASCADE
    ) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table malumate.trip_catch_lines: ~4 rows (approximately)
INSERT IGNORE INTO `trip_catch_lines` (`id`, `trip_id`, `fish_type_id`, `price_date`, `weight_kg`, `price_per_kg`, `price_overridden`, `notes`, `created_at`, `updated_at`) VALUES
	(1, 4, 1, '2026-12-06', 50.000, 1700.00, 1, NULL, '2026-12-10 23:20:50', '2026-12-10 23:20:50'),
	(2, 4, 3, '2026-12-06', 20.000, 2200.00, 1, NULL, '2026-12-10 23:21:02', '2026-12-10 23:21:02'),
	(3, 4, 6, '2026-12-06', 50.650, 1700.00, 1, NULL, '2026-12-10 23:21:30', '2026-12-10 23:21:30'),
	(4, 4, 4, '2026-12-06', 30.879, 2200.00, 1, NULL, '2026-12-10 23:21:50', '2026-12-10 23:21:50');

-- Dumping structure for table malumate.trip_crew
CREATE TABLE IF NOT EXISTS `trip_crew` (
                                           `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
    `trip_id` bigint(20) unsigned NOT NULL,
    `worker_id` bigint(20) unsigned NOT NULL,
    `crew_role` enum('CAPTAIN','CREW') NOT NULL DEFAULT 'CREW',
    `share_weight` decimal(5,2) NOT NULL DEFAULT 1.00,
    `supin_amount` decimal(14,2) NOT NULL DEFAULT 0.00,
    `captain_slot` tinyint(4) GENERATED ALWAYS AS (case when `crew_role` = 'CAPTAIN' then 1 else NULL end) STORED,
    `created_at` timestamp NULL DEFAULT NULL,
    `updated_at` timestamp NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_trip_crew_worker` (`trip_id`,`worker_id`),
    UNIQUE KEY `uq_trip_crew_one_captain` (`trip_id`,`captain_slot`),
    KEY `trip_crew_worker_id_foreign` (`worker_id`),
    CONSTRAINT `trip_crew_trip_id_foreign` FOREIGN KEY (`trip_id`) REFERENCES `trips` (`id`) ON DELETE CASCADE,
    CONSTRAINT `trip_crew_worker_id_foreign` FOREIGN KEY (`worker_id`) REFERENCES `workers` (`id`)
    ) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table malumate.trip_crew: ~5 rows (approximately)
INSERT IGNORE INTO `trip_crew` (`id`, `trip_id`, `worker_id`, `crew_role`, `share_weight`, `supin_amount`, `created_at`, `updated_at`) VALUES
	(1, 4, 1, 'CREW', 1.00, 0.00, '2026-12-10 23:16:45', '2026-12-10 23:16:45'),
	(2, 4, 2, 'CAPTAIN', 1.00, 5000.00, '2026-12-10 23:16:45', '2026-12-10 23:16:45'),
	(3, 4, 3, 'CREW', 1.00, 0.00, '2026-12-10 23:16:45', '2026-12-10 23:16:45'),
	(4, 4, 4, 'CREW', 1.00, 0.00, '2026-12-10 23:16:45', '2026-12-10 23:16:45'),
	(5, 4, 5, 'CREW', 1.00, 0.00, '2026-12-10 23:16:45', '2026-12-10 23:16:45');

-- Dumping structure for table malumate.trip_settlements
CREATE TABLE IF NOT EXISTS `trip_settlements` (
                                                  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
    `owner_id` bigint(20) unsigned NOT NULL,
    `boat_id` bigint(20) unsigned NOT NULL,
    `trip_id` bigint(20) unsigned NOT NULL,
    `status` enum('FINAL','VOID') NOT NULL DEFAULT 'FINAL',
    `active_key` tinyint(4) GENERATED ALWAYS AS (case when `status` = 'FINAL' then 1 else NULL end) STORED,
    `gross_income` decimal(14,2) NOT NULL,
    `total_expenses` decimal(14,2) NOT NULL,
    `trip_result` decimal(14,2) NOT NULL,
    `loss_recovered` decimal(14,2) NOT NULL DEFAULT 0.00,
    `distributable_profit` decimal(14,2) NOT NULL DEFAULT 0.00,
    `trip_loss` decimal(14,2) NOT NULL DEFAULT 0.00,
    `owner_share_bp` smallint(5) unsigned NOT NULL,
    `owner_share` decimal(14,2) NOT NULL DEFAULT 0.00,
    `crew_pool` decimal(14,2) NOT NULL DEFAULT 0.00,
    `supin_total` decimal(14,2) NOT NULL DEFAULT 0.00,
    `loss_allowance_total` decimal(14,2) NOT NULL DEFAULT 0.00,
    `owner_net_share` decimal(14,2) NOT NULL,
    `crew_count` smallint(5) unsigned NOT NULL,
    `inputs_hash` char(64) NOT NULL,
    `finalized_by` bigint(20) unsigned NOT NULL,
    `finalized_at` timestamp NULL DEFAULT NULL,
    `voided_by` bigint(20) unsigned DEFAULT NULL,
    `voided_at` timestamp NULL DEFAULT NULL,
    `void_reason` varchar(255) DEFAULT NULL,
    `created_at` timestamp NULL DEFAULT NULL,
    `updated_at` timestamp NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_settlement_one_active` (`trip_id`,`active_key`),
    KEY `trip_settlements_owner_id_foreign` (`owner_id`),
    KEY `trip_settlements_boat_id_foreign` (`boat_id`),
    KEY `trip_settlements_finalized_by_foreign` (`finalized_by`),
    KEY `trip_settlements_voided_by_foreign` (`voided_by`),
    CONSTRAINT `trip_settlements_boat_id_foreign` FOREIGN KEY (`boat_id`) REFERENCES `boats` (`id`),
    CONSTRAINT `trip_settlements_finalized_by_foreign` FOREIGN KEY (`finalized_by`) REFERENCES `users` (`id`),
    CONSTRAINT `trip_settlements_owner_id_foreign` FOREIGN KEY (`owner_id`) REFERENCES `owners` (`id`),
    CONSTRAINT `trip_settlements_trip_id_foreign` FOREIGN KEY (`trip_id`) REFERENCES `trips` (`id`),
    CONSTRAINT `trip_settlements_voided_by_foreign` FOREIGN KEY (`voided_by`) REFERENCES `users` (`id`)
    ) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table malumate.trip_settlements: ~1 rows (approximately)
INSERT IGNORE INTO `trip_settlements` (`id`, `owner_id`, `boat_id`, `trip_id`, `status`, `gross_income`, `total_expenses`, `trip_result`, `loss_recovered`, `distributable_profit`, `trip_loss`, `owner_share_bp`, `owner_share`, `crew_pool`, `supin_total`, `loss_allowance_total`, `owner_net_share`, `crew_count`, `inputs_hash`, `finalized_by`, `finalized_at`, `voided_by`, `voided_at`, `void_reason`, `created_at`, `updated_at`) VALUES
	(1, 1, 1, 4, 'FINAL', 283038.80, 165000.00, 118038.80, 0.00, 118038.80, 0.00, 3750, 44264.55, 73774.25, 5000.00, 0.00, 39264.55, 5, '7c784c0b0997180101afdb689525d6e1571d485fcb97adb7987feb5286f0fcb0', 1, '2026-12-10 23:26:57', NULL, NULL, NULL, '2026-12-10 23:26:57', '2026-12-10 23:26:57');

-- Dumping structure for table malumate.trips
CREATE TABLE IF NOT EXISTS `trips` (
                                       `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
    `owner_id` bigint(20) unsigned NOT NULL,
    `boat_id` bigint(20) unsigned NOT NULL,
    `trip_no` varchar(30) NOT NULL,
    `departed_at` datetime DEFAULT NULL,
    `expected_return_at` datetime DEFAULT NULL,
    `landed_at` datetime DEFAULT NULL,
    `price_date` date DEFAULT NULL,
    `status` enum('PLANNED','AT_SEA','LANDED','REVIEW','SETTLED','CANCELLED') NOT NULL DEFAULT 'PLANNED',
    `notes` text DEFAULT NULL,
    `created_by` bigint(20) unsigned DEFAULT NULL,
    `settled_at` timestamp NULL DEFAULT NULL,
    `created_at` timestamp NULL DEFAULT NULL,
    `updated_at` timestamp NULL DEFAULT NULL,
    `at_sea_key` tinyint(4) GENERATED ALWAYS AS (case when `status` = 'AT_SEA' then 1 else NULL end) STORED,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_trips_owner_no` (`owner_id`,`trip_no`),
    UNIQUE KEY `uq_trips_one_at_sea` (`boat_id`,`at_sea_key`),
    KEY `trips_created_by_foreign` (`created_by`),
    KEY `idx_trips_boat_status` (`boat_id`,`status`),
    CONSTRAINT `trips_boat_id_foreign` FOREIGN KEY (`boat_id`) REFERENCES `boats` (`id`),
    CONSTRAINT `trips_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`),
    CONSTRAINT `trips_owner_id_foreign` FOREIGN KEY (`owner_id`) REFERENCES `owners` (`id`)
    ) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table malumate.trips: ~1 rows (approximately)
INSERT IGNORE INTO `trips` (`id`, `owner_id`, `boat_id`, `trip_no`, `departed_at`, `expected_return_at`, `landed_at`, `price_date`, `status`, `notes`, `created_by`, `settled_at`, `created_at`, `updated_at`) VALUES
	(4, 1, 1, 'T-2026-0001', '2026-11-03 09:56:00', '2026-11-24 09:56:00', '2026-12-03 09:56:00', '2026-12-06', 'SETTLED', NULL, 1, '2026-12-10 23:26:57', '2026-12-10 23:15:23', '2026-12-10 23:26:57');

-- Dumping structure for table malumate.users
CREATE TABLE IF NOT EXISTS `users` (
                                       `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
    `owner_id` bigint(20) unsigned NOT NULL,
    `worker_id` bigint(20) unsigned DEFAULT NULL,
    `name` varchar(150) NOT NULL,
    `role` enum('owner','manager','worker') NOT NULL,
    `phone` varchar(20) NOT NULL,
    `password` varchar(255) NOT NULL,
    `remember_token` varchar(100) DEFAULT NULL,
    `locale` enum('si','en') NOT NULL DEFAULT 'si',
    `is_active` tinyint(1) NOT NULL DEFAULT 1,
    `last_login_at` timestamp NULL DEFAULT NULL,
    `created_at` timestamp NULL DEFAULT NULL,
    `updated_at` timestamp NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_users_phone` (`phone`),
    UNIQUE KEY `uq_users_worker` (`worker_id`),
    KEY `idx_users_owner` (`owner_id`,`role`),
    CONSTRAINT `users_owner_id_foreign` FOREIGN KEY (`owner_id`) REFERENCES `owners` (`id`),
    CONSTRAINT `users_worker_id_foreign` FOREIGN KEY (`worker_id`) REFERENCES `workers` (`id`) ON DELETE SET NULL
    ) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table malumate.users: ~2 rows (approximately)
INSERT IGNORE INTO `users` (`id`, `owner_id`, `worker_id`, `name`, `role`, `phone`, `password`, `remember_token`, `locale`, `is_active`, `last_login_at`, `created_at`, `updated_at`) VALUES
	(1, 1, 6, 'අජිත් ', 'owner', '0711798532', '$2a$12$eRDoQkipqM/Rl9znLWcqAeYgwXnHXfGZGBUrvx3adMv8s7KFe0y4W', '8VMVN85ix0f4vcnTdy7QSH8XavQOQSOM0DPzQTLfg1rXCHStg9qHYGa4gjPB', 'si', 1, '2026-12-10 21:14:01', '2026-12-10 08:31:55', '2026-12-10 21:14:01'),
	(2, 2, 7, 'මදුශාන් ', 'owner', '0714833745', '$2a$12$eRDoQkipqM/Rl9znLWcqAeYgwXnHXfGZGBUrvx3adMv8s7KFe0y4W', NULL, 'en', 1, '2026-12-11 04:16:18', '2026-12-11 04:16:21', '2026-12-11 04:16:22');

-- Dumping structure for table malumate.worker_advances
CREATE TABLE IF NOT EXISTS `worker_advances` (
                                                 `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
    `owner_id` bigint(20) unsigned NOT NULL,
    `worker_id` bigint(20) unsigned NOT NULL,
    `trip_id` bigint(20) unsigned DEFAULT NULL,
    `amount` decimal(14,2) NOT NULL,
    `given_on` date NOT NULL,
    `note` varchar(255) DEFAULT NULL,
    `status` enum('OPEN','PARTIAL','RECOVERED','WRITTEN_OFF') NOT NULL DEFAULT 'OPEN',
    `created_by` bigint(20) unsigned NOT NULL,
    `created_at` timestamp NULL DEFAULT NULL,
    `updated_at` timestamp NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    KEY `worker_advances_owner_id_foreign` (`owner_id`),
    KEY `worker_advances_worker_id_foreign` (`worker_id`),
    KEY `worker_advances_trip_id_foreign` (`trip_id`),
    KEY `worker_advances_created_by_foreign` (`created_by`),
    CONSTRAINT `worker_advances_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`),
    CONSTRAINT `worker_advances_owner_id_foreign` FOREIGN KEY (`owner_id`) REFERENCES `owners` (`id`),
    CONSTRAINT `worker_advances_trip_id_foreign` FOREIGN KEY (`trip_id`) REFERENCES `trips` (`id`),
    CONSTRAINT `worker_advances_worker_id_foreign` FOREIGN KEY (`worker_id`) REFERENCES `workers` (`id`)
    ) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table malumate.worker_advances: ~3 rows (approximately)
INSERT IGNORE INTO `worker_advances` (`id`, `owner_id`, `worker_id`, `trip_id`, `amount`, `given_on`, `note`, `status`, `created_by`, `created_at`, `updated_at`) VALUES
	(1, 1, 1, 4, 5000.00, '2026-11-11', NULL, 'RECOVERED', 1, '2026-12-10 23:19:57', '2026-12-10 23:26:57'),
	(2, 1, 5, 4, 5000.00, '2026-11-18', NULL, 'RECOVERED', 1, '2026-12-10 23:20:12', '2026-12-10 23:26:57'),
	(3, 1, 3, 4, 20000.00, '2026-11-04', NULL, 'PARTIAL', 1, '2026-12-10 23:20:28', '2026-12-10 23:26:57');

-- Dumping structure for table malumate.worker_documents
CREATE TABLE IF NOT EXISTS `worker_documents` (
                                                  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
    `worker_id` bigint(20) unsigned NOT NULL,
    `file_id` bigint(20) unsigned NOT NULL,
    `doc_type` enum('NIC_FRONT','NIC_BACK','PHOTO','OTHER') NOT NULL,
    `created_at` timestamp NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_worker_documents_file` (`file_id`),
    KEY `idx_worker_documents_worker` (`worker_id`,`doc_type`),
    CONSTRAINT `worker_documents_file_id_foreign` FOREIGN KEY (`file_id`) REFERENCES `files` (`id`),
    CONSTRAINT `worker_documents_worker_id_foreign` FOREIGN KEY (`worker_id`) REFERENCES `workers` (`id`) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table malumate.worker_documents: ~0 rows (approximately)

-- Dumping structure for table malumate.workers
CREATE TABLE IF NOT EXISTS `workers` (
                                         `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
    `owner_id` bigint(20) unsigned NOT NULL,
    `full_name` varchar(150) NOT NULL,
    `nickname` varchar(80) DEFAULT NULL,
    `nic_no` varchar(20) DEFAULT NULL,
    `phone` varchar(20) DEFAULT NULL,
    `address` varchar(255) DEFAULT NULL,
    `emergency_contact_name` varchar(150) DEFAULT NULL,
    `emergency_contact_phone` varchar(20) DEFAULT NULL,
    `default_role` enum('CAPTAIN','CREW') NOT NULL DEFAULT 'CREW',
    `joined_on` date DEFAULT NULL,
    `is_active` tinyint(1) NOT NULL DEFAULT 1,
    `deleted_at` timestamp NULL DEFAULT NULL,
    `created_at` timestamp NULL DEFAULT NULL,
    `updated_at` timestamp NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_workers_owner_nic` (`owner_id`,`nic_no`),
    CONSTRAINT `workers_owner_id_foreign` FOREIGN KEY (`owner_id`) REFERENCES `owners` (`id`)
    ) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table malumate.workers: ~7 rows (approximately)
INSERT IGNORE INTO `workers` (`id`, `owner_id`, `full_name`, `nickname`, `nic_no`, `phone`, `address`, `emergency_contact_name`, `emergency_contact_phone`, `default_role`, `joined_on`, `is_active`, `deleted_at`, `created_at`, `updated_at`) VALUES
	(1, 1, 'සුනිල් පෙරේරා', NULL, NULL, '0770000001', NULL, NULL, NULL, 'CAPTAIN', '2024-01-15', 1, NULL, '2026-12-10 08:31:55', '2026-12-10 08:31:55'),
	(2, 1, 'නිමල් ප්‍රනාන්දු', NULL, NULL, '0770000002', NULL, NULL, NULL, 'CREW', '2024-02-01', 1, NULL, '2026-12-10 08:31:55', '2026-12-10 08:31:55'),
	(3, 1, 'කමල් සිල්වා', NULL, NULL, '0770000003', NULL, NULL, NULL, 'CREW', '2024-03-10', 1, NULL, '2026-12-10 08:31:55', '2026-12-10 08:31:55'),
	(4, 1, 'රංජිත් ජයසිංහ', NULL, NULL, '0770000004', NULL, NULL, NULL, 'CREW', '2024-05-20', 1, NULL, '2026-12-10 08:31:55', '2026-12-10 08:31:55'),
	(5, 1, 'ලසන්ත ප්‍රේමසිරි', NULL, NULL, '0770000005', NULL, NULL, NULL, 'CREW', '2024-07-01', 1, NULL, '2026-12-10 08:31:55', '2026-12-10 08:31:55'),
	(6, 1, 'අජිත් ', NULL, NULL, '0711798532', NULL, NULL, NULL, 'CREW', '2026-12-11', 1, NULL, '2026-12-10 05:00:58', '2026-12-10 05:00:58'),
	(7, 2, 'මදුශාන් ', NULL, NULL, '0714833745', NULL, NULL, NULL, 'CAPTAIN', '2026-12-11', 1, NULL, '2026-12-11 04:15:57', '2026-12-11 04:15:57');

/*!40103 SET TIME_ZONE=IFNULL(@OLD_TIME_ZONE, 'system') */;
/*!40101 SET SQL_MODE=IFNULL(@OLD_SQL_MODE, '') */;
/*!40014 SET FOREIGN_KEY_CHECKS=IFNULL(@OLD_FOREIGN_KEY_CHECKS, 1) */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40111 SET SQL_NOTES=IFNULL(@OLD_SQL_NOTES, 1) */;
