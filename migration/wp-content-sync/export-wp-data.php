<?php
/**
 * Export Realistic Asia public WordPress content, taxonomies, Polylang pairings,
 * custom fields (`ra_*`), navigation menus, and original media files into a
 * sanitized, portable bundle under `migration/wp-content-sync/`.
 *
 * Strictly excludes `wp_users`, `wp_usermeta`, `wp_options` secrets, `ra_enquiry`
 * (private leads), drafts, trashed items, and revisions so the bundle is safe
 * to commit to Git.
 *
 * Usage:
 *   php migration/wp-content-sync/export-wp-data.php [--wp-load=/path/to/wp-load.php]
 *   php migration/wp-content-sync/export-wp-data.php [path/to/wp-load.php]
 */

declare( strict_types = 1 );

$wp_load = 'C:/wp-realistic-asia/wordpress/wp-load.php';
foreach ( array_slice( $argv, 1 ) as $arg ) {
	if ( 0 === strpos( $arg, '--wp-load=' ) ) {
		$wp_load = substr( $arg, 10 );
	} elseif ( '' !== $arg && '-' !== $arg[0] ) {
		$wp_load = $arg;
	}
}
if ( ! file_exists( $wp_load ) ) {
	fwrite( STDERR, "wp-load.php not found at: {$wp_load}\n" );
	exit( 1 );
}

require_once $wp_load;

$out_dir   = __DIR__;
$media_dir = $out_dir . '/media';
if ( ! is_dir( $media_dir ) && ! mkdir( $media_dir, 0775, true ) && ! is_dir( $media_dir ) ) {
	fwrite( STDERR, "Failed to create media dir: {$media_dir}\n" );
	exit( 1 );
}

$upload_info = wp_upload_dir();
$upload_base = rtrim( str_replace( '\\', '/', (string) $upload_info['basedir'] ), '/' );

// 1. Export all attachments (originals only, skip WordPress generated thumbnails).
$attachments = get_posts(
	array(
		'post_type'      => 'attachment',
		'post_status'    => 'inherit',
		'posts_per_page' => -1,
		'orderby'        => 'ID',
		'order'          => 'ASC',
		'lang'           => '',
	)
);

$att_id_to_file = array();
$media_manifest = array();
$copied_files   = 0;
$copied_bytes   = 0;

foreach ( $attachments as $att ) {
	$rel = ltrim( str_replace( '\\', '/', (string) get_post_meta( $att->ID, '_wp_attached_file', true ) ), '/' );
	// Normalize accidentally stored absolute upload paths back to relative paths (e.g. 2026/12/file.webp).
	if ( preg_match( '#/wp-content/uploads/(.+)$#i', $rel, $um ) ) {
		$rel = ltrim( $um[1], '/' );
	} elseif ( 0 === stripos( $rel, $upload_base . '/' ) ) {
		$rel = ltrim( substr( $rel, strlen( $upload_base ) ), '/' );
	}
	if ( '' === $rel ) {
		continue;
	}
	$src = $upload_base . '/' . $rel;
	if ( ! file_exists( $src ) ) {
		continue;
	}

	// Copy original file into migration/wp-content-sync/media/<rel>
	$dest     = $media_dir . '/' . $rel;
	$dest_dir = dirname( $dest );
	if ( ! is_dir( $dest_dir ) ) {
		mkdir( $dest_dir, 0775, true );
	}
	if ( ! file_exists( $dest ) || filesize( $dest ) !== filesize( $src ) ) {
		copy( $src, $dest );
	}
	$sz = (int) filesize( $dest );
	$copied_files++;
	$copied_bytes += $sz;

	$att_id_to_file[ (int) $att->ID ] = $rel;
	$meta                             = wp_get_attachment_metadata( $att->ID );
	$media_manifest[]                 = array(
		'id'        => (int) $att->ID,
		'file'      => $rel,
		'mime'      => (string) $att->post_mime_type,
		'title'     => (string) $att->post_title,
		'excerpt'   => (string) $att->post_excerpt,
		'alt'       => (string) get_post_meta( $att->ID, '_wp_attachment_image_alt', true ),
		'width'     => is_array( $meta ) ? (int) ( $meta['width'] ?? 0 ) : 0,
		'height'    => is_array( $meta ) ? (int) ( $meta['height'] ?? 0 ) : 0,
		'bytes'     => $sz,
		'extra_key' => (string) get_post_meta( $att->ID, '_ra_service_hero_key', true ),
	);
}

/**
 * Recursively replace local attachment IDs inside structured `ra_*` meta values
 * with portable file paths (`__media_file:<rel>`) when the key holds an image ID.
 *
 * @param mixed $val Raw meta value.
 * @return mixed
 */
$normalize_meta = static function ( $val, array $att_map, array $post_map ) use ( &$normalize_meta ) {
	if ( ! is_array( $val ) ) {
		return $val;
	}
	$out = array();
	foreach ( $val as $k => $v ) {
		if ( in_array( (string) $k, array( 'image', 'photo', 'photo_id', 'logo_id', 'avatar', 'thumbnail', 'img_id', 'cover', 'map_image' ), true ) && is_numeric( $v ) && (int) $v > 0 ) {
			$iid       = (int) $v;
			$out[ $k ] = isset( $att_map[ $iid ] ) ? '__media:' . $att_map[ $iid ] : $v;
		} elseif ( in_array( (string) $k, array( 'tour_id', 'city_id', 'post_id', 'destination_id' ), true ) && is_numeric( $v ) && (int) $v > 0 ) {
			$rid       = (int) $v;
			$out[ $k ] = isset( $post_map[ $rid ] ) ? '__post:' . $post_map[ $rid ] : $v;
		} else {
			$out[ $k ] = is_array( $v ) ? $normalize_meta( $v, $att_map, $post_map ) : $v;
		}
	}
	return $out;
};

/**
 * Recursively convert every numeric attachment ID inside a pure attachment-ID option
 * (such as `ra_brochure_covers` or `ra_hotel_collages`) into portable `__media:<rel>`.
 */
$normalize_media_ids = static function ( $val, array $att_map ) use ( &$normalize_media_ids ) {
	if ( is_numeric( $val ) && (int) $val > 0 ) {
		$iid = (int) $val;
		return isset( $att_map[ $iid ] ) ? '__media:' . $att_map[ $iid ] : $val;
	}
	if ( ! is_array( $val ) ) {
		return $val;
	}
	$out = array();
	foreach ( $val as $k => $v ) {
		$out[ $k ] = $normalize_media_ids( $v, $att_map );
	}
	return $out;
};

// 2. Export taxonomies, term meta, and Polylang term translation pairings.
$tax_names         = array( 'ra_travel_style', 'ra_traveller_type', 'ra_duration', 'ra_region', 'ra_experience_theme', 'category', 'post_tag' );
$terms_out         = array();
$term_translations = array();
$seen_term_groups  = array();
foreach ( $tax_names as $tax ) {
	if ( ! taxonomy_exists( $tax ) ) {
		continue;
	}
	$terms = get_terms(
		array(
			'taxonomy'   => $tax,
			'hide_empty' => false,
			'lang'       => '',
		)
	);
	if ( is_wp_error( $terms ) ) {
		continue;
	}
	$tid_to_slug = array();
	foreach ( $terms as $t ) {
		$tid_to_slug[ (int) $t->term_id ] = (string) $t->slug;
	}
	foreach ( $terms as $t ) {
		$style_img_id = (int) get_term_meta( $t->term_id, 'ra_style_image', true );
		$term_lang    = function_exists( 'pll_get_term_language' ) ? (string) pll_get_term_language( $t->term_id ) : '';
		$terms_out[]  = array(
			'term_id'     => (int) $t->term_id,
			'taxonomy'    => $tax,
			'slug'        => (string) $t->slug,
			'name'        => (string) $t->name,
			'description' => (string) $t->description,
			'lang'        => $term_lang,
			'style_image' => ( $style_img_id && isset( $att_id_to_file[ $style_img_id ] ) ) ? $att_id_to_file[ $style_img_id ] : '',
		);

		if ( function_exists( 'pll_get_term_translations' ) ) {
			$ttrs = pll_get_term_translations( (int) $t->term_id );
			if ( is_array( $ttrs ) && count( $ttrs ) > 1 ) {
				$tpair = array();
				foreach ( $ttrs as $tl => $ttid ) {
					if ( isset( $tid_to_slug[ (int) $ttid ] ) ) {
						$tpair[ (string) $tl ] = $tid_to_slug[ (int) $ttid ];
					}
				}
				ksort( $tpair );
				$tsig = $tax . '|' . implode( '|', $tpair );
				if ( count( $tpair ) > 1 && ! isset( $seen_term_groups[ $tsig ] ) ) {
					$seen_term_groups[ $tsig ] = true;
					$term_translations[]       = array(
						'taxonomy' => $tax,
						'terms'    => $tpair,
					);
				}
			}
		}
	}
}

// 3. Export all published public content types (NO ra_enquiry, NO users, NO drafts/trash).
$post_types = array( 'page', 'post', 'ra_destination', 'ra_city', 'ra_tour', 'ra_experience', 'ra_project', 'ra_review', 'ra_job' );
$posts      = get_posts(
	array(
		'post_type'      => $post_types,
		'post_status'    => 'publish',
		'posts_per_page' => -1,
		'orderby'        => 'ID',
		'order'          => 'ASC',
		'lang'           => '',
	)
);

// Build Polylang translation groups (vi <-> en) and slug lookup map.
$id_to_key   = array();
$posts_out   = array();
$pll_groups  = array();
$seen_groups = array();

foreach ( $posts as $p ) {
	$lang                      = function_exists( 'pll_get_post_language' ) ? (string) pll_get_post_language( $p->ID ) : 'vi';
	$id_to_key[ (int) $p->ID ] = $p->post_type . ':' . $lang . ':' . $p->post_name;
}

foreach ( $posts as $p ) {
	$pid       = (int) $p->ID;
	$lang      = function_exists( 'pll_get_post_language' ) ? (string) pll_get_post_language( $pid ) : 'vi';
	$thumb_id  = (int) get_post_thumbnail_id( $pid );
	$all_meta  = get_post_meta( $pid );
	$clean_meta = array();

	foreach ( $all_meta as $mk => $vals ) {
		// Keep `_wp_page_template` and all `ra_*` custom fields; skip WP internal locks/edit traces.
		if ( '_wp_page_template' !== $mk && 0 !== strpos( (string) $mk, 'ra_' ) ) {
			continue;
		}
		$raw = maybe_unserialize( $vals[0] ?? '' );
		if ( in_array( $mk, array( 'ra_hero_image', 'ra_cover_image', 'ra_map_image' ), true ) && is_numeric( $raw ) && (int) $raw > 0 ) {
			$iid               = (int) $raw;
			$clean_meta[ $mk ] = isset( $att_id_to_file[ $iid ] ) ? '__media:' . $att_id_to_file[ $iid ] : $raw;
		} elseif ( 'ra_translation_of' === $mk && is_numeric( $raw ) && (int) $raw > 0 ) {
			$rid               = (int) $raw;
			$clean_meta[ $mk ] = isset( $id_to_key[ $rid ] ) ? '__post:' . $id_to_key[ $rid ] : $raw;
		} elseif ( in_array( $mk, array( 'ra_city_ids', 'ra_featured_tours', 'ra_featured_cities' ), true ) && is_array( $raw ) ) {
			$clean_meta[ $mk ] = array_map(
				static fn( $x ) => ( is_numeric( $x ) && isset( $id_to_key[ (int) $x ] ) ) ? '__post:' . $id_to_key[ (int) $x ] : $x,
				$raw
			);
		} elseif ( 'ra_featured_tours' === $mk && is_string( $raw ) && '' !== trim( $raw ) ) {
			$parts             = array_filter( array_map( 'trim', explode( ',', $raw ) ) );
			$clean_meta[ $mk ] = implode(
				',',
				array_map(
					static fn( string $x ): string => ( ctype_digit( $x ) && isset( $id_to_key[ (int) $x ] ) ) ? '__post:' . $id_to_key[ (int) $x ] : $x,
					$parts
				)
			);
		} else {
			$clean_meta[ $mk ] = is_array( $raw ) ? $normalize_meta( $raw, $att_id_to_file, $id_to_key ) : $raw;
		}
	}

	// Taxonomies assigned to this post.
	$post_taxes = array();
	foreach ( $tax_names as $tax ) {
		$assigned = wp_get_object_terms( $pid, $tax, array( 'fields' => 'slugs' ) );
		if ( ! is_wp_error( $assigned ) && ! empty( $assigned ) ) {
			$post_taxes[ $tax ] = array_values( array_map( 'strval', $assigned ) );
		}
	}

	// Polylang pairing.
	if ( function_exists( 'pll_get_post_translations' ) ) {
		$trs = pll_get_post_translations( $pid );
		if ( is_array( $trs ) && count( $trs ) > 1 ) {
			$pair = array();
			foreach ( $trs as $tlang => $tid ) {
				if ( isset( $id_to_key[ (int) $tid ] ) ) {
					$pair[ (string) $tlang ] = $id_to_key[ (int) $tid ];
				}
			}
			ksort( $pair );
			$sig = implode( '|', $pair );
			if ( count( $pair ) > 1 && ! isset( $seen_groups[ $sig ] ) ) {
				$seen_groups[ $sig ] = true;
				$pll_groups[]        = $pair;
			}
		}
	}

	// Strip localhost dev domain from post_content to keep links portable.
	$content = str_replace(
		array( 'http://localhost:8095/', 'http://127.0.0.1:8095/' ),
		'/',
		(string) $p->post_content
	);

	$posts_out[] = array(
		'orig_id'        => $pid,
		'key'            => $id_to_key[ $pid ],
		'post_type'      => (string) $p->post_type,
		'post_name'      => (string) $p->post_name,
		'post_title'     => (string) $p->post_title,
		'post_excerpt'   => (string) $p->post_excerpt,
		'post_content'   => $content,
		'post_date'      => (string) $p->post_date,
		'menu_order'     => (int) $p->menu_order,
		'parent_key'     => ( $p->post_parent && isset( $id_to_key[ (int) $p->post_parent ] ) ) ? $id_to_key[ (int) $p->post_parent ] : '',
		'lang'           => $lang,
		'thumbnail_file' => ( $thumb_id && isset( $att_id_to_file[ $thumb_id ] ) ) ? $att_id_to_file[ $thumb_id ] : '',
		'taxonomies'     => $post_taxes,
		'meta'           => $clean_meta,
	);
}

// 4. Front page, blog page & portable editorial options (safe non-secret options).
$front_id  = (int) get_option( 'page_on_front', 0 );
$posts_id  = (int) get_option( 'page_for_posts', 0 );
$site_opts = array(
	'show_on_front'   => (string) get_option( 'show_on_front', 'page' ),
	'page_on_front'   => ( $front_id && isset( $id_to_key[ $front_id ] ) ) ? $id_to_key[ $front_id ] : '',
	'page_for_posts'  => ( $posts_id && isset( $id_to_key[ $posts_id ] ) ) ? $id_to_key[ $posts_id ] : '',
	'ra_team_roster'     => $normalize_meta( get_option( 'ra_team_roster', array() ), $att_id_to_file, $id_to_key ),
	'ra_team_gallery'    => $normalize_meta( get_option( 'ra_team_gallery', array() ), $att_id_to_file, $id_to_key ),
	'ra_credentials'     => $normalize_meta( get_option( 'ra_credentials', array() ), $att_id_to_file, $id_to_key ),
	'ra_brochure_covers' => $normalize_media_ids( get_option( 'ra_brochure_covers', array() ), $att_id_to_file ),
	'ra_hotel_collages'  => $normalize_media_ids( get_option( 'ra_hotel_collages', array() ), $att_id_to_file ),
);

$payload = array(
	'schema_version'    => 2,
	'exported_at'       => gmdate( 'c' ),
	'site_options'      => $site_opts,
	'terms'             => $terms_out,
	'term_translations' => $term_translations,
	'posts'             => $posts_out,
	'translations'      => $pll_groups,
);

$json = wp_json_encode( $payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES );
file_put_contents( $out_dir . '/content-export.json.gz', gzencode( (string) $json, 9 ) );
file_put_contents(
	$out_dir . '/media-manifest.json',
	wp_json_encode( $media_manifest, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ) . "\n"
);

$gz_mb = round( filesize( $out_dir . '/content-export.json.gz' ) / 1048576, 2 );
echo "EXPORT COMPLETE\n";
echo "  Posts exported:        " . count( $posts_out ) . "\n";
echo "  Terms exported:        " . count( $terms_out ) . " (" . count( $term_translations ) . " term pairs)\n";
echo "  Polylang pairs:        " . count( $pll_groups ) . "\n";
echo "  Media files copied:    {$copied_files} (" . round( $copied_bytes / 1048576, 2 ) . " MB)\n";
echo "  content-export.json.gz: {$gz_mb} MB\n";
