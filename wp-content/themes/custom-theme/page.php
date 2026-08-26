<?php
/**
 * Page template.
 *
 * @package CustomTheme
 */

get_header();

while ( have_posts() ) :
	the_post();
	?>
	<article id="post-<?php the_ID(); ?>" <?php post_class(); ?>>
		<header class="mx-auto w-full max-w-7xl px-4 pb-8 pt-20 sm:px-6 lg:px-8">
			<p class="katalyst-eyebrow"><?php esc_html_e( 'Katalyst Technologies', 'custom-theme' ); ?></p>
			<?php the_title( '<h1 class="mt-4 max-w-4xl text-5xl font-bold tracking-tight sm:text-7xl">', '</h1>' ); ?>
		</header>
		<div class="katalyst-page-content">
			<?php the_content(); ?>
		</div>
	</article>
	<?php
endwhile;

get_footer();
