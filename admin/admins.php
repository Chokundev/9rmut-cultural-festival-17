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

render_admin_header('ผู้ดูแลระบบ & ประวัติการใช้งาน', 'admins', $admin);
if ($ok) echo '<div class="alert alert-ok">' . e($ok) . '</div>';
if ($err) echo '<div class="alert alert-err">' . e($err) . '</div>';
?>

<section class="panel">
  <h2>เพิ่มอีเมล Google ที่มีสิทธิ์เข้าหลังบ้าน (Whitelist)</h2>
  <form method="post" class="form-grid">
    <?= csrf_field() ?>
    <div class="form-row">
      <div>
        <label class="lbl" for="a_email">อีเมล Google *</label>
        <input type="email" id="a_email" name="email" placeholder="name@gmail.com หรือ name@rmutp.ac.th" required>
      </div>
      <div>
        <label class="lbl" for="a_name">ชื่อผู้ดูแล (ไม่บังคับ)</label>
        <input type="text" id="a_name" name="name" placeholder="ชื่อ–นามสกุล">
      </div>
    </div>
    <div><button type="submit" class="btn btn-primary">เพิ่มผู้ดูแล</button></div>
  </form>
</section>

<section class="panel">
  <h2>รายชื่อผู้ดูแลทั้งหมด (สิทธิ์เท่ากัน)</h2>
  <table>
    <thead><tr><th>อีเมล Google</th><th>ชื่อ</th><th>เข้าสู่ระบบล่าสุด</th><th>จัดการ</th></tr></thead>
    <tbody>
      <?php foreach ($admins as $a): ?>
      <tr>
        <td><b><?= e($a['email']) ?></b></td>
        <td><?= e($a['name'] ?: '—') ?></td>
        <td><?= e($a['last_login_at'] ?: 'ยังไม่เคยเข้าสู่ระบบ') ?></td>
        <td>
          <?php if ((int)$a['id'] !== (int)$admin['id']): ?>
          <form method="post" onsubmit="return confirm('ยืนยันการลบสิทธิ์ผู้ดูแลนี้?')">
            <?= csrf_field() ?>
            <input type="hidden" name="delete_id" value="<?= (int)$a['id'] ?>">
            <button type="submit" class="btn btn-danger btn-sm">ลบสิทธิ์</button>
          </form>
          <?php else: ?>
            <span class="pill">บัญชีปัจจุบัน</span>
          <?php endif; ?>
        </td>
      </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</section>

<section class="panel">
  <h2>ประวัติการใช้งานย้อนหลัง ๕๐ รายการ</h2>
  <table>
    <thead><tr><th>เวลา</th><th>ผู้ดูแล</th><th>การกระทำ</th><th>รายละเอียด</th></tr></thead>
    <tbody>
      <?php foreach ($logs as $l): ?>
      <tr>
        <td style="white-space:nowrap"><?= e($l['created_at']) ?></td>
        <td><?= e($l['admin_email'] ?: '—') ?></td>
        <td><span class="pill"><?= e($l['action'] . ' · ' . $l['entity']) ?></span></td>
        <td><?= e($l['detail']) ?></td>
      </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</section>

<?php render_admin_footer(); ?>
