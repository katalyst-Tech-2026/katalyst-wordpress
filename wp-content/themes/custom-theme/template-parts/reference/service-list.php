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

		<div class="katalyst-service-directory">
			<?php if ( ! $services ) : ?>
				<div class="katalyst-empty-state">
					<h3><?php esc_html_e( 'Service details are being prepared', 'custom-theme' ); ?></h3>
					<p><?php esc_html_e( 'Tell us about the outcome you need and we will identify the right capability mix.', 'custom-theme' ); ?></p>
				</div>
			<?php endif; ?>
			<?php foreach ( $services as $index => $service ) : ?>
				<article class="katalyst-service-row" data-reveal>
					<a class="katalyst-service-row__image" href="<?php echo esc_url( $service['url'] ); ?>" tabindex="-1" aria-hidden="true">
						<img
							src="<?php echo esc_url( $service['image'] ); ?>"
							alt=""
							width="1200"
							height="980"
							loading="lazy"
						>
					</a>
					<p class="katalyst-service-row__number">
						[<?php echo esc_html( str_pad( (string) ( $index + 1 ), 2, '0', STR_PAD_LEFT ) ); ?>]
					</p>
					<div class="katalyst-service-row__content">
						<h3>
							<a href="<?php echo esc_url( $service['url'] ); ?>">
								<?php echo esc_html( $service['title'] ); ?>
							</a>
						</h3>
						<p><?php echo esc_html( $service['description'] ); ?></p>
						<?php if ( $service['tags'] ) : ?>
							<ul class="katalyst-tag-list" aria-label="<?php esc_attr_e( 'Capabilities', 'custom-theme' ); ?>">
								<?php foreach ( $service['tags'] as $tag ) : ?>
									<li><?php echo esc_html( $tag ); ?></li>
								<?php endforeach; ?>
							</ul>
						<?php endif; ?>
					</div>
					<a class="katalyst-arrow-link" href="<?php echo esc_url( $service['url'] ); ?>" aria-label="<?php echo esc_attr( sprintf( __( 'View %s', 'custom-theme' ), $service['title'] ) ); ?>">
						<span aria-hidden="true">&nearr;</span>
					</a>
				</article>
			<?php endforeach; ?>
		</div>
	</div>
</section>
