import "../css/app.css";
import { initNavigation } from "./modules/navigation.js";

document.documentElement.classList.add("js");

if (document.readyState === "loading") {
  document.addEventListener("DOMContentLoaded", initNavigation, { once: true });
} else {
  initNavigation();
}
