function applyTheme(theme) {
  document.documentElement.setAttribute("data-theme", theme);

  const button = document.getElementById("theme-toggle");

  if (button) {
    button.textContent = theme === "dark" ? "☀ Mode clair" : "☾ Mode sombre";

    button.setAttribute("aria-pressed", String(theme === "dark"));
  }
}

const systemTheme = window.matchMedia("(prefers-color-scheme: dark)");

const savedTheme = localStorage.getItem("theme");

applyTheme(
  savedTheme === "dark" || savedTheme === "light"
    ? savedTheme
    : systemTheme.matches
      ? "dark"
      : "light",
);

document.addEventListener("DOMContentLoaded", () => {
  applyTheme(document.documentElement.dataset.theme);

  const button = document.getElementById("theme-toggle");

  if (!button) return;

  button.addEventListener("click", () => {
    const currentTheme = document.documentElement.dataset.theme;

    const newTheme = currentTheme === "dark" ? "light" : "dark";

    localStorage.setItem("theme", newTheme);

    applyTheme(newTheme);
  });
});

systemTheme.addEventListener("change", (event) => {
  if (!localStorage.getItem("theme")) {
    applyTheme(event.matches ? "dark" : "light");
  }
});
