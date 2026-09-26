<?php
/**
 * Enquiry email notifications and administrator settings.
 *
 * @package KatalystEnquiries
 */

declare(strict_types=1);

namespace Katalyst\Enquiries;

use WP_Error;

final class Enquiry_Notification {
	private const SETTINGS_GROUP = 'katalyst_enquiries_email';
	private const SETTINGS_PAGE  = 'katalyst-enquiries-email';
	private const POST_SMTP_FILE = 'post-smtp/postman-smtp.php';

	private ?int $sending_post_id = null;

	/**
	 * Register notification and settings hooks.
	 */
	public function register(): void {
		add_action( 'katalyst_enquiry_created', array( $this, 'send' ), 10, 2 );
		add_action( 'wp_mail_failed', array( $this, 'record_mail_failure' ) );
		add_action( 'admin_menu', array( $this, 'add_settings_page' ) );
		add_action( 'admin_init', array( $this, 'register_settings' ) );
	}

	/**
	 * Send one stored enquiry notification through WordPress wp_mail().
	 *
	 * Post SMTP, when configured, transports the message and provides delivery
	 * logging. Storage remains the source of truth even when email fails.
	 *
	 * @param array<string, string> $values Validated enquiry values.
	 */
	public function send( int $post_id, array $values ): void {
		if ( '1' !== (string) get_option( Plugin::EMAIL_OPTION, '0' ) ) {
			update_post_meta( $post_id, Enquiry_Post_Type::META_NOTIFICATION_STATUS, 'disabled' );
			return;
		}

		if ( ! $this->is_post_smtp_active() ) {
			$this->record_status(
				$post_id,
				'failed',
				__( 'Post SMTP is not active, so WordPress did not attempt delivery.', 'katalyst-enquiries' )
			);
			return;
		}

		$recipient = sanitize_email( (string) get_option( Plugin::RECIPIENT_OPTION, '' ) );

		if ( ! is_email( $recipient ) ) {
			$this->record_status(
				$post_id,
				'failed',
				__( 'The notification recipient is missing or invalid.', 'katalyst-enquiries' )
			);
			return;
		}

		$name  = sanitize_text_field( $values['name'] ?? '' );
		$email = sanitize_email( $values['email'] ?? '' );
		$post  = get_post( $post_id );

		if ( ! $post instanceof \WP_Post || Enquiry_Post_Type::TYPE !== $post->post_type ) {
			$this->record_status(
				$post_id,
				'failed',
				__( 'The stored enquiry could not be loaded for notification.', 'katalyst-enquiries' )
			);
			return;
		}

		$subject = sprintf(
			/* translators: %s: Enquirer name. */
			__( '[Katalyst] New project enquiry from %s', 'katalyst-enquiries' ),
			'' !== $name ? $name : __( 'website visitor', 'katalyst-enquiries' )
		);
		$body    = $this->message_body( $post_id, $post );
		$headers = array( 'Content-Type: text/plain; charset=UTF-8' );

		if ( is_email( $email ) ) {
			$headers[] = 'Reply-To: ' . $email;
		}

		$this->sending_post_id = $post_id;
		$sent                  = wp_mail( $recipient, $subject, $body, $headers );
		$this->sending_post_id = null;

		if ( $sent ) {
			$this->record_status( $post_id, 'accepted', '' );
			return;
		}

		$recorded_error = (string) get_post_meta(
			$post_id,
			Enquiry_Post_Type::META_NOTIFICATION_ERROR,
			true
		);

		if ( '' === $recorded_error ) {
			$this->record_status(
				$post_id,
				'failed',
				__( 'WordPress could not hand the notification to the configured mail transport.', 'katalyst-enquiries' )
			);
		}
	}

	/**
	 * Record the detailed PHPMailer failure associated with the active enquiry.
	 */
	public function record_mail_failure( WP_Error $error ): void {
		if ( null === $this->sending_post_id ) {
			return;
		}

		$this->record_status(
			$this->sending_post_id,
			'failed',
			sanitize_text_field( $error->get_error_message() )
		);
	}

	/**
	 * Register the Email settings submenu.
	 */
	public function add_settings_page(): void {
		add_submenu_page(
			'edit.php?post_type=' . Enquiry_Post_Type::TYPE,
			__( 'Enquiry email settings', 'katalyst-enquiries' ),
			__( 'Email settings', 'katalyst-enquiries' ),
			'manage_options',
			self::SETTINGS_PAGE,
			array( $this, 'render_settings_page' )
		);
	}

	/**
	 * Register notification options with strict sanitization.
	 */
	public function register_settings(): void {
		register_setting(
			self::SETTINGS_GROUP,
			Plugin::EMAIL_OPTION,
			array(
				'type'              => 'string',
				'sanitize_callback' => static fn ( mixed $value ): string => '1' === (string) $value ? '1' : '0',
				'default'           => '0',
			)
		);

		register_setting(
			self::SETTINGS_GROUP,
			Plugin::RECIPIENT_OPTION,
			array(
				'type'              => 'string',
				'sanitize_callback' => array( $this, 'sanitize_recipient' ),
				'default'           => '',
			)
		);
	}

	/**
	 * Render email notification controls and transport status.
	 */
	public function render_settings_page(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$enabled          = '1' === (string) get_option( Plugin::EMAIL_OPTION, '0' );
		$recipient        = (string) get_option( Plugin::RECIPIENT_OPTION, '' );
		$post_smtp_active = $this->is_post_smtp_active();
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'Enquiry email settings', 'katalyst-enquiries' ); ?></h1>
			<?php settings_errors(); ?>
			<p>
				<?php esc_html_e( 'Enquiries are always stored in WordPress. Email is an additional notification delivered through Post SMTP.', 'katalyst-enquiries' ); ?>
			</p>

			<div class="notice <?php echo $post_smtp_active ? 'notice-success' : 'notice-warning'; ?> inline">
				<p>
					<strong><?php esc_html_e( 'Mail transport:', 'katalyst-enquiries' ); ?></strong>
					<?php if ( $post_smtp_active ) : ?>
						<?php esc_html_e( 'Post SMTP is active.', 'katalyst-enquiries' ); ?>
						<a href="<?php echo esc_url( admin_url( 'admin.php?page=postman/configuration_wizard' ) ); ?>">
							<?php esc_html_e( 'Configure or test delivery', 'katalyst-enquiries' ); ?>
						</a>
					<?php else : ?>
						<?php esc_html_e( 'Post SMTP is not active. Leave notifications disabled until a mail transport is configured.', 'katalyst-enquiries' ); ?>
					<?php endif; ?>
				</p>
			</div>

			<form method="post" action="options.php">
				<?php settings_fields( self::SETTINGS_GROUP ); ?>
				<table class="form-table" role="presentation">
					<tr>
						<th scope="row"><?php esc_html_e( 'Notification recipient', 'katalyst-enquiries' ); ?></th>
						<td>
							<input
								name="<?php echo esc_attr( Plugin::RECIPIENT_OPTION ); ?>"
								type="email"
								value="<?php echo esc_attr( $recipient ); ?>"
								class="regular-text"
								autocomplete="email"
								required
							>
							<p class="description">
								<?php esc_html_e( 'New project enquiries will be sent to this address.', 'katalyst-enquiries' ); ?>
							</p>
						</td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'Email notifications', 'katalyst-enquiries' ); ?></th>
						<td>
							<label>
								<input name="<?php echo esc_attr( Plugin::EMAIL_OPTION ); ?>" type="hidden" value="0">
								<input
									name="<?php echo esc_attr( Plugin::EMAIL_OPTION ); ?>"
									type="checkbox"
									value="1"
									<?php checked( $enabled ); ?>
									<?php disabled( ! $post_smtp_active ); ?>
								>
								<?php esc_html_e( 'Send a notification after an enquiry is stored', 'katalyst-enquiries' ); ?>
							</label>
						</td>
					</tr>
				</table>
				<?php submit_button(); ?>
			</form>
		</div>
		<?php
	}

	/**
	 * Reject invalid recipient addresses without replacing a valid saved value.
	 */
	public function sanitize_recipient( mixed $value ): string {
		$email = sanitize_email( is_string( $value ) ? $value : '' );

		if ( is_email( $email ) ) {
			return $email;
		}

		add_settings_error(
			Plugin::RECIPIENT_OPTION,
			'katalyst_enquiries_invalid_recipient',
			__( 'Enter a valid notification recipient email address.', 'katalyst-enquiries' )
		);

		return (string) get_option( Plugin::RECIPIENT_OPTION, '' );
	}

	/**
	 * Build a plain-text message from the immutable enquiry record.
	 */
	private function message_body( int $post_id, \WP_Post $post ): string {
		$fields = array(
			__( 'Name', 'katalyst-enquiries' )        => get_post_meta( $post_id, Enquiry_Post_Type::META_NAME, true ),
			__( 'Email', 'katalyst-enquiries' )       => get_post_meta( $post_id, Enquiry_Post_Type::META_EMAIL, true ),
			__( 'Company', 'katalyst-enquiries' )     => get_post_meta( $post_id, Enquiry_Post_Type::META_COMPANY, true ),
			__( 'Requested outcome', 'katalyst-enquiries' ) => get_post_meta( $post_id, Enquiry_Post_Type::META_SERVICE, true ),
			__( 'Budget', 'katalyst-enquiries' )      => get_post_meta( $post_id, Enquiry_Post_Type::META_BUDGET, true ),
			__( 'Timeline', 'katalyst-enquiries' )    => get_post_meta( $post_id, Enquiry_Post_Type::META_TIMELINE, true ),
			__( 'Source page', 'katalyst-enquiries' ) => get_post_meta( $post_id, Enquiry_Post_Type::META_SOURCE, true ),
			__( 'Reference', 'katalyst-enquiries' )   => get_post_meta( $post_id, Enquiry_Post_Type::META_REQUEST_ID, true ),
		);
		$lines  = array( __( 'A new project enquiry was stored on the Katalyst website.', 'katalyst-enquiries' ), '' );

		foreach ( $fields as $label => $value ) {
			$lines[] = sprintf(
				'%1$s: %2$s',
				$label,
				'' !== trim( (string) $value ) ? (string) $value : '—'
			);
		}

		$lines[] = '';
		$lines[] = __( 'Project details:', 'katalyst-enquiries' );
		$lines[] = $post->post_content;
		$lines[] = '';
		$lines[] = sprintf(
			/* translators: %s: WordPress enquiry administration URL. */
			__( 'View in WordPress: %s', 'katalyst-enquiries' ),
			get_edit_post_link( $post_id, 'url' ) ?: admin_url( 'edit.php?post_type=' . Enquiry_Post_Type::TYPE )
		);

		return implode( PHP_EOL, $lines );
	}

	/**
	 * Persist the handoff status shown alongside the enquiry.
	 */
	private function record_status( int $post_id, string $status, string $error ): void {
		update_post_meta( $post_id, Enquiry_Post_Type::META_NOTIFICATION_STATUS, $status );
		update_post_meta( $post_id, Enquiry_Post_Type::META_NOTIFICATION_UPDATED_AT, gmdate( DATE_ATOM ) );

		if ( '' === $error ) {
			delete_post_meta( $post_id, Enquiry_Post_Type::META_NOTIFICATION_ERROR );
			return;
		}

		update_post_meta( $post_id, Enquiry_Post_Type::META_NOTIFICATION_ERROR, $error );
	}

	/**
	 * Check the transport without loading administrator-only plugin helpers.
	 */
	private function is_post_smtp_active(): bool {
		return in_array(
			self::POST_SMTP_FILE,
			(array) get_option( 'active_plugins', array() ),
			true
		);
	}
}
