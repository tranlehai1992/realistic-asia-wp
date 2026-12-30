<?php
/**
 * Site footer.
 *
 * @package RealisticAsia
 */

declare( strict_types = 1 );
?>
<footer class="site-footer">
	<div class="container">
		<div class="site-footer__grid">
			<div>
				<p class="site-footer__heading"><?php bloginfo( 'name' ); ?></p>
				<p><?php esc_html_e( 'Chuyên gia bản địa thiết kế những hành trình châu Á riêng biệt, có trách nhiệm và đáng nhớ.', 'realistic-asia' ); ?></p>
				<ul class="site-footer__list">
					<li><a href="tel:+84977860338">+84-977-860-338</a></li>
					<li><a href="mailto:enquiry@realisticasia.com">enquiry@realisticasia.com</a></li>
					<li><?php esc_html_e( '51 Galaxy 4, Galaxy Tố Hữu, Hà Đông, Hà Nội', 'realistic-asia' ); ?></li>
				</ul>
			</div>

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
