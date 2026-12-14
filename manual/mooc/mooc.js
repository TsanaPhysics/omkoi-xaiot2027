// Interactive RBRU MOOC Mini-Lab: Tetens VPD + Coffee Leaf Rust Risk + 25s Interlock Simulator
document.addEventListener("DOMContentLoaded", () => {
  const tempInput = document.querySelector("#ml-temp");
  const rhInput = document.querySelector("#ml-rh");
  const lwInput = document.querySelector("#ml-lw");

  const tempOut = document.querySelector("#ml-temp-out");
  const rhOut = document.querySelector("#ml-rh-out");
  const lwOut = document.querySelector("#ml-lw-out");

  const vpdValEl = document.querySelector("#ml-vpd-val");
  const svpValEl = document.querySelector("#ml-svp-val");
  const vpdStatusEl = document.querySelector("#ml-vpd-status");
  const rustValEl = document.querySelector("#ml-rust-val");
  const rustAdviceEl = document.querySelector("#ml-rust-advice");

  const startBtn = document.querySelector("#ml-start-interlock");
  const stopBtn = document.querySelector("#ml-stop-interlock");
  const interlockStateEl = document.querySelector("#ml-interlock-state");
  const interlockFillEl = document.querySelector("#ml-interlock-fill");

  let interlockTimer = null;

  function computeAndRender() {
    const T = Number(tempInput?.value ?? 22);
    const RH = Number(rhInput?.value ?? 72);
    const LW = Number(lwInput?.value ?? 45);

    if (tempOut) tempOut.textContent = `${T.toFixed(1)} °C`;
    if (rhOut) rhOut.textContent = `${RH} %`;
    if (lwOut) lwOut.textContent = `${LW} %`;

    const svp = 0.61078 * Math.exp((17.27 * T) / (T + 237.3));
    const vpd = Math.max(0, svp * (1 - RH / 100));

    if (vpdValEl) vpdValEl.textContent = `${vpd.toFixed(2)} kPa`;
    if (svpValEl) svpValEl.textContent = `SVP = ${svp.toFixed(2)} kPa`;

    if (vpdStatusEl) {
      if (vpd < 0.4) {
        vpdStatusEl.className = "ml-badge ml-sky";
        vpdStatusEl.textContent = "ชื้นจัด เสี่ยงเชื้อรา (<0.4 kPa) · VPD Guard ปิดพ่นหมอก/เปิดพัดลม";
      } else if (vpd <= 1.2) {
        vpdStatusEl.className = "ml-badge ml-ok";
        vpdStatusEl.textContent = "เหมาะสมต่อการเจริญเติบโต (0.4–1.2 kPa)";
      } else if (vpd <= 1.6) {
        vpdStatusEl.className = "ml-badge ml-warn";
        vpdStatusEl.textContent = "เหมาะช่วงติดผล (1.2–1.6 kPa)";
      } else {
        vpdStatusEl.className = "ml-badge ml-danger";
        vpdStatusEl.textContent = "วิกฤต อากาศแห้งจัด (>1.6 kPa) · แจ้งเตือนฉุกเฉิน";
      }
    }

    if (rustValEl && rustAdviceEl) {
      if (LW >= 70 && T >= 18 && T <= 26) {
        rustValEl.textContent = "ความเสี่ยงสูง ราสนิมกาแฟ";
        rustValEl.style.color = "#f87171";
        rustAdviceEl.textContent = "ใบเปียกสูงร่วมกับอุณหภูมิ 18–26 °C เหมาะต่อสปอร์ Hemileia vastatrix ควรเพิ่มการถ่ายเทอากาศและงดพ่นฝอย";
      } else if (LW >= 50) {
        rustValEl.textContent = "เฝ้าระวังความชื้นบนใบ";
        rustValEl.style.color = "#fbbf24";
        rustAdviceEl.textContent = "ความเปียกใบเริ่มสูง ควรติดตามแนวโน้มช่วงเช้ามืดและหลังฝนตก";
      } else {
        rustValEl.textContent = "ความเสี่ยงต่ำ (ปกติ)";
        rustValEl.style.color = "#34d399";
        rustAdviceEl.textContent = "ผิวใบแห้งเหมาะสม ความเสี่ยงต่อการงอกสปอร์อยู่ในระดับต่ำ";
      }
    }
  }

  const presets = {
    morning: { T: 19, RH: 76, LW: 38 },
    rust: { T: 22, RH: 88, LW: 78 },
    hot: { T: 35, RH: 42, LW: 12 },
  };

  document.querySelectorAll("[data-ml-preset]").forEach((btn) => {
    btn.addEventListener("click", () => {
      const p = presets[btn.dataset.mlPreset];
      if (!p) return;
      if (tempInput) tempInput.value = String(p.T);
      if (rhInput) rhInput.value = String(p.RH);
      if (lwInput) lwInput.value = String(p.LW);
      computeAndRender();
    });
  });

  [tempInput, rhInput, lwInput].forEach((el) => el?.addEventListener("input", computeAndRender));

  // 25s Pump-Valve Interlock Simulator (5x accelerated = 5s real time)
  startBtn?.addEventListener("click", () => {
    window.clearInterval(interlockTimer);
    let elapsedSimSec = 0;
    if (interlockStateEl) {
      interlockStateEl.className = "ml-badge ml-warn";
      interlockStateEl.textContent = "กำลังเปิดวาล์ว BV2012-32 (0 / 25 วินาที)...";
    }
    if (interlockFillEl) interlockFillEl.style.width = "0%";

    interlockTimer = window.setInterval(() => {
      elapsedSimSec += 1;
      const pct = Math.min(100, (elapsedSimSec / 25) * 100);
      if (interlockFillEl) interlockFillEl.style.width = `${pct}%`;

      if (elapsedSimSec < 25) {
        if (interlockStateEl) {
          interlockStateEl.textContent = `กำลังเปิดวาล์ว BV2012-32 (${elapsedSimSec} / 25 วินาที) — ปั๊มรอปลอดภัย`;
        }
      } else {
        window.clearInterval(interlockTimer);
        if (interlockStateEl) {
          interlockStateEl.className = "ml-badge ml-ok";
          interlockStateEl.textContent = "วาล์วเปิดสุดแล้ว → สั่งเปิดปั๊มน้ำ Mitsubishi S-T12 สำเร็จ!";
        }
      }
    }, 200);
  });

  stopBtn?.addEventListener("click", () => {
    window.clearInterval(interlockTimer);
    if (interlockFillEl) interlockFillEl.style.width = "0%";
    if (interlockStateEl) {
      interlockStateEl.className = "ml-badge ml-idle";
      interlockStateEl.textContent = "สั่งตัดปั๊มน้ำก่อน → ปิดวาล์ว BV2012-32 เรียบร้อย";
    }
  });

  computeAndRender();
});
