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

$subtabs = [
    ['label' => 'กำหนดการ',   'href' => base_url('admin/schedule.php'), 'active' => true],
    ['label' => 'ผลการประกวด', 'href' => base_url('admin/results.php'),  'active' => false],
];
$toast = ($ok || $err) ? ['msg' => $ok ?: $err, 'type' => $ok ? 'ok' : 'err'] : null;

render_admin_header('จัดการกำหนดการ', 'events', $admin, [
    'subtitle' => 'เพิ่ม แก้ไข และจัดลำดับกำหนดการกิจกรรมตลอดงาน ๙ มทร. ครั้งที่ ๑๗',
    'subtabs'  => $subtabs,
    'toast'    => $toast,
]);
?>

<section class="g-card">
  <div class="g-card__head">
    <div>
      <h2 class="g-card__title"><?= $edit ? 'แก้ไขรายการกำหนดการ' : 'เพิ่มรายการกำหนดการ' ?></h2>
      <p class="g-card__sub">ระบุวัน เวลา ชื่อกิจกรรม และสถานที่จัดงาน</p>
    </div>
    <?php if ($edit): ?>
      <span class="badge badge--accent">กำลังแก้ไข #<?= (int)$edit['id'] ?></span>
    <?php endif; ?>
  </div>
  <form method="post" style="display:grid;gap:14px">
    <?= csrf_field() ?>
    <input type="hidden" name="id" value="<?= (int)($edit['id'] ?? 0) ?>">
    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:14px">
      <div class="field">
        <label class="field__label" for="s_day">วัน</label>
        <select class="field__input" id="s_day" name="day_id">
          <?php foreach ($days as $d): ?>
            <option value="<?= (int)$d['id'] ?>" <?= ((int)($edit['day_id'] ?? 0) === (int)$d['id']) ? 'selected' : '' ?>>
              วัน<?= e($d['weekday_th']) ?>ที่ <?= e($d['day_num_th'] . ' ' . $d['month_th']) ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>
      <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px">
        <div class="field">
          <label class="field__label" for="s_start">เริ่ม</label>
          <input class="field__input" type="time" id="s_start" name="start_time" value="<?= e(substr((string)($edit['start_time'] ?? '09:00'), 0, 5)) ?>" required style="font-variant-numeric:tabular-nums">
        </div>
        <div class="field">
          <label class="field__label" for="s_end">สิ้นสุด</label>
          <input class="field__input" type="time" id="s_end" name="end_time" value="<?= e(substr((string)($edit['end_time'] ?? '10:00'), 0, 5)) ?>" required style="font-variant-numeric:tabular-nums">
        </div>
      </div>
    </div>
    <div class="field">
      <label class="field__label" for="s_title">ชื่อกิจกรรม *</label>
      <input class="field__input" type="text" id="s_title" name="title" value="<?= e($edit['title'] ?? '') ?>" placeholder="เช่น พิธีเปิดงาน ๙ ราชมงคลร่วมใจ..." required>
    </div>
    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:14px;align-items:end">
      <div class="field">
        <label class="field__label" for="s_venue">สถานที่</label>
        <input class="field__input" type="text" id="s_venue" name="venue" value="<?= e($edit['venue'] ?? 'ลานคนเมือง') ?>">
      </div>
      <div style="padding-bottom:8px">
        <label style="display:inline-flex;align-items:center;gap:8px;cursor:pointer;font-size:.92rem">
          <input type="checkbox" name="is_key" <?= !empty($edit['is_key']) ? 'checked' : '' ?>>
          <span>รายการไฮไลต์ (★)</span>
        </label>
      </div>
    </div>
    <div style="display:flex;gap:10px;flex-wrap:wrap">
      <button type="submit" class="btn btn--accent"><?= $edit ? 'บันทึกการแก้ไข' : 'เพิ่มรายการ' ?></button>
      <?php if ($edit): ?>
        <a class="btn btn--ghost" href="<?= e(base_url('admin/schedule.php')) ?>">ยกเลิก</a>
      <?php endif; ?>
    </div>
  </form>
</section>

<section class="g-card">
  <div class="g-card__head">
    <div>
      <h2 class="g-card__title">รายการกำหนดการทั้งหมด</h2>
      <p class="g-card__sub">จำนวนทั้งหมด <span style="font-variant-numeric:tabular-nums"><?= count($items) ?></span> รายการ</p>
    </div>
    <div class="g-card__tools">
      <div class="adm-searchbox">
        <input type="search" data-filter-table="#scheduleTable" placeholder="ค้นหากิจกรรม วัน หรือสถานที่...">
      </div>
    </div>
  </div>
  <div class="table-scroll">
    <table class="cm-table" id="scheduleTable">
      <thead>
        <tr>
          <th>วัน / เวลา</th>
          <th>กิจกรรม</th>
          <th>สถานที่</th>
          <th style="text-align:right">จัดการ</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($items as $r): ?>
        <tr>
          <td style="white-space:nowrap;font-variant-numeric:tabular-nums">
            <strong><?= e($r['day_num_th'] . ' ' . $r['month_th']) ?></strong><br>
            <small style="opacity:.75"><?= e(th_time($r['start_time']) . '–' . th_time($r['end_time'])) ?></small>
          </td>
          <td>
            <?php if ($r['is_key']): ?>
              <span class="badge badge--accent" style="margin-right:6px">★ ไฮไลต์</span>
            <?php endif; ?>
            <?= e($r['title']) ?>
          </td>
          <td><?= e($r['venue']) ?></td>
          <td style="white-space:nowrap;text-align:right">
            <a class="btn btn--ghost btn--sm" href="?edit=<?= (int)$r['id'] ?>">แก้ไข</a>
            <form method="post" style="display:inline" data-confirm="ยืนยันการลบรายการกำหนดการนี้?">
              <?= csrf_field() ?>
              <input type="hidden" name="delete_id" value="<?= (int)$r['id'] ?>">
              <button type="submit" class="btn btn--danger btn--sm">ลบ</button>
            </form>
          </td>
        </tr>
        <?php endforeach; ?>
        <?php if (!$items): ?>
        <tr>
          <td colspan="4" style="text-align:center;opacity:.65;padding:24px">ยังไม่มีรายการกำหนดการ</td>
        </tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</section>

<?php render_admin_footer(); ?>
