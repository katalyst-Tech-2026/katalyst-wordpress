(function (wp, settings) {
  "use strict";

  if (
    !wp ||
    !settings ||
    !wp.plugins ||
    !wp.editPost ||
    !wp.editPost.PluginSidebar
  ) {
    return;
  }

  const { __ } = wp.i18n;
  const { createElement: el, Fragment, RawHTML, useState } = wp.element;
  const {
    Button,
    Notice,
    PanelBody,
    SelectControl,
    Spinner,
    TextareaControl,
  } = wp.components;
  const { PluginSidebar, PluginSidebarMoreMenuItem } = wp.editPost;
  const { useDispatch, useSelect } = wp.data;

  const actionOptions = [
    {
      label: __("Write a complete draft", "katalyst-ai"),
      value: "draft",
    },
    {
      label: __("Create an outline", "katalyst-ai"),
      value: "outline",
    },
    {
      label: __("Improve the current draft", "katalyst-ai"),
      value: "improve",
    },
  ];

  function AssistantSidebar() {
    const [action, setAction] = useState("draft");
    const [instructions, setInstructions] = useState("");
    const [suggestion, setSuggestion] = useState("");
    const [usage, setUsage] = useState(null);
    const [error, setError] = useState("");
    const [notice, setNotice] = useState("");
    const [isGenerating, setIsGenerating] = useState(false);
    const editor = useSelect((select) => {
      const store = select("core/editor");

      return {
        content:
          typeof store.getEditedPostContent === "function"
            ? store.getEditedPostContent()
            : store.getEditedPostAttribute("content") || "",
        postId: store.getCurrentPostId(),
        postType: store.getCurrentPostType(),
        title: store.getEditedPostAttribute("title") || "",
      };
    }, []);
    const { editPost } = useDispatch("core/editor");

    const canGenerate =
      settings.configured &&
      !isGenerating &&
      (editor.title.trim() ||
        instructions.trim() ||
        editor.content.trim()) &&
      (action !== "improve" || editor.content.trim());

    async function generate() {
      setError("");
      setNotice("");
      setSuggestion("");
      setUsage(null);
      setIsGenerating(true);

      try {
        const result = await wp.apiFetch({
          path: settings.path,
          method: "POST",
          data: {
            action,
            title: editor.title,
            instructions,
            content: editor.content,
            postId: editor.postId,
            postType: editor.postType,
          },
        });

        if (!result || typeof result.html !== "string" || !result.html.trim()) {
          throw new Error(
            __("The assistant returned an empty suggestion.", "katalyst-ai"),
          );
        }

        setSuggestion(result.html);
        setUsage(result.usage || null);
      } catch (requestError) {
        setError(
          requestError && requestError.message
            ? requestError.message
            : __("The writing request failed.", "katalyst-ai"),
        );
      } finally {
        setIsGenerating(false);
      }
    }

    function applySuggestion(mode) {
      setError("");
      setNotice("");

      if (!suggestion) {
        return;
      }

      if (
        mode === "replace" &&
        editor.content.trim() &&
        !window.confirm(
          __(
            "Replace the current draft with this suggestion? You can undo the change in the editor.",
            "katalyst-ai",
          ),
        )
      ) {
        return;
      }

      const blocks = wp.blocks.rawHandler({ HTML: suggestion });

      if (!blocks.length) {
        setError(
          __("The suggestion could not be converted into blocks.", "katalyst-ai"),
        );
        return;
      }

      const generatedContent = wp.blocks.serialize(blocks);
      const nextContent =
        mode === "replace"
          ? generatedContent
          : [editor.content.trim(), generatedContent]
              .filter(Boolean)
              .join("\n\n");

      editPost({ content: nextContent });
      setNotice(
        mode === "replace"
          ? __("Suggestion replaced the draft. Review it before publishing.", "katalyst-ai")
          : __("Suggestion added to the draft. Review it before publishing.", "katalyst-ai"),
      );
    }

    const tokenCount =
      usage &&
      (usage.total_tokens ||
        (usage.input_tokens || 0) + (usage.output_tokens || 0) ||
        (usage.prompt_tokens || 0) + (usage.completion_tokens || 0));

    return el(
      "div",
      { className: "katalyst-ai-sidebar" },
      !settings.configured &&
        el(
          Notice,
          { status: "warning", isDismissible: false },
          __(
            "The Cloudflare Worker URL and token must be configured on the server before this assistant can generate content.",
            "katalyst-ai",
          ),
        ),
      el(
        PanelBody,
        {
          title: __("Writing request", "katalyst-ai"),
          initialOpen: true,
        },
        el(SelectControl, {
          label: __("Action", "katalyst-ai"),
          value: action,
          options: actionOptions,
          onChange: setAction,
          disabled: isGenerating,
        }),
        el(TextareaControl, {
          label: __("Instructions", "katalyst-ai"),
          help: __(
            "Describe the audience, purpose, key points, tone, and any facts the assistant must preserve.",
            "katalyst-ai",
          ),
          value: instructions,
          rows: 7,
          onChange: setInstructions,
          disabled: isGenerating,
        }),
        action === "improve" &&
          !editor.content.trim() &&
          el(
            Notice,
            { status: "info", isDismissible: false },
            __("Add some draft content before using Improve.", "katalyst-ai"),
          ),
        error &&
          el(
            Notice,
            {
              status: "error",
              isDismissible: true,
              onRemove: function () {
                setError("");
              },
            },
            error,
          ),
        notice &&
          el(
            Notice,
            {
              status: "success",
              isDismissible: true,
              onRemove: function () {
                setNotice("");
              },
            },
            notice,
          ),
        el(
          Button,
          {
            variant: "primary",
            onClick: generate,
            disabled: !canGenerate,
            className: "katalyst-ai-generate",
          },
          isGenerating &&
            el(Spinner, {
              className: "katalyst-ai-spinner",
            }),
          isGenerating
            ? __("Generating…", "katalyst-ai")
            : __("Generate suggestion", "katalyst-ai"),
        ),
      ),
      suggestion &&
        el(
          PanelBody,
          {
            title: __("Suggestion preview", "katalyst-ai"),
            initialOpen: true,
          },
          el(
            "div",
            {
              className: "katalyst-ai-preview",
              tabIndex: 0,
            },
            el(RawHTML, null, suggestion),
          ),
          tokenCount
            ? el(
                "p",
                { className: "katalyst-ai-usage" },
                __("%d model tokens used", "katalyst-ai").replace(
                  "%d",
                  tokenCount,
                ),
              )
            : null,
          el(
            "div",
            { className: "katalyst-ai-actions" },
            el(
              Button,
              {
                variant: "primary",
                onClick: function () {
                  applySuggestion("append");
                },
              },
              __("Add to draft", "katalyst-ai"),
            ),
            el(
              Button,
              {
                variant: "secondary",
                isDestructive: true,
                onClick: function () {
                  applySuggestion("replace");
                },
              },
              __("Replace draft", "katalyst-ai"),
            ),
          ),
        ),
      el(
        "p",
        { className: "katalyst-ai-privacy" },
        __(
          "AI output is a suggestion. Review every claim before publishing. The current title, instructions, and draft text are sent to Cloudflare for generation.",
          "katalyst-ai",
        ),
      ),
    );
  }

  function AssistantPlugin() {
    return el(
      Fragment,
      null,
      PluginSidebarMoreMenuItem
        ? el(
            PluginSidebarMoreMenuItem,
            {
              target: "katalyst-ai-sidebar",
              icon: "edit-page",
            },
            __("Katalyst AI", "katalyst-ai"),
          )
        : null,
      el(
        PluginSidebar,
        {
          name: "katalyst-ai-sidebar",
          title: __("Katalyst AI", "katalyst-ai"),
          icon: "edit-page",
        },
        el(AssistantSidebar),
      ),
    );
  }

  wp.plugins.registerPlugin("katalyst-ai", {
    render: AssistantPlugin,
    icon: "edit-page",
  });
})(window.wp, window.katalystAiEditorSettings);
