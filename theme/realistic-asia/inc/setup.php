<?php
/**
 * Theme supports, menus, and image sizes.
 *
 * @package RealisticAsia
 */

declare( strict_types = 1 );

defined( 'ABSPATH' ) || exit;

/**
 * Register theme supports.
 */
function ra_setup(): void {
	load_theme_textdomain( 'realistic-asia', RA_DIR . '/languages' );

	add_theme_support( 'title-tag' );
	add_theme_support( 'post-thumbnails' );
	add_theme_support( 'automatic-feed-links' );
	add_theme_support( 'responsive-embeds' );
	add_theme_support(
		'custom-logo',
		array(
			'height'      => 80,
			'width'       => 280,
			'flex-height' => true,
			'flex-width'  => true,
		)
	);

	add_theme_support(
		'html5',
		array( 'search-form', 'gallery', 'caption', 'style', 'script', 'navigation-widgets' )
	);

	// The design system is light-only for v1.0; do not advertise a dark palette.
	add_theme_support( 'editor-styles' );

	register_nav_menus(
		array(
			'primary' => __( 'Điều hướng chính', 'realistic-asia' ),
			'footer'  => __( 'Chân trang', 'realistic-asia' ),
			'legal'   => __( 'Pháp lý', 'realistic-asia' ),
		)
	);

	/*
	 * Image sizes follow the card, portrait tile, and hero specifications in
	 * the design system. Cards and portraits are hard-cropped at Retina-ready
	 * dimensions so cover-fit grids never upscale low-res thumbnails; heroes
	 * stay soft-cropped so editorial photography is not decapitated.
	 */
	add_image_size( 'ra-card', 900, 600, true );
	add_image_size( 'ra-portrait', 600, 800, true );
	add_image_size( 'ra-hero', 2000, 1100, false );
	add_image_size( 'ra-thumb', 320, 220, true );
}
add_action( 'after_setup_theme', 'ra_setup' );

/**
 * Keep editorial travel photography sharp when WordPress generates JPEG crops.
 */
function ra_jpeg_quality(): int {
	return 86;
}
add_filter( 'jpeg_quality', 'ra_jpeg_quality' );

/**
 * Content width used by embeds and wide media.
 */
function ra_content_width(): void {
	$GLOBALS['content_width'] = 1280;
}
add_action( 'after_setup_theme', 'ra_content_width', 0 );

/**
 * Expose the theme image sizes in the media UI so editors can pick them.
 *
 * @param array<string,string> $sizes Existing selectable sizes.
 * @return array<string,string>
 */
function ra_selectable_image_sizes( array $sizes ): array {
	return array_merge(
		$sizes,
		array(
			'ra-card'     => __( 'Ảnh thẻ (900×600)', 'realistic-asia' ),
			'ra-portrait' => __( 'Ảnh dọc (600×800)', 'realistic-asia' ),
			'ra-hero'     => __( 'Ảnh hero (2000×1100)', 'realistic-asia' ),
		)
	);
}
add_filter( 'image_size_names_choose', 'ra_selectable_image_sizes' );

/**
 * Remove unused WordPress head bloat and scripts that add HTTP requests or
 * expose metadata without serving this custom theme.
 */
function ra_disable_emoji(): void {
	remove_action( 'wp_head', 'print_emoji_detection_script', 7 );
	remove_action( 'wp_print_styles', 'print_emoji_styles' );
	remove_action( 'admin_print_scripts', 'print_emoji_detection_script' );
	remove_action( 'admin_print_styles', 'print_emoji_styles' );
	remove_action( 'wp_head', 'wp_generator' );
	remove_action( 'wp_head', 'rsd_link' );
	remove_action( 'wp_head', 'wlwmanifest_link' );
	remove_action( 'wp_head', 'wp_shortlink_wp_head', 10 );
	remove_action( 'wp_head', 'wp_oembed_add_discovery_links' );
	remove_action( 'wp_head', 'rest_output_link_wp_head', 10 );
	remove_action( 'wp_head', 'feed_links_extra', 3 );
	remove_filter( 'the_content_feed', 'wp_staticize_emoji' );
	remove_filter( 'comment_text_rss', 'wp_staticize_emoji' );
	remove_filter( 'wp_mail', 'wp_staticize_emoji_for_email' );
}
add_action( 'init', 'ra_disable_emoji' );

/**
 * Drop the legacy wp-embed script on the front end.
 */
function ra_disable_embeds_script(): void {
	if ( ! is_admin() ) {
		wp_deregister_script( 'wp-embed' );
	}
}
add_action( 'wp_footer', 'ra_disable_embeds_script' );

/**
 * Remove unused WordPress.org DNS prefetch hint (`s.w.org`) on the front end.
 *
 * @param array<int,mixed> $urls          Resource hint URLs.
 * @param string           $relation_type Hint relation type.
 * @return array<int,mixed>
 */
function ra_strip_unused_resource_hints( array $urls, string $relation_type ): array {
	if ( 'dns-prefetch' !== $relation_type ) {
		return $urls;
	}

	return array_values(
		array_filter(
			$urls,
			static function ( $hint ): bool {
				$href = is_array( $hint ) ? (string) ( $hint['href'] ?? '' ) : (string) $hint;
				return false === strpos( $href, 's.w.org' );
			}
		)
	);
}
add_filter( 'wp_resource_hints', 'ra_strip_unused_resource_hints', 10, 2 );

/**
 * Security hardening: disable XML-RPC, remove pingback header, and add safe
 * MIME/referrer headers on frontend responses.
 */
add_filter( 'xmlrpc_enabled', '__return_false' );
add_filter(
	'wp_headers',
	static function ( array $headers ): array {
		unset( $headers['X-Pingback'] );
		if ( ! is_admin() ) {
			$headers['X-Content-Type-Options'] = 'nosniff';
			$headers['Referrer-Policy']        = 'strict-origin-when-cross-origin';
		}
		return $headers;
	}
);

/**
 * Automatically output modern WebP derivatives for newly uploaded JPEGs when
 * PHP GD / Imagick supports WebP, cutting payload 40–65% on VPS production.
 *
 * @param array<string,string> $formats Output MIME format map.
 * @return array<string,string>
 */
function ra_prefer_webp_uploads( array $formats ): array {
	if ( function_exists( 'imagewebp' ) || class_exists( 'Imagick' ) ) {
		$formats['image/jpeg'] = 'image/webp';
	}

	return $formats;
}
add_filter( 'image_editor_output_format', 'ra_prefer_webp_uploads' );

/**
 * Register lightweight Sales Email & GA4 Measurement ID settings in
 * Settings -> General so editors manage live sales routing & analytics from
 * wp-admin without extra plugins.
 */
function ra_register_site_settings(): void {
	register_setting(
		'general',
		'ra_sales_email',
		array(
			'type'              => 'string',
			'sanitize_callback' => static fn( $val ): string => sanitize_email( (string) $val ),
			'default'           => 'request@realisticasia.com',
		)
	);
	register_setting(
		'general',
		'ra_ga4_id',
		array(
			'type'              => 'string',
			'sanitize_callback' => static function ( $val ): string {
				$clean = strtoupper( trim( sanitize_text_field( (string) $val ) ) );
				return preg_match( '/^G-[A-Z0-9]{6,16}$/', $clean ) ? $clean : '';
			},
			'default'           => '',
		)
	);

	add_settings_field(
		'ra_sales_email',
		__( 'Email nhận yêu cầu tư vấn (Sales)', 'realistic-asia' ),
		static function (): void {
			$val = (string) get_option( 'ra_sales_email', 'request@realisticasia.com' );
			printf(
				'<input type="email" id="ra_sales_email" name="ra_sales_email" value="%s" class="regular-text" placeholder="request@realisticasia.com"><p class="description">%s</p>',
				esc_attr( $val ),
				esc_html__( 'Mọi biểu mẫu liên hệ và yêu cầu báo giá từ website sẽ gửi về địa chỉ này.', 'realistic-asia' )
			);
		},
		'general'
	);

	add_settings_field(
		'ra_ga4_id',
		__( 'Google Analytics 4 ID (GA4)', 'realistic-asia' ),
		static function (): void {
			$val = (string) get_option( 'ra_ga4_id', '' );
			printf(
				'<input type="text" id="ra_ga4_id" name="ra_ga4_id" value="%s" class="regular-text" placeholder="G-XXXXXXXXXX"><p class="description">%s</p>',
				esc_attr( $val ),
				esc_html__( 'Nhập mã đo lường GA4 để tự động theo dõi chuyển đổi gửi form, WhatsApp và Hotline.', 'realistic-asia' )
			);
		},
		'general'
	);
}
add_action( 'admin_init', 'ra_register_site_settings' );

/**
 * Emit async Google Analytics 4 tag on live production only when configured.
 */
function ra_output_ga4_tag(): void {
	if ( is_admin() || ( function_exists( 'ra_is_staging' ) && ra_is_staging() ) ) {
		return;
	}

	$ga4_id = trim( (string) get_option( 'ra_ga4_id', '' ) );
	if ( '' === $ga4_id || ! preg_match( '/^G-[A-Z0-9]{6,16}$/', $ga4_id ) ) {
		return;
	}

	printf(
		'<script async src="https://www.googletagmanager.com/gtag/js?id=%1$s"></script>' . "\n"
		. '<script>window.dataLayer=window.dataLayer||[];function gtag(){dataLayer.push(arguments);}gtag("js",new Date());gtag("config","%1$s");</script>' . "\n",
		esc_attr( $ga4_id )
	);
}
add_action( 'wp_head', 'ra_output_ga4_tag', 3 );
