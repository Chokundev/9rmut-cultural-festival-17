<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/includes/layout.php';
$admin = require_admin();
$pdo = db();

$counts = [
    'news'      => (int)$pdo->query('SELECT COUNT(*) FROM ' . tbl('news'))->fetchColumn(),
    'downloads' => (int)$pdo->query('SELECT COUNT(*) FROM ' . tbl('downloads'))->fetchColumn(),
    'items'     => (int)$pdo->query('SELECT COUNT(*) FROM ' . tbl('schedule_items'))->fetchColumn(),
    'blessings' => (int)$pdo->query('SELECT COUNT(*) FROM ' . tbl('royal_blessings') . ' WHERE is_visible = 1')->fetchColumn(),
];

$logs = $pdo->query('SELECT * FROM ' . tbl('activity_logs') . ' ORDER BY id DESC LIMIT 12')->fetchAll();

render_admin_header('ภาพรวมระบบ', 'dashboard', $admin);
?>

<div class="grid-stats">
  <div class="stat"><span>ข่าวประกาศทั้งหมด</span><b><?= e(th_digits($counts['news'])) ?></b></div>
  <div class="stat"><span>เอกสารดาวน์โหลด</span><b><?= e(th_digits($counts['downloads'])) ?></b></div>
  <div class="stat"><span>รายการกำหนดการ</span><b><?= e(th_digits($counts['items'])) ?></b></div>
  <div class="stat"><span>ผู้ร่วมลงนามถวายพระพร</span><b><?= e(th_digits($counts['blessings'])) ?></b></div>
</div>

<section class="panel">
  <h2>ประวัติการใช้งานล่าสุด</h2>
  <table>
    <thead><tr><th>เวลา</th><th>ผู้ดูแล</th><th>การกระทำ</th><th>รายละเอียด</th></tr></thead>
    <tbody>
      <?php foreach ($logs as $l): ?>
      <tr>
        <td><?= e($l['created_at']) ?></td>
        <td><?= e($l['admin_email'] ?: '—') ?></td>
        <td><span class="pill"><?= e($l['action'] . ' · ' . $l['entity']) ?></span></td>
        <td><?= e($l['detail']) ?></td>
      </tr>
      <?php endforeach; ?>
      <?php if (!$logs): ?><tr><td colspan="4">ยังไม่มีประวัติการใช้งาน</td></tr><?php endif; ?>
    </tbody>
  </table>
</section>

<?php render_admin_footer(); ?>
