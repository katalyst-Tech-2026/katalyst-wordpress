<?php
/**
 * Private editor REST API.
 *
 * @package KatalystAI
 */

declare(strict_types=1);

namespace Katalyst\AI;

use WP_Error;
use WP_REST_Request;
use WP_REST_Response;
use WP_REST_Server;

final class REST_Controller {
	private const NAMESPACE = 'katalyst-ai/v1';
	private const MAX_REQUESTS = 12;
	private const RATE_WINDOW = 10 * MINUTE_IN_SECONDS;
	private const LOCK_TIMEOUT = 2 * MINUTE_IN_SECONDS;
	private const MAX_TITLE_LENGTH = 300;
	private const MAX_INSTRUCTIONS_LENGTH = 4000;
	private const MAX_CONTENT_LENGTH = 30000;
	private const ACTIONS = array( 'draft', 'outline', 'improve' );

	public function __construct( private readonly Cloudflare_Client $client ) {}

	/**
	 * Register the authenticated editor endpoint.
	 */
	public function register(): void {
		add_action( 'rest_api_init', array( $this, 'register_routes' ) );
	}

	/**
	 * Register REST routes.
	 */
	public function register_routes(): void {
		register_rest_route(
			self::NAMESPACE,
			'/write',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => array( $this, 'write' ),
				'permission_callback' => array( $this, 'can_write' ),
			)
		);
	}

	/**
	 * Restrict requests to users who can edit the current post.
	 */
	public function can_write( WP_REST_Request $request ): bool|WP_Error {
		$post_id = absint( $request->get_param( 'postId' ) );

		if ( $post_id ) {
			return current_user_can( 'edit_post', $post_id )
				? true
				: new WP_Error(
					'katalyst_ai_forbidden',
					__( 'You cannot use the writing assistant for this post.', 'katalyst-ai' ),
					array( 'status' => 403 )
				);
		}

		return current_user_can( 'edit_posts' )
			? true
			: new WP_Error(
				'katalyst_ai_forbidden',
				__( 'You cannot use the writing assistant.', 'katalyst-ai' ),
				array( 'status' => 403 )
			);
	}

	/**
	 * Generate an editorial suggestion without modifying the post.
	 */
	public function write( WP_REST_Request $request ): WP_REST_Response|WP_Error {
		if ( ! $this->client->is_configured() ) {
			return new WP_Error(
				'katalyst_ai_not_configured',
				__( 'The writing assistant has not been configured on this site.', 'katalyst-ai' ),
				array( 'status' => 503 )
			);
		}

		$action = sanitize_key( $this->string_param( $request, 'action' ) );

		if ( ! in_array( $action, self::ACTIONS, true ) ) {
			return new WP_Error(
				'katalyst_ai_invalid_action',
				__( 'Choose a supported writing action.', 'katalyst-ai' ),
				array( 'status' => 422 )
			);
		}

		$title        = sanitize_text_field( $this->string_param( $request, 'title' ) );
		$instructions = sanitize_textarea_field( $this->string_param( $request, 'instructions' ) );
		$content      = html_entity_decode(
			wp_strip_all_tags(
				strip_shortcodes( $this->string_param( $request, 'content' ) ),
				true
			),
			ENT_QUOTES | ENT_HTML5,
			get_bloginfo( 'charset' ) ?: 'UTF-8'
		);

		if ( $this->length( $title ) > self::MAX_TITLE_LENGTH ) {
			return $this->validation_error( __( 'The post title is too long.', 'katalyst-ai' ) );
		}

		if ( $this->length( $instructions ) > self::MAX_INSTRUCTIONS_LENGTH ) {
			return $this->validation_error( __( 'The writing instructions are too long.', 'katalyst-ai' ) );
		}

		if ( $this->length( $content ) > self::MAX_CONTENT_LENGTH ) {
			return $this->validation_error(
				__( 'The current draft is too long for one writing request.', 'katalyst-ai' )
			);
		}

		if ( '' === trim( $title ) && '' === trim( $instructions ) && '' === trim( $content ) ) {
			return $this->validation_error(
				__( 'Add a title, instructions, or some draft content first.', 'katalyst-ai' )
			);
		}

		if ( 'improve' === $action && '' === trim( $content ) ) {
			return $this->validation_error(
				__( 'Add draft content before asking the assistant to improve it.', 'katalyst-ai' )
			);
		}

		$lock = $this->acquire_request_lock();

		if ( is_wp_error( $lock ) ) {
			return $lock;
		}

		$post_type = sanitize_key( $this->string_param( $request, 'postType' ) );

		if ( ! post_type_exists( $post_type ) ) {
			$post_type = 'post';
		}

		try {
			$rate_limit = $this->consume_rate_limit();

			if ( is_wp_error( $rate_limit ) ) {
				return $rate_limit;
			}

			$result = $this->client->generate(
				array(
					'action'          => $action,
					'title'           => $title,
					'instructions'    => $instructions,
					'content'         => $content,
					'siteName'        => sanitize_text_field( get_bloginfo( 'name' ) ),
					'siteDescription' => sanitize_text_field( get_bloginfo( 'description' ) ),
					'locale'          => determine_locale(),
					'postType'        => $post_type,
				)
			);
		} finally {
			$this->release_request_lock();
		}

		if ( is_wp_error( $result ) ) {
			return $result;
		}

		$html = preg_replace( '/<!--(?:.|[\r\n])*?-->/', '', (string) $result['html'] );

		if ( ! is_string( $html ) ) {
			return new WP_Error(
				'katalyst_ai_invalid_suggestion',
				__( 'The writing assistant returned invalid content.', 'katalyst-ai' ),
				array( 'status' => 502 )
			);
		}

		$html = trim( wp_kses( $html, $this->allowed_html() ) );

		if ( '' === $html ) {
			return new WP_Error(
				'katalyst_ai_empty_suggestion',
				__( 'The writing assistant did not return usable content.', 'katalyst-ai' ),
				array( 'status' => 502 )
			);
		}

		$response = new WP_REST_Response(
			array(
				'html'      => $html,
				'requestId' => isset( $result['requestId'] ) && is_string( $result['requestId'] )
					? sanitize_text_field( $result['requestId'] )
					: null,
				'usage'     => $this->sanitize_usage( $result['usage'] ?? null ),
			)
		);
		$response->header( 'Cache-Control', 'no-store' );

		return $response;
	}

	/**
	 * Return a string request parameter or an empty value.
	 */
	private function string_param( WP_REST_Request $request, string $key ): string {
		$value = $request->get_param( $key );

		return is_string( $value ) ? $value : '';
	}

	/**
	 * Return a multibyte-safe string length.
	 */
	private function length( string $value ): int {
		return function_exists( 'mb_strlen' ) ? mb_strlen( $value ) : strlen( $value );
	}

	/**
	 * Return a consistent request validation error.
	 */
	private function validation_error( string $message ): WP_Error {
		return new WP_Error(
			'katalyst_ai_invalid_request',
			$message,
			array( 'status' => 422 )
		);
	}

	/**
	 * Enforce a small per-user cost and abuse boundary.
	 */
	private function consume_rate_limit(): true|WP_Error {
		$user_id = get_current_user_id();
		$key     = 'katalyst_ai_rate_' . $user_id;
		$count   = (int) get_transient( $key );

		if ( $count >= self::MAX_REQUESTS ) {
			return new WP_Error(
				'katalyst_ai_rate_limited',
				__( 'The writing assistant request limit was reached. Try again in a few minutes.', 'katalyst-ai' ),
				array( 'status' => 429 )
			);
		}

		set_transient( $key, $count + 1, self::RATE_WINDOW );

		return true;
	}

	/**
	 * Serialize requests per editor so the cost counter cannot be raced.
	 */
	private function acquire_request_lock(): true|WP_Error {
		$key = $this->request_lock_key();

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
			'katalyst_ai_request_in_progress',
			__( 'Another writing request is already running. Wait for it to finish.', 'katalyst-ai' ),
			array( 'status' => 429 )
		);
	}

	/**
	 * Release the current editor's request lock.
	 */
	private function release_request_lock(): void {
		delete_option( $this->request_lock_key() );
	}

	/**
	 * Return the database-backed request lock key for the current editor.
	 */
	private function request_lock_key(): string {
		return 'katalyst_ai_request_lock_' . get_current_user_id();
	}

	/**
	 * Allow useful editorial markup and reject executable or embedded content.
	 *
	 * @return array<string, array<string, bool>>
	 */
	private function allowed_html(): array {
		return array(
			'h2'         => array(),
			'h3'         => array(),
			'h4'         => array(),
			'p'          => array(),
			'ul'         => array(),
			'ol'         => array(),
			'li'         => array(),
			'strong'     => array(),
			'em'         => array(),
			'blockquote' => array(),
			'pre'        => array(),
			'code'       => array(),
			'a'          => array(
				'href'   => true,
				'title'  => true,
				'target' => true,
				'rel'    => true,
			),
		);
	}

	/**
	 * Keep only numeric token counts from Workers AI.
	 *
	 * @return array<string, int>|null
	 */
	private function sanitize_usage( mixed $usage ): ?array {
		if ( ! is_array( $usage ) ) {
			return null;
		}

		$sanitized = array();

		foreach (
			array(
				'prompt_tokens',
				'completion_tokens',
				'total_tokens',
				'input_tokens',
				'output_tokens',
			) as $key
		) {
			if ( isset( $usage[ $key ] ) && is_numeric( $usage[ $key ] ) ) {
				$sanitized[ $key ] = max( 0, (int) $usage[ $key ] );
			}
		}

		return $sanitized ?: null;
	}
}
