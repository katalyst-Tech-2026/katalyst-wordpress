<?php
/**
 * Title: Katalyst works page
 * Slug: custom-theme/work-page
 * Categories: custom-theme-pages
 * Description: Editable portfolio introduction with live projects and category filters.
 * Viewport Width: 1440
 *
 * @package CustomTheme
 */

get_template_part( 'template-parts/blocks/page-hero', null, array(
	'name'        => __( 'Portfolio introduction', 'custom-theme' ),
	'eyebrow'     => __( 'Portfolio', 'custom-theme' ),
	'title'       => __( 'Our works', 'custom-theme' ),
	'description' => __( 'A focused collection of identity, product, and digital experience work across different stages of growth.', 'custom-theme' ),
	'anchor'      => 'works',
) );
?>
<!-- wp:group {"tagName":"section","align":"full","className":"katalyst-page-section katalyst-reference-section katalyst-work-archive","anchor":"works","metadata":{"name":"Published projects"},"templateLock":"contentOnly","lock":{"move":true,"remove":true},"layout":{"type":"default"}} -->
<section class="wp-block-group alignfull katalyst-page-section katalyst-reference-section katalyst-work-archive" id="works">
	<!-- wp:group {"className":"katalyst-shell","layout":{"type":"default"}} -->
	<div class="wp-block-group katalyst-shell">
		<!-- wp:custom-theme/project-grid {"showFilters":true} /-->
	</div>
	<!-- /wp:group -->
</section>
<!-- /wp:group -->
<?php get_template_part( 'template-parts/blocks/cta' ); ?>
