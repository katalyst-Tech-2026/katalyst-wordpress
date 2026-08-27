<?php
/**
 * Plugin Name: Katalyst Admin
 * Description: Branded WordPress administration experience for Katalyst Technologies.
 * Version: 0.1.0
 * Requires at least: 7.1
 * Requires PHP: 8.3
 * Author: Katalyst Technologies
 * Text Domain: katalyst-admin
 *
 * @package KatalystAdmin
 */

declare(strict_types=1);

namespace Katalyst\Admin;

use WP_Admin_Bar;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const VERSION = '0.1.0';

/**
 * Return an asset URL with a file-based cache version.
 *
 * @return array{url: string, version: string}
 */
function asset(string $filename): array {
	$path = __DIR__ . '/katalyst-admin/' . $filename;

	return array(
		'url'     => plugins_url('katalyst-admin/' . $filename, __FILE__),
		'version' => is_file($path) ? (string) filemtime($path) : VERSION,
	);
}

/**
 * Load the administration theme.
 */
function enqueue_admin_assets(): void {
	$stylesheet = asset('admin.css');

	wp_enqueue_style(
		'katalyst-admin',
		$stylesheet['url'],
		array('dashicons'),
		$stylesheet['version']
	);
}
add_action('admin_enqueue_scripts', __NAMESPACE__ . '\enqueue_admin_assets');

/**
 * Scope the visual layer so it cannot affect the public site.
 */
function add_admin_body_class(string $classes): string {
	return trim($classes . ' katalyst-admin');
}
add_filter('admin_body_class', __NAMESPACE__ . '\add_admin_body_class');

/**
 * Load a matching login experience.
 */
function enqueue_login_assets(): void {
	$stylesheet = asset('login.css');

	wp_enqueue_style(
		'katalyst-admin-login',
		$stylesheet['url'],
		array(),
		$stylesheet['version']
	);
}
add_action('login_enqueue_scripts', __NAMESPACE__ . '\enqueue_login_assets');

/**
 * Point the login brand back to the website.
 */
function login_header_url(): string {
	return home_url('/');
}
add_filter('login_headerurl', __NAMESPACE__ . '\login_header_url');

/**
 * Make the login brand understandable to assistive technology.
 */
function login_header_text(): string {
	return sprintf(
		/* translators: %s: Site name. */
		__('%s administration', 'katalyst-admin'),
		get_bloginfo('name')
	);
}
add_filter('login_headertext', __NAMESPACE__ . '\login_header_text');

/**
 * Replace the WordPress mark with the Katalyst workspace brand.
 */
function customize_admin_bar(WP_Admin_Bar $admin_bar): void {
	$admin_bar->add_node(
		array(
			'id'    => 'wp-logo',
			'title' => sprintf(
				'<span class="katalyst-admin-mark" aria-hidden="true">K</span><span class="katalyst-admin-name">%s</span>',
				esc_html__('Katalyst', 'katalyst-admin')
			),
			'href'  => admin_url(),
			'meta'  => array(
				'title' => esc_attr__('Katalyst dashboard', 'katalyst-admin'),
			),
		)
	);
}
add_action('admin_bar_menu', __NAMESPACE__ . '\customize_admin_bar', 100);

/**
 * Add a useful branded command centre to the dashboard.
 */
function register_dashboard_widget(): void {
	wp_add_dashboard_widget(
		'katalyst_command_centre',
		__('Katalyst command centre', 'katalyst-admin'),
		__NAMESPACE__ . '\render_dashboard_widget'
	);
}
add_action('wp_dashboard_setup', __NAMESPACE__ . '\register_dashboard_widget');

/**
 * Render dashboard shortcuts according to the current user's capabilities.
 */
function render_dashboard_widget(): void {
	$page_counts      = wp_count_posts('page');
	$published_pages = isset($page_counts->publish) ? (int) $page_counts->publish : 0;
	?>
	<div class="katalyst-command-centre">
		<div class="katalyst-command-hero">
			<p class="katalyst-command-eyebrow"><?php esc_html_e('Site workspace', 'katalyst-admin'); ?></p>
			<h2><?php esc_html_e('Create boldly. Publish confidently.', 'katalyst-admin'); ?></h2>
			<p>
				<?php
				echo esc_html(
					sprintf(
						/* translators: %d: Number of published pages. */
						_n(
							'%d published page is live and ready for your audience.',
							'%d published pages are live and ready for your audience.',
							$published_pages,
							'katalyst-admin'
						),
						$published_pages
					)
				);
				?>
			</p>
			<div class="katalyst-command-actions">
				<?php if (current_user_can('edit_pages')) : ?>
					<a class="button button-primary" href="<?php echo esc_url(admin_url('post-new.php?post_type=page')); ?>">
						<?php esc_html_e('Create a page', 'katalyst-admin'); ?>
					</a>
					<a class="button" href="<?php echo esc_url(admin_url('edit.php?post_type=page')); ?>">
						<?php esc_html_e('Manage content', 'katalyst-admin'); ?>
					</a>
				<?php endif; ?>
			</div>
		</div>

		<div class="katalyst-command-links">
			<a href="<?php echo esc_url(home_url('/')); ?>">
				<span class="dashicons dashicons-external" aria-hidden="true"></span>
				<span>
					<strong><?php esc_html_e('View website', 'katalyst-admin'); ?></strong>
					<small><?php esc_html_e('Open the public experience', 'katalyst-admin'); ?></small>
				</span>
			</a>
			<?php if (current_user_can('customize')) : ?>
				<a href="<?php echo esc_url(admin_url('customize.php')); ?>">
					<span class="dashicons dashicons-art" aria-hidden="true"></span>
					<span>
						<strong><?php esc_html_e('Shape the brand', 'katalyst-admin'); ?></strong>
						<small><?php esc_html_e('Update identity and navigation', 'katalyst-admin'); ?></small>
					</span>
				</a>
			<?php endif; ?>
			<?php if (current_user_can('manage_options')) : ?>
				<a href="<?php echo esc_url(admin_url('options-general.php')); ?>">
					<span class="dashicons dashicons-admin-settings" aria-hidden="true"></span>
					<span>
						<strong><?php esc_html_e('Site settings', 'katalyst-admin'); ?></strong>
						<small><?php esc_html_e('Manage core preferences', 'katalyst-admin'); ?></small>
					</span>
				</a>
			<?php endif; ?>
		</div>
	</div>
	<?php
}

/**
 * Brand the administration footer without hiding the WordPress version.
 */
function admin_footer_text(): string {
	return sprintf(
		'<span class="katalyst-admin-footer">%1$s <strong>%2$s</strong></span>',
		esc_html__('Powered by', 'katalyst-admin'),
		esc_html__('Katalyst Technologies', 'katalyst-admin')
	);
}
add_filter('admin_footer_text', __NAMESPACE__ . '\admin_footer_text');
