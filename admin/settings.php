<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/includes/layout.php';
$admin = require_admin();
$pdo = db();
$ok = $err = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify()) {
        $err = 'CSRF token ไม่ถูกต้อง';
    } else {
        $keys = ['gallery_url', 'ceremony_at', 'live_url', 'contact_phone', 'contact_email', 'facebook_url', 'youtube_url'];
        $stmt = $pdo->prepare(
            'INSERT INTO ' . tbl('settings') . ' (setting_key, setting_value) VALUES (?, ?)
             ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)'
        );
        foreach ($keys as $k) {
            $stmt->execute([$k, trim((string)($_POST[$k] ?? ''))]);
        }
        $stmt->execute(['live_enabled', isset($_POST['live_enabled']) ? '1' : '0']);
        log_activity($admin['id'], $admin['email'], 'update', 'settings', null, 'อัปเดตตั้งค่าทั่วไป');
        $ok = 'บันทึกการตั้งค่าเรียบร้อยแล้ว';
    }
}

$rows = $pdo->query('SELECT setting_key, setting_value FROM ' . tbl('settings'))->fetchAll();
$cfg = [];
foreach ($rows as $r) {
    $cfg[$r['setting_key']] = (string)$r['setting_value'];
}

render_admin_header('ตั้งค่าทั่วไป', 'settings', $admin);
if ($ok) echo '<div class="alert alert-ok">' . e($ok) . '</div>';
if ($err) echo '<div class="alert alert-err">' . e($err) . '</div>';
?>

<section class="panel">
  <h2>ลิงก์ระบบหลัก ไลฟ์สด และข้อมูลติดต่อ</h2>
  <form method="post" class="form-grid">
    <?= csrf_field() ?>
    <div>
      <label class="lbl" for="g_url">URL ระบบแกลเลอรีรูปภาพ (ปุ่มรับรูปภาพ & QR Code)</label>
      <input type="url" id="g_url" name="gallery_url" value="<?= e($cfg['gallery_url'] ?? '') ?>" required>
    </div>
    <div class="form-row">
      <div>
        <label class="lbl" for="c_at">วันเวลาพิธีเปิด (ISO 8601)</label>
        <input type="text" id="c_at" name="ceremony_at" value="<?= e($cfg['ceremony_at'] ?? '2027-04-02T18:30:00+07:00') ?>">
      </div>
      <div style="display:flex;align-items:end;padding-bottom:8px">
        <label><input type="checkbox" name="live_enabled" <?= (($cfg['live_enabled'] ?? '0') === '1') ? 'checked' : '' ?>> เปิดแสดงผลถ่ายทอดสดบนหน้าแรก</label>
      </div>
    </div>
    <div>
      <label class="lbl" for="l_url">ลิงก์ถ่ายทอดสด (YouTube หรือ Facebook Live URL)</label>
      <input type="url" id="l_url" name="live_url" value="<?= e($cfg['live_url'] ?? '') ?>" placeholder="https://www.youtube.com/watch?v=...">
    </div>
    <div class="form-row">
      <div>
        <label class="lbl" for="c_phone">เบอร์โทรติดต่อ</label>
        <input type="text" id="c_phone" name="contact_phone" value="<?= e($cfg['contact_phone'] ?? '') ?>">
      </div>
      <div>
        <label class="lbl" for="c_email">อีเมลติดต่อ</label>
        <input type="email" id="c_email" name="contact_email" value="<?= e($cfg['contact_email'] ?? '') ?>">
      </div>
    </div>
    <div class="form-row">
      <div>
        <label class="lbl" for="fb_url">ลิงก์ Facebook</label>
        <input type="url" id="fb_url" name="facebook_url" value="<?= e($cfg['facebook_url'] ?? '') ?>">
      </div>
      <div>
        <label class="lbl" for="yt_url">ลิงก์ YouTube</label>
        <input type="url" id="yt_url" name="youtube_url" value="<?= e($cfg['youtube_url'] ?? '') ?>">
      </div>
    </div>
    <div><button type="submit" class="btn btn-primary">บันทึกการตั้งค่า</button></div>
  </form>
</section>

<?php render_admin_footer(); ?>
