<?php
/**
 * API ยืนยันตัวตนผู้เข้าร่วมงาน (Firebase Google Auth หรือ Localhost Dev Preset)
 * POST: id_token หรือ preset/role -> ตั้งค่า session และคืนค่า user + has_card
 */

require_once __DIR__ . '/../includes/user_auth.php';
require_once __DIR__ . '/../includes/rate_limit.php';

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'error' => 'Method not allowed'], JSON_UNESCAPED_UNICODE);
    exit;
}

$raw = file_get_contents('php://input');
$data = json_decode((string)$raw, true);
if (!is_array($data)) {
    $data = $_POST;
}

$csrf = (string)($data['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
if (!csrf_verify($csrf)) {
    http_response_code(403);
    echo json_encode(['ok' => false, 'error' => 'เซสชันหมดอายุ กรุณารีเฟรชหน้าเว็บ'], JSON_UNESCAPED_UNICODE);
    exit;
}

$rl = rate_limit_check('auth_user', rate_limit_identifier(), 30, 300);
if (empty($rl['allowed'])) {
    http_response_code(429);
    echo json_encode(['ok' => false, 'error' => 'มีการเข้าสู่ระบบถี่เกินไป กรุณารอสักครู่'], JSON_UNESCAPED_UNICODE);
    exit;
}

$action  = strtolower(trim((string)($data['action'] ?? '')));
$idToken = trim((string)($data['id_token'] ?? ''));
$preset  = trim((string)($data['preset'] ?? ($data['role'] ?? '')));

if ($idToken !== '' || $action === 'firebase_login') {
    if ($idToken === '') {
        http_response_code(422);
        echo json_encode(['ok' => false, 'error' => 'ไม่พบ Google ID Token'], JSON_UNESCAPED_UNICODE);
        exit;
    }
    $res = verify_google_and_load_user($idToken);
} elseif ($preset !== '' || $action === 'dev_login') {
    $map = [
        'GUEST'       => 'GUEST',
        'LEADER'      => 'LEADER',
        'PERFORMER'   => 'PERFORMER',
        'STAFF'       => 'STAFF',
        'PARTICIPANT' => 'PERFORMER',
        'VIP'         => 'LEADER',
        'ADMIN'       => 'STAFF',
    ];
    $upper = strtoupper($preset ?: 'PERFORMER');
    $presetKey = $map[$upper] ?? $upper;
    $res = dev_login_participant($presetKey);
} else {
    http_response_code(422);
    echo json_encode(['ok' => false, 'error' => 'กรุณาระบุวิธีการเข้าสู่ระบบ'], JSON_UNESCAPED_UNICODE);
    exit;
}

if (empty($res['ok']) || empty($res['user'])) {
    http_response_code(401);
    echo json_encode(['ok' => false, 'error' => $res['error'] ?? 'เข้าสู่ระบบไม่สำเร็จ'], JSON_UNESCAPED_UNICODE);
    exit;
}

$u = $res['user'];
$hasCard = !empty($u['active_card_id']);

echo json_encode([
    'ok'       => true,
    'has_card' => $hasCard,
    'user'     => [
        'id'                    => (int)$u['id'],
        'email'                 => (string)$u['email'],
        'nickname'              => (string)($u['nickname'] ?? ''),
        'full_name'             => (string)($u['full_name'] ?? ''),
        'role'                  => (string)($u['role'] ?? 'GUEST'),
        'university_id'         => !empty($u['university_id']) ? (int)$u['university_id'] : null,
        'university_code'       => $u['university_code'] ?? null,
        'university_short_name' => $u['university_short_name'] ?? null,
        'university_color'      => $u['university_color'] ?? null,
        'avatar_url'            => $u['avatar_url'] ?? null,
        'active_card_id'        => !empty($u['active_card_id']) ? (int)$u['active_card_id'] : null,
        'active_qr_token'       => $u['active_qr_token'] ?? null,
        'active_card_serial'    => $u['active_card_serial'] ?? null,
    ],
], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
