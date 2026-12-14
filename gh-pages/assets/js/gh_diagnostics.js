// Static GitHub Pages Diagnostics Handler (Google Apps Script + Local Demo Fallback)
document.addEventListener("DOMContentLoaded", () => {
  const form = document.querySelector(".diag-form");
  const statusPills = document.querySelectorAll(".status-summary .status-pill strong");
  const logCard = document.querySelectorAll(".diag-log-grid .diag-card")[1];
  if (!form || !logCard) return;

  const STORAGE_KEY = "omkoi_gh_diagnostics_demo";
  const subsystemLabels = {
    pump_box: "ตู้ควบคุมปั๊มน้ำหลัก",
    sub_box: "ตู้ควบคุมย่อย (Smart Switch / Relay)",
    esp32_board: "บอร์ด HandySense ESP32",
    ball_valves: "ชุดวาล์วไฟฟ้า BV2012-32",
    handysense_cloud: "HandySense Web App / NETPIE",
  };
  const statusLabels = {
    ok: "ปกติ (OK)",
    warning: "เฝ้าระวัง (Warning)",
    fault: "ชำรุด (Fault)",
    untested: "ยังไม่ทดสอบ",
  };

  function esc(val) {
    return String(val ?? "")
      .replaceAll("&", "&amp;")
      .replaceAll("<", "&lt;")
      .replaceAll(">", "&gt;")
      .replaceAll('"', "&quot;");
  }

  function renderLogsAndCounts(logs, counts) {
    const keys = ["ok", "warning", "fault", "untested"];
    keys.forEach((k, idx) => {
      if (statusPills[idx]) statusPills[idx].textContent = String(counts?.[k] ?? 0);
    });

    const heading = logCard.querySelector("h3");
    const list = Array.isArray(logs) ? logs : [];
    if (!list.length) {
      logCard.innerHTML = `${heading ? heading.outerHTML : "<h3>ประวัติการตรวจทดสอบล่าสุด</h3>"}<p class="empty-log">ยังไม่มีบันทึกการตรวจทดสอบในระบบ เริ่มบันทึกผลครั้งแรกได้จากแบบฟอร์มด้านซ้าย</p>`;
      return;
    }
    const rows = list
      .map((l) => {
        const st = l.test_status || "untested";
        return `
          <tr>
            <td class="nowrap">${esc(l.created_at || "")}</td>
            <td><strong>${esc(l.inspector_name)}</strong></td>
            <td>${esc(subsystemLabels[l.subsystem] || l.subsystem)}</td>
            <td><span class="badge badge-${esc(st)}">${esc(statusLabels[st] || st)}</span></td>
            <td>
              <div>${esc(l.symptoms)}</div>
              ${l.action_notes ? `<small class="log-note">แก้ไข: ${esc(l.action_notes)}</small>` : ""}
            </td>
          </tr>
        `;
      })
      .join("");

    logCard.innerHTML = `
      ${heading ? heading.outerHTML : "<h3>ประวัติการตรวจทดสอบล่าสุด</h3>"}
      <div class="table-wrap">
        <table class="diag-table diag-log-table">
          <thead><tr><th>เวลา</th><th>ผู้ตรวจ</th><th>ระบบย่อย</th><th>สถานะ</th><th>ผลการตรวจ / แนวทางแก้ไข</th></tr></thead>
          <tbody>${rows}</tbody>
        </table>
      </div>
    `;
  }

  function loadDemoLogs() {
    try {
      const logs = JSON.parse(localStorage.getItem(STORAGE_KEY) || "[]");
      const counts = { ok: 0, warning: 0, fault: 0, untested: 0 };
      logs.forEach((l) => {
        if (counts[l.test_status] !== undefined) counts[l.test_status] += 1;
      });
      return { logs, counts };
    } catch {
      return { logs: [], counts: { ok: 0, warning: 0, fault: 0, untested: 0 } };
    }
  }

  async function refreshLogs() {
    try {
      const res = await window.omkoiApiGet("diagnostics_list");
      if (res.demo) {
        const d = loadDemoLogs();
        renderLogsAndCounts(d.logs, d.counts);
      } else {
        renderLogsAndCounts(res.logs, res.counts);
      }
    } catch {
      const d = loadDemoLogs();
      renderLogsAndCounts(d.logs, d.counts);
    }
  }

  form.addEventListener("submit", async (event) => {
    event.preventDefault();
    const fd = new FormData(form);
    const entry = {
      action: "submit_diagnostic",
      inspector_name: String(fd.get("inspector_name") || "").trim(),
      subsystem: String(fd.get("subsystem") || "esp32_board"),
      test_status: String(fd.get("test_status") || "ok"),
      symptoms: String(fd.get("symptoms") || "").trim(),
      action_notes: String(fd.get("action_notes") || "").trim(),
      safety_verified: fd.get("safety_verified") === "1" ? 1 : 0,
    };
    if (!entry.inspector_name || !entry.symptoms || !entry.safety_verified) return;

    form.parentElement?.querySelectorAll(".form-notice").forEach((n) => n.remove());
    const notice = document.createElement("div");
    notice.className = "form-notice success";
    notice.setAttribute("role", "status");

    try {
      const res = await window.omkoiApiPost(entry);
      if (res.demo) {
        const d = loadDemoLogs();
        d.logs.unshift({ ...entry, created_at: new Date().toLocaleString("th-TH") });
        localStorage.setItem(STORAGE_KEY, JSON.stringify(d.logs.slice(0, 20)));
        const updated = loadDemoLogs();
        renderLogsAndCounts(updated.logs, updated.counts);
        notice.className = "form-notice warning";
        notice.textContent = "บันทึกผลในโหมด Static Demo (Browser Storage) แล้ว — ตั้งค่า APPS_SCRIPT_URL ใน config.js เพื่อบันทึกลง Google Sheets";
      } else {
        renderLogsAndCounts(res.logs, res.counts);
        notice.textContent = "บันทึกผลการตรวจทดสอบลง Google Sheets เรียบร้อยแล้ว";
      }
      form.reset();
    } catch (err) {
      notice.className = "form-notice warning";
      notice.textContent = `บันทึกไม่สำเร็จ: ${err.message}`;
    }
    form.before(notice);
  });

  refreshLogs();
});
