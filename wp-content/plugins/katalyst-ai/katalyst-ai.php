<?php
/**
 * Plugin Name: Katalyst AI
 * Description: Adds a private Cloudflare-powered writing assistant to the WordPress block editor.
 * Version: 0.2.0
 * Requires at least: 7.1
 * Requires PHP: 8.3
 * Author: Katalyst Technologies
 * Text Domain: katalyst-ai
 *
 * @package KatalystAI
 */

declare(strict_types=1);

namespace Katalyst\AI;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'KATALYST_AI_VERSION', '0.2.0' );
define( 'KATALYST_AI_PATH', plugin_dir_path( __FILE__ ) );
define( 'KATALYST_AI_URL', plugin_dir_url( __FILE__ ) );

require_once __DIR__ . '/includes/class-cloudflare-client.php';
require_once __DIR__ . '/includes/class-rest-controller.php';
require_once __DIR__ . '/includes/class-editor.php';
require_once __DIR__ . '/includes/class-project-planner.php';
require_once __DIR__ . '/includes/class-plugin.php';

add_action(
	'plugins_loaded',
	static function (): void {
		( new Plugin() )->register();
	}
);
