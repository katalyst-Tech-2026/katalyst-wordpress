<?php
/**
 * Title: Services grid
 * Slug: custom-theme/services-grid
 * Categories: custom-theme-sections
 * Description: Four connected service pillars for a technology agency.
 * Viewport Width: 1440
 *
 * @package CustomTheme
 */

?>
<!-- wp:group {"align":"wide","style":{"spacing":{"padding":{"top":"var:preset|spacing|70","bottom":"var:preset|spacing|70"}}},"layout":{"type":"constrained"}} -->
<div class="wp-block-group alignwide" style="padding-top:var(--wp--preset--spacing--70);padding-bottom:var(--wp--preset--spacing--70)">
	<!-- wp:group {"align":"wide","layout":{"type":"flex","flexWrap":"wrap","justifyContent":"space-between","verticalAlignment":"bottom"}} -->
	<div class="wp-block-group alignwide">
		<!-- wp:group {"layout":{"type":"constrained"},"style":{"layout":{"selfStretch":"fit","flexSize":"60%"}}} -->
		<div class="wp-block-group">
			<!-- wp:paragraph {"className":"katalyst-eyebrow"} -->
			<p class="katalyst-eyebrow"><?php esc_html_e( 'What we do', 'custom-theme' ); ?></p>
			<!-- /wp:paragraph -->
			<!-- wp:heading {"level":2,"fontSize":"heading-2","style":{"spacing":{"margin":{"top":"var:preset|spacing|30"}}}} -->
			<h2 class="wp-block-heading has-heading-2-font-size" style="margin-top:var(--wp--preset--spacing--30)"><?php esc_html_e( 'The capabilities to turn momentum into growth.', 'custom-theme' ); ?></h2>
			<!-- /wp:heading -->
		</div>
		<!-- /wp:group -->
	</div>
	<!-- /wp:group -->

	<!-- wp:columns {"align":"wide","style":{"spacing":{"margin":{"top":"var:preset|spacing|60"},"blockGap":{"left":"var:preset|spacing|40"}}}} -->
	<div class="wp-block-columns alignwide" style="margin-top:var(--wp--preset--spacing--60)">
		<!-- wp:column -->
		<div class="wp-block-column">
			<!-- wp:group {"className":"katalyst-service-card","layout":{"type":"constrained"}} -->
			<div class="wp-block-group katalyst-service-card">
				<!-- wp:paragraph {"className":"katalyst-service-number"} --><p class="katalyst-service-number">01</p><!-- /wp:paragraph -->
				<!-- wp:heading {"level":3,"style":{"typography":{"fontSize":"1.5rem"}}} --><h3 class="wp-block-heading" style="font-size:1.5rem"><?php esc_html_e( 'Strategy & consulting', 'custom-theme' ); ?></h3><!-- /wp:heading -->
				<!-- wp:paragraph {"textColor":"muted"} --><p class="has-muted-color has-text-color"><?php esc_html_e( 'Clear priorities, practical roadmaps and confident technology decisions.', 'custom-theme' ); ?></p><!-- /wp:paragraph -->
			</div>
			<!-- /wp:group -->
		</div>
		<!-- /wp:column -->

		<!-- wp:column -->
		<div class="wp-block-column">
			<!-- wp:group {"className":"katalyst-service-card","layout":{"type":"constrained"}} -->
			<div class="wp-block-group katalyst-service-card">
				<!-- wp:paragraph {"className":"katalyst-service-number"} --><p class="katalyst-service-number">02</p><!-- /wp:paragraph -->
				<!-- wp:heading {"level":3,"style":{"typography":{"fontSize":"1.5rem"}}} --><h3 class="wp-block-heading" style="font-size:1.5rem"><?php esc_html_e( 'Brand & experience', 'custom-theme' ); ?></h3><!-- /wp:heading -->
				<!-- wp:paragraph {"textColor":"muted"} --><p class="has-muted-color has-text-color"><?php esc_html_e( 'Distinct identities and intuitive experiences that people remember.', 'custom-theme' ); ?></p><!-- /wp:paragraph -->
			</div>
			<!-- /wp:group -->
		</div>
		<!-- /wp:column -->
	</div>
	<!-- /wp:columns -->

	<!-- wp:columns {"align":"wide","style":{"spacing":{"blockGap":{"left":"var:preset|spacing|40"}}}} -->
	<div class="wp-block-columns alignwide">
		<!-- wp:column -->
		<div class="wp-block-column">
			<!-- wp:group {"className":"katalyst-service-card","layout":{"type":"constrained"}} -->
			<div class="wp-block-group katalyst-service-card">
				<!-- wp:paragraph {"className":"katalyst-service-number"} --><p class="katalyst-service-number">03</p><!-- /wp:paragraph -->
				<!-- wp:heading {"level":3,"style":{"typography":{"fontSize":"1.5rem"}}} --><h3 class="wp-block-heading" style="font-size:1.5rem"><?php esc_html_e( 'Web & product development', 'custom-theme' ); ?></h3><!-- /wp:heading -->
				<!-- wp:paragraph {"textColor":"muted"} --><p class="has-muted-color has-text-color"><?php esc_html_e( 'Fast, reliable websites and digital products built for real business goals.', 'custom-theme' ); ?></p><!-- /wp:paragraph -->
			</div>
			<!-- /wp:group -->
		</div>
		<!-- /wp:column -->

		<!-- wp:column -->
		<div class="wp-block-column">
			<!-- wp:group {"className":"katalyst-service-card","layout":{"type":"constrained"}} -->
			<div class="wp-block-group katalyst-service-card">
				<!-- wp:paragraph {"className":"katalyst-service-number"} --><p class="katalyst-service-number">04</p><!-- /wp:paragraph -->
				<!-- wp:heading {"level":3,"style":{"typography":{"fontSize":"1.5rem"}}} --><h3 class="wp-block-heading" style="font-size:1.5rem"><?php esc_html_e( 'Growth & support', 'custom-theme' ); ?></h3><!-- /wp:heading -->
				<!-- wp:paragraph {"textColor":"muted"} --><p class="has-muted-color has-text-color"><?php esc_html_e( 'Continuous improvement, technical support and insight after launch.', 'custom-theme' ); ?></p><!-- /wp:paragraph -->
			</div>
			<!-- /wp:group -->
		</div>
		<!-- /wp:column -->
	</div>
	<!-- /wp:columns -->
</div>
<!-- /wp:group -->
