<?php
/**
 * Shared editorial hero for inner pages.
 *
 * @package CustomTheme
 */

$eyebrow     = (string) ( $args['eyebrow'] ?? __( 'Katalyst Technologies', 'custom-theme' ) );
$title       = (string) ( $args['title'] ?? get_the_title() );
$description = (string) ( $args['description'] ?? '' );
$image       = (string) ( $args['image'] ?? '' );
$anchor      = (string) ( $args['anchor'] ?? 'content' );
?>
<header class="katalyst-page-hero<?php echo '' !== $image ? ' has-media' : ''; ?>">
	<div class="katalyst-shell katalyst-page-hero__inner">
		<div class="katalyst-page-hero__copy" data-reveal>
			<p class="katalyst-page-hero__eyebrow">
				<a href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'Home', 'custom-theme' ); ?></a>
				<span aria-hidden="true">/</span>
				<?php echo esc_html( $eyebrow ); ?>
			</p>
			<h1><?php echo esc_html( $title ); ?></h1>
			<?php if ( '' !== $description ) : ?>
				<p class="katalyst-page-hero__description"><?php echo esc_html( $description ); ?></p>
			<?php endif; ?>
			<a class="katalyst-scroll-link" href="#<?php echo esc_attr( $anchor ); ?>">
				<?php esc_html_e( 'Scroll to explore', 'custom-theme' ); ?>
				<span aria-hidden="true">&darr;</span>
			</a>
		</div>
		<?php if ( '' !== $image ) : ?>
			<div class="katalyst-page-hero__media" data-reveal>
				<img src="<?php echo esc_url( $image ); ?>" alt="" width="1600" height="1200">
			</div>
		<?php endif; ?>
	</div>
</header>
