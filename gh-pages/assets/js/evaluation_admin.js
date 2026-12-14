const evalAdminApp = document.querySelector("#eval-admin-app");

if (evalAdminApp) {
  const apiUrl = evalAdminApp.dataset.api || "../api/evaluation_admin.php";
  let csrfToken = evalAdminApp.dataset.csrf || "";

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

  let questionsCache = [];

  function esc(val) {
    return String(val ?? "")
      .replaceAll("&", "&amp;")
      .replaceAll("<", "&lt;")
      .replaceAll(">", "&gt;")
      .replaceAll('"', "&quot;")
      .replaceAll("'", "&#39;");
  }

  function showNotice(msg, isSuccess = false) {
    if (!noticeEl) return;
    if (!msg) {
      noticeEl.hidden = true;
      noticeEl.textContent = "";
      return;
    }
    noticeEl.hidden = false;
    noticeEl.className = `form-notice ${isSuccess ? "success" : "warning"}`;
    noticeEl.textContent = msg;
  }

  async function apiCall(action, method = "GET", payload = null) {
    const opts = {
      method,
      credentials: "same-origin",
      headers: { "X-CSRF-Token": csrfToken },
    };
    if (payload !== null) {
      opts.headers["Content-Type"] = "application/json";
      opts.body = JSON.stringify({ ...payload, csrf_token: csrfToken });
    }
    const res = await fetch(`${apiUrl}?action=${encodeURIComponent(action)}`, opts);
    const data = await res.json().catch(() => ({ ok: false, error: "ไม่สามารถอ่านข้อมูล JSON จากเซิร์ฟเวอร์ได้" }));
    if (data.csrf_token) csrfToken = data.csrf_token;
    if (!res.ok || !data.ok) {
      throw new Error(data.error || `HTTP ${res.status}`);
    }
    return data;
  }

  function setLoggedIn(authenticated, admin = null) {
    if (loginSection) loginSection.hidden = authenticated;
    if (workspaceEl) workspaceEl.hidden = !authenticated;
    if (whoamiEl && admin) {
      whoamiEl.textContent = `เข้าสู่ระบบในชื่อ: ${admin.display_name || admin.username || "admin"}`;
    }
  }

  function renderQuestions(questions) {
    questionsCache = Array.isArray(questions) ? questions : [];
    const activeCount = questionsCache.filter((q) => Number(q.is_active) === 1).length;
    if (sumActiveEl) sumActiveEl.textContent = String(activeCount);

    if (!questionsTbody) return;
    if (!questionsCache.length) {
      questionsTbody.innerHTML = '<tr><td colspan="4">ยังไม่มีคำถามในระบบ</td></tr>';
      return;
    }

    questionsTbody.innerHTML = questionsCache
      .map((q) => {
        const active = Number(q.is_active) === 1;
        return `
          <tr>
            <td><strong>#${esc(q.sort_order)}</strong></td>
            <td>
              <strong>${esc(q.question_text)}</strong><br />
              <small style="opacity:.68;">${esc(q.category)}</small>
            </td>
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
    if (sumTotalEl) sumTotalEl.textContent = String(summary.total_responses ?? 0);
    if (sumAvgEl) sumAvgEl.textContent = Number(summary.overall_avg ?? 0).toFixed(2);

    const stats = Array.isArray(summary.questions_stats) ? summary.questions_stats : [];
    if (statsTbody) {
      if (!stats.length) {
        statsTbody.innerHTML = '<tr><td colspan="4">ยังไม่มีข้อมูลคะแนนรายข้อ</td></tr>';
      } else {
        statsTbody.innerHTML = stats
          .map((st) => {
            const avg = Number(st.avg_rating ?? 0);
            const sd = Number(st.sd_rating ?? 0);
            const pct = Math.max(0, Math.min(100, (avg / 5) * 100));
            return `
              <tr>
                <td><strong>${esc(st.question_text)}</strong><br /><small style="opacity:.68;">${esc(st.category || "")}</small></td>
                <td>${esc(st.response_count ?? 0)}</td>
                <td><strong>${avg.toFixed(2)}</strong> ± ${sd.toFixed(2)} ♥</td>
                <td>
                  <div class="heart-bar-wrap">
                    <div class="heart-bar"><div class="heart-bar-fill" style="width:${pct.toFixed(1)}%"></div></div>
                    <small>${pct.toFixed(0)}%</small>
                  </div>
                </td>
              </tr>
            `;
          })
          .join("");
      }
    }

    const comments = Array.isArray(summary.recent_comments) ? summary.recent_comments : [];
    if (commentsListEl) {
      if (!comments.length) {
        commentsListEl.innerHTML = '<p style="margin:0;opacity:.65;font-size:13px;">ยังไม่มีข้อเสนอแนะเพิ่มเติม</p>';
      } else {
        commentsListEl.innerHTML = comments
          .map(
            (c) => `
              <article class="eval-comment-item">
                <header>
                  <strong>${esc(c.participant_name || "ผู้เข้าร่วมไม่ระบุชื่อ")} (${esc(c.participant_role || "ผู้เข้าร่วม")})</strong>
                  <span>${esc(c.created_at || "")}</span>
                </header>
                <p>${esc(c.comment || "")}</p>
              </article>
            `
          )
          .join("");
      }
    }
  }

  async function loadWorkspace() {
    const [qRes, sumRes] = await Promise.all([apiCall("question_list"), apiCall("summary")]);
    renderQuestions(qRes.questions);
    renderSummary(sumRes);
  }

  async function checkAuth() {
    try {
      const me = await apiCall("me");
      if (me.authenticated) {
        setLoggedIn(true, me.admin || null);
        await loadWorkspace();
      } else {
        setLoggedIn(false);
      }
    } catch (err) {
      setLoggedIn(false);
      showNotice(`ไม่สามารถตรวจสอบสถานะผู้ดูแลระบบ: ${err.message}`);
    }
  }

  loginForm?.addEventListener("submit", async (e) => {
    e.preventDefault();
    const fd = new FormData(loginForm);
    try {
      showNotice("");
      const res = await apiCall("login", "POST", {
        username: String(fd.get("username") || "").trim(),
        password: String(fd.get("password") || ""),
      });
      loginForm.reset();
      setLoggedIn(true, res.admin || null);
      showNotice("เข้าสู่ระบบจัดการแบบประเมินสำเร็จ", true);
      await loadWorkspace();
    } catch (err) {
      showNotice(`เข้าสู่ระบบไม่สำเร็จ: ${err.message}`);
    }
  });

  logoutBtn?.addEventListener("click", async () => {
    try {
      await apiCall("logout", "POST", {});
    } catch {
      // ignore
    }
    setLoggedIn(false);
    showNotice("ออกจากระบบเรียบร้อยแล้ว", true);
  });

  qFormReset?.addEventListener("click", () => {
    questionForm?.reset();
    if (questionForm) questionForm.elements.id.value = "";
  });

  questionForm?.addEventListener("submit", async (e) => {
    e.preventDefault();
    const fd = new FormData(questionForm);
    try {
      const res = await apiCall("question_save", "POST", {
        id: fd.get("id") ? Number(fd.get("id")) : 0,
        question_text: String(fd.get("question_text") || "").trim(),
        category: String(fd.get("category") || "ความพึงพอใจโดยรวม").trim(),
        sort_order: Number(fd.get("sort_order") || 1),
        is_active: fd.get("is_active") === "1" ? 1 : 0,
      });
      questionForm.reset();
      questionForm.elements.id.value = "";
      renderQuestions(res.questions);
      showNotice("บันทึกคำถามแบบประเมินเรียบร้อยแล้ว", true);
      const sumRes = await apiCall("summary");
      renderSummary(sumRes);
    } catch (err) {
      showNotice(`บันทึกคำถามไม่สำเร็จ: ${err.message}`);
    }
  });

  questionsTbody?.addEventListener("click", async (e) => {
    const editBtn = e.target.closest("[data-edit-q]");
    if (editBtn) {
      const q = questionsCache.find((item) => Number(item.id) === Number(editBtn.dataset.editQ));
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
      const q = questionsCache.find((item) => Number(item.id) === Number(toggleBtn.dataset.toggleQ));
      if (!q) return;
      try {
        const res = await apiCall("question_save", "POST", {
          id: Number(q.id),
          question_text: q.question_text,
          category: q.category || "ความพึงพอใจโดยรวม",
          sort_order: Number(q.sort_order ?? 1),
          is_active: Number(q.is_active) === 1 ? 0 : 1,
        });
        renderQuestions(res.questions);
        showNotice("อัปเดตสถานะคำถามแล้ว", true);
      } catch (err) {
        showNotice(`อัปเดตสถานะไม่สำเร็จ: ${err.message}`);
      }
      return;
    }

    const delBtn = e.target.closest("[data-del-q]");
    if (delBtn && window.confirm("ยืนยันการลบคำถามนี้? (คำตอบที่ผูกกับคำถามนี้จะถูกลบด้วย)")) {
      try {
        const res = await apiCall("question_delete", "POST", { id: Number(delBtn.dataset.delQ) });
        renderQuestions(res.questions);
        showNotice("ลบคำถามเรียบร้อยแล้ว", true);
        const sumRes = await apiCall("summary");
        renderSummary(sumRes);
      } catch (err) {
        showNotice(`ลบคำถามไม่สำเร็จ: ${err.message}`);
      }
    }
  });

  checkAuth();
}
