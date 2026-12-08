<?php
/**
 * Authenticated client for the Katalyst Cloudflare Worker storage routes.
 *
 * @package KatalystCloudflare
 */

declare(strict_types=1);

namespace Katalyst\Cloudflare;

use JsonException;
use WP_Error;

final class Worker_Client {
	public const MAX_DOCUMENT_BYTES = 15 * MB_IN_BYTES;

	private const JSON_TIMEOUT     = 15;
	private const DOCUMENT_TIMEOUT = 60;
	private const EVENT_TIMEOUT    = 3;
	private const MAX_JSON_BYTES   = 100000;

	/**
	 * Check whether the Worker URL and shared token are configured.
	 */
	public function is_configured(): bool {
		return ! is_wp_error( $this->validated_endpoint() ) && strlen( $this->token() ) >= 32;
	}

	/**
	 * Return the site identifier that namespaces this site's data in D1 and R2.
	 */
	public function site(): string {
		$parts = wp_parse_url( home_url() );
		$host  = is_array( $parts ) && isset( $parts['host'] ) ? strtolower( (string) $parts['host'] ) : 'unknown';

		if ( isset( $parts['port'] ) ) {
			$host .= ':' . (int) $parts['port'];
		}

		/**
		 * Filter the site identifier sent to the Worker.
		 *
		 * @param string $host Lower-case host name with an optional port.
		 */
		return (string) apply_filters( 'katalyst_cloudflare_site', $host );
	}

	/**
	 * Read the public Worker health response.
	 *
	 * @return array<string, mixed>|WP_Error
	 */
	public function health(): array|WP_Error {
		$response = $this->request( 'GET', 'health', array( 'authenticate' => false ) );

		return is_wp_error( $response ) ? $response : $this->decode_json( $response );
	}

	/**
	 * Store or replace a client's PDF in R2 and its record in D1.
	 *
	 * @return array<string, mixed>|WP_Error Document record returned by the Worker.
	 */
	public function put_document( int $client_id, string $filename, string $content ): array|WP_Error {
		$response = $this->request(
			'PUT',
			'v1/documents/' . $client_id . '?filename=' . rawurlencode( $filename ),
			array(
				'body'    => $content,
				'headers' => array( 'Content-Type' => 'application/pdf' ),
				'timeout' => self::DOCUMENT_TIMEOUT,
			)
		);

		if ( is_wp_error( $response ) ) {
			return $response;
		}

		$result = $this->decode_json( $response );

		if ( is_wp_error( $result ) ) {
			return $result;
		}

		if ( ! isset( $result['document'] ) || ! is_array( $result['document'] ) ) {
			return $this->error( 'katalyst_cloudflare_document_missing', __( 'Cloudflare did not confirm the stored PDF.', 'katalyst-cloudflare' ) );
		}

		return $result['document'];
	}

	/**
	 * Download a client's PDF from R2.
	 *
	 * @return string|WP_Error PDF bytes.
	 */
	public function get_document( int $client_id ): string|WP_Error {
		$response = $this->request(
			'GET',
			'v1/documents/' . $client_id,
			array(
				'headers'             => array( 'Accept' => 'application/pdf' ),
				'timeout'             => self::DOCUMENT_TIMEOUT,
				'limit_response_size' => self::MAX_DOCUMENT_BYTES + 1,
			)
		);

		if ( is_wp_error( $response ) ) {
			return $response;
		}

		$body = wp_remote_retrieve_body( $response );

		if ( strlen( $body ) > self::MAX_DOCUMENT_BYTES || ! str_starts_with( $body, '%PDF-' ) ) {
			return $this->error( 'katalyst_cloudflare_document_invalid', __( 'Cloudflare returned an invalid PDF.', 'katalyst-cloudflare' ) );
		}

		return $body;
	}

	/**
	 * Remove a client's PDF from R2 and D1.
	 *
	 * @return true|WP_Error
	 */
	public function delete_document( int $client_id ): bool|WP_Error {
		$response = $this->request( 'DELETE', 'v1/documents/' . $client_id );

		return is_wp_error( $response ) ? $response : true;
	}

	/**
	 * Send an enquiry activity event without waiting for the response.
	 *
	 * @param array<string, int|string> $event Event without personal data.
	 */
	public function record_enquiry( array $event ): void {
		$body = wp_json_encode( $event, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE );

		if ( ! is_string( $body ) ) {
			return;
		}

		$this->request(
			'POST',
			'v1/events/enquiry',
			array(
				'body'     => $body,
				'headers'  => array( 'Content-Type' => 'application/json; charset=utf-8' ),
				'timeout'  => self::EVENT_TIMEOUT,
				'blocking' => false,
			)
		);
	}

	/**
	 * Send a request to the Worker and normalize transport or HTTP failures.
	 *
	 * @param array<string, mixed> $options Request options.
	 * @return array<string, mixed>|WP_Error Raw WordPress HTTP response.
	 */
	private function request( string $method, string $route, array $options = array() ): array|WP_Error {
		$endpoint = $this->validated_endpoint();

		if ( is_wp_error( $endpoint ) ) {
			return $endpoint;
		}

		$headers = array_merge(
			array(
				'Accept'          => 'application/json',
				'X-Katalyst-Site' => $this->site(),
			),
			$options['headers'] ?? array()
		);

		if ( $options['authenticate'] ?? true ) {
			$token = $this->token();

			if ( strlen( $token ) < 32 ) {
				return $this->error(
					'katalyst_cloudflare_token_missing',
					__( 'The Cloudflare Worker token has not been configured.', 'katalyst-cloudflare' ),
					503
				);
			}

			$headers['Authorization'] = 'Bearer ' . $token;
		}

		$args = array(
			'method'      => $method,
			'timeout'     => $options['timeout'] ?? self::JSON_TIMEOUT,
			'redirection' => 0,
			'sslverify'   => true,
			'blocking'    => $options['blocking'] ?? true,
			'headers'     => $headers,
		);

		if ( isset( $options['body'] ) ) {
			$args['body'] = $options['body'];
		}

		if ( isset( $options['limit_response_size'] ) ) {
			$args['limit_response_size'] = $options['limit_response_size'];
		}

		$response = wp_remote_request( $endpoint . '/' . ltrim( $route, '/' ), $args );

		if ( is_wp_error( $response ) ) {
			return $this->error(
				'katalyst_cloudflare_unavailable',
				__( 'Cloudflare storage is temporarily unavailable. Try again shortly.', 'katalyst-cloudflare' ),
				502,
				$response->get_error_code()
			);
		}

		if ( false === $args['blocking'] ) {
			return $response;
		}

		$status = (int) wp_remote_retrieve_response_code( $response );

		if ( $status >= 200 && $status < 300 ) {
			return $response;
		}

		$message = __( 'Cloudflare storage could not complete the request.', 'katalyst-cloudflare' );
		$decoded = $this->decode_json( $response );

		if ( is_array( $decoded ) && isset( $decoded['error'] ) && is_string( $decoded['error'] ) ) {
			$message = sanitize_text_field( $decoded['error'] );
		}

		return $this->error(
			404 === $status ? 'katalyst_cloudflare_not_found' : 'katalyst_cloudflare_worker_error',
			$message,
			$status >= 400 && $status < 500 ? $status : 502
		);
	}

	/**
	 * Decode a bounded JSON response body.
	 *
	 * @param array<string, mixed> $response Raw WordPress HTTP response.
	 * @return array<string, mixed>|WP_Error
	 */
	private function decode_json( array $response ): array|WP_Error {
		$body = wp_remote_retrieve_body( $response );

		if ( strlen( $body ) > self::MAX_JSON_BYTES ) {
			return $this->error( 'katalyst_cloudflare_response_too_large', __( 'Cloudflare returned an unexpectedly large response.', 'katalyst-cloudflare' ) );
		}

		try {
			$result = json_decode( $body, true, 32, JSON_THROW_ON_ERROR );
		} catch ( JsonException ) {
			return $this->error( 'katalyst_cloudflare_invalid_response', __( 'Cloudflare returned an invalid response.', 'katalyst-cloudflare' ) );
		}

		return is_array( $result )
			? $result
			: $this->error( 'katalyst_cloudflare_invalid_response', __( 'Cloudflare returned an invalid response.', 'katalyst-cloudflare' ) );
	}

	/**
	 * Return and validate the configured Worker base URL.
	 */
	private function validated_endpoint(): string|WP_Error {
		$environment_url = getenv( 'KATALYST_AI_WORKER_URL' );
		$endpoint        = defined( 'KATALYST_AI_WORKER_URL' )
			? trim( (string) KATALYST_AI_WORKER_URL )
			: ( is_string( $environment_url ) ? trim( $environment_url ) : '' );

		/**
		 * Filter the private Worker endpoint used for Cloudflare storage.
		 *
		 * @param string $endpoint Worker base URL.
		 */
		$endpoint = (string) apply_filters( 'katalyst_cloudflare_worker_url', $endpoint );

		if ( '' === $endpoint ) {
			return $this->error( 'katalyst_cloudflare_endpoint_missing', __( 'The Cloudflare Worker URL has not been configured.', 'katalyst-cloudflare' ), 503 );
		}

		$parts = wp_parse_url( $endpoint );

		if ( ! is_array( $parts ) || empty( $parts['scheme'] ) || empty( $parts['host'] ) ) {
			return $this->error( 'katalyst_cloudflare_endpoint_invalid', __( 'The Cloudflare Worker URL is invalid.', 'katalyst-cloudflare' ), 503 );
		}

		$is_https      = 'https' === strtolower( (string) $parts['scheme'] );
		$is_local_http = 'local' === wp_get_environment_type()
			&& 'http' === strtolower( (string) $parts['scheme'] )
			&& in_array( strtolower( (string) $parts['host'] ), array( 'localhost', '127.0.0.1', 'host.docker.internal' ), true );

		if ( ! $is_https && ! $is_local_http ) {
			return $this->error( 'katalyst_cloudflare_endpoint_insecure', __( 'The Cloudflare Worker must use HTTPS.', 'katalyst-cloudflare' ), 503 );
		}

		return untrailingslashit( $endpoint );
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

	/**
	 * Build a consistent error object.
	 */
	private function error( string $code, string $message, int $status = 502, ?string $cause = null ): WP_Error {
		return new WP_Error( $code, $message, array_filter( array( 'status' => $status, 'cause' => $cause ) ) );
	}
}
