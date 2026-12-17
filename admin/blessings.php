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

$subtabs = [
    ['label' => 'ข่าวประกาศ',      'href' => base_url('admin/news.php'),      'active' => false],
    ['label' => 'ภาพ Carousel',     'href' => base_url('admin/gallery.php'),   'active' => false],
    ['label' => 'เอกสารดาวน์โหลด', 'href' => base_url('admin/downloads.php'), 'active' => false],
    ['label' => 'คำถวายพระพร',     'href' => base_url('admin/blessings.php'), 'active' => true],
];

$opts = [
    'subtitle' => 'ตรวจสอบและจัดการรายชื่อผู้ร่วมลงนามถวายพระพรชัยมงคล',
    'subtabs'  => $subtabs,
];
if ($ok || $err) {
    $opts['toast'] = ['msg' => $ok ?: $err, 'type' => $ok ? 'ok' : 'err'];
}

render_admin_header('รายการร่วมลงนามถวายพระพร', 'content', $admin, $opts);
?>

<section class="g-card">
  <div class="g-card__head">
    <div>
      <h2 class="g-card__title">ผู้ร่วมลงนามถวายพระพรชัยมงคล</h2>
      <p class="g-card__sub">แสดงล่าสุด <?= e(th_digits(count($rows))) ?> รายการ (สูงสุด ๒๐๐ รายการ)</p>
    </div>
    <div class="g-card__tools">
      <div class="adm-searchbox">
        <input type="search" data-filter-table="#tblBlessings" placeholder="ค้นหาชื่อ สังกัด หรือข้อความ...">
      </div>
    </div>
  </div>
  <div class="table-scroll">
    <table class="cm-table" id="tblBlessings">
      <thead>
        <tr>
          <th>เวลา</th>
          <th>ชื่อ – นามสกุล</th>
          <th>สังกัด</th>
          <th>ข้อความถวายพระพร</th>
          <th>สถานะ</th>
          <th>จัดการ</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($rows as $r): ?>
        <tr>
          <td style="white-space:nowrap"><?= e($r['created_at']) ?></td>
          <td><strong><?= e($r['signer_name']) ?></strong></td>
          <td><?= e($r['affiliation']) ?></td>
          <td><?= e($r['message_text']) ?></td>
          <td>
            <span class="badge <?= $r['is_visible'] ? 'badge--ok' : 'badge--warn' ?>">
              <?= $r['is_visible'] ? 'นับยอด' : 'ซ่อน' ?>
            </span>
          </td>
          <td style="white-space:nowrap">
            <form method="post" style="display:inline">
              <?= csrf_field() ?>
              <input type="hidden" name="toggle_id" value="<?= (int)$r['id'] ?>">
              <button type="submit" class="btn btn--ghost btn--sm"><?= $r['is_visible'] ? 'ซ่อน' : 'แสดง' ?></button>
            </form>
            <form method="post" style="display:inline" data-confirm="ยืนยันการลบรายการนี้?">
              <?= csrf_field() ?>
              <input type="hidden" name="delete_id" value="<?= (int)$r['id'] ?>">
              <button type="submit" class="btn btn--danger btn--sm">ลบ</button>
            </form>
          </td>
        </tr>
        <?php endforeach; ?>
        <?php if (!$rows): ?>
        <tr><td colspan="6" style="text-align:center;color:var(--ink-3)">ยังไม่มีผู้ร่วมลงนามถวายพระพร</td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</section>

<?php render_admin_footer(); ?>
