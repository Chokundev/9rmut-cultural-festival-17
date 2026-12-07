<?php
require_once __DIR__ . '/includes/helpers.php';
$pdo = db();
$categories = $pdo->query('SELECT * FROM ' . tbl('contest_categories') . ' ORDER BY sort_order ASC')->fetchAll();
$awards = $pdo->query(
    'SELECT a.*, c.title AS cat_title, r.performer_name, r.song_title, r.is_published AS result_published, u.short_name AS uni_name
     FROM ' . tbl('awards') . ' a
     JOIN ' . tbl('contest_categories') . ' c ON c.id = a.category_id
     LEFT JOIN ' . tbl('results') . ' r ON r.award_id = a.id
     LEFT JOIN ' . tbl('universities') . ' u ON u.id = r.university_id
     ORDER BY c.sort_order ASC, a.award_group ASC, a.rank_order ASC'
)->fetchAll();

$groupedAwards = [];
foreach ($awards as $aw) {
    $groupedAwards[$aw['award_group']][] = $aw;
}

$activeNav = 'contest';
$pageTitle = 'การประกวดและรางวัล — ๙ ราชมงคลร่วมใจสืบสานวัฒนธรรมไทย ครั้งที่ ๑๗';
require __DIR__ . '/includes/header.php';
?>

<section class="page-hero">
  <div class="container">
    <nav class="breadcrumb" aria-label="เส้นทาง"><a href="<?= e(base_url('index.php')) ?>">หน้าแรก</a><span>/</span><span>การประกวด</span></nav>
    <span class="eyebrow">เวทีกลาง ลานคนเมือง</span>
    <h1>การประกวดขับร้องเพลงลูกทุ่ง</h1>
    <p>ตัวแทนนักศึกษาจาก ๙ มหาวิทยาลัยเทคโนโลยีราชมงคล ร่วมชิงถ้วยพระราชทาน สมเด็จพระกนิษฐาธิราชเจ้า กรมสมเด็จพระเทพรัตนราชสุดาฯ สยามบรมราชกุมารี</p>
  </div>
</section>

<section class="section band-ivory">
  <div class="container">
    <div class="contest-grid">
      <?php foreach ($categories as $cat): ?>
      <article class="contest reveal">
        <span class="when"><svg width="18" height="18"><use href="#i-cal"/></svg><?= e($cat['schedule_label']) ?></span>
        <h3><?= e($cat['title']) ?></h3>
        <p><?= e($cat['description']) ?></p>
      </article>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<section class="section band-cream">
  <div class="container" style="max-width:940px">
    <div class="section-head reveal">
      <span class="eyebrow center">ทำเนียบรางวัล</span>
      <h2>รางวัลและผลการประกวด</h2>
      <svg class="underline" aria-hidden="true"><use href="#underline"/></svg>
      <p>ผลการประกวดจะอัปเดตและเผยแพร่ทันทีหลังประกาศผลบนเวทีกลาง ลานคนเมือง</p>
    </div>

    <?php foreach ($groupedAwards as $groupName => $rows): ?>
    <div style="margin-top:36px" class="reveal">
      <h3 style="font-size:1.3rem;padding-bottom:12px;border-bottom:1px solid var(--hairline)"><?= e($groupName) ?></h3>
      <?php foreach ($rows as $row): ?>
      <div class="result-row">
        <div>
          <strong><?= e($row['rank_label']) ?></strong>
          <?php if ($row['is_royal_trophy']): ?><span class="chip" style="margin-left:8px">ถ้วยพระราชทาน</span><?php endif; ?>
        </div>
        <div style="color:var(--muted);font-size:.94rem"><?= e($row['trophy_note']) ?></div>
        <div style="text-align:right;font-weight:600;color:var(--purple-ink)">
          <?php if (!empty($row['result_published']) && !empty($row['uni_name'])): ?>
            <?= e($row['uni_name']) ?>
            <?php if (!empty($row['performer_name'])): ?>
              <span style="display:block;font-weight:400;font-size:.86rem;color:var(--muted)"><?= e($row['performer_name']) ?></span>
            <?php endif; ?>
          <?php else: ?>
            <span style="font-weight:400;color:var(--muted)">รอประกาศผล</span>
          <?php endif; ?>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
    <?php endforeach; ?>
  </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
