-- โปรอัพ STAR : SQL อัพเดทโครงสร้างฐานข้อมูล (เทียบเท่า migration 2026_12_05_000001)
-- รันครั้งเดียวต่อฐานข้อมูล

-- 1) ฟิลด์ใหม่ในตารางสินค้า
--    promo_type  ชนิดโปร (เช่น star_upgrade) ว่าง = สินค้าปกติ
--    hold_days   จำนวนวันที่ถือสิทธิ์ได้หลังจ่ายเงินสำเร็จ (ใช้กับผู้ซื้อที่ถูกบังคับโฮ)
ALTER TABLE `products`
  ADD COLUMN `promo_type` VARCHAR(30) NULL DEFAULT NULL AFTER `status`,
  ADD COLUMN `hold_days` INT UNSIGNED NULL DEFAULT NULL AFTER `promo_type`;

-- 2) ตารางสิทธิ์โปรที่ซื้อเก็บไว้ (1 แถว = 1 สิทธิ์)
--    status: held = ถืออยู่ / used = ใช้แล้ว / expired = หมดอายุ
CREATE TABLE `promo_rights` (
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

-- 3) (ไม่บังคับ) ถ้ารัน SQL นี้เองแล้ว ให้ลงบันทึกใน migrations
--    เพื่อไม่ให้ `php artisan migrate` ไปสร้างคอลัมน์/ตารางซ้ำแล้วพัง
INSERT INTO `migrations` (`migration`, `batch`)
SELECT '2026_12_05_000001_add_promo_type_and_create_promo_rights', IFNULL(MAX(`batch`), 0) + 1
FROM `migrations`;
