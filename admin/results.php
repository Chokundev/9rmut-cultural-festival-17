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
        $awardId = (int)($_POST['award_id'] ?? 0);
        $uniId = !empty($_POST['university_id']) ? (int)$_POST['university_id'] : null;
        $performer = trim((string)($_POST['performer_name'] ?? ''));
        $isPub = isset($_POST['is_published']) ? 1 : 0;

        $stmt = $pdo->prepare(
            'INSERT INTO ' . tbl('results') . ' (award_id, university_id, performer_name, is_published)
             VALUES (?, ?, ?, ?)
             ON DUPLICATE KEY UPDATE university_id=VALUES(university_id), performer_name=VALUES(performer_name), is_published=VALUES(is_published)'
        );
        $stmt->execute([$awardId, $uniId, $performer, $isPub]);
        log_activity($admin['id'], $admin['email'], 'update', 'result', $awardId, 'อัปเดตผลรางวัล ID ' . $awardId);
        $ok = 'บันทึกผลการประกวดเรียบร้อยแล้ว';
    }
}

$unis = $pdo->query('SELECT id, short_name FROM ' . tbl('universities') . ' ORDER BY sort_order ASC')->fetchAll();
$awards = $pdo->query(
    'SELECT a.*, c.title AS cat_title, r.university_id, r.performer_name, r.is_published
     FROM ' . tbl('awards') . ' a
     JOIN ' . tbl('contest_categories') . ' c ON c.id = a.category_id
     LEFT JOIN ' . tbl('results') . ' r ON r.award_id = a.id
     ORDER BY c.sort_order ASC, a.award_group ASC, a.rank_order ASC'
)->fetchAll();

$subtabs = [
    ['label' => 'กำหนดการ',   'href' => base_url('admin/schedule.php'), 'active' => false],
    ['label' => 'ผลการประกวด', 'href' => base_url('admin/results.php'),  'active' => true],
];
$toast = ($ok || $err) ? ['msg' => $ok ?: $err, 'type' => $ok ? 'ok' : 'err'] : null;

render_admin_header('จัดการผลการประกวด', 'events', $admin, [
    'subtitle' => 'บันทึกและเผยแพร่ผลการประกวดแยกตามประเภทรางวัลและสถาบัน มทร.',
    'subtabs'  => $subtabs,
    'toast'    => $toast,
]);
?>

<section class="g-card">
  <div class="g-card__head">
    <div>
      <h2 class="g-card__title">บันทึกผลการประกวดตามประเภทรางวัล</h2>
      <p class="g-card__sub">จำนวนทั้งหมด <span style="font-variant-numeric:tabular-nums"><?= count($awards) ?></span> รางวัล — กดบันทึกทีละรายการ</p>
    </div>
    <div class="g-card__tools">
      <div class="adm-searchbox">
        <input type="search" data-filter-table="#resultsTable" placeholder="ค้นหารางวัล ประเภท หรือชื่อผู้เข้าประกวด...">
      </div>
    </div>
  </div>
  <div class="table-scroll">
    <table class="cm-table" id="resultsTable">
      <thead>
        <tr>
          <th>รางวัล</th>
          <th>มทร. ที่ได้รับรางวัล</th>
          <th>ชื่อผู้เข้าประกวด / หมายเหตุ</th>
          <th>เผยแพร่</th>
          <th style="text-align:right">บันทึก</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($awards as $aw): ?>
        <tr>
          <td>
            <strong><?= e($aw['award_group']) ?></strong>
            <?php if (!empty($aw['is_published'])): ?>
              <span class="badge badge--ok" style="margin-left:6px">เผยแพร่แล้ว</span>
            <?php else: ?>
              <span class="badge" style="margin-left:6px">ฉบับร่าง</span>
            <?php endif; ?>
            <br>
            <small style="opacity:.75"><?= e($aw['rank_label']) ?> · <?= e($aw['trophy_note']) ?></small>
          </td>
          <td colspan="4">
            <form method="post" style="display:grid;grid-template-columns:minmax(150px,1fr) minmax(160px,1fr) auto auto;gap:10px;align-items:center">
              <?= csrf_field() ?>
              <input type="hidden" name="award_id" value="<?= (int)$aw['id'] ?>">
              <select class="field__input" name="university_id" aria-label="มทร. ที่ได้รับรางวัล">
                <option value="">— ยังไม่ระบุ —</option>
                <?php foreach ($unis as $u): ?>
                  <option value="<?= (int)$u['id'] ?>" <?= ((int)($aw['university_id'] ?? 0) === (int)$u['id']) ? 'selected' : '' ?>><?= e($u['short_name']) ?></option>
                <?php endforeach; ?>
              </select>
              <input class="field__input" type="text" name="performer_name" placeholder="ชื่อนักร้อง / ทีม" value="<?= e($aw['performer_name'] ?? '') ?>">
              <label style="white-space:nowrap;display:inline-flex;align-items:center;gap:6px;cursor:pointer;font-size:.88rem">
                <input type="checkbox" name="is_published" <?= !empty($aw['is_published']) ? 'checked' : '' ?>>
                <span>เผยแพร่</span>
              </label>
              <button type="submit" class="btn btn--primary btn--sm">บันทึก</button>
            </form>
          </td>
        </tr>
        <?php endforeach; ?>
        <?php if (!$awards): ?>
        <tr>
          <td colspan="5" style="text-align:center;opacity:.65;padding:24px">ไม่พบข้อมูลรายการรางวัล</td>
        </tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</section>

<?php render_admin_footer(); ?>
