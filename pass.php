<?php
/**
 * My Pass Dashboard (pass.php)
 * Foil ID Card, QR Fullscreen Modal, Edit Profile + Privacy Toggle,
 * My Connections, Vibe Tags & Friendship Notes (Hide/Unhide), Today's Schedule
 */

require_once __DIR__ . '/includes/card_service.php';
require_once __DIR__ . '/includes/app_layout.php';

$user = current_user();
$isDev = is_participant_dev_mode();
$fb = app_config()['firebase'] ?? [];
$hasFirebase = !empty($fb['api_key']) && !empty($fb['auth_domain']) && !empty($fb['project_id']);

$activeRoles = ['LEADER', 'PERFORMER', 'STAFF', 'ADMIN'];
$hasActiveCard = $user && in_array($user['role'] ?? '', $activeRoles, true) && !empty($user['active_qr_token']);

$roleLabels = [
    'LEADER'    => 'ตัวแทน / ผู้นำนักศึกษา',
    'PERFORMER' => 'นักแสดง / ผู้เข้าร่วม',
    'STAFF'     => 'สตาฟเจ้าภาพ',
    'ADMIN'     => 'ผู้ดูแลระบบ',
    'GUEST'     => 'ผู้เยี่ยมชม',
];

// โหลดกำหนดการวันนี้ (หรือวันถัดไปที่ใกล้ที่สุด)
$todayScheduleDay = db()->query(
    'SELECT * FROM ' . tbl('schedule_days') . ' WHERE event_date >= CURDATE() ORDER BY event_date ASC LIMIT 1'
)->fetch();
if (!$todayScheduleDay) {
    $todayScheduleDay = db()->query(
        'SELECT * FROM ' . tbl('schedule_days') . ' ORDER BY event_date ASC LIMIT 1'
    )->fetch();
}
$todayScheduleItems = [];
if ($todayScheduleDay) {
    $sStmt = db()->prepare(
        'SELECT start_time, end_time, title, venue, is_key FROM ' . tbl('schedule_items') . ' WHERE day_id = ? ORDER BY start_time ASC, sort_order ASC LIMIT 6'
    );
    $sStmt->execute([(int)$todayScheduleDay['id']]);
    $todayScheduleItems = $sStmt->fetchAll();
}

$stampCount = 0;
$connCount  = 0;
$connections = [];
$receivedNotes = [];
$vibeTags = [];
$userVibeSlugs = [];
$userSocial = [];

if ($user && $hasActiveCard) {
    $uid = (int)$user['id'];

    $stStmt = db()->prepare('SELECT COUNT(*) FROM ' . tbl('user_stamps') . ' WHERE user_id = ?');
    $stStmt->execute([$uid]);
    $stampCount = (int)$stStmt->fetchColumn();

    $cStmt = db()->prepare(
        'SELECT conn.scanned_at,
                u.id AS friend_id, u.nickname, u.full_name, u.avatar_url, u.role,
                uni.short_name AS uni_name, uni.color_hex AS uni_color,
                c.qr_token AS friend_qr_token
         FROM ' . tbl('connections') . ' conn
         JOIN ' . tbl('users') . ' u ON u.id = conn.target_user_id
         LEFT JOIN ' . tbl('universities') . ' uni ON uni.id = u.university_id
         LEFT JOIN ' . tbl('cards') . ' c ON c.claimed_by_user_id = u.id AND c.status = "ACTIVE"
         WHERE conn.scanner_user_id = ?
         ORDER BY conn.scanned_at DESC
         LIMIT 30'
    );
    $cStmt->execute([$uid]);
    $connections = $cStmt->fetchAll();
    $connCount = count($connections);

    $nStmt = db()->prepare(
        'SELECT fn.id, fn.note_text, fn.is_visible, fn.created_at,
                u.nickname AS author_nickname, uni.short_name AS author_uni
         FROM ' . tbl('friendship_notes') . ' fn
         JOIN ' . tbl('users') . ' u ON u.id = fn.author_user_id
         LEFT JOIN ' . tbl('universities') . ' uni ON uni.id = u.university_id
         WHERE fn.target_user_id = ?
         ORDER BY fn.created_at DESC
         LIMIT 30'
    );
    $nStmt->execute([$uid]);
    $receivedNotes = $nStmt->fetchAll();

    $vibeTags = db()->query(
        'SELECT slug, label_th, emoji FROM ' . tbl('vibe_tags') . ' WHERE is_active = 1 ORDER BY sort_order ASC'
    )->fetchAll();

    if (!empty($user['vibe_tags_json'])) {
        $decV = json_decode((string)$user['vibe_tags_json'], true);
        if (is_array($decV)) {
            $userVibeSlugs = $decV;
        }
    }
    if (!empty($user['social_json'])) {
        $decS = json_decode((string)$user['social_json'], true);
        if (is_array($decS)) {
            $userSocial = $decS;
        }
    }
}

render_app_header('My Pass', 'pass', $user);
?>

<?php if (!$user || !$hasActiveCard): ?>
  <section class="foil-card" style="--rmut-color:#4E2C70; margin-bottom:14px;">
    <div class="foil-card-top">
      <div class="foil-card-brand">
        <img src="<?= e(base_url('assets/img/temp/emblem.webp')) ?>" alt="">
        <span>๙ ราชมงคลร่วมใจฯ ครั้งที่ ๑๗</span>
      </div>
      <span class="role-badge">Smart Pass</span>
    </div>
    <div style="margin-top:14px;">
      <h2 style="color:#fff; font-size:1.2rem; margin-bottom:6px;">
        <?= $user ? 'ยังไม่ได้ผูกบัตร Smart Pass' : 'ยินดีต้อนรับสู่ RMUT17 Smart Pass' ?>
      </h2>
      <p style="font-size:.88rem; color:rgba(255,255,255,.86);">
        สแกน QR Code บนบัตร AD Card ของคุณเพื่อเปิดใช้งานบัตร สะสมตราประทับ ๙ มทร. และปลดล็อกกรอบ Photobooth
      </p>
    </div>
  </section>

  <section class="app-card" style="margin-bottom:14px;">
    <div style="display:flex; flex-direction:column; gap:10px;">
      <a href="<?= e(base_url('scan.php')) ?>" class="app-btn app-btn-gold app-btn-block">สแกน QR บนบัตรเพื่อเปิดใช้งาน</a>
      <?php if (!$user && $hasFirebase): ?>
        <button type="button" class="app-btn app-btn-primary app-btn-block" id="passGoogleSignIn">เข้าสู่ระบบด้วย Google</button>
      <?php endif; ?>
      <?php if ($user): ?>
        <div style="display:flex; align-items:center; justify-content:space-between; gap:8px; padding-top:8px; border-top:1px dashed var(--hairline);">
          <span class="app-section-sub">เข้าสู่ระบบในชื่อ: <strong><?= e($user['email']) ?></strong></span>
          <button type="button" class="app-btn app-btn-outline app-btn-sm" id="passLogoutBtn">ออกจากระบบ</button>
        </div>
      <?php endif; ?>
    </div>

    <?php if ($isDev): ?>
      <?php
        $devCards = db()->query(
            'SELECT qr_token, card_serial, assigned_role, card_type, status
             FROM ' . tbl('cards') . "
             WHERE status IN ('UNCLAIMED', 'PRE_ASSIGNED')
             ORDER BY id ASC
             LIMIT 4"
        )->fetchAll();
      ?>
      <?php if ($devCards): ?>
        <div style="margin-top:14px; padding-top:14px; border-top:1px dashed var(--hairline);">
          <p class="app-section-sub" style="margin-bottom:8px;"><strong>Localhost Dev Mode</strong> · ทดลองสแกนบัตรที่พร้อมเคลม:</p>
          <div style="display:grid; grid-template-columns:repeat(2,minmax(0,1fr)); gap:8px;">
            <?php foreach ($devCards as $dc): ?>
              <?php
                $lbl = ($dc['card_serial'] ?: $dc['qr_token']) . ' (' . ($dc['card_type'] === 'SPARE' ? 'Spare' : $dc['assigned_role']) . ($dc['status'] === 'PRE_ASSIGNED' ? ' · 1234' : '') . ')';
              ?>
              <a href="<?= e(card_url((string)$dc['qr_token'])) ?>" class="app-btn app-btn-tonal app-btn-sm"><?= e($lbl) ?></a>
            <?php endforeach; ?>
          </div>
        </div>
      <?php endif; ?>
    <?php endif; ?>
  </section>

<?php else: ?>
  <?php
    $cardShareUrl = card_qr_url((string)$user['active_qr_token']);
    $uniColor = $user['university_color'] ?: '#4E2C70';
  ?>

  <!-- Foil ID Card -->
  <section class="foil-card" style="--rmut-color: <?= e($uniColor) ?>;">
    <div class="foil-card-top">
      <div class="foil-card-brand">
        <img src="<?= e(base_url('assets/img/temp/emblem.webp')) ?>" alt="">
        <span>๙ ราชมงคลร่วมใจฯ ครั้งที่ ๑๗</span>
      </div>
      <span class="role-badge <?= $user['role'] === 'LEADER' ? 'is-vip' : ($user['role'] === 'STAFF' ? 'is-staff' : '') ?>">
        <?= e($roleLabels[$user['role']] ?? $user['role']) ?>
      </span>
    </div>

    <div class="foil-card-body">
      <div class="foil-avatar">
        <?php if (!empty($user['avatar_url'])): ?>
          <img src="<?= e($user['avatar_url']) ?>" alt="<?= e($user['nickname']) ?>" referrerpolicy="no-referrer">
        <?php else: ?>
          <span><?= e(mb_substr($user['nickname'] ?: ($user['full_name'] ?: 'R'), 0, 1)) ?></span>
        <?php endif; ?>
      </div>
      <div class="foil-meta">
        <div class="foil-name"><?= e($user['nickname'] ?: $user['full_name']) ?></div>
        <div style="font-size:.86rem; color:rgba(255,255,255,.88);"><?= e($user['full_name']) ?></div>
        <div class="foil-rmut">
          <span class="foil-rmut-dot"></span>
          <span><?= e($user['university_short_name'] ?: '๙ มทร.') ?></span>
        </div>
        <div class="foil-code">
          <?= e($user['active_card_serial'] ?: $user['active_qr_token']) ?>
          <?= !empty($user['faculty']) ? ' · ' . e($user['faculty']) : '' ?>
        </div>
      </div>
    </div>

    <div class="foil-card-footer">
      <div>
        <div style="font-size:.76rem; color:var(--gold-pale);">แตะ QR เพื่อขยายให้เพื่อนสแกน</div>
        <div style="font-size:.8rem; color:rgba(255,255,255,.82);">
          ตราประทับ <?= th_digits($stampCount) ?>/๙ · เพื่อน <?= th_digits($connCount) ?> คน
        </div>
      </div>
      <button type="button" class="foil-qr-thumb" id="btnOpenQrModal" aria-label="ขยาย QR Code บัตรของฉัน">
        <canvas id="passQrThumb" width="58" height="58"></canvas>
      </button>
    </div>
  </section>

  <!-- Quick Actions -->
  <div style="display:grid; grid-template-columns:repeat(3,minmax(0,1fr)); gap:8px; margin-top:12px;">
    <button type="button" class="app-btn app-btn-tonal app-btn-sm" id="btnShowQrFullscreen">ขยาย QR</button>
    <a href="<?= e(base_url('stamps.php')) ?>" class="app-btn app-btn-tonal app-btn-sm">ตราประทับ (<?= th_digits($stampCount) ?>/๙)</a>
    <button type="button" class="app-btn app-btn-outline app-btn-sm" id="passLogoutBtn">ออกจากระบบ</button>
  </div>

  <!-- Sub Tabs -->
  <div class="app-tabs" style="margin-top:14px;" role="tablist">
    <button type="button" class="app-tab-btn is-active" data-pass-tab="overview">ภาพรวม & มิตรภาพ</button>
    <button type="button" class="app-tab-btn" data-pass-tab="friends">เพื่อน (<?= th_digits($connCount) ?>)</button>
    <button type="button" class="app-tab-btn" data-pass-tab="profile">แก้ไขโปรไฟล์</button>
  </div>

  <!-- Tab 1: Overview (Notes + Today's Schedule) -->
  <div id="passTabOverview">
    <section class="app-card">
      <div style="display:flex; align-items:center; justify-content:space-between; margin-bottom:10px;">
        <h2 style="font-size:1.04rem;">บันทึกมิตรภาพที่ได้รับ (<?= th_digits(count($receivedNotes)) ?>)</h2>
        <span class="app-section-sub">ซ่อน/แสดงได้</span>
      </div>
      <?php if (empty($receivedNotes)): ?>
        <div class="app-empty">ยังไม่มีบันทึกมิตรภาพ ให้เพื่อนสแกน QR ของคุณเพื่อฝากข้อความ!</div>
      <?php else: ?>
        <div style="display:flex; flex-direction:column; gap:8px;">
          <?php foreach ($receivedNotes as $fn): ?>
            <?php $vis = (int)$fn['is_visible'] === 1; ?>
            <div style="display:flex; align-items:flex-start; justify-content:space-between; gap:10px; padding:10px 12px; border-radius:12px; background:<?= $vis ? 'var(--cream)' : '#f3f3f3' ?>; opacity:<?= $vis ? '1' : '.7' ?>;" data-note-row="<?= (int)$fn['id'] ?>">
              <div style="min-width:0;">
                <div style="font-size:.92rem; color:var(--ink);"><?= e($fn['note_text']) ?></div>
                <div class="app-section-sub" style="margin-top:3px;">
                  จาก <strong><?= e($fn['author_nickname']) ?></strong>
                  <?= !empty($fn['author_uni']) ? '· ' . e($fn['author_uni']) : '' ?>
                </div>
              </div>
              <button type="button" class="app-btn app-btn-outline app-btn-sm" style="min-height:36px; padding:0 10px; font-size:.78rem; flex:none;"
                      data-toggle-note="<?= (int)$fn['id'] ?>">
                <?= $vis ? 'ซ่อน' : 'แสดง' ?>
              </button>
            </div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </section>

    <section class="app-card">
      <div style="display:flex; align-items:center; justify-content:space-between; margin-bottom:10px;">
        <h2 style="font-size:1.04rem;">กำหนดการวันนี้</h2>
        <?php if ($todayScheduleDay): ?>
          <span class="app-section-sub"><?= e($todayScheduleDay['day_num_th'] . ' ' . $todayScheduleDay['month_th']) ?></span>
        <?php endif; ?>
      </div>
      <?php if (empty($todayScheduleItems)): ?>
        <div class="app-empty">ยังไม่มีรายการกำหนดการ</div>
      <?php else: ?>
        <div style="display:flex; flex-direction:column; gap:8px;">
          <?php foreach ($todayScheduleItems as $it): ?>
            <div style="display:flex; gap:10px; padding:8px 10px; border-radius:10px; background:<?= !empty($it['is_key']) ? 'var(--purple-soft)' : 'var(--ivory)' ?>;">
              <div style="font-size:.82rem; font-weight:700; color:var(--purple); white-space:nowrap;">
                <?= e(th_time($it['start_time'])) ?>–<?= e(th_time($it['end_time'])) ?>
              </div>
              <div style="min-width:0;">
                <div style="font-size:.88rem; font-weight:600; color:var(--ink);"><?= e($it['title']) ?></div>
                <?php if (!empty($it['venue'])): ?>
                  <div class="app-section-sub"><?= e($it['venue']) ?></div>
                <?php endif; ?>
              </div>
            </div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </section>
  </div>

  <!-- Tab 2: My Connections -->
  <div id="passTabFriends" hidden>
    <section class="app-card">
      <h2 style="font-size:1.04rem; margin-bottom:10px;">เพื่อนที่สแกนเชื่อมต่อแล้ว (<?= th_digits($connCount) ?>)</h2>
      <?php if (empty($connections)): ?>
        <div class="app-empty">
          ยังไม่มีรายชื่อเพื่อน<br>
          <a href="<?= e(base_url('scan.php')) ?>" class="app-btn app-btn-primary app-btn-sm" style="margin-top:10px;">สแกน QR เพื่อนเลย</a>
        </div>
      <?php else: ?>
        <div style="display:flex; flex-direction:column; gap:8px;">
          <?php foreach ($connections as $fr): ?>
            <a href="<?= !empty($fr['friend_qr_token']) ? e(card_url($fr['friend_qr_token'])) : '#' ?>"
               style="display:flex; align-items:center; justify-content:space-between; gap:10px; padding:10px 12px; border-radius:12px; text-decoration:none; background:var(--ivory);">
              <div style="display:flex; align-items:center; gap:10px; min-width:0;">
                <div class="app-avatar-btn" style="border-color:<?= e($fr['uni_color'] ?: 'var(--gold-light)') ?>;">
                  <?php if (!empty($fr['avatar_url'])): ?>
                    <img src="<?= e($fr['avatar_url']) ?>" alt="" referrerpolicy="no-referrer">
                  <?php else: ?>
                    <span><?= e(mb_substr($fr['nickname'] ?: 'F', 0, 1)) ?></span>
                  <?php endif; ?>
                </div>
                <div style="min-width:0;">
                  <div style="font-weight:600; color:var(--purple-ink); white-space:nowrap; overflow:hidden; text-overflow:ellipsis;">
                    <?= e($fr['nickname'] ?: $fr['full_name']) ?>
                  </div>
                  <div class="app-section-sub"><?= e($fr['uni_name'] ?: '๙ มทร.') ?></div>
                </div>
              </div>
              <span class="app-section-sub">ดูบัตร →</span>
            </a>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </section>
  </div>

  <!-- Tab 3: Edit Profile + Privacy Toggle -->
  <div id="passTabProfile" hidden>
    <section class="app-card">
      <h2 style="font-size:1.04rem; margin-bottom:12px;">แก้ไขข้อมูลบัตร & ความเป็นส่วนตัว (PDPA)</h2>
      <form id="editProfileForm">
        <div class="app-field">
          <label class="app-label" for="profNickname">ชื่อเล่น *</label>
          <input class="app-input" id="profNickname" name="nickname" type="text" maxlength="80" required value="<?= e($user['nickname']) ?>">
        </div>
        <div class="app-field">
          <label class="app-label" for="profFullName">ชื่อ–นามสกุล *</label>
          <input class="app-input" id="profFullName" name="full_name" type="text" maxlength="160" required value="<?= e($user['full_name']) ?>">
        </div>
        <div class="app-field">
          <label class="app-label" for="profFaculty">คณะ / ฝ่าย / ชุดการแสดง</label>
          <input class="app-input" id="profFaculty" name="department_title" type="text" maxlength="160" value="<?= e($user['faculty'] ?? '') ?>">
        </div>
        <div class="app-field">
          <label class="app-label" for="profBio">แนะนำตัวสั้นๆ / ตำแหน่งการแสดง</label>
          <textarea class="app-textarea" id="profBio" name="performer_meta" maxlength="300"><?= e($user['bio'] ?? '') ?></textarea>
        </div>

        <div class="app-field">
          <span class="app-label">Vibe Tags ประจำตัว (เลือกได้สูงสุด ๕ รายการ)</span>
          <div class="vibe-chips">
            <?php foreach ($vibeTags as $vt): ?>
              <?php $picked = in_array($vt['slug'], $userVibeSlugs, true); ?>
              <button type="button" class="vibe-chip <?= $picked ? 'is-selected' : '' ?>" data-prof-vibe="<?= e($vt['slug']) ?>">
                <span><?= e($vt['emoji']) ?></span>
                <span><?= e($vt['label_th']) ?></span>
              </button>
            <?php endforeach; ?>
          </div>
        </div>

        <div class="app-field">
          <label class="app-label" for="profLine">LINE ID</label>
          <input class="app-input" id="profLine" name="social_line" type="text" maxlength="80" value="<?= e($userSocial['line'] ?? '') ?>">
        </div>
        <div class="app-field">
          <label class="app-label" for="profIg">Instagram</label>
          <input class="app-input" id="profIg" name="social_instagram" type="text" maxlength="80" value="<?= e($userSocial['instagram'] ?? '') ?>">
        </div>
        <div class="app-field">
          <label class="app-label" for="profFb">Facebook</label>
          <input class="app-input" id="profFb" name="social_facebook" type="text" maxlength="120" value="<?= e($userSocial['facebook'] ?? '') ?>">
        </div>

        <label style="display:flex; align-items:center; gap:10px; padding:12px; background:var(--cream); border-radius:12px; margin-bottom:14px; cursor:pointer;">
          <input type="checkbox" id="profPublicContact" name="is_public_contact" value="1" <?= (int)($user['is_public_contact'] ?? 1) === 1 ? 'checked' : '' ?> style="width:20px; height:20px; accent-color:var(--purple);">
          <span style="font-size:.86rem;">แสดงช่องทางโซเชียลให้เพื่อนที่สแกน QR เห็น (PDPA)</span>
        </label>

        <button type="submit" class="app-btn app-btn-primary app-btn-block" id="btnSaveProfile">บันทึกการเปลี่ยนแปลง</button>
      </form>
    </section>
  </div>
<?php endif; ?>

<script>
document.addEventListener('DOMContentLoaded', function () {
  var app = window.RMUT_APP;
  if (!app) return;

  // Render QR Thumb + Fullscreen Modal
  var cardShareUrl = <?= json_encode($hasActiveCard ? $cardShareUrl : '', JSON_UNESCAPED_SLASHES) ?>;
  var qrThumb = document.getElementById('passQrThumb');
  if (qrThumb && cardShareUrl && typeof window.renderQRCode === 'function') {
    window.renderQRCode(qrThumb, cardShareUrl, { size: 58, margin: 1 });
  }

  function openQrModal() {
    if (!cardShareUrl) return;
    var wrap = document.createElement('div');
    wrap.className = 'qr-modal-box';
    var frame = document.createElement('div');
    frame.className = 'qr-canvas-frame';
    var canvas = document.createElement('canvas');
    frame.appendChild(canvas);
    wrap.appendChild(frame);

    var hint = document.createElement('p');
    hint.className = 'app-section-sub';
    hint.textContent = 'ให้เพื่อนสแกน QR เพื่อแลกนามบัตรและสะสมตราประทับ';
    wrap.appendChild(hint);

    var copyBtn = document.createElement('button');
    copyBtn.type = 'button';
    copyBtn.className = 'app-btn app-btn-tonal app-btn-block';
    copyBtn.textContent = 'คัดลอกลิงก์บัตร Smart Pass';
    copyBtn.addEventListener('click', function () {
      app.copyText(cardShareUrl, 'คัดลอกลิงก์บัตรแล้ว');
    });
    wrap.appendChild(copyBtn);

    app.openModal({ title: 'QR Smart Pass ของฉัน', node: wrap });
    if (typeof window.renderQRCode === 'function') {
      window.renderQRCode(canvas, cardShareUrl, { size: 220, margin: 2 });
    }
  }

  var btnQr1 = document.getElementById('btnOpenQrModal');
  var btnQr2 = document.getElementById('btnShowQrFullscreen');
  if (btnQr1) btnQr1.addEventListener('click', openQrModal);
  if (btnQr2) btnQr2.addEventListener('click', openQrModal);

  // Google Sign-In & Logout
  var gBtn = document.getElementById('passGoogleSignIn');
  if (gBtn) {
    gBtn.addEventListener('click', function () {
      gBtn.disabled = true;
      app.signInWithGoogle('api/auth_user.php').then(function (res) {
        if (res && res.ok) window.location.reload();
        else { app.toast((res && res.error) || 'เข้าสู่ระบบไม่สำเร็จ', 'error'); gBtn.disabled = false; }
      }).catch(function () { gBtn.disabled = false; });
    });
  }

  var logoutBtn = document.getElementById('passLogoutBtn');
  if (logoutBtn) {
    logoutBtn.addEventListener('click', function () {
      logoutBtn.disabled = true;
      app.apiPost('api/auth_logout.php', { action: 'logout' }).then(function (res) {
        if (res && res.ok) {
          if (window.firebase && firebase.auth) {
            try { firebase.auth().signOut(); } catch (e) {}
          }
          window.location.reload();
        } else {
          app.toast((res && res.error) || 'ออกจากระบบไม่สำเร็จ', 'error');
          logoutBtn.disabled = false;
        }
      }).catch(function () {
        app.toast('เชื่อมต่อไม่สำเร็จ กรุณาลองใหม่', 'error');
        logoutBtn.disabled = false;
      });
    });
  }

  // Sub tabs
  var tabPanels = {
    overview: document.getElementById('passTabOverview'),
    friends: document.getElementById('passTabFriends'),
    profile: document.getElementById('passTabProfile')
  };
  document.querySelectorAll('[data-pass-tab]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var t = btn.getAttribute('data-pass-tab');
      document.querySelectorAll('[data-pass-tab]').forEach(function (b) { b.classList.remove('is-active'); });
      btn.classList.add('is-active');
      Object.keys(tabPanels).forEach(function (k) {
        if (tabPanels[k]) tabPanels[k].hidden = (k !== t);
      });
    });
  });

  // Hide / Unhide friendship note
  document.querySelectorAll('[data-toggle-note]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var noteId = Number(btn.getAttribute('data-toggle-note'));
      btn.disabled = true;
      app.apiPost('api/friendship_note.php', { action: 'toggle_hide', note_id: noteId }).then(function (res) {
        btn.disabled = false;
        if (res && res.ok) {
          var vis = Number(res.is_visible) === 1;
          btn.textContent = vis ? 'ซ่อน' : 'แสดง';
          var row = document.querySelector('[data-note-row="' + noteId + '"]');
          if (row) {
            row.style.opacity = vis ? '1' : '.7';
            row.style.background = vis ? 'var(--cream)' : '#f3f3f3';
          }
          app.toast(vis ? 'แสดงบันทึกมิตรภาพแล้ว' : 'ซ่อนบันทึกมิตรภาพแล้ว', 'success');
        } else {
          app.toast((res && res.error) || 'อัปเดตไม่สำเร็จ', 'error');
        }
      });
    });
  });

  // Profile Vibe Tags toggle (max 5)
  document.querySelectorAll('[data-prof-vibe]').forEach(function (chip) {
    chip.addEventListener('click', function () {
      if (!chip.classList.contains('is-selected')) {
        var count = document.querySelectorAll('[data-prof-vibe].is-selected').length;
        if (count >= 5) {
          app.toast('เลือก Vibe Tag ได้สูงสุด ๕ รายการ', 'error');
          return;
        }
      }
      chip.classList.toggle('is-selected');
    });
  });

  // Save Profile
  var profForm = document.getElementById('editProfileForm');
  if (profForm) {
    profForm.addEventListener('submit', function (e) {
      e.preventDefault();
      var saveBtn = document.getElementById('btnSaveProfile');
      saveBtn.disabled = true;

      var vibes = [];
      document.querySelectorAll('[data-prof-vibe].is-selected').forEach(function (c) {
        vibes.push(c.getAttribute('data-prof-vibe'));
      });

      app.apiPost('api/profile.php', {
        nickname: document.getElementById('profNickname').value,
        full_name: document.getElementById('profFullName').value,
        department_title: document.getElementById('profFaculty').value,
        performer_meta: document.getElementById('profBio').value,
        vibe_tags: vibes,
        social: {
          line: document.getElementById('profLine').value,
          instagram: document.getElementById('profIg').value,
          facebook: document.getElementById('profFb').value
        },
        is_public_contact: document.getElementById('profPublicContact').checked ? 1 : 0
      }).then(function (res) {
        saveBtn.disabled = false;
        if (res && res.ok) {
          app.toast('บันทึกข้อมูลโปรไฟล์เรียบร้อยแล้ว', 'success');
        } else {
          app.toast((res && res.error) || 'บันทึกไม่สำเร็จ', 'error');
        }
      });
    });
  }
});
</script>

<?php render_app_footer(); ?>
