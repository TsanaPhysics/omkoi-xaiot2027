const displayApp = document.querySelector("#sf-display-app");

if (displayApp) {
  const publicApi = displayApp.dataset.publicApi || "api/public.php";
  const adminApi = displayApp.dataset.adminApi || "api/admin.php";
  let csrfToken = displayApp.dataset.csrf || "";

  const deviceSelect = document.querySelector("#sf-device-select");
  const deviceTitle = document.querySelector("#sf-device-title");
  const zoneLabel = document.querySelector("#sf-zone-label");
  const livePill = document.querySelector("#sf-live-pill");
  const lastSync = document.querySelector("#sf-last-sync");
  const errorBanner = document.querySelector("#sf-error-banner");
  const alertsBanner = document.querySelector("#sf-alerts-banner");
  const cropNameEl = document.querySelector("#sf-crop-name");
  const cropTargetsEl = document.querySelector("#sf-crop-targets");
  const safetyBadgesEl = document.querySelector("#sf-safety-badges");
  const rustCardEl = document.querySelector("#sf-rust-card");
  const rustBadgeEl = document.querySelector("#sf-rust-badge");
  const rustLabelEl = document.querySelector("#sf-rust-label");
  const rustAdviceEl = document.querySelector("#sf-rust-advice");
  const rustWetnessEl = document.querySelector("#sf-rust-wetness");
  const autoRefresh = document.querySelector("#sf-auto-refresh");
  const refreshBtn = document.querySelector("#sf-refresh-btn");
  const csvLink = document.querySelector("#sf-csv-link");
  const themeToggle = document.querySelector("#sf-theme-toggle");
  const kioskBtn = document.querySelector("#sf-kiosk-btn");
  const sensorGrid = document.querySelector("#sf-sensor-grid");
  const vpdVal = document.querySelector("#sf-vpd-val");
  const vpdBadge = document.querySelector("#sf-vpd-badge");
  const chartSensorSelect = document.querySelector("#sf-chart-sensor");
  const trendCanvas = document.querySelector("#sf-trend-canvas");
  const relayGrid = document.querySelector("#sf-relay-grid");
  const relayHint = document.querySelector("#sf-relay-hint");
  const logsBody = document.querySelector("#sf-logs-body");
  const snapshotsGrid = document.querySelector("#sf-snapshots-grid");
  const snapLightbox = document.querySelector("#sf-snap-lightbox");
  const snapLbImg = document.querySelector("#sf-snap-lb-img");
  const snapLbTitle = document.querySelector("#sf-snap-lb-title");
  const snapLbMeta = document.querySelector("#sf-snap-lb-meta");
  const snapLbClose = document.querySelector("#sf-snap-lb-close");
  const toastEl = document.querySelector("#sf-toast");

  const roleLabels = {
    pump: "ปั๊มน้ำ",
    valve: "วาล์วไฟฟ้า",
    fan: "พัดลม",
    mist: "พ่นหมอก",
    other: "อุปกรณ์ทั่วไป",
  };

  let selectedDevice = new URLSearchParams(window.location.search).get("device") || "OMKOI-GH01";
  let latestState = null;
  let selectedChartSensor = "";
  let pollTimer = null;
  let toastTimer = null;

  // Theme init
  const savedTheme = localStorage.getItem("omkoi_sf_theme") || "dark";
  document.documentElement.dataset.theme = savedTheme;
  if (themeToggle) {
    themeToggle.textContent = savedTheme === "dark" ? "โหมดสว่าง" : "โหมดมืด";
  }

  themeToggle?.addEventListener("click", () => {
    const next = document.documentElement.dataset.theme === "dark" ? "light" : "dark";
    document.documentElement.dataset.theme = next;
    localStorage.setItem("omkoi_sf_theme", next);
    themeToggle.textContent = next === "dark" ? "โหมดสว่าง" : "โหมดมืด";
    drawTrendChart();
  });

  function showToast(msg) {
    if (!toastEl) return;
    toastEl.textContent = msg;
    toastEl.classList.add("is-show");
    window.clearTimeout(toastTimer);
    toastTimer = window.setTimeout(() => toastEl.classList.remove("is-show"), 2400);
  }

  function showError(msg) {
    if (!errorBanner) return;
    if (!msg) {
      errorBanner.hidden = true;
      errorBanner.textContent = "";
    } else {
      errorBanner.hidden = false;
      errorBanner.textContent = msg;
    }
  }

  function esc(val) {
    return String(val ?? "")
      .replaceAll("&", "&amp;")
      .replaceAll("<", "&lt;")
      .replaceAll(">", "&gt;")
      .replaceAll('"', "&quot;")
      .replaceAll("'", "&#39;");
  }

  function fmtTime(raw) {
    if (!raw) return "--:--:--";
    const d = new Date(String(raw).replace(" ", "T"));
    if (Number.isNaN(d.getTime())) return String(raw);
    return new Intl.DateTimeFormat("th-TH", { hour: "2-digit", minute: "2-digit", second: "2-digit" }).format(d);
  }

  function fmtShortTime(raw) {
    if (!raw) return "";
    const d = new Date(String(raw).replace(" ", "T"));
    if (Number.isNaN(d.getTime())) return String(raw).slice(11, 16);
    return new Intl.DateTimeFormat("th-TH", { hour: "2-digit", minute: "2-digit" }).format(d);
  }

  function getHistorySensorValue(row, key) {
    if (!row) return null;
    if (row.values && typeof row.values === "object" && row.values[key] !== undefined && row.values[key] !== null) {
      return Number(row.values[key]);
    }
    if (row.values_json && typeof row.values_json === "string") {
      try {
        const parsed = JSON.parse(row.values_json);
        if (parsed && parsed[key] !== undefined && parsed[key] !== null) {
          return Number(parsed[key]);
        }
      } catch {
        // ignore invalid json
      }
    }
    if (row[key] !== undefined && row[key] !== null) {
      return Number(row[key]);
    }
    return null;
  }

  function renderDevices(devices, current) {
    if (!deviceSelect || !Array.isArray(devices) || !devices.length) return;
    const currentCode = current?.device_code || selectedDevice;
    deviceSelect.innerHTML = devices
      .map(
        (d) =>
          `<option value="${esc(d.device_code)}" ${d.device_code === currentCode ? "selected" : ""}>${esc(
            d.device_code
          )} · ${esc(d.device_name)}</option>`
      )
      .join("");
    selectedDevice = currentCode;
    if (deviceTitle) deviceTitle.textContent = `${current?.device_code || currentCode} — ${current?.device_name || ""}`;
    if (zoneLabel) zoneLabel.textContent = current?.zone_name || "โรงเรียนอมก๋อยวิทยาคม";
    if (csvLink) csvLink.href = `${publicApi}?action=export_csv&device=${encodeURIComponent(currentCode)}`;

    if (livePill) {
      const st = current?.status || "online";
      livePill.className = `live-pill ${st === "offline" ? "is-offline" : st === "maintenance" ? "is-maintenance" : ""}`;
      livePill.innerHTML = `<span class="live-dot"></span><span>${
        st === "online" ? "ออนไลน์ (Live)" : st === "maintenance" ? "ซ่อมบำรุง" : "ออฟไลน์"
      }</span>`;
    }
  }

  function renderSensors(sensors) {
    if (!sensorGrid) return;
    if (!Array.isArray(sensors) || !sensors.length) {
      sensorGrid.innerHTML = '<article class="sensor-card"><span class="sensor-name">ยังไม่มีเซนเซอร์ที่เปิดใช้งาน</span></article>';
      return;
    }

    sensorGrid.innerHTML = sensors
      .map((s) => {
        const rawVal = s.latest_value;
        const hasVal = rawVal !== null && rawVal !== undefined && !Number.isNaN(Number(rawVal));
        const numVal = hasVal ? Number(rawVal) : null;
        const minT = s.min_threshold !== null && s.min_threshold !== undefined ? Number(s.min_threshold) : null;
        const maxT = s.max_threshold !== null && s.max_threshold !== undefined ? Number(s.max_threshold) : null;

        const isFault = s.fault_status === "fault";
        let badgeClass = "chip-ok";
        let badgeText = "เหมาะสม";
        if (isFault) {
          badgeClass = "chip-danger";
          badgeText = "SENSOR FAULT";
        } else if (!hasVal) {
          badgeClass = "";
          badgeText = "รอข้อมูล";
        } else if (minT !== null && numVal < minT) {
          badgeClass = "chip-warn";
          badgeText = `ต่ำกว่า ${minT}`;
        } else if (maxT !== null && numVal > maxT) {
          badgeClass = "chip-danger";
          badgeText = `เกิน ${maxT}`;
        }

        const gain = Number(s.cal_gain ?? 1);
        const offset = Number(s.cal_offset ?? 0);
        const calibrated = Math.abs(gain - 1) > 0.0001 || Math.abs(offset) > 0.0001;
        const lastCal = s.last_calibrated_at ? String(s.last_calibrated_at).slice(0, 10) : "";

        return `
          <article class="sensor-card ${isFault ? "is-fault" : ""}">
            <div class="sensor-card-head">
              <span class="sensor-name">${esc(s.sensor_name)}</span>
              <span class="chip ${badgeClass}">${esc(badgeText)}</span>
            </div>
            <div class="sensor-val">
              <strong>${hasVal ? numVal.toFixed(1) : "--"}</strong>
              <span>${esc(s.unit || "")}</span>
            </div>
            ${isFault ? '<div class="sensor-fault-note">ค่าอยู่นอกช่วงกายภาพ — พักกฎ Auto อัตโนมัติเพื่อความปลอดภัย</div>' : ""}
            <div class="sensor-meta">
              ${s.pin_label ? `<span class="chip">${esc(s.pin_label)}</span>` : ""}
              ${minT !== null || maxT !== null ? `<span class="chip">เกณฑ์ ${minT ?? "-"}–${maxT ?? "-"}</span>` : ""}
              ${calibrated ? `<span class="chip chip-sky">Cal ×${gain.toFixed(2)} ${offset >= 0 ? "+" : ""}${offset.toFixed(2)}</span>` : ""}
              ${lastCal ? `<span class="chip">สอบเทียบ ${esc(lastCal)}</span>` : ""}
            </div>
          </article>
        `;
      })
      .join("");

    // Populate chart sensor selector
    if (chartSensorSelect) {
      if (!selectedChartSensor || !sensors.some((s) => s.sensor_key === selectedChartSensor)) {
        selectedChartSensor = sensors[0].sensor_key;
      }
      chartSensorSelect.innerHTML = sensors
        .map(
          (s) =>
            `<option value="${esc(s.sensor_key)}" ${s.sensor_key === selectedChartSensor ? "selected" : ""}>${esc(
              s.sensor_name
            )} (${esc(s.unit || "")})</option>`
        )
        .join("");
    }
  }

  function renderVpd(vpd) {
    if (!vpdVal || !vpdBadge) return;
    if (!vpd || vpd.kpa === null || vpd.kpa === undefined) {
      vpdVal.textContent = "--";
      vpdBadge.className = "vpd-badge";
      vpdBadge.textContent = "รอข้อมูลอุณหภูมิและความชื้น";
      return;
    }
    const kpa = Number(vpd.kpa);
    vpdVal.textContent = kpa.toFixed(2);
    let cls = "vpd-optimal";
    let label = vpd.label_th || "เหมาะสม";
    if (kpa < 0.4) {
      cls = "vpd-humid";
      label = vpd.label_th || "ชื้นจัด — เสี่ยงเชื้อรา (<0.4 kPa)";
    } else if (kpa <= 1.2) {
      cls = "vpd-optimal";
      label = vpd.label_th || "เหมาะสมต่อการเจริญเติบโต (0.4–1.2 kPa)";
    } else if (kpa <= 1.6) {
      cls = "vpd-fruiting";
      label = vpd.label_th || "เหมาะช่วงติดผล (1.2–1.6 kPa)";
    } else {
      cls = "vpd-critical";
      label = vpd.label_th || "วิกฤต — อากาศแห้งจัด (>1.6 kPa)";
    }
    vpdBadge.className = `vpd-badge ${cls}`;
    vpdBadge.textContent = label;
  }

  function drawTrendChart() {
    if (!trendCanvas || !latestState) return;
    const ctx = trendCanvas.getContext("2d");
    if (!ctx) return;

    const rect = trendCanvas.getBoundingClientRect();
    const width = Math.max(280, Math.floor(rect.width));
    const height = Math.max(200, Math.floor(rect.height));
    const dpr = window.devicePixelRatio || 1;
    trendCanvas.width = width * dpr;
    trendCanvas.height = height * dpr;
    ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
    ctx.clearRect(0, 0, width, height);

    const styles = getComputedStyle(document.documentElement);
    const borderCol = styles.getPropertyValue("--border").trim() || "rgba(148,163,184,0.2)";
    const mutedCol = styles.getPropertyValue("--muted").trim() || "#94a3b8";
    const lineCol = styles.getPropertyValue("--emerald").trim() || "#10b981";

    const history = Array.isArray(latestState.history) ? latestState.history : [];
    const points = history
      .map((row) => ({ t: row.recorded_at, v: getHistorySensorValue(row, selectedChartSensor) }))
      .filter((p) => p.v !== null && !Number.isNaN(p.v));

    if (!points.length) {
      ctx.fillStyle = mutedCol;
      ctx.font = '13px "Noto Sans Thai", sans-serif';
      ctx.textAlign = "center";
      ctx.fillText("ยังไม่มีข้อมูลย้อนหลังสำหรับเซนเซอร์นี้", width / 2, height / 2);
      return;
    }

    const vals = points.map((p) => p.v);
    let minV = Math.min(...vals);
    let maxV = Math.max(...vals);
    if (maxV - minV < 2) {
      minV = Math.max(0, minV - 2);
      maxV += 2;
    } else {
      const padV = (maxV - minV) * 0.15;
      minV = Math.max(0, minV - padV);
      maxV += padV;
    }

    const pad = { top: 18, right: 20, bottom: 30, left: 46 };
    const plotW = width - pad.left - pad.right;
    const plotH = height - pad.top - pad.bottom;

    ctx.font = '11px "Space Grotesk", "Noto Sans Thai", sans-serif';
    ctx.textAlign = "right";
    ctx.textBaseline = "middle";
    for (let i = 0; i <= 4; i += 1) {
      const frac = i / 4;
      const y = pad.top + plotH - frac * plotH;
      const labelVal = minV + frac * (maxV - minV);
      ctx.strokeStyle = borderCol;
      ctx.lineWidth = 1;
      ctx.beginPath();
      ctx.moveTo(pad.left, y);
      ctx.lineTo(width - pad.right, y);
      ctx.stroke();
      ctx.fillStyle = mutedCol;
      ctx.fillText(labelVal.toFixed(1), pad.left - 8, y);
    }

    const getX = (idx) => (points.length === 1 ? pad.left + plotW / 2 : pad.left + (idx / (points.length - 1)) * plotW);
    const getY = (val) => pad.top + plotH - ((val - minV) / (maxV - minV)) * plotH;

    // Area fill
    ctx.beginPath();
    points.forEach((p, idx) => {
      const x = getX(idx);
      const y = getY(p.v);
      if (idx === 0) ctx.moveTo(x, y);
      else ctx.lineTo(x, y);
    });
    ctx.lineTo(getX(points.length - 1), pad.top + plotH);
    ctx.lineTo(getX(0), pad.top + plotH);
    ctx.closePath();
    ctx.fillStyle = "rgba(16, 185, 129, 0.14)";
    ctx.fill();

    // Line stroke
    ctx.beginPath();
    points.forEach((p, idx) => {
      const x = getX(idx);
      const y = getY(p.v);
      if (idx === 0) ctx.moveTo(x, y);
      else ctx.lineTo(x, y);
    });
    ctx.strokeStyle = lineCol;
    ctx.lineWidth = 2.6;
    ctx.lineJoin = "round";
    ctx.stroke();

    // Dots & X labels
    ctx.textAlign = "center";
    ctx.textBaseline = "top";
    const step = Math.max(1, Math.ceil(points.length / 6));
    points.forEach((p, idx) => {
      const x = getX(idx);
      const y = getY(p.v);
      if (idx === points.length - 1) {
        ctx.fillStyle = "#fff";
        ctx.beginPath();
        ctx.arc(x, y, 4.5, 0, Math.PI * 2);
        ctx.fill();
        ctx.strokeStyle = lineCol;
        ctx.stroke();
      }
      if (idx % step === 0 || idx === points.length - 1) {
        ctx.fillStyle = mutedCol;
        ctx.fillText(fmtShortTime(p.t), x, height - pad.bottom + 8);
      }
    });
  }

  function renderRelays(switches, isAdmin) {
    if (!relayGrid) return;
    if (relayHint) {
      relayHint.textContent = isAdmin
        ? "เข้าสู่ระบบผู้ดูแลแล้ว — คลิกปุ่มเพื่อสั่งเปิด–ปิดรีเลย์ได้ทันที"
        : "โหมดแสดงผลสาธารณะ (เข้าสู่ระบบหลังบ้านเพื่อสั่งเปิด–ปิด)";
    }
    if (!Array.isArray(switches) || !switches.length) {
      relayGrid.innerHTML = '<div class="relay-card">ยังไม่มีช่องรีเลย์ที่เปิดใช้งาน</div>';
      return;
    }

    relayGrid.innerHTML = switches
      .map((sw) => {
        const isOn = Number(sw.is_on) === 1;
        const mode = sw.control_mode || "manual";
        const ruleInfo =
          mode === "auto"
            ? `Auto (${sw.auto_sensor_key || "soil"}: ${sw.auto_min ?? "-"}–${sw.auto_max ?? "-"})`
            : mode === "timer"
            ? `Timer (${String(sw.timer_start || "").slice(0, 5)}–${String(sw.timer_end || "").slice(0, 5)})`
            : "Manual";

        const role = roleLabels[sw.switch_role] || "";
        const vpdGuard = Number(sw.vpd_guard_enabled) === 1;
        const interlockNote =
          latestState?.safety?.interlock_enabled && (sw.switch_role === "pump" || sw.switch_role === "valve")
            ? `Interlock ${latestState.safety.valve_delay_sec || 25}s`
            : "";

        return `
          <div class="relay-card ${isOn ? "is-on" : ""}">
            <div class="relay-head">
              <div>
                <h3>CH${esc(sw.channel_no)} · ${esc(sw.switch_name)}</h3>
                <small>${esc(sw.load_type || "")} ${sw.gpio_pin ? `· ${esc(sw.gpio_pin)}` : ""}</small>
              </div>
              <button
                type="button"
                class="relay-state-btn ${isOn ? "is-on" : ""}"
                data-relay-id="${esc(sw.id)}"
                data-relay-ch="${esc(sw.channel_no)}"
                data-next="${isOn ? "0" : "1"}"
                ${isAdmin ? "" : "disabled"}
              >${isOn ? "● ON" : "○ OFF"}</button>
            </div>
            <div class="sensor-meta">
              ${role ? `<span class="chip">${esc(role)}</span>` : ""}
              ${vpdGuard ? '<span class="chip chip-sky">VPD Guard</span>' : ""}
              ${interlockNote ? `<span class="chip chip-ok">${esc(interlockNote)}</span>` : ""}
            </div>
            <div class="relay-rule-line">${esc(ruleInfo)}</div>
          </div>
        `;
      })
      .join("");
  }

  function renderLogs(logs) {
    if (!logsBody) return;
    if (!Array.isArray(logs) || !logs.length) {
      logsBody.innerHTML = '<tr><td colspan="5">ยังไม่มีประวัติการทำงาน</td></tr>';
      return;
    }
    logsBody.innerHTML = logs
      .map((l) => {
        const isOn = Number(l.new_state) === 1;
        return `
          <tr>
            <td>${esc(fmtTime(l.created_at))}</td>
            <td><strong>CH${esc(l.channel_no)}</strong></td>
            <td><span class="chip">${esc(l.action_source)}</span></td>
            <td><span class="chip ${isOn ? "chip-ok" : ""}">${isOn ? "ON" : "OFF"}</span></td>
            <td>${esc(l.note || "-")}</td>
          </tr>
        `;
      })
      .join("");
  }

  function renderAlerts(alerts) {
    if (!alertsBanner) return;
    const active = Array.isArray(alerts) ? alerts.filter((a) => Number(a.is_acknowledged) === 0) : [];
    if (!active.length) {
      alertsBanner.hidden = true;
      alertsBanner.innerHTML = "";
      return;
    }
    alertsBanner.hidden = false;
    alertsBanner.innerHTML = active
      .slice(0, 4)
      .map(
        (a) => `
          <div class="alert-item sev-${esc(a.severity || "warning")}">
            <div>
              <strong>[${esc(String(a.alert_type || "ALERT").toUpperCase())}]</strong>
              <span>${esc(a.message)}</span>
            </div>
            <small>${esc(fmtTime(a.created_at))}</small>
          </div>
        `
      )
      .join("");
  }

  function renderSafetyAndCrop(cropProfile, safety, device) {
    if (cropNameEl) {
      cropNameEl.textContent = cropProfile?.name_th || "ผักสลัดเมืองหนาว (Omkoi Highland)";
    }
    if (cropTargetsEl) {
      const desc = cropProfile?.description || cropProfile?.target_summary || cropProfile?.description_th || "";
      const vpdRange =
        cropProfile?.vpd_min !== undefined && cropProfile?.vpd_max !== undefined
          ? ` · VPD ${cropProfile.vpd_min}–${cropProfile.vpd_max} kPa`
          : "";
      cropTargetsEl.textContent = `${desc}${vpdRange}`;
    }
    if (safetyBadgesEl && safety) {
      const interlock = Number(safety.interlock_enabled) === 1;
      const proto = device?.comm_protocol || "wifi_http";
      const protoLabel = proto === "lorawan" ? "LoRaWAN" : proto === "rs485_gateway" ? "RS485 Gateway" : "Wi-Fi HTTP";
      const protoClass = proto === "lorawan" ? "is-lorawan" : proto === "rs485_gateway" ? "is-rs485" : "is-wifi";
      const devEuiBadge =
        proto === "lorawan" && device?.lorawan_dev_eui
          ? `<span class="chip">DevEUI: ${esc(device.lorawan_dev_eui)}</span>`
          : "";

      safetyBadgesEl.innerHTML = `
        <span class="proto-badge ${protoClass}">${esc(protoLabel)}</span>
        ${devEuiBadge}
        <span class="chip ${interlock ? "chip-ok" : "chip-warn"}">Interlock ${interlock ? `${esc(safety.valve_delay_sec)}s ON` : "OFF"}</span>
        <span class="chip chip-sky">Max Run-Time ${esc(safety.max_runtime_min)} นาที</span>
        <span class="chip">Watchdog ${esc(safety.offline_timeout_min)} นาที</span>
      `;
    }
  }

  function renderCoffeeRustRisk(rustRisk, sensors) {
    if (!rustCardEl) return;
    if (!rustRisk || !rustRisk.level) {
      rustCardEl.hidden = true;
      return;
    }
    rustCardEl.hidden = false;
    const lvl = rustRisk.level === "high" ? "high" : rustRisk.level === "moderate" ? "moderate" : "low";
    rustCardEl.className = `rust-card rust-${lvl}`;

    const leafSensor = Array.isArray(sensors) ? sensors.find((s) => s.sensor_key === "leaf_wetness_pct" || s.sensor_type === "leaf_wetness") : null;
    const wetVal = rustRisk.leaf_wetness_pct ?? leafSensor?.latest_value;

    if (rustBadgeEl) {
      rustBadgeEl.className = `chip ${lvl === "high" ? "chip-danger" : lvl === "moderate" ? "chip-warn" : "chip-ok"}`;
      rustBadgeEl.textContent = `Hemileia vastatrix · ${lvl.toUpperCase()}`;
    }
    if (rustLabelEl) {
      rustLabelEl.textContent = rustRisk.label_th || (lvl === "high" ? "เสี่ยงสูง ราสนิมกาแฟ" : lvl === "moderate" ? "เฝ้าระวังความชื้นบนใบ" : "ปกติ ความเสี่ยงต่ำ");
    }
    if (rustAdviceEl) {
      rustAdviceEl.textContent =
        rustRisk.advice_th ||
        (lvl === "high"
          ? "ใบเปียกสูงร่วมกับอุณหภูมิ 18–26°C เหมาะต่อการงอกสปอร์ราสนิมกาแฟ ควรตรวจแปลง ตัดแต่งกิ่งเพิ่มการถ่ายเทอากาศ และงดให้น้ำแบบพ่นฝอย"
          : lvl === "moderate"
          ? "ความชื้นบนใบเริ่มสูง ควรติดตามแนวโน้มความเปียกใบช่วงเช้ามืดและหลังฝนตก"
          : "สภาพอากาศใต้ร่มเงาและผิวใบแห้งเหมาะสม ความเสี่ยงต่อโรคราสนิมกาแฟอยู่ในระดับต่ำ");
    }
    if (rustWetnessEl) {
      rustWetnessEl.textContent = wetVal !== null && wetVal !== undefined ? `${Number(wetVal).toFixed(1)}%` : "--%";
    }
  }

  function renderSnapshots(snapshots) {
    if (!snapshotsGrid) return;
    if (!Array.isArray(snapshots) || !snapshots.length) {
      snapshotsGrid.innerHTML = '<p class="panel-sub">ยังไม่มีภาพถ่ายแปลงปลูก — สามารถอัปโหลดภาพพร้อมแท็กค่าเซนเซอร์ได้ที่ระบบหลังบ้าน</p>';
      return;
    }
    snapshotsGrid.innerHTML = snapshots
      .map((snap) => {
        const metaLine = [
          snap.temp_c !== null && snap.temp_c !== undefined ? `Temp ${Number(snap.temp_c).toFixed(1)}°C` : null,
          snap.soil_pct !== null && snap.soil_pct !== undefined ? `Soil ${Number(snap.soil_pct).toFixed(1)}%` : null,
          snap.vpd_kpa !== null && snap.vpd_kpa !== undefined ? `VPD ${Number(snap.vpd_kpa).toFixed(2)} kPa` : null,
        ]
          .filter(Boolean)
          .join(" · ");
        return `
          <figure class="snapshot-card">
            <button
              type="button"
              class="snapshot-thumb"
              data-snap-src="${esc(snap.image_path)}"
              data-snap-title="${esc(snap.caption || "ภาพถ่ายแปลงปลูก")}"
              data-snap-meta="${esc(`${snap.captured_at || ""} ${metaLine ? "· " + metaLine : ""}`)}"
            >
              <img src="${esc(snap.image_path)}" alt="${esc(snap.caption || "ภาพถ่ายแปลงปลูก")}" loading="lazy" />
            </button>
            <figcaption class="snapshot-body">
              <strong>${esc(snap.caption || "ภาพถ่ายติดตามแปลงปลูก")}</strong>
              <small>${esc(snap.captured_at || "")}</small>
              <div class="snapshot-tags">
                ${snap.temp_c !== null && snap.temp_c !== undefined ? `<span class="chip">${Number(snap.temp_c).toFixed(1)}°C</span>` : ""}
                ${snap.soil_pct !== null && snap.soil_pct !== undefined ? `<span class="chip chip-ok">ดิน ${Number(snap.soil_pct).toFixed(0)}%</span>` : ""}
                ${snap.vpd_kpa !== null && snap.vpd_kpa !== undefined ? `<span class="chip chip-sky">VPD ${Number(snap.vpd_kpa).toFixed(2)}</span>` : ""}
              </div>
            </figcaption>
          </figure>
        `;
      })
      .join("");
  }

  snapshotsGrid?.addEventListener("click", (e) => {
    const btn = e.target.closest("[data-snap-src]");
    if (!btn || !snapLightbox || !snapLbImg || !snapLbTitle || !snapLbMeta) return;
    snapLbImg.src = btn.dataset.snapSrc || "";
    snapLbImg.alt = btn.dataset.snapTitle || "";
    snapLbTitle.textContent = btn.dataset.snapTitle || "ภาพถ่ายแปลงปลูก";
    snapLbMeta.textContent = btn.dataset.snapMeta || "";
    snapLightbox.showModal();
  });
  snapLbClose?.addEventListener("click", () => snapLightbox?.close());
  snapLightbox?.addEventListener("click", (e) => {
    if (e.target === snapLightbox) snapLightbox.close();
  });

  async function fetchState() {
    try {
      const res = await fetch(`${publicApi}?action=state&device=${encodeURIComponent(selectedDevice)}`, {
        credentials: "same-origin",
      });
      const data = await res.json();
      if (!res.ok || !data.ok) throw new Error(data.error || `HTTP ${res.status}`);
      latestState = data;
      if (data.csrf_token) csrfToken = data.csrf_token;

      showError("");
      renderAlerts(data.alerts);
      renderSafetyAndCrop(data.active_crop_profile, data.safety, data.device);
      renderCoffeeRustRisk(data.coffee_rust_risk, data.sensors);
      renderDevices(data.devices, data.device);
      renderSensors(data.sensors);
      renderVpd(data.vpd);
      drawTrendChart();
      renderRelays(data.switches, Boolean(data.is_admin));
      renderLogs(data.logs);
      renderSnapshots(data.snapshots);
      if (lastSync) {
        lastSync.textContent = new Intl.DateTimeFormat("th-TH", {
          hour: "2-digit",
          minute: "2-digit",
          second: "2-digit",
        }).format(new Date());
      }
    } catch (err) {
      showError(`ไม่สามารถดึงข้อมูลจาก API ได้: ${err.message}`);
    }
  }

  relayGrid?.addEventListener("click", async (event) => {
    const btn = event.target.closest("[data-relay-ch]");
    if (!btn || btn.disabled) return;
    const ch = Number(btn.dataset.relayCh);
    const next = Number(btn.dataset.next);
    btn.disabled = true;
    try {
      const res = await fetch(`${adminApi}?action=switch_toggle`, {
        method: "POST",
        credentials: "same-origin",
        headers: { "Content-Type": "application/json", "X-CSRF-Token": csrfToken },
        body: JSON.stringify({
          device_code: selectedDevice,
          id: Number(btn.dataset.relayId || 0),
          channel_no: ch,
          is_on: next,
          csrf_token: csrfToken,
        }),
      });
      const data = await res.json();
      if (!res.ok || !data.ok) throw new Error(data.error || `HTTP ${res.status}`);
      showToast(`สั่ง ${next ? "เปิด" : "ปิด"} CH${ch} เรียบร้อยแล้ว`);
      await fetchState();
    } catch (err) {
      showToast(`สั่งงานไม่สำเร็จ: ${err.message}`);
      btn.disabled = false;
    }
  });

  deviceSelect?.addEventListener("change", () => {
    selectedDevice = deviceSelect.value;
    selectedChartSensor = "";
    fetchState();
  });

  chartSensorSelect?.addEventListener("change", () => {
    selectedChartSensor = chartSensorSelect.value;
    drawTrendChart();
  });

  refreshBtn?.addEventListener("click", fetchState);

  kioskBtn?.addEventListener("click", async () => {
    try {
      if (document.fullscreenElement === displayApp) {
        await document.exitFullscreen();
      } else {
        await displayApp.requestFullscreen();
      }
    } catch {
      showToast("เบราว์เซอร์ไม่รองรับโหมดเต็มจอ");
    }
  });

  document.addEventListener("fullscreenchange", () => {
    if (kioskBtn) {
      kioskBtn.textContent = document.fullscreenElement === displayApp ? "ออกเต็มจอ" : "เต็มจอ Kiosk";
    }
    window.setTimeout(drawTrendChart, 120);
  });

  if ("ResizeObserver" in window && trendCanvas?.parentElement) {
    new ResizeObserver(() => drawTrendChart()).observe(trendCanvas.parentElement);
  }

  pollTimer = window.setInterval(() => {
    if (!document.hidden && autoRefresh?.checked) fetchState();
  }, 5000);

  document.addEventListener("visibilitychange", () => {
    if (!document.hidden && autoRefresh?.checked) fetchState();
  });

  fetchState();
}
