<?php
require_once __DIR__ . '/includes/helpers.php';
$downloads = db()->query(
    'SELECT * FROM ' . tbl('downloads') . ' WHERE is_published = 1 ORDER BY sort_order ASC, id ASC'
)->fetchAll();
$activeNav = 'news';
$pageTitle = 'ดาวน์โหลดเอกสาร — ๙ ราชมงคลร่วมใจสืบสานวัฒนธรรมไทย ครั้งที่ ๑๗';
require __DIR__ . '/includes/header.php';
?>

<section class="page-hero">
  <div class="container">
    <nav class="breadcrumb" aria-label="เส้นทาง"><a href="<?= e(base_url('index.php')) ?>">หน้าแรก</a><span>/</span><span>ดาวน์โหลดเอกสาร</span></nav>
    <span class="eyebrow">เอกสารประชาสัมพันธ์</span>
    <h1>ดาวน์โหลดเอกสารและไฟล์โลโก้</h1>
    <p>รวมกำหนดการฉบับเต็ม เกณฑ์การประกวด แบบฟอร์มใบสมัคร และไฟล์อัตลักษณ์สำหรับหน่วยงานและผู้เข้าร่วมงาน</p>
  </div>
</section>

<section class="section band-ivory">
  <div class="container" style="max-width:780px">
    <div class="dl">
      <h3><svg width="22" height="22" style="color:var(--gold)"><use href="#i-file"/></svg>รายการเอกสารทั้งหมด</h3>
      <ul>
        <?php foreach ($downloads as $dl): ?>
        <li>
          <?php if (!empty($dl['file_path'])): ?>
            <a href="<?= e(base_url($dl['file_path'])) ?>" download>
              <span class="ico"><?= e($dl['file_type']) ?></span>
              <span><b><?= e($dl['title']) ?></b><small><?= e($dl['note'] ?: 'คลิกเพื่อดาวน์โหลดไฟล์') ?></small></span>
            </a>
          <?php else: ?>
            <a href="#pending" onclick="return false" style="opacity:.7;cursor:default">
              <span class="ico"><?= e($dl['file_type']) ?></span>
              <span><b><?= e($dl['title']) ?></b><small><?= e($dl['note'] ?: 'รออัปโหลดไฟล์') ?></small></span>
            </a>
          <?php endif; ?>
        </li>
        <?php endforeach; ?>
      </ul>
    </div>
  </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
