<?php
/**
 * Site footer.
 *
 * Three-tier Deep Forest footer matching realisticasia.com (Top 4 columns:
 * Brand + Destinations + Explore + Info; Middle tier: Direct Contact + 4 local
 * offices in Hanoi, Bangkok, Siem Reap, Luang Prabang; Bottom legal bar), plus
 * a compact mobile-only quick-contact dock.
 *
 * @package RealisticAsia
 */

declare( strict_types = 1 );

$ra_nav              = ra_get_nav_data();
$ra_top_destinations = array_slice( $ra_nav['destinations'], 0, 6 );
$ra_contact_url      = ra_get_page_url( 'lien-he', '/lien-he/' );
$ra_privacy_url      = ra_get_page_url( 'chinh-sach-bao-mat', '/chinh-sach-bao-mat/' );
$ra_terms_url        = ra_get_page_url( 'dieu-khoan-va-dieu-kien', '/dieu-khoan-va-dieu-kien/' );
?>
<footer class="site-footer">
	<div class="container">
		<div class="site-footer__grid">
			<div class="site-footer__brand-block">
				<a class="site-footer__brand-link" href="<?php echo esc_url( function_exists( 'pll_home_url' ) ? (string) pll_home_url() : home_url( '/' ) ); ?>" aria-label="<?php echo esc_attr( get_bloginfo( 'name' ) ); ?>">
					<span class="site-footer__emblem" aria-hidden="true">
						<img src="<?php echo esc_url( RA_URI . '/assets/img/ra-mark-white.webp' ); ?>" alt="" width="34" height="37" loading="lazy" decoding="async">
					</span>
					<img class="site-footer__wordmark" src="<?php echo esc_url( RA_URI . '/assets/img/ra-wordmark-white.webp' ); ?>" alt="<?php echo esc_attr( get_bloginfo( 'name' ) ); ?>" width="160" height="17" loading="lazy" decoding="async">
				</a>
				<p class="site-footer__lead"><?php esc_html_e( 'Điều hành du lịch thiết kế riêng từ năm 2011. Hà Nội · Bangkok · Siem Reap · Luang Prabang.', 'realistic-asia' ); ?></p>
			</div>

			<div class="site-footer__cols">
				<?php if ( $ra_top_destinations ) : ?>
					<nav aria-label="<?php esc_attr_e( 'Điểm đến nổi bật', 'realistic-asia' ); ?>">
						<p class="site-footer__heading"><?php esc_html_e( 'Điểm đến', 'realistic-asia' ); ?></p>
						<ul class="site-footer__list">
							<?php foreach ( $ra_top_destinations as $ra_dest ) : ?>
								<li>
									<a href="<?php echo esc_url( $ra_dest['url'] ); ?>">
										<?php echo esc_html( $ra_dest['title'] ); ?>
									</a>
								</li>
							<?php endforeach; ?>
						</ul>
					</nav>
				<?php endif; ?>

				<nav aria-label="<?php esc_attr_e( 'Liên kết chân trang', 'realistic-asia' ); ?>">
					<p class="site-footer__heading"><?php esc_html_e( 'Khám phá', 'realistic-asia' ); ?></p>
					<?php if ( has_nav_menu( 'footer' ) ) : ?>
						<?php
						wp_nav_menu(
							array(
								'theme_location' => 'footer',
								'container'      => false,
								'menu_class'     => 'site-footer__list',
								'depth'          => 1,
							)
						);
						?>
					<?php else : ?>
						<ul class="site-footer__list">
							<?php if ( ! empty( $ra_nav['tour_archive'] ) ) : ?>
								<li><a href="<?php echo esc_url( $ra_nav['tour_archive'] ); ?>"><?php esc_html_e( 'Hành trình', 'realistic-asia' ); ?></a></li>
							<?php endif; ?>
							<?php if ( ! empty( $ra_nav['experience_archive'] ) ) : ?>
								<li><a href="<?php echo esc_url( $ra_nav['experience_archive'] ); ?>"><?php esc_html_e( 'Trải nghiệm', 'realistic-asia' ); ?></a></li>
							<?php endif; ?>
							<?php if ( ! empty( $ra_nav['responsible_url'] ) ) : ?>
								<li><a href="<?php echo esc_url( $ra_nav['responsible_url'] ); ?>"><?php esc_html_e( 'Du lịch có trách nhiệm', 'realistic-asia' ); ?></a></li>
							<?php endif; ?>
							<?php if ( ! empty( $ra_nav['stories_url'] ) ) : ?>
								<li><a href="<?php echo esc_url( $ra_nav['stories_url'] ); ?>"><?php echo esc_html( $ra_nav['stories_title'] ?: __( 'Câu chuyện hành trình', 'realistic-asia' ) ); ?></a></li>
							<?php endif; ?>
							<?php if ( ! empty( $ra_nav['about_url'] ) ) : ?>
								<li><a href="<?php echo esc_url( $ra_nav['about_url'] ); ?>"><?php echo esc_html( $ra_nav['about_title'] ?: __( 'Giới thiệu', 'realistic-asia' ) ); ?></a></li>
							<?php endif; ?>
						</ul>
					<?php endif; ?>
				</nav>

				<nav aria-label="<?php esc_attr_e( 'Pháp lý', 'realistic-asia' ); ?>">
					<p class="site-footer__heading"><?php esc_html_e( 'Thông tin', 'realistic-asia' ); ?></p>
					<?php if ( has_nav_menu( 'legal' ) ) : ?>
						<?php
						wp_nav_menu(
							array(
								'theme_location' => 'legal',
								'container'      => false,
								'menu_class'     => 'site-footer__list',
								'depth'          => 1,
							)
						);
						?>
					<?php else : ?>
						<ul class="site-footer__list">
							<li><a href="<?php echo esc_url( $ra_contact_url ); ?>"><?php esc_html_e( 'Liên hệ tư vấn', 'realistic-asia' ); ?></a></li>
							<?php if ( ! empty( $ra_nav['project_archive'] ) ) : ?>
								<li><a href="<?php echo esc_url( $ra_nav['project_archive'] ); ?>"><?php esc_html_e( 'Dự án cộng đồng', 'realistic-asia' ); ?></a></li>
							<?php endif; ?>
							<li><a href="<?php echo esc_url( $ra_privacy_url ); ?>"><?php esc_html_e( 'Chính sách bảo mật', 'realistic-asia' ); ?></a></li>
							<li><a href="<?php echo esc_url( $ra_terms_url ); ?>"><?php esc_html_e( 'Điều khoản và điều kiện', 'realistic-asia' ); ?></a></li>
						</ul>
					<?php endif; ?>
				</nav>
			</div>
		</div>

		<div class="site-footer__offices">
			<div class="site-footer__talk">
				<p class="site-footer__heading"><?php esc_html_e( 'Liên hệ trực tiếp', 'realistic-asia' ); ?></p>
				<ul class="site-footer__list">
					<li><a href="tel:+84977860338">+84-977-860-338 (Hotline / WhatsApp)</a></li>
					<li><a href="tel:+18009566340">+1 (800) 956-6340 (USA/Canada)</a></li>
					<li><a href="mailto:enquiry@realisticasia.com">enquiry@realisticasia.com</a></li>
				</ul>
			</div>

			<div class="site-footer__office-list">
				<p class="site-footer__heading"><?php esc_html_e( 'Văn phòng bản địa', 'realistic-asia' ); ?></p>
				<div class="office-grid">
					<div>
						<strong><?php esc_html_e( 'Việt Nam', 'realistic-asia' ); ?></strong>
						<p><?php esc_html_e( '51 Galaxy 4, Galaxy Tố Hữu, Hà Đông, Hà Nội', 'realistic-asia' ); ?></p>
					</div>
					<div>
						<strong><?php esc_html_e( 'Thái Lan', 'realistic-asia' ); ?></strong>
						<p>No. 71 G.P. House, Sap Road, Si Phraya, Bangrak, Bangkok 10500</p>
					</div>
					<div>
						<strong><?php esc_html_e( 'Campuchia', 'realistic-asia' ); ?></strong>
						<p>Sangkat Svay Dangkum, Siem Reap 171101</p>
					</div>
					<div>
						<strong><?php esc_html_e( 'Lào', 'realistic-asia' ); ?></strong>
						<p>Nasamphan Village, Luang Prabang 0600</p>
					</div>
				</div>
			</div>
		</div>

		<div class="site-footer__bottom">
			<p class="site-footer__copyright">
				<?php
				printf(
					/* translators: 1: year, 2: site name. */
					esc_html__( '© %1$s %2$s · GPĐKKD: 0105415322 (Cấp ngày 20/07/2011 tại Hà Nội)', 'realistic-asia' ),
					esc_html( (string) gmdate( 'Y' ) ),
					esc_html( get_bloginfo( 'name' ) )
				);
				?>
			</p>
			<p class="site-footer__legal-links">
				<a href="<?php echo esc_url( $ra_privacy_url ); ?>"><?php esc_html_e( 'Chính sách bảo mật', 'realistic-asia' ); ?></a>
				<a href="<?php echo esc_url( $ra_terms_url ); ?>"><?php esc_html_e( 'Điều khoản và điều kiện', 'realistic-asia' ); ?></a>
			</p>
		</div>
	</div>
</footer>

<div class="mobile-dock" data-mobile-dock aria-hidden="true" aria-label="<?php esc_attr_e( 'Liên hệ nhanh', 'realistic-asia' ); ?>">
	<a class="mobile-dock__btn" href="https://wa.me/84977860338" target="_blank" rel="noopener">
		<?php echo ra_icon( 'whatsapp', 'mobile-dock__icon mobile-dock__icon--wa' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG helper. ?>
		<span>WhatsApp</span>
	</a>
	<a class="mobile-dock__btn" href="tel:+84977860338">
		<?php echo ra_icon( 'phone', 'mobile-dock__icon' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG helper. ?>
		<span><?php esc_html_e( 'Gọi điện', 'realistic-asia' ); ?></span>
	</a>
	<a class="mobile-dock__cta" href="<?php echo esc_url( $ra_contact_url ); ?>">
		<?php esc_html_e( 'Thiết kế hành trình', 'realistic-asia' ); ?>
	</a>
</div>

<?php wp_footer(); ?>
</body>
</html>
