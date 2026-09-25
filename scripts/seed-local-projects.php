<?php
/**
 * Seed local portfolio projects.
 *
 * Run with:
 * docker compose --profile tools run --rm -T wpcli eval-file scripts/seed-local-projects.php
 */

$site_host = wp_parse_url( home_url(), PHP_URL_HOST );

if (
	'local' !== wp_get_environment_type()
	|| ! in_array( $site_host, array( 'localhost', '127.0.0.1' ), true )
) {
	WP_CLI::error( 'This seed script only runs for the local WordPress site.' );
}

if (
	! post_type_exists( 'katalyst_project' )
	|| ! taxonomy_exists( 'project_category' )
	|| ! taxonomy_exists( 'project_tag' )
) {
	WP_CLI::error( 'Activate the Katalyst Projects plugin before seeding projects.' );
}

$projects = array(
	array(
		'title'       => 'Illustrations setting',
		'slug'        => 'illustrations-setting',
		'description' => 'A flexible visual system built to give campaign ideas a distinctive and reusable identity.',
		'categories'  => array( 'Branding', 'Photography' ),
		'tags'        => array( 'Design', 'Illustrations', 'Packaging', 'Marketing' ),
	),
	array(
		'title'       => 'Interactive concept',
		'slug'        => 'interactive-concept',
		'description' => 'An exploratory digital experience shaped around clear interaction, motion, and product storytelling.',
		'categories'  => array( 'Web Design', 'Development' ),
		'tags'        => array( 'UI/UX', 'Development', 'Brand' ),
	),
	array(
		'title'       => 'Creative studio template',
		'slug'        => 'creative-studio-template',
		'description' => 'A modular studio website balancing editorial typography with a fast, responsive project showcase.',
		'categories'  => array( 'Web Design', 'Branding' ),
		'tags'        => array( 'Brand', 'Marketing', 'Website' ),
	),
	array(
		'title'       => 'Brand identity system',
		'slug'        => 'brand-identity-system',
		'description' => 'A coherent identity toolkit designed to stay recognisable across products, campaigns, and teams.',
		'categories'  => array( 'Branding' ),
		'tags'        => array( 'Brand', 'Identity', 'Strategy' ),
	),
	array(
		'title'       => 'Motion design reel',
		'slug'        => 'motion-design-reel',
		'description' => 'A motion language that turns product moments into memorable, energetic brand expressions.',
		'categories'  => array( '3D & Motion' ),
		'tags'        => array( 'Motion', 'Brand', 'Direction' ),
	),
	array(
		'title'       => 'Digital product launch',
		'slug'        => 'digital-product-launch',
		'description' => 'A connected launch system bringing product positioning, web experience, and campaign execution together.',
		'categories'  => array( 'Web Design', 'Development' ),
		'tags'        => array( 'Product', 'Development', 'Launch' ),
	),
);

foreach ( $projects as $index => $project ) {
	$existing = get_page_by_path( $project['slug'], OBJECT, 'katalyst_project' );
	$content  = sprintf(
		'<!-- wp:paragraph {"fontSize":"lead"} --><p class="has-lead-font-size">%s</p><!-- /wp:paragraph -->',
		esc_html( $project['description'] )
	);
	$post     = array(
		'post_title'   => $project['title'],
		'post_name'    => $project['slug'],
		'post_excerpt' => $project['description'],
		'post_content' => $content,
		'post_status'  => 'publish',
		'post_type'    => 'katalyst_project',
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

	foreach (
		array(
			'project_category' => $project['categories'],
			'project_tag'      => $project['tags'],
		) as $taxonomy => $terms
	) {
		$result = wp_set_object_terms( (int) $post_id, $terms, $taxonomy );

		if ( is_wp_error( $result ) ) {
			WP_CLI::error( $result->get_error_message() );
		}
	}
}

WP_CLI::success( 'Published 6 local portfolio projects.' );
