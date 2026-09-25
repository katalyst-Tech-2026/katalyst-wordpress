import "../css/app.css";
import { initGravityCtas } from "./modules/gravity-cta.js";
import { initHeroMotion } from "./modules/hero-motion.js";
import { initNavigation } from "./modules/navigation.js";
import { initProjectFilters } from "./modules/project-filter.js";
import { initReveals } from "./modules/reveal.js";
import { initThemeSwitch } from "./modules/theme-switch.js";

document.documentElement.classList.add("js");

const initTheme = () => {
  initThemeSwitch();
  initReveals();
  initProjectFilters();
  initHeroMotion();
  initGravityCtas();
  initNavigation();
};

if (document.readyState === "loading") {
  document.addEventListener("DOMContentLoaded", initTheme, { once: true });
} else {
  initTheme();
}
