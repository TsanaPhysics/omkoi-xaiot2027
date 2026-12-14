<?php
$isHomePage = false;
$pageTitle = 'AI Deep Learning & Plant Vision Lab | GLOBE LEQs xAIoT';
$pageStylesheet = '../assets/css/ai_deep_learning.css';
require __DIR__ . '/../includes/layout/header.php';
?>

<main class="aidl-page" id="top">
  <!-- Futuristic Aurora Hero -->
  <section class="aidl-hero" aria-labelledby="aidl-hero-title">
    <div class="aidl-aurora-bg" aria-hidden="true">
      <span class="aidl-orb aidl-orb-1"></span>
      <span class="aidl-orb aidl-orb-2"></span>
      <span class="aidl-orb aidl-orb-3"></span>
      <div class="aidl-grid-overlay"></div>
    </div>

    <div class="aidl-shell">
      <div class="aidl-hero-top">
        <div class="aidl-hero-copy">
          <div class="aidl-kicker-row">
            <span class="aidl-live-pill"><i></i> EDGE AI · 100% BROWSER INFERENCE · ZERO-CDN</span>
            <span class="aidl-tag-pill">OMKOI-STI · GLOBE xAIoT</span>
          </div>
          <h1 id="aidl-hero-title">
            AI Deep Learning<br />
            <span class="aidl-gradient-text">&amp; Plant Vision Lab</span>
          </h1>
          <p class="aidl-hero-lead">
            ห้องปฏิบัติการปัญญาประดิษฐ์เชิงลึกและฟิสิกส์เกษตรดิจิทัล ทดลองวิเคราะห์สุขภาพใบพืชด้วยโครงข่าย
            <strong>CNN + Grad-CAM Heatmap</strong> จากภาพถ่ายจริงหรือกล้องเว็บแคม และสำรวจการทำงานของโครงข่ายประสาทเทียม
            <strong>Edge TinyML (3–16–8–1 MLP)</strong> พร้อมสมการ Tetens VPD และระบบ Safety Interlock แบบเรียลไทม์
          </p>

          <div class="aidl-hero-actions">
            <a class="aidl-btn aidl-btn-primary" href="#vision-lab">
              <span>🔬 เปิดแล็บ 1: CNN Plant Vision</span>
            </a>
            <a class="aidl-btn aidl-btn-secondary" href="#tinyml-lab">
              <span>🧠 เปิดแล็บ 2: Edge TinyML MLP</span>
            </a>
            <button type="button" id="aidl-sfx-toggle" class="aidl-btn aidl-btn-ghost" aria-pressed="true">
              <span id="aidl-sfx-icon">🔊</span>
              <span id="aidl-sfx-label">เสียง HUD: เปิด</span>
            </button>
          </div>
        </div>

        <!-- Jarvis HUD Copilot Status Card -->
        <aside class="aidl-hud-card" aria-label="สถานะผู้ช่วย AI ประจำห้องปฏิบัติการ">
          <div class="aidl-hud-header">
            <div class="jarvis-avatar-container" aria-hidden="true">
              <div class="jarvis-ring-outer"></div>
              <div class="jarvis-ring-middle"></div>
              <div class="jarvis-core-glyph">
                <svg viewBox="0 0 48 48" fill="none">
                  <circle cx="24" cy="24" r="16" stroke="url(#aidlCoreGrad)" stroke-width="2" stroke-dasharray="4 3" />
                  <circle cx="24" cy="24" r="8" fill="url(#aidlCoreGrad)" opacity="0.28" />
                  <circle cx="24" cy="24" r="3.5" fill="#00f2fe" />
                  <path d="M24 4v6M24 38v6M4 24h6M38 24h6" stroke="#38bdf8" stroke-width="1.8" stroke-linecap="round" />
                  <defs>
                    <linearGradient id="aidlCoreGrad" x1="6" y1="6" x2="42" y2="42" gradientUnits="userSpaceOnUse">
                      <stop stop-color="#00f2fe" />
                      <stop offset="0.5" stop-color="#a855f7" />
                      <stop offset="1" stop-color="#10b981" />
                    </linearGradient>
                  </defs>
                </svg>
              </div>
            </div>
            <div class="aidl-hud-meta">
              <span class="aidl-hud-badge">Mr. Deep_xAI · Copilot</span>
              <h2>Neural AgriPhysics Engine</h2>
              <div class="aidl-voice-row">
                <div id="aidl-waveform" class="ai-waveform-box" aria-hidden="true">
                  <span class="waveform-bar"></span>
                  <span class="waveform-bar"></span>
                  <span class="waveform-bar"></span>
                  <span class="waveform-bar"></span>
                  <span class="waveform-bar"></span>
                </div>
                <span id="aidl-voice-status" class="aidl-voice-status">พร้อมวิเคราะห์ภาพใบพืชและสัญญาณเซนเซอร์</span>
              </div>
            </div>
          </div>

          <div class="aidl-telemetry-mini">
            <div class="aidl-mini-stat">
              <span class="label">VISION BACKBONE</span>
              <strong>MobileNetV4-Sim</strong>
              <small>ExG + Grad-CAM 24×24</small>
            </div>
            <div class="aidl-mini-stat">
              <span class="label">EDGE TINYML</span>
              <strong>3–16–8–1 MLP</strong>
              <small>193 Params · Float32</small>
            </div>
            <div class="aidl-mini-stat">
              <span class="label">LATENCY</span>
              <strong id="aidl-hero-latency">~4.2 ms</strong>
              <small>On-Device Canvas</small>
            </div>
            <div class="aidl-mini-stat">
              <span class="label">CONTROL MODE</span>
              <strong>Human-in-Loop</strong>
              <small>Physics Safety Lock</small>
            </div>
          </div>
        </aside>
      </div>
    </div>
  </section>

  <!-- LAB 1: Deep Learning Plant Leaf Vision Analyzer -->
  <section id="vision-lab" class="aidl-section aidl-vision-section" aria-labelledby="vision-lab-title">
    <div class="aidl-shell">
      <div class="aidl-section-head">
        <div>
          <span class="aidl-section-kicker">LAB 01 · COMPUTER VISION &amp; EXPLAINABLE AI (XAI)</span>
          <h2 id="vision-lab-title">Deep Learning Plant Leaf Vision Analyzer</h2>
          <p>วิเคราะห์พิกเซลใบพืชจริงด้วย HTML5 Canvas คำนวณดัชนีความเขียว <strong>ExG = 2G − R − B</strong> สัดส่วนใบเหลือง (Chlorosis) และจุดเชื้อรา (Lesion) พร้อมซ้อนแผนที่ความร้อน <strong>Grad-CAM</strong></p>
        </div>
        <div class="aidl-head-pills">
          <span class="aidl-chip chip-cyan">CNN Feature Map</span>
          <span class="aidl-chip chip-magenta">Grad-CAM XAI</span>
          <span class="aidl-chip chip-emerald">Human-in-the-Loop</span>
        </div>
      </div>

      <div class="aidl-vision-grid">
        <!-- Left: Interactive Canvas Viewport & Controls -->
        <div class="aidl-glass-panel aidl-viewport-panel">
          <div class="aidl-panel-bar">
            <div class="aidl-panel-title">
              <span class="aidl-dot dot-cyan"></span>
              <strong>Optical Leaf Scanner Viewport</strong>
            </div>
            <div class="aidl-panel-badges">
              <span id="vision-source-badge" class="aidl-mini-badge">ตัวอย่าง: ผักสลัดสุขภาพดี</span>
              <span id="vision-latency-badge" class="aidl-mini-badge badge-emerald">4.0 ms</span>
            </div>
          </div>

          <div id="vision-dropzone" class="aidl-canvas-stage" aria-label="พื้นที่แสดงภาพใบพืชและแผนที่ความร้อน Grad-CAM">
            <canvas id="leaf-canvas" width="560" height="380"></canvas>
            <canvas id="gradcam-canvas" width="560" height="380" aria-hidden="true"></canvas>
            <video id="webcam-video" playsinline muted hidden></video>

            <!-- HUD Reticle Corners -->
            <div class="aidl-reticle reticle-tl" aria-hidden="true"></div>
            <div class="aidl-reticle reticle-tr" aria-hidden="true"></div>
            <div class="aidl-reticle reticle-bl" aria-hidden="true"></div>
            <div class="aidl-reticle reticle-br" aria-hidden="true"></div>
            <div id="vision-scan-beam" class="aidl-scan-beam" aria-hidden="true"></div>

            <!-- Webcam live capture bar -->
            <div id="webcam-overlay" class="aidl-webcam-overlay" hidden>
              <button type="button" id="btn-webcam-snap" class="aidl-btn aidl-btn-primary">📸 ถ่ายภาพใบพืชและวิเคราะห์</button>
              <button type="button" id="btn-webcam-stop" class="aidl-btn aidl-btn-danger">✕ ปิดกล้อง</button>
            </div>

            <!-- Grad-CAM legend -->
            <div id="gradcam-legend" class="aidl-gradcam-legend">
              <span>Grad-CAM Attention</span>
              <div class="aidl-colorbar" aria-hidden="true"></div>
              <div class="aidl-colorbar-labels">
                <span>ต่ำ</span>
                <span>ปานกลาง</span>
                <span>สูง (จุดผิดปกติ)</span>
              </div>
            </div>
          </div>

          <!-- Action Controls -->
          <div class="aidl-vision-controls">
            <div class="aidl-upload-row">
              <label class="aidl-btn aidl-btn-cyan aidl-file-btn" for="leaf-file-input">
                <span>📁 อัปโหลดภาพใบพืช</span>
                <input id="leaf-file-input" type="file" accept="image/*" hidden />
              </label>
              <button type="button" id="btn-webcam-start" class="aidl-btn aidl-btn-violet">
                <span>📷 เปิดกล้องเว็บแคม</span>
              </button>
              <button type="button" id="btn-rescan" class="aidl-btn aidl-btn-ghost">
                <span>⚡ สแกนซ้ำ</span>
              </button>
            </div>

            <div class="aidl-gradcam-bar">
              <label class="aidl-switch">
                <input type="checkbox" id="toggle-gradcam" checked />
                <span class="aidl-switch-track"></span>
                <span class="aidl-switch-text">แสดง Grad-CAM Heatmap Overlay</span>
              </label>
              <div class="aidl-opacity-wrap">
                <label for="gradcam-opacity">ความเข้ม <output id="gradcam-opacity-out">62%</output></label>
                <input type="range" id="gradcam-opacity" min="15" max="95" value="62" />
              </div>
            </div>
          </div>

          <!-- 4 Procedural Highland Crop Samples -->
          <div class="aidl-samples-block">
            <div class="aidl-samples-head">
              <span>🌿 เลือกตัวอย่างพืชเกษตรบนพื้นที่สูง (สร้างด้วย Procedural Canvas ความละเอียดสูง)</span>
              <small>หรือลากไฟล์ภาพมาวางบนกรอบสแกน</small>
            </div>
            <div class="aidl-sample-grid" role="group" aria-label="ตัวอย่างใบพืช 4 ชนิด">
              <button type="button" class="aidl-sample-btn is-active" data-sample="healthy_lettuce">
                <canvas class="sample-thumb" width="96" height="64" data-thumb="healthy_lettuce" aria-hidden="true"></canvas>
                <div>
                  <strong>ผักสลัดสุขภาพดี</strong>
                  <small>Healthy · ExG สูง</small>
                </div>
              </button>
              <button type="button" class="aidl-sample-btn" data-sample="nitrogen_strawberry">
                <canvas class="sample-thumb" width="96" height="64" data-thumb="nitrogen_strawberry" aria-hidden="true"></canvas>
                <div>
                  <strong>สตรอว์เบอร์รีขาดไนโตรเจน</strong>
                  <small>Chlorosis · ใบเหลือง</small>
                </div>
              </button>
              <button type="button" class="aidl-sample-btn" data-sample="mildew_chili">
                <canvas class="sample-thumb" width="96" height="64" data-thumb="mildew_chili" aria-hidden="true"></canvas>
                <div>
                  <strong>ใบพริกจุดเชื้อราราแป้ง</strong>
                  <small>Powdery Mildew</small>
                </div>
              </button>
              <button type="button" class="aidl-sample-btn" data-sample="vpd_stress">
                <canvas class="sample-thumb" width="96" height="64" data-thumb="vpd_stress" aria-hidden="true"></canvas>
                <div>
                  <strong>พืชเครียดน้ำ VPD สูง</strong>
                  <small>Water Stress · ขอบไหม้</small>
                </div>
              </button>
            </div>
          </div>
          <p id="webcam-status-note" class="aidl-status-note" role="status" aria-live="polite"></p>
        </div>

        <!-- Right: Pixel Metrics, Top-4 Softmax Confidence & Diagnosis -->
        <div class="aidl-glass-panel aidl-results-panel">
          <div class="aidl-panel-bar">
            <div class="aidl-panel-title">
              <span class="aidl-dot dot-emerald"></span>
              <strong>CNN Spectral Telemetry &amp; Diagnosis</strong>
            </div>
            <button type="button" id="btn-speak-diagnosis" class="aidl-speak-btn" title="อ่านคำวินิจฉัยด้วยเสียงภาษาไทย">
              <span>🎙️ ฟังคำวินิจฉัย AI</span>
            </button>
          </div>

          <!-- Real Pixel Metrics -->
          <div class="aidl-metrics-grid">
            <div class="aidl-metric-card metric-emerald">
              <span class="m-label">Greenness Index (ExG)</span>
              <strong id="metric-exg">+0.00</strong>
              <small>2G − R − B (Normalized)</small>
            </div>
            <div class="aidl-metric-card metric-amber">
              <span class="m-label">Chlorosis Ratio</span>
              <strong id="metric-chlorosis">0.0%</strong>
              <small>สัดส่วนพิกเซลใบเหลือง</small>
            </div>
            <div class="aidl-metric-card metric-magenta">
              <span class="m-label">Lesion / Mildew Ratio</span>
              <strong id="metric-lesion">0.0%</strong>
              <small>จุดเชื้อราและแผลเนื้อตาย</small>
            </div>
            <div class="aidl-metric-card metric-cyan">
              <span class="m-label">Leaf Area Coverage</span>
              <strong id="metric-coverage">0.0%</strong>
              <small>พื้นที่ใบที่ตรวจจับได้</small>
            </div>
          </div>

          <!-- Top-4 Softmax Confidence Bars -->
          <div class="aidl-confidence-box">
            <div class="aidl-subhead">
              <h3>Top-4 Class Confidence (Softmax Output)</h3>
              <span id="vision-top-badge" class="aidl-top-class-pill">กำลังวิเคราะห์...</span>
            </div>
            <div id="confidence-bars" class="aidl-bars-list" aria-live="polite">
              <!-- Populated dynamically by JS -->
            </div>
          </div>

          <!-- Thai Agriphysics Diagnosis & HITL Action Advice -->
          <div id="diagnosis-card" class="aidl-diagnosis-card" role="status" aria-live="polite">
            <div class="aidl-diag-header">
              <span id="diag-severity-pill" class="aidl-severity-pill">สถานะ: ปกติ</span>
              <span class="aidl-diag-engine">Agriphysics + Human-in-the-Loop</span>
            </div>
            <h3 id="diag-title">กำลังประมวลผลภาพใบพืช...</h3>
            <p id="diag-physics" class="aidl-diag-text"></p>
            <div class="aidl-hitl-box">
              <strong>🛡️ คำแนะนำเชิงปฏิบัติการ (Human-in-the-Loop Action):</strong>
              <ul id="diag-actions"></ul>
            </div>
          </div>
        </div>
      </div>
    </div>
  </section>

  <!-- LAB 2: Interactive Edge TinyML Neural Network (3-16-8-1 MLP) Live Visualizer -->
  <section id="tinyml-lab" class="aidl-section aidl-tinyml-section" aria-labelledby="tinyml-lab-title">
    <div class="aidl-shell">
      <div class="aidl-section-head">
        <div>
          <span class="aidl-section-kicker">LAB 02 · EDGE TINYML &amp; AGRIPHYSICS CONTROL</span>
          <h2 id="tinyml-lab-title">Edge TinyML Neural Network (3–16–8–1 MLP) Live Visualizer</h2>
          <p>ปรับค่าเซนเซอร์สิ่งแวดล้อมเพื่อดูคลื่นสัญญาณประสาท (Forward Pass) วิ่งผ่านโครงข่าย <strong>Input(3) → Hidden(16) → Hidden(8) → Output(1)</strong> แบบเรียลไทม์ พร้อมคำนวณค่า <strong>Tetens VPD</strong> และตรวจสอบสถานะ <strong>Safety Interlock</strong></p>
        </div>
        <div class="aidl-head-pills">
          <span class="aidl-chip chip-violet">ReLU + Sigmoid</span>
          <span class="aidl-chip chip-amber">Tetens VPD (kPa)</span>
          <span class="aidl-chip chip-cyan">ESP32-S3 Ready</span>
        </div>
      </div>

      <div class="aidl-tinyml-grid">
        <!-- Left: Sliders, Presets, Tetens VPD & Safety Interlock -->
        <div class="aidl-glass-panel aidl-controls-panel">
          <div class="aidl-panel-bar">
            <div class="aidl-panel-title">
              <span class="aidl-dot dot-violet"></span>
              <strong>Input Sensor Layer (3 Features)</strong>
            </div>
            <span class="aidl-mini-badge">Real-Time Forward Pass</span>
          </div>

          <!-- Highland Presets -->
          <div class="aidl-preset-row" role="group" aria-label="สถานการณ์จำลองสภาพอากาศอมก๋อย">
            <button type="button" class="aidl-preset-btn" data-mlp-preset="morning">🌫️ เช้าอมก๋อยเย็น</button>
            <button type="button" class="aidl-preset-btn is-active" data-mlp-preset="noon">☀️ แดดจัด VPD สูง</button>
            <button type="button" class="aidl-preset-btn" data-mlp-preset="drought">🔥 ดินแห้งวิกฤต</button>
            <button type="button" class="aidl-preset-btn" data-mlp-preset="rain">🌧️ ฝนตกชื้นจัด</button>
          </div>

          <!-- 3 Interactive Sliders -->
          <div class="aidl-sliders-stack">
            <div class="aidl-slider-item slider-temp">
              <div class="aidl-slider-head">
                <label for="mlp-temp">🌡️ อุณหภูมิอากาศ (Temperature)</label>
                <output id="mlp-temp-out" for="mlp-temp">28.5 °C</output>
              </div>
              <input id="mlp-temp" type="range" min="10" max="42" step="0.5" value="28.5" />
              <div class="aidl-slider-scale"><span>10°C (หนาวดอย)</span><span>26°C</span><span>42°C (ร้อนจัด)</span></div>
            </div>

            <div class="aidl-slider-item slider-rh">
              <div class="aidl-slider-head">
                <label for="mlp-rh">💧 ความชื้นสัมพัทธ์ (Relative Humidity)</label>
                <output id="mlp-rh-out" for="mlp-rh">52 %RH</output>
              </div>
              <input id="mlp-rh" type="range" min="20" max="100" step="1" value="52" />
              <div class="aidl-slider-scale"><span>20% (แห้งมาก)</span><span>65%</span><span>100% (ฝน/หมอก)</span></div>
            </div>

            <div class="aidl-slider-item slider-soil">
              <div class="aidl-slider-head">
                <label for="mlp-soil">🌱 ความชื้นดิน (Soil Moisture)</label>
                <output id="mlp-soil-out" for="mlp-soil">34 %</output>
              </div>
              <input id="mlp-soil" type="range" min="0" max="100" step="1" value="34" />
              <div class="aidl-slider-scale"><span>0% (แห้งผาก)</span><span>50%</span><span>100% (อิ่มตัว)</span></div>
            </div>
          </div>

          <!-- Live Tetens VPD Calculation -->
          <div class="aidl-vpd-card">
            <div class="aidl-vpd-head">
              <div>
                <span class="m-label">TETENS VAPOR PRESSURE DEFICIT</span>
                <div class="aidl-vpd-val-row">
                  <strong id="vpd-value">1.87</strong>
                  <span class="aidl-vpd-unit">kPa</span>
                </div>
              </div>
              <span id="vpd-zone-pill" class="aidl-vpd-pill">VPD สูง · พืชคายน้ำเร็ว</span>
            </div>
            <div class="aidl-vpd-formulas">
              <span>e<sub>s</sub>(T) = <strong id="vpd-es">3.89</strong> kPa</span>
              <span>e<sub>a</sub> = <strong id="vpd-ea">2.02</strong> kPa</span>
              <span>VPD = e<sub>s</sub> − e<sub>a</sub></span>
            </div>
          </div>

          <!-- Output Irrigation Probability & Safety Interlock -->
          <div class="aidl-output-grid">
            <div class="aidl-prob-card">
              <span class="m-label">MLP IRRIGATION PROBABILITY</span>
              <div class="aidl-prob-row">
                <strong id="mlp-prob-value">0.0%</strong>
                <span id="mlp-decision-tag" class="aidl-decision-tag">STANDBY</span>
              </div>
              <div class="aidl-prob-track" aria-hidden="true">
                <div id="mlp-prob-fill" class="aidl-prob-fill"></div>
                <span class="aidl-prob-thresh" title="Decision Threshold 50%"></span>
              </div>
              <small>เกณฑ์ตัดสินใจ P(Irrigate) ≥ 50% (Sigmoid Output)</small>
            </div>

            <div id="safety-interlock-card" class="aidl-interlock-card">
              <div class="aidl-interlock-head">
                <span class="m-label">HARDWARE SAFETY INTERLOCK</span>
                <span id="interlock-badge" class="aidl-interlock-badge">SAFE</span>
              </div>
              <strong id="interlock-title">พร้อมสั่งงานปั๊มน้ำอัตโนมัติ</strong>
              <p id="interlock-desc">ผ่านการตรวจสอบเงื่อนไขฟิสิกส์ความปลอดภัยทุกข้อ</p>
            </div>
          </div>
        </div>

        <!-- Right: Live Animated Neural Network Canvas -->
        <div class="aidl-glass-panel aidl-nn-panel">
          <div class="aidl-panel-bar">
            <div class="aidl-panel-title">
              <span class="aidl-dot dot-amber"></span>
              <strong>Live Neural Signal Propagation Canvas</strong>
            </div>
            <div class="aidl-panel-badges">
              <span id="nn-active-neurons" class="aidl-mini-badge badge-violet">Active: 18/28 Nodes</span>
              <span class="aidl-mini-badge badge-cyan">60 FPS Pulse</span>
            </div>
          </div>

          <div class="aidl-nn-stage">
            <canvas id="mlp-canvas" width="700" height="470" aria-label="แผนภาพโครงข่ายประสาทเทียม 3-16-8-1 แบบเรียลไทม์"></canvas>
          </div>

          <div class="aidl-nn-footer">
            <div class="aidl-nn-legend">
              <span><i class="leg-dot leg-pos"></i> Positive Activation / Weight</span>
              <span><i class="leg-dot leg-neg"></i> Inhibitory Weight</span>
              <span><i class="leg-dot leg-pulse"></i> Glowing Signal Pulse</span>
            </div>
            <div class="aidl-nn-arch">
              <code>Input[3] → Dense(16, ReLU) → Dense(8, ReLU) → Output(1, σ)</code>
            </div>
          </div>
        </div>
      </div>
    </div>
  </section>

  <!-- Synthesis & Navigation Strip -->
  <section class="aidl-section aidl-summary-section" aria-label="สรุปการเรียนรู้และเชื่อมโยงฐานกิจกรรม">
    <div class="aidl-shell">
      <div class="aidl-summary-grid">
        <article class="aidl-summary-card">
          <span class="aidl-step-num">01</span>
          <h3>Explainable Vision (Grad-CAM)</h3>
          <p>AI ที่ดีในเกษตรแม่นยำต้องไม่ใช่กล่องดำ (Black Box) แผนที่ความร้อน Grad-CAM ช่วยให้นักเรียนเห็นว่าโมเดลโฟกัสที่ใบเหลืองหรือจุดเชื้อราจริงหรือไม่ก่อนตัดสินใจ</p>
        </article>
        <article class="aidl-summary-card">
          <span class="aidl-step-num">02</span>
          <h3>Edge TinyML + Tetens Physics</h3>
          <p>การผสานโครงข่ายประสาทเทียมขนาดจิ๋ว (193 พารามิเตอร์) เข้ากับสมการความดันไอน้ำ Tetens VPD ทำให้บอร์ด ESP32 ตัดสินใจได้อย่างแม่นยำแม้อยู่บนดอยที่ไม่มีอินเทอร์เน็ต</p>
        </article>
        <article class="aidl-summary-card">
          <span class="aidl-step-num">03</span>
          <h3>Human-in-the-Loop Safety</h3>
          <p>ระบบ Safety Interlock ช่วยป้องกันการรดน้ำซ้ำตอนฝนตกหรือดินอิ่มตัว พร้อมให้เกษตรกรและนักเรียนยืนยันคำแนะนำก่อนปรับสารอาหารหรือพ่นชีวภัณฑ์</p>
        </article>
      </div>

      <div class="aidl-bottom-nav">
        <a class="aidl-btn aidl-btn-primary" href="coding.php">ไปหน้าจำลองโค้ด ESP32 / Python →</a>
        <a class="aidl-btn aidl-btn-secondary" href="../smartfarm/index.php">เปิดแดชบอร์ด Omkoi-STI สด ↗</a>
        <a class="aidl-btn aidl-btn-ghost" href="../index.php">← กลับหน้าหลักโครงการ</a>
      </div>
    </div>
  </section>
</main>

<script src="../assets/js/ai_deep_learning.js" defer></script>
<?php require __DIR__ . '/../includes/layout/footer.php'; ?>
