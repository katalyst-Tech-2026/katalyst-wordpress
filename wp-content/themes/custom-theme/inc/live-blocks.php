<?php
/**
 * Live collections and the secure enquiry form inside Gutenberg pages.
 *
 * @package CustomTheme
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function custom_theme_register_live_blocks(): void {
	$blocks = array(
		'service-directory' => array(
			'title'       => __( 'Katalyst services', 'custom-theme' ),
			'description' => __( 'Published services appear here automatically. Edit their text and images in Services.', 'custom-theme' ),
			'manageUrl'   => admin_url( 'edit.php?post_type=service' ),
			'icon'        => 'screenoptions',
		),
		'project-grid' => array(
			'title'       => __( 'Katalyst projects', 'custom-theme' ),
			'description' => __( 'Published projects appear here automatically. Edit their text, images and categories in Projects.', 'custom-theme' ),
			'manageUrl'   => admin_url( 'edit.php?post_type=katalyst_project' ),
			'icon'        => 'portfolio',
			'attributes'  => array(
				'showFilters' => array( 'type' => 'boolean', 'default' => false ),
			),
		),
		'insights-grid' => array(
			'title'       => __( 'Katalyst insights', 'custom-theme' ),
			'description' => __( 'The three latest published posts appear here automatically. Edit them in Posts.', 'custom-theme' ),
			'manageUrl'   => admin_url( 'edit.php' ),
			'icon'        => 'admin-post',
		),
		'enquiry-form' => array(
			'title'       => __( 'Katalyst enquiry form', 'custom-theme' ),
			'description' => __( 'This is a preview of the secure enquiry form. Submission handling and email settings stay in Enquiries.', 'custom-theme' ),
			'manageUrl'   => admin_url( 'edit.php?post_type=katalyst_enquiry' ),
			'icon'        => 'email',
		),
	);

	wp_register_script(
		'custom-theme-live-blocks',
		get_theme_file_uri( 'assets/js/editor-blocks.js' ),
		array( 'wp-blocks', 'wp-element', 'wp-block-editor', 'wp-components', 'wp-server-side-render', 'wp-i18n' ),
		(string) filemtime( get_theme_file_path( 'assets/js/editor-blocks.js' ) ),
		true
	);
	wp_add_inline_script(
		'custom-theme-live-blocks',
		'window.katalystLiveBlocks = ' . wp_json_encode( $blocks ) . ';',
		'before'
	);

	foreach ( $blocks as $name => $settings ) {
		register_block_type(
			'custom-theme/' . $name,
			array(
				'api_version'     => 3,
				'title'           => $settings['title'],
				'description'     => $settings['description'],
				'category'        => 'widgets',
				'attributes'      => $settings['attributes'] ?? array(),
				'supports'        => array( 'html' => false, 'contentRole' => true ),
				'editor_script'   => 'custom-theme-live-blocks',
				'render_callback' => 'custom_theme_render_live_block',
			)
		);
	}
}
add_action( 'init', 'custom_theme_register_live_blocks' );

/**
 * Reuse the existing public components rather than copying their query logic.
 *
 * @param array<string, mixed> $attributes Block attributes.
 */
function custom_theme_render_live_block( array $attributes, string $content, WP_Block $block ): string {
	ob_start();

	switch ( $block->name ) {
		case 'custom-theme/service-directory':
			get_template_part( 'template-parts/reference/service-directory' );
			break;
		case 'custom-theme/project-grid':
			$show_filters = ! empty( $attributes['showFilters'] );
			get_template_part(
				'template-parts/reference/project-grid',
				null,
				array(
					'projects'     => custom_theme_project_items( $show_filters ? 50 : 6 ),
					'show_filters' => $show_filters,
				)
			);
			break;
		case 'custom-theme/insights-grid':
			get_template_part( 'template-parts/reference/insights-grid', null, array( 'limit' => 3 ) );
			break;
		case 'custom-theme/enquiry-form':
			if ( shortcode_exists( 'katalyst_project_form' ) ) {
				echo do_shortcode( '[katalyst_project_form variant="embedded"]' );
			} else {
				wp_trigger_error( __FUNCTION__, __( 'The Katalyst enquiry plugin must be active to display the enquiry form.', 'custom-theme' ), E_USER_WARNING );
				echo '<p role="alert">' . esc_html__( 'The enquiry form is unavailable. Please contact the site administrator.', 'custom-theme' ) . '</p>';
			}
			break;
	}

	return '<div ' . get_block_wrapper_attributes( array( 'class' => 'katalyst-live-content' ) ) . '>' . ob_get_clean() . '</div>';
}
