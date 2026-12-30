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
	if ( function_exists( 'pll_get_post' ) ) {
		$en_id = pll_get_post( $destination_id, 'en' );
		if ( $en_id && 'publish' === get_post_status( (int) $en_id ) ) {
			$en_title = get_the_title( (int) $en_id );
			if ( is_string( $en_title ) && '' !== $en_title ) {
				return $en_title;
			}
		}
	}

	return get_the_title( $destination_id );
}

/**
 * Cached navigation data shared between desktop mega menu and mobile drawer.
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
			'orderby'                => 'title',
			'order'                  => 'ASC',
			'lang'                   => '',
			'ra_untranslated_ok'     => true,
			'no_found_rows'          => true,
			'update_post_meta_cache' => false,
			'update_post_term_cache' => false,
		)
	);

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
			'number'     => 8,
			'lang'       => '',
		)
	);

	$styles = array();
	if ( is_array( $styles_raw ) ) {
		foreach ( $styles_raw as $style ) {
			$link = get_term_link( $style );
			if ( ! is_wp_error( $link ) ) {
				$styles[] = array(
					'name' => (string) $style->name,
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
			'order'                  => 'DESC',
			'fields'                 => 'ids',
			'no_found_rows'          => true,
			'update_post_term_cache' => false,
			'lang'                   => '',
			'ra_untranslated_ok'     => true,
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
				'name' => (string) $term->name,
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
				'name' => (string) $term->name,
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
	$paths = array(
		'search'       => '<circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/>',
		'x'            => '<path d="M18 6 6 18"/><path d="m6 6 12 12"/>',
		'menu'         => '<line x1="4" x2="20" y1="12" y2="12"/><line x1="4" x2="20" y1="6" y2="6"/><line x1="4" x2="20" y1="18" y2="18"/>',
		'chevron-down' => '<path d="m6 9 6 6 6-6"/>',
		'plus'         => '<path d="M5 12h14"/><path d="M12 5v14"/>',
		'clock'        => '<circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/>',
		'map-pin'      => '<path d="M20 10c0 4.993-5.539 10.193-7.399 11.799a1 1 0 0 1-1.202 0C9.539 20.193 4 14.993 4 10a8 8 0 0 1 16 0"/><circle cx="12" cy="10" r="3"/>',
		'arrow-right'  => '<path d="M5 12h14"/><path d="m12 5 7 7-7 7"/>',
	);

	if ( ! isset( $paths[ $name ] ) ) {
		return '';
	}

	return sprintf(
		'<svg class="%s" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">%s</svg>',
		esc_attr( $class ),
		$paths[ $name ]
	);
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
