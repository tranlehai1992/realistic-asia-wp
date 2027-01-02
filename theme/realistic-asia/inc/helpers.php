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
	return '(max-width: 639px) calc(100vw - 32px), (max-width: 959px) calc(50vw - 44px), 480px';
}

/**
 * Responsive sizes attribute for 3:4 portrait tiles (Band 7 Who We Are, brochure cover).
 */
function ra_portrait_image_sizes(): string {
	return '(max-width: 767px) calc(50vw - 18px), (max-width: 1099px) calc(33vw - 24px), 280px';
}

/**
 * Responsive sizes attribute for Band 5 destination tiles (5:4 desktop, 3:4 mobile).
 * Accounts for object-fit: cover cropping on 3:2 source frames so 1x & 2x screens stay crisp.
 */
function ra_dest_tile_image_sizes(): string {
	return '(max-width: 959px) 60vw, 480px';
}

/**
 * Responsive sizes attribute for full-width hero images.
 */
function ra_hero_image_sizes(): string {
	return '100vw';
}

/**
 * Prevent tiny <=360px thumbnails (e.g. WP medium 300x200) from entering the
 * srcset of large cover-cropped cards, portraits, and heroes, where browsers
 * would otherwise pick 300w and upscale them into blurry frames.
 *
 * @param array<int,array<string,mixed>> $sources    Srcset candidates keyed by width.
 * @param array<int,int>                 $size_array Requested [width, height].
 * @return array<int,array<string,mixed>>
 */
function ra_filter_card_srcset( array $sources, array $size_array ): array {
	$requested_w = (int) ( $size_array[0] ?? 0 );
	if ( $requested_w < 580 ) {
		return $sources;
	}

	// Heroes and large split-feature photographs need >= 1000px candidates even on 1x DPR.
	$min_w    = $requested_w >= 1400 ? 1000 : 500;
	$filtered = array_filter(
		$sources,
		static fn( array $source ): bool => (int) ( $source['value'] ?? 0 ) >= $min_w
	);

	return $filtered ?: $sources;
}
add_filter( 'wp_calculate_image_srcset', 'ra_filter_card_srcset', 10, 2 );

// Disable WP 6.7+ `sizes="auto"` override on lazy images so explicit cover-crop
// `sizes` attributes remain authoritative and never pick undersized thumbnails.
add_filter( 'wp_img_tag_add_auto_sizes', '__return_false' );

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
	} elseif ( 'ra-portrait' === $size ) {
		$defaults['sizes'] = ra_portrait_image_sizes();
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
			'hide_empty' => false,
			'number'     => 12,
			'lang'       => '',
		)
	);

	$styles      = array();
	$seen_styles = array();
	if ( is_array( $styles_raw ) ) {
		foreach ( $styles_raw as $style ) {
			$base_slug = (string) preg_replace( '/-(en|vi)$/', '', (string) $style->slug );
			if ( isset( $seen_styles[ $base_slug ] ) ) {
				continue;
			}
			$link = 'en' === $lang ? home_url( '/en/phong-cach/' . $base_slug . '/' ) : get_term_link( $style );
			if ( ! is_wp_error( $link ) ) {
				$seen_styles[ $base_slug ] = true;
				$styles[]                  = array(
					'name' => ra_translate_style_name( $base_slug, (string) $style->name ),
					'slug' => $base_slug,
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
	$home_url   = function_exists( 'pll_home_url' ) ? (string) pll_home_url() : home_url( '/' );
	$dest_arch  = (string) ( get_post_type_archive_link( 'ra_destination' ) ?: '' );
	$tour_arch  = (string) ( get_post_type_archive_link( 'ra_tour' ) ?: '' );
	$about_url  = $about_id ? (string) get_permalink( $about_id ) : '';
	$resp_url   = ra_get_page_url( 'du-lich-co-trach-nhiem', '/du-lich-co-trach-nhiem/' );
	$story_url  = $stories_id ? (string) get_permalink( $stories_id ) : '';

	$resolve_optional = static function ( string $slug, string $fallback ): string {
		$url = ra_get_page_url( $slug, '' );
		return ( '' !== $url && home_url( '/' ) !== $url ) ? $url : $fallback;
	};

	$data = array(
		'destinations'       => $destinations,
		'styles'             => $styles,
		'tour_archive'       => $tour_arch,
		'dest_archive'       => $dest_arch,
		'experience_archive' => (string) ( get_post_type_archive_link( 'ra_experience' ) ?: '' ),
		'project_archive'    => (string) ( get_post_type_archive_link( 'ra_project' ) ?: '' ),
		'responsible_url'    => $resp_url,
		'stories_id'         => $stories_id,
		'stories_title'      => $stories_id ? (string) get_post_field( 'post_title', $stories_id ) : '',
		'stories_url'        => $story_url,
		'about_id'           => $about_id,
		'about_title'        => $about_id ? (string) get_post_field( 'post_title', $about_id ) : '',
		'about_url'          => $about_url,
		'contact_id'         => $contact_id,
		'contact_url'        => $contact_id ? (string) get_permalink( $contact_id ) : home_url( '/lien-he/' ),
		'privacy_url'        => ra_get_page_url( 'chinh-sach-bao-mat', '/chinh-sach-bao-mat/' ),
		'terms_url'          => ra_get_page_url( 'dieu-khoan-va-dieu-kien', '/dieu-khoan-va-dieu-kien/' ),
		'multi_url'          => $resolve_optional( 'hanh-trinh-lien-tuyen', $dest_arch ?: $tour_arch ),
		'news_url'           => $resolve_optional( 'tin-tuc-cap-nhat', $story_url ),
		'team_url'           => $resolve_optional( 'doi-ngu', ( $about_url ?: home_url( '/gioi-thieu/' ) ) . '#team' ),
		'how_url'            => $resolve_optional( 'cach-lam-viec', ( $about_url ?: home_url( '/gioi-thieu/' ) ) . '#how-we-work' ),
		'hotels_url'         => $resolve_optional( 'khach-san', $resp_url . '#accommodations' ),
		'brochures_url'      => $resolve_optional( 'an-pham', $home_url . '#brochures' ),
		'tailor_url'         => ra_get_page_url( 'hanh-trinh-thiet-ke-rieng', '/hanh-trinh-thiet-ke-rieng/' ),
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
 *
 * Ignores revisions, autosaves, and visitor enquiry records so front-end form
 * submissions never invalidate navigation transients.
 *
 * @param int|mixed $post_id Optional post ID when called from save_post / deleted_post.
 */
function ra_flush_all_theme_transients(): void {
	global $wpdb;

	foreach ( array( 'vi', 'en' ) as $lang ) {
		delete_transient( 'ra_nav_data_' . $lang );
		delete_transient( 'ra_tour_filters_' . $lang );
		delete_transient( 'ra_dest_tour_counts_' . $lang );
		delete_transient( 'ra_tour_index_v3_' . $lang );
		delete_transient( 'ra_news_topics_' . $lang );
	}
	delete_transient( 'ra_home_hero_id' );
	delete_transient( 'ra_home_editorial_imgs' );
	delete_transient( 'ra_specialist_avatar_id' );
	delete_transient( 'ra_demo_post_ids' );

	// Clear per-destination cached tour/city ID lists cleanly in one indexed query.
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
	$wpdb->query(
		"DELETE FROM {$wpdb->options} WHERE option_name LIKE '_transient_ra_dest_%' OR option_name LIKE '_transient_timeout_ra_dest_%'"
	);
}

function ra_flush_theme_caches( $post_id = 0 ): void {
	if ( is_int( $post_id ) && $post_id > 0 ) {
		if ( wp_is_post_revision( $post_id ) || wp_is_post_autosave( $post_id ) ) {
			return;
		}
		if ( 'ra_enquiry' === get_post_type( $post_id ) ) {
			return;
		}
	}

	ra_flush_all_theme_transients();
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
		'user-circle'    => '<circle cx="12" cy="12" r="9.25"/><circle cx="12" cy="10" r="3.1"/><path d="M6.4 18.4c1.2-2.3 3.2-3.5 5.6-3.5s4.4 1.2 5.6 3.5"/>',
		'users'          => '<path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/>',
		'calendar'       => '<path d="M8 2v4"/><path d="M16 2v4"/><rect width="18" height="18" x="3" y="4" rx="2"/><path d="M3 10h18"/>',
		'route'          => '<circle cx="6" cy="19" r="3"/><path d="M9 19h8.5a3.5 3.5 0 0 0 0-7h-11a3.5 3.5 0 0 1 0-7H15"/><circle cx="18" cy="5" r="3"/>',
		'phone'          => '<path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"/>',
		'mail'           => '<rect width="20" height="16" x="2" y="4" rx="2"/><path d="m22 7-8.97 5.7a1.94 1.94 0 0 1-2.06 0L2 7"/>',
		'star'           => '<polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2" fill="currentColor" stroke="none"/>',
		'message-circle' => '<path d="M7.9 20A9 9 0 1 0 4 16.1L2 22Z"/>',
		'play'           => '<polygon points="7 5 19 12 7 19 7 5" fill="currentColor" stroke="none"/>',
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

/**
 * Split destination posts into Core (Vietnam, Thailand, Cambodia, Laos) and
 * More of Asia in realisticasia.com's canonical reading order.
 *
 * @param WP_Post[] $posts Published destination posts.
 * @return array{core:WP_Post[],more:WP_Post[]}
 */
function ra_split_core_destinations( array $posts ): array {
	$core_order = array(
		'viet-nam'  => 1,
		'vietnam'   => 1,
		'thai-lan'  => 2,
		'thailand'  => 2,
		'campuchia' => 3,
		'cambodia'  => 3,
		'lao'       => 4,
		'laos'      => 4,
	);
	$more_order = array(
		'trung-quoc'     => 1,
		'china'          => 1,
		'sri-lanka'      => 2,
		'singapore'      => 3,
		'nepal'          => 4,
		'malaysia'       => 5,
		'bali-indonesia' => 6,
		'bali'           => 6,
		'indonesia'      => 6,
		'an-do'          => 7,
		'india'          => 7,
		'nhat-ban'       => 8,
		'japan'          => 8,
		'han-quoc'       => 9,
		'south-korea'    => 9,
		'philippines'    => 10,
		'myanmar'        => 11,
	);

	$norm = static fn( string $slug ): string => (string) preg_replace( '/-2$/', '', $slug );
	$core = array();
	$more = array();
	foreach ( $posts as $post ) {
		$key = $norm( (string) $post->post_name );
		if ( isset( $core_order[ $key ] ) ) {
			$core[] = $post;
		} else {
			$more[] = $post;
		}
	}
	usort( $core, static fn( WP_Post $a, WP_Post $b ): int => ( $core_order[ $norm( (string) $a->post_name ) ] ?? 99 ) <=> ( $core_order[ $norm( (string) $b->post_name ) ] ?? 99 ) );
	usort( $more, static fn( WP_Post $a, WP_Post $b ): int => ( $more_order[ $norm( (string) $a->post_name ) ] ?? 99 ) <=> ( $more_order[ $norm( (string) $b->post_name ) ] ?? 99 ) );

	return array(
		'core' => $core,
		'more' => $more,
	);
}

/**
 * Editorial quick-facts glance bar for a destination detail page.
 * Reads WP post meta first so editors can override any country in wp-admin.
 *
 * @param string $slug    Destination slug.
 * @param int    $post_id Destination post ID.
 * @return array<int,array{label:string,value:string,note:string}>
 */
function ra_destination_glance( string $slug, int $post_id ): array {
	$is_vi    = ( 'vi' === ra_current_lang() );
	$defaults = array(
		'vietnam'     => array( '10–16', 'HAN · DAD · SGN', $is_vi ? 'Quanh năm' : 'Year-round', 'GMT+7', $is_vi ? 'Bắc–Nam hoặc đi sâu 1 miền' : 'North to south, or one region in depth', $is_vi ? 'Hà Nội, Đà Nẵng, TP.HCM' : 'Hanoi, Da Nang and Ho Chi Minh City', $is_vi ? 'Bắc 10–4 · Trung 2–8 · Nam 12–4' : 'North Oct–Apr · Centre Feb–Aug · South Dec–Apr', $is_vi ? 'Cùng múi giờ Bangkok' : 'Same as Bangkok and Jakarta' ),
		'thailand'    => array( '10–14', 'BKK · CNX · HKT', $is_vi ? 'Tháng 11 – 4' : 'Nov – Apr', 'GMT+7', $is_vi ? 'Bangkok, miền Bắc và biển đảo' : 'Bangkok, northern hills and southern islands', $is_vi ? 'Bangkok, Chiang Mai, Phuket' : 'Bangkok, Chiang Mai and Phuket', $is_vi ? 'Mùa khô mát đẹp nhất toàn quốc' : 'Cool and dry across most regions', $is_vi ? 'Cùng múi giờ Việt Nam' : 'Same as Hanoi and Phnom Penh' ),
		'cambodia'    => array( '6–10', 'SAI · PNH', $is_vi ? 'Tháng 11 – 3' : 'Nov – Mar', 'GMT+7', $is_vi ? 'Angkor, Phnom Penh & vùng sông nước' : 'Angkor, Phnom Penh and quiet countryside', $is_vi ? 'Siem Reap và Phnom Penh' : 'Siem Reap and Phnom Penh', $is_vi ? 'Nắng đẹp, thuận tiện tham quan đền đài' : 'Dry, bright days for temple visits', $is_vi ? 'Cùng múi giờ Việt Nam' : 'Same as Vietnam and Thailand' ),
		'laos'        => array( '6–10', 'LPQ · VTE', $is_vi ? 'Tháng 11 – 3' : 'Nov – Mar', 'GMT+7', $is_vi ? 'Luang Prabang, sông Mê Kông & vùng núi' : 'Luang Prabang, Mekong and northern hills', $is_vi ? 'Luang Prabang và Viêng Chăn' : 'Luang Prabang and Vientiane', $is_vi ? 'Khô ráo, mát mẻ lý tưởng du ngoạn sông' : 'Cool, dry season for river cruises', $is_vi ? 'Cùng múi giờ Việt Nam' : 'Same as Thailand and Vietnam' ),
		'japan'       => array( '10–14', 'HND · NRT · KIX', $is_vi ? 'Xuân & Thu' : 'Spring & Autumn', 'GMT+9', $is_vi ? 'Tokyo, Kyoto và vùng di sản' : 'Tokyo, Kyoto and regional craft towns', $is_vi ? 'Tokyo Haneda/Narita & Osaka Kansai' : 'Tokyo and Osaka Kansai', $is_vi ? 'Hoa anh đào 3–5 · Lá đỏ 10–11' : 'Cherry blossom Mar–May · Foliage Oct–Nov', $is_vi ? 'Nhanh hơn Việt Nam 2 giờ' : '2 hours ahead of Southeast Asia' ),
		'bali'        => array( '7–12', 'DPS · CGK', $is_vi ? 'Tháng 4 – 10' : 'Apr – Oct', 'GMT+8', $is_vi ? 'Ubud văn hóa & nghỉ dưỡng ven biển' : 'Cultural Ubud paired with coastal retreats', $is_vi ? 'Denpasar Bali & Jakarta' : 'Denpasar Bali and Jakarta', $is_vi ? 'Mùa khô nắng ấm, biển lặng' : 'Dry season with warm sunny days', $is_vi ? 'Nhanh hơn Việt Nam 1 giờ' : '1 hour ahead of Bangkok' ),
		'china'       => array( '10–16', 'PEK · PVG · CAN', $is_vi ? 'Tháng 4–5 & 9–10' : 'Apr–May & Sep–Oct', 'GMT+8', $is_vi ? 'Kinh điển Bắc Kinh, Tây An, Quế Lâm' : 'Classic heritage, karst rivers and modern cities', $is_vi ? 'Bắc Kinh, Thượng Hải, Quảng Châu' : 'Beijing, Shanghai and Guangzhou', $is_vi ? 'Mùa xuân & mùa thu ôn hòa' : 'Mild spring and crisp autumn', $is_vi ? 'Một múi giờ toàn quốc' : 'Single nationwide time zone' ),
		'south-korea' => array( '7–12', 'ICN · PUS', $is_vi ? 'Tháng 4–6 & 9–11' : 'Apr–Jun & Sep–Nov', 'GMT+9', $is_vi ? 'Seoul, Gyeongju, Busan và đảo Jeju' : 'Seoul, Gyeongju, Busan and Jeju Island', $is_vi ? 'Seoul Incheon và Busan' : 'Seoul Incheon and Busan', $is_vi ? 'Hoa xuân và mùa thu lá phong' : 'Spring blossoms and autumn colours', $is_vi ? 'Cùng múi giờ Nhật Bản' : 'Same as Tokyo' ),
	);
	$aliases  = array(
		'viet-nam'       => 'vietnam',
		'thai-lan'       => 'thailand',
		'campuchia'      => 'cambodia',
		'lao'            => 'laos',
		'nhat-ban'       => 'japan',
		'bali-indonesia' => 'bali',
		'indonesia'      => 'bali',
		'trung-quoc'     => 'china',
		'han-quoc'       => 'south-korea',
	);
	$key      = $aliases[ $slug ] ?? $slug;
	$d        = $defaults[ $key ] ?? array(
		'8–14',
		$is_vi ? 'Cửa ngõ quốc tế' : 'International hubs',
		$is_vi ? 'Theo mùa tối ưu' : 'Seasonal best',
		'GMT+7/+8',
		$is_vi ? 'Thiết kế riêng theo lịch của bạn' : 'Tailored around your client’s pace',
		$is_vi ? 'Kết nối thuận tiện toàn châu Á' : 'Easy regional connections',
		$is_vi ? 'Chuyên gia tư vấn thời điểm đẹp nhất' : 'Our team advises on seasonal windows',
		$is_vi ? 'Múi giờ địa phương châu Á' : 'Local Asian time zone',
	);

	$length   = trim( (string) get_post_meta( $post_id, 'ra_ideal_length', true ) );
	$gateways = trim( (string) get_post_meta( $post_id, 'ra_gateways', true ) );
	$best     = trim( (string) get_post_meta( $post_id, 'ra_best_time_visit', true ) );
	$tz       = trim( (string) get_post_meta( $post_id, 'ra_timezone', true ) );

	return array(
		array(
			'label' => __( 'Thời lượng lý tưởng', 'realistic-asia' ),
			'value' => '' !== $length ? $length : ( $is_vi ? $d[0] . ' ngày' : $d[0] . ' days' ),
			'note'  => $d[4],
		),
		array(
			'label' => __( 'Cửa ngõ hàng không', 'realistic-asia' ),
			'value' => '' !== $gateways ? $gateways : $d[1],
			'note'  => $d[5],
		),
		array(
			'label' => __( 'Thời điểm đẹp nhất', 'realistic-asia' ),
			'value' => '' !== $best ? $best : $d[2],
			'note'  => $d[6],
		),
		array(
			'label' => __( 'Múi giờ', 'realistic-asia' ),
			'value' => '' !== $tz ? $tz : $d[3],
			'note'  => $d[7],
		),
	);
}

/**
 * Concise editorial summary for core/secondary destination cards on the
 * Destinations index, preferring a custom WordPress excerpt if present.
 *
 * @param string $slug    Destination slug.
 * @param int    $post_id Post ID.
 */
function ra_destination_summary( string $slug, int $post_id ): string {
	$is_vi = ( 'vi' === ra_current_lang() );
	$map   = array(
		'vietnam'   => $is_vi ? 'Vịnh đá vôi và bản làng vùng cao miền Bắc, Huế – Hội An trầm mặc miền Trung, sông nước Mê Kông trù phú miền Nam.' : 'Karst bays and hill villages in the north, Hue and Hoi An in the centre, the waterways of the Mekong Delta in the south.',
		'viet-nam'  => $is_vi ? 'Vịnh đá vôi và bản làng vùng cao miền Bắc, Huế – Hội An trầm mặc miền Trung, sông nước Mê Kông trù phú miền Nam.' : 'Karst bays and hill villages in the north, Hue and Hoi An in the centre, the waterways of the Mekong Delta in the south.',
		'thailand'  => $is_vi ? 'Đền chùa và nhịp sống sông Chao Phraya ở Bangkok, đồi núi Chiang Mai và những hòn đảo ngọc phương Nam.' : 'Temples and river life in Bangkok, the hills around Chiang Mai, then the islands of the Andaman and the Gulf.',
		'thai-lan'  => $is_vi ? 'Đền chùa và nhịp sống sông Chao Phraya ở Bangkok, đồi núi Chiang Mai và những hòn đảo ngọc phương Nam.' : 'Temples and river life in Bangkok, the hills around Chiang Mai, then the islands of the Andaman and the Gulf.',
		'cambodia'  => $is_vi ? 'Quần thể đền Angkor rực sáng bình minh, bến sông Phnom Penh và những làng nổi bình yên quanh biển hồ Tonlé Sap.' : 'The temples of Angkor at first light, Phnom Penh’s riverfront and the quiet villages around Tonle Sap.',
		'campuchia' => $is_vi ? 'Quần thể đền Angkor rực sáng bình minh, bến sông Phnom Penh và những làng nổi bình yên quanh biển hồ Tonlé Sap.' : 'The temples of Angkor at first light, Phnom Penh’s riverfront and the quiet villages around Tonle Sap.',
		'laos'      => $is_vi ? 'Nghi lễ khất thực sớm mai ở Luang Prabang, những ngày trôi chậm trên dòng Mê Kông và núi non thanh bình phía Bắc.' : 'Luang Prabang’s monks and markets, slow days on the Mekong and the mountains of the north.',
		'lao'       => $is_vi ? 'Nghi lễ khất thực sớm mai ở Luang Prabang, những ngày trôi chậm trên dòng Mê Kông và núi non thanh bình phía Bắc.' : 'Luang Prabang’s monks and markets, slow days on the Mekong and the mountains of the north.',
	);
	if ( isset( $map[ $slug ] ) ) {
		return $map[ $slug ];
	}
	$excerpt = trim( (string) get_the_excerpt( $post_id ) );
	if ( '' !== $excerpt ) {
		return wp_trim_words( $excerpt, 22 );
	}
	return '';
}

/**
 * Query published tours belonging to a destination, honouring optional curated
 * `ra_featured_tours` IDs first, then single-country title matches before
 * multi-country combos so country pages showcase the most relevant tours.
 *
 * @param int    $dest_id Destination post ID.
 * @param string $lang    Active Polylang language.
 * @param int    $limit   Maximum number of tours.
 */
function ra_query_tours_for_destination( int $dest_id, string $lang, int $limit = 6 ): WP_Query {
	$cache_key   = 'ra_dest_tours_' . $dest_id . '_' . $lang;
	$ordered_ids = get_transient( $cache_key );

	if ( ! is_array( $ordered_ids ) ) {
		global $wpdb;
		$term_en    = ra_destination_search_term( $dest_id );
		$term_local = trim( (string) preg_replace( '/\s*\([^)]*\)/', '', get_the_title( $dest_id ) ) );
		$terms      = array_values( array_unique( array_filter( array( $term_en, $term_local ) ) ) );

		$pinned_raw = trim( (string) get_post_meta( $dest_id, 'ra_featured_tours', true ) );
		$pinned_ids = '' !== $pinned_raw
			? array_values( array_filter( array_map( 'absint', explode( ',', $pinned_raw ) ) ) )
			: array();

		$title_rows = array();
		if ( ! empty( $terms ) ) {
			$likes  = array();
			$params = array();
			foreach ( $terms as $t ) {
				$likes[]  = 'post_title LIKE %s';
				$params[] = '%' . $wpdb->esc_like( $t ) . '%';
			}
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared
			$sql        = "SELECT ID, post_title FROM {$wpdb->posts} WHERE post_type = 'ra_tour' AND post_status = 'publish' AND (" . implode( ' OR ', $likes ) . ') ORDER BY menu_order ASC, post_date DESC LIMIT 120';
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared
			$title_rows = (array) $wpdb->get_results( $wpdb->prepare( $sql, $params ) );
		}

		// Separate pure single-country tours from multi-country combos so pure country tours rank first.
		$other_countries = array( 'thailand', 'thái lan', 'cambodia', 'campuchia', 'laos', 'lào', 'bali', 'indonesia', 'japan', 'nhật bản', 'korea', 'hàn quốc', 'china', 'trung quốc', 'myanmar', 'india', 'ấn độ', 'sri lanka', 'nepal', 'malaysia', 'singapore', 'philippines', 'vietnam', 'việt nam', 'indochina', 'đông dương', 'southeast asia', 'đông nam á' );
		$own_lower       = array_map( static fn( string $s ): string => mb_strtolower( $s, 'UTF-8' ), $terms );
		$pure_ids        = array();
		$combo_ids       = array();

		foreach ( $title_rows as $row ) {
			$rid   = (int) $row->ID;
			$lower = mb_strtolower( (string) $row->post_title, 'UTF-8' );
			$multi = false;
			foreach ( $other_countries as $oc ) {
				if ( in_array( $oc, $own_lower, true ) ) {
					continue;
				}
				if ( false !== mb_strpos( $lower, $oc ) ) {
					$multi = true;
					break;
				}
			}
			if ( $multi ) {
				$combo_ids[] = $rid;
			} else {
				$pure_ids[] = $rid;
			}
		}

		$ordered_ids = array_values( array_unique( array_merge( $pinned_ids, $pure_ids, $combo_ids ) ) );
		set_transient( $cache_key, $ordered_ids, HOUR_IN_SECONDS );
	}

	if ( ! empty( $ordered_ids ) ) {
		$q = new WP_Query(
			array(
				'post_type'      => 'ra_tour',
				'post_status'    => 'publish',
				'post__in'       => $ordered_ids,
				'orderby'        => 'post__in',
				'posts_per_page' => $limit,
				'lang'           => $lang,
				'no_found_rows'  => false,
			)
		);
		if ( $q->have_posts() ) {
			return $q;
		}
	}

	$term_en = ra_destination_search_term( $dest_id );
	return new WP_Query(
		array(
			'post_type'      => 'ra_tour',
			'post_status'    => 'publish',
			'posts_per_page' => $limit,
			's'              => $term_en,
			'lang'           => $lang,
			'orderby'        => 'menu_order date',
			'order'          => 'ASC',
			'no_found_rows'  => false,
		)
	);
}

/**
 * Resolve a crisp attachment ID for a tour card or hero, falling back to a
 * matching destination thumbnail or editorial pool image when an imported
 * snapshot tour does not yet have a dedicated featured image assigned.
 *
 * @param int $tour_id Tour post ID.
 */
function ra_tour_thumbnail_id( int $tour_id ): int {
	$thumb = (int) get_post_thumbnail_id( $tour_id );
	if ( $thumb > 0 ) {
		return $thumb;
	}

	if ( function_exists( 'pll_get_post_translations' ) ) {
		foreach ( (array) pll_get_post_translations( $tour_id ) as $sib_id ) {
			$sib_thumb = (int) get_post_thumbnail_id( (int) $sib_id );
			if ( $sib_thumb > 0 ) {
				return $sib_thumb;
			}
		}
	}

	static $pool = null;
	if ( null === $pool ) {
		$pool = get_posts(
			array(
				'post_type'              => 'attachment',
				'post_mime_type'         => 'image',
				'posts_per_page'         => 24,
				'fields'                 => 'ids',
				'orderby'                => 'ID',
				'order'                  => 'ASC',
				'no_found_rows'          => true,
				'update_post_meta_cache' => false,
				'update_post_term_cache' => false,
			)
		);
	}

	if ( empty( $pool ) ) {
		return 0;
	}

	return (int) $pool[ $tour_id % count( $pool ) ];
}

/**
 * Cached map of published sample-itinerary counts keyed by destination slug
 * (e.g. `viet-nam` / `vietnam` => 52), computed in a single lightweight query.
 *
 * @param WP_Post[] $destinations Destination posts to count for.
 * @param string    $lang         Active language slug.
 * @return array<string,int>
 */
function ra_destination_tour_counts( array $destinations, string $lang ): array {
	$key    = 'ra_dest_tour_counts_' . $lang;
	$cached = get_transient( $key );
	if ( is_array( $cached ) ) {
		return $cached;
	}

	$titles = get_posts(
		array(
			'post_type'              => 'ra_tour',
			'post_status'            => 'publish',
			'posts_per_page'         => -1,
			'lang'                   => $lang,
			'no_found_rows'          => true,
			'update_post_meta_cache' => false,
			'update_post_term_cache' => false,
		)
	);

	$lower_titles = array();
	foreach ( $titles as $tp ) {
		$lower_titles[] = mb_strtolower( (string) $tp->post_title, 'UTF-8' );
	}

	$keywords = array(
		'vietnam'        => array( 'vietnam', 'việt nam', 'indochina', 'đông dương', 'mekong', 'mê kông' ),
		'viet-nam'       => array( 'vietnam', 'việt nam', 'indochina', 'đông dương', 'mekong', 'mê kông' ),
		'thailand'       => array( 'thailand', 'thái lan', 'bangkok', 'chiang mai', 'phuket' ),
		'thai-lan'       => array( 'thailand', 'thái lan', 'bangkok', 'chiang mai', 'phuket' ),
		'cambodia'       => array( 'cambodia', 'campuchia', 'angkor', 'siem reap', 'indochina', 'đông dương' ),
		'campuchia'      => array( 'cambodia', 'campuchia', 'angkor', 'siem reap', 'indochina', 'đông dương' ),
		'laos'           => array( 'laos', 'lào', 'luang prabang', 'indochina', 'đông dương' ),
		'lao'            => array( 'laos', 'lào', 'luang prabang', 'indochina', 'đông dương' ),
		'china'          => array( 'china', 'trung quốc', 'beijing', 'bắc kinh', 'shanghai', 'thượng hải' ),
		'trung-quoc'     => array( 'china', 'trung quốc', 'beijing', 'bắc kinh', 'shanghai', 'thượng hải' ),
		'sri-lanka'      => array( 'sri lanka' ),
		'sri-lanka-2'    => array( 'sri lanka' ),
		'singapore'      => array( 'singapore' ),
		'singapore-2'    => array( 'singapore' ),
		'nepal'          => array( 'nepal', 'kathmandu', 'annapurna', 'everest' ),
		'nepal-2'        => array( 'nepal', 'kathmandu', 'annapurna', 'everest' ),
		'malaysia'       => array( 'malaysia', 'kuala lumpur', 'penang', 'borneo' ),
		'malaysia-2'     => array( 'malaysia', 'kuala lumpur', 'penang', 'borneo' ),
		'bali'           => array( 'bali', 'indonesia', 'ubud' ),
		'bali-indonesia' => array( 'bali', 'indonesia', 'ubud' ),
		'india'          => array( 'india', 'ấn độ', 'rajasthan', 'delhi', 'kerala', 'golden triangle' ),
		'an-do'          => array( 'india', 'ấn độ', 'rajasthan', 'delhi', 'kerala', 'golden triangle' ),
		'japan'          => array( 'japan', 'nhật bản', 'tokyo', 'kyoto', 'osaka' ),
		'nhat-ban'       => array( 'japan', 'nhật bản', 'tokyo', 'kyoto', 'osaka' ),
		'south-korea'    => array( 'korea', 'hàn quốc', 'seoul', 'jeju', 'busan' ),
		'han-quoc'       => array( 'korea', 'hàn quốc', 'seoul', 'jeju', 'busan' ),
		'philippines'    => array( 'philippines', 'palawan', 'cebu', 'manila', 'boracay' ),
		'philippines-2'  => array( 'philippines', 'palawan', 'cebu', 'manila', 'boracay' ),
		'myanmar'        => array( 'myanmar', 'yangon', 'bagan', 'mandalay', 'inle' ),
		'myanmar-2'      => array( 'myanmar', 'yangon', 'bagan', 'mandalay', 'inle' ),
	);

	$counts = array();
	foreach ( $destinations as $dest ) {
		$slug  = (string) $dest->post_name;
		$needles = $keywords[ $slug ] ?? array( mb_strtolower( trim( (string) preg_replace( '/\s*\([^)]*\)/', '', $dest->post_title ) ), 'UTF-8' ) );
		$n = 0;
		foreach ( $lower_titles as $t ) {
			foreach ( $needles as $needle ) {
				if ( '' !== $needle && false !== mb_strpos( $t, $needle ) ) {
					++$n;
					break;
				}
			}
		}
		$counts[ $slug ] = $n;
	}

	set_transient( $key, $counts, HOUR_IN_SECONDS );
	return $counts;
}

/**
 * Concise best-time season label for core destination cards on /destinations.
 *
 * @param string $slug Destination post slug.
 */
function ra_destination_best_time_short( string $slug ): string {
	$is_vi = ( 'vi' === ra_current_lang() );
	$map   = array(
		'vietnam'   => $is_vi ? 'Quanh năm, theo từng miền' : 'Year-round, by region',
		'viet-nam'  => $is_vi ? 'Quanh năm, theo từng miền' : 'Year-round, by region',
		'thailand'  => $is_vi ? 'Tháng 11 đến tháng 4' : 'November to April',
		'thai-lan'  => $is_vi ? 'Tháng 11 đến tháng 4' : 'November to April',
		'cambodia'  => $is_vi ? 'Tháng 11 đến tháng 3' : 'November to March',
		'campuchia' => $is_vi ? 'Tháng 11 đến tháng 3' : 'November to March',
		'laos'      => $is_vi ? 'Tháng 10 đến tháng 4' : 'October to April',
		'lao'       => $is_vi ? 'Tháng 10 đến tháng 4' : 'October to April',
	);

	return $map[ $slug ] ?? ( $is_vi ? 'Theo mùa đẹp nhất' : 'Seasonal best' );
}

/**
 * Query published `ra_city` posts linked to a destination via `ra_country`,
 * placing curated `ra_featured_cities` slugs first.
 *
 * @param int    $dest_id Destination post ID.
 * @param string $lang    Active Polylang language.
 * @return WP_Post[]
 */
function ra_query_cities_for_destination( int $dest_id, string $lang ): array {
	$cache_key  = 'ra_dest_cities_' . $dest_id . '_' . $lang;
	$cached_ids = get_transient( $cache_key );

	if ( is_array( $cached_ids ) ) {
		if ( empty( $cached_ids ) ) {
			return array();
		}
		return get_posts(
			array(
				'post_type'              => 'ra_city',
				'post_status'            => 'publish',
				'post__in'               => array_map( 'intval', $cached_ids ),
				'orderby'                => 'post__in',
				'posts_per_page'         => count( $cached_ids ),
				'lang'                   => $lang,
				'no_found_rows'          => true,
				'update_post_term_cache' => false,
			)
		);
	}

	$slug = (string) preg_replace( '/-2$/', '', (string) get_post_field( 'post_name', $dest_id ) );
	$map  = array(
		'vietnam'        => array( 'Viet Nam', 'Vietnam' ),
		'viet-nam'       => array( 'Viet Nam', 'Vietnam' ),
		'thailand'       => array( 'Thailand' ),
		'thai-lan'       => array( 'Thailand' ),
		'cambodia'       => array( 'Cambodia' ),
		'campuchia'      => array( 'Cambodia' ),
		'laos'           => array( 'Laos', "Lao People's Democratic Republic" ),
		'lao'            => array( 'Laos', "Lao People's Democratic Republic" ),
		'china'          => array( 'China' ),
		'trung-quoc'     => array( 'China' ),
		'sri-lanka'      => array( 'Sri Lanka' ),
		'singapore'      => array( 'Singapore' ),
		'nepal'          => array( 'Nepal' ),
		'malaysia'       => array( 'Malaysia' ),
		'bali'           => array( 'Indonesia' ),
		'bali-indonesia' => array( 'Indonesia' ),
		'india'          => array( 'India' ),
		'an-do'          => array( 'India' ),
		'japan'          => array( 'Japan' ),
		'nhat-ban'       => array( 'Japan' ),
		'south-korea'    => array( 'Korea, Republic of', 'South Korea' ),
		'han-quoc'       => array( 'Korea, Republic of', 'South Korea' ),
		'philippines'    => array( 'Philippines' ),
		'myanmar'        => array( 'Myanmar' ),
	);

	$countries = $map[ $slug ] ?? array();
	if ( empty( $countries ) ) {
		set_transient( $cache_key, array(), HOUR_IN_SECONDS );
		return array();
	}

	$cities = get_posts(
		array(
			'post_type'              => 'ra_city',
			'post_status'            => 'publish',
			'posts_per_page'         => 60,
			'lang'                   => $lang,
			'orderby'                => 'title',
			'order'                  => 'ASC',
			'no_found_rows'          => true,
			'update_post_term_cache' => false,
			'meta_query'             => array(
				array(
					'key'     => 'ra_country',
					'value'   => $countries,
					'compare' => 'IN',
				),
			),
		)
	);

	if ( empty( $cities ) ) {
		set_transient( $cache_key, array(), HOUR_IN_SECONDS );
		return array();
	}

	$featured_raw = trim( (string) get_post_meta( $dest_id, 'ra_featured_cities', true ) );
	if ( '' !== $featured_raw ) {
		$priority = array_flip( array_values( array_filter( array_map( 'trim', explode( ',', $featured_raw ) ) ) ) );
		usort(
			$cities,
			static function ( WP_Post $a, WP_Post $b ) use ( $priority ): int {
				$pa = $priority[ $a->post_name ] ?? 999;
				$pb = $priority[ $b->post_name ] ?? 999;
				if ( $pa !== $pb ) {
					return $pa <=> $pb;
				}
				return strcmp( $a->post_title, $b->post_title );
			}
		);
	}

	set_transient(
		$cache_key,
		array_map( static fn( WP_Post $c ): int => (int) $c->ID, $cities ),
		HOUR_IN_SECONDS
	);

	return $cities;
}

/**
 * Climate legend labels (codes 1..6) for the regional monthly weather matrix.
 *
 * @return array<int,string>
 */
function ra_weather_legend(): array {
	return array(
		1 => __( 'Thời tiết đẹp, không mưa', 'realistic-asia' ),
		2 => __( 'Nắng nóng và độ ẩm cao', 'realistic-asia' ),
		3 => __( 'Nhiệt đới, có thể có mưa rào nhẹ', 'realistic-asia' ),
		4 => __( 'Nhiệt đới, xác suất mưa cao', 'realistic-asia' ),
		5 => __( 'Có khả năng có bão và áp thấp', 'realistic-asia' ),
		6 => __( 'Mát đến se lạnh (về đêm)', 'realistic-asia' ),
	);
}

/**
 * Clean inline SVG icon for each climate code (1..6) matching realisticasia.com.
 *
 * @param int $code Climate state code 1..6.
 */
function ra_weather_icon_svg( int $code ): string {
	switch ( $code ) {
		case 1: // Pleasant sun.
			return '<svg class="wx-icon wx-icon--pleasant" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="4.2"/><path d="M12 2.5v2.2M12 19.3v2.2M4.9 4.9l1.6 1.6M17.5 17.5l1.6 1.6M2.5 12h2.2M19.3 12h2.2M4.9 19.1l1.6-1.6M17.5 6.5l1.6-1.6"/></svg>';
		case 2: // High heat & humidity.
			return '<svg class="wx-icon wx-icon--heat" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M14 14.76V3.5a2.5 2.5 0 0 0-5 0v11.26a4.5 4.5 0 1 0 5 0Z"/><circle cx="11.5" cy="17.5" r="1.4" fill="currentColor" stroke="none"/></svg>';
		case 3: // Tropical intermittent rain.
			return '<svg class="wx-icon wx-icon--mixed" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M7.5 15.5h9a3.5 3.5 0 0 0 .5-6.96A5 5 0 0 0 7.2 7.5a3.5 3.5 0 0 0 .3 8Z"/><path d="M9.5 18.5v2M14.5 18.5v2"/></svg>';
		case 4: // High chance of rain.
			return '<svg class="wx-icon wx-icon--rain" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6.5 14.5h11a3.5 3.5 0 0 0 .4-6.98 5.2 5.2 0 0 0-10.1-1.1A3.6 3.6 0 0 0 6.5 14.5Z"/><path d="M8 17.5l-1 3M12 17.5l-1 3M16 17.5l-1 3"/></svg>';
		case 5: // Storm / typhoon risk.
			return '<svg class="wx-icon wx-icon--storm" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6.5 14h11a3.5 3.5 0 0 0 .4-6.98 5.2 5.2 0 0 0-10.1-1.1A3.6 3.6 0 0 0 6.5 14Z"/><path d="M13 14l-2 4h3l-2 4"/></svg>';
		case 6: // Cool / cold at night.
		default:
			return '<svg class="wx-icon wx-icon--cool" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3v18M4.2 7.5l15.6 9M19.8 7.5l-15.6 9"/><path d="M10 5l2 2 2-2M10 19l2-2 2 2"/></svg>';
	}
}

/**
 * Normalize a destination slug or city `ra_country` value into a canonical
 * country key shared across Vietnamese and English queries.
 *
 * @param string $raw Country name or destination slug.
 */
function ra_normalize_country_key( string $raw ): string {
	$key = trim( mb_strtolower( $raw, 'UTF-8' ) );
	$key = (string) preg_replace( '/-2$/', '', $key );
	$map = array(
		'viet nam'                         => 'vietnam',
		'vietnam'                          => 'vietnam',
		'viet-nam'                         => 'vietnam',
		'việt nam'                         => 'vietnam',
		'thailand'                         => 'thailand',
		'thai-lan'                         => 'thailand',
		'thái lan'                         => 'thailand',
		'cambodia'                         => 'cambodia',
		'campuchia'                        => 'cambodia',
		'laos'                             => 'laos',
		'lao'                              => 'laos',
		'lào'                              => 'laos',
		"lao people's democratic republic" => 'laos',
		'indonesia'                        => 'bali',
		'bali'                             => 'bali',
		'bali (indonesia)'                 => 'bali',
		'bali-indonesia'                   => 'bali',
		'china'                            => 'china',
		'trung-quoc'                       => 'china',
		'trung quốc'                       => 'china',
		'japan'                            => 'japan',
		'nhat-ban'                         => 'japan',
		'nhật bản'                         => 'japan',
		'korea, republic of'               => 'south-korea',
		'south korea'                      => 'south-korea',
		'south-korea'                      => 'south-korea',
		'han-quoc'                         => 'south-korea',
		'hàn quốc'                         => 'south-korea',
		'india'                            => 'india',
		'an-do'                            => 'india',
		'ấn độ'                            => 'india',
		'sri lanka'                        => 'sri-lanka',
		'sri-lanka'                        => 'sri-lanka',
		'nepal'                            => 'nepal',
		'malaysia'                         => 'malaysia',
		'singapore'                        => 'singapore',
		'philippines'                      => 'philippines',
		'myanmar'                          => 'myanmar',
	);

	return $map[ $key ] ?? sanitize_title( $key );
}

/**
 * Localized display label for a canonical country key.
 *
 * @param string $country_key Canonical country key.
 * @param string $lang        Language slug (`vi` or `en`).
 */
function ra_country_label( string $country_key, string $lang ): string {
	$is_vi = ( 'vi' === $lang );
	$labels = array(
		'vietnam'     => $is_vi ? 'Việt Nam' : 'Vietnam',
		'thailand'    => $is_vi ? 'Thái Lan' : 'Thailand',
		'cambodia'    => $is_vi ? 'Campuchia' : 'Cambodia',
		'laos'        => $is_vi ? 'Lào' : 'Laos',
		'bali'        => 'Bali (Indonesia)',
		'china'       => $is_vi ? 'Trung Quốc' : 'China',
		'japan'       => $is_vi ? 'Nhật Bản' : 'Japan',
		'south-korea' => $is_vi ? 'Hàn Quốc' : 'South Korea',
		'india'       => $is_vi ? 'Ấn Độ' : 'India',
		'sri-lanka'   => 'Sri Lanka',
		'nepal'       => 'Nepal',
		'malaysia'    => 'Malaysia',
		'singapore'   => 'Singapore',
		'philippines' => 'Philippines',
		'myanmar'     => 'Myanmar',
	);

	return $labels[ $country_key ] ?? ucwords( str_replace( '-', ' ', $country_key ) );
}

/**
 * Build and cache a lightweight relational index of all published tours for
 * instant multi-facet filtering (Search, Country, Length, Style, Includes/Place)
 * across Multi-Country, Ready-to-Sell Tours, and Travel Style archives.
 *
 * @param string $lang Active Polylang language (`vi` or `en`).
 * @return array<int,array<string,mixed>>
 */
function ra_tour_catalogue_index( string $lang ): array {
	$cache_key = 'ra_tour_index_v3_' . $lang;
	$cached    = get_transient( $cache_key );
	if ( is_array( $cached ) ) {
		return $cached;
	}

	// Load all cities (active language + fallback) for fast ID -> slug/name/country lookup.
	$all_cities = get_posts(
		array(
			'post_type'              => 'ra_city',
			'post_status'            => 'publish',
			'posts_per_page'         => -1,
			'lang'                   => '',
			'no_found_rows'          => true,
			'update_post_term_cache' => false,
		)
	);
	$city_map = array();
	foreach ( $all_cities as $city ) {
		$cid      = (int) $city->ID;
		$raw_ctry = trim( (string) get_post_meta( $cid, 'ra_country', true ) );
		if ( '' === $raw_ctry && function_exists( 'pll_get_post' ) ) {
			$en_cid = (int) pll_get_post( $cid, 'en' );
			if ( $en_cid && $en_cid !== $cid ) {
				$raw_ctry = trim( (string) get_post_meta( $en_cid, 'ra_country', true ) );
			}
		}
		$city_map[ $cid ] = array(
			'slug'    => (string) preg_replace( '/-en$/', '', (string) $city->post_name ),
			'name'    => trim( (string) $city->post_title ),
			'country' => '' !== $raw_ctry ? ra_normalize_country_key( $raw_ctry ) : '',
		);
	}

	$tours = get_posts(
		array(
			'post_type'      => 'ra_tour',
			'post_status'    => 'publish',
			'posts_per_page' => -1,
			'lang'           => $lang,
			'orderby'        => array(
				'menu_order' => 'ASC',
				'ID'         => 'DESC',
			),
			'no_found_rows'  => true,
		)
	);

	$index = array();
	foreach ( $tours as $tour ) {
		$tid  = (int) $tour->ID;
		$cids = get_post_meta( $tid, 'ra_city_ids', true );
		if ( ( ! is_array( $cids ) || empty( $cids ) ) && function_exists( 'pll_get_post' ) ) {
			$sib = (int) pll_get_post( $tid, 'vi' === $lang ? 'en' : 'vi' );
			if ( $sib ) {
				$cids = get_post_meta( $sib, 'ra_city_ids', true );
			}
		}
		$cids = is_array( $cids ) ? array_map( 'intval', $cids ) : array();

		$countries = array();
		$places    = array();
		foreach ( $cids as $cid ) {
			$resolved_cid = $cid;
			if ( function_exists( 'pll_get_post' ) ) {
				$lang_cid = (int) pll_get_post( $cid, $lang );
				if ( $lang_cid && isset( $city_map[ $lang_cid ] ) ) {
					$resolved_cid = $lang_cid;
				}
			}
			$info = $city_map[ $resolved_cid ] ?? $city_map[ $cid ] ?? null;
			if ( ! $info ) {
				continue;
			}
			if ( '' !== $info['country'] ) {
				$countries[ $info['country'] ] = true;
			}
			if ( '' !== $info['slug'] && '' !== $info['name'] ) {
				$places[ $info['slug'] ] = $info['name'];
			}
		}

		$days = (int) get_post_meta( $tid, 'ra_duration_days', true );
		if ( ! $days && function_exists( 'pll_get_post' ) ) {
			$sib = (int) pll_get_post( $tid, 'vi' === $lang ? 'en' : 'vi' );
			if ( $sib ) {
				$days = (int) get_post_meta( $sib, 'ra_duration_days', true );
			}
		}

		$dur_terms   = get_the_terms( $tid, 'ra_duration' );
		$dur_slugs   = is_array( $dur_terms ) ? array_map( static fn( $t ): string => (string) $t->slug, $dur_terms ) : array();
		$style_terms = get_the_terms( $tid, 'ra_travel_style' );
		$style_slugs = array();
		if ( is_array( $style_terms ) ) {
			foreach ( $style_terms as $st ) {
				$style_slugs[] = (string) preg_replace( '/-(en|vi)$/', '', (string) $st->slug );
			}
		}

		$country_keys  = array_keys( $countries );
		$country_names = array_map( static fn( string $ck ): string => ra_country_label( $ck, $lang ), $country_keys );
		$blob_parts    = array_merge(
			array( (string) $tour->post_title, wp_strip_all_tags( (string) $tour->post_excerpt ) ),
			array_values( $places ),
			$country_names
		);

		$has_thumb = (int) get_post_thumbnail_id( $tid ) > 0;
		if ( ! $has_thumb && function_exists( 'pll_get_post' ) ) {
			$sib = (int) pll_get_post( $tid, 'vi' === $lang ? 'en' : 'vi' );
			if ( $sib ) {
				$has_thumb = (int) get_post_thumbnail_id( $sib ) > 0;
			}
		}

		$index[] = array(
			'id'          => $tid,
			'search_blob' => mb_strtolower( implode( ' ', $blob_parts ), 'UTF-8' ),
			'days'        => $days,
			'dur_slugs'   => $dur_slugs,
			'style_slugs' => array_values( array_unique( $style_slugs ) ),
			'countries'   => $country_keys,
			'places'      => $places,
			'is_multi'    => count( $country_keys ) >= 2,
			'has_thumb'   => $has_thumb,
		);
	}

	set_transient( $cache_key, $index, HOUR_IN_SECONDS );
	return $index;
}

/**
 * Flush cached tour catalogue indexes whenever a tour or city is updated.
 */
function ra_flush_tour_catalogue_index(): void {
	delete_transient( 'ra_tour_index_v3_vi' );
	delete_transient( 'ra_tour_index_v3_en' );
}
add_action( 'save_post_ra_tour', 'ra_flush_tour_catalogue_index' );
add_action( 'save_post_ra_city', 'ra_flush_tour_catalogue_index' );

/**
 * Filter tours from `ra_tour_catalogue_index()` and return matching IDs plus
 * faceted filter options (`countries`, `lengths`, `styles`, `places`) scoped
 * cleanly to the active page's base pool.
 *
 * @param array<string,mixed> $args Filter parameters.
 * @return array<string,mixed>
 */
function ra_filter_tour_catalogue( array $args ): array {
	$lang        = (string) ( $args['lang'] ?? ra_current_lang() );
	$multi_only  = ! empty( $args['multi_only'] );
	$fixed_style = (string) ( $args['fixed_style'] ?? '' );
	$q           = trim( (string) ( $args['q'] ?? '' ) );
	$country_raw = trim( (string) ( $args['country'] ?? '' ) );
	$country     = '' !== $country_raw ? ra_normalize_country_key( $country_raw ) : '';
	$length      = trim( (string) ( $args['length'] ?? '' ) );
	$style       = trim( (string) ( $args['style'] ?? '' ) );
	$place       = trim( (string) ( $args['place'] ?? '' ) );
	$length_mode = (string) ( $args['length_mode'] ?? 'multi' );

	$index = ra_tour_catalogue_index( $lang );

	// Step 1: Narrow to base pool (Multi-Country, Travel Style, or Full Catalogue).
	$pool = array();
	foreach ( $index as $row ) {
		if ( $multi_only && empty( $row['is_multi'] ) ) {
			continue;
		}
		if ( '' !== $fixed_style ) {
			$norm_fixed = (string) preg_replace( '/-(en|vi)$/', '', $fixed_style );
			if ( ! in_array( $norm_fixed, $row['style_slugs'], true ) ) {
				continue;
			}
		}
		$pool[] = $row;
	}

	// Step 2: Build faceted dropdown options from the base pool.
	$country_counts = array();
	$place_counts   = array();
	$place_labels   = array();
	$style_counts   = array();
	$len_counts     = array(
		'up-to-9' => 0,
		'10-14'   => 0,
		'15-plus' => 0,
		'1-5-ngay'     => 0,
		'6-10-ngay'    => 0,
		'tren-10-ngay' => 0,
	);

	foreach ( $pool as $row ) {
		foreach ( $row['countries'] as $ck ) {
			$country_counts[ $ck ] = ( $country_counts[ $ck ] ?? 0 ) + 1;
		}
		foreach ( $row['places'] as $pslug => $pname ) {
			$place_counts[ $pslug ] = ( $place_counts[ $pslug ] ?? 0 ) + 1;
			$place_labels[ $pslug ] = $pname;
		}
		foreach ( $row['style_slugs'] as $ss ) {
			$style_counts[ $ss ] = ( $style_counts[ $ss ] ?? 0 ) + 1;
		}
		$d = (int) $row['days'];
		if ( $d > 0 && $d <= 9 ) {
			++$len_counts['up-to-9'];
		} elseif ( $d >= 10 && $d <= 14 ) {
			++$len_counts['10-14'];
		} elseif ( $d >= 15 ) {
			++$len_counts['15-plus'];
		}
		if ( $d > 0 && $d <= 5 ) {
			++$len_counts['1-5-ngay'];
		} elseif ( $d >= 6 && $d <= 10 ) {
			++$len_counts['6-10-ngay'];
		} elseif ( $d > 10 ) {
			++$len_counts['tren-10-ngay'];
		}
	}

	arsort( $country_counts );
	$countries_opt = array();
	foreach ( $country_counts as $ck => $cnt ) {
		$countries_opt[ $ck ] = array(
			'label' => ra_country_label( $ck, $lang ),
			'count' => $cnt,
		);
	}

	arsort( $place_counts );
	$places_opt = array();
	foreach ( array_slice( $place_counts, 0, 36, true ) as $pslug => $cnt ) {
		$places_opt[ $pslug ] = array(
			'label' => $place_labels[ $pslug ],
			'count' => $cnt,
		);
	}

	arsort( $style_counts );
	$styles_opt = array();
	foreach ( $style_counts as $ss => $cnt ) {
		$styles_opt[ $ss ] = array(
			'label' => ra_translate_style_name( $ss, ucwords( str_replace( '-', ' ', $ss ) ) ),
			'count' => $cnt,
		);
	}

	if ( 'standard' === $length_mode ) {
		$lengths_opt = array(
			'1-5-ngay'     => array(
				'label' => ra_translate_duration_name( '1-5-ngay', '1–5 ngày' ),
				'count' => $len_counts['1-5-ngay'],
			),
			'6-10-ngay'    => array(
				'label' => ra_translate_duration_name( '6-10-ngay', '6–10 ngày' ),
				'count' => $len_counts['6-10-ngay'],
			),
			'tren-10-ngay' => array(
				'label' => ra_translate_duration_name( 'tren-10-ngay', 'Trên 10 ngày' ),
				'count' => $len_counts['tren-10-ngay'],
			),
		);
	} else {
		$lengths_opt = array(
			'up-to-9' => array(
				'label' => __( 'Đến 9 ngày', 'realistic-asia' ),
				'count' => $len_counts['up-to-9'],
			),
			'10-14'   => array(
				'label' => __( '10–14 ngày', 'realistic-asia' ),
				'count' => $len_counts['10-14'],
			),
			'15-plus' => array(
				'label' => __( 'Từ 15 ngày', 'realistic-asia' ),
				'count' => $len_counts['15-plus'],
			),
		);
	}
	$lengths_opt = array_filter( $lengths_opt, static fn( array $item ): bool => $item['count'] > 0 );

	// Step 3: Apply active filters.
	$q_lc       = mb_strtolower( $q, 'UTF-8' );
	$norm_style = (string) preg_replace( '/-(en|vi)$/', '', $style );
	$norm_place = (string) preg_replace( '/-en$/', '', $place );

	$with_thumb    = array();
	$without_thumb = array();
	foreach ( $pool as $row ) {
		if ( '' !== $q_lc && false === mb_strpos( $row['search_blob'], $q_lc ) ) {
			continue;
		}
		if ( '' !== $country && ! in_array( $country, $row['countries'], true ) ) {
			continue;
		}
		if ( '' !== $length ) {
			$d = (int) $row['days'];
			switch ( $length ) {
				case 'up-to-9':
					$ok_len = ( $d > 0 && $d <= 9 );
					break;
				case '10-14':
					$ok_len = ( $d >= 10 && $d <= 14 );
					break;
				case '15-plus':
					$ok_len = ( $d >= 15 );
					break;
				case 'short':
					$ok_len = ( $d > 0 && $d <= 7 );
					break;
				case 'medium':
					$ok_len = ( $d >= 8 && $d <= 14 );
					break;
				case 'long':
					$ok_len = ( $d >= 15 );
					break;
				case '1-5-ngay':
					$ok_len = ( $d > 0 && $d <= 5 ) || in_array( '1-5-ngay', $row['dur_slugs'], true );
					break;
				case '6-10-ngay':
					$ok_len = ( $d >= 6 && $d <= 10 ) || in_array( '6-10-ngay', $row['dur_slugs'], true );
					break;
				case 'tren-10-ngay':
					$ok_len = ( $d > 10 ) || in_array( 'tren-10-ngay', $row['dur_slugs'], true );
					break;
				default:
					$ok_len = in_array( $length, $row['dur_slugs'], true );
					break;
			}
			if ( ! $ok_len ) {
				continue;
			}
		}
		if ( '' !== $norm_style && ! in_array( $norm_style, $row['style_slugs'], true ) ) {
			continue;
		}
		if ( '' !== $norm_place && ! isset( $row['places'][ $norm_place ] ) ) {
			continue;
		}

		if ( ! empty( $row['has_thumb'] ) ) {
			$with_thumb[] = (int) $row['id'];
		} else {
			$without_thumb[] = (int) $row['id'];
		}
	}

	return array(
		'matched_ids' => array_merge( $with_thumb, $without_thumb ),
		'country'     => $country,
		'place'       => $norm_place,
		'style'       => $norm_style,
		'countries'   => $countries_opt,
		'lengths'     => $lengths_opt,
		'styles'      => $styles_opt,
		'places'      => $places_opt,
	);
}

/**
 * Resolve the featured attachment ID for a `ra_travel_style` term from
 * `ra_style_image` term meta, falling back to a style tour thumbnail.
 *
 * @param int $term_id Term ID.
 */
function ra_travel_style_image_id( int $term_id ): int {
	$img = (int) get_term_meta( $term_id, 'ra_style_image', true );
	if ( $img > 0 && wp_attachment_is_image( $img ) ) {
		return $img;
	}
	return 0;
}

/**
 * Editorial lead, narrative and 3 numbered design pillars for each Travel Style,
 * matching realisticasia.com/travel-style/{slug} in both Vietnamese and English.
 *
 * @param string $slug Travel style term slug.
 * @param string $lang Active Polylang language (`vi` or `en`).
 * @return array{lead:string,about:string,pillars:array<int,array{title:string,text:string}>}
 */
function ra_travel_style_editorial( string $slug, string $lang ): array {
	$is_vi = ( 'vi' === $lang );
	$key   = (string) preg_replace( '/-(en|vi)$/', '', $slug );

	$default_pillars = $is_vi
		? array(
			array(
				'title' => 'Hướng dẫn viên là người kể chuyện',
				'text'  => 'Chuyên gia bản địa am hiểu sâu sắc theo từng chủ đề, đồng hành cùng khách từ những công trình di sản tới nhịp sống thường nhật.',
			),
			array(
				'title' => 'Nhịp đi tránh đám đông',
				'text'  => 'Khung giờ bình minh, lối đi riêng và những ngày thong thả để các điểm đến biểu tượng vẫn giữ trọn sự riêng tư.',
			),
			array(
				'title' => 'Những cánh cửa ít người chạm tới',
				'text'  => 'Ghé thăm làng nghề, tư gia bản địa và xưởng thủ công lâu năm mà chúng tôi gắn bó suốt hơn một thập kỷ.',
			),
		)
		: array(
			array(
				'title' => 'Guides who are storytellers',
				'text'  => 'Heritage and specialist guides matched to your clients’ interests, from Angkor’s Khmer kings to Hue’s imperial court.',
			),
			array(
				'title' => 'Timed around the crowds',
				'text'  => 'Sunrise entries, side gates and quieter days, so iconic sites still feel personal.',
			),
			array(
				'title' => 'Doors that are usually closed',
				'text'  => 'Private visits to artisan villages, family temples and craft workshops we have worked with for years.',
			),
		);

	$profiles = array(
		'culture-and-history' => array(
			'lead'    => $is_vi
				? 'Đền đài, cố đô và những mạch sống di sản được kể lại bởi chính những con người lớn lên cùng vùng đất ấy.'
				: 'Temples, old capitals and living traditions, explained by people who grew up with them.',
			'about'   => $is_vi
				? 'Đắm mình trong bức tranh phong phú của những truyền thống lâu đời và câu chuyện hấp dẫn về các nền văn minh xưa. Đi sâu vào trái tim các nền văn hóa đa dạng, khám phá những công trình lịch sử biểu tượng và thấu hiểu cội nguồn vùng đất qua sự giao hòa tinh tế giữa quá khứ và hiện tại — tạo nên những ký ức sâu lắng cho mỗi du khách.'
				: 'Immersing yourself in the rich tapestry of ancient traditions and fascinating stories of civilizations past. Delve into the heart of diverse cultures, explore historical landmarks, and gain profound insights into the roots of our world. Experience the enchanting blend of the past and present, forging unforgettable memories that resonate with the essence of humanity.',
			'pillars' => $is_vi
				? array(
					array(
						'title' => 'Hướng dẫn viên là người kể chuyện',
						'text'  => 'Hướng dẫn viên chuyên sâu di sản phù hợp mối quan tâm của khách, từ các triều đại Khmer ở Angkor tới kinh thành Huế.',
					),
					array(
						'title' => 'Nhịp đi tránh đám đông',
						'text'  => 'Khung giờ bình minh, lối cổng phụ và nhịp ngày thong thả để những di tích biểu tượng vẫn giữ trọn nét riêng tư.',
					),
					array(
						'title' => 'Những cánh cửa ít người chạm tới',
						'text'  => 'Chuyến thăm riêng tới làng nghề, đền thờ gia tộc và xưởng thủ công mà chúng tôi đã gắn bó nhiều năm.',
					),
				)
				: array(
					array(
						'title' => 'Guides who are storytellers',
						'text'  => 'Heritage guides matched to your clients’ interests, from Angkor’s Khmer kings to Hue’s imperial court.',
					),
					array(
						'title' => 'Timed around the crowds',
						'text'  => 'Sunrise entries, side gates and quieter days, so iconic sites still feel personal.',
					),
					array(
						'title' => 'Doors that are usually closed',
						'text'  => 'Private visits to artisan villages, family temples and craft workshops we have worked with for years.',
					),
				),
		),
		'adventure' => array(
			'lead'  => $is_vi
				? 'Cung đường trekking vùng cao, hang động kỳ vĩ và những hành trình ngoài lối mòn — vận hành an toàn cùng đội ngũ bản địa.'
				: 'Mountain trails, limestone caves and active routes off the usual track, backed by local ground support.',
			'about' => $is_vi
				? 'Mỗi hành trình khám phá được thiết kế vừa vặn với thể lực và sở thích thực tế của khách: kết hợp đi bộ xuyên bản làng vùng cao, đạp xe dọc đồng quê thanh bình, chèo kayak giữa vịnh đá vôi và nghỉ đêm tại những eco-lodge được kiểm định kỹ lưỡng.'
				: 'Each active itinerary is calibrated to your clients’ pace and comfort level — pairing hill-tribe treks, back-road cycling and limestone-bay kayaking with reliable logistics, vetted mountain guides and characterful lodges at day’s end.',
		),
		'culinary' => array(
			'lead'  => $is_vi
				? 'Chợ sớm, căn bếp gia đình và những bữa tối tinh tế kể câu chuyện vùng đất qua từng hương vị.'
				: 'Morning markets, family kitchens and refined regional tables that tell Asia’s story through flavour.',
			'about' => $is_vi
				? 'Ẩm thực là chiếc chìa khóa gần gũi nhất để thấu hiểu một nền văn hóa. Chúng tôi dẫn khách đi từ những gánh hàng phố cổ, phiên chợ nông sản sáng sớm cho tới lớp nấu ăn tại gia và nhà hàng đương đại được tuyển chọn kỹ tại từng thành phố.'
				: 'Food is the most immediate way into local life. Our teams pair early-morning market walks and street-food trails with home-cooked village lunches and hand-picked contemporary kitchens across every stop.',
		),
		'family' => array(
			'lead'  => $is_vi
				? 'Nhịp đi cân bằng cho nhiều thế hệ, phòng thông nhau chọn lọc và hoạt động tương tác khiến cả trẻ nhỏ lẫn ông bà đều hào hứng.'
				: 'Balanced multi-generational pacing, connecting rooms and hands-on encounters that engage every age.',
			'about' => $is_vi
				? 'Du lịch gia đình đòi hỏi nhịp di chuyển hợp lý, ít chặng dài mệt mỏi và nhiều trải nghiệm tương tác thực tế. Chúng tôi thiết kế từng ngày với thời gian nghỉ ngơi xen kẽ hoạt động thủ công, thiên nhiên và biển đảo phù hợp mọi lứa tuổi.'
				: 'Great family trips balance discovery with breathing room. We keep transfers realistic, prioritise connecting suites and pool villas, and weave in hands-on crafts, wildlife and beach days that work across generations.',
		),
		'local-immersion' => array(
			'lead'  => $is_vi
				? 'Chậm lại để gặp gỡ nghệ nhân, gia đình bản địa và những cộng đồng vẫn gìn giữ nếp sống xưa.'
				: 'Unhurried days with artisans, farming families and local communities welcoming guests into daily life.',
			'about' => $is_vi
				? 'Không chỉ dừng chân chụp ảnh, mỗi điểm hẹn được xây dựng từ mối quan hệ lâu dài giữa văn phòng bản địa với các gia đình, nghệ nhân và cộng đồng làng xã — đảm bảo cuộc gặp chân thành và mang lại giá trị trực tiếp cho địa phương.'
				: 'Built on decade-long relationships with hosts, craftsmen and rural communities, these journeys create unhurried, respectful encounters that stay with travellers long after they return home.',
		),
		'slow-travel' => array(
			'lead'  => $is_vi
				? 'Ít điểm dừng hơn, lưu trú lâu hơn — để mỗi vùng đất thực sự lắng đọng thay vì lướt qua vội vã.'
				: 'Fewer stops, longer stays and unhurried days that let each place sink in properly.',
			'about' => $is_vi
				? 'Thay vì chạy đua qua nhiều thành phố trong ít ngày, hành trình du lịch chậm ưu tiên 3–4 đêm tại mỗi vùng đất, kết hợp tàu hỏa, du thuyền sông nước và những buổi sáng tự do giữa khung cảnh yên bình.'
				: 'Rather than rushing across a checklist of highlights, our slow-travel routes favour three- and four-night stays, scenic river or rail legs, and space in the day for unscheduled discovery.',
		),
		'sustainable-tours' => array(
			'lead'  => $is_vi
				? 'Lữ hành có trách nhiệm đạt chứng nhận Travelife Partner — ưu tiên lưu trú xanh và lợi ích cộng đồng bản địa.'
				: 'Travelife-certified programmes favouring low-impact stays, social enterprises and community-led experiences.',
			'about' => $is_vi
				? 'Mọi chương trình bền vững được rà soát chuỗi cung ứng từ khách sạn sinh thái, dự án bảo tồn đến trải nghiệm do cộng đồng vận hành — giúp đối tác lữ hành an tâm đáp ứng tiêu chuẩn ESG và tạo tác động tích cực thực chất.'
				: 'Every sustainable route is audited across accommodation, transport and local suppliers — directing revenue to social enterprises, conservation efforts and community hosts without compromising guest comfort.',
		),
		'beach' => array(
			'lead'  => $is_vi
				? 'Những vịnh biển trong xanh, hòn đảo biệt lập và khu nghỉ ven bờ tinh tế — kết hợp trọn vẹn cùng khám phá văn hóa.'
				: 'Secluded coves, island retreats and refined coastal resorts paired effortlessly with cultural discovery.',
			'about' => $is_vi
				? 'Từ Phú Quốc, Côn Đảo, Ninh Vân Bay đến Koh Yao Noi, Krabi hay Bali, đội ngũ của chúng tôi lựa chọn thời điểm nắng đẹp nhất theo từng bờ biển và hợp đồng trực tiếp với những khu nghỉ dưỡng giàu bản sắc.'
				: 'From Con Dao and Ninh Van Bay to Koh Yao Noi and Bali, we match the right coastline to your travel window and combine effortless beach downtime with rich inland chapters.',
		),
		'romantic' => array(
			'lead'  => $is_vi
				? 'Trăng mật và kỷ niệm đáng nhớ với biệt thự riêng tư, bữa tối dưới ánh nến và những khoảnh khắc chỉ dành cho hai người.'
				: 'Honeymoons and milestone escapes shaped around private villas, candlelit dining and unhurried moments.',
			'about' => $is_vi
				? 'Mỗi hành trình lãng mạn được chăm chút từ những chi tiết tinh tế nhất: du thuyền gỗ riêng giữa vịnh, villa hướng biển biệt lập, bữa tối trên bãi cát và nhịp đi thong thả để cặp đôi tận hưởng trọn vẹn từng ngày.'
				: 'Crafted around quiet privacy and memorable touches — private wooden cruises, secluded pool villas, sunset dining and seamless transitions designed for couples celebrating something special.',
		),
		'wellness' => array(
			'lead'  => $is_vi
				? 'Tái tạo năng lượng qua thảo dược bản địa, thiền định, yoga sớm mai và những khu nghỉ dưỡng giữa thiên nhiên tĩnh tại.'
				: 'Restorative journeys uniting traditional herbal therapies, mindful movement and tranquil nature retreats.',
			'about' => $is_vi
				? 'Kết hợp liệu pháp chăm sóc sức khỏe truyền thống châu Á, ẩm thực dưỡng sinh và những khu nghỉ dưỡng biệt lập giữa núi rừng hoặc biển cả để du khách thực sự phục hồi cả thân lẫn tâm.'
				: 'Combining time-honoured Asian wellness traditions, nourishing cuisine and peaceful sanctuaries set in hills or by the sea so guests return genuinely restored.',
		),
		'luxury' => array(
			'lead'  => $is_vi
				? 'Khách sạn di sản hàng đầu, trải nghiệm riêng tư độc bản và dịch vụ đón tiễn chuẩn mực từng phút giây.'
				: 'Flagship heritage hotels, private access and discreet, seamless care from arrival to departure.',
			'about' => $is_vi
				? 'Dành cho những du khách đề cao chiều sâu trải nghiệm ngang bằng tiện nghi đẳng cấp: biệt thự và du thuyền thuê nguyên chiếc, đón nhanh tại sân bay, hướng dẫn viên tinh tuyển và hỗ trợ điều hành 24/7.'
				: 'Designed for discerning travellers who value authenticity as much as polish — pairing iconic properties, private charters and fast-track arrivals with our most senior local guides.',
		),
		'mice' => array(
			'lead'  => $is_vi
				? 'Chương trình khen thưởng, hội nghị và sự kiện doanh nghiệp được điều hành chuẩn xác từ khâu ý tưởng tới gala cuối chuyến.'
				: 'Incentive programmes, executive retreats and corporate events delivered with precision on the ground.',
			'about' => $is_vi
				? 'Đội ngũ điều hành sự kiện tại bốn văn phòng đảm trách trọn gói địa điểm tổ chức, tiệc gala mang dấu ấn văn hóa bản địa, hoạt động CSR cho đoàn và hậu cần quy mô lớn.'
				: 'Our dedicated event teams across four offices manage venue curation, culturally rooted gala dinners, team CSR days and seamless multi-vehicle group logistics.',
		),
	);

	$hit = $profiles[ $key ] ?? array();
	return array(
		'lead'    => $hit['lead'] ?? ( $is_vi
			? 'Những hành trình thiết kế riêng theo nhịp đi, gu thẩm mỹ và mối quan tâm sâu sắc của khách hàng — thực hiện bởi chuyên gia bản địa.'
			: 'Private journeys shaped around your clients’ pace, interests and style — designed and run by our local teams.' ),
		'about'   => $hit['about'] ?? ( $is_vi
			? 'Mỗi hành trình được các chuyên gia bản địa của chúng tôi tại Hà Nội, Bangkok, Siem Reap và Luang Prabang thiết kế riêng, kết hợp lưu trú chọn lọc và những trải nghiệm chân thực.'
			: 'Every itinerary is crafted by our own specialists in Hanoi, Bangkok, Siem Reap and Luang Prabang — pairing vetted boutique stays with authentic local encounters.' ),
		'pillars' => $hit['pillars'] ?? $default_pillars,
	);
}

/**
 * Return ordered route stops (`ra_city`) for a tour, including permalink,
 * thumbnail ID, and latitude/longitude coordinates.
 *
 * @param int    $tour_id Tour post ID.
 * @param string $lang    Active language (`vi` or `en`).
 * @return array<int,array{id:int,title:string,url:string,thumb_id:int,lat:float,lng:float}>
 */
function ra_tour_route_cities( int $tour_id, string $lang ): array {
	$cids = get_post_meta( $tour_id, 'ra_city_ids', true );
	if ( ( ! is_array( $cids ) || empty( $cids ) ) && function_exists( 'pll_get_post' ) ) {
		$sib = (int) pll_get_post( $tour_id, 'vi' === $lang ? 'en' : 'vi' );
		if ( $sib ) {
			$cids = get_post_meta( $sib, 'ra_city_ids', true );
		}
	}
	if ( ! is_array( $cids ) || empty( $cids ) ) {
		return array();
	}

	$stops = array();
	$seen  = array();
	foreach ( $cids as $cid ) {
		$cid = (int) $cid;
		if ( function_exists( 'pll_get_post' ) ) {
			$loc = (int) pll_get_post( $cid, $lang );
			if ( $loc && 'publish' === get_post_status( $loc ) ) {
				$cid = $loc;
			}
		}
		if ( ! $cid || isset( $seen[ $cid ] ) || 'ra_city' !== get_post_type( $cid ) || 'publish' !== get_post_status( $cid ) ) {
			continue;
		}
		$seen[ $cid ] = true;
		$lat          = (float) get_post_meta( $cid, 'ra_latitude', true );
		$lng          = (float) get_post_meta( $cid, 'ra_longitude', true );
		$thumb        = (int) get_post_thumbnail_id( $cid );
		if ( ( 0.0 === $lat && 0.0 === $lng || ! $thumb ) && function_exists( 'pll_get_post' ) ) {
			$en_c = (int) pll_get_post( $cid, 'en' );
			if ( $en_c && $en_c !== $cid ) {
				if ( 0.0 === $lat && 0.0 === $lng ) {
					$lat = (float) get_post_meta( $en_c, 'ra_latitude', true );
					$lng = (float) get_post_meta( $en_c, 'ra_longitude', true );
				}
				if ( ! $thumb ) {
					$thumb = (int) get_post_thumbnail_id( $en_c );
				}
			}
		}
		$stops[] = array(
			'id'       => $cid,
			'title'    => trim( (string) get_the_title( $cid ) ),
			'url'      => (string) get_permalink( $cid ),
			'thumb_id' => $thumb,
			'lat'      => $lat,
			'lng'      => $lng,
		);
	}

	return $stops;
}

/**
 * Convert ALL-CAPS imported English day headings to clean editorial Title Case
 * while preserving normal mixed-case or Vietnamese headings untouched.
 *
 * @param string $title Raw day heading.
 */
function ra_clean_day_title( string $title ): string {
	$title = trim( preg_replace( '/\s+/', ' ', $title ) ?? $title );
	if ( '' === $title ) {
		return '';
	}
	// Strip leading "Day X:" prefix if duplicated inside title.
	$title = (string) preg_replace( '/^(?:DAY|Day)\s+\d+\s*[:–—-]\s*/', '', $title );

	// Only normalize when mostly uppercase ASCII letters.
	$letters = preg_replace( '/[^A-Za-z]/', '', $title );
	if ( '' !== $letters && strtoupper( $letters ) === $letters && strlen( $letters ) >= 6 ) {
		$lower  = mb_strtolower( $title, 'UTF-8' );
		$minor  = array( 'a', 'an', 'the', 'and', 'or', 'in', 'of', 'to', 'for', 'by', 'at', 'on', 'with', 'from' );
		$words  = explode( ' ', $lower );
		$result = array();
		foreach ( $words as $idx => $w ) {
			if ( preg_match( '/^\((b|l|d|b\/l|b\/d|l\/d|b\/l\/d)\)$/i', $w ) ) {
				$result[] = strtoupper( $w );
			} elseif ( $idx > 0 && in_array( $w, $minor, true ) ) {
				$result[] = $w;
			} else {
				$result[] = mb_strtoupper( mb_substr( $w, 0, 1, 'UTF-8' ), 'UTF-8' ) . mb_substr( $w, 1, null, 'UTF-8' );
			}
		}
		$title = implode( ' ', $result );
	}
	return $title;
}

/**
 * Extract human-readable meals label and count from an itinerary day row.
 *
 * @param array<string,mixed> $day  Itinerary day row.
 * @param string              $lang Language slug (`vi` or `en`).
 * @return array{label:string,count:int}
 */
function ra_extract_day_meals( array $day, string $lang ): array {
	$is_vi = ( 'vi' === $lang );
	$raw   = trim( (string) ( $day['meals'] ?? '' ) );
	if ( '' === $raw ) {
		$title = (string) ( $day['title'] ?? '' );
		if ( preg_match( '/\(([BLD](?:\s*[\/,+-]\s*[BLD])*)\)/i', $title, $m ) ) {
			$raw = strtoupper( (string) $m[1] );
		}
	}
	if ( '' === $raw ) {
		return array( 'label' => '', 'count' => 0 );
	}

	// Expand shorthand codes (B, L, D) or keep Vietnamese prose labels intact.
	if ( preg_match( '/^[BLD\s\/,+-]+$/i', $raw ) ) {
		$codes = preg_split( '/[\s\/,+-]+/', strtoupper( $raw ) );
		$names = array();
		$map   = $is_vi
			? array( 'B' => 'Sáng', 'L' => 'Trưa', 'D' => 'Tối' )
			: array( 'B' => 'Breakfast', 'L' => 'Lunch', 'D' => 'Dinner' );
		foreach ( (array) $codes as $c ) {
			if ( isset( $map[ $c ] ) ) {
				$names[] = $map[ $c ];
			}
		}
		return array(
			'label' => implode( ', ', $names ),
			'count' => count( $names ),
		);
	}

	$parts = array_filter( array_map( 'trim', preg_split( '/[,\/+]/', $raw ) ?: array() ) );
	return array(
		'label' => $raw,
		'count' => max( 1, count( $parts ) ),
	);
}

/**
 * Parse a tour's `ra_accommodation` field (with Polylang EN fallback) into
 * structured 3-star / 4-star / 5-star hotel rows, check-in note, domestic
 * flights, and guide notes matching realisticasia.com's What's Included block.
 *
 * @param int    $tour_id Tour post ID.
 * @param string $lang    Active language (`vi` or `en`).
 * @return array<string,mixed>
 */
function ra_parse_tour_accommodation( int $tour_id, string $lang ): array {
	$raw = trim( wp_strip_all_tags( (string) get_post_meta( $tour_id, 'ra_accommodation', true ) ) );
	if ( '' === $raw && function_exists( 'pll_get_post' ) ) {
		$sib = (int) pll_get_post( $tour_id, 'en' );
		if ( $sib ) {
			$raw = trim( wp_strip_all_tags( (string) get_post_meta( $sib, 'ra_accommodation', true ) ) );
		}
	}
	$raw = html_entity_decode( str_replace( "\xC2\xA0", ' ', $raw ), ENT_QUOTES, 'UTF-8' );
	$raw = trim( preg_replace( '/\s+/', ' ', $raw ) ?? $raw );

	$out = array(
		'tiers'         => array(),
		'checkin'       => '',
		'flight_lines'  => array(),
		'flight_note'   => '',
		'guide_primary' => '',
		'guide_note'    => '',
		'meals_note'    => '',
		'transport'     => array(),
		'also_included' => array(),
		'not_included'  => array(),
		'raw_fallback'  => $raw,
	);
	if ( '' === $raw ) {
		return $out;
	}

	$is_vi = ( 'vi' === $lang );

	// 1. Locate 3-star, 4-star, 5-star hotel tier sections.
	$tier_pattern = '/(?:3-stars?(?:\s+hotels?)?\s*:?)(.*?)(?:4-stars?(?:\s+hotels?)?\s*:?)(.*?)(?:5-stars?(?:\s+hotels?)?\s*:?)(.*?)(?=Check-in|Domestic flight|Experienced\s|Insurance\s|As per the tour|$)/is';
	if ( preg_match( $tier_pattern, $raw, $m ) ) {
		$tier_blocks = array(
			'3' => trim( $m[1] ),
			'4' => trim( $m[2] ),
			'5' => trim( $m[3] ),
		);
		foreach ( $tier_blocks as $star => $block ) {
			$rows  = array();
			$norm  = (string) preg_replace( '/(\bor\s+similar\.?)\s*/i', "$1\n", $block );
			$lines = array_filter( array_map( 'trim', explode( "\n", $norm ) ) );
			foreach ( $lines as $line ) {
				if ( false === strpos( $line, ':' ) ) {
					continue;
				}
				list( $city, $hotel ) = array_map( 'trim', explode( ':', $line, 2 ) );
				if ( '' === $city || '' === $hotel ) {
					continue;
				}
				$suffix = '';
				if ( preg_match( '/^(.*?)\s*\b(or\s+similar\.?)$/i', $hotel, $hm ) ) {
					$hotel  = trim( $hm[1] );
					$suffix = $is_vi ? 'hoặc tương đương' : 'or similar';
				}
				$rows[] = array(
					'city'   => $city,
					'hotel'  => $hotel,
					'suffix' => $suffix,
				);
			}
			if ( ! empty( $rows ) ) {
				$out['tiers'][ $star ] = $rows;
			}
		}
	}

	// 2. Check-in / Check-out note.
	if ( preg_match( '/(Check-in\s+room.*?)(?=Domestic flight|Experienced\s|Insurance|As per|$)/is', $raw, $cm ) ) {
		$out['checkin'] = $is_vi
			? 'Nhận phòng từ 14:00 · Trả phòng trước 12:00 trưa (trừ khi lịch trình ghi chú nhận sớm hoặc trả muộn).'
			: trim( str_replace( '//', '·', $cm[1] ) );
	}

	// 3. Domestic flights + separate local-payment note.
	if ( preg_match( '/(Domestic flight.*?)(?=Experienced\s|As per the tour|Insurance|$)/is', $raw, $fm ) ) {
		$f_raw = trim( $fm[1] );
		$f_pre = $f_raw;
		if ( preg_match( '/^(.*?)\*{2,}\s*(.+)$/s', $f_raw, $fsplit ) ) {
			$f_pre = trim( $fsplit[1] );
			$f_rem = trim( str_replace( '*', '', $fsplit[2] ) );
			if ( preg_match( '/(International flights not included\.?)\s*(.*)$/is', $f_rem, $fnote ) ) {
				$out['flight_lines'][] = array(
					'kind' => 'intl',
					'text' => $is_vi ? 'Không bao gồm vé máy bay quốc tế.' : 'International flights not included.',
				);
				$note_body = trim( $fnote[2] );
				if ( '' !== $note_body ) {
					$out['flight_note'] = $is_vi
						? 'Chi phí vé máy bay nội địa được tách riêng và thanh toán theo thực tế xuất vé vì giá vé thay đổi theo mùa, chỗ trống và thuế nhiên liệu — giúp tối ưu tổng chi phí và linh hoạt điều chỉnh lịch trình.'
						: $note_body;
				}
			} elseif ( '' !== $f_rem ) {
				$out['flight_note'] = $f_rem;
			}
		}
		$legs = array_filter( array_map( 'trim', preg_split( '/(?=Domestic flight)/i', $f_pre ) ?: array() ) );
		$parsed_legs = array();
		foreach ( $legs as $leg ) {
			$leg = trim( preg_replace( '/\s+/', ' ', $leg ) ?? $leg );
			if ( '' === $leg ) {
				continue;
			}
			// Format structured leg "From X to Y" + luggage pill if matched.
			if ( preg_match( '/Domestic flight\s+(?:from\s+)?([A-Za-zÀ-ỹ\s]+?)\s+to\s+([A-Za-zÀ-ỹ\s]+?)\s+with\s+(\d+\s*kg\s*luggage[^.]*)/i', $leg, $lm ) ) {
				$fix_city = static fn( string $name ): string => str_ireplace( 'Chian Mai', 'Chiang Mai', trim( $name ) );
				$from     = $fix_city( (string) $lm[1] );
				$to       = $fix_city( (string) $lm[2] );
				$lug      = trim( $lm[3] );
				if ( $is_vi ) {
					$lug = str_ireplace( array( 'luggage/person by', 'luggage /person by', 'luggage allowance', 'luggage' ), array( 'hành lý/khách cùng', 'hành lý/khách cùng', 'hành lý ký gửi', 'hành lý' ), $lug );
				}
				$parsed_legs[] = array(
					'kind'    => 'leg',
					'from'    => $from,
					'to'      => $to,
					'luggage' => $lug,
					'text'    => $leg,
				);
			} else {
				$parsed_legs[] = array(
					'kind' => 'plain',
					'text' => $leg,
				);
			}
		}
		$out['flight_lines'] = array_merge( $parsed_legs, $out['flight_lines'] );
	}

	// 4. Guide primary & multilingual request note.
	if ( preg_match( '/(Experienced\s+[^\n]*?guide)(?:\s+)(.*?)(?=As per the tour|Insurance|-\s*Door-to-door|•|$)/is', $raw, $gm ) ) {
		$out['guide_primary'] = $is_vi ? 'Hướng dẫn viên bản địa giàu kinh nghiệm (tiếng Anh hoặc tiếng Việt)' : trim( $gm[1] );
		$g_extra              = trim( $gm[2] );
		if ( '' !== $g_extra ) {
			$out['guide_note'] = $is_vi
				? 'Hướng dẫn viên tiếng Pháp, Đức, Tây Ban Nha, Trung Quốc, Nga sẵn sàng bố trí theo yêu cầu (có phụ thu).'
				: $g_extra;
		}
	} elseif ( preg_match( '/(Experienced\s+.*?)(?=As per the tour|Insurance|-\s*Door-to-door|•|$)/is', $raw, $gm2 ) ) {
		$out['guide_primary'] = $is_vi ? 'Hướng dẫn viên bản địa giàu kinh nghiệm' : trim( $gm2[1] );
	}

	// 5. Meals section indicator.
	if ( false !== stripos( $raw, 'breakfast' ) || false !== stripos( $raw, 'as per the tour' ) ) {
		$out['meals_note'] = $is_vi ? 'Theo ghi chú trong lịch trình từng ngày' : 'As noted in the day-by-day itinerary';
	}

	// 6. Transport bullet items.
	if ( preg_match( '/(-\s*Door-to-door.*?)(?=Insurance\s+are\s+not\s+included|-\s*Accommodation\s+based|•|$)/is', $raw, $tm ) ) {
		$t_items = array_filter( array_map( 'trim', preg_split( '/\s*-\s+(?=[A-Z])/', ltrim( trim( $tm[1] ), '- ' ) ) ?: array() ) );
		$vi_tr   = array(
			'Door-to-door pick-up & drop-off services by private car' => 'Đón tiễn tận nơi bằng xe du lịch riêng theo chương trình',
			'Private car for the excursion'                           => 'Xe riêng phục vụ suốt các chặng tham quan',
			'Boat as per itinerary'                                   => 'Thuyền và du thuyền theo lịch trình',
		);
		foreach ( $t_items as $ti ) {
			$ti = trim( preg_replace( '/\s+/', ' ', $ti ) ?? $ti );
			if ( '' !== $ti ) {
				$out['transport'][] = $is_vi ? ( $vi_tr[ $ti ] ?? $ti ) : $ti;
			}
		}
	}

	// 7. Also included items (dash-separated list after "Accommodation based on...").
	if ( preg_match( '/(-\s*Accommodation\s+based.*?)(?=•|$)/is', $raw, $am ) ) {
		$a_chunk = ltrim( trim( $am[1] ), '- ' );
		$a_items = array_filter( array_map( 'trim', preg_split( '/\s*-\s*(?=[A-Z0-9])/', $a_chunk ) ?: array() ) );
		$vi_ai   = array(
			'Accommodation based on double/twin share with breakfast (including 5% service fee and 10% VAT tax)' => 'Lưu trú phòng tiêu chuẩn đôi/2 giường đơn kèm bữa sáng hằng ngày (đã gồm 5% phí dịch vụ và 10% thuế VAT)',
			'All sightseeing tickets according to the itinerary'                                                 => 'Toàn bộ vé tham quan các điểm theo lịch trình',
			'Tissues and water during transfers'                                                                 => 'Khăn lạnh và nước uống phục vụ trên xe di chuyển',
			'Service charges and government tax'                                                                 => 'Phí dịch vụ và thuế theo quy định',
			'Exclusive and personalized single agent/single customer service'                                    => 'Một chuyên gia tư vấn chuyên trách đồng hành riêng cho từng hồ sơ',
			'24/7 hotline support guaranteed'                                                                    => 'Hỗ trợ đường dây nóng 24/7 xuyên suốt chuyến đi',
			'No extra charge after service confirmation'                                                         => 'Không phát sinh phụ phí ẩn sau khi xác nhận dịch vụ',
		);
		foreach ( $a_items as $ai ) {
			$ai = trim( preg_replace( '/\s+/', ' ', $ai ) ?? $ai );
			if ( '' !== $ai ) {
				$out['also_included'][] = $is_vi ? ( $vi_ai[ $ai ] ?? $ai ) : $ai;
			}
		}
	}

	// 8. Not included bullet items (• separated list + Travel insurance).
	if ( false !== strpos( $raw, '•' ) ) {
		$ni_part  = substr( $raw, strpos( $raw, '•' ) );
		$ni_items = array_filter( array_map( 'trim', explode( '•', $ni_part ) ) );
		$vi_ni    = array(
			'Arrival and Departure Flights'                                 => 'Vé máy bay quốc tế khứ hồi đến và rời điểm đến',
			'Beverage, Personal expenses, tips, and gratuities'             => 'Đồ uống ngoài chương trình, chi tiêu cá nhân và tiền tip',
			'Travel Insurance'                                              => 'Bảo hiểm du lịch',
			'Public holiday surcharge (if any)'                             => 'Phụ thu lễ Tết (nếu có)',
			'Compulsory Gala Dinner on 24 Dec and 31 Dec'                   => 'Bữa tiệc Gala bắt buộc dịp 24/12 và 31/12',
			'Early check-in and Late check-out (If not mentioned)'          => 'Nhận phòng sớm và trả phòng muộn (nếu không ghi chú trước)',
			'E-visa'                                                        => 'Thị thực nhập cảnh (E-visa)',
			'Surcharge for airport transfers between 12:00 am – 05:00 am'   => 'Phụ thu đón tiễn sân bay khung giờ đêm (00:00 – 05:00)',
			'Other services not mentioned above'                            => 'Các dịch vụ khác không được đề cập trong mục Bao gồm',
		);
		$seen_ni = array();
		if ( false !== stripos( $raw, 'Insurance are not included' ) ) {
			$ins_lbl = $is_vi ? 'Bảo hiểm du lịch' : 'Travel insurance';
			$out['not_included'][] = $ins_lbl;
			$seen_ni['travel insurance'] = true;
		}
		foreach ( $ni_items as $ni ) {
			$ni = trim( preg_replace( '/\s+/', ' ', $ni ) ?? $ni );
			$nl = strtolower( $ni );
			if ( '' === $ni || isset( $seen_ni[ $nl ] ) ) {
				continue;
			}
			$seen_ni[ $nl ]        = true;
			$out['not_included'][] = $is_vi ? ( $vi_ni[ $ni ] ?? $ni ) : $ni;
		}
	}

	return $out;
}

/**
 * Resolve a local specialist portrait ID from `ra_team_roster` for the Tour
 * Detail sticky sidebar ("Speak to a specialist").
 */
function ra_specialist_avatar_id(): int {
	$roster = get_option( 'ra_team_roster', array() );
	if ( is_array( $roster ) ) {
		foreach ( $roster as $dept ) {
			foreach ( (array) ( $dept['members'] ?? array() ) as $m ) {
				$name = (string) ( $m['name'] ?? '' );
				$img  = (int) ( $m['image'] ?? 0 );
				if ( $img > 0 && ( false !== stripos( $name, 'Tessa' ) || false !== stripos( $name, 'Éllie' ) || false !== stripos( $name, 'Rosie' ) ) ) {
					return $img;
				}
			}
		}
		foreach ( $roster as $dept ) {
			foreach ( (array) ( $dept['members'] ?? array() ) as $m ) {
				$img = (int) ( $m['image'] ?? 0 );
				if ( $img > 0 ) {
					return $img;
				}
			}
		}
	}

	// Graceful fallback cached in transient so postmeta LIKE never runs repeatedly.
	static $fallback_id = null;
	if ( null === $fallback_id ) {
		$cached_avatar = get_transient( 'ra_specialist_avatar_id' );
		if ( false !== $cached_avatar ) {
			$fallback_id = (int) $cached_avatar;
		} else {
			global $wpdb;
			$fallback_id = 0;
			foreach ( array( 'co-tessa-ta', 'co-ellie-nguyen', 'co-rosie-nguyen', 'co-hien-do' ) as $needle ) {
				// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
				$found = (int) $wpdb->get_var(
					$wpdb->prepare(
						"SELECT post_id FROM {$wpdb->postmeta} WHERE meta_key = '_wp_attached_file' AND meta_value LIKE %s LIMIT 1",
						'%' . $wpdb->esc_like( $needle ) . '%'
					)
				);
				if ( $found > 0 ) {
					$fallback_id = $found;
					break;
				}
			}
			set_transient( 'ra_specialist_avatar_id', $fallback_id, 6 * HOUR_IN_SECONDS );
		}
	}
	return $fallback_id;
}

/**
 * Country-aware default "Best time to visit" copy for tour detail pages when
 * `ra_best_time` post meta is not explicitly set.
 *
 * @param string $dest_label Human-readable destination label (e.g. 'Thái Lan', 'Thailand').
 * @param string $lang       Active language (`vi` or `en`).
 */
function ra_tour_default_best_time( string $dest_label, string $lang ): string {
	$is_vi = ( 'vi' === $lang );
	$key   = ra_normalize_country_key( $dest_label );
	$map   = array(
		'vietnam'     => $is_vi
			? 'Tháng 2 đến tháng 4 thuận lợi trên toàn tuyến; miền Bắc và miền Nam cũng rất đẹp từ tháng 10 đến tháng 12'
			: 'February to April for the whole route; the north and south are also lovely from October to December',
		'thailand'    => $is_vi
			? 'Tháng 11 đến tháng 4 (bờ biển Andaman); vịnh Thái Lan và Koh Samui cũng đẹp từ tháng 1 đến tháng 8'
			: 'November to April (Andaman coast); Koh Samui is also good from January to August',
		'cambodia'    => $is_vi
			? 'Tháng 11 đến tháng 3 trời khô ráo, nắng đẹp lý tưởng tham quan quần thể Angkor'
			: 'November to March for dry, bright weather across Angkor and the countryside',
		'laos'        => $is_vi
			? 'Tháng 10 đến tháng 4 khí hậu mát mẻ, ít mưa, thuận lợi du ngoạn sông Mê Kông'
			: 'October to April for cool, dry conditions ideal for Mekong journeys and northern hills',
		'bali'        => $is_vi
			? 'Tháng 4 đến tháng 10 là mùa khô nắng ấm, biển lặng lý tưởng nghỉ dưỡng và khám phá văn hóa'
			: 'April to October during the dry season for calm seas and clear highland days',
		'japan'       => $is_vi
			? 'Tháng 3 đến tháng 5 (mùa hoa anh đào) và tháng 10 đến tháng 11 (mùa thu lá đỏ)'
			: 'March to May for cherry blossom and October to November for autumn foliage',
		'south-korea' => $is_vi
			? 'Tháng 4 đến tháng 6 (mùa xuân) và tháng 9 đến tháng 11 (mùa thu ôn hòa)'
			: 'April to June in spring and September to November for crisp autumn colours',
		'china'       => $is_vi
			? 'Tháng 4–5 và tháng 9–10 thời tiết ôn hòa, thuận tiện tham quan di sản và thắng cảnh'
			: 'April to May and September to October for mild temperatures across classic routes',
	);

	return $map[ $key ] ?? ( $is_vi
		? 'Tháng 11 đến tháng 4 thời tiết khô ráo dễ chịu; chuyên gia sẽ tư vấn điều chỉnh lịch trình theo mùa khởi hành'
		: 'November to April for pleasant dry weather; our specialists adapt routing seasonally year-round' );
}

/**
 * Build a clean, zero-dependency editorial SVG geographic route map from real
 * `ra_city` latitude/longitude coordinates.
 *
 * @param array<int,array{id:int,title:string,url:string,thumb_id:int,lat:float,lng:float}> $stops Route stops.
 * @param string                                                                             $lang  Language slug.
 */
function ra_tour_svg_route_map( array $stops, string $lang ): string {
	$pts = array();
	foreach ( $stops as $idx => $s ) {
		if ( 0.0 === (float) $s['lat'] && 0.0 === (float) $s['lng'] ) {
			continue;
		}
		$pts[] = array(
			'num'   => $idx + 1,
			'title' => (string) $s['title'],
			'lat'   => (float) $s['lat'],
			'lng'   => (float) $s['lng'],
		);
	}
	if ( count( $pts ) < 2 ) {
		return '';
	}

	$lats    = array_column( $pts, 'lat' );
	$lngs    = array_column( $pts, 'lng' );
	$min_lat = min( $lats );
	$max_lat = max( $lats );
	$min_lng = min( $lngs );
	$max_lng = max( $lngs );

	$lat_span = max( 1.2, $max_lat - $min_lat );
	$lng_span = max( 1.6, $max_lng - $min_lng );
	$pad_lat  = $lat_span * 0.22;
	$pad_lng  = $lng_span * 0.45;

	$w = 760.0;
	$h = 400.0;

	// Aspect-preserving projection centered horizontally inside the canvas.
	$eff_lat = $lat_span + 2 * $pad_lat;
	$eff_lng = $lng_span + 2 * $pad_lng;
	$scale   = min( ( $w - 140.0 ) / $eff_lng, ( $h - 70.0 ) / $eff_lat );
	$mid_lat = ( $min_lat + $max_lat ) / 2.0;
	$mid_lng = ( $min_lng + $max_lng ) / 2.0;

	$coords = array();
	foreach ( $pts as $p ) {
		$x        = ( $w / 2.0 ) + ( $p['lng'] - $mid_lng ) * $scale;
		$y        = ( $h / 2.0 ) - ( $p['lat'] - $mid_lat ) * $scale;
		$coords[] = array(
			'num'   => $p['num'],
			'title' => $p['title'],
			'x'     => round( $x, 1 ),
			'y'     => round( $y, 1 ),
		);
	}

	$poly = implode( ' ', array_map( static fn( array $c ): string => $c['x'] . ',' . $c['y'], $coords ) );
	$svg  = '<svg class="tour-route-map__svg" viewBox="0 0 760 400" role="img" aria-label="' . esc_attr( 'vi' === $lang ? 'Bản đồ lộ trình hành trình' : 'Itinerary route map' ) . '">';
	$svg .= '<rect width="760" height="400" fill="#eaedea"/>';

	// Subtle cartographic graticule lines.
	for ( $gx = 95; $gx < 760; $gx += 95 ) {
		$svg .= '<line x1="' . $gx . '" y1="0" x2="' . $gx . '" y2="400" stroke="#dde2dd" stroke-width="1"/>';
	}
	for ( $gy = 80; $gy < 400; $gy += 80 ) {
		$svg .= '<line x1="0" y1="' . $gy . '" x2="760" y2="' . $gy . '" stroke="#dde2dd" stroke-width="1"/>';
	}

	// Dashed route line connecting stops in order.
	$svg .= '<polyline points="' . esc_attr( $poly ) . '" fill="none" stroke="#2f5d46" stroke-width="2.2" stroke-dasharray="6 5" stroke-linecap="round" stroke-linejoin="round"/>';

	// Place numbered pins & collision-free labels checking nearby pins and previous labels.
	$placed_labels = array();
	$total         = count( $coords );
	foreach ( $coords as $ci => $c ) {
		$is_start = ( 0 === $ci );
		$is_end   = ( $total - 1 === $ci );
		$fill     = $is_start ? '#1f2723' : ( $is_end ? '#9e4e2e' : '#ffffff' );
		$stroke   = $is_end ? '#9e4e2e' : '#1f2723';
		$txt_col  = ( $is_start || $is_end ) ? '#ffffff' : '#1f2723';

		$candidates = array(
			array( $c['x'] + 16, $c['y'] + 4, 'start' ),
			array( $c['x'] - 16, $c['y'] + 4, 'end' ),
			array( $c['x'] + 16, $c['y'] - 12, 'start' ),
			array( $c['x'] - 16, $c['y'] - 12, 'end' ),
			array( $c['x'] + 16, $c['y'] + 18, 'start' ),
			array( $c['x'] - 16, $c['y'] + 18, 'end' ),
		);
		$best = $candidates[0];
		$best_score = 999999;
		$est_w = max( 44.0, mb_strlen( $c['title'], 'UTF-8' ) * 7.0 );
		foreach ( $candidates as $cand ) {
			list( $cx, $cy, $canch ) = $cand;
			$x0    = 'start' === $canch ? $cx : $cx - $est_w;
			$x1    = 'start' === $canch ? $cx + $est_w : $cx;
			$score = 0;
			// Penalize colliding with any other pin circle.
			foreach ( $coords as $oi => $op ) {
				if ( $oi === $ci ) {
					continue;
				}
				if ( $op['x'] >= $x0 - 14 && $op['x'] <= $x1 + 14 && abs( $op['y'] - ( $cy - 4 ) ) < 17 ) {
					$score += 1000;
				}
			}
			// Penalize colliding with any already-placed label box.
			foreach ( $placed_labels as $pl ) {
				if ( $x0 <= $pl['x1'] + 8 && $x1 >= $pl['x0'] - 8 && abs( $cy - $pl['y'] ) < 16 ) {
					$score += 500;
				}
			}
			if ( $score < $best_score ) {
				$best_score = $score;
				$best       = $cand;
				if ( 0 === $score ) {
					break;
				}
			}
		}
		list( $lx, $ly, $anchor ) = $best;
		$bx0 = 'start' === $anchor ? $lx : $lx - $est_w;
		$bx1 = 'start' === $anchor ? $lx + $est_w : $lx;
		$placed_labels[] = array( 'x0' => $bx0, 'x1' => $bx1, 'y' => $ly );

		$svg .= '<g class="tour-route-map__pin">';
		$svg .= '<circle cx="' . $c['x'] . '" cy="' . $c['y'] . '" r="10.5" fill="' . $fill . '" stroke="' . $stroke . '" stroke-width="1.8"/>';
		$svg .= '<text x="' . $c['x'] . '" y="' . ( $c['y'] + 3.5 ) . '" text-anchor="middle" font-size="10" font-weight="600" fill="' . $txt_col . '">' . (int) $c['num'] . '</text>';
		$svg .= '<text x="' . round( $lx, 1 ) . '" y="' . round( $ly, 1 ) . '" text-anchor="' . $anchor . '" font-size="12.5" font-weight="500" fill="#1f2723" stroke="#eaedea" stroke-width="3.6" paint-order="stroke">' . esc_html( $c['title'] ) . '</text>';
		$svg .= '</g>';
	}

	$svg .= '</svg>';
	return $svg;
}

/**
 * Combine a tour's custom `ra_faq` rows with standard partner/traveller tour
 * FAQs (matching realisticasia.com's 8-item FAQ block on tour pages).
 *
 * @param array<int,array<string,mixed>> $existing Existing `ra_faq` rows.
 * @param string                         $lang     Active language.
 * @return array<int,array{question:string,answer:string}>
 */
function ra_tour_merged_faqs( array $existing, string $lang ): array {
	$is_vi  = ( 'vi' === $lang );
	$result = array();
	$seen   = array();

	foreach ( $existing as $row ) {
		$q = trim( (string) ( $row['question'] ?? '' ) );
		$a = trim( (string) ( $row['answer'] ?? '' ) );
		if ( '' !== $q && '' !== $a ) {
			$result[] = array( 'question' => $q, 'answer' => $a );
			$seen[ mb_strtolower( $q, 'UTF-8' ) ] = true;
		}
	}

	$defaults = $is_vi
		? array(
			array(
				'question' => 'Lịch trình này có thể điều chỉnh lại không?',
				'answer'   => '<p>Hoàn toàn có thể. Mọi hành trình mẫu đều là điểm khởi đầu riêng tư 100% — bạn có thể tăng giảm số ngày, đổi hạng khách sạn, thêm chặng nghỉ biển hoặc kết hợp thêm quốc gia lân cận.</p>',
			),
			array(
				'question' => 'Giá tour không bao gồm những dịch vụ nào?',
				'answer'   => '<p>Vé máy bay quốc tế, bảo hiểm du lịch, thị thực nhập cảnh (e-visa), đồ uống ngoài bữa ăn, chi tiêu cá nhân và tiền tip cho hướng dẫn viên, tài xế chưa bao gồm trong báo giá mặc định.</p>',
			),
			array(
				'question' => 'Hành trình này phù hợp với nhóm khách nào?',
				'answer'   => '<p>Hành trình linh hoạt cho cặp đôi, gia đình nhiều thế hệ, nhóm bạn riêng hoặc khách đi một mình. Nhịp di chuyển và mức độ vận động sẽ được điều chỉnh theo độ tuổi và thể lực thực tế.</p>',
			),
			array(
				'question' => 'Thời điểm nào đẹp nhất để khởi hành?',
				'answer'   => '<p>Từ tháng 2 đến tháng 4 và từ tháng 10 đến tháng 12 thường có thời tiết dễ chịu trên hầu hết chặng Bắc – Trung – Nam. Đội ngũ chuyên gia sẽ tư vấn điều chỉnh chặng đi nếu bạn khởi hành vào mùa hè.</p>',
			),
			array(
				'question' => 'Chính sách hoàn hủy và điều chỉnh ra sao?',
				'answer'   => '<p>Chính sách đặt cọc, điều chỉnh ngày đi và hoàn hủy minh bạch được gửi kèm ngay trong từng bản đề xuất tùy theo mùa cao điểm và điều kiện của khách sạn hoặc du thuyền lựa chọn.</p>',
			),
			array(
				'question' => 'Trẻ em có mức giá ưu đãi riêng không?',
				'answer'   => '<p>Có. Trẻ em dưới 12 tuổi được áp dụng chính sách giảm giá riêng tùy theo độ tuổi, phương án ghép giường phụ và quy định vé nội địa hoặc du thuyền.</p>',
			),
			array(
				'question' => 'Điều kiện thanh toán đối tác được áp dụng thế nào?',
				'answer'   => '<p>Chúng tôi hỗ trợ báo giá net B2B hoặc hoa hồng linh hoạt theo thỏa thuận đối tác, với lịch đặt cọc giữ chỗ và thanh toán phần còn lại trước ngày khởi hành.</p>',
			),
			array(
				'question' => 'Khách đi một mình có phát sinh phụ thu phòng đơn không?',
				'answer'   => '<p>Có phụ thu phòng đơn khi khách lưu trú 1 người/phòng; tuy nhiên đội ngũ sẽ tối ưu các dịch vụ ghép chặng chọn lọc nếu khách mong muốn cân đối ngân sách.</p>',
			),
		)
		: array(
			array(
				'question' => 'Can this itinerary be changed?',
				'answer'   => '<p>Yes. Every itinerary is 100% private and designed as a starting point — we can add or remove days, upgrade hotel tiers, extend with a beach stay, or combine neighbouring countries.</p>',
			),
			array(
				'question' => 'What is not included in the price?',
				'answer'   => '<p>International airfares, travel insurance, entry visas, personal expenses, beverages outside included meals, and gratuities for guides and drivers are excluded unless requested.</p>',
			),
			array(
				'question' => 'Who is this tour suitable for?',
				'answer'   => '<p>This private route adapts cleanly for couples, multi-generational families, small groups of friends and solo travellers. Activity level and daily pacing are tailored to your clients.</p>',
			),
			array(
				'question' => 'When is the best time to go?',
				'answer'   => '<p>February to April offers pleasant conditions across most stops, while October to December is also lovely in the north and south. Our specialists adapt routing seasonally year-round.</p>',
			),
			array(
				'question' => 'What are the cancellation and amendment policies?',
				'answer'   => '<p>Transparent deposit, amendment and cancellation terms are clearly stated with every proposal, reflecting local hotel and cruise policies for your clients’ travel dates.</p>',
			),
			array(
				'question' => 'Are there special rates for children?',
				'answer'   => '<p>Yes. Children under 12 receive tailored child pricing based on age, bedding arrangements and airline or cruise child policies.</p>',
			),
			array(
				'question' => 'What are the payment terms?',
				'answer'   => '<p>We offer flexible B2B net or commissionable partner rates, with a deposit to confirm services and final balance settled ahead of arrival.</p>',
			),
			array(
				'question' => 'Is there a single supplement for solo travellers?',
				'answer'   => '<p>Single occupancy incurs a hotel and cruise single supplement, and our specialists clearly break down solo pricing alongside options to keep the journey well balanced.</p>',
			),
		);

	foreach ( $defaults as $def ) {
		if ( count( $result ) >= 8 ) {
			break;
		}
		$k = mb_strtolower( $def['question'], 'UTF-8' );
		if ( ! isset( $seen[ $k ] ) ) {
			// Avoid duplicating near-identical first customizability question.
			if ( 0 === count( array_filter( $result, static fn( $r ) => false !== stripos( $r['question'], 'customis' ) || false !== stripos( $r['question'], 'tùy chỉnh' ) ) ) || ( false === stripos( $def['question'], 'changed' ) && false === stripos( $def['question'], 'điều chỉnh lại' ) ) ) {
				$result[]   = $def;
				$seen[ $k ] = true;
			}
		}
	}

	return $result;
}

/**
 * Complete bilingual (VI + EN) editorial data for the 4 partner service pages
 * (`fit`, `group`, `edu`, `concierge`), matching realisticasia.com/tailor-made-tours
 * and /services/{private-group-travel, educational-school-trips, concierge-support}.
 *
 * @param string $service_key One of 'fit', 'group', 'edu', 'concierge'.
 * @param string $lang        Active Polylang language (`vi` or `en`).
 * @return array<string,mixed>
 */
function ra_service_editorial_profile( string $service_key, string $lang ): array {
	$is_vi = ( 'vi' === $lang );

	$steps = $is_vi
		? array(
			array(
				'num'   => '1',
				'title' => 'Chia sẻ yêu cầu',
				'text'  => 'Thời gian đi, số lượng khách, sở thích và khung ngân sách — chỉ cần một email ngắn để bắt đầu.',
			),
			array(
				'num'   => '2',
				'title' => 'Đề xuất trong 24–48 giờ',
				'text'  => 'Lịch trình kèm phương án khách sạn và báo giá đối tác minh bạch từ đội ngũ bản địa.',
			),
			array(
				'num'   => '3',
				'title' => 'Tinh chỉnh & xác nhận',
				'text'  => 'Linh hoạt điều chỉnh đến khi hoàn hảo, sau đó chúng tôi xử lý toàn bộ đặt dịch vụ và hồ sơ.',
			),
			array(
				'num'   => '4',
				'title' => 'Đồng hành tại điểm đến',
				'text'  => 'Nhân sự trực thuộc của chúng tôi đón tiếp và hỗ trợ 24/7 suốt hành trình của khách.',
			),
		)
		: array(
			array(
				'num'   => '1',
				'title' => 'Share the brief',
				'text'  => 'Dates, travellers, interests and budget. A short email is enough to start.',
			),
			array(
				'num'   => '2',
				'title' => 'Proposal in 24–48 hours',
				'text'  => 'A costed itinerary from our local team, with hotel options and partner pricing.',
			),
			array(
				'num'   => '3',
				'title' => 'Refine and confirm',
				'text'  => 'We adjust until it is right, then handle every booking and document.',
			),
			array(
				'num'   => '4',
				'title' => 'On the ground',
				'text'  => 'Our own staff look after your clients, with 24/7 support while they travel.',
			),
		);

	$profiles = array(
		'fit'       => $is_vi
			? array(
				'intent'  => 'tailor-made',
				'lead'    => 'Lịch trình riêng tư cho cá nhân, cặp đôi và gia đình — xây dựng trọn vẹn quanh sở thích, nhịp đi và phong cách của khách hàng.',
				'intro'   => 'Mỗi hành trình bắt đầu từ trang giấy trắng. Các chuyên viên của chúng tôi lắng nghe điều khách hàng mong đợi, rồi xây dựng tuyến đường, khách sạn, hướng dẫn viên và trải nghiệm dựa trên những địa điểm đội ngũ đã trực tiếp khảo sát.',
				'glance'  => array(
					array( 'label' => 'Hình thức', 'value' => 'Hoàn toàn riêng tư', 'note' => 'mọi ngày đi, mọi thời lượng' ),
					array( 'label' => 'Thời gian đề xuất', 'value' => '24–48 giờ', 'note' => 'từ lúc nhận yêu cầu' ),
					array( 'label' => 'Hỗ trợ tại chỗ', 'value' => '24/7', 'note' => 'xuyên suốt chuyến đi của khách' ),
					array( 'label' => 'Kinh nghiệm', 'value' => '15 năm', 'note' => 'thiết kế hành trình từ năm 2011' ),
				),
				'suited'  => array( 'Cặp đôi & trăng mật', 'Gia đình có trẻ nhỏ', 'Du khách đi độc lập', 'Gia đình đa thế hệ' ),
				'handles' => array(
					array( 'title' => 'Lộ trình thiết kế từ trang giấy trắng', 'text' => 'Không gói rập khuôn: mỗi lịch trình được xây dựng riêng cho đúng vị khách trước mắt bạn.' ),
					array( 'title' => 'Khách sạn đã được kiểm chứng', 'text' => 'Hệ thống lưu trú được đội ngũ trực tiếp khảo sát, chọn lọc đúng phong cách và ngân sách.' ),
					array( 'title' => 'Hướng dẫn viên & xe đưa đón riêng', 'text' => 'Hướng dẫn viên giàu kinh nghiệm, am hiểu bản địa và phương tiện riêng xuyên suốt tuyến.' ),
					array( 'title' => 'Hành trình liên tuyến đa quốc gia', 'text' => 'Việt Nam, Thái Lan, Campuchia và Lào kết nối liền mạch trong một kế hoạch bởi 4 văn phòng trực thuộc.' ),
					array( 'title' => 'Trải nghiệm giàu bản sắc', 'text' => 'Thăm làng nghề, lớp nấu ăn, đạp xe đồng quê và du thuyền chọn lọc riêng cho từng vị khách.' ),
					array( 'title' => 'Một đầu mối xuyên suốt', 'text' => 'Chuyên viên thiết kế hành trình đồng hành từ bản đề xuất đầu tiên đến khi khách lên chuyến bay về nhà.' ),
				),
				'faqs'    => array(
					array( 'question' => 'Có yêu cầu số lượng khách tối thiểu không?', 'answer' => '<p>Không. Chúng tôi thiết kế hành trình riêng tư từ 1 du khách trở lên cho tới các gia đình đa thế hệ.</p>' ),
					array( 'question' => 'Có thể điều chỉnh các hành trình mẫu trên website không?', 'answer' => '<p>Hoàn toàn được. Mọi hành trình trên website chỉ là điểm khởi đầu; ngày đi, hạng khách sạn và nhịp đi đều có thể tùy chỉnh trọn vẹn.</p>' ),
					array( 'question' => 'Báo giá cho đối tác lữ hành được trình bày thế nào?', 'answer' => '<p>Mỗi đề xuất đi kèm báo giá đối tác minh bạch. Bạn chỉ cần cho biết mô hình chiết khấu/markup để chúng tôi trình bày đúng chuẩn.</p>' ),
					array( 'question' => 'Nếu phát sinh thay đổi ngay trong chuyến đi thì xử lý ra sao?', 'answer' => '<p>Bốn văn phòng bản địa của chúng tôi hỗ trợ 24/7 suốt chuyến đi và có thể điều chỉnh dịch vụ trực tiếp ngay tại điểm đến.</p>' ),
				),
			)
			: array(
				'intent'  => 'tailor-made',
				'lead'    => 'Private itineraries for individuals, couples and families, built around your clients’ interests, pace and travel style.',
				'intro'   => 'Every journey starts from a blank page. Our consultants listen to what your clients want, then design the route, hotels, guides and experiences around them, using places our team has checked first-hand.',
				'glance'  => array(
					array( 'label' => 'Format', 'value' => 'Fully private', 'note' => 'any date, any length' ),
					array( 'label' => 'Proposal', 'value' => '24–48 hours', 'note' => 'from your brief' ),
					array( 'label' => 'Support', 'value' => '24/7', 'note' => 'while your clients travel' ),
					array( 'label' => 'Experience', 'value' => '15 years', 'note' => 'designing journeys since 2011' ),
				),
				'suited'  => array( 'Couples and honeymooners', 'Families with children', 'Independent travellers', 'Multi-generation groups' ),
				'handles' => array(
					array( 'title' => 'Routes designed from scratch', 'text' => 'No fixed packages: each itinerary is built for the travellers in front of us.' ),
					array( 'title' => 'Hotels we know', 'text' => 'Properties our team has inspected, matched to budget and style.' ),
					array( 'title' => 'Private guides and transfers', 'text' => 'Experienced English-speaking guides and private vehicles throughout.' ),
					array( 'title' => 'Multi-country journeys', 'text' => 'Vietnam, Thailand, Cambodia and Laos joined up in one plan, by our own offices.' ),
					array( 'title' => 'Experiences with character', 'text' => 'Village visits, cooking, cycling and boat days chosen for each client.' ),
					array( 'title' => 'One contact throughout', 'text' => 'The consultant who designs the trip stays with it until your clients fly home.' ),
				),
				'faqs'    => array(
					array( 'question' => 'Is there a minimum number of travellers?', 'answer' => '<p>No. We design private journeys for one traveller upwards.</p>' ),
					array( 'question' => 'Can we change the sample itineraries?', 'answer' => '<p>Yes. Every itinerary on the site is a starting point; dates, hotels and pace can all be changed.</p>' ),
					array( 'question' => 'How do you quote travel partners?', 'answer' => '<p>Each proposal comes with partner pricing. Tell us your markup model and we will present it accordingly.</p>' ),
					array( 'question' => 'What happens if something goes wrong on the road?', 'answer' => '<p>Our local offices give 24/7 support while your clients travel and can change plans on the spot.</p>' ),
				),
			),
		'group'     => $is_vi
			? array(
				'intent'  => 'group',
				'lead'    => 'Hành trình thiết kế riêng cho gia đình đa thế hệ, câu lạc bộ và hiệp hội — một kế hoạch thống nhất, một đầu mối phụ trách xuyên suốt.',
				'intro'   => 'Những chuyến đi theo đoàn chỉ thật sự trọn vẹn khi mọi chi tiết được tính trước. Chúng tôi thiết kế một lịch trình hài hòa cho cả nhóm, giữ quỹ phòng và phương tiện phù hợp, cùng hướng dẫn viên và đội ngũ bản địa điều phối nhịp nhàng.',
				'glance'  => array(
					array( 'label' => 'Hình thức', 'value' => 'Đoàn riêng tư', 'note' => 'chỉ dành cho nhóm của bạn' ),
					array( 'label' => 'Điều phối', 'value' => 'Một kế hoạch', 'note' => 'một đầu mối liên hệ duy nhất' ),
					array( 'label' => 'Hỗ trợ tại chỗ', 'value' => '24/7', 'note' => 'xuyên suốt chuyến đi của đoàn' ),
					array( 'label' => 'Kinh nghiệm', 'value' => '15 năm', 'note' => 'thiết kế hành trình từ năm 2011' ),
				),
				'suited'  => array( 'Bạn bè & đại gia đình', 'Câu lạc bộ & hiệp hội', 'Cựu sinh viên & nhóm chuyên đề', 'Nhóm cộng đồng & tín ngưỡng' ),
				'handles' => array(
					array( 'title' => 'Quỹ phòng & danh sách xếp phòng', 'text' => 'Khách sạn đủ sức chứa và phù hợp cho cả đoàn, quản lý danh sách phòng trọn gói giúp bạn.' ),
					array( 'title' => 'Phương tiện đúng quy mô', 'text' => 'Xe du lịch, minivan và tàu thuyền riêng chọn đúng cỡ đoàn với lịch đưa đón linh hoạt.' ),
					array( 'title' => 'Hướng dẫn viên chuyên nghiệp theo đoàn', 'text' => 'Trưởng đoàn và hướng dẫn viên bản địa giàu kinh nghiệm giữ nhịp di chuyển đúng giờ và thoải mái.' ),
					array( 'title' => 'Khoảnh khắc gắn kết chung', 'text' => 'Bữa tối riêng, lớp nấu ăn và chương trình biểu diễn văn hóa riêng giúp cả đoàn thêm gắn bó.' ),
					array( 'title' => 'Tùy chọn hoạt động linh hoạt', 'text' => 'Bố trí thời gian tự do và hoạt động mở rộng để mỗi sở thích trong đoàn đều được đáp ứng.' ),
					array( 'title' => 'Hồ sơ & thủ tục rõ ràng', 'text' => 'Công văn thị thực, danh sách đoàn và bộ tài liệu khởi hành được chuẩn bị kỹ trước ngày đi.' ),
				),
				'faqs'    => array(
					array( 'question' => 'Đoàn quy mô bao nhiêu khách thì có thể tổ chức?', 'answer' => '<p>Hãy cho chúng tôi biết số lượng dự kiến. Chúng tôi tổ chức từ nhóm nhỏ đến đoàn lớn và tư vấn khách sạn, phương tiện tối ưu nhất cho cỡ đoàn.</p>' ),
					array( 'question' => 'Các thành viên có thể chọn hạng phòng khác nhau không?', 'answer' => '<p>Hoàn toàn được. Chúng tôi quản lý các loại phòng kết hợp và danh sách xếp phòng chi tiết giúp bạn.</p>' ),
					array( 'question' => 'Có bố trí trưởng đoàn đi xuyên suốt tuyến không?', 'answer' => '<p>Có, theo yêu cầu, đồng hành cùng các hướng dẫn viên bản địa tại từng điểm đến.</p>' ),
					array( 'question' => 'Tiến độ đặt cọc và thanh toán cho đoàn như thế nào?', 'answer' => '<p>Chúng tôi thống nhất rõ mốc đặt cọc giữ dịch vụ và ngày thanh toán phần còn lại ngay khi xác nhận đoàn.</p>' ),
				),
			)
			: array(
				'intent'  => 'group',
				'lead'    => 'Bespoke itineraries for extended families, clubs and associations — one unified plan with a single point of contact.',
				'intro'   => 'Groups travel well when someone has thought of everything. We design one itinerary that works for everyone, hold the right rooms and vehicles, and keep the group moving with a dedicated guide and local team.',
				'glance'  => array(
					array( 'label' => 'Format', 'value' => 'Private group', 'note' => 'your group only' ),
					array( 'label' => 'Planning', 'value' => 'One plan', 'note' => 'one point of contact' ),
					array( 'label' => 'Support', 'value' => '24/7', 'note' => 'while the group travels' ),
					array( 'label' => 'Experience', 'value' => '15 years', 'note' => 'designing journeys since 2011' ),
				),
				'suited'  => array( 'Friends and extended families', 'Clubs and associations', 'Alumni and special-interest groups', 'Faith and community groups' ),
				'handles' => array(
					array( 'title' => 'Room blocks and rooming lists', 'text' => 'Hotels chosen to fit the whole group, with rooming managed for you.' ),
					array( 'title' => 'Right-sized transport', 'text' => 'Coaches, minivans and boats sized to the group, with private transfers.' ),
					array( 'title' => 'Group guides', 'text' => 'Tour leaders and local guides used to keeping groups together and on time.' ),
					array( 'title' => 'Shared moments', 'text' => 'Group dinners, cooking classes and private performances that bring people together.' ),
					array( 'title' => 'Flexible options', 'text' => 'Optional extras and free time so different interests are covered.' ),
					array( 'title' => 'Clear paperwork', 'text' => 'Visa letters, manifests and final documents prepared well before departure.' ),
				),
				'faqs'    => array(
					array( 'question' => 'What group size do you handle?', 'answer' => '<p>Tell us the numbers. We plan from small groups to large parties and will advise on the best hotels and transport for the size.</p>' ),
					array( 'question' => 'Can different travellers have different room types?', 'answer' => '<p>Yes. We manage mixed room types and rooming lists for you.</p>' ),
					array( 'question' => 'Do you offer a group leader from start to finish?', 'answer' => '<p>Yes, on request, alongside local guides in each destination.</p>' ),
					array( 'question' => 'How are payments handled for groups?', 'answer' => '<p>We agree deposits and final payment dates with you when the group is confirmed.</p>' ),
				),
			),
		'edu'       => $is_vi
			? array(
				'intent'  => 'edu',
				'lead'    => 'Chương trình học tập thực địa, giao lưu văn hóa và hoạt động cộng đồng với mục tiêu giáo dục rõ ràng cùng quy trình an toàn nghiêm ngặt.',
				'intro'   => 'Chúng tôi xây dựng chương trình xoay quanh mục tiêu học tập của học sinh, sinh viên, rồi lên kế hoạch chi tiết về lịch trình, giám sát và an toàn để thầy cô tập trung trọn vẹn cho việc giảng dạy. Lịch sử, văn hóa, ngôn ngữ, môi trường và hoạt động phục vụ cộng đồng đều có chiều sâu tại khu vực này.',
				'glance'  => array(
					array( 'label' => 'Hình thức', 'value' => 'Đoàn học đường', 'note' => 'xây dựng theo giáo trình' ),
					array( 'label' => 'Trọng tâm', 'value' => 'Mục tiêu học tập', 'note' => 'thống nhất cùng nhà trường' ),
					array( 'label' => 'Hỗ trợ tại chỗ', 'value' => '24/7', 'note' => 'xuyên suốt chuyến đi của đoàn' ),
					array( 'label' => 'Kinh nghiệm', 'value' => '15 năm', 'note' => 'thiết kế hành trình từ năm 2011' ),
				),
				'suited'  => array( 'Trường quốc tế & phổ thông', 'Đại học & các khoa chuyên ngành', 'Chuyến học ngôn ngữ & nghiên cứu', 'Tổ chức thanh thiếu niên' ),
				'handles' => array(
					array( 'title' => 'Gắn kết chặt với giáo trình', 'text' => 'Các buổi tham quan, tọa đàm và thực hành được chọn khớp với môn học của đoàn.' ),
					array( 'title' => 'An toàn đặt lên hàng đầu', 'text' => 'Khách sạn và phương tiện được thẩm định kỹ, kèm kế hoạch giám sát và quy trình ứng phó khẩn cấp.' ),
					array( 'title' => 'Học tập trải nghiệm thực tế', 'text' => 'Làng nghề truyền thống, nông trại hữu cơ, dự án bảo tồn và kết nối cộng đồng bản địa.' ),
					array( 'title' => 'Hoạt động phục vụ cộng đồng', 'text' => 'Các hoạt động thiện nguyện có trách nhiệm, triển khai cùng đối tác địa phương tin cậy.' ),
					array( 'title' => 'Hậu cần phù hợp học sinh', 'text' => 'Bố trí phòng ghép hợp lý, bữa ăn đảm bảo dinh dưỡng và quản lý kỹ chế độ ăn kiêng, dị ứng.' ),
					array( 'title' => 'Đồng hành cùng giáo viên', 'text' => 'Tài liệu tiền khởi hành, hỗ trợ đánh giá rủi ro và hướng dẫn viên theo sát đoàn từ đầu đến cuối.' ),
				),
				'faqs'    => array(
					array( 'question' => 'Đội ngũ có hỗ trợ hồ sơ đánh giá rủi ro (risk assessment) không?', 'answer' => '<p>Có. Chúng tôi cung cấp đầy đủ thông tin nhà trường cần về khách sạn, vận chuyển, hoạt động và quy trình xử lý khẩn cấp.</p>' ),
					array( 'question' => 'Chương trình có thể kết hợp dự án cộng đồng không?', 'answer' => '<p>Hoàn toàn được — mọi hoạt động cộng đồng đều được lên kế hoạch có trách nhiệm cùng các đối tác địa phương lâu năm.</p>' ),
					array( 'question' => 'Yêu cầu dị ứng thực phẩm và y tế của học sinh được xử lý thế nào?', 'answer' => '<p>Chúng tôi tổng hợp đầy đủ trước ngày khởi hành và bàn giao chi tiết cho từng khách sạn, nhà hàng và hướng dẫn viên.</p>' ),
					array( 'question' => 'Giáo viên dẫn đoàn có chính sách miễn phí suất không?', 'answer' => '<p>Hãy gửi quy mô đoàn dự kiến để chúng tôi thể hiện rõ số suất dành cho trưởng đoàn/giáo viên ngay trong báo giá.</p>' ),
				),
			)
			: array(
				'intent'  => 'edu',
				'lead'    => 'Field-study, cultural exchange and service-learning programmes with clear educational goals and rigorous safety standards.',
				'intro'   => 'We build programmes around what students should learn, then plan the days, supervision and safety so teachers can focus on teaching. History, culture, language, environment and service learning all work well in the region.',
				'glance'  => array(
					array( 'label' => 'Format', 'value' => 'Private group', 'note' => 'built around the curriculum' ),
					array( 'label' => 'Focus', 'value' => 'Learning goals', 'note' => 'agreed with teachers' ),
					array( 'label' => 'Support', 'value' => '24/7', 'note' => 'while the group travels' ),
					array( 'label' => 'Experience', 'value' => '15 years', 'note' => 'designing journeys since 2011' ),
				),
				'suited'  => array( 'International and local schools', 'Universities and faculties', 'Language and study tours', 'Youth organisations' ),
				'handles' => array(
					array( 'title' => 'Curriculum links', 'text' => 'Visits, talks and workshops matched to the subjects the group is studying.' ),
					array( 'title' => 'Safety first', 'text' => 'Vetted hotels and transport, clear supervision plans and emergency procedures.' ),
					array( 'title' => 'Hands-on learning', 'text' => 'Craft villages, farms, conservation and community projects.' ),
					array( 'title' => 'Service learning', 'text' => 'Responsible community activities planned with local partners.' ),
					array( 'title' => 'Student-friendly logistics', 'text' => 'Shared rooms, simple meals and dietary needs handled.' ),
					array( 'title' => 'Teacher support', 'text' => 'Pre-trip information, risk assessment support and a guide who stays with the group.' ),
				),
				'faqs'    => array(
					array( 'question' => 'Can you help with risk assessments?', 'answer' => '<p>Yes. We share the information teachers need on hotels, transport, activities and emergency plans.</p>' ),
					array( 'question' => 'Can the programme include community or service projects?', 'answer' => '<p>Yes, planned responsibly with local partners we already work with.</p>' ),
					array( 'question' => 'How do you handle dietary and medical needs?', 'answer' => '<p>We collect them before departure and brief every hotel, restaurant and guide.</p>' ),
					array( 'question' => 'Do teachers travel free?', 'answer' => '<p>Ask us with your group numbers and we will set out leader places in the proposal.</p>' ),
				),
			),
		'concierge' => $is_vi
			? array(
				'intent'  => 'concierge',
				'lead'    => 'Đội ngũ bản địa trực 24/7 tại Hà Nội, Bangkok, Siem Reap và Luang Prabang — chăm sóc khách hàng của bạn từ cửa máy bay đến lúc trở về.',
				'intro'   => 'Dù chúng tôi thiết kế trọn gói hay chỉ hỗ trợ một phần hành trình, các văn phòng tại Việt Nam, Thái Lan, Campuchia và Lào luôn là cánh tay nối dài của bạn tại điểm đến: đón tiếp khách, xử lý sự cố và chuẩn bị những điểm chạm tinh tế cho kỳ nghỉ.',
				'glance'  => array(
					array( 'label' => 'Văn phòng', 'value' => '4 quốc gia', 'note' => 'Việt Nam, Thái Lan, Campuchia, Lào' ),
					array( 'label' => 'Hỗ trợ tại chỗ', 'value' => '24/7', 'note' => 'xuyên suốt chuyến đi của khách' ),
					array( 'label' => 'Phản hồi', 'value' => 'Ngay tại chỗ', 'note' => 'nhân sự bản địa, ngôn ngữ bản địa' ),
					array( 'label' => 'Kinh nghiệm', 'value' => '15 năm', 'note' => 'điều hành thực địa từ năm 2011' ),
				),
				'suited'  => array( 'Đại lý chưa có văn phòng tại chỗ', 'Khách đã đặt trực tiếp khách sạn', 'Hành trình VIP & phức tạp', 'Dịch vụ bổ trợ du thuyền & sự kiện' ),
				'handles' => array(
					array( 'title' => 'Đón tiếp & hỗ trợ sân bay', 'text' => 'Đón tiễn tận cửa, hỗ trợ nhận phòng khách sạn và nối chuyến thuận tiện.' ),
					array( 'title' => 'Xử lý tình huống phát sinh', 'text' => 'Lỡ chuyến bay, thất lạc hành lý, sức khỏe hay thời tiết: giải quyết nhanh gọn ngay tại chỗ.' ),
					array( 'title' => 'Đặt dịch vụ gấp phút chót', 'text' => 'Nhà hàng chọn lọc, hướng dẫn viên, xe riêng và trải nghiệm sắp xếp linh hoạt trong thời gian ngắn.' ),
					array( 'title' => 'Hỗ trợ y tế & khẩn cấp', 'text' => 'Kết nối bệnh viện quốc tế và cử nhân sự bản địa theo sát hỗ trợ khách hàng.' ),
					array( 'title' => 'Dịch vụ mặt đất tách lẻ', 'text' => 'Xe đưa đón, hướng dẫn viên hoặc tour trong ngày cho khách bạn đã đặt thẳng khách sạn.' ),
					array( 'title' => 'Cập nhật minh bạch cho đối tác', 'text' => 'Luôn thông tin kịp thời để bạn chủ động cập nhật với khách hàng và đội ngũ điều hành.' ),
				),
				'faqs'    => array(
					array( 'question' => 'Có thể đặt riêng dịch vụ hỗ trợ mà không đặt trọn tour không?', 'answer' => '<p>Có. Chỉ cần gửi ngày đi và hạng mục dịch vụ cần hỗ trợ, chúng tôi sẽ báo giá tách lẻ rõ ràng.</p>' ),
					array( 'question' => 'Khách liên hệ với đội ngũ bằng cách nào trong lúc đi du lịch?', 'answer' => '<p>Mỗi khách đều nhận đường dây nóng bản địa trực 24/7 (điện thoại và WhatsApp).</p>' ),
					array( 'question' => 'Đội ngũ phủ sóng những thành phố nào?', 'answer' => '<p>Bốn văn phòng trực thuộc đặt tại Hà Nội, Bangkok, Siem Reap và Luang Prabang, kết hợp mạng lưới đối tác toàn quốc tại mỗi nước.</p>' ),
					array( 'question' => 'Nhân sự đón tiếp có thể mang nhận diện thương hiệu của đại lý chúng tôi không?', 'answer' => '<p>Hoàn toàn được. Bảng đón, tài liệu hành trình và lời chào đều có thể đồng bộ theo thương hiệu của bạn (white-label).</p>' ),
				),
			)
			: array(
				'intent'  => 'concierge',
				'lead'    => 'Local teams on duty 24/7 in Hanoi, Bangkok, Siem Reap and Luang Prabang — looking after your clients from arrival to departure.',
				'intro'   => 'Whether we designed the whole trip or only part of it, our offices in Vietnam, Thailand, Cambodia and Laos can be your eyes and hands on the ground: meeting clients, fixing problems and adding the extras that make a stay.',
				'glance'  => array(
					array( 'label' => 'Offices', 'value' => '4 countries', 'note' => 'Vietnam, Thailand, Cambodia, Laos' ),
					array( 'label' => 'Support', 'value' => '24/7', 'note' => 'while your clients travel' ),
					array( 'label' => 'Response', 'value' => 'On the spot', 'note' => 'local staff, local language' ),
					array( 'label' => 'Experience', 'value' => '15 years', 'note' => 'on the ground since 2011' ),
				),
				'suited'  => array( 'Agencies without local staff', 'Clients booked direct with hotels', 'VIP and complex itineraries', 'Cruise and event add-ons' ),
				'handles' => array(
					array( 'title' => 'Meet and assist', 'text' => 'Airport welcomes, hotel check-ins and help with onward connections.' ),
					array( 'title' => 'Problem solving', 'text' => 'Missed flights, lost luggage, illness or weather: handled locally and fast.' ),
					array( 'title' => 'Last-minute bookings', 'text' => 'Restaurants, guides, cars and experiences arranged at short notice.' ),
					array( 'title' => 'Medical and emergency help', 'text' => 'Access to international clinics and a local contact who stays with your client.' ),
					array( 'title' => 'Ground services only', 'text' => 'Transfers, guides or day tours for clients you book directly with hotels.' ),
					array( 'title' => 'Clear reporting', 'text' => 'You are kept informed, so you can update your clients and your team.' ),
				),
				'faqs'    => array(
					array( 'question' => 'Can we book support without a full itinerary?', 'answer' => '<p>Yes. Tell us the dates and services you need and we will quote them separately.</p>' ),
					array( 'question' => 'How do clients reach you while travelling?', 'answer' => '<p>Every client gets a local emergency number that is answered 24/7.</p>' ),
					array( 'question' => 'Which cities do you cover?', 'answer' => '<p>Our offices are in Hanoi, Bangkok, Siem Reap and Luang Prabang, with partners across each country.</p>' ),
					array( 'question' => 'Can your staff present our brand?', 'answer' => '<p>Yes. Signs, documents and greetings can carry your brand.</p>' ),
				),
			),
	);

	$profile          = $profiles[ $service_key ] ?? $profiles['fit'];
	$profile['steps'] = $steps;

	return $profile;
}

/**
 * Resolve the primary editorial topic category for a blog/news post.
 *
 * Skips structural buckets (`news`, `blogs`, `uncategorized`) and prioritizes
 * destination country categories first (core Mekong countries first to match
 * realisticasia.com), then theme categories. Returns null when a post has only
 * structural categories (e.g. "2025 Sustainability Report").
 *
 * @param int $post_id Post ID.
 * @return WP_Term|null
 */
function ra_post_primary_topic( int $post_id ): ?WP_Term {
	$cats = get_the_category( $post_id );
	if ( empty( $cats ) || is_wp_error( $cats ) ) {
		return null;
	}

	$ignored = array( 'uncategorized', 'uncategorized-en', 'news', 'news-en', 'blogs', 'blogs-en' );
	$dest_priority = array(
		'vietnam',
		'thailand',
		'cambodia',
		'laos',
		'india',
		'indonesia',
		'japan',
		'south-korea',
		'china',
		'malaysia',
		'nepal',
		'singapore',
		'srilanka',
	);
	$theme_priority = array(
		'adventure',
		'beach',
		'culinary',
		'culture-and-history',
		'local-immersion',
		'luxury',
		'slow-travel',
		'sustainable-tours',
	);

	$candidates = array();
	foreach ( $cats as $term ) {
		if ( ! ( $term instanceof WP_Term ) ) {
			continue;
		}
		$slug = strtolower( (string) $term->slug );
		if ( in_array( $slug, $ignored, true ) ) {
			continue;
		}
		$base = (string) preg_replace( '/-(en|vi)$/', '', $slug );
		$rank = 500;
		$di   = array_search( $base, $dest_priority, true );
		if ( false !== $di ) {
			$rank = (int) $di;
		} else {
			$ti = array_search( $base, $theme_priority, true );
			if ( false !== $ti ) {
				$rank = 100 + (int) $ti;
			}
		}
		$candidates[] = array(
			'rank' => $rank,
			'term' => $term,
		);
	}

	if ( empty( $candidates ) ) {
		return null;
	}

	usort(
		$candidates,
		static fn( array $a, array $b ): int => $a['rank'] <=> $b['rank']
	);

	return $candidates[0]['term'];
}

/**
 * Format a post's publish date cleanly for the active UI language without
 * leaking English month names onto Vietnamese or Vietnamese months onto English.
 *
 * @param int    $post_id Post ID.
 * @param string $lang    Optional language code (`vi` or `en`).
 * @return string
 */
function ra_format_editorial_date( int $post_id, string $lang = '' ): string {
	$lang = '' !== $lang ? $lang : ra_current_lang();
	$ts   = (int) get_post_timestamp( $post_id );
	if ( $ts <= 0 ) {
		return (string) get_the_date( '', $post_id );
	}

	$day   = (int) gmdate( 'j', $ts );
	$month = (int) gmdate( 'n', $ts );
	$year  = (int) gmdate( 'Y', $ts );

	if ( 'en' === $lang ) {
		$en_months = array(
			1  => 'January',
			2  => 'February',
			3  => 'March',
			4  => 'April',
			5  => 'May',
			6  => 'June',
			7  => 'July',
			8  => 'August',
			9  => 'September',
			10 => 'October',
			11 => 'November',
			12 => 'December',
		);
		return sprintf( '%s %02d, %04d', $en_months[ $month ] ?? '', $day, $year );
	}

	return sprintf( '%02d Tháng %d, %04d', $day, $month, $year );
}

/**
 * Return curated Destinations & Themes category optgroups for Travel Updates
 * and Insights topic dropdowns in the active Polylang language.
 *
 * @param string $lang Optional language code (`vi` or `en`).
 * @return array{destinations:WP_Term[],themes:WP_Term[]}
 */
function ra_news_topic_groups( string $lang = '' ): array {
	$lang      = '' !== $lang ? $lang : ra_current_lang();
	$cache_key = 'ra_news_topics_' . $lang;
	$cached    = get_transient( $cache_key );

	if ( is_array( $cached ) && isset( $cached['destinations'], $cached['themes'] ) ) {
		$hydrate = static function ( array $ids ): array {
			if ( empty( $ids ) ) {
				return array();
			}
			$terms = get_terms(
				array(
					'taxonomy'   => 'category',
					'include'    => array_map( 'intval', $ids ),
					'orderby'    => 'include',
					'hide_empty' => false,
					'lang'       => '',
				)
			);
			return ( ! is_wp_error( $terms ) && is_array( $terms ) ) ? $terms : array();
		};
		return array(
			'destinations' => $hydrate( (array) $cached['destinations'] ),
			'themes'       => $hydrate( (array) $cached['themes'] ),
		);
	}

	$suffix      = 'en' === $lang ? '-en' : '';
	$dest_bases  = array(
		'cambodia',
		'china',
		'india',
		'indonesia',
		'japan',
		'laos',
		'malaysia',
		'nepal',
		'singapore',
		'south-korea',
		'srilanka',
		'thailand',
		'vietnam',
	);
	$theme_bases = array(
		'adventure',
		'beach',
		'culinary',
		'culture-and-history',
		'local-immersion',
		'luxury',
		'slow-travel',
		'sustainable-tours',
	);

	$dest_slugs  = array_map( static fn( string $b ): string => $b . $suffix, $dest_bases );
	$theme_slugs = array_map( static fn( string $b ): string => $b . $suffix, $theme_bases );
	$all_terms   = get_terms(
		array(
			'taxonomy'   => 'category',
			'slug'       => array_merge( $dest_slugs, $theme_slugs ),
			'hide_empty' => false,
			'lang'       => $lang,
		)
	);

	$by_slug = array();
	if ( ! is_wp_error( $all_terms ) && is_array( $all_terms ) ) {
		foreach ( $all_terms as $t ) {
			if ( $t instanceof WP_Term ) {
				$by_slug[ (string) $t->slug ] = $t;
			}
		}
	}

	$collect = static function ( array $slugs ) use ( $by_slug ): array {
		$out = array();
		foreach ( $slugs as $s ) {
			if ( isset( $by_slug[ $s ] ) ) {
				$out[] = $by_slug[ $s ];
			}
		}
		usort(
			$out,
			static fn( WP_Term $a, WP_Term $b ): int => strcasecmp( $a->name, $b->name )
		);
		return $out;
	};

	$destinations = $collect( $dest_slugs );
	$themes       = $collect( $theme_slugs );

	set_transient(
		$cache_key,
		array(
			'destinations' => array_map( static fn( WP_Term $t ): int => (int) $t->term_id, $destinations ),
			'themes'       => array_map( static fn( WP_Term $t ): int => (int) $t->term_id, $themes ),
		),
		HOUR_IN_SECONDS
	);

	return array(
		'destinations' => $destinations,
		'themes'       => $themes,
	);
}

/**
 * Compute Unicode-safe reading time in minutes (works accurately for Vietnamese
 * diacritics where PHP's `str_word_count()` splits incorrectly).
 *
 * @param string $content Raw or rendered HTML content.
 * @param int    $wpm     Words per minute (default 210).
 * @return int
 */
function ra_reading_time_minutes( string $content, int $wpm = 210 ): int {
	$text  = trim( html_entity_decode( wp_strip_all_tags( $content ), ENT_QUOTES, 'UTF-8' ) );
	$words = '' === $text ? array() : (array) preg_split( '/\s+/u', $text, -1, PREG_SPLIT_NO_EMPTY );

	return max( 1, (int) ceil( count( $words ) / max( 100, $wpm ) ) );
}

/**
 * Process rendered single-article HTML to:
 * 1. Ensure every `<h2>` has a unique `id` anchor and extract an ordered Table
 *    of Contents list (`In this article`).
 * 2. Wrap bare `<table>` elements in `<div class="article-table-wrap">` so wide
 *    comparison tables scroll cleanly on mobile without page overflow.
 *
 * @param string $html Rendered HTML from `apply_filters( 'the_content', ... )`.
 * @return array{html:string,toc:array<int,array{id:string,label:string}>}
 */
function ra_prepare_article_toc( string $html ): array {
	$toc  = array();
	$used = array();

	$processed = (string) preg_replace_callback(
		'/<h2(\b[^>]*)>(.*?)<\/h2>/is',
		static function ( array $m ) use ( &$toc, &$used ): string {
			$attrs = (string) $m[1];
			$inner = (string) $m[2];
			$label = trim( html_entity_decode( wp_strip_all_tags( $inner ), ENT_QUOTES, 'UTF-8' ) );

			if ( '' === $label ) {
				return $m[0];
			}

			if ( preg_match( '/\bid\s*=\s*["\']([^"\']+)["\']/i', $attrs, $id_m ) ) {
				$id = sanitize_title( $id_m[1] );
			} else {
				$base = sanitize_title( remove_accents( $label ) );
				if ( '' === $base ) {
					$base = 'section-' . ( count( $toc ) + 1 );
				}
				$id = $base;
				$n  = 2;
				while ( isset( $used[ $id ] ) ) {
					$id = $base . '-' . $n;
					$n++;
				}
				$attrs .= ' id="' . esc_attr( $id ) . '"';
			}

			$used[ $id ] = true;
			$toc[]       = array(
				'id'    => $id,
				'label' => $label,
			);

			return '<h2' . $attrs . '>' . $inner . '</h2>';
		},
		$html
	);

	// Wrap bare tables in responsive horizontal scroll containers.
	$processed = (string) preg_replace(
		'/(?<!<div class="article-table-wrap">)\s*(<table\b[\s\S]*?<\/table>)/i',
		'<div class="article-table-wrap">$1</div>',
		$processed
	);

	return array(
		'html' => $processed,
		'toc'  => $toc,
	);
}

/**
 * Determine whether a page is one of the Legal documents (Privacy Policy or Terms & Conditions).
 */
function ra_is_legal_page( int $post_id = 0 ): bool {
	$id = $post_id > 0 ? $post_id : (int) get_the_ID();
	if ( $id <= 0 ) {
		return false;
	}
	$slug = (string) get_post_field( 'post_name', $id );
	return in_array(
		$slug,
		array( 'chinh-sach-bao-mat', 'privacy-policy', 'dieu-khoan-va-dieu-kien', 'terms-and-conditions' ),
		true
	);
}

/**
 * Prepare legal page HTML with guaranteed heading anchors (`h2`, `h3`, `h4`) and a
 * clean numbered Table of Contents matching realisticasia.com/pages/*.
 *
 * Strips leading numeric prefixes (`1. `, `02. `) from TOC labels so CSS `01`, `02`
 * counters never double-number items.
 *
 * @param string $html Rendered HTML from `apply_filters( 'the_content', ... )`.
 * @return array{html:string,toc:array<int,array{id:string,label:string}>}
 */
function ra_prepare_legal_toc( string $html ): array {
	$toc  = array();
	$used = array();

	$processed = (string) preg_replace_callback(
		'/<(h[234])(\b[^>]*)>(.*?)<\/\1>/is',
		static function ( array $m ) use ( &$toc, &$used ): string {
			$tag   = strtolower( (string) $m[1] );
			$attrs = (string) $m[2];
			$inner = (string) $m[3];
			$raw   = trim( html_entity_decode( wp_strip_all_tags( $inner ), ENT_QUOTES, 'UTF-8' ) );

			if ( '' === $raw ) {
				return $m[0];
			}

			if ( preg_match( '/\bid\s*=\s*["\']([^"\']+)["\']/i', $attrs, $id_m ) ) {
				$id = sanitize_title( $id_m[1] );
			} else {
				$base = sanitize_title( remove_accents( $raw ) );
				if ( '' === $base ) {
					$base = 'clause-' . ( count( $toc ) + 1 );
				}
				$id = $base;
				$n  = 2;
				while ( isset( $used[ $id ] ) ) {
					$id = $base . '-' . $n;
					$n++;
				}
				$attrs .= ' id="' . esc_attr( $id ) . '"';
			}

			$used[ $id ] = true;
			$clean_label = trim( (string) preg_replace( '/^\d+\.\s*/', '', $raw ) );
			$toc[]       = array(
				'id'    => $id,
				'label' => '' !== $clean_label ? $clean_label : $raw,
			);

			return '<' . $tag . $attrs . '>' . $inner . '</' . $tag . '>';
		},
		$html
	);

	return array(
		'html' => $processed,
		'toc'  => $toc,
	);
}

/**
 * Localized display label for a hotel catalogue region key.
 */
function ra_hotel_region_label( string $region ): string {
	$map = array(
		'The north'              => __( 'Miền Bắc', 'realistic-asia' ),
		'North'                  => __( 'Miền Bắc', 'realistic-asia' ),
		'The centre'             => __( 'Miền Trung', 'realistic-asia' ),
		'Centre'                 => __( 'Miền Trung', 'realistic-asia' ),
		'South-central coast'    => __( 'Duyên hải Nam Trung Bộ', 'realistic-asia' ),
		'The south & islands'    => __( 'Miền Nam & biển đảo', 'realistic-asia' ),
		'South & islands'        => __( 'Miền Nam & biển đảo', 'realistic-asia' ),
		'Bangkok & surroundings' => __( 'Bangkok & phụ cận', 'realistic-asia' ),
		'The islands'            => __( 'Các đảo miền Nam', 'realistic-asia' ),
		'Islands'                => __( 'Các đảo miền Nam', 'realistic-asia' ),
		'Siem Reap'              => 'Siem Reap',
		'Phnom Penh'             => 'Phnom Penh',
		'Luang Prabang'          => 'Luang Prabang',
		'Vientiane & Vang Vieng' => __( 'Viêng Chăn & Vang Viêng', 'realistic-asia' ),
		'The south'              => __( 'Nam Lào', 'realistic-asia' ),
		'South'                  => __( 'Nam Lào', 'realistic-asia' ),
	);

	return $map[ $region ] ?? $region;
}

/**
 * Localized display label for a hotel "Ideal for" audience tag.
 */
function ra_hotel_tag_label( string $tag ): string {
	$map = array(
		'Family'          => __( 'Gia đình', 'realistic-asia' ),
		'Friends'         => __( 'Nhóm bạn', 'realistic-asia' ),
		'High-end'        => __( 'Cao cấp', 'realistic-asia' ),
		'Local immersion' => __( 'Trải nghiệm bản địa', 'realistic-asia' ),
		'MICE'            => 'MICE',
		'Romantic'        => __( 'Lãng mạn', 'realistic-asia' ),
		'Solo'            => __( 'Độc hành', 'realistic-asia' ),
		'Sustainable'     => __( 'Bền vững', 'realistic-asia' ),
		'Weddings'        => __( 'Tiệc cưới', 'realistic-asia' ),
		'Wellness'        => __( 'Chăm sóc sức khỏe', 'realistic-asia' ),
	);

	return $map[ $tag ] ?? $tag;
}
