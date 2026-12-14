const heartLabels = {
  1: "1 หัวใจ · น้อยที่สุด",
  2: "2 หัวใจ · น้อย",
  3: "3 หัวใจ · ปานกลาง",
  4: "4 หัวใจ · มาก",
  5: "5 หัวใจ · มากที่สุด",
};

document.querySelectorAll("[data-heart-group]").forEach((group) => {
  const buttons = Array.from(group.querySelectorAll("[data-heart-value]"));
  const labelEl = group.querySelector("[data-heart-label]");

  function getSelectedValue() {
    const checked = group.querySelector('input[type="radio"]:checked');
    return checked ? Number(checked.value) : 0;
  }

  function paintHearts(activeVal, preview = false) {
    buttons.forEach((btn) => {
      const val = Number(btn.dataset.heartValue);
      btn.classList.toggle("is-filled", val <= activeVal && !preview);
      btn.classList.toggle("is-preview", val <= activeVal && preview);
    });
    if (labelEl) {
      if (activeVal > 0) {
        labelEl.textContent = heartLabels[activeVal] || `${activeVal} หัวใจ`;
        labelEl.classList.add("has-score");
      } else {
        labelEl.textContent = "แตะที่หัวใจเพื่อให้คะแนน";
        labelEl.classList.remove("has-score");
      }
    }
  }

  buttons.forEach((btn) => {
    const val = Number(btn.dataset.heartValue);
    const input = btn.querySelector('input[type="radio"]');

    btn.addEventListener("mouseenter", () => paintHearts(val, true));
    btn.addEventListener("mouseleave", () => paintHearts(getSelectedValue(), false));

    input?.addEventListener("change", () => {
      paintHearts(getSelectedValue(), false);
      btn.classList.remove("is-pop");
      void btn.offsetWidth;
      btn.classList.add("is-pop");
    });

    input?.addEventListener("focus", () => paintHearts(val, true));
    input?.addEventListener("blur", () => paintHearts(getSelectedValue(), false));
  });

  paintHearts(getSelectedValue(), false);
});
