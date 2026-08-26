<?php
/**
 * Page content.
 *
 * @package CustomTheme
 */

?>
<article id="post-<?php the_ID(); ?>" <?php post_class( 'max-w-3xl' ); ?>>
	<header class="entry-header">
		<?php the_title( '<h1 class="text-4xl font-bold tracking-tight sm:text-6xl">', '</h1>' ); ?>
	</header>
	<div class="entry-content">
		<?php the_content(); ?>
	</div>
</article>
