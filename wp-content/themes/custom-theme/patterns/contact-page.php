<?php
/**
 * Title: Katalyst contact page
 * Slug: custom-theme/contact-page
 * Categories: custom-theme-pages
 * Description: Editable contact copy and details surrounding the secure enquiry form.
 * Viewport Width: 1440
 *
 * @package CustomTheme
 */

$contact = custom_theme_public_contact_details();

get_template_part( 'template-parts/blocks/page-hero', null, array(
	'name'        => __( 'Contact introduction', 'custom-theme' ),
	'eyebrow'     => __( 'Contact', 'custom-theme' ),
	'title'       => __( 'Tell us what needs to change', 'custom-theme' ),
	'description' => __( 'Start with the business problem, the manual work, the customer experience, or the platform that is holding the team back. We will help shape the right next step.', 'custom-theme' ),
	'image'       => custom_theme_reference_asset_uri( 'contact-hero.webp' ),
	'anchor'      => 'contact-form',
) );
?>
<!-- wp:group {"tagName":"section","align":"full","className":"katalyst-page-section katalyst-reference-section katalyst-contact-section","anchor":"contact-form","metadata":{"name":"Project enquiry"},"templateLock":"contentOnly","lock":{"move":true,"remove":true},"layout":{"type":"default"}} -->
<section class="wp-block-group alignfull katalyst-page-section katalyst-reference-section katalyst-contact-section" id="contact-form">
	<!-- wp:group {"className":"katalyst-shell","layout":{"type":"default"}} -->
	<div class="wp-block-group katalyst-shell">
		<!-- wp:group {"className":"katalyst-enquiry-layout","layout":{"type":"default"}} -->
		<div class="wp-block-group katalyst-enquiry-layout">
			<!-- wp:group {"className":"katalyst-enquiry-introduction","layout":{"type":"default"}} -->
			<div class="wp-block-group katalyst-enquiry-introduction">
				<!-- wp:paragraph {"className":"katalyst-eyebrow"} --><p class="katalyst-eyebrow"><?php esc_html_e( 'Start a project', 'katalyst-enquiries' ); ?></p><!-- /wp:paragraph -->
				<!-- wp:heading --><h2 class="wp-block-heading"><?php esc_html_e( 'Start with the outcome you need.', 'katalyst-enquiries' ); ?></h2><!-- /wp:heading -->
				<!-- wp:paragraph {"className":"katalyst-enquiry-description"} -->
				<p class="katalyst-enquiry-description"><?php esc_html_e( 'Share the current situation, what is not working, and what should improve. You do not need to choose the technology before the conversation.', 'katalyst-enquiries' ); ?></p>
				<!-- /wp:paragraph -->
				<!-- wp:group {"className":"katalyst-enquiry-next rounded-3xl bg-blue-50 p-6 text-sm leading-6 text-blue-950","layout":{"type":"default"}} -->
				<div class="wp-block-group katalyst-enquiry-next rounded-3xl bg-blue-50 p-6 text-sm leading-6 text-blue-950">
					<!-- wp:paragraph --><p><strong><?php esc_html_e( 'What happens next?', 'katalyst-enquiries' ); ?></strong></p><!-- /wp:paragraph -->
					<!-- wp:paragraph --><p><?php esc_html_e( 'Katalyst reviews the context, identifies any missing decisions, and responds with the most useful next step—usually a focused call, a short discovery engagement, or a clear reason not to proceed.', 'katalyst-enquiries' ); ?></p><!-- /wp:paragraph -->
				</div>
				<!-- /wp:group -->
			</div>
			<!-- /wp:group -->
			<!-- wp:custom-theme/enquiry-form /-->
		</div>
		<!-- /wp:group -->
	</div>
	<!-- /wp:group -->
</section>
<!-- /wp:group -->

<!-- wp:group {"tagName":"section","align":"full","className":"katalyst-page-section katalyst-reference-section katalyst-contact-details","metadata":{"name":"Contact details"},"templateLock":"contentOnly","lock":{"move":true,"remove":true},"layout":{"type":"default"}} -->
<section class="wp-block-group alignfull katalyst-page-section katalyst-reference-section katalyst-contact-details">
	<!-- wp:group {"className":"katalyst-shell","layout":{"type":"default"}} -->
	<div class="wp-block-group katalyst-shell">
		<?php
		get_template_part( 'template-parts/blocks/section-heading', null, array(
			'marker'      => 'C/02',
			'title'       => __( 'Start the conversation', 'custom-theme' ),
			'description' => $contact['availability'],
		) );
		?>
		<!-- wp:group {"className":"katalyst-contact-detail-grid","layout":{"type":"default"}} -->
		<div class="wp-block-group katalyst-contact-detail-grid">
			<!-- wp:group {"className":"katalyst-block-reveal","layout":{"type":"default"}} -->
			<div class="wp-block-group katalyst-block-reveal">
				<!-- wp:paragraph --><p><?php esc_html_e( 'Email', 'custom-theme' ); ?></p><!-- /wp:paragraph -->
				<!-- wp:paragraph {"metadata":{"name":"Public email address"}} -->
				<p><a href="mailto:<?php echo esc_attr( $contact['email'] ); ?>"><?php echo esc_html( $contact['email'] ); ?></a></p>
				<!-- /wp:paragraph -->
			</div>
			<!-- /wp:group -->
			<!-- wp:group {"className":"katalyst-block-reveal","layout":{"type":"default"}} -->
			<div class="wp-block-group katalyst-block-reveal">
				<!-- wp:paragraph --><p><?php esc_html_e( 'Plan first', 'custom-theme' ); ?></p><!-- /wp:paragraph -->
				<!-- wp:paragraph --><p><a href="<?php echo esc_url( home_url( '/project-planner/' ) ); ?>"><?php esc_html_e( 'Create a project brief', 'custom-theme' ); ?> &#8599;</a></p><!-- /wp:paragraph -->
			</div>
			<!-- /wp:group -->
		</div>
		<!-- /wp:group -->
	</div>
	<!-- /wp:group -->
</section>
<!-- /wp:group -->
