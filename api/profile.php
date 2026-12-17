<?php
/**
 * API อัปเดตโปรไฟล์และตั้งค่าความเป็นส่วนตัว PDPA (POST)
 */

require_once __DIR__ . '/../includes/card_service.php';
require_once __DIR__ . '/../includes/profanity.php';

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

$user = require_active_user(true);

$nickname = trim((string)($data['nickname'] ?? $user['nickname']));
$fullName = trim((string)($data['full_name'] ?? $user['full_name']));
$faculty  = trim((string)($data['department_title'] ?? ($data['faculty'] ?? ($user['faculty'] ?? ''))));
$bio      = trim((string)($data['performer_meta'] ?? ($data['bio'] ?? ($user['bio'] ?? ''))));

if ($nickname === '' || mb_strlen($nickname, 'UTF-8') > 80) {
    http_response_code(422);
    echo json_encode(['ok' => false, 'error' => 'กรุณากรอกชื่อเล่น (ไม่เกิน ๘๐ ตัวอักษร)'], JSON_UNESCAPED_UNICODE);
    exit;
}
if ($fullName === '' || mb_strlen($fullName, 'UTF-8') > 160) {
    http_response_code(422);
    echo json_encode(['ok' => false, 'error' => 'กรุณากรอกชื่อ–นามสกุล (ไม่เกิน ๑๖๐ ตัวอักษร)'], JSON_UNESCAPED_UNICODE);
    exit;
}
if (mb_strlen($faculty, 'UTF-8') > 160 || mb_strlen($bio, 'UTF-8') > 300) {
    http_response_code(422);
    echo json_encode(['ok' => false, 'error' => 'ข้อมูลสังกัดหรือคำแนะนำตัวยาวเกินกำหนด'], JSON_UNESCAPED_UNICODE);
    exit;
}
if (contains_profanity($nickname) || contains_profanity($fullName) || contains_profanity($faculty) || contains_profanity($bio)) {
    http_response_code(422);
    echo json_encode(['ok' => false, 'error' => 'ข้อมูลมีคำที่ไม่เหมาะสม กรุณาแก้ไขก่อนบันทึก'], JSON_UNESCAPED_UNICODE);
    exit;
}

$socialJson = $user['social_json'] ?? null;
$socialInput = $data['social_json'] ?? ($data['social'] ?? null);
if (is_string($socialInput)) {
    $decoded = json_decode($socialInput, true);
    if (is_array($decoded)) {
        $socialInput = $decoded;
    }
}
if (is_array($socialInput)) {
    $cleanSocial = array_filter([
        'line'      => mb_substr(trim((string)($socialInput['line'] ?? '')), 0, 80, 'UTF-8'),
        'instagram' => mb_substr(trim((string)($socialInput['instagram'] ?? '')), 0, 80, 'UTF-8'),
        'facebook'  => mb_substr(trim((string)($socialInput['facebook'] ?? '')), 0, 120, 'UTF-8'),
        'phone'     => mb_substr(trim((string)($socialInput['phone'] ?? '')), 0, 30, 'UTF-8'),
    ], static fn($v) => $v !== '');
    $socialJson = $cleanSocial ? json_encode($cleanSocial, JSON_UNESCAPED_UNICODE) : null;
}

$vibeTagsJson = $user['vibe_tags_json'] ?? null;
if (isset($data['vibe_tags']) && is_array($data['vibe_tags'])) {
    $tags = [];
    foreach (array_slice($data['vibe_tags'], 0, 5) as $slug) {
        $s = trim((string)$slug);
        if ($s !== '') {
            $tags[] = mb_substr($s, 0, 50, 'UTF-8');
        }
    }
    $vibeTagsJson = json_encode($tags, JSON_UNESCAPED_UNICODE);
}

$isPublicContact = isset($data['is_public_contact'])
    ? ((int)$data['is_public_contact'] ? 1 : 0)
    : (int)$user['is_public_contact'];

$stmt = db()->prepare(
    'UPDATE ' . tbl('users') . '
     SET nickname = ?, full_name = ?, faculty = ?, bio = ?, vibe_tags_json = ?, social_json = ?, is_public_contact = ?
     WHERE id = ?'
);
$stmt->execute([
    $nickname,
    $fullName,
    $faculty !== '' ? $faculty : null,
    $bio !== '' ? $bio : null,
    $vibeTagsJson,
    $socialJson,
    $isPublicContact,
    (int)$user['id'],
]);

$updated = load_user_by_id((int)$user['id']);
echo json_encode([
    'ok'      => true,
    'profile' => serialize_public_profile($updated, $updated),
], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
