<?php
/**
 * Plugin Name: Katalyst Cloudflare
 * Description: Stores private client PDFs in Cloudflare R2 and records simple activity logs in Cloudflare D1 through the Katalyst Worker.
 * Version: 0.1.0
 * Requires at least: 7.1
 * Requires PHP: 8.3
 * Requires Plugins: katalyst-enquiries
 * Author: Katalyst Technologies
 * Text Domain: katalyst-cloudflare
 *
 * @package KatalystCloudflare
 */

declare(strict_types=1);

namespace Katalyst\Cloudflare;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'KATALYST_CLOUDFLARE_VERSION', '0.1.0' );

require_once __DIR__ . '/includes/class-worker-client.php';
require_once __DIR__ . '/includes/class-document-storage.php';
require_once __DIR__ . '/includes/class-enquiry-log.php';
require_once __DIR__ . '/includes/class-status-page.php';
require_once __DIR__ . '/includes/class-plugin.php';

add_action(
	'plugins_loaded',
	static function (): void {
		( new Plugin() )->register();
	}
);
