<?php
/**
 * Plugin Name: Katalyst Projects
 * Description: Adds privately managed portfolio projects for the Katalyst website.
 * Version: 0.1.0
 * Requires at least: 7.1
 * Requires PHP: 8.3
 * Author: Katalyst Technologies
 * Text Domain: katalyst-projects
 *
 * @package KatalystProjects
 */

declare(strict_types=1);

namespace Katalyst\Projects;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once __DIR__ . '/includes/class-project-post-type.php';

register_activation_hook( __FILE__, array( Project_Post_Type::class, 'activate' ) );
register_deactivation_hook( __FILE__, array( Project_Post_Type::class, 'deactivate' ) );

add_action(
	'plugins_loaded',
	static function (): void {
		( new Project_Post_Type() )->register();
	}
);
