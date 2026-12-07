<?php
/**
 * หน้าเข้าสู่ระบบหลังบ้าน — Google Sign-In ผ่าน Firebase Auth
 */

require_once __DIR__ . '/../includes/auth.php';

if (current_admin()) {
    header('Location: ' . base_url('admin/index.php'));
    exit;
}

$fb = app_config()['firebase'] ?? [];
$hasFirebase = !empty($fb['api_key']) && !empty($fb['auth_domain']) && !empty($fb['project_id']);
$devMode = is_localhost_dev_mode();
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $isJson = str_contains($_SERVER['CONTENT_TYPE'] ?? '', 'application/json');
    if ($isJson) {
        header('Content-Type: application/json; charset=utf-8');
        $body = json_decode((string)file_get_contents('php://input'), true) ?: [];
        if (!csrf_verify((string)($body['csrf_token'] ?? ''))) {
            http_response_code(403);
            echo json_encode(['ok' => false, 'error' => 'CSRF token ไม่ถูกต้อง'], JSON_UNESCAPED_UNICODE);
            exit;
        }
        $idToken = trim((string)($body['idToken'] ?? ''));
        $verified = verify_firebase_id_token($idToken);
        if (!$verified['ok']) {
            http_response_code(401);
            echo json_encode($verified, JSON_UNESCAPED_UNICODE);
            exit;
        }
        $login = login_admin_by_email($verified['email'], $verified['uid'], $verified['name'], $verified['avatar']);
        if (!$login['ok']) {
            http_response_code(403);
            echo json_encode($login, JSON_UNESCAPED_UNICODE);
            exit;
        }
        echo json_encode(['ok' => true, 'redirect' => base_url('admin/index.php')], JSON_UNESCAPED_UNICODE);
        exit;
    }

    // โหมดทดสอบบน localhost เมื่อยังไม่ได้ใส่ Firebase Config
    if ($devMode && isset($_POST['dev_login'])) {
        if (!csrf_verify()) {
            $error = 'CSRF token ไม่ถูกต้อง';
        } else {
            $email = trim((string)($_POST['dev_email'] ?? 'admin@rmutp.ac.th'));
            $login = login_admin_by_email($email, 'local-dev', 'ผู้ดูแลระบบ (Localhost)');
            if ($login['ok']) {
                header('Location: ' . base_url('admin/index.php'));
                exit;
            }
            $error = $login['error'];
        }
    }
}
?>
<!DOCTYPE html>
<html lang="th">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>เข้าสู่ระบบหลังบ้าน — ๙ ราชมงคลร่วมใจฯ ครั้งที่ ๑๗</title>
<link rel="icon" href="<?= e(base_url('assets/img/temp/emblem.webp')) ?>">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Noto+Serif+Thai:wght@500;600;700&family=IBM+Plex+Sans+Thai:wght@400;500;600&display=swap" rel="stylesheet">
<style>
body{margin:0;min-height:100vh;display:grid;place-items:center;padding:20px;background:radial-gradient(circle at 50% 20%,#F3E3B8 0%,#FCF8F0 60%);font-family:"IBM Plex Sans Thai",sans-serif;color:#2A2019}
.card{width:min(94vw,440px);background:#fff;border-radius:22px;padding:36px 32px;box-shadow:0 24px 60px -24px rgba(45,24,70,.24);text-align:center}
.card img{width:64px;margin:0 auto 14px}
h1{font-family:"Noto Serif Thai",serif;font-size:1.55rem;color:#3A1F57;margin:0}
p{color:#6D6152;font-size:.94rem;margin:10px 0 24px;line-height:1.65}
.btn-google{display:inline-flex;align-items:center;justify-content:center;gap:12px;width:100%;min-height:50px;border-radius:999px;border:0;background:#4E2C70;color:#fff;font:600 1rem/1 "IBM Plex Sans Thai",sans-serif;cursor:pointer;transition:transform .18s,background .18s}
.btn-google:hover{background:#3A1F57;transform:translateY(-1px)}
.btn-dev{display:inline-flex;align-items:center;justify-content:center;width:100%;min-height:46px;border-radius:999px;border:0;background:#F5EDDC;color:#3A1F57;font:600 .95rem/1 "IBM Plex Sans Thai",sans-serif;cursor:pointer;margin-top:10px}
.err{margin-top:16px;padding:10px 14px;border-radius:10px;background:#FDECEC;color:#9E1C1C;font-size:.9rem;display:none}
.err.show{display:block}
.dev-box{margin-top:22px;padding-top:18px;border-top:1px solid rgba(184,134,43,.2);text-align:left}
.dev-box small{display:block;color:#6D6152;margin-bottom:8px;line-height:1.5}
.dev-box input{width:100%;padding:10px 12px;border:0;border-radius:10px;background:#FCF8F0;font:inherit;box-sizing:border-box}
.back{display:inline-block;margin-top:22px;font-size:.88rem;color:#6D6152;text-decoration:none}
.back:hover{color:#3A1F57}
</style>
</head>
<body>
<div class="card">
  <img src="<?= e(base_url('assets/img/temp/emblem.webp')) ?>" alt="">
  <h1>ระบบจัดการเว็บไซต์</h1>
  <p>เข้าสู่ระบบด้วยบัญชี Google ที่ได้รับสิทธิ์<br>สำหรับผู้ดูแลงาน ๙ ราชมงคลร่วมใจฯ ครั้งที่ ๑๗</p>

  <?php if ($hasFirebase): ?>
    <button type="button" class="btn-google" id="googleSignInBtn">
      <svg width="20" height="20" viewBox="0 0 24 24" fill="currentColor"><path d="M21.35 11.1h-9.17v2.98h5.24c-.23 1.24-.92 2.29-1.96 2.99v2.48h3.17c1.86-1.71 2.72-4.23 2.72-7.21 0-.42-.04-.84-.1-1.24z"/><path d="M12.18 22c2.66 0 4.89-.88 6.52-2.39l-3.17-2.48c-.88.59-2.01.94-3.35.94-2.57 0-4.75-1.74-5.53-4.08H3.38v2.56C5.01 19.79 8.33 22 12.18 22z"/><path d="M6.65 13.99a5.88 5.88 0 0 1 0-3.98V7.45H3.38a9.98 9.98 0 0 0 0 9.1l3.27-2.56z"/><path d="M12.18 5.93c1.45 0 2.75.5 3.77 1.47l2.83-2.83C17.06 2.98 14.84 2 12.18 2 8.33 2 5.01 4.21 3.38 7.45l3.27 2.56c.78-2.34 2.96-4.08 5.53-4.08z"/></svg>
      เข้าสู่ระบบด้วย Google
    </button>
  <?php else: ?>
    <div class="err show">ยังไม่ได้ใส่ค่า Firebase Config ใน <code>config/config.php</code></div>
  <?php endif; ?>

  <div class="err <?= $error !== '' ? 'show' : '' ?>" id="loginErr"><?= e($error) ?></div>

  <?php if ($devMode): ?>
    <form method="post" class="dev-box">
      <?= csrf_field() ?>
      <small><b>โหมดพัฒนาบน Localhost:</b> เปิดให้ทดสอบหลังบ้านด้วยอีเมลที่อยู่ในตาราง <code>rmut17_admins</code> ระหว่างรอใส่ Firebase Key</small>
      <input type="email" name="dev_email" value="admin@rmutp.ac.th" required>
      <button type="submit" name="dev_login" value="1" class="btn-dev">เข้าสู่ระบบทดสอบ (Localhost)</button>
    </form>
  <?php endif; ?>

  <a class="back" href="<?= e(base_url('index.php')) ?>">← กลับหน้าเว็บไซต์หลัก</a>
</div>

<?php if ($hasFirebase): ?>
<script type="module">
import { initializeApp } from "https://www.gstatic.com/firebasejs/10.14.1/firebase-app.js";
import { getAuth, GoogleAuthProvider, signInWithPopup } from "https://www.gstatic.com/firebasejs/10.14.1/firebase-auth.js";

const app = initializeApp({
  apiKey: <?= json_encode($fb['api_key']) ?>,
  authDomain: <?= json_encode($fb['auth_domain']) ?>,
  projectId: <?= json_encode($fb['project_id']) ?>,
  appId: <?= json_encode($fb['app_id'] ?? '') ?>
});
const auth = getAuth(app);
const provider = new GoogleAuthProvider();
const errBox = document.getElementById("loginErr");
const btn = document.getElementById("googleSignInBtn");

btn.addEventListener("click", async () => {
  errBox.classList.remove("show");
  btn.disabled = true;
  try {
    const cred = await signInWithPopup(auth, provider);
    const idToken = await cred.user.getIdToken();
    const res = await fetch(<?= json_encode(base_url('admin/login.php')) ?>, {
      method: "POST",
      headers: { "Content-Type": "application/json" },
      body: JSON.stringify({ idToken, csrf_token: <?= json_encode(csrf_token()) ?> })
    });
    const data = await res.json();
    if (!res.ok || !data.ok) throw new Error(data.error || "เข้าสู่ระบบไม่สำเร็จ");
    location.href = data.redirect;
  } catch (err) {
    errBox.textContent = err.message || "เกิดข้อผิดพลาดในการยืนยันตัวตน";
    errBox.classList.add("show");
  } finally {
    btn.disabled = false;
  }
});
</script>
<?php endif; ?>
</body>
</html>
