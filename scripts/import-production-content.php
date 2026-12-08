<?php
/**
 * Import the allow-listed production content bundle into local WordPress.
 *
 * Run through scripts/sync-production-content.sh rather than invoking directly.
 */

$site_host = wp_parse_url( home_url(), PHP_URL_HOST );

if (
	! defined( 'WP_CLI' )
	|| ! WP_CLI
	|| 'local' !== wp_get_environment_type()
	|| ! in_array( $site_host, array( 'localhost', '127.0.0.1' ), true )
) {
	throw new RuntimeException( 'This importer only runs through WP-CLI on the local WordPress site.' );
}

/**
 * Read a required string field.
 *
 * @param array<string, mixed> $record Source record.
 */
function katalyst_sync_import_string( array $record, string $key ): string {
	$value = $record[ $key ] ?? null;

	if ( ! is_string( $value ) ) {
		throw new RuntimeException( sprintf( 'The bundle field %s must be a string.', $key ) );
	}

	return $value;
}

/**
 * Read a required integer field.
 *
 * @param array<string, mixed> $record Source record.
 */
function katalyst_sync_import_int( array $record, string $key ): int {
	$value = $record[ $key ] ?? null;

	if ( ! is_int( $value ) && ! is_numeric( $value ) ) {
		throw new RuntimeException( sprintf( 'The bundle field %s must be an integer.', $key ) );
	}

	return (int) $value;
}

/**
 * Turn a GMT date into the local WordPress date.
 */
function katalyst_sync_import_local_date( string $date_gmt ): string {
	if ( '' === $date_gmt || '0000-00-00 00:00:00' === $date_gmt ) {
		return current_time( 'mysql' );
	}

	return get_date_from_gmt( $date_gmt );
}

/**
 * Preserve the production modification timestamp after WordPress write hooks run.
 */
function katalyst_sync_import_modified_date( int $post_id, string $modified_gmt ): void {
	if ( '' === $modified_gmt || '0000-00-00 00:00:00' === $modified_gmt ) {
		return;
	}

	global $wpdb;

	$result = $wpdb->update(
		$wpdb->posts,
		array(
			'post_modified'     => get_date_from_gmt( $modified_gmt ),
			'post_modified_gmt' => $modified_gmt,
		),
		array( 'ID' => $post_id ),
		array( '%s', '%s' ),
		array( '%d' )
	);

	if ( false === $result ) {
		throw new RuntimeException( sprintf( 'Could not preserve the modified date for post %d.', $post_id ) );
	}

	clean_post_cache( $post_id );
}

/**
 * Find a local post already linked to a production record, then fall back to its slug.
 */
function katalyst_sync_import_find_post(
	string $source_home,
	int $source_id,
	string $post_type,
	string $slug,
	string $path
): ?WP_Post {
	$matches = get_posts(
		array(
			'post_type'              => $post_type,
			'post_status'            => 'any',
			'posts_per_page'         => 1,
			'orderby'                => 'ID',
			'order'                  => 'ASC',
			'no_found_rows'          => true,
			'suppress_filters'       => false,
			'update_post_meta_cache' => true,
			'meta_query'             => array(
				'relation' => 'AND',
				array(
					'key'   => '_katalyst_sync_source_home',
					'value' => $source_home,
				),
				array(
					'key'   => '_katalyst_sync_source_id',
					'value' => $source_id,
					'type'  => 'NUMERIC',
				),
			),
		)
	);

	$linked = isset( $matches[0] ) && $matches[0] instanceof WP_Post ? $matches[0] : null;

	if ( is_post_type_hierarchical( $post_type ) ) {
		$path_match = get_page_by_path( $path, OBJECT, $post_type );
	} else {
		$matches = get_posts(
			array(
				'name'             => $slug,
				'post_type'        => $post_type,
				'post_status'      => 'any',
				'posts_per_page'   => 1,
				'orderby'          => 'ID',
				'order'            => 'ASC',
				'no_found_rows'    => true,
				'suppress_filters' => false,
			)
		);
		$path_match = $matches[0] ?? null;
	}

	if ( $linked instanceof WP_Post ) {
		if ( 'publish' !== $linked->post_status || '' !== $linked->post_password ) {
			throw new RuntimeException(
				sprintf(
					'Production %s %d is linked to a non-public local record; publish or remove that local conflict first.',
					$post_type,
					$source_id
				)
			);
		}

		if ( $path_match instanceof WP_Post && $path_match->ID !== $linked->ID ) {
			throw new RuntimeException(
				sprintf( 'Local %s path "%s" is occupied by another record.', $post_type, $path )
			);
		}

		return $linked;
	}

	if ( ! $path_match instanceof WP_Post ) {
		return null;
	}

	if ( 'publish' !== $path_match->post_status || '' !== $path_match->post_password ) {
		throw new RuntimeException(
			sprintf(
				'Local %s path "%s" is non-public and will not be overwritten.',
				$post_type,
				$path
			)
		);
	}

	return $path_match;
}

/**
 * Find a local term by its production marker, then fall back to its slug.
 */
function katalyst_sync_import_find_term(
	string $source_home,
	int $source_id,
	string $taxonomy,
	string $slug
): ?WP_Term {
	$matches = get_terms(
		array(
			'taxonomy'   => $taxonomy,
			'hide_empty' => false,
			'number'     => 1,
			'meta_query' => array(
				'relation' => 'AND',
				array(
					'key'   => '_katalyst_sync_source_home',
					'value' => $source_home,
				),
				array(
					'key'   => '_katalyst_sync_source_id',
					'value' => $source_id,
					'type'  => 'NUMERIC',
				),
			),
		)
	);

	if ( is_wp_error( $matches ) ) {
		throw new RuntimeException( $matches->get_error_message() );
	}

	if ( isset( $matches[0] ) && $matches[0] instanceof WP_Term ) {
		return $matches[0];
	}

	$term = get_term_by( 'slug', $slug, $taxonomy );

	return $term instanceof WP_Term ? $term : null;
}

/**
 * Find a synchronized menu, adopting an existing menu only from its target location.
 *
 * @param array<int, string> $locations Exported theme locations.
 */
function katalyst_sync_import_find_menu(
	string $source_home,
	int $source_id,
	string $slug,
	string $name,
	array $locations
): ?WP_Term {
	$matches = get_terms(
		array(
			'taxonomy'   => 'nav_menu',
			'hide_empty' => false,
			'number'     => 1,
			'meta_query' => array(
				'relation' => 'AND',
				array(
					'key'   => '_katalyst_sync_source_home',
					'value' => $source_home,
				),
				array(
					'key'   => '_katalyst_sync_source_id',
					'value' => $source_id,
					'type'  => 'NUMERIC',
				),
			),
		)
	);

	if ( is_wp_error( $matches ) ) {
		throw new RuntimeException( $matches->get_error_message() );
	}

	if ( isset( $matches[0] ) && $matches[0] instanceof WP_Term ) {
		return $matches[0];
	}

	$menu = wp_get_nav_menu_object( $slug );

	if ( ! $menu instanceof WP_Term ) {
		$menu = wp_get_nav_menu_object( $name );
	}

	if ( ! $menu instanceof WP_Term ) {
		return null;
	}

	$current_locations = get_nav_menu_locations();

	foreach ( $locations as $location ) {
		if (
			is_string( $location )
			&& isset( $current_locations[ $location ] )
			&& (int) $current_locations[ $location ] === (int) $menu->term_id
		) {
			return $menu;
		}
	}

	throw new RuntimeException(
		sprintf(
			'Local menu "%s" conflicts with production but is not assigned to the synchronized location.',
			$menu->name
		)
	);
}

/**
 * Find a local attachment by its production marker or relative upload path.
 */
function katalyst_sync_import_find_media(
	string $source_home,
	int $source_id,
	string $attached_file
): ?WP_Post {
	$matches = get_posts(
		array(
			'post_type'              => 'attachment',
			'post_status'            => 'inherit',
			'posts_per_page'         => 1,
			'orderby'                => 'ID',
			'order'                  => 'ASC',
			'no_found_rows'          => true,
			'update_post_meta_cache' => true,
			'meta_query'             => array(
				'relation' => 'AND',
				array(
					'key'   => '_katalyst_sync_source_home',
					'value' => $source_home,
				),
				array(
					'key'   => '_katalyst_sync_source_id',
					'value' => $source_id,
					'type'  => 'NUMERIC',
				),
			),
		)
	);

	if ( isset( $matches[0] ) && $matches[0] instanceof WP_Post ) {
		return $matches[0];
	}

	global $wpdb;

	$post_id = $wpdb->get_var(
		$wpdb->prepare(
			"SELECT post_id FROM {$wpdb->postmeta}
			WHERE meta_key = '_wp_attached_file'
			AND meta_value = %s
			ORDER BY post_id ASC
			LIMIT 1",
			$attached_file
		)
	);

	if ( ! $post_id ) {
		return null;
	}

	$post = get_post( (int) $post_id );

	return $post instanceof WP_Post && 'attachment' === $post->post_type ? $post : null;
}

/**
 * Validate an uploads-relative file path from production.
 */
function katalyst_sync_import_media_path( string $path ): string {
	$path = ltrim( str_replace( '\\', '/', $path ), '/' );

	if (
		'' === $path
		|| str_contains( $path, "\0" )
		|| preg_match( '#(^|/)\.\.(/|$)#', $path )
	) {
		throw new RuntimeException( sprintf( 'Unsafe media path in the bundle: %s', $path ) );
	}

	return $path;
}

/**
 * Download a production media file into the matching local uploads path.
 */
function katalyst_sync_import_download_media(
	string $source_url,
	string $source_uploads_url,
	string $destination,
	string $expected_mime_type
): void {
	if ( ! str_starts_with( $source_url, trailingslashit( $source_uploads_url ) ) ) {
		throw new RuntimeException( sprintf( 'Media URL is outside the production uploads directory: %s', $source_url ) );
	}

	$filename           = strtolower( wp_basename( $destination ) );
	$filename_parts     = array_filter( explode( '.', $filename ) );
	$blocked_extensions = array(
		'cgi',
		'htaccess',
		'ini',
		'phar',
		'php',
		'php3',
		'php4',
		'php5',
		'php7',
		'php8',
		'phtml',
		'pl',
		'py',
		'sh',
	);

	if (
		'.htaccess' === $filename
		|| '.user.ini' === $filename
		|| 'web.config' === $filename
		|| array_intersect( $filename_parts, $blocked_extensions )
	) {
		throw new RuntimeException( sprintf( 'Executable or server configuration media is not allowed: %s', $filename ) );
	}

	if ( ! wp_mkdir_p( dirname( $destination ) ) ) {
		throw new RuntimeException( sprintf( 'Could not create the local media directory for %s.', $destination ) );
	}

	$temporary_file = download_url( $source_url, 300 );

	if ( is_wp_error( $temporary_file ) ) {
		throw new RuntimeException( $temporary_file->get_error_message() );
	}

	$checked_file = wp_check_filetype_and_ext(
		$temporary_file,
		$filename,
		get_allowed_mime_types()
	);
	$checked_mime = $checked_file['type'] ?? false;

	if (
		empty( $checked_file['ext'] )
		|| ! is_string( $checked_mime )
		|| $checked_mime !== sanitize_mime_type( $expected_mime_type )
	) {
		if ( is_file( $temporary_file ) ) {
			unlink( $temporary_file );
		}

		throw new RuntimeException( sprintf( 'Production media failed file type validation: %s', $filename ) );
	}

	$staged_file = $destination . '.katalyst-sync-' . wp_generate_password( 12, false, false );

	try {
		if ( ! copy( $temporary_file, $staged_file ) ) {
			throw new RuntimeException( sprintf( 'Could not stage the local media file %s.', $destination ) );
		}

		chmod( $staged_file, 0644 );

		if ( ! rename( $staged_file, $destination ) ) {
			throw new RuntimeException( sprintf( 'Could not replace the local media file %s.', $destination ) );
		}
	} finally {
		if ( is_file( $temporary_file ) ) {
			unlink( $temporary_file );
		}

		if ( is_file( $staged_file ) ) {
			unlink( $staged_file );
		}
	}
}

/**
 * Rewrite media IDs only in block attributes that represent attachments.
 *
 * @param array<int, array<string, mixed>> $blocks Parsed Gutenberg blocks.
 * @param array<int, int>                  $media_map Production attachment ID to local ID.
 * @return array<int, array<string, mixed>>
 */
function katalyst_sync_import_rewrite_block_media( array $blocks, array $media_map ): array {
	foreach ( $blocks as $index => $block ) {
		$attributes  = $block['attrs'] ?? array();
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

		if ( is_array( $attributes ) ) {
			foreach ( $scalar_keys as $key ) {
				if ( isset( $attributes[ $key ] ) && is_numeric( $attributes[ $key ] ) ) {
					$source_id = (int) $attributes[ $key ];

					if ( isset( $media_map[ $source_id ] ) ) {
						$attributes[ $key ] = $media_map[ $source_id ];
					}
				}
			}

			if (
				'core/gallery' === $block_name
				&& isset( $attributes['ids'] )
				&& is_array( $attributes['ids'] )
			) {
				$attributes['ids'] = array_map(
					static function ( $source_id ) use ( $media_map ) {
						$source_id = (int) $source_id;

						return $media_map[ $source_id ] ?? $source_id;
					},
					$attributes['ids']
				);
			}

			$blocks[ $index ]['attrs'] = $attributes;
		}

		$inner_blocks = $block['innerBlocks'] ?? array();

		if ( is_array( $inner_blocks ) && $inner_blocks ) {
			$blocks[ $index ]['innerBlocks'] = katalyst_sync_import_rewrite_block_media(
				$inner_blocks,
				$media_map
			);
		}
	}

	return $blocks;
}

/**
 * Rewrite production URLs and attachment IDs for local WordPress.
 *
 * @param array<int, int> $media_map Production attachment ID to local attachment ID.
 */
function katalyst_sync_import_rewrite_content(
	string $content,
	string $source_home,
	string $source_site,
	string $source_uploads,
	string $local_home,
	string $local_site,
	string $local_uploads,
	array $media_map
): string {
	$content = str_replace(
		array(
			untrailingslashit( $source_uploads ),
			untrailingslashit( $source_home ),
			untrailingslashit( $source_site ),
		),
		array(
			untrailingslashit( $local_uploads ),
			untrailingslashit( $local_home ),
			untrailingslashit( $local_site ),
		),
		$content
	);

	$replace_id = static fn ( int $source_id ): int => $media_map[ $source_id ] ?? $source_id;
	$blocks     = parse_blocks( $content );

	if ( $blocks ) {
		$content = serialize_blocks(
			katalyst_sync_import_rewrite_block_media( $blocks, $media_map )
		);
	}

	$content = preg_replace_callback(
		'/\b(wp-image-|attachment_)([0-9]+)\b/',
		static fn ( array $match ): string => $match[1] . $replace_id( (int) $match[2] ),
		$content
	) ?? $content;
	$content = preg_replace_callback(
		'/\[gallery\b[^\]]*\]/i',
		static function ( array $gallery ) use ( $replace_id ): string {
			return preg_replace_callback(
				'/(\b(?:ids|include|exclude)\s*=\s*)(?:"([^"]*)"|\'([^\']*)\'|([^\s\]]+))/i',
				static function ( array $attribute ) use ( $replace_id ): string {
					$raw_value = substr( $attribute[0], strlen( $attribute[1] ) );
					$quote     = in_array( $raw_value[0] ?? '', array( '"', "'" ), true )
						? $raw_value[0]
						: '';
					$value     = $quote ? substr( $raw_value, 1, -1 ) : $raw_value;
					$ids = preg_replace_callback(
						'/[0-9]+/',
						static fn ( array $id ): string => (string) $replace_id( (int) $id[0] ),
						$value
					);

					return $attribute[1] . $quote . $ids . $quote;
				},
				$gallery[0]
			) ?? $gallery[0];
		},
		$content
	) ?? $content;

	return $content;
}

/**
 * Build WP menu item arguments from an exported item.
 *
 * @param array<string, mixed> $item Exported menu item.
 * @param array<string, int>   $post_map Production post key to local ID.
 * @param array<string, int>   $term_map Production term key to local ID.
 */
function katalyst_sync_import_menu_item_args(
	array $item,
	array $post_map,
	array $term_map,
	string $source_home,
	string $local_home,
	int $parent_id
): array {
	$type             = katalyst_sync_import_string( $item, 'type' );
	$object           = katalyst_sync_import_string( $item, 'object' );
	$object_source_id = katalyst_sync_import_int( $item, 'object_source_id' );
	$object_id        = 0;

	if ( 'post_type' === $type ) {
		$key = $object . ':' . $object_source_id;

		if ( ! isset( $post_map[ $key ] ) ) {
			throw new RuntimeException( sprintf( 'Menu item target is missing from the post map: %s.', $key ) );
		}

		$object_id = $post_map[ $key ];
	} elseif ( 'taxonomy' === $type ) {
		$key = $object . ':' . $object_source_id;

		if ( ! isset( $term_map[ $key ] ) ) {
			throw new RuntimeException( sprintf( 'Menu item target is missing from the term map: %s.', $key ) );
		}

		$object_id = $term_map[ $key ];
	} elseif ( 'post_type_archive' === $type ) {
		$post_type_object = get_post_type_object( $object );

		if ( ! $post_type_object instanceof WP_Post_Type || ! $post_type_object->public ) {
			throw new RuntimeException( sprintf( 'Menu archive post type is unavailable locally: %s.', $object ) );
		}
	}

	$classes = $item['classes'] ?? array();

	return array(
		'menu-item-db-id'       => 0,
		'menu-item-object-id'   => $object_id,
		'menu-item-object'      => $object,
		'menu-item-parent-id'   => $parent_id,
		'menu-item-position'    => katalyst_sync_import_int( $item, 'order' ),
		'menu-item-type'        => $type,
		'menu-item-title'       => katalyst_sync_import_string( $item, 'title' ),
		'menu-item-url'         => str_replace(
			untrailingslashit( $source_home ),
			untrailingslashit( $local_home ),
			katalyst_sync_import_string( $item, 'url' )
		),
		'menu-item-description' => katalyst_sync_import_string( $item, 'description' ),
		'menu-item-attr-title'  => katalyst_sync_import_string( $item, 'attr_title' ),
		'menu-item-target'      => katalyst_sync_import_string( $item, 'target' ),
		'menu-item-classes'     => is_array( $classes )
			? implode( ' ', array_filter( $classes, 'is_string' ) )
			: '',
		'menu-item-xfn'         => katalyst_sync_import_string( $item, 'xfn' ),
		'menu-item-status'      => 'publish',
	);
}

/**
 * Order exported posts so every hierarchical parent is imported first.
 *
 * @param array<int, array<string, mixed>> $posts Exported posts.
 * @return array<int, array<string, mixed>>
 */
function katalyst_sync_import_order_posts( array $posts ): array {
	$pending  = array();
	$resolved = array();
	$ordered  = array();

	foreach ( $posts as $post ) {
		$post_type = katalyst_sync_import_string( $post, 'post_type' );
		$source_id = katalyst_sync_import_int( $post, 'source_id' );
		$key       = $post_type . ':' . $source_id;

		if ( isset( $pending[ $key ] ) ) {
			throw new RuntimeException( sprintf( 'Duplicate production post key: %s.', $key ) );
		}

		$pending[ $key ] = $post;
	}

	while ( $pending ) {
		$progress = false;

		foreach ( $pending as $key => $post ) {
			$parent_source_id = katalyst_sync_import_int( $post, 'parent_source_id' );
			$post_type        = katalyst_sync_import_string( $post, 'post_type' );

			if ( $parent_source_id ) {
				$parent_key = $post_type . ':' . $parent_source_id;

				if ( ! isset( $pending[ $parent_key ] ) && ! isset( $resolved[ $parent_key ] ) ) {
					throw new RuntimeException( sprintf( 'Production post %s has a missing parent.', $key ) );
				}

				if ( ! isset( $resolved[ $parent_key ] ) ) {
					continue;
				}
			}

			$ordered[]        = $post;
			$resolved[ $key ] = true;
			unset( $pending[ $key ] );
			$progress = true;
		}

		if ( ! $progress ) {
			throw new RuntimeException( 'The production content contains a circular parent relationship.' );
		}
	}

	return $ordered;
}

$bundle_path = getenv( 'KATALYST_SYNC_BUNDLE' );
$dry_run     = '1' === getenv( 'KATALYST_SYNC_DRY_RUN' );

try {
	if ( ! is_string( $bundle_path ) || '' === $bundle_path || ! is_readable( $bundle_path ) ) {
		throw new RuntimeException( 'KATALYST_SYNC_BUNDLE must point to a readable JSON bundle.' );
	}

	$bundle_json = file_get_contents( $bundle_path );

	if ( false === $bundle_json ) {
		throw new RuntimeException( 'The production content bundle could not be read.' );
	}

	$bundle = json_decode( $bundle_json, true, 512, JSON_THROW_ON_ERROR );

	if ( ! is_array( $bundle ) || 1 !== ( $bundle['schema_version'] ?? null ) ) {
		throw new RuntimeException( 'The production content bundle has an unsupported schema.' );
	}

	$source   = $bundle['source'] ?? null;
	$settings = $bundle['settings'] ?? null;
	$terms    = $bundle['terms'] ?? null;
	$media    = $bundle['media'] ?? null;
	$posts    = $bundle['posts'] ?? null;
	$menus    = $bundle['menus'] ?? null;

	if (
		! is_array( $source )
		|| ! is_array( $settings )
		|| ! is_array( $terms )
		|| ! is_array( $media )
		|| ! is_array( $posts )
		|| ! is_array( $menus )
	) {
		throw new RuntimeException( 'The production content bundle is incomplete.' );
	}

	$source_home    = trailingslashit( katalyst_sync_import_string( $source, 'home_url' ) );
	$source_site    = trailingslashit( katalyst_sync_import_string( $source, 'site_url' ) );
	$source_uploads = untrailingslashit( katalyst_sync_import_string( $source, 'uploads_base_url' ) );
	$local_home     = trailingslashit( home_url( '/' ) );
	$local_site     = trailingslashit( site_url( '/' ) );
	$local_upload   = wp_get_upload_dir();

	if ( $source_home === $local_home ) {
		throw new RuntimeException( 'The source and destination URLs are identical; refusing to sync.' );
	}

	if ( ! empty( $local_upload['error'] ) ) {
		throw new RuntimeException( (string) $local_upload['error'] );
	}

	$term_keys = array();
	foreach ( $terms as $term ) {
		if ( ! is_array( $term ) ) {
			throw new RuntimeException( 'Every exported term must be an object.' );
		}

		$taxonomy = katalyst_sync_import_string( $term, 'taxonomy' );

		if ( ! taxonomy_exists( $taxonomy ) ) {
			throw new RuntimeException(
				sprintf( 'Activate the Katalyst theme (or the extension providing the %s taxonomy) before syncing.', $taxonomy )
			);
		}

		$source_id = katalyst_sync_import_int( $term, 'source_id' );
		katalyst_sync_import_string( $term, 'slug' );
		katalyst_sync_import_string( $term, 'name' );
		katalyst_sync_import_string( $term, 'description' );
		$term_keys[ $taxonomy . ':' . $source_id ] = true;
	}

	foreach ( $terms as $term ) {
		$parent_source_id = katalyst_sync_import_int( $term, 'parent_source_id' );

		if (
			$parent_source_id
			&& ! isset(
				$term_keys[
					katalyst_sync_import_string( $term, 'taxonomy' ) . ':' . $parent_source_id
				]
			)
		) {
			throw new RuntimeException( 'The production content contains a term with a missing parent.' );
		}
	}

	$media_ids = array();

	foreach ( $media as $attachment ) {
		if ( ! is_array( $attachment ) ) {
			throw new RuntimeException( 'Every exported media record must be an object.' );
		}

		$source_id = katalyst_sync_import_int( $attachment, 'source_id' );

		if ( isset( $media_ids[ $source_id ] ) ) {
			throw new RuntimeException( sprintf( 'Duplicate production media ID: %d.', $source_id ) );
		}

		$media_ids[ $source_id ] = true;
		katalyst_sync_import_media_path( katalyst_sync_import_string( $attachment, 'attached_file' ) );
		$source_url = katalyst_sync_import_string( $attachment, 'source_url' );

		if ( ! str_starts_with( $source_url, trailingslashit( $source_uploads ) ) ) {
			throw new RuntimeException( sprintf( 'Media URL is outside the production uploads directory: %s', $source_url ) );
		}

		foreach (
			array( 'slug', 'title', 'caption', 'description', 'alt_text', 'date_gmt', 'modified_gmt', 'mime_type' )
			as $field
		) {
			katalyst_sync_import_string( $attachment, $field );
		}
	}

	$post_keys       = array();
	$post_source_ids = array();

	foreach ( $posts as $post ) {
		if ( ! is_array( $post ) ) {
			throw new RuntimeException( 'Every exported post must be an object.' );
		}

		$post_type = katalyst_sync_import_string( $post, 'post_type' );

		if ( ! post_type_exists( $post_type ) ) {
			throw new RuntimeException(
				sprintf( 'Activate the Katalyst theme (or the extension providing the %s post type) before syncing.', $post_type )
			);
		}

		$source_id = katalyst_sync_import_int( $post, 'source_id' );
		$key       = $post_type . ':' . $source_id;

		if ( isset( $post_keys[ $key ] ) || isset( $post_source_ids[ $source_id ] ) ) {
			throw new RuntimeException( sprintf( 'Duplicate production post ID: %d.', $source_id ) );
		}

		$post_keys[ $key ]             = true;
		$post_source_ids[ $source_id ] = true;

		foreach (
			array(
				'slug',
				'path',
				'title',
				'content',
				'excerpt',
				'date_gmt',
				'modified_gmt',
				'comment_status',
				'ping_status',
				'template',
			) as $field
		) {
			katalyst_sync_import_string( $post, $field );
		}

		katalyst_sync_import_int( $post, 'parent_source_id' );
		katalyst_sync_import_int( $post, 'menu_order' );
		katalyst_sync_import_int( $post, 'featured_media_source_id' );
	}

	$posts = katalyst_sync_import_order_posts( $posts );

	foreach ( $posts as $post ) {
		$post_type        = katalyst_sync_import_string( $post, 'post_type' );
		$source_id        = katalyst_sync_import_int( $post, 'source_id' );
		$featured_media   = katalyst_sync_import_int( $post, 'featured_media_source_id' );
		$parent_source_id = katalyst_sync_import_int( $post, 'parent_source_id' );

		if ( $parent_source_id && ! isset( $post_keys[ $post_type . ':' . $parent_source_id ] ) ) {
			throw new RuntimeException( sprintf( 'Production post %d has a missing parent.', $source_id ) );
		}

		if ( $featured_media && ! isset( $media_ids[ $featured_media ] ) ) {
			throw new RuntimeException( sprintf( 'Featured media %d was not exported.', $featured_media ) );
		}

		$post_terms = $post['terms'] ?? null;

		if ( ! is_array( $post_terms ) ) {
			throw new RuntimeException( sprintf( 'Terms for production post %d are invalid.', $source_id ) );
		}

		foreach ( $post_terms as $taxonomy => $source_term_ids ) {
			if ( ! is_string( $taxonomy ) || ! is_array( $source_term_ids ) ) {
				throw new RuntimeException( sprintf( 'Terms for production post %d are invalid.', $source_id ) );
			}

			foreach ( $source_term_ids as $source_term_id ) {
				if ( ! isset( $term_keys[ $taxonomy . ':' . (int) $source_term_id ] ) ) {
					throw new RuntimeException(
						sprintf( 'Production post %d references a missing term.', $source_id )
					);
				}
			}
		}

		katalyst_sync_import_find_post(
			$source_home,
			$source_id,
			$post_type,
			katalyst_sync_import_string( $post, 'slug' ),
			katalyst_sync_import_string( $post, 'path' )
		);
	}

	foreach ( $media as $attachment ) {
		$parent_source_id = katalyst_sync_import_int( $attachment, 'parent_source_id' );

		if ( $parent_source_id && ! isset( $post_source_ids[ $parent_source_id ] ) ) {
			throw new RuntimeException( 'The production content contains media with a missing parent.' );
		}
	}

	foreach ( $menus as $menu ) {
		if ( ! is_array( $menu ) ) {
			throw new RuntimeException( 'Every exported menu must be an object.' );
		}

		$source_menu_id = katalyst_sync_import_int( $menu, 'source_id' );
		$menu_name      = katalyst_sync_import_string( $menu, 'name' );
		$menu_slug      = katalyst_sync_import_string( $menu, 'slug' );
		$items          = $menu['items'] ?? null;
		$menu_locations = $menu['locations'] ?? null;

		if ( ! is_array( $items ) || ! is_array( $menu_locations ) ) {
			throw new RuntimeException( 'Every exported menu needs item and location arrays.' );
		}

		$menu_item_ids = array();

		foreach ( $items as $item ) {
			if ( ! is_array( $item ) ) {
				throw new RuntimeException( 'Every exported menu item must be an object.' );
			}

			$item_id = katalyst_sync_import_int( $item, 'source_id' );

			if ( isset( $menu_item_ids[ $item_id ] ) ) {
				throw new RuntimeException( sprintf( 'Duplicate production menu item ID: %d.', $item_id ) );
			}

			$menu_item_ids[ $item_id ] = true;
		}

		foreach ( $items as $item ) {
			$parent_id       = katalyst_sync_import_int( $item, 'parent_source_id' );
			$type            = katalyst_sync_import_string( $item, 'type' );
			$object          = katalyst_sync_import_string( $item, 'object' );
			$object_source_id = katalyst_sync_import_int( $item, 'object_source_id' );

			foreach (
				array( 'title', 'url', 'target', 'attr_title', 'description', 'xfn' )
				as $field
			) {
				katalyst_sync_import_string( $item, $field );
			}

			katalyst_sync_import_int( $item, 'order' );

			if ( $parent_id && ! isset( $menu_item_ids[ $parent_id ] ) ) {
				throw new RuntimeException( sprintf( 'Menu item parent %d was not exported.', $parent_id ) );
			}

			if ( 'post_type' === $type && ! isset( $post_keys[ $object . ':' . $object_source_id ] ) ) {
				throw new RuntimeException( 'A menu item references a post that was not exported.' );
			}

			if ( 'taxonomy' === $type && ! isset( $term_keys[ $object . ':' . $object_source_id ] ) ) {
				throw new RuntimeException( 'A menu item references a term that was not exported.' );
			}

			if ( 'post_type_archive' === $type ) {
				$post_type_object = get_post_type_object( $object );

				if ( ! $post_type_object instanceof WP_Post_Type || ! $post_type_object->public ) {
					throw new RuntimeException( 'A menu item references an unavailable post type archive.' );
				}
			}

			if (
				! in_array(
					$type,
					array( 'post_type', 'post_type_archive', 'taxonomy', 'custom' ),
					true
				)
			) {
				throw new RuntimeException( sprintf( 'Unsupported menu item type: %s.', $type ) );
			}
		}

		foreach ( $menu_locations as $location ) {
			if ( ! is_string( $location ) ) {
				throw new RuntimeException( 'Every menu location must be a string.' );
			}
		}

		katalyst_sync_import_find_menu(
			$source_home,
			$source_menu_id,
			$menu_slug,
			$menu_name,
			$menu_locations
		);
	}

	foreach ( array( 'blogname', 'blogdescription', 'show_on_front', 'permalink_structure' ) as $field ) {
		katalyst_sync_import_string( $settings, $field );
	}

	foreach ( array( 'page_on_front_source_id', 'page_for_posts_source_id' ) as $field ) {
		$source_page_id = katalyst_sync_import_int( $settings, $field );

		if ( $source_page_id && ! isset( $post_keys[ 'page:' . $source_page_id ] ) ) {
			throw new RuntimeException( sprintf( 'The %s setting references a page that was not exported.', $field ) );
		}
	}

	WP_CLI::log(
		sprintf(
			'Validated production bundle: %d posts/pages, %d terms, %d media files, %d menus.',
			count( $posts ),
			count( $terms ),
			count( $media ),
			count( $menus )
		)
	);

	if ( $dry_run ) {
		WP_CLI::success( 'Dry run completed; local content was not changed.' );
		return;
	}

	require_once ABSPATH . 'wp-admin/includes/file.php';
	require_once ABSPATH . 'wp-admin/includes/image.php';
	require_once ABSPATH . 'wp-admin/includes/media.php';

	$administrators = get_users(
		array(
			'role'   => 'administrator',
			'number' => 1,
			'fields' => 'ID',
		)
	);

	if ( ! $administrators ) {
		throw new RuntimeException( 'The local site needs an administrator to own synchronized content.' );
	}

	$local_author = (int) $administrators[0];
	$term_map     = array();
	$term_counts  = array(
		'created' => 0,
		'updated' => 0,
	);

	foreach ( $terms as $term ) {
		$taxonomy   = katalyst_sync_import_string( $term, 'taxonomy' );
		$source_id  = katalyst_sync_import_int( $term, 'source_id' );
		$slug       = katalyst_sync_import_string( $term, 'slug' );
		$existing   = katalyst_sync_import_find_term( $source_home, $source_id, $taxonomy, $slug );
		$arguments  = array(
			'slug'        => $slug,
			'description' => katalyst_sync_import_rewrite_content(
				katalyst_sync_import_string( $term, 'description' ),
				$source_home,
				$source_site,
				$source_uploads,
				$local_home,
				$local_site,
				(string) $local_upload['baseurl'],
				array()
			),
		);

		if ( $existing instanceof WP_Term ) {
			$local_term_id = (int) $existing->term_id;
			$result        = wp_update_term(
				$local_term_id,
				$taxonomy,
				wp_slash(
					array_merge(
						$arguments,
						array( 'name' => katalyst_sync_import_string( $term, 'name' ) )
					)
				)
			);
			++$term_counts['updated'];
		} else {
			$result = wp_insert_term(
				wp_slash( katalyst_sync_import_string( $term, 'name' ) ),
				$taxonomy,
				wp_slash( $arguments )
			);
			++$term_counts['created'];
		}

		if ( is_wp_error( $result ) ) {
			throw new RuntimeException( $result->get_error_message() );
		}

		$local_term_id = (int) $result['term_id'];
		update_term_meta( $local_term_id, '_katalyst_sync_source_home', $source_home );
		update_term_meta( $local_term_id, '_katalyst_sync_source_id', $source_id );
		$term_map[ $taxonomy . ':' . $source_id ] = $local_term_id;
	}

	foreach ( $terms as $term ) {
		$parent_source_id = katalyst_sync_import_int( $term, 'parent_source_id' );
		$taxonomy         = katalyst_sync_import_string( $term, 'taxonomy' );
		$key              = $taxonomy . ':' . katalyst_sync_import_int( $term, 'source_id' );
		$parent_term_id   = 0;

		if ( $parent_source_id ) {
			$parent = $taxonomy . ':' . $parent_source_id;

			if ( ! isset( $term_map[ $parent ] ) ) {
				throw new RuntimeException( sprintf( 'Could not map the parent for production term %s.', $key ) );
			}

			$parent_term_id = $term_map[ $parent ];
		}

		if ( ! isset( $term_map[ $key ] ) ) {
			throw new RuntimeException( sprintf( 'Could not map the parent for production term %s.', $key ) );
		}

		$result = wp_update_term(
			$term_map[ $key ],
			$taxonomy,
			array( 'parent' => $parent_term_id )
		);

		if ( is_wp_error( $result ) ) {
			throw new RuntimeException( $result->get_error_message() );
		}
	}

	$media_map    = array();
	$media_counts = array(
		'created' => 0,
		'updated' => 0,
	);

	foreach ( $media as $attachment ) {
		$source_id     = katalyst_sync_import_int( $attachment, 'source_id' );
		$attached_file = katalyst_sync_import_media_path(
			katalyst_sync_import_string( $attachment, 'attached_file' )
		);
		$existing      = katalyst_sync_import_find_media(
			$source_home,
			$source_id,
			$attached_file
		);
		$uploads_path  = trailingslashit( (string) $local_upload['basedir'] ) . $attached_file;
		$modified_gmt  = katalyst_sync_import_string( $attachment, 'modified_gmt' );
		$needs_file    = ! $existing instanceof WP_Post
			|| ! is_file( $uploads_path )
			|| $modified_gmt !== get_post_meta(
				$existing->ID,
				'_katalyst_sync_source_modified_gmt',
				true
			);

		if ( $needs_file ) {
			katalyst_sync_import_download_media(
				katalyst_sync_import_string( $attachment, 'source_url' ),
				$source_uploads,
				$uploads_path,
				katalyst_sync_import_string( $attachment, 'mime_type' )
			);
		}

		$attachment_post = array(
			'post_title'     => katalyst_sync_import_string( $attachment, 'title' ),
			'post_name'      => katalyst_sync_import_string( $attachment, 'slug' ),
			'post_excerpt'   => katalyst_sync_import_rewrite_content(
				katalyst_sync_import_string( $attachment, 'caption' ),
				$source_home,
				$source_site,
				$source_uploads,
				$local_home,
				$local_site,
				(string) $local_upload['baseurl'],
				array()
			),
			'post_content'   => katalyst_sync_import_rewrite_content(
				katalyst_sync_import_string( $attachment, 'description' ),
				$source_home,
				$source_site,
				$source_uploads,
				$local_home,
				$local_site,
				(string) $local_upload['baseurl'],
				array()
			),
			'post_status'    => 'inherit',
			'post_type'      => 'attachment',
			'post_mime_type' => katalyst_sync_import_string( $attachment, 'mime_type' ),
			'post_author'    => $local_author,
			'post_date_gmt'  => katalyst_sync_import_string( $attachment, 'date_gmt' ),
			'post_date'      => katalyst_sync_import_local_date(
				katalyst_sync_import_string( $attachment, 'date_gmt' )
			),
		);

		if ( $existing instanceof WP_Post ) {
			$attachment_post['ID'] = $existing->ID;
			$local_id              = wp_update_post( wp_slash( $attachment_post ), true );
			++$media_counts['updated'];
		} else {
			$attachment_post['guid'] = trailingslashit( (string) $local_upload['baseurl'] ) . $attached_file;
			$local_id                = wp_insert_attachment(
				wp_slash( $attachment_post ),
				$uploads_path,
				0,
				true
			);
			++$media_counts['created'];
		}

		if ( is_wp_error( $local_id ) ) {
			throw new RuntimeException( $local_id->get_error_message() );
		}

		$local_id = (int) $local_id;
		update_attached_file( $local_id, $uploads_path );
		update_post_meta(
			$local_id,
			'_wp_attachment_image_alt',
			wp_slash( katalyst_sync_import_string( $attachment, 'alt_text' ) )
		);
		update_post_meta( $local_id, '_katalyst_sync_source_home', $source_home );
		update_post_meta( $local_id, '_katalyst_sync_source_id', $source_id );
		update_post_meta( $local_id, '_katalyst_sync_source_modified_gmt', $modified_gmt );

		if ( $needs_file ) {
			$metadata = wp_generate_attachment_metadata( $local_id, $uploads_path );

			if ( is_wp_error( $metadata ) ) {
				throw new RuntimeException( $metadata->get_error_message() );
			}

			if ( is_array( $metadata ) ) {
				wp_update_attachment_metadata( $local_id, $metadata );
			}
		}

		$media_map[ $source_id ] = $local_id;
	}

	foreach ( $terms as $term ) {
		$taxonomy = katalyst_sync_import_string( $term, 'taxonomy' );
		$key      = $taxonomy . ':' . katalyst_sync_import_int( $term, 'source_id' );
		$result   = wp_update_term(
			$term_map[ $key ],
			$taxonomy,
			wp_slash(
				array(
					'description' => katalyst_sync_import_rewrite_content(
						katalyst_sync_import_string( $term, 'description' ),
						$source_home,
						$source_site,
						$source_uploads,
						$local_home,
						$local_site,
						(string) $local_upload['baseurl'],
						$media_map
					),
				)
			)
		);

		if ( is_wp_error( $result ) ) {
			throw new RuntimeException( $result->get_error_message() );
		}
	}

	$post_map       = array();
	$post_id_map    = array();
	$post_counts    = array(
		'created' => 0,
		'updated' => 0,
	);

	foreach ( $posts as $post ) {
		$source_id    = katalyst_sync_import_int( $post, 'source_id' );
		$post_type    = katalyst_sync_import_string( $post, 'post_type' );
		$slug         = katalyst_sync_import_string( $post, 'slug' );
		$path         = katalyst_sync_import_string( $post, 'path' );
		$existing     = katalyst_sync_import_find_post(
			$source_home,
			$source_id,
			$post_type,
			$slug,
			$path
		);
		$date_gmt     = katalyst_sync_import_string( $post, 'date_gmt' );
		$modified_gmt = katalyst_sync_import_string( $post, 'modified_gmt' );
		$parent_id    = katalyst_sync_import_int( $post, 'parent_source_id' );
		$local_parent = 0;

		if ( $parent_id ) {
			$parent_key = $post_type . ':' . $parent_id;

			if ( ! isset( $post_map[ $parent_key ] ) ) {
				throw new RuntimeException( sprintf( 'Could not map the parent for production post %s.', $path ) );
			}

			$local_parent = $post_map[ $parent_key ];
		}

		$post_data    = array(
			'post_type'      => $post_type,
			'post_status'    => 'publish',
			'post_title'     => katalyst_sync_import_string( $post, 'title' ),
			'post_name'      => $slug,
			'post_content'   => katalyst_sync_import_rewrite_content(
				katalyst_sync_import_string( $post, 'content' ),
				$source_home,
				$source_site,
				$source_uploads,
				$local_home,
				$local_site,
				(string) $local_upload['baseurl'],
				$media_map
			),
			'post_excerpt'   => katalyst_sync_import_rewrite_content(
				katalyst_sync_import_string( $post, 'excerpt' ),
				$source_home,
				$source_site,
				$source_uploads,
				$local_home,
				$local_site,
				(string) $local_upload['baseurl'],
				$media_map
			),
			'post_author'    => $local_author,
			'post_parent'    => $local_parent,
			'menu_order'     => katalyst_sync_import_int( $post, 'menu_order' ),
			'comment_status' => katalyst_sync_import_string( $post, 'comment_status' ),
			'ping_status'    => katalyst_sync_import_string( $post, 'ping_status' ),
			'post_date_gmt'  => $date_gmt,
			'post_date'      => katalyst_sync_import_local_date( $date_gmt ),
		);

		if ( $existing instanceof WP_Post ) {
			$post_data['ID'] = $existing->ID;
			$local_id        = wp_update_post( wp_slash( $post_data ), true );
			++$post_counts['updated'];
		} else {
			$local_id = wp_insert_post( wp_slash( $post_data ), true );
			++$post_counts['created'];
		}

		if ( is_wp_error( $local_id ) ) {
			throw new RuntimeException( $local_id->get_error_message() );
		}

		$local_id = (int) $local_id;
		update_post_meta( $local_id, '_katalyst_sync_source_home', $source_home );
		update_post_meta( $local_id, '_katalyst_sync_source_id', $source_id );
		update_post_meta( $local_id, '_katalyst_sync_source_modified_gmt', $modified_gmt );

		$post_map[ $post_type . ':' . $source_id ] = $local_id;
		$post_id_map[ $source_id ]                  = $local_id;
	}

	foreach ( $posts as $post ) {
		$post_type = katalyst_sync_import_string( $post, 'post_type' );
		$source_id = katalyst_sync_import_int( $post, 'source_id' );
		$key       = $post_type . ':' . $source_id;
		$local_id  = $post_map[ $key ];
		$updates   = array( 'ID' => $local_id );
		$parent_id = katalyst_sync_import_int( $post, 'parent_source_id' );

		if ( $parent_id ) {
			$parent_key = $post_type . ':' . $parent_id;

			if ( ! isset( $post_map[ $parent_key ] ) ) {
				throw new RuntimeException( sprintf( 'Could not map the parent for production post %s.', $key ) );
			}

			$updates['post_parent'] = $post_map[ $parent_key ];
		}

		if ( count( $updates ) > 1 ) {
			$result = wp_update_post( wp_slash( $updates ), true );

			if ( is_wp_error( $result ) ) {
				throw new RuntimeException( $result->get_error_message() );
			}
		}

		$featured_media_id = katalyst_sync_import_int( $post, 'featured_media_source_id' );

		if ( $featured_media_id ) {
			if ( ! isset( $media_map[ $featured_media_id ] ) ) {
				throw new RuntimeException( sprintf( 'Featured media %d was not exported.', $featured_media_id ) );
			}

			set_post_thumbnail( $local_id, $media_map[ $featured_media_id ] );
		} else {
			delete_post_thumbnail( $local_id );
		}

		$post_terms = $post['terms'] ?? array();

		if ( ! is_array( $post_terms ) ) {
			throw new RuntimeException( sprintf( 'Terms for production post %s are invalid.', $key ) );
		}

		foreach ( $post_terms as $taxonomy => $source_term_ids ) {
			if ( ! is_string( $taxonomy ) || ! is_array( $source_term_ids ) ) {
				throw new RuntimeException( sprintf( 'Terms for production post %s are invalid.', $key ) );
			}

			$local_term_ids = array();

			foreach ( $source_term_ids as $source_term_id ) {
				$term_key = $taxonomy . ':' . (int) $source_term_id;

				if ( ! isset( $term_map[ $term_key ] ) ) {
					throw new RuntimeException( sprintf( 'Could not map production term %s.', $term_key ) );
				}

				$local_term_ids[] = $term_map[ $term_key ];
			}

			$result = wp_set_object_terms( $local_id, $local_term_ids, $taxonomy, false );

			if ( is_wp_error( $result ) ) {
				throw new RuntimeException( $result->get_error_message() );
			}
		}

		$template = katalyst_sync_import_string( $post, 'template' );

		if ( '' !== $template && 'default' !== $template ) {
			update_post_meta( $local_id, '_wp_page_template', wp_slash( $template ) );
		} else {
			delete_post_meta( $local_id, '_wp_page_template' );
		}

		katalyst_sync_import_modified_date(
			$local_id,
			katalyst_sync_import_string( $post, 'modified_gmt' )
		);
	}

	foreach ( $media as $attachment ) {
		$source_id        = katalyst_sync_import_int( $attachment, 'source_id' );
		$parent_source_id = katalyst_sync_import_int( $attachment, 'parent_source_id' );
		$attachment_data  = array(
			'ID'           => $media_map[ $source_id ],
			'post_parent'  => $parent_source_id ? $post_id_map[ $parent_source_id ] : 0,
			'post_excerpt' => katalyst_sync_import_rewrite_content(
				katalyst_sync_import_string( $attachment, 'caption' ),
				$source_home,
				$source_site,
				$source_uploads,
				$local_home,
				$local_site,
				(string) $local_upload['baseurl'],
				$media_map
			),
			'post_content' => katalyst_sync_import_rewrite_content(
				katalyst_sync_import_string( $attachment, 'description' ),
				$source_home,
				$source_site,
				$source_uploads,
				$local_home,
				$local_site,
				(string) $local_upload['baseurl'],
				$media_map
			),
		);
		$result           = wp_update_post( wp_slash( $attachment_data ), true );

		if ( is_wp_error( $result ) ) {
			throw new RuntimeException( $result->get_error_message() );
		}

		update_post_meta(
			$media_map[ $source_id ],
			'_wp_attachment_image_alt',
			wp_slash(
				katalyst_sync_import_rewrite_content(
					katalyst_sync_import_string( $attachment, 'alt_text' ),
					$source_home,
					$source_site,
					$source_uploads,
					$local_home,
					$local_site,
					(string) $local_upload['baseurl'],
					$media_map
				)
			)
		);
		katalyst_sync_import_modified_date(
			$media_map[ $source_id ],
			katalyst_sync_import_string( $attachment, 'modified_gmt' )
		);
	}

	$locations   = get_theme_mod( 'nav_menu_locations', array() );
	$menu_counts = array(
		'menus' => 0,
		'items' => 0,
	);

	if ( ! is_array( $locations ) ) {
		$locations = array();
	}

	foreach ( $menus as $menu ) {
		if ( ! is_array( $menu ) ) {
			throw new RuntimeException( 'Every exported menu must be an object.' );
		}

		$source_menu_id = katalyst_sync_import_int( $menu, 'source_id' );
		$menu_slug      = katalyst_sync_import_string( $menu, 'slug' );
		$menu_name      = katalyst_sync_import_string( $menu, 'name' );
		$menu_location_names = $menu['locations'];
		$existing_menu  = katalyst_sync_import_find_menu(
			$source_home,
			$source_menu_id,
			$menu_slug,
			$menu_name,
			$menu_location_names
		);

		if ( $existing_menu instanceof WP_Term ) {
			$menu_id = (int) $existing_menu->term_id;
			$result  = wp_update_nav_menu_object(
				$menu_id,
				wp_slash(
					array( 'menu-name' => $menu_name )
				)
			);
		} else {
			$result  = wp_create_nav_menu(
				wp_slash( $menu_name )
			);
			$menu_id = is_wp_error( $result ) ? 0 : (int) $result;
		}

		if ( is_wp_error( $result ) ) {
			throw new RuntimeException( $result->get_error_message() );
		}

		update_term_meta( $menu_id, '_katalyst_sync_source_home', $source_home );
		update_term_meta( $menu_id, '_katalyst_sync_source_id', $source_menu_id );

		foreach ( wp_get_nav_menu_items( $menu_id ) ?: array() as $existing_item ) {
			wp_delete_post( $existing_item->ID, true );
		}

		$items = $menu['items'] ?? array();

		if ( ! is_array( $items ) ) {
			throw new RuntimeException( sprintf( 'Items for menu %s are invalid.', $menu_slug ) );
		}

		usort(
			$items,
			static fn ( array $left, array $right ): int =>
				katalyst_sync_import_int( $left, 'order' ) <=> katalyst_sync_import_int( $right, 'order' )
		);

		$item_map  = array();
		$item_args = array();

		foreach ( $items as $item ) {
			$source_item_id = katalyst_sync_import_int( $item, 'source_id' );
			$parent_source  = katalyst_sync_import_int( $item, 'parent_source_id' );
			$parent_id      = $item_map[ $parent_source ] ?? 0;
			$arguments      = katalyst_sync_import_menu_item_args(
				$item,
				$post_map,
				$term_map,
				$source_home,
				$local_home,
				$parent_id
			);
			$local_item_id  = wp_update_nav_menu_item( $menu_id, 0, wp_slash( $arguments ) );

			if ( is_wp_error( $local_item_id ) ) {
				throw new RuntimeException( $local_item_id->get_error_message() );
			}

			$item_map[ $source_item_id ]  = (int) $local_item_id;
			$item_args[ $source_item_id ] = $arguments;
			++$menu_counts['items'];
		}

		foreach ( $items as $item ) {
			$source_item_id = katalyst_sync_import_int( $item, 'source_id' );
			$parent_source  = katalyst_sync_import_int( $item, 'parent_source_id' );

			if ( ! $parent_source ) {
				continue;
			}

			if ( ! isset( $item_map[ $parent_source ] ) ) {
				throw new RuntimeException( sprintf( 'Could not map menu item parent %d.', $parent_source ) );
			}

			$arguments                         = $item_args[ $source_item_id ];
			$arguments['menu-item-parent-id'] = $item_map[ $parent_source ];
			$result                            = wp_update_nav_menu_item(
				$menu_id,
				$item_map[ $source_item_id ],
				wp_slash( $arguments )
			);

			if ( is_wp_error( $result ) ) {
				throw new RuntimeException( $result->get_error_message() );
			}
		}

		foreach ( $menu_location_names as $location ) {
			if ( is_string( $location ) && array_key_exists( $location, get_registered_nav_menus() ) ) {
				$locations[ $location ] = $menu_id;
			}
		}

		++$menu_counts['menus'];
	}

	set_theme_mod( 'nav_menu_locations', $locations );

	update_option( 'blogname', katalyst_sync_import_string( $settings, 'blogname' ) );
	update_option( 'blogdescription', katalyst_sync_import_string( $settings, 'blogdescription' ) );
	update_option( 'show_on_front', katalyst_sync_import_string( $settings, 'show_on_front' ) );
	update_option(
		'permalink_structure',
		katalyst_sync_import_string( $settings, 'permalink_structure' )
	);

	foreach (
		array(
			'page_on_front' => katalyst_sync_import_int( $settings, 'page_on_front_source_id' ),
			'page_for_posts' => katalyst_sync_import_int( $settings, 'page_for_posts_source_id' ),
		) as $option => $source_page_id
	) {
		if ( 0 === $source_page_id ) {
			update_option( $option, 0 );
			continue;
		}

		$key = 'page:' . $source_page_id;

		if ( ! isset( $post_map[ $key ] ) ) {
			throw new RuntimeException( sprintf( 'Could not map the %s setting.', $option ) );
		}

		update_option( $option, $post_map[ $key ] );
	}

	update_option(
		'katalyst_production_content_sync',
		array(
			'source_home'  => $source_home,
			'generated_at' => $bundle['generated_at'] ?? null,
			'synced_at'    => gmdate( DATE_ATOM ),
		),
		false
	);

	if ( function_exists( 'custom_theme_migrate_reference_page_content' ) ) {
		delete_option( 'custom_theme_reference_content_schema_version' );
		custom_theme_migrate_reference_page_content();
	}

	flush_rewrite_rules( false );

	WP_CLI::success(
		sprintf(
			'Synchronized public content: %d posts/pages created, %d updated; %d media created, %d updated; %d menus with %d items.',
			$post_counts['created'],
			$post_counts['updated'],
			$media_counts['created'],
			$media_counts['updated'],
			$menu_counts['menus'],
			$menu_counts['items']
		)
	);
} catch ( Throwable $exception ) {
	WP_CLI::error( $exception->getMessage() );
}
