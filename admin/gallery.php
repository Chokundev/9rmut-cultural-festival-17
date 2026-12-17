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
        $pdo->prepare('DELETE FROM ' . tbl('gallery_slides') . ' WHERE id = ?')->execute([$id]);
        log_activity($admin['id'], $admin['email'], 'delete', 'gallery_slide', $id, 'ลบภาพ Carousel ID ' . $id);
        $ok = 'ลบภาพเรียบร้อยแล้ว';
    } else {
        $id = (int)($_POST['id'] ?? 0);
        $title = trim((string)($_POST['title'] ?? ''));
        $caption = trim((string)($_POST['caption'] ?? ''));
        $sort = (int)($_POST['sort_order'] ?? 1);
        $isPub = isset($_POST['is_published']) ? 1 : 0;

        if ($title === '') {
            $err = 'กรุณากรอกชื่อภาพกิจกรรม';
        } else {
            $up = handle_upload($_FILES['slide_img'] ?? [], 'gallery', [
                'image/jpeg' => 'jpg',
                'image/png'  => 'png',
                'image/webp' => 'webp',
            ], (int)(app_config()['upload']['max_bytes'] ?? 10485760));

            if (!$up['ok']) {
                $err = $up['error'];
            } elseif ($id === 0 && !$up['path']) {
                $err = 'กรุณาเลือกไฟล์ภาพ';
            } else {
                if ($id > 0) {
                    $sql = 'UPDATE ' . tbl('gallery_slides') . ' SET title=?, caption=?, sort_order=?, is_published=?';
                    $params = [$title, $caption, $sort, $isPub];
                    if ($up['path']) {
                        $sql .= ', image_path=?';
                        $params[] = $up['path'];
                    }
                    $sql .= ' WHERE id=?';
                    $params[] = $id;
                    $pdo->prepare($sql)->execute($params);
                    log_activity($admin['id'], $admin['email'], 'update', 'gallery_slide', $id, $title);
                    $ok = 'บันทึกภาพเรียบร้อยแล้ว';
                } else {
                    $stmt = $pdo->prepare(
                        'INSERT INTO ' . tbl('gallery_slides') . ' (title, caption, image_path, sort_order, is_published)
                         VALUES (?, ?, ?, ?, ?)'
                    );
                    $stmt->execute([$title, $caption, $up['path'], $sort, $isPub]);
                    log_activity($admin['id'], $admin['email'], 'create', 'gallery_slide', (int)$pdo->lastInsertId(), $title);
                    $ok = 'เพิ่มภาพ Carousel เรียบร้อยแล้ว';
                }
            }
        }
    }
}

$edit = null;
if (isset($_GET['edit'])) {
    $st = $pdo->prepare('SELECT * FROM ' . tbl('gallery_slides') . ' WHERE id = ?');
    $st->execute([(int)$_GET['edit']]);
    $edit = $st->fetch() ?: null;
}
$rows = $pdo->query('SELECT * FROM ' . tbl('gallery_slides') . ' ORDER BY sort_order ASC, id ASC')->fetchAll();

$subtabs = [
    ['label' => 'ข่าวประกาศ',      'href' => base_url('admin/news.php'),      'active' => false],
    ['label' => 'ภาพ Carousel',     'href' => base_url('admin/gallery.php'),   'active' => true],
    ['label' => 'เอกสารดาวน์โหลด', 'href' => base_url('admin/downloads.php'), 'active' => false],
    ['label' => 'คำถวายพระพร',     'href' => base_url('admin/blessings.php'), 'active' => false],
];

$opts = [
    'subtitle' => 'จัดการภาพสไลด์ Carousel ที่แสดงบนหน้าแรกของเว็บไซต์',
    'subtabs'  => $subtabs,
];
if ($ok || $err) {
    $opts['toast'] = ['msg' => $ok ?: $err, 'type' => $ok ? 'ok' : 'err'];
}

render_admin_header('จัดการภาพ Carousel หน้าแรก', 'content', $admin, $opts);
?>

<section class="g-card" style="margin-bottom:20px">
  <div class="g-card__head">
    <div>
      <h2 class="g-card__title"><?= $edit ? 'แก้ไขภาพ Carousel' : 'เพิ่มภาพ Carousel ใหม่' ?></h2>
      <p class="g-card__sub">รองรับไฟล์ภาพ JPG, PNG และ WebP พร้อมจัดลำดับการแสดงผล</p>
    </div>
  </div>
  <form method="post" enctype="multipart/form-data" style="display:grid;gap:14px">
    <?= csrf_field() ?>
    <input type="hidden" name="id" value="<?= (int)($edit['id'] ?? 0) ?>">
    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(240px,1fr));gap:14px">
      <div class="field">
        <label class="field__label" for="gs_title">หัวข้อภาพ *</label>
        <input class="field__input" type="text" id="gs_title" name="title" value="<?= e($edit['title'] ?? '') ?>" required>
      </div>
      <div class="field">
        <label class="field__label" for="gs_file">ไฟล์ภาพ (JPG / PNG / WebP)</label>
        <input class="field__input" type="file" id="gs_file" name="slide_img" accept="image/jpeg,image/png,image/webp">
      </div>
    </div>
    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(240px,1fr));gap:14px">
      <div class="field">
        <label class="field__label" for="gs_cap">คำบรรยายสั้น</label>
        <input class="field__input" type="text" id="gs_cap" name="caption" value="<?= e($edit['caption'] ?? '') ?>">
      </div>
      <div class="field">
        <label class="field__label" for="gs_sort">ลำดับการแสดง</label>
        <input class="field__input" type="number" id="gs_sort" name="sort_order" value="<?= (int)($edit['sort_order'] ?? (count($rows) + 1)) ?>">
      </div>
    </div>
    <div>
      <label style="display:inline-flex;align-items:center;gap:8px;cursor:pointer">
        <input type="checkbox" name="is_published" <?= (!isset($edit) || $edit['is_published']) ? 'checked' : '' ?>> แสดงใน Carousel หน้าแรก
      </label>
    </div>
    <div style="display:flex;gap:10px;flex-wrap:wrap">
      <button type="submit" class="btn btn--accent"><?= $edit ? 'บันทึกการแก้ไข' : 'เพิ่มภาพ' ?></button>
      <?php if ($edit): ?><a class="btn btn--ghost" href="<?= e(base_url('admin/gallery.php')) ?>">ยกเลิก</a><?php endif; ?>
    </div>
  </form>
</section>

<section class="g-card">
  <div class="g-card__head">
    <div>
      <h2 class="g-card__title">ภาพใน Carousel ทั้งหมด</h2>
      <p class="g-card__sub">ทั้งหมด <?= e(th_digits(count($rows))) ?> ภาพ</p>
    </div>
    <div class="g-card__tools">
      <div class="adm-searchbox">
        <input type="search" data-filter-table="#tblGallery" placeholder="ค้นหาภาพ Carousel...">
      </div>
    </div>
  </div>
  <div class="table-scroll">
    <table class="cm-table" id="tblGallery">
      <thead>
        <tr>
          <th>ภาพ</th>
          <th>หัวข้อ / คำบรรยาย</th>
          <th>ลำดับ</th>
          <th>สถานะ</th>
          <th>จัดการ</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($rows as $r): ?>
        <tr>
          <td><img src="<?= e(base_url($r['image_path'])) ?>" alt="" style="width:92px;height:68px;object-fit:cover;border-radius:10px;display:block"></td>
          <td>
            <strong><?= e($r['title']) ?></strong>
            <?php if ($r['caption'] !== ''): ?>
              <div style="font-size:.84rem;color:var(--ink-3);margin-top:2px"><?= e($r['caption']) ?></div>
            <?php endif; ?>
          </td>
          <td style="font-variant-numeric:tabular-nums"><?= e(th_digits($r['sort_order'])) ?></td>
          <td>
            <span class="badge <?= $r['is_published'] ? 'badge--ok' : 'badge--warn' ?>">
              <?= $r['is_published'] ? 'แสดง' : 'ซ่อน' ?>
            </span>
          </td>
          <td style="white-space:nowrap">
            <a class="btn btn--ghost btn--sm" href="?edit=<?= (int)$r['id'] ?>">แก้ไข</a>
            <form method="post" style="display:inline" data-confirm="ยืนยันการลบภาพนี้?">
              <?= csrf_field() ?>
              <input type="hidden" name="delete_id" value="<?= (int)$r['id'] ?>">
              <button type="submit" class="btn btn--danger btn--sm">ลบ</button>
            </form>
          </td>
        </tr>
        <?php endforeach; ?>
        <?php if (!$rows): ?>
        <tr><td colspan="5" style="text-align:center;color:var(--ink-3)">ยังไม่มีภาพใน Carousel</td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</section>

<?php render_admin_footer(); ?>
