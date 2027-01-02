<?php
/**
 * Template Name: Khách sạn chọn lọc (Hotel Collection)
 *
 * Upgraded 1-to-1 with realisticasia.com/hotels and realisticasia.com/hotels/:country:
 * - Default Hub View (`/khach-san/` & `/en/hotels/`):
 *   1. Centered editorial header ("Where your clients will stay") + 3-stat strip
 *      (96 Hotels & Stays | 4 Countries | 24-48 h Tailored Proposal)
 *   2. 2x2 Country Bento Collage Grid (Vietnam 34, Thailand 18, Cambodia 22, Laos 22)
 *      with 3-photo bento collage (1 large left + 2 stacked right), country name,
 *      dot-separated sub-regions, large editorial count, and centered photo credit.
 *   3. Deep Forest closing CTA band ("Planning a multi-country trip?") with
 *      "Request a proposal" + mailto:request@realisticasia.com.
 * - Country Catalogue View (`?quoc-gia=viet-nam` / `?country=vietnam`):
 *   1. Breadcrumb + centered editorial header + country lede + 3-stat strip
 *   2. Sticky Region tabs + "Ideal for" audience filter
 *   3. Region-grouped 3-column hotel cards with stars, place, 1-line highlight, rooms
 *   4. Accessible Slide-Over Hotel Detail Drawer (`#ra-hotel-drawer`) with Prev/Next
 *   5. "More to plan" cross-link strip + Deep Forest CTA ("Have a hotel in mind?")
 *
 * @package RealisticAsia
 */

declare( strict_types = 1 );

get_header();

while ( have_posts() ) :
	the_post();

	$ra_lang       = ra_current_lang();
	$ra_contact    = ra_get_page_url( 'lien-he', '/lien-he/' );
	$ra_hotels_url = (string) get_permalink();
	$ra_collages   = get_option( 'ra_hotel_collages', array() );
	if ( ! is_array( $ra_collages ) ) {
		$ra_collages = array();
	}

	$ra_dests_q = new WP_Query(
		array(
			'post_type'              => 'ra_destination',
			'post_status'            => 'publish',
			'posts_per_page'         => 20,
			'lang'                   => $ra_lang,
			'no_found_rows'          => true,
			'update_post_term_cache' => false,
		)
	);
	$ra_core    = ra_split_core_destinations( $ra_dests_q->posts )['core'];

	// Country metadata matching realisticasia.com/hotels 1-to-1.
	$ra_country_meta = array(
		'viet-nam'  => array(
			'code'        => 'vn',
			'param'       => 'vietnam',
			'regions_lbl' => __( 'Miền Bắc · Miền Trung · Duyên hải Nam Trung Bộ · Miền Nam & biển đảo', 'realistic-asia' ),
			'lede'        => __( 'Từ khách sạn di sản năm 1901 tại Hà Nội đến eco-lodge giữa ruộng bậc thang, khu nghỉ dưỡng đảo riêng và lodge ven sông Mê Kông: bộ sưu tập khách sạn Việt Nam của chúng tôi, sắp xếp từ Bắc vào Nam. Mọi điểm lưu trú đều có thể kết hợp trong hành trình riêng với giá đối tác.', 'realistic-asia' ),
			'regions'     => array( 'The north', 'The centre', 'South-central coast', 'The south & islands' ),
		),
		'thai-lan'  => array(
			'code'        => 'th',
			'param'       => 'thailand',
			'regions_lbl' => __( 'Bangkok & phụ cận · Miền Bắc · Các đảo miền Nam', 'realistic-asia' ),
			'lede'        => __( 'Biểu tượng ven sông tại Bangkok, nhà di sản Lanna ở miền Bắc và biệt thự hồ bơi riêng tại Phuket, Koh Samui: bộ sưu tập khách sạn Thái Lan của chúng tôi.', 'realistic-asia' ),
			'regions'     => array( 'Bangkok & surroundings', 'The north', 'The islands' ),
		),
		'campuchia' => array(
			'code'        => 'kh',
			'param'       => 'cambodia',
			'regions_lbl' => 'Siem Reap · Phnom Penh',
			'lede'        => __( 'Khách sạn di sản Pháp cổ, khu nghỉ dưỡng ẩn mình do Bill Bensley thiết kế và boutique nhỏ tinh tế gần quần thể Angkor cũng như dọc bờ sông Phnom Penh.', 'realistic-asia' ),
			'regions'     => array( 'Siem Reap', 'Phnom Penh' ),
		),
		'lao'       => array(
			'code'        => 'la',
			'param'       => 'laos',
			'regions_lbl' => __( 'Luang Prabang · Viêng Chăn & Vang Viêng · Nam Lào', 'realistic-asia' ),
			'lede'        => __( 'Biệt thự di sản và dinh thự hoàng gia tại Luang Prabang, điểm lưu trú ven sông ở Viêng Chăn và Vang Viêng, cùng khu nghỉ dưỡng đảo biệt lập trên dòng Mê Kông ở cực Nam.', 'realistic-asia' ),
			'regions'     => array( 'Luang Prabang', 'Vientiane & Vang Vieng', 'The south' ),
		),
	);
	$ra_country_meta['vietnam']  = $ra_country_meta['viet-nam'];
	$ra_country_meta['thailand'] = $ra_country_meta['thai-lan'];
	$ra_country_meta['cambodia'] = $ra_country_meta['campuchia'];
	$ra_country_meta['laos']     = $ra_country_meta['lao'];

	// Build normalized country rows from real WP destination `ra_hotels` meta.
	$ra_countries   = array();
	$ra_total_count = 0;
	foreach ( $ra_core as $ra_dp ) {
		$ra_pid   = (int) $ra_dp->ID;
		$ra_slug  = (string) $ra_dp->post_name;
		$ra_meta  = $ra_country_meta[ $ra_slug ] ?? array(
			'code'        => $ra_slug,
			'param'       => $ra_slug,
			'regions_lbl' => '',
			'lede'        => ra_destination_summary( $ra_slug, $ra_pid ),
			'regions'     => array(),
		);
		$ra_list  = ra_get_group( 'ra_hotels', $ra_pid );
		$ra_cnt   = count( $ra_list );
		$ra_total_count += $ra_cnt;

		// Resolve 3 official collage photo attachment IDs (option first, fallback to first 3 hotel photos).
		$ra_c_imgs = array();
		if ( ! empty( $ra_collages[ $ra_meta['code'] ] ) && is_array( $ra_collages[ $ra_meta['code'] ] ) ) {
			foreach ( $ra_collages[ $ra_meta['code'] ] as $ra_cid ) {
				if ( (int) $ra_cid > 0 ) {
					$ra_c_imgs[] = (int) $ra_cid;
				}
			}
		}
		if ( count( $ra_c_imgs ) < 3 ) {
			foreach ( $ra_list as $ra_h ) {
				$ra_img_id = (int) ( $ra_h['image'] ?? 0 );
				if ( $ra_img_id > 0 && ! in_array( $ra_img_id, $ra_c_imgs, true ) ) {
					$ra_c_imgs[] = $ra_img_id;
					if ( count( $ra_c_imgs ) >= 3 ) {
						break;
					}
				}
			}
		}

		$ra_countries[] = array(
			'id'          => $ra_pid,
			'slug'        => $ra_slug,
			'code'        => $ra_meta['code'],
			'param'       => $ra_meta['param'],
			'name'        => get_the_title( $ra_pid ),
			'permalink'   => (string) get_permalink( $ra_pid ),
			'regions_lbl' => $ra_meta['regions_lbl'],
			'lede'        => $ra_meta['lede'],
			'regions'     => $ra_meta['regions'],
			'hotels'      => $ra_list,
			'count'       => $ra_cnt,
			'collage'     => $ra_c_imgs,
			'cat_url'     => add_query_arg(
				'en' === $ra_lang ? 'country' : 'quoc-gia',
				'en' === $ra_lang ? $ra_meta['param'] : $ra_slug,
				$ra_hotels_url
			),
		);
	}

	// Check if a country catalogue sub-view is requested (`?country=` or `?quoc-gia=`).
	// phpcs:disable WordPress.Security.NonceVerification.Recommended -- read-only catalogue navigation.
	$ra_req_country = isset( $_GET['country'] )
		? sanitize_title( wp_unslash( $_GET['country'] ) )
		: ( isset( $_GET['quoc-gia'] ) ? sanitize_title( wp_unslash( $_GET['quoc-gia'] ) ) : '' );
	// phpcs:enable WordPress.Security.NonceVerification.Recommended

	$ra_active_country = null;
	if ( '' !== $ra_req_country ) {
		foreach ( $ra_countries as $ra_c ) {
			if ( in_array( $ra_req_country, array( $ra_c['slug'], $ra_c['param'], $ra_c['code'] ), true ) ) {
				$ra_active_country = $ra_c;
				break;
			}
		}
	}
	?>
	<main id="main" class="site-main ht" tabindex="-1">
		<?php if ( null === $ra_active_country ) : ?>
			<!-- =============================================================
			     TIER 1: HOTELS HUB INDEX (1-to-1 with realisticasia.com/hotels)
			     ============================================================= -->
			<header class="ht-head">
				<div class="container">
					<p class="eyebrow eyebrow--gold-ink"><?php esc_html_e( 'Bộ sưu tập khách sạn', 'realistic-asia' ); ?></p>
					<h1 class="ht-head__title"><?php esc_html_e( 'Nơi khách hàng của bạn dừng chân nghỉ dưỡng', 'realistic-asia' ); ?></h1>
					<p class="ht-head__lead">
						<?php esc_html_e( 'Khách sạn di sản, eco-lodge bản địa, du thuyền trên sông và khu nghỉ dưỡng đảo riêng: bộ sưu tập lưu trú của chúng tôi tại Việt Nam, Thái Lan, Campuchia và Lào. Bất kỳ nơi nghỉ nào cũng có thể trở thành điểm nhấn cho một hành trình thiết kế riêng.', 'realistic-asia' ); ?>
					</p>

					<ul class="hotel-stats" aria-label="<?php esc_attr_e( 'Thống kê bộ sưu tập khách sạn', 'realistic-asia' ); ?>">
						<li class="hotel-stats__item">
							<strong><?php echo esc_html( (string) ( $ra_total_count > 0 ? $ra_total_count : 96 ) ); ?></strong>
							<span><?php esc_html_e( 'Khách sạn & lưu trú', 'realistic-asia' ); ?></span>
						</li>
						<li class="hotel-stats__item">
							<strong><?php echo esc_html( (string) count( $ra_countries ) ); ?></strong>
							<span><?php esc_html_e( 'Quốc gia bản địa', 'realistic-asia' ); ?></span>
						</li>
						<li class="hotel-stats__item">
							<strong>24–48 h</strong>
							<span><?php esc_html_e( 'Đề xuất thiết kế riêng', 'realistic-asia' ); ?></span>
						</li>
					</ul>
				</div>
			</header>

			<section class="ht-hub-band">
				<div class="container">
					<div class="ht-countries">
						<?php foreach ( $ra_countries as $ra_c ) : ?>
							<a class="ht-country" href="<?php echo esc_url( $ra_c['cat_url'] ); ?>">
								<span class="ht-collage" aria-hidden="true">
									<?php foreach ( array_slice( $ra_c['collage'], 0, 3 ) as $ra_idx => $ra_img_id ) : ?>
										<span class="ht-collage__cell<?php echo 0 === $ra_idx ? ' ht-collage__cell--main' : ''; ?>">
											<?php
											echo wp_get_attachment_image(
												$ra_img_id,
												0 === $ra_idx ? 'large' : 'medium_large',
												false,
												array(
													'alt'      => '',
													'loading'  => 'eager',
													'decoding' => 'async',
												)
											);
											?>
										</span>
									<?php endforeach; ?>
								</span>
								<span class="ht-country__body">
									<span class="ht-country__left">
										<strong class="ht-country__name"><?php echo esc_html( $ra_c['name'] ); ?></strong>
										<?php if ( '' !== $ra_c['regions_lbl'] ) : ?>
											<span class="ht-country__regions"><?php echo esc_html( $ra_c['regions_lbl'] ); ?></span>
										<?php endif; ?>
									</span>
									<span class="ht-country__count">
										<em><?php echo esc_html( (string) $ra_c['count'] ); ?></em>
										<span><?php esc_html_e( 'Khách sạn', 'realistic-asia' ); ?></span>
									</span>
								</span>
							</a>
						<?php endforeach; ?>
					</div>

					<p class="ht-note">
						<?php esc_html_e( 'Từ danh mục khách sạn của Realistic Asia. Hình ảnh thuộc bản quyền từng khách sạn.', 'realistic-asia' ); ?>
					</p>
				</div>
			</section>

			<?php
			get_template_part(
				'template-parts/global/cta-dark',
				null,
				array(
					'eyebrow'         => __( 'Thiết kế riêng', 'realistic-asia' ),
					'title'           => __( 'Đang lên kế hoạch cho hành trình đa quốc gia?', 'realistic-asia' ),
					'lead'            => __( 'Gửi cho chúng tôi ngày đi, sở thích và ngân sách của khách hàng. Đội ngũ bản địa sẽ chọn lọc hệ thống lưu trú phù hợp phong cách và xây dựng trọn bộ hành trình, thường trong vòng 24 đến 48 giờ.', 'realistic-asia' ),
					'primary_label'   => __( 'Yêu cầu tư vấn', 'realistic-asia' ),
					'primary_url'     => add_query_arg( 'nhu-cau', 'hotels', $ra_contact ),
					'secondary_label' => 'request@realisticasia.com',
					'secondary_url'   => 'mailto:request@realisticasia.com',
					'divider'         => true,
				)
			);
			?>

		<?php else : ?>
			<!-- =============================================================
			     TIER 2: COUNTRY HOTEL CATALOGUE (1-to-1 with /hotels/:country)
			     ============================================================= -->
			<?php
			$ra_chotels    = $ra_active_country['hotels'];
			$ra_cname      = $ra_active_country['name'];
			$ra_by_region  = array();
			$ra_all_places = array();
			$ra_all_tags   = array();
			$ra_flat_json  = array();

			foreach ( $ra_active_country['regions'] as $ra_rk ) {
				$ra_by_region[ $ra_rk ] = array(
					'places' => array(),
					'items'  => array(),
				);
			}

			foreach ( $ra_chotels as $ra_hidx => $ra_h ) {
				$ra_reg   = trim( (string) ( $ra_h['region'] ?? '' ) ) ?: __( 'Khác', 'realistic-asia' );
				$ra_place = trim( (string) ( $ra_h['place'] ?? $ra_h['location'] ?? '' ) );
				$ra_loc   = trim( (string) ( $ra_h['location'] ?? '' ) );
				$ra_hname = trim( (string) ( $ra_h['name'] ?? '' ) );
				$ra_stars = (int) ( $ra_h['stars'] ?? 0 );
				$ra_rooms = trim( (string) ( $ra_h['rooms'] ?? '' ) );
				$ra_din   = trim( (string) ( $ra_h['dining'] ?? '' ) );
				$ra_intro = trim( (string) ( $ra_h['intro'] ?? '' ) );
				$ra_img   = (int) ( $ra_h['image'] ?? 0 );
				$ra_img_u = $ra_img > 0 ? (string) wp_get_attachment_image_url( $ra_img, 'large' ) : '';

				$ra_spec_raw = (string) ( $ra_h['special'] ?? '' );
				$ra_spec_arr = array_values( array_filter( array_map( 'trim', preg_split( '/\r?\n/', $ra_spec_raw ) ?: array() ) ) );

				$ra_sust_raw = (string) ( $ra_h['sustainability'] ?? '' );
				$ra_sust_arr = array_values( array_filter( array_map( 'trim', preg_split( '/\r?\n/', $ra_sust_raw ) ?: array() ) ) );

				$ra_tags_raw = (string) ( $ra_h['perfect_for'] ?? '' );
				$ra_tags_arr = array_values( array_filter( array_map( 'trim', explode( ',', $ra_tags_raw ) ) ) );

				if ( '' !== $ra_place ) {
					$ra_all_places[ $ra_place ] = true;
				}
				foreach ( $ra_tags_arr as $ra_t ) {
					$ra_all_tags[ $ra_t ] = true;
				}

				if ( ! isset( $ra_by_region[ $ra_reg ] ) ) {
					$ra_by_region[ $ra_reg ] = array(
						'places' => array(),
						'items'  => array(),
					);
				}
				if ( '' !== $ra_place ) {
					$ra_by_region[ $ra_reg ]['places'][ $ra_place ] = true;
				}

				$ra_json_idx = count( $ra_flat_json );
				$ra_prop_url = add_query_arg(
					array(
						'nhu-cau'  => 'hotels',
						'diem-den' => $ra_cname,
						'ghi-chu'  => sprintf( 'Hotel request: %s (%s)', $ra_hname, $ra_place ?: $ra_cname ),
					),
					$ra_contact
				);
				$ra_mail_url = 'mailto:request@realisticasia.com?subject=' . rawurlencode( 'Hotel rate enquiry: ' . $ra_hname );

				$ra_flat_json[] = array(
					'name'           => $ra_hname,
					'stars'          => $ra_stars,
					'placeLabel'     => trim( $ra_place . ( '' !== $ra_place ? ', ' : '' ) . $ra_cname ),
					'location'       => $ra_loc,
					'rooms'          => $ra_rooms,
					'dining'         => $ra_din,
					'intro'          => $ra_intro,
					'special'        => $ra_spec_arr,
					'sustainability' => $ra_sust_arr,
					'tagLabels'      => array_map( 'ra_hotel_tag_label', $ra_tags_arr ),
					'img'            => $ra_img_u,
					'proposalUrl'    => $ra_prop_url,
					'mailUrl'        => $ra_mail_url,
				);

				$ra_by_region[ $ra_reg ]['items'][] = array(
					'idx'      => $ra_json_idx,
					'name'     => $ra_hname,
					'stars'    => $ra_stars,
					'place'    => $ra_place ?: $ra_loc,
					'rooms'    => $ra_rooms,
					'blurb'    => $ra_spec_arr[0] ?? $ra_intro,
					'img_id'   => $ra_img,
					'tags'     => $ra_tags_arr,
				);
			}

			$ra_by_region = array_filter( $ra_by_region, static fn( array $r ): bool => ! empty( $r['items'] ) );
			ksort( $ra_all_tags );
			?>
			<div data-hotels-catalogue>
				<header class="ht-head ht-head--sub">
					<div class="container">
						<nav class="ht-crumb" aria-label="<?php esc_attr_e( 'Đường dẫn', 'realistic-asia' ); ?>">
							<a href="<?php echo esc_url( $ra_hotels_url ); ?>"><?php esc_html_e( 'Khách sạn', 'realistic-asia' ); ?></a>
							<span aria-hidden="true">/</span>
							<a href="<?php echo esc_url( $ra_active_country['permalink'] ); ?>"><?php echo esc_html( $ra_cname ); ?></a>
							<span aria-hidden="true">/</span>
							<span><?php esc_html_e( 'Bộ sưu tập', 'realistic-asia' ); ?></span>
						</nav>

						<p class="eyebrow eyebrow--gold-ink"><?php esc_html_e( 'Bộ sưu tập khách sạn', 'realistic-asia' ); ?></p>
						<h1 class="ht-head__title">
							<?php
							printf(
								/* translators: %s: country name. */
								esc_html__( 'Khách sạn tại %s', 'realistic-asia' ),
								esc_html( $ra_cname )
							);
							?>
						</h1>
						<p class="ht-head__lead"><?php echo esc_html( $ra_active_country['lede'] ); ?></p>

						<ul class="hotel-stats">
							<li class="hotel-stats__item">
								<strong><?php echo esc_html( (string) count( $ra_chotels ) ); ?></strong>
								<span><?php esc_html_e( 'Khách sạn & lưu trú', 'realistic-asia' ); ?></span>
							</li>
							<li class="hotel-stats__item">
								<strong><?php echo esc_html( (string) max( 1, count( $ra_all_places ) ) ); ?></strong>
								<span><?php esc_html_e( 'Điểm dừng chân', 'realistic-asia' ); ?></span>
							</li>
							<li class="hotel-stats__item">
								<strong>24–48 h</strong>
								<span><?php esc_html_e( 'Đề xuất thiết kế riêng', 'realistic-asia' ); ?></span>
							</li>
						</ul>
					</div>
				</header>

				<div class="ht-bar-wrap">
					<div class="container ht-bar">
						<div class="ht-tabs" role="group" aria-label="<?php esc_attr_e( 'Lọc theo khu vực', 'realistic-asia' ); ?>">
							<button type="button" class="ht-tab is-active" data-ht-region-tab="all" aria-pressed="true">
								<?php esc_html_e( 'Tất cả khu vực', 'realistic-asia' ); ?>
								<span><?php echo esc_html( (string) count( $ra_chotels ) ); ?></span>
							</button>
							<?php foreach ( $ra_by_region as $ra_rk => $ra_rdata ) : ?>
								<?php $ra_rslug = sanitize_title( $ra_rk ); ?>
								<button type="button" class="ht-tab" data-ht-region-tab="<?php echo esc_attr( $ra_rslug ); ?>" aria-pressed="false">
									<?php echo esc_html( ra_hotel_region_label( $ra_rk ) ); ?>
									<span><?php echo esc_html( (string) count( $ra_rdata['items'] ) ); ?></span>
								</button>
							<?php endforeach; ?>
						</div>

						<?php if ( ! empty( $ra_all_tags ) ) : ?>
							<label class="ht-tag-filter">
								<span><?php esc_html_e( 'Phù hợp cho', 'realistic-asia' ); ?></span>
								<select data-ht-tag-select>
									<option value=""><?php esc_html_e( 'Mọi phong cách chuyến đi', 'realistic-asia' ); ?></option>
									<?php foreach ( array_keys( $ra_all_tags ) as $ra_tkey ) : ?>
										<option value="<?php echo esc_attr( $ra_tkey ); ?>"><?php echo esc_html( ra_hotel_tag_label( $ra_tkey ) ); ?></option>
									<?php endforeach; ?>
								</select>
							</label>
						<?php endif; ?>
					</div>
				</div>

				<section class="ht-cat-band">
					<div class="container">
						<?php foreach ( $ra_by_region as $ra_rk => $ra_rdata ) : ?>
							<?php $ra_rslug = sanitize_title( $ra_rk ); ?>
							<div class="ht-region-sec" data-ht-region-section="<?php echo esc_attr( $ra_rslug ); ?>">
								<div class="ht-region-head">
									<h2><?php echo esc_html( ra_hotel_region_label( $ra_rk ) ); ?></h2>
									<?php if ( ! empty( $ra_rdata['places'] ) ) : ?>
										<p><?php echo esc_html( implode( ' · ', array_keys( $ra_rdata['places'] ) ) ); ?></p>
									<?php endif; ?>
								</div>

								<div class="ht-grid">
									<?php foreach ( $ra_rdata['items'] as $ra_item ) : ?>
										<button
											type="button"
											class="ht-card"
											data-ht-card
											data-ht-index="<?php echo esc_attr( (string) $ra_item['idx'] ); ?>"
											data-ht-tags="<?php echo esc_attr( implode( '|', $ra_item['tags'] ) ); ?>"
										>
											<span class="ht-card__media">
												<?php if ( $ra_item['img_id'] > 0 ) : ?>
													<?php
													echo wp_get_attachment_image(
														$ra_item['img_id'],
														'medium_large',
														false,
														array(
															'alt'      => $ra_item['name'],
															'loading'  => 'lazy',
															'decoding' => 'async',
														)
													);
													?>
												<?php endif; ?>
											</span>
											<span class="ht-card__meta">
												<?php if ( $ra_item['stars'] > 0 ) : ?>
													<span class="ht-stars" aria-label="<?php echo esc_attr( sprintf( /* translators: %d: star rating. */ __( '%d sao', 'realistic-asia' ), $ra_item['stars'] ) ); ?>">
														<?php echo esc_html( str_repeat( '★', min( 5, $ra_item['stars'] ) ) ); ?>
													</span>
												<?php endif; ?>
												<span class="ht-card__place"><?php echo esc_html( $ra_item['place'] ); ?></span>
											</span>
											<strong class="ht-card__name"><?php echo esc_html( $ra_item['name'] ); ?></strong>
											<?php if ( '' !== $ra_item['blurb'] ) : ?>
												<span class="ht-card__blurb"><?php echo esc_html( $ra_item['blurb'] ); ?></span>
											<?php endif; ?>
											<span class="ht-card__foot">
												<span><?php echo esc_html( $ra_item['rooms'] ); ?></span>
												<em><?php esc_html_e( 'Xem khách sạn', 'realistic-asia' ); ?></em>
											</span>
										</button>
									<?php endforeach; ?>
								</div>
							</div>
						<?php endforeach; ?>

						<p class="ht-empty" data-ht-empty hidden>
							<?php esc_html_e( 'Không tìm thấy khách sạn phù hợp với bộ lọc hiện tại.', 'realistic-asia' ); ?>
						</p>

						<p class="ht-note">
							<?php esc_html_e( 'Từ danh mục khách sạn của Realistic Asia. Hình ảnh thuộc bản quyền từng khách sạn.', 'realistic-asia' ); ?>
						</p>
					</div>
				</section>

				<section class="ht-more">
					<div class="container ht-more__in">
						<p class="eyebrow eyebrow--gold-ink"><?php esc_html_e( 'Tiếp tục khám phá', 'realistic-asia' ); ?></p>
						<nav class="ht-more__links" aria-label="<?php esc_attr_e( 'Liên kết khách sạn các quốc gia', 'realistic-asia' ); ?>">
							<a href="<?php echo esc_url( $ra_active_country['permalink'] . '#travel-guide' ); ?>">
								<?php
								printf(
									/* translators: %s: country name. */
									esc_html__( 'Cẩm nang %s', 'realistic-asia' ),
									esc_html( $ra_cname )
								);
								?>
							</a>
							<a href="<?php echo esc_url( $ra_active_country['permalink'] ); ?>">
								<?php
								printf(
									/* translators: %s: country name. */
									esc_html__( 'Hành trình %s', 'realistic-asia' ),
									esc_html( $ra_cname )
								);
								?>
							</a>
							<?php foreach ( $ra_countries as $ra_other ) : ?>
								<?php if ( $ra_other['id'] !== $ra_active_country['id'] ) : ?>
									<a href="<?php echo esc_url( $ra_other['cat_url'] ); ?>">
										<?php
										printf(
											/* translators: %s: country name. */
											esc_html__( 'Khách sạn %s', 'realistic-asia' ),
											esc_html( $ra_other['name'] )
										);
										?>
									</a>
								<?php endif; ?>
							<?php endforeach; ?>
							<a href="<?php echo esc_url( $ra_hotels_url ); ?>"><?php esc_html_e( 'Tất cả khách sạn', 'realistic-asia' ); ?></a>
						</nav>
					</div>
				</section>

				<?php
				get_template_part(
					'template-parts/global/cta-dark',
					null,
					array(
						'eyebrow'         => __( 'Thiết kế riêng', 'realistic-asia' ),
						'title'           => __( 'Bạn đã chọn được khách sạn ưng ý?', 'realistic-asia' ),
						'lead'            => __( 'Hãy chia sẻ nơi khách hàng của bạn muốn dừng chân, hoặc để đội ngũ chúng tôi gợi ý hệ thống lưu trú phù hợp phong cách và ngân sách, hoàn thiện hành trình trong 24 đến 48 giờ.', 'realistic-asia' ),
						'primary_label'   => __( 'Yêu cầu tư vấn', 'realistic-asia' ),
						'primary_url'     => add_query_arg( array( 'nhu-cau' => 'hotels', 'diem-den' => $ra_cname ), $ra_contact ),
						'secondary_label' => 'request@realisticasia.com',
						'secondary_url'   => 'mailto:request@realisticasia.com',
						'divider'         => true,
					)
				);
				?>

				<script id="ra-hotels-json" type="application/json"><?php echo wp_json_encode( $ra_flat_json, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ); ?></script>

				<div class="ht-drawer" id="ra-hotel-drawer" role="dialog" aria-modal="true" aria-labelledby="ra-hd-name" hidden>
					<div class="ht-drawer__backdrop" data-hd-close></div>
					<div class="ht-drawer__panel">
						<button type="button" class="ht-drawer__close" data-hd-close aria-label="<?php esc_attr_e( 'Đóng thông tin khách sạn', 'realistic-asia' ); ?>">
							<?php echo ra_icon( 'x', 'ra-icon' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
						</button>

						<div class="ht-drawer__media">
							<img alt="" data-hd-img hidden>
						</div>

						<div class="ht-drawer__body">
							<div class="ht-drawer__kicker">
								<span class="ht-stars" data-hd-stars></span>
								<span data-hd-place></span>
							</div>
							<h2 id="ra-hd-name" class="ht-drawer__name" data-hd-name></h2>
							<p class="ht-drawer__loc" data-hd-loc></p>
							<p class="ht-drawer__intro" data-hd-intro></p>

							<dl class="ht-drawer__specs">
								<div>
									<dt><?php esc_html_e( 'Quy mô phòng', 'realistic-asia' ); ?></dt>
									<dd data-hd-rooms></dd>
								</div>
								<div>
									<dt><?php esc_html_e( 'Ẩm thực', 'realistic-asia' ); ?></dt>
									<dd data-hd-dining></dd>
								</div>
							</dl>

							<div class="ht-drawer__block" data-hd-special-wrap>
								<h3><?php esc_html_e( 'Điểm làm nên dấu ấn', 'realistic-asia' ); ?></h3>
								<ul data-hd-special></ul>
							</div>

							<div class="ht-drawer__block" data-hd-sust-wrap>
								<h3><?php esc_html_e( 'Du lịch bền vững', 'realistic-asia' ); ?></h3>
								<ul data-hd-sust></ul>
							</div>

							<div class="ht-drawer__block" data-hd-tags-wrap>
								<h3><?php esc_html_e( 'Phù hợp cho', 'realistic-asia' ); ?></h3>
								<div class="ht-drawer__tags" data-hd-tags></div>
							</div>

							<div class="ht-drawer__actions">
								<a class="button button--gold" href="#" data-hd-proposal><?php esc_html_e( 'Đưa vào đề xuất hành trình', 'realistic-asia' ); ?></a>
								<a class="editorial-link" href="mailto:request@realisticasia.com" data-hd-mail><?php esc_html_e( 'Hỏi giá đối tác', 'realistic-asia' ); ?></a>
							</div>

							<div class="ht-drawer__nav">
								<button type="button" class="ht-drawer__nav-btn" data-hd-prev>← <?php esc_html_e( 'Khách sạn trước', 'realistic-asia' ); ?></button>
								<button type="button" class="ht-drawer__nav-btn" data-hd-next><?php esc_html_e( 'Khách sạn tiếp theo', 'realistic-asia' ); ?> →</button>
							</div>
						</div>
					</div>
				</div>
			</div>
		<?php endif; ?>
	</main>
	<?php
endwhile;

get_footer();
