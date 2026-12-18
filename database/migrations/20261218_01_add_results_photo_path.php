<?php
/**
 * Migration: 20261218_01_add_results_photo_path
 * เพิ่มคอลัมน์ photo_path ในตาราง results เพื่อเก็บรูปภาพตอนรับรางวัล
 */

return function (PDO $pdo, string $prefix, array $h): void {
    if ($h['hasTable']('results') && !$h['hasColumn']('results', 'photo_path')) {
        $table = $prefix . 'results';
        $pdo->exec("ALTER TABLE `{$table}` ADD COLUMN `photo_path` VARCHAR(255) DEFAULT NULL AFTER `song_title`");
    }
};
