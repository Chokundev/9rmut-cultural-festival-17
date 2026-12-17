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
        if ($id === (int)$admin['id']) {
            $err = 'ไม่สามารถลบบัญชีที่กำลังใช้งานอยู่ได้';
        } else {
            $pdo->prepare('DELETE FROM ' . tbl('admins') . ' WHERE id = ?')->execute([$id]);
            log_activity($admin['id'], $admin['email'], 'delete', 'admin', $id, 'ลบบัญชีผู้ดูแล ID ' . $id);
            $ok = 'ลบสิทธิ์ผู้ดูแลเรียบร้อยแล้ว';
        }
    } else {
        $email = mb_strtolower(trim((string)($_POST['email'] ?? '')));
        $name  = trim((string)($_POST['name'] ?? ''));
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $err = 'รูปแบบอีเมลไม่ถูกต้อง';
        } else {
            $stmt = $pdo->prepare('INSERT IGNORE INTO ' . tbl('admins') . ' (email, name, is_active) VALUES (?, ?, 1)');
            $stmt->execute([$email, $name]);
            log_activity($admin['id'], $admin['email'], 'create', 'admin', (int)$pdo->lastInsertId(), 'เพิ่มสิทธิ์อีเมล ' . $email);
            $ok = 'เพิ่มสิทธิ์อีเมล Google เรียบร้อยแล้ว';
        }
    }
}

$admins = $pdo->query('SELECT * FROM ' . tbl('admins') . ' ORDER BY id ASC')->fetchAll();
$logs = $pdo->query('SELECT * FROM ' . tbl('activity_logs') . ' ORDER BY id DESC LIMIT 50')->fetchAll();

$subtabs = [
    ['label' => 'ตั้งค่าทั่วไป',     'href' => base_url('admin/settings.php'), 'active' => false],
    ['label' => 'ผู้ดูแล & ประวัติ', 'href' => base_url('admin/admins.php'),   'active' => true],
];
$toast = ($ok || $err) ? ['msg' => $ok ?: $err, 'type' => $ok ? 'ok' : 'err'] : null;

render_admin_header('ผู้ดูแลระบบ & ประวัติการใช้งาน', 'settings', $admin, [
    'subtitle' => 'จัดการสิทธิ์อีเมล Google Whitelist และตรวจสอบประวัติการใช้งานล่าสุด',
    'subtabs'  => $subtabs,
    'toast'    => $toast,
]);
?>

<section class="g-card">
  <div class="g-card__head">
    <div>
      <h2 class="g-card__title">เพิ่มอีเมล Google ที่มีสิทธิ์เข้าหลังบ้าน (Whitelist)</h2>
      <p class="g-card__sub">บัญชีที่เพิ่มจะได้รับสิทธิ์ผู้ดูแลระบบเท่าเทียมกัน</p>
    </div>
  </div>
  <form method="post" style="display:grid;gap:14px">
    <?= csrf_field() ?>
    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:14px">
      <div class="field">
        <label class="field__label" for="a_email">อีเมล Google *</label>
        <input class="field__input" type="email" id="a_email" name="email" placeholder="name@gmail.com หรือ name@rmutp.ac.th" required>
      </div>
      <div class="field">
        <label class="field__label" for="a_name">ชื่อผู้ดูแล (ไม่บังคับ)</label>
        <input class="field__input" type="text" id="a_name" name="name" placeholder="ชื่อ–นามสกุล">
      </div>
    </div>
    <div>
      <button type="submit" class="btn btn--accent">เพิ่มผู้ดูแล</button>
    </div>
  </form>
</section>

<section class="g-card">
  <div class="g-card__head">
    <div>
      <h2 class="g-card__title">รายชื่อผู้ดูแลทั้งหมด (สิทธิ์เท่ากัน)</h2>
      <p class="g-card__sub">จำนวนทั้งหมด <span style="font-variant-numeric:tabular-nums"><?= count($admins) ?></span> บัญชี</p>
    </div>
    <div class="g-card__tools">
      <div class="adm-searchbox">
        <input type="search" data-filter-table="#adminsTable" placeholder="ค้นหาอีเมลหรือชื่อผู้ดูแล...">
      </div>
    </div>
  </div>
  <div class="table-scroll">
    <table class="cm-table" id="adminsTable">
      <thead>
        <tr>
          <th>อีเมล Google</th>
          <th>ชื่อ</th>
          <th>เข้าสู่ระบบล่าสุด</th>
          <th style="text-align:right">จัดการ</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($admins as $a): ?>
        <tr>
          <td><strong><?= e($a['email']) ?></strong></td>
          <td><?= e($a['name'] ?: '—') ?></td>
          <td style="font-variant-numeric:tabular-nums"><?= e($a['last_login_at'] ?: 'ยังไม่เคยเข้าสู่ระบบ') ?></td>
          <td style="text-align:right;white-space:nowrap">
            <?php if ((int)$a['id'] !== (int)$admin['id']): ?>
            <form method="post" style="display:inline" data-confirm="ยืนยันการลบสิทธิ์ผู้ดูแลนี้?">
              <?= csrf_field() ?>
              <input type="hidden" name="delete_id" value="<?= (int)$a['id'] ?>">
              <button type="submit" class="btn btn--danger btn--sm">ลบสิทธิ์</button>
            </form>
            <?php else: ?>
              <span class="badge badge--accent">บัญชีปัจจุบัน</span>
            <?php endif; ?>
          </td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</section>

<section class="g-card">
  <div class="g-card__head">
    <div>
      <h2 class="g-card__title">ประวัติการใช้งานย้อนหลัง ๕๐ รายการ</h2>
      <p class="g-card__sub">บันทึกการเพิ่ม แก้ไข และลบข้อมูลในระบบหลังบ้าน</p>
    </div>
    <div class="g-card__tools">
      <div class="adm-searchbox">
        <input type="search" data-filter-table="#logsTable" placeholder="ค้นหาผู้ดูแล การกระทำ หรือรายละเอียด...">
      </div>
    </div>
  </div>
  <div class="table-scroll">
    <table class="cm-table" id="logsTable">
      <thead>
        <tr>
          <th>เวลา</th>
          <th>ผู้ดูแล</th>
          <th>การกระทำ</th>
          <th>รายละเอียด</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($logs as $l): ?>
        <tr>
          <td style="white-space:nowrap;font-variant-numeric:tabular-nums"><?= e($l['created_at']) ?></td>
          <td><?= e($l['admin_email'] ?: '—') ?></td>
          <td><span class="badge"><?= e($l['action'] . ' · ' . $l['entity']) ?></span></td>
          <td><?= e($l['detail']) ?></td>
        </tr>
        <?php endforeach; ?>
        <?php if (!$logs): ?>
        <tr>
          <td colspan="4" style="text-align:center;opacity:.65;padding:24px">ยังไม่มีประวัติการใช้งาน</td>
        </tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</section>

<?php render_admin_footer(); ?>
