(() => {
  const container = document.querySelector("#images-container");
  const addButton = document.querySelector("#add-image");

  if (!container || !addButton) return;

  function updateButtons() {
    const fields = container.querySelectorAll(".image-field");

    addButton.hidden = fields.length >= 3;

    fields.forEach((field, index) => {
      field.querySelector(".remove-image").hidden = index === 0;
      field.querySelector("input").required = index === 0;
    });
  }

  function prepareField(field) {
    const input = field.querySelector("input");
    const preview = field.querySelector(".image-preview");
    const status = field.querySelector(".image-status");
    const remove = field.querySelector(".remove-image");

    function updatePreview() {
      const value = input.value.trim();

      preview.hidden = true;
      preview.removeAttribute("src");
      status.textContent = "";
      input.setCustomValidity("");

      if (!value) return;

      try {
        const url = new URL(value);

        if (
          !["http:", "https:"].includes(url.protocol) ||
          url.username ||
          url.password
        ) {
          throw new Error();
        }

        preview.src = url.href;
      } catch {
        status.textContent = "URL invalide.";
        input.setCustomValidity("Entre une URL valide.");
      }
    }

    preview.addEventListener("load", () => {
      preview.hidden = false;
      status.textContent = "";
    });

    preview.addEventListener("error", () => {
      preview.hidden = true;
      status.textContent = "Impossible de charger cette image.";
    });

    input.addEventListener("input", updatePreview);

    remove.addEventListener("click", () => {
      if (container.querySelectorAll(".image-field").length > 1) {
        field.remove();
        updateButtons();
      }
    });

    updatePreview();
  }

  addButton.addEventListener("click", () => {
    if (container.querySelectorAll(".image-field").length >= 3) {
      return;
    }

    const field = container.querySelector(".image-field").cloneNode(true);

    field.querySelector("input").value = "";
    field.querySelector("img").removeAttribute("src");
    field.querySelector("img").hidden = true;
    field.querySelector(".image-status").textContent = "";

    container.appendChild(field);

    prepareField(field);
    updateButtons();

    field.querySelector("input").focus();
  });

  container.querySelectorAll(".image-field").forEach(prepareField);

  updateButtons();
})();
