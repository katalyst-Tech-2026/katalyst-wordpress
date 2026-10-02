<?php
/**
 * Plugin orchestration.
 *
 * @package KatalystCloudflare
 */

declare(strict_types=1);

namespace Katalyst\Cloudflare;

final class Plugin {
	/**
	 * Register storage, logging, administration, and CLI hooks.
	 */
	public function register(): void {
		$client  = new Worker_Client();
		$storage = new Document_Storage( $client );

		$storage->register();
		( new Enquiry_Log( $client ) )->register();
		( new Status_Page( $client, $storage ) )->register();

		if ( defined( 'WP_CLI' ) && WP_CLI ) {
			require_once __DIR__ . '/class-cli-command.php';
			\WP_CLI::add_command( 'katalyst-cloudflare', new CLI_Command( $storage ) );
		}
	}
}
