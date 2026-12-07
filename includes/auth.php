<?php
/**
 * ระบบยืนยันตัวตนแอดมินด้วย Google Account ผ่าน Firebase Auth + Whitelist ใน MySQL
 */

require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/csrf.php';

function current_admin(): ?array
{
    ensure_session();
    return $_SESSION['admin'] ?? null;
}

function require_admin(): array
{
    $admin = current_admin();
    if (!$admin) {
        header('Location: ' . base_url('admin/login.php'));
        exit;
    }
    return $admin;
}

function is_localhost_dev_mode(): bool
{
    $fb = app_config()['firebase'] ?? [];
    $ip = $_SERVER['REMOTE_ADDR'] ?? '';
    $isLocal = in_array($ip, ['127.0.0.1', '::1'], true);
    return $isLocal && !empty($fb['allow_dev_localhost']) && empty($fb['api_key']);
}

/**
 * ตรวจสอบ Firebase ID Token กับ Google Identity Toolkit REST API (ไม่ต้องใช้ Composer)
 */
function verify_firebase_id_token(string $idToken): array
{
    $fb = app_config()['firebase'] ?? [];
    $apiKey = trim((string)($fb['api_key'] ?? ''));
    if ($apiKey === '') {
        return ['ok' => false, 'error' => 'ยังไม่ได้ตั้งค่า Firebase API Key ใน config/config.php'];
    }

    $endpoint = 'https://identitytoolkit.googleapis.com/v1/accounts:lookup?key=' . rawurlencode($apiKey);
    $payload = json_encode(['idToken' => $idToken], JSON_UNESCAPED_SLASHES);

    $raw = false;
    if (function_exists('curl_init')) {
        $ch = curl_init($endpoint);
        curl_setopt_array($ch, [
            CURLOPT_POST           => true,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER     => ['Content-Type: application/json'],
            CURLOPT_POSTFIELDS     => $payload,
            CURLOPT_TIMEOUT        => 10,
        ]);
        $raw = curl_exec($ch);
        $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        if ($raw === false || $code !== 200) {
            return ['ok' => false, 'error' => 'ไม่สามารถตรวจสอบ Firebase Token ได้ (HTTP ' . (int)$code . ')'];
        }
    } else {
        $ctx = stream_context_create([
            'http' => [
                'method'  => 'POST',
                'header'  => "Content-Type: application/json\r\n",
                'content' => $payload,
                'timeout' => 10,
            ],
        ]);
        $raw = @file_get_contents($endpoint, false, $ctx);
        if ($raw === false) {
            return ['ok' => false, 'error' => 'ไม่สามารถเชื่อมต่อ Google Identity Toolkit ได้'];
        }
    }

    $data = json_decode((string)$raw, true);
    $user = $data['users'][0] ?? null;
    if (!$user || empty($user['email'])) {
        return ['ok' => false, 'error' => 'โทเคนไม่ถูกต้องหรือหมดอายุ'];
    }
    if (empty($user['emailVerified'])) {
        return ['ok' => false, 'error' => 'บัญชี Google นี้ยังไม่ได้ยืนยันอีเมล'];
    }

    return [
        'ok'     => true,
        'uid'    => (string)($user['localId'] ?? ''),
        'email'  => mb_strtolower(trim((string)$user['email'])),
        'name'   => (string)($user['displayName'] ?? ''),
        'avatar' => (string)($user['photoUrl'] ?? ''),
    ];
}

function login_admin_by_email(string $email, string $uid = '', string $name = '', string $avatar = ''): array
{
    $email = mb_strtolower(trim($email));
    $stmt = db()->prepare('SELECT * FROM ' . tbl('admins') . ' WHERE LOWER(email) = ? AND is_active = 1 LIMIT 1');
    $stmt->execute([$email]);
    $admin = $stmt->fetch();

    if (!$admin) {
        return ['ok' => false, 'error' => 'อีเมล ' . $email . ' ยังไม่ได้รับสิทธิ์เข้าใช้งานหลังบ้าน กรุณาติดต่อผู้ดูแลระบบ'];
    }

    $newName = $admin['name'] !== '' ? $admin['name'] : $name;
    $upd = db()->prepare(
        'UPDATE ' . tbl('admins') . ' SET firebase_uid = COALESCE(NULLIF(?, ""), firebase_uid), name = ?, avatar_url = COALESCE(NULLIF(?, ""), avatar_url), last_login_at = NOW() WHERE id = ?'
    );
    $upd->execute([$uid, $newName, $avatar, $admin['id']]);

    ensure_session();
    session_regenerate_id(true);
    $_SESSION['admin'] = [
        'id'     => (int)$admin['id'],
        'email'  => $admin['email'],
        'name'   => $newName !== '' ? $newName : $admin['email'],
        'avatar' => $avatar !== '' ? $avatar : ($admin['avatar_url'] ?? ''),
    ];

    log_activity((int)$admin['id'], $admin['email'], 'login', 'admin', (int)$admin['id'], 'เข้าสู่ระบบหลังบ้าน');
    return ['ok' => true];
}
