-- SalePage: ข้อมูลติดต่อของสมาชิกผู้แชร์ (แสดงที่ footer หน้า /sp/{slug}?ref=รหัสสมาชิก)
CREATE TABLE `salepage_affiliates` (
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

INSERT INTO `migrations` (`migration`, `batch`) VALUES ('2026_12_06_000002_create_salepage_affiliates_table', (SELECT IFNULL(MAX(b.batch),0)+1 FROM (SELECT batch FROM `migrations`) b));
