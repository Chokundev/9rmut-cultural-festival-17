<?php
/**
 * Stamp Rally Passport 9 มทร. (stamps.php)
 * ตาราง 3x3 มทร., รางวัลลับ 5/9 และ 9/9, และรายชื่อเพื่อนแยกตาม มทร.
 */

require_once __DIR__ . '/includes/card_service.php';
require_once __DIR__ . '/includes/app_layout.php';

$user = current_user();

$universities = db()->query(
    'SELECT id, code, short_name, full_name, province, color_hex FROM ' . tbl('universities') . ' ORDER BY sort_order ASC LIMIT 9'
)->fetchAll();

$stampsByUni = [];
$friendsByUni = [];

if ($user) {
    $uid = (int)$user['id'];

    $stStmt = db()->prepare('SELECT university_id, source, unlocked_at FROM ' . tbl('user_stamps') . ' WHERE user_id = ?');
    $stStmt->execute([$uid]);
    foreach ($stStmt->fetchAll() as $st) {
        $stampsByUni[(int)$st['university_id']] = $st;
    }

    $fStmt = db()->prepare(
        'SELECT u.id, u.nickname, u.full_name, u.university_id, c.qr_token
         FROM ' . tbl('connections') . ' conn
         JOIN ' . tbl('users') . ' u ON u.id = conn.target_user_id
         LEFT JOIN ' . tbl('cards') . ' c ON c.claimed_by_user_id = u.id AND c.status = "ACTIVE"
         WHERE conn.scanner_user_id = ? AND u.university_id IS NOT NULL
         ORDER BY conn.scanned_at DESC'
    );
    $fStmt->execute([$uid]);
    foreach ($fStmt->fetchAll() as $fr) {
        $uId = (int)$fr['university_id'];
        $friendsByUni[$uId][] = [
            'nickname' => (string)($fr['nickname'] ?: $fr['full_name']),
            'url'      => !empty($fr['qr_token']) ? card_url($fr['qr_token']) : null,
        ];
    }
}

$totalStamps = count($stampsByUni);
$pct = min(100, (int)round(($totalStamps / 9) * 100));

$secretFrames = db()->query(
    'SELECT slug, title, unlock_stamp_count, accent_color FROM ' . tbl('photobooth_frames') . '
     WHERE is_active = 1 AND unlock_rule = "STAMP_COUNT"
     ORDER BY unlock_stamp_count ASC'
)->fetchAll();

render_app_header('สมุดตราประทับ ๙ มทร.', 'stamps', $user);
?>

<section class="app-card" style="background:var(--grad-royal); color:#fff; border-color:rgba(221,183,94,.45);">
  <div style="display:flex; align-items:center; justify-content:space-between; gap:10px;">
    <div>
      <div style="font-size:.82rem; color:var(--gold-pale);">Stamp Rally Passport</div>
      <h2 style="color:#fff; font-size:1.22rem;">สะสมครบ <?= th_digits($totalStamps) ?> / ๙ ราชมงคล</h2>
    </div>
    <a href="<?= e(base_url('scan.php')) ?>" class="app-btn app-btn-gold app-btn-sm">สแกนเพิ่ม</a>
  </div>
  <div style="margin-top:12px; height:10px; border-radius:999px; background:rgba(255,255,255,.16); overflow:hidden;">
    <div style="height:100%; width:<?= $pct ?>%; background:var(--grad-gold); border-radius:999px; transition:width .4s ease;"></div>
  </div>
  <p style="margin-top:8px; font-size:.82rem; color:rgba(255,255,255,.84);">
    <?= $user
        ? 'สแกน QR ของเพื่อนต่าง มทร. เพื่อสะสมตราประทับและปลดล็อกกรอบ Photobooth ประจำมหาวิทยาลัย'
        : 'เข้าสู่ระบบและเปิดใช้งานบัตร Smart Pass เพื่อเริ่มสะสมตราประทับ ๙ มทร.' ?>
  </p>
</section>

<!-- 3x3 RMUT Grid -->
<section style="margin-top:14px;">
  <div class="stamp-grid">
    <?php foreach ($universities as $uni): ?>
      <?php
        $uId = (int)$uni['id'];
        $stamped = isset($stampsByUni[$uId]);
        $stampInfo = $stampsByUni[$uId] ?? null;
        $uniFriends = $friendsByUni[$uId] ?? [];
        $uniColor = $uni['color_hex'] ?: '#4E2C70';
      ?>
      <button type="button"
              class="stamp-slot <?= $stamped ? 'is-stamped' : '' ?>"
              style="--rmut-color: <?= e($uniColor) ?>;"
              data-uni-slot
              data-uni-name="<?= e($uni['short_name']) ?>"
              data-uni-full="<?= e($uni['full_name']) ?>"
              data-uni-code="<?= e($uni['code']) ?>"
              data-uni-stamped="<?= $stamped ? '1' : '0' ?>"
              data-uni-time="<?= $stampInfo ? e(th_date($stampInfo['unlocked_at'])) : '' ?>"
              data-uni-friends='<?= e(json_encode($uniFriends, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)) ?>'>
        <div class="stamp-seal"><?= e($uni['code'] ?: 'RMUT') ?></div>
        <div class="stamp-name"><?= e($uni['short_name']) ?></div>
        <div class="stamp-time">
          <?php if ($stamped): ?>
            <?= th_digits(count($uniFriends)) ?> เพื่อน ✓
          <?php else: ?>
            รอปลดล็อก
          <?php endif; ?>
        </div>
      </button>
    <?php endforeach; ?>
  </div>
</section>

<!-- Secret Rewards 5/9 & 9/9 -->
<div class="app-section-head">
  <h2>รางวัลลับ Photobooth</h2>
  <span class="app-section-sub">๕/๙ & ๙/๙ มทร.</span>
</div>

<div style="display:flex; flex-direction:column; gap:10px;">
  <?php foreach ($secretFrames as $sf): ?>
    <?php
      $need = (int)($sf['unlock_stamp_count'] ?? 5);
      $unlocked = ($totalStamps >= $need);
    ?>
    <section class="app-card" style="display:flex; align-items:center; justify-content:space-between; gap:12px; border-color:<?= $unlocked ? 'var(--gold)' : 'var(--hairline)' ?>; background:<?= $unlocked ? 'linear-gradient(135deg,#FFFDF6,#F9EED2)' : 'var(--white)' ?>;">
      <div>
        <span class="role-badge <?= $unlocked ? 'is-vip' : '' ?>" style="<?= $unlocked ? '' : 'background:var(--cream); color:var(--muted); border-color:var(--hairline);' ?>">
          <?= $unlocked ? 'ปลดล็อกแล้ว ✦' : 'ต้องสะสม ' . th_digits($need) . '/๙ มทร.' ?>
        </span>
        <h3 style="font-size:1rem; margin-top:6px;"><?= e($sf['title']) ?></h3>
        <div class="app-section-sub">
          <?= $unlocked ? 'พร้อมใช้งานใน Photobooth แล้ว' : 'เหลืออีก ' . th_digits(max(0, $need - $totalStamps)) . ' มทร. เพื่อปลดล็อก' ?>
        </div>
      </div>
      <?php if ($unlocked): ?>
        <a href="<?= e(base_url('photobooth.php')) ?>" class="app-btn app-btn-gold app-btn-sm" style="flex:none;">ถ่ายรูปเลย</a>
      <?php else: ?>
        <a href="<?= e(base_url('scan.php')) ?>" class="app-btn app-btn-outline app-btn-sm" style="flex:none;">สแกน</a>
      <?php endif; ?>
    </section>
  <?php endforeach; ?>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
  var app = window.RMUT_APP;
  if (!app) return;

  document.querySelectorAll('[data-uni-slot]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var name = btn.getAttribute('data-uni-name') || '';
      var full = btn.getAttribute('data-uni-full') || '';
      var code = btn.getAttribute('data-uni-code') || '';
      var stamped = btn.getAttribute('data-uni-stamped') === '1';
      var time = btn.getAttribute('data-uni-time') || '';
      var friends = [];
      try { friends = JSON.parse(btn.getAttribute('data-uni-friends') || '[]'); } catch (e) {}

      var wrap = document.createElement('div');
      var sub = document.createElement('p');
      sub.className = 'app-section-sub';
      sub.textContent = full + ' (' + code + ')';
      wrap.appendChild(sub);

      var statusBox = document.createElement('div');
      statusBox.style.cssText = 'margin:12px 0;padding:10px 12px;border-radius:12px;background:' + (stamped ? 'var(--success-bg)' : 'var(--cream)') + ';';
      statusBox.textContent = stamped
        ? ('✓ ปลดล็อกตราประทับแล้ว' + (time ? ' · ' + time : ''))
        : 'ยังไม่ได้สะสมตราประทับ มทร. นี้ — สแกน QR ของเพื่อนจาก ' + name;
      wrap.appendChild(statusBox);

      var fTitle = document.createElement('h3');
      fTitle.style.cssText = 'font-size:.96rem;margin:10px 0 8px;';
      fTitle.textContent = 'เพื่อนที่พบจาก ' + name + ' (' + friends.length + ')';
      wrap.appendChild(fTitle);

      if (!friends.length) {
        var emp = document.createElement('div');
        emp.className = 'app-empty';
        emp.textContent = 'ยังไม่มีรายชื่อเพื่อนจาก มทร. นี้';
        wrap.appendChild(emp);
      } else {
        var list = document.createElement('div');
        list.style.cssText = 'display:flex;flex-direction:column;gap:6px;';
        friends.forEach(function (fr) {
          var a = document.createElement('a');
          a.href = fr.url || '#';
          a.className = 'app-btn app-btn-tonal app-btn-sm';
          a.style.justifyContent = 'space-between';
          a.textContent = fr.nickname;
          var arrow = document.createElement('span');
          arrow.textContent = 'ดูบัตร →';
          a.appendChild(arrow);
          list.appendChild(a);
        });
        wrap.appendChild(list);
      }

      app.openModal({ title: name, node: wrap });
    });
  });
});
</script>

<?php render_app_footer(); ?>
