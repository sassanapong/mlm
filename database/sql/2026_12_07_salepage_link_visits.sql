-- SalePage: ประวัติการคลิก/เข้าชมลิงก์แชร์ของสมาชิก (ช่องทางที่คนเข้ามา)
CREATE TABLE `salepage_link_visits` (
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

INSERT INTO `migrations` (`migration`, `batch`) VALUES ('2026_12_07_000001_create_salepage_link_visits_table', (SELECT IFNULL(MAX(b.batch),0)+1 FROM (SELECT batch FROM `migrations`) b));
