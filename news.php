<?php
require_once __DIR__ . '/includes/helpers.php';
$newsList = db()->query(
    'SELECT * FROM ' . tbl('news') . ' WHERE is_published = 1 ORDER BY published_at DESC, id DESC'
)->fetchAll();
$activeNav = 'news';
$pageTitle = 'ข่าวประกาศ — ๙ ราชมงคลร่วมใจสืบสานวัฒนธรรมไทย ครั้งที่ ๑๗';
require __DIR__ . '/includes/header.php';
?>

<section class="page-hero">
  <div class="container">
    <nav class="breadcrumb" aria-label="เส้นทาง"><a href="<?= e(base_url('index.php')) ?>">หน้าแรก</a><span>/</span><span>ข่าวประกาศ</span></nav>
    <span class="eyebrow">ประชาสัมพันธ์</span>
    <h1>ข่าวประกาศและความเคลื่อนไหว</h1>
    <p>ติดตามประกาศสำคัญ กำหนดการซ้อม เกณฑ์การประกวด และความคืบหน้าการจัดงานจากเจ้าภาพ มทร.พระนคร</p>
  </div>
</section>

<section class="section band-ivory">
  <div class="container" style="max-width:880px">
    <div class="news-list">
      <?php if (!$newsList): ?>
        <p style="color:var(--muted)">ยังไม่มีข่าวประกาศในขณะนี้</p>
      <?php endif; ?>
      <?php foreach ($newsList as $n): ?>
      <a class="news reveal" href="<?= e(base_url('news-view.php?slug=' . urlencode($n['slug']))) ?>">
        <?php if (!empty($n['cover_path'])): ?>
          <span class="img"><img src="<?= e(base_url($n['cover_path'])) ?>" alt="" loading="lazy"></span>
        <?php else: ?>
          <span class="img ph"><img src="<?= e(base_url('assets/img/temp/emblem.webp')) ?>" alt=""></span>
        <?php endif; ?>
        <span>
          <time><?= e(th_date($n['published_at'])) ?></time>
          <h3><?= e($n['title']) ?><?php if ($n['is_sample']): ?><span class="sample">ตัวอย่าง</span><?php endif; ?></h3>
          <p><?= e($n['excerpt']) ?></p>
        </span>
      </a>
      <?php endforeach; ?>
    </div>
    <p class="more"><a class="btn btn-tonal" href="<?= e(base_url('downloads.php')) ?>">ดูเอกสารดาวน์โหลดทั้งหมด<svg><use href="#i-arrow"/></svg></a></p>
  </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
