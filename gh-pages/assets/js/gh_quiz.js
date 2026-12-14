// Static GitHub Pages Quiz Handler (10 Questions + Instant Grading + Google Apps Script Submit)
document.addEventListener("DOMContentLoaded", () => {
  const quizCard = document.querySelector(".quiz-card");
  const form = quizCard?.querySelector("form");
  if (!quizCard || !form) return;

  const answerKey = {
    1: { ans: "A", exp: "เซนเซอร์ (Sensors) ทำหน้าที่แปลงปริมาณทางกายภาพ เช่น ความชื้นดิน อุณหภูมิ หรือแสง ให้เป็นสัญญาณไฟฟ้าส่งไปยังบอร์ดควบคุม ส่วนปั๊มน้ำ/วาล์วคืออุปกรณ์ทำงาน (Actuators)" },
    2: { ans: "B", exp: "โรงเรือนมีความชื้นและละอองน้ำสูง จึงต้องป้องกันความชื้นด้วยกล่องกันน้ำ แยกวงจรไฟฟ้ากำลัง และตรวจสอบการต่อสายก่อนจ่ายไฟทุกครั้ง" },
    3: { ans: "B", exp: "มาตรฐาน GLOBE ช่วยให้ข้อมูลที่เก็บจากโรงเรียนและชุมชนต่าง ๆ มีความถูกต้องและเทียบเคียงกันได้ สำหรับติดตามการเปลี่ยนแปลงสภาพภูมิอากาศในระยะยาว" },
    4: { ans: "B", exp: "อุณหภูมิและความชื้นสัมพัทธ์กำหนดอัตราการคายน้ำของพืช และหากความชื้นอากาศสูงต่อเนื่องจะเพิ่มความเสี่ยงของโรคพืชจากเชื้อรา" },
    5: { ans: "B", exp: "เมื่อความชื้นดิน (32%) ต่ำกว่าเกณฑ์ (40%) ระบบควบคุมแบบมีเงื่อนไขจะสั่งเปิดวาล์ว/ปั๊มน้ำ และควรมีช่วงเผื่อ (Hysteresis) เพื่อป้องกันปั๊มเปิด-ปิดถี่เกินไป" },
    6: { ans: "B", exp: "การรดน้ำตามค่าเซนเซอร์จริงช่วยลดการสูญเสียน้ำในวันที่อากาศชื้นหรือฝนตก และให้ปริมาณน้ำสอดคล้องกับความต้องการของพืช" },
    7: { ans: "B", exp: "ระบบ AIoT เริ่มจากการเก็บข้อมูลจากเซนเซอร์ ส่งผ่านบอร์ดควบคุมไปยังฐานข้อมูล/แดชบอร์ด แล้วนำข้อมูลมาวิเคราะห์ด้วย AI เพื่อสร้างคำแนะนำหรือสั่งงาน" },
    8: { ans: "B", exp: "หลักสำคัญของ AI คือ Garbage In, Garbage Out — ข้อมูลเซนเซอร์ที่แม่นยำและความเข้าใจบริบทพื้นที่ของมนุษย์ยังจำเป็นต่อการตัดสินใจเสมอ" },
    9: { ans: "A", exp: "ถ่าน Panasonic CR1220 3V ทำหน้าที่จ่ายไฟเลี้ยงวงจรนาฬิกาจริง (RTC) ขณะไฟดับ หากถ่านอ่อนหรือหมดจะทำให้เวลาตั้งรดน้ำเพี้ยนหลังไฟดับ" },
    10: { ans: "B", exp: "ระบบปั๊มน้ำและวาล์ว BV2012-32 ใช้ไฟ AC 220V ซึ่งมีอันตรายถึงชีวิต ต้องตัดเบรกเกอร์หลัก ยืนยันว่าไม่มีไฟ และให้ผู้มีคุณสมบัติเท่านั้นดำเนินการ" },
  };

  // Sync mode from URL ?mode=posttest
  const params = new URLSearchParams(window.location.search);
  const mode = params.get("mode") === "posttest" ? "posttest" : "pretest";
  const hiddenMode = form.querySelector('input[name="quiz_type"]');
  if (hiddenMode) hiddenMode.value = mode;
  document.querySelectorAll(".quiz-mode-pill").forEach((pill) => {
    const isPost = pill.getAttribute("href")?.includes("posttest");
    pill.classList.toggle("is-active", mode === "posttest" ? Boolean(isPost) : !isPost);
  });
  const titleEl = document.querySelector("#quiz-form-title");
  if (titleEl) {
    titleEl.textContent = mode === "posttest" ? "แบบทดสอบหลังเรียน (10 ข้อ)" : "แบบทดสอบก่อนเรียน (10 ข้อ)";
  }

  form.addEventListener("submit", async (event) => {
    event.preventDefault();
    const fd = new FormData(form);
    const participantName = String(fd.get("participant_name") || "").trim();
    const studentGroup = Number(fd.get("student_group") || 1);
    const quizType = String(fd.get("quiz_type") || mode);

    if (!participantName) {
      window.alert("กรุณากรอกชื่อ–นามสกุลผู้เข้าร่วม");
      return;
    }

    let score = 0;
    const total = Object.keys(answerKey).length;

    // Remove previous result banners/explanations
    quizCard.querySelectorAll(".quiz-result-banner, .form-notice, .quiz-explanation").forEach((el) => el.remove());

    Object.entries(answerKey).forEach(([qNum, info]) => {
      const chosen = String(fd.get(`q[${qNum}]`) || "");
      const isCorrect = chosen === info.ans;
      if (isCorrect) score += 1;

      const fieldset = form.querySelectorAll("fieldset.quiz-question")[Number(qNum) - 1];
      if (!fieldset) return;
      fieldset.querySelectorAll(".quiz-option").forEach((label) => {
        label.classList.remove("is-answer", "is-wrong-pick");
        const val = label.querySelector('input[type="radio"]')?.value;
        if (val === info.ans) label.classList.add("is-answer");
        else if (val === chosen) label.classList.add("is-wrong-pick");
      });

      const expBox = document.createElement("div");
      expBox.className = `quiz-explanation ${isCorrect ? "is-correct" : "is-wrong"}`;
      expBox.innerHTML = `<strong>${isCorrect ? "ตอบถูกต้อง!" : `คำตอบที่ถูกต้องคือข้อ ${info.ans}`}</strong><p>${info.exp}</p>`;
      fieldset.appendChild(expBox);
    });

    const percent = Math.round((score / total) * 100);
    const msg =
      percent >= 80
        ? "ยอดเยี่ยมมาก! คุณเข้าใจแนวคิดหลักของ GLOBE xAIoT และความปลอดภัยไฟฟ้าอย่างดีเยี่ยม"
        : percent >= 50
        ? "ทำได้ดี! ลองทบทวนคำอธิบายเฉลยในข้อที่ยังไม่ถูกเพื่อต่อยอดในฐานปฏิบัติการ"
        : "เริ่มต้นได้ดี! อ่านคำอธิบายเฉลยด้านล่างและเตรียมลงมือทดลองจริงในทั้ง 4 ฐานได้เลย";

    const banner = document.createElement("div");
    banner.className = "quiz-result-banner";
    banner.setAttribute("role", "status");
    banner.innerHTML = `
      <div>
        <span class="lesson-label">ผลการทดสอบ (${quizType === "posttest" ? "Post-test" : "Pre-test"}) · ${participantName} (กลุ่มที่ ${studentGroup})</span>
        <h3>ได้คะแนน ${score} / ${total} คะแนน (${percent}%)</h3>
        <p>${msg}</p>
      </div>
      <div class="quiz-score-circle" aria-hidden="true">${percent}%</div>
    `;
    form.before(banner);

    const notice = document.createElement("div");
    notice.className = "form-notice success";
    notice.setAttribute("role", "status");
    try {
      const res = await window.omkoiApiPost({
        action: "submit_quiz",
        quiz_type: quizType,
        participant_name: participantName,
        student_group: studentGroup,
        score,
        total_questions: total,
      });
      notice.textContent = res.demo
        ? "ตรวจคะแนนและแสดงเฉลยเรียบร้อยแล้ว (โหมด Static Demo — ตั้งค่า APPS_SCRIPT_URL ใน config.js เพื่อบันทึกลง Google Sheets)"
        : "บันทึกผลคะแนนลง Google Sheets เรียบร้อยแล้ว!";
      if (res.demo) notice.className = "form-notice warning";
    } catch (err) {
      notice.className = "form-notice warning";
      notice.textContent = `ตรวจคะแนนเรียบร้อยแล้ว แต่ไม่สามารถส่งไป Google Sheets ได้: ${err.message}`;
    }
    banner.after(notice);
    banner.scrollIntoView({ behavior: "smooth", block: "center" });
  });
});
