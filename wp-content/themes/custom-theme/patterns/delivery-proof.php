<?php
/**
 * Title: Delivery commitments
 * Slug: custom-theme/delivery-proof
 * Categories: custom-theme-sections
 * Description: Editable delivery commitments.
 * Viewport Width: 1440
 *
 * @package CustomTheme
 */
?>
<!-- wp:group {"tagName":"section","align":"full","className":"katalyst-page-section katalyst-reference-section katalyst-proof-section","metadata":{"name":"Delivery commitments"},"templateLock":"contentOnly","lock":{"move":true,"remove":true},"layout":{"type":"default"}} -->
<section class="wp-block-group alignfull katalyst-page-section katalyst-reference-section katalyst-proof-section">
	<!-- wp:group {"className":"katalyst-shell","layout":{"type":"default"}} -->
	<div class="wp-block-group katalyst-shell">
		<?php
		get_template_part( 'template-parts/blocks/section-heading', null, array(
			'marker'      => 'P/04',
			'title'       => __( 'How we earn trust', 'custom-theme' ),
			'description' => __( 'Every client can inspect these signals while the work is happening.', 'custom-theme' ),
		) );
		?>
		<!-- wp:group {"tagName":"ol","className":"katalyst-proof-list","layout":{"type":"default"}} -->
		<ol class="wp-block-group katalyst-proof-list">
			<?php foreach ( custom_theme_delivery_commitments() as $index => $commitment ) : ?>
				<!-- wp:group {"tagName":"li","className":"katalyst-block-reveal","layout":{"type":"default"}} -->
				<li class="wp-block-group katalyst-block-reveal">
					<!-- wp:paragraph {"className":"katalyst-proof-number"} --><p class="katalyst-proof-number"><?php echo esc_html( str_pad( (string) ( $index + 1 ), 2, '0', STR_PAD_LEFT ) ); ?></p><!-- /wp:paragraph -->
					<!-- wp:heading {"level":3} --><h3 class="wp-block-heading"><?php echo esc_html( $commitment['title'] ); ?></h3><!-- /wp:heading -->
					<!-- wp:paragraph --><p><?php echo esc_html( $commitment['copy'] ); ?></p><!-- /wp:paragraph -->
				</li>
				<!-- /wp:group -->
			<?php endforeach; ?>
		</ol>
		<!-- /wp:group -->
	</div>
	<!-- /wp:group -->
</section>
<!-- /wp:group -->
