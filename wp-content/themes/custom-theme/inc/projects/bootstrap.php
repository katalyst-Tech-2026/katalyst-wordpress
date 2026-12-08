<?php
/**
 * Editable portfolio projects, loaded by the theme's functions.php.
 *
 * @package KatalystProjects
 */

declare(strict_types=1);

namespace Katalyst\Projects;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( class_exists( Project_Post_Type::class, false ) ) {
	$GLOBALS['custom_theme_legacy_features'][] = 'projects';
	return;
}

require_once __DIR__ . '/includes/class-project-post-type.php';

( new Project_Post_Type() )->register();
