<?php
/**
 * บริการจัดการบัตร Smart Pass, การเคลมบัตร, การสแกนเพื่อน, PDPA และงานแอดมินบัตร
 */

require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/user_auth.php';

function generate_qr_token(int $length = 7): string
{
    $alphabet = '23456789ABCDEFGHJKLMNPQRSTUVWXYZabcdefghjkmnpqrstuvwxyz';
    $maxIdx = strlen($alphabet) - 1;
    $token = '';
    for ($i = 0; $i < $length; $i++) {
        $token .= $alphabet[random_int(0, $maxIdx)];
    }
    return $token;
}

function card_serial_prefix(string $assignedRole = 'PERFORMER', string $cardType = 'STANDARD'): string
{
    if (strtoupper(trim($cardType)) === 'SPARE') {
        return 'SP';
    }
    return match (strtoupper(trim($assignedRole))) {
        'LEADER'    => 'LD',
        'PERFORMER' => 'PF',
        'STAFF'     => 'ST',
        'GUEST'     => 'GS',
        default     => 'PF',
    };
}

function generate_card_serial(
    string $assignedRole = 'PERFORMER',
    string $cardType = 'STANDARD',
    ?string $customPrefix = null,
    int $randomLen = 6
): string {
    $cleanCustom = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', (string)$customPrefix));
    $prefix = $cleanCustom !== '' ? $cleanCustom : card_serial_prefix($assignedRole, $cardType);
    $alphabet = '23456789ABCDEFGHJKLMNPQRSTUVWXYZ';
    $maxIdx = strlen($alphabet) - 1;
    $rand = '';
    for ($i = 0; $i < $randomLen; $i++) {
        $rand .= $alphabet[random_int(0, $maxIdx)];
    }
    return $prefix . '-' . $rand;
}

function card_url(string $token): string
{
    $pretty = (bool)(app_config()['app']['qr_pretty_url'] ?? true);
    if ($pretty) {
        return base_url('c/' . rawurlencode($token));
    }
    return base_url('card.php?t=' . rawurlencode($token));
}

function card_qr_url(string $token): string
{
    $pretty = (bool)(app_config()['app']['qr_pretty_url'] ?? true);
    $path = $pretty ? ('c/' . rawurlencode($token)) : ('card.php?t=' . rawurlencode($token));
    return absolute_url($path);
}

function find_card_by_token(string $token): ?array
{
    $token = trim($token);
    if ($token === '') {
        return null;
    }

    $cardsTable = tbl('cards');
    $unisTable  = tbl('universities');
    $usersTable = tbl('users');

    $stmt = db()->prepare(
        "SELECT c.*,
                uni.code AS university_code,
                uni.short_name AS university_short_name,
                uni.full_name AS university_full_name,
                uni.color_hex AS university_color,
                u.email AS claimed_user_email,
                u.nickname AS claimed_user_nickname,
                u.role AS claimed_user_role
         FROM {$cardsTable} c
         LEFT JOIN {$unisTable} uni ON uni.id = c.university_id
         LEFT JOIN {$usersTable} u ON u.id = c.claimed_by_user_id
         WHERE c.qr_token = ?
         LIMIT 1"
    );
    $stmt->execute([$token]);
    $row = $stmt->fetch();
    return $row ?: null;
}

/**
 * Helper ภายในสำหรับลงทะเบียนบัตรใน Transaction (ใช้ร่วมกันระหว่าง UNCLAIMED และ PRE_ASSIGNED)
 */
function _finalize_card_claim(PDO $pdo, array $card, array $authIdentity, array $input): array
{
    $cardsTable  = tbl('cards');
    $usersTable  = tbl('users');
    $stampsTable = tbl('user_stamps');

    $email = mb_strtolower(trim((string)($authIdentity['email'] ?? '')), 'UTF-8');
    if ($email === '') {
        $pdo->rollBack();
        return ['ok' => false, 'error' => 'กรุณาเข้าสู่ระบบด้วยบัญชี Google ก่อนลงทะเบียนบัตร'];
    }

    // หาหรือสร้างผู้ใช้ใน rmut17_users
    $uStmt = $pdo->prepare("SELECT * FROM {$usersTable} WHERE LOWER(email) = ? LIMIT 1 FOR UPDATE");
    $uStmt->execute([$email]);
    $user = $uStmt->fetch();

    $uid    = trim((string)($authIdentity['uid'] ?? ''));
    $avatar = trim((string)($authIdentity['avatar'] ?? ''));
    $gName  = trim((string)($authIdentity['name'] ?? ''));

    $fullName = trim((string)($input['full_name'] ?? ($card['preassigned_name'] ?? $gName)));
    $nickname = trim((string)($input['nickname'] ?? ''));
    if ($nickname === '') {
        $nickname = $fullName !== '' ? mb_substr($fullName, 0, 40, 'UTF-8') : explode('@', $email)[0];
    }

    $uniId = !empty($card['university_id'])
        ? (int)$card['university_id']
        : (int)($input['university_id'] ?? 0);

    if ($uniId <= 0) {
        $pdo->rollBack();
        return ['ok' => false, 'error' => 'กรุณาเลือกมหาวิทยาลัยเทคโนโลยีราชมงคลต้นสังกัด'];
    }

    $faculty = isset($input['faculty']) ? trim((string)$input['faculty']) : null;
    $bio     = isset($input['bio']) ? mb_substr(trim((string)$input['bio']), 0, 300, 'UTF-8') : null;
    $vibeTagsJson = isset($input['vibe_tags']) && is_array($input['vibe_tags'])
        ? json_encode(array_values(array_slice($input['vibe_tags'], 0, 5)), JSON_UNESCAPED_UNICODE)
        : null;
    $socialJson = isset($input['social']) && is_array($input['social'])
        ? json_encode($input['social'], JSON_UNESCAPED_UNICODE)
        : null;
    $isPublicContact = isset($input['is_public_contact']) ? ((int)$input['is_public_contact'] ? 1 : 0) : 1;

    if ($user) {
        if ((int)$user['is_active'] !== 1) {
            $pdo->rollBack();
            return ['ok' => false, 'error' => 'บัญชี Google นี้ถูกระงับการใช้งาน'];
        }
        $userId = (int)$user['id'];

        // กฎ 1 Google = 1 ACTIVE card
        $chkCard = $pdo->prepare("SELECT id FROM {$cardsTable} WHERE claimed_by_user_id = ? AND status = 'ACTIVE' LIMIT 1 FOR UPDATE");
        $chkCard->execute([$userId]);
        if ($chkCard->fetch()) {
            $pdo->rollBack();
            return ['ok' => false, 'error' => 'บัญชี Google นี้ผูกกับบัตร Smart Pass ใบอื่นอยู่แล้ว (๑ บัญชีต่อ ๑ บัตร)'];
        }

        $updUser = $pdo->prepare(
            "UPDATE {$usersTable}
             SET google_uid = COALESCE(NULLIF(?, ''), google_uid),
                 avatar_url = COALESCE(NULLIF(?, ''), avatar_url),
                 university_id = ?,
                 role = ?,
                 full_name = ?,
                 nickname = ?,
                 faculty = ?,
                 bio = ?,
                 vibe_tags_json = COALESCE(?, vibe_tags_json),
                 social_json = COALESCE(?, social_json),
                 is_public_contact = ?,
                 last_login_at = NOW()
             WHERE id = ?"
        );
        $updUser->execute([
            $uid,
            $avatar,
            $uniId,
            $card['assigned_role'],
            $fullName,
            mb_substr($nickname, 0, 80, 'UTF-8'),
            $faculty,
            $bio,
            $vibeTagsJson,
            $socialJson,
            $isPublicContact,
            $userId,
        ]);
    } else {
        $insUser = $pdo->prepare(
            "INSERT INTO {$usersTable}
             (google_uid, email, avatar_url, university_id, role, full_name, nickname, faculty, bio, vibe_tags_json, social_json, is_public_contact, last_login_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())"
        );
        $insUser->execute([
            $uid !== '' ? $uid : null,
            $email,
            $avatar !== '' ? $avatar : null,
            $uniId,
            $card['assigned_role'],
            $fullName,
            mb_substr($nickname, 0, 80, 'UTF-8'),
            $faculty,
            $bio,
            $vibeTagsJson,
            $socialJson,
            $isPublicContact,
        ]);
        $userId = (int)$pdo->lastInsertId();
    }

    // อัปเดตบัตรเป็น ACTIVE
    $updCard = $pdo->prepare(
        "UPDATE {$cardsTable}
         SET status = 'ACTIVE',
             university_id = ?,
             claimed_by_user_id = ?,
             claimed_at = NOW(),
             verify_code_hash = NULL
         WHERE id = ?"
    );
    $updCard->execute([$uniId, $userId, $card['id']]);

    // ปลดล็อกตราประทับประจำ มทร. ต้นสังกัดอัตโนมัติ (SELF)
    $insStamp = $pdo->prepare(
        "INSERT IGNORE INTO {$stampsTable} (user_id, university_id, source)
         VALUES (?, ?, 'SELF')"
    );
    $insStamp->execute([$userId, $uniId]);

    $pdo->commit();

    ensure_session();
    $_SESSION['participant'] = [
        'id'    => $userId,
        'email' => $email,
        'role'  => $card['assigned_role'],
    ];

    return [
        'ok'            => true,
        'card_id'       => (int)$card['id'],
        'qr_token'      => $card['qr_token'],
        'user_id'       => $userId,
        'university_id' => $uniId,
        'role'          => $card['assigned_role'],
    ];
}

function claim_unclaimed_card(int $cardId, array $authIdentity, array $input): array
{
    $pdo = db();
    $cardsTable = tbl('cards');

    $pdo->beginTransaction();
    try {
        $stmt = $pdo->prepare("SELECT * FROM {$cardsTable} WHERE id = ? LIMIT 1 FOR UPDATE");
        $stmt->execute([$cardId]);
        $card = $stmt->fetch();

        if (!$card) {
            $pdo->rollBack();
            return ['ok' => false, 'error' => 'ไม่พบบัตร Smart Pass ในระบบ'];
        }
        if ($card['status'] !== 'UNCLAIMED') {
            $pdo->rollBack();
            return ['ok' => false, 'error' => 'บัตรใบนี้ไม่อยู่ในสถานะพร้อมลงทะเบียน (' . $card['status'] . ')'];
        }

        return _finalize_card_claim($pdo, $card, $authIdentity, $input);
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        return ['ok' => false, 'error' => 'ไม่สามารถลงทะเบียนบัตรได้ กรุณาลองใหม่อีกครั้ง'];
    }
}

function claim_preassigned_card(int $cardId, array $authIdentity, string $verifyCode, array $input): array
{
    $pdo = db();
    $cardsTable = tbl('cards');

    $pdo->beginTransaction();
    try {
        $stmt = $pdo->prepare("SELECT * FROM {$cardsTable} WHERE id = ? LIMIT 1 FOR UPDATE");
        $stmt->execute([$cardId]);
        $card = $stmt->fetch();

        if (!$card) {
            $pdo->rollBack();
            return ['ok' => false, 'error' => 'ไม่พบบัตร Smart Pass ในระบบ'];
        }
        if ($card['status'] !== 'PRE_ASSIGNED') {
            $pdo->rollBack();
            return ['ok' => false, 'error' => 'บัตรใบนี้ไม่อยู่ในสถานะ Pre-assigned'];
        }

        $hash = (string)($card['verify_code_hash'] ?? '');
        if ($hash === '' || !password_verify(trim($verifyCode), $hash)) {
            $pdo->rollBack();
            return ['ok' => false, 'error' => 'รหัสยืนยัน (Verify Code) ไม่ถูกต้อง'];
        }

        return _finalize_card_claim($pdo, $card, $authIdentity, $input);
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        return ['ok' => false, 'error' => 'ไม่สามารถยืนยันบัตรได้ กรุณาลองใหม่อีกครั้ง'];
    }
}

function record_friend_scan(array $scannerUser, array $targetUser): array
{
    $scannerId = (int)($scannerUser['id'] ?? 0);
    $targetId  = (int)($targetUser['id'] ?? 0);

    if ($scannerId <= 0 || $targetId <= 0) {
        return ['ok' => false, 'error' => 'ข้อมูลผู้ใช้ไม่ถูกต้อง'];
    }
    if ($scannerId === $targetId) {
        return ['ok' => false, 'error' => 'ไม่สามารถสแกนบัตรของตนเองได้'];
    }

    $pdo = db();
    $connTable   = tbl('connections');
    $stampsTable = tbl('user_stamps');
    $framesTable = tbl('photobooth_frames');
    $unisTable   = tbl('universities');

    $insConn = $pdo->prepare(
        "INSERT IGNORE INTO {$connTable} (scanner_user_id, target_user_id) VALUES (?, ?)"
    );
    $insConn->execute([$scannerId, $targetId]);
    $isNewConnection = ($insConn->rowCount() > 0);

    $unlockedStamp = null;
    $unlockedFrames = [];
    $targetUniId = !empty($targetUser['university_id']) ? (int)$targetUser['university_id'] : 0;

    if ($targetUniId > 0) {
        $insStamp = $pdo->prepare(
            "INSERT IGNORE INTO {$stampsTable} (user_id, university_id, source) VALUES (?, ?, 'SCAN')"
        );
        $insStamp->execute([$scannerId, $targetUniId]);

        if ($insStamp->rowCount() > 0) {
            $uStmt = $pdo->prepare("SELECT id, code, short_name, color_hex FROM {$unisTable} WHERE id = ? LIMIT 1");
            $uStmt->execute([$targetUniId]);
            $unlockedStamp = $uStmt->fetch() ?: ['id' => $targetUniId];

            $fStmt = $pdo->prepare(
                "SELECT id, slug, title, layout_type, unlock_rule, accent_color
                 FROM {$framesTable}
                 WHERE is_active = 1 AND unlock_rule = 'STAMP_UNI' AND unlock_university_id = ?"
            );
            $fStmt->execute([$targetUniId]);
            $unlockedFrames = array_merge($unlockedFrames, $fStmt->fetchAll());
        }
    }

    $cntStmt = $pdo->prepare("SELECT COUNT(*) FROM {$stampsTable} WHERE user_id = ?");
    $cntStmt->execute([$scannerId]);
    $totalStamps = (int)$cntStmt->fetchColumn();

    if ($unlockedStamp !== null) {
        $secStmt = $pdo->prepare(
            "SELECT id, slug, title, layout_type, unlock_rule, unlock_stamp_count, accent_color
             FROM {$framesTable}
             WHERE is_active = 1 AND unlock_rule = 'STAMP_COUNT' AND unlock_stamp_count = ?"
        );
        $secStmt->execute([$totalStamps]);
        $unlockedFrames = array_merge($unlockedFrames, $secStmt->fetchAll());
    }

    return [
        'ok'                => true,
        'is_new_connection' => $isNewConnection,
        'unlocked_stamp'    => $unlockedStamp,
        'unlocked_frames'   => $unlockedFrames,
        'total_stamps'      => $totalStamps,
    ];
}

function serialize_public_profile(array $targetUser, ?array $viewerUser = null): array
{
    $base = [
        'id'               => (int)$targetUser['id'],
        'nickname'         => (string)($targetUser['nickname'] ?? ''),
        'role'             => (string)($targetUser['role'] ?? 'GUEST'),
        'university_id'    => !empty($targetUser['university_id']) ? (int)$targetUser['university_id'] : null,
        'university_code'  => $targetUser['university_code'] ?? null,
        'university_name'  => $targetUser['university_short_name'] ?? ($targetUser['university_name'] ?? null),
        'university_color' => $targetUser['university_color'] ?? null,
        'avatar_url'       => $targetUser['avatar_url'] ?? null,
    ];

    $activeRoles = ['LEADER', 'PERFORMER', 'STAFF', 'ADMIN'];
    $isSelf = $viewerUser && (int)$viewerUser['id'] === (int)$targetUser['id'];
    $isActiveViewer = $viewerUser && in_array($viewerUser['role'] ?? '', $activeRoles, true);

    if (!$isSelf && !$isActiveViewer) {
        $base['pdpa_level'] = 'guest';
        $base['full_name']  = null;
        $base['faculty']    = null;
        $base['bio']        = null;
        $base['vibe_tags']  = [];
        $base['social']     = null;
        return $base;
    }

    $vibeTags = [];
    if (!empty($targetUser['vibe_tags_json'])) {
        $decoded = json_decode((string)$targetUser['vibe_tags_json'], true);
        if (is_array($decoded)) {
            $vibeTags = $decoded;
        }
    }

    $social = null;
    if ($isSelf || (int)($targetUser['is_public_contact'] ?? 0) === 1) {
        if (!empty($targetUser['social_json'])) {
            $decodedSocial = json_decode((string)$targetUser['social_json'], true);
            if (is_array($decodedSocial)) {
                $social = $decodedSocial;
            }
        }
    }

    $base['pdpa_level']        = $isSelf ? 'self' : 'friend';
    $base['full_name']         = (string)($targetUser['full_name'] ?? '');
    $base['faculty']           = $targetUser['faculty'] ?? null;
    $base['bio']               = $targetUser['bio'] ?? null;
    $base['vibe_tags']         = $vibeTags;
    $base['is_public_contact'] = (int)($targetUser['is_public_contact'] ?? 0);
    $base['social']            = $social;
    return $base;
}

function admin_generate_batch_cards(
    int $count,
    string $assignedRole = 'PERFORMER',
    ?int $universityId = null,
    string $cardType = 'STANDARD',
    string $prefix = ''
): array {
    $count = max(1, min(200, $count));
    $allowedRoles = ['LEADER', 'PERFORMER', 'STAFF', 'GUEST'];
    if (!in_array($assignedRole, $allowedRoles, true)) {
        return ['ok' => false, 'error' => 'บทบาทบัตรไม่ถูกต้อง'];
    }
    $cardType = ($cardType === 'SPARE') ? 'SPARE' : 'STANDARD';

    $pdo = db();
    $cardsTable = tbl('cards');
    $created = [];

    $pdo->beginTransaction();
    try {
        $ins = $pdo->prepare(
            "INSERT INTO {$cardsTable}
             (qr_token, card_serial, status, card_type, assigned_role, university_id)
             VALUES (?, ?, 'UNCLAIMED', ?, ?, ?)"
        );
        $chkToken  = $pdo->prepare("SELECT id FROM {$cardsTable} WHERE qr_token = ? LIMIT 1");
        $chkSerial = $pdo->prepare("SELECT id FROM {$cardsTable} WHERE card_serial = ? LIMIT 1");

        for ($i = 1; $i <= $count; $i++) {
            $token = '';
            for ($try = 0; $try < 15; $try++) {
                $candidate = generate_qr_token(7);
                $chkToken->execute([$candidate]);
                if (!$chkToken->fetch()) {
                    $token = $candidate;
                    break;
                }
            }
            if ($token === '') {
                throw new RuntimeException('ไม่สามารถสุ่ม QR Token ที่ไม่ซ้ำได้');
            }

            $serial = '';
            for ($try = 0; $try < 15; $try++) {
                $candSerial = generate_card_serial($assignedRole, $cardType, $prefix !== '' ? $prefix : null, 6);
                $chkSerial->execute([$candSerial]);
                if (!$chkSerial->fetch()) {
                    $serial = $candSerial;
                    break;
                }
            }
            if ($serial === '') {
                throw new RuntimeException('ไม่สามารถสุ่มรหัส Card Serial ที่ไม่ซ้ำได้');
            }

            $ins->execute([$token, $serial, $cardType, $assignedRole, $universityId ?: null]);
            $created[] = [
                'id'          => (int)$pdo->lastInsertId(),
                'qr_token'    => $token,
                'card_serial' => $serial,
                'url'         => card_qr_url($token),
            ];
        }

        $pdo->commit();
        return ['ok' => true, 'cards' => $created];
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        return ['ok' => false, 'error' => 'สร้างชุดบัตรไม่สำเร็จ: ' . $e->getMessage()];
    }
}

function admin_unbind_card(int $cardId, string $newStatus = 'REVOKED', ?string $reason = null): array
{
    $allowed = ['REVOKED', 'LOST', 'UNCLAIMED'];
    if (!in_array($newStatus, $allowed, true)) {
        return ['ok' => false, 'error' => 'สถานะปลายทางไม่ถูกต้อง'];
    }

    $pdo = db();
    $cardsTable = tbl('cards');
    $usersTable = tbl('users');

    $pdo->beginTransaction();
    try {
        $stmt = $pdo->prepare("SELECT * FROM {$cardsTable} WHERE id = ? LIMIT 1 FOR UPDATE");
        $stmt->execute([$cardId]);
        $card = $stmt->fetch();

        if (!$card) {
            $pdo->rollBack();
            return ['ok' => false, 'error' => 'ไม่พบบัตรที่ระบุ'];
        }

        $prevUserId = !empty($card['claimed_by_user_id']) ? (int)$card['claimed_by_user_id'] : null;

        if ($newStatus === 'UNCLAIMED') {
            $upd = $pdo->prepare(
                "UPDATE {$cardsTable}
                 SET status = 'UNCLAIMED', claimed_by_user_id = NULL, claimed_at = NULL, revoked_at = NULL, notes = COALESCE(?, notes)
                 WHERE id = ?"
            );
            $upd->execute([$reason, $cardId]);
        } else {
            $upd = $pdo->prepare(
                "UPDATE {$cardsTable}
                 SET status = ?, revoked_at = NOW(), notes = COALESCE(?, notes)
                 WHERE id = ?"
            );
            $upd->execute([$newStatus, $reason, $cardId]);
        }

        if ($prevUserId !== null) {
            $other = $pdo->prepare("SELECT id FROM {$cardsTable} WHERE claimed_by_user_id = ? AND status = 'ACTIVE' LIMIT 1");
            $other->execute([$prevUserId]);
            if (!$other->fetch()) {
                $pdo->prepare("UPDATE {$usersTable} SET role = 'GUEST' WHERE id = ? AND role != 'ADMIN'")->execute([$prevUserId]);
            }
        }

        $pdo->commit();
        return ['ok' => true, 'card_id' => $cardId, 'status' => $newStatus];
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        return ['ok' => false, 'error' => 'ยกเลิกการผูกบัตรไม่สำเร็จ'];
    }
}

function admin_swap_to_spare_card(int $lostCardId, int $spareCardId): array
{
    if ($lostCardId === $spareCardId) {
        return ['ok' => false, 'error' => 'บัตรเดิมและบัตรสำรองต้องเป็นคนละใบ'];
    }

    $pdo = db();
    $cardsTable = tbl('cards');

    $pdo->beginTransaction();
    try {
        $stmt = $pdo->prepare("SELECT * FROM {$cardsTable} WHERE id IN (?, ?) FOR UPDATE");
        $stmt->execute([$lostCardId, $spareCardId]);
        $rows = [];
        foreach ($stmt->fetchAll() as $r) {
            $rows[(int)$r['id']] = $r;
        }

        $lostCard  = $rows[$lostCardId] ?? null;
        $spareCard = $rows[$spareCardId] ?? null;

        if (!$lostCard || !$spareCard) {
            $pdo->rollBack();
            return ['ok' => false, 'error' => 'ไม่พบบัตรที่ระบุ'];
        }
        if (empty($lostCard['claimed_by_user_id'])) {
            $pdo->rollBack();
            return ['ok' => false, 'error' => 'บัตรเดิมยังไม่มีผู้ถือบัตร'];
        }
        if ($spareCard['status'] !== 'UNCLAIMED') {
            $pdo->rollBack();
            return ['ok' => false, 'error' => 'บัตรสำรองไม่ได้อยู่ในสถานะ UNCLAIMED'];
        }

        $pdo->prepare(
            "UPDATE {$cardsTable} SET status = 'LOST', revoked_at = NOW() WHERE id = ?"
        )->execute([$lostCardId]);

        $pdo->prepare(
            "UPDATE {$cardsTable}
             SET status = 'ACTIVE',
                 assigned_role = ?,
                 university_id = ?,
                 claimed_by_user_id = ?,
                 claimed_at = NOW()
             WHERE id = ?"
        )->execute([
            $lostCard['assigned_role'],
            $lostCard['university_id'],
            $lostCard['claimed_by_user_id'],
            $spareCardId,
        ]);

        $pdo->commit();
        return [
            'ok'            => true,
            'lost_card_id'  => $lostCardId,
            'spare_card_id' => $spareCardId,
            'spare_token'   => $spareCard['qr_token'],
            'user_id'       => (int)$lostCard['claimed_by_user_id'],
        ];
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        return ['ok' => false, 'error' => 'โอนย้ายไปยังบัตรสำรองไม่สำเร็จ'];
    }
}
