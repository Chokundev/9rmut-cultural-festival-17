/**
 * RMUT17 Companion App Shared Helpers (window.RMUT_APP)
 */
(function (global) {
  'use strict';

  var cfg = global.RMUT_APP_CONFIG || {};
  var activeOnClose = null;

  function getCsrfToken() {
    var meta = document.querySelector('meta[name="csrf-token"]');
    return (meta && meta.getAttribute('content')) || cfg.csrfToken || '';
  }

  function resolveUrl(url) {
    if (!url) return '';
    if (/^https?:\/\//i.test(url) || url.charAt(0) === '/') return url;
    var base = (cfg.baseUrl || '').replace(/\/$/, '');
    return base ? (base + '/' + url.replace(/^\//, '')) : url;
  }

  function toast(message, type, duration) {
    var stack = document.getElementById('appToastStack');
    if (!stack) return;
    var el = document.createElement('div');
    el.className = 'app-toast' + (type ? ' is-' + type : '');
    el.textContent = String(message || '');
    stack.appendChild(el);
    var ms = typeof duration === 'number' ? duration : 3200;
    setTimeout(function () {
      el.style.opacity = '0';
      el.style.transform = 'translateY(-6px)';
      el.style.transition = 'opacity .18s, transform .18s';
      setTimeout(function () {
        if (el.parentNode) el.parentNode.removeChild(el);
      }, 200);
    }, ms);
  }

  function openModal(opts) {
    opts = opts || {};
    var backdrop = document.getElementById('appModalBackdrop');
    var titleEl = document.getElementById('appModalTitle');
    var bodyEl = document.getElementById('appModalBody');
    if (!backdrop || !titleEl || !bodyEl) return;

    titleEl.textContent = opts.title || 'รายละเอียด';
    bodyEl.innerHTML = '';
    if (opts.node instanceof Node) {
      bodyEl.appendChild(opts.node);
    } else if (typeof opts.html === 'string') {
      bodyEl.innerHTML = opts.html;
    }

    activeOnClose = typeof opts.onClose === 'function' ? opts.onClose : null;
    backdrop.hidden = false;
    backdrop.setAttribute('aria-hidden', 'false');
    requestAnimationFrame(function () {
      backdrop.classList.add('is-open');
    });
  }

  function closeModal() {
    var backdrop = document.getElementById('appModalBackdrop');
    if (!backdrop || backdrop.hidden) return;
    backdrop.classList.remove('is-open');
    backdrop.setAttribute('aria-hidden', 'true');
    setTimeout(function () {
      backdrop.hidden = true;
      var bodyEl = document.getElementById('appModalBody');
      if (bodyEl) bodyEl.innerHTML = '';
      if (activeOnClose) {
        var cb = activeOnClose;
        activeOnClose = null;
        cb();
      }
    }, 200);
  }

  function copyText(text, successMsg) {
    var val = String(text || '');
    if (!val) return Promise.resolve(false);
    if (navigator.clipboard && navigator.clipboard.writeText) {
      return navigator.clipboard.writeText(val).then(function () {
        toast(successMsg || 'คัดลอกเรียบร้อยแล้ว', 'success');
        return true;
      }).catch(function () {
        return fallbackCopy(val, successMsg);
      });
    }
    return Promise.resolve(fallbackCopy(val, successMsg));
  }

  function fallbackCopy(val, successMsg) {
    var ta = document.createElement('textarea');
    ta.value = val;
    ta.setAttribute('readonly', '');
    ta.style.position = 'fixed';
    ta.style.opacity = '0';
    document.body.appendChild(ta);
    ta.select();
    var ok = false;
    try {
      ok = document.execCommand('copy');
    } catch (e) {
      ok = false;
    }
    document.body.removeChild(ta);
    if (ok) toast(successMsg || 'คัดลอกเรียบร้อยแล้ว', 'success');
    else toast('ไม่สามารถคัดลอกอัตโนมัติได้', 'error');
    return ok;
  }

  function apiPost(url, data) {
    var targetUrl = resolveUrl(url);
    var csrf = getCsrfToken();
    var headers = { 'X-CSRF-Token': csrf };
    var body;

    if (data instanceof FormData) {
      if (!data.has('csrf_token') && csrf) {
        data.append('csrf_token', csrf);
      }
      body = data;
    } else {
      headers['Content-Type'] = 'application/json';
      var payload = Object.assign({}, data || {});
      if (!payload.csrf_token && csrf) {
        payload.csrf_token = csrf;
      }
      body = JSON.stringify(payload);
    }

    return fetch(targetUrl, {
      method: 'POST',
      credentials: 'same-origin',
      headers: headers,
      body: body
    }).then(function (res) {
      return res.text().then(function (raw) {
        var json;
        try {
          json = JSON.parse(raw);
        } catch (e) {
          json = { ok: false, error: 'เซิร์ฟเวอร์ตอบกลับไม่ถูกต้อง (HTTP ' + res.status + ')' };
        }
        if (!res.ok && json.ok !== false) {
          json.ok = false;
          json.error = json.error || ('HTTP ' + res.status);
        }
        return json;
      });
    });
  }

  function compressImageToBlob(file, maxWidth, maxBytes) {
    maxWidth = typeof maxWidth === 'number' ? maxWidth : 1200;
    maxBytes = typeof maxBytes === 'number' ? maxBytes : 380000;

    return new Promise(function (resolve, reject) {
      if (!file || !file.type || !file.type.startsWith('image/')) {
        reject(new Error('กรุณาเลือกไฟล์รูปภาพ'));
        return;
      }

      var reader = new FileReader();
      reader.onerror = function () { reject(new Error('อ่านไฟล์รูปภาพไม่สำเร็จ')); };
      reader.onload = function (ev) {
        var img = new Image();
        img.onerror = function () { reject(new Error('ไม่สามารถประมวลผลรูปภาพได้')); };
        img.onload = function () {
          var scale = Math.min(1, maxWidth / Math.max(img.width, img.height));
          var w = Math.max(1, Math.round(img.width * scale));
          var h = Math.max(1, Math.round(img.height * scale));

          var canvas = document.createElement('canvas');
          var ctx = canvas.getContext('2d');

          function attempt(width, height, quality) {
            canvas.width = width;
            canvas.height = height;
            ctx.clearRect(0, 0, width, height);
            ctx.drawImage(img, 0, 0, width, height);
            canvas.toBlob(function (blob) {
              if (!blob) {
                reject(new Error('บีบอัดรูปภาพไม่สำเร็จ'));
                return;
              }
              if (blob.size <= maxBytes) {
                resolve(blob);
                return;
              }
              if (quality > 0.5) {
                attempt(width, height, Math.max(0.45, quality - 0.14));
              } else if (Math.max(width, height) > 720) {
                attempt(Math.round(width * 0.78), Math.round(height * 0.78), 0.75);
              } else {
                resolve(blob);
              }
            }, 'image/jpeg', quality);
          }

          attempt(w, h, 0.86);
        };
        img.src = ev.target.result;
      };
      reader.readAsDataURL(file);
    });
  }

  function ensureFirebaseAuth() {
    if (!cfg.hasFirebase || !cfg.firebase || typeof global.firebase === 'undefined') {
      return null;
    }
    if (!global.firebase.apps || !global.firebase.apps.length) {
      global.firebase.initializeApp(cfg.firebase);
    }
    return global.firebase.auth();
  }

  function signInWithGoogle(endpointUrl) {
    var auth = ensureFirebaseAuth();
    if (!auth) {
      toast('ยังไม่ได้ตั้งค่า Firebase Auth', 'error');
      return Promise.reject(new Error('Firebase not configured'));
    }
    var provider = new global.firebase.auth.GoogleAuthProvider();
    provider.setCustomParameters({ prompt: 'select_account' });
    return auth.signInWithPopup(provider).then(function (cred) {
      return cred.user.getIdToken();
    }).then(function (idToken) {
      return apiPost(endpointUrl || 'api/auth_user.php', {
        action: 'firebase_login',
        id_token: idToken
      });
    });
  }

  function devLogin(role, extra) {
    var payload = Object.assign({ action: 'dev_login', role: role || 'PERFORMER' }, extra || {});
    return apiPost('api/auth_user.php', payload);
  }

  function openDevRoleModal() {
    var currentRole = (cfg.user && cfg.user.role) || 'GUEST';
    var roles = [
      { id: 'PERFORMER', label: 'นักแสดง / ผู้เข้าร่วม (PERFORMER)', desc: 'บัตรทั่วไป · สะสมตราประทับ · Photobooth' },
      { id: 'LEADER',    label: 'ผู้นำนักศึกษา (LEADER)',            desc: 'บัตรผู้นำองค์กร · สิทธิ์ครบ' },
      { id: 'STAFF',     label: 'สตาฟประจำจุด (STAFF)',              desc: 'สแกน QR แจกตราประทับ · เช็กอิน' },
      { id: 'GUEST',     label: 'ผู้เยี่ยมชม (GUEST)',                desc: 'บัญชีทดลองที่ยังไม่มีบัตร' }
    ];
    var html = '<p class="app-section-sub" style="margin-bottom:12px;">โหมดพัฒนา Localhost · บทบาทปัจจุบัน: <strong>' +
      escapeHtml(currentRole) + '</strong></p><div style="display:flex;flex-direction:column;gap:8px;">';
    roles.forEach(function (r) {
      html += '<button type="button" class="app-btn app-btn-tonal app-btn-block" style="justify-content:space-between;text-align:left;padding:10px 16px;height:auto;" data-pick-dev-role="' +
        r.id + '"><span><strong>' + r.label + '</strong><br><small style="color:var(--muted);font-weight:400;">' +
        r.desc + '</small></span><span>→</span></button>';
    });
    html += '<button type="button" class="app-btn app-btn-outline app-btn-block" data-pick-dev-logout="1" style="margin-top:4px;">ออกจากระบบ (Guest)</button></div>';

    openModal({ title: 'สลับบทบาททดสอบ (Dev Mode)', html: html });

    var body = document.getElementById('appModalBody');
    if (!body) return;
    body.querySelectorAll('[data-pick-dev-role]').forEach(function (btn) {
      btn.addEventListener('click', function () {
        var role = btn.getAttribute('data-pick-dev-role');
        btn.disabled = true;
        devLogin(role).then(function (res) {
          if (res && res.ok) {
            toast('สลับบทบาทเป็น ' + role + ' แล้ว', 'success');
            setTimeout(function () { global.location.reload(); }, 350);
          } else {
            toast((res && res.error) || 'ไม่สามารถสลับบทบาทได้', 'error');
            btn.disabled = false;
          }
        }).catch(function () {
          toast('เชื่อมต่อ api/auth_user.php ไม่สำเร็จ', 'error');
          btn.disabled = false;
        });
      });
    });

    var logoutBtn = body.querySelector('[data-pick-dev-logout]');
    if (logoutBtn) {
      logoutBtn.addEventListener('click', function () {
        apiPost('api/auth_logout.php', { action: 'logout' }).then(function () {
          global.location.reload();
        });
      });
    }
  }

  function escapeHtml(str) {
    return String(str || '')
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;');
  }

  // Wire global modal & dev-role listeners
  document.addEventListener('DOMContentLoaded', function () {
    var backdrop = document.getElementById('appModalBackdrop');
    if (backdrop) {
      backdrop.addEventListener('click', function (e) {
        if (e.target === backdrop || e.target.closest('[data-modal-close]')) {
          closeModal();
        }
      });
    }
    document.addEventListener('keydown', function (e) {
      if (e.key === 'Escape') closeModal();
    });
    var devBtn = document.getElementById('appDevRoleBtn');
    if (devBtn) {
      devBtn.addEventListener('click', openDevRoleModal);
    }
  });

  global.RMUT_APP = {
    toast: toast,
    openModal: openModal,
    closeModal: closeModal,
    copyText: copyText,
    apiPost: apiPost,
    compressImageToBlob: compressImageToBlob,
    signInWithGoogle: signInWithGoogle,
    devLogin: devLogin,
    resolveUrl: resolveUrl
  };
})(window);
