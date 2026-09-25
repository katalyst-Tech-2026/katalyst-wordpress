<?php
/**
 * Ongoing support paths.
 *
 * @package CustomTheme
 */

$plans = custom_theme_support_plans();
?>
<section class="katalyst-reference-section katalyst-support-section">
	<div class="katalyst-shell">
		<div class="katalyst-section-heading" data-reveal>
			<p class="katalyst-section-marker">R/06</p>
			<div>
				<h2><?php esc_html_e( 'Support after launch', 'custom-theme' ); ?></h2>
				<p><?php esc_html_e( 'Choose stability, steady improvement, or ongoing product delivery.', 'custom-theme' ); ?></p>
			</div>
		</div>

		<div class="katalyst-support-grid">
			<?php foreach ( $plans as $index => $plan ) : ?>
				<article data-reveal>
					<div>
						<p class="katalyst-section-marker">[<?php echo esc_html( str_pad( (string) ( $index + 1 ), 2, '0', STR_PAD_LEFT ) ); ?>]</p>
						<p class="katalyst-support-card__fit"><?php echo esc_html( $plan['fit'] ); ?></p>
					</div>
					<h3><?php echo esc_html( $plan['title'] ); ?></h3>
					<p><?php echo esc_html( $plan['summary'] ); ?></p>
					<ul>
						<?php foreach ( $plan['includes'] as $item ) : ?>
							<li><?php echo esc_html( $item ); ?></li>
						<?php endforeach; ?>
					</ul>
					<a href="<?php echo esc_url( home_url( '/contact/' ) ); ?>">
						<?php esc_html_e( 'Discuss ongoing support', 'custom-theme' ); ?>
						<span aria-hidden="true">&nearr;</span>
					</a>
				</article>
			<?php endforeach; ?>
		</div>
	</div>
</section>
