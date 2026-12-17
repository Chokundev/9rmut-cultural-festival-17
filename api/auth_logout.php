<?php
/**
 * API ออกจากระบบผู้เข้าร่วมงาน (POST)
 */

require_once __DIR__ . '/../includes/user_auth.php';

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

logout_participant();

echo json_encode(['ok' => true], JSON_UNESCAPED_UNICODE);
