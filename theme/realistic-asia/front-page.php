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

$ra_destinations_q = new WP_Query(
	array(
		'post_type'              => 'ra_destination',
		'posts_per_page'         => 20,
		'post_status'            => 'publish',
		'lang'                   => $ra_lang,
		'no_found_rows'          => true,
		'update_post_term_cache' => false,
		'orderby'                => 'menu_order title',
		'order'                  => 'ASC',
	)
);

// Prioritise realisticasia.com's 8 flagship homepage destinations while remaining 100% WordPress-driven.
$ra_dest_priority = array(
	'viet-nam'       => 1,
	'vietnam'        => 1,
	'thai-lan'       => 2,
	'thailand'       => 2,
	'campuchia'      => 3,
	'cambodia'       => 3,
	'lao'            => 4,
	'laos'           => 4,
	'trung-quoc'     => 5,
	'china'          => 5,
	'bali-indonesia' => 6,
	'bali'           => 6,
	'indonesia'      => 6,
	'nhat-ban'       => 7,
	'japan'          => 7,
	'han-quoc'       => 8,
	'south-korea'    => 8,
);
$ra_home_dests    = $ra_destinations_q->posts;
usort(
	$ra_home_dests,
	static function ( WP_Post $a, WP_Post $b ) use ( $ra_dest_priority ): int {
		$ord_a = $a->menu_order > 0 ? $a->menu_order : ( 100 + ( $ra_dest_priority[ $a->post_name ] ?? 99 ) );
		$ord_b = $b->menu_order > 0 ? $b->menu_order : ( 100 + ( $ra_dest_priority[ $b->post_name ] ?? 99 ) );
		return $ord_a <=> $ord_b ?: strcasecmp( $a->post_title, $b->post_title );
	}
);
$ra_home_dests    = array_slice( $ra_home_dests, 0, 8 );

$ra_experiences_q = new WP_Query(
	array(
		'post_type'              => 'ra_experience',
		'posts_per_page'         => 14,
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

$ra_pillars = array(
	array(
		'icon'  => 'compass',
		'title' => __( 'Đội ngũ bản địa, am hiểu thực tế', 'realistic-asia' ),
		'text'  => __( 'Mỗi hành trình được thiết kế theo sở thích, phong cách và kỳ vọng của khách hàng bởi các chuyên gia sống và làm việc trực tiếp tại điểm đến — kết hợp sáng tạo với am hiểu thực địa để vượt xa lối mòn thông thường.', 'realistic-asia' ),
	),
	array(
		'icon'  => 'user',
		'title' => __( 'Một chuyên gia đồng hành xuyên suốt', 'realistic-asia' ),
		'text'  => __( 'Từ yêu cầu đầu tiên đến ngày kết thúc hành trình, bạn luôn làm việc cùng một chuyên gia am hiểu mô hình kinh doanh và là đầu mối liên lạc duy nhất. Trao đổi minh bạch là nền tảng cho hợp tác bền vững.', 'realistic-asia' ),
	),
	array(
		'icon'  => 'clock',
		'title' => __( 'Đề xuất nhanh, hỗ trợ 24/7 tại chỗ', 'realistic-asia' ),
		'text'  => __( 'Phần lớn lịch trình thiết kế riêng được gửi trong 24–48 giờ và dễ dàng điều chỉnh khi kế hoạch thay đổi. Khi khởi hành, khách của bạn luôn kết nối được với chuyên viên tư vấn, đội điều hành bản địa và hỗ trợ 24/7.', 'realistic-asia' ),
	),
);

$ra_who_cards = array(
	array(
		'label' => __( 'Câu chuyện', 'realistic-asia' ),
		'url'   => $ra_about,
		'img'   => $ra_imgs['who_story'],
	),
	array(
		'label' => __( 'Gặp gỡ đội ngũ', 'realistic-asia' ),
		'url'   => ra_get_page_url( 'doi-ngu', '/doi-ngu/' ),
		'img'   => $ra_imgs['who_tours'],
	),
	array(
		'label' => __( 'Du lịch có trách nhiệm', 'realistic-asia' ),
		'url'   => $ra_resp,
		'img'   => $ra_imgs['who_resp'],
	),
	array(
		'label' => __( 'Nhật ký hành trình', 'realistic-asia' ),
		'url'   => $ra_nav['stories_url'] ?: home_url( '/cau-chuyen/' ),
		'img'   => $ra_imgs['who_blog'],
	),
	array(
		'label' => __( 'Dự án của chúng tôi', 'realistic-asia' ),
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
		'text'  => __( 'Những hành trình riêng tư được định hình theo nhịp đi và sở thích của từng du khách.', 'realistic-asia' ),
		'url'   => ra_get_page_url( 'hanh-trinh-thiet-ke-rieng', '/hanh-trinh-thiet-ke-rieng/' ),
	),
	array(
		'num'   => '02',
		'title' => __( 'Nghỉ dưỡng cao cấp & Boutique', 'realistic-asia' ),
		'text'  => __( 'Khách sạn tinh tuyển, hướng dẫn viên riêng và những điểm chạm kín đáo, chu đáo.', 'realistic-asia' ),
		'url'   => $ra_style_urls['luxury'] ?? ( $ra_nav['tour_archive'] ?: $ra_contact ),
	),
	array(
		'num'   => '03',
		'title' => __( 'Du lịch nhóm riêng', 'realistic-asia' ),
		'text'  => __( 'Dành cho gia đình và hội nhóm với một kế hoạch thống nhất và một đầu mối phụ trách.', 'realistic-asia' ),
		'url'   => ra_get_page_url( 'du-lich-nhom-rieng', '/du-lich-nhom-rieng/' ),
	),
	array(
		'num'   => '04',
		'title' => __( 'MICE & Sự kiện doanh nghiệp', 'realistic-asia' ),
		'text'  => __( 'Hội nghị, du lịch khen thưởng và sự kiện trọn gói từ chọn địa điểm đến vận hành tại chỗ.', 'realistic-asia' ),
		'url'   => $ra_style_urls['mice'] ?? $ra_contact,
	),
	array(
		'num'   => '05',
		'title' => __( 'Hành trình văn hóa & Giáo dục', 'realistic-asia' ),
		'text'  => __( 'Chuyến đi học tập thực địa có mục tiêu rõ ràng và quy trình giám sát chặt chẽ.', 'realistic-asia' ),
		'url'   => ra_get_page_url( 'hanh-trinh-giao-duc', '/hanh-trinh-giao-duc/' ),
	),
	array(
		'num'   => '06',
		'title' => __( 'Chăm sóc & Điều hành tại điểm đến', 'realistic-asia' ),
		'text'  => __( 'Đội ngũ bản địa đồng hành và chăm sóc khách hàng từ lúc đến cho tới khi rời đi.', 'realistic-asia' ),
		'url'   => ra_get_page_url( 'cham-soc-dieu-hanh', '/cham-soc-dieu-hanh/' ),
	),
);

$ra_home_search_action = function_exists( 'pll_home_url' ) ? (string) pll_home_url() : home_url( '/' );
$ra_philosophy_video   = (string) apply_filters( 'ra_philosophy_video_id', 'kyM123tuUjs' );
$ra_partner_url        = add_query_arg( 'nhu-cau', 'partner', $ra_contact );
$ra_agent_hub_url      = (string) apply_filters( 'ra_agent_hub_url', $ra_partner_url );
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
				<?php esc_html_e( 'Đối tác điều hành bản địa của bạn tại Đông Nam Á, kiến tạo hành trình riêng từ am hiểu sâu sắc, những kết nối chân thành và trải nghiệm chọn lọc kỹ lưỡng – dành cho chuyên gia lữ hành và khách hàng của họ.', 'realistic-asia' ); ?>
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
				<a class="button button--gold hero__cta" href="<?php echo esc_url( $ra_partner_url ); ?>">
					<?php esc_html_e( 'Hợp tác cùng chúng tôi', 'realistic-asia' ); ?>
				</a>
				<a class="hero__ghost-link" href="<?php echo esc_url( $ra_agent_hub_url ); ?>">
					<?php esc_html_e( 'Cổng đối tác', 'realistic-asia' ); ?>
				</a>
			</div>
		</div>
	</section>

	<!-- 2. Value Proposition Band — 3 centered editorial pillars with circular khaki icons -->
	<section class="band band--ivory band--pat-arches">
		<div class="container">
			<header class="band__head band__head--center">
				<p class="eyebrow eyebrow--gold-ink"><?php esc_html_e( 'Vì sao đồng hành cùng chúng tôi', 'realistic-asia' ); ?></p>
				<h2><?php esc_html_e( 'Đội ngũ bản địa như cánh tay nối dài cho hành trình của bạn', 'realistic-asia' ); ?></h2>
				<p class="lead"><?php esc_html_e( 'Dù bạn đang thiết kế chuyến đi để đời cho khách hàng hay tìm kiếm đối tác tin cậy tại châu Á, đội ngũ của chúng tôi luôn giúp mọi bước nhẹ nhàng, tận tâm và an tâm tuyệt đối.', 'realistic-asia' ); ?></p>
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

	<!-- 3. Brand Philosophy Band — Deep Forest 55/45 split with click-to-play brand film -->
	<section class="band band--forest band--pat-scales">
		<div class="container">
			<div class="split-story">
				<figure class="split-story__media">
					<?php if ( ! empty( $ra_imgs['philosophy'] ) ) : ?>
						<?php ra_image( (int) $ra_imgs['philosophy'], 'ra-hero' ); ?>
					<?php endif; ?>
					<?php if ( '' !== $ra_philosophy_video ) : ?>
						<button
							type="button"
							class="video-play-btn"
							data-video-trigger
							data-video-id="<?php echo esc_attr( $ra_philosophy_video ); ?>"
							data-video-title="<?php esc_attr_e( 'Gặp gỡ Realistic Asia', 'realistic-asia' ); ?>"
							aria-label="<?php esc_attr_e( 'Phát video giới thiệu Realistic Asia', 'realistic-asia' ); ?>"
							aria-haspopup="dialog"
							aria-controls="ra-video-modal"
						>
							<?php echo ra_icon( 'play', 'video-play-btn__icon' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG helper. ?>
						</button>
					<?php endif; ?>
				</figure>
				<div class="split-story__body">
					<p class="eyebrow eyebrow--gold"><?php esc_html_e( 'Triết lý của chúng tôi', 'realistic-asia' ); ?></p>
					<h2 class="split-story__title"><?php esc_html_e( 'Châu Á vượt xa những điểm quen thuộc', 'realistic-asia' ); ?></h2>
					<p><?php esc_html_e( 'Tại Realistic Asia, các chuyên gia bản địa thiết kế những hành trình riêng và trải nghiệm độc quyền giúp khách hàng của bạn chạm vào bản sắc thật của từng vùng đất.', 'realistic-asia' ); ?></p>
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
				<p><?php esc_html_e( 'Mọi hành trình chúng tôi dựng nên cho khách hàng của bạn đều được tinh chỉnh kỹ lưỡng để đưa những kết nối ấy vào đời thực.', 'realistic-asia' ); ?></p>
				<a class="editorial-link" href="<?php echo esc_url( ra_get_page_url( 'hanh-trinh-thiet-ke-rieng', '/hanh-trinh-thiet-ke-rieng/' ) ); ?>">
					<?php esc_html_e( 'Khám phá hành trình thiết kế riêng', 'realistic-asia' ); ?>
				</a>
			</div>
		</div>
	</section>

	<!-- 5. Destinations Grid — 4x2 edge-to-edge full-bleed photo tiles on Deep Forest -->
	<?php if ( ! empty( $ra_home_dests ) ) : ?>
		<section class="band band--forest band--pat-lattice band--dest-full">
			<div class="container">
				<header class="band__head band__head--center">
					<h2><?php esc_html_e( 'Châu Á qua góc nhìn bản địa', 'realistic-asia' ); ?></h2>
					<p class="lead"><?php esc_html_e( 'Mỗi điểm đến đều mang cá tính, văn hóa và câu chuyện riêng. Khám phá những vùng đất khơi nguồn cho các hành trình chúng tôi thiết kế cho khách hàng của bạn khắp châu Á.', 'realistic-asia' ); ?></p>
				</header>
			</div>

			<div class="dest-mosaic">
				<?php
				foreach ( $ra_home_dests as $ra_dest_post ) :
					$ra_d_id    = (int) $ra_dest_post->ID;
					$ra_d_slug  = (string) $ra_dest_post->post_name;
					$ra_d_title = trim( (string) preg_replace( '/\s*\([^)]*\)/', '', (string) get_the_title( $ra_d_id ) ) );
					if ( in_array( $ra_d_slug, array( 'bali', 'bali-indonesia' ), true ) ) {
						$ra_d_title = 'Indonesia';
					}
					?>
					<article class="dest-tile">
						<?php if ( has_post_thumbnail( $ra_d_id ) ) : ?>
							<div class="dest-tile__media" aria-hidden="true">
								<?php ra_image( (int) get_post_thumbnail_id( $ra_d_id ), 'ra-card', array( 'sizes' => ra_dest_tile_image_sizes() ) ); ?>
							</div>
						<?php endif; ?>
						<div class="dest-tile__content">
							<p class="dest-tile__tag"><?php echo esc_html( ra_destination_tagline( $ra_d_slug ) ); ?></p>
							<h3 class="dest-tile__title">
								<a class="dest-tile__link" href="<?php echo esc_url( (string) get_permalink( $ra_d_id ) ); ?>"><?php echo esc_html( $ra_d_title ); ?></a>
							</h3>
						</div>
					</article>
					<?php
				endforeach;
				?>
			</div>

			<?php if ( $ra_nav['dest_archive'] ) : ?>
				<div class="container">
					<p class="band__center-cta">
						<a class="editorial-link editorial-link--light" href="<?php echo esc_url( $ra_nav['dest_archive'] ); ?>">
							<?php esc_html_e( 'Khám phá tất cả điểm đến', 'realistic-asia' ); ?>
						</a>
					</p>
				</div>
			<?php endif; ?>
		</section>
	<?php endif; ?>

	<!-- 6. Signature Experiences — Split Spotlight Card + Horizontal Carousel -->
	<?php if ( $ra_spotlight ) : ?>
		<section class="band band--ivory">
			<div class="container">
				<header class="band__head band__head--center">
					<p class="eyebrow eyebrow--gold-ink"><?php esc_html_e( 'Độc quyền tại Realistic Asia', 'realistic-asia' ); ?></p>
					<h2><?php esc_html_e( 'Trải nghiệm bản địa độc quyền', 'realistic-asia' ); ?></h2>
					<p class="lead"><?php esc_html_e( 'Đi xa hơn những điểm quen thuộc bằng các cuộc gặp gỡ chọn lọc giúp kết nối khách hàng của bạn với con người, truyền thống và câu chuyện bản địa khắp châu Á.', 'realistic-asia' ); ?></p>
				</header>

				<article class="exp-spotlight">
					<div class="exp-spotlight__media-col">
						<div class="exp-spotlight__media">
							<?php if ( has_post_thumbnail( $ra_spotlight->ID ) ) : ?>
								<?php ra_image( (int) get_post_thumbnail_id( $ra_spotlight->ID ), 'ra-hero' ); ?>
							<?php endif; ?>
						</div>
						<?php
						$ra_spot_loc = trim( (string) get_post_meta( $ra_spotlight->ID, 'ra_location', true ) );
						if ( '' === $ra_spot_loc ) {
							$ra_spot_loc = ( false !== strpos( $ra_spotlight->post_name, 'ba-vi' ) || false !== strpos( $ra_spotlight->post_name, 'bavi' ) )
								? __( 'Ba Vì · Hái lá trà giữa đồi chè.', 'realistic-asia' )
								: __( 'Việt Nam · Trải nghiệm riêng', 'realistic-asia' );
						}
						?>
						<p class="exp-spotlight__caption"><?php echo esc_html( $ra_spot_loc ); ?></p>
					</div>
					<div class="exp-spotlight__body">
						<p class="eyebrow eyebrow--gold-ink exp-spotlight__kicker"><?php esc_html_e( 'Ẩm thực & Đời sống làng quê', 'realistic-asia' ); ?></p>
						<h3 class="exp-spotlight__title">
							<a href="<?php echo esc_url( (string) get_permalink( $ra_spotlight->ID ) ); ?>">
								<?php echo esc_html( get_the_title( $ra_spotlight->ID ) ); ?>
							</a>
						</h3>
						<p class="exp-spotlight__text">
							<?php echo esc_html( get_the_excerpt( $ra_spotlight ) ?: wp_trim_words( wp_strip_all_tags( $ra_spotlight->post_content ), 38 ) ); ?>
						</p>
						<p class="exp-spotlight__fit">
							<?php esc_html_e( 'Phù hợp cho gia đình và du khách yêu ẩm thực bản địa. Dễ dàng lồng ghép một ngày đồng quê vào lịch trình lưu trú tại Hà Nội.', 'realistic-asia' ); ?>
						</p>
						<div class="exp-spotlight__actions">
							<a class="button exp-spotlight__cta" href="<?php echo esc_url( add_query_arg( 'trai-nghiem', $ra_spotlight->post_name, $ra_contact ) ); ?>">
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
								<?php
								$ra_item_loc = trim( (string) get_post_meta( $ra_item->ID, 'ra_location', true ) );
								if ( '' === $ra_item_loc ) {
									$ra_item_loc = __( 'Châu Á · Trải nghiệm riêng', 'realistic-asia' );
								}
								?>
								<article class="exp-mini">
									<?php if ( has_post_thumbnail( $ra_item->ID ) ) : ?>
										<a class="exp-mini__media" href="<?php echo esc_url( (string) get_permalink( $ra_item->ID ) ); ?>" tabindex="-1" aria-hidden="true">
											<?php ra_image( (int) get_post_thumbnail_id( $ra_item->ID ), 'ra-card' ); ?>
										</a>
									<?php endif; ?>
									<p class="exp-mini__loc"><?php echo esc_html( $ra_item_loc ); ?></p>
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
							<?php esc_html_e( 'Khám phá tất cả trải nghiệm', 'realistic-asia' ); ?>
						</a>
					</p>
				<?php endif; ?>
			</div>
		</section>
	<?php endif; ?>

	<!-- 7. Who We Are, and How We Work — 6-column portrait card row on Deep Forest (1380px wide shell) -->
	<section class="band band--forest band--pat-scales">
		<div class="container">
			<header class="band__head band__head--center">
				<h2><?php esc_html_e( 'Chúng tôi là ai và cách làm việc', 'realistic-asia' ); ?></h2>
				<p class="lead"><?php esc_html_e( 'Mọi điều đối tác lữ hành cần biết về Realistic Asia — từ câu chuyện thương hiệu, đội ngũ con người đến cách chúng tôi sẻ chia cùng cộng đồng.', 'realistic-asia' ); ?></p>
			</header>
		</div>

		<div class="container container--wide">
			<div class="who-grid">
				<?php foreach ( $ra_who_cards as $ra_wc ) : ?>
					<a class="who-card" href="<?php echo esc_url( $ra_wc['url'] ); ?>">
						<span class="who-card__label"><?php echo esc_html( $ra_wc['label'] ); ?></span>
						<span class="who-card__media">
							<?php if ( ! empty( $ra_wc['img'] ) ) : ?>
								<?php ra_image( (int) $ra_wc['img'], 'ra-portrait' ); ?>
							<?php endif; ?>
						</span>
					</a>
				<?php endforeach; ?>
			</div>
		</div>
	</section>

	<!-- 8. What We Arrange (01-06 numbered service list) + The Realistic Asia Collection 2027/28 -->
	<section class="band band--stone band--pat-rings">
		<div class="container">
			<div class="services-head">
				<div class="services-head__intro">
					<h2><?php esc_html_e( 'Những gì chúng tôi thiết kế cho đối tác', 'realistic-asia' ); ?></h2>
					<p class="lead"><?php esc_html_e( 'Một đối tác bản địa duy nhất cho mọi nhóm khách hàng bạn gửi đến châu Á — từ cặp đôi riêng tư đến đoàn khen thưởng doanh nghiệp.', 'realistic-asia' ); ?></p>
				</div>
				<div class="services-head__actions">
					<a class="button button--gold" href="<?php echo esc_url( $ra_partner_url ); ?>">
						<?php esc_html_e( 'Đăng ký làm đối tác', 'realistic-asia' ); ?>
					</a>
					<a class="button button--secondary services-head__outline" href="<?php echo esc_url( $ra_agent_hub_url ); ?>">
						<?php esc_html_e( 'Đăng nhập đối tác', 'realistic-asia' ); ?>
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

			<?php
			$ra_brochures_page   = ra_get_page_url( 'an-pham', '' );
			$ra_collection_url   = ( '' !== $ra_brochures_page && home_url( '/' ) !== $ra_brochures_page ) ? $ra_brochures_page : ( $ra_nav['tour_archive'] ?: $ra_contact );
			$ra_collection_cover = ! empty( $ra_imgs['who_tours'] ) ? (int) $ra_imgs['who_tours'] : (int) $ra_hero_image;
			?>
			<div id="brochures" class="collection-card">
				<a class="collection-card__cover" href="<?php echo esc_url( $ra_collection_url ); ?>" aria-hidden="true" tabindex="-1">
					<?php if ( $ra_collection_cover ) : ?>
						<?php ra_image( $ra_collection_cover, 'ra-portrait' ); ?>
					<?php endif; ?>
					<img class="collection-card__mark" src="<?php echo esc_url( RA_URI . '/assets/img/ra-wordmark-white.webp' ); ?>" alt="" width="140" height="15" loading="lazy" decoding="async">
					<span class="collection-card__cover-ttl">
						<?php esc_html_e( 'Bộ sưu tập', 'realistic-asia' ); ?>
						<em>2027/28</em>
					</span>
				</a>

				<div class="collection-card__copy">
					<p class="collection-card__kicker"><?php esc_html_e( 'Mới cho mùa 2027/28', 'realistic-asia' ); ?></p>
					<h3 class="collection-card__title"><?php esc_html_e( 'Bộ sưu tập Realistic Asia', 'realistic-asia' ); ?></h3>
					<p class="collection-card__text"><?php esc_html_e( 'Những hành trình, trải nghiệm chọn lọc và khách sạn tinh tuyển tại Việt Nam, Thái Lan, Campuchia và Lào — tuyển tập thành ấn phẩm để bạn đọc trực tuyến và chia sẻ cùng khách hàng.', 'realistic-asia' ); ?></p>
				</div>

				<div class="collection-card__actions">
					<a class="button collection-card__btn" href="<?php echo esc_url( $ra_collection_url ); ?>">
						<?php esc_html_e( 'Xem bộ sưu tập', 'realistic-asia' ); ?>
					</a>
					<a class="collection-card__more" href="<?php echo esc_url( $ra_collection_url ); ?>">
						<?php esc_html_e( 'Nhận trọn bộ ấn phẩm', 'realistic-asia' ); ?>
					</a>
				</div>
			</div>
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
			<div class="closing-band__frame">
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
							<option value="partner"><?php esc_html_e( 'Tôi là đại lý du lịch / Travel Advisor', 'realistic-asia' ); ?></option>
							<option value="tailor-made"><?php esc_html_e( 'Tôi muốn thiết kế hành trình riêng', 'realistic-asia' ); ?></option>
							<option value="group"><?php esc_html_e( 'Lên kế hoạch cho đoàn riêng', 'realistic-asia' ); ?></option>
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
	<?php if ( '' !== $ra_philosophy_video ) : ?>
		<div
			class="video-modal"
			id="ra-video-modal"
			role="dialog"
			aria-modal="true"
			aria-labelledby="ra-video-modal-title"
			hidden
		>
			<div class="video-modal__backdrop" data-video-close></div>
			<div class="video-modal__dialog">
				<div class="video-modal__head">
					<h2 id="ra-video-modal-title" class="video-modal__title"><?php esc_html_e( 'Gặp gỡ Realistic Asia', 'realistic-asia' ); ?></h2>
					<button type="button" class="video-modal__close" data-video-close aria-label="<?php esc_attr_e( 'Đóng video', 'realistic-asia' ); ?>">
						<?php echo ra_icon( 'x', 'ra-icon ra-icon--sm' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG helper. ?>
					</button>
				</div>
				<div class="video-modal__stage" data-video-stage></div>
				<p class="video-modal__foot">
					<a
						class="editorial-link"
						data-video-external
						href="<?php echo esc_url( 'https://www.youtube.com/watch?v=' . rawurlencode( $ra_philosophy_video ) ); ?>"
						target="_blank"
						rel="noopener"
					>
						<?php esc_html_e( 'Xem trên YouTube', 'realistic-asia' ); ?>
					</a>
				</p>
			</div>
		</div>
	<?php endif; ?>
</main>

<?php
get_footer();
