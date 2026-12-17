/**
 * RMUT17 Admin Design System — Core Interactions
 */
(() => {
  'use strict';

  const THEME_KEY = 'rmut17_admin_theme';
  const html = document.documentElement;

  /* ------------------------------------------------------------------
     1. Theme Switcher (Light <-> Dark with 450ms pg-theme-morph)
     ------------------------------------------------------------------ */
  let morphTimer = null;

  function applyTheme(nextTheme, animate = true) {
    if (animate) {
      html.classList.add('pg-theme-morph');
      clearTimeout(morphTimer);
      morphTimer = setTimeout(() => {
        html.classList.remove('pg-theme-morph');
      }, 450);
    }

    const isDark = nextTheme === 'dark';
    html.classList.toggle('dark', isDark);

    try {
      localStorage.setItem(THEME_KEY, isDark ? 'dark' : 'light');
    } catch (_) {
      // Ignore storage errors in private browsing
    }

    document.querySelectorAll('[data-theme-toggle]').forEach((btn) => {
      btn.setAttribute('aria-pressed', isDark ? 'true' : 'false');
    });
  }

  function toggleTheme() {
    const isDark = html.classList.contains('dark');
    applyTheme(isDark ? 'light' : 'dark', true);
  }

  document.addEventListener('click', (e) => {
    const btn = e.target.closest('[data-theme-toggle]');
    if (!btn) return;
    e.preventDefault();
    toggleTheme();
  });

  /* ------------------------------------------------------------------
     2. Profile Dropdown Menu
     ------------------------------------------------------------------ */
  const profileBtn = document.getElementById('admProfileBtn');
  const profileMenu = document.getElementById('admProfileMenu');

  function closeProfileMenu() {
    if (!profileMenu || !profileBtn) return;
    profileMenu.classList.remove('is-open');
    profileBtn.setAttribute('aria-expanded', 'false');
  }

  if (profileBtn && profileMenu) {
    profileBtn.addEventListener('click', (e) => {
      e.stopPropagation();
      const open = profileMenu.classList.toggle('is-open');
      profileBtn.setAttribute('aria-expanded', open ? 'true' : 'false');
    });

    document.addEventListener('click', (e) => {
      if (!profileMenu.contains(e.target) && !profileBtn.contains(e.target)) {
        closeProfileMenu();
      }
    });
  }

  /* ------------------------------------------------------------------
     3. Toast Notifications
     ------------------------------------------------------------------ */
  const toastContainer = document.getElementById('admToasts');

  window.admToast = function admToast(msg, type = 'ok') {
    if (!msg || !toastContainer) return;

    const item = document.createElement('div');
    item.className = `adm-toast g-chrome ${type === 'err' ? 'adm-toast--err' : 'adm-toast--ok'}`;
    item.setAttribute('role', 'status');

    const dot = document.createElement('span');
    dot.className = 'adm-toast__dot';

    const text = document.createElement('span');
    text.textContent = String(msg);

    const closeBtn = document.createElement('button');
    closeBtn.type = 'button';
    closeBtn.className = 'adm-toast__close';
    closeBtn.setAttribute('aria-label', 'ปิดการแจ้งเตือน');
    closeBtn.textContent = '×';

    const dismiss = () => {
      if (item.classList.contains('is-hiding')) return;
      item.classList.add('is-hiding');
      setTimeout(() => item.remove(), 220);
    };

    closeBtn.addEventListener('click', dismiss);
    item.append(dot, text, closeBtn);
    toastContainer.appendChild(item);

    setTimeout(dismiss, 4500);
  };

  const flashEl = document.getElementById('admFlashToast');
  if (flashEl && flashEl.dataset.toast) {
    window.admToast(flashEl.dataset.toast, flashEl.dataset.type || 'ok');
  }

  /* ------------------------------------------------------------------
     4. Custom Confirm Modal (intercepts form[data-confirm])
     ------------------------------------------------------------------ */
  const confirmModal = document.getElementById('admConfirmModal');
  const confirmMsgEl = document.getElementById('admConfirmMsg');
  const confirmOkBtn = document.getElementById('admConfirmOk');
  const confirmCancelBtn = document.getElementById('admConfirmCancel');

  let pendingForm = null;
  let pendingSubmitter = null;

  function closeConfirmModal() {
    if (!confirmModal) return;
    confirmModal.classList.remove('is-open');
    confirmModal.setAttribute('aria-hidden', 'true');
    pendingForm = null;
    pendingSubmitter = null;
  }

  if (confirmModal && confirmMsgEl && confirmOkBtn && confirmCancelBtn) {
    document.addEventListener('submit', (e) => {
      const form = e.target;
      if (!(form instanceof HTMLFormElement)) return;
      const msg = form.getAttribute('data-confirm');
      if (!msg || form.dataset.confirmed === '1') return;

      e.preventDefault();
      pendingForm = form;
      pendingSubmitter = e.submitter || null;
      confirmMsgEl.textContent = msg;
      confirmModal.classList.add('is-open');
      confirmModal.setAttribute('aria-hidden', 'false');
      confirmOkBtn.focus();
    });

    confirmOkBtn.addEventListener('click', () => {
      if (!pendingForm) return;
      const form = pendingForm;
      const submitter = pendingSubmitter;
      form.dataset.confirmed = '1';
      closeConfirmModal();

      if (submitter && submitter.name) {
        const hidden = document.createElement('input');
        hidden.type = 'hidden';
        hidden.name = submitter.name;
        hidden.value = submitter.value || '1';
        form.appendChild(hidden);
      }
      form.submit();
    });

    confirmCancelBtn.addEventListener('click', closeConfirmModal);
    confirmModal.addEventListener('click', (e) => {
      if (e.target === confirmModal) closeConfirmModal();
    });
  }

  /* ------------------------------------------------------------------
     5. Command Palette (Ctrl+K / Cmd+K)
     ------------------------------------------------------------------ */
  const palette = document.getElementById('admPalette');
  const paletteInput = document.getElementById('admPaletteInput');
  const paletteList = document.getElementById('admPaletteList');
  const baseRaw = document.body?.dataset?.admBase || '';
  const base = baseRaw.replace(/\/+$/, '');

  const admUrl = (path) => `${base}/${path.replace(/^\/+/, '')}`;

  const paletteCommands = [
    { label: 'ภาพรวมระบบ (Dashboard)', group: 'ภาพรวม', keywords: 'dashboard overview index', href: admUrl('admin/index.php') },
    { label: 'ข่าวประกาศ', group: 'เนื้อหาเว็บ', keywords: 'news announcement', href: admUrl('admin/news.php') },
    { label: 'ภาพ Carousel', group: 'เนื้อหาเว็บ', keywords: 'gallery carousel photo', href: admUrl('admin/gallery.php') },
    { label: 'เอกสารดาวน์โหลด', group: 'เนื้อหาเว็บ', keywords: 'downloads pdf files', href: admUrl('admin/downloads.php') },
    { label: 'คำถวายพระพร', group: 'เนื้อหาเว็บ', keywords: 'blessings royal', href: admUrl('admin/blessings.php') },
    { label: 'กำหนดการงาน', group: 'งานและประกวด', keywords: 'schedule timeline event', href: admUrl('admin/schedule.php') },
    { label: 'ผลการประกวด', group: 'งานและประกวด', keywords: 'results contest award', href: admUrl('admin/results.php') },
    { label: 'ลงทะเบียน & บัตร — ลงทะเบียนประกวด', group: 'ลงทะเบียน & บัตร', keywords: 'registration register idcard checkin', href: admUrl('admin/registration.php?tab=register') },
    { label: 'พิมพ์ ID Card / AD Card', group: 'ลงทะเบียน & บัตร', keywords: 'idcard badge print', href: admUrl('admin/registration.php?tab=idcard') },
    { label: 'เช็กอินหน้างาน', group: 'ลงทะเบียน & บัตร', keywords: 'checkin qr scan', href: admUrl('admin/registration.php?tab=checkin') },
    { label: 'ตั้งค่าทั่วไป', group: 'ตั้งค่า', keywords: 'settings config live', href: admUrl('admin/settings.php') },
    { label: 'ผู้ดูแลระบบ & ประวัติการใช้งาน', group: 'ตั้งค่า', keywords: 'admins users logs', href: admUrl('admin/admins.php') },
    { label: 'สลับธีม Light / Dark Mode', group: 'คำสั่งด่วน', keywords: 'theme dark light mode', action: () => toggleTheme() },
    { label: 'เปิดหน้าเว็บไซต์หลัก', group: 'คำสั่งด่วน', keywords: 'public website home', href: admUrl('index.php'), external: true },
  ];

  let selectedIndex = 0;
  let filteredCommands = [...paletteCommands];

  function renderPaletteItems() {
    if (!paletteList) return;
    paletteList.innerHTML = '';

    if (filteredCommands.length === 0) {
      const empty = document.createElement('div');
      empty.style.padding = '16px';
      empty.style.textAlign = 'center';
      empty.style.color = 'var(--muted)';
      empty.style.fontSize = '0.86rem';
      empty.textContent = 'ไม่พบคำสั่งที่ตรงกัน';
      paletteList.appendChild(empty);
      return;
    }

    filteredCommands.forEach((cmd, idx) => {
      const btn = document.createElement('button');
      btn.type = 'button';
      btn.className = `adm-palette__item${idx === selectedIndex ? ' is-selected' : ''}`;

      const left = document.createElement('span');
      left.textContent = cmd.label;

      const right = document.createElement('span');
      right.className = 'adm-palette__group';
      right.textContent = cmd.group;

      btn.append(left, right);
      btn.addEventListener('click', () => runCommand(cmd));
      paletteList.appendChild(btn);
    });
  }

  function runCommand(cmd) {
    closePalette();
    if (cmd.action) {
      cmd.action();
    } else if (cmd.href) {
      if (cmd.external) {
        window.open(cmd.href, '_blank', 'noopener');
      } else {
        window.location.href = cmd.href;
      }
    }
  }

  function openPalette() {
    if (!palette || !paletteInput) return;
    closeProfileMenu();
    palette.classList.add('is-open');
    palette.setAttribute('aria-hidden', 'false');
    paletteInput.value = '';
    filteredCommands = [...paletteCommands];
    selectedIndex = 0;
    renderPaletteItems();
    setTimeout(() => paletteInput.focus(), 20);
  }

  function closePalette() {
    if (!palette) return;
    palette.classList.remove('is-open');
    palette.setAttribute('aria-hidden', 'true');
  }

  if (palette && paletteInput) {
    document.querySelectorAll('[data-open-palette]').forEach((btn) => {
      btn.addEventListener('click', openPalette);
    });

    palette.addEventListener('click', (e) => {
      if (e.target === palette) closePalette();
    });

    paletteInput.addEventListener('input', () => {
      const q = paletteInput.value.trim().toLowerCase();
      filteredCommands = q
        ? paletteCommands.filter(
            (c) =>
              c.label.toLowerCase().includes(q) ||
              c.group.toLowerCase().includes(q) ||
              c.keywords.toLowerCase().includes(q)
          )
        : [...paletteCommands];
      selectedIndex = 0;
      renderPaletteItems();
    });

    paletteInput.addEventListener('keydown', (e) => {
      if (e.key === 'ArrowDown') {
        e.preventDefault();
        if (filteredCommands.length > 0) {
          selectedIndex = (selectedIndex + 1) % filteredCommands.length;
          renderPaletteItems();
        }
      } else if (e.key === 'ArrowUp') {
        e.preventDefault();
        if (filteredCommands.length > 0) {
          selectedIndex = (selectedIndex - 1 + filteredCommands.length) % filteredCommands.length;
          renderPaletteItems();
        }
      } else if (e.key === 'Enter') {
        e.preventDefault();
        if (filteredCommands[selectedIndex]) {
          runCommand(filteredCommands[selectedIndex]);
        }
      }
    });
  }

  document.addEventListener('keydown', (e) => {
    if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'k') {
      if (!palette) return;
      e.preventDefault();
      if (palette.classList.contains('is-open')) {
        closePalette();
      } else {
        openPalette();
      }
    } else if (e.key === 'Escape') {
      closePalette();
      closeConfirmModal();
      closeProfileMenu();
    }
  });

  /* ------------------------------------------------------------------
     6. Live Table / Row Search Filter (.adm-searchbox input[data-filter-table])
     ------------------------------------------------------------------ */
  document.querySelectorAll('.adm-searchbox').forEach((box) => {
    const input = box.querySelector('input[type="search"], input[type="text"], input');
    if (!input) return;

    const targetSelector = input.getAttribute('data-filter-table') || box.getAttribute('data-filter-table');
    const clearBtn = box.querySelector('.adm-searchbox__clear');

    const applyFilter = () => {
      const q = input.value.trim().toLowerCase();
      box.classList.toggle('has-value', q.length > 0);

      if (!targetSelector) return;
      const target = document.querySelector(targetSelector);
      if (!target) return;

      const rows = target.matches('table')
        ? target.querySelectorAll('tbody tr')
        : target.querySelectorAll('tbody tr, .list-row, [data-filter-item]');

      rows.forEach((row) => {
        if (row.hasAttribute('data-empty-row')) return;
        const text = (row.textContent || '').toLowerCase();
        row.style.display = text.includes(q) ? '' : 'none';
      });
    };

    input.addEventListener('input', applyFilter);

    if (clearBtn) {
      clearBtn.addEventListener('click', () => {
        input.value = '';
        applyFilter();
        input.focus();
      });
    }
  });

  /* ------------------------------------------------------------------
     7. Top Progress Bar on Navigation
     ------------------------------------------------------------------ */
  const progressEl = document.getElementById('admProgress');
  if (progressEl) {
    document.addEventListener('click', (e) => {
      const link = e.target.closest('a[href]');
      if (!link) return;
      const href = link.getAttribute('href') || '';
      if (
        link.target === '_blank' ||
        href.startsWith('#') ||
        href.startsWith('javascript:') ||
        e.ctrlKey ||
        e.metaKey ||
        e.shiftKey
      ) {
        return;
      }
      progressEl.classList.add('is-active');
    });
  }
})();
