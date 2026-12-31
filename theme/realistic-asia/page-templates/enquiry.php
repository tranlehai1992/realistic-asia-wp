<?php
/**
 * Template Name: Trang liên hệ
 *
 * Upgraded 1-to-1 with realisticasia.com/contact-us:
 * - Compact dark banner ("We'd love to hear from you")
 * - 2-column split: clean white enquiry card left (with ?trai-nghiem=, ?nhu-cau=,
 *   ?diem-den= prefill support!) + Warm Stone "Talk to us directly" & 4 Local Offices right.
 *
 * @package RealisticAsia
 */

declare( strict_types = 1 );

get_header();

while ( have_posts() ) :
	the_post();
	?>
	<main id="main" class="site-main" tabindex="-1">
		<header class="contact-banner">
			<div class="container contact-banner__inner">
				<p class="eyebrow eyebrow--gold dst-hero__kicker"><?php esc_html_e( 'Liên hệ', 'realistic-asia' ); ?></p>
				<h1 class="contact-banner__title"><?php esc_html_e( 'Chúng tôi luôn sẵn sàng lắng nghe bạn', 'realistic-asia' ); ?></h1>
				<p class="contact-banner__lead">
					<?php esc_html_e( 'Bạn có câu hỏi, đề xuất hợp tác hay đang ấp ủ một hành trình tại châu Á? Đội ngũ của chúng tôi tại điểm đến sẽ phản hồi trực tiếp.', 'realistic-asia' ); ?>
				</p>
			</div>
		</header>

		<section class="band band--ivory band--pat-arches">
			<div class="container">
				<?php get_template_part( 'template-parts/forms/enquiry-status' ); ?>

				<div class="contact-grid">
					<div class="contact-card">
						<h2 class="contact-card__title"><?php esc_html_e( 'Gửi yêu cầu cho chúng tôi', 'realistic-asia' ); ?></h2>
						<?php get_template_part( 'template-parts/forms/enquiry' ); ?>
					</div>

					<aside class="contact-aside" aria-label="<?php esc_attr_e( 'Thông tin liên hệ trực tiếp', 'realistic-asia' ); ?>">
						<div class="contact-box contact-box--warm">
							<p class="eyebrow eyebrow--gold-ink"><?php esc_html_e( 'Trụ sở chính · Hà Nội, Việt Nam', 'realistic-asia' ); ?></p>
							<h2 class="contact-box__title"><?php esc_html_e( 'Trao đổi trực tiếp', 'realistic-asia' ); ?></h2>
							<p class="contact-box__sub">
								<?php esc_html_e( 'Đội ngũ tư vấn và điều hành tại Hà Nội, Bangkok, Siem Reap và Luang Prabang trực tiếp phản hồi.', 'realistic-asia' ); ?>
							</p>

							<div class="contact-channels">
								<a class="contact-channel" href="tel:+84977860338">
									<span class="contact-channel__label">Hotline</span>
									<strong class="contact-channel__val">+84 977 860 338</strong>
								</a>
								<a class="contact-channel" href="tel:+18009566340">
									<span class="contact-channel__label"><?php esc_html_e( 'Mỹ & Canada (miễn cước)', 'realistic-asia' ); ?></span>
									<strong class="contact-channel__val">+1 (800) 956-6340</strong>
								</a>
								<a class="contact-channel contact-channel--full" href="mailto:request@realisticasia.com">
									<span class="contact-channel__label">Email</span>
									<strong class="contact-channel__val">request@realisticasia.com</strong>
								</a>
							</div>

							<a class="contact-wa-btn" href="https://wa.me/84977860338" target="_blank" rel="noopener">
								<?php echo ra_icon( 'whatsapp', 'ra-icon ra-icon--sm' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG helper. ?>
								<span><?php esc_html_e( 'Nhắn tin qua WhatsApp', 'realistic-asia' ); ?></span>
							</a>
						</div>

						<div class="contact-box">
							<h3 class="contact-box__title"><?php esc_html_e( 'Văn phòng bản địa', 'realistic-asia' ); ?></h3>
							<dl class="contact-offices">
								<div>
									<dt><?php esc_html_e( 'Việt Nam (Trụ sở chính)', 'realistic-asia' ); ?></dt>
									<dd><?php esc_html_e( '51 Galaxy 4, Galaxy Tố Hữu, Hà Đông, Hà Nội', 'realistic-asia' ); ?></dd>
								</div>
								<div>
									<dt><?php esc_html_e( 'Thái Lan', 'realistic-asia' ); ?></dt>
									<dd>No. 71 G.P. House, Ground Floor, Sap Road, Si Phraya, Bang Rak, Bangkok 10500</dd>
								</div>
								<div>
									<dt><?php esc_html_e( 'Campuchia', 'realistic-asia' ); ?></dt>
									<dd>Sangkat Svay Dangkum, Siem Reap 171101</dd>
								</div>
								<div>
									<dt><?php esc_html_e( 'Lào', 'realistic-asia' ); ?></dt>
									<dd>Nasamphan Village, Luang Prabang 0600</dd>
								</div>
							</dl>
						</div>
					</aside>
				</div>
			</div>
		</section>
	</main>
	<?php
endwhile;

get_footer();
