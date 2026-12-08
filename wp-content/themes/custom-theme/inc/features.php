<?php
/**
 * Theme-owned services, projects, enquiries and Cloudflare storage.
 *
 * Keep the original namespaces and data identifiers for existing installations
 * and the separately installed Katalyst AI plugin.
 *
 * @package CustomTheme
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

foreach ( array( 'services', 'projects', 'enquiries', 'cloudflare', 'team' ) as $feature ) {
	require_once __DIR__ . '/' . $feature . '/bootstrap.php';
}

/**
 * Refresh routes once after adoption, and again when the theme is reactivated.
 * Content types have registered by this point; never flush on every request.
 */
function custom_theme_install_feature_routes(): void {
	$version = '1';
	$option  = 'custom_theme_feature_routes_version';

	if ( $version === get_option( $option ) ) {
		return;
	}

	flush_rewrite_rules( false );
	update_option( $option, $version, false );
}
add_action( 'init', 'custom_theme_install_feature_routes', 99 );

function custom_theme_reset_feature_routes(): void {
	delete_option( 'custom_theme_feature_routes_version' );
}
add_action( 'after_switch_theme', 'custom_theme_reset_feature_routes' );

/**
 * A manually upgraded site may still load old plugins before the theme.
 * Bootstrap guards keep that request working until the old plugins are disabled.
 * The managed deployment's MU compatibility layer prevents this overlap earlier.
 */
function custom_theme_legacy_feature_notice(): void {
	if ( empty( $GLOBALS['custom_theme_legacy_features'] ) || ! current_user_can( 'activate_plugins' ) ) {
		return;
	}

	printf(
		'<div class="notice notice-warning"><p>%s</p></div>',
		esc_html__( 'Katalyst now includes services, projects, enquiries and Cloudflare storage in the theme. Deactivate their old standalone plugins to complete the transition. Keep Katalyst AI active.', 'custom-theme' )
	);
}
add_action( 'admin_notices', 'custom_theme_legacy_feature_notice' );
