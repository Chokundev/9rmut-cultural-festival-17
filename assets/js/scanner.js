/**
 * In-App Camera QR Scanner (BarcodeDetector + Local jsQR fallback)
 * Exposes window.startQRScanner(videoEl, onCode, onError)
 */
(function (global) {
  'use strict';

  var jsqrLoadingPromise = null;

  function loadLocalJsQR() {
    if (typeof global.jsQR === 'function') {
      return Promise.resolve(global.jsQR);
    }
    if (jsqrLoadingPromise) return jsqrLoadingPromise;

    jsqrLoadingPromise = new Promise(function (resolve, reject) {
      var base = (global.RMUT_APP_CONFIG && global.RMUT_APP_CONFIG.baseUrl) || '';
      var src = (base ? base.replace(/\/$/, '') + '/' : '') + 'assets/js/vendor/jsqr.min.js';
      var script = document.createElement('script');
      script.src = src;
      script.async = true;
      script.onload = function () {
        if (typeof global.jsQR === 'function') {
          resolve(global.jsQR);
        } else {
          reject(new Error('jsQR failed to initialize'));
        }
      };
      script.onerror = function () {
        reject(new Error('Unable to load local jsQR library'));
      };
      document.head.appendChild(script);
    });

    return jsqrLoadingPromise;
  }

  global.startQRScanner = function (videoEl, onCode, onError) {
    var stopped = false;
    var paused = false;
    var stream = null;
    var rafId = null;
    var facingMode = 'environment';
    var lastScanAt = 0;
    var lastCode = '';
    var lastCodeAt = 0;
    var detector = null;

    var offscreen = document.createElement('canvas');
    var offCtx = offscreen.getContext('2d', { willReadFrequently: true });

    if ('BarcodeDetector' in global) {
      try {
        detector = new global.BarcodeDetector({ formats: ['qr_code'] });
      } catch (e) {
        detector = null;
      }
    }

    function stopTracks() {
      if (stream) {
        stream.getTracks().forEach(function (t) {
          try { t.stop(); } catch (e) {}
        });
        stream = null;
      }
      if (videoEl) {
        videoEl.srcObject = null;
      }
    }

    function emitCode(raw) {
      if (!raw || stopped || paused) return;
      var now = Date.now();
      if (raw === lastCode && now - lastCodeAt < 2500) {
        return;
      }
      lastCode = raw;
      lastCodeAt = now;
      if (typeof onCode === 'function') {
        onCode(raw);
      }
    }

    function scanFrame() {
      if (stopped) return;
      rafId = requestAnimationFrame(scanFrame);
      if (paused || !videoEl || videoEl.readyState < 2 || !videoEl.videoWidth) return;

      var now = performance.now();
      if (now - lastScanAt < 140) return;
      lastScanAt = now;

      if (detector) {
        detector.detect(videoEl).then(function (codes) {
          if (codes && codes.length > 0 && codes[0].rawValue) {
            emitCode(codes[0].rawValue);
          }
        }).catch(function () {
          // Fallback silently to jsQR on next frame if native detector errors
          detector = null;
        });
        return;
      }

      if (typeof global.jsQR === 'function') {
        var vw = videoEl.videoWidth;
        var vh = videoEl.videoHeight;
        var scale = Math.min(1, 640 / Math.max(vw, vh));
        var w = Math.max(1, Math.round(vw * scale));
        var h = Math.max(1, Math.round(vh * scale));
        if (offscreen.width !== w || offscreen.height !== h) {
          offscreen.width = w;
          offscreen.height = h;
        }
        offCtx.drawImage(videoEl, 0, 0, w, h);
        var imgData = offCtx.getImageData(0, 0, w, h);
        var result = global.jsQR(imgData.data, w, h, { inversionAttempts: 'dontInvert' });
        if (result && result.data) {
          emitCode(result.data);
        }
      }
    }

    function startStream() {
      if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
        if (typeof onError === 'function') {
          onError(new Error('เบราว์เซอร์นี้ไม่รองรับการเปิดกล้อง (ต้องใช้งานผ่าน HTTPS หรือ localhost)'));
        }
        return Promise.reject(new Error('Camera unsupported'));
      }

      stopTracks();

      var initDecoder = detector ? Promise.resolve() : loadLocalJsQR();
      return initDecoder.then(function () {
        return navigator.mediaDevices.getUserMedia({
          video: {
            facingMode: { ideal: facingMode },
            width: { ideal: 1280 },
            height: { ideal: 720 }
          },
          audio: false
        });
      }).then(function (mediaStream) {
        if (stopped) {
          mediaStream.getTracks().forEach(function (t) { t.stop(); });
          return;
        }
        stream = mediaStream;
        videoEl.setAttribute('playsinline', 'true');
        videoEl.muted = true;
        videoEl.srcObject = mediaStream;
        return videoEl.play().then(function () {
          if (!stopped && !rafId) {
            rafId = requestAnimationFrame(scanFrame);
          }
        });
      }).catch(function (err) {
        if (!stopped && typeof onError === 'function') {
          onError(err);
        }
      });
    }

    startStream();

    return {
      stop: function () {
        stopped = true;
        if (rafId) {
          cancelAnimationFrame(rafId);
          rafId = null;
        }
        stopTracks();
      },
      pause: function () {
        paused = true;
      },
      resume: function () {
        paused = false;
        lastCode = '';
      },
      switchCamera: function () {
        facingMode = facingMode === 'environment' ? 'user' : 'environment';
        return startStream();
      }
    };
  };
})(window);
