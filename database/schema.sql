-- =========================================================
-- โครงสร้างฐานข้อมูล: ๙ ราชมงคลร่วมใจสืบสานวัฒนธรรมไทย ครั้งที่ ๑๗
-- Table Prefix: rmut17_
-- รองรับ MySQL 5.7+ / MariaDB 10.2+ (utf8mb4_unicode_ci)
-- =========================================================

-- หมายเหตุ: เลือกฐานข้อมูลเป้าหมายใน phpMyAdmin (เช่น offpre_std_sc_so) ก่อนกด Import
-- (สำหรับ localhost หากยังไม่มีฐานข้อมูล ให้สร้างชื่อ rmut17_cultural_festival แล้วเลือกก่อน Import)

SET NAMES utf8mb4;

-- 1. ผู้ดูแลระบบ (Whitelist อีเมล Google ผ่าน Firebase Auth)
CREATE TABLE IF NOT EXISTS `rmut17_admins` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `email` VARCHAR(190) NOT NULL,
  `name` VARCHAR(160) NOT NULL DEFAULT '',
  `firebase_uid` VARCHAR(128) DEFAULT NULL,
  `avatar_url` VARCHAR(500) DEFAULT NULL,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `last_login_at` DATETIME DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_rmut17_admins_email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. ประวัติการใช้งานหลังบ้าน
CREATE TABLE IF NOT EXISTS `rmut17_activity_logs` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `admin_id` INT UNSIGNED DEFAULT NULL,
  `admin_email` VARCHAR(190) DEFAULT NULL,
  `action` VARCHAR(60) NOT NULL,
  `entity` VARCHAR(60) NOT NULL,
  `entity_id` INT UNSIGNED DEFAULT NULL,
  `detail` VARCHAR(500) DEFAULT NULL,
  `ip_address` VARCHAR(45) DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_rmut17_logs_created` (`created_at`),
  CONSTRAINT `fk_rmut17_logs_admin` FOREIGN KEY (`admin_id`) REFERENCES `rmut17_admins`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3. ตั้งค่าทั่วไปของเว็บไซต์
CREATE TABLE IF NOT EXISTS `rmut17_settings` (
  `setting_key` VARCHAR(80) NOT NULL,
  `setting_value` TEXT DEFAULT NULL,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`setting_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 4. มหาวิทยาลัยเทคโนโลยีราชมงคลทั้ง ๙ แห่ง
CREATE TABLE IF NOT EXISTS `rmut17_universities` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `short_name` VARCHAR(100) NOT NULL,
  `full_name` VARCHAR(220) NOT NULL,
  `province` VARCHAR(100) NOT NULL,
  `logo_path` VARCHAR(255) DEFAULT NULL,
  `performance_order` TINYINT UNSIGNED DEFAULT NULL,
  `is_host` TINYINT(1) NOT NULL DEFAULT 0,
  `is_next_host` TINYINT(1) NOT NULL DEFAULT 0,
  `sort_order` TINYINT UNSIGNED NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 5. วันในกำหนดการ (๖ วัน)
CREATE TABLE IF NOT EXISTS `rmut17_schedule_days` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `event_date` DATE NOT NULL,
  `day_num_th` VARCHAR(10) NOT NULL,
  `month_th` VARCHAR(20) NOT NULL,
  `weekday_th` VARCHAR(30) NOT NULL,
  `is_highlight` TINYINT(1) NOT NULL DEFAULT 0,
  `sort_order` TINYINT UNSIGNED NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_rmut17_day_date` (`event_date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 6. รายการกิจกรรมในแต่ละวัน
CREATE TABLE IF NOT EXISTS `rmut17_schedule_items` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `day_id` INT UNSIGNED NOT NULL,
  `start_time` TIME NOT NULL,
  `end_time` TIME NOT NULL,
  `title` VARCHAR(300) NOT NULL,
  `venue` VARCHAR(220) NOT NULL DEFAULT '',
  `is_key` TINYINT(1) NOT NULL DEFAULT 0,
  `university_id` INT UNSIGNED DEFAULT NULL,
  `sort_order` SMALLINT UNSIGNED NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`),
  KEY `idx_rmut17_items_day` (`day_id`, `start_time`),
  CONSTRAINT `fk_rmut17_items_day` FOREIGN KEY (`day_id`) REFERENCES `rmut17_schedule_days`(`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_rmut17_items_uni` FOREIGN KEY (`university_id`) REFERENCES `rmut17_universities`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 7. ประเภทการประกวด
CREATE TABLE IF NOT EXISTS `rmut17_contest_categories` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `slug` VARCHAR(60) NOT NULL,
  `title` VARCHAR(200) NOT NULL,
  `schedule_label` VARCHAR(140) NOT NULL,
  `description` TEXT DEFAULT NULL,
  `sort_order` TINYINT UNSIGNED NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_rmut17_contest_slug` (`slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 8. รางวัลและถ้วยพระราชทาน
CREATE TABLE IF NOT EXISTS `rmut17_awards` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `category_id` INT UNSIGNED NOT NULL,
  `rank_order` TINYINT UNSIGNED NOT NULL DEFAULT 1,
  `award_group` VARCHAR(180) NOT NULL,
  `rank_label` VARCHAR(120) NOT NULL,
  `trophy_note` VARCHAR(160) DEFAULT NULL,
  `is_royal_trophy` TINYINT(1) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  KEY `idx_rmut17_awards_cat` (`category_id`),
  CONSTRAINT `fk_rmut17_awards_cat` FOREIGN KEY (`category_id`) REFERENCES `rmut17_contest_categories`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 9. ผลการประกวด
CREATE TABLE IF NOT EXISTS `rmut17_results` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `award_id` INT UNSIGNED NOT NULL,
  `university_id` INT UNSIGNED DEFAULT NULL,
  `performer_name` VARCHAR(200) DEFAULT NULL,
  `song_title` VARCHAR(200) DEFAULT NULL,
  `is_published` TINYINT(1) NOT NULL DEFAULT 0,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_rmut17_result_award` (`award_id`),
  CONSTRAINT `fk_rmut17_result_award` FOREIGN KEY (`award_id`) REFERENCES `rmut17_awards`(`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_rmut17_result_uni` FOREIGN KEY (`university_id`) REFERENCES `rmut17_universities`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 10. ข่าวประกาศ
CREATE TABLE IF NOT EXISTS `rmut17_news` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `title` VARCHAR(260) NOT NULL,
  `slug` VARCHAR(260) NOT NULL,
  `excerpt` VARCHAR(500) DEFAULT NULL,
  `body` MEDIUMTEXT DEFAULT NULL,
  `cover_path` VARCHAR(255) DEFAULT NULL,
  `is_sample` TINYINT(1) NOT NULL DEFAULT 0,
  `is_published` TINYINT(1) NOT NULL DEFAULT 1,
  `published_at` DATE NOT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_rmut17_news_slug` (`slug`),
  KEY `idx_rmut17_news_pub` (`is_published`, `published_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 11. เอกสารดาวน์โหลด
CREATE TABLE IF NOT EXISTS `rmut17_downloads` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `title` VARCHAR(220) NOT NULL,
  `file_path` VARCHAR(255) DEFAULT NULL,
  `file_type` VARCHAR(16) NOT NULL DEFAULT 'PDF',
  `note` VARCHAR(200) DEFAULT NULL,
  `sort_order` SMALLINT UNSIGNED NOT NULL DEFAULT 1,
  `is_published` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 12. การร่วมลงนามถวายพระพรชัยมงคล
CREATE TABLE IF NOT EXISTS `rmut17_royal_blessings` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `message_text` VARCHAR(400) NOT NULL,
  `signer_name` VARCHAR(160) NOT NULL,
  `affiliation` VARCHAR(160) NOT NULL,
  `ip_hash` CHAR(64) DEFAULT NULL,
  `is_visible` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_rmut17_blessings_vis` (`is_visible`, `created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- 13. ภาพสไลด์ Carousel ตัวอย่างกิจกรรม (หน้าแรก)
CREATE TABLE IF NOT EXISTS `rmut17_gallery_slides` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `title` VARCHAR(180) NOT NULL,
  `caption` VARCHAR(260) DEFAULT NULL,
  `image_path` VARCHAR(255) NOT NULL,
  `sort_order` SMALLINT UNSIGNED NOT NULL DEFAULT 1,
  `is_published` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
