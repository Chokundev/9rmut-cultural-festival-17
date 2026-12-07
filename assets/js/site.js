/* =========================================================
   ๙ ราชมงคลร่วมใจสืบสานวัฒนธรรมไทย ครั้งที่ ๑๗
   Production Frontend Script (เชื่อมข้อมูลจาก PHP + MySQL)
   ========================================================= */

const DATA = window.RMUT17_DATA || {};
const SITE = {
  galleryUrl: DATA.galleryUrl || "https://gallery.example.com/9rmut17",
  ceremony: DATA.ceremony || "2027-04-02T18:30:00+07:00",
  blessingEndpoint: DATA.blessingEndpoint || "api/blessing.php",
  csrfToken: DATA.csrfToken || ""
};

const TH = s => String(s).replace(/\d/g, d => "๐๑๒๓๔๕๖๗๘๙"[d]);

/* ===== Gallery links + Flowing Carousel Controls ===== */
document.querySelectorAll(".js-gallery").forEach(a => { a.href = SITE.galleryUrl; });

const carouselViewport = document.getElementById("galleryCarousel");
const carouselTrack = document.getElementById("carouselTrack");
const prevBtn = document.getElementById("carouselPrev");
const nextBtn = document.getElementById("carouselNext");

if (carouselViewport && carouselTrack && prevBtn && nextBtn) {
  let manualOffset = 0;
  const stepWidth = () => {
    const first = carouselTrack.querySelector(".slide-card");
    return first ? first.getBoundingClientRect().width + 18 : 340;
  };
  const nudge = dir => {
    carouselTrack.style.animation = "none";
    const half = carouselTrack.scrollWidth / 2;
    manualOffset = (manualOffset + dir * stepWidth() + half) % half;
    carouselTrack.style.transition = "transform .45s cubic-bezier(.22, 1, .36, 1)";
    carouselTrack.style.transform = `translateX(${-manualOffset}px)`;
  };
  prevBtn.addEventListener("click", () => nudge(-1));
  nextBtn.addEventListener("click", () => nudge(1));
}

/* ===== Royal Portrait Fallback ===== */
const portraitBox = document.getElementById("royalPortrait");
const portraitImg = document.getElementById("royalPortraitImg");
if (portraitBox && portraitImg) {
  const showPlaceholder = () => portraitBox.classList.add("is-placeholder");
  portraitImg.addEventListener("error", showPlaceholder);
  if (portraitImg.complete && portraitImg.naturalWidth === 0) showPlaceholder();
}

/* ===== Royal Blessing Modal (POST to api/blessing.php) ===== */
const blessingDialog = document.getElementById("blessingModal");
const openBlessingBtn = document.getElementById("openBlessing");
const closeBlessingBtn = document.getElementById("closeBlessing");
const doneBlessingBtn = document.getElementById("doneBlessingBtn");
const blessingForm = document.getElementById("blessingForm");
const blessingDone = document.getElementById("blessingDone");
const blessingTotalEl = document.getElementById("blessingTotal");
const blessingError = document.getElementById("blessingError");

if (blessingDialog && openBlessingBtn && blessingForm && blessingDone) {
  let lastTrigger = null;

  const resetModalView = () => {
    blessingForm.hidden = false;
    blessingDone.hidden = true;
    if (blessingError) blessingError.textContent = "";
  };

  openBlessingBtn.addEventListener("click", () => {
    lastTrigger = document.activeElement;
    resetModalView();
    if (typeof blessingDialog.showModal === "function") {
      blessingDialog.showModal();
    } else {
      blessingDialog.setAttribute("open", "");
    }
  });

  let isClosing = false;
  const closeModal = () => {
    if (isClosing) return;
    const finishClose = () => {
      blessingDialog.classList.remove("is-closing");
      isClosing = false;
      if (typeof blessingDialog.close === "function") {
        if (blessingDialog.open) blessingDialog.close();
      } else {
        blessingDialog.removeAttribute("open");
      }
      if (lastTrigger && typeof lastTrigger.focus === "function") {
        lastTrigger.focus();
      }
    };

    const reduced = window.matchMedia && window.matchMedia("(prefers-reduced-motion: reduce)").matches;
    if (reduced || typeof blessingDialog.close !== "function") {
      finishClose();
      return;
    }

    isClosing = true;
    blessingDialog.classList.add("is-closing");
    const timer = setTimeout(finishClose, 250);
    blessingDialog.addEventListener("animationend", () => {
      clearTimeout(timer);
      finishClose();
    }, { once: true });
  };

  if (closeBlessingBtn) closeBlessingBtn.addEventListener("click", closeModal);
  if (doneBlessingBtn) doneBlessingBtn.addEventListener("click", closeModal);
  blessingDialog.addEventListener("cancel", e => {
    e.preventDefault();
    closeModal();
  });
  blessingDialog.addEventListener("click", e => {
    if (e.target === blessingDialog) closeModal();
  });

  blessingForm.addEventListener("submit", async e => {
    e.preventDefault();
    const nameInput = document.getElementById("signerName");
    const affInput = document.getElementById("signerAff");
    const submitBtn = blessingForm.querySelector('button[type="submit"]');
    const checkedMsg = blessingForm.querySelector('input[name="blessingMsg"]:checked');

    const name = nameInput ? nameInput.value.trim() : "";
    const aff = affInput ? affInput.value : "บุคคลทั่วไป";
    const msg = checkedMsg ? checkedMsg.value : "";

    if (!name) {
      if (blessingError) blessingError.textContent = "กรุณากรอกชื่อ–นามสกุล ก่อนส่งคำถวายพระพร";
      if (nameInput) nameInput.focus();
      return;
    }

    if (submitBtn) submitBtn.disabled = true;
    if (blessingError) blessingError.textContent = "";

    try {
      const res = await fetch(SITE.blessingEndpoint, {
        method: "POST",
        headers: {
          "Content-Type": "application/json",
          "X-CSRF-TOKEN": SITE.csrfToken
        },
        body: JSON.stringify({ message: msg, name, affiliation: aff, csrf_token: SITE.csrfToken })
      });
      const json = await res.json();
      if (!res.ok || !json.ok) {
        throw new Error(json.error || "ไม่สามารถบันทึกข้อมูลได้");
      }
      if (blessingTotalEl && typeof json.total !== "undefined") {
        blessingTotalEl.textContent = TH(json.total);
      }
      document.getElementById("doneQuote").textContent = `“${msg}”`;
      document.getElementById("doneSigner").textContent = `ลงนามโดย ${name} · ${aff}`;
      blessingForm.hidden = true;
      blessingDone.hidden = false;
      blessingForm.reset();
    } catch (err) {
      if (blessingError) blessingError.textContent = err.message || "เกิดข้อผิดพลาด กรุณาลองใหม่อีกครั้ง";
    } finally {
      if (submitBtn) submitBtn.disabled = false;
    }
  });
}

/* ===== Schedule Tabs with Smooth Crossfade ===== */
const DAYS = Array.isArray(DATA.days) ? DATA.days : [];
const pinSvg = '<svg><use href="#i-pin"/></svg>';
const daysEl = document.getElementById("days");
const panel = document.getElementById("panel");

function renderDay(i, animate = true) {
  if (!DAYS[i] || !daysEl || !panel) return;
  const day = DAYS[i];
  [...daysEl.children].forEach((b, k) => {
    b.setAttribute("aria-selected", k === i);
    b.tabIndex = k === i ? 0 : -1;
  });

  const paint = () => {
    panel.innerHTML = `
      <div class="panel-head">
        <h3>วัน${day.w}ที่ ${day.d} ${day.m} ๒๕๗๐</h3>
        <span>${day.hl ? "ไฮไลต์ประจำวัน" : "กิจกรรมผู้เข้าร่วม"}</span>
      </div>
      <ol class="tl">
        ${day.items.map(([s, e, t, p, k]) => `
          <li class="${k ? "key" : ""}">
            <time>${TH(s.replace(":", "."))} – ${TH(e.replace(":", "."))} น.</time>
            <div>
              <div class="what">${t}</div>
              <span class="where">${pinSvg}${p || "—"}</span>
            </div>
          </li>
        `).join("")}
      </ol>
    `;
    panel.classList.remove("is-switching");
  };

  if (animate) {
    panel.classList.add("is-switching");
    setTimeout(paint, 140);
  } else {
    paint();
  }
}

if (daysEl && panel && DAYS.length > 0) {
  DAYS.forEach((d, i) => {
    const b = document.createElement("button");
    b.className = "day" + (d.hl ? " hl" : "");
    b.setAttribute("role", "tab");
    b.setAttribute("aria-controls", "panel");
    b.innerHTML = `<span class="d">${d.d}</span><span class="w">${d.m} · ${d.w}</span>`;
    b.onclick = () => renderDay(i, true);
    b.onkeydown = e => {
      if (e.key === "ArrowRight" || e.key === "ArrowLeft") {
        const n = (i + (e.key === "ArrowRight" ? 1 : -1) + DAYS.length) % DAYS.length;
        renderDay(n, true);
        daysEl.children[n].focus();
      }
    };
    daysEl.appendChild(b);
  });
  const todayIdx = DAYS.findIndex(d => d.date === new Date().toLocaleDateString("en-CA", { timeZone: "Asia/Bangkok" }));
  renderDay(todayIdx >= 0 ? todayIdx : Math.min(2, DAYS.length - 1), false);
}

/* ===== Countdown / Now-Next ===== */
const EVENTS = DAYS.flatMap(d => d.items.map(([s, e, t, p]) => ({
  s: new Date(`${d.date}T${s}:00+07:00`),
  e: new Date(`${d.date}T${e}:00+07:00`),
  t,
  p
})));
const start = new Date("2027-03-31T00:00:00+07:00");
const end = new Date("2027-04-05T23:59:59+07:00");
const statusEl = document.getElementById("status");
const target = new Date(SITE.ceremony);
const pad = n => TH(String(n).padStart(2, "0"));

const mockParam = new URLSearchParams(location.search).get("mockDate");
const mockBase = mockParam ? new Date(mockParam.replace(/ /g, "+")) : null;
const mockStartReal = Date.now();
const getNow = () => (mockBase && !isNaN(mockBase))
  ? new Date(mockBase.getTime() + (Date.now() - mockStartReal))
  : new Date();

function tick() {
  if (!statusEl) return;
  const now = getNow();
  if (now >= start && now <= end && EVENTS.length > 0) {
    statusEl.classList.add("is-live");
    document.getElementById("statusLabel").innerHTML = "ขณะนี้ในงาน<small>อัปเดตตามกำหนดการ</small>";
    const cur = EVENTS.find(x => now >= x.s && now < x.e);
    const nxt = EVENTS.find(x => x.s > now);
    document.getElementById("nowT").textContent = cur ? cur.t : "ช่วงพัก";
    document.getElementById("nowP").textContent = cur ? cur.p : "";
    document.getElementById("nextT").textContent = nxt ? nxt.t : "จบกิจกรรมแล้ว ขอบคุณที่ร่วมงาน";
    document.getElementById("nextP").textContent = nxt
      ? `${TH(nxt.s.toLocaleTimeString("th-TH", { hour: "2-digit", minute: "2-digit", timeZone: "Asia/Bangkok" }))} น. · ${nxt.p}`
      : "";
    return;
  }
  let diff = Math.max(0, target - now) / 1000;
  const d = Math.floor(diff / 86400); diff -= d * 86400;
  const h = Math.floor(diff / 3600); diff -= h * 3600;
  const m = Math.floor(diff / 60);
  const s = Math.floor(diff - m * 60);
  const $ = id => document.getElementById(id);
  if ($("cdD")) $("cdD").textContent = TH(d);
  if ($("cdH")) $("cdH").textContent = pad(h);
  if ($("cdM")) $("cdM").textContent = pad(m);
  if ($("cdS")) $("cdS").textContent = pad(s);
}
if (statusEl) {
  tick();
  setInterval(tick, 1000);
}

/* ===== UI & Staggered Reveal ===== */
const header = document.querySelector(".site-header");
const mCta = document.getElementById("mobileCta");
addEventListener("scroll", () => {
  if (header) header.classList.toggle("scrolled", scrollY > 8);
  if (mCta) mCta.classList.toggle("show", scrollY > 600);
}, { passive: true });

const toggle = document.querySelector(".menu-toggle");
const menu = document.getElementById("menu");
if (toggle && menu) {
  const setMenu = open => {
    menu.classList.toggle("open", open);
    toggle.setAttribute("aria-expanded", String(open));
    toggle.setAttribute("aria-label", open ? "ปิดเมนู" : "เปิดเมนู");
  };
  toggle.onclick = () => setMenu(!menu.classList.contains("open"));
  menu.addEventListener("click", e => {
    if (e.target.tagName === "A") setMenu(false);
  });
  document.addEventListener("keydown", e => {
    if (e.key === "Escape" && menu.classList.contains("open")) {
      setMenu(false);
      toggle.focus();
    }
  });
  document.addEventListener("click", e => {
    if (menu.classList.contains("open") && !menu.contains(e.target) && !toggle.contains(e.target)) {
      setMenu(false);
    }
  });
}

// Stagger sibling .reveal items inside grids
document.querySelectorAll(".pillars, .symbols, .award-list, .unis, .news-list, .venues").forEach(group => {
  [...group.querySelectorAll(":scope > .reveal")].forEach((el, idx) => {
    el.style.setProperty("--reveal-delay", `${Math.min(idx, 5) * 65}ms`);
  });
});

const io = new IntersectionObserver(es => es.forEach(e => {
  if (e.isIntersecting) {
    e.target.classList.add("in");
    io.unobserve(e.target);
  }
}), { rootMargin: "0px 0px -6% 0px" });
document.querySelectorAll(".reveal").forEach(el => io.observe(el));
