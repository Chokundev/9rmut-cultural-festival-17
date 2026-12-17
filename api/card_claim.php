<?php
/**
 * API ลงทะเบียน/เคลมบัตร Smart Pass (UNCLAIMED หรือ PRE_ASSIGNED)
 * POST: card_id / qr_token, verify_code (ถ้า PRE_ASSIGNED), full_name, nickname, university_id, faculty, bio, social, is_public_contact
 */

require_once __DIR__ . '/../includes/card_service.php';
require_once __DIR__ . '/../includes/profanity.php';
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

$user = current_user();
if (!$user) {
    http_response_code(401);
    echo json_encode(['ok' => false, 'error' => 'กรุณาเข้าสู่ระบบด้วย Google ก่อนลงทะเบียนบัตร'], JSON_UNESCAPED_UNICODE);
    exit;
}

$rl = rate_limit_check('card_claim', rate_limit_identifier((int)$user['id']), 10, 300);
if (empty($rl['allowed'])) {
    http_response_code(429);
    echo json_encode(['ok' => false, 'error' => 'ทำรายการถี่เกินไป กรุณารอสักครู่แล้วลองใหม่'], JSON_UNESCAPED_UNICODE);
    exit;
}

if (!empty($user['active_card_id'])) {
    http_response_code(409);
    echo json_encode([
        'ok'       => false,
        'has_card' => true,
        'error'    => 'คุณมีบัตรประจำตัวอยู่แล้ว',
        'redirect' => base_url('pass.php'),
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

$card = null;
$qrToken = trim((string)($data['qr_token'] ?? ($data['token'] ?? '')));
$cardId  = (int)($data['card_id'] ?? 0);

if ($qrToken !== '') {
    $card = find_card_by_token($qrToken);
} elseif ($cardId > 0) {
    $stmt = db()->prepare('SELECT * FROM ' . tbl('cards') . ' WHERE id = ? LIMIT 1');
    $stmt->execute([$cardId]);
    $card = $stmt->fetch() ?: null;
}

if (!$card) {
    http_response_code(404);
    echo json_encode(['ok' => false, 'error' => 'ไม่พบบัตร Smart Pass ในระบบ'], JSON_UNESCAPED_UNICODE);
    exit;
}

if (!in_array($card['status'], ['UNCLAIMED', 'PRE_ASSIGNED'], true)) {
    http_response_code(409);
    echo json_encode(['ok' => false, 'error' => 'บัตรใบนี้ไม่สามารถลงทะเบียนได้ (' . $card['status'] . ')'], JSON_UNESCAPED_UNICODE);
    exit;
}

$fullName = trim((string)($data['full_name'] ?? ''));
$nickname = trim((string)($data['nickname'] ?? ''));
$faculty  = trim((string)($data['faculty'] ?? ($data['department_title'] ?? '')));
$bio      = trim((string)($data['bio'] ?? ($data['performer_meta'] ?? '')));

if ($fullName === '' || mb_strlen($fullName, 'UTF-8') > 160) {
    http_response_code(422);
    echo json_encode(['ok' => false, 'error' => 'กรุณากรอกชื่อ–นามสกุล (ไม่เกิน ๑๖๐ ตัวอักษร)'], JSON_UNESCAPED_UNICODE);
    exit;
}
if ($nickname === '' || mb_strlen($nickname, 'UTF-8') > 80) {
    http_response_code(422);
    echo json_encode(['ok' => false, 'error' => 'กรุณากรอกชื่อเล่น (ไม่เกิน ๘๐ ตัวอักษร)'], JSON_UNESCAPED_UNICODE);
    exit;
}
if (contains_profanity($fullName) || contains_profanity($nickname) || contains_profanity($faculty) || contains_profanity($bio)) {
    http_response_code(422);
    echo json_encode(['ok' => false, 'error' => 'ข้อมูลมีคำที่ไม่เหมาะสม กรุณาตรวจสอบอีกครั้ง'], JSON_UNESCAPED_UNICODE);
    exit;
}

$uniId = !empty($card['university_id']) ? (int)$card['university_id'] : (int)($data['university_id'] ?? 0);
if ($uniId <= 0) {
    http_response_code(422);
    echo json_encode(['ok' => false, 'error' => 'กรุณาเลือกมหาวิทยาลัยเทคโนโลยีราชมงคลต้นสังกัด'], JSON_UNESCAPED_UNICODE);
    exit;
}

$socialIn = is_array($data['social'] ?? null) ? $data['social'] : [];
$socialClean = array_filter([
    'line'      => mb_substr(trim((string)($socialIn['line'] ?? '')), 0, 80, 'UTF-8'),
    'instagram' => mb_substr(trim((string)($socialIn['instagram'] ?? '')), 0, 80, 'UTF-8'),
    'facebook'  => mb_substr(trim((string)($socialIn['facebook'] ?? '')), 0, 120, 'UTF-8'),
    'phone'     => mb_substr(trim((string)($socialIn['phone'] ?? '')), 0, 30, 'UTF-8'),
], static fn($v) => $v !== '');

$vibeTags = [];
if (!empty($data['vibe_tags']) && is_array($data['vibe_tags'])) {
    foreach (array_slice($data['vibe_tags'], 0, 5) as $slug) {
        $s = trim((string)$slug);
        if ($s !== '') {
            $vibeTags[] = mb_substr($s, 0, 50, 'UTF-8');
        }
    }
}

$authIdentity = [
    'email'  => (string)$user['email'],
    'uid'    => (string)($user['google_uid'] ?? ''),
    'name'   => (string)($user['full_name'] ?? ''),
    'avatar' => (string)($user['avatar_url'] ?? ''),
];

$input = [
    'full_name'         => $fullName,
    'nickname'          => $nickname,
    'university_id'     => $uniId,
    'faculty'           => $faculty !== '' ? mb_substr($faculty, 0, 160, 'UTF-8') : null,
    'bio'               => $bio !== '' ? mb_substr($bio, 0, 300, 'UTF-8') : null,
    'vibe_tags'         => $vibeTags,
    'social'            => $socialClean ?: null,
    'is_public_contact' => isset($data['is_public_contact']) ? ((int)$data['is_public_contact'] ? 1 : 0) : 1,
];

if ($card['status'] === 'PRE_ASSIGNED') {
    $verifyCode = trim((string)($data['verify_code'] ?? ''));
    if ($verifyCode === '') {
        http_response_code(422);
        echo json_encode(['ok' => false, 'error' => 'กรุณากรอกรหัสยืนยัน (Verify Code) บนซองบัตร'], JSON_UNESCAPED_UNICODE);
        exit;
    }
    $rlVerify = rate_limit_check('card_verify_' . (int)$card['id'], rate_limit_identifier((int)$user['id']), 5, 300);
    if (empty($rlVerify['allowed'])) {
        http_response_code(429);
        echo json_encode(['ok' => false, 'error' => 'กรอกรหัสยืนยันผิดเกินกำหนด กรุณารอ ๕ นาที'], JSON_UNESCAPED_UNICODE);
        exit;
    }
    $res = claim_preassigned_card((int)$card['id'], $authIdentity, $verifyCode, $input);
} else {
    $res = claim_unclaimed_card((int)$card['id'], $authIdentity, $input);
}

if (empty($res['ok'])) {
    http_response_code(422);
    echo json_encode(['ok' => false, 'error' => $res['error'] ?? 'ลงทะเบียนบัตรไม่สำเร็จ'], JSON_UNESCAPED_UNICODE);
    exit;
}

$res['redirect'] = base_url('pass.php');
echo json_encode($res, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
