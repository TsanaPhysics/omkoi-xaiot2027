const lightbox = document.querySelector("#photo-lightbox");
const lightboxImage = document.querySelector("#lightbox-image");
const lightboxTitle = document.querySelector("#lightbox-title");
const lightboxText = document.querySelector("#lightbox-text");

document.querySelectorAll("[data-lightbox-src]").forEach((button) => {
  button.addEventListener("click", () => {
    if (!lightbox || !lightboxImage || !lightboxTitle || !lightboxText) return;
    lightboxImage.src = button.dataset.lightboxSrc || "";
    lightboxImage.alt = button.dataset.lightboxTitle || "";
    lightboxTitle.textContent = button.dataset.lightboxTitle || "";
    lightboxText.textContent = button.dataset.lightboxCaption || "";
    lightbox.showModal();
  });
});

lightbox?.querySelector(".dialog-close")?.addEventListener("click", () => lightbox.close());
lightbox?.addEventListener("click", (event) => {
  if (event.target === lightbox) lightbox.close();
});

document.querySelector("#print-diagnostics")?.addEventListener("click", () => window.print());
