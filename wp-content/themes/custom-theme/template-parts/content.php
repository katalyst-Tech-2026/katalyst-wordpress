<?php
/**
 * Post content.
 *
 * @package CustomTheme
 */

?>
<article id="post-<?php the_ID(); ?>" <?php post_class( 'max-w-3xl' ); ?>>
	<header class="entry-header">
		<?php
		if ( is_singular() ) {
			the_title( '<h1 class="text-4xl font-bold tracking-tight sm:text-6xl">', '</h1>' );
		} else {
			the_title(
				'<h2 class="text-3xl font-bold tracking-tight sm:text-5xl"><a href="' . esc_url( get_permalink() ) . '">',
				'</a></h2>'
			);
		}
		?>
	</header>
	<div class="entry-content">
		<?php
		if ( is_singular() ) {
			the_content();
		} else {
			the_excerpt();
		}
		?>
	</div>
</article>
