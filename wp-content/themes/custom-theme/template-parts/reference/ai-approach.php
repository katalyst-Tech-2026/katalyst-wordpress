<?php
/**
 * Responsible AI delivery statement.
 *
 * @package CustomTheme
 */

$principles = custom_theme_ai_principles();
?>
<section class="katalyst-reference-section katalyst-ai-section" id="ai-approach">
	<div class="katalyst-shell">
		<div class="katalyst-ai-intro" data-reveal>
			<p class="katalyst-section-marker">AI/05</p>
			<p>
				<?php esc_html_e( 'AI speeds up delivery. People stay accountable.', 'custom-theme' ); ?>
			</p>
		</div>

		<div class="katalyst-ai-grid">
			<?php foreach ( $principles as $principle ) : ?>
				<article data-reveal>
					<h3><?php echo esc_html( $principle['title'] ); ?></h3>
					<p><?php echo esc_html( $principle['copy'] ); ?></p>
				</article>
			<?php endforeach; ?>
		</div>
	</div>
</section>
