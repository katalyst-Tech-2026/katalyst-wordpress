<?php
/**
 * Private document storage and activity logs, loaded by functions.php.
 *
 * @package KatalystCloudflare
 */

declare(strict_types=1);

namespace Katalyst\Cloudflare;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( class_exists( Plugin::class, false ) ) {
	$GLOBALS['custom_theme_legacy_features'][] = 'cloudflare';
	return;
}

require_once __DIR__ . '/includes/class-worker-client.php';
require_once __DIR__ . '/includes/class-document-storage.php';
require_once __DIR__ . '/includes/class-enquiry-log.php';
require_once __DIR__ . '/includes/class-status-page.php';
require_once __DIR__ . '/includes/class-plugin.php';

( new Plugin() )->register();
