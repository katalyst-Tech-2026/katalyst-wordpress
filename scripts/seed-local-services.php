<?php
/**
 * Seed local service entries and connect them to the Services overview.
 *
 * Run with:
 * docker compose --profile tools run --rm -T wpcli eval-file scripts/seed-local-services.php
 */

$site_host = wp_parse_url( home_url(), PHP_URL_HOST );

if (
	'local' !== wp_get_environment_type()
	|| ! in_array( $site_host, array( 'localhost', '127.0.0.1' ), true )
) {
	WP_CLI::error( 'This seed script only runs for the local WordPress site.' );
}

if ( ! post_type_exists( 'service' ) || ! taxonomy_exists( 'service_capability' ) ) {
	WP_CLI::error( 'Activate the Katalyst Services plugin before seeding services.' );
}

$services = array(
	array(
		'title'        => 'Software development',
		'slug'         => 'software-development',
		'description'  => 'Transforming concepts into seamless, future-ready digital products that evolve with your business.',
		'capabilities' => array( 'Technology', 'Architecture', 'Collaboration', 'Performance' ),
	),
	array(
		'title'        => 'Web app development',
		'slug'         => 'web-app-development',
		'description'  => 'Elegant, high-speed web experiences that feel effortless and refined.',
		'capabilities' => array( 'Frontend', 'Backend', 'Interactions', 'Usability', 'Motion' ),
	),
	array(
		'title'        => 'Mobile app development',
		'slug'         => 'mobile-app-development',
		'description'  => 'Designing fluid mobile experiences that inspire creativity.',
		'capabilities' => array( 'Interface', 'Gesture', 'Animation', 'Product design' ),
	),
	array(
		'title'        => 'UI/UX design',
		'slug'         => 'ui-ux-design',
		'description'  => 'Blending clarity and emotion into experiences that feel beautifully simple.',
		'capabilities' => array( 'Prototype', 'Layout', 'Typography', 'Interaction', 'User flow' ),
	),
	array(
		'title'        => 'Software testing',
		'slug'         => 'software-testing',
		'description'  => 'Perfecting every detail to ensure precision, stability, and confidence in every click.',
		'capabilities' => array( 'Quality', 'Automation', 'Reliability', 'Refinement' ),
	),
	array(
		'title'        => 'Generative AI development',
		'slug'         => 'generative-ai-development',
		'description'  => 'Merging creativity and intelligence to build systems that imagine and evolve.',
		'capabilities' => array( 'Machine learning', 'Innovation', 'Neural networks', 'Automation', 'Future tech' ),
	),
	array(
		'title'        => 'Software consultancy',
		'slug'         => 'software-consultancy',
		'description'  => 'Turning raw information into clear, powerful insights that drive smart decisions.',
		'capabilities' => array( 'Analytics', 'Pipelines', 'Cloud', 'Visualization', 'Structure' ),
	),
);

foreach ( $services as $index => $service ) {
	$existing = get_page_by_path( $service['slug'], OBJECT, 'service' );
	$content  = sprintf(
		'<!-- wp:paragraph {"fontSize":"lead","textColor":"muted"} --><p class="has-muted-color has-text-color has-lead-font-size">%s</p><!-- /wp:paragraph -->',
		esc_html( $service['description'] )
	);
	$post     = array(
		'post_title'   => $service['title'],
		'post_name'    => $service['slug'],
		'post_excerpt' => $service['description'],
		'post_content' => $content,
		'post_status'  => 'publish',
		'post_type'    => 'service',
		'menu_order'   => $index + 1,
	);

	if ( $existing instanceof WP_Post ) {
		$post['ID'] = $existing->ID;
		$post_id    = wp_update_post( $post, true );
	} else {
		$post_id = wp_insert_post( $post, true );
	}

	if ( is_wp_error( $post_id ) ) {
		WP_CLI::error( $post_id->get_error_message() );
	}

	$terms = wp_set_object_terms(
		(int) $post_id,
		$service['capabilities'],
		'service_capability'
	);

	if ( is_wp_error( $terms ) ) {
		WP_CLI::error( $terms->get_error_message() );
	}
}

$services_page = get_page_by_path( 'services', OBJECT, 'page' );

if ( ! $services_page instanceof WP_Post ) {
	WP_CLI::error( 'The Services overview page could not be found.' );
}

$pattern_path = get_theme_file_path( 'patterns/services-query.php' );

if ( ! is_readable( $pattern_path ) ) {
	WP_CLI::error( 'The dynamic Services directory pattern could not be read.' );
}

ob_start();
include $pattern_path;
$pattern_content = (string) ob_get_clean();

$replacement_blocks = array_values(
	array_filter(
		parse_blocks( $pattern_content ),
		static fn ( array $block ): bool => 'core/query' === ( $block['blockName'] ?? null )
	)
);

if ( 1 !== count( $replacement_blocks ) ) {
	WP_CLI::error( 'The Services directory pattern must contain exactly one Query Loop block.' );
}

$blocks      = parse_blocks( $services_page->post_content );
$match_count = 0;

foreach ( $blocks as $index => $block ) {
	$class_name = $block['attrs']['className'] ?? '';
	$is_query   = (
		'core/query' === ( $block['blockName'] ?? null )
		&& is_string( $class_name )
		&& in_array(
			'katalyst-services-query',
			preg_split( '/\s+/', trim( $class_name ) ) ?: array(),
			true
		)
	);

	if ( $is_query || str_contains( serialize_block( $block ), 'katalyst-service-card' ) ) {
		$blocks[ $index ] = $replacement_blocks[0];
		++$match_count;
	}
}

if ( $match_count > 1 ) {
	WP_CLI::error( 'More than one service directory was found on the Services page.' );
}

if ( 0 === $match_count ) {
	array_splice( $blocks, min( 1, count( $blocks ) ), 0, $replacement_blocks );
}

foreach ( $blocks as $index => $block ) {
	if ( 'core/paragraph' !== ( $block['blockName'] ?? null ) ) {
		continue;
	}

	$blocks[ $index ] = parse_blocks(
		'<!-- wp:paragraph {"fontSize":"lead","textColor":"muted"} --><p class="has-muted-color has-text-color has-lead-font-size">Concrete capabilities for teams that need to plan, ship, and improve digital products without the usual handoff friction.</p><!-- /wp:paragraph -->'
	)[0];
	break;
}

$result = wp_update_post(
	array(
		'ID'           => $services_page->ID,
		'post_content' => serialize_blocks( $blocks ),
	),
	true
);

if ( is_wp_error( $result ) ) {
	WP_CLI::error( $result->get_error_message() );
}

flush_rewrite_rules();

WP_CLI::success( 'Published 7 services and connected them to the Services overview.' );
