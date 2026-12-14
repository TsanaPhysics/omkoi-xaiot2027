(function () {
  'use strict';

  /* ========================================================================
   * 1. Web Audio HUD Synth & Thai Natural TTS Engine
   * ======================================================================== */
  let sfxEnabled = true;
  let audioCtx = null;
  let cachedThaiVoice = null;
  let voiceQueue = [];
  let isSpeakingQueue = false;

  const waveformEl = document.getElementById('aidl-waveform');
  const voiceStatusEl = document.getElementById('aidl-voice-status');
  const sfxToggleBtn = document.getElementById('aidl-sfx-toggle');
  const sfxIconEl = document.getElementById('aidl-sfx-icon');
  const sfxLabelEl = document.getElementById('aidl-sfx-label');

  function ensureAudioCtx() {
    if (!sfxEnabled) return null;
    try {
      const Ctx = window.AudioContext || window.webkitAudioContext;
      if (!Ctx) return null;
      if (!audioCtx) audioCtx = new Ctx();
      if (audioCtx.state === 'suspended') audioCtx.resume();
      return audioCtx;
    } catch (_) {
      return null;
    }
  }

  function playHudTone(type) {
    const ctx = ensureAudioCtx();
    if (!ctx) return;
    const now = ctx.currentTime;
    const osc = ctx.createOscillator();
    const gain = ctx.createGain();
    osc.connect(gain);
    gain.connect(ctx.destination);

    if (type === 'scan') {
      osc.type = 'sine';
      osc.frequency.setValueAtTime(420, now);
      osc.frequency.exponentialRampToValueAtTime(980, now + 0.16);
      osc.frequency.exponentialRampToValueAtTime(640, now + 0.3);
      gain.gain.setValueAtTime(0.001, now);
      gain.gain.linearRampToValueAtTime(0.055, now + 0.04);
      gain.gain.exponentialRampToValueAtTime(0.001, now + 0.32);
      osc.start(now);
      osc.stop(now + 0.34);
    } else if (type === 'lock') {
      osc.type = 'triangle';
      osc.frequency.setValueAtTime(320, now);
      osc.frequency.setValueAtTime(240, now + 0.08);
      gain.gain.setValueAtTime(0.05, now);
      gain.gain.exponentialRampToValueAtTime(0.001, now + 0.18);
      osc.start(now);
      osc.stop(now + 0.2);
    } else {
      osc.type = 'sine';
      osc.frequency.setValueAtTime(660, now);
      osc.frequency.exponentialRampToValueAtTime(880, now + 0.08);
      gain.gain.setValueAtTime(0.035, now);
      gain.gain.exponentialRampToValueAtTime(0.001, now + 0.09);
      osc.start(now);
      osc.stop(now + 0.1);
    }
  }

  function initThaiVoice() {
    if (!('speechSynthesis' in window)) return;
    const loadVoices = () => {
      const voices = window.speechSynthesis.getVoices() || [];
      cachedThaiVoice =
        voices.find((v) => (v.name.includes('Google') || v.name.includes('Chrome')) && v.lang.startsWith('th')) ||
        voices.find((v) => v.lang && v.lang.startsWith('th')) ||
        null;
    };
    loadVoices();
    if (typeof window.speechSynthesis.onvoiceschanged !== 'undefined') {
      window.speechSynthesis.onvoiceschanged = loadVoices;
    }
  }

  function stopVoice() {
    isSpeakingQueue = false;
    voiceQueue = [];
    if ('speechSynthesis' in window) {
      window.speechSynthesis.cancel();
    }
    if (waveformEl) waveformEl.classList.remove('active');
  }

  function playNextVoiceChunk() {
    if (!isSpeakingQueue || voiceQueue.length === 0) {
      stopVoice();
      if (voiceStatusEl) voiceStatusEl.textContent = 'พร้อมวิเคราะห์ภาพใบพืชและสัญญาณเซนเซอร์';
      return;
    }
    const chunk = voiceQueue.shift();
    const utter = new SpeechSynthesisUtterance(chunk);
    utter.lang = 'th-TH';
    utter.pitch = 0.95;
    utter.rate = 0.98;
    utter.volume = 1.0;
    if (cachedThaiVoice) utter.voice = cachedThaiVoice;

    utter.onstart = () => {
      if (waveformEl) waveformEl.classList.add('active');
      if (voiceStatusEl) voiceStatusEl.textContent = 'กำลังอ่านผลการวินิจฉัยด้วยเสียง AI...';
    };
    utter.onend = () => {
      if (isSpeakingQueue && voiceQueue.length > 0) {
        setTimeout(playNextVoiceChunk, 65);
      } else {
        stopVoice();
        if (voiceStatusEl) voiceStatusEl.textContent = 'อ่านผลการวินิจฉัยเสร็จสิ้น';
      }
    };
    utter.onerror = () => {
      stopVoice();
      if (voiceStatusEl) voiceStatusEl.textContent = 'พร้อมวิเคราะห์ภาพใบพืชและสัญญาณเซนเซอร์';
    };
    window.speechSynthesis.speak(utter);
  }

  function speakThai(text) {
    if (!('speechSynthesis' in window)) {
      if (voiceStatusEl) voiceStatusEl.textContent = 'เบราว์เซอร์นี้ไม่รองรับการสังเคราะห์เสียง';
      return;
    }
    stopVoice();
    const cleaned = String(text || '').replace(/[\*\#\_\`]/g, '').trim();
    if (!cleaned) return;
    const chunks = cleaned
      .split(/[\n\r]+|[!?。]+/)
      .map((s) => s.trim())
      .filter((s) => s.length > 0);
    voiceQueue = chunks;
    isSpeakingQueue = true;
    playNextVoiceChunk();
  }

  if (sfxToggleBtn) {
    sfxToggleBtn.addEventListener('click', () => {
      sfxEnabled = !sfxEnabled;
      sfxToggleBtn.setAttribute('aria-pressed', sfxEnabled ? 'true' : 'false');
      if (sfxIconEl) sfxIconEl.textContent = sfxEnabled ? '🔊' : '🔇';
      if (sfxLabelEl) sfxLabelEl.textContent = sfxEnabled ? 'เสียง HUD: เปิด' : 'เสียง HUD: ปิด';
      if (sfxEnabled) playHudTone('click');
      else stopVoice();
    });
  }

  initThaiVoice();

  /* ========================================================================
   * 2. Deterministic Seeded PRNG & Procedural Highland Crop Leaf Renderer
   * ======================================================================== */
  function mulberry32(seed) {
    let a = seed >>> 0;
    return function () {
      a |= 0;
      a = (a + 0x6d2b79f5) | 0;
      let t = Math.imul(a ^ (a >>> 15), 1 | a);
      t = (t + Math.imul(t ^ (t >>> 7), 61 | t)) ^ t;
      return ((t ^ (t >>> 14)) >>> 0) / 4294967296;
    };
  }

  const SAMPLE_META = {
    healthy_lettuce: {
      name: 'ผักสลัดสุขภาพดี',
      seed: 104729,
      shape: 'lettuce'
    },
    nitrogen_strawberry: {
      name: 'สตรอว์เบอร์รีขาดไนโตรเจน',
      seed: 229913,
      shape: 'strawberry'
    },
    mildew_chili: {
      name: 'ใบพริกจุดเชื้อราราแป้ง',
      seed: 391847,
      shape: 'chili'
    },
    vpd_stress: {
      name: 'พืชเครียดน้ำ VPD สูง',
      seed: 517283,
      shape: 'stressed'
    }
  };

  function drawLeafShapePath(ctx, cx, cy, rx, ry, shapeType) {
    ctx.beginPath();
    const steps = 120;
    for (let i = 0; i <= steps; i++) {
      const t = (i / steps) * Math.PI * 2;
      let rMod = 1.0;
      if (shapeType === 'lettuce') {
        rMod = 0.92 + 0.09 * Math.sin(t * 9) + 0.05 * Math.cos(t * 5) - 0.14 * Math.pow(Math.max(0, Math.cos(t - Math.PI)), 2);
      } else if (shapeType === 'strawberry') {
        const serration = 0.045 * Math.sin(t * 22);
        rMod = 0.94 + serration + 0.06 * Math.sin(t * 3);
      } else if (shapeType === 'chili') {
        const taper = 1 - 0.35 * Math.pow(Math.sin(t * 0.5), 2);
        rMod = 0.92 * (0.72 + 0.28 * Math.sin(t)) * (0.85 + 0.15 * taper);
        const x = cx + Math.cos(t) * rx * 1.12;
        const y = cy + Math.sin(t) * ry * (0.76 - 0.26 * Math.cos(t));
        if (i === 0) ctx.moveTo(x, y);
        else ctx.lineTo(x, y);
        continue;
      } else {
        // stressed / curled edges
        rMod = 0.88 + 0.07 * Math.sin(t * 7 + 0.4) - 0.06 * Math.abs(Math.sin(t * 4));
      }
      const x = cx + Math.cos(t) * rx * rMod;
      const y = cy + Math.sin(t) * ry * rMod;
      if (i === 0) ctx.moveTo(x, y);
      else ctx.lineTo(x, y);
    }
    ctx.closePath();
  }

  function renderProceduralLeaf(canvas, sampleKey) {
    const ctx = canvas.getContext('2d');
    const w = canvas.width;
    const h = canvas.height;
    const meta = SAMPLE_META[sampleKey] || SAMPLE_META.healthy_lettuce;
    const rand = mulberry32(meta.seed);

    // Deep dark optical-bench backdrop so segmentation is ultra-clean
    const bgGrad = ctx.createRadialGradient(w * 0.5, h * 0.5, 20, w * 0.5, h * 0.5, w * 0.7);
    bgGrad.addColorStop(0, '#131d2e');
    bgGrad.addColorStop(1, '#070c17');
    ctx.fillStyle = bgGrad;
    ctx.fillRect(0, 0, w, h);

    // Subtle measurement grid on backdrop
    ctx.strokeStyle = 'rgba(56, 189, 248, 0.06)';
    ctx.lineWidth = 1;
    const step = Math.max(16, Math.round(w / 18));
    for (let x = step; x < w; x += step) {
      ctx.beginPath();
      ctx.moveTo(x, 0);
      ctx.lineTo(x, h);
      ctx.stroke();
    }
    for (let y = step; y < h; y += step) {
      ctx.beginPath();
      ctx.moveTo(0, y);
      ctx.lineTo(w, y);
      ctx.stroke();
    }

    const cx = w * 0.52;
    const cy = h * 0.5;
    const rx = w * 0.34;
    const ry = h * 0.34;

    // Stem / Petiole
    ctx.save();
    ctx.strokeStyle = sampleKey === 'vpd_stress' ? '#7c6a3e' : '#3d8b40';
    ctx.lineWidth = Math.max(3, w * 0.016);
    ctx.lineCap = 'round';
    ctx.beginPath();
    ctx.moveTo(cx - rx * 1.15, cy + ry * 0.16);
    ctx.quadraticCurveTo(cx - rx * 0.75, cy + ry * 0.04, cx - rx * 0.3, cy);
    ctx.stroke();
    ctx.restore();

    // Clip to leaf silhouette
    ctx.save();
    drawLeafShapePath(ctx, cx, cy, rx, ry, meta.shape);
    ctx.shadowColor = 'rgba(0, 0, 0, 0.55)';
    ctx.shadowBlur = Math.max(8, w * 0.03);
    ctx.fillStyle = '#1b5e20';
    ctx.fill();
    ctx.shadowBlur = 0;
    ctx.clip();

    // Base lamina gradient depending on crop condition
    const baseGrad = ctx.createRadialGradient(cx - rx * 0.12, cy - ry * 0.1, rx * 0.08, cx, cy, rx * 1.15);
    if (sampleKey === 'healthy_lettuce') {
      baseGrad.addColorStop(0, '#58c94c');
      baseGrad.addColorStop(0.55, '#2e9e3e');
      baseGrad.addColorStop(1, '#1c6d2c');
    } else if (sampleKey === 'nitrogen_strawberry') {
      baseGrad.addColorStop(0, '#88ba40');
      baseGrad.addColorStop(0.42, '#d2c93c');
      baseGrad.addColorStop(0.78, '#e6cf42');
      baseGrad.addColorStop(1, '#cfa428');
    } else if (sampleKey === 'mildew_chili') {
      baseGrad.addColorStop(0, '#3a913f');
      baseGrad.addColorStop(0.65, '#286e30');
      baseGrad.addColorStop(1, '#1c5124');
    } else {
      // vpd_stress: olive interior + scorched dehydrated tan-brown margins
      baseGrad.addColorStop(0, '#6a8240');
      baseGrad.addColorStop(0.52, '#8b7b3d');
      baseGrad.addColorStop(0.8, '#a66b38');
      baseGrad.addColorStop(1, '#7a4526');
    }
    ctx.fillStyle = baseGrad;
    ctx.fillRect(0, 0, w, h);

    // Organic cellular chlorophyll mottling
    const patchCount = Math.round(w * 0.22);
    for (let i = 0; i < patchCount; i++) {
      const px = cx + (rand() - 0.5) * rx * 2.1;
      const py = cy + (rand() - 0.5) * ry * 2.0;
      const pr = (0.04 + rand() * 0.11) * rx;
      const g = ctx.createRadialGradient(px, py, 1, px, py, pr);
      if (sampleKey === 'healthy_lettuce') {
        g.addColorStop(0, rand() > 0.5 ? 'rgba(130, 232, 92, 0.24)' : 'rgba(22, 101, 52, 0.22)');
      } else if (sampleKey === 'nitrogen_strawberry') {
        g.addColorStop(0, rand() > 0.3 ? 'rgba(245, 224, 66, 0.42)' : 'rgba(232, 185, 38, 0.32)');
      } else if (sampleKey === 'mildew_chili') {
        g.addColorStop(0, 'rgba(34, 118, 48, 0.22)');
      } else {
        g.addColorStop(0, rand() > 0.4 ? 'rgba(168, 108, 52, 0.38)' : 'rgba(122, 86, 44, 0.34)');
      }
      g.addColorStop(1, 'rgba(0,0,0,0)');
      ctx.fillStyle = g;
      ctx.beginPath();
      ctx.arc(px, py, pr, 0, Math.PI * 2);
      ctx.fill();
    }

    // Midrib and lateral veins
    ctx.strokeStyle =
      sampleKey === 'healthy_lettuce'
        ? 'rgba(187, 247, 160, 0.65)'
        : sampleKey === 'nitrogen_strawberry'
          ? 'rgba(134, 186, 74, 0.72)'
          : sampleKey === 'mildew_chili'
            ? 'rgba(148, 212, 134, 0.55)'
            : 'rgba(176, 152, 92, 0.58)';
    ctx.lineWidth = Math.max(1.8, w * 0.008);
    ctx.beginPath();
    ctx.moveTo(cx - rx * 0.92, cy + ry * 0.04);
    ctx.quadraticCurveTo(cx, cy - ry * 0.03, cx + rx * 0.94, cy - ry * 0.02);
    ctx.stroke();

    const veinPairs = 7;
    for (let v = 1; v <= veinPairs; v++) {
      const frac = v / (veinPairs + 1);
      const vx = cx - rx * 0.75 + frac * rx * 1.5;
      const vy = cy;
      const len = ry * (0.78 - Math.abs(frac - 0.45) * 0.75);
      ctx.lineWidth = Math.max(1, w * 0.0035);
      [-1, 1].forEach((dir) => {
        ctx.beginPath();
        ctx.moveTo(vx, vy);
        ctx.quadraticCurveTo(vx + rx * 0.14, vy + dir * len * 0.55, vx + rx * 0.26, vy + dir * len);
        ctx.stroke();
      });
    }

    // Condition-specific pathology overlays
    if (sampleKey === 'mildew_chili') {
      // Realistic whitish-gray powdery mildew colonies + subtle dark necrotic centers
      const colonies = 18;
      for (let c = 0; c < colonies; c++) {
        const angle = rand() * Math.PI * 2;
        const dist = (0.12 + rand() * 0.68);
        const mx = cx + Math.cos(angle) * rx * dist * 0.85;
        const my = cy + Math.sin(angle) * ry * dist * 0.75;
        const mr = (0.06 + rand() * 0.11) * ry;

        const mGrad = ctx.createRadialGradient(mx, my, mr * 0.12, mx, my, mr);
        mGrad.addColorStop(0, 'rgba(246, 248, 242, 0.95)');
        mGrad.addColorStop(0.55, 'rgba(228, 232, 224, 0.82)');
        mGrad.addColorStop(1, 'rgba(215, 224, 210, 0)');
        ctx.fillStyle = mGrad;
        ctx.beginPath();
        ctx.arc(mx, my, mr, 0, Math.PI * 2);
        ctx.fill();

        // Spore speckles
        for (let s = 0; s < 6; s++) {
          ctx.fillStyle = 'rgba(255, 255, 255, 0.78)';
          ctx.beginPath();
          ctx.arc(mx + (rand() - 0.5) * mr * 1.3, my + (rand() - 0.5) * mr * 1.3, Math.max(1, mr * 0.14), 0, Math.PI * 2);
          ctx.fill();
        }
        if (c % 4 === 0) {
          ctx.fillStyle = 'rgba(72, 48, 36, 0.65)';
          ctx.beginPath();
          ctx.arc(mx, my, mr * 0.26, 0, Math.PI * 2);
          ctx.fill();
        }
      }
    } else if (sampleKey === 'vpd_stress') {
      // Scorched tip burn & dehydrated margin ring
      ctx.strokeStyle = 'rgba(138, 66, 30, 0.88)';
      ctx.lineWidth = Math.max(8, w * 0.045);
      drawLeafShapePath(ctx, cx, cy, rx, ry, meta.shape);
      ctx.stroke();

      // Tip necrosis
      const tipGrad = ctx.createRadialGradient(cx + rx * 0.78, cy, 4, cx + rx * 0.72, cy, rx * 0.42);
      tipGrad.addColorStop(0, 'rgba(116, 56, 26, 0.94)');
      tipGrad.addColorStop(0.6, 'rgba(154, 88, 42, 0.72)');
      tipGrad.addColorStop(1, 'rgba(154, 88, 42, 0)');
      ctx.fillStyle = tipGrad;
      ctx.fillRect(0, 0, w, h);
    }

    ctx.restore();

    // Subtle specular leaf rim
    ctx.save();
    drawLeafShapePath(ctx, cx, cy, rx, ry, meta.shape);
    ctx.strokeStyle = 'rgba(255, 255, 255, 0.14)';
    ctx.lineWidth = 1.5;
    ctx.stroke();
    ctx.restore();
  }

  /* ========================================================================
   * 3. Real HTML5 Canvas Pixel Analyzer + Grad-CAM Heatmap + Thai Diagnosis
   * ======================================================================== */
  const leafCanvas = document.getElementById('leaf-canvas');
  const gradcamCanvas = document.getElementById('gradcam-canvas');
  const dropzoneEl = document.getElementById('vision-dropzone');
  const scanBeamEl = document.getElementById('vision-scan-beam');
  const gradcamToggle = document.getElementById('toggle-gradcam');
  const gradcamOpacity = document.getElementById('gradcam-opacity');
  const gradcamOpacityOut = document.getElementById('gradcam-opacity-out');
  const gradcamLegend = document.getElementById('gradcam-legend');

  const sourceBadgeEl = document.getElementById('vision-source-badge');
  const latencyBadgeEl = document.getElementById('vision-latency-badge');
  const heroLatencyEl = document.getElementById('aidl-hero-latency');
  const metricExgEl = document.getElementById('metric-exg');
  const metricChlorosisEl = document.getElementById('metric-chlorosis');
  const metricLesionEl = document.getElementById('metric-lesion');
  const metricCoverageEl = document.getElementById('metric-coverage');
  const barsListEl = document.getElementById('confidence-bars');
  const topBadgeEl = document.getElementById('vision-top-badge');

  const diagSevEl = document.getElementById('diag-severity-pill');
  const diagTitleEl = document.getElementById('diag-title');
  const diagPhysicsEl = document.getElementById('diag-physics');
  const diagActionsEl = document.getElementById('diag-actions');
  const speakDiagBtn = document.getElementById('btn-speak-diagnosis');

  let lastDiagnosisSpeech = '';

  const CLASS_PROFILES = {
    healthy: {
      id: 'healthy',
      label: 'สุขภาพดี (Healthy Chlorophyll)',
      gradient: 'linear-gradient(90deg, #10b981, #84cc16)',
      severity: 'สถานะ: ปกติ (Optimal)',
      sevClass: '',
      title: 'ใบพืชมีคลอโรฟิลล์สมบูรณ์ ไม่พบสัญญาณโรคหรือความเครียด',
      physics:
        'ค่าดัชนีความเขียว Excess Green (ExG = 2G − R − B) อยู่ในระดับสูง สะท้อนการดูดกลืนแสงช่วงสีแดงและน้ำเงินเพื่อสังเคราะห์ด้วยแสงอย่างมีประสิทธิภาพ สัดส่วนใบเหลืองและจุดเชื้อราต่ำมาก แผนที่ Grad-CAM แสดงการกระจายตัวสม่ำเสมอทั่วแผ่นใบ',
      actions: [
        'คงรอบการให้น้ำตามค่า VPD มาตรฐาน (0.8–1.2 kPa) และความชื้นดิน 45–65%',
        'บันทึกภาพอ้างอิงเข้าชุดข้อมูล Baseline ของแปลงโรงเรียนอมก๋อยวิทยาคม',
        'ตรวจสอบใต้ใบสัปดาห์ละ 1–2 ครั้งแบบ Human-in-the-Loop เพื่อเฝ้าระวังแมลงปากดูด'
      ]
    },
    chlorosis: {
      id: 'chlorosis',
      label: 'ขาดธาตุไนโตรเจน (Nitrogen Chlorosis)',
      gradient: 'linear-gradient(90deg, #f59e0b, #facc15)',
      severity: 'เฝ้าระวัง: ขาดธาตุอาหาร',
      sevClass: 'sev-warn',
      title: 'ตรวจพบภาวะใบเหลือง (Chlorosis) บ่งชี้การขาดไนโตรเจนหรือธาตุรอง',
      physics:
        'พิกเซลสีเหลือง-เขียวอ่อนเพิ่มขึ้นอย่างชัดเจน (ค่า R และ G สูงกว่า B มาก) ทำให้ ExG ลดลงจากใบปกติ สัมพันธ์กับการลดลงของโมเลกุลคลอโรฟิลล์ในชั้น Mesophyll โดย Grad-CAM โฟกัสสีแดง-เหลืองบริเวณแผ่นใบที่ซีดเหลือง',
      actions: [
        'ตรวจสอบค่า pH ดิน (ควรอยู่ช่วง 5.8–6.5) เพราะดินเป็นกรดจัดบนพื้นที่สูงจะตรึงธาตุอาหาร',
        'เสริมปุ๋ยอินทรีย์/น้ำหมักชีวภาพหรือสารละลายธาตุไนโตรเจนในอัตราที่แนะนำอย่างค่อยเป็นค่อยไป',
        'ถ่ายภาพซ้ำหลังปรับธาตุอาหาร 5–7 วัน เพื่อเปรียบเทียบค่า ExG ว่าฟื้นตัวหรือไม่'
      ]
    },
    mildew: {
      id: 'mildew',
      label: 'จุดเชื้อราราแป้ง / แผลใบ (Powdery Mildew)',
      gradient: 'linear-gradient(90deg, #ec4899, #a855f7)',
      severity: 'แจ้งเตือน: พบจุดเชื้อราบนใบ',
      sevClass: 'sev-alert',
      title: 'ตรวจพบกลุ่มจุดสีขาวหม่น/แผลเนื้อตาย คล้ายโรคราแป้ง (Powdery Mildew)',
      physics:
        'พบกลุ่มพิกเซลสะท้อนแสงสูงแบบไร้สี (Desaturated bright patches) ร่วมกับขอบแผลคล้ำกระจายบนแผ่นใบ ซึ่งเป็นลักษณะเฉพาะของเส้นใยและสปอร์เชื้อราราแป้งที่เจริญได้ดีเมื่อความชื้นสัมพัทธ์สูงสลับอากาศเย็นในโรงเรือน',
      actions: [
        'แยกตัดใบที่เป็นรุนแรงออกอย่างระมัดระวังเพื่อลดการฟุ้งกระจายของสปอร์',
        'เพิ่มการระบายอากาศในโรงเรือนและหลีกเลี่ยงการรดน้ำพ่นฝอยช่วงเย็นที่ทำให้ใบเปียกค้างคืน',
        'ยืนยันด้วยตาเปล่าก่อนพ่นชีวภัณฑ์ควบคุมเชื้อรา (เช่น เชื้อราไตรโคเดอร์มา หรือ บาซิลลัส ซับทิลิส)'
      ]
    },
    vpd_stress: {
      id: 'vpd_stress',
      label: 'พืชเครียดน้ำ / VPD สูง (Water Stress)',
      gradient: 'linear-gradient(90deg, #f43f5e, #fb923c)',
      severity: 'แจ้งเตือน: เครียดน้ำ / ขอบใบไหม้',
      sevClass: 'sev-alert',
      title: 'ตรวจพบอาการขอบใบไหม้และโทนเขียวมะกอกหม่น จากภาวะเครียดน้ำ (High VPD)',
      physics:
        'ค่า ExG ลดต่ำลงพร้อมสัดส่วนพิกเซลโทนน้ำตาล-มะกอกบริเวณขอบและปลายใบ เกิดจากความดันไอน้ำพร่อง (VPD) สูงเกิน 1.6 kPa จนพืชคายน้ำเร็วกว่าการดูดน้ำของราก ทำให้ปากใบปิดและเนื้อเยื่อขอบใบขาดน้ำ',
      actions: [
        'ตรวจสอบความชื้นดินและทดสอบการทำงานของระบบพ่นหมอกลดอุณหภูมิในแล็บ TinyML ด้านล่าง',
        'กางตาข่ายพรางแสงช่วงเที่ยง-บ่ายเพื่อลดภาระรังสีความร้อนและลดค่า VPD ลงสู่ช่วงเหมาะสม',
        'ให้น้ำแบบหยดอย่างสม่ำเสมอแทนการรดครั้งละมากๆ เพื่อให้รากฟื้นตัวโดยไม่เกิดรากเน่า'
      ]
    }
  };

  function turboColormap(v) {
    // Smooth neon Jet/Turbo colormap for Grad-CAM (v in [0, 1])
    const x = Math.max(0, Math.min(1, v));
    let r = 0;
    let g = 0;
    let b = 0;
    if (x < 0.25) {
      const t = x / 0.25;
      r = 12;
      g = Math.round(80 + 170 * t);
      b = Math.round(220 + 35 * t);
    } else if (x < 0.5) {
      const t = (x - 0.25) / 0.25;
      r = Math.round(12 + 40 * t);
      g = 245;
      b = Math.round(255 - 175 * t);
    } else if (x < 0.75) {
      const t = (x - 0.5) / 0.25;
      r = Math.round(52 + 203 * t);
      g = Math.round(245 - 30 * t);
      b = Math.round(80 - 65 * t);
    } else {
      const t = (x - 0.75) / 0.25;
      r = 255;
      g = Math.round(215 - 175 * t);
      b = Math.round(15 + 65 * t);
    }
    return [r, g, b];
  }

  function triggerScanBeam() {
    if (!scanBeamEl) return;
    scanBeamEl.classList.remove('is-scanning');
    void scanBeamEl.offsetWidth;
    scanBeamEl.classList.add('is-scanning');
  }

  function analyzeCurrentLeafCanvas(sourceLabel) {
    if (!leafCanvas || !gradcamCanvas) return;
    const t0 = performance.now();
    const ctx = leafCanvas.getContext('2d', { willReadFrequently: true });
    const w = leafCanvas.width;
    const h = leafCanvas.height;
    const img = ctx.getImageData(0, 0, w, h);
    const data = img.data;

    // Spatial grid for Grad-CAM (28 x 19)
    const cols = 28;
    const rows = 19;
    const cellW = w / cols;
    const cellH = h / rows;
    const cellAnomaly = new Float32Array(cols * rows);
    const cellHealthy = new Float32Array(cols * rows);
    const cellLeafCount = new Float32Array(cols * rows);

    let totalPixels = 0;
    let leafPixels = 0;
    let exgSum = 0;
    let chlorosisCount = 0;
    let lesionCount = 0;
    let dryStressCount = 0;

    // Sample every 2nd pixel for <5ms ultra-fast browser inference
    for (let y = 0; y < h; y += 2) {
      const gy = Math.min(rows - 1, Math.floor(y / cellH));
      for (let x = 0; x < w; x += 2) {
        totalPixels++;
        const idx = (y * w + x) * 4;
        const r = data[idx];
        const g = data[idx + 1];
        const b = data[idx + 2];

        const maxC = Math.max(r, g, b);
        const minC = Math.min(r, g, b);
        const sat = maxC > 0 ? (maxC - minC) / maxC : 0;
        const luma = 0.299 * r + 0.587 * g + 0.114 * b;

        // Ignore dark studio slate backdrop (dark bluish low-luma pixels)
        const isDarkBackdrop = luma < 44 && b >= g - 4;
        if (isDarkBackdrop) continue;

        leafPixels++;
        const cellIdx = gy * cols + Math.min(cols - 1, Math.floor(x / cellW));
        cellLeafCount[cellIdx]++;

        const exgNorm = (2 * g - r - b) / 255;
        exgSum += exgNorm;

        // Classify pixel spectral signature
        const isMildewWhite = luma > 178 && sat < 0.19;
        const isNecroticDark = luma < 78 && r > g && r > b && sat > 0.18;
        const isChlorosis = r > 142 && g > 132 && b < 115 && (r - b) > 48 && (g - b) > 40 && r >= g * 0.86;
        const isDryBrown = r > 98 && r > g + 8 && g > b + 6 && b < 105 && !isChlorosis;

        if (isMildewWhite || isNecroticDark) {
          lesionCount++;
          cellAnomaly[cellIdx] += 2.3;
        } else if (isChlorosis) {
          chlorosisCount++;
          cellAnomaly[cellIdx] += 1.65;
        } else if (isDryBrown) {
          dryStressCount++;
          cellAnomaly[cellIdx] += 1.85;
        } else if (exgNorm > 0.14) {
          cellHealthy[cellIdx] += exgNorm;
        }
      }
    }

    const safeLeaf = Math.max(1, leafPixels);
    const meanExG = exgSum / safeLeaf;
    const chlorosisRatio = chlorosisCount / safeLeaf;
    const lesionRatio = lesionCount / safeLeaf;
    const dryRatio = dryStressCount / safeLeaf;
    const coverageRatio = leafPixels / Math.max(1, totalPixels);

    // Calibrated Softmax Logits from real pixel features
    const logitHealthy = 3.8 * Math.max(0, meanExG) * 3.1 - 9.0 * chlorosisRatio - 14.0 * lesionRatio - 10.5 * dryRatio + 0.35;
    const logitChlorosis = 10.2 * chlorosisRatio - 2.4 * Math.max(0, meanExG) - 4.5 * lesionRatio - 2.0 * dryRatio + 0.1;
    const logitMildew = 18.5 * lesionRatio - 1.2 * chlorosisRatio - 2.2 * dryRatio + 0.05;
    const logitVpd = 12.8 * dryRatio + 2.2 * Math.max(0, 0.16 - meanExG) - 3.8 * chlorosisRatio - 4.5 * lesionRatio + 0.1;

    const rawLogits = [
      { key: 'healthy', val: logitHealthy },
      { key: 'chlorosis', val: logitChlorosis },
      { key: 'mildew', val: logitMildew },
      { key: 'vpd_stress', val: logitVpd }
    ];

    const maxLogit = Math.max(...rawLogits.map((o) => o.val));
    const exps = rawLogits.map((o) => ({ key: o.key, e: Math.exp((o.val - maxLogit) * 1.35) }));
    const sumExp = exps.reduce((acc, o) => acc + o.e, 0);
    const probs = exps
      .map((o) => ({ key: o.key, prob: o.e / sumExp }))
      .sort((a, b) => b.prob - a.prob);

    const topClass = probs[0].key;

    // Render Grad-CAM Heatmap Overlay
    const gCtx = gradcamCanvas.getContext('2d');
    gCtx.clearRect(0, 0, w, h);

    const off = document.createElement('canvas');
    off.width = cols;
    off.height = rows;
    const offCtx = off.getContext('2d');
    const heatImg = offCtx.createImageData(cols, rows);

    let maxScore = 0.001;
    const scores = new Float32Array(cols * rows);
    for (let i = 0; i < cols * rows; i++) {
      if (cellLeafCount[i] < 2) continue;
      const sc =
        topClass === 'healthy'
          ? (cellHealthy[i] / cellLeafCount[i]) * 1.45
          : (cellAnomaly[i] / cellLeafCount[i]);
      scores[i] = sc;
      if (sc > maxScore) maxScore = sc;
    }

    for (let i = 0; i < cols * rows; i++) {
      const norm = Math.min(1, scores[i] / maxScore);
      const pIdx = i * 4;
      if (cellLeafCount[i] < 2 || norm < 0.12) {
        heatImg.data[pIdx + 3] = 0;
        continue;
      }
      const [r, g, b] = turboColormap(norm);
      heatImg.data[pIdx] = r;
      heatImg.data[pIdx + 1] = g;
      heatImg.data[pIdx + 2] = b;
      heatImg.data[pIdx + 3] = Math.round(Math.min(245, 70 + norm * 185));
    }
    offCtx.putImageData(heatImg, 0, 0);

    gCtx.save();
    gCtx.imageSmoothingEnabled = true;
    gCtx.filter = 'blur(8px)';
    gCtx.drawImage(off, 0, 0, w, h);
    gCtx.restore();

    const elapsedMs = Math.max(1.2, performance.now() - t0);

    // Update UI Metrics
    if (sourceBadgeEl && sourceLabel) sourceBadgeEl.textContent = sourceLabel;
    if (latencyBadgeEl) latencyBadgeEl.textContent = `${elapsedMs.toFixed(1)} ms`;
    if (heroLatencyEl) heroLatencyEl.textContent = `~${elapsedMs.toFixed(1)} ms`;
    if (metricExgEl) metricExgEl.textContent = `${meanExG >= 0 ? '+' : ''}${meanExG.toFixed(3)}`;
    if (metricChlorosisEl) metricChlorosisEl.textContent = `${(chlorosisRatio * 100).toFixed(1)}%`;
    if (metricLesionEl) metricLesionEl.textContent = `${(lesionRatio * 100).toFixed(1)}%`;
    if (metricCoverageEl) metricCoverageEl.textContent = `${(coverageRatio * 100).toFixed(1)}%`;

    // Render Top-4 Confidence Bars
    if (barsListEl) {
      barsListEl.innerHTML = probs
        .map((item, idx) => {
          const prof = CLASS_PROFILES[item.key];
          const pct = (item.prob * 100).toFixed(1);
          return `
            <div class="aidl-bar-item ${idx === 0 ? 'is-top' : ''}">
              <div class="aidl-bar-label">
                <span>${idx === 0 ? '★ ' : ''}${prof.label}</span>
                <span>${pct}%</span>
              </div>
              <div class="aidl-bar-track">
                <div class="aidl-bar-fill" style="width: ${pct}%; background: ${prof.gradient};"></div>
              </div>
            </div>
          `;
        })
        .join('');
    }

    // Update Diagnosis Card
    const topProf = CLASS_PROFILES[topClass];
    if (topBadgeEl) topBadgeEl.textContent = `Top-1: ${(probs[0].prob * 100).toFixed(1)}%`;
    if (diagSevEl) {
      diagSevEl.textContent = topProf.severity;
      diagSevEl.className = `aidl-severity-pill ${topProf.sevClass}`.trim();
    }
    if (diagTitleEl) diagTitleEl.textContent = topProf.title;
    if (diagPhysicsEl) diagPhysicsEl.textContent = topProf.physics;
    if (diagActionsEl) {
      diagActionsEl.innerHTML = topProf.actions.map((a) => `<li>${a}</li>`).join('');
    }

    lastDiagnosisSpeech = `ผลการวิเคราะห์ใบพืช ความมั่นใจ ${(probs[0].prob * 100).toFixed(0)} เปอร์เซ็นต์ คือ ${topProf.title} ${topProf.physics} คำแนะนำคือ ${topProf.actions[0]}`;
    triggerScanBeam();
  }

  function updateGradcamVisibility() {
    if (!gradcamCanvas || !gradcamToggle || !gradcamOpacity) return;
    const enabled = gradcamToggle.checked;
    const opacityVal = Number(gradcamOpacity.value) / 100;
    gradcamCanvas.style.opacity = enabled ? String(opacityVal) : '0';
    if (gradcamOpacityOut) gradcamOpacityOut.textContent = `${gradcamOpacity.value}%`;
    if (gradcamLegend) gradcamLegend.classList.toggle('is-hidden', !enabled);
  }

  if (gradcamToggle) {
    gradcamToggle.addEventListener('change', () => {
      updateGradcamVisibility();
      playHudTone('click');
    });
  }
  if (gradcamOpacity) {
    gradcamOpacity.addEventListener('input', updateGradcamVisibility);
  }
  if (speakDiagBtn) {
    speakDiagBtn.addEventListener('click', () => {
      if (isSpeakingQueue) {
        stopVoice();
      } else {
        speakThai(lastDiagnosisSpeech);
      }
    });
  }

  // Render thumbnails & wire sample buttons
  document.querySelectorAll('canvas[data-thumb]').forEach((thumb) => {
    const key = thumb.getAttribute('data-thumb');
    if (key) renderProceduralLeaf(thumb, key);
  });

  function selectSample(sampleKey, silent) {
    const meta = SAMPLE_META[sampleKey];
    if (!meta || !leafCanvas) return;
    stopWebcam();
    document.querySelectorAll('.aidl-sample-btn').forEach((btn) => {
      btn.classList.toggle('is-active', btn.getAttribute('data-sample') === sampleKey);
    });
    renderProceduralLeaf(leafCanvas, sampleKey);
    analyzeCurrentLeafCanvas(`ตัวอย่าง: ${meta.name}`);
    if (!silent) playHudTone('scan');
  }

  document.querySelectorAll('.aidl-sample-btn').forEach((btn) => {
    btn.addEventListener('click', () => {
      const key = btn.getAttribute('data-sample');
      if (key) selectSample(key, false);
    });
  });

  const rescanBtn = document.getElementById('btn-rescan');
  if (rescanBtn) {
    rescanBtn.addEventListener('click', () => {
      analyzeCurrentLeafCanvas(sourceBadgeEl ? sourceBadgeEl.textContent : 'สแกนภาพปัจจุบัน');
      playHudTone('scan');
    });
  }

  // Image File Upload & Drag-and-Drop
  const fileInput = document.getElementById('leaf-file-input');
  const webcamNoteEl = document.getElementById('webcam-status-note');

  function loadImageFile(file) {
    if (!file || !file.type.startsWith('image/')) {
      if (webcamNoteEl) webcamNoteEl.textContent = 'กรุณาเลือกไฟล์รูปภาพ (.jpg, .png, .webp)';
      return;
    }
    stopWebcam();
    const reader = new FileReader();
    reader.onload = (ev) => {
      const img = new Image();
      img.onload = () => {
        const ctx = leafCanvas.getContext('2d');
        const cw = leafCanvas.width;
        const ch = leafCanvas.height;
        ctx.fillStyle = '#070c17';
        ctx.fillRect(0, 0, cw, ch);
        const scale = Math.min(cw / img.width, ch / img.height);
        const dw = img.width * scale;
        const dh = img.height * scale;
        ctx.drawImage(img, (cw - dw) / 2, (ch - dh) / 2, dw, dh);
        document.querySelectorAll('.aidl-sample-btn').forEach((b) => b.classList.remove('is-active'));
        if (webcamNoteEl) webcamNoteEl.textContent = '';
        analyzeCurrentLeafCanvas(`ภาพอัปโหลด: ${file.name.slice(0, 22)}`);
        playHudTone('scan');
      };
      img.src = ev.target.result;
    };
    reader.readAsDataURL(file);
  }

  if (fileInput) {
    fileInput.addEventListener('change', (e) => {
      const file = e.target.files && e.target.files[0];
      if (file) loadImageFile(file);
    });
  }

  if (dropzoneEl) {
    ['dragenter', 'dragover'].forEach((evt) => {
      dropzoneEl.addEventListener(evt, (e) => {
        e.preventDefault();
        dropzoneEl.classList.add('is-dragover');
      });
    });
    ['dragleave', 'drop'].forEach((evt) => {
      dropzoneEl.addEventListener(evt, (e) => {
        e.preventDefault();
        dropzoneEl.classList.remove('is-dragover');
      });
    });
    dropzoneEl.addEventListener('drop', (e) => {
      const file = e.dataTransfer && e.dataTransfer.files && e.dataTransfer.files[0];
      if (file) loadImageFile(file);
    });
  }

  // Webcam Capture
  const webcamVideo = document.getElementById('webcam-video');
  const webcamOverlay = document.getElementById('webcam-overlay');
  const btnWebcamStart = document.getElementById('btn-webcam-start');
  const btnWebcamSnap = document.getElementById('btn-webcam-snap');
  const btnWebcamStop = document.getElementById('btn-webcam-stop');
  let activeStream = null;

  function stopWebcam() {
    if (activeStream) {
      activeStream.getTracks().forEach((t) => t.stop());
      activeStream = null;
    }
    if (webcamVideo) {
      webcamVideo.srcObject = null;
      webcamVideo.hidden = true;
    }
    if (webcamOverlay) webcamOverlay.hidden = true;
  }

  if (btnWebcamStart) {
    btnWebcamStart.addEventListener('click', async () => {
      if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
        if (webcamNoteEl) {
          webcamNoteEl.textContent = 'เบราว์เซอร์หรือโหมดการเชื่อมต่อนี้ไม่รองรับกล้องเว็บแคม (ใช้การอัปโหลดภาพหรือตัวอย่าง 4 ชนิดได้ทันที)';
        }
        return;
      }
      try {
        if (webcamNoteEl) webcamNoteEl.textContent = 'กำลังเชื่อมต่อกล้องเว็บแคม...';
        activeStream = await navigator.mediaDevices.getUserMedia({
          video: { facingMode: 'environment', width: { ideal: 640 }, height: { ideal: 480 } },
          audio: false
        });
        if (webcamVideo) {
          webcamVideo.srcObject = activeStream;
          webcamVideo.hidden = false;
          await webcamVideo.play();
        }
        if (webcamOverlay) webcamOverlay.hidden = false;
        if (webcamNoteEl) webcamNoteEl.textContent = 'ส่องใบพืชให้อยู่กลางกรอบ HUD แล้วกดปุ่ม "ถ่ายภาพใบพืชและวิเคราะห์"';
        playHudTone('click');
      } catch (_) {
        if (webcamNoteEl) {
          webcamNoteEl.textContent = 'ไม่สามารถเข้าถึงกล้องได้ (ไม่ได้อนุญาตสิทธิ์หรือไม่มีกล้อง) — สามารถอัปโหลดภาพจากเครื่องแทนได้';
        }
      }
    });
  }

  if (btnWebcamSnap) {
    btnWebcamSnap.addEventListener('click', () => {
      if (!webcamVideo || !activeStream || !leafCanvas) return;
      const ctx = leafCanvas.getContext('2d');
      ctx.drawImage(webcamVideo, 0, 0, leafCanvas.width, leafCanvas.height);
      stopWebcam();
      document.querySelectorAll('.aidl-sample-btn').forEach((b) => b.classList.remove('is-active'));
      if (webcamNoteEl) webcamNoteEl.textContent = 'ถ่ายภาพจากกล้องเว็บแคมและวิเคราะห์เรียบร้อยแล้ว';
      analyzeCurrentLeafCanvas('ภาพจากกล้องเว็บแคม');
      playHudTone('scan');
    });
  }

  if (btnWebcamStop) {
    btnWebcamStop.addEventListener('click', () => {
      stopWebcam();
      if (webcamNoteEl) webcamNoteEl.textContent = '';
    });
  }

  /* ========================================================================
   * 4. Edge TinyML Neural Network (3-16-8-1 MLP) + Tetens VPD + Live Canvas
   * ======================================================================== */
  const tempSlider = document.getElementById('mlp-temp');
  const rhSlider = document.getElementById('mlp-rh');
  const soilSlider = document.getElementById('mlp-soil');
  const tempOut = document.getElementById('mlp-temp-out');
  const rhOut = document.getElementById('mlp-rh-out');
  const soilOut = document.getElementById('mlp-soil-out');

  const vpdValueEl = document.getElementById('vpd-value');
  const vpdEsEl = document.getElementById('vpd-es');
  const vpdEaEl = document.getElementById('vpd-ea');
  const vpdZonePill = document.getElementById('vpd-zone-pill');

  const probValueEl = document.getElementById('mlp-prob-value');
  const probFillEl = document.getElementById('mlp-prob-fill');
  const decisionTagEl = document.getElementById('mlp-decision-tag');

  const interlockCardEl = document.getElementById('safety-interlock-card');
  const interlockBadgeEl = document.getElementById('interlock-badge');
  const interlockTitleEl = document.getElementById('interlock-title');
  const interlockDescEl = document.getElementById('interlock-desc');
  const activeNeuronsEl = document.getElementById('nn-active-neurons');
  const mlpCanvas = document.getElementById('mlp-canvas');

  // Build deterministic calibrated weights for 3 -> 16 -> 8 -> 1 MLP
  function buildTinyMLWeights() {
    const rand = mulberry32(20270415);
    // W1: 16 x 3 (inputs: normT, normRH, normSoil)
    // Channels 0..7 respond strongly to dry soil + heat + low RH (pro-irrigation)
    // Channels 8..15 respond to wet soil + cool + high RH (anti-irrigation)
    const W1 = [];
    const b1 = [];
    for (let i = 0; i < 16; i++) {
      const pro = i < 8 ? 1 : -1;
      const wT = pro * (0.55 + rand() * 0.75);
      const wRH = -pro * (0.45 + rand() * 0.7);
      const wSoil = -pro * (1.15 + rand() * 0.95);
      W1.push([wT, wRH, wSoil]);
      b1.push((rand() - 0.45) * 0.35 + (pro > 0 ? 0.35 : 0.15));
    }

    // W2: 8 x 16
    const W2 = [];
    const b2 = [];
    for (let j = 0; j < 8; j++) {
      const row = [];
      const proGroup = j < 4 ? 1 : -1;
      for (let i = 0; i < 16; i++) {
        const align = (i < 8 ? 1 : -1) * proGroup;
        row.push(align * (0.28 + rand() * 0.45));
      }
      W2.push(row);
      b2.push((rand() - 0.5) * 0.2);
    }

    // W3: 1 x 8
    const W3 = [];
    for (let j = 0; j < 8; j++) {
      W3.push((j < 4 ? 1 : -1) * (0.48 + rand() * 0.32));
    }
    const b3 = -0.15;

    return { W1, b1, W2, b2, W3, b3 };
  }

  const MLP = buildTinyMLWeights();

  function relu(x) {
    return x > 0 ? x : 0;
  }

  function sigmoid(x) {
    return 1 / (1 + Math.exp(-Math.max(-18, Math.min(18, x))));
  }

  function computeTetensVPD(tempC, rhPct) {
    const es = 0.61078 * Math.exp((17.27 * tempC) / (tempC + 237.3));
    const ea = es * (rhPct / 100);
    const vpd = Math.max(0, es - ea);
    return { es, ea, vpd };
  }

  const nnState = {
    inputs: [0, 0, 0],
    h1: new Float32Array(16),
    h2: new Float32Array(8),
    out: 0.5,
    temp: 28.5,
    rh: 52,
    soil: 34,
    vpd: 1.87,
    locked: false
  };

  function runTinyMLForward() {
    if (!tempSlider || !rhSlider || !soilSlider) return;
    const T = parseFloat(tempSlider.value);
    const RH = parseFloat(rhSlider.value);
    const Soil = parseFloat(soilSlider.value);

    nnState.temp = T;
    nnState.rh = RH;
    nnState.soil = Soil;

    if (tempOut) tempOut.textContent = `${T.toFixed(1)} °C`;
    if (rhOut) rhOut.textContent = `${Math.round(RH)} %RH`;
    if (soilOut) soilOut.textContent = `${Math.round(Soil)} %`;

    // Tetens VPD
    const { es, ea, vpd } = computeTetensVPD(T, RH);
    nnState.vpd = vpd;
    if (vpdValueEl) vpdValueEl.textContent = vpd.toFixed(2);
    if (vpdEsEl) vpdEsEl.textContent = es.toFixed(2);
    if (vpdEaEl) vpdEaEl.textContent = ea.toFixed(2);

    if (vpdZonePill) {
      if (vpd < 0.45) {
        vpdZonePill.textContent = 'VPD ต่ำมาก · เสี่ยงเชื้อรา';
        vpdZonePill.className = 'aidl-vpd-pill vpd-low';
      } else if (vpd <= 1.25) {
        vpdZonePill.textContent = 'VPD เหมาะสม (0.45–1.25 kPa)';
        vpdZonePill.className = 'aidl-vpd-pill';
      } else if (vpd <= 1.9) {
        vpdZonePill.textContent = 'VPD สูง · พืชคายน้ำเร็ว';
        vpdZonePill.className = 'aidl-vpd-pill vpd-high';
      } else {
        vpdZonePill.textContent = 'VPD วิกฤต · ปากใบเริ่มปิด';
        vpdZonePill.className = 'aidl-vpd-pill vpd-crit';
      }
    }

    // Normalize inputs to [-1, +1]
    const nT = (T - 25) / 15;
    const nRH = (RH - 60) / 40;
    const nSoil = (Soil - 45) / 45;
    nnState.inputs = [nT, nRH, nSoil];

    // Forward Pass: Input(3) -> Hidden1(16) -> Hidden2(8) -> Output(1)
    let activeCount = 3; // 3 inputs always active
    for (let i = 0; i < 16; i++) {
      const z =
        MLP.W1[i][0] * nT +
        MLP.W1[i][1] * nRH +
        MLP.W1[i][2] * nSoil +
        MLP.b1[i];
      const a = relu(z);
      nnState.h1[i] = a;
      if (a > 0.08) activeCount++;
    }

    for (let j = 0; j < 8; j++) {
      let z = MLP.b2[j];
      for (let i = 0; i < 16; i++) {
        z += MLP.W2[j][i] * nnState.h1[i];
      }
      const a = relu(z);
      nnState.h2[j] = a;
      if (a > 0.08) activeCount++;
    }

    let zOut = MLP.b3;
    for (let j = 0; j < 8; j++) {
      zOut += MLP.W3[j] * nnState.h2[j];
    }
    const prob = sigmoid(zOut * 0.92);
    nnState.out = prob;
    if (prob >= 0.5) activeCount++;

    if (activeNeuronsEl) activeNeuronsEl.textContent = `Active: ${activeCount}/28 Nodes`;

    // Safety Interlock Evaluation
    let lockState = 'standby';
    let lockBadge = 'STANDBY';
    let lockTitle = 'โหมดเฝ้าระวัง — ความชื้นดินยังเพียงพอ';
    let lockDesc = 'ความน่าจะเป็นการรดน้ำต่ำกว่า 50% ระบบยังคงปิดปั๊มน้ำเพื่อประหยัดพลังงาน';
    let decisionLabel = 'STANDBY';
    let decisionClass = '';

    if (RH >= 90) {
      lockState = 'lock';
      lockBadge = 'RAIN / RH LOCK';
      lockTitle = 'ระงับปั๊มน้ำอัตโนมัติ (ความชื้นอากาศ ≥ 90%RH)';
      lockDesc = 'Safety Interlock ตรวจพบสภาพฝนตกหรือหมอกจัดบนดอย ป้องกันการรดน้ำซ้ำและลดความเสี่ยงโรครา';
      decisionLabel = 'INTERLOCKED';
      decisionClass = 'is-locked';
      nnState.locked = true;
    } else if (Soil >= 72) {
      lockState = 'lock';
      lockBadge = 'SATURATION LOCK';
      lockTitle = 'ระงับปั๊มน้ำอัตโนมัติ (ความชื้นดินอิ่มตัว ≥ 72%)';
      lockDesc = 'Safety Interlock ป้องกันน้ำขังและภาวะรากขาดออกซิเจน แม้อุณหภูมิอากาศจะสูง';
      decisionLabel = 'INTERLOCKED';
      decisionClass = 'is-locked';
      nnState.locked = true;
    } else if (T <= 12) {
      lockState = 'lock';
      lockBadge = 'COLD LOCK';
      lockTitle = 'ระงับปั๊มน้ำชั่วคราว (อากาศหนาวจัด ≤ 12°C)';
      lockDesc = 'Safety Interlock ป้องกันความเครียดจากน้ำเย็นจัดในช่วงเช้ามืดบนพื้นที่สูงอมก๋อย';
      decisionLabel = 'INTERLOCKED';
      decisionClass = 'is-locked';
      nnState.locked = true;
    } else if (prob >= 0.5) {
      lockState = 'safe';
      lockBadge = 'SAFE · ACTIVE';
      lockTitle = 'ผ่าน Safety Interlock — สั่งเปิดปั๊มน้ำอัตโนมัติ';
      lockDesc = `TinyML ประเมินความต้องการน้ำ ${(prob * 100).toFixed(1)}% ร่วมกับ VPD ${vpd.toFixed(2)} kPa อนุญาตให้จ่ายน้ำแบบหยด`;
      decisionLabel = 'IRRIGATE ON';
      decisionClass = 'is-irrigate';
      nnState.locked = false;
    } else {
      nnState.locked = false;
    }

    const pct = (prob * 100).toFixed(1);
    if (probValueEl) probValueEl.textContent = `${pct}%`;
    if (probFillEl) probFillEl.style.width = `${pct}%`;
    if (decisionTagEl) {
      decisionTagEl.textContent = decisionLabel;
      decisionTagEl.className = `aidl-decision-tag ${decisionClass}`.trim();
    }
    if (interlockCardEl) interlockCardEl.className = `aidl-interlock-card state-${lockState}`;
    if (interlockBadgeEl) interlockBadgeEl.textContent = lockBadge;
    if (interlockTitleEl) interlockTitleEl.textContent = lockTitle;
    if (interlockDescEl) interlockDescEl.textContent = lockDesc;
  }

  // Presets for TinyML
  const MLP_PRESETS = {
    morning: { temp: 16.5, rh: 82, soil: 58 },
    noon: { temp: 28.5, rh: 52, soil: 34 },
    drought: { temp: 34.5, rh: 35, soil: 16 },
    rain: { temp: 20.0, rh: 95, soil: 42 }
  };

  document.querySelectorAll('[data-mlp-preset]').forEach((btn) => {
    btn.addEventListener('click', () => {
      const key = btn.getAttribute('data-mlp-preset');
      const preset = MLP_PRESETS[key];
      if (!preset) return;
      document.querySelectorAll('[data-mlp-preset]').forEach((b) => b.classList.remove('is-active'));
      btn.classList.add('is-active');
      if (tempSlider) tempSlider.value = String(preset.temp);
      if (rhSlider) rhSlider.value = String(preset.rh);
      if (soilSlider) soilSlider.value = String(preset.soil);
      runTinyMLForward();
      playHudTone(key === 'rain' ? 'lock' : 'click');
    });
  });

  [tempSlider, rhSlider, soilSlider].forEach((slider) => {
    if (!slider) return;
    slider.addEventListener('input', () => {
      document.querySelectorAll('[data-mlp-preset]').forEach((b) => b.classList.remove('is-active'));
      runTinyMLForward();
    });
  });

  /* ========================================================================
   * 5. Real-Time 60 FPS Animated Neural Network Canvas (3-16-8-1)
   * ======================================================================== */
  const pulses = [];
  for (let p = 0; p < 46; p++) {
    pulses.push({
      seg: p % 3, // 0: in->h1, 1: h1->h2, 2: h2->out
      from: 0,
      to: 0,
      t: Math.random(),
      speed: 0.008 + Math.random() * 0.012
    });
  }

  function respawnPulse(p) {
    p.t = 0;
    if (p.seg === 0) {
      p.from = Math.floor(Math.random() * 3);
      p.to = Math.floor(Math.random() * 16);
    } else if (p.seg === 1) {
      p.from = Math.floor(Math.random() * 16);
      p.to = Math.floor(Math.random() * 8);
    } else {
      p.from = Math.floor(Math.random() * 8);
      p.to = 0;
    }
    p.speed = 0.009 + Math.random() * 0.012;
  }
  pulses.forEach(respawnPulse);

  function getLayerPositions(w, h) {
    const padX = Math.max(54, w * 0.11);
    const padTop = 52;
    const padBottom = 38;
    const usableH = h - padTop - padBottom;
    const xs = [
      padX,
      padX + (w - padX * 2) * 0.34,
      padX + (w - padX * 2) * 0.68,
      w - padX
    ];
    const counts = [3, 16, 8, 1];
    return counts.map((count, layerIdx) => {
      const nodes = [];
      for (let i = 0; i < count; i++) {
        const y =
          count === 1
            ? padTop + usableH * 0.5
            : padTop + (usableH * (i + 0.5)) / count;
        nodes.push({ x: xs[layerIdx], y });
      }
      return nodes;
    });
  }

  let nnAnimId = null;

  function drawNeuralNetworkFrame() {
    if (!mlpCanvas) return;
    const rect = mlpCanvas.getBoundingClientRect();
    const dpr = Math.min(window.devicePixelRatio || 1, 2);
    const targetW = Math.max(320, Math.round(rect.width * dpr));
    const targetH = Math.max(320, Math.round(rect.height * dpr));

    if (mlpCanvas.width !== targetW || mlpCanvas.height !== targetH) {
      mlpCanvas.width = targetW;
      mlpCanvas.height = targetH;
    }

    const ctx = mlpCanvas.getContext('2d');
    ctx.save();
    ctx.scale(dpr, dpr);

    const w = rect.width || 680;
    const h = rect.height || 460;

    // Clear with cosmic deep gradient
    const bg = ctx.createRadialGradient(w * 0.5, h * 0.5, 24, w * 0.5, h * 0.5, w * 0.68);
    bg.addColorStop(0, '#101d3b');
    bg.addColorStop(1, '#050a16');
    ctx.fillStyle = bg;
    ctx.fillRect(0, 0, w, h);

    const layers = getLayerPositions(w, h);

    // Layer Headers
    const headers = [
      { text: 'INPUT (3)', color: '#38bdf8' },
      { text: 'HIDDEN 1 (16 · ReLU)', color: '#a855f7' },
      { text: 'HIDDEN 2 (8 · ReLU)', color: '#ec4899' },
      { text: 'OUTPUT (1 · σ)', color: '#10b981' }
    ];
    ctx.font = '700 11px "Space Grotesk", "Noto Sans Thai", sans-serif';
    ctx.textAlign = 'center';
    headers.forEach((hd, idx) => {
      ctx.fillStyle = hd.color;
      ctx.fillText(hd.text, layers[idx][0].x, 24);
    });

    // Draw Synaptic Connections: Input -> H1
    for (let i = 0; i < 3; i++) {
      for (let j = 0; j < 16; j++) {
        const wVal = MLP.W1[j][i];
        const act = Math.min(1, nnState.h1[j] / 2.2);
        const alpha = 0.06 + act * 0.28;
        ctx.strokeStyle = wVal >= 0 ? `rgba(0, 242, 254, ${alpha.toFixed(3)})` : `rgba(236, 72, 153, ${(alpha * 0.85).toFixed(3)})`;
        ctx.lineWidth = 0.6 + act * 1.1;
        ctx.beginPath();
        ctx.moveTo(layers[0][i].x, layers[0][i].y);
        ctx.lineTo(layers[1][j].x, layers[1][j].y);
        ctx.stroke();
      }
    }

    // Draw Synaptic Connections: H1 -> H2
    for (let i = 0; i < 16; i++) {
      for (let j = 0; j < 8; j++) {
        const wVal = MLP.W2[j][i];
        const act = Math.min(1, (nnState.h1[i] * nnState.h2[j]) / 4.0);
        const alpha = 0.05 + act * 0.34;
        ctx.strokeStyle = wVal >= 0 ? `rgba(168, 85, 247, ${alpha.toFixed(3)})` : `rgba(236, 72, 153, ${(alpha * 0.75).toFixed(3)})`;
        ctx.lineWidth = 0.55 + act * 1.3;
        ctx.beginPath();
        ctx.moveTo(layers[1][i].x, layers[1][i].y);
        ctx.lineTo(layers[2][j].x, layers[2][j].y);
        ctx.stroke();
      }
    }

    // Draw Synaptic Connections: H2 -> Output
    for (let i = 0; i < 8; i++) {
      const wVal = MLP.W3[i];
      const act = Math.min(1, nnState.h2[i] / 2.5);
      const alpha = 0.14 + act * 0.55;
      ctx.strokeStyle = wVal >= 0 ? `rgba(16, 185, 129, ${alpha.toFixed(3)})` : `rgba(244, 63, 94, ${(alpha * 0.8).toFixed(3)})`;
      ctx.lineWidth = 0.9 + act * 1.8;
      ctx.beginPath();
      ctx.moveTo(layers[2][i].x, layers[2][i].y);
      ctx.lineTo(layers[3][0].x, layers[3][0].y);
      ctx.stroke();
    }

    // Animate Glowing Signal Pulses
    const speedBoost = 0.75 + nnState.out * 0.95;
    for (let k = 0; k < pulses.length; k++) {
      const p = pulses[k];
      p.t += p.speed * speedBoost;
      if (p.t >= 1) {
        respawnPulse(p);
      }
      const pFrom = layers[p.seg][p.from];
      const pTo = layers[p.seg + 1][p.to];
      if (!pFrom || !pTo) continue;

      // Dim pulses from inactive hidden neurons
      let strength = 0.85;
      if (p.seg === 1) strength = Math.min(1, 0.25 + nnState.h1[p.from] * 0.55);
      if (p.seg === 2) strength = Math.min(1, 0.25 + nnState.h2[p.from] * 0.55);

      const px = pFrom.x + (pTo.x - pFrom.x) * p.t;
      const py = pFrom.y + (pTo.y - pFrom.y) * p.t;

      const glow = ctx.createRadialGradient(px, py, 0.5, px, py, 7);
      const col = p.seg === 0 ? '0, 242, 254' : p.seg === 1 ? '250, 204, 21' : '52, 211, 153';
      glow.addColorStop(0, `rgba(255, 255, 255, ${strength})`);
      glow.addColorStop(0.45, `rgba(${col}, ${(strength * 0.85).toFixed(2)})`);
      glow.addColorStop(1, `rgba(${col}, 0)`);
      ctx.fillStyle = glow;
      ctx.beginPath();
      ctx.arc(px, py, 7, 0, Math.PI * 2);
      ctx.fill();
    }

    // Draw Neurons
    const inputLabels = [
      { name: 'Temp', val: `${nnState.temp.toFixed(1)}°C`, color: '#f59e0b' },
      { name: 'RH', val: `${Math.round(nnState.rh)}%`, color: '#38bdf8' },
      { name: 'Soil', val: `${Math.round(nnState.soil)}%`, color: '#10b981' }
    ];

    // Layer 0: Input(3)
    layers[0].forEach((pos, idx) => {
      const info = inputLabels[idx];
      ctx.save();
      ctx.shadowColor = info.color;
      ctx.shadowBlur = 14;
      ctx.fillStyle = '#0b1429';
      ctx.strokeStyle = info.color;
      ctx.lineWidth = 2.4;
      ctx.beginPath();
      ctx.arc(pos.x, pos.y, 14, 0, Math.PI * 2);
      ctx.fill();
      ctx.stroke();
      ctx.restore();

      ctx.fillStyle = '#ffffff';
      ctx.font = '700 10px "Space Grotesk", sans-serif';
      ctx.textAlign = 'center';
      ctx.fillText(info.name, pos.x, pos.y + 3.5);

      ctx.fillStyle = info.color;
      ctx.font = '700 10.5px "Space Grotesk", sans-serif';
      ctx.fillText(info.val, pos.x, pos.y + 27);
    });

    // Layer 1: Hidden(16)
    layers[1].forEach((pos, idx) => {
      const act = Math.min(1, nnState.h1[idx] / 2.2);
      const r = 5.5 + act * 3.2;
      ctx.save();
      if (act > 0.1) {
        ctx.shadowColor = '#00f2fe';
        ctx.shadowBlur = 10 * act;
      }
      ctx.fillStyle = act > 0.08 ? `rgba(56, 189, 248, ${(0.35 + act * 0.65).toFixed(2)})` : 'rgba(30, 41, 59, 0.9)';
      ctx.strokeStyle = act > 0.08 ? '#7dd3fc' : 'rgba(148, 163, 184, 0.35)';
      ctx.lineWidth = 1.4;
      ctx.beginPath();
      ctx.arc(pos.x, pos.y, r, 0, Math.PI * 2);
      ctx.fill();
      ctx.stroke();
      ctx.restore();
    });

    // Layer 2: Hidden(8)
    layers[2].forEach((pos, idx) => {
      const act = Math.min(1, nnState.h2[idx] / 2.4);
      const r = 8 + act * 4;
      ctx.save();
      if (act > 0.1) {
        ctx.shadowColor = '#a855f7';
        ctx.shadowBlur = 14 * act;
      }
      ctx.fillStyle = act > 0.08 ? `rgba(192, 132, 252, ${(0.32 + act * 0.68).toFixed(2)})` : 'rgba(30, 41, 59, 0.9)';
      ctx.strokeStyle = act > 0.08 ? '#e9d5ff' : 'rgba(148, 163, 184, 0.38)';
      ctx.lineWidth = 1.6;
      ctx.beginPath();
      ctx.arc(pos.x, pos.y, r, 0, Math.PI * 2);
      ctx.fill();
      ctx.stroke();
      ctx.restore();
    });

    // Layer 3: Output(1)
    const outPos = layers[3][0];
    const outColor = nnState.locked ? '#f43f5e' : nnState.out >= 0.5 ? '#10b981' : '#38bdf8';
    ctx.save();
    ctx.shadowColor = outColor;
    ctx.shadowBlur = 22;
    ctx.fillStyle = '#071022';
    ctx.strokeStyle = outColor;
    ctx.lineWidth = 3.2;
    ctx.beginPath();
    ctx.arc(outPos.x, outPos.y, 24, 0, Math.PI * 2);
    ctx.fill();
    ctx.stroke();
    ctx.restore();

    ctx.fillStyle = '#ffffff';
    ctx.font = '700 12px "Space Grotesk", sans-serif';
    ctx.textAlign = 'center';
    ctx.fillText(`${Math.round(nnState.out * 100)}%`, outPos.x, outPos.y + 4);

    ctx.fillStyle = outColor;
    ctx.font = '700 10.5px "Space Grotesk", "Noto Sans Thai", sans-serif';
    ctx.fillText(nnState.locked ? 'LOCKED' : nnState.out >= 0.5 ? 'IRRIGATE' : 'STANDBY', outPos.x, outPos.y + 39);

    ctx.restore();
    nnAnimId = window.requestAnimationFrame(drawNeuralNetworkFrame);
  }

  /* ========================================================================
   * 6. Bootstrap Initialization
   * ======================================================================== */
  updateGradcamVisibility();
  selectSample('healthy_lettuce', true);
  runTinyMLForward();
  drawNeuralNetworkFrame();

  window.addEventListener('beforeunload', () => {
    stopWebcam();
    stopVoice();
    if (nnAnimId) window.cancelAnimationFrame(nnAnimId);
  });
})();
