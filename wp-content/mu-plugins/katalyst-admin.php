<?php
/**
 * Plugin Name: Katalyst Admin
 * Description: Branded WordPress administration experience for Katalyst Technologies.
 * Version: 0.2.0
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

const VERSION = '0.2.0';

require_once __DIR__ . '/katalyst-admin/theme-features-compat.php';

/**
 * Return an asset URL with a file-based cache version.
 * Use the public loader path because __FILE__ resolves into production releases.
 *
 * @return array{url: string, version: string}
 */
function asset(string $filename): array {
	$path = __DIR__ . '/katalyst-admin/' . $filename;

	return array(
		'url'     => plugins_url('katalyst-admin/' . $filename, WPMU_PLUGIN_DIR . '/katalyst-admin.php'),
		'version' => is_file($path) ? (string) filemtime($path) : VERSION,
	);
}

/**
 * Load the administration theme.
 */
function enqueue_admin_assets(): void {
	$stylesheet = asset('admin.css');
	$script     = asset('admin.js');

	wp_enqueue_style(
		'katalyst-admin',
		$stylesheet['url'],
		array('dashicons'),
		$stylesheet['version']
	);

	wp_enqueue_script(
		'katalyst-admin',
		$script['url'],
		array(),
		$script['version'],
		true
	);

	wp_localize_script(
		'katalyst-admin',
		'katalystAdminTheme',
		array(
			'darkMode'  => __('Use dark mode', 'katalyst-admin'),
			'lightMode' => __('Use light mode', 'katalyst-admin'),
		)
	);
}
add_action('admin_enqueue_scripts', __NAMESPACE__ . '\enqueue_admin_assets');

/**
 * Scope the visual layer so it cannot affect the public site.
 */
function add_admin_body_class(string $classes): string {
	$theme = 'system';

	if (isset($_COOKIE['katalyst_admin_theme']) && is_string($_COOKIE['katalyst_admin_theme'])) {
		$requested_theme = sanitize_key(wp_unslash($_COOKIE['katalyst_admin_theme']));

		if (in_array($requested_theme, array('dark', 'light'), true)) {
			$theme = $requested_theme;
		}
	}

	return trim(sprintf('%s katalyst-admin katalyst-theme-%s', $classes, $theme));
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
 * Remove the WordPress resources menu from the administration bar.
 */
function remove_admin_bar_resources(WP_Admin_Bar $admin_bar): void {
	$admin_bar->remove_node('wp-logo');
}
add_action('admin_bar_menu', __NAMESPACE__ . '\remove_admin_bar_resources', 100);

/**
 * Keep the theme switch available when WordPress collapses or hides its menu.
 */
function add_admin_bar_theme_toggle(WP_Admin_Bar $admin_bar): void {
	$admin_bar->add_node(
		array(
			'id'     => 'katalyst-theme',
			'parent' => 'top-secondary',
			'title'  => sprintf(
				'<span class="ab-icon katalyst-admin-bar-theme-icon" aria-hidden="true"></span><span class="ab-label katalyst-admin-bar-theme-label">%s</span>',
				esc_html__('Use dark mode', 'katalyst-admin')
			),
			'href'   => '#',
			'meta'   => array(
				'class' => 'katalyst-admin-bar-theme-toggle',
				'title' => esc_attr__('Use dark mode', 'katalyst-admin'),
			),
		)
	);
}
add_action('admin_bar_menu', __NAMESPACE__ . '\add_admin_bar_theme_toggle', 101);

/**
 * Add shadcn-inspired workspace controls to the WordPress navigation.
 */
function render_sidebar_controls(): void {
	$quick_create_url = '';

	if (current_user_can('edit_pages')) {
		$quick_create_url = admin_url('post-new.php?post_type=page');
	} elseif (current_user_can('edit_posts')) {
		$quick_create_url = admin_url('post-new.php');
	}

	$site_name = get_bloginfo('name');
	?>
	<li class="katalyst-sidebar-brand">
		<a class="katalyst-sidebar-brand-link" href="<?php echo esc_url(admin_url()); ?>">
			<span class="katalyst-sidebar-mark" aria-hidden="true">K</span>
			<span class="katalyst-sidebar-name"><?php echo esc_html($site_name); ?></span>
		</a>
	</li>
	<?php if ('' !== $quick_create_url) : ?>
		<li class="katalyst-sidebar-actions">
			<a class="katalyst-sidebar-create" href="<?php echo esc_url($quick_create_url); ?>">
				<svg class="katalyst-sidebar-control-icon" viewBox="0 0 24 24" aria-hidden="true">
					<path d="M12 5v14M5 12h14"></path>
				</svg>
				<span><?php esc_html_e('Quick Create', 'katalyst-admin'); ?></span>
			</a>
			<a
				class="katalyst-sidebar-view"
				href="<?php echo esc_url(home_url('/')); ?>"
				target="_blank"
				rel="noopener noreferrer"
				aria-label="<?php esc_attr_e('View website', 'katalyst-admin'); ?>"
				title="<?php esc_attr_e('View website', 'katalyst-admin'); ?>"
			>
				<svg class="katalyst-sidebar-control-icon" viewBox="0 0 24 24" aria-hidden="true">
					<path d="M14 5h5v5M19 5l-8 8"></path>
					<path d="M19 13v5a1 1 0 0 1-1 1H6a1 1 0 0 1-1-1V6a1 1 0 0 1 1-1h5"></path>
				</svg>
			</a>
		</li>
	<?php endif; ?>
	<li class="katalyst-sidebar-theme">
		<button
			class="katalyst-theme-toggle"
			type="button"
			aria-pressed="false"
			title="<?php esc_attr_e('Use dark mode', 'katalyst-admin'); ?>"
		>
			<span class="katalyst-theme-icon-moon" aria-hidden="true"></span>
			<svg class="katalyst-theme-icon-light" viewBox="0 0 24 24" aria-hidden="true">
				<circle cx="12" cy="12" r="4"></circle>
				<path d="M12 2v2M12 20v2M4.93 4.93l1.42 1.42M17.65 17.65l1.42 1.42M2 12h2M20 12h2M4.93 19.07l1.42-1.42M17.65 6.35l1.42-1.42"></path>
			</svg>
			<span class="katalyst-theme-label"><?php esc_html_e('Use dark mode', 'katalyst-admin'); ?></span>
		</button>
	</li>
	<?php
}
add_action('adminmenu', __NAMESPACE__ . '\render_sidebar_controls');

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
