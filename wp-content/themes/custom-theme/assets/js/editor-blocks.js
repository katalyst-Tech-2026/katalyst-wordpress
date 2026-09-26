(function () {
  const { createElement: h } = wp.element;
  const { useBlockProps } = wp.blockEditor;
  const { Disabled, ExternalLink } = wp.components;
  const { ServerSideRender } = wp.serverSideRender;
  const { __ } = wp.i18n;

  for (const [slug, settings] of Object.entries(window.katalystLiveBlocks)) {
    const name = `custom-theme/${slug}`;

    wp.blocks.registerBlockType(name, {
      apiVersion: 3,
      title: settings.title,
      description: settings.description,
      icon: settings.icon,
      category: "widgets",
      attributes: settings.attributes ?? {},
      supports: { html: false, contentRole: true },
      edit({ attributes }) {
        return h(
          "div",
          useBlockProps({ className: "katalyst-live-block" }),
          h(
            "div",
            { className: "katalyst-live-block__notice" },
            h("strong", null, settings.title),
            h("p", null, settings.description),
            h(
              ExternalLink,
              { href: settings.manageUrl },
              __("Manage content", "custom-theme"),
            ),
          ),
          h(
            Disabled,
            null,
            h(ServerSideRender, {
              block: name,
              attributes,
              skipBlockSupportAttributes: true,
            }),
          ),
        );
      },
      save() {
        return null;
      },
    });
  }
})();
