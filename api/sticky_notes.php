<?php
/**
 * API: บอร์ดโน้ตแปะความทรงจำ (Digital Post-it Wall)
 * GET  : ดึงรายการโน้ต (กรองตาม university_id / pagination)
 * POST : สร้างโน้ตใหม่ (เฉพาะ ACTIVE user, ตรวจคำไม่สุภาพ + rate limit 5 ครั้ง / 10 นาที)
 */

require_once __DIR__ . '/../includes/user_auth.php';
require_once __DIR__ . '/../includes/profanity.php';
require_once __DIR__ . '/../includes/rate_limit.php';

header('Content-Type: application/json; charset=utf-8');

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$pdo = db();
$notesTable = tbl('sticky_notes');
$unisTable  = tbl('universities');

$allowedThemes = ['gold', 'purple', 'mint', 'peach', 'sky'];

if ($method === 'GET') {
    $uniId = isset($_GET['university_id']) ? (int)$_GET['university_id'] : (int)($_GET['rmut_id'] ?? 0);
    $page  = max(1, (int)($_GET['page'] ?? 1));
    $limit = min(50, max(1, (int)($_GET['limit'] ?? 20)));
    $offset = ($page - 1) * $limit;

    $where = ['n.is_visible = 1'];
    $params = [];
    if ($uniId > 0) {
        $where[] = 'n.university_id = ?';
        $params[] = $uniId;
    }
    $whereSql = implode(' AND ', $where);

    $countStmt = $pdo->prepare("SELECT COUNT(*) FROM {$notesTable} n WHERE {$whereSql}");
    $countStmt->execute($params);
    $total = (int)$countStmt->fetchColumn();

    $sql = "SELECT n.id, n.user_id, n.author_name, n.university_id, n.message,
                   n.color_theme, n.is_pinned, n.created_at,
                   u.code AS university_code,
                   u.short_name AS university_short_name,
                   u.color_hex AS university_color
            FROM {$notesTable} n
            LEFT JOIN {$unisTable} u ON u.id = n.university_id
            WHERE {$whereSql}
            ORDER BY n.is_pinned DESC, n.created_at DESC, n.id DESC
            LIMIT {$limit} OFFSET {$offset}";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $items = $stmt->fetchAll();

    foreach ($items as &$item) {
        $item['id'] = (int)$item['id'];
        $item['university_id'] = $item['university_id'] !== null ? (int)$item['university_id'] : null;
        $item['is_pinned'] = (int)$item['is_pinned'] === 1;
        $theme = (string)($item['color_theme'] ?? 'gold');
        if (!in_array($theme, $allowedThemes, true)) {
            $theme = 'gold';
        }
        $item['color_theme'] = $theme;
    }
    unset($item);

    echo json_encode([
        'ok'       => true,
        'items'    => $items,
        'total'    => $total,
        'page'     => $page,
        'limit'    => $limit,
        'has_more' => ($offset + count($items)) < $total,
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

if ($method === 'POST') {
    $raw = file_get_contents('php://input');
    $input = json_decode((string)$raw, true);
    if (!is_array($input)) {
        $input = $_POST;
    }

    $csrfToken = $input['csrf_token'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
    if (!csrf_verify(is_string($csrfToken) ? $csrfToken : '')) {
        http_response_code(403);
        echo json_encode(['ok' => false, 'error' => 'เซสชันหมดอายุ กรุณารีเฟรชหน้าเว็บ'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    $user = require_active_user(true);

    $rl = rate_limit_check(
        'sticky_note_post',
        rate_limit_identifier((int)$user['id']),
        5,
        600
    );
    if (empty($rl['allowed'])) {
        http_response_code(429);
        echo json_encode([
            'ok'          => false,
            'error'       => 'คุณโพสต์โน้ตบ่อยเกินไป กรุณารอสักครู่แล้วลองใหม่อีกครั้ง',
            'retry_after' => (int)($rl['retry_after'] ?? 60),
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    $message = (string)($input['message'] ?? '');
    $clean = validate_clean_text($message, 280);
    if (empty($clean['ok'])) {
        http_response_code(422);
        echo json_encode(['ok' => false, 'error' => $clean['error']], JSON_UNESCAPED_UNICODE);
        exit;
    }

    $theme = strtolower(trim((string)($input['color_theme'] ?? 'gold')));
    if (!in_array($theme, $allowedThemes, true)) {
        $theme = 'gold';
    }

    $authorName = trim((string)($user['nickname'] ?: ($user['full_name'] ?: 'ผู้ร่วมงาน')));
    $authorName = mb_substr($authorName, 0, 80, 'UTF-8');
    $uniId = !empty($user['university_id']) ? (int)$user['university_id'] : null;

    $ins = $pdo->prepare(
        "INSERT INTO {$notesTable} (user_id, author_name, university_id, message, color_theme)
         VALUES (?, ?, ?, ?, ?)"
    );
    $ins->execute([
        (int)$user['id'],
        $authorName,
        $uniId,
        $clean['text'],
        $theme,
    ]);
    $newId = (int)$pdo->lastInsertId();

    $fetch = $pdo->prepare(
        "SELECT n.id, n.user_id, n.author_name, n.university_id, n.message,
                n.color_theme, n.is_pinned, n.created_at,
                u.code AS university_code,
                u.short_name AS university_short_name,
                u.color_hex AS university_color
         FROM {$notesTable} n
         LEFT JOIN {$unisTable} u ON u.id = n.university_id
         WHERE n.id = ?
         LIMIT 1"
    );
    $fetch->execute([$newId]);
    $item = $fetch->fetch();
    if ($item) {
        $item['id'] = (int)$item['id'];
        $item['university_id'] = $item['university_id'] !== null ? (int)$item['university_id'] : null;
        $item['is_pinned'] = (int)$item['is_pinned'] === 1;
    }

    echo json_encode([
        'ok'   => true,
        'item' => $item,
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

http_response_code(405);
echo json_encode(['ok' => false, 'error' => 'Method not allowed'], JSON_UNESCAPED_UNICODE);
