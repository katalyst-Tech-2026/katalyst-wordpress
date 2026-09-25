<?php
/**
 * Title: Gravity project call to action
 * Slug: custom-theme/project-cta
 * Categories: custom-theme-sections
 * Description: An interactive closing section with draggable service labels.
 * Viewport Width: 1440
 *
 * @package CustomTheme
 */

?>
<!-- wp:group {"tagName":"section","align":"full","className":"katalyst-gravity-cta","layout":{"type":"default"}} -->
<section class="wp-block-group alignfull katalyst-gravity-cta">
	<!-- wp:html -->
	<div class="katalyst-gravity-cta__objects" aria-hidden="true">
		<span class="katalyst-gravity-cta__object">Web design</span>
		<span class="katalyst-gravity-cta__object">Brand strategy</span>
		<span class="katalyst-gravity-cta__object">3D models</span>
		<span class="katalyst-gravity-cta__object">Interactions</span>
		<span class="katalyst-gravity-cta__object">UI/UX</span>
		<span class="katalyst-gravity-cta__object">Guidelines</span>
		<span class="katalyst-gravity-cta__object">App design</span>
		<span class="katalyst-gravity-cta__object">Packaging</span>
		<span class="katalyst-gravity-cta__object">Development</span>
		<span class="katalyst-gravity-cta__object">Print design</span>
		<span class="katalyst-gravity-cta__object">Branding</span>
		<span class="katalyst-gravity-cta__object">Applications</span>
		<span class="katalyst-gravity-cta__object">Visual identity</span>
		<span class="katalyst-gravity-cta__object">Logo design</span>
	</div>
	<!-- /wp:html -->

	<!-- wp:group {"className":"katalyst-gravity-cta__content","layout":{"type":"constrained"}} -->
	<div class="wp-block-group katalyst-gravity-cta__content">
		<!-- wp:paragraph {"className":"katalyst-gravity-cta__eyebrow"} -->
		<p class="katalyst-gravity-cta__eyebrow"><a href="<?php echo esc_url( home_url( '/contact/' ) ); ?>">[ <?php esc_html_e( 'Write a line', 'custom-theme' ); ?> ]</a></p>
		<!-- /wp:paragraph -->

		<!-- wp:heading {"level":2,"className":"katalyst-gravity-cta__title"} -->
		<h2 class="wp-block-heading katalyst-gravity-cta__title"><a href="<?php echo esc_url( home_url( '/contact/' ) ); ?>"><?php esc_html_e( 'Let’s talk about your project', 'custom-theme' ); ?></a></h2>
		<!-- /wp:heading -->
	</div>
	<!-- /wp:group -->
</section>
<!-- /wp:group -->
