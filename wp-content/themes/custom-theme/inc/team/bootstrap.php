<?php
/**
 * Team member post type, loaded by the theme's functions.php.
 *
 * @package KatalystTeam
 */

declare(strict_types=1);

namespace Katalyst\Team;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( class_exists( Team_Member_Post_Type::class, false ) ) {
	return;
}

require_once __DIR__ . '/includes/class-team-member-meta.php';
require_once __DIR__ . '/includes/class-team-member-post-type.php';

( new Team_Member_Post_Type() )->register();
