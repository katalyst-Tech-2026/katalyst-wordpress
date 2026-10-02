<?php
/**
 * Plugin Name: Katalyst Enquiries
 * Description: Stores project enquiries and code-protected client project pages in WordPress for Katalyst Technologies.
 * Version: 0.6.0
 * Requires at least: 7.1
 * Requires PHP: 8.3
 * Author: Katalyst Technologies
 * Text Domain: katalyst-enquiries
 *
 * @package KatalystEnquiries
 */

declare(strict_types=1);

namespace Katalyst\Enquiries;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'KATALYST_ENQUIRIES_VERSION', '0.6.0' );
define( 'KATALYST_ENQUIRIES_FILE', __FILE__ );

require_once __DIR__ . '/includes/class-enquiry-post-type.php';
require_once __DIR__ . '/includes/class-enquiry-form.php';
require_once __DIR__ . '/includes/class-enquiry-notification.php';
require_once __DIR__ . '/includes/class-client-document-store.php';
require_once __DIR__ . '/includes/class-client-post-type.php';
require_once __DIR__ . '/includes/class-client-portal.php';
require_once __DIR__ . '/includes/class-enquiry-privacy.php';
require_once __DIR__ . '/includes/class-plugin.php';

register_activation_hook( __FILE__, array( Plugin::class, 'activate' ) );

add_action(
	'plugins_loaded',
	static function (): void {
		( new Plugin() )->register();
	}
);
