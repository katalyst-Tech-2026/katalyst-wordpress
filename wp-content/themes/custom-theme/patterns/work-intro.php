<?php
/**
 * Title: Work introduction
 * Slug: custom-theme/work-intro
 * Categories: custom-theme-sections
 * Description: An honest work-page placeholder before case studies are published.
 * Viewport Width: 1440
 *
 * @package CustomTheme
 */

?>
<!-- wp:group {"align":"wide","style":{"spacing":{"padding":{"top":"var:preset|spacing|70","bottom":"var:preset|spacing|70"}}},"layout":{"type":"constrained"}} -->
<div class="wp-block-group alignwide" style="padding-top:var(--wp--preset--spacing--70);padding-bottom:var(--wp--preset--spacing--70)">
	<!-- wp:paragraph {"className":"katalyst-eyebrow"} --><p class="katalyst-eyebrow"><?php esc_html_e( 'Selected work', 'custom-theme' ); ?></p><!-- /wp:paragraph -->
	<!-- wp:heading {"level":2,"fontSize":"heading-2","style":{"spacing":{"margin":{"top":"var:preset|spacing|30"}}}} --><h2 class="wp-block-heading has-heading-2-font-size" style="margin-top:var(--wp--preset--spacing--30)"><?php esc_html_e( 'Case studies are being prepared.', 'custom-theme' ); ?></h2><!-- /wp:heading -->
	<!-- wp:paragraph {"textColor":"muted","fontSize":"lead","style":{"spacing":{"margin":{"top":"var:preset|spacing|40"}}}} --><p class="has-muted-color has-text-color has-lead-font-size" style="margin-top:var(--wp--preset--spacing--40)"><?php esc_html_e( 'We will publish the challenge, decisions and outcomes behind our work—not vague logos or invented numbers.', 'custom-theme' ); ?></p><!-- /wp:paragraph -->
</div>
<!-- /wp:group -->
