<?php
/**
 * Run with: docker compose --profile tools run --rm -T wpcli eval-file scripts/test-page-content.php
 */

if ( 'local' !== wp_get_environment_type() ) {
	WP_CLI::error( 'Page content checks only run in the local environment.' );
}

function katalyst_page_check( bool $condition, string $message ): void {
	if ( ! $condition ) {
		WP_CLI::error( $message );
	}
}

foreach ( array( 'service-directory', 'project-grid', 'insights-grid', 'enquiry-form' ) as $name ) {
	$type = WP_Block_Type_Registry::get_instance()->get_registered( 'custom-theme/' . $name );
	katalyst_page_check(
		$type && true === ( $type->supports['contentRole'] ?? false ),
		$name . ': management links must remain usable inside content-only sections.'
	);
}

/**
 * Template parts import WordPress globals, including the main query's posts array.
 */
function katalyst_page_check_main_loop( WP_Post $page ): void {
	$saved_query     = $GLOBALS['wp_query'];
	$saved_the_query = $GLOBALS['wp_the_query'];
	$saved_post      = $GLOBALS['post'] ?? null;
	$query           = new WP_Query( array( 'page_id' => $page->ID ) );

	try {
		$GLOBALS['wp_query']     = $query;
		$GLOBALS['wp_the_query'] = $query;
		$GLOBALS['posts']        = &$query->posts;
		$expected_posts          = $query->posts;
		$iterations              = 0;

		while ( have_posts() ) {
			the_post();
			do_blocks( $page->post_content );
			++$iterations;
			katalyst_page_check(
				is_array( $query->posts ) && $expected_posts === $query->posts,
				$page->post_name . ': rendering a live block corrupted the main posts query.'
			);
			katalyst_page_check(
				get_the_ID() === $page->ID && 1 === $iterations,
				$page->post_name . ': a nested collection did not restore the page context.'
			);
		}
		katalyst_page_check( 1 === $iterations, $page->post_name . ': the main page loop did not render once.' );
	} finally {
		unset( $GLOBALS['posts'] );
		$GLOBALS['wp_query']     = $saved_query;
		$GLOBALS['wp_the_query'] = $saved_the_query;
		$GLOBALS['posts']        = &$saved_query->posts;
		$GLOBALS['post']         = $saved_post;
	}
}

$walk = static function ( array $blocks ) use ( &$walk ): void {
	foreach ( $blocks as $block ) {
		katalyst_page_check(
			null === $block['blockName']
			|| WP_Block_Type_Registry::get_instance()->is_registered( $block['blockName'] ),
			'The pattern contains an unregistered block.'
		);
		$walk( $block['innerBlocks'] );
	}
};
$existing =
	'<!-- wp:paragraph --><p>A manager\'s <strong>existing content</strong> &amp; a ' .
	'<a href="https://example.com/?a=1&amp;b=2">link</a>.</p><!-- /wp:paragraph -->' .
	"\n\n" .
	'<!-- wp:shortcode -->[example_shortcode]<!-- /wp:shortcode -->';

foreach ( custom_theme_editable_pages() as $slug => $settings ) {
	$content = custom_theme_page_block_content( $slug, '' );
	katalyst_page_check( ! is_wp_error( $content ), "$slug: could not load the pattern." );
	katalyst_page_check(
		! str_contains( wp_kses_post( $content ), '&amp;nearr;' ),
		"$slug: WordPress sanitization must not turn link arrows into literal entity text."
	);
	$sections = custom_theme_parse_seed_blocks( $content );
	katalyst_page_check( $settings['sections'] === count( $sections ), "$slug: wrong section count." );

	foreach ( $sections as $section ) {
		katalyst_page_check(
			'core/group' === $section['blockName']
			&& 'contentOnly' === $section['attrs']['templateLock']
			&& true === $section['attrs']['lock']['move']
			&& true === $section['attrs']['lock']['remove']
			&& ! empty( $section['attrs']['metadata']['name'] ),
			"$slug: every section must be named and protect its layout."
		);
	}
	$walk( $sections );

	$preserved = custom_theme_page_block_content( $slug, $existing );
	katalyst_page_check( ! is_wp_error( $preserved ), "$slug: supplementary content migration failed." );
	$preserved_blocks = custom_theme_parse_seed_blocks( $preserved );
	katalyst_page_check(
		str_contains( $preserved, $existing )
		&& count( $preserved_blocks ) === $settings['sections'] + 1
		&& custom_theme_block_has_class( $preserved_blocks[ $settings['supplementary_index'] ], 'katalyst-supplementary-content' ),
		"$slug: existing blocks must be preserved intact in their original position."
	);
	$edited = str_replace( 'Katalyst', 'Manager editing example', $content );
	katalyst_page_check(
		$edited === custom_theme_page_block_content( $slug, $edited )
		&& $preserved === custom_theme_page_block_content( $slug, $preserved ),
		"$slug: repeated migration must not reset edits or duplicate sections."
	);

	$rendered = do_blocks( $content );
	katalyst_page_check(
		1 === substr_count( $rendered, '<h1 ' ) && str_contains( $rendered, 'data-reveal=""' ),
		"$slug: the rendered page must retain one headline and scroll reveals."
	);
	if ( 'contact' !== $slug ) {
		katalyst_page_check( str_contains( $rendered, 'katalyst-gravity-cta__objects' ), "$slug: missing interactive CTA." );
	} else {
		katalyst_page_check(
			str_contains( $rendered, 'katalyst_enquiry_nonce' )
			&& str_contains( $rendered, 'katalyst_enquiry_action' )
			&& str_contains( $rendered, 'katalyst-embedded-enquiry' ),
			'Contact must keep the secure enquiry form.'
		);
	}

	$page_post = custom_theme_editable_page( $slug );
	katalyst_page_check( $page_post instanceof WP_Post, "$slug: local page is missing." );
	katalyst_page_check(
		'2' === get_post_meta( $page_post->ID, '_custom_theme_' . $slug . '_blocks_version', true )
		&& $settings['template'] === get_page_template_slug( $page_post->ID ),
		"$slug: page migration and template assignment must be complete."
	);
	custom_theme_migrate_editable_pages();
	katalyst_page_check(
		$page_post->post_content === get_post( $page_post->ID )->post_content,
		"$slug: a completed migration must never overwrite the saved page."
	);
	katalyst_page_check_main_loop( $page_post );
	WP_CLI::log( "$slug: sections, locks, preservation, rendering and idempotency passed." );
}

$forms = array();
foreach ( array( 'default', 'planner', 'embedded' ) as $variant ) {
	$form = do_shortcode( '[katalyst_project_form variant="' . $variant . '"]' );
	preg_match_all( '/\bname="([^"]+)"/', $form, $matches );
	$forms[ $variant ] = array_values( array_unique( $matches[1] ) );
	sort( $forms[ $variant ] );
}
katalyst_page_check(
	$forms['default'] === $forms['planner'] && $forms['default'] === $forms['embedded'],
	'The embedded enquiry form must retain all original form fields and security inputs.'
);
WP_CLI::success( 'All editable page content checks passed.' );
