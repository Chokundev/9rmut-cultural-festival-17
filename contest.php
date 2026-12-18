<?php
require_once __DIR__ . '/includes/helpers.php';
$pdo = db();
$categories = $pdo->query('SELECT * FROM ' . tbl('contest_categories') . ' ORDER BY sort_order ASC')->fetchAll();
$awards = $pdo->query(
    'SELECT a.*, c.title AS cat_title, r.performer_name, r.song_title, r.photo_path, r.is_published AS result_published, u.short_name AS uni_name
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
  <div class="container">
    <div class="section-head reveal">
      <span class="eyebrow center">ทำเนียบรางวัล</span>
      <h2>รางวัลและผลการประกวด</h2>
      <svg class="underline" aria-hidden="true"><use href="#underline"/></svg>
      <p>ผลการประกวดและภาพบรรยากาศพิธีมอบรางวัลจะอัปเดตทันทีหลังประกาศผลบนเวทีกลาง ลานคนเมือง</p>
    </div>

    <?php foreach ($groupedAwards as $groupName => $rows):
      $catTitle = $rows[0]['cat_title'] ?? '';
      $isSingle = count($rows) === 1;
    ?>
    <div class="award-group-block reveal">
      <div class="award-group-head">
        <h3><?= e($groupName) ?></h3>
        <span class="award-group-cat"><?= e($catTitle) ?></span>
      </div>

      <div class="award-showcase <?= $isSingle ? 'is-single' : '' ?>">
        <?php foreach ($rows as $row):
          $isPub = !empty($row['result_published']) && !empty($row['uni_name']);
          $hasPhoto = $isPub && !empty($row['photo_path']);
          $isRoyal = !empty($row['is_royal_trophy']);
          $captionTitle = $groupName . ' · ' . $row['rank_label'];
          $captionSub = $isPub
            ? ($row['uni_name'] . (!empty($row['performer_name']) ? ' — ' . $row['performer_name'] : ''))
            : '';
        ?>
        <article class="award-card <?= $isRoyal ? 'is-royal' : '' ?>">
          <div class="award-photo">
            <span class="award-rank-pill"><?= e($row['rank_label']) ?></span>
            <?php if ($hasPhoto): ?>
              <button
                type="button"
                class="award-photo-btn js-award-zoom"
                data-src="<?= e(base_url($row['photo_path'])) ?>"
                data-title="<?= e($captionTitle) ?>"
                data-sub="<?= e($captionSub) ?>"
                aria-label="ขยายดูภาพพิธีรับรางวัล <?= e($captionTitle) ?>"
              >
                <img src="<?= e(base_url($row['photo_path'])) ?>" alt="ภาพพิธีรับรางวัล <?= e($captionTitle . ' ' . $captionSub) ?>" loading="lazy">
                <span class="award-photo-zoom">ดูภาพขนาดเต็ม</span>
              </button>
            <?php else: ?>
              <div class="award-photo--empty">
                <svg aria-hidden="true"><use href="<?= $isRoyal ? '#i-crown' : '#i-trophy' ?>"/></svg>
                <span><?= $isPub ? 'รออัปโหลดภาพพิธีรับรางวัล' : 'ภาพพิธีมอบรางวัลจะเผยแพร่หลังประกาศผล' ?></span>
              </div>
            <?php endif; ?>
          </div>

          <div class="award-body">
            <div class="award-trophy-line">
              <?php if ($isRoyal): ?><span class="award-royal-tag">ถ้วยพระราชทาน</span><?php endif; ?>
              <span><?= e($row['trophy_note']) ?></span>
            </div>

            <?php if ($isPub): ?>
              <div class="award-winner">
                <strong><?= e($row['uni_name']) ?></strong>
                <?php if (!empty($row['performer_name'])): ?>
                  <small><?= e($row['performer_name']) ?></small>
                <?php endif; ?>
              </div>
            <?php else: ?>
              <div class="award-pending">รอประกาศผลอย่างเป็นทางการ</div>
            <?php endif; ?>
          </div>
        </article>
        <?php endforeach; ?>
      </div>
    </div>
    <?php endforeach; ?>
  </div>
</section>

<dialog class="award-lightbox" id="awardLightbox" aria-labelledby="lightboxTitle">
  <div class="lightbox-media">
    <button type="button" class="lightbox-close" id="lightboxClose" aria-label="ปิดภาพ"><svg width="20" height="20"><use href="#i-close"/></svg></button>
    <img id="lightboxImg" src="" alt="">
  </div>
  <div class="lightbox-cap">
    <strong id="lightboxTitle"></strong>
    <span id="lightboxSub"></span>
  </div>
</dialog>

<script>
(() => {
  const dlg = document.getElementById("awardLightbox");
  const img = document.getElementById("lightboxImg");
  const title = document.getElementById("lightboxTitle");
  const sub = document.getElementById("lightboxSub");
  const closeBtn = document.getElementById("lightboxClose");
  if (!dlg || !img) return;

  document.querySelectorAll(".js-award-zoom").forEach(btn => {
    btn.addEventListener("click", () => {
      img.src = btn.dataset.src || "";
      img.alt = btn.dataset.title || "";
      title.textContent = btn.dataset.title || "";
      sub.textContent = btn.dataset.sub || "";
      if (typeof dlg.showModal === "function") dlg.showModal();
      else dlg.setAttribute("open", "");
    });
  });

  const close = () => {
    if (typeof dlg.close === "function") { if (dlg.open) dlg.close(); }
    else dlg.removeAttribute("open");
  };
  if (closeBtn) closeBtn.addEventListener("click", close);
  dlg.addEventListener("click", e => { if (e.target === dlg) close(); });
})();
</script>

<?php require __DIR__ . '/includes/footer.php'; ?>
