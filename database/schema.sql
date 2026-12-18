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
  `code` VARCHAR(16) DEFAULT NULL,
  `short_name` VARCHAR(100) NOT NULL,
  `full_name` VARCHAR(220) NOT NULL,
  `province` VARCHAR(100) NOT NULL,
  `logo_path` VARCHAR(255) DEFAULT NULL,
  `color_hex` CHAR(7) DEFAULT NULL,
  `stamp_icon_path` VARCHAR(255) DEFAULT NULL,
  `host_contact_json` TEXT DEFAULT NULL,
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
  `photo_path` VARCHAR(255) DEFAULT NULL,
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

-- 14. ผู้ใช้งาน (Smart Pass / ผู้เข้าร่วมงาน / สตาฟ)
CREATE TABLE IF NOT EXISTS `rmut17_users` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `google_uid` VARCHAR(128) DEFAULT NULL,
  `email` VARCHAR(190) NOT NULL,
  `avatar_url` VARCHAR(500) DEFAULT NULL,
  `university_id` INT UNSIGNED DEFAULT NULL,
  `role` ENUM('GUEST','LEADER','PERFORMER','STAFF','ADMIN') NOT NULL DEFAULT 'GUEST',
  `full_name` VARCHAR(160) NOT NULL DEFAULT '',
  `nickname` VARCHAR(80) NOT NULL DEFAULT '',
  `faculty` VARCHAR(160) DEFAULT NULL,
  `bio` VARCHAR(300) DEFAULT NULL,
  `vibe_tags_json` TEXT DEFAULT NULL,
  `social_json` TEXT DEFAULT NULL,
  `is_public_contact` TINYINT(1) NOT NULL DEFAULT 1,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `last_login_at` DATETIME DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_rmut17_users_email` (`email`),
  KEY `idx_rmut17_users_google_uid` (`google_uid`),
  KEY `idx_rmut17_users_uni_role` (`university_id`, `role`),
  CONSTRAINT `fk_rmut17_users_uni` FOREIGN KEY (`university_id`) REFERENCES `rmut17_universities`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 15. บัตร Smart Pass (AD Card QR)
CREATE TABLE IF NOT EXISTS `rmut17_cards` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `qr_token` VARCHAR(32) NOT NULL,
  `card_serial` VARCHAR(40) DEFAULT NULL,
  `status` ENUM('UNCLAIMED','PRE_ASSIGNED','ACTIVE','LOST','REVOKED') NOT NULL DEFAULT 'UNCLAIMED',
  `card_type` ENUM('STANDARD','SPARE') NOT NULL DEFAULT 'STANDARD',
  `assigned_role` ENUM('LEADER','PERFORMER','STAFF','GUEST') NOT NULL DEFAULT 'PERFORMER',
  `university_id` INT UNSIGNED DEFAULT NULL,
  `preassigned_name` VARCHAR(160) DEFAULT NULL,
  `verify_code_hash` VARCHAR(255) DEFAULT NULL,
  `claimed_by_user_id` INT UNSIGNED DEFAULT NULL,
  `claimed_at` DATETIME DEFAULT NULL,
  `revoked_at` DATETIME DEFAULT NULL,
  `notes` VARCHAR(300) DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_rmut17_cards_token` (`qr_token`),
  UNIQUE KEY `uq_rmut17_cards_serial` (`card_serial`),
  KEY `idx_rmut17_cards_status` (`status`),
  KEY `idx_rmut17_cards_user` (`claimed_by_user_id`),
  CONSTRAINT `fk_rmut17_cards_uni` FOREIGN KEY (`university_id`) REFERENCES `rmut17_universities`(`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_rmut17_cards_user` FOREIGN KEY (`claimed_by_user_id`) REFERENCES `rmut17_users`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 16. การสแกนเชื่อมต่อเพื่อนข้าม มทร.
CREATE TABLE IF NOT EXISTS `rmut17_connections` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `scanner_user_id` INT UNSIGNED NOT NULL,
  `target_user_id` INT UNSIGNED NOT NULL,
  `scanned_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_rmut17_conn_pair` (`scanner_user_id`, `target_user_id`),
  KEY `idx_rmut17_conn_target` (`target_user_id`),
  CONSTRAINT `fk_rmut17_conn_scanner` FOREIGN KEY (`scanner_user_id`) REFERENCES `rmut17_users`(`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_rmut17_conn_target` FOREIGN KEY (`target_user_id`) REFERENCES `rmut17_users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 17. ตราประทับ 9 มทร. ของผู้ใช้
CREATE TABLE IF NOT EXISTS `rmut17_user_stamps` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NOT NULL,
  `university_id` INT UNSIGNED NOT NULL,
  `source` ENUM('SELF','SCAN','ADMIN') NOT NULL DEFAULT 'SCAN',
  `unlocked_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_rmut17_stamp_user_uni` (`user_id`, `university_id`),
  KEY `idx_rmut17_stamp_uni` (`university_id`),
  CONSTRAINT `fk_rmut17_stamp_user` FOREIGN KEY (`user_id`) REFERENCES `rmut17_users`(`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_rmut17_stamp_uni` FOREIGN KEY (`university_id`) REFERENCES `rmut17_universities`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 18. Vibe Tags
CREATE TABLE IF NOT EXISTS `rmut17_vibe_tags` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `slug` VARCHAR(50) NOT NULL,
  `label_th` VARCHAR(80) NOT NULL,
  `emoji` VARCHAR(16) NOT NULL DEFAULT '',
  `color_hex` CHAR(7) NOT NULL DEFAULT '#7C3AED',
  `sort_order` TINYINT UNSIGNED NOT NULL DEFAULT 1,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_rmut17_vibe_slug` (`slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 19. บันทึกมิตรภาพบนโปรไฟล์เพื่อน
CREATE TABLE IF NOT EXISTS `rmut17_friendship_notes` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `author_user_id` INT UNSIGNED NOT NULL,
  `target_user_id` INT UNSIGNED NOT NULL,
  `note_text` VARCHAR(400) NOT NULL,
  `is_visible` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_rmut17_fnotes_target` (`target_user_id`, `is_visible`, `created_at`),
  KEY `idx_rmut17_fnotes_author` (`author_user_id`),
  CONSTRAINT `fk_rmut17_fnotes_author` FOREIGN KEY (`author_user_id`) REFERENCES `rmut17_users`(`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_rmut17_fnotes_target` FOREIGN KEY (`target_user_id`) REFERENCES `rmut17_users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 20. กรอบรูป Photobooth
CREATE TABLE IF NOT EXISTS `rmut17_photobooth_frames` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `slug` VARCHAR(60) NOT NULL,
  `title` VARCHAR(140) NOT NULL,
  `layout_type` ENUM('SINGLE','FOUR_CUT') NOT NULL DEFAULT 'SINGLE',
  `unlock_rule` ENUM('FREE','STAMP_UNI','STAMP_COUNT') NOT NULL DEFAULT 'FREE',
  `unlock_university_id` INT UNSIGNED DEFAULT NULL,
  `unlock_stamp_count` TINYINT UNSIGNED DEFAULT NULL,
  `overlay_path` VARCHAR(255) DEFAULT NULL,
  `accent_color` CHAR(7) NOT NULL DEFAULT '#7C3AED',
  `sort_order` SMALLINT UNSIGNED NOT NULL DEFAULT 1,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_rmut17_frame_slug` (`slug`),
  KEY `idx_rmut17_frame_rule` (`unlock_rule`, `unlock_university_id`),
  CONSTRAINT `fk_rmut17_frame_uni` FOREIGN KEY (`unlock_university_id`) REFERENCES `rmut17_universities`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 21. รอบเช็กอินกิจกรรม
CREATE TABLE IF NOT EXISTS `rmut17_checkin_sessions` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `code` VARCHAR(40) NOT NULL,
  `title` VARCHAR(200) NOT NULL,
  `venue` VARCHAR(180) NOT NULL DEFAULT '',
  `starts_at` DATETIME DEFAULT NULL,
  `ends_at` DATETIME DEFAULT NULL,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_rmut17_csess_code` (`code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 22. บันทึกการเช็กอินโดยสตาฟ
CREATE TABLE IF NOT EXISTS `rmut17_checkins` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `session_id` INT UNSIGNED NOT NULL,
  `user_id` INT UNSIGNED NOT NULL,
  `staff_user_id` INT UNSIGNED DEFAULT NULL,
  `checked_in_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_rmut17_checkin_sess_user` (`session_id`, `user_id`),
  KEY `idx_rmut17_checkin_user` (`user_id`),
  CONSTRAINT `fk_rmut17_checkin_sess` FOREIGN KEY (`session_id`) REFERENCES `rmut17_checkin_sessions`(`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_rmut17_checkin_user` FOREIGN KEY (`user_id`) REFERENCES `rmut17_users`(`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_rmut17_checkin_staff` FOREIGN KEY (`staff_user_id`) REFERENCES `rmut17_users`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 23. ข้อมูลคู่มือเอาตัวรอดในงาน
CREATE TABLE IF NOT EXISTS `rmut17_survival_items` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `category` ENUM('WIFI','SHUTTLE','PLACE','EMERGENCY','MAP') NOT NULL,
  `title` VARCHAR(180) NOT NULL,
  `subtitle` VARCHAR(240) DEFAULT NULL,
  `detail` TEXT DEFAULT NULL,
  `meta_json` TEXT DEFAULT NULL,
  `sort_order` SMALLINT UNSIGNED NOT NULL DEFAULT 1,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`),
  KEY `idx_rmut17_surv_cat` (`category`, `is_active`, `sort_order`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 24. บอร์ดโน้ตแปะความทรงจำ
CREATE TABLE IF NOT EXISTS `rmut17_sticky_notes` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED DEFAULT NULL,
  `author_name` VARCHAR(80) NOT NULL DEFAULT 'ผู้ร่วมงาน',
  `university_id` INT UNSIGNED DEFAULT NULL,
  `message` VARCHAR(280) NOT NULL,
  `color_theme` VARCHAR(20) NOT NULL DEFAULT 'amber',
  `is_pinned` TINYINT(1) NOT NULL DEFAULT 0,
  `is_visible` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_rmut17_sticky_vis` (`is_visible`, `is_pinned`, `created_at`),
  CONSTRAINT `fk_rmut17_sticky_user` FOREIGN KEY (`user_id`) REFERENCES `rmut17_users`(`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_rmut17_sticky_uni` FOREIGN KEY (`university_id`) REFERENCES `rmut17_universities`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 25. แจ้งของหาย / เก็บได้
CREATE TABLE IF NOT EXISTS `rmut17_lost_found_items` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `item_type` ENUM('LOST','FOUND') NOT NULL DEFAULT 'LOST',
  `title` VARCHAR(180) NOT NULL,
  `description` VARCHAR(500) NOT NULL,
  `location` VARCHAR(180) DEFAULT NULL,
  `contact_info` VARCHAR(180) DEFAULT NULL,
  `photo_path` VARCHAR(255) DEFAULT NULL,
  `status` ENUM('OPEN','RESOLVED') NOT NULL DEFAULT 'OPEN',
  `reporter_user_id` INT UNSIGNED DEFAULT NULL,
  `resolved_at` DATETIME DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_rmut17_lf_status` (`status`, `item_type`, `created_at`),
  CONSTRAINT `fk_rmut17_lf_user` FOREIGN KEY (`reporter_user_id`) REFERENCES `rmut17_users`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 26. จำกัดอัตราการส่งคำขอ
CREATE TABLE IF NOT EXISTS `rmut17_rate_limits` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `action_key` VARCHAR(80) NOT NULL,
  `identifier` VARCHAR(128) NOT NULL,
  `hits` INT UNSIGNED NOT NULL DEFAULT 1,
  `window_start` DATETIME NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_rmut17_rl_key_id` (`action_key`, `identifier`),
  KEY `idx_rmut17_rl_window` (`window_start`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
