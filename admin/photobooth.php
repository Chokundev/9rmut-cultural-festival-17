<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/includes/layout.php';
$admin = require_admin();
$pdo = db();
$framesTable = tbl('photobooth_frames');
$unisTable   = tbl('universities');
$ok = $err = '';

// ตรวจสอบคอลัมน์ sticker_path ใน rmut17_photobooth_frames
try {
    $hasStickerCol = (bool)$pdo->query("SHOW COLUMNS FROM {$framesTable} LIKE 'sticker_path'")->fetch();
    if (!$hasStickerCol) {
        $pdo->exec("ALTER TABLE {$framesTable} ADD COLUMN sticker_path VARCHAR(255) DEFAULT NULL AFTER overlay_path");
    }
} catch (Throwable $e) {
    // ดำเนินการต่อแม้ไม่มีสิทธิ์ ALTER
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify()) {
        $err = 'CSRF token ไม่ถูกต้อง';
    } elseif (isset($_POST['toggle_id'])) {
        $id = (int)$_POST['toggle_id'];
        $pdo->prepare("UPDATE {$framesTable} SET is_active = 1 - is_active WHERE id = ?")->execute([$id]);
        log_activity($admin['id'], $admin['email'], 'update', 'photobooth_frame', $id, 'สลับสถานะกรอบรูป ID ' . $id);
        $ok = 'อัปเดตสถานะกรอบรูปแล้ว';
    } elseif (isset($_POST['delete_id'])) {
        $id = (int)$_POST['delete_id'];
        $pdo->prepare("DELETE FROM {$framesTable} WHERE id = ?")->execute([$id]);
        log_activity($admin['id'], $admin['email'], 'delete', 'photobooth_frame', $id, 'ลบกรอบรูป ID ' . $id);
        $ok = 'ลบกรอบรูปเรียบร้อยแล้ว';
    } else {
        $id         = (int)($_POST['id'] ?? 0);
        $title      = trim((string)($_POST['title'] ?? ''));
        $slugInput  = trim((string)($_POST['slug'] ?? ''));
        $layoutType = (string)($_POST['layout_type'] ?? 'SINGLE');
        if (!in_array($layoutType, ['SINGLE', 'FOUR_CUT'], true)) {
            $layoutType = 'SINGLE';
        }
        $unlockRule = (string)($_POST['unlock_rule'] ?? 'FREE');
        if (!in_array($unlockRule, ['FREE', 'STAMP_UNI', 'STAMP_COUNT'], true)) {
            $unlockRule = 'FREE';
        }
        $unlockUniId = $unlockRule === 'STAMP_UNI' ? ((int)($_POST['unlock_university_id'] ?? 0) ?: null) : null;
        $unlockCount = $unlockRule === 'STAMP_COUNT' ? max(1, min(9, (int)($_POST['unlock_stamp_count'] ?? 5))) : null;
        $accentColor = trim((string)($_POST['accent_color'] ?? '#7C3AED'));
        if (!preg_match('/^#[0-9A-Fa-f]{6}$/', $accentColor)) {
            $accentColor = '#7C3AED';
        }
        $sortOrder = max(0, (int)($_POST['sort_order'] ?? 1));
        $isActive  = isset($_POST['is_active']) ? 1 : 0;

        if ($title === '') {
            $err = 'กรุณากรอกชื่อกรอบรูป';
        } elseif ($unlockRule === 'STAMP_UNI' && !$unlockUniId) {
            $err = 'กรุณาเลือก มทร. ที่ใช้ปลดล็อกกรอบรูป';
        } else {
            $maxBytes = (int)(app_config()['upload']['max_bytes'] ?? 10485760);
            $upOverlay = handle_upload($_FILES['overlay_file'] ?? [], 'frames', ['image/png' => 'png'], $maxBytes);
            $upSticker = handle_upload($_FILES['sticker_file'] ?? [], 'frames', ['image/png' => 'png'], $maxBytes);

            if (!$upOverlay['ok']) {
                $err = 'Overlay PNG: ' . $upOverlay['error'];
            } elseif (!$upSticker['ok']) {
                $err = 'Sticker PNG: ' . $upSticker['error'];
            } else {
                $clearOverlay = isset($_POST['clear_overlay']);
                $clearSticker = isset($_POST['clear_sticker']);

                try {
                    if ($id > 0) {
                        $sets = [
                            'title = ?',
                            'layout_type = ?',
                            'unlock_rule = ?',
                            'unlock_university_id = ?',
                            'unlock_stamp_count = ?',
                            'accent_color = ?',
                            'sort_order = ?',
                            'is_active = ?',
                        ];
                        $params = [
                            $title,
                            $layoutType,
                            $unlockRule,
                            $unlockUniId,
                            $unlockCount,
                            $accentColor,
                            $sortOrder,
                            $isActive,
                        ];
                        if ($slugInput !== '') {
                            $sets[] = 'slug = ?';
                            $params[] = slugify($slugInput);
                        }
                        if ($upOverlay['path']) {
                            $sets[] = 'overlay_path = ?';
                            $params[] = $upOverlay['path'];
                        } elseif ($clearOverlay) {
                            $sets[] = 'overlay_path = NULL';
                        }
                        if ($upSticker['path']) {
                            $sets[] = 'sticker_path = ?';
                            $params[] = $upSticker['path'];
                        } elseif ($clearSticker) {
                            $sets[] = 'sticker_path = NULL';
                        }
                        $params[] = $id;
                        $pdo->prepare("UPDATE {$framesTable} SET " . implode(', ', $sets) . ' WHERE id = ?')->execute($params);
                        log_activity($admin['id'], $admin['email'], 'update', 'photobooth_frame', $id, $title);
                        $ok = 'อัปเดตกรอบรูปเรียบร้อยแล้ว';
                    } else {
                        $slug = $slugInput !== '' ? slugify($slugInput) : (slugify($title) . '-' . substr(bin2hex(random_bytes(2)), 0, 4));
                        $stmt = $pdo->prepare(
                            "INSERT INTO {$framesTable}
                             (slug, title, layout_type, unlock_rule, unlock_university_id, unlock_stamp_count, overlay_path, sticker_path, accent_color, sort_order, is_active)
                             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
                        );
                        $stmt->execute([
                            $slug,
                            $title,
                            $layoutType,
                            $unlockRule,
                            $unlockUniId,
                            $unlockCount,
                            $upOverlay['path'],
                            $upSticker['path'],
                            $accentColor,
                            $sortOrder,
                            $isActive,
                        ]);
                        $newId = (int)$pdo->lastInsertId();
                        log_activity($admin['id'], $admin['email'], 'create', 'photobooth_frame', $newId, $title);
                        $ok = 'เพิ่มกรอบรูป Photobooth ใหม่เรียบร้อยแล้ว';
                    }
                } catch (Throwable $e) {
                    $err = 'บันทึกข้อมูลไม่สำเร็จ (Slug อาจซ้ำ): ' . $e->getMessage();
                }
            }
        }
    }
}

$edit = null;
if (isset($_GET['edit'])) {
    $st = $pdo->prepare("SELECT * FROM {$framesTable} WHERE id = ? LIMIT 1");
    $st->execute([(int)$_GET['edit']]);
    $edit = $st->fetch() ?: null;
}

$unis = $pdo->query("SELECT id, code, short_name FROM {$unisTable} ORDER BY sort_order ASC, id ASC")->fetchAll();
$frames = $pdo->query(
    "SELECT f.*, u.short_name AS uni_short_name, u.code AS uni_code
     FROM {$framesTable} f
     LEFT JOIN {$unisTable} u ON u.id = f.unlock_university_id
     ORDER BY f.sort_order ASC, f.id ASC"
)->fetchAll();

$totalFrames  = count($frames);
$activeFrames = 0;
$customAssets = 0;
foreach ($frames as $fr) {
    if ((int)$fr['is_active'] === 1) {
        $activeFrames++;
    }
    if (!empty($fr['overlay_path']) || !empty($fr['sticker_path'])) {
        $customAssets++;
    }
}

$subtabs = [
    ['label' => 'กรอบรูป Photobooth', 'href' => base_url('admin/photobooth.php'), 'active' => true],
    ['label' => 'คู่มือเอาตัวรอด & ๙ มทร.', 'href' => base_url('admin/survival.php'), 'active' => false],
    ['label' => 'บอร์ด & ของหาย', 'href' => base_url('admin/boards.php'), 'active' => false],
];

$opts = [
    'subtitle' => 'จัดการกรอบรูป Photobooth อัปโหลดไฟล์ PNG Overlay / Sticker และกำหนดเงื่อนไขปลดล็อกตราประทับ',
    'subtabs'  => $subtabs,
];
if ($ok || $err) {
    $opts['toast'] = ['msg' => $ok ?: $err, 'type' => $ok ? 'ok' : 'err'];
}

render_admin_header('จัดการ Photobooth Frames', 'photobooth', $admin, $opts);
?>

<section class="ov-kpis">
  <article class="g-card kpi">
    <div class="kpi__top">
      <span class="kpi__label">กรอบรูปทั้งหมด</span>
      <span class="kpi__ic" aria-hidden="true">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect width="18" height="18" x="3" y="3" rx="2"/><circle cx="9" cy="9" r="2"/><path d="m21 15-3.086-3.086a2 2 0 0 0-2.828 0L6 21"/></svg>
      </span>
    </div>
    <div class="kpi__val"><?= e(th_digits($totalFrames)) ?></div>
    <div class="kpi__meta">รองรับแบบเดี่ยว &amp; 4-Cut</div>
  </article>
  <article class="g-card kpi">
    <div class="kpi__top">
      <span class="kpi__label">เปิดใช้งานอยู่</span>
      <span class="kpi__ic" aria-hidden="true">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><path d="m9 11 3 3L22 4"/></svg>
      </span>
    </div>
    <div class="kpi__val"><?= e(th_digits($activeFrames)) ?></div>
    <div class="kpi__meta">แสดงในหน้า Photobooth</div>
  </article>
  <article class="g-card kpi">
    <div class="kpi__top">
      <span class="kpi__label">มีไฟล์ Overlay / Sticker</span>
      <span class="kpi__ic" aria-hidden="true">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3v4"/><path d="M12 17v4"/><path d="M3 12h4"/><path d="M17 12h4"/><path d="m5.6 5.6 2.8 2.8"/><path d="m15.6 15.6 2.8 2.8"/><path d="m18.4 5.6-2.8 2.8"/><path d="m8.4 15.6-2.8 2.8"/></svg>
      </span>
    </div>
    <div class="kpi__val"><?= e(th_digits($customAssets)) ?></div>
    <div class="kpi__meta">อัปโหลด PNG ไปที่ uploads/frames/</div>
  </article>
</section>

<section class="g-card" style="margin-bottom:20px">
  <div class="g-card__head">
    <div>
      <h2 class="g-card__title"><?= $edit ? 'แก้ไขกรอบรูป #' . (int)$edit['id'] : 'เพิ่มกรอบรูป Photobooth ใหม่' ?></h2>
      <p class="g-card__sub">รองรับเฉพาะไฟล์ PNG โปร่งใส (<code>image/png</code>) สำหรับ Overlay กรอบ และ Sticker ตกแต่ง</p>
    </div>
    <?php if ($edit): ?>
      <a class="btn btn--ghost btn--sm" href="<?= e(base_url('admin/photobooth.php')) ?>">ยกเลิกแก้ไข</a>
    <?php endif; ?>
  </div>
  <form method="post" enctype="multipart/form-data" style="display:grid;gap:14px">
    <?= csrf_field() ?>
    <input type="hidden" name="id" value="<?= (int)($edit['id'] ?? 0) ?>">

    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:14px">
      <div class="field">
        <label class="field__label" for="pb_title">ชื่อกรอบรูป *</label>
        <input class="field__input" id="pb_title" name="title" type="text" required value="<?= e($edit['title'] ?? '') ?>" placeholder="เช่น มทร.พระนคร เจ้าภาพ (4-Cut)">
      </div>
      <div class="field">
        <label class="field__label" for="pb_slug">Slug (ภาษาอังกฤษ)</label>
        <input class="field__input" id="pb_slug" name="slug" type="text" value="<?= e($edit['slug'] ?? '') ?>" placeholder="ปล่อยว่างเพื่อสร้างอัตโนมัติ">
      </div>
      <div class="field">
        <label class="field__label" for="pb_layout">รูปแบบ (Layout)</label>
        <select class="field__input" id="pb_layout" name="layout_type">
          <?php $curLayout = $edit['layout_type'] ?? 'SINGLE'; ?>
          <option value="SINGLE" <?= $curLayout === 'SINGLE' ? 'selected' : '' ?>>SINGLE (ภาพเดี่ยว)</option>
          <option value="FOUR_CUT" <?= $curLayout === 'FOUR_CUT' ? 'selected' : '' ?>>FOUR_CUT (4 ช่อง)</option>
        </select>
      </div>
      <div class="field">
        <label class="field__label" for="pb_sort">ลำดับแสดงผล</label>
        <input class="field__input" id="pb_sort" name="sort_order" type="number" min="0" value="<?= (int)($edit['sort_order'] ?? ($totalFrames + 1)) ?>">
      </div>
    </div>

    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:14px">
      <div class="field">
        <label class="field__label" for="pb_rule">เงื่อนไขปลดล็อก</label>
        <?php $curRule = $edit['unlock_rule'] ?? 'FREE'; ?>
        <select class="field__input" id="pb_rule" name="unlock_rule">
          <option value="FREE" <?= $curRule === 'FREE' ? 'selected' : '' ?>>FREE (ใช้ได้ทันที)</option>
          <option value="STAMP_UNI" <?= $curRule === 'STAMP_UNI' ? 'selected' : '' ?>>STAMP_UNI (ต้องมีตราประทับ มทร.)</option>
          <option value="STAMP_COUNT" <?= $curRule === 'STAMP_COUNT' ? 'selected' : '' ?>>STAMP_COUNT (สะสมครบ N ดวง)</option>
        </select>
      </div>
      <div class="field">
        <label class="field__label" for="pb_uni">มทร. ที่ปลดล็อก (กรณี STAMP_UNI)</label>
        <?php $curUni = (int)($edit['unlock_university_id'] ?? 0); ?>
        <select class="field__input" id="pb_uni" name="unlock_university_id">
          <option value="">— ไม่ระบุ —</option>
          <?php foreach ($unis as $u): ?>
            <option value="<?= (int)$u['id'] ?>" <?= $curUni === (int)$u['id'] ? 'selected' : '' ?>>
              <?= e(($u['code'] ? $u['code'] . ' · ' : '') . $u['short_name']) ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="field">
        <label class="field__label" for="pb_cnt">จำนวนตราประทับ (กรณี STAMP_COUNT)</label>
        <input class="field__input" id="pb_cnt" name="unlock_stamp_count" type="number" min="1" max="9" value="<?= (int)($edit['unlock_stamp_count'] ?? 5) ?>">
      </div>
      <div class="field">
        <label class="field__label" for="pb_color">สี Accent (Hex)</label>
        <input class="field__input" id="pb_color" name="accent_color" type="color" value="<?= e($edit['accent_color'] ?? '#7C3AED') ?>" style="height:42px;padding:4px">
      </div>
    </div>

    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(260px,1fr));gap:14px">
      <div class="field">
        <label class="field__label" for="pb_overlay">ไฟล์ Overlay กรอบ (.png)</label>
        <input class="field__input" id="pb_overlay" name="overlay_file" type="file" accept="image/png">
        <?php if (!empty($edit['overlay_path'])): ?>
          <div style="margin-top:6px;display:flex;align-items:center;gap:10px;font-size:.82rem">
            <a href="<?= e(base_url($edit['overlay_path'])) ?>" target="_blank" rel="noopener" style="text-decoration:underline">ดู Overlay ปัจจุบัน</a>
            <label style="display:inline-flex;align-items:center;gap:4px"><input type="checkbox" name="clear_overlay" value="1"> ล้างไฟล์นี้</label>
          </div>
        <?php endif; ?>
      </div>
      <div class="field">
        <label class="field__label" for="pb_sticker">ไฟล์ Sticker (.png)</label>
        <input class="field__input" id="pb_sticker" name="sticker_file" type="file" accept="image/png">
        <?php if (!empty($edit['sticker_path'])): ?>
          <div style="margin-top:6px;display:flex;align-items:center;gap:10px;font-size:.82rem">
            <a href="<?= e(base_url($edit['sticker_path'])) ?>" target="_blank" rel="noopener" style="text-decoration:underline">ดู Sticker ปัจจุบัน</a>
            <label style="display:inline-flex;align-items:center;gap:4px"><input type="checkbox" name="clear_sticker" value="1"> ล้างไฟล์นี้</label>
          </div>
        <?php endif; ?>
      </div>
    </div>

    <div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:12px">
      <label style="display:inline-flex;align-items:center;gap:8px;font-size:.9rem">
        <input type="checkbox" name="is_active" value="1" <?= !isset($edit['is_active']) || (int)$edit['is_active'] === 1 ? 'checked' : '' ?>>
        เปิดใช้งานกรอบรูปนี้
      </label>
      <button type="submit" class="btn btn--accent"><?= $edit ? 'บันทึกการแก้ไข' : '+ เพิ่มกรอบรูป' ?></button>
    </div>
  </form>
</section>

<section class="g-card">
  <div class="g-card__head">
    <div>
      <h2 class="g-card__title">รายการกรอบรูป Photobooth ทั้งหมด</h2>
      <p class="g-card__sub">คลิกปุ่มสถานะเพื่อเปิด/ปิดการใช้งานกรอบรูปได้ทันที</p>
    </div>
    <div class="g-card__tools">
      <div class="adm-searchbox">
        <input type="search" data-filter-table="#tblFrames" placeholder="ค้นหาชื่อกรอบ, slug, มทร....">
      </div>
    </div>
  </div>
  <div class="table-scroll">
    <table class="cm-table" id="tblFrames">
      <thead>
        <tr>
          <th class="num">#</th>
          <th>ชื่อกรอบรูป</th>
          <th>รูปแบบ</th>
          <th>เงื่อนไขปลดล็อก</th>
          <th>Overlay / Sticker</th>
          <th>สถานะ</th>
          <th style="text-align:right">จัดการ</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($frames as $fr): ?>
          <tr>
            <td class="num"><?= (int)$fr['sort_order'] ?></td>
            <td>
              <div style="display:flex;align-items:center;gap:8px">
                <span style="width:12px;height:12px;border-radius:4px;background:<?= e($fr['accent_color']) ?>;flex-shrink:0;border:1px solid rgba(0,0,0,.15)"></span>
                <div>
                  <strong><?= e($fr['title']) ?></strong><br>
                  <small style="opacity:.65"><code><?= e($fr['slug']) ?></code></small>
                </div>
              </div>
            </td>
            <td><span class="badge badge--neutral"><?= e($fr['layout_type']) ?></span></td>
            <td>
              <?php if ($fr['unlock_rule'] === 'FREE'): ?>
                <span class="badge badge--ok">FREE</span>
              <?php elseif ($fr['unlock_rule'] === 'STAMP_UNI'): ?>
                <span class="badge badge--accent">ตรา <?= e($fr['uni_short_name'] ?: ('#' . $fr['unlock_university_id'])) ?></span>
              <?php else: ?>
                <span class="badge badge--warn">ครบ <?= (int)$fr['unlock_stamp_count'] ?> ตรา</span>
              <?php endif; ?>
            </td>
            <td>
              <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap">
                <?php if (!empty($fr['overlay_path'])): ?>
                  <a href="<?= e(base_url($fr['overlay_path'])) ?>" target="_blank" rel="noopener" title="Overlay">
                    <img src="<?= e(base_url($fr['overlay_path'])) ?>" alt="overlay" style="width:34px;height:34px;object-fit:contain;border-radius:6px;background:var(--surface-sunken);border:1px solid var(--line)">
                  </a>
                <?php else: ?>
                  <small style="opacity:.5">ไม่มี Overlay</small>
                <?php endif; ?>
                <?php if (!empty($fr['sticker_path'])): ?>
                  <a href="<?= e(base_url($fr['sticker_path'])) ?>" target="_blank" rel="noopener" title="Sticker">
                    <img src="<?= e(base_url($fr['sticker_path'])) ?>" alt="sticker" style="width:34px;height:34px;object-fit:contain;border-radius:6px;background:var(--surface-sunken);border:1px solid var(--line)">
                  </a>
                <?php endif; ?>
              </div>
            </td>
            <td>
              <form method="post" style="display:inline">
                <?= csrf_field() ?>
                <input type="hidden" name="toggle_id" value="<?= (int)$fr['id'] ?>">
                <button type="submit" class="badge <?= (int)$fr['is_active'] === 1 ? 'badge--ok' : 'badge--neutral' ?>" style="cursor:pointer;border:0">
                  <?= (int)$fr['is_active'] === 1 ? 'เปิดใช้งาน' : 'ปิดไว้' ?>
                </button>
              </form>
            </td>
            <td style="text-align:right;white-space:nowrap">
              <a class="btn btn--ghost btn--sm" href="<?= e(base_url('admin/photobooth.php?edit=' . (int)$fr['id'])) ?>">แก้ไข</a>
              <form method="post" style="display:inline" data-confirm="ยืนยันลบกรอบรูป '<?= e($fr['title']) ?>' ?">
                <?= csrf_field() ?>
                <input type="hidden" name="delete_id" value="<?= (int)$fr['id'] ?>">
                <button type="submit" class="btn btn--danger btn--sm">ลบ</button>
              </form>
            </td>
          </tr>
        <?php endforeach; ?>
        <?php if (!$frames): ?>
          <tr><td colspan="7" style="text-align:center;color:var(--ink-3)">ยังไม่มีข้อมูลกรอบรูป</td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</section>

<?php render_admin_footer(); ?>
