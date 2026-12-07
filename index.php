<?php
/**
 * หน้าแรก — เว็บไซต์ ๙ ราชมงคลร่วมใจสืบสานวัฒนธรรมไทย ครั้งที่ ๑๗
 */

require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/csrf.php';

$pdo = db();

// ดึงข้อมูลกำหนดการ ๖ วัน + กิจกรรม
$daysRows = $pdo->query('SELECT * FROM ' . tbl('schedule_days') . ' ORDER BY sort_order ASC, event_date ASC')->fetchAll();
$itemsRows = $pdo->query('SELECT * FROM ' . tbl('schedule_items') . ' ORDER BY start_time ASC, sort_order ASC')->fetchAll();
$itemsByDay = [];
foreach ($itemsRows as $it) {
    $itemsByDay[(int)$it['day_id']][] = [
        substr($it['start_time'], 0, 5),
        substr($it['end_time'], 0, 5),
        $it['title'],
        $it['venue'],
        (int)$it['is_key'],
    ];
}
$daysPayload = [];
foreach ($daysRows as $d) {
    $daysPayload[] = [
        'date'  => $d['event_date'],
        'd'     => $d['day_num_th'],
        'm'     => $d['month_th'],
        'w'     => $d['weekday_th'],
        'hl'    => (bool)$d['is_highlight'],
        'items' => $itemsByDay[(int)$d['id']] ?? [],
    ];
}

// ดึงข้อมูล ๙ มทร.
$unis = $pdo->query('SELECT * FROM ' . tbl('universities') . ' ORDER BY sort_order ASC, id ASC')->fetchAll();

// ดึงข่าวล่าสุด ๓ ชิ้น และเอกสารดาวน์โหลด ๔ ชิ้น
$newsList = $pdo->query(
    'SELECT * FROM ' . tbl('news') . ' WHERE is_published = 1 ORDER BY published_at DESC, id DESC LIMIT 3'
)->fetchAll();
$downloads = $pdo->query(
    'SELECT * FROM ' . tbl('downloads') . ' WHERE is_published = 1 ORDER BY sort_order ASC, id ASC LIMIT 4'
)->fetchAll();

// ยอดผู้ร่วมลงนามถวายพระพร
$blessingTotal = (int)$pdo->query(
    'SELECT COUNT(*) FROM ' . tbl('royal_blessings') . ' WHERE is_visible = 1'
)->fetchColumn();

// ภาพ Carousel ตัวอย่างกิจกรรม (๖ ภาพ)
$gallerySlides = $pdo->query(
    'SELECT * FROM ' . tbl('gallery_slides') . ' WHERE is_published = 1 ORDER BY sort_order ASC, id ASC'
)->fetchAll();

// ไลฟ์สด
$liveEnabled = setting('live_enabled', '0') === '1';
$liveUrl     = setting('live_url', '');
$liveEmbed   = $liveEnabled ? live_embed_url($liveUrl) : null;

$siteJsonPayload = [
    'galleryUrl'       => setting('gallery_url', 'https://gallery.example.com/9rmut17'),
    'ceremony'         => setting('ceremony_at', '2027-04-02T18:30:00+07:00'),
    'blessingEndpoint' => base_url('api/blessing.php'),
    'csrfToken'        => csrf_token(),
    'days'             => $daysPayload,
];

$activeNav = 'home';
$pageTitle = '๙ ราชมงคลร่วมใจสืบสานวัฒนธรรมไทย ครั้งที่ ๑๗';
require __DIR__ . '/includes/header.php';
?>

<!-- ===================== HERO ===================== -->
<section class="hero">
  <div class="container hero-grid">
    <div class="hero-text">
      <span class="eyebrow">เฉลิมพระเกียรติ ๗๒ พรรษา</span>
      <h1>๙ ราชมงคลร่วมใจ<br><span class="gold">สืบสานวัฒนธรรมไทย</span><br>ครั้งที่ ๑๗</h1>
      <p class="hero-kicker">“<b>ราชมงคลรวมใจภักดิ์ รักษ์สานศิลป์แผ่นดินสยาม</b>” ร่วมเฉลิมพระเกียรติ สมเด็จพระกนิษฐาธิราชเจ้า กรมสมเด็จพระเทพรัตนราชสุดาฯ สยามบรมราชกุมารี ในโอกาสทรงเจริญพระชนมายุ ๖ รอบ</p>
      <div class="hero-meta">
        <div><svg><use href="#i-cal"/></svg><span>๓๑ มีนาคม – ๕ เมษายน ๒๕๗๐</span></div>
        <div><svg><use href="#i-pin"/></svg><span>มทร.พระนคร และลานคนเมือง ศาลาว่าการกรุงเทพมหานคร</span></div>
      </div>
      <div class="hero-actions">
        <a class="btn btn-primary js-gallery" href="<?= e(setting('gallery_url', '#')) ?>" target="_blank" rel="noopener"><svg><use href="#i-photo"/></svg>รับรูปภาพกิจกรรม</a>
        <a class="btn btn-tonal" href="<?= e(base_url('schedule.php')) ?>">ดูกำหนดการ<svg><use href="#i-arrow"/></svg></a>
      </div>
    </div>
    <div class="hero-art">
      <span class="halo" aria-hidden="true"></span>
      <img src="<?= e(base_url('assets/img/temp/logo-event.webp')) ?>" width="941" height="745" alt="โลโก้งาน ๙ ราชมงคลร่วมใจสืบสานวัฒนธรรมไทย ครั้งที่ ๑๗ — เลข ๙ ไทย เสาชิงช้า และพระปรางค์วัดอรุณ">
    </div>
  </div>

  <!-- Full-width real Rattanakosin architectural silhouette fill -->
  <div class="skyline" aria-hidden="true">
    <img src="<?= e(base_url('assets/img/brand/bangkok-hero-fill.png')) ?>" alt="" width="1920" height="665">
  </div>
</section>

<!-- ===================== COUNTDOWN / NOW-NEXT ===================== -->
<div class="status-band">
  <div class="container status" id="status">
    <div class="status-label" id="statusLabel">นับถอยหลังสู่พิธีเปิด<small>ศุกร์ ๒ เมษายน ๒๕๗๐ · ๑๘.๓๐ น. · ลานคนเมือง</small></div>
    <div class="countdown" id="countdown" aria-live="polite">
      <div class="cd"><b id="cdD">–</b><span>วัน</span></div>
      <div class="cd"><b id="cdH">–</b><span>ชั่วโมง</span></div>
      <div class="cd"><b id="cdM">–</b><span>นาที</span></div>
      <div class="cd"><b id="cdS">–</b><span>วินาที</span></div>
    </div>
    <div class="nownext" id="nownext">
      <div class="nn live"><span class="k">กำลังดำเนินการ</span><div class="t" id="nowT">—</div><div class="p" id="nowP"></div></div>
      <div class="nn"><span class="k">ถัดไป</span><div class="t" id="nextT">—</div><div class="p" id="nextP"></div></div>
    </div>
    <a class="btn btn-text btn-sm" href="#live">ถ่ายทอดสด<svg><use href="#i-arrow"/></svg></a>
  </div>
</div>

<!-- ===================== ROYAL TRIBUTE ===================== -->
<section class="section royal-tribute" id="royal-tribute" style="padding-bottom:clamp(92px,12vw,148px)">
  <span class="watermark-nine" aria-hidden="true">๙</span>
  <div class="container royal-grid" style="position:relative;z-index:2">
    <figure class="royal-figure reveal">
      <div class="royal-portrait" id="royalPortrait">
        <img id="royalPortraitImg" src="<?= e(base_url('assets/img/brand/royal-portrait.webp')) ?>" width="600" height="800" alt="พระฉายาลักษณ์ สมเด็จพระกนิษฐาธิราชเจ้า กรมสมเด็จพระเทพรัตนราชสุดาฯ สยามบรมราชกุมารี">
        <div class="royal-portrait-fallback">
          <svg aria-hidden="true"><use href="#i-crown"/></svg>
          <strong>พื้นที่จัดวางพระฉายาลักษณ์<br>สมเด็จพระกนิษฐาธิราชเจ้าฯ</strong>
          <span>อัตราส่วนแนวตั้ง ๓ : ๔ แบบไร้กรอบ<br>รอไฟล์พระฉายาลักษณ์ทางการจากผู้จัดงาน</span>
          <code>assets/img/brand/royal-portrait.webp</code>
        </div>
      </div>
    </figure>
    <div class="royal-copy reveal">
      <span class="eyebrow">เนื่องในโอกาสทรงเจริญพระชนมายุ ๖ รอบ · ๗๒ พรรษา</span>
      <h2>ขอพระองค์ทรงพระเจริญ</h2>
      <p class="royal-name">สมเด็จพระกนิษฐาธิราชเจ้า กรมสมเด็จพระเทพรัตนราชสุดาฯ สยามบรมราชกุมารี</p>
      <p class="royal-desc">น้อมรำลึกในพระมหากรุณาธิคุณอันหาที่สุดมิได้ ที่ทรงเป็นแบบอย่างแห่งการอนุรักษ์ สืบสาน และทำนุบำรุงศิลปวัฒนธรรมไทยให้เจริญรุ่งเรืองสืบไป</p>
      <p class="royal-signoff">ด้วยเกล้าด้วยกระหม่อม<br>ข้าพระพุทธเจ้า คณะผู้บริหาร คณาจารย์ บุคลากร และนักศึกษา มหาวิทยาลัยเทคโนโลยีราชมงคลทั้ง ๙ แห่ง</p>
      <div class="royal-actions">
        <button type="button" class="btn btn-primary" id="openBlessing"><svg><use href="#i-pen"/></svg>ร่วมลงนามถวายพระพร</button>
        <span class="blessing-count">ผู้ร่วมลงนามถวายพระพรแล้ว <b id="blessingTotal"><?= e(th_digits($blessingTotal)) ?></b> ราย</span>
      </div>
    </div>
  </div>
</section>

<!-- Silhouette Panorama Bridge: เชื่อมรอยต่อระหว่างส่วนเฉลิมพระเกียรติกับแถบภาพกิจกรรมแบบเต็มความกว้างจอ -->
<div class="panorama-bridge" aria-hidden="true">
  <img src="<?= e(base_url('assets/img/brand/bangkok-silhouette-wide.png')) ?>" alt="" width="1920" height="665">
</div>

<!-- ===================== GALLERY CAROUSEL (ไหลต่อเนื่อง ๖ ภาพ) ===================== -->
<section class="section band-purple gallery-band" id="gallery">
  <svg class="corner-motif tr" viewBox="0 0 100 100" aria-hidden="true"><polygon points="0,0 100,0 100,100" fill="#B8862B" opacity=".22"/><polygon points="50,0 100,0 100,50" fill="#F3E3B8" opacity=".32"/></svg>
  <div class="container gallery-head reveal">
    <div class="gallery-head-copy">
      <span class="eyebrow eyebrow-dark">ประมวลภาพบรรยากาศและรับรูปกิจกรรม</span>
      <h2>รับรูปภาพของคุณจากงาน</h2>
      <p>ภาพทุกกิจกรรมตลอด ๖ วัน ทั้งพิธีเปิด การแสดง ๙ ราชมงคล และการประกวดขับร้องเพลงลูกทุ่ง จะทยอยอัปโหลดขึ้นระบบแกลเลอรี</p>
    </div>
    <div class="gallery-controls">
      <button type="button" class="carousel-btn" id="carouselPrev" aria-label="เลื่อนภาพก่อนหน้า"><svg viewBox="0 0 24 24"><path d="M15 6l-6 6 6 6" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg></button>
      <button type="button" class="carousel-btn" id="carouselNext" aria-label="เลื่อนภาพถัดไป"><svg viewBox="0 0 24 24"><path d="M9 6l6 6-6 6" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg></button>
    </div>
  </div>

  <div class="carousel-viewport" id="galleryCarousel">
    <div class="carousel-track" id="carouselTrack">
      <?php
      $loopSlides = array_merge($gallerySlides, $gallerySlides);
      $totalSlides = count($gallerySlides);
      foreach ($loopSlides as $idx => $sl):
        $num = ($idx % max(1, $totalSlides)) + 1;
        $isDup = $idx >= $totalSlides;
      ?>
      <a class="slide-card js-gallery" href="<?= e(setting('gallery_url', '#')) ?>" target="_blank" rel="noopener"<?= $isDup ? ' aria-hidden="true" tabindex="-1"' : '' ?>>
        <img src="<?= e(base_url($sl['image_path'])) ?>" alt="<?= $isDup ? '' : e($sl['title']) ?>" loading="lazy">
        <span class="slide-num"><?= e(th_digits(str_pad((string)$num, 2, '0', STR_PAD_LEFT))) ?></span>
        <span class="slide-cap"><b><?= e($sl['title']) ?></b><span><?= e($sl['caption']) ?></span></span>
      </a>
      <?php endforeach; ?>
    </div>
  </div>

  <div class="container gallery-footer-cta reveal">
    <div class="gallery-steps-inline">
      <span><b>๐๑</b>กดเข้าสู่แกลเลอรี</span>
      <span><b>๐๒</b>เลือกกิจกรรมหรือค้นหาภาพ</span>
      <span><b>๐๓</b>ดาวน์โหลดความละเอียดสูงทันที</span>
    </div>
    <a class="btn btn-gold js-gallery" href="<?= e(setting('gallery_url', '#')) ?>" target="_blank" rel="noopener"><svg><use href="#i-photo"/></svg>เข้าสู่แกลเลอรีรูปภาพทั้งหมด<svg><use href="#i-arrow"/></svg></a>
  </div>
</section>

<!-- ===================== CONCEPT ===================== -->
<section class="section band-ivory" id="about">
  <div class="container">
    <div class="section-head wide reveal">
      <span class="eyebrow center">แนวคิดการจัดงาน</span>
      <h2>ราชมงคลรวมใจภักดิ์ รักษ์สานศิลป์แผ่นดินสยาม</h2>
      <svg class="underline" aria-hidden="true"><use href="#underline"/></svg>
      <p>มหาวิทยาลัยเทคโนโลยีราชมงคลทั้ง ๙ แห่ง ร่วมจัดกิจกรรมเฉลิมพระเกียรติด้านศิลปวัฒนธรรม และร่วมสืบสานความเป็นไทยให้เจริญรุ่งเรือง</p>
    </div>

    <div class="pillars">
      <article class="pillar reveal"><span class="num">๑</span><h3>ราชมงคลรวมใจภักดิ์</h3><p>การรวมใจเป็นหนึ่งเดียว เพื่อแสดงความจงรักภักดีต่อสถาบันพระมหากษัตริย์ และร่วมเฉลิมพระเกียรติในโอกาสทรงเจริญพระชนมายุ ๗๒ พรรษา</p></article>
      <article class="pillar reveal"><span class="num">๒</span><h3>รักษ์สานศิลป์</h3><p>การอนุรักษ์ สืบสาน และต่อยอดงานศิลป วัฒนธรรม คีตศิลป์ และทัศนศิลป์ ไม่ให้สูญหายไปตามกาลเวลา</p></article>
      <article class="pillar reveal"><span class="num">๓</span><h3>แผ่นดินสยาม</h3><p>ผืนแผ่นดินไทยที่มีประวัติศาสตร์ และรากเหง้าทางวัฒนธรรมอันยาวนาน</p></article>
    </div>

    <div class="symbols">
      <a class="symbol reveal" href="<?= e(base_url('about.php')) ?>#logo"><span class="thumb"><img src="<?= e(base_url('assets/img/temp/logo-event.webp')) ?>" alt=""></span><span><h4>โลโก้การจัดงาน</h4><p>เลข ๙ ไทย พระปรางค์วัดอรุณ เสาชิงช้า และสายน้ำเจ้าพระยาสีทอง</p></span></a>
      <a class="symbol reveal" href="<?= e(base_url('about.php')) ?>#emblem"><span class="thumb"><img src="<?= e(base_url('assets/img/temp/emblem.webp')) ?>" alt=""></span><span><h4>ตราสัญลักษณ์</h4><p>ต้นไม้หยั่งรากผสานเลข ๙ สื่อถึงวัฒนธรรมไทยที่งอกงามผ่านกาลเวลา</p></span></a>
      <a class="symbol reveal" href="<?= e(base_url('about.php')) ?>#scepter"><span class="thumb"><img src="<?= e(base_url('assets/img/temp/scepter.webp')) ?>" alt=""></span><span><h4>คฑาวัฒนธรรม</h4><p>สัญลักษณ์อันทรงเกียรติแห่งความร่วมมือของ ๙ มทร.</p></span></a>
    </div>
    <p class="more reveal"><a class="btn btn-tonal" href="<?= e(base_url('about.php')) ?>">อ่านความหมายทั้งหมด<svg><use href="#i-arrow"/></svg></a></p>
  </div>
</section>

<div class="river-bridge" aria-hidden="true"><svg class="river"><use href="#river"/></svg></div>

<!-- ===================== LIVE ===================== -->
<section class="section band-cream" id="live">
  <div class="container live-grid">
    <div class="reveal">
      <?php if ($liveEmbed): ?>
        <div class="live-embed">
          <iframe src="<?= e($liveEmbed) ?>" title="ถ่ายทอดสดกิจกรรม" allow="autoplay; encrypted-media; picture-in-picture" allowfullscreen></iframe>
        </div>
      <?php else: ?>
        <div class="live-screen">
          <div><span class="play"><svg><use href="#i-play"/></svg></span><p>ถ่ายทอดสดจะเริ่มในวันงาน<br>ผ่าน YouTube และ Facebook</p></div>
        </div>
      <?php endif; ?>
    </div>
    <div class="live-info reveal">
      <span class="badge <?= $liveEmbed ? '' : 'off' ?>"><?= $liveEmbed ? 'กำลังถ่ายทอดสด' : 'ยังไม่เริ่มถ่ายทอดสด' ?></span>
      <h3>รับชมการถ่ายทอดสด</h3>
      <ul>
        <li><b>๒ เม.ย.</b><span>พิธีถวายพระพรชัยมงคล พิธีเปิด และการแสดง ๙ ราชมงคล</span></li>
        <li><b>๓ เม.ย.</b><span>ประกวดขับร้องเพลงลูกทุ่ง ประเภทบุคคล</span></li>
        <li><b>๔ เม.ย.</b><span>ประกวดขับร้องเพลงลูกทุ่ง ประเภททีม</span></li>
      </ul>
    </div>
  </div>
</section>

<!-- ===================== SCHEDULE ===================== -->
<section class="section band-ivory" id="schedule">
  <div class="container">
    <div class="section-head reveal">
      <span class="eyebrow center">กำหนดการ</span>
      <h2>๖ วันแห่งการสืบสานวัฒนธรรม</h2>
      <svg class="underline" aria-hidden="true"><use href="#underline"/></svg>
    </div>
    <div class="days reveal" role="tablist" aria-label="เลือกวัน" id="days"></div>
    <div class="panel reveal" role="tabpanel" id="panel" aria-live="polite"></div>
    <p class="more reveal"><a class="btn btn-tonal" href="<?= e(base_url('schedule.php')) ?>">กำหนดการฉบับเต็ม<svg><use href="#i-arrow"/></svg></a></p>
  </div>
</section>

<!-- ===================== CONTEST ===================== -->
<section class="section band-cream" id="contest">
  <div class="container">
    <div class="section-head reveal">
      <span class="eyebrow center">การประกวด</span>
      <h2>ประกวดขับร้องเพลงลูกทุ่ง</h2>
      <svg class="underline" aria-hidden="true"><use href="#underline"/></svg>
      <p>ตัวแทนนักศึกษาจาก ๙ มหาวิทยาลัยเทคโนโลยีราชมงคล ชิงถ้วยพระราชทาน ณ เวทีกลาง ลานคนเมือง</p>
    </div>
    <div class="contest-grid">
      <article class="contest reveal">
        <span class="when"><svg width="18" height="18"><use href="#i-cal"/></svg>เสาร์ ๓ เม.ย. ๒๕๗๐ · ๑๘.๐๐ น.</span>
        <h3>ประเภทบุคคล (ชาย – หญิง)</h3>
        <p>ตัวแทนนักร้องเดี่ยวชายและหญิงจาก ๙ มทร. ประกาศผลภายในคืนเดียวกัน</p>
      </article>
      <article class="contest reveal">
        <span class="when"><svg width="18" height="18"><use href="#i-cal"/></svg>อาทิตย์ ๔ เม.ย. ๒๕๗๐ · ๑๘.๐๐ น.</span>
        <h3>ประเภททีม พร้อมหางเครื่อง</h3>
        <p>การแสดงเต็มรูปแบบของนักร้องและแดนซ์เซอร์ ประกาศผลและมอบถ้วยพระราชทานในคืนเดียวกัน</p>
      </article>
    </div>
    <p class="more reveal"><a class="btn btn-tonal" href="<?= e(base_url('contest.php')) ?>">เกณฑ์และผลการประกวด<svg><use href="#i-arrow"/></svg></a></p>
  </div>
</section>

<!-- Full-bleed Awards Band -->
<section class="band-purple awards-band">
  <div class="container">
    <div class="awards-head reveal">
      <span class="eyebrow eyebrow-dark center">ถ้วยพระราชทาน</span>
      <h3>รางวัลการประกวดประเภททีม</h3>
      <p>ถ้วยพระราชทาน สมเด็จพระกนิษฐาธิราชเจ้า กรมสมเด็จพระเทพรัตนราชสุดาฯ สยามบรมราชกุมารี พร้อมถ้วยรางวัลรองชนะเลิศอันดับ ๑ และ ๒</p>
    </div>
    <div class="award-list">
      <div class="award reveal"><svg><use href="#i-trophy"/></svg><h4>ชนะเลิศการแข่งขัน</h4><p>ขับร้องเพลงลูกทุ่งพร้อมหางเครื่อง</p></div>
      <div class="award reveal"><svg><use href="#i-mic"/></svg><h4>นักร้องยอดเยี่ยม</h4><p>ชนะเลิศ รองชนะเลิศอันดับ ๑ และ ๒</p></div>
      <div class="award reveal"><svg><use href="#i-flower"/></svg><h4>ทีมแดนซ์เซอร์ยอดเยี่ยม</h4><p>ชนะเลิศ รองชนะเลิศอันดับ ๑ และ ๒</p></div>
    </div>
  </div>
</section>

<!-- ===================== 9 RMUT ===================== -->
<section class="section band-ivory" id="rmut">
  <div class="container">
    <div class="section-head reveal">
      <span class="eyebrow center">เครือข่าย ๙ มทร.</span>
      <h2>มหาวิทยาลัยเทคโนโลยีราชมงคล ๙ แห่ง</h2>
      <svg class="underline" aria-hidden="true"><use href="#underline"/></svg>
    </div>
    <img class="logos-strip reveal" src="<?= e(base_url('assets/img/temp/rmut-9-logos.webp')) ?>" width="1292" height="193" alt="ตราของมหาวิทยาลัยเทคโนโลยีราชมงคลทั้ง ๙ แห่ง">
    <div class="unis">
      <?php foreach ($unis as $idx => $u):
        $cls = $u['is_host'] ? 'host' : ($u['is_next_host'] ? 'next' : '');
      ?>
      <div class="uni reveal <?= $cls ?>">
        <span class="n"><?= e(th_digits($idx + 1)) ?></span>
        <span><b><?= e($u['short_name']) ?></b><small><?= e($u['province']) ?></small></span>
        <?php if ($u['is_host']): ?><span class="pill">เจ้าภาพ</span><?php elseif ($u['is_next_host']): ?><span class="pill">เจ้าภาพครั้งถัดไป</span><?php endif; ?>
      </div>
      <?php endforeach; ?>
    </div>
    <div class="handover reveal">
      <img src="<?= e(base_url('assets/img/temp/scepter.webp')) ?>" alt="คฑาวัฒนธรรม" width="64" height="80">
      <p><b>พิธีส่งมอบคฑาวัฒนธรรม</b> — ในคืนพิธีเปิด ๒ เมษายน ๒๕๗๐ มทร.พระนคร ในฐานะเจ้าภาพครั้งที่ ๑๗ จะส่งมอบคฑาวัฒนธรรมให้ <b>มทร.ล้านนา</b> เจ้าภาพครั้งต่อไป</p>
    </div>
    <p class="more reveal"><a class="btn btn-tonal" href="<?= e(base_url('universities.php')) ?>">ดูรายละเอียด ๙ มทร.<svg><use href="#i-arrow"/></svg></a></p>
  </div>
</section>

<div class="river-bridge" aria-hidden="true"><svg class="river"><use href="#river"/></svg></div>

<!-- ===================== VENUE ===================== -->
<section class="section band-cream" id="venue">
  <div class="container">
    <div class="section-head reveal">
      <span class="eyebrow center">สถานที่จัดงาน</span>
      <h2>การเดินทาง</h2>
      <svg class="underline" aria-hidden="true"><use href="#underline"/></svg>
    </div>
    <div class="venues">
      <article class="vcard reveal">
        <div class="map"><iframe loading="lazy" title="แผนที่ ลานคนเมือง ศาลาว่าการกรุงเทพมหานคร" referrerpolicy="no-referrer-when-downgrade" src="https://maps.google.com/maps?q=%E0%B8%A5%E0%B8%B2%E0%B8%99%E0%B8%84%E0%B8%99%E0%B9%80%E0%B8%A1%E0%B8%B7%E0%B8%AD%E0%B8%87&z=16&output=embed"></iframe></div>
        <div class="vbody">
          <h3>ลานคนเมือง ศาลาว่าการกรุงเทพมหานคร</h3>
          <p>เวทีกลาง — พิธีเปิด การแสดงศิลปวัฒนธรรม และการประกวดขับร้องเพลงลูกทุ่ง (ใกล้เสาชิงช้า เขตพระนคร)</p>
          <div class="chips"><span class="chip">๑–๔ เม.ย.</span><span class="chip">เขตพระนคร</span></div>
          <a class="btn btn-primary btn-sm" href="https://www.google.com/maps/dir/?api=1&destination=%E0%B8%A5%E0%B8%B2%E0%B8%99%E0%B8%84%E0%B8%99%E0%B9%80%E0%B8%A1%E0%B8%B7%E0%B8%AD%E0%B8%87" target="_blank" rel="noopener"><svg><use href="#i-nav"/></svg>นำทาง</a>
        </div>
      </article>
      <article class="vcard reveal">
        <div class="map"><iframe loading="lazy" title="แผนที่ มหาวิทยาลัยเทคโนโลยีราชมงคลพระนคร" referrerpolicy="no-referrer-when-downgrade" src="https://maps.google.com/maps?q=%E0%B8%A1%E0%B8%AB%E0%B8%B2%E0%B8%A7%E0%B8%B4%E0%B8%97%E0%B8%A2%E0%B8%B2%E0%B8%A5%E0%B8%B1%E0%B8%A2%E0%B9%80%E0%B8%97%E0%B8%84%E0%B9%82%E0%B8%99%E0%B9%82%E0%B8%A5%E0%B8%A2%E0%B8%B5%E0%B8%A3%E0%B8%B2%E0%B8%8A%E0%B8%A1%E0%B8%87%E0%B8%84%E0%B8%A5%E0%B8%9E%E0%B8%A3%E0%B8%B0%E0%B8%99%E0%B8%84%E0%B8%A3&z=15&output=embed"></iframe></div>
        <div class="vbody">
          <h3>มหาวิทยาลัยเทคโนโลยีราชมงคลพระนคร</h3>
          <p>ศูนย์เทเวศร์ และศูนย์โชติเวช — ลงทะเบียน สัมมนาเครือข่ายประกันคุณภาพฯ และฐานเรียนรู้ภูมิปัญญาไทย</p>
          <div class="chips"><span class="chip">๓๑ มี.ค. – ๓ เม.ย.</span><span class="chip">เขตดุสิต</span></div>
          <a class="btn btn-primary btn-sm" href="https://www.google.com/maps/dir/?api=1&destination=%E0%B8%A1%E0%B8%AB%E0%B8%B2%E0%B8%A7%E0%B8%B4%E0%B8%97%E0%B8%A2%E0%B8%B2%E0%B8%A5%E0%B8%B1%E0%B8%A2%E0%B9%80%E0%B8%97%E0%B8%84%E0%B9%82%E0%B8%99%E0%B9%82%E0%B8%A5%E0%B8%A2%E0%B8%B5%E0%B8%A3%E0%B8%B2%E0%B8%8A%E0%B8%A1%E0%B8%87%E0%B8%84%E0%B8%A5%E0%B8%9E%E0%B8%A3%E0%B8%B0%E0%B8%99%E0%B8%84%E0%B8%A3" target="_blank" rel="noopener"><svg><use href="#i-nav"/></svg>นำทาง</a>
        </div>
      </article>
    </div>
  </div>
</section>

<!-- ===================== NEWS & DOWNLOADS ===================== -->
<section class="section band-ivory" id="news">
  <div class="container">
    <div class="section-head reveal">
      <span class="eyebrow center">ข่าวสาร</span>
      <h2>ข่าวประกาศและเอกสาร</h2>
      <svg class="underline" aria-hidden="true"><use href="#underline"/></svg>
    </div>
    <div class="news-grid">
      <div class="news-list">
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
      <aside class="dl reveal">
        <h3><svg width="22" height="22" style="color:var(--gold)"><use href="#i-file"/></svg>เอกสารดาวน์โหลด</h3>
        <ul>
          <?php foreach ($downloads as $dl):
            $href = !empty($dl['file_path']) ? base_url($dl['file_path']) : base_url('downloads.php');
          ?>
          <li>
            <a href="<?= e($href) ?>"<?= !empty($dl['file_path']) ? ' download' : '' ?>>
              <span class="ico"><?= e($dl['file_type']) ?></span>
              <span><b><?= e($dl['title']) ?></b><small><?= e($dl['note'] ?: 'คลิกเพื่อดาวน์โหลด') ?></small></span>
            </a>
          </li>
          <?php endforeach; ?>
        </ul>
      </aside>
    </div>
    <p class="more reveal"><a class="btn btn-tonal" href="<?= e(base_url('news.php')) ?>">ข่าวทั้งหมด<svg><use href="#i-arrow"/></svg></a></p>
  </div>
</section>

<!-- ===================== BLESSING MODAL ===================== -->
<dialog class="blessing-dialog" id="blessingModal" aria-labelledby="blessingModalTitle">
  <div class="modal-inner">
    <div class="modal-head">
      <div>
        <span class="eyebrow">เฉลิมพระเกียรติ ๗๒ พรรษา</span>
        <h3 id="blessingModalTitle">ร่วมลงนามถวายพระพร</h3>
      </div>
      <button type="button" class="modal-close" id="closeBlessing" aria-label="ปิดหน้าต่าง"><svg width="20" height="20"><use href="#i-close"/></svg></button>
    </div>
    <p class="modal-sub">สมเด็จพระกนิษฐาธิราชเจ้า กรมสมเด็จพระเทพรัตนราชสุดาฯ สยามบรมราชกุมารี</p>

    <form class="blessing-form" id="blessingForm" novalidate>
      <div>
        <span class="field-label">เลือกข้อความถวายพระพรชัยมงคล</span>
        <div class="msg-options">
          <label class="msg-opt">
            <input type="radio" name="blessingMsg" value="ขอพระองค์ทรงพระเจริญ มีพระชนมายุยิ่งยืนนาน ทรงพระเกษมสำราญตลอดกาลนาน" checked>
            <span>ขอพระองค์ทรงพระเจริญ มีพระชนมายุยิ่งยืนนาน ทรงพระเกษมสำราญตลอดกาลนาน</span>
          </label>
          <label class="msg-opt">
            <input type="radio" name="blessingMsg" value="ขอถวายพระพรชัยมงคล ขอพระองค์ทรงมีพระพลานามัยสมบูรณ์แข็งแรง ปราศจากโรคาพยาธิทั้งปวง">
            <span>ขอถวายพระพรชัยมงคล ขอพระองค์ทรงมีพระพลานามัยสมบูรณ์แข็งแรง ปราศจากโรคาพยาธิทั้งปวง</span>
          </label>
          <label class="msg-opt">
            <input type="radio" name="blessingMsg" value="ขอพระองค์ทรงพระเจริญ เป็นมิ่งขวัญและร่มโพธิ์ร่มไทรของปวงชนชาวไทยสืบไป">
            <span>ขอพระองค์ทรงพระเจริญ เป็นมิ่งขวัญและร่มโพธิ์ร่มไทรของปวงชนชาวไทยสืบไป</span>
          </label>
        </div>
      </div>

      <div>
        <label class="field-label" for="signerName">ชื่อ – นามสกุล <span aria-hidden="true">*</span></label>
        <input class="input-text" type="text" id="signerName" name="signerName" placeholder="เช่น นายสมชาย ใจดี" required autocomplete="name">
      </div>

      <div>
        <label class="field-label" for="signerAff">สังกัด</label>
        <select class="input-select" id="signerAff" name="signerAff">
          <?php foreach ($unis as $u): ?>
            <option value="<?= e($u['short_name']) ?>"><?= e($u['full_name']) ?></option>
          <?php endforeach; ?>
          <option value="บุคคลทั่วไป">บุคคลทั่วไป</option>
        </select>
      </div>

      <div class="form-error" id="blessingError" role="alert"></div>

      <button type="submit" class="btn btn-primary">ส่งคำถวายพระพรชัยมงคล</button>
    </form>

    <div class="blessing-done" id="blessingDone" hidden>
      <div class="done-badge"><svg width="28" height="28"><use href="#i-check"/></svg></div>
      <h4>บันทึกคำถวายพระพรเรียบร้อยแล้ว</h4>
      <blockquote id="doneQuote"></blockquote>
      <p id="doneSigner"></p>
      <button type="button" class="btn btn-tonal" id="doneBlessingBtn">ปิดหน้าต่าง</button>
    </div>
  </div>
</dialog>

<?php require __DIR__ . '/includes/footer.php'; ?>
