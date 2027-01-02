<?php
/**
 * Template Name: Trang liên hệ
 *
 * Upgraded 1-to-1 with realisticasia.com/contact-us:
 * - Compact dark banner with right-side faded lotus cover photo (`ra_cover_image`)
 * - 2-column split over warm arched ivory:
 *   - Left: White Contact/Enquiry card with full GET prefill (?tour=, ?t=,
 *     ?trai-nghiem=, ?nhu-cau=, ?diem-den=, ?ghi-chu=, ?note=, ?as=, ?topic=),
 *     B2B conditional fields, phone/WhatsApp dial codes, video consultation slot,
 *     live message counter, and Privacy Policy consent checkbox.
 *   - Right Box 1: Warm Stone HQ card with Hien Do circular portrait, 3 icon
 *     channel cards, and official WhatsApp button (+84 971 900 132).
 *   - Right Box 2: White "Our offices & representatives" card listing all 6
 *     regional/international offices with named representatives, phones & emails.
 *
 * @package RealisticAsia
 */

declare( strict_types = 1 );

get_header();

while ( have_posts() ) :
	the_post();

	$ra_page_id   = get_the_ID();
	$ra_cover_id  = (int) get_post_meta( $ra_page_id, 'ra_cover_image', true );
	$ra_hien_id   = 0;
	$ra_roster    = get_option( 'ra_team_roster', array() );
	if ( is_array( $ra_roster ) ) {
		foreach ( $ra_roster as $ra_grp ) {
			$ra_members = is_array( $ra_grp ) && isset( $ra_grp['members'] ) && is_array( $ra_grp['members'] )
				? $ra_grp['members']
				: array( $ra_grp );
			foreach ( $ra_members as $ra_m ) {
				if ( is_array( $ra_m ) && isset( $ra_m['name'] ) && stripos( (string) $ra_m['name'], 'Hien Do' ) !== false ) {
					$ra_hien_id = (int) ( $ra_m['image'] ?? $ra_m['photo_id'] ?? $ra_m['photo'] ?? 0 );
					break 2;
				}
			}
		}
	}

	$ra_wa_msg = rawurlencode( __( 'Xin chào Realistic Asia, tôi muốn trao đổi về kế hoạch hành trình / hợp tác.', 'realistic-asia' ) );
	$ra_wa_url = 'https://wa.me/84971900132?text=' . $ra_wa_msg;

	$ra_rep_offices = array(
		array(
			'office'  => __( 'Văn phòng đại diện Mỹ', 'realistic-asia' ),
			'address' => 'PO Box 24, Allenwood NJ 08720',
			'rep'     => 'Kristen Moore',
			'phone'   => '+1 908-216-7747',
			'tel'     => '+19082167747',
			'email'   => 'bd@realisticasia.com',
		),
		array(
			'office'  => __( 'Văn phòng đại diện Úc & New Zealand', 'realistic-asia' ),
			'address' => 'Melbourne, Australia',
			'rep'     => 'Kirsty Thomas-Thoeun',
			'phone'   => '+61 439 194 249',
			'tel'     => '+61439194249',
			'email'   => 'kirsty@realisticasia.com',
		),
		array(
			'office'  => 'Realistic Asia (Thailand) Co., Ltd',
			'address' => 'No. 71 G.P. House, Ground Flr., Sap Road, Si Phraya, Bangrak, Bangkok 10500',
			'rep'     => 'Mr. Aek',
			'phone'   => '+84 977 860 338',
			'tel'     => '+84977860338',
			'email'   => 'sales@realisticasia.com',
		),
		array(
			'office'  => __( 'Văn phòng đại diện Campuchia', 'realistic-asia' ),
			'address' => 'Siem Reap, Cambodia',
			'rep'     => 'Mr. Pao Dararaksmey',
			'phone'   => '+84 977 860 338',
			'tel'     => '+84977860338',
			'email'   => 'sales@realisticasia.com',
		),
		array(
			'office'  => __( 'Văn phòng đại diện Lào', 'realistic-asia' ),
			'address' => 'Luang Prabang, Lao P.D.R.',
			'rep'     => 'Mr. Soulaxay Sengsavath',
			'phone'   => '+84 977 860 338',
			'tel'     => '+84977860338',
			'email'   => 'sales@realisticasia.com',
		),
		array(
			'office'  => __( 'Văn phòng đại diện Vương quốc Anh', 'realistic-asia' ),
			'address' => 'United Kingdom',
			'rep'     => 'Mark Anderson',
			'phone'   => '',
			'tel'     => '',
			'email'   => 'bd@realisticasia.com',
		),
	);
	?>
	<main id="main" class="site-main" tabindex="-1">
		<header class="contact-banner<?php echo $ra_cover_id > 0 ? ' contact-banner--has-media' : ''; ?>">
			<?php if ( $ra_cover_id > 0 ) : ?>
				<figure class="contact-banner__media" aria-hidden="true">
					<?php
					echo wp_get_attachment_image(
						$ra_cover_id,
						'full',
						false,
						array(
							'alt'           => '',
							'loading'       => 'eager',
							'fetchpriority' => 'high',
							'decoding'      => 'async',
						)
					);
					?>
				</figure>
			<?php endif; ?>
			<div class="container contact-banner__inner">
				<p class="contact-banner__kicker"><?php esc_html_e( 'Liên hệ', 'realistic-asia' ); ?></p>
				<h1 class="contact-banner__title"><?php esc_html_e( 'Chúng tôi luôn sẵn sàng lắng nghe bạn', 'realistic-asia' ); ?></h1>
				<p class="contact-banner__lead">
					<?php esc_html_e( 'Bạn có câu hỏi, đề xuất hợp tác hay đang ấp ủ một hành trình tại châu Á? Đội ngũ của chúng tôi tại điểm đến sẽ phản hồi trực tiếp.', 'realistic-asia' ); ?>
				</p>
			</div>
		</header>

		<section class="band band--ivory band--pat-arches contact-body">
			<div class="container">
				<?php get_template_part( 'template-parts/forms/enquiry-status' ); ?>

				<div class="contact-grid">
					<div class="contact-card">
						<h2 class="contact-card__title"><?php esc_html_e( 'Gửi tin nhắn cho chúng tôi', 'realistic-asia' ); ?></h2>
						<?php get_template_part( 'template-parts/forms/enquiry' ); ?>
					</div>

					<aside class="contact-aside" aria-label="<?php esc_attr_e( 'Thông tin liên hệ trực tiếp', 'realistic-asia' ); ?>">
						<div class="contact-box contact-box--warm">
							<div class="contact-hq-head">
								<div>
									<p class="eyebrow eyebrow--gold-ink"><?php esc_html_e( 'Trụ sở chính · Hà Nội, Việt Nam', 'realistic-asia' ); ?></p>
									<h2 class="contact-box__title"><?php esc_html_e( 'Trao đổi trực tiếp', 'realistic-asia' ); ?></h2>
									<p class="contact-box__sub">
										<strong><?php esc_html_e( 'Hien Do', 'realistic-asia' ); ?></strong>, <?php esc_html_e( 'Đồng sáng lập & CEO cùng đội ngũ kinh doanh của chúng tôi trực tiếp phản hồi.', 'realistic-asia' ); ?>
									</p>
								</div>
								<?php if ( $ra_hien_id > 0 ) : ?>
									<div class="contact-hq-avatar">
										<?php
										echo wp_get_attachment_image(
											$ra_hien_id,
											'thumbnail',
											false,
											array(
												'alt'      => 'Hien Do — Co-Founder & CEO',
												'loading'  => 'eager',
												'decoding' => 'async',
												'width'    => '96',
												'height'   => '96',
											)
										);
										?>
									</div>
								<?php endif; ?>
							</div>

							<div class="contact-channels">
								<a class="contact-channel" href="tel:+84977860338">
									<span class="contact-channel__ico" aria-hidden="true"><?php echo ra_icon( 'phone', 'ra-icon ra-icon--sm' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
									<span class="contact-channel__txt">
										<span class="contact-channel__label">Hotline</span>
										<strong class="contact-channel__val">+84 977 860 338</strong>
									</span>
								</a>
								<a class="contact-channel" href="tel:+18009566340">
									<span class="contact-channel__ico" aria-hidden="true"><?php echo ra_icon( 'phone', 'ra-icon ra-icon--sm' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
									<span class="contact-channel__txt">
										<span class="contact-channel__label"><?php esc_html_e( 'Mỹ & Canada (miễn cước)', 'realistic-asia' ); ?></span>
										<strong class="contact-channel__val">+1 (800) 956-6340</strong>
									</span>
								</a>
								<a class="contact-channel contact-channel--full" href="mailto:request@realisticasia.com">
									<span class="contact-channel__ico" aria-hidden="true"><?php echo ra_icon( 'mail', 'ra-icon ra-icon--sm' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
									<span class="contact-channel__txt">
										<span class="contact-channel__label">Email</span>
										<strong class="contact-channel__val">request@realisticasia.com</strong>
									</span>
								</a>
							</div>

							<a class="contact-wa-btn" href="<?php echo esc_url( $ra_wa_url ); ?>" target="_blank" rel="noopener">
								<?php echo ra_icon( 'whatsapp', 'ra-icon ra-icon--sm' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
								<span><?php esc_html_e( 'Nhắn tin qua WhatsApp', 'realistic-asia' ); ?></span>
							</a>
						</div>

						<div class="contact-box contact-reps">
							<h3 class="contact-box__title contact-reps__title"><?php esc_html_e( 'Văn phòng & Đại diện khu vực', 'realistic-asia' ); ?></h3>
							<ul class="contact-reps__list">
								<?php foreach ( $ra_rep_offices as $ra_rep ) : ?>
									<li class="contact-reps__row">
										<div class="contact-reps__office">
											<strong><?php echo esc_html( $ra_rep['office'] ); ?></strong>
											<span><?php echo esc_html( $ra_rep['address'] ); ?></span>
										</div>
										<div class="contact-reps__person">
											<strong><?php echo esc_html( $ra_rep['rep'] ); ?></strong>
											<?php if ( '' !== $ra_rep['phone'] ) : ?>
												<a href="tel:<?php echo esc_attr( $ra_rep['tel'] ); ?>"><?php echo esc_html( $ra_rep['phone'] ); ?></a>
											<?php endif; ?>
											<?php if ( '' !== $ra_rep['email'] ) : ?>
												<a href="mailto:<?php echo esc_attr( $ra_rep['email'] ); ?>"><?php echo esc_html( $ra_rep['email'] ); ?></a>
											<?php endif; ?>
										</div>
									</li>
								<?php endforeach; ?>
							</ul>
						</div>
					</aside>
				</div>
			</div>
		</section>
	</main>
	<?php
endwhile;

get_footer();
