<?php
/**
 * Custom post type registration.
 *
 * Centralised per AGENTS.md. Every type here maps to a URL family in
 * docs/site-inventory/implementation-scope.md.
 *
 * @package RealisticAsia
 */

declare( strict_types = 1 );

defined( 'ABSPATH' ) || exit;

/**
 * Post type definitions.
 *
 * Slugs are the Vietnamese-facing URL segments. English lives under /en/ via
 * Polylang; see the 2026-09-02 language decision in docs/decisions.md.
 *
 * @return array<string,array<string,mixed>>
 */
function ra_post_type_definitions(): array {
	return array(
		'ra_tour'        => array(
			'singular'  => __( 'Hành trình', 'realistic-asia' ),
			'plural'    => __( 'Hành trình', 'realistic-asia' ),
			'slug'      => 'hanh-trinh',
			'menu_icon' => 'dashicons-palmtree',
			'supports'  => array( 'title', 'editor', 'excerpt', 'thumbnail', 'revisions', 'page-attributes' ),
			'has_archive' => true,
		),
		'ra_destination' => array(
			'singular'  => __( 'Điểm đến', 'realistic-asia' ),
			'plural'    => __( 'Điểm đến', 'realistic-asia' ),
			'slug'      => 'diem-den',
			'menu_icon' => 'dashicons-location-alt',
			'supports'  => array( 'title', 'editor', 'excerpt', 'thumbnail', 'revisions', 'page-attributes' ),
			'has_archive' => true,
		),
		// 175 URLs. Absent from the original content model; added 2026-09-02.
		'ra_city'        => array(
			'singular'  => __( 'Thành phố', 'realistic-asia' ),
			'plural'    => __( 'Thành phố', 'realistic-asia' ),
			'slug'      => 'thanh-pho',
			'menu_icon' => 'dashicons-building',
			'supports'  => array( 'title', 'editor', 'excerpt', 'thumbnail', 'revisions' ),
			'has_archive' => false,
		),
		'ra_experience'  => array(
			'singular'  => __( 'Trải nghiệm', 'realistic-asia' ),
			'plural'    => __( 'Trải nghiệm', 'realistic-asia' ),
			'slug'      => 'trai-nghiem',
			'menu_icon' => 'dashicons-star-filled',
			'supports'  => array( 'title', 'editor', 'excerpt', 'thumbnail', 'revisions' ),
			'has_archive' => true,
		),
		'ra_review'      => array(
			'singular'  => __( 'Đánh giá', 'realistic-asia' ),
			'plural'    => __( 'Đánh giá', 'realistic-asia' ),
			'slug'      => 'danh-gia',
			'menu_icon' => 'dashicons-format-quote',
			'supports'  => array( 'title', 'editor', 'revisions' ),
			'has_archive' => false,
			'public'      => false,
			'show_ui'     => true,
		),
		'ra_project'     => array(
			'singular'  => __( 'Dự án cộng đồng', 'realistic-asia' ),
			'plural'    => __( 'Dự án cộng đồng', 'realistic-asia' ),
			'slug'      => 'du-an-cong-dong',
			'menu_icon' => 'dashicons-heart',
			'supports'  => array( 'title', 'editor', 'excerpt', 'thumbnail', 'revisions' ),
			'has_archive' => true,
		),
		// 8 URLs. Added 2026-09-02 alongside City.
		'ra_job'         => array(
			'singular'  => __( 'Tuyển dụng', 'realistic-asia' ),
			'plural'    => __( 'Tuyển dụng', 'realistic-asia' ),
			'slug'      => 'tuyen-dung',
			'menu_icon' => 'dashicons-groups',
			'supports'  => array( 'title', 'editor', 'revisions' ),
			'has_archive' => true,
		),
	);
}

/**
 * Register every custom post type.
 */
function ra_register_post_types(): void {
	foreach ( ra_post_type_definitions() as $post_type => $config ) {
		$singular = $config['singular'];
		$plural   = $config['plural'];

		$labels = array(
			'name'               => $plural,
			'singular_name'      => $singular,
			'menu_name'          => $plural,
			/* translators: %s: post type singular name. */
			'add_new_item'       => sprintf( __( 'Thêm %s mới', 'realistic-asia' ), $singular ),
			/* translators: %s: post type singular name. */
			'edit_item'          => sprintf( __( 'Chỉnh sửa %s', 'realistic-asia' ), $singular ),
			/* translators: %s: post type singular name. */
			'new_item'           => sprintf( __( '%s mới', 'realistic-asia' ), $singular ),
			/* translators: %s: post type singular name. */
			'view_item'          => sprintf( __( 'Xem %s', 'realistic-asia' ), $singular ),
			/* translators: %s: post type plural name. */
			'search_items'       => sprintf( __( 'Tìm %s', 'realistic-asia' ), $plural ),
			/* translators: %s: post type plural name. */
			'not_found'          => sprintf( __( 'Không tìm thấy %s', 'realistic-asia' ), $plural ),
			'all_items'          => $plural,
		);

		register_post_type(
			$post_type,
			array(
				'labels'       => $labels,
				'public'       => $config['public'] ?? true,
				'show_ui'      => $config['show_ui'] ?? true,
				'show_in_rest' => true, // Required by the Track G import.
				'has_archive'  => $config['has_archive'] ?? false,
				'rewrite'      => array(
					'slug'       => $config['slug'],
					'with_front' => false,
				),
				'menu_icon'    => $config['menu_icon'],
				'supports'     => $config['supports'],
				'hierarchical' => false,
			)
		);
	}
}
add_action( 'init', 'ra_register_post_types' );

/**
 * Add duration and itinerary summary columns to the Tour admin list.
 *
 * @param array<string,string> $columns Existing columns.
 * @return array<string,string>
 */
function ra_tour_admin_columns( array $columns ): array {
	$updated = array();
	foreach ( $columns as $key => $label ) {
		$updated[ $key ] = $label;
		if ( 'title' === $key ) {
			$updated['ra_duration_days'] = __( 'Số ngày', 'realistic-asia' );
		}
	}

	return $updated;
}
add_filter( 'manage_ra_tour_posts_columns', 'ra_tour_admin_columns' );

/**
 * Render the custom Tour admin column.
 *
 * @param string $column  Column key.
 * @param int    $post_id Post ID.
 */
function ra_tour_admin_column_content( string $column, int $post_id ): void {
	if ( 'ra_duration_days' !== $column ) {
		return;
	}

	$days = (int) get_post_meta( $post_id, 'ra_duration_days', true );
	if ( $days > 0 ) {
		printf(
			/* translators: %d: number of days. */
			esc_html( _n( '%d ngày', '%d ngày', $days, 'realistic-asia' ) ),
			$days
		);
	} else {
		echo '—';
	}
}
add_action( 'manage_ra_tour_posts_custom_column', 'ra_tour_admin_column_content', 10, 2 );
