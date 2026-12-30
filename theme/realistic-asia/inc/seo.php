<?php
/**
 * SEO output: meta description, Open Graph, and JSON-LD.
 *
 * Track G5. The legacy source has an empty `seo` object on every record, so
 * none of this is migrated; it is generated from the content itself. Verified
 * 2026-09-02, recorded in docs/decisions.md.
 *
 * When an SEO plugin is chosen this file should defer to it rather than
 * competing with it.
 *
 * @package RealisticAsia
 */

declare( strict_types = 1 );

defined( 'ABSPATH' ) || exit;

/**
 * Whether an SEO plugin is handling output already.
 */
function ra_seo_plugin_active(): bool {
	return defined( 'RANK_MATH_VERSION' ) || defined( 'WPSEO_VERSION' );
}

/**
 * Build a description for the current view.
 */
function ra_meta_description(): string {
	if ( is_singular() ) {
		$excerpt = get_the_excerpt();

		if ( ! $excerpt ) {
			$excerpt = wp_strip_all_tags( (string) get_post_field( 'post_content', get_the_ID() ) );
		}

		return wp_trim_words( $excerpt, 30, '' );
	}

	if ( is_post_type_archive() || is_tax() ) {
		$description = wp_strip_all_tags( get_the_archive_description() );

		if ( $description ) {
			return wp_trim_words( $description, 30, '' );
		}
	}

	return wp_trim_words( (string) get_bloginfo( 'description' ), 30, '' );
}

/**
 * Output meta description and Open Graph tags.
 */
function ra_output_meta_tags(): void {
	if ( ra_seo_plugin_active() ) {
		return;
	}

	$description = ra_meta_description();
	$title       = wp_get_document_title();

	printf( '<meta name="description" content="%s">' . "\n", esc_attr( $description ) );

	printf( '<meta property="og:type" content="%s">' . "\n", is_singular() ? 'article' : 'website' );
	printf( '<meta property="og:title" content="%s">' . "\n", esc_attr( $title ) );
	printf( '<meta property="og:description" content="%s">' . "\n", esc_attr( $description ) );
	printf( '<meta property="og:site_name" content="%s">' . "\n", esc_attr( get_bloginfo( 'name' ) ) );
	printf( '<meta property="og:locale" content="%s">' . "\n", esc_attr( get_locale() ) );

	if ( is_singular() ) {
		printf( '<meta property="og:url" content="%s">' . "\n", esc_url( (string) get_permalink() ) );

		$image = get_the_post_thumbnail_url( get_the_ID(), 'ra-hero' );

		if ( $image ) {
			printf( '<meta property="og:image" content="%s">' . "\n", esc_url( $image ) );
			echo '<meta name="twitter:card" content="summary_large_image">' . "\n";
		}
	}

	printf( '<meta name="twitter:title" content="%s">' . "\n", esc_attr( $title ) );
	printf( '<meta name="twitter:description" content="%s">' . "\n", esc_attr( $description ) );

	// Canonical. WordPress emits one for singular views; archives need help.
	if ( ! is_singular() ) {
		global $wp;
		printf( '<link rel="canonical" href="%s">' . "\n", esc_url( home_url( $wp->request ) ) );
	}
}
add_action( 'wp_head', 'ra_output_meta_tags', 2 );

/**
 * Output JSON-LD structured data.
 *
 * The current site emits none; this is new.
 */
function ra_output_schema(): void {
	if ( ra_seo_plugin_active() ) {
		return;
	}

	$graph = array();

	$graph[] = array(
		'@type' => 'TravelAgency',
		'@id'   => home_url( '/#organization' ),
		'name'  => get_bloginfo( 'name' ),
		'url'   => home_url( '/' ),
	);

	if ( is_singular( 'ra_tour' ) ) {
		$graph[] = ra_tour_schema();
	} elseif ( is_singular( 'post' ) ) {
		$graph[] = array(
			'@type'         => 'Article',
			'headline'      => get_the_title(),
			'datePublished' => get_the_date( 'c' ),
			'dateModified'  => get_the_modified_date( 'c' ),
			'author'        => array(
				'@type' => 'Organization',
				'name'  => get_bloginfo( 'name' ),
			),
		);
	}

	$breadcrumb = ra_breadcrumb_schema();
	if ( $breadcrumb ) {
		$graph[] = $breadcrumb;
	}

	$faq = ra_faq_schema();
	if ( $faq ) {
		$graph[] = $faq;
	}

	printf(
		'<script type="application/ld+json">%s</script>' . "\n",
		wp_json_encode(
			array(
				'@context' => 'https://schema.org',
				'@graph'   => $graph,
			),
			JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE
		)
	);
}
add_action( 'wp_head', 'ra_output_schema', 5 );

/**
 * Schema for a tour.
 *
 * Deliberately omits `offers` and `aggregateRating`. The source has no price
 * data and no reviews; emitting either would be fabrication and a structured
 * data violation. See docs/decisions.md, 2026-09-02.
 *
 * @return array<string,mixed>
 */
function ra_tour_schema(): array {
	$post_id  = (int) get_the_ID();
	$duration = (int) get_post_meta( $post_id, 'ra_duration_days', true );

	$schema = array(
		'@type'       => 'TouristTrip',
		'name'        => get_the_title(),
		'description' => ra_meta_description(),
		'url'         => get_permalink(),
	);

	if ( $duration ) {
		// ISO 8601 duration.
		$schema['itinerary'] = array(
			'@type'           => 'ItemList',
			'numberOfItems'   => count( ra_get_group( 'ra_itinerary', $post_id ) ),
		);
		$schema['duration'] = 'P' . $duration . 'D';
	}

	$image = get_the_post_thumbnail_url( $post_id, 'ra-hero' );
	if ( $image ) {
		$schema['image'] = $image;
	}

	$schema['provider'] = array(
		'@type' => 'TravelAgency',
		'@id'   => home_url( '/#organization' ),
	);

	/*
	 * No aggregateRating, ever, unless real reviews exist. The source has none,
	 * and seeded demo reviews are shown for layout review only.
	 */

	return $schema;
}

/**
 * Breadcrumb schema matching the visible trail.
 *
 * @return array<string,mixed>|null
 */
function ra_breadcrumb_schema(): ?array {
	if ( is_front_page() || ! is_singular() ) {
		return null;
	}

	$items = array(
		array(
			'@type'    => 'ListItem',
			'position' => 1,
			'name'     => __( 'Trang chủ', 'realistic-asia' ),
			'item'     => home_url( '/' ),
		),
	);

	$type = get_post_type_object( (string) get_post_type() );

	if ( $type && $type->has_archive ) {
		$archive = get_post_type_archive_link( (string) get_post_type() );

		if ( $archive ) {
			$items[] = array(
				'@type'    => 'ListItem',
				'position' => 2,
				'name'     => $type->labels->name,
				'item'     => $archive,
			);
		}
	}

	$items[] = array(
		'@type'    => 'ListItem',
		'position' => count( $items ) + 1,
		'name'     => get_the_title(),
	);

	return array(
		'@type'           => 'BreadcrumbList',
		'itemListElement' => $items,
	);
}

/**
 * FAQ schema, only when the page actually shows FAQs.
 *
 * @return array<string,mixed>|null
 */
function ra_faq_schema(): ?array {
	if ( ! is_singular() ) {
		return null;
	}

	$faqs = ra_get_group( 'ra_faq' );

	if ( ! $faqs ) {
		return null;
	}

	$entities = array();

	foreach ( $faqs as $faq ) {
		if ( empty( $faq['question'] ) ) {
			continue;
		}

		$entities[] = array(
			'@type'          => 'Question',
			'name'           => $faq['question'],
			'acceptedAnswer' => array(
				'@type' => 'Answer',
				'text'  => wp_strip_all_tags( (string) ( $faq['answer'] ?? '' ) ),
			),
		);
	}

	return $entities ? array( '@type' => 'FAQPage', 'mainEntity' => $entities ) : null;
}

/**
 * Keep commerce and account routes out of search results.
 *
 * These belong to the v2.0 booking project; until it ships they must not be
 * indexed. See docs/decisions.md.
 */
function ra_noindex_utility_routes(): void {
	$path = wp_parse_url( (string) ( $_SERVER['REQUEST_URI'] ?? '' ), PHP_URL_PATH );

	if ( ! is_string( $path ) ) {
		return;
	}

	foreach ( array( '/book-now', '/account', '/checkout', '/login', '/register' ) as $prefix ) {
		if ( str_starts_with( $path, $prefix ) ) {
			echo '<meta name="robots" content="noindex,follow">' . "\n";
			return;
		}
	}

	if ( is_search() || is_404() ) {
		echo '<meta name="robots" content="noindex,follow">' . "\n";
	}
}
add_action( 'wp_head', 'ra_noindex_utility_routes', 1 );
