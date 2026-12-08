<?php
/**
 * Private enquiry storage and administration.
 *
 * @package KatalystEnquiries
 */

declare(strict_types=1);

namespace Katalyst\Enquiries;

use WP_Post;

final class Enquiry_Post_Type {
	public const TYPE = 'katalyst_enquiry';

	public const META_NAME       = '_katalyst_enquiry_name';
	public const META_EMAIL      = '_katalyst_enquiry_email';
	public const META_COMPANY    = '_katalyst_enquiry_company';
	public const META_SERVICE    = '_katalyst_enquiry_service';
	public const META_BUDGET     = '_katalyst_enquiry_budget';
	public const META_TIMELINE   = '_katalyst_enquiry_timeline';
	public const META_CONSENT    = '_katalyst_enquiry_consent';
	public const META_SOURCE     = '_katalyst_enquiry_source';
	public const META_REQUEST_ID = '_katalyst_enquiry_request_id';
	public const META_NOTIFICATION_STATUS     = '_katalyst_enquiry_notification_status';
	public const META_NOTIFICATION_ERROR      = '_katalyst_enquiry_notification_error';
	public const META_NOTIFICATION_UPDATED_AT = '_katalyst_enquiry_notification_updated_at';

	private const CAPABILITIES = array(
		'edit_katalyst_enquiry',
		'read_katalyst_enquiry',
		'delete_katalyst_enquiry',
		'edit_katalyst_enquiries',
		'edit_others_katalyst_enquiries',
		'delete_katalyst_enquiries',
		'delete_private_katalyst_enquiries',
		'delete_published_katalyst_enquiries',
		'delete_others_katalyst_enquiries',
		'edit_private_katalyst_enquiries',
		'edit_published_katalyst_enquiries',
		'read_private_katalyst_enquiries',
	);

	/**
	 * Register administration hooks.
	 */
	public function register(): void {
		add_action( 'init', array( self::class, 'register_type' ) );
		add_action( 'add_meta_boxes_' . self::TYPE, array( $this, 'add_details_meta_box' ) );
		add_action( 'admin_notices', array( $this, 'render_email_notice' ) );
		add_filter( 'manage_' . self::TYPE . '_posts_columns', array( $this, 'filter_columns' ) );
		add_action( 'manage_' . self::TYPE . '_posts_custom_column', array( $this, 'render_column' ), 10, 2 );
		add_filter( 'post_row_actions', array( $this, 'filter_row_actions' ), 10, 2 );
	}

	/**
	 * Register the private enquiry post type.
	 */
	public static function register_type(): void {
		register_post_type(
			self::TYPE,
			array(
				'labels'              => array(
					'name'               => __( 'Project enquiries', 'katalyst-enquiries' ),
					'singular_name'      => __( 'Project enquiry', 'katalyst-enquiries' ),
					'menu_name'          => __( 'Enquiries', 'katalyst-enquiries' ),
					'all_items'          => __( 'All enquiries', 'katalyst-enquiries' ),
					'edit_item'          => __( 'View enquiry', 'katalyst-enquiries' ),
					'search_items'        => __( 'Search enquiries', 'katalyst-enquiries' ),
					'not_found'           => __( 'No enquiries found.', 'katalyst-enquiries' ),
					'not_found_in_trash'  => __( 'No enquiries found in Trash.', 'katalyst-enquiries' ),
					'item_published'      => __( 'Enquiry stored.', 'katalyst-enquiries' ),
					'item_updated'        => __( 'Enquiry updated.', 'katalyst-enquiries' ),
				),
				'public'              => false,
				'publicly_queryable'  => false,
				'exclude_from_search' => true,
				'show_ui'             => true,
				'show_in_menu'        => true,
				'show_in_rest'        => false,
				'menu_icon'           => 'dashicons-email-alt',
				'menu_position'       => 25,
				'supports'            => array(),
				'has_archive'         => false,
				'rewrite'             => false,
				'query_var'           => false,
				'can_export'          => true,
				'delete_with_user'    => false,
				'capability_type'     => array( 'katalyst_enquiry', 'katalyst_enquiries' ),
				'map_meta_cap'        => true,
				'capabilities'        => array(
					'create_posts' => 'do_not_allow',
				),
			)
		);
	}

	/**
	 * Grant administrators access to private enquiry records.
	 */
	public static function grant_administrator_capabilities(): void {
		$role = get_role( 'administrator' );

		if ( null === $role ) {
			return;
		}

		foreach ( self::CAPABILITIES as $capability ) {
			$role->add_cap( $capability );
		}
	}

	/**
	 * Add the read-only details panel.
	 */
	public function add_details_meta_box(): void {
		add_meta_box(
			'katalyst-enquiry-details',
			__( 'Enquiry details', 'katalyst-enquiries' ),
			array( $this, 'render_details_meta_box' ),
			self::TYPE,
			'normal',
			'high'
		);
	}

	/**
	 * Render all stored enquiry fields.
	 */
	public function render_details_meta_box( WP_Post $post ): void {
		$fields = array(
			__( 'Name', 'katalyst-enquiries' )       => get_post_meta( $post->ID, self::META_NAME, true ),
			__( 'Email', 'katalyst-enquiries' )      => get_post_meta( $post->ID, self::META_EMAIL, true ),
			__( 'Company', 'katalyst-enquiries' )    => get_post_meta( $post->ID, self::META_COMPANY, true ),
			__( 'Service', 'katalyst-enquiries' )    => get_post_meta( $post->ID, self::META_SERVICE, true ),
			__( 'Budget', 'katalyst-enquiries' )     => get_post_meta( $post->ID, self::META_BUDGET, true ),
			__( 'Timeline', 'katalyst-enquiries' )   => get_post_meta( $post->ID, self::META_TIMELINE, true ),
			__( 'Consent', 'katalyst-enquiries' )    => get_post_meta( $post->ID, self::META_CONSENT, true ),
			__( 'Source page', 'katalyst-enquiries' ) => get_post_meta( $post->ID, self::META_SOURCE, true ),
			__( 'Reference', 'katalyst-enquiries' )  => get_post_meta( $post->ID, self::META_REQUEST_ID, true ),
			__( 'Received', 'katalyst-enquiries' )   => get_post_time( 'Y-m-d H:i:s T', false, $post ),
			__( 'Email notification', 'katalyst-enquiries' ) => $this->notification_summary( $post->ID ),
		);
		?>
		<table class="widefat striped">
			<tbody>
				<?php foreach ( $fields as $label => $value ) : ?>
					<tr>
						<th scope="row" style="width: 11rem;"><?php echo esc_html( $label ); ?></th>
						<td>
							<?php if ( __( 'Email', 'katalyst-enquiries' ) === $label && is_email( $value ) ) : ?>
								<a href="mailto:<?php echo esc_attr( antispambot( (string) $value ) ); ?>">
									<?php echo esc_html( antispambot( (string) $value ) ); ?>
								</a>
							<?php else : ?>
								<?php echo esc_html( '' !== (string) $value ? (string) $value : '—' ); ?>
							<?php endif; ?>
						</td>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>

		<h3><?php esc_html_e( 'Project details', 'katalyst-enquiries' ); ?></h3>
		<div style="max-width: 60rem; white-space: pre-wrap;"><?php echo esc_html( $post->post_content ); ?></div>
		<?php
	}

	/**
	 * Use enquiry-specific columns in the list table.
	 *
	 * @param array<string, string> $columns Existing columns.
	 * @return array<string, string>
	 */
	public function filter_columns( array $columns ): array {
		return array(
			'cb'                       => $columns['cb'] ?? '<input type="checkbox" />',
			'katalyst_enquiry_contact' => __( 'Contact', 'katalyst-enquiries' ),
			'katalyst_enquiry_company' => __( 'Company', 'katalyst-enquiries' ),
			'katalyst_enquiry_service' => __( 'Service', 'katalyst-enquiries' ),
			'katalyst_enquiry_budget'  => __( 'Budget', 'katalyst-enquiries' ),
			'date'                     => __( 'Received', 'katalyst-enquiries' ),
		);
	}

	/**
	 * Render enquiry list-table values.
	 */
	public function render_column( string $column, int $post_id ): void {
		switch ( $column ) {
			case 'katalyst_enquiry_contact':
				$name  = (string) get_post_meta( $post_id, self::META_NAME, true );
				$email = (string) get_post_meta( $post_id, self::META_EMAIL, true );
				printf(
					'<strong><a href="%1$s">%2$s</a></strong><br><a href="mailto:%3$s">%4$s</a>',
					esc_url( get_edit_post_link( $post_id ) ?: '' ),
					esc_html( $name ),
					esc_attr( antispambot( $email ) ),
					esc_html( antispambot( $email ) )
				);
				break;
			case 'katalyst_enquiry_company':
				echo esc_html( (string) get_post_meta( $post_id, self::META_COMPANY, true ) ?: '—' );
				break;
			case 'katalyst_enquiry_service':
				echo esc_html( (string) get_post_meta( $post_id, self::META_SERVICE, true ) );
				break;
			case 'katalyst_enquiry_budget':
				echo esc_html( (string) get_post_meta( $post_id, self::META_BUDGET, true ) );
				break;
		}
	}

	/**
	 * Remove actions that do not apply to immutable submissions.
	 *
	 * @param array<string, string> $actions Existing actions.
	 * @return array<string, string>
	 */
	public function filter_row_actions( array $actions, WP_Post $post ): array {
		if ( self::TYPE !== $post->post_type ) {
			return $actions;
		}

		unset( $actions['inline hide-if-no-js'], $actions['view'] );
		$actions['edit'] = sprintf(
			'<a href="%s">%s</a>',
			esc_url( get_edit_post_link( $post->ID ) ?: '' ),
			esc_html__( 'View', 'katalyst-enquiries' )
		);

		return $actions;
	}

	/**
	 * Explain the current notification and mail-transport state.
	 */
	public function render_email_notice(): void {
		$screen = get_current_screen();

		if ( ! $screen || self::TYPE !== $screen->post_type ) {
			return;
		}

		$recipient        = (string) get_option( Plugin::RECIPIENT_OPTION, '' );
		$enabled          = '1' === (string) get_option( Plugin::EMAIL_OPTION, '0' );
		$post_smtp_active = in_array(
			'post-smtp/postman-smtp.php',
			(array) get_option( 'active_plugins', array() ),
			true
		);
		$settings_url     = admin_url(
			'edit.php?post_type=' . self::TYPE . '&page=katalyst-enquiries-email'
		);
		?>
		<div class="notice <?php echo $enabled && $post_smtp_active ? 'notice-success' : 'notice-info'; ?>">
			<p>
				<?php if ( $enabled && $post_smtp_active ) : ?>
					<?php
					printf(
						/* translators: %s: Notification recipient. */
						esc_html__( 'Email notifications are enabled through Post SMTP and will be sent to %s.', 'katalyst-enquiries' ),
						esc_html( $recipient )
					);
					?>
				<?php elseif ( $post_smtp_active ) : ?>
					<?php esc_html_e( 'Post SMTP is active, but enquiry notifications remain disabled until delivery is configured and tested.', 'katalyst-enquiries' ); ?>
				<?php else : ?>
					<?php esc_html_e( 'Enquiries are stored here only. Install and configure Post SMTP before enabling email notifications.', 'katalyst-enquiries' ); ?>
				<?php endif; ?>
				<a href="<?php echo esc_url( $settings_url ); ?>">
					<?php esc_html_e( 'Email settings', 'katalyst-enquiries' ); ?>
				</a>
			</p>
		</div>
		<?php
	}

	/**
	 * Return a human-readable notification status for one enquiry.
	 */
	private function notification_summary( int $post_id ): string {
		$status = (string) get_post_meta(
			$post_id,
			self::META_NOTIFICATION_STATUS,
			true
		);
		$error  = (string) get_post_meta(
			$post_id,
			self::META_NOTIFICATION_ERROR,
			true
		);

		$labels = array(
			'accepted' => __( 'Accepted by mail transport', 'katalyst-enquiries' ),
			'failed'   => __( 'Failed', 'katalyst-enquiries' ),
			'disabled' => __( 'Not sent — notifications disabled', 'katalyst-enquiries' ),
		);
		$summary = $labels[ $status ] ?? __( 'Not attempted', 'katalyst-enquiries' );

		if ( 'failed' === $status && '' !== $error ) {
			$summary .= ': ' . $error;
		}

		return $summary;
	}
}
