<?php
/**
 * Title: Katalyst home page
 * Slug: custom-theme/home-page
 * Categories: custom-theme-pages
 * Description: Editable homepage sections with live services, projects and insights.
 * Viewport Width: 1440
 *
 * @package CustomTheme
 */

$hero_art = array_slice( custom_theme_project_items(), 0, 3 );
$signals  = array(
	array(
		'value' => __( 'Remote-ready', 'custom-theme' ),
		'label' => __( 'Clear communication and visible progress wherever the team is based.', 'custom-theme' ),
	),
	array(
		'value' => __( 'Human-led', 'custom-theme' ),
		'label' => __( 'AI accelerates suitable work, while people remain accountable for decisions and quality.', 'custom-theme' ),
	),
	array(
		'value' => __( 'One team', 'custom-theme' ),
		'label' => __( 'Strategy, design, engineering, launch, and support stay connected around one outcome.', 'custom-theme' ),
	),
	array(
		'value' => __( 'Built to last', 'custom-theme' ),
		'label' => __( 'Maintainable systems, practical documentation, and a responsible ownership handover.', 'custom-theme' ),
	),
);
$technologies = array( 'Angular', 'PHP', 'Python', 'Android', 'React', 'C#', 'C++', 'iOS', 'Vue.js', 'JavaScript', 'Flutter', '.NET' );
?>
<!-- wp:group {"tagName":"section","align":"full","className":"katalyst-page-section katalyst-reference-hero","anchor":"top","metadata":{"name":"Home introduction"},"templateLock":"contentOnly","lock":{"move":true,"remove":true},"layout":{"type":"default"}} -->
<section class="wp-block-group alignfull katalyst-page-section katalyst-reference-hero" id="top">
	<!-- wp:group {"className":"katalyst-reference-hero__media","layout":{"type":"default"}} -->
	<div class="wp-block-group katalyst-reference-hero__media">
		<!-- wp:html --><div class="katalyst-reference-hero__orb"></div><!-- /wp:html -->
		<?php foreach ( $hero_art as $index => $project ) : ?>
			<?php $image_class = 'katalyst-reference-hero__image katalyst-reference-hero__image--' . ( $index + 1 ); ?>
			<!-- wp:image <?php echo wp_json_encode( array( 'sizeSlug' => 'full', 'linkDestination' => 'none', 'className' => $image_class, 'metadata' => array( 'name' => sprintf( __( 'Hero artwork %d', 'custom-theme' ), $index + 1 ) ) ) ); ?> -->
			<figure class="wp-block-image size-full <?php echo esc_attr( $image_class ); ?>"><img src="<?php echo esc_url( $project['image'] ); ?>" alt=""/></figure>
			<!-- /wp:image -->
		<?php endforeach; ?>
	</div>
	<!-- /wp:group -->
	<!-- wp:group {"className":"katalyst-shell katalyst-reference-hero__inner","layout":{"type":"default"}} -->
	<div class="wp-block-group katalyst-shell katalyst-reference-hero__inner">
		<!-- wp:heading {"level":1,"className":"katalyst-block-reveal","metadata":{"name":"Home headline"}} -->
		<h1 class="wp-block-heading katalyst-block-reveal"><?php esc_html_e( 'Software that moves growing businesses forward', 'custom-theme' ); ?></h1>
		<!-- /wp:heading -->
		<!-- wp:paragraph {"className":"katalyst-reference-hero__positioning katalyst-block-reveal","metadata":{"name":"Home description"}} -->
		<p class="katalyst-reference-hero__positioning katalyst-block-reveal"><?php esc_html_e( 'Strategy, design, engineering, and responsible AI focused on useful business results.', 'custom-theme' ); ?></p>
		<!-- /wp:paragraph -->
		<!-- wp:group {"className":"katalyst-reference-hero__controls katalyst-block-reveal","layout":{"type":"default"}} -->
		<div class="wp-block-group katalyst-reference-hero__controls katalyst-block-reveal">
			<!-- wp:group {"className":"katalyst-reference-hero__links","layout":{"type":"default"}} -->
			<div class="wp-block-group katalyst-reference-hero__links">
				<!-- wp:paragraph --><p><a href="<?php echo esc_url( home_url( '/about/' ) ); ?>"><?php esc_html_e( 'Studio', 'custom-theme' ); ?></a></p><!-- /wp:paragraph -->
				<!-- wp:paragraph --><p><a href="<?php echo esc_url( home_url( '/work/' ) ); ?>"><?php esc_html_e( 'Works', 'custom-theme' ); ?></a></p><!-- /wp:paragraph -->
			</div>
			<!-- /wp:group -->
			<!-- wp:paragraph {"className":"katalyst-scroll-link"} -->
			<p class="katalyst-scroll-link"><a href="#about"><?php esc_html_e( 'Scroll to explore', 'custom-theme' ); ?> &darr;</a></p>
			<!-- /wp:paragraph -->
		</div>
		<!-- /wp:group -->
	</div>
	<!-- /wp:group -->
</section>
<!-- /wp:group -->

<!-- wp:group {"tagName":"section","align":"full","className":"katalyst-page-section katalyst-reference-section katalyst-manifest-section","anchor":"about","metadata":{"name":"Our approach"},"templateLock":"contentOnly","lock":{"move":true,"remove":true},"layout":{"type":"default"}} -->
<section class="wp-block-group alignfull katalyst-page-section katalyst-reference-section katalyst-manifest-section" id="about">
	<!-- wp:group {"className":"katalyst-shell","layout":{"type":"default"}} -->
	<div class="wp-block-group katalyst-shell">
		<!-- wp:group {"className":"katalyst-manifest katalyst-block-reveal","layout":{"type":"default"}} -->
		<div class="wp-block-group katalyst-manifest katalyst-block-reveal">
			<!-- wp:paragraph {"className":"katalyst-section-marker"} --><p class="katalyst-section-marker">A/01</p><!-- /wp:paragraph -->
			<!-- wp:paragraph --><p><a href="<?php echo esc_url( home_url( '/about/' ) ); ?>"><?php esc_html_e( 'AI makes production faster. We make sure the right thing gets built.', 'custom-theme' ); ?></a></p><!-- /wp:paragraph -->
		</div>
		<!-- /wp:group -->
		<!-- wp:group {"className":"katalyst-stats-grid","layout":{"type":"default"}} -->
		<div class="wp-block-group katalyst-stats-grid">
			<?php foreach ( $signals as $signal ) : ?>
				<!-- wp:group {"className":"katalyst-stat katalyst-stat--signal katalyst-block-reveal","layout":{"type":"default"}} -->
				<div class="wp-block-group katalyst-stat katalyst-stat--signal katalyst-block-reveal">
					<!-- wp:paragraph --><p><strong><?php echo esc_html( $signal['value'] ); ?></strong></p><!-- /wp:paragraph -->
					<!-- wp:paragraph {"className":"katalyst-stat-description"} --><p class="katalyst-stat-description"><?php echo esc_html( $signal['label'] ); ?></p><!-- /wp:paragraph -->
				</div>
				<!-- /wp:group -->
			<?php endforeach; ?>
		</div>
		<!-- /wp:group -->
	</div>
	<!-- /wp:group -->
</section>
<!-- /wp:group -->

<?php
require __DIR__ . '/outcome-offers.php';
get_template_part( 'template-parts/blocks/services' );
require __DIR__ . '/delivery-proof.php';
?>

<!-- wp:group {"tagName":"section","align":"full","className":"katalyst-page-section katalyst-reference-section katalyst-work-section","anchor":"work","metadata":{"name":"Selected work"},"templateLock":"contentOnly","lock":{"move":true,"remove":true},"layout":{"type":"default"}} -->
<section class="wp-block-group alignfull katalyst-page-section katalyst-reference-section katalyst-work-section" id="work">
	<!-- wp:group {"className":"katalyst-shell","layout":{"type":"default"}} -->
	<div class="wp-block-group katalyst-shell">
		<?php
		get_template_part( 'template-parts/blocks/section-heading', null, array(
			'marker'      => 'W/03',
			'title'       => __( 'Selected work', 'custom-theme' ),
			'title_url'   => home_url( '/work/' ),
			'description' => __( 'A growing collection of product, platform, and brand work. Measurable outcomes are published only where we have permission and evidence.', 'custom-theme' ),
		) );
		?>
		<!-- wp:custom-theme/project-grid /-->
		<!-- wp:paragraph {"className":"katalyst-section-action"} -->
		<p class="katalyst-section-action"><a href="<?php echo esc_url( home_url( '/work/' ) ); ?>"><?php esc_html_e( 'All works', 'custom-theme' ); ?> &#8599;</a></p>
		<!-- /wp:paragraph -->
	</div>
	<!-- /wp:group -->
</section>
<!-- /wp:group -->

<!-- wp:group {"align":"full","className":"katalyst-page-section katalyst-parallax-divider","metadata":{"name":"Team image and message"},"templateLock":"contentOnly","lock":{"move":true,"remove":true},"layout":{"type":"default"}} -->
<div class="wp-block-group alignfull katalyst-page-section katalyst-parallax-divider">
	<!-- wp:image {"sizeSlug":"full","linkDestination":"none","className":"katalyst-parallax-divider__image","metadata":{"name":"Team image"}} -->
	<figure class="wp-block-image size-full katalyst-parallax-divider__image"><img src="<?php echo esc_url( custom_theme_reference_asset_uri( 'services-hero.webp' ) ); ?>" alt=""/></figure>
	<!-- /wp:image -->
	<!-- wp:paragraph --><p><?php esc_html_e( 'Small but powerful team', 'custom-theme' ); ?></p><!-- /wp:paragraph -->
</div>
<!-- /wp:group -->

<?php require __DIR__ . '/ai-approach.php'; ?>

<!-- wp:group {"tagName":"section","align":"full","className":"katalyst-page-section katalyst-reference-section katalyst-tech-section","metadata":{"name":"Technology toolkit"},"templateLock":"contentOnly","lock":{"move":true,"remove":true},"layout":{"type":"default"}} -->
<section class="wp-block-group alignfull katalyst-page-section katalyst-reference-section katalyst-tech-section">
	<!-- wp:group {"className":"katalyst-shell","layout":{"type":"default"}} -->
	<div class="wp-block-group katalyst-shell">
		<?php
		get_template_part( 'template-parts/blocks/section-heading', null, array(
			'marker'      => 'T/04',
			'title'       => __( 'Our tech stack', 'custom-theme' ),
			'description' => __( 'A practical full-stack toolkit selected around the product, the team, and the work that must be maintained after launch.', 'custom-theme' ),
		) );
		?>
		<!-- wp:group {"className":"katalyst-tech-grid","layout":{"type":"default"}} -->
		<div class="wp-block-group katalyst-tech-grid">
			<?php foreach ( $technologies as $technology ) : ?>
				<!-- wp:group {"className":"katalyst-tech-item katalyst-block-reveal","layout":{"type":"default"}} -->
				<div class="wp-block-group katalyst-tech-item katalyst-block-reveal">
					<!-- wp:paragraph {"className":"katalyst-tech-initial"} --><p class="katalyst-tech-initial"><?php echo esc_html( mb_substr( $technology, 0, 1 ) ); ?></p><!-- /wp:paragraph -->
					<!-- wp:paragraph --><p><strong><?php echo esc_html( $technology ); ?></strong></p><!-- /wp:paragraph -->
				</div>
				<!-- /wp:group -->
			<?php endforeach; ?>
		</div>
		<!-- /wp:group -->
	</div>
	<!-- /wp:group -->
</section>
<!-- /wp:group -->

<?php
get_template_part( 'template-parts/blocks/insights' );
require __DIR__ . '/support-plans.php';
get_template_part( 'template-parts/blocks/cta' );
