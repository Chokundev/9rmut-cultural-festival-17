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
        $pdo->prepare('DELETE FROM ' . tbl('schedule_items') . ' WHERE id = ?')->execute([$id]);
        log_activity($admin['id'], $admin['email'], 'delete', 'schedule_item', $id, 'ลบรายการกำหนดการ ID ' . $id);
        $ok = 'ลบรายการกำหนดการเรียบร้อยแล้ว';
    } else {
        $id = (int)($_POST['id'] ?? 0);
        $dayId = (int)($_POST['day_id'] ?? 1);
        $start = trim((string)($_POST['start_time'] ?? '09:00'));
        $end   = trim((string)($_POST['end_time'] ?? '10:00'));
        $title = trim((string)($_POST['title'] ?? ''));
        $venue = trim((string)($_POST['venue'] ?? ''));
        $isKey = isset($_POST['is_key']) ? 1 : 0;

        if ($title === '') {
            $err = 'กรุณากรอกชื่อกิจกรรม';
        } elseif ($id > 0) {
            $pdo->prepare(
                'UPDATE ' . tbl('schedule_items') . ' SET day_id=?, start_time=?, end_time=?, title=?, venue=?, is_key=? WHERE id=?'
            )->execute([$dayId, $start, $end, $title, $venue, $isKey, $id]);
            log_activity($admin['id'], $admin['email'], 'update', 'schedule_item', $id, $title);
            $ok = 'แก้ไขรายการกำหนดการเรียบร้อยแล้ว';
        } else {
            $pdo->prepare(
                'INSERT INTO ' . tbl('schedule_items') . ' (day_id, start_time, end_time, title, venue, is_key) VALUES (?, ?, ?, ?, ?, ?)'
            )->execute([$dayId, $start, $end, $title, $venue, $isKey]);
            log_activity($admin['id'], $admin['email'], 'create', 'schedule_item', (int)$pdo->lastInsertId(), $title);
            $ok = 'เพิ่มรายการกำหนดการเรียบร้อยแล้ว';
        }
    }
}

$days = $pdo->query('SELECT * FROM ' . tbl('schedule_days') . ' ORDER BY sort_order ASC')->fetchAll();
$edit = null;
if (isset($_GET['edit'])) {
    $st = $pdo->prepare('SELECT * FROM ' . tbl('schedule_items') . ' WHERE id = ?');
    $st->execute([(int)$_GET['edit']]);
    $edit = $st->fetch() ?: null;
}
$items = $pdo->query(
    'SELECT i.*, d.day_num_th, d.month_th, d.weekday_th
     FROM ' . tbl('schedule_items') . ' i
     JOIN ' . tbl('schedule_days') . ' d ON d.id = i.day_id
     ORDER BY d.sort_order ASC, i.start_time ASC'
)->fetchAll();

render_admin_header('จัดการกำหนดการ', 'schedule', $admin);
if ($ok) echo '<div class="alert alert-ok">' . e($ok) . '</div>';
if ($err) echo '<div class="alert alert-err">' . e($err) . '</div>';
?>

<section class="panel">
  <h2><?= $edit ? 'แก้ไขรายการกำหนดการ' : 'เพิ่มรายการกำหนดการ' ?></h2>
  <form method="post" class="form-grid">
    <?= csrf_field() ?>
    <input type="hidden" name="id" value="<?= (int)($edit['id'] ?? 0) ?>">
    <div class="form-row">
      <div>
        <label class="lbl" for="s_day">วัน</label>
        <select id="s_day" name="day_id">
          <?php foreach ($days as $d): ?>
            <option value="<?= (int)$d['id'] ?>" <?= ((int)($edit['day_id'] ?? 0) === (int)$d['id']) ? 'selected' : '' ?>>
              วัน<?= e($d['weekday_th']) ?>ที่ <?= e($d['day_num_th'] . ' ' . $d['month_th']) ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="form-row">
        <div>
          <label class="lbl" for="s_start">เริ่ม</label>
          <input type="time" id="s_start" name="start_time" value="<?= e(substr((string)($edit['start_time'] ?? '09:00'), 0, 5)) ?>" required>
        </div>
        <div>
          <label class="lbl" for="s_end">สิ้นสุด</label>
          <input type="time" id="s_end" name="end_time" value="<?= e(substr((string)($edit['end_time'] ?? '10:00'), 0, 5)) ?>" required>
        </div>
      </div>
    </div>
    <div>
      <label class="lbl" for="s_title">ชื่อกิจกรรม *</label>
      <input type="text" id="s_title" name="title" value="<?= e($edit['title'] ?? '') ?>" required>
    </div>
    <div class="form-row">
      <div>
        <label class="lbl" for="s_venue">สถานที่</label>
        <input type="text" id="s_venue" name="venue" value="<?= e($edit['venue'] ?? 'ลานคนเมือง') ?>">
      </div>
      <div style="display:flex;align-items:end;padding-bottom:8px">
        <label><input type="checkbox" name="is_key" <?= !empty($edit['is_key']) ? 'checked' : '' ?>> รายการไฮไลต์ (★)</label>
      </div>
    </div>
    <div style="display:flex;gap:10px">
      <button type="submit" class="btn btn-primary"><?= $edit ? 'บันทึกการแก้ไข' : 'เพิ่มรายการ' ?></button>
      <?php if ($edit): ?><a class="btn btn-tonal" href="<?= e(base_url('admin/schedule.php')) ?>">ยกเลิก</a><?php endif; ?>
    </div>
  </form>
</section>

<section class="panel">
  <h2>รายการกำหนดการทั้งหมด</h2>
  <table>
    <thead><tr><th>วัน / เวลา</th><th>กิจกรรม</th><th>สถานที่</th><th>จัดการ</th></tr></thead>
    <tbody>
      <?php foreach ($items as $r): ?>
      <tr>
        <td style="white-space:nowrap"><b><?= e($r['day_num_th'] . ' ' . $r['month_th']) ?></b><br><small><?= e(th_time($r['start_time']) . '–' . th_time($r['end_time'])) ?></small></td>
        <td><?= $r['is_key'] ? '★ ' : '' ?><?= e($r['title']) ?></td>
        <td><?= e($r['venue']) ?></td>
        <td style="white-space:nowrap">
          <a class="btn btn-tonal btn-sm" href="?edit=<?= (int)$r['id'] ?>">แก้ไข</a>
          <form method="post" style="display:inline" onsubmit="return confirm('ยืนยันการลบรายการนี้?')">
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
