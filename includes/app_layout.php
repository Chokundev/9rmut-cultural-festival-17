<?php
/**
 * Mobile-First App Shell Layout — Royal Thai Contemporary Design System
 * ใช้ร่วมกันสำหรับหน้า App Companion: pass.php, stamps.php, scan.php, photobooth.php, guide.php
 */

require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/csrf.php';
require_once __DIR__ . '/auth.php';

if (!function_exists('render_app_header')) {
    /**
     * แสดงส่วนหัวของ App Shell พร้อม Top Bar (56px), SVG Symbols, CSRF Meta และ Firebase Config
     *
     * @param string     $title     ชื่อหน้า
     * @param string     $activeTab แท็บปัจจุบัน: 'pass' | 'stamps' | 'scan' | 'photobooth' | 'guide'
     * @param array|null $user      ข้อมูลผู้ใช้ที่ล็อกอิน (optional)
     * @param array      $opts      ตัวเลือกเพิ่มเติม: wide (bool), hide_nav (bool), extra_css (array), body_class (string)
     */
    function render_app_header(string $title, string $activeTab = 'pass', ?array $user = null, array $opts = []): void
    {
        $csrf = csrf_token();
        $fb = app_config()['firebase'] ?? [];
        $isDev = is_localhost_dev_mode();
        $hasFirebase = !empty($fb['api_key']) && !empty($fb['auth_domain']) && !empty($fb['project_id']);

        $appConfig = [
            'baseUrl'        => rtrim(base_url(''), '/'),
            'csrfToken'      => $csrf,
            'isDevLocalhost' => $isDev,
            'hasFirebase'    => $hasFirebase,
            'firebase'       => $hasFirebase ? [
                'apiKey'     => (string)$fb['api_key'],
                'authDomain' => (string)$fb['auth_domain'],
                'projectId'  => (string)$fb['project_id'],
                'appId'      => (string)($fb['app_id'] ?? ''),
            ] : null,
            'user' => $user ? [
                'id'        => $user['id'] ?? null,
                'name'      => $user['full_name'] ?? ($user['name'] ?? ''),
                'role'      => $user['role'] ?? 'participant',
                'rmut_code' => $user['rmut_code'] ?? '',
            ] : null,
        ];

        $isWide = !empty($opts['wide']);
        $bodyClass = trim('app-body ' . ($isWide ? 'app-wide ' : '') . (string)($opts['body_class'] ?? ''));
        $fullTitle = $title . ' · ๙ ราชมงคลร่วมใจฯ ครั้งที่ ๑๗';
        $GLOBALS['__rmut_app_active_tab'] = $activeTab;
        $GLOBALS['__rmut_app_opts'] = $opts;
        $GLOBALS['__rmut_app_has_firebase'] = $hasFirebase;
        $GLOBALS['__rmut_app_user'] = $user;
        ?>
<!DOCTYPE html>
<html lang="th">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<title><?= e($fullTitle) ?></title>
<meta name="theme-color" content="#3A1F57">
<meta name="apple-mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
<meta name="csrf-token" content="<?= e($csrf) ?>">
<link rel="icon" href="<?= e(base_url('assets/img/temp/emblem.webp')) ?>">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Noto+Serif+Thai:wght@500;600;700&family=IBM+Plex+Sans+Thai:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= e(base_url('assets/css/app.css')) ?>?v=<?= @filemtime(__DIR__ . '/../assets/css/app.css') ?: 1 ?>">
<?php if (!empty($opts['extra_css']) && is_array($opts['extra_css'])): ?>
  <?php foreach ($opts['extra_css'] as $cssPath): ?>
<link rel="stylesheet" href="<?= e(base_url($cssPath)) ?>">
  <?php endforeach; ?>
<?php endif; ?>
<script>window.RMUT_APP_CONFIG = <?= json_encode($appConfig, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;</script>
<script src="<?= e(base_url('assets/js/app.js')) ?>?v=<?= @filemtime(__DIR__ . '/../assets/js/app.js') ?: 1 ?>"></script>
</head>
<body class="<?= e($bodyClass) ?>">

<!-- Reusable SVG Symbols for App Shell -->
<svg width="0" height="0" style="position:absolute;width:0;height:0;overflow:hidden" aria-hidden="true">
  <symbol id="app-i-pass" viewBox="0 0 24 24">
    <g fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
      <rect x="3" y="4.5" width="18" height="15" rx="3"/>
      <circle cx="9" cy="11" r="2.2"/>
      <path d="M5.8 16.5c.8-1.8 2-2.5 3.2-2.5s2.4.7 3.2 2.5"/>
      <path d="M14.5 9.5h3.8M14.5 13h3.8"/>
    </g>
  </symbol>
  <symbol id="app-i-stamp" viewBox="0 0 24 24">
    <g fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
      <path d="M12 3a3 3 0 0 1 2.4 4.8L13.5 9v3h4a2 2 0 0 1 2 2v2.5H4.5V14a2 2 0 0 1 2-2h4V9L9.6 7.8A3 3 0 0 1 12 3z"/>
      <path d="M3.5 20h17"/>
    </g>
  </symbol>
  <symbol id="app-i-qr" viewBox="0 0 24 24">
    <g fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round">
      <path d="M4 8V5.5A1.5 1.5 0 0 1 5.5 4H8M16 4h2.5A1.5 1.5 0 0 1 20 5.5V8M20 16v2.5a1.5 1.5 0 0 1-1.5 1.5H16M8 20H5.5A1.5 1.5 0 0 1 4 18.5V16"/>
      <rect x="7.5" y="7.5" width="3.5" height="3.5" rx=".6"/>
      <rect x="13" y="7.5" width="3.5" height="3.5" rx=".6"/>
      <rect x="7.5" y="13" width="3.5" height="3.5" rx=".6"/>
      <path d="M13 13h3.5v3.5"/>
    </g>
  </symbol>
  <symbol id="app-i-camera" viewBox="0 0 24 24">
    <g fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
      <path d="M4 8a2 2 0 0 1 2-2h2l1.4-2h5.2L16 6h2a2 2 0 0 1 2 2v10a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V8z"/>
      <circle cx="12" cy="13" r="3.6"/>
    </g>
  </symbol>
  <symbol id="app-i-guide" viewBox="0 0 24 24">
    <g fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
      <path d="M4 5.5A2.5 2.5 0 0 1 6.5 3H20v16H6.5A2.5 2.5 0 0 0 4 21V5.5z"/>
      <path d="M4 18.5A2.5 2.5 0 0 1 6.5 16H20"/>
      <path d="M8.5 7.5h7M8.5 11h5"/>
    </g>
  </symbol>
  <symbol id="app-i-home" viewBox="0 0 24 24">
    <g fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
      <path d="M3.5 10.5L12 3.5l8.5 7"/>
      <path d="M6 9.5V20h4.5v-5.5h3V20H18V9.5"/>
    </g>
  </symbol>
  <symbol id="app-i-close" viewBox="0 0 24 24">
    <path d="M6 6l12 12M18 6L6 18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>
  </symbol>
  <symbol id="app-i-check" viewBox="0 0 24 24">
    <path d="M5 12.5l4.5 4.5L19 7.5" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round"/>
  </symbol>
  <symbol id="app-i-copy" viewBox="0 0 24 24">
    <g fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
      <rect x="9" y="9" width="11" height="11" rx="2"/>
      <path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1"/>
    </g>
  </symbol>
  <symbol id="app-i-share" viewBox="0 0 24 24">
    <g fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
      <circle cx="18" cy="5" r="2.5"/><circle cx="6" cy="12" r="2.5"/><circle cx="18" cy="19" r="2.5"/>
      <path d="M8.3 10.8l7.4-4.6M8.3 13.2l7.4 4.6"/>
    </g>
  </symbol>
  <symbol id="app-i-dev" viewBox="0 0 24 24">
    <g fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
      <path d="M8 9l-3 3 3 3M16 9l3 3-3 3M13 7l-2 10"/>
    </g>
  </symbol>
</svg>

<header class="app-topbar">
  <div class="app-topbar-inner">
    <div class="app-topbar-left">
      <a href="<?= e(base_url('index.php')) ?>" class="app-emblem-link" title="กลับหน้าหลักงาน" aria-label="กลับหน้าหลักงาน">
        <img src="<?= e(base_url('assets/img/temp/emblem.webp')) ?>" alt="" width="30" height="35">
      </a>
      <h1 class="app-page-title"><?= e($title) ?></h1>
    </div>

    <div class="app-topbar-right">
      <?php if ($isDev): ?>
        <button type="button" class="app-dev-pill" id="appDevRoleBtn" data-dev-role-btn title="สลับบทบาททดสอบ (Localhost Dev Mode)">
          <svg aria-hidden="true"><use href="#app-i-dev"/></svg>
          <span><?= e($user['role'] ?? 'dev') ?></span>
        </button>
      <?php endif; ?>

      <a href="<?= e(base_url('index.php')) ?>" class="app-home-pill" title="เว็บไซต์หลัก">
        <svg aria-hidden="true"><use href="#app-i-home"/></svg>
        <span>หน้าหลัก</span>
      </a>

      <?php if ($user): ?>
        <?php
          $avatarUrl = trim((string)($user['avatar_url'] ?? ($user['avatar'] ?? '')));
          $displayName = trim((string)($user['full_name'] ?? ($user['name'] ?? 'U')));
          $initial = mb_substr($displayName, 0, 1);
        ?>
        <a href="<?= e(base_url('pass.php')) ?>" class="app-avatar-btn" title="<?= e($displayName) ?>">
          <?php if ($avatarUrl !== ''): ?>
            <img src="<?= e($avatarUrl) ?>" alt="<?= e($displayName) ?>" referrerpolicy="no-referrer">
          <?php else: ?>
            <span><?= e($initial) ?></span>
          <?php endif; ?>
        </a>
      <?php endif; ?>
    </div>
  </div>
</header>

<main class="app-main" id="appMain">
<?php
    }
}

if (!function_exists('render_app_footer')) {
    /**
     * แสดง Bottom Navigation Bar, Toast Stack, Modal/Bottom-Sheet และโหลด JS
     *
     * @param array $opts extra_js (array), hide_nav (bool)
     */
    function render_app_footer(array $opts = []): void
    {
        $mergedOpts = array_merge($GLOBALS['__rmut_app_opts'] ?? [], $opts);
        $activeTab = $GLOBALS['__rmut_app_active_tab'] ?? 'pass';
        $hasFirebase = !empty($GLOBALS['__rmut_app_has_firebase']);
        $hideNav = !empty($mergedOpts['hide_nav']);

        $tabs = [
            ['id' => 'pass',       'label' => 'บัตรของฉัน',    'href' => base_url('pass.php'),       'icon' => '#app-i-pass'],
            ['id' => 'stamps',     'label' => 'ตราประทับ',    'href' => base_url('stamps.php'),     'icon' => '#app-i-stamp'],
            ['id' => 'scan',       'label' => 'สแกน QR',      'href' => base_url('scan.php'),       'icon' => '#app-i-qr', 'center' => true],
            ['id' => 'photobooth', 'label' => 'Photobooth',  'href' => base_url('photobooth.php'), 'icon' => '#app-i-camera'],
            ['id' => 'guide',      'label' => 'คู่มือ & บอร์ด', 'href' => base_url('guide.php'),      'icon' => '#app-i-guide'],
        ];
        ?>
</main>

<?php if (!$hideNav): ?>
<nav class="app-bottom-nav" aria-label="เมนูหลักแอปพลิเคชัน">
  <div class="app-bottom-nav-inner">
    <?php foreach ($tabs as $tab): ?>
      <?php
        $isActive = ($activeTab === $tab['id']);
        $isCenter = !empty($tab['center']);
        $cls = 'app-nav-item' . ($isCenter ? ' is-center' : '') . ($isActive ? ' is-active' : '');
      ?>
      <a href="<?= e($tab['href']) ?>" class="<?= e($cls) ?>"<?= $isActive ? ' aria-current="page"' : '' ?>>
        <span class="app-nav-icon">
          <svg aria-hidden="true"><use href="<?= e($tab['icon']) ?>"/></svg>
        </span>
        <span class="app-nav-label"><?= e($tab['label']) ?></span>
      </a>
    <?php endforeach; ?>
  </div>
</nav>
<?php endif; ?>

<!-- Toast Stack -->
<div class="app-toast-stack" id="appToastStack" role="status" aria-live="polite"></div>

<!-- Reusable Bottom-Sheet / Modal -->
<div class="app-modal-backdrop" id="appModalBackdrop" hidden aria-hidden="true">
  <div class="app-modal-sheet" id="appModalSheet" role="dialog" aria-modal="true" aria-labelledby="appModalTitle">
    <div class="app-modal-handle" aria-hidden="true"></div>
    <div class="app-modal-header">
      <h2 class="app-modal-title" id="appModalTitle">รายละเอียด</h2>
      <button type="button" class="app-modal-close" data-modal-close aria-label="ปิดหน้าต่าง">
        <svg aria-hidden="true"><use href="#app-i-close"/></svg>
      </button>
    </div>
    <div class="app-modal-body" id="appModalBody"></div>
  </div>
</div>

<?php if ($hasFirebase): ?>
<script src="https://www.gstatic.com/firebasejs/10.12.2/firebase-app-compat.js"></script>
<script src="https://www.gstatic.com/firebasejs/10.12.2/firebase-auth-compat.js"></script>
<?php endif; ?>
<script src="<?= e(base_url('assets/js/qrcode.min.js')) ?>?v=<?= @filemtime(__DIR__ . '/../assets/js/qrcode.min.js') ?: 1 ?>"></script>
<?php if (!empty($mergedOpts['extra_js']) && is_array($mergedOpts['extra_js'])): ?>
  <?php foreach ($mergedOpts['extra_js'] as $jsPath): ?>
<script src="<?= e(base_url($jsPath)) ?>"></script>
  <?php endforeach; ?>
<?php endif; ?>
</body>
</html>
<?php
    }
}
