// Static GitHub Pages 5-Heart Evaluation Handler (Google Apps Script + Dynamic Questions)
document.addEventListener("DOMContentLoaded", () => {
  const form = document.querySelector("#evaluation-form");
  if (!form) return;

  const heartLabels = {
    1: "1 หัวใจ · น้อยที่สุด",
    2: "2 หัวใจ · น้อย",
    3: "3 หัวใจ · ปานกลาง",
    4: "4 หัวใจ · มาก",
    5: "5 หัวใจ · มากที่สุด",
  };

  function esc(val) {
    return String(val ?? "")
      .replaceAll("&", "&amp;")
      .replaceAll("<", "&lt;")
      .replaceAll(">", "&gt;")
      .replaceAll('"', "&quot;");
  }

  function bindHeartGroups(container) {
    container.querySelectorAll("[data-heart-group]").forEach((group) => {
      const buttons = Array.from(group.querySelectorAll("[data-heart-value]"));
      const labelEl = group.querySelector("[data-heart-label]");
      const getVal = () => {
        const checked = group.querySelector('input[type="radio"]:checked');
        return checked ? Number(checked.value) : 0;
      };
      const paint = (activeVal, preview = false) => {
        buttons.forEach((btn) => {
          const v = Number(btn.dataset.heartValue);
          btn.classList.toggle("is-filled", v <= activeVal && !preview);
          btn.classList.toggle("is-preview", v <= activeVal && preview);
        });
        if (labelEl) {
          labelEl.textContent = activeVal > 0 ? heartLabels[activeVal] || `${activeVal} หัวใจ` : "แตะที่หัวใจเพื่อให้คะแนน";
          labelEl.classList.toggle("has-score", activeVal > 0);
        }
      };
      buttons.forEach((btn) => {
        const v = Number(btn.dataset.heartValue);
        const input = btn.querySelector('input[type="radio"]');
        btn.addEventListener("mouseenter", () => paint(v, true));
        btn.addEventListener("mouseleave", () => paint(getVal(), false));
        input?.addEventListener("change", () => {
          paint(getVal(), false);
          btn.classList.remove("is-pop");
          void btn.offsetWidth;
          btn.classList.add("is-pop");
        });
      });
      paint(getVal(), false);
    });
  }

  async function loadDynamicQuestions() {
    if (!window.omkoiIsLiveBackend || !window.omkoiIsLiveBackend()) return;
    try {
      const res = await window.omkoiApiGet("eval_questions");
      if (!Array.isArray(res.questions) || !res.questions.length) return;

      const feedbackLabel = form.querySelector(".feedback-field");
      form.querySelectorAll("fieldset.heart-field").forEach((fs) => fs.remove());

      res.questions.forEach((q, idx) => {
        const qId = Number(q.id);
        const fs = document.createElement("fieldset");
        fs.className = "rating-field heart-field";
        fs.setAttribute("data-heart-group", "");
        let heartsHtml = "";
        for (let s = 1; s <= 5; s += 1) {
          heartsHtml += `
            <label class="heart-btn" for="q-${qId}-heart-${s}" data-heart-value="${s}" title="${esc(heartLabels[s])}">
              <input id="q-${qId}-heart-${s}" class="sr-only" type="radio" name="ratings[${qId}]" value="${s}" required aria-label="${esc(heartLabels[s])}" />
              <svg class="heart-svg" viewBox="0 0 24 24" aria-hidden="true">
                <path d="M12 21.35l-1.45-1.32C5.4 15.36 2 12.28 2 8.5 2 5.42 4.42 3 7.5 3c1.74 0 3.41.81 4.5 2.09C13.09 3.81 14.76 3 16.5 3 19.58 3 22 5.42 22 8.5c0 3.78-3.4 6.86-8.55 11.54L12 21.35z" />
              </svg>
            </label>
          `;
        }
        fs.innerHTML = `
          <span class="eval-cat-tag">${esc(q.category || "ความพึงพอใจ")}</span>
          <legend>${idx + 1}. ${esc(q.question_text)} <span aria-hidden="true">*</span></legend>
          <div class="heart-rating-row">
            <div class="heart-options" role="radiogroup">${heartsHtml}</div>
            <span class="heart-live-label" data-heart-label aria-live="polite">แตะที่หัวใจเพื่อให้คะแนน</span>
          </div>
        `;
        feedbackLabel?.before(fs);
      });
      bindHeartGroups(form);
    } catch {
      // Keep default 5 questions rendered in HTML
    }
  }

  form.addEventListener("submit", async (event) => {
    event.preventDefault();
    const fd = new FormData(form);
    const ratings = {};
    form.querySelectorAll('fieldset.heart-field input[type="radio"]:checked').forEach((radio) => {
      const m = radio.name.match(/ratings\[(\d+)\]/);
      if (m) ratings[m[1]] = Number(radio.value);
    });

    const totalFields = form.querySelectorAll("fieldset.heart-field").length;
    if (Object.keys(ratings).length < totalFields) {
      window.alert("กรุณาให้คะแนนหัวใจให้ครบทุกข้อ");
      return;
    }

    const commentText = String(fd.get("feedback") || "").trim();
    const payload = {
      action: "submit_evaluation",
      participant_name: String(fd.get("participant_name") || "").trim() || "ผู้เข้าร่วมไม่ระบุชื่อ",
      participant_role: String(fd.get("participant_role") || "นักเรียน"),
      ratings,
      comment: commentText,
      feedback: commentText,
    };

    form.parentElement?.querySelectorAll(".form-notice").forEach((el) => el.remove());
    const notice = document.createElement("div");
    notice.className = "form-notice success";
    notice.setAttribute("role", "status");

    try {
      const res = await window.omkoiApiPost(payload);
      if (res.demo) {
        const key = "omkoi_gh_evaluations_demo";
        const arr = JSON.parse(localStorage.getItem(key) || "[]");
        arr.unshift({ ...payload, created_at: new Date().toLocaleString("th-TH") });
        localStorage.setItem(key, JSON.stringify(arr.slice(0, 100)));
        notice.textContent = "ขอบคุณสำหรับทุกดวงใจ! บันทึกผลในโหมด Static Demo เรียบร้อยแล้ว ♥ (ตั้งค่า APPS_SCRIPT_URL ใน config.js เพื่อบันทึกลง Google Sheets)";
      } else {
        notice.textContent = "ขอบคุณสำหรับทุกดวงใจและข้อเสนอแนะ! ระบบบันทึกแบบประเมินลง Google Sheets เรียบร้อยแล้ว ♥";
      }
      form.reset();
      bindHeartGroups(form);
    } catch (err) {
      notice.className = "form-notice warning";
      notice.textContent = `บันทึกแบบประเมินไม่สำเร็จ: ${err.message}`;
    }
    form.before(notice);
    notice.scrollIntoView({ behavior: "smooth", block: "center" });
  });

  loadDynamicQuestions();
});
