<?php
$isHomePage = false;
$pageTitle = 'AR / XR 3D Smart Farm Lab | GLOBE LEQs xAIoT';
$pageStylesheet = '../assets/css/ar_xr_lab.css';
require __DIR__ . '/../includes/layout/header.php';
?>

<main class="xr-lab-page" id="xr-lab-root">
  <!-- Top Compact Mission Header Strip -->
  <section class="xr-hero-strip" aria-label="หัวข้อห้องปฏิบัติการ AR และ XR">
    <div class="xr-hero-left">
      <div class="xr-kicker-row">
        <span class="xr-badge-live"><i class="xr-dot-pulse" aria-hidden="true"></i> GLOBE LEQs xAIoT · OMKOI HIGHLAND 3D/AR</span>
        <span class="xr-engine-pill" id="xr-engine-status">กำลังเริ่มต้นเอนจิน 3D...</span>
      </div>
      <h1>ห้องปฏิบัติการสมาร์ทฟาร์ม 3 มิติ &amp; WebAR/XR</h1>
      <p>สำรวจโรงเรือนอัจฉริยะดอยอมก๋อยแบบอินเทอร์แอกทีฟ ทดสอบกล้อง AR Passthrough คำนวณค่า VPD แบบเรียลไทม์ และสลับโหมดภาพ Thermal / NDVI</p>
    </div>

    <div class="xr-mode-bar" role="toolbar" aria-label="โหมดการแสดงผลห้องปฏิบัติการ">
      <button type="button" class="xr-mode-btn is-active" id="btn-mode-3d" data-xr-mode="3d" aria-pressed="true">
        <span class="xr-mode-ico" aria-hidden="true">🧊</span>
        <span>3D Virtual Lab</span>
      </button>
      <button type="button" class="xr-mode-btn" id="btn-mode-ar" data-xr-mode="ar" aria-pressed="false">
        <span class="xr-mode-ico" aria-hidden="true">📷</span>
        <span>AR Camera HUD</span>
      </button>
      <button type="button" class="xr-mode-btn xr-mode-btn-ghost" id="btn-audio-toggle" aria-pressed="false" title="เปิดหรือปิดเสียงซินธ์ Web Audio">
        <span class="xr-mode-ico" aria-hidden="true">🔇</span>
        <span id="audio-toggle-label">เสียงซินธ์ ปิด</span>
      </button>
      <button type="button" class="xr-mode-btn xr-mode-btn-ghost" id="btn-zen-mode" aria-pressed="false" title="ย่อแผงควบคุมทั้งหมด (ปุ่ม H)">
        <span class="xr-mode-ico" aria-hidden="true">👁️</span>
        <span>Zen Mode</span>
      </button>
    </div>
  </section>

  <!-- Main Interactive 3D / AR Stage -->
  <section class="xr-stage-shell" id="xr-stage-shell" aria-label="พื้นที่จำลอง 3 มิติและ AR">
    <!-- Camera Video Layer (Active in AR Mode) -->
    <video id="xr-camera-video" class="xr-camera-video" playsinline autoplay muted aria-hidden="true"></video>

    <!-- Synthetic AR Fallback Backdrop (When Camera Unavailable/Denied) -->
    <div id="xr-ar-fallback-bg" class="xr-ar-fallback-bg" aria-hidden="true">
      <div class="xr-ar-grid-floor"></div>
      <div class="xr-ar-horizon-glow"></div>
      <div class="xr-ar-scanline"></div>
    </div>

    <!-- 3D Render Viewport (Three.js WebGL or Graceful 3D Perspective Canvas) -->
    <div id="xr-viewport" class="xr-viewport" tabindex="0" aria-label="ฉากจำลองโรงเรือนอัจฉริยะ 3 มิติ ลากเพื่อหมุนและซูม">
      <canvas id="xr-fallback-canvas" class="xr-render-canvas"></canvas>
    </div>

    <!-- Vision Shader Filter Overlay (Normal / Thermal / NDVI) -->
    <div id="xr-shader-overlay" class="xr-shader-overlay" data-shader="normal" aria-hidden="true"></div>

    <!-- Holographic AR SVG HUD Layer (Visible in AR Mode) -->
    <div id="xr-ar-hud" class="xr-ar-hud" aria-hidden="true">
      <svg class="xr-ar-reticle-svg" viewBox="0 0 800 500" preserveAspectRatio="xMidYMid slice">
        <defs>
          <linearGradient id="hudCyan" x1="0%" y1="0%" x2="100%" y2="0%">
            <stop offset="0%" stop-color="#00f0ff" stop-opacity="0.15" />
            <stop offset="50%" stop-color="#00f0ff" stop-opacity="0.9" />
            <stop offset="100%" stop-color="#34d399" stop-opacity="0.15" />
          </linearGradient>
        </defs>
        <!-- Corner Brackets -->
        <path d="M 36 80 L 36 36 L 88 36" fill="none" stroke="#00f0ff" stroke-width="2.5" opacity="0.85" />
        <path d="M 764 80 L 764 36 L 712 36" fill="none" stroke="#00f0ff" stroke-width="2.5" opacity="0.85" />
        <path d="M 36 420 L 36 464 L 88 464" fill="none" stroke="#34d399" stroke-width="2.5" opacity="0.85" />
        <path d="M 764 420 L 764 464 L 712 464" fill="none" stroke="#34d399" stroke-width="2.5" opacity="0.85" />
        <!-- Center Targeting Reticle -->
        <circle cx="400" cy="250" r="68" fill="none" stroke="#00f0ff" stroke-width="1.2" stroke-dasharray="8 6" opacity="0.65" />
        <circle cx="400" cy="250" r="96" fill="none" stroke="#34d399" stroke-width="1" stroke-dasharray="2 10" opacity="0.45" />
        <line x1="312" y1="250" x2="345" y2="250" stroke="url(#hudCyan)" stroke-width="2" />
        <line x1="455" y1="250" x2="488" y2="250" stroke="url(#hudCyan)" stroke-width="2" />
        <line x1="400" y1="168" x2="400" y2="196" stroke="url(#hudCyan)" stroke-width="2" />
        <line x1="400" y1="304" x2="400" y2="332" stroke="url(#hudCyan)" stroke-width="2" />
        <!-- Horizon Telemetry Line -->
        <line x1="120" y1="250" x2="275" y2="250" stroke="#00f0ff" stroke-width="1" opacity="0.28" />
        <line x1="525" y1="250" x2="680" y2="250" stroke="#00f0ff" stroke-width="1" opacity="0.28" />
      </svg>

      <!-- Floating AR Camera Status & Switcher -->
      <div class="xr-ar-topbar">
        <div class="xr-ar-status-chip" id="xr-ar-status-chip">
          <i class="xr-dot-pulse"></i>
          <span id="xr-ar-status-text">AR HUD Ready · โหมดจำลองฉากภาคสนาม</span>
        </div>
        <div class="xr-ar-cam-actions">
          <button type="button" class="xr-mini-btn" id="btn-ar-flip" title="สลับกล้องหน้าหรือกล้องหลัง">🔄 สลับกล้อง</button>
          <button type="button" class="xr-mini-btn" id="btn-ar-retry" title="เชื่อมต่อกล้อง AR อีกครั้ง">📡 เชื่อมต่อกล้อง</button>
        </div>
      </div>

      <!-- Floating Holographic Telemetry Readout in AR Mode -->
      <div class="xr-ar-holo-cards">
        <div class="xr-holo-card">
          <span class="xr-holo-label">VPD LIVE</span>
          <strong class="xr-holo-val" id="ar-hud-vpd">1.05 kPa</strong>
        </div>
        <div class="xr-holo-card">
          <span class="xr-holo-label">TEMP / RH</span>
          <strong class="xr-holo-val" id="ar-hud-climate">24.0°C · 65%</strong>
        </div>
        <div class="xr-holo-card">
          <span class="xr-holo-label">VALVE BV2012</span>
          <strong class="xr-holo-val" id="ar-hud-valve">STANDBY</strong>
        </div>
        <div class="xr-holo-card">
          <span class="xr-holo-label">NDVI INDEX</span>
          <strong class="xr-holo-val" id="ar-hud-ndvi">0.78</strong>
        </div>
      </div>
    </div>

    <!-- Projected 3D AR Hotspot Pins Layer -->
    <div id="xr-hotspots-layer" class="xr-hotspots-layer" aria-label="จุดโต้ตอบ AR อุปกรณ์สมาร์ทฟาร์ม">
      <button type="button" class="xr-hotspot-pin" data-hotspot="esp32" id="pin-esp32" aria-label="ESP32 HandySense">
        <span class="xr-pin-ring"></span>
        <span class="xr-pin-dot"></span>
        <span class="xr-pin-tag"><strong>01</strong> ESP32 HandySense</span>
      </button>
      <button type="button" class="xr-hotspot-pin" data-hotspot="weather" id="pin-weather" aria-label="GLOBE Weather Mast">
        <span class="xr-pin-ring"></span>
        <span class="xr-pin-dot"></span>
        <span class="xr-pin-tag"><strong>02</strong> GLOBE Weather Mast</span>
      </button>
      <button type="button" class="xr-hotspot-pin" data-hotspot="valve" id="pin-valve" aria-label="BV2012-32 Motorized Valve">
        <span class="xr-pin-ring"></span>
        <span class="xr-pin-dot"></span>
        <span class="xr-pin-tag"><strong>03</strong> BV2012-32 Valve</span>
      </button>
      <button type="button" class="xr-hotspot-pin" data-hotspot="edgeai" id="pin-edgeai" aria-label="AI Edge Node">
        <span class="xr-pin-ring"></span>
        <span class="xr-pin-dot"></span>
        <span class="xr-pin-tag"><strong>04</strong> AI Edge Node</span>
      </button>
    </div>

    <!-- Left Collapsible Glass HUD: XR Mission Controls -->
    <aside class="xr-panel xr-panel-left" id="xr-panel-left" aria-label="แผงควบคุมภารกิจ XR">
      <div class="xr-panel-head">
        <div>
          <span class="xr-panel-kicker">XR MISSION CONTROL</span>
          <h2>ควบคุมสภาพแวดล้อมและระบบ</h2>
        </div>
        <button type="button" class="xr-collapse-btn" id="btn-collapse-left" aria-label="ย่อแผงควบคุมซ้าย" title="ย่อแผงควบคุม">◀</button>
      </div>

      <div class="xr-panel-body">
        <!-- Environment Toggles -->
        <div class="xr-control-group">
          <span class="xr-group-label">บรรยากาศดอยอมก๋อย (1,100 ม.)</span>
          <div class="xr-toggle-grid">
            <button type="button" class="xr-chip-btn is-active" id="btn-day-night" aria-pressed="false">
              <span>☀️ กลางวัน</span>
            </button>
            <button type="button" class="xr-chip-btn is-active" id="btn-mist-toggle" aria-pressed="true">
              <span>🌫️ หมอกดอย เปิด</span>
            </button>
            <button type="button" class="xr-chip-btn" id="btn-irrigation-toggle" aria-pressed="false">
              <span>💧 พ่นน้ำ ปิด</span>
            </button>
            <button type="button" class="xr-chip-btn is-active" id="btn-autorotate-toggle" aria-pressed="true">
              <span>🔄 หมุนอัตโนมัติ</span>
            </button>
          </div>
        </div>

        <!-- Vision Shader Modes -->
        <div class="xr-control-group">
          <span class="xr-group-label">โหมดการมองเห็น (Vision Shader)</span>
          <div class="xr-shader-tabs" role="radiogroup" aria-label="เลือกโหมดการมองเห็น">
            <button type="button" class="xr-shader-btn is-active" data-shader-mode="normal" aria-checked="true" role="radio">Normal PBR</button>
            <button type="button" class="xr-shader-btn" data-shader-mode="thermal" aria-checked="false" role="radio">Thermal IR</button>
            <button type="button" class="xr-shader-btn" data-shader-mode="ndvi" aria-checked="false" role="radio">NDVI Bio</button>
          </div>
        </div>

        <!-- Highland Climate Presets -->
        <div class="xr-control-group">
          <span class="xr-group-label">สถานการณ์จำลองดอยอมก๋อย</span>
          <div class="xr-preset-row">
            <button type="button" class="xr-preset-btn" data-xr-preset="morning">เช้าหมอกลง</button>
            <button type="button" class="xr-preset-btn" data-xr-preset="noon">เที่ยงแดดจัด</button>
            <button type="button" class="xr-preset-btn" data-xr-preset="optimal">VPD เหมาะสม</button>
          </div>
        </div>

        <!-- Climate Sliders -->
        <div class="xr-control-group">
          <div class="xr-slider-item">
            <div class="xr-slider-head">
              <label for="xr-temp-slider">อุณหภูมิอากาศ (T)</label>
              <output id="xr-temp-val" for="xr-temp-slider">24.0 °C</output>
            </div>
            <input type="range" id="xr-temp-slider" min="8" max="42" step="0.5" value="24" />
          </div>

          <div class="xr-slider-item">
            <div class="xr-slider-head">
              <label for="xr-rh-slider">ความชื้นสัมพัทธ์ (RH)</label>
              <output id="xr-rh-val" for="xr-rh-slider">65 %</output>
            </div>
            <input type="range" id="xr-rh-slider" min="20" max="98" step="1" value="65" />
          </div>

          <div class="xr-slider-item">
            <div class="xr-slider-head">
              <label for="xr-soil-slider">ความชื้นดิน (Soil)</label>
              <output id="xr-soil-val" for="xr-soil-slider">54 %</output>
            </div>
            <input type="range" id="xr-soil-slider" min="10" max="95" step="1" value="54" />
          </div>
        </div>

        <!-- Camera Navigation Controls -->
        <div class="xr-control-group">
          <span class="xr-group-label">มุมกล้องและการจัดระดับ 3D</span>
          <div class="xr-cam-pad">
            <button type="button" class="xr-cam-btn" id="btn-cam-up" title="เลื่อนระดับมุมมองขึ้น">⬆ ขึ้น</button>
            <button type="button" class="xr-cam-btn" id="btn-cam-down" title="เลื่อนระดับมุมมองลง">⬇ ลง</button>
            <button type="button" class="xr-cam-btn" id="btn-cam-zoom-in" title="ซูมเข้า">＋ ซูม</button>
            <button type="button" class="xr-cam-btn" id="btn-cam-zoom-out" title="ซูมออก">－ ออก</button>
            <button type="button" class="xr-cam-btn xr-cam-reset" id="btn-cam-reset" title="รีเซ็ตมุมกล้องเริ่มต้น">⌖ รีเซ็ต</button>
          </div>
        </div>
      </div>
    </aside>

    <!-- Floating Expand Pill (Left) -->
    <button type="button" class="xr-edge-pill xr-edge-pill-left" id="btn-expand-left" aria-label="เปิดแผงควบคุมซ้าย">⚙️ แผงควบคุม ▶</button>

    <!-- Right Collapsible Glass HUD: Live Telemetry & Hotspot Inspector -->
    <aside class="xr-panel xr-panel-right" id="xr-panel-right" aria-label="แผงข้อมูลเซนเซอร์และอุปกรณ์ AR">
      <div class="xr-panel-head">
        <button type="button" class="xr-collapse-btn" id="btn-collapse-right" aria-label="ย่อแผงข้อมูลขวา" title="ย่อแผงข้อมูล">▶</button>
        <div>
          <span class="xr-panel-kicker">LIVE VPD &amp; TELEMETRY</span>
          <h2>การวัดผลและโหนด AR</h2>
        </div>
      </div>

      <div class="xr-panel-body">
        <!-- VPD Gauge Card -->
        <div class="xr-vpd-card" id="xr-vpd-card" data-zone="optimal">
          <div class="xr-vpd-top">
            <div>
              <span class="xr-vpd-label">Vapor Pressure Deficit (VPD)</span>
              <div class="xr-vpd-number">
                <strong id="xr-vpd-value">1.05</strong>
                <span>kPa</span>
              </div>
            </div>
            <span class="xr-vpd-pill" id="xr-vpd-status">เหมาะสมที่สุด</span>
          </div>
          <div class="xr-vpd-bar-track" aria-hidden="true">
            <div class="xr-vpd-bar-zones"></div>
            <div class="xr-vpd-marker" id="xr-vpd-marker"></div>
          </div>
          <div class="xr-metrics-row">
            <div class="xr-metric-box">
              <span>จุดน้ำค้าง (Td)</span>
              <strong id="xr-dewpoint-val">17.0 °C</strong>
            </div>
            <div class="xr-metric-box">
              <span>NDVI จำลอง</span>
              <strong id="xr-ndvi-val">0.78</strong>
            </div>
            <div class="xr-metric-box">
              <span>วาล์วน้ำ</span>
              <strong id="xr-valve-state">ปิด 0%</strong>
            </div>
          </div>
        </div>

        <!-- Live Oscilloscope Canvas -->
        <div class="xr-scope-card">
          <div class="xr-scope-head">
            <span>VPD &amp; SOIL WAVEFORM</span>
            <span class="xr-scope-legend"><i class="lg-cyan"></i>VPD <i class="lg-emerald"></i>Soil</span>
          </div>
          <canvas id="xr-scope-canvas" width="260" height="72" aria-label="กราฟสัญญาณ VPD และความชื้นดินแบบเรียลไทม์"></canvas>
        </div>

        <!-- 4 AR Hotspot Selector & Inspector -->
        <div class="xr-inspector-card" id="xr-inspector-card">
          <div class="xr-node-pills" role="tablist" aria-label="เลือกอุปกรณ์ AR ทั้ง 4 จุด">
            <button type="button" class="xr-node-pill is-active" data-select-node="esp32" role="tab" aria-selected="true">01 ESP32</button>
            <button type="button" class="xr-node-pill" data-select-node="weather" role="tab" aria-selected="false">02 GLOBE</button>
            <button type="button" class="xr-node-pill" data-select-node="valve" role="tab" aria-selected="false">03 Valve</button>
            <button type="button" class="xr-node-pill" data-select-node="edgeai" role="tab" aria-selected="false">04 Edge AI</button>
          </div>
          <div class="xr-inspector-body" id="xr-inspector-body">
            <span class="xr-inspector-tag" id="insp-tag">NODE 01 · SMART CONTROLLER</span>
            <h3 id="insp-title">ESP32 HandySense</h3>
            <p id="insp-desc">บอร์ดควบคุมหลักอ่านค่าเซนเซอร์ SHT31, BH1750 และ Soil Moisture ส่งข้อมูล Telemetry แบบเรียลไทม์ผ่าน Wi-Fi/MQTT</p>
            <dl class="xr-spec-list" id="insp-specs">
              <div><dt>สถานะโหนด</dt><dd>ONLINE · 12 ms</dd></div>
              <div><dt>แรงดันไฟ</dt><dd>5.0 V / 3.3 V Logic</dd></div>
              <div><dt>ภารกิจหลัก</dt><dd>อ่านเซนเซอร์และคุมรีเลย์</dd></div>
            </dl>
            <button type="button" class="xr-action-btn" id="btn-node-action">⚡ ทดสอบสัญญาณโหนดนี้</button>
          </div>
        </div>
      </div>
    </aside>

    <!-- Floating Expand Pill (Right) -->
    <button type="button" class="xr-edge-pill xr-edge-pill-right" id="btn-expand-right" aria-label="เปิดแผงข้อมูลขวา">◀ 📊 การวัด</button>

    <!-- Bottom Compact Legend Bar -->
    <div class="xr-bottom-dock" id="xr-bottom-dock">
      <span>🖱️ ลากเพื่อหมุน 360° · สกอล์ลเพื่อซูม · คลิกหมุด 01–04 เพื่อสำรวจอุปกรณ์</span>
      <span class="xr-dock-sep" aria-hidden="true">|</span>
      <span id="xr-ai-advisory">🤖 Edge AI พร้อมวิเคราะห์สภาพโรงเรือน</span>
    </div>
  </section>

  <!-- Educational Quick Reference Cards Below the Stage -->
  <section class="xr-guide-section" aria-label="แนวทางการเรียนรู้และเชื่อมโยงหลักสูตร GLOBE">
    <div class="xr-guide-grid">
      <article class="xr-guide-card">
        <span class="xr-guide-num">01</span>
        <h3>ฟิสิกส์ของค่า VPD ในโรงเรือน</h3>
        <p>ค่าผลต่างความดันไอน้ำ (Vapor Pressure Deficit) คำนวณจากอุณหภูมิและความชื้นสัมพัทธ์ ช่วยควบคุมการเปิดปากใบและการคายน้ำของพืชบนพื้นที่สูงอมก๋อย ช่วงเหมาะสมอยู่ระหว่าง 0.8–1.2 kPa</p>
      </article>
      <article class="xr-guide-card">
        <span class="xr-guide-num">02</span>
        <h3>Thermal IR &amp; NDVI Vision</h3>
        <p>โหมด Thermal IR แสดงความร้อนสะสมในโรงเรือนและการลดอุณหภูมิเมื่อเปิดระบบพ่นหมอก ส่วนโหมด NDVI จำลองดัชนีความสมบูรณ์ของพืชพรรณตามสมดุลความชื้นดินและ VPD</p>
      </article>
      <article class="xr-guide-card">
        <span class="xr-guide-num">03</span>
        <h3>WebAR ภาคสนามพร้อมใช้งาน</h3>
        <p>สลับเป็นโหมด AR Camera HUD เพื่อซ้อนข้อมูลเซนเซอร์แบบเรียลไทม์บนภาพกล้องสมาร์ทโฟนเมื่อเดินตรวจโรงเรือนจริง หรือใช้ฉากจำลองอัตโนมัติบนคอมพิวเตอร์ได้ทันที</p>
      </article>
    </div>

    <div class="xr-guide-links">
      <a class="xr-link-btn xr-link-primary" href="coding.php">ทดลองเขียนตรรกะควบคุม AIoT →</a>
      <a class="xr-link-btn" href="diagnostics.php">ตรวจระบบเดิม HandySense</a>
      <a class="xr-link-btn" href="../index.php#stations">กลับหน้าหลักโครงการ</a>
    </div>
  </section>
</main>

<script src="../assets/js/ar_xr_lab.js" defer></script>
<?php require __DIR__ . '/../includes/layout/footer.php'; ?>
