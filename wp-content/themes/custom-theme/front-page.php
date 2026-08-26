<?php
/**
 * Front page template.
 *
 * @package CustomTheme
 */

get_header();

while ( have_posts() ) :
	the_post();
	?>
	<article id="post-<?php the_ID(); ?>" <?php post_class( 'max-w-3xl' ); ?>>
		<header class="entry-header">
			<h1 class="text-4xl font-bold tracking-tight sm:text-6xl"><?php the_title(); ?></h1>
		</header>
		<div class="entry-content">
			<?php the_content(); ?>
		</div>
	</article>
	<?php
endwhile;

get_footer();
