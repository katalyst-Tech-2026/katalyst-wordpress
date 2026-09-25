<?php
/**
 * Reference-inspired front page.
 *
 * @package CustomTheme
 */

$services = custom_theme_service_items();
$projects = custom_theme_project_items();
$hero_art = array_slice( $projects, 0, 3 );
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
$technologies = array(
	'Angular',
	'PHP',
	'Python',
	'Android',
	'React',
	'C#',
	'C++',
	'iOS',
	'Vue.js',
	'JavaScript',
	'Flutter',
	'.NET',
);

get_header();
?>
<section class="katalyst-reference-hero" id="top">
	<div class="katalyst-reference-hero__media" aria-hidden="true" data-hero-media>
		<div class="katalyst-reference-hero__orb"></div>
		<?php foreach ( $hero_art as $index => $project ) : ?>
			<img
				class="katalyst-reference-hero__image katalyst-reference-hero__image--<?php echo esc_attr( (string) ( $index + 1 ) ); ?>"
				src="<?php echo esc_url( $project['image'] ); ?>"
				alt=""
				width="960"
				height="720"
			>
		<?php endforeach; ?>
	</div>

	<div class="katalyst-shell katalyst-reference-hero__inner">
		<h1 data-reveal><?php esc_html_e( 'Software that moves growing businesses forward', 'custom-theme' ); ?></h1>
		<p class="katalyst-reference-hero__positioning" data-reveal>
			<?php esc_html_e( 'Strategy, design, engineering, and responsible AI focused on useful business results.', 'custom-theme' ); ?>
		</p>

		<div class="katalyst-reference-hero__controls" data-reveal>
			<div class="katalyst-reference-hero__links">
				<a href="<?php echo esc_url( home_url( '/about/' ) ); ?>"><?php esc_html_e( 'Studio', 'custom-theme' ); ?></a>
				<a href="<?php echo esc_url( home_url( '/work/' ) ); ?>"><?php esc_html_e( 'Works', 'custom-theme' ); ?></a>
			</div>
			<a class="katalyst-scroll-link" href="#about">
				<?php esc_html_e( 'Scroll to explore', 'custom-theme' ); ?>
				<span aria-hidden="true">&darr;</span>
			</a>
		</div>
	</div>
</section>

<section class="katalyst-reference-section katalyst-manifest-section" id="about">
	<div class="katalyst-shell">
		<div class="katalyst-manifest" data-reveal>
			<p class="katalyst-section-marker">A/01</p>
			<p>
				<a href="<?php echo esc_url( home_url( '/about/' ) ); ?>">
					<?php esc_html_e( 'AI makes production faster. We make sure the right thing gets built.', 'custom-theme' ); ?>
				</a>
			</p>
		</div>

		<div class="katalyst-stats-grid">
			<?php foreach ( $signals as $signal ) : ?>
				<div class="katalyst-stat katalyst-stat--signal" data-reveal>
					<strong><?php echo esc_html( $signal['value'] ); ?></strong>
					<span><?php echo esc_html( $signal['label'] ); ?></span>
				</div>
			<?php endforeach; ?>
		</div>
	</div>
</section>

<?php get_template_part( 'template-parts/reference/outcome-offers' ); ?>

<?php
get_template_part(
	'template-parts/reference/service-list',
	null,
	array(
		'services' => $services,
	)
);

get_template_part( 'template-parts/reference/proof' );
?>

<section class="katalyst-reference-section katalyst-work-section" id="work">
	<div class="katalyst-shell">
		<div class="katalyst-section-heading" data-reveal>
			<p class="katalyst-section-marker">W/03</p>
			<div>
				<h2><a href="<?php echo esc_url( home_url( '/work/' ) ); ?>"><?php esc_html_e( 'Selected work', 'custom-theme' ); ?></a></h2>
				<p><?php esc_html_e( 'A growing collection of product, platform, and brand work. Measurable outcomes are published only where we have permission and evidence.', 'custom-theme' ); ?></p>
			</div>
		</div>

		<?php
		get_template_part(
			'template-parts/reference/project-grid',
			null,
			array(
				'projects' => $projects,
			)
		);
		?>

		<p class="katalyst-section-action">
			<a href="<?php echo esc_url( home_url( '/work/' ) ); ?>">
				<?php esc_html_e( 'All works', 'custom-theme' ); ?>
				<span aria-hidden="true">&nearr;</span>
			</a>
		</p>
	</div>
</section>

<div
	class="katalyst-parallax-divider"
	style="--divider-image: url('<?php echo esc_url( custom_theme_reference_asset_uri( 'services-hero.webp' ) ); ?>');"
	aria-hidden="true"
>
	<div class="katalyst-parallax-divider__image"></div>
	<p><?php esc_html_e( 'Small but powerful team', 'custom-theme' ); ?></p>
</div>

<?php get_template_part( 'template-parts/reference/ai-approach' ); ?>

<section class="katalyst-reference-section katalyst-tech-section">
	<div class="katalyst-shell">
		<div class="katalyst-section-heading" data-reveal>
			<p class="katalyst-section-marker">T/04</p>
			<div>
				<h2><?php esc_html_e( 'Our tech stack', 'custom-theme' ); ?></h2>
				<p><?php esc_html_e( 'A practical full-stack toolkit selected around the product, the team, and the work that must be maintained after launch.', 'custom-theme' ); ?></p>
			</div>
		</div>

		<div class="katalyst-tech-grid">
			<?php foreach ( $technologies as $technology ) : ?>
				<div class="katalyst-tech-item" data-reveal>
					<span aria-hidden="true"><?php echo esc_html( mb_substr( $technology, 0, 1 ) ); ?></span>
					<strong><?php echo esc_html( $technology ); ?></strong>
				</div>
			<?php endforeach; ?>
		</div>
	</div>
</section>

<section class="katalyst-reference-section katalyst-insights-section">
	<div class="katalyst-shell">
		<div class="katalyst-section-heading katalyst-section-heading--action" data-reveal>
			<p class="katalyst-section-marker">I/05</p>
			<div>
				<h2><a href="<?php echo esc_url( home_url( '/insights/' ) ); ?>"><?php esc_html_e( 'Recent insights', 'custom-theme' ); ?></a></h2>
				<a class="katalyst-text-link" href="<?php echo esc_url( home_url( '/insights/' ) ); ?>">
					<?php esc_html_e( 'News overview', 'custom-theme' ); ?>
					<span aria-hidden="true">&nearr;</span>
				</a>
			</div>
		</div>

		<?php get_template_part( 'template-parts/reference/insights-grid', null, array( 'limit' => 3 ) ); ?>
	</div>
</section>

<?php get_template_part( 'template-parts/reference/support-plans' ); ?>

<?php custom_theme_render_supplementary_page_content(); ?>

<?php
get_template_part( 'template-parts/reference/cta' );
get_footer();
