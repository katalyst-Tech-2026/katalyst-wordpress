<?php
/**
 * Authenticated Cloudflare Worker client.
 *
 * @package KatalystAI
 */

declare(strict_types=1);

namespace Katalyst\AI;

use JsonException;
use WP_Error;

final class Cloudflare_Client {
	private const REQUEST_TIMEOUT = 60;
	private const MAX_RESPONSE_BYTES = 100000;

	/**
	 * Check whether both server-side configuration values are available.
	 */
	public function is_configured(): bool {
		return '' !== $this->endpoint() && strlen( $this->token() ) >= 32;
	}

	/**
	 * Send a validated editorial request to the Cloudflare Worker.
	 *
	 * @param array<string, string> $payload Editorial request.
	 * @return array<string, mixed>|WP_Error
	 */
	public function generate( array $payload ): array|WP_Error {
		$result = $this->request( 'v1/write', $payload );

		if ( is_wp_error( $result ) ) {
			return $result;
		}

		if ( ! isset( $result['html'] ) || ! is_string( $result['html'] ) ) {
			return new WP_Error(
				'katalyst_ai_html_missing',
				__( 'The writing assistant response did not contain editable content.', 'katalyst-ai' ),
				array( 'status' => 502 )
			);
		}

		return $result;
	}

	/**
	 * Request a structured public project brief.
	 *
	 * @param array<string, string> $payload Validated planning answers.
	 * @return array<string, mixed>|WP_Error
	 */
	public function plan( array $payload ): array|WP_Error {
		$result = $this->request( 'v1/plan', $payload );

		if ( is_wp_error( $result ) ) {
			return $result;
		}

		if ( ! isset( $result['plan'] ) || ! is_array( $result['plan'] ) ) {
			return new WP_Error(
				'katalyst_ai_plan_missing',
				__( 'The project planner response did not contain a usable brief.', 'katalyst-ai' ),
				array( 'status' => 502 )
			);
		}

		return $result;
	}

	/**
	 * Send an authenticated request to a supported Worker route.
	 *
	 * @param array<string, string> $payload Request data.
	 * @return array<string, mixed>|WP_Error
	 */
	private function request( string $route, array $payload ): array|WP_Error {
		$endpoint = $this->validated_endpoint();

		if ( is_wp_error( $endpoint ) ) {
			return $endpoint;
		}

		$token = $this->token();

		if ( strlen( $token ) < 32 ) {
			return new WP_Error(
				'katalyst_ai_token_missing',
				__( 'The writing assistant authentication token has not been configured.', 'katalyst-ai' ),
				array( 'status' => 503 )
			);
		}

		$body = wp_json_encode( $payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE );

		if ( ! is_string( $body ) ) {
			return new WP_Error(
				'katalyst_ai_encode_failed',
				__( 'The writing request could not be encoded.', 'katalyst-ai' ),
				array( 'status' => 500 )
			);
		}

		$response = wp_remote_post(
			trailingslashit( $endpoint ) . ltrim( $route, '/' ),
			array(
				'timeout'     => self::REQUEST_TIMEOUT,
				'redirection' => 0,
				'sslverify'   => true,
				'headers'     => array(
					'Authorization' => 'Bearer ' . $token,
					'Content-Type'  => 'application/json; charset=utf-8',
					'Accept'        => 'application/json',
				),
				'body'        => $body,
				'data_format' => 'body',
			)
		);

		if ( is_wp_error( $response ) ) {
			return new WP_Error(
				'katalyst_ai_unavailable',
				__( 'The writing assistant is temporarily unavailable. Try again shortly.', 'katalyst-ai' ),
				array(
					'status' => 502,
					'cause'  => $response->get_error_code(),
				)
			);
		}

		$status        = wp_remote_retrieve_response_code( $response );
		$response_body = wp_remote_retrieve_body( $response );

		if ( strlen( $response_body ) > self::MAX_RESPONSE_BYTES ) {
			return new WP_Error(
				'katalyst_ai_response_too_large',
				__( 'The writing assistant returned an unexpectedly large response.', 'katalyst-ai' ),
				array( 'status' => 502 )
			);
		}

		try {
			$result = json_decode( $response_body, true, 64, JSON_THROW_ON_ERROR );
		} catch ( JsonException $exception ) {
			return new WP_Error(
				'katalyst_ai_invalid_response',
				__( 'The writing assistant returned an invalid response.', 'katalyst-ai' ),
				array(
					'status' => 502,
					'cause'  => $exception->getMessage(),
				)
			);
		}

		if ( ! is_array( $result ) ) {
			return new WP_Error(
				'katalyst_ai_invalid_response',
				__( 'The writing assistant returned an invalid response.', 'katalyst-ai' ),
				array( 'status' => 502 )
			);
		}

		if ( $status < 200 || $status >= 300 ) {
			$message = isset( $result['error'] ) && is_string( $result['error'] )
				? sanitize_text_field( $result['error'] )
				: __( 'The writing assistant could not complete the request.', 'katalyst-ai' );
			$error_status = $status >= 400 && $status < 500 ? $status : 502;

			return new WP_Error(
				'katalyst_ai_worker_error',
				$message,
				array(
					'status'     => $error_status,
					'request_id' => isset( $result['requestId'] ) && is_string( $result['requestId'] )
						? sanitize_text_field( $result['requestId'] )
						: null,
				)
			);
		}

		return $result;
	}

	/**
	 * Return and validate the configured Worker base URL.
	 *
	 * @return string|WP_Error
	 */
	private function validated_endpoint(): string|WP_Error {
		$endpoint = $this->endpoint();

		if ( '' === $endpoint ) {
			return new WP_Error(
				'katalyst_ai_endpoint_missing',
				__( 'The writing assistant Worker URL has not been configured.', 'katalyst-ai' ),
				array( 'status' => 503 )
			);
		}

		$parts = wp_parse_url( $endpoint );

		if ( ! is_array( $parts ) || empty( $parts['scheme'] ) || empty( $parts['host'] ) ) {
			return new WP_Error(
				'katalyst_ai_endpoint_invalid',
				__( 'The writing assistant Worker URL is invalid.', 'katalyst-ai' ),
				array( 'status' => 503 )
			);
		}

		$is_https      = 'https' === strtolower( (string) $parts['scheme'] );
		$is_local_http = 'local' === wp_get_environment_type()
			&& 'http' === strtolower( (string) $parts['scheme'] )
			&& in_array(
				strtolower( (string) $parts['host'] ),
				array( 'localhost', '127.0.0.1', 'host.docker.internal' ),
				true
			);

		if ( ! $is_https && ! $is_local_http ) {
			return new WP_Error(
				'katalyst_ai_endpoint_insecure',
				__( 'The writing assistant Worker must use HTTPS.', 'katalyst-ai' ),
				array( 'status' => 503 )
			);
		}

		return untrailingslashit( $endpoint );
	}

	/**
	 * Return the Worker base URL without exposing it to public requests.
	 */
	private function endpoint(): string {
		$environment_url = getenv( 'KATALYST_AI_WORKER_URL' );
		$endpoint        = defined( 'KATALYST_AI_WORKER_URL' )
			? trim( (string) KATALYST_AI_WORKER_URL )
			: ( is_string( $environment_url ) ? trim( $environment_url ) : '' );

		/**
		 * Filter the private Worker endpoint.
		 *
		 * @param string $endpoint Worker base URL.
		 */
		return (string) apply_filters( 'katalyst_ai_worker_url', $endpoint );
	}

	/**
	 * Return the shared Worker token from server-side configuration.
	 */
	private function token(): string {
		$environment_token = getenv( 'KATALYST_AI_WORKER_TOKEN' );

		return defined( 'KATALYST_AI_WORKER_TOKEN' )
			? trim( (string) KATALYST_AI_WORKER_TOKEN )
			: ( is_string( $environment_token ) ? trim( $environment_token ) : '' );
	}
}
