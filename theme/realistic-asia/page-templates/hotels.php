<?php
/**
 * Template Name: Khách sạn chọn lọc (Hotel Collection)
 *
 * Matches realisticasia.com/hotels:
 * - Centered editorial header ("Where your clients will stay")
 * - Compact 3-stat strip (4 Countries | Inspected on-site | 24-48h Proposal)
 * - 4 Core Country showcase bands (Vietnam, Thailand, Cambodia, Laos) dynamically
 *   pulling real contracted partner hotels & photography from each destination's
 *   WordPress `ra_hotels` meta (46 inspected properties across 4 countries!)
 * - Deep Forest closing CTA band
 *
 * @package RealisticAsia
 */

declare( strict_types = 1 );

get_header();

while ( have_posts() ) :
	the_post();

	$ra_lang    = ra_current_lang();
	$ra_contact = ra_get_page_url( 'lien-he', '/lien-he/' );
	$ra_resp    = ra_get_page_url( 'du-lich-co-trach-nhiem', '/du-lich-co-trach-nhiem/' );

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

	$ra_country_notes = array(
		'vietnam'   => __( 'Khách sạn di sản Pháp cổ tại Hà Nội, du thuyền gỗ sang trọng vịnh Lan Hạ, khu nghỉ dưỡng ven biển Hội An và resort biệt lập Phú Quốc.', 'realistic-asia' ),
		'viet-nam'  => __( 'Khách sạn di sản Pháp cổ tại Hà Nội, du thuyền gỗ sang trọng vịnh Lan Hạ, khu nghỉ dưỡng ven biển Hội An và resort biệt lập Phú Quốc.', 'realistic-asia' ),
		'thailand'  => __( 'Khách sạn ven sông Chao Phraya ở Bangkok, boutique lodge ẩn mình giữa núi rừng Chiang Mai và biệt thự biển Andaman – vịnh Thái Lan.', 'realistic-asia' ),
		'thai-lan'  => __( 'Khách sạn ven sông Chao Phraya ở Bangkok, boutique lodge ẩn mình giữa núi rừng Chiang Mai và biệt thự biển Andaman – vịnh Thái Lan.', 'realistic-asia' ),
		'cambodia'  => __( 'Khu nghỉ dưỡng boutique yên tĩnh gần quần thể Angkor, khách sạn ven sông Phnom Penh và resort đảo sinh thái ngoài khơi Koh Rong.', 'realistic-asia' ),
		'campuchia' => __( 'Khu nghỉ dưỡng boutique yên tĩnh gần quần thể Angkor, khách sạn ven sông Phnom Penh và resort đảo sinh thái ngoài khơi Koh Rong.', 'realistic-asia' ),
		'laos'      => __( 'Biệt thự di sản Đông Dương tại Luang Prabang, eco-lodge hướng dòng Mê Kông và những điểm dừng tĩnh tại giữa núi non miền Bắc.', 'realistic-asia' ),
		'lao'       => __( 'Biệt thự di sản Đông Dương tại Luang Prabang, eco-lodge hướng dòng Mê Kông và những điểm dừng tĩnh tại giữa núi non miền Bắc.', 'realistic-asia' ),
	);
	?>
	<main id="main" class="site-main" tabindex="-1">
		<header class="page-hero page-hero--editorial band--pat-arches">
			<div class="container">
				<p class="eyebrow eyebrow--gold-ink"><?php esc_html_e( 'Bộ sưu tập lưu trú', 'realistic-asia' ); ?></p>
				<h1 class="page-hero__title"><?php esc_html_e( 'Nơi khách hàng của bạn dừng chân nghỉ dưỡng', 'realistic-asia' ); ?></h1>
				<p class="page-hero__lead">
					<?php esc_html_e( 'Khách sạn di sản, eco-lodge bản địa, du thuyền riêng và khu nghỉ dưỡng biển đảo tại Việt Nam, Thái Lan, Campuchia và Lào — tất cả đều được đội ngũ của chúng tôi khảo sát thực tế.', 'realistic-asia' ); ?>
				</p>

				<div class="hotel-stats">
					<div class="hotel-stats__item">
						<strong>4</strong>
						<span><?php esc_html_e( 'Quốc gia cốt lõi', 'realistic-asia' ); ?></span>
					</div>
					<div class="hotel-stats__item">
						<strong><?php esc_html_e( 'Thực địa', 'realistic-asia' ); ?></strong>
						<span><?php esc_html_e( 'Đội ngũ trực tiếp kiểm định', 'realistic-asia' ); ?></span>
					</div>
					<div class="hotel-stats__item">
						<strong>24–48 h</strong>
						<span><?php esc_html_e( 'Gửi đề xuất & giá hợp đồng', 'realistic-asia' ); ?></span>
					</div>
				</div>
			</div>
		</header>

		<section class="band band--ivory">
			<div class="container">
				<?php if ( ! empty( $ra_core ) ) : ?>
					<?php foreach ( $ra_core as $ra_cidx => $ra_dp ) : ?>
						<?php
						$ra_pid       = (int) $ra_dp->ID;
						$ra_pslug     = (string) $ra_dp->post_name;
						$ra_name      = get_the_title( $ra_pid );
						$ra_note      = $ra_country_notes[ $ra_pslug ] ?? ra_destination_summary( $ra_pslug, $ra_pid );
						$ra_hotels    = ra_get_group( 'ra_hotels', $ra_pid );
						$ra_dest_url  = (string) get_permalink( $ra_pid ) . '#where-to-stay';
						$ra_ask_url   = add_query_arg( array( 'nhu-cau' => 'hotels', 'diem-den' => $ra_name ), $ra_contact );
						?>
						<div class="hotel-country-band<?php echo 0 === $ra_cidx ? ' hotel-country-band--first' : ''; ?>">
							<div class="dst-guests__head">
								<div>
									<p class="eyebrow eyebrow--gold-ink">
										<?php
										if ( ! empty( $ra_hotels ) ) {
											printf(
												/* translators: %d: number of inspected partner properties. */
												esc_html__( '%d khách sạn & khu nghỉ đối tác', 'realistic-asia' ),
												count( $ra_hotels )
											);
										} else {
											esc_html_e( 'Kiểm định trực tiếp', 'realistic-asia' );
										}
										?>
									</p>
									<h2><?php echo esc_html( $ra_name ); ?></h2>
									<p class="hotel-country-band__note"><?php echo esc_html( $ra_note ); ?></p>
								</div>
								<div class="hotel-country-band__actions">
									<a class="editorial-link" href="<?php echo esc_url( $ra_dest_url ); ?>">
										<?php
										printf(
											/* translators: %s: destination name. */
											esc_html__( 'Xem bộ sưu tập khách sạn %s', 'realistic-asia' ),
											esc_html( $ra_name )
										);
										?>
									</a>
									<a class="dst-card-ask" href="<?php echo esc_url( $ra_ask_url ); ?>">
										<?php esc_html_e( 'Nhận báo giá khách sạn', 'realistic-asia' ); ?>
									</a>
								</div>
							</div>

							<?php if ( ! empty( $ra_hotels ) ) : ?>
								<div class="dst-stay-grid">
									<?php foreach ( array_slice( $ra_hotels, 0, 4 ) as $ra_h ) : ?>
										<?php
										$ra_hname = trim( (string) ( $ra_h['name'] ?? '' ) );
										$ra_hloc  = trim( (string) ( $ra_h['location'] ?? '' ) );
										$ra_himg  = (int) ( $ra_h['image'] ?? 0 );
										?>
										<a class="dst-stay-card" href="<?php echo esc_url( add_query_arg( array( 'nhu-cau' => 'hotels', 'diem-den' => $ra_name, 'ghi-chu' => $ra_hname ), $ra_contact ) ); ?>">
											<span class="dst-stay-card__media">
												<?php if ( $ra_himg ) : ?>
													<?php ra_image( $ra_himg, 'ra-card' ); ?>
												<?php endif; ?>
											</span>
											<strong class="dst-stay-card__name"><?php echo esc_html( $ra_hname ); ?></strong>
											<?php if ( '' !== $ra_hloc ) : ?>
												<small class="dst-stay-card__loc"><?php echo esc_html( $ra_hloc ); ?></small>
											<?php endif; ?>
										</a>
									<?php endforeach; ?>
								</div>
							<?php endif; ?>
						</div>
					<?php endforeach; ?>
				<?php endif; ?>

				<?php if ( '' !== trim( (string) get_the_content() ) ) : ?>
					<div class="container--narrow prose" style="margin:3.5rem auto 0;">
						<?php the_content(); ?>
					</div>
				<?php endif; ?>
			</div>
		</section>

		<?php
		get_template_part(
			'template-parts/global/cta-dark',
			null,
			array(
				'eyebrow'         => __( 'Bộ sưu tập lưu trú', 'realistic-asia' ),
				'title'           => __( 'Đang tìm hệ thống khách sạn phù hợp cho hành trình đa quốc gia?', 'realistic-asia' ),
				'primary_label'   => __( 'Nhận báo giá khách sạn', 'realistic-asia' ),
				'primary_url'     => add_query_arg( 'nhu-cau', 'hotels', $ra_contact ),
				'secondary_label' => __( 'Tiêu chuẩn lưu trú bền vững', 'realistic-asia' ),
				'secondary_url'   => $ra_resp . '#accommodations',
			)
		);
		?>
	</main>
	<?php
endwhile;

get_footer();
