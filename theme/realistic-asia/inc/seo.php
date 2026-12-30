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
 * Whether the current request is a filtered tour archive query.
 */
function ra_is_filtered_tour_archive(): bool {
	if ( ! is_post_type_archive( 'ra_tour' ) ) {
		return false;
	}

	foreach ( array( 'diem-den', 'thoi-luong', 'phong-cach' ) as $param ) {
		if ( isset( $_GET[ $param ] ) && '' !== trim( (string) wp_unslash( $_GET[ $param ] ) ) ) {
			return true;
		}
	}

	return false;
}

/**
 * Compute the canonical URL for the current view.
 */
function ra_canonical_url(): string {
	if ( is_singular() ) {
		return (string) get_permalink();
	}

	if ( ra_is_filtered_tour_archive() ) {
		return (string) ( get_post_type_archive_link( 'ra_tour' ) ?: home_url( '/' ) );
	}

	if ( is_front_page() ) {
		return home_url( '/' );
	}

	global $wp;
	$path = isset( $wp->request ) ? (string) $wp->request : '';

	return '' !== $path ? user_trailingslashit( home_url( $path ) ) : home_url( '/' );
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
	$canonical   = ra_canonical_url();

	if ( '' !== $description ) {
		printf( '<meta name="description" content="%s">' . "\n", esc_attr( $description ) );
	}

	printf( '<meta property="og:type" content="%s">' . "\n", is_singular() ? 'article' : 'website' );
	printf( '<meta property="og:title" content="%s">' . "\n", esc_attr( $title ) );
	if ( '' !== $description ) {
		printf( '<meta property="og:description" content="%s">' . "\n", esc_attr( $description ) );
	}
	printf( '<meta property="og:site_name" content="%s">' . "\n", esc_attr( get_bloginfo( 'name' ) ) );
	printf( '<meta property="og:locale" content="%s">' . "\n", esc_attr( get_locale() ) );

	if ( ! is_404() && ! is_search() ) {
		printf( '<meta property="og:url" content="%s">' . "\n", esc_url( $canonical ) );
	}

	$image     = '';
	$image_alt = '';

	if ( is_singular() ) {
		$thumb_id = (int) get_post_thumbnail_id( get_the_ID() );
		if ( $thumb_id ) {
			$image     = (string) wp_get_attachment_image_url( $thumb_id, 'ra-hero' );
			$image_alt = (string) get_post_meta( $thumb_id, '_wp_attachment_image_alt', true );
		}
	}

	if ( '' !== $image ) {
		printf( '<meta property="og:image" content="%s">' . "\n", esc_url( $image ) );
		if ( '' !== $image_alt ) {
			printf( '<meta property="og:image:alt" content="%s">' . "\n", esc_attr( $image_alt ) );
		}
		echo '<meta name="twitter:card" content="summary_large_image">' . "\n";
	} else {
		echo '<meta name="twitter:card" content="summary">' . "\n";
	}

	printf( '<meta name="twitter:title" content="%s">' . "\n", esc_attr( $title ) );
	if ( '' !== $description ) {
		printf( '<meta name="twitter:description" content="%s">' . "\n", esc_attr( $description ) );
	}

	// Canonical. WordPress emits one for singular views; archives, front page, and filtered routes need an explicit canonical.
	if ( ! is_singular() && ! is_404() && ! is_search() ) {
		printf( '<link rel="canonical" href="%s">' . "\n", esc_url( $canonical ) );
	}
}
add_action( 'wp_head', 'ra_output_meta_tags', 2 );

/**
 * Output JSON-LD structured data.
 *
 * The current site emits none; this is new.
 */
function ra_output_schema(): void {
	if ( ra_seo_plugin_active() || is_404() ) {
		return;
	}

	$graph = array();

	$org = array(
		'@type'       => 'TravelAgency',
		'@id'         => home_url( '/#organization' ),
		'name'        => get_bloginfo( 'name' ),
		'url'         => home_url( '/' ),
		'description' => get_bloginfo( 'description' ),
	);

	$logo_id = (int) get_theme_mod( 'custom_logo' );
	if ( $logo_id ) {
		$logo_url = wp_get_attachment_image_url( $logo_id, 'full' );
		if ( is_string( $logo_url ) && '' !== $logo_url ) {
			$org['logo'] = $logo_url;
		}
	}

	$graph[] = $org;

	$graph[] = array(
		'@type'           => 'WebSite',
		'@id'             => home_url( '/#website' ),
		'url'             => home_url( '/' ),
		'name'            => get_bloginfo( 'name' ),
		'publisher'       => array( '@id' => home_url( '/#organization' ) ),
		'potentialAction' => array(
			'@type'       => 'SearchAction',
			'target'      => array(
				'@type'       => 'EntryPoint',
				'urlTemplate' => home_url( '/?s={search_term_string}' ),
			),
			'query-input' => 'required name=search_term_string',
		),
	);

	if ( is_singular( 'ra_tour' ) ) {
		$graph[] = ra_tour_schema();
	} elseif ( is_singular( 'post' ) ) {
		$article = array(
			'@type'            => 'Article',
			'headline'         => get_the_title(),
			'description'      => ra_meta_description(),
			'mainEntityOfPage' => array(
				'@type' => 'WebPage',
				'@id'   => get_permalink(),
			),
			'datePublished'    => get_the_date( 'c' ),
			'dateModified'     => get_the_modified_date( 'c' ),
			'author'           => array(
				'@type' => 'Organization',
				'@id'   => home_url( '/#organization' ),
				'name'  => get_bloginfo( 'name' ),
			),
			'publisher'        => array(
				'@type' => 'Organization',
				'@id'   => home_url( '/#organization' ),
				'name'  => get_bloginfo( 'name' ),
			),
		);

		$article_image = get_the_post_thumbnail_url( get_the_ID(), 'ra-hero' );
		if ( $article_image ) {
			$article['image'] = $article_image;
		}

		$graph[] = $article;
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
	$post_id   = (int) get_the_ID();
	$duration  = (int) get_post_meta( $post_id, 'ra_duration_days', true );
	$itinerary = ra_get_group( 'ra_itinerary', $post_id );

	$schema = array(
		'@type'       => 'TouristTrip',
		'name'        => get_the_title(),
		'description' => ra_meta_description(),
		'url'         => get_permalink(),
	);

	if ( $duration ) {
		// ISO 8601 duration.
		$schema['duration'] = 'P' . $duration . 'D';
	}

	if ( $itinerary ) {
		$stops = array();
		foreach ( $itinerary as $index => $day ) {
			$day_title = trim( (string) ( $day['title'] ?? '' ) );
			if ( '' === $day_title ) {
				continue;
			}
			$stops[] = array(
				'@type'    => 'ListItem',
				'position' => $index + 1,
				'name'     => $day_title,
			);
		}

		$schema['itinerary'] = array(
			'@type'           => 'ItemList',
			'numberOfItems'   => count( $itinerary ),
			'itemListElement' => $stops,
		);
	}

	$styles = get_the_terms( $post_id, 'ra_travel_style' );
	if ( is_array( $styles ) && $styles ) {
		$schema['touristType'] = array_values(
			array_map( static fn( $term ): string => (string) $term->name, $styles )
		);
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
 * Breadcrumb schema matching the visible trail in template-parts/global/breadcrumb.php.
 *
 * @return array<string,mixed>|null
 */
function ra_breadcrumb_schema(): ?array {
	if ( is_front_page() || is_search() || is_404() ) {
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

	if ( is_singular() ) {
		$post_type = (string) get_post_type();

		if ( 'post' === $post_type ) {
			$blog_id = (int) get_option( 'page_for_posts' );
			if ( $blog_id && function_exists( 'pll_get_post' ) ) {
				$translated_blog = pll_get_post( $blog_id, ra_current_lang() );
				if ( $translated_blog && 'publish' === get_post_status( (int) $translated_blog ) ) {
					$blog_id = (int) $translated_blog;
				}
			}
			if ( $blog_id ) {
				$items[] = array(
					'@type'    => 'ListItem',
					'position' => count( $items ) + 1,
					'name'     => (string) get_post_field( 'post_title', $blog_id ),
					'item'     => (string) get_permalink( $blog_id ),
				);
			}
		} else {
			$type = get_post_type_object( $post_type );

			if ( $type && $type->has_archive ) {
				$archive = get_post_type_archive_link( $post_type );

				if ( $archive ) {
					$items[] = array(
						'@type'    => 'ListItem',
						'position' => count( $items ) + 1,
						'name'     => $type->labels->name,
						'item'     => $archive,
					);
				}
			}
		}

		$items[] = array(
			'@type'    => 'ListItem',
			'position' => count( $items ) + 1,
			'name'     => get_the_title(),
		);
	} elseif ( is_post_type_archive() ) {
		$items[] = array(
			'@type'    => 'ListItem',
			'position' => 2,
			'name'     => post_type_archive_title( '', false ),
		);
	} elseif ( is_tax() || is_category() ) {
		$term = get_queried_object();
		if ( $term && ! empty( $term->name ) ) {
			$items[] = array(
				'@type'    => 'ListItem',
				'position' => 2,
				'name'     => (string) $term->name,
			);
		}
	} elseif ( is_home() ) {
		$blog_id = (int) get_option( 'page_for_posts' );
		$items[] = array(
			'@type'    => 'ListItem',
			'position' => 2,
			'name'     => $blog_id ? (string) get_post_field( 'post_title', $blog_id ) : __( 'Câu chuyện hành trình', 'realistic-asia' ),
		);
	} else {
		return null;
	}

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
 * Keep commerce, account, filtered facet, and search/404 routes out of search results.
 *
 * Commerce and account routes belong to the v2.0 booking project; until it
 * ships they must not be indexed under either / or /en/. See docs/decisions.md.
 */
function ra_noindex_utility_routes(): void {
	$path = wp_parse_url( (string) ( $_SERVER['REQUEST_URI'] ?? '' ), PHP_URL_PATH );

	if ( is_string( $path ) ) {
		$normalised = (string) preg_replace( '#^/en(?=/|$)#', '', $path );
		foreach ( array( '/book-now', '/account', '/checkout', '/login', '/register' ) as $prefix ) {
			if ( str_starts_with( $normalised, $prefix ) ) {
				echo '<meta name="robots" content="noindex,follow">' . "\n";
				return;
			}
		}
	}

	if ( is_search() || is_404() || ra_is_filtered_tour_archive() ) {
		echo '<meta name="robots" content="noindex,follow">' . "\n";
	}
}
add_action( 'wp_head', 'ra_noindex_utility_routes', 1 );

/**
 * Remove the users sitemap provider so author usernames are never exposed.
 *
 * @param WP_Sitemaps_Provider|false $provider Sitemap provider.
 * @param string                     $name     Provider name.
 * @return WP_Sitemaps_Provider|false
 */
function ra_disable_users_sitemap( $provider, string $name ) {
	if ( 'users' === $name ) {
		return false;
	}

	return $provider;
}
add_filter( 'wp_sitemaps_add_provider', 'ra_disable_users_sitemap', 10, 2 );

/**
 * Exclude private/internal CPTs from the XML sitemap.
 *
 * @param array<string,WP_Post_Type> $post_types Sitemap post types.
 * @return array<string,WP_Post_Type>
 */
function ra_sitemap_post_types( array $post_types ): array {
	unset( $post_types['ra_enquiry'], $post_types['ra_review'] );

	return $post_types;
}
add_filter( 'wp_sitemaps_post_types', 'ra_sitemap_post_types' );

/**
 * Exclude utility/v2.0 commerce routes and demo posts from XML sitemaps.
 *
 * Satisfies Track H requirement: account, checkout, and booking routes must
 * never appear in the sitemap.
 *
 * @param array<string,mixed> $args      WP_Query arguments for sitemap.
 * @param string              $post_type Post type name.
 * @return array<string,mixed>
 */
function ra_sitemap_exclude_utility_posts( array $args, string $post_type ): array {
	$args['meta_query'] = array(
		'relation' => 'OR',
		array(
			'key'     => 'ra_is_demo',
			'compare' => 'NOT EXISTS',
		),
		array(
			'key'     => 'ra_is_demo',
			'value'   => '1',
			'compare' => '!=',
		),
	);

	if ( 'page' === $post_type ) {
		$excluded_ids = array();
		foreach ( array( 'book-now', 'account', 'checkout', 'login', 'register' ) as $slug ) {
			if ( function_exists( 'ra_find_page' ) ) {
				$found = ra_find_page( $slug );
				if ( $found ) {
					$excluded_ids[] = $found;
				}
			}
		}
		if ( $excluded_ids ) {
			$existing             = isset( $args['post__not_in'] ) && is_array( $args['post__not_in'] ) ? $args['post__not_in'] : array();
			$args['post__not_in'] = array_values( array_unique( array_merge( $existing, $excluded_ids ) ) );
		}
	}

	return $args;
}
add_filter( 'wp_sitemaps_posts_query_args', 'ra_sitemap_exclude_utility_posts', 10, 2 );
