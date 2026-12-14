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
    <meta name="description" content="Omkoi Smart Farm Admin CMS — จัดการอุปกรณ์ Fail-Safe เซนเซอร์ สอบเทียบ แจ้งเตือน ภาพถ่าย และรีเลย์" />
    <title>Admin CMS · Omkoi Smart Farm</title>
    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
    <link href="https://fonts.googleapis.com/css2?family=Noto+Sans+Thai:wght@400;600;700;800&family=Space+Grotesk:wght@600;700&display=swap" rel="stylesheet" />
    <link rel="stylesheet" href="assets/css/smartfarm.css" />
  </head>
  <body>
    <header class="cockpit-header">
      <div class="cockpit-header-inner">
        <div class="brand-block">
          <div class="brand-mark" aria-hidden="true">CMS</div>
          <div class="brand-text">
            <strong>Omkoi Smart Farm Admin CMS</strong>
            <small id="admin-user-label">ระบบจัดการอุปกรณ์ Fail-Safe เซนเซอร์ แจ้งเตือน และเงื่อนไขรีเลย์</small>
          </div>
        </div>

        <div class="header-controls">
          <select id="admin-device-select" class="device-select" aria-label="เลือกอุปกรณ์ที่ต้องการจัดการ" hidden></select>
          <button type="button" class="btn" id="admin-theme-toggle">โหมดสว่าง</button>
          <a class="btn" href="index.php">หน้าจอแสดงผล</a>
          <a class="btn" href="../index.php">เว็บอบรม</a>
          <button type="button" class="btn btn-danger" id="admin-logout-btn" hidden>ออกจากระบบ</button>
        </div>
      </div>
    </header>

    <main
      id="sf-admin-app"
      class="cockpit-main"
      data-public-api="api/public.php"
      data-admin-api="api/admin.php"
      data-csrf="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>"
    >
      <div id="admin-error-banner" class="alert-banner" role="alert" hidden></div>

      <!-- Login View -->
      <section id="admin-login-view" class="login-shell" aria-labelledby="login-heading">
        <span class="chip chip-ok">STANDALONE ADMIN AUTH</span>
        <h1 id="login-heading">เข้าสู่ระบบหลังบ้าน Smart Farm</h1>
        <p>จัดการโรงเรือน ตั้งค่า Fail-Safe, Crop Profile, เซนเซอร์/สอบเทียบ, แจ้งเตือน Telegram/LINE OA, ภาพถ่ายแปลง และเฟิร์มแวร์ ESP32</p>

        <form id="admin-login-form" class="sf-form">
          <label>ชื่อผู้ใช้ (Username)
            <input type="text" name="username" id="login-username" autocomplete="username" value="admin" required />
          </label>
          <label>รหัสผ่าน (Password)
            <input type="password" name="password" id="login-password" autocomplete="current-password" required placeholder="กรอกรหัสผ่านผู้ดูแลระบบ" />
          </label>
          <button type="submit" class="btn btn-primary" id="login-submit-btn">เข้าสู่ระบบ Admin CMS →</button>
        </form>
        <div class="login-hint">ค่าเริ่มต้นสำหรับทดสอบบนเครื่อง (Local XAMPP): <code>admin</code> / <code>Omkoi2027!</code></div>
      </section>

      <!-- Authenticated 7-Tab Admin CMS -->
      <section id="admin-cms-view" hidden>
        <nav class="admin-tabs" role="tablist" aria-label="เมนูจัดการระบบหลังบ้าน">
          <button type="button" class="admin-tab is-active" role="tab" aria-selected="true" data-tab="devices">1. อุปกรณ์ &amp; Fail-Safe</button>
          <button type="button" class="admin-tab" role="tab" aria-selected="false" data-tab="sensors">2. เซนเซอร์ &amp; สอบเทียบ</button>
          <button type="button" class="admin-tab" role="tab" aria-selected="false" data-tab="switches">3. รีเลย์ &amp; Interlock</button>
          <button type="button" class="admin-tab" role="tab" aria-selected="false" data-tab="alerts">4. การแจ้งเตือน &amp; Watchdog</button>
          <button type="button" class="admin-tab" role="tab" aria-selected="false" data-tab="snapshots">5. ภาพถ่ายแปลง</button>
          <button type="button" class="admin-tab" role="tab" aria-selected="false" data-tab="simulator">6. ทดสอบ ESP32 &amp; เฟิร์มแวร์</button>
          <button type="button" class="admin-tab" role="tab" aria-selected="false" data-tab="security">7. ความปลอดภัย &amp; บันทึก</button>
        </nav>

        <!-- TAB 1: DEVICES CRUD + FAIL-SAFE & CROP PROFILES -->
        <section class="tab-panel" data-panel="devices">
          <div class="cms-stack">
            <div class="cms-grid">
              <div class="panel">
                <div class="panel-head"><h2 id="device-form-title">เพิ่ม / แก้ไขอุปกรณ์ (Node)</h2></div>
                <form id="device-form" class="sf-form">
                  <input type="hidden" name="id" value="" />
                  <label>รหัสอุปกรณ์ (Device Code) *
                    <input type="text" name="device_code" maxlength="40" required placeholder="เช่น OMKOI-GH02" />
                  </label>
                  <label>ชื่อโรงเรือน / อุปกรณ์ *
                    <input type="text" name="device_name" maxlength="120" required placeholder="เช่น โรงเรือนเกษตรประณีต 2" />
                  </label>
                  <label>ชื่อโซน / พื้นที่
                    <input type="text" name="zone_name" maxlength="120" placeholder="เช่น แปลงผักสลัดไฮโดรโปนิกส์" />
                  </label>
                  <label>หมายเหตุตำแหน่ง
                    <input type="text" name="location_note" maxlength="200" placeholder="เช่น ด้านหลังอาคารศูนย์นวัตกรรมฯ" />
                  </label>
                  <div class="sf-form-row">
                    <label>โปรโตคอลสื่อสาร (Comm Protocol)
                      <select name="comm_protocol">
                        <option value="wifi_http">Wi-Fi HTTP (โรงเรือน)</option>
                        <option value="lorawan">LoRaWAN (สวนกาแฟพื้นที่สูง)</option>
                        <option value="rs485_gateway">RS485 Gateway</option>
                      </select>
                    </label>
                    <label>LoRaWAN DevEUI (16 hex)
                      <input type="text" name="lorawan_dev_eui" maxlength="32" placeholder="เช่น 70B3D57ED006CF01" />
                    </label>
                  </div>
                  <label>สถานะอุปกรณ์
                    <select name="status">
                      <option value="online">ออนไลน์ (online)</option>
                      <option value="offline">ออฟไลน์ (offline)</option>
                      <option value="maintenance">ซ่อมบำรุง (maintenance)</option>
                    </select>
                  </label>
                  <label class="sf-check">
                    <input type="checkbox" name="regenerate_key" value="1" />
                    <span>สร้าง API Key ใหม่ (Regenerate Key)</span>
                  </label>
                  <div class="form-actions">
                    <button type="submit" class="btn btn-primary">บันทึกอุปกรณ์</button>
                    <button type="button" class="btn" id="device-form-reset">ล้างฟอร์ม</button>
                  </div>
                </form>
              </div>

              <div class="panel">
                <div class="panel-head">
                  <div>
                    <h2>รายการอุปกรณ์ทั้งหมด</h2>
                    <p class="panel-sub">คัดลอก API Key เพื่อนำไปใส่ในเฟิร์มแวร์ ESP32 ของแต่ละโรงเรือน</p>
                  </div>
                </div>
                <div class="table-wrap">
                  <table class="sf-table">
                    <thead>
                      <tr>
                        <th>รหัส</th>
                        <th>ชื่ออุปกรณ์ / โซน</th>
                        <th>API Key</th>
                        <th>สถานะ</th>
                        <th>จัดการ</th>
                      </tr>
                    </thead>
                    <tbody id="devices-table-body"></tbody>
                  </table>
                </div>
              </div>
            </div>

            <div class="cms-grid">
              <div class="panel">
                <div class="panel-head">
                  <div>
                    <h2>ตั้งค่า Fail-Safe &amp; Offline Watchdog</h2>
                    <p class="panel-sub">ป้องกันท่อแตก (Pump–Valve Interlock), ปั๊มไหม้ (Max Run-Time) และบอร์ดขาดการเชื่อมต่อ</p>
                  </div>
                </div>
                <form id="safety-form" class="sf-form">
                  <label class="sf-check">
                    <input type="checkbox" name="interlock_enabled" value="1" checked />
                    <span>เปิดใช้ Pump–Valve Interlock (ห้ามปั๊มทำงานหากไม่มีวาล์วเปิด)</span>
                  </label>
                  <div class="sf-form-row">
                    <label>หน่วงเปิดวาล์ว BV2012-32 (วินาที)
                      <input type="number" min="5" max="120" name="valve_delay_sec" value="25" required />
                    </label>
                    <label>จำกัดเวลาปั๊ม/วาล์วสูงสุด (นาที)
                      <input type="number" min="1" max="180" name="max_runtime_min" value="15" required />
                    </label>
                  </div>
                  <label>Offline Watchdog Timeout (นาที)
                    <input type="number" min="1" max="120" name="offline_timeout_min" value="5" required />
                  </label>
                  <button type="submit" class="btn btn-primary">บันทึกค่า Fail-Safe</button>
                </form>
              </div>

              <div class="panel">
                <div class="panel-head">
                  <div>
                    <h2>โปรไฟล์พืชพื้นที่สูงอมก๋อย (Highland Crop Profiles)</h2>
                    <p class="panel-sub">คลิก 1 ครั้งเพื่อปรับเกณฑ์เซนเซอร์ Min/Max และเงื่อนไข Auto ให้เหมาะกับชนิดพืช</p>
                  </div>
                </div>
                <div id="crop-profiles-grid" class="crop-cards"></div>
              </div>
            </div>
          </div>
        </section>

        <!-- TAB 2: SENSORS CRUD & CALIBRATION AUDIT -->
        <section class="tab-panel" data-panel="sensors" hidden>
          <div class="cms-stack">
            <div class="cms-grid">
              <div class="panel">
                <div class="panel-head"><h2 id="sensor-form-title">เพิ่ม / แก้ไขเซนเซอร์ &amp; สอบเทียบ</h2></div>
                <form id="sensor-form" class="sf-form">
                  <input type="hidden" name="id" value="" />
                  <div class="sf-form-row">
                    <label>Sensor Key (ภาษาอังกฤษ) *
                      <input type="text" name="sensor_key" maxlength="40" required placeholder="เช่น soil_ec, co2_ppm" />
                    </label>
                    <label>ประเภทเซนเซอร์
                      <select name="sensor_type">
                        <option value="temp">temp (อุณหภูมิ)</option>
                        <option value="humidity">humidity (ความชื้นอากาศ)</option>
                        <option value="soil">soil (ความชื้นดิน)</option>
                        <option value="light">light (แสง)</option>
                        <option value="ph">ph (ความเป็นกรด-ด่าง)</option>
                        <option value="ec">ec (ค่าการนำไฟฟ้า)</option>
                        <option value="leaf_wetness">leaf_wetness (ความเปียกใบ Leaf Wetness)</option>
                        <option value="soil_deep">soil_deep (ความชื้นดินชั้นลึก 35 ซม.)</option>
                        <option value="rssi">rssi (สัญญาณ LoRa RSSI)</option>
                        <option value="custom">custom (กำหนดเอง)</option>
                      </select>
                    </label>
                  </div>
                  <label>ชื่อแสดงผลภาษาไทย *
                    <input type="text" name="sensor_name" maxlength="100" required placeholder="เช่น ค่า pH ดิน" />
                  </label>
                  <div class="sf-form-row">
                    <label>หน่วยวัด (Unit) *
                      <input type="text" name="unit" maxlength="20" required placeholder="เช่น °C, %, pH, kLux" />
                    </label>
                    <label>ขาพิน / บัส (Pin Label)
                      <input type="text" name="pin_label" maxlength="40" placeholder="เช่น GPIO34, I2C 0x23" />
                    </label>
                  </div>
                  <div class="sf-form-row">
                    <label>เกณฑ์แจ้งเตือน Min
                      <input type="number" step="0.1" name="min_threshold" placeholder="เช่น 5.5" />
                    </label>
                    <label>เกณฑ์แจ้งเตือน Max
                      <input type="number" step="0.1" name="max_threshold" placeholder="เช่น 7.0" />
                    </label>
                  </div>
                  <div class="sf-form-row">
                    <label>ช่วงกายภาพ Valid Min (Fault Guard)
                      <input type="number" step="0.1" name="valid_min" placeholder="เช่น 0" />
                    </label>
                    <label>ช่วงกายภาพ Valid Max (Fault Guard)
                      <input type="number" step="0.1" name="valid_max" placeholder="เช่น 100" />
                    </label>
                  </div>
                  <div class="sf-form-row">
                    <label>Calibration Gain (คูณ)
                      <input type="number" step="0.0001" name="cal_gain" value="1.0000" required />
                    </label>
                    <label>Calibration Offset (บวก/ลบ)
                      <input type="number" step="0.0001" name="cal_offset" value="0.0000" required />
                    </label>
                  </div>
                  <label>บันทึกเหตุผลการสอบเทียบ (Calibration Note)
                    <input type="text" name="cal_note" maxlength="200" placeholder="เช่น เทียบมาตรฐานกับชุด GLOBE Reference" />
                  </label>
                  <div class="sf-form-row">
                    <label>ลำดับแสดงผล
                      <input type="number" name="sort_order" value="10" />
                    </label>
                    <label class="sf-check" style="margin-top:20px;">
                      <input type="checkbox" name="is_active" value="1" checked />
                      <span>เปิดใช้งาน (Active)</span>
                    </label>
                  </div>
                  <div class="form-actions">
                    <button type="submit" class="btn btn-primary">บันทึกเซนเซอร์</button>
                    <button type="button" class="btn" id="sensor-form-reset">ล้างฟอร์ม</button>
                  </div>
                </form>
              </div>

              <div class="panel">
                <div class="panel-head">
                  <div>
                    <h2>รายการเซนเซอร์และสถานะ Fault Guard</h2>
                    <p class="panel-sub">สูตรสอบเทียบ: ค่าจริง = (Gain × ค่าดิบ) + Offset</p>
                  </div>
                </div>
                <div class="table-wrap">
                  <table class="sf-table">
                    <thead>
                      <tr>
                        <th>Key / ชื่อ</th>
                        <th>หน่วย / พิน</th>
                        <th>เกณฑ์ / Valid</th>
                        <th>Calibration</th>
                        <th>สถานะ</th>
                        <th>จัดการ</th>
                      </tr>
                    </thead>
                    <tbody id="sensors-table-body"></tbody>
                  </table>
                </div>
              </div>
            </div>

            <div class="panel">
              <div class="panel-head">
                <div>
                  <h2>ประวัติการสอบเทียบเซนเซอร์ (Calibration Audit Log)</h2>
                  <p class="panel-sub">บันทึกอัตโนมัติทุกครั้งที่มีการปรับ Gain หรือ Offset</p>
                </div>
              </div>
              <div class="table-wrap">
                <table class="sf-table">
                  <thead>
                    <tr>
                      <th>เวลา</th>
                      <th>เซนเซอร์</th>
                      <th>ค่าเดิม (Gain / Offset)</th>
                      <th>ค่าใหม่ (Gain / Offset)</th>
                      <th>ผู้สอบเทียบ</th>
                      <th>หมายเหตุ</th>
                    </tr>
                  </thead>
                  <tbody id="cal-logs-tbody"></tbody>
                </table>
              </div>
            </div>
          </div>
        </section>

        <!-- TAB 3: SWITCHES / RELAYS CRUD & INTERLOCK -->
        <section class="tab-panel" data-panel="switches" hidden>
          <div class="cms-grid">
            <div class="panel">
              <div class="panel-head"><h2 id="switch-form-title">เพิ่ม / แก้ไขช่องรีเลย์ &amp; Interlock</h2></div>
              <form id="switch-form" class="sf-form">
                <input type="hidden" name="id" value="" />
                <div class="sf-form-row">
                  <label>ช่องรีเลย์ (Channel No.) *
                    <input type="number" min="1" max="16" name="channel_no" value="1" required />
                  </label>
                  <label>ขา GPIO Pin
                    <input type="text" name="gpio_pin" maxlength="20" placeholder="เช่น GPIO26" />
                  </label>
                </div>
                <label>ชื่อรีเลย์ / อุปกรณ์ควบคุม *
                  <input type="text" name="switch_name" maxlength="100" required placeholder="เช่น ปั๊มน้ำหลัก" />
                </label>
                <div class="sf-form-row">
                  <label>บทบาทอุปกรณ์ (Switch Role)
                    <select name="switch_role">
                      <option value="pump">pump (ปั๊มน้ำ — Interlock)</option>
                      <option value="valve">valve (วาล์วไฟฟ้า — Interlock)</option>
                      <option value="fan">fan (พัดลมระบายอากาศ)</option>
                      <option value="mist">mist (พ่นหมอก — VPD Guard)</option>
                      <option value="other">other (อุปกรณ์ทั่วไป)</option>
                    </select>
                  </label>
                  <label>ประเภทโหลด (Load Type)
                    <input type="text" name="load_type" maxlength="100" placeholder="เช่น BV2012-32" />
                  </label>
                </div>
                <div class="sf-form-row">
                  <label>โหมดควบคุม
                    <select name="control_mode" id="sw-mode-select">
                      <option value="manual">Manual (สั่งเอง)</option>
                      <option value="auto">Auto (ตามเซนเซอร์)</option>
                      <option value="timer">Timer (ตั้งเวลา)</option>
                    </select>
                  </label>
                  <label>เซนเซอร์อ้างอิง (Auto)
                    <select name="auto_sensor_key" id="sw-sensor-select"></select>
                  </label>
                </div>
                <div class="sf-form-row">
                  <label>Auto Min
                    <input type="number" step="0.5" name="auto_min" value="40" />
                  </label>
                  <label>Auto Max
                    <input type="number" step="0.5" name="auto_max" value="70" />
                  </label>
                </div>
                <div class="sf-form-row">
                  <label>Timer Start
                    <input type="time" name="timer_start" value="07:00" />
                  </label>
                  <label>Timer End
                    <input type="time" name="timer_end" value="07:15" />
                  </label>
                </div>
                <label class="sf-check">
                  <input type="checkbox" name="vpd_guard_enabled" value="1" />
                  <span>เปิดใช้ VPD Guard (บังคับปิดพ่นหมอก / เปิดพัดลมเมื่อ VPD &lt; 0.4 kPa)</span>
                </label>
                <label class="sf-check">
                  <input type="checkbox" name="is_active" value="1" checked />
                  <span>เปิดใช้งานช่องรีเลย์นี้ (Active)</span>
                </label>
                <div class="form-actions">
                  <button type="submit" class="btn btn-primary">บันทึกช่องรีเลย์</button>
                  <button type="button" class="btn" id="switch-form-reset">ล้างฟอร์ม</button>
                </div>
              </form>
            </div>

            <div class="panel">
              <div class="panel-head">
                <div>
                  <h2>รายการรีเลย์และสั่งงานสด (พร้อม Pump–Valve Interlock)</h2>
                  <p class="panel-sub">หากเปิดปั๊มขณะที่ไม่มีวาล์วเปิด ระบบจะเปิดวาล์วหลักอัตโนมัติตาม Interlock</p>
                </div>
              </div>
              <div class="table-wrap">
                <table class="sf-table">
                  <thead>
                    <tr>
                      <th>CH / GPIO</th>
                      <th>ชื่อรีเลย์ / บทบาท</th>
                      <th>โหมด &amp; เงื่อนไข</th>
                      <th>สถานะสด</th>
                      <th>จัดการ</th>
                    </tr>
                  </thead>
                  <tbody id="switches-table-body"></tbody>
                </table>
              </div>
            </div>
          </div>
        </section>

        <!-- TAB 4: MULTI-CHANNEL ALERTS & WATCHDOG -->
        <section class="tab-panel" data-panel="alerts" hidden>
          <div class="cms-grid">
            <div class="panel">
              <div class="panel-head">
                <div>
                  <h2>ตั้งค่าช่องทางแจ้งเตือน (Telegram / LINE OA / Webhook)</h2>
                  <p class="panel-sub">ส่งแจ้งเตือนอัตโนมัติเมื่อบอร์ดออฟไลน์, เซนเซอร์เสีย, VPD วิกฤต หรือตัดปั๊มฉุกเฉิน</p>
                </div>
              </div>
              <form id="alert-settings-form" class="sf-form">
                <label class="sf-check">
                  <input type="checkbox" name="telegram_enabled" value="1" />
                  <span>เปิดแจ้งเตือน Telegram Bot</span>
                </label>
                <div class="sf-form-row">
                  <label>Telegram Bot Token
                    <input type="text" name="telegram_bot_token" placeholder="123456:ABC-DEF..." />
                  </label>
                  <label>Telegram Chat ID
                    <input type="text" name="telegram_chat_id" placeholder="-100123456789" />
                  </label>
                </div>

                <label class="sf-check">
                  <input type="checkbox" name="line_oa_enabled" value="1" />
                  <span>เปิดแจ้งเตือน LINE Messaging API (LINE OA)</span>
                </label>
                <div class="sf-form-row">
                  <label>LINE Channel Access Token
                    <input type="text" name="line_channel_token" placeholder="Channel access token" />
                  </label>
                  <label>LINE User / Group ID
                    <input type="text" name="line_target_id" placeholder="Uxxxxxxxx / Cxxxxxxxx" />
                  </label>
                </div>

                <label class="sf-check">
                  <input type="checkbox" name="webhook_enabled" value="1" />
                  <span>เปิดแจ้งเตือน Generic JSON Webhook</span>
                </label>
                <label>Webhook URL
                  <input type="text" name="webhook_url" placeholder="https://example.com/webhook" />
                </label>

                <label>Alert Cooldown (นาที — ป้องกันแจ้งเตือนซ้ำถี่เกินไป)
                  <input type="number" min="1" max="240" name="alert_cooldown_min" value="15" required />
                </label>

                <div class="form-actions">
                  <button type="submit" class="btn btn-primary">บันทึกช่องทางแจ้งเตือน</button>
                  <button type="button" class="btn" id="alert-test-btn">ส่งข้อความทดสอบ (Test Alert)</button>
                </div>
              </form>
            </div>

            <div class="panel">
              <div class="panel-head">
                <div>
                  <h2>ศูนย์แจ้งเตือน (Alert Center)</h2>
                  <p class="panel-sub">รายการแจ้งเตือนล่าสุดของอุปกรณ์ที่เลือก</p>
                </div>
                <button type="button" class="btn btn-sm" id="alert-ack-all-btn">รับทราบทั้งหมด (Ack All)</button>
              </div>
              <div class="table-wrap">
                <table class="sf-table">
                  <thead>
                    <tr>
                      <th>เวลา</th>
                      <th>ระดับ / ประเภท</th>
                      <th>ข้อความ</th>
                      <th>การส่ง</th>
                      <th>สถานะ</th>
                    </tr>
                  </thead>
                  <tbody id="alerts-table-body"></tbody>
                </table>
              </div>
            </div>
          </div>
        </section>

        <!-- TAB 5: PHENOTYPING / TIME-LAPSE SNAPSHOTS -->
        <section class="tab-panel" data-panel="snapshots" hidden>
          <div class="cms-grid">
            <div class="panel">
              <div class="panel-head">
                <div>
                  <h2>อัปโหลดภาพถ่ายแปลงปลูก (Phenotyping)</h2>
                  <p class="panel-sub">รองรับ JPG / PNG / WebP ไม่เกิน 5MB ระบบจะแท็ก Temp, Soil และ VPD ล่าสุดให้อัตโนมัติ</p>
                </div>
              </div>
              <form id="snapshot-upload-form" class="sf-form" enctype="multipart/form-data">
                <label>เลือกไฟล์ภาพ *
                  <input type="file" name="photo" accept="image/jpeg,image/png,image/webp" required />
                </label>
                <label>คำบรรยายภาพ (Caption) *
                  <input type="text" name="caption" maxlength="255" required placeholder="เช่น ผักสลัดสัปดาห์ที่ 3 แปลงสาธิตอมก๋อย" />
                </label>
                <button type="submit" class="btn btn-primary">อัปโหลดภาพพร้อมแท็กเซนเซอร์ ↑</button>
              </form>
            </div>

            <div class="panel">
              <div class="panel-head">
                <div>
                  <h2>คลังภาพถ่ายแปลงปลูก</h2>
                  <p class="panel-sub">แสดงบนหน้าจอแสดงผลสาธารณะโดยอัตโนมัติ</p>
                </div>
              </div>
              <div id="admin-snapshots-grid" class="snapshot-grid"></div>
            </div>
          </div>
        </section>

        <!-- TAB 6: LIVE SIMULATOR & FAIL-SAFE ESP32 FIRMWARE -->
        <section class="tab-panel" data-panel="simulator" hidden>
          <div class="cms-grid">
            <div class="panel">
              <div class="panel-head">
                <div>
                  <h2>ส่งค่าเซนเซอร์ทดสอบ (API Ingest)</h2>
                  <p class="panel-sub">ทดสอบ Calibration, Sensor Fault Guard, VPD Guard และ Pump–Valve Interlock</p>
                </div>
              </div>
              <form id="sim-ingest-form" class="sf-form">
                <div id="sim-dynamic-inputs" class="sf-form"></div>
                <button type="submit" class="btn btn-primary">ส่งค่าทดสอบเข้า API Ingest →</button>
              </form>
              <div id="sim-ingest-output" class="login-hint" hidden></div>
            </div>

            <div class="panel">
              <div class="panel-head">
                <div>
                  <h2 id="esp32-fw-heading">เฟิร์มแวร์ ESP32 / LoRaWAN อัตโนมัติ</h2>
                  <p class="panel-sub" id="esp32-fw-sub">สร้างอัตโนมัติตามโปรโตคอลอุปกรณ์ (Wi-Fi Fail-Safe หรือ Solar LoRaWAN Deep Sleep + Gateway Forwarder)</p>
                </div>
                <button type="button" class="btn btn-sm btn-primary" id="copy-esp32-btn">คัดลอกโค้ด ESP32</button>
              </div>
              <pre class="code-block"><code id="esp32-generated-code"></code></pre>
            </div>
          </div>
        </section>

        <!-- TAB 7: SECURITY & AUDIT LOGS -->
        <section class="tab-panel" data-panel="security" hidden>
          <div class="cms-grid">
            <div class="panel">
              <div class="panel-head"><h2>เปลี่ยนรหัสผ่านผู้ดูแลระบบ</h2></div>
              <form id="change-password-form" class="sf-form">
                <label>รหัสผ่านเดิม *
                  <input type="password" name="current_password" required autocomplete="current-password" />
                </label>
                <label>รหัสผ่านใหม่ (อย่างน้อย 8 ตัวอักษร) *
                  <input type="password" name="new_password" minlength="8" required autocomplete="new-password" />
                </label>
                <label>ยืนยันรหัสผ่านใหม่ *
                  <input type="password" name="confirm_password" minlength="8" required autocomplete="new-password" />
                </label>
                <button type="submit" class="btn btn-primary">บันทึกรหัสผ่านใหม่</button>
              </form>
            </div>

            <div class="panel">
              <div class="panel-head">
                <div>
                  <h2>ประวัติการสั่งงาน Fail-Safe และแก้ไขระบบ (Audit Logs)</h2>
                  <p class="panel-sub">รวมคำสั่ง Manual, Auto, Timer, Interlock, Max Run-Time, Sensor Fault และ VPD Guard</p>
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
                  <tbody id="admin-logs-body"></tbody>
                </table>
              </div>
            </div>
          </div>
        </section>
      </section>
    </main>

    <div id="sf-toast" class="sf-toast" role="status" aria-live="polite"></div>
    <script src="assets/js/admin.js" defer></script>
  </body>
</html>
