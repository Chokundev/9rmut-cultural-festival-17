-- อัปเดตตาราง rmut17_results เพื่อรองรับรูปภาพตอนรับรางวัล
-- เลือกฐานข้อมูลเป้าหมายใน phpMyAdmin (เช่น offpre_std_sc_so) ก่อนรันคำสั่งนี้

ALTER TABLE `rmut17_results`
  ADD COLUMN `photo_path` VARCHAR(255) DEFAULT NULL AFTER `song_title`;
