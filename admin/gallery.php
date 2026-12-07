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

render_admin_header('จัดการภาพ Carousel หน้าแรก', 'gallery', $admin);
if ($ok) echo '<div class="alert alert-ok">' . e($ok) . '</div>';
if ($err) echo '<div class="alert alert-err">' . e($err) . '</div>';
?>

<section class="panel">
  <h2><?= $edit ? 'แก้ไขภาพ Carousel' : 'เพิ่มภาพ Carousel ใหม่' ?></h2>
  <form method="post" enctype="multipart/form-data" class="form-grid">
    <?= csrf_field() ?>
    <input type="hidden" name="id" value="<?= (int)($edit['id'] ?? 0) ?>">
    <div class="form-row">
      <div>
        <label class="lbl" for="gs_title">หัวข้อภาพ *</label>
        <input type="text" id="gs_title" name="title" value="<?= e($edit['title'] ?? '') ?>" required>
      </div>
      <div>
        <label class="lbl" for="gs_file">ไฟล์ภาพ (JPG / PNG / WebP)</label>
        <input type="file" id="gs_file" name="slide_img" accept="image/jpeg,image/png,image/webp">
      </div>
    </div>
    <div class="form-row">
      <div>
        <label class="lbl" for="gs_cap">คำบรรยายสั้น</label>
        <input type="text" id="gs_cap" name="caption" value="<?= e($edit['caption'] ?? '') ?>">
      </div>
      <div>
        <label class="lbl" for="gs_sort">ลำดับการแสดง</label>
        <input type="number" id="gs_sort" name="sort_order" value="<?= (int)($edit['sort_order'] ?? (count($rows) + 1)) ?>">
      </div>
    </div>
    <div>
      <label><input type="checkbox" name="is_published" <?= (!isset($edit) || $edit['is_published']) ? 'checked' : '' ?>> แสดงใน Carousel หน้าแรก</label>
    </div>
    <div style="display:flex;gap:10px">
      <button type="submit" class="btn btn-primary"><?= $edit ? 'บันทึกการแก้ไข' : 'เพิ่มภาพ' ?></button>
      <?php if ($edit): ?><a class="btn btn-tonal" href="<?= e(base_url('admin/gallery.php')) ?>">ยกเลิก</a><?php endif; ?>
    </div>
  </form>
</section>

<section class="panel">
  <h2>ภาพใน Carousel ทั้งหมด</h2>
  <table>
    <thead><tr><th>ภาพ</th><th>หัวข้อ / คำบรรยาย</th><th>ลำดับ</th><th>สถานะ</th><th>จัดการ</th></tr></thead>
    <tbody>
      <?php foreach ($rows as $r): ?>
      <tr>
        <td><img src="<?= e(base_url($r['image_path'])) ?>" alt="" style="width:92px;height:68px;object-fit:cover;border-radius:8px"></td>
        <td><b><?= e($r['title']) ?></b><br><small style="color:var(--muted)"><?= e($r['caption']) ?></small></td>
        <td><?= e(th_digits($r['sort_order'])) ?></td>
        <td><span class="pill"><?= $r['is_published'] ? 'แสดง' : 'ซ่อน' ?></span></td>
        <td style="white-space:nowrap">
          <a class="btn btn-tonal btn-sm" href="?edit=<?= (int)$r['id'] ?>">แก้ไข</a>
          <form method="post" style="display:inline" onsubmit="return confirm('ยืนยันการลบภาพนี้?')">
            <?= csrf_field() ?>
            <input type="hidden" name="delete_id" value="<?= (int)$r['id'] ?>">
            <button type="submit" class="btn btn-danger btn-sm">ลบ</button>
          </form>
        </td>
      </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</section>

<?php render_admin_footer(); ?>
