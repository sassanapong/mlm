/* SalePage + Affiliate + promo STAR: run once, safe to re-run. No -- comments so it still works if line breaks are lost when pasting. Back up first. */
SET @s = IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'products' AND COLUMN_NAME = 'promo_type') = 0, "ALTER TABLE `products` ADD COLUMN `promo_type` VARCHAR(30) NULL DEFAULT NULL AFTER `status`, ADD COLUMN `hold_days` INT UNSIGNED NULL DEFAULT NULL AFTER `promo_type`", 'SELECT 1');
PREPARE st FROM @s;
EXECUTE st;
DEALLOCATE PREPARE st;
CREATE TABLE IF NOT EXISTS `promo_rights` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `owner_user_name` VARCHAR(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `product_id` INT UNSIGNED NOT NULL,
  `promo_type` VARCHAR(30) COLLATE utf8mb4_unicode_ci NOT NULL,
  `source_code_order` VARCHAR(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `status` VARCHAR(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'held',
  `expire_at` DATETIME NOT NULL,
  `used_for_user_name` VARCHAR(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `used_code_order` VARCHAR(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `used_at` DATETIME DEFAULT NULL,
  `created_at` TIMESTAMP NULL DEFAULT NULL,
  `updated_at` TIMESTAMP NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `promo_rights_owner_user_name_status_index` (`owner_user_name`, `status`),
  KEY `promo_rights_source_code_order_index` (`source_code_order`),
  KEY `promo_rights_expire_at_index` (`expire_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
INSERT INTO `migrations` (`migration`, `batch`) SELECT * FROM (SELECT '2026_12_05_000001_add_promo_type_and_create_promo_rights' AS `migration`, (SELECT IFNULL(MAX(m.`batch`), 0) + 1 FROM `migrations` m) AS `batch`) t WHERE NOT EXISTS (SELECT 1 FROM `migrations` x WHERE x.`migration` = '2026_12_05_000001_add_promo_type_and_create_promo_rights');
CREATE TABLE IF NOT EXISTS `salepages` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `slug` VARCHAR(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `status` VARCHAR(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'draft',
  `cta_text` VARCHAR(50) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'ดูโปรโมชัน',
  `og_title` VARCHAR(150) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `og_image` VARCHAR(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `start_at` DATETIME DEFAULT NULL,
  `end_at` DATETIME DEFAULT NULL,
  `published_at` DATETIME DEFAULT NULL,
  `visit_count` INT UNSIGNED NOT NULL DEFAULT 0,
  `created_by` VARCHAR(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` TIMESTAMP NULL DEFAULT NULL,
  `updated_at` TIMESTAMP NULL DEFAULT NULL,
  `deleted_at` TIMESTAMP NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `salepages_slug_unique` (`slug`),
  KEY `salepages_status_index` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS `salepage_blocks` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `salepage_id` INT UNSIGNED NOT NULL,
  `type` VARCHAR(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `sort` SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  `data` LONGTEXT COLLATE utf8mb4_unicode_ci,
  `created_at` TIMESTAMP NULL DEFAULT NULL,
  `updated_at` TIMESTAMP NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `salepage_blocks_salepage_id_sort_index` (`salepage_id`, `sort`),
  CONSTRAINT `salepage_blocks_salepage_id_foreign` FOREIGN KEY (`salepage_id`) REFERENCES `salepages` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS `salepage_offers` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `salepage_id` INT UNSIGNED NOT NULL,
  `name` VARCHAR(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `badge` VARCHAR(30) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `image` VARCHAR(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `price` DECIMAL(10,2) NOT NULL,
  `ship_mode` VARCHAR(10) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'flat',
  `ship_fee` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `sort` SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` TIMESTAMP NULL DEFAULT NULL,
  `updated_at` TIMESTAMP NULL DEFAULT NULL,
  `deleted_at` TIMESTAMP NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `salepage_offers_salepage_id_sort_index` (`salepage_id`, `sort`),
  CONSTRAINT `salepage_offers_salepage_id_foreign` FOREIGN KEY (`salepage_id`) REFERENCES `salepages` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS `salepage_offer_items` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `offer_id` INT UNSIGNED NOT NULL,
  `product_id` INT UNSIGNED NOT NULL,
  `qty` INT UNSIGNED NOT NULL DEFAULT 1,
  `created_at` TIMESTAMP NULL DEFAULT NULL,
  `updated_at` TIMESTAMP NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `salepage_offer_items_offer_id_index` (`offer_id`),
  KEY `salepage_offer_items_product_id_index` (`product_id`),
  CONSTRAINT `salepage_offer_items_offer_id_foreign` FOREIGN KEY (`offer_id`) REFERENCES `salepage_offers` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
SET @s = IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'db_orders' AND COLUMN_NAME = 'order_source') = 0, "ALTER TABLE `db_orders` ADD COLUMN `order_source` VARCHAR(20) NOT NULL DEFAULT 'member', ADD COLUMN `salepage_id` INT UNSIGNED NULL DEFAULT NULL, ADD COLUMN `salepage_offer_id` INT UNSIGNED NULL DEFAULT NULL, ADD COLUMN `ref_user_name` VARCHAR(100) NULL DEFAULT NULL, ADD COLUMN `offer_snapshot` TEXT NULL, ADD INDEX `db_orders_order_source_index` (`order_source`), ADD INDEX `db_orders_salepage_id_index` (`salepage_id`), ADD INDEX `db_orders_ref_user_name_index` (`ref_user_name`)", 'SELECT 1');
PREPARE st FROM @s;
EXECUTE st;
DEALLOCATE PREPARE st;
ALTER TABLE `db_orders` MODIFY `pay_type` ENUM('e-wallet','payso','transfer') CHARACTER SET utf8mb3 COLLATE utf8mb3_general_ci DEFAULT 'e-wallet';
INSERT INTO `migrations` (`migration`, `batch`) SELECT * FROM (SELECT '2026_12_06_000001_create_salepage_tables' AS `migration`, (SELECT IFNULL(MAX(m.`batch`), 0) + 1 FROM `migrations` m) AS `batch`) t WHERE NOT EXISTS (SELECT 1 FROM `migrations` x WHERE x.`migration` = '2026_12_06_000001_create_salepage_tables');
CREATE TABLE IF NOT EXISTS `salepage_affiliates` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `user_name` varchar(200) NOT NULL,
  `display_name` varchar(100) DEFAULT NULL,
  `phone` varchar(30) DEFAULT NULL,
  `line_id` varchar(60) DEFAULT NULL,
  `note` varchar(150) DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `salepage_affiliates_user_name_unique` (`user_name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
INSERT INTO `migrations` (`migration`, `batch`) SELECT * FROM (SELECT '2026_12_06_000002_create_salepage_affiliates_table' AS `migration`, (SELECT IFNULL(MAX(m.`batch`), 0) + 1 FROM `migrations` m) AS `batch`) t WHERE NOT EXISTS (SELECT 1 FROM `migrations` x WHERE x.`migration` = '2026_12_06_000002_create_salepage_affiliates_table');
CREATE TABLE IF NOT EXISTS `salepage_link_visits` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `salepage_id` bigint unsigned NOT NULL,
  `ref_user_name` varchar(200) NOT NULL,
  `visitor_id` varchar(40) NOT NULL,
  `channel` varchar(20) NOT NULL,
  `src` varchar(40) DEFAULT NULL,
  `referrer_host` varchar(100) DEFAULT NULL,
  `device` varchar(10) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `salepage_link_visits_ref_user_name_created_at_index` (`ref_user_name`,`created_at`),
  KEY `salepage_link_visits_salepage_id_index` (`salepage_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
INSERT INTO `migrations` (`migration`, `batch`) SELECT * FROM (SELECT '2026_12_07_000001_create_salepage_link_visits_table' AS `migration`, (SELECT IFNULL(MAX(m.`batch`), 0) + 1 FROM `migrations` m) AS `batch`) t WHERE NOT EXISTS (SELECT 1 FROM `migrations` x WHERE x.`migration` = '2026_12_07_000001_create_salepage_link_visits_table');
SET @s = IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'salepage_affiliates' AND COLUMN_NAME = 'show_phone') = 0, "ALTER TABLE `salepage_affiliates` ADD COLUMN `show_phone` TINYINT(1) NOT NULL DEFAULT 1 AFTER `phone`", "SELECT 1");
PREPARE st FROM @s;
EXECUTE st;
DEALLOCATE PREPARE st;
SET @s = IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'salepage_affiliates' AND COLUMN_NAME = 'line_url') = 0, "ALTER TABLE `salepage_affiliates` ADD COLUMN `line_url` VARCHAR(255) NULL DEFAULT NULL AFTER `line_id`", "SELECT 1");
PREPARE st FROM @s;
EXECUTE st;
DEALLOCATE PREPARE st;
INSERT INTO `migrations` (`migration`, `batch`) SELECT * FROM (SELECT '2026_12_11_000001_add_show_phone_line_url_to_salepage_affiliates' AS `migration`, (SELECT IFNULL(MAX(m.`batch`), 0) + 1 FROM `migrations` m) AS `batch`) t WHERE NOT EXISTS (SELECT 1 FROM `migrations` x WHERE x.`migration` = '2026_12_11_000001_add_show_phone_line_url_to_salepage_affiliates');
CREATE TABLE IF NOT EXISTS `salepage_settings` (
  `key` VARCHAR(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `value` VARCHAR(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` TIMESTAMP NULL DEFAULT NULL,
  `updated_at` TIMESTAMP NULL DEFAULT NULL,
  PRIMARY KEY (`key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
INSERT INTO `migrations` (`migration`, `batch`) SELECT * FROM (SELECT '2026_12_14_000001_create_salepage_settings_table' AS `migration`, (SELECT IFNULL(MAX(m.`batch`), 0) + 1 FROM `migrations` m) AS `batch`) t WHERE NOT EXISTS (SELECT 1 FROM `migrations` x WHERE x.`migration` = '2026_12_14_000001_create_salepage_settings_table');
CREATE TABLE IF NOT EXISTS `salepage_groups` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `category_id` INT UNSIGNED NOT NULL,
  `name` VARCHAR(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `sort` INT UNSIGNED NOT NULL DEFAULT 0,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` TIMESTAMP NULL DEFAULT NULL,
  `updated_at` TIMESTAMP NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `salepage_groups_category_id_index` (`category_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
SET @s = IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'salepages' AND COLUMN_NAME = 'category_id') = 0, "ALTER TABLE `salepages` ADD COLUMN `category_id` INT UNSIGNED NULL DEFAULT NULL, ADD INDEX `salepages_category_id_index` (`category_id`)", "SELECT 1");
PREPARE st FROM @s;
EXECUTE st;
DEALLOCATE PREPARE st;
SET @s = IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'salepages' AND COLUMN_NAME = 'group_id') = 0, "ALTER TABLE `salepages` ADD COLUMN `group_id` INT UNSIGNED NULL DEFAULT NULL, ADD INDEX `salepages_group_id_index` (`group_id`)", "SELECT 1");
PREPARE st FROM @s;
EXECUTE st;
DEALLOCATE PREPARE st;
INSERT INTO `migrations` (`migration`, `batch`) SELECT * FROM (SELECT '2026_12_14_000002_create_salepage_groups_and_page_category' AS `migration`, (SELECT IFNULL(MAX(m.`batch`), 0) + 1 FROM `migrations` m) AS `batch`) t WHERE NOT EXISTS (SELECT 1 FROM `migrations` x WHERE x.`migration` = '2026_12_14_000002_create_salepage_groups_and_page_category');

SET @s = IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'salepage_offers' AND COLUMN_NAME = 'pv') = 0, "ALTER TABLE `salepage_offers` ADD COLUMN `pv` INT UNSIGNED NULL DEFAULT NULL AFTER `price`", "SELECT 1"); PREPARE st FROM @s; EXECUTE st; DEALLOCATE PREPARE st;
INSERT INTO `migrations` (`migration`, `batch`) SELECT * FROM (SELECT '2026_12_25_000001_add_pv_to_salepage_offers' AS `migration`, (SELECT IFNULL(MAX(m.`batch`), 0) + 1 FROM `migrations` m) AS `batch`) t WHERE NOT EXISTS (SELECT 1 FROM `migrations` x WHERE x.`migration` = '2026_12_25_000001_add_pv_to_salepage_offers');
