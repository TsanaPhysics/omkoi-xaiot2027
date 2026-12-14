'use strict';

(function () {
  /* ========================================================================
     1. DOM REFERENCES & APPLICATION STATE (Pre-allocated for Zero-GC Loops)
     ======================================================================== */
  var stageShell = document.getElementById('xr-stage-shell');
  var viewport = document.getElementById('xr-viewport');
  var fallbackCanvas = document.getElementById('xr-fallback-canvas');
  var engineStatusEl = document.getElementById('xr-engine-status');
  var videoEl = document.getElementById('xr-camera-video');
  var arStatusText = document.getElementById('xr-ar-status-text');
  var scopeCanvas = document.getElementById('xr-scope-canvas');

  if (!stageShell || !viewport || !fallbackCanvas) return;

  var state = {
    mode: '3d', // '3d' | 'ar'
    shader: 'normal', // 'normal' | 'thermal' | 'ndvi'
    isNight: false,
    mistOn: true,
    irrigationOn: false,
    autoRotate: true,
    audioOn: false,
    zenMode: false,
    leftCollapsed: false,
    rightCollapsed: false,
    facingMode: 'environment',
    selectedNode: 'esp32',
    tempC: 24.0,
    rh: 65,
    soil: 54,
    vpd: 1.05,
    dewPoint: 17.0,
    ndvi: 0.78,
    pulseTimer: 0,
    time: 0
  };

  // Shared 3D orbit camera state (used by both Three.js & Canvas 3D fallback)
  var cam = {
    yaw: 0.62,
    targetYaw: 0.62,
    pitch: 0.36,
    targetPitch: 0.36,
    distance: 11.2,
    targetDistance: 11.2,
    targetY: 1.25,
    desiredTargetY: 1.25,
    isDragging: false,
    lastX: 0,
    lastY: 0
  };

  // 4 Interactive AR Hotspot Nodes in 3D world space
  var HOTSPOTS = {
    esp32: {
      id: 'esp32',
      pinEl: document.getElementById('pin-esp32'),
      x: -2.15,
      y: 1.45,
      z: 1.85,
      focusYaw: 0.75,
      tag: 'NODE 01 · SMART CONTROLLER',
      title: 'ESP32 HandySense',
      desc: 'บอร์ดควบคุมหลักอ่านค่าเซนเซอร์ SHT31, BH1750 และความชื้นดิน ส่งข้อมูล Telemetry ผ่าน Wi-Fi/MQTT สู่แดชบอร์ด Omkoi-STI',
      specs: [
        ['สถานะโหนด', 'ONLINE · 12 ms'],
        ['อินเทอร์เฟซ', 'I2C / ADC / Relay 4-Ch'],
        ['ภารกิจหลัก', 'วัดภูมิอากาศและสั่งคุมรีเลย์']
      ],
      actionLabel: '⚡ ทดสอบส่งแพ็กเก็ต Telemetry'
    },
    weather: {
      id: 'weather',
      pinEl: document.getElementById('pin-weather'),
      x: 4.35,
      y: 3.1,
      z: -1.9,
      focusYaw: -0.78,
      tag: 'NODE 02 · GLOBE ATMOSPHERE',
      title: 'GLOBE Weather Mast',
      desc: 'เสาตรวจวัดสภาพอากาศมาตรฐาน GLOBE บนพื้นที่สูงอมก๋อย ตรวจวัดความเร็วลม ปริมาณฝน ความเข้มแสง และอุณหภูมิอากาศภายนอก',
      specs: [
        ['ระดับความสูง', '1,100 ม. เหนือระดับน้ำทะเล'],
        ['โปรโตคอล', 'GLOBE Atmosphere & Cloud'],
        ['ความเร็วลมจำลอง', '2.4 m/s · ทิศตะวันตกเฉียงใต้']
      ],
      actionLabel: '🌫️ สลับหมอกดอยอมก๋อย'
    },
    valve: {
      id: 'valve',
      pinEl: document.getElementById('pin-valve'),
      x: 2.35,
      y: 0.95,
      z: 2.05,
      focusYaw: -0.58,
      tag: 'NODE 03 · ACTUATOR MANIFOLD',
      title: 'BV2012-32 Motorized Valve',
      desc: 'วาล์วบอลมอเตอร์ไฟฟ้า 24V DC พร้อมท่อจ่ายน้ำหยดและหัวพ่นหมอกลดอุณหภูมิ ควบคุมอัตโนมัติตามค่า VPD และความชื้นดิน',
      specs: [
        ['แรงดันขับเคลื่อน', '24V DC · IP65 Waterproof'],
        ['อัตราการไหล', '18.5 L/min เมื่อเปิด 100%'],
        ['การป้องกัน', 'Limit Switch + Flow Feedback']
      ],
      actionLabel: '💧 เปิด / ปิด วาล์วพ่นน้ำทันที'
    },
    edgeai: {
      id: 'edgeai',
      pinEl: document.getElementById('pin-edgeai'),
      x: -3.85,
      y: 1.85,
      z: -2.05,
      focusYaw: 2.35,
      tag: 'NODE 04 · TINYML INFERENCE',
      title: 'AI Edge Node',
      desc: 'หน่วยประมวลผล Edge AI วิเคราะห์แนวโน้ม VPD ตรวจจับความผิดปกติของเซนเซอร์ และประเมินดัชนีสุขภาพพืช (NDVI) แบบออฟไลน์',
      specs: [
        ['โมเดล AI', 'TinyML VPD + NDVI Estimator'],
        ['เวลาประมวลผล', '4.2 ms / Inference'],
        ['พลังงาน', 'Solar 20W + LiFePO4 12V']
      ],
      actionLabel: '🌿 สลับมุมมอง NDVI Bio Shader'
    }
  };

  var HOTSPOT_KEYS = ['esp32', 'weather', 'valve', 'edgeai'];

  /* ========================================================================
     2. WEB AUDIO API SCI-FI SYNTH (Zero External Files, Muted by Default)
     ======================================================================== */
  var audioCtx = null;

  function ensureAudio() {
    if (!state.audioOn) return null;
    if (!audioCtx) {
      var Ctx = window.AudioContext || window.webkitAudioContext;
      if (Ctx) audioCtx = new Ctx();
    }
    if (audioCtx && audioCtx.state === 'suspended') {
      audioCtx.resume().catch(function () {});
    }
    return audioCtx;
  }

  function playTone(freqStart, freqEnd, duration, type, gainPeak) {
    var ctx = ensureAudio();
    if (!ctx) return;
    try {
      var now = ctx.currentTime;
      var osc = ctx.createOscillator();
      var gain = ctx.createGain();
      osc.type = type || 'sine';
      osc.frequency.setValueAtTime(freqStart, now);
      if (freqEnd && freqEnd !== freqStart) {
        osc.frequency.exponentialRampToValueAtTime(freqEnd, now + duration);
      }
      gain.gain.setValueAtTime(0.0001, now);
      gain.gain.exponentialRampToValueAtTime(gainPeak || 0.06, now + 0.015);
      gain.gain.exponentialRampToValueAtTime(0.0001, now + duration);
      osc.connect(gain);
      gain.connect(ctx.destination);
      osc.start(now);
      osc.stop(now + duration + 0.02);
    } catch (e) {
      // Ignore audio errors on restricted devices
    }
  }

  function sfxClick() { playTone(520, 740, 0.07, 'triangle', 0.045); }
  function sfxLock() {
    playTone(880, 1180, 0.09, 'sine', 0.055);
    setTimeout(function () { playTone(1320, 1560, 0.12, 'sine', 0.045); }, 70);
  }
  function sfxValve(on) {
    playTone(on ? 240 : 420, on ? 620 : 180, 0.22, 'sawtooth', 0.035);
  }
  function sfxShader() { playTone(360, 960, 0.16, 'sine', 0.04); }

  /* ========================================================================
     3. VPD PHYSICS, TELEMETRY & LIVE OSCILLOSCOPE (Pre-allocated Buffers)
     ======================================================================== */
  var SCOPE_LEN = 80;
  var scopeVpdBuf = new Float32Array(SCOPE_LEN);
  var scopeSoilBuf = new Float32Array(SCOPE_LEN);
  var scopeIndex = 0;
  var scopeTick = 0;
  var scopeCtx = scopeCanvas ? scopeCanvas.getContext('2d') : null;

  for (var si = 0; si < SCOPE_LEN; si++) {
    scopeVpdBuf[si] = 1.05;
    scopeSoilBuf[si] = 54;
  }

  var uiEls = {
    tempSlider: document.getElementById('xr-temp-slider'),
    rhSlider: document.getElementById('xr-rh-slider'),
    soilSlider: document.getElementById('xr-soil-slider'),
    tempVal: document.getElementById('xr-temp-val'),
    rhVal: document.getElementById('xr-rh-val'),
    soilVal: document.getElementById('xr-soil-val'),
    vpdCard: document.getElementById('xr-vpd-card'),
    vpdVal: document.getElementById('xr-vpd-value'),
    vpdStatus: document.getElementById('xr-vpd-status'),
    vpdMarker: document.getElementById('xr-vpd-marker'),
    dewVal: document.getElementById('xr-dewpoint-val'),
    ndviVal: document.getElementById('xr-ndvi-val'),
    valveState: document.getElementById('xr-valve-state'),
    aiAdvisory: document.getElementById('xr-ai-advisory'),
    arVpd: document.getElementById('ar-hud-vpd'),
    arClimate: document.getElementById('ar-hud-climate'),
    arValve: document.getElementById('ar-hud-valve'),
    arNdvi: document.getElementById('ar-hud-ndvi'),
    inspTag: document.getElementById('insp-tag'),
    inspTitle: document.getElementById('insp-title'),
    inspDesc: document.getElementById('insp-desc'),
    inspSpecs: document.getElementById('insp-specs'),
    btnNodeAction: document.getElementById('btn-node-action')
  };

  function recomputePhysics() {
    var T = state.tempC;
    var RH = Math.max(10, Math.min(100, state.rh));
    // Saturation vapor pressure (kPa) via Tetens equation
    var es = 0.61078 * Math.exp((17.27 * T) / (T + 237.3));
    var vpd = es * (1 - RH / 100);
    // Magnus dew point approximation
    var gamma = Math.log(RH / 100) + (17.27 * T) / (237.3 + T);
    var td = (237.3 * gamma) / (17.27 - gamma);

    // Simulated NDVI crop vigor index (0.32..0.92)
    var vpdScore = Math.max(0, 1 - Math.abs(vpd - 1.0) / 1.45);
    var soilScore = Math.max(0, 1 - Math.abs(state.soil - 60) / 55);
    var ndvi = 0.34 + 0.56 * (0.55 * vpdScore + 0.45 * soilScore);

    state.vpd = vpd;
    state.dewPoint = td;
    state.ndvi = Math.max(0.28, Math.min(0.94, ndvi));

    var zone = 'optimal';
    var zoneText = 'เหมาะสมที่สุด';
    var advisory = '🤖 Edge AI: สมดุล VPD เหมาะสมต่อการสังเคราะห์แสงและการคายน้ำ';

    if (vpd < 0.6) {
      zone = 'low';
      zoneText = 'ชื้นสูง เสี่ยงเชื้อรา';
      advisory = '🤖 Edge AI: VPD ต่ำกว่า 0.6 kPa แนะนำเพิ่มการระบายอากาศในโรงเรือน';
    } else if (vpd > 1.45) {
      zone = 'high';
      zoneText = 'แห้งจัด ควรพ่นหมอก';
      advisory = state.irrigationOn
        ? '🤖 Edge AI: วาล์ว BV2012 กำลังพ่นหมอกลดความเครียดน้ำของพืช'
        : '🤖 Edge AI: VPD สูงเกิน 1.45 kPa แนะนำเปิดวาล์วพ่นน้ำลดอุณหภูมิ';
    } else if (state.soil < 35) {
      advisory = '🤖 Edge AI: ความชื้นดินต่ำกว่า 35% แนะนำเปิดระบบน้ำหยด BV2012-32';
    }

    if (uiEls.tempVal) uiEls.tempVal.textContent = T.toFixed(1) + ' °C';
    if (uiEls.rhVal) uiEls.rhVal.textContent = Math.round(RH) + ' %';
    if (uiEls.soilVal) uiEls.soilVal.textContent = Math.round(state.soil) + ' %';
    if (uiEls.vpdVal) uiEls.vpdVal.textContent = vpd.toFixed(2);
    if (uiEls.vpdStatus) uiEls.vpdStatus.textContent = zoneText;
    if (uiEls.vpdCard) uiEls.vpdCard.setAttribute('data-zone', zone);

    if (uiEls.vpdMarker) {
      var pct = Math.max(3, Math.min(97, (vpd / 2.6) * 100));
      uiEls.vpdMarker.style.left = pct.toFixed(1) + '%';
    }

    if (uiEls.dewVal) uiEls.dewVal.textContent = td.toFixed(1) + ' °C';
    if (uiEls.ndviVal) uiEls.ndviVal.textContent = state.ndvi.toFixed(2);
    if (uiEls.valveState) uiEls.valveState.textContent = state.irrigationOn ? 'เปิด 100%' : 'ปิด 0%';
    if (uiEls.aiAdvisory) uiEls.aiAdvisory.textContent = advisory;

    if (uiEls.arVpd) uiEls.arVpd.textContent = vpd.toFixed(2) + ' kPa';
    if (uiEls.arClimate) uiEls.arClimate.textContent = T.toFixed(1) + '°C · ' + Math.round(RH) + '%';
    if (uiEls.arValve) uiEls.arValve.textContent = state.irrigationOn ? 'SPRAY ACTIVE' : 'STANDBY';
    if (uiEls.arNdvi) uiEls.arNdvi.textContent = state.ndvi.toFixed(2);
  }

  function updateOscilloscope() {
    if (!scopeCtx) return;
    scopeTick++;
    if (scopeTick % 4 === 0) {
      var jitter = Math.sin(state.time * 2.7) * 0.02;
      scopeVpdBuf[scopeIndex] = Math.max(0.05, state.vpd + jitter);
      scopeSoilBuf[scopeIndex] = state.soil;
      scopeIndex = (scopeIndex + 1) % SCOPE_LEN;
    }

    var w = scopeCanvas.width;
    var h = scopeCanvas.height;
    scopeCtx.clearRect(0, 0, w, h);

    // Subtle grid
    scopeCtx.strokeStyle = 'rgba(0, 240, 255, 0.12)';
    scopeCtx.lineWidth = 1;
    scopeCtx.beginPath();
    scopeCtx.moveTo(0, h * 0.33);
    scopeCtx.lineTo(w, h * 0.33);
    scopeCtx.moveTo(0, h * 0.66);
    scopeCtx.lineTo(w, h * 0.66);
    scopeCtx.stroke();

    // Soil moisture curve (emerald)
    scopeCtx.strokeStyle = '#34d399';
    scopeCtx.lineWidth = 1.6;
    scopeCtx.beginPath();
    for (var i = 0; i < SCOPE_LEN; i++) {
      var idx = (scopeIndex + i) % SCOPE_LEN;
      var x = (i / (SCOPE_LEN - 1)) * w;
      var y = h - (scopeSoilBuf[idx] / 100) * (h - 10) - 5;
      if (i === 0) scopeCtx.moveTo(x, y);
      else scopeCtx.lineTo(x, y);
    }
    scopeCtx.stroke();

    // VPD curve (cyan)
    scopeCtx.strokeStyle = '#00f0ff';
    scopeCtx.lineWidth = 2;
    scopeCtx.beginPath();
    for (var j = 0; j < SCOPE_LEN; j++) {
      var idx2 = (scopeIndex + j) % SCOPE_LEN;
      var x2 = (j / (SCOPE_LEN - 1)) * w;
      var norm = Math.min(1, scopeVpdBuf[idx2] / 2.6);
      var y2 = h - norm * (h - 10) - 5;
      if (j === 0) scopeCtx.moveTo(x2, y2);
      else scopeCtx.lineTo(x2, y2);
    }
    scopeCtx.stroke();
  }

  /* ========================================================================
     4. HOTSPOT INSPECTOR & SELECTION
     ======================================================================== */
  function selectNode(nodeId, shouldFocus) {
    var node = HOTSPOTS[nodeId];
    if (!node) return;
    state.selectedNode = nodeId;
    state.pulseTimer = 1.0;

    if (shouldFocus) {
      cam.targetYaw = node.focusYaw;
      sfxLock();
    }

    HOTSPOT_KEYS.forEach(function (k) {
      var p = HOTSPOTS[k].pinEl;
      if (p) p.classList.toggle('is-selected', k === nodeId);
    });

    document.querySelectorAll('[data-select-node]').forEach(function (btn) {
      var active = btn.getAttribute('data-select-node') === nodeId;
      btn.classList.toggle('is-active', active);
      btn.setAttribute('aria-selected', active ? 'true' : 'false');
    });

    if (uiEls.inspTag) uiEls.inspTag.textContent = node.tag;
    if (uiEls.inspTitle) uiEls.inspTitle.textContent = node.title;
    if (uiEls.inspDesc) uiEls.inspDesc.textContent = node.desc;
    if (uiEls.btnNodeAction) uiEls.btnNodeAction.textContent = node.actionLabel;
    if (uiEls.inspSpecs) {
      uiEls.inspSpecs.innerHTML = node.specs.map(function (row) {
        return '<div><dt>' + row[0] + '</dt><dd>' + row[1] + '</dd></div>';
      }).join('');
    }
  }

  /* ========================================================================
     5. AR CAMERA PASSTHROUGH (WebRTC + Graceful Simulation Backdrop Fallback)
     ======================================================================== */
  var activeStream = null;

  function stopCamera() {
    if (activeStream) {
      activeStream.getTracks().forEach(function (t) { t.stop(); });
      activeStream = null;
    }
    if (videoEl) {
      videoEl.srcObject = null;
    }
    stageShell.classList.remove('is-ar-live');
  }

  function startCamera() {
    stopCamera();
    if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
      stageShell.classList.add('is-ar-sim');
      if (arStatusText) arStatusText.textContent = 'AR Simulation Backdrop · เบราว์เซอร์หรือโหมดนี้ไม่รองรับกล้อง';
      return;
    }
    if (arStatusText) arStatusText.textContent = 'กำลังขออนุญาตเชื่อมต่อกล้อง AR...';
    navigator.mediaDevices.getUserMedia({
      video: { facingMode: { ideal: state.facingMode } },
      audio: false
    }).then(function (stream) {
      if (state.mode !== 'ar') {
        stream.getTracks().forEach(function (t) { t.stop(); });
        return;
      }
      activeStream = stream;
      videoEl.srcObject = stream;
      videoEl.play().catch(function () {});
      stageShell.classList.remove('is-ar-sim');
      stageShell.classList.add('is-ar-live');
      if (arStatusText) {
        arStatusText.textContent = 'AR Camera Live · ' + (state.facingMode === 'environment' ? 'กล้องหลัง' : 'กล้องหน้า');
      }
    }).catch(function () {
      stageShell.classList.remove('is-ar-live');
      stageShell.classList.add('is-ar-sim');
      if (arStatusText) {
        arStatusText.textContent = 'AR Simulation Backdrop · ไม่พบกล้องหรือไม่ได้รับสิทธิ์';
      }
    });
  }

  function setLabMode(mode) {
    state.mode = mode;
    var isAr = mode === 'ar';
    stageShell.classList.toggle('is-ar-mode', isAr);
    document.getElementById('btn-mode-3d').classList.toggle('is-active', !isAr);
    document.getElementById('btn-mode-3d').setAttribute('aria-pressed', !isAr ? 'true' : 'false');
    document.getElementById('btn-mode-ar').classList.toggle('is-active', isAr);
    document.getElementById('btn-mode-ar').setAttribute('aria-pressed', isAr ? 'true' : 'false');

    if (isAr) {
      startCamera();
    } else {
      stopCamera();
      stageShell.classList.remove('is-ar-sim');
    }
    sfxClick();
  }

  /* ========================================================================
     6. GRACEFUL HTML5 3D PERSPECTIVE CANVAS ENGINE (Instant & Offline-Ready)
     ======================================================================== */
  var activeEngine = 'canvas'; // Upgrades to 'three' when Three.js ESM loads
  var ctx2d = fallbackCanvas.getContext('2d');
  var viewW = 900;
  var viewH = 560;

  // Pre-allocated droplets & mist particles (Zero-GC)
  var DROP_COUNT = 90;
  var dropX = new Float32Array(DROP_COUNT);
  var dropY = new Float32Array(DROP_COUNT);
  var dropZ = new Float32Array(DROP_COUNT);
  var dropSpeed = new Float32Array(DROP_COUNT);
  for (var d = 0; d < DROP_COUNT; d++) {
    dropX[d] = (Math.random() - 0.5) * 4.2;
    dropY[d] = 0.2 + Math.random() * 2.4;
    dropZ[d] = (Math.random() - 0.5) * 4.6;
    dropSpeed[d] = 1.6 + Math.random() * 1.4;
  }

  var MIST_COUNT = 26;
  var mistX = new Float32Array(MIST_COUNT);
  var mistY = new Float32Array(MIST_COUNT);
  var mistZ = new Float32Array(MIST_COUNT);
  var mistR = new Float32Array(MIST_COUNT);
  for (var m = 0; m < MIST_COUNT; m++) {
    mistX[m] = (Math.random() - 0.5) * 14;
    mistY[m] = 0.6 + Math.random() * 2.6;
    mistZ[m] = (Math.random() - 0.5) * 14;
    mistR[m] = 32 + Math.random() * 44;
  }

  // Reusable projection result object
  var _proj = { x: 0, y: 0, z: 0, visible: false };

  function projectPoint(wx, wy, wz) {
    var cosY = Math.cos(cam.yaw);
    var sinY = Math.sin(cam.yaw);
    var cosP = Math.cos(cam.pitch);
    var sinP = Math.sin(cam.pitch);

    var tx = wx;
    var ty = wy - cam.targetY;
    var tz = wz;

    var rx = tx * cosY - tz * sinY;
    var rz1 = tx * sinY + tz * cosY;

    var ry = ty * cosP - rz1 * sinP;
    var rz = ty * sinP + rz1 * cosP + cam.distance;

    if (rz < 0.4) {
      _proj.visible = false;
      return _proj;
    }
    var fovScale = Math.min(viewW, viewH) * 0.88;
    _proj.x = viewW * 0.5 + (rx / rz) * fovScale;
    _proj.y = viewH * 0.54 - (ry / rz) * fovScale;
    _proj.z = rz;
    _proj.visible = true;
    return _proj;
  }

  function drawLine3D(x1, y1, z1, x2, y2, z2) {
    var p1 = projectPoint(x1, y1, z1);
    var a1x = p1.x;
    var a1y = p1.y;
    var v1 = p1.visible;
    var p2 = projectPoint(x2, y2, z2);
    if (!v1 || !p2.visible) return;
    ctx2d.beginPath();
    ctx2d.moveTo(a1x, a1y);
    ctx2d.lineTo(p2.x, p2.y);
    ctx2d.stroke();
  }

  function drawPoly3D(pts, fillStyle, strokeStyle) {
    ctx2d.beginPath();
    for (var i = 0; i < pts.length; i++) {
      var p = projectPoint(pts[i][0], pts[i][1], pts[i][2]);
      if (!p.visible) return;
      if (i === 0) ctx2d.moveTo(p.x, p.y);
      else ctx2d.lineTo(p.x, p.y);
    }
    ctx2d.closePath();
    if (fillStyle) {
      ctx2d.fillStyle = fillStyle;
      ctx2d.fill();
    }
    if (strokeStyle) {
      ctx2d.strokeStyle = strokeStyle;
      ctx2d.stroke();
    }
  }

  function getCropColor() {
    if (state.shader === 'thermal') {
      return state.tempC > 30 ? 'rgba(255, 92, 51, 0.88)' : 'rgba(251, 191, 36, 0.85)';
    }
    if (state.shader === 'ndvi') {
      return state.ndvi >= 0.7 ? 'rgba(34, 197, 94, 0.92)' : 'rgba(250, 204, 21, 0.9)';
    }
    return state.isNight ? 'rgba(20, 125, 92, 0.88)' : 'rgba(34, 197, 128, 0.9)';
  }

  function renderCanvasFallback(dt) {
    if (!ctx2d) return;
    ctx2d.clearRect(0, 0, viewW, viewH);

    // Sky backdrop only in 3D mode (keep transparent in AR camera mode)
    if (state.mode === '3d') {
      var grad = ctx2d.createLinearGradient(0, 0, 0, viewH);
      if (state.isNight) {
        grad.addColorStop(0, '#020612');
        grad.addColorStop(0.55, '#07172a');
        grad.addColorStop(1, '#05141c');
      } else {
        grad.addColorStop(0, '#0b2942');
        grad.addColorStop(0.5, '#123e54');
        grad.addColorStop(1, '#091f24');
      }
      ctx2d.fillStyle = grad;
      ctx2d.fillRect(0, 0, viewW, viewH);

      // Omkoi Highland mountain silhouettes
      ctx2d.fillStyle = state.isNight ? 'rgba(8, 25, 42, 0.8)' : 'rgba(13, 54, 62, 0.62)';
      ctx2d.beginPath();
      ctx2d.moveTo(0, viewH * 0.62);
      ctx2d.lineTo(viewW * 0.16, viewH * 0.43);
      ctx2d.lineTo(viewW * 0.35, viewH * 0.54);
      ctx2d.lineTo(viewW * 0.56, viewH * 0.39);
      ctx2d.lineTo(viewW * 0.78, viewH * 0.5);
      ctx2d.lineTo(viewW, viewH * 0.42);
      ctx2d.lineTo(viewW, viewH);
      ctx2d.lineTo(0, viewH);
      ctx2d.closePath();
      ctx2d.fill();
    }

    // Ground platform & cyber grid
    drawPoly3D(
      [[-5.5, 0, -5.5], [5.5, 0, -5.5], [5.5, 0, 5.5], [-5.5, 0, 5.5]],
      state.mode === 'ar' ? 'rgba(6, 26, 36, 0.38)' : 'rgba(9, 28, 36, 0.85)',
      'rgba(0, 240, 255, 0.25)'
    );

    ctx2d.strokeStyle = 'rgba(0, 240, 255, 0.14)';
    ctx2d.lineWidth = 1;
    for (var g = -5; g <= 5; g++) {
      drawLine3D(g, 0.01, -5, g, 0.01, 5);
      drawLine3D(-5, 0.01, g, 5, 0.01, g);
    }

    // 3 Raised Crop Beds + Plants
    var cropCol = getCropColor();
    var bedXs = [-1.4, 0, 1.4];
    for (var b = 0; b < 3; b++) {
      var bx = bedXs[b];
      drawPoly3D(
        [[bx - 0.42, 0.25, -2.1], [bx + 0.42, 0.25, -2.1], [bx + 0.42, 0.25, 2.1], [bx - 0.42, 0.25, 2.1]],
        'rgba(62, 42, 28, 0.92)',
        'rgba(185, 215, 138, 0.35)'
      );
      for (var r = -1.7; r <= 1.71; r += 0.68) {
        var sway = Math.sin(state.time * 2.1 + b + r) * 0.05;
        var pp = projectPoint(bx + sway, 0.62, r);
        if (pp.visible) {
          var rad = Math.max(4, (0.28 / pp.z) * Math.min(viewW, viewH) * 0.88);
          ctx2d.fillStyle = cropCol;
          ctx2d.beginPath();
          ctx2d.arc(pp.x, pp.y, rad, 0, Math.PI * 2);
          ctx2d.fill();
        }
      }
    }

    // Smart Greenhouse Arched Structure (5 ribs)
    var ribZs = [-2.6, -1.3, 0, 1.3, 2.6];
    ctx2d.lineWidth = 2;
    for (var rzIdx = 0; rzIdx < ribZs.length; rzIdx++) {
      var zPos = ribZs[rzIdx];
      ctx2d.strokeStyle = 'rgba(0, 240, 255, 0.65)';
      drawLine3D(-2.4, 0, zPos, -2.4, 1.7, zPos);
      drawLine3D(2.4, 0, zPos, 2.4, 1.7, zPos);
      var segs = 10;
      for (var s = 0; s < segs; s++) {
        var a1 = Math.PI - (s / segs) * Math.PI;
        var a2 = Math.PI - ((s + 1) / segs) * Math.PI;
        drawLine3D(
          Math.cos(a1) * 2.4, 1.7 + Math.sin(a1) * 1.45, zPos,
          Math.cos(a2) * 2.4, 1.7 + Math.sin(a2) * 1.45, zPos
        );
      }
    }
    // Roof purlins
    ctx2d.strokeStyle = 'rgba(148, 232, 255, 0.45)';
    ctx2d.lineWidth = 1.4;
    drawLine3D(0, 3.15, -2.6, 0, 3.15, 2.6);
    drawLine3D(-2.4, 1.7, -2.6, -2.4, 1.7, 2.6);
    drawLine3D(2.4, 1.7, -2.6, 2.4, 1.7, 2.6);
    drawLine3D(-1.7, 2.72, -2.6, -1.7, 2.72, 2.6);
    drawLine3D(1.7, 2.72, -2.6, 1.7, 2.72, 2.6);

    // GLOBE Weather Mast (outside right-back)
    ctx2d.strokeStyle = '#e2e8f0';
    ctx2d.lineWidth = 3;
    drawLine3D(4.35, 0, -1.9, 4.35, 3.3, -1.9);
    drawLine3D(3.85, 2.8, -1.9, 4.85, 2.8, -1.9);

    // AI Edge Solar Node (outside left-back)
    ctx2d.strokeStyle = '#34d399';
    ctx2d.lineWidth = 2.5;
    drawLine3D(-3.85, 0, -2.05, -3.85, 1.85, -2.05);
    drawPoly3D(
      [[-4.3, 1.95, -2.35], [-3.4, 1.95, -2.35], [-3.4, 1.7, -1.75], [-4.3, 1.7, -1.75]],
      'rgba(14, 165, 233, 0.72)',
      '#00f0ff'
    );

    // Irrigation Water Droplets
    if (state.irrigationOn) {
      ctx2d.strokeStyle = 'rgba(56, 189, 248, 0.85)';
      ctx2d.lineWidth = 1.6;
      for (var k = 0; k < DROP_COUNT; k++) {
        dropY[k] -= dropSpeed[k] * dt;
        if (dropY[k] < 0.25) dropY[k] = 2.55;
        drawLine3D(dropX[k], dropY[k], dropZ[k], dropX[k], dropY[k] - 0.18, dropZ[k]);
      }
    }

    // Highland Mist Particles
    if (state.mistOn) {
      for (var mi = 0; mi < MIST_COUNT; mi++) {
        mistX[mi] += dt * 0.42;
        if (mistX[mi] > 7) mistX[mi] = -7;
        var mp = projectPoint(mistX[mi], mistY[mi], mistZ[mi]);
        if (mp.visible) {
          ctx2d.fillStyle = state.isNight ? 'rgba(148, 197, 255, 0.08)' : 'rgba(224, 247, 255, 0.1)';
          ctx2d.beginPath();
          ctx2d.arc(mp.x, mp.y, mistR[mi] * (8 / mp.z), 0, Math.PI * 2);
          ctx2d.fill();
        }
      }
    }

    // Project 4 AR Hotspot Pins
    for (var h = 0; h < HOTSPOT_KEYS.length; h++) {
      var node = HOTSPOTS[HOTSPOT_KEYS[h]];
      var hp = projectPoint(node.x, node.y, node.z);
      if (node.pinEl) {
        if (hp.visible) {
          node.pinEl.style.opacity = '1';
          node.pinEl.style.left = hp.x.toFixed(1) + 'px';
          node.pinEl.style.top = hp.y.toFixed(1) + 'px';
        } else {
          node.pinEl.style.opacity = '0';
        }
      }
    }
  }

  /* ========================================================================
     7. THREE.JS PBR 3D ENGINE (Dynamic ESM Upgrade with Graceful Fallback)
     ======================================================================== */
  var threeCtx = null;

  function initThreeUpgrade() {
    var timeoutId = setTimeout(function () {
      if (activeEngine !== 'three' && engineStatusEl) {
        engineStatusEl.textContent = '3D Perspective Canvas (Offline-Ready)';
      }
    }, 4000);

    import('https://cdn.jsdelivr.net/npm/three@0.162.0/build/three.module.js')
      .then(function (THREE) {
        clearTimeout(timeoutId);
        try {
          buildThreeScene(THREE);
        } catch (err) {
          if (engineStatusEl) {
            engineStatusEl.textContent = '3D Perspective Canvas (Fallback)';
          }
        }
      })
      .catch(function () {
        clearTimeout(timeoutId);
        if (engineStatusEl) {
          engineStatusEl.textContent = '3D Perspective Canvas (Offline Mode)';
        }
      });
  }

  function buildThreeScene(THREE) {
    var renderer = new THREE.WebGLRenderer({ antialias: true, alpha: true, powerPreference: 'high-performance' });
    renderer.setPixelRatio(Math.min(window.devicePixelRatio || 1, 2));
    renderer.setSize(viewW, viewH);
    renderer.shadowMap.enabled = true;
    renderer.shadowMap.type = THREE.PCFSoftShadowMap;

    var scene = new THREE.Scene();
    var fog = new THREE.FogExp2(0x0b2234, 0.032);
    scene.fog = fog;

    var camera = new THREE.PerspectiveCamera(46, viewW / Math.max(1, viewH), 0.1, 120);

    // Lighting
    var hemiLight = new THREE.HemisphereLight(0x8be9fd, 0x132a1e, 0.9);
    scene.add(hemiLight);

    var sunLight = new THREE.DirectionalLight(0xfff7e6, 1.65);
    sunLight.position.set(10, 14, 9);
    sunLight.castShadow = true;
    sunLight.shadow.mapSize.width = 1024;
    sunLight.shadow.mapSize.height = 1024;
    scene.add(sunLight);

    var cyanAccent = new THREE.PointLight(0x00f0ff, 1.4, 16);
    cyanAccent.position.set(0, 2.8, 0);
    scene.add(cyanAccent);

    // Highland Terrain Disc + Cyber Grid
    var groundGeo = new THREE.CylinderGeometry(16, 18, 0.6, 48);
    var groundMat = new THREE.MeshStandardMaterial({ color: 0x0f2a28, roughness: 0.92, metalness: 0.08 });
    var ground = new THREE.Mesh(groundGeo, groundMat);
    ground.position.y = -0.3;
    ground.receiveShadow = true;
    scene.add(ground);

    var grid = new THREE.GridHelper(16, 24, 0x00f0ff, 0x124e5e);
    grid.position.y = 0.01;
    grid.material.opacity = 0.28;
    grid.material.transparent = true;
    scene.add(grid);

    // Omkoi Highland Mountain Silhouettes around perimeter
    var mountainGroup = new THREE.Group();
    var mtnMat = new THREE.MeshStandardMaterial({ color: 0x11363c, roughness: 0.95, flatShading: true });
    var mtnCoords = [
      [-11, 2.8, -12, 6.2, 5.6],
      [-3, 3.6, -15, 7.8, 7.2],
      [7, 3.1, -13, 6.5, 6.2],
      [13, 2.4, -7, 5.4, 4.8],
      [-13, 2.2, -3, 5.0, 4.5]
    ];
    for (var mc = 0; mc < mtnCoords.length; mc++) {
      var mGeo = new THREE.ConeGeometry(mtnCoords[mc][3], mtnCoords[mc][4], 6);
      var mMesh = new THREE.Mesh(mGeo, mtnMat);
      mMesh.position.set(mtnCoords[mc][0], mtnCoords[mc][1] - 0.3, mtnCoords[mc][2]);
      mountainGroup.add(mMesh);
    }
    scene.add(mountainGroup);

    // Smart Greenhouse Structure
    var ghGroup = new THREE.Group();
    var frameMat = new THREE.MeshStandardMaterial({ color: 0x94a3b8, metalness: 0.85, roughness: 0.25 });
    var glassMat = new THREE.MeshPhysicalMaterial({
      color: 0xa5f3fc,
      transparent: true,
      opacity: 0.22,
      roughness: 0.12,
      metalness: 0.05,
      side: THREE.DoubleSide
    });

    // Concrete base curb
    var baseMat = new THREE.MeshStandardMaterial({ color: 0x1e293b, roughness: 0.8 });
    var baseSlab = new THREE.Mesh(new THREE.BoxGeometry(5.2, 0.12, 5.8), baseMat);
    baseSlab.position.y = 0.06;
    baseSlab.receiveShadow = true;
    ghGroup.add(baseSlab);

    // 5 Arched Steel Ribs
    var archGeo = new THREE.TorusGeometry(2.4, 0.055, 8, 28, Math.PI);
    var pillarGeo = new THREE.CylinderGeometry(0.055, 0.055, 1.7, 10);
    var ribZs = [-2.6, -1.3, 0, 1.3, 2.6];
    for (var r = 0; r < ribZs.length; r++) {
      var arch = new THREE.Mesh(archGeo, frameMat);
      arch.position.set(0, 1.7, ribZs[r]);
      ghGroup.add(arch);

      var pL = new THREE.Mesh(pillarGeo, frameMat);
      pL.position.set(-2.4, 0.85, ribZs[r]);
      ghGroup.add(pL);

      var pR = new THREE.Mesh(pillarGeo, frameMat);
      pR.position.set(2.4, 0.85, ribZs[r]);
      ghGroup.add(pR);
    }

    // Translucent Arched Polycarbonate Roof
    var roofGeo = new THREE.CylinderGeometry(2.42, 2.42, 5.2, 28, 1, true, 0, Math.PI);
    var roofMesh = new THREE.Mesh(roofGeo, glassMat);
    roofMesh.rotation.z = Math.PI / 2;
    roofMesh.rotation.y = Math.PI / 2;
    roofMesh.position.y = 1.7;
    ghGroup.add(roofMesh);

    // Side translucent walls
    var wallGeo = new THREE.PlaneGeometry(5.2, 1.65);
    var wallL = new THREE.Mesh(wallGeo, glassMat);
    wallL.rotation.y = Math.PI / 2;
    wallL.position.set(-2.4, 0.88, 0);
    ghGroup.add(wallL);

    var wallR = new THREE.Mesh(wallGeo, glassMat);
    wallR.rotation.y = Math.PI / 2;
    wallR.position.set(2.4, 0.88, 0);
    ghGroup.add(wallR);

    // 3 Raised Crop Beds + Foliage
    var soilMat = new THREE.MeshStandardMaterial({ color: 0x3f2a1d, roughness: 0.95 });
    var bedWallMat = new THREE.MeshStandardMaterial({ color: 0x334155, roughness: 0.6 });
    var cropMat = new THREE.MeshStandardMaterial({ color: 0x22c55e, roughness: 0.65, emissive: 0x052e16, emissiveIntensity: 0.35 });
    var cropMeshes = [];
    var bedXs = [-1.45, 0, 1.45];

    for (var bi = 0; bi < bedXs.length; bi++) {
      var bx = bedXs[bi];
      var bed = new THREE.Mesh(new THREE.BoxGeometry(0.86, 0.32, 4.4), bedWallMat);
      bed.position.set(bx, 0.22, 0);
      bed.castShadow = true;
      bed.receiveShadow = true;
      ghGroup.add(bed);

      var soilTop = new THREE.Mesh(new THREE.BoxGeometry(0.76, 0.06, 4.25), soilMat);
      soilTop.position.set(bx, 0.39, 0);
      ghGroup.add(soilTop);

      for (var zc = -1.75; zc <= 1.76; zc += 0.7) {
        var plant = new THREE.Mesh(new THREE.DodecahedronGeometry(0.24, 0), cropMat);
        plant.position.set(bx, 0.62, zc);
        plant.castShadow = true;
        ghGroup.add(plant);
        cropMeshes.push(plant);
      }
    }

    // NODE 01: ESP32 HandySense Box
    var espBox = new THREE.Mesh(
      new THREE.BoxGeometry(0.42, 0.56, 0.24),
      new THREE.MeshStandardMaterial({ color: 0xf8fafc, roughness: 0.35, metalness: 0.2 })
    );
    espBox.position.set(HOTSPOTS.esp32.x, HOTSPOTS.esp32.y, HOTSPOTS.esp32.z);
    ghGroup.add(espBox);

    var espLed = new THREE.Mesh(
      new THREE.SphereGeometry(0.06, 12, 12),
      new THREE.MeshStandardMaterial({ color: 0x00f0ff, emissive: 0x00f0ff, emissiveIntensity: 2.2 })
    );
    espLed.position.set(HOTSPOTS.esp32.x, HOTSPOTS.esp32.y + 0.14, HOTSPOTS.esp32.z + 0.13);
    ghGroup.add(espLed);

    // NODE 02: GLOBE Weather Mast + Spinning Anemometer
    var mastPole = new THREE.Mesh(new THREE.CylinderGeometry(0.06, 0.08, 3.4, 12), frameMat);
    mastPole.position.set(HOTSPOTS.weather.x, 1.7, HOTSPOTS.weather.z);
    scene.add(mastPole);

    var anemometer = new THREE.Group();
    anemometer.position.set(HOTSPOTS.weather.x, 3.4, HOTSPOTS.weather.z);
    var arm1 = new THREE.Mesh(new THREE.BoxGeometry(0.75, 0.04, 0.04), frameMat);
    var arm2 = new THREE.Mesh(new THREE.BoxGeometry(0.04, 0.04, 0.75), frameMat);
    anemometer.add(arm1, arm2);
    scene.add(anemometer);

    // NODE 03: BV2012-32 Motorized Valve
    var valveMat = new THREE.MeshStandardMaterial({ color: 0x0284c7, metalness: 0.65, roughness: 0.3 });
    var valveBody = new THREE.Mesh(new THREE.CylinderGeometry(0.2, 0.2, 0.42, 16), valveMat);
    valveBody.position.set(HOTSPOTS.valve.x, HOTSPOTS.valve.y, HOTSPOTS.valve.z);
    scene.add(valveBody);

    var valveIndicator = new THREE.Mesh(
      new THREE.BoxGeometry(0.45, 0.08, 0.1),
      new THREE.MeshStandardMaterial({ color: 0xfbbf24, emissive: 0xd97706, emissiveIntensity: 0.8 })
    );
    valveIndicator.position.set(HOTSPOTS.valve.x, HOTSPOTS.valve.y + 0.26, HOTSPOTS.valve.z);
    scene.add(valveIndicator);

    // NODE 04: AI Edge Solar Node
    var edgePost = new THREE.Mesh(new THREE.CylinderGeometry(0.06, 0.06, 1.8, 10), frameMat);
    edgePost.position.set(HOTSPOTS.edgeai.x, 0.9, HOTSPOTS.edgeai.z);
    scene.add(edgePost);

    var solarPanel = new THREE.Mesh(
      new THREE.BoxGeometry(0.95, 0.05, 0.65),
      new THREE.MeshStandardMaterial({ color: 0x0ea5e9, metalness: 0.85, roughness: 0.2, emissive: 0x0369a1, emissiveIntensity: 0.3 })
    );
    solarPanel.position.set(HOTSPOTS.edgeai.x, HOTSPOTS.edgeai.y, HOTSPOTS.edgeai.z);
    solarPanel.rotation.x = 0.42;
    scene.add(solarPanel);

    scene.add(ghGroup);

    // Irrigation Spray Points (Pre-allocated Float32Array)
    var sprayCount = 260;
    var sprayPositions = new Float32Array(sprayCount * 3);
    for (var sp = 0; sp < sprayCount; sp++) {
      sprayPositions[sp * 3] = (Math.random() - 0.5) * 3.8;
      sprayPositions[sp * 3 + 1] = 0.45 + Math.random() * 2.15;
      sprayPositions[sp * 3 + 2] = (Math.random() - 0.5) * 4.4;
    }
    var sprayGeo = new THREE.BufferGeometry();
    sprayGeo.setAttribute('position', new THREE.BufferAttribute(sprayPositions, 3));
    var sprayMat = new THREE.PointsMaterial({ color: 0x38bdf8, size: 0.09, transparent: true, opacity: 0.85 });
    var sprayPoints = new THREE.Points(sprayGeo, sprayMat);
    sprayPoints.visible = false;
    scene.add(sprayPoints);

    // Highland Mist Points
    var mistCount = 120;
    var mistPos = new Float32Array(mistCount * 3);
    for (var mp = 0; mp < mistCount; mp++) {
      mistPos[mp * 3] = (Math.random() - 0.5) * 16;
      mistPos[mp * 3 + 1] = 0.5 + Math.random() * 3.5;
      mistPos[mp * 3 + 2] = (Math.random() - 0.5) * 16;
    }
    var mistGeo = new THREE.BufferGeometry();
    mistGeo.setAttribute('position', new THREE.BufferAttribute(mistPos, 3));
    var mistMat = new THREE.PointsMaterial({ color: 0xe0f2fe, size: 0.45, transparent: true, opacity: 0.26 });
    var mistPoints = new THREE.Points(mistGeo, mistMat);
    scene.add(mistPoints);

    // Pre-allocated vector for hotspot projection
    var projVec = new THREE.Vector3();

    // Swap canvas into viewport
    fallbackCanvas.style.display = 'none';
    viewport.appendChild(renderer.domElement);
    activeEngine = 'three';
    if (engineStatusEl) {
      engineStatusEl.textContent = 'Three.js WebGL PBR · 60 FPS';
    }

    threeCtx = {
      THREE: THREE,
      renderer: renderer,
      scene: scene,
      camera: camera,
      fog: fog,
      hemiLight: hemiLight,
      sunLight: sunLight,
      cyanAccent: cyanAccent,
      cropMat: cropMat,
      cropMeshes: cropMeshes,
      anemometer: anemometer,
      valveIndicator: valveIndicator,
      sprayPoints: sprayPoints,
      sprayPositions: sprayPositions,
      sprayCount: sprayCount,
      mistPoints: mistPoints,
      mistPos: mistPos,
      mistCount: mistCount,
      mountainGroup: mountainGroup,
      ground: ground,
      projVec: projVec
    };
  }

  function renderThree(dt) {
    var t = threeCtx;
    if (!t) return;

    // Position camera from shared orbit state
    var horiz = cam.distance * Math.cos(cam.pitch);
    t.camera.position.set(
      Math.sin(cam.yaw) * horiz,
      cam.targetY + Math.sin(cam.pitch) * cam.distance,
      Math.cos(cam.yaw) * horiz
    );
    t.camera.lookAt(0, cam.targetY, 0);

    // Day / Night & AR Background adaptation
    var isAr = state.mode === 'ar';
    t.ground.visible = !isAr;
    t.mountainGroup.visible = !isAr;
    t.scene.fog = isAr ? null : t.fog;
    if (!isAr) {
      t.fog.color.setHex(state.isNight ? 0x030b16 : 0x0c2c3f);
      t.fog.density = state.mistOn ? 0.036 : 0.014;
      t.renderer.setClearColor(state.isNight ? 0x030914 : 0x0d3045, 1);
    } else {
      t.renderer.setClearColor(0x000000, 0);
    }

    t.sunLight.intensity = state.isNight ? 0.45 : 1.7;
    t.sunLight.color.setHex(state.isNight ? 0x60a5fa : 0xfff7e6);
    t.hemiLight.intensity = state.isNight ? 0.45 : 0.95;

    // Shader-driven crop material colors
    if (state.shader === 'thermal') {
      var hot = state.tempC > 29;
      t.cropMat.color.setHex(hot ? 0xff4500 : 0xfacc15);
      t.cropMat.emissive.setHex(hot ? 0x991b1b : 0x92400e);
      t.cropMat.emissiveIntensity = 0.75;
    } else if (state.shader === 'ndvi') {
      t.cropMat.color.setHex(state.ndvi >= 0.7 ? 0x22c55e : 0xeab308);
      t.cropMat.emissive.setHex(state.ndvi >= 0.7 ? 0x15803d : 0xa16207);
      t.cropMat.emissiveIntensity = 0.85;
    } else {
      t.cropMat.color.setHex(0x22c55e);
      t.cropMat.emissive.setHex(0x064e3b);
      t.cropMat.emissiveIntensity = 0.28;
    }

    // Animate anemometer & valve indicator
    t.anemometer.rotation.y += dt * (state.mistOn ? 3.2 : 1.8);
    var targetValveRot = state.irrigationOn ? Math.PI / 2 : 0;
    t.valveIndicator.rotation.y += (targetValveRot - t.valveIndicator.rotation.y) * Math.min(1, dt * 8);

    // Gentle crop breathing
    for (var ci = 0; ci < t.cropMeshes.length; ci++) {
      var s = 1 + Math.sin(state.time * 2.2 + ci * 0.5) * 0.04;
      t.cropMeshes[ci].scale.set(s, s, s);
    }

    // Irrigation Spray droplets
    t.sprayPoints.visible = state.irrigationOn;
    if (state.irrigationOn) {
      var arr = t.sprayPositions;
      for (var i = 0; i < t.sprayCount; i++) {
        var yi = i * 3 + 1;
        arr[yi] -= dt * 2.2;
        if (arr[yi] < 0.42) arr[yi] = 2.55;
      }
      t.sprayPoints.geometry.attributes.position.needsUpdate = true;
    }

    // Highland Mist drift
    t.mistPoints.visible = state.mistOn;
    if (state.mistOn) {
      var marr = t.mistPos;
      for (var m = 0; m < t.mistCount; m++) {
        var xi = m * 3;
        marr[xi] += dt * 0.45;
        if (marr[xi] > 8) marr[xi] = -8;
      }
      t.mistPoints.geometry.attributes.position.needsUpdate = true;
    }

    t.renderer.render(t.scene, t.camera);

    // Project 4 AR Hotspot pins to 2D overlay coordinates
    for (var h = 0; h < HOTSPOT_KEYS.length; h++) {
      var node = HOTSPOTS[HOTSPOT_KEYS[h]];
      if (!node.pinEl) continue;
      t.projVec.set(node.x, node.y, node.z);
      t.projVec.project(t.camera);
      if (t.projVec.z < 1) {
        var px = (t.projVec.x * 0.5 + 0.5) * viewW;
        var py = (-t.projVec.y * 0.5 + 0.5) * viewH;
        node.pinEl.style.opacity = '1';
        node.pinEl.style.left = px.toFixed(1) + 'px';
        node.pinEl.style.top = py.toFixed(1) + 'px';
      } else {
        node.pinEl.style.opacity = '0';
      }
    }
  }

  /* ========================================================================
     8. MAIN ANIMATION LOOP & RESIZE HANDLER
     ======================================================================== */
  function resizeViewport() {
    var rect = viewport.getBoundingClientRect();
    viewW = Math.max(300, Math.floor(rect.width));
    viewH = Math.max(300, Math.floor(rect.height));
    fallbackCanvas.width = viewW;
    fallbackCanvas.height = viewH;
    if (threeCtx) {
      threeCtx.camera.aspect = viewW / viewH;
      threeCtx.camera.updateProjectionMatrix();
      threeCtx.renderer.setSize(viewW, viewH);
    }
  }

  var lastTs = performance.now();
  function animate(ts) {
    requestAnimationFrame(animate);
    var dt = Math.min(0.05, (ts - lastTs) / 1000);
    lastTs = ts;
    state.time += dt;

    if (state.autoRotate && !cam.isDragging) {
      cam.targetYaw += dt * 0.16;
    }

    // Smooth camera damping
    var damp = Math.min(1, dt * 8);
    cam.yaw += (cam.targetYaw - cam.yaw) * damp;
    cam.pitch += (cam.targetPitch - cam.pitch) * damp;
    cam.distance += (cam.targetDistance - cam.distance) * damp;
    cam.targetY += (cam.desiredTargetY - cam.targetY) * damp;

    // Gentle live micro-climate feedback when irrigation spray is active
    if (state.irrigationOn && state.soil < 88) {
      state.soil = Math.min(88, state.soil + dt * 0.9);
      if (uiEls.soilSlider) uiEls.soilSlider.value = String(Math.round(state.soil));
      recomputePhysics();
    }

    if (activeEngine === 'three' && threeCtx) {
      renderThree(dt);
    } else {
      renderCanvasFallback(dt);
    }

    updateOscilloscope();
  }

  /* ========================================================================
     9. INTERACTIVE CONTROLS & POINTER EVENTS
     ======================================================================== */
  // Drag-to-orbit (Pointer Events for unified Mouse + Touch)
  viewport.addEventListener('pointerdown', function (e) {
    cam.isDragging = true;
    cam.lastX = e.clientX;
    cam.lastY = e.clientY;
    viewport.setPointerCapture(e.pointerId);
  });

  viewport.addEventListener('pointermove', function (e) {
    if (!cam.isDragging) return;
    var dx = e.clientX - cam.lastX;
    var dy = e.clientY - cam.lastY;
    cam.lastX = e.clientX;
    cam.lastY = e.clientY;
    cam.targetYaw -= dx * 0.007;
    cam.targetPitch = Math.max(0.06, Math.min(1.25, cam.targetPitch + dy * 0.006));
  });

  function endDrag() { cam.isDragging = false; }
  viewport.addEventListener('pointerup', endDrag);
  viewport.addEventListener('pointercancel', endDrag);

  viewport.addEventListener('wheel', function (e) {
    e.preventDefault();
    cam.targetDistance = Math.max(5.5, Math.min(20, cam.targetDistance + e.deltaY * 0.008));
  }, { passive: false });

  // Mode buttons
  document.getElementById('btn-mode-3d').addEventListener('click', function () { setLabMode('3d'); });
  document.getElementById('btn-mode-ar').addEventListener('click', function () { setLabMode('ar'); });

  // AR Camera controls
  document.getElementById('btn-ar-flip').addEventListener('click', function () {
    state.facingMode = state.facingMode === 'environment' ? 'user' : 'environment';
    if (state.mode === 'ar') startCamera();
    sfxClick();
  });
  document.getElementById('btn-ar-retry').addEventListener('click', function () {
    if (state.mode === 'ar') startCamera();
    sfxClick();
  });

  // Web Audio Toggle
  var btnAudio = document.getElementById('btn-audio-toggle');
  var audioLabel = document.getElementById('audio-toggle-label');
  btnAudio.addEventListener('click', function () {
    state.audioOn = !state.audioOn;
    btnAudio.classList.toggle('is-active', state.audioOn);
    btnAudio.setAttribute('aria-pressed', state.audioOn ? 'true' : 'false');
    btnAudio.querySelector('.xr-mode-ico').textContent = state.audioOn ? '🔊' : '🔇';
    if (audioLabel) audioLabel.textContent = state.audioOn ? 'เสียงซินธ์ เปิด' : 'เสียงซินธ์ ปิด';
    if (state.audioOn) sfxLock();
  });

  // Collapsible Panels & Zen Mode
  var panelLeft = document.getElementById('xr-panel-left');
  var panelRight = document.getElementById('xr-panel-right');
  var pillLeft = document.getElementById('btn-expand-left');
  var pillRight = document.getElementById('btn-expand-right');
  var btnZen = document.getElementById('btn-zen-mode');

  function syncPanels() {
    panelLeft.classList.toggle('is-collapsed', state.leftCollapsed);
    panelRight.classList.toggle('is-collapsed', state.rightCollapsed);
    pillLeft.classList.toggle('is-visible', state.leftCollapsed);
    pillRight.classList.toggle('is-visible', state.rightCollapsed);
    state.zenMode = state.leftCollapsed && state.rightCollapsed;
    btnZen.classList.toggle('is-active', state.zenMode);
    btnZen.setAttribute('aria-pressed', state.zenMode ? 'true' : 'false');
  }

  document.getElementById('btn-collapse-left').addEventListener('click', function () { state.leftCollapsed = true; syncPanels(); sfxClick(); });
  document.getElementById('btn-expand-left').addEventListener('click', function () { state.leftCollapsed = false; syncPanels(); sfxClick(); });
  document.getElementById('btn-collapse-right').addEventListener('click', function () { state.rightCollapsed = true; syncPanels(); sfxClick(); });
  document.getElementById('btn-expand-right').addEventListener('click', function () { state.rightCollapsed = false; syncPanels(); sfxClick(); });
  btnZen.addEventListener('click', function () {
    var next = !state.zenMode;
    state.leftCollapsed = next;
    state.rightCollapsed = next;
    syncPanels();
    sfxClick();
  });

  document.addEventListener('keydown', function (e) {
    if (e.target && (e.target.tagName === 'INPUT' || e.target.tagName === 'TEXTAREA')) return;
    if (e.key === 'h' || e.key === 'H') {
      var next = !state.zenMode;
      state.leftCollapsed = next;
      state.rightCollapsed = next;
      syncPanels();
    }
  });

  // Environment Toggles
  var btnDayNight = document.getElementById('btn-day-night');
  btnDayNight.addEventListener('click', function () {
    state.isNight = !state.isNight;
    btnDayNight.setAttribute('aria-pressed', state.isNight ? 'true' : 'false');
    btnDayNight.innerHTML = state.isNight ? '<span>🌙 กลางคืน</span>' : '<span>☀️ กลางวัน</span>';
    sfxClick();
  });

  var btnMist = document.getElementById('btn-mist-toggle');
  function toggleMist() {
    state.mistOn = !state.mistOn;
    btnMist.classList.toggle('is-active', state.mistOn);
    btnMist.setAttribute('aria-pressed', state.mistOn ? 'true' : 'false');
    btnMist.innerHTML = state.mistOn ? '<span>🌫️ หมอกดอย เปิด</span>' : '<span>🌫️ หมอกดอย ปิด</span>';
    sfxClick();
  }
  btnMist.addEventListener('click', toggleMist);

  var btnIrrigation = document.getElementById('btn-irrigation-toggle');
  function toggleIrrigation() {
    state.irrigationOn = !state.irrigationOn;
    btnIrrigation.classList.toggle('is-spray-on', state.irrigationOn);
    btnIrrigation.setAttribute('aria-pressed', state.irrigationOn ? 'true' : 'false');
    btnIrrigation.innerHTML = state.irrigationOn ? '<span>💧 พ่นน้ำ เปิด</span>' : '<span>💧 พ่นน้ำ ปิด</span>';
    recomputePhysics();
    sfxValve(state.irrigationOn);
  }
  btnIrrigation.addEventListener('click', toggleIrrigation);

  var btnAuto = document.getElementById('btn-autorotate-toggle');
  btnAuto.addEventListener('click', function () {
    state.autoRotate = !state.autoRotate;
    btnAuto.classList.toggle('is-active', state.autoRotate);
    btnAuto.setAttribute('aria-pressed', state.autoRotate ? 'true' : 'false');
    sfxClick();
  });

  // Vision Shader Switcher
  function setShaderMode(mode) {
    state.shader = mode;
    stageShell.setAttribute('data-shader', mode);
    document.querySelectorAll('[data-shader-mode]').forEach(function (btn) {
      var active = btn.getAttribute('data-shader-mode') === mode;
      btn.classList.toggle('is-active', active);
      btn.setAttribute('aria-checked', active ? 'true' : 'false');
    });
    sfxShader();
  }

  document.querySelectorAll('[data-shader-mode]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      setShaderMode(btn.getAttribute('data-shader-mode'));
    });
  });

  // Highland Presets
  var PRESETS = {
    morning: { temp: 16.5, rh: 88, soil: 66, night: false, mist: true },
    noon: { temp: 34.5, rh: 36, soil: 32, night: false, mist: false },
    optimal: { temp: 24.0, rh: 65, soil: 58, night: false, mist: true }
  };

  document.querySelectorAll('[data-xr-preset]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var p = PRESETS[btn.getAttribute('data-xr-preset')];
      if (!p) return;
      state.tempC = p.temp;
      state.rh = p.rh;
      state.soil = p.soil;
      uiEls.tempSlider.value = String(p.temp);
      uiEls.rhSlider.value = String(p.rh);
      uiEls.soilSlider.value = String(p.soil);
      if (state.mistOn !== p.mist) toggleMist();
      recomputePhysics();
      sfxClick();
    });
  });

  // Sliders
  uiEls.tempSlider.addEventListener('input', function () {
    state.tempC = parseFloat(this.value);
    recomputePhysics();
  });
  uiEls.rhSlider.addEventListener('input', function () {
    state.rh = parseFloat(this.value);
    recomputePhysics();
  });
  uiEls.soilSlider.addEventListener('input', function () {
    state.soil = parseFloat(this.value);
    recomputePhysics();
  });

  // Camera Nav Buttons
  document.getElementById('btn-cam-up').addEventListener('click', function () { cam.desiredTargetY = Math.min(2.6, cam.desiredTargetY + 0.3); sfxClick(); });
  document.getElementById('btn-cam-down').addEventListener('click', function () { cam.desiredTargetY = Math.max(0.4, cam.desiredTargetY - 0.3); sfxClick(); });
  document.getElementById('btn-cam-zoom-in').addEventListener('click', function () { cam.targetDistance = Math.max(5.5, cam.targetDistance - 1.5); sfxClick(); });
  document.getElementById('btn-cam-zoom-out').addEventListener('click', function () { cam.targetDistance = Math.min(20, cam.targetDistance + 1.5); sfxClick(); });
  document.getElementById('btn-cam-reset').addEventListener('click', function () {
    cam.targetYaw = 0.62;
    cam.targetPitch = 0.36;
    cam.targetDistance = 11.2;
    cam.desiredTargetY = 1.25;
    sfxClick();
  });

  // Hotspot Pins & Inspector Tabs
  HOTSPOT_KEYS.forEach(function (k) {
    if (HOTSPOTS[k].pinEl) {
      HOTSPOTS[k].pinEl.addEventListener('click', function () {
        selectNode(k, true);
      });
    }
  });
  document.querySelectorAll('[data-select-node]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      selectNode(btn.getAttribute('data-select-node'), true);
    });
  });

  // Node-specific test action button
  if (uiEls.btnNodeAction) {
    uiEls.btnNodeAction.addEventListener('click', function () {
      if (state.selectedNode === 'valve') {
        toggleIrrigation();
      } else if (state.selectedNode === 'weather') {
        toggleMist();
      } else if (state.selectedNode === 'edgeai') {
        setShaderMode(state.shader === 'ndvi' ? 'normal' : 'ndvi');
      } else {
        sfxLock();
        if (uiEls.aiAdvisory) {
          uiEls.aiAdvisory.textContent = '📡 ESP32 HandySense ส่งแพ็กเก็ต Telemetry สำเร็จ (VPD ' + state.vpd.toFixed(2) + ' kPa)';
        }
      }
    });
  }

  /* ========================================================================
     10. BOOT SEQUENCE
     ======================================================================== */
  window.addEventListener('resize', resizeViewport);
  resizeViewport();
  recomputePhysics();
  selectNode('esp32', false);
  requestAnimationFrame(animate);
  initThreeUpgrade();
})();
