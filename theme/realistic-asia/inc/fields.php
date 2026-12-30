<?php
/**
 * Field definitions.
 *
 * All custom fields are declared here. Templates read fields; they never
 * define them. This file replaces what an ACF export would have provided.
 *
 * @package RealisticAsia
 */

declare( strict_types = 1 );

defined( 'ABSPATH' ) || exit;

/**
 * Register the repeatable groups.
 *
 * Every one of these reuses the single meta box implementation in
 * inc/meta-boxes/repeatable-group.php.
 */
function ra_register_field_groups(): void {
	// Day-by-day itinerary. The largest structure in the content model:
	// 234 tours averaging six or more days each.
	ra_register_repeatable_group(
		array(
			'key'        => 'ra_itinerary',
			'title'      => __( 'Hành trình theo ngày', 'realistic-asia' ),
			'post_types' => array( 'ra_tour' ),
			'label_key'  => 'title',
			'add_label'  => __( 'Thêm ngày', 'realistic-asia' ),
			'fields'     => array(
				'day_from'    => array(
					'type'  => 'number',
					'label' => __( 'Từ ngày', 'realistic-asia' ),
					'min'   => 1,
				),
				'day_to'      => array(
					'type'  => 'number',
					'label' => __( 'Đến ngày', 'realistic-asia' ),
					'min'   => 1,
				),
				'title'       => array(
					'type'  => 'text',
					'label' => __( 'Tiêu đề ngày', 'realistic-asia' ),
				),
				'description' => array(
					'type'  => 'wysiwyg',
					'label' => __( 'Mô tả', 'realistic-asia' ),
				),
				'image'       => array(
					'type'  => 'image',
					'label' => __( 'Ảnh', 'realistic-asia' ),
				),
				'meals'       => array(
					'type'        => 'text',
					'label'       => __( 'Bữa ăn', 'realistic-asia' ),
					'description' => __( 'Ví dụ: Sáng, Trưa', 'realistic-asia' ),
				),
				'accommodation' => array(
					'type'  => 'text',
					'label' => __( 'Nơi nghỉ', 'realistic-asia' ),
				),
			),
		)
	);

	ra_register_repeatable_group(
		array(
			'key'        => 'ra_highlights',
			'title'      => __( 'Điểm nhấn', 'realistic-asia' ),
			'post_types' => array( 'ra_tour', 'ra_destination', 'ra_city', 'ra_experience' ),
			'label_key'  => 'title',
			'add_label'  => __( 'Thêm điểm nhấn', 'realistic-asia' ),
			'fields'     => array(
				'title' => array(
					'type'  => 'text',
					'label' => __( 'Tiêu đề', 'realistic-asia' ),
				),
				'text'  => array(
					'type'  => 'textarea',
					'label' => __( 'Mô tả ngắn', 'realistic-asia' ),
				),
			),
		)
	);

	ra_register_repeatable_group(
		array(
			'key'        => 'ra_inclusions',
			'title'      => __( 'Bao gồm và không bao gồm', 'realistic-asia' ),
			'post_types' => array( 'ra_tour' ),
			'label_key'  => 'text',
			'add_label'  => __( 'Thêm mục', 'realistic-asia' ),
			'fields'     => array(
				'kind' => array(
					'type'    => 'select',
					'label'   => __( 'Loại', 'realistic-asia' ),
					'options' => array(
						'bao-gom'       => __( 'Bao gồm', 'realistic-asia' ),
						'khong-bao-gom' => __( 'Không bao gồm', 'realistic-asia' ),
					),
				),
				'text' => array(
					'type'  => 'text',
					'label' => __( 'Nội dung', 'realistic-asia' ),
				),
			),
		)
	);

	ra_register_repeatable_group(
		array(
			'key'        => 'ra_gallery',
			'title'      => __( 'Thư viện ảnh', 'realistic-asia' ),
			'post_types' => array( 'ra_tour', 'ra_destination', 'ra_city', 'ra_experience', 'ra_project' ),
			'label_key'  => 'caption',
			'add_label'  => __( 'Thêm ảnh', 'realistic-asia' ),
			'fields'     => array(
				'image'   => array(
					'type'  => 'image',
					'label' => __( 'Ảnh', 'realistic-asia' ),
				),
				'caption' => array(
					'type'  => 'text',
					'label' => __( 'Chú thích', 'realistic-asia' ),
				),
				'credit'  => array(
					'type'  => 'text',
					'label' => __( 'Nguồn ảnh', 'realistic-asia' ),
				),
			),
		)
	);

	ra_register_repeatable_group(
		array(
			'key'        => 'ra_faq',
			'title'      => __( 'Câu hỏi thường gặp', 'realistic-asia' ),
			'post_types' => array( 'ra_tour', 'ra_destination', 'ra_city' ),
			'label_key'  => 'question',
			'add_label'  => __( 'Thêm câu hỏi', 'realistic-asia' ),
			'fields'     => array(
				'question' => array(
					'type'  => 'text',
					'label' => __( 'Câu hỏi', 'realistic-asia' ),
				),
				'answer'   => array(
					'type'  => 'wysiwyg',
					'label' => __( 'Trả lời', 'realistic-asia' ),
				),
			),
		)
	);
}
add_action( 'init', 'ra_register_field_groups' );

/**
 * Scalar post meta, registered with a schema so the Track G import can write
 * through the REST API.
 *
 * @return array<string,array<string,array<string,mixed>>>
 */
function ra_scalar_meta_definitions(): array {
	/*
	 * WordPress passes four arguments to a sanitize_callback. Bare floatval and
	 * absint accept one and throw ArgumentCountError under PHP 8, so each is
	 * wrapped rather than referenced by name.
	 */
	$string = array( 'type' => 'string', 'sanitize' => static fn( $value ) => sanitize_text_field( (string) $value ) );
	$number = array( 'type' => 'number', 'sanitize' => static fn( $value ) => (float) $value );
	$int    = array( 'type' => 'integer', 'sanitize' => static fn( $value ) => absint( $value ) );

	return array(
		'ra_tour' => array(
			'ra_duration_days'  => $int,
			'ra_source_id'      => $int,
			'ra_start_city_id'  => $int,
			'ra_end_city_id'    => $int,
			'ra_review_count'   => $int,
			'ra_review_average' => $number,

			// Real source data: hotel lists per star rating, group size, age range.
			'ra_accommodation'  => $string,
			'ra_group_min'      => $int,
			'ra_group_max'      => $int,
			'ra_age_min'        => $int,
			'ra_age_max'        => $int,

			/*
			 * Commercial fields. Registered from v1.0 but never rendered.
			 *
			 * v2.0 is a deposit-to-reserve booking flow; adding these later to
			 * 234 populated records would be a data migration. See the
			 * 2026-09-02 version plan in docs/decisions.md.
			 */
			'ra_price'          => $number,
			'ra_sale_price'     => $number,
			'ra_currency'       => $string,
			'ra_price_type'     => $string,
			'ra_deposit_amount' => $number,
		),
		'ra_city' => array(
			'ra_source_id' => $int,
			'ra_latitude'  => $string,
			'ra_longitude' => $string,
			'ra_country'   => $string,
		),
		'ra_destination' => array(
			'ra_source_id'        => $int,
			'ra_best_time_visit'  => $string,
		),
		'ra_review' => array(
			'ra_reviewer_name' => $string,
			'ra_rating'        => $number,
			'ra_source_name'   => $string,
			'ra_source_url'    => $string,
		),
		'ra_job' => array(
			'ra_source_id'    => $int,
			'ra_location'     => $string,
			'ra_department'   => $string,
			'ra_closing_date' => $string,
		),
		'post' => array(
			'ra_source_id' => $int,
		),
	);
}

/**
 * Register scalar meta for every post type.
 */
function ra_register_scalar_meta(): void {
	foreach ( ra_scalar_meta_definitions() as $post_type => $fields ) {
		foreach ( $fields as $meta_key => $config ) {
			register_post_meta(
				$post_type,
				$meta_key,
				array(
					'type'              => $config['type'],
					'single'            => true,
					'show_in_rest'      => true,
					'sanitize_callback' => $config['sanitize'],
					'auth_callback'     => static function () {
						return current_user_can( 'edit_posts' );
					},
				)
			);
		}
	}

	// Repeatable groups are arrays; keep them out of REST to avoid a schema
	// mismatch. The importer writes them with update_post_meta directly.
	foreach ( array( 'ra_itinerary', 'ra_highlights', 'ra_inclusions', 'ra_gallery', 'ra_faq' ) as $group_key ) {
		register_post_meta(
			'',
			$group_key,
			array(
				'type'         => 'array',
				'single'       => true,
				'show_in_rest' => false,
			)
		);
	}
}
add_action( 'init', 'ra_register_scalar_meta' );
