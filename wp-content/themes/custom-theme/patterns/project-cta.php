<?php
/**
 * Title: Start a project call to action
 * Slug: custom-theme/project-cta
 * Categories: custom-theme-sections
 * Description: A strong closing conversion section.
 * Viewport Width: 1440
 *
 * @package CustomTheme
 */

?>
<!-- wp:group {"align":"wide","style":{"spacing":{"padding":{"top":"var:preset|spacing|60","bottom":"var:preset|spacing|70"}}},"layout":{"type":"constrained"}} -->
<div class="wp-block-group alignwide" style="padding-top:var(--wp--preset--spacing--60);padding-bottom:var(--wp--preset--spacing--70)">
	<!-- wp:group {"className":"katalyst-cta","style":{"spacing":{"padding":{"top":"var:preset|spacing|60","right":"var:preset|spacing|60","bottom":"var:preset|spacing|60","left":"var:preset|spacing|60"}}},"layout":{"type":"constrained"}} -->
	<div class="wp-block-group katalyst-cta" style="padding-top:var(--wp--preset--spacing--60);padding-right:var(--wp--preset--spacing--60);padding-bottom:var(--wp--preset--spacing--60);padding-left:var(--wp--preset--spacing--60)">
		<!-- wp:paragraph {"style":{"typography":{"fontSize":"0.875rem","fontWeight":"700","letterSpacing":"0.18em","textTransform":"uppercase"}}} --><p style="font-size:0.875rem;font-weight:700;letter-spacing:0.18em;text-transform:uppercase"><?php esc_html_e( 'Ready when you are', 'custom-theme' ); ?></p><!-- /wp:paragraph -->
		<!-- wp:heading {"level":2,"fontSize":"heading-2","style":{"spacing":{"margin":{"top":"var:preset|spacing|30","bottom":"var:preset|spacing|50"}}}} --><h2 class="wp-block-heading has-heading-2-font-size" style="margin-top:var(--wp--preset--spacing--30);margin-bottom:var(--wp--preset--spacing--50)"><?php esc_html_e( 'Have an ambitious idea? Let’s turn it into momentum.', 'custom-theme' ); ?></h2><!-- /wp:heading -->
		<!-- wp:buttons -->
		<div class="wp-block-buttons"><!-- wp:button {"backgroundColor":"white","textColor":"ink"} --><div class="wp-block-button"><a class="wp-block-button__link has-ink-color has-white-background-color has-text-color has-background wp-element-button" href="<?php echo esc_url( home_url( '/contact/' ) ); ?>"><?php esc_html_e( 'Start a project', 'custom-theme' ); ?></a></div><!-- /wp:button --></div>
		<!-- /wp:buttons -->
	</div>
	<!-- /wp:group -->
</div>
<!-- /wp:group -->
