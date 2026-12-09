<?php
/**
 * Template Name: Team
 *
 * Renders the hero and values sections from Gutenberg post content, and
 * injects the live team member grid directly so image and profile changes
 * are reflected immediately without re-running the page content migration.
 *
 * @package CustomTheme
 */

get_header();

while ( have_posts() ) :
	the_post();

	$raw_blocks = parse_blocks( get_the_content() );

	// Collect the named sections from the stored block content.
	$hero_block   = null;
	$values_block = null;
	$cta_block    = null;

	foreach ( $raw_blocks as $block ) {
		$class = $block['attrs']['className'] ?? '';
		if ( str_contains( $class, 'katalyst-page-hero' ) ) {
			$hero_block = $block;
		} elseif ( str_contains( $class, 'katalyst-team-values-section' ) ) {
			$values_block = $block;
		} elseif ( str_contains( $class, 'katalyst-about-cta' ) ) {
			$cta_block = $block;
		}
	}

	// 1. Hero — from stored content so it stays editable in Gutenberg.
	if ( $hero_block ) {
		echo render_block( $hero_block ); // phpcs:ignore WordPress.Security.EscapeOutput
	}

	// 2. Live member grid — always rendered fresh from the database.
	get_template_part( 'template-parts/blocks/team-members' );

	// 3. Values + CTA — from stored content.
	if ( $values_block ) {
		echo render_block( $values_block ); // phpcs:ignore WordPress.Security.EscapeOutput
	}
	if ( $cta_block ) {
		echo render_block( $cta_block ); // phpcs:ignore WordPress.Security.EscapeOutput
	}

endwhile;

get_footer();
