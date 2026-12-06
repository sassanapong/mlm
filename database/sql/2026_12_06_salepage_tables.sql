-- SalePage : SQL อัพเดทโครงสร้างฐานข้อมูล (เทียบเท่า migration 2026_12_06_000001_create_salepage_tables)
-- รันครั้งเดียวต่อฐานข้อมูล

-- 1) หน้าขาย
CREATE TABLE `salepages` (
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

-- 2) บล็อกเนื้อหา
CREATE TABLE `salepage_blocks` (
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

-- 3) เซตโปรโมชัน
CREATE TABLE `salepage_offers` (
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

-- 4) สินค้าในเซต
CREATE TABLE `salepage_offer_items` (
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

-- 5) ตารางออเดอร์เดิม: เพิ่มคอลัมน์ออเดอร์จาก SalePage
--    order_source = member (เดิม) / salepage  ใช้แยก Type ในหน้ารายการคำสั่งซื้อ
ALTER TABLE `db_orders`
  ADD COLUMN `order_source` VARCHAR(20) NOT NULL DEFAULT 'member',
  ADD COLUMN `salepage_id` INT UNSIGNED NULL DEFAULT NULL,
  ADD COLUMN `salepage_offer_id` INT UNSIGNED NULL DEFAULT NULL,
  ADD COLUMN `ref_user_name` VARCHAR(100) NULL DEFAULT NULL,
  ADD COLUMN `offer_snapshot` TEXT NULL,
  ADD INDEX `db_orders_order_source_index` (`order_source`),
  ADD INDEX `db_orders_salepage_id_index` (`salepage_id`),
  ADD INDEX `db_orders_ref_user_name_index` (`ref_user_name`);

-- เพิ่มรูปแบบชำระ transfer (โอน/แนบสลิป)
ALTER TABLE `db_orders`
  MODIFY `pay_type` ENUM('e-wallet','payso','transfer') CHARACTER SET utf8mb3 COLLATE utf8mb3_general_ci DEFAULT 'e-wallet';

-- 6) (ไม่บังคับ) ถ้ารัน SQL นี้เองแล้ว ให้ลงบันทึกใน migrations
--    เพื่อไม่ให้ `php artisan migrate` ไปสร้างตาราง/คอลัมน์ซ้ำแล้วพัง
INSERT INTO `migrations` (`migration`, `batch`)
SELECT '2026_12_06_000001_create_salepage_tables', IFNULL(MAX(`batch`), 0) + 1
FROM `migrations`;
