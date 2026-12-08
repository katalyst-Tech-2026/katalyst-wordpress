<?php
/**
 * Seed local team members.
 *
 * Run with:
 * docker compose --profile tools run --rm -T wpcli eval-file scripts/seed-local-team.php
 */

$site_host = wp_parse_url( home_url(), PHP_URL_HOST );

if (
	'local' !== wp_get_environment_type()
	|| ! in_array( $site_host, array( 'localhost', '127.0.0.1' ), true )
) {
	WP_CLI::error( 'This seed script only runs for the local WordPress site.' );
}

if ( ! post_type_exists( 'katalyst_member' ) ) {
	WP_CLI::error( 'Activate the Katalyst theme before seeding team members.' );
}

$members = array(
	array(
		'title'  => 'Oluwaseun Adeyemi',
		'slug'   => 'oluwaseun-adeyemi',
		'role'   => 'Founder & Lead Engineer',
		'bio'    => 'Oluwaseun leads product strategy and engineering, bringing a decade of experience building scalable web systems for growing businesses.',
		'skills' => 'Strategy, Engineering, Architecture',
		'order'  => 1,
	),
	array(
		'title'  => 'Amara Okonkwo',
		'slug'   => 'amara-okonkwo',
		'role'   => 'Design Lead',
		'bio'    => 'Amara shapes the visual identity and user experience across every project, ensuring clarity and craft at every touchpoint.',
		'skills' => 'UI Design, UX Research, Branding',
		'order'  => 2,
	),
	array(
		'title'  => 'Chidi Nwosu',
		'slug'   => 'chidi-nwosu',
		'role'   => 'Full-Stack Developer',
		'bio'    => 'Chidi builds the systems that power client products, with deep expertise in WordPress, APIs, and cloud infrastructure.',
		'skills' => 'WordPress, APIs, DevOps',
		'order'  => 3,
	),
	array(
		'title'  => 'Fatima Al-Hassan',
		'slug'   => 'fatima-al-hassan',
		'role'   => 'Project & Client Lead',
		'bio'    => 'Fatima keeps delivery on track and clients informed, translating complex requirements into clear milestones and outcomes.',
		'skills' => 'Delivery, Communication, Planning',
		'order'  => 4,
	),
);

$count = 0;

foreach ( $members as $member ) {
	$existing = get_page_by_path( $member['slug'], OBJECT, 'katalyst_member' );

	$post = array(
		'post_title'   => $member['title'],
		'post_name'    => $member['slug'],
		'post_excerpt' => $member['bio'],
		'post_status'  => 'publish',
		'post_type'    => 'katalyst_member',
		'menu_order'   => $member['order'],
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

	update_post_meta( (int) $post_id, '_katalyst_member_role', $member['role'] );
	update_post_meta( (int) $post_id, '_katalyst_member_skills', $member['skills'] );

	++$count;
}

WP_CLI::success( sprintf( 'Published %d team members.', $count ) );
