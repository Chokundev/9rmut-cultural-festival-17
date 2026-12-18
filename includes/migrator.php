<?php
/**
 * ระบบ Auto-Migration สำหรับ PHP 7.4+ / MySQL & MariaDB (Shared Hosting Friendly)
 *
 * วิธีใช้งานในอนาคต:
 * - แค่วางไฟล์ใหม่ในโฟลเดอร์ database/migrations/ (รองรับทั้ง .sql และ .php)
 *   ตั้งชื่อเรียงลำดับ เช่น 20261220_01_add_feature.sql หรือ .php
 * - เมื่ออัปโหลดหรือ git pull ขึ้นเซิร์ฟเวอร์ การเปิดหน้าเว็บครั้งแรกจะตรวจและรัน
 *   migration ที่ยังไม่เคยรันให้อัตโนมัติ โดยไม่ต้องแก้เวอร์ชันเองและไม่ต้องเข้า phpMyAdmin
 * - รองรับทั้ง MySQL 5.7/8.0 และ MariaDB (แปลง ADD COLUMN IF NOT EXISTS ให้อัตโนมัติ)
 * - การโหลดหน้าเว็บปกติจะเทียบไฟล์แคช uploads/.schema_version (0 SQL query, ~0.05ms)
 */

function rmut17_auto_migrate(PDO $pdo, array $dbConfig): void
{
    static $checkedInProcess = false;
    if ($checkedInProcess) {
        return;
    }
    $checkedInProcess = true;

    $migrationsDir = __DIR__ . '/../database/migrations';
    if (!is_dir($migrationsDir)) {
        return;
    }

    $entries = @scandir($migrationsDir);
    if (!$entries) {
        return;
    }

    $files = [];
    foreach ($entries as $entry) {
        if ($entry === '.' || $entry === '..') {
            continue;
        }
        $ext = strtolower(pathinfo($entry, PATHINFO_EXTENSION));
        if ($ext === 'php' || $ext === 'sql') {
            $files[] = $entry;
        }
    }
    if (!$files) {
        return;
    }
    sort($files, SORT_STRING);

    $prefix   = $dbConfig['prefix'] ?? 'rmut17_';
    $dbName   = $dbConfig['name'] ?? '';
    $dbHost   = $dbConfig['host'] ?? 'localhost';
    $expected = sha1($dbHost . '|' . $dbName . '|' . $prefix . '|' . implode(',', $files));

    $cacheFile = __DIR__ . '/../uploads/.schema_version';
    if (is_file($cacheFile)) {
        $cached = trim((string)@file_get_contents($cacheFile));
        if ($cached === $expected) {
            return; // อัปเดตล่าสุดแล้ว — ข้ามทันทีโดยไม่ยิง SQL
        }
    }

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

        foreach ($files as $filename) {
            $ext  = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
            $name = pathinfo($filename, PATHINFO_FILENAME);

            if (isset($appliedMap[$name]) || isset($appliedMap[$filename])) {
                continue;
            }

            $fullPath = $migrationsDir . '/' . $filename;
            if ($ext === 'php') {
                $runner = require $fullPath;
                if (is_callable($runner)) {
                    $runner($pdo, $prefix, $helpers);
                }
            } elseif ($ext === 'sql') {
                rmut17_run_sql_migration($pdo, $fullPath, $prefix, $helpers);
            }

            $insertStmt->execute([$name]);
            $appliedMap[$name] = true;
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

/**
 * รันไฟล์ .sql migration แบบแยกคำสั่งอย่างปลอดภัย และรองรับ MySQL 5.7/8.0 + MariaDB
 */
function rmut17_run_sql_migration(PDO $pdo, string $filePath, string $prefix, array $helpers): void
{
    $sql = file_get_contents($filePath);
    if ($sql === false || trim($sql) === '') {
        return;
    }

    // ลบ UTF-8 BOM ถ้ามี
    if (substr($sql, 0, 3) === "\xEF\xBB\xBF") {
        $sql = substr($sql, 3);
    }

    // แทนที่ prefix rmut17_ หากกำหนด prefix อื่นใน config
    if ($prefix !== 'rmut17_') {
        $sql = str_replace('`rmut17_', '`' . $prefix, $sql);
    }

    $statements = rmut17_split_sql_statements($sql);
    foreach ($statements as $stmt) {
        $stmt = trim($stmt);
        if ($stmt === '') {
            continue;
        }

        // รองรับ ALTER TABLE ... ADD COLUMN IF NOT EXISTS บน MySQL 5.7/8.0 ด้วย
        if (preg_match('/^ALTER\s+TABLE\s+`?([a-zA-Z0-9_]+)`?\s+(.+)$/is', $stmt, $m)
            && stripos($m[2], 'ADD COLUMN IF NOT EXISTS') !== false) {
            $fullTable = $m[1];
            $shortName = (strpos($fullTable, $prefix) === 0) ? substr($fullTable, strlen($prefix)) : $fullTable;
            $clauses   = preg_split('/,\s*(?=ADD\s+COLUMN\s+IF\s+NOT\s+EXISTS\b)/i', trim($m[2]));
            foreach ($clauses as $clause) {
                $clause = trim($clause);
                if (preg_match('/^ADD\s+COLUMN\s+IF\s+NOT\s+EXISTS\s+`?([a-zA-Z0-9_]+)`?\s+(.+)$/is', $clause, $cm)) {
                    $colName = $cm[1];
                    $colDef  = trim($cm[2]);
                    if (!$helpers['hasColumn']($shortName, $colName)) {
                        $pdo->exec("ALTER TABLE `{$fullTable}` ADD COLUMN `{$colName}` {$colDef}");
                    }
                }
            }
            continue;
        }

        try {
            $pdo->exec($stmt);
        } catch (PDOException $e) {
            // ข้ามอย่างปลอดภัยกรณีคอลัมน์/คีย์/ตารางมีอยู่แล้ว (1050, 1060, 1061)
            $driverCode = isset($e->errorInfo[1]) ? (int)$e->errorInfo[1] : 0;
            if (in_array($driverCode, [1050, 1060, 1061], true)) {
                continue;
            }
            throw $e;
        }
    }
}

/**
 * แยกคำสั่ง SQL ด้วยเครื่องหมาย ; โดยไม่ตัดกลาง string literal หรือ comment
 */
function rmut17_split_sql_statements(string $sql): array
{
    $statements = [];
    $buffer     = '';
    $len        = strlen($sql);
    $inSingle   = false;
    $inDouble   = false;
    $inBacktick = false;

    for ($i = 0; $i < $len; $i++) {
        $ch   = $sql[$i];
        $next = ($i + 1 < $len) ? $sql[$i + 1] : '';

        if (!$inSingle && !$inDouble && !$inBacktick) {
            // Line comment: -- ... หรือ # ...
            if (($ch === '-' && $next === '-') || $ch === '#') {
                while ($i < $len && $sql[$i] !== "\n") {
                    $i++;
                }
                continue;
            }
            // Block comment: /* ... */
            if ($ch === '/' && $next === '*') {
                $i += 2;
                while ($i < $len - 1 && !($sql[$i] === '*' && $sql[$i + 1] === '/')) {
                    $i++;
                }
                $i++;
                continue;
            }
        }

        if ($ch === "'" && !$inDouble && !$inBacktick) {
            $escaped = ($i > 0 && $sql[$i - 1] === '\\');
            if (!$escaped) {
                $inSingle = !$inSingle;
            }
        } elseif ($ch === '"' && !$inSingle && !$inBacktick) {
            $escaped = ($i > 0 && $sql[$i - 1] === '\\');
            if (!$escaped) {
                $inDouble = !$inDouble;
            }
        } elseif ($ch === '`' && !$inSingle && !$inDouble) {
            $inBacktick = !$inBacktick;
        }

        if ($ch === ';' && !$inSingle && !$inDouble && !$inBacktick) {
            $trimmed = trim($buffer);
            if ($trimmed !== '') {
                $statements[] = $trimmed;
            }
            $buffer = '';
        } else {
            $buffer .= $ch;
        }
    }

    $trimmed = trim($buffer);
    if ($trimmed !== '') {
        $statements[] = $trimmed;
    }
    return $statements;
}
