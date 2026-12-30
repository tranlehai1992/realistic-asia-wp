<?php
/**
 * Homepage.
 *
 * Structured directly to the editorial band rhythm of realisticasia.com on top
 * of the Realistic Asia design tokens (DESIGN.md):
 * 1. Full-bleed Hero with inline search & dual CTAs
 * 2. Why Partner With Us — 3 unboxed editorial pillars (cream patterned)
 * 3. Our Philosophy — Asia Beyond the Ordinary (Deep Forest 55/45 split)
 * 4. How We Design — The Art of Tailor-Made Travel (cream fading to photo right)
 * 5. Asia Through Local Eyes — 4x2 flush photo-overlay destinations grid (Deep Forest)
 * 6. Signature Experiences — Split spotlight card + horizontal strip (cream)
 * 7. Who We Are, and How We Work — 6-column portrait card row (Deep Forest)
 * 8. What We Arrange (01-06 numbered list) + Curated Sample Tours (cream patterned)
 * 9. Closing Intent Banner — Full-bleed Halong Bay with gold rules & intent selector
 * 10. Travel Trade & Commitment strip
 *
 * @package RealisticAsia
 */

declare( strict_types = 1 );

get_header();

$ra_lang       = ra_current_lang();
$ra_nav        = ra_get_nav_data();
$ra_hero_image = ra_get_home_hero_image_id();
$ra_imgs       = ra_get_home_editorial_images();
$ra_contact    = ra_get_page_url( 'lien-he', '/lien-he/' );
$ra_about      = ra_get_page_url( 'gioi-thieu', '/gioi-thieu/' );
$ra_resp       = ra_get_page_url( 'du-lich-co-trach-nhiem', '/du-lich-co-trach-nhiem/' );

$ra_destinations = new WP_Query(
	array(
		'post_type'              => 'ra_destination',
		'posts_per_page'         => 8,
		'post_status'            => 'publish',
		'lang'                   => $ra_lang,
		'no_found_rows'          => true,
		'update_post_term_cache' => false,
		'orderby'                => 'menu_order title',
		'order'                  => 'ASC',
	)
);

$ra_experiences_q = new WP_Query(
	array(
		'post_type'              => 'ra_experience',
		'posts_per_page'         => 6,
		'post_status'            => 'publish',
		'lang'                   => $ra_lang,
		'no_found_rows'          => true,
		'update_post_term_cache' => false,
	)
);
$ra_experiences   = $ra_experiences_q->posts;

// Prefer the Ba Vi tea-leaves experience as the featured spotlight card, matching realisticasia.com.
$ra_spotlight = null;
$ra_more_exps = array();
foreach ( $ra_experiences as $ra_exp ) {
	if ( null === $ra_spotlight && ( false !== strpos( $ra_exp->post_name, 'ba-vi' ) || false !== strpos( $ra_exp->post_name, 'bavi' ) ) ) {
		$ra_spotlight = $ra_exp;
	} else {
		$ra_more_exps[] = $ra_exp;
	}
}
if ( null === $ra_spotlight && ! empty( $ra_more_exps ) ) {
	$ra_spotlight = array_shift( $ra_more_exps );
}

$ra_tours = new WP_Query(
	array(
		'post_type'      => 'ra_tour',
		'posts_per_page' => 3,
		'post_status'    => 'publish',
		'lang'           => $ra_lang,
		'no_found_rows'  => true,
		'orderby'        => 'menu_order date',
		'order'          => 'ASC',
	)
);

$ra_pillars = array(
	array(
		'icon'  => 'compass',
		'title' => __( 'Đội ngũ bản địa, am hiểu thực tế', 'realistic-asia' ),
		'text'  => __( 'Mỗi hành trình được thiết kế theo sở thích, phong cách và kỳ vọng riêng bởi những chuyên gia sống và làm việc trực tiếp tại Hà Nội, Bangkok, Siem Reap và Luang Prabang — kết hợp sáng tạo với trải nghiệm thực địa để vượt xa lối mòn thông thường.', 'realistic-asia' ),
	),
	array(
		'icon'  => 'user',
		'title' => __( 'Một chuyên gia đồng hành xuyên suốt', 'realistic-asia' ),
		'text'  => __( 'Từ cuộc trao đổi ý tưởng đầu tiên đến lúc kết thúc chuyến đi, một chuyên gia riêng theo sát từng yêu cầu và điều chỉnh linh hoạt theo nhịp của bạn.', 'realistic-asia' ),
	),
	array(
		'icon'  => 'clock',
		'title' => __( 'Đề xuất nhanh, hỗ trợ 24/7 tại điểm đến', 'realistic-asia' ),
		'text'  => __( 'Lịch trình cá nhân hóa minh bạch, xác nhận dịch vụ trực tiếp cùng nhà cung cấp địa phương và đường dây hỗ trợ 24/7 trong suốt hành trình.', 'realistic-asia' ),
	),
);

$ra_who_cards = array(
	array(
		'label' => __( 'Câu chuyện', 'realistic-asia' ),
		'url'   => $ra_about,
		'img'   => $ra_imgs['who_story'],
	),
	array(
		'label' => __( 'Hành trình mẫu', 'realistic-asia' ),
		'url'   => $ra_nav['tour_archive'] ?: home_url( '/hanh-trinh/' ),
		'img'   => $ra_imgs['who_tours'],
	),
	array(
		'label' => __( 'Du lịch có trách nhiệm', 'realistic-asia' ),
		'url'   => $ra_resp,
		'img'   => $ra_imgs['who_resp'],
	),
	array(
		'label' => __( 'Câu chuyện hành trình', 'realistic-asia' ),
		'url'   => $ra_nav['stories_url'] ?: home_url( '/cau-chuyen/' ),
		'img'   => $ra_imgs['who_blog'],
	),
	array(
		'label' => __( 'Dự án cộng đồng', 'realistic-asia' ),
		'url'   => $ra_nav['project_archive'] ?: home_url( '/du-an-cong-dong/' ),
		'img'   => $ra_imgs['who_proj'],
	),
	array(
		'label' => __( 'Liên hệ tư vấn', 'realistic-asia' ),
		'url'   => $ra_contact,
		'img'   => $ra_imgs['who_contact'],
	),
);

$ra_style_urls = array();
foreach ( $ra_nav['styles'] as $ra_st ) {
	$ra_style_urls[ $ra_st['slug'] ] = $ra_st['url'];
}

$ra_services = array(
	array(
		'num'   => '01',
		'title' => __( 'Hành trình riêng (Tailor-Made FIT)', 'realistic-asia' ),
		'text'  => __( 'Lịch trình thiết kế từ đầu theo nhịp đi, sở thích và quỹ thời gian của từng du khách.', 'realistic-asia' ),
		'url'   => $ra_nav['tour_archive'] ?: $ra_contact,
	),
	array(
		'num'   => '02',
		'title' => __( 'Nghỉ dưỡng cao cấp & Boutique', 'realistic-asia' ),
		'text'  => __( 'Khách sạn di sản, du thuyền chọn lọc, hướng dẫn viên riêng và những điểm chạm kín đáo.', 'realistic-asia' ),
		'url'   => $ra_style_urls['luxury'] ?? ( $ra_nav['tour_archive'] ?: $ra_contact ),
	),
	array(
		'num'   => '03',
		'title' => __( 'Du lịch gia đình & Nhóm riêng', 'realistic-asia' ),
		'text'  => __( 'Cân bằng chặng di chuyển, trải nghiệm đa thế hệ và một đầu mối điều phối trọn vẹn.', 'realistic-asia' ),
		'url'   => $ra_style_urls['family'] ?? ( $ra_nav['tour_archive'] ?: $ra_contact ),
	),
	array(
		'num'   => '04',
		'title' => __( 'MICE & Sự kiện doanh nghiệp', 'realistic-asia' ),
		'text'  => __( 'Hội nghị, du lịch khen thưởng và sự kiện trọn gói từ địa điểm đến vận hành tại chỗ.', 'realistic-asia' ),
		'url'   => $ra_style_urls['mice'] ?? $ra_contact,
	),
	array(
		'num'   => '05',
		'title' => __( 'Hành trình văn hóa & Giáo dục', 'realistic-asia' ),
		'text'  => __( 'Chương trình học tập thực địa, giao lưu cộng đồng với mục tiêu rõ ràng và an toàn.', 'realistic-asia' ),
		'url'   => $ra_style_urls['culture-and-history'] ?? $ra_contact,
	),
	array(
		'num'   => '06',
		'title' => __( 'Chăm sóc & Điều hành tại điểm đến', 'realistic-asia' ),
		'text'  => __( 'Đội ngũ địa phương đồng hành 24/7 từ lúc đón sân bay cho tới khi kết thúc hành trình.', 'realistic-asia' ),
		'url'   => $ra_contact,
	),
);

$ra_home_search_action = ( 'en' === $ra_lang ) ? home_url( '/en/' ) : home_url( '/' );
?>

<main id="main" class="site-main" tabindex="-1">
	<!-- 1. Hero Banner with inline search & dual editorial actions -->
	<section class="hero hero--home">
		<?php if ( $ra_hero_image ) : ?>
			<div class="hero__media">
				<?php
				ra_image(
					$ra_hero_image,
					'ra-hero',
					array(
						'fetchpriority' => 'high',
						'loading'       => 'eager',
						'decoding'      => 'sync',
					)
				);
				?>
			</div>
		<?php endif; ?>

		<div class="container hero__inner">
			<h1 class="hero__title hero__title--editorial">
				<?php
				echo wp_kses(
					__( 'Nghệ thuật kiến tạo <em>hành trình riêng tại châu Á.</em>', 'realistic-asia' ),
					array( 'em' => array() )
				);
				?>
			</h1>
			<p class="hero__lead">
				<?php esc_html_e( 'Đối tác điều hành bản địa tại Đông Nam Á từ năm 2011 — thiết kế hành trình riêng dựa trên am hiểu thực tế, những kết nối chân thành và trải nghiệm chọn lọc.', 'realistic-asia' ); ?>
			</p>

			<form class="hero-search" role="search" method="get" action="<?php echo esc_url( $ra_home_search_action ); ?>">
				<label class="screen-reader-text" for="hero-search-input">
					<?php esc_html_e( 'Tìm điểm đến hoặc hành trình', 'realistic-asia' ); ?>
				</label>
				<span class="hero-search__icon" aria-hidden="true">
					<?php echo ra_icon( 'search', 'ra-icon ra-icon--sm' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG helper. ?>
				</span>
				<input
					id="hero-search-input"
					class="hero-search__input"
					type="search"
					name="s"
					placeholder="<?php esc_attr_e( 'Tìm điểm đến hoặc hành trình', 'realistic-asia' ); ?>"
					autocomplete="off"
				>
				<button type="submit" class="hero-search__submit" aria-label="<?php esc_attr_e( 'Tìm kiếm', 'realistic-asia' ); ?>">
					<span class="hero-search__submit-label"><?php esc_html_e( 'Tìm kiếm', 'realistic-asia' ); ?></span>
					<?php echo ra_icon( 'arrow-right', 'ra-icon ra-icon--sm' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG helper. ?>
				</button>
			</form>

			<div class="hero__actions">
				<a class="button button--gold hero__cta" href="<?php echo esc_url( $ra_contact ); ?>">
					<?php esc_html_e( 'Thiết kế hành trình', 'realistic-asia' ); ?>
				</a>
				<?php if ( $ra_nav['tour_archive'] ) : ?>
					<a class="button button--outline-light hero__cta" href="<?php echo esc_url( $ra_nav['tour_archive'] ); ?>">
						<?php esc_html_e( 'Xem hành trình gợi ý', 'realistic-asia' ); ?>
					</a>
				<?php endif; ?>
			</div>
		</div>
	</section>

	<!-- 2. Value Proposition Band — 3 centered editorial pillars with circular khaki icons -->
	<section class="band band--ivory band--pat-arches">
		<div class="container">
			<header class="band__head band__head--center">
				<p class="eyebrow eyebrow--gold-ink"><?php esc_html_e( 'Vì sao đồng hành cùng chúng tôi', 'realistic-asia' ); ?></p>
				<h2><?php esc_html_e( 'Đội ngũ bản địa như cánh tay nối dài cho hành trình của bạn', 'realistic-asia' ); ?></h2>
				<p class="lead"><?php esc_html_e( 'Dù bạn đang lên kế hoạch cho chuyến đi trong mơ của gia đình hay tìm kiếm đối tác điều hành tin cậy tại châu Á, đội ngũ của chúng tôi luôn giúp mọi chặng đi nhẹ nhàng và trọn vẹn.', 'realistic-asia' ); ?></p>
			</header>

			<div class="pillars-grid">
				<?php foreach ( $ra_pillars as $ra_pillar ) : ?>
					<div class="pillar">
						<span class="pillar__icon" aria-hidden="true">
							<?php echo ra_icon( $ra_pillar['icon'], 'ra-icon' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG helper. ?>
						</span>
						<h3 class="pillar__title"><?php echo esc_html( $ra_pillar['title'] ); ?></h3>
						<p class="pillar__text"><?php echo esc_html( $ra_pillar['text'] ); ?></p>
					</div>
				<?php endforeach; ?>
			</div>
		</div>
	</section>

	<!-- 3. Brand Philosophy Band — Deep Forest 55/45 split -->
	<section class="band band--forest band--pat-scales">
		<div class="container">
			<div class="split-story">
				<div class="split-story__media">
					<?php if ( ! empty( $ra_imgs['philosophy'] ) ) : ?>
						<?php ra_image( (int) $ra_imgs['philosophy'], 'ra-hero' ); ?>
					<?php endif; ?>
				</div>
				<div class="split-story__body">
					<p class="eyebrow eyebrow--gold"><?php esc_html_e( 'Triết lý của chúng tôi', 'realistic-asia' ); ?></p>
					<h2><?php esc_html_e( 'Châu Á vượt xa những điểm quen thuộc', 'realistic-asia' ); ?></h2>
					<p><?php esc_html_e( 'Tại Realistic Asia, các chuyên gia bản địa thiết kế những hành trình riêng và trải nghiệm độc quyền giúp du khách chạm vào bản sắc thật của từng vùng đất — không vội vã, không rập khuôn.', 'realistic-asia' ); ?></p>
					<a class="editorial-link editorial-link--light" href="<?php echo esc_url( $ra_about ); ?>">
						<?php esc_html_e( 'Câu chuyện & triết lý', 'realistic-asia' ); ?>
					</a>
				</div>
			</div>
		</div>
	</section>

	<!-- 4. Tailor-Made Design Band — Cream left fading into full-bleed photo right -->
	<section class="tailor-band">
		<?php if ( ! empty( $ra_imgs['tailor'] ) ) : ?>
			<div class="tailor-band__media" aria-hidden="true">
				<?php ra_image( (int) $ra_imgs['tailor'], 'ra-hero' ); ?>
			</div>
		<?php endif; ?>
		<div class="container tailor-band__inner">
			<div class="tailor-band__body">
				<p class="eyebrow eyebrow--gold-ink"><?php esc_html_e( 'Cách chúng tôi thiết kế', 'realistic-asia' ); ?></p>
				<h2><?php esc_html_e( 'Nghệ thuật của hành trình thiết kế riêng', 'realistic-asia' ); ?></h2>
				<p><?php esc_html_e( 'Chúng tôi tin rằng những chuyến đi đáng nhớ nhất đến từ sự kết nối chân thành với con người, văn hóa và truyền thống địa phương.', 'realistic-asia' ); ?></p>
				<p><?php esc_html_e( 'Mọi hành trình chúng tôi dựng nên đều được tinh chỉnh kỹ lưỡng theo nhịp đi và mong muốn của bạn để đưa những kết nối ấy vào đời thực.', 'realistic-asia' ); ?></p>
				<a class="editorial-link" href="<?php echo esc_url( $ra_nav['tour_archive'] ?: $ra_contact ); ?>">
					<?php esc_html_e( 'Khám phá hành trình thiết kế riêng', 'realistic-asia' ); ?>
				</a>
			</div>
		</div>
	</section>

	<!-- 5. Destinations Grid — 4x2 edge-to-edge photo tiles on Deep Forest -->
	<?php if ( $ra_destinations->have_posts() ) : ?>
		<section class="band band--forest band--pat-lattice">
			<div class="container">
				<header class="band__head band__head--center">
					<h2><?php esc_html_e( 'Châu Á qua góc nhìn bản địa', 'realistic-asia' ); ?></h2>
					<p class="lead"><?php esc_html_e( 'Mỗi điểm đến đều mang cá tính, văn hóa và câu chuyện riêng. Khám phá những vùng đất khơi nguồn cho các hành trình của chúng tôi khắp châu Á.', 'realistic-asia' ); ?></p>
				</header>

				<div class="dest-mosaic">
					<?php
					while ( $ra_destinations->have_posts() ) :
						$ra_destinations->the_post();
						$ra_d_slug  = (string) get_post_field( 'post_name', get_the_ID() );
						$ra_d_title = trim( (string) preg_replace( '/\s*\([^)]*\)/', '', (string) get_the_title() ) );
						?>
						<article class="dest-tile">
							<?php if ( has_post_thumbnail() ) : ?>
								<div class="dest-tile__media" aria-hidden="true">
									<?php ra_card_thumbnail(); ?>
								</div>
							<?php endif; ?>
							<div class="dest-tile__content">
								<p class="dest-tile__tag"><?php echo esc_html( ra_destination_tagline( $ra_d_slug ) ); ?></p>
								<h3 class="dest-tile__title">
									<a class="dest-tile__link" href="<?php the_permalink(); ?>"><?php echo esc_html( $ra_d_title ); ?></a>
								</h3>
							</div>
						</article>
						<?php
					endwhile;
					wp_reset_postdata();
					?>
				</div>

				<?php if ( $ra_nav['dest_archive'] ) : ?>
					<p class="band__center-cta">
						<a class="editorial-link editorial-link--light" href="<?php echo esc_url( $ra_nav['dest_archive'] ); ?>">
							<?php esc_html_e( 'Khám phá tất cả 15 điểm đến', 'realistic-asia' ); ?>
						</a>
					</p>
				<?php endif; ?>
			</div>
		</section>
	<?php endif; ?>

	<!-- 6. Signature Experiences — Split Spotlight Card + Horizontal Carousel -->
	<?php if ( $ra_spotlight ) : ?>
		<section class="band band--ivory">
			<div class="container">
				<header class="band__head band__head--center">
					<p class="eyebrow eyebrow--gold-ink"><?php esc_html_e( 'Độc quyền tại Realistic Asia', 'realistic-asia' ); ?></p>
					<h2><?php esc_html_e( 'Trải nghiệm bản địa độc quyền', 'realistic-asia' ); ?></h2>
					<p class="lead"><?php esc_html_e( 'Đi xa hơn những điểm check-in quen thuộc bằng các cuộc gặp gỡ chọn lọc với con người, truyền thống và câu chuyện bản địa khắp châu Á.', 'realistic-asia' ); ?></p>
				</header>

				<article class="exp-spotlight">
					<div class="exp-spotlight__media-col">
						<div class="exp-spotlight__media">
							<?php if ( has_post_thumbnail( $ra_spotlight->ID ) ) : ?>
								<?php ra_image( (int) get_post_thumbnail_id( $ra_spotlight->ID ), 'ra-hero' ); ?>
							<?php endif; ?>
						</div>
						<p class="exp-spotlight__caption"><?php esc_html_e( 'Ba Vì · Việt Nam', 'realistic-asia' ); ?></p>
					</div>
					<div class="exp-spotlight__body">
						<p class="eyebrow eyebrow--gold-ink"><?php esc_html_e( 'Ẩm thực & Đời sống làng quê', 'realistic-asia' ); ?></p>
						<h3 class="exp-spotlight__title">
							<a href="<?php echo esc_url( (string) get_permalink( $ra_spotlight->ID ) ); ?>">
								<?php echo esc_html( get_the_title( $ra_spotlight->ID ) ); ?>
							</a>
						</h3>
						<p class="exp-spotlight__text">
							<?php echo esc_html( get_the_excerpt( $ra_spotlight ) ?: wp_trim_words( wp_strip_all_tags( $ra_spotlight->post_content ), 38 ) ); ?>
						</p>
						<div class="exp-spotlight__actions">
							<a class="button button--gold exp-spotlight__cta" href="<?php echo esc_url( add_query_arg( 'trai-nghiem', $ra_spotlight->post_name, $ra_contact ) ); ?>">
								<?php esc_html_e( 'Thêm vào yêu cầu tư vấn', 'realistic-asia' ); ?>
							</a>
						</div>
					</div>
				</article>

				<?php if ( $ra_more_exps ) : ?>
					<div class="exp-strip" data-strip>
						<div class="exp-strip__head">
							<h3 class="exp-strip__heading"><?php esc_html_e( 'Trải nghiệm nổi bật khác', 'realistic-asia' ); ?></h3>
							<div class="exp-strip__controls">
								<button type="button" class="strip-btn" data-strip-prev aria-label="<?php esc_attr_e( 'Trải nghiệm trước', 'realistic-asia' ); ?>">
									<?php echo ra_icon( 'chevron-left', 'ra-icon ra-icon--sm' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG helper. ?>
								</button>
								<button type="button" class="strip-btn" data-strip-next aria-label="<?php esc_attr_e( 'Trải nghiệm tiếp theo', 'realistic-asia' ); ?>">
									<?php echo ra_icon( 'chevron-right', 'ra-icon ra-icon--sm' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG helper. ?>
								</button>
							</div>
						</div>

						<div class="exp-strip__track" data-strip-track>
							<?php foreach ( $ra_more_exps as $ra_item ) : ?>
								<article class="exp-mini">
									<?php if ( has_post_thumbnail( $ra_item->ID ) ) : ?>
										<a class="exp-mini__media" href="<?php echo esc_url( (string) get_permalink( $ra_item->ID ) ); ?>" tabindex="-1" aria-hidden="true">
											<?php ra_image( (int) get_post_thumbnail_id( $ra_item->ID ), 'ra-card' ); ?>
										</a>
									<?php endif; ?>
									<p class="exp-mini__loc"><?php esc_html_e( 'Việt Nam · Trải nghiệm riêng', 'realistic-asia' ); ?></p>
									<h4 class="exp-mini__title">
										<a href="<?php echo esc_url( (string) get_permalink( $ra_item->ID ) ); ?>">
											<?php echo esc_html( get_the_title( $ra_item->ID ) ); ?>
										</a>
									</h4>
								</article>
							<?php endforeach; ?>
						</div>
					</div>
				<?php endif; ?>

				<?php if ( $ra_nav['experience_archive'] ) : ?>
					<p class="band__center-cta">
						<a class="editorial-link" href="<?php echo esc_url( $ra_nav['experience_archive'] ); ?>">
							<?php esc_html_e( 'Xem tất cả trải nghiệm', 'realistic-asia' ); ?>
						</a>
					</p>
				<?php endif; ?>
			</div>
		</section>
	<?php endif; ?>

	<!-- 7. Who We Are, and How We Work — 6-column portrait card row on Deep Forest -->
	<section class="band band--forest band--pat-scales">
		<div class="container">
			<header class="band__head band__head--center">
				<h2><?php esc_html_e( 'Chúng tôi là ai và cách làm việc', 'realistic-asia' ); ?></h2>
				<p class="lead"><?php esc_html_e( 'Mọi điều bạn cần biết về Realistic Asia — từ câu chuyện thương hiệu, hành trình mẫu đến các dự án cộng đồng chúng tôi trực tiếp đồng hành.', 'realistic-asia' ); ?></p>
			</header>

			<div class="who-grid">
				<?php foreach ( $ra_who_cards as $ra_wc ) : ?>
					<a class="who-card" href="<?php echo esc_url( $ra_wc['url'] ); ?>">
						<span class="who-card__label"><?php echo esc_html( $ra_wc['label'] ); ?></span>
						<span class="who-card__media">
							<?php if ( ! empty( $ra_wc['img'] ) ) : ?>
								<?php ra_image( (int) $ra_wc['img'], 'ra-card' ); ?>
							<?php endif; ?>
						</span>
					</a>
				<?php endforeach; ?>
			</div>
		</div>
	</section>

	<!-- 8. What We Arrange (01-06 numbered service list) + Curated Sample Tours -->
	<section class="band band--stone band--pat-rings">
		<div class="container">
			<div class="services-head">
				<div>
					<h2><?php esc_html_e( 'Những gì chúng tôi thiết kế cho bạn', 'realistic-asia' ); ?></h2>
					<p class="lead"><?php esc_html_e( 'Một đối tác bản địa duy nhất cho mọi kiểu hành trình tại châu Á — từ cặp đôi, gia đình riêng đến đoàn doanh nghiệp.', 'realistic-asia' ); ?></p>
				</div>
				<div class="services-head__actions">
					<a class="button button--gold" href="<?php echo esc_url( $ra_contact ); ?>">
						<?php esc_html_e( 'Thiết kế hành trình', 'realistic-asia' ); ?>
					</a>
					<a class="button button--secondary" href="<?php echo esc_url( $ra_about ); ?>">
						<?php esc_html_e( 'Về Realistic Asia', 'realistic-asia' ); ?>
					</a>
				</div>
			</div>

			<div class="services-list">
				<?php foreach ( $ra_services as $ra_srv ) : ?>
					<a class="service-row" href="<?php echo esc_url( $ra_srv['url'] ); ?>">
						<span class="service-row__num"><?php echo esc_html( $ra_srv['num'] ); ?></span>
						<span class="service-row__body">
							<h3 class="service-row__title"><?php echo esc_html( $ra_srv['title'] ); ?></h3>
							<span class="service-row__text"><?php echo esc_html( $ra_srv['text'] ); ?></span>
						</span>
						<span class="service-row__arrow" aria-hidden="true">
							<?php echo ra_icon( 'arrow-right', 'ra-icon ra-icon--sm' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG helper. ?>
						</span>
					</a>
				<?php endforeach; ?>
			</div>

			<?php if ( $ra_tours->have_posts() ) : ?>
				<div class="tours-showcase">
					<div class="section__head">
						<div>
							<p class="eyebrow eyebrow--gold-ink"><?php esc_html_e( 'Bộ sưu tập gợi ý', 'realistic-asia' ); ?></p>
							<h3><?php esc_html_e( 'Hành trình mẫu tiêu biểu', 'realistic-asia' ); ?></h3>
						</div>
						<?php if ( $ra_nav['tour_archive'] ) : ?>
							<a class="section__more" href="<?php echo esc_url( $ra_nav['tour_archive'] ); ?>">
								<?php esc_html_e( 'Xem tất cả hành trình', 'realistic-asia' ); ?>
								<?php echo ra_icon( 'arrow-right', 'ra-icon ra-icon--sm' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG helper. ?>
							</a>
						<?php endif; ?>
					</div>
					<div class="grid grid--3">
						<?php
						while ( $ra_tours->have_posts() ) :
							$ra_tours->the_post();
							get_template_part( 'template-parts/cards/tour', null, array( 'heading' => 'h4' ) );
						endwhile;
						wp_reset_postdata();
						?>
					</div>
				</div>
			<?php endif; ?>
		</div>
	</section>

	<!-- 9. Closing Intent Banner — Full-bleed Halong Bay with gold rules -->
	<section class="closing-band">
		<?php if ( ! empty( $ra_imgs['closing'] ) ) : ?>
			<div class="closing-band__media" aria-hidden="true">
				<?php ra_image( (int) $ra_imgs['closing'], 'ra-hero' ); ?>
			</div>
		<?php endif; ?>
		<div class="container closing-band__inner">
			<h2><?php esc_html_e( 'Cùng kiến tạo hành trình giàu ý nghĩa', 'realistic-asia' ); ?></h2>
			<p class="closing-band__lead">
				<?php esc_html_e( 'Dù bạn đang thiết kế chuyến đi riêng cho gia đình hay tìm đối tác tổ chức hành trình cho khách hàng tại châu Á, đội ngũ của chúng tôi luôn sẵn sàng lắng nghe.', 'realistic-asia' ); ?>
			</p>

			<form class="intent-form" method="get" action="<?php echo esc_url( $ra_contact ); ?>">
				<label class="screen-reader-text" for="home-intent-select">
					<?php esc_html_e( 'Chúng tôi có thể hỗ trợ bạn điều gì?', 'realistic-asia' ); ?>
				</label>
				<div class="intent-form__select-wrap">
					<select id="home-intent-select" class="intent-form__select" name="nhu-cau">
						<option value="tailor-made"><?php esc_html_e( 'Tôi muốn thiết kế hành trình riêng', 'realistic-asia' ); ?></option>
						<option value="group"><?php esc_html_e( 'Lên kế hoạch cho gia đình hoặc nhóm riêng', 'realistic-asia' ); ?></option>
						<option value="partner"><?php esc_html_e( 'Tôi là đại lý du lịch / Travel Advisor', 'realistic-asia' ); ?></option>
						<option value="contact"><?php esc_html_e( 'Trao đổi trực tiếp với chuyên gia', 'realistic-asia' ); ?></option>
					</select>
					<span class="intent-form__chevron" aria-hidden="true">
						<?php echo ra_icon( 'chevron-down', 'ra-icon ra-icon--sm' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG helper. ?>
					</span>
				</div>
				<button type="submit" class="button button--gold intent-form__submit">
					<?php esc_html_e( 'Tiếp tục', 'realistic-asia' ); ?>
				</button>
			</form>
		</div>
	</section>

	<!-- 10. Travel Trade Recognition Band -->
	<section class="trust-band" aria-labelledby="trust-title">
		<div class="container">
			<h2 id="trust-title" class="trust-band__title"><?php esc_html_e( 'Được ghi nhận bởi ngành lữ hành quốc tế', 'realistic-asia' ); ?></h2>
			<ul class="trust-logos">
				<li>
					<a class="badge-ta" href="https://www.tripadvisor.com/Attraction_Review-g293924-d8540658-Reviews-Realistic_Asia-Hanoi.html" target="_blank" rel="noopener" aria-label="<?php esc_attr_e( 'Được đề xuất trên Tripadvisor', 'realistic-asia' ); ?>">
						<span class="badge-ta__top"><?php esc_html_e( 'Đề xuất trên', 'realistic-asia' ); ?></span>
						<span class="badge-ta__brand">
							<img src="<?php echo esc_url( RA_URI . '/assets/img/trade/tripadvisor-mark.svg' ); ?>" alt="" width="28" height="28" loading="lazy" decoding="async">
							Tripadvisor
						</span>
					</a>
				</li>
				<li>
					<a href="https://ensembletravel.com/" target="_blank" rel="noopener">
						<img src="<?php echo esc_url( RA_URI . '/assets/img/trade/ensemble.png' ); ?>" alt="Ensemble" width="240" height="63" loading="lazy" decoding="async">
					</a>
				</li>
				<li>
					<a href="https://www.travelife.info/index_new.php?menu=certifiedcompanies&amp;lang=en" target="_blank" rel="noopener">
						<img src="<?php echo esc_url( RA_URI . '/assets/img/trade/travelife.webp' ); ?>" alt="Travelife Certified" width="230" height="89" loading="lazy" decoding="async">
					</a>
				</li>
				<li>
					<a class="badge-rt" href="https://www.responsibletravel.com/member/product.asp?member=9669" target="_blank" rel="noopener" aria-label="<?php esc_attr_e( 'Thành viên Du lịch có trách nhiệm', 'realistic-asia' ); ?>">
						<span class="badge-rt__top"><?php esc_html_e( 'Thành viên', 'realistic-asia' ); ?></span>
						<span class="badge-rt__sub">Responsible</span>
						<span class="badge-rt__main">Travel</span>
					</a>
				</li>
				<li>
					<a href="https://www.xoprivate.com/realistic-asia/" target="_blank" rel="noopener">
						<img src="<?php echo esc_url( RA_URI . '/assets/img/trade/xo.jpg' ); ?>" alt="XO Private" width="100" height="100" loading="lazy" decoding="async">
					</a>
				</li>
			</ul>
		</div>
	</section>
</main>

<?php
get_footer();
