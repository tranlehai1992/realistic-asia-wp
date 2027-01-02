<?php
/**
 * Template Name: Bộ sưu tập ấn phẩm (Brochures & Sales Kit 2027/28)
 *
 * Upgraded 1-to-1 with realisticasia.com/brochures:
 * 1. Smooth radial lagoon 2-column Book Hero with interactive 3D tilted hardcover
 *    Collection 2027/28 book (`cover-collection-tam-giang.webp`)
 * 2. "The rest of the library" — 3-column shelf of 3D miniature hardcover books
 *    (Hotel Collection, Luxury & Special Interest, Experiences Collection)
 * 3. "A travel guide for each country" — solid warm stone band with split header
 *    and 4-column row of 3D hardcover country guide books (Vietnam, Thailand,
 *    Cambodia, Laos ONLY)
 * 4. Compact horizontal light mist (#d9ded6) Partner CTA bar ("Not working with us yet?")
 *
 * @package RealisticAsia
 */

declare( strict_types = 1 );

get_header();

while ( have_posts() ) :
	the_post();

	$ra_lang       = ra_current_lang();
	$ra_contact    = ra_get_page_url( 'lien-he', '/lien-he/' );
	$ra_tours      = get_post_type_archive_link( 'ra_tour' ) ?: home_url( '/hanh-trinh/' );
	$ra_exps       = get_post_type_archive_link( 'ra_experience' ) ?: home_url( '/trai-nghiem/' );
	$ra_hotels     = ra_get_page_url( 'khach-san', '/khach-san/' );
	$ra_covers     = get_option( 'ra_brochure_covers', array() );
	if ( ! is_array( $ra_covers ) ) {
		$ra_covers = array();
	}

	$ra_luxury_url = '';
	$ra_lux_terms  = get_terms(
		array(
			'taxonomy'   => 'ra_travel_style',
			'slug'       => array( 'luxury', 'nghi-duong-cao-cap', 'cao-cap' ),
			'hide_empty' => false,
			'lang'       => '',
			'number'     => 1,
		)
	);
	if ( is_array( $ra_lux_terms ) && ! empty( $ra_lux_terms ) && ! is_wp_error( $ra_lux_terms ) ) {
		$ra_lux_link = get_term_link( $ra_lux_terms[0] );
		if ( is_string( $ra_lux_link ) ) {
			$ra_luxury_url = $ra_lux_link;
		}
	}
	if ( '' === $ra_luxury_url ) {
		$ra_luxury_url = add_query_arg(
			array(
				'nhu-cau' => 'brochures',
				'ghi-chu' => 'Luxury & Special Interest 2027/28',
			),
			$ra_contact
		);
	}

	$ra_page_cover    = (int) get_post_meta( get_the_ID(), 'ra_cover_image', true );
	$ra_hero_cover_id = (int) ( $ra_covers['collection'] ?? $ra_page_cover );
	if ( $ra_hero_cover_id <= 0 ) {
		$ra_imgs          = ra_get_home_editorial_images();
		$ra_hero_cover_id = ! empty( $ra_imgs['who_tours'] ) ? (int) $ra_imgs['who_tours'] : ra_get_home_hero_image_id();
	}

	$ra_mark_url     = RA_URI . '/assets/img/ra-mark-white.webp';
	$ra_wordmark_url = RA_URI . '/assets/img/ra-wordmark-white.webp';

	$ra_pdf_url = add_query_arg(
		array(
			'as'      => 'agent',
			'nhu-cau' => 'brochures',
			'ghi-chu' => 'The Realistic Asia Collection 2027/28 (White-label PDF)',
		),
		$ra_contact
	);

	$ra_editions = array(
		array(
			'cover_id'   => (int) ( $ra_covers['hotels'] ?? 0 ),
			'book_title' => __( 'Khách sạn', 'realistic-asia' ),
			'book_sub'   => __( 'DANH MỤC KHÁCH SẠN', 'realistic-asia' ),
			'title'      => __( 'Bộ sưu tập Khách sạn', 'realistic-asia' ),
			'text'       => __( '96 khách sạn, eco-lodge và du thuyền được đội ngũ chúng tôi trực tiếp kiểm định theo từng quốc gia.', 'realistic-asia' ),
			'cta'        => __( 'Mở danh mục', 'realistic-asia' ),
			'url'        => ( '' !== $ra_hotels && home_url( '/' ) !== $ra_hotels ) ? $ra_hotels : add_query_arg( 'nhu-cau', 'hotels', $ra_contact ),
		),
		array(
			'cover_id'   => (int) ( $ra_covers['luxury'] ?? 0 ),
			'book_title' => __( 'Thượng lưu', 'realistic-asia' ),
			'book_sub'   => __( 'CHUYÊN ĐỀ ĐẶC QUYỀN', 'realistic-asia' ),
			'title'      => __( 'Nghỉ dưỡng Cao cấp & Chuyên đề', 'realistic-asia' ),
			'text'       => __( 'Điểm lưu trú hiếm có, du thuyền riêng, chăm sóc sức khỏe và ẩm thực tinh tuyển cho du khách sành điệu nhất.', 'realistic-asia' ),
			'cta'        => __( 'Mở danh mục', 'realistic-asia' ),
			'url'        => $ra_luxury_url,
		),
		array(
			'cover_id'   => (int) ( $ra_covers['experiences'] ?? 0 ),
			'book_title' => __( 'Trải nghiệm', 'realistic-asia' ),
			'book_sub'   => __( 'DANH MỤC TRẢI NGHIỆM', 'realistic-asia' ),
			'title'      => __( 'Bộ sưu tập Trải nghiệm', 'realistic-asia' ),
			'text'       => __( 'Khoảng 120 trải nghiệm bản địa tại bốn quốc gia, sẵn sàng lồng ghép vào bất kỳ hành trình nào.', 'realistic-asia' ),
			'cta'        => __( 'Dành cho đối tác Agent Hub', 'realistic-asia' ),
			'url'        => $ra_exps,
		),
	);

	// 4 core countries ONLY (matching live realisticasia.com/brochures).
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

	$ra_guide_cover_map = array(
		'viet-nam'  => (int) ( $ra_covers['guide_vietnam'] ?? 0 ),
		'vietnam'   => (int) ( $ra_covers['guide_vietnam'] ?? 0 ),
		'thai-lan'  => (int) ( $ra_covers['guide_thailand'] ?? 0 ),
		'thailand'  => (int) ( $ra_covers['guide_thailand'] ?? 0 ),
		'campuchia' => (int) ( $ra_covers['guide_cambodia'] ?? 0 ),
		'cambodia'  => (int) ( $ra_covers['guide_cambodia'] ?? 0 ),
		'lao'       => (int) ( $ra_covers['guide_laos'] ?? 0 ),
		'laos'      => (int) ( $ra_covers['guide_laos'] ?? 0 ),
	);
	?>
	<main id="main" class="site-main bro" tabindex="-1">
		<section class="bro-hero">
			<div class="container bro-hero__in">
				<div class="bro-hero__copy">
					<p class="bro-hero__for"><?php esc_html_e( 'Dành cho đối tác lữ hành', 'realistic-asia' ); ?></p>
					<h1 class="bro-hero__title"><?php esc_html_e( 'Đông Nam Á tinh tuyển trong một cuốn ấn phẩm dành cho khách hàng của bạn', 'realistic-asia' ); ?></h1>
					<p class="bro-hero__lede">
						<?php esc_html_e( 'Bộ sưu tập Realistic Asia hội tụ những gì chúng tôi am hiểu sâu sắc nhất tại Việt Nam, Thái Lan, Campuchia và Lào: con người đứng sau từng trải nghiệm, những tuyến đường tĩnh lặng, hệ thống khách sạn tin cậy và năm hành trình sẵn sàng tinh chỉnh.', 'realistic-asia' ); ?>
					</p>
					<div class="bro-hero__actions">
						<a class="button bro-open" href="<?php echo esc_url( $ra_tours ); ?>">
							<?php esc_html_e( 'Mở bộ sưu tập', 'realistic-asia' ); ?>
						</a>
						<a class="bro-link" href="<?php echo esc_url( $ra_pdf_url ); ?>">
							<?php esc_html_e( 'Nhận bản PDF không logo', 'realistic-asia' ); ?>
						</a>
					</div>
					<p class="bro-hero__note"><?php esc_html_e( 'Ấn bản 2027/28. Đọc trực tuyến miễn phí, không cần đăng ký.', 'realistic-asia' ); ?></p>
				</div>

				<a class="bro-cover" href="<?php echo esc_url( $ra_tours ); ?>" aria-label="<?php esc_attr_e( 'Mở Bộ sưu tập Realistic Asia', 'realistic-asia' ); ?>">
					<span class="bro-cover-book">
						<?php if ( $ra_hero_cover_id > 0 ) : ?>
							<?php
							echo wp_get_attachment_image(
								$ra_hero_cover_id,
								'large',
								false,
								array(
									'alt'           => '',
									'loading'       => 'eager',
									'fetchpriority' => 'high',
									'decoding'      => 'async',
								)
							);
							?>
						<?php endif; ?>
						<span class="bro-cover-print">
							<span class="bro-cover-brand">
								<span class="bro-sq">
									<img src="<?php echo esc_url( $ra_mark_url ); ?>" alt="" width="34" height="37" decoding="async">
								</span>
								<img class="bro-wm" src="<?php echo esc_url( $ra_wordmark_url ); ?>" alt="Realistic Asia" width="136" height="15" decoding="async">
							</span>
							<span class="bro-cover-title">
								<?php esc_html_e( 'Bộ sưu tập', 'realistic-asia' ); ?>
								<em>2027/28</em>
							</span>
							<span class="bro-cover-line">VIETNAM, THAILAND, CAMBODIA, LAOS</span>
						</span>
					</span>
				</a>
			</div>
		</section>

		<section class="bro-kit">
			<div class="container">
				<header class="bro-shelf-head">
					<h2 class="bro-h2"><?php esc_html_e( 'Các ấn phẩm khác trong thư viện', 'realistic-asia' ); ?></h2>
					<p><?php esc_html_e( 'Những cuốn danh mục đồng hành cùng Bộ sưu tập chính, dành cho những vị khách có mong muốn chuyên biệt.', 'realistic-asia' ); ?></p>
				</header>

				<ul class="bro-kit-list">
					<?php foreach ( $ra_editions as $ra_ed ) : ?>
						<li>
							<a class="bro-kit-item" href="<?php echo esc_url( $ra_ed['url'] ); ?>">
								<span class="bro-shelf-book">
									<span class="bro-cover-book bro-mini">
										<?php if ( $ra_ed['cover_id'] > 0 ) : ?>
											<?php
											echo wp_get_attachment_image(
												$ra_ed['cover_id'],
												'medium_large',
												false,
												array(
													'alt'      => '',
													'loading'  => 'lazy',
													'decoding' => 'async',
												)
											);
											?>
										<?php endif; ?>
										<span class="bro-cover-print">
											<span class="bro-cover-brand">
												<span class="bro-sq">
													<img src="<?php echo esc_url( $ra_mark_url ); ?>" alt="" width="34" height="37" decoding="async">
												</span>
												<img class="bro-wm" src="<?php echo esc_url( $ra_wordmark_url ); ?>" alt="" width="136" height="15" decoding="async">
											</span>
											<span class="bro-cover-title"><?php echo esc_html( $ra_ed['book_title'] ); ?></span>
											<span class="bro-cover-line"><?php echo esc_html( $ra_ed['book_sub'] ); ?></span>
										</span>
									</span>
								</span>
								<strong><?php echo esc_html( $ra_ed['title'] ); ?></strong>
								<span class="bro-kit-text"><?php echo esc_html( $ra_ed['text'] ); ?></span>
								<span class="bro-kit-cta"><?php echo esc_html( $ra_ed['cta'] ); ?></span>
							</a>
						</li>
					<?php endforeach; ?>
				</ul>
			</div>
		</section>

		<?php if ( ! empty( $ra_core ) ) : ?>
			<section class="bro-guides">
				<div class="container">
					<header class="bro-guides-head">
						<h2 class="bro-h2"><?php esc_html_e( 'Cẩm nang du lịch cho từng quốc gia', 'realistic-asia' ); ?></h2>
						<p><?php esc_html_e( 'Thị thực, mùa đẹp nhất, văn hóa ứng xử và những câu hỏi khách hàng thường đặt ra — được biên soạn như một cuốn sách trên từng trang điểm đến.', 'realistic-asia' ); ?></p>
					</header>

					<ul class="bro-countries">
						<?php foreach ( array_slice( $ra_core, 0, 4 ) as $ra_dp ) : ?>
							<?php
							$ra_pid      = (int) $ra_dp->ID;
							$ra_pslug    = (string) $ra_dp->post_name;
							$ra_name     = get_the_title( $ra_pid );
							$ra_g_img_id = $ra_guide_cover_map[ $ra_pslug ] ?? (int) get_post_thumbnail_id( $ra_pid );
							if ( $ra_g_img_id <= 0 ) {
								$ra_g_img_id = (int) get_post_thumbnail_id( $ra_pid );
							}
							?>
							<li>
								<a
									class="bro-guide-book"
									href="<?php echo esc_url( (string) get_permalink( $ra_pid ) . '#travel-guide' ); ?>"
									aria-label="<?php echo esc_attr( sprintf( /* translators: %s: country name. */ __( 'Mở cẩm nang du lịch %s', 'realistic-asia' ), $ra_name ) ); ?>"
								>
									<span class="bro-shelf-book">
										<span class="bro-cover-book bro-mini">
											<?php if ( $ra_g_img_id > 0 ) : ?>
												<?php
												echo wp_get_attachment_image(
													$ra_g_img_id,
													'medium_large',
													false,
													array(
														'alt'      => '',
														'loading'  => 'lazy',
														'decoding' => 'async',
													)
												);
												?>
											<?php endif; ?>
											<span class="bro-cover-print">
												<span class="bro-cover-brand">
													<span class="bro-sq">
														<img src="<?php echo esc_url( $ra_mark_url ); ?>" alt="" width="34" height="37" decoding="async">
													</span>
													<img class="bro-wm" src="<?php echo esc_url( $ra_wordmark_url ); ?>" alt="" width="136" height="15" decoding="async">
												</span>
												<span class="bro-cover-title"><?php echo esc_html( $ra_name ); ?></span>
												<span class="bro-cover-line"><?php esc_html_e( 'CẨM NANG DU LỊCH', 'realistic-asia' ); ?></span>
											</span>
										</span>
									</span>
								</a>
							</li>
						<?php endforeach; ?>
					</ul>
				</div>
			</section>
		<?php endif; ?>

		<section class="bro-join">
			<div class="container bro-join__in">
				<p>
					<strong><?php esc_html_e( 'Chưa hợp tác cùng chúng tôi?', 'realistic-asia' ); ?></strong>
					<?php esc_html_e( 'Đăng ký Agent Hub để xem giá đại lý, tải bộ PDF không logo và theo dõi mọi đơn đặt dịch vụ.', 'realistic-asia' ); ?>
				</p>
				<a class="button" href="<?php echo esc_url( add_query_arg( array( 'as' => 'agent', 'nhu-cau' => 'partner' ), $ra_contact ) ); ?>">
					<?php esc_html_e( 'Đăng ký làm đối tác', 'realistic-asia' ); ?>
				</a>
			</div>
		</section>
	</main>
	<?php
endwhile;

get_footer();
