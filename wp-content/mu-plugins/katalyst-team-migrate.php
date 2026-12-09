<?php
/**
 * One-time team member migration page.
 *
 * Visit /wp-admin/admin.php?page=katalyst-team-migrate&key=run-team-migration
 * while logged in as an administrator to create Brian's profile.
 *
 * DELETE THIS FILE after a successful run.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action( 'admin_menu', static function (): void {
	add_management_page(
		'Team Migration',
		'Team Migration',
		'manage_options',
		'katalyst-team-migrate',
		'katalyst_run_team_migration'
	);
} );

function katalyst_run_team_migration(): void {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( 'Unauthorised.' );
	}

	echo '<div class="wrap"><h1>Team Member Migration</h1>';

	// Require a confirmation key in the URL to avoid accidental runs.
	$key = sanitize_text_field( $_GET['key'] ?? '' );
	if ( 'run-team-migration' !== $key ) {
		echo '<p>Add <code>?page=katalyst-team-migrate&key=run-team-migration</code> to the URL to run the migration.</p>';
		echo '</div>';
		return;
	}

	if ( ! post_type_exists( 'katalyst_member' ) ) {
		echo '<p style="color:red;">❌ katalyst_member post type not registered. Is the custom-theme active?</p></div>';
		return;
	}

	// ── Resolve project IDs by slug ──────────────────────────────────────────
	$project_slugs = array(
		'digital-product-launch'   => 'Lead Developer',
		'creative-studio-template' => 'Full-Stack Developer',
		'interactive-concept'      => 'Frontend Developer',
		'brand-identity-system'    => 'Technical Consultant',
	);
	$projects = array();
	foreach ( $project_slugs as $slug => $role ) {
		$p = get_page_by_path( $slug, OBJECT, 'katalyst_project' );
		if ( $p instanceof WP_Post && 'publish' === $p->post_status ) {
			$projects[] = array( 'projectId' => $p->ID, 'role' => $role );
			echo '<p>✅ Project found: <strong>' . esc_html( $p->post_title ) . '</strong> — ' . esc_html( $role ) . '</p>';
		} else {
			echo '<p>⚠️ Project not found or not published: <code>' . esc_html( $slug ) . '</code></p>';
		}
	}

	// ── Create / update Brian ────────────────────────────────────────────────
	$bio = '<p>WordPress Developer and Full-Stack Engineer with 8+ years of experience building, customising and maintaining WordPress applications, developing custom themes and plugins, and troubleshooting complex web application issues for international clients. Strong expertise in PHP, JavaScript, React, TypeScript, MySQL, REST APIs and WooCommerce, with hands-on experience in Gutenberg, modern frontend tooling, Local By Flywheel development environments and automated deployment workflows.</p><p>Experienced in building API-driven applications, integrating Cloudflare Workers and AI services, and implementing secure, maintainable WordPress solutions. Combines practical software engineering experience with strong technical support capabilities, including root-cause analysis, performance optimisation, production debugging and customer-facing technical communication.</p>';

	$existing  = get_page_by_path( 'brian-onochie-azukaeme', OBJECT, 'katalyst_member' );
	$post_data = array(
		'post_title'   => 'Brian Onochie Azukaeme',
		'post_name'    => 'brian-onochie-azukaeme',
		'post_content' => $bio,
		'post_status'  => 'publish',
		'post_type'    => 'katalyst_member',
		'menu_order'   => 1,
	);

	if ( $existing instanceof WP_Post ) {
		$post_data['ID'] = $existing->ID;
		$post_id         = wp_update_post( $post_data, true );
		$action          = 'updated';
	} else {
		$post_id = wp_insert_post( $post_data, true );
		$action  = 'created';
	}

	if ( is_wp_error( $post_id ) ) {
		echo '<p style="color:red;">❌ Failed: ' . esc_html( $post_id->get_error_message() ) . '</p></div>';
		return;
	}

	$post_id = (int) $post_id;

	// ── Save all meta ────────────────────────────────────────────────────────
	update_post_meta( $post_id, '_katalyst_member_role',       'WordPress Developer | Full-Stack Engineer | Technical Support Specialist' );
	update_post_meta( $post_id, '_katalyst_member_email',      'onochieazukaeme@gmail.com' );
	update_post_meta( $post_id, '_katalyst_member_resume_url', '' );
	update_post_meta( $post_id, '_katalyst_member_github',     'https://github.com/madfury94' );
	update_post_meta( $post_id, '_katalyst_member_linkedin',   'https://www.linkedin.com/in/azukaeme-brian-4329b0246' );
	update_post_meta( $post_id, '_katalyst_member_twitter',    'https://x.com/i_amfury' );

	update_post_meta( $post_id, '_katalyst_member_skills', wp_json_encode( array(
		array( 'name' => 'PHP',                'color' => '#6366f1' ),
		array( 'name' => 'JavaScript',         'color' => '#f59e0b' ),
		array( 'name' => 'TypeScript',         'color' => '#3b82f6' ),
		array( 'name' => 'React',              'color' => '#06b6d4' ),
		array( 'name' => 'Next.js',            'color' => '#121212' ),
		array( 'name' => 'WordPress',          'color' => '#0ea5e9' ),
		array( 'name' => 'WooCommerce',        'color' => '#8b5cf6' ),
		array( 'name' => 'Shopify',            'color' => '#22c55e' ),
		array( 'name' => 'Gutenberg',          'color' => '#3b82f6' ),
		array( 'name' => 'MySQL',              'color' => '#f97316' ),
		array( 'name' => 'REST APIs',          'color' => '#6366f1' ),
		array( 'name' => 'Cloudflare Workers', 'color' => '#f97316' ),
		array( 'name' => 'Cloudflare D1',      'color' => '#f97316' ),
		array( 'name' => 'Workers AI',         'color' => '#8b5cf6' ),
		array( 'name' => 'Git',                'color' => '#ef4444' ),
		array( 'name' => 'GitHub Actions',     'color' => '#121212' ),
		array( 'name' => 'WP-CLI',             'color' => '#0ea5e9' ),
		array( 'name' => 'Vite',               'color' => '#a855f7' ),
		array( 'name' => 'Tailwind CSS',       'color' => '#06b6d4' ),
		array( 'name' => 'Bootstrap',          'color' => '#8b5cf6' ),
		array( 'name' => 'Linux',              'color' => '#f59e0b' ),
		array( 'name' => 'SSH',                'color' => '#6b7280' ),
		array( 'name' => 'cPanel',             'color' => '#ff6c2f' ),
		array( 'name' => 'Figma',              'color' => '#ec4899' ),
	) ) );

	update_post_meta( $post_id, '_katalyst_member_experience', wp_json_encode( array(
		array(
			'jobTitle' => 'Web Developer & Project Manager', 'company' => 'Yoodule',
			'location' => 'USA (Remote)', 'employmentType' => 'contract',
			'startDate' => '2025-07', 'endDate' => '2026-06', 'isCurrent' => false,
			'description' => 'Coordinated technical delivery across WordPress, Next.js and Shopify projects, working with developers and designers. Contributed to technical decisions and implementation planning to ensure project requirements were translated into functional solutions.',
			'skills' => 'WordPress, Next.js, Shopify',
		),
		array(
			'jobTitle' => 'Senior Full-Stack WordPress Developer & Technical Support Specialist', 'company' => 'DailyRazor LLC',
			'location' => 'Remote (USA)', 'employmentType' => 'full-time',
			'startDate' => '2024-08', 'endDate' => '', 'isCurrent' => true,
			'description' => 'Developed and maintained WordPress websites, custom functionality and API-driven applications for international clients. Reduced customer response time from 8 hours to 2 hours and improved ticket resolution time by 60%.',
			'skills' => 'WordPress, PHP, JavaScript, MySQL, Cloudflare, WP-CLI, cPanel',
		),
		array(
			'jobTitle' => 'WordPress Developer / Technical Support Engineer', 'company' => 'Solution Media Global LTD',
			'location' => 'Remote (Dubai)', 'employmentType' => 'contract',
			'startDate' => '2024-06', 'endDate' => '2025-01', 'isCurrent' => false,
			'description' => 'Developed and maintained WordPress websites while supporting clients with technical guidance and documentation.',
			'skills' => 'WordPress, PHP, Technical SEO, Performance Optimization, Client Support',
		),
		array(
			'jobTitle' => 'Frontend Developer & UI/UX Project Lead', 'company' => 'WildStream Music NG',
			'location' => 'Abuja, Nigeria', 'employmentType' => 'full-time',
			'startDate' => '2015-04', 'endDate' => '2022-01', 'isCurrent' => false,
			'description' => 'Coordinated frontend execution and end-to-end design implementation for a music-streaming platform.',
			'skills' => 'JavaScript, React, HTML5, CSS3, UI/UX Design, Responsive Design',
		),
		array(
			'jobTitle' => 'Freelance Web Developer & Technical Consultant', 'company' => 'Remote',
			'location' => 'Remote', 'employmentType' => 'freelance',
			'startDate' => '2014-01', 'endDate' => '', 'isCurrent' => true,
			'description' => 'Provide WordPress development, technical troubleshooting and consulting services for businesses and digital teams.',
			'skills' => 'WordPress, Technical SEO, Security, Server Migrations',
		),
	) ) );

	update_post_meta( $post_id, '_katalyst_member_education', wp_json_encode( array(
		array( 'degree' => 'Bachelor of Computer Science',    'institution' => 'Madonna University',      'location' => 'Nigeria', 'startYear' => '2011', 'endYear' => '2015' ),
		array( 'degree' => 'Digital Marketing Certification', 'institution' => 'Aptech Computer Education', 'location' => 'Nigeria', 'startYear' => '2020', 'endYear' => '2021' ),
	) ) );

	update_post_meta( $post_id, '_katalyst_member_projects', wp_json_encode( $projects ) );

	flush_rewrite_rules( false );

	$permalink = get_permalink( $post_id );

	echo '<hr>';
	echo '<p style="color:green;font-size:1.1em;">✅ Brian <strong>' . esc_html( $action ) . '</strong> (ID ' . $post_id . ')</p>';
	echo '<p><a href="' . esc_url( $permalink ) . '" target="_blank">' . esc_html( $permalink ) . '</a></p>';
	echo '<p style="color:red;font-weight:bold;">⚠️ Now delete <code>wp-content/mu-plugins/katalyst-team-migrate.php</code> from the server and from your repository.</p>';
	echo '</div>';
}
