<?php
/**
 * Editable inner-page introduction.
 *
 * @package CustomTheme
 */

$image   = (string) ( $args['image'] ?? '' );
$classes = 'katalyst-page-section katalyst-page-hero' . ( '' !== $image ? ' has-media' : '' );
?>
<!-- wp:group <?php echo wp_json_encode( array( 'tagName' => 'header', 'align' => 'full', 'className' => $classes, 'metadata' => array( 'name' => $args['name'] ), 'templateLock' => 'contentOnly', 'lock' => array( 'move' => true, 'remove' => true ), 'layout' => array( 'type' => 'default' ) ) ); ?> -->
<header class="wp-block-group alignfull <?php echo esc_attr( $classes ); ?>">
	<!-- wp:group {"className":"katalyst-shell katalyst-page-hero__inner","layout":{"type":"default"}} -->
	<div class="wp-block-group katalyst-shell katalyst-page-hero__inner">
		<!-- wp:group {"className":"katalyst-page-hero__copy katalyst-block-reveal","layout":{"type":"default"}} -->
		<div class="wp-block-group katalyst-page-hero__copy katalyst-block-reveal">
			<!-- wp:paragraph {"className":"katalyst-page-hero__eyebrow","metadata":{"name":"Breadcrumb"}} -->
			<p class="katalyst-page-hero__eyebrow"><a href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'Home', 'custom-theme' ); ?></a> / <?php echo esc_html( $args['eyebrow'] ); ?></p>
			<!-- /wp:paragraph -->
			<!-- wp:heading {"level":1,"metadata":{"name":"Page headline"}} -->
			<h1 class="wp-block-heading"><?php echo esc_html( $args['title'] ); ?></h1>
			<!-- /wp:heading -->
			<!-- wp:paragraph {"className":"katalyst-page-hero__description","metadata":{"name":"Page description"}} -->
			<p class="katalyst-page-hero__description"><?php echo esc_html( $args['description'] ); ?></p>
			<!-- /wp:paragraph -->
			<!-- wp:paragraph {"className":"katalyst-scroll-link","metadata":{"name":"Explore link"}} -->
			<p class="katalyst-scroll-link"><a href="#<?php echo esc_attr( $args['anchor'] ); ?>"><?php esc_html_e( 'Scroll to explore', 'custom-theme' ); ?> &darr;</a></p>
			<!-- /wp:paragraph -->
		</div>
		<!-- /wp:group -->
		<?php if ( '' !== $image ) : ?>
			<!-- wp:image {"sizeSlug":"full","linkDestination":"none","className":"katalyst-page-hero__media katalyst-block-reveal","metadata":{"name":"Hero image"}} -->
			<figure class="wp-block-image size-full katalyst-page-hero__media katalyst-block-reveal"><img src="<?php echo esc_url( $image ); ?>" alt=""/></figure>
			<!-- /wp:image -->
		<?php endif; ?>
	</div>
	<!-- /wp:group -->
</header>
<!-- /wp:group -->
