<?php
/**
 * Default archive and search template.
 *
 * @package CustomTheme
 */

$title = is_search()
	? sprintf(
		/* translators: %s: Search query. */
		__( 'Search results for “%s”', 'custom-theme' ),
		get_search_query()
	)
	: get_the_archive_title();

get_header();

get_template_part(
	'template-parts/reference/page-hero',
	null,
	array(
		'eyebrow' => is_search() ? __( 'Search', 'custom-theme' ) : __( 'Archive', 'custom-theme' ),
		'title'   => wp_strip_all_tags( $title ),
		'anchor'  => 'archive-content',
	)
);
?>
<section class="katalyst-reference-section katalyst-blog-index" id="archive-content">
	<div class="katalyst-shell">
		<div class="katalyst-post-grid">
			<?php if ( have_posts() ) : ?>
				<?php
				while ( have_posts() ) :
					the_post();
					get_template_part( 'template-parts/content', get_post_type() );
				endwhile;
				?>
			<?php else : ?>
				<?php get_template_part( 'template-parts/content', 'none' ); ?>
			<?php endif; ?>
		</div>
		<?php the_posts_pagination(); ?>
	</div>
</section>
<?php
get_footer();
