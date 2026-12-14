// Static GitHub Pages Evaluation Admin Handler (PIN Auth + Google Apps Script + Client-side CSV Export)
document.addEventListener("DOMContentLoaded", () => {
  const app = document.querySelector("#eval-admin-app");
  if (!app) return;

  const noticeEl = document.querySelector("#eval-admin-notice");
  const loginSection = document.querySelector("#eval-login-section");
  const workspaceEl = document.querySelector("#eval-workspace");
  const loginForm = document.querySelector("#eval-login-form");
  const logoutBtn = document.querySelector("#eval-logout-btn");
  const whoamiEl = document.querySelector("#eval-admin-whoami");
  const questionForm = document.querySelector("#eval-question-form");
  const qFormReset = document.querySelector("#q-form-reset");
  const questionsTbody = document.querySelector("#eval-questions-tbody");
  const sumTotalEl = document.querySelector("#sum-total-responses");
  const sumAvgEl = document.querySelector("#sum-overall-avg");
  const sumActiveEl = document.querySelector("#sum-active-questions");
  const statsTbody = document.querySelector("#eval-stats-tbody");
  const commentsListEl = document.querySelector("#eval-comments-list");
  const exportCsvBtn = document.querySelector("#gh-export-csv");

  const DEMO_Q_KEY = "omkoi_gh_eval_questions_demo";
  const DEMO_E_KEY = "omkoi_gh_evaluations_demo";
  const defaultQuestions = [
    { id: 1, question_text: "ความพึงพอใจโดยรวมต่อโครงการอบรมเชิงปฏิบัติการ", category: "ความพึงพอใจโดยรวม", sort_order: 1, is_active: 1 },
    { id: 2, question_text: "ความชัดเจนและความน่าสนใจของเนื้อหาและสื่อการสอนทั้ง 4 ฐาน", category: "เนื้อหาและสื่อการสอน", sort_order: 2, is_active: 1 },
    { id: 3, question_text: "ความเหมาะสมของอุปกรณ์และกิจกรรมฝึกปฏิบัติจริง", category: "กิจกรรมฝึกปฏิบัติ", sort_order: 3, is_active: 1 },
    { id: 4, question_text: "การถ่ายทอดความรู้และการดูแลของทีมวิทยากร LEQS", category: "วิทยากร", sort_order: 4, is_active: 1 },
    { id: 5, question_text: "ความมั่นใจในการนำความรู้ GLOBE xAIoT ไปประยุกต์ใช้จริง", category: "การนำไปประยุกต์ใช้", sort_order: 5, is_active: 1 },
  ];

  let adminPin = sessionStorage.getItem("omkoi_gh_admin_pin") || "";
  let questionsCache = [];
  let summaryCache = null;

  function esc(val) {
    return String(val ?? "")
      .replaceAll("&", "&amp;")
      .replaceAll("<", "&lt;")
      .replaceAll(">", "&gt;")
      .replaceAll('"', "&quot;");
  }

  function showNotice(msg, isSuccess = false) {
    if (!noticeEl) return;
    noticeEl.hidden = !msg;
    noticeEl.className = `form-notice ${isSuccess ? "success" : "warning"}`;
    noticeEl.textContent = msg || "";
  }

  function getDemoQuestions() {
    try {
      const saved = JSON.parse(localStorage.getItem(DEMO_Q_KEY) || "null");
      if (Array.isArray(saved) && saved.length) return saved;
    } catch {
      // ignore
    }
    localStorage.setItem(DEMO_Q_KEY, JSON.stringify(defaultQuestions));
    return [...defaultQuestions];
  }

  function computeDemoSummary(questions) {
    const evals = JSON.parse(localStorage.getItem(DEMO_E_KEY) || "[]");
    let allSum = 0;
    let allCount = 0;
    const stats = questions.map((q) => {
      const vals = evals.map((e) => Number(e.ratings?.[q.id])).filter((n) => n >= 1 && n <= 5);
      const avg = vals.length ? vals.reduce((a, b) => a + b, 0) / vals.length : 0;
      const variance = vals.length > 1 ? vals.reduce((acc, v) => acc + (v - avg) ** 2, 0) / (vals.length - 1) : 0;
      allSum += vals.reduce((a, b) => a + b, 0);
      allCount += vals.length;
      return {
        id: q.id,
        question_text: q.question_text,
        category: q.category,
        response_count: vals.length,
        avg_rating: Number(avg.toFixed(2)),
        sd_rating: Number(Math.sqrt(variance).toFixed(2)),
      };
    });
    const recent_comments = evals
      .filter((e) => e.feedback)
      .slice(0, 15)
      .map((e) => ({
        participant_name: e.participant_name,
        participant_role: e.participant_role,
        comment: e.feedback,
        created_at: e.created_at,
      }));
    return {
      total_responses: evals.length,
      overall_avg: allCount ? Number((allSum / allCount).toFixed(2)) : 0,
      questions_stats: stats,
      recent_comments,
    };
  }

  function renderQuestions(questions) {
    questionsCache = Array.isArray(questions) ? questions : [];
    const activeCount = questionsCache.filter((q) => Number(q.is_active) === 1).length;
    if (sumActiveEl) sumActiveEl.textContent = String(activeCount);
    if (!questionsTbody) return;
    questionsTbody.innerHTML = questionsCache
      .map((q) => {
        const active = Number(q.is_active) === 1;
        return `
          <tr>
            <td><strong>#${esc(q.sort_order)}</strong></td>
            <td><strong>${esc(q.question_text)}</strong><br /><small style="opacity:.68;">${esc(q.category)}</small></td>
            <td><span class="eval-status-pill ${active ? "is-active" : "is-inactive"}">${active ? "เปิดใช้งาน" : "ปิดไว้"}</span></td>
            <td>
              <div class="eval-row-btns">
                <button type="button" class="btn-mini" data-edit-q="${esc(q.id)}">แก้ไข</button>
                <button type="button" class="btn-mini" data-toggle-q="${esc(q.id)}">${active ? "ปิด" : "เปิด"}</button>
                <button type="button" class="btn-mini btn-mini-danger" data-del-q="${esc(q.id)}">ลบ</button>
              </div>
            </td>
          </tr>
        `;
      })
      .join("");
  }

  function renderSummary(summary) {
    summaryCache = summary;
    if (sumTotalEl) sumTotalEl.textContent = String(summary.total_responses ?? 0);
    if (sumAvgEl) sumAvgEl.textContent = Number(summary.overall_avg ?? 0).toFixed(2);
    const stats = Array.isArray(summary.questions_stats) ? summary.questions_stats : [];
    if (statsTbody) {
      statsTbody.innerHTML = stats.length
        ? stats
            .map((st) => {
              const avg = Number(st.avg_rating ?? 0);
              const sd = Number(st.sd_rating ?? 0);
              const pct = Math.max(0, Math.min(100, (avg / 5) * 100));
              return `
                <tr>
                  <td><strong>${esc(st.question_text)}</strong><br /><small style="opacity:.68;">${esc(st.category || "")}</small></td>
                  <td>${esc(st.response_count ?? 0)}</td>
                  <td><strong>${avg.toFixed(2)}</strong> ± ${sd.toFixed(2)} ♥</td>
                  <td><div class="heart-bar-wrap"><div class="heart-bar"><div class="heart-bar-fill" style="width:${pct.toFixed(1)}%"></div></div><small>${pct.toFixed(0)}%</small></div></td>
                </tr>
              `;
            })
            .join("")
        : '<tr><td colspan="4">ยังไม่มีข้อมูลคะแนนรายข้อ</td></tr>';
    }
    const comments = Array.isArray(summary.recent_comments) ? summary.recent_comments : [];
    if (commentsListEl) {
      commentsListEl.innerHTML = comments.length
        ? comments
            .map(
              (c) => `
                <article class="eval-comment-item">
                  <header><strong>${esc(c.participant_name || "ผู้เข้าร่วม")} (${esc(c.participant_role || "")})</strong><span>${esc(c.created_at || "")}</span></header>
                  <p>${esc(c.comment || "")}</p>
                </article>
              `
            )
            .join("")
        : '<p style="margin:0;opacity:.65;font-size:13px;">ยังไม่มีข้อเสนอแนะเพิ่มเติม</p>';
    }
  }

  async function loadWorkspace() {
    if (!window.omkoiIsLiveBackend || !window.omkoiIsLiveBackend()) {
      const qs = getDemoQuestions();
      renderQuestions(qs);
      renderSummary(computeDemoSummary(qs));
      if (whoamiEl) whoamiEl.textContent = "ผู้ดูแลระบบ (Static Demo Mode — ตั้งค่า APPS_SCRIPT_URL เพื่อเชื่อม Google Sheets)";
      return;
    }
    const [qRes, sumRes] = await Promise.all([
      window.omkoiApiGet("eval_questions", { include_all: 1, pin: adminPin }),
      window.omkoiApiGet("eval_summary", { pin: adminPin }),
    ]);
    renderQuestions(qRes.questions);
    renderSummary(sumRes);
    if (whoamiEl) whoamiEl.textContent = "ผู้ดูแลระบบ (เชื่อมต่อ Google Sheets Apps Script แล้ว)";
  }

  loginForm?.addEventListener("submit", async (e) => {
    e.preventDefault();
    const fd = new FormData(loginForm);
    const pin = String(fd.get("password") || "").trim();
    if (!pin) return;
    if (!window.omkoiIsLiveBackend || !window.omkoiIsLiveBackend()) {
      if (pin !== "Omkoi2027!") {
        showNotice("รหัสผ่านไม่ถูกต้อง (ค่าเริ่มต้น Demo: Omkoi2027!)");
        return;
      }
      adminPin = pin;
      sessionStorage.setItem("omkoi_gh_admin_pin", pin);
      if (loginSection) loginSection.hidden = true;
      if (workspaceEl) workspaceEl.hidden = false;
      showNotice("เข้าสู่ระบบโหมด Static Demo สำเร็จ", true);
      await loadWorkspace();
      return;
    }
    try {
      adminPin = pin;
      await loadWorkspace();
      sessionStorage.setItem("omkoi_gh_admin_pin", pin);
      if (loginSection) loginSection.hidden = true;
      if (workspaceEl) workspaceEl.hidden = false;
      showNotice("เข้าสู่ระบบจัดการแบบประเมินสำเร็จ", true);
    } catch (err) {
      adminPin = "";
      showNotice(`เข้าสู่ระบบไม่สำเร็จ: ${err.message}`);
    }
  });

  logoutBtn?.addEventListener("click", () => {
    adminPin = "";
    sessionStorage.removeItem("omkoi_gh_admin_pin");
    if (loginSection) loginSection.hidden = false;
    if (workspaceEl) workspaceEl.hidden = true;
    showNotice("ออกจากระบบเรียบร้อยแล้ว", true);
  });

  qFormReset?.addEventListener("click", () => {
    questionForm?.reset();
    if (questionForm) questionForm.elements.id.value = "";
  });

  questionForm?.addEventListener("submit", async (e) => {
    e.preventDefault();
    const fd = new FormData(questionForm);
    const payload = {
      action: "eval_question_save",
      pin: adminPin,
      id: fd.get("id") ? Number(fd.get("id")) : 0,
      question_text: String(fd.get("question_text") || "").trim(),
      category: String(fd.get("category") || "ความพึงพอใจโดยรวม").trim(),
      sort_order: Number(fd.get("sort_order") || 1),
      is_active: fd.get("is_active") === "1" ? 1 : 0,
    };
    try {
      const res = await window.omkoiApiPost(payload);
      if (res.demo) {
        const qs = getDemoQuestions();
        if (payload.id > 0) {
          const idx = qs.findIndex((x) => Number(x.id) === payload.id);
          if (idx >= 0) qs[idx] = { ...qs[idx], ...payload };
        } else {
          const nextId = qs.reduce((m, x) => Math.max(m, Number(x.id)), 0) + 1;
          qs.push({ ...payload, id: nextId });
        }
        qs.sort((a, b) => a.sort_order - b.sort_order || a.id - b.id);
        localStorage.setItem(DEMO_Q_KEY, JSON.stringify(qs));
        renderQuestions(qs);
        renderSummary(computeDemoSummary(qs));
      } else {
        renderQuestions(res.questions);
        await loadWorkspace();
      }
      questionForm.reset();
      questionForm.elements.id.value = "";
      showNotice("บันทึกคำถามเรียบร้อยแล้ว", true);
    } catch (err) {
      showNotice(`บันทึกคำถามไม่สำเร็จ: ${err.message}`);
    }
  });

  questionsTbody?.addEventListener("click", async (e) => {
    const editBtn = e.target.closest("[data-edit-q]");
    if (editBtn) {
      const q = questionsCache.find((x) => Number(x.id) === Number(editBtn.dataset.editQ));
      if (!q || !questionForm) return;
      questionForm.elements.id.value = q.id;
      questionForm.elements.question_text.value = q.question_text;
      questionForm.elements.category.value = q.category || "ความพึงพอใจโดยรวม";
      questionForm.elements.sort_order.value = q.sort_order ?? 1;
      questionForm.elements.is_active.checked = Number(q.is_active) === 1;
      questionForm.scrollIntoView({ behavior: "smooth", block: "center" });
      return;
    }
    const toggleBtn = e.target.closest("[data-toggle-q]");
    if (toggleBtn) {
      const q = questionsCache.find((x) => Number(x.id) === Number(toggleBtn.dataset.toggleQ));
      if (!q) return;
      const nextActive = Number(q.is_active) === 1 ? 0 : 1;
      try {
        const res = await window.omkoiApiPost({
          action: "eval_question_save",
          pin: adminPin,
          id: Number(q.id),
          question_text: q.question_text,
          category: q.category || "ความพึงพอใจโดยรวม",
          sort_order: Number(q.sort_order ?? 1),
          is_active: nextActive,
        });
        if (res.demo) {
          const qs = getDemoQuestions().map((x) => (Number(x.id) === Number(q.id) ? { ...x, is_active: nextActive } : x));
          localStorage.setItem(DEMO_Q_KEY, JSON.stringify(qs));
          renderQuestions(qs);
        } else {
          renderQuestions(res.questions);
        }
        showNotice("อัปเดตสถานะคำถามแล้ว", true);
      } catch (err) {
        showNotice(`อัปเดตไม่สำเร็จ: ${err.message}`);
      }
      return;
    }
    const delBtn = e.target.closest("[data-del-q]");
    if (delBtn && window.confirm("ยืนยันการลบคำถามนี้?")) {
      const id = Number(delBtn.dataset.delQ);
      try {
        const res = await window.omkoiApiPost({ action: "eval_question_delete", pin: adminPin, id });
        if (res.demo) {
          const qs = getDemoQuestions().filter((x) => Number(x.id) !== id);
          localStorage.setItem(DEMO_Q_KEY, JSON.stringify(qs));
          renderQuestions(qs);
          renderSummary(computeDemoSummary(qs));
        } else {
          renderQuestions(res.questions);
          await loadWorkspace();
        }
        showNotice("ลบคำถามเรียบร้อยแล้ว", true);
      } catch (err) {
        showNotice(`ลบไม่สำเร็จ: ${err.message}`);
      }
    }
  });

  // Client-side UTF-8 BOM CSV export
  exportCsvBtn?.addEventListener("click", () => {
    if (!summaryCache) return;
    const rows = [["Question ID", "Category", "Question", "Responses", "Mean (Heart)", "SD"]];
    (summaryCache.questions_stats || []).forEach((s) => {
      rows.push([s.id, s.category, s.question_text, s.response_count, s.avg_rating, s.sd_rating]);
    });
    const csv = "\uFEFF" + rows.map((r) => r.map((c) => `"${String(c ?? "").replaceAll('"', '""')}"`).join(",")).join("\r\n");
    const blob = new Blob([csv], { type: "text/csv;charset=utf-8;" });
    const url = URL.createObjectURL(blob);
    const a = document.createElement("a");
    a.href = url;
    a.download = `omkoi-evaluation-summary-${new Date().toISOString().slice(0, 10)}.csv`;
    a.click();
    URL.revokeObjectURL(url);
  });

  if (adminPin) {
    if (loginSection) loginSection.hidden = true;
    if (workspaceEl) workspaceEl.hidden = false;
    loadWorkspace().catch(() => {
      if (loginSection) loginSection.hidden = false;
      if (workspaceEl) workspaceEl.hidden = true;
    });
  }
});
