<?php
/**
 * Shared template helpers.
 *
 * @package RealisticAsia
 */

declare( strict_types = 1 );

defined( 'ABSPATH' ) || exit;

/**
 * Render an attachment as a responsive image, or nothing if it is missing.
 *
 * Templates never assume an image exists; the source data has gaps.
 *
 * @param int    $attachment_id Attachment ID.
 * @param string $size          Registered image size.
 * @param array<string,string> $attributes Extra HTML attributes.
 */
function ra_card_image_sizes(): string {
	return '(max-width: 639px) calc(100vw - 32px), (max-width: 959px) calc(50vw - 44px), 368px';
}

/**
 * Responsive sizes attribute for full-width hero images.
 */
function ra_hero_image_sizes(): string {
	return '100vw';
}

/**
 * Render an attachment as a responsive image, or nothing if it is missing.
 *
 * Templates never assume an image exists; the source data has gaps.
 *
 * @param int    $attachment_id Attachment ID.
 * @param string $size          Registered image size.
 * @param array<string,string> $attributes Extra HTML attributes.
 */
function ra_image( int $attachment_id, string $size = 'ra-card', array $attributes = array() ): void {
	if ( ! $attachment_id ) {
		return;
	}

	$defaults = array(
		'loading'  => 'lazy',
		'decoding' => 'async',
	);

	if ( 'ra-hero' === $size ) {
		$defaults['sizes'] = ra_hero_image_sizes();
	} elseif ( 'ra-card' === $size ) {
		$defaults['sizes'] = ra_card_image_sizes();
	}

	echo wp_get_attachment_image( $attachment_id, $size, false, array_merge( $defaults, $attributes ) );
}

/**
 * Render the current post thumbnail as an LCP-optimised hero image.
 */
function ra_hero_thumbnail(): void {
	the_post_thumbnail(
		'ra-hero',
		array(
			'fetchpriority' => 'high',
			'loading'       => 'eager',
			'decoding'      => 'sync',
			'sizes'         => ra_hero_image_sizes(),
		)
	);
}

/**
 * Render the current post thumbnail for a card grid with lazy loading and tight sizes.
 */
function ra_card_thumbnail(): void {
	the_post_thumbnail(
		'ra-card',
		array(
			'loading'  => 'lazy',
			'decoding' => 'async',
			'sizes'    => ra_card_image_sizes(),
		)
	);
}

/**
 * Current language slug, normalised for cache keys.
 */
function ra_current_lang(): string {
	if ( function_exists( 'pll_current_language' ) ) {
		$lang = pll_current_language( 'slug' );
		if ( is_string( $lang ) && '' !== $lang ) {
			return $lang;
		}
	}

	return 'vi';
}

/**
 * Resolve a page ID by its Vietnamese slug, preferring the published translation
 * in the active Polylang language.
 *
 * @param string $slug Canonical page slug (e.g. 'lien-he', 'gioi-thieu').
 * @return int Post ID, or 0 when not found.
 */
function ra_get_translated_page_id( string $slug ): int {
	static $cache = array();
	$lang         = ra_current_lang();
	$cache_key    = $lang . ':' . $slug;

	if ( isset( $cache[ $cache_key ] ) ) {
		return $cache[ $cache_key ];
	}

	$page_id = function_exists( 'ra_find_page' ) ? ra_find_page( $slug ) : 0;

	if ( $page_id && function_exists( 'pll_get_post' ) ) {
		$translated = pll_get_post( $page_id, $lang );
		if ( $translated && 'publish' === get_post_status( (int) $translated ) ) {
			$page_id = (int) $translated;
		}
	}

	$cache[ $cache_key ] = $page_id;

	return $page_id;
}

/**
 * Resolve the permalink of a core page in the active language.
 *
 * Prevents /en/ visitors from being sent back to Vietnamese /lien-he/ or
 * /gioi-thieu/ links when a published English page exists.
 *
 * @param string $slug          Canonical page slug.
 * @param string $fallback_path Fallback relative path when page does not exist.
 */
function ra_get_page_url( string $slug, string $fallback_path = '/' ): string {
	$page_id = ra_get_translated_page_id( $slug );

	if ( $page_id ) {
		$url = get_permalink( $page_id );
		if ( is_string( $url ) && '' !== $url ) {
			return $url;
		}
	}

	return home_url( $fallback_path );
}

/**
 * Resolve the search string for matching imported tours to a destination.
 *
 * Most imported tours remain in English during the translation backlog, so a
 * Vietnamese destination title (e.g. "Việt Nam") should also resolve its
 * English counterpart ("Vietnam") when filtering tours.
 *
 * @param int $destination_id Destination post ID.
 */
function ra_destination_search_term( int $destination_id ): string {
	$lang = ra_current_lang();
	if ( function_exists( 'pll_get_post' ) ) {
		$translated = pll_get_post( $destination_id, $lang );
		if ( $translated && 'publish' === get_post_status( (int) $translated ) ) {
			$destination_id = (int) $translated;
		}
	}

	$title = (string) get_the_title( $destination_id );
	$clean = trim( (string) preg_replace( '/\s*\([^)]*\)/', '', $title ) );

	return '' !== $clean ? $clean : $title;
}

/**
 * Translate travel style display labels into natural Vietnamese on VI views.
 *
 * Taxonomies remain shared across languages so archive URLs stay stable, while
 * visitors on the Vietnamese site read natural Vietnamese labels instead of
 * English taxonomy slugs.
 *
 * @param string $slug     Term slug.
 * @param string $fallback Default term name.
 */
function ra_translate_style_name( string $slug, string $fallback ): string {
	if ( 'vi' !== ra_current_lang() ) {
		return $fallback;
	}

	$map = array(
		'adventure'           => 'Khám phá & Vận động',
		'beach'               => 'Nghỉ dưỡng biển',
		'culinary'            => 'Ẩm thực bản địa',
		'culture-and-history' => 'Văn hóa & Lịch sử',
		'family'              => 'Du lịch gia đình',
		'local-immersion'     => 'Trải nghiệm bản địa',
		'luxury'              => 'Nghỉ dưỡng cao cấp',
		'mice'                => 'MICE & Doanh nghiệp',
		'romantic'            => 'Lãng mạn & Tuần trăng mật',
		'slow-travel'         => 'Du lịch chậm',
		'sustainable-tours'   => 'Du lịch bền vững',
		'wellness'            => 'Chăm sóc sức khỏe',
	);

	return $map[ $slug ] ?? $fallback;
}

/**
 * Translate duration bucket display labels for EN views.
 *
 * @param string $slug     Term slug.
 * @param string $fallback Default term name.
 */
function ra_translate_duration_name( string $slug, string $fallback ): string {
	if ( 'en' !== ra_current_lang() ) {
		return $fallback;
	}

	$map = array(
		'1-5-ngay'     => '1–5 days',
		'6-10-ngay'    => '6–10 days',
		'tren-10-ngay' => 'Over 10 days',
	);

	return $map[ $slug ] ?? $fallback;
}

/**
 * Resolve a scannable destination badge label for a tour card.
 *
 * @param int $tour_id Tour post ID.
 */
function ra_tour_destination_label( int $tour_id ): string {
	$title   = mb_strtolower( (string) get_the_title( $tour_id ), 'UTF-8' );
	$is_vi   = ( 'vi' === ra_current_lang() );
	$matches = array(
		'đông dương' => $is_vi ? 'Đông Dương' : 'Indochina',
		'indochina'  => $is_vi ? 'Đông Dương' : 'Indochina',
		'mekong'     => $is_vi ? 'Việt Nam & Campuchia' : 'Vietnam & Cambodia',
		'việt nam và bali' => $is_vi ? 'Việt Nam & Bali' : 'Vietnam & Bali',
		'vietnam and bali' => $is_vi ? 'Việt Nam & Bali' : 'Vietnam & Bali',
		'việt nam'   => $is_vi ? 'Việt Nam' : 'Vietnam',
		'vietnam'    => $is_vi ? 'Việt Nam' : 'Vietnam',
		'thái lan'   => $is_vi ? 'Thái Lan' : 'Thailand',
		'thailand'   => $is_vi ? 'Thái Lan' : 'Thailand',
		'campuchia'  => $is_vi ? 'Campuchia' : 'Cambodia',
		'cambodia'   => $is_vi ? 'Campuchia' : 'Cambodia',
		'lào'        => $is_vi ? 'Lào' : 'Laos',
		'laos'       => $is_vi ? 'Lào' : 'Laos',
		'bali'       => 'Bali (Indonesia)',
		'nhật bản'   => $is_vi ? 'Nhật Bản' : 'Japan',
		'japan'      => $is_vi ? 'Nhật Bản' : 'Japan',
		'hàn quốc'   => $is_vi ? 'Hàn Quốc' : 'South Korea',
		'korea'      => $is_vi ? 'Hàn Quốc' : 'South Korea',
		'trung quốc' => $is_vi ? 'Trung Quốc' : 'China',
		'china'      => $is_vi ? 'Trung Quốc' : 'China',
		'sri lanka'  => 'Sri Lanka',
		'ấn độ'      => $is_vi ? 'Ấn Độ' : 'India',
		'india'      => $is_vi ? 'Ấn Độ' : 'India',
		'myanmar'    => 'Myanmar',
		'nepal'      => 'Nepal',
		'malaysia'   => 'Malaysia',
		'singapore'  => 'Singapore',
		'philippines'=> 'Philippines',
	);

	foreach ( $matches as $needle => $label ) {
		if ( false !== mb_strpos( $title, $needle ) ) {
			return $label;
		}
	}

	return $is_vi ? 'Châu Á' : 'Asia';
}

/**
 * Translate traveller-type taxonomy labels into natural Vietnamese on VI views.
 *
 * @param string $slug     Term slug.
 * @param string $fallback Default term name.
 */
function ra_translate_traveller_name( string $slug, string $fallback ): string {
	if ( 'vi' !== ra_current_lang() ) {
		return $fallback;
	}

	$map = array(
		'couple'      => 'Cặp đôi',
		'family-kids' => 'Gia đình có trẻ nhỏ',
		'family'      => 'Gia đình',
		'lgbt'        => 'LGBT+',
		'senior'      => 'Người lớn tuổi',
		'solo'        => 'Đi một mình',
		'youth'       => 'Giới trẻ',
		'group'       => 'Nhóm bạn',
	);

	return $map[ $slug ] ?? $fallback;
}

/**
 * Cached navigation data shared between desktop mega menu, mobile drawer, and footer.
 *
 * Eliminates duplicate destination, travel-style, and page queries that
 * previously ran twice on every single page load.
 *
 * @return array<string,mixed>
 */
function ra_get_nav_data(): array {
	static $memory = array();
	$lang          = ra_current_lang();

	if ( isset( $memory[ $lang ] ) ) {
		return $memory[ $lang ];
	}

	$transient_key = 'ra_nav_data_' . $lang;
	$cached        = get_transient( $transient_key );

	if ( is_array( $cached ) ) {
		$memory[ $lang ] = $cached;
		return $cached;
	}

	$destinations_raw = get_posts(
		array(
			'post_type'              => 'ra_destination',
			'posts_per_page'         => 15,
			'post_status'            => 'publish',
			'orderby'                => 'menu_order title',
			'order'                  => 'ASC',
			'lang'                   => $lang,
			'no_found_rows'          => true,
			'update_post_meta_cache' => false,
			'update_post_term_cache' => false,
		)
	);

	if ( empty( $destinations_raw ) ) {
		$destinations_raw = get_posts(
			array(
				'post_type'              => 'ra_destination',
				'posts_per_page'         => 15,
				'post_status'            => 'publish',
				'orderby'                => 'menu_order title',
				'order'                  => 'ASC',
				'lang'                   => '',
				'ra_untranslated_ok'     => true,
				'no_found_rows'          => true,
				'update_post_meta_cache' => false,
				'update_post_term_cache' => false,
			)
		);
	}

	$destinations = array();
	foreach ( $destinations_raw as $dest ) {
		$destinations[] = array(
			'id'    => (int) $dest->ID,
			'title' => get_the_title( $dest ),
			'slug'  => (string) $dest->post_name,
			'url'   => (string) get_permalink( $dest ),
			'lang'  => ra_untranslated_language( (int) $dest->ID ),
		);
	}

	$styles_raw = get_terms(
		array(
			'taxonomy'   => 'ra_travel_style',
			'hide_empty' => true,
			'number'     => 10,
			'lang'       => '',
		)
	);

	$styles = array();
	if ( is_array( $styles_raw ) ) {
		foreach ( $styles_raw as $style ) {
			$link = get_term_link( $style );
			if ( ! is_wp_error( $link ) ) {
				$styles[] = array(
					'name' => ra_translate_style_name( (string) $style->slug, (string) $style->name ),
					'slug' => (string) $style->slug,
					'url'  => (string) $link,
				);
			}
		}
	}

	$stories_id = (int) get_option( 'page_for_posts' );
	if ( $stories_id && function_exists( 'pll_get_post' ) ) {
		$translated_stories = pll_get_post( $stories_id, $lang );
		if ( $translated_stories && 'publish' === get_post_status( (int) $translated_stories ) ) {
			$stories_id = (int) $translated_stories;
		}
	}

	$about_id   = ra_get_translated_page_id( 'gioi-thieu' );
	$contact_id = ra_get_translated_page_id( 'lien-he' );

	$data = array(
		'destinations'       => $destinations,
		'styles'             => $styles,
		'tour_archive'       => (string) ( get_post_type_archive_link( 'ra_tour' ) ?: '' ),
		'dest_archive'       => (string) ( get_post_type_archive_link( 'ra_destination' ) ?: '' ),
		'experience_archive' => (string) ( get_post_type_archive_link( 'ra_experience' ) ?: '' ),
		'project_archive'    => (string) ( get_post_type_archive_link( 'ra_project' ) ?: '' ),
		'responsible_url'    => ra_get_page_url( 'du-lich-co-trach-nhiem', '/du-lich-co-trach-nhiem/' ),
		'stories_id'         => $stories_id,
		'stories_title'      => $stories_id ? (string) get_post_field( 'post_title', $stories_id ) : '',
		'stories_url'        => $stories_id ? (string) get_permalink( $stories_id ) : '',
		'about_id'           => $about_id,
		'about_title'        => $about_id ? (string) get_post_field( 'post_title', $about_id ) : '',
		'about_url'          => $about_id ? (string) get_permalink( $about_id ) : '',
		'contact_id'         => $contact_id,
		'contact_url'        => $contact_id ? (string) get_permalink( $contact_id ) : home_url( '/lien-he/' ),
	);

	set_transient( $transient_key, $data, HOUR_IN_SECONDS );
	$memory[ $lang ] = $data;

	return $data;
}

/**
 * Resolve the homepage hero attachment ID.
 *
 * Prefers the static front page's Featured Image so editors control it from
 * WordPress, falling back deterministically (cached, no SQL ORDER BY RAND())
 * to a published destination image. Shared by front-page.php and inc/enqueue.php
 * so the LCP hero photograph is preloaded in <head>.
 */
function ra_get_home_hero_image_id(): int {
	$front_id = (int) get_option( 'page_on_front' );
	if ( $front_id && function_exists( 'pll_get_post' ) ) {
		$translated = pll_get_post( $front_id, ra_current_lang() );
		if ( $translated && has_post_thumbnail( (int) $translated ) ) {
			return (int) get_post_thumbnail_id( (int) $translated );
		}
	}
	if ( $front_id && has_post_thumbnail( $front_id ) ) {
		return (int) get_post_thumbnail_id( $front_id );
	}

	$cached = get_transient( 'ra_home_hero_id' );
	if ( false !== $cached ) {
		return (int) $cached;
	}

	$hero_id = 0;
	$source  = get_posts(
		array(
			'post_type'              => 'ra_destination',
			'posts_per_page'         => 1,
			'post_status'            => 'publish',
			'orderby'                => 'menu_order title',
			'order'                  => 'ASC',
			'fields'                 => 'ids',
			'no_found_rows'          => true,
			'update_post_term_cache' => false,
			'lang'                   => '',
			'meta_query'             => array(
				array( 'key' => '_thumbnail_id', 'compare' => 'EXISTS' ),
			),
		)
	);

	if ( $source ) {
		$hero_id = (int) get_post_thumbnail_id( (int) $source[0] );
	}

	set_transient( 'ra_home_hero_id', $hero_id, HOUR_IN_SECONDS );

	return $hero_id;
}

/**
 * Cached filter options for the tour archive.
 *
 * @return array<string,array<int,array<string,string>>>
 */
function ra_get_tour_filter_options(): array {
	$lang          = ra_current_lang();
	$transient_key = 'ra_tour_filters_' . $lang;
	$cached        = get_transient( $transient_key );

	if ( is_array( $cached ) ) {
		return $cached;
	}

	$nav = ra_get_nav_data();

	$durations_raw = get_terms(
		array(
			'taxonomy'   => 'ra_duration',
			'hide_empty' => true,
			'lang'       => '',
		)
	);
	$durations = array();
	if ( is_array( $durations_raw ) ) {
		foreach ( $durations_raw as $term ) {
			$durations[] = array(
				'slug' => (string) $term->slug,
				'name' => ra_translate_duration_name( (string) $term->slug, (string) $term->name ),
			);
		}
	}

	$styles_raw = get_terms(
		array(
			'taxonomy'   => 'ra_travel_style',
			'hide_empty' => true,
			'lang'       => '',
		)
	);
	$styles = array();
	if ( is_array( $styles_raw ) ) {
		foreach ( $styles_raw as $term ) {
			$styles[] = array(
				'slug' => (string) $term->slug,
				'name' => ra_translate_style_name( (string) $term->slug, (string) $term->name ),
			);
		}
	}

	$data = array(
		'destinations' => array_map(
			static fn( array $d ): array => array(
				'slug'  => (string) $d['slug'],
				'title' => (string) $d['title'],
			),
			$nav['destinations']
		),
		'durations'    => $durations,
		'styles'       => $styles,
	);

	set_transient( $transient_key, $data, HOUR_IN_SECONDS );

	return $data;
}

/**
 * Flush theme navigation and filter caches when relevant content changes.
 */
function ra_flush_theme_caches(): void {
	foreach ( array( 'vi', 'en' ) as $lang ) {
		delete_transient( 'ra_nav_data_' . $lang );
		delete_transient( 'ra_tour_filters_' . $lang );
	}
	delete_transient( 'ra_home_hero_id' );
	delete_transient( 'ra_home_editorial_imgs' );
}
add_action( 'save_post', 'ra_flush_theme_caches' );
add_action( 'deleted_post', 'ra_flush_theme_caches' );
add_action( 'created_term', 'ra_flush_theme_caches' );
add_action( 'edited_term', 'ra_flush_theme_caches' );
add_action( 'delete_term', 'ra_flush_theme_caches' );
add_action( 'update_option_page_for_posts', 'ra_flush_theme_caches' );
add_action( 'update_option_page_on_front', 'ra_flush_theme_caches' );

/**
 * Render an inline Lucide SVG icon with zero external network cost.
 *
 * Follows the Lucide iconography decision in DESIGN.md and docs/decisions.md.
 *
 * @param string $name  Lucide icon name.
 * @param string $class Optional CSS classes.
 */
function ra_icon( string $name, string $class = 'ra-icon' ): string {
	if ( 'whatsapp' === $name ) {
		return sprintf(
			'<svg class="%s" width="19" height="19" viewBox="0 0 16 16" fill="currentColor" aria-hidden="true" focusable="false"><path d="M13.601 2.326A7.854 7.854 0 0 0 7.994 0C3.627 0 .068 3.558.064 7.926c0 1.399.366 2.76 1.057 3.965L0 16l4.204-1.102a7.933 7.933 0 0 0 3.79.965h.004c4.368 0 7.926-3.558 7.93-7.93A7.898 7.898 0 0 0 13.6 2.326zM7.994 14.521a6.573 6.573 0 0 1-3.356-.92l-.24-.144-2.494.654.666-2.433-.156-.251a6.56 6.56 0 0 1-1.007-3.505c0-3.626 2.957-6.584 6.591-6.584a6.56 6.56 0 0 1 4.66 1.931 6.557 6.557 0 0 1 1.928 4.66c-.004 3.639-2.961 6.592-6.592 6.592zm3.615-4.934c-.197-.099-1.17-.578-1.353-.646-.182-.065-.315-.099-.445.099-.133.197-.513.646-.627.775-.114.133-.232.148-.43.05-.197-.1-.836-.308-1.592-.985-.59-.525-.985-1.175-1.103-1.372-.114-.198-.011-.304.088-.403.087-.088.197-.232.296-.346.1-.114.133-.198.198-.33.065-.134.034-.248-.015-.347-.05-.099-.445-1.076-.612-1.47-.16-.389-.323-.335-.445-.34-.114-.007-.247-.007-.38-.007a.729.729 0 0 0-.529.247c-.182.198-.691.677-.691 1.654 0 .977.71 1.916.81 2.049.098.133 1.394 2.132 3.383 2.992.47.205.84.326 1.129.418.475.152.904.129 1.246.08.38-.058 1.171-.48 1.338-.943.164-.464.164-.86.114-.943-.049-.084-.182-.133-.38-.232z"/></svg>',
			esc_attr( $class )
		);
	}

	$paths = array(
		'search'         => '<circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/>',
		'x'              => '<path d="M18 6 6 18"/><path d="m6 6 12 12"/>',
		'menu'           => '<line x1="4" x2="20" y1="12" y2="12"/><line x1="4" x2="20" y1="6" y2="6"/><line x1="4" x2="20" y1="18" y2="18"/>',
		'chevron-down'   => '<path d="m6 9 6 6 6-6"/>',
		'chevron-left'   => '<path d="m15 18-6-6 6-6"/>',
		'chevron-right'  => '<path d="m9 18 6-6-6-6"/>',
		'plus'           => '<path d="M5 12h14"/><path d="M12 5v14"/>',
		'clock'          => '<circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/>',
		'map-pin'        => '<path d="M20 10c0 4.993-5.539 10.193-7.399 11.799a1 1 0 0 1-1.202 0C9.539 20.193 4 14.993 4 10a8 8 0 0 1 16 0"/><circle cx="12" cy="10" r="3"/>',
		'arrow-right'    => '<path d="M5 12h14"/><path d="m12 5 7 7-7 7"/>',
		'compass'        => '<circle cx="12" cy="12" r="10"/><polygon points="16.24 7.76 14.12 14.12 7.76 16.24 9.88 9.88 16.24 7.76"/>',
		'globe'          => '<circle cx="12" cy="12" r="10"/><path d="M12 2a14.5 14.5 0 0 0 0 20 14.5 14.5 0 0 0 0-20"/><path d="M2 12h20"/>',
		'leaf'           => '<path d="M11 20A7 7 0 0 1 9.8 6.1C15.5 5 17 4.48 19 2c1 2 2 4.18 2 8 0 5.5-4.78 10-10 10Z"/><path d="M2 21c0-3 1.85-5.36 5.08-6C9.5 14.52 12 13 13 12"/>',
		'shield-check'   => '<path d="M20 13c0 5-3.5 7.5-7.66 8.95a1 1 0 0 1-.67-.01C7.5 20.5 4 18 4 13V6a1 1 0 0 1 1-1c2 0 4.5-1.2 6.24-2.72a1.17 1.17 0 0 1 1.52 0C14.51 3.81 17 5 19 5a1 1 0 0 1 1 1z"/><path d="m9 12 2 2 4-4"/>',
		'user'           => '<circle cx="12" cy="8" r="3.2"/><path d="M5 20c0-4 3.1-7 7-7s7 3 7 7"/>',
		'users'          => '<path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/>',
		'calendar'       => '<path d="M8 2v4"/><path d="M16 2v4"/><rect width="18" height="18" x="3" y="4" rx="2"/><path d="M3 10h18"/>',
		'route'          => '<circle cx="6" cy="19" r="3"/><path d="M9 19h8.5a3.5 3.5 0 0 0 0-7h-11a3.5 3.5 0 0 1 0-7H15"/><circle cx="18" cy="5" r="3"/>',
		'phone'          => '<path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"/>',
		'message-circle' => '<path d="M7.9 20A9 9 0 1 0 4 16.1L2 22Z"/>',
	);

	if ( ! isset( $paths[ $name ] ) ) {
		return '';
	}

	return sprintf(
		'<svg class="%s" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">%s</svg>',
		esc_attr( $class ),
		$paths[ $name ]
	);
}

/**
 * Short editorial tagline for flagship destination tiles on the homepage.
 *
 * Mirrors the uppercase taglines used in the "Asia Through Local Eyes" grid
 * on realisticasia.com, localised cleanly for Vietnamese and English views.
 *
 * @param string $slug Destination post slug.
 */
function ra_destination_tagline( string $slug ): string {
	$is_vi = ( 'vi' === ra_current_lang() );
	$map   = array(
		'viet-nam'       => $is_vi ? 'Vẻ đẹp vượt thời gian' : 'Timeless Charm',
		'vietnam'        => $is_vi ? 'Vẻ đẹp vượt thời gian' : 'Timeless Charm',
		'thai-lan'       => $is_vi ? 'Tinh thần phương Đông' : 'Golden Spirit',
		'thailand'       => $is_vi ? 'Tinh thần phương Đông' : 'Golden Spirit',
		'campuchia'      => $is_vi ? 'Kỳ quan cổ đại' : 'Ancient Wonder',
		'cambodia'       => $is_vi ? 'Kỳ quan cổ đại' : 'Ancient Wonder',
		'lao'            => $is_vi ? 'Nhịp sống an yên' : 'Gentle Rhythms',
		'laos'           => $is_vi ? 'Nhịp sống an yên' : 'Gentle Rhythms',
		'nhat-ban'       => $is_vi ? 'Nét đẹp tinh tế' : 'Quiet Elegance',
		'japan'          => $is_vi ? 'Nét đẹp tinh tế' : 'Quiet Elegance',
		'bali-indonesia' => $is_vi ? 'Bản sắc đảo ngọc' : 'Island Traditions',
		'bali'           => $is_vi ? 'Bản sắc đảo ngọc' : 'Island Traditions',
		'han-quoc'       => $is_vi ? 'Di sản chuyển động' : 'Heritage in Motion',
		'south-korea'    => $is_vi ? 'Di sản chuyển động' : 'Heritage in Motion',
		'trung-quoc'     => $is_vi ? 'Dấu ấn ngàn năm' : 'Enduring Legacy',
		'china'          => $is_vi ? 'Dấu ấn ngàn năm' : 'Enduring Legacy',
	);

	return $map[ $slug ] ?? ( $is_vi ? 'Điểm đến châu Á' : 'Asian Destination' );
}

/**
 * Minimalist dragonfly brand emblem SVG matching realisticasia.com's framed
 * header and footer mark.
 *
 * @param string $class Optional CSS class.
 */
function ra_emblem_svg( string $class = 'ra-emblem' ): string {
	return sprintf(
		'<svg class="%s" width="24" height="24" viewBox="0 0 32 32" fill="none" stroke="currentColor" stroke-width="1.35" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">'
		. '<path d="M16 7v18"/>'
		. '<circle cx="16" cy="6.2" r="1.4" fill="currentColor" stroke="none"/>'
		. '<path d="M16 11C12 7.5 6.2 7.8 4.8 10.6c-1.2 2.4 3.5 3.6 11.2 2.4"/>'
		. '<path d="M16 11c4-3.5 9.8-3.2 11.2-.4 1.2 2.4-3.5 3.6-11.2 2.4"/>'
		. '<path d="M16 14c-3.8-.5-8.5.8-8.8 3.2-.3 2.1 3.8 2 8.8-1.1"/>'
		. '<path d="M16 14c3.8-.5 8.5.8 8.8 3.2.3 2.1-3.8 2-8.8-1.1"/>'
		. '</svg>',
		esc_attr( $class )
	);
}

/**
 * Resolve real, distinct attachment IDs for the homepage editorial bands
 * without hardcoding local database IDs.
 *
 * Prefers authentic photography from tours, experiences, projects, and the
 * Ha Long Bay guide rather than generic page thumbnails.
 *
 * @return array<string,int>
 */
function ra_get_home_editorial_images(): array {
	$cached = get_transient( 'ra_home_editorial_imgs' );
	if ( is_array( $cached ) ) {
		return $cached;
	}

	$hero_id = ra_get_home_hero_image_id();
	$pool    = array();

	foreach ( array( 'ra_tour', 'ra_experience', 'ra_project', 'ra_destination' ) as $pt ) {
		$ids = get_posts(
			array(
				'post_type'              => $pt,
				'posts_per_page'         => 10,
				'post_status'            => 'publish',
				'fields'                 => 'ids',
				'lang'                   => 'vi',
				'orderby'                => 'menu_order date',
				'order'                  => 'ASC',
				'no_found_rows'          => true,
				'update_post_term_cache' => false,
				'meta_query'             => array(
					array(
						'key'     => '_thumbnail_id',
						'compare' => 'EXISTS',
					),
				),
			)
		);
		foreach ( $ids as $pid ) {
			$tid = (int) get_post_thumbnail_id( (int) $pid );
			if ( $tid && $tid !== $hero_id && ! in_array( $tid, $pool, true ) ) {
				$pool[] = $tid;
			}
		}
	}

	// Prefer the Ha Long Bay photo for the closing banner when available.
	$halong_post  = get_page_by_path( 'thoi-diem-dep-nhat-de-du-lich-viet-nam-theo-tung-thang', OBJECT, 'post' );
	$halong_thumb = $halong_post ? (int) get_post_thumbnail_id( (int) $halong_post->ID ) : 0;

	$pick = static function ( int $index ) use ( $pool, $hero_id ): int {
		if ( isset( $pool[ $index ] ) ) {
			return (int) $pool[ $index ];
		}
		return $pool ? (int) $pool[ $index % count( $pool ) ] : $hero_id;
	};

	$result = array(
		'philosophy'  => $pick( 0 ),
		'tailor'      => $pick( 1 ),
		'closing'     => $halong_thumb ?: $pick( 2 ),
		'who_story'   => $pick( 3 ),
		'who_tours'   => $pick( 4 ),
		'who_resp'    => $pick( 5 ),
		'who_blog'    => $pick( 6 ),
		'who_proj'    => $pick( 7 ),
		'who_contact' => $pick( 8 ),
	);

	set_transient( 'ra_home_editorial_imgs', $result, HOUR_IN_SECONDS );

	return $result;
}

/**
 * Whether a post has any usable review data.
 *
 * Verified on 2026-09-02: the source has no reviews at all. Templates use this
 * to hide the review block entirely rather than render an empty rating, and
 * schema output must respect it too. See docs/decisions.md.
 *
 * @param int|null $post_id Post ID.
 */
function ra_has_reviews( ?int $post_id = null ): bool {
	$post_id = $post_id ?? get_the_ID();

	if ( ! $post_id ) {
		return false;
	}

	$count = (int) get_post_meta( $post_id, 'ra_review_count', true );

	return $count > 0;
}

/**
 * Find a term ID by slug across every language.
 *
 * Polylang filters term lookups by the current language. A slug from a filter
 * URL may belong to any language, so the lookup has to ignore that, and where
 * both a Vietnamese and an English term share a slug root, the one that
 * actually has posts wins.
 *
 * @param string $taxonomy Taxonomy name.
 * @param string $slug     Term slug from the request.
 * @return int Term ID, or 0 when not found.
 */
function ra_find_term( string $taxonomy, string $slug ): int {
	if ( '' === $slug ) {
		return 0;
	}

	$terms = get_terms(
		array(
			'taxonomy'   => $taxonomy,
			'hide_empty' => false,
			'lang'       => '',
			'slug'       => array( $slug, $slug . '-en', $slug . '-vi' ),
		)
	);

	if ( is_wp_error( $terms ) || ! $terms ) {
		return 0;
	}

	// Prefer whichever duplicate actually has tours attached.
	usort( $terms, static fn( $a, $b ) => $b->count <=> $a->count );

	return (int) $terms[0]->term_id;
}

/**
 * Clean archive title.
 *
 * WordPress prefixes archive titles with "Archives:", "Category:", and so on,
 * in English regardless of locale. The design system wants the bare name.
 *
 * @param string $title Raw archive title.
 */
function ra_clean_archive_title( string $title ): string {
	return trim( (string) preg_replace( '/^[^:]+:\s*/', '', wp_strip_all_tags( $title ) ) );
}
add_filter(
	'get_the_archive_title',
	static function ( $title ) {
		return ra_clean_archive_title( (string) $title );
	}
);

/**
 * Escape a translated string for an attribute in one call.
 *
 * @param string $text Untranslated text.
 */
function ra_attr( string $text ): string {
	// phpcs:ignore WordPress.WP.I18n.NonSingularStringLiteralText -- caller passes a literal.
	return esc_attr( __( $text, 'realistic-asia' ) );
}
