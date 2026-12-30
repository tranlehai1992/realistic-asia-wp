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
	 * Image sizes follow the card and hero specifications in the design system.
	 * Crops are hard-cropped so cards keep a consistent grid rhythm; heroes are
	 * soft so editorial photography is not decapitated.
	 */
	add_image_size( 'ra-card', 720, 480, true );
	add_image_size( 'ra-card-wide', 1080, 608, true );
	add_image_size( 'ra-hero', 2000, 1100, false );
	add_image_size( 'ra-thumb', 320, 220, true );
}
add_action( 'after_setup_theme', 'ra_setup' );

/**
 * Content width used by embeds and wide media.
 */
function ra_content_width(): void {
	$GLOBALS['content_width'] = 1180;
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
			'ra-card' => __( 'Ảnh thẻ (720×480)', 'realistic-asia' ),
			'ra-hero' => __( 'Ảnh hero (2000×1100)', 'realistic-asia' ),
		)
	);
}
add_filter( 'image_size_names_choose', 'ra_selectable_image_sizes' );

/**
 * Remove the emoji script. It costs a request and this theme does not use it.
 */
function ra_disable_emoji(): void {
	remove_action( 'wp_head', 'print_emoji_detection_script', 7 );
	remove_action( 'wp_print_styles', 'print_emoji_styles' );
}
add_action( 'init', 'ra_disable_emoji' );
