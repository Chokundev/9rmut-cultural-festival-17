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

$subtabs = [
    ['label' => 'ตั้งค่าทั่วไป',     'href' => base_url('admin/settings.php'), 'active' => true],
    ['label' => 'ผู้ดูแล & ประวัติ', 'href' => base_url('admin/admins.php'),   'active' => false],
];
$toast = ($ok || $err) ? ['msg' => $ok ?: $err, 'type' => $ok ? 'ok' : 'err'] : null;

render_admin_header('ตั้งค่าทั่วไป', 'settings', $admin, [
    'subtitle' => 'จัดการลิงก์ระบบหลัก การถ่ายทอดสด พิธีเปิด และช่องทางติดต่อประสานงาน',
    'subtabs'  => $subtabs,
    'toast'    => $toast,
]);
?>

<div class="g-card" style="padding:14px 18px;margin-bottom:18px;display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap">
  <span style="font-size:.9rem;opacity:.8">ค้นหารายการตั้งค่าอย่างรวดเร็ว</span>
  <div class="adm-searchbox">
    <input type="search" id="settingsSearch" placeholder="ค้นหาการตั้งค่า เช่น ไลฟ์สด, แกลเลอรี, อีเมล...">
  </div>
</div>

<form method="post" style="display:grid;gap:18px">
  <?= csrf_field() ?>

  <section class="g-card" data-setting-card>
    <div class="g-card__head">
      <div>
        <h2 class="g-card__title">ระบบแกลเลอรี &amp; พิธีเปิดงาน</h2>
        <p class="g-card__sub">กำหนดปลายทางระบบรับรูปภาพและเวลานับถอยหลังพิธีเปิดบนหน้าแรก</p>
      </div>
    </div>
    <div class="list-row" data-setting-row style="display:grid;grid-template-columns:minmax(200px,1fr) minmax(240px,1.4fr);gap:16px;align-items:center">
      <div>
        <label class="field__label" for="g_url">URL ระบบแกลเลอรีรูปภาพ</label>
        <small style="opacity:.7">ใช้กับปุ่มรับรูปภาพ &amp; QR Code บนหน้าเว็บ</small>
      </div>
      <div class="field">
        <input class="field__input" type="url" id="g_url" name="gallery_url" value="<?= e($cfg['gallery_url'] ?? '') ?>" required>
      </div>
    </div>
    <div class="list-row" data-setting-row style="display:grid;grid-template-columns:minmax(200px,1fr) minmax(240px,1.4fr);gap:16px;align-items:center">
      <div>
        <label class="field__label" for="c_at">วันเวลาพิธีเปิด (ISO 8601)</label>
        <small style="opacity:.7">รูปแบบ เช่น 2027-04-02T18:30:00+07:00</small>
      </div>
      <div class="field">
        <input class="field__input" type="text" id="c_at" name="ceremony_at" value="<?= e($cfg['ceremony_at'] ?? '2027-04-02T18:30:00+07:00') ?>" style="font-variant-numeric:tabular-nums">
      </div>
    </div>
  </section>

  <section class="g-card" data-setting-card>
    <div class="g-card__head">
      <div>
        <h2 class="g-card__title">ระบบถ่ายทอดสด (Live Stream)</h2>
        <p class="g-card__sub">ควบคุมการแสดงผลวิดีโอถ่ายทอดสดบนหน้าแรกของเว็บไซต์</p>
      </div>
      <?php if (($cfg['live_enabled'] ?? '0') === '1'): ?>
        <span class="badge badge--ok">กำลังเปิดแสดงผล</span>
      <?php else: ?>
        <span class="badge">ปิดอยู่</span>
      <?php endif; ?>
    </div>
    <div class="list-row" data-setting-row style="display:flex;align-items:center;justify-content:space-between;gap:16px">
      <div>
        <strong style="display:block;font-size:.94rem">เปิดแสดงผลถ่ายทอดสดบนหน้าแรก</strong>
        <small style="opacity:.7">เมื่อเปิดใช้งาน แถบถ่ายทอดสดจะปรากฏบนหน้าแรกทันที</small>
      </div>
      <label class="toggle" aria-label="เปิดแสดงผลถ่ายทอดสดบนหน้าแรก">
        <input type="checkbox" name="live_enabled" <?= (($cfg['live_enabled'] ?? '0') === '1') ? 'checked' : '' ?>>
        <span class="toggle__track"></span>
      </label>
    </div>
    <div class="list-row" data-setting-row style="display:grid;grid-template-columns:minmax(200px,1fr) minmax(240px,1.4fr);gap:16px;align-items:center">
      <div>
        <label class="field__label" for="l_url">ลิงก์ถ่ายทอดสด</label>
        <small style="opacity:.7">รองรับ YouTube Live หรือ Facebook Live URL</small>
      </div>
      <div class="field">
        <input class="field__input" type="url" id="l_url" name="live_url" value="<?= e($cfg['live_url'] ?? '') ?>" placeholder="https://www.youtube.com/watch?v=...">
      </div>
    </div>
  </section>

  <section class="g-card" data-setting-card>
    <div class="g-card__head">
      <div>
        <h2 class="g-card__title">ช่องทางติดต่อ &amp; โซเชียลมีเดีย</h2>
        <p class="g-card__sub">แสดงในส่วนท้ายเว็บไซต์และหน้าติดต่อประสานงาน</p>
      </div>
    </div>
    <div class="list-row" data-setting-row style="display:grid;grid-template-columns:minmax(200px,1fr) minmax(240px,1.4fr);gap:16px;align-items:center">
      <div>
        <label class="field__label" for="c_phone">เบอร์โทรติดต่อ</label>
        <small style="opacity:.7">หมายเลขโทรศัพท์กองอำนวยการงาน</small>
      </div>
      <div class="field">
        <input class="field__input" type="text" id="c_phone" name="contact_phone" value="<?= e($cfg['contact_phone'] ?? '') ?>" style="font-variant-numeric:tabular-nums">
      </div>
    </div>
    <div class="list-row" data-setting-row style="display:grid;grid-template-columns:minmax(200px,1fr) minmax(240px,1.4fr);gap:16px;align-items:center">
      <div>
        <label class="field__label" for="c_email">อีเมลติดต่อ</label>
        <small style="opacity:.7">อีเมลทางการสำหรับประสานงาน</small>
      </div>
      <div class="field">
        <input class="field__input" type="email" id="c_email" name="contact_email" value="<?= e($cfg['contact_email'] ?? '') ?>">
      </div>
    </div>
    <div class="list-row" data-setting-row style="display:grid;grid-template-columns:minmax(200px,1fr) minmax(240px,1.4fr);gap:16px;align-items:center">
      <div>
        <label class="field__label" for="fb_url">ลิงก์ Facebook</label>
        <small style="opacity:.7">เพจประชาสัมพันธ์อย่างเป็นทางการ</small>
      </div>
      <div class="field">
        <input class="field__input" type="url" id="fb_url" name="facebook_url" value="<?= e($cfg['facebook_url'] ?? '') ?>">
      </div>
    </div>
    <div class="list-row" data-setting-row style="display:grid;grid-template-columns:minmax(200px,1fr) minmax(240px,1.4fr);gap:16px;align-items:center">
      <div>
        <label class="field__label" for="yt_url">ลิงก์ YouTube</label>
        <small style="opacity:.7">ช่องวิดีโอและบันทึกการแสดง</small>
      </div>
      <div class="field">
        <input class="field__input" type="url" id="yt_url" name="youtube_url" value="<?= e($cfg['youtube_url'] ?? '') ?>">
      </div>
    </div>
  </section>

  <div style="display:flex;justify-content:flex-end">
    <button type="submit" class="btn btn--accent">บันทึกการตั้งค่าทั้งหมด</button>
  </div>
</form>

<script>
(function(){
  var inp = document.getElementById('settingsSearch');
  if (!inp) return;
  inp.addEventListener('input', function(){
    var q = inp.value.trim().toLowerCase();
    document.querySelectorAll('[data-setting-card]').forEach(function(card){
      var visible = 0;
      card.querySelectorAll('[data-setting-row]').forEach(function(row){
        var match = !q || row.textContent.toLowerCase().indexOf(q) !== -1;
        row.style.display = match ? '' : 'none';
        if (match) visible++;
      });
      card.style.display = visible > 0 ? '' : 'none';
    });
  });
})();
</script>

<?php render_admin_footer(); ?>
