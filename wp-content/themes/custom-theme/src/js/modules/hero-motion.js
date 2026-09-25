export function initHeroMotion() {
  const media = document.querySelector("[data-hero-media]");

  if (
    !media ||
    !window.matchMedia("(pointer: fine)").matches ||
    window.matchMedia("(prefers-reduced-motion: reduce)").matches
  ) {
    return;
  }

  let frame;
  let x = 0;
  let y = 0;

  const render = () => {
    media.style.setProperty("--hero-shift-x", `${x}px`);
    media.style.setProperty("--hero-shift-y", `${y}px`);
    frame = undefined;
  };

  window.addEventListener("pointermove", (event) => {
    x = (event.clientX / window.innerWidth - 0.5) * 18;
    y = (event.clientY / window.innerHeight - 0.5) * 18;

    if (!frame) {
      frame = window.requestAnimationFrame(render);
    }
  });
}
