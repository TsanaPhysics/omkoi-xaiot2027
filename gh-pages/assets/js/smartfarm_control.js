const appEl = document.querySelector("#sf-app");

if (appEl) {
  const apiBase = appEl.dataset.api || "../api/smartfarm.php";
  const deviceCode = appEl.dataset.device || "OMKOI-GH01";
  const csrfToken = appEl.dataset.csrf || "";

  const deviceCodeEl = document.querySelector("#sf-device-code");
  const deviceZoneEl = document.querySelector("#sf-device-zone");
  const statusPillEl = document.querySelector("#sf-status-pill");
  const lastSyncEl = document.querySelector("#sf-last-sync");
  const errorBannerEl = document.querySelector("#sf-error-banner");
  const autoRefreshEl = document.querySelector("#sf-auto-refresh");
  const refreshNowBtn = document.querySelector("#sf-refresh-now");
  const kioskBtn = document.querySelector("#sf-kiosk-btn");
  const switchesGridEl = document.querySelector("#sf-switches-grid");
  const logsBodyEl = document.querySelector("#sf-logs-body");
  const trendCanvas = document.querySelector("#sf-trend-chart");
  const seriesCheckboxes = document.querySelectorAll("[data-series]");
  const ingestForm = document.querySelector("#sf-ingest-form");
  const ingestResultEl = document.querySelector("#sf-ingest-result");
  const ingestSubmitBtn = document.querySelector("#sf-ingest-submit");
  const copyFirmwareBtn = document.querySelector("#sf-copy-firmware");
  const firmwareCodeEl = document.querySelector("#sf-firmware-code");
  const sfToastEl = document.querySelector("#sf-toast");

  let latestHistory = [];
  let latestSwitches = [];
  let pollTimer = null;
  let toastTimer = null;

  const sourceLabels = {
    web_manual: "สั่งผ่านเว็บ",
    auto_rule: "Auto Rule",
    timer: "ตั้งเวลา Timer",
    esp32_sync: "ESP32 Sync",
  };

  function showToast(message) {
    if (!sfToastEl) return;
    sfToastEl.textContent = message;
    sfToastEl.classList.add("is-show");
    window.clearTimeout(toastTimer);
    toastTimer = window.setTimeout(() => sfToastEl.classList.remove("is-show"), 2400);
  }

  function showError(message) {
    if (!errorBannerEl) return;
    if (!message) {
      errorBannerEl.hidden = true;
      errorBannerEl.textContent = "";
    } else {
      errorBannerEl.hidden = false;
      errorBannerEl.textContent = message;
    }
  }

  function escapeHtml(str) {
    return String(str ?? "")
      .replaceAll("&", "&amp;")
      .replaceAll("<", "&lt;")
      .replaceAll(">", "&gt;")
      .replaceAll('"', "&quot;")
      .replaceAll("'", "&#39;");
  }

  function formatTime(isoOrSql) {
    if (!isoOrSql) return "--:--:--";
    const parsed = new Date(String(isoOrSql).replace(" ", "T"));
    if (Number.isNaN(parsed.getTime())) return String(isoOrSql);
    return new Intl.DateTimeFormat("th-TH", {
      hour: "2-digit",
      minute: "2-digit",
      second: "2-digit",
    }).format(parsed);
  }

  function formatShortTime(isoOrSql) {
    if (!isoOrSql) return "";
    const parsed = new Date(String(isoOrSql).replace(" ", "T"));
    if (Number.isNaN(parsed.getTime())) return String(isoOrSql).slice(11, 16);
    return new Intl.DateTimeFormat("th-TH", { hour: "2-digit", minute: "2-digit" }).format(parsed);
  }

  function updateKpiCard(id, value, pct, statusText, statusClass) {
    const card = document.querySelector(`#${id}`);
    if (!card) return;
    const valEl = card.querySelector("[data-kpi-val]");
    const pillEl = card.querySelector("[data-kpi-status]");
    const barEl = card.querySelector("[data-kpi-bar]");
    if (valEl) valEl.textContent = Number.isFinite(value) ? value.toFixed(1) : "--";
    if (pillEl) {
      pillEl.textContent = statusText;
      pillEl.className = `sf-kpi-pill ${statusClass}`;
    }
    if (barEl) {
      const clamped = Math.max(0, Math.min(100, pct));
      barEl.style.width = `${clamped}%`;
    }
  }

  function renderKpis(latest) {
    if (!latest) return;
    const temp = Number(latest.temperature_c);
    const hum = Number(latest.air_humidity_pct);
    const soil = Number(latest.soil_moisture_pct);
    const light = Number(latest.light_klux);

    const tempState = temp >= 35 || temp < 12 ? ["วิกฤต", "is-crit"] : temp > 30 || temp < 18 ? ["เฝ้าระวัง", "is-warn"] : ["เหมาะสม", "is-ok"];
    const humState = hum >= 90 || hum < 35 ? ["วิกฤต", "is-crit"] : hum > 80 || hum < 50 ? ["เฝ้าระวัง", "is-warn"] : ["เหมาะสม", "is-ok"];
    const soilState = soil < 35 || soil > 88 ? ["วิกฤต", "is-crit"] : soil < 45 || soil > 75 ? ["เฝ้าระวัง", "is-warn"] : ["เหมาะสม", "is-ok"];
    const lightState = light > 75 || light < 5 ? ["เฝ้าระวัง", "is-warn"] : ["เหมาะสม", "is-ok"];

    updateKpiCard("kpi-temp", temp, (temp / 50) * 100, tempState[0], tempState[1]);
    updateKpiCard("kpi-humidity", hum, hum, humState[0], humState[1]);
    updateKpiCard("kpi-soil", soil, soil, soilState[0], soilState[1]);
    updateKpiCard("kpi-light", light, (light / 80) * 100, lightState[0], lightState[1]);
  }

  function renderDeviceHeader(device) {
    if (!device) return;
    if (deviceCodeEl) deviceCodeEl.textContent = device.device_code || deviceCode;
    if (deviceZoneEl) {
      deviceZoneEl.textContent = `${device.device_name || "โรงเรือนเกษตรประณีต"} · ${device.zone_name || "โรงเรียนอมก๋อยวิทยาคม"}`;
    }
    if (statusPillEl) {
      const st = device.status || "online";
      statusPillEl.className = `sf-status-pill is-${st}`;
      statusPillEl.textContent = st === "online" ? "● ออนไลน์ (Online)" : st === "maintenance" ? "● ซ่อมบำรุง" : "● ออฟไลน์";
    }
  }

  function drawTrendChart() {
    if (!trendCanvas) return;
    const ctx = trendCanvas.getContext("2d");
    if (!ctx) return;

    const rect = trendCanvas.getBoundingClientRect();
    const width = Math.max(300, Math.floor(rect.width));
    const height = Math.max(200, Math.floor(rect.height));
    const dpr = window.devicePixelRatio || 1;
    trendCanvas.width = width * dpr;
    trendCanvas.height = height * dpr;
    ctx.setTransform(dpr, 0, 0, dpr, 0, 0);

    ctx.clearRect(0, 0, width, height);
    const isFullscreen = document.fullscreenElement === appEl;
    const gridColor = isFullscreen ? "rgba(255,255,255,0.12)" : "rgba(22,53,43,0.1)";
    const textColor = isFullscreen ? "rgba(244,247,241,0.75)" : "rgba(22,53,43,0.65)";

    const pad = { top: 18, right: 20, bottom: 32, left: 42 };
    const plotW = width - pad.left - pad.right;
    const plotH = height - pad.top - pad.bottom;

    // Horizontal grid lines (0..100 scale)
    ctx.font = '11px "Space Grotesk", "Noto Sans Thai", sans-serif';
    ctx.textAlign = "right";
    ctx.textBaseline = "middle";
    for (let v = 0; v <= 100; v += 25) {
      const y = pad.top + plotH - (v / 100) * plotH;
      ctx.strokeStyle = gridColor;
      ctx.lineWidth = 1;
      ctx.beginPath();
      ctx.moveTo(pad.left, y);
      ctx.lineTo(width - pad.right, y);
      ctx.stroke();
      ctx.fillStyle = textColor;
      ctx.fillText(String(v), pad.left - 8, y);
    }

    if (!latestHistory.length) {
      ctx.textAlign = "center";
      ctx.fillStyle = textColor;
      ctx.fillText("ยังไม่มีข้อมูลเซนเซอร์ในฐานข้อมูล", width / 2, height / 2);
      return;
    }

    const activeSeries = new Set();
    seriesCheckboxes.forEach((cb) => {
      if (cb.checked) activeSeries.add(cb.dataset.series);
    });

    const seriesMeta = [
      { key: "soil", field: "soil_moisture_pct", color: "#1d6b4f", max: 100 },
      { key: "humidity", field: "air_humidity_pct", color: "#2b7b91", max: 100 },
      { key: "temp", field: "temperature_c", color: "#d96443", max: 100 },
      { key: "light", field: "light_klux", color: "#d48f2a", max: 100 },
    ];

    const count = latestHistory.length;
    const getX = (idx) => (count === 1 ? pad.left + plotW / 2 : pad.left + (idx / (count - 1)) * plotW);

    // X-axis time labels
    ctx.textAlign = "center";
    ctx.textBaseline = "top";
    ctx.fillStyle = textColor;
    const step = Math.max(1, Math.ceil(count / 6));
    latestHistory.forEach((row, idx) => {
      if (idx % step === 0 || idx === count - 1) {
        ctx.fillText(formatShortTime(row.recorded_at), getX(idx), height - pad.bottom + 8);
      }
    });

    // Plot active series
    seriesMeta.forEach((s) => {
      if (!activeSeries.has(s.key)) return;
      ctx.strokeStyle = s.color;
      ctx.lineWidth = 2.6;
      ctx.lineJoin = "round";
      ctx.lineCap = "round";
      ctx.beginPath();
      latestHistory.forEach((row, idx) => {
        const val = Math.max(0, Math.min(s.max, Number(row[s.field] ?? 0)));
        const x = getX(idx);
        const y = pad.top + plotH - (val / s.max) * plotH;
        if (idx === 0) ctx.moveTo(x, y);
        else ctx.lineTo(x, y);
      });
      ctx.stroke();

      // Highlight latest point
      const lastVal = Math.max(0, Math.min(s.max, Number(latestHistory[count - 1][s.field] ?? 0)));
      const lx = getX(count - 1);
      const ly = pad.top + plotH - (lastVal / s.max) * plotH;
      ctx.fillStyle = "#fff";
      ctx.beginPath();
      ctx.arc(lx, ly, 4.2, 0, Math.PI * 2);
      ctx.fill();
      ctx.stroke();
    });
  }

  function renderSwitches(switches, force = false) {
    if (!switchesGridEl || !Array.isArray(switches)) return;
    latestSwitches = switches;

    // Avoid wiping user's active edits inside a rule form during background polling
    if (!force && switchesGridEl.contains(document.activeElement)) {
      switches.forEach((sw) => {
        const card = switchesGridEl.querySelector(`[data-channel="${sw.channel_no}"]`);
        if (!card) return;
        const isOn = Number(sw.is_on) === 1;
        card.classList.toggle("is-on", isOn);
        const btn = card.querySelector(".sf-power-btn");
        if (btn) {
          btn.classList.toggle("is-on", isOn);
          btn.textContent = isOn ? "● เปิด (ON)" : "○ ปิด (OFF)";
          btn.dataset.nextState = isOn ? "0" : "1";
        }
      });
      return;
    }

    switchesGridEl.innerHTML = switches
      .map((sw) => {
        const ch = Number(sw.channel_no);
        const isOn = Number(sw.is_on) === 1;
        const mode = sw.control_mode || "manual";
        const sensor = sw.auto_sensor || "soil";
        const autoMin = sw.auto_min ?? 40;
        const autoMax = sw.auto_max ?? 70;
        const timerStart = sw.timer_start ? String(sw.timer_start).slice(0, 5) : "07:00";
        const timerEnd = sw.timer_end ? String(sw.timer_end).slice(0, 5) : "07:15";

        return `
          <article class="sf-switch-card ${isOn ? "is-on" : ""}" data-channel="${ch}">
            <div class="sf-switch-top">
              <div>
                <span class="sf-ch-tag">CH ${ch} · ${escapeHtml(mode.toUpperCase())}</span>
                <h3>${escapeHtml(sw.switch_name)}</h3>
                <p class="sf-switch-meta">${escapeHtml(sw.load_type || "")}</p>
              </div>
              <button
                type="button"
                class="sf-power-btn ${isOn ? "is-on" : ""}"
                data-toggle-ch="${ch}"
                data-next-state="${isOn ? "0" : "1"}"
              >${isOn ? "● เปิด (ON)" : "○ ปิด (OFF)"}</button>
            </div>

            <form class="sf-rule-form" data-rule-form="${ch}">
              <input type="hidden" name="switch_name" value="${escapeHtml(sw.switch_name)}" />
              <div class="sf-rule-row">
                <label>โหมดควบคุม
                  <select name="control_mode" data-mode-select>
                    <option value="manual" ${mode === "manual" ? "selected" : ""}>Manual (สั่งเอง)</option>
                    <option value="auto" ${mode === "auto" ? "selected" : ""}>Auto (ตามเซนเซอร์)</option>
                    <option value="timer" ${mode === "timer" ? "selected" : ""}>Timer (ตั้งเวลา)</option>
                  </select>
                </label>
                <label data-auto-field ${mode !== "auto" ? "hidden" : ""}>เซนเซอร์อ้างอิง
                  <select name="auto_sensor">
                    <option value="soil" ${sensor === "soil" ? "selected" : ""}>ความชื้นดิน (%)</option>
                    <option value="temp" ${sensor === "temp" ? "selected" : ""}>อุณหภูมิ (°C)</option>
                    <option value="humidity" ${sensor === "humidity" ? "selected" : ""}>ความชื้นอากาศ (%)</option>
                    <option value="light" ${sensor === "light" ? "selected" : ""}>ความเข้มแสง (kLux)</option>
                  </select>
                </label>
              </div>

              <div class="sf-rule-row" data-auto-field ${mode !== "auto" ? "hidden" : ""}>
                <label>ค่าต่ำสุด (Min)
                  <input type="number" step="0.5" name="auto_min" value="${escapeHtml(autoMin)}" />
                </label>
                <label>ค่าสูงสุด (Max)
                  <input type="number" step="0.5" name="auto_max" value="${escapeHtml(autoMax)}" />
                </label>
              </div>

              <div class="sf-rule-row" data-timer-field ${mode !== "timer" ? "hidden" : ""}>
                <label>เวลาเริ่มเปิด
                  <input type="time" name="timer_start" value="${escapeHtml(timerStart)}" />
                </label>
                <label>เวลาปิด
                  <input type="time" name="timer_end" value="${escapeHtml(timerEnd)}" />
                </label>
              </div>

              <div class="sf-rule-actions">
                <span class="sf-rule-summary">อัปเดตล่าสุด: ${escapeHtml(formatTime(sw.updated_at))}</span>
                <button type="submit" class="sf-btn sf-btn-ghost sf-btn-sm">บันทึกกฎ CH ${ch}</button>
              </div>
            </form>
          </article>
        `;
      })
      .join("");
  }

  function renderLogs(logs) {
    if (!logsBodyEl) return;
    if (!Array.isArray(logs) || logs.length === 0) {
      logsBodyEl.innerHTML = '<tr><td colspan="5" class="sf-empty-cell">ยังไม่มีประวัติการสั่งงานรีเลย์</td></tr>';
      return;
    }

    logsBodyEl.innerHTML = logs
      .map((log) => {
        const isOn = Number(log.new_state) === 1;
        const src = sourceLabels[log.action_source] || log.action_source || "-";
        return `
          <tr>
            <td class="nowrap">${escapeHtml(formatTime(log.created_at))}</td>
            <td><strong>CH ${escapeHtml(log.channel_no)}</strong></td>
            <td><span class="sf-tag sf-tag-src">${escapeHtml(src)}</span></td>
            <td><span class="sf-tag ${isOn ? "sf-tag-on" : "sf-tag-off"}">${isOn ? "ON" : "OFF"}</span></td>
            <td>${escapeHtml(log.note || "-")}</td>
          </tr>
        `;
      })
      .join("");
  }

  async function apiRequest(url, options = {}) {
    const response = await fetch(url, {
      credentials: "same-origin",
      headers: {
        "Content-Type": "application/json",
        "X-CSRF-Token": csrfToken,
        ...(options.headers || {}),
      },
      ...options,
    });
    const data = await response.json().catch(() => ({ ok: false, error: "ไม่สามารถอ่านข้อมูล JSON จากเซิร์ฟเวอร์ได้" }));
    if (!response.ok || !data.ok) {
      throw new Error(data.error || `HTTP ${response.status}`);
    }
    return data;
  }

  async function fetchState(forceSwitchRender = false) {
    try {
      const data = await apiRequest(
        `${apiBase}?action=state&device=${encodeURIComponent(deviceCode)}`,
        { method: "GET", headers: {} }
      );
      showError("");
      renderDeviceHeader(data.device);
      renderKpis(data.latest);
      latestHistory = Array.isArray(data.history) ? data.history : [];
      drawTrendChart();
      renderSwitches(data.switches, forceSwitchRender);
      renderLogs(data.logs);
      if (lastSyncEl) {
        lastSyncEl.textContent = new Intl.DateTimeFormat("th-TH", {
          hour: "2-digit",
          minute: "2-digit",
          second: "2-digit",
        }).format(new Date());
      }
    } catch (err) {
      showError(`ไม่สามารถเชื่อมต่อข้อมูล Smart Farm API: ${err.message}`);
      if (statusPillEl) {
        statusPillEl.className = "sf-status-pill is-offline";
        statusPillEl.textContent = "● เชื่อมต่อไม่ได้";
      }
    }
  }

  // Event delegation for 4-channel ON/OFF toggles & rule forms
  switchesGridEl?.addEventListener("click", async (event) => {
    const toggleBtn = event.target.closest("[data-toggle-ch]");
    if (!toggleBtn) return;

    const channelNo = Number(toggleBtn.dataset.toggleCh);
    const nextState = Number(toggleBtn.dataset.nextState) === 1;
    toggleBtn.disabled = true;
    try {
      const data = await apiRequest(`${apiBase}?action=toggle`, {
        method: "POST",
        body: JSON.stringify({
          device_code: deviceCode,
          channel_no: channelNo,
          is_on: nextState ? 1 : 0,
          csrf_token: csrfToken,
        }),
      });
      showToast(`สั่ง ${nextState ? "เปิด" : "ปิด"} ช่องที่ ${channelNo} สำเร็จ`);
      if (data.logs) renderLogs(data.logs);
      await fetchState(true);
    } catch (err) {
      showToast(`สั่งงานไม่สำเร็จ: ${err.message}`);
      toggleBtn.disabled = false;
    }
  });

  switchesGridEl?.addEventListener("change", (event) => {
    const select = event.target.closest("[data-mode-select]");
    if (!select) return;
    const form = select.closest("form");
    if (!form) return;
    const mode = select.value;
    form.querySelectorAll("[data-auto-field]").forEach((el) => {
      el.hidden = mode !== "auto";
    });
    form.querySelectorAll("[data-timer-field]").forEach((el) => {
      el.hidden = mode !== "timer";
    });
  });

  switchesGridEl?.addEventListener("submit", async (event) => {
    const form = event.target.closest("[data-rule-form]");
    if (!form) return;
    event.preventDefault();
    const channelNo = Number(form.dataset.ruleForm);
    const fd = new FormData(form);
    const submitBtn = form.querySelector('button[type="submit"]');
    if (submitBtn) submitBtn.disabled = true;

    try {
      await apiRequest(`${apiBase}?action=save_rule`, {
        method: "POST",
        body: JSON.stringify({
          device_code: deviceCode,
          channel_no: channelNo,
          switch_name: String(fd.get("switch_name") || `Channel ${channelNo}`),
          control_mode: String(fd.get("control_mode") || "manual"),
          auto_sensor: String(fd.get("auto_sensor") || "soil"),
          auto_min: Number(fd.get("auto_min") || 0),
          auto_max: Number(fd.get("auto_max") || 100),
          timer_start: fd.get("timer_start") ? String(fd.get("timer_start")) : null,
          timer_end: fd.get("timer_end") ? String(fd.get("timer_end")) : null,
          csrf_token: csrfToken,
        }),
      });
      showToast(`บันทึกกฎควบคุมช่องที่ ${channelNo} เรียบร้อยแล้ว`);
      await fetchState(true);
    } catch (err) {
      showToast(`บันทึกกฎไม่สำเร็จ: ${err.message}`);
    } finally {
      if (submitBtn) submitBtn.disabled = false;
    }
  });

  // ESP32 Ingest Simulator presets & submit
  const ingestPresets = {
    dry: { temp: 36.2, hum: 41.0, soil: 28.0, light: 64.0 },
    cool: { temp: 21.0, hum: 74.0, soil: 62.0, light: 18.5 },
    noon: { temp: 34.0, hum: 46.5, soil: 38.0, light: 56.0 },
  };

  document.querySelectorAll("[data-ingest-preset]").forEach((btn) => {
    btn.addEventListener("click", () => {
      const p = ingestPresets[btn.dataset.ingestPreset];
      if (!p) return;
      document.querySelector("#ingest-temp").value = String(p.temp);
      document.querySelector("#ingest-humidity").value = String(p.hum);
      document.querySelector("#ingest-soil").value = String(p.soil);
      document.querySelector("#ingest-light").value = String(p.light);
    });
  });

  ingestForm?.addEventListener("submit", async (event) => {
    event.preventDefault();
    const fd = new FormData(ingestForm);
    if (ingestSubmitBtn) ingestSubmitBtn.disabled = true;

    try {
      const data = await apiRequest(`${apiBase}?action=ingest`, {
        method: "POST",
        body: JSON.stringify({
          device_code: deviceCode,
          csrf_token: csrfToken,
          temperature_c: Number(fd.get("temperature_c")),
          air_humidity_pct: Number(fd.get("air_humidity_pct")),
          soil_moisture_pct: Number(fd.get("soil_moisture_pct")),
          light_klux: Number(fd.get("light_klux")),
        }),
      });
      const relaySummary = data.relays
        ? Object.entries(data.relays)
            .map(([ch, val]) => `CH${ch}: ${Number(val) === 1 ? "ON" : "OFF"}`)
            .join(" · ")
        : "";
      if (ingestResultEl) {
        ingestResultEl.hidden = false;
        ingestResultEl.textContent = `บันทึกค่าเซนเซอร์ลง MySQL สำเร็จ! ผลคำสั่งรีเลย์กลับไปยัง ESP32 → ${relaySummary}`;
      }
      showToast("ส่งค่าเซนเซอร์และอัปเดต Auto Rule สำเร็จ");
      await fetchState(true);
    } catch (err) {
      showToast(`ส่งค่าเซนเซอร์ไม่สำเร็จ: ${err.message}`);
    } finally {
      if (ingestSubmitBtn) ingestSubmitBtn.disabled = false;
    }
  });

  // Firmware copy button
  copyFirmwareBtn?.addEventListener("click", async () => {
    try {
      await navigator.clipboard.writeText(firmwareCodeEl?.textContent || "");
      showToast("คัดลอกโค้ดเฟิร์มแวร์ ESP32 แล้ว");
    } catch {
      showToast("ไม่สามารถคัดลอกได้ กรุณาเลือกคัดลอกจากกล่องโค้ด");
    }
  });

  // Kiosk fullscreen toggle
  kioskBtn?.addEventListener("click", async () => {
    try {
      if (document.fullscreenElement === appEl) {
        await document.exitFullscreen();
      } else {
        await appEl.requestFullscreen();
      }
    } catch {
      showToast("เบราว์เซอร์ไม่รองรับโหมดเต็มจอในขณะนี้");
    }
  });

  document.addEventListener("fullscreenchange", () => {
    if (kioskBtn) {
      kioskBtn.textContent =
        document.fullscreenElement === appEl
          ? "ออกจากโหมดเต็มจอ"
          : "โหมดแสดงผลเต็มจอ (Kiosk Display)";
    }
    window.setTimeout(drawTrendChart, 120);
  });

  seriesCheckboxes.forEach((cb) => cb.addEventListener("change", drawTrendChart));
  refreshNowBtn?.addEventListener("click", () => fetchState(false));

  if ("ResizeObserver" in window && trendCanvas?.parentElement) {
    new ResizeObserver(() => drawTrendChart()).observe(trendCanvas.parentElement);
  }

  function startPolling() {
    window.clearInterval(pollTimer);
    pollTimer = window.setInterval(() => {
      if (!document.hidden && autoRefreshEl?.checked) {
        fetchState(false);
      }
    }, 5000);
  }

  document.addEventListener("visibilitychange", () => {
    if (!document.hidden && autoRefreshEl?.checked) {
      fetchState(false);
    }
  });

  fetchState(true);
  startPolling();
}
