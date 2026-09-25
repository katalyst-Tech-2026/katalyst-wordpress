<?php
/**
 * Default page template.
 *
 * @package CustomTheme
 */

get_header();

while ( have_posts() ) :
	the_post();
	get_template_part(
		'template-parts/reference/page-hero',
		null,
		array(
			'eyebrow' => __( 'Katalyst Technologies', 'custom-theme' ),
			'title'   => get_the_title(),
			'anchor'  => 'content',
		)
	);
	?>
	<article id="content" <?php post_class( 'katalyst-reference-section katalyst-entry' ); ?>>
		<div class="katalyst-shell katalyst-prose">
			<?php the_content(); ?>
		</div>
	</article>
	<?php
endwhile;

get_footer();
