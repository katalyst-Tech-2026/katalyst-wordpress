<?php
/**
 * Seed the local WordPress site with the Katalyst agency information architecture.
 *
 * Run with:
 * docker compose --profile tools run --rm -T wpcli eval-file scripts/seed-local-content.php
 */

$site_host = wp_parse_url( home_url(), PHP_URL_HOST );

if (
	'local' !== wp_get_environment_type()
	|| ! in_array( $site_host, array( 'localhost', '127.0.0.1' ), true )
) {
	WP_CLI::error( 'This seed script only runs for the local WordPress site.' );
}

/**
 * Return registered theme pattern content.
 */
function katalyst_seed_pattern( string $slug ): string {
	$pattern = WP_Block_Patterns_Registry::get_instance()->get_registered( $slug );

	if ( is_array( $pattern ) && ! empty( $pattern['content'] ) ) {
		return (string) $pattern['content'];
	}

	$theme_prefix = get_stylesheet() . '/';

	if ( ! str_starts_with( $slug, $theme_prefix ) ) {
		WP_CLI::error( sprintf( 'Required block pattern is not registered: %s', $slug ) );
	}

	$pattern_name = substr( $slug, strlen( $theme_prefix ) );
	$pattern_path = get_theme_file_path( 'patterns/' . sanitize_file_name( $pattern_name ) . '.php' );

	if ( ! is_readable( $pattern_path ) ) {
		WP_CLI::error( sprintf( 'Required block pattern could not be read: %s', $slug ) );
	}

	ob_start();
	include $pattern_path;

	return (string) ob_get_clean();
}

/**
 * Create a missing local page without overwriting manager edits.
 */
function katalyst_seed_page( string $title, string $slug, string $content = '' ): int {
	$existing = get_page_by_path( $slug, OBJECT, 'page' );

	if ( $existing instanceof WP_Post ) {
		return $existing->ID;
	}

	$post     = array(
		'post_title'   => $title,
		'post_name'    => $slug,
		'post_content' => $content,
		'post_status'  => 'publish',
		'post_type'    => 'page',
	);

	$page_id = wp_insert_post( $post, true );

	if ( is_wp_error( $page_id ) ) {
		WP_CLI::error( $page_id->get_error_message() );
	}

	return (int) $page_id;
}

$home_content     = '';
$services_content = '';
$work_content     = '';
$contact_content  = '';

$planner_content = '<!-- wp:shortcode {"className":"alignwide"} -->[katalyst_project_planner]<!-- /wp:shortcode -->';

$home_id     = katalyst_seed_page( 'Home', 'home', $home_content );
$services_id = katalyst_seed_page( 'Services', 'services', $services_content );
$work_id     = katalyst_seed_page( 'Works', 'work', $work_content );
$about_id    = katalyst_seed_page( 'About', 'about' );
$team_id     = katalyst_seed_page( 'Team', 'team' );
$insights_id = katalyst_seed_page( 'Insights', 'insights' );
$planner_id  = katalyst_seed_page( 'Project Planner', 'project-planner', $planner_content );
$contact_id  = katalyst_seed_page( 'Contact', 'contact', $contact_content );

update_option( 'blogname', 'Katalyst Technologies' );
update_option( 'blogdescription', 'Software, AI and digital products built around useful business outcomes.' );
update_option( 'show_on_front', 'page' );
update_option( 'page_on_front', $home_id );
update_option( 'page_for_posts', $insights_id );
update_option( 'permalink_structure', '/%postname%/' );

custom_theme_migrate_editable_pages();

$menu_name = 'Primary menu';
$menu      = wp_get_nav_menu_object( $menu_name );
$menu_id   = $menu instanceof WP_Term ? (int) $menu->term_id : wp_create_nav_menu( $menu_name );

if ( is_wp_error( $menu_id ) ) {
	WP_CLI::error( $menu_id->get_error_message() );
}

foreach ( wp_get_nav_menu_items( $menu_id ) ?: array() as $item ) {
	wp_delete_post( $item->ID, true );
}

foreach (
	array(
		'Home'            => $home_id,
		'Works'           => $work_id,
		'About'           => $about_id,
		'Team'            => $team_id,
		'Insights'        => $insights_id,
		'Services'        => $services_id,
		'Project planner' => $planner_id,
		'Contact'         => $contact_id,
	) as $label => $page_id
) {
	wp_update_nav_menu_item(
		$menu_id,
		0,
		array(
			'menu-item-object-id' => $page_id,
			'menu-item-object'    => 'page',
			'menu-item-title'     => $label,
			'menu-item-type'      => 'post_type',
			'menu-item-status'    => 'publish',
		)
	);
}

$locations            = get_theme_mod( 'nav_menu_locations', array() );
$locations['primary'] = $menu_id;
set_theme_mod( 'nav_menu_locations', $locations );

$sample_page = get_page_by_path( 'sample-page', OBJECT, 'page' );
if ( $sample_page instanceof WP_Post && 'Sample Page' === $sample_page->post_title ) {
	wp_delete_post( $sample_page->ID, true );
}

$hello_world = get_page_by_path( 'hello-world', OBJECT, 'post' );
if ( $hello_world instanceof WP_Post && 'Hello world!' === $hello_world->post_title ) {
	wp_delete_post( $hello_world->ID, true );
}

flush_rewrite_rules();

WP_CLI::success(
	sprintf(
		'Seeded Katalyst Technologies locally: Home %d, Services %d, Work %d, About %d, Team %d, Insights %d, Project Planner %d, Contact %d.',
		$home_id,
		$services_id,
		$work_id,
		$about_id,
		$team_id,
		$insights_id,
		$planner_id,
		$contact_id
	)
);
