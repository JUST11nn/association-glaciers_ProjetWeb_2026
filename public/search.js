(() => {
  const form = document.querySelector("#search-form");
  const results = document.querySelector("#shop-results");
  const status = document.querySelector("#search-status");

  if (!form || !results || !status) return;

  const province = form.querySelector("#filter-province");
  const city = form.querySelector("#filter-city");
  const search = form.elements.q;

  const base = form.action;
  const cityOptions = Array.from(city.options);

  let timer;
  let request;

  function filterCities() {
    const selectedCity = city.value;

    city.replaceChildren();

    cityOptions.forEach((option) => {
      if (
        !option.value ||
        !province.value ||
        option.dataset.province === province.value
      ) {
        city.appendChild(option.cloneNode(true));
      }
    });

    city.value = Array.from(city.options).some(
      (option) => option.value === selectedCity,
    )
      ? selectedCity
      : "";
  }

  function displayStores(stores) {
    results.replaceChildren();

    if (stores.length === 0) {
      const message = document.createElement("p");

      message.textContent = "Aucune crèmerie trouvée.";

      results.appendChild(message);

      return;
    }

    stores.forEach((store) => {
      const card = document.createElement("article");

      card.className = "panel";

      if (store.image_url) {
        try {
          const url = new URL(store.image_url);

          if (
            ["http:", "https:"].includes(url.protocol) &&
            !url.username &&
            !url.password
          ) {
            const img = document.createElement("img");

            img.src = url.href;
            img.alt = store.name;
            img.className = "cremerie-image";
            img.loading = "lazy";
            img.referrerPolicy = "no-referrer";

            img.addEventListener("error", () => img.remove());

            card.appendChild(img);
          }
        } catch {
          // URL invalide : aucune image affichee.
        }
      }

      const title = document.createElement("h2");
      title.textContent = store.name;

      const location = document.createElement("p");
      location.textContent = store.city_name + ", " + store.province_name;

      const address = document.createElement("p");
      address.textContent = store.address;

      const description = document.createElement("p");
      description.textContent = store.description;

      const link = document.createElement("a");

      link.className = "shop-link";

      link.href = new URL("shops/" + encodeURIComponent(store.id), base).href;

      link.textContent = "Découvrir cette crèmerie →";

      card.append(title, location, address, description, link);
      if (results.dataset.canFavorite === "1") {
        const favoriteForm = document.createElement("form");

        favoriteForm.className = "favorite-form";
        favoriteForm.method = "POST";
        favoriteForm.action = new URL("api/favorites", base).href;

        const fields = {
          jeton: results.dataset.token,
          shop_id: store.id,
          action: store.is_favorite ? "remove" : "add",
        };

        Object.entries(fields).forEach(([name, value]) => {
          const input = document.createElement("input");

          input.type = "hidden";
          input.name = name;
          input.value = value;

          favoriteForm.appendChild(input);
        });

        const button = document.createElement("button");

        button.type = "submit";
        button.className = "favorite-button";

        button.textContent = store.is_favorite
          ? "♥ Retirer des favoris"
          : "♡ Ajouter aux favoris";

        button.setAttribute("aria-pressed", String(store.is_favorite));

        favoriteForm.appendChild(button);
        card.appendChild(favoriteForm);
      } else if (results.dataset.connected !== "1") {
        const login = document.createElement("a");

        login.href = new URL("login", base).href;
        login.textContent = "Connecte-toi pour ajouter aux favoris";

        card.appendChild(login);
      }

      results.appendChild(card);
    });
  }

  async function loadStores(updateUrl = true) {
    clearTimeout(timer);

    if (request) request.abort();

    request = new AbortController();

    const currentRequest = request;

    const params = new URLSearchParams(new FormData(form));

    for (const [key, value] of [...params]) {
      if (value === "") params.delete(key);
    }

    const pageUrl = new URL(base);

    pageUrl.search = params.toString();

    if (updateUrl && pageUrl.href !== window.location.href) {
      history.pushState({}, "", pageUrl);
    }

    const apiUrl = new URL("api/stores", base);

    apiUrl.search = params.toString();

    status.textContent = "Chargement...";

    try {
      const response = await fetch(apiUrl, {
        signal: currentRequest.signal,
      });

      if (!response.ok) {
        throw new Error("Erreur HTTP");
      }

      const data = await response.json();

      if (!Array.isArray(data.stores)) {
        throw new Error("Réponse JSON invalide");
      }

      if (currentRequest !== request) return;

      displayStores(data.stores);

      status.textContent = data.stores.length + " crèmerie(s) trouvée(s).";
    } catch (error) {
      if (error.name === "AbortError" || currentRequest !== request) return;

      status.textContent = "Impossible de charger les résultats. Réessaie.";
    }
  }

  form.addEventListener("submit", (event) => {
    event.preventDefault();

    loadStores();
  });

  search.addEventListener("input", () => {
    clearTimeout(timer);

    if (request) request.abort();

    timer = setTimeout(() => loadStores(), 300);
  });

  province.addEventListener("change", () => {
    filterCities();

    loadStores();
  });

  city.addEventListener("change", () => loadStores());

  form.elements.sort.addEventListener("change", () => loadStores());

  const resetLink = document.querySelector("#reset-filters");

  resetLink?.addEventListener("click", (event) => {
    event.preventDefault();

    search.value = "";
    province.value = "";

    filterCities();

    city.value = "";
    form.elements.sort.value = "name";

    loadStores();
  });

  window.addEventListener("popstate", () => {
    const params = new URLSearchParams(window.location.search);

    search.value = params.get("q") || "";

    province.value = params.get("province_id") || "";

    filterCities();

    city.value = params.get("city_id") || "";

    form.elements.sort.value = params.get("sort") || "name";

    loadStores(false);
  });

  filterCities();
})();
