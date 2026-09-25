(function () {
  "use strict";

  const requiredPlanKeys = [
    "goals",
    "recommendedApproach",
    "priorities",
    "considerations",
    "nextSteps",
    "assumptions",
  ];

  function dispatchFieldEvent(field, eventName) {
    field.dispatchEvent(new Event(eventName, { bubbles: true }));
  }

  function resetTurnstile(element) {
    if (!window.turnstile || typeof window.turnstile.reset !== "function") {
      return;
    }

    window.turnstile.reset(element);
  }

  function initializePlanner(root) {
    if (root.dataset.submitted === "true") {
      const success = root.querySelector('[data-submitted="true"]');
      if (success) {
        success.scrollIntoView({ block: "start" });
      }
      return;
    }

    const endpoint = root.dataset.endpoint;
    const questionsPanel = root.querySelector("[data-planner-questions-panel]");
    const form = root.querySelector("[data-planner-form]");
    const steps = Array.from(root.querySelectorAll("[data-planner-step]"));
    const backButton = root.querySelector("[data-planner-back]");
    const nextButton = root.querySelector("[data-planner-next]");
    const generateButton = root.querySelector("[data-planner-generate]");
    const generateLabel = root.querySelector("[data-generate-label]");
    const generatingLabel = root.querySelector("[data-generating-label]");
    const progressCurrent = root.querySelector("[data-step-current]");
    const progressTotal = root.querySelector("[data-step-total]");
    const progressBar = root.querySelector("[data-progress-bar]");
    const review = root.querySelector("[data-planner-review]");
    const error = root.querySelector("[data-planner-error]");
    const result = root.querySelector("[data-planner-result]");
    const generatedPlan = root.querySelector("[data-generated-plan]");
    const summary = root.querySelector("[data-plan-summary]");
    const reviseButton = root.querySelector("[data-planner-revise]");
    const enquiry = root.querySelector("[data-katalyst-enquiry-form]");
    const plannerTurnstile = root.querySelector("[data-planner-turnstile]");

    if (
      !endpoint ||
      !questionsPanel ||
      !form ||
      steps.length === 0 ||
      !backButton ||
      !nextButton ||
      !generateButton ||
      !result ||
      !enquiry
    ) {
      return;
    }

    let currentStep = 0;
    let busy = false;

    function showError(message) {
      error.textContent = message;
      error.hidden = false;
      error.focus();
    }

    function clearError() {
      error.textContent = "";
      error.hidden = true;
    }

    function renderStep() {
      steps.forEach((step, index) => {
        step.hidden = index !== currentStep;
      });
      backButton.hidden = currentStep === 0;
      nextButton.hidden = currentStep === steps.length - 1;
      generateButton.hidden = currentStep !== steps.length - 1;
      progressCurrent.textContent = String(currentStep + 1);
      progressTotal.textContent = String(steps.length);
      progressBar.style.width = `${((currentStep + 1) / steps.length) * 100}%`;

      if (currentStep === steps.length - 1) {
        renderReview();
      }

      const legend = steps[currentStep].querySelector("legend");
      if (legend && currentStep > 0) {
        legend.focus({ preventScroll: true });
      }
    }

    function currentStepIsValid() {
      const fields = Array.from(
        steps[currentStep].querySelectorAll("input, select, textarea"),
      ).filter((field) => field.name !== "website");

      for (const field of fields) {
        if (!field.checkValidity()) {
          field.reportValidity();
          field.focus();
          return false;
        }
      }

      return true;
    }

    function answerFields() {
      return Array.from(
        form.querySelectorAll(
          "select[name], textarea[name], input[name]:not([name='website']):not([name='cf-turnstile-response'])",
        ),
      );
    }

    function fieldLabel(field) {
      const label = form.querySelector(`label[for="${CSS.escape(field.id)}"]`);
      return label ? label.textContent.trim() : field.name;
    }

    function fieldValue(field) {
      if (field instanceof HTMLSelectElement) {
        return field.selectedOptions[0]?.textContent.trim() || "";
      }

      return field.value.trim() || "Not provided";
    }

    function renderReview() {
      review.replaceChildren();

      for (const field of answerFields()) {
        const group = document.createElement("div");
        const term = document.createElement("dt");
        const description = document.createElement("dd");
        term.textContent = fieldLabel(field);
        description.textContent = fieldValue(field);
        group.append(term, description);
        review.append(group);
      }
    }

    function plannerPayload() {
      const data = new FormData(form);
      const token =
        plannerTurnstile?.querySelector(
          'input[name="cf-turnstile-response"]',
        )?.value || "";

      return {
        projectType: String(data.get("projectType") || ""),
        challenge: String(data.get("challenge") || ""),
        audience: String(data.get("audience") || ""),
        outcomes: String(data.get("outcomes") || ""),
        existingSetup: String(data.get("existingSetup") || ""),
        features: String(data.get("features") || ""),
        budget: String(data.get("budget") || ""),
        timeline: String(data.get("timeline") || ""),
        constraints: String(data.get("constraints") || ""),
        website: String(data.get("website") || ""),
        turnstileToken: token,
      };
    }

    function validPlan(plan) {
      return (
        plan &&
        typeof plan === "object" &&
        typeof plan.summary === "string" &&
        requiredPlanKeys.every((key) => Array.isArray(plan[key]))
      );
    }

    function renderList(key, items) {
      const section = root.querySelector(`[data-plan-section="${key}"]`);
      const list = root.querySelector(`[data-plan-list="${key}"]`);

      if (!section || !list) {
        return;
      }

      list.replaceChildren();
      section.hidden = items.length === 0;

      for (const item of items) {
        const listItem = document.createElement("li");
        listItem.textContent = item;
        list.append(listItem);
      }
    }

    function briefText(plan) {
      const labels = {
        goals: "Goals",
        recommendedApproach: "Recommended approach",
        priorities: "Priorities",
        considerations: "Considerations",
        nextSteps: "Suggested next steps",
        assumptions: "Assumptions to verify",
      };
      const lines = ["AI-assisted project brief", "", "Summary", plan.summary];

      for (const key of requiredPlanKeys) {
        if (plan[key].length === 0) {
          continue;
        }

        lines.push("", labels[key]);
        lines.push(...plan[key].map((item) => `- ${item}`));
      }

      lines.push(
        "",
        "This brief is a planning aid. Scope, feasibility, timing, and cost still need to be validated with Katalyst.",
      );

      return lines.join("\n").slice(0, 5000);
    }

    function populateEnquiry(plan) {
      const message = enquiry.querySelector(
        '[name="katalyst_enquiry_message"]',
      );
      const service = enquiry.querySelector(
        '[name="katalyst_enquiry_service"]',
      );
      const budget = enquiry.querySelector(
        '[name="katalyst_enquiry_budget"]',
      );
      const timeline = enquiry.querySelector(
        '[name="katalyst_enquiry_timeline"]',
      );
      const data = new FormData(form);

      if (message) {
        message.value = briefText(plan);
        dispatchFieldEvent(message, "input");
      }

      for (const [field, source] of [
        [service, "projectType"],
        [budget, "budget"],
        [timeline, "timeline"],
      ]) {
        if (field) {
          field.value = String(data.get(source) || "");
          dispatchFieldEvent(field, "change");
        }
      }
    }

    function showPlan(plan) {
      summary.textContent = plan.summary;

      for (const key of requiredPlanKeys) {
        renderList(key, plan[key]);
      }

      populateEnquiry(plan);
      questionsPanel.hidden = true;
      result.hidden = false;
      generatedPlan.hidden = false;
      generatedPlan.querySelector("h2")?.focus({ preventScroll: true });
      result.scrollIntoView({ behavior: "smooth", block: "start" });
    }

    function setBusy(isBusy) {
      busy = isBusy;
      backButton.disabled = isBusy;
      nextButton.disabled = isBusy;
      generateButton.disabled = isBusy;
      generateLabel.hidden = isBusy;
      generatingLabel.hidden = !isBusy;
      form.setAttribute("aria-busy", isBusy ? "true" : "false");
    }

    async function generatePlan(event) {
      event.preventDefault();
      clearError();

      if (busy || !currentStepIsValid()) {
        return;
      }

      const payload = plannerPayload();

      if (!payload.turnstileToken) {
        showError("Complete the spam-protection check before creating your brief.");
        return;
      }

      setBusy(true);

      try {
        const response = await fetch(endpoint, {
          method: "POST",
          credentials: "same-origin",
          headers: {
            Accept: "application/json",
            "Content-Type": "application/json",
          },
          body: JSON.stringify(payload),
        });
        const responseBody = await response.json();

        if (!response.ok) {
          throw new Error(
            responseBody?.message ||
              "The project brief could not be created. Try again.",
          );
        }

        if (!validPlan(responseBody.plan)) {
          throw new Error(
            "The project planner returned an invalid brief. Try again.",
          );
        }

        showPlan(responseBody.plan);
      } catch (requestError) {
        showError(
          requestError instanceof Error
            ? requestError.message
            : "The project brief could not be created. Try again.",
        );
        resetTurnstile(plannerTurnstile);
      } finally {
        setBusy(false);
      }
    }

    nextButton.addEventListener("click", function () {
      clearError();

      if (!currentStepIsValid()) {
        return;
      }

      currentStep = Math.min(currentStep + 1, steps.length - 1);
      renderStep();
    });

    backButton.addEventListener("click", function () {
      clearError();
      currentStep = Math.max(currentStep - 1, 0);
      renderStep();
    });

    reviseButton?.addEventListener("click", function () {
      clearError();
      result.hidden = true;
      questionsPanel.hidden = false;
      currentStep = steps.length - 1;
      resetTurnstile(plannerTurnstile);
      renderStep();
      questionsPanel.scrollIntoView({ behavior: "smooth", block: "start" });
    });

    form.addEventListener("submit", generatePlan);

    if (enquiry.dataset.hasErrors === "true") {
      questionsPanel.hidden = true;
      result.hidden = false;
      generatedPlan.hidden = true;
      enquiry.querySelector('[role="alert"]')?.focus();
      return;
    }

    renderStep();
  }

  document
    .querySelectorAll("[data-project-planner]")
    .forEach(initializePlanner);
})();
