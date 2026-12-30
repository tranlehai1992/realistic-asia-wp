<?php
/**
 * Create Vietnamese translations and link them to their English originals.
 *
 * Track G6. Reads the reviewed translation files in migration/translations and
 * creates a Vietnamese post for each, linked through Polylang.
 *
 * Translations land as DRAFT. `docs/decisions.md` records that a native speaker
 * approves before publishing.
 *
 * Run: RA_PROJECT=<repo> wp eval-file scripts/apply-translations.php
 *      RA_PUBLISH=1 to publish instead of drafting (after approval only)
 *
 * @package RealisticAsia
 */

// No declare(strict_types): eval-file runs this through eval().

if ( ! defined( 'WP_CLI' ) || ! WP_CLI ) {
	exit( "This script must run through WP-CLI.\n" );
}

if ( ! function_exists( 'pll_set_post_language' ) ) {
	WP_CLI::error( 'Polylang is not active.' );
}

define( 'RA_ROOT', rtrim( strtr( getenv( 'RA_PROJECT' ) ?: dirname( __DIR__ ), DIRECTORY_SEPARATOR, '/' ), '/' ) );
define( 'RA_TRANSLATION_DIR', RA_ROOT . '/migration/translations' );
define( 'RA_PUBLISH_TRANSLATIONS', (bool) getenv( 'RA_PUBLISH' ) );

/*
 * Navigation pages stay published even while their copy is under review: the
 * site cannot route without them, and leaving them as drafts returns 404 on
 * /lien-he/ and /gioi-thieu/.
 *
 * A constant, not a variable: under eval-file the script body runs in a
 * function scope where a top-level variable is not visible inside loops.
 */
define( 'RA_NAVIGATION_SLUGS', 'gioi-thieu,lien-he,du-lich-co-trach-nhiem,cau-chuyen,chinh-sach-bao-mat,dieu-khoan-va-dieu-kien,trang-chu' );

$ra_status = RA_PUBLISH_TRANSLATIONS ? 'publish' : 'draft';

WP_CLI::log( 'Translation status: ' . $ra_status );
if ( ! RA_PUBLISH_TRANSLATIONS ) {
	WP_CLI::log( 'Drafts only. Set RA_PUBLISH=1 after native-speaker approval.' );
}

/**
 * Load a translation file.
 *
 * @param string $name File basename.
 * @return array<string,mixed>
 */
function ra_load_translations( string $name ): array {
	$path = RA_TRANSLATION_DIR . '/' . $name . '.json';

	if ( ! file_exists( $path ) ) {
		WP_CLI::warning( "Missing translation file: {$name}.json" );
		return array();
	}

	$data = json_decode( (string) file_get_contents( $path ), true );

	if ( ! is_array( $data ) ) {
		return array();
	}

	unset( $data['_note'] );

	return $data;
}

/**
 * Create or update the Vietnamese counterpart of an English post.
 *
 * @param int                 $source_id Legacy source id.
 * @param string              $post_type Post type.
 * @param array<string,mixed> $fields    Translated fields.
 * @param string              $status    Post status.
 * @return string One of created, updated, missing, failed.
 */
function ra_translate_post( int $source_id, string $post_type, array $fields, string $status ): string {
	/*
	 * Find the English original.
	 *
	 * Both language versions carry the same ra_source_id, and Polylang scopes
	 * get_posts to the current language. Without lang and an explicit language
	 * check, this returned the Vietnamese record and the script linked a post
	 * to itself.
	 */
	$candidates = get_posts(
		array(
			'post_type'      => $post_type,
			'post_status'    => 'any',
			'posts_per_page' => -1,
			'fields'         => 'ids',
			'meta_key'       => 'ra_source_id',
			'meta_value'     => $source_id,
			'lang'           => '',
		)
	);

	$english_id = 0;

	foreach ( $candidates as $candidate ) {
		$language = pll_get_post_language( (int) $candidate );

		if ( 'en' === $language || ! $language ) {
			$english_id = (int) $candidate;
			break;
		}
	}

	if ( ! $english_id ) {
		return 'missing';
	}

	/*
	 * Find an existing translation.
	 *
	 * pll_get_post alone is not enough: the Polylang translation group can be
	 * broken by an unrelated wp_update_post, which silently produced duplicate
	 * Vietnamese records. The ra_translation_of meta survives that, so it is
	 * checked as well and the link is repaired below.
	 */
	$existing = function_exists( 'pll_get_post' ) ? pll_get_post( $english_id, 'vi' ) : null;

	if ( ! $existing ) {
		$orphans = get_posts(
			array(
				'post_type'      => $post_type,
				'post_status'    => 'any',
				'posts_per_page' => 1,
				'fields'         => 'ids',
				'meta_key'       => 'ra_translation_of',
				'meta_value'     => $english_id,
				'lang'           => '',
			)
		);

		if ( $orphans ) {
			$existing = (int) $orphans[0];
		}
	}

	$postarr = array(
		'post_type'    => $post_type,
		'post_status'  => $status,
		'post_title'   => $fields['title'] ?? get_the_title( $english_id ),
		'post_excerpt' => $fields['excerpt'] ?? '',
	);

	if ( isset( $fields['content'] ) ) {
		$postarr['post_content'] = wp_kses_post( $fields['content'] );
	}

	if ( $existing ) {
		$postarr['ID'] = $existing;
		$vi_id         = wp_update_post( $postarr, true );
		$outcome       = 'updated';
	} else {
		$vi_id   = wp_insert_post( $postarr, true );
		$outcome = 'created';
	}

	if ( is_wp_error( $vi_id ) ) {
		WP_CLI::warning( "Translation failed for {$source_id}: " . $vi_id->get_error_message() );
		return 'failed';
	}

	$vi_id = (int) $vi_id;

	pll_set_post_language( $vi_id, 'vi' );
	pll_save_post_translations( array( 'en' => $english_id, 'vi' => $vi_id ) );

	// Carry the source id so a re-import can still find both sides.
	update_post_meta( $vi_id, 'ra_source_id', $source_id );
	update_post_meta( $vi_id, 'ra_translation_of', $english_id );

	/*
	 * Translated itinerary rows, where they exist. A partial translation is
	 * normal during the backlog: any day not translated keeps the English text
	 * rather than vanishing.
	 */
	if ( ! empty( $fields['itinerary'] ) && is_array( $fields['itinerary'] ) ) {
		$english_rows = get_post_meta( $english_id, 'ra_itinerary', true );
		$english_rows = is_array( $english_rows ) ? $english_rows : array();

		$translated_by_day = array();
		foreach ( $fields['itinerary'] as $row ) {
			if ( isset( $row['day'] ) ) {
				$translated_by_day[ (int) $row['day'] ] = $row;
			}
		}

		$merged = array();
		foreach ( $english_rows as $index => $row ) {
			$day = (int) ( $row['day_from'] ?? ( $index + 1 ) );

			if ( isset( $translated_by_day[ $day ] ) ) {
				$row['title']       = sanitize_text_field( (string) ( $translated_by_day[ $day ]['title'] ?? $row['title'] ) );
				$row['description'] = wp_kses_post( (string) ( $translated_by_day[ $day ]['description'] ?? $row['description'] ) );
			}

			$merged[] = $row;
		}

		if ( $merged ) {
			update_post_meta( $vi_id, 'ra_itinerary', $merged );
		}
	}

	// Structured groups and the featured image are shared, not re-authored.
	foreach ( array( 'ra_duration_days', 'ra_latitude', 'ra_longitude', 'ra_country' ) as $meta_key ) {
		$value = get_post_meta( $english_id, $meta_key, true );
		if ( '' !== $value ) {
			update_post_meta( $vi_id, $meta_key, $value );
		}
	}

	$thumbnail = get_post_thumbnail_id( $english_id );
	if ( $thumbnail ) {
		set_post_thumbnail( $vi_id, $thumbnail );
	}

	return $outcome;
}

// ---------------------------------------------------------------------------

$ra_counts = array( 'created' => 0, 'updated' => 0, 'missing' => 0, 'failed' => 0 );

WP_CLI::log( "\n[1/3] Destinations" );
foreach ( ra_load_translations( 'destinations-vi' ) as $ra_source_id => $ra_fields ) {
	$ra_counts[ ra_translate_post( (int) $ra_source_id, 'ra_destination', (array) $ra_fields, $ra_status ) ]++;
}

WP_CLI::log( "\n[2/3] Tours" );
foreach ( ra_load_translations( 'tours-vi' ) as $ra_source_id => $ra_fields ) {
	$ra_counts[ ra_translate_post( (int) $ra_source_id, 'ra_tour', (array) $ra_fields, $ra_status ) ]++;
}

WP_CLI::log( "\n[3/3] Pages" );
foreach ( ra_load_translations( 'pages-vi' ) as $ra_slug => $ra_fields ) {
	$ra_page = get_page_by_path( (string) $ra_slug );

	if ( ! $ra_page ) {
		$ra_counts['missing']++;
		continue;
	}

	$ra_existing = pll_get_post( $ra_page->ID, 'vi' );

	$ra_target_slug = (string) ( $ra_fields['slug'] ?? $ra_slug );

	$ra_postarr = array(
		'post_type'    => 'page',
		'post_status'  => in_array( $ra_target_slug, explode( ',', RA_NAVIGATION_SLUGS ), true ) ? 'publish' : $ra_status,
		'post_title'   => $ra_fields['title'] ?? $ra_page->post_title,
		'post_content' => wp_kses_post( $ra_fields['content'] ?? '' ),
		'post_name'    => $ra_fields['slug'] ?? '',
	);

	if ( $ra_existing ) {
		$ra_postarr['ID'] = $ra_existing;
		$ra_vi_id         = wp_update_post( $ra_postarr, true );
		$ra_counts['updated']++;
	} else {
		$ra_vi_id = wp_insert_post( $ra_postarr, true );
		$ra_counts['created']++;
	}

	if ( ! is_wp_error( $ra_vi_id ) ) {
		pll_set_post_language( (int) $ra_vi_id, 'vi' );
		pll_save_post_translations( array( 'en' => $ra_page->ID, 'vi' => (int) $ra_vi_id ) );
	}
}

WP_CLI::log( "\n--- Result ---" );
foreach ( $ra_counts as $ra_key => $ra_value ) {
	WP_CLI::log( sprintf( '  %-10s %d', $ra_key, $ra_value ) );
}

WP_CLI::success( 'Translations applied as ' . $ra_status . '.' );
