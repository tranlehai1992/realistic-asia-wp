<?php
/**
 * Site footer.
 *
 * Four-column structure matching docs/design-guideline.html (Brand & Contact,
 * Top Destinations, Explore, Legal & Info).
 *
 * @package RealisticAsia
 */

declare( strict_types = 1 );

$ra_nav              = ra_get_nav_data();
$ra_top_destinations = array_slice( $ra_nav['destinations'], 0, 6 );
?>
<footer class="site-footer">
	<div class="container">
		<div class="site-footer__grid">
			<div>
				<p class="site-footer__brand"><?php bloginfo( 'name' ); ?></p>
				<p class="site-footer__lead"><?php esc_html_e( 'Chuyên gia bản địa thiết kế những hành trình châu Á riêng biệt, có trách nhiệm và đáng nhớ.', 'realistic-asia' ); ?></p>
				<ul class="site-footer__list">
					<li><a href="tel:+84977860338">+84-977-860-338</a></li>
					<li><a href="mailto:enquiry@realisticasia.com">enquiry@realisticasia.com</a></li>
					<li><?php esc_html_e( '51 Galaxy 4, Galaxy Tố Hữu, Hà Đông, Hà Nội', 'realistic-asia' ); ?></li>
					<li><?php esc_html_e( 'Văn phòng tại Hà Nội · Bangkok · Siem Reap · Luang Prabang', 'realistic-asia' ); ?></li>
				</ul>
			</div>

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

			<?php if ( has_nav_menu( 'footer' ) ) : ?>
				<nav aria-label="<?php esc_attr_e( 'Liên kết chân trang', 'realistic-asia' ); ?>">
					<p class="site-footer__heading"><?php esc_html_e( 'Khám phá', 'realistic-asia' ); ?></p>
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
				</nav>
			<?php endif; ?>

			<?php if ( has_nav_menu( 'legal' ) ) : ?>
				<nav aria-label="<?php esc_attr_e( 'Pháp lý', 'realistic-asia' ); ?>">
					<p class="site-footer__heading"><?php esc_html_e( 'Thông tin', 'realistic-asia' ); ?></p>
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
				</nav>
			<?php endif; ?>
		</div>

		<p class="site-footer__copyright">
			<?php
			printf(
				/* translators: 1: year, 2: site name. */
				esc_html__( '© %1$s %2$s · GPĐKKD: 0105415322', 'realistic-asia' ),
				esc_html( (string) gmdate( 'Y' ) ),
				esc_html( get_bloginfo( 'name' ) )
			);
			?>
		</p>
	</div>
</footer>

<?php wp_footer(); ?>
</body>
</html>
