(() => {
  const form = document.querySelector("#search-form");
  const results = document.querySelector("#shop-results");
  const status = document.querySelector("#search-status");
  const pagination = document.querySelector("#pagination");

  if (!form || !results || !status || !pagination) return;

  const province = form.querySelector("#filter-province");
  const city = form.querySelector("#filter-city");
  const search = form.elements.q;
  const sort = form.elements.sort;
  const latitude = form.elements.latitude;
  const longitude = form.elements.longitude;
  const locationStatus = document.querySelector("#location-status");

  if (!sort || !latitude || !longitude || !locationStatus) return;

  const base = form.getAttribute("action");
  const baseUrl = new URL(base, window.location.href);
  const cityOptions = Array.from(city.options);

  let timer;
  let request;
  let positionRequest;

  // Vérifier les coordonnées
  function hasCoordinates() {
    const lat = Number(latitude.value);
    const lon = Number(longitude.value);

    return (
      latitude.value !== "" &&
      longitude.value !== "" &&
      Number.isFinite(lat) &&
      Number.isFinite(lon) &&
      lat >= -90 &&
      lat <= 90 &&
      lon >= -180 &&
      lon <= 180
    );
  }

  function clearCoordinates() {
    latitude.value = "";
    longitude.value = "";
  }

  // Demander la position de l'utilisateur
  function getPosition() {
    if (!navigator.geolocation) {
      return Promise.reject(new Error("Géolocalisation indisponible"));
    }

    if (!positionRequest) {
      positionRequest = new Promise((resolve, reject) => {
        navigator.geolocation.getCurrentPosition(
          (position) => resolve(position.coords),
          reject,
          {
            enableHighAccuracy: false,
            timeout: 10000,
            maximumAge: 60000,
          },
        );
      }).finally(() => {
        positionRequest = null;
      });
    }

    return positionRequest;
  }

  // Filtrer les villes selon la province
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

  // Afficher les crèmeries
  function displayStores(stores) {
    results.replaceChildren();

    if (!stores.length) {
      const message = document.createElement("p");

      message.textContent = "Aucune crèmerie trouvée.";

      results.appendChild(message);
      return;
    }

    stores.forEach((store) => {
      const card = document.createElement("article");

      card.className = "panel";

      // Image
      if (store.image_url) {
        try {
          const url = new URL(store.image_url, baseUrl);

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
        } catch {}
      }

      // Nom
      const title = document.createElement("h2");

      title.textContent = store.name;

      // Évaluations
      const ratingBox = document.createElement("div");

      ratingBox.className = "shop-rating";

      const reviewCount = Number(store.review_count);
      const average = Number(store.average_rating);

      if (reviewCount > 0) {
        const stars = document.createElement("span");

        stars.className = "rating-stars";

        const rounded = Math.max(0, Math.min(5, Math.round(average)));

        stars.textContent = "★".repeat(rounded) + "☆".repeat(5 - rounded);

        const score = document.createElement("strong");

        score.textContent = average.toFixed(1).replace(".", ",") + "/5";

        const count = document.createElement("span");

        count.textContent = "(" + reviewCount + " avis)";

        ratingBox.append(stars, score, count);
      } else {
        ratingBox.textContent = "Aucune évaluation";
      }

      // Informations
      const location = document.createElement("p");

      location.textContent = store.city_name + ", " + store.province_name;

      const address = document.createElement("p");

      address.textContent = store.address;

      const description = document.createElement("p");

      description.textContent = store.description;

      const link = document.createElement("a");

      link.className = "shop-link";

      link.href = new URL(
        "shops/" + encodeURIComponent(store.id),
        baseUrl,
      ).href;

      link.textContent = "Découvrir cette crèmerie →";

      card.append(title, ratingBox, location);

      // Afficher la distance en kilomètres
      if (
        store.distance_km !== null &&
        store.distance_km !== undefined &&
        store.distance_km !== "" &&
        Number.isFinite(Number(store.distance_km)) &&
        Number(store.distance_km) >= 0
      ) {
        const distance = document.createElement("p");

        distance.className = "shop-distance";

        distance.textContent =
          "📍 À " +
          Number(store.distance_km).toLocaleString("fr-CA", {
            minimumFractionDigits: 1,
            maximumFractionDigits: 1,
          }) +
          " km";

        card.appendChild(distance);
      }

      card.append(address, description, link);

      // Favoris
      if (results.dataset.canFavorite === "1") {
        const favoriteForm = document.createElement("form");

        favoriteForm.className = "favorite-form";
        favoriteForm.method = "POST";

        favoriteForm.setAttribute(
          "action",
          new URL("api/favorites", baseUrl).href,
        );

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

        login.href = new URL("login", baseUrl).href;

        login.textContent = "Connecte-toi pour ajouter aux favoris";

        card.appendChild(login);
      }

      results.appendChild(card);
    });
  }

  // Récupérer les filtres
  function getParams(page = 1) {
    const params = new URLSearchParams(new FormData(form));

    for (const [key, value] of [...params]) {
      if (value === "") {
        params.delete(key);
      }
    }

    if (sort.value !== "proximity") {
      params.delete("latitude");
      params.delete("longitude");
    }

    params.set("page", String(page));

    return params;
  }

  // Construire l'adresse avec les filtres
  function pageUrl(page) {
    const url = new URL(baseUrl);

    url.search = getParams(page).toString();

    return url;
  }

  // Pagination
  function displayPagination(info) {
    pagination.replaceChildren();

    function createLink(label, page, active = false) {
      const link = document.createElement("a");

      link.textContent = label;
      link.href = pageUrl(page).href;
      link.dataset.page = page;

      if (active) {
        link.className = "active-page";
        link.setAttribute("aria-current", "page");
      }

      return link;
    }

    if (info.pages <= 1) return;

    if (info.page > 1) {
      pagination.appendChild(createLink("← Précédente", info.page - 1));
    }

    const first = Math.max(1, info.page - 2);
    const last = Math.min(info.pages, info.page + 2);

    for (let i = first; i <= last; i++) {
      pagination.appendChild(createLink(String(i), i, i === info.page));
    }

    if (info.page < info.pages) {
      pagination.appendChild(createLink("Suivante →", info.page + 1));
    }
  }

  // Charger les crèmeries avec Fetch
  async function loadStores(page = 1, updateUrl = true) {
    clearTimeout(timer);

    if (request) request.abort();

    request = new AbortController();

    const currentRequest = request;

    let fallback = false;

    // Géolocalisation
    if (sort.value === "proximity") {
      if (!hasCoordinates()) {
        locationStatus.textContent =
          "Autorise la localisation pour trouver les crèmeries proches.";

        try {
          const coords = await getPosition();

          if (currentRequest !== request || currentRequest.signal.aborted)
            return;

          // Réduire la précision des coordonnées
          latitude.value = coords.latitude.toFixed(3);
          longitude.value = coords.longitude.toFixed(3);
        } catch (error) {
          if (currentRequest !== request || currentRequest.signal.aborted)
            return;

          clearCoordinates();

          sort.value = "name";
          fallback = true;

          locationStatus.textContent =
            "Localisation refusée ou indisponible. Tri alphabétique utilisé.";
        }
      }

      if (sort.value === "proximity") {
        locationStatus.textContent =
          "Tri selon ta position approximative — distance à vol d'oiseau.";
      }
    } else {
      clearCoordinates();

      locationStatus.textContent = "";
    }

    if (currentRequest !== request || currentRequest.signal.aborted) return;

    const apiUrl = new URL("api/stores", baseUrl);

    apiUrl.search = getParams(page).toString();

    status.textContent = "Chargement...";

    try {
      const response = await fetch(apiUrl, {
        signal: currentRequest.signal,
        headers: {
          Accept: "application/json",
        },
      });

      if (!response.ok) {
        throw new Error("Erreur HTTP");
      }

      const data = await response.json();

      if (!Array.isArray(data.stores) || !data.pagination) {
        throw new Error("Réponse JSON invalide");
      }

      if (currentRequest !== request) return;

      displayStores(data.stores);
      displayPagination(data.pagination);

      status.textContent = data.pagination.total + " crèmerie(s) trouvée(s).";

      const url = pageUrl(data.pagination.page);

      if (url.href !== window.location.href) {
        if (updateUrl) {
          history.pushState({}, "", url);
        } else if (fallback) {
          history.replaceState({}, "", url);
        }
      }
    } catch (error) {
      if (error.name === "AbortError" || currentRequest !== request) return;

      status.textContent = "Impossible de charger les résultats.";
    }
  }

  // Recherche
  form.addEventListener("submit", (event) => {
    event.preventDefault();

    loadStores(1);
  });

  search.addEventListener("input", () => {
    clearTimeout(timer);

    if (request) request.abort();

    timer = setTimeout(() => loadStores(1), 300);
  });

  // Filtres
  province.addEventListener("change", () => {
    filterCities();

    loadStores(1);
  });

  city.addEventListener("change", () => loadStores(1));

  sort.addEventListener("change", () => loadStores(1));

  // Navigation entre les pages
  pagination.addEventListener("click", (event) => {
    const link = event.target.closest("a");

    if (!link) return;

    if (event.ctrlKey || event.metaKey || event.shiftKey || event.altKey)
      return;

    event.preventDefault();

    const url = new URL(link.href);

    const page = Number(url.searchParams.get("page") || 1);

    loadStores(page);
  });

  // Réinitialiser les filtres
  const resetLink = document.querySelector("#reset-filters");

  resetLink?.addEventListener("click", (event) => {
    event.preventDefault();

    search.value = "";
    province.value = "";

    filterCities();

    city.value = "";
    sort.value = "name";

    clearCoordinates();

    locationStatus.textContent = "";

    loadStores(1);
  });

  // Boutons arrière et avant du navigateur
  window.addEventListener("popstate", () => {
    const params = new URLSearchParams(window.location.search);

    search.value = params.get("q") || "";

    province.value = params.get("province_id") || "";

    filterCities();

    city.value = params.get("city_id") || "";

    sort.value = params.get("sort") || "name";

    if (!sort.value) sort.value = "name";

    latitude.value =
      sort.value === "proximity" ? params.get("latitude") || "" : "";

    longitude.value =
      sort.value === "proximity" ? params.get("longitude") || "" : "";

    loadStores(Number(params.get("page") || 1), false);
  });

  filterCities();
})();
