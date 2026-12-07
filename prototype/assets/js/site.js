/* =========================================================
   ๙ ราชมงคลร่วมใจสืบสานวัฒนธรรมไทย ครั้งที่ ๑๗
   Main Frontend Script (พร้อมต่อยอดเป็น PHP JSON injection)
   ========================================================= */

const SITE = {
  galleryUrl: "https://gallery.example.com/9rmut17", // TODO: ใส่ URL ระบบแกลเลอรีจริง
  ceremony: "2027-04-02T18:30:00+07:00"              // ๒ เม.ย. ๒๕๗๐ ๑๘.๓๐ น.
};

const TH = s => String(s).replace(/\d/g, d => "๐๑๒๓๔๕๖๗๘๙"[d]);

/* ===== Gallery links + QR + PNG Download ===== */
document.querySelectorAll(".js-gallery").forEach(a => { a.href = SITE.galleryUrl; });
const qrEl = document.getElementById("qr");
if (window.QRCode && qrEl) {
  new QRCode(qrEl, {
    text: SITE.galleryUrl,
    width: 360,
    height: 360,
    colorDark: "#2D1846",
    colorLight: "#ffffff",
    correctLevel: QRCode.CorrectLevel.M
  });
}

const dlQrBtn = document.getElementById("downloadQr");
if (dlQrBtn && qrEl) {
  dlQrBtn.addEventListener("click", () => {
    const canvas = qrEl.querySelector("canvas");
    const img = qrEl.querySelector("img");
    const dataUrl = canvas ? canvas.toDataURL("image/png") : (img ? img.src : "");
    if (!dataUrl) return;
    const link = document.createElement("a");
    link.href = dataUrl;
    link.download = "qr-9rmut17-gallery.png";
    document.body.appendChild(link);
    link.click();
    link.remove();
  });
}

/* ===== Royal Portrait Fallback ===== */
const portraitBox = document.getElementById("royalPortrait");
const portraitImg = document.getElementById("royalPortraitImg");
if (portraitBox && portraitImg) {
  const showPlaceholder = () => portraitBox.classList.add("is-placeholder");
  portraitImg.addEventListener("error", showPlaceholder);
  if (portraitImg.complete && portraitImg.naturalWidth === 0) showPlaceholder();
}

/* ===== Royal Blessing Modal (localStorage prototype) ===== */
const STORAGE_KEY = "rmut17_blessings";
const blessingDialog = document.getElementById("blessingModal");
const openBlessingBtn = document.getElementById("openBlessing");
const closeBlessingBtn = document.getElementById("closeBlessing");
const doneBlessingBtn = document.getElementById("doneBlessingBtn");
const blessingForm = document.getElementById("blessingForm");
const blessingDone = document.getElementById("blessingDone");
const blessingTotalEl = document.getElementById("blessingTotal");
const blessingError = document.getElementById("blessingError");

const readBlessings = () => {
  try {
    const raw = localStorage.getItem(STORAGE_KEY);
    return raw ? JSON.parse(raw) : [];
  } catch {
    return [];
  }
};

const syncBlessingCount = () => {
  if (!blessingTotalEl) return;
  const list = readBlessings();
  blessingTotalEl.textContent = TH(list.length);
};
syncBlessingCount();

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

  const closeModal = () => {
    if (typeof blessingDialog.close === "function") {
      blessingDialog.close();
    } else {
      blessingDialog.removeAttribute("open");
    }
    if (lastTrigger && typeof lastTrigger.focus === "function") {
      lastTrigger.focus();
    }
  };

  if (closeBlessingBtn) closeBlessingBtn.addEventListener("click", closeModal);
  if (doneBlessingBtn) doneBlessingBtn.addEventListener("click", closeModal);

  blessingDialog.addEventListener("click", e => {
    if (e.target === blessingDialog) closeModal();
  });

  blessingForm.addEventListener("submit", e => {
    e.preventDefault();
    const nameInput = document.getElementById("signerName");
    const affInput = document.getElementById("signerAff");
    const checkedMsg = blessingForm.querySelector('input[name="blessingMsg"]:checked');

    const name = nameInput ? nameInput.value.trim() : "";
    const aff = affInput ? affInput.value : "บุคคลทั่วไป";
    const msg = checkedMsg ? checkedMsg.value : "";

    if (!name) {
      if (blessingError) blessingError.textContent = "กรุณากรอกชื่อ–นามสกุล ก่อนส่งคำถวายพระพร";
      if (nameInput) nameInput.focus();
      return;
    }

    const list = readBlessings();
    list.push({ msg, name, aff, at: new Date().toISOString() });
    try {
      localStorage.setItem(STORAGE_KEY, JSON.stringify(list));
    } catch {
      /* ignore storage quota errors in private mode */
    }
    syncBlessingCount();

    document.getElementById("doneQuote").textContent = `“${msg}”`;
    document.getElementById("doneSigner").textContent = `ลงนามโดย ${name} · ${aff}`;
    blessingForm.hidden = true;
    blessingDone.hidden = false;
    blessingForm.reset();
  });
}

/* ===== Schedule data (ร่าง จาก PDF) ===== */
const LK = "ลานคนเมือง", TW = "มทร.พระนคร ศูนย์เทเวศร์", CW = "ศูนย์โชติเวช ชั้น ๔";
const DAYS = [
  {
    date: "2027-03-31", d: "๓๑", m: "มี.ค.", w: "พุธ",
    items: [
      ["13:00", "14:00", "ลงทะเบียนผู้เข้าร่วมกิจกรรม (มทร.ละ ๑๐ คน)", TW],
      ["14:00", "16:30", "ประชุมชี้แจงกำหนดการและเกณฑ์การประกวด · รับ AD Card และเสื้อโครงการ", "ห้องกรมหลวง คณะครุศาสตร์อุตสาหกรรม"]
    ]
  },
  {
    date: "2027-04-01", d: "๑", m: "เม.ย.", w: "พฤหัสบดี",
    items: [
      ["09:00", "10:00", "พิธีเปิดโครงการสัมมนาเชิงปฏิบัติการฯ ๙ มทร.", CW],
      ["10:00", "12:00", "บรรยาย “บทบาทของการพัฒนานักศึกษาในยุคนวัตกรรมสร้างสรรค์”", CW],
      ["11:00", "16:00", "ซ้อมเสมือนจริง การแสดงศิลปวัฒนธรรมไทย ๙ ราชมงคล", LK],
      ["15:00", "16:30", "พิธีลงนามข้อตกลงความร่วมมือ (MOA) โดยนายกองค์การนักศึกษา ๙ มทร.", CW]
    ]
  },
  {
    date: "2027-04-02", d: "๒", m: "เม.ย.", w: "ศุกร์", hl: true,
    items: [
      ["08:30", "16:00", "ศึกษาดูงาน นิทรรศน์รัตนโกสินทร์ และพิพิธภัณฑสถานแห่งชาติ พระนคร", "เกาะรัตนโกสินทร์"],
      ["18:00", "18:30", "พิธีถวายพระพรชัยมงคล สมเด็จพระกนิษฐาธิราชเจ้า กรมสมเด็จพระเทพรัตนราชสุดาฯ", LK, 1],
      ["18:30", "19:00", "พิธีเปิดกิจกรรม ๙ ราชมงคลร่วมใจสืบสานวัฒนธรรมไทย ครั้งที่ ๑๗", LK, 1],
      ["19:00", "19:15", "พิธีส่งมอบคฑาวัฒนธรรมให้เจ้าภาพครั้งต่อไป มทร.ล้านนา", LK, 1],
      ["19:15", "21:30", "การแสดงศิลปวัฒนธรรมไทย ๙ ราชมงคล", LK, 1]
    ]
  },
  {
    date: "2027-04-03", d: "๓", m: "เม.ย.", w: "เสาร์", hl: true,
    items: [
      ["08:30", "12:00", "ฐานเรียนรู้นวัตกรรมและภูมิปัญญาไทย · Sleepy Spray · พิมพ์ลายผ้า · พัดบุหงารำไป · วุ้นดอกไม้", CW],
      ["18:00", "21:40", "ประกวดขับร้องเพลงลูกทุ่ง ประเภทบุคคล (ชาย – หญิง) และประกาศผล", LK, 1]
    ]
  },
  {
    date: "2027-04-04", d: "๔", m: "เม.ย.", w: "อาทิตย์", hl: true,
    items: [
      ["18:00", "21:30", "ประกวดขับร้องเพลงลูกทุ่ง ประเภททีม พร้อมหางเครื่อง", LK, 1],
      ["21:30", "22:00", "ประกาศผลและมอบถ้วยพระราชทาน", LK, 1]
    ]
  },
  {
    date: "2027-04-05", d: "๕", m: "เม.ย.", w: "จันทร์",
    items: [
      ["08:30", "12:00", "เดินทางกลับโดยสวัสดิภาพ", "—"]
    ]
  }
];

const pinSvg = '<svg><use href="#i-pin"/></svg>';
const daysEl = document.getElementById("days");
const panel = document.getElementById("panel");

function renderDay(i) {
  const day = DAYS[i];
  [...daysEl.children].forEach((b, k) => {
    b.setAttribute("aria-selected", k === i);
    b.tabIndex = k === i ? 0 : -1;
  });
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
            <span class="where">${pinSvg}${p}</span>
          </div>
        </li>
      `).join("")}
    </ol>
  `;
}

if (daysEl && panel) {
  DAYS.forEach((d, i) => {
    const b = document.createElement("button");
    b.className = "day" + (d.hl ? " hl" : "");
    b.setAttribute("role", "tab");
    b.setAttribute("aria-controls", "panel");
    b.innerHTML = `<span class="d">${d.d}</span><span class="w">${d.m} · ${d.w}</span>`;
    b.onclick = () => renderDay(i);
    b.onkeydown = e => {
      if (e.key === "ArrowRight" || e.key === "ArrowLeft") {
        const n = (i + (e.key === "ArrowRight" ? 1 : -1) + DAYS.length) % DAYS.length;
        renderDay(n);
        daysEl.children[n].focus();
      }
    };
    daysEl.appendChild(b);
  });
  const todayIdx = DAYS.findIndex(d => d.date === new Date().toLocaleDateString("en-CA", { timeZone: "Asia/Bangkok" }));
  renderDay(todayIdx >= 0 ? todayIdx : 2);
}

/* ===== 9 RMUT ===== */
const UNIS = [
  ["พระนคร", "กรุงเทพมหานคร", "host"],
  ["กรุงเทพ", "กรุงเทพมหานคร"],
  ["ตะวันออก", "ชลบุรี"],
  ["ธัญบุรี", "ปทุมธานี"],
  ["รัตนโกสินทร์", "นครปฐม"],
  ["สุวรรณภูมิ", "พระนครศรีอยุธยา"],
  ["ล้านนา", "เชียงใหม่", "next"],
  ["อีสาน", "นครราชสีมา"],
  ["ศรีวิชัย", "สงขลา"]
];
const unisEl = document.getElementById("unis");
if (unisEl) {
  unisEl.innerHTML = UNIS.map(([n, p, f], i) => `
    <div class="uni reveal ${f || ""}">
      <span class="n">${TH(i + 1)}</span>
      <span><b>มทร.${n}</b><small>${p}</small></span>
      ${f === "host" ? '<span class="pill">เจ้าภาพ</span>' : f === "next" ? '<span class="pill">เจ้าภาพครั้งถัดไป</span>' : ""}
    </div>
  `).join("");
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

// Support ?mockDate=2027-04-02T18:45:00+07:00 for QA testing
const mockParam = new URLSearchParams(location.search).get("mockDate");
const mockBase = mockParam ? new Date(mockParam.replace(/ /g, "+")) : null;
const mockStartReal = Date.now();
const getNow = () => (mockBase && !isNaN(mockBase))
  ? new Date(mockBase.getTime() + (Date.now() - mockStartReal))
  : new Date();

function tick() {
  if (!statusEl) return;
  const now = getNow();
  if (now >= start && now <= end) {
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
  $("cdD").textContent = TH(d);
  $("cdH").textContent = pad(h);
  $("cdM").textContent = pad(m);
  $("cdS").textContent = pad(s);
}
tick();
setInterval(tick, 1000);

/* ===== UI & Reveal ===== */
const header = document.querySelector(".site-header");
const mCta = document.getElementById("mobileCta");
addEventListener("scroll", () => {
  if (header) header.classList.toggle("scrolled", scrollY > 8);
  if (mCta) mCta.classList.toggle("show", scrollY > 600);
}, { passive: true });

const toggle = document.querySelector(".menu-toggle");
const menu = document.getElementById("menu");
if (toggle && menu) {
  toggle.onclick = () => {
    const o = menu.classList.toggle("open");
    toggle.setAttribute("aria-expanded", o);
  };
  menu.addEventListener("click", e => {
    if (e.target.tagName === "A") {
      menu.classList.remove("open");
      toggle.setAttribute("aria-expanded", false);
    }
  });
}

const io = new IntersectionObserver(es => es.forEach(e => {
  if (e.isIntersecting) {
    e.target.classList.add("in");
    io.unobserve(e.target);
  }
}), { rootMargin: "0px 0px -8% 0px" });
document.querySelectorAll(".reveal").forEach(el => io.observe(el));
