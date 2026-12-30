<?php
/**
 * Taxonomy registration.
 *
 * @package RealisticAsia
 */

declare( strict_types = 1 );

defined( 'ABSPATH' ) || exit;

/**
 * Taxonomy definitions.
 *
 * @return array<string,array<string,mixed>>
 */
function ra_taxonomy_definitions(): array {
	return array(
		'ra_travel_style'   => array(
			'singular'   => __( 'Phong cách du lịch', 'realistic-asia' ),
			'slug'       => 'phong-cach',
			'post_types' => array( 'ra_tour', 'ra_experience', 'post' ),
			'hierarchical' => true,
		),
		'ra_region'         => array(
			'singular'   => __( 'Khu vực', 'realistic-asia' ),
			'slug'       => 'khu-vuc',
			'post_types' => array( 'ra_destination', 'ra_city' ),
			'hierarchical' => true,
		),
		'ra_duration'       => array(
			'singular'   => __( 'Thời lượng', 'realistic-asia' ),
			'slug'       => 'thoi-luong',
			'post_types' => array( 'ra_tour' ),
			'hierarchical' => true,
		),
		'ra_traveller_type' => array(
			'singular'   => __( 'Kiểu du khách', 'realistic-asia' ),
			'slug'       => 'kieu-du-khach',
			'post_types' => array( 'ra_tour', 'ra_experience' ),
			'hierarchical' => true,
		),
		'ra_experience_theme' => array(
			'singular'   => __( 'Chủ đề trải nghiệm', 'realistic-asia' ),
			'slug'       => 'chu-de',
			'post_types' => array( 'ra_experience' ),
			'hierarchical' => true,
		),
	);
}

/**
 * Register every taxonomy.
 */
function ra_register_taxonomies(): void {
	foreach ( ra_taxonomy_definitions() as $taxonomy => $config ) {
		$singular = $config['singular'];

		register_taxonomy(
			$taxonomy,
			$config['post_types'],
			array(
				'labels'            => array(
					'name'          => $singular,
					'singular_name' => $singular,
					/* translators: %s: taxonomy singular name. */
					'search_items'  => sprintf( __( 'Tìm %s', 'realistic-asia' ), $singular ),
					/* translators: %s: taxonomy singular name. */
					'all_items'     => sprintf( __( 'Tất cả %s', 'realistic-asia' ), $singular ),
					/* translators: %s: taxonomy singular name. */
					'edit_item'     => sprintf( __( 'Chỉnh sửa %s', 'realistic-asia' ), $singular ),
					/* translators: %s: taxonomy singular name. */
					'add_new_item'  => sprintf( __( 'Thêm %s', 'realistic-asia' ), $singular ),
				),
				'hierarchical'      => $config['hierarchical'],
				'public'            => true,
				'show_admin_column' => true,
				'show_in_rest'      => true,
				'rewrite'           => array(
					'slug'       => $config['slug'],
					'with_front' => false,
				),
			)
		);
	}
}
add_action( 'init', 'ra_register_taxonomies' );
