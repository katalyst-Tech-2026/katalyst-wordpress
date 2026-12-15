const FOCUSABLE_SELECTOR = [
  "a[href]",
  "button:not([disabled])",
  "input:not([disabled])",
  "select:not([disabled])",
  "textarea:not([disabled])",
  '[tabindex]:not([tabindex="-1"])',
].join(",");

export function initNavigation() {
  const toggle = document.querySelector("[data-menu-toggle]");
  const menu = document.querySelector("[data-site-menu]");
  const closeButtons = [...document.querySelectorAll("[data-menu-close]")];
  const header = document.querySelector("[data-site-header]");

  if (!toggle || !menu) {
    return;
  }

  // Sticky header — add backdrop once user scrolls past the header height
  if (header) {
    const updateScrolled = () => {
      header.classList.toggle("is-scrolled", window.scrollY > 80);
    };
    updateScrolled();
    window.addEventListener("scroll", updateScrolled, { passive: true });
  }

  const menuLabel = toggle.querySelector(".menu-toggle__label");
  let previouslyFocused;

  const setOpen = (open) => {
    toggle.setAttribute("aria-expanded", String(open));
    menu.setAttribute("aria-hidden", String(!open));
    menu.classList.toggle("is-open", open);
    document.documentElement.classList.toggle("is-menu-open", open);

    if (menuLabel) {
      menuLabel.textContent = open ? "Close" : "Menu";
    }

    if (open) {
      previouslyFocused = document.activeElement;
      window.requestAnimationFrame(() => {
        menu.querySelector(FOCUSABLE_SELECTOR)?.focus();
      });
    } else {
      // Close all submenus when the menu closes.
      menu.querySelectorAll("[data-submenu-toggle]").forEach((btn) => {
        btn.setAttribute("aria-expanded", "false");
        const sub = btn.parentElement?.querySelector(".site-menu__submenu");
        if (sub) sub.setAttribute("aria-hidden", "true");
      });
      if (previouslyFocused instanceof HTMLElement) {
        previouslyFocused.focus();
      }
    }
  };

  const isOpen = () => toggle.getAttribute("aria-expanded") === "true";

  toggle.addEventListener("click", () => {
    setOpen(!isOpen());
  });

  // Submenu toggles
  menu.querySelectorAll("[data-submenu-toggle]").forEach((btn) => {
    btn.addEventListener("click", (e) => {
      e.stopPropagation();
      const isExpanded = btn.getAttribute("aria-expanded") === "true";
      // Close all other submenus first.
      menu.querySelectorAll("[data-submenu-toggle]").forEach((other) => {
        if (other !== btn) {
          other.setAttribute("aria-expanded", "false");
          const otherSub = other.parentElement?.querySelector(".site-menu__submenu");
          if (otherSub) otherSub.setAttribute("aria-hidden", "true");
        }
      });
      btn.setAttribute("aria-expanded", String(!isExpanded));
      const submenu = btn.parentElement?.querySelector(".site-menu__submenu");
      if (submenu) submenu.setAttribute("aria-hidden", String(isExpanded));
    });
  });

  closeButtons.forEach((button) => {
    button.addEventListener("click", () => setOpen(false));
  });

  menu.addEventListener("click", (event) => {
    if (event.target.closest("a") || event.target.closest(".site-menu__backdrop")) {
      setOpen(false);
    }
  });

  document.addEventListener("keydown", (event) => {
    if (!isOpen()) {
      return;
    }

    if (event.key === "Escape") {
      event.preventDefault();
      setOpen(false);
      return;
    }

    if (event.key !== "Tab") {
      return;
    }

    const focusable = [...menu.querySelectorAll(FOCUSABLE_SELECTOR)].filter(
      (element) => element instanceof HTMLElement && element.offsetParent !== null,
    );

    if (focusable.length === 0) {
      return;
    }

    const first = focusable[0];
    const last = focusable.at(-1);

    if (event.shiftKey && document.activeElement === first) {
      event.preventDefault();
      last.focus();
    } else if (!event.shiftKey && document.activeElement === last) {
      event.preventDefault();
      first.focus();
    }
  });
}
