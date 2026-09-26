<?php
/**
 * Public project enquiry form.
 *
 * @package KatalystEnquiries
 */

declare(strict_types=1);

namespace Katalyst\Enquiries;

use WP_Error;

final class Enquiry_Form {
	private const ACTION                = 'katalyst_submit_enquiry';
	private const SHORTCODE             = 'katalyst_project_form';
	private const MAX_SUBMISSIONS       = 5;
	private const RATE_WINDOW_SECONDS   = 15 * MINUTE_IN_SECONDS;
	private const DUPLICATE_WINDOW      = 30 * MINUTE_IN_SECONDS;
	private const MIN_COMPLETION_SECONDS = 2;
	private const MAX_COMPLETION_SECONDS = 12 * HOUR_IN_SECONDS;
	private const TURNSTILE_ACTION       = 'project_enquiry';
	private const TURNSTILE_VERIFY_URL   = 'https://challenges.cloudflare.com/turnstile/v0/siteverify';
	private const TURNSTILE_TEST_SITE_KEY = '1x00000000000000000000AA';

	/** @var array<string, string> */
	private array $errors = array();

	/** @var array<string, string> */
	private array $values = array();

	/**
	 * Register form hooks.
	 */
	public function register(): void {
		add_shortcode( self::SHORTCODE, array( $this, 'render' ) );
		add_action( 'template_redirect', array( $this, 'handle_submission' ) );
	}

	/**
	 * Process a public form submission before template rendering.
	 */
	public function handle_submission(): void {
		if ( 'POST' !== strtoupper( (string) ( $_SERVER['REQUEST_METHOD'] ?? '' ) ) ) {
			return;
		}

		if ( self::ACTION !== $this->post_string( 'katalyst_enquiry_action' ) ) {
			return;
		}

		nocache_headers();

		$nonce = $this->post_string( 'katalyst_enquiry_nonce' );
		if ( ! wp_verify_nonce( $nonce, self::ACTION ) ) {
			$this->errors['form'] = __( 'Your form session expired. Refresh the page and try again.', 'katalyst-enquiries' );
			status_header( 403 );
			return;
		}

		if ( '' !== trim( $this->post_string( 'katalyst_enquiry_website' ) ) ) {
			$this->redirect_to_success();
		}

		if ( ! $this->has_valid_completion_time() ) {
			$this->errors['form'] = __( 'Please wait a moment, refresh the page and try again.', 'katalyst-enquiries' );
			status_header( 422 );
			return;
		}

		$this->values = $this->validated_values();
		if ( $this->errors ) {
			status_header( 422 );
			return;
		}

		$turnstile = $this->verify_turnstile();
		if ( is_wp_error( $turnstile ) ) {
			$this->errors['turnstile'] = $turnstile->get_error_message();
			status_header( 'turnstile_unavailable' === $turnstile->get_error_code() ? 503 : 422 );
			return;
		}

		$duplicate_key = $this->duplicate_key( $this->values );
		if ( get_transient( $duplicate_key ) ) {
			$this->redirect_to_success();
		}

		$rate_key  = $this->rate_limit_key( $this->values['email'] );
		$rate_count = (int) get_transient( $rate_key );

		if ( $rate_count >= self::MAX_SUBMISSIONS ) {
			$this->errors['form'] = __( 'Too many enquiries were submitted from this connection. Please try again in 15 minutes.', 'katalyst-enquiries' );
			status_header( 429 );
			return;
		}

		set_transient( $rate_key, $rate_count + 1, self::RATE_WINDOW_SECONDS );

		$post_id = $this->store_enquiry( $this->values );
		if ( is_wp_error( $post_id ) ) {
			$this->errors['form'] = __( 'We could not save your enquiry. Please try again.', 'katalyst-enquiries' );
			status_header( 500 );
			return;
		}

		set_transient( $duplicate_key, (int) $post_id, self::DUPLICATE_WINDOW );

		/**
		 * Runs after an enquiry has been stored.
		 *
		 * A future mail provider can subscribe here without changing form storage.
		 *
		 * @param int                  $post_id Stored enquiry ID.
		 * @param array<string,string> $values  Validated form values.
		 */
		do_action( 'katalyst_enquiry_created', (int) $post_id, $this->values );

		$this->redirect_to_success();
	}

	/**
	 * Render the project enquiry shortcode.
	 */
	public function render( array $attributes = array() ): string {
		$attributes = shortcode_atts(
			array( 'variant' => 'default' ),
			$attributes,
			self::SHORTCODE
		);
		$variant       = sanitize_key( (string) $attributes['variant'] );
		$is_compact    = in_array( $variant, array( 'planner', 'embedded' ), true );
		$compact_class = 'planner' === $variant ? 'katalyst-planner-enquiry' : 'katalyst-embedded-enquiry';
		$success       = 'received' === sanitize_key( $this->get_string( 'enquiry' ) );
		$started       = time();

		if ( $this->is_turnstile_configured() ) {
			wp_enqueue_script(
				'cloudflare-turnstile',
				'https://challenges.cloudflare.com/turnstile/v0/api.js',
				array(),
				null,
				array(
					'in_footer' => true,
					'strategy'  => 'defer',
				)
			);
		}

		ob_start();
		?>
		<section
			id="project-enquiry"
			class="<?php echo esc_attr( $is_compact ? $compact_class : 'mx-auto w-full max-w-7xl px-4 pb-24 pt-10 sm:px-6 lg:px-8' ); ?>"
			data-katalyst-enquiry-form
			data-has-errors="<?php echo $this->errors ? 'true' : 'false'; ?>"
			data-submitted="<?php echo $success ? 'true' : 'false'; ?>"
		>
			<div class="<?php echo esc_attr( $is_compact ? '' : 'grid gap-12 lg:grid-cols-[0.75fr_1.25fr] lg:gap-20' ); ?>">
				<?php if ( ! $is_compact ) : ?>
				<div>
					<p class="katalyst-eyebrow"><?php esc_html_e( 'Start a project', 'katalyst-enquiries' ); ?></p>
					<h2 class="mt-4 text-4xl font-bold tracking-tight sm:text-5xl">
						<?php esc_html_e( 'Start with the outcome you need.', 'katalyst-enquiries' ); ?>
					</h2>
					<p class="mt-6 text-lg leading-8 text-neutral-600">
						<?php esc_html_e( 'Share the current situation, what is not working, and what should improve. You do not need to choose the technology before the conversation.', 'katalyst-enquiries' ); ?>
					</p>
					<div class="mt-10 rounded-3xl bg-blue-50 p-6 text-sm leading-6 text-blue-950">
						<p class="font-bold"><?php esc_html_e( 'What happens next?', 'katalyst-enquiries' ); ?></p>
						<p class="mt-2"><?php esc_html_e( 'Katalyst reviews the context, identifies any missing decisions, and responds with the most useful next step—usually a focused call, a short discovery engagement, or a clear reason not to proceed.', 'katalyst-enquiries' ); ?></p>
					</div>
				</div>
				<?php endif; ?>

				<div class="rounded-[2rem] border border-neutral-200 bg-white p-6 shadow-xl shadow-blue-950/5 sm:p-10">
					<?php if ( $success ) : ?>
						<div class="rounded-2xl border border-emerald-200 bg-emerald-50 p-6 text-emerald-950" role="status" tabindex="-1">
							<h2 class="text-2xl font-bold"><?php esc_html_e( 'Thank you—your enquiry is saved.', 'katalyst-enquiries' ); ?></h2>
							<p class="mt-3"><?php esc_html_e( 'We have received your project details and will review them.', 'katalyst-enquiries' ); ?></p>
						</div>
					<?php else : ?>
						<?php $this->render_error_summary(); ?>
						<?php if ( ! $this->is_turnstile_configured() ) : ?>
							<div class="rounded-2xl border border-amber-200 bg-amber-50 p-5 text-amber-950" role="alert">
								<p class="font-bold"><?php esc_html_e( 'The enquiry form is temporarily unavailable.', 'katalyst-enquiries' ); ?></p>
								<p class="mt-2"><?php esc_html_e( 'Turnstile protection has not been configured for this environment.', 'katalyst-enquiries' ); ?></p>
							</div>
						<?php else : ?>
						<form method="post" action="<?php echo esc_url( $this->form_action() ); ?>" class="grid gap-6">
							<div class="grid gap-6 sm:grid-cols-2">
								<?php $this->render_text_field( 'name', __( 'Your name', 'katalyst-enquiries' ), 'text', true, 'name', 100 ); ?>
								<?php $this->render_text_field( 'email', __( 'Email address', 'katalyst-enquiries' ), 'email', true, 'email', 254 ); ?>
							</div>

							<?php $this->render_text_field( 'company', __( 'Company or organisation', 'katalyst-enquiries' ), 'text', false, 'organization', 160 ); ?>

							<div class="grid gap-6 sm:grid-cols-2">
								<?php $this->render_select_field( 'service', __( 'What can we help with?', 'katalyst-enquiries' ), self::service_options() ); ?>
								<?php $this->render_select_field( 'budget', __( 'Approximate budget (USD)', 'katalyst-enquiries' ), self::budget_options() ); ?>
							</div>

							<?php $this->render_select_field( 'timeline', __( 'Preferred timeline', 'katalyst-enquiries' ), self::timeline_options() ); ?>

							<?php $this->render_message_field(); ?>

							<div>
								<label class="flex items-start gap-3 text-sm leading-6 text-neutral-700" for="katalyst-consent">
									<input
										id="katalyst-consent"
										name="katalyst_enquiry_consent"
										type="checkbox"
										value="1"
										class="mt-1 size-4 rounded border-neutral-300 text-brand-600 focus:ring-brand-500"
										<?php checked( '1', $this->value( 'consent' ) ); ?>
										aria-describedby="katalyst-consent-help<?php echo isset( $this->errors['consent'] ) ? ' katalyst-consent-error' : ''; ?>"
										<?php echo isset( $this->errors['consent'] ) ? 'aria-invalid="true"' : ''; ?>
										required
									>
									<span>
										<?php esc_html_e( 'I agree that Katalyst Technologies may store these details and contact me about this enquiry.', 'katalyst-enquiries' ); ?>
									</span>
								</label>
								<p id="katalyst-consent-help" class="mt-2 text-sm text-neutral-500">
									<?php esc_html_e( 'Enquiries remain private and are kept until an administrator deletes them.', 'katalyst-enquiries' ); ?>
								</p>
								<?php $this->render_field_error( 'consent' ); ?>
							</div>

							<div>
								<div
									class="cf-turnstile"
									data-sitekey="<?php echo esc_attr( $this->turnstile_site_key() ); ?>"
									data-action="<?php echo esc_attr( self::TURNSTILE_ACTION ); ?>"
									data-theme="light"
								></div>
								<?php $this->render_field_error( 'turnstile' ); ?>
							</div>

							<div class="absolute -left-[10000px] top-auto h-px w-px overflow-hidden" aria-hidden="true">
								<label for="katalyst-website"><?php esc_html_e( 'Leave this field empty', 'katalyst-enquiries' ); ?></label>
								<input id="katalyst-website" name="katalyst_enquiry_website" type="text" value="" tabindex="-1" autocomplete="off">
							</div>

							<input type="hidden" name="katalyst_enquiry_action" value="<?php echo esc_attr( self::ACTION ); ?>">
							<input type="hidden" name="katalyst_enquiry_started" value="<?php echo esc_attr( (string) $started ); ?>">
							<input type="hidden" name="katalyst_enquiry_signature" value="<?php echo esc_attr( $this->timestamp_signature( $started ) ); ?>">
							<input type="hidden" name="katalyst_enquiry_return_url" value="<?php echo esc_url( $this->form_action() ); ?>">
							<?php echo wp_nonce_field( self::ACTION, 'katalyst_enquiry_nonce', true, false ); ?>

							<div>
								<button type="submit" class="inline-flex min-h-12 items-center justify-center rounded-full bg-brand-500 px-7 py-3 font-bold text-white transition hover:-translate-y-0.5 hover:bg-brand-600 focus:outline-none focus:ring-2 focus:ring-brand-500 focus:ring-offset-2">
									<?php esc_html_e( 'Send project enquiry', 'katalyst-enquiries' ); ?>
								</button>
							</div>
						</form>
						<?php endif; ?>
					<?php endif; ?>
				</div>
			</div>
		</section>
		<?php

		return (string) ob_get_clean();
	}

	/**
	 * Validate and sanitize submitted values.
	 *
	 * @return array<string, string>
	 */
	private function validated_values(): array {
		$values = array(
			'name'     => sanitize_text_field( $this->post_string( 'katalyst_enquiry_name' ) ),
			'email'    => sanitize_email( $this->post_string( 'katalyst_enquiry_email' ) ),
			'company'  => sanitize_text_field( $this->post_string( 'katalyst_enquiry_company' ) ),
			'service'  => sanitize_key( $this->post_string( 'katalyst_enquiry_service' ) ),
			'budget'   => sanitize_key( $this->post_string( 'katalyst_enquiry_budget' ) ),
			'timeline' => sanitize_key( $this->post_string( 'katalyst_enquiry_timeline' ) ),
			'message'  => sanitize_textarea_field( $this->post_string( 'katalyst_enquiry_message' ) ),
			'consent'  => '1' === $this->post_string( 'katalyst_enquiry_consent' ) ? '1' : '',
		);

		if ( mb_strlen( $values['name'] ) < 2 || mb_strlen( $values['name'] ) > 100 ) {
			$this->errors['name'] = __( 'Enter your name using 2 to 100 characters.', 'katalyst-enquiries' );
		}

		if ( ! is_email( $values['email'] ) || mb_strlen( $values['email'] ) > 254 ) {
			$this->errors['email'] = __( 'Enter a valid email address.', 'katalyst-enquiries' );
		}

		if ( mb_strlen( $values['company'] ) > 160 ) {
			$this->errors['company'] = __( 'Keep the company name under 160 characters.', 'katalyst-enquiries' );
		}

		if ( ! array_key_exists( $values['service'], self::service_options() ) ) {
			$this->errors['service'] = __( 'Choose the service that best fits your project.', 'katalyst-enquiries' );
		}

		if ( ! array_key_exists( $values['budget'], self::budget_options() ) ) {
			$this->errors['budget'] = __( 'Choose an approximate budget.', 'katalyst-enquiries' );
		}

		if ( ! array_key_exists( $values['timeline'], self::timeline_options() ) ) {
			$this->errors['timeline'] = __( 'Choose a preferred timeline.', 'katalyst-enquiries' );
		}

		if ( mb_strlen( $values['message'] ) < 30 || mb_strlen( $values['message'] ) > 5000 ) {
			$this->errors['message'] = __( 'Describe your project using 30 to 5,000 characters.', 'katalyst-enquiries' );
		}

		if ( '1' !== $values['consent'] ) {
			$this->errors['consent'] = __( 'Consent is required so we can store and respond to your enquiry.', 'katalyst-enquiries' );
		}

		return $values;
	}

	/**
	 * Store a validated enquiry.
	 *
	 * @param array<string, string> $values Validated values.
	 * @return int|WP_Error
	 */
	private function store_enquiry( array $values ) {
		$request_id = wp_generate_uuid4();
		$title      = $values['name'];

		if ( '' !== $values['company'] ) {
			$title .= ' — ' . $values['company'];
		}

		return wp_insert_post(
			array(
				'post_type'    => Enquiry_Post_Type::TYPE,
				'post_status'  => 'private',
				'post_title'   => $title,
				'post_content' => $values['message'],
				'meta_input'   => array(
					Enquiry_Post_Type::META_NAME       => $values['name'],
					Enquiry_Post_Type::META_EMAIL      => $values['email'],
					Enquiry_Post_Type::META_COMPANY    => $values['company'],
					Enquiry_Post_Type::META_SERVICE    => self::service_options()[ $values['service'] ],
					Enquiry_Post_Type::META_BUDGET     => self::budget_options()[ $values['budget'] ],
					Enquiry_Post_Type::META_TIMELINE   => self::timeline_options()[ $values['timeline'] ],
					Enquiry_Post_Type::META_CONSENT    => __( 'Agreed', 'katalyst-enquiries' ),
					Enquiry_Post_Type::META_SOURCE     => $this->safe_return_url(),
					Enquiry_Post_Type::META_REQUEST_ID => $request_id,
				),
			),
			true
		);
	}

	/**
	 * Render a text input.
	 */
	private function render_text_field(
		string $name,
		string $label,
		string $type,
		bool $required,
		string $autocomplete,
		int $maxlength
	): void {
		$id = 'katalyst-' . $name;
		?>
		<div>
			<label class="block text-sm font-bold text-neutral-900" for="<?php echo esc_attr( $id ); ?>">
				<?php echo esc_html( $label ); ?>
				<?php if ( $required ) : ?>
					<span class="text-red-700" aria-hidden="true">*</span>
				<?php endif; ?>
			</label>
			<input
				id="<?php echo esc_attr( $id ); ?>"
				name="<?php echo esc_attr( 'katalyst_enquiry_' . $name ); ?>"
				type="<?php echo esc_attr( $type ); ?>"
				value="<?php echo esc_attr( $this->value( $name ) ); ?>"
				class="mt-2 min-h-12 w-full rounded-xl border border-neutral-300 bg-white px-4 py-3 text-neutral-950 outline-none transition focus:border-brand-500 focus:ring-2 focus:ring-brand-500/20<?php echo isset( $this->errors[ $name ] ) ? ' border-red-500' : ''; ?>"
				autocomplete="<?php echo esc_attr( $autocomplete ); ?>"
				maxlength="<?php echo esc_attr( (string) $maxlength ); ?>"
				<?php echo isset( $this->errors[ $name ] ) ? 'aria-invalid="true"' : ''; ?>
				<?php echo isset( $this->errors[ $name ] ) ? 'aria-describedby="' . esc_attr( $id ) . '-error"' : ''; ?>
				<?php echo $required ? 'required' : ''; ?>
			>
			<?php $this->render_field_error( $name ); ?>
		</div>
		<?php
	}

	/**
	 * Render a select field.
	 *
	 * @param array<string, string> $options Allowed options.
	 */
	private function render_select_field( string $name, string $label, array $options ): void {
		$id = 'katalyst-' . $name;
		?>
		<div>
			<label class="block text-sm font-bold text-neutral-900" for="<?php echo esc_attr( $id ); ?>">
				<?php echo esc_html( $label ); ?>
				<span class="text-red-700" aria-hidden="true">*</span>
			</label>
			<select
				id="<?php echo esc_attr( $id ); ?>"
				name="<?php echo esc_attr( 'katalyst_enquiry_' . $name ); ?>"
				class="mt-2 min-h-12 w-full rounded-xl border border-neutral-300 bg-white px-4 py-3 text-neutral-950 outline-none transition focus:border-brand-500 focus:ring-2 focus:ring-brand-500/20<?php echo isset( $this->errors[ $name ] ) ? ' border-red-500' : ''; ?>"
				<?php echo isset( $this->errors[ $name ] ) ? 'aria-invalid="true"' : ''; ?>
				<?php echo isset( $this->errors[ $name ] ) ? 'aria-describedby="' . esc_attr( $id ) . '-error"' : ''; ?>
				required
			>
				<option value=""><?php esc_html_e( 'Select an option', 'katalyst-enquiries' ); ?></option>
				<?php foreach ( $options as $option_value => $option_label ) : ?>
					<option value="<?php echo esc_attr( $option_value ); ?>" <?php selected( $this->value( $name ), $option_value ); ?>>
						<?php echo esc_html( $option_label ); ?>
					</option>
				<?php endforeach; ?>
			</select>
			<?php $this->render_field_error( $name ); ?>
		</div>
		<?php
	}

	/**
	 * Render the project-details field.
	 */
	private function render_message_field(): void {
		?>
		<div>
			<label class="block text-sm font-bold text-neutral-900" for="katalyst-message">
				<?php esc_html_e( 'Project details', 'katalyst-enquiries' ); ?>
				<span class="text-red-700" aria-hidden="true">*</span>
			</label>
			<p id="katalyst-message-help" class="mt-2 text-sm text-neutral-500">
				<?php esc_html_e( 'Include the challenge, goals and anything that will help us understand the project.', 'katalyst-enquiries' ); ?>
			</p>
			<textarea
				id="katalyst-message"
				name="katalyst_enquiry_message"
				rows="7"
				class="mt-2 w-full rounded-xl border border-neutral-300 bg-white px-4 py-3 text-neutral-950 outline-none transition focus:border-brand-500 focus:ring-2 focus:ring-brand-500/20<?php echo isset( $this->errors['message'] ) ? ' border-red-500' : ''; ?>"
				minlength="30"
				maxlength="5000"
				aria-describedby="katalyst-message-help<?php echo isset( $this->errors['message'] ) ? ' katalyst-message-error' : ''; ?>"
				<?php echo isset( $this->errors['message'] ) ? 'aria-invalid="true"' : ''; ?>
				required
			><?php echo esc_textarea( $this->value( 'message' ) ); ?></textarea>
			<?php $this->render_field_error( 'message' ); ?>
		</div>
		<?php
	}

	/**
	 * Render a field validation error.
	 */
	private function render_field_error( string $field ): void {
		if ( ! isset( $this->errors[ $field ] ) ) {
			return;
		}

		printf(
			'<p id="%1$s-error" class="mt-2 text-sm font-semibold text-red-700">%2$s</p>',
			esc_attr( 'katalyst-' . $field ),
			esc_html( $this->errors[ $field ] )
		);
	}

	/**
	 * Render an accessible validation summary.
	 */
	private function render_error_summary(): void {
		if ( ! $this->errors ) {
			return;
		}
		?>
		<div class="mb-8 rounded-2xl border border-red-200 bg-red-50 p-5 text-red-950" role="alert" tabindex="-1">
			<p class="font-bold"><?php esc_html_e( 'Please correct the highlighted fields.', 'katalyst-enquiries' ); ?></p>
			<?php if ( isset( $this->errors['form'] ) ) : ?>
				<p class="mt-2"><?php echo esc_html( $this->errors['form'] ); ?></p>
			<?php endif; ?>
		</div>
		<?php
	}

	/**
	 * Return the allowed service choices.
	 *
	 * @return array<string, string>
	 */
	public static function service_options(): array {
		return array(
			'launch'              => __( 'Launch a website, portal, or product', 'katalyst-enquiries' ),
			'modernise'           => __( 'Modernise an existing website or system', 'katalyst-enquiries' ),
			'automation-ai'       => __( 'Automate a process or add practical AI', 'katalyst-enquiries' ),
			'ongoing-support'     => __( 'Ongoing care and product improvement', 'katalyst-enquiries' ),
			'strategy-consulting' => __( 'Strategy or technical direction', 'katalyst-enquiries' ),
			'not-sure'            => __( 'Not sure yet', 'katalyst-enquiries' ),
		);
	}

	/**
	 * Return USD budget ranges.
	 *
	 * @return array<string, string>
	 */
	public static function budget_options(): array {
		return array(
			'under-5k' => __( 'Under $5,000', 'katalyst-enquiries' ),
			'5k-15k'   => __( '$5,000–$15,000', 'katalyst-enquiries' ),
			'15k-30k'  => __( '$15,000–$30,000', 'katalyst-enquiries' ),
			'30k-75k'  => __( '$30,000–$75,000', 'katalyst-enquiries' ),
			'75k-plus' => __( '$75,000+', 'katalyst-enquiries' ),
			'not-sure' => __( 'Not decided yet', 'katalyst-enquiries' ),
		);
	}

	/**
	 * Return project timeline choices.
	 *
	 * @return array<string, string>
	 */
	public static function timeline_options(): array {
		return array(
			'asap'           => __( 'As soon as possible', 'katalyst-enquiries' ),
			'one-three'      => __( 'Within 1–3 months', 'katalyst-enquiries' ),
			'three-six'      => __( 'Within 3–6 months', 'katalyst-enquiries' ),
			'six-plus'       => __( 'More than 6 months away', 'katalyst-enquiries' ),
			'flexible'       => __( 'Flexible / exploring', 'katalyst-enquiries' ),
		);
	}

	/**
	 * Check the signed time the browser spent with the form.
	 */
	private function has_valid_completion_time(): bool {
		$started_raw = $this->post_string( 'katalyst_enquiry_started' );
		$signature   = $this->post_string( 'katalyst_enquiry_signature' );

		if ( ! ctype_digit( $started_raw ) ) {
			return false;
		}

		$started = (int) $started_raw;
		$age     = time() - $started;

		return hash_equals( $this->timestamp_signature( $started ), $signature )
			&& $age >= self::MIN_COMPLETION_SECONDS
			&& $age <= self::MAX_COMPLETION_SECONDS;
	}

	/**
	 * Validate a Turnstile token with Cloudflare.
	 *
	 * @return true|WP_Error
	 */
	private function verify_turnstile() {
		if ( ! $this->is_turnstile_configured() ) {
			return new WP_Error(
				'turnstile_unavailable',
				__( 'Spam protection is temporarily unavailable. Please try again later.', 'katalyst-enquiries' )
			);
		}

		$token = $this->post_string( 'cf-turnstile-response' );
		if ( '' === $token ) {
			return new WP_Error(
				'turnstile_missing',
				__( 'Complete the spam-protection check and try again.', 'katalyst-enquiries' )
			);
		}

		$request_body = array(
			'secret'          => $this->turnstile_secret_key(),
			'response'        => $token,
			'idempotency_key' => wp_generate_uuid4(),
		);

		$address = $this->client_address();
		if ( null !== $address ) {
			$request_body['remoteip'] = $address;
		}

		$response = wp_remote_post(
			self::TURNSTILE_VERIFY_URL,
			array(
				'body'        => $request_body,
				'data_format' => 'body',
				'timeout'     => 10,
			)
		);

		if ( is_wp_error( $response ) ) {
			return new WP_Error(
				'turnstile_unavailable',
				__( 'Spam protection could not be reached. Please try again shortly.', 'katalyst-enquiries' )
			);
		}

		if ( 200 !== wp_remote_retrieve_response_code( $response ) ) {
			return new WP_Error(
				'turnstile_unavailable',
				__( 'Spam protection returned an unexpected response. Please try again shortly.', 'katalyst-enquiries' )
			);
		}

		try {
			$result = json_decode( wp_remote_retrieve_body( $response ), true, 32, JSON_THROW_ON_ERROR );
		} catch ( \JsonException $exception ) {
			return new WP_Error(
				'turnstile_unavailable',
				__( 'Spam protection returned an invalid response. Please try again shortly.', 'katalyst-enquiries' )
			);
		}

		if ( ! is_array( $result ) || true !== ( $result['success'] ?? false ) ) {
			return new WP_Error(
				'turnstile_failed',
				__( 'The spam-protection check expired or failed. Complete it again and resubmit.', 'katalyst-enquiries' )
			);
		}

		if ( self::TURNSTILE_TEST_SITE_KEY === $this->turnstile_site_key() ) {
			return true;
		}

		$expected_hostname = wp_parse_url( home_url(), PHP_URL_HOST );
		if (
			! is_string( $expected_hostname )
			|| $expected_hostname !== ( $result['hostname'] ?? null )
			|| self::TURNSTILE_ACTION !== ( $result['action'] ?? null )
		) {
			return new WP_Error(
				'turnstile_context_mismatch',
				__( 'The spam-protection response did not match this form. Refresh the page and try again.', 'katalyst-enquiries' )
			);
		}

		return true;
	}

	/**
	 * Sign a form-render timestamp.
	 */
	private function timestamp_signature( int $timestamp ): string {
		return hash_hmac( 'sha256', (string) $timestamp, wp_salt( 'nonce' ) );
	}

	/**
	 * Create a privacy-preserving connection rate key.
	 */
	private function rate_limit_key( string $email ): string {
		$address = $this->client_address() ?? 'unknown';
		$hash    = hash_hmac( 'sha256', $address . "\n" . strtolower( $email ), wp_salt( 'auth' ) );

		return 'katalyst_enquiry_rate_' . substr( $hash, 0, 40 );
	}

	/**
	 * Return a validated direct client address without trusting proxy headers.
	 */
	private function client_address(): ?string {
		$address = (string) ( $_SERVER['REMOTE_ADDR'] ?? '' );

		return false !== filter_var( $address, FILTER_VALIDATE_IP ) ? $address : null;
	}

	/**
	 * Check whether both Turnstile keys are available.
	 */
	private function is_turnstile_configured(): bool {
		return '' !== $this->turnstile_site_key() && '' !== $this->turnstile_secret_key();
	}

	/**
	 * Return the public Turnstile site key.
	 */
	private function turnstile_site_key(): string {
		return defined( 'KATALYST_TURNSTILE_SITE_KEY' )
			? trim( (string) KATALYST_TURNSTILE_SITE_KEY )
			: '';
	}

	/**
	 * Return the private Turnstile secret key.
	 */
	private function turnstile_secret_key(): string {
		return defined( 'KATALYST_TURNSTILE_SECRET_KEY' )
			? trim( (string) KATALYST_TURNSTILE_SECRET_KEY )
			: '';
	}

	/**
	 * Create a deduplication key without storing form contents.
	 *
	 * @param array<string, string> $values Validated values.
	 */
	private function duplicate_key( array $values ): string {
		$fingerprint = strtolower( $values['email'] ) . "\n" . $values['message'];
		$hash        = hash_hmac( 'sha256', $fingerprint, wp_salt( 'auth' ) );

		return 'katalyst_enquiry_duplicate_' . substr( $hash, 0, 36 );
	}

	/**
	 * Redirect after a successful or duplicate submission.
	 */
	private function redirect_to_success(): never {
		$url = add_query_arg( 'enquiry', 'received', $this->safe_return_url() );
		wp_safe_redirect( $url . '#project-enquiry', 303 );
		exit;
	}

	/**
	 * Get and validate the submitted return URL.
	 */
	private function safe_return_url(): string {
		$fallback = home_url( '/contact/' );
		$url      = esc_url_raw( $this->post_string( 'katalyst_enquiry_return_url' ) );

		return wp_validate_redirect( $url, $fallback );
	}

	/**
	 * Build the form action without stale status parameters.
	 */
	private function form_action(): string {
		$url = is_singular() ? get_permalink() : home_url( '/contact/' );

		return remove_query_arg( 'enquiry', $url ?: home_url( '/contact/' ) );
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
	private function get_string( string $key ): string {
		$value = $_GET[ $key ] ?? '';

		return is_string( $value ) ? wp_unslash( $value ) : '';
	}

	/**
	 * Return a previously submitted field value.
	 */
	private function value( string $key ): string {
		return $this->values[ $key ] ?? '';
	}
}
