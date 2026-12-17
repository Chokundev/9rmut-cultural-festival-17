<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/includes/layout.php';
$admin = require_admin();
$pdo = db();

$stickyTable = tbl('sticky_notes');
$lfTable     = tbl('lost_found_items');
$vibeTable   = tbl('vibe_tags');
$unisTable   = tbl('universities');
$usersTable  = tbl('users');

$ok = $err = '';
$tab = (string)($_GET['tab'] ?? 'sticky');
if (!in_array($tab, ['sticky', 'lostfound', 'vibetags'], true)) {
    $tab = 'sticky';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $act = (string)($_POST['action_type'] ?? '');
    if (!csrf_verify()) {
        $err = 'CSRF token ไม่ถูกต้อง';
    } elseif ($act === 'sticky_hide' || $act === 'sticky_restore' || $act === 'sticky_pin' || $act === 'sticky_purge') {
        $tab = 'sticky';
        $id = (int)($_POST['id'] ?? 0);
        if ($act === 'sticky_hide') {
            $pdo->prepare("UPDATE {$stickyTable} SET is_visible = 0 WHERE id = ?")->execute([$id]);
            log_activity($admin['id'], $admin['email'], 'update', 'sticky_note', $id, 'ซ่อนโน้ต ID ' . $id);
            $ok = 'ซ่อนโน้ตออกจากบอร์ดแล้ว (สามารถกู้คืนได้)';
        } elseif ($act === 'sticky_restore') {
            $pdo->prepare("UPDATE {$stickyTable} SET is_visible = 1 WHERE id = ?")->execute([$id]);
            log_activity($admin['id'], $admin['email'], 'update', 'sticky_note', $id, 'กู้คืนโน้ต ID ' . $id);
            $ok = 'กู้คืนโน้ตกลับขึ้นบอร์ดแล้ว';
        } elseif ($act === 'sticky_pin') {
            $pdo->prepare("UPDATE {$stickyTable} SET is_pinned = 1 - is_pinned WHERE id = ?")->execute([$id]);
            log_activity($admin['id'], $admin['email'], 'update', 'sticky_note', $id, 'สลับปักหมุดโน้ต ID ' . $id);
            $ok = 'อัปเดตสถานะปักหมุดแล้ว';
        } else {
            $pdo->prepare("DELETE FROM {$stickyTable} WHERE id = ?")->execute([$id]);
            log_activity($admin['id'], $admin['email'], 'delete', 'sticky_note', $id, 'ลบโน้ตถาวร ID ' . $id);
            $ok = 'ลบโน้ตถาวรเรียบร้อยแล้ว';
        }
    } elseif ($act === 'lf_resolve' || $act === 'lf_reopen' || $act === 'lf_delete') {
        $tab = 'lostfound';
        $id = (int)($_POST['id'] ?? 0);
        if ($act === 'lf_resolve') {
            $pdo->prepare("UPDATE {$lfTable} SET status = 'RESOLVED', resolved_at = NOW() WHERE id = ?")->execute([$id]);
            log_activity($admin['id'], $admin['email'], 'update', 'lost_found', $id, 'ปิดเคสของหาย/เก็บได้ ID ' . $id);
            $ok = 'บันทึกว่าดำเนินการ/ส่งคืนเรียบร้อยแล้ว';
        } elseif ($act === 'lf_reopen') {
            $pdo->prepare("UPDATE {$lfTable} SET status = 'OPEN', resolved_at = NULL WHERE id = ?")->execute([$id]);
            log_activity($admin['id'], $admin['email'], 'update', 'lost_found', $id, 'เปิดเคสของหาย/เก็บได้อีกครั้ง ID ' . $id);
            $ok = 'เปิดรายการใหม่อีกครั้งแล้ว';
        } else {
            $pdo->prepare("DELETE FROM {$lfTable} WHERE id = ?")->execute([$id]);
            log_activity($admin['id'], $admin['email'], 'delete', 'lost_found', $id, 'ลบประกาศของหาย/เก็บได้ ID ' . $id);
            $ok = 'ลบประกาศเรียบร้อยแล้ว';
        }
    } elseif ($act === 'vibe_toggle' || $act === 'vibe_delete' || $act === 'vibe_save') {
        $tab = 'vibetags';
        if ($act === 'vibe_toggle') {
            $id = (int)($_POST['id'] ?? 0);
            $pdo->prepare("UPDATE {$vibeTable} SET is_active = 1 - is_active WHERE id = ?")->execute([$id]);
            log_activity($admin['id'], $admin['email'], 'update', 'vibe_tag', $id, 'สลับสถานะ Vibe Tag ID ' . $id);
            $ok = 'อัปเดตสถานะ Vibe Tag แล้ว';
        } elseif ($act === 'vibe_delete') {
            $id = (int)($_POST['id'] ?? 0);
            $pdo->prepare("DELETE FROM {$vibeTable} WHERE id = ?")->execute([$id]);
            log_activity($admin['id'], $admin['email'], 'delete', 'vibe_tag', $id, 'ลบ Vibe Tag ID ' . $id);
            $ok = 'ลบ Vibe Tag เรียบร้อยแล้ว';
        } else {
            $id       = (int)($_POST['id'] ?? 0);
            $labelTh  = trim((string)($_POST['label_th'] ?? ''));
            $slugIn   = trim((string)($_POST['slug'] ?? ''));
            $emoji    = trim((string)($_POST['emoji'] ?? '✨'));
            $colorHex = trim((string)($_POST['color_hex'] ?? '#7C3AED'));
            if (!preg_match('/^#[0-9A-Fa-f]{6}$/', $colorHex)) {
                $colorHex = '#7C3AED';
            }
            $sortOrder = max(0, (int)($_POST['sort_order'] ?? 1));
            $isActive  = isset($_POST['is_active']) ? 1 : 0;

            if ($labelTh === '') {
                $err = 'กรุณากรอกชื่อป้าย Vibe Tag';
            } else {
                $slug = $slugIn !== '' ? slugify($slugIn) : slugify($labelTh);
                try {
                    if ($id > 0) {
                        $pdo->prepare(
                            "UPDATE {$vibeTable} SET slug = ?, label_th = ?, emoji = ?, color_hex = ?, sort_order = ?, is_active = ? WHERE id = ?"
                        )->execute([$slug, $labelTh, $emoji, $colorHex, $sortOrder, $isActive, $id]);
                        log_activity($admin['id'], $admin['email'], 'update', 'vibe_tag', $id, $labelTh);
                        $ok = 'แก้ไข Vibe Tag เรียบร้อยแล้ว';
                    } else {
                        $pdo->prepare(
                            "INSERT INTO {$vibeTable} (slug, label_th, emoji, color_hex, sort_order, is_active) VALUES (?, ?, ?, ?, ?, ?)"
                        )->execute([$slug, $labelTh, $emoji, $colorHex, $sortOrder, $isActive]);
                        $newId = (int)$pdo->lastInsertId();
                        log_activity($admin['id'], $admin['email'], 'create', 'vibe_tag', $newId, $labelTh);
                        $ok = 'เพิ่ม Vibe Tag ใหม่เรียบร้อยแล้ว';
                    }
                } catch (Throwable $e) {
                    $err = 'บันทึกไม่สำเร็จ (Slug อาจซ้ำ): ' . $e->getMessage();
                }
            }
        }
    }
}

$cntStickyOpen   = (int)$pdo->query("SELECT COUNT(*) FROM {$stickyTable} WHERE is_visible = 1")->fetchColumn();
$cntStickyHidden = (int)$pdo->query("SELECT COUNT(*) FROM {$stickyTable} WHERE is_visible = 0")->fetchColumn();
$cntLfOpen       = (int)$pdo->query("SELECT COUNT(*) FROM {$lfTable} WHERE status = 'OPEN'")->fetchColumn();
$cntVibes        = (int)$pdo->query("SELECT COUNT(*) FROM {$vibeTable} WHERE is_active = 1")->fetchColumn();

$editVibe = null;
if ($tab === 'vibetags' && isset($_GET['edit_vibe'])) {
    $st = $pdo->prepare("SELECT * FROM {$vibeTable} WHERE id = ? LIMIT 1");
    $st->execute([(int)$_GET['edit_vibe']]);
    $editVibe = $st->fetch() ?: null;
}

$stickies = [];
if ($tab === 'sticky') {
    $stickies = $pdo->query(
        "SELECT s.*, u.short_name AS uni_short_name, usr.email AS user_email
         FROM {$stickyTable} s
         LEFT JOIN {$unisTable} u ON u.id = s.university_id
         LEFT JOIN {$usersTable} usr ON usr.id = s.user_id
         ORDER BY s.is_visible DESC, s.is_pinned DESC, s.id DESC
         LIMIT 200"
    )->fetchAll();
}

$lfItems = [];
if ($tab === 'lostfound') {
    $lfItems = $pdo->query(
        "SELECT l.*, usr.email AS reporter_email, usr.nickname AS reporter_nickname
         FROM {$lfTable} l
         LEFT JOIN {$usersTable} usr ON usr.id = l.reporter_user_id
         ORDER BY FIELD(l.status, 'OPEN', 'RESOLVED'), l.id DESC
         LIMIT 200"
    )->fetchAll();
}

$vibes = [];
if ($tab === 'vibetags') {
    $vibes = $pdo->query("SELECT * FROM {$vibeTable} ORDER BY sort_order ASC, id ASC")->fetchAll();
}

$subtabs = [
    ['label' => 'กรอบรูป Photobooth', 'href' => base_url('admin/photobooth.php'), 'active' => false],
    ['label' => 'คู่มือเอาตัวรอด & ๙ มทร.', 'href' => base_url('admin/survival.php'), 'active' => false],
    ['label' => 'บอร์ด & ของหาย', 'href' => base_url('admin/boards.php'), 'active' => true],
];

$opts = [
    'subtitle' => 'ตรวจสอบและดูแลบอร์ดโน้ตความทรงจำ ประกาศของหาย/เก็บได้ และป้าย Vibe Tags',
    'subtabs'  => $subtabs,
];
if ($ok || $err) {
    $opts['toast'] = ['msg' => $ok ?: $err, 'type' => $ok ? 'ok' : 'err'];
}

render_admin_header('ดูแลบอร์ด & ของหาย', 'boards', $admin, $opts);
?>

<section class="ov-kpis">
  <article class="g-card kpi">
    <div class="kpi__top">
      <span class="kpi__label">โน้ตแสดงบนบอร์ด</span>
      <span class="kpi__ic" aria-hidden="true">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M16 3H5a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V8Z"/><path d="M15 3v4a2 2 0 0 0 2 2h4"/></svg>
      </span>
    </div>
    <div class="kpi__val"><?= e(th_digits($cntStickyOpen)) ?></div>
    <div class="kpi__meta">ซ่อนอยู่ <?= e(th_digits($cntStickyHidden)) ?> รายการ</div>
  </article>
  <article class="g-card kpi">
    <div class="kpi__top">
      <span class="kpi__label">ของหาย / เก็บได้ (เปิดอยู่)</span>
      <span class="kpi__ic" aria-hidden="true">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/></svg>
      </span>
    </div>
    <div class="kpi__val"><?= e(th_digits($cntLfOpen)) ?></div>
    <div class="kpi__meta">รอติดตามส่งคืนเจ้าของ</div>
  </article>
  <article class="g-card kpi">
    <div class="kpi__top">
      <span class="kpi__label">Vibe Tags ที่เปิดใช้</span>
      <span class="kpi__ic" aria-hidden="true">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 2H2v10l9.29 9.29c.94.94 2.48.94 3.42 0l6.58-6.58c.94-.94.94-2.48 0-3.42L12 2Z"/><path d="M7 7h.01"/></svg>
      </span>
    </div>
    <div class="kpi__val"><?= e(th_digits($cntVibes)) ?></div>
    <div class="kpi__meta">ใช้ติดบนโปรไฟล์ Smart Pass</div>
  </article>
</section>

<div style="display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap;margin-bottom:18px">
  <nav class="seg" aria-label="หมวดหมู่การดูแลบอร์ด">
    <a class="seg__btn <?= $tab === 'sticky' ? 'is-active' : '' ?>" href="<?= e(base_url('admin/boards.php?tab=sticky')) ?>">Sticky Notes</a>
    <a class="seg__btn <?= $tab === 'lostfound' ? 'is-active' : '' ?>" href="<?= e(base_url('admin/boards.php?tab=lostfound')) ?>">Lost &amp; Found (<?= e(th_digits($cntLfOpen)) ?>)</a>
    <a class="seg__btn <?= $tab === 'vibetags' ? 'is-active' : '' ?>" href="<?= e(base_url('admin/boards.php?tab=vibetags')) ?>">Vibe Tags</a>
  </nav>
</div>

<?php if ($tab === 'sticky'): ?>
  <section class="g-card">
    <div class="g-card__head">
      <div>
        <h2 class="g-card__title">บอร์ดโน้ตแปะความทรงจำ (Sticky Notes)</h2>
        <p class="g-card__sub">ซ่อน (Delete) หรือกู้คืน (Restore) ข้อความที่ไม่เหมาะสม และปักหมุดโน้ตเด่น</p>
      </div>
      <div class="g-card__tools">
        <div class="adm-searchbox">
          <input type="search" data-filter-table="#tblSticky" placeholder="ค้นหาข้อความ ผู้เขียน มทร....">
        </div>
      </div>
    </div>
    <div class="table-scroll">
      <table class="cm-table" id="tblSticky">
        <thead>
          <tr>
            <th>ข้อความ</th>
            <th>ผู้เขียน / มทร.</th>
            <th>สถานะ</th>
            <th>เวลา</th>
            <th style="text-align:right">จัดการ</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($stickies as $s): ?>
            <tr style="<?= (int)$s['is_visible'] === 0 ? 'opacity:.55' : '' ?>">
              <td style="max-width:380px">
                <?php if ((int)$s['is_pinned'] === 1): ?>
                  <span class="badge badge--accent" style="margin-right:4px">ปักหมุด</span>
                <?php endif; ?>
                <?= e($s['message']) ?>
              </td>
              <td>
                <strong><?= e($s['author_name']) ?></strong><br>
                <small style="opacity:.7"><?= e($s['uni_short_name'] ?: 'ไม่ระบุ มทร.') ?> <?= $s['user_email'] ? '· ' . e($s['user_email']) : '' ?></small>
              </td>
              <td>
                <span class="badge <?= (int)$s['is_visible'] === 1 ? 'badge--ok' : 'badge--danger' ?>">
                  <?= (int)$s['is_visible'] === 1 ? 'แสดงอยู่' : 'ถูกซ่อน' ?>
                </span>
              </td>
              <td style="white-space:nowrap"><?= e($s['created_at']) ?></td>
              <td style="text-align:right;white-space:nowrap">
                <form method="post" style="display:inline">
                  <?= csrf_field() ?>
                  <input type="hidden" name="id" value="<?= (int)$s['id'] ?>">
                  <input type="hidden" name="action_type" value="sticky_pin">
                  <button type="submit" class="btn btn--ghost btn--sm"><?= (int)$s['is_pinned'] === 1 ? 'เลิกปักหมุด' : 'ปักหมุด' ?></button>
                </form>
                <?php if ((int)$s['is_visible'] === 1): ?>
                  <form method="post" style="display:inline">
                    <?= csrf_field() ?>
                    <input type="hidden" name="id" value="<?= (int)$s['id'] ?>">
                    <input type="hidden" name="action_type" value="sticky_hide">
                    <button type="submit" class="btn btn--danger btn--sm">ซ่อนโน้ต</button>
                  </form>
                <?php else: ?>
                  <form method="post" style="display:inline">
                    <?= csrf_field() ?>
                    <input type="hidden" name="id" value="<?= (int)$s['id'] ?>">
                    <input type="hidden" name="action_type" value="sticky_restore">
                    <button type="submit" class="btn btn--accent btn--sm">กู้คืน</button>
                  </form>
                  <form method="post" style="display:inline" data-confirm="ลบโน้ตนี้ถาวรออกจากฐานข้อมูล?">
                    <?= csrf_field() ?>
                    <input type="hidden" name="id" value="<?= (int)$s['id'] ?>">
                    <input type="hidden" name="action_type" value="sticky_purge">
                    <button type="submit" class="btn btn--ghost btn--sm">ลบถาวร</button>
                  </form>
                <?php endif; ?>
              </td>
            </tr>
          <?php endforeach; ?>
          <?php if (!$stickies): ?>
            <tr><td colspan="5" style="text-align:center;color:var(--ink-3)">ยังไม่มีโน้ตบนบอร์ด</td></tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </section>

<?php elseif ($tab === 'lostfound'): ?>
  <section class="g-card">
    <div class="g-card__head">
      <div>
        <h2 class="g-card__title">แจ้งของหาย / เก็บได้ (Lost &amp; Found)</h2>
        <p class="g-card__sub">ปิดเคสเมื่อเจ้าของได้รับคืนแล้ว หรือลบรายการที่ไม่เหมาะสม</p>
      </div>
      <div class="g-card__tools">
        <div class="adm-searchbox">
          <input type="search" data-filter-table="#tblLostFound" placeholder="ค้นหาสิ่งของ สถานที่ ผู้แจ้ง...">
        </div>
      </div>
    </div>
    <div class="table-scroll">
      <table class="cm-table" id="tblLostFound">
        <thead>
          <tr>
            <th>ประเภท</th>
            <th>สิ่งของ &amp; รายละเอียด</th>
            <th>สถานที่ / ติดต่อ</th>
            <th>สถานะ</th>
            <th style="text-align:right">จัดการ</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($lfItems as $lf): ?>
            <tr>
              <td>
                <span class="badge <?= $lf['item_type'] === 'LOST' ? 'badge--danger' : 'badge--accent' ?>">
                  <?= $lf['item_type'] === 'LOST' ? 'ของหาย' : 'เก็บได้' ?>
                </span>
              </td>
              <td>
                <div style="display:flex;align-items:flex-start;gap:10px">
                  <?php if (!empty($lf['photo_path'])): ?>
                    <a href="<?= e(base_url($lf['photo_path'])) ?>" target="_blank" rel="noopener">
                      <img src="<?= e(base_url($lf['photo_path'])) ?>" alt="" style="width:44px;height:44px;object-fit:cover;border-radius:8px;border:1px solid var(--line)">
                    </a>
                  <?php endif; ?>
                  <div>
                    <strong><?= e($lf['title']) ?></strong><br>
                    <small style="opacity:.78"><?= e($lf['description']) ?></small>
                  </div>
                </div>
              </td>
              <td>
                <div><?= e($lf['location'] ?: '—') ?></div>
                <small style="opacity:.7">ติดต่อ: <?= e($lf['contact_info'] ?: ($lf['reporter_email'] ?: '—')) ?></small>
              </td>
              <td>
                <span class="badge <?= $lf['status'] === 'OPEN' ? 'badge--warn' : 'badge--ok' ?>">
                  <?= $lf['status'] === 'OPEN' ? 'กำลังติดตาม' : 'ส่งคืน/ปิดเคสแล้ว' ?>
                </span>
              </td>
              <td style="text-align:right;white-space:nowrap">
                <?php if ($lf['status'] === 'OPEN'): ?>
                  <form method="post" style="display:inline">
                    <?= csrf_field() ?>
                    <input type="hidden" name="id" value="<?= (int)$lf['id'] ?>">
                    <input type="hidden" name="action_type" value="lf_resolve">
                    <button type="submit" class="btn btn--accent btn--sm">ปิดเคส (Resolve)</button>
                  </form>
                <?php else: ?>
                  <form method="post" style="display:inline">
                    <?= csrf_field() ?>
                    <input type="hidden" name="id" value="<?= (int)$lf['id'] ?>">
                    <input type="hidden" name="action_type" value="lf_reopen">
                    <button type="submit" class="btn btn--ghost btn--sm">เปิดใหม่</button>
                  </form>
                <?php endif; ?>
                <form method="post" style="display:inline" data-confirm="ยืนยันลบประกาศ '<?= e($lf['title']) ?>' ?">
                  <?= csrf_field() ?>
                  <input type="hidden" name="id" value="<?= (int)$lf['id'] ?>">
                  <input type="hidden" name="action_type" value="lf_delete">
                  <button type="submit" class="btn btn--danger btn--sm">ลบ</button>
                </form>
              </td>
            </tr>
          <?php endforeach; ?>
          <?php if (!$lfItems): ?>
            <tr><td colspan="5" style="text-align:center;color:var(--ink-3)">ยังไม่มีรายการแจ้งของหาย/เก็บได้</td></tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </section>

<?php else: ?>
  <section class="g-card" style="margin-bottom:20px">
    <div class="g-card__head">
      <div>
        <h2 class="g-card__title"><?= $editVibe ? 'แก้ไข Vibe Tag #' . (int)$editVibe['id'] : 'เพิ่ม Vibe Tag ใหม่' ?></h2>
        <p class="g-card__sub">ป้ายตัวตนสำหรับให้ผู้เข้าร่วมงานเลือกติดบนบัตร Smart Pass (สูงสุด ๕ ป้าย)</p>
      </div>
      <?php if ($editVibe): ?>
        <a class="btn btn--ghost btn--sm" href="<?= e(base_url('admin/boards.php?tab=vibetags')) ?>">ยกเลิกแก้ไข</a>
      <?php endif; ?>
    </div>
    <form method="post" style="display:grid;gap:14px">
      <?= csrf_field() ?>
      <input type="hidden" name="action_type" value="vibe_save">
      <input type="hidden" name="id" value="<?= (int)($editVibe['id'] ?? 0) ?>">

      <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));gap:14px">
        <div class="field">
          <label class="field__label" for="vb_label">ชื่อป้าย (ภาษาไทย) *</label>
          <input class="field__input" id="vb_label" name="label_th" type="text" required value="<?= e($editVibe['label_th'] ?? '') ?>" placeholder="เช่น สายร้องลูกทุ่ง">
        </div>
        <div class="field">
          <label class="field__label" for="vb_slug">Slug (ภาษาอังกฤษ)</label>
          <input class="field__input" id="vb_slug" name="slug" type="text" value="<?= e($editVibe['slug'] ?? '') ?>" placeholder="เช่น singer">
        </div>
        <div class="field">
          <label class="field__label" for="vb_emoji">Emoji</label>
          <input class="field__input" id="vb_emoji" name="emoji" type="text" value="<?= e($editVibe['emoji'] ?? '✨') ?>" maxlength="16">
        </div>
        <div class="field">
          <label class="field__label" for="vb_color">สีป้าย (Hex)</label>
          <input class="field__input" id="vb_color" name="color_hex" type="color" value="<?= e($editVibe['color_hex'] ?? '#7C3AED') ?>" style="height:42px;padding:4px">
        </div>
        <div class="field">
          <label class="field__label" for="vb_sort">ลำดับ</label>
          <input class="field__input" id="vb_sort" name="sort_order" type="number" min="0" value="<?= (int)($editVibe['sort_order'] ?? (count($vibes) + 1)) ?>">
        </div>
      </div>

      <div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:12px">
        <label style="display:inline-flex;align-items:center;gap:8px;font-size:.9rem">
          <input type="checkbox" name="is_active" value="1" <?= !isset($editVibe['is_active']) || (int)$editVibe['is_active'] === 1 ? 'checked' : '' ?>>
          เปิดให้ผู้เข้าร่วมเลือกใช้
        </label>
        <button type="submit" class="btn btn--accent"><?= $editVibe ? 'บันทึกการแก้ไข' : '+ เพิ่ม Vibe Tag' ?></button>
      </div>
    </form>
  </section>

  <section class="g-card">
    <div class="g-card__head">
      <div>
        <h2 class="g-card__title">รายการ Vibe Tags ทั้งหมด</h2>
      </div>
    </div>
    <div class="table-scroll">
      <table class="cm-table">
        <thead>
          <tr>
            <th class="num">#</th>
            <th>ตัวอย่างป้าย</th>
            <th>Slug</th>
            <th>สถานะ</th>
            <th style="text-align:right">จัดการ</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($vibes as $v): ?>
            <tr>
              <td class="num"><?= (int)$v['sort_order'] ?></td>
              <td>
                <span class="badge" style="background:<?= e($v['color_hex']) ?>1a;color:<?= e($v['color_hex']) ?>;border:1px solid <?= e($v['color_hex']) ?>44">
                  <?= e($v['emoji']) ?> <?= e($v['label_th']) ?>
                </span>
              </td>
              <td><code><?= e($v['slug']) ?></code></td>
              <td>
                <form method="post" style="display:inline">
                  <?= csrf_field() ?>
                  <input type="hidden" name="action_type" value="vibe_toggle">
                  <input type="hidden" name="id" value="<?= (int)$v['id'] ?>">
                  <button type="submit" class="badge <?= (int)$v['is_active'] === 1 ? 'badge--ok' : 'badge--neutral' ?>" style="cursor:pointer;border:0">
                    <?= (int)$v['is_active'] === 1 ? 'เปิดใช้งาน' : 'ปิดไว้' ?>
                  </button>
                </form>
              </td>
              <td style="text-align:right;white-space:nowrap">
                <a class="btn btn--ghost btn--sm" href="<?= e(base_url('admin/boards.php?tab=vibetags&edit_vibe=' . (int)$v['id'])) ?>">แก้ไข</a>
                <form method="post" style="display:inline" data-confirm="ยืนยันลบ Vibe Tag '<?= e($v['label_th']) ?>' ?">
                  <?= csrf_field() ?>
                  <input type="hidden" name="action_type" value="vibe_delete">
                  <input type="hidden" name="id" value="<?= (int)$v['id'] ?>">
                  <button type="submit" class="btn btn--danger btn--sm">ลบ</button>
                </form>
              </td>
            </tr>
          <?php endforeach; ?>
          <?php if (!$vibes): ?>
            <tr><td colspan="5" style="text-align:center;color:var(--ink-3)">ยังไม่มี Vibe Tags</td></tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </section>
<?php endif; ?>

<?php render_admin_footer(); ?>
