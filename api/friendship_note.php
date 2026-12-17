<?php
/**
 * API บันทึกมิตรภาพและ Vibe Tag บนโปรไฟล์เพื่อน (POST)
 * action=save: target_user_id, vibe_tag (optional), message (optional)
 * action=toggle_hide: note_id (เฉพาะเจ้าของโปรไฟล์ที่ได้รับบันทึก)
 */

require_once __DIR__ . '/../includes/user_auth.php';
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

$user = require_active_user(true);
$action = trim((string)($data['action'] ?? 'save'));
$notesTable = tbl('friendship_notes');

if ($action === 'toggle_hide') {
    $noteId = (int)($data['note_id'] ?? 0);
    if ($noteId <= 0) {
        http_response_code(422);
        echo json_encode(['ok' => false, 'error' => 'ไม่พบรหัสบันทึกมิตรภาพ'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    $stmt = db()->prepare("SELECT id, target_user_id, is_visible FROM {$notesTable} WHERE id = ? LIMIT 1");
    $stmt->execute([$noteId]);
    $note = $stmt->fetch();
    if (!$note || (int)$note['target_user_id'] !== (int)$user['id']) {
        http_response_code(403);
        echo json_encode(['ok' => false, 'error' => 'คุณไม่มีสิทธิ์จัดการบันทึกนี้'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    $newVis = isset($data['is_visible'])
        ? ((int)$data['is_visible'] ? 1 : 0)
        : ((int)$note['is_visible'] === 1 ? 0 : 1);

    db()->prepare("UPDATE {$notesTable} SET is_visible = ? WHERE id = ?")->execute([$newVis, $noteId]);

    echo json_encode([
        'ok'         => true,
        'note_id'    => $noteId,
        'is_visible' => $newVis,
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

if ($action !== 'save') {
    http_response_code(422);
    echo json_encode(['ok' => false, 'error' => 'Action ไม่ถูกต้อง'], JSON_UNESCAPED_UNICODE);
    exit;
}

$rl = rate_limit_check('friendship_note', rate_limit_identifier((int)$user['id']), 15, 300);
if (empty($rl['allowed'])) {
    http_response_code(429);
    echo json_encode(['ok' => false, 'error' => 'ส่งข้อความถี่เกินไป กรุณารอสักครู่'], JSON_UNESCAPED_UNICODE);
    exit;
}

$targetUserId = (int)($data['target_user_id'] ?? 0);
if ($targetUserId <= 0 || $targetUserId === (int)$user['id']) {
    http_response_code(422);
    echo json_encode(['ok' => false, 'error' => 'ไม่สามารถส่งบันทึกถึงตนเองได้'], JSON_UNESCAPED_UNICODE);
    exit;
}

$target = load_user_by_id($targetUserId);
if (!$target) {
    http_response_code(404);
    echo json_encode(['ok' => false, 'error' => 'ไม่พบข้อมูลเพื่อนปลายทาง'], JSON_UNESCAPED_UNICODE);
    exit;
}

$vibeSlug = trim((string)($data['vibe_tag'] ?? ''));
$vibePrefix = '';
if ($vibeSlug !== '') {
    $vStmt = db()->prepare(
        'SELECT emoji, label_th FROM ' . tbl('vibe_tags') . ' WHERE slug = ? AND is_active = 1 LIMIT 1'
    );
    $vStmt->execute([$vibeSlug]);
    $vibe = $vStmt->fetch();
    if ($vibe) {
        $vibePrefix = trim($vibe['emoji'] . ' ' . $vibe['label_th']);
    }
}

$rawMsg = trim((string)($data['message'] ?? ''));
$cleanMsg = '';
if ($rawMsg !== '') {
    $val = validate_clean_text($rawMsg, 300);
    if (empty($val['ok'])) {
        http_response_code(422);
        echo json_encode(['ok' => false, 'error' => $val['error']], JSON_UNESCAPED_UNICODE);
        exit;
    }
    $cleanMsg = $val['text'];
}

if ($vibePrefix === '' && $cleanMsg === '') {
    http_response_code(422);
    echo json_encode(['ok' => false, 'error' => 'กรุณาเลือก Vibe Tag หรือพิมพ์ข้อความสั้นๆ'], JSON_UNESCAPED_UNICODE);
    exit;
}

$noteText = $vibePrefix !== '' && $cleanMsg !== ''
    ? '[' . $vibePrefix . '] ' . $cleanMsg
    : ($vibePrefix !== '' ? '[' . $vibePrefix . ']' : $cleanMsg);
$noteText = mb_substr($noteText, 0, 400, 'UTF-8');

$ins = db()->prepare(
    "INSERT INTO {$notesTable} (author_user_id, target_user_id, note_text, is_visible)
     VALUES (?, ?, ?, 1)"
);
$ins->execute([(int)$user['id'], $targetUserId, $noteText]);
$noteId = (int)db()->lastInsertId();

echo json_encode([
    'ok'   => true,
    'note' => [
        'id'              => $noteId,
        'note_text'       => $noteText,
        'author_nickname' => (string)($user['nickname'] ?: $user['full_name']),
        'university_name' => $user['university_short_name'] ?? null,
        'created_at'      => date('Y-m-d H:i:s'),
    ],
], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
