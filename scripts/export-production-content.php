<?php
/**
 * Export published site content for the guarded production-to-local sync.
 *
 * This file is piped to PHP on production. It exports only public content and
 * intentionally excludes users, enquiries, options outside the allow-list,
 * revisions, drafts, private posts, and arbitrary post metadata.
 */

declare(strict_types=1);

/**
 * Stop the export with an actionable error.
 */
function katalyst_sync_export_error( string $message ): never {
	fwrite( STDERR, $message . PHP_EOL );
	exit( 1 );
}

$wordpress_root = getenv( 'WORDPRESS_ROOT' );

if ( ! is_string( $wordpress_root ) || '' === $wordpress_root ) {
	katalyst_sync_export_error( 'WORDPRESS_ROOT is required.' );
}

$wp_load = rtrim( $wordpress_root, '/' ) . '/wp-load.php';

if ( ! is_readable( $wp_load ) ) {
	katalyst_sync_export_error( sprintf( 'WordPress could not be loaded from %s.', $wp_load ) );
}

require $wp_load;

if ( 'local' === wp_get_environment_type() ) {
	katalyst_sync_export_error( 'Refusing to use a local WordPress site as the production source.' );
}

/**
 * Return the public post types that may be copied locally.
 *
 * @return array<int, string>
 */
function katalyst_sync_export_post_types(): array {
	$allowed = array( 'post', 'page', 'service', 'katalyst_project' );

	return array_values(
		array_filter(
			$allowed,
			static function ( string $post_type ): bool {
				$object = get_post_type_object( $post_type );

				return $object instanceof WP_Post_Type && $object->public && $object->can_export;
			}
		)
	);
}

/**
 * Add a term and its ancestors to the export set.
 *
 * @param array<string, array<string, mixed>> $records Exported terms keyed by taxonomy and ID.
 */
function katalyst_sync_export_add_term( WP_Term $term, array &$records ): void {
	$key = $term->taxonomy . ':' . $term->term_id;

	if ( isset( $records[ $key ] ) ) {
		return;
	}

	if ( $term->parent ) {
		$parent = get_term( $term->parent, $term->taxonomy );

		if ( $parent instanceof WP_Term ) {
			katalyst_sync_export_add_term( $parent, $records );
		}
	}

	$records[ $key ] = array(
		'source_id'        => (int) $term->term_id,
		'taxonomy'         => $term->taxonomy,
		'slug'             => $term->slug,
		'name'             => $term->name,
		'description'      => $term->description,
		'parent_source_id' => (int) $term->parent,
	);
}

/**
 * Collect media IDs from Gutenberg block attributes.
 *
 * @param array<int, array<string, mixed>> $blocks Parsed blocks.
 * @param array<int, bool>                 $media_ids Referenced media IDs.
 */
function katalyst_sync_export_block_media( array $blocks, array &$media_ids ): void {
	foreach ( $blocks as $block ) {
		$attributes = $block['attrs'] ?? array();

		if ( is_array( $attributes ) ) {
			$block_name  = $block['blockName'] ?? null;
			$scalar_keys = array( 'mediaId', 'backgroundId', 'posterId' );

			if (
				is_string( $block_name )
				&& in_array(
					$block_name,
					array(
						'core/audio',
						'core/cover',
						'core/file',
						'core/image',
						'core/media-text',
						'core/site-logo',
						'core/video',
					),
					true
				)
			) {
				$scalar_keys[] = 'id';
			}

			foreach ( $scalar_keys as $key ) {
				if ( isset( $attributes[ $key ] ) && is_numeric( $attributes[ $key ] ) ) {
					$media_ids[ (int) $attributes[ $key ] ] = true;
				}
			}

			if (
				'core/gallery' === $block_name
				&& isset( $attributes['ids'] )
				&& is_array( $attributes['ids'] )
			) {
				foreach ( $attributes['ids'] as $media_id ) {
					if ( is_numeric( $media_id ) ) {
						$media_ids[ (int) $media_id ] = true;
					}
				}
			}
		}

		$inner_blocks = $block['innerBlocks'] ?? array();

		if ( is_array( $inner_blocks ) && $inner_blocks ) {
			katalyst_sync_export_block_media( $inner_blocks, $media_ids );
		}
	}
}

/**
 * Collect media IDs from block markup, rendered classes, and gallery shortcodes.
 *
 * @param array<int, bool> $media_ids Referenced media IDs.
 */
function katalyst_sync_export_content_media( string $content, array &$media_ids ): void {
	katalyst_sync_export_block_media( parse_blocks( $content ), $media_ids );

	if ( preg_match_all( '/\bwp-image-([0-9]+)\b/', $content, $matches ) ) {
		foreach ( $matches[1] as $media_id ) {
			$media_ids[ (int) $media_id ] = true;
		}
	}

	if ( ! preg_match_all( '/\[gallery\b[^\]]*\]/i', $content, $gallery_matches ) ) {
		return;
	}

	foreach ( $gallery_matches[0] as $gallery_shortcode ) {
		if ( ! preg_match( '/^\[gallery\b(.*)\]$/is', $gallery_shortcode, $shortcode_match ) ) {
			continue;
		}

		$attributes = shortcode_parse_atts( $shortcode_match[1] );

		if ( ! is_array( $attributes ) ) {
			continue;
		}

		foreach ( array( 'ids', 'include', 'exclude' ) as $attribute ) {
			if ( ! isset( $attributes[ $attribute ] ) || ! is_string( $attributes[ $attribute ] ) ) {
				continue;
			}

			foreach ( wp_parse_id_list( $attributes[ $attribute ] ) as $media_id ) {
				$media_ids[ $media_id ] = true;
			}
		}
	}
}

$post_types       = katalyst_sync_export_post_types();
$posts            = get_posts(
	array(
		'post_type'              => $post_types,
		'post_status'            => 'publish',
		'has_password'           => false,
		'posts_per_page'         => -1,
		'orderby'                => 'ID',
		'order'                  => 'ASC',
		'suppress_filters'       => false,
		'no_found_rows'          => true,
		'update_post_meta_cache' => true,
		'update_post_term_cache' => true,
	)
);
$post_records      = array();
$term_records      = array();
$selected_post_ids = array();
$referenced_media  = array();
$searchable_content = '';

$posts = array_values(
	array_filter(
		$posts,
		static fn ( $post ): bool => $post instanceof WP_Post && '' === $post->post_password
	)
);

foreach ( $posts as $post ) {
	$selected_post_ids[ $post->ID ] = true;
}

foreach ( $posts as $post ) {
	$featured_media_id = (int) get_post_thumbnail_id( $post );

	if ( $featured_media_id ) {
		$referenced_media[ $featured_media_id ] = true;
	}

	katalyst_sync_export_content_media( $post->post_content, $referenced_media );
	katalyst_sync_export_content_media( $post->post_excerpt, $referenced_media );

	$post_terms = array();

	foreach ( get_object_taxonomies( $post->post_type, 'objects' ) as $taxonomy => $taxonomy_object ) {
		if ( ! $taxonomy_object instanceof WP_Taxonomy || ! $taxonomy_object->public ) {
			continue;
		}

		$terms = wp_get_object_terms( $post->ID, $taxonomy );

		if ( is_wp_error( $terms ) ) {
			katalyst_sync_export_error( $terms->get_error_message() );
		}

		$post_terms[ $taxonomy ] = array();

		foreach ( $terms as $term ) {
			if ( ! $term instanceof WP_Term ) {
				continue;
			}

			katalyst_sync_export_add_term( $term, $term_records );
			$post_terms[ $taxonomy ][] = (int) $term->term_id;
		}
	}

	$post_records[] = array(
		'source_id'                 => (int) $post->ID,
		'post_type'                 => $post->post_type,
		'slug'                      => $post->post_name,
		'path'                      => is_post_type_hierarchical( $post->post_type )
			? get_page_uri( $post )
			: $post->post_name,
		'title'                     => $post->post_title,
		'content'                   => $post->post_content,
		'excerpt'                   => $post->post_excerpt,
		'date_gmt'                  => $post->post_date_gmt,
		'modified_gmt'              => $post->post_modified_gmt,
		'parent_source_id'          => isset( $selected_post_ids[ $post->post_parent ] )
			? (int) $post->post_parent
			: 0,
		'menu_order'                => (int) $post->menu_order,
		'comment_status'            => $post->comment_status,
		'ping_status'               => $post->ping_status,
		'featured_media_source_id'  => $featured_media_id,
		'template'                  => (string) get_post_meta( $post->ID, '_wp_page_template', true ),
		'terms'                     => $post_terms,
	);

	$searchable_content .= "\n" . $post->post_content . "\n" . $post->post_excerpt;
}

foreach ( $term_records as $term_record ) {
	$searchable_content .= "\n" . $term_record['description'];
	katalyst_sync_export_content_media( $term_record['description'], $referenced_media );
}

$attachment_records = array();
$attachments        = get_posts(
	array(
		'post_type'              => 'attachment',
		'post_status'            => 'inherit',
		'posts_per_page'         => -1,
		'orderby'                => 'ID',
		'order'                  => 'ASC',
		'no_found_rows'          => true,
		'update_post_meta_cache' => true,
	)
);

foreach ( $attachments as $attachment ) {
	if ( ! $attachment instanceof WP_Post ) {
		continue;
	}

	$attached_file = (string) get_post_meta( $attachment->ID, '_wp_attached_file', true );
	$source_url    = wp_get_attachment_url( $attachment->ID );
	$file_stem     = preg_replace( '/\.[^.]+$/', '', $attached_file );
	$is_referenced = isset( $referenced_media[ $attachment->ID ] )
		|| isset( $selected_post_ids[ $attachment->post_parent ] )
		|| ( is_string( $source_url ) && str_contains( $searchable_content, $source_url ) )
		|| ( is_string( $file_stem ) && '' !== $file_stem && str_contains( $searchable_content, $file_stem ) );

	if ( ! $is_referenced || '' === $attached_file || ! is_string( $source_url ) || '' === $source_url ) {
		continue;
	}

	$attachment_records[] = array(
		'source_id'        => (int) $attachment->ID,
		'slug'             => $attachment->post_name,
		'title'            => $attachment->post_title,
		'caption'          => $attachment->post_excerpt,
		'description'      => $attachment->post_content,
		'alt_text'         => (string) get_post_meta( $attachment->ID, '_wp_attachment_image_alt', true ),
		'date_gmt'         => $attachment->post_date_gmt,
		'modified_gmt'     => $attachment->post_modified_gmt,
		'mime_type'        => $attachment->post_mime_type,
		'source_url'       => $source_url,
		'attached_file'    => $attached_file,
		'parent_source_id' => isset( $selected_post_ids[ $attachment->post_parent ] )
			? (int) $attachment->post_parent
			: 0,
	);
}

$menu_records   = array();
$menu_locations = get_nav_menu_locations();

foreach ( $menu_locations as $location => $menu_id ) {
	$menu_id = (int) $menu_id;
	$menu    = wp_get_nav_menu_object( $menu_id );

	if ( ! $menu instanceof WP_Term ) {
		continue;
	}

	if ( ! isset( $menu_records[ $menu_id ] ) ) {
		$menu_items       = wp_get_nav_menu_items( $menu_id ) ?: array();
		$allowed_item_ids = array();

		foreach ( $menu_items as $item ) {
			$object_source_id = (int) $item->object_id;

			if ( 'post_type' === $item->type && ! isset( $selected_post_ids[ $object_source_id ] ) ) {
				continue;
			}

			if ( 'post_type_archive' === $item->type ) {
				$post_type_object = get_post_type_object( $item->object );

				if ( ! $post_type_object instanceof WP_Post_Type || ! $post_type_object->public ) {
					continue;
				}
			}

			if ( 'taxonomy' === $item->type ) {
				$taxonomy_object = get_taxonomy( $item->object );
				$term            = get_term( $object_source_id, $item->object );

				if (
					! $taxonomy_object instanceof WP_Taxonomy
					|| ! $taxonomy_object->public
					|| ! $term instanceof WP_Term
				) {
					continue;
				}

				katalyst_sync_export_add_term( $term, $term_records );
			}

			$allowed_item_ids[ (int) $item->ID ] = true;
		}

		$menu_records[ $menu_id ] = array(
			'source_id' => $menu_id,
			'name'      => $menu->name,
			'slug'      => $menu->slug,
			'locations' => array(),
			'items'     => array(),
		);

		foreach ( $menu_items as $item ) {
			$object_source_id = (int) $item->object_id;

			if ( ! isset( $allowed_item_ids[ (int) $item->ID ] ) ) {
				continue;
			}

			$menu_records[ $menu_id ]['items'][] = array(
				'source_id'        => (int) $item->ID,
				'parent_source_id' => isset( $allowed_item_ids[ (int) $item->menu_item_parent ] )
					? (int) $item->menu_item_parent
					: 0,
				'order'            => (int) $item->menu_order,
				'type'             => $item->type,
				'object'           => $item->object,
				'object_source_id' => $object_source_id,
				'title'            => $item->title,
				'url'              => $item->url,
				'target'           => $item->target,
				'attr_title'       => $item->attr_title,
				'description'      => $item->description,
				'classes'          => array_values( array_filter( (array) $item->classes, 'is_string' ) ),
				'xfn'              => $item->xfn,
			);
		}
	}

	$menu_records[ $menu_id ]['locations'][] = (string) $location;
}

$uploads = wp_get_upload_dir();
$bundle  = array(
	'schema_version' => 1,
	'generated_at'   => gmdate( DATE_ATOM ),
	'source'         => array(
		'home_url'         => home_url( '/' ),
		'site_url'         => site_url( '/' ),
		'uploads_base_url' => $uploads['baseurl'],
	),
	'settings'       => array(
		'blogname'                => get_option( 'blogname' ),
		'blogdescription'         => get_option( 'blogdescription' ),
		'show_on_front'           => get_option( 'show_on_front' ),
		'page_on_front_source_id' => isset( $selected_post_ids[ (int) get_option( 'page_on_front' ) ] )
			? (int) get_option( 'page_on_front' )
			: 0,
		'page_for_posts_source_id' => isset( $selected_post_ids[ (int) get_option( 'page_for_posts' ) ] )
			? (int) get_option( 'page_for_posts' )
			: 0,
		'permalink_structure'     => get_option( 'permalink_structure' ),
	),
	'terms'          => array_values( $term_records ),
	'media'          => $attachment_records,
	'posts'          => $post_records,
	'menus'          => array_values( $menu_records ),
);
$json    = wp_json_encode(
	$bundle,
	JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT
);

if ( ! is_string( $json ) ) {
	katalyst_sync_export_error( 'The public content bundle could not be encoded.' );
}

echo $json, PHP_EOL;
