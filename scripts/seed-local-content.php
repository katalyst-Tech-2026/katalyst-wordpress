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

	if ( ! is_array( $pattern ) || empty( $pattern['content'] ) ) {
		WP_CLI::error( sprintf( 'Required block pattern is not registered: %s', $slug ) );
	}

	return (string) $pattern['content'];
}

/**
 * Create or update a local page by slug.
 */
function katalyst_seed_page( string $title, string $slug, string $content = '' ): int {
	$existing = get_page_by_path( $slug, OBJECT, 'page' );
	$post     = array(
		'post_title'   => $title,
		'post_name'    => $slug,
		'post_content' => $content,
		'post_status'  => 'publish',
		'post_type'    => 'page',
	);

	if ( $existing instanceof WP_Post ) {
		$post['ID'] = $existing->ID;
		$page_id    = wp_update_post( $post, true );
	} else {
		$page_id = wp_insert_post( $post, true );
	}

	if ( is_wp_error( $page_id ) ) {
		WP_CLI::error( $page_id->get_error_message() );
	}

	return (int) $page_id;
}

$home_content = implode(
	"\n\n",
	array(
		katalyst_seed_pattern( 'custom-theme/agency-hero' ),
		katalyst_seed_pattern( 'custom-theme/services-grid' ),
		katalyst_seed_pattern( 'custom-theme/process' ),
		katalyst_seed_pattern( 'custom-theme/project-cta' ),
	)
);

$services_content = implode(
	"\n\n",
	array(
		'<!-- wp:paragraph {"fontSize":"lead","textColor":"muted"} --><p class="has-muted-color has-text-color has-lead-font-size">We bring strategy, creative thinking and engineering together so growing companies can move from uncertainty to a clear, useful result.</p><!-- /wp:paragraph -->',
		katalyst_seed_pattern( 'custom-theme/services-grid' ),
		katalyst_seed_pattern( 'custom-theme/process' ),
		katalyst_seed_pattern( 'custom-theme/project-cta' ),
	)
);

$work_content = implode(
	"\n\n",
	array(
		katalyst_seed_pattern( 'custom-theme/work-intro' ),
		katalyst_seed_pattern( 'custom-theme/project-cta' ),
	)
);

$about_content = implode(
	"\n\n",
	array(
		'<!-- wp:paragraph {"fontSize":"lead","textColor":"muted"} --><p class="has-muted-color has-text-color has-lead-font-size">Katalyst Technologies helps startups and growing businesses make clearer decisions, create stronger experiences and build technology that earns its place.</p><!-- /wp:paragraph -->',
		katalyst_seed_pattern( 'custom-theme/principles' ),
		katalyst_seed_pattern( 'custom-theme/project-cta' ),
	)
);

$contact_content = implode(
	"\n\n",
	array(
		'<!-- wp:paragraph {"fontSize":"lead","textColor":"muted"} --><p class="has-muted-color has-text-color has-lead-font-size">Tell us what you are building, what is getting in the way and what a successful outcome would mean for your business.</p><!-- /wp:paragraph -->',
		'<!-- wp:separator {"backgroundColor":"line","className":"is-style-wide"} --><hr class="wp-block-separator has-text-color has-line-color has-alpha-channel-opacity has-line-background-color has-background is-style-wide"/><!-- /wp:separator -->',
		'<!-- wp:heading {"level":2} --><h2 class="wp-block-heading">Project enquiry form coming next</h2><!-- /wp:heading -->',
		'<!-- wp:paragraph {"textColor":"muted"} --><p class="has-muted-color has-text-color">The enquiry workflow will be added after we confirm the fields, destination email and consent requirements.</p><!-- /wp:paragraph -->',
	)
);

$home_id     = katalyst_seed_page( 'Home', 'home', $home_content );
$services_id = katalyst_seed_page( 'Services', 'services', $services_content );
$work_id     = katalyst_seed_page( 'Work', 'work', $work_content );
$about_id    = katalyst_seed_page( 'About', 'about', $about_content );
$insights_id = katalyst_seed_page( 'Insights', 'insights' );
$contact_id  = katalyst_seed_page( 'Contact', 'contact', $contact_content );

update_option( 'blogname', 'Katalyst Technologies' );
update_option( 'blogdescription', 'Strategy, design and technology for ambitious businesses.' );
update_option( 'show_on_front', 'page' );
update_option( 'page_on_front', $home_id );
update_option( 'page_for_posts', $insights_id );
update_option( 'permalink_structure', '/%postname%/' );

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
		'Services'        => $services_id,
		'Work'            => $work_id,
		'About'           => $about_id,
		'Insights'        => $insights_id,
		'Start a project' => $contact_id,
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
		'Seeded Katalyst Technologies locally: Home %d, Services %d, Work %d, About %d, Insights %d, Contact %d.',
		$home_id,
		$services_id,
		$work_id,
		$about_id,
		$insights_id,
		$contact_id
	)
);
