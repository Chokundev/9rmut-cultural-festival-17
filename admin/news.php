<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/includes/layout.php';
$admin = require_admin();
$pdo = db();
$ok = $err = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify()) {
        $err = 'CSRF token ไม่ถูกต้อง';
    } elseif (isset($_POST['delete_id'])) {
        $id = (int)$_POST['delete_id'];
        $pdo->prepare('DELETE FROM ' . tbl('news') . ' WHERE id = ?')->execute([$id]);
        log_activity($admin['id'], $admin['email'], 'delete', 'news', $id, 'ลบข่าว ID ' . $id);
        $ok = 'ลบข่าวเรียบร้อยแล้ว';
    } else {
        $id = (int)($_POST['id'] ?? 0);
        $title = trim((string)($_POST['title'] ?? ''));
        $excerpt = trim((string)($_POST['excerpt'] ?? ''));
        $body = trim((string)($_POST['body'] ?? ''));
        $pubDate = trim((string)($_POST['published_at'] ?? date('Y-m-d')));
        $isPub = isset($_POST['is_published']) ? 1 : 0;
        $isSample = isset($_POST['is_sample']) ? 1 : 0;

        if ($title === '') {
            $err = 'กรุณากรอกหัวข้อข่าว';
        } else {
            $up = handle_upload($_FILES['cover'] ?? [], 'news', [
                'image/jpeg' => 'jpg',
                'image/png'  => 'png',
                'image/webp' => 'webp',
            ], (int)(app_config()['upload']['max_bytes'] ?? 10485760));

            if (!$up['ok']) {
                $err = $up['error'];
            } else {
                if ($id > 0) {
                    $sql = 'UPDATE ' . tbl('news') . ' SET title=?, excerpt=?, body=?, published_at=?, is_published=?, is_sample=?';
                    $params = [$title, $excerpt, $body, $pubDate, $isPub, $isSample];
                    if ($up['path']) {
                        $sql .= ', cover_path=?';
                        $params[] = $up['path'];
                    }
                    $sql .= ' WHERE id=?';
                    $params[] = $id;
                    $pdo->prepare($sql)->execute($params);
                    log_activity($admin['id'], $admin['email'], 'update', 'news', $id, $title);
                    $ok = 'แก้ไขข่าวเรียบร้อยแล้ว';
                } else {
                    $slug = slugify($title) . '-' . substr(bin2hex(random_bytes(2)), 0, 4);
                    $stmt = $pdo->prepare(
                        'INSERT INTO ' . tbl('news') . ' (title, slug, excerpt, body, cover_path, is_sample, is_published, published_at)
                         VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
                    );
                    $stmt->execute([$title, $slug, $excerpt, $body, $up['path'], $isSample, $isPub, $pubDate]);
                    $newId = (int)$pdo->lastInsertId();
                    log_activity($admin['id'], $admin['email'], 'create', 'news', $newId, $title);
                    $ok = 'เพิ่มข่าวใหม่เรียบร้อยแล้ว';
                }
            }
        }
    }
}

$edit = null;
if (isset($_GET['edit'])) {
    $st = $pdo->prepare('SELECT * FROM ' . tbl('news') . ' WHERE id = ?');
    $st->execute([(int)$_GET['edit']]);
    $edit = $st->fetch() ?: null;
}
$rows = $pdo->query('SELECT * FROM ' . tbl('news') . ' ORDER BY published_at DESC, id DESC')->fetchAll();

$subtabs = [
    ['label' => 'ข่าวประกาศ',      'href' => base_url('admin/news.php'),      'active' => true],
    ['label' => 'ภาพ Carousel',     'href' => base_url('admin/gallery.php'),   'active' => false],
    ['label' => 'เอกสารดาวน์โหลด', 'href' => base_url('admin/downloads.php'), 'active' => false],
    ['label' => 'คำถวายพระพร',     'href' => base_url('admin/blessings.php'), 'active' => false],
];

$opts = [
    'subtitle' => 'เผยแพร่ข่าวประชาสัมพันธ์และกิจกรรมสำคัญของงานศิลปวัฒนธรรม',
    'subtabs'  => $subtabs,
];
if ($ok || $err) {
    $opts['toast'] = ['msg' => $ok ?: $err, 'type' => $ok ? 'ok' : 'err'];
}

render_admin_header('จัดการข่าวประกาศ', 'content', $admin, $opts);
?>

<section class="g-card" style="margin-bottom:20px">
  <div class="g-card__head">
    <div>
      <h2 class="g-card__title"><?= $edit ? 'แก้ไขข่าวประกาศ' : 'เพิ่มข่าวประกาศใหม่' ?></h2>
      <p class="g-card__sub">กรอกหัวข้อ เนื้อหา และแนบภาพปกเพื่อแสดงบนหน้าข่าวประชาสัมพันธ์</p>
    </div>
  </div>
  <form method="post" enctype="multipart/form-data" style="display:grid;gap:14px">
    <?= csrf_field() ?>
    <input type="hidden" name="id" value="<?= (int)($edit['id'] ?? 0) ?>">
    <div class="field">
      <label class="field__label" for="n_title">หัวข้อข่าว *</label>
      <input class="field__input" type="text" id="n_title" name="title" value="<?= e($edit['title'] ?? '') ?>" required>
    </div>
    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(240px,1fr));gap:14px">
      <div class="field">
        <label class="field__label" for="n_date">วันที่เผยแพร่</label>
        <input class="field__input" type="date" id="n_date" name="published_at" value="<?= e($edit['published_at'] ?? date('Y-m-d')) ?>">
      </div>
      <div class="field">
        <label class="field__label" for="n_cover">ภาพปก (JPG / PNG / WebP)</label>
        <input class="field__input" type="file" id="n_cover" name="cover" accept="image/jpeg,image/png,image/webp">
      </div>
    </div>
    <div class="field">
      <label class="field__label" for="n_exc">คำโปรยย่อ</label>
      <input class="field__input" type="text" id="n_exc" name="excerpt" value="<?= e($edit['excerpt'] ?? '') ?>">
    </div>
    <div class="field">
      <label class="field__label" for="n_body">เนื้อหาข่าว</label>
      <textarea class="field__input" id="n_body" name="body" rows="5"><?= e(strip_tags((string)($edit['body'] ?? ''))) ?></textarea>
    </div>
    <div style="display:flex;gap:20px;flex-wrap:wrap">
      <label style="display:inline-flex;align-items:center;gap:8px;cursor:pointer">
        <input type="checkbox" name="is_published" <?= (!isset($edit) || $edit['is_published']) ? 'checked' : '' ?>> เผยแพร่บนหน้าเว็บ
      </label>
      <label style="display:inline-flex;align-items:center;gap:8px;cursor:pointer">
        <input type="checkbox" name="is_sample" <?= !empty($edit['is_sample']) ? 'checked' : '' ?>> ติดป้าย “ตัวอย่าง”
      </label>
    </div>
    <div style="display:flex;gap:10px;flex-wrap:wrap">
      <button type="submit" class="btn btn--accent"><?= $edit ? 'บันทึกการแก้ไข' : 'เพิ่มข่าว' ?></button>
      <?php if ($edit): ?><a class="btn btn--ghost" href="<?= e(base_url('admin/news.php')) ?>">ยกเลิก</a><?php endif; ?>
    </div>
  </form>
</section>

<section class="g-card">
  <div class="g-card__head">
    <div>
      <h2 class="g-card__title">รายการข่าวทั้งหมด</h2>
      <p class="g-card__sub">ทั้งหมด <?= e(th_digits(count($rows))) ?> รายการ</p>
    </div>
    <div class="g-card__tools">
      <div class="adm-searchbox">
        <input type="search" data-filter-table="#tblNews" placeholder="ค้นหาข่าวประกาศ...">
      </div>
    </div>
  </div>
  <div class="table-scroll">
    <table class="cm-table" id="tblNews">
      <thead>
        <tr>
          <th>วันที่</th>
          <th>หัวข้อ</th>
          <th>สถานะ</th>
          <th>จัดการ</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($rows as $r): ?>
        <tr>
          <td style="white-space:nowrap"><?= e(th_date($r['published_at'])) ?></td>
          <td>
            <strong><?= e($r['title']) ?></strong>
            <?php if (!empty($r['is_sample'])): ?>
              <span class="badge badge--accent" style="margin-left:6px">ตัวอย่าง</span>
            <?php endif; ?>
          </td>
          <td>
            <span class="badge <?= $r['is_published'] ? 'badge--ok' : 'badge--warn' ?>">
              <?= $r['is_published'] ? 'เผยแพร่' : 'ซ่อน' ?>
            </span>
          </td>
          <td style="white-space:nowrap">
            <a class="btn btn--ghost btn--sm" href="?edit=<?= (int)$r['id'] ?>">แก้ไข</a>
            <form method="post" style="display:inline" data-confirm="ยืนยันการลบข่าวนี้?">
              <?= csrf_field() ?>
              <input type="hidden" name="delete_id" value="<?= (int)$r['id'] ?>">
              <button type="submit" class="btn btn--danger btn--sm">ลบ</button>
            </form>
          </td>
        </tr>
        <?php endforeach; ?>
        <?php if (!$rows): ?>
        <tr><td colspan="4" style="text-align:center;color:var(--ink-3)">ยังไม่มีข่าวประกาศ</td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</section>

<?php render_admin_footer(); ?>
