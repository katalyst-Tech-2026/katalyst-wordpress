const STORAGE_KEY = "katalyst-color-theme";

function preferredTheme() {
  try {
    const stored = window.localStorage.getItem(STORAGE_KEY);

    if (stored === "light" || stored === "dark") {
      return stored;
    }
  } catch (error) {
    // The current document theme still works when storage is unavailable.
  }

  return window.matchMedia("(prefers-color-scheme: dark)").matches ? "dark" : "light";
}

function updateToggle(toggle, theme) {
  const nextTheme = theme === "dark" ? "light" : "dark";
  const label = toggle.querySelector("[data-theme-label]");

  toggle.setAttribute(
    "aria-label",
    nextTheme === "dark" ? "Use dark color theme" : "Use light color theme",
  );

  if (label) {
    label.textContent = nextTheme === "dark" ? "Night" : "Day";
  }
}

export function initThemeSwitch() {
  const toggles = [...document.querySelectorAll("[data-theme-toggle]")];
  let currentTheme = document.documentElement.dataset.theme || preferredTheme();

  document.documentElement.dataset.theme = currentTheme;
  toggles.forEach((toggle) => updateToggle(toggle, currentTheme));

  toggles.forEach((toggle) => {
    toggle.addEventListener("click", () => {
      currentTheme = currentTheme === "dark" ? "light" : "dark";
      document.documentElement.dataset.theme = currentTheme;

      try {
        window.localStorage.setItem(STORAGE_KEY, currentTheme);
      } catch (error) {
        // Theme switching remains available for the current page.
      }

      toggles.forEach((item) => updateToggle(item, currentTheme));
    });
  });
}
