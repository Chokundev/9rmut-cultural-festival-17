<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/includes/layout.php';
$admin = require_admin();
$pdo = db();

$counts = [
    'news'            => (int)$pdo->query('SELECT COUNT(*) FROM ' . tbl('news'))->fetchColumn(),
    'downloads'       => (int)$pdo->query('SELECT COUNT(*) FROM ' . tbl('downloads'))->fetchColumn(),
    'items'           => (int)$pdo->query('SELECT COUNT(*) FROM ' . tbl('schedule_items'))->fetchColumn(),
    'blessings'       => (int)$pdo->query('SELECT COUNT(*) FROM ' . tbl('royal_blessings') . ' WHERE is_visible = 1')->fetchColumn(),
    'active_cards'    => (int)$pdo->query("SELECT COUNT(*) FROM " . tbl('cards') . " WHERE status = 'ACTIVE'")->fetchColumn(),
    'checkins'        => (int)$pdo->query('SELECT COUNT(*) FROM ' . tbl('checkins'))->fetchColumn(),
    'connections'     => (int)$pdo->query('SELECT COUNT(*) FROM ' . tbl('connections'))->fetchColumn(),
    'open_lost_found' => (int)$pdo->query("SELECT COUNT(*) FROM " . tbl('lost_found_items') . " WHERE status = 'OPEN'")->fetchColumn(),
];

$logs = $pdo->query('SELECT * FROM ' . tbl('activity_logs') . ' ORDER BY id DESC LIMIT 12')->fetchAll();

render_admin_header('ภาพรวมระบบ', 'dashboard', $admin, [
    'subtitle' => 'สรุปข้อมูลเว็บไซต์งานศิลปวัฒนธรรม ๙ ราชมงคล ครั้งที่ ๑๗ และประวัติการใช้งานล่าสุด',
]);
?>

<div class="ov-kpis">
  <article class="g-card kpi">
    <div class="kpi__top">
      <span class="kpi__label">ข่าวประกาศทั้งหมด</span>
      <span class="kpi__ic" aria-hidden="true">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M4 22h16a2 2 0 0 0 2-2V4a2 2 0 0 0-2-2H8a2 2 0 0 0-2 2v16a2 2 0 0 1-2 2Zm0 0a2 2 0 0 1-2-2v-9c0-1.1.9-2 2-2h2"/><path d="M18 14h-8"/><path d="M15 18h-5"/><path d="M10 6h8v4h-8V6Z"/></svg>
      </span>
    </div>
    <div class="kpi__val"><?= e(th_digits($counts['news'])) ?></div>
    <div class="kpi__meta"><a href="<?= e(base_url('admin/news.php')) ?>">จัดการข่าวประกาศ →</a></div>
  </article>

  <article class="g-card kpi">
    <div class="kpi__top">
      <span class="kpi__label">เอกสารดาวน์โหลด</span>
      <span class="kpi__ic" aria-hidden="true">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M14.5 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V7.5L14.5 2z"/><polyline points="14 2 14 8 20 8"/><path d="M12 18v-6"/><path d="m9 15 3 3 3-3"/></svg>
      </span>
    </div>
    <div class="kpi__val"><?= e(th_digits($counts['downloads'])) ?></div>
    <div class="kpi__meta"><a href="<?= e(base_url('admin/downloads.php')) ?>">จัดการเอกสาร →</a></div>
  </article>

  <article class="g-card kpi">
    <div class="kpi__top">
      <span class="kpi__label">รายการกำหนดการ</span>
      <span class="kpi__ic" aria-hidden="true">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect width="18" height="18" x="3" y="4" rx="2" ry="2"/><line x1="16" x2="16" y1="2" y2="6"/><line x1="8" x2="8" y1="2" y2="6"/><line x1="3" x2="21" y1="10" y2="10"/></svg>
      </span>
    </div>
    <div class="kpi__val"><?= e(th_digits($counts['items'])) ?></div>
    <div class="kpi__meta"><a href="<?= e(base_url('admin/schedule.php')) ?>">จัดการกำหนดการ →</a></div>
  </article>

  <article class="g-card kpi">
    <div class="kpi__top">
      <span class="kpi__label">ผู้ร่วมลงนามถวายพระพร</span>
      <span class="kpi__ic" aria-hidden="true">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M19 14c1.49-1.46 3-3.21 3-5.5A5.5 5.5 0 0 0 16.5 3c-1.76 0-3 .5-4.5 2-1.5-1.5-2.74-2-4.5-2A5.5 5.5 0 0 0 2 8.5c0 2.3 1.5 4.05 3 5.5l7 7Z"/></svg>
      </span>
    </div>
    <div class="kpi__val"><?= e(th_digits($counts['blessings'])) ?></div>
    <div class="kpi__meta"><a href="<?= e(base_url('admin/blessings.php')) ?>">ดูรายชื่อลงนาม →</a></div>
  </article>

  <article class="g-card kpi">
    <div class="kpi__top">
      <span class="kpi__label">บัตร Smart Pass ใช้งานอยู่</span>
      <span class="kpi__ic" aria-hidden="true">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="5" width="18" height="14" rx="2"/><circle cx="9" cy="12" r="2"/><path d="M15 10h3"/><path d="M15 14h3"/></svg>
      </span>
    </div>
    <div class="kpi__val"><?= e(th_digits($counts['active_cards'])) ?></div>
    <div class="kpi__meta"><a href="<?= e(base_url('admin/registration.php?tab=cards')) ?>">จัดการบัตร Smart Pass →</a></div>
  </article>

  <article class="g-card kpi">
    <div class="kpi__top">
      <span class="kpi__label">เช็กอินกิจกรรมหน้างาน</span>
      <span class="kpi__ic" aria-hidden="true">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="m9 12 2 2 4-4"/><rect x="3" y="3" width="18" height="18" rx="3"/></svg>
      </span>
    </div>
    <div class="kpi__val"><?= e(th_digits($counts['checkins'])) ?></div>
    <div class="kpi__meta"><a href="<?= e(base_url('admin/registration.php?tab=checkin')) ?>">เปิดจุดเช็กอิน →</a></div>
  </article>

  <article class="g-card kpi">
    <div class="kpi__top">
      <span class="kpi__label">การเชื่อมต่อเพื่อนข้าม มทร.</span>
      <span class="kpi__ic" aria-hidden="true">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
      </span>
    </div>
    <div class="kpi__val"><?= e(th_digits($counts['connections'])) ?></div>
    <div class="kpi__meta"><a href="<?= e(base_url('admin/registration.php?tab=participants')) ?>">ดูผู้เข้าร่วมงาน →</a></div>
  </article>

  <article class="g-card kpi">
    <div class="kpi__top">
      <span class="kpi__label">ของหาย / เก็บได้ (เปิดอยู่)</span>
      <span class="kpi__ic" aria-hidden="true">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/></svg>
      </span>
    </div>
    <div class="kpi__val"><?= e(th_digits($counts['open_lost_found'])) ?></div>
    <div class="kpi__meta"><a href="<?= e(base_url('admin/boards.php?tab=lostfound')) ?>">จัดการบอร์ด &amp; ของหาย →</a></div>
  </article>
</div>

<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(300px,1fr));gap:18px;margin-bottom:20px">
  <section class="g-card">
    <div class="g-card__head">
      <div>
        <h2 class="g-card__title">ทางลัดจัดการงาน</h2>
        <p class="g-card__sub">เข้าถึงโมดูลหลักที่ใช้บริหารจัดการเว็บไซต์ได้ทันที</p>
      </div>
    </div>
    <div style="display:flex;flex-wrap:wrap;gap:10px">
      <a class="btn btn--accent btn--sm" href="<?= e(base_url('admin/news.php')) ?>">+ เพิ่มข่าวประกาศ</a>
      <a class="btn btn--ghost btn--sm" href="<?= e(base_url('admin/gallery.php')) ?>">อัปโหลดภาพ Carousel</a>
      <a class="btn btn--ghost btn--sm" href="<?= e(base_url('admin/downloads.php')) ?>">เพิ่มเอกสารดาวน์โหลด</a>
      <a class="btn btn--ghost btn--sm" href="<?= e(base_url('admin/schedule.php')) ?>">จัดการกำหนดการ</a>
      <a class="btn btn--ghost btn--sm" href="<?= e(base_url('admin/results.php')) ?>">บันทึกผลการประกวด</a>
      <a class="btn btn--ghost btn--sm" href="<?= e(base_url('admin/photobooth.php')) ?>">กรอบรูป Photobooth</a>
      <a class="btn btn--ghost btn--sm" href="<?= e(base_url('admin/survival.php')) ?>">คู่มือเอาตัวรอด &amp; ๙ มทร.</a>
      <a class="btn btn--ghost btn--sm" href="<?= e(base_url('admin/boards.php')) ?>">ดูแลบอร์ด &amp; ของหาย</a>
      <a class="btn btn--ghost btn--sm" href="<?= e(base_url('admin/settings.php')) ?>">ตั้งค่าถ่ายทอดสด</a>
    </div>
  </section>

  <section class="g-card">
    <div class="g-card__head">
      <div>
        <h2 class="g-card__title">ศูนย์ควบคุม Smart Pass &amp; บัตร</h2>
        <p class="g-card__sub">หมวด ④ ลงทะเบียน บัตรประจำตัว และเช็กอินหน้างาน</p>
      </div>
      <div class="g-card__tools">
        <span class="badge badge--ok">พร้อมใช้งาน</span>
      </div>
    </div>
    <div style="display:grid;gap:8px">
      <div class="list-row" style="display:flex;justify-content:space-between;align-items:center;gap:12px">
        <span>จัดการชุดบัตร Smart Pass / CSV / บัตรสำรอง</span>
        <a class="btn btn--ghost btn--sm" href="<?= e(base_url('admin/registration.php?tab=cards')) ?>">เปิดจัดการบัตร</a>
      </div>
      <div class="list-row" style="display:flex;justify-content:space-between;align-items:center;gap:12px">
        <span>พิมพ์ ID Card / AD Card (Batch A4)</span>
        <a class="btn btn--ghost btn--sm" href="<?= e(base_url('admin/registration.php?tab=idcard')) ?>">เปิดหน้าพิมพ์บัตร</a>
      </div>
      <div class="list-row" style="display:flex;justify-content:space-between;align-items:center;gap:12px">
        <span>รายชื่อผู้เข้าร่วม &amp; จัดการสิทธิ์ STAFF</span>
        <a class="btn btn--ghost btn--sm" href="<?= e(base_url('admin/registration.php?tab=participants')) ?>">ดูผู้เข้าร่วม</a>
      </div>
      <div class="list-row" style="display:flex;justify-content:space-between;align-items:center;gap:12px">
        <span>เช็กอินหน้างานด้วย QR / กล้อง</span>
        <a class="btn btn--ghost btn--sm" href="<?= e(base_url('admin/registration.php?tab=checkin')) ?>">เปิดจุดเช็กอิน</a>
      </div>
    </div>
  </section>
</div>

<section class="g-card">
  <div class="g-card__head">
    <div>
      <h2 class="g-card__title">ประวัติการใช้งานล่าสุด</h2>
      <p class="g-card__sub">บันทึกกิจกรรมผู้ดูแลระบบ ๑๒ รายการล่าสุด</p>
    </div>
    <div class="g-card__tools">
      <div class="adm-searchbox">
        <input type="search" data-filter-table="#tblActivityLogs" placeholder="ค้นหาประวัติ...">
      </div>
    </div>
  </div>
  <div class="table-scroll">
    <table class="cm-table" id="tblActivityLogs">
      <thead>
        <tr>
          <th>เวลา</th>
          <th>ผู้ดูแล</th>
          <th>การกระทำ</th>
          <th>รายละเอียด</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($logs as $l): ?>
        <tr>
          <td style="white-space:nowrap"><?= e($l['created_at']) ?></td>
          <td><?= e($l['admin_email'] ?: '—') ?></td>
          <td>
            <?php
              $act = (string)($l['action'] ?? '');
              $badgeCls = $act === 'delete' ? 'badge--danger' : ($act === 'create' ? 'badge--ok' : 'badge--accent');
            ?>
            <span class="badge <?= $badgeCls ?>"><?= e($l['action'] . ' · ' . $l['entity']) ?></span>
          </td>
          <td><?= e($l['detail']) ?></td>
        </tr>
        <?php endforeach; ?>
        <?php if (!$logs): ?>
        <tr><td colspan="4" style="text-align:center;color:var(--ink-3)">ยังไม่มีประวัติการใช้งาน</td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</section>

<?php render_admin_footer(); ?>
