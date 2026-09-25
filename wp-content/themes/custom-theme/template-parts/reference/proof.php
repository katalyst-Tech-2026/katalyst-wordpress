<?php
/**
 * Truthful delivery and trust commitments.
 *
 * @package CustomTheme
 */

$commitments = custom_theme_delivery_commitments();
?>
<section class="katalyst-reference-section katalyst-proof-section">
	<div class="katalyst-shell">
		<div class="katalyst-section-heading" data-reveal>
			<p class="katalyst-section-marker">P/04</p>
			<div>
				<h2><?php esc_html_e( 'How we earn trust', 'custom-theme' ); ?></h2>
				<p><?php esc_html_e( 'Every client can inspect these signals while the work is happening.', 'custom-theme' ); ?></p>
			</div>
		</div>

		<ol class="katalyst-proof-list">
			<?php foreach ( $commitments as $index => $commitment ) : ?>
				<li data-reveal>
					<span><?php echo esc_html( str_pad( (string) ( $index + 1 ), 2, '0', STR_PAD_LEFT ) ); ?></span>
					<h3><?php echo esc_html( $commitment['title'] ); ?></h3>
					<p><?php echo esc_html( $commitment['copy'] ); ?></p>
				</li>
			<?php endforeach; ?>
		</ol>
	</div>
</section>
