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
	add_editor_style( 'style.css' );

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
 * Load frontend assets.
 */
function custom_theme_enqueue_assets(): void {
	$theme = wp_get_theme();

	wp_enqueue_style(
		'custom-theme',
		get_stylesheet_uri(),
		array(),
		$theme->get( 'Version' )
	);
}
add_action( 'wp_enqueue_scripts', 'custom_theme_enqueue_assets' );
