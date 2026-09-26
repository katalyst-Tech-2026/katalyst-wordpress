<?php
/**
 * Editable services heading with a live service collection.
 *
 * @package CustomTheme
 */
?>
<!-- wp:group {"tagName":"section","align":"full","className":"katalyst-page-section katalyst-reference-section katalyst-services-section","anchor":"services","metadata":{"name":"Services"},"templateLock":"contentOnly","lock":{"move":true,"remove":true},"layout":{"type":"default"}} -->
<section class="wp-block-group alignfull katalyst-page-section katalyst-reference-section katalyst-services-section" id="services">
	<!-- wp:group {"className":"katalyst-shell","layout":{"type":"default"}} -->
	<div class="wp-block-group katalyst-shell">
		<?php
		get_template_part(
			'template-parts/blocks/section-heading',
			null,
			array(
				'marker'      => $args['marker'] ?? 'C/02',
				'title'       => $args['title'] ?? __( 'Our services', 'custom-theme' ),
				'description' => $args['description'] ?? __( 'Concrete capabilities for teams that need to plan, ship, and improve digital products without the usual handoff friction.', 'custom-theme' ),
			)
		);
		?>
		<!-- wp:custom-theme/service-directory /-->
	</div>
	<!-- /wp:group -->
</section>
<!-- /wp:group -->
