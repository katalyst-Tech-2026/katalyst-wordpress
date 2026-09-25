<?php
/**
 * Contact page template.
 *
 * @package CustomTheme
 */

$contact = custom_theme_public_contact_details();

get_header();

get_template_part(
	'template-parts/reference/page-hero',
	null,
	array(
		'eyebrow'     => __( 'Contact', 'custom-theme' ),
		'title'       => __( 'Tell us what needs to change', 'custom-theme' ),
		'description' => __( 'Start with the business problem, the manual work, the customer experience, or the platform that is holding the team back. We will help shape the right next step.', 'custom-theme' ),
		'image'       => custom_theme_reference_asset_uri( 'contact-hero.webp' ),
		'anchor'      => 'contact-form',
	)
);
?>
<section class="katalyst-reference-section katalyst-contact-section" id="contact-form">
	<div class="katalyst-shell">
		<?php echo do_shortcode( '[katalyst_project_form]' ); ?>
	</div>
</section>

<section class="katalyst-reference-section katalyst-contact-details">
	<div class="katalyst-shell">
		<div class="katalyst-section-heading" data-reveal>
			<p class="katalyst-section-marker">C/02</p>
			<div>
				<h2><?php esc_html_e( 'Start the conversation', 'custom-theme' ); ?></h2>
				<p><?php echo esc_html( $contact['availability'] ); ?></p>
			</div>
		</div>

		<div class="katalyst-contact-detail-grid">
			<div data-reveal>
				<p><?php esc_html_e( 'Email', 'custom-theme' ); ?></p>
				<a href="mailto:<?php echo esc_attr( antispambot( $contact['email'] ) ); ?>">
					<?php echo esc_html( antispambot( $contact['email'] ) ); ?>
				</a>
			</div>
			<div data-reveal>
				<p><?php esc_html_e( 'Plan first', 'custom-theme' ); ?></p>
				<a href="<?php echo esc_url( home_url( '/project-planner/' ) ); ?>">
					<?php esc_html_e( 'Create a project brief', 'custom-theme' ); ?>
					<span aria-hidden="true">&nearr;</span>
				</a>
			</div>
		</div>
	</div>
</section>
<?php
custom_theme_render_supplementary_page_content();
get_footer();
