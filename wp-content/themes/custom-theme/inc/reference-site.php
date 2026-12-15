<?php
/**
 * Shared data and rendering helpers for the reference-inspired public site.
 *
 * @package CustomTheme
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Return a URL for a bundled theme asset.
 */
function custom_theme_reference_asset_uri( string $relative_path ): string {
	return get_theme_file_uri(
		'assets/images/reference/' . ltrim( $relative_path, '/' )
	);
}

/**
 * Return editable services with safe theme fallbacks.
 *
 * @return array<int, array{
 *   id: int,
 *   title: string,
 *   slug: string,
 *   description: string,
 *   url: string,
 *   image: string,
 *   tags: array<int, string>
 * }>
 */
function custom_theme_service_items( int $limit = 7 ): array {
	$fallbacks = custom_theme_service_fallbacks();
	$posts     = post_type_exists( 'service' )
		? get_posts(
			array(
				'post_type'      => 'service',
				'post_status'    => 'publish',
				'posts_per_page' => $limit,
				'orderby'        => array(
					'menu_order' => 'ASC',
					'title'      => 'ASC',
				),
			)
		)
		: array();

	if ( ! post_type_exists( 'service' ) ) {
		return array_slice( array_values( $fallbacks ), 0, $limit );
	}

	if ( ! $posts ) {
		return array();
	}

	$items = array();

	foreach ( $posts as $post ) {
		$slug        = $post->post_name;
		$fallback    = $fallbacks[ $slug ] ?? null;
		$description = trim( $post->post_excerpt );

		if ( '' === $description ) {
			$description = wp_trim_words(
				wp_strip_all_tags( strip_shortcodes( $post->post_content ) ),
				28
			);
		}

		if ( '' === $description && is_array( $fallback ) ) {
			$description = $fallback['description'];
		}

		$tags = wp_get_post_terms(
			$post->ID,
			'service_capability',
			array( 'fields' => 'names' )
		);

		if ( is_wp_error( $tags ) || ! $tags ) {
			$tags = is_array( $fallback ) ? $fallback['tags'] : array();
		}

		$image = get_the_post_thumbnail_url( $post, 'large' );

		if ( ! is_string( $image ) || '' === $image ) {
			$image = is_array( $fallback )
				? $fallback['image']
				: custom_theme_reference_asset_uri( 'services/service-01.webp' );
		}

		$items[] = array(
			'id'          => $post->ID,
			'title'       => get_the_title( $post ),
			'slug'        => $slug,
			'description' => $description,
			'url'         => (string) get_permalink( $post ),
			'image'       => $image,
			'tags'        => array_values( array_map( 'strval', $tags ) ),
		);
	}

	return $items;
}

/**
 * Return editable portfolio projects with safe theme fallbacks.
 *
 * @return array<int, array{
 *   id: int,
 *   title: string,
 *   slug: string,
 *   description: string,
 *   url: string,
 *   image: string,
 *   categories: array<int, array{name: string, slug: string}>,
 *   tags: array<int, string>
 * }>
 */
function custom_theme_project_items( int $limit = 6 ): array {
	$fallbacks = custom_theme_project_fallbacks();
	$posts     = post_type_exists( 'katalyst_project' )
		? get_posts(
			array(
				'post_type'      => 'katalyst_project',
				'post_status'    => 'publish',
				'posts_per_page' => $limit,
				'orderby'        => array(
					'menu_order' => 'ASC',
					'date'       => 'DESC',
				),
			)
		)
		: array();

	if ( ! post_type_exists( 'katalyst_project' ) ) {
		return array_slice( array_values( $fallbacks ), 0, $limit );
	}

	if ( ! $posts ) {
		return array();
	}

	$items = array();

	foreach ( $posts as $post ) {
		$slug        = $post->post_name;
		$fallback    = $fallbacks[ $slug ] ?? null;
		$description = trim( $post->post_excerpt );

		if ( '' === $description ) {
			$description = wp_trim_words(
				wp_strip_all_tags( strip_shortcodes( $post->post_content ) ),
				24
			);
		}

		if ( '' === $description && is_array( $fallback ) ) {
			$description = $fallback['description'];
		}

		$category_terms = wp_get_post_terms(
			$post->ID,
			'project_category'
		);
		$categories     = array();

		if ( ! is_wp_error( $category_terms ) ) {
			foreach ( $category_terms as $term ) {
				$categories[] = array(
					'name' => $term->name,
					'slug' => $term->slug,
				);
			}
		}

		if ( ! $categories && is_array( $fallback ) ) {
			$categories = $fallback['categories'];
		}

		$tags = wp_get_post_terms(
			$post->ID,
			'project_tag',
			array( 'fields' => 'names' )
		);

		if ( is_wp_error( $tags ) || ! $tags ) {
			$tags = is_array( $fallback ) ? $fallback['tags'] : array();
		}

		$image = get_the_post_thumbnail_url( $post, 'katalyst-project-card' );

		if ( ! is_string( $image ) || '' === $image ) {
			$image = is_array( $fallback )
				? $fallback['image']
				: custom_theme_reference_asset_uri( 'projects/project-01.webp' );
		}

		$work_url = home_url( '/work/' );

		$items[] = array(
			'id'          => $post->ID,
			'title'       => get_the_title( $post ),
			'slug'        => $slug,
			'description' => $description,
			'url'         => $work_url . '#project-' . $slug,
			'image'       => $image,
			'categories'  => $categories,
			'tags'        => array_values( array_map( 'strval', $tags ) ),
		);
	}

	return $items;
}

/**
 * Return the current primary navigation as simple link data.
 *
 * @return array<int, array{title: string, url: string}>
 */
function custom_theme_primary_navigation_items(): array {
	$items     = array();
	$locations = get_nav_menu_locations();
	$menu_id   = isset( $locations['primary'] ) ? (int) $locations['primary'] : 0;

	if ( $menu_id > 0 ) {
		foreach ( wp_get_nav_menu_items( $menu_id ) ?: array() as $item ) {
			if ( '_blank' === $item->target ) {
				continue;
			}

			$items[] = array(
				'title' => $item->title,
				'url'   => $item->url,
			);
		}
	}

	if ( ! $items ) {
		$items = array(
			array(
				'title' => __( 'Work', 'custom-theme' ),
				'url'   => home_url( '/work/' ),
			),
			array(
				'title' => __( 'About', 'custom-theme' ),
				'url'   => home_url( '/about/' ),
			),
			array(
				'title' => __( 'Insights', 'custom-theme' ),
				'url'   => home_url( '/insights/' ),
			),
			array(
				'title' => __( 'Services', 'custom-theme' ),
				'url'   => home_url( '/services/' ),
			),
			array(
				'title' => __( 'Contact', 'custom-theme' ),
				'url'   => home_url( '/contact/' ),
			),
		);
	}

	$home_url     = home_url( '/' );
	$contains_home = false;

	foreach ( $items as $item ) {
		if ( untrailingslashit( $item['url'] ) === untrailingslashit( $home_url ) ) {
			$contains_home = true;
			break;
		}
	}

	if ( ! $contains_home ) {
		array_unshift(
			$items,
			array(
				'title' => __( 'Home', 'custom-theme' ),
				'url'   => $home_url,
			)
		);
	}

	$preferred_order = array(
		''                => 0,
		'home'            => 0,
		'work'            => 1,
		'about'           => 2,
		'insights'        => 3,
		'services'        => 4,
		'project-planner' => 5,
		'contact'         => 6,
	);

	foreach ( $items as &$item ) {
		$path = trim( (string) wp_parse_url( $item['url'], PHP_URL_PATH ), '/' );

		if ( 'work' === $path ) {
			$item['title'] = __( 'Works', 'custom-theme' );
		} elseif ( 'project-planner' === $path ) {
			$item['title'] = __( 'Plan a project', 'custom-theme' );
		} elseif ( 'contact' === $path ) {
			$item['title'] = __( 'Contact', 'custom-theme' );
		}

		$item['order'] = $preferred_order[ $path ] ?? 50;
	}
	unset( $item );

	usort(
		$items,
		static fn ( array $left, array $right ): int => $left['order'] <=> $right['order']
	);

	foreach ( $items as &$item ) {
		unset( $item['order'] );
	}
	unset( $item );

	return $items;
}

/**
 * Return primary navigation items grouped with submenus for the site menu overlay.
 *
 * Structure:
 *   [ 'title' => string, 'url' => string, 'children' => [] ]
 *
 * @return array<int, array{title: string, url: string, children: array}>
 */
function custom_theme_grouped_navigation_items(): array {
	$flat = custom_theme_primary_navigation_items();

	// Index flat items by slug for quick lookup.
	$by_slug = array();
	foreach ( $flat as $item ) {
		$path              = trim( (string) wp_parse_url( $item['url'], PHP_URL_PATH ), '/' );
		$slug              = $path ?: 'home';
		$by_slug[ $slug ]  = $item;
	}

	$get = static function ( string $slug ) use ( $by_slug ): array {
		return $by_slug[ $slug ] ?? array();
	};

	$grouped = array();

	// Home — no children.
	if ( isset( $by_slug['home'] ) || isset( $by_slug[''] ) ) {
		$grouped[] = array(
			'title'    => __( 'Home', 'custom-theme' ),
			'url'      => home_url( '/' ),
			'children' => array(),
		);
	}

	// Works — no children.
	if ( $item = $get( 'work' ) ) {
		$grouped[] = array( 'title' => $item['title'], 'url' => $item['url'], 'children' => array() );
	}

	// Services — with submenu.
	if ( $item = $get( 'services' ) ) {
		$children = array();
		if ( $sub = $get( 'project-planner' ) ) {
			$children[] = array( 'title' => $sub['title'], 'url' => $sub['url'] );
		}
		$grouped[] = array( 'title' => $item['title'], 'url' => $item['url'], 'children' => $children );
	}

	// About — with submenu: About, Team, Insights.
	if ( $item = $get( 'about' ) ) {
		$children = array();
		if ( $sub = $get( 'team' ) ) {
			$children[] = array( 'title' => $sub['title'], 'url' => $sub['url'] );
		}
		if ( $sub = $get( 'insights' ) ) {
			$children[] = array( 'title' => $sub['title'], 'url' => $sub['url'] );
		}
		$grouped[] = array( 'title' => $item['title'], 'url' => $item['url'], 'children' => $children );
	}

	// Contact — no children.
	if ( $item = $get( 'contact' ) ) {
		$grouped[] = array( 'title' => $item['title'], 'url' => $item['url'], 'children' => array() );
	}

	return $grouped;
}

/**
 * Return public contact details without exposing administrator credentials.
 *
 * @return array{email: string, availability: string}
 */
function custom_theme_public_contact_details(): array {
	return array(
		'email'        => (string) apply_filters(
			'custom_theme_public_email',
			'hello@katalyst.tech'
		),
		'availability' => (string) apply_filters(
			'custom_theme_public_availability',
			__( 'Working remotely with clients worldwide', 'custom-theme' )
		),
	);
}

/**
 * Return the three commercial outcomes Katalyst sells.
 *
 * @return array<int, array{
 *   number: string,
 *   title: string,
 *   summary: string,
 *   outcome: string,
 *   includes: array<int, string>
 * }>
 */
function custom_theme_outcome_offers(): array {
	return array(
		array(
			'number'   => '01',
			'title'    => __( 'Launch something useful', 'custom-theme' ),
			'summary'  => __( 'For a new website, portal, internal tool, or MVP.', 'custom-theme' ),
			'outcome'  => __( 'A focused first release your team can operate.', 'custom-theme' ),
			'includes' => array(
				__( 'Scope and roadmap', 'custom-theme' ),
				__( 'Design and build', 'custom-theme' ),
				__( 'Launch and handover', 'custom-theme' ),
			),
		),
		array(
			'number'   => '02',
			'title'    => __( 'Modernise what you have', 'custom-theme' ),
			'summary'  => __( 'For a slow, fragile, or difficult-to-update platform.', 'custom-theme' ),
			'outcome'  => __( 'A faster, safer system that is easier to maintain.', 'custom-theme' ),
			'includes' => array(
				__( 'Technical audit', 'custom-theme' ),
				__( 'Migration or rebuild', 'custom-theme' ),
				__( 'Performance and security', 'custom-theme' ),
			),
		),
		array(
			'number'   => '03',
			'title'    => __( 'Automate and improve', 'custom-theme' ),
			'summary'  => __( 'For repetitive work, disconnected tools, or an evolving product.', 'custom-theme' ),
			'outcome'  => __( 'Less manual work and a steady improvement rhythm.', 'custom-theme' ),
			'includes' => array(
				__( 'Workflow design', 'custom-theme' ),
				__( 'Integrations and practical AI', 'custom-theme' ),
				__( 'Ongoing improvements', 'custom-theme' ),
			),
		),
	);
}

/**
 * Return delivery commitments that can be demonstrated on every engagement.
 *
 * @return array<int, array{title: string, copy: string}>
 */
function custom_theme_delivery_commitments(): array {
	return array(
		array(
			'title' => __( 'Clear scope and success criteria', 'custom-theme' ),
			'copy'  => __( 'Agree the problem, priorities, boundaries, and useful result before delivery begins.', 'custom-theme' ),
		),
		array(
			'title' => __( 'Working progress', 'custom-theme' ),
			'copy'  => __( 'See real demonstrations and decisions throughout the project—not a surprise at the end.', 'custom-theme' ),
		),
		array(
			'title' => __( 'Quality checks', 'custom-theme' ),
			'copy'  => __( 'Accessibility, performance, security, and responsive behavior are checked before launch.', 'custom-theme' ),
		),
		array(
			'title' => __( 'Ownership and handover', 'custom-theme' ),
			'copy'  => __( 'Receive the agreed source, documentation, access handover, and post-launch stabilisation.', 'custom-theme' ),
		),
	);
}

/**
 * Return responsible AI principles for public communication.
 *
 * @return array<int, array{title: string, copy: string}>
 */
function custom_theme_ai_principles(): array {
	return array(
		array(
			'title' => __( 'Use it where it helps', 'custom-theme' ),
			'copy'  => __( 'AI can speed research, prototypes, testing, and documentation.', 'custom-theme' ),
		),
		array(
			'title' => __( 'Keep people accountable', 'custom-theme' ),
			'copy'  => __( 'Strategy, architecture, security, and final review remain human responsibilities.', 'custom-theme' ),
		),
		array(
			'title' => __( 'Protect data and control cost', 'custom-theme' ),
			'copy'  => __( 'Sensitive data, model costs, fallbacks, and monitoring are agreed deliberately.', 'custom-theme' ),
		),
	);
}

/**
 * Return recurring support paths.
 *
 * @return array<int, array{
 *   title: string,
 *   fit: string,
 *   summary: string,
 *   includes: array<int, string>
 * }>
 */
function custom_theme_support_plans(): array {
	return array(
		array(
			'title'    => __( 'Care', 'custom-theme' ),
			'fit'      => __( 'Keep it dependable', 'custom-theme' ),
			'summary'  => __( 'Responsible maintenance for a live website or platform.', 'custom-theme' ),
			'includes' => array(
				__( 'Updates, backups, and monitoring', 'custom-theme' ),
				__( 'Routine fixes', 'custom-theme' ),
				__( 'Support reporting', 'custom-theme' ),
			),
		),
		array(
			'title'    => __( 'Growth', 'custom-theme' ),
			'fit'      => __( 'Improve what is already working', 'custom-theme' ),
			'summary'  => __( 'A monthly rhythm of measurable improvements.', 'custom-theme' ),
			'includes' => array(
				__( 'Everything in Care', 'custom-theme' ),
				__( 'Analytics and priorities', 'custom-theme' ),
				__( 'Performance and conversion work', 'custom-theme' ),
			),
		),
		array(
			'title'    => __( 'Product partner', 'custom-theme' ),
			'fit'      => __( 'Extend the team', 'custom-theme' ),
			'summary'  => __( 'Continuous design and engineering for an evolving product.', 'custom-theme' ),
			'includes' => array(
				__( 'Roadmap and planning', 'custom-theme' ),
				__( 'Features, integrations, and automation', 'custom-theme' ),
				__( 'Reserved delivery capacity', 'custom-theme' ),
			),
		),
	);
}

/**
 * Return category choices represented by the current project collection.
 *
 * @param array<int, array<string, mixed>> $projects Project items.
 * @return array<string, string>
 */
function custom_theme_project_filters( array $projects ): array {
	$filters = array();

	foreach ( $projects as $project ) {
		foreach ( $project['categories'] ?? array() as $category ) {
			if ( ! isset( $category['slug'], $category['name'] ) ) {
				continue;
			}

			$filters[ (string) $category['slug'] ] = (string) $category['name'];
		}
	}

	asort( $filters );

	return $filters;
}

/**
 * Render page-editor blocks after the one-time legacy content migration.
 */
function custom_theme_render_supplementary_page_content( int $post_id = 0 ): void {
	$post_id = $post_id > 0 ? $post_id : get_queried_object_id();
	$post    = get_post( $post_id );

	if ( ! $post instanceof WP_Post || '' === trim( $post->post_content ) ) {
		return;
	}

	?>
	<section class="katalyst-reference-section katalyst-supplementary-content">
		<div class="katalyst-shell katalyst-prose">
			<?php echo apply_filters( 'the_content', $post->post_content ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Standard filtered WordPress page content. ?>
		</div>
	</section>
	<?php
}

/**
 * Return the bundled fallback service collection keyed by slug.
 *
 * @return array<string, array<string, mixed>>
 */
function custom_theme_service_fallbacks(): array {
	$services = array(
		array(
			'title'       => 'Software development',
			'slug'        => 'software-development',
			'description' => 'Transforming concepts into seamless, future-ready digital products that evolve with your business.',
			'tags'        => array( 'Technology', 'Architecture', 'Collaboration', 'Performance' ),
		),
		array(
			'title'       => 'Web app development',
			'slug'        => 'web-app-development',
			'description' => 'Elegant, high-speed web experiences that feel effortless and refined.',
			'tags'        => array( 'Frontend', 'Backend', 'Interactions', 'Usability', 'Motion' ),
		),
		array(
			'title'       => 'Mobile app development',
			'slug'        => 'mobile-app-development',
			'description' => 'Designing fluid mobile experiences that make complex products feel natural.',
			'tags'        => array( 'Interface', 'Gesture', 'Animation', 'Product design' ),
		),
		array(
			'title'       => 'UI/UX design',
			'slug'        => 'ui-ux-design',
			'description' => 'Blending clarity and emotion into experiences that feel beautifully simple.',
			'tags'        => array( 'Prototype', 'Layout', 'Typography', 'Interaction', 'User flow' ),
		),
		array(
			'title'       => 'Software testing',
			'slug'        => 'software-testing',
			'description' => 'Perfecting every detail to ensure precision, stability, and confidence in every click.',
			'tags'        => array( 'Quality', 'Automation', 'Reliability', 'Refinement' ),
		),
		array(
			'title'       => 'Generative AI development',
			'slug'        => 'generative-ai-development',
			'description' => 'Merging creativity and intelligence to build systems that imagine, assist, and evolve.',
			'tags'        => array( 'Machine learning', 'Innovation', 'Neural networks', 'Automation', 'Future tech' ),
		),
		array(
			'title'       => 'Software consultancy',
			'slug'        => 'software-consultancy',
			'description' => 'Turning raw information into clear, powerful insights that drive smarter decisions.',
			'tags'        => array( 'Analytics', 'Pipelines', 'Cloud', 'Visualisation', 'Structure' ),
		),
	);
	$fallbacks = array();

	foreach ( $services as $index => $service ) {
		$service['id']    = 0;
		$service['url']   = home_url( '/services/' . $service['slug'] . '/' );
		$service['image'] = custom_theme_reference_asset_uri(
			sprintf( 'services/service-%02d.webp', $index + 1 )
		);
		$fallbacks[ $service['slug'] ] = $service;
	}

	return $fallbacks;
}

/**
 * Return the bundled fallback project collection keyed by slug.
 *
 * @return array<string, array<string, mixed>>
 */
function custom_theme_project_fallbacks(): array {
	$projects = array(
		array(
			'title'       => 'Illustrations setting',
			'slug'        => 'illustrations-setting',
			'description' => 'A flexible visual system built to give campaign ideas a distinctive and reusable identity.',
			'categories'  => array(
				array( 'name' => 'Branding', 'slug' => 'branding' ),
				array( 'name' => 'Photography', 'slug' => 'photography' ),
			),
			'tags'        => array( 'Design', 'Illustrations', 'Packaging', 'Marketing' ),
		),
		array(
			'title'       => 'Interactive concept',
			'slug'        => 'interactive-concept',
			'description' => 'An exploratory digital experience shaped around interaction, motion, and clear product storytelling.',
			'categories'  => array(
				array( 'name' => 'Web Design', 'slug' => 'web-design' ),
				array( 'name' => 'Development', 'slug' => 'development' ),
			),
			'tags'        => array( 'UI/UX', 'Development', 'Brand' ),
		),
		array(
			'title'       => 'Creative studio template',
			'slug'        => 'creative-studio-template',
			'description' => 'A modular studio website balancing editorial typography with a fast project showcase.',
			'categories'  => array(
				array( 'name' => 'Web Design', 'slug' => 'web-design' ),
				array( 'name' => 'Branding', 'slug' => 'branding' ),
			),
			'tags'        => array( 'Brand', 'Marketing', 'Website' ),
		),
		array(
			'title'       => 'Brand identity system',
			'slug'        => 'brand-identity-system',
			'description' => 'A coherent identity toolkit designed to stay recognisable across products and campaigns.',
			'categories'  => array(
				array( 'name' => 'Branding', 'slug' => 'branding' ),
			),
			'tags'        => array( 'Brand', 'Identity', 'Strategy' ),
		),
		array(
			'title'       => 'Motion design reel',
			'slug'        => 'motion-design-reel',
			'description' => 'A motion language that turns product moments into memorable brand expressions.',
			'categories'  => array(
				array( 'name' => '3D & Motion', 'slug' => '3d-motion' ),
			),
			'tags'        => array( 'Motion', 'Brand', 'Direction' ),
		),
		array(
			'title'       => 'Digital product launch',
			'slug'        => 'digital-product-launch',
			'description' => 'A connected launch system bringing product positioning, web experience, and campaign execution together.',
			'categories'  => array(
				array( 'name' => 'Web Design', 'slug' => 'web-design' ),
				array( 'name' => 'Development', 'slug' => 'development' ),
			),
			'tags'        => array( 'Product', 'Development', 'Launch' ),
		),
	);
	$fallbacks = array();

	foreach ( $projects as $index => $project ) {
		$project['id']    = 0;
		$project['url']   = home_url( '/work/#project-' . $project['slug'] );
		$project['image'] = custom_theme_reference_asset_uri(
			sprintf( 'projects/project-%02d.webp', $index + 1 )
		);
		$fallbacks[ $project['slug'] ] = $project;
	}

	return $fallbacks;
}
