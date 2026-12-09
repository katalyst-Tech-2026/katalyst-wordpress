<?php
/**
 * Team member post type, loaded by the theme's functions.php.
 *
 * @package KatalystTeam
 */

declare(strict_types=1);

namespace Katalyst\Team;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( class_exists( Team_Member_Post_Type::class, false ) ) {
	return;
}

require_once __DIR__ . '/includes/class-team-member-meta.php';
require_once __DIR__ . '/includes/class-team-member-post-type.php';

( new Team_Member_Post_Type() )->register();

/**
 * One-time REST endpoint to seed Brian's profile on production.
 * Remove the add_action block below after a successful run.
 *
 * Trigger from the browser console while logged into wp-admin:
 *
 *   fetch('/wp-json/katalyst/v1/migrate-team', {
 *     method: 'POST',
 *     headers: { 'X-WP-Nonce': wpApiSettings.nonce }
 *   }).then(r => r.json()).then(console.log);
 */
add_action( 'rest_api_init', static function (): void {
	register_rest_route(
		'katalyst/v1',
		'/migrate-team',
		array(
			'methods'             => 'POST',
			'callback'            => static function (): \WP_REST_Response {
				if ( ! current_user_can( 'manage_options' ) ) {
					return new \WP_REST_Response( array( 'error' => 'Unauthorised.' ), 403 );
				}

				// Resolve project IDs by slug.
				$project_slugs = array(
					'digital-product-launch'   => 'Lead Developer',
					'creative-studio-template' => 'Full-Stack Developer',
					'interactive-concept'      => 'Frontend Developer',
					'brand-identity-system'    => 'Technical Consultant',
				);
				$projects = array();
				$project_log = array();
				foreach ( $project_slugs as $slug => $role ) {
					$p = get_page_by_path( $slug, OBJECT, 'katalyst_project' );
					if ( $p instanceof \WP_Post && 'publish' === $p->post_status ) {
						$projects[]    = array( 'projectId' => $p->ID, 'role' => $role );
						$project_log[] = $p->post_title . ' → ' . $role;
					} else {
						$project_log[] = 'NOT FOUND: ' . $slug;
					}
				}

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

				if ( $existing instanceof \WP_Post ) {
					$post_data['ID'] = $existing->ID;
					$post_id         = wp_update_post( $post_data, true );
					$action          = 'updated';
				} else {
					$post_id = wp_insert_post( $post_data, true );
					$action  = 'created';
				}

				if ( is_wp_error( $post_id ) ) {
					return new \WP_REST_Response( array( 'error' => $post_id->get_error_message() ), 500 );
				}

				$post_id = (int) $post_id;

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
						'description' => 'Coordinated technical delivery across WordPress, Next.js and Shopify projects.',
						'skills' => 'WordPress, Next.js, Shopify',
					),
					array(
						'jobTitle' => 'Senior Full-Stack WordPress Developer & Technical Support Specialist', 'company' => 'DailyRazor LLC',
						'location' => 'Remote (USA)', 'employmentType' => 'full-time',
						'startDate' => '2024-08', 'endDate' => '', 'isCurrent' => true,
						'description' => 'Developed and maintained WordPress websites and API-driven applications for international clients. Reduced customer response time from 8 hours to 2 hours and improved ticket resolution time by 60%.',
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
					array( 'degree' => 'Bachelor of Computer Science',    'institution' => 'Madonna University',       'location' => 'Nigeria', 'startYear' => '2011', 'endYear' => '2015' ),
					array( 'degree' => 'Digital Marketing Certification', 'institution' => 'Aptech Computer Education', 'location' => 'Nigeria', 'startYear' => '2020', 'endYear' => '2021' ),
				) ) );

				update_post_meta( $post_id, '_katalyst_member_projects', wp_json_encode( $projects ) );

				flush_rewrite_rules( false );

				return new \WP_REST_Response( array(
					'action'      => $action,
					'id'          => $post_id,
					'url'         => get_permalink( $post_id ),
					'projects'    => $project_log,
					'next_step'   => 'Remove the add_action( rest_api_init ) block from inc/team/bootstrap.php',
				), 200 );
			},
			'permission_callback' => static fn() => is_user_logged_in() && current_user_can( 'manage_options' ),
		)
	);
} );
