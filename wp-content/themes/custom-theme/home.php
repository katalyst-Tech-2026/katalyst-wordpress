<?php
/**
 * Posts index template.
 *
 * @package CustomTheme
 */

get_header();

$posts_page_id = (int) get_option( 'page_for_posts' );
$page_title    = $posts_page_id ? get_the_title( $posts_page_id ) : __( 'Insights', 'custom-theme' );
?>
<header class="mx-auto w-full max-w-7xl px-4 pb-12 pt-20 sm:px-6 lg:px-8">
	<p class="katalyst-eyebrow"><?php esc_html_e( 'Ideas & perspectives', 'custom-theme' ); ?></p>
	<h1 class="mt-4 max-w-4xl text-5xl font-bold tracking-tight sm:text-7xl">
		<?php echo esc_html( $page_title ); ?>
	</h1>
	<p class="mt-6 max-w-2xl text-xl leading-8 text-neutral-600">
		<?php esc_html_e( 'Practical thinking about strategy, design and technology for growing businesses.', 'custom-theme' ); ?>
	</p>
</header>

<div class="mx-auto grid w-full max-w-7xl gap-12 px-4 pb-24 sm:px-6 lg:px-8">
	<?php if ( have_posts() ) : ?>
		<?php
		while ( have_posts() ) :
			the_post();
			get_template_part( 'template-parts/content', get_post_type() );
		endwhile;

		the_posts_navigation();
		?>
	<?php else : ?>
		<?php get_template_part( 'template-parts/content', 'none' ); ?>
	<?php endif; ?>
</div>

<?php
get_footer();
