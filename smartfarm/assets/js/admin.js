const adminApp = document.querySelector("#sf-admin-app");

if (adminApp) {
  const publicApi = adminApp.dataset.publicApi || "api/public.php";
  const adminApi = adminApp.dataset.adminApi || "api/admin.php";
  let csrfToken = adminApp.dataset.csrf || "";

  const loginView = document.querySelector("#admin-login-view");
  const cmsView = document.querySelector("#admin-cms-view");
  const loginForm = document.querySelector("#admin-login-form");
  const logoutBtn = document.querySelector("#admin-logout-btn");
  const userLabel = document.querySelector("#admin-user-label");
  const deviceSelect = document.querySelector("#admin-device-select");
  const errorBanner = document.querySelector("#admin-error-banner");
  const themeToggle = document.querySelector("#admin-theme-toggle");
  const toastEl = document.querySelector("#sf-toast");

  const deviceForm = document.querySelector("#device-form");
  const deviceFormReset = document.querySelector("#device-form-reset");
  const devicesTbody = document.querySelector("#devices-table-body");
  const safetyForm = document.querySelector("#safety-form");
  const cropProfilesGrid = document.querySelector("#crop-profiles-grid");

  const sensorForm = document.querySelector("#sensor-form");
  const sensorFormReset = document.querySelector("#sensor-form-reset");
  const sensorsTbody = document.querySelector("#sensors-table-body");
  const calLogsTbody = document.querySelector("#cal-logs-tbody");

  const switchForm = document.querySelector("#switch-form");
  const switchFormReset = document.querySelector("#switch-form-reset");
  const swSensorSelect = document.querySelector("#sw-sensor-select");
  const switchesTbody = document.querySelector("#switches-table-body");

  const alertSettingsForm = document.querySelector("#alert-settings-form");
  const alertTestBtn = document.querySelector("#alert-test-btn");
  const alertAckAllBtn = document.querySelector("#alert-ack-all-btn");
  const alertsTbody = document.querySelector("#alerts-table-body");

  const snapshotUploadForm = document.querySelector("#snapshot-upload-form");
  const adminSnapshotsGrid = document.querySelector("#admin-snapshots-grid");

  const simIngestForm = document.querySelector("#sim-ingest-form");
  const simDynamicInputs = document.querySelector("#sim-dynamic-inputs");
  const simIngestOutput = document.querySelector("#sim-ingest-output");
  const esp32CodeEl = document.querySelector("#esp32-generated-code");
  const copyEsp32Btn = document.querySelector("#copy-esp32-btn");

  const changePwdForm = document.querySelector("#change-password-form");
  const adminLogsBody = document.querySelector("#admin-logs-body");

  let devicesList = [];
  let currentDeviceCode = "OMKOI-GH01";
  let currentSensors = [];
  let currentSwitches = [];
  let currentSafety = { interlock_enabled: 1, valve_delay_sec: 25, max_runtime_min: 15, offline_timeout_min: 5 };
  let cropProfiles = {};
  let activeCropKey = "lettuce_highland";
  let toastTimer = null;

  const savedTheme = localStorage.getItem("omkoi_sf_theme") || "dark";
  document.documentElement.dataset.theme = savedTheme;
  if (themeToggle) themeToggle.textContent = savedTheme === "dark" ? "โหมดสว่าง" : "โหมดมืด";
  themeToggle?.addEventListener("click", () => {
    const next = document.documentElement.dataset.theme === "dark" ? "light" : "dark";
    document.documentElement.dataset.theme = next;
    localStorage.setItem("omkoi_sf_theme", next);
    themeToggle.textContent = next === "dark" ? "โหมดสว่าง" : "โหมดมืด";
  });

  function showToast(msg) {
    if (!toastEl) return;
    toastEl.textContent = msg;
    toastEl.classList.add("is-show");
    window.clearTimeout(toastTimer);
    toastTimer = window.setTimeout(() => toastEl.classList.remove("is-show"), 2600);
  }

  function showError(msg) {
    if (!errorBanner) return;
    errorBanner.hidden = !msg;
    errorBanner.textContent = msg || "";
  }

  function esc(val) {
    return String(val ?? "")
      .replaceAll("&", "&amp;")
      .replaceAll("<", "&lt;")
      .replaceAll(">", "&gt;")
      .replaceAll('"', "&quot;")
      .replaceAll("'", "&#39;");
  }

  async function apiCall(url, method = "GET", payload = null) {
    const opts = {
      method,
      credentials: "same-origin",
      headers: { "X-CSRF-Token": csrfToken },
    };
    if (payload instanceof FormData) {
      payload.append("csrf_token", csrfToken);
      opts.body = payload;
    } else if (payload !== null) {
      opts.headers["Content-Type"] = "application/json";
      opts.body = JSON.stringify({ ...payload, csrf_token: csrfToken });
    }
    const res = await fetch(url, opts);
    const data = await res.json().catch(() => ({ ok: false, error: "เซิร์ฟเวอร์ตอบกลับไม่ใช่ JSON" }));
    if (data.csrf_token) csrfToken = data.csrf_token;
    if (!res.ok || !data.ok) {
      throw new Error(data.error || `HTTP ${res.status}`);
    }
    return data;
  }

  function getSelectedDeviceObj() {
    return devicesList.find((d) => d.device_code === currentDeviceCode) || devicesList[0] || null;
  }

  function setAuthUI(loggedIn, user = null) {
    if (loginView) loginView.hidden = loggedIn;
    if (cmsView) cmsView.hidden = !loggedIn;
    if (logoutBtn) logoutBtn.hidden = !loggedIn;
    if (deviceSelect) deviceSelect.hidden = !loggedIn;
    if (userLabel) {
      userLabel.textContent = loggedIn
        ? `เข้าสู่ระบบในชื่อ: ${user?.display_name || user?.username || "admin"}`
        : "ระบบจัดการอุปกรณ์ Fail-Safe เซนเซอร์ แจ้งเตือน และเงื่อนไขรีเลย์";
    }
  }

  function activateTab(tabName) {
    document.querySelectorAll(".admin-tab").forEach((t) => {
      const active = t.dataset.tab === tabName;
      t.classList.toggle("is-active", active);
      t.setAttribute("aria-selected", String(active));
    });
    document.querySelectorAll(".tab-panel").forEach((panel) => {
      panel.hidden = panel.dataset.panel !== tabName;
    });
  }

  document.querySelectorAll(".admin-tab").forEach((tab) => {
    tab.addEventListener("click", () => activateTab(tab.dataset.tab));
  });

  if (window.location.hash === "#snapshots") {
    activateTab("snapshots");
  }

  function renderDevicesTable() {
    if (!devicesTbody) return;
    if (!devicesList.length) {
      devicesTbody.innerHTML = '<tr><td colspan="5">ยังไม่มีอุปกรณ์</td></tr>';
      return;
    }
    if (deviceSelect) {
      deviceSelect.innerHTML = devicesList
        .map(
          (d) =>
            `<option value="${esc(d.device_code)}" ${d.device_code === currentDeviceCode ? "selected" : ""}>${esc(
              d.device_code
            )} · ${esc(d.device_name)}</option>`
        )
        .join("");
    }
    devicesTbody.innerHTML = devicesList
      .map(
        (d) => {
          const proto = d.comm_protocol || "wifi_http";
          const protoCls = proto === "lorawan" ? "is-lorawan" : proto === "rs485_gateway" ? "is-rs485" : "is-wifi";
          const protoTxt = proto === "lorawan" ? "LoRaWAN" : proto === "rs485_gateway" ? "RS485" : "Wi-Fi";
          return `
          <tr>
            <td>
              <strong>${esc(d.device_code)}</strong><br />
              <span class="proto-badge ${protoCls}">${esc(protoTxt)}</span>
              ${proto === "lorawan" && d.lorawan_dev_eui ? `<br /><small><code>${esc(d.lorawan_dev_eui)}</code></small>` : ""}
            </td>
            <td><strong>${esc(d.device_name)}</strong><br /><small>${esc(d.zone_name || "-")}</small></td>
            <td>
              <code>${esc(d.api_key || "-")}</code>
              <button type="button" class="btn btn-sm" data-copy-key="${esc(d.api_key || "")}">คัดลอก</button>
            </td>
            <td><span class="chip ${d.status === "online" ? "chip-ok" : d.status === "maintenance" ? "chip-warn" : "chip-danger"}">${esc(
              d.status
            )}</span></td>
            <td>
              <div class="row-actions">
                <button type="button" class="btn btn-sm" data-edit-device="${esc(d.id)}">แก้ไข</button>
                <button type="button" class="btn btn-sm btn-danger" data-del-device="${esc(d.id)}">ลบ</button>
              </div>
            </td>
          </tr>
        `;
        }
      )
      .join("");
  }

  function renderSafetyAndCropProfiles() {
    const dev = getSelectedDeviceObj();
    if (safetyForm && dev) {
      safetyForm.elements.interlock_enabled.checked = Number(dev.interlock_enabled ?? currentSafety.interlock_enabled ?? 1) === 1;
      safetyForm.elements.valve_delay_sec.value = dev.valve_delay_sec ?? currentSafety.valve_delay_sec ?? 25;
      safetyForm.elements.max_runtime_min.value = dev.max_runtime_min ?? currentSafety.max_runtime_min ?? 15;
      safetyForm.elements.offline_timeout_min.value = dev.offline_timeout_min ?? currentSafety.offline_timeout_min ?? 5;
      activeCropKey = dev.crop_profile_key || activeCropKey;
    }

    if (!cropProfilesGrid) return;
    const entries = Object.entries(cropProfiles || {});
    if (!entries.length) {
      cropProfilesGrid.innerHTML = '<p class="panel-sub">ไม่พบรายการ Crop Profiles</p>';
      return;
    }
    cropProfilesGrid.innerHTML = entries
      .map(
        ([key, p]) => {
          const desc = p.description || p.target_summary || p.description_th || "";
          const vpdRange =
            p.vpd_min !== undefined && p.vpd_max !== undefined ? ` (VPD ${p.vpd_min}–${p.vpd_max} kPa)` : "";
          return `
          <button type="button" class="crop-card-btn ${key === activeCropKey ? "is-active" : ""}" data-apply-crop="${esc(key)}">
            <strong>${esc(p.name_th || key)}</strong>
            <small>${esc(desc + vpdRange)}</small>
          </button>
        `;
        }
      )
      .join("");
  }

  function renderSensorsTable() {
    if (!sensorsTbody) return;
    if (!currentSensors.length) {
      sensorsTbody.innerHTML = '<tr><td colspan="6">ยังไม่มีเซนเซอร์สำหรับอุปกรณ์นี้</td></tr>';
    } else {
      sensorsTbody.innerHTML = currentSensors
        .map((s) => {
          const isFault = s.fault_status === "fault";
          return `
            <tr>
              <td><strong>${esc(s.sensor_name)}</strong><br /><code>${esc(s.sensor_key)}</code></td>
              <td>${esc(s.unit)}<br /><small>${esc(s.pin_label || "-")}</small></td>
              <td>${s.min_threshold ?? "-"}–${s.max_threshold ?? "-"}<br /><small>Valid: ${s.valid_min ?? "-"}..${s.valid_max ?? "-"}</small></td>
              <td>×${Number(s.cal_gain ?? 1).toFixed(3)} / ${Number(s.cal_offset ?? 0) >= 0 ? "+" : ""}${Number(
                s.cal_offset ?? 0
              ).toFixed(3)}</td>
              <td>
                <span class="chip ${Number(s.is_active) === 1 ? "chip-ok" : ""}">${Number(s.is_active) === 1 ? "Active" : "ปิด"}</span>
                ${isFault ? '<span class="chip chip-danger">FAULT</span>' : ""}
              </td>
              <td>
                <div class="row-actions">
                  <button type="button" class="btn btn-sm" data-edit-sensor="${esc(s.id)}">แก้ไข</button>
                  <button type="button" class="btn btn-sm btn-danger" data-del-sensor="${esc(s.id)}">ลบ</button>
                </div>
              </td>
            </tr>
          `;
        })
        .join("");
    }

    const activeSensors = currentSensors.filter((s) => Number(s.is_active) === 1);
    if (swSensorSelect) {
      swSensorSelect.innerHTML = (activeSensors.length ? activeSensors : currentSensors)
        .map((s) => `<option value="${esc(s.sensor_key)}">${esc(s.sensor_name)} (${esc(s.sensor_key)})</option>`)
        .join("");
    }

    if (simDynamicInputs) {
      const list = activeSensors.length ? activeSensors : currentSensors;
      simDynamicInputs.innerHTML = list
        .map((s) => {
          const defVal =
            s.sensor_key === "temperature_c"
              ? 33.5
              : s.sensor_key === "air_humidity_pct"
              ? 52.0
              : s.sensor_key === "soil_moisture_pct"
              ? 34.0
              : s.sensor_key === "light_klux"
              ? 48.0
              : s.sensor_key === "soil_ph"
              ? 6.4
              : 25.0;
          return `
            <label>${esc(s.sensor_name)} (${esc(s.unit)}) — <code>${esc(s.sensor_key)}</code>
              <input type="number" step="0.1" name="sensor_${esc(s.sensor_key)}" data-sim-key="${esc(
                s.sensor_key
              )}" value="${defVal}" required />
            </label>
          `;
        })
        .join("");
    }
  }

  function renderCalLogsTable(logs) {
    if (!calLogsTbody) return;
    if (!Array.isArray(logs) || !logs.length) {
      calLogsTbody.innerHTML = '<tr><td colspan="6">ยังไม่มีประวัติการสอบเทียบ</td></tr>';
      return;
    }
    calLogsTbody.innerHTML = logs
      .map(
        (l) => `
          <tr>
            <td>${esc(l.created_at)}</td>
            <td><strong>${esc(l.sensor_name || l.sensor_key || `#${l.sensor_id}`)}</strong></td>
            <td>×${Number(l.old_gain).toFixed(3)} / ${Number(l.old_offset).toFixed(3)}</td>
            <td>×${Number(l.new_gain).toFixed(3)} / ${Number(l.new_offset).toFixed(3)}</td>
            <td>${esc(l.calibrated_by || "-")}</td>
            <td>${esc(l.note || "-")}</td>
          </tr>
        `
      )
      .join("");
  }

  function renderSwitchesTable() {
    if (!switchesTbody) return;
    if (!currentSwitches.length) {
      switchesTbody.innerHTML = '<tr><td colspan="5">ยังไม่มีช่องรีเลย์สำหรับอุปกรณ์นี้</td></tr>';
      return;
    }
    switchesTbody.innerHTML = currentSwitches
      .map((sw) => {
        const isOn = Number(sw.is_on) === 1;
        const ruleDesc =
          sw.control_mode === "auto"
            ? `Auto (${sw.auto_sensor_key || "soil"}: ${sw.auto_min ?? "-"}–${sw.auto_max ?? "-"})`
            : sw.control_mode === "timer"
            ? `Timer (${String(sw.timer_start || "").slice(0, 5)}–${String(sw.timer_end || "").slice(0, 5)})`
            : "Manual";
        return `
          <tr>
            <td><strong>CH${esc(sw.channel_no)}</strong><br /><code>${esc(sw.gpio_pin || "-")}</code></td>
            <td>
              <strong>${esc(sw.switch_name)}</strong><br />
              <span class="chip">${esc(sw.switch_role || "other")}</span>
              ${Number(sw.vpd_guard_enabled) === 1 ? '<span class="chip chip-sky">VPD Guard</span>' : ""}
            </td>
            <td>${esc(ruleDesc)}</td>
            <td>
              <button
                type="button"
                class="relay-state-btn ${isOn ? "is-on" : ""}"
                data-toggle-sw-id="${esc(sw.id)}"
                data-toggle-sw-ch="${esc(sw.channel_no)}"
                data-next="${isOn ? "0" : "1"}"
              >${isOn ? "● ON" : "○ OFF"}</button>
            </td>
            <td>
              <div class="row-actions">
                <button type="button" class="btn btn-sm" data-edit-switch="${esc(sw.id)}">แก้ไข</button>
                <button type="button" class="btn btn-sm btn-danger" data-del-switch="${esc(sw.id)}">ลบ</button>
              </div>
            </td>
          </tr>
        `;
      })
      .join("");
  }

  function renderAlertSettings(settings) {
    if (!alertSettingsForm || !settings) return;
    alertSettingsForm.elements.telegram_enabled.checked = Number(settings.telegram_enabled) === 1;
    alertSettingsForm.elements.telegram_bot_token.value = settings.telegram_bot_token || "";
    alertSettingsForm.elements.telegram_chat_id.value = settings.telegram_chat_id || "";
    alertSettingsForm.elements.line_oa_enabled.checked = Number(settings.line_oa_enabled) === 1;
    alertSettingsForm.elements.line_channel_token.value = settings.line_channel_token || "";
    alertSettingsForm.elements.line_target_id.value = settings.line_target_id || "";
    alertSettingsForm.elements.webhook_enabled.checked = Number(settings.webhook_enabled) === 1;
    alertSettingsForm.elements.webhook_url.value = settings.webhook_url || "";
    alertSettingsForm.elements.alert_cooldown_min.value = settings.alert_cooldown_min ?? 15;
  }

  function renderAlertsTable(alerts) {
    if (!alertsTbody) return;
    if (!Array.isArray(alerts) || !alerts.length) {
      alertsTbody.innerHTML = '<tr><td colspan="5">ยังไม่มีการแจ้งเตือน</td></tr>';
      return;
    }
    alertsTbody.innerHTML = alerts
      .map((a) => {
        const ack = Number(a.is_acknowledged) === 1;
        const sevCls = a.severity === "critical" ? "chip-danger" : a.severity === "warning" ? "chip-warn" : "chip-sky";
        return `
          <tr>
            <td>${esc(a.created_at)}</td>
            <td><span class="chip ${sevCls}">${esc(a.severity)}</span><br /><small>${esc(a.alert_type)}</small></td>
            <td>${esc(a.message)}</td>
            <td><small>${esc(a.delivery_status || "in-app")}</small></td>
            <td>
              ${
                ack
                  ? '<span class="chip chip-ok">รับทราบแล้ว</span>'
                  : `<button type="button" class="btn btn-sm" data-ack-alert="${esc(a.id)}">รับทราบ</button>`
              }
            </td>
          </tr>
        `;
      })
      .join("");
  }

  function renderSnapshotsGrid(snapshots) {
    if (!adminSnapshotsGrid) return;
    if (!Array.isArray(snapshots) || !snapshots.length) {
      adminSnapshotsGrid.innerHTML = '<p class="panel-sub">ยังไม่มีภาพถ่ายแปลงปลูก</p>';
      return;
    }
    adminSnapshotsGrid.innerHTML = snapshots
      .map(
        (snap) => `
          <figure class="snapshot-card">
            <div class="snapshot-thumb"><img src="${esc(snap.image_path)}" alt="${esc(snap.caption || "")}" loading="lazy" /></div>
            <figcaption class="snapshot-body">
              <strong>${esc(snap.caption || "ภาพถ่ายแปลงปลูก")}</strong>
              <small>${esc(snap.captured_at || "")}</small>
              <div class="snapshot-tags">
                ${snap.temp_c !== null && snap.temp_c !== undefined ? `<span class="chip">${Number(snap.temp_c).toFixed(1)}°C</span>` : ""}
                ${snap.soil_pct !== null && snap.soil_pct !== undefined ? `<span class="chip chip-ok">ดิน ${Number(snap.soil_pct).toFixed(0)}%</span>` : ""}
                ${snap.vpd_kpa !== null && snap.vpd_kpa !== undefined ? `<span class="chip chip-sky">VPD ${Number(snap.vpd_kpa).toFixed(2)}</span>` : ""}
              </div>
              <button type="button" class="btn btn-sm btn-danger" data-del-snapshot="${esc(snap.id)}">ลบภาพ</button>
            </figcaption>
          </figure>
        `
      )
      .join("");
  }

  function renderLogsTable(logs) {
    if (!adminLogsBody) return;
    if (!Array.isArray(logs) || !logs.length) {
      adminLogsBody.innerHTML = '<tr><td colspan="5">ยังไม่มีประวัติ</td></tr>';
      return;
    }
    adminLogsBody.innerHTML = logs
      .map((l) => {
        const isOn = Number(l.new_state) === 1;
        return `
          <tr>
            <td>${esc(l.created_at)}</td>
            <td><strong>CH${esc(l.channel_no)}</strong></td>
            <td><span class="chip">${esc(l.action_source)}</span></td>
            <td><span class="chip ${isOn ? "chip-ok" : ""}">${isOn ? "ON" : "OFF"}</span></td>
            <td>${esc(l.note || "-")}</td>
          </tr>
        `;
      })
      .join("");
  }

  function renderEsp32Firmware() {
    if (!esp32CodeEl) return;
    const dev = getSelectedDeviceObj();
    const devCode = dev?.device_code || "OMKOI-GH01";
    const apiKey = dev?.api_key || "OMKOI-SF-2027-KEY";
    const proto = dev?.comm_protocol || "wifi_http";
    const devEui = dev?.lorawan_dev_eui || "70B3D57ED006CF01";
    const valveDelayMs = Number(dev?.valve_delay_sec ?? currentSafety.valve_delay_sec ?? 25) * 1000;
    const maxRuntimeMs = Number(dev?.max_runtime_min ?? currentSafety.max_runtime_min ?? 15) * 60000;
    const activeSensors = currentSensors.filter((s) => Number(s.is_active) === 1);
    const activeSwitches = currentSwitches.filter((sw) => Number(sw.is_active) === 1);
    const baseUrl = new URL(publicApi, window.location.href).href;
    const fwHeading = document.querySelector("#esp32-fw-heading");
    const fwSub = document.querySelector("#esp32-fw-sub");

    if (proto === "lorawan") {
      if (fwHeading) fwHeading.textContent = `เฟิร์มแวร์ Solar LoRaWAN Node (${devCode})`;
      if (fwSub) fwSub.textContent = "ESP32 + SX1262/SX1276 + Deep Sleep 15 นาที + SHT45 + RS485 Dual-Depth 15/35cm + Leaf Wetness + Gateway Forwarder";
      const sensorKeyComment = (activeSensors.length ? activeSensors : [{ sensor_key: "temperature_c" }])
        .map((s) => `"${s.sensor_key}"`)
        .join(", ");

      esp32CodeEl.textContent = `// =========================================================================
// PART 1: Solar LoRaWAN Field Node (ESP32 + SX1262/SX1276 + Deep Sleep)
// Device: ${devCode} | DevEUI: ${devEui} | Active Keys: ${sensorKeyComment}
// Sensors: SHT45 (I2C), RS485 Modbus Soil 15cm & 35cm, BH1750, Leaf Wetness ADC35
// =========================================================================
#include <Wire.h>
#include <RadioLib.h>   // SX1262 / SX1276 LoRaWAN AS923-1 (Thailand 923.2 MHz)
#include <esp_sleep.h>

#define SLEEP_SEC         900ULL   // 15-minute solar deep-sleep duty cycle
#define PIN_LEAF_WETNESS  35       // Capacitive / resistive leaf wetness ADC
#define PIN_RS485_DE_RE   4        // MAX485 direction control

// OTAA Credentials (register on ChirpStack / TTN AS923-1)
uint64_t devEUI  = 0x${devEui}ULL;
uint64_t joinEUI = 0x0000000000000000ULL;
uint8_t  appKey[16] = { 0x2B,0x7E,0x15,0x16,0x28,0xAE,0xD2,0xA6,0xAB,0xF7,0x15,0x88,0x09,0xCF,0x4F,0x3C };

float readMedianAdcPct(int pin) {
  int buf[5];
  for (int i = 0; i < 5; i++) { buf[i] = analogRead(pin); delay(25); }
  for (int i = 0; i < 4; i++)
    for (int j = i + 1; j < 5; j++)
      if (buf[j] < buf[i]) { int t = buf[i]; buf[i] = buf[j]; buf[j] = t; }
  return constrain(map(buf[2], 3600, 1100, 0, 100), 0, 100);
}

void setup() {
  Serial.begin(115200);
  Wire.begin();
  pinMode(PIN_RS485_DE_RE, OUTPUT);

  // 1) Read SHT45, RS485 Dual-Depth Soil (15cm/35cm), BH1750, and Leaf Wetness
  int16_t tempX10     = 205;  // 20.5 C (replace with SHT45 driver)
  uint16_t humX10     = 742;  // 74.2 %RH
  uint16_t soil15X10  = 580;  // 58.0 % (RS485 Ch1, 15cm root zone)
  uint16_t soil35X10  = 640;  // 64.0 % (RS485 Ch2, 35cm deep reserve)
  uint16_t lightX10   = 214;  // 21.4 kLux (under agroforestry shade)
  uint16_t leafWetX10 = (uint16_t)(readMedianAdcPct(PIN_LEAF_WETNESS) * 10);

  // 2) Pack compact 12-byte binary LoRaWAN uplink payload (DR2/DR3 safe)
  uint8_t payload[12] = {
    (uint8_t)(tempX10 >> 8),    (uint8_t)(tempX10 & 0xFF),
    (uint8_t)(humX10 >> 8),     (uint8_t)(humX10 & 0xFF),
    (uint8_t)(soil15X10 >> 8),  (uint8_t)(soil15X10 & 0xFF),
    (uint8_t)(soil35X10 >> 8),  (uint8_t)(soil35X10 & 0xFF),
    (uint8_t)(lightX10 >> 8),   (uint8_t)(lightX10 & 0xFF),
    (uint8_t)(leafWetX10 >> 8), (uint8_t)(leafWetX10 & 0xFF)
  };

  Serial.printf("[LoRaWAN %s] Sending 12B uplink, then deep-sleep %llus\\n", "${devCode}", SLEEP_SEC);
  // node.sendReceive(payload, sizeof(payload)); // Transmit via SX1262 AS923-1

  esp_sleep_enable_timer_wakeup(SLEEP_SEC * 1000000ULL);
  esp_deep_sleep_start();
}

void loop() {}

// =========================================================================
// PART 2: LoRaWAN Gateway / ChirpStack HTTP Webhook -> Omkoi Smart Farm API
// POST ${baseUrl}?action=ingest
// =========================================================================
/*
curl -X POST "${baseUrl}?action=ingest" \\
  -H "Content-Type: application/json" \\
  -d '{
    "device_code": "${devCode}",
    "api_key": "${apiKey}",
    "values": {
      "temperature_c": 20.5,
      "air_humidity_pct": 74.2,
      "soil_moisture_pct": 58.0,
      "soil_moisture_deep_pct": 64.0,
      "light_klux": 21.4,
      "leaf_wetness_pct": 72.0
    }
  }'
*/`;
      return;
    }

    if (fwHeading) fwHeading.textContent = `เฟิร์มแวร์ ESP32 Fail-Safe อัตโนมัติ (${devCode})`;
    if (fwSub) fwSub.textContent = "รวม 5-Sample Median Smoothing + Pump–Valve 25s Interlock + Max Run-Time + Offline Fallback";

    const pumpSw = activeSwitches.find((s) => s.switch_role === "pump") || activeSwitches[0] || { channel_no: 1, gpio_pin: "GPIO26" };
    const valveSw = activeSwitches.find((s) => s.switch_role === "valve") || activeSwitches[1] || { channel_no: 2, gpio_pin: "GPIO27" };
    const pumpPin = String(pumpSw.gpio_pin || "26").replace(/\D+/g, "") || "26";
    const valvePin = String(valveSw.gpio_pin || "27").replace(/\D+/g, "") || "27";

    const sensorLines = (activeSensors.length ? activeSensors : [{ sensor_key: "soil_moisture_pct", sensor_name: "Soil" }])
      .map((s) =>
        s.sensor_key === "soil_moisture_pct"
          ? `    values["soil_moisture_pct"] = readMedianSoilPct(34); // 5-sample median smoothed`
          : `    values["${s.sensor_key}"] = 0.0; // ${s.sensor_name} (${s.pin_label || "pin"})`
      )
      .join("\n");

    esp32CodeEl.textContent = `// Omkoi Smart Farm — Fail-Safe ESP32 Firmware (${devCode})
// Features: 5-Sample Median Smoothing, Pump-Valve ${valveDelayMs / 1000}s Interlock, Max Run-Time Cutoff, Offline Auto Fallback
#include <WiFi.h>
#include <HTTPClient.h>
#include <ArduinoJson.h>

const char* WIFI_SSID   = "OMKOI_SMARTFARM_2.4G";
const char* WIFI_PASS   = "CHANGE_ME_WIFI_PASS";
const char* API_URL     = "${baseUrl}?action=ingest";
const char* DEVICE_CODE = "${devCode}";
const char* API_KEY     = "${apiKey}";

const int PIN_PUMP  = ${pumpPin};   // CH${pumpSw.channel_no} Pump (Mitsubishi S-T12)
const int PIN_VALVE = ${valvePin};  // CH${valveSw.channel_no} Motorized Ball Valve BV2012-32
const unsigned long VALVE_DELAY_MS = ${valveDelayMs}UL;  // Wait for BV2012-32 full open before pump ON
const unsigned long MAX_RUNTIME_MS = ${maxRuntimeMs}UL;  // Local Fail-Safe cutoff if server unreachable

bool pumpState = false, valveState = false;
unsigned long pumpStartMs = 0;

// 5-Sample Median Filter to reject ADC spikes on capacitive soil sensor
float readMedianSoilPct(int analogPin) {
  int buf[5];
  for (int i = 0; i < 5; i++) { buf[i] = analogRead(analogPin); delay(30); }
  for (int i = 0; i < 4; i++) {
    for (int j = i + 1; j < 5; j++) {
      if (buf[j] < buf[i]) { int t = buf[i]; buf[i] = buf[j]; buf[j] = t; }
    }
  }
  int med = buf[2];
  return constrain(map(med, 3200, 1200, 0, 100), 0, 100);
}

// Pump-Valve Interlock Sequence: OPEN valve -> wait ${valveDelayMs / 1000}s -> START pump; STOP pump -> CLOSE valve
void applySafeIrrigation(bool wantPump, bool wantValve) {
  if (wantPump && !wantValve) wantValve = true; // Never dead-head pump against closed valve
  if (wantValve && !valveState) {
    digitalWrite(PIN_VALVE, HIGH);
    valveState = true;
    if (wantPump) delay(VALVE_DELAY_MS);
  }
  if (wantPump && !pumpState) {
    digitalWrite(PIN_PUMP, HIGH);
    pumpState = true;
    pumpStartMs = millis();
  } else if (!wantPump && pumpState) {
    digitalWrite(PIN_PUMP, LOW);
    pumpState = false;
    delay(2000);
  }
  if (!wantValve && valveState && !pumpState) {
    digitalWrite(PIN_VALVE, LOW);
    valveState = false;
  }
}

void setup() {
  Serial.begin(115200);
  pinMode(PIN_PUMP, OUTPUT);  digitalWrite(PIN_PUMP, LOW);
  pinMode(PIN_VALVE, OUTPUT); digitalWrite(PIN_VALVE, LOW);
  WiFi.begin(WIFI_SSID, WIFI_PASS);
}

void loop() {
  // Local Max Run-Time Fail-Safe
  if (pumpState && (millis() - pumpStartMs > MAX_RUNTIME_MS)) {
    Serial.println("[FAIL-SAFE] Max runtime exceeded! Shutting pump & valve OFF.");
    applySafeIrrigation(false, false);
  }

  float soilPct = readMedianSoilPct(34);

  if (WiFi.status() == WL_CONNECTED) {
    StaticJsonDocument<512> payload;
    payload["device_code"] = DEVICE_CODE;
    payload["api_key"]     = API_KEY;
    JsonObject values = payload.createNestedObject("values");
${sensorLines}

    String body;
    serializeJson(payload, body);
    HTTPClient http;
    http.begin(API_URL);
    http.addHeader("Content-Type", "application/json");
    if (http.POST(body) == 200) {
      StaticJsonDocument<1536> doc;
      if (!deserializeJson(doc, http.getString()) && doc["ok"] == true) {
        JsonObject relays = doc["relays"];
        bool wantPump  = (relays["${pumpSw.channel_no}"] | 0) == 1;
        bool wantValve = (relays["${valveSw.channel_no}"] | 0) == 1;
        applySafeIrrigation(wantPump, wantValve);
      }
    }
    http.end();
  } else {
    // Offline Local Auto Fallback (protect crops if Wi-Fi drops)
    if (soilPct > 1.0 && soilPct < 40.0) applySafeIrrigation(true, true);
    else if (soilPct >= 70.0)            applySafeIrrigation(false, false);
  }
  delay(10000);
}`;
  }

  async function loadAdminData() {
    try {
      showError("");
      const devData = await apiCall(`${adminApi}?action=device_list`);
      devicesList = Array.isArray(devData.devices) ? devData.devices : [];
      if (devicesList.length && !devicesList.some((d) => d.device_code === currentDeviceCode)) {
        currentDeviceCode = devicesList[0].device_code;
      }
      renderDevicesTable();

      const dev = getSelectedDeviceObj();
      if (dev) {
        const [sensorData, switchData, stateData, calData, alertCfgData] = await Promise.all([
          apiCall(`${adminApi}?action=sensor_list&device_id=${encodeURIComponent(dev.id)}`),
          apiCall(`${adminApi}?action=switch_list&device_id=${encodeURIComponent(dev.id)}`),
          apiCall(`${publicApi}?action=state&device=${encodeURIComponent(dev.device_code)}`),
          apiCall(`${adminApi}?action=calibration_logs&device_id=${encodeURIComponent(dev.id)}`).catch(() => ({ logs: [] })),
          apiCall(`${adminApi}?action=alert_settings_get&device_id=${encodeURIComponent(dev.id)}`).catch(() => ({ settings: null })),
        ]);
        currentSensors = Array.isArray(sensorData.sensors) ? sensorData.sensors : [];
        currentSwitches = Array.isArray(switchData.switches) ? switchData.switches : [];
        currentSafety = stateData.safety || currentSafety;
        cropProfiles = stateData.crop_profiles || cropProfiles;
        activeCropKey = dev.crop_profile_key || stateData.active_crop_profile?.key || activeCropKey;

        renderSafetyAndCropProfiles();
        renderSensorsTable();
        renderCalLogsTable(calData.logs || []);
        renderSwitchesTable();
        renderAlertSettings(alertCfgData.settings);
        renderAlertsTable(stateData.alerts || []);
        renderSnapshotsGrid(stateData.snapshots || []);
        renderLogsTable(Array.isArray(devData.logs) ? devData.logs : stateData.logs);
        renderEsp32Firmware();
      }
    } catch (err) {
      showError(`โหลดข้อมูลไม่สำเร็จ: ${err.message}`);
    }
  }

  async function checkSession() {
    try {
      const me = await apiCall(`${adminApi}?action=me`);
      if (me.authenticated) {
        setAuthUI(true, me.admin || me.user || null);
        await loadAdminData();
      } else {
        setAuthUI(false);
      }
    } catch (err) {
      setAuthUI(false);
      showError(`ไม่สามารถตรวจสอบสิทธิ์ผู้ดูแลระบบ: ${err.message}`);
    }
  }

  loginForm?.addEventListener("submit", async (e) => {
    e.preventDefault();
    const fd = new FormData(loginForm);
    try {
      showError("");
      const res = await apiCall(`${adminApi}?action=login`, "POST", {
        username: String(fd.get("username") || "").trim(),
        password: String(fd.get("password") || ""),
      });
      loginForm.reset();
      setAuthUI(true, res.admin || res.user || null);
      showToast("เข้าสู่ระบบผู้ดูแลสำเร็จ");
      await loadAdminData();
    } catch (err) {
      showError(`เข้าสู่ระบบไม่สำเร็จ: ${err.message}`);
    }
  });

  logoutBtn?.addEventListener("click", async () => {
    try {
      await apiCall(`${adminApi}?action=logout`, "POST", {});
    } catch {
      // ignore
    }
    setAuthUI(false);
    showToast("ออกจากระบบแล้ว");
  });

  deviceSelect?.addEventListener("change", () => {
    currentDeviceCode = deviceSelect.value;
    loadAdminData();
  });

  // Devices CRUD
  deviceFormReset?.addEventListener("click", () => {
    deviceForm?.reset();
    if (deviceForm) deviceForm.elements.id.value = "";
  });

  deviceForm?.addEventListener("submit", async (e) => {
    e.preventDefault();
    const fd = new FormData(deviceForm);
    try {
      await apiCall(`${adminApi}?action=device_save`, "POST", {
        id: fd.get("id") ? Number(fd.get("id")) : 0,
        device_code: String(fd.get("device_code") || "").trim(),
        device_name: String(fd.get("device_name") || "").trim(),
        zone_name: String(fd.get("zone_name") || "").trim(),
        location_note: String(fd.get("location_note") || "").trim(),
        comm_protocol: String(fd.get("comm_protocol") || "wifi_http"),
        lorawan_dev_eui: String(fd.get("lorawan_dev_eui") || "").trim() || null,
        status: String(fd.get("status") || "online"),
        regenerate_key: fd.get("regenerate_key") === "1" ? 1 : 0,
      });
      deviceForm.reset();
      deviceForm.elements.id.value = "";
      showToast("บันทึกข้อมูลอุปกรณ์สำเร็จ");
      await loadAdminData();
    } catch (err) {
      showToast(`บันทึกไม่สำเร็จ: ${err.message}`);
    }
  });

  devicesTbody?.addEventListener("click", async (e) => {
    const copyBtn = e.target.closest("[data-copy-key]");
    if (copyBtn) {
      try {
        await navigator.clipboard.writeText(copyBtn.dataset.copyKey || "");
        showToast("คัดลอก API Key แล้ว");
      } catch {
        showToast("คัดลอกไม่สำเร็จ");
      }
      return;
    }
    const editBtn = e.target.closest("[data-edit-device]");
    if (editBtn) {
      const dev = devicesList.find((d) => Number(d.id) === Number(editBtn.dataset.editDevice));
      if (!dev || !deviceForm) return;
      deviceForm.elements.id.value = dev.id;
      deviceForm.elements.device_code.value = dev.device_code;
      deviceForm.elements.device_name.value = dev.device_name;
      deviceForm.elements.zone_name.value = dev.zone_name || "";
      deviceForm.elements.location_note.value = dev.location_note || "";
      deviceForm.elements.comm_protocol.value = dev.comm_protocol || "wifi_http";
      deviceForm.elements.lorawan_dev_eui.value = dev.lorawan_dev_eui || "";
      deviceForm.elements.status.value = dev.status || "online";
      deviceForm.elements.regenerate_key.checked = false;
      deviceForm.scrollIntoView({ behavior: "smooth", block: "center" });
      return;
    }
    const delBtn = e.target.closest("[data-del-device]");
    if (delBtn && window.confirm("ยืนยันการลบอุปกรณ์นี้พร้อมข้อมูลทั้งหมด?")) {
      try {
        await apiCall(`${adminApi}?action=device_delete`, "POST", { id: Number(delBtn.dataset.delDevice) });
        showToast("ลบอุปกรณ์แล้ว");
        await loadAdminData();
      } catch (err) {
        showToast(`ลบไม่สำเร็จ: ${err.message}`);
      }
    }
  });

  // Fail-Safe & Crop Profile
  safetyForm?.addEventListener("submit", async (e) => {
    e.preventDefault();
    const dev = getSelectedDeviceObj();
    if (!dev) return;
    const fd = new FormData(safetyForm);
    try {
      await apiCall(`${adminApi}?action=safety_save`, "POST", {
        device_id: Number(dev.id),
        interlock_enabled: fd.get("interlock_enabled") === "1" ? 1 : 0,
        valve_delay_sec: Number(fd.get("valve_delay_sec") || 25),
        max_runtime_min: Number(fd.get("max_runtime_min") || 15),
        offline_timeout_min: Number(fd.get("offline_timeout_min") || 5),
        crop_profile_key: activeCropKey,
      });
      showToast("บันทึกการตั้งค่า Fail-Safe แล้ว");
      await loadAdminData();
    } catch (err) {
      showToast(`บันทึกไม่สำเร็จ: ${err.message}`);
    }
  });

  cropProfilesGrid?.addEventListener("click", async (e) => {
    const btn = e.target.closest("[data-apply-crop]");
    if (!btn) return;
    const dev = getSelectedDeviceObj();
    if (!dev) return;
    const key = btn.dataset.applyCrop;
    try {
      await apiCall(`${adminApi}?action=apply_crop_profile`, "POST", {
        device_id: Number(dev.id),
        crop_profile_key: key,
      });
      showToast(`ปรับใช้โปรไฟล์พืช ${key} สำเร็จ`);
      await loadAdminData();
    } catch (err) {
      showToast(`ปรับใช้โปรไฟล์ไม่สำเร็จ: ${err.message}`);
    }
  });

  // Sensors CRUD
  sensorFormReset?.addEventListener("click", () => {
    sensorForm?.reset();
    if (sensorForm) sensorForm.elements.id.value = "";
  });

  sensorForm?.addEventListener("submit", async (e) => {
    e.preventDefault();
    const dev = getSelectedDeviceObj();
    if (!dev) return;
    const fd = new FormData(sensorForm);
    try {
      await apiCall(`${adminApi}?action=sensor_save`, "POST", {
        id: fd.get("id") ? Number(fd.get("id")) : 0,
        device_id: Number(dev.id),
        device_code: dev.device_code,
        sensor_key: String(fd.get("sensor_key") || "").trim(),
        sensor_name: String(fd.get("sensor_name") || "").trim(),
        sensor_type: String(fd.get("sensor_type") || "custom"),
        unit: String(fd.get("unit") || "").trim(),
        pin_label: String(fd.get("pin_label") || "").trim(),
        min_threshold: fd.get("min_threshold") !== "" ? Number(fd.get("min_threshold")) : null,
        max_threshold: fd.get("max_threshold") !== "" ? Number(fd.get("max_threshold")) : null,
        valid_min: fd.get("valid_min") !== "" ? Number(fd.get("valid_min")) : null,
        valid_max: fd.get("valid_max") !== "" ? Number(fd.get("valid_max")) : null,
        cal_gain: Number(fd.get("cal_gain") || 1),
        cal_offset: Number(fd.get("cal_offset") || 0),
        cal_note: String(fd.get("cal_note") || "").trim(),
        sort_order: Number(fd.get("sort_order") || 10),
        is_active: fd.get("is_active") === "1" ? 1 : 0,
      });
      sensorForm.reset();
      sensorForm.elements.id.value = "";
      showToast("บันทึกเซนเซอร์และประวัติสอบเทียบแล้ว");
      await loadAdminData();
    } catch (err) {
      showToast(`บันทึกเซนเซอร์ไม่สำเร็จ: ${err.message}`);
    }
  });

  sensorsTbody?.addEventListener("click", async (e) => {
    const editBtn = e.target.closest("[data-edit-sensor]");
    if (editBtn) {
      const s = currentSensors.find((x) => Number(x.id) === Number(editBtn.dataset.editSensor));
      if (!s || !sensorForm) return;
      sensorForm.elements.id.value = s.id;
      sensorForm.elements.sensor_key.value = s.sensor_key;
      sensorForm.elements.sensor_name.value = s.sensor_name;
      sensorForm.elements.sensor_type.value = s.sensor_type || "custom";
      sensorForm.elements.unit.value = s.unit || "";
      sensorForm.elements.pin_label.value = s.pin_label || "";
      sensorForm.elements.min_threshold.value = s.min_threshold ?? "";
      sensorForm.elements.max_threshold.value = s.max_threshold ?? "";
      sensorForm.elements.valid_min.value = s.valid_min ?? "";
      sensorForm.elements.valid_max.value = s.valid_max ?? "";
      sensorForm.elements.cal_gain.value = s.cal_gain ?? 1;
      sensorForm.elements.cal_offset.value = s.cal_offset ?? 0;
      sensorForm.elements.cal_note.value = "";
      sensorForm.elements.sort_order.value = s.sort_order ?? 10;
      sensorForm.elements.is_active.checked = Number(s.is_active) === 1;
      sensorForm.scrollIntoView({ behavior: "smooth", block: "center" });
      return;
    }
    const delBtn = e.target.closest("[data-del-sensor]");
    if (delBtn && window.confirm("ยืนยันการลบเซนเซอร์นี้?")) {
      try {
        await apiCall(`${adminApi}?action=sensor_delete`, "POST", { id: Number(delBtn.dataset.delSensor) });
        showToast("ลบเซนเซอร์แล้ว");
        await loadAdminData();
      } catch (err) {
        showToast(`ลบไม่สำเร็จ: ${err.message}`);
      }
    }
  });

  // Switches CRUD & Toggle
  switchFormReset?.addEventListener("click", () => {
    switchForm?.reset();
    if (switchForm) switchForm.elements.id.value = "";
  });

  switchForm?.addEventListener("submit", async (e) => {
    e.preventDefault();
    const dev = getSelectedDeviceObj();
    if (!dev) return;
    const fd = new FormData(switchForm);
    try {
      await apiCall(`${adminApi}?action=switch_save`, "POST", {
        id: fd.get("id") ? Number(fd.get("id")) : 0,
        device_id: Number(dev.id),
        device_code: dev.device_code,
        channel_no: Number(fd.get("channel_no") || 1),
        switch_name: String(fd.get("switch_name") || "").trim(),
        switch_role: String(fd.get("switch_role") || "other"),
        load_type: String(fd.get("load_type") || "").trim(),
        gpio_pin: String(fd.get("gpio_pin") || "").trim(),
        control_mode: String(fd.get("control_mode") || "manual"),
        auto_sensor_key: String(fd.get("auto_sensor_key") || "soil_moisture_pct"),
        auto_min: fd.get("auto_min") !== "" ? Number(fd.get("auto_min")) : null,
        auto_max: fd.get("auto_max") !== "" ? Number(fd.get("auto_max")) : null,
        timer_start: fd.get("timer_start") ? String(fd.get("timer_start")) : null,
        timer_end: fd.get("timer_end") ? String(fd.get("timer_end")) : null,
        vpd_guard_enabled: fd.get("vpd_guard_enabled") === "1" ? 1 : 0,
        is_active: fd.get("is_active") === "1" ? 1 : 0,
      });
      switchForm.reset();
      switchForm.elements.id.value = "";
      showToast("บันทึกช่องรีเลย์สำเร็จ");
      await loadAdminData();
    } catch (err) {
      showToast(`บันทึกรีเลย์ไม่สำเร็จ: ${err.message}`);
    }
  });

  switchesTbody?.addEventListener("click", async (e) => {
    const toggleBtn = e.target.closest("[data-toggle-sw-ch]");
    if (toggleBtn) {
      try {
        await apiCall(`${adminApi}?action=switch_toggle`, "POST", {
          id: Number(toggleBtn.dataset.toggleSwId || 0),
          device_code: currentDeviceCode,
          channel_no: Number(toggleBtn.dataset.toggleSwCh),
          is_on: Number(toggleBtn.dataset.next),
        });
        showToast(`สั่ง ${Number(toggleBtn.dataset.next) ? "เปิด" : "ปิด"} CH${toggleBtn.dataset.toggleSwCh} สำเร็จ`);
        await loadAdminData();
      } catch (err) {
        showToast(`สั่งงานไม่สำเร็จ: ${err.message}`);
      }
      return;
    }
    const editBtn = e.target.closest("[data-edit-switch]");
    if (editBtn) {
      const sw = currentSwitches.find((x) => Number(x.id) === Number(editBtn.dataset.editSwitch));
      if (!sw || !switchForm) return;
      switchForm.elements.id.value = sw.id;
      switchForm.elements.channel_no.value = sw.channel_no;
      switchForm.elements.switch_name.value = sw.switch_name;
      switchForm.elements.switch_role.value = sw.switch_role || "other";
      switchForm.elements.load_type.value = sw.load_type || "";
      switchForm.elements.gpio_pin.value = sw.gpio_pin || "";
      switchForm.elements.control_mode.value = sw.control_mode || "manual";
      if (sw.auto_sensor_key) switchForm.elements.auto_sensor_key.value = sw.auto_sensor_key;
      switchForm.elements.auto_min.value = sw.auto_min ?? "";
      switchForm.elements.auto_max.value = sw.auto_max ?? "";
      switchForm.elements.timer_start.value = sw.timer_start ? String(sw.timer_start).slice(0, 5) : "07:00";
      switchForm.elements.timer_end.value = sw.timer_end ? String(sw.timer_end).slice(0, 5) : "07:15";
      switchForm.elements.vpd_guard_enabled.checked = Number(sw.vpd_guard_enabled) === 1;
      switchForm.elements.is_active.checked = Number(sw.is_active) === 1;
      switchForm.scrollIntoView({ behavior: "smooth", block: "center" });
      return;
    }
    const delBtn = e.target.closest("[data-del-switch]");
    if (delBtn && window.confirm("ยืนยันการลบช่องรีเลย์นี้?")) {
      try {
        await apiCall(`${adminApi}?action=switch_delete`, "POST", { id: Number(delBtn.dataset.delSwitch) });
        showToast("ลบช่องรีเลย์แล้ว");
        await loadAdminData();
      } catch (err) {
        showToast(`ลบไม่สำเร็จ: ${err.message}`);
      }
    }
  });

  // Alert Settings, Test & Ack
  alertSettingsForm?.addEventListener("submit", async (e) => {
    e.preventDefault();
    const dev = getSelectedDeviceObj();
    if (!dev) return;
    const fd = new FormData(alertSettingsForm);
    try {
      await apiCall(`${adminApi}?action=alert_settings_save`, "POST", {
        device_id: Number(dev.id),
        telegram_enabled: fd.get("telegram_enabled") === "1" ? 1 : 0,
        telegram_bot_token: String(fd.get("telegram_bot_token") || "").trim(),
        telegram_chat_id: String(fd.get("telegram_chat_id") || "").trim(),
        line_oa_enabled: fd.get("line_oa_enabled") === "1" ? 1 : 0,
        line_channel_token: String(fd.get("line_channel_token") || "").trim(),
        line_target_id: String(fd.get("line_target_id") || "").trim(),
        webhook_enabled: fd.get("webhook_enabled") === "1" ? 1 : 0,
        webhook_url: String(fd.get("webhook_url") || "").trim(),
        alert_cooldown_min: Number(fd.get("alert_cooldown_min") || 15),
      });
      showToast("บันทึกช่องทางแจ้งเตือนแล้ว");
      await loadAdminData();
    } catch (err) {
      showToast(`บันทึกไม่สำเร็จ: ${err.message}`);
    }
  });

  alertTestBtn?.addEventListener("click", async () => {
    const dev = getSelectedDeviceObj();
    if (!dev) return;
    try {
      const res = await apiCall(`${adminApi}?action=alert_test`, "POST", { device_id: Number(dev.id) });
      const delivery = res.result?.delivery_status || res.delivery_status || "OK";
      showToast(`ส่งข้อความทดสอบแล้ว (${delivery})`);
      await loadAdminData();
    } catch (err) {
      showToast(`ทดสอบแจ้งเตือนไม่สำเร็จ: ${err.message}`);
    }
  });

  alertAckAllBtn?.addEventListener("click", async () => {
    const dev = getSelectedDeviceObj();
    if (!dev) return;
    try {
      await apiCall(`${adminApi}?action=alert_ack`, "POST", { device_id: Number(dev.id), ack_all: true });
      showToast("รับทราบการแจ้งเตือนทั้งหมดแล้ว");
      await loadAdminData();
    } catch (err) {
      showToast(`ดำเนินการไม่สำเร็จ: ${err.message}`);
    }
  });

  alertsTbody?.addEventListener("click", async (e) => {
    const btn = e.target.closest("[data-ack-alert]");
    if (!btn) return;
    try {
      await apiCall(`${adminApi}?action=alert_ack`, "POST", { alert_id: Number(btn.dataset.ackAlert) });
      showToast("รับทราบการแจ้งเตือนแล้ว");
      await loadAdminData();
    } catch (err) {
      showToast(`ดำเนินการไม่สำเร็จ: ${err.message}`);
    }
  });

  // Snapshots Upload & Delete
  snapshotUploadForm?.addEventListener("submit", async (e) => {
    e.preventDefault();
    const dev = getSelectedDeviceObj();
    if (!dev) return;
    const fd = new FormData(snapshotUploadForm);
    fd.append("device_id", String(dev.id));
    try {
      await apiCall(`${adminApi}?action=snapshot_upload`, "POST", fd);
      snapshotUploadForm.reset();
      showToast("อัปโหลดภาพถ่ายแปลงปลูกสำเร็จ");
      await loadAdminData();
    } catch (err) {
      showToast(`อัปโหลดไม่สำเร็จ: ${err.message}`);
    }
  });

  adminSnapshotsGrid?.addEventListener("click", async (e) => {
    const btn = e.target.closest("[data-del-snapshot]");
    if (!btn || !window.confirm("ยืนยันการลบภาพถ่ายนี้?")) return;
    try {
      await apiCall(`${adminApi}?action=snapshot_delete`, "POST", { id: Number(btn.dataset.delSnapshot) });
      showToast("ลบภาพถ่ายแล้ว");
      await loadAdminData();
    } catch (err) {
      showToast(`ลบไม่สำเร็จ: ${err.message}`);
    }
  });

  // Simulator Ingest
  simIngestForm?.addEventListener("submit", async (e) => {
    e.preventDefault();
    const values = {};
    simIngestForm.querySelectorAll("[data-sim-key]").forEach((input) => {
      values[input.dataset.simKey] = Number(input.value);
    });
    try {
      const res = await apiCall(`${publicApi}?action=ingest`, "POST", {
        device_code: currentDeviceCode,
        values,
        temperature_c: values.temperature_c ?? undefined,
        air_humidity_pct: values.air_humidity_pct ?? undefined,
        soil_moisture_pct: values.soil_moisture_pct ?? undefined,
        light_klux: values.light_klux ?? undefined,
      });
      const relaysText = res.relays
        ? Object.entries(res.relays)
            .map(([ch, st]) => `CH${ch}:${Number(st) ? "ON" : "OFF"}`)
            .join(" · ")
        : "-";
      const vpdText = res.vpd && res.vpd.kpa !== null ? `VPD ${Number(res.vpd.kpa).toFixed(2)} kPa (${res.vpd.label_th || ""})` : "";
      if (simIngestOutput) {
        simIngestOutput.hidden = false;
        simIngestOutput.textContent = `ส่งค่าทดสอบสำเร็จ! ${vpdText} | รีเลย์: ${relaysText}`;
      }
      showToast("บันทึกค่าทดสอบและอัปเดต Fail-Safe/Auto Rule แล้ว");
      await loadAdminData();
    } catch (err) {
      showToast(`ส่งค่าทดสอบไม่สำเร็จ: ${err.message}`);
    }
  });

  copyEsp32Btn?.addEventListener("click", async () => {
    try {
      await navigator.clipboard.writeText(esp32CodeEl?.textContent || "");
      showToast("คัดลอกโค้ดเฟิร์มแวร์ ESP32 แล้ว");
    } catch {
      showToast("คัดลอกไม่สำเร็จ");
    }
  });

  // Change Password
  changePwdForm?.addEventListener("submit", async (e) => {
    e.preventDefault();
    const fd = new FormData(changePwdForm);
    const nextPwd = String(fd.get("new_password") || "");
    const confirmPwd = String(fd.get("confirm_password") || "");
    if (nextPwd !== confirmPwd) {
      showToast("รหัสผ่านใหม่และยืนยันรหัสผ่านไม่ตรงกัน");
      return;
    }
    try {
      await apiCall(`${adminApi}?action=change_password`, "POST", {
        current_password: String(fd.get("current_password") || ""),
        new_password: nextPwd,
      });
      changePwdForm.reset();
      showToast("เปลี่ยนรหัสผ่านผู้ดูแลระบบเรียบร้อยแล้ว");
    } catch (err) {
      showToast(`เปลี่ยนรหัสผ่านไม่สำเร็จ: ${err.message}`);
    }
  });

  checkSession();
}
