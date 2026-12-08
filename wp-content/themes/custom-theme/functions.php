<?php
/**
 * Theme setup and assets.
 *
 * @package CustomTheme
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once __DIR__ . '/inc/features.php';
require_once __DIR__ . '/inc/reference-site.php';
require_once __DIR__ . '/inc/live-blocks.php';
require_once __DIR__ . '/inc/editable-pages.php';

/**
 * Register theme features.
 */
function custom_theme_setup(): void {
	add_theme_support( 'title-tag' );
	add_theme_support( 'post-thumbnails' );
	add_theme_support( 'responsive-embeds' );
	add_theme_support( 'editor-styles' );
	add_theme_support( 'align-wide' );

	add_theme_support(
		'html5',
		array(
			'comment-form',
			'comment-list',
			'gallery',
			'caption',
			'style',
			'script',
			'navigation-widgets',
		)
	);

	register_nav_menus(
		array(
			'primary' => __( 'Primary menu', 'custom-theme' ),
		)
	);

	add_image_size( 'katalyst-project-card', 960, 720, true );
}
add_action( 'after_setup_theme', 'custom_theme_setup' );

/**
 * Register block-based widget areas.
 */
function custom_theme_register_widget_areas(): void {
	register_sidebar(
		array(
			'name'          => __( 'Insights Sidebar', 'custom-theme' ),
			'id'            => 'insights-sidebar',
			'description'   => __( 'Blocks and widgets shown beside the Insights post index.', 'custom-theme' ),
			'before_widget' => '<section id="%1$s" class="katalyst-insights-widget widget %2$s">',
			'after_widget'  => '</section>',
			'before_title'  => '<h2 class="katalyst-insights-widget-title">',
			'after_title'   => '</h2>',
		)
	);
}
add_action( 'widgets_init', 'custom_theme_register_widget_areas' );

/**
 * Register the theme's Gutenberg pattern groups and block styles.
 */
function custom_theme_register_block_design_system(): void {
	register_block_pattern_category(
		'custom-theme-pages',
		array(
			'label'       => __( 'Katalyst pages', 'custom-theme' ),
			'description' => __( 'Complete page layouts for Katalyst Technologies.', 'custom-theme' ),
		)
	);

	register_block_pattern_category(
		'custom-theme-sections',
		array(
			'label'       => __( 'Katalyst sections', 'custom-theme' ),
			'description' => __( 'Reusable agency page sections.', 'custom-theme' ),
		)
	);

	register_block_style(
		'core/group',
		array(
			'name'  => 'katalyst-card',
			'label' => __( 'Katalyst card', 'custom-theme' ),
		)
	);
}
add_action( 'init', 'custom_theme_register_block_design_system' );

/**
 * Set the saved color theme before the page paints.
 */
function custom_theme_print_color_theme_bootstrap(): void {
	?>
	<script>
		(function () {
			try {
				var savedTheme = window.localStorage.getItem("katalyst-color-theme");
				var theme = savedTheme === "dark" || savedTheme === "light"
					? savedTheme
					: (window.matchMedia("(prefers-color-scheme: dark)").matches ? "dark" : "light");
				document.documentElement.dataset.theme = theme;
			} catch (error) {
				document.documentElement.dataset.theme = "light";
			}
		}());
	</script>
	<?php
}
add_action( 'wp_head', 'custom_theme_print_color_theme_bootstrap', 1 );

/**
 * Check whether a parsed block has a class in its className attribute.
 *
 * @param array<string, mixed> $block Parsed block.
 */
function custom_theme_block_has_class( array $block, string $class_name ): bool {
	$classes = $block['attrs']['className'] ?? '';

	if ( ! is_string( $classes ) ) {
		return false;
	}

	return in_array( $class_name, preg_split( '/\s+/', trim( $classes ) ) ?: array(), true );
}

/**
 * Replace legacy project CTA blocks while preserving all unrelated page blocks.
 *
 * @param array<int, array<string, mixed>> $blocks      Parsed blocks.
 * @param array<string, mixed>             $replacement Replacement CTA block.
 * @param bool                             $changed     Whether a replacement was made.
 * @return array<int, array<string, mixed>>
 */
function custom_theme_replace_legacy_cta_blocks(
	array $blocks,
	array $replacement,
	bool &$changed
): array {
	foreach ( $blocks as $index => $block ) {
		if ( custom_theme_block_has_class( $block, 'katalyst-cta' ) ) {
			$blocks[ $index ] = $replacement;
			$changed          = true;
			continue;
		}

		$inner_blocks = $block['innerBlocks'] ?? array();

		if ( ! is_array( $inner_blocks ) || empty( $inner_blocks ) ) {
			continue;
		}

		$is_legacy_wrapper = (
			'core/group' === ( $block['blockName'] ?? null )
			&& 'wide' === ( $block['attrs']['align'] ?? null )
			&& 1 === count( $inner_blocks )
			&& custom_theme_block_has_class( $inner_blocks[0], 'katalyst-cta' )
		);

		if ( $is_legacy_wrapper ) {
			$blocks[ $index ] = $replacement;
			$changed          = true;
			continue;
		}

		$blocks[ $index ]['innerBlocks'] = custom_theme_replace_legacy_cta_blocks(
			$inner_blocks,
			$replacement,
			$changed
		);
	}

	return $blocks;
}

/**
 * Upgrade copied pattern markup already stored in page content.
 */
function custom_theme_migrate_project_cta(): void {
	$content_schema_version = 1;

	$installed_version = (int) get_option( 'custom_theme_content_schema_version', 0 );

	if ( $content_schema_version <= $installed_version ) {
		return;
	}

	$pattern_path = get_theme_file_path( 'patterns/project-cta.php' );

	if ( ! is_readable( $pattern_path ) ) {
		wp_trigger_error(
			__FUNCTION__,
			__( 'The project CTA pattern could not be read for the content migration.', 'custom-theme' ),
			E_USER_WARNING
		);
		return;
	}

	ob_start();
	include $pattern_path;
	$pattern_content = (string) ob_get_clean();
	$pattern_blocks  = array_values(
		array_filter(
			parse_blocks( $pattern_content ),
			static fn ( array $block ): bool => custom_theme_block_has_class(
				$block,
				'katalyst-gravity-cta'
			)
		)
	);

	if ( 1 !== count( $pattern_blocks ) ) {
		wp_trigger_error(
			__FUNCTION__,
			__( 'The project CTA pattern must contain exactly one gravity CTA block.', 'custom-theme' ),
			E_USER_WARNING
		);
		return;
	}

	global $wpdb;

	$legacy_marker = '%' . $wpdb->esc_like( 'katalyst-cta' ) . '%';
	$page_ids      = $wpdb->get_col(
		$wpdb->prepare(
			"SELECT ID FROM {$wpdb->posts}
			WHERE post_type = %s
			AND post_status NOT IN ('trash', 'auto-draft')
			AND post_content LIKE %s",
			'page',
			$legacy_marker
		)
	);
	$failed        = false;

	foreach ( $page_ids as $page_id ) {
		$page = get_post( (int) $page_id );

		if ( ! $page instanceof WP_Post ) {
			continue;
		}

		$changed = false;
		$blocks  = custom_theme_replace_legacy_cta_blocks(
			parse_blocks( $page->post_content ),
			$pattern_blocks[0],
			$changed
		);

		if ( ! $changed ) {
			continue;
		}

		$result = wp_update_post(
			array(
				'ID'           => $page->ID,
				'post_content' => wp_slash( serialize_blocks( $blocks ) ),
			),
			true
		);

		if ( is_wp_error( $result ) ) {
			$failed = true;
			wp_trigger_error(
				__FUNCTION__,
				sprintf(
					/* translators: 1: page ID, 2: error message. */
					__( 'Could not migrate the project CTA on page %1$d: %2$s', 'custom-theme' ),
					$page->ID,
					$result->get_error_message()
				),
				E_USER_WARNING
			);
		}
	}

	if ( ! $failed ) {
		update_option( 'custom_theme_content_schema_version', $content_schema_version, false );
	}
}
add_action( 'init', 'custom_theme_migrate_project_cta', 20 );

/**
 * Parse meaningful top-level blocks from pattern or seed markup.
 *
 * @return array<int, array<string, mixed>>
 */
function custom_theme_parse_seed_blocks( string $markup ): array {
	return array_values(
		array_filter(
			parse_blocks( $markup ),
			static fn ( array $block ): bool => null !== ( $block['blockName'] ?? null )
				|| '' !== trim( (string) ( $block['innerHTML'] ?? '' ) )
		)
	);
}

/**
 * Read a theme pattern directly, including patterns added since the theme cache.
 *
 * @return array<int, array<string, mixed>>
 */
function custom_theme_pattern_blocks( string $name ): array {
	$path = get_theme_file_path( 'patterns/' . sanitize_file_name( $name ) . '.php' );

	if ( ! is_readable( $path ) ) {
		return array();
	}

	ob_start();
	include $path;

	return custom_theme_parse_seed_blocks( (string) ob_get_clean() );
}

/**
 * Return exact top-level blocks produced by the previous local content seed.
 *
 * @return array<string, array<string, true>>
 */
function custom_theme_legacy_seed_block_hashes(): array {
	$patterns = array();

	foreach (
		array(
			'agency-hero',
			'services-grid',
			'services-query',
			'process',
			'project-cta',
			'work-intro',
			'principles',
		) as $pattern_name
	) {
		$patterns[ $pattern_name ] = custom_theme_pattern_blocks( $pattern_name );
	}

	$paragraph = static fn ( string $text ): array => custom_theme_parse_seed_blocks(
		sprintf(
			'<!-- wp:paragraph {"fontSize":"lead","textColor":"muted"} --><p class="has-muted-color has-text-color has-lead-font-size">%s</p><!-- /wp:paragraph -->',
			esc_html( $text )
		)
	);

	$legacy_blocks = array(
		'home'     => array_merge(
			$patterns['agency-hero'],
			$patterns['services-grid'],
			$patterns['process'],
			$patterns['project-cta']
		),
		'services' => array_merge(
			$paragraph( 'We bring strategy, creative thinking and engineering together so growing companies can move from uncertainty to a clear, useful result.' ),
			$paragraph( 'Concrete capabilities for teams that need to plan, ship, and improve digital products without the usual handoff friction.' ),
			$patterns['services-query'],
			$patterns['process'],
			$patterns['project-cta']
		),
		'work'     => array_merge(
			$patterns['work-intro'],
			$patterns['project-cta']
		),
		'about'    => array_merge(
			$paragraph( 'Katalyst Technologies helps startups and growing businesses make clearer decisions, create stronger experiences and build technology that earns its place.' ),
			$patterns['principles'],
			$patterns['project-cta']
		),
		'contact'  => custom_theme_parse_seed_blocks(
			'<!-- wp:paragraph {"fontSize":"lead","textColor":"muted"} --><p class="has-muted-color has-text-color has-lead-font-size">Tell us what you are building, what is getting in the way and what a successful outcome would mean for your business.</p><!-- /wp:paragraph -->' .
			"\n\n" .
			'<!-- wp:separator {"backgroundColor":"line","className":"is-style-wide"} --><hr class="wp-block-separator has-text-color has-line-color has-alpha-channel-opacity has-line-background-color has-background is-style-wide"/><!-- /wp:separator -->' .
			"\n\n" .
			'<!-- wp:shortcode -->[katalyst_project_form]<!-- /wp:shortcode -->'
		),
	);
	$hashes        = array();

	foreach ( $legacy_blocks as $slug => $blocks ) {
		$hashes[ $slug ] = array();

		foreach ( $blocks as $block ) {
			$hashes[ $slug ][ hash( 'sha256', trim( serialize_block( $block ) ) ) ] = true;
		}
	}

	return $hashes;
}

/**
 * Remove only exact obsolete seed blocks and preserve every edited block.
 */
function custom_theme_migrate_reference_page_content(): void {
	$schema_version    = 1;
	$installed_version = (int) get_option( 'custom_theme_reference_content_schema_version', 0 );

	if ( $installed_version >= $schema_version ) {
		return;
	}

	$legacy_hashes = custom_theme_legacy_seed_block_hashes();
	$failed        = false;

	foreach ( $legacy_hashes as $slug => $hashes ) {
		$page = get_page_by_path( $slug, OBJECT, 'page' );

		if ( ! $page instanceof WP_Post || '' === trim( $page->post_content ) ) {
			continue;
		}

		$blocks = custom_theme_parse_seed_blocks( $page->post_content );
		$kept   = array_values(
			array_filter(
				$blocks,
				static function ( array $block ) use ( $hashes ): bool {
					$hash = hash( 'sha256', trim( serialize_block( $block ) ) );

					return ! isset( $hashes[ $hash ] );
				}
			)
		);

		if ( count( $kept ) === count( $blocks ) ) {
			continue;
		}

		$result = wp_update_post(
			array(
				'ID'           => $page->ID,
				'post_content' => wp_slash( serialize_blocks( $kept ) ),
			),
			true
		);

		if ( is_wp_error( $result ) ) {
			$failed = true;
			wp_trigger_error(
				__FUNCTION__,
				sprintf(
					/* translators: 1: Page ID, 2: WordPress error. */
					__( 'Could not migrate obsolete seeded content on page %1$d: %2$s', 'custom-theme' ),
					$page->ID,
					$result->get_error_message()
				),
				E_USER_WARNING
			);
		}
	}

	if ( ! $failed ) {
		update_option(
			'custom_theme_reference_content_schema_version',
			$schema_version,
			false
		);
	}
}
add_action( 'init', 'custom_theme_migrate_reference_page_content', 30 );

/**
 * Determine whether the local Vite development server should provide assets.
 */
function custom_theme_uses_vite_dev_server(): bool {
	$uses_dev_server = 'local' === wp_get_environment_type();

	if ( defined( 'CUSTOM_THEME_VITE_DEV_MODE' ) ) {
		$uses_dev_server = (bool) CUSTOM_THEME_VITE_DEV_MODE;
	}

	/**
	 * Filter whether assets should load from the Vite development server.
	 *
	 * @param bool $uses_dev_server Whether Vite development mode is active.
	 */
	return (bool) apply_filters( 'custom_theme_uses_vite_dev_server', $uses_dev_server );
}

/**
 * Return the browser-facing Vite development server URL.
 */
function custom_theme_vite_dev_server_url(): string {
	$server_url = defined( 'CUSTOM_THEME_VITE_DEV_SERVER' )
		? (string) CUSTOM_THEME_VITE_DEV_SERVER
		: 'http://localhost:5173';

	/**
	 * Filter the browser-facing Vite development server URL.
	 *
	 * @param string $server_url Vite development server URL.
	 */
	return untrailingslashit(
		(string) apply_filters( 'custom_theme_vite_dev_server_url', $server_url )
	);
}

/**
 * Read and validate the Vite production manifest.
 *
 * @return array<string, mixed>|WP_Error
 */
function custom_theme_vite_manifest() {
	$manifest_path = get_theme_file_path( 'dist/.vite/manifest.json' );

	if ( ! is_readable( $manifest_path ) ) {
		return new WP_Error(
			'custom_theme_manifest_missing',
			sprintf(
				/* translators: %s: absolute manifest file path. */
				__( 'The Vite manifest is missing or unreadable at %s. Run npm run build before deploying the theme.', 'custom-theme' ),
				$manifest_path
			)
		);
	}

	$manifest_json = file_get_contents( $manifest_path );

	if ( false === $manifest_json ) {
		return new WP_Error(
			'custom_theme_manifest_read_failed',
			__( 'The Vite manifest could not be read.', 'custom-theme' )
		);
	}

	try {
		$manifest = json_decode( $manifest_json, true, 512, JSON_THROW_ON_ERROR );
	} catch ( JsonException $exception ) {
		return new WP_Error(
			'custom_theme_manifest_invalid',
			sprintf(
				/* translators: %s: JSON parsing error. */
				__( 'The Vite manifest contains invalid JSON: %s', 'custom-theme' ),
				$exception->getMessage()
			)
		);
	}

	if ( ! is_array( $manifest ) ) {
		return new WP_Error(
			'custom_theme_manifest_invalid_shape',
			__( 'The Vite manifest must contain a JSON object.', 'custom-theme' )
		);
	}

	return $manifest;
}

/**
 * Load frontend assets from Vite or its production manifest.
 */
function custom_theme_enqueue_assets(): void {
	wp_enqueue_style(
		'custom-theme-fonts',
		'https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@400;500;600;700&family=Manrope:wght@400;500;600;700;800&display=swap',
		array(),
		null
	);

	if ( custom_theme_uses_vite_dev_server() ) {
		$server_url = custom_theme_vite_dev_server_url();

		wp_enqueue_script_module(
			'custom-theme-vite-client',
			$server_url . '/@vite/client',
			array(),
			null
		);
		wp_enqueue_script_module(
			'custom-theme-app',
			$server_url . '/src/js/app.js',
			array(),
			null
		);

		return;
	}

	$manifest = custom_theme_vite_manifest();

	if ( is_wp_error( $manifest ) ) {
		wp_trigger_error(
			__FUNCTION__,
			$manifest->get_error_message(),
			E_USER_WARNING
		);

		return;
	}

	$entry_key = 'src/js/app.js';
	$entry     = $manifest[ $entry_key ] ?? null;

	if ( ! is_array( $entry ) || empty( $entry['file'] ) ) {
		wp_trigger_error(
			__FUNCTION__,
			sprintf(
				/* translators: %s: Vite entry key. */
				__( 'The Vite manifest does not contain the required %s entry.', 'custom-theme' ),
				$entry_key
			),
			E_USER_WARNING
		);

		return;
	}

	foreach ( $entry['css'] ?? array() as $index => $stylesheet ) {
		if ( ! is_string( $stylesheet ) ) {
			continue;
		}

		wp_enqueue_style(
			'custom-theme-app-' . $index,
			get_theme_file_uri( 'dist/' . ltrim( $stylesheet, '/' ) ),
			array(),
			null
		);
	}

	wp_enqueue_script_module(
		'custom-theme-app',
		get_theme_file_uri( 'dist/' . ltrim( (string) $entry['file'], '/' ) ),
		array(),
		null
	);
}
add_action( 'wp_enqueue_scripts', 'custom_theme_enqueue_assets' );

/**
 * Load the visual system inside the Gutenberg canvas.
 */
function custom_theme_enqueue_block_editor_styles(): void {
	$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;

	if ( ! is_admin() || ! $screen || ! $screen->is_block_editor() ) {
		return;
	}

	if ( custom_theme_uses_vite_dev_server() ) {
		wp_enqueue_style(
			'custom-theme-editor',
			custom_theme_vite_dev_server_url() . '/src/css/editor.css',
			array(),
			null
		);

		return;
	}

	$manifest = custom_theme_vite_manifest();

	if ( is_wp_error( $manifest ) ) {
		wp_trigger_error(
			__FUNCTION__,
			$manifest->get_error_message(),
			E_USER_WARNING
		);

		return;
	}

	$entry = $manifest['src/css/editor.css'] ?? null;

	if ( ! is_array( $entry ) || empty( $entry['file'] ) ) {
		wp_trigger_error(
			__FUNCTION__,
			__( 'The Vite manifest does not contain the required editor stylesheet entry.', 'custom-theme' ),
			E_USER_WARNING
		);

		return;
	}

	wp_enqueue_style(
		'custom-theme-editor',
		get_theme_file_uri( 'dist/' . ltrim( (string) $entry['file'], '/' ) ),
		array(),
		null
	);
}
add_action( 'enqueue_block_assets', 'custom_theme_enqueue_block_editor_styles' );
