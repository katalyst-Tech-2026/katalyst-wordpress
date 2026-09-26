<?php
/**
 * Editable insights heading with the latest posts.
 *
 * @package CustomTheme
 */
?>
<!-- wp:group {"tagName":"section","align":"full","className":"katalyst-page-section katalyst-reference-section katalyst-insights-section","metadata":{"name":"Recent insights"},"templateLock":"contentOnly","lock":{"move":true,"remove":true},"layout":{"type":"default"}} -->
<section class="wp-block-group alignfull katalyst-page-section katalyst-reference-section katalyst-insights-section">
	<!-- wp:group {"className":"katalyst-shell","layout":{"type":"default"}} -->
	<div class="wp-block-group katalyst-shell">
		<?php
		get_template_part(
			'template-parts/blocks/section-heading',
			null,
			array(
				'marker'       => $args['marker'] ?? 'I/05',
				'title'        => $args['title'] ?? __( 'Recent insights', 'custom-theme' ),
				'title_url'    => $args['title_url'] ?? home_url( '/insights/' ),
				'action_url'   => home_url( '/insights/' ),
				'action_label' => __( 'News overview', 'custom-theme' ),
			)
		);
		?>
		<!-- wp:custom-theme/insights-grid /-->
	</div>
	<!-- /wp:group -->
</section>
<!-- /wp:group -->
