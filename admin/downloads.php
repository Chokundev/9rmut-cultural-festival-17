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

$subtabs = [
    ['label' => 'ข่าวประกาศ',      'href' => base_url('admin/news.php'),      'active' => false],
    ['label' => 'ภาพ Carousel',     'href' => base_url('admin/gallery.php'),   'active' => false],
    ['label' => 'เอกสารดาวน์โหลด', 'href' => base_url('admin/downloads.php'), 'active' => true],
    ['label' => 'คำถวายพระพร',     'href' => base_url('admin/blessings.php'), 'active' => false],
];

$opts = [
    'subtitle' => 'จัดการคู่มือ เกณฑ์การประกวด แบบฟอร์ม และเอกสารประกอบการเข้าร่วมงาน',
    'subtabs'  => $subtabs,
];
if ($ok || $err) {
    $opts['toast'] = ['msg' => $ok ?: $err, 'type' => $ok ? 'ok' : 'err'];
}

render_admin_header('จัดการเอกสารดาวน์โหลด', 'content', $admin, $opts);
?>

<section class="g-card" style="margin-bottom:20px">
  <div class="g-card__head">
    <div>
      <h2 class="g-card__title"><?= $edit ? 'แก้ไขเอกสาร' : 'เพิ่มเอกสารดาวน์โหลด' ?></h2>
      <p class="g-card__sub">รองรับไฟล์ PDF, DOC, DOCX, ZIP, PNG และ JPG</p>
    </div>
  </div>
  <form method="post" enctype="multipart/form-data" style="display:grid;gap:14px">
    <?= csrf_field() ?>
    <input type="hidden" name="id" value="<?= (int)($edit['id'] ?? 0) ?>">
    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(240px,1fr));gap:14px">
      <div class="field">
        <label class="field__label" for="d_title">ชื่อเอกสาร *</label>
        <input class="field__input" type="text" id="d_title" name="title" value="<?= e($edit['title'] ?? '') ?>" required>
      </div>
      <div class="field">
        <label class="field__label" for="d_file">อัปโหลดไฟล์ (PDF, DOC, DOCX, ZIP, PNG, JPG)</label>
        <input class="field__input" type="file" id="d_file" name="doc_file">
      </div>
    </div>
    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(240px,1fr));gap:14px">
      <div class="field">
        <label class="field__label" for="d_note">คำอธิบายสั้น</label>
        <input class="field__input" type="text" id="d_note" name="note" value="<?= e($edit['note'] ?? '') ?>">
      </div>
      <div class="field">
        <label class="field__label" for="d_type">ป้ายชนิดไฟล์ (เช่น PDF, DOC, ZIP)</label>
        <input class="field__input" type="text" id="d_type" name="file_type" value="<?= e($edit['file_type'] ?? 'PDF') ?>">
      </div>
    </div>
    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(240px,1fr));gap:14px;align-items:end">
      <div class="field">
        <label class="field__label" for="d_sort">ลำดับการแสดง</label>
        <input class="field__input" type="number" id="d_sort" name="sort_order" value="<?= (int)($edit['sort_order'] ?? 1) ?>">
      </div>
      <div style="padding-bottom:8px">
        <label style="display:inline-flex;align-items:center;gap:8px;cursor:pointer">
          <input type="checkbox" name="is_published" <?= (!isset($edit) || $edit['is_published']) ? 'checked' : '' ?>> แสดงบนหน้าเว็บ
        </label>
      </div>
    </div>
    <div style="display:flex;gap:10px;flex-wrap:wrap">
      <button type="submit" class="btn btn--accent"><?= $edit ? 'บันทึกการแก้ไข' : 'เพิ่มเอกสาร' ?></button>
      <?php if ($edit): ?><a class="btn btn--ghost" href="<?= e(base_url('admin/downloads.php')) ?>">ยกเลิก</a><?php endif; ?>
    </div>
  </form>
</section>

<section class="g-card">
  <div class="g-card__head">
    <div>
      <h2 class="g-card__title">รายการเอกสารทั้งหมด</h2>
      <p class="g-card__sub">ทั้งหมด <?= e(th_digits(count($rows))) ?> รายการ</p>
    </div>
    <div class="g-card__tools">
      <div class="adm-searchbox">
        <input type="search" data-filter-table="#tblDownloads" placeholder="ค้นหาเอกสาร...">
      </div>
    </div>
  </div>
  <div class="table-scroll">
    <table class="cm-table" id="tblDownloads">
      <thead>
        <tr>
          <th>ชนิด</th>
          <th>ชื่อเอกสาร</th>
          <th>สถานะ</th>
          <th>ไฟล์</th>
          <th>จัดการ</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($rows as $r): ?>
        <tr>
          <td><span class="badge badge--accent"><?= e($r['file_type']) ?></span></td>
          <td>
            <strong><?= e($r['title']) ?></strong>
            <?php if ($r['note'] !== ''): ?>
              <div style="font-size:.84rem;color:var(--ink-3);margin-top:2px"><?= e($r['note']) ?></div>
            <?php endif; ?>
          </td>
          <td>
            <span class="badge <?= $r['is_published'] ? 'badge--ok' : 'badge--warn' ?>">
              <?= $r['is_published'] ? 'แสดง' : 'ซ่อน' ?>
            </span>
          </td>
          <td>
            <?php if ($r['file_path']): ?>
              <a class="btn btn--ghost btn--sm" href="<?= e(base_url($r['file_path'])) ?>" target="_blank" rel="noopener">เปิดไฟล์ ↗</a>
            <?php else: ?>
              <span style="color:var(--ink-3);font-size:.85rem">ยังไม่แนบไฟล์</span>
            <?php endif; ?>
          </td>
          <td style="white-space:nowrap">
            <a class="btn btn--ghost btn--sm" href="?edit=<?= (int)$r['id'] ?>">แก้ไข</a>
            <form method="post" style="display:inline" data-confirm="ยืนยันการลบเอกสารนี้?">
              <?= csrf_field() ?>
              <input type="hidden" name="delete_id" value="<?= (int)$r['id'] ?>">
              <button type="submit" class="btn btn--danger btn--sm">ลบ</button>
            </form>
          </td>
        </tr>
        <?php endforeach; ?>
        <?php if (!$rows): ?>
        <tr><td colspan="5" style="text-align:center;color:var(--ink-3)">ยังไม่มีเอกสารดาวน์โหลด</td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</section>

<?php render_admin_footer(); ?>
