<?php
/**
 * Tour detail — 1-to-1 architectural parity with realisticasia.com/tour-item/{slug}:
 *  1. Full-bleed editorial Hero (inline breadcrumb, style pill, D/N, destinations & meals count,
 *     gold "Enquire about this tour", "View N photos", "Itinerary PDF")
 *  2. 5-column white Quick Glance bar (Duration, Route, Travel style, Group size, Pricing)
 *  3. Sticky Anchor Bar (Overview | Photos | Itinerary | Route | What's included | Tailor it | FAQ + Enquire CTA)
 *  4. 2-column layout:
 *     - Left column: Overview + Highlights (2-col 01..06) + Key-Value Facts Ledger + "Why partners love it",
 *       Bento Photo Mosaic + Lightbox, Collapsible Timeline Itinerary with "Show all N days in full",
 *       Route Stop Sequence + SVG Geographic Route Map, "What's included" with 3★/4★/5★ Accommodation tabs,
 *       "Tailor this journey" 2×2 interactive cards + "Share this itinerary", 8-item FAQ Accordion
 *     - Sticky right 3-tier Sidebar: White Proposal Box + Brochure/Wishlist, Warm Stone Specialist Contact
 *       with local avatar + WhatsApp, Dark Partner Agent Hub banner
 *  5. Full-width bottom bands: "How it works" 3-step Warm Stone strip, "You may also like" 4-col editorial
 *     related tours, and Deep Forest "Ready to start planning?" Closing CTA (linking directly to pre-filled
 *     Enquiry page, matching live realisticasia.com with zero inline form).
 *
 * @package RealisticAsia
 */

declare( strict_types = 1 );

get_header();

while ( have_posts() ) :
	the_post();

	$ra_id           = (int) get_the_ID();
	$ra_lang         = ra_current_lang();
	$ra_is_vi        = ( 'vi' === $ra_lang );
	$ra_title        = get_the_title();
	$ra_duration     = (int) get_post_meta( $ra_id, 'ra_duration_days', true );
	$ra_nights       = $ra_duration > 1 ? $ra_duration - 1 : 0;
	$ra_itinerary    = ra_get_group( 'ra_itinerary', $ra_id );
	$ra_highlights   = ra_get_group( 'ra_highlights', $ra_id );
	$ra_inclusions   = ra_get_group( 'ra_inclusions', $ra_id );
	$ra_gallery_meta = ra_get_group( 'ra_gallery', $ra_id );
	$ra_faqs_raw     = ra_get_group( 'ra_faq', $ra_id );
	$ra_styles       = get_the_terms( $ra_id, 'ra_travel_style' );
	$ra_traveller    = get_the_terms( $ra_id, 'ra_traveller_type' );
	$ra_group_min    = max( 1, (int) get_post_meta( $ra_id, 'ra_group_min', true ) );
	$ra_group_max    = (int) get_post_meta( $ra_id, 'ra_group_max', true ) ?: 15;
	$ra_age_min      = (int) get_post_meta( $ra_id, 'ra_age_min', true );
	$ra_age_max      = (int) get_post_meta( $ra_id, 'ra_age_max', true );

	$ra_included = array_values( array_filter( $ra_inclusions, static fn( $row ) => 'bao-gom' === ( $row['kind'] ?? '' ) ) );
	$ra_excluded = array_values( array_filter( $ra_inclusions, static fn( $row ) => 'khong-bao-gom' === ( $row['kind'] ?? '' ) ) );

	$ra_style_term  = ( $ra_styles && ! is_wp_error( $ra_styles ) ) ? $ra_styles[0] : null;
	$ra_style_slug  = $ra_style_term ? (string) $ra_style_term->slug : '';
	$ra_style_label = '' !== $ra_style_slug ? ra_translate_style_name( $ra_style_slug, (string) $ra_style_term->name ) : '';
	$ra_style_url   = '';
	if ( $ra_style_term ) {
		$ra_tmp_url = get_term_link( $ra_style_term );
		if ( ! is_wp_error( $ra_tmp_url ) ) {
			$ra_style_url = (string) $ra_tmp_url;
			if ( 'en' === $ra_lang && false === strpos( (string) wp_parse_url( $ra_style_url, PHP_URL_PATH ), '/en/' ) ) {
				$ra_style_url = home_url( '/en/' . ltrim( (string) wp_parse_url( $ra_style_url, PHP_URL_PATH ), '/' ) );
			}
		}
	}

	$ra_dest_label = ra_tour_destination_label( $ra_id );
	$ra_hero_img   = ra_tour_thumbnail_id( $ra_id );
	$ra_home_url   = function_exists( 'pll_home_url' ) ? (string) pll_home_url() : home_url( '/' );
	$ra_tour_arch  = get_post_type_archive_link( 'ra_tour' ) ?: home_url( '/hanh-trinh/' );
	$ra_contact    = ra_get_page_url( 'lien-he', '/lien-he/' );
	$ra_enquire_url = add_query_arg(
		array_filter(
			array(
				'tour'     => $ra_id,
				'diem-den' => $ra_dest_label,
			),
			static fn( $v ) => '' !== (string) $v
		),
		$ra_contact
	);

	// Ordered route cities with permalinks, thumbnails, and lat/lng coordinates.
	$ra_stops       = ra_tour_route_cities( $ra_id, $ra_lang );
	$ra_stops_count = count( $ra_stops );
	$ra_start_stop  = $ra_stops[0] ?? null;
	$ra_end_stop    = $ra_stops_count > 1 ? $ra_stops[ $ra_stops_count - 1 ] : $ra_start_stop;

	// Prefer explicit ra_start_city_id / ra_end_city_id when present (matches live "Hanoi to Ho Chi Minh city").
	$ra_src_id_en = ( 'vi' === $ra_lang && function_exists( 'pll_get_post' ) ) ? ( (int) pll_get_post( $ra_id, 'en' ) ?: $ra_id ) : $ra_id;
	$ra_sc_src    = (int) get_post_meta( $ra_src_id_en, 'ra_start_city_id', true );
	$ra_ec_src    = (int) get_post_meta( $ra_src_id_en, 'ra_end_city_id', true );
	if ( $ra_sc_src || $ra_ec_src ) {
		foreach ( $ra_stops as $ra_st ) {
			$ra_st_src = (int) get_post_meta( (int) $ra_st['id'], 'ra_source_id', true );
			if ( ! $ra_st_src && function_exists( 'pll_get_post' ) ) {
				$ra_en_c = (int) pll_get_post( (int) $ra_st['id'], 'en' );
				if ( $ra_en_c ) {
					$ra_st_src = (int) get_post_meta( $ra_en_c, 'ra_source_id', true );
				}
			}
			if ( $ra_sc_src && $ra_st_src === $ra_sc_src ) {
				$ra_start_stop = $ra_st;
			}
			if ( $ra_ec_src && $ra_st_src === $ra_ec_src ) {
				$ra_end_stop = $ra_st;
			}
		}
	}
	$ra_route_short = '';
	if ( $ra_start_stop && $ra_end_stop && $ra_start_stop['title'] !== $ra_end_stop['title'] ) {
		$ra_route_short = $ra_is_vi
			? $ra_start_stop['title'] . ' – ' . $ra_end_stop['title']
			: $ra_start_stop['title'] . ' to ' . $ra_end_stop['title'];
	} elseif ( $ra_start_stop ) {
		$ra_route_short = $ra_start_stop['title'];
	} elseif ( '' !== $ra_dest_label ) {
		$ra_route_short = $ra_dest_label;
	}

	// Count total meals across itinerary days.
	$ra_total_meals = 0;
	$ra_days_parsed = array();
	foreach ( $ra_itinerary as $ra_di => $ra_day ) {
		$ra_meal_info    = ra_extract_day_meals( $ra_day, $ra_lang );
		$ra_total_meals += (int) $ra_meal_info['count'];
		$ra_days_parsed[] = array(
			'raw'        => $ra_day,
			'clean_title'=> ra_clean_day_title( (string) ( $ra_day['title'] ?? '' ) ),
			'meals'      => $ra_meal_info['label'],
			'day_from'   => (int) ( $ra_day['day_from'] ?? ( $ra_di + 1 ) ),
			'day_to'     => (int) ( $ra_day['day_to'] ?? 0 ),
			'image'      => (int) ( $ra_day['image'] ?? 0 ),
		);
	}

	// Build cohesive gallery pool from ra_gallery + itinerary day photos + route city thumbnails.
	$ra_photos      = array();
	$ra_seen_photos = array();
	foreach ( $ra_gallery_meta as $ra_gi ) {
		$aid = (int) ( $ra_gi['image'] ?? 0 );
		if ( $aid && ! isset( $ra_seen_photos[ $aid ] ) ) {
			$ra_seen_photos[ $aid ] = true;
			$ra_photos[]            = array(
				'id'      => $aid,
				'caption' => trim( (string) ( $ra_gi['caption'] ?? '' ) ),
			);
		}
	}
	foreach ( $ra_days_parsed as $ra_dp ) {
		$aid = (int) $ra_dp['image'];
		if ( $aid && ! isset( $ra_seen_photos[ $aid ] ) ) {
			$ra_seen_photos[ $aid ] = true;
			$ra_photos[]            = array(
				'id'      => $aid,
				'caption' => $ra_dp['clean_title'],
			);
		}
	}
	foreach ( $ra_stops as $ra_st ) {
		$aid = (int) $ra_st['thumb_id'];
		if ( $aid && ! isset( $ra_seen_photos[ $aid ] ) ) {
			$ra_seen_photos[ $aid ] = true;
			$ra_photos[]            = array(
				'id'      => $aid,
				'caption' => $ra_st['title'],
			);
		}
	}

	// Auto-derive concise highlights from itinerary days/cities when ra_highlights is empty.
	if ( empty( $ra_highlights ) && ! empty( $ra_stops ) ) {
		foreach ( array_slice( $ra_stops, 0, 6 ) as $ra_st ) {
			$ra_highlights[] = array(
				'title' => $ra_st['title'],
				'text'  => '',
			);
		}
	}

	// Structured 3★ / 4★ / 5★ accommodation, flights, and guide details.
	$ra_acc_data = ra_parse_tour_accommodation( $ra_id, $ra_lang );
	$ra_route_svg = ra_tour_svg_route_map( $ra_stops, $ra_lang );
	$ra_faqs      = ra_tour_merged_faqs( $ra_faqs_raw, $ra_lang );
	$ra_avatar_id = ra_specialist_avatar_id();

	$ra_best_time = trim( (string) get_post_meta( $ra_id, 'ra_best_time', true ) );
	if ( '' === $ra_best_time ) {
		$ra_best_time = ra_tour_default_best_time( $ra_dest_label, $ra_lang );
	}
	$ra_activity = trim( (string) get_post_meta( $ra_id, 'ra_activity_level', true ) );
	if ( '' === $ra_activity ) {
		$ra_activity = in_array( $ra_style_slug, array( 'adventure', 'adventure-en' ), true )
			? ( $ra_is_vi ? 'Vừa phải — kết hợp tham quan văn hóa và hoạt động ngoài trời chọn lọc' : 'Moderate — cultural exploration paired with light outdoor discovery' )
			: ( $ra_is_vi ? 'Nhẹ nhàng đến vừa phải — di chuyển riêng linh hoạt theo thể lực khách' : 'Easy to moderate — private pace tailored to your clients’ comfort' );
	}
	$ra_age_label = ( $ra_age_min <= 2 && $ra_age_max >= 80 ) || ( 0 === $ra_age_min && 0 === $ra_age_max )
		? __( 'Mọi độ tuổi', 'realistic-asia' )
		: sprintf( '%d–%d', max( 1, $ra_age_min ), max( 18, $ra_age_max ) );

	$ra_partner_love = trim( (string) get_post_meta( $ra_id, 'ra_partner_love', true ) );
	if ( '' === $ra_partner_love ) {
		$ra_partner_love = $ra_is_vi
			? sprintf(
				'Hội tụ những trải nghiệm tiêu biểu nhất của %s trong %d ngày — một chương trình chủ lực dễ tư vấn cho khách đi lần đầu và linh hoạt nâng cấp theo yêu cầu.',
				'' !== $ra_dest_label ? $ra_dest_label : 'châu Á',
				max( 1, $ra_duration )
			)
			: sprintf(
				'All of %s’s signature experiences in %d days — an easy flagship product for first-time visitors, with every hotel tier and pace ready to tailor.',
				'' !== $ra_dest_label ? $ra_dest_label : 'Asia',
				max( 1, $ra_duration )
			);
	}

	// 4 related tours matching style + destination via relational catalogue index.
	$ra_rel_cat = ra_filter_tour_catalogue(
		array(
			'lang'        => $ra_lang,
			'fixed_style' => $ra_style_slug,
			'country'     => $ra_dest_label,
		)
	);
	$ra_rel_ids = array_values( array_diff( (array) $ra_rel_cat['matched_ids'], array( $ra_id ) ) );
	if ( count( $ra_rel_ids ) < 4 ) {
		$ra_rel_fallback = ra_filter_tour_catalogue( array( 'lang' => $ra_lang, 'fixed_style' => $ra_style_slug ) );
		$ra_rel_ids      = array_values( array_unique( array_diff( array_merge( $ra_rel_ids, (array) $ra_rel_fallback['matched_ids'] ), array( $ra_id ) ) ) );
	}
	if ( count( $ra_rel_ids ) < 4 ) {
		$ra_rel_any = ra_filter_tour_catalogue( array( 'lang' => $ra_lang ) );
		$ra_rel_ids = array_values( array_unique( array_diff( array_merge( $ra_rel_ids, (array) $ra_rel_any['matched_ids'] ), array( $ra_id ) ) ) );
	}
	$ra_rel_ids = array_slice( $ra_rel_ids, 0, 4 );
	$ra_related = new WP_Query(
		array(
			'post_type'      => 'ra_tour',
			'post_status'    => 'publish',
			'post__in'       => ! empty( $ra_rel_ids ) ? $ra_rel_ids : array( 0 ),
			'orderby'        => 'post__in',
			'posts_per_page' => 4,
			'lang'           => '',
			'no_found_rows'  => true,
		)
	);

	$ra_tailor_cards = array(
		array(
			'title' => __( 'Kéo dài hoặc kết hợp tuyến', 'realistic-asia' ),
			'text'  => __( 'Thêm ngày trải nghiệm, chặng nghỉ biển hoặc nối tuyến quốc gia lân cận.', 'realistic-asia' ),
			'note'  => $ra_is_vi
				? sprintf( 'Chúng tôi muốn kéo dài hoặc kết hợp tuyến cho "%s". Vui lòng gợi ý thêm ngày, chặng nghỉ biển hoặc quốc gia lân cận phù hợp.', $ra_title )
				: sprintf( 'We would like to extend or combine "%s". Please suggest extra days, a beach stay or a neighbouring country that fits this route.', $ra_title ),
		),
		array(
			'title' => __( 'Nâng hạng khách sạn', 'realistic-asia' ),
			'text'  => __( 'Khách sạn boutique, chuẩn 4 sao, 5 sao trọn tuyến hoặc kết hợp linh hoạt.', 'realistic-asia' ),
			'note'  => $ra_is_vi
				? sprintf( 'Chúng tôi muốn nâng hạng khách sạn cho "%s". Vui lòng báo giá phương án boutique, 4 sao và 5 sao.', $ra_title )
				: sprintf( 'We would like to upgrade the hotels on "%s". Please quote boutique, 4-star and 5-star options.', $ra_title ),
		),
		array(
			'title' => __( 'Điều chỉnh điểm dừng', 'realistic-asia' ),
			'text'  => __( 'Thay đổi, bổ sung hoặc lược bớt điểm đến theo sở thích riêng của khách.', 'realistic-asia' ),
			'note'  => $ra_is_vi
				? sprintf( 'Chúng tôi muốn điều chỉnh một số điểm dừng trong "%s". Mong muốn cụ thể:', $ra_title )
				: sprintf( 'We would like to change some destinations on "%s". Our clients would like to:', $ra_title ),
		),
		array(
			'title' => __( 'Tối ưu theo ngân sách', 'realistic-asia' ),
			'text'  => __( 'Chia sẻ mức ngân sách dự kiến để chuyên gia cân đối phương án phù hợp nhất.', 'realistic-asia' ),
			'note'  => $ra_is_vi
				? sprintf( 'Chúng tôi muốn tối ưu "%s" theo mức ngân sách dự kiến khoảng ___ USD / khách.', $ra_title )
				: sprintf( 'We would like "%s" adjusted to a budget of around USD ___ per person.', $ra_title ),
		),
	);
	?>
	<main id="main" class="site-main" tabindex="-1">
	<article class="tour td-page" data-tour-page data-tour-id="<?php echo esc_attr( (string) $ra_id ); ?>">
		<header class="dst-hero tour-hero">
			<?php if ( $ra_hero_img ) : ?>
				<div class="dst-hero__media" aria-hidden="true">
					<?php ra_image( $ra_hero_img, 'ra-hero', array( 'fetchpriority' => 'high', 'loading' => 'eager' ) ); ?>
				</div>
			<?php endif; ?>

			<div class="container dst-hero__inner">
				<nav class="tour-hero__crumb" aria-label="<?php esc_attr_e( 'Đường dẫn', 'realistic-asia' ); ?>">
					<a href="<?php echo esc_url( $ra_home_url ); ?>"><?php esc_html_e( 'Trang chủ', 'realistic-asia' ); ?></a>
					<span aria-hidden="true">/</span>
					<?php if ( '' !== $ra_style_label && '' !== $ra_style_url ) : ?>
						<a href="<?php echo esc_url( $ra_style_url ); ?>"><?php echo esc_html( $ra_style_label ); ?></a>
					<?php else : ?>
						<a href="<?php echo esc_url( $ra_tour_arch ); ?>"><?php esc_html_e( 'Hành trình', 'realistic-asia' ); ?></a>
					<?php endif; ?>
					<span aria-hidden="true">/</span>
					<span><?php echo esc_html( $ra_title ); ?></span>
				</nav>

				<h1 class="dst-hero__title tour-hero__title"><?php echo esc_html( $ra_title ); ?></h1>

				<div class="tour-hero__meta">
					<?php if ( '' !== $ra_style_label ) : ?>
						<span class="tour-hero__pill"><?php echo esc_html( $ra_style_label ); ?></span>
					<?php endif; ?>
					<?php if ( $ra_duration > 0 ) : ?>
						<span>
							<?php
							if ( $ra_nights > 0 ) {
								echo esc_html( $ra_is_vi ? sprintf( '%dN/%dĐ', $ra_duration, $ra_nights ) : sprintf( '%dD/%dN', $ra_duration, $ra_nights ) );
							} else {
								printf( esc_html( _n( '%d ngày', '%d ngày', $ra_duration, 'realistic-asia' ) ), $ra_duration );
							}
							?>
						</span>
					<?php endif; ?>
					<?php if ( $ra_stops_count > 0 ) : ?>
						<span>·
							<?php
							printf(
								/* translators: %d: number of destinations/stops. */
								esc_html__( '%d điểm dừng', 'realistic-asia' ),
								$ra_stops_count
							);
							?>
						</span>
					<?php endif; ?>
					<?php if ( $ra_total_meals > 0 ) : ?>
						<span>·
							<?php
							printf(
								/* translators: %d: number of included meals. */
								esc_html__( '%d bữa ăn', 'realistic-asia' ),
								$ra_total_meals
							);
							?>
						</span>
					<?php endif; ?>
				</div>

				<div class="dst-hero__actions">
					<a class="button button--gold" href="<?php echo esc_url( $ra_enquire_url ); ?>">
						<?php esc_html_e( 'Nhận báo giá hành trình này', 'realistic-asia' ); ?>
					</a>
					<?php if ( ! empty( $ra_photos ) ) : ?>
						<a class="hero__ghost-link hero__ghost-link--plain" href="#photos">
							<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><path d="M21 15l-5-5L5 21"/></svg>
							<?php
							printf(
								/* translators: %d: photo count. */
								esc_html__( 'Xem %d hình ảnh', 'realistic-asia' ),
								count( $ra_photos )
							);
							?>
						</a>
					<?php endif; ?>
					<button type="button" class="hero__ghost-link hero__ghost-link--plain tour-hero__print" onclick="window.print()">
						<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/></svg>
						<?php esc_html_e( 'In lịch trình PDF', 'realistic-asia' ); ?>
					</button>
				</div>
			</div>
		</header>

		<section class="glance-strip glance-strip--white glance-strip--5" aria-label="<?php esc_attr_e( 'Tóm tắt hành trình', 'realistic-asia' ); ?>">
			<div class="container">
				<div class="glance-strip__grid glance-strip__grid--5">
					<div class="glance-strip__item">
						<p class="glance-strip__label"><?php esc_html_e( 'Thời lượng', 'realistic-asia' ); ?></p>
						<p class="glance-strip__value">
							<?php
							if ( $ra_duration > 0 ) {
								printf( esc_html( _n( '%d ngày', '%d ngày', $ra_duration, 'realistic-asia' ) ), $ra_duration );
							} else {
								esc_html_e( 'Linh hoạt', 'realistic-asia' );
							}
							?>
						</p>
					</div>
					<div class="glance-strip__item">
						<p class="glance-strip__label"><?php esc_html_e( 'Lộ trình', 'realistic-asia' ); ?></p>
						<p class="glance-strip__value"><?php echo esc_html( '' !== $ra_route_short ? $ra_route_short : __( 'Châu Á', 'realistic-asia' ) ); ?></p>
					</div>
					<div class="glance-strip__item">
						<p class="glance-strip__label"><?php esc_html_e( 'Phong cách', 'realistic-asia' ); ?></p>
						<p class="glance-strip__value"><?php echo esc_html( '' !== $ra_style_label ? $ra_style_label : __( 'Thiết kế riêng', 'realistic-asia' ) ); ?></p>
					</div>
					<div class="glance-strip__item">
						<p class="glance-strip__label"><?php esc_html_e( 'Quy mô nhóm', 'realistic-asia' ); ?></p>
						<p class="glance-strip__value">
							<?php
							printf(
								/* translators: 1: min guests, 2: max guests. */
								esc_html__( '%1$d–%2$d khách', 'realistic-asia' ),
								$ra_group_min,
								$ra_group_max
							);
							?>
						</p>
					</div>
					<div class="glance-strip__item">
						<p class="glance-strip__label"><?php esc_html_e( 'Báo giá', 'realistic-asia' ); ?></p>
						<p class="glance-strip__value"><?php esc_html_e( 'Báo giá thiết kế riêng', 'realistic-asia' ); ?></p>
					</div>
				</div>
			</div>
		</section>

		<nav class="anchor-bar anchor-bar--tour" aria-label="<?php esc_attr_e( 'Mục lục hành trình', 'realistic-asia' ); ?>">
			<div class="container anchor-bar__tour-wrap">
				<div class="anchor-bar__inner">
					<a href="#overview"><?php esc_html_e( 'Tổng quan', 'realistic-asia' ); ?></a>
					<?php if ( ! empty( $ra_photos ) ) : ?>
						<a href="#photos"><?php esc_html_e( 'Hình ảnh', 'realistic-asia' ); ?></a>
					<?php endif; ?>
					<?php if ( ! empty( $ra_days_parsed ) ) : ?>
						<a href="#itinerary"><?php esc_html_e( 'Lịch trình', 'realistic-asia' ); ?></a>
					<?php endif; ?>
					<?php if ( ! empty( $ra_stops ) ) : ?>
						<a href="#map"><?php esc_html_e( 'Lộ trình', 'realistic-asia' ); ?></a>
					<?php endif; ?>
					<a href="#included"><?php esc_html_e( 'Dịch vụ bao gồm', 'realistic-asia' ); ?></a>
					<a href="#tailor"><?php esc_html_e( 'Tùy chỉnh', 'realistic-asia' ); ?></a>
					<?php if ( ! empty( $ra_faqs ) ) : ?>
						<a href="#faq"><?php esc_html_e( 'Hỏi đáp', 'realistic-asia' ); ?></a>
					<?php endif; ?>
				</div>
				<a class="anchor-bar__cta" href="<?php echo esc_url( $ra_enquire_url ); ?>"><?php esc_html_e( 'Tư vấn ngay', 'realistic-asia' ); ?></a>
			</div>
		</nav>

		<div class="band band--ivory tour-layout-band">
			<div class="container tour-layout">
				<div class="tour-layout__main">
					<section id="overview" class="tour-block">
						<h2><?php esc_html_e( 'Tổng quan', 'realistic-asia' ); ?></h2>
						<?php if ( '' !== trim( (string) get_the_content() ) ) : ?>
							<div class="prose tour-overview-prose"><?php the_content(); ?></div>
						<?php elseif ( has_excerpt() ) : ?>
							<div class="prose tour-overview-prose"><p><?php echo esc_html( get_the_excerpt() ); ?></p></div>
						<?php endif; ?>

						<?php if ( ! empty( $ra_highlights ) ) : ?>
							<div class="tour-subblock">
								<h3 class="tour-subblock__title"><?php esc_html_e( 'Điểm nhấn', 'realistic-asia' ); ?></h3>
								<ol class="tour-hl-list">
									<?php foreach ( array_slice( $ra_highlights, 0, 8 ) as $ra_hi => $ra_hl ) : ?>
										<li class="tour-hl-item">
											<span class="tour-hl-item__num"><?php echo esc_html( sprintf( '%02d', $ra_hi + 1 ) ); ?></span>
											<span class="tour-hl-item__text">
												<?php echo esc_html( (string) ( $ra_hl['title'] ?? '' ) ); ?>
												<?php if ( ! empty( $ra_hl['text'] ) ) : ?>
													<small><?php echo esc_html( (string) $ra_hl['text'] ); ?></small>
												<?php endif; ?>
											</span>
										</li>
									<?php endforeach; ?>
								</ol>
							</div>
						<?php endif; ?>

						<div class="tour-facts-ledger">
							<div class="tour-facts-ledger__row">
								<div class="tour-facts-ledger__cell">
									<span class="tour-facts-ledger__k"><?php esc_html_e( 'Thời điểm lý tưởng', 'realistic-asia' ); ?></span>
									<span class="tour-facts-ledger__v"><?php echo esc_html( $ra_best_time ); ?></span>
								</div>
								<div class="tour-facts-ledger__cell">
									<span class="tour-facts-ledger__k"><?php esc_html_e( 'Mức độ vận động', 'realistic-asia' ); ?></span>
									<span class="tour-facts-ledger__v"><?php echo esc_html( $ra_activity ); ?></span>
								</div>
							</div>

							<?php if ( ! empty( $ra_stops ) ) : ?>
								<div class="tour-facts-ledger__row">
									<div class="tour-facts-ledger__cell">
										<span class="tour-facts-ledger__k"><?php esc_html_e( 'Điểm đầu / cuối', 'realistic-asia' ); ?></span>
										<span class="tour-facts-ledger__v">
											<?php if ( $ra_start_stop ) : ?>
												<a href="<?php echo esc_url( $ra_start_stop['url'] ); ?>"><?php echo esc_html( $ra_start_stop['title'] ); ?></a>
											<?php endif; ?>
											<?php if ( $ra_end_stop && $ra_start_stop && $ra_end_stop['id'] !== $ra_start_stop['id'] ) : ?>
												&rarr; <a href="<?php echo esc_url( $ra_end_stop['url'] ); ?>"><?php echo esc_html( $ra_end_stop['title'] ); ?></a>
											<?php endif; ?>
										</span>
									</div>
									<div class="tour-facts-ledger__cell">
										<span class="tour-facts-ledger__k"><?php esc_html_e( 'Điểm dừng chân', 'realistic-asia' ); ?></span>
										<span class="tour-facts-ledger__v"><?php echo esc_html( implode( ' · ', array_column( $ra_stops, 'title' ) ) ); ?></span>
									</div>
								</div>
							<?php endif; ?>

							<div class="tour-facts-ledger__row">
								<div class="tour-facts-ledger__cell">
									<span class="tour-facts-ledger__k"><?php esc_html_e( 'Quy mô nhóm', 'realistic-asia' ); ?></span>
									<span class="tour-facts-ledger__v">
										<?php
										printf(
											esc_html__( '%1$d–%2$d khách', 'realistic-asia' ),
											$ra_group_min,
											$ra_group_max
										);
										?>
									</span>
								</div>
								<div class="tour-facts-ledger__cell">
									<span class="tour-facts-ledger__k"><?php esc_html_e( 'Độ tuổi', 'realistic-asia' ); ?></span>
									<span class="tour-facts-ledger__v"><?php echo esc_html( $ra_age_label ); ?></span>
								</div>
							</div>

							<?php if ( $ra_traveller && ! is_wp_error( $ra_traveller ) ) : ?>
								<div class="tour-facts-ledger__row tour-facts-ledger__row--full">
									<span class="tour-facts-ledger__k"><?php esc_html_e( 'Phù hợp với', 'realistic-asia' ); ?></span>
									<ul class="tour-suitable-chips">
										<?php foreach ( $ra_traveller as $ra_tt ) : ?>
											<li><?php echo esc_html( ra_translate_traveller_name( (string) $ra_tt->slug, (string) $ra_tt->name ) ); ?></li>
										<?php endforeach; ?>
									</ul>
								</div>
							<?php endif; ?>
						</div>

						<div class="tour-partner-callout">
							<h3><?php esc_html_e( 'Vì sao đối tác ưa chuộng hành trình này', 'realistic-asia' ); ?></h3>
							<p><?php echo esc_html( $ra_partner_love ); ?></p>
						</div>
					</section>

					<?php if ( ! empty( $ra_photos ) ) : ?>
						<?php
						$ra_mosaic       = array_slice( $ra_photos, 0, 5 );
						$ra_extra_photos = max( 0, count( $ra_photos ) - 5 );
						?>
						<section id="photos" class="tour-block">
							<h2><?php esc_html_e( 'Hình ảnh', 'realistic-asia' ); ?></h2>
							<div class="tour-mosaic<?php echo count( $ra_mosaic ) < 3 ? ' tour-mosaic--compact' : ''; ?>">
								<?php foreach ( $ra_mosaic as $ra_pi => $ra_ph ) : ?>
									<?php
									$ra_full_src = (string) wp_get_attachment_image_url( (int) $ra_ph['id'], 'full' );
									$ra_is_last  = ( 4 === $ra_pi && $ra_extra_photos > 0 );
									?>
									<button
										type="button"
										class="tour-mosaic__tile<?php echo 0 === $ra_pi ? ' tour-mosaic__tile--lead' : ''; ?>"
										data-tour-photo="<?php echo esc_attr( (string) $ra_pi ); ?>"
										data-photo-src="<?php echo esc_url( $ra_full_src ); ?>"
										data-photo-cap="<?php echo esc_attr( (string) $ra_ph['caption'] ); ?>"
										aria-label="<?php echo esc_attr( '' !== $ra_ph['caption'] ? $ra_ph['caption'] : $ra_title ); ?>"
									>
										<?php ra_image( (int) $ra_ph['id'], 0 === $ra_pi ? 'ra-hero' : 'ra-card' ); ?>
										<?php if ( $ra_is_last ) : ?>
											<span class="tour-mosaic__more">+<?php echo esc_html( (string) $ra_extra_photos ); ?> <?php esc_html_e( 'hình ảnh', 'realistic-asia' ); ?></span>
										<?php endif; ?>
									</button>
								<?php endforeach; ?>
							</div>
							<?php if ( count( $ra_photos ) > 5 ) : ?>
								<div hidden data-tour-extra-photos>
									<?php foreach ( array_slice( $ra_photos, 5 ) as $ra_ei => $ra_eph ) : ?>
										<span
											data-tour-photo="<?php echo esc_attr( (string) ( $ra_ei + 5 ) ); ?>"
											data-photo-src="<?php echo esc_url( (string) wp_get_attachment_image_url( (int) $ra_eph['id'], 'full' ) ); ?>"
											data-photo-cap="<?php echo esc_attr( (string) $ra_eph['caption'] ); ?>"
										></span>
									<?php endforeach; ?>
								</div>
							<?php endif; ?>
						</section>
					<?php endif; ?>

					<?php if ( ! empty( $ra_days_parsed ) ) : ?>
						<section id="itinerary" class="tour-block" data-tour-itinerary>
							<div class="tour-itin-head">
								<h2><?php esc_html_e( 'Lịch trình', 'realistic-asia' ); ?></h2>
								<button
									type="button"
									class="tour-itin-toggle"
									data-itin-toggle-all
									data-open-label="<?php echo esc_attr( sprintf( __( 'Mở toàn bộ %d ngày', 'realistic-asia' ), count( $ra_days_parsed ) ) ); ?>"
									data-close-label="<?php esc_attr_e( 'Thu gọn lịch trình', 'realistic-asia' ); ?>"
									aria-expanded="false"
								>
									<span class="tour-itin-toggle__chev" aria-hidden="true">⌄</span>
									<span data-itin-toggle-text>
										<?php
										printf(
											/* translators: %d: total days in itinerary. */
											esc_html__( 'Mở toàn bộ %d ngày', 'realistic-asia' ),
											count( $ra_days_parsed )
										);
										?>
									</span>
								</button>
							</div>

							<div class="tour-timeline">
								<?php foreach ( $ra_days_parsed as $ra_di => $ra_dp ) : ?>
									<?php
									$ra_day   = $ra_dp['raw'];
									$ra_from  = $ra_dp['day_from'];
									$ra_to    = $ra_dp['day_to'];
									$ra_dcode = ( $ra_to > $ra_from )
										? sprintf( __( 'Ngày %1$d–%2$d', 'realistic-asia' ), $ra_from, $ra_to )
										: sprintf( __( 'Ngày %d', 'realistic-asia' ), $ra_from );
									?>
									<div class="tour-timeline__row">
										<span class="tour-timeline__day"><?php echo esc_html( $ra_dcode ); ?></span>
										<details class="tour-day"<?php echo 0 === $ra_di ? ' open' : ''; ?>>
											<summary class="tour-day__summary">
												<span class="tour-day__dot" aria-hidden="true"></span>
												<span class="tour-day__heading">
													<span class="tour-day__title"><?php echo esc_html( $ra_dp['clean_title'] ); ?></span>
													<?php if ( '' !== $ra_dp['meals'] ) : ?>
														<span class="tour-day__meals"><?php esc_html_e( 'Bữa ăn:', 'realistic-asia' ); ?> <?php echo esc_html( $ra_dp['meals'] ); ?></span>
													<?php endif; ?>
												</span>
												<span class="tour-day__chev" aria-hidden="true"></span>
											</summary>
											<div class="tour-day__body<?php echo $ra_dp['image'] ? ' tour-day__body--media' : ''; ?>">
												<?php if ( $ra_dp['image'] ) : ?>
													<div class="tour-day__thumb">
														<?php ra_image( $ra_dp['image'], 'ra-card' ); ?>
													</div>
												<?php endif; ?>
												<div class="tour-day__prose prose">
													<?php echo wp_kses_post( (string) ( $ra_day['description'] ?? '' ) ); ?>
													<?php if ( ! empty( $ra_day['accommodation'] ) && false === stripos( (string) ( $ra_day['description'] ?? '' ), (string) $ra_day['accommodation'] ) ) : ?>
														<p class="tour-day__overnight">
															<em><?php esc_html_e( 'Nghỉ đêm tại:', 'realistic-asia' ); ?> <?php echo esc_html( (string) $ra_day['accommodation'] ); ?></em>
														</p>
													<?php endif; ?>
												</div>
											</div>
										</details>
									</div>
								<?php endforeach; ?>
							</div>
						</section>
					<?php endif; ?>

					<?php if ( ! empty( $ra_stops ) ) : ?>
						<section id="map" class="tour-block">
							<h2><?php esc_html_e( 'Lộ trình', 'realistic-asia' ); ?></h2>
							<ol class="tour-route-stops">
								<?php foreach ( $ra_stops as $ra_si => $ra_st ) : ?>
									<li>
										<a href="<?php echo esc_url( $ra_st['url'] ); ?>">
											<span class="tour-route-stops__num"><?php echo esc_html( (string) ( $ra_si + 1 ) ); ?></span>
											<span class="tour-route-stops__name"><?php echo esc_html( $ra_st['title'] ); ?></span>
										</a>
									</li>
								<?php endforeach; ?>
							</ol>

							<?php if ( '' !== $ra_route_svg ) : ?>
								<div class="tour-route-map">
									<?php echo $ra_route_svg; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped static SVG helper. ?>
									<a class="tour-route-map__badge" href="<?php echo esc_url( get_post_type_archive_link( 'ra_destination' ) ?: home_url( '/diem-den/' ) ); ?>">
										<?php esc_html_e( 'Xem điểm đến', 'realistic-asia' ); ?>
									</a>
								</div>
							<?php endif; ?>
						</section>
					<?php endif; ?>

					<section id="included" class="tour-block">
						<h2><?php esc_html_e( 'Dịch vụ bao gồm', 'realistic-asia' ); ?></h2>

						<?php
						$ra_also_items = ! empty( $ra_acc_data['also_included'] )
							? $ra_acc_data['also_included']
							: array_values( array_filter( array_map( static fn( $r ) => trim( (string) ( $r['text'] ?? '' ) ), $ra_included ) ) );
						$ra_not_items  = ! empty( $ra_acc_data['not_included'] )
							? $ra_acc_data['not_included']
							: array_values( array_filter( array_map( static fn( $r ) => trim( (string) ( $r['text'] ?? '' ) ), $ra_excluded ) ) );
						?>

						<div class="tour-inc-ledger">
							<?php if ( ! empty( $ra_acc_data['tiers'] ) ) : ?>
								<div class="tour-inc-row" data-acc-tabs>
									<div class="tour-inc-row__label">
										<span class="tour-inc-row__icon" aria-hidden="true">
											<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M2 4v16"/><path d="M2 8h18a2 2 0 0 1 2 2v10"/><path d="M2 17h20"/><path d="M6 8v9"/></svg>
										</span>
										<span><?php esc_html_e( 'Lưu trú', 'realistic-asia' ); ?></span>
									</div>
									<div class="tour-inc-row__content">
										<div class="tour-star-tabs" role="tablist">
											<?php
											$ra_first_star = true;
											foreach ( $ra_acc_data['tiers'] as $ra_star => $ra_rows ) :
												$ra_stars_txt = str_repeat( '★', (int) $ra_star );
												?>
												<button
													type="button"
													role="tab"
													class="tour-star-tab<?php echo $ra_first_star ? ' is-active' : ''; ?>"
													aria-selected="<?php echo $ra_first_star ? 'true' : 'false'; ?>"
													data-acc-tab="<?php echo esc_attr( (string) $ra_star ); ?>"
												>
													<span class="tour-star-tab__stars" aria-hidden="true"><?php echo esc_html( $ra_stars_txt ); ?></span>
													<span>
														<?php
														printf(
															/* translators: %d: star rating (3, 4, or 5). */
															esc_html__( '%d sao', 'realistic-asia' ),
															(int) $ra_star
														);
														?>
													</span>
												</button>
												<?php
												$ra_first_star = false;
											endforeach;
											?>
										</div>

										<?php
										$ra_first_panel = true;
										foreach ( $ra_acc_data['tiers'] as $ra_star => $ra_rows ) :
											?>
											<dl class="tour-hotel-table" data-acc-panel="<?php echo esc_attr( (string) $ra_star ); ?>"<?php echo $ra_first_panel ? '' : ' hidden'; ?>>
												<?php foreach ( $ra_rows as $ra_hr ) : ?>
													<div class="tour-hotel-table__row">
														<dt><?php echo esc_html( $ra_hr['city'] ); ?></dt>
														<dd>
															<strong><?php echo esc_html( $ra_hr['hotel'] ); ?></strong>
															<?php if ( ! empty( $ra_hr['suffix'] ) ) : ?>
																<span class="tour-hotel-table__sim"><?php echo esc_html( $ra_hr['suffix'] ); ?></span>
															<?php endif; ?>
														</dd>
													</div>
												<?php endforeach; ?>
											</dl>
											<?php
											$ra_first_panel = false;
										endforeach;
										?>

										<?php if ( '' !== $ra_acc_data['checkin'] ) : ?>
											<p class="tour-inc-note"><?php echo esc_html( $ra_acc_data['checkin'] ); ?></p>
										<?php endif; ?>
									</div>
								</div>
							<?php elseif ( '' !== $ra_acc_data['raw_fallback'] ) : ?>
								<div class="tour-inc-row">
									<div class="tour-inc-row__label">
										<span class="tour-inc-row__icon" aria-hidden="true">
											<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M2 4v16"/><path d="M2 8h18a2 2 0 0 1 2 2v10"/><path d="M2 17h20"/><path d="M6 8v9"/></svg>
										</span>
										<span><?php esc_html_e( 'Lưu trú', 'realistic-asia' ); ?></span>
									</div>
									<div class="tour-inc-row__content prose">
										<p><?php echo esc_html( $ra_acc_data['raw_fallback'] ); ?></p>
									</div>
								</div>
							<?php endif; ?>

							<?php if ( ! empty( $ra_acc_data['flight_lines'] ) || '' !== $ra_acc_data['flight_note'] ) : ?>
								<div class="tour-inc-row">
									<div class="tour-inc-row__label">
										<span class="tour-inc-row__icon" aria-hidden="true">
											<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M17.8 19.2 16 11l3.5-3.5C21 6 21.5 4 21 3c-1-.5-3 0-4.5 1.5L13 8 4.8 6.2c-.5-.1-.9.1-1.1.5l-.3.5c-.2.5-.1 1 .3 1.3L9 12l-2 3H4l-1 1 3 2 2 3 1-1v-3l3-2 3.5 5.3c.3.4.8.5 1.3.3l.5-.2c.4-.3.6-.7.5-1.2z"/></svg>
										</span>
										<span><?php esc_html_e( 'Chuyến bay', 'realistic-asia' ); ?></span>
									</div>
									<div class="tour-inc-row__content">
										<?php if ( ! empty( $ra_acc_data['flight_lines'] ) ) : ?>
											<ul class="tour-flights-list">
												<?php foreach ( $ra_acc_data['flight_lines'] as $ra_fl ) : ?>
													<?php if ( 'leg' === ( $ra_fl['kind'] ?? '' ) ) : ?>
														<li class="tour-flights-list__leg">
															<strong><?php echo esc_html( $ra_fl['from'] ); ?></strong>
															<span class="tour-flights-list__arrow" aria-hidden="true">&rarr;</span>
															<strong><?php echo esc_html( $ra_fl['to'] ); ?></strong>
															<?php if ( ! empty( $ra_fl['luggage'] ) ) : ?>
																<span class="tour-flights-list__badge"><?php echo esc_html( $ra_fl['luggage'] ); ?></span>
															<?php endif; ?>
														</li>
													<?php else : ?>
														<li class="tour-flights-list__plain"><?php echo esc_html( (string) ( $ra_fl['text'] ?? '' ) ); ?></li>
													<?php endif; ?>
												<?php endforeach; ?>
											</ul>
										<?php endif; ?>
										<?php if ( '' !== $ra_acc_data['flight_note'] ) : ?>
											<p class="tour-flights-note"><?php echo esc_html( $ra_acc_data['flight_note'] ); ?></p>
										<?php endif; ?>
									</div>
								</div>
							<?php endif; ?>

							<?php if ( '' !== $ra_acc_data['guide_primary'] ) : ?>
								<div class="tour-inc-row">
									<div class="tour-inc-row__label">
										<span class="tour-inc-row__icon" aria-hidden="true">
											<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
										</span>
										<span><?php esc_html_e( 'Hướng dẫn viên', 'realistic-asia' ); ?></span>
									</div>
									<div class="tour-inc-row__content">
										<p class="tour-inc-primary"><?php echo esc_html( $ra_acc_data['guide_primary'] ); ?></p>
										<?php if ( '' !== $ra_acc_data['guide_note'] ) : ?>
											<p class="tour-inc-note"><?php echo esc_html( $ra_acc_data['guide_note'] ); ?></p>
										<?php endif; ?>
									</div>
								</div>
							<?php endif; ?>

							<?php if ( $ra_total_meals > 0 || '' !== $ra_acc_data['meals_note'] ) : ?>
								<div class="tour-inc-row">
									<div class="tour-inc-row__label">
										<span class="tour-inc-row__icon" aria-hidden="true">
											<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M3 2v7c0 1.1.9 2 2 2h4a2 2 0 0 0 2-2V2"/><path d="M7 2v20"/><path d="M21 15V2v0a5 5 0 0 0-5 5v6c0 1.1.9 2 2 2h3Zm0 0v7"/></svg>
										</span>
										<span><?php esc_html_e( 'Bữa ăn', 'realistic-asia' ); ?></span>
									</div>
									<div class="tour-inc-row__content">
										<p class="tour-inc-primary"><?php esc_html_e( 'Theo ghi chú trong lịch trình từng ngày', 'realistic-asia' ); ?></p>
										<ul class="tour-meals-legend">
											<li><kbd>B</kbd> <?php esc_html_e( 'Bữa sáng', 'realistic-asia' ); ?></li>
											<li><kbd>L</kbd> <?php esc_html_e( 'Bữa trưa', 'realistic-asia' ); ?></li>
											<li><kbd>D</kbd> <?php esc_html_e( 'Bữa tối', 'realistic-asia' ); ?></li>
										</ul>
									</div>
								</div>
							<?php endif; ?>

							<?php if ( ! empty( $ra_acc_data['transport'] ) ) : ?>
								<div class="tour-inc-row">
									<div class="tour-inc-row__label">
										<span class="tour-inc-row__icon" aria-hidden="true">
											<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M19 17h2c.6 0 1-.4 1-1v-3c0-.9-.7-1.7-1.5-1.9C18.7 10.6 16 10 16 10s-1.3-1.4-2.2-2.3c-.5-.4-1.1-.7-1.8-.7H5c-.6 0-1.1.4-1.4.9l-1.4 2.9A3.7 3.7 0 0 0 2 12v4c0 .6.4 1 1 1h2"/><circle cx="7" cy="17" r="2"/><path d="M9 17h6"/><circle cx="17" cy="17" r="2"/></svg>
										</span>
										<span><?php esc_html_e( 'Di chuyển', 'realistic-asia' ); ?></span>
									</div>
									<div class="tour-inc-row__content">
										<ul class="tour-dot-list">
											<?php foreach ( $ra_acc_data['transport'] as $ra_tr ) : ?>
												<li><?php echo esc_html( $ra_tr ); ?></li>
											<?php endforeach; ?>
										</ul>
									</div>
								</div>
							<?php endif; ?>

							<?php if ( ! empty( $ra_also_items ) ) : ?>
								<div class="tour-inc-row">
									<div class="tour-inc-row__label">
										<span class="tour-inc-row__icon" aria-hidden="true">✓</span>
										<span><?php esc_html_e( 'Bao gồm thêm', 'realistic-asia' ); ?></span>
									</div>
									<div class="tour-inc-row__content">
										<ul class="tour-dot-list">
											<?php foreach ( $ra_also_items as $ra_ai ) : ?>
												<li><?php echo esc_html( $ra_ai ); ?></li>
											<?php endforeach; ?>
										</ul>
									</div>
								</div>
							<?php endif; ?>
						</div>

						<?php if ( ! empty( $ra_not_items ) ) : ?>
							<div class="tour-not-included">
								<p class="tour-not-included__kicker"><?php esc_html_e( 'Không bao gồm', 'realistic-asia' ); ?></p>
								<ul class="tour-not-included__list">
									<?php foreach ( $ra_not_items as $ra_ni ) : ?>
										<li><?php echo esc_html( $ra_ni ); ?></li>
									<?php endforeach; ?>
								</ul>
							</div>
						<?php endif; ?>
					</section>

					<section id="tailor" class="tour-block">
						<h2><?php esc_html_e( 'Tùy chỉnh hành trình này', 'realistic-asia' ); ?></h2>
						<p class="tour-block__lead">
							<?php esc_html_e( 'Mọi hành trình mẫu đều là điểm khởi đầu. Chọn điều bạn muốn thay đổi và đội ngũ chuyên gia sẽ gửi lại bản đề xuất mới trong 24 giờ.', 'realistic-asia' ); ?>
						</p>

						<div class="tour-tailor-grid">
							<?php foreach ( $ra_tailor_cards as $ra_tc ) : ?>
								<?php $ra_tc_url = add_query_arg( 'ghi-chu', $ra_tc['note'], $ra_enquire_url ); ?>
								<a
									class="tour-tailor-card"
									href="<?php echo esc_url( $ra_tc_url ); ?>"
								>
									<div>
										<h3><?php echo esc_html( $ra_tc['title'] ); ?></h3>
										<p><?php echo esc_html( $ra_tc['text'] ); ?></p>
									</div>
									<span class="tour-tailor-card__arrow" aria-hidden="true">&rarr;</span>
								</a>
							<?php endforeach; ?>
						</div>

						<div class="tour-share-bar">
							<div>
								<h3><?php esc_html_e( 'Chia sẻ lịch trình này tới khách hàng của bạn', 'realistic-asia' ); ?></h3>
								<p><?php esc_html_e( 'Tải bản lịch trình chi tiết từng ngày dạng PDF, sẵn sàng gửi trực tiếp hoặc trình bày với khách hàng.', 'realistic-asia' ); ?></p>
							</div>
							<button type="button" class="tour-share-bar__btn" onclick="window.print()">
								<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/></svg>
								<?php esc_html_e( 'Tải bản PDF lịch trình', 'realistic-asia' ); ?>
							</button>
						</div>
					</section>

					<?php if ( ! empty( $ra_faqs ) ) : ?>
						<section id="faq" class="tour-block">
							<h2><?php esc_html_e( 'Câu hỏi thường gặp', 'realistic-asia' ); ?></h2>
							<div class="faq__list">
								<?php foreach ( $ra_faqs as $ra_fi => $ra_item ) : ?>
									<details class="faq__item"<?php echo 0 === $ra_fi ? ' open' : ''; ?>>
										<summary class="faq__question"><?php echo esc_html( $ra_item['question'] ); ?></summary>
										<div class="faq__answer prose"><?php echo wp_kses_post( $ra_item['answer'] ); ?></div>
									</details>
								<?php endforeach; ?>
							</div>
							<p class="tour-faq-foot">
								<?php esc_html_e( 'Cần giải đáp thêm về hành trình này?', 'realistic-asia' ); ?>
								<a href="<?php echo esc_url( $ra_enquire_url ); ?>"><?php esc_html_e( 'Hỏi chuyên gia', 'realistic-asia' ); ?></a>
								<?php esc_html_e( 'hoặc gọi', 'realistic-asia' ); ?>
								<a href="tel:+84977860338">+84 977 860 338</a>.
							</p>
						</section>
					<?php endif; ?>
				</div>

				<aside class="tour-layout__aside" aria-label="<?php esc_attr_e( 'Tư vấn hành trình', 'realistic-asia' ); ?>">
					<div class="td-card">
						<div class="td-card__top">
							<p class="td-card__kicker"><?php esc_html_e( 'Báo giá theo yêu cầu', 'realistic-asia' ); ?></p>
							<h2 class="td-card__title"><?php esc_html_e( 'Thiết kế riêng cho khách của bạn', 'realistic-asia' ); ?></h2>

							<ul class="td-card__checks">
								<li><?php esc_html_e( 'Đề xuất thiết kế riêng trong 24 giờ', 'realistic-asia' ); ?></li>
								<li><?php esc_html_e( 'Mọi ngày đi đều có thể tinh chỉnh', 'realistic-asia' ); ?></li>
								<li><?php esc_html_e( 'Một chuyên gia đồng hành xuyên suốt', 'realistic-asia' ); ?></li>
							</ul>

							<a class="button button--dark button--block td-card__cta" href="<?php echo esc_url( $ra_enquire_url ); ?>">
								<?php esc_html_e( 'Nhận báo giá hành trình này', 'realistic-asia' ); ?>
							</a>

							<div class="td-card__subactions">
								<button type="button" class="td-card__subbtn" onclick="window.print()">
									<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/></svg>
									<?php esc_html_e( 'Tài liệu PDF', 'realistic-asia' ); ?>
								</button>
								<button
									type="button"
									class="td-card__subbtn"
									data-tour-wishlist="<?php echo esc_attr( (string) $ra_id ); ?>"
									data-label-save="<?php esc_attr_e( 'Lưu hành trình', 'realistic-asia' ); ?>"
									data-label-saved="<?php esc_attr_e( 'Đã lưu', 'realistic-asia' ); ?>"
									aria-pressed="false"
								>
									<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"/></svg>
									<span data-wishlist-text><?php esc_html_e( 'Lưu hành trình', 'realistic-asia' ); ?></span>
								</button>
							</div>
						</div>

						<div class="td-card__mid">
							<div class="td-card__spec">
								<?php if ( $ra_avatar_id ) : ?>
									<span class="td-card__avatar"><?php ra_image( $ra_avatar_id, 'thumbnail' ); ?></span>
								<?php endif; ?>
								<div>
									<strong><?php esc_html_e( 'Trao đổi với chuyên gia', 'realistic-asia' ); ?></strong>
									<small><?php esc_html_e( 'Tư vấn miễn phí, không ràng buộc', 'realistic-asia' ); ?></small>
								</div>
							</div>

							<ul class="td-card__direct">
								<li>
									<a href="tel:+84977860338">+84 977 860 338</a>
								</li>
								<li>
									<a href="mailto:request@realisticasia.com">request@realisticasia.com</a>
								</li>
							</ul>

							<a class="td-card__wa" href="https://wa.me/84977860338" target="_blank" rel="noopener noreferrer">
								<?php esc_html_e( 'Nhắn qua WhatsApp', 'realistic-asia' ); ?>
							</a>
						</div>

						<a class="td-card__partner" href="<?php echo esc_url( add_query_arg( 'nhu-cau', 'partner', $ra_contact ) ); ?>">
							<span><?php esc_html_e( 'Đối tác lữ hành?', 'realistic-asia' ); ?></span>
							<strong><?php esc_html_e( 'Đăng nhập Cổng đối tác', 'realistic-asia' ); ?></strong>
						</a>
					</div>
				</aside>
			</div>
		</div>

		<section class="band band--stone band--pat-rings tour-how">
			<div class="container">
				<div class="tour-how__grid">
					<div class="tour-how__intro">
						<h2><?php esc_html_e( 'Quy trình thực hiện', 'realistic-asia' ); ?></h2>
						<p><?php esc_html_e( 'Từ yêu cầu đầu tiên đến khi xác nhận dịch vụ, một chuyên gia duy nhất đồng hành cùng bạn và khách hàng.', 'realistic-asia' ); ?></p>
						<p class="tour-how__foot">
							<?php esc_html_e( '15 năm điều hành điểm đến từ 2011 · Hà Nội · Bangkok · Siem Reap · Luang Prabang', 'realistic-asia' ); ?>
						</p>
					</div>
					<ol class="tour-how__steps">
						<li>
							<span class="tour-how__num">01</span>
							<h3><?php esc_html_e( 'Gửi yêu cầu hành trình', 'realistic-asia' ); ?></h3>
							<p><?php esc_html_e( 'Chia sẻ ngày đi dự kiến, quy mô nhóm và sở thích riêng của khách hàng.', 'realistic-asia' ); ?></p>
						</li>
						<li>
							<span class="tour-how__num">02</span>
							<h3><?php esc_html_e( 'Nhận bản đề xuất riêng', 'realistic-asia' ); ?></h3>
							<p><?php esc_html_e( 'Chuyên gia bản địa gửi lịch trình và báo giá chi tiết trong vòng 24 giờ.', 'realistic-asia' ); ?></p>
						</li>
						<li>
							<span class="tour-how__num">03</span>
							<h3><?php esc_html_e( 'Tinh chỉnh & xác nhận', 'realistic-asia' ); ?></h3>
							<p><?php esc_html_e( 'Cùng điều chỉnh từng chi tiết cho đến khi hành trình hoàn toàn vừa vặn.', 'realistic-asia' ); ?></p>
						</li>
					</ol>
				</div>
			</div>
		</section>

		<?php if ( $ra_related->have_posts() ) : ?>
			<section class="band band--ivory tour-related">
				<div class="container">
					<header class="ts-more__head">
						<h2 class="ts-more__title"><?php esc_html_e( 'Có thể bạn cũng quan tâm', 'realistic-asia' ); ?></h2>
						<a class="editorial-link" href="<?php echo esc_url( '' !== $ra_style_url ? $ra_style_url : $ra_tour_arch ); ?>">
							<?php
							if ( '' !== $ra_style_label ) {
								printf(
									/* translators: %s: travel style name. */
									esc_html__( 'Tất cả hành trình %s', 'realistic-asia' ),
									esc_html( $ra_style_label )
								);
							} else {
								esc_html_e( 'Xem tất cả hành trình', 'realistic-asia' );
							}
							?>
						</a>
					</header>
					<ul class="tour-sim-grid">
						<?php
						while ( $ra_related->have_posts() ) :
							$ra_related->the_post();
							$ra_rid       = (int) get_the_ID();
							$ra_rthumb    = ra_tour_thumbnail_id( $ra_rid );
							$ra_rdays     = (int) get_post_meta( $ra_rid, 'ra_duration_days', true );
							$ra_rstops    = ra_tour_route_cities( $ra_rid, $ra_lang );
							$ra_rcities   = implode( ', ', array_column( $ra_rstops, 'title' ) );
							$ra_rdest     = '' !== $ra_rcities ? $ra_rcities : ra_tour_destination_label( $ra_rid );
							$ra_rmeta     = array();
							if ( $ra_rdays > 0 ) {
								$ra_rmeta[] = sprintf( _n( '%d ngày', '%d ngày', $ra_rdays, 'realistic-asia' ), $ra_rdays );
							}
							if ( '' !== $ra_rdest ) {
								$ra_rmeta[] = $ra_rdest;
							}
							?>
							<li>
								<a class="tour-sim-card" href="<?php the_permalink(); ?>">
									<span class="tour-sim-card__img">
										<?php
										if ( $ra_rthumb ) {
											ra_image( $ra_rthumb, 'ra-card' );
										}
										?>
									</span>
									<?php if ( ! empty( $ra_rmeta ) ) : ?>
										<span class="tour-sim-card__meta"><?php echo esc_html( implode( ' · ', $ra_rmeta ) ); ?></span>
									<?php endif; ?>
									<h3 class="tour-sim-card__title"><?php the_title(); ?></h3>
								</a>
							</li>
						<?php endwhile; ?>
						<?php wp_reset_postdata(); ?>
					</ul>
				</div>
			</section>
		<?php endif; ?>

		<?php
		get_template_part(
			'template-parts/global/cta-dark',
			null,
			array(
				'eyebrow'         => '',
				'pattern'         => 'arches',
				'title'           => __( 'Sẵn sàng bắt đầu lên kế hoạch?', 'realistic-asia' ),
				'lead'            => __( 'Chia sẻ ý tưởng của khách hàng để các chuyên gia bản địa thiết kế riêng hành trình phù hợp nhất.', 'realistic-asia' ),
				'primary_label'   => __( 'Nhận báo giá hành trình này', 'realistic-asia' ),
				'primary_url'     => $ra_enquire_url,
				'secondary_label' => __( 'Thiết kế hành trình khác', 'realistic-asia' ),
				'secondary_url'   => $ra_contact,
			)
		);
		?>

		<?php if ( ! empty( $ra_photos ) ) : ?>
			<div class="tour-lightbox" id="ra-tour-lightbox" role="dialog" aria-modal="true" aria-label="<?php esc_attr_e( 'Xem hình ảnh hành trình', 'realistic-asia' ); ?>" hidden>
				<div class="tour-lightbox__backdrop" data-lb-close></div>
				<div class="tour-lightbox__dialog">
					<button type="button" class="tour-lightbox__close" data-lb-close aria-label="<?php esc_attr_e( 'Đóng', 'realistic-asia' ); ?>">&times;</button>
					<button type="button" class="tour-lightbox__nav tour-lightbox__nav--prev" data-lb-prev aria-label="<?php esc_attr_e( 'Trước', 'realistic-asia' ); ?>">&lsaquo;</button>
					<figure class="tour-lightbox__stage">
						<img src="" alt="" data-lb-img>
						<figcaption data-lb-cap></figcaption>
					</figure>
					<button type="button" class="tour-lightbox__nav tour-lightbox__nav--next" data-lb-next aria-label="<?php esc_attr_e( 'Sau', 'realistic-asia' ); ?>">&rsaquo;</button>
				</div>
			</div>
		<?php endif; ?>
	</article>
	</main>
	<?php
endwhile;

get_footer();
