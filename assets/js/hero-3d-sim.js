(function () {
  'use strict';

  const stage = document.getElementById('hero-sim-stage');
  if (!stage) return;

  const canvas = document.getElementById('hero-3d-canvas');
  const ctx = canvas ? canvas.getContext('2d') : null;
  const origScene = document.getElementById('hero-original-scene');
  const dragHint = document.getElementById('sim-drag-hint');
  const dashPanel = document.getElementById('hero-live-dash');
  const tabButtons = Array.from(stage.querySelectorAll('[data-sim-slide]'));
  const prevBtn = stage.querySelector('[data-sim-prev]');
  const nextBtn = stage.querySelector('[data-sim-next]');
  const autoBtn = stage.querySelector('[data-sim-autoplay]');
  const titleEl = document.getElementById('sim-slide-title');
  const badgeEl = document.getElementById('sim-slide-badge');
  const descEl = document.getElementById('sim-slide-desc');
  const ctrlWrap = document.getElementById('sim-slide-controls');
  const hudWrap = document.getElementById('sim-slide-hud');
  const linkEl = document.getElementById('sim-slide-link');

  const SLIDES = [
    {
      id: 0,
      badge: 'ภาพรวม · GLOBE xAIoT',
      title: 'ภาพรวมฟาร์มอัจฉริยะ GLOBE LEQs xAIoT',
      desc: 'เชื่อมโยงเซนเซอร์โรงเรือน การตรวจวัดสิ่งแวดล้อม GLOBE และปัญญาประดิษฐ์สำหรับโรงเรียนอมก๋อยวิทยาคม',
      href: '#stations',
      linkText: 'สำรวจทั้ง 4 ฐานปฏิบัติการ →',
    },
    {
      id: 1,
      badge: '3D SIMULATOR · ฐานที่ 1',
      title: 'ติดตั้งสมาร์ทฟาร์ม & ความปลอดภัย AC 220V',
      desc: 'ลากหมุนดูตู้ควบคุมปั๊มน้ำ Contactor S-T12 แยกวงจรจากบอร์ด ESP32 HandySense',
      href: 'pages/diagnostics.php',
      linkText: 'เปิดฐานที่ 1 & ตรวจระบบเดิม →',
    },
    {
      id: 2,
      badge: '3D SIMULATOR · ฐานที่ 2',
      title: 'ตรวจวัดสิ่งแวดล้อม GLOBE & คำนวณค่า VPD',
      desc: 'จำลองหมอกพื้นที่สูงอมก๋อย อุณหภูมิ และความชื้นสัมพัทธ์ พร้อมคำนวณ VPD แบบเรียลไทม์',
      href: 'pages/materials.php?station=2',
      linkText: 'ดูคู่มือฐานที่ 2 (GLOBE) →',
    },
    {
      id: 3,
      badge: '3D SIMULATOR · ฐานที่ 3',
      title: 'ควบคุมระบบน้ำ & วาล์วไฟฟ้า BV2012-32',
      desc: 'จำลองตรรกะ Hysteresis (40%–70%) เปิดวาล์วก่อนปั๊ม พร้อมละอองน้ำ 3 มิติในโรงเรือน',
      href: 'pages/coding.php',
      linkText: 'ทดลองตรรกะฐานที่ 3 →',
    },
    {
      id: 4,
      badge: '3D SIMULATOR · ฐานที่ 4',
      title: 'GLOBE xAIoT Data Pipeline & Edge AI',
      desc: 'จำลองเส้นทางข้อมูล 3 มิติจากเซนเซอร์สู่โครงข่ายประสาทเทียมและคำแนะนำ Human-in-the-Loop',
      href: 'pages/project.php',
      linkText: 'ออกแบบโครงงานฐานที่ 4 →',
    },
    {
      id: 5,
      badge: 'LIVE DASHBOARD · OMKOI-GH01',
      title: 'แดชบอร์ดสมาร์ทฟาร์มโรงเรียนอมก๋อยวิทยาคม',
      desc: 'ค่าเซนเซอร์สด VPD 4 ระดับ และสถานะรีเลย์ 4 ช่องจากโรงเรือนจริง',
      href: 'smartfarm/index.php',
      linkText: 'เปิดศูนย์ควบคุมฟาร์มจริง ↗',
    },
  ];

  // Interactive simulation state
  const state = {
    slide: 0,
    autoplay: true,
    yaw: 0.58,
    pitch: 0.42,
    dragging: false,
    lastX: 0,
    lastY: 0,
    time: 0,
    // Slide 1
    breakerOn: true,
    contactorOn: true,
    // Slide 2
    temp: 22.4,
    rh: 78,
    // Slide 3
    soil: 36,
    valveOpen: true,
    pumpOn: true,
    // Slide 4
    aiPulse: true,
    // Slide 5 live telemetry
    live: {
      source: 'กำลังเชื่อมต่อ...',
      temp: 26.2,
      rh: 66.8,
      soil: 57.6,
      light: 28.4,
      vpd: 1.13,
      relays: [
        { name: 'ปั๊มน้ำหลัก', mode: 'AUTO', on: false },
        { name: 'วาล์วโซน 1', mode: 'AUTO', on: false },
        { name: 'วาล์วโซน 2', mode: 'TIMER', on: false },
        { name: 'พัดลม/พ่นหมอก', mode: 'AUTO', on: true },
      ],
      history: [21.1, 22.8, 24.6, 25.5, 26.9, 27.2, 26.8, 26.2],
    },
  };

  function calcVPD(t, rh) {
    const es = 0.6108 * Math.exp((17.27 * t) / (t + 237.3));
    return Math.max(0, es * (1 - rh / 100));
  }

  function vpdLabel(vpd) {
    if (vpd < 0.4) return { text: 'ชื้นจัด (เสี่ยงเชื้อรา)', cls: 'is-warn' };
    if (vpd <= 1.2) return { text: 'เหมาะสมต่อการเติบโต', cls: 'is-ok' };
    if (vpd <= 1.6) return { text: 'ค่อนข้างแห้ง', cls: 'is-warn' };
    return { text: 'แห้งจัด (เครียดน้ำ)', cls: 'is-alert' };
  }

  // --- 3D Projection Math ---
  function project(x, y, z, w, h, scale) {
    const cy = Math.cos(state.yaw);
    const sy = Math.sin(state.yaw);
    const cp = Math.cos(state.pitch);
    const sp = Math.sin(state.pitch);

    const x1 = x * cy - z * sy;
    const z1 = x * sy + z * cy;
    const y2 = y * cp - z1 * sp;
    const z2 = y * sp + z1 * cp;

    const fov = 6.2;
    const persp = fov / (fov + z2 + 3.2);
    return {
      x: w * 0.5 + x1 * scale * persp,
      y: h * 0.56 - y2 * scale * persp,
      z: z2,
      s: persp,
    };
  }

  function drawPoly(pts, fill, stroke, lineWidth) {
    if (!ctx) return;
    ctx.beginPath();
    ctx.moveTo(pts[0].x, pts[0].y);
    for (let i = 1; i < pts.length; i++) ctx.lineTo(pts[i].x, pts[i].y);
    ctx.closePath();
    if (fill) {
      ctx.fillStyle = fill;
      ctx.fill();
    }
    if (stroke) {
      ctx.strokeStyle = stroke;
      ctx.lineWidth = lineWidth || 1;
      ctx.stroke();
    }
  }

  function drawBox3D(cx, cy, cz, dx, dy, dz, colors, w, h, sc) {
    const hx = dx / 2, hy = dy / 2, hz = dz / 2;
    const v = [
      project(cx - hx, cy - hy, cz - hz, w, h, sc), // 0
      project(cx + hx, cy - hy, cz - hz, w, h, sc), // 1
      project(cx + hx, cy + hy, cz - hz, w, h, sc), // 2
      project(cx - hx, cy + hy, cz - hz, w, h, sc), // 3
      project(cx - hx, cy - hy, cz + hz, w, h, sc), // 4
      project(cx + hx, cy - hy, cz + hz, w, h, sc), // 5
      project(cx + hx, cy + hy, cz + hz, w, h, sc), // 6
      project(cx - hx, cy + hy, cz + hz, w, h, sc), // 7
    ];
    const faces = [
      { idx: [3, 2, 6, 7], col: colors.top },
      { idx: [4, 5, 6, 7], col: colors.front },
      { idx: [0, 1, 2, 3], col: colors.back || colors.front },
      { idx: [1, 5, 6, 2], col: colors.side },
      { idx: [0, 4, 7, 3], col: colors.side },
    ];
    faces.forEach((f) => {
      f.zAvg = f.idx.reduce((a, i) => a + v[i].z, 0) / 4;
    });
    faces.sort((a, b) => b.zAvg - a.zAvg);
    faces.forEach((f) => {
      drawPoly(f.idx.map((i) => v[i]), f.col, colors.stroke || 'rgba(15,41,32,0.18)', 1);
    });
  }

  function drawGreenhouseFrame(w, h, sc, tint) {
    // Ground platform
    drawBox3D(0, -0.58, 0, 3.8, 0.14, 2.7, {
      top: '#d7e8cf', front: '#8eb388', side: '#7aa075', stroke: 'rgba(22,53,43,0.18)',
    }, w, h, sc);

    // 2 raised vegetable beds
    [-0.95, 0.95].forEach((bx) => {
      drawBox3D(bx, -0.4, 0, 1.05, 0.24, 2.15, {
        top: '#5c4632', front: '#9c8369', side: '#826b53',
      }, w, h, sc);
      // 3D stylized plants along each bed
      for (let pz = -0.8; pz <= 0.85; pz += 0.42) {
        const p = project(bx, -0.22, pz, w, h, sc);
        const r = 10 * p.s;
        ctx.fillStyle = '#1f7a53';
        ctx.beginPath();
        ctx.arc(p.x, p.y, r, 0, Math.PI * 2);
        ctx.fill();
        ctx.fillStyle = '#52b788';
        ctx.beginPath();
        ctx.arc(p.x - r * 0.25, p.y - r * 0.25, r * 0.55, 0, Math.PI * 2);
        ctx.fill();
      }
    });

    // Arched greenhouse ribs (4 arches)
    ctx.strokeStyle = tint || 'rgba(29,107,79,0.52)';
    ctx.lineWidth = 1.6;
    const zPos = [-1.25, -0.42, 0.42, 1.25];
    const archPts = [];
    zPos.forEach((z) => {
      ctx.beginPath();
      const row = [];
      for (let i = 0; i <= 12; i++) {
        const ang = Math.PI * (1 - i / 12);
        const ax = Math.cos(ang) * 1.82;
        const ay = -0.45 + Math.sin(ang) * 1.55;
        const pt = project(ax, ay, z, w, h, sc);
        row.push(pt);
        if (i === 0) ctx.moveTo(pt.x, pt.y);
        else ctx.lineTo(pt.x, pt.y);
      }
      archPts.push(row);
      ctx.stroke();
    });

    // Longitudinal purlins
    [0, 3, 6, 9, 12].forEach((k) => {
      ctx.beginPath();
      archPts.forEach((row, idx) => {
        if (idx === 0) ctx.moveTo(row[k].x, row[k].y);
        else ctx.lineTo(row[k].x, row[k].y);
      });
      ctx.stroke();
    });
  }

  function renderSlide1(w, h, sc) {
    drawGreenhouseFrame(w, h, sc, 'rgba(29,107,79,0.38)');
    // AC 220V Pump Cabinet (left)
    drawBox3D(-1.15, 0.28, 0.35, 0.72, 0.92, 0.42, {
      top: '#e2e8f0', front: '#cbd5e1', side: '#94a3b8', stroke: '#334155',
    }, w, h, sc);
    // ESP32 HandySense Box (right)
    drawBox3D(1.1, 0.2, 0.35, 0.68, 0.62, 0.32, {
      top: '#d1fae5', front: '#10b981', side: '#059669', stroke: '#064e3b',
    }, w, h, sc);

    // Animated signal / power flow cable
    const pEsp = project(0.75, 0.22, 0.35, w, h, sc);
    const pCab = project(-0.78, 0.28, 0.35, w, h, sc);
    ctx.strokeStyle = state.breakerOn && state.contactorOn ? '#f59e0b' : '#94a3b8';
    ctx.lineWidth = 3;
    ctx.beginPath();
    ctx.moveTo(pEsp.x, pEsp.y);
    ctx.lineTo(pCab.x, pCab.y);
    ctx.stroke();

    // Moving electrons / signal packets
    if (state.breakerOn) {
      for (let i = 0; i < 4; i++) {
        const t = ((state.time * 0.7 + i * 0.25) % 1);
        const px = pEsp.x + (pCab.x - pEsp.x) * t;
        const py = pEsp.y + (pCab.y - pEsp.y) * t;
        ctx.fillStyle = state.contactorOn ? '#fbbf24' : '#38bdf8';
        ctx.beginPath();
        ctx.arc(px, py, 4.5, 0, Math.PI * 2);
        ctx.fill();
      }
    }

    // LED indicators
    const led1 = project(-1.15, 0.52, 0.58, w, h, sc);
    ctx.fillStyle = state.breakerOn ? '#22c55e' : '#ef4444';
    ctx.beginPath();
    ctx.arc(led1.x, led1.y, 5, 0, Math.PI * 2);
    ctx.fill();

    const led2 = project(1.1, 0.32, 0.53, w, h, sc);
    ctx.fillStyle = (Math.sin(state.time * 6) > 0) ? '#38bdf8' : '#0284c7';
    ctx.beginPath();
    ctx.arc(led2.x, led2.y, 4.5, 0, Math.PI * 2);
    ctx.fill();
  }

  function renderSlide2(w, h, sc) {
    drawGreenhouseFrame(w, h, sc, 'rgba(2,132,199,0.45)');
    // Center GLOBE Sensor Mast
    drawBox3D(0, 0.15, 0, 0.1, 1.35, 0.1, {
      top: '#e2e8f0', front: '#cbd5e1', side: '#94a3b8',
    }, w, h, sc);
    drawBox3D(0, 0.85, 0, 0.42, 0.34, 0.42, {
      top: '#ffffff', front: '#e0f2fe', side: '#bae6fd', stroke: '#0284c7',
    }, w, h, sc);

    // Highland mist particles scaled by RH
    const mistCount = Math.round((state.rh - 35) * 0.55);
    ctx.fillStyle = 'rgba(255, 255, 255, 0.55)';
    for (let i = 0; i < Math.max(4, mistCount); i++) {
      const mx = Math.sin(state.time * 0.5 + i * 1.9) * 1.5;
      const my = -0.1 + ((i * 0.17 + state.time * 0.18) % 1.15);
      const mz = Math.cos(state.time * 0.4 + i * 2.3) * 1.0;
      const p = project(mx, my, mz, w, h, sc);
      ctx.beginPath();
      ctx.arc(p.x, p.y, (4 + (i % 4)) * p.s, 0, Math.PI * 2);
      ctx.fill();
    }

    // Floating VPD Aura Ring around sensor head
    const vpd = calcVPD(state.temp, state.rh);
    const ringCol = vpd < 0.4 ? '#38bdf8' : (vpd <= 1.2 ? '#10b981' : '#f59e0b');
    const c = project(0, 0.85, 0, w, h, sc);
    ctx.strokeStyle = ringCol;
    ctx.lineWidth = 2.2;
    ctx.beginPath();
    ctx.arc(c.x, c.y, (26 + Math.sin(state.time * 3) * 4) * c.s, 0, Math.PI * 2);
    ctx.stroke();
  }

  function renderSlide3(w, h, sc) {
    drawGreenhouseFrame(w, h, sc, 'rgba(29,107,79,0.45)');
    // Motorized Ball Valve BV2012-32 in center aisle
    drawBox3D(0, -0.22, 0.85, 0.46, 0.44, 0.36, {
      top: '#fde68a', front: '#f59e0b', side: '#d97706', stroke: '#78350f',
    }, w, h, sc);

    // Overhead sprinkler pipe
    const pL = project(-0.95, 0.65, -0.9, w, h, sc);
    const pR = project(-0.95, 0.65, 0.9, w, h, sc);
    const pL2 = project(0.95, 0.65, -0.9, w, h, sc);
    const pR2 = project(0.95, 0.65, 0.9, w, h, sc);
    ctx.strokeStyle = '#0284c7';
    ctx.lineWidth = 3;
    ctx.beginPath();
    ctx.moveTo(pL.x, pL.y); ctx.lineTo(pR.x, pR.y);
    ctx.moveTo(pL2.x, pL2.y); ctx.lineTo(pR2.x, pR2.y);
    ctx.stroke();

    // Animated 3D water spray droplets when pump & valve are active
    if (state.pumpOn && state.valveOpen) {
      ctx.fillStyle = 'rgba(14, 165, 233, 0.78)';
      for (let i = 0; i < 28; i++) {
        const bx = (i % 2 === 0) ? -0.95 : 0.95;
        const dropPhase = (state.time * 1.8 + i * 0.19) % 1;
        const dx = bx + Math.sin(i * 3.1) * 0.35 * dropPhase;
        const dy = 0.62 - dropPhase * 0.92;
        const dz = -0.8 + ((i * 0.37) % 1.6);
        const pt = project(dx, dy, dz, w, h, sc);
        ctx.beginPath();
        ctx.arc(pt.x, pt.y, 2.8 * pt.s, 0, Math.PI * 2);
        ctx.fill();
      }
    }
  }

  function renderSlide4(w, h, sc) {
    drawGreenhouseFrame(w, h, sc, 'rgba(139,92,246,0.34)');
    // 3D Floating Neural Network / AIoT Pipeline nodes
    const layers = [
      [{ x: -1.35, y: 0.4, z: -0.3 }, { x: -1.35, y: 0.0, z: 0.3 }],
      [{ x: -0.25, y: 0.65, z: -0.4 }, { x: -0.25, y: 0.2, z: 0.0 }, { x: -0.25, y: -0.15, z: 0.45 }],
      [{ x: 0.85, y: 0.45, z: -0.25 }, { x: 0.85, y: 0.0, z: 0.25 }],
      [{ x: 1.55, y: 0.25, z: 0.0 }],
    ];
    const projLayers = layers.map((ly) => ly.map((n) => project(n.x, n.y, n.z, w, h, sc)));

    // Synapses + moving data packets
    for (let l = 0; l < projLayers.length - 1; l++) {
      projLayers[l].forEach((a, ai) => {
        projLayers[l + 1].forEach((b, bi) => {
          ctx.strokeStyle = 'rgba(14, 165, 233, 0.35)';
          ctx.lineWidth = 1.4;
          ctx.beginPath();
          ctx.moveTo(a.x, a.y);
          ctx.lineTo(b.x, b.y);
          ctx.stroke();

          if (state.aiPulse) {
            const t = (state.time * 0.9 + (ai + bi + l) * 0.23) % 1;
            const px = a.x + (b.x - a.x) * t;
            const py = a.y + (b.y - a.y) * t;
            ctx.fillStyle = '#38bdf8';
            ctx.beginPath();
            ctx.arc(px, py, 3, 0, Math.PI * 2);
            ctx.fill();
          }
        });
      });
    }

    // Draw Nodes
    const layerCols = ['#10b981', '#0ea5e9', '#8b5cf6', '#f59e0b'];
    projLayers.forEach((ly, li) => {
      ly.forEach((pt) => {
        ctx.fillStyle = layerCols[li];
        ctx.beginPath();
        ctx.arc(pt.x, pt.y, 9 * pt.s, 0, Math.PI * 2);
        ctx.fill();
        ctx.strokeStyle = '#ffffff';
        ctx.lineWidth = 2;
        ctx.stroke();
      });
    });
  }

  function renderControlsAndHud() {
    const s = SLIDES[state.slide];
    if (badgeEl) badgeEl.textContent = s.badge;
    if (titleEl) titleEl.textContent = s.title;
    if (descEl) descEl.textContent = s.desc;
    if (linkEl) {
      linkEl.href = s.href;
      linkEl.textContent = s.linkText;
    }

    tabButtons.forEach((btn, idx) => {
      btn.classList.toggle('is-active', idx === state.slide);
      btn.setAttribute('aria-selected', idx === state.slide ? 'true' : 'false');
    });

    const isOrig = (state.slide === 0);
    const isDash = (state.slide === 5);
    const is3D = (state.slide >= 1 && state.slide <= 4);
    if (origScene) origScene.hidden = !isOrig;
    if (canvas) canvas.style.display = is3D ? 'block' : 'none';
    if (dashPanel) dashPanel.hidden = !isDash;
    if (dragHint) dragHint.hidden = !is3D;

    if (!ctrlWrap || !hudWrap) return;

    if (state.slide === 0) {
      ctrlWrap.innerHTML =
        `<button type="button" class="sim-chip-btn is-on" id="sim-jump-3d">🧊 เริ่มจำลอง 3D ฐานที่ 1 →</button>` +
        `<button type="button" class="sim-chip-btn" id="sim-jump-live">📊 ดูแดชบอร์ดฟาร์มสด</button>`;
      hudWrap.innerHTML =
        `<span>สถานะระบบ: <strong>ปกติ · ดินเหมาะสม</strong></span>` +
        `<span>กิจกรรมทั้งหมด: <strong>4 ฐาน 3D + ฟาร์มสด</strong></span>`;
      document.getElementById('sim-jump-3d').onclick = () => { state.autoplay = false; updateAutoBtn(); goToSlide(1); };
      document.getElementById('sim-jump-live').onclick = () => { state.autoplay = false; updateAutoBtn(); goToSlide(5); };
    } else if (state.slide === 1) {
      ctrlWrap.innerHTML =
        `<button type="button" class="sim-chip-btn ${state.breakerOn ? 'is-on' : ''}" id="sim-toggle-breaker">เบรกเกอร์ AC 220V: ${state.breakerOn ? 'ON' : 'OFF'}</button>` +
        `<button type="button" class="sim-chip-btn ${state.contactorOn ? 'is-on' : ''}" id="sim-toggle-contactor">Contactor S-T12: ${state.contactorOn ? 'ON' : 'OFF'}</button>`;
      hudWrap.innerHTML =
        `<span>กำลังปั๊ม: <strong>750W (4.26A)</strong></span>` +
        `<span>แยกวงจร: <strong>${state.breakerOn ? 'ปลอดภัย (Opto-Isolated)' : 'ตัดไฟซ่อมบำรุง'}</strong></span>`;
      document.getElementById('sim-toggle-breaker').onclick = () => {
        state.breakerOn = !state.breakerOn;
        if (!state.breakerOn) state.contactorOn = false;
        renderControlsAndHud();
      };
      document.getElementById('sim-toggle-contactor').onclick = () => {
        if (!state.breakerOn) state.breakerOn = true;
        state.contactorOn = !state.contactorOn;
        renderControlsAndHud();
      };
    } else if (state.slide === 2) {
      const vpd = calcVPD(state.temp, state.rh);
      const lbl = vpdLabel(vpd);
      ctrlWrap.innerHTML =
        `<label class="sim-slider-lbl">อุณหภูมิ <strong>${state.temp.toFixed(1)}°C</strong><input type="range" id="sim-temp-rng" min="14" max="34" step="0.5" value="${state.temp}"></label>` +
        `<label class="sim-slider-lbl">ความชื้น <strong>${state.rh}%</strong><input type="range" id="sim-rh-rng" min="40" max="95" step="1" value="${state.rh}"></label>`;
      hudWrap.innerHTML =
        `<span>ค่า VPD: <strong>${vpd.toFixed(2)} kPa</strong></span>` +
        `<span class="sim-status-tag ${lbl.cls}">${lbl.text}</span>`;
      document.getElementById('sim-temp-rng').oninput = (e) => { state.temp = parseFloat(e.target.value); renderControlsAndHud(); };
      document.getElementById('sim-rh-rng').oninput = (e) => { state.rh = parseInt(e.target.value, 10); renderControlsAndHud(); };
    } else if (state.slide === 3) {
      ctrlWrap.innerHTML =
        `<label class="sim-slider-lbl">ความชื้นดิน <strong>${state.soil}%</strong><input type="range" id="sim-soil-rng" min="20" max="85" step="1" value="${state.soil}"></label>` +
        `<button type="button" class="sim-chip-btn ${state.valveOpen ? 'is-on' : ''}" id="sim-toggle-valve">วาล์ว BV2012: ${state.valveOpen ? 'เปิด' : 'ปิด'}</button>`;
      hudWrap.innerHTML =
        `<span>Hysteresis 40%–70%: <strong>${state.pumpOn ? 'ปั๊มกำลังรดน้ำ 💧' : 'หยุดพักปั๊ม'}</strong></span>` +
        `<span>Interlock: <strong>${state.valveOpen ? 'วาล์วเปิดพร้อม' : 'ปิดวาล์ว'}</strong></span>`;
      document.getElementById('sim-soil-rng').oninput = (e) => {
        state.soil = parseInt(e.target.value, 10);
        if (state.soil < 40) { state.valveOpen = true; state.pumpOn = true; }
        else if (state.soil > 70) { state.pumpOn = false; state.valveOpen = false; }
        renderControlsAndHud();
      };
      document.getElementById('sim-toggle-valve').onclick = () => {
        state.valveOpen = !state.valveOpen;
        if (!state.valveOpen) state.pumpOn = false;
        renderControlsAndHud();
      };
    } else if (state.slide === 4) {
      ctrlWrap.innerHTML =
        `<button type="button" class="sim-chip-btn ${state.aiPulse ? 'is-on' : ''}" id="sim-toggle-ai">AI Pipeline Stream: ${state.aiPulse ? 'LIVE' : 'PAUSED'}</button>`;
      hudWrap.innerHTML =
        `<span>โหมดสั่งงาน: <strong>Human-in-the-Loop ✓</strong></span>` +
        `<span>ความมั่นใจ AI: <strong>96.4%</strong></span>`;
      document.getElementById('sim-toggle-ai').onclick = () => { state.aiPulse = !state.aiPulse; renderControlsAndHud(); };
    } else {
      ctrlWrap.innerHTML = `<button type="button" class="sim-chip-btn is-on" id="sim-refresh-live">↻ อัปเดตค่าฟาร์มล่าสุด</button>`;
      hudWrap.innerHTML = `<span>แหล่งข้อมูล: <strong>${state.live.source}</strong></span>`;
      document.getElementById('sim-refresh-live').onclick = fetchLiveFarm;
      renderLiveDashboard();
    }
  }

  function renderLiveDashboard() {
    if (!dashPanel) return;
    const L = state.live;
    const vpdInfo = vpdLabel(L.vpd);
    const maxH = Math.max(...L.history, 30);
    const minH = Math.min(...L.history, 15);
    const pts = L.history.map((val, i) => {
      const x = (i / Math.max(1, L.history.length - 1)) * 220;
      const y = 38 - ((val - minH) / Math.max(1, maxH - minH)) * 32;
      return `${x.toFixed(1)},${y.toFixed(1)}`;
    }).join(' ');

    dashPanel.innerHTML = `
      <div class="live-dash-head">
        <span class="live-dot-badge"><i></i> OMKOI-GH01 · โรงเรือนโรงเรียนอมก๋อยวิทยาคม</span>
        <span class="sim-status-tag ${vpdInfo.cls}">VPD ${L.vpd.toFixed(2)} kPa · ${vpdInfo.text}</span>
      </div>
      <div class="live-kpi-row">
        <div><small>อุณหภูมิ</small><strong>${L.temp.toFixed(1)}°C</strong></div>
        <div><small>ความชื้นอากาศ</small><strong>${L.rh.toFixed(1)}%</strong></div>
        <div><small>ความชื้นดิน</small><strong>${L.soil.toFixed(1)}%</strong></div>
        <div><small>ความเข้มแสง</small><strong>${L.light.toFixed(1)} klx</strong></div>
      </div>
      <div class="live-spark-wrap">
        <small>แนวโน้มอุณหภูมิล่าสุด (°C)</small>
        <svg viewBox="0 0 220 42" preserveAspectRatio="none"><polyline fill="none" stroke="#10b981" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" points="${pts}"/></svg>
      </div>
      <div class="live-relay-grid">
        ${L.relays.map((r) => `
          <div class="live-relay-pill ${r.on ? 'is-on' : ''}">
            <span>${r.name}</span>
            <b>${r.on ? 'ON' : 'OFF'} · ${r.mode}</b>
          </div>
        `).join('')}
      </div>
    `;
  }

  async function fetchLiveFarm() {
    try {
      const res = await fetch('smartfarm/api/public.php?action=state&device=OMKOI-GH01', { cache: 'no-store' });
      if (!res.ok) throw new Error('HTTP ' + res.status);
      const data = await res.json();
      if (data && data.ok) {
        const latest = data.latest || {};
        const t = parseFloat(latest.temperature_c ?? state.live.temp);
        const h = parseFloat(latest.air_humidity_pct ?? state.live.rh);
        const s = parseFloat(latest.soil_moisture_pct ?? state.live.soil);
        const l = parseFloat(latest.light_klux ?? state.live.light);
        state.live.temp = isNaN(t) ? state.live.temp : t;
        state.live.rh = isNaN(h) ? state.live.rh : h;
        state.live.soil = isNaN(s) ? state.live.soil : s;
        state.live.light = isNaN(l) ? state.live.light : l;
        state.live.vpd = calcVPD(state.live.temp, state.live.rh);
        state.live.source = 'Live API (smartfarm/api/public.php)';
        if (Array.isArray(data.switches) && data.switches.length) {
          state.live.relays = data.switches.slice(0, 4).map((sw) => ({
            name: sw.switch_name || ('Ch ' + sw.channel_no),
            mode: String(sw.control_mode || 'manual').toUpperCase(),
            on: Number(sw.is_on) === 1,
          }));
        }
        if (Array.isArray(data.history) && data.history.length > 1) {
          state.live.history = data.history.slice(-10).map((row) => parseFloat(row.temperature_c ?? 25));
        }
      }
    } catch (_) {
      state.live.source = 'ข้อมูลจำลองฐาน OMKOI-GH01 (Offline Demo)';
    }
    if (state.slide === 5) {
      renderControlsAndHud();
    }
  }

  function goToSlide(idx) {
    state.slide = (idx + SLIDES.length) % SLIDES.length;
    renderControlsAndHud();
  }

  // Event bindings
  tabButtons.forEach((btn, idx) => btn.addEventListener('click', () => { state.autoplay = false; updateAutoBtn(); goToSlide(idx); }));
  if (prevBtn) prevBtn.addEventListener('click', () => { state.autoplay = false; updateAutoBtn(); goToSlide(state.slide - 1); });
  if (nextBtn) nextBtn.addEventListener('click', () => { state.autoplay = false; updateAutoBtn(); goToSlide(state.slide + 1); });
  function updateAutoBtn() {
    if (!autoBtn) return;
    autoBtn.textContent = state.autoplay ? '⏸ อัตโนมัติ' : '▶ เล่นสไลด์';
  }
  if (autoBtn) {
    autoBtn.addEventListener('click', () => {
      state.autoplay = !state.autoplay;
      updateAutoBtn();
    });
  }

  // Pointer drag-to-orbit on 3D canvas
  if (canvas) {
    const startDrag = (x, y) => { state.dragging = true; state.lastX = x; state.lastY = y; state.autoplay = false; updateAutoBtn(); };
    const moveDrag = (x, y) => {
      if (!state.dragging) return;
      state.yaw += (x - state.lastX) * 0.01;
      state.pitch = Math.max(0.15, Math.min(0.95, state.pitch + (y - state.lastY) * 0.008));
      state.lastX = x; state.lastY = y;
    };
    const endDrag = () => { state.dragging = false; };

    canvas.addEventListener('mousedown', (e) => startDrag(e.clientX, e.clientY));
    window.addEventListener('mousemove', (e) => moveDrag(e.clientX, e.clientY));
    window.addEventListener('mouseup', endDrag);
    canvas.addEventListener('touchstart', (e) => { if (e.touches[0]) startDrag(e.touches[0].clientX, e.touches[0].clientY); }, { passive: true });
    canvas.addEventListener('touchmove', (e) => { if (e.touches[0]) moveDrag(e.touches[0].clientX, e.touches[0].clientY); }, { passive: true });
    canvas.addEventListener('touchend', endDrag);
  }

  // Auto-advance every 7 seconds if enabled
  setInterval(() => {
    if (state.autoplay && !state.dragging) {
      goToSlide(state.slide + 1);
    }
  }, 7000);

  // Main 60fps 3D Animation Loop
  function animate() {
    state.time += 0.016;
    const is3D = (state.slide >= 1 && state.slide <= 4);
    if (!state.dragging && is3D) {
      state.yaw += 0.0038;
    }

    if (canvas && ctx && is3D) {
      const rect = canvas.getBoundingClientRect();
      const dpr = Math.min(window.devicePixelRatio || 1, 2);
      const cw = Math.max(300, Math.round(rect.width * dpr));
      const ch = Math.max(200, Math.round(rect.height * dpr));
      if (canvas.width !== cw || canvas.height !== ch) {
        canvas.width = cw;
        canvas.height = ch;
      }
      ctx.save();
      ctx.scale(dpr, dpr);
      const w = cw / dpr;
      const h = ch / dpr;

      // Soft Ghibli sky-to-meadow gradient backdrop
      const bg = ctx.createLinearGradient(0, 0, 0, h);
      bg.addColorStop(0, '#dff2e4');
      bg.addColorStop(0.55, '#eef8f0');
      bg.addColorStop(1, '#d2e7d6');
      ctx.fillStyle = bg;
      ctx.fillRect(0, 0, w, h);

      const sc = Math.min(w, h) * 0.42;
      if (state.slide === 1) renderSlide1(w, h, sc);
      else if (state.slide === 2) renderSlide2(w, h, sc);
      else if (state.slide === 3) renderSlide3(w, h, sc);
      else if (state.slide === 4) renderSlide4(w, h, sc);

      ctx.restore();
    }
    requestAnimationFrame(animate);
  }

  renderControlsAndHud();
  updateAutoBtn();
  fetchLiveFarm();
  requestAnimationFrame(animate);
})();
