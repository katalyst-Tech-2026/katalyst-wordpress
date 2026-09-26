<?php
/**
 * Reference-style services directory.
 *
 * @package CustomTheme
 */

$services    = is_array( $args['services'] ?? null ) ? $args['services'] : custom_theme_service_items();
$marker      = (string) ( $args['marker'] ?? 'C/02' );
$title       = (string) ( $args['title'] ?? __( 'Our services', 'custom-theme' ) );
$description = (string) ( $args['description'] ?? __( 'Concrete capabilities for teams that need to plan, ship, and improve digital products without the usual handoff friction.', 'custom-theme' ) );
?>
<section class="katalyst-reference-section katalyst-services-section" id="services">
	<div class="katalyst-shell">
		<div class="katalyst-section-heading" data-reveal>
			<p class="katalyst-section-marker"><?php echo esc_html( $marker ); ?></p>
			<div>
				<h2><?php echo esc_html( $title ); ?></h2>
				<p><?php echo esc_html( $description ); ?></p>
			</div>
		</div>

		<?php get_template_part( 'template-parts/reference/service-directory', null, array( 'services' => $services ) ); ?>
	</div>
</section>
