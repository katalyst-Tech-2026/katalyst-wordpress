<?php
/**
 * Private client project records and administration.
 *
 * @package KatalystEnquiries
 */

declare(strict_types=1);

namespace Katalyst\Enquiries;

use WP_Post;

final class Client_Post_Type {
	public const TYPE = 'katalyst_client';

	public const META_CONTACT_NAME = '_katalyst_client_contact_name';
	public const META_EMAIL        = '_katalyst_client_email';
	public const META_COMPANY      = '_katalyst_client_company';
	public const META_CODE_HASH    = '_katalyst_client_code_hash';
	public const META_CODE_SUFFIX  = '_katalyst_client_code_suffix';
	public const META_STATUS       = '_katalyst_client_project_status';
	public const META_TARGET_DATE  = '_katalyst_client_target_date';
	public const META_NEXT_UPDATE  = '_katalyst_client_next_update';
	public const META_MILESTONES   = '_katalyst_client_milestones';

	public const STATUS_PROPOSAL = 'proposal';
	public const STATUS_ACTIVE   = 'active';
	public const STATUS_WAITING  = 'waiting';
	public const STATUS_COMPLETE = 'complete';

	private const SAVE_ACTION         = 'katalyst_save_client_details';
	private const SAVE_NONCE          = 'katalyst_client_details_nonce';
	private const GENERATE_ACTION     = 'katalyst_generate_client_code';
	private const CODE_NOTICE_PREFIX  = 'katalyst_client_code_notice_';
	private const ERROR_NOTICE_PREFIX = 'katalyst_client_error_notice_';

	private const CAPABILITIES = array(
		'edit_katalyst_client',
		'read_katalyst_client',
		'delete_katalyst_client',
		'edit_katalyst_clients',
		'edit_others_katalyst_clients',
		'publish_katalyst_clients',
		'read_private_katalyst_clients',
		'delete_katalyst_clients',
		'delete_private_katalyst_clients',
		'delete_published_katalyst_clients',
		'delete_others_katalyst_clients',
		'edit_private_katalyst_clients',
		'edit_published_katalyst_clients',
		'create_katalyst_clients',
	);

	/**
	 * Register client administration hooks.
	 */
	public function register(): void {
		add_action( 'init', array( self::class, 'register_type' ) );
		add_action( 'add_meta_boxes_' . self::TYPE, array( $this, 'add_meta_boxes' ) );
		add_action( 'post_edit_form_tag', array( $this, 'add_upload_form_enctype' ) );
		add_action( 'save_post_' . self::TYPE, array( $this, 'save_details' ), 10, 2 );
		add_action( 'before_delete_post', array( $this, 'delete_document' ), 10, 2 );
		add_action( 'admin_post_' . self::GENERATE_ACTION, array( $this, 'handle_generate_access_code' ) );
		add_action( 'admin_notices', array( $this, 'render_admin_notices' ) );
		add_filter( 'manage_' . self::TYPE . '_posts_columns', array( $this, 'filter_columns' ) );
		add_action( 'manage_' . self::TYPE . '_posts_custom_column', array( $this, 'render_column' ), 10, 2 );
		add_filter( 'post_row_actions', array( $this, 'filter_row_actions' ), 10, 2 );
		add_filter( 'enter_title_here', array( $this, 'filter_title_placeholder' ), 10, 2 );
	}

	/**
	 * Register private client projects.
	 */
	public static function register_type(): void {
		register_post_type(
			self::TYPE,
			array(
				'labels'              => array(
					'name'                     => __( 'Clients', 'katalyst-enquiries' ),
					'singular_name'            => __( 'Client project', 'katalyst-enquiries' ),
					'menu_name'                => __( 'Clients', 'katalyst-enquiries' ),
					'name_admin_bar'           => __( 'Client project', 'katalyst-enquiries' ),
					'add_new'                  => __( 'Add client', 'katalyst-enquiries' ),
					'add_new_item'             => __( 'Add client project', 'katalyst-enquiries' ),
					'new_item'                 => __( 'New client project', 'katalyst-enquiries' ),
					'edit_item'                => __( 'Edit client project', 'katalyst-enquiries' ),
					'all_items'                => __( 'All clients', 'katalyst-enquiries' ),
					'search_items'             => __( 'Search clients', 'katalyst-enquiries' ),
					'not_found'                => __( 'No clients found.', 'katalyst-enquiries' ),
					'not_found_in_trash'       => __( 'No clients found in Trash.', 'katalyst-enquiries' ),
					'item_published'           => __( 'Client project made available.', 'katalyst-enquiries' ),
					'item_published_privately' => __( 'Client project saved privately.', 'katalyst-enquiries' ),
					'item_reverted_to_draft'   => __( 'Client project returned to draft.', 'katalyst-enquiries' ),
					'item_updated'             => __( 'Client project updated.', 'katalyst-enquiries' ),
				),
				'public'              => false,
				'publicly_queryable'  => false,
				'exclude_from_search' => true,
				'show_ui'             => true,
				'show_in_menu'        => true,
				'show_in_admin_bar'   => true,
				'show_in_rest'        => false,
				'menu_icon'           => 'dashicons-businessperson',
				'menu_position'       => 24,
				'supports'            => array( 'title' ),
				'has_archive'         => false,
				'rewrite'             => false,
				'query_var'           => false,
				'can_export'          => true,
				'delete_with_user'    => false,
				'capability_type'     => array( 'katalyst_client', 'katalyst_clients' ),
				'map_meta_cap'        => true,
				'capabilities'        => array(
					'create_posts' => 'create_katalyst_clients',
				),
			)
		);
	}

	/**
	 * Grant administrators access to client records.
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
	 * Normalize a client-entered access code.
	 */
	public static function normalize_access_code( string $code ): string {
		$normalized = preg_replace( '/[^A-Z0-9]/', '', strtoupper( trim( $code ) ) );

		return is_string( $normalized ) ? $normalized : '';
	}

	/**
	 * Create the stored one-way access-code fingerprint.
	 */
	public static function access_code_hash( string $code ): string {
		$normalized = self::normalize_access_code( $code );

		if ( '' === $normalized ) {
			return '';
		}

		return hash_hmac( 'sha256', $normalized, wp_salt( 'auth' ) );
	}

	/**
	 * Return available client-facing project statuses.
	 *
	 * @return array<string, string>
	 */
	public static function status_options(): array {
		return array(
			self::STATUS_PROPOSAL => __( 'Proposal ready', 'katalyst-enquiries' ),
			self::STATUS_ACTIVE   => __( 'In progress', 'katalyst-enquiries' ),
			self::STATUS_WAITING  => __( 'Waiting on client', 'katalyst-enquiries' ),
			self::STATUS_COMPLETE => __( 'Complete', 'katalyst-enquiries' ),
		);
	}

	/**
	 * Add client, PDF, and project tracking panels.
	 */
	public function add_meta_boxes(): void {
		add_meta_box(
			'katalyst-client-details',
			__( 'Client and access details', 'katalyst-enquiries' ),
			array( $this, 'render_details_meta_box' ),
			self::TYPE,
			'side',
			'high'
		);

		add_meta_box(
			'katalyst-client-document',
			__( 'Client PDF', 'katalyst-enquiries' ),
			array( $this, 'render_document_meta_box' ),
			self::TYPE,
			'side',
			'default'
		);

		add_meta_box(
			'katalyst-client-project',
			__( 'Project tracking', 'katalyst-enquiries' ),
			array( $this, 'render_project_meta_box' ),
			self::TYPE,
			'normal',
			'high'
		);
	}

	/**
	 * Render editable client details and code controls.
	 */
	public function render_details_meta_box( WP_Post $post ): void {
		$contact_name = (string) get_post_meta( $post->ID, self::META_CONTACT_NAME, true );
		$email        = (string) get_post_meta( $post->ID, self::META_EMAIL, true );
		$company      = (string) get_post_meta( $post->ID, self::META_COMPANY, true );
		$code_hash    = (string) get_post_meta( $post->ID, self::META_CODE_HASH, true );
		$code_suffix  = (string) get_post_meta( $post->ID, self::META_CODE_SUFFIX, true );

		wp_nonce_field( self::SAVE_ACTION, self::SAVE_NONCE );
		?>
		<p>
			<label for="katalyst-client-contact-name">
				<strong><?php esc_html_e( 'Contact name', 'katalyst-enquiries' ); ?></strong>
			</label>
		</p>
		<p>
			<input
				id="katalyst-client-contact-name"
				name="katalyst_client_contact_name"
				type="text"
				value="<?php echo esc_attr( $contact_name ); ?>"
				maxlength="100"
				class="widefat"
				autocomplete="name"
			>
		</p>
		<p>
			<label for="katalyst-client-company">
				<strong><?php esc_html_e( 'Business or organisation', 'katalyst-enquiries' ); ?></strong>
			</label>
		</p>
		<p>
			<input
				id="katalyst-client-company"
				name="katalyst_client_company"
				type="text"
				value="<?php echo esc_attr( $company ); ?>"
				maxlength="160"
				class="widefat"
				autocomplete="organization"
			>
		</p>
		<p>
			<label for="katalyst-client-email">
				<strong><?php esc_html_e( 'Email address', 'katalyst-enquiries' ); ?></strong>
			</label>
		</p>
		<p>
			<input
				id="katalyst-client-email"
				name="katalyst_client_email"
				type="email"
				value="<?php echo esc_attr( $email ); ?>"
				maxlength="254"
				class="widefat"
				autocomplete="email"
			>
		</p>
		<hr>
		<p>
			<strong><?php esc_html_e( 'Access code', 'katalyst-enquiries' ); ?></strong><br>
			<?php if ( '' !== $code_hash ) : ?>
				<?php
				printf(
					/* translators: %s: Last four characters of the active access code. */
					esc_html__( 'Active, ending in %s', 'katalyst-enquiries' ),
					esc_html( $code_suffix )
				);
				?>
			<?php else : ?>
				<?php esc_html_e( 'Not generated yet', 'katalyst-enquiries' ); ?>
			<?php endif; ?>
		</p>
		<?php if ( 'auto-draft' === $post->post_status ) : ?>
			<p class="description">
				<?php esc_html_e( 'Save the client first, then generate an access code.', 'katalyst-enquiries' ); ?>
			</p>
		<?php else : ?>
			<p>
				<a class="button" href="<?php echo esc_url( $this->generate_code_url( $post->ID ) ); ?>">
					<?php echo esc_html( '' !== $code_hash ? __( 'Reset access code', 'katalyst-enquiries' ) : __( 'Generate access code', 'katalyst-enquiries' ) ); ?>
				</a>
			</p>
			<p class="description">
				<?php esc_html_e( 'Save project changes first. A new code is shown once and replaces any previous code.', 'katalyst-enquiries' ); ?>
			</p>
		<?php endif; ?>
		<p>
			<a href="<?php echo esc_url( Client_Portal::url() ); ?>" target="_blank" rel="noopener noreferrer">
				<?php esc_html_e( 'Open client access page', 'katalyst-enquiries' ); ?>
			</a>
		</p>
		<?php if ( 'publish' !== $post->post_status ) : ?>
			<p class="description">
				<?php esc_html_e( 'The client project becomes accessible only after it is published.', 'katalyst-enquiries' ); ?>
			</p>
		<?php endif; ?>
		<?php
	}

	/**
	 * Allow PDF uploads from the classic client edit form.
	 */
	public function add_upload_form_enctype( WP_Post $post ): void {
		if ( self::TYPE === $post->post_type ) {
			echo ' enctype="multipart/form-data"';
		}
	}

	/**
	 * Render the private PDF upload and replacement controls.
	 */
	public function render_document_meta_box( WP_Post $post ): void {
		$document = Client_Document_Store::metadata( $post->ID );
		?>
		<?php if ( null !== $document ) : ?>
			<p>
				<strong><?php echo esc_html( $document['filename'] ); ?></strong><br>
				<span class="description"><?php echo esc_html( size_format( $document['file_size'] ) ); ?></span>
			</p>
			<p>
				<a
					href="<?php echo esc_url( Client_Portal::admin_document_url( $post->ID, 'inline' ) ); ?>"
					target="_blank"
					rel="noopener noreferrer"
				>
					<?php esc_html_e( 'Preview PDF', 'katalyst-enquiries' ); ?>
				</a>
				&nbsp;·&nbsp;
				<a href="<?php echo esc_url( Client_Portal::admin_document_url( $post->ID, 'download' ) ); ?>">
					<?php esc_html_e( 'Download', 'katalyst-enquiries' ); ?>
				</a>
			</p>
			<p>
				<label>
					<input type="checkbox" name="katalyst_client_remove_pdf" value="1">
					<?php esc_html_e( 'Remove this PDF when the client is saved', 'katalyst-enquiries' ); ?>
				</label>
			</p>
			<hr>
		<?php endif; ?>

		<p>
			<label for="katalyst-client-pdf">
				<strong>
					<?php echo esc_html( null !== $document ? __( 'Replace PDF', 'katalyst-enquiries' ) : __( 'Upload PDF', 'katalyst-enquiries' ) ); ?>
				</strong>
			</label>
		</p>
		<p>
			<input
				id="katalyst-client-pdf"
				name="katalyst_client_pdf"
				type="file"
				accept=".pdf,application/pdf"
			>
			<input type="hidden" name="MAX_FILE_SIZE" value="<?php echo esc_attr( (string) Client_Document_Store::max_file_size() ); ?>">
		</p>
		<p class="description">
			<?php
			printf(
				/* translators: %s: Maximum PDF size. */
				esc_html__( 'PDF only, up to %s. The file is stored privately and served only through protected links.', 'katalyst-enquiries' ),
				esc_html( size_format( Client_Document_Store::max_file_size() ) )
			);
			?>
		</p>
		<?php
	}

	/**
	 * Render simple project status and milestone fields.
	 */
	public function render_project_meta_box( WP_Post $post ): void {
		$status      = (string) get_post_meta( $post->ID, self::META_STATUS, true );
		$target_date = (string) get_post_meta( $post->ID, self::META_TARGET_DATE, true );
		$next_update = (string) get_post_meta( $post->ID, self::META_NEXT_UPDATE, true );
		$milestones  = (string) get_post_meta( $post->ID, self::META_MILESTONES, true );

		if ( ! array_key_exists( $status, self::status_options() ) ) {
			$status = self::STATUS_PROPOSAL;
		}
		?>
		<table class="form-table" role="presentation">
			<tbody>
				<tr>
					<th scope="row">
						<label for="katalyst-client-status"><?php esc_html_e( 'Status', 'katalyst-enquiries' ); ?></label>
					</th>
					<td>
						<select id="katalyst-client-status" name="katalyst_client_status">
							<?php foreach ( self::status_options() as $value => $label ) : ?>
								<option value="<?php echo esc_attr( $value ); ?>" <?php selected( $status, $value ); ?>>
									<?php echo esc_html( $label ); ?>
								</option>
							<?php endforeach; ?>
						</select>
					</td>
				</tr>
				<tr>
					<th scope="row">
						<label for="katalyst-client-target-date"><?php esc_html_e( 'Target date', 'katalyst-enquiries' ); ?></label>
					</th>
					<td>
						<input
							id="katalyst-client-target-date"
							name="katalyst_client_target_date"
							type="date"
							value="<?php echo esc_attr( $target_date ); ?>"
						>
						<p class="description"><?php esc_html_e( 'Optional. Leave blank when timing is still being agreed.', 'katalyst-enquiries' ); ?></p>
					</td>
				</tr>
				<tr>
					<th scope="row">
						<label for="katalyst-client-next-update"><?php esc_html_e( 'Next update', 'katalyst-enquiries' ); ?></label>
					</th>
					<td>
						<textarea
							id="katalyst-client-next-update"
							name="katalyst_client_next_update"
							rows="3"
							class="large-text"
							maxlength="1000"
							placeholder="<?php esc_attr_e( 'For example: Waiting for approval of the proposal PDF.', 'katalyst-enquiries' ); ?>"
						><?php echo esc_textarea( $next_update ); ?></textarea>
					</td>
				</tr>
				<tr>
					<th scope="row">
						<label for="katalyst-client-milestones"><?php esc_html_e( 'Milestones', 'katalyst-enquiries' ); ?></label>
					</th>
					<td>
						<textarea
							id="katalyst-client-milestones"
							name="katalyst_client_milestones"
							rows="8"
							class="large-text code"
							maxlength="5000"
							placeholder="[x] Discovery complete&#10;[ ] Proposal approved&#10;[ ] Build and review&#10;[ ] Launch"
						><?php echo esc_textarea( $milestones ); ?></textarea>
						<p class="description">
							<?php esc_html_e( 'Enter one milestone per line. Start completed milestones with [x] and incomplete milestones with [ ].', 'katalyst-enquiries' ); ?>
						</p>
					</td>
				</tr>
			</tbody>
		</table>
		<?php
	}

	/**
	 * Save editable client details.
	 */
	public function save_details( int $post_id, WP_Post $post ): void {
		if (
			self::TYPE !== $post->post_type
			|| wp_is_post_revision( $post_id )
			|| ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE )
		) {
			return;
		}

		$nonce = $this->post_string( self::SAVE_NONCE );

		if (
			'' === $nonce
			|| ! wp_verify_nonce( $nonce, self::SAVE_ACTION )
			|| ! current_user_can( 'edit_post', $post_id )
		) {
			return;
		}

		$this->save_text_meta( $post_id, self::META_CONTACT_NAME, 'katalyst_client_contact_name' );
		$this->save_text_meta( $post_id, self::META_COMPANY, 'katalyst_client_company' );

		$email = trim( $this->post_string( 'katalyst_client_email' ) );

		if ( '' === $email ) {
			delete_post_meta( $post_id, self::META_EMAIL );
		} elseif ( is_email( $email ) ) {
			update_post_meta( $post_id, self::META_EMAIL, sanitize_email( $email ) );
		} else {
			$this->add_error_notice(
				$post_id,
				__( 'The client email address was not saved because it is invalid.', 'katalyst-enquiries' )
			);
		}

		$status = sanitize_key( $this->post_string( 'katalyst_client_status' ) );

		if ( array_key_exists( $status, self::status_options() ) ) {
			update_post_meta( $post_id, self::META_STATUS, $status );
		} else {
			$this->add_error_notice(
				$post_id,
				__( 'The project status was not saved because it is invalid.', 'katalyst-enquiries' )
			);
		}

		$target_date = trim( $this->post_string( 'katalyst_client_target_date' ) );

		if ( '' === $target_date ) {
			delete_post_meta( $post_id, self::META_TARGET_DATE );
		} elseif ( $this->is_valid_date( $target_date ) ) {
			update_post_meta( $post_id, self::META_TARGET_DATE, $target_date );
		} else {
			$this->add_error_notice(
				$post_id,
				__( 'The target date was not saved because it is invalid.', 'katalyst-enquiries' )
			);
		}

		$this->save_textarea_meta( $post_id, self::META_NEXT_UPDATE, 'katalyst_client_next_update' );
		$this->save_textarea_meta( $post_id, self::META_MILESTONES, 'katalyst_client_milestones' );

		$file       = $_FILES['katalyst_client_pdf'] ?? null;
		$file_error = is_array( $file ) && isset( $file['error'] ) && is_numeric( $file['error'] )
			? (int) $file['error']
			: UPLOAD_ERR_NO_FILE;
		$remove_pdf = '1' === $this->post_string( 'katalyst_client_remove_pdf' );

		if ( is_array( $file ) && UPLOAD_ERR_NO_FILE !== $file_error ) {
			$result = Client_Document_Store::store_uploaded_pdf( $post_id, $file );

			if ( is_wp_error( $result ) ) {
				$this->add_error_notice( $post_id, $result->get_error_message() );
			}
		} elseif ( $remove_pdf && ! Client_Document_Store::delete( $post_id ) ) {
			$this->add_error_notice(
				$post_id,
				__( 'The PDF could not be removed. Please try again.', 'katalyst-enquiries' )
			);
		}
	}

	/**
	 * Remove a private PDF when its client record is permanently deleted.
	 */
	public function delete_document( int $post_id, WP_Post $post ): void {
		if ( self::TYPE === $post->post_type ) {
			Client_Document_Store::delete( $post_id );
		}
	}

	/**
	 * Generate and store a replacement access-code fingerprint.
	 */
	public function handle_generate_access_code(): never {
		$post_id = $this->query_int( 'client_id' );

		if ( $post_id <= 0 || self::TYPE !== get_post_type( $post_id ) ) {
			wp_die(
				esc_html__( 'The requested client could not be found.', 'katalyst-enquiries' ),
				esc_html__( 'Client not found', 'katalyst-enquiries' ),
				array( 'response' => 404 )
			);
		}

		check_admin_referer( self::GENERATE_ACTION . '_' . $post_id );

		if ( ! current_user_can( 'edit_post', $post_id ) ) {
			wp_die(
				esc_html__( 'You are not allowed to change this client access code.', 'katalyst-enquiries' ),
				esc_html__( 'Access denied', 'katalyst-enquiries' ),
				array( 'response' => 403 )
			);
		}

		$code       = $this->generate_readable_code();
		$normalized = self::normalize_access_code( $code );
		$stored     = update_post_meta( $post_id, self::META_CODE_HASH, self::access_code_hash( $code ) );

		if ( false === $stored ) {
			wp_die(
				esc_html__( 'The new client access code could not be stored.', 'katalyst-enquiries' ),
				esc_html__( 'Access code error', 'katalyst-enquiries' ),
				array( 'response' => 500 )
			);
		}

		update_post_meta( $post_id, self::META_CODE_SUFFIX, substr( $normalized, -4 ) );
		set_transient(
			$this->code_notice_key( get_current_user_id(), $post_id ),
			$code,
			5 * MINUTE_IN_SECONDS
		);

		$redirect = get_edit_post_link( $post_id, 'url' );

		if ( ! is_string( $redirect ) || '' === $redirect ) {
			$redirect = admin_url( 'edit.php?post_type=' . self::TYPE );
		}

		wp_safe_redirect( $redirect, 303 );
		exit;
	}

	/**
	 * Show one-time access codes and client-field errors.
	 */
	public function render_admin_notices(): void {
		$screen = get_current_screen();

		if ( ! $screen || self::TYPE !== $screen->post_type ) {
			return;
		}

		$post_id = $this->current_post_id();

		if ( $post_id <= 0 ) {
			return;
		}

		$user_id = get_current_user_id();
		$code    = get_transient( $this->code_notice_key( $user_id, $post_id ) );

		if ( is_string( $code ) && '' !== $code ) {
			delete_transient( $this->code_notice_key( $user_id, $post_id ) );
			?>
			<div class="notice notice-success">
				<p>
					<strong><?php esc_html_e( 'New client access code:', 'katalyst-enquiries' ); ?></strong>
					<code><?php echo esc_html( $code ); ?></code>
				</p>
				<p>
					<?php esc_html_e( 'Copy this code now. For security, WordPress stores only a fingerprint and cannot show the code again.', 'katalyst-enquiries' ); ?>
				</p>
			</div>
			<?php
		}

		$error = get_transient( $this->error_notice_key( $user_id, $post_id ) );

		if ( is_string( $error ) && '' !== $error ) {
			delete_transient( $this->error_notice_key( $user_id, $post_id ) );
			?>
			<div class="notice notice-error">
				<p><?php echo esc_html( $error ); ?></p>
			</div>
			<?php
		}
	}

	/**
	 * Use project-specific columns in the client list.
	 *
	 * @param array<string, string> $columns Existing columns.
	 * @return array<string, string>
	 */
	public function filter_columns( array $columns ): array {
		return array(
			'cb'                       => $columns['cb'] ?? '<input type="checkbox" />',
			'title'                    => __( 'Project', 'katalyst-enquiries' ),
			'katalyst_client_details'  => __( 'Client', 'katalyst-enquiries' ),
			'katalyst_client_status'   => __( 'Status', 'katalyst-enquiries' ),
			'katalyst_client_document' => __( 'PDF', 'katalyst-enquiries' ),
			'katalyst_client_access'   => __( 'Access', 'katalyst-enquiries' ),
			'katalyst_client_updated'  => __( 'Updated', 'katalyst-enquiries' ),
		);
	}

	/**
	 * Render client list-table values.
	 */
	public function render_column( string $column, int $post_id ): void {
		if ( 'katalyst_client_details' === $column ) {
			$contact_name = (string) get_post_meta( $post_id, self::META_CONTACT_NAME, true );
			$company      = (string) get_post_meta( $post_id, self::META_COMPANY, true );
			$email        = (string) get_post_meta( $post_id, self::META_EMAIL, true );
			$primary      = '' !== $contact_name ? $contact_name : $company;

			echo esc_html( '' !== $primary ? $primary : '—' );

			if ( '' !== $contact_name && '' !== $company ) {
				echo '<br><span>' . esc_html( $company ) . '</span>';
			}

			if ( '' !== $email ) {
				printf(
					'<br><a href="mailto:%1$s">%2$s</a>',
					esc_attr( antispambot( $email ) ),
					esc_html( antispambot( $email ) )
				);
			}
		}

		if ( 'katalyst_client_access' === $column ) {
			$code_hash   = (string) get_post_meta( $post_id, self::META_CODE_HASH, true );
			$code_suffix = (string) get_post_meta( $post_id, self::META_CODE_SUFFIX, true );

			if ( '' === $code_hash ) {
				esc_html_e( 'No code', 'katalyst-enquiries' );
				return;
			}

			printf(
				/* translators: %s: Last four characters of the active access code. */
				esc_html__( 'Active ····%s', 'katalyst-enquiries' ),
				esc_html( $code_suffix )
			);
		}

		if ( 'katalyst_client_status' === $column ) {
			$status  = (string) get_post_meta( $post_id, self::META_STATUS, true );
			$options = self::status_options();

			echo esc_html( $options[ $status ] ?? $options[ self::STATUS_PROPOSAL ] );
		}

		if ( 'katalyst_client_document' === $column ) {
			$document = Client_Document_Store::metadata( $post_id );

			if ( null === $document ) {
				esc_html_e( 'No PDF', 'katalyst-enquiries' );
				return;
			}

			echo esc_html( $document['filename'] );
			echo '<br><span>' . esc_html( size_format( $document['file_size'] ) ) . '</span>';
		}

		if ( 'katalyst_client_updated' === $column ) {
			echo esc_html( get_post_modified_time( 'j M Y', false, $post_id, true ) );
		}
	}

	/**
	 * Remove the unusable public view action.
	 *
	 * @param array<string, string> $actions Existing actions.
	 * @return array<string, string>
	 */
	public function filter_row_actions( array $actions, WP_Post $post ): array {
		if ( self::TYPE === $post->post_type ) {
			unset( $actions['view'] );
		}

		return $actions;
	}

	/**
	 * Clarify what the client record title represents.
	 */
	public function filter_title_placeholder( string $title, WP_Post $post ): string {
		return self::TYPE === $post->post_type
			? __( 'Client project name', 'katalyst-enquiries' )
			: $title;
	}

	/**
	 * Store or remove a sanitized text field.
	 */
	private function save_text_meta( int $post_id, string $meta_key, string $request_key ): void {
		$value = sanitize_text_field( $this->post_string( $request_key ) );

		if ( '' === $value ) {
			delete_post_meta( $post_id, $meta_key );
			return;
		}

		update_post_meta( $post_id, $meta_key, $value );
	}

	/**
	 * Store or remove a sanitized multiline field.
	 */
	private function save_textarea_meta( int $post_id, string $meta_key, string $request_key ): void {
		$value = sanitize_textarea_field( $this->post_string( $request_key ) );

		if ( '' === $value ) {
			delete_post_meta( $post_id, $meta_key );
			return;
		}

		update_post_meta( $post_id, $meta_key, $value );
	}

	/**
	 * Add a persistent edit-screen error without discarding earlier errors.
	 */
	private function add_error_notice( int $post_id, string $message ): void {
		$key      = $this->error_notice_key( get_current_user_id(), $post_id );
		$existing = get_transient( $key );
		$notice   = is_string( $existing ) && '' !== $existing
			? $existing . ' ' . $message
			: $message;

		set_transient( $key, $notice, 5 * MINUTE_IN_SECONDS );
	}

	/**
	 * Validate a strict YYYY-MM-DD project date.
	 */
	private function is_valid_date( string $value ): bool {
		$date   = \DateTimeImmutable::createFromFormat( '!Y-m-d', $value );
		$errors = \DateTimeImmutable::getLastErrors();

		return false !== $date
			&& $date->format( 'Y-m-d' ) === $value
			&& (
				false === $errors
				|| ( 0 === $errors['warning_count'] && 0 === $errors['error_count'] )
			);
	}

	/**
	 * Create a readable random code without ambiguous characters.
	 */
	private function generate_readable_code(): string {
		$alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
		$body     = '';
		$maximum  = strlen( $alphabet ) - 1;

		for ( $index = 0; $index < 12; $index++ ) {
			$body .= $alphabet[ random_int( 0, $maximum ) ];
		}

		return 'KAT-' . substr( $body, 0, 4 ) . '-' . substr( $body, 4, 4 ) . '-' . substr( $body, 8, 4 );
	}

	/**
	 * Build the protected code-generation URL.
	 */
	private function generate_code_url( int $post_id ): string {
		$url = add_query_arg(
			array(
				'action'    => self::GENERATE_ACTION,
				'client_id' => $post_id,
			),
			admin_url( 'admin-post.php' )
		);

		return wp_nonce_url( $url, self::GENERATE_ACTION . '_' . $post_id );
	}

	/**
	 * Return the current edit-screen post ID.
	 */
	private function current_post_id(): int {
		$post_id = $this->query_int( 'post' );

		if ( $post_id > 0 ) {
			return $post_id;
		}

		global $post;

		return $post instanceof WP_Post ? $post->ID : 0;
	}

	/**
	 * Build a user-specific one-time code notice key.
	 */
	private function code_notice_key( int $user_id, int $post_id ): string {
		return self::CODE_NOTICE_PREFIX . $user_id . '_' . $post_id;
	}

	/**
	 * Build a user-specific validation notice key.
	 */
	private function error_notice_key( int $user_id, int $post_id ): string {
		return self::ERROR_NOTICE_PREFIX . $user_id . '_' . $post_id;
	}

	/**
	 * Read a posted scalar string.
	 */
	private function post_string( string $key ): string {
		$value = $_POST[ $key ] ?? '';

		return is_string( $value ) ? wp_unslash( $value ) : '';
	}

	/**
	 * Read a query-string integer.
	 */
	private function query_int( string $key ): int {
		$value = $_GET[ $key ] ?? 0;

		if ( is_array( $value ) || is_object( $value ) ) {
			return 0;
		}

		return absint( wp_unslash( (string) $value ) );
	}
}
