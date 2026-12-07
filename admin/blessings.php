<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/includes/layout.php';
$admin = require_admin();
$pdo = db();
$ok = $err = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify()) {
        $err = 'CSRF token ไม่ถูกต้อง';
    } elseif (isset($_POST['toggle_id'])) {
        $id = (int)$_POST['toggle_id'];
        $pdo->prepare('UPDATE ' . tbl('royal_blessings') . ' SET is_visible = 1 - is_visible WHERE id = ?')->execute([$id]);
        log_activity($admin['id'], $admin['email'], 'toggle', 'blessing', $id, 'สลับสถานะการแสดงผลคำถวายพระพร ID ' . $id);
        $ok = 'อัปเดตสถานะเรียบร้อยแล้ว';
    } elseif (isset($_POST['delete_id'])) {
        $id = (int)$_POST['delete_id'];
        $pdo->prepare('DELETE FROM ' . tbl('royal_blessings') . ' WHERE id = ?')->execute([$id]);
        log_activity($admin['id'], $admin['email'], 'delete', 'blessing', $id, 'ลบคำถวายพระพร ID ' . $id);
        $ok = 'ลบรายการเรียบร้อยแล้ว';
    }
}

$rows = $pdo->query('SELECT * FROM ' . tbl('royal_blessings') . ' ORDER BY id DESC LIMIT 200')->fetchAll();

render_admin_header('รายการร่วมลงนามถวายพระพร', 'blessings', $admin);
if ($ok) echo '<div class="alert alert-ok">' . e($ok) . '</div>';
if ($err) echo '<div class="alert alert-err">' . e($err) . '</div>';
?>

<section class="panel">
  <h2>ผู้ร่วมลงนามถวายพระพรชัยมงคล (ล่าสุด ๒๐๐ รายการ)</h2>
  <table>
    <thead><tr><th>เวลา</th><th>ชื่อ – นามสกุล</th><th>สังกัด</th><th>ข้อความถวายพระพร</th><th>สถานะ</th><th>จัดการ</th></tr></thead>
    <tbody>
      <?php foreach ($rows as $r): ?>
      <tr>
        <td style="white-space:nowrap"><?= e($r['created_at']) ?></td>
        <td><b><?= e($r['signer_name']) ?></b></td>
        <td><?= e($r['affiliation']) ?></td>
        <td><?= e($r['message_text']) ?></td>
        <td><span class="pill"><?= $r['is_visible'] ? 'นับยอด' : 'ซ่อน' ?></span></td>
        <td style="white-space:nowrap">
          <form method="post" style="display:inline">
            <?= csrf_field() ?>
            <input type="hidden" name="toggle_id" value="<?= (int)$r['id'] ?>">
            <button type="submit" class="btn btn-tonal btn-sm"><?= $r['is_visible'] ? 'ซ่อน' : 'แสดง' ?></button>
          </form>
          <form method="post" style="display:inline" onsubmit="return confirm('ยืนยันการลบรายการนี้?')">
            <?= csrf_field() ?>
            <input type="hidden" name="delete_id" value="<?= (int)$r['id'] ?>">
            <button type="submit" class="btn btn-danger btn-sm">ลบ</button>
          </form>
        </td>
      </tr>
      <?php endforeach; ?>
      <?php if (!$rows): ?><tr><td colspan="6">ยังไม่มีผู้ร่วมลงนามถวายพระพร</td></tr><?php endif; ?>
    </tbody>
  </table>
</section>

<?php render_admin_footer(); ?>
