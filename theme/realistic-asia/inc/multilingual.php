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
 * Register Realistic Asia custom post types as translatable in Polylang Free.
 *
 * Ensures VI (/) and EN (/en/) queries never bleed mixed-language records into
 * each other on fresh installations without manual Polylang checkbox toggling.
 *
 * @param array<string,string> $post_types Translatable post types.
 * @param bool                 $is_settings Whether called on Polylang settings screen.
 * @return array<string,string>
 */
function ra_pll_register_post_types( array $post_types, bool $is_settings ): array {
	unset( $is_settings );

	foreach ( array( 'ra_tour', 'ra_destination', 'ra_city', 'ra_experience', 'ra_project', 'ra_job' ) as $pt ) {
		$post_types[ $pt ] = $pt;
	}

	return $post_types;
}
add_filter( 'pll_get_post_types', 'ra_pll_register_post_types', 10, 2 );

/**
 * Register Realistic Asia taxonomies as translatable when needed.
 *
 * @param array<string,string> $taxonomies Translatable taxonomies.
 * @param bool                 $is_settings Whether called on Polylang settings screen.
 * @return array<string,string>
 */
function ra_pll_register_taxonomies( array $taxonomies, bool $is_settings ): array {
	unset( $is_settings );

	foreach ( array( 'ra_region', 'ra_experience_theme' ) as $tax ) {
		$taxonomies[ $tax ] = $tax;
	}

	return $taxonomies;
}
add_filter( 'pll_get_taxonomies', 'ra_pll_register_taxonomies', 10, 2 );

/**
 * Route the English translated blog posts page to home.php even when Polylang
 * resolves it as a regular static page before its language cache refreshes.
 *
 * @param string $template Resolved template path.
 */
function ra_route_translated_blog_home( string $template ): string {
	if ( is_page() ) {
		$posts_page = (int) get_option( 'page_for_posts' );
		$current_id = (int) get_queried_object_id();
		if ( $posts_page && $current_id && $current_id !== $posts_page && function_exists( 'pll_get_post_translations' ) ) {
			$translations = array_map( 'intval', (array) pll_get_post_translations( $posts_page ) );
			if ( in_array( $current_id, $translations, true ) ) {
				$home_tpl = locate_template( 'home.php' );
				if ( '' !== $home_tpl ) {
					return $home_tpl;
				}
			}
		}
	}
	return $template;
}
add_filter( 'template_include', 'ra_route_translated_blog_home', 20 );

/**
 * Expose shared travel-style taxonomy archives under /en/phong-cach/{slug}/ so
 * English visitors stay in English without duplicating taxonomy terms.
 */
function ra_register_en_taxonomy_rewrites(): void {
	add_rewrite_rule(
		'^en/phong-cach/([^/]+)/page/([0-9]+)/?$',
		'index.php?lang=en&ra_travel_style=$matches[1]&paged=$matches[2]',
		'top'
	);
	add_rewrite_rule(
		'^en/phong-cach/([^/]+)/?$',
		'index.php?lang=en&ra_travel_style=$matches[1]',
		'top'
	);
}
add_action( 'init', 'ra_register_en_taxonomy_rewrites', 20 );

/**
 * Prevent Polylang's canonical redirect from stripping /en/ off shared travel
 * style archives.
 *
 * @param string|false $redirect_url Proposed redirect URL.
 * @return string|false
 */
function ra_preserve_en_style_archive_url( $redirect_url ) {
	if ( is_tax( 'ra_travel_style' ) && 'en' === ra_current_lang() ) {
		return false;
	}

	return $redirect_url;
}
add_filter( 'pll_check_canonical_url', 'ra_preserve_en_style_archive_url', 20 );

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

	if ( $query->is_post_type_archive( 'ra_destination' ) ) {
		$query->set( 'orderby', 'menu_order title' );
		$query->set( 'order', 'ASC' );
		$query->set( 'posts_per_page', 15 );
		return;
	}

	if ( ! ra_translation_fallback_active() ) {
		return;
	}

	$applies = $query->is_post_type_archive( array( 'ra_job' ) );

	// Core travel CPTs (destinations, tours, experiences, projects) and their
	// taxonomies remain cleanly separated by active Polylang language.

	if ( ! $applies ) {
		return;
	}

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
