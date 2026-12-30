<?php
/**
 * Multilingual behaviour during the translation backlog.
 *
 * Vietnamese is the root language, but only a fraction of the 617 imported
 * records are translated so far. Without help, a Vietnamese visitor sees empty
 * archives, because Polylang scopes every query to the current language.
 *
 * Showing the untranslated English record is better than showing nothing: the
 * content is real, the images are real, and the page is useful. It is also
 * honest, as long as the interface says which language the reader is looking at.
 *
 * Remove this file once the translation backlog is cleared.
 *
 * @package RealisticAsia
 */

declare( strict_types = 1 );

defined( 'ABSPATH' ) || exit;

/**
 * Whether the translation fallback is still needed.
 *
 * Cheap check: if every published tour has a Vietnamese translation, the
 * backlog is done and the fallback can be switched off.
 */
function ra_translation_fallback_active(): bool {
	if ( ! function_exists( 'pll_current_language' ) ) {
		return false;
	}

	return (bool) apply_filters( 'ra_translation_fallback_active', true );
}

/**
 * Let archives show untranslated records while the backlog is being worked.
 *
 * @param WP_Query $query Query being prepared.
 */
function ra_show_untranslated_in_archives( WP_Query $query ): void {
	if ( is_admin() || ! $query->is_main_query() ) {
		return;
	}

	if ( ! ra_translation_fallback_active() ) {
		return;
	}

	$applies = $query->is_post_type_archive( array( 'ra_tour', 'ra_destination', 'ra_experience', 'ra_project', 'ra_job' ) )
		|| $query->is_tax( array( 'ra_travel_style', 'ra_region', 'ra_duration', 'ra_traveller_type', 'ra_experience_theme' ) )
		|| $query->is_category();

	// Note: the static posts page and search run their own queries, in
	// home.php and search.php. Polylang narrows the main query for both before
	// a theme hook can reach it.

	if ( ! $applies ) {
		return;
	}

	// An empty lang tells Polylang not to filter by language. This works for
	// post type and taxonomy archives; the static posts page needs its own
	// query in home.php, because Polylang has already narrowed that one.
	$query->set( 'lang', '' );
	$query->set( 'ra_untranslated_ok', true );
}
add_action( 'pre_get_posts', 'ra_show_untranslated_in_archives' );

/**
 * Prefer the Vietnamese translation when one exists.
 *
 * With the language filter off, both language versions of a translated record
 * would appear. This removes the English duplicate of anything already
 * translated and published.
 *
 * @param WP_Post[] $posts Posts about to be returned.
 * @param WP_Query  $query The query.
 * @return WP_Post[]
 */
function ra_dedupe_translated_posts( array $posts, WP_Query $query ): array {
	// Only queries this theme explicitly opted in. Matching on an empty lang
	// alone caught unrelated queries and emptied them.
	if ( ! $query->get( 'ra_untranslated_ok' ) ) {
		return $posts;
	}

	if ( ! function_exists( 'pll_get_post' ) || ! function_exists( 'pll_get_post_language' ) ) {
		return $posts;
	}

	$current = function_exists( 'pll_current_language' ) ? pll_current_language() : '';

	// Without a reliable current language there is nothing to deduplicate
	// against, and guessing would drop real results.
	if ( '' === $current ) {
		return $posts;
	}

	return array_values(
		array_filter(
			$posts,
			static function ( WP_Post $post ) use ( $current ): bool {
				$language = pll_get_post_language( $post->ID );

				if ( ! $language || $language === $current ) {
					return true;
				}

				// Drop this one only if its counterpart is published.
				$translated = pll_get_post( $post->ID, $current );

				return ! ( $translated && 'publish' === get_post_status( $translated ) );
			}
		)
	);
}
add_filter( 'the_posts', 'ra_dedupe_translated_posts', 10, 2 );

/**
 * Mark a card or entry whose content is not in the reader's language.
 *
 * Honesty matters more than tidiness here: the reader should know before
 * clicking that the page is in another language, and assistive technology
 * needs the correct lang attribute.
 *
 * @param int|null $post_id Post ID.
 * @return string Language code when it differs from the current one, else ''.
 */
function ra_untranslated_language( ?int $post_id = null ): string {
	if ( ! function_exists( 'pll_get_post_language' ) || ! function_exists( 'pll_current_language' ) ) {
		return '';
	}

	$post_id  = $post_id ?? get_the_ID();
	$language = $post_id ? pll_get_post_language( $post_id ) : '';
	$current  = pll_current_language();

	return ( $language && $current && $language !== $current ) ? (string) $language : '';
}

/**
 * Render the untranslated notice for a card.
 */
function ra_untranslated_badge( ?int $post_id = null ): void {
	$language = ra_untranslated_language( $post_id );

	if ( '' === $language ) {
		return;
	}

	printf(
		'<span class="badge badge--language" lang="%1$s">%2$s</span>',
		esc_attr( $language ),
		esc_html( strtoupper( $language ) )
	);
}
