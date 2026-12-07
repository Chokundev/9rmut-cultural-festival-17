<?php
require_once __DIR__ . '/includes/helpers.php';
$pdo = db();
$days = $pdo->query('SELECT * FROM ' . tbl('schedule_days') . ' ORDER BY sort_order ASC, event_date ASC')->fetchAll();
$items = $pdo->query('SELECT * FROM ' . tbl('schedule_items') . ' ORDER BY start_time ASC, sort_order ASC')->fetchAll();
$byDay = [];
foreach ($items as $it) {
    $byDay[(int)$it['day_id']][] = $it;
}

$activeNav = 'schedule';
$pageTitle = 'กำหนดการ — ๙ ราชมงคลร่วมใจสืบสานวัฒนธรรมไทย ครั้งที่ ๑๗';
require __DIR__ . '/includes/header.php';
?>

<section class="page-hero">
  <div class="container">
    <nav class="breadcrumb" aria-label="เส้นทาง"><a href="<?= e(base_url('index.php')) ?>">หน้าแรก</a><span>/</span><span>กำหนดการ</span></nav>
    <span class="eyebrow">๓๑ มีนาคม – ๕ เมษายน ๒๕๗๐</span>
    <h1>กำหนดการฉบับเต็ม ๖ วัน</h1>
    <p>รวมกำหนดการสัมมนาเครือข่ายประกันคุณภาพกิจกรรมนักศึกษา พิธีถวายพระพรชัยมงคล พิธีเปิด การแสดงศิลปวัฒนธรรม ๙ มทร. และการประกวดขับร้องเพลงลูกทุ่ง</p>
  </div>
</section>

<section class="section band-ivory">
  <div class="container" style="max-width:920px">
    <div class="filter-row" role="navigation" aria-label="ข้ามไปยังวัน">
      <?php foreach ($days as $d): ?>
        <a class="filter-pill" style="text-decoration:none;display:inline-flex;align-items:center" href="#day-<?= e($d['event_date']) ?>">
          <?= e($d['day_num_th'] . ' ' . $d['month_th']) ?>
        </a>
      <?php endforeach; ?>
    </div>

    <?php foreach ($days as $d):
      $list = $byDay[(int)$d['id']] ?? [];
    ?>
    <article class="panel reveal" id="day-<?= e($d['event_date']) ?>" style="margin-top:42px">
      <div class="panel-head">
        <h3>วัน<?= e($d['weekday_th']) ?>ที่ <?= e($d['day_num_th'] . ' ' . $d['month_th']) ?> ๒๕๗๐</h3>
        <span><?= $d['is_highlight'] ? 'ไฮไลต์ประจำวัน' : 'กิจกรรมผู้เข้าร่วม' ?></span>
      </div>
      <?php if ($list): ?>
      <ol class="tl">
        <?php foreach ($list as $it): ?>
        <li class="<?= $it['is_key'] ? 'key' : '' ?>">
          <time><?= e(th_time($it['start_time'])) ?> – <?= e(th_time($it['end_time'])) ?> น.</time>
          <div>
            <div class="what"><?= e($it['title']) ?></div>
            <span class="where"><svg><use href="#i-pin"/></svg><?= e($it['venue'] ?: '—') ?></span>
          </div>
        </li>
        <?php endforeach; ?>
      </ol>
      <?php else: ?>
        <p style="padding:20px 0;color:var(--muted)">ยังไม่มีรายการกิจกรรมในวันนี้</p>
      <?php endif; ?>
    </article>
    <?php endforeach; ?>
  </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
