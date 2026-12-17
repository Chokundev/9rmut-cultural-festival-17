<?php
/**
 * ฟังก์ชันช่วยเหลือทั่วไป (Escape, เลขไทย, วันที่ไทย, URL, Upload, Activity Log)
 */

require_once __DIR__ . '/db.php';

function e(?string $str): string
{
    return htmlspecialchars((string)$str, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function th_digits($val): string
{
    return strtr((string)$val, [
        '0' => '๐', '1' => '๑', '2' => '๒', '3' => '๓', '4' => '๔',
        '5' => '๕', '6' => '๖', '7' => '๗', '8' => '๘', '9' => '๙',
    ]);
}

function th_date(string $dateStr, bool $fullMonth = false): string
{
    if (!$dateStr) {
        return '—';
    }
    $ts = strtotime($dateStr);
    if ($ts === false) {
        return e($dateStr);
    }
    $monthsShort = [1 => 'ม.ค.', 'ก.พ.', 'มี.ค.', 'เม.ย.', 'พ.ค.', 'มิ.ย.', 'ก.ค.', 'ส.ค.', 'ก.ย.', 'ต.ค.', 'พ.ย.', 'ธ.ค.'];
    $monthsFull  = [1 => 'มกราคม', 'กุมภาพันธ์', 'มีนาคม', 'เมษายน', 'พฤษภาคม', 'มิถุนายน', 'กรกฎาคม', 'สิงหาคม', 'กันยายน', 'ตุลาคม', 'พฤศจิกายน', 'ธันวาคม'];
    $d = (int)date('j', $ts);
    $m = (int)date('n', $ts);
    $y = (int)date('Y', $ts) + 543;
    $mName = $fullMonth ? $monthsFull[$m] : $monthsShort[$m];
    return th_digits($d) . ' ' . $mName . ' ' . th_digits($y);
}

function th_time(string $timeStr): string
{
    return th_digits(str_replace(':', '.', substr($timeStr, 0, 5)));
}

function base_url(string $path = ''): string
{
    $cfgBase = rtrim((string)(app_config()['app']['base_url'] ?? ''), '/');
    if ($cfgBase === '') {
        // ตรวจหาจาก SCRIPT_NAME อัตโนมัติ รองรับทั้ง root และ subfolder เช่น /9rmut-cultural-festival-17
        $script = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');
        $dir = dirname($script);
        // ถ้าเรียกจาก /admin/ หรือ /api/ ให้ถอย 1 ระดับ
        if (preg_match('#/(admin|api)$#', $dir)) {
            $dir = dirname($dir);
        }
        $cfgBase = ($dir === '/' || $dir === '\\' || $dir === '.') ? '' : rtrim($dir, '/');
    }
    $path = ltrim($path, '/');
    return $path === '' ? ($cfgBase ?: '/') : ($cfgBase . '/' . $path);
}

function absolute_url(string $path = ''): string
{
    $url = base_url($path);
    if (preg_match('~^https?://~i', $url)) {
        return $url;
    }
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
    $scheme = $https ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
    $rel = str_starts_with($url, '/') ? $url : ('/' . $url);
    return $scheme . '://' . $host . $rel;
}

function get_settings(): array
{
    static $settings = null;
    if ($settings !== null) {
        return $settings;
    }
    $rows = db()->query('SELECT setting_key, setting_value FROM ' . tbl('settings'))->fetchAll();
    $settings = [];
    foreach ($rows as $r) {
        $settings[$r['setting_key']] = (string)$r['setting_value'];
    }
    return $settings;
}

function setting(string $key, string $default = ''): string
{
    $all = get_settings();
    return $all[$key] ?? $default;
}

function live_embed_url(string $url): ?string
{
    $url = trim($url);
    if ($url === '') {
        return null;
    }
    // YouTube
    if (preg_match('~(?:youtube\.com/(?:watch\?v=|live/|embed/)|youtu\.be/)([A-Za-z0-9_-]{6,})~', $url, $m)) {
        return 'https://www.youtube-nocookie.com/embed/' . $m[1] . '?rel=0';
    }
    // Facebook Video/Live
    if (strpos($url, 'facebook.com') !== false) {
        return 'https://www.facebook.com/plugins/video.php?href=' . rawurlencode($url) . '&show_text=false';
    }
    return null;
}

function log_activity(?int $adminId, ?string $email, string $action, string $entity, ?int $entityId = null, ?string $detail = null): void
{
    try {
        $stmt = db()->prepare(
            'INSERT INTO ' . tbl('activity_logs') . ' (admin_id, admin_email, action, entity, entity_id, detail, ip_address)
             VALUES (?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            $adminId,
            $email,
            $action,
            $entity,
            $entityId,
            $detail ? mb_substr($detail, 0, 490) : null,
            $_SERVER['REMOTE_ADDR'] ?? null,
        ]);
    } catch (Throwable $e) {
        // ไม่ให้ log ล้มเหลวมาหยุดการทำงานหลัก
    }
}

function handle_upload(array $file, string $subDir, array $allowedMimes, int $maxBytes): array
{
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return ['ok' => true, 'path' => null];
    }
    if ($file['error'] !== UPLOAD_ERR_OK) {
        return ['ok' => false, 'error' => 'อัปโหลดไฟล์ไม่สำเร็จ (รหัส ' . (int)$file['error'] . ')'];
    }
    if (($file['size'] ?? 0) > $maxBytes) {
        return ['ok' => false, 'error' => 'ไฟล์มีขนาดใหญ่เกินกำหนด'];
    }
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($file['tmp_name']);
    if (!isset($allowedMimes[$mime])) {
        return ['ok' => false, 'error' => 'ชนิดไฟล์ไม่ได้รับอนุญาต (' . e((string)$mime) . ')'];
    }
    $ext = $allowedMimes[$mime];
    $relDir = 'uploads/' . trim($subDir, '/');
    $absDir = __DIR__ . '/../' . $relDir;
    if (!is_dir($absDir)) {
        mkdir($absDir, 0755, true);
    }
    $filename = bin2hex(random_bytes(12)) . '.' . $ext;
    $dest = $absDir . '/' . $filename;
    if (!move_uploaded_file($file['tmp_name'], $dest)) {
        return ['ok' => false, 'error' => 'ไม่สามารถบันทึกไฟล์ลงเซิร์ฟเวอร์ได้'];
    }
    return ['ok' => true, 'path' => $relDir . '/' . $filename, 'ext' => strtoupper($ext)];
}

function slugify(string $text): string
{
    $s = trim(mb_strtolower($text));
    $s = preg_replace('/[^\p{L}\p{N}\s-]+/u', '', $s);
    $s = preg_replace('/[\s-]+/', '-', $s);
    $s = trim((string)$s, '-');
    return $s !== '' ? $s : ('item-' . bin2hex(random_bytes(3)));
}
