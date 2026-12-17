<?php
/**
 * API เช็กอินผู้เข้าร่วมงานโดยสตาฟ/แอดมิน (POST)
 * session_id + target_user_id (หรือ qr_token) -> บันทึกลง rmut17_checkins
 */

require_once __DIR__ . '/../includes/card_service.php';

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

$staffUser = current_user();
if (!is_staff_or_admin($staffUser)) {
    http_response_code(403);
    echo json_encode(['ok' => false, 'error' => 'สิทธิ์เฉพาะสตาฟหรือผู้ดูแลระบบเท่านั้น'], JSON_UNESCAPED_UNICODE);
    exit;
}

$sessionId    = (int)($data['session_id'] ?? 0);
$targetUserId = (int)($data['target_user_id'] ?? 0);
$qrToken      = trim((string)($data['qr_token'] ?? ''));

if ($sessionId <= 0) {
    http_response_code(422);
    echo json_encode(['ok' => false, 'error' => 'กรุณาเลือกรอบเช็กอิน'], JSON_UNESCAPED_UNICODE);
    exit;
}

if ($targetUserId <= 0 && $qrToken !== '') {
    $card = find_card_by_token($qrToken);
    if ($card && !empty($card['claimed_by_user_id'])) {
        $targetUserId = (int)$card['claimed_by_user_id'];
    }
}

if ($targetUserId <= 0) {
    http_response_code(422);
    echo json_encode(['ok' => false, 'error' => 'ไม่พบข้อมูลผู้เข้าร่วมงานสำหรับเช็กอิน'], JSON_UNESCAPED_UNICODE);
    exit;
}

$sessStmt = db()->prepare(
    'SELECT id, code, title, venue FROM ' . tbl('checkin_sessions') . ' WHERE id = ? AND is_active = 1 LIMIT 1'
);
$sessStmt->execute([$sessionId]);
$session = $sessStmt->fetch();
if (!$session) {
    http_response_code(404);
    echo json_encode(['ok' => false, 'error' => 'ไม่พบรอบเช็กอินที่เปิดใช้งาน'], JSON_UNESCAPED_UNICODE);
    exit;
}

$target = load_user_by_id($targetUserId);
if (!$target) {
    http_response_code(404);
    echo json_encode(['ok' => false, 'error' => 'ไม่พบบัญชีผู้เข้าร่วมงาน'], JSON_UNESCAPED_UNICODE);
    exit;
}

$staffId = $staffUser ? (int)$staffUser['id'] : null;
$ins = db()->prepare(
    'INSERT IGNORE INTO ' . tbl('checkins') . ' (session_id, user_id, staff_user_id) VALUES (?, ?, ?)'
);
$ins->execute([$sessionId, $targetUserId, $staffId]);
$already = ($ins->rowCount() === 0);

echo json_encode([
    'ok'                 => true,
    'already_checked_in' => $already,
    'session_id'         => $sessionId,
    'session_title'      => $session['title'],
    'target_user_id'     => $targetUserId,
    'target_name'        => $target['full_name'] ?: $target['nickname'],
    'checked_in_at'      => date('Y-m-d H:i:s'),
], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
