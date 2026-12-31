<?php
/**
 * Restore Realistic Asia WordPress content, taxonomies, Polylang pairings,
 * custom fields (`ra_*`), and media attachments from `migration/wp-content-sync/`.
 *
 * Idempotent: safe to run on a fresh WordPress install or to re-sync an existing
 * local/staging environment. Matches posts by (post_type + Polylang lang + slug).
 *
 * Usage:
 *   php migration/wp-content-sync/restore-wp-data.php [path/to/wp-load.php]
 */

declare( strict_types = 1 );

$wp_load = $argv[1] ?? 'C:/wp-realistic-asia/wordpress/wp-load.php';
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

$upload_info = wp_upload_dir();
$upload_base = rtrim( str_replace( '\\', '/', (string) $upload_info['basedir'] ), '/' );
$upload_url  = rtrim( (string) $upload_info['baseurl'], '/' );

// 1. Restore media attachments (file path -> attachment ID).
global $wpdb;
$existing_att = array();
$rows         = $wpdb->get_results( "SELECT post_id, meta_value FROM {$wpdb->postmeta} WHERE meta_key = '_wp_attached_file'" );
foreach ( $rows as $r ) {
	$existing_att[ ltrim( str_replace( '\\', '/', (string) $r->meta_value ), '/' ) ] = (int) $r->post_id;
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
		$restored_media++;
	}

	$att_id = (int) $att_id;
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

// 2. Restore taxonomy terms & `ra_style_image` term meta.
foreach ( (array) ( $data['terms'] ?? array() ) as $t ) {
	$tax  = (string) $t['taxonomy'];
	$slug = (string) $t['slug'];
	if ( ! taxonomy_exists( $tax ) || '' === $slug ) {
		continue;
	}
	$existing = get_term_by( 'slug', $slug, $tax );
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
	if ( ! empty( $t['style_image'] ) && isset( $file_to_att_id[ $t['style_image'] ] ) ) {
		update_term_meta( $tid, 'ra_style_image', $file_to_att_id[ $t['style_image'] ] );
	}
}
echo "Terms synced: " . count( (array) ( $data['terms'] ?? array() ) ) . "\n";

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

// 4. Second pass: resolve `__post:<key>` references inside meta, post_parent links, and Polylang pairs.
foreach ( (array) ( $data['posts'] ?? array() ) as $item ) {
	$pid = $key_to_new_id[ $item['key'] ] ?? 0;
	if ( ! $pid ) {
		continue;
	}
	foreach ( (array) ( $item['meta'] ?? array() ) as $mk => $mv ) {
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

// 5. Restore front page & blog page reading options + flush caches.
$opts = (array) ( $data['site_options'] ?? array() );
if ( ! empty( $opts['page_on_front'] ) && isset( $key_to_new_id[ $opts['page_on_front'] ] ) ) {
	update_option( 'show_on_front', 'page' );
	update_option( 'page_on_front', $key_to_new_id[ $opts['page_on_front'] ] );
}
if ( ! empty( $opts['page_for_posts'] ) && isset( $key_to_new_id[ $opts['page_for_posts'] ] ) ) {
	update_option( 'page_for_posts', $key_to_new_id[ $opts['page_for_posts'] ] );
}

delete_transient( 'ra_tour_index_v3_vi' );
delete_transient( 'ra_tour_index_v3_en' );
flush_rewrite_rules();

echo "RESTORE COMPLETE: {$upserted} posts upserted, {$paired} Polylang pairs linked.\n";
