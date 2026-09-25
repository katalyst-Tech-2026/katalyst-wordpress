<?php
/**
 * Services overview template.
 *
 * @package CustomTheme
 */

get_header();

get_template_part(
	'template-parts/reference/page-hero',
	null,
	array(
		'eyebrow'     => __( 'Services', 'custom-theme' ),
		'title'       => __( 'Choose the outcome. We assemble the capability.', 'custom-theme' ),
		'description' => __( 'Launch something new, modernise what is slowing the business down, or create an ongoing improvement rhythm.', 'custom-theme' ),
		'image'       => custom_theme_reference_asset_uri( 'services-hero.webp' ),
		'anchor'      => 'services',
	)
);

get_template_part( 'template-parts/reference/outcome-offers' );

get_template_part(
	'template-parts/reference/service-list',
	null,
	array(
		'services'    => custom_theme_service_items(),
		'marker'      => 'S/01',
		'title'       => __( 'Services', 'custom-theme' ),
		'description' => __( 'Choose a focused capability or bring Katalyst in as one partner across the whole product journey.', 'custom-theme' ),
	)
);

get_template_part( 'template-parts/reference/support-plans' );

custom_theme_render_supplementary_page_content();
?>
<section class="katalyst-reference-section katalyst-insights-section">
	<div class="katalyst-shell">
		<div class="katalyst-section-heading katalyst-section-heading--action" data-reveal>
			<p class="katalyst-section-marker">I/02</p>
			<div>
				<h2><?php esc_html_e( 'Our featured insights', 'custom-theme' ); ?></h2>
				<a class="katalyst-text-link" href="<?php echo esc_url( home_url( '/insights/' ) ); ?>">
					<?php esc_html_e( 'News overview', 'custom-theme' ); ?>
					<span aria-hidden="true">&nearr;</span>
				</a>
			</div>
		</div>
		<?php get_template_part( 'template-parts/reference/insights-grid', null, array( 'limit' => 3 ) ); ?>
	</div>
</section>
<?php
get_template_part( 'template-parts/reference/cta' );
get_footer();
