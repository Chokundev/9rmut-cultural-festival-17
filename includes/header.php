<?php
/**
 * Header สาธารณะ — Navbar กระชับ ๕ ลิงก์ + ปุ่มรับรูปภาพ + Sliding Nav Indicator
 */

require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/csrf.php';

$pageTitle = $pageTitle ?? '๙ ราชมงคลร่วมใจสืบสานวัฒนธรรมไทย ครั้งที่ ๑๗';
$pageDesc  = $pageDesc ?? 'กิจกรรม ๙ ราชมงคลร่วมใจสืบสานวัฒนธรรมไทย ครั้งที่ ๑๗ “ราชมงคลรวมใจภักดิ์ รักษ์สานศิลป์แผ่นดินสยาม” ๓๑ มีนาคม – ๕ เมษายน ๒๕๗๐ ณ มทร.พระนคร และลานคนเมือง ศาลาว่าการกรุงเทพมหานคร';
$activeNav = $activeNav ?? 'home';
$galleryUrl = setting('gallery_url', '#');

$navItems = [
    ['id' => 'home',     'label' => 'หน้าแรก',    'href' => base_url('index.php')],
    ['id' => 'about',    'label' => 'เกี่ยวกับงาน', 'href' => base_url('about.php')],
    ['id' => 'schedule', 'label' => 'กำหนดการ',   'href' => base_url('schedule.php')],
    ['id' => 'contest',  'label' => 'การประกวด',   'href' => base_url('contest.php')],
    ['id' => 'news',     'label' => 'ข่าวประกาศ',  'href' => base_url('news.php')],
];
?>
<!DOCTYPE html>
<html lang="th">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($pageTitle) ?></title>
<meta name="description" content="<?= e($pageDesc) ?>">
<meta name="theme-color" content="#3a1f57">
<meta property="og:title" content="<?= e($pageTitle) ?>">
<meta property="og:description" content="<?= e($pageDesc) ?>">
<meta property="og:image" content="<?= e(base_url('assets/img/temp/logo-event.webp')) ?>">
<link rel="icon" href="<?= e(base_url('assets/img/temp/emblem.webp')) ?>">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Noto+Serif+Thai:wght@500;600;700&family=IBM+Plex+Sans+Thai:wght@400;500;600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= e(base_url('assets/css/site.css')) ?>">
</head>
<body>
<a class="skip" href="#main">ข้ามไปเนื้อหาหลัก</a>

<!-- reusable SVG symbols -->
<svg width="0" height="0" style="position:absolute" aria-hidden="true">
  <symbol id="i-flower" viewBox="0 0 24 24"><g fill="currentColor"><path d="M12 2c2.2 3.3 2.2 5.6 0 8.2-2.2-2.6-2.2-4.9 0-8.2zM22 12c-3.3 2.2-5.6 2.2-8.2 0 2.6-2.2 4.9-2.2 8.2 0zM12 22c-2.2-3.3-2.2-5.6 0-8.2 2.2 2.6 2.2 4.9 0 8.2zM2 12c3.3-2.2 5.6-2.2 8.2 0-2.6 2.2-4.9 2.2-8.2 0z"/><circle cx="12" cy="12" r="1.6"/></g></symbol>
  <symbol id="i-cal" viewBox="0 0 24 24"><g fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><rect x="3.5" y="5" width="17" height="15" rx="2.5"/><path d="M3.5 10h17M8 3v4M16 3v4"/></g></symbol>
  <symbol id="i-pin" viewBox="0 0 24 24"><g fill="none" stroke="currentColor" stroke-width="1.8"><path d="M12 21s-7-6.2-7-11.5A7 7 0 0 1 19 9.5C19 14.8 12 21 12 21z"/><circle cx="12" cy="9.5" r="2.5"/></g></symbol>
  <symbol id="i-photo" viewBox="0 0 24 24"><g fill="none" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round"><rect x="3" y="5" width="18" height="15" rx="2.5"/><circle cx="9" cy="10" r="1.8"/><path d="M21 16l-5-5-8 9"/></g></symbol>
  <symbol id="i-pass" viewBox="0 0 24 24"><g fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4.5" width="18" height="15" rx="3"/><circle cx="9" cy="11" r="2.2"/><path d="M5.8 16.5c.8-1.8 2-2.5 3.2-2.5s2.4.7 3.2 2.5"/><path d="M14.5 9.5h3.8M14.5 13h3.8"/></g></symbol>
  <symbol id="i-arrow" viewBox="0 0 24 24"><path d="M5 12h14M13 6l6 6-6 6" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></symbol>
  <symbol id="i-trophy" viewBox="0 0 24 24"><g fill="none" stroke="currentColor" stroke-width="1.6" stroke-linejoin="round"><path d="M7 4h10v4a5 5 0 0 1-10 0V4z"/><path d="M7 6H4a3 3 0 0 0 3 4M17 6h3a3 3 0 0 1-3 4M12 13v4M8 21h8l-1-4H9l-1 4z"/></g></symbol>
  <symbol id="i-mic" viewBox="0 0 24 24"><g fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"><rect x="9" y="3" width="6" height="11" rx="3"/><path d="M5.5 11a6.5 6.5 0 0 0 13 0M12 17.5V21"/></g></symbol>
  <symbol id="i-nav" viewBox="0 0 24 24"><path d="M3 11l18-8-8 18-2-8-8-2z" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linejoin="round"/></symbol>
  <symbol id="i-play" viewBox="0 0 24 24"><path d="M7 4l13 8-13 8V4z" fill="currentColor"/></symbol>
  <symbol id="i-crown" viewBox="0 0 48 48"><g fill="none" stroke="currentColor" stroke-width="1.6" stroke-linejoin="round"><path d="M24 4c2 3 2 5 0 7-2-2-2-4 0-7zM14 22l4-9 6 6 6-6 4 9M12 22h24l-2 6H14l-2-6zM15 28v10h18V28M11 38h26v4H11z"/><circle cx="24" cy="33" r="2"/></g></symbol>
  <symbol id="i-file" viewBox="0 0 24 24"><g fill="none" stroke="currentColor" stroke-width="1.7"><path d="M6 3h8l4 4v14H6z"/><path d="M14 3v4h4"/></g></symbol>
  <symbol id="i-download" viewBox="0 0 24 24"><g fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 4v11m0 0l-4-4m4 4l4-4M4 19h16"/></g></symbol>
  <symbol id="i-pen" viewBox="0 0 24 24"><g fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L8 18l-4 1 1-4 11.5-11.5z"/></g></symbol>
  <symbol id="i-close" viewBox="0 0 24 24"><path d="M6 6l12 12M18 6L6 18" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></symbol>
  <symbol id="i-check" viewBox="0 0 24 24"><path d="M5 12.5l4.5 4.5L19 7.5" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></symbol>
  <symbol id="river" viewBox="0 0 1200 36" preserveAspectRatio="none">
    <path d="M0 18 C150 2 300 34 450 18 S750 2 900 18 S1100 34 1200 18" fill="none" stroke="url(#riverGrad)" stroke-width="2"/>
    <path d="M0 24 C150 8 300 40 450 24 S750 8 900 24 S1100 40 1200 24" fill="none" stroke="url(#riverGrad)" stroke-width=".8" opacity=".6"/>
  </symbol>
  <defs>
    <linearGradient id="riverGrad" x1="0" x2="1"><stop offset="0" stop-color="#B8862B" stop-opacity="0"/><stop offset=".2" stop-color="#C99A3A"/><stop offset=".5" stop-color="#F0D58C"/><stop offset=".8" stop-color="#C99A3A"/><stop offset="1" stop-color="#B8862B" stop-opacity="0"/></linearGradient>
  </defs>
  <symbol id="underline" viewBox="0 0 120 14"><g fill="none" stroke="#B8862B" stroke-width="1.2"><path d="M0 7h46M74 7h46"/></g><g fill="#B8862B"><path d="M60 1c1.8 2.6 1.8 4.2 0 6-1.8-1.8-1.8-3.4 0-6zM60 13c-1.8-2.6-1.8-4.2 0-6 1.8 1.8 1.8 3.4 0 6zM53 7c2.6-1.8 4.2-1.8 6 0-1.8 1.8-3.4 1.8-6 0zM67 7c-2.6 1.8-4.2 1.8-6 0 1.8-1.8 3.4-1.8 6 0z"/><circle cx="46" cy="7" r="1.4"/><circle cx="74" cy="7" r="1.4"/></g></symbol>
</svg>

<header class="site-header" id="top">
  <div class="container nav">
    <a class="brand" href="<?= e(base_url('index.php')) ?>" aria-label="หน้าแรก">
      <img src="<?= e(base_url('assets/img/temp/emblem.webp')) ?>" alt="" width="38" height="44">
      <span class="brand-text"><strong>๙ ราชมงคลร่วมใจฯ ครั้งที่ ๑๗</strong><span>สืบสานวัฒนธรรมไทย · ๒๕๗๐</span></span>
    </a>
    <ul class="menu" id="menu">
      <?php foreach ($navItems as $item): ?>
        <li><a href="<?= e($item['href']) ?>"<?= $activeNav === $item['id'] ? ' aria-current="page"' : '' ?>><?= e($item['label']) ?></a></li>
      <?php endforeach; ?>
    </ul>
    <div class="nav-cta">
      <a class="btn btn-tonal btn-sm btn-mypass" href="<?= e(base_url('pass.php')) ?>"><svg><use href="#i-pass"/></svg>My Pass</a>
      <a class="btn btn-primary btn-sm js-gallery" href="<?= e($galleryUrl) ?>" target="_blank" rel="noopener"><svg><use href="#i-photo"/></svg>รับรูปภาพ</a>
      <button class="menu-toggle" aria-controls="menu" aria-expanded="false" aria-label="เปิดเมนู"><svg viewBox="0 0 24 24" aria-hidden="true"><line class="bar b1" x1="4" y1="7" x2="20" y2="7"/><line class="bar b2" x1="4" y1="12" x2="20" y2="12"/><line class="bar b3" x1="4" y1="17" x2="20" y2="17"/></svg></button>
    </div>
  </div>
</header>

<main id="main">
