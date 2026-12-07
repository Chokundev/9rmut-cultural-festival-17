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
        $pdo->prepare('DELETE FROM ' . tbl('downloads') . ' WHERE id = ?')->execute([$id]);
        log_activity($admin['id'], $admin['email'], 'delete', 'download', $id, 'ลบเอกสาร ID ' . $id);
        $ok = 'ลบเอกสารเรียบร้อยแล้ว';
    } else {
        $id = (int)($_POST['id'] ?? 0);
        $title = trim((string)($_POST['title'] ?? ''));
        $fileType = strtoupper(trim((string)($_POST['file_type'] ?? 'PDF')));
        $note = trim((string)($_POST['note'] ?? ''));
        $sort = (int)($_POST['sort_order'] ?? 1);
        $isPub = isset($_POST['is_published']) ? 1 : 0;

        if ($title === '') {
            $err = 'กรุณากรอกชื่อเอกสาร';
        } else {
            $up = handle_upload($_FILES['doc_file'] ?? [], 'docs', [
                'application/pdf' => 'pdf',
                'application/msword' => 'doc',
                'application/vnd.openxmlformats-officedocument.wordprocessingml.document' => 'docx',
                'application/zip' => 'zip',
                'application/x-zip-compressed' => 'zip',
                'image/png' => 'png',
                'image/jpeg' => 'jpg',
            ], (int)(app_config()['upload']['max_bytes'] ?? 10485760));

            if (!$up['ok']) {
                $err = $up['error'];
            } else {
                $detectedType = $up['ext'] ?? $fileType;
                if ($id > 0) {
                    $sql = 'UPDATE ' . tbl('downloads') . ' SET title=?, file_type=?, note=?, sort_order=?, is_published=?';
                    $params = [$title, $detectedType, $note, $sort, $isPub];
                    if ($up['path']) {
                        $sql .= ', file_path=?';
                        $params[] = $up['path'];
                    }
                    $sql .= ' WHERE id=?';
                    $params[] = $id;
                    $pdo->prepare($sql)->execute($params);
                    log_activity($admin['id'], $admin['email'], 'update', 'download', $id, $title);
                    $ok = 'บันทึกเอกสารเรียบร้อยแล้ว';
                } else {
                    $stmt = $pdo->prepare(
                        'INSERT INTO ' . tbl('downloads') . ' (title, file_path, file_type, note, sort_order, is_published)
                         VALUES (?, ?, ?, ?, ?, ?)'
                    );
                    $stmt->execute([$title, $up['path'], $detectedType, $note, $sort, $isPub]);
                    log_activity($admin['id'], $admin['email'], 'create', 'download', (int)$pdo->lastInsertId(), $title);
                    $ok = 'เพิ่มเอกสารเรียบร้อยแล้ว';
                }
            }
        }
    }
}

$edit = null;
if (isset($_GET['edit'])) {
    $st = $pdo->prepare('SELECT * FROM ' . tbl('downloads') . ' WHERE id = ?');
    $st->execute([(int)$_GET['edit']]);
    $edit = $st->fetch() ?: null;
}
$rows = $pdo->query('SELECT * FROM ' . tbl('downloads') . ' ORDER BY sort_order ASC, id ASC')->fetchAll();

render_admin_header('จัดการเอกสารดาวน์โหลด', 'downloads', $admin);
if ($ok) echo '<div class="alert alert-ok">' . e($ok) . '</div>';
if ($err) echo '<div class="alert alert-err">' . e($err) . '</div>';
?>

<section class="panel">
  <h2><?= $edit ? 'แก้ไขเอกสาร' : 'เพิ่มเอกสารดาวน์โหลด' ?></h2>
  <form method="post" enctype="multipart/form-data" class="form-grid">
    <?= csrf_field() ?>
    <input type="hidden" name="id" value="<?= (int)($edit['id'] ?? 0) ?>">
    <div class="form-row">
      <div>
        <label class="lbl" for="d_title">ชื่อเอกสาร *</label>
        <input type="text" id="d_title" name="title" value="<?= e($edit['title'] ?? '') ?>" required>
      </div>
      <div>
        <label class="lbl" for="d_file">อัปโหลดไฟล์ (PDF, DOC, DOCX, ZIP, PNG, JPG)</label>
        <input type="file" id="d_file" name="doc_file">
      </div>
    </div>
    <div class="form-row">
      <div>
        <label class="lbl" for="d_note">คำอธิบายสั้น</label>
        <input type="text" id="d_note" name="note" value="<?= e($edit['note'] ?? '') ?>">
      </div>
      <div>
        <label class="lbl" for="d_type">ป้ายชนิดไฟล์ (เช่น PDF, DOC, ZIP)</label>
        <input type="text" id="d_type" name="file_type" value="<?= e($edit['file_type'] ?? 'PDF') ?>">
      </div>
    </div>
    <div class="form-row">
      <div>
        <label class="lbl" for="d_sort">ลำดับการแสดง</label>
        <input type="number" id="d_sort" name="sort_order" value="<?= (int)($edit['sort_order'] ?? 1) ?>">
      </div>
      <div style="display:flex;align-items:end;padding-bottom:8px">
        <label><input type="checkbox" name="is_published" <?= (!isset($edit) || $edit['is_published']) ? 'checked' : '' ?>> แสดงบนหน้าเว็บ</label>
      </div>
    </div>
    <div style="display:flex;gap:10px">
      <button type="submit" class="btn btn-primary"><?= $edit ? 'บันทึกการแก้ไข' : 'เพิ่มเอกสาร' ?></button>
      <?php if ($edit): ?><a class="btn btn-tonal" href="<?= e(base_url('admin/downloads.php')) ?>">ยกเลิก</a><?php endif; ?>
    </div>
  </form>
</section>

<section class="panel">
  <h2>รายการเอกสารทั้งหมด</h2>
  <table>
    <thead><tr><th>ชนิด</th><th>ชื่อเอกสาร</th><th>ไฟล์</th><th>จัดการ</th></tr></thead>
    <tbody>
      <?php foreach ($rows as $r): ?>
      <tr>
        <td><span class="pill"><?= e($r['file_type']) ?></span></td>
        <td><b><?= e($r['title']) ?></b><br><small style="color:var(--muted)"><?= e($r['note']) ?></small></td>
        <td><?= $r['file_path'] ? '<a href="' . e(base_url($r['file_path'])) . '" target="_blank">เปิดไฟล์</a>' : 'ยังไม่แนบไฟล์' ?></td>
        <td style="white-space:nowrap">
          <a class="btn btn-tonal btn-sm" href="?edit=<?= (int)$r['id'] ?>">แก้ไข</a>
          <form method="post" style="display:inline" onsubmit="return confirm('ยืนยันการลบเอกสารนี้?')">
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
