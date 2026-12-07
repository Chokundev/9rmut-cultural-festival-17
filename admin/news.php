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

render_admin_header('จัดการข่าวประกาศ', 'news', $admin);
if ($ok) echo '<div class="alert alert-ok">' . e($ok) . '</div>';
if ($err) echo '<div class="alert alert-err">' . e($err) . '</div>';
?>

<section class="panel">
  <h2><?= $edit ? 'แก้ไขข่าวประกาศ' : 'เพิ่มข่าวประกาศใหม่' ?></h2>
  <form method="post" enctype="multipart/form-data" class="form-grid">
    <?= csrf_field() ?>
    <input type="hidden" name="id" value="<?= (int)($edit['id'] ?? 0) ?>">
    <div>
      <label class="lbl" for="n_title">หัวข้อข่าว *</label>
      <input type="text" id="n_title" name="title" value="<?= e($edit['title'] ?? '') ?>" required>
    </div>
    <div class="form-row">
      <div>
        <label class="lbl" for="n_date">วันที่เผยแพร่</label>
        <input type="date" id="n_date" name="published_at" value="<?= e($edit['published_at'] ?? date('Y-m-d')) ?>">
      </div>
      <div>
        <label class="lbl" for="n_cover">ภาพปก (JPG / PNG / WebP)</label>
        <input type="file" id="n_cover" name="cover" accept="image/jpeg,image/png,image/webp">
      </div>
    </div>
    <div>
      <label class="lbl" for="n_exc">คำโปรยย่อ</label>
      <input type="text" id="n_exc" name="excerpt" value="<?= e($edit['excerpt'] ?? '') ?>">
    </div>
    <div>
      <label class="lbl" for="n_body">เนื้อหาข่าว</label>
      <textarea id="n_body" name="body"><?= e(strip_tags((string)($edit['body'] ?? ''))) ?></textarea>
    </div>
    <div style="display:flex;gap:20px;flex-wrap:wrap">
      <label><input type="checkbox" name="is_published" <?= (!isset($edit) || $edit['is_published']) ? 'checked' : '' ?>> เผยแพร่บนหน้าเว็บ</label>
      <label><input type="checkbox" name="is_sample" <?= !empty($edit['is_sample']) ? 'checked' : '' ?>> ติดป้าย “ตัวอย่าง”</label>
    </div>
    <div style="display:flex;gap:10px">
      <button type="submit" class="btn btn-primary"><?= $edit ? 'บันทึกการแก้ไข' : 'เพิ่มข่าว' ?></button>
      <?php if ($edit): ?><a class="btn btn-tonal" href="<?= e(base_url('admin/news.php')) ?>">ยกเลิก</a><?php endif; ?>
    </div>
  </form>
</section>

<section class="panel">
  <h2>รายการข่าวทั้งหมด</h2>
  <table>
    <thead><tr><th>วันที่</th><th>หัวข้อ</th><th>สถานะ</th><th>จัดการ</th></tr></thead>
    <tbody>
      <?php foreach ($rows as $r): ?>
      <tr>
        <td><?= e(th_date($r['published_at'])) ?></td>
        <td><?= e($r['title']) ?></td>
        <td><span class="pill"><?= $r['is_published'] ? 'เผยแพร่' : 'ซ่อน' ?></span></td>
        <td style="white-space:nowrap">
          <a class="btn btn-tonal btn-sm" href="?edit=<?= (int)$r['id'] ?>">แก้ไข</a>
          <form method="post" style="display:inline" onsubmit="return confirm('ยืนยันการลบข่าวนี้?')">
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
