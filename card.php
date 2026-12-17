<?php
/**
 * Smart ID Card State Machine (/c/{token} หรือ card.php?t={token})
 * รองรับ: UNCLAIMED, PRE_ASSIGNED, ACTIVE (Owner / Staff / Active Friend / Guest + PDPA), LOST/REVOKED
 */

require_once __DIR__ . '/includes/card_service.php';
require_once __DIR__ . '/includes/app_layout.php';

$token  = trim((string)($_GET['t'] ?? ''));
$viewer = current_user();
$card   = $token !== '' ? find_card_by_token($token) : null;

$roleLabels = [
    'LEADER'    => 'ตัวแทน / ผู้นำนักศึกษา',
    'PERFORMER' => 'นักแสดง / ผู้เข้าร่วม',
    'STAFF'     => 'สตาฟเจ้าภาพ',
    'ADMIN'     => 'ผู้ดูแลระบบ',
    'GUEST'     => 'ผู้เยี่ยมชม',
];

$isDev = is_participant_dev_mode();
$fb = app_config()['firebase'] ?? [];
$hasFirebase = !empty($fb['api_key']) && !empty($fb['auth_domain']) && !empty($fb['project_id']);

// โหลดรายชื่อ 9 มทร. สำหรับฟอร์มเคลมบัตรที่ยังไม่ระบุ มทร.
$universities = db()->query(
    'SELECT id, code, short_name, full_name, color_hex FROM ' . tbl('universities') . ' ORDER BY sort_order ASC'
)->fetchAll();

render_app_header('Smart ID Card', 'pass', $viewer);
?>

<?php if (!$card): ?>
  <section class="app-card" style="text-align:center; padding: 28px 18px;">
    <h2 style="font-size:1.2rem; margin-bottom:8px;">ไม่พบบัตร Smart Pass</h2>
    <p class="app-section-sub" style="margin-bottom:18px;">
      ไม่พบรหัสบัตร <?= $token !== '' ? '<strong>' . e($token) . '</strong> ' : '' ?>ในระบบ กรุณาสแกน QR บนบัตรอีกครั้งหรือค้นหาด้วยหมายเลขบัตร
    </p>
    <div style="display:flex; flex-direction:column; gap:10px;">
      <a href="<?= e(base_url('scan.php')) ?>" class="app-btn app-btn-primary app-btn-block">สแกน QR / ค้นหาหมายเลขบัตร</a>
      <a href="<?= e(base_url('pass.php')) ?>" class="app-btn app-btn-outline app-btn-block">ไปยังหน้า My Pass</a>
    </div>
  </section>

<?php elseif (in_array($card['status'], ['LOST', 'REVOKED'], true)): ?>
  <section class="app-card" style="text-align:center; padding: 28px 18px; border-color: rgba(180,35,24,.3);">
    <span class="lf-badge is-lost" style="margin-bottom:10px;"><?= e($card['status'] === 'LOST' ? 'แจ้งบัตรสูญหาย' : 'บัตรถูกระงับการใช้งาน') ?></span>
    <h2 style="font-size:1.18rem; margin-bottom:8px;">บัตรใบนี้ไม่สามารถใช้งานได้แล้ว</h2>
    <p class="app-section-sub" style="margin-bottom:16px;">
      หมายเลขบัตร <strong><?= e($card['card_serial'] ?: $card['qr_token']) ?></strong> ถูกยกเลิกการผูกหรือแจ้งสูญหายในระบบ หากพบเจอบัตรกรุณาส่งคืนที่กองอำนวยการเจ้าภาพ มทร.พระนคร
    </p>
    <div style="display:flex; flex-direction:column; gap:10px;">
      <a href="<?= e(base_url('guide.php')) ?>" class="app-btn app-btn-tonal app-btn-block">ดูข้อมูลติดต่อเจ้าภาพ / จุดอำนวยการ</a>
      <a href="<?= e(base_url('pass.php')) ?>" class="app-btn app-btn-outline app-btn-block">กลับหน้า My Pass</a>
    </div>
  </section>

<?php elseif (in_array($card['status'], ['UNCLAIMED', 'PRE_ASSIGNED'], true)): ?>
  <?php
    $uniColor = $card['university_color'] ?: '#4E2C70';
    $isPre    = ($card['status'] === 'PRE_ASSIGNED');
  ?>
  <section class="foil-card" style="--rmut-color: <?= e($uniColor) ?>; margin-bottom:14px;">
    <div class="foil-card-top">
      <div class="foil-card-brand">
        <img src="<?= e(base_url('assets/img/temp/emblem.webp')) ?>" alt="">
        <span>๙ ราชมงคลร่วมใจฯ ครั้งที่ ๑๗</span>
      </div>
      <span class="role-badge"><?= e($roleLabels[$card['assigned_role']] ?? $card['assigned_role']) ?></span>
    </div>
    <div class="foil-card-body">
      <div class="foil-avatar">✦</div>
      <div class="foil-meta">
        <div class="foil-name"><?= $isPre && !empty($card['preassigned_name']) ? e($card['preassigned_name']) : 'บัตร Smart Pass พร้อมลงทะเบียน' ?></div>
        <div class="foil-rmut">
          <span class="foil-rmut-dot"></span>
          <span><?= e($card['university_short_name'] ?: 'เลือก มทร. ต้นสังกัดในขั้นตอนถัดไป') ?></span>
        </div>
        <div class="foil-code">Serial: <?= e($card['card_serial'] ?: $card['qr_token']) ?> · <?= e($card['status']) ?></div>
      </div>
    </div>
  </section>

  <?php if ($viewer && !empty($viewer['active_card_id'])): ?>
    <section class="app-card" style="text-align:center; padding: 24px 18px;">
      <h2 style="font-size:1.15rem; margin-bottom:8px;">คุณมีบัตรประจำตัวอยู่แล้ว</h2>
      <p class="app-section-sub" style="margin-bottom:14px;">
        บัญชี <strong><?= e($viewer['email']) ?></strong> ผูกกับบัตรหมายเลข
        <strong><?= e($viewer['active_card_serial'] ?: $viewer['active_qr_token']) ?></strong> อยู่แล้ว (๑ บัญชีต่อ ๑ บัตร)
      </p>
      <div style="display:flex; flex-direction:column; gap:10px;">
        <a href="<?= e(base_url('pass.php')) ?>" class="app-btn app-btn-primary app-btn-block">เปิดบัตรของฉัน (My Pass)</a>
        <button type="button" class="app-btn app-btn-outline app-btn-block" id="btnSwitchAccount">สลับบัญชี Google อื่น</button>
      </div>
    </section>

  <?php elseif (!$viewer): ?>
    <section class="app-card">
      <div style="display:flex; align-items:center; justify-content:space-between; margin-bottom:8px;">
        <span class="role-badge" style="background:var(--purple-soft); color:var(--purple-ink); border-color:transparent;">ขั้นตอน ๑ / ๒</span>
        <span class="app-section-sub">ใช้เวลาประมาณ ๓๐ วินาที</span>
      </div>
      <h2 style="font-size:1.14rem; margin-bottom:6px;">ยืนยันตัวตนเพื่อเปิดใช้งานบัตร</h2>
      <p class="app-section-sub" style="margin-bottom:14px;">
        เข้าสู่ระบบด้วย Google เพื่อผูกบัตรใบนี้กับบัญชีของคุณ และปลดล็อกตราประทับประจำ มทร. อัตโนมัติ
      </p>

      <?php if ($hasFirebase): ?>
        <button type="button" class="app-btn app-btn-primary app-btn-block" id="btnGoogleSignIn">
          เข้าสู่ระบบด้วย Google
        </button>
      <?php endif; ?>

      <?php if ($isDev): ?>
        <div style="<?= $hasFirebase ? 'margin-top:14px; padding-top:14px; border-top:1px dashed var(--hairline);' : '' ?>">
          <p class="app-section-sub" style="margin-bottom:8px;"><strong>Localhost Dev Login</strong> (เลือกบัญชีทดสอบ):</p>
          <div style="display:grid; grid-template-columns:repeat(2,minmax(0,1fr)); gap:8px;">
            <button type="button" class="app-btn app-btn-tonal app-btn-sm" data-dev-preset="GUEST">ผู้เยี่ยมชม (Guest)</button>
            <button type="button" class="app-btn app-btn-tonal app-btn-sm" data-dev-preset="PERFORMER">นักแสดง (Performer)</button>
            <button type="button" class="app-btn app-btn-tonal app-btn-sm" data-dev-preset="LEADER">ตัวแทน (Leader)</button>
            <button type="button" class="app-btn app-btn-tonal app-btn-sm" data-dev-preset="STAFF">สตาฟ (Staff)</button>
          </div>
        </div>
      <?php elseif (!$hasFirebase): ?>
        <p class="app-section-sub" style="color:var(--danger);">ยังไม่ได้ตั้งค่า Firebase Auth กรุณาติดต่อผู้ดูแลระบบ</p>
      <?php endif; ?>
    </section>

  <?php else: ?>
    <section class="app-card">
      <div style="display:flex; align-items:center; justify-content:space-between; margin-bottom:8px;">
        <span class="role-badge" style="background:var(--purple-soft); color:var(--purple-ink); border-color:transparent;">ขั้นตอน ๒ / ๒</span>
        <span class="app-section-sub"><?= e($viewer['email']) ?></span>
      </div>
      <h2 style="font-size:1.14rem; margin-bottom:6px;">กรอกข้อมูลบัตร Smart Pass</h2>
      <p class="app-section-sub" style="margin-bottom:14px;">ข้อมูลนี้ใช้แสดงบนนามบัตรดิจิทัลเมื่อเพื่อนสแกน QR ของคุณ</p>

      <form id="claimCardForm">
        <input type="hidden" name="card_id" value="<?= (int)$card['id'] ?>">
        <input type="hidden" name="qr_token" value="<?= e($card['qr_token']) ?>">

        <?php if ($isPre): ?>
          <div class="app-field">
            <label class="app-label" for="claimVerifyCode">รหัสยืนยันบนซองบัตร (Verify Code) *</label>
            <input class="app-input" id="claimVerifyCode" name="verify_code" type="text" inputmode="numeric" autocomplete="one-time-code" placeholder="เช่น 1234" required>
          </div>
        <?php endif; ?>

        <div class="app-field">
          <label class="app-label" for="claimFullName">ชื่อ–นามสกุล *</label>
          <input class="app-input" id="claimFullName" name="full_name" type="text" maxlength="160" required
                 value="<?= e($card['preassigned_name'] ?: ($viewer['full_name'] ?? '')) ?>" placeholder="เช่น นายสมชาย ใจดี">
        </div>

        <div class="app-field">
          <label class="app-label" for="claimNickname">ชื่อเล่น (แสดงให้เพื่อนเห็น) *</label>
          <input class="app-input" id="claimNickname" name="nickname" type="text" maxlength="80" required
                 value="<?= e($viewer['nickname'] ?? '') ?>" placeholder="เช่น น้องต้น / พี่ฟ้า">
        </div>

        <?php if (empty($card['university_id'])): ?>
          <div class="app-field">
            <label class="app-label" for="claimUniId">มหาวิทยาลัยเทคโนโลยีราชมงคลต้นสังกัด *</label>
            <select class="app-select" id="claimUniId" name="university_id" required>
              <option value="">— เลือก มทร. ต้นสังกัด —</option>
              <?php foreach ($universities as $u): ?>
                <option value="<?= (int)$u['id'] ?>"><?= e($u['short_name']) ?> (<?= e($u['code']) ?>)</option>
              <?php endforeach; ?>
            </select>
          </div>
        <?php endif; ?>

        <div class="app-field">
          <label class="app-label" for="claimFaculty">คณะ / ฝ่าย / ชุดการแสดง (ไม่บังคับ)</label>
          <input class="app-input" id="claimFaculty" name="faculty" type="text" maxlength="160" placeholder="เช่น คณะศิลปศาสตร์ / นักร้องลูกทุ่ง">
        </div>

        <label style="display:flex; align-items:center; gap:10px; padding:10px 12px; background:var(--cream); border-radius:12px; margin-bottom:14px; cursor:pointer;">
          <input type="checkbox" name="is_public_contact" value="1" checked style="width:20px; height:20px; accent-color:var(--purple);">
          <span style="font-size:.86rem;">อนุญาตให้เพื่อนที่สแกน QR เห็นช่องทางโซเชียล (PDPA)</span>
        </label>

        <button type="submit" class="app-btn app-btn-gold app-btn-block" id="btnClaimSubmit">ยืนยันเปิดใช้งานบัตร</button>
      </form>
    </section>
  <?php endif; ?>

<?php else: /* ACTIVE CARD */ ?>
  <?php
    $targetUser = !empty($card['claimed_by_user_id']) ? load_user_by_id((int)$card['claimed_by_user_id']) : null;
  ?>
  <?php if (!$targetUser): ?>
    <section class="app-card" style="text-align:center;">
      <h2>ไม่พบข้อมูลผู้ถือบัตร</h2>
      <p class="app-section-sub" style="margin:8px 0 14px;">บัตรอยู่ในสถานะ ACTIVE แต่ไม่พบบัญชีผู้ถือบัตร</p>
      <a href="<?= e(base_url('pass.php')) ?>" class="app-btn app-btn-primary app-btn-block">กลับหน้า My Pass</a>
    </section>
  <?php else: ?>
    <?php
      $isOwner = $viewer && (int)$viewer['id'] === (int)$targetUser['id'];
      $isStaff = is_staff_or_admin($viewer);
      $activeRoles = ['LEADER', 'PERFORMER', 'STAFF', 'ADMIN'];
      $isActiveViewer = $viewer && in_array($viewer['role'] ?? '', $activeRoles, true);

      // PDPA serializer: Guests NEVER receive email, full_name, or social_json
      $profile = serialize_public_profile($targetUser, $viewer);
      $uniColor = $profile['university_color'] ?: '#4E2C70';

      // ถ้านักแสดง/เพื่อนที่มีบัตรสแกนบัตรคนอื่น ให้บันทึก Connection + ปลดล็อก Stamp/Frames
      $scanResult = null;
      if (!$isOwner && $isActiveViewer && $viewer) {
          $scanResult = record_friend_scan($viewer, $targetUser);
      }

      // ถ้าเป็น Staff ให้โหลดรอบเช็กอินที่เปิดอยู่ + สถานะเช็กอินของเจ้าของบัตร
      $checkinSessions = [];
      $checkedSessionIds = [];
      if ($isStaff && !$isOwner) {
          $checkinSessions = db()->query(
              'SELECT id, code, title, venue, starts_at, ends_at FROM ' . tbl('checkin_sessions') . ' WHERE is_active = 1 ORDER BY id ASC'
          )->fetchAll();
          $chkStmt = db()->prepare('SELECT session_id, checked_in_at FROM ' . tbl('checkins') . ' WHERE user_id = ?');
          $chkStmt->execute([(int)$targetUser['id']]);
          foreach ($chkStmt->fetchAll() as $cr) {
              $checkedSessionIds[(int)$cr['session_id']] = $cr['checked_in_at'];
          }
      }

      // โหลด Vibe Tags & บันทึกมิตรภาพที่แสดงผลได้ (เฉพาะ active viewer หรือ owner)
      $vibeTags = [];
      $visibleNotes = [];
      if ($isActiveViewer || $isOwner) {
          $vibeTags = db()->query(
              'SELECT slug, label_th, emoji, color_hex FROM ' . tbl('vibe_tags') . ' WHERE is_active = 1 ORDER BY sort_order ASC'
          )->fetchAll();
          $nStmt = db()->prepare(
              'SELECT fn.id, fn.note_text, fn.created_at, u.nickname AS author_nickname, uni.short_name AS author_uni
               FROM ' . tbl('friendship_notes') . ' fn
               JOIN ' . tbl('users') . ' u ON u.id = fn.author_user_id
               LEFT JOIN ' . tbl('universities') . ' uni ON uni.id = u.university_id
               WHERE fn.target_user_id = ? AND fn.is_visible = 1
               ORDER BY fn.created_at DESC
               LIMIT 12'
          );
          $nStmt->execute([(int)$targetUser['id']]);
          $visibleNotes = $nStmt->fetchAll();
      }
    ?>

    <?php if ($isOwner): ?>
      <section class="app-card" style="background:var(--purple-soft); border-color:rgba(78,44,112,.2); margin-bottom:14px;">
        <div style="display:flex; align-items:center; justify-content:space-between; gap:10px;">
          <div>
            <strong style="color:var(--purple-ink);">นี่คือบัตร Smart Pass ของคุณ</strong>
            <div class="app-section-sub">จัดการโปรไฟล์ ความเป็นส่วนตัว และดูตราประทับได้ที่หน้า My Pass</div>
          </div>
          <a href="<?= e(base_url('pass.php')) ?>" class="app-btn app-btn-primary app-btn-sm">My Pass</a>
        </div>
      </section>
    <?php endif; ?>

    <?php if ($scanResult && (!empty($scanResult['unlocked_stamp']) || !empty($scanResult['unlocked_frames']))): ?>
      <section class="app-card" style="background:linear-gradient(135deg,#FFF8E6,#F6E6BA); margin-bottom:14px;">
        <div style="display:flex; align-items:center; gap:10px; margin-bottom:6px;">
          <span style="font-size:1.4rem;">🎉</span>
          <h2 style="font-size:1.06rem; color:var(--purple-deep);">ปลดล็อกรางวัลใหม่แล้ว!</h2>
        </div>
        <?php if (!empty($scanResult['unlocked_stamp'])): ?>
          <p style="font-size:.9rem; color:var(--ink);">
            ได้รับตราประทับ <strong><?= e($scanResult['unlocked_stamp']['short_name'] ?? 'มทร. ใหม่') ?></strong>
            (สะสมแล้ว <?= th_digits((int)$scanResult['total_stamps']) ?>/๙ มทร.)
          </p>
        <?php endif; ?>
        <?php if (!empty($scanResult['unlocked_frames'])): ?>
          <div style="margin-top:8px; display:flex; flex-wrap:wrap; gap:6px;">
            <?php foreach ($scanResult['unlocked_frames'] as $fr): ?>
              <span class="role-badge is-vip">กรอบ Photobooth: <?= e($fr['title']) ?></span>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
        <div style="margin-top:10px; display:flex; gap:8px;">
          <a href="<?= e(base_url('stamps.php')) ?>" class="app-btn app-btn-tonal app-btn-sm">ดูสมุดตราประทับ</a>
          <a href="<?= e(base_url('photobooth.php')) ?>" class="app-btn app-btn-gold app-btn-sm">ใช้กรอบ Photobooth</a>
        </div>
      </section>
    <?php elseif ($scanResult && !empty($scanResult['is_new_connection'])): ?>
      <section class="app-card" style="background:var(--success-bg); border-color:rgba(31,122,77,.28); margin-bottom:14px;">
        <strong style="color:var(--success);">🤝 เชื่อมต่อเพื่อนใหม่สำเร็จ!</strong>
        <span class="app-section-sub" style="display:block;">บันทึก <?= e($profile['nickname']) ?> ลงในรายชื่อเพื่อนของคุณแล้ว</span>
      </section>
    <?php endif; ?>

    <?php if ($isStaff && !$isOwner): ?>
      <div class="app-tabs" role="tablist">
        <button type="button" class="app-tab-btn is-active" data-card-tab="staff">เช็กอินสตาฟ</button>
        <button type="button" class="app-tab-btn" data-card-tab="friend">มุมมองเพื่อน / Stamp Rally</button>
      </div>

      <section class="app-card" id="panelStaffAction" style="margin-bottom:14px;">
        <div style="display:flex; align-items:center; justify-content:space-between; margin-bottom:10px;">
          <h2 style="font-size:1.06rem;">Staff Quick Check-in</h2>
          <span class="role-badge is-staff" style="background:var(--purple); color:#fff;">สตาฟ</span>
        </div>
        <p class="app-section-sub" style="margin-bottom:12px;">
          ผู้ถือบัตร: <strong><?= e($profile['full_name'] ?: $profile['nickname']) ?></strong>
          · <?= e($profile['university_name'] ?: 'ไม่ระบุ มทร.') ?>
        </p>

        <?php if (empty($checkinSessions)): ?>
          <div class="app-empty">ยังไม่มีรอบเช็กอินที่เปิดใช้งานในขณะนี้</div>
        <?php else: ?>
          <div style="display:flex; flex-direction:column; gap:8px;">
            <?php foreach ($checkinSessions as $cs): ?>
              <?php $isChecked = isset($checkedSessionIds[(int)$cs['id']]); ?>
              <div style="display:flex; align-items:center; justify-content:space-between; gap:10px; padding:10px 12px; border-radius:12px; background:var(--ivory);">
                <div style="min-width:0;">
                  <div style="font-weight:600; font-size:.9rem; color:var(--purple-ink);"><?= e($cs['title']) ?></div>
                  <div class="app-section-sub"><?= e($cs['venue']) ?></div>
                </div>
                <button type="button"
                        class="app-btn app-btn-sm <?= $isChecked ? 'app-btn-tonal' : 'app-btn-primary' ?>"
                        data-checkin-btn
                        data-session-id="<?= (int)$cs['id'] ?>"
                        data-target-user-id="<?= (int)$targetUser['id'] ?>"
                        <?= $isChecked ? 'disabled' : '' ?>>
                  <?= $isChecked ? 'เช็กอินแล้ว ✓' : 'เช็กอิน' ?>
                </button>
              </div>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
      </section>
    <?php endif; ?>

    <!-- Digital Name Card (PDPA-filtered) -->
    <div id="panelFriendView" <?= ($isStaff && !$isOwner) ? 'hidden' : '' ?>>
      <section class="foil-card" style="--rmut-color: <?= e($uniColor) ?>;">
        <div class="foil-card-top">
          <div class="foil-card-brand">
            <img src="<?= e(base_url('assets/img/temp/emblem.webp')) ?>" alt="">
            <span>๙ ราชมงคลร่วมใจฯ ครั้งที่ ๑๗</span>
          </div>
          <span class="role-badge <?= $profile['role'] === 'LEADER' ? 'is-vip' : ($profile['role'] === 'STAFF' ? 'is-staff' : '') ?>">
            <?= e($roleLabels[$profile['role']] ?? $profile['role']) ?>
          </span>
        </div>

        <div class="foil-card-body">
          <div class="foil-avatar">
            <?php if (!empty($profile['avatar_url'])): ?>
              <img src="<?= e($profile['avatar_url']) ?>" alt="<?= e($profile['nickname']) ?>" referrerpolicy="no-referrer">
            <?php else: ?>
              <span><?= e(mb_substr($profile['nickname'] ?: 'R', 0, 1)) ?></span>
            <?php endif; ?>
          </div>
          <div class="foil-meta">
            <div class="foil-name"><?= e($profile['nickname'] ?: 'ผู้ร่วมงาน') ?></div>
            <?php if ($profile['pdpa_level'] !== 'guest' && !empty($profile['full_name'])): ?>
              <div style="font-size:.86rem; color:rgba(255,255,255,.88);"><?= e($profile['full_name']) ?></div>
            <?php endif; ?>
            <div class="foil-rmut">
              <span class="foil-rmut-dot"></span>
              <span><?= e($profile['university_name'] ?: '๙ มทร.') ?></span>
            </div>
            <?php if ($profile['pdpa_level'] !== 'guest' && !empty($profile['faculty'])): ?>
              <div class="foil-code"><?= e($profile['faculty']) ?></div>
            <?php endif; ?>
          </div>
        </div>

        <?php if ($profile['pdpa_level'] !== 'guest' && !empty($profile['bio'])): ?>
          <div style="margin-top:12px; padding-top:10px; border-top:1px solid rgba(255,255,255,.14); font-size:.88rem; color:rgba(255,255,255,.92);">
            “<?= e($profile['bio']) ?>”
          </div>
        <?php endif; ?>
      </section>

      <?php if ($profile['pdpa_level'] === 'guest'): ?>
        <!-- Guest PDPA Notice -->
        <section class="app-card" style="margin-top:14px; text-align:center;">
          <h2 style="font-size:1.06rem; margin-bottom:6px;">ข้อมูลเพิ่มเติมสงวนสิทธิ์สำหรับผู้ถือบัตร</h2>
          <p class="app-section-sub" style="margin-bottom:14px;">
            เพื่อคุ้มครองข้อมูลส่วนบุคคล (PDPA) ชื่อเต็มและช่องทางติดต่อจะแสดงเฉพาะผู้ถือบัตร Smart Pass ที่เข้าสู่ระบบแล้วเท่านั้น
          </p>
          <a href="<?= e(base_url('pass.php')) ?>" class="app-btn app-btn-primary app-btn-block">เข้าสู่ระบบ / เปิดบัตรของฉัน</a>
        </section>

      <?php else: ?>
        <!-- Social Contact (Active Friends only if is_public_contact == 1) -->
        <?php if (!empty($profile['social']) && is_array($profile['social'])): ?>
          <section class="app-card" style="margin-top:14px;">
            <h2 style="font-size:1.02rem; margin-bottom:10px;">ช่องทางติดต่อเพื่อน</h2>
            <div style="display:flex; flex-wrap:wrap; gap:8px;">
              <?php foreach ($profile['social'] as $k => $val): ?>
                <button type="button" class="vibe-chip" data-copy-social="<?= e($val) ?>">
                  <strong><?= e(strtoupper($k)) ?>:</strong> <?= e($val) ?>
                </button>
              <?php endforeach; ?>
            </div>
          </section>
        <?php endif; ?>

        <?php if (!$isOwner): ?>
          <!-- 1-tap Vibe Tags + 1-line Friendship Note -->
          <section class="app-card" style="margin-top:14px;">
            <h2 style="font-size:1.04rem; margin-bottom:4px;">ส่ง Vibe & บันทึกมิตรภาพ</h2>
            <p class="app-section-sub" style="margin-bottom:12px;">แตะเลือก Vibe Tag หรือเขียนข้อความสั้นๆ ถึง <?= e($profile['nickname']) ?></p>

            <form id="friendNoteForm">
              <input type="hidden" name="target_user_id" value="<?= (int)$targetUser['id'] ?>">
              <input type="hidden" name="vibe_tag" id="selectedVibeSlug" value="">

              <div class="vibe-chips" style="margin-bottom:12px;">
                <?php foreach ($vibeTags as $vt): ?>
                  <button type="button" class="vibe-chip" data-vibe-pick="<?= e($vt['slug']) ?>">
                    <span><?= e($vt['emoji']) ?></span>
                    <span><?= e($vt['label_th']) ?></span>
                  </button>
                <?php endforeach; ?>
              </div>

              <div class="app-field">
                <input class="app-input" type="text" name="message" id="friendNoteMsg" maxlength="300"
                       placeholder="ฝากข้อความมิตรภาพ 1 บรรทัด (ไม่บังคับถ้าเลือก Vibe แล้ว)">
              </div>
              <button type="submit" class="app-btn app-btn-primary app-btn-block" id="btnSendNote">ส่งบันทึกมิตรภาพ</button>
            </form>
          </section>
        <?php endif; ?>

        <!-- Visible Friendship Notes -->
        <section class="app-card" style="margin-top:14px;">
          <h2 style="font-size:1.02rem; margin-bottom:10px;">บันทึกมิตรภาพบนบัตรนี้</h2>
          <div id="notesList" style="display:flex; flex-direction:column; gap:8px;">
            <?php if (empty($visibleNotes)): ?>
              <div class="app-empty" id="notesEmpty">ยังไม่มีบันทึกมิตรภาพ มาเป็นคนแรกที่ส่งให้เพื่อนคนนี้!</div>
            <?php else: ?>
              <?php foreach ($visibleNotes as $fn): ?>
                <div style="padding:10px 12px; background:var(--cream); border-radius:12px;">
                  <div style="font-size:.92rem; color:var(--ink);"><?= e($fn['note_text']) ?></div>
                  <div class="app-section-sub" style="margin-top:4px;">
                    จาก <strong><?= e($fn['author_nickname']) ?></strong>
                    <?= !empty($fn['author_uni']) ? '· ' . e($fn['author_uni']) : '' ?>
                  </div>
                </div>
              <?php endforeach; ?>
            <?php endif; ?>
          </div>
        </section>
      <?php endif; ?>
    </div>
  <?php endif; ?>
<?php endif; ?>

<script>
document.addEventListener('DOMContentLoaded', function () {
  var app = window.RMUT_APP;
  if (!app) return;

  // Step 1: Google Sign-In
  var gBtn = document.getElementById('btnGoogleSignIn');
  if (gBtn) {
    gBtn.addEventListener('click', function () {
      gBtn.disabled = true;
      app.signInWithGoogle('api/auth_user.php').then(function (res) {
        if (res && res.ok) {
          window.location.reload();
        } else {
          app.toast((res && res.error) || 'เข้าสู่ระบบไม่สำเร็จ', 'error');
          gBtn.disabled = false;
        }
      }).catch(function () {
        app.toast('ยกเลิกหรือเชื่อมต่อ Google ไม่สำเร็จ', 'error');
        gBtn.disabled = false;
      });
    });
  }

  // Step 1: Dev Presets
  document.querySelectorAll('[data-dev-preset]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var preset = btn.getAttribute('data-dev-preset');
      btn.disabled = true;
      app.apiPost('api/auth_user.php', { action: 'dev_login', preset: preset }).then(function (res) {
        if (res && res.ok) {
          window.location.reload();
        } else {
          app.toast((res && res.error) || 'เข้าสู่ระบบทดสอบไม่สำเร็จ', 'error');
          btn.disabled = false;
        }
      });
    });
  });

  // Switch account (logout)
  var swBtn = document.getElementById('btnSwitchAccount');
  if (swBtn) {
    swBtn.addEventListener('click', function () {
      app.apiPost('api/auth_logout.php', {}).then(function () {
        window.location.reload();
      });
    });
  }

  // Step 2: Claim form
  var claimForm = document.getElementById('claimCardForm');
  if (claimForm) {
    claimForm.addEventListener('submit', function (e) {
      e.preventDefault();
      var submitBtn = document.getElementById('btnClaimSubmit');
      submitBtn.disabled = true;
      var fd = new FormData(claimForm);
      var payload = {};
      fd.forEach(function (v, k) { payload[k] = v; });
      payload.is_public_contact = claimForm.querySelector('[name="is_public_contact"]').checked ? 1 : 0;

      app.apiPost('api/card_claim.php', payload).then(function (res) {
        if (res && res.ok) {
          app.toast('ลงทะเบียนบัตร Smart Pass สำเร็จ!', 'success');
          setTimeout(function () {
            window.location.href = res.redirect || app.resolveUrl('pass.php');
          }, 500);
        } else {
          app.toast((res && res.error) || 'ลงทะเบียนไม่สำเร็จ', 'error');
          submitBtn.disabled = false;
        }
      }).catch(function () {
        app.toast('ไม่สามารถเชื่อมต่อเซิร์ฟเวอร์ได้', 'error');
        submitBtn.disabled = false;
      });
    });
  }

  // Staff / Friend tab toggle
  document.querySelectorAll('[data-card-tab]').forEach(function (tabBtn) {
    tabBtn.addEventListener('click', function () {
      var target = tabBtn.getAttribute('data-card-tab');
      document.querySelectorAll('[data-card-tab]').forEach(function (b) { b.classList.remove('is-active'); });
      tabBtn.classList.add('is-active');
      var staffPanel = document.getElementById('panelStaffAction');
      var friendPanel = document.getElementById('panelFriendView');
      if (staffPanel) staffPanel.hidden = (target !== 'staff');
      if (friendPanel) friendPanel.hidden = (target !== 'friend');
    });
  });

  // Staff 1-tap Check-in
  document.querySelectorAll('[data-checkin-btn]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      btn.disabled = true;
      app.apiPost('api/staff_checkin.php', {
        session_id: Number(btn.getAttribute('data-session-id')),
        target_user_id: Number(btn.getAttribute('data-target-user-id'))
      }).then(function (res) {
        if (res && res.ok) {
          btn.textContent = 'เช็กอินแล้ว ✓';
          btn.classList.remove('app-btn-primary');
          btn.classList.add('app-btn-tonal');
          app.toast(res.already_checked_in ? 'เช็กอินรอบนี้ไว้แล้ว' : 'เช็กอินสำเร็จ!', 'success');
        } else {
          app.toast((res && res.error) || 'เช็กอินไม่สำเร็จ', 'error');
          btn.disabled = false;
        }
      });
    });
  });

  // Copy social handle
  document.querySelectorAll('[data-copy-social]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      app.copyText(btn.getAttribute('data-copy-social'), 'คัดลอกข้อมูลติดต่อแล้ว');
    });
  });

  // Vibe Tag picker
  var vibeInput = document.getElementById('selectedVibeSlug');
  document.querySelectorAll('[data-vibe-pick]').forEach(function (chip) {
    chip.addEventListener('click', function () {
      var slug = chip.getAttribute('data-vibe-pick');
      var wasSelected = chip.classList.contains('is-selected');
      document.querySelectorAll('[data-vibe-pick]').forEach(function (c) { c.classList.remove('is-selected'); });
      if (!wasSelected) {
        chip.classList.add('is-selected');
        if (vibeInput) vibeInput.value = slug;
      } else if (vibeInput) {
        vibeInput.value = '';
      }
    });
  });

  // Friendship Note submit
  var noteForm = document.getElementById('friendNoteForm');
  if (noteForm) {
    noteForm.addEventListener('submit', function (e) {
      e.preventDefault();
      var sendBtn = document.getElementById('btnSendNote');
      sendBtn.disabled = true;
      app.apiPost('api/friendship_note.php', {
        action: 'save',
        target_user_id: Number(noteForm.querySelector('[name="target_user_id"]').value),
        vibe_tag: vibeInput ? vibeInput.value : '',
        message: document.getElementById('friendNoteMsg').value
      }).then(function (res) {
        sendBtn.disabled = false;
        if (res && res.ok && res.note) {
          app.toast('ส่งบันทึกมิตรภาพแล้ว!', 'success');
          document.getElementById('friendNoteMsg').value = '';
          document.querySelectorAll('[data-vibe-pick]').forEach(function (c) { c.classList.remove('is-selected'); });
          if (vibeInput) vibeInput.value = '';
          var empty = document.getElementById('notesEmpty');
          if (empty) empty.remove();
          var list = document.getElementById('notesList');
          if (list) {
            var item = document.createElement('div');
            item.style.cssText = 'padding:10px 12px;background:var(--cream);border-radius:12px;';
            var msgEl = document.createElement('div');
            msgEl.style.cssText = 'font-size:.92rem;color:var(--ink);';
            msgEl.textContent = res.note.note_text;
            var metaEl = document.createElement('div');
            metaEl.className = 'app-section-sub';
            metaEl.style.marginTop = '4px';
            metaEl.textContent = 'จาก ' + res.note.author_nickname + (res.note.university_name ? ' · ' + res.note.university_name : '');
            item.appendChild(msgEl);
            item.appendChild(metaEl);
            list.insertBefore(item, list.firstChild);
          }
        } else {
          app.toast((res && res.error) || 'ส่งไม่สำเร็จ', 'error');
        }
      });
    });
  }
});
</script>

<?php render_app_footer(); ?>
