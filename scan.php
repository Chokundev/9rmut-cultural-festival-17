<?php
/**
 * In-App QR Scanner + Serial Number Lookup Fallback (scan.php)
 */

require_once __DIR__ . '/includes/card_service.php';
require_once __DIR__ . '/includes/app_layout.php';

$user = current_user();
$lookupError = '';
$lookupQuery = trim((string)($_GET['lookup'] ?? ''));

if ($lookupQuery !== '') {
    // ค้นหาด้วย qr_token หรือ card_serial
    $stmt = db()->prepare(
        'SELECT qr_token FROM ' . tbl('cards') . '
         WHERE LOWER(qr_token) = LOWER(?) OR LOWER(card_serial) = LOWER(?)
         LIMIT 1'
    );
    $stmt->execute([$lookupQuery, $lookupQuery]);
    $found = $stmt->fetch();
    if ($found && !empty($found['qr_token'])) {
        header('Location: ' . card_url($found['qr_token']));
        exit;
    }
    $lookupError = 'ไม่พบบัตรหมายเลข "' . $lookupQuery . '" ในระบบ กรุณาตรวจสอบอีกครั้ง';
}

render_app_header('สแกน QR Smart Pass', 'scan', $user, [
    'extra_js' => ['assets/js/scanner.js'],
]);
?>

<section class="app-card" style="padding:14px;">
  <div style="position:relative; border-radius:16px; overflow:hidden; background:#140B20; aspect-ratio:4/3; display:grid; place-items:center;">
    <video id="qrVideo" playsinline muted style="width:100%; height:100%; object-fit:cover;"></video>
    <div aria-hidden="true" style="position:absolute; inset:16%; border:2.5px solid rgba(221,183,94,.85); border-radius:18px; box-shadow:0 0 0 9999px rgba(20,11,32,.32); pointer-events:none;"></div>
    <div id="qrCameraMsg" style="position:absolute; bottom:12px; left:12px; right:12px; text-align:center; color:#fff; font-size:.82rem; background:rgba(20,11,32,.72); padding:6px 10px; border-radius:10px;">
      กำลังเปิดกล้องเพื่อสแกน QR บนบัตร Smart Pass...
    </div>
  </div>

  <div style="display:grid; grid-template-columns:repeat(2,minmax(0,1fr)); gap:8px; margin-top:12px;">
    <button type="button" class="app-btn app-btn-tonal app-btn-sm" id="btnSwitchCam">สลับกล้อง</button>
    <button type="button" class="app-btn app-btn-outline app-btn-sm" id="btnRestartCam">เริ่มสแกนใหม่</button>
  </div>
</section>

<section class="app-card">
  <h2 style="font-size:1.04rem; margin-bottom:4px;">ค้นหาด้วยหมายเลขบัตร (Serial / Token)</h2>
  <p class="app-section-sub" style="margin-bottom:12px;">กรณีกล้องไม่พร้อมใช้งาน สามารถพิมพ์รหัสบนบัตร เช่น LD-8K4M2P หรือ QR Token</p>

  <?php if ($lookupError !== ''): ?>
    <div style="padding:10px 12px; border-radius:10px; background:var(--danger-bg); color:var(--danger); font-size:.86rem; margin-bottom:10px;">
      <?= e($lookupError) ?>
    </div>
  <?php endif; ?>

  <form method="get" action="<?= e(base_url('scan.php')) ?>" style="display:flex; gap:8px;">
    <input class="app-input" type="text" name="lookup" value="<?= e($lookupQuery) ?>" placeholder="เช่น LD-8K4M2P หรือ PF-3N9X7Q" required>
    <button type="submit" class="app-btn app-btn-primary" style="flex:none;">เปิดบัตร</button>
  </form>
</section>

<script>
document.addEventListener('DOMContentLoaded', function () {
  var app = window.RMUT_APP;
  var videoEl = document.getElementById('qrVideo');
  var msgEl = document.getElementById('qrCameraMsg');
  var scanner = null;

  function extractToken(rawText) {
    var txt = String(rawText || '').trim();
    if (!txt) return '';
    var mPretty = txt.match(/\/c\/([A-Za-z0-9_-]{4,16})(?:[/?#]|$)/);
    if (mPretty) return mPretty[1];
    var mQuery = txt.match(/[?&]t=([A-Za-z0-9_-]{4,16})(?:&|#|$)/);
    if (mQuery) return mQuery[1];
    if (/^[A-Za-z0-9_-]{4,16}$/.test(txt)) return txt;
    return '';
  }

  function startCam() {
    if (scanner && typeof scanner.stop === 'function') {
      scanner.stop();
    }
    if (typeof window.startQRScanner !== 'function' || !videoEl) {
      if (msgEl) msgEl.textContent = 'ไม่พบโมดูลกล้อง กรุณาใช้ช่องค้นหาหมายเลขบัตรด้านล่าง';
      return;
    }
    if (msgEl) msgEl.textContent = 'เล็งกล้องไปที่ QR Code บนบัตร Smart Pass';
    scanner = window.startQRScanner(
      videoEl,
      function (raw) {
        var token = extractToken(raw);
        if (token) {
          scanner.pause();
          if (msgEl) msgEl.textContent = 'พบบัตร ' + token + ' กำลังเปิด...';
          if (app) app.toast('พบบัตร Smart Pass: ' + token, 'success');
          window.location.href = (app ? app.resolveUrl('card.php?t=' + encodeURIComponent(token)) : ('card.php?t=' + encodeURIComponent(token)));
        } else if (app) {
          app.toast('QR นี้ไม่ใช่บัตร Smart Pass ของงาน', 'error');
        }
      },
      function (err) {
        if (msgEl) {
          msgEl.textContent = (err && err.message) ? err.message : 'ไม่สามารถเปิดกล้องได้ กรุณาใช้ช่องกรอกรหัสบัตรด้านล่าง';
        }
      }
    );
  }

  startCam();

  var swBtn = document.getElementById('btnSwitchCam');
  if (swBtn) {
    swBtn.addEventListener('click', function () {
      if (scanner && typeof scanner.switchCamera === 'function') {
        scanner.switchCamera();
      }
    });
  }
  var rsBtn = document.getElementById('btnRestartCam');
  if (rsBtn) {
    rsBtn.addEventListener('click', startCam);
  }
});
</script>

<?php render_app_footer(); ?>
