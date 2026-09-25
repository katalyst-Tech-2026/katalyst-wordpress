<?php
/**
 * Outcome-based commercial offers.
 *
 * @package CustomTheme
 */

$offers = custom_theme_outcome_offers();
?>
<section class="katalyst-reference-section katalyst-offers-section" id="offers">
	<div class="katalyst-shell">
		<div class="katalyst-section-heading" data-reveal>
			<p class="katalyst-section-marker">O/02</p>
			<div>
				<h2><?php esc_html_e( 'Start with the outcome', 'custom-theme' ); ?></h2>
				<p><?php esc_html_e( 'Choose the business situation that looks most like yours. We decide the technology after the problem is clear.', 'custom-theme' ); ?></p>
			</div>
		</div>

		<div class="katalyst-offer-grid">
			<?php foreach ( $offers as $offer ) : ?>
				<article class="katalyst-offer-card" data-reveal>
					<p class="katalyst-section-marker">[<?php echo esc_html( $offer['number'] ); ?>]</p>
					<h3><?php echo esc_html( $offer['title'] ); ?></h3>
					<p class="katalyst-offer-card__summary"><?php echo esc_html( $offer['summary'] ); ?></p>
					<div class="katalyst-offer-card__outcome">
						<strong><?php esc_html_e( 'Useful result', 'custom-theme' ); ?></strong>
						<p><?php echo esc_html( $offer['outcome'] ); ?></p>
					</div>
					<ul>
						<?php foreach ( $offer['includes'] as $item ) : ?>
							<li><?php echo esc_html( $item ); ?></li>
						<?php endforeach; ?>
					</ul>
					<a href="<?php echo esc_url( home_url( '/contact/' ) ); ?>">
						<?php esc_html_e( 'Discuss this outcome', 'custom-theme' ); ?>
						<span aria-hidden="true">&nearr;</span>
					</a>
				</article>
			<?php endforeach; ?>
		</div>
	</div>
</section>
