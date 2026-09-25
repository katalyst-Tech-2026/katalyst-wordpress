<?php
/**
 * Reference-inspired project call to action.
 *
 * @package CustomTheme
 */

$labels = array(
	'Web design',
	'Brand strategy',
	'3D models',
	'Interactions',
	'UI/UX',
	'Guidelines',
	'App design',
	'Packaging',
	'Development',
	'Print design',
	'Branding',
	'Applications',
	'Visual identity',
	'Logo design',
);
?>
<section class="katalyst-gravity-cta" data-reveal>
	<div class="katalyst-gravity-cta__objects" aria-hidden="true">
		<?php foreach ( $labels as $label ) : ?>
			<span class="katalyst-gravity-cta__object"><?php echo esc_html( $label ); ?></span>
		<?php endforeach; ?>
	</div>
	<div class="katalyst-gravity-cta__content">
		<p class="katalyst-gravity-cta__eyebrow">
			<a href="<?php echo esc_url( home_url( '/contact/' ) ); ?>">[ <?php esc_html_e( 'Write a line', 'custom-theme' ); ?> ]</a>
		</p>
		<h2 class="katalyst-gravity-cta__title">
			<a href="<?php echo esc_url( home_url( '/contact/' ) ); ?>"><?php esc_html_e( 'Let’s talk about your project', 'custom-theme' ); ?></a>
		</h2>
	</div>
</section>
