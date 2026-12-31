<?php
/**
 * Template Name: Về chúng tôi (About Us)
 *
 * Matches realisticasia.com/about-us:
 * - Full-bleed 662px Hero ("Local people, running real journeys")
 * - 4-tab About sub-navigation + 4-column Company Proof Glance bar
 * - Company timeline & story ("A Hanoi company that grew with its partners")
 * - 4 core values + 4 local offices with office heads & partner reps
 * - "Led by its founders and a long-standing team" (4 leaders from WP option `ra_team_roster`)
 * - Credentials & accreditation badge strip (`ra_credentials` + International Tour Operator Licence)
 * - Deep Forest closing CTA band
 *
 * @package RealisticAsia
 */

declare( strict_types = 1 );

get_header();

while ( have_posts() ) :
	the_post();

	$ra_page_id = (int) get_the_ID();
	$ra_is_vi   = ( 'vi' === ra_current_lang() );
	$ra_hero_id = (int) get_post_thumbnail_id( $ra_page_id ) ?: ra_get_home_hero_image_id();
	$ra_team    = ra_get_page_url( 'doi-ngu', '' );
	$ra_how     = ra_get_page_url( 'cach-lam-viec', '' );
	$ra_contact = ra_get_page_url( 'lien-he', '/lien-he/' );
	if ( '' === $ra_team || home_url( '/' ) === $ra_team ) {
		$ra_team = '#offices';
	}
	if ( '' === $ra_how || home_url( '/' ) === $ra_how ) {
		$ra_how = $ra_contact;
	}

	$ra_roster  = get_option( 'ra_team_roster', array() );
	$ra_leaders = ! empty( $ra_roster[0]['members'] ) ? array_slice( (array) $ra_roster[0]['members'], 0, 4 ) : array();
	$ra_creds   = get_option( 'ra_credentials', array() );
	$ra_creds   = is_array( $ra_creds ) ? $ra_creds : array();

	$ra_milestones = array(
		array( 'year' => '2011', 'title' => __( 'Thành lập tại Hà Nội', 'realistic-asia' ), 'text' => __( 'Khởi đầu với một đội ngũ nhỏ các chuyên gia du lịch bản địa thiết kế hành trình riêng tại Việt Nam.', 'realistic-asia' ) ),
		array( 'year' => '2015', 'title' => __( 'Định hình thương hiệu Realistic Asia', 'realistic-asia' ), 'text' => __( 'Phát triển mô hình đối tác điều hành bản địa (DMC) tập trung vào trải nghiệm chân thực và du lịch bền vững.', 'realistic-asia' ) ),
		array( 'year' => '2019', 'title' => __( 'Mở rộng 4 văn phòng trực thuộc', 'realistic-asia' ), 'text' => __( 'Thiết lập đội ngũ điều hành trực tiếp tại Hà Nội, Bangkok, Siem Reap và Luang Prabang.', 'realistic-asia' ) ),
		array( 'year' => '2026', 'title' => __( 'Đối tác tin cậy của ngành lữ hành', 'realistic-asia' ), 'text' => __( 'Đạt chứng nhận Travelife Certified và đồng hành cùng các hãng lữ hành, chuyên gia tư vấn trên toàn cầu.', 'realistic-asia' ) ),
	);

	$ra_values = array(
		array( 'num' => '01', 'title' => __( 'Đội ngũ sáng tạo thực địa', 'realistic-asia' ), 'text' => __( 'Không lặp lại lịch trình rập khuôn — mỗi tuyến điểm đều được khảo sát trực tiếp và làm mới qua từng mùa.', 'realistic-asia' ) ),
		array( 'num' => '02', 'title' => __( 'Chạm sâu văn hóa bản địa', 'realistic-asia' ), 'text' => __( 'Kết nối du khách với nghệ nhân, đầu bếp, gia đình địa phương và những câu chuyện sống động.', 'realistic-asia' ) ),
		array( 'num' => '03', 'title' => __( 'Bền vững là tiêu chuẩn mặc định', 'realistic-asia' ), 'text' => __( 'Đặt cộng đồng và môi trường vào trọng tâm mọi quyết định chọn nhà cung cấp và vận hành.', 'realistic-asia' ) ),
		array( 'num' => '04', 'title' => __( 'Dịch vụ tận tâm cá nhân hóa', 'realistic-asia' ), 'text' => __( 'Một chuyên gia phụ trách xuyên suốt, phản hồi nhanh và hỗ trợ 24/7 khi khách đang trên hành trình.', 'realistic-asia' ) ),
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
				<p class="eyebrow eyebrow--gold dst-hero__kicker"><?php esc_html_e( 'Về Realistic Asia · Từ năm 2011', 'realistic-asia' ); ?></p>
				<h1 class="dst-hero__title"><?php esc_html_e( 'Con người bản địa vận hành những hành trình chân thực', 'realistic-asia' ); ?></h1>
				<p class="dst-hero__lead">
					<?php esc_html_e( 'Công ty điều hành du lịch bản địa (DMC) thành lập tại Hà Nội từ năm 2011. Suốt 15 năm, chúng tôi thiết kế và trực tiếp vận hành các hành trình khắp Đông Nam Á cho các đối tác lữ hành và khách hàng của họ.', 'realistic-asia' ); ?>
				</p>
				<div class="dst-hero__actions">
					<a class="button button--gold" href="<?php echo esc_url( $ra_how ); ?>">
						<?php esc_html_e( 'Cách chúng tôi hợp tác', 'realistic-asia' ); ?>
					</a>
					<a class="hero__ghost-link" href="<?php echo esc_url( $ra_team ); ?>">
						<?php esc_html_e( 'Gặp gỡ đội ngũ', 'realistic-asia' ); ?>
					</a>
				</div>
			</div>
		</header>

		<?php get_template_part( 'template-parts/navigation/about-tabs', null, array( 'active' => 'story' ) ); ?>

		<section class="glance-strip" aria-label="<?php esc_attr_e( 'Dấu ấn Realistic Asia', 'realistic-asia' ); ?>">
			<div class="container">
				<div class="glance-strip__grid">
					<div class="glance-strip__item">
						<p class="glance-strip__label"><?php esc_html_e( 'Kinh nghiệm', 'realistic-asia' ); ?></p>
						<p class="glance-strip__value"><?php esc_html_e( '15 năm', 'realistic-asia' ); ?></p>
						<p class="glance-strip__note"><?php esc_html_e( 'thành lập tại Hà Nội năm 2011', 'realistic-asia' ); ?></p>
					</div>
					<div class="glance-strip__item">
						<p class="glance-strip__label"><?php esc_html_e( 'Văn phòng trực thuộc', 'realistic-asia' ); ?></p>
						<p class="glance-strip__value"><?php esc_html_e( '4 quốc gia', 'realistic-asia' ); ?></p>
						<p class="glance-strip__note"><?php esc_html_e( 'Việt Nam · Thái Lan · Campuchia · Lào', 'realistic-asia' ); ?></p>
					</div>
					<div class="glance-strip__item">
						<p class="glance-strip__label"><?php esc_html_e( 'Đội ngũ', 'realistic-asia' ); ?></p>
						<p class="glance-strip__value">51+</p>
						<p class="glance-strip__note"><?php esc_html_e( 'chuyên viên tư vấn & điều hành', 'realistic-asia' ); ?></p>
					</div>
					<div class="glance-strip__item">
						<p class="glance-strip__label"><?php esc_html_e( 'Bền vững', 'realistic-asia' ); ?></p>
						<p class="glance-strip__value">Travelife</p>
						<p class="glance-strip__note"><?php esc_html_e( 'Đơn vị lữ hành đạt chứng nhận', 'realistic-asia' ); ?></p>
					</div>
				</div>
			</div>
		</section>

		<section class="band band--ivory">
			<div class="container">
				<div class="svc-intro">
					<p class="eyebrow eyebrow--gold-ink"><?php esc_html_e( 'Hành trình phát triển', 'realistic-asia' ); ?></p>
					<h2><?php esc_html_e( 'Một doanh nghiệp từ Hà Nội lớn lên cùng các đối tác', 'realistic-asia' ); ?></h2>
					<?php if ( '' !== trim( (string) get_the_content() ) ) : ?>
						<div class="prose"><?php the_content(); ?></div>
					<?php endif; ?>
				</div>

				<div class="svc-steps-grid">
					<?php foreach ( $ra_milestones as $ra_ms ) : ?>
						<div class="svc-step">
							<span class="svc-step__num"><?php echo esc_html( $ra_ms['year'] ); ?></span>
							<h3><?php echo esc_html( $ra_ms['title'] ); ?></h3>
							<p><?php echo esc_html( $ra_ms['text'] ); ?></p>
						</div>
					<?php endforeach; ?>
				</div>
			</div>
		</section>

		<section class="band band--stone band--pat-rings">
			<div class="container">
				<header class="band__head band__head--center">
					<p class="eyebrow eyebrow--gold-ink"><?php esc_html_e( 'Giá trị cốt lõi', 'realistic-asia' ); ?></p>
					<h2><?php esc_html_e( 'Điều tạo nên sự khác biệt trong từng hành trình', 'realistic-asia' ); ?></h2>
				</header>
				<div class="rt-pillars-grid">
					<?php foreach ( $ra_values as $ra_v ) : ?>
						<div class="svc-handle-item">
							<span class="svc-step__num"><?php echo esc_html( $ra_v['num'] ); ?></span>
							<h3><?php echo esc_html( $ra_v['title'] ); ?></h3>
							<p><?php echo esc_html( $ra_v['text'] ); ?></p>
						</div>
					<?php endforeach; ?>
				</div>
			</div>
		</section>

		<section id="offices" class="band band--ivory">
			<div class="container">
				<header class="band__head band__head--center">
					<p class="eyebrow eyebrow--gold-ink"><?php esc_html_e( 'Văn phòng bản địa', 'realistic-asia' ); ?></p>
					<h2><?php esc_html_e( 'Đội ngũ trực thuộc ngay tại điểm đến', 'realistic-asia' ); ?></h2>
				</header>
				<div class="svc-steps-grid">
					<div class="svc-step">
						<span class="svc-step__num">01</span>
						<h3><?php esc_html_e( 'Việt Nam — Hà Nội', 'realistic-asia' ); ?></h3>
						<p><strong>Hien Do</strong> · <?php esc_html_e( 'Trụ sở chính · 51 Galaxy 4, Galaxy Tố Hữu, Hà Đông, Hà Nội', 'realistic-asia' ); ?></p>
					</div>
					<div class="svc-step">
						<span class="svc-step__num">02</span>
						<h3><?php esc_html_e( 'Thái Lan — Bangkok', 'realistic-asia' ); ?></h3>
						<p><strong>Kasem Janngam (Eak)</strong> · No. 71 G.P. House, Ground Floor, Sap Road, Si Phraya, Bang Rak, Bangkok 10500</p>
					</div>
					<div class="svc-step">
						<span class="svc-step__num">03</span>
						<h3><?php esc_html_e( 'Campuchia — Siem Reap', 'realistic-asia' ); ?></h3>
						<p><strong>Sorn Vireak</strong> · Sangkat Svay Dangkum, Siem Reap 171101</p>
					</div>
					<div class="svc-step">
						<span class="svc-step__num">04</span>
						<h3><?php esc_html_e( 'Lào — Luang Prabang', 'realistic-asia' ); ?></h3>
						<p><strong>Thavinh Manoroth</strong> · Nasamphan Village, Luang Prabang 0600</p>
					</div>
				</div>
			</div>
		</section>

		<?php if ( ! empty( $ra_leaders ) ) : ?>
			<section class="band band--stone">
				<div class="container">
					<div class="dst-guests__head">
						<div>
							<p class="eyebrow eyebrow--gold-ink"><?php esc_html_e( 'Con người', 'realistic-asia' ); ?></p>
							<h2><?php esc_html_e( 'Dẫn dắt bởi những nhà sáng lập và đội ngũ gắn bó', 'realistic-asia' ); ?></h2>
						</div>
						<a class="editorial-link" href="<?php echo esc_url( $ra_team ); ?>">
							<?php esc_html_e( 'Gặp gỡ cả 51 thành viên', 'realistic-asia' ); ?>
						</a>
					</div>

					<div class="dst-stay-grid">
						<?php foreach ( $ra_leaders as $ra_l ) : ?>
							<?php
							$ra_limg  = (int) ( $ra_l['image'] ?? 0 );
							$ra_lname = (string) ( $ra_l['name'] ?? '' );
							$ra_lrole = $ra_is_vi ? (string) ( $ra_l['role_vi'] ?? '' ) : (string) ( $ra_l['role_en'] ?? '' );
							?>
							<article class="dst-team-card">
								<span class="dst-team-card__media">
									<?php if ( $ra_limg ) : ?>
										<?php ra_image( $ra_limg, 'ra-card' ); ?>
									<?php endif; ?>
								</span>
								<strong class="dst-team-card__name"><?php echo esc_html( $ra_lname ); ?></strong>
								<small class="dst-team-card__role"><?php echo esc_html( $ra_lrole ); ?></small>
							</article>
						<?php endforeach; ?>
					</div>
				</div>
			</section>
		<?php endif; ?>

		<?php if ( ! empty( $ra_creds ) ) : ?>
			<section class="band band--ivory credentials-bar">
				<div class="container credentials-bar__inner">
					<div>
						<p class="eyebrow eyebrow--gold-ink"><?php esc_html_e( 'Chứng nhận & Pháp lý', 'realistic-asia' ); ?></p>
						<p class="credentials-bar__licence">
							<?php esc_html_e( 'Giấy phép Kinh doanh Dịch vụ Lữ hành Quốc tế:', 'realistic-asia' ); ?>
							<strong>01-1665/2022/CDLQGVN-GP LHQT</strong>
						</p>
					</div>
					<div class="credentials-bar__logos">
						<?php foreach ( $ra_creds as $ra_cr ) : ?>
							<?php
							$ra_cid = (int) ( $ra_cr['image'] ?? 0 );
							if ( ! $ra_cid ) {
								continue;
							}
							?>
							<span class="credentials-bar__logo">
								<?php ra_image( $ra_cid, 'medium' ); ?>
							</span>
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
				'title'           => __( 'Cùng nhau thiết kế chương trình tiếp theo cho khách hàng của bạn', 'realistic-asia' ),
				'primary_label'   => __( 'Bắt đầu yêu cầu tư vấn', 'realistic-asia' ),
				'primary_url'     => $ra_contact,
				'secondary_label' => 'request@realisticasia.com',
				'secondary_url'   => 'mailto:request@realisticasia.com',
			)
		);
		?>
	</main>
	<?php
endwhile;

get_footer();
