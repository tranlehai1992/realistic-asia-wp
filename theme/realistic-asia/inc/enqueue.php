<?php
/**
 * Asset loading.
 *
 * Enqueues the compiled stylesheet (`assets/dist/main.css`), minified deferred
 * script (`assets/dist/theme.min.js`), and Google Fonts with preconnect + LCP
 * hero preload.
 *
 * @package RealisticAsia
 */

declare( strict_types = 1 );

defined( 'ABSPATH' ) || exit;

/**
 * Preload the primary self-hosted woff2 font subsets and the LCP hero image so
 * first paint renders immediately with zero third-party font requests.
 */
function ra_font_preconnect(): void {
	$preload_fonts = array(
		'be-vietnam-pro-400-normal-latin.woff2',
		'cormorant-garamond-500-normal-latin.woff2',
	);
	if ( is_front_page() ) {
		$preload_fonts[] = 'cormorant-garamond-500-italic-latin.woff2';
	}
	if ( 'vi' === ra_current_lang() ) {
		$preload_fonts[] = 'be-vietnam-pro-400-normal-vietnamese.woff2';
		$preload_fonts[] = 'cormorant-garamond-500-normal-vietnamese.woff2';
		if ( is_front_page() ) {
			$preload_fonts[] = 'cormorant-garamond-500-italic-vietnamese.woff2';
		}
	}
	foreach ( $preload_fonts as $font_file ) {
		printf(
			'<link rel="preload" as="font" type="font/woff2" href="%s" crossorigin>' . "\n",
			esc_url( RA_URI . '/assets/fonts/' . $font_file )
		);
	}

	$thumb_id   = 0;
	$image_size = 'ra-hero';
	if ( is_front_page() ) {
		$thumb_id = ra_get_home_hero_image_id();
	} elseif ( is_singular() ) {
		$post_id = (int) get_the_ID();
		if ( has_post_thumbnail( $post_id ) ) {
			$thumb_id = (int) get_post_thumbnail_id( $post_id );
		}
		if ( ! $thumb_id ) {
			$thumb_id = (int) get_post_meta( $post_id, 'ra_cover_image', true );
		}
		if ( ! $thumb_id && is_page_template( 'page-templates/brochures.php' ) ) {
			$b_covers = get_option( 'ra_brochure_covers', array() );
			if ( is_array( $b_covers ) && ! empty( $b_covers['collection'] ) ) {
				$thumb_id   = (int) $b_covers['collection'];
				$image_size = 'large';
			}
		}
		if ( ! $thumb_id && is_page_template( 'page-templates/hotels.php' ) ) {
			$h_col = get_option( 'ra_hotel_collages', array() );
			if ( is_array( $h_col ) && ! empty( $h_col['vn'][0] ) ) {
				$thumb_id   = (int) $h_col['vn'][0];
				$image_size = 'large';
			}
		}
	}

	if ( $thumb_id ) {
		$src    = wp_get_attachment_image_url( $thumb_id, $image_size );
		$srcset = wp_get_attachment_image_srcset( $thumb_id, $image_size );

		if ( is_string( $src ) && '' !== $src ) {
			printf(
				'<link rel="preload" as="image" href="%s"%s imagesizes="%s" fetchpriority="high">' . "\n",
				esc_url( $src ),
				is_string( $srcset ) && '' !== $srcset ? ' imagesrcset="' . esc_attr( $srcset ) . '"' : '',
				esc_attr( ra_hero_image_sizes() )
			);
		}
	}
}
add_action( 'wp_head', 'ra_font_preconnect', 1 );

/**
 * Enqueue front-end assets.
 */
function ra_enqueue_assets(): void {
	/*
	 * Dequeue core block-editor stylesheets on the front end. This custom theme
	 * owns all typography and layout in main.css and does not use block-theme
	 * layouts; removing wp-block-library, classic-theme-styles, and global-styles
	 * saves ~100 KB of unused CSS and eliminates extra render-blocking requests.
	 */
	wp_dequeue_style( 'wp-block-library' );
	wp_dequeue_style( 'wp-block-library-theme' );
	wp_dequeue_style( 'classic-theme-styles' );
	wp_dequeue_style( 'global-styles' );
	wp_dequeue_style( 'core-block-supports' );
	if ( ! is_user_logged_in() ) {
		wp_deregister_style( 'dashicons' );
	}

	/*
	 * Brand typefaces (Be Vietnam Pro 300–800 & Cormorant Garamond 400–700 +
	 * italic) are self-hosted in assets/fonts/*.woff2 and bundled via
	 * assets/src/scss/_fonts.scss inside main.css — eliminating external
	 * fonts.googleapis.com render-blocking requests for faster LCP.
	 */

	// Compiled stylesheet from `npm run build`.
	$css = RA_DIR . '/assets/dist/main.css';

	if ( file_exists( $css ) ) {
		wp_enqueue_style(
			'ra-main',
			RA_URI . '/assets/dist/main.css',
			array(),
			(string) filemtime( $css )
		);
	}

	$script_dist = RA_DIR . '/assets/dist/theme.min.js';
	$script_src  = RA_DIR . '/assets/src/js/theme.js';

	if ( file_exists( $script_dist ) ) {
		wp_enqueue_script(
			'ra-theme',
			RA_URI . '/assets/dist/theme.min.js',
			array(),
			(string) filemtime( $script_dist ),
			array(
				'in_footer' => true,
				'strategy'  => 'defer',
			)
		);
	} elseif ( file_exists( $script_src ) ) {
		wp_enqueue_script(
			'ra-theme',
			RA_URI . '/assets/src/js/theme.js',
			array(),
			(string) filemtime( $script_src ),
			array(
				'in_footer' => true,
				'strategy'  => 'defer',
			)
		);
	}
}
add_action( 'wp_enqueue_scripts', 'ra_enqueue_assets', 20 );

/**
 * Whether a post type has at least one registered repeatable group meta box.
 */
function ra_post_type_has_repeatable_groups( string $post_type ): bool {
	global $ra_repeatable_groups;

	if ( ! is_array( $ra_repeatable_groups ) || '' === $post_type ) {
		return false;
	}

	foreach ( $ra_repeatable_groups as $group ) {
		if ( in_array( $post_type, (array) ( $group['post_types'] ?? array() ), true ) ) {
			return true;
		}
	}

	return false;
}

/**
 * Load the admin styles and script for the repeatable group meta box, only on
 * post types that actually register repeatable groups.
 *
 * Avoids loading the full wp.media Backbone bundle on standard posts, pages,
 * and enquiry records.
 *
 * @param string|null $hook_suffix Current admin page.
 */
function ra_enqueue_admin_assets( $hook_suffix = '' ): void {
	$hook_suffix = (string) $hook_suffix;
	if ( ! in_array( $hook_suffix, array( 'post.php', 'post-new.php' ), true ) ) {
		return;
	}

	$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
	if ( $screen && ! ra_post_type_has_repeatable_groups( (string) $screen->post_type ) ) {
		return;
	}

	wp_enqueue_media();

	$admin_css = RA_DIR . '/assets/src/css/admin.css';
	$admin_js  = RA_DIR . '/assets/src/js/repeatable-group.js';

	wp_enqueue_style(
		'ra-admin',
		RA_URI . '/assets/src/css/admin.css',
		array(),
		file_exists( $admin_css ) ? (string) filemtime( $admin_css ) : RA_VERSION
	);

	wp_enqueue_script(
		'ra-repeatable-group',
		RA_URI . '/assets/src/js/repeatable-group.js',
		array(),
		file_exists( $admin_js ) ? (string) filemtime( $admin_js ) : RA_VERSION,
		true
	);

	wp_localize_script(
		'ra-repeatable-group',
		'raGroupStrings',
		array(
			'rowAdded'      => __( 'Đã thêm một mục.', 'realistic-asia' ),
			'rowRemoved'    => __( 'Đã xóa một mục.', 'realistic-asia' ),
			'rowMoved'      => __( 'Đã đổi thứ tự.', 'realistic-asia' ),
			'confirmRemove' => __( 'Xóa mục này?', 'realistic-asia' ),
			'selectImage'   => __( 'Chọn ảnh', 'realistic-asia' ),
			'useImage'      => __( 'Dùng ảnh này', 'realistic-asia' ),
			'untitledRow'   => __( '(chưa có tiêu đề)', 'realistic-asia' ),
		)
	);
}
add_action( 'admin_enqueue_scripts', 'ra_enqueue_admin_assets' );
