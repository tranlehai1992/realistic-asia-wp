<?php
/**
 * Template Name: Về chúng tôi (About Us)
 *
 * Matches realisticasia.com/about-us:
 * - Full-bleed Hero ("Local people, running real journeys")
 * - 4-tab About sub-navigation + 4-column Company Proof Glance bar
 * - Split "Who we are" story (editable WP content + ao dai team photo) + 4 milestones
 * - Deep Forest "Our philosophy" manifesto quote + 4 numbered dark pillars
 * - "Where we are": 4 own offices + Partner representatives card
 * - "The people": 4 founders & leadership portraits from WP option `ra_team_roster`
 * - Credentials & accreditation trust bar from WP option `ra_credentials` + Tour Licence
 * - Deep Forest "Work with us" closing CTA band
 *
 * @package RealisticAsia
 */

declare( strict_types = 1 );

get_header();

while ( have_posts() ) :
	the_post();

	$ra_page_id    = (int) get_the_ID();
	$ra_is_vi      = ( 'vi' === ra_current_lang() );
	$ra_hero_id    = (int) get_post_thumbnail_id( $ra_page_id ) ?: ra_get_home_hero_image_id();
	$ra_story_img  = (int) get_post_meta( $ra_page_id, 'ra_cover_image', true );
	$ra_team       = ra_get_page_url( 'doi-ngu', '' );
	$ra_how        = ra_get_page_url( 'cach-lam-viec', '' );
	$ra_contact    = ra_get_page_url( 'lien-he', '/lien-he/' );
	$ra_partner    = add_query_arg( 'nhu-cau', 'partner', $ra_contact );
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
		array(
			'kicker' => '2011',
			'title'  => __( 'Thành lập tại Hà Nội', 'realistic-asia' ),
			'text'   => __( 'Chúng tôi khởi đầu với tên S Viet Travel, tổ chức các hành trình nhỏ, chăm chút tại Việt Nam.', 'realistic-asia' ),
		),
		array(
			'kicker' => __( 'Phát triển', 'realistic-asia' ),
			'title'  => __( 'Định hình thương hiệu Realistic Asia', 'realistic-asia' ),
			'text'   => __( 'Khi mở rộng sang Campuchia, Lào và Thái Lan, chúng tôi chọn tên gọi mới nói rõ giá trị cốt lõi: những hành trình trung thực và vận hành chuẩn mực.', 'realistic-asia' ),
		),
		array(
			'kicker' => __( 'Mở rộng khu vực', 'realistic-asia' ),
			'title'  => __( 'Văn phòng ngay tại điểm đến', 'realistic-asia' ),
			'text'   => __( 'Đội ngũ trực thuộc tại Bangkok, Siem Reap và Luang Prabang phối hợp chặt chẽ cùng trụ sở chính tại Hà Nội.', 'realistic-asia' ),
		),
		array(
			'kicker' => __( 'Hiện tại', 'realistic-asia' ),
			'title'  => __( 'Đối tác tin cậy của ngành lữ hành', 'realistic-asia' ),
			'text'   => __( 'Các hãng lữ hành, đại lý và chuyên viên tư vấn tại châu Âu, Bắc Mỹ và Úc tin tưởng gửi gắm khách hàng và đoàn nhóm cho chúng tôi.', 'realistic-asia' ),
		),
	);

	$ra_pillars = array(
		array(
			'num'   => '01',
			'title' => __( 'Đội ngũ sáng tạo', 'realistic-asia' ),
			'text'  => __( 'Nhân sự của chúng tôi tại mỗi điểm đến luôn tìm kiếm địa danh, người bản địa và trải nghiệm mới để bạn luôn có điều tươi mới giới thiệu tới khách hàng.', 'realistic-asia' ),
		),
		array(
			'num'   => '02',
			'title' => __( 'Hòa mình bản địa', 'realistic-asia' ),
			'text'  => __( 'Chúng tôi hợp tác cùng cộng đồng và chuyên gia địa phương để mang lại góc nhìn chân thực vào đời sống thường nhật, không phải phiên bản dàn dựng.', 'realistic-asia' ),
		),
		array(
			'num'   => '03',
			'title' => __( 'Trách nhiệm là mặc định', 'realistic-asia' ),
			'text'  => __( 'Chúng tôi ưu tiên nhà cung cấp thuộc sở hữu địa phương và trải nghiệm gìn giữ tri thức truyền thống. Chúng tôi đạt chứng nhận Travelife Certified.', 'realistic-asia' ),
		),
		array(
			'num'   => '04',
			'title' => __( 'Dịch vụ cá nhân hóa', 'realistic-asia' ),
			'text'  => __( 'Chúng tôi thấu hiểu thương hiệu, tệp khách và cách bán hàng của bạn để xây dựng từng bản đề xuất phù hợp nhất.', 'realistic-asia' ),
		),
	);

	$ra_offices = array(
		array(
			'country' => __( 'Việt Nam', 'realistic-asia' ),
			'city'    => __( 'Hà Nội', 'realistic-asia' ),
			'role'    => __( 'Trụ sở chính', 'realistic-asia' ),
			'lead'    => $ra_is_vi ? 'Hien Do, Đồng sáng lập & CEO' : 'Hien Do, Co-Founder & CEO',
		),
		array(
			'country' => __( 'Thái Lan', 'realistic-asia' ),
			'city'    => 'Bangkok',
			'role'    => 'Realistic Asia (Thailand) Co., Ltd',
			'lead'    => 'Kasem Janngam (Eak)',
		),
		array(
			'country' => __( 'Campuchia', 'realistic-asia' ),
			'city'    => 'Siem Reap',
			'role'    => __( 'Văn phòng đại diện', 'realistic-asia' ),
			'lead'    => 'Sorn Vireak',
		),
		array(
			'country' => __( 'Lào', 'realistic-asia' ),
			'city'    => 'Luang Prabang',
			'role'    => __( 'Văn phòng đại diện', 'realistic-asia' ),
			'lead'    => 'Thavinh Manoroth',
		),
	);

	$ra_reps = array(
		array(
			'market' => __( 'Vương quốc Anh', 'realistic-asia' ),
			'name'   => 'Mark Anderson',
		),
		array(
			'market' => __( 'Hoa Kỳ', 'realistic-asia' ),
			'name'   => 'Kristen Moore',
		),
		array(
			'market' => __( 'Úc & New Zealand', 'realistic-asia' ),
			'name'   => 'Kirsty Thomas',
		),
	);
	?>
	<main id="main" class="site-main" tabindex="-1">
		<header class="dst-hero ab-hero">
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
						<p class="glance-strip__note"><?php esc_html_e( 'Chuyên gia tại châu Á và thị trường đối tác', 'realistic-asia' ); ?></p>
					</div>
					<div class="glance-strip__item">
						<p class="glance-strip__label"><?php esc_html_e( 'Bền vững', 'realistic-asia' ); ?></p>
						<p class="glance-strip__value">Travelife</p>
						<p class="glance-strip__note"><?php esc_html_e( 'Đơn vị điều hành đạt chứng nhận', 'realistic-asia' ); ?></p>
					</div>
				</div>
			</div>
		</section>

		<section class="band band--stone ab-story">
			<div class="container">
				<div class="ab-story__top">
					<div class="ab-story__copy">
						<p class="eyebrow eyebrow--gold-ink"><?php esc_html_e( 'Chúng tôi là ai', 'realistic-asia' ); ?></p>
						<h2 class="ab-story__title"><?php esc_html_e( 'Một doanh nghiệp từ Hà Nội lớn lên cùng các đối tác', 'realistic-asia' ); ?></h2>
						<?php if ( '' !== trim( (string) get_the_content() ) ) : ?>
							<div class="ab-story__body"><?php the_content(); ?></div>
						<?php endif; ?>
					</div>

					<?php if ( $ra_story_img ) : ?>
						<figure class="ab-story__figure">
							<?php ra_image( $ra_story_img, 'ra-hero' ); ?>
							<figcaption><?php esc_html_e( 'Đội ngũ Realistic Asia trong tà áo dài trước văn phòng Hà Nội.', 'realistic-asia' ); ?></figcaption>
						</figure>
					<?php endif; ?>
				</div>

				<div class="ab-milestones">
					<?php foreach ( $ra_milestones as $ra_ms ) : ?>
						<div class="ab-milestone">
							<p class="ab-milestone__kicker"><?php echo esc_html( $ra_ms['kicker'] ); ?></p>
							<h3><?php echo esc_html( $ra_ms['title'] ); ?></h3>
							<p><?php echo esc_html( $ra_ms['text'] ); ?></p>
						</div>
					<?php endforeach; ?>
				</div>
			</div>
		</section>

		<section class="band band--forest band--pat-scales ab-belief">
			<div class="container">
				<p class="eyebrow eyebrow--gold"><?php esc_html_e( 'Triết lý của chúng tôi', 'realistic-asia' ); ?></p>
				<p class="ab-belief__quote">
					<?php esc_html_e( 'Du lịch là cơ hội để bước vào một nền văn hóa khác, chứ không chỉ ngắm nhìn từ bên ngoài. Sứ mệnh của chúng tôi là hiện thực hóa điều đó một cách an toàn và trân trọng mảnh đất chúng tôi gọi là nhà.', 'realistic-asia' ); ?>
				</p>

				<div class="ab-pillars">
					<?php foreach ( $ra_pillars as $ra_p ) : ?>
						<div class="ab-pillar">
							<span class="ab-pillar__num" aria-hidden="true"><?php echo esc_html( $ra_p['num'] ); ?></span>
							<h3><?php echo esc_html( $ra_p['title'] ); ?></h3>
							<p><?php echo esc_html( $ra_p['text'] ); ?></p>
						</div>
					<?php endforeach; ?>
				</div>
			</div>
		</section>

		<section id="offices" class="band band--ivory ab-where">
			<div class="container">
				<header class="ab-section-head">
					<div>
						<p class="eyebrow eyebrow--gold-ink"><?php esc_html_e( 'Mạng lưới văn phòng', 'realistic-asia' ); ?></p>
						<h2><?php esc_html_e( 'Đội ngũ trực thuộc ngay tại điểm đến', 'realistic-asia' ); ?></h2>
					</div>
					<a class="editorial-link" href="<?php echo esc_url( $ra_contact ); ?>">
						<?php esc_html_e( 'Liên hệ văn phòng', 'realistic-asia' ); ?>
					</a>
				</header>

				<div class="ab-where__grid">
					<div class="ab-offices">
						<?php foreach ( $ra_offices as $ra_of ) : ?>
							<div class="ab-office">
								<p class="ab-office__country"><?php echo esc_html( $ra_of['country'] ); ?></p>
								<h3><?php echo esc_html( $ra_of['city'] ); ?></h3>
								<p class="ab-office__role"><?php echo esc_html( $ra_of['role'] ); ?></p>
								<p class="ab-office__lead"><?php echo esc_html( $ra_of['lead'] ); ?></p>
							</div>
						<?php endforeach; ?>
					</div>

					<aside class="ab-reps">
						<h3><?php esc_html_e( 'Đại diện tại thị trường đối tác', 'realistic-asia' ); ?></h3>
						<p class="ab-reps__lead"><?php esc_html_e( 'Trao đổi cùng người phụ trách ngay trong múi giờ của bạn.', 'realistic-asia' ); ?></p>
						<dl class="ab-reps__list">
							<?php foreach ( $ra_reps as $ra_rep ) : ?>
								<div class="ab-reps__row">
									<dt><?php echo esc_html( $ra_rep['market'] ); ?></dt>
									<dd><?php echo esc_html( $ra_rep['name'] ); ?></dd>
								</div>
							<?php endforeach; ?>
						</dl>
					</aside>
				</div>
			</div>
		</section>

		<?php if ( ! empty( $ra_leaders ) ) : ?>
			<section class="band band--stone ab-leaders">
				<div class="container">
					<header class="ab-section-head">
						<div>
							<p class="eyebrow eyebrow--gold-ink"><?php esc_html_e( 'Con người', 'realistic-asia' ); ?></p>
							<h2><?php esc_html_e( 'Dẫn dắt bởi những nhà sáng lập và đội ngũ gắn bó', 'realistic-asia' ); ?></h2>
						</div>
						<a class="editorial-link" href="<?php echo esc_url( $ra_team ); ?>">
							<?php esc_html_e( 'Gặp gỡ cả 51 thành viên', 'realistic-asia' ); ?>
						</a>
					</header>

					<div class="ab-leaders__grid">
						<?php foreach ( $ra_leaders as $ra_l ) : ?>
							<?php
							$ra_limg   = (int) ( $ra_l['image'] ?? 0 );
							$ra_lname  = (string) ( $ra_l['name'] ?? '' );
							$ra_lrole  = $ra_is_vi ? (string) ( $ra_l['role_vi'] ?? '' ) : (string) ( $ra_l['role_en'] ?? '' );
							$ra_anchor = ! empty( $ra_l['id'] ) ? '#' . sanitize_html_class( (string) $ra_l['id'] ) : '';
							?>
							<article class="dst-team-card ab-leader-card">
								<a class="ab-leader-card__link" href="<?php echo esc_url( $ra_team . $ra_anchor ); ?>">
									<span class="dst-team-card__media ab-leader-card__media">
										<?php if ( $ra_limg ) : ?>
											<?php ra_image( $ra_limg, 'ra-card' ); ?>
										<?php endif; ?>
									</span>
									<strong class="dst-team-card__name"><?php echo esc_html( $ra_lname ); ?></strong>
									<small class="dst-team-card__role"><?php echo esc_html( $ra_lrole ); ?></small>
								</a>
							</article>
						<?php endforeach; ?>
					</div>
				</div>
			</section>
		<?php endif; ?>

		<?php if ( ! empty( $ra_creds ) ) : ?>
			<section class="ab-creds" aria-label="<?php esc_attr_e( 'Chứng nhận & uy tín', 'realistic-asia' ); ?>">
				<div class="container ab-creds__inner">
					<p class="ab-creds__label"><?php esc_html_e( 'Chứng nhận & uy tín', 'realistic-asia' ); ?></p>
					<div class="ab-creds__logos">
						<?php foreach ( $ra_creds as $ra_cr ) : ?>
							<?php
							$ra_cid = (int) ( $ra_cr['image'] ?? 0 );
							$ra_url = trim( (string) ( $ra_cr['url'] ?? '' ) );
							$ra_alt = (string) ( $ra_cr['alt'] ?? '' );
							if ( ! $ra_cid ) {
								continue;
							}
							?>
							<?php if ( '' !== $ra_url ) : ?>
								<a class="ab-creds__logo" href="<?php echo esc_url( $ra_url ); ?>" target="_blank" rel="noopener" aria-label="<?php echo esc_attr( $ra_alt ); ?>">
									<?php ra_image( $ra_cid, 'medium', array( 'alt' => $ra_alt ) ); ?>
								</a>
							<?php else : ?>
								<span class="ab-creds__logo">
									<?php ra_image( $ra_cid, 'medium', array( 'alt' => $ra_alt ) ); ?>
								</span>
							<?php endif; ?>
						<?php endforeach; ?>
					</div>
					<p class="ab-creds__licence">
						<span><?php esc_html_e( 'Giấy phép Kinh doanh Dịch vụ Lữ hành Quốc tế', 'realistic-asia' ); ?></span>
						<strong>01-1665/2022/CDLQGVN-GP LHQT</strong>
					</p>
				</div>
			</section>
		<?php endif; ?>

		<?php
		get_template_part(
			'template-parts/global/cta-dark',
			null,
			array(
				'eyebrow'         => __( 'Làm việc cùng chúng tôi', 'realistic-asia' ),
				'title'           => __( 'Cùng nhau thiết kế chương trình tiếp theo cho khách hàng của bạn', 'realistic-asia' ),
				'lead'            => __( 'Chia sẻ về khách hàng của bạn để đội ngũ bản địa của chúng tôi gửi lại đề xuất thiết kế riêng, thường trong vòng 24 đến 48 giờ.', 'realistic-asia' ),
				'primary_label'   => __( 'Bắt đầu yêu cầu tư vấn', 'realistic-asia' ),
				'primary_url'     => $ra_partner,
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
