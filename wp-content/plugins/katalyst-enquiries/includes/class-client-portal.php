<?php
/**
 * Code-protected public client project view.
 *
 * @package KatalystEnquiries
 */

declare(strict_types=1);

namespace Katalyst\Enquiries;

use WP_Error;
use WP_Post;

final class Client_Portal {
	private const SHORTCODE       = 'katalyst_client_portal';
	private const ACTION          = 'katalyst_open_client_proposal';
	private const DOCUMENT_ACTION = 'katalyst_client_document';
	private const PAGE_OPTION     = 'katalyst_client_portal_page_id';
	private const PAGE_SLUG       = 'client';
	private const MAX_ATTEMPTS    = 8;
	private const RATE_WINDOW     = 15 * MINUTE_IN_SECONDS;
	private const DOCUMENT_TTL    = HOUR_IN_SECONDS;
	private const MIN_CODE_LENGTH = 12;
	private const MAX_CODE_LENGTH = 64;

	private ?WP_Post $client = null;
	private string $error    = '';

	/**
	 * Register the public portal hooks.
	 */
	public function register(): void {
		add_shortcode( self::SHORTCODE, array( $this, 'render' ) );
		add_action( 'template_redirect', array( $this, 'handle_submission' ) );
		add_action( 'wp_enqueue_scripts', array( $this, 'maybe_enqueue_assets' ) );
		add_action( 'admin_post_' . self::DOCUMENT_ACTION, array( $this, 'handle_document_request' ) );
		add_action( 'admin_post_nopriv_' . self::DOCUMENT_ACTION, array( $this, 'handle_document_request' ) );
		add_filter( 'wp_robots', array( $this, 'filter_robots' ) );
	}

	/**
	 * Create or repair the dedicated client access page.
	 *
	 * @return int|WP_Error
	 */
	public static function ensure_page(): int|WP_Error {
		$page_id = (int) get_option( self::PAGE_OPTION, 0 );
		$page    = $page_id > 0 ? get_post( $page_id ) : null;
		$content = '<!-- wp:shortcode {"className":"alignwide"} -->[' . self::SHORTCODE . ']<!-- /wp:shortcode -->';

		if ( $page instanceof WP_Post && 'page' === $page->post_type && 'trash' !== $page->post_status ) {
			if ( ! has_shortcode( $page->post_content, self::SHORTCODE ) ) {
				$result = wp_update_post(
					array(
						'ID'           => $page->ID,
						'post_content' => wp_slash( $content ),
					),
					true
				);

				if ( is_wp_error( $result ) ) {
					return $result;
				}
			}

			return $page->ID;
		}

		$result = wp_insert_post(
			array(
				'post_title'     => __( 'Client Area', 'katalyst-enquiries' ),
				'post_name'      => self::PAGE_SLUG,
				'post_content'   => wp_slash( $content ),
				'post_status'    => 'publish',
				'post_type'      => 'page',
				'comment_status' => 'closed',
				'ping_status'    => 'closed',
			),
			true
		);

		if ( is_wp_error( $result ) ) {
			return $result;
		}

		$page_id = (int) $result;
		update_option( self::PAGE_OPTION, $page_id, false );

		return $page_id;
	}

	/**
	 * Return the public client access URL.
	 */
	public static function url(): string {
		$page_id = (int) get_option( self::PAGE_OPTION, 0 );
		$url     = $page_id > 0 ? get_permalink( $page_id ) : false;

		return is_string( $url ) && '' !== $url
			? $url
			: home_url( '/' . self::PAGE_SLUG . '/' );
	}

	/**
	 * Build a logged-in administrator preview or download URL.
	 */
	public static function admin_document_url( int $client_id, string $disposition = 'inline' ): string {
		$disposition = self::sanitize_disposition( $disposition );
		$url         = add_query_arg(
			array(
				'action'      => self::DOCUMENT_ACTION,
				'client_id'   => $client_id,
				'disposition' => $disposition,
			),
			admin_url( 'admin-post.php' )
		);

		return wp_nonce_url( $url, self::DOCUMENT_ACTION . '_' . $client_id . '_' . $disposition );
	}

	/**
	 * Process an access-code submission before page rendering.
	 */
	public function handle_submission(): void {
		if (
			'POST' !== strtoupper( (string) ( $_SERVER['REQUEST_METHOD'] ?? '' ) )
			|| self::ACTION !== $this->post_string( 'katalyst_client_action' )
			|| ! $this->is_portal_page()
		) {
			return;
		}

		if ( ! defined( 'DONOTCACHEPAGE' ) ) {
			define( 'DONOTCACHEPAGE', true );
		}

		nocache_headers();

		$nonce = $this->post_string( 'katalyst_client_nonce' );

		if ( ! wp_verify_nonce( $nonce, self::ACTION ) ) {
			$this->error = __( 'Your access session expired. Refresh the page and try again.', 'katalyst-enquiries' );
			status_header( 403 );
			return;
		}

		if ( '' !== trim( $this->post_string( 'katalyst_client_website' ) ) ) {
			$this->error = __( 'We could not open a project with that access code.', 'katalyst-enquiries' );
			status_header( 422 );
			return;
		}

		$rate_key = $this->rate_limit_key();
		$attempts = (int) get_transient( $rate_key );

		if ( $attempts >= self::MAX_ATTEMPTS ) {
			$this->error = __( 'Too many access attempts were made from this connection. Try again in 15 minutes.', 'katalyst-enquiries' );
			status_header( 429 );
			return;
		}

		$code = Client_Post_Type::normalize_access_code(
			$this->post_string( 'katalyst_client_code' )
		);

		if ( strlen( $code ) < self::MIN_CODE_LENGTH || strlen( $code ) > self::MAX_CODE_LENGTH ) {
			$this->record_failed_attempt( $rate_key, $attempts );
			return;
		}

		$client = $this->find_client( Client_Post_Type::access_code_hash( $code ) );

		if ( ! $client instanceof WP_Post ) {
			$this->record_failed_attempt( $rate_key, $attempts );
			return;
		}

		delete_transient( $rate_key );
		$this->client = $client;
	}

	/**
	 * Serve a private PDF to an authorized administrator or signed client URL.
	 */
	public function handle_document_request(): never {
		$method = strtoupper( (string) ( $_SERVER['REQUEST_METHOD'] ?? 'GET' ) );

		if ( ! in_array( $method, array( 'GET', 'HEAD' ), true ) ) {
			status_header( 405 );
			header( 'Allow: GET, HEAD' );
			exit;
		}

		$client_id   = $this->query_int( 'client_id' );
		$disposition = self::sanitize_disposition( $this->query_string( 'disposition' ) );
		$client      = $client_id > 0 ? get_post( $client_id ) : null;

		if (
			! $client instanceof WP_Post
			|| Client_Post_Type::TYPE !== $client->post_type
			|| (
				! $this->is_authorized_admin_document_request( $client_id, $disposition )
				&& ! $this->is_authorized_client_document_request( $client, $disposition )
			)
		) {
			$this->document_not_found();
		}

		$metadata = Client_Document_Store::metadata( $client_id );
		$content  = Client_Document_Store::content( $client_id );

		if ( null === $metadata || null === $content ) {
			$this->document_not_found();
		}

		$this->stream_pdf( $metadata, $content, $disposition, 'HEAD' === $method );
	}

	/**
	 * Load portal styles when the current page contains the shortcode.
	 */
	public function maybe_enqueue_assets(): void {
		if ( $this->is_portal_page() ) {
			$this->enqueue_assets();
		}
	}

	/**
	 * Keep the private access page out of search indexes.
	 *
	 * @param array<string, bool|string> $robots Existing robot directives.
	 * @return array<string, bool|string>
	 */
	public function filter_robots( array $robots ): array {
		if ( $this->is_portal_page() ) {
			$robots['noindex']   = true;
			$robots['nofollow']  = true;
			$robots['noarchive'] = true;
		}

		return $robots;
	}

	/**
	 * Render either the code form or the matched client project.
	 */
	public function render(): string {
		$this->enqueue_assets();

		if ( $this->client instanceof WP_Post ) {
			return $this->render_proposal( $this->client );
		}

		return $this->render_access_form();
	}

	/**
	 * Render the access-code form.
	 */
	private function render_access_form(): string {
		ob_start();
		?>
		<section class="katalyst-client-portal" aria-labelledby="katalyst-client-portal-title">
			<div class="katalyst-client-portal__access">
				<div class="katalyst-client-portal__mark" aria-hidden="true">K</div>
				<p class="katalyst-client-portal__eyebrow"><?php esc_html_e( 'Private client area', 'katalyst-enquiries' ); ?></p>
				<h2 id="katalyst-client-portal-title"><?php esc_html_e( 'Open your project', 'katalyst-enquiries' ); ?></h2>
				<p class="katalyst-client-portal__intro">
					<?php esc_html_e( 'Enter the access code supplied by Katalyst Technologies to view your private project page and PDF.', 'katalyst-enquiries' ); ?>
				</p>

				<?php if ( '' !== $this->error ) : ?>
					<div class="katalyst-client-portal__error" role="alert">
						<?php echo esc_html( $this->error ); ?>
					</div>
				<?php endif; ?>

				<form method="post" action="<?php echo esc_url( $this->form_action() ); ?>" class="katalyst-client-portal__form">
					<label for="katalyst-client-code"><?php esc_html_e( 'Access code', 'katalyst-enquiries' ); ?></label>
					<input
						id="katalyst-client-code"
						name="katalyst_client_code"
						type="text"
						inputmode="text"
						autocomplete="one-time-code"
						autocapitalize="characters"
						spellcheck="false"
						minlength="<?php echo esc_attr( (string) self::MIN_CODE_LENGTH ); ?>"
						maxlength="24"
						placeholder="KAT-XXXX-XXXX-XXXX"
						required
					>

					<div class="katalyst-client-portal__honeypot" aria-hidden="true">
						<label for="katalyst-client-website"><?php esc_html_e( 'Leave this field empty', 'katalyst-enquiries' ); ?></label>
						<input id="katalyst-client-website" name="katalyst_client_website" type="text" value="" tabindex="-1" autocomplete="off">
					</div>

					<input type="hidden" name="katalyst_client_action" value="<?php echo esc_attr( self::ACTION ); ?>">
					<?php echo wp_nonce_field( self::ACTION, 'katalyst_client_nonce', true, false ); ?>

					<button type="submit"><?php esc_html_e( 'View my project', 'katalyst-enquiries' ); ?></button>
				</form>

				<p class="katalyst-client-portal__help">
					<?php
					printf(
						wp_kses(
							/* translators: %s: Contact page URL. */
							__( 'Cannot find your code? <a href="%s">Contact Katalyst</a> and we will reset it.', 'katalyst-enquiries' ),
							array( 'a' => array( 'href' => true ) )
						),
						esc_url( home_url( '/contact/' ) )
					);
					?>
				</p>
			</div>
		</section>
		<?php

		return (string) ob_get_clean();
	}

	/**
	 * Render the authenticated client project.
	 */
	private function render_proposal( WP_Post $client ): string {
		$contact_name = (string) get_post_meta( $client->ID, Client_Post_Type::META_CONTACT_NAME, true );
		$company      = (string) get_post_meta( $client->ID, Client_Post_Type::META_COMPANY, true );
		$prepared_for = array_values( array_filter( array( $contact_name, $company ) ) );
		$status       = (string) get_post_meta( $client->ID, Client_Post_Type::META_STATUS, true );
		$target_date  = (string) get_post_meta( $client->ID, Client_Post_Type::META_TARGET_DATE, true );
		$next_update  = (string) get_post_meta( $client->ID, Client_Post_Type::META_NEXT_UPDATE, true );
		$milestones   = $this->parse_milestones(
			(string) get_post_meta( $client->ID, Client_Post_Type::META_MILESTONES, true )
		);
		$document     = Client_Document_Store::metadata( $client->ID );
		$status_map   = Client_Post_Type::status_options();
		$status       = array_key_exists( $status, $status_map ) ? $status : Client_Post_Type::STATUS_PROPOSAL;
		$completed    = count(
			array_filter(
				$milestones,
				static fn ( array $milestone ): bool => $milestone['complete']
			)
		);
		$progress     = $milestones ? (int) round( ( $completed / count( $milestones ) ) * 100 ) : null;
		$updated      = get_post_modified_time( 'j F Y', false, $client, true );
		$inline_url   = null !== $document ? $this->client_document_url( $client, 'inline' ) : '';
		$download_url = null !== $document ? $this->client_document_url( $client, 'download' ) : '';

		ob_start();
		?>
		<section class="katalyst-client-portal katalyst-client-portal--open" aria-labelledby="katalyst-client-proposal-title">
			<article class="katalyst-client-portal__proposal">
				<header class="katalyst-client-portal__proposal-header">
					<div>
						<p class="katalyst-client-portal__eyebrow"><?php esc_html_e( 'Prepared by Katalyst Technologies', 'katalyst-enquiries' ); ?></p>
						<h2 id="katalyst-client-proposal-title"><?php echo esc_html( get_the_title( $client ) ); ?></h2>
						<?php if ( $prepared_for ) : ?>
							<p class="katalyst-client-portal__recipient">
								<?php
								printf(
									/* translators: %s: Client contact and organisation. */
									esc_html__( 'Prepared for %s', 'katalyst-enquiries' ),
									esc_html( implode( ' · ', $prepared_for ) )
								);
								?>
							</p>
						<?php endif; ?>
					</div>
					<div class="katalyst-client-portal__header-meta">
						<span class="katalyst-client-portal__status katalyst-client-portal__status--<?php echo esc_attr( $status ); ?>">
							<?php echo esc_html( $status_map[ $status ] ); ?>
						</span>
						<p class="katalyst-client-portal__updated">
							<?php
							printf(
								/* translators: %s: Project update date. */
								esc_html__( 'Updated %s', 'katalyst-enquiries' ),
								esc_html( $updated )
							);
							?>
						</p>
					</div>
				</header>

				<div class="katalyst-client-portal__workspace">
					<div class="katalyst-client-portal__summary-grid">
						<?php if ( null !== $progress ) : ?>
							<section class="katalyst-client-portal__summary-card" aria-labelledby="katalyst-client-progress-title">
								<p class="katalyst-client-portal__summary-label" id="katalyst-client-progress-title">
									<?php esc_html_e( 'Milestone progress', 'katalyst-enquiries' ); ?>
								</p>
								<p class="katalyst-client-portal__summary-value">
									<?php
									printf(
										/* translators: 1: Completed milestone count, 2: Total milestone count. */
										esc_html__( '%1$d of %2$d complete', 'katalyst-enquiries' ),
										$completed,
										count( $milestones )
									);
									?>
								</p>
								<div
									class="katalyst-client-portal__progress"
									role="progressbar"
									aria-valuemin="0"
									aria-valuemax="100"
									aria-valuenow="<?php echo esc_attr( (string) $progress ); ?>"
								>
									<span style="width: <?php echo esc_attr( (string) $progress ); ?>%;"></span>
								</div>
							</section>
						<?php endif; ?>

						<?php if ( '' !== $target_date ) : ?>
							<section class="katalyst-client-portal__summary-card">
								<p class="katalyst-client-portal__summary-label"><?php esc_html_e( 'Target date', 'katalyst-enquiries' ); ?></p>
								<p class="katalyst-client-portal__summary-value"><?php echo esc_html( $this->format_project_date( $target_date ) ); ?></p>
							</section>
						<?php endif; ?>

						<?php if ( '' !== $next_update ) : ?>
							<section class="katalyst-client-portal__summary-card katalyst-client-portal__summary-card--wide">
								<p class="katalyst-client-portal__summary-label"><?php esc_html_e( 'Current update', 'katalyst-enquiries' ); ?></p>
								<p class="katalyst-client-portal__summary-copy"><?php echo nl2br( esc_html( $next_update ) ); ?></p>
							</section>
						<?php endif; ?>
					</div>

					<?php if ( $milestones ) : ?>
						<section class="katalyst-client-portal__milestones" aria-labelledby="katalyst-client-milestones-title">
							<div class="katalyst-client-portal__section-heading">
								<p class="katalyst-client-portal__eyebrow"><?php esc_html_e( 'Project tracking', 'katalyst-enquiries' ); ?></p>
								<h3 id="katalyst-client-milestones-title"><?php esc_html_e( 'Milestones', 'katalyst-enquiries' ); ?></h3>
							</div>
							<ol>
								<?php foreach ( $milestones as $milestone ) : ?>
									<li class="<?php echo $milestone['complete'] ? 'is-complete' : ''; ?>">
										<span class="katalyst-client-portal__milestone-mark" aria-hidden="true">
											<?php echo $milestone['complete'] ? '✓' : ''; ?>
										</span>
										<span><?php echo esc_html( $milestone['label'] ); ?></span>
									</li>
								<?php endforeach; ?>
							</ol>
						</section>
					<?php endif; ?>

					<section class="katalyst-client-portal__document" aria-labelledby="katalyst-client-document-title">
						<div class="katalyst-client-portal__document-heading">
							<div>
								<p class="katalyst-client-portal__eyebrow"><?php esc_html_e( 'Project document', 'katalyst-enquiries' ); ?></p>
								<h3 id="katalyst-client-document-title"><?php esc_html_e( 'Proposal PDF', 'katalyst-enquiries' ); ?></h3>
								<?php if ( null !== $document ) : ?>
									<p>
										<?php echo esc_html( $document['filename'] ); ?>
										<span aria-hidden="true"> · </span>
										<?php echo esc_html( size_format( $document['file_size'] ) ); ?>
									</p>
								<?php endif; ?>
							</div>
							<?php if ( null !== $document ) : ?>
								<a class="katalyst-client-portal__download" href="<?php echo esc_url( $download_url ); ?>">
									<?php esc_html_e( 'Download PDF', 'katalyst-enquiries' ); ?>
								</a>
							<?php endif; ?>
						</div>

						<?php if ( null !== $document ) : ?>
							<object
								class="katalyst-client-portal__pdf"
								data="<?php echo esc_url( $inline_url ); ?>#view=FitH"
								type="application/pdf"
								aria-label="<?php esc_attr_e( 'Proposal PDF preview', 'katalyst-enquiries' ); ?>"
							>
								<p>
									<?php
									printf(
										wp_kses(
											/* translators: %s: Protected PDF download URL. */
											__( 'Your browser cannot display the PDF preview. <a href="%s">Download the PDF instead</a>.', 'katalyst-enquiries' ),
											array( 'a' => array( 'href' => true ) )
										),
										esc_url( $download_url )
									);
									?>
								</p>
							</object>
						<?php else : ?>
							<div class="katalyst-client-portal__document-empty">
								<p><?php esc_html_e( 'The project PDF has not been added yet. Katalyst will make it available here when it is ready.', 'katalyst-enquiries' ); ?></p>
							</div>
						<?php endif; ?>
					</section>
				</div>

				<footer class="katalyst-client-portal__proposal-footer">
					<div>
						<h3><?php esc_html_e( 'Questions or changes?', 'katalyst-enquiries' ); ?></h3>
						<p><?php esc_html_e( 'Tell us what you would like clarified or adjusted and we will update this project page.', 'katalyst-enquiries' ); ?></p>
					</div>
					<div class="katalyst-client-portal__actions">
						<a class="katalyst-client-portal__button" href="<?php echo esc_url( home_url( '/contact/' ) ); ?>">
							<?php esc_html_e( 'Contact Katalyst', 'katalyst-enquiries' ); ?>
						</a>
						<a class="katalyst-client-portal__close" href="<?php echo esc_url( self::url() ); ?>">
							<?php esc_html_e( 'Close project', 'katalyst-enquiries' ); ?>
						</a>
					</div>
				</footer>
			</article>
			<p class="katalyst-client-portal__confidential">
				<?php esc_html_e( 'Private and intended only for the client. Do not share the access code or protected document links publicly.', 'katalyst-enquiries' ); ?>
			</p>
		</section>
		<?php

		return (string) ob_get_clean();
	}

	/**
	 * Parse the administrator's one-milestone-per-line checklist.
	 *
	 * @return array<int, array{label: string, complete: bool}>
	 */
	private function parse_milestones( string $value ): array {
		$lines      = preg_split( '/\R/u', trim( $value ) ) ?: array();
		$milestones = array();

		foreach ( $lines as $line ) {
			$line = trim( $line );

			if ( '' === $line ) {
				continue;
			}

			$complete = 1 === preg_match( '/^\[[xX]\]\s*/u', $line );
			$label    = preg_replace( '/^\[(?:[xX]|\s)\]\s*/u', '', $line );
			$label    = is_string( $label ) ? trim( $label ) : '';

			if ( '' === $label ) {
				continue;
			}

			$milestones[] = array(
				'label'    => $label,
				'complete' => $complete,
			);
		}

		return $milestones;
	}

	/**
	 * Format a stored project date using the site's date preference.
	 */
	private function format_project_date( string $value ): string {
		$timestamp = strtotime( $value . ' 12:00:00 UTC' );

		return false === $timestamp
			? $value
			: wp_date( (string) get_option( 'date_format', 'j F Y' ), $timestamp );
	}

	/**
	 * Build a short-lived protected client PDF URL.
	 */
	private function client_document_url( WP_Post $client, string $disposition ): string {
		$disposition = self::sanitize_disposition( $disposition );
		$expires     = time() + self::DOCUMENT_TTL;
		$code_hash   = (string) get_post_meta( $client->ID, Client_Post_Type::META_CODE_HASH, true );
		$token       = self::document_signature( $client->ID, $expires, $disposition, $code_hash );

		return add_query_arg(
			array(
				'action'      => self::DOCUMENT_ACTION,
				'client_id'   => $client->ID,
				'expires'     => $expires,
				'disposition' => $disposition,
				'token'       => $token,
			),
			admin_url( 'admin-post.php' )
		);
	}

	/**
	 * Authorize a logged-in administrator document request.
	 */
	private function is_authorized_admin_document_request( int $client_id, string $disposition ): bool {
		$nonce = $this->query_string( '_wpnonce' );

		return is_user_logged_in()
			&& current_user_can( 'edit_post', $client_id )
			&& wp_verify_nonce( $nonce, self::DOCUMENT_ACTION . '_' . $client_id . '_' . $disposition );
	}

	/**
	 * Authorize an expiring link created after a valid client code.
	 */
	private function is_authorized_client_document_request( WP_Post $client, string $disposition ): bool {
		if ( 'publish' !== $client->post_status ) {
			return false;
		}

		$expires   = $this->query_int( 'expires' );
		$token     = $this->query_string( 'token' );
		$code_hash = (string) get_post_meta( $client->ID, Client_Post_Type::META_CODE_HASH, true );
		$now       = time();

		if (
			$expires < $now
			|| $expires > $now + self::DOCUMENT_TTL + MINUTE_IN_SECONDS
			|| '' === $token
			|| '' === $code_hash
		) {
			return false;
		}

		return hash_equals(
			self::document_signature( $client->ID, $expires, $disposition, $code_hash ),
			$token
		);
	}

	/**
	 * Sign a protected document URL and bind it to the current access code.
	 */
	private static function document_signature(
		int $client_id,
		int $expires,
		string $disposition,
		string $code_hash
	): string {
		$message = implode( '|', array( $client_id, $expires, $disposition, $code_hash ) );

		return hash_hmac( 'sha256', $message, wp_salt( 'secure_auth' ) );
	}

	/**
	 * Stream the complete PDF or one valid byte range.
	 *
	 * @param array{filename: string, mime_type: string, file_size: int, created_at: string, updated_at: string} $metadata Document metadata.
	 */
	private function stream_pdf(
		array $metadata,
		string $content,
		string $disposition,
		bool $headers_only
	): never {
		while ( ob_get_level() > 0 ) {
			ob_end_clean();
		}

		$size  = strlen( $content );
		$start = 0;
		$end   = max( 0, $size - 1 );
		$range = $_SERVER['HTTP_RANGE'] ?? '';

		if ( is_string( $range ) && '' !== $range ) {
			if (
				str_contains( $range, ',' )
				|| 1 !== preg_match( '/^bytes=(\d*)-(\d*)$/', trim( $range ), $matches )
			) {
				$this->range_not_satisfiable( $size );
			}

			$range_start = $matches[1];
			$range_end   = $matches[2];

			if ( '' === $range_start && '' !== $range_end ) {
				$suffix_length = (int) $range_end;

				if ( $suffix_length <= 0 ) {
					$this->range_not_satisfiable( $size );
				}

				$start = max( 0, $size - $suffix_length );
			} else {
				$start = (int) $range_start;
				$end   = '' !== $range_end ? (int) $range_end : $end;
			}

			$end = min( $end, $size - 1 );

			if ( $start < 0 || $start >= $size || $end < $start ) {
				$this->range_not_satisfiable( $size );
			}

			status_header( 206 );
			header( sprintf( 'Content-Range: bytes %d-%d/%d', $start, $end, $size ) );
		} else {
			status_header( 200 );
		}

		$length             = $end - $start + 1;
		$filename           = str_replace( array( '"', "\r", "\n" ), '', $metadata['filename'] );
		$header_disposition = 'download' === $disposition ? 'attachment' : 'inline';

		header( 'Content-Type: application/pdf' );
		header( 'Content-Length: ' . $length );
		header( 'Accept-Ranges: bytes' );
		header( 'Cache-Control: private, no-store, max-age=0' );
		header( 'Pragma: no-cache' );
		header( 'Expires: 0' );
		header( 'X-Content-Type-Options: nosniff' );
		header( 'X-Robots-Tag: noindex, nofollow, noarchive' );
		header( 'Referrer-Policy: no-referrer' );
		header(
			sprintf(
				"Content-Disposition: %s; filename=\"%s\"; filename*=UTF-8''%s",
				$header_disposition,
				$filename,
				rawurlencode( $filename )
			)
		);

		if ( ! $headers_only ) {
			echo substr( $content, $start, $length ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Validated private PDF bytes.
		}

		exit;
	}

	/**
	 * Return a generic missing response for unauthorized or absent PDFs.
	 */
	private function document_not_found(): never {
		status_header( 404 );
		nocache_headers();
		wp_die(
			esc_html__( 'The requested document is not available.', 'katalyst-enquiries' ),
			esc_html__( 'Document unavailable', 'katalyst-enquiries' ),
			array( 'response' => 404 )
		);
		exit;
	}

	/**
	 * Reject an invalid PDF byte range.
	 */
	private function range_not_satisfiable( int $size ): never {
		status_header( 416 );
		header( 'Content-Range: bytes */' . max( 0, $size ) );
		exit;
	}

	/**
	 * Limit content disposition to the two supported values.
	 */
	private static function sanitize_disposition( string $value ): string {
		return 'download' === sanitize_key( $value ) ? 'download' : 'inline';
	}

	/**
	 * Query the published client matching a code fingerprint.
	 */
	private function find_client( string $code_hash ): ?WP_Post {
		if ( '' === $code_hash ) {
			return null;
		}

		$post_ids = get_posts(
			array(
				'post_type'              => Client_Post_Type::TYPE,
				'post_status'            => 'publish',
				'fields'                 => 'ids',
				'posts_per_page'         => 1,
				'no_found_rows'          => true,
				'ignore_sticky_posts'    => true,
				'update_post_meta_cache' => false,
				'update_post_term_cache' => false,
				'meta_key'               => Client_Post_Type::META_CODE_HASH,
				'meta_value'             => $code_hash,
				'orderby'                => 'ID',
				'order'                  => 'DESC',
			)
		);

		if ( ! isset( $post_ids[0] ) ) {
			return null;
		}

		$client = get_post( (int) $post_ids[0] );

		return $client instanceof WP_Post ? $client : null;
	}

	/**
	 * Record a failed attempt without retaining the supplied code.
	 */
	private function record_failed_attempt( string $rate_key, int $attempts ): void {
		set_transient( $rate_key, $attempts + 1, self::RATE_WINDOW );
		$this->error = __( 'We could not open a project with that access code.', 'katalyst-enquiries' );
		status_header( 422 );
	}

	/**
	 * Load the isolated public portal stylesheet.
	 */
	private function enqueue_assets(): void {
		$path    = dirname( KATALYST_ENQUIRIES_FILE ) . '/assets/client-portal.css';
		$version = is_file( $path ) ? (string) filemtime( $path ) : KATALYST_ENQUIRIES_VERSION;

		wp_enqueue_style(
			'katalyst-client-portal',
			plugins_url( 'assets/client-portal.css', KATALYST_ENQUIRIES_FILE ),
			array(),
			$version
		);
	}

	/**
	 * Check whether the current singular page contains the portal.
	 */
	private function is_portal_page(): bool {
		if ( ! is_singular() ) {
			return false;
		}

		$post = get_queried_object();

		if ( ! $post instanceof WP_Post ) {
			return false;
		}

		$page_id = (int) get_option( self::PAGE_OPTION, 0 );

		return $post->ID === $page_id || has_shortcode( $post->post_content, self::SHORTCODE );
	}

	/**
	 * Build a privacy-preserving connection rate-limit key.
	 */
	private function rate_limit_key(): string {
		$address = $this->client_address() ?? 'unknown';
		$hash    = hash_hmac( 'sha256', "client-portal\n" . $address, wp_salt( 'auth' ) );

		return 'katalyst_client_rate_' . substr( $hash, 0, 40 );
	}

	/**
	 * Return a validated direct client address without trusting proxy headers.
	 */
	private function client_address(): ?string {
		$address = (string) ( $_SERVER['REMOTE_ADDR'] ?? '' );

		return false !== filter_var( $address, FILTER_VALIDATE_IP ) ? $address : null;
	}

	/**
	 * Return the current page as the form target.
	 */
	private function form_action(): string {
		$url = is_singular() ? get_permalink() : self::url();

		return is_string( $url ) && '' !== $url ? $url : self::url();
	}

	/**
	 * Read a posted scalar string.
	 */
	private function post_string( string $key ): string {
		$value = $_POST[ $key ] ?? '';

		return is_string( $value ) ? wp_unslash( $value ) : '';
	}

	/**
	 * Read a query-string scalar.
	 */
	private function query_string( string $key ): string {
		$value = $_GET[ $key ] ?? '';

		return is_string( $value ) ? wp_unslash( $value ) : '';
	}

	/**
	 * Read a query-string integer.
	 */
	private function query_int( string $key ): int {
		$value = $this->query_string( $key );

		return ctype_digit( $value ) ? (int) $value : 0;
	}
}
