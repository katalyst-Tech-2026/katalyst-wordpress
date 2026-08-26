<?php
/**
 * Theme setup and assets.
 *
 * @package CustomTheme
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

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
}
add_action( 'after_setup_theme', 'custom_theme_setup' );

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
