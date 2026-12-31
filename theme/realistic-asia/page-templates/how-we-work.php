<?php
/**
 * Template Name: Cách chúng tôi làm việc (How We Work)
 *
 * Matches realisticasia.com/how-we-work:
 * - Full-bleed 644px Hero ("How we work with you")
 * - 4-tab About sub-navigation ("How We Work" active)
 * - 3 Pillars ("Three things you can count on")
 * - Stone Band: 7-Step Process ("From brief to the flight home")
 * - Ivory Band: "What comes with working with us" (Agent Hub, Languages, Groups/MICE, Responsible, Licence)
 * - Stone Band: "Partners often ask" (5 B2B Partner FAQs)
 * - Deep Forest Closing CTA band
 *
 * @package RealisticAsia
 */

declare( strict_types = 1 );

get_header();

while ( have_posts() ) :
	the_post();

	$ra_page_id = (int) get_the_ID();
	$ra_hero_id = (int) get_post_thumbnail_id( $ra_page_id ) ?: ra_get_home_hero_image_id();
	$ra_contact = ra_get_page_url( 'lien-he', '/lien-he/' );
	$ra_tailor  = ra_get_page_url( 'hanh-trinh-thiet-ke-rieng', '/hanh-trinh-thiet-ke-rieng/' );
	$ra_creds   = get_option( 'ra_credentials', array() );
	$ra_creds   = is_array( $ra_creds ) ? $ra_creds : array();

	$ra_process = array(
		array( 'num' => '01', 'title' => __( 'Gửi yêu cầu thiết kế', 'realistic-asia' ), 'text' => __( 'Chia sẻ ngày đi dự kiến, hồ sơ du khách, sở thích và khung ngân sách — dù là ý tưởng sơ khởi.', 'realistic-asia' ) ),
		array( 'num' => '02', 'title' => __( 'Nhận đề xuất trong 24–48 giờ', 'realistic-asia' ), 'text' => __( 'Chuyên gia bản địa thiết kế lịch trình chi tiết kèm phương án khách sạn và báo giá đối tác minh bạch.', 'realistic-asia' ) ),
		array( 'num' => '03', 'title' => __( 'Cùng tinh chỉnh linh hoạt', 'realistic-asia' ), 'text' => __( 'Điều chỉnh nhịp di chuyển, trải nghiệm hoặc hạng phòng bao nhiêu lần tùy cần cho đến khi khách hài lòng.', 'realistic-asia' ) ),
		array( 'num' => '04', 'title' => __( 'Xác nhận & giữ dịch vụ', 'realistic-asia' ), 'text' => __( 'Đội ngũ trực tiếp khóa toàn bộ khách sạn, chuyến bay nội địa, du thuyền, hướng dẫn viên và xe riêng.', 'realistic-asia' ) ),
		array( 'num' => '05', 'title' => __( 'Hồ sơ hành trình hoàn chỉnh', 'realistic-asia' ), 'text' => __( 'Gửi đầy đủ bộ tài liệu chuyến đi, danh bạ khẩn cấp và lưu ý thực địa sẵn sàng chia sẻ cho khách.', 'realistic-asia' ) ),
		array( 'num' => '06', 'title' => __( 'Chăm sóc 24/7 trên đường tour', 'realistic-asia' ), 'text' => __( 'Nhân sự tại bốn văn phòng đón tiếp tận nơi và luôn sẵn sàng xử lý mọi yêu cầu phát sinh tức thì.', 'realistic-asia' ) ),
		array( 'num' => '07', 'title' => __( 'Tổng kết sau chuyến đi', 'realistic-asia' ), 'text' => __( 'Ghi nhận phản hồi chi tiết sau mỗi đoàn để liên tục nâng chuẩn dịch vụ cho những lần hợp tác tiếp theo.', 'realistic-asia' ) ),
	);

	$ra_partner_perks = array(
		array( 'title' => __( 'Cổng đối tác (Agent Hub)', 'realistic-asia' ), 'text' => __( 'Cổng thông tin trực tuyến dành riêng cho đối tác lữ hành với bộ ấn phẩm, bảng giá và tài nguyên cập nhật.', 'realistic-asia' ) ),
		array( 'title' => __( 'Đa ngôn ngữ tư vấn', 'realistic-asia' ), 'text' => __( 'Đội ngũ chuyên viên làm việc trực tiếp bằng tiếng Anh, tiếng Đức, tiếng Tây Ban Nha và tiếng Việt.', 'realistic-asia' ) ),
		array( 'title' => __( 'Đoàn riêng & MICE', 'realistic-asia' ), 'text' => __( 'Tổ chức nhóm riêng, đoàn khen thưởng doanh nghiệp, hành trình giáo dục và sự kiện bởi cùng một đội ngũ vận hành.', 'realistic-asia' ) ),
		array( 'title' => __( 'Lựa chọn du lịch bền vững', 'realistic-asia' ), 'text' => __( 'Trải nghiệm cộng đồng và hệ thống khách sạn đạt chuẩn bền vững sẵn sàng lồng ghép vào mọi lịch trình.', 'realistic-asia' ) ),
		array( 'title' => __( 'Pháp lý & chứng nhận đầy đủ', 'realistic-asia' ), 'text' => __( 'Giấy phép Lữ hành Quốc tế 01-1665/2022/CDLQGVN-GP LHQT và chứng nhận Travelife Certified.', 'realistic-asia' ) ),
	);

	$ra_partner_faqs = array(
		array(
			'q' => __( 'Realistic Asia có làm việc trực tiếp với khách lẻ không?', 'realistic-asia' ),
			'a' => __( 'Có, tuy nhiên phần lớn hoạt động của chúng tôi là đối tác B2B cho các hãng lữ hành và chuyên viên tư vấn quốc tế. Khi bạn gửi khách hàng tới, chúng tôi luôn tôn trọng thương hiệu và chăm sóc họ như khách hàng của chính bạn.', 'realistic-asia' ),
		),
		array(
			'q' => __( 'Tôi sẽ nhận được bản đề xuất hành trình trong bao lâu?', 'realistic-asia' ),
			'a' => __( 'Phần lớn đề xuất thiết kế riêng được gửi tới bạn trong vòng 24 đến 48 giờ. Với đoàn lớn hoặc tuyến đa quốc gia phức tạp, chuyên gia phụ trách sẽ thông báo mốc thời gian cụ thể ngay khi tiếp nhận.', 'realistic-asia' ),
		),
		array(
			'q' => __( 'Báo giá đối tác và chính sách thanh toán được áp dụng thế nào?', 'realistic-asia' ),
			'a' => __( 'Mỗi bản đề xuất đi kèm báo giá đối tác (net hoặc có hoa hồng theo mô hình bạn chọn) cùng điều khoản đặt cọc và hoàn hủy minh bạch ngay từ đầu.', 'realistic-asia' ),
		),
		array(
			'q' => __( 'Có tài liệu không gắn logo (white-label) để gửi thẳng cho khách hàng không?', 'realistic-asia' ),
			'a' => __( 'Có. Bộ ấn phẩm 2027/28, cẩm nang điểm đến và file lịch trình đều có thể tùy chỉnh không gắn thương hiệu để bạn chia sẻ trực tiếp cho khách hàng.', 'realistic-asia' ),
		),
		array(
			'q' => __( 'Nếu có sự cố phát sinh khi khách đang đi tour thì liên hệ ai?', 'realistic-asia' ),
			'a' => __( 'Bốn văn phòng trực thuộc tại Hà Nội, Bangkok, Siem Reap và Luang Prabang vận hành đường dây nóng 24/7 cho cả đối tác và du khách suốt thời gian trên đường tour.', 'realistic-asia' ),
		),
	);
	?>
	<main id="main" class="site-main" tabindex="-1">
		<header class="dst-hero">
			<?php if ( $ra_hero_id ) : ?>
				<div class="dst-hero__media" aria-hidden="true">
					<?php ra_image( $ra_hero_id, 'ra-hero', array( 'fetchpriority' => 'high', 'loading' => 'eager' ) ); ?>
				</div>
			<?php endif; ?>
			<div class="container dst-hero__inner">
				<p class="eyebrow eyebrow--gold dst-hero__kicker"><?php esc_html_e( 'Về Realistic Asia · Dành cho đối tác lữ hành', 'realistic-asia' ); ?></p>
				<h1 class="dst-hero__title"><?php esc_html_e( 'Cách chúng tôi đồng hành cùng bạn', 'realistic-asia' ); ?></h1>
				<p class="dst-hero__lead">
					<?php esc_html_e( 'Một đối tác DMC vận hành như cánh tay nối dài của đội ngũ bạn: một chuyên gia phụ trách xuyên suốt, đề xuất nhanh và nhân sự trực thuộc chăm sóc từ email đầu tiên đến chuyến bay trở về.', 'realistic-asia' ); ?>
				</p>
				<div class="dst-hero__actions">
					<a class="button button--gold" href="<?php echo esc_url( $ra_contact ); ?>">
						<?php esc_html_e( 'Gửi yêu cầu thiết kế', 'realistic-asia' ); ?>
					</a>
					<a class="hero__ghost-link" href="#process">
						<?php esc_html_e( 'Xem quy trình 7 bước', 'realistic-asia' ); ?>
					</a>
				</div>
			</div>
		</header>

		<?php get_template_part( 'template-parts/navigation/about-tabs', null, array( 'active' => 'how' ) ); ?>

		<section class="band band--ivory">
			<div class="container">
				<header class="band__head band__head--center">
					<p class="eyebrow eyebrow--gold-ink"><?php esc_html_e( 'Vì sao đồng hành cùng chúng tôi', 'realistic-asia' ); ?></p>
					<h2><?php esc_html_e( 'Ba cam kết bạn luôn có thể tin cậy', 'realistic-asia' ); ?></h2>
				</header>

				<div class="style-pillars">
					<div class="style-pillar">
						<span class="style-pillar__num">01</span>
						<h3><?php esc_html_e( 'Đội ngũ bản địa, am hiểu thực tế', 'realistic-asia' ); ?></h3>
						<p><?php esc_html_e( 'Chuyên gia sống và làm việc trực tiếp tại Hà Nội, Bangkok, Siem Reap và Luang Prabang, khảo sát định kỳ từng điểm dừng và khách sạn.', 'realistic-asia' ); ?></p>
					</div>
					<div class="style-pillar">
						<span class="style-pillar__num">02</span>
						<h3><?php esc_html_e( 'Một chuyên gia đồng hành xuyên suốt', 'realistic-asia' ); ?></h3>
						<p><?php esc_html_e( 'Một đầu mối duy nhất am hiểu phong cách phục vụ và tệp khách của doanh nghiệp bạn từ lúc báo giá tới ngày kết thúc chuyến đi.', 'realistic-asia' ); ?></p>
					</div>
					<div class="style-pillar">
						<span class="style-pillar__num">03</span>
						<h3><?php esc_html_e( 'Đề xuất nhanh, hỗ trợ 24/7 tại chỗ', 'realistic-asia' ); ?></h3>
						<p><?php esc_html_e( 'Đề xuất trong 24–48 giờ, hồ sơ mạch lạc và đội ngũ điều hành tại chỗ túc trực 24/7 bảo đảm mọi chặng đi suôn sẻ.', 'realistic-asia' ); ?></p>
					</div>
				</div>
			</div>
		</section>

		<section id="process" class="band band--stone band--pat-rings">
			<div class="container">
				<header class="band__head band__head--center">
					<p class="eyebrow eyebrow--gold-ink"><?php esc_html_e( 'Quy trình làm việc', 'realistic-asia' ); ?></p>
					<h2><?php esc_html_e( 'Từ yêu cầu ban đầu đến chuyến bay trở về', 'realistic-asia' ); ?></h2>
				</header>

				<div class="svc-handles-grid">
					<?php foreach ( $ra_process as $ra_step ) : ?>
						<div class="svc-handle-item">
							<span class="svc-step__num"><?php echo esc_html( $ra_step['num'] ); ?></span>
							<h3><?php echo esc_html( $ra_step['title'] ); ?></h3>
							<p><?php echo esc_html( $ra_step['text'] ); ?></p>
						</div>
					<?php endforeach; ?>
				</div>
			</div>
		</section>

		<section class="band band--ivory">
			<div class="container">
				<header class="band__head band__head--center">
					<p class="eyebrow eyebrow--gold-ink"><?php esc_html_e( 'Dành cho đối tác lữ hành', 'realistic-asia' ); ?></p>
					<h2><?php esc_html_e( 'Những giá trị đồng hành cùng đối tác', 'realistic-asia' ); ?></h2>
				</header>

				<div class="svc-handles-grid">
					<?php foreach ( $ra_partner_perks as $ra_pk ) : ?>
						<div class="svc-handle-item">
							<h3><?php echo esc_html( $ra_pk['title'] ); ?></h3>
							<p><?php echo esc_html( $ra_pk['text'] ); ?></p>
						</div>
					<?php endforeach; ?>
				</div>

				<div class="dst-ideas__footer">
					<a class="button button--dark" href="<?php echo esc_url( add_query_arg( 'nhu-cau', 'partner', $ra_contact ) ); ?>">
						<?php esc_html_e( 'Mở Cổng đối tác', 'realistic-asia' ); ?>
					</a>
					<a class="button button--outline" href="<?php echo esc_url( $ra_tailor ); ?>">
						<?php esc_html_e( 'Xem dịch vụ của chúng tôi', 'realistic-asia' ); ?>
					</a>
				</div>
			</div>
		</section>

		<section class="band band--stone">
			<div class="container container--narrow">
				<header class="band__head band__head--center">
					<p class="eyebrow eyebrow--gold-ink"><?php esc_html_e( 'Hỏi đáp', 'realistic-asia' ); ?></p>
					<h2><?php esc_html_e( 'Câu hỏi thường gặp từ đối tác', 'realistic-asia' ); ?></h2>
				</header>

				<div class="faq__list">
					<?php foreach ( $ra_partner_faqs as $ra_fi => $ra_pf ) : ?>
						<details class="faq__item"<?php echo 0 === $ra_fi ? ' open' : ''; ?>>
							<summary class="faq__question"><?php echo esc_html( $ra_pf['q'] ); ?></summary>
							<div class="faq__answer prose"><p><?php echo esc_html( $ra_pf['a'] ); ?></p></div>
						</details>
					<?php endforeach; ?>
				</div>
			</div>
		</section>

		<?php
		get_template_part(
			'template-parts/global/cta-dark',
			null,
			array(
				'title'           => __( 'Sẵn sàng bắt đầu chương trình đầu tiên cùng đội ngũ của chúng tôi?', 'realistic-asia' ),
				'primary_label'   => __( 'Bắt đầu yêu cầu tư vấn', 'realistic-asia' ),
				'primary_url'     => add_query_arg( 'nhu-cau', 'partner', $ra_contact ),
				'secondary_label' => 'request@realisticasia.com',
				'secondary_url'   => 'mailto:request@realisticasia.com',
			)
		);
		?>
	</main>
	<?php
endwhile;

get_footer();
