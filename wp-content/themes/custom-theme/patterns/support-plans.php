<?php
/**
 * Title: Support plans
 * Slug: custom-theme/support-plans
 * Categories: custom-theme-sections
 * Description: Editable ongoing support plans.
 * Viewport Width: 1440
 *
 * @package CustomTheme
 */
?>
<!-- wp:group {"tagName":"section","align":"full","className":"katalyst-page-section katalyst-reference-section katalyst-support-section","metadata":{"name":"Support after launch"},"templateLock":"contentOnly","lock":{"move":true,"remove":true},"layout":{"type":"default"}} -->
<section class="wp-block-group alignfull katalyst-page-section katalyst-reference-section katalyst-support-section">
	<!-- wp:group {"className":"katalyst-shell","layout":{"type":"default"}} -->
	<div class="wp-block-group katalyst-shell">
		<?php
		get_template_part( 'template-parts/blocks/section-heading', null, array(
			'marker'      => 'R/06',
			'title'       => __( 'Support after launch', 'custom-theme' ),
			'description' => __( 'Choose stability, steady improvement, or ongoing product delivery.', 'custom-theme' ),
		) );
		?>
		<!-- wp:group {"className":"katalyst-support-grid","layout":{"type":"default"}} -->
		<div class="wp-block-group katalyst-support-grid">
			<?php foreach ( custom_theme_support_plans() as $index => $plan ) : ?>
				<!-- wp:group {"tagName":"article","className":"katalyst-block-reveal","layout":{"type":"default"}} -->
				<article class="wp-block-group katalyst-block-reveal">
					<!-- wp:group {"layout":{"type":"default"}} -->
					<div class="wp-block-group">
						<!-- wp:paragraph {"className":"katalyst-section-marker"} --><p class="katalyst-section-marker">[<?php echo esc_html( str_pad( (string) ( $index + 1 ), 2, '0', STR_PAD_LEFT ) ); ?>]</p><!-- /wp:paragraph -->
						<!-- wp:paragraph {"className":"katalyst-support-card__fit"} --><p class="katalyst-support-card__fit"><?php echo esc_html( $plan['fit'] ); ?></p><!-- /wp:paragraph -->
					</div>
					<!-- /wp:group -->
					<!-- wp:heading {"level":3} --><h3 class="wp-block-heading"><?php echo esc_html( $plan['title'] ); ?></h3><!-- /wp:heading -->
					<!-- wp:paragraph --><p><?php echo esc_html( $plan['summary'] ); ?></p><!-- /wp:paragraph -->
					<!-- wp:list -->
					<ul class="wp-block-list">
						<?php foreach ( $plan['includes'] as $item ) : ?>
							<!-- wp:list-item --><li><?php echo esc_html( $item ); ?></li><!-- /wp:list-item -->
						<?php endforeach; ?>
					</ul>
					<!-- /wp:list -->
					<!-- wp:paragraph {"className":"katalyst-card-action"} -->
					<p class="katalyst-card-action"><a href="<?php echo esc_url( home_url( '/contact/' ) ); ?>"><?php esc_html_e( 'Discuss ongoing support', 'custom-theme' ); ?> &#8599;</a></p>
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
