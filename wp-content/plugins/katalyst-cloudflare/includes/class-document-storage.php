<?php
/**
 * Cloudflare R2 storage for private client PDFs.
 *
 * PDF bytes live in R2 and their authoritative record lives in D1. WordPress
 * keeps a copy of the record in post meta so admin screens stay fast.
 *
 * @package KatalystCloudflare
 */

declare(strict_types=1);

namespace Katalyst\Cloudflare;

use Katalyst\Enquiries\Client_Document_Store;
use WP_Error;

final class Document_Storage {
	public const META_KEY = '_katalyst_cloudflare_document';

	public function __construct( private readonly Worker_Client $client ) {}

	/**
	 * Replace the enquiries plugin's MySQL document storage when configured.
	 */
	public function register(): void {
		add_filter( 'katalyst_enquiries_pre_store_document', array( $this, 'store' ), 10, 4 );
		add_filter( 'katalyst_enquiries_pre_document_metadata', array( $this, 'metadata' ), 10, 2 );
		add_filter( 'katalyst_enquiries_pre_document_content', array( $this, 'content' ), 10, 2 );
		add_filter( 'katalyst_enquiries_delete_document', array( $this, 'delete' ), 10, 2 );
	}

	/**
	 * Upload a validated PDF to R2 and remove any older MySQL copy.
	 *
	 * @param true|WP_Error|null $result Earlier filter result.
	 * @return true|WP_Error|null
	 */
	public function store( mixed $result, int $client_id, string $filename, string $content ): bool|WP_Error|null {
		if ( null !== $result || ! $this->client->is_configured() ) {
			return $result;
		}

		$document = $this->client->put_document( $client_id, $filename, $content );

		if ( is_wp_error( $document ) ) {
			return new WP_Error(
				'katalyst_cloudflare_store_failed',
				sprintf(
					/* translators: %s: Error message. */
					__( 'The PDF could not be stored in Cloudflare: %s', 'katalyst-cloudflare' ),
					$document->get_error_message()
				)
			);
		}

		update_post_meta( $client_id, self::META_KEY, $this->normalize( $document, $filename, strlen( $content ) ) );

		if ( class_exists( Client_Document_Store::class ) ) {
			Client_Document_Store::delete_local( $client_id );
		}

		return true;
	}

	/**
	 * Return the cached document record for PDFs stored in R2.
	 *
	 * @param array<string, mixed>|null $metadata Earlier filter result.
	 * @return array<string, mixed>|null
	 */
	public function metadata( mixed $metadata, int $client_id ): ?array {
		if ( is_array( $metadata ) ) {
			return $metadata;
		}

		return $this->record( $client_id );
	}

	/**
	 * Download PDF bytes for documents stored in R2.
	 *
	 * @param string|false|null $content Earlier filter result.
	 * @return string|false|null
	 */
	public function content( mixed $content, int $client_id ): string|false|null {
		if ( null !== $content || null === $this->record( $client_id ) ) {
			return $content;
		}

		$body = $this->client->get_document( $client_id );

		if ( is_wp_error( $body ) ) {
			wp_trigger_error(
				__METHOD__,
				sprintf( 'Client PDF %d could not be read from Cloudflare: %s', $client_id, $body->get_error_message() ),
				E_USER_WARNING
			);

			return false;
		}

		return $body;
	}

	/**
	 * Remove a client's PDF from R2 and D1.
	 */
	public function delete( mixed $deleted, int $client_id ): bool {
		if ( null === $this->record( $client_id ) ) {
			return (bool) $deleted;
		}

		$result = $this->client->delete_document( $client_id );

		if ( is_wp_error( $result ) && 'katalyst_cloudflare_not_found' !== $result->get_error_code() ) {
			wp_trigger_error(
				__METHOD__,
				sprintf( 'Client PDF %d could not be removed from Cloudflare: %s', $client_id, $result->get_error_message() ),
				E_USER_WARNING
			);

			return false;
		}

		delete_post_meta( $client_id, self::META_KEY );

		return (bool) $deleted;
	}

	/**
	 * Move one MySQL-stored PDF to R2.
	 *
	 * @return true|WP_Error
	 */
	public function migrate( int $client_id ): bool|WP_Error {
		if ( ! $this->client->is_configured() ) {
			return new WP_Error( 'katalyst_cloudflare_not_configured', __( 'The Cloudflare Worker is not configured.', 'katalyst-cloudflare' ) );
		}

		if ( null !== $this->record( $client_id ) ) {
			Client_Document_Store::delete_local( $client_id );
			return true;
		}

		$metadata = Client_Document_Store::local_metadata( $client_id );
		$content  = Client_Document_Store::local_content( $client_id );

		if ( null === $metadata || null === $content ) {
			return new WP_Error( 'katalyst_cloudflare_local_missing', __( 'No local PDF was found for this client.', 'katalyst-cloudflare' ) );
		}

		$document = $this->client->put_document( $client_id, $metadata['filename'], $content );

		if ( is_wp_error( $document ) ) {
			return $document;
		}

		$record               = $this->normalize( $document, $metadata['filename'], strlen( $content ) );
		$record['created_at'] = $metadata['created_at'];

		update_post_meta( $client_id, self::META_KEY, $record );
		Client_Document_Store::delete_local( $client_id );

		return true;
	}

	/**
	 * Count client PDFs currently stored in R2.
	 */
	public function remote_count(): int {
		global $wpdb;

		return (int) $wpdb->get_var(
			$wpdb->prepare( "SELECT COUNT(*) FROM {$wpdb->postmeta} WHERE meta_key = %s", self::META_KEY )
		);
	}

	/**
	 * Return the cached R2 document record for a client.
	 *
	 * @return array<string, mixed>|null
	 */
	private function record( int $client_id ): ?array {
		$record = get_post_meta( $client_id, self::META_KEY, true );

		return is_array( $record ) && isset( $record['filename'] ) ? $record : null;
	}

	/**
	 * Convert the Worker document record into the enquiries metadata format.
	 *
	 * @param array<string, mixed> $document Worker document record.
	 * @return array<string, int|string>
	 */
	private function normalize( array $document, string $filename, int $file_size ): array {
		return array(
			'filename'   => sanitize_file_name( (string) ( $document['filename'] ?? $filename ) ),
			'mime_type'  => 'application/pdf',
			'file_size'  => (int) ( $document['fileSize'] ?? $file_size ),
			'sha256'     => preg_match( '/^[a-f0-9]{64}$/', (string) ( $document['sha256'] ?? '' ) ) ? (string) $document['sha256'] : '',
			'created_at' => $this->mysql_time( $document['createdAt'] ?? null ),
			'updated_at' => $this->mysql_time( $document['updatedAt'] ?? null ),
		);
	}

	/**
	 * Convert an ISO 8601 timestamp into WordPress's GMT MySQL format.
	 */
	private function mysql_time( mixed $value ): string {
		$timestamp = is_string( $value ) ? strtotime( $value ) : false;

		return false === $timestamp ? current_time( 'mysql', true ) : gmdate( 'Y-m-d H:i:s', $timestamp );
	}
}
