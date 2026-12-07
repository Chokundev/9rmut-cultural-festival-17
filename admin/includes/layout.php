<?php
/**
 * Layout หลักสำหรับระบบหลังบ้าน
 */

function render_admin_header(string $title, string $active, array $admin): void
{
    $nav = [
        ['id' => 'dashboard', 'label' => 'ภาพรวม',             'href' => base_url('admin/index.php')],
        ['id' => 'news',      'label' => 'ข่าวประกาศ',          'href' => base_url('admin/news.php')],
        ['id' => 'gallery',   'label' => 'ภาพ Carousel',         'href' => base_url('admin/gallery.php')],
        ['id' => 'downloads', 'label' => 'เอกสารดาวน์โหลด',     'href' => base_url('admin/downloads.php')],
        ['id' => 'schedule',  'label' => 'กำหนดการ',            'href' => base_url('admin/schedule.php')],
        ['id' => 'results',   'label' => 'ผลการประกวด',         'href' => base_url('admin/results.php')],
        ['id' => 'blessings', 'label' => 'คำถวายพระพร',         'href' => base_url('admin/blessings.php')],
        ['id' => 'settings',  'label' => 'ตั้งค่าทั่วไป',         'href' => base_url('admin/settings.php')],
        ['id' => 'admins',    'label' => 'ผู้ดูแล & ประวัติ',     'href' => base_url('admin/admins.php')],
    ];
    ?>
<!DOCTYPE html>
<html lang="th">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($title) ?> — ระบบหลังบ้าน ๙ มทร. ครั้งที่ ๑๗</title>
<link rel="icon" href="<?= e(base_url('assets/img/temp/emblem.webp')) ?>">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Noto+Serif+Thai:wght@500;600;700&family=IBM+Plex+Sans+Thai:wght@400;500;600&display=swap" rel="stylesheet">
<style>
:root{
  --ivory:#FCF8F0; --cream:#F5EDDC; --cream-deep:#EFE3CA; --gold:#B8862B;
  --purple:#4E2C70; --purple-deep:#2D1846; --purple-ink:#3A1F57; --purple-soft:#F1EAF6;
  --ink:#2A2019; --muted:#6D6152; --hairline:rgba(184,134,43,.22);
  --font-head:"Noto Serif Thai",serif; --font-body:"IBM Plex Sans Thai",system-ui,sans-serif;
}
*{box-sizing:border-box}
body{margin:0;background:var(--ivory);color:var(--ink);font-family:var(--font-body);line-height:1.65;display:grid;grid-template-columns:256px 1fr;min-height:100vh}
h1,h2,h3{font-family:var(--font-head);color:var(--purple-ink);margin:0}
a{color:inherit}
.sidebar{background:var(--purple-deep);color:#EFE6F7;padding:24px 18px;display:flex;flex-direction:column;gap:20px}
.s-brand{display:flex;align-items:center;gap:10px;text-decoration:none;padding-bottom:16px;border-bottom:1px solid rgba(221,183,94,.2)}
.s-brand img{width:34px;height:auto}
.s-brand strong{font-family:var(--font-head);font-size:.95rem;color:#fff;display:block;line-height:1.3}
.s-brand span{font-size:.76rem;color:#D6C4EA}
.s-nav{display:grid;gap:4px}
.s-nav a{padding:10px 14px;border-radius:10px;text-decoration:none;font-size:.94rem;color:#E7DCF0;transition:background .18s,color .18s}
.s-nav a:hover{background:rgba(255,255,255,.08)}
.s-nav a.active{background:var(--purple);color:#fff;font-weight:600}
.s-foot{margin-top:auto;padding-top:16px;border-top:1px solid rgba(221,183,94,.2);font-size:.84rem;display:grid;gap:8px}
.s-foot .user{color:#F3E3B8;word-break:break-word}
.main{padding:clamp(20px,3.5vw,40px);max-width:1120px;width:100%}
.topbar{display:flex;flex-wrap:wrap;justify-content:space-between;align-items:center;gap:12px;padding-bottom:18px;border-bottom:1px solid var(--hairline);margin-bottom:28px}
.topbar h1{font-size:clamp(1.45rem,2.6vw,1.95rem)}
.btn{display:inline-flex;align-items:center;gap:6px;min-height:42px;padding:.55em 1.25em;border-radius:999px;border:0;font:600 .92rem/1.2 var(--font-body);cursor:pointer;text-decoration:none;transition:transform .18s,background .18s}
.btn:hover{transform:translateY(-1px)}
.btn-primary{background:var(--purple);color:#fff}
.btn-tonal{background:var(--cream);color:var(--purple-ink)}
.btn-danger{background:#FDECEC;color:#9E1C1C}
.btn-sm{min-height:34px;padding:.35em .9em;font-size:.84rem}
.grid-stats{display:grid;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));gap:16px;margin-bottom:28px}
.stat{background:var(--cream);border-radius:16px;padding:18px 20px}
.stat span{font-size:.86rem;color:var(--muted);display:block}
.stat b{font-family:var(--font-head);font-size:2rem;color:var(--purple-ink)}
.panel{background:var(--cream);border-radius:18px;padding:22px 24px;margin-bottom:24px}
.panel h2{font-size:1.22rem;margin-bottom:14px}
.form-grid{display:grid;gap:14px}
.form-row{display:grid;grid-template-columns:1fr 1fr;gap:14px}
label.lbl{display:block;font-weight:600;font-size:.88rem;color:var(--purple-ink);margin-bottom:5px}
input[type=text],input[type=email],input[type=date],input[type=time],input[type=url],input[type=number],select,textarea{
  width:100%;padding:10px 13px;border:0;border-radius:10px;background:var(--ivory);color:var(--ink);font:400 .94rem/1.45 var(--font-body)
}
textarea{min-height:110px;resize:vertical}
table{width:100%;border-collapse:collapse;font-size:.92rem}
th,td{text-align:left;padding:12px 10px;border-bottom:1px solid var(--hairline);vertical-align:top}
th{font-weight:600;color:var(--purple-ink)}
.alert{padding:12px 16px;border-radius:12px;margin-bottom:20px;font-size:.94rem}
.alert-ok{background:#EAF6ED;color:#175B2B}
.alert-err{background:#FDECEC;color:#9E1C1C}
.pill{display:inline-block;padding:2px 10px;border-radius:999px;font-size:.78rem;font-weight:600;background:var(--purple-soft);color:var(--purple)}
@media(max-width:860px){body{grid-template-columns:1fr}.sidebar{gap:12px}.s-nav{grid-template-columns:repeat(auto-fit,minmax(130px,1fr))}.form-row{grid-template-columns:1fr}}
</style>
</head>
<body>
<aside class="sidebar">
  <a class="s-brand" href="<?= e(base_url('index.php')) ?>" target="_blank" rel="noopener">
    <img src="<?= e(base_url('assets/img/temp/emblem.webp')) ?>" alt="">
    <span><strong>๙ ราชมงคลฯ ๑๗</strong><span>จัดการเว็บไซต์ · ดูหน้าเว็บ ↗</span></span>
  </a>
  <nav class="s-nav" aria-label="เมนูหลังบ้าน">
    <?php foreach ($nav as $n): ?>
      <a href="<?= e($n['href']) ?>" class="<?= $active === $n['id'] ? 'active' : '' ?>"><?= e($n['label']) ?></a>
    <?php endforeach; ?>
  </nav>
  <div class="s-foot">
    <div class="user"><?= e($admin['name']) ?><br><small><?= e($admin['email']) ?></small></div>
    <a class="btn btn-tonal btn-sm" href="<?= e(base_url('admin/logout.php')) ?>">ออกจากระบบ</a>
  </div>
</aside>
<main class="main">
  <div class="topbar">
    <h1><?= e($title) ?></h1>
    <a class="btn btn-tonal btn-sm" href="<?= e(base_url('index.php')) ?>" target="_blank" rel="noopener">เปิดหน้าเว็บไซต์</a>
  </div>
<?php
}

function render_admin_footer(): void
{
    echo "</main></body></html>";
}
