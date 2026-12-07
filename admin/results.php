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

render_admin_header('จัดการผลการประกวด', 'results', $admin);
if ($ok) echo '<div class="alert alert-ok">' . e($ok) . '</div>';
if ($err) echo '<div class="alert alert-err">' . e($err) . '</div>';
?>

<section class="panel">
  <h2>บันทึกผลการประกวดตามประเภทรางวัล</h2>
  <table>
    <thead><tr><th>รางวัล</th><th>มทร. ที่ได้รับรางวัล</th><th>ชื่อผู้เข้าประกวด / หมายเหตุ</th><th>เผยแพร่</th><th>บันทึก</th></tr></thead>
    <tbody>
      <?php foreach ($awards as $aw): ?>
      <tr>
        <td>
          <b><?= e($aw['award_group']) ?></b><br>
          <small><?= e($aw['rank_label']) ?> · <?= e($aw['trophy_note']) ?></small>
        </td>
        <td colspan="4">
          <form method="post" style="display:grid;grid-template-columns:1fr 1fr auto auto;gap:10px;align-items:center">
            <?= csrf_field() ?>
            <input type="hidden" name="award_id" value="<?= (int)$aw['id'] ?>">
            <select name="university_id">
              <option value="">— ยังไม่ระบุ —</option>
              <?php foreach ($unis as $u): ?>
                <option value="<?= (int)$u['id'] ?>" <?= ((int)($aw['university_id'] ?? 0) === (int)$u['id']) ? 'selected' : '' ?>><?= e($u['short_name']) ?></option>
              <?php endforeach; ?>
            </select>
            <input type="text" name="performer_name" placeholder="ชื่อนักร้อง / ทีม" value="<?= e($aw['performer_name'] ?? '') ?>">
            <label style="white-space:nowrap"><input type="checkbox" name="is_published" <?= !empty($aw['is_published']) ? 'checked' : '' ?>> เผยแพร่</label>
            <button type="submit" class="btn btn-primary btn-sm">บันทึก</button>
          </form>
        </td>
      </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</section>

<?php render_admin_footer(); ?>
