<?php
/**
 * Site footer.
 *
 * Three-tier Deep Forest footer matching realisticasia.com:
 * - Top: Brand mark + 3 editorial columns (For Travel Partners, Travel With Us, About Us)
 * - Middle: Talk to Us (+84, +1 toll-free, request@realisticasia.com) + 4 local offices
 * - Bottom: Dual Vietnamese business & international tour operator licence bar + legal links
 * Plus a compact mobile-only quick-contact dock.
 *
 * @package RealisticAsia
 */

declare( strict_types = 1 );

$ra_nav             = ra_get_nav_data();
$ra_home_url        = function_exists( 'pll_home_url' ) ? (string) pll_home_url() : home_url( '/' );
$ra_contact_url     = (string) ( $ra_nav['contact_url'] ?: home_url( '/lien-he/' ) );
$ra_about_url       = (string) ( $ra_nav['about_url'] ?: home_url( '/gioi-thieu/' ) );
$ra_responsible_url = (string) ( $ra_nav['responsible_url'] ?: home_url( '/du-lich-co-trach-nhiem/' ) );
$ra_privacy_url     = (string) ( $ra_nav['privacy_url'] ?? ra_get_page_url( 'chinh-sach-bao-mat', '/chinh-sach-bao-mat/' ) );
$ra_terms_url       = (string) ( $ra_nav['terms_url'] ?? ra_get_page_url( 'dieu-khoan-va-dieu-kien', '/dieu-khoan-va-dieu-kien/' ) );
$ra_partner_url     = add_query_arg( 'nhu-cau', 'partner', $ra_contact_url );
$ra_agent_hub_url   = (string) apply_filters( 'ra_agent_hub_url', $ra_partner_url );
$ra_dest_archive    = $ra_nav['dest_archive'] ?: home_url( '/diem-den/' );
$ra_tour_archive    = $ra_nav['tour_archive'] ?: home_url( '/hanh-trinh/' );
$ra_exp_archive     = $ra_nav['experience_archive'] ?: home_url( '/trai-nghiem/' );
$ra_stories_url     = $ra_nav['stories_url'] ?: home_url( '/cau-chuyen/' );
$ra_news_url        = (string) ( $ra_nav['news_url'] ?? $ra_stories_url );
$ra_team_url        = (string) ( $ra_nav['team_url'] ?? ( $ra_about_url . '#team' ) );
$ra_how_url         = (string) ( $ra_nav['how_url'] ?? ( $ra_about_url . '#how-we-work' ) );
$ra_hotels_url      = (string) ( $ra_nav['hotels_url'] ?? ( $ra_responsible_url . '#accommodations' ) );
$ra_brochures_url   = (string) ( $ra_nav['brochures_url'] ?? ( $ra_home_url . '#brochures' ) );
$ra_tailor_url      = (string) ( $ra_nav['tailor_url'] ?? home_url( '/hanh-trinh-thiet-ke-rieng/' ) );
?>
<footer class="site-footer">
	<div class="container">
		<div class="site-footer__grid">
			<div class="site-footer__brand-block">
				<a class="site-footer__brand-link" href="<?php echo esc_url( $ra_home_url ); ?>" aria-label="<?php echo esc_attr( get_bloginfo( 'name' ) ); ?>">
					<span class="site-footer__emblem" aria-hidden="true">
						<img src="<?php echo esc_url( RA_URI . '/assets/img/ra-mark-white.webp' ); ?>" alt="" width="34" height="37" loading="lazy" decoding="async">
					</span>
					<img class="site-footer__wordmark" src="<?php echo esc_url( RA_URI . '/assets/img/ra-wordmark-white.webp' ); ?>" alt="<?php echo esc_attr( get_bloginfo( 'name' ) ); ?>" width="160" height="17" loading="lazy" decoding="async">
				</a>
				<p class="site-footer__lead"><?php esc_html_e( 'Điều hành du lịch thiết kế riêng từ năm 2011. Hà Nội · Bangkok · Siem Reap · Luang Prabang.', 'realistic-asia' ); ?></p>
			</div>

			<div class="site-footer__cols">
				<nav aria-label="<?php esc_attr_e( 'Dành cho đối tác lữ hành', 'realistic-asia' ); ?>">
					<p class="site-footer__heading"><?php esc_html_e( 'Dành cho đối tác lữ hành', 'realistic-asia' ); ?></p>
					<ul class="site-footer__list">
						<li><a href="<?php echo esc_url( $ra_agent_hub_url ); ?>"><?php esc_html_e( 'Cổng đối tác · Đăng nhập', 'realistic-asia' ); ?></a></li>
						<li><a href="<?php echo esc_url( $ra_partner_url ); ?>"><?php esc_html_e( 'Trở thành đối tác', 'realistic-asia' ); ?></a></li>
						<li><a href="<?php echo esc_url( $ra_brochures_url ); ?>"><?php esc_html_e( 'Bộ sưu tập ấn phẩm', 'realistic-asia' ); ?></a></li>
						<li><a href="<?php echo esc_url( $ra_hotels_url ); ?>"><?php esc_html_e( 'Khách sạn chọn lọc', 'realistic-asia' ); ?></a></li>
						<li><a href="<?php echo esc_url( $ra_news_url ); ?>"><?php esc_html_e( 'Tin tức & Cập nhật', 'realistic-asia' ); ?></a></li>
					</ul>
				</nav>

				<nav aria-label="<?php esc_attr_e( 'Đồng hành cùng chúng tôi', 'realistic-asia' ); ?>">
					<p class="site-footer__heading"><?php esc_html_e( 'Đồng hành cùng chúng tôi', 'realistic-asia' ); ?></p>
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
							<li><a href="<?php echo esc_url( $ra_dest_archive ); ?>"><?php esc_html_e( 'Điểm đến', 'realistic-asia' ); ?></a></li>
							<li><a href="<?php echo esc_url( $ra_tour_archive ); ?>"><?php esc_html_e( 'Phong cách du lịch', 'realistic-asia' ); ?></a></li>
							<li><a href="<?php echo esc_url( $ra_exp_archive ); ?>"><?php esc_html_e( 'Trải nghiệm bản địa độc quyền', 'realistic-asia' ); ?></a></li>
							<li><a href="<?php echo esc_url( $ra_tailor_url ); ?>"><?php esc_html_e( 'Hành trình thiết kế riêng', 'realistic-asia' ); ?></a></li>
							<li><a href="<?php echo esc_url( $ra_stories_url ); ?>"><?php esc_html_e( 'Góc nhìn & Cảm hứng', 'realistic-asia' ); ?></a></li>
						</ul>
					<?php endif; ?>
				</nav>

				<nav aria-label="<?php esc_attr_e( 'Về chúng tôi', 'realistic-asia' ); ?>">
					<p class="site-footer__heading"><?php esc_html_e( 'Về chúng tôi', 'realistic-asia' ); ?></p>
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
							<li><a href="<?php echo esc_url( $ra_about_url ); ?>"><?php esc_html_e( 'Câu chuyện', 'realistic-asia' ); ?></a></li>
							<li><a href="<?php echo esc_url( $ra_team_url ); ?>"><?php esc_html_e( 'Gặp gỡ đội ngũ', 'realistic-asia' ); ?></a></li>
							<li><a href="<?php echo esc_url( $ra_how_url ); ?>"><?php esc_html_e( 'Cách chúng tôi làm việc', 'realistic-asia' ); ?></a></li>
							<li><a href="<?php echo esc_url( $ra_responsible_url ); ?>"><?php esc_html_e( 'Du lịch có trách nhiệm', 'realistic-asia' ); ?></a></li>
							<li><a href="<?php echo esc_url( $ra_contact_url ); ?>"><?php esc_html_e( 'Liên hệ tư vấn', 'realistic-asia' ); ?></a></li>
						</ul>
					<?php endif; ?>
				</nav>
			</div>
		</div>

		<div class="site-footer__offices">
			<div class="site-footer__talk">
				<p class="site-footer__heading"><?php esc_html_e( 'Liên hệ trực tiếp', 'realistic-asia' ); ?></p>
				<ul class="site-footer__list">
					<li><a href="tel:+84977860338">+84 977 860 338</a></li>
					<li><a href="tel:+18009566340">+1 (800) 956 6340 <span class="site-footer__note"><?php esc_html_e( '(Mỹ & Canada, miễn cước)', 'realistic-asia' ); ?></span></a></li>
					<li><a href="mailto:request@realisticasia.com">request@realisticasia.com</a></li>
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
						<p>No. 71 G.P. House, Ground Floor, Sap Road, Si Phraya, Bang Rak, Bangkok 10500</p>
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
				<?php esc_html_e( '© Công ty TNHH Realistic Asia. Bảo lưu mọi quyền. Giấy chứng nhận ĐKDN số 0105415322, cấp ngày 20/07/2011 bởi Sở Kế hoạch & Đầu tư TP. Hà Nội. Giấy phép Kinh doanh Dịch vụ Lữ hành Quốc tế số 01-1665/2022/CDLQGVN-GP LHQT.', 'realistic-asia' ); ?>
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
		<?php esc_html_e( 'Yêu cầu tư vấn', 'realistic-asia' ); ?>
	</a>
</div>

<?php wp_footer(); ?>
</body>
</html>
