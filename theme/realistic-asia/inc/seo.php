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
 * Build a non-empty meta description for the current view.
 */
function ra_meta_description(): string {
	$default_brand = __( 'Công ty điều hành du lịch bản địa (DMC) tại Đông Nam Á từ năm 2011. Thiết kế hành trình riêng tại Việt Nam, Thái Lan, Campuchia, Lào và châu Á cho đối tác lữ hành và du khách.', 'realistic-asia' );

	if ( is_front_page() ) {
		$front_excerpt = trim( (string) get_post_field( 'post_excerpt', get_queried_object_id() ) );
		if ( '' !== $front_excerpt ) {
			return wp_trim_words( wp_strip_all_tags( $front_excerpt ), 30, '' );
		}
		return $default_brand;
	}

	if ( is_singular() ) {
		$post_id = (int) get_the_ID();
		$excerpt = trim( (string) get_post_field( 'post_excerpt', $post_id ) );

		if ( '' === $excerpt ) {
			$excerpt = wp_strip_all_tags( (string) get_post_field( 'post_content', $post_id ) );
		}

		if ( '' !== trim( $excerpt ) ) {
			return wp_trim_words( $excerpt, 30, '' );
		}

		return $default_brand;
	}

	if ( is_post_type_archive() || is_tax() || is_category() ) {
		$description = trim( wp_strip_all_tags( get_the_archive_description() ) );

		if ( '' !== $description ) {
			return wp_trim_words( $description, 30, '' );
		}

		if ( is_post_type_archive( 'ra_destination' ) ) {
			return __( 'Khám phá 15 điểm đến châu Á được thiết kế và trực tiếp điều hành bởi 4 văn phòng bản địa của Realistic Asia tại Việt Nam, Thái Lan, Campuchia và Lào.', 'realistic-asia' );
		}
		if ( is_post_type_archive( 'ra_tour' ) ) {
			return __( 'Bộ sưu tập hành trình riêng sẵn sàng triển khai và tinh chỉnh tại Việt Nam, Thái Lan, Campuchia, Lào và châu Á dành cho đối tác lữ hành và du khách.', 'realistic-asia' );
		}
		if ( is_post_type_archive( 'ra_experience' ) ) {
			return __( 'Những trải nghiệm bản địa độc quyền cùng nghệ nhân, đầu bếp và gia đình địa phương tại Đông Nam Á được đội ngũ Realistic Asia trực tiếp tuyển chọn.', 'realistic-asia' );
		}
		if ( is_post_type_archive( 'ra_project' ) ) {
			return __( 'Các dự án cộng đồng, bảo tồn môi trường và phát triển du lịch bền vững đạt chuẩn Travelife Certified do Realistic Asia triển khai tại Đông Nam Á.', 'realistic-asia' );
		}
	}

	$tagline = trim( (string) get_bloginfo( 'description' ) );

	return '' !== $tagline ? wp_trim_words( $tagline, 30, '' ) : $default_brand;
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
 * Resolve the home URL for the active Polylang language.
 */
function ra_seo_home_url(): string {
	return function_exists( 'pll_home_url' ) ? (string) pll_home_url() : home_url( '/' );
}

/**
 * Compute the canonical URL for the current view.
 */
function ra_canonical_url(): string {
	$home = ra_seo_home_url();

	if ( is_front_page() ) {
		return $home;
	}

	if ( is_singular() ) {
		return (string) get_permalink();
	}

	if ( ra_is_filtered_tour_archive() ) {
		return (string) ( get_post_type_archive_link( 'ra_tour' ) ?: $home );
	}

	global $wp;
	$path = isset( $wp->request ) ? (string) $wp->request : '';

	return '' !== $path ? user_trailingslashit( home_url( $path ) ) : $home;
}

/**
 * Ensure WordPress core's rel_canonical() also emits the clean Polylang root
 * URL (e.g. /en/) on translated static front pages instead of /en/home/.
 *
 * @param string|false $canonical_url Canonical URL.
 * @return string|false
 */
function ra_filter_front_canonical_url( $canonical_url ) {
	if ( is_front_page() ) {
		return ra_seo_home_url();
	}

	return $canonical_url;
}
add_filter( 'get_canonical_url', 'ra_filter_front_canonical_url', 20 );

/**
 * Output meta description, Open Graph, Twitter Card, x-default hreflang, and
 * fallback favicon tags.
 */
function ra_output_meta_tags(): void {
	if ( ! has_site_icon() ) {
		printf(
			'<link rel="icon" href="%s" type="image/webp">' . "\n",
			esc_url( RA_URI . '/assets/img/ra-mark-sand-sq.webp' )
		);
	}

	if ( ra_seo_plugin_active() ) {
		return;
	}

	$description = ra_meta_description();
	$title       = wp_get_document_title();
	$canonical   = ra_canonical_url();
	$lang        = ra_current_lang();
	$og_locale   = 'en' === $lang ? 'en_US' : 'vi_VN';
	$og_alt      = 'en' === $lang ? 'vi_VN' : 'en_US';
	$og_type     = is_singular( 'post' ) ? 'article' : 'website';

	if ( '' !== $description ) {
		printf( '<meta name="description" content="%s">' . "\n", esc_attr( $description ) );
	}

	printf( '<meta property="og:type" content="%s">' . "\n", esc_attr( $og_type ) );
	printf( '<meta property="og:title" content="%s">' . "\n", esc_attr( $title ) );
	if ( '' !== $description ) {
		printf( '<meta property="og:description" content="%s">' . "\n", esc_attr( $description ) );
	}
	printf( '<meta property="og:site_name" content="%s">' . "\n", esc_attr( get_bloginfo( 'name' ) ) );
	printf( '<meta property="og:locale" content="%s">' . "\n", esc_attr( $og_locale ) );
	printf( '<meta property="og:locale:alternate" content="%s">' . "\n", esc_attr( $og_alt ) );

	if ( ! is_404() && ! is_search() ) {
		printf( '<meta property="og:url" content="%s">' . "\n", esc_url( $canonical ) );
	}

	$thumb_id = 0;
	if ( is_singular() && ! is_front_page() ) {
		$post_id  = (int) get_the_ID();
		$thumb_id = (int) get_post_thumbnail_id( $post_id );
		if ( ! $thumb_id && 'ra_tour' === get_post_type( $post_id ) && function_exists( 'ra_tour_thumbnail_id' ) ) {
			$thumb_id = ra_tour_thumbnail_id( $post_id );
		}
	}
	if ( ! $thumb_id && function_exists( 'ra_get_home_hero_image_id' ) ) {
		$thumb_id = ra_get_home_hero_image_id();
	}

	$image     = '';
	$image_w   = 0;
	$image_h   = 0;
	$image_alt = '';

	if ( $thumb_id ) {
		$img_data = wp_get_attachment_image_src( $thumb_id, 'ra-hero' );
		if ( is_array( $img_data ) && ! empty( $img_data[0] ) ) {
			$image     = (string) $img_data[0];
			$image_w   = (int) ( $img_data[1] ?? 0 );
			$image_h   = (int) ( $img_data[2] ?? 0 );
			$image_alt = (string) get_post_meta( $thumb_id, '_wp_attachment_image_alt', true );
		}
	}

	if ( '' !== $image ) {
		printf( '<meta property="og:image" content="%s">' . "\n", esc_url( $image ) );
		if ( $image_w > 0 && $image_h > 0 ) {
			printf( '<meta property="og:image:width" content="%d">' . "\n", $image_w );
			printf( '<meta property="og:image:height" content="%d">' . "\n", $image_h );
		}
		if ( '' !== $image_alt ) {
			printf( '<meta property="og:image:alt" content="%s">' . "\n", esc_attr( $image_alt ) );
		}
		echo '<meta name="twitter:card" content="summary_large_image">' . "\n";
		printf( '<meta name="twitter:image" content="%s">' . "\n", esc_url( $image ) );
	} else {
		echo '<meta name="twitter:card" content="summary">' . "\n";
	}

	printf( '<meta name="twitter:title" content="%s">' . "\n", esc_attr( $title ) );
	if ( '' !== $description ) {
		printf( '<meta name="twitter:description" content="%s">' . "\n", esc_attr( $description ) );
	}

	// Emit hreflang="x-default" pointing to the English international URL when Polylang is active.
	if ( ! is_404() && ! is_search() && function_exists( 'pll_the_languages' ) ) {
		$langs = pll_the_languages( array( 'raw' => 1 ) );
		if ( is_array( $langs ) ) {
			$x_default_url = '';
			if ( ! empty( $langs['en']['url'] ) && empty( $langs['en']['no_translation'] ) ) {
				$x_default_url = (string) $langs['en']['url'];
			} elseif ( ! empty( $langs['vi']['url'] ) ) {
				$x_default_url = (string) $langs['vi']['url'];
			}
			if ( '' !== $x_default_url ) {
				printf( '<link rel="alternate" href="%s" hreflang="x-default">' . "\n", esc_url( $x_default_url ) );
			}
		}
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
	$home  = ra_seo_home_url();

	$org = array(
		'@type'        => 'TravelAgency',
		'@id'          => home_url( '/#organization' ),
		'name'         => get_bloginfo( 'name' ),
		'legalName'    => 'Realistic Asia Co., Ltd',
		'url'          => $home,
		'description'  => ra_meta_description(),
		'foundingDate' => '2011',
		'email'        => 'request@realisticasia.com',
		'telephone'    => '+84-977-860-338',
		'address'      => array(
			'@type'           => 'PostalAddress',
			'streetAddress'   => '51 Galaxy 4, Galaxy To Huu, Ha Dong',
			'addressLocality' => 'Hanoi',
			'addressCountry'  => 'VN',
		),
		'areaServed'   => array( 'Vietnam', 'Thailand', 'Cambodia', 'Laos', 'Southeast Asia', 'Asia' ),
		'contactPoint' => array(
			array(
				'@type'             => 'ContactPoint',
				'telephone'         => '+84-977-860-338',
				'contactType'       => 'sales',
				'email'             => 'request@realisticasia.com',
				'availableLanguage' => array( 'English', 'Vietnamese' ),
			),
			array(
				'@type'             => 'ContactPoint',
				'telephone'         => '+1-800-956-6340',
				'contactType'       => 'customer support',
				'areaServed'        => array( 'US', 'CA' ),
				'contactOption'     => 'TollFree',
				'availableLanguage' => array( 'English' ),
			),
		),
		'sameAs'       => array(
			'https://www.travelife.info/index_new.php?menu=certifiedcompanies&lang=en',
			'https://www.responsibletravel.com/member/product.asp?member=9669',
			'https://www.xoprivate.com/realistic-asia/',
		),
	);

	$logo_id  = (int) get_theme_mod( 'custom_logo' );
	$logo_url = $logo_id ? wp_get_attachment_image_url( $logo_id, 'full' ) : ( RA_URI . '/assets/img/ra-mark-sand-sq.webp' );
	if ( is_string( $logo_url ) && '' !== $logo_url ) {
		$org['logo']  = $logo_url;
		$org['image'] = $logo_url;
	}

	$graph[] = $org;

	$graph[] = array(
		'@type'           => 'WebSite',
		'@id'             => home_url( '/#website' ),
		'url'             => $home,
		'name'            => get_bloginfo( 'name' ),
		'publisher'       => array( '@id' => home_url( '/#organization' ) ),
		'potentialAction' => array(
			'@type'       => 'SearchAction',
			'target'      => array(
				'@type'       => 'EntryPoint',
				'urlTemplate' => trailingslashit( $home ) . '?s={search_term_string}',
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
			'item'     => ra_seo_home_url(),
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
			$term_label = (string) $term->name;
			$base_slug  = isset( $term->slug ) ? (string) preg_replace( '/-(en|vi)$/', '', (string) $term->slug ) : '';
			if ( is_tax( 'ra_travel_style' ) && '' !== $base_slug ) {
				$term_label = ra_translate_style_name( $base_slug, $term_label );
			} elseif ( is_tax( 'ra_duration' ) && '' !== $base_slug ) {
				$term_label = ra_translate_duration_name( $base_slug, $term_label );
			} elseif ( is_tax( 'ra_traveller_type' ) && '' !== $base_slug ) {
				$term_label = ra_translate_traveller_name( $base_slug, $term_label );
			}
			$items[] = array(
				'@type'    => 'ListItem',
				'position' => 2,
				'name'     => $term_label,
			);
		}
	} elseif ( is_home() ) {
		$blog_id = (int) get_option( 'page_for_posts' );
		if ( $blog_id && function_exists( 'pll_get_post' ) ) {
			$translated_blog = pll_get_post( $blog_id, ra_current_lang() );
			if ( $translated_blog && 'publish' === get_post_status( (int) $translated_blog ) ) {
				$blog_id = (int) $translated_blog;
			}
		}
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
	static $demo_ids = null;

	if ( null === $demo_ids ) {
		global $wpdb;
		// Direct indexed postmeta lookup avoids heavy NOT EXISTS meta_query joins on every sitemap page.
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$demo_ids = array_map(
			'intval',
			(array) $wpdb->get_col(
				$wpdb->prepare(
					"SELECT post_id FROM {$wpdb->postmeta} WHERE meta_key = %s AND meta_value = %s",
					'ra_is_demo',
					'1'
				)
			)
		);
	}

	$excluded_ids = $demo_ids;

	if ( 'page' === $post_type ) {
		foreach ( array( 'book-now', 'account', 'checkout', 'login', 'register' ) as $slug ) {
			if ( function_exists( 'ra_find_page' ) ) {
				$found = ra_find_page( $slug );
				if ( $found ) {
					$excluded_ids[] = $found;
				}
			}
		}
	}

	if ( $excluded_ids ) {
		$existing             = isset( $args['post__not_in'] ) && is_array( $args['post__not_in'] ) ? $args['post__not_in'] : array();
		$args['post__not_in'] = array_values( array_unique( array_merge( $existing, $excluded_ids ) ) );
	}

	return $args;
}
add_filter( 'wp_sitemaps_posts_query_args', 'ra_sitemap_exclude_utility_posts', 10, 2 );
