<?php
/**
 * Photobooth Studio — ๙ ราชมงคลร่วมใจสืบสานวัฒนธรรมไทย ครั้งที่ ๑๗
 * Pure Client-Side Canvas 2D Studio + Unlockable Heritage Frames via Stamp Rally
 */

require_once __DIR__ . '/includes/user_auth.php';
require_once __DIR__ . '/includes/app_layout.php';

$user = current_user();
$pdo = db();

// 1. Load user's unlocked stamps if logged in
$userStampUniIds = [];
if ($user) {
    $stampsTable = tbl('user_stamps');
    $stmtStamps = $pdo->prepare("SELECT university_id FROM {$stampsTable} WHERE user_id = ?");
    $stmtStamps->execute([(int)$user['id']]);
    foreach ($stmtStamps->fetchAll() as $row) {
        $userStampUniIds[(int)$row['university_id']] = true;
    }
}
$userStampCount = count($userStampUniIds);

// 2. Load active frames joined with universities
$framesTable = tbl('photobooth_frames');
$unisTable   = tbl('universities');
$sqlFrames = "
    SELECT f.*,
           u.code AS uni_code,
           u.short_name AS uni_short_name,
           u.full_name AS uni_full_name,
           u.color_hex AS uni_color
    FROM {$framesTable} f
    LEFT JOIN {$unisTable} u ON u.id = f.unlock_university_id
    WHERE f.is_active = 1
    ORDER BY f.sort_order ASC, f.id ASC
";
$rawFrames = $pdo->query($sqlFrames)->fetchAll();

/**
 * Map frame slug/university to a distinct Thai cultural motif & config for RMUTPhotobooth.
 */
function build_frame_template_config(array $f): array
{
    $slug = (string)($f['slug'] ?? '');
    $accent = (string)($f['accent_color'] ?? '#3A1F57');
    $uniCode = (string)($f['uni_code'] ?? '');
    $uniShort = (string)($f['uni_short_name'] ?? '');
    $uniFull = (string)($f['uni_full_name'] ?? '');
    $rule = (string)($f['unlock_rule'] ?? 'FREE');
    $reqCount = (int)($f['unlock_stamp_count'] ?? 0);

    $motifMap = [
        'RMUTP'  => 'kanok',
        'RMUTK'  => 'modern',
        'RMUTTO' => 'prajamyam',
        'RMUTT'  => 'prajamyam',
        'RMUTR'  => 'kanok',
        'RMUTSB' => 'kanok',
        'RMUTL'  => 'lanna',
        'RMUTI'  => 'isan',
        'RMUTSV' => 'southern',
    ];

    $isSecret = ($rule === 'STAMP_COUNT');
    $motif = $motifMap[strtoupper($uniCode)] ?? 'kanok';
    $bgColor = '#FCF8F0';
    $secondaryColor = '#DDB75E';
    $rmutCode = $uniCode !== '' ? strtoupper($uniCode) : '9RMUT17';

    if ($isSecret) {
        $motif = $reqCount >= 9 ? 'gold-foil' : 'secret';
        $bgColor = $reqCount >= 9 ? '#1E1030' : '#2C1746';
        $rmutCode = $reqCount >= 9 ? '9 RMUT LEGEND' : '5 STAMPS VIP';
    }

    return [
        'primaryColor'   => $accent,
        'secondaryColor' => $secondaryColor,
        'bgColor'        => $bgColor,
        'motif'          => $motif,
        'isSecret'       => $isSecret,
        'rmutCode'       => $rmutCode,
        'rmutName'       => $uniFull !== '' ? $uniFull : ($uniShort !== '' ? $uniShort : 'มทร.พระนคร เจ้าภาพ ครั้งที่ ๑๗'),
        'headerText'     => '๙ ราชมงคลร่วมใจสืบสานวัฒนธรรมไทย',
        'subtitle'       => 'ครั้งที่ ๑๗ • พุทธศักราช ๒๕๗๐',
        'footerText'     => (string)$f['title'],
    ];
}

$frames = [];
$unlockedCount = 0;

foreach ($rawFrames as $f) {
    $rule = (string)$f['unlock_rule'];
    $reqUniId = $f['unlock_university_id'] !== null ? (int)$f['unlock_university_id'] : null;
    $reqCount = $f['unlock_stamp_count'] !== null ? (int)$f['unlock_stamp_count'] : 0;

    $isUnlocked = false;
    $lockReason = '';

    if ($rule === 'FREE') {
        $isUnlocked = true;
    } elseif (!$user) {
        $isUnlocked = false;
        $lockReason = 'เข้าสู่ระบบและสแกนบัตรเพื่อนเพื่อปลดล็อกกรอบนี้';
    } elseif ($rule === 'STAMP_UNI' && $reqUniId !== null) {
        $isUnlocked = isset($userStampUniIds[$reqUniId]);
        if (!$isUnlocked) {
            $uniName = (string)($f['uni_short_name'] ?: 'มทร. ที่กำหนด');
            $lockReason = "สแกนบัตรเพื่อนจาก {$uniName} เพื่อปลดล็อก";
        }
    } elseif ($rule === 'STAMP_COUNT') {
        $isUnlocked = ($userStampCount >= $reqCount);
        if (!$isUnlocked) {
            $lockReason = "สะสมตราประทับให้ครบ {$reqCount} มทร. (ปัจจุบัน {$userStampCount}/9)";
        }
    }

    if ($isUnlocked) {
        $unlockedCount++;
    }

    $mode = ($f['layout_type'] === 'FOUR_CUT') ? '4CUT' : 'SINGLE';

    $frames[] = [
        'id'                   => (int)$f['id'],
        'slug'                 => (string)$f['slug'],
        'title'                => (string)$f['title'],
        'layout_type'          => (string)$f['layout_type'],
        'mode'                 => $mode,
        'unlock_rule'          => $rule,
        'unlock_university_id' => $reqUniId,
        'unlock_stamp_count'   => $reqCount,
        'overlay_path'         => $f['overlay_path'] ? base_url((string)$f['overlay_path']) : null,
        'accent_color'         => (string)$f['accent_color'],
        'uni_code'             => (string)($f['uni_code'] ?? ''),
        'uni_short_name'       => (string)($f['uni_short_name'] ?? ''),
        'is_unlocked'          => $isUnlocked,
        'is_secret'            => ($rule === 'STAMP_COUNT'),
        'lock_reason'          => $lockReason,
        'template_config_json' => build_frame_template_config($f),
    ];
}

// Pick default unlocked frame (prefer 4-cut or first unlocked)
$defaultFrame = $frames[0] ?? null;
foreach ($frames as $fr) {
    if ($fr['is_unlocked'] && $fr['mode'] === '4CUT') {
        $defaultFrame = $fr;
        break;
    }
}

render_app_header('Photobooth', 'photobooth', $user, [
    'wide'     => true,
    'extra_js' => ['assets/js/photobooth.js'],
]);
?>

<style>
  .pb-hero-bar {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    flex-wrap: wrap;
    margin-bottom: 14px;
  }
  .pb-progress-pill {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    padding: 7px 14px;
    border-radius: 999px;
    background: var(--cream);
    border: 1px solid var(--hairline);
    font-size: .84rem;
    font-weight: 600;
    color: var(--purple-ink);
  }
  .pb-studio {
    display: grid;
    grid-template-columns: 1fr;
    gap: 16px;
    align-items: start;
  }
  @media (min-width: 820px) {
    .pb-studio {
      grid-template-columns: minmax(320px, 420px) 1fr;
      gap: 20px;
    }
  }
  .pb-stage-card {
    position: relative;
    padding: 14px;
  }
  .pb-mode-switch {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 6px;
    padding: 4px;
    border-radius: 999px;
    background: var(--cream-deep);
    margin-bottom: 12px;
  }
  .pb-mode-btn {
    min-height: 40px;
    border: 0;
    border-radius: 999px;
    background: transparent;
    font-family: var(--font-body);
    font-size: .86rem;
    font-weight: 600;
    color: var(--muted);
    cursor: pointer;
    transition: background .18s ease, color .18s ease, box-shadow .18s ease;
  }
  .pb-mode-btn.is-active {
    background: var(--purple);
    color: #fff;
    box-shadow: 0 6px 14px -8px rgba(58, 31, 87, .7);
  }
  .pb-camera-box {
    position: relative;
    border-radius: 16px;
    overflow: hidden;
    background: #180d24;
    margin-bottom: 12px;
  }
  .pb-camera-box[hidden] { display: none; }
  .pb-camera-video {
    display: block;
    width: 100%;
    max-height: 360px;
    object-fit: cover;
  }
  .pb-countdown {
    position: absolute;
    inset: 0;
    display: flex;
    align-items: center;
    justify-content: center;
    background: rgba(24, 13, 36, .45);
    color: #fff;
    font-family: var(--font-display);
    font-size: 5rem;
    font-weight: 700;
    text-shadow: 0 4px 20px rgba(0, 0, 0, .55);
    pointer-events: none;
  }
  .pb-countdown[hidden] { display: none; }
  .pb-camera-controls {
    display: flex;
    gap: 8px;
    justify-content: center;
    padding: 10px;
    background: rgba(24, 13, 36, .92);
  }
  .pb-canvas-wrap {
    position: relative;
    border-radius: 16px;
    overflow: hidden;
    background: var(--cream);
    border: 1px solid var(--hairline);
  }
  .pb-canvas {
    display: block;
    width: 100%;
    height: auto;
    touch-action: none;
    cursor: grab;
  }
  .pb-canvas:active { cursor: grabbing; }
  .pb-lock-banner {
    margin-top: 10px;
    padding: 10px 14px;
    border-radius: 12px;
    background: #FEF3C7;
    border: 1px solid #F59E0B;
    color: #78350F;
    font-size: .85rem;
    font-weight: 600;
  }
  .pb-lock-banner[hidden] { display: none; }
  .pb-slots-bar {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 8px;
    margin-top: 12px;
  }
  .pb-slots-bar[hidden] { display: none; }
  .pb-slot-btn {
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    gap: 2px;
    min-height: 48px;
    padding: 6px 4px;
    border-radius: 12px;
    border: 1.5px solid var(--hairline);
    background: var(--ivory);
    font-family: var(--font-body);
    font-size: .78rem;
    font-weight: 600;
    color: var(--ink);
    cursor: pointer;
  }
  .pb-slot-btn.is-active {
    border-color: var(--purple);
    background: #F3E8FF;
    color: var(--purple);
  }
  .pb-slot-btn.is-filled::after {
    content: "✓ มีรูป";
    font-size: .7rem;
    color: #15803D;
  }
  .pb-panel + .pb-panel { margin-top: 14px; }
  .pb-panel-title {
    font-size: .92rem;
    font-weight: 700;
    color: var(--purple-ink);
    margin: 0 0 10px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 8px;
  }
  .pb-actions-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 8px;
  }
  .pb-pills-row {
    display: flex;
    flex-wrap: wrap;
    gap: 8px;
  }
  .pb-pill-btn {
    min-height: 40px;
    padding: 0 14px;
    border-radius: 999px;
    border: 1.5px solid var(--hairline);
    background: var(--ivory);
    font-family: var(--font-body);
    font-size: .84rem;
    font-weight: 600;
    color: var(--ink);
    cursor: pointer;
    transition: all .15s ease;
  }
  .pb-pill-btn.is-active {
    background: var(--purple);
    border-color: var(--purple);
    color: #fff;
  }
  .pb-frames-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(145px, 1fr));
    gap: 8px;
    max-height: 310px;
    overflow-y: auto;
    padding-right: 4px;
  }
  .pb-frame-item {
    position: relative;
    display: flex;
    flex-direction: column;
    align-items: flex-start;
    gap: 4px;
    padding: 10px;
    border-radius: 12px;
    border: 1.5px solid var(--hairline);
    background: var(--ivory);
    text-align: left;
    font-family: var(--font-body);
    cursor: pointer;
    transition: border-color .15s ease, transform .12s ease;
  }
  .pb-frame-item:active { transform: scale(.98); }
  .pb-frame-item.is-active {
    border-color: var(--purple);
    background: #F6F0FF;
    box-shadow: 0 0 0 2px rgba(78, 44, 112, .16);
  }
  .pb-frame-item.is-locked {
    opacity: .72;
    background: var(--cream);
  }
  .pb-frame-top {
    display: flex;
    align-items: center;
    justify-content: space-between;
    width: 100%;
    gap: 6px;
  }
  .pb-frame-swatch {
    width: 18px;
    height: 18px;
    border-radius: 6px;
    border: 1px solid rgba(0,0,0,.12);
    flex: none;
  }
  .pb-frame-badge {
    font-size: .7rem;
    font-weight: 700;
    padding: 2px 7px;
    border-radius: 999px;
    background: var(--cream-deep);
    color: var(--purple-ink);
  }
  .pb-frame-name {
    font-size: .8rem;
    font-weight: 600;
    color: var(--ink);
    line-height: 1.3;
  }
  .pb-frame-lock {
    font-size: .72rem;
    color: #92400E;
    line-height: 1.25;
  }
  .pb-sticker-tools {
    display: flex;
    flex-wrap: wrap;
    gap: 6px;
    margin-top: 10px;
    padding-top: 10px;
    border-top: 1px dashed var(--hairline);
  }
  .pb-sticker-tools[hidden] { display: none; }
</style>

<section class="pb-hero-bar">
  <div>
    <h2 style="margin:0;font-size:1.15rem">สตูดิโอถ่ายภาพ ๙ ราชมงคล</h2>
    <p class="app-section-sub" style="margin:2px 0 0">ถ่ายภาพ 4-Cut สไตล์ IG Story หรือภาพเดี่ยว พร้อมกรอบวัฒนธรรมที่ปลดล็อกได้</p>
  </div>
  <div class="pb-progress-pill">
    <span>ปลดล็อกกรอบแล้ว <?= (int)$unlockedCount ?>/<?= count($frames) ?></span>
    <?php if ($user): ?>
      <span>• ตราประทับ <?= (int)$userStampCount ?>/9</span>
    <?php else: ?>
      <a href="<?= e(base_url('pass.php')) ?>" style="color:var(--purple);text-decoration:underline">เข้าสู่ระบบ</a>
    <?php endif; ?>
  </div>
</section>

<div class="pb-studio">
  <!-- Left: Stage & Canvas Preview -->
  <div class="app-card pb-stage-card">
    <div class="pb-mode-switch" role="tablist" aria-label="เลือกโหมดภาพ">
      <button type="button" class="pb-mode-btn" data-pb-mode="SINGLE">ภาพเดี่ยว (4:5)</button>
      <button type="button" class="pb-mode-btn is-active" data-pb-mode="4CUT">4-Cut Story (9:16)</button>
    </div>

    <!-- Live Camera Viewport -->
    <div class="pb-camera-box" id="pbCameraBox" hidden>
      <video class="pb-camera-video" id="pbVideo" autoplay playsinline muted></video>
      <div class="pb-countdown" id="pbCountdown" hidden>3</div>
      <div class="pb-camera-controls">
        <button type="button" class="app-btn app-btn-sm app-btn-tonal" id="pbFlipCamBtn">สลับกล้อง</button>
        <button type="button" class="app-btn app-btn-sm app-btn-gold" id="pbSnapBtn">ถ่ายภาพ (3วิ)</button>
        <button type="button" class="app-btn app-btn-sm app-btn-outline" id="pbStopCamBtn" style="color:#fff;border-color:rgba(255,255,255,.4)">ปิดกล้อง</button>
      </div>
    </div>

    <!-- Canvas Preview -->
    <div class="pb-canvas-wrap">
      <canvas class="pb-canvas" id="pbCanvas"></canvas>
    </div>

    <div class="pb-lock-banner" id="pbLockBanner" hidden></div>

    <!-- 4-Cut Slot Selector -->
    <div class="pb-slots-bar" id="pbSlotsBar">
      <button type="button" class="pb-slot-btn is-active" data-pb-slot="0">ช่องที่ ๑</button>
      <button type="button" class="pb-slot-btn" data-pb-slot="1">ช่องที่ ๒</button>
      <button type="button" class="pb-slot-btn" data-pb-slot="2">ช่องที่ ๓</button>
      <button type="button" class="pb-slot-btn" data-pb-slot="3">ช่องที่ ๔</button>
    </div>
    <div style="display:flex;gap:8px;margin-top:8px;justify-content:flex-end" id="pbSlotClearRow">
      <button type="button" class="app-btn app-btn-sm app-btn-outline" id="pbRetakeSlotBtn">ถ่ายใหม่ / ล้างช่องนี้</button>
      <button type="button" class="app-btn app-btn-sm app-btn-outline" id="pbClearAllBtn">ล้างทั้งหมด</button>
    </div>
  </div>

  <!-- Right: Controls -->
  <div>
    <!-- Inputs -->
    <div class="app-card pb-panel">
      <h3 class="pb-panel-title">๑. เลือกรูปภาพ</h3>
      <div class="pb-actions-grid">
        <button type="button" class="app-btn app-btn-primary" id="pbStartCamBtn">
          <svg aria-hidden="true"><use href="#app-i-camera"/></svg>
          <span>เปิดกล้อง</span>
        </button>
        <label class="app-btn app-btn-tonal" for="pbFileInput" style="margin:0">
          <span>เลือกรูปจากเครื่อง</span>
        </label>
        <input type="file" id="pbFileInput" accept="image/*" hidden>
      </div>
    </div>

    <!-- Filters -->
    <div class="app-card pb-panel">
      <h3 class="pb-panel-title">๒. โทนสีฟิลเตอร์</h3>
      <div class="pb-pills-row" id="pbFilterRow">
        <button type="button" class="pb-pill-btn is-active" data-pb-filter="original">ปกติ</button>
        <button type="button" class="pb-pill-btn" data-pb-filter="warm-film">ฟิล์มอบอุ่น</button>
        <button type="button" class="pb-pill-btn" data-pb-filter="siam-classic">สยามคลาสสิก</button>
        <button type="button" class="pb-pill-btn" data-pb-filter="vivid">สีสันสดใส</button>
      </div>
    </div>

    <!-- Frames -->
    <div class="app-card pb-panel">
      <h3 class="pb-panel-title">
        <span>๓. เลือกกรอบรูป (<?= count($frames) ?> แบบ)</span>
        <a href="<?= e(base_url('stamps.php')) ?>" style="font-size:.78rem;color:var(--purple)">สะสมตราประทับ →</a>
      </h3>
      <div class="pb-frames-grid" id="pbFramesGrid">
        <?php foreach ($frames as $fr): ?>
          <?php
            $isActive = ($defaultFrame && $fr['id'] === $defaultFrame['id']);
            $cls = 'pb-frame-item' . ($isActive ? ' is-active' : '') . (!$fr['is_unlocked'] ? ' is-locked' : '');
          ?>
          <button type="button"
                  class="<?= e($cls) ?>"
                  data-frame-id="<?= (int)$fr['id'] ?>">
            <span class="pb-frame-top">
              <span class="pb-frame-swatch" style="background:<?= e($fr['accent_color']) ?>"></span>
              <span class="pb-frame-badge"><?= $fr['mode'] === '4CUT' ? '9:16' : '4:5' ?><?= $fr['is_secret'] ? ' ★' : '' ?></span>
            </span>
            <span class="pb-frame-name"><?= e($fr['title']) ?></span>
            <?php if (!$fr['is_unlocked']): ?>
              <span class="pb-frame-lock">🔒 <?= e($fr['lock_reason']) ?></span>
            <?php endif; ?>
          </button>
        <?php endforeach; ?>
      </div>
    </div>

    <!-- Stickers -->
    <div class="app-card pb-panel">
      <h3 class="pb-panel-title">๔. สติกเกอร์ (ลากวางบนภาพได้)</h3>
      <div class="pb-pills-row" id="pbStickerTray"></div>
      <div class="pb-sticker-tools" id="pbStickerTools" hidden>
        <button type="button" class="app-btn app-btn-sm app-btn-outline" data-stk-act="bigger">+ ขยาย</button>
        <button type="button" class="app-btn app-btn-sm app-btn-outline" data-stk-act="smaller">- ย่อ</button>
        <button type="button" class="app-btn app-btn-sm app-btn-outline" data-stk-act="rotate">↻ หมุน</button>
        <button type="button" class="app-btn app-btn-sm app-btn-outline" data-stk-act="remove" style="color:#B91C1C;border-color:#FCA5A5">ลบ</button>
      </div>
    </div>

    <!-- Export / Share -->
    <div class="app-card pb-panel">
      <h3 class="pb-panel-title">๕. บันทึกและแชร์</h3>
      <div class="pb-actions-grid">
        <button type="button" class="app-btn app-btn-gold" id="pbDownloadBtn">บันทึกรูปภาพ</button>
        <button type="button" class="app-btn app-btn-primary" id="pbShareBtn">
          <svg aria-hidden="true"><use href="#app-i-share"/></svg>
          <span>แชร์ Story / LINE</span>
        </button>
      </div>
    </div>
  </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
  const FRAMES = <?= json_encode($frames, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;
  const DEFAULT_FRAME_ID = <?= $defaultFrame ? (int)$defaultFrame['id'] : 'null' ?>;
  const toast = (msg, type) => {
    if (window.RMUT_APP && typeof window.RMUT_APP.toast === 'function') {
      window.RMUT_APP.toast(msg, type);
    } else {
      alert(msg);
    }
  };

  const initialFrame = FRAMES.find((f) => f.id === DEFAULT_FRAME_ID) || FRAMES[0] || null;

  const cameraBox = document.getElementById('pbCameraBox');
  const slotsBar = document.getElementById('pbSlotsBar');
  const stickerTools = document.getElementById('pbStickerTools');
  const downloadBtn = document.getElementById('pbDownloadBtn');
  const shareBtn = document.getElementById('pbShareBtn');

  const pb = new window.RMUTPhotobooth({
    canvas: '#pbCanvas',
    video: '#pbVideo',
    fileInput: '#pbFileInput',
    countdownEl: '#pbCountdown',
    lockBannerEl: '#pbLockBanner',
    mode: initialFrame ? initialFrame.mode : '4CUT',
    frame: initialFrame,
    onModeChange(mode) {
      document.querySelectorAll('[data-pb-mode]').forEach((btn) => {
        btn.classList.toggle('is-active', btn.dataset.pbMode === mode);
      });
      slotsBar.hidden = (mode !== '4CUT');
    },
    onFilterChange(filterId) {
      document.querySelectorAll('[data-pb-filter]').forEach((btn) => {
        btn.classList.toggle('is-active', btn.dataset.pbFilter === filterId);
      });
    },
    onSlotChange(slots, activeSlot) {
      document.querySelectorAll('[data-pb-slot]').forEach((btn) => {
        const idx = Number(btn.dataset.pbSlot);
        const st = slots[idx];
        btn.classList.toggle('is-active', idx === activeSlot);
        btn.classList.toggle('is-filled', Boolean(st && st.filled));
      });
    },
    onFrameChange(frame, isLocked) {
      document.querySelectorAll('[data-frame-id]').forEach((btn) => {
        btn.classList.toggle('is-active', frame && Number(btn.dataset.frameId) === frame.id);
      });
      downloadBtn.disabled = isLocked;
      shareBtn.disabled = isLocked;
    },
    onCameraStateChange({ active }) {
      cameraBox.hidden = !active;
    },
    onStickerChange(_stickers, selectedId) {
      stickerTools.hidden = !selectedId;
    },
    onLockedAttempt(_frame, err) {
      toast(err.message || 'กรอบนี้ยังไม่ปลดล็อก', 'warning');
    },
    onError(err) {
      toast((err && err.message) || 'เกิดข้อผิดพลาด', 'error');
    }
  });

  // Sync initial UI state
  slotsBar.hidden = (pb.mode !== '4CUT');
  document.querySelectorAll('[data-pb-mode]').forEach((btn) => {
    btn.classList.toggle('is-active', btn.dataset.pbMode === pb.mode);
    btn.addEventListener('click', () => pb.setMode(btn.dataset.pbMode));
  });

  document.querySelectorAll('[data-pb-filter]').forEach((btn) => {
    btn.addEventListener('click', () => pb.setFilter(btn.dataset.pbFilter));
  });

  document.querySelectorAll('[data-pb-slot]').forEach((btn) => {
    btn.addEventListener('click', () => pb.selectSlot(Number(btn.dataset.pbSlot)));
  });

  document.getElementById('pbRetakeSlotBtn').addEventListener('click', () => pb.retakeSlot(pb.activeSlot));
  document.getElementById('pbClearAllBtn').addEventListener('click', () => pb.clearAllSlots());

  document.getElementById('pbStartCamBtn').addEventListener('click', () => pb.startCamera());
  document.getElementById('pbStopCamBtn').addEventListener('click', () => pb.stopCamera());
  document.getElementById('pbFlipCamBtn').addEventListener('click', () => pb.toggleCamera());
  document.getElementById('pbSnapBtn').addEventListener('click', () => pb.captureWithCountdown());

  document.querySelectorAll('[data-frame-id]').forEach((btn) => {
    btn.addEventListener('click', () => {
      const fr = FRAMES.find((f) => f.id === Number(btn.dataset.frameId));
      if (!fr) return;
      if (fr.mode && fr.mode !== pb.mode) {
        pb.setMode(fr.mode);
      }
      pb.setFrame(fr);
    });
  });

  // Populate sticker tray
  const tray = document.getElementById('pbStickerTray');
  window.RMUTPhotobooth.getStickersCatalog().forEach((stk) => {
    const b = document.createElement('button');
    b.type = 'button';
    b.className = 'pb-pill-btn';
    b.textContent = '+ ' + stk.label;
    b.addEventListener('click', () => pb.addSticker(stk.id));
    tray.appendChild(b);
  });

  stickerTools.addEventListener('click', (e) => {
    const act = e.target && e.target.dataset && e.target.dataset.stkAct;
    if (!act) return;
    if (act === 'bigger') pb.scaleSelectedSticker(0.15);
    if (act === 'smaller') pb.scaleSelectedSticker(-0.15);
    if (act === 'rotate') pb.rotateSelectedSticker(15);
    if (act === 'remove') pb.removeSticker();
  });

  downloadBtn.addEventListener('click', async () => {
    try {
      await pb.download();
      toast('บันทึกรูปภาพเรียบร้อยแล้ว', 'success');
    } catch (_) {}
  });

  shareBtn.addEventListener('click', async () => {
    try {
      const res = await pb.share();
      if (res.shared) {
        toast('แชร์ภาพสำเร็จ!', 'success');
      } else if (res.reason === 'unsupported') {
        toast('อุปกรณ์นี้ไม่รองรับการแชร์ตรง ระบบดาวน์โหลดไฟล์ให้แล้ว', 'info');
      }
    } catch (_) {}
  });
});
</script>

<?php render_app_footer(); ?>
