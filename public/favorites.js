document.addEventListener("submit", async (event) => {
  const form = event.target;

  if (!form.matches(".favorite-form")) return;

  event.preventDefault();

  const button = form.querySelector("button");
  const status = document.querySelector("#favorite-status");

  if (button.disabled) return;

  button.disabled = true;

  try {
    const response = await fetch(form.getAttribute("action"), {
      method: "POST",
      body: new FormData(form),
      headers: {
        Accept: "application/json",
      },
    });

    if (response.redirected || response.status === 403) {
      throw new Error("Reconnecte-toi avec un compte client.");
    }

    const data = await response.json();

    if (!response.ok || !data.success) {
      throw new Error(data.erreur || "Une erreur est survenue.");
    }

    if (form.elements.return_to?.value === "favorites") {
      form.closest("article").remove();

      if (!document.querySelector(".favorite-form")) {
        const empty = document.createElement("p");

        empty.textContent = "Tu n'as encore aucune crèmerie favorite.";

        status.after(empty);
      }
    } else {
      const shopId = form.elements.shop_id.value;

      document.querySelectorAll(".favorite-form").forEach((currentForm) => {
        if (currentForm.elements.shop_id.value !== shopId) {
          return;
        }

        currentForm.elements.action.value = data.favorite ? "remove" : "add";

        const currentButton = currentForm.querySelector("button");

        currentButton.textContent = data.favorite
          ? "♥ Retirer des favoris"
          : "♡ Ajouter aux favoris";

        currentButton.setAttribute("aria-pressed", String(data.favorite));
      });
    }

    if (status) {
      status.textContent = data.message;
    }
  } catch (error) {
    if (status) {
      status.textContent =
        error.message || "Impossible de modifier les favoris.";
    }
  } finally {
    button.disabled = false;
  }
});
