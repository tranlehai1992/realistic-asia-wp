<?php
/**
 * Destinations index archive — 1-to-1 parity with realisticasia.com/destinations:
 * - Centered patterned editorial header ("Asia through local eyes")
 * - 4-column Warm Stone trust metrics bar with hairline dividers
 * - Core Destinations: 2-col crisp white bordered cards with "Our own office"
 *   badge, 2-col Sample Itineraries / Best Time metadata bar, and dual actions
 * - More of Asia: compact 5-column photo grid with title & sample itinerary count
 * - Popular Multi-Country Combinations: seamless 4-column hairline-divided grid
 *   on Warm Stone with "Request a proposal" + "Sample itinerary" links
 * - Deep Forest closing CTA band with "Start an enquiry" + request@realisticasia.com
 *
 * @package RealisticAsia
 */

declare( strict_types = 1 );

get_header();

$ra_lang      = ra_current_lang();
$ra_contact   = ra_get_page_url( 'lien-he', '/lien-he/' );
$ra_tour_arch = get_post_type_archive_link( 'ra_tour' ) ?: home_url( '/hanh-trinh/' );
$ra_multi_url = ra_get_page_url( 'hanh-trinh-lien-tuyen', '' );
if ( '' === $ra_multi_url || home_url( '/' ) === $ra_multi_url ) {
	$ra_multi_url = $ra_tour_arch;
}

$ra_all_q = new WP_Query(
	array(
		'post_type'              => 'ra_destination',
		'post_status'            => 'publish',
		'posts_per_page'         => 30,
		'lang'                   => $ra_lang,
		'no_found_rows'          => true,
		'update_post_term_cache' => false,
		'orderby'                => 'menu_order title',
		'order'                  => 'ASC',
	)
);
$ra_split  = ra_split_core_destinations( $ra_all_q->posts );
$ra_core   = $ra_split['core'];
$ra_more   = $ra_split['more'];
$ra_counts = ra_destination_tour_counts( $ra_all_q->posts, $ra_lang );

// Resolve representative images for Popular Combinations from published destinations.
$ra_thumb_by_slug = array();
foreach ( $ra_all_q->posts as $ra_dp ) {
	$tid = (int) get_post_thumbnail_id( $ra_dp->ID );
	if ( $tid ) {
		$ra_thumb_by_slug[ $ra_dp->post_name ] = $tid;
	}
}
$ra_pick_img = static function ( array $slugs ) use ( $ra_thumb_by_slug ): int {
	foreach ( $slugs as $s ) {
		if ( ! empty( $ra_thumb_by_slug[ $s ] ) ) {
			return $ra_thumb_by_slug[ $s ];
		}
	}
	return 0;
};

$ra_combos = array(
	array(
		'days'        => __( '11–19 ngày', 'realistic-asia' ),
		'title'       => __( 'Việt Nam & Campuchia', 'realistic-asia' ),
		'text'        => __( 'Tuyến kết hợp được ưa chuộng nhất: xuyên Việt từ Bắc vào Nam, tiếp nối quần thể đền đài Angkor kỳ vĩ.', 'realistic-asia' ),
		'img'         => $ra_pick_img( array( 'campuchia', 'cambodia', 'viet-nam', 'vietnam' ) ),
		'enquiry_url' => add_query_arg( 'diem-den', 'Vietnam & Cambodia', $ra_contact ),
		'sample_url'  => $ra_multi_url,
	),
	array(
		'days'        => __( '13–18 ngày', 'realistic-asia' ),
		'title'       => __( 'Việt Nam & Thái Lan', 'realistic-asia' ),
		'text'        => __( 'Những dấu ấn tinh túy của Việt Nam, tiếp nối Bangkok sôi động và kỳ nghỉ biển tại miền Nam Thái Lan.', 'realistic-asia' ),
		'img'         => $ra_pick_img( array( 'thai-lan', 'thailand', 'viet-nam', 'vietnam' ) ),
		'enquiry_url' => add_query_arg( 'diem-den', 'Vietnam & Thailand', $ra_contact ),
		'sample_url'  => $ra_multi_url,
	),
	array(
		'days'        => __( '15–19 ngày', 'realistic-asia' ),
		'title'       => __( 'Việt Nam, Campuchia & Thái Lan', 'realistic-asia' ),
		'text'        => __( 'Hành trình Đông Dương – Đông Nam Á trọn vẹn, vận hành bởi chính đội ngũ văn phòng của chúng tôi tại cả ba nước.', 'realistic-asia' ),
		'img'         => $ra_pick_img( array( 'viet-nam', 'vietnam', 'lao', 'laos' ) ),
		'enquiry_url' => add_query_arg( 'diem-den', 'Vietnam, Cambodia & Thailand', $ra_contact ),
		'sample_url'  => $ra_multi_url,
	),
	array(
		'days'        => __( '14–18 ngày', 'realistic-asia' ),
		'title'       => __( 'Thái Lan & Bali', 'realistic-asia' ),
		'text'        => __( 'Bangkok và miền Bắc Thái Lan, tiếp nối những thửa ruộng bậc thang và bãi biển yên bình tại Bali.', 'realistic-asia' ),
		'img'         => $ra_pick_img( array( 'bali', 'bali-indonesia', 'indonesia', 'thai-lan', 'thailand' ) ),
		'enquiry_url' => add_query_arg( 'diem-den', 'Thailand & Bali', $ra_contact ),
		'sample_url'  => $ra_multi_url,
	),
);
?>
<main id="main" class="site-main" tabindex="-1">
	<header class="page-hero page-hero--editorial band--pat-arches">
		<div class="container">
			<p class="eyebrow eyebrow--gold-ink"><?php esc_html_e( 'Điểm đến', 'realistic-asia' ); ?></p>
			<h1 class="page-hero__title"><?php esc_html_e( 'Châu Á qua góc nhìn bản địa', 'realistic-asia' ); ?></h1>
			<p class="page-hero__lead">
				<?php esc_html_e( 'Bốn điểm đến cốt lõi do chính văn phòng của chúng tôi điều hành tại chỗ cùng mười một điểm đến khắp châu Á. Chọn một quốc gia để xem lịch trình mẫu, lưu trú và cẩm nang, hoặc kết hợp nhiều nước thành một hành trình liền mạch.', 'realistic-asia' ); ?>
			</p>
		</div>
	</header>

	<?php get_template_part( 'template-parts/global/trust-metrics' ); ?>

	<section class="band band--ivory">
		<div class="container">
			<?php if ( ! empty( $ra_core ) ) : ?>
				<div class="dst-core-grid">
					<?php foreach ( $ra_core as $ra_idx => $ra_post ) : ?>
						<?php
						$ra_pid   = (int) $ra_post->ID;
						$ra_pslug = (string) $ra_post->post_name;
						$ra_name  = get_the_title( $ra_pid );
						$ra_sum   = ra_destination_summary( $ra_pslug, $ra_pid );
						$ra_count = max( 1, (int) ( $ra_counts[ $ra_pslug ] ?? 0 ) );
						$ra_best  = ra_destination_best_time_short( $ra_pslug );
						$ra_ask   = add_query_arg( 'diem-den', $ra_name, $ra_contact );
						?>
						<article class="dst-core-card">
							<a class="dst-core-card__media" href="<?php echo esc_url( (string) get_permalink( $ra_pid ) ); ?>" aria-label="<?php echo esc_attr( $ra_name ); ?>">
								<?php if ( has_post_thumbnail( $ra_pid ) ) : ?>
									<?php
									ra_image(
										(int) get_post_thumbnail_id( $ra_pid ),
										'ra-hero',
										$ra_idx < 2 ? array( 'loading' => 'eager' ) : array()
									);
									?>
								<?php endif; ?>
								<span class="dst-core-card__badge"><?php esc_html_e( 'Văn phòng riêng tại chỗ', 'realistic-asia' ); ?></span>
							</a>
							<div class="dst-core-card__body">
								<h2 class="dst-core-card__title">
									<a href="<?php echo esc_url( (string) get_permalink( $ra_pid ) ); ?>"><?php echo esc_html( $ra_name ); ?></a>
								</h2>
								<?php if ( '' !== $ra_sum ) : ?>
									<p class="dst-core-card__text"><?php echo esc_html( $ra_sum ); ?></p>
								<?php endif; ?>

								<dl class="dst-country-meta">
									<div>
										<dt><?php esc_html_e( 'Số lịch trình mẫu', 'realistic-asia' ); ?></dt>
										<dd><?php echo esc_html( (string) $ra_count ); ?></dd>
									</div>
									<div>
										<dt><?php esc_html_e( 'Thời điểm đẹp nhất', 'realistic-asia' ); ?></dt>
										<dd><?php echo esc_html( $ra_best ); ?></dd>
									</div>
								</dl>

								<div class="dst-core-card__actions">
									<a class="editorial-link" href="<?php echo esc_url( (string) get_permalink( $ra_pid ) ); ?>">
										<?php
										printf(
											/* translators: %s: destination name. */
											esc_html__( 'Khám phá %s', 'realistic-asia' ),
											esc_html( $ra_name )
										);
										?>
									</a>
									<a class="dst-card-ask" href="<?php echo esc_url( $ra_ask ); ?>">
										<?php esc_html_e( 'Yêu cầu tư vấn', 'realistic-asia' ); ?>
									</a>
								</div>
							</div>
						</article>
					<?php endforeach; ?>
				</div>
			<?php endif; ?>

			<?php if ( ! empty( $ra_more ) ) : ?>
				<?php
				// Order into column-major pairs so a 2-row horizontal slider shows
				// items 0..4 across row 1 and 5..9 across row 2 on desktop, while any
				// additional destinations (e.g. Myanmar) glide cleanly into col 6+.
				$ra_more_ordered = array();
				$ra_more_total   = count( $ra_more );
				for ( $ra_off = 0; $ra_off < $ra_more_total; $ra_off += 10 ) {
					$ra_slice = array_slice( $ra_more, $ra_off, 10 );
					$ra_half  = (int) ceil( count( $ra_slice ) / 2 );
					for ( $ra_c = 0; $ra_c < $ra_half; $ra_c++ ) {
						$ra_more_ordered[] = $ra_slice[ $ra_c ];
						if ( isset( $ra_slice[ $ra_c + $ra_half ] ) ) {
							$ra_more_ordered[] = $ra_slice[ $ra_c + $ra_half ];
						}
					}
				}
				?>
				<div class="dst-more-strip" data-strip data-strip-paged>
					<div class="dst-section-head dst-section-head--spaced dst-more-strip__head">
						<p class="eyebrow eyebrow--gold-ink dst-section-head__kicker"><?php esc_html_e( 'Khám phá thêm châu Á', 'realistic-asia' ); ?></p>
						<div class="dst-more-strip__controls" data-strip-controls>
							<span class="dst-more-strip__status" data-strip-status aria-live="polite"></span>
							<button type="button" class="strip-btn" data-strip-prev aria-label="<?php esc_attr_e( 'Điểm đến trước', 'realistic-asia' ); ?>">
								<?php echo ra_icon( 'chevron-left', 'ra-icon ra-icon--sm' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG helper. ?>
							</button>
							<button type="button" class="strip-btn" data-strip-next aria-label="<?php esc_attr_e( 'Điểm đến tiếp theo', 'realistic-asia' ); ?>">
								<?php echo ra_icon( 'chevron-right', 'ra-icon ra-icon--sm' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG helper. ?>
							</button>
						</div>
					</div>

					<ul class="dst-more-grid" data-strip-track>
						<?php foreach ( $ra_more_ordered as $ra_post ) : ?>
							<?php
							$ra_pid   = (int) $ra_post->ID;
							$ra_pslug = (string) $ra_post->post_name;
							$ra_name  = get_the_title( $ra_pid );
							$ra_count = max( 1, (int) ( $ra_counts[ $ra_pslug ] ?? 0 ) );
							?>
							<li>
								<a class="dst-more-card" href="<?php echo esc_url( (string) get_permalink( $ra_pid ) ); ?>">
									<span class="dst-more-card__media">
										<?php if ( has_post_thumbnail( $ra_pid ) ) : ?>
											<?php ra_image( (int) get_post_thumbnail_id( $ra_pid ), 'ra-card' ); ?>
										<?php endif; ?>
									</span>
									<strong class="dst-more-card__title"><?php echo esc_html( $ra_name ); ?></strong>
									<small class="dst-more-card__count">
										<?php
										printf(
											/* translators: %d: number of sample itineraries. */
											esc_html( _n( '%d lịch trình mẫu', '%d lịch trình mẫu', $ra_count, 'realistic-asia' ) ),
											$ra_count
										);
										?>
									</small>
								</a>
							</li>
						<?php endforeach; ?>
					</ul>
				</div>
			<?php endif; ?>
		</div>
	</section>

	<section class="band band--stone band--pat-rings">
		<div class="container">
			<header class="band__head band__head--center">
				<p class="eyebrow eyebrow--gold-ink"><?php esc_html_e( 'Hành trình liên tuyến', 'realistic-asia' ); ?></p>
				<h2><?php esc_html_e( 'Các tuyến kết hợp phổ biến', 'realistic-asia' ); ?></h2>
				<p class="lead"><?php esc_html_e( 'Những tuyến liên quốc gia xuất hiện nhiều nhất trong chương trình của chúng tôi — thiết kế trọn gói thành một hành trình duy nhất với một đầu mối phụ trách xuyên suốt.', 'realistic-asia' ); ?></p>
			</header>

			<div class="dst-combos-grid">
				<?php foreach ( $ra_combos as $ra_combo ) : ?>
					<article class="dst-combo-card">
						<a class="dst-combo-card__media" href="<?php echo esc_url( $ra_combo['sample_url'] ); ?>" tabindex="-1" aria-hidden="true">
							<?php if ( ! empty( $ra_combo['img'] ) ) : ?>
								<?php ra_image( (int) $ra_combo['img'], 'ra-card' ); ?>
							<?php endif; ?>
						</a>
						<p class="dst-combo-card__days"><?php echo esc_html( $ra_combo['days'] ); ?></p>
						<h3 class="dst-combo-card__title">
							<a href="<?php echo esc_url( $ra_combo['sample_url'] ); ?>"><?php echo esc_html( $ra_combo['title'] ); ?></a>
						</h3>
						<p class="dst-combo-card__text"><?php echo esc_html( $ra_combo['text'] ); ?></p>
						<div class="dst-combo-card__actions">
							<a class="editorial-link" href="<?php echo esc_url( $ra_combo['enquiry_url'] ); ?>">
								<?php esc_html_e( 'Yêu cầu tư vấn', 'realistic-asia' ); ?>
							</a>
							<a class="dst-card-ask" href="<?php echo esc_url( $ra_combo['sample_url'] ); ?>">
								<?php esc_html_e( 'Lịch trình mẫu', 'realistic-asia' ); ?>
							</a>
						</div>
					</article>
				<?php endforeach; ?>
			</div>

			<p class="band__center-cta">
				<a class="editorial-link" href="<?php echo esc_url( $ra_multi_url ); ?>">
					<?php esc_html_e( 'Xem tất cả hành trình liên tuyến', 'realistic-asia' ); ?>
				</a>
			</p>
		</div>
	</section>

	<?php
	get_template_part(
		'template-parts/global/cta-dark',
		null,
		array(
			'title'           => __( 'Đang lên kế hoạch hành trình liên tuyến?', 'realistic-asia' ),
			'primary_label'   => __( 'Bắt đầu yêu cầu tư vấn', 'realistic-asia' ),
			'primary_url'     => $ra_contact,
			'secondary_label' => 'request@realisticasia.com',
			'secondary_url'   => 'mailto:request@realisticasia.com',
		)
	);
	?>
</main>
<?php
get_footer();
