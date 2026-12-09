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
		'title'      => 'Brian Onochie Azukaeme',
		'slug'       => 'brian-onochie-azukaeme',
		'role'       => 'WordPress Developer | Full-Stack Engineer | Technical Support Specialist',
		'bio'        => '<p>WordPress Developer and Full-Stack Engineer with 8+ years of experience building, customising and maintaining WordPress applications, developing custom themes and plugins, and troubleshooting complex web application issues for international clients. Strong expertise in PHP, JavaScript, React, TypeScript, MySQL, REST APIs and WooCommerce, with hands-on experience in Gutenberg, modern frontend tooling, Local By Flywheel development environments and automated deployment workflows.</p><p>Experienced in building API-driven applications, integrating Cloudflare Workers and AI services, and implementing secure, maintainable WordPress solutions. Combines practical software engineering experience with strong technical support capabilities, including root-cause analysis, performance optimisation, production debugging and customer-facing technical communication.</p>',
		'email'      => 'onochieazukaeme@gmail.com',
		'github'     => 'https://github.com/madfury94',
		'linkedin'   => 'https://www.linkedin.com/in/azukaeme-brian-4329b0246',
		'twitter'    => 'https://x.com/i_amfury',
		'skills'     => json_encode(
			array(
				array( 'name' => 'PHP', 'color' => '#6366f1' ),
				array( 'name' => 'JavaScript', 'color' => '#f59e0b' ),
				array( 'name' => 'TypeScript', 'color' => '#3b82f6' ),
				array( 'name' => 'React', 'color' => '#06b6d4' ),
				array( 'name' => 'Next.js', 'color' => '#121212' ),
				array( 'name' => 'WordPress', 'color' => '#0ea5e9' ),
				array( 'name' => 'WooCommerce', 'color' => '#8b5cf6' ),
				array( 'name' => 'Shopify', 'color' => '#22c55e' ),
				array( 'name' => 'Gutenberg', 'color' => '#3b82f6' ),
				array( 'name' => 'MySQL', 'color' => '#f97316' ),
				array( 'name' => 'REST APIs', 'color' => '#6366f1' ),
				array( 'name' => 'Cloudflare Workers', 'color' => '#f97316' ),
				array( 'name' => 'Cloudflare D1', 'color' => '#f97316' ),
				array( 'name' => 'Workers AI', 'color' => '#8b5cf6' ),
				array( 'name' => 'Git', 'color' => '#ef4444' ),
				array( 'name' => 'GitHub Actions', 'color' => '#121212' ),
				array( 'name' => 'WP-CLI', 'color' => '#0ea5e9' ),
				array( 'name' => 'Vite', 'color' => '#a855f7' ),
				array( 'name' => 'Tailwind CSS', 'color' => '#06b6d4' ),
				array( 'name' => 'Bootstrap', 'color' => '#8b5cf6' ),
				array( 'name' => 'Linux', 'color' => '#f59e0b' ),
				array( 'name' => 'SSH', 'color' => '#6b7280' ),
				array( 'name' => 'cPanel', 'color' => '#ff6c2f' ),
				array( 'name' => 'Figma', 'color' => '#ec4899' ),
			)
		),
		'experience' => json_encode(
			array(
				array(
					'jobTitle'       => 'Web Developer & Project Manager',
					'company'        => 'Yoodule',
					'location'       => 'USA (Remote)',
					'employmentType' => 'contract',
					'startDate'      => '2025-07',
					'endDate'        => '2026-06',
					'isCurrent'      => false,
					'description'    => 'Coordinated technical delivery across WordPress, Next.js and Shopify projects, working with developers and designers. Contributed to technical decisions and implementation planning to ensure project requirements were translated into functional solutions. Maintained technical documentation, code review records and release notes to support reliable project delivery.',
					'skills'         => 'WordPress, Next.js, Shopify',
				),
				array(
					'jobTitle'       => 'Senior Full-Stack WordPress Developer & Technical Support Specialist',
					'company'        => 'DailyRazor LLC',
					'location'       => 'Remote (USA)',
					'employmentType' => 'full-time',
					'startDate'      => '2024-08',
					'endDate'        => '2026-11',
					'isCurrent'      => true,
					'description'    => 'Developed and maintained WordPress websites, custom functionality and API-driven applications for international clients. Investigated and resolved complex WordPress, WooCommerce, hosting, DNS, SSL and application-related issues. Troubleshot REST API integrations, authentication failures, database connectivity problems and application behaviour. Used server logs, browser developer tools, SSH, cPanel, WP-CLI and database diagnostics to identify root causes. Reduced customer response time from 8 hours to 2 hours and improved ticket resolution time by 60%.',
					'skills'         => 'WordPress, PHP, JavaScript, MySQL, Cloudflare, WP-CLI, cPanel',
				),
				array(
					'jobTitle'       => 'WordPress Developer / Technical Support Engineer',
					'company'        => 'Solution Media Global LTD',
					'location'       => 'Remote (Dubai)',
					'employmentType' => 'contract',
					'startDate'      => '2024-06',
					'endDate'        => '2025-01',
					'isCurrent'      => false,
					'description'    => 'Developed and maintained WordPress websites while supporting clients with technical guidance and documentation. Improved responsive layouts, website structure, usability and frontend performance. Troubleshot website issues and provided technical documentation and implementation guidance.',
					'skills'         => 'WordPress, PHP, Technical SEO, Performance Optimization, Client Support',
				),
				array(
					'jobTitle'       => 'Frontend Developer & UI/UX Project Lead',
					'company'        => 'WildStream Music NG',
					'location'       => 'Abuja, Nigeria',
					'employmentType' => 'full-time',
					'startDate'      => '2015-04',
					'endDate'        => '2022-01',
					'isCurrent'      => false,
					'description'    => 'Coordinated frontend execution and end-to-end design implementation for a music-streaming platform. Helped develop a user-friendly platform that enabled upcoming artists to register and upload media. Collaborated with developers to ensure accurate implementation of design systems and interface layouts.',
					'skills'         => 'JavaScript, React, HTML5, CSS3, UI/UX Design, Responsive Design',
				),
				array(
					'jobTitle'       => 'Freelance Web Developer & Technical Consultant',
					'company'        => 'Remote',
					'location'       => 'Remote',
					'employmentType' => 'freelance',
					'startDate'      => '2014-01',
					'endDate'        => '',
					'isCurrent'      => true,
					'description'    => 'Provide WordPress development, technical troubleshooting and consulting services for businesses and digital teams. Deliver end-to-end website development, custom functionality and infrastructure solutions. Consult on technical SEO, website performance, security hardening and server migrations.',
					'skills'         => 'WordPress, Technical SEO, Security, Server Migrations',
				),
			)
		),
		'education'  => json_encode(
			array(
				array(
					'degree'      => 'Bachelor of Computer Science',
					'institution' => 'Madonna University',
					'location'    => 'Nigeria',
					'startYear'   => '2011',
					'endYear'     => '2015',
				),
				array(
					'degree'      => 'Digital Marketing Certification',
					'institution' => 'Aptech Computer Education',
					'location'    => 'Nigeria',
					'startYear'   => '2020',
					'endYear'     => '2021',
				),
			)
		),
		'projects'   => json_encode(
			array(
				array( 'projectId' => 44, 'role' => 'Lead Developer' ),
				array( 'projectId' => 41, 'role' => 'Full-Stack Developer' ),
				array( 'projectId' => 40, 'role' => 'Frontend Developer' ),
				array( 'projectId' => 42, 'role' => 'Technical Consultant' ),
			)
		),
		'order'      => 1,
	),
	array(
		'title'      => 'Amara Okonkwo',
		'slug'       => 'amara-okonkwo',
		'role'       => 'Design Lead',
		'bio'        => '<p>Amara shapes the visual identity and user experience across every project, ensuring clarity and craft at every touchpoint. With a background spanning brand identity, digital product design, and motion, she brings a holistic eye to every brief.</p>',
		'resume_url' => '',
		'github'     => '',
		'linkedin'   => 'https://linkedin.com/in/example',
		'twitter'    => 'https://x.com/example',
		'skills'     => json_encode(
			array(
				array( 'name' => 'UI Design', 'color' => '#ec4899' ),
				array( 'name' => 'UX Research', 'color' => '#f59e0b' ),
				array( 'name' => 'Branding', 'color' => '#10b981' ),
				array( 'name' => 'Figma', 'color' => '#8b5cf6' ),
				array( 'name' => 'Motion', 'color' => '#ef4444' ),
			)
		),
		'experience' => json_encode(
			array(
				array(
					'jobTitle'       => 'Design Lead',
					'company'        => 'Katalyst Technologies',
					'location'       => 'Remote',
					'employmentType' => 'full-time',
					'startDate'      => '2020-07',
					'endDate'        => '',
					'isCurrent'      => true,
					'description'    => 'Owns the end-to-end design process for all client products, from discovery and wireframing through to high-fidelity delivery and design system maintenance.',
					'skills'         => 'Figma, Tailwind CSS, Storybook',
				),
				array(
					'jobTitle'       => 'Product Designer',
					'company'        => 'Luma Studio',
					'location'       => 'Abuja, Nigeria',
					'employmentType' => 'full-time',
					'startDate'      => '2017-01',
					'endDate'        => '2020-06',
					'isCurrent'      => false,
					'description'    => 'Designed digital and print materials for a portfolio of consumer brands, with a focus on mobile-first web experiences.',
					'skills'         => 'Sketch, Adobe XD, Illustrator',
				),
			)
		),
		'order'      => 2,
	),
	array(
		'title'      => 'Chidi Nwosu',
		'slug'       => 'chidi-nwosu',
		'role'       => 'Full-Stack Developer',
		'bio'        => '<p>Chidi builds the systems that power client products, with deep expertise in WordPress, APIs, and cloud infrastructure. He thrives at the intersection of backend reliability and frontend performance, and has a particular interest in developer experience tooling.</p>',
		'resume_url' => 'https://example.com/resume.pdf',
		'github'     => 'https://github.com/example',
		'linkedin'   => 'https://linkedin.com/in/example',
		'twitter'    => '',
		'skills'     => json_encode(
			array(
				array( 'name' => 'WordPress', 'color' => '#3b82f6' ),
				array( 'name' => 'APIs', 'color' => '#0ea5e9' ),
				array( 'name' => 'DevOps', 'color' => '#f97316' ),
				array( 'name' => 'Node.js', 'color' => '#22c55e' ),
				array( 'name' => 'TypeScript', 'color' => '#6366f1' ),
			)
		),
		'experience' => json_encode(
			array(
				array(
					'jobTitle'       => 'Full-Stack Developer',
					'company'        => 'Katalyst Technologies',
					'location'       => 'Remote',
					'employmentType' => 'full-time',
					'startDate'      => '2021-01',
					'endDate'        => '',
					'isCurrent'      => true,
					'description'    => 'Develops and maintains client WordPress sites, REST APIs, and Cloudflare Workers, while also owning CI/CD pipelines and containerised development environments.',
					'skills'         => 'PHP, TypeScript, Docker, GitHub Actions',
				),
				array(
					'jobTitle'       => 'Backend Engineer',
					'company'        => 'Nexgen Labs',
					'location'       => 'Port Harcourt, Nigeria',
					'employmentType' => 'contract',
					'startDate'      => '2018-09',
					'endDate'        => '2020-12',
					'isCurrent'      => false,
					'description'    => 'Built REST and GraphQL APIs for SaaS products in the fintech and logistics sectors.',
					'skills'         => 'Node.js, PostgreSQL, GraphQL',
				),
			)
		),
		'order'      => 3,
	),
	array(
		'title'      => 'Fatima Al-Hassan',
		'slug'       => 'fatima-al-hassan',
		'role'       => 'Project & Client Lead',
		'bio'        => '<p>Fatima keeps delivery on track and clients informed, translating complex requirements into clear milestones and outcomes. She has a background in programme management and has led cross-functional teams across technology, healthcare, and education sectors.</p>',
		'resume_url' => '',
		'github'     => '',
		'linkedin'   => 'https://linkedin.com/in/example',
		'twitter'    => 'https://x.com/example',
		'skills'     => json_encode(
			array(
				array( 'name' => 'Delivery', 'color' => '#3b82f6' ),
				array( 'name' => 'Communication', 'color' => '#10b981' ),
				array( 'name' => 'Planning', 'color' => '#f59e0b' ),
				array( 'name' => 'Agile', 'color' => '#6366f1' ),
				array( 'name' => 'Stakeholder Mgmt', 'color' => '#ec4899' ),
			)
		),
		'experience' => json_encode(
			array(
				array(
					'jobTitle'       => 'Project & Client Lead',
					'company'        => 'Katalyst Technologies',
					'location'       => 'Remote',
					'employmentType' => 'full-time',
					'startDate'      => '2021-04',
					'endDate'        => '',
					'isCurrent'      => true,
					'description'    => 'Owns project delivery and client relationships end-to-end, from scoping and kick-off through to sign-off and ongoing support, ensuring projects stay on time, budget, and brief.',
					'skills'         => 'Linear, Notion, Slack, Figma',
				),
				array(
					'jobTitle'       => 'Programme Manager',
					'company'        => 'Brightpath NGO',
					'location'       => 'Kano, Nigeria',
					'employmentType' => 'full-time',
					'startDate'      => '2016-02',
					'endDate'        => '2021-03',
					'isCurrent'      => false,
					'description'    => 'Managed multi-year education technology programmes funded by international donors, coordinating teams of up to 20 people across four states.',
					'skills'         => 'MS Project, Excel, Salesforce',
				),
			)
		),
		'order'      => 4,
	),
);

$count = 0;

foreach ( $members as $member ) {
	$existing = get_page_by_path( $member['slug'], OBJECT, 'katalyst_member' );

	$post = array(
		'post_title'   => $member['title'],
		'post_name'    => $member['slug'],
		'post_content' => $member['bio'],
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
	update_post_meta( (int) $post_id, '_katalyst_member_resume_url', $member['resume_url'] );
	update_post_meta( (int) $post_id, '_katalyst_member_email', $member['email'] ?? '' );
	update_post_meta( (int) $post_id, '_katalyst_member_github', $member['github'] );
	update_post_meta( (int) $post_id, '_katalyst_member_linkedin', $member['linkedin'] );
	update_post_meta( (int) $post_id, '_katalyst_member_twitter', $member['twitter'] );
	update_post_meta( (int) $post_id, '_katalyst_member_skills', $member['skills'] );
	update_post_meta( (int) $post_id, '_katalyst_member_experience', $member['experience'] );
	update_post_meta( (int) $post_id, '_katalyst_member_education', $member['education'] ?? '' );
	update_post_meta( (int) $post_id, '_katalyst_member_projects', $member['projects'] ?? '' );

	++$count;
}

WP_CLI::success( sprintf( 'Published %d team members.', $count ) );
