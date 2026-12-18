(() => {
  const container = document.querySelector("#images-container");
  const addButton = document.querySelector("#add-image");

  if (!container || !addButton) return;

  const formats = ["image/jpeg", "image/png", "image/webp"];
  const maxSize = 2 * 1024 * 1024;

  function updateButtons() {
    const fields = container.querySelectorAll(".image-field");

    addButton.hidden = fields.length >= 3;

    fields.forEach((field, index) => {
      const input = field.querySelector('input[type="file"]');
      const existing = field.querySelector('input[type="hidden"]');

      field.querySelector(".remove-image").hidden = index === 0;

      input.required = index === 0 && !existing.value;
    });
  }

  function prepareField(field) {
    const input = field.querySelector('input[type="file"]');
    const preview = field.querySelector(".image-preview");
    const status = field.querySelector(".image-status");
    const remove = field.querySelector(".remove-image");

    const originalSrc = preview.getAttribute("src");

    let objectUrl = null;

    function updatePreview() {
      if (objectUrl) {
        URL.revokeObjectURL(objectUrl);
        objectUrl = null;
      }

      const file = input.files[0];

      status.textContent = "";
      input.setCustomValidity("");
      preview.hidden = true;
      preview.removeAttribute("src");

      if (!file) {
        if (originalSrc) {
          preview.src = originalSrc;
        }
        return;
      }

      if (file.type && !formats.includes(file.type)) {
        status.textContent = "Format accepté : JPG, PNG ou WEBP.";
        input.setCustomValidity("Format invalide.");
        return;
      }

      if (file.size > maxSize || file.size === 0) {
        status.textContent =
          "L'image doit être valide et faire au maximum 2 Mo.";
        input.setCustomValidity("Taille invalide.");
        return;
      }

      objectUrl = URL.createObjectURL(file);
      preview.src = objectUrl;
    }

    preview.addEventListener("load", () => {
      preview.hidden = false;
      status.textContent = "";
    });

    preview.addEventListener("error", () => {
      preview.hidden = true;
      status.textContent = "Impossible d'afficher cette image.";

      if (input.files.length) {
        input.setCustomValidity("Image invalide.");
      }
    });

    input.addEventListener("change", updatePreview);

    remove.addEventListener("click", () => {
      if (objectUrl) {
        URL.revokeObjectURL(objectUrl);
      }

      field.remove();
      updateButtons();
    });

    updatePreview();
  }

  addButton.addEventListener("click", () => {
    if (container.querySelectorAll(".image-field").length >= 3) {
      return;
    }

    const field = container.querySelector(".image-field").cloneNode(true);

    field.querySelector('input[type="file"]').value = "";
    field.querySelector('input[type="hidden"]').value = "";
    field.querySelector("img").removeAttribute("src");
    field.querySelector("img").hidden = true;
    field.querySelector(".image-status").textContent = "";

    container.appendChild(field);

    prepareField(field);
    updateButtons();
  });

  container.querySelectorAll(".image-field").forEach(prepareField);

  updateButtons();
})();
