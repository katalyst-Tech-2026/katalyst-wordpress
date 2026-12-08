<?php
/**
 * Team member post type and meta fields.
 *
 * Meta fields:
 *   _katalyst_member_role   string  Job title / role
 *   _katalyst_member_skills string  Comma-separated skill tags
 *
 * The member's bio lives in the post excerpt so it is editable from the main
 * post editor without a custom metabox.
 *
 * @package KatalystTeam
 */

declare(strict_types=1);

namespace Katalyst\Team;

final class Team_Member_Post_Type {

	public const TYPE = 'katalyst_member';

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
				'public'              => false,
				'publicly_queryable'  => false,
				'exclude_from_search' => true,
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
					'excerpt',
					'thumbnail',
					'revisions',
					'page-attributes',
				),
				'hierarchical'        => false,
				'has_archive'         => false,
				'rewrite'             => false,
				'query_var'           => false,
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
			'_katalyst_member_role',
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
			'_katalyst_member_skills',
			array(
				'type'              => 'string',
				'description'       => __( 'Comma-separated skill tags shown on the team page.', 'custom-theme' ),
				'single'            => true,
				'default'           => '',
				'sanitize_callback' => 'sanitize_text_field',
				'auth_callback'     => fn() => current_user_can( 'edit_posts' ),
				'show_in_rest'      => true,
			)
		);
	}

	/**
	 * Add a simple metabox for role and skills.
	 */
	public static function add_meta_boxes(): void {
		add_meta_box(
			'katalyst_member_details',
			__( 'Member details', 'custom-theme' ),
			array( self::class, 'render_meta_box' ),
			self::TYPE,
			'normal',
			'high'
		);
	}

	/**
	 * Render the member details metabox.
	 */
	public static function render_meta_box( \WP_Post $post ): void {
		wp_nonce_field( 'katalyst_member_meta', 'katalyst_member_nonce' );

		$role   = (string) get_post_meta( $post->ID, '_katalyst_member_role', true );
		$skills = (string) get_post_meta( $post->ID, '_katalyst_member_skills', true );
		?>
		<table class="form-table" role="presentation">
			<tr>
				<th scope="row">
					<label for="katalyst_member_role"><?php esc_html_e( 'Role / job title', 'custom-theme' ); ?></label>
				</th>
				<td>
					<input
						type="text"
						id="katalyst_member_role"
						name="katalyst_member_role"
						value="<?php echo esc_attr( $role ); ?>"
						class="regular-text"
						placeholder="<?php esc_attr_e( 'e.g. Lead Engineer', 'custom-theme' ); ?>"
					>
				</td>
			</tr>
			<tr>
				<th scope="row">
					<label for="katalyst_member_skills"><?php esc_html_e( 'Skills', 'custom-theme' ); ?></label>
				</th>
				<td>
					<input
						type="text"
						id="katalyst_member_skills"
						name="katalyst_member_skills"
						value="<?php echo esc_attr( $skills ); ?>"
						class="regular-text"
						placeholder="<?php esc_attr_e( 'e.g. Strategy, Engineering, Architecture', 'custom-theme' ); ?>"
					>
					<p class="description"><?php esc_html_e( 'Separate skills with commas. These appear as tags on the team page.', 'custom-theme' ); ?></p>
				</td>
			</tr>
		</table>
		<p class="description" style="margin-top:1rem;">
			<?php esc_html_e( 'The member\'s bio is written in the Excerpt field above. The profile photo uses the Featured Image.', 'custom-theme' ); ?>
		</p>
		<?php
	}

	/**
	 * Save the metabox values.
	 */
	public static function save_meta( int $post_id ): void {
		if (
			! isset( $_POST['katalyst_member_nonce'] )
			|| ! wp_verify_nonce( sanitize_key( $_POST['katalyst_member_nonce'] ), 'katalyst_member_meta' )
		) {
			return;
		}

		if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
			return;
		}

		if ( ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}

		if ( isset( $_POST['katalyst_member_role'] ) ) {
			update_post_meta(
				$post_id,
				'_katalyst_member_role',
				sanitize_text_field( wp_unslash( $_POST['katalyst_member_role'] ) )
			);
		}

		if ( isset( $_POST['katalyst_member_skills'] ) ) {
			update_post_meta(
				$post_id,
				'_katalyst_member_skills',
				sanitize_text_field( wp_unslash( $_POST['katalyst_member_skills'] ) )
			);
		}
	}

	/**
	 * Return all published team members ordered by menu_order.
	 *
	 * @return WP_Post[]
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
				'update_post_term_cache' => false,
			)
		);

		return $query->posts;
	}
}
