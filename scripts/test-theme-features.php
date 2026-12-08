<?php
/**
 * Isolated lifecycle regression checks: php scripts/test-theme-features.php
 *
 * Uses in-memory WordPress API doubles. Does not connect to a database, send
 * email or call Cloudflare. Run the existing WP-CLI checks for integration tests.
 */

declare(strict_types=1);

if ( PHP_SAPI !== 'cli' || defined( 'ABSPATH' ) ) {
	exit( 'Run this script directly with PHP, outside WordPress.' );
}

$root = dirname( __DIR__ );
$theme = $root . '/wp-content/themes/custom-theme';
$fixture = sys_get_temp_dir() . '/katalyst-features-' . bin2hex( random_bytes( 6 ) );
mkdir( $fixture . '/wp-admin/includes', 0700, true );
file_put_contents( $fixture . '/wp-admin/includes/upgrade.php', '<?php' );
register_shutdown_function( static function () use ( $fixture ): void {
	unlink( $fixture . '/wp-admin/includes/upgrade.php' );
	rmdir( $fixture . '/wp-admin/includes' );
	rmdir( $fixture . '/wp-admin' );
	rmdir( $fixture );
} );

define( 'ABSPATH', $fixture . '/' );
define( 'MB_IN_BYTES', 1048576 );
define( 'MINUTE_IN_SECONDS', 60 );
define( 'HOUR_IN_SECONDS', 3600 );
define( 'DAY_IN_SECONDS', 86400 );
define( 'WP_CLI', true );
define( 'KATALYST_AI_WORKER_URL', '' );
define( 'KATALYST_AI_WORKER_TOKEN', '' );

$hooks = $options = $posts = $types = $taxonomies = $shortcodes = $styles = array();
$flushes = $installs = 0;
$network_admin = false;

function check( bool $condition, string $message ): void {
	if ( ! $condition ) {
		throw new RuntimeException( $message );
	}
	echo "PASS: $message\n";
}
function add_filter( $tag, $callback, $priority = 10, $accepted = 1 ): void {
	$GLOBALS['hooks'][ $tag ][ $priority ][] = array( $callback, $accepted );
}
function add_action( $tag, $callback, $priority = 10, $accepted = 1 ): void {
	add_filter( $tag, $callback, $priority, $accepted );
}
function apply_filters( $tag, $value, ...$args ) {
	$priorities = $GLOBALS['hooks'][ $tag ] ?? array();
	ksort( $priorities );
	foreach ( $priorities as $callbacks ) {
		foreach ( $callbacks as [ $callback, $accepted ] ) {
			$value = $callback( ...array_slice( array( $value, ...$args ), 0, $accepted ) );
		}
	}
	return $value;
}
function do_action( $tag, ...$args ): void {
	$priorities = $GLOBALS['hooks'][ $tag ] ?? array();
	ksort( $priorities );
	foreach ( $priorities as $callbacks ) {
		foreach ( $callbacks as [ $callback, $accepted ] ) {
			$callback( ...array_slice( $args, 0, $accepted ) );
		}
	}
}
function __( $text, $domain = '' ) { return $text; }
function get_option( $key, $default = false ) { return $GLOBALS['options'][ $key ] ?? $default; }
function update_option( $key, $value, $autoload = null ) { $GLOBALS['options'][ $key ] = $value; return true; }
function add_option( $key, $value ) { $GLOBALS['options'][ $key ] ??= $value; }
function delete_option( $key ) { unset( $GLOBALS['options'][ $key ] ); }
function register_post_type( $type, $args ) { $GLOBALS['types'][ $type ] = $args; }
function register_taxonomy( $type, $objects, $args ) { $GLOBALS['taxonomies'][ $type ] = $args; }
function add_shortcode( $name, $callback ) { $GLOBALS['shortcodes'][ $name ] = $callback; }
function flush_rewrite_rules( $hard = true ) {
	check( isset( $GLOBALS['types']['service'] ), 'Services registered before routes refresh' );
	++$GLOBALS['flushes'];
}
function dbDelta( $sql ) {
	check( str_contains( $sql, 'wp_katalyst_client_documents' ), 'Existing private document table name retained' );
	++$GLOBALS['installs'];
}
function get_template_directory() { return $GLOBALS['theme']; }
function get_theme_file_path( $path ) { return get_template_directory() . '/' . $path; }
function get_theme_file_uri( $path ) { return 'https://example.test/wp-content/themes/custom-theme/' . $path; }
function is_network_admin() { return $GLOBALS['network_admin']; }
function get_post( $id ) { return $GLOBALS['posts'][ $id ] ?? null; }
function wp_insert_post( $data, $error = false ) {
	$id = count( $GLOBALS['posts'] ) + 1;
	$GLOBALS['posts'][ $id ] = new WP_Post( array( 'ID' => $id ) + $data );
	return $id;
}
function wp_update_post( $data, $error = false ) {
	throw new RuntimeException( 'Initialization must not rewrite an existing page in this test.' );
}
function has_shortcode( $content, $tag ) { return str_contains( $content, '[' . $tag . ']' ); }
function is_wp_error( $value ) { return $value instanceof WP_Error; }
function wp_slash( $value ) { return $value; }
function get_role( $role ) { return $GLOBALS['role']; }
function is_singular() { return true; }
function get_queried_object() { return get_post( get_option( 'katalyst_client_portal_page_id' ) ); }
function wp_enqueue_style( $handle, $url, $dependencies, $version ) { $GLOBALS['styles'][ $handle ] = $url; }

class WP_Error { public function __construct( ...$args ) {} }
class WP_Post {
	public int $ID;
	public string $post_type, $post_status, $post_title, $post_name, $post_content, $comment_status, $ping_status;
	public function __construct( array $data ) { foreach ( $data as $key => $value ) { $this->$key = $value; } }
}
class WP_CLI {
	public static array $commands = array();
	public static function add_command( $name, $command ) { self::$commands[ $name ] = $command; }
}
$role = new class {
	public array $caps = array();
	public function add_cap( $cap ) { $this->caps[ $cap ] = true; }
};
$wpdb = new class {
	public string $prefix = 'wp_';
	public function get_charset_collate() { return ''; }
};

// Plugins load first. The theme must not wait for plugins_loaded a second time.
do_action( 'plugins_loaded' );
require $theme . '/inc/features.php';
do_action( 'after_setup_theme' );
do_action( 'init' );
check( isset( $types['service'], $types['katalyst_project'], $types['katalyst_enquiry'], $types['katalyst_client'] ), 'All four content types load from the theme' );
check( 'services' === $types['service']['rest_base'] && 'projects' === $types['katalyst_project']['rest_base'], 'Public REST collections retain their identifiers' );
check( false === $types['katalyst_enquiry']['public'] && false === $types['katalyst_client']['public'], 'Enquiries and clients remain private' );
check( isset( $taxonomies['service_capability'], $taxonomies['project_category'], $taxonomies['project_tag'] ), 'Existing taxonomy identifiers retained' );
check( isset( $shortcodes['katalyst_project_form'], $shortcodes['katalyst_client_portal'] ), 'Enquiry and client shortcodes registered' );
check( isset( $role->caps['edit_katalyst_enquiries'], $role->caps['edit_katalyst_clients'] ), 'Fresh theme installation grants administrator access' );
check( 1 === $installs && 1 === count( $posts ), 'Fresh initialization prepares storage and exactly one client page' );
check( '0' === get_option( 'katalyst_enquiries_email_enabled' ), 'Notifications default to disabled' );
check( isset( WP_CLI::$commands['katalyst-cloudflare'] ), 'Storage migration CLI command still registers' );
check( isset( $hooks['admin_post_nopriv_katalyst_client_document'], $hooks['wp_privacy_personal_data_exporters'], $hooks['wp_privacy_personal_data_erasers'] ), 'Private document and privacy handlers registered' );

// Simulate saved settings and edited content from an existing installation.
update_option( 'katalyst_enquiries_email_enabled', '1' );
update_option( 'katalyst_enquiries_recipient_email', 'owner@example.test' );
$posts[1]->post_content = 'An intentionally customized client access page';
$before = serialize( array( $options, $posts ) );
do_action( 'init' );
check( $before === serialize( array( $options, $posts ) ) && 1 === $installs, 'Subsequent initialization preserves settings, edited pages and schema' );
check( 1 === $flushes, 'Normal requests do not keep flushing rewrite rules' );
do_action( 'after_switch_theme' );
do_action( 'init' );
check( 2 === $flushes && 1 === $installs, 'Theme reactivation refreshes routes without reinstalling content' );

$posts[1]->post_content = '[katalyst_client_portal]';
( new Katalyst\Enquiries\Client_Portal() )->maybe_enqueue_assets();
check( get_theme_file_uri( 'inc/enquiries/assets/client-portal.css' ) === $styles['katalyst-client-portal'], 'Client stylesheet uses the public theme URL' );
check( is_file( get_theme_file_path( 'inc/enquiries/assets/client-portal.css' ) ), 'Client stylesheet is bundled with the theme' );
check( null === apply_filters( 'katalyst_enquiries_pre_store_document', null, 1, 'test.pdf', '%PDF-1.4' ), 'Unconfigured Cloudflare leaves MySQL storage available' );

// AI still imports the original enquiry class, even though it now lives in theme.
require $root . '/wp-content/plugins/katalyst-ai/includes/class-project-planner.php';
check( class_exists( Katalyst\AI\Project_Planner::class ) && class_exists( Katalyst\Enquiries\Enquiry_Form::class ), 'AI planner and enquiry class remain compatible' );

// Early MU bridge: retain stored activation state for rollback and other themes.
require $root . '/wp-content/mu-plugins/katalyst-admin/theme-features-compat.php';
$retired = Katalyst\Admin\Theme_Features_Compat\retired_plugins();
$active = array_merge( $retired, array( 'katalyst-ai/katalyst-ai.php', 'post-smtp/postman-smtp.php' ) );
$expected = array_slice( $active, 4 );
check( $expected === apply_filters( 'option_active_plugins', $active ), 'Bridge excludes only the four retired plugins' );
$network = array_fill_keys( $active, 123 );
check( array_fill_keys( $expected, 123 ) === apply_filters( 'site_option_active_sitewide_plugins', $network ), 'Network activation also avoids duplicate loading for this theme' );
check( array_fill_keys( $expected, 123 ) === apply_filters( 'all_plugins', $network ), 'Retired plugins leave the site plugin list' );
$network_admin = true;
check( $network === apply_filters( 'all_plugins', $network ), 'Network administrators can still manage plugins for other sites' );
check( $network === apply_filters( 'site_option_active_sitewide_plugins', $network ), 'Network administration retains network activation settings' );
$network_admin = false;
$theme = $fixture;
check( $active === apply_filters( 'option_active_plugins', $active ) && $network === apply_filters( 'site_option_active_sitewide_plugins', $network ), 'Theme rollback restores legacy loading without changing stored settings' );
$theme = $root . '/wp-content/themes/custom-theme';

// Already-loaded legacy classes must not cause redeclarations or duplicate hooks.
$before = count( $hooks['init'][10] );
foreach ( array( 'services', 'projects', 'enquiries', 'cloudflare' ) as $feature ) {
	require $theme . '/inc/' . $feature . '/bootstrap.php';
}
check( $before === count( $hooks['init'][10] ) && 4 === count( $GLOBALS['custom_theme_legacy_features'] ), 'Manual upgrades with preloaded classes avoid duplicate initialization' );

echo "Theme feature lifecycle checks passed.\n";
