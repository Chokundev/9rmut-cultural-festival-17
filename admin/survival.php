<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/includes/layout.php';
$admin = require_admin();
$pdo = db();
$survTable = tbl('survival_items');
$unisTable = tbl('universities');
$ok = $err = '';

$view = (string)($_GET['view'] ?? 'items');
if (isset($_GET['edit_uni'])) {
    $view = 'hosts';
}
if (!in_array($view, ['items', 'hosts'], true)) {
    $view = 'items';
}

$categories = [
    'WIFI'      => 'Wi-Fi ในงาน',
    'SHUTTLE'   => 'รถรับ–ส่ง',
    'PLACE'     => 'สถานที่สำคัญ',
    'EMERGENCY' => 'ฉุกเฉิน & พยาบาล',
    'MAP'       => 'แผนที่ & พิกัด',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $actionType = (string)($_POST['action_type'] ?? '');
    if (!csrf_verify()) {
        $err = 'CSRF token ไม่ถูกต้อง';
    } elseif ($actionType === 'save_uni') {
        $view = 'hosts';
        $uniId = (int)($_POST['uni_id'] ?? 0);
        $colorHex = trim((string)($_POST['color_hex'] ?? '#7C3AED'));
        if (!preg_match('/^#[0-9A-Fa-f]{6}$/', $colorHex)) {
            $colorHex = '#7C3AED';
        }
        $hostContact = [
            'coordinator' => trim((string)($_POST['coordinator'] ?? '')),
            'phone'       => trim((string)($_POST['phone'] ?? '')),
            'line'        => trim((string)($_POST['line'] ?? '')),
            'van_driver'  => trim((string)($_POST['van_driver'] ?? '')),
            'van_phone'   => trim((string)($_POST['van_phone'] ?? '')),
            'hotel'       => trim((string)($_POST['hotel'] ?? '')),
        ];
        $hostJson = json_encode($hostContact, JSON_UNESCAPED_UNICODE);

        $upIcon = handle_upload($_FILES['stamp_icon'] ?? [], 'stamps', [
            'image/svg+xml' => 'svg',
            'image/png'     => 'png',
            'image/webp'    => 'webp',
        ], (int)(app_config()['upload']['max_bytes'] ?? 10485760));

        if (!$upIcon['ok']) {
            $err = 'อัปโหลดไอคอนตราประทับไม่สำเร็จ: ' . $upIcon['error'];
        } elseif ($uniId <= 0) {
            $err = 'ไม่พบข้อมูล มทร. ที่เลือก';
        } else {
            $sql = "UPDATE {$unisTable} SET color_hex = ?, host_contact_json = ?";
            $params = [$colorHex, $hostJson];
            if ($upIcon['path']) {
                $sql .= ', stamp_icon_path = ?';
                $params[] = $upIcon['path'];
            }
            $sql .= ' WHERE id = ?';
            $params[] = $uniId;
            $pdo->prepare($sql)->execute($params);
            log_activity($admin['id'], $admin['email'], 'update', 'university_host', $uniId, 'อัปเดตข้อมูลเจ้าภาพ มทร. ID ' . $uniId);
            $ok = 'บันทึกข้อมูลเจ้าภาพ ๙ มทร. เรียบร้อยแล้ว';
        }
    } elseif (isset($_POST['toggle_item_id'])) {
        $view = 'items';
        $id = (int)$_POST['toggle_item_id'];
        $pdo->prepare("UPDATE {$survTable} SET is_active = 1 - is_active WHERE id = ?")->execute([$id]);
        log_activity($admin['id'], $admin['email'], 'update', 'survival_item', $id, 'สลับสถานะรายการคู่มือ ID ' . $id);
        $ok = 'อัปเดตสถานะรายการแล้ว';
    } elseif (isset($_POST['delete_item_id'])) {
        $view = 'items';
        $id = (int)$_POST['delete_item_id'];
        $pdo->prepare("DELETE FROM {$survTable} WHERE id = ?")->execute([$id]);
        log_activity($admin['id'], $admin['email'], 'delete', 'survival_item', $id, 'ลบรายการคู่มือ ID ' . $id);
        $ok = 'ลบรายการคู่มือเรียบร้อยแล้ว';
    } elseif ($actionType === 'save_item') {
        $view = 'items';
        $id        = (int)($_POST['id'] ?? 0);
        $category  = (string)($_POST['category'] ?? 'WIFI');
        if (!array_key_exists($category, $categories)) {
            $category = 'WIFI';
        }
        $title     = trim((string)($_POST['title'] ?? ''));
        $subtitle  = trim((string)($_POST['subtitle'] ?? ''));
        $detail    = trim((string)($_POST['detail'] ?? ''));
        $metaRaw   = trim((string)($_POST['meta_json'] ?? ''));
        $sortOrder = max(0, (int)($_POST['sort_order'] ?? 1));
        $isActive  = isset($_POST['is_active']) ? 1 : 0;

        $metaJson = null;
        if ($metaRaw !== '') {
            $decoded = json_decode($metaRaw, true);
            if (!is_array($decoded)) {
                $err = 'รูปแบบ Meta JSON ไม่ถูกต้อง (ต้องเป็น JSON Object เช่น {"phone":"02-..."})';
            } else {
                $metaJson = json_encode($decoded, JSON_UNESCAPED_UNICODE);
            }
        }

        if ($err === '') {
            if ($title === '') {
                $err = 'กรุณากรอกหัวข้อรายการ';
            } elseif ($id > 0) {
                $pdo->prepare(
                    "UPDATE {$survTable}
                     SET category = ?, title = ?, subtitle = ?, detail = ?, meta_json = ?, sort_order = ?, is_active = ?
                     WHERE id = ?"
                )->execute([$category, $title, $subtitle !== '' ? $subtitle : null, $detail !== '' ? $detail : null, $metaJson, $sortOrder, $isActive, $id]);
                log_activity($admin['id'], $admin['email'], 'update', 'survival_item', $id, $category . ': ' . $title);
                $ok = 'แก้ไขรายการคู่มือเรียบร้อยแล้ว';
            } else {
                $pdo->prepare(
                    "INSERT INTO {$survTable} (category, title, subtitle, detail, meta_json, sort_order, is_active)
                     VALUES (?, ?, ?, ?, ?, ?, ?)"
                )->execute([$category, $title, $subtitle !== '' ? $subtitle : null, $detail !== '' ? $detail : null, $metaJson, $sortOrder, $isActive]);
                $newId = (int)$pdo->lastInsertId();
                log_activity($admin['id'], $admin['email'], 'create', 'survival_item', $newId, $category . ': ' . $title);
                $ok = 'เพิ่มรายการคู่มือใหม่เรียบร้อยแล้ว';
            }
        }
    }
}

$filterCat = (string)($_GET['cat'] ?? '');
if ($filterCat !== '' && !array_key_exists($filterCat, $categories)) {
    $filterCat = '';
}

$editItem = null;
if (isset($_GET['edit_item'])) {
    $st = $pdo->prepare("SELECT * FROM {$survTable} WHERE id = ? LIMIT 1");
    $st->execute([(int)$_GET['edit_item']]);
    $editItem = $st->fetch() ?: null;
    if ($editItem) {
        $view = 'items';
    }
}

$editUni = null;
if (isset($_GET['edit_uni'])) {
    $st = $pdo->prepare("SELECT * FROM {$unisTable} WHERE id = ? LIMIT 1");
    $st->execute([(int)$_GET['edit_uni']]);
    $editUni = $st->fetch() ?: null;
}

if ($filterCat !== '') {
    $st = $pdo->prepare("SELECT * FROM {$survTable} WHERE category = ? ORDER BY sort_order ASC, id ASC");
    $st->execute([$filterCat]);
    $items = $st->fetchAll();
} else {
    $items = $pdo->query("SELECT * FROM {$survTable} ORDER BY category ASC, sort_order ASC, id ASC")->fetchAll();
}

$unis = $pdo->query("SELECT * FROM {$unisTable} ORDER BY sort_order ASC, id ASC")->fetchAll();

$subtabs = [
    ['label' => 'กรอบรูป Photobooth', 'href' => base_url('admin/photobooth.php'), 'active' => false],
    ['label' => 'คู่มือเอาตัวรอด & ๙ มทร.', 'href' => base_url('admin/survival.php'), 'active' => true],
    ['label' => 'บอร์ด & ของหาย', 'href' => base_url('admin/boards.php'), 'active' => false],
];

$opts = [
    'subtitle' => 'จัดการข้อมูล Wi-Fi รถรับส่ง สถานที่ ฉุกเฉิน แผนที่ และผู้ประสานงาน ๙ มทร.',
    'subtabs'  => $subtabs,
];
if ($ok || $err) {
    $opts['toast'] = ['msg' => $ok ?: $err, 'type' => $ok ? 'ok' : 'err'];
}

render_admin_header('คู่มือเอาตัวรอด & ข้อมูล ๙ มทร.', 'survival', $admin, $opts);
?>

<div style="display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap;margin-bottom:18px">
  <nav class="seg" aria-label="สลับมุมมองคู่มือ">
    <a class="seg__btn <?= $view === 'items' ? 'is-active' : '' ?>" href="<?= e(base_url('admin/survival.php?view=items')) ?>">รายการคู่มือเอาตัวรอด (<?= count($items) ?>)</a>
    <a class="seg__btn <?= $view === 'hosts' ? 'is-active' : '' ?>" href="<?= e(base_url('admin/survival.php?view=hosts')) ?>">ผู้ประสานงาน &amp; ตราประทับ ๙ มทร.</a>
  </nav>
</div>

<?php if ($view === 'hosts'): ?>
  <?php if ($editUni): ?>
    <?php $hc = json_decode((string)($editUni['host_contact_json'] ?? ''), true) ?: []; ?>
    <section class="g-card" style="margin-bottom:20px">
      <div class="g-card__head">
        <div>
          <h2 class="g-card__title">แก้ไขข้อมูลเจ้าภาพ: <?= e($editUni['short_name']) ?> (<?= e($editUni['code'] ?? '') ?>)</h2>
          <p class="g-card__sub">สีประจำสถาบัน ไอคอนตราประทับ และข้อมูลติดต่อผู้ประสานงาน/รถตู้/ที่พัก</p>
        </div>
        <a class="btn btn--ghost btn--sm" href="<?= e(base_url('admin/survival.php?view=hosts')) ?>">ปิดฟอร์ม</a>
      </div>
      <form method="post" enctype="multipart/form-data" style="display:grid;gap:14px">
        <?= csrf_field() ?>
        <input type="hidden" name="action_type" value="save_uni">
        <input type="hidden" name="uni_id" value="<?= (int)$editUni['id'] ?>">

        <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:14px">
          <div class="field">
            <label class="field__label" for="u_color">สีประจำ มทร. (Hex)</label>
            <input class="field__input" id="u_color" name="color_hex" type="color" value="<?= e($editUni['color_hex'] ?: '#7C3AED') ?>" style="height:42px;padding:4px">
          </div>
          <div class="field">
            <label class="field__label" for="u_icon">ไอคอนตราประทับ (SVG / PNG / WebP)</label>
            <input class="field__input" id="u_icon" name="stamp_icon" type="file" accept=".svg,.png,.webp,image/svg+xml,image/png,image/webp">
            <?php if (!empty($editUni['stamp_icon_path'])): ?>
              <small style="opacity:.7">ปัจจุบัน: <code><?= e($editUni['stamp_icon_path']) ?></code></small>
            <?php endif; ?>
          </div>
        </div>

        <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:14px">
          <div class="field">
            <label class="field__label" for="hc_coord">ผู้ประสานงานหลัก</label>
            <input class="field__input" id="hc_coord" name="coordinator" type="text" value="<?= e($hc['coordinator'] ?? '') ?>">
          </div>
          <div class="field">
            <label class="field__label" for="hc_phone">เบอร์โทรผู้ประสานงาน</label>
            <input class="field__input" id="hc_phone" name="phone" type="text" value="<?= e($hc['phone'] ?? '') ?>">
          </div>
          <div class="field">
            <label class="field__label" for="hc_line">LINE ID / Official</label>
            <input class="field__input" id="hc_line" name="line" type="text" value="<?= e($hc['line'] ?? '') ?>">
          </div>
          <div class="field">
            <label class="field__label" for="hc_van">คนขับรถตู้ / รถประจำคณะ</label>
            <input class="field__input" id="hc_van" name="van_driver" type="text" value="<?= e($hc['van_driver'] ?? '') ?>">
          </div>
          <div class="field">
            <label class="field__label" for="hc_van_phone">เบอร์โทรคนขับรถ</label>
            <input class="field__input" id="hc_van_phone" name="van_phone" type="text" value="<?= e($hc['van_phone'] ?? '') ?>">
          </div>
          <div class="field">
            <label class="field__label" for="hc_hotel">โรงแรม / ที่พัก</label>
            <input class="field__input" id="hc_hotel" name="hotel" type="text" value="<?= e($hc['hotel'] ?? '') ?>">
          </div>
        </div>

        <div style="display:flex;justify-content:flex-end">
          <button type="submit" class="btn btn--accent">บันทึกข้อมูล มทร.</button>
        </div>
      </form>
    </section>
  <?php endif; ?>

  <section class="g-card">
    <div class="g-card__head">
      <div>
        <h2 class="g-card__title">ข้อมูลติดต่อเจ้าภาพ &amp; ตราประทับ ๙ มทร.</h2>
        <p class="g-card__sub">แสดงในหน้าคู่มือเอาตัวรอดและสมุดสะสมตราประทับ</p>
      </div>
    </div>
    <div class="table-scroll">
      <table class="cm-table">
        <thead>
          <tr>
            <th>รหัส / มทร.</th>
            <th>สี &amp; ตราประทับ</th>
            <th>ผู้ประสานงาน</th>
            <th>รถรับ–ส่ง</th>
            <th>ที่พัก</th>
            <th style="text-align:right">จัดการ</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($unis as $u): ?>
            <?php $hc = json_decode((string)($u['host_contact_json'] ?? ''), true) ?: []; ?>
            <tr>
              <td>
                <strong><?= e($u['short_name']) ?></strong><br>
                <small style="opacity:.65"><code><?= e($u['code'] ?? ('UNI-' . $u['id'])) ?></code></small>
              </td>
              <td>
                <div style="display:flex;align-items:center;gap:8px">
                  <span style="width:18px;height:18px;border-radius:6px;background:<?= e($u['color_hex'] ?: '#7C3AED') ?>;border:1px solid rgba(0,0,0,.15)"></span>
                  <?php if (!empty($u['stamp_icon_path'])): ?>
                    <img src="<?= e(base_url($u['stamp_icon_path'])) ?>" alt="" style="width:28px;height:28px;object-fit:contain">
                  <?php endif; ?>
                </div>
              </td>
              <td>
                <?= e($hc['coordinator'] ?? '—') ?><br>
                <small style="opacity:.7"><?= e($hc['phone'] ?? '') ?> <?= !empty($hc['line']) ? '· ' . e($hc['line']) : '' ?></small>
              </td>
              <td>
                <?= e($hc['van_driver'] ?? '—') ?><br>
                <small style="opacity:.7"><?= e($hc['van_phone'] ?? '') ?></small>
              </td>
              <td><?= e($hc['hotel'] ?? '—') ?></td>
              <td style="text-align:right">
                <a class="btn btn--ghost btn--sm" href="<?= e(base_url('admin/survival.php?view=hosts&edit_uni=' . (int)$u['id'])) ?>">แก้ไข</a>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </section>

<?php else: ?>
  <section class="g-card" style="margin-bottom:20px">
    <div class="g-card__head">
      <div>
        <h2 class="g-card__title"><?= $editItem ? 'แก้ไขรายการคู่มือ #' . (int)$editItem['id'] : 'เพิ่มรายการคู่มือเอาตัวรอดใหม่' ?></h2>
        <p class="g-card__sub">รองรับหมวด WIFI, SHUTTLE, PLACE, EMERGENCY และ MAP</p>
      </div>
      <?php if ($editItem): ?>
        <a class="btn btn--ghost btn--sm" href="<?= e(base_url('admin/survival.php?view=items')) ?>">ยกเลิกแก้ไข</a>
      <?php endif; ?>
    </div>
    <form method="post" style="display:grid;gap:14px">
      <?= csrf_field() ?>
      <input type="hidden" name="action_type" value="save_item">
      <input type="hidden" name="id" value="<?= (int)($editItem['id'] ?? 0) ?>">

      <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:14px">
        <div class="field">
          <label class="field__label" for="sv_cat">หมวดหมู่ *</label>
          <?php $curCat = $editItem['category'] ?? ($filterCat ?: 'WIFI'); ?>
          <select class="field__input" id="sv_cat" name="category">
            <?php foreach ($categories as $k => $lbl): ?>
              <option value="<?= e($k) ?>" <?= $curCat === $k ? 'selected' : '' ?>><?= e($k . ' · ' . $lbl) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="field">
          <label class="field__label" for="sv_title">หัวข้อ *</label>
          <input class="field__input" id="sv_title" name="title" type="text" required value="<?= e($editItem['title'] ?? '') ?>" placeholder="เช่น RMUTP-Cultural17-Guest">
        </div>
        <div class="field">
          <label class="field__label" for="sv_sub">หัวข้อย่อย / สรุปสั้น</label>
          <input class="field__input" id="sv_sub" name="subtitle" type="text" value="<?= e($editItem['subtitle'] ?? '') ?>" placeholder="เช่น รหัสผ่าน: rmutp2570 หรือ ออกทุกๆ ๓๐ นาที">
        </div>
        <div class="field">
          <label class="field__label" for="sv_sort">ลำดับ</label>
          <input class="field__input" id="sv_sort" name="sort_order" type="number" min="0" value="<?= (int)($editItem['sort_order'] ?? 1) ?>">
        </div>
      </div>

      <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(280px,1fr));gap:14px">
        <div class="field">
          <label class="field__label" for="sv_detail">รายละเอียดเพิ่มเติม</label>
          <textarea class="field__input" id="sv_detail" name="detail" rows="3" placeholder="คำอธิบายจุดให้บริการ เวลาทำการ หรือวิธีติดต่อ"><?= e($editItem['detail'] ?? '') ?></textarea>
        </div>
        <div class="field">
          <label class="field__label" for="sv_meta">Meta JSON (ไม่บังคับ)</label>
          <textarea class="field__input" id="sv_meta" name="meta_json" rows="3" style="font-family:var(--font-mono);font-size:.82rem" placeholder='{"ssid":"...","pass":"..."} หรือ {"lat":13.75,"lng":100.50}'><?= e($editItem['meta_json'] ?? '') ?></textarea>
        </div>
      </div>

      <div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:12px">
        <label style="display:inline-flex;align-items:center;gap:8px;font-size:.9rem">
          <input type="checkbox" name="is_active" value="1" <?= !isset($editItem['is_active']) || (int)$editItem['is_active'] === 1 ? 'checked' : '' ?>>
          แสดงผลในหน้าคู่มือ
        </label>
        <button type="submit" class="btn btn--accent"><?= $editItem ? 'บันทึกการแก้ไข' : '+ เพิ่มรายการคู่มือ' ?></button>
      </div>
    </form>
  </section>

  <section class="g-card">
    <div class="g-card__head">
      <div>
        <h2 class="g-card__title">รายการคู่มือเอาตัวรอด</h2>
        <p class="g-card__sub">กรองตามหมวดหมู่หรือค้นหารายการ</p>
      </div>
      <div class="g-card__tools" style="display:flex;align-items:center;gap:8px;flex-wrap:wrap">
        <a class="btn btn--sm <?= $filterCat === '' ? 'btn--accent' : 'btn--ghost' ?>" href="<?= e(base_url('admin/survival.php?view=items')) ?>">ทั้งหมด</a>
        <?php foreach ($categories as $k => $lbl): ?>
          <a class="btn btn--sm <?= $filterCat === $k ? 'btn--accent' : 'btn--ghost' ?>" href="<?= e(base_url('admin/survival.php?view=items&cat=' . $k)) ?>"><?= e($k) ?></a>
        <?php endforeach; ?>
        <div class="adm-searchbox">
          <input type="search" data-filter-table="#tblSurvival" placeholder="ค้นหารายการ...">
        </div>
      </div>
    </div>
    <div class="table-scroll">
      <table class="cm-table" id="tblSurvival">
        <thead>
          <tr>
            <th class="num">#</th>
            <th>หมวดหมู่</th>
            <th>หัวข้อ &amp; รายละเอียด</th>
            <th>สถานะ</th>
            <th style="text-align:right">จัดการ</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($items as $it): ?>
            <tr>
              <td class="num"><?= (int)$it['sort_order'] ?></td>
              <td><span class="badge badge--accent"><?= e($it['category']) ?></span></td>
              <td>
                <strong><?= e($it['title']) ?></strong>
                <?php if (!empty($it['subtitle'])): ?>
                  <div style="font-size:.86rem;opacity:.85"><?= e($it['subtitle']) ?></div>
                <?php endif; ?>
                <?php if (!empty($it['detail'])): ?>
                  <small style="opacity:.68"><?= e($it['detail']) ?></small>
                <?php endif; ?>
              </td>
              <td>
                <form method="post" style="display:inline">
                  <?= csrf_field() ?>
                  <input type="hidden" name="toggle_item_id" value="<?= (int)$it['id'] ?>">
                  <button type="submit" class="badge <?= (int)$it['is_active'] === 1 ? 'badge--ok' : 'badge--neutral' ?>" style="cursor:pointer;border:0">
                    <?= (int)$it['is_active'] === 1 ? 'แสดงผล' : 'ซ่อนอยู่' ?>
                  </button>
                </form>
              </td>
              <td style="text-align:right;white-space:nowrap">
                <a class="btn btn--ghost btn--sm" href="<?= e(base_url('admin/survival.php?view=items&edit_item=' . (int)$it['id'])) ?>">แก้ไข</a>
                <form method="post" style="display:inline" data-confirm="ยืนยันลบรายการ '<?= e($it['title']) ?>' ?">
                  <?= csrf_field() ?>
                  <input type="hidden" name="delete_item_id" value="<?= (int)$it['id'] ?>">
                  <button type="submit" class="btn btn--danger btn--sm">ลบ</button>
                </form>
              </td>
            </tr>
          <?php endforeach; ?>
          <?php if (!$items): ?>
            <tr><td colspan="5" style="text-align:center;color:var(--ink-3)">ยังไม่มีรายการคู่มือในหมวดนี้</td></tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </section>
<?php endif; ?>

<?php render_admin_footer(); ?>
