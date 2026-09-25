export function initProjectFilters() {
  document.querySelectorAll("[data-project-filters]").forEach((controls) => {
    const grid = controls.parentElement?.querySelector("[data-project-grid]");
    const buttons = [...controls.querySelectorAll("[data-project-filter]")];
    const projects = grid ? [...grid.querySelectorAll("[data-project-item]")] : [];

    if (!grid || buttons.length === 0 || projects.length === 0) {
      return;
    }

    const applyFilter = (selected) => {
      buttons.forEach((button) => {
        const active = button === selected;

        button.classList.toggle("is-active", active);
        button.setAttribute("aria-pressed", String(active));
      });

      const filter = selected.dataset.projectFilter;

      projects.forEach((project) => {
        const categories = (project.dataset.projectCategories || "").split(/\s+/);
        const visible = filter === "all" || categories.includes(filter);

        project.hidden = !visible;
      });
    };

    buttons.forEach((button) => {
      button.addEventListener("click", () => applyFilter(button));
    });
  });
}
