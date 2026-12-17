<?php
/**
 * Module 6: Digital Post-it Wall & Lost & Found Board
 * บอร์ดโน้ตแปะความทรงจำ (5 ธีมพาสเทล) และบอร์ดแจ้งของหาย / เก็บได้
 */

require_once __DIR__ . '/includes/user_auth.php';
require_once __DIR__ . '/includes/app_layout.php';

$user = current_user();
$activeRoles = ['LEADER', 'PERFORMER', 'STAFF', 'ADMIN'];
$isActiveUser = $user && in_array($user['role'] ?? '', $activeRoles, true);

$pdo = db();
$unisTable = tbl('universities');
$universities = $pdo->query(
    "SELECT id, code, short_name, color_hex
     FROM {$unisTable}
     ORDER BY id ASC"
)->fetchAll();

$initialTab = (($_GET['tab'] ?? '') === 'lost-found') ? 'lost-found' : 'sticky';

render_app_header('บอร์ดโน้ต & ของหาย', 'guide', $user);
?>

<style>
  .boards-subpill { margin-bottom: 12px; }
  /* 5 Pastel Sticky Themes */
  .sticky-gold   { background: #FBF0C9; }
  .sticky-purple { background: #F1EAFA; }
  .sticky-mint   { background: #E7F6EE; }
  .sticky-peach  { background: #FDECE2; }
  .sticky-sky    { background: #E6F2FC; }

  .sticky-rmut-badge {
    display: inline-flex;
    align-items: center;
    gap: 5px;
    padding: 2px 8px;
    border-radius: 999px;
    background: rgba(255, 255, 255, .72);
    border: 1px solid rgba(42, 32, 25, .1);
    font-size: .72rem;
    font-weight: 600;
    color: var(--purple-ink);
  }
  .sticky-rmut-dot {
    width: 8px;
    height: 8px;
    border-radius: 50%;
    flex: none;
  }

  .theme-swatches {
    display: flex;
    gap: 10px;
    flex-wrap: wrap;
  }
  .theme-swatch {
    width: 42px;
    height: 42px;
    border-radius: 12px;
    border: 2px solid rgba(42, 32, 25, .14);
    cursor: pointer;
    display: grid;
    place-items: center;
    font-size: .78rem;
    font-weight: 700;
    color: var(--purple-ink);
    transition: transform .15s, border-color .15s;
  }
  .theme-swatch.is-selected {
    border: 3px solid var(--purple);
    transform: scale(1.06);
  }

  .filter-bar {
    display: flex;
    gap: 8px;
    flex-wrap: wrap;
    align-items: center;
    margin-bottom: 12px;
  }
  .filter-pills {
    display: flex;
    gap: 6px;
    flex-wrap: wrap;
  }
  .filter-pill {
    min-height: 36px;
    padding: 5px 12px;
    border-radius: 999px;
    border: 1px solid var(--hairline);
    background: var(--cream);
    color: var(--purple-ink);
    font-family: var(--font-body);
    font-size: .8rem;
    font-weight: 600;
    cursor: pointer;
  }
  .filter-pill.is-active {
    background: var(--purple);
    color: #fff;
    border-color: var(--purple);
  }

  .lf-meta-row {
    display: flex;
    flex-wrap: wrap;
    gap: 8px;
    margin-top: 6px;
    font-size: .78rem;
    color: var(--muted);
  }
  .lf-actions {
    margin-top: 10px;
    display: flex;
    gap: 8px;
    flex-wrap: wrap;
  }
  .lf-thumb-btn {
    padding: 0;
    border: 0;
    background: transparent;
    cursor: zoom-in;
    flex: none;
  }

  .guest-prompt-card {
    background: var(--cream);
    border: 1px dashed var(--hairline);
    border-radius: var(--radius);
    padding: 14px 16px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    margin-bottom: 14px;
    flex-wrap: wrap;
  }
</style>

<!-- Sub-pill switcher between Guide and Boards -->
<nav class="app-tabs boards-subpill" aria-label="สลับหน้าคู่มือและบอร์ด">
  <a href="<?= e(base_url('guide.php')) ?>" class="app-tab-btn" style="display:flex;align-items:center;justify-content:center;text-decoration:none;">
    คู่มือเอาตัวรอด
  </a>
  <a href="<?= e(base_url('boards.php')) ?>" class="app-tab-btn is-active" style="display:flex;align-items:center;justify-content:center;text-decoration:none;">
    บอร์ดโน้ต &amp; ของหาย
  </a>
</nav>

<!-- Module 6 Segmented Tabs -->
<div class="app-tabs" role="tablist" aria-label="เลือกบอร์ด">
  <button type="button" class="app-tab-btn <?= $initialTab === 'sticky' ? 'is-active' : '' ?>"
          role="tab" aria-selected="<?= $initialTab === 'sticky' ? 'true' : 'false' ?>"
          data-board-tab="sticky">
    กระดาษโน้ตมิตรภาพ
  </button>
  <button type="button" class="app-tab-btn <?= $initialTab === 'lost-found' ? 'is-active' : '' ?>"
          role="tab" aria-selected="<?= $initialTab === 'lost-found' ? 'true' : 'false' ?>"
          data-board-tab="lost-found">
    แจ้งของหาย / เก็บได้
  </button>
</div>

<!-- ================= TAB 1: DIGITAL POST-IT WALL ================= -->
<section id="panelSticky" <?= $initialTab !== 'sticky' ? 'hidden' : '' ?>>
  <?php if ($isActiveUser): ?>
    <div style="margin-bottom:12px;">
      <button type="button" class="app-btn app-btn-primary app-btn-block" id="btnOpenStickyCompose">
        เขียนโน้ตแปะบอร์ดความทรงจำ
      </button>
    </div>
  <?php else: ?>
    <div class="guest-prompt-card">
      <div>
        <div style="font-weight:700;color:var(--purple-ink);font-size:.92rem;">อยากแปะโน้ตฝากข้อความถึงเพื่อนๆ ไหม?</div>
        <div style="font-size:.82rem;color:var(--muted);">เข้าสู่ระบบและลงทะเบียนบัตร Smart Pass เพื่อโพสต์บนบอร์ด</div>
      </div>
      <a href="<?= e(base_url('pass.php')) ?>" class="app-btn app-btn-gold app-btn-sm">ไปที่บัตรของฉัน</a>
    </div>
  <?php endif; ?>

  <div class="filter-bar">
    <label for="stickyRmutFilter" class="app-label" style="margin:0;white-space:nowrap;">กรองตาม มทร.:</label>
    <select id="stickyRmutFilter" class="app-select" style="flex:1;min-height:42px;padding:6px 12px;font-size:.88rem;">
      <option value="0">ทุกมหาวิทยาลัย (ทั้งหมด)</option>
      <?php foreach ($universities as $u): ?>
        <option value="<?= (int)$u['id'] ?>"><?= e($u['short_name']) ?></option>
      <?php endforeach; ?>
    </select>
  </div>

  <div class="sticky-grid" id="stickyGrid"></div>
  <div class="app-empty" id="stickyEmpty" hidden>ยังไม่มีโน้ตในหมวดนี้ มาเป็นคนแรกที่แปะโน้ตกันเลย!</div>
  <div style="margin-top:14px;text-align:center;" id="stickyMoreWrap" hidden>
    <button type="button" class="app-btn app-btn-outline app-btn-sm" id="btnStickyMore">โหลดโน้ตเพิ่มเติม</button>
  </div>
</section>

<!-- ================= TAB 2: LOST & FOUND ================= -->
<section id="panelLostFound" <?= $initialTab !== 'lost-found' ? 'hidden' : '' ?>>
  <?php if ($isActiveUser): ?>
    <div style="margin-bottom:12px;">
      <button type="button" class="app-btn app-btn-primary app-btn-block" id="btnOpenLfCompose">
        แจ้งของหาย / เก็บของได้
      </button>
    </div>
  <?php else: ?>
    <div class="guest-prompt-card">
      <div>
        <div style="font-weight:700;color:var(--purple-ink);font-size:.92rem;">ต้องการแจ้งของหายหรือของที่เก็บได้?</div>
        <div style="font-size:.82rem;color:var(--muted);">เฉพาะผู้ถือบัตร Smart Pass ที่ลงทะเบียนแล้วเท่านั้น</div>
      </div>
      <a href="<?= e(base_url('pass.php')) ?>" class="app-btn app-btn-gold app-btn-sm">ไปที่บัตรของฉัน</a>
    </div>
  <?php endif; ?>

  <div class="filter-bar" style="justify-content:space-between;">
    <div class="filter-pills" id="lfTypePills" role="group" aria-label="กรองประเภท">
      <button type="button" class="filter-pill is-active" data-lf-type="ALL">ทั้งหมด</button>
      <button type="button" class="filter-pill" data-lf-type="LOST">ของหาย</button>
      <button type="button" class="filter-pill" data-lf-type="FOUND">เก็บได้</button>
    </div>
    <div class="filter-pills" id="lfStatusPills" role="group" aria-label="กรองสถานะ">
      <button type="button" class="filter-pill is-active" data-lf-status="OPEN">กำลังดำเนินการ</button>
      <button type="button" class="filter-pill" data-lf-status="RESOLVED">ส่งคืนแล้ว</button>
      <button type="button" class="filter-pill" data-lf-status="ALL">ทุกสถานะ</button>
    </div>
  </div>

  <div class="lf-list" id="lfList"></div>
  <div class="app-empty" id="lfEmpty" hidden>ไม่พบรายการแจ้งของหาย / เก็บได้ในตัวกรองนี้</div>
  <div style="margin-top:14px;text-align:center;" id="lfMoreWrap" hidden>
    <button type="button" class="app-btn app-btn-outline app-btn-sm" id="btnLfMore">โหลดรายการเพิ่มเติม</button>
  </div>
</section>

<script>
(function () {
  'use strict';

  var APP = window.RMUT_APP || {};
  function resolveUrl(path) {
    if (APP && typeof APP.resolveUrl === 'function') {
      return APP.resolveUrl(path);
    }
    return path;
  }
  var isActiveUser = <?= $isActiveUser ? 'true' : 'false' ?>;
  var THEMES = [
    { id: 'gold',   label: 'ทองอ่อน', hex: '#FBF0C9' },
    { id: 'purple', label: 'ม่วงพาสเทล', hex: '#F1EAFA' },
    { id: 'mint',   label: 'เขียวมิ้นต์', hex: '#E7F6EE' },
    { id: 'peach',  label: 'พีช', hex: '#FDECE2' },
    { id: 'sky',    label: 'ฟ้าอ่อน', hex: '#E6F2FC' }
  ];

  function esc(str) {
    return String(str || '')
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;');
  }

  function formatShortTime(dtStr) {
    if (!dtStr) return '';
    var d = new Date(dtStr.replace(' ', 'T'));
    if (isNaN(d.getTime())) return dtStr;
    return d.toLocaleDateString('th-TH', { day: 'numeric', month: 'short' }) + ' ' +
           d.toLocaleTimeString('th-TH', { hour: '2-digit', minute: '2-digit' });
  }

  // ========== Tab Switching ==========
  var tabBtns = document.querySelectorAll('[data-board-tab]');
  var panelSticky = document.getElementById('panelSticky');
  var panelLf = document.getElementById('panelLostFound');

  function switchTab(tab) {
    tabBtns.forEach(function (btn) {
      var active = btn.getAttribute('data-board-tab') === tab;
      btn.classList.toggle('is-active', active);
      btn.setAttribute('aria-selected', active ? 'true' : 'false');
    });
    panelSticky.hidden = (tab !== 'sticky');
    panelLf.hidden = (tab !== 'lost-found');
    if (tab === 'lost-found' && !lfLoadedOnce) {
      loadLostFound(true);
    }
  }

  tabBtns.forEach(function (btn) {
    btn.addEventListener('click', function () {
      switchTab(btn.getAttribute('data-board-tab'));
    });
  });

  // ========== Sticky Notes ==========
  var stickyState = { page: 1, uniId: 0, loading: false };
  var stickyGrid = document.getElementById('stickyGrid');
  var stickyEmpty = document.getElementById('stickyEmpty');
  var stickyMoreWrap = document.getElementById('stickyMoreWrap');
  var stickyRmutFilter = document.getElementById('stickyRmutFilter');

  function renderStickyCard(item) {
    var theme = item.color_theme || 'gold';
    var card = document.createElement('article');
    card.className = 'sticky-note sticky-' + theme;

    var msgDiv = document.createElement('div');
    msgDiv.className = 'sticky-msg';
    msgDiv.textContent = item.message || '';
    card.appendChild(msgDiv);

    var meta = document.createElement('div');
    meta.className = 'sticky-meta';

    var left = document.createElement('div');
    left.style.display = 'flex';
    left.style.flexDirection = 'column';
    left.style.gap = '4px';

    var author = document.createElement('strong');
    author.style.color = 'var(--purple-ink)';
    author.textContent = item.author_name || 'ผู้ร่วมงาน';
    left.appendChild(author);

    if (item.university_short_name) {
      var badge = document.createElement('span');
      badge.className = 'sticky-rmut-badge';
      var dot = document.createElement('span');
      dot.className = 'sticky-rmut-dot';
      dot.style.background = item.university_color || '#4E2C70';
      badge.appendChild(dot);
      badge.appendChild(document.createTextNode(item.university_short_name));
      left.appendChild(badge);
    }

    var right = document.createElement('span');
    right.style.whiteSpace = 'nowrap';
    right.textContent = formatShortTime(item.created_at);

    meta.appendChild(left);
    meta.appendChild(right);
    card.appendChild(meta);
    return card;
  }

  function loadStickyNotes(reset) {
    if (stickyState.loading) return;
    stickyState.loading = true;
    if (reset) {
      stickyState.page = 1;
      stickyGrid.innerHTML = '';
    }
    var url = resolveUrl('api/sticky_notes.php') +
      '?university_id=' + encodeURIComponent(stickyState.uniId) +
      '&page=' + encodeURIComponent(stickyState.page) + '&limit=20';

    fetch(url, { credentials: 'same-origin' })
      .then(function (r) { return r.json(); })
      .then(function (res) {
        if (!res || !res.ok) return;
        var items = res.items || [];
        items.forEach(function (it) {
          stickyGrid.appendChild(renderStickyCard(it));
        });
        stickyEmpty.hidden = stickyGrid.children.length > 0;
        stickyMoreWrap.hidden = !res.has_more;
      })
      .catch(function () {
        if (APP.toast) APP.toast('โหลดบอร์ดโน้ตไม่สำเร็จ', 'error');
      })
      .finally(function () {
        stickyState.loading = false;
      });
  }

  if (stickyRmutFilter) {
    stickyRmutFilter.addEventListener('change', function () {
      stickyState.uniId = parseInt(stickyRmutFilter.value, 10) || 0;
      loadStickyNotes(true);
    });
  }

  var btnStickyMore = document.getElementById('btnStickyMore');
  if (btnStickyMore) {
    btnStickyMore.addEventListener('click', function () {
      stickyState.page += 1;
      loadStickyNotes(false);
    });
  }

  var btnOpenStickyCompose = document.getElementById('btnOpenStickyCompose');
  if (btnOpenStickyCompose && isActiveUser) {
    btnOpenStickyCompose.addEventListener('click', function () {
      var selectedTheme = 'gold';
      var form = document.createElement('form');
      form.innerHTML =
        '<div class="app-field">' +
          '<label class="app-label">เลือกสีกระดาษโน้ต</label>' +
          '<div class="theme-swatches" id="stickyThemePicker">' +
            THEMES.map(function (t, i) {
              return '<button type="button" class="theme-swatch' + (i === 0 ? ' is-selected' : '') + '" ' +
                     'data-theme="' + t.id + '" style="background:' + t.hex + ';" title="' + esc(t.label) + '">' +
                     (i === 0 ? '✓' : '') + '</button>';
            }).join('') +
          '</div>' +
        '</div>' +
        '<div class="app-field">' +
          '<label class="app-label" for="stickyMsgInput">ข้อความฝากถึงเพื่อนๆ (สูงสุด ๒๘๐ ตัวอักษร)</label>' +
          '<textarea id="stickyMsgInput" class="app-textarea" maxlength="280" required placeholder="เขียนความประทับใจ ทักทาย หรือฝาก IG/LINE..."></textarea>' +
          '<div style="text-align:right;font-size:.76rem;color:var(--muted);"><span id="stickyCharCount">0</span>/280</div>' +
        '</div>' +
        '<button type="submit" class="app-btn app-btn-primary app-btn-block" id="stickySubmitBtn">แปะโน้ตขึ้นบอร์ด</button>';

      APP.openModal({ title: 'เขียนโน้ตแปะบอร์ด', node: form });

      var swatches = form.querySelectorAll('.theme-swatch');
      swatches.forEach(function (sw) {
        sw.addEventListener('click', function () {
          selectedTheme = sw.getAttribute('data-theme');
          swatches.forEach(function (s) {
            var active = s === sw;
            s.classList.toggle('is-selected', active);
            s.textContent = active ? '✓' : '';
          });
        });
      });

      var msgInput = form.querySelector('#stickyMsgInput');
      var charCount = form.querySelector('#stickyCharCount');
      msgInput.addEventListener('input', function () {
        charCount.textContent = String(msgInput.value.length);
      });

      form.addEventListener('submit', function (e) {
        e.preventDefault();
        var submitBtn = form.querySelector('#stickySubmitBtn');
        submitBtn.disabled = true;
        APP.apiPost('api/sticky_notes.php', {
          message: msgInput.value,
          color_theme: selectedTheme
        }).then(function (res) {
          if (res && res.ok && res.item) {
            APP.closeModal();
            APP.toast('แปะโน้ตของคุณขึ้นบอร์ดแล้ว!', 'success');
            if (stickyState.uniId === 0 || stickyState.uniId === res.item.university_id) {
              stickyGrid.prepend(renderStickyCard(res.item));
              stickyEmpty.hidden = true;
            } else {
              loadStickyNotes(true);
            }
          } else {
            APP.toast((res && res.error) || 'ไม่สามารถส่งโน้ตได้', 'error');
            submitBtn.disabled = false;
          }
        }).catch(function () {
          APP.toast('เชื่อมต่อเซิร์ฟเวอร์ไม่สำเร็จ', 'error');
          submitBtn.disabled = false;
        });
      });
    });
  }

  // ========== Lost & Found ==========
  var lfLoadedOnce = false;
  var lfState = { page: 1, type: 'ALL', status: 'OPEN', loading: false };
  var lfList = document.getElementById('lfList');
  var lfEmpty = document.getElementById('lfEmpty');
  var lfMoreWrap = document.getElementById('lfMoreWrap');

  function renderLfCard(item) {
    var card = document.createElement('article');
    card.className = 'lf-card';

    if (item.photo_url) {
      var thumbBtn = document.createElement('button');
      thumbBtn.type = 'button';
      thumbBtn.className = 'lf-thumb-btn';
      thumbBtn.setAttribute('aria-label', 'ดูรูปขนาดใหญ่');
      var img = document.createElement('img');
      img.className = 'lf-thumb';
      img.src = item.photo_url;
      img.alt = item.title || '';
      thumbBtn.appendChild(img);
      thumbBtn.addEventListener('click', function () {
        APP.openModal({
          title: item.title || 'รูปภาพสิ่งของ',
          html: '<img src="' + esc(item.photo_url) + '" alt="" style="width:100%;border-radius:14px;">'
        });
      });
      card.appendChild(thumbBtn);
    }

    var body = document.createElement('div');
    body.className = 'lf-body';

    var badges = document.createElement('div');
    badges.style.display = 'flex';
    badges.style.gap = '6px';
    badges.style.flexWrap = 'wrap';

    var typeBadge = document.createElement('span');
    typeBadge.className = 'lf-badge ' + (item.item_type === 'FOUND' ? 'is-found' : 'is-lost');
    typeBadge.textContent = item.item_type === 'FOUND' ? 'เก็บของได้' : 'ตามหาของหาย';
    badges.appendChild(typeBadge);

    if (item.status === 'RESOLVED') {
      var resBadge = document.createElement('span');
      resBadge.className = 'lf-badge is-resolved';
      resBadge.textContent = 'ส่งคืนแล้ว';
      badges.appendChild(resBadge);
    }
    body.appendChild(badges);

    var title = document.createElement('h3');
    title.className = 'lf-title';
    title.textContent = item.title || '';
    body.appendChild(title);

    var desc = document.createElement('p');
    desc.className = 'lf-desc';
    desc.textContent = item.description || '';
    body.appendChild(desc);

    var metaRow = document.createElement('div');
    metaRow.className = 'lf-meta-row';
    var metaParts = [];
    if (item.location) metaParts.push('สถานที่: ' + item.location);
    if (item.contact_info) metaParts.push('ติดต่อ: ' + item.contact_info);
    metaParts.push('โดย: ' + (item.reporter_name || 'ผู้ร่วมงาน'));
    metaParts.push(formatShortTime(item.created_at));
    metaRow.textContent = metaParts.join(' · ');
    body.appendChild(metaRow);

    if (item.can_resolve && item.status === 'OPEN') {
      var actions = document.createElement('div');
      actions.className = 'lf-actions';
      var resolveBtn = document.createElement('button');
      resolveBtn.type = 'button';
      resolveBtn.className = 'app-btn app-btn-tonal app-btn-sm';
      resolveBtn.textContent = 'ทำเครื่องหมายว่าส่งคืนแล้ว';
      resolveBtn.addEventListener('click', function () {
        resolveBtn.disabled = true;
        APP.apiPost('api/lost_found.php', {
          action: 'resolve',
          id: item.id
        }).then(function (res) {
          if (res && res.ok) {
            APP.toast('อัปเดตสถานะเป็นส่งคืนแล้ว', 'success');
            loadLostFound(true);
          } else {
            APP.toast((res && res.error) || 'อัปเดตไม่สำเร็จ', 'error');
            resolveBtn.disabled = false;
          }
        }).catch(function () {
          APP.toast('เชื่อมต่อเซิร์ฟเวอร์ไม่สำเร็จ', 'error');
          resolveBtn.disabled = false;
        });
      });
      actions.appendChild(resolveBtn);
      body.appendChild(actions);
    }

    card.appendChild(body);
    return card;
  }

  function loadLostFound(reset) {
    if (lfState.loading) return;
    lfState.loading = true;
    lfLoadedOnce = true;
    if (reset) {
      lfState.page = 1;
      lfList.innerHTML = '';
    }
    var url = resolveUrl('api/lost_found.php') +
      '?type=' + encodeURIComponent(lfState.type) +
      '&status=' + encodeURIComponent(lfState.status) +
      '&page=' + encodeURIComponent(lfState.page) + '&limit=20';

    fetch(url, { credentials: 'same-origin' })
      .then(function (r) { return r.json(); })
      .then(function (res) {
        if (!res || !res.ok) return;
        (res.items || []).forEach(function (it) {
          lfList.appendChild(renderLfCard(it));
        });
        lfEmpty.hidden = lfList.children.length > 0;
        lfMoreWrap.hidden = !res.has_more;
      })
      .catch(function () {
        if (APP.toast) APP.toast('โหลดรายการของหายไม่สำเร็จ', 'error');
      })
      .finally(function () {
        lfState.loading = false;
      });
  }

  document.querySelectorAll('#lfTypePills [data-lf-type]').forEach(function (pill) {
    pill.addEventListener('click', function () {
      lfState.type = pill.getAttribute('data-lf-type');
      document.querySelectorAll('#lfTypePills .filter-pill').forEach(function (p) {
        p.classList.toggle('is-active', p === pill);
      });
      loadLostFound(true);
    });
  });

  document.querySelectorAll('#lfStatusPills [data-lf-status]').forEach(function (pill) {
    pill.addEventListener('click', function () {
      lfState.status = pill.getAttribute('data-lf-status');
      document.querySelectorAll('#lfStatusPills .filter-pill').forEach(function (p) {
        p.classList.toggle('is-active', p === pill);
      });
      loadLostFound(true);
    });
  });

  var btnLfMore = document.getElementById('btnLfMore');
  if (btnLfMore) {
    btnLfMore.addEventListener('click', function () {
      lfState.page += 1;
      loadLostFound(false);
    });
  }

  var btnOpenLfCompose = document.getElementById('btnOpenLfCompose');
  if (btnOpenLfCompose && isActiveUser) {
    btnOpenLfCompose.addEventListener('click', function () {
      var form = document.createElement('form');
      form.innerHTML =
        '<div class="app-field">' +
          '<label class="app-label">ประเภทการแจ้ง</label>' +
          '<div class="app-tabs" style="margin-bottom:0;">' +
            '<button type="button" class="app-tab-btn is-active" data-pick-type="LOST">ของหาย</button>' +
            '<button type="button" class="app-tab-btn" data-pick-type="FOUND">เก็บของได้</button>' +
          '</div>' +
          '<input type="hidden" name="item_type" id="lfTypeInput" value="LOST">' +
        '</div>' +
        '<div class="app-field">' +
          '<label class="app-label" for="lfTitleInput">สิ่งของที่หาย / เก็บได้</label>' +
          '<input type="text" id="lfTitleInput" class="app-input" maxlength="180" required placeholder="เช่น กระเป๋าสตางค์สีดำ, พวงกุญแจ, AD Card">' +
        '</div>' +
        '<div class="app-field">' +
          '<label class="app-label" for="lfDescInput">รายละเอียด</label>' +
          '<textarea id="lfDescInput" class="app-textarea" maxlength="500" required placeholder="ลักษณะเด่น สี ยี่ห้อ หรือรายละเอียดเพิ่มเติม"></textarea>' +
        '</div>' +
        '<div class="app-field">' +
          '<label class="app-label" for="lfLocationInput">สถานที่พบ / คาดว่าทำหาย</label>' +
          '<input type="text" id="lfLocationInput" class="app-input" maxlength="180" placeholder="เช่น หน้าเวทีลานคนเมือง, อาคารโชติเวช ชั้น ๔">' +
        '</div>' +
        '<div class="app-field">' +
          '<label class="app-label" for="lfContactInput">ช่องทางติดต่อกลับ</label>' +
          '<input type="text" id="lfContactInput" class="app-input" maxlength="180" placeholder="เบอร์โทร, LINE ID หรือจุดรับคืน">' +
        '</div>' +
        '<div class="app-field">' +
          '<label class="app-label" for="lfPhotoInput">รูปภาพประกอบ (ถ้ามี ระบบจะย่อขนาดให้อัตโนมัติ)</label>' +
          '<input type="file" id="lfPhotoInput" class="app-input" accept="image/*" style="padding-top:10px;">' +
        '</div>' +
        '<button type="submit" class="app-btn app-btn-primary app-btn-block" id="lfSubmitBtn">ส่งประกาศขึ้นบอร์ด</button>';

      APP.openModal({ title: 'แจ้งของหาย / เก็บได้', node: form });

      var typeInput = form.querySelector('#lfTypeInput');
      var typeBtns = form.querySelectorAll('[data-pick-type]');
      typeBtns.forEach(function (tb) {
        tb.addEventListener('click', function () {
          typeInput.value = tb.getAttribute('data-pick-type');
          typeBtns.forEach(function (b) { b.classList.toggle('is-active', b === tb); });
        });
      });

      form.addEventListener('submit', function (e) {
        e.preventDefault();
        var submitBtn = form.querySelector('#lfSubmitBtn');
        submitBtn.disabled = true;
        submitBtn.textContent = 'กำลังส่งข้อมูล...';

        var fd = new FormData();
        fd.append('action', 'create');
        fd.append('item_type', typeInput.value);
        fd.append('title', form.querySelector('#lfTitleInput').value);
        fd.append('description', form.querySelector('#lfDescInput').value);
        fd.append('location', form.querySelector('#lfLocationInput').value);
        fd.append('contact_info', form.querySelector('#lfContactInput').value);

        var fileInput = form.querySelector('#lfPhotoInput');
        var file = fileInput && fileInput.files && fileInput.files[0];

        var prepare = file
          ? APP.compressImageToBlob(file, 1200, 380000).then(function (blob) {
              fd.append('photo', blob, 'lost_found.jpg');
            })
          : Promise.resolve();

        prepare.then(function () {
          return APP.apiPost('api/lost_found.php', fd);
        }).then(function (res) {
          if (res && res.ok) {
            APP.closeModal();
            APP.toast('ลงประกาศเรียบร้อยแล้ว', 'success');
            loadLostFound(true);
          } else {
            APP.toast((res && res.error) || 'ไม่สามารถส่งประกาศได้', 'error');
            submitBtn.disabled = false;
            submitBtn.textContent = 'ส่งประกาศขึ้นบอร์ด';
          }
        }).catch(function (err) {
          APP.toast((err && err.message) || 'เกิดข้อผิดพลาดในการอัปโหลด', 'error');
          submitBtn.disabled = false;
          submitBtn.textContent = 'ส่งประกาศขึ้นบอร์ด';
        });
      });
    });
  }

  // Initial load
  if (<?= json_encode($initialTab) ?> === 'lost-found') {
    loadLostFound(true);
  } else {
    loadStickyNotes(true);
  }
})();
</script>

<?php render_app_footer(); ?>
