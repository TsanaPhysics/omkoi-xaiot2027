const menuToggle = document.querySelector(".menu-toggle");
const mainNav = document.querySelector(".main-nav");

menuToggle?.addEventListener("click", () => {
  if (!mainNav) return;
  const open = mainNav.classList.toggle("open");
  menuToggle.setAttribute("aria-expanded", String(open));
});

mainNav?.querySelectorAll("a").forEach((link) => {
  link.addEventListener("click", () => {
    mainNav.classList.remove("open");
    menuToggle?.setAttribute("aria-expanded", "false");
  });
});

// Live Clock
const clock = document.querySelector("#clock");
function updateClock() {
  if (!clock) return;
  clock.textContent = new Intl.DateTimeFormat("th-TH", {
    hour: "2-digit",
    minute: "2-digit",
    second: "2-digit",
  }).format(new Date());
}
if (clock) {
  updateClock();
  setInterval(updateClock, 1000);
}

// Upgraded GLOBE xAIoT Dashboard Simulator
const metricTemp = document.querySelector("#metric-temp") || document.querySelector("#temperature");
const metricHumidity = document.querySelector("#metric-humidity") || document.querySelector("#humidity");
const metricSoil = document.querySelector("#metric-soil") || document.querySelector("#soil");
const metricLight = document.querySelector("#metric-light");
const pumpToggle = document.querySelector("#pump-toggle");
const pumpStatus = document.querySelector("#pump-status");
const autoModeToggle = document.querySelector("#auto-mode-toggle");
const autoModeLabel = document.querySelector("#auto-mode-label");
const chartLine = document.querySelector("#soil-chart-line") || document.querySelector(".chart-line");
const chartArea = document.querySelector("#soil-chart-area") || document.querySelector(".chart-area");
const chartPointsGroup = document.querySelector(".chart-points");
const presetButtons = document.querySelectorAll("[data-preset]");

const weatherPresets = {
  morning: {
    label: "อากาศเย็นตอนเช้า",
    temp: 18.6,
    humidity: 78.4,
    soil: 68.0,
    light: 14200,
    history: [64, 65, 66, 67, 67.5, 68, 68],
  },
  noon: {
    label: "แดดจัด ดินแห้ง",
    temp: 32.4,
    humidity: 43.5,
    soil: 34.2,
    light: 58400,
    history: [62, 56, 51, 45, 40, 36, 34.2],
  },
  rain: {
    label: "ฝนตก ความชื้นสูง",
    temp: 21.2,
    humidity: 91.2,
    soil: 84.5,
    light: 6800,
    history: [66, 70, 74, 78, 81, 83, 84.5],
  },
};

const dashboardState = {
  temp: 24.8,
  humidity: 68.5,
  soil: 64.0,
  light: 26500,
  autoMode: autoModeToggle ? autoModeToggle.checked : false,
  pumpOn: pumpToggle ? pumpToggle.checked : false,
  history: [56, 59, 61, 58, 63, 62, 64],
};

function clamp(value, min, max) {
  return Math.min(max, Math.max(min, value));
}

function updatePumpUI() {
  if (pumpToggle) {
    pumpToggle.checked = dashboardState.pumpOn;
  }
  if (autoModeLabel) {
    autoModeLabel.textContent = dashboardState.autoMode ? "เปิดอัตโนมัติ" : "ควบคุมด้วยตนเอง (Manual)";
  }
  if (!pumpStatus) return;
  if (dashboardState.pumpOn) {
    pumpStatus.textContent = dashboardState.autoMode ? "กำลังทำงาน (อัตโนมัติ)" : "กำลังทำงาน";
    pumpStatus.style.color = "#79b276";
  } else {
    pumpStatus.textContent = dashboardState.autoMode ? "ปิดอยู่ (พร้อมอัตโนมัติ)" : "ปิดอยู่";
    pumpStatus.style.color = "";
  }
}

function renderSoilChart() {
  if (!chartLine || !chartArea) return;
  const xs = [40, 150, 255, 355, 465, 565, 680];
  const points = dashboardState.history.slice(-xs.length).map((val, idx) => {
    const x = xs[idx];
    const y = Math.round(190 - (clamp(val, 0, 100) / 100) * 160);
    return { x, y };
  });
  if (points.length < 2) return;

  let linePath = `M${points[0].x} ${points[0].y}`;
  for (let i = 1; i < points.length; i += 1) {
    const prev = points[i - 1];
    const curr = points[i];
    const cx = Math.round((prev.x + curr.x) / 2);
    linePath += ` C${cx} ${prev.y} ${cx} ${curr.y} ${curr.x} ${curr.y}`;
  }
  const areaPath = `${linePath} L${points[points.length - 1].x} 190 L${points[0].x} 190Z`;

  chartLine.setAttribute("d", linePath);
  chartArea.setAttribute("d", areaPath);

  if (chartPointsGroup) {
    const circles = chartPointsGroup.querySelectorAll("circle");
    if (circles.length === points.length) {
      points.forEach((pt, idx) => {
        circles[idx].setAttribute("cx", String(pt.x));
        circles[idx].setAttribute("cy", String(pt.y));
      });
    }
  }
}

function renderDashboard() {
  if (metricTemp) metricTemp.textContent = `${dashboardState.temp.toFixed(1)}°C`;
  if (metricHumidity) metricHumidity.textContent = `${dashboardState.humidity.toFixed(1)}%`;
  if (metricSoil) metricSoil.textContent = `${dashboardState.soil.toFixed(1)}%`;
  if (metricLight) metricLight.textContent = `${Math.round(dashboardState.light).toLocaleString("th-TH")} lx`;
  updatePumpUI();
  renderSoilChart();
}

function evaluateAutoIrrigation() {
  if (!dashboardState.autoMode) return;
  if (dashboardState.soil < 45) {
    dashboardState.pumpOn = true;
  } else if (dashboardState.soil >= 58) {
    dashboardState.pumpOn = false;
  }
}

if (metricTemp || metricSoil || pumpToggle) {
  presetButtons.forEach((button) => {
    button.addEventListener("click", () => {
      const preset = weatherPresets[button.dataset.preset];
      if (!preset) return;
      presetButtons.forEach((btn) => {
        const active = btn === button;
        btn.classList.toggle("is-active", active);
        btn.setAttribute("aria-pressed", String(active));
      });
      dashboardState.temp = preset.temp;
      dashboardState.humidity = preset.humidity;
      dashboardState.soil = preset.soil;
      dashboardState.light = preset.light;
      dashboardState.history = [...preset.history];
      evaluateAutoIrrigation();
      renderDashboard();
    });
  });

  autoModeToggle?.addEventListener("change", () => {
    dashboardState.autoMode = autoModeToggle.checked;
    evaluateAutoIrrigation();
    renderDashboard();
  });

  pumpToggle?.addEventListener("change", () => {
    dashboardState.pumpOn = pumpToggle.checked;
    if (autoModeToggle && dashboardState.autoMode) {
      dashboardState.autoMode = false;
      autoModeToggle.checked = false;
    }
    updatePumpUI();
  });

  renderDashboard();

  window.setInterval(() => {
    const jitter = (amount) => (Math.random() - 0.5) * amount;
    dashboardState.temp = clamp(dashboardState.temp + jitter(0.4), 14, 40);
    dashboardState.humidity = clamp(dashboardState.humidity + jitter(1.0), 25, 98);
    dashboardState.light = clamp(dashboardState.light + jitter(800), 1000, 75000);

    const soilDelta = dashboardState.pumpOn ? 1.8 : -0.5;
    dashboardState.soil = clamp(dashboardState.soil + soilDelta + jitter(0.3), 18, 92);
    evaluateAutoIrrigation();

    dashboardState.history.push(Number(dashboardState.soil.toFixed(1)));
    if (dashboardState.history.length > 7) {
      dashboardState.history.shift();
    }
    renderDashboard();
  }, 2500);
}

// Live Schedule Tracker (2027-01-31)
const scheduleItems = document.querySelectorAll(".schedule-item[data-start][data-end]");
const scheduleStatus = document.querySelector("#schedule-status");

function updateScheduleTracker() {
  if (scheduleItems.length === 0) return;
  const now = Date.now();
  let activeTitle = null;
  let firstStart = Infinity;
  let lastEnd = -Infinity;

  scheduleItems.forEach((item) => {
    const startMs = Date.parse(item.dataset.start);
    const endMs = Date.parse(item.dataset.end);
    if (Number.isNaN(startMs) || Number.isNaN(endMs)) return;

    firstStart = Math.min(firstStart, startMs);
    lastEnd = Math.max(lastEnd, endMs);

    const isLive = now >= startMs && now < endMs;
    const isPast = now >= endMs;
    item.classList.toggle("is-live", isLive);
    item.classList.toggle("is-past", isPast);

    let pill = item.querySelector(".schedule-live-pill");
    if (isLive) {
      activeTitle = item.querySelector("h3")?.textContent?.trim() || "กำลังดำเนินการ";
      if (!pill) {
        pill = document.createElement("span");
        pill.className = "schedule-live-pill";
        pill.textContent = "LIVE NOW";
        item.querySelector("h3")?.append(" ", pill);
      }
    } else if (pill) {
      pill.remove();
    }
  });

  if (!scheduleStatus) return;
  scheduleStatus.classList.remove("is-live", "is-upcoming", "is-done");
  if (activeTitle) {
    scheduleStatus.classList.add("is-live");
    scheduleStatus.textContent = `กำลังดำเนินการ: ${activeTitle}`;
  } else if (now < firstStart) {
    scheduleStatus.classList.add("is-upcoming");
    scheduleStatus.textContent = "กำหนดจัดอบรม · วันอาทิตย์ที่ 31 มกราคม พ.ศ. 2570 (08.00–16.00 น.)";
  } else if (now >= lastEnd) {
    scheduleStatus.classList.add("is-done");
    scheduleStatus.textContent = "เสร็จสิ้นการอบรมแล้ว · 31 มกราคม พ.ศ. 2570";
  } else {
    scheduleStatus.classList.add("is-upcoming");
    scheduleStatus.textContent = "ช่วงพักระหว่างกิจกรรม · 31 มกราคม พ.ศ. 2570";
  }
}

if (scheduleItems.length > 0) {
  updateScheduleTracker();
  window.setInterval(updateScheduleTracker, 60000);
}

// Station Modal Content (Official Omkoi 4 Stations)
const stationContent = {
  1: {
    title: "ฐานที่ 1 — ส่วนประกอบและการติดตั้งระบบสมาร์ทฟาร์มในโรงเรือน",
    description: "วิทยากร: ผศ.อรรถกร คำฉัตร, ผศ.ดร.ชีวะ ทัศนา · สำรวจโครงสร้างโรงเรือน ส่วนประกอบหลักของระบบสมาร์ทฟาร์ม และการติดตั้งอุปกรณ์เซนเซอร์ให้สัมพันธ์กับการเจริญเติบโตของพืช",
    items: [
      "รู้จักส่วนประกอบหลักของระบบสมาร์ทฟาร์มในโรงเรือน",
      "ฝึกติดตั้งและตรวจสอบจุดเชื่อมต่ออุปกรณ์เซนเซอร์อย่างปลอดภัย",
      "เชื่อมโยงสภาพแวดล้อมในโรงเรือนกับการเจริญเติบโตของพืช",
    ],
  },
  2: {
    title: "ฐานที่ 2 — การตรวจวัดสิ่งแวดล้อมตามแนวทาง GLOBE ภายใต้การเปลี่ยนแปลงสภาพภูมิอากาศ",
    description: "วิทยากร: ผศ.ดร.ณมนรัก คำฉัตร, ผศ.ดร.จิรภัทร จันทมาลี · ฝึกตรวจวัดและบันทึกข้อมูลสิ่งแวดล้อมตามแนวทาง GLOBE เพื่อวิเคราะห์ความเปลี่ยนแปลงของสภาพอากาศในพื้นที่อมก๋อย",
    items: [
      "ตรวจวัดอุณหภูมิ ความชื้นอากาศ และความชื้นดินตามมาตรฐาน GLOBE",
      "บันทึกข้อมูลสิ่งแวดล้อมอย่างเป็นระบบและตรวจสอบความถูกต้อง",
      "เชื่อมโยงผลการตรวจวัดกับการเปลี่ยนแปลงสภาพภูมิอากาศในท้องถิ่น",
    ],
  },
  3: {
    title: "ฐานที่ 3 — การควบคุมสภาพแวดล้อมและระบบน้ำในโรงเรือน",
    description: "วิทยากร: ผศ.อรรถกร คำฉัตร, ผศ.ดร.ณมนรัก คำฉัตร · ทดลองกำหนดเกณฑ์ควบคุมสภาพแวดล้อมและระบบให้น้ำในโรงเรือน เพื่อจัดการน้ำและสภาพอากาศให้เหมาะกับพืช",
    items: [
      "กำหนดเกณฑ์ความชื้นดินและเงื่อนไขการควบคุมระบบน้ำ",
      "สังเกตการทำงานของระบบควบคุมสภาพแวดล้อมและสถานะปั๊มน้ำ",
      "วิเคราะห์ผลกระทบของการตั้งค่าเกณฑ์ควบคุมต่อการใช้น้ำและพืช",
    ],
  },
  4: {
    title: "ฐานที่ 4 — GLOBE xAIoT จากข้อมูลเซนเซอร์สู่แดชบอร์ดและปัญญาประดิษฐ์",
    description: "วิทยากร: ผศ.ดร.ชีวะ ทัศนา, ผศ.ดร.จิรภัทร จันทมาลี · ติดตามเส้นทางข้อมูลจากเซนเซอร์สู่แดชบอร์ดและการวิเคราะห์ด้วยปัญญาประดิษฐ์เพื่อสนับสนุนการตัดสินใจ",
    items: [
      "ติดตามเส้นทางข้อมูลจากเซนเซอร์ GLOBE สู่แดชบอร์ดแบบเรียลไทม์",
      "เรียนรู้บทบาทของ AIoT และปัญญาประดิษฐ์ในการวิเคราะห์แนวโน้ม",
      "อธิบายเหตุผลและข้อจำกัดเบื้องหลังคำแนะนำของระบบอัจฉริยะ",
    ],
  },
};

const dialog = document.querySelector("#station-dialog");
const dialogNumber = document.querySelector("#dialog-number");
const dialogTitle = document.querySelector("#dialog-title");
const dialogDescription = document.querySelector("#dialog-description");
const dialogList = document.querySelector("#dialog-list");

document.querySelectorAll("[data-station]").forEach((button) => {
  button.addEventListener("click", () => {
    const station = stationContent[button.dataset.station];
    if (!station || !dialog || !dialogNumber || !dialogTitle || !dialogDescription || !dialogList) return;
    dialogNumber.textContent = String(button.dataset.station).padStart(2, "0");
    dialogTitle.textContent = station.title;
    dialogDescription.textContent = station.description;
    dialogList.replaceChildren(...station.items.map((item) => {
      const li = document.createElement("li");
      li.textContent = item;
      return li;
    }));
    dialog.showModal();
  });
});

dialog?.querySelector(".dialog-close")?.addEventListener("click", () => dialog.close());
dialog?.addEventListener("click", (event) => {
  if (event.target === dialog) dialog.close();
});

// Subtle Scroll Reveal (respecting prefers-reduced-motion)
const prefersReducedMotion = window.matchMedia("(prefers-reduced-motion: reduce)").matches;
const revealTargets = document.querySelectorAll(".station-card, .speaker-card, .learning-card, .schedule-item");

if (!prefersReducedMotion && "IntersectionObserver" in window && revealTargets.length > 0) {
  const observer = new IntersectionObserver(
    (entries) => {
      entries.forEach((entry) => {
        if (entry.isIntersecting) {
          entry.target.classList.add("is-visible");
          observer.unobserve(entry.target);
        }
      });
    },
    { threshold: 0.12, rootMargin: "0px 0px -24px 0px" }
  );

  revealTargets.forEach((el) => {
    el.classList.add("reveal-ready");
    observer.observe(el);
  });
}

document.querySelector("#print-guide")?.addEventListener("click", () => window.print());

const toast = document.querySelector("#toast");
document.querySelector("#copy-link")?.addEventListener("click", async () => {
  let message = "คัดลอกลิงก์แล้ว";
  try {
    await navigator.clipboard.writeText(window.location.href);
  } catch {
    message = "คัดลอกไม่ได้ กรุณาคัดลอกจากแถบที่อยู่";
  }
  if (!toast) return;
  toast.textContent = message;
  toast.classList.add("show");
  window.setTimeout(() => toast.classList.remove("show"), 1800);
});
