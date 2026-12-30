<?php
/**
 * Asset loading.
 *
 * Reads the Vite manifest when a build exists, and falls back to the raw
 * sources so the theme still renders before the pipeline is set up.
 *
 * @package RealisticAsia
 */

declare( strict_types = 1 );

defined( 'ABSPATH' ) || exit;

/**
 * Preconnect to the font hosts so the request starts early.
 */
function ra_font_preconnect(): void {
	echo '<link rel="preconnect" href="https://fonts.googleapis.com">' . "\n";
	echo '<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>' . "\n";
}
add_action( 'wp_head', 'ra_font_preconnect', 1 );

/**
 * Enqueue front-end assets.
 */
function ra_enqueue_assets(): void {
	/*
	 * Brand typefaces. DESIGN.md specifies these, but nothing was loading them:
	 * on a machine with the fonts installed the site looked correct, and on a
	 * phone it fell back to Times New Roman.
	 *
	 * Combined into a single CSS2 request to avoid a second render-blocking
	 * stylesheet round-trip on first paint.
	 *
	 * Enqueued rather than printed as raw link tags, because esc_url turns the
	 * ampersand into &#038; and Google Fonts then drops everything after it.
	 */
	wp_enqueue_style(
		'ra-fonts',
		'https://fonts.googleapis.com/css2?family=Be+Vietnam+Pro:ital,wght@0,400;0,600;0,700;1,400&family=Noto+Serif:ital,wght@0,400;0,700;1,400&display=swap',
		array(),
		null
	);

	$manifest_path = RA_DIR . '/assets/dist/.vite/manifest.json';

	if ( file_exists( $manifest_path ) ) {
		$manifest = json_decode( (string) file_get_contents( $manifest_path ), true );

		if ( is_array( $manifest ) ) {
			ra_enqueue_from_manifest( $manifest );
			return;
		}
	}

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
add_action( 'wp_enqueue_scripts', 'ra_enqueue_assets' );

/**
 * Enqueue hashed assets from a Vite manifest.
 *
 * @param array<string,mixed> $manifest Decoded manifest.
 */
function ra_enqueue_from_manifest( array $manifest ): void {
	$entry = $manifest['assets/src/js/main.js'] ?? null;

	if ( ! is_array( $entry ) ) {
		return;
	}

	foreach ( (array) ( $entry['css'] ?? array() ) as $index => $css ) {
		wp_enqueue_style(
			'ra-style-' . $index,
			RA_URI . '/assets/dist/' . $css,
			array(),
			RA_VERSION
		);
	}

	if ( ! empty( $entry['file'] ) ) {
		wp_enqueue_script(
			'ra-main',
			RA_URI . '/assets/dist/' . $entry['file'],
			array(),
			RA_VERSION,
			true
		);
	}
}

/**
 * Load the admin styles and script for the repeatable group meta box.
 *
 * @param string $hook_suffix Current admin page.
 */
function ra_enqueue_admin_assets( string $hook_suffix ): void {
	if ( ! in_array( $hook_suffix, array( 'post.php', 'post-new.php' ), true ) ) {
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
