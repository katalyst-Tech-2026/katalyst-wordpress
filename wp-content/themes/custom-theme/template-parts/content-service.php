<?php
/**
 * Service detail content.
 *
 * @package CustomTheme
 */

$capability_terms = wp_get_post_terms( get_the_ID(), 'service_capability' );
$capabilities     = is_wp_error( $capability_terms ) ? array() : $capability_terms;
$service_items    = custom_theme_service_items();
$service_image    = '';

foreach ( $service_items as $service_item ) {
	if ( (int) $service_item['id'] === get_the_ID() || $service_item['slug'] === get_post_field( 'post_name', get_the_ID() ) ) {
		$service_image = $service_item['image'];
		break;
	}
}

get_template_part(
	'template-parts/reference/page-hero',
	null,
	array(
		'eyebrow'     => __( 'Service', 'custom-theme' ),
		'title'       => get_the_title(),
		'description' => get_the_excerpt(),
		'image'       => $service_image,
		'anchor'      => 'service-content',
	)
);
?>
<article id="service-content" <?php post_class( 'katalyst-reference-section katalyst-entry' ); ?>>
	<div class="katalyst-shell katalyst-article-layout">
		<aside class="katalyst-article-meta">
			<p><?php esc_html_e( 'Capabilities', 'custom-theme' ); ?></p>
			<?php if ( $capabilities ) : ?>
				<ul>
					<?php foreach ( $capabilities as $capability ) : ?>
						<li><?php echo esc_html( $capability->name ); ?></li>
					<?php endforeach; ?>
				</ul>
			<?php endif; ?>
		</aside>
		<div class="katalyst-prose">
			<?php the_content(); ?>
			<p class="katalyst-entry-cta">
				<a href="<?php echo esc_url( home_url( '/contact/' ) ); ?>">
					<?php esc_html_e( 'Discuss this service', 'custom-theme' ); ?>
					<span aria-hidden="true">&nearr;</span>
				</a>
			</p>
		</div>
	</div>
</article>
<?php get_template_part( 'template-parts/reference/cta' ); ?>
