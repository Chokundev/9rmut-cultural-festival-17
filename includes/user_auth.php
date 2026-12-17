<?php
/**
 * ระบบยืนยันตัวตนผู้เข้าร่วมงาน (Smart Pass / Google Auth via Firebase + Localhost Dev Mode)
 */

require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/csrf.php';
require_once __DIR__ . '/auth.php';

function is_participant_dev_mode(): bool
{
    return is_localhost_dev_mode();
}

function dev_participant_accounts(): array
{
    return [
        'GUEST' => [
            'email'         => 'guest.dev@rmut.local',
            'uid'           => 'dev-guest-001',
            'name'          => 'ผู้เยี่ยมชมทดสอบ',
            'avatar'        => '',
            'role'          => 'GUEST',
            'university_id' => null,
        ],
        'LEADER' => [
            'email'         => 'leader.dev@rmut.local',
            'uid'           => 'dev-leader-001',
            'name'          => 'พี่ต้น ตัวแทน มทร.พระนคร',
            'avatar'        => '',
            'role'          => 'LEADER',
            'university_id' => 1,
        ],
        'PERFORMER' => [
            'email'         => 'performer.dev@rmut.local',
            'uid'           => 'dev-performer-001',
            'name'          => 'น้องเหนือ นักแสดง มทร.ล้านนา',
            'avatar'        => '',
            'role'          => 'PERFORMER',
            'university_id' => 7,
        ],
        'STAFF' => [
            'email'         => 'staff.dev@rmut.local',
            'uid'           => 'dev-staff-001',
            'name'          => 'สตาฟเจ้าภาพ มทร.พระนคร',
            'avatar'        => '',
            'role'          => 'STAFF',
            'university_id' => 1,
        ],
    ];
}

function load_user_by_id(int $userId): ?array
{
    $usersTable = tbl('users');
    $unisTable  = tbl('universities');
    $cardsTable = tbl('cards');

    $stmt = db()->prepare(
        "SELECT u.*,
                uni.code AS university_code,
                uni.short_name AS university_short_name,
                uni.full_name AS university_full_name,
                uni.color_hex AS university_color,
                c.id AS active_card_id,
                c.qr_token AS active_qr_token,
                c.card_serial AS active_card_serial
         FROM {$usersTable} u
         LEFT JOIN {$unisTable} uni ON uni.id = u.university_id
         LEFT JOIN {$cardsTable} c ON c.claimed_by_user_id = u.id AND c.status = 'ACTIVE'
         WHERE u.id = ? AND u.is_active = 1
         LIMIT 1"
    );
    $stmt->execute([$userId]);
    $row = $stmt->fetch();
    return $row ?: null;
}

function current_user(): ?array
{
    ensure_session();
    $sess = $_SESSION['participant'] ?? null;
    if (!is_array($sess) || empty($sess['id'])) {
        return null;
    }

    $user = load_user_by_id((int)$sess['id']);
    if (!$user) {
        unset($_SESSION['participant']);
        return null;
    }

    // ซิงค์ role ล่าสุดกลับเข้า session
    $_SESSION['participant']['role'] = $user['role'];
    $_SESSION['participant']['email'] = $user['email'];
    return $user;
}

function require_active_user(bool $json = false): array
{
    $user = current_user();
    $activeRoles = ['LEADER', 'PERFORMER', 'STAFF', 'ADMIN'];

    if (!$user || !in_array($user['role'], $activeRoles, true)) {
        if ($json) {
            http_response_code($user ? 403 : 401);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode([
                'ok'    => false,
                'error' => $user
                    ? 'ฟีเจอร์นี้สำหรับผู้ถือบัตร Smart Pass ที่ลงทะเบียนแล้วเท่านั้น'
                    : 'กรุณาเข้าสู่ระบบด้วย Google ก่อนใช้งาน',
            ], JSON_UNESCAPED_UNICODE);
            exit;
        }
        header('Location: ' . base_url('pass'));
        exit;
    }

    return $user;
}

function is_staff_or_admin(?array $user = null): bool
{
    if (current_admin() !== null) {
        return true;
    }
    $u = $user ?? current_user();
    if (!$u) {
        return false;
    }
    return in_array($u['role'] ?? '', ['STAFF', 'ADMIN'], true);
}

function login_or_register_participant(string $email, string $uid = '', string $name = '', string $avatar = '', ?string $defaultRole = null, ?int $defaultUniId = null): array
{
    $email = mb_strtolower(trim($email), 'UTF-8');
    if ($email === '') {
        return ['ok' => false, 'error' => 'ไม่พบอีเมลจากบัญชี Google'];
    }

    $pdo = db();
    $table = tbl('users');
    $stmt = $pdo->prepare("SELECT * FROM {$table} WHERE LOWER(email) = ? LIMIT 1");
    $stmt->execute([$email]);
    $existing = $stmt->fetch();

    if ($existing) {
        if ((int)$existing['is_active'] !== 1) {
            return ['ok' => false, 'error' => 'บัญชีนี้ถูกระงับการใช้งาน กรุณาติดต่อผู้ดูแลระบบ'];
        }
        $upd = $pdo->prepare(
            "UPDATE {$table}
             SET google_uid = COALESCE(NULLIF(?, ''), google_uid),
                 avatar_url = COALESCE(NULLIF(?, ''), avatar_url),
                 full_name = IF(full_name = '', ?, full_name),
                 nickname = IF(nickname = '', ?, nickname),
                 last_login_at = NOW()
             WHERE id = ?"
        );
        $upd->execute([$uid, $avatar, $name, $name, $existing['id']]);
        $userId = (int)$existing['id'];
    } else {
        $role = $defaultRole ?? 'GUEST';
        $ins = $pdo->prepare(
            "INSERT INTO {$table}
             (google_uid, email, avatar_url, university_id, role, full_name, nickname, last_login_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, NOW())"
        );
        $ins->execute([
            $uid !== '' ? $uid : null,
            $email,
            $avatar !== '' ? $avatar : null,
            $defaultUniId,
            $role,
            $name,
            $name !== '' ? mb_substr($name, 0, 80, 'UTF-8') : explode('@', $email)[0],
        ]);
        $userId = (int)$pdo->lastInsertId();
    }

    ensure_session();
    session_regenerate_id(true);
    $user = load_user_by_id($userId);
    $_SESSION['participant'] = [
        'id'    => $userId,
        'email' => $email,
        'role'  => $user['role'] ?? 'GUEST',
    ];

    return ['ok' => true, 'user' => $user];
}

function verify_google_and_load_user(string $idToken): array
{
    $res = verify_firebase_id_token($idToken);
    if (empty($res['ok'])) {
        return $res;
    }
    return login_or_register_participant(
        (string)$res['email'],
        (string)($res['uid'] ?? ''),
        (string)($res['name'] ?? ''),
        (string)($res['avatar'] ?? '')
    );
}

function dev_login_participant(string $presetKey): array
{
    if (!is_participant_dev_mode()) {
        return ['ok' => false, 'error' => 'โหมดจำลองใช้งานได้เฉพาะบน localhost เท่านั้น'];
    }
    $key = strtoupper(trim($presetKey));
    $accounts = dev_participant_accounts();
    if (!isset($accounts[$key])) {
        return ['ok' => false, 'error' => 'ไม่พบบัญชีทดสอบที่ระบุ'];
    }
    $acc = $accounts[$key];
    return login_or_register_participant(
        $acc['email'],
        $acc['uid'],
        $acc['name'],
        $acc['avatar'],
        $acc['role'],
        $acc['university_id']
    );
}

function logout_participant(): void
{
    ensure_session();
    unset($_SESSION['participant']);
}
