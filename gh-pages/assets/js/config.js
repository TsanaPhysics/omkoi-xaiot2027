// Omkoi GLOBE xAIoT 2027 — Static GitHub Pages & Hybrid Cloud Configuration
// Set APPS_SCRIPT_URL to your deployed Google Apps Script Web App URL (https://script.google.com/macros/s/.../exec)
// Leave APPS_SCRIPT_URL empty ("") to run in offline/local demo mode using browser storage.
window.OMKOI_CONFIG = {
  APPS_SCRIPT_URL: "https://script.google.com/macros/s/AKfycbxEcc9uNmxBP2Gst0zhvE3RSZJ64NtnFalqKGKHVPZjcHKTo-xf4BgSDqMyENmf0MZcNw/exec",
  SMARTFARM_URL: "https://org02.rbru.ac.th/public/omkoi-xaiot2027/smartfarm/index.php",
  SMARTFARM_ADMIN_URL: "https://org02.rbru.ac.th/public/omkoi-xaiot2027/smartfarm/admin.php",
};

window.omkoiIsLiveBackend = function () {
  return Boolean(window.OMKOI_CONFIG && String(window.OMKOI_CONFIG.APPS_SCRIPT_URL || "").trim().startsWith("http"));
};

window.omkoiApiGet = async function (action, params = {}) {
  const baseUrl = String(window.OMKOI_CONFIG?.APPS_SCRIPT_URL || "").trim();
  if (!baseUrl) {
    return { ok: true, demo: true };
  }
  const url = new URL(baseUrl);
  url.searchParams.set("action", action);
  Object.entries(params).forEach(([key, val]) => {
    if (val !== undefined && val !== null && val !== "") {
      url.searchParams.set(key, String(val));
    }
  });
  const res = await fetch(url.toString(), { method: "GET", mode: "cors" });
  const data = await res.json().catch(() => ({ ok: false, error: "ไม่สามารถอ่านข้อมูล JSON จาก Apps Script ได้" }));
  if (!res.ok || !data.ok) {
    throw new Error(data.error || `HTTP ${res.status}`);
  }
  return data;
};

window.omkoiApiPost = async function (payload) {
  const baseUrl = String(window.OMKOI_CONFIG?.APPS_SCRIPT_URL || "").trim();
  if (!baseUrl) {
    return { ok: true, demo: true };
  }
  // Use text/plain;charset=utf-8 to avoid CORS preflight with Google Apps Script Web Apps
  const res = await fetch(baseUrl, {
    method: "POST",
    mode: "cors",
    headers: { "Content-Type": "text/plain;charset=utf-8" },
    body: JSON.stringify(payload),
  });
  const data = await res.json().catch(() => ({ ok: false, error: "ไม่สามารถอ่านข้อมูล JSON จาก Apps Script ได้" }));
  if (!res.ok || !data.ok) {
    throw new Error(data.error || `HTTP ${res.status}`);
  }
  return data;
};

document.addEventListener("DOMContentLoaded", () => {
  const cfg = window.OMKOI_CONFIG || {};
  document.querySelectorAll('[data-smartfarm-link="display"]').forEach((a) => {
    if (cfg.SMARTFARM_URL) a.setAttribute("href", cfg.SMARTFARM_URL);
  });
  document.querySelectorAll('[data-smartfarm-link="admin"]').forEach((a) => {
    if (cfg.SMARTFARM_ADMIN_URL) a.setAttribute("href", cfg.SMARTFARM_ADMIN_URL);
  });
});
