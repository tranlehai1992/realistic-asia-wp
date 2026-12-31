<?php
/**
 * Legacy URL redirects.
 *
 * Track G7. Maps the 803 legacy URLs onto their new destinations by looking up
 * the stored source id, so a redirect only fires when the target actually
 * exists. An unmigrated URL 404s honestly rather than being sent to the
 * homepage. See the batched-cutover rule in docs/roadmap.md.
 *
 * @package RealisticAsia
 */

declare( strict_types = 1 );

defined( 'ABSPATH' ) || exit;

/**
 * Resolve a legacy path to a new permalink.
 *
 * @param string $path Request path, without query string.
 * @return string Empty string when there is no confident destination.
 */
function ra_resolve_legacy_path( string $path ): string {
	$path = '/' . trim( $path, '/' );

	// /tour-item/{slug}
	if ( preg_match( '#^/tour-item/(.+)$#', $path, $matches ) ) {
		return ra_permalink_by_slug( 'ra_tour', $matches[1] );
	}

	// /cities/{id}-{slug}
	if ( preg_match( '#^/cities/(\d+)-#', $path, $matches ) ) {
		return ra_permalink_by_source( 'ra_city', (int) $matches[1] );
	}

	// /travel-blogs/{id}-{slug}
	if ( preg_match( '#^/travel-blogs/(\d+)-#', $path, $matches ) ) {
		return ra_permalink_by_source( 'post', (int) $matches[1] );
	}

	// /destinations/multi-country -> dedicated multi-country page.
	if ( '/destinations/multi-country' === strtolower( $path ) ) {
		$page = ra_find_page( 'hanh-trinh-lien-tuyen' );
		return $page ? ra_preferred_permalink( $page ) : '';
	}

	// /destinations/{slug}
	if ( preg_match( '#^/destinations/(.+)$#', $path, $matches ) ) {
		return ra_permalink_by_slug( 'ra_destination', $matches[1] );
	}

	// /job/{id}-{slug}
	if ( preg_match( '#^/job/(\d+)-#', $path, $matches ) ) {
		return ra_permalink_by_source( 'ra_job', (int) $matches[1] );
	}

	// /travel-blogs/category/{id}-{slug} -> the matching category archive.
	if ( preg_match( '#^/travel-blogs/category/\d+-(.+)$#', $path, $matches ) ) {
		return ra_term_permalink( 'category', $matches[1] );
	}

	// /travel-style/{slug} or /travel-styles/{slug} -> travel style taxonomy archive.
	if ( preg_match( '#^/travel-styles?/(.+)$#', $path, $matches ) ) {
		return ra_term_permalink( 'ra_travel_style', $matches[1] );
	}

	// /tours/{destination-slug} -> that destination's page, which lists its
	// tours. The legacy route was a destination-scoped tour listing.
	if ( preg_match( '#^/tours/(.+)$#', $path, $matches ) ) {
		return ra_permalink_by_slug( 'ra_destination', $matches[1] );
	}

	$lower_path = strtolower( $path );

	// Archive-level equivalents.
	$archives = array(
		'/tour-search'             => 'ra_tour',
		'/destination-list'        => 'ra_destination',
		'/destinations'            => 'ra_destination',
		'/travel-blogs'            => 'post',
		'/jobs'                    => 'ra_job',
		'/our-project'             => 'ra_project',
		'/travel-experiences'      => 'ra_experience',
		'/sustainable-experiences' => 'ra_experience',
	);

	if ( isset( $archives[ $lower_path ] ) ) {
		if ( 'post' === $archives[ $lower_path ] ) {
			$blog = get_option( 'page_for_posts' );
			return $blog ? (string) get_permalink( (int) $blog ) : '';
		}

		return (string) ( get_post_type_archive_link( $archives[ $lower_path ] ) ?: '' );
	}

	// Static & service pages mapped 1-to-1 to their exact new pages.
	$pages = array(
		'/about-us'                 => 'gioi-thieu',
		'/meet-the-team'            => 'doi-ngu',
		'/how-we-work'              => 'cach-lam-viec',
		'/contact-us'               => 'lien-he',
		'/enquiry'                  => 'lien-he',
		'/responsible'              => 'du-lich-co-trach-nhiem',
		'/travel-news'              => 'tin-tuc-cap-nhat',
		'/hotels'                   => 'khach-san',
		'/sustainable-accommodation'=> 'khach-san',
		'/brochures'                => 'an-pham',
		'/multi-country'            => 'hanh-trinh-lien-tuyen',
		'/tailor-made-tours'        => 'hanh-trinh-thiet-ke-rieng',
		'/private-group-travel'              => 'du-lich-nhom-rieng',
		'/services/private-group-travel'     => 'du-lich-nhom-rieng',
		'/educational-school-trips'          => 'hanh-trinh-giao-duc',
		'/services/educational-school-trips' => 'hanh-trinh-giao-duc',
		'/concierge-support'                 => 'cham-soc-dieu-hanh',
		'/services/concierge-support'        => 'cham-soc-dieu-hanh',
	);

	if ( isset( $pages[ $lower_path ] ) ) {
		$page = ra_find_page( $pages[ $lower_path ] );
		return $page ? ra_preferred_permalink( $page ) : '';
	}

	// Sustainable tours route -> dedicated travel style term archive.
	if ( '/sustainable-tour' === $lower_path || '/sustainable-tours' === $lower_path ) {
		$link = ra_term_permalink( 'ra_travel_style', 'sustainable-tours' );
		if ( '' !== $link ) {
			return $link;
		}
	}

	// Curated legacy tour collections without distinct standalone pages.
	$collections = array(
		'/our-favourite-tours',
		'/ready-to-book-tours',
		'/special-offers',
		'/birthday-tours',
	);

	if ( in_array( $lower_path, $collections, true ) ) {
		return (string) ( get_post_type_archive_link( 'ra_tour' ) ?: '' );
	}

	// Legal pages under /pages/{slug}.
	if ( preg_match( '#^/pages/(.+)$#i', $path, $matches ) ) {
		$slug      = sanitize_title( $matches[1] );
		$legal_map = array(
			'privacy-policy'                         => 'chinh-sach-bao-mat',
			'realistic-asia-terms-and-conditions'    => 'dieu-khoan-va-dieu-kien',
			'terms-and-conditions'                   => 'dieu-khoan-va-dieu-kien',
		);
		$target_slug = $legal_map[ $slug ] ?? $slug;
		$page        = ra_find_page( $target_slug );
		return $page ? ra_preferred_permalink( $page ) : '';
	}

	return '';
}

/**
 * Term archive link, looked up across every language.
 *
 * Polylang filters term queries by the current language, so a legacy lookup has
 * to bypass that and then prefer the Vietnamese term when one exists.
 */
function ra_term_permalink( string $taxonomy, string $slug ): string {
	$slug = sanitize_title( $slug );

	if ( '' === $slug ) {
		return '';
	}

	$terms = get_terms(
		array(
			'taxonomy'   => $taxonomy,
			'slug'       => $slug,
			'hide_empty' => false,
			'number'     => 1,
			'lang'       => '',
		)
	);

	if ( is_wp_error( $terms ) || ! $terms ) {
		return '';
	}

	$term_id = (int) $terms[0]->term_id;

	if ( function_exists( 'pll_get_term' ) ) {
		$translated = pll_get_term( $term_id, 'vi' );
		if ( $translated ) {
			$term_id = (int) $translated;
		}
	}

	$link = get_term_link( $term_id, $taxonomy );

	return is_wp_error( $link ) ? '' : (string) $link;
}

/**
 * Find a page by slug across every language.
 *
 * @return int Post ID, or 0 when not found.
 */
function ra_find_page( string $slug ): int {
	$found = get_posts(
		array(
			'post_type'      => 'page',
			'post_status'    => 'publish',
			'posts_per_page' => 1,
			'fields'         => 'ids',
			'name'           => $slug,
			'lang'           => '',
		)
	);

	return $found ? (int) $found[0] : 0;
}

/**
 * Permalink for a post matched by its legacy source id.
 */
function ra_permalink_by_source( string $post_type, int $source_id ): string {
	if ( ! $source_id ) {
		return '';
	}

	$found = get_posts(
		array(
			'post_type'      => $post_type,
			'post_status'    => 'publish',
			'posts_per_page' => 1,
			'fields'         => 'ids',
			'meta_key'       => 'ra_source_id',
			'meta_value'     => $source_id,
			// Polylang scopes queries to the current language; legacy lookups
			// must see every language.
			'lang'           => '',
		)
	);

	return $found ? ra_preferred_permalink( (int) $found[0] ) : '';
}

/**
 * Permalink for a post matched by slug.
 */
function ra_permalink_by_slug( string $post_type, string $slug ): string {
	$slug = sanitize_title( $slug );

	if ( '' === $slug ) {
		return '';
	}

	$found = get_posts(
		array(
			'post_type'      => $post_type,
			'post_status'    => 'publish',
			'posts_per_page' => 1,
			'fields'         => 'ids',
			'name'           => $slug,
			'lang'           => '',
		)
	);

	return $found ? ra_preferred_permalink( (int) $found[0] ) : '';
}

/**
 * Permalink for a post, preferring its published Vietnamese translation.
 *
 * Vietnamese is the root language, so a legacy URL should land there when a
 * translation exists and is live. Otherwise the English original is still a
 * genuine destination and better than a 404.
 */
function ra_preferred_permalink( int $post_id ): string {
	if ( function_exists( 'pll_get_post' ) ) {
		$translated = pll_get_post( $post_id, 'vi' );

		if ( $translated && 'publish' === get_post_status( $translated ) ) {
			return (string) get_permalink( (int) $translated );
		}
	}

	return (string) get_permalink( $post_id );
}

/**
 * Issue the redirect on a 404.
 *
 * Running only on 404 means a live URL is never intercepted, and the lookup
 * cost is paid only when a request would otherwise fail.
 */
function ra_handle_legacy_redirect(): void {
	if ( ! is_404() || is_admin() ) {
		return;
	}

	$request = (string) ( $_SERVER['REQUEST_URI'] ?? '' );
	$path    = (string) wp_parse_url( $request, PHP_URL_PATH );

	if ( '' === $path || '/' === $path ) {
		return;
	}

	$destination = ra_resolve_legacy_path( $path );

	// No confident destination means an honest 404. Never fall back to the
	// homepage; that is explicitly forbidden by the migration rules.
	if ( '' === $destination ) {
		return;
	}

	wp_safe_redirect( $destination, 301 );
	exit;
}
add_action( 'template_redirect', 'ra_handle_legacy_redirect', 5 );
