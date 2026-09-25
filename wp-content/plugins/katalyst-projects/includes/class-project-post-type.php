<?php
/**
 * Portfolio project content and administration.
 *
 * @package KatalystProjects
 */

declare(strict_types=1);

namespace Katalyst\Projects;

final class Project_Post_Type {
	public const TYPE              = 'katalyst_project';
	public const CATEGORY_TAXONOMY = 'project_category';
	public const TAG_TAXONOMY      = 'project_tag';

	/**
	 * Register project content hooks.
	 */
	public function register(): void {
		add_action( 'init', array( self::class, 'register_type' ) );
	}

	/**
	 * Register editable projects and their portfolio taxonomies.
	 */
	public static function register_type(): void {
		register_post_type(
			self::TYPE,
			array(
				'labels'              => array(
					'name'                     => __( 'Projects', 'katalyst-projects' ),
					'singular_name'            => __( 'Project', 'katalyst-projects' ),
					'menu_name'                => __( 'Projects', 'katalyst-projects' ),
					'name_admin_bar'           => __( 'Project', 'katalyst-projects' ),
					'add_new'                  => __( 'Add project', 'katalyst-projects' ),
					'add_new_item'             => __( 'Add project', 'katalyst-projects' ),
					'new_item'                 => __( 'New project', 'katalyst-projects' ),
					'edit_item'                => __( 'Edit project', 'katalyst-projects' ),
					'all_items'                => __( 'All projects', 'katalyst-projects' ),
					'search_items'             => __( 'Search projects', 'katalyst-projects' ),
					'not_found'                => __( 'No projects found.', 'katalyst-projects' ),
					'not_found_in_trash'       => __( 'No projects found in Trash.', 'katalyst-projects' ),
					'featured_image'           => __( 'Project image', 'katalyst-projects' ),
					'set_featured_image'       => __( 'Set project image', 'katalyst-projects' ),
					'remove_featured_image'    => __( 'Remove project image', 'katalyst-projects' ),
					'use_featured_image'       => __( 'Use as project image', 'katalyst-projects' ),
					'item_published'           => __( 'Project published.', 'katalyst-projects' ),
					'item_published_privately' => __( 'Project published privately.', 'katalyst-projects' ),
					'item_reverted_to_draft'   => __( 'Project returned to draft.', 'katalyst-projects' ),
					'item_updated'             => __( 'Project updated.', 'katalyst-projects' ),
				),
				'public'              => true,
				'publicly_queryable'  => false,
				'exclude_from_search' => true,
				'show_ui'             => true,
				'show_in_menu'        => true,
				'show_in_nav_menus'   => false,
				'show_in_admin_bar'   => true,
				'show_in_rest'        => true,
				'rest_base'           => 'projects',
				'menu_icon'           => 'dashicons-portfolio',
				'menu_position'       => 22,
				'supports'            => array(
					'title',
					'editor',
					'excerpt',
					'thumbnail',
					'revisions',
					'page-attributes',
				),
				'has_archive'         => false,
				'rewrite'             => false,
				'query_var'           => false,
				'can_export'          => true,
				'delete_with_user'    => false,
				'capability_type'     => 'page',
				'map_meta_cap'        => true,
				'template'            => array(
					array(
						'core/paragraph',
						array(
							'placeholder' => __( 'Describe the challenge, the approach, and the result.', 'katalyst-projects' ),
						),
					),
				),
			)
		);

		register_taxonomy(
			self::CATEGORY_TAXONOMY,
			array( self::TYPE ),
			array(
				'labels'            => array(
					'name'          => __( 'Project categories', 'katalyst-projects' ),
					'singular_name' => __( 'Project category', 'katalyst-projects' ),
					'menu_name'     => __( 'Categories', 'katalyst-projects' ),
					'all_items'     => __( 'All project categories', 'katalyst-projects' ),
					'edit_item'     => __( 'Edit project category', 'katalyst-projects' ),
					'add_new_item'  => __( 'Add project category', 'katalyst-projects' ),
				),
				'public'            => true,
				'publicly_queryable' => false,
				'show_ui'           => true,
				'show_admin_column' => true,
				'show_in_nav_menus' => false,
				'show_in_rest'      => true,
				'hierarchical'      => true,
				'rewrite'           => false,
				'query_var'         => false,
			)
		);

		register_taxonomy(
			self::TAG_TAXONOMY,
			array( self::TYPE ),
			array(
				'labels'            => array(
					'name'          => __( 'Project tags', 'katalyst-projects' ),
					'singular_name' => __( 'Project tag', 'katalyst-projects' ),
					'menu_name'     => __( 'Tags', 'katalyst-projects' ),
					'all_items'     => __( 'All project tags', 'katalyst-projects' ),
					'edit_item'     => __( 'Edit project tag', 'katalyst-projects' ),
					'add_new_item'  => __( 'Add project tag', 'katalyst-projects' ),
				),
				'public'            => true,
				'publicly_queryable' => false,
				'show_ui'           => true,
				'show_admin_column' => false,
				'show_in_nav_menus' => false,
				'show_in_rest'      => true,
				'hierarchical'      => false,
				'rewrite'           => false,
				'query_var'         => false,
			)
		);
	}

	/**
	 * Prepare project administration.
	 */
	public static function activate(): void {
		self::register_type();
		flush_rewrite_rules();
	}

	/**
	 * Refresh routes when the plugin is disabled.
	 */
	public static function deactivate(): void {
		flush_rewrite_rules();
	}
}
