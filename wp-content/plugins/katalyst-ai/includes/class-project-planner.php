<?php
/**
 * Public guided project planner.
 *
 * @package KatalystAI
 */

declare(strict_types=1);

namespace Katalyst\AI;

use JsonException;
use Katalyst\Enquiries\Enquiry_Form;
use WP_Error;
use WP_REST_Request;
use WP_REST_Response;
use WP_REST_Server;

final class Project_Planner {
	private const SHORTCODE = 'katalyst_project_planner';
	private const REST_NAMESPACE = 'katalyst-ai/v1';
	private const TURNSTILE_ACTION = 'project_planner';
	private const TURNSTILE_VERIFY_URL = 'https://challenges.cloudflare.com/turnstile/v0/siteverify';
	private const TURNSTILE_TEST_SITE_KEY = '1x00000000000000000000AA';
	private const MAX_PLANS = 3;
	private const RATE_WINDOW = HOUR_IN_SECONDS;
	private const LOCK_TIMEOUT = 2 * MINUTE_IN_SECONDS;

	private bool $assets_enqueued = false;

	public function __construct( private readonly Cloudflare_Client $client ) {}

	/**
	 * Register the planner shortcode, assets, REST API, and privacy wording.
	 */
	public function register(): void {
		add_shortcode( self::SHORTCODE, array( $this, 'render' ) );
		add_action( 'wp_enqueue_scripts', array( $this, 'maybe_enqueue_assets' ) );
		add_action( 'rest_api_init', array( $this, 'register_routes' ) );
		add_action( 'admin_init', array( $this, 'add_privacy_policy_content' ) );
	}

	/**
	 * Register the public generation endpoint.
	 */
	public function register_routes(): void {
		register_rest_route(
			self::REST_NAMESPACE,
			'/plan',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => array( $this, 'generate_plan' ),
				'permission_callback' => '__return_true',
			)
		);
	}

	/**
	 * Load planner assets before wp_head when the current page contains the shortcode.
	 */
	public function maybe_enqueue_assets(): void {
		if ( ! is_singular() ) {
			return;
		}

		$post = get_queried_object();

		if ( $post instanceof \WP_Post && has_shortcode( $post->post_content, self::SHORTCODE ) ) {
			$this->enqueue_assets();
		}
	}

	/**
	 * Render the guided planner and the existing enquiry form.
	 */
	public function render(): string {
		if (
			! $this->client->is_configured()
			|| ! $this->is_turnstile_configured()
			|| ! class_exists( Enquiry_Form::class )
		) {
			return sprintf(
				'<section class="katalyst-project-planner katalyst-project-planner--unavailable"><h2>%1$s</h2><p>%2$s</p><a href="%3$s">%4$s</a></section>',
				esc_html__( 'The project planner is temporarily unavailable.', 'katalyst-ai' ),
				esc_html__( 'You can still tell us about your project using the standard enquiry form.', 'katalyst-ai' ),
				esc_url( home_url( '/contact/' ) ),
				esc_html__( 'Start a project', 'katalyst-ai' )
			);
		}

		$this->enqueue_assets();

		$services  = Enquiry_Form::service_options();
		$budgets   = Enquiry_Form::budget_options();
		$timelines = Enquiry_Form::timeline_options();
		$submitted = 'received' === sanitize_key( $this->query_string( 'enquiry' ) );

		ob_start();
		?>
		<section
			class="katalyst-project-planner"
			data-project-planner
			data-endpoint="<?php echo esc_url( rest_url( self::REST_NAMESPACE . '/plan' ) ); ?>"
			data-submitted="<?php echo $submitted ? 'true' : 'false'; ?>"
		>
			<div class="katalyst-project-planner__intro">
				<p class="katalyst-project-planner__eyebrow"><?php esc_html_e( 'Shape your idea', 'katalyst-ai' ); ?></p>
				<h2><?php esc_html_e( 'Turn what you know into a clearer project brief.', 'katalyst-ai' ); ?></h2>
				<p>
					<?php esc_html_e( 'Answer a few focused questions. The planner will organise your answers into a brief you can review before choosing whether to send it to Katalyst.', 'katalyst-ai' ); ?>
				</p>
			</div>

			<div class="katalyst-project-planner__workspace">
				<?php if ( ! $submitted ) : ?>
					<div class="katalyst-project-planner__questions" data-planner-questions-panel>
						<div class="katalyst-project-planner__progress" aria-live="polite">
							<p>
								<?php
								printf(
									/* translators: 1: current step, 2: total steps. */
									esc_html__( 'Step %1$s of %2$s', 'katalyst-ai' ),
									'<span data-step-current>1</span>',
									'<span data-step-total>5</span>'
								);
								?>
							</p>
							<div class="katalyst-project-planner__progress-track" aria-hidden="true">
								<span data-progress-bar></span>
							</div>
						</div>

						<div class="katalyst-project-planner__error" data-planner-error role="alert" tabindex="-1" hidden></div>

						<form data-planner-form novalidate>
							<fieldset data-planner-step>
								<legend tabindex="-1"><?php esc_html_e( 'What are you planning?', 'katalyst-ai' ); ?></legend>
								<p class="katalyst-project-planner__step-copy">
									<?php esc_html_e( 'Start with the type of work and the main problem the project should solve.', 'katalyst-ai' ); ?>
								</p>
								<?php $this->render_select( 'projectType', __( 'Type of project', 'katalyst-ai' ), $services ); ?>
								<?php
								$this->render_textarea(
									'challenge',
									__( 'What challenge or opportunity are you addressing?', 'katalyst-ai' ),
									__( 'Describe what is not working, what has changed, or why this project matters now.', 'katalyst-ai' ),
									20,
									1200,
									true
								);
								?>
							</fieldset>

							<fieldset data-planner-step hidden>
								<legend tabindex="-1"><?php esc_html_e( 'Who is it for?', 'katalyst-ai' ); ?></legend>
								<p class="katalyst-project-planner__step-copy">
									<?php esc_html_e( 'Help the planner understand the people affected and the system you already have.', 'katalyst-ai' ); ?>
								</p>
								<?php
								$this->render_textarea(
									'audience',
									__( 'Who are the main users or customers?', 'katalyst-ai' ),
									__( 'Include the people who use, buy, manage, or depend on the result.', 'katalyst-ai' ),
									10,
									800,
									true
								);
								$this->render_textarea(
									'existingSetup',
									__( 'What do you use today?', 'katalyst-ai' ),
									__( 'Mention the current website, tools, process, or workaround. Leave blank if this is completely new.', 'katalyst-ai' ),
									0,
									1000,
									false
								);
								?>
							</fieldset>

							<fieldset data-planner-step hidden>
								<legend tabindex="-1"><?php esc_html_e( 'What would success look like?', 'katalyst-ai' ); ?></legend>
								<p class="katalyst-project-planner__step-copy">
									<?php esc_html_e( 'Focus on outcomes first, then note the capabilities that may support them.', 'katalyst-ai' ); ?>
								</p>
								<?php
								$this->render_textarea(
									'outcomes',
									__( 'What should improve when the project succeeds?', 'katalyst-ai' ),
									__( 'Describe useful business or user outcomes rather than only deliverables.', 'katalyst-ai' ),
									10,
									1000,
									true
								);
								$this->render_textarea(
									'features',
									__( 'Which capabilities or requirements matter?', 'katalyst-ai' ),
									__( 'List known integrations, content needs, workflows, features, or technical requirements.', 'katalyst-ai' ),
									0,
									1200,
									false
								);
								?>
							</fieldset>

							<fieldset data-planner-step hidden>
								<legend tabindex="-1"><?php esc_html_e( 'What boundaries should shape the plan?', 'katalyst-ai' ); ?></legend>
								<p class="katalyst-project-planner__step-copy">
									<?php esc_html_e( 'A realistic starting point includes timing, investment, and important constraints.', 'katalyst-ai' ); ?>
								</p>
								<div class="katalyst-project-planner__columns">
									<?php $this->render_select( 'budget', __( 'Approximate budget (USD)', 'katalyst-ai' ), $budgets ); ?>
									<?php $this->render_select( 'timeline', __( 'Preferred timeline', 'katalyst-ai' ), $timelines ); ?>
								</div>
								<?php
								$this->render_textarea(
									'constraints',
									__( 'What must the project preserve or work around?', 'katalyst-ai' ),
									__( 'For example: existing business processes, compliance, internal skills, integrations, or launch dates.', 'katalyst-ai' ),
									0,
									1000,
									false
								);
								?>
							</fieldset>

							<fieldset data-planner-step hidden>
								<legend tabindex="-1"><?php esc_html_e( 'Review your planning inputs', 'katalyst-ai' ); ?></legend>
								<p class="katalyst-project-planner__step-copy">
									<?php esc_html_e( 'Check the summary below before asking Cloudflare Workers AI to organise it into a project brief.', 'katalyst-ai' ); ?>
								</p>
								<dl class="katalyst-project-planner__review" data-planner-review></dl>
								<p class="katalyst-project-planner__privacy">
									<?php esc_html_e( 'Do not include passwords, financial account details, health information, or other confidential personal data. These planning answers are sent to Cloudflare for generation but are not stored by WordPress unless you later submit the enquiry.', 'katalyst-ai' ); ?>
								</p>
								<div class="katalyst-project-planner__turnstile">
									<div
										class="cf-turnstile"
										data-planner-turnstile
										data-sitekey="<?php echo esc_attr( $this->turnstile_site_key() ); ?>"
										data-action="<?php echo esc_attr( self::TURNSTILE_ACTION ); ?>"
										data-theme="light"
									></div>
								</div>
								<div class="katalyst-project-planner__honeypot" aria-hidden="true">
									<label for="katalyst-planner-website"><?php esc_html_e( 'Leave this field empty', 'katalyst-ai' ); ?></label>
									<input id="katalyst-planner-website" name="website" type="text" value="" tabindex="-1" autocomplete="off">
								</div>
							</fieldset>

							<div class="katalyst-project-planner__navigation">
								<button type="button" class="katalyst-project-planner__button katalyst-project-planner__button--secondary" data-planner-back hidden>
									<?php esc_html_e( 'Back', 'katalyst-ai' ); ?>
								</button>
								<button type="button" class="katalyst-project-planner__button" data-planner-next>
									<?php esc_html_e( 'Continue', 'katalyst-ai' ); ?>
								</button>
								<button type="submit" class="katalyst-project-planner__button" data-planner-generate hidden>
									<span data-generate-label><?php esc_html_e( 'Create my project brief', 'katalyst-ai' ); ?></span>
									<span data-generating-label hidden><?php esc_html_e( 'Creating your brief…', 'katalyst-ai' ); ?></span>
								</button>
							</div>
						</form>
					</div>
				<?php endif; ?>

				<div class="katalyst-project-planner__result" data-planner-result <?php echo $submitted ? '' : 'hidden'; ?>>
					<?php if ( ! $submitted ) : ?>
						<div data-generated-plan hidden>
							<p class="katalyst-project-planner__eyebrow"><?php esc_html_e( 'Your first project brief', 'katalyst-ai' ); ?></p>
							<h2 tabindex="-1"><?php esc_html_e( 'A clearer starting point for the conversation.', 'katalyst-ai' ); ?></h2>
							<p class="katalyst-project-planner__summary" data-plan-summary></p>
							<div class="katalyst-project-planner__plan-grid">
								<?php $this->render_plan_list( 'goals', __( 'Goals', 'katalyst-ai' ) ); ?>
								<?php $this->render_plan_list( 'recommendedApproach', __( 'Recommended approach', 'katalyst-ai' ) ); ?>
								<?php $this->render_plan_list( 'priorities', __( 'Priorities', 'katalyst-ai' ) ); ?>
								<?php $this->render_plan_list( 'considerations', __( 'Considerations', 'katalyst-ai' ) ); ?>
								<?php $this->render_plan_list( 'nextSteps', __( 'Suggested next steps', 'katalyst-ai' ) ); ?>
								<?php $this->render_plan_list( 'assumptions', __( 'Assumptions to verify', 'katalyst-ai' ) ); ?>
							</div>
							<p class="katalyst-project-planner__disclaimer">
								<?php esc_html_e( 'This AI-generated brief is a planning aid, not a quotation, delivery commitment, or professional advice. Katalyst will validate scope, feasibility, timing, and cost with you.', 'katalyst-ai' ); ?>
							</p>
							<button type="button" class="katalyst-project-planner__text-button" data-planner-revise>
								<?php esc_html_e( 'Change my answers and regenerate', 'katalyst-ai' ); ?>
							</button>
						</div>
					<?php endif; ?>

					<div class="katalyst-project-planner__enquiry" data-planner-enquiry>
						<?php if ( ! $submitted ) : ?>
							<div class="katalyst-project-planner__enquiry-intro">
								<h2><?php esc_html_e( 'Send the brief to Katalyst', 'katalyst-ai' ); ?></h2>
								<p><?php esc_html_e( 'Review and edit the project details, add your contact information, then choose whether to submit the enquiry.', 'katalyst-ai' ); ?></p>
							</div>
						<?php endif; ?>
						<?php echo do_shortcode( '[katalyst_project_form variant="planner"]' ); ?>
					</div>
				</div>
			</div>

			<noscript>
				<p class="katalyst-project-planner__noscript">
					<?php
					printf(
						wp_kses(
							/* translators: %s: contact page URL. */
							__( 'The guided planner requires JavaScript. You can still <a href="%s">send a standard project enquiry</a>.', 'katalyst-ai' ),
							array( 'a' => array( 'href' => true ) )
						),
						esc_url( home_url( '/contact/' ) )
					);
					?>
				</p>
			</noscript>
		</section>
		<?php

		return (string) ob_get_clean();
	}

	/**
	 * Verify public answers, Turnstile, and rate limits before requesting a brief.
	 */
	public function generate_plan( WP_REST_Request $request ): WP_REST_Response|WP_Error {
		if ( ! $this->client->is_configured() || ! $this->is_turnstile_configured() ) {
			return new WP_Error(
				'katalyst_planner_unavailable',
				__( 'The project planner is temporarily unavailable.', 'katalyst-ai' ),
				array( 'status' => 503 )
			);
		}

		if ( '' !== trim( $this->request_string( $request, 'website' ) ) ) {
			return new WP_Error(
				'katalyst_planner_invalid_request',
				__( 'The planning request could not be accepted.', 'katalyst-ai' ),
				array( 'status' => 422 )
			);
		}

		$answers = $this->validated_answers( $request );

		if ( is_wp_error( $answers ) ) {
			return $answers;
		}

		$lock = $this->acquire_request_lock();

		if ( is_wp_error( $lock ) ) {
			return $lock;
		}

		try {
			$turnstile = $this->verify_turnstile(
				$this->request_string( $request, 'turnstileToken' )
			);

			if ( is_wp_error( $turnstile ) ) {
				return $turnstile;
			}

			$rate_limit = $this->consume_rate_limit();

			if ( is_wp_error( $rate_limit ) ) {
				return $rate_limit;
			}

			$result = $this->client->plan( $answers );
		} finally {
			$this->release_request_lock();
		}

		if ( is_wp_error( $result ) ) {
			return $result;
		}

		$plan = $this->sanitize_plan( $result['plan'] );

		if ( is_wp_error( $plan ) ) {
			return $plan;
		}

		$response = new WP_REST_Response(
			array(
				'plan'      => $plan,
				'requestId' => isset( $result['requestId'] ) && is_string( $result['requestId'] )
					? sanitize_text_field( $result['requestId'] )
					: null,
			)
		);
		$response->header( 'Cache-Control', 'no-store' );

		return $response;
	}

	/**
	 * Add transparent data-processing wording to WordPress privacy guidance.
	 */
	public function add_privacy_policy_content(): void {
		if ( ! function_exists( 'wp_add_privacy_policy_content' ) ) {
			return;
		}

		wp_add_privacy_policy_content(
			__( 'Katalyst AI project planner', 'katalyst-ai' ),
			wp_kses_post(
				'<p>' .
				__( 'When someone asks the project planner to create a brief, their project type, challenge, audience, desired outcomes, current setup, requirements, budget range, timeline and constraints are sent to Cloudflare Workers AI for generation. Contact details are collected only after the brief is generated and are not sent to the AI model. Planning answers are not stored by WordPress unless the visitor chooses to submit the resulting project enquiry. Cloudflare Turnstile processes browser and interaction signals to protect both generation and submission from abuse.', 'katalyst-ai' ) .
				'</p>'
			)
		);
	}

	/**
	 * Validate and label all planning answers.
	 *
	 * @return array<string, string>|WP_Error
	 */
	private function validated_answers( WP_REST_Request $request ): array|WP_Error {
		if ( ! class_exists( Enquiry_Form::class ) ) {
			return new WP_Error(
				'katalyst_planner_enquiries_missing',
				__( 'The project enquiry service is unavailable.', 'katalyst-ai' ),
				array( 'status' => 503 )
			);
		}

		$services  = Enquiry_Form::service_options();
		$budgets   = Enquiry_Form::budget_options();
		$timelines = Enquiry_Form::timeline_options();
		$service   = sanitize_key( $this->request_string( $request, 'projectType' ) );
		$budget    = sanitize_key( $this->request_string( $request, 'budget' ) );
		$timeline  = sanitize_key( $this->request_string( $request, 'timeline' ) );

		if ( ! isset( $services[ $service ], $budgets[ $budget ], $timelines[ $timeline ] ) ) {
			return $this->validation_error( __( 'Choose valid project, budget, and timeline options.', 'katalyst-ai' ) );
		}

		$fields = array(
			'challenge'     => array( 20, 1200, __( 'Describe the challenge using 20 to 1,200 characters.', 'katalyst-ai' ) ),
			'audience'      => array( 10, 800, __( 'Describe the audience using 10 to 800 characters.', 'katalyst-ai' ) ),
			'outcomes'      => array( 10, 1000, __( 'Describe the outcomes using 10 to 1,000 characters.', 'katalyst-ai' ) ),
			'existingSetup' => array( 0, 1000, __( 'Keep the current setup under 1,000 characters.', 'katalyst-ai' ) ),
			'features'      => array( 0, 1200, __( 'Keep the requirements under 1,200 characters.', 'katalyst-ai' ) ),
			'constraints'   => array( 0, 1000, __( 'Keep the constraints under 1,000 characters.', 'katalyst-ai' ) ),
		);
		$answers = array(
			'projectType' => $services[ $service ],
			'budget'      => $budgets[ $budget ],
			'timeline'    => $timelines[ $timeline ],
		);

		foreach ( $fields as $key => [ $minimum, $maximum, $message ] ) {
			$value  = sanitize_textarea_field( $this->request_string( $request, $key ) );
			$length = $this->length( $value );

			if ( $length < $minimum || $length > $maximum ) {
				return $this->validation_error( $message );
			}

			$answers[ $key ] = $value;
		}

		return $answers;
	}

	/**
	 * Validate the structured plan again before returning it to a browser.
	 *
	 * @param array<string, mixed> $plan Worker plan.
	 * @return array<string, string|array<int, string>>|WP_Error
	 */
	private function sanitize_plan( array $plan ): array|WP_Error {
		$summary = isset( $plan['summary'] ) && is_string( $plan['summary'] )
			? sanitize_textarea_field( $plan['summary'] )
			: '';

		if ( '' === $summary || $this->length( $summary ) > 600 ) {
			return $this->invalid_plan_error();
		}

		$sanitized = array( 'summary' => $summary );

		foreach (
			array(
				'goals',
				'recommendedApproach',
				'priorities',
				'considerations',
				'nextSteps',
				'assumptions',
			) as $key
		) {
			$items       = $plan[ $key ] ?? null;
			$allow_empty = 'assumptions' === $key;

			if ( ! is_array( $items ) || count( $items ) > 4 || ( ! $allow_empty && ! $items ) ) {
				return $this->invalid_plan_error();
			}

			$sanitized[ $key ] = array();

			foreach ( $items as $item ) {
				if ( ! is_string( $item ) ) {
					return $this->invalid_plan_error();
				}

				$item = sanitize_textarea_field( $item );

				if ( '' === $item || $this->length( $item ) > 240 ) {
					return $this->invalid_plan_error();
				}

				$sanitized[ $key ][] = $item;
			}
		}

		return $sanitized;
	}

	/**
	 * Verify the one-time Turnstile token for project generation.
	 */
	private function verify_turnstile( string $token ): true|WP_Error {
		if ( '' === $token || strlen( $token ) > 2048 ) {
			return new WP_Error(
				'katalyst_planner_turnstile_missing',
				__( 'Complete the spam-protection check and try again.', 'katalyst-ai' ),
				array( 'status' => 422 )
			);
		}

		$body = array(
			'secret'          => $this->turnstile_secret_key(),
			'response'        => $token,
			'idempotency_key' => wp_generate_uuid4(),
		);
		$address = $this->client_address();

		if ( null !== $address ) {
			$body['remoteip'] = $address;
		}

		$response = wp_remote_post(
			self::TURNSTILE_VERIFY_URL,
			array(
				'body'        => $body,
				'data_format' => 'body',
				'timeout'     => 10,
			)
		);

		if ( is_wp_error( $response ) || 200 !== wp_remote_retrieve_response_code( $response ) ) {
			return new WP_Error(
				'katalyst_planner_turnstile_unavailable',
				__( 'Spam protection could not be reached. Try again shortly.', 'katalyst-ai' ),
				array( 'status' => 503 )
			);
		}

		try {
			$result = json_decode( wp_remote_retrieve_body( $response ), true, 32, JSON_THROW_ON_ERROR );
		} catch ( JsonException $exception ) {
			return new WP_Error(
				'katalyst_planner_turnstile_unavailable',
				__( 'Spam protection returned an invalid response. Try again shortly.', 'katalyst-ai' ),
				array( 'status' => 503 )
			);
		}

		if ( ! is_array( $result ) || true !== ( $result['success'] ?? false ) ) {
			return new WP_Error(
				'katalyst_planner_turnstile_failed',
				__( 'The spam-protection check expired or failed. Complete it again.', 'katalyst-ai' ),
				array( 'status' => 422 )
			);
		}

		if ( self::TURNSTILE_TEST_SITE_KEY === $this->turnstile_site_key() ) {
			return true;
		}

		$hostname = wp_parse_url( home_url(), PHP_URL_HOST );

		if (
			! is_string( $hostname )
			|| $hostname !== ( $result['hostname'] ?? null )
			|| self::TURNSTILE_ACTION !== ( $result['action'] ?? null )
		) {
			return new WP_Error(
				'katalyst_planner_turnstile_mismatch',
				__( 'The spam-protection response did not match this planner. Refresh and try again.', 'katalyst-ai' ),
				array( 'status' => 422 )
			);
		}

		return true;
	}

	/**
	 * Consume a privacy-preserving connection rate allowance.
	 */
	private function consume_rate_limit(): true|WP_Error {
		$key   = $this->rate_key();
		$count = (int) get_transient( $key );

		if ( $count >= self::MAX_PLANS ) {
			return new WP_Error(
				'katalyst_planner_rate_limited',
				__( 'This connection has created several briefs recently. Try again in about an hour.', 'katalyst-ai' ),
				array( 'status' => 429 )
			);
		}

		set_transient( $key, $count + 1, self::RATE_WINDOW );

		return true;
	}

	/**
	 * Serialize generation per connection to prevent rate-limit races.
	 */
	private function acquire_request_lock(): true|WP_Error {
		$key = $this->lock_key();

		if ( add_option( $key, time(), '', false ) ) {
			return true;
		}

		$created_at = (int) get_option( $key, 0 );

		if ( $created_at > 0 && time() - $created_at > self::LOCK_TIMEOUT ) {
			delete_option( $key );

			if ( add_option( $key, time(), '', false ) ) {
				return true;
			}
		}

		return new WP_Error(
			'katalyst_planner_request_in_progress',
			__( 'Another brief is already being created from this connection. Wait for it to finish.', 'katalyst-ai' ),
			array( 'status' => 429 )
		);
	}

	/**
	 * Remove the current connection lock.
	 */
	private function release_request_lock(): void {
		delete_option( $this->lock_key() );
	}

	/**
	 * Return the public asset handles once per request.
	 */
	private function enqueue_assets(): void {
		if ( $this->assets_enqueued ) {
			return;
		}

		$script_path = KATALYST_AI_PATH . 'assets/project-planner.js';
		$style_path  = KATALYST_AI_PATH . 'assets/project-planner.css';

		wp_enqueue_style(
			'katalyst-ai-project-planner',
			KATALYST_AI_URL . 'assets/project-planner.css',
			array(),
			(string) filemtime( $style_path )
		);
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
		wp_enqueue_script(
			'katalyst-ai-project-planner',
			KATALYST_AI_URL . 'assets/project-planner.js',
			array( 'cloudflare-turnstile' ),
			(string) filemtime( $script_path ),
			array(
				'in_footer' => true,
				'strategy'  => 'defer',
			)
		);

		$this->assets_enqueued = true;
	}

	/**
	 * Render a labelled required select field.
	 *
	 * @param array<string, string> $options Allowed values.
	 */
	private function render_select( string $name, string $label, array $options ): void {
		$id = 'katalyst-planner-' . sanitize_html_class( $name );
		?>
		<div class="katalyst-project-planner__field">
			<label for="<?php echo esc_attr( $id ); ?>"><?php echo esc_html( $label ); ?></label>
			<select id="<?php echo esc_attr( $id ); ?>" name="<?php echo esc_attr( $name ); ?>" required>
				<option value=""><?php esc_html_e( 'Select an option', 'katalyst-ai' ); ?></option>
				<?php foreach ( $options as $value => $option_label ) : ?>
					<option value="<?php echo esc_attr( $value ); ?>"><?php echo esc_html( $option_label ); ?></option>
				<?php endforeach; ?>
			</select>
		</div>
		<?php
	}

	/**
	 * Render a bounded planning textarea.
	 */
	private function render_textarea(
		string $name,
		string $label,
		string $help,
		int $minimum,
		int $maximum,
		bool $required
	): void {
		$id      = 'katalyst-planner-' . sanitize_html_class( $name );
		$help_id = $id . '-help';
		?>
		<div class="katalyst-project-planner__field">
			<label for="<?php echo esc_attr( $id ); ?>"><?php echo esc_html( $label ); ?></label>
			<p id="<?php echo esc_attr( $help_id ); ?>"><?php echo esc_html( $help ); ?></p>
			<textarea
				id="<?php echo esc_attr( $id ); ?>"
				name="<?php echo esc_attr( $name ); ?>"
				rows="6"
				maxlength="<?php echo esc_attr( (string) $maximum ); ?>"
				aria-describedby="<?php echo esc_attr( $help_id ); ?>"
				<?php echo $required ? 'required' : ''; ?>
				<?php echo $minimum > 0 ? 'minlength="' . esc_attr( (string) $minimum ) . '"' : ''; ?>
			></textarea>
		</div>
		<?php
	}

	/**
	 * Render an empty structured plan list for safe client-side text insertion.
	 */
	private function render_plan_list( string $key, string $title ): void {
		?>
		<section class="katalyst-project-planner__plan-card" data-plan-section="<?php echo esc_attr( $key ); ?>">
			<h3><?php echo esc_html( $title ); ?></h3>
			<ul data-plan-list="<?php echo esc_attr( $key ); ?>"></ul>
		</section>
		<?php
	}

	/**
	 * Return a REST string parameter.
	 */
	private function request_string( WP_REST_Request $request, string $key ): string {
		$value = $request->get_param( $key );

		return is_string( $value ) ? $value : '';
	}

	/**
	 * Return a query string scalar.
	 */
	private function query_string( string $key ): string {
		$value = $_GET[ $key ] ?? '';

		return is_string( $value ) ? wp_unslash( $value ) : '';
	}

	/**
	 * Return a multibyte-safe string length.
	 */
	private function length( string $value ): int {
		return function_exists( 'mb_strlen' ) ? mb_strlen( $value ) : strlen( $value );
	}

	/**
	 * Return a standard validation error.
	 */
	private function validation_error( string $message ): WP_Error {
		return new WP_Error(
			'katalyst_planner_invalid_answers',
			$message,
			array( 'status' => 422 )
		);
	}

	/**
	 * Return an invalid structured-response error.
	 */
	private function invalid_plan_error(): WP_Error {
		return new WP_Error(
			'katalyst_planner_invalid_plan',
			__( 'The project planner returned an invalid brief. Try again.', 'katalyst-ai' ),
			array( 'status' => 502 )
		);
	}

	/**
	 * Create a privacy-preserving connection fingerprint.
	 */
	private function connection_hash(): string {
		$address = $this->client_address() ?? 'unknown';

		return substr( hash_hmac( 'sha256', $address, wp_salt( 'auth' ) ), 0, 40 );
	}

	/**
	 * Return the request-rate transient key.
	 */
	private function rate_key(): string {
		return 'katalyst_planner_rate_' . $this->connection_hash();
	}

	/**
	 * Return the request lock option key.
	 */
	private function lock_key(): string {
		return 'katalyst_planner_lock_' . $this->connection_hash();
	}

	/**
	 * Return the direct validated client address without trusting proxy headers.
	 */
	private function client_address(): ?string {
		$address = (string) ( $_SERVER['REMOTE_ADDR'] ?? '' );

		return false !== filter_var( $address, FILTER_VALIDATE_IP ) ? $address : null;
	}

	/**
	 * Check whether both Turnstile values are configured.
	 */
	private function is_turnstile_configured(): bool {
		return '' !== $this->turnstile_site_key() && '' !== $this->turnstile_secret_key();
	}

	/**
	 * Return the public Turnstile site key.
	 */
	private function turnstile_site_key(): string {
		$environment_key = getenv( 'TURNSTILE_SITE_KEY' );

		return defined( 'KATALYST_TURNSTILE_SITE_KEY' )
			? trim( (string) KATALYST_TURNSTILE_SITE_KEY )
			: ( is_string( $environment_key ) ? trim( $environment_key ) : '' );
	}

	/**
	 * Return the private Turnstile verification key.
	 */
	private function turnstile_secret_key(): string {
		$environment_key = getenv( 'TURNSTILE_SECRET_KEY' );

		return defined( 'KATALYST_TURNSTILE_SECRET_KEY' )
			? trim( (string) KATALYST_TURNSTILE_SECRET_KEY )
			: ( is_string( $environment_key ) ? trim( $environment_key ) : '' );
	}
}
