const SECTION_SELECTOR = ".katalyst-gravity-cta";
const OBJECTS_SELECTOR = ".katalyst-gravity-cta__objects";
const OBJECT_SELECTOR = ".katalyst-gravity-cta__object";
const SCRAMBLE_SELECTOR = ".katalyst-gravity-cta__eyebrow a";
const SCRAMBLE_CHARACTERS = "ABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789";

let matterPromise;

function clamp(value, minimum, maximum) {
  return Math.max(minimum, Math.min(maximum, value));
}

function loadMatter() {
  matterPromise ??= import("matter-js");
  return matterPromise;
}

function initScramble(link) {
  const originalText = link.textContent;
  let timer;

  link.addEventListener("mouseenter", () => {
    if (timer) {
      return;
    }

    let progress = 0;

    timer = window.setInterval(() => {
      link.textContent = [...originalText]
        .map((character, index) => {
          if (character === " " || character === "[" || character === "]" || index < progress) {
            return character;
          }

          return SCRAMBLE_CHARACTERS[
            Math.floor(Math.random() * SCRAMBLE_CHARACTERS.length)
          ];
        })
        .join("");

      progress += 0.35;

      if (progress >= originalText.length) {
        window.clearInterval(timer);
        timer = undefined;
        link.textContent = originalText;
      }
    }, 35);
  });
}

function createGravityScene(section, matterModule) {
  const Matter = matterModule.default ?? matterModule;
  const {
    Bodies,
    Body,
    Composite,
    Engine,
    Events,
    Mouse,
    MouseConstraint,
    Runner,
    Sleeping,
  } = Matter;
  const objectsContainer = section.querySelector(OBJECTS_SELECTOR);
  const objects = [...section.querySelectorAll(OBJECT_SELECTOR)];

  if (
    !objectsContainer ||
    objects.length === 0 ||
    !Bodies ||
    !Body ||
    !Composite ||
    !Engine ||
    !Events ||
    !Mouse ||
    !MouseConstraint ||
    !Runner ||
    !Sleeping
  ) {
    throw new Error("Matter.js or the gravity CTA markup is incomplete.");
  }

  section.classList.add("has-gravity-physics");

  const engine = Engine.create({ enableSleeping: true });
  const runner = Runner.create();
  const objectRecords = [];
  let bounds = [];
  let ceilingEnabled = false;
  let draggedBody;
  let draggedBodyInertia;
  let mouse;
  let mouseConstraint;
  let animationFrame;
  let resizeFrame;

  engine.gravity.x = 0;
  engine.gravity.y = 1;
  engine.constraintIterations = 10;
  engine.positionIterations = 16;
  engine.velocityIterations = 12;

  const measureContainer = () => {
    const rect = objectsContainer.getBoundingClientRect();

    return {
      width: Math.max(1, rect.width),
      height: Math.max(1, rect.height),
    };
  };

  const createBounds = ({ width, height }) => {
    const thickness = 120;
    const nextBounds = [
      Bodies.rectangle(width / 2, height + thickness / 2, width + thickness * 2, thickness, {
        isStatic: true,
      }),
      Bodies.rectangle(-thickness / 2, height / 2, thickness, height + thickness * 2, {
        isStatic: true,
      }),
      Bodies.rectangle(width + thickness / 2, height / 2, thickness, height + thickness * 2, {
        isStatic: true,
      }),
    ];

    if (ceilingEnabled) {
      nextBounds.push(
        Bodies.rectangle(width / 2, -thickness / 2, width + thickness * 2, thickness, {
          isStatic: true,
        }),
      );
    }

    return nextBounds;
  };

  const removeBounds = () => {
    bounds.forEach((bound) => Composite.remove(engine.world, bound));
  };

  let dimensions = measureContainer();
  bounds = createBounds(dimensions);
  Composite.add(engine.world, bounds);

  objects.forEach((element, index) => {
    const width = Math.max(1, element.offsetWidth);
    const height = Math.max(1, element.offsetHeight);
    const horizontalSpace = Math.max(0, dimensions.width - width);
    const body = Bodies.rectangle(
      width / 2 + Math.random() * horizontalSpace,
      -100 - index * 82,
      width,
      height,
      {
        chamfer: { radius: Math.min(5, height / 4) },
        density: 0.002,
        friction: 0.18,
        frictionAir: 0.018,
        frictionStatic: 0.4,
        restitution: 0.42,
      },
    );

    Body.setAngle(body, (Math.random() - 0.5) * Math.PI);
    Body.setAngularVelocity(body, (Math.random() - 0.5) * 0.025);
    objectRecords.push({ body, element, width, height });
    Composite.add(engine.world, body);
  });

  const bodyElements = new Map(
    objectRecords.map(({ body, element }) => [body.id, element]),
  );

  const releaseDraggedBody = () => {
    if (mouseConstraint) {
      mouseConstraint.constraint.bodyB = null;
      mouseConstraint.constraint.pointB = null;
    }

    if (mouse) {
      mouse.button = -1;
    }

    if (!draggedBody) {
      return;
    }

    bodyElements.get(draggedBody.id)?.classList.remove("is-dragging");
    Body.setInertia(draggedBody, draggedBodyInertia ?? draggedBody.inertia);
    Sleeping.set(draggedBody, false);
    draggedBody = undefined;
    draggedBodyInertia = undefined;
  };

  const maybeEnableCeiling = () => {
    const allObjectsAreInside = objectRecords.every(
      ({ body, height }) => body.position.y - height / 2 >= 0,
    );

    if (ceilingEnabled || !allObjectsAreInside) {
      return;
    }

    removeBounds();
    ceilingEnabled = true;
    bounds = createBounds(dimensions);
    Composite.add(engine.world, bounds);
    Events.off(engine, "afterUpdate", maybeEnableCeiling);
  };

  Events.on(engine, "afterUpdate", maybeEnableCeiling);

  if (window.matchMedia("(pointer: fine)").matches) {
    mouse = Mouse.create(objectsContainer);
    objectsContainer.removeEventListener("wheel", mouse.mousewheel);
    objectsContainer.removeEventListener("mousewheel", mouse.mousewheel);
    objectsContainer.removeEventListener("DOMMouseScroll", mouse.mousewheel);
    objectsContainer.removeEventListener("touchstart", mouse.mousedown);
    objectsContainer.removeEventListener("touchmove", mouse.mousemove);
    objectsContainer.removeEventListener("touchend", mouse.mouseup);

    mouseConstraint = MouseConstraint.create(engine, {
      mouse,
      constraint: {
        stiffness: 0.6,
        render: { visible: false },
      },
    });

    Events.on(mouseConstraint, "startdrag", ({ body }) => {
      draggedBody = body;
      draggedBodyInertia = body.inertia;
      Body.setInertia(body, Number.POSITIVE_INFINITY);
      Body.setVelocity(body, { x: 0, y: 0 });
      Body.setAngularVelocity(body, 0);
      bodyElements.get(body.id)?.classList.add("is-dragging");
    });

    Events.on(mouseConstraint, "enddrag", releaseDraggedBody);

    Events.on(engine, "beforeUpdate", () => {
      if (!draggedBody) {
        return;
      }

      const record = objectRecords.find(({ body }) => body === draggedBody);

      if (!record) {
        return;
      }

      Body.setPosition(draggedBody, {
        x: clamp(
          draggedBody.position.x,
          record.width / 2,
          dimensions.width - record.width / 2,
        ),
        y: clamp(
          draggedBody.position.y,
          record.height / 2,
          dimensions.height - record.height / 2,
        ),
      });
      Body.setVelocity(draggedBody, {
        x: clamp(draggedBody.velocity.x, -20, 20),
        y: clamp(draggedBody.velocity.y, -20, 20),
      });
    });

    Composite.add(engine.world, mouseConstraint);
    section.classList.add("is-gravity-draggable");
    objectsContainer.addEventListener("mouseleave", releaseDraggedBody);
    window.addEventListener("mouseup", releaseDraggedBody);
    window.addEventListener("blur", releaseDraggedBody);
  }

  const syncElements = () => {
    objectRecords.forEach(({ body, element, width, height }) => {
      const x = body.position.x - width / 2;
      const y = body.position.y - height / 2;

      element.style.transform = `translate3d(${x}px, ${y}px, 0) rotate(${body.angle}rad)`;
    });

    animationFrame = window.requestAnimationFrame(syncElements);
  };

  const resizeScene = () => {
    const nextDimensions = measureContainer();

    if (
      nextDimensions.width === dimensions.width &&
      nextDimensions.height === dimensions.height
    ) {
      return;
    }

    removeBounds();
    dimensions = nextDimensions;
    bounds = createBounds(dimensions);
    Composite.add(engine.world, bounds);

    objectRecords.forEach((record) => {
      const nextWidth = Math.max(1, record.element.offsetWidth);
      const nextHeight = Math.max(1, record.element.offsetHeight);

      if (nextWidth !== record.width || nextHeight !== record.height) {
        Body.scale(record.body, nextWidth / record.width, nextHeight / record.height);
        record.width = nextWidth;
        record.height = nextHeight;
      }

      Body.setPosition(record.body, {
        x: clamp(
          record.body.position.x,
          record.width / 2,
          dimensions.width - record.width / 2,
        ),
        y: Math.min(record.body.position.y, dimensions.height - record.height / 2),
      });
      Sleeping.set(record.body, false);
    });
  };

  const requestResize = () => {
    window.cancelAnimationFrame(resizeFrame);
    resizeFrame = window.requestAnimationFrame(resizeScene);
  };

  const resizeObserver =
    "ResizeObserver" in window ? new ResizeObserver(requestResize) : undefined;

  if (resizeObserver) {
    resizeObserver.observe(objectsContainer);
  } else {
    window.addEventListener("resize", requestResize);
  }

  const handlePageHide = (event) => {
    if (!event.persisted) {
      cleanup();
    }
  };

  const cleanup = () => {
    window.cancelAnimationFrame(animationFrame);
    window.cancelAnimationFrame(resizeFrame);
    resizeObserver?.disconnect();
    window.removeEventListener("resize", requestResize);
    window.removeEventListener("pagehide", handlePageHide);
    objectsContainer.removeEventListener("mouseleave", releaseDraggedBody);
    window.removeEventListener("mouseup", releaseDraggedBody);
    window.removeEventListener("blur", releaseDraggedBody);
    Events.off(engine, "afterUpdate", maybeEnableCeiling);
    releaseDraggedBody();
    Runner.stop(runner);

    if (mouse) {
      Mouse.clearSourceEvents(mouse);
    }

    Composite.clear(engine.world, false, true);
    Engine.clear(engine);
  };

  Runner.run(runner, engine);
  section.classList.add("is-gravity-active");
  syncElements();
  window.addEventListener("pagehide", handlePageHide);
}

async function activateSection(section) {
  if (section.dataset.gravityState) {
    return;
  }

  section.dataset.gravityState = "loading";
  section.classList.add("is-entered");

  try {
    const matterModule = await loadMatter();
    createGravityScene(section, matterModule);
    section.dataset.gravityState = "active";
  } catch (error) {
    section.dataset.gravityState = "error";
    section.classList.remove(
      "has-gravity-physics",
      "is-gravity-active",
      "is-gravity-draggable",
    );
    section.classList.add("is-gravity-static");
    section.querySelectorAll(OBJECT_SELECTOR).forEach((object) => {
      object.style.removeProperty("transform");
    });
    console.error("Unable to initialize the gravity call to action.", error);
  }
}

export function initGravityCtas() {
  const sections = [...document.querySelectorAll(SECTION_SELECTOR)];
  const prefersReducedMotion = window.matchMedia(
    "(prefers-reduced-motion: reduce)",
  ).matches;

  if (sections.length === 0) {
    return;
  }

  if (prefersReducedMotion) {
    sections.forEach((section) => {
      section.dataset.gravityState = "static";
      section.classList.add("is-entered", "is-gravity-static");
    });
    return;
  }

  sections.forEach((section) => {
    const scrambleLink = section.querySelector(SCRAMBLE_SELECTOR);

    if (scrambleLink) {
      initScramble(scrambleLink);
    }
  });

  if (!("IntersectionObserver" in window)) {
    sections.forEach(activateSection);
    return;
  }

  const observer = new IntersectionObserver(
    (entries) => {
      entries.forEach((entry) => {
        if (!entry.isIntersecting) {
          return;
        }

        observer.unobserve(entry.target);
        activateSection(entry.target);
      });
    },
    {
      rootMargin: "0px 0px 15% 0px",
      threshold: 0.15,
    },
  );

  sections.forEach((section) => observer.observe(section));
}
