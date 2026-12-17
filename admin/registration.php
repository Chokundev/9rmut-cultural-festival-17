<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/card_service.php';
require_once __DIR__ . '/includes/layout.php';

$admin = require_admin();
$pdo = db();

$cardsTable   = tbl('cards');
$usersTable   = tbl('users');
$unisTable    = tbl('universities');
$sessTable    = tbl('checkin_sessions');
$checkinTable = tbl('checkins');
$stampsTable  = tbl('user_stamps');
$connTable    = tbl('connections');

// ตรวจสอบคอลัมน์ printed_at ใน rmut17_cards (สำหรับแท็บ idcard)
try {
    $hasPrintedCol = (bool)$pdo->query("SHOW COLUMNS FROM {$cardsTable} LIKE 'printed_at'")->fetch();
    if (!$hasPrintedCol) {
        $pdo->exec("ALTER TABLE {$cardsTable} ADD COLUMN printed_at DATETIME DEFAULT NULL AFTER notes");
    }
} catch (Throwable $e) {
    // ดำเนินการต่อแม้ไม่มีสิทธิ์ ALTER
}

$tab = (string)($_GET['tab'] ?? 'cards');
if ($tab === 'register') {
    $tab = 'cards';
}
if (!in_array($tab, ['cards', 'idcard', 'participants', 'checkin'], true)) {
    $tab = 'cards';
}

$unis = $pdo->query("SELECT id, code, short_name, color_hex FROM {$unisTable} ORDER BY sort_order ASC, id ASC")->fetchAll();
$uniByCode = [];
foreach ($unis as $u) {
    if (!empty($u['code'])) {
        $uniByCode[strtoupper((string)$u['code'])] = (int)$u['id'];
    }
}

$rolesList = ['PERFORMER', 'LEADER', 'STAFF', 'GUEST'];
$roleLabels = [
    'PERFORMER' => 'นักแสดง/ผู้เข้าประกวด',
    'LEADER'    => 'อาจารย์/ผู้นำทีม',
    'STAFF'     => 'เจ้าหน้าที่ (STAFF)',
    'GUEST'     => 'ผู้เยี่ยมชม (GUEST)',
    'ADMIN'     => 'ผู้ดูแลระบบ',
];

// =========================================================
// CSV EXPORTS (GET) — ต้องทำงานก่อน render HTML
// =========================================================
if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    if ($tab === 'cards') {
        $fStatus = (string)($_GET['status'] ?? '');
        $fUni    = (int)($_GET['university_id'] ?? 0);
        $fRole   = (string)($_GET['role'] ?? '');
        $fType   = (string)($_GET['card_type'] ?? '');
        $fQ      = trim((string)($_GET['q'] ?? ''));

        $where = ['1=1'];
        $params = [];
        if ($fStatus !== '' && in_array($fStatus, ['UNCLAIMED', 'PRE_ASSIGNED', 'ACTIVE', 'LOST', 'REVOKED'], true)) {
            $where[] = 'c.status = ?';
            $params[] = $fStatus;
        }
        if ($fUni > 0) {
            $where[] = 'c.university_id = ?';
            $params[] = $fUni;
        }
        if ($fRole !== '' && in_array($fRole, $rolesList, true)) {
            $where[] = 'c.assigned_role = ?';
            $params[] = $fRole;
        }
        if ($fType !== '' && in_array($fType, ['STANDARD', 'SPARE'], true)) {
            $where[] = 'c.card_type = ?';
            $params[] = $fType;
        }
        if ($fQ !== '') {
            $where[] = '(c.card_serial LIKE ? OR c.qr_token LIKE ? OR c.preassigned_name LIKE ? OR u.full_name LIKE ? OR u.email LIKE ?)';
            $like = '%' . $fQ . '%';
            array_push($params, $like, $like, $like, $like, $like);
        }

        $sql = "SELECT c.*, uni.code AS uni_code, uni.short_name AS uni_short_name,
                       u.email AS user_email, u.full_name AS user_full_name
                FROM {$cardsTable} c
                LEFT JOIN {$unisTable} uni ON uni.id = c.university_id
                LEFT JOIN {$usersTable} u ON u.id = c.claimed_by_user_id
                WHERE " . implode(' AND ', $where) . '
                ORDER BY c.id ASC';
        $st = $pdo->prepare($sql);
        $st->execute($params);
        $rows = $st->fetchAll();

        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="rmut17-cards-' . date('Ymd-His') . '.csv"');
        echo "\xEF\xBB\xBF";
        $out = fopen('php://output', 'w');
        fputcsv($out, ['id', 'card_serial', 'qr_token', 'qr_url', 'status', 'card_type', 'assigned_role', 'university_code', 'university_short_name', 'preassigned_name', 'claimed_user_email', 'claimed_user_name', 'printed_at']);
        foreach ($rows as $r) {
            fputcsv($out, [
                $r['id'],
                $r['card_serial'],
                $r['qr_token'],
                card_qr_url((string)$r['qr_token']),
                $r['status'],
                $r['card_type'],
                $r['assigned_role'],
                $r['uni_code'] ?? '',
                $r['uni_short_name'] ?? '',
                $r['preassigned_name'] ?? '',
                $r['user_email'] ?? '',
                $r['user_full_name'] ?? '',
                $r['printed_at'] ?? '',
            ]);
        }
        fclose($out);
        exit;
    }

    if ($tab === 'checkin') {
        $sessId = (int)($_GET['session_id'] ?? 0);
        $where = $sessId > 0 ? 'WHERE ci.session_id = ?' : '';
        $params = $sessId > 0 ? [$sessId] : [];
        $st = $pdo->prepare(
            "SELECT ci.checked_in_at, s.code AS session_code, s.title AS session_title,
                    c.card_serial, c.qr_token, u.full_name, u.nickname, u.email, u.role,
                    uni.short_name AS uni_short_name
             FROM {$checkinTable} ci
             INNER JOIN {$sessTable} s ON s.id = ci.session_id
             INNER JOIN {$usersTable} u ON u.id = ci.user_id
             LEFT JOIN {$unisTable} uni ON uni.id = u.university_id
             LEFT JOIN {$cardsTable} c ON c.claimed_by_user_id = u.id AND c.status = 'ACTIVE'
             {$where}
             ORDER BY ci.checked_in_at DESC"
        );
        $st->execute($params);
        $rows = $st->fetchAll();

        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="rmut17-checkins-' . date('Ymd-His') . '.csv"');
        echo "\xEF\xBB\xBF";
        $out = fopen('php://output', 'w');
        fputcsv($out, ['checked_in_at', 'session_code', 'session_title', 'card_serial', 'qr_token', 'full_name', 'nickname', 'email', 'university', 'role']);
        foreach ($rows as $r) {
            fputcsv($out, [
                $r['checked_in_at'],
                $r['session_code'],
                $r['session_title'],
                $r['card_serial'] ?? '',
                $r['qr_token'] ?? '',
                $r['full_name'],
                $r['nickname'],
                $r['email'],
                $r['uni_short_name'] ?? '',
                $r['role'],
            ]);
        }
        fclose($out);
        exit;
    }
}

$ok = $err = '';

// =========================================================
// POST ACTIONS
// =========================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $act = (string)($_POST['action_type'] ?? '');
    if (!csrf_verify()) {
        $err = 'CSRF token ไม่ถูกต้อง';
    } elseif ($act === 'batch_generate') {
        $tab = 'cards';
        $count      = max(1, min(200, (int)($_POST['count'] ?? 10)));
        $role       = (string)($_POST['assigned_role'] ?? 'PERFORMER');
        if (!in_array($role, $rolesList, true)) {
            $role = 'PERFORMER';
        }
        $uniId      = (int)($_POST['university_id'] ?? 0) ?: null;
        $cardType   = (string)($_POST['card_type'] ?? 'STANDARD');
        if (!in_array($cardType, ['STANDARD', 'SPARE'], true)) {
            $cardType = 'STANDARD';
        }
        $prefix     = trim((string)($_POST['prefix'] ?? ''));

        $res = admin_generate_batch_cards($count, $role, $uniId, $cardType, $prefix);
        if ($res['ok']) {
            $made = count($res['cards']);
            log_activity($admin['id'], $admin['email'], 'create', 'cards_batch', $made, "สร้างบัตร {$made} ใบ ({$cardType}/{$role})");
            $ok = "สร้างชุดบัตร Smart Pass สำเร็จ {$made} ใบ";
        } else {
            $err = $res['error'];
        }
    } elseif ($act === 'csv_import_preassigned') {
        $tab = 'cards';
        $rawCsv = '';
        if (!empty($_FILES['csv_file']['tmp_name']) && ($_FILES['csv_file']['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_OK) {
            $rawCsv = (string)file_get_contents($_FILES['csv_file']['tmp_name']);
        } elseif (trim((string)($_POST['csv_text'] ?? '')) !== '') {
            $rawCsv = (string)$_POST['csv_text'];
        }

        if (trim($rawCsv) === '') {
            $err = 'กรุณาอัปโหลดไฟล์ CSV หรือวางข้อมูล CSV';
        } else {
            $rawCsv = preg_replace('/^\xEF\xBB\xBF/', '', $rawCsv);
            $lines = preg_split('/\r\n|\r|\n/', trim($rawCsv));
            $imported = 0;
            $updated  = 0;
            $skipped  = 0;

            $findBySerial = $pdo->prepare("SELECT * FROM {$cardsTable} WHERE card_serial = ? LIMIT 1");
            $findByToken  = $pdo->prepare("SELECT * FROM {$cardsTable} WHERE qr_token = ? LIMIT 1");
            $chkToken     = $pdo->prepare("SELECT id FROM {$cardsTable} WHERE qr_token = ? LIMIT 1");

            foreach ($lines as $idx => $line) {
                $line = trim($line);
                if ($line === '') {
                    continue;
                }
                $cols = str_getcsv($line);
                // ข้ามแถวหัวตารางถ้าพบคำว่า card_serial / qr_token / preassigned_name
                if ($idx === 0 && isset($cols[0]) && preg_match('/^(card_serial|qr_token|serial)/i', trim($cols[0]))) {
                    continue;
                }

                $serialOrToken = trim((string)($cols[0] ?? ''));
                $preName       = trim((string)($cols[1] ?? ''));
                $uniCodeRaw    = strtoupper(trim((string)($cols[2] ?? '')));
                $roleRaw       = strtoupper(trim((string)($cols[3] ?? 'PERFORMER')));
                $verifyCode    = trim((string)($cols[4] ?? ''));

                if ($preName === '') {
                    $skipped++;
                    continue;
                }
                if (!in_array($roleRaw, $rolesList, true)) {
                    $roleRaw = 'PERFORMER';
                }

                $uniId = null;
                if ($uniCodeRaw !== '') {
                    if (isset($uniByCode[$uniCodeRaw])) {
                        $uniId = $uniByCode[$uniCodeRaw];
                    } elseif (ctype_digit($uniCodeRaw)) {
                        $uniId = (int)$uniCodeRaw;
                    }
                }
                $codeHash = $verifyCode !== '' ? password_hash($verifyCode, PASSWORD_DEFAULT) : null;

                $existing = null;
                if ($serialOrToken !== '') {
                    $findBySerial->execute([$serialOrToken]);
                    $existing = $findBySerial->fetch();
                    if (!$existing) {
                        $findByToken->execute([$serialOrToken]);
                        $existing = $findByToken->fetch();
                    }
                }

                if ($existing) {
                    if ($existing['status'] === 'ACTIVE') {
                        $skipped++;
                        continue;
                    }
                    $pdo->prepare(
                        "UPDATE {$cardsTable}
                         SET status = 'PRE_ASSIGNED',
                             assigned_role = ?,
                             university_id = COALESCE(?, university_id),
                             preassigned_name = ?,
                             verify_code_hash = COALESCE(?, verify_code_hash)
                         WHERE id = ?"
                    )->execute([$roleRaw, $uniId, $preName, $codeHash, $existing['id']]);
                    $updated++;
                } else {
                    $newToken = '';
                    for ($t = 0; $t < 10; $t++) {
                        $cand = generate_qr_token(7);
                        $chkToken->execute([$cand]);
                        if (!$chkToken->fetch()) {
                            $newToken = $cand;
                            break;
                        }
                    }
                    if ($newToken === '') {
                        $skipped++;
                        continue;
                    }
                    $newSerial = $serialOrToken;
                    if ($newSerial === '') {
                        for ($st = 0; $st < 15; $st++) {
                            $candSer = generate_card_serial($roleRaw, 'STANDARD', null, 6);
                            $findBySerial->execute([$candSer]);
                            if (!$findBySerial->fetch()) {
                                $newSerial = $candSer;
                                break;
                            }
                        }
                    }
                    $pdo->prepare(
                        "INSERT INTO {$cardsTable}
                         (qr_token, card_serial, status, card_type, assigned_role, university_id, preassigned_name, verify_code_hash)
                         VALUES (?, ?, 'PRE_ASSIGNED', 'STANDARD', ?, ?, ?, ?)"
                    )->execute([$newToken, $newSerial, $roleRaw, $uniId, $preName, $codeHash]);
                    $imported++;
                }
            }

            log_activity($admin['id'], $admin['email'], 'create', 'cards_csv', $imported + $updated, "นำเข้า PRE_ASSIGNED ใหม่ {$imported} อัปเดต {$updated} ข้าม {$skipped}");
            $ok = "นำเข้า CSV สำเร็จ: สร้างใหม่ {$imported} ใบ, อัปเดต {$updated} ใบ" . ($skipped > 0 ? ", ข้าม {$skipped} แถว" : '');
        }
    } elseif ($act === 'unbind_card') {
        $tab = 'cards';
        $cardId    = (int)($_POST['card_id'] ?? 0);
        $newStatus = (string)($_POST['new_status'] ?? 'REVOKED');
        $reason    = trim((string)($_POST['reason'] ?? '')) ?: null;
        $res = admin_unbind_card($cardId, $newStatus, $reason);
        if ($res['ok']) {
            log_activity($admin['id'], $admin['email'], 'update', 'card', $cardId, "เปลี่ยนสถานะบัตรเป็น {$newStatus}");
            $ok = "อัปเดตสถานะบัตร #{$cardId} เป็น {$newStatus} เรียบร้อยแล้ว";
        } else {
            $err = $res['error'];
        }
    } elseif ($act === 'swap_spare') {
        $tab = 'cards';
        $lostId  = (int)($_POST['lost_card_id'] ?? 0);
        $spareId = (int)($_POST['spare_card_id'] ?? 0);
        $res = admin_swap_to_spare_card($lostId, $spareId);
        if ($res['ok']) {
            log_activity($admin['id'], $admin['email'], 'update', 'card_swap', $lostId, "โอนย้ายบัตร #{$lostId} ไปบัตรสำรอง #{$spareId}");
            $ok = "โอนย้ายสิทธิ์ไปยังบัตรสำรอง (#{$spareId}) เรียบร้อยแล้ว";
        } else {
            $err = $res['error'];
        }
    } elseif ($act === 'mark_printed') {
        $tab = 'idcard';
        $ids = array_values(array_filter(array_map('intval', (array)($_POST['card_ids'] ?? [])), static fn($v) => $v > 0));
        if (!$ids) {
            $err = 'ไม่มีรายการบัตรให้ทำเครื่องหมาย';
        } else {
            $placeholders = implode(',', array_fill(0, count($ids), '?'));
            $pdo->prepare("UPDATE {$cardsTable} SET printed_at = NOW() WHERE id IN ({$placeholders})")->execute($ids);
            log_activity($admin['id'], $admin['email'], 'update', 'cards_print', count($ids), 'ทำเครื่องหมายพิมพ์บัตรแล้ว ' . count($ids) . ' ใบ');
            $ok = 'บันทึกสถานะพิมพ์แล้วจำนวน ' . count($ids) . ' ใบ';
        }
    } elseif ($act === 'save_a6_layout') {
        $tab = 'idcard';
        $rawJson = (string)($_POST['layout_json'] ?? '');
        $decoded = json_decode($rawJson, true);
        if (!is_array($decoded)) {
            $err = 'ข้อมูล Layout ไม่ถูกต้อง';
        } else {
            $settingsTable = tbl('settings');
            $curRow = $pdo->prepare("SELECT setting_value FROM {$settingsTable} WHERE setting_key = 'idcard_a6_layout' LIMIT 1");
            $curRow->execute();
            $curDecoded = json_decode((string)$curRow->fetchColumn(), true) ?: [];

            $guidePath = (string)($curDecoded['guide_image'] ?? '');
            if (!empty($_POST['remove_guide'])) {
                $guidePath = '';
            }
            if (isset($_FILES['guide_image']) && ($_FILES['guide_image']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
                $up = handle_upload($_FILES['guide_image'], 'frames', [
                    'image/png'  => 'png',
                    'image/jpeg' => 'jpg',
                    'image/webp' => 'webp',
                ], 5 * 1024 * 1024);
                if (!$up['ok']) {
                    $err = $up['error'];
                } elseif (!empty($up['path'])) {
                    $guidePath = $up['path'];
                }
            }

            if ($err === '') {
                $orientation = ($decoded['orientation'] ?? 'portrait') === 'landscape' ? 'landscape' : 'portrait';
                $mode        = ($decoded['mode'] ?? 'full') === 'overlay' ? 'overlay' : 'full';
                $maxW = $orientation === 'landscape' ? 148 : 105;
                $maxH = $orientation === 'landscape' ? 105 : 148;
                $clamp = static fn($v, $min, $max) => round(max($min, min($max, (float)$v)), 1);
                $normText = static function ($src, $def) use ($clamp, $maxW, $maxH) {
                    $align = in_array(($src['align'] ?? ''), ['left', 'center', 'right'], true) ? $src['align'] : $def['align'];
                    return [
                        'show'  => !empty($src['show']),
                        'x'     => $clamp($src['x'] ?? $def['x'], 0, $maxW - 5),
                        'y'     => $clamp($src['y'] ?? $def['y'], 0, $maxH - 5),
                        'w'     => $clamp($src['w'] ?? $def['w'], 15, $maxW),
                        'size'  => $clamp($src['size'] ?? $def['size'], 6, 36),
                        'align' => $align,
                    ];
                };

                $cleanLayout = [
                    'orientation' => $orientation,
                    'mode'        => $mode,
                    'guide_image' => $guidePath,
                    'show_border' => !empty($decoded['show_border']),
                    'qr'          => [
                        'show' => !isset($decoded['qr']['show']) || !empty($decoded['qr']['show']),
                        'x'    => $clamp($decoded['qr']['x'] ?? 32, 0, $maxW - 10),
                        'y'    => $clamp($decoded['qr']['y'] ?? 46, 0, $maxH - 10),
                        'size' => $clamp($decoded['qr']['size'] ?? 41, 15, min($maxW, $maxH)),
                    ],
                    'serial' => $normText($decoded['serial'] ?? [], ['x' => 12, 'y' => 92, 'w' => 81, 'size' => 10, 'align' => 'center']),
                    'name'   => $normText($decoded['name'] ?? [], ['x' => 10, 'y' => 103, 'w' => 85, 'size' => 14, 'align' => 'center']),
                    'role'   => $normText($decoded['role'] ?? [], ['x' => 22, 'y' => 116, 'w' => 61, 'size' => 10, 'align' => 'center']),
                    'uni'    => $normText($decoded['uni'] ?? [], ['x' => 10, 'y' => 127, 'w' => 85, 'size' => 11, 'align' => 'center']),
                ];

                $jsonOut = json_encode($cleanLayout, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                $pdo->prepare(
                    "INSERT INTO {$settingsTable} (setting_key, setting_value)
                     VALUES ('idcard_a6_layout', ?)
                     ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)"
                )->execute([$jsonOut]);
                log_activity($admin['id'], $admin['email'], 'update', 'idcard_a6_layout', null, "บันทึก Layout พิมพ์บัตร A6 ({$orientation}/{$mode})");
                $ok = 'บันทึกค่า Layout พิมพ์บัตรขนาด A6 เรียบร้อยแล้ว';
            }
        }
    } elseif ($act === 'reset_a6_layout') {
        $tab = 'idcard';
        $pdo->prepare('DELETE FROM ' . tbl('settings') . " WHERE setting_key = 'idcard_a6_layout'")->execute();
        log_activity($admin['id'], $admin['email'], 'delete', 'idcard_a6_layout', null, 'รีเซ็ต Layout พิมพ์บัตร A6 เป็นค่าเริ่มต้น');
        $ok = 'รีเซ็ต Layout พิมพ์บัตร A6 เป็นค่าเริ่มต้นแล้ว';
    } elseif ($act === 'participant_role') {
        $tab = 'participants';
        $userId  = (int)($_POST['user_id'] ?? 0);
        $newRole = (string)($_POST['new_role'] ?? 'PERFORMER');
        if (!in_array($newRole, ['GUEST', 'LEADER', 'PERFORMER', 'STAFF'], true)) {
            $err = 'บทบาทไม่ถูกต้อง';
        } elseif ($userId <= 0) {
            $err = 'ไม่พบผู้ใช้งาน';
        } else {
            $pdo->prepare("UPDATE {$usersTable} SET role = ? WHERE id = ? AND role != 'ADMIN'")->execute([$newRole, $userId]);
            log_activity($admin['id'], $admin['email'], 'update', 'user_role', $userId, "เปลี่ยนบทบาทผู้ใช้ #{$userId} เป็น {$newRole}");
            $ok = "อัปเดตบทบาทผู้เข้าร่วมเป็น {$newRole} เรียบร้อยแล้ว";
        }
    } elseif ($act === 'participant_toggle') {
        $tab = 'participants';
        $userId = (int)($_POST['user_id'] ?? 0);
        $pdo->prepare("UPDATE {$usersTable} SET is_active = 1 - is_active WHERE id = ? AND role != 'ADMIN'")->execute([$userId]);
        log_activity($admin['id'], $admin['email'], 'update', 'user_active', $userId, "สลับสถานะใช้งานผู้ใช้ #{$userId}");
        $ok = 'อัปเดตสถานะผู้เข้าร่วมแล้ว';
    } elseif ($act === 'create_session') {
        $tab = 'checkin';
        $code   = strtoupper(trim((string)($_POST['code'] ?? '')));
        $title  = trim((string)($_POST['title'] ?? ''));
        $venue  = trim((string)($_POST['venue'] ?? ''));
        $starts = trim((string)($_POST['starts_at'] ?? '')) ?: null;
        $ends   = trim((string)($_POST['ends_at'] ?? '')) ?: null;
        $active = isset($_POST['is_active']) ? 1 : 0;

        if ($code === '' || $title === '') {
            $err = 'กรุณากรอกรหัสรอบและชื่อรอบเช็กอิน';
        } else {
            try {
                $pdo->prepare(
                    "INSERT INTO {$sessTable} (code, title, venue, starts_at, ends_at, is_active) VALUES (?, ?, ?, ?, ?, ?)"
                )->execute([$code, $title, $venue, $starts, $ends, $active]);
                $newId = (int)$pdo->lastInsertId();
                log_activity($admin['id'], $admin['email'], 'create', 'checkin_session', $newId, $code . ' · ' . $title);
                $ok = "สร้างรอบเช็กอิน {$code} เรียบร้อยแล้ว";
            } catch (Throwable $e) {
                $err = 'สร้างรอบเช็กอินไม่สำเร็จ (รหัสอาจซ้ำ): ' . $e->getMessage();
            }
        }
    } elseif ($act === 'toggle_session') {
        $tab = 'checkin';
        $sessId = (int)($_POST['session_id'] ?? 0);
        $pdo->prepare("UPDATE {$sessTable} SET is_active = 1 - is_active WHERE id = ?")->execute([$sessId]);
        log_activity($admin['id'], $admin['email'], 'update', 'checkin_session', $sessId, 'เปิด/ปิดรอบเช็กอิน ID ' . $sessId);
        $ok = 'อัปเดตสถานะรอบเช็กอินแล้ว';
    } elseif ($act === 'do_checkin') {
        $tab = 'checkin';
        $sessId = (int)($_POST['session_id'] ?? 0);
        $rawCode = trim((string)($_POST['code_input'] ?? ''));

        // แยก token จาก URL เช่น https://.../c/abc1234 หรือ ?t=abc1234
        $tokenOrSerial = $rawCode;
        if (preg_match('~/c/([A-Za-z0-9_-]+)~', $rawCode, $m)) {
            $tokenOrSerial = $m[1];
        } elseif (preg_match('~[?&]t=([A-Za-z0-9_-]+)~', $rawCode, $m)) {
            $tokenOrSerial = $m[1];
        }

        if ($sessId <= 0) {
            $err = 'กรุณาเลือกรอบเช็กอินที่เปิดใช้งาน';
        } elseif ($tokenOrSerial === '') {
            $err = 'กรุณาสแกน QR หรือกรอกรหัสบัตร';
        } else {
            $stSess = $pdo->prepare("SELECT * FROM {$sessTable} WHERE id = ? LIMIT 1");
            $stSess->execute([$sessId]);
            $sess = $stSess->fetch();

            $stCard = $pdo->prepare(
                "SELECT c.*, u.full_name, u.nickname, u.email, uni.short_name AS uni_short_name
                 FROM {$cardsTable} c
                 LEFT JOIN {$usersTable} u ON u.id = c.claimed_by_user_id
                 LEFT JOIN {$unisTable} uni ON uni.id = COALESCE(u.university_id, c.university_id)
                 WHERE c.qr_token = ? OR c.card_serial = ?
                 LIMIT 1"
            );
            $stCard->execute([$tokenOrSerial, $tokenOrSerial]);
            $card = $stCard->fetch();

            if (!$sess || (int)$sess['is_active'] !== 1) {
                $err = 'รอบเช็กอินนี้ปิดรับการเช็กอินแล้ว';
            } elseif (!$card) {
                $err = 'ไม่พบบัตรรหัส "' . $tokenOrSerial . '" ในระบบ';
            } elseif ($card['status'] !== 'ACTIVE' || empty($card['claimed_by_user_id'])) {
                $err = 'บัตร ' . ($card['card_serial'] ?: $card['qr_token']) . ' ยังไม่ได้ลงทะเบียนใช้งาน (สถานะ: ' . $card['status'] . ')';
            } else {
                $chkDup = $pdo->prepare("SELECT checked_in_at FROM {$checkinTable} WHERE session_id = ? AND user_id = ? LIMIT 1");
                $chkDup->execute([$sessId, $card['claimed_by_user_id']]);
                $dup = $chkDup->fetch();
                if ($dup) {
                    $ok = ($card['full_name'] ?: $card['nickname']) . ' (' . ($card['uni_short_name'] ?: '-') . ') เช็กอินรอบนี้แล้วเมื่อ ' . $dup['checked_in_at'];
                } else {
                    $pdo->prepare("INSERT INTO {$checkinTable} (session_id, user_id, staff_user_id) VALUES (?, ?, NULL)")
                        ->execute([$sessId, $card['claimed_by_user_id']]);
                    log_activity($admin['id'], $admin['email'], 'create', 'checkin', (int)$card['claimed_by_user_id'], $sess['code'] . ': ' . ($card['card_serial'] ?: $card['qr_token']));
                    $ok = 'เช็กอินสำเร็จ: ' . ($card['full_name'] ?: $card['nickname']) . ' (' . ($card['uni_short_name'] ?: '-') . ')';
                }
            }
        }
    }
}

$subtabs = [
    ['label' => 'จัดการบัตร Smart Pass', 'href' => base_url('admin/registration.php?tab=cards'),        'active' => $tab === 'cards'],
    ['label' => 'พิมพ์ ID Card (A6)',    'href' => base_url('admin/registration.php?tab=idcard'),       'active' => $tab === 'idcard'],
    ['label' => 'ผู้เข้าร่วม & STAFF',   'href' => base_url('admin/registration.php?tab=participants'), 'active' => $tab === 'participants'],
    ['label' => 'เช็กอินหน้างาน',         'href' => base_url('admin/registration.php?tab=checkin'),      'active' => $tab === 'checkin'],
];

$titles = [
    'cards'        => 'จัดการบัตร Smart Pass & CSV',
    'idcard'       => 'พิมพ์ ID Card / AD Card (ขนาด A6)',
    'participants' => 'รายชื่อผู้เข้าร่วม & จัดการ STAFF',
    'checkin'      => 'เช็กอินหน้างานด้วย QR / กล้อง',
];
$subtitles = [
    'cards'        => 'สร้างบัตรแบบกลุ่ม นำเข้า CSV สำหรับ PRE_ASSIGNED ส่งออก Data Merge และโอนบัตรสำรอง',
    'idcard'       => 'จัดวางตำแหน่ง QR และข้อมูลบนกระดาษ A6 (105×148 มม.) บันทึกค่าเก็บไว้ และสั่งพิมพ์',
    'participants' => 'ค้นหาผู้เข้าร่วมงานตาม มทร. / บทบาท และแต่งตั้งหรือถอดถอนสิทธิ์ STAFF',
    'checkin'      => 'สร้างและเปิด/ปิดรอบเช็กอิน สแกน QR ด้วยกล้องหรือเครื่องยิงบาร์โค้ด และส่งออก CSV',
];

$opts = [
    'subtitle' => $subtitles[$tab],
    'subtabs'  => $subtabs,
];
if ($ok || $err) {
    $opts['toast'] = ['msg' => $ok ?: $err, 'type' => $ok ? 'ok' : 'err'];
}

render_admin_header($titles[$tab], 'registration', $admin, $opts);
?>

<?php if ($tab === 'cards'): ?>
  <?php
    $cardStats = $pdo->query(
        "SELECT status, COUNT(*) AS cnt FROM {$cardsTable} GROUP BY status"
    )->fetchAll(PDO::FETCH_KEY_PAIR);
    $totalCards = array_sum(array_map('intval', $cardStats));

    $fStatus = (string)($_GET['status'] ?? '');
    $fUni    = (int)($_GET['university_id'] ?? 0);
    $fRole   = (string)($_GET['role'] ?? '');
    $fType   = (string)($_GET['card_type'] ?? '');
    $fQ      = trim((string)($_GET['q'] ?? ''));

    $where = ['1=1'];
    $params = [];
    if ($fStatus !== '' && in_array($fStatus, ['UNCLAIMED', 'PRE_ASSIGNED', 'ACTIVE', 'LOST', 'REVOKED'], true)) {
        $where[] = 'c.status = ?';
        $params[] = $fStatus;
    }
    if ($fUni > 0) {
        $where[] = 'c.university_id = ?';
        $params[] = $fUni;
    }
    if ($fRole !== '' && in_array($fRole, $rolesList, true)) {
        $where[] = 'c.assigned_role = ?';
        $params[] = $fRole;
    }
    if ($fType !== '' && in_array($fType, ['STANDARD', 'SPARE'], true)) {
        $where[] = 'c.card_type = ?';
        $params[] = $fType;
    }
    if ($fQ !== '') {
        $where[] = '(c.card_serial LIKE ? OR c.qr_token LIKE ? OR c.preassigned_name LIKE ? OR u.full_name LIKE ? OR u.email LIKE ?)';
        $like = '%' . $fQ . '%';
        array_push($params, $like, $like, $like, $like, $like);
    }

    $stCards = $pdo->prepare(
        "SELECT c.*, uni.short_name AS uni_short_name, uni.code AS uni_code,
                u.email AS user_email, u.full_name AS user_full_name, u.nickname AS user_nickname
         FROM {$cardsTable} c
         LEFT JOIN {$unisTable} uni ON uni.id = c.university_id
         LEFT JOIN {$usersTable} u ON u.id = c.claimed_by_user_id
         WHERE " . implode(' AND ', $where) . '
         ORDER BY c.id DESC
         LIMIT 150'
    );
    $stCards->execute($params);
    $cards = $stCards->fetchAll();

    $sparePool = $pdo->query(
        "SELECT id, card_serial, qr_token, card_type FROM {$cardsTable}
         WHERE status = 'UNCLAIMED'
         ORDER BY FIELD(card_type, 'SPARE', 'STANDARD'), id ASC
         LIMIT 100"
    )->fetchAll();

    $exportQs = http_build_query([
        'tab'           => 'cards',
        'export'        => 'csv',
        'status'        => $fStatus,
        'university_id' => $fUni ?: '',
        'role'          => $fRole,
        'card_type'     => $fType,
        'q'             => $fQ,
    ]);
  ?>

  <section class="ov-kpis">
    <article class="g-card kpi">
      <div class="kpi__top"><span class="kpi__label">บัตรทั้งหมด</span><span class="kpi__ic" aria-hidden="true"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="5" width="18" height="14" rx="2"/><circle cx="9" cy="12" r="2"/><path d="M15 10h3"/><path d="M15 14h3"/></svg></span></div>
      <div class="kpi__val"><?= e(th_digits($totalCards)) ?></div>
      <div class="kpi__meta">UNCLAIMED <?= e(th_digits((int)($cardStats['UNCLAIMED'] ?? 0))) ?></div>
    </article>
    <article class="g-card kpi">
      <div class="kpi__top"><span class="kpi__label">PRE_ASSIGNED</span><span class="kpi__ic" aria-hidden="true"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect width="8" height="4" x="8" y="2" rx="1"/><path d="M16 4h2a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h2"/></svg></span></div>
      <div class="kpi__val"><?= e(th_digits((int)($cardStats['PRE_ASSIGNED'] ?? 0))) ?></div>
      <div class="kpi__meta">รอผู้เข้าร่วมยืนยันด้วยรหัส</div>
    </article>
    <article class="g-card kpi">
      <div class="kpi__top"><span class="kpi__label">ใช้งานอยู่ (ACTIVE)</span><span class="kpi__ic" aria-hidden="true"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><path d="m9 11 3 3L22 4"/></svg></span></div>
      <div class="kpi__val"><?= e(th_digits((int)($cardStats['ACTIVE'] ?? 0))) ?></div>
      <div class="kpi__meta">ผูกบัญชี Google แล้ว</div>
    </article>
    <article class="g-card kpi">
      <div class="kpi__top"><span class="kpi__label">LOST / REVOKED</span><span class="kpi__ic" aria-hidden="true"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><path d="m4.9 4.9 14.2 14.2"/></svg></span></div>
      <div class="kpi__val"><?= e(th_digits((int)($cardStats['LOST'] ?? 0) + (int)($cardStats['REVOKED'] ?? 0))) ?></div>
      <div class="kpi__meta">ระงับหรือโอนบัตรสำรองแล้ว</div>
    </article>
  </section>

  <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(320px,1fr));gap:18px;margin-bottom:20px">
    <section class="g-card">
      <div class="g-card__head">
        <div>
          <h2 class="g-card__title">สร้างชุดบัตรแบบกลุ่ม (Batch Generate)</h2>
          <p class="g-card__sub">สร้างบัตรสถานะ UNCLAIMED พร้อม QR Token แบบสุ่มปลอดภัย</p>
        </div>
      </div>
      <form method="post" style="display:grid;gap:12px">
        <?= csrf_field() ?>
        <input type="hidden" name="action_type" value="batch_generate">
        <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(130px,1fr));gap:12px">
          <div class="field">
            <label class="field__label" for="bg_cnt">จำนวน (1-200)</label>
            <input class="field__input" id="bg_cnt" name="count" type="number" min="1" max="200" value="10" required>
          </div>
          <div class="field">
            <label class="field__label" for="bg_prefix">Prefix Serial (ไม่บังคับ)</label>
            <input class="field__input" id="bg_prefix" name="prefix" type="text" value="" placeholder="อัตโนมัติตาม Role (LD / PF / ST / SP)" maxlength="16">
          </div>
          <div class="field">
            <label class="field__label" for="bg_type">ประเภทบัตร</label>
            <select class="field__input" id="bg_type" name="card_type">
              <option value="STANDARD">STANDARD (บัตรปกติ)</option>
              <option value="SPARE">SPARE (บัตรสำรอง)</option>
            </select>
          </div>
        </div>
        <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(160px,1fr));gap:12px">
          <div class="field">
            <label class="field__label" for="bg_role">บทบาทเริ่มต้น</label>
            <select class="field__input" id="bg_role" name="assigned_role">
              <?php foreach ($rolesList as $rl): ?>
                <option value="<?= e($rl) ?>"><?= e($rl . ' · ' . $roleLabels[$rl]) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="field">
            <label class="field__label" for="bg_uni">สังกัด มทร. (ถ้ามี)</label>
            <select class="field__input" id="bg_uni" name="university_id">
              <option value="">— ให้ผู้ถือเลือกเองตอนเคลม —</option>
              <?php foreach ($unis as $u): ?>
                <option value="<?= (int)$u['id'] ?>"><?= e(($u['code'] ? $u['code'] . ' · ' : '') . $u['short_name']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
        </div>
        <div style="display:flex;justify-content:flex-end">
          <button type="submit" class="btn btn--accent">+ สร้างชุดบัตร</button>
        </div>
      </form>
    </section>

    <section class="g-card">
      <div class="g-card__head">
        <div>
          <h2 class="g-card__title">นำเข้า CSV สำหรับ PRE_ASSIGNED</h2>
          <p class="g-card__sub">คอลัมน์: <code>card_serial,preassigned_name,university_code,assigned_role,verify_code</code></p>
        </div>
      </div>
      <form method="post" enctype="multipart/form-data" style="display:grid;gap:12px">
        <?= csrf_field() ?>
        <input type="hidden" name="action_type" value="csv_import_preassigned">
        <div class="field">
          <label class="field__label" for="csv_file">อัปโหลดไฟล์ .csv (UTF-8)</label>
          <input class="field__input" id="csv_file" name="csv_file" type="file" accept=".csv,text/csv">
        </div>
        <div class="field">
          <label class="field__label" for="csv_text">หรือวางข้อมูล CSV ที่นี่</label>
          <textarea class="field__input" id="csv_text" name="csv_text" rows="3" style="font-family:var(--font-mono);font-size:.8rem" placeholder="RMUT17-0010,นายสมชาย ใจดี,RMUTP,PERFORMER,1234"></textarea>
        </div>
        <div style="display:flex;justify-content:space-between;align-items:center;gap:10px;flex-wrap:wrap">
          <small style="opacity:.7">หาก <code>card_serial</code> ซ้ำกับบัตรที่ยังไม่เคลม ระบบจะอัปเดตให้ทันที</small>
          <button type="submit" class="btn btn--accent">นำเข้า PRE_ASSIGNED</button>
        </div>
      </form>
    </section>
  </div>

  <section class="g-card">
    <div class="g-card__head">
      <div>
        <h2 class="g-card__title">รายการบัตร Smart Pass (แสดงสูงสุด ๑๕๐ รายการล่าสุด)</h2>
        <p class="g-card__sub">ค้นหา ปลดล็อก/ยกเลิกบัตร หรือโอนย้ายไปยังบัตรสำรอง (SPARE)</p>
      </div>
      <div class="g-card__tools" style="display:flex;gap:8px;flex-wrap:wrap">
        <a class="btn btn--ghost btn--sm" href="<?= e(base_url('admin/registration.php?' . $exportQs)) ?>">ส่งออก CSV (Data Merge)</a>
      </div>
    </div>

    <form method="get" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(150px,1fr));gap:10px;margin-bottom:14px;align-items:end">
      <input type="hidden" name="tab" value="cards">
      <div class="field">
        <label class="field__label" for="fc_q">ค้นหา</label>
        <input class="field__input" id="fc_q" name="q" type="search" value="<?= e($fQ) ?>" placeholder="Serial, Token, ชื่อ, อีเมล...">
      </div>
      <div class="field">
        <label class="field__label" for="fc_status">สถานะ</label>
        <select class="field__input" id="fc_status" name="status">
          <option value="">ทุกสถานะ</option>
          <?php foreach (['UNCLAIMED', 'PRE_ASSIGNED', 'ACTIVE', 'LOST', 'REVOKED'] as $st): ?>
            <option value="<?= $st ?>" <?= $fStatus === $st ? 'selected' : '' ?>><?= $st ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="field">
        <label class="field__label" for="fc_uni">มทร.</label>
        <select class="field__input" id="fc_uni" name="university_id">
          <option value="">ทุกสถาบัน</option>
          <?php foreach ($unis as $u): ?>
            <option value="<?= (int)$u['id'] ?>" <?= $fUni === (int)$u['id'] ? 'selected' : '' ?>><?= e($u['short_name']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="field">
        <label class="field__label" for="fc_role">บทบาท</label>
        <select class="field__input" id="fc_role" name="role">
          <option value="">ทุกบทบาท</option>
          <?php foreach ($rolesList as $rl): ?>
            <option value="<?= $rl ?>" <?= $fRole === $rl ? 'selected' : '' ?>><?= $rl ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div style="display:flex;gap:8px">
        <button type="submit" class="btn btn--accent btn--sm">กรอง</button>
        <a class="btn btn--ghost btn--sm" href="<?= e(base_url('admin/registration.php?tab=cards')) ?>">ล้าง</a>
      </div>
    </form>

    <div class="table-scroll">
      <table class="cm-table">
        <thead>
          <tr>
            <th>Serial / QR Token</th>
            <th>ประเภท &amp; บทบาท</th>
            <th>สังกัด มทร.</th>
            <th>สถานะ</th>
            <th>ผู้ถือบัตร / ชื่อที่กำหนด</th>
            <th style="text-align:right">จัดการบัตร</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($cards as $c): ?>
            <?php
              $stBadge = match ($c['status']) {
                  'ACTIVE'       => 'badge--ok',
                  'PRE_ASSIGNED' => 'badge--accent',
                  'UNCLAIMED'    => 'badge--neutral',
                  'LOST', 'REVOKED' => 'badge--danger',
                  default        => 'badge--neutral',
              };
            ?>
            <tr>
              <td>
                <strong><?= e($c['card_serial'] ?: '—') ?></strong><br>
                <small><a href="<?= e(card_url((string)$c['qr_token'])) ?>" target="_blank" rel="noopener" style="text-decoration:underline"><code><?= e($c['qr_token']) ?></code></a></small>
              </td>
              <td>
                <span class="badge badge--neutral"><?= e($c['card_type']) ?></span>
                <span class="badge badge--accent"><?= e($c['assigned_role']) ?></span>
              </td>
              <td><?= e($c['uni_short_name'] ?: '—') ?></td>
              <td><span class="badge <?= $stBadge ?>"><?= e($c['status']) ?></span></td>
              <td>
                <?php if (!empty($c['claimed_by_user_id'])): ?>
                  <strong><?= e($c['user_full_name'] ?: $c['user_nickname']) ?></strong><br>
                  <small style="opacity:.7"><?= e($c['user_email']) ?></small>
                <?php elseif (!empty($c['preassigned_name'])): ?>
                  <strong><?= e($c['preassigned_name']) ?></strong><br>
                  <small style="opacity:.65">รอกรอกรหัสยืนยัน</small>
                <?php else: ?>
                  <span style="opacity:.55">ยังไม่มีผู้ถือบัตร</span>
                <?php endif; ?>
              </td>
              <td style="text-align:right;white-space:nowrap">
                <?php if ($c['status'] === 'ACTIVE' && !empty($sparePool)): ?>
                  <form method="post" style="display:inline-flex;gap:4px;align-items:center;margin-right:4px" data-confirm="ยืนยันโอนสิทธิ์บัตรนี้ไปยังบัตรสำรอง (บัตรเดิมจะถูกตั้งเป็น LOST)?">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action_type" value="swap_spare">
                    <input type="hidden" name="lost_card_id" value="<?= (int)$c['id'] ?>">
                    <select name="spare_card_id" class="field__input" style="padding:4px 6px;font-size:.78rem;width:auto;min-width:130px" required>
                      <option value="">เลือกบัตรสำรอง...</option>
                      <?php foreach ($sparePool as $sp): ?>
                        <option value="<?= (int)$sp['id'] ?>"><?= e(($sp['card_serial'] ?: $sp['qr_token']) . ' [' . $sp['card_type'] . ']') ?></option>
                      <?php endforeach; ?>
                    </select>
                    <button type="submit" class="btn btn--ghost btn--sm">Swap</button>
                  </form>
                <?php endif; ?>

                <?php if ($c['status'] !== 'UNCLAIMED'): ?>
                  <form method="post" style="display:inline" data-confirm="ปลดการผูกบัตรและรีเซ็ตกลับเป็น UNCLAIMED?">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action_type" value="unbind_card">
                    <input type="hidden" name="card_id" value="<?= (int)$c['id'] ?>">
                    <input type="hidden" name="new_status" value="UNCLAIMED">
                    <button type="submit" class="btn btn--ghost btn--sm">Unbind</button>
                  </form>
                <?php endif; ?>

                <?php if ($c['status'] !== 'REVOKED'): ?>
                  <form method="post" style="display:inline" data-confirm="ยืนยันระงับบัตร <?= e($c['card_serial'] ?: $c['qr_token']) ?> (REVOKED)?">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action_type" value="unbind_card">
                    <input type="hidden" name="card_id" value="<?= (int)$c['id'] ?>">
                    <input type="hidden" name="new_status" value="REVOKED">
                    <button type="submit" class="btn btn--danger btn--sm">Revoke</button>
                  </form>
                <?php endif; ?>
              </td>
            </tr>
          <?php endforeach; ?>
          <?php if (!$cards): ?>
            <tr><td colspan="6" style="text-align:center;color:var(--ink-3)">ไม่พบบัตรตามเงื่อนไขที่ค้นหา</td></tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </section>

<?php elseif ($tab === 'idcard'): ?>
  <?php
    $pUni     = (int)($_GET['university_id'] ?? 0);
    $pRole    = (string)($_GET['role'] ?? '');
    $pStatus  = (string)($_GET['status'] ?? '');
    $pPrinted = (string)($_GET['printed'] ?? 'all');
    $pLimit   = max(8, min(120, (int)($_GET['limit'] ?? 24)));

    $cntAll     = (int)$pdo->query("SELECT COUNT(*) FROM {$cardsTable}")->fetchColumn();
    $cntPrinted = (int)$pdo->query("SELECT COUNT(*) FROM {$cardsTable} WHERE printed_at IS NOT NULL")->fetchColumn();

    $where = ["c.status IN ('UNCLAIMED','PRE_ASSIGNED','ACTIVE')"];
    $params = [];
    if ($pUni > 0) {
        $where[] = 'c.university_id = ?';
        $params[] = $pUni;
    }
    if ($pRole !== '' && in_array($pRole, $rolesList, true)) {
        $where[] = 'c.assigned_role = ?';
        $params[] = $pRole;
    }
    if ($pStatus !== '' && in_array($pStatus, ['UNCLAIMED', 'PRE_ASSIGNED', 'ACTIVE'], true)) {
        $where = ['c.status = ?'];
        array_unshift($params, $pStatus);
    }
    if ($pPrinted === 'unprinted') {
        $where[] = 'c.printed_at IS NULL';
    } elseif ($pPrinted === 'printed') {
        $where[] = 'c.printed_at IS NOT NULL';
    }

    $stPrint = $pdo->prepare(
        "SELECT c.*, uni.short_name AS uni_short_name, uni.color_hex AS uni_color,
                u.full_name AS user_full_name, u.nickname AS user_nickname
         FROM {$cardsTable} c
         LEFT JOIN {$unisTable} uni ON uni.id = COALESCE(c.university_id, 0)
         LEFT JOIN {$usersTable} u ON u.id = c.claimed_by_user_id
         WHERE " . implode(' AND ', $where) . "
         ORDER BY c.id ASC
         LIMIT {$pLimit}"
    );
    $stPrint->execute($params);
    $printCards = $stPrint->fetchAll();
    $defaultA6Layout = [
        'orientation' => 'portrait',
        'mode'        => 'full',
        'guide_image' => '',
        'show_border' => true,
        'qr'          => ['show' => true, 'x' => 32, 'y' => 46, 'size' => 41],
        'serial'      => ['show' => true, 'x' => 12, 'y' => 92, 'w' => 81, 'size' => 10, 'align' => 'center'],
        'name'        => ['show' => true, 'x' => 10, 'y' => 103, 'w' => 85, 'size' => 14, 'align' => 'center'],
        'role'        => ['show' => true, 'x' => 22, 'y' => 116, 'w' => 61, 'size' => 10, 'align' => 'center'],
        'uni'         => ['show' => true, 'x' => 10, 'y' => 127, 'w' => 85, 'size' => 11, 'align' => 'center'],
    ];
    $savedA6Stmt = $pdo->prepare("SELECT setting_value FROM " . tbl('settings') . " WHERE setting_key = 'idcard_a6_layout' LIMIT 1");
    $savedA6Stmt->execute();
    $savedA6Raw = (string)($savedA6Stmt->fetchColumn() ?: '');
    $savedA6 = $savedA6Raw !== '' ? (json_decode($savedA6Raw, true) ?: []) : [];
    $a6Layout = array_replace_recursive($defaultA6Layout, $savedA6);
    $a6IsLand = ($a6Layout['orientation'] ?? 'portrait') === 'landscape';
    $a6W = $a6IsLand ? 148 : 105;
    $a6H = $a6IsLand ? 105 : 148;
    $a6IsOverlay = ($a6Layout['mode'] ?? 'full') === 'overlay';
    $a6GuideUrl = !empty($a6Layout['guide_image']) ? base_url((string)$a6Layout['guide_image']) : '';
  ?>

  <style>
    .a6-editor-wrap {
      display: grid;
      grid-template-columns: minmax(280px, auto) 1fr;
      gap: 20px;
      align-items: start;
    }
    @media (max-width: 980px) {
      .a6-editor-wrap { grid-template-columns: 1fr; }
    }
    .a6-stage-shell {
      display: flex;
      flex-direction: column;
      align-items: center;
      gap: 8px;
      padding: 14px;
      border-radius: 14px;
      background: var(--surface-sunken, rgba(128,128,128,.08));
      border: 1px dashed var(--line-strong, rgba(128,128,128,.25));
    }
    .a6-stage {
      position: relative;
      background: #ffffff;
      color: #18181b;
      border: 1px solid #cbd5e1;
      border-radius: 6px;
      box-shadow: 0 10px 28px rgba(0,0,0,.14);
      overflow: hidden;
      user-select: none;
      touch-action: none;
    }
    .a6-stage__guide {
      position: absolute;
      inset: 0;
      width: 100%;
      height: 100%;
      object-fit: cover;
      opacity: .72;
      pointer-events: none;
    }
    .a6-el {
      position: absolute;
      cursor: move;
      border: 1px dashed rgba(124, 58, 237, .55);
      background: rgba(124, 58, 237, .06);
      border-radius: 4px;
      box-sizing: border-box;
      line-height: 1.25;
      color: #18181b;
      padding: 1px 3px;
    }
    .a6-el.is-selected {
      border: 1.5px solid #7c3aed;
      background: rgba(124, 58, 237, .12);
      z-index: 5;
    }
    .a6-el.is-hidden { opacity: .25; }

    .idcard-sheet {
      display: flex;
      flex-wrap: wrap;
      gap: 16px;
      justify-content: flex-start;
    }
    .idcard-a6-page {
      position: relative;
      width: var(--a6-w, 105mm);
      height: var(--a6-h, 148mm);
      background: #ffffff;
      color: #18181b;
      border: 1px solid #d4d4d8;
      border-radius: 4px;
      overflow: hidden;
      box-shadow: 0 6px 20px rgba(0,0,0,.08);
      flex: none;
      box-sizing: border-box;
    }
    .idcard-a6-page strong { color: #18181b; }
    .idcard-a6-page .a6-guide-bg {
      position: absolute;
      inset: 0;
      width: 100%;
      height: 100%;
      object-fit: cover;
      opacity: .35;
      pointer-events: none;
    }
    .idcard-a6-page .a6-full-chrome {
      position: absolute;
      inset: 0;
      pointer-events: none;
    }
    .idcard-a6-page.is-overlay .a6-full-chrome { display: none; }
    .idcard-a6-field {
      position: absolute;
      box-sizing: border-box;
      line-height: 1.25;
      color: #18181b;
      word-break: break-word;
    }
    .idcard-a6-field--role span {
      display: inline-block;
      padding: 2px 8px;
      border-radius: 999px;
      background: #f5f3ff;
      color: #6d28d9;
      border: 1px solid #ddd6fe;
      font-weight: 700;
    }
    .idcard-a6-qr {
      position: absolute;
      background: #ffffff;
      padding: 1.2mm;
      border-radius: 2mm;
      box-sizing: border-box;
      display: flex;
      align-items: center;
      justify-content: center;
    }
    .idcard-a6-qr canvas {
      width: 100% !important;
      height: 100% !important;
      display: block;
    }
    @media print {
      @page {
        size: <?= $a6IsLand ? '148mm 105mm' : '105mm 148mm' ?>;
        margin: 0;
      }
      html, body {
        margin: 0 !important;
        padding: 0 !important;
        background: #fff !important;
        color: #000 !important;
      }
      .adm-top, .adm-dock, .adm-pagehead, .no-print, .adm-toasts, .modal-overlay, .adm-palette {
        display: none !important;
      }
      .adm-main { padding: 0 !important; margin: 0 !important; max-width: none !important; }
      .idcard-sheet { display: block !important; margin: 0 !important; padding: 0 !important; }
      .idcard-a6-page {
        width: <?= $a6W ?>mm !important;
        height: <?= $a6H ?>mm !important;
        border: none !important;
        border-radius: 0 !important;
        box-shadow: none !important;
        margin: 0 !important;
        page-break-after: always;
        break-after: page;
        -webkit-print-color-adjust: exact;
        print-color-adjust: exact;
      }
      .idcard-a6-page:last-child {
        page-break-after: auto;
        break-after: auto;
      }
      .idcard-a6-page .a6-guide-bg { display: none !important; }
      .idcard-a6-page.is-overlay .a6-full-chrome { display: none !important; }
      .idcard-a6-page.no-border-print { border: none !important; }
    }
  </style>

  <section class="ov-kpis no-print">
    <article class="g-card kpi">
      <div class="kpi__top"><span class="kpi__label">บัตรทั้งหมด</span><span class="kpi__ic" aria-hidden="true"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="5" width="18" height="14" rx="2"/><circle cx="9" cy="12" r="2"/><path d="M15 10h3"/><path d="M15 14h3"/></svg></span></div>
      <div class="kpi__val"><?= e(th_digits($cntAll)) ?></div>
      <div class="kpi__meta">รวมทุกสถานะในระบบ</div>
    </article>
    <article class="g-card kpi">
      <div class="kpi__top"><span class="kpi__label">พิมพ์บัตรแล้ว</span><span class="kpi__ic" aria-hidden="true"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><polyline points="6 9 6 2 18 2 18 9"/><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><rect width="12" height="8" x="6" y="14"/></svg></span></div>
      <div class="kpi__val"><?= e(th_digits($cntPrinted)) ?></div>
      <div class="kpi__meta">บันทึกเวลาพิมพ์แล้ว</div>
    </article>
    <article class="g-card kpi">
      <div class="kpi__top"><span class="kpi__label">รอสั่งพิมพ์</span><span class="kpi__ic" aria-hidden="true"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M14.5 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V7.5L14.5 2z"/><polyline points="14 2 14 8 20 8"/></svg></span></div>
      <div class="kpi__val"><?= e(th_digits(max(0, $cntAll - $cntPrinted))) ?></div>
      <div class="kpi__meta">ขนาดกระดาษ A6 (<?= $a6W ?>×<?= $a6H ?> มม.)</div>
    </article>
  </section>

  <!-- A6 Interactive Layout Designer -->
  <section class="g-card no-print" style="margin-bottom:18px">
    <div class="g-card__head">
      <div>
        <h2 class="g-card__title">ตั้งค่าตำแหน่งพิมพ์บัตรขนาด A6 (<?= $a6W ?> × <?= $a6H ?> มม.)</h2>
        <p class="g-card__sub">ลากวางตำแหน่ง QR และข้อความบนกระดาษ A6 ได้อิสระ (หรือกรอกหน่วย มม.) แล้วกด <strong>บันทึก Layout</strong> เก็บไว้ใช้งาน</p>
      </div>
      <form method="post" style="display:inline" data-confirm="รีเซ็ตตำแหน่งพิมพ์ A6 กลับเป็นค่าเริ่มต้น?">
        <?= csrf_field() ?>
        <input type="hidden" name="action_type" value="reset_a6_layout">
        <button type="submit" class="btn btn--ghost btn--sm">↺ รีเซ็ตค่าเริ่มต้น</button>
      </form>
    </div>

    <div class="a6-editor-wrap">
      <div class="a6-stage-shell">
        <div class="a6-stage" id="a6Stage" style="width:<?= $a6W * 2.5 ?>px;height:<?= $a6H * 2.5 ?>px">
          <img class="a6-stage__guide" id="a6StageGuide" src="<?= e($a6GuideUrl) ?>" alt="" style="<?= $a6GuideUrl === '' ? 'display:none;' : '' ?>">
          <div class="a6-stage__chrome" id="a6StageChrome" style="position:absolute;inset:0;pointer-events:none;<?= $a6IsOverlay ? 'display:none;' : '' ?>">
            <div style="height:6px;background:#7c3aed"></div>
            <div style="padding:10px 12px;display:flex;align-items:center;gap:8px;border-bottom:1px solid #e4e4e7">
              <img src="<?= e(base_url('assets/img/temp/emblem.webp')) ?>" alt="" style="width:24px;height:24px;object-fit:contain">
              <div style="line-height:1.15;font-size:10px">
                <strong style="display:block;color:#18181b">๙ ราชมงคลร่วมใจฯ ครั้งที่ ๑๗</strong>
                <span style="color:#52525b">RMUT Cultural Festival · Smart Pass</span>
              </div>
            </div>
          </div>

          <div class="a6-el is-selected" data-key="qr" style="display:flex;align-items:center;justify-content:center;background:rgba(255,255,255,.9)">
            <span style="font-size:10px;font-weight:700;color:#6d28d9">QR CODE</span>
          </div>
          <div class="a6-el" data-key="serial" style="font-family:monospace">LD-8K4M2P</div>
          <div class="a6-el" data-key="name" style="font-weight:700">ชื่อ–นามสกุล ผู้เข้าร่วม</div>
          <div class="a6-el" data-key="role"><span style="background:#f5f3ff;color:#6d28d9;padding:1px 6px;border-radius:999px;font-weight:700">ผู้นำนักศึกษา</span></div>
          <div class="a6-el" data-key="uni">มทร.พระนคร</div>
        </div>
        <small style="opacity:.7">สเกลพรีวิว 1 มม. = 2.5 px · คลิกหรือลากชิ้นส่วนเพื่อปรับตำแหน่ง</small>
      </div>

      <form method="post" enctype="multipart/form-data" id="a6LayoutForm" style="display:grid;gap:12px">
        <?= csrf_field() ?>
        <input type="hidden" name="action_type" value="save_a6_layout">
        <input type="hidden" name="layout_json" id="a6LayoutJson" value="<?= e(json_encode($a6Layout, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)) ?>">

        <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(170px,1fr));gap:10px">
          <div class="field">
            <label class="field__label" for="a6_orient">แนวกระดาษ A6</label>
            <select class="field__input" id="a6_orient">
              <option value="portrait" <?= !$a6IsLand ? 'selected' : '' ?>>แนวตั้ง (105 × 148 มม.)</option>
              <option value="landscape" <?= $a6IsLand ? 'selected' : '' ?>>แนวนอน (148 × 105 มม.)</option>
            </select>
          </div>
          <div class="field">
            <label class="field__label" for="a6_mode">รูปแบบการพิมพ์</label>
            <select class="field__input" id="a6_mode">
              <option value="full" <?= !$a6IsOverlay ? 'selected' : '' ?>>Full Card (พิมพ์หัวบัตร + กรอบด้วย)</option>
              <option value="overlay" <?= $a6IsOverlay ? 'selected' : '' ?>>Overlay Only (พิมพ์ทับบัตรโรงพิมพ์)</option>
            </select>
          </div>
          <div class="field">
            <label class="field__label" for="a6_guide">ภาพตัวอย่างพื้นหลัง (ไว้เล็งตำแหน่ง)</label>
            <input class="field__input" id="a6_guide" name="guide_image" type="file" accept="image/png,image/jpeg,image/webp">
            <?php if ($a6GuideUrl !== ''): ?>
              <label style="display:inline-flex;align-items:center;gap:6px;margin-top:4px;font-size:.82rem">
                <input type="checkbox" name="remove_guide" value="1"> ลบภาพพื้นหลังอ้างอิง (ภาพนี้ไม่ถูกพิมพ์ลงกระดาษ)
              </label>
            <?php endif; ?>
          </div>
        </div>

        <div style="display:flex;gap:6px;flex-wrap:wrap" id="a6ElementTabs">
          <button type="button" class="btn btn--accent btn--sm" data-el-tab="qr">QR Code</button>
          <button type="button" class="btn btn--ghost btn--sm" data-el-tab="serial">รหัสบัตร (Serial)</button>
          <button type="button" class="btn btn--ghost btn--sm" data-el-tab="name">ชื่อ–สกุล</button>
          <button type="button" class="btn btn--ghost btn--sm" data-el-tab="role">บทบาท (Role)</button>
          <button type="button" class="btn btn--ghost btn--sm" data-el-tab="uni">สังกัด มทร.</button>
        </div>

        <div style="padding:12px;border-radius:12px;background:var(--surface-sunken,rgba(128,128,128,.06));display:grid;grid-template-columns:repeat(auto-fit,minmax(110px,1fr));gap:10px;align-items:end" id="a6Inspector">
          <label style="display:flex;align-items:center;gap:6px;font-size:.88rem;font-weight:600">
            <input type="checkbox" id="insp_show"> แสดงรายการนี้
          </label>
          <div class="field">
            <label class="field__label" for="insp_x">ซ้าย X (มม.)</label>
            <input class="field__input" id="insp_x" type="number" step="0.5" min="0" max="145">
          </div>
          <div class="field">
            <label class="field__label" for="insp_y">บน Y (มม.)</label>
            <input class="field__input" id="insp_y" type="number" step="0.5" min="0" max="145">
          </div>
          <div class="field" id="insp_w_wrap">
            <label class="field__label" for="insp_w">ความกว้าง (มม.)</label>
            <input class="field__input" id="insp_w" type="number" step="1" min="15" max="148">
          </div>
          <div class="field">
            <label class="field__label" for="insp_size" id="insp_size_lbl">ขนาด (มม./pt)</label>
            <input class="field__input" id="insp_size" type="number" step="0.5" min="6" max="90">
          </div>
          <div class="field" id="insp_align_wrap">
            <label class="field__label" for="insp_align">จัดแนว</label>
            <select class="field__input" id="insp_align">
              <option value="left">ชิดซ้าย</option>
              <option value="center">กึ่งกลาง</option>
              <option value="right">ชิดขวา</option>
            </select>
          </div>
        </div>

        <div style="display:flex;justify-content:flex-end;gap:10px;flex-wrap:wrap">
          <button type="submit" class="btn btn--accent">บันทึก Layout เก็บไว้</button>
        </div>
      </form>
    </div>
  </section>

  <!-- Queue Filter & Print Controls -->
  <section class="g-card no-print" style="margin-bottom:18px">
    <div class="g-card__head">
      <div>
        <h2 class="g-card__title">ตัวกรองคิวพิมพ์บัตร (Batch A6 Print)</h2>
        <p class="g-card__sub">QR เข้ารหัสเป็น <strong>Full URL</strong> (เช่น <code><?= e(card_qr_url('k7m3x9p')) ?></code>) เพื่อให้กล้องมือถือสแกนเคลมและเปิด My Pass ได้ทันที</p>
      </div>
      <div style="display:flex;gap:8px;flex-wrap:wrap">
        <button type="button" class="btn btn--accent btn--sm" onclick="window.print()">สั่งพิมพ์ขนาด A6 (<?= count($printCards) ?> หน้า)</button>
        <?php if ($printCards): ?>
          <form method="post" style="display:inline">
            <?= csrf_field() ?>
            <input type="hidden" name="action_type" value="mark_printed">
            <?php foreach ($printCards as $pc): ?>
              <input type="hidden" name="card_ids[]" value="<?= (int)$pc['id'] ?>">
            <?php endforeach; ?>
            <button type="submit" class="btn btn--ghost btn--sm">✓ ทำเครื่องหมายว่าพิมพ์แล้ว (<?= count($printCards) ?>)</button>
          </form>
        <?php endif; ?>
      </div>
    </div>
    <form method="get" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(150px,1fr));gap:10px;align-items:end">
      <input type="hidden" name="tab" value="idcard">
      <div class="field">
        <label class="field__label" for="id_uni">สังกัด มทร.</label>
        <select class="field__input" id="id_uni" name="university_id">
          <option value="">ทุกสถาบัน</option>
          <?php foreach ($unis as $u): ?>
            <option value="<?= (int)$u['id'] ?>" <?= $pUni === (int)$u['id'] ? 'selected' : '' ?>><?= e($u['short_name']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="field">
        <label class="field__label" for="id_role">บทบาท</label>
        <select class="field__input" id="id_role" name="role">
          <option value="">ทุกบทบาท</option>
          <?php foreach ($rolesList as $rl): ?>
            <option value="<?= $rl ?>" <?= $pRole === $rl ? 'selected' : '' ?>><?= $rl ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="field">
        <label class="field__label" for="id_printed">สถานะการพิมพ์</label>
        <select class="field__input" id="id_printed" name="printed">
          <option value="all" <?= $pPrinted === 'all' ? 'selected' : '' ?>>ทั้งหมด</option>
          <option value="unprinted" <?= $pPrinted === 'unprinted' ? 'selected' : '' ?>>ยังไม่พิมพ์</option>
          <option value="printed" <?= $pPrinted === 'printed' ? 'selected' : '' ?>>พิมพ์แล้ว</option>
        </select>
      </div>
      <div class="field">
        <label class="field__label" for="id_limit">จำนวนต่อชุด</label>
        <select class="field__input" id="id_limit" name="limit">
          <?php foreach ([8, 16, 24, 48, 100] as $lim): ?>
            <option value="<?= $lim ?>" <?= $pLimit === $lim ? 'selected' : '' ?>><?= $lim ?> ใบ</option>
          <?php endforeach; ?>
        </select>
      </div>
      <div>
        <button type="submit" class="btn btn--accent btn--sm">แสดงคิวพิมพ์</button>
      </div>
    </form>
  </section>

  <!-- Printable A6 Pages -->
  <div class="idcard-sheet" id="a6PrintSheet" style="--a6-w:<?= $a6W ?>mm;--a6-h:<?= $a6H ?>mm;">
    <?php foreach ($printCards as $c): ?>
      <?php
        $displayName = $c['user_full_name'] ?: ($c['preassigned_name'] ?: 'Smart Pass พร้อมลงทะเบียน');
        $accentHex   = $c['uni_color'] ?: '#7C3AED';
        $roleText    = $roleLabels[$c['assigned_role']] ?? $c['assigned_role'];
        $uniText     = $c['uni_short_name'] ?: 'เครือข่าย ๙ มทร.';
        $serialText  = ($c['card_serial'] ?: $c['qr_token']);
        $qrFullUrl   = card_qr_url((string)$c['qr_token']);
      ?>
      <article class="idcard-a6-page <?= $a6IsOverlay ? 'is-overlay' : '' ?>">
        <img class="a6-guide-bg js-a6-guide-bg" src="<?= e($a6GuideUrl) ?>" alt="" style="<?= $a6GuideUrl === '' ? 'display:none;' : '' ?>">

        <div class="a6-full-chrome">
          <div style="height:4mm;background:<?= e($accentHex) ?>"></div>
          <div style="padding:4mm 6mm;display:flex;align-items:center;gap:3.5mm;border-bottom:0.3mm solid #e4e4e7">
            <img src="<?= e(base_url('assets/img/temp/emblem.webp')) ?>" alt="" style="width:11mm;height:11mm;object-fit:contain">
            <div style="line-height:1.25">
              <strong style="font-size:10.5pt;display:block">๙ ราชมงคลร่วมใจฯ ครั้งที่ ๑๗</strong>
              <small style="color:#52525b;font-size:8pt">RMUT Cultural Festival · Smart Pass</small>
            </div>
            <?php if (!empty($c['printed_at'])): ?>
              <span class="badge badge--ok no-print" style="margin-left:auto;font-size:.7rem">พิมพ์แล้ว</span>
            <?php endif; ?>
          </div>
        </div>

        <div class="idcard-a6-qr" data-bind="qr"
             style="<?= $a6Layout['qr']['show'] ? '' : 'display:none;' ?>left:<?= (float)$a6Layout['qr']['x'] ?>mm;top:<?= (float)$a6Layout['qr']['y'] ?>mm;width:<?= (float)$a6Layout['qr']['size'] ?>mm;height:<?= (float)$a6Layout['qr']['size'] ?>mm;">
          <canvas class="js-qr" data-qr="<?= e($qrFullUrl) ?>" width="260" height="260"></canvas>
        </div>

        <div class="idcard-a6-field" data-bind="serial"
             style="<?= $a6Layout['serial']['show'] ? '' : 'display:none;' ?>left:<?= (float)$a6Layout['serial']['x'] ?>mm;top:<?= (float)$a6Layout['serial']['y'] ?>mm;width:<?= (float)$a6Layout['serial']['w'] ?>mm;font-size:<?= (float)$a6Layout['serial']['size'] ?>pt;text-align:<?= e($a6Layout['serial']['align']) ?>;font-family:monospace;font-weight:600;">
          <?= e($serialText) ?>
        </div>

        <div class="idcard-a6-field" data-bind="name"
             style="<?= $a6Layout['name']['show'] ? '' : 'display:none;' ?>left:<?= (float)$a6Layout['name']['x'] ?>mm;top:<?= (float)$a6Layout['name']['y'] ?>mm;width:<?= (float)$a6Layout['name']['w'] ?>mm;font-size:<?= (float)$a6Layout['name']['size'] ?>pt;text-align:<?= e($a6Layout['name']['align']) ?>;font-weight:700;">
          <?= e($displayName) ?>
        </div>

        <div class="idcard-a6-field idcard-a6-field--role" data-bind="role"
             style="<?= $a6Layout['role']['show'] ? '' : 'display:none;' ?>left:<?= (float)$a6Layout['role']['x'] ?>mm;top:<?= (float)$a6Layout['role']['y'] ?>mm;width:<?= (float)$a6Layout['role']['w'] ?>mm;font-size:<?= (float)$a6Layout['role']['size'] ?>pt;text-align:<?= e($a6Layout['role']['align']) ?>;">
          <span><?= e($roleText) ?></span>
        </div>

        <div class="idcard-a6-field" data-bind="uni"
             style="<?= $a6Layout['uni']['show'] ? '' : 'display:none;' ?>left:<?= (float)$a6Layout['uni']['x'] ?>mm;top:<?= (float)$a6Layout['uni']['y'] ?>mm;width:<?= (float)$a6Layout['uni']['w'] ?>mm;font-size:<?= (float)$a6Layout['uni']['size'] ?>pt;text-align:<?= e($a6Layout['uni']['align']) ?>;color:#3f3f46;">
          <?= e($uniText) ?>
        </div>
      </article>
    <?php endforeach; ?>
    <?php if (!$printCards): ?>
      <div class="g-card" style="width:100%;text-align:center;padding:32px">ไม่พบบัตรในคิวพิมพ์ตามเงื่อนไขที่เลือก</div>
    <?php endif; ?>
  </div>

  <script src="<?= e(base_url('assets/js/qrcode.min.js')) ?>"></script>
  <script>
    document.addEventListener('DOMContentLoaded', function () {
      if (typeof window.renderQRCode === 'function') {
        document.querySelectorAll('canvas.js-qr[data-qr]').forEach(function (cv) {
          window.renderQRCode(cv, cv.getAttribute('data-qr') || '', {
            size: 260,
            margin: 1,
            fg: '#111827',
            bg: '#FFFFFF'
          });
        });
      }

      var SCALE = 2.5; // 1mm = 2.5px in designer stage
      var layoutInput = document.getElementById('a6LayoutJson');
      var stage = document.getElementById('a6Stage');
      var sheet = document.getElementById('a6PrintSheet');
      if (!layoutInput || !stage) return;

      var layout = JSON.parse(layoutInput.value || '{}');
      var activeKey = 'qr';

      var inspShow = document.getElementById('insp_show');
      var inspX = document.getElementById('insp_x');
      var inspY = document.getElementById('insp_y');
      var inspW = document.getElementById('insp_w');
      var inspWWrap = document.getElementById('insp_w_wrap');
      var inspSize = document.getElementById('insp_size');
      var inspSizeLbl = document.getElementById('insp_size_lbl');
      var inspAlign = document.getElementById('insp_align');
      var inspAlignWrap = document.getElementById('insp_align_wrap');
      var orientSel = document.getElementById('a6_orient');
      var modeSel = document.getElementById('a6_mode');
      var stageChrome = document.getElementById('a6StageChrome');

      function stageDims() {
        var isLand = layout.orientation === 'landscape';
        return { w: isLand ? 148 : 105, h: isLand ? 105 : 148 };
      }

      function syncAll() {
        layoutInput.value = JSON.stringify(layout);
        var d = stageDims();
        stage.style.width = (d.w * SCALE) + 'px';
        stage.style.height = (d.h * SCALE) + 'px';
        if (sheet) {
          sheet.style.setProperty('--a6-w', d.w + 'mm');
          sheet.style.setProperty('--a6-h', d.h + 'mm');
        }
        if (stageChrome) stageChrome.style.display = layout.mode === 'overlay' ? 'none' : '';
        document.querySelectorAll('.idcard-a6-page').forEach(function (pg) {
          pg.classList.toggle('is-overlay', layout.mode === 'overlay');
        });

        ['qr', 'serial', 'name', 'role', 'uni'].forEach(function (k) {
          var cfg = layout[k] || {};
          var el = stage.querySelector('.a6-el[data-key="' + k + '"]');
          if (el) {
            el.classList.toggle('is-hidden', !cfg.show);
            el.classList.toggle('is-selected', k === activeKey);
            el.style.left = (cfg.x * SCALE) + 'px';
            el.style.top = (cfg.y * SCALE) + 'px';
            if (k === 'qr') {
              el.style.width = (cfg.size * SCALE) + 'px';
              el.style.height = (cfg.size * SCALE) + 'px';
            } else {
              el.style.width = (cfg.w * SCALE) + 'px';
              el.style.fontSize = (cfg.size * 0.3527 * SCALE) + 'px';
              el.style.textAlign = cfg.align || 'center';
            }
          }

          document.querySelectorAll('.idcard-a6-page [data-bind="' + k + '"]').forEach(function (target) {
            target.style.display = cfg.show ? (k === 'qr' ? 'flex' : 'block') : 'none';
            target.style.left = cfg.x + 'mm';
            target.style.top = cfg.y + 'mm';
            if (k === 'qr') {
              target.style.width = cfg.size + 'mm';
              target.style.height = cfg.size + 'mm';
            } else {
              target.style.width = cfg.w + 'mm';
              target.style.fontSize = cfg.size + 'pt';
              target.style.textAlign = cfg.align || 'center';
            }
          });
        });
      }

      function loadInspector(k) {
        activeKey = k;
        document.querySelectorAll('[data-el-tab]').forEach(function (b) {
          var on = b.getAttribute('data-el-tab') === k;
          b.classList.toggle('btn--accent', on);
          b.classList.toggle('btn--ghost', !on);
        });
        var cfg = layout[k] || {};
        inspShow.checked = !!cfg.show;
        inspX.value = cfg.x;
        inspY.value = cfg.y;
        inspSize.value = cfg.size;
        if (k === 'qr') {
          inspWWrap.style.display = 'none';
          inspAlignWrap.style.display = 'none';
          inspSizeLbl.textContent = 'ขนาด QR (มม.)';
        } else {
          inspWWrap.style.display = '';
          inspAlignWrap.style.display = '';
          inspW.value = cfg.w;
          inspAlign.value = cfg.align || 'center';
          inspSizeLbl.textContent = 'ขนาดตัวอักษร (pt)';
        }
        syncAll();
      }

      document.querySelectorAll('[data-el-tab]').forEach(function (btn) {
        btn.addEventListener('click', function () {
          loadInspector(btn.getAttribute('data-el-tab'));
        });
      });

      [inspShow, inspX, inspY, inspW, inspSize, inspAlign].forEach(function (inp) {
        inp.addEventListener('input', function () {
          var cfg = layout[activeKey];
          cfg.show = inspShow.checked;
          cfg.x = parseFloat(inspX.value) || 0;
          cfg.y = parseFloat(inspY.value) || 0;
          cfg.size = parseFloat(inspSize.value) || 10;
          if (activeKey !== 'qr') {
            cfg.w = parseFloat(inspW.value) || 50;
            cfg.align = inspAlign.value;
          }
          syncAll();
        });
      });

      orientSel.addEventListener('change', function () {
        layout.orientation = orientSel.value;
        syncAll();
      });
      modeSel.addEventListener('change', function () {
        layout.mode = modeSel.value;
        syncAll();
      });

      var guideInput = document.getElementById('a6_guide');
      var stageGuide = document.getElementById('a6StageGuide');
      if (guideInput) {
        guideInput.addEventListener('change', function () {
          var file = guideInput.files && guideInput.files[0];
          if (!file) return;
          var objUrl = URL.createObjectURL(file);
          if (stageGuide) {
            stageGuide.src = objUrl;
            stageGuide.style.display = 'block';
          }
          document.querySelectorAll('.js-a6-guide-bg').forEach(function (img) {
            img.src = objUrl;
            img.style.display = 'block';
          });
        });
      }

      // Drag-and-drop on A6 stage
      var dragState = null;
      stage.querySelectorAll('.a6-el').forEach(function (el) {
        el.addEventListener('pointerdown', function (ev) {
          var k = el.getAttribute('data-key');
          loadInspector(k);
          el.setPointerCapture(ev.pointerId);
          dragState = {
            key: k,
            startX: ev.clientX,
            startY: ev.clientY,
            origX: layout[k].x,
            origY: layout[k].y
          };
        });
        el.addEventListener('pointermove', function (ev) {
          if (!dragState) return;
          var d = stageDims();
          var dxMm = (ev.clientX - dragState.startX) / SCALE;
          var dyMm = (ev.clientY - dragState.startY) / SCALE;
          var nx = Math.max(0, Math.min(d.w - 8, Math.round((dragState.origX + dxMm) * 2) / 2));
          var ny = Math.max(0, Math.min(d.h - 6, Math.round((dragState.origY + dyMm) * 2) / 2));
          layout[dragState.key].x = nx;
          layout[dragState.key].y = ny;
          inspX.value = nx;
          inspY.value = ny;
          syncAll();
        });
        el.addEventListener('pointerup', function () { dragState = null; });
        el.addEventListener('pointercancel', function () { dragState = null; });
      });

      loadInspector('qr');
    });
  </script>

<?php elseif ($tab === 'participants'): ?>
  <?php
    $uUni  = (int)($_GET['university_id'] ?? 0);
    $uRole = (string)($_GET['role'] ?? '');
    $uQ    = trim((string)($_GET['q'] ?? ''));

    $cntUsers  = (int)$pdo->query("SELECT COUNT(*) FROM {$usersTable}")->fetchColumn();
    $cntActive = (int)$pdo->query("SELECT COUNT(*) FROM {$usersTable} WHERE is_active = 1")->fetchColumn();
    $cntStaff  = (int)$pdo->query("SELECT COUNT(*) FROM {$usersTable} WHERE role = 'STAFF' AND is_active = 1")->fetchColumn();

    $where = ['1=1'];
    $params = [];
    if ($uUni > 0) {
        $where[] = 'u.university_id = ?';
        $params[] = $uUni;
    }
    if ($uRole !== '' && in_array($uRole, ['GUEST', 'LEADER', 'PERFORMER', 'STAFF', 'ADMIN'], true)) {
        $where[] = 'u.role = ?';
        $params[] = $uRole;
    }
    if ($uQ !== '') {
        $where[] = '(u.full_name LIKE ? OR u.nickname LIKE ? OR u.email LIKE ? OR u.faculty LIKE ?)';
        $like = '%' . $uQ . '%';
        array_push($params, $like, $like, $like, $like);
    }

    $stUsers = $pdo->prepare(
        "SELECT u.*, uni.short_name AS uni_short_name,
                c.card_serial, c.qr_token,
                (SELECT COUNT(*) FROM {$stampsTable} s WHERE s.user_id = u.id) AS stamp_cnt
         FROM {$usersTable} u
         LEFT JOIN {$unisTable} uni ON uni.id = u.university_id
         LEFT JOIN {$cardsTable} c ON c.claimed_by_user_id = u.id AND c.status = 'ACTIVE'
         WHERE " . implode(' AND ', $where) . '
         ORDER BY u.id DESC
         LIMIT 200'
    );
    $stUsers->execute($params);
    $users = $stUsers->fetchAll();
  ?>

  <section class="ov-kpis">
    <article class="g-card kpi">
      <div class="kpi__top"><span class="kpi__label">ผู้เข้าร่วมทั้งหมด</span><span class="kpi__ic" aria-hidden="true"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg></span></div>
      <div class="kpi__val"><?= e(th_digits($cntUsers)) ?></div>
      <div class="kpi__meta">ใช้งานปกติ <?= e(th_digits($cntActive)) ?> คน</div>
    </article>
    <article class="g-card kpi">
      <div class="kpi__top"><span class="kpi__label">เจ้าหน้าที่ (STAFF)</span><span class="kpi__ic" aria-hidden="true"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10"/></svg></span></div>
      <div class="kpi__val"><?= e(th_digits($cntStaff)) ?></div>
      <div class="kpi__meta">สแกนเช็กอินหน้างานได้</div>
    </article>
  </section>

  <section class="g-card">
    <div class="g-card__head">
      <div>
        <h2 class="g-card__title">รายชื่อผู้เข้าร่วมงาน Smart Pass</h2>
        <p class="g-card__sub">กรองตาม มทร. / บทบาท และแต่งตั้งหรือลดระดับสิทธิ์ STAFF</p>
      </div>
    </div>

    <form method="get" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(160px,1fr));gap:10px;margin-bottom:14px;align-items:end">
      <input type="hidden" name="tab" value="participants">
      <div class="field">
        <label class="field__label" for="pu_q">ค้นหาชื่อ / อีเมล</label>
        <input class="field__input" id="pu_q" name="q" type="search" value="<?= e($uQ) ?>" placeholder="ชื่อ, ชื่อเล่น, อีเมล, คณะ...">
      </div>
      <div class="field">
        <label class="field__label" for="pu_uni">สังกัด มทร.</label>
        <select class="field__input" id="pu_uni" name="university_id">
          <option value="">ทุกสถาบัน</option>
          <?php foreach ($unis as $u): ?>
            <option value="<?= (int)$u['id'] ?>" <?= $uUni === (int)$u['id'] ? 'selected' : '' ?>><?= e($u['short_name']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="field">
        <label class="field__label" for="pu_role">บทบาท</label>
        <select class="field__input" id="pu_role" name="role">
          <option value="">ทุกบทบาท</option>
          <?php foreach (['GUEST', 'LEADER', 'PERFORMER', 'STAFF', 'ADMIN'] as $rl): ?>
            <option value="<?= $rl ?>" <?= $uRole === $rl ? 'selected' : '' ?>><?= $rl ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div style="display:flex;gap:8px">
        <button type="submit" class="btn btn--accent btn--sm">กรอง</button>
        <a class="btn btn--ghost btn--sm" href="<?= e(base_url('admin/registration.php?tab=participants')) ?>">ล้าง</a>
      </div>
    </form>

    <div class="table-scroll">
      <table class="cm-table">
        <thead>
          <tr>
            <th>ผู้เข้าร่วม</th>
            <th>สังกัด มทร.</th>
            <th>บัตร Smart Pass</th>
            <th>ตราประทับ</th>
            <th>บทบาท</th>
            <th>สถานะ</th>
            <th style="text-align:right">จัดการสิทธิ์</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($users as $usr): ?>
            <tr>
              <td>
                <strong><?= e($usr['full_name'] ?: $usr['nickname'] ?: $usr['email']) ?></strong>
                <?php if ($usr['nickname']): ?><small style="opacity:.7"> (<?= e($usr['nickname']) ?>)</small><?php endif; ?><br>
                <small style="opacity:.68"><?= e($usr['email']) ?></small>
              </td>
              <td><?= e($usr['uni_short_name'] ?: '—') ?></td>
              <td>
                <?php if (!empty($usr['qr_token'])): ?>
                  <code><?= e($usr['card_serial'] ?: $usr['qr_token']) ?></code>
                <?php else: ?>
                  <span style="opacity:.5">ไม่มีบัตร ACTIVE</span>
                <?php endif; ?>
              </td>
              <td class="num"><?= e(th_digits((int)$usr['stamp_cnt'])) ?> / ๙</td>
              <td><span class="badge <?= $usr['role'] === 'STAFF' ? 'badge--accent' : 'badge--neutral' ?>"><?= e($usr['role']) ?></span></td>
              <td>
                <span class="badge <?= (int)$usr['is_active'] === 1 ? 'badge--ok' : 'badge--danger' ?>">
                  <?= (int)$usr['is_active'] === 1 ? 'ปกติ' : 'ระงับ' ?>
                </span>
              </td>
              <td style="text-align:right;white-space:nowrap">
                <?php if ($usr['role'] !== 'ADMIN'): ?>
                  <?php if ($usr['role'] !== 'STAFF'): ?>
                    <form method="post" style="display:inline">
                      <?= csrf_field() ?>
                      <input type="hidden" name="action_type" value="participant_role">
                      <input type="hidden" name="user_id" value="<?= (int)$usr['id'] ?>">
                      <input type="hidden" name="new_role" value="STAFF">
                      <button type="submit" class="btn btn--accent btn--sm">ตั้งเป็น STAFF</button>
                    </form>
                  <?php else: ?>
                    <form method="post" style="display:inline">
                      <?= csrf_field() ?>
                      <input type="hidden" name="action_type" value="participant_role">
                      <input type="hidden" name="user_id" value="<?= (int)$usr['id'] ?>">
                      <input type="hidden" name="new_role" value="PERFORMER">
                      <button type="submit" class="btn btn--ghost btn--sm">ลดเป็น PERFORMER</button>
                    </form>
                  <?php endif; ?>
                  <form method="post" style="display:inline">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action_type" value="participant_toggle">
                    <input type="hidden" name="user_id" value="<?= (int)$usr['id'] ?>">
                    <button type="submit" class="btn btn--ghost btn--sm"><?= (int)$usr['is_active'] === 1 ? 'ระงับ' : 'เปิดใช้' ?></button>
                  </form>
                <?php else: ?>
                  <small style="opacity:.6">ADMIN</small>
                <?php endif; ?>
              </td>
            </tr>
          <?php endforeach; ?>
          <?php if (!$users): ?>
            <tr><td colspan="7" style="text-align:center;color:var(--ink-3)">ไม่พบรายชื่อผู้เข้าร่วม</td></tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </section>

<?php else: ?>
  <?php
    $sessions = $pdo->query(
        "SELECT s.*, (SELECT COUNT(*) FROM {$checkinTable} ci WHERE ci.session_id = s.id) AS checkin_cnt
         FROM {$sessTable} s
         ORDER BY s.is_active DESC, s.id DESC"
    )->fetchAll();

    $selectedSessId = (int)($_GET['session_id'] ?? ($_POST['session_id'] ?? 0));
    if ($selectedSessId <= 0 && $sessions) {
        foreach ($sessions as $ss) {
            if ((int)$ss['is_active'] === 1) {
                $selectedSessId = (int)$ss['id'];
                break;
            }
        }
        if ($selectedSessId <= 0) {
            $selectedSessId = (int)$sessions[0]['id'];
        }
    }

    $recentCheckins = [];
    if ($selectedSessId > 0) {
        $stCi = $pdo->prepare(
            "SELECT ci.checked_in_at, u.full_name, u.nickname, u.email, u.role,
                    uni.short_name AS uni_short_name, c.card_serial, c.qr_token
             FROM {$checkinTable} ci
             INNER JOIN {$usersTable} u ON u.id = ci.user_id
             LEFT JOIN {$unisTable} uni ON uni.id = u.university_id
             LEFT JOIN {$cardsTable} c ON c.claimed_by_user_id = u.id AND c.status = 'ACTIVE'
             WHERE ci.session_id = ?
             ORDER BY ci.checked_in_at DESC
             LIMIT 100"
        );
        $stCi->execute([$selectedSessId]);
        $recentCheckins = $stCi->fetchAll();
    }
  ?>

  <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(320px,1fr));gap:18px;margin-bottom:20px">
    <section class="g-card">
      <div class="g-card__head">
        <div>
          <h2 class="g-card__title">สแกน QR / ค้นหารหัสบัตรเช็กอินหน้างาน</h2>
          <p class="g-card__sub">รองรับทั้งกล้องเว็บแคม/มือถือ และเครื่องยิงบาร์โค้ด USB</p>
        </div>
      </div>
      <form method="post" id="admCheckinForm" style="display:grid;gap:12px">
        <?= csrf_field() ?>
        <input type="hidden" name="action_type" value="do_checkin">
        <div class="field">
          <label class="field__label" for="chk_sess">รอบกิจกรรมเช็กอิน</label>
          <select class="field__input" id="chk_sess" name="session_id" onchange="window.location.href='<?= e(base_url('admin/registration.php?tab=checkin&session_id=')) ?>' + this.value">
            <?php foreach ($sessions as $ss): ?>
              <option value="<?= (int)$ss['id'] ?>" <?= $selectedSessId === (int)$ss['id'] ? 'selected' : '' ?>>
                <?= e($ss['code'] . ' · ' . $ss['title'] . ((int)$ss['is_active'] === 1 ? '' : ' [ปิดแล้ว]')) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="field">
          <label class="field__label" for="chk_code">รหัสบัตร / QR Token / URL</label>
          <input class="field__input" id="chk_code" name="code_input" type="text" autofocus placeholder="สแกน QR หรือพิมพ์ LD-8K4M2P / token" style="font-variant-numeric:tabular-nums">
        </div>
        <div style="display:flex;gap:10px;flex-wrap:wrap">
          <button type="submit" class="btn btn--accent">บันทึกเช็กอิน</button>
          <button type="button" class="btn btn--ghost" id="btnToggleCam">เปิดกล้องสแกน QR</button>
          <a class="btn btn--ghost" href="<?= e(base_url('admin/registration.php?tab=checkin&session_id=' . $selectedSessId . '&export=csv')) ?>">ส่งออก CSV</a>
        </div>
      </form>

      <div id="camWrap" hidden style="margin-top:14px;border-radius:12px;overflow:hidden;border:1px solid var(--line);background:#000;position:relative">
        <video id="admQrVideo" style="width:100%;max-height:280px;object-fit:cover;display:block"></video>
        <div id="camStatus" style="padding:8px 12px;font-size:.82rem;color:#fff;background:rgba(0,0,0,.65)">กำลังเตรียมกล้อง...</div>
      </div>
    </section>

    <section class="g-card">
      <div class="g-card__head">
        <div>
          <h2 class="g-card__title">สร้างรอบเช็กอินใหม่</h2>
          <p class="g-card__sub">กำหนดรหัสรอบ ชื่อกิจกรรม และสถานที่</p>
        </div>
      </div>
      <form method="post" style="display:grid;gap:12px">
        <?= csrf_field() ?>
        <input type="hidden" name="action_type" value="create_session">
        <div style="display:grid;grid-template-columns:1fr 2fr;gap:10px">
          <div class="field">
            <label class="field__label" for="cs_code">รหัสรอบ *</label>
            <input class="field__input" id="cs_code" name="code" type="text" required placeholder="เช่น DAY2-STAGE1">
          </div>
          <div class="field">
            <label class="field__label" for="cs_title">ชื่อรอบเช็กอิน *</label>
            <input class="field__input" id="cs_title" name="title" type="text" required placeholder="เช่น รายงานตัวประกวดขับร้อง">
          </div>
        </div>
        <div class="field">
          <label class="field__label" for="cs_venue">สถานที่</label>
          <input class="field__input" id="cs_venue" name="venue" type="text" placeholder="เช่น ลานคนเมือง ศาลาว่าการ กทม.">
        </div>
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px">
          <div class="field">
            <label class="field__label" for="cs_start">เริ่ม</label>
            <input class="field__input" id="cs_start" name="starts_at" type="datetime-local">
          </div>
          <div class="field">
            <label class="field__label" for="cs_end">สิ้นสุด</label>
            <input class="field__input" id="cs_end" name="ends_at" type="datetime-local">
          </div>
        </div>
        <div style="display:flex;justify-content:space-between;align-items:center">
          <label style="display:inline-flex;align-items:center;gap:6px;font-size:.88rem">
            <input type="checkbox" name="is_active" value="1" checked> เปิดรับเช็กอินทันที
          </label>
          <button type="submit" class="btn btn--accent btn--sm">+ สร้างรอบเช็กอิน</button>
        </div>
      </form>
    </section>
  </div>

  <section class="g-card" style="margin-bottom:20px">
    <div class="g-card__head">
      <div>
        <h2 class="g-card__title">รอบเช็กอินทั้งหมด (<?= count($sessions) ?>)</h2>
      </div>
    </div>
    <div class="table-scroll">
      <table class="cm-table">
        <thead>
          <tr>
            <th>รหัส</th>
            <th>ชื่อรอบ &amp; สถานที่</th>
            <th class="num">ยอดเช็กอิน</th>
            <th>สถานะ</th>
            <th style="text-align:right">จัดการ</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($sessions as $ss): ?>
            <tr>
              <td><code><?= e($ss['code']) ?></code></td>
              <td>
                <strong><?= e($ss['title']) ?></strong><br>
                <small style="opacity:.7"><?= e($ss['venue'] ?: '—') ?></small>
              </td>
              <td class="num"><strong><?= e(th_digits((int)$ss['checkin_cnt'])) ?></strong></td>
              <td>
                <form method="post" style="display:inline">
                  <?= csrf_field() ?>
                  <input type="hidden" name="action_type" value="toggle_session">
                  <input type="hidden" name="session_id" value="<?= (int)$ss['id'] ?>">
                  <button type="submit" class="badge <?= (int)$ss['is_active'] === 1 ? 'badge--ok' : 'badge--neutral' ?>" style="cursor:pointer;border:0">
                    <?= (int)$ss['is_active'] === 1 ? 'เปิดรับเช็กอิน' : 'ปิดแล้ว' ?>
                  </button>
                </form>
              </td>
              <td style="text-align:right">
                <a class="btn btn--ghost btn--sm" href="<?= e(base_url('admin/registration.php?tab=checkin&session_id=' . (int)$ss['id'])) ?>">ดูรายชื่อ</a>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </section>

  <section class="g-card">
    <div class="g-card__head">
      <div>
        <h2 class="g-card__title">รายชื่อผู้เช็กอินล่าสุดในรอบที่เลือก (<?= count($recentCheckins) ?>)</h2>
      </div>
      <div class="g-card__tools">
        <div class="adm-searchbox">
          <input type="search" data-filter-table="#tblCheckins" placeholder="ค้นหาชื่อ, มทร., รหัสบัตร...">
        </div>
      </div>
    </div>
    <div class="table-scroll">
      <table class="cm-table" id="tblCheckins">
        <thead>
          <tr>
            <th>เวลาเช็กอิน</th>
            <th>ชื่อ–สกุล</th>
            <th>สังกัด มทร.</th>
            <th>บทบาท</th>
            <th>รหัสบัตร</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($recentCheckins as $ci): ?>
            <tr>
              <td style="white-space:nowrap"><?= e($ci['checked_in_at']) ?></td>
              <td>
                <strong><?= e($ci['full_name'] ?: $ci['nickname']) ?></strong><br>
                <small style="opacity:.68"><?= e($ci['email']) ?></small>
              </td>
              <td><?= e($ci['uni_short_name'] ?: '—') ?></td>
              <td><span class="badge badge--neutral"><?= e($ci['role']) ?></span></td>
              <td><code><?= e($ci['card_serial'] ?: $ci['qr_token'] ?: '—') ?></code></td>
            </tr>
          <?php endforeach; ?>
          <?php if (!$recentCheckins): ?>
            <tr><td colspan="5" style="text-align:center;color:var(--ink-3)">ยังไม่มีผู้เช็กอินในรอบนี้</td></tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </section>

  <script>
    window.RMUT_APP_CONFIG = { baseUrl: <?= json_encode(base_url('')) ?> };
  </script>
  <script src="<?= e(base_url('assets/js/scanner.js')) ?>"></script>
  <script>
    (function () {
      var btn = document.getElementById('btnToggleCam');
      var wrap = document.getElementById('camWrap');
      var video = document.getElementById('admQrVideo');
      var statusEl = document.getElementById('camStatus');
      var inputEl = document.getElementById('chk_code');
      var formEl = document.getElementById('admCheckinForm');
      var scannerCtrl = null;

      if (!btn || !wrap || !video) return;

      btn.addEventListener('click', function () {
        if (scannerCtrl) {
          scannerCtrl.stop();
          scannerCtrl = null;
          wrap.hidden = true;
          btn.textContent = 'เปิดกล้องสแกน QR';
          return;
        }
        if (typeof window.startQRScanner !== 'function') {
          if (window.admToast) window.admToast('ไม่พบโมดูลสแกน QR', 'err');
          return;
        }
        wrap.hidden = false;
        btn.textContent = '⏹ หยุดกล้อง';
        statusEl.textContent = 'กำลังเปิดกล้อง... หัน QR Code เข้าหากล้อง';
        scannerCtrl = window.startQRScanner(
          video,
          function (code) {
            if (inputEl && formEl) {
              inputEl.value = code;
              statusEl.textContent = 'พบ QR: ' + code + ' กำลังบันทึก...';
              scannerCtrl.pause();
              formEl.submit();
            }
          },
          function (err) {
            statusEl.textContent = (err && err.message) ? err.message : 'ไม่สามารถเปิดกล้องได้';
          }
        );
      });
    })();
  </script>
<?php endif; ?>

<?php render_admin_footer(); ?>
