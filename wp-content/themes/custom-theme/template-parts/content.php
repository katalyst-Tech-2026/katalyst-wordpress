<?php
/**
 * Default archive content.
 *
 * @package CustomTheme
 */
?>
<article id="post-<?php the_ID(); ?>" <?php post_class( 'katalyst-post-card' ); ?>>
	<a class="katalyst-post-card__media" href="<?php the_permalink(); ?>" tabindex="-1" aria-hidden="true">
		<?php if ( has_post_thumbnail() ) : ?>
			<?php the_post_thumbnail( 'large', array( 'loading' => 'lazy' ) ); ?>
		<?php else : ?>
			<span><?php echo esc_html( get_the_date( 'Y' ) ); ?></span>
		<?php endif; ?>
	</a>
	<div class="katalyst-post-card__body">
		<p><?php echo esc_html( get_the_date( 'd F, Y' ) ); ?></p>
		<?php the_title( '<h2><a href="' . esc_url( get_permalink() ) . '">', '</a></h2>' ); ?>
		<div><?php the_excerpt(); ?></div>
	</div>
</article>
