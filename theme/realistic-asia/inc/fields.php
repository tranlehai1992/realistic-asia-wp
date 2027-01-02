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
				'group'    => array(
					'type'    => 'select',
					'label'   => __( 'Nhóm câu hỏi', 'realistic-asia' ),
					'options' => array(
						'traveller' => __( 'Dành cho du khách', 'realistic-asia' ),
						'partner'   => __( 'Dành cho đối tác lữ hành', 'realistic-asia' ),
					),
				),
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

	ra_register_repeatable_group(
		array(
			'key'        => 'ra_dest_stats',
			'title'      => __( 'Số liệu nổi bật điểm đến', 'realistic-asia' ),
			'post_types' => array( 'ra_destination' ),
			'label_key'  => 'label',
			'add_label'  => __( 'Thêm số liệu', 'realistic-asia' ),
			'fields'     => array(
				'num'   => array(
					'type'  => 'text',
					'label' => __( 'Con số', 'realistic-asia' ),
				),
				'label' => array(
					'type'  => 'text',
					'label' => __( 'Nhãn mô tả', 'realistic-asia' ),
				),
			),
		)
	);

	ra_register_repeatable_group(
		array(
			'key'        => 'ra_routes',
			'title'      => __( 'Tuyến hành trình gợi ý', 'realistic-asia' ),
			'post_types' => array( 'ra_destination' ),
			'label_key'  => 'title',
			'add_label'  => __( 'Thêm tuyến gợi ý', 'realistic-asia' ),
			'fields'     => array(
				'days'    => array(
					'type'  => 'text',
					'label' => __( 'Thời lượng (VD: 12 ngày)', 'realistic-asia' ),
				),
				'title'   => array(
					'type'  => 'text',
					'label' => __( 'Tên tuyến', 'realistic-asia' ),
				),
				'text'    => array(
					'type'  => 'textarea',
					'label' => __( 'Mô tả ngắn', 'realistic-asia' ),
				),
				'image'   => array(
					'type'  => 'image',
					'label' => __( 'Ảnh minh họa', 'realistic-asia' ),
				),
				'stops'   => array(
					'type'        => 'textarea',
					'label'       => __( 'Danh sách điểm dừng', 'realistic-asia' ),
					'description' => __( 'Mỗi điểm dừng một dòng', 'realistic-asia' ),
				),
				'tour_id' => array(
					'type'  => 'number',
					'label' => __( 'ID lịch trình mẫu liên kết', 'realistic-asia' ),
					'min'   => 0,
				),
			),
		)
	);

	ra_register_repeatable_group(
		array(
			'key'        => 'ra_hotels',
			'title'      => __( 'Khách sạn đối tác tiêu biểu', 'realistic-asia' ),
			'post_types' => array( 'ra_destination' ),
			'label_key'  => 'name',
			'add_label'  => __( 'Thêm khách sạn', 'realistic-asia' ),
			'fields'     => array(
				'region'         => array(
					'type'  => 'text',
					'label' => __( 'Khu vực (VD: The north)', 'realistic-asia' ),
				),
				'place'          => array(
					'type'  => 'text',
					'label' => __( 'Tỉnh / Thành phố (VD: Hanoi)', 'realistic-asia' ),
				),
				'name'           => array(
					'type'  => 'text',
					'label' => __( 'Tên khách sạn / du thuyền', 'realistic-asia' ),
				),
				'stars'          => array(
					'type'  => 'number',
					'label' => __( 'Hạng sao (3–5)', 'realistic-asia' ),
					'min'   => 1,
					'max'   => 5,
				),
				'location'       => array(
					'type'  => 'text',
					'label' => __( 'Địa điểm cụ thể', 'realistic-asia' ),
				),
				'rooms'          => array(
					'type'  => 'text',
					'label' => __( 'Quy mô phòng (VD: 50 bungalows)', 'realistic-asia' ),
				),
				'dining'         => array(
					'type'  => 'text',
					'label' => __( 'Ẩm thực', 'realistic-asia' ),
				),
				'intro'          => array(
					'type'  => 'textarea',
					'label' => __( 'Giới thiệu tổng quan', 'realistic-asia' ),
				),
				'special'        => array(
					'type'  => 'textarea',
					'label' => __( 'Điểm nổi bật (mỗi dòng 1 ý)', 'realistic-asia' ),
				),
				'sustainability' => array(
					'type'  => 'textarea',
					'label' => __( 'Tiêu chí bền vững (mỗi dòng 1 ý)', 'realistic-asia' ),
				),
				'perfect_for'    => array(
					'type'  => 'text',
					'label' => __( 'Phù hợp cho (cách nhau dấu phẩy)', 'realistic-asia' ),
				),
				'image'          => array(
					'type'  => 'image',
					'label' => __( 'Ảnh đại diện', 'realistic-asia' ),
				),
			),
		)
	);

	ra_register_repeatable_group(
		array(
			'key'        => 'ra_weather',
			'title'      => __( 'Bảng khí hậu theo tháng', 'realistic-asia' ),
			'post_types' => array( 'ra_destination' ),
			'label_key'  => 'region',
			'add_label'  => __( 'Thêm vùng khí hậu', 'realistic-asia' ),
			'fields'     => array(
				'region' => array(
					'type'  => 'text',
					'label' => __( 'Vùng (VD: Miền Bắc)', 'realistic-asia' ),
				),
				'months' => array(
					'type'        => 'text',
					'label'       => __( '12 mã thời tiết (T1–T12, cách nhau dấu phẩy)', 'realistic-asia' ),
					'description' => __( '1=Đẹp/không mưa, 2=Nắng nóng ẩm, 3=Nhiệt đới mưa nhẹ, 4=Mưa nhiều, 5=Bão/gió mùa, 6=Lạnh về đêm', 'realistic-asia' ),
				),
			),
		)
	);

	ra_register_repeatable_group(
		array(
			'key'        => 'ra_travel_guide',
			'title'      => __( 'Cẩm nang trước chuyến đi (theo chương)', 'realistic-asia' ),
			'post_types' => array( 'ra_destination' ),
			'label_key'  => 'title',
			'add_label'  => __( 'Thêm chương cẩm nang', 'realistic-asia' ),
			'fields'     => array(
				'title' => array(
					'type'  => 'text',
					'label' => __( 'Tên chương', 'realistic-asia' ),
				),
				'body'  => array(
					'type'  => 'wysiwyg',
					'label' => __( 'Nội dung chương', 'realistic-asia' ),
				),
			),
		)
	);

	ra_register_repeatable_group(
		array(
			'key'        => 'ra_dest_team',
			'title'      => __( 'Đội ngũ tư vấn điểm đến', 'realistic-asia' ),
			'post_types' => array( 'ra_destination' ),
			'label_key'  => 'name',
			'add_label'  => __( 'Thêm chuyên viên', 'realistic-asia' ),
			'fields'     => array(
				'name'      => array(
					'type'  => 'text',
					'label' => __( 'Họ tên', 'realistic-asia' ),
				),
				'role'      => array(
					'type'  => 'text',
					'label' => __( 'Chức danh', 'realistic-asia' ),
				),
				'image'     => array(
					'type'  => 'image',
					'label' => __( 'Ảnh chân dung', 'realistic-asia' ),
				),
				'video_url' => array(
					'type'  => 'url',
					'label' => __( 'Link video giới thiệu (tùy chọn)', 'realistic-asia' ),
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

			// Real source data: hotel lists per star rating, group size, age range & editorial facts.
			'ra_accommodation'  => $string,
			'ra_best_time'      => $string,
			'ra_activity_level' => $string,
			'ra_partner_love'   => array( 'type' => 'string', 'sanitize' => static fn( $value ) => sanitize_textarea_field( (string) $value ) ),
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
			'ra_source_id'       => $int,
			'ra_ideal_length'    => $string,
			'ra_gateways'        => $string,
			'ra_best_time_visit' => $string,
			'ra_timezone'        => $string,
			'ra_map_image'       => $int,
			'ra_overview_lead'   => array( 'type' => 'string', 'sanitize' => static fn( $value ) => sanitize_textarea_field( (string) $value ) ),
			'ra_overview_more'   => array( 'type' => 'string', 'sanitize' => static fn( $value ) => sanitize_textarea_field( (string) $value ) ),
			'ra_featured_cities' => $string,
			'ra_featured_tours'  => $string,
			'ra_climate_intro'   => array( 'type' => 'string', 'sanitize' => static fn( $value ) => sanitize_textarea_field( (string) $value ) ),
			'ra_tripadvisor_url' => array( 'type' => 'string', 'sanitize' => static fn( $value ) => esc_url_raw( (string) $value ) ),
		),
		'ra_experience' => array(
			'ra_location'       => $string,
			'ra_category_label' => $string,
		),
		'ra_project' => array(
			'ra_location'      => $string,
			'ra_impact_metric' => $string,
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
	foreach ( array( 'ra_itinerary', 'ra_highlights', 'ra_inclusions', 'ra_gallery', 'ra_faq', 'ra_dest_stats', 'ra_routes', 'ra_hotels', 'ra_weather', 'ra_travel_guide', 'ra_dest_team' ) as $group_key ) {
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

/**
 * Scalar meta box field schemas rendered in wp-admin so editors can manage
 * structured tour, destination, experience, project, and job facts without code.
 *
 * @return array<string,array{title:string,fields:array<string,array{label:string,type:string,placeholder?:string}>}>
 */
function ra_scalar_meta_box_schemas(): array {
	return array(
		'ra_tour'        => array(
			'title'  => __( 'Thông số hành trình', 'realistic-asia' ),
			'fields' => array(
				'ra_duration_days' => array(
					'label'       => __( 'Số ngày', 'realistic-asia' ),
					'type'        => 'number',
					'placeholder' => '14',
				),
				'ra_group_min'     => array(
					'label'       => __( 'Số khách tối thiểu', 'realistic-asia' ),
					'type'        => 'number',
					'placeholder' => '1',
				),
				'ra_group_max'     => array(
					'label'       => __( 'Số khách tối đa', 'realistic-asia' ),
					'type'        => 'number',
					'placeholder' => '15',
				),
				'ra_accommodation' => array(
					'label'       => __( 'Hạng lưu trú gợi ý', 'realistic-asia' ),
					'type'        => 'text',
					'placeholder' => __( '4–5 sao boutique & di sản', 'realistic-asia' ),
				),
				'ra_best_time' => array(
					'label'       => __( 'Thời điểm lý tưởng', 'realistic-asia' ),
					'type'        => 'text',
					'placeholder' => __( 'Tháng 11 đến tháng 4', 'realistic-asia' ),
				),
				'ra_activity_level' => array(
					'label'       => __( 'Mức độ vận động', 'realistic-asia' ),
					'type'        => 'text',
					'placeholder' => __( 'Nhẹ nhàng', 'realistic-asia' ),
				),
				'ra_partner_love' => array(
					'label'       => __( 'Vì sao đối tác ưa chuộng', 'realistic-asia' ),
					'type'        => 'textarea',
					'placeholder' => __( 'Mô tả ngắn lý do hành trình này dễ bán và dễ tùy chỉnh...', 'realistic-asia' ),
				),
			),
		),
		'ra_destination' => array(
			'title'  => __( 'Thông tin nhanh & bố cục điểm đến', 'realistic-asia' ),
			'fields' => array(
				'ra_ideal_length'    => array(
					'label'       => __( 'Thời lượng lý tưởng', 'realistic-asia' ),
					'type'        => 'text',
					'placeholder' => __( '10–16 ngày', 'realistic-asia' ),
				),
				'ra_gateways'        => array(
					'label'       => __( 'Cửa ngõ hàng không', 'realistic-asia' ),
					'type'        => 'text',
					'placeholder' => 'HAN · DAD · SGN',
				),
				'ra_best_time_visit' => array(
					'label'       => __( 'Thời điểm đẹp nhất', 'realistic-asia' ),
					'type'        => 'text',
					'placeholder' => __( 'Quanh năm', 'realistic-asia' ),
				),
				'ra_timezone'        => array(
					'label'       => __( 'Múi giờ', 'realistic-asia' ),
					'type'        => 'text',
					'placeholder' => 'GMT+7',
				),
				'ra_map_image'       => array(
					'label'       => __( 'ID ảnh bản đồ điểm đến', 'realistic-asia' ),
					'type'        => 'number',
					'placeholder' => '0',
				),
				'ra_overview_lead'   => array(
					'label'       => __( 'Đoạn giới thiệu mở đầu (Overview)', 'realistic-asia' ),
					'type'        => 'textarea',
					'placeholder' => __( 'Đoạn dẫn gọn hiển thị đầu mục Tổng quan...', 'realistic-asia' ),
				),
				'ra_overview_more'   => array(
					'label'       => __( 'Nội dung mở rộng (khi bấm Xem thêm)', 'realistic-asia' ),
					'type'        => 'textarea',
					'placeholder' => __( 'Các đoạn mô tả chi tiết theo từng vùng...', 'realistic-asia' ),
				),
				'ra_featured_cities' => array(
					'label'       => __( 'Slug 8 địa danh nổi bật (cách nhau dấu phẩy)', 'realistic-asia' ),
					'type'        => 'text',
					'placeholder' => 'ha-noi,vinh-ha-long,sa-pa,hue,hoi-an,thanh-pho-ho-chi-minh,dong-bang-song-cuu-long,phu-quoc',
				),
				'ra_featured_tours'  => array(
					'label'       => __( 'ID lịch trình ghim đầu (cách nhau dấu phẩy)', 'realistic-asia' ),
					'type'        => 'text',
					'placeholder' => '',
				),
				'ra_climate_intro'   => array(
					'label'       => __( 'Mô tả khí hậu (When to go)', 'realistic-asia' ),
					'type'        => 'textarea',
					'placeholder' => '',
				),
				'ra_tripadvisor_url' => array(
					'label'       => __( 'Link đánh giá Tripadvisor', 'realistic-asia' ),
					'type'        => 'text',
					'placeholder' => 'https://www.tripadvisor.com/...',
				),
			),
		),
		'ra_experience'  => array(
			'title'  => __( 'Thông tin trải nghiệm', 'realistic-asia' ),
			'fields' => array(
				'ra_location'       => array(
					'label'       => __( 'Địa điểm', 'realistic-asia' ),
					'type'        => 'text',
					'placeholder' => 'Ba Vì, Hà Nội',
				),
				'ra_category_label' => array(
					'label'       => __( 'Chủ đề trải nghiệm', 'realistic-asia' ),
					'type'        => 'text',
					'placeholder' => __( 'Ẩm thực & Đời sống làng quê', 'realistic-asia' ),
				),
			),
		),
		'ra_project'     => array(
			'title'  => __( 'Thông tin dự án cộng đồng', 'realistic-asia' ),
			'fields' => array(
				'ra_location'      => array(
					'label'       => __( 'Địa điểm triển khai', 'realistic-asia' ),
					'type'        => 'text',
					'placeholder' => 'Hà Nội / Sapa / Vịnh Hạ Long',
				),
				'ra_impact_metric' => array(
					'label'       => __( 'Chỉ số tác động', 'realistic-asia' ),
					'type'        => 'text',
					'placeholder' => __( '300+ học sinh hưởng lợi mỗi năm', 'realistic-asia' ),
				),
			),
		),
		'ra_job'         => array(
			'title'  => __( 'Thông tin vị trí tuyển dụng', 'realistic-asia' ),
			'fields' => array(
				'ra_location'     => array(
					'label'       => __( 'Địa điểm làm việc', 'realistic-asia' ),
					'type'        => 'text',
					'placeholder' => 'Hà Nội',
				),
				'ra_department'   => array(
					'label'       => __( 'Phòng ban', 'realistic-asia' ),
					'type'        => 'text',
					'placeholder' => __( 'Điều hành / Tư vấn hành trình', 'realistic-asia' ),
				),
				'ra_closing_date' => array(
					'label'       => __( 'Hạn nộp hồ sơ', 'realistic-asia' ),
					'type'        => 'text',
					'placeholder' => '2026-12-31',
				),
			),
		),
	);
}

/**
 * Register wp-admin scalar meta boxes for structured CPT fields.
 */
function ra_add_scalar_meta_boxes(): void {
	foreach ( ra_scalar_meta_box_schemas() as $post_type => $schema ) {
		add_meta_box(
			'ra-scalar-' . $post_type,
			$schema['title'],
			'ra_render_scalar_meta_box',
			$post_type,
			'normal',
			'high',
			array( 'post_type' => $post_type )
		);
	}
}
add_action( 'add_meta_boxes', 'ra_add_scalar_meta_boxes' );

/**
 * Render the scalar fields meta box in wp-admin.
 *
 * @param WP_Post             $post     Current post object.
 * @param array<string,mixed> $meta_box Meta box configuration.
 */
function ra_render_scalar_meta_box( WP_Post $post, array $meta_box ): void {
	$post_type = (string) ( $meta_box['args']['post_type'] ?? $post->post_type );
	$schemas   = ra_scalar_meta_box_schemas();
	$schema    = $schemas[ $post_type ] ?? null;

	if ( ! $schema ) {
		return;
	}

	wp_nonce_field( 'ra_save_scalar_' . $post_type, 'ra_scalar_nonce' );

	echo '<table class="form-table" role="presentation"><tbody>';
	foreach ( $schema['fields'] as $key => $field ) {
		$value       = (string) get_post_meta( $post->ID, $key, true );
		$input_type  = 'number' === $field['type'] ? 'number' : 'text';
		$placeholder = $field['placeholder'] ?? '';
		$input_id    = 'ra-field-' . $key;

		echo '<tr>';
		printf(
			'<th scope="row"><label for="%s">%s</label></th>',
			esc_attr( $input_id ),
			esc_html( $field['label'] )
		);
		if ( 'textarea' === $field['type'] ) {
			printf(
				'<td><textarea id="%s" name="%s" rows="3" placeholder="%s" class="large-text">%s</textarea></td>',
				esc_attr( $input_id ),
				esc_attr( $key ),
				esc_attr( $placeholder ),
				esc_textarea( $value )
			);
		} else {
			printf(
				'<td><input id="%s" name="%s" type="%s" value="%s" placeholder="%s" class="regular-text"%s></td>',
				esc_attr( $input_id ),
				esc_attr( $key ),
				esc_attr( $input_type ),
				esc_attr( $value ),
				esc_attr( $placeholder ),
				'number' === $input_type ? ' min="0" step="1"' : ''
			);
		}
		echo '</tr>';
	}
	echo '</tbody></table>';
}

/**
 * Persist scalar meta box fields on post save.
 *
 * @param int $post_id Saved post ID.
 */
function ra_save_scalar_meta_box( int $post_id ): void {
	if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
		return;
	}
	if ( wp_is_post_revision( $post_id ) || ! current_user_can( 'edit_post', $post_id ) ) {
		return;
	}

	$post_type = (string) get_post_type( $post_id );
	$schemas   = ra_scalar_meta_box_schemas();
	if ( ! isset( $schemas[ $post_type ] ) ) {
		return;
	}

	$nonce = isset( $_POST['ra_scalar_nonce'] ) ? sanitize_text_field( (string) wp_unslash( $_POST['ra_scalar_nonce'] ) ) : '';
	if ( ! wp_verify_nonce( $nonce, 'ra_save_scalar_' . $post_type ) ) {
		return;
	}

	foreach ( $schemas[ $post_type ]['fields'] as $key => $field ) {
		if ( ! isset( $_POST[ $key ] ) ) {
			continue;
		}
		$raw = trim( (string) wp_unslash( $_POST[ $key ] ) );
		if ( '' === $raw ) {
			delete_post_meta( $post_id, $key );
			continue;
		}
		if ( 'number' === $field['type'] ) {
			update_post_meta( $post_id, $key, absint( $raw ) );
		} elseif ( 'textarea' === $field['type'] ) {
			update_post_meta( $post_id, $key, sanitize_textarea_field( $raw ) );
		} else {
			update_post_meta( $post_id, $key, sanitize_text_field( $raw ) );
		}
	}
}
add_action( 'save_post', 'ra_save_scalar_meta_box' );
