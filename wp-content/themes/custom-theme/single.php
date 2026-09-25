<?php
/**
 * Single content template.
 *
 * @package CustomTheme
 */

get_header();

while ( have_posts() ) :
	the_post();

	if ( 'service' === get_post_type() ) {
		get_template_part( 'template-parts/content', 'service' );
	} else {
		$categories = get_the_category();
		$eyebrow    = $categories ? $categories[0]->name : __( 'Insight', 'custom-theme' );

		get_template_part(
			'template-parts/reference/page-hero',
			null,
			array(
				'eyebrow'     => $eyebrow,
				'title'       => get_the_title(),
				'description' => get_the_excerpt(),
				'anchor'      => 'article-content',
			)
		);
		?>
		<article id="article-content" <?php post_class( 'katalyst-reference-section katalyst-entry' ); ?>>
			<div class="katalyst-shell katalyst-article-layout">
				<aside class="katalyst-article-meta">
					<p><?php esc_html_e( 'Published', 'custom-theme' ); ?></p>
					<time datetime="<?php echo esc_attr( get_the_date( DATE_W3C ) ); ?>"><?php echo esc_html( get_the_date( 'd F, Y' ) ); ?></time>
				</aside>
				<div class="katalyst-prose">
					<?php if ( has_post_thumbnail() ) : ?>
						<figure class="katalyst-article-image"><?php the_post_thumbnail( 'large' ); ?></figure>
					<?php endif; ?>
					<?php the_content(); ?>
				</div>
			</div>
		</article>
		<?php
		the_post_navigation();
	}
endwhile;

get_footer();
