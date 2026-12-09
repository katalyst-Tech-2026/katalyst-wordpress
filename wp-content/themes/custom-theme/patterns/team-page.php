<?php
/**
 * Title: Katalyst team page
 * Slug: custom-theme/team-page
 * Categories: custom-theme-pages
 * Description: The complete Team page with arch-card member grid and values section.
 * Viewport Width: 1440
 *
 * @package CustomTheme
 */

$values = array(
	array(
		'title' => __( 'Senior by default', 'custom-theme' ),
		'copy'  => __( 'Everyone on the team carries full ownership of their work. We do not assign junior resources to senior problems.', 'custom-theme' ),
	),
	array(
		'title' => __( 'Remote and focused', 'custom-theme' ),
		'copy'  => __( 'We work remotely across time zones, which means we have learned to communicate clearly, document decisions, and ship without hand-holding.', 'custom-theme' ),
	),
	array(
		'title' => __( 'Transparent delivery', 'custom-theme' ),
		'copy'  => __( 'Clients see real progress, not polished status updates. We share what is working, what has changed, and what comes next.', 'custom-theme' ),
	),
);

get_template_part( 'template-parts/blocks/page-hero', null, array(
	'name'        => __( 'Team introduction', 'custom-theme' ),
	'eyebrow'     => __( 'Team', 'custom-theme' ),
	'title'       => __( 'The people who do the work', 'custom-theme' ),
	'description' => __( 'A small, senior team of designers, engineers, and strategists. We stay close to every project so quality is never delegated away.', 'custom-theme' ),
	'anchor'      => 'members',
) );
?>

<!-- How we work -->
<!-- wp:group {"tagName":"section","align":"full","className":"katalyst-team-section katalyst-reference-section katalyst-team-values-section","anchor":"values","metadata":{"name":"How we work"},"templateLock":"contentOnly","lock":{"move":true,"remove":true},"layout":{"type":"default"}} -->
<section class="wp-block-group alignfull katalyst-team-section katalyst-reference-section katalyst-team-values-section" id="values">
	<div class="katalyst-shell katalyst-team-values-inner">
		<div class="katalyst-team-values-label katalyst-block-reveal">
			<h2><?php esc_html_e( 'How we work', 'custom-theme' ); ?></h2>
			<p><?php esc_html_e( 'What you can expect on every Katalyst project.', 'custom-theme' ); ?></p>
		</div>
		<div class="katalyst-team-values-rows katalyst-block-reveal">
			<?php foreach ( $values as $value ) : ?>
			<div class="katalyst-team-values-row">
				<h3><?php echo esc_html( $value['title'] ); ?></h3>
				<p><?php echo esc_html( $value['copy'] ); ?></p>
			</div>
			<?php endforeach; ?>
		</div>
	</div>
</section>
<!-- /wp:group -->

<!-- CTA -->
<!-- wp:group {"align":"full","className":"katalyst-team-section katalyst-about-cta katalyst-block-reveal","metadata":{"name":"Project call to action"},"templateLock":"contentOnly","lock":{"move":true,"remove":true},"layout":{"type":"default"}} -->
<div class="wp-block-group alignfull katalyst-team-section katalyst-about-cta katalyst-block-reveal">
	<?php require __DIR__ . '/project-cta.php'; ?>
</div>
<!-- /wp:group -->
