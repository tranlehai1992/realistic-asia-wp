<?php
/**
 * Template Name: Cách chúng tôi làm việc (How We Work)
 *
 * Matches realisticasia.com/how-we-work:
 * - Full-bleed Hero ("How we work with you")
 * - 4-tab About sub-navigation ("How We Work" active)
 * - 3 white gold-topped Promise cards with crisp stroke icons ("Three things you can count on")
 * - Full-width Deep Forest 7-Step Process grid ("From brief to the flight home")
 * - Asymmetric Stone Band: 2x2 Partner perks left + white "Licensed and certified" spec card right
 * - Split Ivory FAQ Band ("Partners often ask") backed by `ra_faq` meta for FAQPage JSON-LD
 * - Deep Forest "Work with us" closing CTA band
 *
 * @package RealisticAsia
 */

declare( strict_types = 1 );

get_header();

while ( have_posts() ) :
	the_post();

	$ra_page_id       = (int) get_the_ID();
	$ra_hero_id       = (int) get_post_thumbnail_id( $ra_page_id ) ?: ra_get_home_hero_image_id();
	$ra_contact       = ra_get_page_url( 'lien-he', '/lien-he/' );
	$ra_partner_url   = add_query_arg( 'nhu-cau', 'partner', $ra_contact );
	$ra_agent_hub_url = (string) apply_filters( 'ra_agent_hub_url', $ra_partner_url );
	$ra_tailor        = ra_get_page_url( 'hanh-trinh-thiet-ke-rieng', '/hanh-trinh-thiet-ke-rieng/' );
	$ra_creds         = get_option( 'ra_credentials', array() );
	$ra_creds         = is_array( $ra_creds ) ? array_slice( $ra_creds, 0, 2 ) : array();

	$ra_promises = array(
		array(
			'icon'  => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.4" aria-hidden="true"><circle cx="12" cy="12" r="9"/><polygon points="15.5 8.5 13.4 13.4 8.5 15.5 10.6 10.6 15.5 8.5"/></svg>',
			'title' => __( 'Đội ngũ bản địa, am hiểu thực tế', 'realistic-asia' ),
			'text'  => __( 'Mọi chương trình đều do đội ngũ chuyên gia đang sinh sống, làm việc tại điểm đến thiết kế và trực tiếp khảo sát trước khi giới thiệu.', 'realistic-asia' ),
		),
		array(
			'icon'  => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.4" aria-hidden="true"><circle cx="12" cy="8" r="3.5"/><path d="M5.5 19.5c.8-3.4 3.4-5.5 6.5-5.5s5.7 2.1 6.5 5.5"/></svg>',
			'title' => __( 'Một chuyên gia phụ trách xuyên suốt', 'realistic-asia' ),
			'text'  => __( 'Từ yêu cầu đầu tiên đến ngày khởi hành, bạn chỉ cần làm việc với một chuyên gia duy nhất am hiểu doanh nghiệp và tệp khách của bạn.', 'realistic-asia' ),
		),
		array(
			'icon'  => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.4" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 7.5v4.7l3 1.8"/></svg>',
			'title' => __( 'Đề xuất nhanh, hỗ trợ 24/7', 'realistic-asia' ),
			'text'  => __( 'Phần lớn đề xuất thiết kế riêng được gửi trong 24 đến 48 giờ. Trên đường tour, khách hàng của bạn luôn kết nối được ngay với đội ngũ điều hành bản địa.', 'realistic-asia' ),
		),
	);

	$ra_process = array(
		array(
			'num'    => '01',
			'timing' => __( 'Ngày 0', 'realistic-asia' ),
			'title'  => __( 'Gửi yêu cầu thiết kế', 'realistic-asia' ),
			'text'   => __( 'Ngày đi dự kiến, số khách, sở thích, hạng khách sạn và ngân sách. Một email ngắn là đủ; biểu mẫu tư vấn giúp bạn không bỏ sót thông tin.', 'realistic-asia' ),
		),
		array(
			'num'    => '02',
			'timing' => __( '24–48 giờ', 'realistic-asia' ),
			'title'  => __( 'Nhận đề xuất trong 24–48 giờ', 'realistic-asia' ),
			'text'   => __( 'Lịch trình chi tiết từng ngày kèm khách sạn, hạng mục bao gồm và báo giá rõ ràng, trình bày gọn để bạn gửi thẳng cho khách.', 'realistic-asia' ),
		),
		array(
			'num'    => '03',
			'timing' => __( 'Theo nhu cầu', 'realistic-asia' ),
			'title'  => __( 'Cùng tinh chỉnh linh hoạt', 'realistic-asia' ),
			'text'   => __( 'Thay đổi khách sạn, nhịp đi hoặc trải nghiệm bao nhiêu lần tùy cần. Chuyên gia phụ trách luôn giữ từng phiên bản mạch lạc.', 'realistic-asia' ),
		),
		array(
			'num'    => '04',
			'timing' => __( 'Khi xác nhận', 'realistic-asia' ),
			'title'  => __( 'Xác nhận & giữ dịch vụ', 'realistic-asia' ),
			'text'   => __( 'Chúng tôi giữ dịch vụ khách sạn, hướng dẫn viên, vận chuyển và gửi xác nhận đặt dịch vụ cùng hóa đơn theo đúng điều khoản đã thống nhất.', 'realistic-asia' ),
		),
		array(
			'num'    => '05',
			'timing' => __( 'Trước khởi hành', 'realistic-asia' ),
			'title'  => __( 'Hồ sơ hành trình hoàn chỉnh', 'realistic-asia' ),
			'text'   => __( 'Lịch trình hoàn chỉnh, voucher dịch vụ, thông tin hướng dẫn viên, tài xế và số liên hệ khẩn cấp sẵn sàng cho bộ hồ sơ giao khách.', 'realistic-asia' ),
		),
		array(
			'num'    => '06',
			'timing' => __( 'Trong hành trình', 'realistic-asia' ),
			'title'  => __( 'Chăm sóc 24/7 trên đường tour', 'realistic-asia' ),
			'text'   => __( 'Các văn phòng tại Việt Nam, Thái Lan, Campuchia và Lào chăm sóc khách trực tiếp tại điểm đến kèm đường dây nóng 24/7 cho mọi tình huống gấp.', 'realistic-asia' ),
		),
		array(
			'num'    => '07',
			'timing' => __( 'Trong vài ngày', 'realistic-asia' ),
			'title'  => __( 'Tổng kết sau chuyến đi', 'realistic-asia' ),
			'text'   => __( 'Chúng tôi chia sẻ phản hồi của khách và những đúc kết thực tế để chương trình tiếp theo càng trọn vẹn hơn.', 'realistic-asia' ),
		),
	);

	$ra_partner_perks = array(
		array(
			'title' => __( 'Cổng đối tác (Agent Hub)', 'realistic-asia' ),
			'text'  => __( 'Cổng thông tin trực tuyến dành cho đối tác lữ hành, truy cập nhanh ngay từ thanh đầu mọi trang.', 'realistic-asia' ),
		),
		array(
			'title' => __( 'Đa ngôn ngữ tư vấn', 'realistic-asia' ),
			'text'  => __( 'Đội ngũ chuyên viên làm việc trực tiếp bằng tiếng Anh, tiếng Đức và tiếng Tây Ban Nha.', 'realistic-asia' ),
		),
		array(
			'title' => __( 'Đoàn riêng & MICE', 'realistic-asia' ),
			'text'  => __( 'Đoàn riêng, du lịch khen thưởng doanh nghiệp, hành trình học đường và sự kiện — cùng một đội ngũ vận hành.', 'realistic-asia' ),
		),
		array(
			'title' => __( 'Lựa chọn du lịch bền vững', 'realistic-asia' ),
			'text'  => __( 'Trải nghiệm cộng đồng và hệ thống khách sạn đạt chứng nhận bền vững sẵn sàng bổ sung vào mọi chương trình.', 'realistic-asia' ),
		),
	);

	$ra_stored_faqs  = ra_get_group( 'ra_faq', $ra_page_id );
	$ra_partner_faqs = array();
	if ( ! empty( $ra_stored_faqs ) ) {
		foreach ( $ra_stored_faqs as $ra_sf ) {
			if ( ! empty( $ra_sf['question'] ) ) {
				$ra_partner_faqs[] = array(
					'q' => (string) $ra_sf['question'],
					'a' => wp_strip_all_tags( (string) ( $ra_sf['answer'] ?? '' ) ),
				);
			}
		}
	}
	if ( empty( $ra_partner_faqs ) ) {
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
				'q' => __( 'Realistic Asia hoạt động tại những quốc gia nào?', 'realistic-asia' ),
				'a' => __( 'Việt Nam, Thái Lan, Campuchia và Lào với bốn văn phòng trực thuộc, cùng Trung Quốc, Nhật Bản, Hàn Quốc, Indonesia, Ấn Độ, Nepal, Sri Lanka, Malaysia, Singapore và Philippines thông qua mạng lưới đối tác bản địa tin cậy.', 'realistic-asia' ),
			),
			array(
				'q' => __( 'Đơn vị có đầy đủ giấy phép và chứng nhận không?', 'realistic-asia' ),
				'a' => __( 'Chúng tôi sở hữu Giấy phép Kinh doanh Dịch vụ Lữ hành Quốc tế số 01-1665/2022/CDLQGVN-GP LHQT và đạt chứng nhận Travelife Certified. Bạn có thể yêu cầu chuyên gia phụ trách gửi bản sao giấy phép và chứng nhận bất cứ lúc nào.', 'realistic-asia' ),
			),
			array(
				'q' => __( 'Ai sẽ trực tiếp chăm sóc khách hàng của tôi trên đường tour?', 'realistic-asia' ),
				'a' => __( 'Đội ngũ điều hành bản địa của chúng tôi tại từng quốc gia cùng các hướng dẫn viên và tài xế gắn bó lâu năm. Khách hàng của bạn luôn có số đường dây nóng 24/7 cho mọi tình huống khẩn cấp.', 'realistic-asia' ),
			),
		);
	}
	?>
	<main id="main" class="site-main" tabindex="-1">
		<header class="dst-hero ab-hero">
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
					<a class="button button--gold" href="<?php echo esc_url( $ra_partner_url ); ?>">
						<?php esc_html_e( 'Gửi yêu cầu thiết kế', 'realistic-asia' ); ?>
					</a>
					<a class="hero__ghost-link" href="#process">
						<?php esc_html_e( 'Xem quy trình 7 bước', 'realistic-asia' ); ?>
					</a>
				</div>
			</div>
		</header>

		<?php get_template_part( 'template-parts/navigation/about-tabs', null, array( 'active' => 'how' ) ); ?>

		<section class="band band--ivory hw-promises">
			<div class="container">
				<header class="band__head band__head--center">
					<p class="eyebrow eyebrow--gold-ink"><?php esc_html_e( 'Vì sao đồng hành cùng chúng tôi', 'realistic-asia' ); ?></p>
					<h2><?php esc_html_e( 'Ba cam kết bạn luôn có thể tin cậy', 'realistic-asia' ); ?></h2>
				</header>

				<div class="hw-promises__grid">
					<?php foreach ( $ra_promises as $ra_pr ) : ?>
						<article class="hw-promise-card">
							<span class="hw-promise-card__icon" aria-hidden="true">
								<?php echo $ra_pr['icon']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static inline SVG icon. ?>
							</span>
							<h3><?php echo esc_html( $ra_pr['title'] ); ?></h3>
							<p><?php echo esc_html( $ra_pr['text'] ); ?></p>
						</article>
					<?php endforeach; ?>
				</div>
			</div>
		</section>

		<section id="process" class="band band--forest band--pat-scales hw-process">
			<div class="container">
				<header class="ab-section-head hw-process__head">
					<div>
						<p class="eyebrow eyebrow--gold"><?php esc_html_e( 'Quy trình làm việc', 'realistic-asia' ); ?></p>
						<h2><?php esc_html_e( 'Từ yêu cầu ban đầu đến chuyến bay trở về', 'realistic-asia' ); ?></h2>
					</div>
					<a class="hero__ghost-link" href="<?php echo esc_url( $ra_partner_url ); ?>">
						<?php esc_html_e( 'Bắt đầu bằng một yêu cầu', 'realistic-asia' ); ?>
					</a>
				</header>

				<ol class="hw-process__grid">
					<?php foreach ( $ra_process as $ra_step ) : ?>
						<li class="hw-step">
							<span class="hw-step__num" aria-hidden="true"><?php echo esc_html( $ra_step['num'] ); ?></span>
							<p class="hw-step__timing"><?php echo esc_html( $ra_step['timing'] ); ?></p>
							<h3><?php echo esc_html( $ra_step['title'] ); ?></h3>
							<p class="hw-step__text"><?php echo esc_html( $ra_step['text'] ); ?></p>
						</li>
					<?php endforeach; ?>
				</ol>
			</div>
		</section>

		<section class="band band--stone hw-gets">
			<div class="container hw-gets__layout">
				<div class="hw-gets__main">
					<p class="eyebrow eyebrow--gold-ink"><?php esc_html_e( 'Dành cho đối tác', 'realistic-asia' ); ?></p>
					<h2 class="hw-gets__title"><?php esc_html_e( 'Những giá trị đồng hành cùng đối tác', 'realistic-asia' ); ?></h2>

					<div class="hw-perks-grid">
						<?php foreach ( $ra_partner_perks as $ra_pk ) : ?>
							<div class="hw-perk">
								<h3><?php echo esc_html( $ra_pk['title'] ); ?></h3>
								<p><?php echo esc_html( $ra_pk['text'] ); ?></p>
							</div>
						<?php endforeach; ?>
					</div>

					<div class="hw-gets__actions">
						<a class="button button--dark" href="<?php echo esc_url( $ra_agent_hub_url ); ?>">
							<?php esc_html_e( 'Mở Cổng đối tác', 'realistic-asia' ); ?>
						</a>
						<a class="editorial-link" href="<?php echo esc_url( $ra_tailor ); ?>">
							<?php esc_html_e( 'Dịch vụ của chúng tôi', 'realistic-asia' ); ?>
						</a>
					</div>
				</div>

				<aside class="hw-cert-card">
					<h3><?php esc_html_e( 'Pháp lý & chứng nhận', 'realistic-asia' ); ?></h3>
					<dl class="hw-cert-list">
						<div class="hw-cert-row">
							<dt><?php esc_html_e( 'Giấy phép Kinh doanh Dịch vụ Lữ hành Quốc tế', 'realistic-asia' ); ?></dt>
							<dd>01-1665/2022/CDLQGVN-GP LHQT</dd>
						</div>
						<div class="hw-cert-row">
							<dt><?php esc_html_e( 'Bền vững', 'realistic-asia' ); ?></dt>
							<dd>Travelife Certified</dd>
						</div>
						<div class="hw-cert-row">
							<dt><?php esc_html_e( 'Mạng lưới đối tác', 'realistic-asia' ); ?></dt>
							<dd><?php esc_html_e( 'Đối tác Ensemble Travel', 'realistic-asia' ); ?></dd>
						</div>
						<div class="hw-cert-row">
							<dt><?php esc_html_e( 'Hoạt động từ', 'realistic-asia' ); ?></dt>
							<dd><?php esc_html_e( '2011 · 15 năm', 'realistic-asia' ); ?></dd>
						</div>
						<div class="hw-cert-row">
							<dt><?php esc_html_e( 'Đường dây nóng', 'realistic-asia' ); ?></dt>
							<dd><a href="tel:+84977860338">+84 977 860 338</a></dd>
						</div>
					</dl>

					<?php if ( ! empty( $ra_creds ) ) : ?>
						<div class="hw-cert-logos">
							<?php foreach ( $ra_creds as $ra_cr ) : ?>
								<?php
								$ra_cid = (int) ( $ra_cr['image'] ?? 0 );
								$ra_alt = (string) ( $ra_cr['alt'] ?? '' );
								if ( ! $ra_cid ) {
									continue;
								}
								?>
								<span class="hw-cert-logo">
									<?php ra_image( $ra_cid, 'medium', array( 'alt' => $ra_alt ) ); ?>
								</span>
							<?php endforeach; ?>
						</div>
					<?php endif; ?>
				</aside>
			</div>
		</section>

		<section class="band band--ivory hw-faq">
			<div class="container hw-faq__layout">
				<div class="hw-faq__intro">
					<p class="eyebrow eyebrow--gold-ink"><?php esc_html_e( 'Hỏi đáp', 'realistic-asia' ); ?></p>
					<h2><?php esc_html_e( 'Câu hỏi thường gặp từ đối tác', 'realistic-asia' ); ?></h2>
					<p class="hw-faq__lead">
						<?php esc_html_e( 'Còn câu hỏi khác? Hãy nhắn cho chúng tôi để chuyên gia phụ trách phản hồi trực tiếp.', 'realistic-asia' ); ?>
					</p>
				</div>

				<div class="faq__list hw-faq__list">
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
				'eyebrow'         => __( 'Làm việc cùng chúng tôi', 'realistic-asia' ),
				'title'           => __( 'Cùng nhau thiết kế chương trình tiếp theo cho khách hàng của bạn', 'realistic-asia' ),
				'lead'            => __( 'Chia sẻ về khách hàng của bạn để đội ngũ bản địa của chúng tôi gửi lại đề xuất thiết kế riêng, thường trong vòng 24 đến 48 giờ.', 'realistic-asia' ),
				'primary_label'   => __( 'Bắt đầu yêu cầu tư vấn', 'realistic-asia' ),
				'primary_url'     => $ra_partner_url,
				'secondary_label' => 'request@realisticasia.com',
				'secondary_url'   => 'mailto:request@realisticasia.com',
				'divider'         => true,
			)
		);
		?>
	</main>
	<?php
endwhile;

get_footer();
