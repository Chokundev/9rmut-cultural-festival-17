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
    $isJson = strpos($_SERVER['CONTENT_TYPE'] ?? '', 'application/json') !== false;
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
<script>
(function () {
  try {
    var t = localStorage.getItem('rmut17_admin_theme');
    var dark = t ? t === 'dark' : window.matchMedia('(prefers-color-scheme: dark)').matches;
    if (dark) document.documentElement.classList.add('dark');
  } catch (e) {}
})();
</script>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Sans+Thai:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= e(base_url('admin/assets/css/tokens.css')) ?>">
<link rel="stylesheet" href="<?= e(base_url('admin/assets/css/admin.css')) ?>">
</head>
<body class="adm-login-body" data-adm-base="<?= e(base_url('')) ?>">
<div class="adm-login-top">
  <button type="button" class="adm-theme-pill g-chrome" data-theme-toggle aria-label="สลับธีมสว่าง/มืด" title="สลับธีม">
    <svg class="ic-moon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3a6 6 0 0 0 9 9 9 9 0 1 1-9-9Z"/></svg>
    <svg class="ic-sun" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="4"/><path d="M12 2v2"/><path d="M12 20v2"/><path d="m4.93 4.93 1.41 1.41"/><path d="m17.66 17.66 1.41 1.41"/><path d="M2 12h2"/><path d="M20 12h2"/><path d="m6.34 17.66-1.41 1.41"/><path d="m19.07 4.93-1.41 1.41"/></svg>
  </button>
</div>

<div class="g-card adm-login-card">
  <img class="adm-login-emblem" src="<?= e(base_url('assets/img/temp/emblem.webp')) ?>" alt="">
  <h1 class="adm-login-title">ระบบจัดการเว็บไซต์</h1>
  <p class="adm-login-sub">เข้าสู่ระบบด้วยบัญชี Google ที่ได้รับสิทธิ์<br>สำหรับผู้ดูแลงาน ๙ ราชมงคลร่วมใจฯ ครั้งที่ ๑๗</p>

  <?php if ($hasFirebase): ?>
    <button type="button" class="btn btn--accent" style="width:100%;min-height:46px;" id="googleSignInBtn">
      <svg width="18" height="18" viewBox="0 0 24 24" fill="currentColor"><path d="M21.35 11.1h-9.17v2.98h5.24c-.23 1.24-.92 2.29-1.96 2.99v2.48h3.17c1.86-1.71 2.72-4.23 2.72-7.21 0-.42-.04-.84-.1-1.24z"/><path d="M12.18 22c2.66 0 4.89-.88 6.52-2.39l-3.17-2.48c-.88.59-2.01.94-3.35.94-2.57 0-4.75-1.74-5.53-4.08H3.38v2.56C5.01 19.79 8.33 22 12.18 22z"/><path d="M6.65 13.99a5.88 5.88 0 0 1 0-3.98V7.45H3.38a9.98 9.98 0 0 0 0 9.1l3.27-2.56z"/><path d="M12.18 5.93c1.45 0 2.75.5 3.77 1.47l2.83-2.83C17.06 2.98 14.84 2 12.18 2 8.33 2 5.01 4.21 3.38 7.45l3.27 2.56c.78-2.34 2.96-4.08 5.53-4.08z"/></svg>
      เข้าสู่ระบบด้วย Google
    </button>
  <?php else: ?>
    <div class="adm-login-err show">ยังไม่ได้ใส่ค่า Firebase Config ใน <code>config/config.php</code></div>
  <?php endif; ?>

  <div class="adm-login-err <?= $error !== '' ? 'show' : '' ?>" id="loginErr"><?= e($error) ?></div>

  <?php if ($devMode): ?>
    <form method="post" class="adm-login-dev">
      <?= csrf_field() ?>
      <span class="field__hint"><b>โหมดพัฒนาบน Localhost:</b> ทดสอบด้วยอีเมลที่อยู่ในตาราง <code>rmut17_admins</code></span>
      <input type="email" name="dev_email" class="field__input" value="admin@rmutp.ac.th" required>
      <button type="submit" name="dev_login" value="1" class="btn btn--primary" style="width:100%;">เข้าสู่ระบบทดสอบ (Localhost)</button>
    </form>
  <?php endif; ?>

  <a class="adm-login-back" href="<?= e(base_url('index.php')) ?>">← กลับหน้าเว็บไซต์หลัก</a>
</div>

<script src="<?= e(base_url('admin/assets/js/admin.js')) ?>"></script>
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
