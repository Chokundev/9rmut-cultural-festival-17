<?php
/**
 * Layout หลักสำหรับระบบหลังบ้าน — Quiet Monochrome + Violet + Glass Chrome
 */

function render_admin_header(string $title, string $group, array $admin, array $opts = []): void
{
    $legacyMap = [
        'news'       => 'content',
        'gallery'    => 'content',
        'downloads'  => 'content',
        'blessings'  => 'content',
        'schedule'   => 'events',
        'results'    => 'events',
        'photobooth' => 'community',
        'survival'   => 'community',
        'boards'     => 'community',
        'admins'     => 'settings',
    ];
    $activeGroup = $legacyMap[$group] ?? $group;

    $hubs = [
        [
            'id'    => 'dashboard',
            'label' => 'ภาพรวม',
            'href'  => base_url('admin/index.php'),
            'icon'  => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="7" height="9" rx="2"/><rect x="14" y="3" width="7" height="5" rx="2"/><rect x="14" y="12" width="7" height="9" rx="2"/><rect x="3" y="16" width="7" height="5" rx="2"/></svg>',
        ],
        [
            'id'    => 'content',
            'label' => 'เนื้อหาเว็บ',
            'href'  => base_url('admin/news.php'),
            'icon'  => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M4 22h16a2 2 0 0 0 2-2V4a2 2 0 0 0-2-2H8a2 2 0 0 0-2 2v16a2 2 0 0 1-2 2Zm0 0a2 2 0 0 1-2-2v-9c0-1.1.9-2 2-2h2"/><path d="M18 14h-8"/><path d="M15 18h-5"/><path d="M10 6h8v4h-8V6Z"/></svg>',
        ],
        [
            'id'    => 'events',
            'label' => 'งานและประกวด',
            'href'  => base_url('admin/schedule.php'),
            'icon'  => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4"/><path d="M8 2v4"/><path d="M3 10h18"/><path d="m9 16 2 2 4-4"/></svg>',
        ],
        [
            'id'    => 'registration',
            'label' => 'บัตร & เช็กอิน',
            'href'  => base_url('admin/registration.php'),
            'icon'  => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="5" width="18" height="14" rx="2"/><circle cx="9" cy="12" r="2"/><path d="M15 10h3"/><path d="M15 14h3"/></svg>',
        ],
        [
            'id'    => 'community',
            'label' => 'บริการ & บอร์ด',
            'href'  => base_url('admin/photobooth.php'),
            'icon'  => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3l1.9 3.8 4.2.6-3 3 .7 4.2-3.8-2-3.8 2 .7-4.2-3-3 4.2-.6z"/><path d="M5 19h14"/></svg>',
        ],
        [
            'id'    => 'settings',
            'label' => 'ตั้งค่า',
            'href'  => base_url('admin/settings.php'),
            'icon'  => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M12.22 2h-.44a2 2 0 0 0-2 2v.18a2 2 0 0 1-1 1.73l-.43.25a2 2 0 0 1-2 0l-.15-.08a2 2 0 0 0-2.73.73l-.22.38a2 2 0 0 0 .73 2.73l.15.1a2 2 0 0 1 1 1.72v.51a2 2 0 0 1-1 1.74l-.15.09a2 2 0 0 0-.73 2.73l.22.38a2 2 0 0 0 2.73.73l.15-.08a2 2 0 0 1 2 0l.43.25a2 2 0 0 1 1 1.73V20a2 2 0 0 0 2 2h.44a2 2 0 0 0 2-2v-.18a2 2 0 0 1 1-1.73l.43-.25a2 2 0 0 1 2 0l.15.08a2 2 0 0 0 2.73-.73l.22-.39a2 2 0 0 0-.73-2.73l-.15-.08a2 2 0 0 1-1-1.74v-.5a2 2 0 0 1 1-1.74l.15-.09a2 2 0 0 0 .73-2.73l-.22-.38a2 2 0 0 0-2.73-.73l-.15.08a2 2 0 0 1-2 0l-.43-.25a2 2 0 0 1-1-1.73V4a2 2 0 0 0-2-2z"/><circle cx="12" cy="12" r="3"/></svg>',
        ],
    ];

    $subtitle = trim((string)($opts['subtitle'] ?? ''));
    $subtabs  = is_array($opts['subtabs'] ?? null) ? $opts['subtabs'] : [];
    $toast    = is_array($opts['toast'] ?? null) ? $opts['toast'] : [];
    $toastMsg = trim((string)($toast['msg'] ?? ''));
    $toastType = ($toast['type'] ?? 'ok') === 'err' ? 'err' : 'ok';

    $adminName   = trim((string)($admin['name'] ?? 'ผู้ดูแลระบบ'));
    $adminEmail  = trim((string)($admin['email'] ?? ''));
    $adminAvatar = trim((string)($admin['avatar'] ?? ''));
    $initial     = mb_strtoupper(mb_substr($adminName !== '' ? $adminName : 'A', 0, 1));
    $baseRoot    = base_url('');
    ?>
<!DOCTYPE html>
<html lang="th">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($title) ?> — ระบบหลังบ้าน ๙ มทร. ครั้งที่ ๑๗</title>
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
<style>
  @media (min-width: 960px) and (max-width: 1400px) {
    .adm-tabs { gap: 2px; padding: 4px; }
    .adm-tab { padding: 7px 11px; font-size: 0.83rem; gap: 6px; white-space: nowrap; }
  }
</style>
</head>
<body data-adm-base="<?= e($baseRoot) ?>">
<div class="adm-progress" id="admProgress" aria-hidden="true"></div>

<header class="adm-top">
  <a class="adm-brand" href="<?= e(base_url('admin/index.php')) ?>">
    <img class="adm-brand__logo" src="<?= e(base_url('assets/img/temp/emblem.webp')) ?>" alt="">
    <span class="adm-brand__text">
      <span class="adm-brand__title">๙ ราชมงคลฯ ๑๗</span>
      <span class="adm-brand__sub">Admin Console</span>
    </span>
  </a>

  <div class="adm-tabs-wrap">
    <nav class="adm-tabs g-chrome" aria-label="หมวดเมนูหลัก">
      <?php foreach ($hubs as $h): ?>
        <a href="<?= e($h['href']) ?>" class="adm-tab <?= $activeGroup === $h['id'] ? 'is-active' : '' ?>">
          <?= $h['icon'] ?>
          <span><?= e($h['label']) ?></span>
        </a>
      <?php endforeach; ?>
    </nav>
  </div>

  <div class="adm-top__right">
    <button type="button" class="adm-cmd-btn" data-open-palette title="ค้นหาคำสั่ง (Ctrl+K)">
      <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/></svg>
      <span>ค้นหา</span>
      <kbd>Ctrl K</kbd>
    </button>

    <button type="button" class="adm-theme-pill" data-theme-toggle aria-label="สลับธีมสว่าง/มืด" title="สลับธีม">
      <svg class="ic-moon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3a6 6 0 0 0 9 9 9 9 0 1 1-9-9Z"/></svg>
      <svg class="ic-sun" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="4"/><path d="M12 2v2"/><path d="M12 20v2"/><path d="m4.93 4.93 1.41 1.41"/><path d="m17.66 17.66 1.41 1.41"/><path d="M2 12h2"/><path d="M20 12h2"/><path d="m6.34 17.66-1.41 1.41"/><path d="m19.07 4.93-1.41 1.41"/></svg>
    </button>

    <div class="adm-profile">
      <button type="button" class="adm-avatar" id="admProfileBtn" aria-expanded="false" aria-haspopup="menu">
        <?php if ($adminAvatar !== ''): ?>
          <img class="adm-avatar__img" src="<?= e($adminAvatar) ?>" alt="">
        <?php else: ?>
          <span class="adm-avatar__fallback"><?= e($initial) ?></span>
        <?php endif; ?>
        <span class="adm-avatar__name"><?= e($adminName) ?></span>
      </button>

      <div class="adm-menu g-chrome" id="admProfileMenu" role="menu">
        <div class="adm-menu__head">
          <div class="adm-menu__name"><?= e($adminName) ?></div>
          <div class="adm-menu__email"><?= e($adminEmail) ?></div>
        </div>
        <a class="adm-menu__item" href="<?= e(base_url('index.php')) ?>" target="_blank" rel="noopener" role="menuitem">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"/><polyline points="15 3 21 3 21 9"/><line x1="10" y1="14" x2="21" y2="3"/></svg>
          <span>เปิดหน้าเว็บไซต์หลัก</span>
        </a>
        <button type="button" class="adm-menu__item" data-open-palette role="menuitem">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/></svg>
          <span>Command Palette (Ctrl+K)</span>
        </button>
        <a class="adm-menu__item adm-menu__item--danger" href="<?= e(base_url('admin/logout.php')) ?>" role="menuitem">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>
          <span>ออกจากระบบ</span>
        </a>
      </div>
    </div>
  </div>
</header>

<aside class="adm-dock g-chrome" aria-label="แถบนำทางด่วน">
  <?php foreach ($hubs as $h): ?>
    <a href="<?= e($h['href']) ?>"
       class="adm-dock__btn <?= $activeGroup === $h['id'] ? 'is-active' : '' ?>"
       data-tip="<?= e($h['label']) ?>"
       aria-label="<?= e($h['label']) ?>">
      <?= $h['icon'] ?>
    </a>
  <?php endforeach; ?>
  <span class="adm-dock__sep" aria-hidden="true"></span>
  <a href="<?= e(base_url('index.php')) ?>"
     class="adm-dock__btn"
     target="_blank"
     rel="noopener"
     data-tip="ดูหน้าเว็บไซต์"
     aria-label="ดูหน้าเว็บไซต์">
    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><path d="M12 2a14.5 14.5 0 0 0 0 20 14.5 14.5 0 0 0 0-20"/><path d="M2 12h20"/></svg>
  </a>
</aside>

<main class="adm-main">
  <div class="adm-pagehead">
    <div>
      <h1 class="adm-pagehead__title"><?= e($title) ?></h1>
      <?php if ($subtitle !== ''): ?>
        <p class="adm-pagehead__sub"><?= e($subtitle) ?></p>
      <?php endif; ?>
    </div>
    <?php if (!empty($subtabs)): ?>
      <nav class="seg" aria-label="เมนูย่อย">
        <?php foreach ($subtabs as $st): ?>
          <a href="<?= e((string)$st['href']) ?>"
             class="seg__btn <?= !empty($st['active']) ? 'is-active' : '' ?>">
            <?= e((string)$st['label']) ?>
          </a>
        <?php endforeach; ?>
      </nav>
    <?php endif; ?>
  </div>

  <?php if ($toastMsg !== ''): ?>
    <div id="admFlashToast" data-toast="<?= e($toastMsg) ?>" data-type="<?= e($toastType) ?>" hidden></div>
  <?php endif; ?>
<?php
}

function render_admin_footer(): void
{
    ?>
</main>

<div class="adm-toasts" id="admToasts" aria-live="polite" aria-atomic="true"></div>

<div class="modal-overlay g-chrome" id="admConfirmModal" aria-hidden="true" role="dialog" aria-modal="true" aria-labelledby="admConfirmTitle">
  <div class="modal-container">
    <h2 class="modal-container__title" id="admConfirmTitle">ยืนยันการดำเนินการ</h2>
    <p class="modal-container__body" id="admConfirmMsg">คุณต้องการดำเนินการนี้ใช่หรือไม่?</p>
    <div class="modal-container__actions">
      <button type="button" class="btn btn--ghost btn--sm" id="admConfirmCancel">ยกเลิก</button>
      <button type="button" class="btn btn--danger btn--sm" id="admConfirmOk">ยืนยัน</button>
    </div>
  </div>
</div>

<div class="adm-palette" id="admPalette" aria-hidden="true" role="dialog" aria-modal="true" aria-label="Command Palette">
  <div class="adm-palette__box g-chrome">
    <div class="adm-palette__head">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/></svg>
      <input type="text" class="adm-palette__input" id="admPaletteInput" placeholder="พิมพ์เพื่อไปที่หน้าหรือคำสั่ง..." autocomplete="off">
      <span class="adm-palette__kbd">ESC</span>
    </div>
    <div class="adm-palette__list" id="admPaletteList"></div>
  </div>
</div>

<script src="<?= e(base_url('admin/assets/js/admin.js')) ?>"></script>
</body>
</html>
<?php
}
