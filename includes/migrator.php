<?php
/**
 * ระบบ Auto-Migration สำหรับ PHP 7.4+ / MySQL (Shared Hosting Friendly)
 *
 * วิธีทำงาน:
 * - ทุกครั้งที่มีการแก้ไขโครงสร้างฐานข้อมูลในอนาคต ให้เพิ่มไฟล์ใน database/migrations/
 *   (ตั้งชื่อแบบ YYYYMMDD_NN_description.php) และอัปเดตค่า RMUT17_SCHEMA_VERSION ด้านล่าง
 * - เมื่ออัปโหลดโค้ดหรือ git pull ขึ้นเซิร์ฟเวอร์ การเปิดหน้าเว็บครั้งแรกจะรัน migration
 *   ที่ยังไม่เคยรันให้อัตโนมัติ (ใช้ MySQL advisory lock ป้องกันการรันชนกัน)
 * - ในการใช้งานปกติจะตรวจแค่ไฟล์แคชขนาดเล็กใน uploads/.schema_version (~0.05ms, 0 query)
 */

if (!defined('RMUT17_SCHEMA_VERSION')) {
    define('RMUT17_SCHEMA_VERSION', '20261218_01');
}

function rmut17_auto_migrate(PDO $pdo, array $dbConfig): void
{
    static $checkedInProcess = false;
    if ($checkedInProcess) {
        return;
    }
    $checkedInProcess = true;

    $prefix   = $dbConfig['prefix'] ?? 'rmut17_';
    $dbName   = $dbConfig['name'] ?? '';
    $dbHost   = $dbConfig['host'] ?? 'localhost';
    $expected = sha1($dbHost . '|' . $dbName . '|' . $prefix) . ':' . RMUT17_SCHEMA_VERSION;

    $cacheFile = __DIR__ . '/../uploads/.schema_version';
    if (is_file($cacheFile)) {
        $cached = trim((string)@file_get_contents($cacheFile));
        if ($cached === $expected) {
            return; // อัปเดตล่าสุดแล้ว — ข้ามทันทีโดยไม่ยิง SQL
        }
    }

    $migrationsDir = __DIR__ . '/../database/migrations';
    if (!is_dir($migrationsDir)) {
        return;
    }

    $files = glob($migrationsDir . '/*.php');
    if (!$files) {
        return;
    }
    sort($files, SORT_STRING);

    $lockName = 'rmut17_mig_' . substr(md5($dbName . '|' . $prefix), 0, 16);
    $locked   = false;

    try {
        // ขอ MySQL advisory lock ป้องกันหลาย request รันพร้อมกันหลัง deploy
        $lockStmt = $pdo->prepare('SELECT GET_LOCK(?, 10)');
        $lockStmt->execute([$lockName]);
        $locked = ((int)$lockStmt->fetchColumn()) === 1;

        // ตรวจไฟล์แคชอีกครั้งหลังได้ lock เผื่ออีก request เพิ่งรันเสร็จ
        if (is_file($cacheFile)) {
            $cached = trim((string)@file_get_contents($cacheFile));
            if ($cached === $expected) {
                return;
            }
        }

        $migTable = $prefix . 'migrations';
        $pdo->exec(
            "CREATE TABLE IF NOT EXISTS `{$migTable}` (
                `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                `migration` VARCHAR(160) NOT NULL UNIQUE,
                `applied_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
        );

        $appliedRows = $pdo->query("SELECT `migration` FROM `{$migTable}`")->fetchAll(PDO::FETCH_COLUMN);
        $appliedMap  = array_flip($appliedRows ?: []);

        $helpers = [
            'hasTable' => function (string $shortName) use ($pdo, $prefix): bool {
                $st = $pdo->prepare(
                    'SELECT COUNT(*) FROM INFORMATION_SCHEMA.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?'
                );
                $st->execute([$prefix . $shortName]);
                return ((int)$st->fetchColumn()) > 0;
            },
            'hasColumn' => function (string $shortName, string $col) use ($pdo, $prefix): bool {
                $st = $pdo->prepare(
                    'SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?'
                );
                $st->execute([$prefix . $shortName, $col]);
                return ((int)$st->fetchColumn()) > 0;
            },
            'hasIndex' => function (string $shortName, string $idx) use ($pdo, $prefix): bool {
                $st = $pdo->prepare(
                    'SELECT COUNT(*) FROM INFORMATION_SCHEMA.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND INDEX_NAME = ?'
                );
                $st->execute([$prefix . $shortName, $idx]);
                return ((int)$st->fetchColumn()) > 0;
            },
        ];

        $insertStmt = $pdo->prepare("INSERT IGNORE INTO `{$migTable}` (`migration`) VALUES (?)");

        foreach ($files as $file) {
            $name = basename($file, '.php');
            if (isset($appliedMap[$name])) {
                continue;
            }
            $runner = require $file;
            if (is_callable($runner)) {
                $runner($pdo, $prefix, $helpers);
            }
            $insertStmt->execute([$name]);
        }

        // บันทึกไฟล์แคชเพื่อข้ามการตรวจใน request ถัดไป
        $uploadsDir = dirname($cacheFile);
        if (is_dir($uploadsDir) && is_writable($uploadsDir)) {
            @file_put_contents($cacheFile, $expected, LOCK_EX);
        }
    } finally {
        if ($locked) {
            try {
                $relStmt = $pdo->prepare('SELECT RELEASE_LOCK(?)');
                $relStmt->execute([$lockName]);
            } catch (Throwable $e) {
                // ignore release errors
            }
        }
    }
}
