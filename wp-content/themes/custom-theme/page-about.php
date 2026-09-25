<?php
/**
 * About page template.
 *
 * @package CustomTheme
 */

$process = array(
	array(
		'title'    => __( 'Strategy', 'custom-theme' ),
		'duration' => __( '1–2 weeks', 'custom-theme' ),
		'copy'     => __( 'We clarify the opportunity, the audience, and the decisions that must be made before delivery starts.', 'custom-theme' ),
	),
	array(
		'title'    => __( 'Design', 'custom-theme' ),
		'duration' => __( 'Around 2 weeks', 'custom-theme' ),
		'copy'     => __( 'We turn direction into a coherent experience, test the important journeys, and establish the visual system.', 'custom-theme' ),
	),
	array(
		'title'    => __( 'Development', 'custom-theme' ),
		'duration' => __( '3–4 weeks', 'custom-theme' ),
		'copy'     => __( 'We build, validate, and launch with maintainability, performance, accessibility, and future growth in view.', 'custom-theme' ),
	),
);
$milestones = array(
	array( 'year' => '2018', 'title' => __( 'Studio founded', 'custom-theme' ), 'tags' => array( 'Branding', 'Strategy' ) ),
	array( 'year' => '2019', 'title' => __( 'First enterprise client', 'custom-theme' ), 'tags' => array( 'Web design', 'Development' ) ),
	array( 'year' => '2020', 'title' => __( 'Expanded the delivery team', 'custom-theme' ), 'tags' => array( 'Growth', 'Culture' ) ),
	array( 'year' => '2021', 'title' => __( 'Launched our internal design system', 'custom-theme' ), 'tags' => array( 'UI/UX', 'Systems' ) ),
	array( 'year' => '2022', 'title' => __( 'Fifty projects delivered', 'custom-theme' ), 'tags' => array( 'Milestone', 'Delivery' ) ),
	array( 'year' => '2024', 'title' => __( 'Reintroduced the studio as Katalyst', 'custom-theme' ), 'tags' => array( 'Branding', 'Identity' ) ),
	array( 'year' => '2025', 'title' => __( 'Working with clients worldwide', 'custom-theme' ), 'tags' => array( 'Global', 'Growth' ) ),
);
$disciplines = array(
	array(
		'title' => __( 'Strategy and product', 'custom-theme' ),
		'copy'  => __( 'Framing problems, shaping priorities, and creating a practical route from idea to outcome.', 'custom-theme' ),
	),
	array(
		'title' => __( 'Design and experience', 'custom-theme' ),
		'copy'  => __( 'Building clear identities and interfaces that help people understand, trust, and use the product.', 'custom-theme' ),
	),
	array(
		'title' => __( 'Engineering and quality', 'custom-theme' ),
		'copy'  => __( 'Delivering resilient web and software systems with performance, accessibility, and maintainability built in.', 'custom-theme' ),
	),
);

get_header();

get_template_part(
	'template-parts/reference/page-hero',
	null,
	array(
		'eyebrow'     => __( 'Studio', 'custom-theme' ),
		'title'       => __( 'A focused software partner for growing businesses', 'custom-theme' ),
		'description' => __( 'Katalyst helps growing businesses turn ambitious ideas and inefficient processes into dependable digital products, clearer operations, and maintainable systems.', 'custom-theme' ),
		'anchor'      => 'process',
	)
);
?>
<section class="katalyst-reference-section katalyst-about-intro" id="process">
	<div class="katalyst-shell">
		<p class="katalyst-about-manifest" data-reveal>
			<?php esc_html_e( 'Clear thinking, careful design, and dependable engineering—accelerated by AI, never replaced by it.', 'custom-theme' ); ?>
		</p>

		<div class="katalyst-process-grid">
			<?php foreach ( $process as $index => $step ) : ?>
				<article class="katalyst-process-card" data-reveal>
					<p class="katalyst-section-marker"><?php echo esc_html( str_pad( (string) ( $index + 1 ), 2, '0', STR_PAD_LEFT ) ); ?></p>
					<h2><?php echo esc_html( $step['title'] ); ?></h2>
					<p><?php echo esc_html( $step['copy'] ); ?></p>
					<strong><?php echo esc_html( $step['duration'] ); ?></strong>
				</article>
			<?php endforeach; ?>
		</div>
	</div>
</section>

<section class="katalyst-reference-section katalyst-milestones-section">
	<div class="katalyst-shell">
		<div class="katalyst-section-heading" data-reveal>
			<p class="katalyst-section-marker">M/02</p>
			<div>
				<h2><?php esc_html_e( 'Our milestones', 'custom-theme' ); ?></h2>
				<p><?php esc_html_e( 'A steady progression built through client trust, stronger systems, and increasingly connected disciplines.', 'custom-theme' ); ?></p>
			</div>
		</div>

		<ol class="katalyst-milestone-list">
			<?php foreach ( $milestones as $milestone ) : ?>
				<li data-reveal>
					<time><?php echo esc_html( $milestone['year'] ); ?></time>
					<h3><?php echo esc_html( $milestone['title'] ); ?></h3>
					<ul class="katalyst-tag-list">
						<?php foreach ( $milestone['tags'] as $tag ) : ?>
							<li><?php echo esc_html( $tag ); ?></li>
						<?php endforeach; ?>
					</ul>
				</li>
			<?php endforeach; ?>
		</ol>
	</div>
</section>

<section class="katalyst-reference-section katalyst-disciplines-section">
	<div class="katalyst-shell">
		<div class="katalyst-section-heading" data-reveal>
			<p class="katalyst-section-marker">T/03</p>
			<div>
				<h2><?php esc_html_e( 'Small, senior, connected', 'custom-theme' ); ?></h2>
				<p><?php esc_html_e( 'The people shaping the direction stay close to the work through delivery.', 'custom-theme' ); ?></p>
			</div>
		</div>

		<div class="katalyst-discipline-grid">
			<?php foreach ( $disciplines as $discipline ) : ?>
				<article data-reveal>
					<span aria-hidden="true">&nearr;</span>
					<h3><?php echo esc_html( $discipline['title'] ); ?></h3>
					<p><?php echo esc_html( $discipline['copy'] ); ?></p>
				</article>
			<?php endforeach; ?>
		</div>
	</div>
</section>
<?php
custom_theme_render_supplementary_page_content();
get_template_part( 'template-parts/reference/cta' );
get_footer();
