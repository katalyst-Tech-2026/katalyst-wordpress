<?php
/**
 * Title: About Katalyst
 * Slug: custom-theme/about-page
 * Categories: custom-theme-pages
 * Description: The complete About page, with editable content and protected section layouts.
 * Viewport Width: 1440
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
?>
<!-- wp:group {"tagName":"header","align":"full","className":"katalyst-about-section katalyst-page-hero","metadata":{"name":"About introduction"},"templateLock":"contentOnly","lock":{"move":true,"remove":true},"layout":{"type":"default"}} -->
<header class="wp-block-group alignfull katalyst-about-section katalyst-page-hero">
	<!-- wp:group {"className":"katalyst-shell katalyst-page-hero__inner","layout":{"type":"default"}} -->
	<div class="wp-block-group katalyst-shell katalyst-page-hero__inner">
		<!-- wp:group {"className":"katalyst-page-hero__copy katalyst-block-reveal","layout":{"type":"default"}} -->
		<div class="wp-block-group katalyst-page-hero__copy katalyst-block-reveal">
			<!-- wp:paragraph {"className":"katalyst-page-hero__eyebrow","metadata":{"name":"Breadcrumb"}} -->
			<p class="katalyst-page-hero__eyebrow"><a href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'Home', 'custom-theme' ); ?></a> / <?php esc_html_e( 'Studio', 'custom-theme' ); ?></p>
			<!-- /wp:paragraph -->
			<!-- wp:heading {"level":1,"metadata":{"name":"About headline"}} -->
			<h1 class="wp-block-heading"><?php esc_html_e( 'A focused software partner for growing businesses', 'custom-theme' ); ?></h1>
			<!-- /wp:heading -->
			<!-- wp:paragraph {"className":"katalyst-page-hero__description","metadata":{"name":"About description"}} -->
			<p class="katalyst-page-hero__description"><?php esc_html_e( 'Katalyst helps growing businesses turn ambitious ideas and inefficient processes into dependable digital products, clearer operations, and maintainable systems.', 'custom-theme' ); ?></p>
			<!-- /wp:paragraph -->
			<!-- wp:paragraph {"className":"katalyst-scroll-link","metadata":{"name":"Explore link"}} -->
			<p class="katalyst-scroll-link"><a href="#process"><?php esc_html_e( 'Scroll to explore', 'custom-theme' ); ?> &darr;</a></p>
			<!-- /wp:paragraph -->
		</div>
		<!-- /wp:group -->
	</div>
	<!-- /wp:group -->
</header>
<!-- /wp:group -->

<!-- wp:group {"tagName":"section","align":"full","className":"katalyst-about-section katalyst-reference-section katalyst-about-intro","anchor":"process","metadata":{"name":"How we work"},"templateLock":"contentOnly","lock":{"move":true,"remove":true},"layout":{"type":"default"}} -->
<section class="wp-block-group alignfull katalyst-about-section katalyst-reference-section katalyst-about-intro" id="process">
	<!-- wp:group {"className":"katalyst-shell","layout":{"type":"default"}} -->
	<div class="wp-block-group katalyst-shell">
		<!-- wp:paragraph {"className":"katalyst-about-manifest katalyst-block-reveal","metadata":{"name":"Our approach"}} -->
		<p class="katalyst-about-manifest katalyst-block-reveal"><?php esc_html_e( 'Clear thinking, careful design, and dependable engineering—accelerated by AI, never replaced by it.', 'custom-theme' ); ?></p>
		<!-- /wp:paragraph -->
		<!-- wp:group {"className":"katalyst-process-grid","layout":{"type":"default"}} -->
		<div class="wp-block-group katalyst-process-grid">
			<?php foreach ( $process as $index => $step ) : ?>
				<!-- wp:group {"tagName":"article","className":"katalyst-process-card katalyst-block-reveal","layout":{"type":"default"}} -->
				<article class="wp-block-group katalyst-process-card katalyst-block-reveal">
					<!-- wp:paragraph {"className":"katalyst-section-marker"} -->
					<p class="katalyst-section-marker"><?php echo esc_html( str_pad( (string) ( $index + 1 ), 2, '0', STR_PAD_LEFT ) ); ?></p>
					<!-- /wp:paragraph -->
					<!-- wp:heading -->
					<h2 class="wp-block-heading"><?php echo esc_html( $step['title'] ); ?></h2>
					<!-- /wp:heading -->
					<!-- wp:paragraph -->
					<p><?php echo esc_html( $step['copy'] ); ?></p>
					<!-- /wp:paragraph -->
					<!-- wp:paragraph {"metadata":{"name":"Duration"}} -->
					<p><strong><?php echo esc_html( $step['duration'] ); ?></strong></p>
					<!-- /wp:paragraph -->
				</article>
				<!-- /wp:group -->
			<?php endforeach; ?>
		</div>
		<!-- /wp:group -->
	</div>
	<!-- /wp:group -->
</section>
<!-- /wp:group -->

<!-- wp:group {"tagName":"section","align":"full","className":"katalyst-about-section katalyst-reference-section katalyst-milestones-section","metadata":{"name":"Our milestones"},"templateLock":"contentOnly","lock":{"move":true,"remove":true},"layout":{"type":"default"}} -->
<section class="wp-block-group alignfull katalyst-about-section katalyst-reference-section katalyst-milestones-section">
	<!-- wp:group {"className":"katalyst-shell","layout":{"type":"default"}} -->
	<div class="wp-block-group katalyst-shell">
		<!-- wp:group {"className":"katalyst-section-heading katalyst-block-reveal","layout":{"type":"default"}} -->
		<div class="wp-block-group katalyst-section-heading katalyst-block-reveal">
			<!-- wp:paragraph {"className":"katalyst-section-marker"} --><p class="katalyst-section-marker">M/02</p><!-- /wp:paragraph -->
			<!-- wp:group {"layout":{"type":"default"}} -->
			<div class="wp-block-group">
				<!-- wp:heading --><h2 class="wp-block-heading"><?php esc_html_e( 'Our milestones', 'custom-theme' ); ?></h2><!-- /wp:heading -->
				<!-- wp:paragraph --><p><?php esc_html_e( 'A steady progression built through client trust, stronger systems, and increasingly connected disciplines.', 'custom-theme' ); ?></p><!-- /wp:paragraph -->
			</div>
			<!-- /wp:group -->
		</div>
		<!-- /wp:group -->
		<!-- wp:group {"tagName":"ol","className":"katalyst-milestone-list","layout":{"type":"default"}} -->
		<ol class="wp-block-group katalyst-milestone-list">
			<?php foreach ( $milestones as $milestone ) : ?>
				<!-- wp:group {"tagName":"li","className":"katalyst-block-reveal","layout":{"type":"default"}} -->
				<li class="wp-block-group katalyst-block-reveal">
					<!-- wp:paragraph {"className":"katalyst-milestone-year","metadata":{"name":"Year"}} -->
					<p class="katalyst-milestone-year"><?php echo esc_html( $milestone['year'] ); ?></p>
					<!-- /wp:paragraph -->
					<!-- wp:heading {"level":3} --><h3 class="wp-block-heading"><?php echo esc_html( $milestone['title'] ); ?></h3><!-- /wp:heading -->
					<!-- wp:list {"className":"katalyst-tag-list"} -->
					<ul class="wp-block-list katalyst-tag-list">
						<?php foreach ( $milestone['tags'] as $tag ) : ?>
							<!-- wp:list-item --><li><?php echo esc_html( $tag ); ?></li><!-- /wp:list-item -->
						<?php endforeach; ?>
					</ul>
					<!-- /wp:list -->
				</li>
				<!-- /wp:group -->
			<?php endforeach; ?>
		</ol>
		<!-- /wp:group -->
	</div>
	<!-- /wp:group -->
</section>
<!-- /wp:group -->

<!-- wp:group {"tagName":"section","align":"full","className":"katalyst-about-section katalyst-reference-section katalyst-disciplines-section","metadata":{"name":"The team"},"templateLock":"contentOnly","lock":{"move":true,"remove":true},"layout":{"type":"default"}} -->
<section class="wp-block-group alignfull katalyst-about-section katalyst-reference-section katalyst-disciplines-section">
	<!-- wp:group {"className":"katalyst-shell","layout":{"type":"default"}} -->
	<div class="wp-block-group katalyst-shell">
		<!-- wp:group {"className":"katalyst-section-heading katalyst-block-reveal","layout":{"type":"default"}} -->
		<div class="wp-block-group katalyst-section-heading katalyst-block-reveal">
			<!-- wp:paragraph {"className":"katalyst-section-marker"} --><p class="katalyst-section-marker">T/03</p><!-- /wp:paragraph -->
			<!-- wp:group {"layout":{"type":"default"}} -->
			<div class="wp-block-group">
				<!-- wp:heading --><h2 class="wp-block-heading"><?php esc_html_e( 'Small, senior, connected', 'custom-theme' ); ?></h2><!-- /wp:heading -->
				<!-- wp:paragraph --><p><?php esc_html_e( 'The people shaping the direction stay close to the work through delivery.', 'custom-theme' ); ?></p><!-- /wp:paragraph -->
			</div>
			<!-- /wp:group -->
		</div>
		<!-- /wp:group -->
		<!-- wp:group {"className":"katalyst-discipline-grid","layout":{"type":"default"}} -->
		<div class="wp-block-group katalyst-discipline-grid">
			<?php foreach ( $disciplines as $discipline ) : ?>
				<!-- wp:group {"tagName":"article","className":"katalyst-block-reveal","layout":{"type":"default"}} -->
				<article class="wp-block-group katalyst-block-reveal">
					<!-- wp:heading {"level":3} --><h3 class="wp-block-heading"><?php echo esc_html( $discipline['title'] ); ?></h3><!-- /wp:heading -->
					<!-- wp:paragraph --><p><?php echo esc_html( $discipline['copy'] ); ?></p><!-- /wp:paragraph -->
				</article>
				<!-- /wp:group -->
			<?php endforeach; ?>
		</div>
		<!-- /wp:group -->
	</div>
	<!-- /wp:group -->
</section>
<!-- /wp:group -->

<!-- wp:group {"align":"full","className":"katalyst-about-section katalyst-about-cta katalyst-block-reveal","metadata":{"name":"Project call to action"},"templateLock":"contentOnly","lock":{"move":true,"remove":true},"layout":{"type":"default"}} -->
<div class="wp-block-group alignfull katalyst-about-section katalyst-about-cta katalyst-block-reveal">
	<?php require __DIR__ . '/project-cta.php'; ?>
</div>
<!-- /wp:group -->
