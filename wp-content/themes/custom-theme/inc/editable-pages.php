<?php
/**
 * One-time conversion of the main pages to editable Gutenberg content.
 *
 * @package CustomTheme
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * @return array<string, array{sections: int, supplementary_index: int, template: string}>
 */
function custom_theme_editable_pages(): array {
	return array(
		'home'     => array( 'sections' => 12, 'supplementary_index' => 11, 'template' => 'front-page.php' ),
		'about'    => array( 'sections' => 5, 'supplementary_index' => 4, 'template' => 'page-about.php' ),
		'services' => array( 'sections' => 6, 'supplementary_index' => 4, 'template' => 'page-services.php' ),
		'work'     => array( 'sections' => 3, 'supplementary_index' => 2, 'template' => 'page-work.php' ),
		'contact'  => array( 'sections' => 3, 'supplementary_index' => 3, 'template' => 'page-contact.php' ),
		'team'     => array( 'sections' => 4, 'supplementary_index' => 3, 'template' => 'page-team.php' ),
	);
}

function custom_theme_editable_page( string $slug ): ?WP_Post {
	$page = 'home' === $slug && 'page' === get_option( 'show_on_front' )
		? get_post( (int) get_option( 'page_on_front' ) )
		: get_page_by_path( $slug, OBJECT, 'page' );

	return $page instanceof WP_Post && 'page' === $page->post_type ? $page : null;
}

/**
 * Preserve existing blocks and place supplementary content where it was rendered.
 *
 * @return string|WP_Error
 */
function custom_theme_page_block_content( string $slug, string $existing_content ) {
	$pages = custom_theme_editable_pages();

	if ( ! isset( $pages[ $slug ] ) ) {
		return new WP_Error( 'custom_theme_unknown_page', __( 'This page has no editable layout definition.', 'custom-theme' ) );
	}

	foreach ( custom_theme_parse_seed_blocks( $existing_content ) as $block ) {
		if (
			custom_theme_block_has_class( $block, 'katalyst-page-section' )
			|| custom_theme_block_has_class( $block, 'katalyst-about-section' )
			|| custom_theme_block_has_class( $block, 'katalyst-team-section' )
		) {
			return $existing_content;
		}
	}

	$blocks = custom_theme_pattern_blocks( $slug . '-page' );

	if ( count( $blocks ) !== $pages[ $slug ]['sections'] ) {
		return new WP_Error(
			'custom_theme_page_pattern_invalid',
			sprintf(
				/* translators: %s: page slug. */
				__( 'The %s page pattern is missing or incomplete. Existing content has not been changed.', 'custom-theme' ),
				$slug
			)
		);
	}

	if ( '' !== trim( $existing_content ) ) {
		$additional_content =
			'<!-- wp:group {"tagName":"section","align":"full","className":"katalyst-reference-section katalyst-supplementary-content","metadata":{"name":"Additional page content"},"layout":{"type":"default"}} -->' .
			'<section class="wp-block-group alignfull katalyst-reference-section katalyst-supplementary-content">' .
			'<!-- wp:group {"className":"katalyst-shell katalyst-prose","layout":{"type":"default"}} -->' .
			'<div class="wp-block-group katalyst-shell katalyst-prose">' .
			$existing_content .
			'</div><!-- /wp:group --></section><!-- /wp:group -->';

		array_splice(
			$blocks,
			$pages[ $slug ]['supplementary_index'],
			0,
			custom_theme_parse_seed_blocks( $additional_content )
		);
	}

	return serialize_blocks( $blocks );
}

function custom_theme_migrate_editable_pages(): void {
	$schema_version = 2;

	foreach ( custom_theme_editable_pages() as $slug => $settings ) {
		$page = custom_theme_editable_page( $slug );

		if ( ! $page ) {
			continue;
		}

		$version_key       = '_custom_theme_' . $slug . '_blocks_version';
		$installed_version = (int) get_post_meta( $page->ID, $version_key, true );

		if ( $installed_version >= $schema_version ) {
			continue;
		}

		// Version 1 already contains manager edits, including intentionally empty pages.
		if ( 0 === $installed_version ) {
			$content = custom_theme_page_block_content( $slug, $page->post_content );

			if ( is_wp_error( $content ) ) {
				wp_trigger_error( __FUNCTION__, $content->get_error_message(), E_USER_WARNING );
				continue;
			}

			if ( $content !== $page->post_content ) {
				$result = wp_update_post(
					array(
						'ID'           => $page->ID,
						'post_content' => wp_slash( $content ),
					),
					true
				);

				if ( is_wp_error( $result ) ) {
					wp_trigger_error( __FUNCTION__, $result->get_error_message(), E_USER_WARNING );
					continue;
				}
			}
		}

		if ( in_array( get_page_template_slug( $page->ID ), array( '', 'default' ), true ) ) {
			update_post_meta( $page->ID, '_wp_page_template', $settings['template'] );

			if ( $settings['template'] !== get_page_template_slug( $page->ID ) ) {
				wp_trigger_error( __FUNCTION__, __( 'Could not save the editable page template.', 'custom-theme' ), E_USER_WARNING );
				continue;
			}
		}

		update_post_meta( $page->ID, $version_key, (string) $schema_version );

		if ( $schema_version !== (int) get_post_meta( $page->ID, $version_key, true ) ) {
			wp_trigger_error( __FUNCTION__, __( 'Could not record the completed page content migration.', 'custom-theme' ), E_USER_WARNING );
		}
	}
}
add_action( 'init', 'custom_theme_migrate_editable_pages', 40 );

/**
 * Add runtime-only motion attributes without making saved blocks invalid.
 *
 * @param array<string, mixed> $block Parsed block.
 */
function custom_theme_render_block_motion( string $content, array $block ): string {
	$reveal     = custom_theme_block_has_class( $block, 'katalyst-block-reveal' );
	$hero_media = custom_theme_block_has_class( $block, 'katalyst-reference-hero__media' );
	$decorative = $hero_media
		|| custom_theme_block_has_class( $block, 'katalyst-parallax-divider' )
		|| custom_theme_block_has_class( $block, 'katalyst-tech-initial' );

	if ( ! $reveal && ! $decorative ) {
		return $content;
	}

	$html = new WP_HTML_Tag_Processor( $content );

	if ( $html->next_tag() ) {
		if ( $reveal ) {
			$html->set_attribute( 'data-reveal', '' );
		}
		if ( $hero_media ) {
			$html->set_attribute( 'data-hero-media', '' );
		}
		if ( $decorative ) {
			$html->set_attribute( 'aria-hidden', 'true' );
		}
	}

	return $html->get_updated_html();
}
add_filter( 'render_block', 'custom_theme_render_block_motion', 10, 2 );
