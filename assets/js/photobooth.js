/**
 * 9RMUT Cultural Festival 17 — Client-Side Unlockable Photobooth Studio
 * Pure HTML5 Canvas 2D engine (zero external CDN dependencies).
 * Supports SINGLE (1080x1350, 4:5) & 4CUT (1080x1920, 9:16 IG Story),
 * live camera (front/back, mirror, 3-2-1 countdown, per-slot retake),
 * gallery upload (EXIF-aware center-crop cover fit), 4 filter presets,
 * PNG overlay + Procedural Heritage Canvas Renderer, draggable stickers,
 * high-res Blob export, one-tap download, and Web Share API.
 */
(function (global) {
  'use strict';

  const CANVAS_PRESETS = {
    SINGLE: {
      width: 1080,
      height: 1350,
      slots: [
        { x: 76, y: 168, w: 928, h: 964, radius: 20 }
      ]
    },
    '4CUT': {
      width: 1080,
      height: 1920,
      slots: [
        { x: 88, y: 192, w: 904, h: 356, radius: 16 },
        { x: 88, y: 570, w: 904, h: 356, radius: 16 },
        { x: 88, y: 948, w: 904, h: 356, radius: 16 },
        { x: 88, y: 1326, w: 904, h: 356, radius: 16 }
      ]
    }
  };

  const FILTERS = {
    original: {
      id: 'original',
      label: 'ปกติ',
      css: 'none'
    },
    'warm-film': {
      id: 'warm-film',
      label: 'ฟิล์มอบอุ่น',
      css: 'sepia(0.18) saturate(1.18) contrast(1.06) brightness(1.03)'
    },
    'siam-classic': {
      id: 'siam-classic',
      label: 'สยามคลาสสิก',
      css: 'sepia(0.34) contrast(1.12) brightness(0.96) saturate(0.84)'
    },
    vivid: {
      id: 'vivid',
      label: 'สีสันสดใส',
      css: 'saturate(1.38) contrast(1.10) brightness(1.04)'
    }
  };

  const STICKER_CATALOG = [
    { id: 'emblem-17', label: '๙ มทร. ๑๗', defaultScale: 1.0 },
    { id: 'host-rmutp', label: 'เจ้าภาพ มทร.พระนคร', defaultScale: 1.0 },
    { id: 'thai-lotus', label: 'ดอกบัวทอง', defaultScale: 1.0 },
    { id: 'royal-crown', label: 'ชฎาทอง', defaultScale: 1.0 },
    { id: 'heart-rmut', label: 'รัก ๙ ราชมงคล', defaultScale: 1.0 },
    { id: 'date-stamp', label: '๓๑ มี.ค.–๕ เม.ย. ๗๐', defaultScale: 1.0 },
    { id: 'hashtag', label: '#9RMUT17', defaultScale: 1.0 },
    { id: 'prajamyam', label: 'ประจำยามทอง', defaultScale: 1.0 }
  ];

  const THAI_DIGITS = '๐๑๒๓๔๕๖๗๘๙';
  const FONT_SERIF = '"Noto Serif Thai", "TH Sarabun New", Georgia, serif';
  const FONT_SANS = '"IBM Plex Sans Thai", "Noto Sans Thai", system-ui, -apple-system, sans-serif';

  function toThaiDigits(input) {
    return String(input).replace(/\d/g, (d) => THAI_DIGITS[Number(d)]);
  }

  function hexToRgb(hex) {
    if (!hex || typeof hex !== 'string') return { r: 58, g: 31, b: 87 };
    let clean = hex.trim().replace('#', '');
    if (clean.length === 3) {
      clean = clean.split('').map((c) => c + c).join('');
    }
    if (!/^[0-9a-fA-F]{6}$/.test(clean)) return { r: 58, g: 31, b: 87 };
    const num = parseInt(clean, 16);
    return {
      r: (num >> 16) & 255,
      g: (num >> 8) & 255,
      b: num & 255
    };
  }

  function rgba(hex, alpha) {
    const { r, g, b } = hexToRgb(hex);
    return `rgba(${r}, ${g}, ${b}, ${alpha})`;
  }

  function isDarkColor(hex) {
    const { r, g, b } = hexToRgb(hex);
    const luminance = (0.299 * r + 0.587 * g + 0.114 * b) / 255;
    return luminance < 0.48;
  }

  function roundedRectPath(ctx, x, y, w, h, r) {
    const radius = Math.min(r || 0, w / 2, h / 2);
    ctx.beginPath();
    ctx.moveTo(x + radius, y);
    ctx.lineTo(x + w - radius, y);
    ctx.quadraticCurveTo(x + w, y, x + w, y + radius);
    ctx.lineTo(x + w, y + h - radius);
    ctx.quadraticCurveTo(x + w, y + h, x + w - radius, y + h);
    ctx.lineTo(x + radius, y + h);
    ctx.quadraticCurveTo(x, y + h, x, y + h - radius);
    ctx.lineTo(x, y + radius);
    ctx.quadraticCurveTo(x, y, x + radius, y);
    ctx.closePath();
  }

  function parseTemplateConfig(raw) {
    if (!raw) return {};
    if (typeof raw === 'object') return raw;
    if (typeof raw === 'string') {
      try {
        return JSON.parse(raw) || {};
      } catch (_) {
        return {};
      }
    }
    return {};
  }

  function supportsCanvasFilter() {
    try {
      const c = document.createElement('canvas');
      const cx = c.getContext('2d');
      return Boolean(cx && 'filter' in cx);
    } catch (_) {
      return false;
    }
  }

  const HAS_CTX_FILTER = supportsCanvasFilter();

  /**
   * Pixel-level fallback filter when ctx.filter is unavailable (e.g. older Safari).
   */
  function applyPixelFilterFallback(ctx, x, y, w, h, filterId) {
    if (!filterId || filterId === 'original') return;
    try {
      const imgData = ctx.getImageData(x, y, w, h);
      const d = imgData.data;
      for (let i = 0; i < d.length; i += 4) {
        let r = d[i];
        let g = d[i + 1];
        let b = d[i + 2];

        if (filterId === 'warm-film') {
          r = Math.min(255, r * 1.07 + 10);
          g = Math.min(255, g * 1.02 + 4);
          b = Math.max(0, b * 0.90);
        } else if (filterId === 'siam-classic') {
          const sr = r * 0.393 + g * 0.769 + b * 0.189;
          const sg = r * 0.349 + g * 0.686 + b * 0.168;
          const sb = r * 0.272 + g * 0.534 + b * 0.131;
          r = r * 0.66 + sr * 0.34;
          g = g * 0.66 + sg * 0.34;
          b = b * 0.66 + sb * 0.34;
          r = (r - 128) * 1.1 + 125;
          g = (g - 128) * 1.1 + 125;
          b = (b - 128) * 1.1 + 125;
        } else if (filterId === 'vivid') {
          const avg = (r + g + b) / 3;
          r = avg + (r - avg) * 1.35 + 4;
          g = avg + (g - avg) * 1.35 + 4;
          b = avg + (b - avg) * 1.35 + 4;
        }

        d[i] = Math.max(0, Math.min(255, r));
        d[i + 1] = Math.max(0, Math.min(255, g));
        d[i + 2] = Math.max(0, Math.min(255, b));
      }
      ctx.putImageData(imgData, x, y);
    } catch (_) {
      // Ignore tainted canvas errors if any
    }
  }

  class RMUTPhotobooth {
    /**
     * @param {Object} options
     * @param {HTMLCanvasElement|string} options.canvas - Preview/export canvas element or selector
     * @param {HTMLVideoElement|string} [options.video] - Live camera video element or selector
     * @param {HTMLInputElement|string} [options.fileInput] - File input for gallery upload
     * @param {HTMLElement|string} [options.countdownEl] - Element to show 3-2-1 countdown
     * @param {HTMLElement|string} [options.lockBannerEl] - Element to display frame lock reason
     * @param {string} [options.mode='4CUT'] - 'SINGLE' or '4CUT'
     * @param {string} [options.filter='original'] - 'original'|'warm-film'|'siam-classic'|'vivid'
     * @param {Object} [options.frame=null] - Initial frame object
     * @param {number} [options.countdownSeconds=3] - Countdown duration in seconds
     * @param {Function} [options.onRender] - Called after canvas renders
     * @param {Function} [options.onSlotChange] - Called when slots update (slots, activeSlot)
     * @param {Function} [options.onFrameChange] - Called when frame changes (frame, isLocked)
     * @param {Function} [options.onModeChange] - Called when mode changes (mode)
     * @param {Function} [options.onFilterChange] - Called when filter changes (filterId)
     * @param {Function} [options.onCountdownTick] - Called each second during countdown (sec)
     * @param {Function} [options.onCameraStateChange] - Called when camera starts/stops/flips
     * @param {Function} [options.onLockedAttempt] - Called when user tries to export/share a locked frame
     * @param {Function} [options.onStickerChange] - Called when stickers change (stickers, selectedId)
     * @param {Function} [options.onError] - Called on camera/file/export errors (err)
     */
    constructor(options = {}) {
      this.options = options;
      this.canvas = this._resolveEl(options.canvas);
      if (!this.canvas || typeof this.canvas.getContext !== 'function') {
        throw new Error('RMUTPhotobooth: valid <canvas> element is required.');
      }
      this.ctx = this.canvas.getContext('2d');

      this.video = this._resolveEl(options.video);
      this.fileInput = this._resolveEl(options.fileInput);
      this.countdownEl = this._resolveEl(options.countdownEl);
      this.lockBannerEl = this._resolveEl(options.lockBannerEl);

      this.mode = options.mode === 'SINGLE' ? 'SINGLE' : '4CUT';
      this.filter = FILTERS[options.filter] ? options.filter : 'original';
      this.frame = options.frame || null;
      this.countdownSeconds = Number.isFinite(options.countdownSeconds) ? options.countdownSeconds : 3;

      this.slots = [null, null, null, null];
      this.activeSlot = 0;

      // Camera state
      this.stream = null;
      this.facingMode = options.facingMode === 'environment' ? 'environment' : 'user';
      this.isCountingDown = false;
      this._countdownTimer = null;

      // Overlay image cache
      this._overlayCache = new Map();

      // Stickers state
      this.stickers = [];
      this.selectedStickerId = null;
      this._dragState = null;

      this._bindDOMEvents();
      this._syncCanvasDimensions();
      this._updateLockBanner();
      this.render();
    }

    _resolveEl(elOrSelector) {
      if (!elOrSelector) return null;
      if (typeof elOrSelector === 'string') {
        return document.querySelector(elOrSelector);
      }
      return elOrSelector;
    }

    _emit(cbName, ...args) {
      const fn = this.options[cbName];
      if (typeof fn === 'function') {
        try {
          fn(...args);
        } catch (err) {
          console.error(`RMUTPhotobooth callback ${cbName} error:`, err);
        }
      }
    }

    _bindDOMEvents() {
      if (this.fileInput) {
        this._onFileChange = (e) => {
          const files = e.target && e.target.files;
          if (!files || !files.length) return;
          this.loadFileToSlot(files[0], this.activeSlot);
          this.fileInput.value = '';
        };
        this.fileInput.addEventListener('change', this._onFileChange);
      }

      // Pointer events for draggable stickers on canvas
      this._onPointerDown = (e) => this._handlePointerDown(e);
      this._onPointerMove = (e) => this._handlePointerMove(e);
      this._onPointerUp = () => this._handlePointerUp();

      this.canvas.addEventListener('pointerdown', this._onPointerDown);
      window.addEventListener('pointermove', this._onPointerMove);
      window.addEventListener('pointerup', this._onPointerUp);
      window.addEventListener('pointercancel', this._onPointerUp);
    }

    destroy() {
      this.stopCamera();
      this.cancelCountdown();
      if (this.fileInput && this._onFileChange) {
        this.fileInput.removeEventListener('change', this._onFileChange);
      }
      this.canvas.removeEventListener('pointerdown', this._onPointerDown);
      window.removeEventListener('pointermove', this._onPointerMove);
      window.removeEventListener('pointerup', this._onPointerUp);
      window.removeEventListener('pointercancel', this._onPointerUp);
    }

    /* =========================================================================
       MODE, FILTER & FRAME STATE
       ========================================================================= */

    getPreset() {
      return CANVAS_PRESETS[this.mode] || CANVAS_PRESETS['4CUT'];
    }

    getSlotRects() {
      const preset = this.getPreset();
      const cfg = parseTemplateConfig(this.frame && this.frame.template_config_json);
      const customSlots = (this.frame && this.frame.slots) || cfg.slots;
      if (Array.isArray(customSlots) && customSlots.length >= this.getSlotCount()) {
        return customSlots.slice(0, this.getSlotCount());
      }
      return preset.slots;
    }

    getSlotCount() {
      return this.mode === 'SINGLE' ? 1 : 4;
    }

    _syncCanvasDimensions() {
      const preset = this.getPreset();
      if (this.canvas.width !== preset.width || this.canvas.height !== preset.height) {
        this.canvas.width = preset.width;
        this.canvas.height = preset.height;
      }
    }

    setMode(mode) {
      const normalized = mode === 'SINGLE' ? 'SINGLE' : '4CUT';
      if (this.mode === normalized) return;
      this.mode = normalized;
      if (this.activeSlot >= this.getSlotCount()) {
        this.activeSlot = 0;
      }
      this._syncCanvasDimensions();
      this.render();
      this._emit('onModeChange', this.mode);
      this._emit('onSlotChange', this.getSlotStates(), this.activeSlot);
    }

    setFilter(filterId) {
      if (!FILTERS[filterId]) return;
      this.filter = filterId;
      this.render();
      this._emit('onFilterChange', this.filter);
    }

    static getFilters() {
      return Object.values(FILTERS);
    }

    static getStickersCatalog() {
      return STICKER_CATALOG.slice();
    }

    setFrame(frame) {
      this.frame = frame || null;
      this._updateLockBanner();
      if (this.frame && this.frame.overlay_path) {
        this._preloadOverlay(this.frame.overlay_path);
      }
      this.render();
      this._emit('onFrameChange', this.frame, this.isCurrentFrameLocked());
    }

    isCurrentFrameLocked() {
      if (!this.frame) return false;
      if (this.frame.is_unlocked === false || this.frame.is_unlocked === 0) return true;
      if (this.frame.unlocked === false) return true;
      return false;
    }

    getLockReason() {
      if (!this.isCurrentFrameLocked()) return '';
      return (
        this.frame.lock_reason ||
        this.frame.unlock_hint ||
        this.frame.unlock_condition ||
        'กรอบนี้ยังไม่ปลดล็อก — สะสมตราประทับหรือปลดล็อกเพื่อใช้งาน'
      );
    }

    _updateLockBanner() {
      if (!this.lockBannerEl) return;
      if (this.isCurrentFrameLocked()) {
        this.lockBannerEl.hidden = false;
        this.lockBannerEl.textContent = this.getLockReason();
      } else {
        this.lockBannerEl.hidden = true;
        this.lockBannerEl.textContent = '';
      }
    }

    _preloadOverlay(url) {
      if (!url) return;
      const cached = this._overlayCache.get(url);
      if (cached && cached.status === 'loaded') return;
      if (cached && cached.status === 'loading') return;

      const img = new Image();
      if (/^https?:\/\//i.test(url) && !url.startsWith(window.location.origin)) {
        img.crossOrigin = 'anonymous';
      }
      const entry = { status: 'loading', img };
      this._overlayCache.set(url, entry);

      img.onload = () => {
        entry.status = 'loaded';
        if (this.frame && this.frame.overlay_path === url) {
          this.render();
        }
      };
      img.onerror = () => {
        entry.status = 'error';
        if (this.frame && this.frame.overlay_path === url) {
          this.render();
        }
      };
      img.src = url;
    }

    /* =========================================================================
       SLOT MANAGEMENT & GALLERY UPLOAD
       ========================================================================= */

    selectSlot(index) {
      const count = this.getSlotCount();
      const idx = Math.max(0, Math.min(count - 1, Number(index) || 0));
      this.activeSlot = idx;
      this.render();
      this._emit('onSlotChange', this.getSlotStates(), this.activeSlot);
      return this.activeSlot;
    }

    clearSlot(index = this.activeSlot) {
      const count = this.getSlotCount();
      if (index < 0 || index >= count) return;
      if (this.slots[index] && typeof this.slots[index].close === 'function') {
        try { this.slots[index].close(); } catch (_) {}
      }
      this.slots[index] = null;
      this.activeSlot = index;
      this.render();
      this._emit('onSlotChange', this.getSlotStates(), this.activeSlot);
    }

    clearAllSlots() {
      for (let i = 0; i < this.slots.length; i++) {
        if (this.slots[i] && typeof this.slots[i].close === 'function') {
          try { this.slots[i].close(); } catch (_) {}
        }
        this.slots[i] = null;
      }
      this.activeSlot = 0;
      this.render();
      this._emit('onSlotChange', this.getSlotStates(), this.activeSlot);
    }

    getSlotStates() {
      const count = this.getSlotCount();
      const list = [];
      for (let i = 0; i < count; i++) {
        list.push({
          index: i,
          filled: Boolean(this.slots[i]),
          active: i === this.activeSlot
        });
      }
      return list;
    }

    isReadyToExport() {
      const count = this.getSlotCount();
      for (let i = 0; i < count; i++) {
        if (this.slots[i]) return true;
      }
      return false;
    }

    _advanceToNextEmptySlot(fromIndex) {
      const count = this.getSlotCount();
      for (let offset = 1; offset <= count; offset++) {
        const idx = (fromIndex + offset) % count;
        if (!this.slots[idx]) {
          this.activeSlot = idx;
          return;
        }
      }
      this.activeSlot = (fromIndex + 1) % count;
    }

    async loadFileToSlot(file, slotIndex = this.activeSlot) {
      if (!file) return;
      const idx = Math.max(0, Math.min(this.getSlotCount() - 1, slotIndex));
      try {
        let source = null;
        if (typeof createImageBitmap === 'function') {
          try {
            source = await createImageBitmap(file, { imageOrientation: 'from-image' });
          } catch (_) {
            source = await createImageBitmap(file);
          }
        } else {
          source = await this._readFileAsImage(file);
        }
        this._assignSlotSource(idx, source);
      } catch (err) {
        this._emit('onError', err);
      }
    }

    loadImageToSlot(imgOrUrl, slotIndex = this.activeSlot) {
      const idx = Math.max(0, Math.min(this.getSlotCount() - 1, slotIndex));
      if (typeof imgOrUrl === 'string') {
        return new Promise((resolve, reject) => {
          const img = new Image();
          if (/^https?:\/\//i.test(imgOrUrl) && !imgOrUrl.startsWith(window.location.origin)) {
            img.crossOrigin = 'anonymous';
          }
          img.onload = () => {
            this._assignSlotSource(idx, img);
            resolve(img);
          };
          img.onerror = (err) => {
            this._emit('onError', err);
            reject(err);
          };
          img.src = imgOrUrl;
        });
      }
      this._assignSlotSource(idx, imgOrUrl);
      return Promise.resolve(imgOrUrl);
    }

    _readFileAsImage(file) {
      return new Promise((resolve, reject) => {
        const reader = new FileReader();
        reader.onload = () => {
          const img = new Image();
          img.onload = () => resolve(img);
          img.onerror = reject;
          img.src = reader.result;
        };
        reader.onerror = reject;
        reader.readAsDataURL(file);
      });
    }

    _assignSlotSource(idx, source) {
      if (this.slots[idx] && typeof this.slots[idx].close === 'function') {
        try { this.slots[idx].close(); } catch (_) {}
      }
      this.slots[idx] = source;
      this._advanceToNextEmptySlot(idx);
      this.render();
      this._emit('onSlotChange', this.getSlotStates(), this.activeSlot);
    }

    /* =========================================================================
       LIVE CAMERA & COUNTDOWN CAPTURE
       ========================================================================= */

    async startCamera(facingMode = this.facingMode) {
      if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
        const err = new Error('เบราว์เซอร์นี้ไม่รองรับการใช้งานกล้อง (ต้องใช้ HTTPS หรือ localhost)');
        this._emit('onError', err);
        throw err;
      }

      this.stopCamera();
      this.facingMode = facingMode === 'environment' ? 'environment' : 'user';

      const constraints = {
        audio: false,
        video: {
          facingMode: { ideal: this.facingMode },
          width: { ideal: 1280 },
          height: { ideal: 960 }
        }
      };

      try {
        this.stream = await navigator.mediaDevices.getUserMedia(constraints);
        if (this.video) {
          this.video.srcObject = this.stream;
          this.video.setAttribute('playsinline', '');
          this.video.muted = true;
          this.video.style.transform = this.facingMode === 'user' ? 'scaleX(-1)' : 'none';
          await this.video.play();
        }
        this._emit('onCameraStateChange', { active: true, facingMode: this.facingMode });
        return this.stream;
      } catch (err) {
        this._emit('onError', err);
        this._emit('onCameraStateChange', { active: false, facingMode: this.facingMode, error: err });
        throw err;
      }
    }

    stopCamera() {
      this.cancelCountdown();
      if (this.stream) {
        this.stream.getTracks().forEach((t) => t.stop());
        this.stream = null;
      }
      if (this.video) {
        this.video.srcObject = null;
      }
      this._emit('onCameraStateChange', { active: false, facingMode: this.facingMode });
    }

    async toggleCamera() {
      const next = this.facingMode === 'user' ? 'environment' : 'user';
      return this.startCamera(next);
    }

    isCameraActive() {
      return Boolean(this.stream && this.stream.active);
    }

    cancelCountdown() {
      if (this._countdownTimer) {
        clearInterval(this._countdownTimer);
        this._countdownTimer = null;
      }
      this.isCountingDown = false;
      if (this.countdownEl) {
        this.countdownEl.hidden = true;
        this.countdownEl.textContent = '';
      }
    }

    captureWithCountdown(slotIndex = this.activeSlot, seconds = this.countdownSeconds) {
      if (!this.isCameraActive() || !this.video) {
        const err = new Error('กรุณาเปิดกล้องก่อนถ่ายภาพ');
        this._emit('onError', err);
        return Promise.reject(err);
      }
      if (this.isCountingDown) {
        return Promise.resolve(null);
      }

      const secTotal = Math.max(0, Math.floor(seconds));
      if (secTotal === 0) {
        return Promise.resolve(this.captureSlotNow(slotIndex));
      }

      this.isCountingDown = true;
      let remaining = secTotal;

      const updateUI = (val) => {
        if (this.countdownEl) {
          this.countdownEl.hidden = false;
          this.countdownEl.textContent = String(val);
        }
        this._emit('onCountdownTick', val);
      };

      updateUI(remaining);

      return new Promise((resolve) => {
        this._countdownTimer = setInterval(() => {
          remaining -= 1;
          if (remaining > 0) {
            updateUI(remaining);
          } else {
            this.cancelCountdown();
            const captured = this.captureSlotNow(slotIndex);
            resolve(captured);
          }
        }, 1000);
      });
    }

    captureSlotNow(slotIndex = this.activeSlot) {
      if (!this.video || this.video.readyState < 2) {
        const err = new Error('กล้องยังไม่พร้อม กรุณารอสักครู่');
        this._emit('onError', err);
        return null;
      }

      const vw = this.video.videoWidth || 1280;
      const vh = this.video.videoHeight || 720;
      const offscreen = document.createElement('canvas');
      offscreen.width = vw;
      offscreen.height = vh;
      const octx = offscreen.getContext('2d');

      if (this.facingMode === 'user') {
        octx.translate(vw, 0);
        octx.scale(-1, 1);
      }
      octx.drawImage(this.video, 0, 0, vw, vh);

      const idx = Math.max(0, Math.min(this.getSlotCount() - 1, slotIndex));
      this._assignSlotSource(idx, offscreen);
      return offscreen;
    }

    retakeSlot(slotIndex) {
      this.clearSlot(slotIndex);
      this.selectSlot(slotIndex);
    }

    /* =========================================================================
       STICKERS (ADD, SELECT, DRAG, SCALE, REMOVE)
       ========================================================================= */

    addSticker(stickerId, opts = {}) {
      const preset = this.getPreset();
      const def = STICKER_CATALOG.find((s) => s.id === stickerId) || STICKER_CATALOG[0];
      const uid = 'stk_' + Date.now() + '_' + Math.random().toString(36).slice(2, 7);
      const sticker = {
        uid,
        id: def.id,
        label: opts.label || def.label,
        x: typeof opts.x === 'number' ? opts.x : preset.width * 0.5,
        y: typeof opts.y === 'number' ? opts.y : preset.height * 0.5,
        scale: typeof opts.scale === 'number' ? opts.scale : (def.defaultScale || 1.0),
        rotation: typeof opts.rotation === 'number' ? opts.rotation : 0
      };
      this.stickers.push(sticker);
      this.selectedStickerId = uid;
      this.render();
      this._emit('onStickerChange', this.stickers.slice(), this.selectedStickerId);
      return sticker;
    }

    removeSticker(uid = this.selectedStickerId) {
      if (!uid) return;
      this.stickers = this.stickers.filter((s) => s.uid !== uid);
      if (this.selectedStickerId === uid) {
        this.selectedStickerId = null;
      }
      this.render();
      this._emit('onStickerChange', this.stickers.slice(), this.selectedStickerId);
    }

    clearStickers() {
      this.stickers = [];
      this.selectedStickerId = null;
      this.render();
      this._emit('onStickerChange', [], null);
    }

    scaleSelectedSticker(delta) {
      const stk = this.stickers.find((s) => s.uid === this.selectedStickerId);
      if (!stk) return;
      stk.scale = Math.max(0.45, Math.min(2.6, stk.scale + delta));
      this.render();
      this._emit('onStickerChange', this.stickers.slice(), this.selectedStickerId);
    }

    rotateSelectedSticker(degDelta) {
      const stk = this.stickers.find((s) => s.uid === this.selectedStickerId);
      if (!stk) return;
      stk.rotation += (degDelta * Math.PI) / 180;
      this.render();
      this._emit('onStickerChange', this.stickers.slice(), this.selectedStickerId);
    }

    _clientToCanvasPoint(clientX, clientY) {
      const rect = this.canvas.getBoundingClientRect();
      if (!rect.width || !rect.height) return { x: 0, y: 0 };
      return {
        x: ((clientX - rect.left) / rect.width) * this.canvas.width,
        y: ((clientY - rect.top) / rect.height) * this.canvas.height
      };
    }

    _hitTestSticker(px, py) {
      for (let i = this.stickers.length - 1; i >= 0; i--) {
        const s = this.stickers[i];
        const halfW = 115 * s.scale;
        const halfH = 52 * s.scale;
        if (Math.abs(px - s.x) <= halfW && Math.abs(py - s.y) <= halfH) {
          return s;
        }
      }
      return null;
    }

    _handlePointerDown(e) {
      const pt = this._clientToCanvasPoint(e.clientX, e.clientY);
      const hit = this._hitTestSticker(pt.x, pt.y);
      if (hit) {
        this.selectedStickerId = hit.uid;
        this._dragState = {
          uid: hit.uid,
          offsetX: pt.x - hit.x,
          offsetY: pt.y - hit.y
        };
        if (this.canvas.setPointerCapture) {
          try { this.canvas.setPointerCapture(e.pointerId); } catch (_) {}
        }
        this.render();
        this._emit('onStickerChange', this.stickers.slice(), this.selectedStickerId);
      } else if (this.selectedStickerId) {
        this.selectedStickerId = null;
        this.render();
        this._emit('onStickerChange', this.stickers.slice(), null);
      }
    }

    _handlePointerMove(e) {
      if (!this._dragState) return;
      const pt = this._clientToCanvasPoint(e.clientX, e.clientY);
      const stk = this.stickers.find((s) => s.uid === this._dragState.uid);
      if (!stk) return;
      stk.x = Math.max(40, Math.min(this.canvas.width - 40, pt.x - this._dragState.offsetX));
      stk.y = Math.max(40, Math.min(this.canvas.height - 40, pt.y - this._dragState.offsetY));
      this.render();
    }

    _handlePointerUp() {
      if (this._dragState) {
        this._dragState = null;
        this._emit('onStickerChange', this.stickers.slice(), this.selectedStickerId);
      }
    }

    /* =========================================================================
       CANVAS 2D RENDERING ENGINE
       ========================================================================= */

    render(opts = {}) {
      const isExport = Boolean(opts.isExport);
      const ctx = this.ctx;
      const { width, height } = this.getPreset();
      const cfg = parseTemplateConfig(this.frame && this.frame.template_config_json);
      const theme = this._resolveTheme(cfg);

      ctx.clearRect(0, 0, width, height);

      // 1. Background & subtle heritage watermark
      this._drawBackground(ctx, width, height, theme);

      // 2. Photo Slots (with cover-crop + active filter)
      const slotRects = this.getSlotRects();
      slotRects.forEach((rect, idx) => {
        this._drawSlot(ctx, rect, idx, theme, isExport);
      });

      // 3. Frame Overlay (Uploaded PNG OR Procedural Heritage Renderer)
      const overlayUrl = this.frame && this.frame.overlay_path;
      const cachedOverlay = overlayUrl ? this._overlayCache.get(overlayUrl) : null;

      if (overlayUrl && cachedOverlay && cachedOverlay.status === 'loaded') {
        ctx.drawImage(cachedOverlay.img, 0, 0, width, height);
      } else {
        this._drawProceduralHeritageFrame(ctx, width, height, theme, slotRects);
      }

      // 4. Stickers
      this.stickers.forEach((stk) => {
        this._drawSticker(ctx, stk, !isExport && stk.uid === this.selectedStickerId);
      });

      // 5. Locked Frame Preview Scrim
      if (!isExport && this.isCurrentFrameLocked()) {
        this._drawLockOverlay(ctx, width, height, this.getLockReason());
      }

      if (!isExport) {
        this._emit('onRender', this.canvas);
      }
    }

    _resolveTheme(cfg) {
      const primary = cfg.primaryColor || cfg.primary_color || cfg.color || cfg.accent || '#3A1F57';
      const secondary = cfg.secondaryColor || cfg.secondary_color || cfg.gold || '#DDB75E';
      const bg = cfg.bgColor || cfg.bg_color || cfg.background || '#FCF8F0';
      const darkBg = isDarkColor(bg);
      const text = cfg.textColor || cfg.text_color || (darkBg ? '#FCF8F0' : '#2A2019');
      const motif = String(cfg.motif || cfg.motif_style || cfg.pattern || 'kanok').toLowerCase();
      const isSecret = Boolean(
        cfg.isSecret ||
        cfg.is_secret ||
        cfg.goldFoil ||
        cfg.secret_gold_foil ||
        (this.frame && this.frame.is_secret) ||
        motif === 'secret' ||
        motif === 'gold-foil'
      );

      return {
        primary,
        secondary,
        bg,
        darkBg,
        text,
        motif,
        isSecret,
        rmutCode: cfg.rmutCode || cfg.rmut_code || cfg.code || (this.frame && this.frame.rmut_code) || '',
        rmutName: cfg.rmutName || cfg.rmut_name || cfg.university || '',
        headerText: cfg.headerText || cfg.header_text || cfg.header || '๙ ราชมงคลร่วมใจสืบสานวัฒนธรรมไทย',
        subtitle: cfg.subtitle || cfg.tagline || cfg.badge || 'ครั้งที่ ๑๗ • พุทธศักราช ๒๕๗๐',
        footerText:
          cfg.footerText ||
          cfg.footer_text ||
          cfg.footer ||
          (this.frame && (this.frame.title || this.frame.name)) ||
          'มทร.พระนคร • 9RMUT Cultural Festival 17'
      };
    }

    _drawBackground(ctx, w, h, theme) {
      const grad = ctx.createLinearGradient(0, 0, w, h);
      grad.addColorStop(0, theme.bg);
      grad.addColorStop(1, theme.darkBg ? rgba(theme.primary, 0.92) : rgba(theme.secondary, 0.14));
      ctx.fillStyle = theme.bg;
      ctx.fillRect(0, 0, w, h);
      ctx.fillStyle = grad;
      ctx.fillRect(0, 0, w, h);

      // Subtle diamond lattice watermark
      ctx.save();
      ctx.strokeStyle = theme.darkBg ? rgba('#DDB75E', 0.08) : rgba(theme.primary, 0.05);
      ctx.lineWidth = 1.5;
      const step = 72;
      for (let y = 0; y < h + step; y += step) {
        for (let x = 0; x < w + step; x += step) {
          ctx.beginPath();
          ctx.moveTo(x, y - 16);
          ctx.lineTo(x + 16, y);
          ctx.lineTo(x, y + 16);
          ctx.lineTo(x - 16, y);
          ctx.closePath();
          ctx.stroke();
        }
      }
      ctx.restore();
    }

    _drawSlot(ctx, rect, idx, theme, isExport) {
      const { x, y, w, h, radius = 16 } = rect;
      const source = this.slots[idx];

      ctx.save();
      roundedRectPath(ctx, x, y, w, h, radius);
      ctx.clip();

      if (source) {
        const sw = source.videoWidth || source.naturalWidth || source.width;
        const sh = source.videoHeight || source.naturalHeight || source.height;
        const filterObj = FILTERS[this.filter] || FILTERS.original;

        if (HAS_CTX_FILTER && filterObj.css !== 'none') {
          ctx.filter = filterObj.css;
        }

        // Center-crop cover fit
        const targetRatio = w / h;
        const srcRatio = sw / sh;
        let sx = 0;
        let sy = 0;
        let sWidth = sw;
        let sHeight = sh;

        if (srcRatio > targetRatio) {
          sWidth = sh * targetRatio;
          sx = (sw - sWidth) / 2;
        } else {
          sHeight = sw / targetRatio;
          sy = (sh - sHeight) / 2;
        }

        ctx.drawImage(source, sx, sy, sWidth, sHeight, x, y, w, h);
        ctx.filter = 'none';

        if (!HAS_CTX_FILTER && filterObj.id !== 'original') {
          applyPixelFilterFallback(ctx, x, y, w, h, filterObj.id);
        }

        // Subtle warm vignette for warm-film / siam-classic
        if (this.filter === 'warm-film' || this.filter === 'siam-classic') {
          const vig = ctx.createRadialGradient(
            x + w / 2, y + h / 2, Math.min(w, h) * 0.25,
            x + w / 2, y + h / 2, Math.max(w, h) * 0.72
          );
          vig.addColorStop(0, 'rgba(0,0,0,0)');
          vig.addColorStop(1, this.filter === 'siam-classic' ? 'rgba(42,32,25,0.28)' : 'rgba(90,50,15,0.16)');
          ctx.fillStyle = vig;
          ctx.fillRect(x, y, w, h);
        }
      } else {
        // Empty slot placeholder
        ctx.fillStyle = theme.darkBg ? rgba('#FFFFFF', 0.08) : rgba(theme.primary, 0.06);
        ctx.fillRect(x, y, w, h);

        if (!isExport) {
          ctx.strokeStyle = idx === this.activeSlot ? '#DDB75E' : rgba(theme.primary, 0.25);
          ctx.lineWidth = idx === this.activeSlot ? 6 : 3;
          ctx.setLineDash([14, 10]);
          roundedRectPath(ctx, x + 6, y + 6, w - 12, h - 12, Math.max(8, radius - 4));
          ctx.stroke();
          ctx.setLineDash([]);

          ctx.fillStyle = theme.darkBg ? 'rgba(255,255,255,0.75)' : rgba(theme.primary, 0.65);
          ctx.textAlign = 'center';
          ctx.textBaseline = 'middle';
          ctx.font = `600 34px ${FONT_SANS}`;
          ctx.fillText(`ช่องที่ ${toThaiDigits(idx + 1)}`, x + w / 2, y + h / 2 - 18);
          ctx.font = `400 24px ${FONT_SANS}`;
          ctx.fillStyle = theme.darkBg ? 'rgba(255,255,255,0.52)' : rgba(theme.text, 0.55);
          ctx.fillText(idx === this.activeSlot ? 'กำลังเลือกช่องนี้ — ถ่ายหรืออัปโหลดรูป' : 'แตะเพื่อเลือกรูป', x + w / 2, y + h / 2 + 24);
        }
      }
      ctx.restore();

      // Active slot highlight border in preview
      if (!isExport && idx === this.activeSlot && source) {
        ctx.save();
        ctx.strokeStyle = '#DDB75E';
        ctx.lineWidth = 6;
        roundedRectPath(ctx, x, y, w, h, radius);
        ctx.stroke();
        ctx.restore();
      }
    }

    _drawProceduralHeritageFrame(ctx, w, h, theme, slotRects) {
      // Gold foil gradient helper
      const goldGrad = ctx.createLinearGradient(0, 0, w, h);
      goldGrad.addColorStop(0, '#8A6218');
      goldGrad.addColorStop(0.25, '#DDB75E');
      goldGrad.addColorStop(0.5, '#FFF2C2');
      goldGrad.addColorStop(0.75, '#B8862B');
      goldGrad.addColorStop(1, '#DDB75E');

      // Slot trim borders
      slotRects.forEach((r) => {
        ctx.save();
        ctx.strokeStyle = theme.isSecret ? goldGrad : rgba(theme.secondary, 0.85);
        ctx.lineWidth = theme.isSecret ? 5 : 3;
        roundedRectPath(ctx, r.x, r.y, r.w, r.h, r.radius || 16);
        ctx.stroke();
        ctx.restore();
      });

      // Outer Heritage Border
      ctx.save();
      const outerPad = 24;
      const innerPad = 40;
      ctx.strokeStyle = theme.isSecret ? goldGrad : theme.primary;
      ctx.lineWidth = theme.isSecret ? 12 : 8;
      roundedRectPath(ctx, outerPad, outerPad, w - outerPad * 2, h - outerPad * 2, 26);
      ctx.stroke();

      ctx.strokeStyle = theme.isSecret ? '#FFF2C2' : theme.secondary;
      ctx.lineWidth = 2.5;
      roundedRectPath(ctx, innerPad, innerPad, w - innerPad * 2, h - innerPad * 2, 18);
      ctx.stroke();
      ctx.restore();

      // Motif Corner & Side Ornaments
      this._drawMotifOrnaments(ctx, w, h, theme, goldGrad);

      // Top Header Band
      this._drawHeaderBand(ctx, w, theme, goldGrad);

      // Bottom Footer Band
      this._drawFooterBand(ctx, w, h, theme, goldGrad);
    }

    _drawMotifOrnaments(ctx, w, h, theme, goldGrad) {
      const corners = [
        { x: 46, y: 46, sx: 1, sy: 1 },
        { x: w - 46, y: 46, sx: -1, sy: 1 },
        { x: 46, y: h - 46, sx: 1, sy: -1 },
        { x: w - 46, y: h - 46, sx: -1, sy: -1 }
      ];

      ctx.save();
      const strokeCol = theme.isSecret ? goldGrad : theme.secondary;
      const fillCol = theme.isSecret ? rgba('#DDB75E', 0.25) : rgba(theme.primary, 0.14);

      corners.forEach((c) => {
        ctx.save();
        ctx.translate(c.x, c.y);
        ctx.scale(c.sx, c.sy);
        ctx.strokeStyle = strokeCol;
        ctx.fillStyle = fillCol;
        ctx.lineWidth = 3;

        if (theme.motif === 'lanna' || theme.motif === 'northern') {
          // Lanna umbrella / geometric corner
          ctx.beginPath();
          ctx.moveTo(0, 0);
          ctx.lineTo(54, 0);
          ctx.lineTo(36, 18);
          ctx.lineTo(18, 36);
          ctx.lineTo(0, 54);
          ctx.closePath();
          ctx.fill();
          ctx.stroke();
        } else if (theme.motif === 'isan' || theme.motif === 'khit') {
          // Isan Pha Khit stepped diamond
          for (let s = 0; s < 3; s++) {
            const off = s * 14;
            ctx.strokeRect(off, off, 20, 20);
          }
        } else if (theme.motif === 'southern' || theme.motif === 'batik') {
          // Batik wave arcs
          for (let r = 18; r <= 48; r += 15) {
            ctx.beginPath();
            ctx.arc(0, 0, r, 0, Math.PI / 2);
            ctx.stroke();
          }
        } else if (theme.motif === 'modern' || theme.motif === 'minimal') {
          // Clean architectural L-bracket
          ctx.beginPath();
          ctx.moveTo(0, 44);
          ctx.lineTo(0, 0);
          ctx.lineTo(44, 0);
          ctx.stroke();
        } else {
          // Royal Kanok / Prajamyam / Secret Gold Foil flourish
          ctx.beginPath();
          ctx.moveTo(0, 0);
          ctx.quadraticCurveTo(42, 4, 52, 22);
          ctx.quadraticCurveTo(28, 28, 22, 52);
          ctx.quadraticCurveTo(4, 42, 0, 0);
          ctx.fill();
          ctx.stroke();

          ctx.beginPath();
          ctx.arc(16, 16, 5, 0, Math.PI * 2);
          ctx.fillStyle = theme.secondary;
          ctx.fill();
        }
        ctx.restore();
      });

      // Secret Gold Foil sparkles
      if (theme.isSecret) {
        const sparkles = [
          [110, 95], [w - 110, 95], [110, h - 95], [w - 110, h - 95],
          [w * 0.5, 56], [w * 0.5, h - 56]
        ];
        sparkles.forEach(([sx, sy]) => {
          this._drawFourPointStar(ctx, sx, sy, 12, '#FFF2C2');
        });
      }
      ctx.restore();
    }

    _drawFourPointStar(ctx, cx, cy, r, color) {
      ctx.save();
      ctx.translate(cx, cy);
      ctx.fillStyle = color;
      ctx.beginPath();
      for (let i = 0; i < 4; i++) {
        const a = (i * Math.PI) / 2;
        ctx.lineTo(Math.cos(a) * r, Math.sin(a) * r);
        ctx.lineTo(Math.cos(a + Math.PI / 4) * (r * 0.3), Math.sin(a + Math.PI / 4) * (r * 0.3));
      }
      ctx.closePath();
      ctx.fill();
      ctx.restore();
    }

    _drawHeaderBand(ctx, w, theme, goldGrad) {
      ctx.save();
      ctx.textAlign = 'center';
      ctx.textBaseline = 'middle';

      // RMUT Code Pill if present
      if (theme.rmutCode) {
        const pillW = 180;
        const pillH = 38;
        const px = (w - pillW) / 2;
        const py = 54;
        ctx.fillStyle = theme.isSecret ? goldGrad : theme.primary;
        roundedRectPath(ctx, px, py, pillW, pillH, 19);
        ctx.fill();

        ctx.fillStyle = theme.isSecret ? '#2A2019' : '#FCF8F0';
        ctx.font = `700 20px ${FONT_SANS}`;
        ctx.fillText(String(theme.rmutCode).toUpperCase(), w / 2, py + pillH / 2 + 1);
      }

      const titleY = theme.rmutCode ? 114 : 92;
      ctx.fillStyle = theme.isSecret ? '#FFF2C2' : (theme.darkBg ? '#FCF8F0' : theme.primary);
      ctx.font = `700 32px ${FONT_SERIF}`;
      ctx.fillText(theme.headerText, w / 2, titleY, w - 160);

      ctx.fillStyle = theme.isSecret ? '#DDB75E' : (theme.darkBg ? '#DDB75E' : rgba(theme.text, 0.72));
      ctx.font = `500 20px ${FONT_SANS}`;
      ctx.fillText(theme.subtitle, w / 2, titleY + 34, w - 180);

      ctx.restore();
    }

    _drawFooterBand(ctx, w, h, theme, goldGrad) {
      const footerCenterY = this.mode === 'SINGLE' ? h - 105 : h - 115;
      ctx.save();
      ctx.textAlign = 'center';
      ctx.textBaseline = 'middle';

      // Divider with center diamond
      const divY = footerCenterY - 56;
      ctx.strokeStyle = theme.isSecret ? goldGrad : rgba(theme.secondary, 0.8);
      ctx.lineWidth = 2;
      ctx.beginPath();
      ctx.moveTo(140, divY);
      ctx.lineTo(w / 2 - 24, divY);
      ctx.moveTo(w / 2 + 24, divY);
      ctx.lineTo(w - 140, divY);
      ctx.stroke();

      ctx.fillStyle = theme.secondary;
      ctx.beginPath();
      ctx.moveTo(w / 2, divY - 10);
      ctx.lineTo(w / 2 + 10, divY);
      ctx.lineTo(w / 2, divY + 10);
      ctx.lineTo(w / 2 - 10, divY);
      ctx.closePath();
      ctx.fill();

      // Main Footer Label
      ctx.fillStyle = theme.isSecret ? '#FFF2C2' : (theme.darkBg ? '#FCF8F0' : theme.primary);
      ctx.font = `700 30px ${FONT_SERIF}`;
      ctx.fillText(theme.footerText, w / 2, footerCenterY - 12, w - 160);

      // Secondary RMUT Name / Hashtag
      const subFooter = theme.rmutName
        ? `${theme.rmutName}  •  #9RMUT17`
        : '๙ ราชมงคลร่วมใจสืบสานวัฒนธรรมไทย ครั้งที่ ๑๗  •  #9RMUT17';
      ctx.fillStyle = theme.isSecret ? '#DDB75E' : (theme.darkBg ? '#DDB75E' : rgba(theme.text, 0.72));
      ctx.font = `500 20px ${FONT_SANS}`;
      ctx.fillText(subFooter, w / 2, footerCenterY + 30, w - 160);

      if (theme.isSecret) {
        ctx.fillStyle = '#DDB75E';
        ctx.font = `700 16px ${FONT_SANS}`;
        ctx.fillText('✦ SECRET GOLD FOIL EDITION ✦', w / 2, footerCenterY + 62);
      }

      ctx.restore();
    }

    _drawSticker(ctx, stk, isSelected) {
      ctx.save();
      ctx.translate(stk.x, stk.y);
      ctx.rotate(stk.rotation || 0);
      ctx.scale(stk.scale || 1, stk.scale || 1);

      switch (stk.id) {
        case 'emblem-17': {
          ctx.beginPath();
          ctx.arc(0, 0, 64, 0, Math.PI * 2);
          ctx.fillStyle = '#3A1F57';
          ctx.fill();
          ctx.lineWidth = 6;
          ctx.strokeStyle = '#DDB75E';
          ctx.stroke();

          ctx.fillStyle = '#DDB75E';
          ctx.textAlign = 'center';
          ctx.textBaseline = 'middle';
          ctx.font = `700 24px ${FONT_SERIF}`;
          ctx.fillText('๙ มทร.', 0, -14);
          ctx.fillStyle = '#FCF8F0';
          ctx.font = `700 30px ${FONT_SERIF}`;
          ctx.fillText('๑๗', 0, 20);
          break;
        }
        case 'thai-lotus': {
          ctx.fillStyle = '#DDB75E';
          ctx.strokeStyle = '#3A1F57';
          ctx.lineWidth = 3;
          [-0.45, 0, 0.45].forEach((ang, i) => {
            ctx.save();
            ctx.rotate(ang);
            ctx.beginPath();
            ctx.moveTo(0, -56);
            ctx.quadraticCurveTo(26, -18, 0, 22);
            ctx.quadraticCurveTo(-26, -18, 0, -56);
            ctx.fillStyle = i === 1 ? '#FFF2C2' : '#DDB75E';
            ctx.fill();
            ctx.stroke();
            ctx.restore();
          });
          break;
        }
        case 'royal-crown': {
          ctx.fillStyle = '#DDB75E';
          ctx.strokeStyle = '#3A1F57';
          ctx.lineWidth = 3;
          ctx.beginPath();
          ctx.moveTo(-48, 28);
          ctx.lineTo(-34, -14);
          ctx.lineTo(-14, 6);
          ctx.lineTo(0, -48);
          ctx.lineTo(14, 6);
          ctx.lineTo(34, -14);
          ctx.lineTo(48, 28);
          ctx.closePath();
          ctx.fill();
          ctx.stroke();
          break;
        }
        case 'prajamyam': {
          ctx.fillStyle = '#DDB75E';
          ctx.strokeStyle = '#3A1F57';
          ctx.lineWidth = 3;
          ctx.beginPath();
          ctx.moveTo(0, -54);
          ctx.lineTo(54, 0);
          ctx.lineTo(0, 54);
          ctx.lineTo(-54, 0);
          ctx.closePath();
          ctx.fill();
          ctx.stroke();
          ctx.beginPath();
          ctx.arc(0, 0, 16, 0, Math.PI * 2);
          ctx.fillStyle = '#3A1F57';
          ctx.fill();
          break;
        }
        default: {
          // Pill badge sticker (host-rmutp, heart-rmut, date-stamp, hashtag)
          const text = stk.label || stk.id;
          ctx.font = `700 26px ${FONT_SANS}`;
          const tw = Math.max(150, ctx.measureText(text).width + 48);
          const th = 58;
          ctx.fillStyle = stk.id === 'hashtag' ? '#DDB75E' : '#3A1F57';
          roundedRectPath(ctx, -tw / 2, -th / 2, tw, th, 29);
          ctx.fill();
          ctx.lineWidth = 3.5;
          ctx.strokeStyle = stk.id === 'hashtag' ? '#3A1F57' : '#DDB75E';
          ctx.stroke();

          ctx.fillStyle = stk.id === 'hashtag' ? '#2A2019' : '#FCF8F0';
          ctx.textAlign = 'center';
          ctx.textBaseline = 'middle';
          ctx.fillText(text, 0, 2);
          break;
        }
      }

      if (isSelected) {
        ctx.strokeStyle = '#00E5FF';
        ctx.lineWidth = 3;
        ctx.setLineDash([8, 6]);
        ctx.strokeRect(-115, -56, 230, 112);
        ctx.setLineDash([]);
      }
      ctx.restore();
    }

    _drawLockOverlay(ctx, w, h, reason) {
      ctx.save();
      ctx.fillStyle = 'rgba(26, 13, 42, 0.72)';
      ctx.fillRect(0, 0, w, h);

      const boxW = w - 160;
      const boxH = 260;
      const bx = 80;
      const by = (h - boxH) / 2;

      ctx.fillStyle = '#FCF8F0';
      roundedRectPath(ctx, bx, by, boxW, boxH, 28);
      ctx.fill();
      ctx.strokeStyle = '#DDB75E';
      ctx.lineWidth = 6;
      ctx.stroke();

      ctx.textAlign = 'center';
      ctx.textBaseline = 'middle';
      ctx.fillStyle = '#3A1F57';
      ctx.font = `700 38px ${FONT_SERIF}`;
      ctx.fillText('กรอบนี้ยังไม่ปลดล็อก', w / 2, by + 76);

      ctx.fillStyle = '#5B4B3F';
      ctx.font = `500 26px ${FONT_SANS}`;
      ctx.fillText(reason, w / 2, by + 152, boxW - 64);

      ctx.fillStyle = '#B8862B';
      ctx.font = `600 22px ${FONT_SANS}`;
      ctx.fillText('เลือกกรอบที่ปลดล็อกแล้วเพื่อบันทึกหรือแชร์ภาพ', w / 2, by + 210, boxW - 64);
      ctx.restore();
    }

    /* =========================================================================
       EXPORT, DOWNLOAD & WEB SHARE
       ========================================================================= */

    exportBlob(format = 'image/png', quality = 0.92) {
      if (this.isCurrentFrameLocked()) {
        const err = new Error(this.getLockReason());
        this._emit('onLockedAttempt', this.frame, err);
        return Promise.reject(err);
      }

      this.render({ isExport: true });

      return new Promise((resolve, reject) => {
        try {
          this.canvas.toBlob(
            (blob) => {
              // Restore interactive preview immediately
              this.render({ isExport: false });
              if (!blob) {
                const err = new Error('ไม่สามารถสร้างไฟล์รูปภาพได้');
                this._emit('onError', err);
                reject(err);
                return;
              }
              resolve(blob);
            },
            format,
            quality
          );
        } catch (err) {
          this.render({ isExport: false });
          this._emit('onError', err);
          reject(err);
        }
      });
    }

    async exportDataURL(format = 'image/png', quality = 0.92) {
      if (this.isCurrentFrameLocked()) {
        const err = new Error(this.getLockReason());
        this._emit('onLockedAttempt', this.frame, err);
        throw err;
      }
      this.render({ isExport: true });
      try {
        return this.canvas.toDataURL(format, quality);
      } finally {
        this.render({ isExport: false });
      }
    }

    async download(filename, format = 'image/png', quality = 0.92) {
      const ext = format === 'image/jpeg' ? 'jpg' : 'png';
      const finalName = filename || `9rmut17-photobooth-${this.mode.toLowerCase()}-${Date.now()}.${ext}`;
      const blob = await this.exportBlob(format, quality);
      const url = URL.createObjectURL(blob);
      const a = document.createElement('a');
      a.href = url;
      a.download = finalName;
      document.body.appendChild(a);
      a.click();
      document.body.removeChild(a);
      setTimeout(() => URL.revokeObjectURL(url), 4000);
      return { blob, filename: finalName };
    }

    async share(opts = {}) {
      const format = opts.format || 'image/jpeg';
      const quality = opts.quality || 0.92;
      const ext = format === 'image/jpeg' ? 'jpg' : 'png';
      const filename = opts.filename || `9rmut17-story-${Date.now()}.${ext}`;
      const blob = await this.exportBlob(format, quality);
      const file = new File([blob], filename, { type: format });

      if (navigator.share && navigator.canShare && navigator.canShare({ files: [file] })) {
        try {
          await navigator.share({
            title: opts.title || '๙ ราชมงคลร่วมใจสืบสานวัฒนธรรมไทย ครั้งที่ ๑๗',
            text: opts.text || 'ภาพที่ระลึกจากงานศิลปวัฒนธรรม ๙ ราชมงคล ครั้งที่ ๑๗ #9RMUT17',
            files: [file]
          });
          return { shared: true, blob, file };
        } catch (err) {
          if (err && err.name === 'AbortError') {
            return { shared: false, reason: 'aborted', blob, file };
          }
          throw err;
        }
      }

      if (opts.fallbackDownload !== false) {
        await this.download(filename, format, quality);
      }
      return { shared: false, reason: 'unsupported', blob, file };
    }
  }

  RMUTPhotobooth.PRESETS = CANVAS_PRESETS;
  RMUTPhotobooth.FILTERS = FILTERS;
  RMUTPhotobooth.STICKERS = STICKER_CATALOG;

  global.RMUTPhotobooth = RMUTPhotobooth;
})(window);
