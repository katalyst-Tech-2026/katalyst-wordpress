<?php
/**
 * Enquiries and private client pages, loaded by the theme's functions.php.
 *
 * @package KatalystEnquiries
 */

declare(strict_types=1);

namespace Katalyst\Enquiries;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( class_exists( Plugin::class, false ) ) {
	$GLOBALS['custom_theme_legacy_features'][] = 'enquiries';
	return;
}

define( 'KATALYST_ENQUIRIES_VERSION', '0.6.0' );

require_once __DIR__ . '/includes/class-enquiry-post-type.php';
require_once __DIR__ . '/includes/class-enquiry-form.php';
require_once __DIR__ . '/includes/class-enquiry-notification.php';
require_once __DIR__ . '/includes/class-client-document-store.php';
require_once __DIR__ . '/includes/class-client-post-type.php';
require_once __DIR__ . '/includes/class-client-portal.php';
require_once __DIR__ . '/includes/class-enquiry-privacy.php';
require_once __DIR__ . '/includes/class-plugin.php';

( new Plugin() )->register();
