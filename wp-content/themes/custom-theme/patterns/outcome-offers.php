<?php
/**
 * Title: Outcome offers
 * Slug: custom-theme/outcome-offers
 * Categories: custom-theme-sections
 * Description: Editable commercial offers with a protected card layout.
 * Viewport Width: 1440
 *
 * @package CustomTheme
 */
?>
<!-- wp:group {"tagName":"section","align":"full","className":"katalyst-page-section katalyst-reference-section katalyst-offers-section","anchor":"offers","metadata":{"name":"Outcome offers"},"templateLock":"contentOnly","lock":{"move":true,"remove":true},"layout":{"type":"default"}} -->
<section class="wp-block-group alignfull katalyst-page-section katalyst-reference-section katalyst-offers-section" id="offers">
	<!-- wp:group {"className":"katalyst-shell","layout":{"type":"default"}} -->
	<div class="wp-block-group katalyst-shell">
		<?php
		get_template_part( 'template-parts/blocks/section-heading', null, array(
			'marker'      => 'O/02',
			'title'       => __( 'Start with the outcome', 'custom-theme' ),
			'description' => __( 'Choose the business situation that looks most like yours. We decide the technology after the problem is clear.', 'custom-theme' ),
		) );
		?>
		<!-- wp:group {"className":"katalyst-offer-grid","layout":{"type":"default"}} -->
		<div class="wp-block-group katalyst-offer-grid">
			<?php foreach ( custom_theme_outcome_offers() as $offer ) : ?>
				<!-- wp:group {"tagName":"article","className":"katalyst-offer-card katalyst-block-reveal","layout":{"type":"default"}} -->
				<article class="wp-block-group katalyst-offer-card katalyst-block-reveal">
					<!-- wp:paragraph {"className":"katalyst-section-marker"} --><p class="katalyst-section-marker">[<?php echo esc_html( $offer['number'] ); ?>]</p><!-- /wp:paragraph -->
					<!-- wp:heading {"level":3} --><h3 class="wp-block-heading"><?php echo esc_html( $offer['title'] ); ?></h3><!-- /wp:heading -->
					<!-- wp:paragraph {"className":"katalyst-offer-card__summary"} --><p class="katalyst-offer-card__summary"><?php echo esc_html( $offer['summary'] ); ?></p><!-- /wp:paragraph -->
					<!-- wp:group {"className":"katalyst-offer-card__outcome","layout":{"type":"default"}} -->
					<div class="wp-block-group katalyst-offer-card__outcome">
						<!-- wp:paragraph --><p><strong><?php esc_html_e( 'Useful result', 'custom-theme' ); ?></strong></p><!-- /wp:paragraph -->
						<!-- wp:paragraph --><p><?php echo esc_html( $offer['outcome'] ); ?></p><!-- /wp:paragraph -->
					</div>
					<!-- /wp:group -->
					<!-- wp:list -->
					<ul class="wp-block-list">
						<?php foreach ( $offer['includes'] as $item ) : ?>
							<!-- wp:list-item --><li><?php echo esc_html( $item ); ?></li><!-- /wp:list-item -->
						<?php endforeach; ?>
					</ul>
					<!-- /wp:list -->
					<!-- wp:paragraph {"className":"katalyst-card-action"} -->
					<p class="katalyst-card-action"><a href="<?php echo esc_url( home_url( '/contact/' ) ); ?>"><?php esc_html_e( 'Discuss this outcome', 'custom-theme' ); ?> &#8599;</a></p>
					<!-- /wp:paragraph -->
				</article>
				<!-- /wp:group -->
			<?php endforeach; ?>
		</div>
		<!-- /wp:group -->
	</div>
	<!-- /wp:group -->
</section>
<!-- /wp:group -->
