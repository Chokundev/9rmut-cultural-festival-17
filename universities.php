<?php
require_once __DIR__ . '/includes/helpers.php';
$unis = db()->query('SELECT * FROM ' . tbl('universities') . ' ORDER BY sort_order ASC, id ASC')->fetchAll();
$activeNav = 'about';
$pageTitle = 'เครือข่าย ๙ มทร. — ๙ ราชมงคลร่วมใจสืบสานวัฒนธรรมไทย ครั้งที่ ๑๗';
require __DIR__ . '/includes/header.php';
?>

<section class="page-hero">
  <div class="container">
    <nav class="breadcrumb" aria-label="เส้นทาง"><a href="<?= e(base_url('index.php')) ?>">หน้าแรก</a><span>/</span><span>๙ มทร.</span></nav>
    <span class="eyebrow">เครือข่ายมหาวิทยาลัยเทคโนโลยีราชมงคล</span>
    <h1>มหาวิทยาลัยเทคโนโลยีราชมงคล ๙ แห่ง</h1>
    <p>พลังความร่วมมือด้านศิลปวัฒนธรรมและงานประกันคุณภาพกิจกรรมนักศึกษาของมหาวิทยาลัยเทคโนโลยีราชมงคลทั่วประเทศ</p>
  </div>
</section>

<section class="section band-ivory">
  <div class="container">
    <img class="logos-strip reveal" src="<?= e(base_url('assets/img/temp/rmut-9-logos.webp')) ?>" width="1292" height="193" alt="ตราของมหาวิทยาลัยเทคโนโลยีราชมงคลทั้ง ๙ แห่ง">
    <div class="unis">
      <?php foreach ($unis as $idx => $u):
        $cls = $u['is_host'] ? 'host' : ($u['is_next_host'] ? 'next' : '');
      ?>
      <div class="uni reveal <?= $cls ?>">
        <span class="n"><?= e(th_digits($idx + 1)) ?></span>
        <span>
          <b><?= e($u['short_name']) ?></b>
          <small><?= e($u['full_name']) ?> · <?= e($u['province']) ?></small>
        </span>
        <?php if ($u['is_host']): ?><span class="pill">เจ้าภาพครั้งที่ ๑๗</span><?php elseif ($u['is_next_host']): ?><span class="pill">เจ้าภาพครั้งถัดไป</span><?php endif; ?>
      </div>
      <?php endforeach; ?>
    </div>

    <div class="handover reveal">
      <img src="<?= e(base_url('assets/img/temp/scepter.webp')) ?>" alt="คฑาวัฒนธรรม" width="64" height="80">
      <p><b>พิธีส่งมอบคฑาวัฒนธรรม</b> — ในคืนพิธีเปิด ๒ เมษายน ๒๕๗๐ เวลา ๑๙.๐๐ น. ณ เวทีกลาง ลานคนเมือง มทร.พระนคร ในฐานะเจ้าภาพครั้งที่ ๑๗ จะส่งมอบคฑาวัฒนธรรมให้แก่ <b>มทร.ล้านนา</b> เจ้าภาพการจัดงานครั้งที่ ๑๘</p>
    </div>
  </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
