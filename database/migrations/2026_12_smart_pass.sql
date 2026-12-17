-- =========================================================
-- Migration: 2026_12_smart_pass.sql
-- Smart Pass, Stamp Passport, Photobooth, Check-in & Boards
-- Table Prefix: rmut17_
-- =========================================================

SET NAMES utf8mb4;

-- 1. ขยายตาราง rmut17_universities เพิ่มรหัส สีประจำ มทร. ไอคอนตราประทับ และข้อมูลติดต่อเจ้าภาพ/รถรับส่ง
ALTER TABLE `rmut17_universities`
  ADD COLUMN IF NOT EXISTS `code` VARCHAR(16) DEFAULT NULL AFTER `id`,
  ADD COLUMN IF NOT EXISTS `color_hex` CHAR(7) DEFAULT NULL AFTER `logo_path`,
  ADD COLUMN IF NOT EXISTS `stamp_icon_path` VARCHAR(255) DEFAULT NULL AFTER `color_hex`,
  ADD COLUMN IF NOT EXISTS `host_contact_json` TEXT DEFAULT NULL AFTER `stamp_icon_path`;

-- 2. ตารางผู้ใช้งาน (ผู้เข้าร่วมงาน / ตัวแทน / สตาฟ / ผู้เยี่ยมชม)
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

-- 3. ตารางบัตร Smart Pass (AD Card QR)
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

-- 4. ตารางการสแกนเชื่อมต่อเพื่อนข้าม มทร.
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

-- 5. ตารางตราประทับ 9 มทร. ของผู้ใช้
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

-- 6. ตาราง Vibe Tags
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

-- 7. ตารางบันทึกมิตรภาพบนโปรไฟล์เพื่อน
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

-- 8. ตารางกรอบรูป Photobooth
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

-- 9. ตารางรอบเช็กอินกิจกรรม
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

-- 10. ตารางบันทึกการเช็กอินโดยสตาฟ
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

-- 11. ตารางข้อมูลคู่มือเอาตัวรอดในงาน (Wi-Fi, รถรับส่ง, สถานที่, ฉุกเฉิน, แผนที่)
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

-- 12. ตารางบอร์ดโน้ตแปะความทรงจำ (Sticky Notes)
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

-- 13. ตารางแจ้งของหาย / เก็บได้ (Lost & Found)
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

-- 14. ตารางจำกัดอัตราการส่งคำขอ (Rate Limits)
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

-- =========================================================
-- SEED DATA
-- =========================================================

-- อัปเดต 9 มทร. (code, color_hex, stamp_icon_path, host_contact_json)
UPDATE `rmut17_universities` SET
  `code` = 'RMUTP',
  `color_hex` = '#7C3AED',
  `stamp_icon_path` = 'assets/img/stamps/rmutp.svg',
  `host_contact_json` = '{"coordinator":"พี่ต้น กองพัฒน์ มทร.พระนคร","phone":"081-901-1701","line":"@rmutp_host17","van_driver":"พี่สมชาย (รถตู้เจ้าภาพ 1)","van_phone":"089-111-1701","hotel":"โรงแรมรอยัล รัตนโกสินทร์"}'
WHERE `id` = 1;

UPDATE `rmut17_universities` SET
  `code` = 'RMUTK',
  `color_hex` = '#16A34A',
  `stamp_icon_path` = 'assets/img/stamps/rmutk.svg',
  `host_contact_json` = '{"coordinator":"พี่บอส องค์การนักศึกษา มทร.กรุงเทพ","phone":"081-902-1702","line":"@rmutk_team","van_driver":"พี่วิชัย (รถตู้ 2)","van_phone":"089-222-1702","hotel":"โรงแรมบ้านวังหลัง"}'
WHERE `id` = 2;

UPDATE `rmut17_universities` SET
  `code` = 'RMUTTO',
  `color_hex` = '#EA580C',
  `stamp_icon_path` = 'assets/img/stamps/rmutto.svg',
  `host_contact_json` = '{"coordinator":"พี่ฟ้า สภานักศึกษา มทร.ตะวันออก","phone":"081-903-1703","line":"@rmutto_east","van_driver":"พี่เอก (รถตู้ 3)","van_phone":"089-333-1703","hotel":"โรงแรมปรินซ์ พาเลซ"}'
WHERE `id` = 3;

UPDATE `rmut17_universities` SET
  `code` = 'RMUTT',
  `color_hex` = '#2563EB',
  `stamp_icon_path` = 'assets/img/stamps/rmutt.svg',
  `host_contact_json` = '{"coordinator":"พี่เจมส์ กองพัฒน์ มทร.ธัญบุรี","phone":"081-904-1704","line":"@rmutt_cult","van_driver":"พี่นพ (รถตู้ 4)","van_phone":"089-444-1704","hotel":"โรงแรมรอยัล รัตนโกสินทร์"}'
WHERE `id` = 4;

UPDATE `rmut17_universities` SET
  `code` = 'RMUTR',
  `color_hex` = '#DC2626',
  `stamp_icon_path` = 'assets/img/stamps/rmutr.svg',
  `host_contact_json` = '{"coordinator":"พี่แพรว องค์การนักศึกษา มทร.รัตนโกสินทร์","phone":"081-905-1705","line":"@rmutr_17","van_driver":"พี่เก่ง (รถตู้ 5)","van_phone":"089-555-1705","hotel":"โรงแรมนูโว ซิตี้"}'
WHERE `id` = 5;

UPDATE `rmut17_universities` SET
  `code` = 'RMUTSB',
  `color_hex` = '#D97706',
  `stamp_icon_path` = 'assets/img/stamps/rmutsb.svg',
  `host_contact_json` = '{"coordinator":"พี่โอม สภานักศึกษา มทร.สุวรรณภูมิ","phone":"081-906-1706","line":"@rmutsb_team","van_driver":"พี่ศักดิ์ (รถตู้ 6)","van_phone":"089-666-1706","hotel":"โรงแรมปรินซ์ พาเลซ"}'
WHERE `id` = 6;

UPDATE `rmut17_universities` SET
  `code` = 'RMUTL',
  `color_hex` = '#0D9488',
  `stamp_icon_path` = 'assets/img/stamps/rmutl.svg',
  `host_contact_json` = '{"coordinator":"พี่เหนือ คณะทำงาน มทร.ล้านนา","phone":"081-907-1707","line":"@rmutl_lanna","van_driver":"พี่คำ (รถตู้ 7)","van_phone":"089-777-1707","hotel":"โรงแรมนูโว ซิตี้"}'
WHERE `id` = 7;

UPDATE `rmut17_universities` SET
  `code` = 'RMUTI',
  `color_hex` = '#DB2777',
  `stamp_icon_path` = 'assets/img/stamps/rmuti.svg',
  `host_contact_json` = '{"coordinator":"พี่ข้าวปุ้น องค์การนักศึกษา มทร.อีสาน","phone":"081-908-1708","line":"@rmuti_isan","van_driver":"พี่บอย (รถตู้ 8)","van_phone":"089-888-1708","hotel":"โรงแรมรอยัล รัตนโกสินทร์"}'
WHERE `id` = 8;

UPDATE `rmut17_universities` SET
  `code` = 'RMUTSV',
  `color_hex` = '#0284C7',
  `stamp_icon_path` = 'assets/img/stamps/rmutsv.svg',
  `host_contact_json` = '{"coordinator":"พี่อันดา สภานักศึกษา มทร.ศรีวิชัย","phone":"081-909-1709","line":"@rmutsv_south","van_driver":"พี่บัง (รถตู้ 9)","van_phone":"089-999-1709","hotel":"โรงแรมบ้านวังหลัง"}'
WHERE `id` = 9;

-- Vibe Tags 8 รายการ
INSERT IGNORE INTO `rmut17_vibe_tags` (`id`, `slug`, `label_th`, `emoji`, `color_hex`, `sort_order`, `is_active`) VALUES
(1, 'singer', 'สายร้องลูกทุ่ง', '🎤', '#DB2777', 1, 1),
(2, 'dancer', 'สายแดนซ์หางเครื่อง', '💃', '#EA580C', 2, 1),
(3, 'thai-culture', 'รักษ์วัฒนธรรมไทย', '🪷', '#D97706', 3, 1),
(4, 'leader', 'สภา/องค์การนักศึกษา', '🏛️', '#7C3AED', 4, 1),
(5, 'photographer', 'สายถ่ายรูป/คอนเทนต์', '📸', '#0284C7', 5, 1),
(6, 'foodie', 'สายกิน/ตะลุยกรุง', '🍜', '#16A34A', 6, 1),
(7, 'friendly', 'เฟรนด์ลี่ชวนคุยได้', '🤝', '#0D9488', 7, 1),
(8, 'backstage', 'ทีมเบื้องหลัง/สตาฟ', '🎧', '#2563EB', 8, 1);

-- Photobooth Frames 22 รายการ (2 ฟรี + 18 ประจำ มทร. + 2 ลับ)
INSERT IGNORE INTO `rmut17_photobooth_frames`
(`id`, `slug`, `title`, `layout_type`, `unlock_rule`, `unlock_university_id`, `unlock_stamp_count`, `overlay_path`, `accent_color`, `sort_order`, `is_active`) VALUES
(1, 'event-free-single', '๙ ราชมงคล ครั้งที่ ๑๗ (เดี่ยว)', 'SINGLE', 'FREE', NULL, NULL, NULL, '#7C3AED', 1, 1),
(2, 'event-free-4cut', '๙ ราชมงคล ครั้งที่ ๑๗ (4-Cut)', 'FOUR_CUT', 'FREE', NULL, NULL, NULL, '#D97706', 2, 1),
(3, 'rmutp-single', 'มทร.พระนคร เจ้าภาพ (เดี่ยว)', 'SINGLE', 'STAMP_UNI', 1, NULL, NULL, '#7C3AED', 3, 1),
(4, 'rmutp-4cut', 'มทร.พระนคร เจ้าภาพ (4-Cut)', 'FOUR_CUT', 'STAMP_UNI', 1, NULL, NULL, '#7C3AED', 4, 1),
(5, 'rmutk-single', 'มทร.กรุงเทพ (เดี่ยว)', 'SINGLE', 'STAMP_UNI', 2, NULL, NULL, '#16A34A', 5, 1),
(6, 'rmutk-4cut', 'มทร.กรุงเทพ (4-Cut)', 'FOUR_CUT', 'STAMP_UNI', 2, NULL, NULL, '#16A34A', 6, 1),
(7, 'rmutto-single', 'มทร.ตะวันออก (เดี่ยว)', 'SINGLE', 'STAMP_UNI', 3, NULL, NULL, '#EA580C', 7, 1),
(8, 'rmutto-4cut', 'มทร.ตะวันออก (4-Cut)', 'FOUR_CUT', 'STAMP_UNI', 3, NULL, NULL, '#EA580C', 8, 1),
(9, 'rmutt-single', 'มทร.ธัญบุรี (เดี่ยว)', 'SINGLE', 'STAMP_UNI', 4, NULL, NULL, '#2563EB', 9, 1),
(10, 'rmutt-4cut', 'มทร.ธัญบุรี (4-Cut)', 'FOUR_CUT', 'STAMP_UNI', 4, NULL, NULL, '#2563EB', 10, 1),
(11, 'rmutr-single', 'มทร.รัตนโกสินทร์ (เดี่ยว)', 'SINGLE', 'STAMP_UNI', 5, NULL, NULL, '#DC2626', 11, 1),
(12, 'rmutr-4cut', 'มทร.รัตนโกสินทร์ (4-Cut)', 'FOUR_CUT', 'STAMP_UNI', 5, NULL, NULL, '#DC2626', 12, 1),
(13, 'rmutsb-single', 'มทร.สุวรรณภูมิ (เดี่ยว)', 'SINGLE', 'STAMP_UNI', 6, NULL, NULL, '#D97706', 13, 1),
(14, 'rmutsb-4cut', 'มทร.สุวรรณภูมิ (4-Cut)', 'FOUR_CUT', 'STAMP_UNI', 6, NULL, NULL, '#D97706', 14, 1),
(15, 'rmutl-single', 'มทร.ล้านนา (เดี่ยว)', 'SINGLE', 'STAMP_UNI', 7, NULL, NULL, '#0D9488', 15, 1),
(16, 'rmutl-4cut', 'มทร.ล้านนา (4-Cut)', 'FOUR_CUT', 'STAMP_UNI', 7, NULL, NULL, '#0D9488', 16, 1),
(17, 'rmuti-single', 'มทร.อีสาน (เดี่ยว)', 'SINGLE', 'STAMP_UNI', 8, NULL, NULL, '#DB2777', 17, 1),
(18, 'rmuti-4cut', 'มทร.อีสาน (4-Cut)', 'FOUR_CUT', 'STAMP_UNI', 8, NULL, NULL, '#DB2777', 18, 1),
(19, 'rmutsv-single', 'มทร.ศรีวิชัย (เดี่ยว)', 'SINGLE', 'STAMP_UNI', 9, NULL, NULL, '#0284C7', 19, 1),
(20, 'rmutsv-4cut', 'มทร.ศรีวิชัย (4-Cut)', 'FOUR_CUT', 'STAMP_UNI', 9, NULL, NULL, '#0284C7', 20, 1),
(21, 'secret-5-stamps', 'กรอบลับ: มิตรภาพ ๕ ราชมงคล', 'FOUR_CUT', 'STAMP_COUNT', NULL, 5, NULL, '#B45309', 21, 1),
(22, 'secret-9-stamps', 'กรอบทองตำนาน: ครบทั้ง ๙ ราชมงคล', 'FOUR_CUT', 'STAMP_COUNT', NULL, 9, NULL, '#EAB308', 22, 1);

-- รอบเช็กอิน 4 รอบหลัก
INSERT IGNORE INTO `rmut17_checkin_sessions` (`id`, `code`, `title`, `venue`, `starts_at`, `ends_at`, `is_active`) VALUES
(1, 'REG-DAY1', 'ลงทะเบียนรับ AD Card และเสื้อโครงการ', 'มทร.พระนคร ศูนย์เทเวศร์', '2027-03-31 12:30:00', '2027-03-31 17:00:00', 1),
(2, 'SEM-DAY2', 'พิธีเปิดสัมมนาและลงนาม MOA ๙ มทร.', 'ศูนย์โชติเวช ชั้น ๔', '2027-04-01 08:30:00', '2027-04-01 17:00:00', 1),
(3, 'OPEN-DAY3', 'พิธีถวายพระพรฯ และพิธีเปิดคืนวัฒนธรรม ๙ ราชมงคล', 'ลานคนเมือง ศาลาว่าการ กทม.', '2027-04-02 17:00:00', '2027-04-02 22:00:00', 1),
(4, 'CONTEST-FINALE', 'การประกวดขับร้องเพลงลูกทุ่ง รอบชิงชนะเลิศ', 'ลานคนเมือง ศาลาว่าการ กทม.', '2027-04-04 17:00:00', '2027-04-04 22:30:00', 1);

-- คู่มือเอาตัวรอดในงาน (WIFI, SHUTTLE, PLACE, EMERGENCY, MAP)
INSERT IGNORE INTO `rmut17_survival_items` (`id`, `category`, `title`, `subtitle`, `detail`, `meta_json`, `sort_order`, `is_active`) VALUES
(1, 'WIFI', 'RMUTP-Cultural17-Guest', 'รหัสผ่าน: rmutp2570', 'ใช้งานได้บริเวณอาคารกิจการนักศึกษา ศูนย์เทเวศร์ และศูนย์โชติเวช ชั้น ๔', '{"ssid":"RMUTP-Cultural17-Guest","pass":"rmutp2570"}', 1, 1),
(2, 'SHUTTLE', 'รถตู้รับ–ส่ง ศูนย์เทเวศร์ ⇄ ลานคนเมือง', 'ออกทุกๆ ๓๐ นาที (๑๖.๐๐ – ๒๒.๓๐ น.)', 'จุดขึ้นรถ: หน้าประตูใหญ่ มทร.พระนคร ศูนย์เทเวศร์ และจุดจอดหน้าศาลาว่าการ กทม.', '{"interval_min":30}', 2, 1),
(3, 'PLACE', 'จุดพยาบาลและห้องพักนักแสดง', 'ลานคนเมือง เต็นท์อำนวยการฝั่งซ้าย', 'มีพยาบาลวิชาชีพ น้ำดื่ม และจุดเปลี่ยนชุดการแสดงสำหรับทั้ง ๙ มทร.', '{"zone":"ลานคนเมือง"}', 3, 1),
(4, 'EMERGENCY', 'ศูนย์ประสานงานฉุกเฉินเจ้าภาพ (๒๔ ชม.)', 'โทร 02-665-3777 ต่อ 6300 / 1669', 'แจ้งเหตุฉุกเฉิน เจ็บป่วย หรือประสานรถตู้ฉุกเฉินได้ทันที', '{"phone":"02-665-3777"}', 4, 1),
(5, 'MAP', 'แผนที่จุดสำคัญรอบเกาะรัตนโกสินทร์', 'ศูนย์เทเวศร์ · ศูนย์โชติเวช · ลานคนเมือง', 'เปิดดูพิกัด Google Maps ของสถานที่จัดงานทั้ง ๓ จุดหลัก', '{"lat":13.7525,"lng":100.5015}', 5, 1);

-- บัตรทดสอบ 4 ใบสำหรับ localhost
INSERT IGNORE INTO `rmut17_cards`
(`id`, `qr_token`, `card_serial`, `status`, `card_type`, `assigned_role`, `university_id`, `preassigned_name`, `verify_code_hash`, `notes`) VALUES
(1, 'k7m3x9p', 'LD-8K4M2P', 'UNCLAIMED', 'STANDARD', 'LEADER', 1, NULL, NULL, 'บัตรทดสอบ LEADER (UNCLAIMED)'),
(2, 'v4n8q2w', 'PF-3N9X7Q', 'PRE_ASSIGNED', 'STANDARD', 'PERFORMER', 7, 'นักแสดงทดสอบ มทร.ล้านนา', '$2y$10$ggvIm9jhZcyA2305Fu7oM.fU.FJ0WIBw.1LGc1.qHPdeG4pCIBZIq', 'บัตรทดสอบ PERFORMER (PRE_ASSIGNED รหัส 1234)'),
(3, 'r9t5y6h', 'ST-9A2B4C', 'UNCLAIMED', 'STANDARD', 'STAFF', 1, NULL, NULL, 'บัตรทดสอบ STAFF (UNCLAIMED)'),
(4, 'z2c6b4d', 'SP-5M7W8R', 'UNCLAIMED', 'SPARE', 'PERFORMER', NULL, NULL, NULL, 'บัตรสำรอง SPARE (UNCLAIMED)');
