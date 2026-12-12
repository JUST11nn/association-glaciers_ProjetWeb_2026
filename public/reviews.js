const reviewForm = document.querySelector("#review-form");

if (reviewForm) {
  reviewForm.addEventListener("submit", async (event) => {
    event.preventDefault();

    const status = document.querySelector("#review-status");
    const button = reviewForm.querySelector("button");

    if (button.disabled) return;

    button.disabled = true;

    status.textContent = "Publication en cours...";

    try {
      const response = await fetch(reviewForm.getAttribute("action"), {
        method: "POST",
        body: new FormData(reviewForm),
        headers: {
          Accept: "application/json",
        },
      });

      const data = await response.json();

      if (!response.ok || !data.success) {
        throw new Error(data.erreur || "Impossible de publier cet avis.");
      }

      const review = data.review;

      const card = document.createElement("article");
      card.className = "review-card";
      card.dataset.rating = review.rating;

      const name = document.createElement("strong");
      name.textContent = review.first_name;

      const stars = document.createElement("p");
      stars.className = "review-stars";

      stars.textContent =
        "★".repeat(Number(review.rating)) +
        "☆".repeat(5 - Number(review.rating));

      const comment = document.createElement("p");
      comment.textContent = review.comment;

      const date = document.createElement("small");
      date.textContent = review.created_at
        .slice(0, 10)
        .split("-")
        .reverse()
        .join("/");

      card.append(name, stars, comment, date);

      document.querySelector("#no-reviews")?.remove();

      document.querySelector("#review-list").prepend(card);

      const ratings = Array.from(document.querySelectorAll(".review-card")).map(
        (card) => Number(card.dataset.rating),
      );

      const average =
        ratings.reduce((total, rating) => total + rating, 0) / ratings.length;

      document.querySelector("#review-average").textContent =
        "★ " +
        average.toFixed(1).replace(".", ",") +
        "/5 (" +
        ratings.length +
        " avis)";

      document.querySelector("#review-form-panel").remove();

      status.textContent = "Merci pour ton avis !";
    } catch (error) {
      status.textContent = error.message;
    } finally {
      button.disabled = false;
    }
  });
}
