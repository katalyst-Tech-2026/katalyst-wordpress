<?php
/**
 * Not found template.
 *
 * @package CustomTheme
 */

get_header();

get_template_part(
	'template-parts/reference/page-hero',
	null,
	array(
		'eyebrow'     => __( '404', 'custom-theme' ),
		'title'       => __( 'This page could not be found', 'custom-theme' ),
		'description' => __( 'The address may have changed, or the page may no longer exist.', 'custom-theme' ),
		'anchor'      => 'not-found',
	)
);
?>
<section class="katalyst-reference-section" id="not-found">
	<div class="katalyst-shell">
		<div class="katalyst-empty-state">
			<h2><?php esc_html_e( 'Choose another direction', 'custom-theme' ); ?></h2>
			<p><?php esc_html_e( 'Return home, explore our services, or tell us what you are trying to find.', 'custom-theme' ); ?></p>
			<p class="katalyst-entry-cta">
				<a href="<?php echo esc_url( home_url( '/' ) ); ?>">
					<?php esc_html_e( 'Return home', 'custom-theme' ); ?>
					<span aria-hidden="true">&nearr;</span>
				</a>
			</p>
		</div>
	</div>
</section>
<?php
get_footer();
