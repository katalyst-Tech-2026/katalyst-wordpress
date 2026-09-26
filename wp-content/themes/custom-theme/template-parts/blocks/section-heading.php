<?php
/**
 * Editable section heading and optional link.
 *
 * @package CustomTheme
 */

$action_url = (string) ( $args['action_url'] ?? '' );
$title_url  = (string) ( $args['title_url'] ?? '' );
$classes    = 'katalyst-section-heading katalyst-block-reveal' . ( '' !== $action_url ? ' katalyst-section-heading--action' : '' );
?>
<!-- wp:group <?php echo wp_json_encode( array( 'className' => $classes, 'layout' => array( 'type' => 'default' ) ) ); ?> -->
<div class="wp-block-group <?php echo esc_attr( $classes ); ?>">
	<!-- wp:paragraph {"className":"katalyst-section-marker"} --><p class="katalyst-section-marker"><?php echo esc_html( $args['marker'] ); ?></p><!-- /wp:paragraph -->
	<!-- wp:group {"layout":{"type":"default"}} -->
	<div class="wp-block-group">
		<!-- wp:heading -->
		<h2 class="wp-block-heading"><?php if ( '' !== $title_url ) : ?><a href="<?php echo esc_url( $title_url ); ?>"><?php endif; ?><?php echo esc_html( $args['title'] ); ?><?php if ( '' !== $title_url ) : ?></a><?php endif; ?></h2>
		<!-- /wp:heading -->
		<?php if ( '' !== $action_url ) : ?>
			<!-- wp:paragraph {"className":"katalyst-text-link"} -->
			<p class="katalyst-text-link"><a href="<?php echo esc_url( $action_url ); ?>"><?php echo esc_html( $args['action_label'] ); ?> &#8599;</a></p>
			<!-- /wp:paragraph -->
		<?php else : ?>
			<!-- wp:paragraph --><p><?php echo esc_html( $args['description'] ); ?></p><!-- /wp:paragraph -->
		<?php endif; ?>
	</div>
	<!-- /wp:group -->
</div>
<!-- /wp:group -->
