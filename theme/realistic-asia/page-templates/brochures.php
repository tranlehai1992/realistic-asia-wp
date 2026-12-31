<?php
/**
 * Template Name: Bộ sưu tập ấn phẩm (Brochures & Sales Kit 2027/28)
 *
 * Matches realisticasia.com/brochures:
 * - Deep Forest 2-column Book Hero ("Southeast Asia, bound in one book for your clients")
 *   with framed editorial Collection 2027/28 cover right
 * - "The rest of the library" 3-edition catalogue (Collection, Hotels, Luxury)
 * - "A travel guide for each country" linking directly to published WP destinations
 * - Deep Forest closing CTA band
 *
 * @package RealisticAsia
 */

declare( strict_types = 1 );

get_header();

while ( have_posts() ) :
	the_post();

	$ra_lang     = ra_current_lang();
	$ra_contact  = ra_get_page_url( 'lien-he', '/lien-he/' );
	$ra_tours    = get_post_type_archive_link( 'ra_tour' ) ?: home_url( '/hanh-trinh/' );
	$ra_hotels   = ra_get_page_url( 'khach-san', '' );
	$ra_imgs     = ra_get_home_editorial_images();
	$ra_cover_id = ! empty( $ra_imgs['who_tours'] ) ? (int) $ra_imgs['who_tours'] : ra_get_home_hero_image_id();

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
	$ra_split  = ra_split_core_destinations( $ra_dests_q->posts );
	$ra_guides = array_merge( $ra_split['core'], $ra_split['more'] );

	$ra_editions = array(
		array(
			'tag'   => __( 'Ấn phẩm 2027/28', 'realistic-asia' ),
			'title' => __( 'Bộ sưu tập Realistic Asia', 'realistic-asia' ),
			'text'  => __( 'Tổng hợp các hành trình tiêu biểu, trải nghiệm độc quyền và điểm dừng chân chọn lọc tại Việt Nam, Thái Lan, Campuchia và Lào.', 'realistic-asia' ),
			'cta'   => __( 'Nhận bản PDF không logo', 'realistic-asia' ),
			'url'   => add_query_arg( 'nhu-cau', 'brochures', $ra_contact ),
		),
		array(
			'tag'   => __( 'Cẩm nang lưu trú', 'realistic-asia' ),
			'title' => __( 'Danh mục khách sạn & khu nghỉ chọn lọc', 'realistic-asia' ),
			'text'  => __( 'Tuyển tập khách sạn di sản, boutique lodge và khu nghỉ dưỡng bền vững đã được bốn văn phòng của chúng tôi kiểm định trực tiếp.', 'realistic-asia' ),
			'cta'   => __( 'Khám phá khách sạn', 'realistic-asia' ),
			'url'   => ( '' !== $ra_hotels && home_url( '/' ) !== $ra_hotels ) ? $ra_hotels : add_query_arg( 'nhu-cau', 'hotels', $ra_contact ),
		),
		array(
			'tag'   => __( 'Hành trình cao cấp', 'realistic-asia' ),
			'title' => __( 'Bộ sưu tập Nghỉ dưỡng & Trải nghiệm Cao cấp', 'realistic-asia' ),
			'text'  => __( 'Những hành trình riêng tư kín đáo với chuyên cơ, du thuyền riêng và các cuộc gặp gỡ đặc quyền dành cho khách hàng thượng lưu.', 'realistic-asia' ),
			'cta'   => __( 'Nhận ấn phẩm cao cấp', 'realistic-asia' ),
			'url'   => add_query_arg( 'nhu-cau', 'brochures', $ra_contact ),
		),
	);
	?>
	<main id="main" class="site-main" tabindex="-1">
		<header class="brochure-hero band--pat-scales">
			<div class="container brochure-hero__grid">
				<div class="brochure-hero__copy">
					<p class="eyebrow eyebrow--gold"><?php esc_html_e( 'Dành cho đối tác lữ hành', 'realistic-asia' ); ?></p>
					<h1 class="brochure-hero__title"><?php esc_html_e( 'Đông Nam Á tinh tuyển trong một cuốn ấn phẩm dành cho khách hàng của bạn', 'realistic-asia' ); ?></h1>
					<p class="brochure-hero__lead">
						<?php esc_html_e( 'Bộ sưu tập Realistic Asia hội tụ những gì chúng tôi am hiểu sâu sắc nhất tại Việt Nam, Thái Lan, Campuchia và Lào: con người bản địa, những tuyến đường ít đông đúc, khách sạn tin cậy và các hành trình sẵn sàng tinh chỉnh.', 'realistic-asia' ); ?>
					</p>
					<div class="dst-hero__actions">
						<a class="button button--gold" href="<?php echo esc_url( $ra_tours ); ?>">
							<?php esc_html_e( 'Mở bộ sưu tập hành trình', 'realistic-asia' ); ?>
						</a>
						<a class="hero__ghost-link" href="<?php echo esc_url( add_query_arg( 'nhu-cau', 'brochures', $ra_contact ) ); ?>">
							<?php esc_html_e( 'Nhận bản PDF không logo (White-label)', 'realistic-asia' ); ?>
						</a>
					</div>
					<p class="brochure-hero__note"><?php esc_html_e( 'Ấn bản 2027/28. Đọc trực tuyến miễn phí hoặc yêu cầu bản PDF chia sẻ trực tiếp cho khách hàng.', 'realistic-asia' ); ?></p>
				</div>

				<div class="brochure-hero__book">
					<div class="brochure-book">
						<?php if ( $ra_cover_id ) : ?>
							<?php ra_image( $ra_cover_id, 'ra-portrait' ); ?>
						<?php endif; ?>
						<div class="brochure-book__overlay">
							<div class="brochure-book__top">
								<img src="<?php echo esc_url( RA_URI . '/assets/img/ra-mark-white.webp' ); ?>" alt="" width="34" height="37" decoding="async">
								<img src="<?php echo esc_url( RA_URI . '/assets/img/ra-wordmark-white.webp' ); ?>" alt="Realistic Asia" width="136" height="15" decoding="async">
							</div>
							<div class="brochure-book__bottom">
								<p class="brochure-book__ttl"><?php esc_html_e( 'Bộ sưu tập', 'realistic-asia' ); ?></p>
								<p class="brochure-book__yr">2027/28</p>
								<p class="brochure-book__sub">VIETNAM, THAILAND, CAMBODIA, LAOS</p>
							</div>
						</div>
					</div>
				</div>
			</div>
		</header>

		<section class="band band--ivory">
			<div class="container">
				<header class="band__head band__head--center">
					<p class="eyebrow eyebrow--gold-ink"><?php esc_html_e( 'Thư viện đối tác', 'realistic-asia' ); ?></p>
					<h2><?php esc_html_e( 'Các ấn phẩm trong bộ Sales Kit 2027/28', 'realistic-asia' ); ?></h2>
				</header>

				<div class="svc-handles-grid">
					<?php foreach ( $ra_editions as $ra_ed ) : ?>
						<article class="brochure-edition">
							<p class="card__kicker"><?php echo esc_html( $ra_ed['tag'] ); ?></p>
							<h3><?php echo esc_html( $ra_ed['title'] ); ?></h3>
							<p><?php echo esc_html( $ra_ed['text'] ); ?></p>
							<a class="editorial-link" href="<?php echo esc_url( $ra_ed['url'] ); ?>">
								<?php echo esc_html( $ra_ed['cta'] ); ?>
							</a>
						</article>
					<?php endforeach; ?>
				</div>
			</div>
		</section>

		<?php if ( ! empty( $ra_guides ) ) : ?>
			<section class="band band--stone band--pat-rings">
				<div class="container">
					<header class="band__head band__head--center">
						<p class="eyebrow eyebrow--gold-ink"><?php esc_html_e( 'Cẩm nang điểm đến', 'realistic-asia' ); ?></p>
						<h2><?php esc_html_e( 'Cẩm nang chi tiết cho từng quốc gia', 'realistic-asia' ); ?></h2>
					</header>
					<div class="dst-stay-grid">
						<?php foreach ( $ra_guides as $ra_dp ) : ?>
							<?php
							$ra_pid   = (int) $ra_dp->ID;
							$ra_pslug = (string) $ra_dp->post_name;
							$ra_name  = get_the_title( $ra_pid );
							$ra_ch    = ra_get_group( 'ra_travel_guide', $ra_pid );
							?>
							<a class="dst-stay-card" href="<?php echo esc_url( (string) get_permalink( $ra_pid ) . '#travel-guide' ); ?>">
								<span class="dst-stay-card__media">
									<?php if ( has_post_thumbnail( $ra_pid ) ) : ?>
										<?php ra_image( (int) get_post_thumbnail_id( $ra_pid ), 'ra-card' ); ?>
									<?php endif; ?>
								</span>
								<strong class="dst-stay-card__name"><?php echo esc_html( $ra_name ); ?></strong>
								<small class="dst-stay-card__loc">
									<?php
									if ( ! empty( $ra_ch ) ) {
										printf(
											/* translators: %d: chapter count. */
											esc_html__( 'Cẩm nang %d chương', 'realistic-asia' ),
											count( $ra_ch )
										);
									} else {
										echo esc_html( ra_destination_tagline( $ra_pslug ) );
									}
									?>
								</small>
							</a>
						<?php endforeach; ?>
					</div>
				</div>
			</section>
		<?php endif; ?>

		<?php
		get_template_part(
			'template-parts/global/cta-dark',
			null,
			array(
				'title'         => __( 'Cần bộ ấn phẩm PDF không logo để gửi cho khách hàng?', 'realistic-asia' ),
				'primary_label' => __( 'Nhận trọn bộ Sales Kit', 'realistic-asia' ),
				'primary_url'   => add_query_arg( 'nhu-cau', 'brochures', $ra_contact ),
			)
		);
		?>
	</main>
	<?php
endwhile;

get_footer();
