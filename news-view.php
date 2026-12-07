<?php
require_once __DIR__ . '/includes/helpers.php';
$slug = trim((string)($_GET['slug'] ?? ''));
$stmt = db()->prepare('SELECT * FROM ' . tbl('news') . ' WHERE slug = ? AND is_published = 1 LIMIT 1');
$stmt->execute([$slug]);
$article = $stmt->fetch();

if (!$article) {
    http_response_code(404);
}

$activeNav = 'news';
$pageTitle = ($article ? $article['title'] . ' — ' : 'ไม่พบข่าว — ') . '๙ ราชมงคลร่วมใจสืบสานวัฒนธรรมไทย ครั้งที่ ๑๗';
require __DIR__ . '/includes/header.php';
?>

<section class="page-hero">
  <div class="container">
    <nav class="breadcrumb" aria-label="เส้นทาง">
      <a href="<?= e(base_url('index.php')) ?>">หน้าแรก</a><span>/</span>
      <a href="<?= e(base_url('news.php')) ?>">ข่าวประกาศ</a><span>/</span>
      <span>รายละเอียด</span>
    </nav>
    <?php if ($article): ?>
      <span class="eyebrow"><?= e(th_date($article['published_at'], true)) ?></span>
      <h1><?= e($article['title']) ?></h1>
    <?php else: ?>
      <h1>ไม่พบข่าวประกาศที่ต้องการ</h1>
    <?php endif; ?>
  </div>
</section>

<section class="section band-ivory">
  <div class="container article-body">
    <?php if ($article): ?>
      <?php if (!empty($article['cover_path'])): ?>
        <img class="article-cover" src="<?= e(base_url($article['cover_path'])) ?>" alt="<?= e($article['title']) ?>">
      <?php endif; ?>
      <div><?= $article['body'] ? nl2br(e(strip_tags($article['body']))) : e($article['excerpt']) ?></div>
      <p style="margin-top:36px"><a class="btn btn-tonal" href="<?= e(base_url('news.php')) ?>">กลับหน้ารวมข่าว</a></p>
    <?php else: ?>
      <p style="color:var(--muted)">ข่าวนี้อาจถูกลบหรือยังไม่เผยแพร่</p>
      <p style="margin-top:24px"><a class="btn btn-tonal" href="<?= e(base_url('news.php')) ?>">กลับหน้ารวมข่าว</a></p>
    <?php endif; ?>
  </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
