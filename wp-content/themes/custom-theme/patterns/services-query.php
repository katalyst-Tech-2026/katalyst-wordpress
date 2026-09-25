<?php
/**
 * Title: Services directory
 * Slug: custom-theme/services-query
 * Categories: custom-theme-sections
 * Description: A dynamic directory of published Katalyst services.
 * Viewport Width: 1440
 *
 * @package CustomTheme
 */

?>
<!-- wp:query {"queryId":7,"query":{"perPage":20,"pages":0,"offset":0,"postType":"service","order":"asc","orderBy":"menu_order","author":"","search":"","exclude":[],"sticky":"","inherit":false},"align":"wide","className":"katalyst-services-query"} -->
<div class="wp-block-query alignwide katalyst-services-query">
	<!-- wp:post-template {"layout":{"type":"grid","columnCount":2}} -->
		<!-- wp:group {"className":"katalyst-service-card","layout":{"type":"constrained"}} -->
		<div class="wp-block-group katalyst-service-card">
			<!-- wp:post-title {"isLink":true,"style":{"typography":{"fontSize":"1.5rem"}}} /-->
			<!-- wp:post-excerpt {"moreText":"","showMoreOnNewLine":false,"textColor":"muted"} /-->
			<!-- wp:post-terms {"term":"service_capability","separator":" ","className":"katalyst-service-capabilities"} /-->
			<!-- wp:read-more {"content":"View service","className":"katalyst-service-link"} /-->
		</div>
		<!-- /wp:group -->
	<!-- /wp:post-template -->

	<!-- wp:query-no-results -->
		<!-- wp:paragraph {"textColor":"muted"} -->
		<p class="has-muted-color has-text-color"><?php esc_html_e( 'No services have been published yet.', 'custom-theme' ); ?></p>
		<!-- /wp:paragraph -->
	<!-- /wp:query-no-results -->
</div>
<!-- /wp:query -->
