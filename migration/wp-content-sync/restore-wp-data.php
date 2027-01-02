<?php
/**
 * Restore Realistic Asia WordPress content, taxonomies, Polylang pairings,
 * custom fields (`ra_*`), and media attachments from `migration/wp-content-sync/`.
 *
 * Idempotent: safe to run on a fresh WordPress install or to re-sync an existing
 * local/staging environment. Matches posts by (post_type + Polylang lang + slug).
 *
 * Usage:
 *   php migration/wp-content-sync/restore-wp-data.php [--wp-load=/path/to/wp-load.php] [--dry-run]
 *   php migration/wp-content-sync/restore-wp-data.php [path/to/wp-load.php]
 */

declare( strict_types = 1 );

$wp_load = 'C:/wp-realistic-asia/wordpress/wp-load.php';
$dry_run = false;

foreach ( array_slice( $argv, 1 ) as $arg ) {
	if ( '--dry-run' === $arg ) {
		$dry_run = true;
	} elseif ( 0 === strpos( $arg, '--wp-load=' ) ) {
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
require_once ABSPATH . 'wp-admin/includes/image.php';
require_once ABSPATH . 'wp-admin/includes/file.php';
require_once ABSPATH . 'wp-admin/includes/media.php';

$dir       = __DIR__;
$gz_file   = $dir . '/content-export.json.gz';
$manifest  = $dir . '/media-manifest.json';
$media_dir = $dir . '/media';

if ( ! file_exists( $gz_file ) || ! file_exists( $manifest ) ) {
	fwrite( STDERR, "Missing export files in {$dir}\n" );
	exit( 1 );
}

$data  = json_decode( (string) gzdecode( (string) file_get_contents( $gz_file ) ), true );
$media = json_decode( (string) file_get_contents( $manifest ), true );
if ( ! is_array( $data ) || ! is_array( $media ) ) {
	fwrite( STDERR, "Failed to parse export JSON.\n" );
	exit( 1 );
}

if ( $dry_run ) {
	$missing_media = 0;
	foreach ( $media as $m ) {
		$rel = ltrim( str_replace( '\\', '/', (string) ( $m['file'] ?? '' ) ), '/' );
		if ( '' !== $rel && ! file_exists( $media_dir . '/' . $rel ) ) {
			$missing_media++;
		}
	}
	printf(
		"DRY-RUN OK: wp-load=%s | schema=%s | posts=%d | post_pairs=%d | terms=%d | term_pairs=%d | media=%d (missing_local=%d) | pll_active=%s\n",
		$wp_load,
		(string) ( $data['schema_version'] ?? '1' ),
		count( (array) ( $data['posts'] ?? array() ) ),
		count( (array) ( $data['translations'] ?? array() ) ),
		count( (array) ( $data['terms'] ?? array() ) ),
		count( (array) ( $data['term_translations'] ?? array() ) ),
		count( $media ),
		$missing_media,
		function_exists( 'pll_set_post_language' ) ? 'yes' : 'no'
	);
	exit( 0 );
}

$upload_info = wp_upload_dir();
$upload_base = rtrim( str_replace( '\\', '/', (string) $upload_info['basedir'] ), '/' );
$upload_url  = rtrim( (string) $upload_info['baseurl'], '/' );

// 1. Restore media attachments (file path -> attachment ID).
global $wpdb;
$existing_att = array();
$rows         = $wpdb->get_results( "SELECT post_id, meta_value FROM {$wpdb->postmeta} WHERE meta_key = '_wp_attached_file'" );
foreach ( $rows as $r ) {
	$norm = ltrim( str_replace( '\\', '/', (string) $r->meta_value ), '/' );
	if ( preg_match( '#/wp-content/uploads/(.+)$#i', $norm, $um ) ) {
		$norm = ltrim( $um[1], '/' );
		update_post_meta( (int) $r->post_id, '_wp_attached_file', $norm );
	} elseif ( 0 === stripos( $norm, $upload_base . '/' ) ) {
		$norm = ltrim( substr( $norm, strlen( $upload_base ) ), '/' );
		update_post_meta( (int) $r->post_id, '_wp_attached_file', $norm );
	}
	$existing_att[ $norm ] = (int) $r->post_id;
}

$file_to_att_id = array();
$restored_media = 0;

foreach ( $media as $m ) {
	$rel = ltrim( str_replace( '\\', '/', (string) ( $m['file'] ?? '' ) ), '/' );
	if ( '' === $rel ) {
		continue;
	}
	$src  = $media_dir . '/' . $rel;
	$dest = $upload_base . '/' . $rel;
	if ( file_exists( $src ) && ( ! file_exists( $dest ) || filesize( $dest ) !== filesize( $src ) ) ) {
		$dd = dirname( $dest );
		if ( ! is_dir( $dd ) ) {
			mkdir( $dd, 0775, true );
		}
		copy( $src, $dest );
	}

	if ( isset( $existing_att[ $rel ] ) ) {
		$att_id = $existing_att[ $rel ];
	} else {
		if ( ! file_exists( $dest ) ) {
			continue;
		}
		$att_id = wp_insert_attachment(
			array(
				'guid'           => $upload_url . '/' . $rel,
				'post_mime_type' => (string) ( $m['mime'] ?? 'image/jpeg' ),
				'post_title'     => (string) ( $m['title'] ?? basename( $rel ) ),
				'post_excerpt'   => (string) ( $m['excerpt'] ?? '' ),
				'post_status'    => 'inherit',
			),
			$dest
		);
		if ( is_wp_error( $att_id ) ) {
			continue;
		}
		$meta = wp_generate_attachment_metadata( (int) $att_id, $dest );
		wp_update_attachment_metadata( (int) $att_id, $meta );
		// Ensure `_wp_attached_file` is stored as a portable relative path even on Windows.
		update_post_meta( (int) $att_id, '_wp_attached_file', $rel );
		$restored_media++;
	}

	$att_id = (int) $att_id;
	update_post_meta( $att_id, '_wp_attached_file', $rel );
	if ( ! empty( $m['alt'] ) ) {
		update_post_meta( $att_id, '_wp_attachment_image_alt', (string) $m['alt'] );
	}
	if ( ! empty( $m['extra_key'] ) ) {
		update_post_meta( $att_id, '_ra_service_hero_key', (string) $m['extra_key'] );
	}
	$file_to_att_id[ $rel ] = $att_id;
}
echo "Media synced: " . count( $file_to_att_id ) . " total ({$restored_media} newly registered)\n";

$resolve_meta = static function ( $val, array $file_map, array $post_map = array() ) use ( &$resolve_meta ) {
	if ( is_string( $val ) && 0 === strpos( $val, '__media:' ) ) {
		$rel = substr( $val, 8 );
		return $file_map[ $rel ] ?? 0;
	}
	if ( is_string( $val ) && 0 === strpos( $val, '__post:' ) ) {
		$pkey = substr( $val, 7 );
		return $post_map[ $pkey ] ?? 0;
	}
	if ( ! is_array( $val ) ) {
		return $val;
	}
	$out = array();
	foreach ( $val as $k => $v ) {
		$out[ $k ] = $resolve_meta( $v, $file_map, $post_map );
	}
	return $out;
};

// 2. Restore taxonomy terms, Polylang term languages & pairings, and `ra_style_image` term meta.
$term_slug_to_id = array();
foreach ( (array) ( $data['terms'] ?? array() ) as $t ) {
	$tax  = (string) $t['taxonomy'];
	$slug = (string) $t['slug'];
	$lang = (string) ( $t['lang'] ?? '' );
	if ( ! taxonomy_exists( $tax ) || '' === $slug ) {
		continue;
	}
	$found    = get_terms(
		array(
			'taxonomy'   => $tax,
			'slug'       => $slug,
			'hide_empty' => false,
			'lang'       => '',
			'number'     => 1,
		)
	);
	$existing = ( ! is_wp_error( $found ) && ! empty( $found ) ) ? $found[0] : false;
	if ( $existing && ! is_wp_error( $existing ) ) {
		$tid = (int) $existing->term_id;
		wp_update_term(
			$tid,
			$tax,
			array(
				'name'        => (string) $t['name'],
				'description' => (string) $t['description'],
			)
		);
	} else {
		$res = wp_insert_term(
			(string) $t['name'],
			$tax,
			array(
				'slug'        => $slug,
				'description' => (string) $t['description'],
			)
		);
		if ( is_wp_error( $res ) ) {
			continue;
		}
		$tid = (int) $res['term_id'];
	}
	if ( '' === $lang && preg_match( '/-en$/', $slug ) ) {
		$lang = 'en';
	}
	if ( function_exists( 'pll_set_term_language' ) && function_exists( 'pll_is_translated_taxonomy' ) && pll_is_translated_taxonomy( $tax ) && in_array( $lang, array( 'vi', 'en' ), true ) ) {
		pll_set_term_language( $tid, $lang );
	}
	if ( ! empty( $t['style_image'] ) && isset( $file_to_att_id[ $t['style_image'] ] ) ) {
		update_term_meta( $tid, 'ra_style_image', $file_to_att_id[ $t['style_image'] ] );
	}
	$term_slug_to_id[ $tax . ':' . $slug ] = $tid;
}

$term_pairs_linked = 0;
if ( function_exists( 'pll_save_term_translations' ) ) {
	foreach ( (array) ( $data['term_translations'] ?? array() ) as $tg ) {
		$tax   = (string) ( $tg['taxonomy'] ?? '' );
		$tmap  = array();
		foreach ( (array) ( $tg['terms'] ?? array() ) as $tl => $tslug ) {
			$k = $tax . ':' . $tslug;
			if ( isset( $term_slug_to_id[ $k ] ) ) {
				$tmap[ (string) $tl ] = $term_slug_to_id[ $k ];
			}
		}
		if ( count( $tmap ) > 1 ) {
			pll_save_term_translations( $tmap );
			$term_pairs_linked++;
		}
	}
}
echo "Terms synced: " . count( (array) ( $data['terms'] ?? array() ) ) . " ({$term_pairs_linked} Polylang term pairs linked)\n";

// 3. Index existing posts by (post_type:lang:slug).
$existing_posts = get_posts(
	array(
		'post_type'      => array( 'page', 'post', 'ra_destination', 'ra_city', 'ra_tour', 'ra_experience', 'ra_project', 'ra_review', 'ra_job' ),
		'post_status'    => 'any',
		'posts_per_page' => -1,
		'lang'           => '',
	)
);
$existing_by_key = array();
foreach ( $existing_posts as $ep ) {
	$l = function_exists( 'pll_get_post_language' ) ? (string) pll_get_post_language( $ep->ID ) : 'vi';
	$existing_by_key[ $ep->post_type . ':' . $l . ':' . $ep->post_name ] = (int) $ep->ID;
}

// Upsert all posts.
$key_to_new_id = array();
$orig_to_new   = array();
$upserted      = 0;

foreach ( (array) ( $data['posts'] ?? array() ) as $item ) {
	$key   = (string) $item['key'];
	$ptype = (string) $item['post_type'];
	$lang  = (string) ( $item['lang'] ?: 'vi' );

	$postarr = array(
		'post_type'    => $ptype,
		'post_status'  => 'publish',
		'post_name'    => (string) $item['post_name'],
		'post_title'   => (string) $item['post_title'],
		'post_excerpt' => (string) $item['post_excerpt'],
		'post_content' => (string) $item['post_content'],
		'post_date'    => (string) $item['post_date'],
		'menu_order'   => (int) $item['menu_order'],
	);

	if ( isset( $existing_by_key[ $key ] ) ) {
		$postarr['ID'] = $existing_by_key[ $key ];
		$pid           = (int) wp_update_post( $postarr, true );
	} else {
		$pid = (int) wp_insert_post( $postarr, true );
	}

	if ( is_wp_error( $pid ) || ! $pid ) {
		continue;
	}

	if ( function_exists( 'pll_set_post_language' ) && in_array( $lang, array( 'vi', 'en' ), true ) ) {
		pll_set_post_language( $pid, $lang );
	}

	if ( ! empty( $item['thumbnail_file'] ) && isset( $file_to_att_id[ $item['thumbnail_file'] ] ) ) {
		set_post_thumbnail( $pid, $file_to_att_id[ $item['thumbnail_file'] ] );
	}

	foreach ( (array) ( $item['taxonomies'] ?? array() ) as $tax => $slugs ) {
		if ( taxonomy_exists( (string) $tax ) ) {
			wp_set_object_terms( $pid, (array) $slugs, (string) $tax, false );
		}
	}

	foreach ( (array) ( $item['meta'] ?? array() ) as $mk => $mv ) {
		update_post_meta( $pid, (string) $mk, $resolve_meta( $mv, $file_to_att_id ) );
	}

	$key_to_new_id[ $key ]                = $pid;
	$orig_to_new[ (int) $item['orig_id'] ] = $pid;
	$upserted++;
}

// 4. Second pass: resolve `__post:<key>` references (and legacy orig_id references) inside meta, post_parent links, and Polylang pairs.
foreach ( (array) ( $data['posts'] ?? array() ) as $item ) {
	$pid = $key_to_new_id[ $item['key'] ] ?? 0;
	if ( ! $pid ) {
		continue;
	}
	foreach ( (array) ( $item['meta'] ?? array() ) as $mk => $mv ) {
		if ( 'ra_city_ids' === $mk && is_array( $mv ) ) {
			$mapped = array();
			foreach ( $mv as $entry ) {
				if ( is_string( $entry ) && 0 === strpos( $entry, '__post:' ) ) {
					$new_id = $key_to_new_id[ substr( $entry, 7 ) ] ?? 0;
				} elseif ( is_numeric( $entry ) ) {
					$new_id = $orig_to_new[ (int) $entry ] ?? 0;
				} else {
					$new_id = 0;
				}
				if ( $new_id > 0 ) {
					$mapped[] = $new_id;
				}
			}
			update_post_meta( $pid, 'ra_city_ids', $mapped );
			continue;
		}
		if ( 'ra_featured_tours' === $mk && is_string( $mv ) && '' !== trim( $mv ) ) {
			$parts  = array_filter( array_map( 'trim', explode( ',', $mv ) ) );
			$mapped = array();
			foreach ( $parts as $entry ) {
				if ( 0 === strpos( $entry, '__post:' ) ) {
					$new_id = $key_to_new_id[ substr( $entry, 7 ) ] ?? 0;
				} elseif ( ctype_digit( $entry ) ) {
					$new_id = $orig_to_new[ (int) $entry ] ?? 0;
				} else {
					$new_id = 0;
				}
				if ( $new_id > 0 ) {
					$mapped[] = (string) $new_id;
				}
			}
			update_post_meta( $pid, 'ra_featured_tours', implode( ',', $mapped ) );
			continue;
		}
		$serialized = wp_json_encode( $mv );
		if ( is_string( $serialized ) && false !== strpos( $serialized, '__post:' ) ) {
			update_post_meta( $pid, (string) $mk, $resolve_meta( $mv, $file_to_att_id, $key_to_new_id ) );
		}
	}
	if ( ! empty( $item['parent_key'] ) && isset( $key_to_new_id[ $item['parent_key'] ] ) ) {
		wp_update_post(
			array(
				'ID'          => $pid,
				'post_parent' => $key_to_new_id[ $item['parent_key'] ],
			)
		);
	}
}

$paired = 0;
if ( function_exists( 'pll_save_post_translations' ) ) {
	foreach ( (array) ( $data['translations'] ?? array() ) as $grp ) {
		$map = array();
		foreach ( (array) $grp as $l => $k ) {
			if ( isset( $key_to_new_id[ $k ] ) ) {
				$map[ (string) $l ] = $key_to_new_id[ $k ];
			}
		}
		if ( count( $map ) > 1 ) {
			pll_save_post_translations( $map );
			$paired++;
		}
	}
}

// 5. Restore front page, blog page & editorial options + flush caches.
$opts = (array) ( $data['site_options'] ?? array() );
if ( ! empty( $opts['page_on_front'] ) && isset( $key_to_new_id[ $opts['page_on_front'] ] ) ) {
	update_option( 'show_on_front', 'page' );
	update_option( 'page_on_front', $key_to_new_id[ $opts['page_on_front'] ] );
}
if ( ! empty( $opts['page_for_posts'] ) && isset( $key_to_new_id[ $opts['page_for_posts'] ] ) ) {
	update_option( 'page_for_posts', $key_to_new_id[ $opts['page_for_posts'] ] );
}
foreach ( array( 'ra_team_roster', 'ra_team_gallery', 'ra_credentials', 'ra_brochure_covers', 'ra_hotel_collages' ) as $opt_key ) {
	if ( ! empty( $opts[ $opt_key ] ) && is_array( $opts[ $opt_key ] ) ) {
		update_option( $opt_key, $resolve_meta( $opts[ $opt_key ], $file_to_att_id, $key_to_new_id ), false );
	}
}

if ( function_exists( 'ra_flush_all_theme_transients' ) ) {
	ra_flush_all_theme_transients();
} else {
	foreach ( array( 'ra_tour_index_v3_vi', 'ra_tour_index_v3_en', 'ra_dest_tour_counts_vi', 'ra_dest_tour_counts_en', 'ra_nav_data_vi', 'ra_nav_data_en', 'ra_home_editorial_imgs' ) as $tk ) {
		delete_transient( $tk );
	}
}
delete_transient( 'ra_admin_overview_stats' );
flush_rewrite_rules();

echo "RESTORE COMPLETE: {$upserted} posts upserted, {$paired} Polylang pairs linked.\n";
