<?php
/**
 * WP-CLI commands for the Cloudflare integration.
 *
 * @package KatalystCloudflare
 */

declare(strict_types=1);

namespace Katalyst\Cloudflare;

use Katalyst\Enquiries\Client_Document_Store;
use WP_CLI;

final class CLI_Command {
	public function __construct( private readonly Document_Storage $storage ) {}

	/**
	 * Move client PDFs from the MySQL table into Cloudflare R2.
	 *
	 * ## OPTIONS
	 *
	 * [--dry-run]
	 * : List the PDFs that would move without changing anything.
	 *
	 * ## EXAMPLES
	 *
	 *     wp katalyst-cloudflare migrate-documents --dry-run
	 *     wp katalyst-cloudflare migrate-documents
	 *
	 * @subcommand migrate-documents
	 *
	 * @param array<int, string>    $args       Positional arguments.
	 * @param array<string, string> $assoc_args Named arguments.
	 */
	public function migrate_documents( array $args, array $assoc_args ): void {
		if ( ! class_exists( Client_Document_Store::class ) ) {
			WP_CLI::error( 'The Katalyst theme enquiry module must be loaded.' );
		}

		$dry_run    = (bool) WP_CLI\Utils\get_flag_value( $assoc_args, 'dry-run', false );
		$client_ids = Client_Document_Store::local_client_ids();
		$failures   = 0;

		if ( array() === $client_ids ) {
			WP_CLI::success( 'No client PDFs remain in MySQL.' );
			return;
		}

		foreach ( $client_ids as $client_id ) {
			$metadata = Client_Document_Store::local_metadata( $client_id );
			$label    = sprintf( 'Client %d (%s)', $client_id, $metadata['filename'] ?? 'unknown' );

			if ( $dry_run ) {
				WP_CLI::log( 'Would move ' . $label );
				continue;
			}

			$result = $this->storage->migrate( $client_id );

			if ( is_wp_error( $result ) ) {
				++$failures;
				WP_CLI::warning( $label . ': ' . $result->get_error_message() );
				continue;
			}

			WP_CLI::log( 'Moved ' . $label );
		}

		if ( $dry_run ) {
			WP_CLI::success( sprintf( '%d PDF(s) would move to R2.', count( $client_ids ) ) );
			return;
		}

		if ( $failures > 0 ) {
			WP_CLI::error( sprintf( '%d PDF(s) could not be moved.', $failures ) );
		}

		WP_CLI::success( sprintf( '%d PDF(s) moved to R2.', count( $client_ids ) ) );
	}
}
