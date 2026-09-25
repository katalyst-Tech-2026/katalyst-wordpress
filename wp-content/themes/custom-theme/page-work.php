<?php
/**
 * Portfolio template.
 *
 * @package CustomTheme
 */

$projects = custom_theme_project_items( 50 );

get_header();

get_template_part(
	'template-parts/reference/page-hero',
	null,
	array(
		'eyebrow'     => __( 'Portfolio', 'custom-theme' ),
		'title'       => __( 'Our works', 'custom-theme' ),
		'description' => __( 'A focused collection of identity, product, and digital experience work across different stages of growth.', 'custom-theme' ),
		'anchor'      => 'works',
	)
);
?>
<section class="katalyst-reference-section katalyst-work-archive" id="works">
	<div class="katalyst-shell">
		<?php
		get_template_part(
			'template-parts/reference/project-grid',
			null,
			array(
				'projects'     => $projects,
				'show_filters' => true,
			)
		);
		?>
	</div>
</section>
<?php
custom_theme_render_supplementary_page_content();
get_template_part( 'template-parts/reference/cta' );
get_footer();
