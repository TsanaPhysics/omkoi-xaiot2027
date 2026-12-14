const certificateForm = document.querySelector("#certificate-form");
const recipientName = document.querySelector("#recipient-name");
const certificatePreview = document.querySelector("#certificate-preview");
const certificateRecipient = document.querySelector("#certificate-recipient");
const printCertificate = document.querySelector("#print-certificate");

certificateForm?.addEventListener("submit", (event) => {
  event.preventDefault();
  const name = recipientName.value.trim();
  if (!name) {
    recipientName.setCustomValidity("กรุณากรอกชื่อผู้เข้าร่วม");
    recipientName.reportValidity();
    return;
  }

  recipientName.setCustomValidity("");
  certificateRecipient.textContent = name;
  certificatePreview.hidden = false;
  printCertificate.disabled = false;
  certificatePreview.scrollIntoView({ behavior: "smooth", block: "center" });
});

recipientName?.addEventListener("input", () => recipientName.setCustomValidity(""));
printCertificate?.addEventListener("click", () => window.print());
