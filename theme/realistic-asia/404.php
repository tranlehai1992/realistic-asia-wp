<?php
/**
 * Not found.
 *
 * @package RealisticAsia
 */

declare( strict_types = 1 );

get_header();
?>

<main id="main" class="site-main" tabindex="-1">
	<section class="section">
		<div class="container">
			<p class="eyebrow">404</p>
			<h1><?php esc_html_e( 'Không tìm thấy trang này', 'realistic-asia' ); ?></h1>
			<p class="lead">
				<?php esc_html_e( 'Trang bạn tìm có thể đã được chuyển hoặc không còn tồn tại.', 'realistic-asia' ); ?>
			</p>

			<div class="hero__actions">
				<a class="button button--primary" href="<?php echo esc_url( home_url( '/' ) ); ?>">
					<?php esc_html_e( 'Về trang chủ', 'realistic-asia' ); ?>
				</a>
				<a class="button button--secondary" href="<?php echo esc_url( get_post_type_archive_link( 'ra_tour' ) ?: home_url( '/' ) ); ?>">
					<?php esc_html_e( 'Xem hành trình', 'realistic-asia' ); ?>
				</a>
			</div>
		</div>
	</section>
</main>

<?php
get_footer();
