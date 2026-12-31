<?php
/**
 * Tour archive matching realisticasia.com/ready-to-book-tours:
 * - Resources sub-navigation tabs (Ready-to-Sell Itineraries | Travel Updates | Insights & Inspiration)
 * - Centered patterned editorial header
 * - Single-row 6-column horizontal filter strip (Search, Country, Length, Style, Includes/Place, Count)
 * - 3-column editorial tour grid with relational country & city filtering
 * - Pagination + Deep Forest closing CTA band
 *
 * @package RealisticAsia
 */

declare( strict_types = 1 );

get_header();

$ra_paged       = max( 1, (int) get_query_var( 'paged' ), isset( $_GET['trang'] ) ? absint( wp_unslash( $_GET['trang'] ) ) : 0 ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
$ra_keyword     = isset( $_GET['q'] ) ? sanitize_text_field( wp_unslash( $_GET['q'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
$ra_destination = isset( $_GET['diem-den'] ) ? sanitize_title( wp_unslash( $_GET['diem-den'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
$ra_duration    = isset( $_GET['thoi-luong'] ) ? sanitize_title( wp_unslash( $_GET['thoi-luong'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
$ra_style       = isset( $_GET['phong-cach'] ) ? sanitize_title( wp_unslash( $_GET['phong-cach'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
$ra_place       = isset( $_GET['dia-danh'] ) ? sanitize_title( wp_unslash( $_GET['dia-danh'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
$ra_lang        = ra_current_lang();
$ra_nav         = ra_get_nav_data();
$ra_tour_url    = get_post_type_archive_link( 'ra_tour' ) ?: home_url( '/hanh-trinh/' );
$ra_stories_url = $ra_nav['stories_url'] ?: home_url( '/cau-chuyen/' );
$ra_news_url    = ra_get_page_url( 'tin-tuc-cap-nhat', '' );
if ( '' === $ra_news_url || home_url( '/' ) === $ra_news_url ) {
	$ra_news_url = $ra_stories_url;
}
$ra_contact = ra_get_page_url( 'lien-he', '/lien-he/' );

$ra_cat = ra_filter_tour_catalogue(
	array(
		'lang'        => $ra_lang,
		'multi_only'  => false,
		'q'           => $ra_keyword,
		'country'     => $ra_destination,
		'length'      => $ra_duration,
		'style'       => $ra_style,
		'place'       => $ra_place,
		'length_mode' => 'multi',
	)
);

$ra_matched  = (array) $ra_cat['matched_ids'];
$ra_total    = count( $ra_matched );
$ra_per_page = 9;
$ra_max_page = max( 1, (int) ceil( $ra_total / $ra_per_page ) );
$ra_paged    = min( $ra_paged, $ra_max_page );
$ra_page_ids = array_slice( $ra_matched, ( $ra_paged - 1 ) * $ra_per_page, $ra_per_page );
$ra_shown    = min( $ra_total, $ra_paged * $ra_per_page );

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

$ra_has_filters = ( '' !== $ra_keyword || '' !== $ra_cat['country'] || '' !== $ra_duration || '' !== $ra_cat['style'] || '' !== $ra_cat['place'] );
?>
<main id="main" class="site-main" tabindex="-1">
	<nav class="subnav-tabs" aria-label="<?php esc_attr_e( 'Tài nguyên cho đối tác', 'realistic-asia' ); ?>">
		<div class="container subnav-tabs__inner">
			<a class="is-active" href="<?php echo esc_url( $ra_tour_url ); ?>" aria-current="page">
				<?php esc_html_e( 'Hành trình sẵn sàng triển khai', 'realistic-asia' ); ?>
			</a>
			<a href="<?php echo esc_url( $ra_news_url ); ?>">
				<?php esc_html_e( 'Tin tức & Cập nhật', 'realistic-asia' ); ?>
			</a>
			<a href="<?php echo esc_url( $ra_stories_url ); ?>">
				<?php esc_html_e( 'Góc nhìn & Cảm hứng', 'realistic-asia' ); ?>
			</a>
		</div>
	</nav>

	<header class="page-hero page-hero--editorial band--pat-arches">
		<div class="container">
			<p class="eyebrow eyebrow--gold-ink"><?php esc_html_e( 'Dành cho đối tác lữ hành', 'realistic-asia' ); ?></p>
			<h1 class="page-hero__title"><?php esc_html_e( 'Hành trình sẵn sàng triển khai', 'realistic-asia' ); ?></h1>
			<p class="page-hero__lead">
				<?php esc_html_e( 'Những hành trình riêng tư được đội ngũ bản địa vận hành mỗi mùa. Sử dụng nguyên bản hoặc yêu cầu chúng tôi tinh chỉnh hoàn toàn theo khách hàng của bạn.', 'realistic-asia' ); ?>
			</p>
		</div>
	</header>

	<section class="band band--ivory band--tight-top">
		<div class="container">
			<form class="filter-strip filter-strip--5" method="get" action="<?php echo esc_url( $ra_tour_url ); ?>" role="search">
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
					<span class="filter-strip__label"><?php esc_html_e( 'Phong cách', 'realistic-asia' ); ?></span>
					<select name="phong-cach" onchange="this.form.submit()">
						<option value=""><?php esc_html_e( 'Mọi phong cách', 'realistic-asia' ); ?></option>
						<?php foreach ( $ra_cat['styles'] as $ra_sk => $ra_si ) : ?>
							<option value="<?php echo esc_attr( (string) $ra_sk ); ?>" <?php selected( (string) $ra_cat['style'], (string) $ra_sk ); ?>>
								<?php echo esc_html( $ra_si['label'] . ' (' . $ra_si['count'] . ')' ); ?>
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
					<a class="editorial-link" href="<?php echo esc_url( $ra_tour_url ); ?>">
						<?php esc_html_e( 'Xóa bộ lọc', 'realistic-asia' ); ?>
					</a>
				</p>
			<?php endif; ?>

			<?php if ( $ra_tours->have_posts() ) : ?>
				<div class="grid grid--3 grid--editorial" data-more-grid>
					<?php
					while ( $ra_tours->have_posts() ) :
						$ra_tours->the_post();
						get_template_part( 'template-parts/cards/tour', null, array( 'heading' => 'h2' ) );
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
							'phong-cach' => $ra_cat['style'],
							'dia-danh'   => $ra_cat['place'],
							'trang'      => $ra_paged + 1,
						)
					),
					$ra_tour_url
				) : '';
				?>
				<div class="rs-more-wrap" data-more-wrap data-total="<?php echo esc_attr( (string) $ra_total ); ?>" data-label-tpl="<?php echo esc_attr__( 'Đang hiển thị %1$d / %2$d', 'realistic-asia' ); ?>">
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
						<a class="button button--gold" href="<?php echo esc_url( $ra_contact ); ?>">
							<?php esc_html_e( 'Yêu cầu tư vấn', 'realistic-asia' ); ?>
						</a>
					</p>
				</div>
			<?php endif; ?>
		</div>
	</section>

	<?php get_template_part( 'template-parts/global/cta-dark' ); ?>
</main>
<?php
get_footer();
