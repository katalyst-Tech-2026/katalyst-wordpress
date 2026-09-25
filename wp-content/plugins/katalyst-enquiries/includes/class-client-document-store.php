<?php
/**
 * Private database-backed PDF storage for client projects.
 *
 * @package KatalystEnquiries
 */

declare(strict_types=1);

namespace Katalyst\Enquiries;

use WP_Error;

final class Client_Document_Store {
	public const MAX_FILE_SIZE = 15 * MB_IN_BYTES;

	private const TABLE_SUFFIX = 'katalyst_client_documents';

	/**
	 * Create or update the private document table.
	 */
	public static function install(): void {
		global $wpdb;

		require_once ABSPATH . 'wp-admin/includes/upgrade.php';

		$table_name      = self::table_name();
		$charset_collate = $wpdb->get_charset_collate();
		$sql             = "CREATE TABLE {$table_name} (
			client_id bigint(20) unsigned NOT NULL,
			filename varchar(255) NOT NULL,
			mime_type varchar(100) NOT NULL,
			file_size bigint(20) unsigned NOT NULL,
			content longblob NOT NULL,
			created_at datetime NOT NULL,
			updated_at datetime NOT NULL,
			PRIMARY KEY  (client_id)
		) {$charset_collate};";

		dbDelta( $sql );
	}

	/**
	 * Return the lower of the plugin and server upload limits.
	 */
	public static function max_file_size(): int {
		return min( self::MAX_FILE_SIZE, wp_max_upload_size() );
	}

	/**
	 * Validate and store an uploaded PDF.
	 *
	 * @param array<string, mixed> $file Uploaded file entry from $_FILES.
	 * @return true|WP_Error
	 */
	public static function store_uploaded_pdf( int $client_id, array $file ): bool|WP_Error {
		$error = isset( $file['error'] ) && is_numeric( $file['error'] )
			? (int) $file['error']
			: UPLOAD_ERR_NO_FILE;

		if ( UPLOAD_ERR_OK !== $error ) {
			return new WP_Error(
				'katalyst_client_pdf_upload_error',
				self::upload_error_message( $error )
			);
		}

		$tmp_name = isset( $file['tmp_name'] ) && is_string( $file['tmp_name'] )
			? $file['tmp_name']
			: '';
		$filename = isset( $file['name'] ) && is_string( $file['name'] )
			? $file['name']
			: '';

		if ( '' === $tmp_name || ! is_uploaded_file( $tmp_name ) ) {
			return new WP_Error(
				'katalyst_client_pdf_invalid_upload',
				__( 'The PDF upload could not be verified. Choose the file again and retry.', 'katalyst-enquiries' )
			);
		}

		$content = file_get_contents( $tmp_name );

		if ( false === $content ) {
			return new WP_Error(
				'katalyst_client_pdf_unreadable',
				__( 'The uploaded PDF could not be read.', 'katalyst-enquiries' )
			);
		}

		return self::store_pdf_contents( $client_id, $filename, $content );
	}

	/**
	 * Validate and replace the PDF stored for a client.
	 *
	 * @return true|WP_Error
	 */
	public static function store_pdf_contents( int $client_id, string $filename, string $content ): bool|WP_Error {
		if ( $client_id <= 0 || Client_Post_Type::TYPE !== get_post_type( $client_id ) ) {
			return new WP_Error(
				'katalyst_client_pdf_invalid_client',
				__( 'The PDF could not be attached because the client record is invalid.', 'katalyst-enquiries' )
			);
		}

		$file_size = strlen( $content );

		if ( 0 === $file_size ) {
			return new WP_Error(
				'katalyst_client_pdf_empty',
				__( 'The selected PDF is empty.', 'katalyst-enquiries' )
			);
		}

		if ( $file_size > self::max_file_size() ) {
			return new WP_Error(
				'katalyst_client_pdf_too_large',
				sprintf(
					/* translators: %s: Maximum file size. */
					__( 'The PDF is too large. The maximum size is %s.', 'katalyst-enquiries' ),
					size_format( self::max_file_size() )
				)
			);
		}

		$safe_filename = sanitize_file_name( $filename );
		$extension     = strtolower( (string) pathinfo( $safe_filename, PATHINFO_EXTENSION ) );

		if ( 'pdf' !== $extension || ! str_starts_with( $content, '%PDF-' ) ) {
			return new WP_Error(
				'katalyst_client_pdf_invalid_type',
				__( 'Choose a valid PDF document.', 'katalyst-enquiries' )
			);
		}

		if ( ! class_exists( \finfo::class ) ) {
			return new WP_Error(
				'katalyst_client_pdf_fileinfo_unavailable',
				__( 'The server cannot validate PDF uploads because the Fileinfo extension is unavailable.', 'katalyst-enquiries' )
			);
		}

		$finfo = new \finfo( FILEINFO_MIME_TYPE );
		$mime  = $finfo->buffer( $content );

		if ( 'application/pdf' !== $mime ) {
			return new WP_Error(
				'katalyst_client_pdf_invalid_mime',
				__( 'The selected file does not contain a valid PDF document.', 'katalyst-enquiries' )
			);
		}

		global $wpdb;

		$existing   = self::metadata( $client_id );
		$now        = current_time( 'mysql', true );
		$created_at = $existing['created_at'] ?? $now;
		$result     = $wpdb->replace(
			self::table_name(),
			array(
				'client_id'  => $client_id,
				'filename'   => $safe_filename,
				'mime_type'  => 'application/pdf',
				'file_size'  => $file_size,
				'content'    => $content,
				'created_at' => $created_at,
				'updated_at' => $now,
			),
			array( '%d', '%s', '%s', '%d', '%s', '%s', '%s' )
		);

		if ( false === $result ) {
			return new WP_Error(
				'katalyst_client_pdf_storage_failed',
				__( 'WordPress could not store the private PDF.', 'katalyst-enquiries' )
			);
		}

		return true;
	}

	/**
	 * Return document metadata without loading the PDF body.
	 *
	 * @return array{filename: string, mime_type: string, file_size: int, created_at: string, updated_at: string}|null
	 */
	public static function metadata( int $client_id ): ?array {
		global $wpdb;

		$row = $wpdb->get_row(
			$wpdb->prepare(
				'SELECT filename, mime_type, file_size, created_at, updated_at
				FROM ' . self::table_name() . '
				WHERE client_id = %d',
				$client_id
			),
			ARRAY_A
		);

		if ( ! is_array( $row ) ) {
			return null;
		}

		return array(
			'filename'   => (string) $row['filename'],
			'mime_type'  => (string) $row['mime_type'],
			'file_size'  => (int) $row['file_size'],
			'created_at' => (string) $row['created_at'],
			'updated_at' => (string) $row['updated_at'],
		);
	}

	/**
	 * Return the stored PDF body.
	 */
	public static function content( int $client_id ): ?string {
		global $wpdb;

		$content = $wpdb->get_var(
			$wpdb->prepare(
				'SELECT content
				FROM ' . self::table_name() . '
				WHERE client_id = %d',
				$client_id
			)
		);

		return is_string( $content ) ? $content : null;
	}

	/**
	 * Remove a client's stored PDF.
	 */
	public static function delete( int $client_id ): bool {
		global $wpdb;

		$result = $wpdb->delete(
			self::table_name(),
			array( 'client_id' => $client_id ),
			array( '%d' )
		);

		return false !== $result;
	}

	/**
	 * Return a clear upload failure message.
	 */
	private static function upload_error_message( int $error ): string {
		return match ( $error ) {
			UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => sprintf(
				/* translators: %s: Maximum file size. */
				__( 'The PDF is too large. The maximum size is %s.', 'katalyst-enquiries' ),
				size_format( self::max_file_size() )
			),
			UPLOAD_ERR_PARTIAL => __( 'The PDF upload was interrupted. Choose the file again and retry.', 'katalyst-enquiries' ),
			UPLOAD_ERR_NO_FILE => __( 'Choose a PDF to upload.', 'katalyst-enquiries' ),
			default => __( 'The PDF could not be uploaded. Please try again.', 'katalyst-enquiries' ),
		};
	}

	/**
	 * Return the prefixed private document table name.
	 */
	private static function table_name(): string {
		global $wpdb;

		return $wpdb->prefix . self::TABLE_SUFFIX;
	}
}
