<?php
/**
 * Plugin orchestration.
 *
 * @package KatalystAI
 */

declare(strict_types=1);

namespace Katalyst\AI;

final class Plugin {
	/**
	 * Register the private editor and API hooks.
	 */
	public function register(): void {
		$client = new Cloudflare_Client();

		( new REST_Controller( $client ) )->register();
		( new Editor( $client ) )->register();
		( new Project_Planner( $client ) )->register();
	}
}
