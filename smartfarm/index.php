<?php
if (is_file(__DIR__ . '/includes/auth.php')) {
    require_once __DIR__ . '/includes/auth.php';
    $csrfToken = function_exists('getCsrfToken') ? getCsrfToken() : '';
} else {
    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_set_cookie_params([
            'httponly' => true,
            'secure' => isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
            'samesite' => 'Lax',
        ]);
        session_start();
    }
    if (empty($_SESSION['sf_csrf_token'])) {
        $_SESSION['sf_csrf_token'] = bin2hex(random_bytes(32));
    }
    $csrfToken = $_SESSION['sf_csrf_token'];
}
?>
<!doctype html>
<html lang="th" data-theme="dark">
  <head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <meta name="description" content="Omkoi Smart Farm Standalone Telemetry Cockpit — โรงเรียนอมก๋อยวิทยาคม" />
    <title>Omkoi Smart Farm Cockpit | โรงเรียนอมก๋อยวิทยาคม</title>
    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
    <link href="https://fonts.googleapis.com/css2?family=Noto+Sans+Thai:wght@400;600;700;800&family=Space+Grotesk:wght@600;700&display=swap" rel="stylesheet" />
    <link rel="stylesheet" href="assets/css/smartfarm.css" />
  </head>
  <body>
    <header class="cockpit-header">
      <div class="cockpit-header-inner">
        <div class="brand-block">
          <div class="brand-mark" aria-hidden="true">SF</div>
          <div class="brand-text">
            <strong>Omkoi Smart Farm Cockpit</strong>
            <small id="sf-zone-label">โรงเรียนอมก๋อยวิทยาคม · ระบบแสดงผลและติดตามโรงเรือนอัจฉริยะ</small>
          </div>
        </div>

        <div class="header-controls">
          <select id="sf-device-select" class="device-select" aria-label="เลือกโรงเรือน / อุปกรณ์">
            <option value="OMKOI-GH01">OMKOI-GH01</option>
          </select>
          <span id="sf-live-pill" class="live-pill"><span class="live-dot"></span><span>กำลังเชื่อมต่อ...</span></span>
          <button type="button" class="btn" id="sf-theme-toggle" aria-label="สลับโหมดสีมืด/สว่าง">โหมดสว่าง</button>
          <button type="button" class="btn" id="sf-kiosk-btn">เต็มจอ Kiosk</button>
          <a class="btn btn-primary" href="admin.php">ระบบหลังบ้าน</a>
          <a class="btn" href="../index.php">เว็บอบรม</a>
        </div>
      </div>
    </header>

    <main
      id="sf-display-app"
      class="cockpit-main"
      data-public-api="api/public.php"
      data-admin-api="api/admin.php"
      data-csrf="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>"
    >
      <div id="sf-error-banner" class="alert-banner" role="alert" hidden></div>
      <div id="sf-alerts-banner" class="alerts-stack" aria-live="polite" hidden></div>

      <section id="sf-safety-strip" class="safety-strip" aria-label="โปรไฟล์พืชและสถานะความปลอดภัย Fail-Safe">
        <div class="crop-summary">
          <span class="chip chip-ok">Crop Profile</span>
          <strong id="sf-crop-name">กำลังโหลดโปรไฟล์พืช...</strong>
          <span id="sf-crop-targets"></span>
        </div>
        <div id="sf-safety-badges" class="safety-badges"></div>
      </section>

      <!-- Coffee Leaf Rust Risk Card (auto-shown when leaf_wetness / coffee_rust_risk is present) -->
      <section id="sf-rust-card" class="rust-card rust-low" aria-live="polite" hidden>
        <div class="rust-card-main">
          <span class="chip" id="sf-rust-badge">Coffee Leaf Rust Risk</span>
          <strong id="sf-rust-label">กำลังประเมินความเสี่ยงโรคราสนิมกาแฟ...</strong>
          <p id="sf-rust-advice"></p>
        </div>
        <div class="rust-metric">
          <strong id="sf-rust-wetness">--%</strong>
          <small>ความเปียกใบ (Leaf Wetness)</small>
        </div>
      </section>

      <div class="sync-bar">
        <div>อุปกรณ์: <strong id="sf-device-title">OMKOI-GH01</strong> · ซิงก์ล่าสุด: <strong id="sf-last-sync">--:--:--</strong></div>
        <div class="sync-right">
          <label class="sync-toggle"><input type="checkbox" id="sf-auto-refresh" checked /> อัปเดตอัตโนมัติ (5 วินาที)</label>
          <button type="button" class="btn btn-sm" id="sf-refresh-btn">รีเฟรช</button>
          <a class="btn btn-sm" id="sf-csv-link" href="api/public.php?action=export_csv&amp;device=OMKOI-GH01">ส่งออก CSV ↓</a>
        </div>
      </div>

      <!-- Dynamic Sensor KPI Cards Grid -->
      <section id="sf-sensor-grid" class="sensor-grid" aria-label="ค่าเซนเซอร์แบบไดนามิก">
        <article class="sensor-card"><span class="sensor-name">กำลังโหลดเซนเซอร์...</span></article>
      </section>

      <!-- VPD 4-Color Microclimate Card + Multi-Sensor Trend Chart -->
      <section class="telemetry-row">
        <article class="panel vpd-card" aria-label="ดัชนี VPD สภาพภูมิอากาศจุลภาค">
          <div>
            <div class="panel-head">
              <div>
                <h2>ดัชนี VPD (Microclimate)</h2>
                <p class="panel-sub">Vapor Pressure Deficit จากอุณหภูมิและความชื้นอากาศ</p>
              </div>
            </div>
            <div>
              <span class="vpd-value" id="sf-vpd-val">--</span>
              <span class="vpd-unit">kPa</span>
            </div>
          </div>
          <span class="vpd-badge vpd-optimal" id="sf-vpd-badge">กำลังคำนวณ...</span>
          <div class="vpd-scale" aria-label="เกณฑ์ VPD 4 ระดับ">
            <span>&lt;0.4<br />ชื้นจัด</span>
            <span>0.4–1.2<br />เหมาะสม</span>
            <span>1.2–1.6<br />เหมาะติดผล</span>
            <span>&gt;1.6<br />วิกฤต</span>
          </div>
        </article>

        <article class="panel" aria-labelledby="sf-chart-heading">
          <div class="panel-head">
            <div>
              <h2 id="sf-chart-heading">กราฟแนวโน้มเซนเซอร์ (24 จุดล่าสุด)</h2>
              <p class="panel-sub">เลือกเซนเซอร์ที่ต้องการดูแนวโน้มย้อนหลัง</p>
            </div>
            <select id="sf-chart-sensor" class="device-select" aria-label="เลือกเซนเซอร์สำหรับกราฟ"></select>
          </div>
          <div class="chart-wrap">
            <canvas id="sf-trend-canvas" aria-label="กราฟแนวโน้มค่าเซนเซอร์"></canvas>
          </div>
        </article>
      </section>

      <!-- Relay Status Panel + Activity Logs -->
      <section class="bottom-row">
        <article class="panel" aria-labelledby="sf-relay-heading">
          <div class="panel-head">
            <div>
              <h2 id="sf-relay-heading">สถานะรีเลย์และอุปกรณ์ควบคุม</h2>
              <p class="panel-sub" id="sf-relay-hint">โหมดแสดงผลสาธารณะ (เข้าสู่ระบบหลังบ้านเพื่อสั่งเปิด–ปิด)</p>
            </div>
          </div>
          <div id="sf-relay-grid" class="relay-grid"></div>
        </article>

        <article class="panel" aria-labelledby="sf-log-heading">
          <div class="panel-head">
            <div>
              <h2 id="sf-log-heading">ประวัติการทำงานล่าสุด (15 รายการ)</h2>
              <p class="panel-sub">บันทึกการสั่งงาน Manual / Auto / Timer / Admin CRUD</p>
            </div>
          </div>
          <div class="table-wrap">
            <table class="sf-table">
              <thead>
                <tr>
                  <th>เวลา</th>
                  <th>ช่อง</th>
                  <th>แหล่งที่มา</th>
                  <th>สถานะ</th>
                  <th>หมายเหตุ</th>
                </tr>
              </thead>
              <tbody id="sf-logs-body">
                <tr><td colspan="5">กำลังโหลดประวัติ...</td></tr>
              </tbody>
            </table>
          </div>
        </article>
      </section>
      <!-- Phenotyping / Time-Lapse Snapshot Gallery -->
      <section class="panel" aria-labelledby="sf-snap-heading">
        <div class="panel-head">
          <div>
            <h2 id="sf-snap-heading">ภาพถ่ายติดตามการเจริญเติบโต (Phenotyping / Time-Lapse)</h2>
            <p class="panel-sub">บันทึกภาพแปลงปลูกพร้อมค่าอุณหภูมิ ความชื้นดิน และ VPD ณ เวลาถ่าย (อัปโหลดได้จากระบบหลังบ้าน)</p>
          </div>
          <a class="btn btn-sm" href="admin.php#snapshots">จัดการภาพถ่าย →</a>
        </div>
        <div id="sf-snapshots-grid" class="snapshot-grid">
          <p class="panel-sub">ยังไม่มีภาพถ่ายแปลงในระบบ</p>
        </div>
      </section>
    </main>

    <dialog id="sf-snap-lightbox" class="snap-lightbox" aria-labelledby="sf-snap-lb-title">
      <div class="snap-lightbox-head">
        <h3 id="sf-snap-lb-title">ภาพถ่ายแปลง</h3>
        <button type="button" class="btn btn-sm" id="sf-snap-lb-close">ปิด ×</button>
      </div>
      <img id="sf-snap-lb-img" src="" alt="" />
      <p id="sf-snap-lb-meta"></p>
    </dialog>

    <div id="sf-toast" class="sf-toast" role="status" aria-live="polite"></div>
    <script src="assets/js/display.js" defer></script>
  </body>
</html>
