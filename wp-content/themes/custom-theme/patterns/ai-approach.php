<?php
/**
 * Title: Responsible AI approach
 * Slug: custom-theme/ai-approach
 * Categories: custom-theme-sections
 * Description: Editable responsible AI principles.
 * Viewport Width: 1440
 *
 * @package CustomTheme
 */
?>
<!-- wp:group {"tagName":"section","align":"full","className":"katalyst-page-section katalyst-reference-section katalyst-ai-section","anchor":"ai-approach","metadata":{"name":"Responsible AI"},"templateLock":"contentOnly","lock":{"move":true,"remove":true},"layout":{"type":"default"}} -->
<section class="wp-block-group alignfull katalyst-page-section katalyst-reference-section katalyst-ai-section" id="ai-approach">
	<!-- wp:group {"className":"katalyst-shell","layout":{"type":"default"}} -->
	<div class="wp-block-group katalyst-shell">
		<!-- wp:group {"className":"katalyst-ai-intro katalyst-block-reveal","layout":{"type":"default"}} -->
		<div class="wp-block-group katalyst-ai-intro katalyst-block-reveal">
			<!-- wp:paragraph {"className":"katalyst-section-marker"} --><p class="katalyst-section-marker">AI/05</p><!-- /wp:paragraph -->
			<!-- wp:paragraph --><p><?php esc_html_e( 'AI speeds up delivery. People stay accountable.', 'custom-theme' ); ?></p><!-- /wp:paragraph -->
		</div>
		<!-- /wp:group -->
		<!-- wp:group {"className":"katalyst-ai-grid","layout":{"type":"default"}} -->
		<div class="wp-block-group katalyst-ai-grid">
			<?php foreach ( custom_theme_ai_principles() as $principle ) : ?>
				<!-- wp:group {"tagName":"article","className":"katalyst-block-reveal","layout":{"type":"default"}} -->
				<article class="wp-block-group katalyst-block-reveal">
					<!-- wp:heading {"level":3} --><h3 class="wp-block-heading"><?php echo esc_html( $principle['title'] ); ?></h3><!-- /wp:heading -->
					<!-- wp:paragraph --><p><?php echo esc_html( $principle['copy'] ); ?></p><!-- /wp:paragraph -->
				</article>
				<!-- /wp:group -->
			<?php endforeach; ?>
		</div>
		<!-- /wp:group -->
	</div>
	<!-- /wp:group -->
</section>
<!-- /wp:group -->
