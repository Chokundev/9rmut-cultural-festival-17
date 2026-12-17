<?php
/**
 * Module 5: Survival Guide & Auto Host Contacts
 * คู่มือเอาตัวรอดในงาน (ข้อมูลพี่เลี้ยง/รถตู้/โรงแรมตาม มทร., Wi-Fi 1-Tap Copy, รถรับส่ง, แผนที่, สถานที่สำคัญ, ฉุกเฉิน)
 */

require_once __DIR__ . '/includes/user_auth.php';
require_once __DIR__ . '/includes/app_layout.php';

$user = current_user();
$pdo = db();
$unisTable = tbl('universities');
$survTable = tbl('survival_items');

// โหลดรายชื่อ 9 มทร. และข้อมูล host_contact_json
$uniRows = $pdo->query(
    "SELECT id, code, short_name, full_name, color_hex, host_contact_json
     FROM {$unisTable}
     ORDER BY id ASC"
)->fetchAll();

$universities = [];
foreach ($uniRows as $u) {
    $hc = json_decode((string)($u['host_contact_json'] ?? ''), true);
    if (!is_array($hc)) {
        $hc = [];
    }
    $universities[] = [
        'id'              => (int)$u['id'],
        'code'            => (string)($u['code'] ?? ''),
        'short_name'      => (string)$u['short_name'],
        'full_name'       => (string)$u['full_name'],
        'color_hex'       => (string)($u['color_hex'] ?: '#4E2C70'),
        'mentor_name'     => (string)($hc['mentor_name'] ?? $hc['coordinator'] ?? '—'),
        'mentor_phone'    => (string)($hc['mentor_phone'] ?? $hc['phone'] ?? ''),
        'mentor_line'     => (string)($hc['mentor_line'] ?? $hc['line'] ?? ''),
        'van_driver_name' => (string)($hc['van_driver_name'] ?? $hc['van_driver'] ?? '—'),
        'van_phone'       => (string)($hc['van_phone'] ?? ''),
        'van_plate'       => (string)($hc['van_plate'] ?? ''),
        'hotel_name'      => (string)($hc['hotel_name'] ?? $hc['hotel'] ?? '—'),
    ];
}

$userUniId = $user ? (int)($user['university_id'] ?? ($user['rmut_id'] ?? 0)) : 0;
$selectedUniId = isset($_GET['uni']) ? (int)$_GET['uni'] : $userUniId;
if ($selectedUniId <= 0 && !empty($universities)) {
    $selectedUniId = $universities[0]['id'];
}

$selectedUni = $universities[0] ?? null;
foreach ($universities as $u) {
    if ($u['id'] === $selectedUniId) {
        $selectedUni = $u;
        break;
    }
}

// โหลดรายการคู่มือเอาตัวรอด
$survRows = $pdo->query(
    "SELECT id, category, title, subtitle, detail, meta_json, sort_order
     FROM {$survTable}
     WHERE is_active = 1
     ORDER BY sort_order ASC, id ASC"
)->fetchAll();

$byCategory = [
    'WIFI'      => [],
    'SHUTTLE'   => [],
    'MAP'       => [],
    'PLACE'     => [],
    'EMERGENCY' => [],
];

foreach ($survRows as $row) {
    $cat = (string)$row['category'];
    $meta = json_decode((string)($row['meta_json'] ?? ''), true);
    $row['meta'] = is_array($meta) ? $meta : [];
    if (isset($byCategory[$cat])) {
        $byCategory[$cat][] = $row;
    }
}

function guide_clean_tel(string $phone): string
{
    return preg_replace('/[^0-9+]/', '', $phone) ?? '';
}

function guide_maps_url(array $item): string
{
    $meta = $item['meta'] ?? [];
    if (!empty($meta['maps_url'])) {
        return (string)$meta['maps_url'];
    }
    if (isset($meta['lat'], $meta['lng'])) {
        return 'https://www.google.com/maps/search/?api=1&query=' . rawurlencode($meta['lat'] . ',' . $meta['lng']);
    }
    $q = trim((string)$item['title'] . ' ' . (string)($item['subtitle'] ?? ''));
    return 'https://www.google.com/maps/search/?api=1&query=' . rawurlencode($q);
}

render_app_header('คู่มือเอาตัวรอดในงาน', 'guide', $user);
?>

<style>
  .guide-subpill { margin-bottom: 14px; }
  .guide-host-card {
    position: relative;
    background: linear-gradient(150deg, #2D1846 0%, #3A1F57 60%, #4E2C70 100%);
    color: #fff;
    border: 1.5px solid rgba(221, 183, 94, .45);
    border-radius: var(--radius-lg);
    padding: 18px 16px;
    box-shadow: var(--shadow-card);
  }
  .guide-host-top {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 10px;
    flex-wrap: wrap;
    margin-bottom: 12px;
  }
  .guide-uni-badge {
    display: inline-flex;
    align-items: center;
    gap: 7px;
    padding: 5px 12px;
    border-radius: 999px;
    background: rgba(255, 255, 255, .14);
    border: 1px solid rgba(243, 227, 184, .35);
    font-size: .82rem;
    font-weight: 600;
    color: var(--gold-pale);
  }
  .guide-uni-dot {
    width: 10px;
    height: 10px;
    border-radius: 50%;
    border: 1px solid #fff;
    flex: none;
  }
  .guide-host-select {
    background: rgba(255, 255, 255, .95);
    color: var(--purple-ink);
    border: 1px solid var(--gold-light);
    border-radius: 12px;
    min-height: 44px;
    padding: 8px 12px;
    font-family: var(--font-body);
    font-size: .88rem;
    font-weight: 600;
    width: 100%;
    margin-bottom: 12px;
  }
  .guide-host-grid {
    display: flex;
    flex-direction: column;
    gap: 10px;
  }
  .guide-host-box {
    background: rgba(255, 255, 255, .1);
    border: 1px solid rgba(255, 255, 255, .14);
    border-radius: 14px;
    padding: 12px;
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: space-between;
    gap: 10px;
  }
  .guide-host-info {
    flex: 1 1 210px;
    min-width: 0;
  }
  .guide-host-label {
    font-size: .74rem;
    color: var(--gold-pale);
    font-weight: 600;
    letter-spacing: .02em;
  }
  .guide-host-val {
    font-size: .95rem;
    font-weight: 600;
    color: #fff;
    margin-top: 2px;
  }
  .guide-host-sub {
    font-size: .8rem;
    color: rgba(255, 255, 255, .82);
    margin-top: 2px;
  }
  .guide-host-actions {
    display: flex;
    align-items: center;
    gap: 8px;
    flex-wrap: wrap;
    flex: 0 1 auto;
  }
  @media (max-width: 480px) {
    .guide-host-actions {
      width: 100%;
    }
  }
  .guide-tel-btn {
    display: inline-flex;
    align-items: center;
    gap: 5px;
    min-height: 40px;
    padding: 0 12px;
    border-radius: 999px;
    background: var(--grad-gold);
    color: var(--purple-deep);
    font-weight: 700;
    font-size: .82rem;
    text-decoration: none;
  }
  .guide-copy-btn {
    display: inline-flex;
    align-items: center;
    gap: 5px;
    min-height: 40px;
    padding: 0 12px;
    border-radius: 999px;
    background: rgba(255, 255, 255, .16);
    color: #fff;
    border: 1px solid rgba(255, 255, 255, .28);
    font-family: var(--font-body);
    font-size: .8rem;
    font-weight: 600;
    cursor: pointer;
  }

  .wifi-row {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 10px;
    padding: 10px 12px;
    background: var(--cream);
    border-radius: 12px;
    margin-top: 8px;
  }
  .wifi-code {
    font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace;
    font-size: .92rem;
    font-weight: 700;
    color: var(--purple-ink);
    word-break: break-all;
  }

  .filter-pills {
    display: flex;
    gap: 6px;
    flex-wrap: wrap;
    margin-bottom: 10px;
  }
  .filter-pill {
    min-height: 38px;
    padding: 6px 13px;
    border-radius: 999px;
    border: 1px solid var(--hairline);
    background: var(--cream);
    color: var(--purple-ink);
    font-family: var(--font-body);
    font-size: .82rem;
    font-weight: 600;
    cursor: pointer;
  }
  .filter-pill.is-active {
    background: var(--purple);
    color: #fff;
    border-color: var(--purple);
  }

  .map-preview-box {
    margin-top: 10px;
    border-radius: 14px;
    overflow: hidden;
    border: 1px solid var(--hairline);
    background: linear-gradient(135deg, #F5EDDC 0%, #EFE3CA 100%);
    cursor: pointer;
  }
  .map-preview-box img {
    width: 100%;
    max-height: 210px;
    object-fit: cover;
  }
  .map-schematic {
    padding: 18px 14px;
    text-align: center;
  }
  .map-pins-row {
    display: flex;
    justify-content: center;
    gap: 8px;
    flex-wrap: wrap;
    margin-top: 8px;
  }
  .map-pin-chip {
    background: #fff;
    border: 1px solid var(--hairline);
    border-radius: 999px;
    padding: 4px 10px;
    font-size: .78rem;
    font-weight: 600;
    color: var(--purple-ink);
  }

  .emg-card {
    border-color: rgba(180, 35, 24, .28);
    background: linear-gradient(180deg, #FFFDFD 0%, #FEF5F4 100%);
  }
  .emg-card .phone-pill {
    background: var(--danger);
    color: #fff;
  }
</style>

<!-- Sub-pill switcher between Guide and Boards -->
<nav class="app-tabs guide-subpill" aria-label="สลับหน้าคู่มือและบอร์ด">
  <a href="<?= e(base_url('guide.php')) ?>" class="app-tab-btn is-active" style="display:flex;align-items:center;justify-content:center;text-decoration:none;">
    คู่มือเอาตัวรอด
  </a>
  <a href="<?= e(base_url('boards.php')) ?>" class="app-tab-btn" style="display:flex;align-items:center;justify-content:center;text-decoration:none;">
    บอร์ดโน้ต &amp; ของหาย
  </a>
</nav>

<!-- 1. Auto Host Contact Card -->
<?php if ($selectedUni): ?>
<section class="guide-host-card" aria-labelledby="hostCardTitle">
  <div class="guide-host-top">
    <div>
      <h2 id="hostCardTitle" style="color:var(--gold-pale);font-size:1.05rem;">ข้อมูลติดต่อเจ้าภาพประจำ มทร.</h2>
      <p style="font-size:.8rem;color:rgba(255,255,255,.78);">แสดงอัตโนมัติตามสังกัดของคุณ หรือเลือกดูของ มทร. อื่นได้</p>
    </div>
    <span class="guide-uni-badge" id="hostUniBadge">
      <span class="guide-uni-dot" id="hostUniDot" style="background:<?= e($selectedUni['color_hex']) ?>;"></span>
      <span id="hostUniLabel"><?= e($selectedUni['short_name']) ?></span>
    </span>
  </div>

  <label for="hostUniSelect" class="sr-only" style="position:absolute;width:1px;height:1px;overflow:hidden;clip:rect(0,0,0,0);">เลือกมหาวิทยาลัยเทคโนโลยีราชมงคล</label>
  <select id="hostUniSelect" class="guide-host-select">
    <?php foreach ($universities as $u): ?>
      <option value="<?= (int)$u['id'] ?>" <?= $u['id'] === $selectedUni['id'] ? 'selected' : '' ?>>
        <?= e($u['short_name']) ?><?= $u['id'] === $userUniId ? ' (มทร. ของคุณ)' : '' ?> — <?= e($u['full_name']) ?>
      </option>
    <?php endforeach; ?>
  </select>

  <div class="guide-host-grid" id="hostContactBody">
    <div class="guide-host-box">
      <div class="guide-host-info">
        <div class="guide-host-label">พี่เลี้ยงประสานงานเจ้าภาพ</div>
        <div class="guide-host-val" id="hcMentorName"><?= e($selectedUni['mentor_name']) ?></div>
        <div class="guide-host-sub" id="hcMentorLine">
          <?= $selectedUni['mentor_line'] !== '' ? 'LINE: ' . e($selectedUni['mentor_line']) : '—' ?>
        </div>
      </div>
      <div class="guide-host-actions">
        <button type="button" class="guide-copy-btn" id="hcCopyLineBtn" data-copy-val="<?= e($selectedUni['mentor_line']) ?>" <?= $selectedUni['mentor_line'] === '' ? 'hidden' : '' ?>>
          คัดลอก LINE
        </button>
        <a href="tel:<?= e(guide_clean_tel($selectedUni['mentor_phone'])) ?>" class="guide-tel-btn" id="hcMentorPhoneBtn" <?= $selectedUni['mentor_phone'] === '' ? 'hidden' : '' ?>>
          โทร <?= e($selectedUni['mentor_phone']) ?>
        </a>
      </div>
    </div>

    <div class="guide-host-box">
      <div class="guide-host-info">
        <div class="guide-host-label">รถตู้รับ–ส่งประจำทัพ</div>
        <div class="guide-host-val" id="hcVanDriver"><?= e($selectedUni['van_driver_name']) ?></div>
        <div class="guide-host-sub" id="hcVanPlate" <?= $selectedUni['van_plate'] === '' ? 'hidden' : '' ?>>
          ทะเบียน: <?= e($selectedUni['van_plate']) ?>
        </div>
      </div>
      <div class="guide-host-actions">
        <a href="tel:<?= e(guide_clean_tel($selectedUni['van_phone'])) ?>" class="guide-tel-btn" id="hcVanPhoneBtn" <?= $selectedUni['van_phone'] === '' ? 'hidden' : '' ?>>
          โทร <?= e($selectedUni['van_phone']) ?>
        </a>
      </div>
    </div>

    <div class="guide-host-box">
      <div class="guide-host-info">
        <div class="guide-host-label">โรงแรมที่พัก</div>
        <div class="guide-host-val" id="hcHotelName"><?= e($selectedUni['hotel_name']) ?></div>
      </div>
    </div>
  </div>
</section>
<?php endif; ?>

<!-- 2. Wi-Fi 1-Tap Copy -->
<div class="app-section-head">
  <h2>Wi-Fi ภายในงาน (แตะเพื่อคัดลอก)</h2>
</div>
<?php if (empty($byCategory['WIFI'])): ?>
  <div class="app-empty">ยังไม่มีข้อมูล Wi-Fi ในระบบ</div>
<?php else: ?>
  <?php foreach ($byCategory['WIFI'] as $item): ?>
    <?php
      $ssid = (string)($item['meta']['ssid'] ?? $item['title']);
      $pass = (string)($item['meta']['pass'] ?? $item['meta']['password'] ?? '');
    ?>
    <article class="guide-card">
      <h3 style="font-size:1rem;"><?= e($item['title']) ?></h3>
      <?php if (!empty($item['detail'])): ?>
        <p class="app-section-sub" style="margin-top:3px;"><?= e($item['detail']) ?></p>
      <?php endif; ?>
      <div class="wifi-row">
        <div>
          <div style="font-size:.74rem;color:var(--muted);">ชื่อเครือข่าย (SSID)</div>
          <div class="wifi-code"><?= e($ssid) ?></div>
        </div>
        <button type="button" class="app-btn app-btn-tonal app-btn-sm" data-copy-text="<?= e($ssid) ?>" data-copy-msg="คัดลอกชื่อ Wi-Fi แล้ว">
          คัดลอก SSID
        </button>
      </div>
      <?php if ($pass !== ''): ?>
        <div class="wifi-row">
          <div>
            <div style="font-size:.74rem;color:var(--muted);">รหัสผ่าน (Password)</div>
            <div class="wifi-code"><?= e($pass) ?></div>
          </div>
          <button type="button" class="app-btn app-btn-primary app-btn-sm" data-copy-text="<?= e($pass) ?>" data-copy-msg="คัดลอกรหัสผ่าน Wi-Fi แล้ว">
            คัดลอกรหัส
          </button>
        </div>
      <?php endif; ?>
    </article>
  <?php endforeach; ?>
<?php endif; ?>

<!-- 3. Shuttle Schedule -->
<div class="app-section-head">
  <h2>ตารางรถรับ–ส่ง</h2>
</div>
<?php if (empty($byCategory['SHUTTLE'])): ?>
  <div class="app-empty">ยังไม่มีข้อมูลตารางรถรับ–ส่ง</div>
<?php else: ?>
  <?php foreach ($byCategory['SHUTTLE'] as $item): ?>
    <article class="van-card">
      <div class="van-row" style="align-items:flex-start;">
        <div>
          <h3 style="font-size:.98rem;"><?= e($item['title']) ?></h3>
          <?php if (!empty($item['subtitle'])): ?>
            <p style="font-size:.86rem;font-weight:600;color:var(--purple);margin-top:3px;"><?= e($item['subtitle']) ?></p>
          <?php endif; ?>
          <?php if (!empty($item['detail'])): ?>
            <p class="app-section-sub" style="margin-top:4px;"><?= e($item['detail']) ?></p>
          <?php endif; ?>
        </div>
        <?php if (!empty($item['meta']['interval_min'])): ?>
          <span class="role-badge" style="background:var(--purple-soft);color:var(--purple-ink);border-color:var(--hairline);">
            ทุก <?= e(th_digits((string)$item['meta']['interval_min'])) ?> นาที
          </span>
        <?php endif; ?>
      </div>
    </article>
  <?php endforeach; ?>
<?php endif; ?>

<!-- 4. Event Map (Tap-to-Zoom Modal) -->
<div class="app-section-head">
  <h2>แผนที่จุดจัดงาน</h2>
</div>
<?php if (empty($byCategory['MAP'])): ?>
  <div class="app-empty">ยังไม่มีข้อมูลแผนที่งาน</div>
<?php else: ?>
  <?php foreach ($byCategory['MAP'] as $item): ?>
    <?php
      $mapImg = !empty($item['meta']['image_url']) ? base_url((string)$item['meta']['image_url']) : '';
      $mapsLink = guide_maps_url($item);
    ?>
    <article class="guide-card">
      <h3 style="font-size:1rem;"><?= e($item['title']) ?></h3>
      <?php if (!empty($item['subtitle'])): ?>
        <p style="font-size:.85rem;color:var(--purple);font-weight:600;margin-top:2px;"><?= e($item['subtitle']) ?></p>
      <?php endif; ?>
      <?php if (!empty($item['detail'])): ?>
        <p class="app-section-sub" style="margin-top:4px;"><?= e($item['detail']) ?></p>
      <?php endif; ?>

      <div class="map-preview-box" role="button" tabindex="0"
           data-map-zoom="1"
           data-map-title="<?= e($item['title']) ?>"
           data-map-subtitle="<?= e((string)($item['subtitle'] ?? '')) ?>"
           data-map-detail="<?= e((string)($item['detail'] ?? '')) ?>"
           data-map-img="<?= e($mapImg) ?>"
           data-map-url="<?= e($mapsLink) ?>">
        <?php if ($mapImg !== ''): ?>
          <img src="<?= e($mapImg) ?>" alt="<?= e($item['title']) ?>">
        <?php else: ?>
          <div class="map-schematic">
            <div style="font-weight:700;color:var(--purple-ink);">แตะเพื่อดูแผนที่ขยายใหญ่</div>
            <div class="map-pins-row">
              <span class="map-pin-chip">ศูนย์เทเวศร์</span>
              <span class="map-pin-chip">ศูนย์โชติเวช</span>
              <span class="map-pin-chip">ลานคนเมือง กทม.</span>
            </div>
          </div>
        <?php endif; ?>
      </div>

      <div style="display:flex;gap:8px;flex-wrap:wrap;margin-top:10px;">
        <button type="button" class="app-btn app-btn-tonal app-btn-sm" style="flex:1;"
                data-map-zoom="1"
                data-map-title="<?= e($item['title']) ?>"
                data-map-subtitle="<?= e((string)($item['subtitle'] ?? '')) ?>"
                data-map-detail="<?= e((string)($item['detail'] ?? '')) ?>"
                data-map-img="<?= e($mapImg) ?>"
                data-map-url="<?= e($mapsLink) ?>">
          ขยายแผนที่
        </button>
        <a href="<?= e($mapsLink) ?>" target="_blank" rel="noopener noreferrer" class="app-btn app-btn-primary app-btn-sm" style="flex:1;">
          เปิด Google Maps
        </a>
      </div>
    </article>
  <?php endforeach; ?>
<?php endif; ?>

<!-- 5. Important Places -->
<div class="app-section-head">
  <h2>สถานที่สำคัญ &amp; จุดบริการ</h2>
</div>
<div class="filter-pills" id="placeFilterPills" role="group" aria-label="กรองสถานที่สำคัญ">
  <button type="button" class="filter-pill is-active" data-place-filter="ALL">ทั้งหมด</button>
  <button type="button" class="filter-pill" data-place-filter="FOOD">อาหาร</button>
  <button type="button" class="filter-pill" data-place-filter="STORE">ร้านค้า</button>
  <button type="button" class="filter-pill" data-place-filter="PHARMACY">ร้านยา</button>
  <button type="button" class="filter-pill" data-place-filter="CLINIC">จุดพยาบาล</button>
</div>

<div id="placeList">
<?php if (empty($byCategory['PLACE'])): ?>
  <div class="app-empty">ยังไม่มีข้อมูลสถานที่สำคัญ</div>
<?php else: ?>
  <?php foreach ($byCategory['PLACE'] as $item): ?>
    <?php
      $placeType = strtoupper(trim((string)($item['meta']['place_type'] ?? ($item['meta']['type'] ?? ''))));
      if ($placeType === '') {
          // อนุมานหมวดหมู่เบื้องต้นกรณีไม่ได้ระบุ place_type ใน meta_json
          $combined = $item['title'] . ' ' . ($item['subtitle'] ?? '') . ' ' . ($item['detail'] ?? '');
          if (mb_strpos($combined, 'พยาบาล') !== false || mb_strpos($combined, 'คลินิก') !== false) {
              $placeType = 'CLINIC';
          } elseif (mb_strpos($combined, 'ยา') !== false) {
              $placeType = 'PHARMACY';
          } elseif (mb_strpos($combined, 'อาหาร') !== false || mb_strpos($combined, 'กิน') !== false) {
              $placeType = 'FOOD';
          } elseif (mb_strpos($combined, 'ร้าน') !== false || mb_strpos($combined, 'เซเว่น') !== false) {
              $placeType = 'STORE';
          } else {
              $placeType = 'OTHER';
          }
      }
      $mapsLink = guide_maps_url($item);
    ?>
    <article class="guide-card place-card" data-place-type="<?= e($placeType) ?>">
      <div style="display:flex;justify-content:space-between;align-items:flex-start;gap:10px;">
        <div>
          <h3 style="font-size:.98rem;"><?= e($item['title']) ?></h3>
          <?php if (!empty($item['subtitle'])): ?>
            <p style="font-size:.84rem;color:var(--purple);font-weight:600;margin-top:2px;"><?= e($item['subtitle']) ?></p>
          <?php endif; ?>
        </div>
        <a href="<?= e($mapsLink) ?>" target="_blank" rel="noopener noreferrer" class="app-btn app-btn-outline app-btn-sm" style="flex:none;min-height:36px;padding:0 12px;font-size:.78rem;">
          นำทาง
        </a>
      </div>
      <?php if (!empty($item['detail'])): ?>
        <p class="app-section-sub" style="margin-top:6px;"><?= e($item['detail']) ?></p>
      <?php endif; ?>
    </article>
  <?php endforeach; ?>
  <div class="app-empty" id="placeFilterEmpty" hidden>ไม่พบสถานที่ในหมวดหมู่นี้</div>
<?php endif; ?>
</div>

<!-- 6. Emergency Contacts -->
<div class="app-section-head">
  <h2>เบอร์ติดต่อฉุกเฉิน</h2>
</div>
<?php if (empty($byCategory['EMERGENCY'])): ?>
  <div class="app-empty">ยังไม่มีข้อมูลเบอร์ฉุกเฉิน</div>
<?php else: ?>
  <?php foreach ($byCategory['EMERGENCY'] as $item): ?>
    <?php
      $phone = (string)($item['meta']['phone'] ?? '');
      $cleanTel = guide_clean_tel($phone);
    ?>
    <article class="guide-card emg-card">
      <div class="mentor-row">
        <div style="min-width:0;">
          <h3 style="font-size:.98rem;color:var(--danger);"><?= e($item['title']) ?></h3>
          <?php if (!empty($item['subtitle'])): ?>
            <p style="font-size:.85rem;font-weight:600;color:var(--ink);margin-top:2px;"><?= e($item['subtitle']) ?></p>
          <?php endif; ?>
          <?php if (!empty($item['detail'])): ?>
            <p class="app-section-sub" style="margin-top:4px;"><?= e($item['detail']) ?></p>
          <?php endif; ?>
        </div>
        <?php if ($cleanTel !== ''): ?>
          <a href="tel:<?= e($cleanTel) ?>" class="phone-pill">โทร <?= e($phone) ?></a>
        <?php endif; ?>
      </div>
    </article>
  <?php endforeach; ?>
<?php endif; ?>

<script>
(function () {
  'use strict';

  var universities = <?= json_encode($universities, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;
  var uniMap = {};
  universities.forEach(function (u) { uniMap[String(u.id)] = u; });

  function cleanTel(phone) {
    return String(phone || '').replace(/[^0-9+]/g, '');
  }

  var selectEl = document.getElementById('hostUniSelect');
  if (selectEl) {
    selectEl.addEventListener('change', function () {
      var u = uniMap[String(selectEl.value)];
      if (!u) return;
      document.getElementById('hostUniDot').style.background = u.color_hex || '#4E2C70';
      document.getElementById('hostUniLabel').textContent = u.short_name || '';
      document.getElementById('hcMentorName').textContent = u.mentor_name || '—';

      var lineEl = document.getElementById('hcMentorLine');
      lineEl.textContent = u.mentor_line ? ('LINE: ' + u.mentor_line) : '—';

      var copyLineBtn = document.getElementById('hcCopyLineBtn');
      if (u.mentor_line) {
        copyLineBtn.hidden = false;
        copyLineBtn.setAttribute('data-copy-val', u.mentor_line);
      } else {
        copyLineBtn.hidden = true;
      }

      var mPhoneBtn = document.getElementById('hcMentorPhoneBtn');
      if (u.mentor_phone) {
        mPhoneBtn.hidden = false;
        mPhoneBtn.href = 'tel:' + cleanTel(u.mentor_phone);
        mPhoneBtn.textContent = 'โทร ' + u.mentor_phone;
      } else {
        mPhoneBtn.hidden = true;
      }

      document.getElementById('hcVanDriver').textContent = u.van_driver_name || '—';
      var plateEl = document.getElementById('hcVanPlate');
      if (u.van_plate) {
        plateEl.hidden = false;
        plateEl.textContent = 'ทะเบียน: ' + u.van_plate;
      } else {
        plateEl.hidden = true;
      }

      var vPhoneBtn = document.getElementById('hcVanPhoneBtn');
      if (u.van_phone) {
        vPhoneBtn.hidden = false;
        vPhoneBtn.href = 'tel:' + cleanTel(u.van_phone);
        vPhoneBtn.textContent = 'โทร ' + u.van_phone;
      } else {
        vPhoneBtn.hidden = true;
      }

      document.getElementById('hcHotelName').textContent = u.hotel_name || '—';
    });
  }

  var copyLineBtn = document.getElementById('hcCopyLineBtn');
  if (copyLineBtn) {
    copyLineBtn.addEventListener('click', function () {
      var val = copyLineBtn.getAttribute('data-copy-val');
      if (val && window.RMUT_APP) {
        window.RMUT_APP.copyText(val, 'คัดลอก LINE ID แล้ว');
      }
    });
  }

  document.querySelectorAll('[data-copy-text]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var text = btn.getAttribute('data-copy-text');
      var msg = btn.getAttribute('data-copy-msg') || 'คัดลอกแล้ว';
      if (window.RMUT_APP) {
        window.RMUT_APP.copyText(text, msg);
      }
    });
  });

  // Tap-to-zoom Map modal
  document.querySelectorAll('[data-map-zoom]').forEach(function (el) {
    function openMapModal() {
      var title = el.getAttribute('data-map-title') || 'แผนที่งาน';
      var sub = el.getAttribute('data-map-subtitle') || '';
      var detail = el.getAttribute('data-map-detail') || '';
      var img = el.getAttribute('data-map-img') || '';
      var url = el.getAttribute('data-map-url') || '';

      var wrap = document.createElement('div');
      wrap.style.display = 'flex';
      wrap.style.flexDirection = 'column';
      wrap.style.gap = '12px';

      if (img) {
        var imgEl = document.createElement('img');
        imgEl.src = img;
        imgEl.alt = title;
        imgEl.style.width = '100%';
        imgEl.style.borderRadius = '14px';
        imgEl.style.border = '1px solid var(--hairline)';
        wrap.appendChild(imgEl);
      } else {
        var box = document.createElement('div');
        box.style.padding = '18px';
        box.style.borderRadius = '14px';
        box.style.background = 'var(--cream)';
        box.style.border = '1px solid var(--hairline)';
        box.innerHTML =
          '<p style="font-weight:700;color:var(--purple-ink);margin-bottom:8px;">จุดจัดงานหลัก ๓ แห่ง</p>' +
          '<ul style="margin:0;padding-left:18px;font-size:.9rem;line-height:1.7;">' +
          '<li><strong>มทร.พระนคร ศูนย์เทเวศร์</strong> — ลงทะเบียน &amp; จุดขึ้นรถตู้</li>' +
          '<li><strong>มทร.พระนคร ศูนย์โชติเวช ชั้น ๔</strong> — พิธีเปิดสัมมนา &amp; MOA</li>' +
          '<li><strong>ลานคนเมือง ศาลาว่าการ กทม.</strong> — พิธีเปิด &amp; การแสดงคืนวัฒนธรรม</li>' +
          '</ul>';
        wrap.appendChild(box);
      }

      if (sub) {
        var pSub = document.createElement('p');
        pSub.style.fontWeight = '600';
        pSub.style.color = 'var(--purple)';
        pSub.textContent = sub;
        wrap.appendChild(pSub);
      }
      if (detail) {
        var pDet = document.createElement('p');
        pDet.style.fontSize = '.9rem';
        pDet.style.color = 'var(--muted)';
        pDet.textContent = detail;
        wrap.appendChild(pDet);
      }
      if (url) {
        var link = document.createElement('a');
        link.href = url;
        link.target = '_blank';
        link.rel = 'noopener noreferrer';
        link.className = 'app-btn app-btn-primary app-btn-block';
        link.textContent = 'เปิดนำทางใน Google Maps';
        wrap.appendChild(link);
      }

      if (window.RMUT_APP) {
        window.RMUT_APP.openModal({ title: title, node: wrap });
      }
    }

    el.addEventListener('click', openMapModal);
    el.addEventListener('keydown', function (e) {
      if (e.key === 'Enter' || e.key === ' ') {
        e.preventDefault();
        openMapModal();
      }
    });
  });

  // Important Places filter
  var placePills = document.querySelectorAll('#placeFilterPills [data-place-filter]');
  var placeCards = document.querySelectorAll('#placeList .place-card');
  var placeEmpty = document.getElementById('placeFilterEmpty');

  placePills.forEach(function (pill) {
    pill.addEventListener('click', function () {
      var filter = pill.getAttribute('data-place-filter');
      placePills.forEach(function (p) { p.classList.toggle('is-active', p === pill); });
      var shown = 0;
      placeCards.forEach(function (card) {
        var type = card.getAttribute('data-place-type') || '';
        var match = (filter === 'ALL' || type === filter);
        card.hidden = !match;
        if (match) shown++;
      });
      if (placeEmpty) {
        placeEmpty.hidden = shown > 0;
      }
    });
  });
})();
</script>

<?php render_app_footer(); ?>
