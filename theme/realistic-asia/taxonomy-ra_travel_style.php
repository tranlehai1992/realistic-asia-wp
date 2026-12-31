<?php
/**
 * Travel Style taxonomy archive — 1-to-1 parity with realisticasia.com/travel-style/{slug}:
 * 1. Full-bleed 576px editorial hero with official style photo, breadcrumb kicker & dual CTAs
 * 2. 4-column Quick Glance facts bar (Sample itineraries, Typical length, Places featured, Experience)
 * 3. 2-column asymmetric "How we design {style} journeys" split band (narrative left + 01–03 rows right)
 * 4. Warm Stone "#itineraries" section (left-aligned header, Search+Country+Length+Includes filter strip,
 *    3-col tour grid, tailor-made note, Show more itineraries + Showing X of Y)
 * 5. Deep Forest closing CTA band (with email + phone)
 * 6. Ivory "Other travel styles" 5-column portrait photo carousel with All Travel Styles link + arrows
 *
 * @package RealisticAsia
 */

declare( strict_types = 1 );

get_header();

$ra_term = get_queried_object();
if ( ! ( $ra_term instanceof WP_Term ) ) {
	get_footer();
	return;
}

$ra_lang      = ra_current_lang();
$ra_nav       = ra_get_nav_data();
$ra_contact   = ra_get_page_url( 'lien-he', '/lien-he/' );
$ra_tour_arch = get_post_type_archive_link( 'ra_tour' ) ?: home_url( '/hanh-trinh/' );
$ra_title     = ra_translate_style_name( $ra_term->slug, $ra_term->name );
$ra_paged     = max( 1, (int) get_query_var( 'paged' ), isset( $_GET['trang'] ) ? absint( wp_unslash( $_GET['trang'] ) ) : 0 ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
$ra_term_url  = get_term_link( $ra_term );
$ra_action    = is_wp_error( $ra_term_url ) ? home_url( '/' ) : (string) $ra_term_url;
if ( 'en' === $ra_lang && false === strpos( (string) wp_parse_url( $ra_action, PHP_URL_PATH ), '/en/' ) ) {
	$ra_path   = '/' . ltrim( (string) wp_parse_url( $ra_action, PHP_URL_PATH ), '/' );
	$ra_action = home_url( '/en' . $ra_path );
}

$ra_keyword  = isset( $_GET['q'] ) ? sanitize_text_field( wp_unslash( $_GET['q'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
$ra_country  = isset( $_GET['diem-den'] ) ? sanitize_title( wp_unslash( $_GET['diem-den'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
$ra_duration = isset( $_GET['thoi-luong'] ) ? sanitize_title( wp_unslash( $_GET['thoi-luong'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
$ra_place    = isset( $_GET['dia-danh'] ) ? sanitize_title( wp_unslash( $_GET['dia-danh'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended

$ra_base_cat = ra_filter_tour_catalogue(
	array(
		'lang'        => $ra_lang,
		'fixed_style' => $ra_term->slug,
		'length_mode' => 'multi',
	)
);
$ra_cat = ra_filter_tour_catalogue(
	array(
		'lang'        => $ra_lang,
		'fixed_style' => $ra_term->slug,
		'q'           => $ra_keyword,
		'country'     => $ra_country,
		'length'      => $ra_duration,
		'place'       => $ra_place,
		'length_mode' => 'multi',
	)
);

$ra_base_ids    = (array) $ra_base_cat['matched_ids'];
$ra_base_total  = count( $ra_base_ids );
$ra_matched     = (array) $ra_cat['matched_ids'];
$ra_total       = count( $ra_matched );
$ra_per_page    = 9;
$ra_max_page    = max( 1, (int) ceil( $ra_total / $ra_per_page ) );
$ra_paged       = min( $ra_paged, $ra_max_page );
$ra_page_ids    = array_slice( $ra_matched, ( $ra_paged - 1 ) * $ra_per_page, $ra_per_page );
$ra_shown       = min( $ra_total, $ra_paged * $ra_per_page );
$ra_has_filters = ( '' !== $ra_keyword || '' !== $ra_cat['country'] || '' !== $ra_duration || '' !== $ra_cat['place'] );

// Compute real typical length range (min-max days) and places featured count for the Quick Glance strip.
$ra_min_days = 999;
$ra_max_days = 0;
foreach ( $ra_base_ids as $ra_bid ) {
	$ra_d = (int) get_post_meta( (int) $ra_bid, 'ra_duration_days', true );
	if ( $ra_d > 0 ) {
		$ra_min_days = min( $ra_min_days, $ra_d );
		$ra_max_days = max( $ra_max_days, $ra_d );
	}
}
$ra_length_range = ( $ra_max_days > 0 && $ra_min_days < 999 )
	? sprintf(
		/* translators: 1: min days, 2: max days. */
		__( '%1$d–%2$d ngày', 'realistic-asia' ),
		$ra_min_days,
		$ra_max_days
	)
	: __( '5–14 ngày', 'realistic-asia' );
$ra_places_count = max( 1, count( (array) $ra_base_cat['places'] ) );

$ra_tours = new WP_Query(
	array(
		'post_type'      => 'ra_tour',
		'post_status'    => 'publish',
		'post__in'       => ! empty( $ra_page_ids ) ? $ra_page_ids : array( 0 ),
		'orderby'        => 'post__in',
		'posts_per_page' => $ra_per_page,
		'lang'           => '',
		'no_found_rows'  => true,
	)
);

// Resolve official Travel Style hero photo (term meta ra_style_image -> fallback tour thumb -> home hero).
$ra_hero_img = ra_travel_style_image_id( (int) $ra_term->term_id );
if ( ! $ra_hero_img && ! empty( $ra_base_ids ) ) {
	$ra_hero_img = ra_tour_thumbnail_id( (int) $ra_base_ids[0] );
}
if ( ! $ra_hero_img ) {
	$ra_hero_img = ra_get_home_hero_image_id();
}

$ra_editorial = ra_travel_style_editorial( $ra_term->slug, $ra_lang );
$ra_term_desc = trim( wp_strip_all_tags( term_description( $ra_term->term_id, 'ra_travel_style' ) ) );
$ra_hero_lead = $ra_editorial['lead'];
$ra_about_txt = '' !== $ra_term_desc ? $ra_term_desc : $ra_editorial['about'];
$ra_pillars   = $ra_editorial['pillars'];
$ra_title_low = 'en' === $ra_lang ? strtolower( $ra_title ) : $ra_title;
?>
<main id="main" class="site-main" tabindex="-1">
	<header class="dst-hero dst-hero--style ts-hero">
		<?php if ( $ra_hero_img ) : ?>
			<div class="dst-hero__media" aria-hidden="true">
				<?php ra_image( $ra_hero_img, 'ra-hero', array( 'fetchpriority' => 'high', 'loading' => 'eager' ) ); ?>
			</div>
		<?php endif; ?>
		<div class="container dst-hero__inner">
			<p class="eyebrow eyebrow--gold dst-hero__kicker ts-hero__kicker">
				<a href="<?php echo esc_url( $ra_tour_arch ); ?>"><?php esc_html_e( 'Phong cách du lịch', 'realistic-asia' ); ?></a>
				<span aria-hidden="true">/</span>
				<span><?php esc_html_e( 'Hành trình theo chủ đề', 'realistic-asia' ); ?></span>
			</p>
			<h1 class="dst-hero__title"><?php echo esc_html( $ra_title ); ?></h1>
			<p class="dst-hero__lead"><?php echo esc_html( $ra_hero_lead ); ?></p>
			<div class="dst-hero__actions">
				<a class="button button--gold" href="<?php echo esc_url( add_query_arg( 'nhu-cau', $ra_term->slug, $ra_contact ) ); ?>">
					<?php esc_html_e( 'Yêu cầu tư vấn', 'realistic-asia' ); ?>
				</a>
				<?php if ( $ra_base_total > 0 ) : ?>
					<a class="hero__ghost-link" href="#itineraries">
						<?php esc_html_e( 'Hành trình mẫu', 'realistic-asia' ); ?>
					</a>
				<?php endif; ?>
			</div>
		</div>
	</header>

	<section class="glance-strip" aria-label="<?php esc_attr_e( 'Thông tin nhanh', 'realistic-asia' ); ?>">
		<div class="container">
			<div class="glance-strip__grid">
				<div class="glance-strip__item">
					<p class="glance-strip__label"><?php esc_html_e( 'Hành trình mẫu', 'realistic-asia' ); ?></p>
					<p class="glance-strip__value"><?php echo esc_html( (string) max( 1, $ra_base_total ) ); ?></p>
					<p class="glance-strip__note"><?php esc_html_e( 'sẵn sàng tinh chỉnh riêng', 'realistic-asia' ); ?></p>
				</div>
				<div class="glance-strip__item">
					<p class="glance-strip__label"><?php esc_html_e( 'Thời lượng phổ biến', 'realistic-asia' ); ?></p>
					<p class="glance-strip__value"><?php echo esc_html( $ra_length_range ); ?></p>
					<p class="glance-strip__note"><?php esc_html_e( 'linh hoạt theo lịch bay', 'realistic-asia' ); ?></p>
				</div>
				<div class="glance-strip__item">
					<p class="glance-strip__label"><?php esc_html_e( 'Địa danh nổi bật', 'realistic-asia' ); ?></p>
					<p class="glance-strip__value"><?php echo esc_html( (string) $ra_places_count ); ?></p>
					<p class="glance-strip__note"><?php esc_html_e( 'trên các tuyến hành trình', 'realistic-asia' ); ?></p>
				</div>
				<div class="glance-strip__item">
					<p class="glance-strip__label"><?php esc_html_e( 'Kinh nghiệm', 'realistic-asia' ); ?></p>
					<p class="glance-strip__value"><?php esc_html_e( '15 năm', 'realistic-asia' ); ?></p>
					<p class="glance-strip__note"><?php esc_html_e( 'điều hành bản địa từ năm 2011', 'realistic-asia' ); ?></p>
				</div>
			</div>
		</div>
	</section>

	<section class="band band--ivory ts-about">
		<div class="container">
			<div class="ts-about__grid">
				<div class="ts-about__copy">
					<p class="eyebrow eyebrow--gold-ink dst-section-head__kicker"><?php echo esc_html( $ra_title ); ?></p>
					<h2 class="ts-about__title">
						<?php
						printf(
							/* translators: %s: travel style name. */
							esc_html__( 'Cách chúng tôi thiết kế hành trình %s', 'realistic-asia' ),
							esc_html( $ra_title_low )
						);
						?>
					</h2>
					<p class="ts-about__lead"><?php echo esc_html( $ra_about_txt ); ?></p>
				</div>

				<ol class="ts-pillars">
					<?php foreach ( $ra_pillars as $ra_pi => $ra_pillar ) : ?>
						<li class="ts-pillar">
							<span class="ts-pillar__num"><?php echo esc_html( sprintf( '%02d', $ra_pi + 1 ) ); ?></span>
							<div class="ts-pillar__body">
								<h3><?php echo esc_html( (string) ( $ra_pillar['title'] ?? '' ) ); ?></h3>
								<p><?php echo esc_html( (string) ( $ra_pillar['text'] ?? '' ) ); ?></p>
							</div>
						</li>
					<?php endforeach; ?>
				</ol>
			</div>
		</div>
	</section>

	<?php if ( $ra_base_total > 0 ) : ?>
		<section id="itineraries" class="band band--stone ts-ideas">
			<div class="container">
				<header class="band__head ts-ideas__head">
					<p class="eyebrow eyebrow--gold-ink"><?php esc_html_e( 'Hành trình mẫu', 'realistic-asia' ); ?></p>
					<h2>
						<?php
						printf(
							/* translators: %s: travel style name. */
							esc_html__( 'Gợi ý hành trình %s để bắt đầu', 'realistic-asia' ),
							esc_html( $ra_title )
						);
						?>
					</h2>
				</header>

				<form class="filter-strip filter-strip--4" method="get" action="<?php echo esc_url( $ra_action . '#itineraries' ); ?>" role="search">
					<label class="filter-strip__search">
						<span class="screen-reader-text"><?php esc_html_e( 'Tìm kiếm hành trình', 'realistic-asia' ); ?></span>
						<?php echo ra_icon( 'search', 'ra-icon ra-icon--sm' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG helper. ?>
						<input type="search" name="q" value="<?php echo esc_attr( $ra_keyword ); ?>" placeholder="<?php esc_attr_e( 'Tìm theo tên hoặc điểm dừng', 'realistic-asia' ); ?>">
					</label>

					<label class="filter-strip__select">
						<span class="filter-strip__label"><?php esc_html_e( 'Quốc gia', 'realistic-asia' ); ?></span>
						<select name="diem-den" onchange="this.form.submit()">
							<option value=""><?php esc_html_e( 'Mọi quốc gia', 'realistic-asia' ); ?></option>
							<?php foreach ( $ra_cat['countries'] as $ra_ck => $ra_ci ) : ?>
								<option value="<?php echo esc_attr( (string) $ra_ck ); ?>" <?php selected( (string) $ra_cat['country'], (string) $ra_ck ); ?>>
									<?php echo esc_html( $ra_ci['label'] . ' (' . $ra_ci['count'] . ')' ); ?>
								</option>
							<?php endforeach; ?>
						</select>
					</label>

					<label class="filter-strip__select">
						<span class="filter-strip__label"><?php esc_html_e( 'Thời lượng', 'realistic-asia' ); ?></span>
						<select name="thoi-luong" onchange="this.form.submit()">
							<option value=""><?php esc_html_e( 'Mọi thời lượng', 'realistic-asia' ); ?></option>
							<?php foreach ( $ra_cat['lengths'] as $ra_lk => $ra_li ) : ?>
								<option value="<?php echo esc_attr( (string) $ra_lk ); ?>" <?php selected( $ra_duration, (string) $ra_lk ); ?>>
									<?php echo esc_html( $ra_li['label'] . ' (' . $ra_li['count'] . ')' ); ?>
								</option>
							<?php endforeach; ?>
						</select>
					</label>

					<label class="filter-strip__select">
						<span class="filter-strip__label"><?php esc_html_e( 'Điểm dừng', 'realistic-asia' ); ?></span>
						<select name="dia-danh" onchange="this.form.submit()">
							<option value=""><?php esc_html_e( 'Mọi địa danh', 'realistic-asia' ); ?></option>
							<?php foreach ( $ra_cat['places'] as $ra_pk => $ra_pi ) : ?>
								<option value="<?php echo esc_attr( (string) $ra_pk ); ?>" <?php selected( (string) $ra_cat['place'], (string) $ra_pk ); ?>>
									<?php echo esc_html( $ra_pi['label'] . ' (' . $ra_pi['count'] . ')' ); ?>
								</option>
							<?php endforeach; ?>
						</select>
					</label>

					<div class="filter-strip__count" role="status">
						<strong><?php echo esc_html( (string) $ra_total ); ?></strong>
						<span><?php esc_html_e( 'hành trình', 'realistic-asia' ); ?></span>
					</div>
					<button type="submit" class="screen-reader-text"><?php esc_html_e( 'Áp dụng bộ lọc', 'realistic-asia' ); ?></button>
				</form>

				<?php if ( $ra_has_filters ) : ?>
					<p class="filter-strip__reset">
						<a class="editorial-link" href="<?php echo esc_url( $ra_action . '#itineraries' ); ?>">
							<?php esc_html_e( 'Xóa bộ lọc', 'realistic-asia' ); ?>
						</a>
					</p>
				<?php endif; ?>

				<?php if ( $ra_tours->have_posts() ) : ?>
					<div class="grid grid--3 grid--editorial" data-more-grid>
						<?php
						while ( $ra_tours->have_posts() ) :
							$ra_tours->the_post();
							get_template_part( 'template-parts/cards/tour', null, array( 'heading' => 'h3' ) );
						endwhile;
						wp_reset_postdata();
						?>
					</div>

					<?php
					$ra_next_url = $ra_paged < $ra_max_page ? add_query_arg(
						array_filter(
							array(
								'q'          => $ra_keyword,
								'diem-den'   => $ra_cat['country'],
								'thoi-luong' => $ra_duration,
								'dia-danh'   => $ra_cat['place'],
								'trang'      => $ra_paged + 1,
							)
						),
						$ra_action
					) : '';
					?>
					<div class="rs-more-wrap" data-more-wrap data-total="<?php echo esc_attr( (string) $ra_total ); ?>" data-label-tpl="<?php echo esc_attr__( 'Đang hiển thị %1$d / %2$d', 'realistic-asia' ); ?>">
						<p class="ts-ideas__note">
							<?php esc_html_e( 'Mọi hành trình đều riêng tư và có thể tinh chỉnh linh hoạt. Báo giá đối tác được gửi kèm trong từng bản đề xuất.', 'realistic-asia' ); ?>
						</p>
						<?php if ( '' !== $ra_next_url ) : ?>
							<a
								class="button button--outline rs-more-btn"
								href="<?php echo esc_url( $ra_next_url ); ?>"
								data-more-btn
								data-loading-label="<?php esc_attr_e( 'Đang tải thêm...', 'realistic-asia' ); ?>"
							>
								<?php esc_html_e( 'Xem thêm hành trình', 'realistic-asia' ); ?>
							</a>
						<?php endif; ?>
						<p class="rs-more-status" data-more-status>
							<?php
							printf(
								/* translators: 1: shown count, 2: total count. */
								esc_html__( 'Đang hiển thị %1$d / %2$d', 'realistic-asia' ),
								$ra_shown,
								$ra_total
							);
							?>
						</p>
					</div>
				<?php else : ?>
					<div class="empty-state">
						<p class="empty-state__title"><?php esc_html_e( 'Không có kết quả phù hợp', 'realistic-asia' ); ?></p>
						<p><?php esc_html_e( 'Thử bỏ bớt bộ lọc, hoặc cho chúng tôi biết mong muốn của bạn.', 'realistic-asia' ); ?></p>
						<p>
							<a class="button button--gold" href="<?php echo esc_url( add_query_arg( 'nhu-cau', $ra_term->slug, $ra_contact ) ); ?>">
								<?php esc_html_e( 'Yêu cầu tư vấn', 'realistic-asia' ); ?>
							</a>
						</p>
					</div>
				<?php endif; ?>
			</div>
		</section>
	<?php endif; ?>

	<?php
	get_template_part(
		'template-parts/global/cta-dark',
		null,
		array(
			'title'       => sprintf(
				/* translators: %s: travel style name. */
				__( 'Đang lên kế hoạch hành trình %s cho khách hàng?', 'realistic-asia' ),
				$ra_title_low
			),
			'primary_url' => add_query_arg( 'nhu-cau', $ra_term->slug, $ra_contact ),
			'phone'       => '+84 977 860 338',
		)
	);
	?>

	<?php if ( ! empty( $ra_nav['styles'] ) ) : ?>
		<section class="band band--ivory ts-more" data-strip>
			<div class="container">
				<header class="ts-more__head">
					<h2 class="ts-more__title"><?php esc_html_e( 'Các phong cách du lịch khác', 'realistic-asia' ); ?></h2>
					<div class="ts-more__actions">
						<a class="editorial-link" href="<?php echo esc_url( $ra_tour_arch ); ?>">
							<?php esc_html_e( 'Tất cả phong cách du lịch', 'realistic-asia' ); ?>
						</a>
						<div class="ts-more__controls" data-strip-controls>
							<button type="button" class="strip-btn" data-strip-prev aria-label="<?php esc_attr_e( 'Trước', 'realistic-asia' ); ?>">
								<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M15 18l-6-6 6-6"/></svg>
							</button>
							<button type="button" class="strip-btn" data-strip-next aria-label="<?php esc_attr_e( 'Sau', 'realistic-asia' ); ?>">
								<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 18l6-6-6-6"/></svg>
							</button>
						</div>
					</div>
				</header>

				<div class="ts-more__track" data-strip-track>
					<?php foreach ( $ra_nav['styles'] as $ra_st ) : ?>
						<?php
						if ( (string) $ra_st['slug'] === $ra_term->slug ) {
							continue;
						}
						$ra_st_term = get_term_by( 'slug', (string) $ra_st['slug'], 'ra_travel_style' );
						$ra_st_img  = ( $ra_st_term instanceof WP_Term ) ? ra_travel_style_image_id( (int) $ra_st_term->term_id ) : 0;
						?>
						<a class="ts-style-card" href="<?php echo esc_url( (string) $ra_st['url'] ); ?>">
							<span class="ts-style-card__media">
								<?php if ( $ra_st_img ) : ?>
									<?php ra_image( $ra_st_img, 'ra-card' ); ?>
								<?php endif; ?>
							</span>
							<span class="ts-style-card__label"><?php echo esc_html( (string) $ra_st['name'] ); ?></span>
						</a>
					<?php endforeach; ?>
				</div>
			</div>
		</section>
	<?php endif; ?>
</main>
<?php
get_footer();
