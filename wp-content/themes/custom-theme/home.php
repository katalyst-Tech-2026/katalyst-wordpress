<?php
/**
 * Insights index template.
 *
 * @package CustomTheme
 */

$posts_page_id = (int) get_option( 'page_for_posts' );
$page_title    = $posts_page_id ? get_the_title( $posts_page_id ) : __( 'Insights', 'custom-theme' );

get_header();

get_template_part(
	'template-parts/reference/page-hero',
	null,
	array(
		'eyebrow'     => __( 'Journal', 'custom-theme' ),
		'title'       => $page_title,
		'description' => __( 'Product thinking, platform lessons, and practical digital strategy from the Katalyst team.', 'custom-theme' ),
		'anchor'      => 'insights',
	)
);
?>
<section class="katalyst-reference-section katalyst-blog-index" id="insights">
	<div class="katalyst-shell">
		<div class="katalyst-blog-tools" data-reveal>
			<?php get_search_form(); ?>
			<nav aria-label="<?php esc_attr_e( 'Insight categories', 'custom-theme' ); ?>">
				<a class="<?php echo is_home() ? 'is-active' : ''; ?>" href="<?php echo esc_url( get_permalink( $posts_page_id ) ); ?>">
					<?php esc_html_e( 'All posts', 'custom-theme' ); ?>
				</a>
				<?php
				foreach ( get_categories( array( 'hide_empty' => true ) ) as $category ) :
					?>
					<a href="<?php echo esc_url( get_category_link( $category ) ); ?>"><?php echo esc_html( $category->name ); ?></a>
				<?php endforeach; ?>
			</nav>
		</div>

		<div class="katalyst-post-grid">
			<?php if ( have_posts() ) : ?>
				<?php
				while ( have_posts() ) :
					the_post();
					$categories = get_the_category();
					?>
					<article <?php post_class( 'katalyst-post-card' ); ?> data-reveal>
						<a class="katalyst-post-card__media" href="<?php the_permalink(); ?>" tabindex="-1" aria-hidden="true">
							<?php if ( has_post_thumbnail() ) : ?>
								<?php the_post_thumbnail( 'large', array( 'loading' => 'lazy' ) ); ?>
							<?php else : ?>
								<span><?php echo esc_html( get_the_date( 'Y' ) ); ?></span>
							<?php endif; ?>
						</a>
						<div class="katalyst-post-card__body">
							<p><?php echo esc_html( get_the_date( 'd F, Y' ) ); ?></p>
							<h2><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h2>
							<div><?php the_excerpt(); ?></div>
							<?php if ( $categories ) : ?>
								<ul class="katalyst-tag-list">
									<?php foreach ( array_slice( $categories, 0, 3 ) as $category ) : ?>
										<li><?php echo esc_html( $category->name ); ?></li>
									<?php endforeach; ?>
								</ul>
							<?php endif; ?>
						</div>
					</article>
					<?php
				endwhile;
				?>
			<?php else : ?>
				<div class="katalyst-empty-state">
					<h2><?php esc_html_e( 'No posts found', 'custom-theme' ); ?></h2>
					<p><?php esc_html_e( 'Fresh writing is on the way. Please check back soon.', 'custom-theme' ); ?></p>
				</div>
			<?php endif; ?>
		</div>

		<?php the_posts_pagination(); ?>
	</div>
</section>
<?php
get_template_part( 'template-parts/reference/cta' );
get_footer();
