<?php
/**
 * Prevent legacy plugins loading alongside their theme-owned replacements.
 *
 * MU plugins run before regular plugins; functions.php runs too late to do this.
 * Do not change stored activation settings or delete the old release files:
 * reverting to a pre-migration theme must make the original plugins load again.
 * This bridge is only needed by existing installations, not by a fresh theme.
 *
 * @package KatalystAdmin
 */

namespace Katalyst\Admin\Theme_Features_Compat;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function retired_plugins(): array {
	return array(
		'katalyst-services/katalyst-services.php',
		'katalyst-projects/katalyst-projects.php',
		'katalyst-enquiries/katalyst-enquiries.php',
		'katalyst-cloudflare/katalyst-cloudflare.php',
	);
}

function theme_owns_features(): bool {
	$directory = get_template_directory();
	return is_readable( $directory . '/inc/features.php' )
		&& is_readable( $directory . '/inc/enquiries/includes/class-client-document-store.php' );
}

function active_plugins( $plugins ) {
	return is_array( $plugins ) && theme_owns_features()
		? array_values( array_diff( $plugins, retired_plugins() ) )
		: $plugins;
}
add_filter( 'option_active_plugins', __NAMESPACE__ . '\\active_plugins' );

function network_plugins( $plugins ) {
	return ! is_network_admin() && is_array( $plugins ) && theme_owns_features()
		? array_diff_key( $plugins, array_flip( retired_plugins() ) )
		: $plugins;
}
add_filter( 'site_option_active_sitewide_plugins', __NAMESPACE__ . '\\network_plugins' );

function listed_plugins( $plugins ) {
	// Network administrators still need to manage plugins used by other sites.
	return is_network_admin() ? $plugins : network_plugins( $plugins );
}
add_filter( 'all_plugins', __NAMESPACE__ . '\\listed_plugins' );
