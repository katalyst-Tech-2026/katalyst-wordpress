<?php
/**
 * Editable service pages, loaded by the theme's functions.php.
 *
 * @package KatalystServices
 */

declare(strict_types=1);

namespace Katalyst\Services;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( class_exists( Service_Post_Type::class, false ) ) {
	$GLOBALS['custom_theme_legacy_features'][] = 'services';
	return;
}

require_once __DIR__ . '/includes/class-service-post-type.php';

( new Service_Post_Type() )->register();
