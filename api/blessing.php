<?php
/**
 * API บันทึกคำถวายพระพรชัยมงคล (JSON POST)
 */

require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/csrf.php';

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

$token = (string)($data['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
if (!csrf_verify($token)) {
    http_response_code(403);
    echo json_encode(['ok' => false, 'error' => 'เซสชันหมดอายุ กรุณารีเฟรชหน้าเว็บ'], JSON_UNESCAPED_UNICODE);
    exit;
}

$allowedMessages = [
    'ขอพระองค์ทรงพระเจริญ มีพระชนมายุยิ่งยืนนาน ทรงพระเกษมสำราญตลอดกาลนาน',
    'ขอถวายพระพรชัยมงคล ขอพระองค์ทรงมีพระพลานามัยสมบูรณ์แข็งแรง ปราศจากโรคาพยาธิทั้งปวง',
    'ขอพระองค์ทรงพระเจริญ เป็นมิ่งขวัญและร่มโพธิ์ร่มไทรของปวงชนชาวไทยสืบไป',
];

$msg  = trim((string)($data['message'] ?? ''));
$name = trim((string)($data['name'] ?? ''));
$aff  = trim((string)($data['affiliation'] ?? 'บุคคลทั่วไป'));

if (!in_array($msg, $allowedMessages, true)) {
    http_response_code(422);
    echo json_encode(['ok' => false, 'error' => 'กรุณาเลือกข้อความถวายพระพรมาตรฐาน'], JSON_UNESCAPED_UNICODE);
    exit;
}
if ($name === '' || mb_strlen($name) > 150) {
    http_response_code(422);
    echo json_encode(['ok' => false, 'error' => 'กรุณากรอกชื่อ–นามสกุล (ไม่เกิน ๑๕๐ ตัวอักษร)'], JSON_UNESCAPED_UNICODE);
    exit;
}
if ($aff === '' || mb_strlen($aff) > 150) {
    $aff = 'บุคคลทั่วไป';
}

$ipHash = hash('sha256', (string)($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0'));

// Rate limit เบื้องต้น: ไม่เกิน 10 ครั้งต่อ IP ใน 10 นาที
$rateStmt = db()->prepare(
    'SELECT COUNT(*) FROM ' . tbl('royal_blessings') . ' WHERE ip_hash = ? AND created_at > DATE_SUB(NOW(), INTERVAL 10 MINUTE)'
);
$rateStmt->execute([$ipHash]);
if ((int)$rateStmt->fetchColumn() >= 10) {
    http_response_code(429);
    echo json_encode(['ok' => false, 'error' => 'มีการส่งข้อมูลบ่อยเกินไป กรุณารอสักครู่'], JSON_UNESCAPED_UNICODE);
    exit;
}

$ins = db()->prepare(
    'INSERT INTO ' . tbl('royal_blessings') . ' (message_text, signer_name, affiliation, ip_hash) VALUES (?, ?, ?, ?)'
);
$ins->execute([$msg, $name, $aff, $ipHash]);

$total = (int)db()->query('SELECT COUNT(*) FROM ' . tbl('royal_blessings') . ' WHERE is_visible = 1')->fetchColumn();

echo json_encode(['ok' => true, 'total' => $total], JSON_UNESCAPED_UNICODE);
