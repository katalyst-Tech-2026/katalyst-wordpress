<?php
/**
 * Team member post type and meta fields.
 *
 * Meta fields:
 *   _katalyst_member_role        string  Job title / role
 *   _katalyst_member_bio         string  Back-compat; bio also lives in post_content
 *   _katalyst_member_resume_url  string  Resume / CV download URL
 *   _katalyst_member_github      string  GitHub profile URL
 *   _katalyst_member_linkedin    string  LinkedIn profile URL
 *   _katalyst_member_twitter     string  Twitter / X profile URL
 *   _katalyst_member_skills      string  JSON: [{"name":"PHP","color":"#3b82f6"}]
 *   _katalyst_member_experience  string  JSON array of experience entries
 *
 * @package KatalystTeam
 */

declare(strict_types=1);

namespace Katalyst\Team;

final class Team_Member_Post_Type {

	public const TYPE = 'katalyst_member';

	public const META_ROLE        = '_katalyst_member_role';
	public const META_BIO         = '_katalyst_member_bio'; // kept for back-compat; bio now also in post_content
	public const META_RESUME_URL  = '_katalyst_member_resume_url';
	public const META_GITHUB      = '_katalyst_member_github';
	public const META_LINKEDIN    = '_katalyst_member_linkedin';
	public const META_TWITTER     = '_katalyst_member_twitter';
	public const META_EMAIL       = '_katalyst_member_email';
	public const META_CAREER_SUMMARY = '_katalyst_member_career_summary';
	public const META_SKILLS      = '_katalyst_member_skills'; // JSON: [{"name":"PHP","color":"#3b82f6"}]
	public const META_EXPERIENCE  = '_katalyst_member_experience'; // JSON array
	public const META_EDUCATION   = '_katalyst_member_education'; // JSON array
	public const META_PROJECTS    = '_katalyst_member_projects';  // JSON: [{"projectId":123,"role":"Lead Developer"}]

	/**
	 * Register hooks.
	 */
	public function register(): void {
		add_action( 'init', array( self::class, 'register_type' ) );
		add_action( 'init', array( self::class, 'register_meta' ) );
		add_action( 'add_meta_boxes', array( self::class, 'add_meta_boxes' ) );
		add_action( 'save_post_' . self::TYPE, array( self::class, 'save_meta' ) );
	}

	/**
	 * Register the team member post type.
	 */
	public static function register_type(): void {
		register_post_type(
			self::TYPE,
			array(
				'labels'              => array(
					'name'                     => __( 'Team', 'custom-theme' ),
					'singular_name'            => __( 'Team member', 'custom-theme' ),
					'menu_name'                => __( 'Team', 'custom-theme' ),
					'name_admin_bar'           => __( 'Team member', 'custom-theme' ),
					'add_new'                  => __( 'Add member', 'custom-theme' ),
					'add_new_item'             => __( 'Add team member', 'custom-theme' ),
					'new_item'                 => __( 'New team member', 'custom-theme' ),
					'edit_item'                => __( 'Edit team member', 'custom-theme' ),
					'view_item'                => __( 'View team member', 'custom-theme' ),
					'all_items'                => __( 'All members', 'custom-theme' ),
					'search_items'             => __( 'Search team', 'custom-theme' ),
					'not_found'                => __( 'No team members found.', 'custom-theme' ),
					'not_found_in_trash'       => __( 'No team members found in Trash.', 'custom-theme' ),
					'featured_image'           => __( 'Profile photo', 'custom-theme' ),
					'set_featured_image'       => __( 'Set profile photo', 'custom-theme' ),
					'remove_featured_image'    => __( 'Remove profile photo', 'custom-theme' ),
					'use_featured_image'       => __( 'Use as profile photo', 'custom-theme' ),
					'item_published'           => __( 'Team member published.', 'custom-theme' ),
					'item_published_privately' => __( 'Team member published privately.', 'custom-theme' ),
					'item_reverted_to_draft'   => __( 'Team member reverted to draft.', 'custom-theme' ),
					'item_updated'             => __( 'Team member updated.', 'custom-theme' ),
				),
				'public'              => true,
				'publicly_queryable'  => true,
				'exclude_from_search' => false,
				'show_ui'             => true,
				'show_in_menu'        => true,
				'show_in_nav_menus'   => false,
				'show_in_admin_bar'   => true,
				'show_in_rest'        => true,
				'rest_base'           => 'team-members',
				'menu_icon'           => 'dashicons-groups',
				'menu_position'       => 23,
				'supports'            => array(
					'title',
					'editor',
					'thumbnail',
					'revisions',
					'page-attributes',
				),
				'hierarchical'        => false,
				'has_archive'         => false,
				'rewrite'             => array(
					'slug'       => 'team',
					'with_front' => false,
				),
				'query_var'           => true,
				'can_export'          => true,
				'delete_with_user'    => false,
				'capability_type'     => 'page',
				'map_meta_cap'        => true,
			)
		);
	}

	/**
	 * Register meta fields for the REST API and block editor.
	 */
	public static function register_meta(): void {
		if ( ! function_exists( 'register_post_meta' ) ) {
			return;
		}

		register_post_meta(
			self::TYPE,
			self::META_ROLE,
			array(
				'type'              => 'string',
				'description'       => __( 'Job title or role.', 'custom-theme' ),
				'single'            => true,
				'default'           => '',
				'sanitize_callback' => 'sanitize_text_field',
				'auth_callback'     => fn() => current_user_can( 'edit_posts' ),
				'show_in_rest'      => true,
			)
		);

		register_post_meta(
			self::TYPE,
			self::META_BIO,
			array(
				'type'              => 'string',
				'description'       => __( 'Member bio (back-compat). Bio now also lives in post_content.', 'custom-theme' ),
				'single'            => true,
				'default'           => '',
				'sanitize_callback' => 'sanitize_textarea_field',
				'auth_callback'     => fn() => current_user_can( 'edit_posts' ),
				'show_in_rest'      => true,
			)
		);

		register_post_meta(
			self::TYPE,
			self::META_RESUME_URL,
			array(
				'type'              => 'string',
				'description'       => __( 'Resume or CV download URL.', 'custom-theme' ),
				'single'            => true,
				'default'           => '',
				'sanitize_callback' => 'esc_url_raw',
				'auth_callback'     => fn() => current_user_can( 'edit_posts' ),
				'show_in_rest'      => true,
			)
		);

		register_post_meta(
			self::TYPE,
			self::META_GITHUB,
			array(
				'type'              => 'string',
				'description'       => __( 'GitHub profile URL.', 'custom-theme' ),
				'single'            => true,
				'default'           => '',
				'sanitize_callback' => 'esc_url_raw',
				'auth_callback'     => fn() => current_user_can( 'edit_posts' ),
				'show_in_rest'      => true,
			)
		);

		register_post_meta(
			self::TYPE,
			self::META_LINKEDIN,
			array(
				'type'              => 'string',
				'description'       => __( 'LinkedIn profile URL.', 'custom-theme' ),
				'single'            => true,
				'default'           => '',
				'sanitize_callback' => 'esc_url_raw',
				'auth_callback'     => fn() => current_user_can( 'edit_posts' ),
				'show_in_rest'      => true,
			)
		);

		register_post_meta(
			self::TYPE,
			self::META_TWITTER,
			array(
				'type'              => 'string',
				'description'       => __( 'Twitter / X profile URL.', 'custom-theme' ),
				'single'            => true,
				'default'           => '',
				'sanitize_callback' => 'esc_url_raw',
				'auth_callback'     => fn() => current_user_can( 'edit_posts' ),
				'show_in_rest'      => true,
			)
		);

		register_post_meta(
			self::TYPE,
			self::META_EMAIL,
			array(
				'type'              => 'string',
				'description'       => __( 'Public contact email address.', 'custom-theme' ),
				'single'            => true,
				'default'           => '',
				'sanitize_callback' => 'sanitize_email',
				'auth_callback'     => fn() => current_user_can( 'edit_posts' ),
				'show_in_rest'      => true,
			)
		);

		register_post_meta(
			self::TYPE,
			self::META_CAREER_SUMMARY,
			array(
				'type'              => 'string',
				'description'       => __( 'Optional career summary override. If set, replaces the auto-generated sentence.', 'custom-theme' ),
				'single'            => true,
				'default'           => '',
				'sanitize_callback' => 'sanitize_textarea_field',
				'auth_callback'     => fn() => current_user_can( 'edit_posts' ),
				'show_in_rest'      => true,
			)
		);

		register_post_meta(
			self::TYPE,
			self::META_SKILLS,			array(
				'type'              => 'string',
				'description'       => __( 'Skills as JSON: [{"name":"PHP","color":"#3b82f6"}].', 'custom-theme' ),
				'single'            => true,
				'default'           => '',
				'sanitize_callback' => 'sanitize_text_field',
				'auth_callback'     => fn() => current_user_can( 'edit_posts' ),
				'show_in_rest'      => true,
			)
		);

		register_post_meta(
			self::TYPE,
			self::META_EXPERIENCE,
			array(
				'type'              => 'string',
				'description'       => __( 'Experience entries as a JSON array.', 'custom-theme' ),
				'single'            => true,
				'default'           => '',
				'sanitize_callback' => 'sanitize_text_field',
				'auth_callback'     => fn() => current_user_can( 'edit_posts' ),
				'show_in_rest'      => true,
			)
		);

		register_post_meta(
			self::TYPE,
			self::META_EDUCATION,
			array(
				'type'              => 'string',
				'description'       => __( 'Education entries as a JSON array.', 'custom-theme' ),
				'single'            => true,
				'default'           => '',
				'sanitize_callback' => 'sanitize_text_field',
				'auth_callback'     => fn() => current_user_can( 'edit_posts' ),
				'show_in_rest'      => true,
			)
		);

		register_post_meta(
			self::TYPE,
			self::META_PROJECTS,
			array(
				'type'              => 'string',
				'description'       => __( 'Projects as JSON: [{"projectId":123,"role":"Lead Developer"}].', 'custom-theme' ),
				'single'            => true,
				'default'           => '',
				'sanitize_callback' => 'sanitize_text_field',
				'auth_callback'     => fn() => current_user_can( 'edit_posts' ),
				'show_in_rest'      => true,
			)
		);
	}

	/**
	 * Delegate metabox registration to Team_Member_Meta.
	 */
	public static function add_meta_boxes(): void {
		Team_Member_Meta::add_meta_boxes();
	}

	/**
	 * Delegate metabox saving to Team_Member_Meta.
	 */
	public static function save_meta( int $post_id ): void {
		Team_Member_Meta::save( $post_id );
	}

	/**
	 * Return all published team members ordered by menu_order.
	 *
	 * @return \WP_Post[]
	 */
	public static function get_members(): array {
		$query = new \WP_Query(
			array(
				'post_type'              => self::TYPE,
				'post_status'            => 'publish',
				'posts_per_page'         => 50,
				'orderby'                => 'menu_order',
				'order'                  => 'ASC',
				'no_found_rows'          => true,
				'cache_results'          => false,
				'update_post_term_cache' => false,
			)
		);

		return $query->posts;
	}

	/**
	 * Return structured data for a single team member.
	 *
	 * @param int $post_id Post ID.
	 * @return array{role:string,resume_url:string,github:string,linkedin:string,twitter:string,skills:array,experience:array}
	 */
	public static function get_member_data( int $post_id ): array {
		return array(
			'role'           => (string) get_post_meta( $post_id, self::META_ROLE, true ),
			'resume_url'     => (string) get_post_meta( $post_id, self::META_RESUME_URL, true ),
			'email'          => (string) get_post_meta( $post_id, self::META_EMAIL, true ),
			'github'         => (string) get_post_meta( $post_id, self::META_GITHUB, true ),
			'linkedin'       => (string) get_post_meta( $post_id, self::META_LINKEDIN, true ),
			'twitter'        => (string) get_post_meta( $post_id, self::META_TWITTER, true ),
			'career_summary' => (string) get_post_meta( $post_id, self::META_CAREER_SUMMARY, true ),
			'skills'         => json_decode( (string) get_post_meta( $post_id, self::META_SKILLS, true ), true ) ?: array(),
			'experience'     => json_decode( (string) get_post_meta( $post_id, self::META_EXPERIENCE, true ), true ) ?: array(),
			'education'      => json_decode( (string) get_post_meta( $post_id, self::META_EDUCATION, true ), true ) ?: array(),
			'projects'       => json_decode( (string) get_post_meta( $post_id, self::META_PROJECTS, true ), true ) ?: array(),
		);
	}
}
