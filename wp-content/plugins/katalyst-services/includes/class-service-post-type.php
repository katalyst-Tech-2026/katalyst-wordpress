<?php
/**
 * Public service content and administration.
 *
 * @package KatalystServices
 */

declare(strict_types=1);

namespace Katalyst\Services;

final class Service_Post_Type {
	public const TYPE                = 'service';
	public const CAPABILITY_TAXONOMY = 'service_capability';

	/**
	 * Register the service content hooks.
	 */
	public function register(): void {
		add_action( 'init', array( self::class, 'register_type' ) );
	}

	/**
	 * Register editable services in WordPress and Gutenberg.
	 */
	public static function register_type(): void {
		register_post_type(
			self::TYPE,
			array(
				'labels'              => array(
					'name'                     => __( 'Services', 'katalyst-services' ),
					'singular_name'            => __( 'Service', 'katalyst-services' ),
					'menu_name'                => __( 'Services', 'katalyst-services' ),
					'name_admin_bar'           => __( 'Service', 'katalyst-services' ),
					'add_new'                  => __( 'Add service', 'katalyst-services' ),
					'add_new_item'             => __( 'Add service', 'katalyst-services' ),
					'new_item'                 => __( 'New service', 'katalyst-services' ),
					'edit_item'                => __( 'Edit service', 'katalyst-services' ),
					'view_item'                => __( 'View service', 'katalyst-services' ),
					'all_items'                => __( 'All services', 'katalyst-services' ),
					'search_items'             => __( 'Search services', 'katalyst-services' ),
					'not_found'                => __( 'No services found.', 'katalyst-services' ),
					'not_found_in_trash'       => __( 'No services found in Trash.', 'katalyst-services' ),
					'featured_image'           => __( 'Service image', 'katalyst-services' ),
					'set_featured_image'       => __( 'Set service image', 'katalyst-services' ),
					'remove_featured_image'    => __( 'Remove service image', 'katalyst-services' ),
					'use_featured_image'       => __( 'Use as service image', 'katalyst-services' ),
					'item_published'           => __( 'Service published.', 'katalyst-services' ),
					'item_published_privately' => __( 'Service published privately.', 'katalyst-services' ),
					'item_reverted_to_draft'   => __( 'Service reverted to draft.', 'katalyst-services' ),
					'item_scheduled'           => __( 'Service scheduled.', 'katalyst-services' ),
					'item_updated'             => __( 'Service updated.', 'katalyst-services' ),
				),
				'public'              => true,
				'publicly_queryable'  => true,
				'exclude_from_search' => false,
				'show_ui'             => true,
				'show_in_menu'        => true,
				'show_in_nav_menus'   => true,
				'show_in_admin_bar'   => true,
				'show_in_rest'        => true,
				'rest_base'           => 'services',
				'menu_icon'           => 'dashicons-portfolio',
				'menu_position'       => 21,
				'supports'            => array(
					'title',
					'editor',
					'thumbnail',
					'excerpt',
					'revisions',
					'page-attributes',
				),
				'hierarchical'        => false,
				'has_archive'         => false,
				'rewrite'             => array(
					'slug'       => 'services',
					'with_front' => false,
				),
				'query_var'           => true,
				'can_export'          => true,
				'delete_with_user'    => false,
				'capability_type'     => 'page',
				'map_meta_cap'        => true,
				'template'            => array(
					array(
						'core/paragraph',
						array(
							'placeholder' => __( 'Describe this service, its outcomes, and how Katalyst delivers it.', 'katalyst-services' ),
						),
					),
				),
			)
		);

		register_taxonomy(
			self::CAPABILITY_TAXONOMY,
			array( self::TYPE ),
			array(
				'labels'             => array(
					'name'                       => __( 'Capabilities', 'katalyst-services' ),
					'singular_name'              => __( 'Capability', 'katalyst-services' ),
					'search_items'               => __( 'Search capabilities', 'katalyst-services' ),
					'popular_items'              => __( 'Popular capabilities', 'katalyst-services' ),
					'all_items'                  => __( 'All capabilities', 'katalyst-services' ),
					'edit_item'                  => __( 'Edit capability', 'katalyst-services' ),
					'update_item'                => __( 'Update capability', 'katalyst-services' ),
					'add_new_item'               => __( 'Add capability', 'katalyst-services' ),
					'new_item_name'              => __( 'New capability name', 'katalyst-services' ),
					'separate_items_with_commas' => __( 'Separate capabilities with commas', 'katalyst-services' ),
					'add_or_remove_items'        => __( 'Add or remove capabilities', 'katalyst-services' ),
					'choose_from_most_used'      => __( 'Choose from the most used capabilities', 'katalyst-services' ),
					'not_found'                  => __( 'No capabilities found.', 'katalyst-services' ),
					'menu_name'                  => __( 'Capabilities', 'katalyst-services' ),
				),
				'public'             => true,
				'publicly_queryable' => true,
				'show_ui'            => true,
				'show_admin_column'  => true,
				'show_in_nav_menus'  => false,
				'show_in_rest'       => true,
				'show_tagcloud'      => false,
				'show_in_quick_edit' => true,
				'hierarchical'       => false,
				'sort'               => true,
				'args'               => array(
					'orderby' => 'term_order',
				),
				'rewrite'            => array(
					'slug'       => 'services/capability',
					'with_front' => false,
				),
				'query_var'          => true,
			)
		);
	}

	/**
	 * Make the service routes available immediately after activation.
	 */
	public static function activate(): void {
		self::register_type();
		flush_rewrite_rules();
	}

	/**
	 * Remove the service routes when the plugin is disabled.
	 */
	public static function deactivate(): void {
		flush_rewrite_rules();
	}
}
