<?php
/**
 * Plugin Name: Katalyst Services
 * Description: Adds editable service pages to the Katalyst WordPress administration.
 * Version: 0.1.0
 * Requires at least: 7.1
 * Requires PHP: 8.3
 * Author: Katalyst Technologies
 * Text Domain: katalyst-services
 *
 * @package KatalystServices
 */

declare(strict_types=1);

namespace Katalyst\Services;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once __DIR__ . '/includes/class-service-post-type.php';

register_activation_hook( __FILE__, array( Service_Post_Type::class, 'activate' ) );
register_deactivation_hook( __FILE__, array( Service_Post_Type::class, 'deactivate' ) );

add_action(
	'plugins_loaded',
	static function (): void {
		( new Service_Post_Type() )->register();
	}
);
