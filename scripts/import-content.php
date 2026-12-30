<?php
/**
 * Import the extracted legacy content into WordPress.
 *
 * Track G3 and G4. Reads the raw snapshots written by extract-content.mjs,
 * transforms them onto the theme's content model, and writes them through the
 * WordPress data API.
 *
 * Idempotent: every record stores its source id, and a re-run updates the
 * existing post rather than creating a duplicate.
 *
 * Run: wp eval-file scripts/import-content.php
 *      RA_LIMIT=5 wp eval-file scripts/import-content.php
 *      RA_MEDIA=1 wp eval-file scripts/import-content.php
 *
 * @package RealisticAsia
 */

// No declare(strict_types) here: WP-CLI eval-file runs this through eval(),
// where a strict_types declaration is not a valid first statement.

if ( ! defined( 'WP_CLI' ) || ! WP_CLI ) {
	exit( "This script must run through WP-CLI.\n" );
}

/*
 * Options come from the environment. WP-CLI's eval-file does not forward
 * arbitrary flags to the script, so RA_LIMIT and RA_MEDIA are used instead:
 *
 *   RA_LIMIT=5 wp eval-file scripts/import-content.php
 *   RA_MEDIA=1 wp eval-file scripts/import-content.php
 */
/*
 * Constants, not globals. Under eval-file the script body runs inside a
 * function scope, so `global $var` does not reach these.
 *
 * __DIR__ resolves to a temp path under eval-file, so the project root is
 * passed in via RA_PROJECT.
 */
define( 'RA_PROJECT_ROOT', rtrim( strtr( getenv( 'RA_PROJECT' ) ?: dirname( __DIR__ ), DIRECTORY_SEPARATOR, '/' ), '/' ) );
define( 'RA_SNAPSHOT_DIR', RA_PROJECT_ROOT . '/migration/snapshots' );
define( 'RA_IMPORT_MEDIA', (bool) getenv( 'RA_MEDIA' ) );
$ra_limit = (int) ( getenv( 'RA_LIMIT' ) ?: 0 );
$ra_limit = $ra_limit > 0 ? $ra_limit : PHP_INT_MAX;

/**
 * Read one snapshot file.
 *
 * @param string $name Snapshot basename.
 * @return array<int,mixed>
 */
function ra_snapshot( string $name ): array {
	$path = RA_SNAPSHOT_DIR . '/' . $name . '.json';

	if ( ! file_exists( $path ) ) {
		WP_CLI::warning( "Missing snapshot: {$name}.json" );
		return array();
	}

	$data = json_decode( (string) file_get_contents( $path ), true );

	return is_array( $data ) ? $data : array();
}

/**
 * Find an existing post by its source id.
 *
 * This is what makes the import idempotent.
 *
 * @param string $post_type Post type.
 * @param int    $source_id Legacy id.
 */
function ra_find_by_source( string $post_type, int $source_id ): ?int {
	$found = get_posts(
		array(
			'post_type'        => $post_type,
			'post_status'      => 'any',
			'posts_per_page'   => -1,
			'fields'           => 'ids',
			'meta_key'         => 'ra_source_id',
			'meta_value'       => $source_id,
			'suppress_filters' => false,
			// Search every language, then pick the English original below.
			'lang'             => '',
		)
	);

	if ( ! $found ) {
		return null;
	}

	/*
	 * The import writes source content, which is English. Both language
	 * versions carry the same ra_source_id, so without this the importer
	 * overwrites Vietnamese translations with English text.
	 */
	if ( function_exists( 'pll_get_post_language' ) ) {
		foreach ( $found as $candidate ) {
			if ( 'en' === pll_get_post_language( (int) $candidate ) ) {
				return (int) $candidate;
			}
		}

		// No English version yet: the untagged record is the original.
		foreach ( $found as $candidate ) {
			if ( ! pll_get_post_language( (int) $candidate ) ) {
				return (int) $candidate;
			}
		}

		// Only a translation exists, so leave it alone.
		return null;
	}

	return (int) $found[0];
}

/**
 * Strip the presentational markup the legacy CMS embedded in body copy.
 *
 * The source is full of inline style="text-align: justify" and similar, which
 * must not survive into the new theme.
 *
 * @param string $html Raw HTML.
 */
function ra_clean_html( string $html ): string {
	if ( '' === trim( $html ) ) {
		return '';
	}

	// Drop inline style and class attributes; the theme owns presentation.
	$html = preg_replace( '/\s(style|class|align|width|height)="[^"]*"/i', '', $html ) ?? $html;
	$html = preg_replace( "/\s(style|class|align|width|height)='[^']*'/i", '', $html ) ?? $html;

	// Collapse empty paragraphs left behind by the old editor.
	$html = preg_replace( '/<p>(\s|&nbsp;)*<\/p>/i', '', $html ) ?? $html;

	// Normalise Windows line endings so the diff stays readable.
	$html = str_replace( "\r\n", "\n", $html );

	/*
	 * Body images arrive with no alt attribute. An empty alt is the correct
	 * markup for a decorative image and is far better than none: a missing
	 * attribute makes a screen reader read the filename aloud.
	 *
	 * Editors should replace these with real descriptions. This only stops the
	 * page being broken for assistive technology in the meantime.
	 */
	$html = preg_replace_callback(
		'/<img\b[^>]*>/i',
		static function ( array $match ): string {
			$tag = $match[0];

			if ( preg_match( '/\salt\s*=/i', $tag ) ) {
				return $tag;
			}

			// Insert before the closing bracket, keeping self-closing syntax intact.
			return (string) preg_replace( '/\s*\/?>$/', ' alt="">', $tag );
		},
		$html
	) ?? $html;

	return trim( wp_kses_post( $html ) );
}

/**
 * Sideload a media asset, reusing it if already imported.
 *
 * @param array<string,mixed> $media Media node from the source API.
 */
function ra_import_media( $media ): int {
	if ( ! RA_IMPORT_MEDIA ) {
		return 0;
	}

	// Tour detail returns featuredImage as a bare URL; listings return an
	// object. Accept both.
	if ( is_string( $media ) ) {
		$url = $media;
		// Derive the CDN asset id from the path so re-runs stay idempotent.
		$source_id = preg_match( '#/(\d+)/#', $url, $m ) ? (int) $m[1] : 0;
	} elseif ( is_array( $media ) ) {
		$source_id = (int) ( $media['id'] ?? 0 );
		$url       = (string) ( $media['originalUrl'] ?? $media['url'] ?? '' );
	} else {
		return 0;
	}

	if ( ! $source_id || ! $url ) {
		return 0;
	}

	$existing = get_posts(
		array(
			'post_type'      => 'attachment',
			'post_status'    => 'any',
			'posts_per_page' => 1,
			'fields'         => 'ids',
			'meta_key'       => 'ra_source_media_id',
			'meta_value'     => $source_id,
		)
	);

	if ( $existing ) {
		return (int) $existing[0];
	}

	require_once ABSPATH . 'wp-admin/includes/media.php';
	require_once ABSPATH . 'wp-admin/includes/file.php';
	require_once ABSPATH . 'wp-admin/includes/image.php';

	$description = is_array( $media ) ? ( $media['name'] ?? null ) : null;

	/*
	 * Many CDN assets have no file extension, for example
	 * https://cdn.realisticasia.com/1538/media-library2cNXuh
	 *
	 * media_sideload_image rejects those outright, which silently cost 82 blog
	 * posts their featured image on the first run. Download manually and derive
	 * the extension from the response Content-Type instead.
	 */
	if ( ! preg_match( '/\.(jpe?g|png|gif|webp|avif|svg)$/i', $url ) ) {
		$attachment_id = ra_sideload_extensionless( $url, $description, $media );
	} else {
		$attachment_id = media_sideload_image( $url, 0, $description, 'id' );
	}

	if ( is_wp_error( $attachment_id ) ) {
		WP_CLI::warning( "Media {$source_id} failed: " . $attachment_id->get_error_message() );
		return 0;
	}

	if ( ! $attachment_id ) {
		return 0;
	}

	update_post_meta( (int) $attachment_id, 'ra_source_media_id', $source_id );

	return (int) $attachment_id;
}

/**
 * Sideload an image whose URL carries no file extension.
 *
 * The legacy CDN serves many assets from extensionless paths. WordPress needs
 * a filename it recognises, so the extension is derived from Content-Type.
 *
 * @param string              $url         Remote URL.
 * @param string|null         $description Attachment title.
 * @param array<string,mixed>|string $media Source media node, for a filename hint.
 * @return int|WP_Error Attachment ID, or an error.
 */
function ra_sideload_extensionless( string $url, ?string $description, $media ) {
	$response = wp_remote_head( $url, array( 'timeout' => 30, 'redirection' => 3 ) );

	if ( is_wp_error( $response ) ) {
		return $response;
	}

	$content_type = (string) wp_remote_retrieve_header( $response, 'content-type' );

	$extensions = array(
		'image/jpeg' => 'jpg',
		'image/jpg'  => 'jpg',
		'image/png'  => 'png',
		'image/gif'  => 'gif',
		'image/webp' => 'webp',
		'image/avif' => 'avif',
	);

	$type = strtok( $content_type, ';' );
	$type = is_string( $type ) ? trim( strtolower( $type ) ) : '';

	if ( ! isset( $extensions[ $type ] ) ) {
		return new WP_Error( 'ra_unsupported_type', "Unsupported content type: {$content_type}" );
	}

	$temp = download_url( $url, 60 );

	if ( is_wp_error( $temp ) ) {
		return $temp;
	}

	// Prefer the source filename; fall back to the URL's last segment.
	$basename = '';
	if ( is_array( $media ) && ! empty( $media['fileName'] ) ) {
		$basename = pathinfo( (string) $media['fileName'], PATHINFO_FILENAME );
	}
	if ( '' === $basename ) {
		$basename = pathinfo( (string) wp_parse_url( $url, PHP_URL_PATH ), PATHINFO_FILENAME );
	}
	if ( '' === $basename ) {
		$basename = 'asset';
	}

	$file = array(
		'name'     => sanitize_file_name( $basename . '.' . $extensions[ $type ] ),
		'tmp_name' => $temp,
	);

	$attachment_id = media_handle_sideload( $file, 0, $description );

	if ( is_wp_error( $attachment_id ) && file_exists( $temp ) ) {
		wp_delete_file( $temp );
	}

	return $attachment_id;
}

/**
 * Create or update one post.
 *
 * @param string               $post_type Post type.
 * @param int                  $source_id Legacy id.
 * @param array<string,mixed>  $postarr   Post fields.
 * @param array<string,mixed>  $meta      Scalar meta.
 * @param array<string,array>  $groups    Repeatable groups.
 * @return array{id:int,created:bool}
 */
function ra_upsert( string $post_type, int $source_id, array $postarr, array $meta = array(), array $groups = array() ): array {
	$existing = ra_find_by_source( $post_type, $source_id );

	$postarr['post_type']   = $post_type;
	$postarr['post_status'] = $postarr['post_status'] ?? 'publish';

	if ( $existing ) {
		$postarr['ID'] = $existing;
		$post_id       = wp_update_post( $postarr, true );
	} else {
		$post_id = wp_insert_post( $postarr, true );
	}

	if ( is_wp_error( $post_id ) ) {
		WP_CLI::warning( "Upsert failed for {$post_type} {$source_id}: " . $post_id->get_error_message() );
		return array( 'id' => 0, 'created' => false );
	}

	$post_id = (int) $post_id;

	update_post_meta( $post_id, 'ra_source_id', $source_id );

	foreach ( $meta as $key => $value ) {
		if ( '' === $value || null === $value ) {
			continue;
		}
		update_post_meta( $post_id, $key, $value );
	}

	foreach ( $groups as $key => $rows ) {
		if ( $rows ) {
			update_post_meta( $post_id, $key, $rows );
		}
	}

	return array( 'id' => $post_id, 'created' => ! $existing );
}

/**
 * Append a term without replacing the ones already assigned.
 *
 * ra_set_term overwrites, which is right for a single-value relationship like
 * travel style. Traveller types are a set: a tour can suit couples and solo
 * travellers at once.
 */
function ra_add_term( int $post_id, string $taxonomy, string $name ): void {
	if ( '' === trim( $name ) ) {
		return;
	}

	$term = term_exists( $name, $taxonomy );

	if ( ! $term ) {
		$term = wp_insert_term( $name, $taxonomy );
	}

	if ( is_wp_error( $term ) ) {
		return;
	}

	wp_set_object_terms( $post_id, (int) $term['term_id'], $taxonomy, true );
}

/** Assign a term, creating it if needed. */
function ra_set_term( int $post_id, string $taxonomy, string $name ): void {
	if ( '' === trim( $name ) ) {
		return;
	}

	$term = term_exists( $name, $taxonomy );

	if ( ! $term ) {
		$term = wp_insert_term( $name, $taxonomy );
	}

	if ( is_wp_error( $term ) ) {
		return;
	}

	wp_set_object_terms( $post_id, (int) $term['term_id'], $taxonomy, false );
}

// ---------------------------------------------------------------------------
// Import
// ---------------------------------------------------------------------------

$ra_stats = array( 'created' => 0, 'updated' => 0, 'skipped' => 0 );

/** Record an upsert outcome. */
$ra_track = static function ( array $result ) use ( &$ra_stats ): void {
	if ( ! $result['id'] ) {
		$ra_stats['skipped']++;
	} elseif ( $result['created'] ) {
		$ra_stats['created']++;
	} else {
		$ra_stats['updated']++;
	}
};

WP_CLI::log( 'Importing from ' . RA_SNAPSHOT_DIR );
if ( ! RA_IMPORT_MEDIA ) {
	WP_CLI::log( 'Media import disabled. Set RA_MEDIA=1 to sideload images.' );
}

// --- Destinations ----------------------------------------------------------
WP_CLI::log( "\n[1/6] Destinations" );
/*
 * Destination bodies come from the mirror, not the API. There is no
 * destination detail route, and the listing carries only a title and an image,
 * which is why a parity check found these pages at 1% of their legacy text.
 * See scripts/extract-destination-content.mjs.
 */
$ra_destination_content = array();
$ra_content_file        = RA_SNAPSHOT_DIR . '/destinations-content.json';

if ( file_exists( $ra_content_file ) ) {
	$ra_destination_content = json_decode( (string) file_get_contents( $ra_content_file ), true ) ?: array();
	WP_CLI::log( '    recovered bodies for ' . count( $ra_destination_content ) . ' destinations' );
} else {
	WP_CLI::warning( 'No destinations-content.json; destinations import as title and image only.' );
}

foreach ( array_slice( ra_snapshot( 'destinations' ), 0, $ra_limit ) as $ra_row ) {
	$ra_recovered = $ra_destination_content[ (string) ( $ra_row['id'] ?? 0 ) ] ?? null;

	$ra_result = ra_upsert(
		'ra_destination',
		(int) ( $ra_row['id'] ?? 0 ),
		array(
			'post_title'   => (string) ( $ra_row['title'] ?? $ra_row['name'] ?? '' ),
			'post_name'    => (string) ( $ra_row['slug'] ?? '' ),
			'post_content' => $ra_recovered
				? ra_clean_html( (string) $ra_recovered['content'] )
				: ra_clean_html( (string) ( $ra_row['description'] ?? $ra_row['introduction'] ?? '' ) ),
			'post_excerpt' => $ra_recovered ? sanitize_text_field( (string) $ra_recovered['excerpt'] ) : '',
		)
	);

	if ( $ra_result['id'] && ! empty( $ra_row['featuredImage'] ) ) {
		$ra_thumb = ra_import_media( $ra_row['featuredImage'] );
		if ( $ra_thumb ) {
			set_post_thumbnail( $ra_result['id'], $ra_thumb );
		}
	}

	$ra_track( $ra_result );
}
WP_CLI::log( "    done" );

// --- Cities ----------------------------------------------------------------
WP_CLI::log( "\n[2/6] Cities" );
foreach ( array_slice( ra_snapshot( 'cities' ), 0, $ra_limit ) as $ra_row ) {
	/*
	 * City pages carry three separate content blocks in the source. Composing
	 * them into the post body keeps them editable in one place and stops the
	 * page shipping as a title with an image, which is what the first import
	 * produced before the detail route was discovered.
	 */
	$ra_city_body = ra_clean_html( (string) ( $ra_row['description'] ?? '' ) );

	if ( ! empty( $ra_row['places_of_interest'] ) ) {
		$ra_city_body .= "

<h2>" . esc_html__( 'Điểm tham quan', 'realistic-asia' ) . "</h2>
"
			. ra_clean_html( (string) $ra_row['places_of_interest'] );
	}

	if ( ! empty( $ra_row['travel_guides'] ) ) {
		$ra_city_body .= "

<h2>" . esc_html__( 'Thông tin đi lại', 'realistic-asia' ) . "</h2>
"
			. ra_clean_html( (string) $ra_row['travel_guides'] );
	}

	$ra_result = ra_upsert(
		'ra_city',
		(int) ( $ra_row['id'] ?? 0 ),
		array(
			'post_title'   => (string) ( $ra_row['name'] ?? '' ),
			'post_name'    => (string) ( $ra_row['slug'] ?? '' ),
			'post_content' => $ra_city_body,
			'post_excerpt' => wp_trim_words( wp_strip_all_tags( (string) ( $ra_row['description'] ?? '' ) ), 30 ),
		),
		array(
			'ra_latitude'  => (string) ( $ra_row['lat'] ?? '' ),
			'ra_longitude' => (string) ( $ra_row['lng'] ?? '' ),
			'ra_country'   => is_array( $ra_row['country'] ?? null )
				? (string) ( $ra_row['country']['name'] ?? '' )
				: (string) ( $ra_row['country'] ?? '' ),
			'ra_google_map' => (string) ( $ra_row['google_map'] ?? '' ),
		)
	);

	if ( $ra_result['id'] && ! empty( $ra_row['featuredImage'] ) ) {
		$ra_thumb = ra_import_media( $ra_row['featuredImage'] );
		if ( $ra_thumb ) {
			set_post_thumbnail( $ra_result['id'], $ra_thumb );
		}
	}

	$ra_track( $ra_result );
}
WP_CLI::log( "    done" );

// --- Tours -----------------------------------------------------------------
WP_CLI::log( "\n[3/6] Tours" );
$ra_tours = array_slice( ra_snapshot( 'tours-detail' ), 0, $ra_limit );
$ra_index = 0;

foreach ( $ra_tours as $ra_row ) {
	$ra_index++;

	// Itinerary rows map onto the theme's repeatable group.
	$ra_itinerary = array();
	foreach ( (array) ( $ra_row['itineraries'] ?? array() ) as $ra_day ) {
		$ra_image = 0;
		$ra_first = ( $ra_day['image'] ?? array() )[0] ?? null;
		if ( is_array( $ra_first ) ) {
			$ra_image = ra_import_media( $ra_first );
		}

		$ra_itinerary[] = array(
			'day_from'      => (int) ( $ra_day['day_from'] ?? 0 ),
			'day_to'        => (int) ( $ra_day['day_to'] ?? 0 ),
			'title'         => sanitize_text_field( (string) ( $ra_day['title'] ?? '' ) ),
			'description'   => ra_clean_html( (string) ( $ra_day['description'] ?? '' ) ),
			'image'         => $ra_image,
			'meals'         => sanitize_text_field( implode( ', ', array_map( static fn( $m ) => is_array( $m ) ? ( $m['name'] ?? '' ) : (string) $m, (array) ( $ra_day['meals'] ?? array() ) ) ) ),
			'accommodation' => sanitize_text_field( implode( ', ', array_map( static fn( $a ) => is_array( $a ) ? ( $a['name'] ?? '' ) : (string) $a, (array) ( $ra_day['accommodations'] ?? array() ) ) ) ),
		);
	}

	/*
	 * Accommodation notes live on the pivot of each linked accommodation
	 * record: 881,471 characters across 1,872 blocks, listing the hotels used
	 * at each star rating. Real source content, and worth showing.
	 */
	$ra_accommodation = array();
	foreach ( (array) ( $ra_row['accommodations'] ?? array() ) as $ra_acc ) {
		$ra_note = (string) ( $ra_acc['pivot']['description'] ?? '' );

		if ( '' !== trim( $ra_note ) ) {
			$ra_accommodation[] = ra_clean_html( $ra_note );
		}
	}

	// Who the tour suits, from the source rather than invented.
	$ra_targets = array();
	foreach ( (array) ( $ra_row['targets'] ?? array() ) as $ra_target ) {
		if ( ! empty( $ra_target['name'] ) ) {
			$ra_targets[] = sanitize_text_field( (string) $ra_target['name'] );
		}
	}

	$ra_result = ra_upsert(
		'ra_tour',
		(int) ( $ra_row['id'] ?? 0 ),
		array(
			'post_title'   => (string) ( $ra_row['name'] ?? '' ),
			'post_name'    => (string) ( $ra_row['slug'] ?? '' ),
			'post_content' => ra_clean_html( (string) ( $ra_row['introduction'] ?? '' ) ),
			'post_excerpt' => wp_trim_words( wp_strip_all_tags( (string) ( $ra_row['introduction'] ?? '' ) ), 32 ),
		),
		array(
			'ra_duration_days'   => (int) ( $ra_row['duration'] ?? 0 ),
			'ra_start_city_id'   => (int) ( $ra_row['start_city_id'] ?? 0 ),
			'ra_end_city_id'     => (int) ( $ra_row['end_city_id'] ?? 0 ),
			'ra_accommodation'   => $ra_accommodation ? implode( "\n", $ra_accommodation ) : '',
			'ra_group_min'       => (int) ( $ra_row['min_group_size'] ?? 0 ),
			'ra_group_max'       => (int) ( $ra_row['max_group_size'] ?? 0 ),
			'ra_age_min'         => (int) ( $ra_row['min_age'] ?? 0 ),
			'ra_age_max'         => (int) ( $ra_row['max_age'] ?? 0 ),
			// Deliberately NOT importing price: the source has none, and the
			// deposit model in v2.0 does not need per-tour pricing.
		),
		array( 'ra_itinerary' => $ra_itinerary )
	);

	if ( $ra_result['id'] && $ra_targets ) {
		foreach ( $ra_targets as $ra_target_name ) {
			ra_add_term( $ra_result['id'], 'ra_traveller_type', $ra_target_name );
		}
	}

	if ( $ra_result['id'] ) {
		if ( ! empty( $ra_row['travelStyle']['name'] ) ) {
			ra_set_term( $ra_result['id'], 'ra_travel_style', (string) $ra_row['travelStyle']['name'] );
		}

		$ra_duration = (int) ( $ra_row['duration'] ?? 0 );
		if ( $ra_duration ) {
			$ra_band = $ra_duration <= 5
				? __( '1-5 ngày', 'realistic-asia' )
				: ( $ra_duration <= 10 ? __( '6-10 ngày', 'realistic-asia' ) : __( 'Trên 10 ngày', 'realistic-asia' ) );
			ra_set_term( $ra_result['id'], 'ra_duration', $ra_band );
		}

		// Relate cities by source id so the relationship survives re-imports.
		$ra_city_ids = array();
		foreach ( (array) ( $ra_row['cities'] ?? array() ) as $ra_city ) {
			$ra_local = ra_find_by_source( 'ra_city', (int) ( $ra_city['id'] ?? 0 ) );
			if ( $ra_local ) {
				$ra_city_ids[] = $ra_local;
			}
		}
		if ( $ra_city_ids ) {
			update_post_meta( $ra_result['id'], 'ra_city_ids', $ra_city_ids );
		}

		if ( ! empty( $ra_row['featuredImage'] ) ) {
			$ra_thumb = ra_import_media( $ra_row['featuredImage'] );
			if ( $ra_thumb ) {
				set_post_thumbnail( $ra_result['id'], $ra_thumb );
			}
		}
	}

	$ra_track( $ra_result );

	if ( 0 === $ra_index % 25 ) {
		WP_CLI::log( "    {$ra_index}/" . count( $ra_tours ) );
	}
}
WP_CLI::log( '    ' . count( $ra_tours ) . '/' . count( $ra_tours ) );

// --- Blog posts ------------------------------------------------------------
WP_CLI::log( "\n[4/6] Blog posts" );
$ra_posts = array_slice( ra_snapshot( 'posts-detail' ), 0, $ra_limit );

foreach ( $ra_posts as $ra_row ) {
	$ra_body = (string) ( $ra_row['content'] ?? $ra_row['body'] ?? $ra_row['description'] ?? '' );

	/*
	 * Legacy blog slugs carry a numeric id prefix, as in
	 * "234-beyond-angkor-discovering-siem-reaps-living-heritage".
	 * The new slug drops it; the legacy URL is handled by a redirect.
	 * See the Track C slug decision in docs/roadmap.md.
	 */
	$ra_slug = (string) ( $ra_row['slug'] ?? '' );
	$ra_slug = preg_replace( '/^\d+-/', '', $ra_slug ) ?? $ra_slug;

	$ra_postarr = array(
		'post_title'   => (string) ( $ra_row['title'] ?? '' ),
		'post_name'    => $ra_slug,
		'post_content' => ra_clean_html( $ra_body ),
		'post_excerpt' => sanitize_text_field( (string) ( $ra_row['excerpt'] ?? '' ) ),
	);

	// Only set a date when the source has a parsable one; an empty string
	// makes wp_insert_post reject the record.
	$ra_timestamp = ! empty( $ra_row['publish_date'] ) ? strtotime( (string) $ra_row['publish_date'] ) : false;
	if ( $ra_timestamp ) {
		$ra_postarr['post_date']     = gmdate( 'Y-m-d H:i:s', $ra_timestamp );
		$ra_postarr['post_date_gmt'] = gmdate( 'Y-m-d H:i:s', $ra_timestamp );
	}

	$ra_result = ra_upsert( 'post', (int) ( $ra_row['id'] ?? 0 ), $ra_postarr );

	if ( $ra_result['id'] ) {
		foreach ( (array) ( $ra_row['categories'] ?? array() ) as $ra_category ) {
			$ra_name = is_array( $ra_category ) ? ( $ra_category['name'] ?? '' ) : (string) $ra_category;
			ra_set_term( $ra_result['id'], 'category', (string) $ra_name );
		}

		if ( ! empty( $ra_row['featuredImage'] ) ) {
			$ra_thumb = ra_import_media( $ra_row['featuredImage'] );
			if ( $ra_thumb ) {
				set_post_thumbnail( $ra_result['id'], $ra_thumb );
			}
		}
	}

	$ra_track( $ra_result );
}
WP_CLI::log( '    ' . count( $ra_posts ) . ' processed' );

// --- Travel styles ---------------------------------------------------------
WP_CLI::log( "\n[5/6] Travel styles" );
$ra_style_count = 0;
foreach ( ra_snapshot( 'travel-styles' ) as $ra_row ) {
	$ra_name = (string) ( $ra_row['name'] ?? '' );
	if ( '' === $ra_name ) {
		continue;
	}

	if ( ! term_exists( $ra_name, 'ra_travel_style' ) ) {
		wp_insert_term( $ra_name, 'ra_travel_style', array( 'slug' => (string) ( $ra_row['slug'] ?? '' ) ) );
	}
	$ra_style_count++;
}
WP_CLI::log( "    {$ra_style_count} terms" );

// --- Jobs ------------------------------------------------------------------
WP_CLI::log( "\n[6/6] Jobs" );
foreach ( array_slice( ra_snapshot( 'jobs' ), 0, $ra_limit ) as $ra_row ) {
	$ra_track(
		ra_upsert(
			'ra_job',
			(int) ( $ra_row['id'] ?? 0 ),
			array(
				'post_title'   => (string) ( $ra_row['title'] ?? '' ),
				'post_name'    => (string) ( $ra_row['slug'] ?? '' ),
				'post_content' => ra_clean_html( (string) ( $ra_row['description'] ?? '' ) ),
			),
			array(
				'ra_location'   => (string) ( $ra_row['location'] ?? '' ),
				'ra_department' => (string) ( $ra_row['department'] ?? '' ),
			)
		)
	);
}
WP_CLI::log( '    done' );

// --- Reconciliation --------------------------------------------------------
WP_CLI::log( "\n--- Result ---" );
WP_CLI::log( "  created: {$ra_stats['created']}" );
WP_CLI::log( "  updated: {$ra_stats['updated']}" );
WP_CLI::log( "  skipped: {$ra_stats['skipped']}" );

WP_CLI::log( "\n--- Counts in WordPress ---" );
foreach ( array( 'ra_tour', 'ra_destination', 'ra_city', 'ra_job', 'post' ) as $ra_type ) {
	$ra_count = wp_count_posts( $ra_type );
	WP_CLI::log( sprintf( '  %-16s %d', $ra_type, (int) ( $ra_count->publish ?? 0 ) ) );
}

WP_CLI::success( 'Import complete.' );
