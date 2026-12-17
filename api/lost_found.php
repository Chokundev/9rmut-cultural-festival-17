<?php
/**
 * API: บอร์ดแจ้งของหาย / เก็บได้ (Lost & Found)
 * GET  : ดึงรายการ (กรองตาม type=ALL|LOST|FOUND, status=ALL|OPEN|RESOLVED)
 * POST : สร้างรายการใหม่ (พร้อมอัปโหลดรูปที่บีบอัดแล้วไปที่ uploads/lost_found/) หรือทำเครื่องหมาย RESOLVED
 */

require_once __DIR__ . '/../includes/user_auth.php';
require_once __DIR__ . '/../includes/profanity.php';
require_once __DIR__ . '/../includes/rate_limit.php';

header('Content-Type: application/json; charset=utf-8');

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$pdo = db();
$lfTable    = tbl('lost_found_items');
$usersTable = tbl('users');
$unisTable  = tbl('universities');

if ($method === 'GET') {
    $viewer = current_user();
    $isStaff = is_staff_or_admin($viewer);
    $viewerId = $viewer ? (int)$viewer['id'] : 0;

    $type   = strtoupper(trim((string)($_GET['type'] ?? 'ALL')));
    $status = strtoupper(trim((string)($_GET['status'] ?? 'ALL')));
    $page   = max(1, (int)($_GET['page'] ?? 1));
    $limit  = min(50, max(1, (int)($_GET['limit'] ?? 20)));
    $offset = ($page - 1) * $limit;

    $where = ['1=1'];
    $params = [];

    if (in_array($type, ['LOST', 'FOUND'], true)) {
        $where[] = 'lf.item_type = ?';
        $params[] = $type;
    }
    if (in_array($status, ['OPEN', 'RESOLVED'], true)) {
        $where[] = 'lf.status = ?';
        $params[] = $status;
    }

    $whereSql = implode(' AND ', $where);

    $countStmt = $pdo->prepare("SELECT COUNT(*) FROM {$lfTable} lf WHERE {$whereSql}");
    $countStmt->execute($params);
    $total = (int)$countStmt->fetchColumn();

    $sql = "SELECT lf.id, lf.item_type, lf.title, lf.description, lf.location,
                   lf.contact_info, lf.photo_path, lf.status, lf.reporter_user_id,
                   lf.resolved_at, lf.created_at,
                   COALESCE(NULLIF(u.nickname, ''), NULLIF(u.full_name, ''), 'ผู้ร่วมงาน') AS reporter_name,
                   uni.short_name AS university_short_name,
                   uni.color_hex AS university_color
            FROM {$lfTable} lf
            LEFT JOIN {$usersTable} u ON u.id = lf.reporter_user_id
            LEFT JOIN {$unisTable} uni ON uni.id = u.university_id
            WHERE {$whereSql}
            ORDER BY FIELD(lf.status, 'OPEN', 'RESOLVED') ASC, lf.created_at DESC, lf.id DESC
            LIMIT {$limit} OFFSET {$offset}";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $items = $stmt->fetchAll();

    foreach ($items as &$item) {
        $item['id'] = (int)$item['id'];
        $repId = $item['reporter_user_id'] !== null ? (int)$item['reporter_user_id'] : 0;
        $item['reporter_user_id'] = $repId ?: null;
        $item['photo_url'] = $item['photo_path'] ? base_url($item['photo_path']) : null;
        $item['can_resolve'] = ($item['status'] === 'OPEN') && ($isStaff || ($viewerId > 0 && $viewerId === $repId));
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
    $input = $_POST;
    if (empty($input) && strpos($_SERVER['CONTENT_TYPE'] ?? '', 'application/json') !== false) {
        $decoded = json_decode((string)file_get_contents('php://input'), true);
        if (is_array($decoded)) {
            $input = $decoded;
        }
    }

    $csrfToken = $input['csrf_token'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
    if (!csrf_verify(is_string($csrfToken) ? $csrfToken : '')) {
        http_response_code(403);
        echo json_encode(['ok' => false, 'error' => 'เซสชันหมดอายุ กรุณารีเฟรชหน้าเว็บ'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    $user = require_active_user(true);
    $action = strtolower(trim((string)($input['action'] ?? 'create')));

    if ($action === 'resolve') {
        $itemId = (int)($input['id'] ?? 0);
        if ($itemId <= 0) {
            http_response_code(422);
            echo json_encode(['ok' => false, 'error' => 'ไม่พบรหัสรายการ'], JSON_UNESCAPED_UNICODE);
            exit;
        }

        $stmt = $pdo->prepare("SELECT id, status, reporter_user_id FROM {$lfTable} WHERE id = ? LIMIT 1");
        $stmt->execute([$itemId]);
        $row = $stmt->fetch();
        if (!$row) {
            http_response_code(404);
            echo json_encode(['ok' => false, 'error' => 'ไม่พบรายการที่ระบุ'], JSON_UNESCAPED_UNICODE);
            exit;
        }

        $isOwner = (int)$row['reporter_user_id'] === (int)$user['id'];
        if (!$isOwner && !is_staff_or_admin($user)) {
            http_response_code(403);
            echo json_encode(['ok' => false, 'error' => 'เฉพาะผู้แจ้งหรือสตาฟเท่านั้นที่ปิดเคสนี้ได้'], JSON_UNESCAPED_UNICODE);
            exit;
        }

        if ($row['status'] !== 'RESOLVED') {
            $upd = $pdo->prepare("UPDATE {$lfTable} SET status = 'RESOLVED', resolved_at = NOW() WHERE id = ?");
            $upd->execute([$itemId]);
        }

        echo json_encode([
            'ok'     => true,
            'id'     => $itemId,
            'status' => 'RESOLVED',
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    // action === 'create'
    $rl = rate_limit_check(
        'lost_found_post',
        rate_limit_identifier((int)$user['id']),
        5,
        600
    );
    if (empty($rl['allowed'])) {
        http_response_code(429);
        echo json_encode([
            'ok'          => false,
            'error'       => 'คุณแจ้งรายการบ่อยเกินไป กรุณารอสักครู่แล้วลองใหม่อีกครั้ง',
            'retry_after' => (int)($rl['retry_after'] ?? 60),
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    $itemType = strtoupper(trim((string)($input['item_type'] ?? 'LOST')));
    if (!in_array($itemType, ['LOST', 'FOUND'], true)) {
        $itemType = 'LOST';
    }

    $titleCheck = validate_clean_text((string)($input['title'] ?? ''), 180);
    if (empty($titleCheck['ok'])) {
        http_response_code(422);
        echo json_encode(['ok' => false, 'error' => 'หัวข้อ: ' . $titleCheck['error']], JSON_UNESCAPED_UNICODE);
        exit;
    }

    $descCheck = validate_clean_text((string)($input['description'] ?? ''), 500);
    if (empty($descCheck['ok'])) {
        http_response_code(422);
        echo json_encode(['ok' => false, 'error' => 'รายละเอียด: ' . $descCheck['error']], JSON_UNESCAPED_UNICODE);
        exit;
    }

    $locationRaw = trim((string)($input['location'] ?? ''));
    $location = null;
    if ($locationRaw !== '') {
        $locCheck = validate_clean_text($locationRaw, 180);
        if (empty($locCheck['ok'])) {
            http_response_code(422);
            echo json_encode(['ok' => false, 'error' => 'สถานที่: ' . $locCheck['error']], JSON_UNESCAPED_UNICODE);
            exit;
        }
        $location = $locCheck['text'];
    }

    $contactRaw = trim((string)($input['contact_info'] ?? ''));
    $contactInfo = null;
    if ($contactRaw !== '') {
        $contactCheck = validate_clean_text($contactRaw, 180);
        if (empty($contactCheck['ok'])) {
            http_response_code(422);
            echo json_encode(['ok' => false, 'error' => 'ช่องทางติดต่อ: ' . $contactCheck['error']], JSON_UNESCAPED_UNICODE);
            exit;
        }
        $contactInfo = $contactCheck['text'];
    }

    $photoPath = null;
    if (!empty($_FILES['photo'])) {
        $uploadRes = handle_upload(
            $_FILES['photo'],
            'lost_found',
            [
                'image/jpeg' => 'jpg',
                'image/png'  => 'png',
                'image/webp' => 'webp',
            ],
            2 * 1024 * 1024
        );
        if (empty($uploadRes['ok'])) {
            http_response_code(422);
            echo json_encode(['ok' => false, 'error' => $uploadRes['error']], JSON_UNESCAPED_UNICODE);
            exit;
        }
        $photoPath = $uploadRes['path'];
    }

    $ins = $pdo->prepare(
        "INSERT INTO {$lfTable}
         (item_type, title, description, location, contact_info, photo_path, status, reporter_user_id)
         VALUES (?, ?, ?, ?, ?, ?, 'OPEN', ?)"
    );
    $ins->execute([
        $itemType,
        $titleCheck['text'],
        $descCheck['text'],
        $location,
        $contactInfo,
        $photoPath,
        (int)$user['id'],
    ]);
    $newId = (int)$pdo->lastInsertId();

    $fetch = $pdo->prepare(
        "SELECT lf.id, lf.item_type, lf.title, lf.description, lf.location,
                lf.contact_info, lf.photo_path, lf.status, lf.reporter_user_id,
                lf.resolved_at, lf.created_at,
                COALESCE(NULLIF(u.nickname, ''), NULLIF(u.full_name, ''), 'ผู้ร่วมงาน') AS reporter_name,
                uni.short_name AS university_short_name,
                uni.color_hex AS university_color
         FROM {$lfTable} lf
         LEFT JOIN {$usersTable} u ON u.id = lf.reporter_user_id
         LEFT JOIN {$unisTable} uni ON uni.id = u.university_id
         WHERE lf.id = ?
         LIMIT 1"
    );
    $fetch->execute([$newId]);
    $item = $fetch->fetch();
    if ($item) {
        $item['id'] = (int)$item['id'];
        $item['reporter_user_id'] = (int)$item['reporter_user_id'];
        $item['photo_url'] = $item['photo_path'] ? base_url($item['photo_path']) : null;
        $item['can_resolve'] = true;
    }

    echo json_encode([
        'ok'   => true,
        'item' => $item,
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

http_response_code(405);
echo json_encode(['ok' => false, 'error' => 'Method not allowed'], JSON_UNESCAPED_UNICODE);
